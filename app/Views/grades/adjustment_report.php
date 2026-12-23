<?php
renderHeader($title ?? 'Laporan Penyesuaian Nilai');

$totalStudents = count($reports);
$totalSubjects = 0;
$totalDiff = 0;
$diffCount = 0;
foreach ($reports as $r) {
    $totalSubjects += count($r['items']);
    if ($r['avg_diff'] !== null) {
        $totalDiff += $r['avg_diff'];
        $diffCount++;
    }
}
$avgGain = $diffCount > 0 ? round($totalDiff / $diffCount, 2) : 0;

$exportQuery = http_build_query(array_filter([
    'session_id' => $selectedSessionId,
    'kelas_id' => $selectedKelasId,
    'export' => 'csv'
]));
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <!-- Top Header & Filters -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg sm:text-xl font-extrabold text-gray-900 flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="ri-scales-3-line text-lg"></i>
                </span>
                Laporan Penyesuaian Nilai
            </h1>
            <p class="text-xs text-gray-500 mt-1">Audit seluruh penyesuaian nilai manual oleh wali kelas untuk evaluasi admin.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="<?= url('/grades/adjustment-report') ?>" class="flex flex-wrap items-center gap-2">
                <select name="session_id" onchange="this.form.submit()" class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold text-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
                    <option value="">Semua Sesi Ujian</option>
                    <?php foreach ($sessions as $s): ?>
                        <option value="<?= (int)$s['id'] ?>" <?= ($selectedSessionId == $s['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['type']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="kelas_id" onchange="this.form.submit()" class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold text-gray-700 focus:ring-2 focus:ring-indigo-500 outline-none">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($kelasList as $k): ?>
                        <option value="<?= (int)$k['id'] ?>" <?= ($selectedKelasId == $k['id']) ? 'selected' : '' ?>>
                            Kelas <?= htmlspecialchars($k['tingkat'] . '-' . $k['abjad']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

            <input type="text" id="adj-search-input" oninput="filterAdjustmentRows(this.value)" placeholder="Cari santri / pengubah..."
                   class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium text-gray-700 focus:ring-2 focus:ring-indigo-500 focus:bg-white outline-none w-48">

            <a href="<?= url('/grades/adjustment-report?' . $exportQuery) ?>"
               class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                <i class="ri-file-excel-2-line"></i> Export CSV
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <i class="ri-user-search-line text-xl"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Santri Disesuaikan</p>
                <p class="text-xl font-extrabold text-gray-900"><?= $totalStudents ?> <span class="text-xs font-medium text-gray-400">santri</span></p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <i class="ri-book-open-line text-xl"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Mapel Diubah</p>
                <p class="text-xl font-extrabold text-gray-900"><?= $totalSubjects ?> <span class="text-xs font-medium text-gray-400">nilai mapel</span></p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <i class="ri-line-chart-line text-xl"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Rata-rata Selisih</p>
                <p class="text-xl font-extrabold text-gray-900"><?= ($avgGain >= 0 ? '+' : '') . number_format($avgGain, 2) ?> <span class="text-xs font-medium text-gray-400">poin</span></p>
            </div>
        </div>
    </div>

    <!-- Report Table -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <?php if (empty($reports)): ?>
            <div class="p-12 text-center text-gray-400">
                <i class="ri-checkbox-circle-line text-4xl text-emerald-300 block mb-2"></i>
                <p class="text-sm font-bold text-gray-600">Belum Ada Penyesuaian Nilai Manual</p>
                <p class="text-xs text-gray-400 mt-1">Semua nilai rapor saat ini masih murni dari hasil koreksi pengajar.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-xs">
                    <thead class="bg-gray-50 text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3 text-left w-10">No</th>
                            <th class="px-4 py-3 text-left">Santri &amp; Kelas</th>
                            <th class="px-4 py-3 text-center">Rata-rata Awal</th>
                            <th class="px-4 py-3 text-center">Rata-rata Akhir</th>
                            <th class="px-4 py-3 text-center">Selisih</th>
                            <th class="px-4 py-3 text-left">Rincian Mapel Diubah</th>
                            <th class="px-4 py-3 text-left">Diubah Oleh &amp; Catatan</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white" id="adj-report-tbody">
                        <?php foreach ($reports as $idx => $r):
                            $diff = $r['avg_diff'];
                            $diffBadge = 'bg-gray-100 text-gray-600';
                            if ($diff !== null) {
                                $diffBadge = $diff > 0 ? 'bg-amber-50 text-amber-700 border border-amber-200' : ($diff < 0 ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-gray-100 text-gray-600');
                            }
                            $searchStr = strtolower($r['student_name'] . ' ' . $r['student_nis'] . ' ' . $r['kelas_name'] . ' ' . $r['adjusted_by_name'] . ' ' . $r['reason']);
                        ?>
                            <tr class="hover:bg-gray-50/70 transition-colors adj-report-row" data-search="<?= htmlspecialchars($searchStr) ?>">
                                <td class="px-4 py-3.5 text-gray-400 align-top"><?= $idx + 1 ?></td>
                                <td class="px-4 py-3.5 align-top">
                                    <div class="font-bold text-gray-900 text-sm"><?= htmlspecialchars($r['student_name']) ?></div>
                                    <div class="text-[11px] text-gray-500 mt-0.5 flex items-center gap-2 flex-wrap">
                                        <span class="font-mono">NIS: <?= htmlspecialchars($r['student_nis']) ?></span>
                                        <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold text-[10px]">Kelas <?= htmlspecialchars($r['kelas_name']) ?></span>
                                        <span class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-700 font-bold text-[10px]"><?= htmlspecialchars($r['session_type']) ?></span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center align-top">
                                    <span class="inline-block px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 font-bold font-mono">
                                        <?= $r['avg_original'] !== null ? number_format($r['avg_original'], 2) : '-' ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center align-top">
                                    <span class="inline-block px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-bold font-mono">
                                        <?= $r['avg_final'] !== null ? number_format($r['avg_final'], 2) : '-' ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center align-top">
                                    <?php if ($diff !== null): ?>
                                        <span class="inline-block px-2 py-1 rounded-lg font-bold font-mono <?= $diffBadge ?>">
                                            <?= ($diff > 0 ? '+' : '') . number_format($diff, 2) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-gray-300">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 align-top max-w-xs">
                                    <div class="flex flex-wrap gap-1">
                                        <?php foreach ($r['items'] as $it): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50/80 border border-amber-200/70 text-[11px] text-gray-800">
                                                <span class="font-semibold"><?= htmlspecialchars($it['subject_name']) ?>:</span>
                                                <span class="text-gray-500 font-mono"><?= $it['original_score'] !== null ? $it['original_score'] : '-' ?></span>
                                                <i class="ri-arrow-right-line text-[10px] text-amber-600"></i>
                                                <span class="font-bold text-amber-800 font-mono"><?= $it['adjusted_score'] ?></span>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <div class="font-bold text-gray-800"><?= htmlspecialchars($r['adjusted_by_name']) ?></div>
                                    <div class="text-[11px] text-gray-500 mt-0.5"><?= htmlspecialchars($r['reason']) ?></div>
                                    <div class="text-[10px] text-gray-400 font-mono mt-0.5"><?= date('d/m/Y H:i', strtotime($r['updated_at'])) ?></div>
                                </td>
                                <td class="px-4 py-3.5 text-right align-top whitespace-nowrap">
                                    <a href="<?= url('/classes/detail?id=' . $r['kelas_id'] . '&tab=raport_detail&session_id=' . $r['session_id'] . '&student_id=' . $r['student_id']) ?>"
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white rounded-lg font-bold transition-colors">
                                        <i class="ri-eye-line"></i> Cek Raport
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
function filterAdjustmentRows(query) {
    const q = (query || '').trim().toLowerCase();
    document.querySelectorAll('.adj-report-row').forEach(row => {
        const hay = row.dataset.search || '';
        row.classList.toggle('hidden', q !== '' && !hay.includes(q));
    });
}
</script>

<?php renderFooter(); ?>
