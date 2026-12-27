<!-- Header & Back Button -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <h3 class="text-xl font-bold text-gray-900 flex items-center gap-3">
        <a href="<?= url('/classes/detail?id=' . $kelas['id'] . '&tab=raport&session_id=' . $selected_session_id) ?>" class="w-8 h-8 rounded-lg bg-gray-100 flex items-center justify-center hover:bg-gray-200 transition-colors text-gray-600">
            <i class="ri-arrow-left-line text-lg"></i>
        </a>
        <div class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-600">
            <i class="ri-user-line text-lg"></i>
        </div>
        Raport Santri
    </h3>
    <div class="flex flex-wrap items-center gap-2">
        <span class="px-3 py-1.5 rounded-lg text-xs font-bold bg-gray-100 text-gray-700 uppercase tracking-widest">
            <?php
            $typeMap = [
                'UUPT' => 'Ulangan Umum Pertengahan Tahun',
                'UPT' => 'Ujian Pertengahan Tahun',
                'UUAT' => 'Ulangan Umum Akhir Tahun',
                'UAT' => 'Ujian Akhir Tahun',
                'USA' => 'Ujian Siswa Akhir'
            ];
            $currentSession = null;
            foreach ($sessions as $s) {
                if ($s['id'] == $selected_session_id) {
                    $currentSession = $s;
                    break;
                }
            }
            if ($currentSession) {
                $sessionName = $typeMap[$currentSession['type']] ?? $currentSession['type'];
                echo htmlspecialchars($currentSession['type'] . ' - ' . $sessionName);
            }
            ?>
        </span>
        <?php
        $currentRole = auth_get_role();
        $currentUid = (int)auth_get_user_id();
        $canAdjustGrades = ($currentRole === 'admin' || (int)($kelas['teacher_id'] ?? 0) === $currentUid || (int)($kelas['teacher_id_2'] ?? 0) === $currentUid);
        ?>
        <?php if ($canAdjustGrades): ?>
            <button type="button" onclick="openManualAdjustmentModal()"
                    class="px-3 py-1.5 bg-amber-50 hover:bg-amber-600 text-amber-700 hover:text-white border border-amber-200 text-xs font-bold rounded-lg transition-colors flex items-center gap-1.5">
                <i class="ri-edit-2-line text-sm"></i> Penyesuaian Nilai Manual
            </button>
        <?php endif; ?>
        <a href="<?= url('/classes/detail?id=' . $kelas['id'] . '&tab=raport_arab&student_id=' . $student['student_id'] . '&session_id=' . $selected_session_id) ?>" 
           class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg shadow-sm transition-colors flex items-center gap-1.5">
            <i class="ri-printer-line text-sm"></i> Cetak Rapor Arab
        </a>
    </div>
</div>

<!-- Student Info Card -->
<div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h4 class="text-lg font-bold text-gray-900"><?= htmlspecialchars($student['nama']) ?></h4>
            <div class="text-sm text-gray-500 mt-1 flex items-center gap-4">
                <span><i class="ri-barcode-box-line mr-1 text-gray-400"></i> NIS: <span class="font-mono text-gray-700"><?= htmlspecialchars($student['nis']) ?></span></span>
                <span><i class="ri-community-line mr-1 text-gray-400"></i> Kelas: <span class="font-bold text-gray-700"><?= htmlspecialchars($kelas['tingkat'] . '-' . $kelas['abjad']) ?></span></span>
            </div>
        </div>
        <div class="text-right">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Nilai Rata-rata</p>
            <?php 
                $studentTotal = 0;
                $studentCount = 0;
                foreach ($leger['exams'] as $exam) {
                    if ($exam['status'] === 'selesai') {
                        $grade = $leger['grades'][$student['student_id']][$exam['exam_id']] ?? null;
                        if ($grade && $grade['score_final'] !== null) {
                            $studentTotal += round($grade['score_final']);
                            $studentCount++;
                        }
                    }
                }
                $avg = $studentCount > 0 ? $studentTotal / $studentCount : null;
            ?>
            <span class="text-2xl font-black <?= $avg !== null ? 'text-indigo-600' : 'text-gray-300' ?>">
                <?= $avg !== null ? number_format($avg, 2) : '-' ?>
            </span>
        </div>
    </div>
</div>

