<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class SportModel extends Model
{
    /**
     * Master Catalog of 7 Sport Categories & 24 Sports
     * metric: 'distance_duration' (Lari, Bersepeda) | 'duration' (all others)
     */
    public static function getSportCatalog()
    {
        return [
            'Kardio & Daya Tahan' => [
                'icon' => 'ri-heart-pulse-line',
                'color' => 'emerald',
                'sports' => [
                    ['name' => 'Lari', 'metric' => 'distance_duration', 'unit_label' => 'm/km', 'icon' => 'ri-run-line'],
                    ['name' => 'Bersepeda', 'metric' => 'distance_duration', 'unit_label' => 'km/jam', 'icon' => 'ri-riding-line'],
                    ['name' => 'Berenang', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-water-flash-line'],
                    ['name' => 'Latihan Interval Intensitas Tinggi', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-flashlight-line'],
                ],
            ],
            'Kekuatan' => [
                'icon' => 'ri-boxing-line',
                'color' => 'orange',
                'sports' => [
                    ['name' => 'Angkat Beban', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-bar-chart-grouped-line'],
                    ['name' => 'Kalistenik', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-body-scan-line'],
                ],
            ],
            'Kelenturan & Keseimbangan' => [
                'icon' => 'ri-mental-health-line',
                'color' => 'teal',
                'sports' => [
                    ['name' => 'Yoga', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-leaf-line'],
                    ['name' => 'Pilates', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-sparkling-line'],
                    ['name' => 'Latihan Mobilitas', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-refresh-line'],
                    ['name' => 'Senam', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-user-smile-line'],
                ],
            ],
            'Olahraga Raket' => [
                'icon' => 'ri-ping-pong-line',
                'color' => 'sky',
                'sports' => [
                    ['name' => 'Bulu Tangkis', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-ping-pong-line'],
                    ['name' => 'Tenis', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-basketball-line'],
                    ['name' => 'Padel', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-ping-pong-line'],
                    ['name' => 'Tenis Meja', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-ping-pong-line'],
                ],
            ],
            'Olahraga Tim' => [
                'icon' => 'ri-football-line',
                'color' => 'indigo',
                'sports' => [
                    ['name' => 'Sepak Bola', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-football-line'],
                    ['name' => 'Futsal', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-football-line'],
                    ['name' => 'Bola Basket', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-basketball-line'],
                    ['name' => 'Bola Voli', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-basketball-line'],
                ],
            ],
            'Bela Diri' => [
                'icon' => 'ri-sword-line',
                'color' => 'rose',
                'sports' => [
                    ['name' => 'Pencak Silat', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-shield-star-line'],
                    ['name' => 'Tinju', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-boxing-line'],
                    ['name' => 'Muay Thai', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-boxing-line'],
                    ['name' => 'Karate', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-shield-line'],
                    ['name' => 'Taekwondo', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-shield-line'],
                ],
            ],
            'Gerak, Keterampilan & Rekreasi' => [
                'icon' => 'ri-compass-3-line',
                'color' => 'amber',
                'sports' => [
                    ['name' => 'Panjat Tebing', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-landscape-line'],
                    ['name' => 'Tari', 'metric' => 'duration', 'unit_label' => 'Durasi', 'icon' => 'ri-music-2-line'],
                ],
            ],
        ];
    }

    public static function getSportMeta($sportName)
    {
        foreach (self::getSportCatalog() as $catName => $catData) {
            foreach ($catData['sports'] as $sport) {
                if (strcasecmp($sport['name'], (string)$sportName) === 0) {
                    return array_merge($sport, [
                        'category' => $catName,
                        'color' => $catData['color'],
                    ]);
                }
            }
        }
        return [
            'name' => $sportName ?: 'Lari',
            'category' => 'Kardio & Daya Tahan',
            'metric' => 'duration',
            'unit_label' => 'Durasi',
            'icon' => 'ri-run-line',
            'color' => 'emerald',
        ];
    }

    public static function isDistanceSport($sportName)
    {
        return self::getSportMeta($sportName)['metric'] === 'distance_duration';
    }

    public function __construct()
    {
        parent::__construct();
        $this->ensureTablesExist();
    }

    private static $schemaChecked = false;

    private function ensureTablesExist()
    {
        if (self::$schemaChecked) return;
        self::$schemaChecked = true;

        try {
            $hasEventSport = $this->db->query("SHOW COLUMNS FROM runner_events LIKE 'sport_type'")->fetchAll();
            if (!empty($hasEventSport)) {
                return;
            }

            $check = $this->db->query("SHOW TABLES LIKE 'runner_events'")->fetchAll();
            if (empty($check)) {
                $this->db->exec("CREATE TABLE IF NOT EXISTS `runner_groups` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `name` varchar(100) NOT NULL,
                    `description` text DEFAULT NULL,
                    `created_at` datetime DEFAULT current_timestamp(),
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

                $this->db->exec("CREATE TABLE IF NOT EXISTS `runner_events` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `group_id` int(11) DEFAULT NULL,
                    `name` varchar(255) NOT NULL,
                    `slug` varchar(255) NOT NULL,
                    `description` text DEFAULT NULL,
                    `start_date` date NOT NULL,
                    `end_date` date NOT NULL,
                    `target_km` decimal(8,2) NOT NULL DEFAULT 42.00,
                    `mode` enum('MANUAL','HYBRID','AUTO') NOT NULL DEFAULT 'MANUAL',
                    `team_mode` enum('solo','team') NOT NULL DEFAULT 'solo',
                    `team_size` int(11) DEFAULT 1,
                    `cost` decimal(12,2) NOT NULL DEFAULT 0.00,
                    `status` enum('DRAFT','ACTIVE','COMPLETED') NOT NULL DEFAULT 'ACTIVE',
                    `created_by` int(11) DEFAULT NULL,
                    `created_at` datetime DEFAULT current_timestamp(),
                    `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                    PRIMARY KEY (`id`),
                    KEY `group_id` (`group_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

                $this->db->exec("CREATE TABLE IF NOT EXISTS `runner_participants` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `event_id` int(11) NOT NULL,
                    `user_id` int(11) NOT NULL,
                    `bib_number` varchar(50) DEFAULT NULL,
                    `registered_at` datetime DEFAULT current_timestamp(),
                    `payment_status` enum('FREE','UNPAID','PENDING','PAID') NOT NULL DEFAULT 'FREE',
                    `payment_proof` varchar(255) DEFAULT NULL,
                    `total_km` decimal(8,2) NOT NULL DEFAULT 0.00,
                    `total_duration_seconds` int(11) NOT NULL DEFAULT 0,
                    `total_elevation_m` int(11) NOT NULL DEFAULT 0,
                    `activity_count` int(11) NOT NULL DEFAULT 0,
                    `is_finisher` tinyint(1) NOT NULL DEFAULT 0,
                    `finished_at` datetime DEFAULT NULL,
                    `finisher_rank` int(11) DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_event_user` (`event_id`,`user_id`),
                    KEY `user_id` (`user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

                $this->db->exec("CREATE TABLE IF NOT EXISTS `runner_activities` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `event_id` int(11) NOT NULL,
                    `participant_id` int(11) NOT NULL,
                    `user_id` int(11) NOT NULL,
                    `activity_date` date NOT NULL,
                    `activity_type` enum('Run','Walk','Treadmill','Trail Run') NOT NULL DEFAULT 'Run',
                    `distance_km` decimal(8,2) NOT NULL,
                    `duration_seconds` int(11) NOT NULL,
                    `pace_seconds` int(11) NOT NULL,
                    `elevation_gain_m` int(11) NOT NULL DEFAULT 0,
                    `strava_url` varchar(500) DEFAULT NULL,
                    `notes` text DEFAULT NULL,
                    `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
                    `verified_by` int(11) DEFAULT NULL,
                    `verified_at` datetime DEFAULT NULL,
                    `rejection_reason` text DEFAULT NULL,
                    `created_at` datetime DEFAULT current_timestamp(),
                    `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                    PRIMARY KEY (`id`),
                    KEY `event_id` (`event_id`),
                    KEY `participant_id` (`participant_id`),
                    KEY `user_id` (`user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

                // Seed initial group & event
                $this->db->exec("INSERT INTO runner_groups (name, description) VALUES ('Monthly Challenges', 'Tantangan kebugaran lari bulanan guru dan staf')");
                $this->db->exec("INSERT INTO runner_groups (name, description) VALUES ('Special Edition', 'Event lari khusus peringatan atau charity')");
                $this->db->exec("INSERT INTO runner_events (group_id, name, slug, description, start_date, end_date, target_km, mode, team_mode, cost, status)
                    VALUES (1, 'KMI Virtual Run 42K', 'kmi-virtual-run-42k', 'Tantangan akumulasi lari 42 KM untuk kebugaran para guru dan staf KMI', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 60 DAY), 42.00, 'MANUAL', 'solo', 0.00, 'ACTIVE')");
            }

            // Schema upgrade for Multi-Sport & Manager Support
            $cols = $this->db->query("SHOW COLUMNS FROM runner_activities")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('sport_category', $cols, true)) {
                $this->db->exec("ALTER TABLE runner_activities ADD COLUMN `sport_category` varchar(100) NOT NULL DEFAULT 'Kardio & Daya Tahan' AFTER `activity_date`");
            }
            if (!in_array('sport_type', $cols, true)) {
                $this->db->exec("ALTER TABLE runner_activities ADD COLUMN `sport_type` varchar(100) NOT NULL DEFAULT 'Lari' AFTER `sport_category`");
            }
            if (!in_array('proof_image', $cols, true)) {
                $this->db->exec("ALTER TABLE runner_activities ADD COLUMN `proof_image` text DEFAULT NULL AFTER `strava_url`");
            } else {
                $this->db->exec("ALTER TABLE runner_activities MODIFY COLUMN `proof_image` text DEFAULT NULL");
            }
            $evCols = $this->db->query("SHOW COLUMNS FROM runner_events")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('sport_category', $evCols, true)) {
                $this->db->exec("ALTER TABLE runner_events ADD COLUMN `sport_category` varchar(100) NOT NULL DEFAULT 'Kardio & Daya Tahan' AFTER `description`");
            }
            if (!in_array('sport_type', $evCols, true)) {
                $this->db->exec("ALTER TABLE runner_events ADD COLUMN `sport_type` varchar(100) NOT NULL DEFAULT 'Lari' AFTER `sport_category`");
            }
            // Allow flexible activity_type & optional event/distance
            $this->db->exec("ALTER TABLE runner_activities MODIFY COLUMN `activity_type` varchar(100) NOT NULL DEFAULT 'Lari'");
            $this->db->exec("ALTER TABLE runner_activities MODIFY COLUMN `event_id` int(11) NOT NULL DEFAULT 0");
            $this->db->exec("ALTER TABLE runner_activities MODIFY COLUMN `participant_id` int(11) NOT NULL DEFAULT 0");
            $this->db->exec("ALTER TABLE runner_activities MODIFY COLUMN `distance_km` decimal(8,2) NOT NULL DEFAULT 0.00");
            $this->db->exec("ALTER TABLE runner_activities MODIFY COLUMN `pace_seconds` int(11) NOT NULL DEFAULT 0");

            $this->db->exec("CREATE TABLE IF NOT EXISTS `sport_managers` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `user_id` int(11) NOT NULL,
                `assigned_sports` text DEFAULT NULL,
                `created_by` int(11) DEFAULT NULL,
                `created_at` datetime DEFAULT current_timestamp(),
                `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_sport_manager_user` (`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (\Exception $e) {
            // Ignore if restricted or already exists
        }
    }

    // ==========================================
    // 1. EVENT & GROUP MANAGEMENT
    // ==========================================

    /**
     * @return array
     */
    public function getGroups()
    {
        $sql = "SELECT g.*, 
                       (SELECT COUNT(*) FROM runner_events e WHERE e.group_id = g.id) as event_count 
                FROM runner_groups g 
                ORDER BY g.name ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveGroup($data, $desc = '')
    {
        if (is_string($data)) {
            $name = $data;
            $id = null;
        } else {
            $id = !empty($data['id']) ? (int)$data['id'] : null;
            $name = trim($data['name'] ?? '');
            $desc = trim($data['description'] ?? '');
        }

        if ($id) {
            $stmt = $this->db->prepare("UPDATE runner_groups SET name = ?, description = ? WHERE id = ?");
            $stmt->execute([$name, $desc, $id]);
            return $id;
        } else {
            $stmt = $this->db->prepare("INSERT INTO runner_groups (name, description) VALUES (?, ?)");
            $stmt->execute([$name, $desc]);
            return (int)$this->db->lastInsertId();
        }
    }

    public function deleteGroup($id)
    {
        // Unlink events terlebih dahulu agar data event tetap aman
        $this->db->prepare("UPDATE runner_events SET group_id = NULL WHERE group_id = ?")->execute([(int)$id]);
        $stmt = $this->db->prepare("DELETE FROM runner_groups WHERE id = ?");
        return $stmt->execute([(int)$id]);
    }

    public function getAllEvents()
    {
        $sql = "SELECT e.*, g.name as group_name,
                       (SELECT COUNT(*) FROM runner_participants p WHERE p.event_id = e.id) as participant_count,
                       (SELECT COUNT(*) FROM runner_participants p WHERE p.event_id = e.id AND p.is_finisher = 1) as finisher_count
                FROM runner_events e
                LEFT JOIN runner_groups g ON e.group_id = g.id
                ORDER BY e.status = 'ACTIVE' DESC, e.start_date DESC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActiveEvents()
    {
        $sql = "SELECT e.*, g.name as group_name,
                       (SELECT COUNT(*) FROM runner_participants p WHERE p.event_id = e.id AND p.is_finisher = 1) as finisher_count
                FROM runner_events e
                LEFT JOIN runner_groups g ON e.group_id = g.id
                WHERE e.status = 'ACTIVE'
                ORDER BY e.start_date DESC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getEventById($id)
    {
        $sql = "SELECT e.*, g.name as group_name,
                       (SELECT COUNT(*) FROM runner_participants p WHERE p.event_id = e.id AND p.is_finisher = 1) as finisher_count,
                       (SELECT COUNT(*) FROM runner_participants p WHERE p.event_id = e.id) as participant_count
                FROM runner_events e
                LEFT JOIN runner_groups g ON e.group_id = g.id
                WHERE e.id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([(int)$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function decodeProofImages($proofValue)
    {
        if (empty($proofValue)) return [];
        $str = trim((string)$proofValue);
        if ($str === '') return [];
        if ($str[0] === '[') {
            $decoded = json_decode($str, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map('strval', $decoded)));
            }
        }
        return [$str];
    }

    public function saveEvent($data)
    {
        $slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower(trim($data['name'])));
        $slug = trim($slug, '-');
        $meta = self::getSportMeta($data['sport_type'] ?? 'Lari');
        $sportType = $meta['name'];
        $sportCategory = $meta['category'];

        if (!empty($data['id'])) {
            $sql = "UPDATE runner_events SET 
                        group_id = ?, name = ?, slug = ?, description = ?,
                        sport_category = ?, sport_type = ?,
                        start_date = ?, end_date = ?, target_km = ?, mode = ?,
                        team_mode = ?, cost = ?, status = ?
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                !empty($data['group_id']) ? (int)$data['group_id'] : null,
                $data['name'],
                $slug,
                $data['description'] ?? '',
                $sportCategory,
                $sportType,
                $data['start_date'],
                $data['end_date'],
                (float)$data['target_km'],
                $data['mode'] ?? 'MANUAL',
                $data['team_mode'] ?? 'solo',
                (float)($data['cost'] ?? 0),
                $data['status'] ?? 'ACTIVE',
                (int)$data['id']
            ]);
            return (int)$data['id'];
        } else {
            $sql = "INSERT INTO runner_events (
                        group_id, name, slug, description, sport_category, sport_type,
                        start_date, end_date, target_km, mode, team_mode, cost, status, created_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                !empty($data['group_id']) ? (int)$data['group_id'] : null,
                $data['name'],
                $slug,
                $data['description'] ?? '',
                $sportCategory,
                $sportType,
                $data['start_date'],
                $data['end_date'],
                (float)$data['target_km'],
                $data['mode'] ?? 'MANUAL',
                $data['team_mode'] ?? 'solo',
                (float)($data['cost'] ?? 0),
                $data['status'] ?? 'ACTIVE',
                $data['created_by'] ?? null
            ]);
            return (int)$this->db->lastInsertId();
        }
    }

    public function deleteEvent($id)
    {
        $stmt = $this->db->prepare("DELETE FROM runner_events WHERE id = ?");
        return $stmt->execute([(int)$id]);
    }

    // ==========================================
    // 2. PARTICIPANTS & LEADERBOARD
    // ==========================================

    /**
     * @return array|false
     */
    public function getParticipant($eventId, $userId)
    {
        $sql = "SELECT p.*, u.nama, u.username, tp.nip, tp.phone as hp, tp.profile_picture
                FROM runner_participants p
                JOIN users u ON p.user_id = u.id
                LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
                WHERE p.event_id = ? AND p.user_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([(int)$eventId, (int)$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function joinEvent($eventId, $userId, $bibNumber = null, $paymentProof = null)
    {
        $existing = $this->getParticipant($eventId, $userId);
        if ($existing) return $existing['id'];

        $event = $this->getEventById($eventId);
        $payStatus = (!empty($event['cost']) && (float)$event['cost'] > 0) ? 'PAID' : 'FREE';

        $sql = "INSERT INTO runner_participants (event_id, user_id, bib_number, payment_status, payment_proof) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            (int)$eventId,
            (int)$userId,
            $bibNumber,
            $payStatus,
            $paymentProof
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function getLeaderboard($eventId)
    {
        $sql = "SELECT p.*, u.nama, u.username, tp.nip, tp.phone as hp, tp.profile_picture,
                       (SELECT COUNT(DISTINCT rp2.event_id) FROM runner_participants rp2 WHERE rp2.user_id = p.user_id) as total_events_joined,
                       (SELECT GROUP_CONCAT(DISTINCT re2.name ORDER BY re2.start_date DESC SEPARATOR ', ')
                        FROM runner_participants rp2
                        JOIN runner_events re2 ON rp2.event_id = re2.id
                        WHERE rp2.user_id = p.user_id) as joined_events_names
                FROM runner_participants p
                JOIN users u ON p.user_id = u.id
                LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
                WHERE p.event_id = ?
                ORDER BY p.total_km DESC, p.total_duration_seconds ASC, p.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([(int)$eventId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUserJoinedEventIds($userId)
    {
        $stmt = $this->db->prepare("SELECT event_id FROM runner_participants WHERE user_id = ?");
        $stmt->execute([(int)$userId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function getEventComparisonStats($currentUserId = 0)
    {
        $overallSql = "SELECT e.id, e.name, COALESCE(NULLIF(e.sport_type, ''), 'Lari') as sport_type,
                              e.start_date, e.end_date, e.target_km,
                              COUNT(DISTINCT p.user_id) as participant_count,
                              COALESCE(SUM(CASE WHEN a.status = 'approved' THEN a.distance_km ELSE 0 END), 0) as total_km,
                              COALESCE(SUM(CASE WHEN a.status = 'approved' THEN a.duration_seconds ELSE 0 END), 0) as total_duration_seconds,
                              COUNT(CASE WHEN a.status = 'approved' THEN 1 END) as approved_count
                       FROM runner_events e
                       LEFT JOIN runner_participants p ON p.event_id = e.id
                       LEFT JOIN runner_activities a ON a.event_id = e.id
                       GROUP BY e.id, e.name, e.sport_type, e.start_date, e.end_date, e.target_km
                       HAVING approved_count > 0
                       ORDER BY e.start_date ASC, e.id ASC";
        $overall = $this->db->query($overallSql)->fetchAll(PDO::FETCH_ASSOC);

        $userSql = "SELECT a.user_id, u.nama, e.id as event_id, e.name,
                           COALESCE(NULLIF(e.sport_type, ''), 'Lari') as sport_type,
                           e.start_date,
                           COALESCE(SUM(a.distance_km), 0) as total_km,
                           COALESCE(SUM(a.duration_seconds), 0) as total_duration_seconds,
                           COUNT(*) as approved_count
                    FROM runner_activities a
                    JOIN runner_events e ON a.event_id = e.id
                    JOIN users u ON a.user_id = u.id
                    WHERE a.status = 'approved' AND a.event_id > 0
                    GROUP BY a.user_id, u.nama, e.id, e.name, e.sport_type, e.start_date
                    ORDER BY u.nama ASC, e.start_date ASC, e.id ASC";
        $rows = $this->db->query($userSql)->fetchAll(PDO::FETCH_ASSOC);

        $byUser = [];
        foreach ($rows as $r) {
            $uid = (int)$r['user_id'];
            if (!isset($byUser[$uid])) {
                $byUser[$uid] = [
                    'user_id' => $uid,
                    'nama' => $r['nama'],
                    'events' => [],
                ];
            }
            $byUser[$uid]['events'][] = [
                'id' => (int)$r['event_id'],
                'name' => $r['name'],
                'sport_type' => $r['sport_type'],
                'total_km' => (float)$r['total_km'],
                'total_duration_seconds' => (int)$r['total_duration_seconds'],
                'approved_count' => (int)$r['approved_count'],
            ];
        }

        return [
            'overall' => $overall,
            'by_user' => array_values($byUser),
            'current_user_id' => (int)$currentUserId,
        ];
    }

    public function getUserRecapSlip($userId)
    {
        $uStmt = $this->db->prepare("SELECT u.id, u.nama, u.username, tp.nip, tp.phone as hp, tp.profile_picture
                                     FROM users u
                                     LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
                                     WHERE u.id = ?");
        $uStmt->execute([(int)$userId]);
        $user = $uStmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) return null;

        $evSql = "SELECT p.*, e.name as event_name, COALESCE(NULLIF(e.sport_type, ''), 'Lari') as sport_type,
                         e.start_date, e.end_date, e.target_km, e.status as event_status
                  FROM runner_participants p
                  JOIN runner_events e ON p.event_id = e.id
                  WHERE p.user_id = ?
                  ORDER BY e.start_date DESC, e.id DESC";
        $evStmt = $this->db->prepare($evSql);
        $evStmt->execute([(int)$userId]);
        $events = $evStmt->fetchAll(PDO::FETCH_ASSOC);

        $spSql = "SELECT COALESCE(NULLIF(a.sport_type, ''), 'Lari') as sport_type,
                         COALESCE(NULLIF(a.sport_category, ''), 'Kardio & Daya Tahan') as sport_category,
                         COUNT(*) as session_count,
                         COALESCE(SUM(a.distance_km), 0) as total_km,
                         COALESCE(SUM(a.duration_seconds), 0) as total_duration_seconds,
                         MAX(a.activity_date) as last_activity_date
                  FROM runner_activities a
                  WHERE a.user_id = ? AND a.status = 'approved'
                  GROUP BY COALESCE(NULLIF(a.sport_type, ''), 'Lari'), COALESCE(NULLIF(a.sport_category, ''), 'Kardio & Daya Tahan')
                  ORDER BY session_count DESC, total_duration_seconds DESC";
        $spStmt = $this->db->prepare($spSql);
        $spStmt->execute([(int)$userId]);
        $sports = $spStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($sports as &$sp) {
            $sp['meta'] = self::getSportMeta($sp['sport_type']);
        }
        unset($sp);

        return [
            'user' => $user,
            'events' => $events,
            'sports' => $sports,
            'generated_at' => date('Y-m-d H:i:s'),
        ];
    }

    public function updateParticipantStats($participantId)
    {
        if ((int)$participantId <= 0) return;
        $part = $this->db->query("SELECT * FROM runner_participants WHERE id = " . (int)$participantId)->fetch(PDO::FETCH_ASSOC);
        if (!$part) return;

        $eventId = (int)$part['event_id'];
        $event = $this->getEventById($eventId);
        $targetKm = (float)($event['target_km'] ?? 42.0);

        // Hitung total dari aktivitas yang statusnya APPROVED
        $sql = "SELECT COUNT(*) as act_count,
                       COALESCE(SUM(distance_km), 0) as sum_km,
                       COALESCE(SUM(duration_seconds), 0) as sum_dur,
                       COALESCE(SUM(elevation_gain_m), 0) as sum_elev
                FROM runner_activities
                WHERE participant_id = ? AND status = 'approved'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([(int)$participantId]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        $totKm = (float)$stats['sum_km'];
        $totDur = (int)$stats['sum_dur'];
        $totElev = (int)$stats['sum_elev'];
        $actCount = (int)$stats['act_count'];

        $isFinisher = ($totKm >= $targetKm && $targetKm > 0) ? 1 : 0;
        $finishedAt = $part['finished_at'];
        $finisherRank = $part['finisher_rank'];

        if ($isFinisher && empty($part['is_finisher'])) {
            // Baru saja jadi finisher! Catat tanggal finish
            $lastAct = $this->db->query("SELECT activity_date, created_at FROM runner_activities 
                                         WHERE participant_id = $participantId AND status = 'approved' 
                                         ORDER BY activity_date DESC, id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            $finishedAt = $lastAct['activity_date'] ?? date('Y-m-d');

            // Hitung urutan finisher
            $priorFinisherCount = (int)$this->db->query("SELECT COUNT(*) FROM runner_participants 
                                                         WHERE event_id = $eventId AND is_finisher = 1")->fetchColumn();
            $finisherRank = $priorFinisherCount + 1;
        } elseif (!$isFinisher) {
            $finishedAt = null;
            $finisherRank = null;
        }

        $upSql = "UPDATE runner_participants SET 
                    total_km = ?, total_duration_seconds = ?, total_elevation_m = ?,
                    activity_count = ?, is_finisher = ?, finished_at = ?, finisher_rank = ?
                  WHERE id = ?";
        $upStmt = $this->db->prepare($upSql);
        $upStmt->execute([$totKm, $totDur, $totElev, $actCount, $isFinisher, $finishedAt, $finisherRank, (int)$participantId]);
    }

    // ==========================================
    // 3. ACTIVITIES (LOG LARI & VALIDASI)
    // ==========================================

    public function submitActivity($data)
    {
        $sql = "INSERT INTO runner_activities (
                    event_id, participant_id, user_id, activity_date,
                    sport_category, sport_type, activity_type, distance_km,
                    duration_seconds, pace_seconds, elevation_gain_m,
                    strava_url, proof_image, notes, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            (int)($data['event_id'] ?? 0),
            (int)($data['participant_id'] ?? 0),
            (int)$data['user_id'],
            $data['activity_date'],
            $data['sport_category'] ?? 'Kardio & Daya Tahan',
            $data['sport_type'] ?? 'Lari',
            $data['activity_type'] ?? ($data['sport_type'] ?? 'Lari'),
            (float)($data['distance_km'] ?? 0),
            (int)$data['duration_seconds'],
            (int)($data['pace_seconds'] ?? 0),
            (int)($data['elevation_gain_m'] ?? 0),
            $data['strava_url'] ?? null,
            $data['proof_image'] ?? null,
            $data['notes'] ?? null
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateActivity($id, $userId, $data, $isAdmin = false)
    {
        $stmt = $this->db->prepare("SELECT * FROM runner_activities WHERE id = ?");
        $stmt->execute([(int)$id]);
        $act = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$act) return false;

        // User can only edit their own activity, Admin can edit any activity
        if (!$isAdmin && (int)$act['user_id'] !== (int)$userId) {
            return false;
        }

        $sql = "UPDATE runner_activities SET 
                    activity_date = ?, sport_category = ?, sport_type = ?, activity_type = ?,
                    distance_km = ?, duration_seconds = ?, pace_seconds = ?,
                    elevation_gain_m = ?, strava_url = ?, proof_image = COALESCE(?, proof_image), notes = ?
                WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            $data['activity_date'],
            $data['sport_category'] ?? ($act['sport_category'] ?? 'Kardio & Daya Tahan'),
            $data['sport_type'] ?? ($act['sport_type'] ?? 'Lari'),
            $data['activity_type'] ?? ($data['sport_type'] ?? 'Lari'),
            (float)($data['distance_km'] ?? 0),
            (int)$data['duration_seconds'],
            (int)($data['pace_seconds'] ?? 0),
            (int)($data['elevation_gain_m'] ?? 0),
            $data['strava_url'] ?? null,
            $data['proof_image'] ?? null,
            $data['notes'] ?? null,
            (int)$id
        ]);

        if ($ok && $act['status'] === 'approved' && (int)$act['participant_id'] > 0) {
            $this->updateParticipantStats((int)$act['participant_id']);
        }

        return $ok;
    }

    public function deleteActivity($id, $userId, $isAdmin = false)
    {
        $stmt = $this->db->prepare("SELECT * FROM runner_activities WHERE id = ?");
        $stmt->execute([(int)$id]);
        $act = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$act) return false;

        // User can delete their own activity, Admin can delete any activity
        if (!$isAdmin && (int)$act['user_id'] !== (int)$userId) {
            return false;
        }

        $del = $this->db->prepare("DELETE FROM runner_activities WHERE id = ?");
        $ok = $del->execute([(int)$id]);
        if ($ok && $act['status'] === 'approved') {
            $this->updateParticipantStats((int)$act['participant_id']);
        }
        return $ok;
    }

    public function getActivityById($id)
    {
        $stmt = $this->db->prepare("SELECT a.*, u.nama, e.name as event_name 
                                    FROM runner_activities a
                                    JOIN users u ON a.user_id = u.id
                                    LEFT JOIN runner_events e ON a.event_id = e.id
                                    WHERE a.id = ?");
        $stmt->execute([(int)$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getActivitiesByUser($userId, $eventId = null)
    {
        $where = ["a.user_id = ?"];
        $params = [(int)$userId];
        if (!empty($eventId)) {
            $where[] = "a.event_id = ?";
            $params[] = (int)$eventId;
        }
        $whereStr = implode(" AND ", $where);
        $sql = "SELECT a.*, e.name as event_name, e.target_km 
                FROM runner_activities a
                LEFT JOIN runner_events e ON a.event_id = e.id
                WHERE $whereStr
                ORDER BY a.activity_date DESC, a.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPendingActivities($eventId = null)
    {
        $where = ["a.status = 'pending'"];
        $params = [];
        if (!empty($eventId)) {
            $where[] = "a.event_id = ?";
            $params[] = (int)$eventId;
        }
        $whereStr = implode(" AND ", $where);
        $sql = "SELECT a.*, u.nama, u.username, tp.nip, tp.phone as hp, e.name as event_name, p.total_km as current_total_km
                FROM runner_activities a
                JOIN users u ON a.user_id = u.id
                LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
                LEFT JOIN runner_events e ON a.event_id = e.id
                LEFT JOIN runner_participants p ON a.participant_id = p.id
                WHERE $whereStr
                ORDER BY a.created_at ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Multi-Sport Leaderboards:
     * Only returns sports that have >= 1 approved activity, ordered by most entries DESC.
     */
    public function getSportLeaderboards()
    {
        $summarySql = "SELECT COALESCE(NULLIF(sport_type, ''), 'Lari') as sport_type,
                              COALESCE(NULLIF(sport_category, ''), 'Kardio & Daya Tahan') as sport_category,
                              COUNT(*) as entry_count,
                              COUNT(DISTINCT user_id) as participant_count,
                              COALESCE(SUM(distance_km), 0) as total_km,
                              COALESCE(SUM(duration_seconds), 0) as total_duration_seconds
                       FROM runner_activities
                       WHERE status = 'approved'
                       GROUP BY COALESCE(NULLIF(sport_type, ''), 'Lari'), COALESCE(NULLIF(sport_category, ''), 'Kardio & Daya Tahan')
                       HAVING entry_count > 0
                       ORDER BY entry_count DESC, total_duration_seconds DESC";
        $sports = $this->db->query($summarySql)->fetchAll(PDO::FETCH_ASSOC);

        foreach ($sports as &$sp) {
            $sportName = $sp['sport_type'];
            $meta = self::getSportMeta($sportName);
            $sp['meta'] = $meta;
            $isDist = ($meta['metric'] === 'distance_duration');

            $orderSql = $isDist
                ? "total_km DESC, total_duration_seconds ASC, session_count DESC"
                : "total_duration_seconds DESC, session_count DESC";

            $rankSql = "SELECT a.user_id,
                               u.nama,
                               u.username,
                               tp.nip,
                               tp.phone as hp,
                               tp.profile_picture,
                               COUNT(*) as session_count,
                               (SELECT COUNT(DISTINCT rp.event_id) FROM runner_participants rp WHERE rp.user_id = a.user_id) as total_events_joined,
                               COALESCE(SUM(a.distance_km), 0) as total_km,
                               COALESCE(SUM(a.duration_seconds), 0) as total_duration_seconds
                        FROM runner_activities a
                        JOIN users u ON a.user_id = u.id
                        LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
                        WHERE a.status = 'approved'
                          AND COALESCE(NULLIF(a.sport_type, ''), 'Lari') = ?
                        GROUP BY a.user_id, u.nama, u.username, tp.nip, tp.phone, tp.profile_picture
                        ORDER BY $orderSql";
            $rStmt = $this->db->prepare($rankSql);
            $rStmt->execute([$sportName]);
            $sp['leaders'] = $rStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        unset($sp);

        return $sports;
    }

    // ==========================================
    // 4. SPORT MANAGERS (APPROVER ROLE PER SPORT)
    // ==========================================

    public function getManagers()
    {
        $sql = "SELECT m.*, u.nama, u.username, tp.nip, tp.phone as hp, tp.profile_picture
                FROM sport_managers m
                JOIN users u ON m.user_id = u.id
                LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
                WHERE u.deleted_at IS NULL
                ORDER BY u.nama ASC";
        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $decoded = json_decode($r['assigned_sports'] ?? '[]', true);
            $r['sports_list'] = is_array($decoded) ? $decoded : [];
        }
        unset($r);
        return $rows;
    }

    public function getManagerAllowedSports($userId)
    {
        $stmt = $this->db->prepare("SELECT assigned_sports FROM sport_managers WHERE user_id = ? LIMIT 1");
        $stmt->execute([(int)$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return [];
        $decoded = json_decode($row['assigned_sports'] ?? '[]', true);
        return is_array($decoded) ? $decoded : [];
    }

    public function isManager($userId)
    {
        return !empty($this->getManagerAllowedSports($userId));
    }

    public function canVerifySport($userId, $sportType)
    {
        $allowed = $this->getManagerAllowedSports($userId);
        if (empty($allowed)) return false;
        if (in_array('*', $allowed, true)) return true;
        return in_array($sportType ?: 'Lari', $allowed, true);
    }

    public function saveManager($userId, array $sports, $adminId = null)
    {
        $cleanSports = in_array('*', $sports, true) ? ['*'] : array_values(array_unique(array_filter(array_map('trim', $sports))));
        if (empty($cleanSports)) return false;

        $json = json_encode($cleanSports, JSON_UNESCAPED_UNICODE);
        $sql = "INSERT INTO sport_managers (user_id, assigned_sports, created_by)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE assigned_sports = VALUES(assigned_sports), updated_at = NOW()";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([(int)$userId, $json, $adminId ? (int)$adminId : null]);
    }

    public function deleteManager($userId)
    {
        $stmt = $this->db->prepare("DELETE FROM sport_managers WHERE user_id = ?");
        return $stmt->execute([(int)$userId]);
    }

    public function getPendingActivitiesForReviewer($userId, $isAdmin = false)
    {
        $allPending = $this->getPendingActivities();
        if ($isAdmin) return $allPending;

        $allowed = $this->getManagerAllowedSports($userId);
        if (empty($allowed)) return [];
        if (in_array('*', $allowed, true)) return $allPending;

        return array_values(array_filter($allPending, function ($act) use ($allowed) {
            $st = $act['sport_type'] ?: 'Lari';
            return in_array($st, $allowed, true);
        }));
    }

    public function getAllActiveTeachers()
    {
        $sql = "SELECT u.id, u.nama, u.username, tp.nip, tp.phone as hp
                FROM users u
                LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
                WHERE u.role = 'pengajar' AND u.is_active = 1 AND u.deleted_at IS NULL
                ORDER BY u.nama ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function verifyActivity($activityId, $status, $adminId, $notes = '')
    {
        $act = $this->getActivityById($activityId);
        if (!$act) return false;

        $newStatus = ($status === 'approved') ? 'approved' : 'rejected';
        $sql = "UPDATE runner_activities SET 
                    status = ?, verified_by = ?, verified_at = NOW(), rejection_reason = ?
                WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([$newStatus, (int)$adminId, $notes, (int)$activityId]);

        if ($ok && (int)$act['participant_id'] > 0) {
            // Update akumulasi KM peserta
            $this->updateParticipantStats((int)$act['participant_id']);
        }
        return $ok;
    }
}
