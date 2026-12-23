<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\GradeModel;
use App\Models\KelasModel;
use App\Models\SubjectModel;
use App\Models\TeacherModel;

class GradeController extends Controller {
    
    public function index() {
        require_login();
        
        $gradeModel = new GradeModel();
        $kelasModel = new KelasModel();
        $subjectModel = new SubjectModel();
        $teacherModel = new TeacherModel();
        $ayModel = new \App\Models\AcademicYearModel();

        // Academic Years list for filter
        $academicYears = $ayModel->getAll();

        // Data for Filters (Active Year Only)
        $kelas = $kelasModel->findAllActive();
        // Sort Kelas
         try {
            uasort($kelas, function ($a, $b) {
                $t = strnatcmp($a['tingkat'] ?? '', $b['tingkat'] ?? '');
                if ($t === 0) return strnatcmp($a['abjad'] ?? '', $b['abjad'] ?? '');
                return $t;
            });
        } catch (\Throwable $e) {}

        $allSubjects = $subjectModel->findAll();
        usort($allSubjects, function($a, $b) { return strnatcmp($a['nama'], $b['nama']); });
        
        $allTeachers = $teacherModel->findAll(); // Or filter logic
        $pengajar = [];
        foreach ($allTeachers as $t) {
             if (in_array($t['role'], ['pengajar', 'admin'])) {
                 $pengajar[] = $t;
             }
        }
        usort($pengajar, function($a, $b) { return strnatcmp($a['nama'], $b['nama']); });

        // Active Sessions & Multi-Session Context
        $allSessions = $gradeModel->getSessions($this->currentYear['id']);
        $activeSessions = $gradeModel->getActiveSessions($this->currentYear['id']);

        $typeMap = [
            'UUPT' => 'Ulangan Umum Pertengahan Tahun',
            'UPT'  => 'Ujian Pertengahan Tahun',
            'UUAT' => 'Ulangan Umum Akhir Tahun',
            'UAT'  => 'Ujian Akhir Tahun',
            'USA'  => 'Ujian Siswa Akhir'
        ];

        // Session selection handling
        $requestedSessionId = $_GET['session'] ?? null;
        if ($requestedSessionId !== null && $requestedSessionId !== '') {
            $selectedSessionId = (int)$requestedSessionId;
            $_SESSION['kmi_exam_session_id'] = $selectedSessionId;
        } else {
            $selectedSessionId = $_SESSION['kmi_exam_session_id'] ?? null;
        }

        // Determine if Gateway (Session Picker) should be shown
        $showGateway = false;
        if (isset($_GET['select_session']) || isset($_GET['gateway'])) {
            $showGateway = true;
        } elseif (count($activeSessions) > 1 && !isset($_GET['session']) && empty($_SESSION['kmi_exam_session_id'])) {
            $showGateway = true;
        }

        // Active Session Resolution
        $activeSession = $gradeModel->getActiveSession($this->currentYear['id'], $selectedSessionId);
        if (!$activeSession && !empty($allSessions)) {
            $activeSession = reset($allSessions);
        }

        // Filter classes by session type:
        // USA: khusus tingkat 6
        // Selain USA (UUPT, UPT, UUAT, UAT): khusus tingkat 1-5 (tanpa kelas 6)
        $isUSA = (isset($activeSession['type']) && strtoupper($activeSession['type']) === 'USA');
        $kelas = array_values(array_filter($kelas, function ($k) use ($isUSA) {
            $tingkat = trim($k['tingkat'] ?? '');
            return $isUSA ? ($tingkat === '6') : ($tingkat !== '6');
        }));

        // Role Constraints
        $userRole = auth_get_role();
        $userId = auth_get_user_id();
        $currentSessionId = $activeSession['id'] ?? null;
        $isPanitia = auth_is_panitia($currentSessionId);

        // Prepare Gateway data if gateway is displayed
        $gatewaySessions = [];
        if ($showGateway && !empty($activeSessions)) {
            foreach ($activeSessions as $as) {
                $asFilters = [
                    'academic_year_id' => $this->currentYear['id'],
                    'exam_session_id' => $as['id']
                ];
                if ($userRole === 'pengajar' && $userId && !auth_is_panitia($as['id'])) {
                    $asFilters['pengajar'] = $userId;
                    $asFilters['exclude_oral_only'] = true;
                }
                $asExams = $gradeModel->getAllExams($asFilters);
                $tot = count($asExams);
                $done = 0;
                foreach ($asExams as $ex) {
                    if (($ex['status'] ?? '') === 'selesai') $done++;
                }
                $as['total_exams'] = $tot;
                $as['selesai_exams'] = $done;
                $as['percent'] = $tot > 0 ? round(($done / $tot) * 100) : 0;
                $as['full_name'] = $typeMap[$as['type']] ?? $as['type'];
                $gatewaySessions[] = $as;
            }
        }

        // Stats and Progress per Class (Academic Session wide)
        $progressFilters = [
            'academic_year_id' => $this->currentYear['id'],
            'exam_session_id' => ($activeSession['id'] ?? '')
        ];
        if ($userRole === 'pengajar' && $userId && !$isPanitia) {
            $progressFilters['pengajar'] = $userId;
            $progressFilters['exclude_oral_only'] = true;
        }
        $allExamsForStats = $gradeModel->getAllExams($progressFilters);

        $classProgress = [];
        foreach ($allExamsForStats as $exam) {
            $klsId = $exam['kelas_id'];
            if (!isset($classProgress[$klsId])) {
                $classProgress[$klsId] = [
                    'total' => 0,
                    'selesai' => 0
                ];
            }
            $classProgress[$klsId]['total']++;
            if (($exam['status'] ?? '') === 'selesai') {
                $classProgress[$klsId]['selesai']++;
            }
        }

        $allKelas = $kelas;

        // Decorate and filter out classes with no exams (0/0 correction)
        foreach ($kelas as $key => &$k) {
            $kId = $k['id'];
            $totalExams = $classProgress[$kId]['total'] ?? 0;
            if ($totalExams === 0) {
                unset($kelas[$key]);
            } else {
                $k['total_exams'] = $totalExams;
                $k['selesai_exams'] = $classProgress[$kId]['selesai'] ?? 0;
            }
        }
        unset($k);

        // Determine active class by default if none selected or if previously selected class is not in the filtered list
        $activeKelasId = $_GET['kelas'] ?? '';
        $validKelasIds = array_column($kelas, 'id');
        if ((empty($activeKelasId) || !in_array($activeKelasId, $validKelasIds)) && !empty($kelas)) {
            $firstKelas = reset($kelas);
            $activeKelasId = $firstKelas['id'];
        }

        // Filter Params
        $filters = [
            'academic_year_id' => $this->currentYear['id'],
            'exam_session_id' => ($activeSession['id'] ?? ''),
            'kelas' => $activeKelasId,
            'pelajaran' => $_GET['pelajaran'] ?? '',
            'pengajar' => $_GET['pengajar'] ?? '',
            'status' => $_GET['status'] ?? '',
            'has_oral' => $_GET['has_oral'] ?? ''
        ];

        if ($userRole === 'pengajar' && $userId && !$isPanitia) {
            $filters['pengajar'] = $userId;
            $filters['exclude_oral_only'] = true;
        }

        $exams = $gradeModel->getAllExams($filters);

        // Teaching Assignments Map for dynamic 'Add Koreksi'
        $scheduleModel = new \App\Models\ScheduleModel();
        $teachingMap = $scheduleModel->getAllAssignments($this->currentYear['id']);

        // Special subjects (is_special = 1) for the toggle
        $subjectModel2 = new SubjectModel();
        $specialSubjects = $subjectModel2->getSpecialSubjects();

        $this->view('grades/index', [
            'exams'           => $exams,
            'kelas'           => $kelas,
            'allKelas'        => $allKelas,
            'pelajaran'       => $allSubjects,
            'pengajar'        => $pengajar,
            'teachingMap'     => $teachingMap,
            'specialSubjects' => $specialSubjects,
            'academicYears'   => $academicYears,
            'allSessions'     => $allSessions,
            'activeSessions'  => $activeSessions,
            'activeSession'   => $activeSession,
            'isUSA'           => $isUSA,
            'showGateway'     => $showGateway,
            'gatewaySessions' => $gatewaySessions,
            'typeMap'         => $typeMap,
            'filters'         => $filters
        ]);
    }