<!-- Grades Table -->
<div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden mb-6">
    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <h3 class="text-sm font-bold text-gray-900 uppercase tracking-widest flex items-center gap-2">
            <i class="ri-file-list-3-line text-indigo-500"></i>
            Rincian Nilai Mata Pelajaran
        </h3>
        <span class="text-xs text-gray-400 italic">*Nilai ditampilkan jika status koreksian sudah Selesai.</span>
    </div>

    <!-- Desktop View Table -->
    <div class="overflow-x-auto hidden md:block">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-[9px] font-bold text-gray-400 uppercase tracking-widest w-16">No</th>
                    <th class="px-6 py-3 text-left text-[9px] font-bold text-gray-400 uppercase tracking-widest">Mata Pelajaran</th>
                    <th class="px-6 py-3 text-center text-[9px] font-bold text-gray-400 uppercase tracking-widest w-32">Nilai Akhir</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-100 text-[13px]">
                <?php 
                $count = 1;
                foreach ($leger['exams'] as $exam): 
                    $grade = $leger['grades'][$student['student_id']][$exam['exam_id']] ?? null;
                    
                    $skala = $exam['skala'] ?? '80-30';
                    list($max_val, $min_val) = explode('-', $skala);

                    if ($exam['status'] === 'selesai' && $grade && $grade['score_final'] !== null) {
                        $val = round($grade['score_final']);
                        $textColor = $val < $min_val ? 'text-red-500 font-bold' : 'text-gray-900 font-bold';
                        $display = $val;
                    } else {
                        $display = '-';
                        $textColor = 'text-gray-400 font-medium';
                    }
                ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4 text-gray-400"><?= $count++ ?></td>
                        <td class="px-6 py-4 font-bold text-gray-700"><?= htmlspecialchars($exam['subject_name']) ?></td>
                        <td class="px-6 py-4 text-center text-base <?= $textColor ?>">
                            <?= $display ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($leger['exams'])): ?>
                    <tr><td colspan="3" class="px-6 py-12 text-center text-gray-400 italic text-sm">Belum ada jadwal mata pelajaran untuk sesi ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Mobile View Cards -->
    <div class="grid grid-cols-1 divide-y divide-gray-150 md:hidden bg-white">
        <?php 
        $count = 1;
        foreach ($leger['exams'] as $exam): 
            $grade = $leger['grades'][$student['student_id']][$exam['exam_id']] ?? null;
            
            $skala = $exam['skala'] ?? '80-30';
            list($max_val, $min_val) = explode('-', $skala);

            if ($exam['status'] === 'selesai' && $grade && $grade['score_final'] !== null) {
                $val = round($grade['score_final']);
                $isFailing = $val < $min_val;
                $scoreBg = $isFailing ? 'bg-red-50 text-red-700 border-red-150' : 'bg-indigo-50 text-indigo-700 border-indigo-150';
                $display = $val;
            } else {
                $isFailing = false;
                $scoreBg = 'bg-gray-50 text-gray-400 border-gray-150';
                $display = '-';
            }
        ?>
            <div class="p-4 flex items-center justify-between hover:bg-gray-50/20 transition-colors">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 rounded-full bg-gray-100 text-gray-400 font-mono text-[9px] flex items-center justify-center shrink-0">
                            <?= $count++ ?>
                        </span>
                        <h4 class="font-bold text-gray-800 text-sm truncate">
                            <?= htmlspecialchars($exam['subject_name']) ?>
                        </h4>
                    </div>
                    <p class="text-[10px] text-gray-400 mt-1 ml-7 flex items-center gap-1">
                        <span>KKM/Skala:</span>
                        <span class="font-mono bg-gray-100 px-1 py-0.5 rounded text-gray-600"><?= $min_val ?> - <?= $max_val ?></span>
                    </p>
                </div>
                
                <div class="shrink-0 text-right">
                    <span class="inline-flex items-center justify-center w-11 h-11 rounded-xl text-base font-black border <?= $scoreBg ?> shadow-sm">
                        <?= $display ?>
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($leger['exams'])): ?>
            <div class="px-6 py-12 text-center text-gray-400 italic text-sm">Belum ada jadwal mata pelajaran untuk sesi ini.</div>
        <?php endif; ?>
    </div>
</div>

<?php if ($canAdjustGrades):
    $manualSubjects = [];
    $existingReason = '';
    foreach ($leger['exams'] as $exam) {
        if ($exam['status'] === 'selesai') {
            $g = $leger['grades'][$student['student_id']][$exam['exam_id']] ?? null;
            $scoreFinal = ($g && $g['score_final'] !== null) ? round((float)$g['score_final'], 2) : null;
            $scoreOrig = ($g && isset($g['score_original']) && $g['score_original'] !== null) ? round((float)$g['score_original'], 2) : $scoreFinal;
            $isAdj = !empty($g['is_adjusted']);
            if ($isAdj && !empty($g['adjustment_reason'])) {
                $existingReason = $g['adjustment_reason'];
            }
            $manualSubjects[] = [
                'exam_id' => (int)$exam['exam_id'],
                'subject_name' => $exam['subject_name'],
                'score_original' => $scoreOrig,
                'score_final' => $scoreFinal,
                'is_adjusted' => $isAdj
            ];
        }
    }
