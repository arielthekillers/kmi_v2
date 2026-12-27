<?php
renderHeader($title ?? 'Laporan Panitia Ujian');

$typeFullMap = [
    'UUPT' => 'ULANGAN UMUM PERTENGAHAN TAHUN',
    'UPT' => 'UJIAN PERTENGAHAN TAHUN',
    'UUAT' => 'ULANGAN UMUM AKHIR TAHUN',
    'UAT' => 'UJIAN AKHIR TAHUN',
    'USA' => 'UJIAN SISWA AKHIR'
];
$typeTitleMap = [
    'UUPT' => 'Ulangan Umum Pertengahan Tahun',
    'UPT' => 'Ujian Pertengahan Tahun',
    'UUAT' => 'Ulangan Umum Akhir Tahun',
    'UAT' => 'Ujian Akhir Tahun',
    'USA' => 'Ujian Siswa Akhir'
];

$sessionCode = strtoupper(trim($selectedSession['type'] ?? ''));
$sessionUpper = $typeFullMap[$sessionCode] ?? $sessionCode;
$sessionTitle = $typeTitleMap[$sessionCode] ?? $sessionCode;
$ayName = $activeAY['name'] ?? date('Y');
$aySlash = str_replace('-', '/', $ayName);

$fmtNum = function ($val) {
    if ($val === null) return '-';
    return number_format((float)$val, 2, ',', '.');
};
?>

