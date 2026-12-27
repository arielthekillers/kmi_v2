<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\KelasModel;

class KelasController extends Controller {
    protected $kelasModel;

    public function __construct() {
        parent::__construct();
        $this->kelasModel = new KelasModel();
    }


    public function index() {
        require_admin();
        
        $db = \App\Core\Database::getInstance();
        $teachers = $db->query("
            SELECT u.id, 
                   CASE 
                       WHEN tp.gender = 'Laki-laki' THEN CONCAT('Al-Ustadz ', u.nama)
                       WHEN tp.gender = 'Perempuan' THEN CONCAT('Al-Ustadzah ', u.nama)
                       ELSE u.nama
                   END as nama
            FROM users u
            LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
            WHERE u.role = 'pengajar' 
            ORDER BY u.nama ASC
        ")->fetchAll();
        $groupedKelas = $this->kelasModel->getAllGrouped();
        
        renderHeader("Master Kelas");
        $this->view('kelas/index', [
            'groupedKelas' => $groupedKelas,
            'teachers' => $teachers
        ]);
        renderFooter();
    }

    public function store() {
        require_admin();
        csrf_validate_token();

        $id = $_POST['id'] ?? '';
        $abjad = htmlspecialchars($_POST['abjad'] ?? '');
        $gender = 'Pa'; // default
        $abjadLower = strtolower($abjad);
        if (strpos($abjadLower, 'pa+pi') !== false || (strpos($abjadLower, 'pa') !== false && strpos($abjadLower, 'pi') !== false)) {
            $gender = 'Pa+Pi';
        } elseif (strpos($abjadLower, 'pi') !== false) {
            $gender = 'Pi';
        } elseif (strpos($abjadLower, 'pa') !== false) {
            $gender = 'Pa';
        } else {
            // Fallback to submitted gender if any, otherwise default
            $gender = $_POST['gender'] ?? 'Pa';
        }

        $data = [
            'tingkat' => htmlspecialchars($_POST['tingkat'] ?? ''),
            'abjad' => $abjad,
            'location' => htmlspecialchars($_POST['location'] ?? ''),
            'teacher_id' => !empty($_POST['teacher_id']) ? $_POST['teacher_id'] : null,
            'teacher_id_2' => !empty($_POST['teacher_id_2']) ? $_POST['teacher_id_2'] : null,
            'gender' => $gender
        ];

        try {
            if (!empty($id)) {
                $this->kelasModel->update($id, $data);
                $msg = 'Data kelas berhasil diperbarui.';
            } else {
                $this->kelasModel->create($data);
                $msg = 'Kelas baru berhasil ditambahkan.';
            }
            add_flash($msg, 'success');
        } catch (\Exception $e) {
            add_flash('Gagal menyimpan data kelas: ' . $e->getMessage(), 'error');
        }

        $this->redirect('/classes');
    }

    public function detail() {
        require_login();
        $id = $_GET['id'] ?? null;
        if (!$id) $this->redirect('/classes');

        $kelas = $this->kelasModel->find($id);
        if (!$kelas) {
            add_flash('Kelas tidak ditemukan.', 'error');
            $this->redirect('/classes');
        }

        $role = auth_get_role();
        $userId = auth_get_user_id();

        // Check permission: Must be admin OR Wali Kelas (1 or 2) for this class
        if ($role !== 'admin' && $kelas['teacher_id'] != $userId && ($kelas['teacher_id_2'] ?? null) != $userId) {
            add_flash('Anda tidak memiliki akses ke halaman ini.', 'error');
            $this->redirect('/');
        }

        $tab = $_GET['tab'] ?? 'overview';
        $data = [
            'title' => "Detail Kelas " . $kelas['tingkat'] . "-" . $kelas['abjad'],
            'kelas' => $kelas,
            'tab' => $tab,
            'user' => $_SESSION['nama'] ?? 'User',
            'role' => $role
        ];

        // Fetch Tab-specific data
        if ($tab === 'santri') {
            $students = $this->kelasModel->getStudentsWithDetails($id);
            foreach ($students as &$s) {
                $s['completeness'] = calculate_student_completeness($s);
            }
            $data['students'] = $students;
        } elseif ($tab === 'jadwal') {
            $data['schedule'] = $this->kelasModel->getScheduleWithDetails($id);
        } elseif ($tab === 'nilai') {
            $gradeModel = new \App\Models\GradeModel();
            list($sessions, $sessionId) = $this->resolveSessionsForClass($gradeModel, $kelas, $_GET['session_id'] ?? '');
            
            $filters = ['kelas' => $id];
            if (!empty($sessionId)) {
                $filters['exam_session_id'] = $sessionId;
            }
            
            $data['sessions'] = $sessions;
            $data['selected_session_id'] = $sessionId;
            
            $exams = $gradeModel->getAllExams($filters);
            foreach ($exams as &$exam) {
                if ($exam['status'] === 'selesai') {
                    $students = $gradeModel->getGrades($exam['id'], $id, $exam['academic_year_id']);
                    $total = 0;
                    $count = 0;
                    foreach ($students as $row) {
                        $merged = calculate_merged_grade($row['nilai'], $row['score_oral'], $exam['has_oral']);
                        if ($merged !== null) {
                            $total += $merged;
                            $count++;
                        }
                    }
                    $exam['average_score'] = $count > 0 ? ($total / $count) : 0;
                }
            }
            unset($exam);
            $data['exams'] = $exams;
        } elseif ($tab === 'view_nilai') {
            $examId = $_GET['exam_id'] ?? null;
            if (!$examId) $this->redirect('/classes/detail?id=' . $id . '&tab=nilai');

            $gradeModel = new \App\Models\GradeModel();
            $exam = $gradeModel->getExamById($examId);
            if (!$exam || $exam['kelas_id'] != $id) {
                add_flash('Data nilai tidak ditemukan.', 'error');
                $this->redirect('/classes/detail?id=' . $id . '&tab=nilai');
            }

            $students = $gradeModel->getGrades($examId, $exam['kelas_id'], $exam['academic_year_id']);
            foreach ($students as &$studentRow) {
                $studentRow['nilai_akhir'] = calculate_merged_grade($studentRow['nilai'], $studentRow['score_oral'], $exam['has_oral']);
            }
            unset($studentRow);

            usort($students, function ($a, $b) {
                return strnatcasecmp($a['nama'] ?? '', $b['nama'] ?? '');
            });

            $data['exam'] = $exam;
            $data['students'] = $students;
        } elseif ($tab === 'raport') {
            $gradeModel = new \App\Models\GradeModel();
            list($sessions, $sessionId) = $this->resolveSessionsForClass($gradeModel, $kelas, $_GET['session_id'] ?? '');
            
            $data['sessions'] = $sessions;
            $data['selected_session_id'] = $sessionId;
            
            if ($sessionId) {
                $data['leger'] = $gradeModel->getClassLeger($id, $sessionId, $this->currentYear['id']);
            } else {
                $data['leger'] = null;
            }
        } elseif ($tab === 'raport_detail') {
            $studentId = $_GET['student_id'] ?? null;
            $sessionId = $_GET['session_id'] ?? null;
            
            if (!$studentId || !$sessionId) {
                $this->redirect('/classes/detail?id=' . $id . '&tab=raport');
            }

            $gradeModel = new \App\Models\GradeModel();
            $sessions = $this->filterSessionsForClass($gradeModel->getSessions($this->currentYear['id']), $kelas);
            $data['sessions'] = $sessions;
            $data['selected_session_id'] = $sessionId;

            $leger = $gradeModel->getClassLeger($id, $sessionId, $this->currentYear['id']);
            
            $currentStudent = null;
            foreach ($leger['students'] as $s) {
                if ($s['student_id'] == $studentId) {
                    $currentStudent = $s;
                    break;
                }
            }

            if (!$currentStudent) {
                add_flash('Data santri tidak ditemukan.', 'error');
                $this->redirect('/classes/detail?id=' . $id . '&tab=raport&session_id=' . $sessionId);
            }

            $data['student'] = $currentStudent;
            $data['leger'] = $leger;
        } elseif ($tab === 'perilaku') {
            $gradeModel = new \App\Models\GradeModel();
            list($sessions, $sessionId) = $this->resolveSessionsForClass($gradeModel, $kelas, $_GET['session_id'] ?? '');
            
            $data['sessions'] = $sessions;
            $data['selected_session_id'] = $sessionId;
            $data['students'] = $this->kelasModel->getStudentsWithDetails($id);
            
            $behaviors = [];
            if ($sessionId) {
                $db = \App\Core\Database::getInstance()->getConnection();
                $stmt = $db->prepare("
                    SELECT student_id, suluk, muwathobah, nadhofah 
                    FROM student_behaviors 
                    WHERE academic_year_id = ? AND exam_session_id = ?
                ");
                $stmt->execute([$this->currentYear['id'], $sessionId]);
                $behaviorsList = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                foreach ($behaviorsList as $row) {
                    $behaviors[$row['student_id']] = $row;
                }
            }
            $data['behaviors'] = $behaviors;
        } elseif ($tab === 'raport_arab') {
            $studentId = $_GET['student_id'] ?? null;
            $sessionId = $_GET['session_id'] ?? null;
            
            if (!$studentId || !$sessionId) {
                $this->redirect('/classes/detail?id=' . $id . '&tab=raport');
            }

            $gradeModel = new \App\Models\GradeModel();
            $sessions = $this->filterSessionsForClass($gradeModel->getSessions($this->currentYear['id']), $kelas);
            $data['sessions'] = $sessions;
            $data['selected_session_id'] = $sessionId;

            $leger = $gradeModel->getClassLeger($id, $sessionId, $this->currentYear['id']);
            
            $currentStudent = null;
            foreach ($leger['students'] as $s) {
                if ($s['student_id'] == $studentId) {
                    $currentStudent = $s;
                    break;
                }
            }

            if (!$currentStudent) {
                add_flash('Data santri tidak ditemukan.', 'error');
                $this->redirect('/classes/detail?id=' . $id . '&tab=raport&session_id=' . $sessionId);
            }

            // Fetch behavior grades
            $db = \App\Core\Database::getInstance()->getConnection();
            $stmt = $db->prepare("
                SELECT suluk, muwathobah, nadhofah 
                FROM student_behaviors 
                WHERE student_id = ? AND academic_year_id = ? AND exam_session_id = ?
            ");
            $stmt->execute([$studentId, $this->currentYear['id'], $sessionId]);
            $behavior = $stmt->fetch(\PDO::FETCH_ASSOC);

            // Fetch class averages for each exam in this session
            // To display in the 'المعدلة' (Class Average) column
            $examAverages = [];
            foreach ($leger['exams'] as $exam) {
                if ($exam['status'] === 'selesai') {
                    $examId = $exam['exam_id'];
                    $total = 0;
                    $count = 0;
                    foreach ($leger['students'] as $s) {
                        $grade = $leger['grades'][$s['student_id']][$examId] ?? null;
                        if ($grade && $grade['score_final'] !== null) {
                            $total += round($grade['score_final']);
                            $count++;
                        }
                    }
                    $examAverages[$examId] = $count > 0 ? ($total / $count) : 0;
                } else {
                    $examAverages[$exam['exam_id']] = null;
                }
            }

            $data['student'] = $currentStudent;
            $data['leger'] = $leger;
            $data['behavior'] = $behavior;
            $data['examAverages'] = $examAverages;
        } elseif ($tab === 'leger') {
            $sessionId = $_GET['session_id'] ?? null;
            if (!$sessionId) {
                $this->redirect('/classes/detail?id=' . $id . '&tab=raport');
            }

            $gradeModel = new \App\Models\GradeModel();
            $sessions = $this->filterSessionsForClass($gradeModel->getSessions($this->currentYear['id']), $kelas);
            $data['sessions'] = $sessions;
            $data['selected_session_id'] = $sessionId;

            $leger = $gradeModel->getClassLeger($id, $sessionId, $this->currentYear['id']);
            
            // Fetch behaviors
            $db = \App\Core\Database::getInstance()->getConnection();
            $stmt = $db->prepare("
                SELECT student_id, suluk, muwathobah, nadhofah 
                FROM student_behaviors 
                WHERE academic_year_id = ? AND exam_session_id = ?
            ");
            $stmt->execute([$this->currentYear['id'], $sessionId]);
            $behaviorsList = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $behaviors = [];
            foreach ($behaviorsList as $row) {
                $behaviors[$row['student_id']] = $row;
            }

            // Fetch student attendance logs (aggregate Sakit, Izin, Alpa) for the semester of the selected session
            $semester = 1;
            if ($sessionId) {
                $stmtSession = $db->prepare("SELECT type FROM exam_sessions WHERE id = ?");
                $stmtSession->execute([$sessionId]);
                $sessionType = $stmtSession->fetchColumn();
                if ($sessionType === 'UUAT' || $sessionType === 'UAT' || $sessionType === 'USA') {
                    $semester = 2;
                }
            }

            $stmtAtt = $db->prepare("
                SELECT sa.student_id, 
                       SUM(CASE WHEN sa.type = 'sakit' THEN 1 ELSE 0 END) as sakit,
                       SUM(CASE WHEN sa.type = 'izin' THEN 1 ELSE 0 END) as izin,
                       SUM(CASE WHEN sa.type = 'alpha' THEN 1 ELSE 0 END) as alpa
                FROM student_absences sa
                JOIN attendance_sessions asess ON sa.attendance_session_id = asess.id
                WHERE asess.academic_year_id = ? AND asess.semester = ? AND sa.kelas_id = ?
                GROUP BY sa.student_id
            ");
            $stmtAtt->execute([$this->currentYear['id'], $semester, $id]);
            $attendanceList = $stmtAtt->fetchAll(\PDO::FETCH_ASSOC);
            $attendance = [];
            foreach ($attendanceList as $row) {
                $attendance[$row['student_id']] = $row;
            }

            // Fetch class averages for each exam in this session
            $examAverages = [];
            foreach ($leger['exams'] as $exam) {
                if ($exam['status'] === 'selesai') {
                    $examId = $exam['exam_id'];
                    $total = 0;
                    $count = 0;
                    foreach ($leger['students'] as $s) {
                        $grade = $leger['grades'][$s['student_id']][$examId] ?? null;
                        if ($grade && $grade['score_final'] !== null) {
                            $total += round($grade['score_final']);
                            $count++;
                        }
                    }
                    $examAverages[$examId] = $count > 0 ? ($total / $count) : 0;
                } else {
                    $examAverages[$exam['exam_id']] = null;
                }
            }

            // Calculate student rankings and totals
            $studentScores = [];
            foreach ($leger['students'] as $s) {
                $studentId = $s['student_id'];
                $totalScore = 0;
                $examCount = 0;
                foreach ($leger['exams'] as $exam) {
                    if ($exam['status'] === 'selesai') {
                        $grade = $leger['grades'][$studentId][$exam['exam_id']] ?? null;
                        if ($grade && $grade['score_final'] !== null) {
                            $totalScore += round($grade['score_final']);
                            $examCount++;
                        }
                    }
                }
                $avgScore = $examCount > 0 ? $totalScore / $examCount : 0;
                $studentScores[$studentId] = [
                    'total' => $totalScore,
                    'avg' => $avgScore,
                    'count' => $examCount
                ];
            }

            // Sort students by total score descending to assign rankings
            uasort($studentScores, function ($a, $b) {
                return $b['total'] <=> $a['total'];
            });

            $rankings = [];
            $rank = 1;
            $prevScore = -1;
            $sameRankCount = 0;
            foreach ($studentScores as $studentId => $scores) {
                if ($scores['total'] < $prevScore) {
                    $rank += $sameRankCount;
                    $sameRankCount = 1;
                } else {
                    $sameRankCount++;
                }
                $rankings[$studentId] = $rank;
                $prevScore = $scores['total'];
            }

            $sort = $_GET['sort'] ?? 'alphabet';
            if ($sort === 'ranking') {
                usort($leger['students'], function ($a, $b) use ($rankings) {
                    $rankA = $rankings[$a['student_id']] ?? 9999;
                    $rankB = $rankings[$b['student_id']] ?? 9999;
                    if ($rankA === $rankB) {
                        return strnatcasecmp($a['nama'] ?? '', $b['nama'] ?? '');
                    }
                    return $rankA <=> $rankB;
                });
            }

            $data['sort'] = $sort;
            $data['leger'] = $leger;
            $data['behaviors'] = $behaviors;
            $data['attendance'] = $attendance;
            $data['studentScores'] = $studentScores;
            $data['rankings'] = $rankings;
            $data['examAverages'] = $examAverages;
        } elseif ($tab === 'perkembangan') {
            $db = \App\Core\Database::getInstance()->getConnection();
            $sql = "SELECT s.id, s.nama, s.nis, s.gender,
                           SUM(CASE WHEN so.type = 'Positif' THEN 1 ELSE 0 END) as count_positif,
                           SUM(CASE WHEN so.type = 'Perhatian' THEN 1 ELSE 0 END) as count_perhatian,
                           SUM(CASE WHEN so.type = 'Informasi' THEN 1 ELSE 0 END) as count_informasi
                    FROM students s
                    INNER JOIN student_enrollments se ON s.id = se.student_id
                    LEFT JOIN student_observations so ON s.id = so.student_id AND so.academic_year_id = ?
                    WHERE se.kelas_id = ? AND se.academic_year_id = ? AND se.status = 'Active' AND s.deleted_at IS NULL
                    GROUP BY s.id, s.nama, s.nis, s.gender
                    ORDER BY s.nama ASC";
            $stmt = $db->prepare($sql);
            $stmt->execute([$this->currentYear['id'], $id, $this->currentYear['id']]);
            $data['class_students'] = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            // Fetch collective class observations
            $sqlCollective = "SELECT so.*, u.nama as teacher_name, c.name as category_name, c.color as category_color, sub.nama as subject_name
                              FROM student_observations so
                              INNER JOIN users u ON so.teacher_id = u.id
                              INNER JOIN student_observation_categories c ON so.category_id = c.id
                              LEFT JOIN subjects sub ON so.subject_id = sub.id
                              WHERE so.kelas_id = ? AND so.student_id IS NULL AND so.academic_year_id = ?
                              ORDER BY so.observation_date DESC, so.created_at DESC";
            $stmtCol = $db->prepare($sqlCollective);
            $stmtCol->execute([$id, $this->currentYear['id']]);
            $data['collective_observations'] = $stmtCol->fetchAll(\PDO::FETCH_ASSOC);
        }

        renderHeader($data['title']);
        $this->view('kelas/detail', $data);
        renderFooter();
    }

    public function savePerilaku() {
        require_login();
        csrf_validate_token();

        $classId = $_POST['class_id'] ?? '';
        $sessionId = $_POST['session_id'] ?? '';

        if (empty($classId) || empty($sessionId)) {
            add_flash('Sesi ujian dan kelas tidak valid.', 'error');
            $this->redirect('/classes');
        }

        // Check permission: Must be admin OR Wali Kelas for this class
        $kelas = $this->kelasModel->find($classId);
        $role = auth_get_role();
        $userId = auth_get_user_id();
        if ($role !== 'admin' && $kelas['teacher_id'] != $userId) {
            add_flash('Anda tidak memiliki akses untuk melakukan tindakan ini.', 'error');
            $this->redirect('/');
        }

        $suluk = $_POST['suluk'] ?? [];
        $muwathobah = $_POST['muwathobah'] ?? [];
        $nadhofah = $_POST['nadhofah'] ?? [];
        $studentIds = $_POST['student_id'] ?? [];

        $db = \App\Core\Database::getInstance()->getConnection();
        try {
            $db->beginTransaction();
            
            $sql = "INSERT INTO student_behaviors (student_id, academic_year_id, exam_session_id, suluk, muwathobah, nadhofah) 
                    VALUES (?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE 
                        suluk = VALUES(suluk), 
                        muwathobah = VALUES(muwathobah),
                        nadhofah = VALUES(nadhofah)";
            
            $stmt = $db->prepare($sql);
            
            foreach ($studentIds as $studentId) {
                $sScore = isset($suluk[$studentId]) && $suluk[$studentId] !== '' ? (int)$suluk[$studentId] : null;
                $mScore = isset($muwathobah[$studentId]) && $muwathobah[$studentId] !== '' ? (int)$muwathobah[$studentId] : null;
                $nScore = isset($nadhofah[$studentId]) && $nadhofah[$studentId] !== '' ? (int)$nadhofah[$studentId] : null;
                
                $stmt->execute([
                    $studentId, 
                    $this->currentYear['id'], 
                    $sessionId, 
                    $sScore, 
                    $mScore, 
                    $nScore
                ]);
            }
            
            $db->commit();
            add_flash('Nilai perilaku santri berhasil disimpan.', 'success');
        } catch (\Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            add_flash('Gagal menyimpan nilai perilaku: ' . $e->getMessage(), 'error');
        }

        $this->redirect('/classes/detail?id=' . $classId . '&tab=perilaku&session_id=' . $sessionId);
    }

    public function exportLeger() {
        require_login();
        $id = $_GET['id'] ?? null;
        $sessionId = $_GET['session_id'] ?? null;

        if (!$id || !$sessionId) {
            $this->redirect('/classes');
        }

        $kelas = $this->kelasModel->find($id);
        if (!$kelas) {
            add_flash('Kelas tidak ditemukan.', 'error');
            $this->redirect('/classes');
        }

        $role = auth_get_role();
        $userId = auth_get_user_id();

        // Check permission: Must be admin OR Wali Kelas for this class
        if ($role !== 'admin' && $kelas['teacher_id'] != $userId) {
            add_flash('Anda tidak memiliki akses untuk mengekspor data ini.', 'error');
            $this->redirect('/');
        }

        $gradeModel = new \App\Models\GradeModel();
        $leger = $gradeModel->getClassLeger($id, $sessionId, $this->currentYear['id']);

        if (empty($leger['students'])) {
            add_flash('Data leger kosong atau tidak ada santri di kelas ini.', 'error');
            $this->redirect('/classes/detail?id=' . $id . '&tab=leger&session_id=' . $sessionId);
        }

        // Fetch behaviors
        $db = \App\Core\Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT student_id, suluk, muwathobah, nadhofah 
            FROM student_behaviors 
            WHERE academic_year_id = ? AND exam_session_id = ?
        ");
        $stmt->execute([$this->currentYear['id'], $sessionId]);
        $behaviorsList = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        $behaviors = [];
        foreach ($behaviorsList as $row) {
            $behaviors[$row['student_id']] = $row;
        }

        // Fetch student attendance logs (aggregate Sakit, Izin, Alpa) for the semester of the selected session
        $semester = 1;
        if ($sessionId) {
            $stmtSession = $db->prepare("SELECT type FROM exam_sessions WHERE id = ?");
            $stmtSession->execute([$sessionId]);
            $sessionType = $stmtSession->fetchColumn();
            if ($sessionType === 'UUAT' || $sessionType === 'UAT' || $sessionType === 'USA') {
                $semester = 2;
            }
        }

        $stmtAtt = $db->prepare("
            SELECT sa.student_id, 
                   SUM(CASE WHEN sa.type = 'sakit' THEN 1 ELSE 0 END) as sakit,
                   SUM(CASE WHEN sa.type = 'izin' THEN 1 ELSE 0 END) as izin,
                   SUM(CASE WHEN sa.type = 'alpha' THEN 1 ELSE 0 END) as alpa
            FROM student_absences sa
            JOIN attendance_sessions asess ON sa.attendance_session_id = asess.id
            WHERE asess.academic_year_id = ? AND asess.semester = ? AND sa.kelas_id = ?
            GROUP BY sa.student_id
        ");
        $stmtAtt->execute([$this->currentYear['id'], $semester, $id]);
        $attendanceList = $stmtAtt->fetchAll(\PDO::FETCH_ASSOC);
        $attendance = [];
        foreach ($attendanceList as $row) {
            $attendance[$row['student_id']] = $row;
        }

        // Fetch class averages for each exam in this session
        $examAverages = [];
        foreach ($leger['exams'] as $exam) {
            if ($exam['status'] === 'selesai') {
                $examId = $exam['exam_id'];
                $total = 0;
                $count = 0;
                foreach ($leger['students'] as $s) {
                    $grade = $leger['grades'][$s['student_id']][$examId] ?? null;
                    if ($grade && $grade['score_final'] !== null) {
                        $total += round($grade['score_final']);
                        $count++;
                    }
                }
                $examAverages[$examId] = $count > 0 ? ($total / $count) : 0;
            } else {
                $examAverages[$exam['exam_id']] = null;
            }
        }

        // Calculate student rankings and totals
        $studentScores = [];
        foreach ($leger['students'] as $s) {
            $studentId = $s['student_id'];
            $totalScore = 0;
            $examCount = 0;
            foreach ($leger['exams'] as $exam) {
                if ($exam['status'] === 'selesai') {
                    $grade = $leger['grades'][$studentId][$exam['exam_id']] ?? null;
                    if ($grade && $grade['score_final'] !== null) {
                        $totalScore += round($grade['score_final']);
                        $examCount++;
                    }
                }
            }
            $avgScore = $examCount > 0 ? $totalScore / $examCount : 0;
            $studentScores[$studentId] = [
                'total' => $totalScore,
                'avg' => $avgScore,
                'count' => $examCount
            ];
        }

        // Sort students by total score descending to assign rankings
        uasort($studentScores, function ($a, $b) {
            return $b['total'] <=> $a['total'];
        });

        $rankings = [];
        $rank = 1;
        $prevScore = -1;
        $sameRankCount = 0;
        foreach ($studentScores as $studentId => $scores) {
            if ($scores['total'] < $prevScore) {
                $rank += $sameRankCount;
                $sameRankCount = 1;
            } else {
                $sameRankCount++;
            }
            $rankings[$studentId] = $rank;
            $prevScore = $scores['total'];
        }

        $sort = $_GET['sort'] ?? 'alphabet';
        if ($sort === 'ranking') {
            usort($leger['students'], function ($a, $b) use ($rankings) {
                $rankA = $rankings[$a['student_id']] ?? 9999;
                $rankB = $rankings[$b['student_id']] ?? 9999;
                if ($rankA === $rankB) {
                    return strnatcasecmp($a['nama'] ?? '', $b['nama'] ?? '');
                }
                return $rankA <=> $rankB;
            });
        }

        // Calculate subject stats
        $subjectStats = [];
        foreach ($leger['exams'] as $exam) {
            $examId = $exam['exam_id'];
            $scores = [];
            foreach ($leger['students'] as $s) {
                $studentId = $s['student_id'];
                $grade = $leger['grades'][$studentId][$examId] ?? null;
                if ($exam['status'] === 'selesai' && $grade && $grade['score_final'] !== null) {
                    $scores[] = round($grade['score_final']);
                }
            }
            
            $subjectStats[$examId] = [
                'sum' => !empty($scores) ? array_sum($scores) : 0,
                'min' => !empty($scores) ? min($scores) : '-',
                'max' => !empty($scores) ? max($scores) : '-',
                'avg' => !empty($scores) ? array_sum($scores) / count($scores) : 0
            ];
        }

        // Calculate the class overall average
        $totalAvgSum = 0;
        $avgCount = 0;
        foreach ($studentScores as $studentId => $scores) {
            if ($scores['count'] > 0) {
                $totalAvgSum += $scores['avg'];
                $avgCount++;
            }
        }
        $classOverallAvg = $avgCount > 0 ? $totalAvgSum / $avgCount : 0;

        // Fetch session type for displaying session name
        $stmtSession = $db->prepare("SELECT type FROM exam_sessions WHERE id = ?");
        $stmtSession->execute([$sessionId]);
        $sessionType = $stmtSession->fetchColumn() ?: '';

        $typeMap = [
            'UUPT' => 'Ulangan Umum Pertengahan Tahun',
            'UPT' => 'Ujian Pertengahan Tahun',
            'UUAT' => 'Ulangan Umum Akhir Tahun',
            'UAT' => 'Ujian Akhir Tahun',
            'USA' => 'Ujian Siswa Akhir'
        ];
        $sessionName = $typeMap[$sessionType] ?? $sessionType;

        $filename = "Rekap_Nilai_Kelas_" . str_replace(' ', '_', $kelas['tingkat'] . '-' . $kelas['abjad']) . "_" . date('Ymd_His') . ".xls";
        log_activity("Mengekspor rekap nilai kelas " . $kelas['tingkat'] . "-" . $kelas['abjad'] . " ke Excel (Sesi: {$sessionName})");

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $output = fopen('php://output', 'w');

        $html = '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
        $html .= '<head>';
        $html .= '<meta http-equiv="content-type" content="application/vnd.ms-excel; charset=UTF-8">';
        $html .= '<style>';
        $html .= '  .title { font-family: Arial, sans-serif; font-size: 12pt; font-weight: bold; text-align: center; text-transform: uppercase; }';
        $html .= '  .subtitle { font-family: Arial, sans-serif; font-size: 10pt; font-weight: bold; text-align: center; text-transform: uppercase; }';
        $html .= '  .meta-info { font-family: Arial, sans-serif; font-size: 9pt; text-align: center; color: #555555; }';
        $html .= '  .leger-table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 9pt; width: 100%; }';
        $html .= '  .leger-table th { border: 1px solid #000000; background-color: #f2f2f2; font-weight: bold; text-align: center; vertical-align: middle; }';
        $html .= '  .leger-table td { border: 1px solid #000000; text-align: center; vertical-align: middle; }';
        $html .= '  .rotated-header { mso-rotate: 90; height: 120px; width: 30px; white-space: nowrap; }';
        $html .= '  .student-name { text-align: left; font-weight: bold; }';
        $html .= '  .number-text { mso-number-format: "\@"; }';
        $html .= '  .bold { font-weight: bold; }';
        $html .= '</style>';
        $html .= '</head>';
        $html .= '<body>';

        // Header info
        $html .= '<div class="title">REKAPITULASI NILAI SANTRI</div>';
        $html .= '<div class="subtitle">KELAS: ' . htmlspecialchars($kelas['tingkat'] . '-' . $kelas['abjad']) . ' | SESI: ' . htmlspecialchars($sessionName) . ' | TAHUN AJARAN: ' . htmlspecialchars($this->currentYear['name'] ?? '') . '</div>';
        $html .= '<div class="meta-info">Wali Kelas: ' . htmlspecialchars($kelas['wali_kelas'] ?? '-') . '</div>';
        $html .= '<br/>';

        // Table
        $html .= '<table class="leger-table" border="1">';
        $html .= '  <thead>';
        $html .= '    <tr>';
        $html .= '      <th rowspan="2" style="width: 40px;">No</th>';
        $html .= '      <th rowspan="2" style="width: 80px;">STBK</th>';
        $html .= '      <th rowspan="2" style="width: 250px;">NAMA</th>';
        
        // Subject columns header
        foreach ($leger['exams'] as $exam) {
            $html .= '      <th class="rotated-header" rowspan="2">' . htmlspecialchars($exam['subject_name']) . '</th>';
        }
        
        $html .= '      <th rowspan="2" style="width: 70px;">JUMLAH</th>';
        $html .= '      <th rowspan="2" style="width: 80px;">RATA-RATA</th>';
        $html .= '      <th rowspan="2" style="width: 70px;">RANKING</th>';
        
        // Behaviors & Absences colspan headers
        $html .= '      <th colspan="3">NILAI PERILAKU</th>';
        $html .= '      <th colspan="3">ABSENSI</th>';
        $html .= '    </tr>';
        $html .= '    <tr>';
        $html .= '      <th style="width: 50px;">SULUK</th>';
        $html .= '      <th style="width: 50px;">MUWATHOBAH</th>';
        $html .= '      <th style="width: 50px;">NADHOFAH</th>';
        $html .= '      <th style="width: 50px;">SAKIT</th>';
        $html .= '      <th style="width: 50px;">IZIN</th>';
        $html .= '      <th style="width: 50px;">ALPA</th>';
        $html .= '    </tr>';
        $html .= '  </thead>';
        $html .= '  <tbody>';

        // Student rows
        foreach ($leger['students'] as $idx => $s) {
            $studentId = $s['student_id'];
            $scores = $studentScores[$studentId];
            
            $b = $behaviors[$studentId] ?? null;
            $sVal = $b && $b['suluk'] !== null ? $b['suluk'] : '';
            $mVal = $b && $b['muwathobah'] !== null ? $b['muwathobah'] : '';
            $nVal = $b && $b['nadhofah'] !== null ? $b['nadhofah'] : '';
            
            $att = $attendance[$studentId] ?? null;
            $sakitVal = $att ? $att['sakit'] : 0;
            $izinVal = $att ? $att['izin'] : 0;
            $alpaVal = $att ? $att['alpa'] : 0;

            $html .= '    <tr>';
            $html .= '      <td>' . ($idx + 1) . '</td>';
            $html .= '      <td class="number-text">' . htmlspecialchars($s['nis']) . '</td>';
            $html .= '      <td class="student-name">' . htmlspecialchars($s['nama']) . '</td>';
            
            // Grades
            foreach ($leger['exams'] as $exam) {
                $grade = $leger['grades'][$studentId][$exam['exam_id']] ?? null;
                $hasGrade = ($exam['status'] === 'selesai' && $grade && $grade['score_final'] !== null);
                $scoreNum = $hasGrade ? round($grade['score_final']) : '-';
                $html .= '      <td>' . $scoreNum . '</td>';
            }

            // Totals
            $html .= '      <td class="bold">' . $scores['total'] . '</td>';
            $html .= '      <td class="bold">' . ($scores['count'] > 0 ? number_format($scores['avg'], 2) : '-') . '</td>';
            $html .= '      <td class="bold">' . $rankings[$studentId] . '</td>';
            
            // Behaviors
            $html .= '      <td>' . $sVal . '</td>';
            $html .= '      <td>' . $mVal . '</td>';
            $html .= '      <td>' . $nVal . '</td>';
            
            // Absences
            $html .= '      <td>' . $sakitVal . '</td>';
            $html .= '      <td>' . $izinVal . '</td>';
            $html .= '      <td>' . $alpaVal . '</td>';
            $html .= '    </tr>';
        }

        // Statistics rows (Jumlah, Minimal, Maksimal, Rata-rata)
        // Row 1: Jumlah
        $html .= '    <tr style="font-weight: bold; background-color: #f2f2f2;">';
        $html .= '      <td colspan="3" style="text-align: right;">Jumlah</td>';
        foreach ($leger['exams'] as $exam) {
            $html .= '      <td>' . $subjectStats[$exam['exam_id']]['sum'] . '</td>';
        }
        // Class average spanned box
        $html .= '      <td colspan="9" rowspan="4" style="background-color: #ffffff; text-align: center; vertical-align: middle;">';
        $html .= '        <div style="font-size: 8pt; color: #777777; font-weight: bold;">RATA-RATA KELAS</div>';
        $html .= '        <div style="font-size: 16pt; font-weight: bold; color: #4f46e5; margin-top: 4px;">' . number_format($classOverallAvg, 2) . '</div>';
        $html .= '      </td>';
        $html .= '    </tr>';

        // Row 2: Nilai Minimal
        $html .= '    <tr style="font-weight: bold; background-color: #f2f2f2;">';
        $html .= '      <td colspan="3" style="text-align: right;">Nilai Minimal</td>';
        foreach ($leger['exams'] as $exam) {
            $html .= '      <td>' . $subjectStats[$exam['exam_id']]['min'] . '</td>';
        }
        $html .= '    </tr>';

        // Row 3: Nilai Maksimal
        $html .= '    <tr style="font-weight: bold; background-color: #f2f2f2;">';
        $html .= '      <td colspan="3" style="text-align: right;">Nilai Maksimal</td>';
        foreach ($leger['exams'] as $exam) {
            $html .= '      <td>' . $subjectStats[$exam['exam_id']]['max'] . '</td>';
        }
        $html .= '    </tr>';

        // Row 4: Rata-rata
        $html .= '    <tr style="font-weight: bold; background-color: #f2f2f2;">';
        $html .= '      <td colspan="3" style="text-align: right;">Rata-rata</td>';
        foreach ($leger['exams'] as $exam) {
            $avgVal = $subjectStats[$exam['exam_id']]['avg'] > 0 ? number_format($subjectStats[$exam['exam_id']]['avg'], 2) : '-';
            $html .= '      <td>' . $avgVal . '</td>';
        }
        $html .= '    </tr>';

        $html .= '  </tbody>';
        $html .= '</table>';

        // Signatures
        $totalCols = 12 + count($leger['exams']);
        $colSpanLeft = floor($totalCols / 3);
        $colSpanMiddle = floor($totalCols / 3);
        $colSpanRight = $totalCols - ($colSpanLeft + $colSpanMiddle);

        $html .= '<br/><br/>';
        $html .= '<table style="width: 100%; border: none; font-family: Arial, sans-serif; font-size: 10pt;">';
        $html .= '  <tr>';
        $html .= '    <td colspan="' . $colSpanLeft . '" style="border: none; text-align: center; font-weight: bold;">Pimpinan Pondok Pesantren Darussalam Bogor</td>';
        $html .= '    <td colspan="' . $colSpanMiddle . '" style="border: none;">&nbsp;</td>';
        $html .= '    <td colspan="' . $colSpanRight . '" style="border: none; text-align: center; font-weight: bold;">Wali Kelas</td>';
        $html .= '  </tr>';
        $html .= '  <tr><td colspan="' . $totalCols . '" style="border: none; height: 50px;">&nbsp;</td></tr>';
        $html .= '  <tr>';
        $html .= '    <td colspan="' . $colSpanLeft . '" style="border: none; text-align: center; font-weight: bold; text-decoration: underline;">Kiai Muhammad Abu Jihad Lillah, S.H.I., M.Pd.</td>';
        $html .= '    <td colspan="' . $colSpanMiddle . '" style="border: none;">&nbsp;</td>';
        $html .= '    <td colspan="' . $colSpanRight . '" style="border: none; text-align: center; font-weight: bold; text-decoration: underline;">' . htmlspecialchars($kelas['wali_kelas'] ?? '') . '</td>';
        $html .= '  </tr>';
        $html .= '</table>';

        $html .= '</body>';
        $html .= '</html>';

        fwrite($output, $html);
        fclose($output);
        exit;
    }

    public function delete() {
        require_admin();
        
        $id = $_GET['id'] ?? '';
        if (!empty($id)) {
            try {
                $this->kelasModel->delete($id);
                add_flash('Data kelas berhasil dihapus.', 'success');
            } catch (\Exception $e) {
                add_flash('Gagal menghapus data kelas: ' . $e->getMessage(), 'error');
            }
        }
        
        $this->redirect('/classes');
    }

    public function editStudent() {
        require_login();
        $id = $_GET['id'] ?? null;
        $kelas_id = $_GET['kelas_id'] ?? null;
        if (!$id || !$kelas_id) {
            $this->redirect('/classes');
        }

        $kelas = $this->kelasModel->find($kelas_id);
        if (!$kelas) {
            $this->redirect('/classes');
        }

        if (!auth_can_edit_student_in_class($kelas['teacher_id'])) {
            add_flash('Anda tidak memiliki akses untuk mengedit data santri ini.', 'error');
            $this->redirect("/classes/detail?id=$kelas_id&tab=santri");
        }

        $studentModel = new \App\Modules\Students\Models\Student();
        $student = $studentModel->find($id);
        if (!$student) {
            add_flash('Data santri tidak ditemukan.', 'error');
            $this->redirect("/classes/detail?id=$kelas_id&tab=santri");
        }

        $data = [
            'title' => 'Edit Data Santri: ' . htmlspecialchars($student['nama']),
            'student' => $student,
            'kelas_id' => $kelas_id,
            'user' => $_SESSION['nama'] ?? 'User',
            'role' => auth_get_role()
        ];

        $this->view('layouts/header', $data);
        $this->view('kelas/edit_student', $data);
        $this->view('layouts/footer', $data);
    }

    public function updateStudent() {
        require_login();
        
        $id = $_POST['id'] ?? null;
        $kelas_id = $_POST['kelas_id'] ?? null;
        
        if (!$id || !$kelas_id) {
            $this->redirect('/classes');
        }

        $kelas = $this->kelasModel->find($kelas_id);
        if (!$kelas || !auth_can_edit_student_in_class($kelas['teacher_id'])) {
            add_flash('Anda tidak memiliki akses untuk mengedit data santri ini.', 'error');
            $this->redirect('/classes');
        }

        $studentModel = new \App\Modules\Students\Models\Student();
        
        $updateData = [
            'nama' => trim($_POST['nama'] ?? ''),
            'gender' => $_POST['gender'] ?? '',
            'tempat_lahir' => trim($_POST['tempat_lahir'] ?? ''),
            'tanggal_lahir' => $_POST['tanggal_lahir'] ?? null,
            'alamat' => trim($_POST['alamat'] ?? ''),
            'nama_wali' => trim($_POST['nama_wali'] ?? ''),
            'nik' => trim($_POST['nik'] ?? ''),
            
            // Regions
            'provinsi' => trim($_POST['provinsi'] ?? ''),
            'prov_id' => trim($_POST['prov_id'] ?? ''),
            'kabupaten' => trim($_POST['kabupaten'] ?? ''),
            'kab_id' => trim($_POST['kab_id'] ?? ''),
            'kecamatan' => trim($_POST['kecamatan'] ?? ''),
            'kec_id' => trim($_POST['kec_id'] ?? ''),
            'kelurahan' => trim($_POST['kelurahan'] ?? ''),
            'desa_id' => trim($_POST['desa_id'] ?? ''),
            
            'rt_rw' => trim($_POST['rt_rw'] ?? ''),
            'kode_pos' => trim($_POST['kode_pos'] ?? ''),
            
            'nama_kk' => trim($_POST['nama_kk'] ?? ''),
            'pekerjaan_ayah' => trim($_POST['pekerjaan_ayah'] ?? ''),
            'no_hp_ayah' => trim($_POST['no_hp_ayah'] ?? ''),
            'nama_ibu' => trim($_POST['nama_ibu'] ?? ''),
            'pekerjaan_ibu' => trim($_POST['pekerjaan_ibu'] ?? ''),
            'no_hp_ibu' => trim($_POST['no_hp_ibu'] ?? ''),
        ];

        // Wali Kelas is NOT allowed to edit NIS and NISN. Admin is allowed.
        if (auth_get_role() === 'admin') {
            if (isset($_POST['nis'])) $updateData['nis'] = trim($_POST['nis']);
            if (isset($_POST['nisn'])) $updateData['nisn'] = trim($_POST['nisn']);
        }

        try {
            $studentModel->update($id, $updateData);
            add_flash('Data santri berhasil diperbarui.', 'success');
        } catch (\Exception $e) {
            add_flash('Gagal memperbarui data santri: ' . $e->getMessage(), 'error');
        }

        $this->redirect("/classes/detail?id=$kelas_id&tab=santri");
    }

    public function exportStudents() {
        require_login();

        $classId = !empty($_GET['class_id']) ? (int)$_GET['class_id'] : null;
        $academicYearName = $this->currentYear['name'] ?? '2026-2027';

        $classesToExport = [];
        if ($classId) {
            $singleClass = $this->kelasModel->getWithWaliKelas($classId);
            if (!$singleClass) {
                add_flash('Kelas tidak ditemukan.', 'error');
                $this->redirect('/classes');
            }
            $classesToExport[] = $singleClass;
            $filename = "Daftar_Santri_Kelas_" . preg_replace('/[^a-zA-Z0-9]/', '_', $singleClass['tingkat'] . '-' . $singleClass['abjad']) . "_" . date('Ymd_His') . ".xls";
            log_activity("Mengekspor data santri kelas {$singleClass['tingkat']}-{$singleClass['abjad']} ke Excel");
        } else {
            $groupedKelas = $this->kelasModel->getAllGrouped();
            foreach ($groupedKelas as $tingkat => $classes) {
                foreach ($classes as $c) {
                    $classesToExport[] = $c;
                }
            }
            $filename = "Daftar_Santri_Seluruh_Kelas_KMI_TA_" . preg_replace('/[^a-zA-Z0-9]/', '_', $academicYearName) . "_" . date('Ymd_His') . ".xls";
            log_activity("Mengekspor seluruh santri semua kelas (per-tab) ke Excel (TA: {$academicYearName})");
        }

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $output = fopen('php://output', 'w');

        $escape = function($str) {
            return htmlspecialchars((string)($str ?? ''), ENT_XML1, 'UTF-8');
        };

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        $xml .= ' xmlns:o="urn:schemas-microsoft-com:office:office"' . "\n";
        $xml .= ' xmlns:x="urn:schemas-microsoft-com:office:excel"' . "\n";
        $xml .= ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        $xml .= ' xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";

        $xml .= '<DocumentProperties xmlns="urn:schemas-microsoft-com:office:office">
  <Author>KMI Darussalam</Author>
  <Company>Pondok Modern Darussalam Bogor</Company>
 </DocumentProperties>
 <Styles>
  <Style ss:ID="Default" ss:Name="Normal">
   <Alignment ss:Vertical="Center"/>
   <Borders/>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#000000"/>
  </Style>
  <Style ss:ID="Title">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Font ss:FontName="Calibri" ss:Size="14" ss:Color="#0F172A" ss:Bold="1"/>
  </Style>
  <Style ss:ID="Subtitle">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Color="#1E3A8A" ss:Bold="1"/>
  </Style>
  <Style ss:ID="Meta">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Font ss:FontName="Calibri" ss:Size="9" ss:Color="#64748B" ss:Italic="1"/>
  </Style>
  <Style ss:ID="Header">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#475569"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#475569"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#475569"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#475569"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#FFFFFF" ss:Bold="1"/>
   <Interior ss:Color="#1E3A8A" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="Cell">
   <Alignment ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1E293B"/>
  </Style>
  <Style ss:ID="CellCenter">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1E293B"/>
  </Style>
  <Style ss:ID="CellText">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1E293B"/>
   <NumberFormat ss:Format="@"/>
  </Style>
  <Style ss:ID="CellBold">
   <Alignment ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1E293B" ss:Bold="1"/>
  </Style>
  <Style ss:ID="TotalRow">
   <Alignment ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#475569"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#475569"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#0F172A" ss:Bold="1"/>
   <Interior ss:Color="#F1F5F9" ss:Pattern="Solid"/>
  </Style>
 </Styles>' . "\n";

        // Tab 1: Rekap Semua Kelas (if exporting all classes)
        if (!$classId && count($classesToExport) > 1) {
            $xml .= '<Worksheet ss:Name="Rekap Semua Kelas"><Table>';
            $xml .= '<Column ss:Width="35"/><Column ss:Width="50"/><Column ss:Width="90"/><Column ss:Width="80"/><Column ss:Width="180"/><Column ss:Width="180"/><Column ss:Width="120"/><Column ss:Width="90"/>';
            $xml .= '<Row ss:Height="22"><Cell ss:MergeAcross="7" ss:StyleID="Title"><Data ss:Type="String">PONDOK MODERN DARUSSALAM BOGOR</Data></Cell></Row>';
            $xml .= '<Row ss:Height="18"><Cell ss:MergeAcross="7" ss:StyleID="Subtitle"><Data ss:Type="String">REKAPITULASI KELAS &amp; JUMLAH SANTRI</Data></Cell></Row>';
            $xml .= '<Row ss:Height="15"><Cell ss:MergeAcross="7" ss:StyleID="Meta"><Data ss:Type="String">Tahun Ajaran: ' . $escape($academicYearName) . ' | Dicetak pada: ' . date('d F Y, H:i') . ' WIB</Data></Cell></Row>';
            $xml .= '<Row ss:Height="8"/>';
            $xml .= '<Row ss:Height="22">';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">NO</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">TINGKAT</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">KELAS</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">KELOMPOK</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">WALI KELAS 1</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">WALI KELAS 2</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">LOKASI</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">JUMLAH SANTRI</Data></Cell>';
            $xml .= '</Row>';

            $rNo = 1;
            $grandTotal = 0;
            foreach ($classesToExport as $c) {
                $cnt = (int)($c['jumlah_murid'] ?? 0);
                $grandTotal += $cnt;
                $genderText = ($c['gender'] === 'Pa') ? 'Putra' : (($c['gender'] === 'Pi') ? 'Putri' : 'Campuran');

                $xml .= '<Row ss:Height="18">';
                $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">' . $rNo++ . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $escape($c['tingkat']) . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="CellBold"><Data ss:Type="String">' . $escape($c['tingkat'] . '-' . $c['abjad']) . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $escape($genderText) . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $escape($c['wali_kelas_1'] ?? '-') . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $escape($c['wali_kelas_2'] ?? '-') . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $escape($c['location'] ?? '-') . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">' . $cnt . '</Data></Cell>';
                $xml .= '</Row>';
            }
            $xml .= '<Row ss:Height="20">';
            $xml .= '<Cell ss:MergeAcross="6" ss:StyleID="TotalRow"><Data ss:Type="String">TOTAL KESELURUHAN (' . count($classesToExport) . ' KELAS):</Data></Cell>';
            $xml .= '<Cell ss:StyleID="TotalRow"><Data ss:Type="Number">' . $grandTotal . '</Data></Cell>';
            $xml .= '</Row>';
            $xml .= '</Table></Worksheet>' . "\n";
        }

        // Tabs per Class
        foreach ($classesToExport as $c) {
            $className = $c['tingkat'] . '-' . $c['abjad'];
            $tabName = str_replace(['\\', '/', '?', '*', '[', ']', ':'], '-', $className);
            if (mb_strlen($tabName) > 31) $tabName = mb_substr($tabName, 0, 31);

            $students = $this->kelasModel->getStudentsWithDetails($c['id']);
            $cntL = 0; $cntP = 0;
            foreach ($students as $st) {
                if ($st['gender'] === 'P') $cntP++; else $cntL++;
            }

            $xml .= '<Worksheet ss:Name="' . $escape($tabName) . '"><Table>';
            $xml .= '<Column ss:Width="30"/><Column ss:Width="80"/><Column ss:Width="80"/><Column ss:Width="220"/><Column ss:Width="35"/><Column ss:Width="100"/><Column ss:Width="85"/><Column ss:Width="200"/><Column ss:Width="150"/><Column ss:Width="150"/><Column ss:Width="105"/><Column ss:Width="65"/>';
            $xml .= '<Row ss:Height="22"><Cell ss:MergeAcross="11" ss:StyleID="Title"><Data ss:Type="String">PONDOK MODERN DARUSSALAM BOGOR</Data></Cell></Row>';
            $xml .= '<Row ss:Height="18"><Cell ss:MergeAcross="11" ss:StyleID="Subtitle"><Data ss:Type="String">DAFTAR SANTRI KELAS ' . $escape($className) . '</Data></Cell></Row>';
            $xml .= '<Row ss:Height="15"><Cell ss:MergeAcross="11" ss:StyleID="Meta"><Data ss:Type="String">Tahun Ajaran: ' . $escape($academicYearName) . ' | Wali Kelas: ' . $escape($c['wali_kelas'] ?? '-') . ' | Lokasi: ' . $escape($c['location'] ?? '-') . ' | Total: ' . count($students) . ' Santri (' . $cntL . ' Pa, ' . $cntP . ' Pi)</Data></Cell></Row>';
            $xml .= '<Row ss:Height="8"/>';
            $xml .= '<Row ss:Height="22">';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">NO</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">NIS / STBK</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">NISN</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">NAMA LENGKAP</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">L/P</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">TEMPAT LAHIR</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">TANGGAL LAHIR</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">ALAMAT / ASAL</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">NAMA AYAH / WALI</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">NAMA IBU</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">NO. HP WALI</Data></Cell>';
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">STATUS</Data></Cell>';
            $xml .= '</Row>';

            $sNo = 1;
            foreach ($students as $st) {
                $hp = $st['no_hp_ayah'] ?: ($st['no_hp_ibu'] ?: '-');
                $asal = trim(($st['kabupaten'] ?? '') . ', ' . ($st['provinsi'] ?? ''));
                if ($asal === ',') $asal = $st['alamat'] ?? '-';

                $xml .= '<Row ss:Height="18">';
                $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">' . $sNo++ . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="CellText"><Data ss:Type="String">' . $escape($st['nis'] ?? '-') . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="CellText"><Data ss:Type="String">' . $escape($st['nisn'] ?? '-') . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="CellBold"><Data ss:Type="String">' . $escape($st['nama']) . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $escape($st['gender'] ?? '-') . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $escape($st['tempat_lahir'] ?? '-') . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $escape($st['tanggal_lahir'] ? date('d-m-Y', strtotime($st['tanggal_lahir'])) : '-') . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $escape($asal) . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $escape($st['nama_wali'] ?: ($st['nama_kk'] ?: '-')) . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="Cell"><Data ss:Type="String">' . $escape($st['nama_ibu'] ?? '-') . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="CellText"><Data ss:Type="String">' . $escape($hp) . '</Data></Cell>';
                $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">' . $escape($st['enrollment_status'] ?? 'Active') . '</Data></Cell>';
                $xml .= '</Row>';
            }

            $xml .= '<Row ss:Height="20">';
            $xml .= '<Cell ss:MergeAcross="10" ss:StyleID="TotalRow"><Data ss:Type="String">TOTAL SANTRI KELAS: ' . count($students) . ' Santri (' . $cntL . ' Putra, ' . $cntP . ' Putri)</Data></Cell>';
            $xml .= '<Cell ss:StyleID="TotalRow"><Data ss:Type="String"></Data></Cell>';
            $xml .= '</Row>';

            $xml .= '</Table></Worksheet>' . "\n";
        }

        $xml .= '</Workbook>';

        fwrite($output, $xml);
        fclose($output);
        exit;
    }

    private function filterSessionsForClass(array $sessions, array $kelas) {
        $isKelas6 = (trim((string)($kelas['tingkat'] ?? '')) === '6');
        return array_values(array_filter($sessions, function ($s) use ($isKelas6) {
            $isUsa = (strtoupper(trim($s['type'] ?? '')) === 'USA');
            return $isKelas6 ? $isUsa : !$isUsa;
        }));
    }

    private function resolveSessionsForClass($gradeModel, array $kelas, $requestedSessionId = '') {
        $sessions = $this->filterSessionsForClass($gradeModel->getSessions($this->currentYear['id']), $kelas);
        $activeSession = $gradeModel->getActiveSession($this->currentYear['id']);
        $validIds = array_column($sessions, 'id');

        $sessionId = $requestedSessionId;
        if (empty($sessionId) || !in_array($sessionId, $validIds)) {
            if ($activeSession && in_array($activeSession['id'], $validIds)) {
                $sessionId = $activeSession['id'];
            } else {
                $sessionId = !empty($sessions) ? $sessions[0]['id'] : '';
            }
        }
        return [$sessions, $sessionId];
    }

    /**
     * Simpan penyesuaian nilai manual (hanya Admin / Panitia Ujian).
     * Nilai murni pengoreksi di tabel grades tetap terjaga.
     */
    public function saveRaportAdjustment() {
        require_login();

        $classId = (int)($_POST['class_id'] ?? 0);
        $sessionId = (int)($_POST['session_id'] ?? 0);
        $studentId = (int)($_POST['student_id'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');
        $adjustments = $_POST['adjustments'] ?? [];

        $redirectUrl = '/classes/detail?id=' . $classId . '&tab=raport_detail&session_id=' . $sessionId . '&student_id=' . $studentId;

        $kelas = $this->kelasModel->find($classId);
        $role = auth_get_role();
        $userId = (int)auth_get_user_id();
        $isWaliKelas = $kelas && ((int)($kelas['teacher_id'] ?? 0) === $userId || (int)($kelas['teacher_id_2'] ?? 0) === $userId);

        if ($role !== 'admin' && !$isWaliKelas) {
            add_flash('Akses ditolak. Hanya Admin atau Wali Kelas yang dapat menyesuaikan nilai manual.', 'error');
            $this->redirect($redirectUrl);
        }

        if ($classId <= 0 || $sessionId <= 0 || $studentId <= 0 || !is_array($adjustments)) {
            add_flash('Data penyesuaian nilai tidak valid.', 'error');
            $this->redirect($redirectUrl);
        }

        if ($reason === '') {
            add_flash('Catatan penyesuaian wajib diisi.', 'error');
            $this->redirect($redirectUrl);
        }

        try {
            $gradeModel = new \App\Models\GradeModel();
            $result = $gradeModel->saveStudentAdjustments(
                $classId,
                $studentId,
                $sessionId,
                $this->currentYear['id'],
                $adjustments,
                $reason,
                auth_get_user_id()
            );

            $totalChanged = ($result['updated'] ?? 0) + ($result['reset'] ?? 0);
            if ($totalChanged > 0) {
                $detailLog = implode(', ', array_slice($result['changes'], 0, 10));
                log_activity("Penyesuaian nilai manual Santri ID {$studentId} (Kelas ID: {$classId}, Sesi ID: {$sessionId}): {$detailLog}. Catatan: {$reason}");
                add_flash("Penyesuaian nilai manual berhasil disimpan ({$result['updated']} diubah, {$result['reset']} di-reset).", 'success');
            } else {
                add_flash('Tidak ada perubahan nilai yang disimpan.', 'info');
            }
        } catch (\Exception $e) {
            add_flash('Gagal menyimpan penyesuaian nilai: ' . $e->getMessage(), 'error');
        }

        $this->redirect($redirectUrl);
    }
}