    public function create() {
        if (!auth_can_manage_grades()) {
            add_flash('Akses ditolak.', 'error');
            $this->redirect('/grades');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_validate_token();
            
            $targetSessionId = !empty($_POST['exam_session_id']) ? (int)$_POST['exam_session_id'] : ($_SESSION['kmi_exam_session_id'] ?? null);

            $data = [
                'subject_id'      => $_POST['id_pelajaran'] ?? null,
                'kelas_id'        => $_POST['id_kelas'] ?? null,
                'teacher_id'      => $_POST['id_pengajar'] ?? null,
                'skor_maks'       => (int)($_POST['skor_maks'] ?? 100),
                'has_oral'        => (int)($_POST['has_oral'] ?? 0),
                'exam_session_id' => $targetSessionId
            ];

            if ($data['subject_id'] && $data['kelas_id'] && $data['teacher_id']) {
                $model = new GradeModel();
                try {
                    $examId = $model->createExam($data);
                    log_activity("Membuat form koreksi ujian (Pelajaran ID: {$data['subject_id']}, Kelas ID: {$data['kelas_id']})");
                    add_flash('Data koreksi berhasil ditambahkan. Silakan lengkapi nomor bayanat.', 'success');
                    $sessQuery = $targetSessionId ? '&session=' . $targetSessionId : '';
                    $this->redirect('/grades?kelas=' . $data['kelas_id'] . $sessQuery);
                } catch (\Exception $e) {
                    add_flash('Gagal: ' . $e->getMessage(), 'error');
                }
            } else {
                add_flash('Semua field harus diisi.', 'error');
            }
            $sessQuery = $targetSessionId ? '&session=' . $targetSessionId : '';
            if (!empty($data['kelas_id'])) {
                redirect('/grades?kelas=' . $data['kelas_id'] . $sessQuery);
            } else {
                redirect('/grades' . ($targetSessionId ? '?session=' . $targetSessionId : ''));
            }
        }
    }

