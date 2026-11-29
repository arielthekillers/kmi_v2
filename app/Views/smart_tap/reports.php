<?php
require_once __DIR__ . '/../../../helpers/profile_helper.php';
renderHeader("Smart Tap – Rekapitulasi & Laporan Kedisiplinan");
$targetType = $targetType ?? 'teachers';

$summary = $summary ?? [
    'total_target' => count($recap),
    'total_sesi_terselenggara' => 0,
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
    'total_peserta_izin' => 0
];

// Siapkan map modal JSON untuk akses instan saat nama diklik
$modalDataMap = [];
foreach ($recap as $r) {
    $pKey = $r['participant_key'] ?? ($r['person_type'] . '_' . $r['person_id']);
    $modalDataMap[$pKey] = [
        'name' => $r['name'],
        'identifier' => $r['identifier'] ?: '-',
        'subinfo' => $r['subinfo'] ?: '-',
        'person_type' => $r['person_type'],
        'gender' => $r['gender'] ?? 'L',
        'photo_url' => url('/' . get_profile_picture_url($r['person_id'], $r['name'], $r['photo'] ?? null)),
        'kewajiban' => (int)($r['kewajiban'] ?? 0),
        'wajib_efektif' => (int)($r['wajib_efektif'] ?? ($r['kewajiban'] ?? 0)),
        'sholat_score' => (float)($r['sholat_score'] ?? 0),
        'sholat_grade_label' => $r['sholat_grade_label'] ?? '-',
        'sholat_grade_color' => $r['sholat_grade_color'] ?? 'gray',
        'total_attendance' => (int)($r['total_attendance'] ?? 0),
        'count_on_time' => (int)($r['count_on_time'] ?? 0),
        'count_late' => (int)($r['count_late'] ?? 0),
        'count_permission' => (int)($r['count_permission'] ?? 0),
        'permission_reasons' => $r['permission_reasons'] ?: '-',
        'count_alpa' => (int)($r['count_alpa'] ?? 0),
        'percent_presence' => (float)($r['percent_presence'] ?? 0),
        'percent_compliance' => (float)($r['percent_compliance'] ?? 0),
        'status_key' => $r['status_key'] ?? 'disiplin',
        'status_label' => $r['status_label'] ?? 'Tertib',
        'badge_color' => $r['badge_color'] ?? 'emerald',
        'sessions' => $r['sessions_detail'] ?? []
    ];
}
?>

<style>
@media print {
    /* Print Styles: Bersih, Rapi, Cetak Seluruh Baris yang Cocok */
    body {
        background-color: #fff !important;
        color: #111827 !important;
        font-size: 11px !important;
    }
    .print\:hidden, nav, header, footer, aside, #sidebar, #paginationContainer {
        display: none !important;
    }
    .recap-row.is-matched {
        display: table-row !important;
    }
    .recap-row:not(.is-matched) {
        display: none !important;
    }
    table {
        width: 100% !important;
        border-collapse: collapse !important;
    }
    th, td {
        border: 1px solid #d1d5db !important;
        padding: 6px 8px !important;
        page-break-inside: avoid !important;
    }
    th {
        background-color: #f3f4f6 !important;
        color: #111827 !important;
        font-weight: bold !important;
    }
}
</style>

