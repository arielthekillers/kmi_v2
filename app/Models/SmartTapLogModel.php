<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class SmartTapLogModel extends Model
{
    protected $table = 'smart_tap_logs';

    /**
     * Batch sync logs sent from offline Mini PC kiosk.
     * Uses log_uuid for idempotency.
     */
    public function syncBatchLogs(array $logs, $deviceId = null)
    {
        if (empty($logs)) {
            return ['synced' => 0, 'skipped' => 0, 'errors' => []];
        }

        $synced = 0;
        $skipped = 0;
        $errors = [];

        // Validasi izin perangkat terhadap event (Strict Security: tolak log dari perangkat ilegal)
        $eventDeviceMap = [];
        $eventIds = array_unique(array_filter(array_column($logs, 'event_id')));
        if (!empty($eventIds)) {
            $inClause = implode(',', array_map('intval', $eventIds));
            $evStmt = $this->db->query("SELECT id, name, allow_any_device, allowed_devices FROM smart_tap_events WHERE id IN ($inClause)");
            if ($evStmt) {
                while ($evRow = $evStmt->fetch(PDO::FETCH_ASSOC)) {
                    $eventDeviceMap[(int)$evRow['id']] = $evRow;
                }
            }
        }

        $sql = "INSERT INTO smart_tap_logs (
            log_uuid, event_id, device_id, person_type, person_id, card_uid,
            tapped_at, status, note, synced_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
            synced_at = NOW()";

        $stmt = $this->db->prepare($sql);

        foreach ($logs as $log) {
            try {
                $eventId = (int)($log['event_id'] ?? 0);
                $devId = !empty($deviceId) ? (int)$deviceId : (int)($log['device_id'] ?? 0);

                // Strict Check: Pastikan perangkat ini berwenang untuk event ini
                if (isset($eventDeviceMap[$eventId])) {
                    $evCfg = $eventDeviceMap[$eventId];
                    $isAny = (int)($evCfg['allow_any_device'] ?? 1);
                    if ($isAny !== 1) {
                        $allowed = array_filter(explode(',', $evCfg['allowed_devices'] ?? ''));
                        if (!in_array((string)$devId, $allowed)) {
                            $skipped++;
                            $errors[] = "Ditolak: Perangkat #{$devId} tidak memiliki izin untuk event #{$eventId}.";
                            continue;
                        }
                    }
                }

                $logUuid = !empty($log['log_uuid']) ? $log['log_uuid'] : md5(($log['event_id'] ?? 0) . '_' . ($log['card_uid'] ?? '') . '_' . ($log['tapped_at'] ?? ''));
                $personType = in_array($log['person_type'] ?? '', ['student', 'teacher']) ? $log['person_type'] : 'student';
                $personId = (int)($log['person_id'] ?? 0);
                $cardUid = trim($log['card_uid'] ?? '');
                $tappedAt = !empty($log['tapped_at']) ? $log['tapped_at'] : date('Y-m-d H:i:s');
                $status = in_array($log['status'] ?? '', ['on_time', 'late', 'very_late', 'rejected']) ? $log['status'] : 'on_time';
                $note = $log['note'] ?? null;

                $stmt->execute([
                    $logUuid,
                    $eventId,
                    $devId,
                    $personType,
                    $personId,
                    $cardUid,
                    $tappedAt,
                    $status,
                    $note
                ]);

                $rowCount = $stmt->rowCount();
                if ($rowCount > 0) {
                    $synced++;
                } else {
                    $skipped++;
                }

                // Send push notification only for newly inserted today's teacher tap
                if (
                    $rowCount === 1
                    && $personType === 'teacher'
                    && $personId > 0
                    && $status !== 'rejected'
                    && substr($tappedAt, 0, 10) === date('Y-m-d')
                ) {
                    try {
                        require_once __DIR__ . '/../../helpers/fcm_helper.php';
                        $eventName = (string)($eventDeviceMap[$eventId]['name'] ?? 'Presensi Smart Tap');
                        $timeStr = date('H:i', strtotime($tappedAt) ?: time());
                        $statusLabel = match ($status) {
                            'on_time' => 'Tepat Waktu',
                            'late' => 'Terlambat',
                            'very_late' => 'Sangat Terlambat',
                            default => 'Tercatat',
                        };
                        $notifCat = $status === 'on_time' ? 'info' : 'warning';
                        fcm_send_to_user(
                            $this->db,
                            $personId,
                            'Presensi Smart Tap Berhasil',
                            "$eventName • $timeStr ($statusLabel).",
                            $notifCat
                        );
                    } catch (\Throwable $fcmErr) {
                        error_log('SmartTap FCM error: ' . $fcmErr->getMessage());
                    }
                }
            } catch (\Exception $e) {
                $errors[] = "Error on log {$log['card_uid']}: " . $e->getMessage();
            }
        }

        return [
            'synced' => $synced,
            'skipped' => $skipped,
            'errors' => $errors
        ];
    }

    /**
     * Get today's tapped log_uuids for cross-device duplicate tap detection
     */
    public function getTodayTappedLogUuids($date = null)
    {
        $date = $date ?: date('Y-m-d');
        $stmt = $this->db->prepare("SELECT log_uuid FROM smart_tap_logs WHERE DATE(tapped_at) = ? AND status != 'rejected'");
        $stmt->execute([$date]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /**
     * Get recent logs for live stream
     */
    public function getRecentLogs($eventId = null, $date = null, $limit = 30)
    {
        $date = $date ?: date('Y-m-d');
        $where = ["DATE(l.tapped_at) = ?"];
        $params = [$date];

        if ($eventId) {
            $where[] = "l.event_id = ?";
            $params[] = $eventId;
        }

        $whereClause = implode(" AND ", $where);

        $sql = "SELECT l.*,
                CASE 
                    WHEN l.person_type = 'student' THEN s.nama
                    WHEN l.person_type = 'teacher' THEN u.nama
                    ELSE 'Tidak Diketahui'
                END as person_name,
                CASE 
                    WHEN l.person_type = 'student' THEN s.nis
                    WHEN l.person_type = 'teacher' THEN u.username
                    ELSE '-'
                END as person_identifier,
                CASE 
                    WHEN l.person_type = 'student' THEN CONCAT(COALESCE(k.tingkat, ''), ' ', COALESCE(k.abjad, ''))
                    WHEN l.person_type = 'teacher' THEN 'Pengajar / Guru'
                    ELSE '-'
                END as person_subinfo,
                CASE
                    WHEN l.person_type = 'teacher' THEN tp.profile_picture
                    ELSE NULL
                END as person_photo,
                d.device_name,
                e.name as event_name,
                COALESCE(e.category, 'sholat') as event_category
                FROM smart_tap_logs l
                LEFT JOIN smart_tap_events e ON l.event_id = e.id
                LEFT JOIN smart_tap_devices d ON l.device_id = d.id
                LEFT JOIN students s ON l.person_type = 'student' AND l.person_id = s.id
                LEFT JOIN student_enrollments se ON s.id = se.student_id AND se.academic_year_id = ?
                LEFT JOIN kelas k ON se.kelas_id = k.id
                LEFT JOIN users u ON l.person_type = 'teacher' AND l.person_id = u.id
                LEFT JOIN teacher_profiles tp ON l.person_type = 'teacher' AND l.person_id = tp.user_id
                WHERE $whereClause
                ORDER BY l.tapped_at DESC
                LIMIT $limit";

        $execParams = array_merge([$this->academic_year_id], $params);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($execParams);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!function_exists('get_profile_picture_url')) {
            $profileHelper = dirname(__DIR__, 2) . '/helpers/profile_helper.php';
            if (file_exists($profileHelper)) {
                require_once $profileHelper;
            }
        }

        if (function_exists('get_profile_picture_url')) {
            foreach ($rows as &$r) {
                if (($r['person_type'] ?? '') === 'teacher') {
                    $rel = get_profile_picture_url((int)$r['person_id'], $r['person_name'] ?? '', $r['person_photo'] ?? null);
                    $r['avatar_url'] = function_exists('url') ? url('/' . ltrim($rel, '/')) : ('/' . ltrim($rel, '/'));
                } else {
                    $av = 'avatar.php?name=' . urlencode($r['person_name'] ?? 'S');
                    $r['avatar_url'] = function_exists('url') ? url('/' . $av) : ('/' . $av);
                }
            }
            unset($r);
        }

        return $rows;
    }

    /**
     * Hitung ringkasan statistik (hadir, tepat waktu, telat) per event hari ini
     */
    public function getTodayEventsSummaryStats(array $events, $date = null)
    {
        $date = $date ?: date('Y-m-d');
        $sql = "SELECT event_id,
                       COUNT(*) as total_hadir,
                       SUM(CASE WHEN status = 'on_time' THEN 1 ELSE 0 END) as on_time,
                       SUM(CASE WHEN status IN ('late', 'very_late') THEN 1 ELSE 0 END) as late
                FROM smart_tap_logs
                WHERE DATE(tapped_at) = ?
                GROUP BY event_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$date]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $lookup = [];
        foreach ($rows as $r) {
            $lookup[$r['event_id']] = [
                'total_hadir' => (int)$r['total_hadir'],
                'on_time' => (int)$r['on_time'],
                'late' => (int)$r['late']
            ];
        }

        $result = [];
        foreach ($events as $ev) {
            $id = $ev['id'];
            $st = $lookup[$id] ?? ['total_hadir' => 0, 'on_time' => 0, 'late' => 0];
            $result[$id] = array_merge($ev, $st);
        }
        return $result;
    }

    /**
     * Get live statistics and breakdown for a specific event today
     */
    public function getEventLiveStatus($eventId, $date = null)
    {
        $date = $date ?: date('Y-m-d');

        // Fetch event info
        $evStmt = $this->db->prepare("SELECT * FROM smart_tap_events WHERE id = ?");
        $evStmt->execute([$eventId]);
        $event = $evStmt->fetch(PDO::FETCH_ASSOC);

        if (!$event) return null;

        // Khusus Hari Jumat untuk Sholat Dzuhur:
        // Jika hari ini hari Jumat (day 5), Sholat Dzuhur otomatis dialihkan khusus Jamaah Putri ('P')
        // karena Jamaah Putra melaksanakan Sholat Jumat.
        $dayOfWeek = (int)date('N', strtotime($date));
        if ($dayOfWeek === 5 && ($event['category'] ?? '') === 'sholat' && stripos($event['name'], 'Dzuhur') !== false && ($event['target_gender'] ?? 'all') === 'all') {
            $event['target_gender'] = 'P';
        }

        // 1. Target Audience
        $targetStudents = [];
        $targetTeachers = [];

        if (in_array($event['target_type'], ['all', 'students'])) {
            $classFilter = "";
            $pClass = [];
            if (!empty($event['target_classes'])) {
                $classes = explode(',', $event['target_classes']);
                $placeholders = implode(',', array_fill(0, count($classes), '?'));
                $classFilter = "AND se.kelas_id IN ($placeholders)";
                $pClass = $classes;
            }

            $genderFilterS = "";
            if (!empty($event['target_gender']) && $event['target_gender'] !== 'all') {
                $genderFilterS = " AND s.gender = " . $this->db->quote($event['target_gender']) . " ";
            }

            $sqlS = "SELECT s.id, s.nis, s.nama, s.rfid_uid, 'student' as person_type,
                            CONCAT(COALESCE(k.tingkat, ''), ' ', COALESCE(k.abjad, '')) as subinfo,
                            se.kelas_id
                     FROM students s
                     INNER JOIN student_enrollments se ON s.id = se.student_id AND se.academic_year_id = ?
                     LEFT JOIN kelas k ON se.kelas_id = k.id
                     WHERE s.deleted_at IS NULL $classFilter $genderFilterS
                     ORDER BY k.tingkat ASC, k.abjad ASC, s.nama ASC";

            $stmtS = $this->db->prepare($sqlS);
            $stmtS->execute(array_merge([$this->academic_year_id], $pClass));
            $targetStudents = $stmtS->fetchAll(PDO::FETCH_ASSOC);
        }

        if (in_array($event['target_type'], ['all', 'teachers'])) {
            $exemptionModel = new \App\Models\SmartTapExemptionModel();
            $exemptedUserIds = $exemptionModel->getExemptedUserIds($eventId, $event['category'] ?? null);

            $exemptionFilter = "";
            if (!empty($exemptedUserIds)) {
                $exemptionFilter = " AND u.id NOT IN (" . implode(',', array_map('intval', $exemptedUserIds)) . ") ";
            }

            $genderFilterT = "";
            if (!empty($event['target_gender']) && $event['target_gender'] !== 'all') {
                if ($event['target_gender'] === 'L') {
                    $genderFilterT = " AND (tp.gender = 'Laki-laki' OR tp.gender = 'L' OR tp.gender IS NULL) ";
                } elseif ($event['target_gender'] === 'P') {
                    $genderFilterT = " AND (tp.gender = 'Perempuan' OR tp.gender = 'P') ";
                }
            }

            $targetTeacherFilter = "";
            if (!empty($event['target_teachers'])) {
                $teacherIds = array_filter(array_map('intval', explode(',', $event['target_teachers'])));
                if (!empty($teacherIds)) {
                    $targetTeacherFilter = " AND u.id IN (" . implode(',', $teacherIds) . ") ";
                }
            }

            $sqlT = "SELECT u.id, u.username as nis, u.nama, u.rfid_uid, 'teacher' as person_type,
                            'Pengajar / Guru' as subinfo, NULL as kelas_id
                     FROM users u
                     LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
                     WHERE u.role = 'pengajar' AND u.deleted_at IS NULL AND u.is_active = 1
                     $exemptionFilter $genderFilterT $targetTeacherFilter
                     ORDER BY u.nama ASC";
            $targetTeachers = $this->db->query($sqlT)->fetchAll(PDO::FETCH_ASSOC);
        }

        // 2. Fetch all logs for this event & date
        $sqlL = "SELECT person_type, person_id, card_uid, tapped_at, status 
                 FROM smart_tap_logs 
                 WHERE event_id = ? AND DATE(tapped_at) = ? AND status != 'rejected'";
        $stmtL = $this->db->prepare($sqlL);
        $stmtL->execute([$eventId, $date]);
        $allLogs = $stmtL->fetchAll(PDO::FETCH_ASSOC);

        $loggedMap = [];
        foreach ($allLogs as $l) {
            $key = $l['person_type'] . '_' . $l['person_id'];
            if (!isset($loggedMap[$key])) {
                $loggedMap[$key] = $l;
            }
        }

        // 3. Fetch active permissions for this date & event
        $sqlP = "SELECT person_type, person_id, permission_type, reason, event_ids, is_full_day, start_time, end_time
                 FROM smart_tap_permissions
                 WHERE ? BETWEEN start_date AND end_date";
        $stmtP = $this->db->prepare($sqlP);
        $stmtP->execute([$date]);
        $allPerms = $stmtP->fetchAll(PDO::FETCH_ASSOC);

        $permMap = [];
        foreach ($allPerms as $p) {
            $eventMatch = empty($p['event_ids']) || in_array($eventId, explode(',', $p['event_ids']));
            if (!$eventMatch) continue;

            // Jika izin berbasis jam (is_full_day == 0), periksa apakah jadwal sesi event ini beririsan
            if (isset($p['is_full_day']) && (int)$p['is_full_day'] === 0) {
                $pStart = $p['start_time'] ?? '00:00:00';
                $pEnd = $p['end_time'] ?? '23:59:59';
                $evOpen = $event['open_time'] ?? '00:00:00';
                $evClose = $event['close_time'] ?? '23:59:59';
                if ($evOpen >= $pEnd || $evClose <= $pStart) {
                    continue; // Sesi event berada di luar jam izin
                }
            }

            $key = $p['person_type'] . '_' . $p['person_id'];
            $permMap[$key] = $p;
        }

        // 3.5. Cek apakah ada Waiver / Pengecualian Presensi (Udzur Cuaca / Libur Perpulangan)
        $waiverModel = new \App\Models\SmartTapWaiverModel();
        $activeWaiver = $waiverModel->getActiveWaiver($eventId, $event['category'] ?? null, $date);

        // 4. Build Attendance Lists
        $listHadir = [];
        $listTerlambat = [];
        $listIzin = [];
        $listWaived = [];
        $listGhaib = [];

        $allTargets = array_merge($targetStudents, $targetTeachers);
        foreach ($allTargets as $t) {
            $key = $t['person_type'] . '_' . $t['id'];

            if (isset($loggedMap[$key])) {
                $logData = $loggedMap[$key];
                $item = array_merge($t, [
                    'tapped_at' => $logData['tapped_at'],
                    'status' => $logData['status']
                ]);

                if ($logData['status'] === 'on_time') {
                    $listHadir[] = $item;
                } else {
                    $listTerlambat[] = $item;
                }
            } elseif (isset($permMap[$key])) {
                $perm = $permMap[$key];
                $listIzin[] = array_merge($t, [
                    'permission_type' => $perm['permission_type'],
                    'reason' => $perm['reason']
                ]);
            } elseif ($activeWaiver) {
                // Sesi ini terkena Udzur Cuaca / Libur: TIDAK dianggap Ghaib!
                $listWaived[] = array_merge($t, [
                    'waiver_title' => $activeWaiver['title'],
                    'waiver_reason' => $activeWaiver['reason_type']
                ]);
            } else {
                $listGhaib[] = $t;
            }
        }

        $isWaived = !empty($activeWaiver);
        return [
            'event' => $event,
            'date' => $date,
            'is_waived' => $isWaived,
            'waiver' => $activeWaiver,
            'stats' => [
                'total_wajib' => count($allTargets),
                'total_hadir_ontime' => count($listHadir),
                'total_terlambat' => count($listTerlambat),
                'total_izin' => count($listIzin),
                'total_waived' => count($listWaived),
                'total_ghaib' => count($listGhaib),
                'is_waived' => $isWaived,
                'waiver_title' => $activeWaiver['title'] ?? null,
                'waiver_reason' => $activeWaiver['reason_type'] ?? null,
                'percent_presence' => $isWaived ? 100.0 : (count($allTargets) > 0 ? round(((count($listHadir) + count($listTerlambat)) / count($allTargets)) * 100, 1) : 0)
            ],
            'hadir' => $listHadir,
            'terlambat' => $listTerlambat,
            'izin' => $listIzin,
            'waived' => $listWaived,
            'ghaib' => $listGhaib
        ];
    }

    /**
     * Discipline & Attendance Recap across a date range
     */
    public function getRecapReport($startDate, $endDate, $targetType = 'all', $eventId = null, $classId = null, $category = null)
    {
        $res = $this->getComprehensiveRecapReport($startDate, $endDate, $targetType, $eventId, $classId, $category);
        return $res['rows'];
    }

    /**
     * Rekapitulasi Komprehensif & Evaluasi Kedisiplinan:
     * Menghitung Kewajiban Kehadiran (Target Sesi) per individu berdasarkan sesi terselenggara,
     * status pengecualian (exemption), target spesifik, dan gender.
     * Mengkalkulasi kehadiran (Tepat & Terlambat), izin resmi, serta alpa secara presisi.
     */
    public function getComprehensiveRecapReport($startDate, $endDate, $targetType = 'teachers', $eventId = null, $classId = null, $category = null)
    {
        // Deteksi jika eventId memuat prefix kategori, misal "cat:sholat", "cat_sholat", atau "category:sholat"
        if (is_string($eventId) && (str_starts_with($eventId, 'cat:') || str_starts_with($eventId, 'cat_') || str_starts_with($eventId, 'category:'))) {
            $category = str_replace(['category:', 'cat_', 'cat:'], '', $eventId);
            $eventId = null;
        }

        // Pastikan targetType tidak pernah 'all' (data santri dan guru selalu terpisah 100%)
        if (!in_array($targetType, ['teachers', 'students'])) {
            $targetType = 'teachers';
        }
        $effectiveTarget = $targetType;

        // 1. Ambil detail event terpilih (jika spesifik) atau semua event aktif
        $event = null;
        if (!empty($eventId)) {
            $stmtEv = $this->db->prepare("SELECT * FROM smart_tap_events WHERE id = ?");
            $stmtEv->execute([(int)$eventId]);
            $event = $stmtEv->fetch(PDO::FETCH_ASSOC);
            if ($event && in_array($event['target_type'], ['teachers', 'students'])) {
                $effectiveTarget = $event['target_type'];
            }
        }

        // Ambil daftar event aktif yang relevan untuk target (guru atau santri)
        $sqlAllEv = "SELECT * FROM smart_tap_events WHERE target_type IN ('all', ?)";
        $paramsEv = [$effectiveTarget];
        if (!empty($eventId)) {
            $sqlAllEv .= " AND id = ?";
            $paramsEv[] = (int)$eventId;
        } elseif (!empty($category)) {
            $sqlAllEv .= " AND category = ?";
            $paramsEv[] = $category;
        }
        $stmtAllEv = $this->db->prepare($sqlAllEv);
        $stmtAllEv->execute($paramsEv);
        $eventsList = $stmtAllEv->fetchAll(PDO::FETCH_ASSOC);
        $eventMap = [];
        foreach ($eventsList as $ev) {
            $eventMap[(int)$ev['id']] = $ev;
        }

        // 2. Ambil sesi yang terselenggara (memiliki log absensi masuk) pada rentang tanggal & event
        $whereSess = ["DATE(l.tapped_at) BETWEEN ? AND ?"];
        $paramSess = [$startDate, $endDate];
        if (!empty($eventId)) {
            $whereSess[] = "l.event_id = ?";
            $paramSess[] = (int)$eventId;
        } elseif (!empty($category)) {
            $whereSess[] = "l.event_id IN (SELECT id FROM smart_tap_events WHERE category = ?)";
            $paramSess[] = $category;
        }
        if ($effectiveTarget === 'teachers') {
            $whereSess[] = "l.person_type = 'teacher'";
        } else {
            $whereSess[] = "l.person_type = 'student'";
        }
        $whereSessStr = implode(" AND ", $whereSess);

        $sqlSessions = "SELECT l.event_id, DATE(l.tapped_at) as session_date, COUNT(*) as tap_count
                        FROM smart_tap_logs l
                        WHERE $whereSessStr
                        GROUP BY l.event_id, DATE(l.tapped_at)
                        ORDER BY session_date ASC, l.event_id ASC";
        $stmtSess = $this->db->prepare($sqlSessions);
        $stmtSess->execute($paramSess);
        $sessionsHeld = $stmtSess->fetchAll(PDO::FETCH_ASSOC);

        // Tambahkan sesi hari ini jika sedang aktif / terjadwal hari ini (meski belum ada yang tap)
        $today = date('Y-m-d');
        if ($today >= $startDate && $today <= $endDate) {
            $todayDow = (int)date('N');
            foreach ($eventsList as $ev) {
                // Hanya auto-tambahkan sesi hari ini jika event sedang aktif
                if (empty($ev['is_active'])) {
                    continue;
                }
                $dows = array_map('intval', explode(',', $ev['days_of_week']));
                if (in_array($todayDow, $dows)) {
                    $alreadyIn = false;
                    foreach ($sessionsHeld as $sh) {
                        if ($sh['session_date'] === $today && (int)$sh['event_id'] === (int)$ev['id']) {
                            $alreadyIn = true;
                            break;
                        }
                    }
                    if (!$alreadyIn) {
                        $sessionsHeld[] = [
                            'event_id' => (int)$ev['id'],
                            'session_date' => $today,
                            'tap_count' => 0
                        ];
                    }
                }
            }
        }

        // 3. Ambil data pengecualian (exemptions)
        $allExemptions = $this->db->query("SELECT * FROM smart_tap_exemptions")->fetchAll(PDO::FETCH_ASSOC);
        $exemptionByTeacher = [];
        foreach ($allExemptions as $ex) {
            $exemptionByTeacher[(int)$ex['user_id']][] = $ex;
        }

        // 4. Ambil data perizinan & dispensasi yang beririsan dengan rentang tanggal
        $sqlPerms = "SELECT person_type, person_id, permission_type, reason, event_ids, is_full_day, start_time, end_time, start_date, end_date
                     FROM smart_tap_permissions
                     WHERE start_date <= ? AND end_date >= ?";
        $stmtPerms = $this->db->prepare($sqlPerms);
        $stmtPerms->execute([$endDate, $startDate]);
        $rawPerms = $stmtPerms->fetchAll(PDO::FETCH_ASSOC);
        $permMap = [];
        foreach ($rawPerms as $p) {
            $key = $p['person_type'] . '_' . $p['person_id'];
            $permMap[$key][] = $p;
        }

        // 5. Ambil data log aktual dalam rentang tanggal
        $whereL = ["DATE(l.tapped_at) BETWEEN ? AND ?"];
        $paramsL = [$startDate, $endDate];
        if (!empty($eventId)) {
            $whereL[] = "l.event_id = ?";
            $paramsL[] = (int)$eventId;
        } elseif (!empty($category)) {
            $whereL[] = "l.event_id IN (SELECT id FROM smart_tap_events WHERE category = ?)";
            $paramsL[] = $category;
        }
        if ($effectiveTarget !== 'all') {
            $whereL[] = "l.person_type = ?";
            $paramsL[] = $effectiveTarget === 'students' ? 'student' : 'teacher';
        }
        $whereClauseL = implode(" AND ", $whereL);

        $sqlLogs = "SELECT l.person_type, l.person_id, l.event_id, DATE(l.tapped_at) as tap_date, l.status, l.tapped_at
                    FROM smart_tap_logs l
                    WHERE $whereClauseL";
        $stmtLogs = $this->db->prepare($sqlLogs);
        $stmtLogs->execute($paramsL);
        $rawLogs = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

        // Petakan log: person_key => [ 'date_eventId' => ['status' => ..., 'tap_time' => ...] ]
        $logMap = [];
        foreach ($rawLogs as $l) {
            $key = $l['person_type'] . '_' . $l['person_id'];
            $sessKey = $l['tap_date'] . '_' . $l['event_id'];
            $tapTime = !empty($l['tapped_at']) ? date('H:i', strtotime($l['tapped_at'])) : '-';
            if (!isset($logMap[$key][$sessKey]) || $l['status'] === 'on_time') {
                $logMap[$key][$sessKey] = [
                    'status' => $l['status'],
                    'tap_time' => $tapTime
                ];
            }
        }

        // 6. Siapkan Target Baseline Peserta (Hanya Santri ATAU Pengajar, Tidak Pernah Dicampur)
        $participants = [];

        // Pengajar
        if ($effectiveTarget === 'teachers') {
            $sqlTeachers = "SELECT u.id, u.username as identifier, u.nama as name, 'teacher' as person_type,
                                   'Pengajar / Guru' as subinfo, tp.nip, tp.gender, tp.profile_picture as photo
                            FROM users u
                            LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
                            WHERE u.role = 'pengajar' AND u.deleted_at IS NULL AND u.is_active = 1
                            ORDER BY u.nama ASC";
            $teachers = $this->db->query($sqlTeachers)->fetchAll(PDO::FETCH_ASSOC);
            foreach ($teachers as $t) {
                $key = 'teacher_' . $t['id'];
                $participants[$key] = [
                    'person_type' => 'teacher',
                    'person_id' => (int)$t['id'],
                    'name' => $t['name'],
                    'identifier' => $t['identifier'] ?: ($t['nip'] ?: '-'),
                    'subinfo' => $t['subinfo'] ?: 'Guru',
                    'gender' => $t['gender'] ?? 'L',
                    'photo' => $t['photo'] ?? null,
                    'kelas_id' => null
                ];
            }
        } elseif ($effectiveTarget === 'students') {
            $classFilter = "";
            $pClass = [];
            $targetClasses = [];
            if (!empty($classId)) {
                $targetClasses = [(int)$classId];
            } elseif ($event && !empty($event['target_classes'])) {
                $targetClasses = array_map('intval', explode(',', $event['target_classes']));
            }
            if (!empty($targetClasses)) {
                $placeholders = implode(',', array_fill(0, count($targetClasses), '?'));
                $classFilter = " AND se.kelas_id IN ($placeholders) ";
                $pClass = $targetClasses;
            }

            $sqlStudents = "SELECT s.id, s.nis as identifier, s.nama as name, 'student' as person_type,
                                   CONCAT(COALESCE(k.tingkat, ''), ' ', COALESCE(k.abjad, '')) as subinfo,
                                   s.gender, se.kelas_id
                            FROM students s
                            INNER JOIN student_enrollments se ON s.id = se.student_id AND se.academic_year_id = ?
                            LEFT JOIN kelas k ON se.kelas_id = k.id
                            WHERE s.deleted_at IS NULL $classFilter
                            ORDER BY k.tingkat ASC, k.abjad ASC, s.nama ASC";
            $stmtS = $this->db->prepare($sqlStudents);
            $stmtS->execute(array_merge([$this->academic_year_id], $pClass));
            $students = $stmtS->fetchAll(PDO::FETCH_ASSOC);
            foreach ($students as $s) {
                $key = 'student_' . $s['id'];
                $participants[$key] = [
                    'person_type' => 'student',
                    'person_id' => (int)$s['id'],
                    'name' => $s['name'],
                    'identifier' => $s['identifier'] ?: '-',
                    'subinfo' => $s['subinfo'] ?: 'Santri',
                    'gender' => $s['gender'] ?? 'L',
                    'photo' => null,
                    'kelas_id' => (int)$s['kelas_id']
                ];
            }
        }

        // 7. Hitung Akumulasi Kewajiban, Kehadiran, dan Kedisiplinan per Individu
        $rows = [];
        $summary = [
            'total_target' => count($participants),
            'total_sesi_terselenggara' => count($sessionsHeld),
            'sum_kewajiban_all' => 0,
            'sum_hadir_all' => 0,
            'sum_ontime_all' => 0,
            'sum_late_all' => 0,
            'sum_izin_all' => 0,
            'sum_alpa_all' => 0,
            'percent_presence_aggregate' => 0,
            'total_peserta_disiplin' => 0,
            'total_peserta_warning' => 0,
            'total_peserta_late' => 0,
            'total_peserta_alpa' => 0,
            'total_peserta_izin' => 0,
            'count_sholat_grades' => [
                'excellent' => 0,
                'very_good' => 0,
                'good' => 0,
                'fair' => 0,
                'poor' => 0,
                'very_poor' => 0,
                'exempted' => 0
            ],
            'sum_sholat_scores' => 0,
            'avg_sholat_score' => 0.0
        ];

        foreach ($participants as $key => $p) {
            $pType = $p['person_type'];
            $pId = (int)$p['person_id'];
            $gender = $p['gender'] ?? 'L';
            $pClassId = (int)($p['kelas_id'] ?? 0);

            $kewajiban = 0;
            $countOnTime = 0;
            $countLate = 0;
            $countPermission = 0;
            $countAlpa = 0;
            $permReasons = [];
            $sessionsDetail = [];

            foreach ($sessionsHeld as $sess) {
                $evId = (int)$sess['event_id'];
                $sessDate = $sess['session_date'];
                if (!isset($eventMap[$evId])) continue;
                $ev = $eventMap[$evId];

                // Cek apakah peserta memiliki kewajiban hadir di sesi ini
                $isObligated = false;
                if ($pType === 'teacher') {
                    if (in_array($ev['target_type'], ['all', 'teachers'])) {
                        // Cek pengecualian (exemption)
                        $isExempt = false;
                        if (isset($exemptionByTeacher[$pId])) {
                            foreach ($exemptionByTeacher[$pId] as $ex) {
                                if ($ex['scope'] === 'all') { $isExempt = true; break; }
                                if ($ex['scope'] === ($ev['category'] ?? '')) { $isExempt = true; break; }
                                if ($ex['scope'] === 'custom' && !empty($ex['event_ids'])) {
                                    $evIds = array_map('intval', explode(',', $ex['event_ids']));
                                    if (in_array($evId, $evIds)) { $isExempt = true; break; }
                                }
                            }
                        }

                        if (!$isExempt) {
                            $isObligated = true;
                            // Target guru spesifik
                            if (!empty($ev['target_teachers'])) {
                                $allowedT = array_map('intval', explode(',', $ev['target_teachers']));
                                if (!in_array($pId, $allowedT)) $isObligated = false;
                            }
                            // Gender filter
                            if ($isObligated && !empty($ev['target_gender']) && $ev['target_gender'] !== 'all') {
                                $isMale = in_array($gender, ['L', 'Laki-laki', null]);
                                if ($ev['target_gender'] === 'L' && !$isMale) $isObligated = false;
                                if ($ev['target_gender'] === 'P' && $isMale) $isObligated = false;
                            }
                        }
                    }
                } elseif ($pType === 'student') {
                    if (in_array($ev['target_type'], ['all', 'students'])) {
                        $classOk = true;
                        if (!empty($ev['target_classes'])) {
                            $allowedC = array_map('intval', explode(',', $ev['target_classes']));
                            if (!in_array($pClassId, $allowedC)) $classOk = false;
                        }
                        $genderOk = true;
                        if (!empty($ev['target_gender']) && $ev['target_gender'] !== 'all') {
                            if ($gender !== $ev['target_gender']) $genderOk = false;
                        }
                        if ($classOk && $genderOk) $isObligated = true;
                    }
                }

                if (!$isObligated) continue;

                $kewajiban++;

                // Evaluasi status presensi di sesi ini
                $sessKey = $sessDate . '_' . $evId;
                $sessStatus = 'absent';
                $sessStatusLabel = 'Alpa (Tidak Hadir)';
                $tapTime = '-';
                $note = '';

                if (isset($logMap[$key][$sessKey])) {
                    $logInfo = $logMap[$key][$sessKey];
                    $st = $logInfo['status'];
                    $tapTime = $logInfo['tap_time'] ?? '-';
                    if ($st === 'on_time') {
                        $countOnTime++;
                        $sessStatus = 'on_time';
                        $sessStatusLabel = 'Tepat Waktu';
                        $note = 'Hadir tepat waktu (' . $tapTime . ' WIB)';
                    } else {
                        $countLate++;
                        $sessStatus = 'late';
                        $sessStatusLabel = 'Terlambat';
                        $note = 'Hadir terlambat (' . $tapTime . ' WIB)';
                    }
                } else {
                    // Cek apakah ada perizinan resmi di tanggal & event ini
                    $hasPerm = false;
                    $pReason = '';
                    if (isset($permMap[$key])) {
                        foreach ($permMap[$key] as $perm) {
                            if ($sessDate >= $perm['start_date'] && $sessDate <= $perm['end_date']) {
                                $eventMatch = empty($perm['event_ids']) || in_array((string)$evId, explode(',', $perm['event_ids']));
                                if (!$eventMatch) continue;

                                // Cek jam jika izin berbasis jam tertentu (parsial)
                                if (isset($perm['is_full_day']) && (int)$perm['is_full_day'] === 0) {
                                    $pStart = $perm['start_time'] ?? '00:00:00';
                                    $pEnd = $perm['end_time'] ?? '23:59:59';
                                    $evOpen = $ev['open_time'] ?? '00:00:00';
                                    $evClose = $ev['close_time'] ?? '23:59:59';
                                    if ($evOpen >= $pEnd || $evClose <= $pStart) {
                                        continue; // Sesi event berada di luar rentang jam izin
                                    }
                                }

                                $hasPerm = true;
                                $timeNote = (isset($perm['is_full_day']) && (int)$perm['is_full_day'] === 0 && !empty($perm['start_time']))
                                    ? ' (' . substr($perm['start_time'], 0, 5) . '-' . substr($perm['end_time'], 0, 5) . ' WIB)'
                                    : '';
                                $pReason = ucfirst($perm['permission_type']) . $timeNote . (!empty($perm['reason']) ? ': ' . $perm['reason'] : '');
                                break;
                            }
                        }
                    }

                    if ($hasPerm) {
                        $countPermission++;
                        $sessStatus = 'permission';
                        $sessStatusLabel = 'Izin / Sakit';
                        $note = $pReason ?: 'Dispensasi Resmi';
                        if (!in_array($pReason, $permReasons)) $permReasons[] = $pReason;
                    } else {
                        $countAlpa++;
                        $sessStatus = 'alpa';
                        $sessStatusLabel = 'Alpa (Tidak Hadir)';
                        $note = 'Tidak ada rekaman tap';
                    }
                }

                $dayNames = [
                    'Sun' => 'Minggu', 'Mon' => 'Senin', 'Tue' => 'Selasa', 'Wed' => 'Rabu',
                    'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu'
                ];
                $dayEng = date('D', strtotime($sessDate));
                $dayIndo = $dayNames[$dayEng] ?? $dayEng;

                $sessionsDetail[] = [
                    'date' => $sessDate,
                    'date_formatted' => date('d/m/Y', strtotime($sessDate)),
                    'day_name' => $dayIndo,
                    'event_id' => $evId,
                    'event_name' => $ev['name'],
                    'category' => $ev['category'] ?? 'general',
                    'status' => $sessStatus,
                    'status_label' => $sessStatusLabel,
                    'tap_time' => $tapTime,
                    'note' => $note
                ];
            }

            // Lewati peserta yang bebas tugas (misal guru senior/pengasuh yang dikecualikan atau tidak ada kewajiban sesi)
            if ($kewajiban === 0) {
                continue;
            }

            $totalHadir = $countOnTime + $countLate;
            $percentKehadiran = round(($totalHadir / $kewajiban) * 100, 1);
            $percentKepatuhan = round((($totalHadir + $countPermission) / $kewajiban) * 100, 1);
            $percentTepatWaktu = $totalHadir > 0 ? round(($countOnTime / $totalHadir) * 100, 1) : 0;

            // Tentukan status kedisiplinan objektif (ringkas & tidak menduplikasi angka alpa/telat)
            $statusDisiplin = 'disiplin';
            $statusLabel = 'Tertib';
            $badgeColor = 'emerald';

            if ($totalHadir === 0 && $countPermission === 0) {
                $statusDisiplin = 'alpa_total';
                $statusLabel = 'Tidak Hadir';
                $badgeColor = 'rose';
            } elseif ($percentKepatuhan >= 90 && $countLate === 0 && $countAlpa === 0) {
                $statusDisiplin = 'perfect';
                $statusLabel = 'Sangat Tertib';
                $badgeColor = 'emerald';
            } elseif ($percentKepatuhan >= 85) {
                $statusDisiplin = $countLate > 0 ? 'disiplin_late' : 'disiplin';
                $statusLabel = 'Tertib';
                $badgeColor = 'teal';
            } elseif ($percentKepatuhan >= 70) {
                $statusDisiplin = 'warning';
                $statusLabel = 'Perlu Perhatian';
                $badgeColor = 'amber';
            } else {
                $statusDisiplin = 'poor';
                $statusLabel = 'Kurang Tertib';
                $badgeColor = 'rose';
            }

            // Hitung evaluasi Skor Sholat 0 - 5 & Opsi A (Waktu izin sah dikeluarkan dari pembagi secara proporsional)
            $wajibEfektif = max(0, $kewajiban - $countPermission);
            if ($wajibEfektif > 0) {
                $sholatScore = round(($totalHadir / $wajibEfektif) * 5, 2);
            } else {
                // Jika seluruh sesi kewajiban adalah izin sah (misal izin pulang / sakit penuh)
                $sholatScore = ($countPermission === $kewajiban) ? 5.0 : 0.0;
            }

            // Standar Tengah Pondok: 3 = Good (60%)
            // 5 = Excellent (>= 4.5), 4 = Very Good (>= 3.5), 3 = Good (>= 2.5), 2 = Fair (>= 1.5), 1 = Poor (>= 0.5), 0 = Very Poor (< 0.5)
            if ($sholatScore >= 4.50) {
                $sholatGradeKey = 'excellent';
                $sholatGradeLabel = 'Excellent';
                $sholatGradeColor = 'emerald';
            } elseif ($sholatScore >= 3.50) {
                $sholatGradeKey = 'very_good';
                $sholatGradeLabel = 'Very Good';
                $sholatGradeColor = 'teal';
            } elseif ($sholatScore >= 2.50) {
                $sholatGradeKey = 'good';
                $sholatGradeLabel = 'Good';
                $sholatGradeColor = 'blue';
            } elseif ($sholatScore >= 1.50) {
                $sholatGradeKey = 'fair';
                $sholatGradeLabel = 'Fair';
                $sholatGradeColor = 'amber';
            } elseif ($sholatScore >= 0.50) {
                $sholatGradeKey = 'poor';
                $sholatGradeLabel = 'Poor';
                $sholatGradeColor = 'orange';
            } else {
                $sholatGradeKey = 'very_poor';
                $sholatGradeLabel = 'Very Poor';
                $sholatGradeColor = 'rose';
            }

            // Summary counters
            $summary['sum_kewajiban_all'] += $kewajiban;
            $summary['sum_hadir_all'] += $totalHadir;
            $summary['sum_ontime_all'] += $countOnTime;
            $summary['sum_late_all'] += $countLate;
            $summary['sum_izin_all'] += $countPermission;
            $summary['sum_alpa_all'] += $countAlpa;

            if ($percentKepatuhan >= 85) $summary['total_peserta_disiplin']++;
            if ($percentKepatuhan < 85) $summary['total_peserta_warning']++;
            if ($countLate > 0) $summary['total_peserta_late']++;
            if ($countAlpa > 0) $summary['total_peserta_alpa']++;
            if ($countPermission > 0) $summary['total_peserta_izin']++;

            $summary['sum_sholat_scores'] += $sholatScore;
            if (isset($summary['count_sholat_grades'][$sholatGradeKey])) {
                $summary['count_sholat_grades'][$sholatGradeKey]++;
            }

            $rows[] = [
                'participant_key' => $key,
                'person_type' => $pType,
                'person_id' => $pId,
                'name' => $p['name'],
                'identifier' => $p['identifier'],
                'subinfo' => $p['subinfo'],
                'gender' => $gender,
                'photo' => $p['photo'] ?? null,
                'kewajiban' => $kewajiban,
                'wajib_efektif' => $wajibEfektif,
                'sholat_score' => $sholatScore,
                'sholat_grade_key' => $sholatGradeKey,
                'sholat_grade_label' => $sholatGradeLabel,
                'sholat_grade_color' => $sholatGradeColor,
                'total_attendance' => $totalHadir,
                'count_on_time' => $countOnTime,
                'count_late' => $countLate,
                'count_permission' => $countPermission,
                'permission_reasons' => implode('; ', $permReasons),
                'count_alpa' => $countAlpa,
                'percent_presence' => $percentKehadiran,
                'percent_compliance' => $percentKepatuhan,
                'percent_ontime' => $percentTepatWaktu,
                'status' => ($statusDisiplin === 'exempted' ? 'waived' : ($countAlpa > 0 && $totalHadir === 0 ? 'absent' : ($countLate > 0 ? 'late' : ($countPermission > 0 && $totalHadir === 0 ? 'permission' : 'ontime')))),
                'status_key' => $statusDisiplin,
                'status_label' => $statusLabel,
                'badge_color' => $badgeColor,
                'sessions_detail' => $sessionsDetail
            ];
        }

        // Summary Aggregates
        $summary['total_target'] = count($rows);
        if ($summary['total_target'] > 0) {
            $summary['avg_sholat_score'] = round($summary['sum_sholat_scores'] / $summary['total_target'], 2);
        } else {
            $summary['avg_sholat_score'] = 0.0;
        }

        if ($summary['sum_kewajiban_all'] > 0) {
            $summary['percent_presence_aggregate'] = round(($summary['sum_hadir_all'] / $summary['sum_kewajiban_all']) * 100, 1);
        } else {
            $summary['percent_presence_aggregate'] = 100.0;
        }

        // Backward compatibility keys for existing views/reports
        $summary['total_hadir'] = $summary['sum_hadir_all'];
        $summary['total_ontime'] = $summary['sum_ontime_all'];
        $summary['total_late'] = $summary['sum_late_all'];
        $summary['total_izin'] = $summary['sum_izin_all'];
        $summary['total_tidak_hadir'] = $summary['sum_alpa_all'];
        $summary['percent_presence'] = $summary['percent_presence_aggregate'];
        $summary['sum_taps_ontime'] = $summary['sum_ontime_all'];
        $summary['sum_taps_late'] = $summary['sum_late_all'];
        $summary['sum_taps_total'] = $summary['sum_hadir_all'];

        // Urutkan default:
        // 1. Peserta dengan kewajiban > 0 didahulukan
        // 2. Peserta dengan % Kepatuhan terendah / Alpa terbanyak di atas (agar kedisiplinan langsung terlihat)
        // 3. Nama ASC
        usort($rows, function ($a, $b) {
            $hasObligA = $a['kewajiban'] > 0 ? 1 : 0;
            $hasObligB = $b['kewajiban'] > 0 ? 1 : 0;
            if ($hasObligA !== $hasObligB) {
                return $hasObligB <=> $hasObligA;
            }

            if ($a['kewajiban'] > 0) {
                if ($a['percent_compliance'] !== $b['percent_compliance']) {
                    return $a['percent_compliance'] <=> $b['percent_compliance'];
                }
                if ($a['count_alpa'] !== $b['count_alpa']) {
                    return $b['count_alpa'] <=> $a['count_alpa'];
                }
            }

            return strcmp($a['name'], $b['name']);
        });

        return [
            'summary' => $summary,
            'rows' => $rows
        ];
    }

    /**
     * Pindahkan catatan log dari satu event ke event lain untuk tanggal tertentu
     * dan otomatis sesuaikan status ketepatan waktu dengan sesi tujuan
     */
    public function reassignEventLogs($fromEventId, $toEventId, $date = null)
    {
        $date = $date ?: date('Y-m-d');

        // Ambil info jadwal event tujuan
        $eventStmt = $this->db->prepare("SELECT open_time, start_time, close_time, after_close_action FROM smart_tap_events WHERE id = ?");
        $eventStmt->execute([(int)$toEventId]);
        $targetEvent = $eventStmt->fetch(PDO::FETCH_ASSOC);

        // Ambil seluruh log yang tercatat di event asal pada tanggal tersebut
        $logsStmt = $this->db->prepare("SELECT id, tapped_at FROM smart_tap_logs WHERE event_id = ? AND DATE(tapped_at) = ?");
        $logsStmt->execute([(int)$fromEventId, $date]);
        $logs = $logsStmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($logs)) {
            return 0;
        }

        $updateStmt = $this->db->prepare("UPDATE smart_tap_logs SET event_id = ?, status = ? WHERE id = ?");
        $count = 0;

        foreach ($logs as $row) {
            $status = 'on_time';
            if ($targetEvent) {
                $tapTime = date('H:i:s', strtotime($row['tapped_at']));
                $startTime = $targetEvent['start_time'] ?? '00:00:00';
                $closeTime = $targetEvent['close_time'] ?? '23:59:59';
                $afterClose = $targetEvent['after_close_action'] ?? 'reject';

                if ($tapTime <= $startTime) {
                    $status = 'on_time';
                } elseif ($tapTime <= $closeTime) {
                    $status = 'late';
                } else {
                    $status = ($afterClose === 'very_late') ? 'very_late' : 'late';
                }
            }

            $updateStmt->execute([(int)$toEventId, $status, (int)$row['id']]);
            $count++;
        }

        return $count;
    }
}