    public function edit() {
        require_login();

        $id = $_GET['id'] ?? null;
        if (!$id) redirect('/grades');

        $model = new GradeModel();
        $exam = $model->getExamById($id);

        if (!$exam) {
            add_flash('Data koreksi tidak ditemukan.', 'error');
            redirect('/grades');
        }

        $userRole = auth_get_role();
        $isPanitia = auth_is_panitia($exam['exam_session_id'] ?? null);
        $isAdmin = ($userRole === 'admin');
        
        // Block normal teachers from oral-only exams
        if ($exam['has_oral'] == 2 && !$isAdmin && !$isPanitia) {
            add_flash('Akses ditolak: Ujian lisan saja hanya dikelola oleh Panitia.', 'error');
            redirect('/grades');
        }

        // Access Check (Ideally verify teacher ownership if not admin)
        // Legacy didn't strictly block viewing if I recall, but let's be safe.
        // Actually legacy nilai.php didn't check teacher ownership explicitly in the snippet I saw, 
        // but let's allow it for now as per legacy.

        $students = $model->getGrades($id, $exam['kelas_id'], $exam['academic_year_id']);
        
        $isPanitia = auth_is_panitia($exam['exam_session_id'] ?? null);
        $isExaminer = (isset($exam['teacher_id']) && $exam['teacher_id'] == auth_get_user_id());
        $useBayanat = (int)($exam['use_bayanat'] ?? 1);

        // Sorting for Students
        if ($isExaminer && $useBayanat == 1) {
            // Examiner sorts by bayanat (Requirement 2)
            // Handle NULL/empty bayanat by putting them at the end
            usort($students, function ($a, $b) {
                $aBay = ($a['no_bayanat'] !== null && $a['no_bayanat'] !== '') ? (int)$a['no_bayanat'] : 999999;
                $bBay = ($b['no_bayanat'] !== null && $b['no_bayanat'] !== '') ? (int)$b['no_bayanat'] : 999999;
                if ($aBay === $bBay) {
                    return strnatcasecmp($a['nama'] ?? '', $b['nama'] ?? '');
                }
                return $aBay <=> $bBay;
            });
        } else {
            // Admin/Panitia/Others or Ulangan mode (without bayanat) sort by name
            usort($students, function ($a, $b) {
                return strnatcasecmp($a['nama'] ?? '', $b['nama'] ?? '');
            });
        }

        $this->view('grades/edit', [
            'exam' => $exam,
            'students' => $students,
            'isPanitia' => $isPanitia
        ]);
    }

