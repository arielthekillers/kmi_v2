<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\SportModel;

class SportController extends Controller
{
    /** @var SportModel */
    private $sportModel;

    public function __construct()
    {
        $this->sportModel = new SportModel();
    }

    /**
     * Halaman Utama Modul Runner (/ekskul/runner)
     * Menggabungkan Leaderboard, Aktivitas Saya, dan Manajemen/Validasi Admin dalam 1 tampilan tab
     */
    public function redirectLegacy()
    {
        $qs = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
        $this->redirect('/ekskul/olahraga' . $qs);
    }

    public function index()
    {
        require_login();
        $user = auth_get_current_user();
        $isAdmin = (auth_get_role() === 'admin');
        $managerSports = $this->sportModel->getManagerAllowedSports($user['id']);
        $isManager = !empty($managerSports);
        $canManage = ($isAdmin || $isManager);

        $events = $this->sportModel->getActiveEvents();
        $eventId = !empty($_GET['event_id']) ? (int)$_GET['event_id'] : null;

        if (empty($eventId) && !empty($events)) {
            $eventId = (int)$events[0]['id'];
        }

        $event = $eventId ? $this->sportModel->getEventById($eventId) : null;
        $leaderboard = $eventId ? $this->sportModel->getLeaderboard($eventId) : [];
        $sportCatalog = SportModel::getSportCatalog();
        $sportLeaderboards = $this->sportModel->getSportLeaderboards();

        // Data spesifik user yang login
        $myParticipant = $eventId ? $this->sportModel->getParticipant($eventId, $user['id']) : null;
        $myActivities = $this->sportModel->getActivitiesByUser($user['id'], null);
        $myEventIds = $this->sportModel->getUserJoinedEventIds($user['id']);
        $joinedEvents = array_values(array_filter($events, function ($ev) use ($myEventIds) {
            return in_array((int)$ev['id'], $myEventIds, true);
        }));
        $eventComparison = $this->sportModel->getEventComparisonStats($user['id']);

        // Data khusus admin / sport manager
        $pendingActivities = [];
        $allEvents = [];
        $groups = [];
        $managers = [];
        $allTeachers = [];
        if ($canManage) {
            $pendingActivities = $this->sportModel->getPendingActivitiesForReviewer($user['id'], $isAdmin);
        }
        if ($isAdmin) {
            $allEvents = $this->sportModel->getAllEvents();
            $groups = $this->sportModel->getGroups();
            $managers = $this->sportModel->getManagers();
            $allTeachers = $this->sportModel->getAllActiveTeachers();
        }

        $activeTab = $_GET['tab'] ?? 'leaderboard';

        $this->view('ekskul/sports', [
            'user' => $user,
            'isAdmin' => $isAdmin,
            'isManager' => $isManager,
            'canManage' => $canManage,
            'managerSports' => $managerSports,
            'sportCatalog' => $sportCatalog,
            'sportLeaderboards' => $sportLeaderboards,
            'events' => $events,
            'eventId' => $eventId,
            'event' => $event,
            'leaderboard' => $leaderboard,
            'myParticipant' => $myParticipant,
            'myActivities' => $myActivities,
            'myEventIds' => $myEventIds,
            'joinedEvents' => $joinedEvents,
            'eventComparison' => $eventComparison,
            'pendingActivities' => $pendingActivities,
            'allEvents' => $allEvents,
            'groups' => $groups,
            'managers' => $managers,
            'allTeachers' => $allTeachers,
            'activeTab' => $activeTab
        ]);
    }

    /**
     * Guru mendaftar / bergabung ke event lari
     */
    public function join()
    {
        require_login();
        $user = auth_get_current_user();
        $eventId = (int)($_POST['event_id'] ?? 0);
        $bib = trim($_POST['bib_number'] ?? '');

        if (!$eventId) {
            add_flash('Event tidak valid.', 'error');
            $this->redirect('/ekskul/olahraga');
        }

        $proofPath = null;
        if (!empty($_FILES['payment_proof']['name']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'public/uploads/runner_proofs/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $ext = pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION);
            $fileName = 'proof_' . $eventId . '_' . $user['id'] . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['payment_proof']['tmp_name'], $uploadDir . $fileName)) {
                $proofPath = $uploadDir . $fileName;
            }
        }

