<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class GradeModel extends Model {
    protected $table = 'exams';

    public function getAllExams($filters = []) {
        $sql = "SELECT e.*, 
                       k.tingkat, k.abjad, 
                       (SELECT COUNT(*) FROM student_enrollments se JOIN students s ON se.student_id = s.id WHERE se.kelas_id = k.id AND se.status IN ('Active', 'Graduated') AND se.academic_year_id = e.academic_year_id AND s.deleted_at IS NULL) as jumlah_murid,
                       sub.nama as mapel_nama,
                       CASE 
                           WHEN tp.gender = 'Laki-laki' THEN CONCAT('Al-Ustadz ', u.nama)
                           WHEN tp.gender = 'Perempuan' THEN CONCAT('Al-Ustadzah ', u.nama)
                           ELSE u.nama
                       END as pengajar_nama,
                       es.type as exam_type, es.is_open as session_is_open, COALESCE(es.use_bayanat, 1) as use_bayanat, e.has_oral,
                       (SELECT COUNT(*) FROM grades g WHERE g.exam_id = e.id AND (g.score_raw IS NOT NULL)) as graded_count,
                       (SELECT COUNT(*) FROM grades g WHERE g.exam_id = e.id AND (g.score_oral IS NOT NULL)) as graded_oral_count,
                       (SELECT COUNT(*) FROM grades g WHERE g.exam_id = e.id AND (g.no_bayanat IS NOT NULL)) as bayanat_count,
                       (SELECT AVG(g.score_final) FROM grades g WHERE g.exam_id = e.id AND g.score_final IS NOT NULL) as average_score
                FROM exams e
                LEFT JOIN kelas k ON e.kelas_id = k.id
                LEFT JOIN subjects sub ON e.subject_id = sub.id
                LEFT JOIN users u ON e.teacher_id = u.id
                LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
                LEFT JOIN exam_sessions es ON e.exam_session_id = es.id
                WHERE e.is_deleted = 0";

        $params = [];

        // Academic Year Filter
        if (!empty($filters['academic_year_id'])) {
            $sql .= " AND e.academic_year_id = ?";
            $params[] = $filters['academic_year_id'];
        } else {
            $sql .= " AND e.academic_year_id = ?";
            $params[] = $this->academic_year_id;
        }

        if (!empty($filters['kelas'])) {
            $sql .= " AND e.kelas_id = ?";
            $params[] = $filters['kelas'];
        }
        if (!empty($filters['pelajaran'])) {
            $sql .= " AND e.subject_id = ?";
            $params[] = $filters['pelajaran'];
        }
        if (!empty($filters['exam_session_id'])) {
            $sql .= " AND e.exam_session_id = ?";
            $params[] = $filters['exam_session_id'];
        }
        if (!empty($filters['pengajar'])) {
            $sql .= " AND e.teacher_id = ?";
            $params[] = $filters['pengajar'];
        }
        if (!empty($filters['status'])) {
            $sql .= " AND e.status = ?";
            $params[] = $filters['status'];
        }
        if (isset($filters['has_oral']) && $filters['has_oral'] !== '') {
            $sql .= " AND e.has_oral = ?";
            $params[] = (int)$filters['has_oral'];
        }
        if (!empty($filters['exclude_oral_only'])) {
            $sql .= " AND e.has_oral != 2";
        }

        $sql .= " ORDER BY e.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getExamById($id) {
        $stmt = $this->db->prepare("
            SELECT e.*, 
                   k.tingkat, k.abjad, 
                   (SELECT COUNT(*) FROM student_enrollments se JOIN students s ON se.student_id = s.id WHERE se.kelas_id = k.id AND se.status IN ('Active', 'Graduated') AND se.academic_year_id = e.academic_year_id AND s.deleted_at IS NULL) as jumlah_murid,
                   sub.nama as mapel_nama, sub.skala, 
                   CASE 
                       WHEN tp.gender = 'Laki-laki' THEN CONCAT('Al-Ustadz ', u.nama)
                       WHEN tp.gender = 'Perempuan' THEN CONCAT('Al-Ustadzah ', u.nama)
                       ELSE u.nama
                   END as pengajar_nama,
                   es.type as exam_type, es.is_open as session_is_open, COALESCE(es.use_bayanat, 1) as use_bayanat, e.has_oral,
                   (SELECT COUNT(*) FROM grades g WHERE g.exam_id = e.id AND (g.no_bayanat IS NOT NULL)) as bayanat_count
            FROM exams e
            JOIN kelas k ON e.kelas_id = k.id
            JOIN subjects sub ON e.subject_id = sub.id
            LEFT JOIN users u ON e.teacher_id = u.id
            LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
            LEFT JOIN exam_sessions es ON e.exam_session_id = es.id
            WHERE e.id = ? AND e.is_deleted = 0
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getGrades($examId, $classId, $academicYearId = null) {
        $ayId = $academicYearId ?: $this->academic_year_id;
        $stmt = $this->db->prepare("
            SELECT s.id as student_id, s.nama, s.nis,
                   g.no_bayanat, g.score_raw as skor, g.score_final as nilai, g.score_oral
            FROM students s
            INNER JOIN student_enrollments se ON s.id = se.student_id
            LEFT JOIN grades g ON s.id = g.student_id AND g.exam_id = ?
            WHERE se.kelas_id = ? AND se.academic_year_id = ? AND se.status IN ('Active', 'Graduated') AND s.deleted_at IS NULL
            ORDER BY CASE WHEN g.no_bayanat IS NULL THEN 1 ELSE 0 END, g.no_bayanat ASC, s.nama ASC
        ");
        $stmt->execute([$examId, $classId, $ayId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createExam($data) {
        try {
            $this->db->beginTransaction();

            // Get Session (support explicit exam_session_id or fallback to active session)
            if (!empty($data['exam_session_id'])) {
                $session = $this->getSessionById($data['exam_session_id']);
            } else {
                $session = $this->getActiveSession($this->academic_year_id);
            }

            if (!$session) {
                throw new \Exception("Tidak ada sesi ujian (UUPT/UPT/dll) yang aktif untuk tahun ajaran ini.");
            }

            // Check for duplicate (active records)
            $stmtCheck = $this->db->prepare("SELECT id FROM exams WHERE subject_id = ? AND kelas_id = ? AND academic_year_id = ? AND exam_session_id = ? AND is_deleted = 0");
            $stmtCheck->execute([$data['subject_id'], $data['kelas_id'], $this->academic_year_id, $session['id']]);
            if ($stmtCheck->fetch()) {
                throw new \Exception("Pelajaran ini sudah ada di daftar koreksi untuk kelas tersebut pada sesi ini.");
            }

            // Check for duplicate in trash (soft-deleted records)
            $stmtTrash = $this->db->prepare("SELECT id FROM exams WHERE subject_id = ? AND kelas_id = ? AND academic_year_id = ? AND exam_session_id = ? AND is_deleted = 1");
            $stmtTrash->execute([$data['subject_id'], $data['kelas_id'], $this->academic_year_id, $session['id']]);
            if ($stmtTrash->fetch()) {
                throw new \Exception("Koreksi ujian ini sebelumnya telah dihapus dan masih tersimpan di Tong Sampah. Silakan pulihkan (restore) data tersebut daripada membuat entri baru.");
            }

            // Insert Exam
            $stmt = $this->db->prepare("INSERT INTO exams (subject_id, kelas_id, teacher_id, skor_maks, has_oral, status, academic_year_id, exam_session_id, semester, created_at) VALUES (?, ?, ?, ?, ?, 'belum', ?, ?, ?, NOW())");
            
            // Map session type to semester for legacy support
            $semester = in_array($session['type'], ['UUPT', 'UPT']) ? 1 : 2;
            
            $stmt->execute([
                $data['subject_id'], 
                $data['kelas_id'], 
                $data['teacher_id'], 
                $data['skor_maks'] ?? 100, 
                $data['has_oral'] ?? 0,
                $this->academic_year_id, 
                $session['id'],
                $semester
            ]);
            $examId = $this->db->lastInsertId();

            // (The legacy code that hijacked grades here has been intentionally removed to prevent soft-deleted or previous session grades from being stolen into the new exam)

            $this->db->commit();
            return $examId;
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function saveGrades($examId, $subjectId, $skor_maks, $skala, $studentIds, $skors, $status = 'proses', $noBayanats = [], $data = []) {
        try {
            $this->db->beginTransaction();

            $skor_maks = (float)($skor_maks ?? 100);
            if ($skor_maks <= 0) $skor_maks = 100;

            // Also ensure the DB is updated if it was changed in examData (passed from Controller)
// Data will be updated in a single query at the end to ensure consistency.

            $skala = $skala ?? '80-30';
            list($max_val, $min_val) = explode('-', $skala);
            $max_val = (int)$max_val;
            $min_val = (int)$min_val;

            // Get current or new has_oral setting
            $stmtExam = $this->db->prepare("SELECT has_oral FROM exams WHERE id = ?");
            $stmtExam->execute([$examId]);
            $hasOral = (int)$stmtExam->fetchColumn();
            if (isset($data['has_oral'])) {
                $hasOral = (int)$data['has_oral'];
            }

            $sql = "INSERT INTO grades (student_id, subject_id, exam_id, score_raw, score_final, score_oral, no_bayanat, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                    ON DUPLICATE KEY UPDATE 
                        score_raw = VALUES(score_raw), 
                        score_final = VALUES(score_final),
                        score_oral = VALUES(score_oral),
                        no_bayanat = VALUES(no_bayanat),
                        updated_at = VALUES(updated_at)";
            $stmt = $this->db->prepare($sql);

            // If studentIds is empty (Admin case), fetch all existing grades to recalculate them with new config
            $submittedNilais = $data['nilai'] ?? [];
            if (empty($studentIds)) {
                $studentIds = [];
                $skors = [];
                $skorsLisan = [];
                $noBayanats = [];
                $submittedNilais = [];
                $stmtGet = $this->db->prepare("SELECT student_id, score_raw, score_oral, no_bayanat, score_final FROM grades WHERE exam_id = ?");
                $stmtGet->execute([$examId]);
                while ($row = $stmtGet->fetch(PDO::FETCH_ASSOC)) {
                    $studentIds[] = $row['student_id'];
                    $skors[] = $row['score_raw'] ?? '';
                    $skorsLisan[] = $row['score_oral'] ?? null;
                    $noBayanats[] = $row['no_bayanat'] ?? '';
                    $submittedNilais[] = $row['score_final'] ?? null;
                }
            } else {
                $skorsLisan = $data['skor_lisan'] ?? [];
            }


            for ($i = 0; $i < count($studentIds); $i++) {
                $studentId = $studentIds[$i];
                $skor_input = isset($skors[$i]) ? trim($skors[$i]) : null;

                // If score is not provided in current request (e.g. Admin update), 
                // but we might need to recalculate value based on new skor_maks,
                // try to fetch existing raw score from DB.
                if ($skor_input === null) {
                    $stmtGet = $this->db->prepare("SELECT score_raw FROM grades WHERE exam_id = ? AND student_id = ?");
                    $stmtGet->execute([$examId, $studentId]);
                    $rowScore = $stmtGet->fetch(PDO::FETCH_ASSOC);
                    $skor_input = isset($rowScore['score_raw']) ? $rowScore['score_raw'] : null;
                }
                
                $skorLisan = isset($skorsLisan[$i]) ? trim($skorsLisan[$i]) : null;
                if ($skorLisan === '') $skorLisan = null;

                // If oral score is not provided in current request (e.g. Admin update),
                // restore existing oral score from DB to prevent overwriting to NULL.
                if ($skorLisan === null) {
                    $stmtGetOral = $this->db->prepare("SELECT score_oral FROM grades WHERE exam_id = ? AND student_id = ?");
                    $stmtGetOral->execute([$examId, $studentId]);
                    $rowOral = $stmtGetOral->fetch(PDO::FETCH_ASSOC);
                    $skorLisan = isset($rowOral['score_oral']) ? $rowOral['score_oral'] : null;
                }

                $nilai_akhir = null;
                $score_raw_db = null;

                // ----------------------------------------------------------------
                // Nilai Tulis = konversi skor tulis ke skala rapor.
                // Formula: round((skor / skor_maks) * (max_val - min_val) + min_val)
                // Nilai Lisan disimpan apa adanya (score_oral), TIDAK digabungkan di sini.
                // Penggabungan tulis+lisan untuk nilai akhir rapor dilakukan di modul rapor.
                // ----------------------------------------------------------------

                if ($hasOral == 0) {
                    // Tulis Saja: hitung nilai tulis dari skor tulis
                    if (is_string($skor_input) && preg_match('/^[\p{Pd}\x{2212}]+$/u', trim($skor_input))) {
                        $nilai_akhir = 0;       // Absen
                        $score_raw_db = '-';
                    } elseif ($skor_input === '0' || $skor_input === 0 || $skor_input === '0.0') {
                        $nilai_akhir = $min_val; // Salah semua → nilai minimum
                        $score_raw_db = '0';
                    } elseif (is_numeric($skor_input)) {
                        $skor = (float) $skor_input;
                        if ($skor < 0) $skor = 0;
                        $nilai_akhir = round(($skor / $skor_maks) * ($max_val - $min_val) + $min_val);
                        if ($nilai_akhir < $min_val) $nilai_akhir = $min_val;
                        if ($nilai_akhir > $max_val) $nilai_akhir = $max_val;
                        $score_raw_db = $skor;
                    }

                } elseif ($hasOral == 2) {
                    // Lisan Saja: nilai lisan disimpan apa adanya di score_oral,
                    // score_final (nilai tulis) tidak berlaku → null.
                    // Tidak ada konversi di sini; score_oral disimpan langsung.
                    $score_raw_db = null;
                    $nilai_akhir  = null; // Nilai akhir rapor dihitung di modul rapor

                } elseif ($hasOral == 1) {
                    // Tulis & Lisan: hitung nilai tulis dari skor tulis.
                    // Nilai lisan tetap disimpan apa adanya di score_oral.
                    // TIDAK ada penggabungan di sini.
                    if (is_string($skor_input) && preg_match('/^[\p{Pd}\x{2212}]+$/u', trim($skor_input))) {
                        $nilai_akhir  = 0;   // Absen tulis
                        $score_raw_db = '-';
                    } elseif ($skor_input === '0' || $skor_input === 0 || $skor_input === '0.0') {
                        $nilai_akhir  = $min_val;
                        $score_raw_db = '0';
                    } elseif (is_numeric($skor_input)) {
                        $tRaw = (float)$skor_input;
                        if ($tRaw < 0) $tRaw = 0;
                        $score_raw_db = $tRaw;
                        $nilai_akhir  = round(($tRaw / $skor_maks) * ($max_val - $min_val) + $min_val);
                        if ($nilai_akhir < $min_val) $nilai_akhir = $min_val;
                        if ($nilai_akhir > $max_val) $nilai_akhir = $max_val;
                    }
                }

                // If no_bayanat is not provided in the array (e.g. teacher updates grades without bayanat inputs),
                // fallback to the existing no_bayanat in the DB to prevent overwriting to NULL.
                if (empty($noBayanats)) {
                    $stmtGetBayanat = $this->db->prepare("SELECT no_bayanat FROM grades WHERE exam_id = ? AND student_id = ?");
                    $stmtGetBayanat->execute([$examId, $studentId]);
                    $valBayanat = $stmtGetBayanat->fetchColumn();
                    $noBayanat = ($valBayanat !== false && $valBayanat !== null) ? (int)$valBayanat : null;
                } else {
                    $noBayanat = !empty($noBayanats[$i]) ? (int)$noBayanats[$i] : null;
                    if ($noBayanat !== null && $noBayanat < 1) $noBayanat = null; // Sanity check: must be >= 1
                }

                if ($score_raw_db !== null || $skorLisan !== null) {
                    $stmt->execute([$studentId, $subjectId, $examId, $score_raw_db, $nilai_akhir, $skorLisan, $noBayanat]);
                } else {
                    $stmt->execute([$studentId, $subjectId, $examId, null, null, null, $noBayanat]);
                }
            }

            // Update Status, Skor Maks, and has_oral in one go
            if (isset($data['has_oral'])) {
                $stmtUpd = $this->db->prepare("UPDATE exams SET status = ?, skor_maks = ?, has_oral = ? WHERE id = ?");
                $stmtUpd->execute([$status, $skor_maks, $hasOral, $examId]);
            } else {
                $stmtUpd = $this->db->prepare("UPDATE exams SET status = ?, skor_maks = ? WHERE id = ?");
                $stmtUpd->execute([$status, $skor_maks, $examId]);
            }

            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function deleteExam($id) {
        $this->db->beginTransaction();
        try {
            // Soft delete: just mark as deleted so it can be restored if needed
            $stmt = $this->db->prepare("UPDATE exams SET is_deleted = 1 WHERE id = ?");
            $stmt->execute([$id]);
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getDeletedExams($academicYearId = null) {
        $ayId = $academicYearId ?: $this->academic_year_id;
        $sql = "SELECT e.*, 
                       k.tingkat, k.abjad, 
                       sub.nama as mapel_nama,
                       CASE 
                           WHEN tp.gender = 'Laki-laki' THEN CONCAT('Al-Ustadz ', u.nama)
                           WHEN tp.gender = 'Perempuan' THEN CONCAT('Al-Ustadzah ', u.nama)
                           ELSE u.nama
                       END as pengajar_nama,
                       es.type as exam_type, es.is_open as session_is_open
                FROM exams e
                LEFT JOIN kelas k ON e.kelas_id = k.id
                LEFT JOIN subjects sub ON e.subject_id = sub.id
                LEFT JOIN users u ON e.teacher_id = u.id
                LEFT JOIN teacher_profiles tp ON u.id = tp.user_id
                LEFT JOIN exam_sessions es ON e.exam_session_id = es.id
                WHERE e.is_deleted = 1 AND e.academic_year_id = ?
                ORDER BY e.updated_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$ayId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function restoreExam($id) {
        $stmt = $this->db->prepare("UPDATE exams SET is_deleted = 0 WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function hardDeleteExam($id) {
        $this->db->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM grades WHERE exam_id = ?")->execute([$id]);
            $this->db->prepare("DELETE FROM exams WHERE id = ?")->execute([$id]);
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function unlockExam($id) {
        $stmt = $this->db->prepare("UPDATE exams SET status = 'proses' WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // --- Session & Committee Management ---

    public function getSessions($academicYearId) {
        $stmt = $this->db->prepare("SELECT * FROM exam_sessions WHERE academic_year_id = ? ORDER BY id ASC");
        $stmt->execute([$academicYearId]);
        $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($sessions)) {
            // Seed default sessions for this academic year
            $defaultTypes = ['UUPT', 'UPT', 'UUAT', 'UAT', 'USA'];
            foreach ($defaultTypes as $type) {
                $insert = $this->db->prepare("INSERT INTO exam_sessions (academic_year_id, type, is_open, is_active) VALUES (?, ?, 0, 0)");
                $insert->execute([$academicYearId, $type]);
            }
            
            // Re-fetch
            $stmt->execute([$academicYearId]);
            $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return $sessions;
    }

    public function getActiveSessions($academicYearId) {
        $stmt = $this->db->prepare("SELECT * FROM exam_sessions WHERE academic_year_id = ? AND is_active = 1 ORDER BY id ASC");
        $stmt->execute([$academicYearId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSessionById($id) {
        $stmt = $this->db->prepare("SELECT * FROM exam_sessions WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getActiveSession($academicYearId, $preferredSessionId = null) {
        if ($preferredSessionId) {
            $stmt = $this->db->prepare("SELECT * FROM exam_sessions WHERE id = ? AND academic_year_id = ? AND is_active = 1");
            $stmt->execute([$preferredSessionId, $academicYearId]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($session) return $session;
        }

        $stmt = $this->db->prepare("SELECT * FROM exam_sessions WHERE academic_year_id = ? AND is_active = 1 ORDER BY id ASC LIMIT 1");
        $stmt->execute([$academicYearId]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($session) return $session;

        // Fallback: if no active session, return first session for this year
        $stmtFallback = $this->db->prepare("SELECT * FROM exam_sessions WHERE academic_year_id = ? ORDER BY id ASC LIMIT 1");
        $stmtFallback->execute([$academicYearId]);
        return $stmtFallback->fetch(PDO::FETCH_ASSOC);
    }

    public function updateSessionStatus($sessionId, $data) {
        $fields = [];
        $params = [];
        if (isset($data['is_open'])) {
            $fields[] = "is_open = ?";
            $params[] = $data['is_open'];
        }
        if (isset($data['use_bayanat'])) {
            $fields[] = "use_bayanat = ?";
            $params[] = $data['use_bayanat'];
        }
        if (isset($data['is_active'])) {
            $fields[] = "is_active = ?";
            $params[] = $data['is_active'];
            // If explicitly deactivated, also close grade input
            if ($data['is_active'] == 0) {
                $fields[] = "is_open = 0";
            }
        }

        if (empty($fields)) return false;

        $params[] = $sessionId;
        $sql = "UPDATE exam_sessions SET " . implode(', ', $fields) . " WHERE id = ?";
        return $this->db->prepare($sql)->execute($params);
    }

    public function getCommittee($sessionId) {
        $stmt = $this->db->prepare("
            SELECT u.id, u.nama, u.username 
            FROM users u
            JOIN exam_committees ec ON u.id = ec.user_id
            WHERE ec.exam_session_id = ?
        ");
        $stmt->execute([$sessionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateCommittee($sessionId, $userIds) {
        try {
            $this->db->beginTransaction();
            // Clear existing
            $this->db->prepare("DELETE FROM exam_committees WHERE exam_session_id = ?")->execute([$sessionId]);
            // Add new
            $stmt = $this->db->prepare("INSERT INTO exam_committees (exam_session_id, user_id) VALUES (?, ?)");
            foreach ($userIds as $uid) {
                if (!empty($uid)) {
                    $stmt->execute([$sessionId, $uid]);
                }
            }
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getClassLeger($classId, $sessionId, $academicYearId) {
        // Fetch all exams for this class and session
        $stmtExams = $this->db->prepare("
            SELECT e.id as exam_id, sub.nama as subject_name, sub.nama_ar, sub.category, sub.urutan, sub.id as subject_id, e.skor_maks, sub.skala, e.has_oral, e.status
            FROM exams e
            JOIN subjects sub ON e.subject_id = sub.id
            WHERE e.kelas_id = ? AND e.exam_session_id = ? AND e.academic_year_id = ? AND e.is_deleted = 0
            ORDER BY sub.category ASC, sub.urutan ASC, sub.nama ASC
        ");
        $stmtExams->execute([$classId, $sessionId, $academicYearId]);
        $exams = $stmtExams->fetchAll(PDO::FETCH_ASSOC);

        // Fetch all students
        $stmtStudents = $this->db->prepare("
            SELECT s.id as student_id, s.nama, s.nis
            FROM students s
            INNER JOIN student_enrollments se ON s.id = se.student_id
            WHERE se.kelas_id = ? AND se.academic_year_id = ? AND se.status IN ('Active', 'Graduated') AND s.deleted_at IS NULL
            ORDER BY s.nama ASC
        ");
        $stmtStudents->execute([$classId, $academicYearId]);
        $students = $stmtStudents->fetchAll(PDO::FETCH_ASSOC);

        // Fetch all grades for these exams
        $examIds = array_column($exams, 'exam_id');
        $gradesByStudent = [];
        if (!empty($examIds)) {
            $examsById = [];
            foreach ($exams as $exam) {
                $examsById[$exam['exam_id']] = $exam;
            }

            $this->ensureGradeAdjustmentsTable();

            $inQuery = implode(',', array_fill(0, count($examIds), '?'));
            $stmtGrades = $this->db->prepare("
                SELECT g.student_id, g.exam_id, g.score_raw, g.score_final, g.score_oral, g.no_bayanat
                FROM grades g
                WHERE g.exam_id IN ($inQuery)
            ");
            $stmtGrades->execute($examIds);
            while ($row = $stmtGrades->fetch(PDO::FETCH_ASSOC)) {
                $examId = $row['exam_id'];
                $exam = $examsById[$examId] ?? null;
                $hasOral = $exam ? (int)$exam['has_oral'] : 0;
                
                // Calculate dynamic merged grade (nilai murni pengoreksi)
                $merged = calculate_merged_grade($row['score_final'], $row['score_oral'], $hasOral);
                $row['score_original'] = $merged;
                $row['score_final'] = $merged;
                $row['is_adjusted'] = false;
                $row['adjustment_reason'] = null;
                $row['adjusted_by_name'] = null;
                $row['adjusted_at'] = null;
                
                $gradesByStudent[$row['student_id']][$examId] = $row;
            }

            // Overlay rapat/committee adjustments without overwriting original scores
            $stmtAdj = $this->db->prepare("
                SELECT ga.student_id, ga.exam_id, ga.original_score, ga.adjusted_score, ga.reason, ga.updated_at,
                       u.nama as adjusted_by_name
                FROM grade_adjustments ga
                LEFT JOIN users u ON u.id = ga.adjusted_by
                WHERE ga.exam_id IN ($inQuery)
            ");
            $stmtAdj->execute($examIds);
            while ($adj = $stmtAdj->fetch(PDO::FETCH_ASSOC)) {
                $stId = $adj['student_id'];
                $exId = $adj['exam_id'];
                if (!isset($gradesByStudent[$stId][$exId])) {
                    $gradesByStudent[$stId][$exId] = [
                        'student_id' => $stId,
                        'exam_id' => $exId,
                        'score_raw' => null,
                        'score_oral' => null,
                        'no_bayanat' => null,
                        'score_original' => $adj['original_score'] !== null ? (float)$adj['original_score'] : null,
                    ];
                }
                $gradesByStudent[$stId][$exId]['score_final'] = (float)$adj['adjusted_score'];
                $gradesByStudent[$stId][$exId]['is_adjusted'] = true;
                $gradesByStudent[$stId][$exId]['adjustment_reason'] = $adj['reason'];
                $gradesByStudent[$stId][$exId]['adjusted_by_name'] = $adj['adjusted_by_name'];
                $gradesByStudent[$stId][$exId]['adjusted_at'] = $adj['updated_at'];
            }
        }

        return [
            'exams' => $exams,
            'students' => $students,
            'grades' => $gradesByStudent
        ];
    }

    public function ensureGradeAdjustmentsTable() {
        static $checked = false;
        if ($checked) return;
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS grade_adjustments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                exam_id INT NOT NULL,
                student_id INT NOT NULL,
                original_score DECIMAL(6,2) NULL,
                adjusted_score DECIMAL(6,2) NOT NULL,
                reason VARCHAR(255) NULL,
                adjusted_by INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_exam_student (exam_id, student_id),
                INDEX idx_student (student_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $checked = true;
    }

    /**
     * Simpan atau reset penyesuaian nilai hasil rapat untuk 1 santri pada sesi tertentu.
     * Nilai murni pengoreksi di tabel grades tetap tidak berubah.
     */
    public function saveStudentAdjustments($classId, $studentId, $sessionId, $academicYearId, array $adjustments, $reason, $userId) {
        $this->ensureGradeAdjustmentsTable();

        // Ambil daftar ujian yang valid untuk kelas, sesi, dan tahun ajaran ini
        $stmtExams = $this->db->prepare("
            SELECT e.id as exam_id, e.has_oral, sub.nama as subject_name
            FROM exams e
            JOIN subjects sub ON e.subject_id = sub.id
            WHERE e.kelas_id = ? AND e.exam_session_id = ? AND e.academic_year_id = ? AND e.is_deleted = 0
        ");
        $stmtExams->execute([(int)$classId, (int)$sessionId, (int)$academicYearId]);
        $exams = $stmtExams->fetchAll(PDO::FETCH_ASSOC);
        if (empty($exams)) {
            return ['updated' => 0, 'reset' => 0, 'changes' => []];
        }

        $examsById = [];
        foreach ($exams as $ex) {
            $examsById[(int)$ex['exam_id']] = $ex;
        }
        $examIds = array_keys($examsById);
        $inQuery = implode(',', array_fill(0, count($examIds), '?'));

        // Ambil nilai asli saat ini dari tabel grades
        $stmtOrig = $this->db->prepare("
            SELECT exam_id, score_final, score_oral
            FROM grades
            WHERE student_id = ? AND exam_id IN ($inQuery)
        ");
        $stmtOrig->execute(array_merge([(int)$studentId], $examIds));
        $origMap = [];
        while ($r = $stmtOrig->fetch(PDO::FETCH_ASSOC)) {
            $exId = (int)$r['exam_id'];
            $hasOral = (int)($examsById[$exId]['has_oral'] ?? 0);
            $origMap[$exId] = calculate_merged_grade($r['score_final'], $r['score_oral'], $hasOral);
        }

        $stmtUpsert = $this->db->prepare("
            INSERT INTO grade_adjustments (exam_id, student_id, original_score, adjusted_score, reason, adjusted_by)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                original_score = COALESCE(original_score, VALUES(original_score)),
                adjusted_score = VALUES(adjusted_score),
                reason = VALUES(reason),
                adjusted_by = VALUES(adjusted_by),
                updated_at = CURRENT_TIMESTAMP
        ");
        $stmtDelete = $this->db->prepare("DELETE FROM grade_adjustments WHERE exam_id = ? AND student_id = ?");

        $updated = 0;
        $reset = 0;
        $changes = [];

        $this->db->beginTransaction();
        try {
            foreach ($adjustments as $exIdRaw => $valRaw) {
                $exId = (int)$exIdRaw;
                if (!isset($examsById[$exId])) continue;

                $valStr = trim((string)$valRaw);
                $origVal = $origMap[$exId] ?? null;

                // Kosong atau sama dengan nilai asli -> hapus penyesuaian (kembali ke nilai murni)
                if ($valStr === '' || ($origVal !== null && round((float)$valStr, 2) === round((float)$origVal, 2))) {
                    $stmtDelete->execute([$exId, (int)$studentId]);
                    if ($stmtDelete->rowCount() > 0) {
                        $reset++;
                        $changes[] = $examsById[$exId]['subject_name'] . ': reset ke ' . ($origVal ?? '-');
                    }
                    continue;
                }

                $newVal = round((float)str_replace(',', '.', $valStr), 2);
                if ($newVal < 0) $newVal = 0;
                if ($newVal > 100) $newVal = 100;

                $stmtUpsert->execute([
                    $exId,
                    (int)$studentId,
                    $origVal,
                    $newVal,
                    $reason ?: 'Keputusan Rapat Kenaikan Kelas',
                    $userId ? (int)$userId : null
                ]);
                $updated++;
                $changes[] = $examsById[$exId]['subject_name'] . ': ' . ($origVal ?? '-') . ' -> ' . $newVal;
            }
            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }

        return ['updated' => $updated, 'reset' => $reset, 'changes' => $changes];
    }

    public function getRekapRataRataKelas($sessionId, $academicYearId) {
        $this->ensureGradeAdjustmentsTable();
        $sql = "
            SELECT 
                k.id as kelas_id, 
                CONCAT(k.tingkat, k.abjad) as nama_kelas,
                AVG(sub_grades.student_avg) as nilai_rata_rata
            FROM kelas k
            JOIN (
                SELECT g.student_id, se.kelas_id, AVG(COALESCE(ga.adjusted_score, g.score_final)) as student_avg
                FROM grades g
                JOIN exams e ON g.exam_id = e.id
                JOIN student_enrollments se ON g.student_id = se.student_id AND se.academic_year_id = e.academic_year_id
                LEFT JOIN grade_adjustments ga ON ga.exam_id = g.exam_id AND ga.student_id = g.student_id
                WHERE e.exam_session_id = ? AND e.academic_year_id = ? AND e.is_deleted = 0 AND COALESCE(ga.adjusted_score, g.score_final) IS NOT NULL
                GROUP BY g.student_id, se.kelas_id
            ) sub_grades ON k.id = sub_grades.kelas_id
            WHERE k.academic_year_id = ?
            GROUP BY k.id, k.tingkat, k.abjad
            ORDER BY nilai_rata_rata DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$sessionId, $academicYearId, $academicYearId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Laporan audit semua penyesuaian nilai manual oleh wali kelas / admin.
     * Dikelompokkan per santri + sesi + kelas dengan rata-rata awal dan akhir.
     */
    public function getAdjustmentReport($academicYearId, $sessionId = null, $kelasId = null) {
        $this->ensureGradeAdjustmentsTable();

        $sql = "
            SELECT ga.id, ga.exam_id, ga.student_id, ga.original_score, ga.adjusted_score,
                   ga.reason, ga.adjusted_by, ga.updated_at,
                   e.kelas_id, e.exam_session_id,
                   es.type as session_type,
                   k.tingkat, k.abjad,
                   sub.nama as subject_name,
                   s.nama as student_name, s.nis as student_nis,
                   u.nama as adjusted_by_name
            FROM grade_adjustments ga
            JOIN exams e ON ga.exam_id = e.id
            JOIN exam_sessions es ON e.exam_session_id = es.id
            JOIN kelas k ON e.kelas_id = k.id
            JOIN subjects sub ON e.subject_id = sub.id
            JOIN students s ON ga.student_id = s.id
            LEFT JOIN users u ON ga.adjusted_by = u.id
            WHERE e.academic_year_id = ? AND e.is_deleted = 0
        ";
        $params = [(int)$academicYearId];

        if (!empty($sessionId)) {
            $sql .= " AND e.exam_session_id = ?";
            $params[] = (int)$sessionId;
        }
        if (!empty($kelasId)) {
            $sql .= " AND e.kelas_id = ?";
            $params[] = (int)$kelasId;
        }

        $sql .= " ORDER BY ga.updated_at DESC, k.tingkat ASC, k.abjad ASC, s.nama ASC, sub.nama ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return [];
        }

        // Group by student + session + kelas
        $grouped = [];
        $legerCache = [];

        foreach ($rows as $row) {
            $key = $row['student_id'] . '_' . $row['exam_session_id'] . '_' . $row['kelas_id'];
            if (!isset($grouped[$key])) {
                $cacheKey = $row['kelas_id'] . '_' . $row['exam_session_id'];
                if (!isset($legerCache[$cacheKey])) {
                    $legerCache[$cacheKey] = $this->getClassLeger($row['kelas_id'], $row['exam_session_id'], $academicYearId);
                }
                $leger = $legerCache[$cacheKey];

                // Compute original average vs final average across all completed subjects
                $origSum = 0; $origCnt = 0;
                $finalSum = 0; $finalCnt = 0;
                $stId = $row['student_id'];
                foreach ($leger['exams'] as $ex) {
                    if ($ex['status'] === 'selesai') {
                        $g = $leger['grades'][$stId][$ex['exam_id']] ?? null;
                        if ($g) {
                            $origVal = isset($g['score_original']) && $g['score_original'] !== null ? $g['score_original'] : $g['score_final'];
                            if ($origVal !== null) {
                                $origSum += round((float)$origVal);
                                $origCnt++;
                            }
                            if ($g['score_final'] !== null) {
                                $finalSum += round((float)$g['score_final']);
                                $finalCnt++;
                            }
                        }
                    }
                }

                $avgOrig = $origCnt > 0 ? round($origSum / $origCnt, 2) : null;
                $avgFinal = $finalCnt > 0 ? round($finalSum / $finalCnt, 2) : null;

                $grouped[$key] = [
                    'student_id' => (int)$row['student_id'],
                    'student_name' => $row['student_name'],
                    'student_nis' => $row['student_nis'],
                    'kelas_id' => (int)$row['kelas_id'],
                    'kelas_name' => trim($row['tingkat'] . '-' . $row['abjad']),
                    'session_id' => (int)$row['exam_session_id'],
                    'session_type' => $row['session_type'],
                    'avg_original' => $avgOrig,
                    'avg_final' => $avgFinal,
                    'avg_diff' => ($avgOrig !== null && $avgFinal !== null) ? round($avgFinal - $avgOrig, 2) : null,
                    'adjusted_by_name' => $row['adjusted_by_name'] ?: '-',
                    'reason' => $row['reason'] ?: '-',
                    'updated_at' => $row['updated_at'],
                    'items' => []
                ];
            }

            if ($row['updated_at'] > $grouped[$key]['updated_at']) {
                $grouped[$key]['updated_at'] = $row['updated_at'];
                $grouped[$key]['adjusted_by_name'] = $row['adjusted_by_name'] ?: $grouped[$key]['adjusted_by_name'];
                $grouped[$key]['reason'] = $row['reason'] ?: $grouped[$key]['reason'];
            }

            $grouped[$key]['items'][] = [
                'subject_name' => $row['subject_name'],
                'original_score' => $row['original_score'] !== null ? round((float)$row['original_score'], 2) : null,
                'adjusted_score' => round((float)$row['adjusted_score'], 2),
                'reason' => $row['reason'] ?: '-'
            ];
        }

        return array_values($grouped);
    }

    private function formatCompactClassName($tingkat, $abjad) {
        $cleanAbjad = trim((string)$abjad);
        $cleanAbjad = preg_replace('/\b(Pa\+Pi|Pa|Pi)\b/i', '', $cleanAbjad);
        $cleanAbjad = str_replace(['.', ' '], '', $cleanAbjad);
        $cleanAbjad = strtoupper($cleanAbjad);
        return trim((string)$tingkat) . $cleanAbjad;
    }

    private function formatTingkatanLabel($tingkat, $abjad) {
        $isInt = (stripos((string)$abjad, 'Int') !== false);
        return 'Kelas ' . trim((string)$tingkat) . ($isInt ? ' INT' : ' KMI');
    }

    private function computeSessionStudentAndClassStats($academicYearId, $sessionId, $isUSA = false) {
        $this->ensureGradeAdjustmentsTable();

        $stmtKelas = $this->db->prepare("
            SELECT id, tingkat, abjad, gender
            FROM kelas
            WHERE academic_year_id = ?
            ORDER BY CAST(tingkat AS UNSIGNED) ASC, abjad ASC
        ");
        $stmtKelas->execute([(int)$academicYearId]);
        $allKelas = $stmtKelas->fetchAll(PDO::FETCH_ASSOC);

        $kelasList = array_values(array_filter($allKelas, function ($k) use ($isUSA) {
            $t = trim((string)($k['tingkat'] ?? ''));
            return $isUSA ? ($t === '6') : ($t !== '6');
        }));

        if (empty($kelasList)) {
            return ['classes' => [], 'students' => []];
        }

        $kelasMap = [];
        foreach ($kelasList as $k) {
            $kelasMap[(int)$k['id']] = [
                'id' => (int)$k['id'],
                'tingkat' => trim((string)$k['tingkat']),
                'abjad' => trim((string)$k['abjad']),
                'gender' => trim((string)($k['gender'] ?? '')),
                'short_name' => $this->formatCompactClassName($k['tingkat'], $k['abjad']),
                'tingkatan' => $this->formatTingkatanLabel($k['tingkat'], $k['abjad']),
                'student_avgs' => [],
                'putra_avgs' => [],
                'putri_avgs' => []
            ];
        }

        // Fetch all completed exams for this session & year
        $stmtExams = $this->db->prepare("
            SELECT e.id as exam_id, e.kelas_id, e.has_oral
            FROM exams e
            WHERE e.academic_year_id = ? AND e.exam_session_id = ? AND e.is_deleted = 0 AND e.status = 'selesai'
        ");
        $stmtExams->execute([(int)$academicYearId, (int)$sessionId]);
        $exams = $stmtExams->fetchAll(PDO::FETCH_ASSOC);

        $examsById = [];
        foreach ($exams as $ex) {
            $examsById[(int)$ex['exam_id']] = $ex;
        }

        // Fetch active/graduated students in these classes
        $kelasIds = array_keys($kelasMap);
        $inKelas = implode(',', array_fill(0, count($kelasIds), '?'));
        $stmtStudents = $this->db->prepare("
            SELECT s.id as student_id, s.nama, s.nis, s.gender, se.kelas_id
            FROM students s
            INNER JOIN student_enrollments se ON s.id = se.student_id
            WHERE se.kelas_id IN ($inKelas) AND se.academic_year_id = ? AND se.status IN ('Active', 'Graduated') AND s.deleted_at IS NULL
            ORDER BY s.nama ASC
        ");
        $stmtStudents->execute(array_merge($kelasIds, [(int)$academicYearId]));
        $students = $stmtStudents->fetchAll(PDO::FETCH_ASSOC);

        $gradesByStudent = [];
        if (!empty($examsById)) {
            $examIds = array_keys($examsById);
            $inExams = implode(',', array_fill(0, count($examIds), '?'));

            $stmtGrades = $this->db->prepare("
                SELECT g.student_id, g.exam_id, g.score_final, g.score_oral
                FROM grades g
                WHERE g.exam_id IN ($inExams)
            ");
            $stmtGrades->execute($examIds);
            while ($row = $stmtGrades->fetch(PDO::FETCH_ASSOC)) {
                $exId = (int)$row['exam_id'];
                $hasOral = (int)($examsById[$exId]['has_oral'] ?? 0);
                $merged = calculate_merged_grade($row['score_final'], $row['score_oral'], $hasOral);
                if ($merged !== null) {
                    $gradesByStudent[(int)$row['student_id']][$exId] = round((float)$merged);
                }
            }

            $stmtAdj = $this->db->prepare("
                SELECT ga.student_id, ga.exam_id, ga.adjusted_score
                FROM grade_adjustments ga
                WHERE ga.exam_id IN ($inExams)
            ");
            $stmtAdj->execute($examIds);
            while ($adj = $stmtAdj->fetch(PDO::FETCH_ASSOC)) {
                $gradesByStudent[(int)$adj['student_id']][(int)$adj['exam_id']] = round((float)$adj['adjusted_score']);
            }
        }

        $studentRows = [];
        foreach ($students as $st) {
            $stId = (int)$st['student_id'];
            $kId = (int)$st['kelas_id'];
            if (!isset($kelasMap[$kId])) continue;

            $scores = $gradesByStudent[$stId] ?? [];
            if (empty($scores)) continue;

            $avg = round(array_sum($scores) / count($scores), 2);
            $isPutri = (strtoupper(trim((string)($st['gender'] ?? ''))) === 'P' || stripos((string)($st['gender'] ?? ''), 'Perempuan') !== false);

            $kelasMap[$kId]['student_avgs'][] = $avg;
            if ($isPutri) {
                $kelasMap[$kId]['putri_avgs'][] = $avg;
            } else {
                $kelasMap[$kId]['putra_avgs'][] = $avg;
            }

            $studentRows[] = [
                'student_id' => $stId,
                'nama' => $st['nama'],
                'nis' => $st['nis'],
                'gender' => $isPutri ? 'P' : 'L',
                'kelas_id' => $kId,
                'kelas_short' => $kelasMap[$kId]['short_name'],
                'tingkat' => $kelasMap[$kId]['tingkat'],
                'tingkatan' => $kelasMap[$kId]['tingkatan'],
                'avg' => $avg
            ];
        }

        $classRows = [];
        foreach ($kelasMap as $k) {
            if (empty($k['student_avgs'])) continue;
            $classRows[] = [
                'id' => $k['id'],
                'tingkat' => $k['tingkat'],
                'abjad' => $k['abjad'],
                'short_name' => $k['short_name'],
                'tingkatan' => $k['tingkatan'],
                'avg' => round(array_sum($k['student_avgs']) / count($k['student_avgs']), 2),
                'avg_putra' => !empty($k['putra_avgs']) ? round(array_sum($k['putra_avgs']) / count($k['putra_avgs']), 2) : null,
                'avg_putri' => !empty($k['putri_avgs']) ? round(array_sum($k['putri_avgs']) / count($k['putri_avgs']), 2) : null,
            ];
        }

        return ['classes' => $classRows, 'students' => $studentRows];
    }

    /**
     * Menghasilkan seluruh 8 bagian Laporan Panitia Ujian untuk sesi aktif.
     */
    public function getPanitiaReportData($academicYearId, $sessionId) {
        $session = $this->getSessionById($sessionId);
        if (!$session) {
            return null;
        }

        $isUSA = (strtoupper(trim($session['type'] ?? '')) === 'USA');
        $currStats = $this->computeSessionStudentAndClassStats($academicYearId, $sessionId, $isUSA);
        $classes = $currStats['classes'];
        $students = $currStats['students'];

        // 1. Urutan Nilai Rata-Rata Perkelas (desc)
        $classesDesc = $classes;
        usort($classesDesc, function ($a, $b) {
            return $b['avg'] <=> $a['avg'];
        });
        $highestClass = !empty($classesDesc) ? $classesDesc[0] : null;
        $lowestClass = !empty($classesDesc) ? $classesDesc[count($classesDesc) - 1] : null;

        // 2. Rekapitulasi Nilai Rata-Rata Perkelas (urutan kelas)
        $classesOrdered = $classes;
        $overallAvg = !empty($classesOrdered)
            ? round(array_sum(array_column($classesOrdered, 'avg')) / count($classesOrdered), 2)
            : 0;

        // 3. Rekapitulasi Nilai Rata-Rata Kelas Putri (ranking desc)
        $putriClasses = [];
        foreach ($classes as $c) {
            if ($c['avg_putri'] !== null) {
                $putriClasses[] = [
                    'short_name' => $c['short_name'],
                    'avg' => $c['avg_putri']
                ];
            }
        }
        usort($putriClasses, function ($a, $b) {
            return $b['avg'] <=> $a['avg'];
        });
        $putriOverallAvg = !empty($putriClasses)
            ? round(array_sum(array_column($putriClasses, 'avg')) / count($putriClasses), 2)
            : 0;

        // 5. Rekapitulasi Nilai Rata-Rata Kelas Putra (ranking desc)
        $putraClasses = [];
        foreach ($classes as $c) {
            if ($c['avg_putra'] !== null) {
                $putraClasses[] = [
                    'short_name' => $c['short_name'],
                    'avg' => $c['avg_putra']
                ];
            }
        }
        usort($putraClasses, function ($a, $b) {
            return $b['avg'] <=> $a['avg'];
        });
        $putraOverallAvg = !empty($putraClasses)
            ? round(array_sum(array_column($putraClasses, 'avg')) / count($putraClasses), 2)
            : 0;

        // 4. Neraca Perbandingan Rata-Rata Setiap Kelas (Tahun Sebelumnya vs Tahun Aktif)
        $stmtPrevYear = $this->db->prepare("SELECT * FROM academic_years WHERE id < ? ORDER BY id DESC LIMIT 1");
        $stmtPrevYear->execute([(int)$academicYearId]);
        $prevYear = $stmtPrevYear->fetch(PDO::FETCH_ASSOC);

        $prevClassesByShort = [];
        $prevYearName = null;
        if ($prevYear) {
            $prevYearName = $prevYear['name'];
            $stmtPrevSess = $this->db->prepare("SELECT id FROM exam_sessions WHERE academic_year_id = ? AND type = ? LIMIT 1");
            $stmtPrevSess->execute([(int)$prevYear['id'], $session['type']]);
            $prevSessId = $stmtPrevSess->fetchColumn();
            if ($prevSessId) {
                $prevStats = $this->computeSessionStudentAndClassStats($prevYear['id'], $prevSessId, $isUSA);
                foreach ($prevStats['classes'] as $pc) {
                    $prevClassesByShort[$pc['short_name']] = $pc['avg'];
                }
            }
        }

        $comparisonRows = [];
        $prevSum = 0; $prevCnt = 0;
        $currSum = 0; $currCnt = 0;
        foreach ($classesOrdered as $c) {
            $prevVal = $prevClassesByShort[$c['short_name']] ?? null;
            $currVal = $c['avg'];
            $diff = ($prevVal !== null) ? round($currVal - $prevVal, 2) : null;
            $ket = ($diff === null) ? '-' : ($diff > 0 ? 'Naik' : ($diff < 0 ? 'Turun' : 'Tetap'));
            $pct = ($prevVal !== null && $prevVal > 0) ? round(($diff / $prevVal) * 100, 2) : null;

            if ($prevVal !== null) {
                $prevSum += $prevVal;
                $prevCnt++;
            }
            $currSum += $currVal;
            $currCnt++;

            $comparisonRows[] = [
                'short_name' => $c['short_name'],
                'prev_avg' => $prevVal,
                'curr_avg' => $currVal,
                'diff' => $diff,
                'status' => $ket,
                'pct' => $pct
            ];
        }
        $compPrevOverall = $prevCnt > 0 ? round($prevSum / $prevCnt, 2) : null;
        $compCurrOverall = $currCnt > 0 ? round($currSum / $currCnt, 2) : 0;
        $compDiffOverall = ($compPrevOverall !== null) ? round($compCurrOverall - $compPrevOverall, 2) : null;
        $compPctOverall = ($compPrevOverall !== null && $compPrevOverall > 0) ? round(($compDiffOverall / $compPrevOverall) * 100, 2) : null;

        // 6. 3 Peraih Nilai Tertinggi Putra & Putri (keseluruhan)
        $putraStudents = array_values(array_filter($students, function ($s) { return $s['gender'] === 'L'; }));
        $putriStudents = array_values(array_filter($students, function ($s) { return $s['gender'] === 'P'; }));

        usort($putraStudents, function ($a, $b) { return $b['avg'] <=> $a['avg']; });
        usort($putriStudents, function ($a, $b) { return $b['avg'] <=> $a['avg']; });

        $top3Putra = array_slice($putraStudents, 0, 3);
        $top3Putri = array_slice($putriStudents, 0, 3);

        // 7 & 8. Peraih Nilai Tertinggi Pada Tiap Tingkatan (Putri & Putra, top 3 per tingkatan)
        $groupTopByTingkatan = function (array $list) {
            $groups = [];
            foreach ($list as $st) {
                $key = $st['tingkatan'];
                if (!isset($groups[$key])) {
                    $groups[$key] = [
                        'tingkat_num' => (int)$st['tingkat'],
                        'is_int' => (stripos($st['tingkatan'], 'INT') !== false) ? 1 : 0,
                        'tingkatan' => $key,
                        'students' => []
                    ];
                }
                $groups[$key]['students'][] = $st;
            }
            uasort($groups, function ($a, $b) {
                if ($a['tingkat_num'] !== $b['tingkat_num']) {
                    return $a['tingkat_num'] <=> $b['tingkat_num'];
                }
                return $a['is_int'] <=> $b['is_int'];
            });
            foreach ($groups as &$g) {
                usort($g['students'], function ($a, $b) { return $b['avg'] <=> $a['avg']; });
                $g['students'] = array_slice($g['students'], 0, 3);
            }
            unset($g);
            return array_values($groups);
        };

        return [
            'session' => $session,
            'classes_desc' => $classesDesc,
            'highest_class' => $highestClass,
            'lowest_class' => $lowestClass,
            'classes_ordered' => $classesOrdered,
            'overall_avg' => $overallAvg,
            'putri_classes' => $putriClasses,
            'putri_overall_avg' => $putriOverallAvg,
            'putra_classes' => $putraClasses,
            'putra_overall_avg' => $putraOverallAvg,
            'prev_year_name' => $prevYearName,
            'comparison_rows' => $comparisonRows,
            'comp_prev_overall' => $compPrevOverall,
            'comp_curr_overall' => $compCurrOverall,
            'comp_diff_overall' => $compDiffOverall,
            'comp_pct_overall' => $compPctOverall,
            'top3_putra' => $top3Putra,
            'top3_putri' => $top3Putri,
            'top_by_tingkatan_putri' => $groupTopByTingkatan($putriStudents),
            'top_by_tingkatan_putra' => $groupTopByTingkatan($putraStudents)
        ];
    }
}
