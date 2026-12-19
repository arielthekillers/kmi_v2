<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use PDO;

class MobileApiController extends Controller
{
    /** @var PDO */
    private $db;

    public function __construct()
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Headers: Authorization, Content-Type');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        $this->db = Database::getInstance()->getConnection();
        $this->ensureTables();
    }

    private function ensureTables(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $this->db->exec("CREATE TABLE IF NOT EXISTS `mobile_api_tokens` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `token_hash` char(64) NOT NULL,
            `device_name` varchar(120) DEFAULT NULL,
            `last_used_at` datetime DEFAULT NULL,
            `expires_at` datetime NOT NULL,
            `created_at` datetime DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_token_hash` (`token_hash`),
            KEY `idx_user_expires` (`user_id`, `expires_at`),
            KEY `idx_expires` (`expires_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->exec("CREATE TABLE IF NOT EXISTS `mobile_login_attempts` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `rate_key` varchar(128) NOT NULL,
            `attempts` int(11) NOT NULL DEFAULT 1,
            `window_start` datetime NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_rate_key` (`rate_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->exec("CREATE TABLE IF NOT EXISTS `mobile_notifications` (
            `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `title` varchar(180) NOT NULL,
            `body` text NOT NULL,
            `category` varchar(40) NOT NULL DEFAULT 'info',
            `is_read` tinyint(1) NOT NULL DEFAULT 0,
            `read_at` datetime DEFAULT NULL,
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_user_read_created` (`user_id`, `is_read`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->exec("CREATE TABLE IF NOT EXISTS `mobile_fcm_tokens` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `fcm_token` varchar(512) NOT NULL,
            `platform` varchar(20) NOT NULL DEFAULT 'android',
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_fcm_token` (`fcm_token`(255)),
            KEY `idx_user_id` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    private function jsonResponse(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Headers: Authorization, Content-Type');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function getJsonInput(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return $_POST ?: [];
    }

    private function getBearerToken(): string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        if (!$header && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        }

        if (preg_match('/Bearer\s+([A-Za-z0-9._-]+)/i', $header, $m)) {
            return trim($m[1]);
        }
        return '';
    }

    private function getClientIp(): string
    {
        return trim((string)($_SERVER['HTTP_CF_CONNECTING_IP']
            ?? $_SERVER['HTTP_X_FORWARDED_FOR']
            ?? $_SERVER['REMOTE_ADDR']
            ?? '0.0.0.0'));
    }

    private function checkLoginRateLimit(string $rateKey, int $maxAttempts = 10, int $windowSeconds = 900): bool
    {
        $stmt = $this->db->prepare("SELECT attempts, TIMESTAMPDIFF(SECOND, window_start, NOW()) as elapsed FROM mobile_login_attempts WHERE rate_key = ? LIMIT 1");
        $stmt->execute([$rateKey]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return true;
        }
        if ((int)$row['elapsed'] > $windowSeconds) {
            $this->db->prepare("DELETE FROM mobile_login_attempts WHERE rate_key = ?")->execute([$rateKey]);
            return true;
        }
        return ((int)$row['attempts'] < $maxAttempts);
    }

    private function recordFailedLogin(string $rateKey, int $windowSeconds = 900): void
    {
        $sql = "INSERT INTO mobile_login_attempts (rate_key, attempts, window_start)
                VALUES (?, 1, NOW())
                ON DUPLICATE KEY UPDATE
                    attempts = IF(TIMESTAMPDIFF(SECOND, window_start, NOW()) > ?, 1, attempts + 1),
                    window_start = IF(TIMESTAMPDIFF(SECOND, window_start, NOW()) > ?, NOW(), window_start)";
        $this->db->prepare($sql)->execute([$rateKey, $windowSeconds, $windowSeconds]);
    }

    private function clearFailedLogin(string $rateKey): void
    {
        $this->db->prepare("DELETE FROM mobile_login_attempts WHERE rate_key = ?")->execute([$rateKey]);
    }

    private function requireMobileAuth(): array
    {
        $token = $this->getBearerToken();
        if ($token === '') {
            $this->jsonResponse(['success' => false, 'message' => 'Token autentikasi diperlukan.'], 401);
        }

        $hash = hash('sha256', $token);
        $stmt = $this->db->prepare("
            SELECT t.id as token_id, t.last_used_at, u.id, u.username, u.nama, u.role, u.is_active,
                   tp.nip, tp.profile_picture, tp.gender, tp.birth_place, tp.birth_date,
                   tp.phone, tp.education, tp.year_graduated, tp.father_name, tp.mother_name, tp.address
            FROM mobile_api_tokens t
            JOIN users u ON t.user_id = u.id
            LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
            WHERE t.token_hash = ? AND t.expires_at > NOW() AND u.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$hash]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || (int)$user['is_active'] !== 1) {
            $this->jsonResponse(['success' => false, 'message' => 'Sesi tidak valid atau sudah kedaluwarsa.'], 401);
        }

        // Throttle write updates to last_used_at (at most once every 5 minutes) to avoid DB write contention
        $lastUsedTs = !empty($user['last_used_at']) ? strtotime($user['last_used_at']) : 0;
        if (time() - $lastUsedTs >= 300) {
            $this->db->prepare("UPDATE mobile_api_tokens SET last_used_at = NOW() WHERE id = ?")
                ->execute([(int)$user['token_id']]);
        }

        return $user;
    }

    private function resolveTeacherPhotoFile(int $userId, ?string $prefetchedPath = null): ?string
    {
        $rootDir = realpath(__DIR__ . '/../../');
        if (!$rootDir) {
            return null;
        }

        if (!empty($prefetchedPath)) {
            $clean = ltrim($prefetchedPath, '/');
            foreach ([$rootDir . '/' . $clean, $rootDir . '/public/' . $clean] as $cand) {
                $real = realpath($cand);
                if ($real && strpos($real, $rootDir) === 0 && is_file($real)) {
                    return $real;
                }
            }
        }

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            foreach (["uploads/profiles/{$userId}.{$ext}", "public/uploads/profiles/{$userId}.{$ext}"] as $rel) {
                $cand = $rootDir . '/' . $rel;
                if (is_file($cand)) {
                    return $cand;
                }
            }
        }
        return null;
    }

    private function formatUserPayload(array $user): array
    {
        $photoFile = $this->resolveTeacherPhotoFile((int)$user['id'], $user['profile_picture'] ?? null);
        $photoUrl = null;
        if ($photoFile) {
            $photoUrl = 'api/mobile/avatar?user_id=' . (int)$user['id'] . '&v=' . filemtime($photoFile);
        }

        $birthDate = trim((string)($user['birth_date'] ?? ''));
        if ($birthDate === '0000-00-00') {
            $birthDate = '';
        }

        $biodata = [
            'jenis_kelamin' => trim((string)($user['gender'] ?? '')),
            'tempat_lahir' => trim((string)($user['birth_place'] ?? '')),
            'tanggal_lahir' => $birthDate,
            'nik' => trim((string)($user['nip'] ?? '')),
            'hp' => trim((string)($user['phone'] ?? '')),
            'pendidikan_terakhir' => trim((string)($user['education'] ?? '')),
            'tahun_lulus' => trim((string)($user['year_graduated'] ?? '')),
            'nama_ayah' => trim((string)($user['father_name'] ?? '')),
            'nama_ibu' => trim((string)($user['mother_name'] ?? '')),
            'alamat' => trim((string)($user['address'] ?? '')),
        ];

        $totalItems = 11; // photo + 10 biodata fields
        $filledItems = $photoFile !== null ? 1 : 0;
        foreach ($biodata as $val) {
            if ($val !== '') {
                $filledItems++;
            }
        }
        $profileScore = (int)round(($filledItems / $totalItems) * 100);

        return array_merge([
            'id' => (int)$user['id'],
            'username' => $user['username'],
            'nama' => $user['nama'],
            'role' => $user['role'],
            'photo_url' => $photoUrl,
            'profile_score' => $profileScore,
            'profile_filled' => $filledItems,
            'profile_total' => $totalItems,
        ], $biodata);
    }

    public function avatar(): void
    {
        $userId = (int)($_GET['user_id'] ?? 0);
        if ($userId <= 0) {
            http_response_code(404);
            exit;
        }
        $stmt = $this->db->prepare("SELECT profile_picture FROM teacher_profiles WHERE user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $pic = $stmt->fetchColumn();
        $file = $this->resolveTeacherPhotoFile($userId, $pic ? (string)$pic : null);
        if (!$file) {
            http_response_code(404);
            exit;
        }
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
        header('Access-Control-Allow-Origin: *');
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: public, max-age=86400');
        readfile($file);
        exit;
    }

    private function resolveMonthRange(string $month): array
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $month, $m)) {
            $start = "{$m[1]}-{$m[2]}-01";
        } else {
            $start = date('Y-m-01');
        }
        $end = date('Y-m-01', strtotime($start . ' +1 month'));
        return [$start, $end];
    }

    private function sqlDayCaseExpr(string $dateCol): string
    {
        return "CASE DAYOFWEEK($dateCol)
            WHEN 1 THEN 'Ahad'
            WHEN 2 THEN 'Senin'
            WHEN 3 THEN 'Selasa'
            WHEN 4 THEN 'Rabu'
            WHEN 5 THEN 'Kamis'
            WHEN 6 THEN 'Jumat'
            WHEN 7 THEN 'Sabtu'
        END";
    }

    public function login(): void
    {
        require_once __DIR__ . '/../../helpers/auth.php';
        $input = $this->getJsonInput();
        $username = trim((string)($input['username'] ?? ''));
        $password = (string)($input['password'] ?? '');
        $deviceName = trim((string)($input['device_name'] ?? 'KMI Mobile'));

        if ($username === '' || $password === '') {
            $this->jsonResponse(['success' => false, 'message' => 'Username dan password wajib diisi.'], 400);
        }

        $rateKey = hash('sha256', $this->getClientIp() . '|' . strtolower($username));
        if (!$this->checkLoginRateLimit($rateKey)) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Terlalu banyak percobaan login gagal. Coba lagi dalam 15 menit.',
            ], 429);
        }

        $user = find_user_by_username($username);
        if (!$user || !password_verify($password, $user['password'])) {
            $this->recordFailedLogin($rateKey);
            $this->jsonResponse(['success' => false, 'message' => 'Username atau password salah.'], 401);
        }

        if (isset($user['is_active']) && (int)$user['is_active'] !== 1) {
            $this->jsonResponse(['success' => false, 'message' => 'Akun Anda tidak aktif.'], 403);
        }

        $this->clearFailedLogin($rateKey);

        // Opportunistic cleanup of expired tokens + cap active tokens per user at 5 devices
        $this->db->exec("DELETE FROM mobile_api_tokens WHERE expires_at < NOW() LIMIT 200");
        $userId = (int)$user['id'];
        $existingIds = $this->db->query("SELECT id FROM mobile_api_tokens WHERE user_id = $userId ORDER BY id DESC LIMIT 10 OFFSET 4")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($existingIds)) {
            $inIds = implode(',', array_map('intval', $existingIds));
            $this->db->exec("DELETE FROM mobile_api_tokens WHERE id IN ($inIds)");
        }

        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);

        $ins = $this->db->prepare("
            INSERT INTO mobile_api_tokens (user_id, token_hash, device_name, last_used_at, expires_at)
            VALUES (?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 90 DAY))
        ");
        $ins->execute([$userId, $tokenHash, substr($deviceName, 0, 120)]);

        $tpStmt = $this->db->prepare("
            SELECT nip, profile_picture, gender, birth_place, birth_date,
                   phone, education, year_graduated, father_name, mother_name, address
            FROM teacher_profiles WHERE user_id = ? LIMIT 1
        ");
        $tpStmt->execute([$userId]);
        $tp = $tpStmt->fetch(PDO::FETCH_ASSOC) ?: [];
        foreach (['nip', 'profile_picture', 'gender', 'birth_place', 'birth_date', 'phone', 'education', 'year_graduated', 'father_name', 'mother_name', 'address'] as $col) {
            $user[$col] = $tp[$col] ?? null;
        }

        $this->jsonResponse([
            'success' => true,
            'token' => $plainToken,
            'user' => $this->formatUserPayload($user),
        ]);
    }

    public function logout(): void
    {
        $token = $this->getBearerToken();
        if ($token !== '') {
            $this->db->prepare("DELETE FROM mobile_api_tokens WHERE token_hash = ?")
                ->execute([hash('sha256', $token)]);
        }
        $input = $this->getJsonInput();
        $fcmToken = trim((string)($input['fcm_token'] ?? ''));
        if ($fcmToken !== '') {
            $this->db->prepare("DELETE FROM mobile_fcm_tokens WHERE fcm_token = ?")
                ->execute([$fcmToken]);
        }
        $this->jsonResponse(['success' => true, 'message' => 'Logout berhasil.']);
    }

    public function profile(): void
    {
        $user = $this->requireMobileAuth();
        $this->jsonResponse([
            'success' => true,
            'user' => $this->formatUserPayload($user),
        ]);
    }

    public function updateProfile(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];
        $input = $this->getJsonInput();

        $jenisKelamin = trim((string)($input['jenis_kelamin'] ?? ''));
        $tempatLahir = trim((string)($input['tempat_lahir'] ?? ''));
        $tanggalLahir = trim((string)($input['tanggal_lahir'] ?? ''));
        $nik = trim((string)($input['nik'] ?? ''));
        $hp = trim((string)($input['hp'] ?? ''));
        $pendidikan = trim((string)($input['pendidikan_terakhir'] ?? ''));
        $tahunLulus = trim((string)($input['tahun_lulus'] ?? ''));
        $namaAyah = trim((string)($input['nama_ayah'] ?? ''));
        $namaIbu = trim((string)($input['nama_ibu'] ?? ''));
        $alamat = trim((string)($input['alamat'] ?? ''));

        if ($nik !== '' && !preg_match('/^[0-9]{16}$/', $nik)) {
            $this->jsonResponse(['success' => false, 'message' => 'NIK harus 16 digit angka.'], 422);
        }

        if ($jenisKelamin !== '' && !in_array($jenisKelamin, ['Laki-laki', 'Perempuan'], true)) {
            $this->jsonResponse(['success' => false, 'message' => 'Jenis kelamin tidak valid.'], 422);
        }

        if ($pendidikan !== '' && !in_array($pendidikan, ['SMA/MA', 'D3', 'S1', 'S2', 'S3'], true)) {
            $this->jsonResponse(['success' => false, 'message' => 'Pendidikan terakhir tidak valid.'], 422);
        }

        if ($tahunLulus !== '' && !preg_match('/^[0-9]{4}$/', $tahunLulus)) {
            $this->jsonResponse(['success' => false, 'message' => 'Tahun lulus harus 4 digit angka.'], 422);
        }

        if ($tanggalLahir !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalLahir)) {
            $this->jsonResponse(['success' => false, 'message' => 'Format tanggal lahir harus YYYY-MM-DD.'], 422);
        }

        $username = preg_replace('/[^0-9]/', '', $hp);
        if ($username && substr($username, 0, 1) === '0') {
            $username = '62' . substr($username, 1);
        }

        if ($username !== '') {
            $chk = $this->db->prepare("SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1");
            $chk->execute([$username, $userId]);
            if ($chk->fetch()) {
                $this->jsonResponse(['success' => false, 'message' => 'Nomor HP sudah terdaftar pada pengguna lain.'], 422);
            }
        }

        require_once __DIR__ . '/../../helpers/profile_helper.php';
        $profileData = [
            'jenis_kelamin' => $jenisKelamin,
            'tempat_lahir' => $tempatLahir,
            'tanggal_lahir' => $tanggalLahir !== '' ? $tanggalLahir : null,
            'nip' => $nik,
            'hp' => $hp,
            'pendidikan_terakhir' => $pendidikan,
            'tahun_lulus' => $tahunLulus !== '' ? $tahunLulus : null,
            'nama_ayah' => $namaAyah,
            'nama_ibu' => $namaIbu,
            'alamat' => $alamat,
        ];
        if ($username !== '') {
            $profileData['username'] = $username;
        }

        if (!update_teacher_biodata($userId, $profileData)) {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan perubahan biodata.'], 500);
        }

        $stmt = $this->db->prepare("
            SELECT u.id, u.username, u.nama, u.role, u.is_active,
                   tp.nip, tp.profile_picture, tp.gender, tp.birth_place, tp.birth_date,
                   tp.phone, tp.education, tp.year_graduated, tp.father_name, tp.mother_name, tp.address
            FROM users u
            LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
            WHERE u.id = ?
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $freshUser = $stmt->fetch(PDO::FETCH_ASSOC) ?: $user;

        $this->jsonResponse([
            'success' => true,
            'message' => 'Biodata profil berhasil diperbarui.',
            'user' => $this->formatUserPayload($freshUser),
        ]);
    }

    public function updatePhoto(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];

        if (empty($_FILES['photo']['name']) || ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->jsonResponse(['success' => false, 'message' => 'File foto tidak valid atau gagal diunggah.'], 400);
        }

        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $this->jsonResponse(['success' => false, 'message' => 'Format foto harus JPG, PNG, atau WEBP.'], 400);
        }

        if ((int)($_FILES['photo']['size'] ?? 0) > 5 * 1024 * 1024) {
            $this->jsonResponse(['success' => false, 'message' => 'Ukuran foto maksimal 5 MB.'], 400);
        }

        $rootDir = realpath(__DIR__ . '/../../');
        $relDir = 'uploads/profiles';
        $targetDir = $rootDir . '/' . $relDir;
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        // Hapus foto lama dengan ekstensi berbeda agar bersih
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $oldExt) {
            $oldFile = $targetDir . '/' . $userId . '.' . $oldExt;
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }

        $relPath = $relDir . '/' . $userId . '.' . $ext;
        $targetPath = $rootDir . '/' . $relPath;
        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $targetPath)) {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan file foto di server.'], 500);
        }

        // Update teacher_profiles.profile_picture (insert if missing)
        $chk = $this->db->prepare("SELECT id FROM teacher_profiles WHERE user_id = ? LIMIT 1");
        $chk->execute([$userId]);
        if ($chk->fetchColumn()) {
            $this->db->prepare("UPDATE teacher_profiles SET profile_picture = ? WHERE user_id = ?")
                ->execute([$relPath, $userId]);
        } else {
            $this->db->prepare("INSERT INTO teacher_profiles (user_id, profile_picture) VALUES (?, ?)")
                ->execute([$userId, $relPath]);
        }

        $user['profile_picture'] = $relPath;
        $this->jsonResponse([
            'success' => true,
            'message' => 'Foto profil berhasil diperbarui.',
            'user' => $this->formatUserPayload($user),
        ]);
    }

    public function updatePassword(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];
        $input = $this->getJsonInput();

        $currentPass = (string)($input['current_password'] ?? '');
        $newPass = (string)($input['new_password'] ?? '');

        if ($currentPass === '' || strlen($newPass) < 6) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Password lama wajib diisi dan password baru minimal 6 karakter.',
            ], 400);
        }

        $stmt = $this->db->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $hash = (string)$stmt->fetchColumn();

        if (!$hash || !password_verify($currentPass, $hash)) {
            $this->jsonResponse(['success' => false, 'message' => 'Password lama tidak sesuai.'], 400);
        }

        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        $this->db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$newHash, $userId]);

        $this->jsonResponse([
            'success' => true,
            'message' => 'Password berhasil diperbarui.',
        ]);
    }

    public function dashboard(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];
        [$monthStart, $monthEnd] = $this->resolveMonthRange('');
        $dtStart = $monthStart . ' 00:00:00';
        $dtEnd = $monthEnd . ' 00:00:00';
        $yearId = function_exists('get_active_academic_year_id') ? get_active_academic_year_id() : 1;

        // 1. Presensi Smart Tap hari ini (index-friendly range scan)
        $todayStart = date('Y-m-d') . ' 00:00:00';
        $todayEnd = date('Y-m-d', strtotime('+1 day')) . ' 00:00:00';
        $stPresensi = $this->db->prepare("
            SELECT COUNT(*) as total,
                   SUM(CASE WHEN status = 'on_time' THEN 1 ELSE 0 END) as on_time,
                   SUM(CASE WHEN status IN ('late', 'very_late') THEN 1 ELSE 0 END) as late
            FROM smart_tap_logs
            WHERE person_type = 'teacher' AND person_id = ?
              AND tapped_at >= ? AND tapped_at < ?
        ");
        $stPresensi->execute([$userId, $todayStart, $todayEnd]);
        $presensiSummary = $stPresensi->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'on_time' => 0, 'late' => 0];

        // 2. Kehadiran mengajar bulan ini (index-friendly range scan)
        $stMengajar = $this->db->prepare("
            SELECT COUNT(*) as total,
                   SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir,
                   SUM(CASE WHEN status IN ('izin', 'sakit') THEN 1 ELSE 0 END) as izin_sakit,
                   SUM(CASE WHEN status = 'alpa' THEN 1 ELSE 0 END) as alpa
            FROM attendance_logs
            WHERE teacher_id = ? AND academic_year_id = ?
              AND date >= ? AND date < ?
        ");
        $stMengajar->execute([$userId, $yearId, $monthStart, $monthEnd]);
        $mengajarSummary = $stMengajar->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'hadir' => 0, 'izin_sakit' => 0, 'alpa' => 0];

        // 3. Tanqih bulan ini (cocokkan hari & guru pada jadwal aktif)
        $dayExpr = $this->sqlDayCaseExpr('t.date');
        $stTanqih = $this->db->prepare("
            SELECT COUNT(DISTINCT t.id) as verified_count
            FROM tanqih t
            WHERE t.academic_year_id = ? AND t.status = 'verified'
              AND t.date >= ? AND t.date < ?
              AND EXISTS (
                  SELECT 1 FROM schedules s
                  WHERE s.kelas_id = t.kelas_id
                    AND s.hour = t.hour
                    AND s.day = $dayExpr
                    AND s.academic_year_id = t.academic_year_id
                    AND s.teacher_id = ?
              )
        ");
        $stTanqih->execute([$yearId, $monthStart, $monthEnd, $userId]);
        $tanqihCount = (int)($stTanqih->fetchColumn() ?: 0);

        // 4. Jadwal mengajar hari ini
        $dayMap = [
            'Sun' => 'Ahad', 'Mon' => 'Senin', 'Tue' => 'Selasa',
            'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu'
        ];
        $todayName = $dayMap[date('D')] ?? 'Senin';

        $stToday = $this->db->prepare("
            SELECT s.hour, s.day, k.tingkat, k.abjad, sub.nama as mapel_nama
            FROM schedules s
            INNER JOIN (
                SELECT MAX(id) as max_id
                FROM schedules
                WHERE academic_year_id = ? AND day = ?
                GROUP BY kelas_id, day, hour
            ) latest ON s.id = latest.max_id
            JOIN kelas k ON s.kelas_id = k.id
            JOIN subjects sub ON s.subject_id = sub.id
            WHERE s.teacher_id = ? AND s.day = ?
            ORDER BY s.hour ASC
        ");
        $stToday->execute([$yearId, $todayName, $userId, $todayName]);
        $todaySchedules = $stToday->fetchAll(PDO::FETCH_ASSOC);

        $stNotif = $this->db->prepare("SELECT COUNT(*) FROM mobile_notifications WHERE user_id = ? AND is_read = 0");
        $stNotif->execute([$userId]);
        $unreadNotifications = (int)($stNotif->fetchColumn() ?: 0);

        $todaySubs = $this->db->prepare("
            SELECT COUNT(*) FROM teaching_substitutions ts
            JOIN teacher_leaves tl ON ts.leave_id = tl.id
            WHERE ts.substitute_teacher_id = ? AND tl.date = ? AND tl.academic_year_id = ?
        ");
        $todaySubs->execute([$userId, date('Y-m-d'), $yearId]);
        $todaySubsCount = (int)($todaySubs->fetchColumn() ?: 0);

        $this->jsonResponse([
            'success' => true,
            'user' => $this->formatUserPayload($user),
            'month_label' => date('F Y'),
            'today_day' => $todayName,
            'summary' => [
                'presensi_total' => (int)($presensiSummary['total'] ?? 0),
                'presensi_on_time' => (int)($presensiSummary['on_time'] ?? 0),
                'presensi_late' => (int)($presensiSummary['late'] ?? 0),
                'mengajar_total' => (int)($mengajarSummary['total'] ?? 0),
                'mengajar_hadir' => (int)($mengajarSummary['hadir'] ?? 0),
                'mengajar_izin_sakit' => (int)($mengajarSummary['izin_sakit'] ?? 0),
                'mengajar_alpa' => (int)($mengajarSummary['alpa'] ?? 0),
                'tanqih_verified' => $tanqihCount,
                'jadwal_hari_ini' => count($todaySchedules) + $todaySubsCount,
                'unread_notifications' => $unreadNotifications,
            ],
            'today_schedules' => $todaySchedules,
        ]);
    }

    public function presensi(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];
        $dateParam = trim((string)($_GET['date'] ?? ''));
        $month = trim((string)($_GET['month'] ?? ''));
        $limit = max(10, min(100, (int)($_GET['limit'] ?? 50)));
        $page = max(1, (int)($_GET['page'] ?? 1));
        $offset = ($page - 1) * $limit;

        $where = "l.person_type = 'teacher' AND l.person_id = ?";
        $params = [$userId];

        if ($dateParam !== '' || $month === '') {
            $today = date('Y-m-d');
            $targetDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateParam) ? $dateParam : $today;
            if ($targetDate > $today) {
                $targetDate = $today;
            }
            $where .= " AND l.tapped_at >= ? AND l.tapped_at < ?";
            $params[] = $targetDate . ' 00:00:00';
            $params[] = date('Y-m-d', strtotime($targetDate . ' +1 day')) . ' 00:00:00';
        } elseif (preg_match('/^\d{4}-\d{2}$/', $month)) {
            [$mStart, $mEnd] = $this->resolveMonthRange($month);
            $where .= " AND l.tapped_at >= ? AND l.tapped_at < ?";
            $params[] = $mStart . ' 00:00:00';
            $params[] = $mEnd . ' 00:00:00';
        }

        $sql = "SELECT l.id, l.tapped_at, l.status, l.note,
                       e.name as event_name, e.category as event_category, e.event_type,
                       d.device_name, d.location as device_location
                FROM smart_tap_logs l
                LEFT JOIN smart_tap_events e ON l.event_id = e.id
                LEFT JOIN smart_tap_devices d ON l.device_id = d.id
                WHERE $where
                ORDER BY l.tapped_at DESC
                LIMIT $limit OFFSET $offset";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        foreach ($rows as $row) {
            $cat = strtolower(trim((string)($row['event_category'] ?? '')));
            $evType = strtolower(trim((string)($row['event_type'] ?? '')));
            $evName = (string)($row['event_name'] ?? '');

            if ($cat === 'sholat' || stripos($evName, 'sholat') !== false) {
                $group = 'sholat';
            } elseif ($cat === 'incidental' || $cat === 'insidentil' || $evType === 'one_off') {
                $group = 'insidentil';
            } else {
                $group = 'kmi';
            }

            $ts = strtotime((string)($row['tapped_at'] ?? ''));
            $row['group_category'] = $group;
            $row['time_label'] = $ts ? date('H:i', $ts) : '-';
            $items[] = $row;
        }

        $this->jsonResponse([
            'success' => true,
            'page' => $page,
            'has_more' => (count($items) === $limit),
            'items' => $items,
        ]);
    }

    public function tanqih(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];
        $yearId = function_exists('get_active_academic_year_id') ? get_active_academic_year_id() : 1;
        $dateParam = trim((string)($_GET['date'] ?? ''));
        $month = trim((string)($_GET['month'] ?? ''));

        // Daily mode (default when date is passed or month is omitted)
        if ($dateParam !== '' || $month === '') {
            $today = date('Y-m-d');
            $targetDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateParam) ? $dateParam : $today;
            if ($targetDate > $today) {
                $targetDate = $today;
            }

            $dayMap = [
                'Sun' => 'Ahad', 'Mon' => 'Senin', 'Tue' => 'Selasa',
                'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu'
            ];
            $ts = strtotime($targetDate) ?: time();
            $dayName = $dayMap[date('D', $ts)] ?? 'Senin';

            // 1. Scheduled classes for this teacher on that weekday
            $stSched = $this->db->prepare("
                SELECT s.kelas_id, s.hour, k.tingkat, k.abjad, sub.nama as mapel_nama
                FROM schedules s
                INNER JOIN (
                    SELECT MAX(id) as max_id
                    FROM schedules
                    WHERE academic_year_id = ? AND day = ?
                    GROUP BY kelas_id, day, hour
                ) latest ON s.id = latest.max_id
                JOIN kelas k ON s.kelas_id = k.id
                JOIN subjects sub ON s.subject_id = sub.id
                WHERE s.teacher_id = ? AND s.day = ?
                ORDER BY s.hour ASC
            ");
            $stSched->execute([$yearId, $dayName, $userId, $dayName]);
            $schedRows = $stSched->fetchAll(PDO::FETCH_ASSOC);

            // 2. Tanqih records on that exact date
            $stTanqih = $this->db->prepare("
                SELECT t.id, t.kelas_id, t.date, t.hour, t.status, t.verified_at, t.note,
                       ver.nama as verifier_name
                FROM tanqih t
                LEFT JOIN users ver ON t.verifier_id = ver.id
                WHERE t.academic_year_id = ? AND t.date = ?
            ");
            $stTanqih->execute([$yearId, $targetDate]);
            $tanqihRows = $stTanqih->fetchAll(PDO::FETCH_ASSOC);

            $tanqihByKey = [];
            foreach ($tanqihRows as $tr) {
                $tanqihByKey[$tr['kelas_id'] . '_' . $tr['hour']] = $tr;
            }

            $merged = [];
            foreach ($schedRows as $sc) {
                $key = $sc['kelas_id'] . '_' . $sc['hour'];
                $tr = $tanqihByKey[$key] ?? null;
                $merged[] = [
                    'date' => $targetDate,
                    'hour' => (int)$sc['hour'],
                    'tingkat' => $sc['tingkat'],
                    'abjad' => $sc['abjad'],
                    'mapel_nama' => $sc['mapel_nama'],
                    'status' => $tr['status'] ?? 'belum',
                    'verifier_name' => $tr['verifier_name'] ?? null,
                    'verified_at' => $tr['verified_at'] ?? null,
                    'note' => $tr['note'] ?? null,
                ];
            }

            $this->jsonResponse([
                'success' => true,
                'date' => $targetDate,
                'day' => $dayName,
                'items' => $merged,
            ]);
            return;
        }

        $limit = max(10, min(100, (int)($_GET['limit'] ?? 50)));
        $page = max(1, (int)($_GET['page'] ?? 1));
        $offset = ($page - 1) * $limit;

        $dayExpr = $this->sqlDayCaseExpr('t.date');
        $where = "t.academic_year_id = ? AND s.teacher_id = ?";
        $params = [$yearId, $userId];
        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            [$mStart, $mEnd] = $this->resolveMonthRange($month);
            $where .= " AND t.date >= ? AND t.date < ?";
            $params[] = $mStart;
            $params[] = $mEnd;
        }

        $sql = "SELECT t.id, t.date, t.hour, t.status, t.verified_at,
                       k.tingkat, k.abjad,
                       MAX(sub.nama) as mapel_nama,
                       ver.nama as verifier_name
                FROM tanqih t
                JOIN schedules s ON t.kelas_id = s.kelas_id
                                 AND t.hour = s.hour
                                 AND s.day = $dayExpr
                                 AND t.academic_year_id = s.academic_year_id
                JOIN kelas k ON t.kelas_id = k.id
                JOIN subjects sub ON s.subject_id = sub.id
                LEFT JOIN users ver ON t.verifier_id = ver.id
                WHERE $where
                GROUP BY t.id, t.date, t.hour, t.status, t.verified_at, k.tingkat, k.abjad, ver.nama
                ORDER BY t.date DESC, t.hour ASC
                LIMIT $limit OFFSET $offset";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->jsonResponse([
            'success' => true,
            'page' => $page,
            'has_more' => (count($items) === $limit),
            'items' => $items,
        ]);
    }

    public function jadwal(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];
        $yearId = function_exists('get_active_academic_year_id') ? get_active_academic_year_id() : 1;

        $sql = "SELECT s.id, s.day, s.hour, k.tingkat, k.abjad, sub.nama as mapel_nama
                FROM schedules s
                INNER JOIN (
                    SELECT MAX(id) as max_id
                    FROM schedules
                    WHERE academic_year_id = ?
                    GROUP BY kelas_id, day, hour
                ) latest ON s.id = latest.max_id
                JOIN kelas k ON s.kelas_id = k.id
                JOIN subjects sub ON s.subject_id = sub.id
                WHERE s.teacher_id = ?
                ORDER BY FIELD(s.day, 'Sabtu', 'Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'), s.hour ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$yearId, $userId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Merge upcoming 7-day teaching substitutions assigned to this teacher
        $today = date('Y-m-d');
        $endDate = date('Y-m-d', strtotime('+6 days'));
        $daysIndo = ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        $stSub = $this->db->prepare("
            SELECT ts.id, tl.date as substitute_date, ts.hour,
                   k.tingkat, k.abjad, sub.nama as mapel_nama,
                   u.nama as original_teacher_name
            FROM teaching_substitutions ts
            JOIN teacher_leaves tl ON ts.leave_id = tl.id
            JOIN kelas k ON ts.kelas_id = k.id
            JOIN subjects sub ON ts.subject_id = sub.id
            LEFT JOIN users u ON tl.teacher_id = u.id
            WHERE ts.substitute_teacher_id = ?
              AND tl.academic_year_id = ?
              AND tl.date >= ? AND tl.date <= ?
            ORDER BY tl.date ASC, ts.hour ASC
        ");
        $stSub->execute([$userId, $yearId, $today, $endDate]);
        foreach ($stSub->fetchAll(PDO::FETCH_ASSOC) as $sub) {
            $ts = strtotime((string)$sub['substitute_date']) ?: time();
            $dayName = $daysIndo[(int)date('w', $ts)] ?? 'Senin';
            $items[] = [
                'id' => 'sub_' . $sub['id'],
                'day' => $dayName,
                'hour' => (int)$sub['hour'],
                'tingkat' => $sub['tingkat'],
                'abjad' => $sub['abjad'],
                'mapel_nama' => $sub['mapel_nama'],
                'is_substitute' => true,
                'substitute_date' => $sub['substitute_date'],
                'substitute_date_label' => $this->formatIndonesianDate((string)$sub['substitute_date']),
                'original_teacher_name' => (string)($sub['original_teacher_name'] ?? ''),
            ];
        }

        $this->jsonResponse([
            'success' => true,
            'items' => $items,
        ]);
    }

    public function absensiMengajar(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];
        $yearId = function_exists('get_active_academic_year_id') ? get_active_academic_year_id() : 1;
        $dateParam = trim((string)($_GET['date'] ?? ''));
        $month = trim((string)($_GET['month'] ?? ''));

        // Daily mode (default when date is passed or month is omitted)
        if ($dateParam !== '' || $month === '') {
            $today = date('Y-m-d');
            $targetDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateParam) ? $dateParam : $today;
            if ($targetDate > $today) {
                $targetDate = $today;
            }

            $dayMap = [
                'Sun' => 'Ahad', 'Mon' => 'Senin', 'Tue' => 'Selasa',
                'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu'
            ];
            $ts = strtotime($targetDate) ?: time();
            $dayName = $dayMap[date('D', $ts)] ?? 'Senin';

            // 1. Scheduled classes for this teacher on that weekday
            $stSched = $this->db->prepare("
                SELECT s.kelas_id, s.hour, k.tingkat, k.abjad, sub.nama as mapel_nama
                FROM schedules s
                INNER JOIN (
                    SELECT MAX(id) as max_id
                    FROM schedules
                    WHERE academic_year_id = ? AND day = ?
                    GROUP BY kelas_id, day, hour
                ) latest ON s.id = latest.max_id
                JOIN kelas k ON s.kelas_id = k.id
                JOIN subjects sub ON s.subject_id = sub.id
                WHERE s.teacher_id = ? AND s.day = ?
                ORDER BY s.hour ASC
            ");
            $stSched->execute([$yearId, $dayName, $userId, $dayName]);
            $schedRows = $stSched->fetchAll(PDO::FETCH_ASSOC);

            // 2. Attendance logs for this teacher on that exact date
            $stLogs = $this->db->prepare("
                SELECT a.id, a.kelas_id, a.date, a.hour, a.status, a.note, a.updated_at,
                       k.tingkat, k.abjad, sub_u.nama as substitute_name
                FROM attendance_logs a
                JOIN kelas k ON a.kelas_id = k.id
                LEFT JOIN users sub_u ON a.substitute_teacher_id = sub_u.id
                WHERE a.teacher_id = ? AND a.academic_year_id = ? AND a.date = ?
                ORDER BY a.hour ASC
            ");
            $stLogs->execute([$userId, $yearId, $targetDate]);
            $logRows = $stLogs->fetchAll(PDO::FETCH_ASSOC);

            $logsByKey = [];
            foreach ($logRows as $lg) {
                $logsByKey[$lg['kelas_id'] . '_' . $lg['hour']] = $lg;
            }

            $merged = [];
            $seenKeys = [];
            foreach ($schedRows as $sc) {
                $key = $sc['kelas_id'] . '_' . $sc['hour'];
                $seenKeys[$key] = true;
                $lg = $logsByKey[$key] ?? null;
                $merged[] = [
                    'date' => $targetDate,
                    'hour' => (int)$sc['hour'],
                    'tingkat' => $sc['tingkat'],
                    'abjad' => $sc['abjad'],
                    'mapel_nama' => $sc['mapel_nama'],
                    'status' => $lg['status'] ?? 'belum',
                    'note' => $lg['note'] ?? null,
                    'substitute_name' => $lg['substitute_name'] ?? null,
                    'updated_at' => $lg['updated_at'] ?? null,
                ];
            }

            foreach ($logRows as $lg) {
                $key = $lg['kelas_id'] . '_' . $lg['hour'];
                if (!isset($seenKeys[$key])) {
                    $merged[] = [
                        'date' => $targetDate,
                        'hour' => (int)$lg['hour'],
                        'tingkat' => $lg['tingkat'],
                        'abjad' => $lg['abjad'],
                        'mapel_nama' => 'KBM',
                        'status' => $lg['status'],
                        'note' => $lg['note'],
                        'substitute_name' => $lg['substitute_name'],
                        'updated_at' => $lg['updated_at'],
                    ];
                }
            }

            usort($merged, fn($a, $b) => ($a['hour'] <=> $b['hour']));

            $this->jsonResponse([
                'success' => true,
                'date' => $targetDate,
                'day' => $dayName,
                'items' => $merged,
            ]);
            return;
        }

        $limit = max(10, min(100, (int)($_GET['limit'] ?? 50)));
        $page = max(1, (int)($_GET['page'] ?? 1));
        $offset = ($page - 1) * $limit;

        $dayExpr = $this->sqlDayCaseExpr('a.date');
        $where = "a.teacher_id = ? AND a.academic_year_id = ?";
        $params = [$userId, $yearId];
        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            [$mStart, $mEnd] = $this->resolveMonthRange($month);
            $where .= " AND a.date >= ? AND a.date < ?";
            $params[] = $mStart;
            $params[] = $mEnd;
        }

        $sql = "SELECT a.id, a.date, a.hour, a.status, a.note, a.updated_at,
                       k.tingkat, k.abjad,
                       MAX(sub.nama) as mapel_nama,
                       sub_u.nama as substitute_name
                FROM attendance_logs a
                JOIN kelas k ON a.kelas_id = k.id
                LEFT JOIN schedules s ON a.kelas_id = s.kelas_id
                                      AND a.hour = s.hour
                                      AND s.day = $dayExpr
                                      AND a.academic_year_id = s.academic_year_id
                LEFT JOIN subjects sub ON s.subject_id = sub.id
                LEFT JOIN users sub_u ON a.substitute_teacher_id = sub_u.id
                WHERE $where
                GROUP BY a.id, a.date, a.hour, a.status, a.note, a.updated_at, k.tingkat, k.abjad, sub_u.nama
                ORDER BY a.date DESC, a.hour ASC
                LIMIT $limit OFFSET $offset";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->jsonResponse([
            'success' => true,
            'page' => $page,
            'has_more' => (count($items) === $limit),
            'items' => $items,
        ]);
    }

    public function notifications(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];

        $st = $this->db->prepare("
            SELECT id, title, body, category, is_read, read_at, created_at
            FROM mobile_notifications
            WHERE user_id = ?
            ORDER BY created_at DESC, id DESC
            LIMIT 50
        ");
        $st->execute([$userId]);
        $items = $st->fetchAll(PDO::FETCH_ASSOC);

        $stUnread = $this->db->prepare("SELECT COUNT(*) FROM mobile_notifications WHERE user_id = ? AND is_read = 0");
        $stUnread->execute([$userId]);
        $unread = (int)($stUnread->fetchColumn() ?: 0);

        $this->jsonResponse([
            'success' => true,
            'unread_count' => $unread,
            'items' => $items,
        ]);
    }

    public function markNotificationRead(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];
        $input = $this->getJsonInput();
        $markAll = !empty($input['all']);
        $id = (int)($input['id'] ?? 0);

        if ($markAll) {
            $this->db->prepare("
                UPDATE mobile_notifications
                SET is_read = 1, read_at = COALESCE(read_at, NOW())
                WHERE user_id = ? AND is_read = 0
            ")->execute([$userId]);
        } elseif ($id > 0) {
            $this->db->prepare("
                UPDATE mobile_notifications
                SET is_read = 1, read_at = COALESCE(read_at, NOW())
                WHERE id = ? AND user_id = ?
            ")->execute([$id, $userId]);
        }

        $stUnread = $this->db->prepare("SELECT COUNT(*) FROM mobile_notifications WHERE user_id = ? AND is_read = 0");
        $stUnread->execute([$userId]);
        $unread = (int)($stUnread->fetchColumn() ?: 0);

        $this->jsonResponse([
            'success' => true,
            'unread_count' => $unread,
        ]);
    }

    public function registerFcmToken(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];
        $input = $this->getJsonInput();

        $fcmToken = trim((string)($input['fcm_token'] ?? ''));
        $platform = trim((string)($input['platform'] ?? 'android'));
        if ($fcmToken === '' || strlen($fcmToken) > 512) {
            $this->jsonResponse(['success' => false, 'message' => 'FCM token tidak valid.'], 400);
        }

        $st = $this->db->prepare("
            INSERT INTO mobile_fcm_tokens (user_id, fcm_token, platform, updated_at)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), platform = VALUES(platform), updated_at = NOW()
        ");
        $st->execute([$userId, $fcmToken, substr($platform, 0, 20)]);

        $this->jsonResponse(['success' => true, 'message' => 'FCM token terdaftar.']);
    }

    public function sendTestNotification(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];

        require_once __DIR__ . '/../../helpers/fcm_helper.php';
        $result = fcm_send_to_user(
            $this->db,
            $userId,
            'Tes Notifikasi Darussalam Mobile',
            'Alhamdulillah, push notification dari server KMI berhasil terhubung ke perangkat Anda.',
            'info'
        );

        $this->jsonResponse([
            'success' => true,
            'result' => $result,
        ]);
    }

    public function kalenderAkademik(): void
    {
        $this->requireMobileAuth();
        $monthParam = trim((string)($_GET['month'] ?? date('Y-m')));
        [$monthStart, $monthEnd] = $this->resolveMonthRange($monthParam);
        $yearId = function_exists('get_active_academic_year_id') ? get_active_academic_year_id() : 1;

        $st = $this->db->prepare("
            SELECT id, tanggal_mulai, tanggal_selesai, keterangan, kategori
            FROM academic_calendar_events
            WHERE academic_year_id = ?
              AND tanggal_mulai < ?
              AND COALESCE(tanggal_selesai, tanggal_mulai) >= ?
            ORDER BY tanggal_mulai ASC, id ASC
        ");
        $st->execute([$yearId, $monthEnd, $monthStart]);
        $items = $st->fetchAll(PDO::FETCH_ASSOC);

        $this->jsonResponse([
            'success' => true,
            'month' => substr($monthStart, 0, 7),
            'items' => $items,
        ]);
    }

    public function berita(): void
    {
        $this->requireMobileAuth();

        $limit = max(1, min(20, (int)($_GET['limit'] ?? 5)));
        $page = max(1, (int)($_GET['page'] ?? 1));
        $forceRefresh = !empty($_GET['refresh']);

        $cacheFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . "kmi_mobile_berita_v2_p{$page}_l{$limit}.json";
        $cacheTtl = 900; // 15 menit

        if (!$forceRefresh && is_file($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTtl) {
            $cached = json_decode((string)file_get_contents($cacheFile), true);
            if (is_array($cached)) {
                $this->jsonResponse([
                    'success' => true,
                    'cached' => true,
                    'has_more' => count($cached) >= $limit,
                    'items' => $cached,
                ]);
            }
        }

        $wpUrl = "https://darussalambogor.ac.id/wp-json/wp/v2/posts?categories=4&_embed&per_page={$limit}&page={$page}";
        $rawJson = $this->fetchExternalJson($wpUrl);
        $posts = $rawJson !== null ? json_decode($rawJson, true) : null;

        if (!is_array($posts)) {
            if ($page > 1) {
                $this->jsonResponse([
                    'success' => true,
                    'cached' => false,
                    'has_more' => false,
                    'items' => [],
                ]);
            }
            if (is_file($cacheFile)) {
                $stale = json_decode((string)file_get_contents($cacheFile), true);
                if (is_array($stale)) {
                    $this->jsonResponse([
                        'success' => true,
                        'cached' => true,
                        'has_more' => count($stale) >= $limit,
                        'items' => $stale,
                    ]);
                }
            }
            $this->jsonResponse([
                'success' => false,
                'message' => 'Gagal memuat berita dari darussalambogor.ac.id.',
            ], 502);
        }

        $items = [];
        foreach ($posts as $post) {
            if (!is_array($post)) {
                continue;
            }
            $title = $this->cleanWpText((string)($post['title']['rendered'] ?? ''));
            $excerpt = $this->cleanWpText((string)($post['excerpt']['rendered'] ?? ''));
            $dateStr = (string)($post['date'] ?? '');
            $media = $post['_embedded']['wp:featuredmedia'][0] ?? null;
            $image = null;
            if (is_array($media)) {
                $image = $media['media_details']['sizes']['medium_large']['source_url']
                    ?? $media['media_details']['sizes']['large']['source_url']
                    ?? $media['source_url']
                    ?? null;
            }
            $author = (string)($post['_embedded']['author'][0]['name'] ?? 'Tim Redaksi');
            $contentHtml = (string)($post['content']['rendered'] ?? '');
            $proxiedImage = $image ? ('/api/mobile/berita/image?url=' . rawurlencode($image)) : null;

            $items[] = [
                'id' => (int)($post['id'] ?? 0),
                'title' => $title,
                'date' => $dateStr,
                'date_label' => $this->formatIndonesianDate($dateStr),
                'author' => $author !== '' ? $author : 'Tim Redaksi',
                'image' => $proxiedImage,
                'excerpt' => $excerpt,
                'link' => (string)($post['link'] ?? ''),
                'blocks' => $this->parseWpContentBlocks($contentHtml, $image),
            ];
        }

        @file_put_contents($cacheFile, json_encode($items, JSON_UNESCAPED_UNICODE));

        $this->jsonResponse([
            'success' => true,
            'cached' => false,
            'has_more' => count($items) >= $limit,
            'items' => $items,
        ]);
    }

    private function fetchExternalJson(string $url): ?string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_USERAGENT => 'DarussalamMobile/1.0',
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ]);
            $body = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            unset($ch);
            if ($body !== false && $code >= 200 && $code < 300) {
                return (string)$body;
            }
        }
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 8,
                'header' => "User-Agent: DarussalamMobile/1.0\r\nAccept: application/json\r\n",
            ],
        ]);
        $fallback = @file_get_contents($url, false, $ctx);
        return $fallback !== false ? $fallback : null;
    }

    private function cleanWpText(string $html): string
    {
        $text = strip_tags($html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        return trim($text);
    }

    private function formatIndonesianDate(string $isoDate): string
    {
        $ts = strtotime($isoDate);
        if ($ts === false) {
            return '';
        }
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $d = date('d', $ts);
        $m = $months[(int)date('n', $ts)] ?? date('M', $ts);
        $y = date('Y', $ts);
        return "{$d} {$m} {$y}";
    }

    private function parseWpContentBlocks(string $html, ?string $featuredImage = null): array
    {
        if (trim($html) === '') {
            return [];
        }
        $blocks = [];
        $seenImages = [];
        if ($featuredImage) {
            $seenImages[$featuredImage] = true;
        }

        if (class_exists(\DOMDocument::class)) {
            $prev = libxml_use_internal_errors(true);
            $dom = new \DOMDocument();
            $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            libxml_clear_errors();
            libxml_use_internal_errors($prev);

            $xpath = new \DOMXPath($dom);
            $nodes = $xpath->query('//h1|//h2|//h3|//h4|//p|//li|//blockquote|//img');
            if ($nodes !== false) {
                foreach ($nodes as $node) {
                    $tag = strtolower($node->nodeName);
                    if ($tag === 'img') {
                        if ($node instanceof \DOMElement) {
                            $src = trim((string)$node->getAttribute('src'));
                            if ($src !== '' && empty($seenImages[$src])) {
                                $seenImages[$src] = true;
                                $blocks[] = [
                                    'type' => 'image',
                                    'url' => '/api/mobile/berita/image?url=' . rawurlencode($src),
                                ];
                            }
                        }
                        continue;
                    }
                    // Skip nested <p> inside <blockquote> or <li>
                    if ($tag === 'p' && $node->parentNode && in_array(strtolower($node->parentNode->nodeName), ['blockquote', 'li'], true)) {
                        continue;
                    }
                    $text = $this->cleanWpText($node->textContent ?? '');
                    if ($text === '') {
                        continue;
                    }
                    if (in_array($tag, ['h1', 'h2', 'h3', 'h4'], true)) {
                        $blocks[] = ['type' => 'heading', 'text' => $text];
                    } elseif ($tag === 'li') {
                        $blocks[] = ['type' => 'paragraph', 'text' => '• ' . $text];
                    } elseif ($tag === 'blockquote') {
                        $blocks[] = ['type' => 'quote', 'text' => $text];
                    } else {
                        $blocks[] = ['type' => 'paragraph', 'text' => $text];
                    }
                }
            }
        }

        if (empty($blocks)) {
            $plain = $this->cleanWpText($html);
            if ($plain !== '') {
                $blocks[] = ['type' => 'paragraph', 'text' => $plain];
            }
        }
        return $blocks;
    }

    public function beritaImage(): void
    {
        $url = trim((string)($_GET['url'] ?? ''));
        if (strpos($url, 'https://darussalambogor.ac.id/wp-content/uploads/') !== 0) {
            http_response_code(400);
            exit('Invalid image URL');
        }

        $body = null;
        $contentType = 'image/jpeg';

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_USERAGENT => 'DarussalamMobile/1.0',
            ]);
            $resp = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $ct = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
            unset($ch);
            if ($resp !== false && $code >= 200 && $code < 300) {
                $body = (string)$resp;
                if ($ct !== '') {
                    $contentType = explode(';', $ct)[0];
                }
            }
        }

        if ($body === null) {
            http_response_code(502);
            exit('Failed to fetch image');
        }

        header('Access-Control-Allow-Origin: *');
        header('Content-Type: ' . $contentType);
        header('Cache-Control: public, max-age=604800');
        echo $body;
        exit;
    }

    public function studentDevelopmentList(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];
        $role = strtolower((string)($user['role'] ?? ''));

        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = max(1, min(30, (int)($_GET['limit'] ?? 15)));
        $offset = ($page - 1) * $limit;

        $model = new \App\Modules\StudentDevelopment\Models\DevelopmentModel();
        $filters = $role === 'admin' ? [] : ['teacher_id' => $userId];
        $rows = $model->getObservations($filters, $limit, $offset);
        $total = (int)$model->countObservations($filters);

        $items = [];
        foreach ($rows as $r) {
            $isCollective = empty($r['student_id']);
            $kelasLabel = trim((string)($r['tingkat'] ?? '') . '-' . (string)($r['abjad'] ?? ''), '-');
            $targetLabel = $isCollective
                ? ('Kolektif Kelas ' . ($kelasLabel !== '' ? $kelasLabel : '-'))
                : (string)($r['student_name'] ?? 'Santri');

            $items[] = [
                'id' => (int)($r['id'] ?? 0),
                'student_id' => !empty($r['student_id']) ? (int)$r['student_id'] : null,
                'kelas_id' => !empty($r['kelas_id']) ? (int)$r['kelas_id'] : null,
                'is_collective' => $isCollective,
                'target_label' => $targetLabel,
                'kelas_label' => $kelasLabel,
                'type' => (string)($r['type'] ?? 'Informasi'),
                'category_id' => (int)($r['category_id'] ?? 0),
                'category_name' => (string)($r['category_name'] ?? 'Umum'),
                'category_color' => (string)($r['category_color'] ?? '#64748b'),
                'content' => (string)($r['content'] ?? ''),
                'context' => (string)($r['context'] ?? ''),
                'subject_name' => (string)($r['subject_name'] ?? ''),
                'teacher_name' => (string)($r['teacher_name'] ?? ''),
                'observation_date' => (string)($r['observation_date'] ?? ''),
                'date_label' => $this->formatIndonesianDate((string)($r['observation_date'] ?? '')),
                'response_count' => (int)($r['response_count'] ?? 0),
            ];
        }

        $this->jsonResponse([
            'success' => true,
            'page' => $page,
            'total' => $total,
            'has_more' => ($offset + count($items)) < $total,
            'items' => $items,
        ]);
    }

    public function studentDevelopmentOptions(): void
    {
        $this->requireMobileAuth();

        $model = new \App\Modules\StudentDevelopment\Models\DevelopmentModel();
        $categories = $model->getCategories();
        $studentsRaw = $model->getStudentsForSelect();

        $kelasModel = new \App\Models\KelasModel();
        $classesRaw = $kelasModel->findAllActive();

        $subjectModel = new \App\Models\SubjectModel();
        $subjectsRaw = $subjectModel->findAll();

        $students = array_map(static function (array $s): array {
            $kelasLabel = trim((string)($s['tingkat'] ?? '') . '-' . (string)($s['abjad'] ?? ''), '-');
            return [
                'id' => (int)$s['id'],
                'nama' => (string)$s['nama'],
                'nis' => (string)($s['nis'] ?? ''),
                'kelas_id' => !empty($s['kelas_id']) ? (int)$s['kelas_id'] : null,
                'kelas_label' => $kelasLabel,
            ];
        }, $studentsRaw);

        $classes = array_map(static function (array $k): array {
            $label = trim((string)($k['tingkat'] ?? '') . '-' . (string)($k['abjad'] ?? ''), '-');
            return [
                'id' => (int)$k['id'],
                'label' => $label,
            ];
        }, $classesRaw);

        $subjects = array_map(static function (array $sub): array {
            return [
                'id' => (int)$sub['id'],
                'nama' => (string)$sub['nama'],
            ];
        }, $subjectsRaw);

        $this->jsonResponse([
            'success' => true,
            'categories' => $categories,
            'classes' => $classes,
            'students' => $students,
            'subjects' => $subjects,
        ]);
    }

    public function studentDevelopmentStore(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];
        $input = $this->getJsonInput();

        $targetType = ($input['target_type'] ?? 'student') === 'class' ? 'class' : 'student';
        $studentIds = is_array($input['student_ids'] ?? null)
            ? array_values(array_filter(array_map('intval', $input['student_ids']), static fn (int $id): bool => $id > 0))
            : [];
        $kelasId = !empty($input['kelas_id']) ? (int)$input['kelas_id'] : null;
        $type = trim((string)($input['type'] ?? ''));
        $categoryId = (int)($input['category_id'] ?? 0);
        $content = trim((string)($input['content'] ?? ''));
        $context = trim((string)($input['context'] ?? ''));
        $subjectId = !empty($input['subject_id']) ? (int)$input['subject_id'] : null;
        $observationDate = trim((string)($input['observation_date'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $observationDate)) {
            $observationDate = date('Y-m-d');
        }

        if (!in_array($type, ['Positif', 'Perhatian', 'Informasi'], true)) {
            $this->jsonResponse(['success' => false, 'message' => 'Tipe observasi tidak valid.'], 400);
        }
        if ($categoryId <= 0 || $content === '') {
            $this->jsonResponse(['success' => false, 'message' => 'Kategori dan catatan observasi wajib diisi.'], 400);
        }
        if ($targetType === 'student' && empty($studentIds)) {
            $this->jsonResponse(['success' => false, 'message' => 'Pilih minimal satu santri.'], 400);
        }
        if ($targetType === 'class' && !$kelasId) {
            $this->jsonResponse(['success' => false, 'message' => 'Pilih kelas untuk observasi kolektif.'], 400);
        }

        $model = new \App\Modules\StudentDevelopment\Models\DevelopmentModel();
        $saved = 0;

        if ($targetType === 'student') {
            foreach ($studentIds as $studentId) {
                $ok = $model->storeObservation([
                    'student_id' => $studentId,
                    'teacher_id' => $userId,
                    'type' => $type,
                    'category_id' => $categoryId,
                    'content' => $content,
                    'context' => $context,
                    'kelas_id' => $kelasId,
                    'subject_id' => $subjectId,
                    'observation_date' => $observationDate,
                ]);
                if ($ok) {
                    $saved++;
                }
            }
        } else {
            $ok = $model->storeObservation([
                'student_id' => null,
                'teacher_id' => $userId,
                'type' => $type,
                'category_id' => $categoryId,
                'content' => $content,
                'context' => $context,
                'kelas_id' => $kelasId,
                'subject_id' => $subjectId,
                'observation_date' => $observationDate,
            ]);
            if ($ok) {
                $saved = 1;
            }
        }

        if ($saved <= 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan catatan observasi.'], 500);
        }

        $this->jsonResponse([
            'success' => true,
            'message' => "$saved catatan observasi berhasil disimpan.",
            'saved' => $saved,
        ]);
    }

    public function studentDevelopmentDetail(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];
        $role = strtolower((string)($user['role'] ?? ''));
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            $this->jsonResponse(['success' => false, 'message' => 'ID observasi tidak valid.'], 400);
        }

        $model = new \App\Modules\StudentDevelopment\Models\DevelopmentModel();
        $obs = $model->getObservationById($id);
        if (!$obs) {
            $this->jsonResponse(['success' => false, 'message' => 'Catatan observasi tidak ditemukan.'], 404);
        }
        if ($role !== 'admin' && (int)$obs['teacher_id'] !== $userId) {
            $this->jsonResponse(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $isCollective = empty($obs['student_id']);
        $kelasLabel = trim((string)($obs['tingkat'] ?? '') . '-' . (string)($obs['abjad'] ?? ''), '-');
        $responsesRaw = $model->getResponsesForObservation($id);
        $responses = array_map(function (array $r): array {
            $ts = strtotime((string)($r['created_at'] ?? ''));
            return [
                'id' => (int)($r['id'] ?? 0),
                'user_name' => (string)($r['user_name'] ?? 'Pengguna'),
                'user_role' => (string)($r['user_role'] ?? ''),
                'content' => (string)($r['content'] ?? ''),
                'date_label' => $ts ? date('d M Y H:i', $ts) : '',
            ];
        }, $responsesRaw);

        $this->jsonResponse([
            'success' => true,
            'observation' => [
                'id' => (int)$obs['id'],
                'is_collective' => $isCollective,
                'target_label' => $isCollective
                    ? ('Kolektif Kelas ' . ($kelasLabel !== '' ? $kelasLabel : '-'))
                    : (string)($obs['student_name'] ?? 'Santri'),
                'kelas_label' => $kelasLabel,
                'type' => (string)($obs['type'] ?? 'Informasi'),
                'category_name' => (string)($obs['category_name'] ?? 'Umum'),
                'content' => (string)($obs['content'] ?? ''),
                'context' => (string)($obs['context'] ?? ''),
                'subject_name' => (string)($obs['subject_name'] ?? ''),
                'teacher_name' => (string)($obs['teacher_name'] ?? ''),
                'date_label' => $this->formatIndonesianDate((string)($obs['observation_date'] ?? '')),
            ],
            'responses' => $responses,
        ]);
    }

    public function studentDevelopmentRespond(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];
        $role = strtolower((string)($user['role'] ?? ''));
        $input = $this->getJsonInput();

        $obsId = (int)($input['observation_id'] ?? 0);
        $text = trim((string)($input['response_text'] ?? ''));
        if ($obsId <= 0 || $text === '') {
            $this->jsonResponse(['success' => false, 'message' => 'Tanggapan wajib diisi.'], 400);
        }

        $model = new \App\Modules\StudentDevelopment\Models\DevelopmentModel();
        $obs = $model->getObservationById($obsId);
        if (!$obs) {
            $this->jsonResponse(['success' => false, 'message' => 'Catatan observasi tidak ditemukan.'], 404);
        }
        if ($role !== 'admin' && (int)$obs['teacher_id'] !== $userId) {
            $this->jsonResponse(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $ok = $model->addResponse($obsId, $userId, $text);
        if (!$ok) {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan tanggapan.'], 500);
        }

        $this->jsonResponse(['success' => true, 'message' => 'Tanggapan berhasil ditambahkan.']);
    }

    public function piketKeliling(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];
        $role = strtolower((string)($user['role'] ?? ''));
        $isAdmin = ($role === 'admin');
        $yearId = function_exists('get_active_academic_year_id') ? get_active_academic_year_id() : 1;

        $today = date('Y-m-d');
        $daysIndo = ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $dayName = $daysIndo[(int)date('w', strtotime($today))] ?? 'Sabtu';

        $assignedSessions = [];
        if ($isAdmin) {
            $assignedSessions = [1, 2, 3, 4];
        } else {
            $stPiket = $this->db->prepare("
                SELECT DISTINCT session
                FROM piket_schedule
                WHERE user_id = ? AND day = ? AND type = 'keliling' AND academic_year_id = ?
            ");
            $stPiket->execute([$userId, $dayName, $yearId]);
            $assignedSessions = array_map('intval', $stPiket->fetchAll(PDO::FETCH_COLUMN));
        }

        if (empty($assignedSessions)) {
            $this->jsonResponse([
                'success' => true,
                'authorized' => false,
                'date' => $today,
                'day_name' => $dayName,
                'message' => 'Halaman ini hanya untuk petugas Piket Keliling hari ini. Jika ingin melihat absensi Anda, buka menu Absensi Mengajar.',
            ]);
        }

        $attendanceModel = new \App\Models\AttendanceModel();
        $schedule = $attendanceModel->getDailyScheduleWithAttendance($today);

        // Detect active lesson hour
        $settingModel = new \App\Models\SettingModel();
        $hoursConfig = $settingModel->getTvHours();
        $currentTime = date('H:i');
        $currentHour = null;
        foreach ($hoursConfig as $row) {
            if (($row['type'] ?? '') === 'jam' && $currentTime >= ($row['start'] ?? '') && $currentTime <= ($row['end'] ?? '')) {
                $currentHour = (int)$row['value'];
                break;
            }
        }

        // Active teachers for substitute picker
        $stTeachers = $this->db->prepare("
            SELECT DISTINCT u.id, u.nama
            FROM users u
            JOIN schedules s ON u.id = s.teacher_id
            WHERE s.academic_year_id = ?
            ORDER BY u.nama ASC
        ");
        $stTeachers->execute([$yearId]);
        $teachers = $stTeachers->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        foreach ($schedule as $row) {
            $hour = (int)($row['hour'] ?? 0);
            $session = function_exists('get_piket_session_from_hour') ? get_piket_session_from_hour($hour) : null;
            $inAssignedSession = $isAdmin || ($session !== null && in_array((int)$session, $assignedSessions, true));
            $canRecord = $isAdmin || ($inAssignedSession && $currentHour !== null && $hour === $currentHour);
            $att = $row['attendance'] ?? null;

            $items[] = [
                'kelas_id' => (int)($row['kelas_id'] ?? 0),
                'hour' => $hour,
                'kelas_label' => trim((string)($row['tingkat'] ?? '') . '-' . (string)($row['abjad'] ?? ''), '-'),
                'mapel_nama' => (string)($row['mapel_nama'] ?? '-'),
                'teacher_id' => (int)($row['teacher_id'] ?? 0),
                'teacher_nama' => (string)($row['teacher_nama'] ?? '-'),
                'is_assigned_session' => $inAssignedSession,
                'can_record' => $canRecord,
                'status' => $att['status'] ?? null,
                'ketepatan' => $att['ketepatan'] ?? null,
                'jam_datang' => $att['jam_datang'] ?? null,
                'pengajar_pengganti' => !empty($att['pengajar_pengganti']) ? (int)$att['pengajar_pengganti'] : null,
                'substitute_name' => $row['substitute_name'] ?? null,
            ];
        }

        $this->jsonResponse([
            'success' => true,
            'authorized' => true,
            'is_admin' => $isAdmin,
            'date' => $today,
            'day_name' => $dayName,
            'date_label' => $this->formatIndonesianDate($today),
            'current_hour' => $currentHour,
            'assigned_sessions' => $assignedSessions,
            'items' => $items,
            'teachers' => array_map(static fn (array $t): array => [
                'id' => (int)$t['id'],
                'nama' => (string)$t['nama'],
            ], $teachers),
        ]);
    }

    public function piketKelilingStore(): void
    {
        $user = $this->requireMobileAuth();
        $userId = (int)$user['id'];
        $role = strtolower((string)($user['role'] ?? ''));
        $isAdmin = ($role === 'admin');
        $input = $this->getJsonInput();

        $today = date('Y-m-d');
        $date = trim((string)($input['date'] ?? $today));
        $kelasId = (int)($input['kelas_id'] ?? 0);
        $hour = (int)($input['hour'] ?? 0);
        $teacherId = (int)($input['teacher_id'] ?? 0);
        $status = trim((string)($input['status'] ?? ''));
        $ketepatan = $input['ketepatan'] ?? null;
        $jamDatang = $input['jam_datang'] ?? null;
        $pengajarPengganti = !empty($input['pengajar_pengganti']) ? (int)$input['pengajar_pengganti'] : null;

        if ($kelasId <= 0 || $hour <= 0 || $teacherId <= 0 || !in_array($status, ['hadir', 'izin', 'sakit', 'alpa'], true)) {
            $this->jsonResponse(['success' => false, 'message' => 'Data absensi tidak lengkap atau tidak valid.'], 400);
        }

        if (!$isAdmin) {
            if ($date !== $today) {
                $this->jsonResponse(['success' => false, 'message' => 'Petugas piket keliling hanya dapat mencatat absensi pada hari ini.'], 403);
            }
            $yearId = function_exists('get_active_academic_year_id') ? get_active_academic_year_id() : 1;
            $daysIndo = ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $dayName = $daysIndo[(int)date('w', strtotime($today))] ?? '';
            $session = function_exists('get_piket_session_from_hour') ? get_piket_session_from_hour($hour) : null;
            if ($session === null) {
                $this->jsonResponse(['success' => false, 'message' => 'Jam pelajaran di luar sesi piket.'], 403);
            }
            $stCheck = $this->db->prepare("
                SELECT id FROM piket_schedule
                WHERE user_id = ? AND day = ? AND type = 'keliling' AND session = ? AND academic_year_id = ?
                LIMIT 1
            ");
            $stCheck->execute([$userId, $dayName, $session, $yearId]);
            if (!$stCheck->fetch()) {
                $this->jsonResponse(['success' => false, 'message' => 'Anda tidak bertugas sebagai Piket Keliling pada sesi ini.'], 403);
            }

            $settingModel = new \App\Models\SettingModel();
            $hoursConfig = $settingModel->getTvHours();
            $currentTime = date('H:i');
            $currentHour = null;
            foreach ($hoursConfig as $row) {
                if (($row['type'] ?? '') === 'jam' && $currentTime >= ($row['start'] ?? '') && $currentTime <= ($row['end'] ?? '')) {
                    $currentHour = (int)$row['value'];
                    break;
                }
            }
            if ($currentHour === null || $hour !== $currentHour) {
                $this->jsonResponse(['success' => false, 'message' => "Jam ke-$hour tidak sedang berlangsung."], 403);
            }
        }

        $attendanceModel = new \App\Models\AttendanceModel();
        try {
            $attendanceModel->saveAttendance([
                'date' => $date,
                'kelas_id' => $kelasId,
                'hour' => $hour,
                'teacher_id' => $teacherId,
                'status' => $status,
                'ketepatan' => $ketepatan,
                'jam_datang' => $jamDatang,
                'pengajar_pengganti' => $pengajarPengganti,
                'petugas_id' => $userId,
            ]);
            $this->jsonResponse(['success' => true, 'message' => 'Absensi berhasil disimpan.']);
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Gagal menyimpan: ' . $e->getMessage()], 500);
        }
    }
}