    public function update() {
        require_login();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/grades');
        csrf_validate_token();

        $id = $_POST['id'] ?? null;
        if (!$id) redirect('/grades');

        $model = new GradeModel();
        $exam = $model->getExamById($id);
        if (!$exam) redirect('/grades');

        $userRole = auth_get_role();
        $isPanitia = auth_is_panitia($exam['exam_session_id']);
        $isAdmin = ($userRole === 'admin');
        
        // Block normal teachers from oral-only exams
        if ($exam['has_oral'] == 2 && !$isAdmin && !$isPanitia) {
            add_flash('Akses ditolak: Ujian lisan saja hanya dikelola oleh Panitia.', 'error');
            redirect('/grades');
        }

        $sessionOpen = (isset($exam['session_is_open']) && $exam['session_is_open'] == 1);

        // Teacher Restriction: Cannot update if session is closed
        if (!$isAdmin && !$isPanitia && !$sessionOpen) {
            add_flash('Sesi input nilai untuk ujian ini sedang ditutup oleh Panitia.', 'error');
            redirect('/grades/edit?id=' . $id);
        }

        $newStatus = $exam['status'] ?? 'proses';
        $skorMaksPost = $_POST['skor_maks'] ?? null;
        $studentIds = $_POST['student_id'] ?? [];
        $noBayanats = $_POST['no_bayanat'] ?? [];
        $action = $_POST['action'] ?? 'save';

        $isExaminer = (isset($exam['teacher_id']) && $exam['teacher_id'] == auth_get_user_id());

        if ($isAdmin || $isPanitia) {
            // Admin updates skor_maks and no_bayanat mapping
            if ($skorMaksPost !== null && is_numeric($skorMaksPost)) {
                $exam['skor_maks'] = (float)$skorMaksPost;
            }
            // For Tulis (0) or Tulis & Lisan (1), only the designated examiner can finish it.
            // If the current user is NOT the examiner, force action to save.
            $targetHasOral = isset($_POST['has_oral']) ? (int)$_POST['has_oral'] : (int)$exam['has_oral'];
            if (!$isExaminer && ($targetHasOral == 0 || $targetHasOral == 1)) {
                $action = 'save';
            }
        }

        // Always process scores if provided (Requirement 3 fix)
        $skors = $_POST['skor'] ?? [];
        $skorsLisan = $_POST['skor_lisan'] ?? [];
        
        $examType = (int)($exam['has_oral'] ?? 0);
        $allFilled = true;
        $validateOral = ($isAdmin || $isPanitia);
        
        if ($examType == 0) {
            // Tulis only: check $skors
            if (empty($skors)) {
                $allFilled = false;
            } else {
                foreach ($skors as $s) {
                    if (trim($s) === '') {
                        $allFilled = false;
                        break;
                    }
                }
            }
        } elseif ($examType == 2) {
            // Lisan only: check $skorsLisan (only if user is allowed to edit/see oral scores)
            if ($validateOral) {
                if (empty($skorsLisan)) {
                    $allFilled = false;
                } else {
                    foreach ($skorsLisan as $s) {
                        if (trim($s) === '') {
                            $allFilled = false;
                            break;
                        }
                    }
                }
            }
        } elseif ($examType == 1) {
            // Tulis & Lisan: check both if admin/panitia, otherwise check only tulis
            if ($validateOral) {
                if (empty($skors) || empty($skorsLisan)) {
                    $allFilled = false;
                } else {
                    for ($i = 0; $i < count($studentIds); $i++) {
                        $sVal = isset($skors[$i]) ? trim($skors[$i]) : '';
                        $oVal = isset($skorsLisan[$i]) ? trim($skorsLisan[$i]) : '';
                        if ($sVal === '' || $oVal === '') {
                            $allFilled = false;
                            break;
                        }
                    }
                }
            } else {
                // Only validate tulis
                if (empty($skors)) {
                    $allFilled = false;
                } else {
                    foreach ($skors as $s) {
                        if (trim($s) === '') {
                            $allFilled = false;
                            break;
                        }
                    }
                }
            }
        }

        if ($action === 'finish') {
            if (!$allFilled) {
                add_flash('Gagal menyelesaikan: Masih ada nilai kosong. Disimpan sebagai draft.', 'error');
                $newStatus = 'proses';
            } else {
                $newStatus = 'selesai';
            }
        } else {
            $newStatus = 'proses';
        }
        try {
            $saveData = [
                'skor_lisan' => ($isAdmin || $isPanitia) ? ($skorsLisan) : [],
                'nilai' => $_POST['nilai'] ?? []
            ];
            if ($isAdmin || $isPanitia) {
                $hasOralPost = $_POST['has_oral'] ?? null;
                if ($hasOralPost !== null) {
                    $saveData['has_oral'] = (int)$hasOralPost;
                }
            }
            $model->saveGrades($id, $exam['subject_id'], $exam['skor_maks'], $exam['skala'] ?? '80-30', $studentIds, $skors, $newStatus, $noBayanats, $saveData);
            $logMsg = ($newStatus === 'selesai') ? "Menyelesaikan koreksi ujian (ID: {$id}, Pelajaran ID: {$exam['subject_id']}, Kelas ID: {$exam['kelas_id']})" : "Menyimpan draf nilai ujian (ID: {$id}, Pelajaran ID: {$exam['subject_id']}, Kelas ID: {$exam['kelas_id']})";
            log_activity($logMsg);
            if ($userRole !== 'admin' && $action === 'finish' && $allFilled) {
                add_flash('Koreksi selesai.', 'success');
            } else {
                $msg = ($userRole === 'admin') ? 'Konfigurasi & Bayanat berhasil diupdate.' : 'Draft nilai tersimpan.';
                add_flash($msg, 'success');
            }
            redirect('/grades?kelas=' . $exam['kelas_id']);
        } catch (\Exception $e) {
            add_flash('Gagal menyimpan: ' . $e->getMessage(), 'error');
            redirect('/grades/edit?id=' . $id);
        }
    }