<style>
.report-sheet {
    font-family: "Times New Roman", Times, Georgia, serif;
    color: #000;
    background: #fff;
}
.report-sheet table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.report-sheet th,
.report-sheet td {
    border: 1px solid #000;
    padding: 4px 8px;
}
.report-sheet th {
    font-weight: 700;
    text-align: center;
}
@media print {
    header, nav, footer, .no-print {
        display: none !important;
    }
    body {
        background: #fff !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    main {
        max-width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    .report-sheet {
        display: block !important;
        box-shadow: none !important;
        border: none !important;
        border-radius: 0 !important;
        padding: 10mm 12mm !important;
        margin: 0 !important;
        page-break-after: always;
    }
    .report-sheet:last-of-type {
        page-break-after: auto;
    }
}
</style>

<main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <!-- Control Bar -->
    <div class="no-print bg-white rounded-2xl border border-gray-200 shadow-sm p-5 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg sm:text-xl font-extrabold text-gray-900 flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i class="ri-file-chart-2-line text-lg"></i>
                    </span>
                    Laporan Panitia Ujian
                </h1>
                <p class="text-xs text-gray-500 mt-1">
                    Hanya menampilkan sesi ujian berstatus <strong>Aktif</strong> pada Tahun Ajaran <strong><?= htmlspecialchars($aySlash) ?></strong>.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <?php if (!empty($activeSessions)): ?>
                    <form method="GET" action="<?= url('/grades/panitia-report') ?>">
                        <select name="session_id" onchange="this.form.submit()"
                                class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold text-gray-800 focus:ring-2 focus:ring-indigo-500 outline-none">
                            <?php foreach ($activeSessions as $as): ?>
                                <option value="<?= (int)$as['id'] ?>" <?= ($selectedSession && $selectedSession['id'] == $as['id']) ? 'selected' : '' ?>>
                                    Sesi Aktif: <?= htmlspecialchars($as['type']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <button type="button" onclick="printAllPanitiaSheets()"
                            class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                        <i class="ri-printer-line text-sm"></i> Cetak / Save PDF (Semua Halaman)
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($report)): ?>
            <div class="flex flex-wrap gap-1.5 pt-2 border-t border-gray-100" id="sheet-filter-pills">
                <button type="button" onclick="filterPanitiaSheet('all', this)" class="sheet-pill px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-600 text-white transition">Semua (8 Bagian)</button>
                <button type="button" onclick="filterPanitiaSheet('sheet-1', this)" class="sheet-pill px-3 py-1.5 rounded-lg text-xs font-bold bg-gray-100 text-gray-700 hover:bg-gray-200 transition">1. Urutan Kelas</button>
                <button type="button" onclick="filterPanitiaSheet('sheet-2', this)" class="sheet-pill px-3 py-1.5 rounded-lg text-xs font-bold bg-gray-100 text-gray-700 hover:bg-gray-200 transition">2. Rekap Perkelas</button>
                <button type="button" onclick="filterPanitiaSheet('sheet-3', this)" class="sheet-pill px-3 py-1.5 rounded-lg text-xs font-bold bg-gray-100 text-gray-700 hover:bg-gray-200 transition">3. Kelas Putri</button>
                <button type="button" onclick="filterPanitiaSheet('sheet-4', this)" class="sheet-pill px-3 py-1.5 rounded-lg text-xs font-bold bg-gray-100 text-gray-700 hover:bg-gray-200 transition">4. Neraca Perbandingan</button>
                <button type="button" onclick="filterPanitiaSheet('sheet-5', this)" class="sheet-pill px-3 py-1.5 rounded-lg text-xs font-bold bg-gray-100 text-gray-700 hover:bg-gray-200 transition">5. Kelas Putra</button>
                <button type="button" onclick="filterPanitiaSheet('sheet-6', this)" class="sheet-pill px-3 py-1.5 rounded-lg text-xs font-bold bg-gray-100 text-gray-700 hover:bg-gray-200 transition">6. 3 Peraih Tertinggi</button>
                <button type="button" onclick="filterPanitiaSheet('sheet-7', this)" class="sheet-pill px-3 py-1.5 rounded-lg text-xs font-bold bg-gray-100 text-gray-700 hover:bg-gray-200 transition">7. Juara Kelas Putri</button>
                <button type="button" onclick="filterPanitiaSheet('sheet-8', this)" class="sheet-pill px-3 py-1.5 rounded-lg text-xs font-bold bg-gray-100 text-gray-700 hover:bg-gray-200 transition">8. Juara Kelas Putra</button>
            </div>
        <?php endif; ?>
    </div>

    <?php if (empty($activeSessions)): ?>
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-12 text-center">
            <i class="ri-calendar-close-line text-4xl text-gray-300 block mb-2"></i>
            <h3 class="text-sm font-bold text-gray-700">Belum Ada Sesi Ujian yang Aktif</h3>
            <p class="text-xs text-gray-400 mt-1">Aktifkan sesi ujian terlebih dahulu di menu <strong>Panitia Ujian</strong> agar laporan dapat ditampilkan.</p>
        </div>
    <?php elseif (empty($report) || empty($report['classes_ordered'])): ?>
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-12 text-center">
            <i class="ri-file-warning-line text-4xl text-amber-300 block mb-2"></i>
            <h3 class="text-sm font-bold text-gray-700">Belum Ada Nilai Ujian Berstatus Selesai</h3>
            <p class="text-xs text-gray-400 mt-1">Data laporan untuk sesi <strong><?= htmlspecialchars($sessionCode) ?></strong> akan muncul setelah ada mata pelajaran yang dikoreksi dengan status selesai.</p>
        </div>
    <?php else: ?>

        <!-- SHEET 1: URUTAN NILAI RATA-RATA PERKELAS -->
        <section id="sheet-1" class="report-sheet rounded-2xl border border-gray-200 shadow-sm p-6 sm:p-10">
            <div class="text-center font-bold uppercase leading-snug mb-5 text-sm">
                <div>URUTAN NILAI RATA-RATA PERKELAS</div>
                <div><?= htmlspecialchars($sessionUpper) ?> <?= htmlspecialchars($aySlash) ?> M</div>
                <div>KULIYYATU-L-MU'ALLIMIN AL-ISLAMIYYAH</div>
                <div>PONDOK PESANTREN DARUSSALAM BOGOR</div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 55px;">No.</th>
                        <th>KELAS</th>
                        <th style="width: 220px;">NILAI RATA-RATA</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['classes_desc'] as $i => $c): ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td class="text-center"><?= htmlspecialchars($c['short_name']) ?></td>
                            <td class="text-center font-bold"><?= $fmtNum($c['avg']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($report['highest_class'] && $report['lowest_class']): ?>
                <div class="mt-5 text-[13px] font-bold space-y-2 max-w-xl mx-auto">
                    <p>&gt; Kelas dengan nilai rata-rata tertinggi adalah <?= htmlspecialchars($report['highest_class']['short_name']) ?> dengan perolehan nilai rata-rata sebesar <?= $fmtNum($report['highest_class']['avg']) ?></p>
                    <p>&gt; Kelas dengan nilai rata-rata terendah adalah <?= htmlspecialchars($report['lowest_class']['short_name']) ?> dengan perolehan nilai rata-rata sebesar <?= $fmtNum($report['lowest_class']['avg']) ?></p>
                </div>
            <?php endif; ?>
        </section>

        <!-- SHEET 2: REKAPITULASI NILAI RATA-RATA PERKELAS -->
        <section id="sheet-2" class="report-sheet rounded-2xl border border-gray-200 shadow-sm p-6 sm:p-10">
            <div class="text-center font-bold uppercase leading-snug mb-5 text-sm">
                <div>REKAPITULASI NILAI RATA-RATA PERKELAS</div>
                <div><?= htmlspecialchars($sessionUpper) ?> <?= htmlspecialchars($aySlash) ?> M</div>
                <div>KULIYYATU-L-MU'ALLIMIN AL-ISLAMIYYAH</div>
                <div>PONDOK PESANTREN DARUSSALAM BOGOR</div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 55px;">No.</th>
                        <th>KELAS</th>
                        <th style="width: 220px;">NILAI RATA-RATA</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['classes_ordered'] as $i => $c): ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td class="text-center"><?= htmlspecialchars($c['short_name']) ?></td>
                            <td class="text-center font-bold"><?= $fmtNum($c['avg']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="2" class="text-center font-bold">RATA-RATA</td>
                        <td class="text-center font-bold"><?= $fmtNum($report['overall_avg']) ?></td>
                    </tr>
                </tbody>
            </table>
            <div class="mt-5 text-center font-bold text-[13px]">
                <div>Rata-rata <?= htmlspecialchars($sessionTitle) ?></div>
                <div>Pondok Pesantren Darussalam Tahun <?= htmlspecialchars($aySlash) ?> Adalah <?= $fmtNum($report['overall_avg']) ?></div>
            </div>
        </section>

        <!-- SHEET 3: REKAPITULASI NILAI RATA-RATA KELAS PUTRI -->
        <section id="sheet-3" class="report-sheet rounded-2xl border border-gray-200 shadow-sm p-6 sm:p-10">
            <div class="text-center font-bold uppercase leading-snug mb-4 text-sm">
                <div>REKAPITULASI NILAI RATA-RATA KELAS PUTRI</div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 55px;">No.</th>
                        <th>KELAS</th>
                        <th style="width: 180px;">NILAI RATA-RATA</th>
                        <th style="width: 120px;">RANKING</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['putri_classes'] as $i => $c): ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td class="text-center"><?= htmlspecialchars($c['short_name']) ?></td>
                            <td class="text-center"><?= $fmtNum($c['avg']) ?></td>
                            <td class="text-center"><?= $i + 1 ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="2" class="text-center font-bold">RATA-RATA KESELURUHAN</td>
                        <td colspan="2" class="text-center font-bold"><?= $fmtNum($report['putri_overall_avg']) ?></td>
                    </tr>
                </tbody>
            </table>
        </section>

        <!-- SHEET 4: NERACA PERBANDINGAN RATA-RATA SETIAP KELAS -->
        <section id="sheet-4" class="report-sheet rounded-2xl border border-gray-200 shadow-sm p-6 sm:p-10">
            <div class="text-center font-bold uppercase leading-snug mb-5 text-sm">
                <div>NERACA PERBANDINGAN RATA-RATA SETIAP KELAS</div>
                <div><?= htmlspecialchars($sessionUpper) ?> <?= $report['prev_year_name'] ? htmlspecialchars(str_replace('-', '/', $report['prev_year_name'])) . ' DENGAN ' : '' ?><?= htmlspecialchars($aySlash) ?></div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 45px;">No.</th>
                        <th>Kelas</th>
                        <th>Tahun <?= $report['prev_year_name'] ? htmlspecialchars(str_replace('-', '/', $report['prev_year_name'])) : 'Sebelumnya' ?></th>
                        <th>Tahun <?= htmlspecialchars($aySlash) ?></th>
                        <th>Selisih</th>
                        <th>Keterangan</th>
                        <th>Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['comparison_rows'] as $i => $row): ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td class="text-center"><?= htmlspecialchars($row['short_name']) ?></td>
                            <td class="text-center"><?= $fmtNum($row['prev_avg']) ?></td>
                            <td class="text-center"><?= $fmtNum($row['curr_avg']) ?></td>
                            <td class="text-center"><?= $fmtNum($row['diff']) ?></td>
                            <td class="text-center"><?= htmlspecialchars($row['status']) ?></td>
                            <td class="text-center"><?= $row['pct'] !== null ? $fmtNum($row['pct']) . '%' : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="font-bold">
                        <td colspan="2" class="text-center">Rata-rata Keseluruhan</td>
                        <td class="text-center"><?= $fmtNum($report['comp_prev_overall']) ?></td>
                        <td class="text-center"><?= $fmtNum($report['comp_curr_overall']) ?></td>
                        <td class="text-center"><?= $fmtNum($report['comp_diff_overall']) ?></td>
                        <td class="text-center">
                            <?php
                            if ($report['comp_diff_overall'] === null) echo '-';
                            elseif ($report['comp_diff_overall'] > 0) echo 'Naik';
                            elseif ($report['comp_diff_overall'] < 0) echo 'Turun';
                            else echo 'Tetap';
                            ?>
                        </td>
                        <td class="text-center"><?= $report['comp_pct_overall'] !== null ? $fmtNum($report['comp_pct_overall']) . '%' : '-' ?></td>
                    </tr>
                </tbody>
            </table>
            <?php if ($report['comp_pct_overall'] !== null):
                $trendText = $report['comp_diff_overall'] >= 0 ? 'kenaikan' : 'penurunan';
            ?>
                <p class="mt-4 text-center font-bold text-[13px]">
                    Perbandingan rata-rata dari keseluruhan kelas pada masa <?= htmlspecialchars(strtolower($sessionTitle)) ?> tahun <?= htmlspecialchars($aySlash) ?> mengalami <?= $trendText ?> sebesar <?= $fmtNum(abs($report['comp_pct_overall'])) ?>%
                </p>
            <?php endif; ?>
        </section>

        <!-- SHEET 5: REKAPITULASI NILAI RATA-RATA KELAS PUTRA -->
        <section id="sheet-5" class="report-sheet rounded-2xl border border-gray-200 shadow-sm p-6 sm:p-10">
            <div class="text-center font-bold uppercase leading-snug mb-4 text-sm">
                <div>REKAPITULASI NILAI RATA-RATA KELAS PUTRA</div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 55px;">No.</th>
                        <th>KELAS</th>
                        <th style="width: 180px;">NILAI RATA-RATA</th>
                        <th style="width: 120px;">RANKING</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['putra_classes'] as $i => $c): ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td class="text-center"><?= htmlspecialchars($c['short_name']) ?></td>
                            <td class="text-center"><?= $fmtNum($c['avg']) ?></td>
                            <td class="text-center"><?= $i + 1 ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="2" class="text-center font-bold">RATA-RATA KESELURUHAN</td>
                        <td colspan="2" class="text-center font-bold"><?= $fmtNum($report['putra_overall_avg']) ?></td>
                    </tr>
                </tbody>
            </table>
        </section>

        <!-- SHEET 6: 3 PERAIH NILAI TERTINGGI PUTRA & PUTRI -->
        <section id="sheet-6" class="report-sheet rounded-2xl border border-gray-200 shadow-sm p-6 sm:p-10 space-y-6">
            <div>
                <div class="text-center font-bold uppercase leading-snug mb-3 text-sm">
                    <div>3 PERAIH NILAI TERTINGGI PUTRA</div>
                    <div><?= htmlspecialchars($sessionUpper) ?> TAHUN AJARAN <?= htmlspecialchars($aySlash) ?></div>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 50px;">No.</th>
                            <th>Nama</th>
                            <th style="width: 90px;">Kelas</th>
                            <th style="width: 90px;">Peringkat</th>
                            <th style="width: 130px;">Nilai Rata-Rata</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report['top3_putra'] as $i => $st): ?>
                            <tr>
                                <td class="text-center"><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($st['nama']) ?></td>
                                <td class="text-center"><?= htmlspecialchars($st['kelas_short']) ?></td>
                                <td class="text-center"><?= $i + 1 ?></td>
                                <td class="text-center"><?= $fmtNum($st['avg']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div>
                <div class="text-center font-bold uppercase leading-snug mb-3 text-sm">
                    <div>3 PERAIH NILAI TERTINGGI PUTRI</div>
                    <div><?= htmlspecialchars($sessionUpper) ?> TAHUN AJARAN <?= htmlspecialchars($aySlash) ?></div>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 50px;">No.</th>
                            <th>Nama</th>
                            <th style="width: 90px;">Kelas</th>
                            <th style="width: 90px;">Peringkat</th>
                            <th style="width: 130px;">Nilai Rata-Rata</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report['top3_putri'] as $i => $st): ?>
                            <tr>
                                <td class="text-center"><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($st['nama']) ?></td>
                                <td class="text-center"><?= htmlspecialchars($st['kelas_short']) ?></td>
                                <td class="text-center"><?= $i + 1 ?></td>
                                <td class="text-center"><?= $fmtNum($st['avg']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- SHEET 7: PERAIH NILAI TERTINGGI PADA TIAP KELAS PUTRI -->
        <section id="sheet-7" class="report-sheet rounded-2xl border border-gray-200 shadow-sm p-6 sm:p-10">
            <div class="text-center font-bold uppercase leading-snug mb-4 text-sm">
                <div>PERAIH NILAI TERTINGGI PADA TIAP KELAS PUTRI</div>
                <div><?= htmlspecialchars($sessionUpper) ?> <?= htmlspecialchars($aySlash) ?></div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 45px;">No.</th>
                        <th style="width: 110px;">Tingkatan</th>
                        <th>Nama</th>
                        <th style="width: 80px;">Kelas</th>
                        <th style="width: 80px;">Peringkat</th>
                        <th style="width: 95px;">Rata-Rata</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['top_by_tingkatan_putri'] as $gIdx => $grp):
                        $rowCount = count($grp['students']);
                        foreach ($grp['students'] as $sIdx => $st):
                    ?>
                        <tr>
                            <?php if ($sIdx === 0): ?>
                                <td rowspan="<?= $rowCount ?>" class="text-center align-middle"><?= $gIdx + 1 ?></td>
                                <td rowspan="<?= $rowCount ?>" class="text-center align-middle"><?= htmlspecialchars($grp['tingkatan']) ?></td>
                            <?php endif; ?>
                            <td><?= htmlspecialchars($st['nama']) ?></td>
                            <td class="text-center"><?= htmlspecialchars($st['kelas_short']) ?></td>
                            <td class="text-center"><?= $sIdx + 1 ?></td>
                            <td class="text-center"><?= $fmtNum($st['avg']) ?></td>
                        </tr>
                    <?php endforeach; endforeach; ?>
                </tbody>
            </table>
        </section>

        <!-- SHEET 8: PERAIH NILAI TERTINGGI PADA TIAP KELAS PUTRA -->
        <section id="sheet-8" class="report-sheet rounded-2xl border border-gray-200 shadow-sm p-6 sm:p-10">
            <div class="text-center font-bold uppercase leading-snug mb-4 text-sm">
                <div>PERAIH NILAI TERTINGGI PADA TIAP KELAS PUTRA</div>
                <div><?= htmlspecialchars($sessionUpper) ?> <?= htmlspecialchars($aySlash) ?></div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 45px;">No.</th>
                        <th style="width: 110px;">Tingkatan</th>
                        <th>Nama</th>
                        <th style="width: 80px;">Kelas</th>
                        <th style="width: 80px;">Peringkat</th>
                        <th style="width: 95px;">Rata-Rata</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['top_by_tingkatan_putra'] as $gIdx => $grp):
                        $rowCount = count($grp['students']);
                        foreach ($grp['students'] as $sIdx => $st):
                    ?>
                        <tr>
                            <?php if ($sIdx === 0): ?>
                                <td rowspan="<?= $rowCount ?>" class="text-center align-middle"><?= $gIdx + 1 ?></td>
                                <td rowspan="<?= $rowCount ?>" class="text-center align-middle"><?= htmlspecialchars($grp['tingkatan']) ?></td>
                            <?php endif; ?>
                            <td><?= htmlspecialchars($st['nama']) ?></td>
                            <td class="text-center"><?= htmlspecialchars($st['kelas_short']) ?></td>
                            <td class="text-center"><?= $sIdx + 1 ?></td>
                            <td class="text-center"><?= $fmtNum($st['avg']) ?></td>
                        </tr>
                    <?php endforeach; endforeach; ?>
                </tbody>
            </table>
        </section>

    <?php endif; ?>
</main>

<script>
function filterPanitiaSheet(targetId, btn) {
    document.querySelectorAll('.sheet-pill').forEach(p => {
        p.classList.remove('bg-indigo-600', 'text-white');
        p.classList.add('bg-gray-100', 'text-gray-700');
    });
    if (btn) {
        btn.classList.remove('bg-gray-100', 'text-gray-700');
        btn.classList.add('bg-indigo-600', 'text-white');
    }

    document.querySelectorAll('.report-sheet').forEach(sec => {
        if (targetId === 'all' || sec.id === targetId) {
            sec.classList.remove('hidden');
        } else {
            sec.classList.add('hidden');
        }
    });
}

function printAllPanitiaSheets() {
    window.print();
}
</script>

<?php renderFooter(); ?>
