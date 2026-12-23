<!-- Detail Nilai Header & Actions -->
<div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <h3 class="text-xl font-bold text-gray-900 flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-600">
            <i class="ri-book-read-line text-lg"></i>
        </div>
        Raport Santri
    </h3>
    <div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full md:w-auto">
        <?php if (!empty($selected_session_id) && $leger && !empty($leger['students'])): ?>
            <a href="<?= url('/classes/detail?id=' . $kelas['id'] . '&tab=leger&session_id=' . $selected_session_id) ?>" 
               class="w-full sm:w-auto justify-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors flex items-center gap-1.5 whitespace-nowrap">
                <i class="ri-file-chart-line text-lg"></i> Lihat Rekap Nilai
            </a>
        <?php endif; ?>
        <form action="" method="GET" class="flex items-center w-full sm:w-auto">
            <input type="hidden" name="id" value="<?= $kelas['id'] ?>">
            <input type="hidden" name="tab" value="raport">
            <select name="session_id" onchange="this.form.submit()" class="w-full sm:w-auto text-sm font-bold text-gray-700 bg-white border border-gray-200 rounded-lg px-4 py-2 focus:border-indigo-500 focus:ring-0 shadow-sm cursor-pointer hover:border-gray-300 transition-colors">
                <option value="">Pilih Sesi Ujian...</option>
                <?php 
                $typeMap = [
                    'UUPT' => 'Ulangan Umum Pertengahan Tahun',
                    'UPT' => 'Ujian Pertengahan Tahun',
                    'UUAT' => 'Ulangan Umum Akhir Tahun',
                    'UAT' => 'Ujian Akhir Tahun'
                ];
                foreach ($sessions as $session): 
                    $sessionName = $typeMap[$session['type']] ?? $session['type'];
                ?>
                    <option value="<?= $session['id'] ?>" <?= $selected_session_id == $session['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($session['type'] . ' (' . $sessionName . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
</div>

<?php if (empty($selected_session_id)): ?>
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-12 text-center">
        <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 text-gray-400">
            <i class="ri-search-line text-2xl"></i>
        </div>
        <h4 class="text-lg font-bold text-gray-900 mb-2">Silakan Pilih Sesi Ujian</h4>
        <p class="text-sm text-gray-500 max-w-sm mx-auto">Pilih salah satu sesi ujian dari dropdown di atas untuk melihat nilai santri pada sesi tersebut.</p>
    </div>
<?php elseif (!$leger || empty($leger['students'])): ?>
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-12 text-center">
        <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 text-gray-400">
            <i class="ri-file-warning-line text-2xl"></i>
        </div>
        <h4 class="text-lg font-bold text-gray-900 mb-2">Data Tidak Ditemukan</h4>
        <p class="text-sm text-gray-500 max-w-sm mx-auto">Belum ada data santri yang terdaftar atau tidak ada ujian yang dijadwalkan pada sesi ini.</p>
    </div>
<?php else: ?>

    <?php 
    $canAdjustGrades = auth_can_manage_grades($selected_session_id ?: null);

    // Precompute averages & adjustment payloads
    $studentAverages = [];
    $studentPayloads = [];
    $studentAdjustedCounts = [];
    $classTotalAvg = 0;
    $classValidStudents = 0;

    foreach ($leger['students'] as $student) {
        $studentId = $student['student_id'];
        $studentTotal = 0;
        $studentCount = 0;
        $adjCount = 0;
        $subjectsPayload = [];
        
        foreach ($leger['exams'] as $exam) {
            if ($exam['status'] === 'selesai') {
                $grade = $leger['grades'][$studentId][$exam['exam_id']] ?? null;
                $scoreFinal = ($grade && $grade['score_final'] !== null) ? round((float)$grade['score_final'], 2) : null;
                $scoreOrig = ($grade && isset($grade['score_original']) && $grade['score_original'] !== null) ? round((float)$grade['score_original'], 2) : $scoreFinal;
                $isAdj = !empty($grade['is_adjusted']);
                if ($isAdj) $adjCount++;

                if ($scoreFinal !== null) {
                    $studentTotal += round($scoreFinal);
                    $studentCount++;
                }

                $subjectsPayload[] = [
                    'exam_id' => (int)$exam['exam_id'],
                    'subject_name' => $exam['subject_name'],
                    'score_original' => $scoreOrig,
                    'score_final' => $scoreFinal,
                    'is_adjusted' => $isAdj,
                    'reason' => $grade['adjustment_reason'] ?? '',
                    'adjusted_by' => $grade['adjusted_by_name'] ?? ''
                ];
            }
        }

        $avg = $studentCount > 0 ? $studentTotal / $studentCount : null;
        if ($avg !== null) {
            $classTotalAvg += $avg;
            $classValidStudents++;
        }
        $studentAverages[$studentId] = $avg;
        $studentAdjustedCounts[$studentId] = $adjCount;
        $studentPayloads[$studentId] = [
            'student_id' => (int)$studentId,
            'nama' => $student['nama'],
            'nis' => $student['nis'],
            'subjects' => $subjectsPayload
        ];
    }
    $classAvgValue = $classValidStudents > 0 ? $classTotalAvg / $classValidStudents : null;
    ?>

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden mb-6 flex flex-col">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-2 shrink-0">
            <h3 class="text-sm font-bold text-gray-900 uppercase tracking-widest flex items-center gap-2">
                <i class="ri-list-check text-indigo-500"></i>
                Daftar Nilai Rata-rata Santri
            </h3>
            <span class="text-xs text-gray-400 italic">*Rata-rata dihitung dari pelajaran berstatus selesai.</span>
        </div>

        <!-- Desktop View Table -->
        <div class="overflow-x-auto w-full hidden md:block">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-[9px] font-bold text-gray-400 uppercase tracking-widest w-16">No</th>
                        <th class="px-6 py-3 text-left text-[9px] font-bold text-gray-400 uppercase tracking-widest">Nama Lengkap</th>
                        <th class="px-6 py-3 text-center text-[9px] font-bold text-gray-400 uppercase tracking-widest w-40">Nilai Rata-rata</th>
                        <th class="px-6 py-3 text-right text-[9px] font-bold text-gray-400 uppercase tracking-widest <?= $canAdjustGrades ? 'w-56' : 'w-32' ?>">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100 text-[13px]">
                    <?php foreach ($leger['students'] as $idx => $student): 
                        $avg = $studentAverages[$student['student_id']];
                        $adjCnt = $studentAdjustedCounts[$student['student_id']] ?? 0;
                    ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 text-gray-400"><?= $idx + 1 ?></td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-900 flex items-center gap-2 flex-wrap">
                                    <span><?= htmlspecialchars($student['nama']) ?></span>
                                    <?php if ($canAdjustGrades && $adjCnt > 0): ?>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200" title="<?= $adjCnt ?> mapel disesuaikan hasil rapat">
                                            Rapat (<?= $adjCnt ?>)
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-[10px] text-gray-400 font-mono mt-0.5">NIS: <?= htmlspecialchars($student['nis']) ?></div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <?php if ($avg !== null): ?>
                                    <span class="inline-flex items-center justify-center px-3 py-1 rounded-md text-sm font-bold bg-indigo-50 text-indigo-700">
                                        <?= number_format($avg, 2) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-gray-300 font-medium">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <?php if ($canAdjustGrades): ?>
                                        <button type="button"
                                                data-payload="<?= htmlspecialchars(json_encode($studentPayloads[$student['student_id']], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>"
                                                onclick="openRapatAdjustmentModal(JSON.parse(this.dataset.payload))"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-bold text-amber-700 bg-amber-50 hover:bg-amber-600 hover:text-white rounded-lg transition-colors">
                                            <i class="ri-scales-3-line"></i> Rapat
                                        </button>
                                    <?php endif; ?>
                                    <a href="<?= url('/classes/detail?id=' . $kelas['id'] . '&tab=raport_detail&session_id=' . $selected_session_id . '&student_id=' . $student['student_id']) ?>" 
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-indigo-600 bg-indigo-50 hover:bg-indigo-600 hover:text-white rounded-lg transition-colors">
                                        <i class="ri-file-list-3-line"></i> Detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if ($classAvgValue !== null): ?>
                <tfoot class="bg-gray-50 border-t border-gray-200">
                    <tr>
                        <td colspan="2" class="px-6 py-4 text-right text-[10px] font-bold text-gray-500 uppercase tracking-widest">
                            Rata-rata Kelas
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-flex items-center justify-center px-3 py-1 rounded-md text-sm font-bold bg-indigo-100 text-indigo-800">
                                <?= number_format($classAvgValue, 2) ?>
                            </span>
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>

        <!-- Mobile Card List View -->
        <div class="grid grid-cols-1 divide-y divide-gray-100 md:hidden bg-white">
            <?php foreach ($leger['students'] as $idx => $student): 
                $avg = $studentAverages[$student['student_id']];
            ?>
                <div class="p-4 flex items-center justify-between hover:bg-gray-50/30 transition-colors">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-indigo-50 text-indigo-600 font-bold text-[10px] flex items-center justify-center shrink-0">
                                <?= $idx + 1 ?>
                            </span>
                            <h4 class="font-bold text-gray-900 text-sm truncate">
                                <?= htmlspecialchars($student['nama']) ?>
                            </h4>
                        </div>
                        <p class="text-xs text-gray-400 font-mono mt-1 ml-7">NIS: <?= htmlspecialchars($student['nis']) ?></p>
                        <div class="mt-2.5 ml-7 flex flex-wrap items-center gap-2">
                            <a href="<?= url('/classes/detail?id=' . $kelas['id'] . '&tab=raport_detail&session_id=' . $selected_session_id . '&student_id=' . $student['student_id']) ?>" 
                               class="inline-flex items-center gap-1 px-3 py-1.5 bg-indigo-50 hover:bg-indigo-600 hover:text-white text-indigo-700 text-xs font-bold rounded-lg transition-all">
                                <i class="ri-file-list-3-line"></i> Detail Rapor
                            </a>
                            <?php if ($canAdjustGrades): ?>
                                <button type="button"
                                        data-payload="<?= htmlspecialchars(json_encode($studentPayloads[$student['student_id']], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>"
                                        onclick="openRapatAdjustmentModal(JSON.parse(this.dataset.payload))"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 bg-amber-50 hover:bg-amber-600 hover:text-white text-amber-700 text-xs font-bold rounded-lg transition-all">
                                    <i class="ri-scales-3-line"></i> Sesuaikan (Rapat)
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="text-right shrink-0">
                        <div class="text-[8px] font-bold text-gray-400 uppercase tracking-widest">Rata-rata</div>
                        <div class="mt-1">
                            <?php if ($avg !== null): ?>
                                <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-md text-xs font-black bg-indigo-50 text-indigo-700 border border-indigo-100">
                                    <?= number_format($avg, 2) ?>
                                </span>
                            <?php else: ?>
                                <span class="text-gray-300 font-medium text-sm">-</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if ($classAvgValue !== null): ?>
                <div class="bg-gray-50 p-4 border-t border-gray-100 flex justify-between items-center text-sm font-bold">
                    <span class="text-[10px] text-gray-400 uppercase tracking-widest">Rata-rata Kelas</span>
                    <span class="bg-indigo-100 text-indigo-800 px-3 py-1 rounded-md">
                        <?= number_format($classAvgValue, 2) ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($canAdjustGrades): ?>
    <!-- Modal Penyesuaian Nilai Hasil Rapat -->
    <div id="modal-raport-adjustment" class="fixed inset-0 z-50 hidden bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-2xl w-full p-5 sm:p-6 shadow-2xl relative max-h-[92vh] flex flex-col">
            <div class="flex items-start justify-between gap-3 pb-3 border-b border-gray-100 shrink-0">
                <div>
                    <h3 class="text-base font-extrabold text-gray-900 flex items-center gap-2">
                        <i class="ri-scales-3-line text-amber-600 text-lg"></i> Penyesuaian Nilai Hasil Rapat
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Santri: <strong id="rapat-student-name" class="text-gray-800">-</strong>
                        <span class="font-mono text-gray-400">(<span id="rapat-student-nis">-</span>)</span>
                    </p>
                </div>
                <button type="button" onclick="closeRapatAdjustmentModal()" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="ri-close-line text-xl"></i>
                </button>
            </div>

            <form action="<?= url('/classes/save-raport-adjustment') ?>" method="POST" class="flex flex-col min-h-0 flex-1 mt-4 space-y-3">
                <input type="hidden" name="class_id" value="<?= (int)$kelas['id'] ?>">
                <input type="hidden" name="session_id" value="<?= (int)$selected_session_id ?>">
                <input type="hidden" name="student_id" id="rapat-student-id" value="">

                <!-- Live Calculator Summary -->
                <div class="grid grid-cols-3 gap-2.5 p-3 rounded-xl bg-gray-50 border border-gray-200 shrink-0">
                    <div>
                        <span class="block text-[10px] font-bold text-gray-400 uppercase">Rata-rata Asli</span>
                        <span id="rapat-orig-avg" class="text-base font-extrabold text-gray-700">0.00</span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-bold text-gray-400 uppercase">Simulasi Rapat</span>
                        <span id="rapat-new-avg" class="text-base font-extrabold text-indigo-700">0.00</span>
                    </div>
                    <div>
                        <label for="rapat-target-avg" class="block text-[10px] font-bold text-gray-400 uppercase">Target Minimal</label>
                        <input type="number" step="0.01" min="0" max="100" id="rapat-target-avg" value="45.00"
                               oninput="recalcRapatAverage()"
                               class="w-full mt-0.5 px-2 py-1 bg-white border border-gray-300 rounded-lg text-xs font-bold text-gray-800 focus:ring-2 focus:ring-amber-500 outline-none">
                    </div>
                </div>

                <div id="rapat-gap-banner" class="px-3 py-2 rounded-xl text-xs font-semibold border shrink-0"></div>

                <!-- Subject List -->
                <div class="overflow-y-auto flex-1 border border-gray-200 rounded-xl">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-gray-50 sticky top-0 border-b border-gray-200 text-[10px] font-bold text-gray-400 uppercase">
                            <tr>
                                <th class="py-2.5 px-3">Mata Pelajaran</th>
                                <th class="py-2.5 px-3 text-center w-24">Nilai Asli</th>
                                <th class="py-2.5 px-3 text-center w-36">Nilai Rapor</th>
                                <th class="py-2.5 px-2 text-center w-16">Reset</th>
                            </tr>
                        </thead>
                        <tbody id="rapat-subjects-tbody" class="divide-y divide-gray-100"></tbody>
                    </table>
                </div>

                <div class="shrink-0">
                    <label class="block text-xs font-bold text-gray-700 mb-1">Catatan / Dasar Rapat</label>
                    <input type="text" name="reason" id="rapat-reason" value="Keputusan Rapat Kenaikan Kelas"
                           placeholder="Misal: Keputusan rapat musyawarah kenaikan kelas pimpinan"
                           class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-amber-500 focus:bg-white outline-none">
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-gray-100 shrink-0">
                    <button type="button" onclick="resetAllRapatInputs()" class="px-3 py-2 text-xs font-bold text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-xl transition">
                        Reset Semua ke Asli
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="closeRapatAdjustmentModal()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-bold transition">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                            <i class="ri-save-line"></i> Simpan Penyesuaian
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openRapatAdjustmentModal(payload) {
        document.getElementById('rapat-student-id').value = payload.student_id;
        document.getElementById('rapat-student-name').textContent = payload.nama || '-';
        document.getElementById('rapat-student-nis').textContent = payload.nis || '-';

        const tbody = document.getElementById('rapat-subjects-tbody');
        tbody.innerHTML = '';

        let existingReason = '';
        (payload.subjects || []).forEach(sub => {
            if (sub.is_adjusted && sub.reason) existingReason = sub.reason;

            const origVal = sub.score_original !== null ? Number(sub.score_original) : null;
            const curVal = sub.score_final !== null ? Number(sub.score_final) : '';

            const tr = document.createElement('tr');
            tr.className = sub.is_adjusted ? 'bg-amber-50/40' : 'hover:bg-gray-50';
            tr.innerHTML = `
                <td class="py-2 px-3 font-semibold text-gray-800">
                    ${escapeRapatHtml(sub.subject_name)}
                    ${sub.is_adjusted ? '<span class="ml-1 px-1.5 py-0.5 text-[9px] font-bold rounded bg-amber-100 text-amber-800">Diubah</span>' : ''}
                </td>
                <td class="py-2 px-3 text-center font-mono text-gray-500">
                    ${origVal !== null ? origVal : '-'}
                </td>
                <td class="py-2 px-3 text-center">
                    <input type="number" step="0.01" min="0" max="100"
                           name="adjustments[${sub.exam_id}]"
                           value="${curVal !== '' ? curVal : ''}"
                           data-orig="${origVal !== null ? origVal : ''}"
                           oninput="recalcRapatAverage()"
                           class="rapat-score-input w-24 text-center px-2 py-1 bg-white border border-gray-300 rounded-lg text-xs font-bold text-gray-900 focus:ring-2 focus:ring-amber-500 outline-none">
                </td>
                <td class="py-2 px-2 text-center">
                    <button type="button" onclick="resetSingleRapatInput(this)" title="Kembalikan ke nilai asli"
                            class="px-2 py-1 text-[10px] font-bold text-gray-500 hover:text-rose-600 hover:bg-rose-50 rounded">
                        <i class="ri-refresh-line"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });

        document.getElementById('rapat-reason').value = existingReason || 'Keputusan Rapat Kenaikan Kelas';
        recalcRapatAverage();
        document.getElementById('modal-raport-adjustment').classList.remove('hidden');
    }

    function closeRapatAdjustmentModal() {
        document.getElementById('modal-raport-adjustment').classList.add('hidden');
    }

    function resetSingleRapatInput(btn) {
        const input = btn.closest('tr').querySelector('.rapat-score-input');
        if (!input) return;
        input.value = input.dataset.orig !== undefined ? input.dataset.orig : '';
        recalcRapatAverage();
    }

    function resetAllRapatInputs() {
        document.querySelectorAll('.rapat-score-input').forEach(input => {
            input.value = input.dataset.orig !== undefined ? input.dataset.orig : '';
        });
        recalcRapatAverage();
    }

    function recalcRapatAverage() {
        const inputs = document.querySelectorAll('.rapat-score-input');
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
        const target = parseFloat(document.getElementById('rapat-target-avg').value) || 45;

        document.getElementById('rapat-orig-avg').textContent = origAvg.toFixed(2);
        document.getElementById('rapat-new-avg').textContent = newAvg.toFixed(2);

        const banner = document.getElementById('rapat-gap-banner');
        const neededTotal = Math.ceil((target * newCnt) - newSum);

        if (newCnt === 0) {
            banner.className = 'px-3 py-2 rounded-xl text-xs font-semibold border bg-gray-50 border-gray-200 text-gray-600';
            banner.textContent = 'Belum ada nilai pelajaran yang terisi.';
        } else if (newAvg >= target) {
            banner.className = 'px-3 py-2 rounded-xl text-xs font-semibold border bg-emerald-50 border-emerald-200 text-emerald-800';
            banner.innerHTML = `<i class="ri-checkbox-circle-line mr-1"></i> Rata-rata simulasi (${newAvg.toFixed(2)}) sudah mencapai target minimal ${target.toFixed(2)}.`;
        } else {
            banner.className = 'px-3 py-2 rounded-xl text-xs font-semibold border bg-amber-50 border-amber-200 text-amber-800';
            banner.innerHTML = `<i class="ri-information-line mr-1"></i> Kurang sekitar <strong>+${Math.max(1, neededTotal)} poin total</strong> (bisa dibagi ke 1 atau beberapa mapel) untuk mencapai rata-rata ${target.toFixed(2)}.`;
        }
    }

    function escapeRapatHtml(str) {
        return String(str || '').replace(/[&<>"']/g, s => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[s]);
    }
    </script>
    <?php endif; ?>
<?php endif; ?>