        $this->sportModel->joinEvent($eventId, $user['id'], $bib ?: null, $proofPath);
        add_flash('Alhamdulillah, Anda berhasil bergabung ke event lari ini!', 'success');
        $this->redirect('/ekskul/olahraga?event_id=' . $eventId . '&tab=my_activities');
    }

    /**
     * Setor Aktivitas Lari Manual oleh Guru
     */
    public function submitActivity()
    {
        require_login();
        $user = auth_get_current_user();

        $eventId = (int)($_POST['event_id'] ?? 0);
        $actDate = $_POST['activity_date'] ?? date('Y-m-d');
        if ($eventId <= 0) {
            add_flash('Pilih event terlebih dahulu sebelum mengirim aktivitas.', 'error');
            $this->redirect('/ekskul/olahraga?tab=my_activities');
        }
        $targetEvent = $this->sportModel->getEventById($eventId);
        if (!$targetEvent || ($targetEvent['status'] ?? '') !== 'ACTIVE') {
            add_flash('Event tidak ditemukan atau sudah tidak aktif.', 'error');
            $this->redirect('/ekskul/olahraga?tab=my_activities');
        }
        $participant = $this->sportModel->getParticipant($eventId, $user['id']);
        if (!$participant) {
            add_flash('Anda belum bergabung di event ini. Silakan gabung event terlebih dahulu.', 'error');
            $this->redirect('/ekskul/olahraga?tab=my_activities');
        }
        $partId = (int)$participant['id'];
        $sportType = !empty($targetEvent['sport_type']) ? $targetEvent['sport_type'] : 'Lari';
        $meta = SportModel::getSportMeta($sportType);
        $sportType = $meta['name'];
        $sportCategory = $meta['category'];
        $isDistanceSport = ($meta['metric'] === 'distance_duration');

        $distKm = $isDistanceSport ? (float)str_replace(',', '.', $_POST['distance_km'] ?? 0) : 0.0;
        $actType = trim($_POST['activity_type'] ?? $sportType) ?: $sportType;
        $elevM = $isDistanceSport ? (int)($_POST['elevation_gain_m'] ?? 0) : 0;
        $stravaUrl = trim($_POST['strava_url'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        // Hitung durasi dalam detik (format HH:MM:SS)
        $durStr = trim($_POST['duration'] ?? '00:00:00');
        $durSec = $this->parseTimeToSeconds($durStr);

        if ($isDistanceSport && $distKm <= 0) {
            add_flash('Jarak (KM) wajib diisi lebih dari 0 untuk ' . $sportType . '.', 'error');
            $this->redirect('/ekskul/olahraga?tab=my_activities');
        }

        if ($durSec <= 0) {
            add_flash('Durasi waktu olahraga harus diisi dengan benar.', 'error');
            $this->redirect('/ekskul/olahraga?tab=my_activities');
        }

        // Upload foto bukti (1-3 foto, opsional jika sudah isi link Strava)
        $proofPath = $this->handleMultiProofUpload('proof_images', 'proof_image', 3);

        if (empty($stravaUrl) && empty($proofPath)) {
            add_flash('Wajib menyertakan Link Strava / Aktivitas atau Upload Foto Bukti.', 'error');
            $this->redirect('/ekskul/olahraga?tab=my_activities');
        }

        // Hitung pace per KM (detik) khusus olahraga jarak
        $paceSec = 0;
        if ($isDistanceSport && $distKm > 0) {
            $paceStr = trim($_POST['pace'] ?? '');
            $paceSec = $this->parseTimeToSeconds($paceStr);
            if ($paceSec <= 0) {
                $paceSec = (int)round($durSec / $distKm);
            }
        }

        $this->sportModel->submitActivity([
            'event_id' => $eventId,
            'participant_id' => $partId,
            'user_id' => $user['id'],
            'activity_date' => $actDate,
            'sport_category' => $sportCategory,
            'sport_type' => $sportType,
            'activity_type' => $actType,
            'distance_km' => $distKm,
            'duration_seconds' => $durSec,
            'pace_seconds' => $paceSec,
            'elevation_gain_m' => $elevM,
            'strava_url' => $stravaUrl ?: null,
            'proof_image' => $proofPath,
            'notes' => $notes ?: null
        ]);

        add_flash('Aktivitas ' . $sportType . ' berhasil dikirim! Menunggu persetujuan Manager/Admin.', 'success');
        $this->redirect('/ekskul/olahraga?tab=my_activities');
    }

    /**
     * Edit Aktivitas Lari
     */
    public function updateActivity()
    {
        require_login();
        $user = auth_get_current_user();
        $isAdmin = (auth_get_role() === 'admin');

        $id = (int)($_POST['activity_id'] ?? 0);
        $eventId = (int)($_POST['event_id'] ?? 0);
        $actDate = $_POST['activity_date'] ?? date('Y-m-d');
        if ($eventId <= 0) {
            add_flash('Pilih event terlebih dahulu sebelum mengirim aktivitas.', 'error');
            $this->redirect('/ekskul/olahraga?tab=my_activities');
        }
        $targetEvent = $this->sportModel->getEventById($eventId);
        if (!$targetEvent || ($targetEvent['status'] ?? '') !== 'ACTIVE') {
            add_flash('Event tidak ditemukan atau sudah tidak aktif.', 'error');
            $this->redirect('/ekskul/olahraga?tab=my_activities');
        }
        $participant = $this->sportModel->getParticipant($eventId, $user['id']);
        if (!$participant) {
            add_flash('Anda belum bergabung di event ini. Silakan gabung event terlebih dahulu.', 'error');
            $this->redirect('/ekskul/olahraga?tab=my_activities');
        }
        $partId = (int)$participant['id'];
        $sportType = !empty($targetEvent['sport_type']) ? $targetEvent['sport_type'] : 'Lari';
        $meta = SportModel::getSportMeta($sportType);
        $sportType = $meta['name'];
        $sportCategory = $meta['category'];
        $isDistanceSport = ($meta['metric'] === 'distance_duration');

        $distKm = $isDistanceSport ? (float)str_replace(',', '.', $_POST['distance_km'] ?? 0) : 0.0;
        $actType = trim($_POST['activity_type'] ?? $sportType) ?: $sportType;
        $elevM = $isDistanceSport ? (int)($_POST['elevation_gain_m'] ?? 0) : 0;
        $stravaUrl = trim($_POST['strava_url'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $proofPath = $this->handleMultiProofUpload('proof_images', 'proof_image', 3);

        $durStr = trim($_POST['duration'] ?? '00:00:00');
        $durSec = $this->parseTimeToSeconds($durStr);
        $paceSec = ($isDistanceSport && $distKm > 0) ? (int)round($durSec / $distKm) : 0;

        $ok = $this->sportModel->updateActivity($id, $user['id'], [
            'activity_date' => $actDate,
            'sport_category' => $sportCategory,
            'sport_type' => $sportType,
            'activity_type' => $actType,
            'distance_km' => $distKm,
            'duration_seconds' => $durSec,
            'pace_seconds' => $paceSec,
            'elevation_gain_m' => $elevM,
            'strava_url' => $stravaUrl ?: null,
            'proof_image' => $proofPath,
            'notes' => $notes ?: null
        ], $isAdmin);

        if ($ok) {
            add_flash('Aktivitas olahraga berhasil diperbarui.', 'success');
        } else {
            add_flash('Gagal memperbarui aktivitas.', 'error');
        }

        $redirectTab = !empty($_POST['redirect_tab']) ? $_POST['redirect_tab'] : 'my_activities';
        $this->redirect('/ekskul/olahraga?event_id=' . $eventId . '&tab=' . $redirectTab);
    }

    /**
     * Hapus Aktivitas Lari
     */
    public function deleteActivity()
    {
        require_login();
        $user = auth_get_current_user();
        $isAdmin = (auth_get_role() === 'admin');

        $id = (int)($_POST['activity_id'] ?? 0);
        $eventId = (int)($_POST['event_id'] ?? 0);

        $ok = $this->sportModel->deleteActivity($id, $user['id'], $isAdmin);
        if ($ok) {
            add_flash('Aktivitas berhasil dihapus.', 'success');
        } else {
            add_flash('Gagal menghapus aktivitas.', 'error');
        }

        $redirectTab = !empty($_POST['redirect_tab']) ? $_POST['redirect_tab'] : ($isAdmin && !empty($_GET['from_admin']) ? 'admin_panel' : 'my_activities');
        $this->redirect('/ekskul/olahraga?event_id=' . $eventId . '&tab=' . $redirectTab);
    }

    /**
     * Ambil aktivitas user per event dalam format JSON (untuk modal detail admin)
     */
    public function getUserActivities()
    {
        require_login();
        $currentUser = auth_get_current_user();
        $isAdmin = (auth_get_role() === 'admin');

        $userId = (int)($_GET['user_id'] ?? 0);
        $eventId = (int)($_GET['event_id'] ?? 0);

        // Keamanan: Guru hanya boleh melihat miliknya, Admin bisa melihat siapa saja
        if (!$isAdmin && (int)$currentUser['id'] !== $userId) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Akses ditolak']);
            exit;
        }

        $activities = $this->sportModel->getActivitiesByUser($userId, $eventId);
        foreach ($activities as &$act) {
            $act['proof_images'] = SportModel::decodeProofImages($act['proof_image'] ?? '');
        }
        unset($act);
        
        $db = \App\Core\Database::getInstance()->getConnection();
        $uStmt = $db->prepare("SELECT id, nama, username FROM users WHERE id = ?");
        $uStmt->execute([$userId]);
        $targetUser = $uStmt->fetch(\PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode([
            'user' => $targetUser,
            'activities' => $activities
        ]);
        exit;
    }

    /**
     * Ambil Slip Rekap Aktivitas Peserta (semua event & cabang olahraga) dalam format JSON
     */
    public function getUserRecapSlip()
    {
        require_login();
        $currentUser = auth_get_current_user();
        $isAdmin = (auth_get_role() === 'admin');
        $isManager = $this->sportModel->isManager($currentUser['id']);
        $userId = (int)($_GET['user_id'] ?? $currentUser['id']);

        if (!$isAdmin && !$isManager && (int)$currentUser['id'] !== $userId) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Akses ditolak']);
            exit;
        }

        $recap = $this->sportModel->getUserRecapSlip($userId);
        header('Content-Type: application/json');
        echo json_encode($recap ?: ['error' => 'Peserta tidak ditemukan']);
        exit;
    }

    /**
     * Verifikasi Aktivitas oleh Admin atau Sport Manager (Setujui / Tolak)
     */
    public function verifyActivity()
    {
        require_login();
        $reviewer = auth_get_current_user();
        $isAdmin = (auth_get_role() === 'admin');

        $activityId = (int)($_POST['activity_id'] ?? 0);
        $status = $_POST['status'] ?? 'approved';
        $reason = trim($_POST['rejection_reason'] ?? '');
        $eventId = (int)($_POST['event_id'] ?? 0);

        $act = $this->sportModel->getActivityById($activityId);
        if (!$act) {
            add_flash('Aktivitas tidak ditemukan.', 'error');
            $this->redirect('/ekskul/olahraga?tab=admin_panel');
        }

        $sportType = $act['sport_type'] ?: 'Lari';
        if (!$isAdmin && !$this->sportModel->canVerifySport($reviewer['id'], $sportType)) {
            add_flash('Akses ditolak. Anda tidak ditugaskan sebagai Approver untuk olahraga ' . $sportType . '.', 'error');
            $this->redirect('/ekskul/olahraga?tab=admin_panel');
        }

        $ok = $this->sportModel->verifyActivity($activityId, $status, $reviewer['id'], $reason);
        if ($ok) {
            if ($status === 'approved') {
                add_flash('Aktivitas ' . $sportType . ' berhasil disetujui.', 'success');
            } else {
                add_flash('Aktivitas ' . $sportType . ' ditolak dengan alasan yang dicatat.', 'info');
            }
        } else {
            add_flash('Gagal memverifikasi aktivitas.', 'error');
        }

        $this->redirect('/ekskul/olahraga?event_id=' . $eventId . '&tab=validation');
    }

    /**
     * Simpan / Update Manager Olahraga (Admin Only)
     */
    public function saveManager()
    {
        require_admin();
        $admin = auth_get_current_user();
        $userId = (int)($_POST['user_id'] ?? 0);
        $selectAll = !empty($_POST['select_all']);
        $sports = $selectAll ? ['*'] : ($_POST['sports'] ?? []);

        if ($userId <= 0 || empty($sports)) {
            add_flash('Pilih pengajar dan minimal 1 cabang olahraga (atau Pilih Semua).', 'error');
            $this->redirect('/ekskul/olahraga?tab=approvers');
        }

        $this->sportModel->saveManager($userId, $sports, $admin['id']);
        add_flash('Hak akses Approver Olahraga berhasil disimpan.', 'success');
        $this->redirect('/ekskul/olahraga?tab=approvers');
    }

    /**
     * Hapus Manager Olahraga (Admin Only)
     */
    public function deleteManager()
    {
        require_admin();
        $userId = (int)($_POST['user_id'] ?? 0);
        if ($userId > 0) {
            $this->sportModel->deleteManager($userId);
            add_flash('Approver olahraga berhasil dihapus.', 'success');
        }
        $this->redirect('/ekskul/olahraga?tab=approvers');
    }

    /**
     * Simpan Event Baru / Edit Event oleh Admin
     */
    public function saveEvent()
    {
        require_admin();
        $admin = auth_get_current_user();

        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $name = trim($_POST['name'] ?? '');
        $groupId = !empty($_POST['group_id']) ? (int)$_POST['group_id'] : null;
        $sportType = trim($_POST['sport_type'] ?? 'Lari');
        $sportMeta = SportModel::getSportMeta($sportType);
        $startDate = $_POST['start_date'] ?? date('Y-m-01');
        $endDate = $_POST['end_date'] ?? date('Y-m-t');
        $isCardio = ($sportMeta['category'] === 'Kardio & Daya Tahan');
        $targetKm = $isCardio ? (float)str_replace(',', '.', $_POST['target_km'] ?? 42.0) : 0.0;
        $mode = 'MANUAL';
        $cost = (float)str_replace(['.', ','], ['', '.'], $_POST['cost'] ?? 0);
        $status = $_POST['status'] ?? 'ACTIVE';
        $desc = trim($_POST['description'] ?? '');

        // Jika membuat grup baru di tempat
        $newGroup = trim($_POST['new_group_name'] ?? '');
        if (!empty($newGroup)) {
            $groupId = $this->sportModel->saveGroup($newGroup);
        }

        if (empty($name)) {
            add_flash('Nama event wajib diisi.', 'error');
            $this->redirect('/ekskul/olahraga?tab=events');
        }

        $savedId = $this->sportModel->saveEvent([
            'id' => $id,
            'name' => $name,
            'group_id' => $groupId,
            'sport_type' => $sportType,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'target_km' => $targetKm,
            'mode' => $mode,
            'team_mode' => 'solo',
            'cost' => $cost,
            'status' => $status,
            'description' => $desc,
            'created_by' => $admin['id']
        ]);

        add_flash('Event olahraga berhasil disimpan.', 'success');
        $this->redirect('/ekskul/olahraga?event_id=' . $savedId . '&tab=events');
    }

    /**
     * Hapus Event Lari oleh Admin
     */
    public function deleteEvent()
    {
        require_admin();
        $id = (int)($_POST['id'] ?? 0);
        $this->sportModel->deleteEvent($id);
        add_flash('Event olahraga berhasil dihapus.', 'success');
        $this->redirect('/ekskul/olahraga?tab=events');
    }

    /**
     * Simpan / Update Grup Kategori oleh Admin
     */
    public function saveGroup()
    {
        require_admin();
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');

        if (empty($name)) {
            add_flash('Nama kategori wajib diisi.', 'error');
        } else {
            $this->sportModel->saveGroup([
                'id' => $id,
                'name' => $name,
                'description' => $desc
            ]);
            add_flash('Kategori event berhasil disimpan.', 'success');
        }

        $this->redirect('/ekskul/olahraga?tab=events');
    }

    /**
     * Hapus Grup Kategori oleh Admin
     */
    public function deleteGroup()
    {
        require_admin();
        $id = (int)($_POST['id'] ?? 0);
        $this->sportModel->deleteGroup($id);
        add_flash('Kategori event berhasil dihapus.', 'success');
        $this->redirect('/ekskul/olahraga?tab=events');
    }

    // ==========================================
    // HELPER METHODS
    // ==========================================

    private function handleMultiProofUpload($multiField = 'proof_images', $singleField = 'proof_image', $maxFiles = 3)
    {
        $paths = [];
        $uploadDir = 'public/uploads/sport_proofs/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (!empty($_FILES[$multiField]['name']) && is_array($_FILES[$multiField]['name'])) {
            $count = count($_FILES[$multiField]['name']);
            for ($i = 0; $i < $count && count($paths) < $maxFiles; $i++) {
                if (($_FILES[$multiField]['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    continue;
                }
                $ext = strtolower(pathinfo($_FILES[$multiField]['name'][$i], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    continue;
                }
                $filename = 'proof_' . time() . '_' . mt_rand(1000, 9999) . '_' . $i . '.' . $ext;
                $target = $uploadDir . $filename;
                if (move_uploaded_file($_FILES[$multiField]['tmp_name'][$i], $target)) {
                    $paths[] = $target;
                }
            }
        }

        if (empty($paths)) {
            $single = $this->handleProofUpload($singleField);
            if ($single) {
                $paths[] = $single;
            }
        }

        if (empty($paths)) {
            return null;
        }
        return count($paths) === 1 ? $paths[0] : json_encode($paths, JSON_UNESCAPED_SLASHES);
    }

    private function handleProofUpload($fieldName = 'proof_image')
    {
        if (empty($_FILES[$fieldName]['name']) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $ext = strtolower(pathinfo($_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }
        $uploadDir = 'public/uploads/sport_proofs/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $filename = 'proof_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
        $target = $uploadDir . $filename;
        if (move_uploaded_file($_FILES[$fieldName]['tmp_name'], $target)) {
            return $target;
        }
        return null;
    }

    private function parseTimeToSeconds($timeStr)
    {
        if (empty($timeStr)) return 0;
        $parts = array_map('intval', explode(':', $timeStr));
        if (count($parts) === 3) {
            return ($parts[0] * 3600) + ($parts[1] * 60) + $parts[2];
        } elseif (count($parts) === 2) {
            return ($parts[0] * 60) + $parts[1];
        } elseif (count($parts) === 1) {
            return $parts[0] * 60; // default menit
        }
        return 0;
    }
}