<div class="py-5 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-4">

    <!-- Dokumen Header Resmi Khusus Cetak -->
    <div class="hidden print:block mb-6 border-b-2 border-gray-800 pb-3">
        <div class="flex items-start justify-between">
            <div>
                <h2 class="text-base font-extrabold uppercase tracking-wider text-gray-900">
                    LAPORAN REKAPITULASI PRESENSI <?= strtoupper(($category === 'sholat' || empty($category)) ? 'SHOLAT 5 WAKTU' : ($category === 'office' ? 'KMI / KANTOR' : 'INSIDENTIL')) ?>
                </h2>
                <div class="text-xs text-gray-700 font-medium mt-1 space-x-2">
                    <span><strong>Sasaran:</strong> <?= $targetType === 'teachers' ? 'Pengajar / Guru' : 'Santri' ?></span>
                    <span>&bull;</span>
                    <span><strong>Periode:</strong> <?= date('d M Y', strtotime($startDate)) ?> s/d <?= date('d M Y', strtotime($endDate)) ?></span>
                </div>
            </div>
            <div class="text-right text-[11px] text-gray-500">
                <div class="font-bold text-gray-800">Kulliyatu-l-Mu'allimin Al-Islamiyyah</div>
                <div>Dicetak: <?= date('d/m/Y H:i') ?> WIB</div>
            </div>
        </div>
    </div>

    <!-- Header Section (Ringkas, Rapi, 1 Baris Tombol Ekspor) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white p-4 sm:p-5 rounded-xl shadow-xs border border-gray-100">
        <div>
            <h1 class="text-lg sm:text-xl font-bold text-gray-900 flex items-center gap-2">
                <i class="ri-file-chart-line text-indigo-600"></i> Rekapitulasi &amp; Kedisiplinan
            </h1>
            <p class="text-xs text-gray-500 mt-0.5">
                Evaluasi kehadiran presensi pengajar dan santri berbasis Smart Tap.
            </p>
        </div>

        <div class="flex items-center gap-1.5 shrink-0 print:hidden">
            <a href="<?= url('/smart-tap/reports/export?' . http_build_query($_GET)) ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-xs transition whitespace-nowrap" title="Unduh File Excel Resmi (.xls)">
                <i class="ri-file-excel-2-line"></i> Excel
            </a>
            <a href="<?= url('/smart-tap/reports/export?' . http_build_query(array_merge($_GET, ['format' => 'csv']))) ?>" class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-medium rounded-lg transition whitespace-nowrap" title="Unduh File CSV">
                <i class="ri-file-text-line"></i> CSV
            </a>
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-medium rounded-lg transition whitespace-nowrap" title="Cetak Dokumen">
                <i class="ri-printer-line"></i> Cetak
            </button>
        </div>
    </div>

    <!-- Tab Navigasi Kategori (Sholat vs KMI vs Insidental) & Target (Guru vs Santri) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white p-3 rounded-xl shadow-xs border border-gray-100 print:hidden">
        <!-- 1. Kategori Presensi -->
        <div class="inline-flex p-1 bg-gray-100/90 rounded-xl text-xs font-semibold overflow-x-auto max-w-full">
            <a href="<?= url('/smart-tap/reports?' . http_build_query(array_merge($_GET, ['category' => 'sholat', 'event_id' => 'cat:sholat', 'target_type' => $targetType]))) ?>" 
               class="px-3.5 py-2 rounded-lg transition flex items-center gap-1.5 whitespace-nowrap <?= ($category === 'sholat' || empty($category)) ? 'bg-white text-indigo-600 font-bold shadow-2xs' : 'text-gray-600 hover:text-gray-900' ?>">
                <i class="ri-time-line text-sm"></i> Presensi Sholat
            </a>
            <a href="<?= url('/smart-tap/reports?' . http_build_query(array_merge($_GET, ['category' => 'office', 'event_id' => 'cat:office', 'target_type' => $targetType]))) ?>" 
               class="px-3.5 py-2 rounded-lg transition flex items-center gap-1.5 whitespace-nowrap <?= ($category === 'office') ? 'bg-white text-indigo-600 font-bold shadow-2xs' : 'text-gray-600 hover:text-gray-900' ?>">
                <i class="ri-building-line text-sm"></i> KMI / Kantor
            </a>
            <a href="<?= url('/smart-tap/reports?' . http_build_query(array_merge($_GET, ['category' => 'incidental', 'event_id' => 'cat:incidental', 'target_type' => $targetType]))) ?>" 
               class="px-3.5 py-2 rounded-lg transition flex items-center gap-1.5 whitespace-nowrap <?= ($category === 'incidental') ? 'bg-white text-indigo-600 font-bold shadow-2xs' : 'text-gray-600 hover:text-gray-900' ?>">
                <i class="ri-calendar-event-line text-sm"></i> Insidentil
            </a>
        </div>

        <!-- 2. Target Peserta (Guru vs Santri - Default Guru) -->
        <div class="inline-flex p-1 bg-gray-100/90 rounded-xl text-xs font-semibold shrink-0">
            <a href="<?= url('/smart-tap/reports?' . http_build_query(array_merge($_GET, ['target_type' => 'teachers']))) ?>" 
               class="px-3.5 py-2 rounded-lg transition flex items-center gap-1.5 <?= ($targetType === 'teachers') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-gray-600 hover:text-gray-900' ?>">
                <i class="ri-user-star-line text-sm"></i> Guru / Pengajar
            </a>
            <a href="<?= url('/smart-tap/reports?' . http_build_query(array_merge($_GET, ['target_type' => 'students']))) ?>" 
               class="px-3.5 py-2 rounded-lg transition flex items-center gap-1.5 <?= ($targetType === 'students') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-gray-600 hover:text-gray-900' ?>">
                <i class="ri-user-smile-line text-sm"></i> Santri
            </a>
        </div>
    </div>

    <!-- Filter Bar (1 Baris Bersih) -->
    <div class="bg-white p-3 sm:p-3.5 rounded-xl shadow-xs border border-gray-100 print:hidden">
        <form method="GET" action="<?= url('/smart-tap/reports') ?>" class="flex flex-col md:flex-row md:items-center gap-2.5">
            <input type="hidden" name="category" value="<?= htmlspecialchars($category ?? 'sholat') ?>">
            <input type="hidden" name="target_type" value="<?= htmlspecialchars($targetType ?? 'teachers') ?>">

            <!-- Periode Tanggal -->
            <div class="flex items-center gap-1.5 bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1.5 focus-within:ring-2 focus-within:ring-indigo-500">
                <span class="text-xs font-semibold text-gray-500 flex items-center gap-1 shrink-0">
                    <i class="ri-calendar-2-line text-indigo-500"></i> Periode:
                </span>
                <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" class="bg-transparent text-xs text-gray-800 border-none p-0 focus:ring-0 focus:outline-none">
                <span class="text-xs text-gray-400 font-medium">s/d</span>
                <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" class="bg-transparent text-xs text-gray-800 border-none p-0 focus:ring-0 focus:outline-none">
            </div>

            <!-- Event / Waktu Spesifik di Dalam Kategori -->
            <div class="w-full md:flex-1">
                <?php
                // Filter daftar event hanya yang relevan untuk target terpilih dan kategori aktif
                $relevantEvents = array_filter($events, fn($e) => in_array($e['target_type'] ?? 'all', ['all', $targetType]));
                if (!empty($category)) {
                    $categoryEvents = array_filter($relevantEvents, fn($e) => ($e['category'] ?? '') === $category);
                } else {
                    $categoryEvents = $relevantEvents;
                }
                $currentFilterEvent = $filterEvent ?? ($eventId ?? '');
                ?>
                <select name="event_id" onchange="this.form.submit()" class="w-full text-xs font-medium text-gray-700 rounded-lg border border-gray-200 bg-gray-50 py-1.5 px-2.5 focus:bg-white focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="cat:<?= htmlspecialchars($category ?? 'sholat') ?>">
                        Semua <?= $category === 'sholat' ? 'Waktu Sholat (Subuh s/d Isya)' : ($category === 'office' ? 'Kegiatan KMI / Kantor' : 'Kegiatan Insidentil') ?> (<?= $targetType === 'teachers' ? 'Guru' : 'Santri' ?>)
                    </option>

                    <?php if (!empty($categoryEvents)): ?>
                        <?php foreach ($categoryEvents as $ev): ?>
                            <option value="<?= $ev['id'] ?>" <?= (string)$currentFilterEvent === (string)$ev['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ev['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <!-- Tombol Terapkan & Reset -->
            <div class="flex items-center gap-1.5 shrink-0 md:ml-auto">
                <button type="submit" class="inline-flex items-center gap-1 px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg shadow-xs transition">
                    <i class="ri-filter-3-line"></i> Terapkan
                </button>
                <a href="<?= url('/smart-tap/reports?category=' . urlencode($category ?? 'sholat') . '&target_type=' . urlencode($targetType ?? 'students')) ?>" title="Reset Filter" class="inline-flex items-center px-2.5 py-1.5 text-xs font-semibold text-gray-600 hover:text-gray-900 bg-gray-100 hover:bg-gray-200 rounded-lg transition">
                    <i class="ri-refresh-line"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- KPI Summary Cards (Berdasarkan Kategori Aktif) -->
    <?php if ($category === 'sholat' || empty($category)): ?>
    <!-- 6 Kartu Evaluasi Sholat 5-Tingkat (Standar Tengah = 3 Good, Izin Opsi A Proporsional) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3">
        <!-- 1. Rata-Rata Skor Sholat -->
        <div class="bg-gradient-to-br from-indigo-600 to-indigo-800 text-white p-3.5 rounded-xl shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-indigo-100 uppercase tracking-wide">Rata-Rata Skor</span>
                <span class="w-7 h-7 rounded-lg bg-white/20 flex items-center justify-center text-sm">
                    <i class="ri-scales-3-line"></i>
                </span>
            </div>
            <div class="mt-2">
                <div class="text-2xl sm:text-3xl font-black"><?= number_format($summary['avg_sholat_score'] ?? 0, 2) ?> <span class="text-xs font-normal text-indigo-200">/ 5.0</span></div>
                <div class="text-[10px] text-indigo-200 mt-0.5 font-medium">Standar Tengah: 3.0 (Good)</div>
            </div>
        </div>

        <!-- 2. Excellent (5) -->
        <div class="bg-white p-3.5 rounded-xl shadow-xs border border-gray-100 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-gray-700 uppercase tracking-wide">Excellent</span>
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center text-xs font-bold font-mono">5</span>
            </div>
            <div class="mt-2">
                <div class="text-xl sm:text-2xl font-black text-gray-900"><?= $summary['count_sholat_grades']['excellent'] ?? 0 ?> <span class="text-xs font-normal text-gray-400">orang</span></div>
                <div class="text-[10px] text-gray-400 mt-0.5">Skor 4.50 – 5.00</div>
            </div>
        </div>

        <!-- 3. Very Good (4) -->
        <div class="bg-white p-3.5 rounded-xl shadow-xs border border-gray-100 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-gray-700 uppercase tracking-wide">Very Good</span>
                <span class="w-7 h-7 rounded-lg bg-teal-50 text-teal-700 flex items-center justify-center text-xs font-bold font-mono">4</span>
            </div>
            <div class="mt-2">
                <div class="text-xl sm:text-2xl font-black text-gray-900"><?= $summary['count_sholat_grades']['very_good'] ?? 0 ?> <span class="text-xs font-normal text-gray-400">orang</span></div>
                <div class="text-[10px] text-gray-400 mt-0.5">Skor 3.50 – 4.49</div>
            </div>
        </div>

        <!-- 4. Good (3) - Standar Tengah -->
        <div class="bg-white p-3.5 rounded-xl shadow-xs border border-blue-200 bg-blue-50/20 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-blue-900 uppercase tracking-wide">Good (Standar)</span>
                <span class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center text-xs font-bold font-mono">3</span>
            </div>
            <div class="mt-2">
                <div class="text-xl sm:text-2xl font-black text-blue-900"><?= $summary['count_sholat_grades']['good'] ?? 0 ?> <span class="text-xs font-normal text-gray-400">orang</span></div>
                <div class="text-[10px] text-blue-700 font-medium mt-0.5">Skor 2.50 – 3.49</div>
            </div>
        </div>

        <!-- 5. Fair (2) -->
        <div class="bg-white p-3.5 rounded-xl shadow-xs border border-gray-100 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-gray-700 uppercase tracking-wide">Fair</span>
                <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center text-xs font-bold font-mono">2</span>
            </div>
            <div class="mt-2">
                <div class="text-xl sm:text-2xl font-black text-gray-900"><?= $summary['count_sholat_grades']['fair'] ?? 0 ?> <span class="text-xs font-normal text-gray-400">orang</span></div>
                <div class="text-[10px] text-gray-400 mt-0.5">Skor 1.50 – 2.49</div>
            </div>
        </div>

        <!-- 6. Poor / Very Poor (0-1) -->
        <div class="bg-white p-3.5 rounded-xl shadow-xs border border-gray-100 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-gray-700 uppercase tracking-wide">Kurang</span>
                <span class="w-7 h-7 rounded-lg bg-rose-50 text-rose-700 flex items-center justify-center text-xs font-bold font-mono">&lt;2</span>
            </div>
            <div class="mt-2">
                <?php $totalPoor = ($summary['count_sholat_grades']['poor'] ?? 0) + ($summary['count_sholat_grades']['very_poor'] ?? 0); ?>
                <div class="text-xl sm:text-2xl font-black text-rose-600"><?= $totalPoor ?> <span class="text-xs font-normal text-gray-400">orang</span></div>
                <div class="text-[10px] text-rose-600 mt-0.5">Skor &lt; 1.50</div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <!-- KPI Summary Standar (KMI / Insidentil) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3">
        <!-- 1. Total Sesi Wajib -->
        <div class="bg-white p-3.5 rounded-xl shadow-xs border border-gray-100 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Total Beban</span>
                <span class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm">
                    <i class="ri-calendar-check-line"></i>
                </span>
            </div>
            <div class="mt-2">
                <div class="text-xl sm:text-2xl font-black text-gray-900"><?= number_format($summary['sum_kewajiban_all'] ?? 0) ?></div>
                <div class="text-[10px] text-gray-400 mt-0.5"><?= $summary['total_sesi_terselenggara'] ?? 0 ?> sesi &bull; <?= $summary['total_target'] ?? count($recap) ?> peserta</div>
            </div>
        </div>

        <!-- 2. Realisasi Hadir -->
        <div class="bg-white p-3.5 rounded-xl shadow-xs border border-gray-100 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Total Hadir</span>
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm">
                    <i class="ri-user-received-2-line"></i>
                </span>
            </div>
            <div class="mt-2">
                <div class="text-xl sm:text-2xl font-black text-emerald-600"><?= number_format($summary['sum_hadir_all'] ?? 0) ?></div>
                <div class="text-[10px] text-emerald-700 font-semibold mt-0.5"><?= $summary['percent_presence_aggregate'] ?? 0 ?>% Kehadiran</div>
            </div>
        </div>

        <!-- 3. Tepat Waktu -->
        <div class="bg-white p-3.5 rounded-xl shadow-xs border border-gray-100 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Tepat Waktu</span>
                <span class="w-7 h-7 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center text-sm">
                    <i class="ri-checkbox-circle-line"></i>
                </span>
            </div>
            <div class="mt-2">
                <div class="text-xl sm:text-2xl font-black text-teal-600"><?= number_format($summary['sum_ontime_all'] ?? 0) ?></div>
                <?php 
                $pctTepatAgg = ($summary['sum_hadir_all'] ?? 0) > 0 ? round((($summary['sum_ontime_all'] ?? 0) / $summary['sum_hadir_all']) * 100, 1) : 0;
                ?>
                <div class="text-[10px] text-teal-700 font-medium mt-0.5"><?= $pctTepatAgg ?>% dari hadir</div>
            </div>
        </div>

        <!-- 4. Terlambat -->
        <div class="bg-white p-3.5 rounded-xl shadow-xs border border-gray-100 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Terlambat</span>
                <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm">
                    <i class="ri-time-line"></i>
                </span>
            </div>
            <div class="mt-2">
                <div class="text-xl sm:text-2xl font-black text-amber-600"><?= number_format($summary['sum_late_all'] ?? 0) ?></div>
                <?php 
                $pctTelatAgg = ($summary['sum_hadir_all'] ?? 0) > 0 ? round((($summary['sum_late_all'] ?? 0) / $summary['sum_hadir_all']) * 100, 1) : 0;
                ?>
                <div class="text-[10px] text-amber-700 font-medium mt-0.5"><?= $pctTelatAgg ?>% dari hadir</div>
            </div>
        </div>

        <!-- 5. Izin / Sakit -->
        <div class="bg-white p-3.5 rounded-xl shadow-xs border border-gray-100 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Izin / Sakit</span>
                <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm">
                    <i class="ri-survey-line"></i>
                </span>
            </div>
            <div class="mt-2">
                <div class="text-xl sm:text-2xl font-black text-blue-600"><?= number_format($summary['sum_izin_all'] ?? 0) ?></div>
                <div class="text-[10px] text-blue-700 font-medium mt-0.5"><?= $summary['total_peserta_izin'] ?? 0 ?> orang berizin</div>
            </div>
        </div>

        <!-- 6. Tidak Hadir (Alpa) -->
        <div class="bg-white p-3.5 rounded-xl shadow-xs border border-gray-100 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Tidak Hadir</span>
                <span class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-sm">
                    <i class="ri-close-circle-line"></i>
                </span>
            </div>
            <div class="mt-2">
                <div class="text-xl sm:text-2xl font-black text-rose-600"><?= number_format($summary['sum_alpa_all'] ?? 0) ?></div>
                <div class="text-[10px] text-rose-700 font-medium mt-0.5"><?= $summary['total_peserta_alpa'] ?? 0 ?> orang alpa</div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Data Table Container (Sleek, Lega, Bersih Tanpa Redundansi) -->
    <div class="bg-white rounded-xl shadow-xs border border-gray-100 overflow-hidden">
        
        <!-- Table Toolbar & Tabs Ringkas -->
        <div class="p-3 sm:p-4 border-b border-gray-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                    Data Kehadiran <?= ($category === 'sholat' || empty($category)) ? 'Sholat 5 Waktu' : ($category === 'office' ? 'KMI / Kantor' : 'Insidentil') ?>
                    <span class="text-xs font-normal text-gray-400 font-mono">(<span id="visibleCount"><?= count($recap) ?></span>)</span>
                </h3>
                <span class="text-xs text-gray-300">&bull;</span>
                <span class="text-xs text-gray-500">
                    Periode <?= date('d M Y', strtotime($startDate)) ?> – <?= date('d M Y', strtotime($endDate)) ?>
                </span>
            </div>

            <!-- Quick Filter Tabs & Search -->
            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 print:hidden">
                <div class="relative w-full sm:w-56">
                    <i class="ri-search-line absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text" id="tableSearch" placeholder="Cari nama / NIS / NIP..." class="w-full pl-8 pr-3 py-1 text-xs rounded-lg border border-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <?php if ($category === 'sholat' || empty($category)): ?>
                <!-- Quick Filter Sholat 5 Tingkat & Izin -->
                <div class="inline-flex p-0.5 bg-gray-100 rounded-lg text-xs font-medium text-gray-600 overflow-x-auto max-w-full">
                    <button type="button" onclick="filterStatus('all')" id="tab-all" class="status-tab px-2.5 py-1 rounded-md bg-white text-gray-900 font-bold shadow-2xs transition whitespace-nowrap">
                        Semua
                    </button>
                    <button type="button" onclick="filterStatus('excellent')" id="tab-excellent" class="status-tab px-2.5 py-1 rounded-md text-emerald-700 hover:text-emerald-900 transition whitespace-nowrap">
                        Excellent (<?= $summary['count_sholat_grades']['excellent'] ?? 0 ?>)
                    </button>
                    <button type="button" onclick="filterStatus('very_good')" id="tab-very_good" class="status-tab px-2.5 py-1 rounded-md text-teal-700 hover:text-teal-900 transition whitespace-nowrap">
                        Very Good (<?= $summary['count_sholat_grades']['very_good'] ?? 0 ?>)
                    </button>
                    <button type="button" onclick="filterStatus('good')" id="tab-good" class="status-tab px-2.5 py-1 rounded-md text-blue-700 hover:text-blue-900 transition whitespace-nowrap">
                        Good (<?= $summary['count_sholat_grades']['good'] ?? 0 ?>)
                    </button>
                    <button type="button" onclick="filterStatus('fair')" id="tab-fair" class="status-tab px-2.5 py-1 rounded-md text-amber-700 hover:text-amber-900 transition whitespace-nowrap">
                        Fair (<?= $summary['count_sholat_grades']['fair'] ?? 0 ?>)
                    </button>
                    <button type="button" onclick="filterStatus('poor')" id="tab-poor" class="status-tab px-2.5 py-1 rounded-md text-rose-700 hover:text-rose-900 transition whitespace-nowrap">
                        Kurang (<?= ($summary['count_sholat_grades']['poor'] ?? 0) + ($summary['count_sholat_grades']['very_poor'] ?? 0) ?>)
                    </button>
                    <button type="button" onclick="filterStatus('permission')" id="tab-permission" class="status-tab px-2.5 py-1 rounded-md text-blue-700 hover:text-blue-900 transition whitespace-nowrap">
                        Izin Sah (<?= $summary['total_peserta_izin'] ?? 0 ?>)
                    </button>
                </div>
                <?php else: ?>
                <!-- Quick Filter Standar (KMI / Insidentil) -->
                <div class="inline-flex p-0.5 bg-gray-100 rounded-lg text-xs font-medium text-gray-600">
                    <button type="button" onclick="filterStatus('all')" id="tab-all" class="status-tab px-2.5 py-1 rounded-md bg-white text-gray-900 font-bold shadow-2xs transition">
                        Semua
                    </button>
                    <button type="button" onclick="filterStatus('disiplin')" id="tab-disiplin" class="status-tab px-2.5 py-1 rounded-md text-gray-600 hover:text-gray-900 transition">
                        Tertib (<?= $summary['total_peserta_disiplin'] ?? 0 ?>)
                    </button>
                    <button type="button" onclick="filterStatus('warning')" id="tab-warning" class="status-tab px-2.5 py-1 rounded-md text-gray-600 hover:text-gray-900 transition">
                        Perhatian (<?= $summary['total_peserta_warning'] ?? 0 ?>)
                    </button>
                    <button type="button" onclick="filterStatus('late')" id="tab-late" class="status-tab px-2.5 py-1 rounded-md text-gray-600 hover:text-gray-900 transition">
                        Telat (<?= $summary['total_peserta_late'] ?? 0 ?>)
                    </button>
                    <button type="button" onclick="filterStatus('alpa')" id="tab-alpa" class="status-tab px-2.5 py-1 rounded-md text-gray-600 hover:text-gray-900 transition">
                        Alpa (<?= $summary['total_peserta_alpa'] ?? 0 ?>)
                    </button>
                    <button type="button" onclick="filterStatus('permission')" id="tab-permission" class="status-tab px-2.5 py-1 rounded-md text-gray-600 hover:text-gray-900 transition">
                        Izin (<?= $summary['total_peserta_izin'] ?? 0 ?>)
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php $isSholatMode = ($category === 'sholat' || empty($category)); ?>

        <!-- Tabel Bersih -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="recapTable">
                <thead>
                    <?php if ($isSholatMode): ?>
                    <!-- Header Khusus Sholat 5 Waktu (Dengan Skor Skala 0-5 & Opsi A Izin Sah Dikeluarkan) -->
                    <tr class="bg-gray-50/70 text-[11px] font-bold text-gray-500 uppercase tracking-wider border-b border-gray-100 select-none">
                        <th class="py-3 px-3 text-center w-10 cursor-pointer hover:bg-gray-100" onclick="sortTable(0, 'int')">
                            No <i class="ri-arrow-up-down-line text-[10px] text-gray-400"></i>
                        </th>
                        <th class="py-3 px-3 cursor-pointer hover:bg-gray-100 min-w-[200px]" onclick="sortTable(1, 'str')">
                            Nama Lengkap &amp; NIP/NIS <i class="ri-arrow-up-down-line text-[10px] text-gray-400"></i>
                        </th>
                        <th class="py-3 px-3 cursor-pointer hover:bg-gray-100" onclick="sortTable(2, 'str')">
                            <?= $targetType === 'students' ? 'Kelas' : 'Status / Tugas' ?> <i class="ri-arrow-up-down-line text-[10px] text-gray-400"></i>
                        </th>
                        <th class="py-3 px-3 text-center cursor-pointer hover:bg-gray-100 text-gray-600" onclick="sortTable(3, 'int')" title="Total sesi sholat terjadwal (5x sehari)">
                            Kewajiban <i class="ri-arrow-up-down-line text-[10px] text-gray-400"></i>
                        </th>
                        <th class="py-3 px-3 text-center cursor-pointer hover:bg-gray-100 text-blue-700" onclick="sortTable(4, 'int')" title="Izin sah / sakit / dispensasi yang mengurangi pembagi (Opsi A)">
                            Izin Sah <i class="ri-arrow-up-down-line text-[10px] text-blue-400"></i>
                        </th>
                        <th class="py-3 px-3 text-center cursor-pointer hover:bg-gray-100 text-indigo-900" onclick="sortTable(5, 'int')" title="Kewajiban efektif (Kewajiban - Izin Sah)">
                            Wajib Efektif <i class="ri-arrow-up-down-line text-[10px] text-indigo-400"></i>
                        </th>
                        <th class="py-3 px-3 text-center cursor-pointer hover:bg-gray-100 text-emerald-800" onclick="sortTable(6, 'int')" title="Total kehadiran sholat aktual">
                            Hadir <i class="ri-arrow-up-down-line text-[10px] text-emerald-400"></i>
                        </th>
                        <th class="py-3 px-3 text-center cursor-pointer hover:bg-gray-100 text-rose-700" onclick="sortTable(7, 'int')" title="Tidak sholat tanpa keterangan">
                            Alpa <i class="ri-arrow-up-down-line text-[10px] text-rose-400"></i>
                        </th>
                        <th class="py-3 px-3 text-center cursor-pointer hover:bg-gray-100 text-indigo-700 w-24" onclick="sortTable(8, 'float')" title="Skor Sholat (Skala 0 - 5)">
                            Skor (0-5) <i class="ri-arrow-up-down-line text-[10px] text-indigo-400"></i>
                        </th>
                        <th class="py-3 px-3 text-center cursor-pointer hover:bg-gray-100 min-w-[120px]" onclick="sortTable(9, 'str')" title="Predikat Sholat Berdasarkan Standar Pondok">
                            Predikat <i class="ri-arrow-up-down-line text-[10px] text-gray-400"></i>
                        </th>
                    </tr>
                    <?php else: ?>
                    <!-- Header Standar (KMI / Insidentil) -->
                    <tr class="bg-gray-50/70 text-[11px] font-bold text-gray-500 uppercase tracking-wider border-b border-gray-100 select-none">
                        <th class="py-3 px-3 text-center w-10 cursor-pointer hover:bg-gray-100" onclick="sortTable(0, 'int')">
                            No <i class="ri-arrow-up-down-line text-[10px] text-gray-400"></i>
                        </th>
                        <th class="py-3 px-3 cursor-pointer hover:bg-gray-100 min-w-[200px]" onclick="sortTable(1, 'str')">
                            Nama Lengkap &amp; NIP/NIS <i class="ri-arrow-up-down-line text-[10px] text-gray-400"></i>
                        </th>
                        <th class="py-3 px-3 cursor-pointer hover:bg-gray-100" onclick="sortTable(2, 'str')">
                            <?= $targetType === 'students' ? 'Kelas' : 'Status / Tugas' ?> <i class="ri-arrow-up-down-line text-[10px] text-gray-400"></i>
                        </th>
                        <th class="py-3 px-3 text-center cursor-pointer hover:bg-gray-100 text-indigo-900" onclick="sortTable(3, 'int')" title="Total sesi wajib">
                            Kewajiban <i class="ri-arrow-up-down-line text-[10px] text-indigo-400"></i>
                        </th>
                        <th class="py-3 px-3 text-center cursor-pointer hover:bg-gray-100 text-emerald-800" onclick="sortTable(4, 'int')" title="Total kehadiran aktual">
                            Hadir <i class="ri-arrow-up-down-line text-[10px] text-gray-400"></i>
                        </th>
                        <th class="py-3 px-3 text-center cursor-pointer hover:bg-gray-100" onclick="sortTable(5, 'int')" title="Jumlah sesi alpa atau izin">
                            Alpa / Izin <i class="ri-arrow-up-down-line text-[10px] text-gray-400"></i>
                        </th>
                        <th class="py-3 px-3 text-center cursor-pointer hover:bg-gray-100 w-28" onclick="sortTable(6, 'float')" title="Persentase kehadiran fisik">
                            % Hadir <i class="ri-arrow-up-down-line text-[10px] text-gray-400"></i>
                        </th>
                        <th class="py-3 px-3 text-center cursor-pointer hover:bg-gray-100" onclick="sortTable(7, 'str')">
                            Status <i class="ri-arrow-up-down-line text-[10px] text-gray-400"></i>
                        </th>
                    </tr>
                    <?php endif; ?>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    <?php if (empty($recap)): ?>
                        <tr>
                            <td colspan="<?= $isSholatMode ? 10 : 8 ?>" class="text-center py-10 text-gray-400">
                                <i class="ri-inbox-line text-2xl mb-1 block"></i>
                                Tidak ada data santri atau pengajar pada rentang tanggal atau filter ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $no = 1;
                        foreach ($recap as $row): 
                            $pKey = $row['participant_key'] ?? ($row['person_type'] . '_' . $row['person_id']);
                            $kewajiban = (int)($row['kewajiban'] ?? 0);
                            $wajibEfektif = (int)($row['wajib_efektif'] ?? $kewajiban);
                            $hadir = (int)($row['total_attendance'] ?? 0);
                            $tepat = (int)($row['count_on_time'] ?? 0);
                            $telat = (int)($row['count_late'] ?? 0);
                            $izin = (int)($row['count_permission'] ?? 0);
                            $alpa = (int)($row['count_alpa'] ?? 0);
                            $pctHadir = (float)($row['percent_presence'] ?? 0);
                            $pctKepatuhan = (float)($row['percent_compliance'] ?? 0);
                            $statusKey = $row['status_key'] ?? 'disiplin';
                            $statusLabel = $row['status_label'] ?? 'Tertib';
                            $permReasons = $row['permission_reasons'] ?? '';

                            // Data Sholat
                            $sholatScore = (float)($row['sholat_score'] ?? 0);
                            $sholatGradeKey = $row['sholat_grade_key'] ?? 'good';
                            $sholatGradeLabel = $row['sholat_grade_label'] ?? 'Good';
                            $sholatGradeColor = $row['sholat_grade_color'] ?? 'blue';

                            // Tag data-filter
                            $filterTags = [];
                            if ($kewajiban === 0) {
                                $filterTags[] = 'exempted';
                            }
                            if ($pctKepatuhan >= 85 && $kewajiban > 0) {
                                $filterTags[] = 'disiplin';
                            } else if ($kewajiban > 0) {
                                $filterTags[] = 'warning';
                            }
                            if ($telat > 0) {
                                $filterTags[] = 'late';
                            }
                            if ($alpa > 0) {
                                $filterTags[] = 'alpa';
                            }
                            if ($izin > 0) {
                                $filterTags[] = 'permission';
                            }
                            // Sholat Grade filter tags
                            $filterTags[] = $sholatGradeKey;
                            if ($sholatGradeKey === 'very_poor') {
                                $filterTags[] = 'poor'; // Grouped into poor button
                            }
                            $filterTagsStr = implode(' ', array_unique($filterTags));

                            // Initial avatar
                            $initial = strtoupper(mb_substr($row['name'] ?: 'U', 0, 1));
                        ?>
                            <tr class="recap-row hover:bg-indigo-50/20 transition group" data-filter="<?= $filterTagsStr ?>" data-search="<?= strtolower(htmlspecialchars(($row['name'] ?? '') . ' ' . ($row['identifier'] ?? '') . ' ' . ($row['subinfo'] ?? ''))) ?>">
                                <td class="py-2.5 px-3 text-xs font-mono text-gray-400 text-center row-num" data-val="<?= $no ?>"><?= $no++ ?></td>
                                
                                <!-- Nama Lengkap & NIP/NIS (KLIK LANGSUNG UNTUK LIHAT MODAL DETAIL) -->
                                <td class="py-2.5 px-3 cursor-pointer" onclick="openDetailModal('<?= $pKey ?>')" data-val="<?= htmlspecialchars($row['name'] ?? '') ?>" title="Klik untuk melihat rincian riwayat sesi">
                                    <div class="flex items-center gap-2.5">
                                        <img src="<?= url('/' . get_profile_picture_url($row['person_id'], $row['name'], $row['photo'] ?? null)) ?>" 
                                             alt="<?= htmlspecialchars($row['name'] ?: 'U') ?>" 
                                             class="w-7 h-7 rounded-full object-cover shrink-0 border border-gray-200 shadow-2xs group-hover:scale-105 transition-transform"
                                             onerror="this.src='<?= url('/avatar.php?name=' . urlencode($row['name'] ?: 'U')) ?>'">
                                        <div class="min-w-0">
                                            <div class="font-bold text-xs text-gray-900 group-hover:text-indigo-600 transition truncate">
                                                <?= htmlspecialchars($row['name'] ?: 'Tanpa Nama') ?>
                                            </div>
                                            <div class="text-[11px] text-gray-400 font-mono tracking-tight leading-none mt-0.5">
                                                <?= htmlspecialchars($row['identifier'] ?: '-') ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Peran / Kelas -->
                                <td class="py-2.5 px-3" data-val="<?= htmlspecialchars($row['subinfo'] ?? '') ?>">
                                    <span class="inline-block text-xs text-gray-600 font-medium">
                                        <?= htmlspecialchars($row['subinfo'] ?: '-') ?>
                                    </span>
                                </td>

                                <?php if ($isSholatMode): ?>
                                <!-- MODE SHOLAT 5 WAKTU -->
                                
                                <!-- Kewajiban Sesi Sholat -->
                                <td class="py-2.5 px-3 text-center" data-val="<?= $kewajiban ?>">
                                    <?php if ($kewajiban > 0): ?>
                                        <span class="text-xs font-bold text-gray-700 font-mono"><?= $kewajiban ?></span>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-300">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Izin Sah (Opsi A - Mengurangi Pembagi) -->
                                <td class="py-2.5 px-3 text-center" data-val="<?= $izin ?>">
                                    <?php if ($izin > 0): ?>
                                        <span class="text-xs font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-200" title="<?= htmlspecialchars($permReasons ?: 'Izin / Sakit') ?>">
                                            <?= $izin ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-300">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Wajib Efektif -->
                                <td class="py-2.5 px-3 text-center" data-val="<?= $wajibEfektif ?>">
                                    <?php if ($kewajiban > 0): ?>
                                        <span class="text-xs font-extrabold text-indigo-900 font-mono"><?= $wajibEfektif ?></span>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-300">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Hadir Aktual -->
                                <td class="py-2.5 px-3 text-center" data-val="<?= $hadir ?>">
                                    <?php if ($hadir > 0): ?>
                                        <div class="inline-flex items-baseline gap-1">
                                            <span class="text-xs font-extrabold text-emerald-700 font-mono"><?= $hadir ?></span>
                                            <?php if ($telat > 0): ?>
                                                <span class="text-[10px] text-amber-600 font-medium">(<?= $telat ?> telat)</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-300">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Alpa (Bolos Sholat) -->
                                <td class="py-2.5 px-3 text-center" data-val="<?= $alpa ?>">
                                    <?php if ($alpa > 0): ?>
                                        <span class="text-xs font-bold text-rose-700 bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200">
                                            <?= $alpa ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-300">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Skor Sholat (0 - 5.00) -->
                                <td class="py-2.5 px-3 text-center" data-val="<?= $sholatScore ?>">
                                    <?php if ($kewajiban > 0): ?>
                                        <div class="inline-flex items-baseline gap-0.5">
                                            <span class="text-xs font-black text-indigo-800 font-mono"><?= number_format($sholatScore, 2) ?></span>
                                            <span class="text-[10px] text-gray-400 font-medium">/5</span>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-300">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Predikat Sholat (Standar Pondok) -->
                                <td class="py-2.5 px-3 text-center" data-val="<?= htmlspecialchars($sholatGradeLabel) ?>">
                                    <?php if ($sholatGradeKey === 'excellent'): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Excellent
                                        </span>
                                    <?php elseif ($sholatGradeKey === 'very_good'): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-teal-50 text-teal-700 border border-teal-200">
                                            Very Good
                                        </span>
                                    <?php elseif ($sholatGradeKey === 'good'): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200" title="Standar Rata-rata 3x Sholat">
                                            Good
                                        </span>
                                    <?php elseif ($sholatGradeKey === 'fair'): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                            Fair
                                        </span>
                                    <?php elseif ($sholatGradeKey === 'poor'): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200">
                                            Poor
                                        </span>
                                    <?php elseif ($sholatGradeKey === 'very_poor'): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                            Very Poor
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-gray-50 text-gray-600 border border-gray-200">
                                            Bebas
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <?php else: ?>
                                <!-- MODE STANDAR (KMI / INSIDENTIL) -->
                                
                                <!-- Kewajiban -->
                                <td class="py-2.5 px-3 text-center" data-val="<?= $kewajiban ?>">
                                    <?php if ($kewajiban > 0): ?>
                                        <span class="text-xs font-bold text-gray-800 font-mono"><?= $kewajiban ?></span>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-300">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Realisasi Hadir -->
                                <td class="py-2.5 px-3 text-center" data-val="<?= $hadir ?>">
                                    <?php if ($hadir > 0): ?>
                                        <div class="inline-flex items-baseline gap-1">
                                            <span class="text-xs font-extrabold text-emerald-700 font-mono"><?= $hadir ?></span>
                                            <?php if ($telat > 0): ?>
                                                <span class="text-[10px] text-amber-600 font-medium">(<?= $telat ?> telat)</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-300">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Alpa / Izin -->
                                <td class="py-2.5 px-3 text-center" data-val="<?= $alpa * 100 + $izin ?>">
                                    <div class="inline-flex items-center gap-1.5 flex-wrap justify-center">
                                        <?php if ($alpa > 0): ?>
                                            <span class="text-xs font-semibold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-md border border-rose-100">
                                                <?= $alpa ?> alpa
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($izin > 0): ?>
                                            <span class="text-xs font-semibold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-100" title="<?= htmlspecialchars($permReasons ?: 'Dispensasi') ?>">
                                                <?= $izin ?> izin
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($alpa === 0 && $izin === 0): ?>
                                            <span class="text-xs text-gray-300">-</span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- % Kehadiran & Visual Mini Bar -->
                                <td class="py-2.5 px-3 text-center" data-val="<?= $pctHadir ?>">
                                    <?php if ($kewajiban > 0): ?>
                                        <div class="text-xs font-bold text-gray-700 mb-0.5 font-mono">
                                            <?= number_format($pctHadir, 1) ?>%
                                        </div>
                                        <div class="w-full bg-gray-100 rounded-full h-1 overflow-hidden">
                                            <div class="h-full rounded-full <?= $pctHadir >= 85 ? 'bg-emerald-500' : ($pctHadir >= 70 ? 'bg-amber-500' : 'bg-rose-500') ?>" style="width: <?= min(100, $pctHadir) ?>%"></div>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-300">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Status -->
                                <td class="py-2.5 px-3 text-center" data-val="<?= htmlspecialchars($statusLabel) ?>">
                                    <?php if ($statusKey === 'exempted'): ?>
                                        <span class="text-[11px] font-medium text-gray-500 bg-gray-100 px-2 py-0.5 rounded-md">
                                            Bebas Tugas
                                        </span>
                                    <?php elseif ($statusKey === 'perfect'): ?>
                                        <span class="text-[11px] font-bold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded-md border border-emerald-200">
                                            Sangat Tertib
                                        </span>
                                    <?php elseif ($statusKey === 'disiplin' || $statusKey === 'disiplin_late'): ?>
                                        <span class="text-[11px] font-semibold text-teal-800 bg-teal-50 px-2 py-0.5 rounded-md border border-teal-200">
                                            Tertib
                                        </span>
                                    <?php elseif ($statusKey === 'warning'): ?>
                                        <span class="text-[11px] font-semibold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200">
                                            Perlu Perhatian
                                        </span>
                                    <?php elseif ($statusKey === 'alpa_total'): ?>
                                        <span class="text-[11px] font-semibold text-gray-500 bg-gray-100 px-2 py-0.5 rounded-md border border-gray-200">
                                            Tidak Hadir
                                        </span>
                                    <?php else: ?>
                                        <span class="text-[11px] font-semibold text-rose-700 bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200">
                                            Kurang Tertib
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls & Info Bar -->
        <div id="paginationContainer" class="p-3 sm:p-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-gray-500 print:hidden">
            <div class="flex items-center gap-3">
                <span id="paginationInfo">Menampilkan 0 - 0 dari 0 data</span>
                <div class="flex items-center gap-1.5 border-l border-gray-200 pl-3">
                    <span class="text-gray-400">Tampilkan:</span>
                    <select id="pageSizeSelect" onchange="changePageSize(this.value)" class="py-1 px-2 text-xs border border-gray-200 rounded-md bg-gray-50 font-medium text-gray-700 focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="25" selected>25 per halaman</option>
                        <option value="50">50 per halaman</option>
                        <option value="100">100 per halaman</option>
                        <option value="-1">Tampilkan Semua</option>
                    </select>
                </div>
            </div>

            <!-- Page Buttons -->
            <div class="flex items-center gap-1" id="paginationNav">
                <!-- Rendered dynamically via JS -->
            </div>
        </div>
    </div>

</div>

<!-- Modal Pop-Up Detail Presensi & Evaluasi Peserta -->
<div id="modalParticipantDetail" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity" onclick="closeDetailModal()"></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 w-full sm:max-w-2xl border border-gray-100 flex flex-col max-h-[90vh]">
            
            <!-- Modal Header -->
            <div class="p-4 sm:p-5 border-b border-gray-100 flex items-start justify-between bg-gradient-to-r from-gray-50 via-white to-indigo-50/40">
                <div class="flex items-center gap-3">
                    <img id="modalAvatarImg" src="" alt="Avatar" class="w-10 h-10 rounded-xl object-cover shadow-xs border border-gray-200 shrink-0" onerror="this.src='<?= url('/avatar.php?name=U') ?>'">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-base font-bold text-gray-900" id="modalName">-</h3>
                            <span id="modalStatusBadge" class="text-[11px] font-bold px-2 py-0.5 rounded-md">-</span>
                        </div>
                        <div class="text-xs text-gray-500 mt-0.5 flex items-center gap-2 font-mono">
                            <span id="modalIdentifier">-</span>
                            <span>&bull;</span>
                            <span id="modalSubinfo" class="font-sans font-medium text-gray-600">-</span>
                        </div>
                    </div>
                </div>

                <button type="button" onclick="closeDetailModal()" class="w-7 h-7 rounded-lg bg-white hover:bg-gray-100 text-gray-400 hover:text-gray-700 flex items-center justify-center border border-gray-200 transition shrink-0">
                    <i class="ri-close-line text-base"></i>
                </button>
            </div>

            <!-- Modal Body (Scrollable) -->
            <div class="p-4 sm:p-5 overflow-y-auto space-y-4">
                <?php if ($isSholatMode): ?>
                <!-- KPI Breakdown Cards Mode Sholat (Termasuk Wajib Efektif Opsi A & Skor Sholat) -->
                <div class="grid grid-cols-2 sm:grid-cols-6 gap-2">
                    <div class="bg-gray-50 p-2.5 rounded-lg border border-gray-100 text-center">
                        <div class="text-[10px] font-semibold text-gray-500 uppercase">Kewajiban</div>
                        <div class="text-base sm:text-lg font-black text-gray-800 mt-0.5" id="modalKewajiban">0</div>
                    </div>
                    <div class="bg-blue-50/60 p-2.5 rounded-lg border border-blue-100 text-center">
                        <div class="text-[10px] font-semibold text-blue-700 uppercase" title="Izin sah / sakit dikeluarkan dari pembagi">Izin Sah</div>
                        <div class="text-base sm:text-lg font-black text-blue-700 mt-0.5" id="modalPermission">0</div>
                    </div>
                    <div class="bg-indigo-50/60 p-2.5 rounded-lg border border-indigo-100 text-center">
                        <div class="text-[10px] font-semibold text-indigo-700 uppercase" title="Kewajiban dikurangi Izin Sah">Wajib Efektif</div>
                        <div class="text-base sm:text-lg font-black text-indigo-900 mt-0.5" id="modalWajibEfektif">0</div>
                    </div>
                    <div class="bg-emerald-50/60 p-2.5 rounded-lg border border-emerald-100 text-center">
                        <div class="text-[10px] font-semibold text-emerald-700 uppercase">Hadir</div>
                        <div class="text-base sm:text-lg font-black text-emerald-700 mt-0.5" id="modalHadir">0</div>
                    </div>
                    <div class="bg-rose-50/60 p-2.5 rounded-lg border border-rose-100 text-center">
                        <div class="text-[10px] font-semibold text-rose-700 uppercase">Alpa</div>
                        <div class="text-base sm:text-lg font-black text-rose-700 mt-0.5" id="modalAlpa">0</div>
                    </div>
                    <div class="bg-purple-50/60 p-2.5 rounded-lg border border-purple-200 text-center">
                        <div class="text-[10px] font-bold text-purple-700 uppercase">Skor (0-5)</div>
                        <div class="text-base sm:text-lg font-black text-purple-900 mt-0.5" id="modalSholatScore">0.00</div>
                    </div>
                </div>
                <?php else: ?>
                <!-- KPI Breakdown Cards Standar -->
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                    <div class="bg-gray-50 p-2.5 rounded-lg border border-gray-100 text-center">
                        <div class="text-[10px] font-semibold text-gray-500 uppercase">Kewajiban</div>
                        <div class="text-lg font-black text-gray-900 mt-0.5" id="modalKewajiban">0</div>
                    </div>
                    <div class="bg-emerald-50/60 p-2.5 rounded-lg border border-emerald-100 text-center">
                        <div class="text-[10px] font-semibold text-emerald-700 uppercase">Tepat</div>
                        <div class="text-lg font-black text-emerald-700 mt-0.5" id="modalOnTime">0</div>
                    </div>
                    <div class="bg-amber-50/60 p-2.5 rounded-lg border border-amber-100 text-center">
                        <div class="text-[10px] font-semibold text-amber-700 uppercase">Telat</div>
                        <div class="text-lg font-black text-amber-700 mt-0.5" id="modalLate">0</div>
                    </div>
                    <div class="bg-blue-50/60 p-2.5 rounded-lg border border-blue-100 text-center">
                        <div class="text-[10px] font-semibold text-blue-700 uppercase">Izin</div>
                        <div class="text-lg font-black text-blue-700 mt-0.5" id="modalPermission">0</div>
                    </div>
                    <div class="bg-rose-50/60 p-2.5 rounded-lg border border-rose-100 text-center col-span-2 sm:col-span-1">
                        <div class="text-[10px] font-semibold text-rose-700 uppercase">Alpa</div>
                        <div class="text-lg font-black text-rose-700 mt-0.5" id="modalAlpa">0</div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Progress & Compliance Rate -->
                <div class="p-3 rounded-lg bg-gray-50 border border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="w-full sm:w-1/2">
                        <div class="flex justify-between text-xs font-bold text-gray-700 mb-1">
                            <span>Tingkat Kehadiran Fisik</span>
                            <span id="modalPresenceText">0%</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-1.5 overflow-hidden">
                            <div id="modalPresenceBar" class="h-full rounded-full bg-emerald-500 transition-all duration-300" style="width: 0%"></div>
                        </div>
                    </div>
                    <div class="w-full sm:w-1/2">
                        <div class="flex justify-between text-xs font-bold text-gray-700 mb-1">
                            <span>Tingkat Kepatuhan (Hadir + Izin)</span>
                            <span id="modalComplianceText">0%</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-1.5 overflow-hidden">
                            <div id="modalComplianceBar" class="h-full rounded-full bg-indigo-500 transition-all duration-300" style="width: 0%"></div>
                        </div>
                    </div>
                </div>

                <!-- Detail Riwayat Sesi Periode Ini -->
                <div>
                    <h4 class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-2 flex items-center justify-between">
                        <span class="flex items-center gap-1.5">
                            <i class="ri-history-line text-indigo-600"></i> Riwayat Presensi Per Sesi
                        </span>
                        <span id="modalSessionsCount" class="text-[11px] font-normal text-gray-400">0 sesi</span>
                    </h4>
                    <div class="border border-gray-100 rounded-lg overflow-hidden shadow-2xs">
                        <div class="max-h-60 overflow-y-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-gray-50 text-[10px] font-bold text-gray-500 uppercase sticky top-0 border-b border-gray-100 select-none">
                                    <tr>
                                        <th class="py-2 px-2.5 text-center w-8">No</th>
                                        <th class="py-2 px-2.5">Hari &amp; Tanggal</th>
                                        <th class="py-2 px-2.5">Kegiatan / Sesi</th>
                                        <th class="py-2 px-2.5 text-center">Waktu</th>
                                        <th class="py-2 px-2.5 text-center">Status</th>
                                        <th class="py-2 px-2.5">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody id="modalSessionsTbody" class="divide-y divide-gray-100">
                                    <!-- Populated via JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Modal Footer -->
            <div class="p-3 border-t border-gray-100 bg-gray-50 flex items-center justify-end">
                <button type="button" onclick="closeDetailModal()" class="px-3.5 py-1.5 bg-white hover:bg-gray-100 text-gray-700 text-xs font-bold rounded-lg border border-gray-200 transition">
                    Tutup
                </button>
            </div>

        </div>
    </div>
</div>

<script>
// Dictionary data lengkap peserta untuk pop-up modal
const participantDetails = <?= json_encode($modalDataMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

let currentFilterTag = 'all';
let currentSortCol = null;
let currentSortDir = 'asc';
let currentPage = 1;
let pageSize = 25;

// Open Participant Detail Modal
function openDetailModal(key) {
    const data = participantDetails[key];
    if (!data) return;

    // Header info & profile picture
    const avatarImg = document.getElementById('modalAvatarImg');
    if (avatarImg) {
        avatarImg.src = data.photo_url || `avatar.php?name=${encodeURIComponent(data.name || 'U')}`;
    }
    document.getElementById('modalName').innerText = data.name || 'Tanpa Nama';
    document.getElementById('modalIdentifier').innerText = data.identifier || '-';
    document.getElementById('modalSubinfo').innerText = data.subinfo || '-';

    // Status Badge & Predikat
    const badge = document.getElementById('modalStatusBadge');
    const isSholat = <?= $isSholatMode ? 'true' : 'false' ?>;

    if (isSholat) {
        const score = parseFloat(data.sholat_score || 0).toFixed(2);
        badge.innerText = (data.sholat_grade_label || 'Good') + ' • Skor ' + score + '/5';
        badge.className = 'text-xs font-semibold px-2.5 py-0.5 rounded-md border ';
        if (data.sholat_grade_color === 'emerald') {
            badge.className += 'bg-emerald-50 text-emerald-700 border-emerald-200';
        } else if (data.sholat_grade_color === 'teal') {
            badge.className += 'bg-teal-50 text-teal-700 border-teal-200';
        } else if (data.sholat_grade_color === 'blue') {
            badge.className += 'bg-blue-50 text-blue-700 border-blue-200';
        } else if (data.sholat_grade_color === 'amber') {
            badge.className += 'bg-amber-50 text-amber-700 border-amber-200';
        } else if (data.sholat_grade_color === 'orange') {
            badge.className += 'bg-orange-50 text-orange-700 border-orange-200';
        } else if (data.sholat_grade_color === 'rose') {
            badge.className += 'bg-rose-50 text-rose-700 border-rose-200';
        } else {
            badge.className += 'bg-gray-50 text-gray-700 border-gray-200';
        }
    } else {
        badge.innerText = data.status_label || 'Tertib';
        badge.className = 'text-xs font-semibold px-2.5 py-0.5 rounded-md border ';
        if (data.status_key === 'perfect') {
            badge.className += 'bg-emerald-50 text-emerald-700 border-emerald-200';
        } else if (data.status_key === 'disiplin' || data.status_key === 'disiplin_late') {
            badge.className += 'bg-teal-50 text-teal-700 border-teal-200';
        } else if (data.status_key === 'warning') {
            badge.className += 'bg-amber-50 text-amber-700 border-amber-200';
        } else if (data.status_key === 'exempted') {
            badge.className += 'bg-gray-50 text-gray-700 border-gray-200';
        } else {
            badge.className += 'bg-rose-50 text-rose-700 border-rose-200';
        }
    }

    // KPI Numbers
    const elKew = document.getElementById('modalKewajiban');
    if (elKew) elKew.innerText = data.kewajiban;
    const elTpt = document.getElementById('modalOnTime');
    if (elTpt) elTpt.innerText = data.count_on_time;
    const elTlt = document.getElementById('modalLate');
    if (elTlt) elTlt.innerText = data.count_late;
    const elIzn = document.getElementById('modalPermission');
    if (elIzn) elIzn.innerText = data.count_permission;
    const elAlp = document.getElementById('modalAlpa');
    if (elAlp) elAlp.innerText = data.count_alpa;

    // Elemen tambahan mode Sholat
    const elEff = document.getElementById('modalWajibEfektif');
    if (elEff) elEff.innerText = data.wajib_efektif !== undefined ? data.wajib_efektif : data.kewajiban;
    const elHdr = document.getElementById('modalHadir');
    if (elHdr) elHdr.innerText = data.total_attendance || 0;
    const elSkor = document.getElementById('modalSholatScore');
    if (elSkor) elSkor.innerText = parseFloat(data.sholat_score || 0).toFixed(2);

    // Progress Bars
    const pctPres = Math.min(100, Math.max(0, data.percent_presence));
    const pctComp = Math.min(100, Math.max(0, data.percent_compliance));
    document.getElementById('modalPresenceText').innerText = pctPres + '%';
    document.getElementById('modalPresenceBar').style.width = pctPres + '%';
    document.getElementById('modalComplianceText').innerText = pctComp + '%';
    document.getElementById('modalComplianceBar').style.width = pctComp + '%';

    // Sessions Table
    const tbody = document.getElementById('modalSessionsTbody');
    tbody.innerHTML = '';
    const sessions = data.sessions || [];
    document.getElementById('modalSessionsCount').innerText = sessions.length + ' sesi';

    if (sessions.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center py-6 text-gray-400">
                    Tidak ada sesi wajib yang terjadwal untuk peserta ini.
                </td>
            </tr>
        `;
    } else {
        sessions.forEach((s, idx) => {
            let statusPill = '';
            if (s.status === 'on_time') {
                statusPill = '<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-teal-50 text-teal-700 border border-teal-200">Tepat</span>';
            } else if (s.status === 'late') {
                statusPill = '<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Telat</span>';
            } else if (s.status === 'permission') {
                statusPill = '<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">Izin</span>';
            } else {
                statusPill = '<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Alpa</span>';
            }

            const tr = document.createElement('tr');
            tr.className = 'hover:bg-gray-50/80 transition';
            tr.innerHTML = `
                <td class="py-2 px-2.5 text-center text-gray-400 font-mono">${idx + 1}</td>
                <td class="py-2 px-2.5 font-medium text-gray-800">
                    <div>${s.day_name || '-'}</div>
                    <div class="text-[10px] text-gray-400 font-mono">${s.date_formatted || s.date}</div>
                </td>
                <td class="py-2 px-2.5 font-semibold text-gray-900">${s.event_name || '-'}</td>
                <td class="py-2 px-2.5 text-center font-mono text-gray-600">${s.tap_time !== '-' ? s.tap_time : '-'}</td>
                <td class="py-2 px-2.5 text-center">${statusPill}</td>
                <td class="py-2 px-2.5 text-gray-500 text-[11px]">${s.note || '-'}</td>
            `;
            tbody.appendChild(tr);
        });
    }

    const modal = document.getElementById('modalParticipantDetail');
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

// Close Modal
function closeDetailModal() {
    const modal = document.getElementById('modalParticipantDetail');
    modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}

// Close modal on Escape key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeDetailModal();
    }
});

// Filter by Status Tab (Konsisten tanpa perubahan warna liar)
function filterStatus(tag) {
    currentFilterTag = tag;

    document.querySelectorAll('.status-tab').forEach(tab => {
        tab.className = 'status-tab px-2.5 py-1 rounded-md text-gray-600 hover:text-gray-900 transition whitespace-nowrap';
    });
    const activeTab = document.getElementById('tab-' + tag);
    if (activeTab) {
        activeTab.className = 'status-tab px-2.5 py-1 rounded-md bg-white text-gray-900 font-bold shadow-2xs transition whitespace-nowrap';
    }

    currentPage = 1;
    applyTableFilters();
}

// Ubah ukuran halaman (pagination)
function changePageSize(val) {
    pageSize = parseInt(val, 10);
    currentPage = 1;
    applyTableFilters();
}

// Berpindah halaman
function goToPage(page) {
    currentPage = page;
    applyTableFilters();
    const tableEl = document.getElementById('recapTable');
    if (tableEl) {
        tableEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

// Search, Filter, and Pagination Application
function applyTableFilters() {
    const searchQuery = (document.getElementById('tableSearch')?.value || '').toLowerCase().trim();
    const rows = Array.from(document.querySelectorAll('.recap-row'));
    const matchedRows = [];

    rows.forEach(row => {
        const rowFilters = (row.getAttribute('data-filter') || '').split(' ');
        const rowSearch = row.getAttribute('data-search') || '';

        const matchesTag = (currentFilterTag === 'all') || rowFilters.includes(currentFilterTag);
        const matchesSearch = !searchQuery || rowSearch.includes(searchQuery);

        if (matchesTag && matchesSearch) {
            row.classList.add('is-matched');
            matchedRows.push(row);
        } else {
            row.classList.remove('is-matched');
            row.style.display = 'none';
        }
    });

    const totalMatched = matchedRows.length;
    const countElem = document.getElementById('visibleCount');
    if (countElem) {
        countElem.innerText = totalMatched;
    }

    // Pagination calculations
    const effectivePageSize = (pageSize === -1) ? totalMatched : pageSize;
    const totalPages = effectivePageSize > 0 ? Math.ceil(totalMatched / effectivePageSize) : 1;
    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;

    const startIndex = (currentPage - 1) * effectivePageSize;
    const endIndex = Math.min(startIndex + effectivePageSize, totalMatched);

    // Render paginated rows
    matchedRows.forEach((row, idx) => {
        const rowNum = idx + 1;
        const numCell = row.querySelector('.row-num');
        if (numCell) numCell.innerText = rowNum;

        if (pageSize === -1 || (idx >= startIndex && idx < endIndex)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });

    // Update Pagination Info
    const infoElem = document.getElementById('paginationInfo');
    if (infoElem) {
        if (totalMatched === 0) {
            infoElem.innerText = 'Tidak ada data yang cocok dengan filter';
        } else {
            infoElem.innerText = `Menampilkan ${startIndex + 1} - ${endIndex} dari ${totalMatched} data`;
        }
    }

    // Render Navigation Buttons
    renderPaginationButtons(totalPages);
}

// Render dynamic pagination buttons
function renderPaginationButtons(totalPages) {
    const nav = document.getElementById('paginationNav');
    if (!nav) return;

    if (totalPages <= 1) {
        nav.innerHTML = '';
        return;
    }

    let html = '';

    // Prev Button
    const prevDisabled = currentPage === 1;
    html += `<button type="button" onclick="goToPage(${currentPage - 1})" ${prevDisabled ? 'disabled' : ''} class="px-2.5 py-1 rounded-md border border-gray-200 text-xs font-medium ${prevDisabled ? 'text-gray-300 cursor-not-allowed bg-gray-50' : 'text-gray-700 bg-white hover:bg-gray-50'} transition">
        &laquo; Prev
    </button>`;

    // Page Numbers windowing (max 5 buttons)
    let startPage = Math.max(1, currentPage - 2);
    let endPage = Math.min(totalPages, startPage + 4);
    if (endPage - startPage < 4) {
        startPage = Math.max(1, endPage - 4);
    }

    if (startPage > 1) {
        html += `<button type="button" onclick="goToPage(1)" class="w-7 h-7 rounded-md border border-gray-200 text-xs font-medium text-gray-700 bg-white hover:bg-gray-50 transition">1</button>`;
        if (startPage > 2) {
            html += `<span class="px-1 text-gray-400">...</span>`;
        }
    }

    for (let p = startPage; p <= endPage; p++) {
        if (p === currentPage) {
            html += `<span class="w-7 h-7 rounded-md bg-indigo-600 text-white font-bold text-xs flex items-center justify-center shadow-xs">${p}</span>`;
        } else {
            html += `<button type="button" onclick="goToPage(${p})" class="w-7 h-7 rounded-md border border-gray-200 text-xs font-medium text-gray-700 bg-white hover:bg-gray-50 transition">${p}</button>`;
        }
    }

    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            html += `<span class="px-1 text-gray-400">...</span>`;
        }
        html += `<button type="button" onclick="goToPage(${totalPages})" class="w-7 h-7 rounded-md border border-gray-200 text-xs font-medium text-gray-700 bg-white hover:bg-gray-50 transition">${totalPages}</button>`;
    }

    // Next Button
    const nextDisabled = currentPage === totalPages;
    html += `<button type="button" onclick="goToPage(${currentPage + 1})" ${nextDisabled ? 'disabled' : ''} class="px-2.5 py-1 rounded-md border border-gray-200 text-xs font-medium ${nextDisabled ? 'text-gray-300 cursor-not-allowed bg-gray-50' : 'text-gray-700 bg-white hover:bg-gray-50'} transition">
        Next &raquo;
    </button>`;

    nav.innerHTML = html;
}

document.getElementById('tableSearch')?.addEventListener('input', () => {
    currentPage = 1;
    applyTableFilters();
});

// Interactive Table Column Sorter
function sortTable(columnIndex, type) {
    const table = document.getElementById('recapTable');
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('.recap-row'));
    if (!rows.length) return;

    if (currentSortCol === columnIndex) {
        currentSortDir = currentSortDir === 'asc' ? 'desc' : 'asc';
    } else {
        currentSortCol = columnIndex;
        currentSortDir = (type === 'str') ? 'asc' : 'desc';
    }

    rows.sort((a, b) => {
        const cellA = a.children[columnIndex];
        const cellB = b.children[columnIndex];
        let valA = cellA.getAttribute('data-val') ?? cellA.innerText.trim();
        let valB = cellB.getAttribute('data-val') ?? cellB.innerText.trim();

        if (type === 'int' || type === 'float') {
            valA = parseFloat(valA) || 0;
            valB = parseFloat(valB) || 0;
            return currentSortDir === 'asc' ? valA - valB : valB - valA;
        } else {
            valA = String(valA).toLowerCase();
            valB = String(valB).toLowerCase();
            return currentSortDir === 'asc' ? valA.localeCompare(valB) : valB.localeCompare(valA);
        }
    });

    rows.forEach(row => tbody.appendChild(row));
    applyTableFilters();
}

// Print Handler: Tampilkan seluruh baris cocok saat dialog cetak terbuka
window.addEventListener('beforeprint', () => {
    document.querySelectorAll('.recap-row.is-matched').forEach(row => {
        row.style.display = '';
    });
});
window.addEventListener('afterprint', () => {
    applyTableFilters();
});

// Inisialisasi pagination pertama kali
document.addEventListener('DOMContentLoaded', () => {
    applyTableFilters();
});
// Jalankan langsung jika DOM sudah siap
applyTableFilters();
</script>
</script>

<?php
renderFooter();
?>