?>
<!-- Modal Penyesuaian Nilai Manual -->
<div id="modal-manual-adjustment" class="fixed inset-0 z-[9999] hidden bg-black/50 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6">
    <div class="bg-white rounded-2xl max-w-xl w-full p-4 sm:p-5 shadow-2xl relative max-h-[82vh] flex flex-col">
        <div class="flex items-start justify-between gap-3 pb-2.5 border-b border-gray-100 shrink-0">
            <div>
                <h3 class="text-sm sm:text-base font-extrabold text-gray-900 flex items-center gap-2">
                    <i class="ri-edit-2-line text-amber-600"></i> Penyesuaian Nilai Manual
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Santri: <strong class="text-gray-800"><?= htmlspecialchars($student['nama']) ?></strong>
                    <span class="font-mono text-gray-400">(<?= htmlspecialchars($student['nis']) ?>)</span>
                </p>
            </div>
            <button type="button" onclick="closeManualAdjustmentModal()" class="text-gray-400 hover:text-gray-600 p-1">
                <i class="ri-close-line text-xl"></i>
            </button>
        </div>

        <form action="<?= url('/classes/save-raport-adjustment') ?>" method="POST" class="flex flex-col min-h-0 flex-1 mt-3 space-y-2.5">
            <input type="hidden" name="class_id" value="<?= (int)$kelas['id'] ?>">
            <input type="hidden" name="session_id" value="<?= (int)$selected_session_id ?>">
            <input type="hidden" name="student_id" value="<?= (int)$student['student_id'] ?>">

            <!-- Live Calculator Summary -->
            <div class="grid grid-cols-3 gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200 shrink-0">
                <div>
                    <span class="block text-[10px] font-bold text-gray-400 uppercase">Rata-rata Asli</span>
                    <span id="manual-orig-avg" class="text-sm sm:text-base font-extrabold text-gray-700">0.00</span>
                </div>
                <div>
                    <span class="block text-[10px] font-bold text-gray-400 uppercase">Simulasi Baru</span>
                    <span id="manual-new-avg" class="text-sm sm:text-base font-extrabold text-indigo-700">0.00</span>
                </div>
                <div>
                    <label for="manual-target-avg" class="block text-[10px] font-bold text-gray-400 uppercase">Target Minimal</label>
                    <input type="number" step="0.01" min="0" max="100" id="manual-target-avg" value="45.00"
                           oninput="recalcManualAverage()"
                           class="w-full mt-0.5 px-2 py-1 bg-white border border-gray-300 rounded-lg text-xs font-bold text-gray-800 focus:ring-2 focus:ring-amber-500 outline-none">
                </div>
            </div>

            <div id="manual-gap-banner" class="px-3 py-1.5 rounded-xl text-xs font-semibold border shrink-0"></div>

            <div class="shrink-0">
                <label for="manual-reason" class="block text-xs font-bold text-gray-700 mb-1">Catatan Penyesuaian <span class="text-rose-500">*</span></label>
                <input type="text" id="manual-reason" name="reason" required
                       value="<?= htmlspecialchars($existingReason ?? '') ?>"
                       placeholder="Catatan wajib diisi (misal: Penyesuaian nilai sesuai ketetapan pimpinan)"
                       class="w-full px-3 py-1.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-amber-500 focus:bg-white outline-none">
            </div>

            <!-- Subject List -->
            <div class="overflow-y-auto flex-1 min-h-0 border border-gray-200 rounded-xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="bg-gray-50 sticky top-0 border-b border-gray-200 text-[10px] font-bold text-gray-400 uppercase">
                        <tr>
                            <th class="py-2 px-3">Mata Pelajaran</th>
                            <th class="py-2 px-2 text-center w-20">Nilai Asli</th>
                            <th class="py-2 px-2 text-center w-28">Nilai Rapor</th>
                            <th class="py-2 px-2 text-center w-14">Reset</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($manualSubjects as $sub): ?>
                            <tr class="<?= $sub['is_adjusted'] ? 'bg-amber-50/40' : 'hover:bg-gray-50' ?>">
                                <td class="py-1.5 px-3 font-semibold text-gray-800">
                                    <?= htmlspecialchars($sub['subject_name']) ?>
                                    <?php if ($sub['is_adjusted']): ?>
                                        <span class="ml-1 px-1.5 py-0.5 text-[9px] font-bold rounded bg-amber-100 text-amber-800">Diubah</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-1.5 px-2 text-center font-mono text-gray-500">
                                    <?= $sub['score_original'] !== null ? $sub['score_original'] : '-' ?>
                                </td>
                                <td class="py-1.5 px-2 text-center">
                                    <input type="number" step="1" min="0" max="100"
                                           name="adjustments[<?= $sub['exam_id'] ?>]"
                                           value="<?= $sub['score_final'] !== null ? $sub['score_final'] : '' ?>"
                                           data-orig="<?= $sub['score_original'] !== null ? $sub['score_original'] : '' ?>"
                                           oninput="recalcManualAverage()"
                                           class="manual-score-input w-20 text-center px-2 py-1 bg-white border border-gray-300 rounded-lg text-xs font-bold text-gray-900 focus:ring-2 focus:ring-amber-500 outline-none">
                                </td>
                                <td class="py-1.5 px-2 text-center">
                                    <button type="button" onclick="resetSingleManualInput(this)" title="Kembalikan ke nilai asli"
                                            class="px-2 py-1 text-[10px] font-bold text-gray-500 hover:text-rose-600 hover:bg-rose-50 rounded">
                                        <i class="ri-refresh-line"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-gray-100 shrink-0">
                <button type="button" onclick="resetAllManualInputs()" class="px-3 py-1.5 text-xs font-bold text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-xl transition">
                    Reset Semua ke Asli
                </button>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="closeManualAdjustmentModal()" class="px-3.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-bold transition">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                        <i class="ri-save-line"></i> Simpan Penyesuaian
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function openManualAdjustmentModal() {
    recalcManualAverage();
    document.getElementById('modal-manual-adjustment').classList.remove('hidden');
}

