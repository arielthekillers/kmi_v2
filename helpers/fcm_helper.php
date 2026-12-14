<?php
// helpers/fcm_helper.php
// Pure PHP Firebase Cloud Messaging (HTTP v1) sender using Service Account JWT + cURL.

if (defined('FCM_HELPER_LOADED')) {
    return;
}
define('FCM_HELPER_LOADED', true);

function fcm_base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function fcm_get_service_account(): ?array
{
    $path = __DIR__ . '/../data/firebase-service-account.json';
    if (!is_file($path)) {
        return null;
    }
    $raw = @file_get_contents($path);
    if (!$raw) {
        return null;
    }
    $json = json_decode($raw, true);
    if (!is_array($json) || empty($json['client_email']) || empty($json['private_key']) || empty($json['project_id'])) {
        return null;
    }
    return $json;
}

function fcm_get_access_token(array $sa): ?string
{
    $cachePath = __DIR__ . '/../data/fcm_oauth_cache.json';
    if (is_file($cachePath)) {
        $cached = json_decode((string)@file_get_contents($cachePath), true);
        if (is_array($cached) && !empty($cached['access_token']) && (int)($cached['expires_at'] ?? 0) > time() + 60) {
            return (string)$cached['access_token'];
        }
    }

    $now = time();
    $header = fcm_base64url_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $claim = fcm_base64url_encode(json_encode([
        'iss' => $sa['client_email'],
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud' => $sa['token_uri'] ?? 'https://oauth2.googleapis.com/token',
        'iat' => $now,
        'exp' => $now + 3600,
    ]));

    $signingInput = $header . '.' . $claim;
    $signature = '';
    if (!@openssl_sign($signingInput, $signature, $sa['private_key'], OPENSSL_ALGO_SHA256)) {
        return null;
    }
    $jwt = $signingInput . '.' . fcm_base64url_encode($signature);

    $ch = curl_init($sa['token_uri'] ?? 'https://oauth2.googleapis.com/token');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_POSTFIELDS => http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]),
    ]);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code !== 200 || !$resp) {
        return null;
    }
    $data = json_decode($resp, true);
    if (empty($data['access_token'])) {
        return null;
    }

    $expiresIn = (int)($data['expires_in'] ?? 3600);
    @file_put_contents($cachePath, json_encode([
        'access_token' => $data['access_token'],
        'expires_at' => $now + $expiresIn,
    ]));

    return (string)$data['access_token'];
}

/**
 * Save in-app notification & send FCM push notification to all registered devices of a user.
 */
function fcm_send_to_user(
    PDO $db,
    int $userId,
    string $title,
    string $body,
    string $category = 'info',
    array $extraData = [],
    bool $saveToDb = true
): array {
    $notifId = null;
    if ($saveToDb) {
        $ins = $db->prepare("
            INSERT INTO mobile_notifications (user_id, title, body, category)
            VALUES (?, ?, ?, ?)
        ");
        $ins->execute([$userId, $title, $body, $category]);
        $notifId = (int)$db->lastInsertId();
    }

    $sa = fcm_get_service_account();
    if (!$sa) {
        return ['notif_id' => $notifId, 'sent' => 0, 'failed' => 0, 'reason' => 'service_account_missing'];
    }

    $st = $db->prepare("SELECT id, fcm_token FROM mobile_fcm_tokens WHERE user_id = ?");
    $st->execute([$userId]);
    $tokens = $st->fetchAll(PDO::FETCH_ASSOC);
    if (empty($tokens)) {
        return ['notif_id' => $notifId, 'sent' => 0, 'failed' => 0, 'reason' => 'no_device_tokens'];
    }

    $accessToken = fcm_get_access_token($sa);
    if (!$accessToken) {
        return ['notif_id' => $notifId, 'sent' => 0, 'failed' => count($tokens), 'reason' => 'oauth_failed'];
    }

    $url = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($sa['project_id']) . '/messages:send';
    $dataPayload = array_merge([
        'category' => $category,
        'notif_id' => (string)($notifId ?? ''),
    ], array_map('strval', $extraData));

    $sent = 0;
    $failed = 0;
    $staleIds = [];

    foreach ($tokens as $row) {
        $payload = json_encode([
            'message' => [
                'token' => $row['fcm_token'],
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => $dataPayload,
                'android' => [
                    'priority' => 'HIGH',
                    'notification' => [
                        'channel_id' => 'kmi_general',
                        'sound' => 'default',
                    ],
                ],
            ],
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json; charset=UTF-8',
            ],
            CURLOPT_POSTFIELDS => $payload,
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300) {
            $sent++;
        } else {
            $failed++;
            if ($code === 404 || ($resp && (strpos($resp, 'UNREGISTERED') !== false || strpos($resp, 'INVALID_ARGUMENT') !== false))) {
                $staleIds[] = (int)$row['id'];
            }
        }
    }

    if (!empty($staleIds)) {
        $in = implode(',', $staleIds);
        $db->exec("DELETE FROM mobile_fcm_tokens WHERE id IN ($in)");
    }

    return [
        'notif_id' => $notifId,
        'sent' => $sent,
        'failed' => $failed,
    ];
}