    public function delete() {
        if (!auth_can_manage_grades()) {
            add_flash('Akses ditolak.', 'error');
            $this->redirect('/grades');
        }
        $id = $_GET['id'] ?? null;
        $kelasId = null;
        if ($id) {
            $model = new GradeModel();
            $exam = $model->getExamById($id);
            if ($exam) {
                $kelasId = $exam['kelas_id'];
                $model->deleteExam($id);
                log_activity("Menghapus data koreksi ujian ke tong sampah (ID: {$id}, Pelajaran ID: {$exam['subject_id']}, Kelas ID: {$exam['kelas_id']})");
                add_flash('Data koreksi dihapus.', 'success');
            }
        }
        if ($kelasId) {
            redirect('/grades?kelas=' . $kelasId);
        } else {
            redirect('/grades');
        }
    }

    public function unlock() {
        if (!auth_can_manage_grades()) {
            add_flash('Akses ditolak.', 'error');
            $this->redirect('/grades');
        }
        $kelasId = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_validate_token();
            $id = $_POST['id'] ?? null;
            if ($id) {
                $model = new GradeModel();
                $exam = $model->getExamById($id);
                if ($exam) {
                    $kelasId = $exam['kelas_id'];
                    $model->unlockExam($id);
                    log_activity("Membuka kembali akses koreksi ujian (ID: {$id}, Pelajaran ID: {$exam['subject_id']}, Kelas ID: {$exam['kelas_id']})");
                    add_flash('Akes koreksi dibuka kembali.', 'success');
                }
            }
        }
        if ($kelasId) {
            redirect('/grades?kelas=' . $kelasId);
        } else {
            redirect('/grades');
        }
    }

    public function trash() {
        require_login();
        if (!auth_can_manage_grades()) {
            add_flash('Akses ditolak.', 'error');
            $this->redirect('/grades');
        }

        $model = new GradeModel();
        $deletedExams = $model->getDeletedExams($this->currentYear['id']);
        
        $this->view('grades/trash', [
            'title' => 'Tong Sampah - Koreksi Ujian',
            'deletedExams' => $deletedExams
        ]);
    }

    public function restore() {
        if (!auth_can_manage_grades()) {
            add_flash('Akses ditolak.', 'error');
            $this->redirect('/grades');
        }
        $id = $_GET['id'] ?? null;
        if ($id) {
            $model = new GradeModel();
            $model->restoreExam($id);
            log_activity("Memulihkan data koreksi ujian dari tong sampah (ID: {$id})");
            add_flash('Data koreksi berhasil dikembalikan.', 'success');
        }
        $this->redirect('/grades/trash');
    }

    public function force_delete() {
        if (!auth_can_manage_grades()) {
            add_flash('Akses ditolak.', 'error');
            $this->redirect('/grades');
        }
        $id = $_GET['id'] ?? null;
        if ($id) {
            $model = new GradeModel();
            $model->hardDeleteExam($id);
            log_activity("Menghapus secara permanen data koreksi ujian beserta nilainya (ID: {$id})");
            add_flash('Data koreksi dihapus permanen beserta nilainya.', 'success');
        }
        $this->redirect('/grades/trash');
    }

    public function rekap_rata_rata() {
        require_login();
        if (!auth_can_manage_grades()) {
            add_flash('Akses ditolak.', 'error');
            $this->redirect('/grades');
        }

        $model = new GradeModel();
        $targetSessionId = $_GET['session'] ?? ($_SESSION['kmi_exam_session_id'] ?? null);
        $activeSession = $model->getActiveSession($this->currentYear['id'], $targetSessionId);
        if (!$activeSession) {
            add_flash('Tidak ada sesi ujian yang aktif.', 'error');
            $this->redirect('/grades');
        }

        // Verify if session progress is 100%
        $progressFilters = [
            'academic_year_id' => $this->currentYear['id'],
            'exam_session_id' => $activeSession['id']
        ];
        $allExamsForStats = $model->getAllExams($progressFilters);
        $totalAllExams = count($allExamsForStats);
        $totalSelesaiExams = 0;
        foreach ($allExamsForStats as $exam) {
            if (($exam['status'] ?? '') === 'selesai') {
                $totalSelesaiExams++;
            }
        }

        if ($totalAllExams === 0 || $totalAllExams !== $totalSelesaiExams) {
            add_flash('Rekapitulasi hanya bisa dilihat jika progres koreksi sudah 100%.', 'error');
            $this->redirect('/grades');
        }

        $rekap = $model->getRekapRataRataKelas($activeSession['id'], $this->currentYear['id']);

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $filename = "Rekapitulasi_Rata_Rata_Kelas_" . str_replace(' ', '_', $activeSession['type']) . "_" . date('Ymd_His') . ".csv";
            header("Content-Type: text/csv");
            header("Content-Disposition: attachment; filename=\"$filename\"");
            
            $output = fopen("php://output", "w");
            fputcsv($output, ['No.', 'Kelas', 'Nilai Rata-Rata', 'Ranking']);
            
            $ranking = 1;
            $prevValue = null;
            $actualRank = 1;
            foreach ($rekap as $idx => $r) {
                $rata = $r['nilai_rata_rata'] !== null ? round($r['nilai_rata_rata'], 2) : 0;
                if ($prevValue !== null && $rata < $prevValue) {
                    $actualRank = $idx + 1;
                }
                $prevValue = $rata;
                
                fputcsv($output, [
                    $idx + 1,
                    $r['nama_kelas'],
                    number_format($rata, 2, ',', '.'),
                    $actualRank
                ]);
            }
            fclose($output);
            exit;
        }

        $this->view('grades/rekap_rata_rata', [
            'rekap' => $rekap,
            'sessionName' => $activeSession['type'],
            'title' => 'Rekapitulasi Nilai Rata-rata Kelas'
        ]);
    }

    /**
     * Laporan Penyesuaian Nilai Manual (khusus Admin) untuk audit perubahan nilai oleh wali kelas.
     */
    public function adjustmentReport() {
        require_login();
        if (auth_get_role() !== 'admin') {
            add_flash('Akses ditolak. Halaman ini hanya untuk Admin.', 'error');
            $this->redirect('/');
        }

        $model = new GradeModel();
        $kelasModel = new \App\Models\KelasModel();

        $sessionId = !empty($_GET['session_id']) ? (int)$_GET['session_id'] : null;
        $kelasId = !empty($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : null;

        $sessions = $model->getSessions($this->currentYear['id']);
        $kelasList = $kelasModel->getAll($this->currentYear['id']);
        $reports = $model->getAdjustmentReport($this->currentYear['id'], $sessionId, $kelasId);

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $filename = "Laporan_Penyesuaian_Nilai_" . date('Ymd_His') . ".csv";
            header("Content-Type: text/csv; charset=utf-8");
            header("Content-Disposition: attachment; filename=\"$filename\"");

            $output = fopen("php://output", "w");
            fputcsv($output, ['No', 'Nama Santri', 'NIS', 'Kelas', 'Sesi', 'Rata-rata Awal', 'Rata-rata Akhir', 'Selisih', 'Mapel Diubah', 'Diubah Oleh', 'Catatan', 'Waktu Update']);

            foreach ($reports as $idx => $r) {
                $detailMapel = implode('; ', array_map(function ($it) {
                    return $it['subject_name'] . ' (' . ($it['original_score'] ?? '-') . ' -> ' . $it['adjusted_score'] . ')';
                }, $r['items']));

                fputcsv($output, [
                    $idx + 1,
                    $r['student_name'],
                    $r['student_nis'],
                    $r['kelas_name'],
                    $r['session_type'],
                    $r['avg_original'] !== null ? number_format($r['avg_original'], 2, '.', '') : '-',
                    $r['avg_final'] !== null ? number_format($r['avg_final'], 2, '.', '') : '-',
                    $r['avg_diff'] !== null ? (($r['avg_diff'] >= 0 ? '+' : '') . number_format($r['avg_diff'], 2, '.', '')) : '-',
                    $detailMapel,
                    $r['adjusted_by_name'],
                    $r['reason'],
                    $r['updated_at']
                ]);
            }
            fclose($output);
            exit;
        }

        $this->view('grades/adjustment_report', [
            'reports' => $reports,
            'sessions' => $sessions,
            'kelasList' => $kelasList,
            'selectedSessionId' => $sessionId,
            'selectedKelasId' => $kelasId,
            'title' => 'Laporan Penyesuaian Nilai'
        ]);
    }
}