function closeManualAdjustmentModal() {
    document.getElementById('modal-manual-adjustment').classList.add('hidden');
}

function resetSingleManualInput(btn) {
    const input = btn.closest('tr').querySelector('.manual-score-input');
    if (!input) return;
    input.value = input.dataset.orig !== undefined ? input.dataset.orig : '';
    recalcManualAverage();
}

function resetAllManualInputs() {
    document.querySelectorAll('.manual-score-input').forEach(input => {
        input.value = input.dataset.orig !== undefined ? input.dataset.orig : '';
    });
    recalcManualAverage();
}

function recalcManualAverage() {
    const inputs = document.querySelectorAll('.manual-score-input');
    let origSum = 0, origCnt = 0;
    let newSum = 0, newCnt = 0;

    inputs.forEach(input => {
        const origStr = input.dataset.orig;
        if (origStr !== '' && origStr !== undefined) {
            origSum += Math.round(parseFloat(origStr));
            origCnt++;
        }
        const curStr = input.value.trim();
        if (curStr !== '' && !isNaN(parseFloat(curStr))) {
            newSum += Math.round(parseFloat(curStr));
            newCnt++;
        }
    });

    const origAvg = origCnt > 0 ? (origSum / origCnt) : 0;
    const newAvg = newCnt > 0 ? (newSum / newCnt) : 0;
    const target = parseFloat(document.getElementById('manual-target-avg').value) || 45;

    document.getElementById('manual-orig-avg').textContent = origAvg.toFixed(2);
    document.getElementById('manual-new-avg').textContent = newAvg.toFixed(2);

    const banner = document.getElementById('manual-gap-banner');
    const neededTotal = Math.ceil((target * newCnt) - newSum);

    if (newCnt === 0) {
        banner.className = 'px-3 py-1.5 rounded-xl text-xs font-semibold border bg-gray-50 border-gray-200 text-gray-600 shrink-0';
        banner.textContent = 'Belum ada nilai pelajaran yang terisi.';
    } else if (newAvg >= target) {
        banner.className = 'px-3 py-1.5 rounded-xl text-xs font-semibold border bg-emerald-50 border-emerald-200 text-emerald-800 shrink-0';
        banner.innerHTML = `<i class="ri-checkbox-circle-line mr-1"></i> Rata-rata simulasi (${newAvg.toFixed(2)}) sudah mencapai target minimal ${target.toFixed(2)}.`;
    } else {
        banner.className = 'px-3 py-1.5 rounded-xl text-xs font-semibold border bg-amber-50 border-amber-200 text-amber-800 shrink-0';
        banner.innerHTML = `<i class="ri-information-line mr-1"></i> Kurang sekitar <strong>+${Math.max(1, neededTotal)} poin total</strong> (bisa dibagi ke 1 atau beberapa mapel) untuk mencapai rata-rata ${target.toFixed(2)}.`;
    }
}
</script>
<?php endif; ?>
