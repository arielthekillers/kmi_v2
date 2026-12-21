<?php
if (!function_exists('get_profile_picture_url')) {
    $profileHelperPath = dirname(__DIR__, 3) . '/helpers/profile_helper.php';
    if (file_exists($profileHelperPath)) {
        require_once $profileHelperPath;
    }
}
renderHeader("Smart Tap — Manajemen Perizinan & Dispensasi Guru");
$tab = $tab ?? 'permissions';
$eventMap = [];
if (!empty($events)) {
    foreach ($events as $ev) {
        $eventMap[$ev['id']] = $ev['name'];
    }
}
?>

<div class="py-4 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-4">

    <!-- Flash Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="ri-checkbox-circle-fill text-xl text-emerald-600"></i>
                <span class="text-sm font-semibold"><?= $_SESSION['success'] ?></span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 text-lg leading-none">&times;</button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="ri-error-warning-fill text-xl text-rose-600"></i>
                <span class="text-sm font-semibold"><?= $_SESSION['error'] ?></span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 text-lg leading-none">&times;</button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php
    $headerIcon = 'ri-hotel-bed-line';
    $headerBg = 'bg-indigo-100 text-indigo-700';
    $headerTitle = 'Perizinan Santri & Pengajar';
    $headerSubtitle = 'Catat santri dan guru yang sedang sakit di klinik atau izin keluar resmi agar otomatis terbebas dari Alpa pada jadwal Smart Tap.';

    if ($tab === 'exemptions') {
        $headerIcon = 'ri-shield-star-line';
        $headerBg = 'bg-amber-100 text-amber-700';
        $headerTitle = 'Guru Bebas Smart Tap';
        $headerSubtitle = 'Daftar guru senior & pimpinan pondok yang dibebaskan permanen dari seluruh kewajiban absensi smart tap agar tidak terhitung Alpa/Ghaib.';
    } elseif ($tab === 'waivers') {
        $headerIcon = 'ri-umbrella-line';
        $headerBg = 'bg-cyan-100 text-cyan-700';
        $headerTitle = 'Udzur & Libur Presensi Massal';
        $headerSubtitle = 'Buku jurnal pengecualian absensi berbasis tanggal. Bebaskan presensi saat hujan deras, perpulangan santri libur semester, atau agenda pondok agar tidak terhitung Alpa.';
    }
    ?>

    <!-- Master Header & Tab Card -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-xs border border-gray-100">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <!-- Left Info -->
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-xl <?= $headerBg ?> flex items-center justify-center text-xl flex-shrink-0 shadow-xs">
                    <i class="<?= $headerIcon ?>"></i>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-gray-900 tracking-tight">
                        <?= $headerTitle ?>
                    </h1>
                    <p class="text-xs text-gray-500 mt-0.5 max-w-2xl leading-relaxed">
                        <?= $headerSubtitle ?>
                    </p>
                </div>
            </div>

            <!-- Right Action Button -->
            <div class="flex items-center gap-2.5 self-start lg:self-center shrink-0">
                <?php if ($tab === 'exemptions'): ?>
                    <button onclick="openExemptionModal()" class="inline-flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-700 hover:to-amber-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-all">
                        <i class="ri-user-add-line text-sm"></i>
                        <span>Tetapkan Guru Bebas</span>
                    </button>
                <?php elseif ($tab === 'waivers'): ?>
                    <button onclick="openWaiverModal()" class="inline-flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-cyan-600 to-cyan-700 hover:from-cyan-700 hover:to-cyan-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-all">
                        <i class="ri-add-line text-sm"></i>
                        <span>Catat Udzur / Libur Baru</span>
                    </button>
                <?php else: ?>
                    <button onclick="openPermissionModal()" class="inline-flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-all">
                        <i class="ri-add-line text-sm"></i>
                        <span>Tambah Izin / Sakit</span>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Seamless Segmented Tabs -->
        <div class="mt-4 pt-3 border-t border-gray-100 flex items-center gap-2 overflow-x-auto pb-0.5">
            <a href="<?= url('/smart-tap/permissions?tab=permissions') ?>" 
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 whitespace-nowrap <?= $tab === 'permissions' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/60 shadow-xs' : 'text-gray-500 hover:text-gray-900 hover:bg-gray-50' ?>">
                <i class="ri-hotel-bed-line text-sm"></i>
                <span>Izin & Sakit Sementara</span>
                <span class="text-[10px] px-1.5 py-0.5 rounded-full font-bold <?= $tab === 'permissions' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-500' ?>">
                    <?= count($permissions) ?>
                </span>
            </a>
            
            <a href="<?= url('/smart-tap/permissions?tab=exemptions') ?>" 
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 whitespace-nowrap <?= $tab === 'exemptions' ? 'bg-amber-50 text-amber-800 border border-amber-200/80 shadow-xs' : 'text-gray-500 hover:text-gray-900 hover:bg-gray-50' ?>">
                <i class="ri-shield-star-line text-sm text-amber-500"></i>
                <span>Guru Bebas Smart Tap (Senior / Pengasuh)</span>
                <span class="text-[10px] px-1.5 py-0.5 rounded-full font-bold <?= $tab === 'exemptions' ? 'bg-amber-600 text-white' : 'bg-gray-100 text-gray-500' ?>">
                    <?= count($exemptions) ?>
                </span>
            </a>

            <a href="<?= url('/smart-tap/permissions?tab=waivers') ?>" 
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 whitespace-nowrap <?= $tab === 'waivers' ? 'bg-cyan-50 text-cyan-800 border border-cyan-200/80 shadow-xs' : 'text-gray-500 hover:text-gray-900 hover:bg-gray-50' ?>">
                <i class="ri-umbrella-line text-sm text-cyan-600"></i>
                <span>Udzur & Libur Massal</span>
                <span class="text-[10px] px-1.5 py-0.5 rounded-full font-bold <?= $tab === 'waivers' ? 'bg-cyan-600 text-white' : 'bg-gray-100 text-gray-500' ?>">
                    <?= count($waivers ?? []) ?>
                </span>
            </a>
        </div>
    </div>

    <?php if ($tab === 'exemptions'): ?>
        <!-- ========================================== -->
        <!-- TAB 2: GURU BEBAS SMART TAP (GURU SENIOR)  -->
        <!-- ========================================== -->
        <div class="space-y-4">
            <!-- Notice Banner -->
            <div class="bg-gradient-to-r from-amber-50 via-amber-50/60 to-orange-50 border border-amber-200/80 rounded-2xl p-3.5 sm:p-4 flex flex-col md:flex-row md:items-center justify-between gap-3 shadow-xs">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-xl bg-amber-100/80 text-amber-800 flex items-center justify-center text-lg flex-shrink-0 mt-0.5">
                        <i class="ri-information-line"></i>
                    </div>
                    <div>
                        <h4 class="text-xs sm:text-sm font-bold text-amber-950">Dispensasi Tetap Guru Senior / Pengasuh</h4>
                        <p class="text-[11px] sm:text-xs text-amber-800/90 mt-0.5 leading-relaxed max-w-3xl">
                            Guru yang terdaftar di bawah ini secara otomatis <strong>dikeluarkan dari daftar wajib tap</strong> sholat berjamaah maupun jadwal absensi smart tap lainnya (tidak dihitung <strong>Alpa / Ghaib</strong>).
                        </p>
                    </div>
                </div>

                <div class="text-[11px] text-amber-700 bg-white/70 px-3 py-1.5 rounded-xl border border-amber-200/60 font-semibold self-start md:self-center whitespace-nowrap">
                    <i class="ri-shield-check-line text-amber-600 mr-1"></i> Berlaku Permanen
                </div>
            </div>

            <!-- Exemptions Table Card -->
            <div class="bg-white rounded-2xl shadow-xs border border-gray-100 overflow-hidden">
                <div class="p-3.5 sm:p-4 border-b border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-bold text-gray-900">Daftar Guru Bebas Smart Tap</h3>
                        <span id="exemption-visible-badge" class="text-[11px] px-2 py-0.5 rounded-full font-bold bg-amber-100 text-amber-800">
                            <?= count($exemptions) ?> Guru
                        </span>
                    </div>

                    <div class="relative w-full sm:w-60">
                        <i class="ri-search-line absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                        <input type="text" id="exemption-search" oninput="filterExemptionsTable(this.value)" placeholder="Cari nama / NIP..." class="w-full text-xs rounded-xl border border-gray-200 bg-white pl-7 pr-2.5 py-1.5 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 text-gray-700">
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/70 text-[11px] font-bold text-gray-500 uppercase tracking-wider border-b border-gray-100">
                                <th class="py-2.5 px-4 w-10 text-center">No</th>
                                <th class="py-2.5 px-4">Nama Pengajar / Guru</th>
                                <th class="py-2.5 px-4 whitespace-nowrap">Kategori</th>
                                <th class="py-2.5 px-4 whitespace-nowrap">Cakupan Pembebasan</th>
                                <th class="py-2.5 px-4">Keterangan / Alasan</th>
                                <th class="py-2.5 px-4 whitespace-nowrap">Ditetapkan</th>
                                <th class="py-2.5 px-4 text-center w-24">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs">
                            <?php if (empty($exemptions)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-12 px-4">
                                        <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center mx-auto text-2xl mb-2.5 shadow-inner">
                                            <i class="ri-user-unfollow-line"></i>
                                        </div>
                                        <h4 class="font-bold text-gray-800 text-sm">Belum Ada Guru yang Dibebaskan</h4>
                                        <p class="text-xs text-gray-500 mt-1 max-w-sm mx-auto leading-relaxed">
                                            Saat ini seluruh guru aktif masih dikenakan kewajiban absensi smart tap. Tetapkan guru sepuh/pengasuh agar terbebas dari absensi.
                                        </p>
                                        <button type="button" onclick="openExemptionModal()" class="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold rounded-xl transition border border-amber-200">
                                            <i class="ri-user-add-line"></i> Tetapkan Guru Bebas Sekarang
                                        </button>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; foreach ($exemptions as $ex): 
                                    $exDisplayName = $ex['nama_gelar'] ?: $ex['nama'];
                                    $exIdentifier = !empty($ex['phone'])
                                        ? $ex['phone']
                                        : (!empty($ex['nip'])
                                            ? $ex['nip']
                                            : ((!empty($ex['username']) && !preg_match('/^\d{16}$/', (string)$ex['username'])) ? $ex['username'] : '-'));
                                ?>
                                    <tr class="exemption-row hover:bg-amber-50/20 transition" data-search="<?= strtolower(htmlspecialchars($exDisplayName . ' ' . ($ex['nip'] ?? '') . ' ' . ($ex['username'] ?? '') . ' ' . ($ex['category'] ?? ''))) ?>">
                                        <td class="py-2.5 px-4 text-xs font-mono text-gray-400 text-center"><?= $no++ ?></td>
                                        <td class="py-2.5 px-4">
                                            <div class="flex items-center gap-2.5">
                                                <?php
                                                    $exAvatar = url('/' . get_profile_picture_url((int)$ex['user_id'], $ex['nama'] ?? '', $ex['profile_picture'] ?? null));
                                                    $exFallback = url('/avatar.php?name=' . urlencode($ex['nama'] ?? 'U'));
                                                ?>
                                                <img src="<?= htmlspecialchars($exAvatar) ?>"
                                                     alt="<?= htmlspecialchars($ex['nama']) ?>"
                                                     class="w-8 h-8 rounded-full object-cover flex-shrink-0 border border-amber-200 shadow-2xs bg-amber-50"
                                                     onerror="this.onerror=null; this.src='<?= htmlspecialchars($exFallback) ?>'">
                                                <div class="min-w-0">
                                                    <div class="font-bold text-gray-900 truncate max-w-[230px] leading-tight" title="<?= htmlspecialchars($exDisplayName) ?>">
                                                        <?= htmlspecialchars($exDisplayName) ?>
                                                    </div>
                                                    <div class="text-[11px] text-gray-400 font-mono truncate max-w-[230px] leading-tight mt-0.5">
                                                        <?= htmlspecialchars($exIdentifier) ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-4 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200/80">
                                                <i class="ri-star-fill text-[10px] text-amber-500"></i>
                                                <?= htmlspecialchars($ex['category'] ?: 'Guru Senior') ?>
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-4 whitespace-nowrap">
                                            <?php 
                                            $scope = $ex['scope'] ?? 'all';
                                            if ($scope === 'sholat'): ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                    <i class="ri-moon-fill text-emerald-600 text-[10px]"></i>
                                                    Khusus Sholat 5 Waktu
                                                </span>
                                            <?php elseif ($scope === 'custom'): 
                                                $evIds = array_filter(array_map('trim', explode(',', $ex['event_ids'] ?? '')));
                                                $evNames = [];
                                                foreach ($evIds as $eid) {
                                                    if (isset($eventMap[$eid])) {
                                                        $evNames[] = $eventMap[$eid];
                                                    }
                                                }
                                            ?>
                                                <div class="leading-tight">
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                                        <i class="ri-list-check text-blue-600 text-[10px]"></i>
                                                        <?= count($evIds) ?> Event Tertentu
                                                    </span>
                                                    <?php if (!empty($evNames)): ?>
                                                        <div class="text-[10px] text-gray-500 max-w-[190px] truncate mt-0.5" title="<?= htmlspecialchars(implode(', ', $evNames)) ?>">
                                                            <?= htmlspecialchars(implode(', ', $evNames)) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-purple-50 text-purple-800 border border-purple-200">
                                                    <i class="ri-checkbox-circle-fill text-purple-600 text-[10px]"></i>
                                                    Semua Jadwal Absensi
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2.5 px-4 text-xs text-gray-500 max-w-[200px]">
                                            <div class="line-clamp-2 leading-snug" title="<?= htmlspecialchars($ex['reason'] ?: '-') ?>">
                                                <?= htmlspecialchars($ex['reason'] ?: '-') ?>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-4 text-xs text-gray-500 font-medium whitespace-nowrap">
                                            <?= date('d M Y', strtotime($ex['created_at'])) ?>
                                        </td>
                                        <td class="py-2.5 px-4 text-center whitespace-nowrap">
                                            <div class="flex items-center justify-center gap-1">
                                                <button type="button" 
                                                        data-ex="<?= htmlspecialchars(json_encode([
                                                            "id" => $ex["id"],
                                                            "user_id" => $ex["user_id"],
                                                            "nama" => $exDisplayName,
                                                            "category" => $ex["category"],
                                                            "scope" => $ex["scope"] ?? "all",
                                                            "event_ids" => $ex["event_ids"] ?? "",
                                                            "reason" => $ex["reason"] ?? ""
                                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, "UTF-8") ?>"
                                                        onclick="editExemption(JSON.parse(this.dataset.ex))"
                                                        class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-amber-700 hover:bg-amber-100/70 transition"
                                                        title="Edit Aturan Dispensasi">
                                                    <i class="ri-edit-line"></i>
                                                </button>
                                                <a href="<?= url('/smart-tap/exemptions/delete?id=' . $ex['id']) ?>" 
                                                   data-name="<?= htmlspecialchars($ex['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                                   onclick="return confirm('Cabut dispensasi untuk ' + this.dataset.name + '? Guru ini akan kembali dikenakan kewajiban absensi smart tap.')" 
                                                   class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 transition"
                                                   title="Cabut Dispensasi">
                                                    <i class="ri-delete-bin-line"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'waivers'): ?>
        <!-- ======================================================== -->
        <!-- TAB 3: UDZUR & LIBUR PRESENSI MASSAL (CUACA / PERPULANGAN) -->
        <!-- ======================================================== -->
        <div class="space-y-6">
            <!-- Notice Banner -->
            <div class="bg-gradient-to-r from-cyan-50 via-cyan-50/60 to-blue-50 border border-cyan-200/80 rounded-3xl p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-2xl bg-cyan-100/80 text-cyan-800 flex items-center justify-center text-xl flex-shrink-0 mt-0.5 shadow-inner">
                        <i class="ri-umbrella-line"></i>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-cyan-950">Jurnal Pengecualian Presensi Berbasis Tanggal (Kekal & Transparan)</h4>
                        <p class="text-xs text-cyan-800/90 mt-0.5 leading-relaxed max-w-3xl">
                            Catatan di bawah membebaskan kewajiban presensi pada tanggal & sesi tertentu (misal: <strong>Hujan Deras</strong> atau <strong>Libur Perpulangan Santri</strong>). Sistem secara otomatis mengecualikan sesi tersebut sehingga santri/guru <strong>tidak terhitung Alpa</strong>. Rekapitulasi masa lalu tetap konsisten dan kekal.
                        </p>
                    </div>
                </div>

                <div class="text-xs text-cyan-700 bg-white/80 px-3.5 py-2 rounded-xl border border-cyan-200/60 font-semibold self-start md:self-center whitespace-nowrap">
                    <i class="ri-history-line text-cyan-600 mr-1"></i> Data Historis Terkunci
                </div>
            </div>

            <!-- Waivers Table Card -->
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/60 text-[11px] font-bold text-gray-400 uppercase tracking-wider">
                                <th class="py-4 px-5">Nama & Alasan Udzur</th>
                                <th class="py-4 px-5">Rentang Tanggal</th>
                                <th class="py-4 px-5">Ruang Lingkup Event</th>
                                <th class="py-4 px-5">Sasaran / Target</th>
                                <th class="py-4 px-5">Dibuat Oleh</th>
                                <th class="py-4 px-5 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 text-sm">
                            <?php if (empty($waivers)): ?>
                                <tr>
                                    <td colspan="6" class="py-12 text-center text-gray-400">
                                        <div class="w-14 h-14 rounded-2xl bg-cyan-50 text-cyan-500 flex items-center justify-center text-2xl mx-auto mb-3">
                                            <i class="ri-sun-cloudy-line"></i>
                                        </div>
                                        <p class="font-bold text-gray-700 text-sm">Belum Ada Pengecualian / Udzur</p>
                                        <p class="text-xs text-gray-400 mt-1 max-w-sm mx-auto">
                                            Jika terjadi hujan lebat atau libur perpulangan santri, klik tombol <strong>Catat Udzur / Libur Baru</strong> di atas.
                                        </p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php 
                                $today = date('Y-m-d');
                                foreach ($waivers as $w): 
                                    $reasonMap = [
                                        'hujan_cuaca' => ['label' => 'Hujan Deras / Cuaca', 'color' => 'bg-cyan-50 text-cyan-800 border-cyan-200', 'icon' => 'ri-rainy-line'],
                                        'libur_perpulangan' => ['label' => 'Perpulangan Santri (Libur)', 'color' => 'bg-purple-50 text-purple-800 border-purple-200', 'icon' => 'ri-home-4-line'],
                                        'kegiatan_pondok' => ['label' => 'Kegiatan / Lomba Pondok', 'color' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'icon' => 'ri-trophy-line'],
                                        'darurat_teknis' => ['label' => 'Gangguan Teknis / Listrik', 'color' => 'bg-amber-50 text-amber-800 border-amber-200', 'icon' => 'ri-flashlight-line'],
                                        'libur_kbm' => ['label' => 'Libur KBM Kelas', 'color' => 'bg-blue-50 text-blue-800 border-blue-200', 'icon' => 'ri-book-open-line'],
                                        'lainnya' => ['label' => 'Lainnya', 'color' => 'bg-gray-100 text-gray-700 border-gray-200', 'icon' => 'ri-information-line']
                                    ];
                                    $reasonMeta = $reasonMap[$w['reason_type']] ?? $reasonMap['lainnya'];
                                    $isActiveNow = ($today >= $w['start_date'] && $today <= $w['end_date']);
                                    $isUpcoming = ($today < $w['start_date']);
                                ?>
                                    <tr class="hover:bg-cyan-50/20 transition-colors">
                                        <td class="py-4 px-5">
                                            <div class="flex items-start gap-2.5">
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-[11px] font-bold border <?= $reasonMeta['color'] ?> flex-shrink-0 mt-0.5">
                                                    <i class="<?= $reasonMeta['icon'] ?>"></i>
                                                    <?= $reasonMeta['label'] ?>
                                                </span>
                                                <div>
                                                    <span class="font-bold text-gray-900 block"><?= htmlspecialchars($w['title']) ?></span>
                                                    <?php if (!empty($w['description'])): ?>
                                                        <span class="text-xs text-gray-500 line-clamp-1 mt-0.5"><?= htmlspecialchars($w['description']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-5">
                                            <div class="space-y-1">
                                                <div class="text-xs font-semibold text-gray-800">
                                                    <?= date('d M Y', strtotime($w['start_date'])) ?>
                                                    <?php if ($w['start_date'] !== $w['end_date']): ?>
                                                        <span class="text-gray-400 font-normal">s/d</span> <?= date('d M Y', strtotime($w['end_date'])) ?>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <?php if ($isActiveNow): ?>
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Sedang Aktif
                                                        </span>
                                                    <?php elseif ($isUpcoming): ?>
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700">
                                                            Mendatang
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-gray-100 text-gray-500">
                                                            Selesai
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-5 text-xs">
                                            <?php if ($w['scope'] === 'all_events'): ?>
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl font-bold bg-purple-50 text-purple-800 border border-purple-200">
                                                    <i class="ri-checkbox-multiple-line text-purple-600"></i> Seluruh Presensi (KBM & Sholat)
                                                </span>
                                            <?php elseif ($w['scope'] === 'category'): ?>
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                                    <i class="ri-folder-line text-blue-600"></i> Kategori: <?= htmlspecialchars(ucfirst($w['target_category'])) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">
                                                    <i class="ri-bookmark-line text-indigo-600"></i> <?= htmlspecialchars($w['event_name'] ?: 'Event ID: ' . $w['event_id']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-4 px-5 text-xs text-gray-700">
                                            <?php if ($w['target_audience'] === 'all'): ?>
                                                <span class="font-semibold text-gray-900">Santri & Guru</span>
                                            <?php elseif ($w['target_audience'] === 'students'): ?>
                                                <span class="font-semibold text-indigo-700">Santri Saja</span>
                                            <?php else: ?>
                                                <span class="font-semibold text-amber-700">Dewan Guru Saja</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-4 px-5 text-xs text-gray-500">
                                            <div><?= htmlspecialchars($w['creator_name'] ?: 'Admin') ?></div>
                                            <div class="text-[10px] text-gray-400"><?= date('d/m/Y H:i', strtotime($w['created_at'])) ?></div>
                                        </td>
                                        <td class="py-4 px-5 text-center">
                                            <a href="<?= url('/smart-tap/waivers/delete?id=' . $w['id']) ?>" 
                                               onclick="return confirm('Hapus catatan pengecualian <?= htmlspecialchars(addslashes($w['title'])) ?>? Kewajiban presensi pada sesi tersebut akan kembali normal.')" 
                                               class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-xl transition border border-rose-200/70"
                                               title="Hapus Pengecualian">
                                                <i class="ri-delete-bin-line"></i>
                                                <span>Hapus</span>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- ========================================== -->
        <!-- TAB 1: PERIZINAN SEMENTARA (IZIN & SAKIT)  -->
        <!-- ========================================== -->
        <div class="space-y-6">
            <!-- Unified Card with Integrated Filters & Table -->
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                <!-- Integrated Filter Header Bar -->
                <?php
                $todayPerm = date('Y-m-d');
                $activePermCount = 0;
                $pastPermCount = 0;
                foreach ($permissions as $pm) {
                    if (($pm['end_date'] ?? '') < $todayPerm) {
                        $pastPermCount++;
                    } else {
                        $activePermCount++;
                    }
                }
                $defaultPermPeriod = !empty($filters['date']) ? 'all' : 'active';
                ?>
                <div class="p-3.5 sm:p-4 border-b border-gray-100 bg-gray-50/50 space-y-3">
                    <!-- Baris 1: Judul + Pemisah Aktif/Riwayat -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-gray-900">Daftar Perizinan</h3>
                            <span id="perm-visible-badge" class="text-[11px] px-2 py-0.5 rounded-full font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                <?= $defaultPermPeriod === 'active' ? $activePermCount : count($permissions) ?> Data
                            </span>
                        </div>

                        <!-- Pemisah Aktif vs Riwayat (Sudah Lewat) -->
                        <div class="inline-flex p-0.5 bg-gray-200/70 rounded-lg text-[11px] font-semibold self-start sm:self-auto shrink-0">
                            <button type="button" onclick="setPermPeriod('active')" id="perm-tab-active" class="perm-period-tab px-2.5 py-1 rounded-md transition whitespace-nowrap <?= $defaultPermPeriod === 'active' ? 'bg-white text-indigo-700 font-bold shadow-2xs' : 'text-gray-600 hover:text-gray-900' ?>">
                                Aktif &amp; Mendatang (<?= $activePermCount ?>)
                            </button>
                            <button type="button" onclick="setPermPeriod('past')" id="perm-tab-past" class="perm-period-tab px-2.5 py-1 rounded-md transition whitespace-nowrap text-gray-600 hover:text-gray-900">
                                Riwayat Lewat (<?= $pastPermCount ?>)
                            </button>
                            <button type="button" onclick="setPermPeriod('all')" id="perm-tab-all" class="perm-period-tab px-2.5 py-1 rounded-md transition whitespace-nowrap <?= $defaultPermPeriod === 'all' ? 'bg-white text-indigo-700 font-bold shadow-2xs' : 'text-gray-600 hover:text-gray-900' ?>">
                                Semua (<?= count($permissions) ?>)
                            </button>
                        </div>
                    </div>

                    <!-- Baris 2: Pencarian Nama + Filter -->
                    <form method="GET" action="<?= url('/smart-tap/permissions') ?>" class="flex flex-wrap lg:flex-nowrap items-center gap-2">
                        <input type="hidden" name="tab" value="permissions">

                        <div class="relative w-full lg:flex-1 min-w-[200px]">
                            <i class="ri-search-line absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                            <input type="text" id="perm-search" oninput="filterPermissionsTable(this.value)" placeholder="Cari nama / NIS / NIP..." class="w-full text-xs rounded-xl border border-gray-200 bg-white pl-7 pr-2.5 py-1.5 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 text-gray-700">
                        </div>

                        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0 w-full lg:w-auto">
                            <select name="person_type" class="text-xs rounded-xl border border-gray-200 bg-white py-1.5 pl-2.5 pr-7 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 font-medium text-gray-700">
                                <option value="">Semua Kategori</option>
                                <option value="student" <?= ($filters['person_type'] ?? '') == 'student' ? 'selected' : '' ?>>Santri Saja</option>
                                <option value="teacher" <?= ($filters['person_type'] ?? '') == 'teacher' ? 'selected' : '' ?>>Pengajar Saja</option>
                            </select>

                            <select name="permission_type" class="text-xs rounded-xl border border-gray-200 bg-white py-1.5 pl-2.5 pr-7 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 font-medium text-gray-700">
                                <option value="">Semua Jenis Izin</option>
                                <option value="sakit" <?= ($filters['permission_type'] ?? '') == 'sakit' ? 'selected' : '' ?>>Sakit (Klinik)</option>
                                <option value="izin" <?= ($filters['permission_type'] ?? '') == 'izin' ? 'selected' : '' ?>>Izin Pulang / Dinas</option>
                                <option value="tugas_luar" <?= ($filters['permission_type'] ?? '') == 'tugas_luar' ? 'selected' : '' ?>>Tugas Luar</option>
                            </select>

                            <input type="date" name="date" value="<?= htmlspecialchars($filters['date'] ?? '') ?>" class="text-xs rounded-xl border border-gray-200 bg-white py-1.5 px-2.5 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 font-medium text-gray-700">

                            <button type="submit" class="inline-flex items-center gap-1 px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl transition shadow-xs whitespace-nowrap">
                                <i class="ri-filter-3-line"></i> Filter
                            </button>
                            
                            <?php if (!empty($filters['person_type']) || !empty($filters['permission_type']) || !empty($filters['date'])): ?>
                                <a href="<?= url('/smart-tap/permissions?tab=permissions') ?>" class="text-xs font-semibold text-gray-400 hover:text-gray-700 px-1.5 py-1.5 whitespace-nowrap">
                                    Reset
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/70 text-[11px] font-bold text-gray-500 uppercase tracking-wider border-b border-gray-100">
                                <th class="py-2.5 px-4">Nama Santri / Pengajar</th>
                                <th class="py-2.5 px-4 whitespace-nowrap">Kategori & Kelas</th>
                                <th class="py-2.5 px-4 whitespace-nowrap">Jenis Izin</th>
                                <th class="py-2.5 px-4 whitespace-nowrap">Rentang Tanggal</th>
                                <th class="py-2.5 px-4">Alasan / Catatan</th>
                                <th class="py-2.5 px-4 text-center w-24">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs">
                            <?php if (empty($permissions)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-12 px-4">
                                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-500 flex items-center justify-center mx-auto text-2xl mb-2.5 shadow-inner">
                                            <i class="ri-file-shield-line"></i>
                                        </div>
                                        <h4 class="font-bold text-gray-800 text-sm">Belum Ada Data Perizinan</h4>
                                        <p class="text-xs text-gray-500 mt-1 max-w-sm mx-auto leading-relaxed">
                                            <?php if (!empty($filters['person_type']) || !empty($filters['permission_type']) || !empty($filters['date'])): ?>
                                                Tidak ditemukan data perizinan yang sesuai dengan filter pencarian.
                                            <?php else: ?>
                                                Saat ini tidak ada santri atau guru yang tercatat dalam status izin sakit atau izin keluar.
                                            <?php endif; ?>
                                        </p>
                                        <button type="button" onclick="openPermissionModal()" class="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold rounded-xl transition border border-indigo-200">
                                            <i class="ri-add-line"></i> Tambah Izin Baru
                                        </button>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($permissions as $p): 
                                    $startTs = strtotime($p['start_date']);
                                    $endTs = strtotime($p['end_date']);
                                    $isExpired = ($p['end_date'] < $todayPerm);
                                    if ($p['start_date'] === $p['end_date']) {
                                        $dateLabel = date('d M Y', $startTs);
                                    } elseif (date('Y-m', $startTs) === date('Y-m', $endTs)) {
                                        $dateLabel = date('d', $startTs) . '–' . date('d M Y', $endTs);
                                    } else {
                                        $dateLabel = date('d M', $startTs) . ' – ' . date('d M Y', $endTs);
                                    }

                                    if (($p['person_type'] ?? '') === 'teacher') {
                                        $pAvatar = url('/' . get_profile_picture_url((int)$p['person_id'], $p['person_name'] ?? '', $p['person_photo'] ?? null));
                                    } else {
                                        $pAvatar = url('/avatar.php?name=' . urlencode($p['person_name'] ?? 'S'));
                                    }
                                    $pFallback = url('/avatar.php?name=' . urlencode($p['person_name'] ?? 'U'));
                                ?>
                                    <tr class="perm-row hover:bg-gray-50/70 transition <?= $isExpired ? 'bg-gray-50/40' : '' ?>"
                                        style="<?= ($defaultPermPeriod === 'active' && $isExpired) ? 'display:none;' : '' ?>"
                                        data-period="<?= $isExpired ? 'past' : 'active' ?>"
                                        data-search="<?= strtolower(htmlspecialchars(($p['person_name'] ?? '') . ' ' . ($p['person_identifier'] ?? '') . ' ' . ($p['person_subinfo'] ?? ''))) ?>">
                                        <td class="py-2.5 px-4">
                                            <div class="flex items-center gap-2.5">
                                                <img src="<?= htmlspecialchars($pAvatar) ?>"
                                                     alt="<?= htmlspecialchars($p['person_name']) ?>"
                                                     class="w-8 h-8 rounded-full object-cover flex-shrink-0 border border-gray-200 shadow-2xs bg-gray-100"
                                                     onerror="this.onerror=null; this.src='<?= htmlspecialchars($pFallback) ?>'">
                                                <div class="min-w-0">
                                                    <div class="font-bold text-gray-900 truncate max-w-[210px] leading-tight"><?= htmlspecialchars($p['person_name']) ?></div>
                                                    <div class="text-[11px] text-gray-400 font-mono leading-tight mt-0.5"><?= htmlspecialchars($p['person_identifier']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-4 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium <?= $p['person_type'] == 'student' ? 'bg-indigo-50 text-indigo-700 border border-indigo-100' : 'bg-purple-50 text-purple-700 border border-purple-100' ?>">
                                                <i class="<?= $p['person_type'] == 'student' ? 'ri-user-line' : 'ri-user-star-line' ?> text-[10px]"></i>
                                                <?= htmlspecialchars($p['person_subinfo']) ?>
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-4 whitespace-nowrap">
                                            <?php 
                                            $pBg = 'bg-blue-50 text-blue-700 border-blue-200';
                                            $pIcon = 'ri-file-text-line';
                                            if ($p['permission_type'] == 'sakit') {
                                                $pBg = 'bg-rose-50 text-rose-700 border-rose-200';
                                                $pIcon = 'ri-heart-pulse-line';
                                            } elseif ($p['permission_type'] == 'tugas_luar') {
                                                $pBg = 'bg-amber-50 text-amber-700 border-amber-200';
                                                $pIcon = 'ri-briefcase-line';
                                            }
                                            ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold uppercase border <?= $pBg ?>">
                                                <i class="<?= $pIcon ?> text-[10px]"></i>
                                                <?= htmlspecialchars(str_replace('_', ' ', $p['permission_type'])) ?>
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-4 whitespace-nowrap">
                                            <div class="leading-tight font-bold text-gray-900">
                                                <?= $dateLabel ?>
                                            </div>
                                            <div class="mt-0.5 leading-tight">
                                                <?php if (empty($p['is_full_day']) || (int)$p['is_full_day'] === 1): ?>
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        Seharian (Full Day)
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200">
                                                        <?= substr($p['start_time'] ?? '00:00', 0, 5) ?>–<?= substr($p['end_time'] ?? '23:59', 0, 5) ?> WIB
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-4 text-xs text-gray-500 max-w-[220px]">
                                            <div class="line-clamp-2 leading-snug" title="<?= htmlspecialchars($p['reason'] ?: '-') ?>">
                                                <?= htmlspecialchars($p['reason'] ?: '-') ?>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-4 text-center whitespace-nowrap">
                                            <div class="flex items-center justify-center gap-1">
                                                <button type="button" 
                                                        data-perm="<?= htmlspecialchars(json_encode([
                                                            "id" => $p["id"],
                                                            "person_type" => $p["person_type"],
                                                            "person_id" => $p["person_id"],
                                                            "person_name" => $p["person_name"],
                                                            "permission_type" => $p["permission_type"],
                                                            "is_full_day" => isset($p["is_full_day"]) ? (int)$p["is_full_day"] : 1,
                                                            "start_time" => $p["start_time"] ?? "",
                                                            "end_time" => $p["end_time"] ?? "",
                                                            "start_date" => $p["start_date"],
                                                            "end_date" => $p["end_date"],
                                                            "reason" => $p["reason"] ?? ""
                                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, "UTF-8") ?>"
                                                        onclick="editPermission(JSON.parse(this.dataset.perm))" 
                                                        class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-indigo-600 hover:text-indigo-800 hover:bg-indigo-50 transition"
                                                        title="Edit Izin">
                                                    <i class="ri-edit-line"></i>
                                                </button>
                                                <a href="<?= url('/smart-tap/permissions/delete?id=' . $p['id']) ?>" 
                                                   data-name="<?= htmlspecialchars($p['person_name'], ENT_QUOTES, 'UTF-8') ?>"
                                                   onclick="return confirm('Hapus data izin ' + this.dataset.name + '?')" 
                                                   class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 transition"
                                                   title="Hapus Izin">
                                                    <i class="ri-delete-bin-line"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>

<!-- ============================================== -->
<!-- MODAL 1: FORM TAMBAH IZIN / SAKIT (SEMENTARA) -->
<!-- ============================================== -->
<div id="modal-permission" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl border border-gray-100 overflow-hidden transform transition-all">
        <div class="p-6 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center text-lg">
                    <i class="ri-hotel-bed-line"></i>
                </div>
                <div>
                    <h3 id="modal-permission-title" class="text-base font-bold text-gray-900">Form Perizinan Sementara</h3>
                    <p id="modal-permission-subtitle" class="text-[11px] text-gray-500">Santri / Guru tidak akan terhitung Alpa selama izin</p>
                </div>
            </div>
            <button onclick="closePermissionModal()" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
        </div>

        <form method="POST" action="<?= url('/smart-tap/permissions/store') ?>" class="p-6 space-y-4">
            <input type="hidden" name="id" id="perm_id" value="">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Kategori Peserta</label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex items-center gap-2.5 p-3 border rounded-2xl cursor-pointer hover:bg-indigo-50/50 text-xs font-bold border-gray-200 transition">
                        <input type="radio" name="person_type" id="person_type_student" value="student" checked onchange="togglePersonSearch('student')" class="text-indigo-600 focus:ring-indigo-500">
                        <span>Santri</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-3 border rounded-2xl cursor-pointer hover:bg-indigo-50/50 text-xs font-bold border-gray-200 transition">
                        <input type="radio" name="person_type" id="person_type_teacher" value="teacher" onchange="togglePersonSearch('teacher')" class="text-indigo-600 focus:ring-indigo-500">
                        <span>Pengajar / Guru</span>
                    </label>
                </div>
            </div>

            <!-- Person Selector via search -->
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Cari & Pilih Nama</label>
                <div class="relative">
                    <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                    <input type="text" id="person_search_input" oninput="searchPerson(this.value)" placeholder="Ketik nama atau NIS..." class="w-full text-xs rounded-2xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500 py-2.5 pl-9 pr-3">
                </div>
                
                <input type="hidden" name="person_id" id="selected_person_id" required>
                <div id="person_search_results" class="mt-2 max-h-40 overflow-y-auto border border-gray-100 rounded-2xl divide-y divide-gray-50 hidden bg-white shadow-lg"></div>
                <div id="selected_person_badge" class="mt-2 text-xs font-bold text-indigo-700 bg-indigo-50 p-2.5 rounded-xl hidden flex items-center justify-between border border-indigo-100">
                    <span id="selected_person_text"></span>
                    <button type="button" onclick="clearSelectedPerson()" class="text-indigo-500 hover:text-indigo-700 text-sm">&times;</button>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Jenis Izin</label>
                <select name="permission_type" id="perm_type" class="w-full text-xs rounded-2xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500 py-2.5 px-3">
                    <option value="sakit">Sakit (Klinik Pondok / Istirahat Kamar)</option>
                    <option value="izin">Izin Pulang / Dinas Resmi</option>
                    <option value="tugas_luar">Tugas Luar / Kegiatan Pesantren</option>
                    <option value="lainnya">Lainnya</option>
                </select>
            </div>

            <!-- Durasi Izin: Penuh 1 Hari vs Beberapa Jam (Jam-jaman) -->
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Tipe Durasi Izin</label>
                <div class="grid grid-cols-2 gap-3">
                    <label id="label_dur_full" class="flex items-center gap-2.5 p-3 border rounded-2xl cursor-pointer bg-indigo-50/70 border-indigo-300 text-xs font-bold text-indigo-900 transition">
                        <input type="radio" name="is_full_day" id="dur_full_day" value="1" checked onchange="toggleDurationType(1)" class="text-indigo-600 focus:ring-indigo-500">
                        <div class="flex flex-col">
                            <span class="flex items-center gap-1"><i class="ri-calendar-check-line text-indigo-600"></i> Penuh 1 Hari</span>
                            <span class="text-[10px] text-gray-500 font-normal">Seharian / Rentang Hari</span>
                        </div>
                    </label>
                    <label id="label_dur_partial" class="flex items-center gap-2.5 p-3 border rounded-2xl cursor-pointer hover:bg-gray-50 border-gray-200 text-xs font-bold text-gray-700 transition">
                        <input type="radio" name="is_full_day" id="dur_partial_day" value="0" onchange="toggleDurationType(0)" class="text-indigo-600 focus:ring-indigo-500">
                        <div class="flex flex-col">
                            <span class="flex items-center gap-1"><i class="ri-time-line text-amber-600"></i> Beberapa Jam</span>
                            <span class="text-[10px] text-gray-500 font-normal">Izin Jam-jaman / Parsial</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- CONTAINER A: FULL DAY (Tanggal Mulai - Tanggal Selesai) -->
            <div id="container_full_day" class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Tanggal Mulai</label>
                    <input type="date" name="start_date" id="perm_start_date" value="<?= date('Y-m-d') ?>" class="w-full text-xs rounded-2xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500 py-2 px-3">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Tanggal Selesai</label>
                    <input type="date" name="end_date" id="perm_end_date" value="<?= date('Y-m-d') ?>" class="w-full text-xs rounded-2xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500 py-2 px-3">
                </div>
            </div>

            <!-- CONTAINER B: BEBERAPA JAM (Tanggal & Jam Mulai - Jam Selesai) -->
            <div id="container_partial_day" class="hidden space-y-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Tanggal Izin</label>
                    <input type="date" id="perm_partial_date" value="<?= date('Y-m-d') ?>" onchange="syncPartialDate(this.value)" class="w-full text-xs rounded-2xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500 py-2 px-3">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 flex items-center gap-1">
                            <i class="ri-time-line text-indigo-500"></i> Jam Mulai
                        </label>
                        <input type="time" name="start_time" id="perm_start_time" value="09:30" oninput="calculateDurationPreview()" class="w-full text-xs font-mono font-bold rounded-2xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500 py-2 px-3">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 flex items-center gap-1">
                            <i class="ri-time-line text-rose-500"></i> Jam Selesai
                        </label>
                        <input type="time" name="end_time" id="perm_end_time" value="14:00" oninput="calculateDurationPreview()" class="w-full text-xs font-mono font-bold rounded-2xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500 py-2 px-3">
                    </div>
                </div>

                <!-- Quick Presets for convenience -->
                <div class="bg-indigo-50/50 border border-indigo-100 rounded-2xl p-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                    <div class="flex items-center gap-1 text-indigo-800 font-semibold">
                        <i class="ri-timer-flash-line text-indigo-600"></i>
                        <span id="perm_duration_text">Durasi: 4 jam 30 menit</span>
                    </div>
                    <div class="flex items-center gap-1">
                        <span class="text-gray-400 text-[10px]">Preset:</span>
                        <button type="button" onclick="setQuickTime('07:00','12:00')" class="px-2 py-0.5 rounded-lg bg-white border border-gray-200 text-gray-600 hover:text-indigo-600 hover:border-indigo-300 text-[10px] font-medium transition shadow-2xs">Pagi</button>
                        <button type="button" onclick="setQuickTime('09:30','14:00')" class="px-2 py-0.5 rounded-lg bg-white border border-gray-200 text-gray-600 hover:text-indigo-600 hover:border-indigo-300 text-[10px] font-medium transition shadow-2xs">Siang</button>
                        <button type="button" onclick="setQuickTime('15:00','19:00')" class="px-2 py-0.5 rounded-lg bg-white border border-gray-200 text-gray-600 hover:text-indigo-600 hover:border-indigo-300 text-[10px] font-medium transition shadow-2xs">Sore</button>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Alasan / Catatan (Opsional)</label>
                <textarea name="reason" id="perm_reason" rows="2" placeholder="Contoh: Demam tinggi di Poskestren / Izin ke dokter spesialis" class="w-full text-xs rounded-2xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500 py-2 px-3"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-gray-100">
                <button type="button" onclick="closePermissionModal()" class="px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100 rounded-xl transition">Batal</button>
                <button type="submit" id="modal-permission-submit-btn" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition shadow-sm">Simpan Izin</button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL 2: FORM TETAPKAN GURU BEBAS SMART TAP    -->
<!-- ============================================== -->
<div id="modal-exemption" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-xl w-full shadow-2xl border border-gray-100 overflow-hidden transform transition-all max-h-[92vh] flex flex-col">
        <div class="p-5 sm:p-6 border-b border-gray-100 flex items-center justify-between bg-gray-50/50 flex-shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg">
                    <i class="ri-shield-star-line"></i>
                </div>
                <div>
                    <h3 id="modal-exemption-title" class="text-base font-bold text-gray-900">Tetapkan Guru Bebas Smart Tap</h3>
                    <p id="modal-exemption-subtitle" class="text-[11px] text-gray-500">Dispensasi fleksibel untuk asatidz & pengasuh</p>
                </div>
            </div>
            <button onclick="closeExemptionModal()" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
        </div>

        <form method="POST" action="<?= url('/smart-tap/exemptions/store') ?>" onsubmit="return validateExemptionForm()" class="p-5 sm:p-6 space-y-4 overflow-y-auto">
            <?php
            $exemptedUserIds = array_column($exemptions ?? [], 'user_id');
            $exTeachersList = [];
            foreach ($teachers as $t) {
                $exTeachersList[] = [
                    'id' => (int)$t['id'],
                    'nama' => $t['nama'],
                    'nip' => $t['nip'] ?? ($t['username'] ?? ''),
                    'is_exempt' => in_array($t['id'], $exemptedUserIds)
                ];
            }
            ?>
            <div class="relative">
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Cari &amp; Pilih Pengajar / Guru <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text" id="exemption_teacher_search" oninput="searchExemptionTeacher(this.value)" autocomplete="off" placeholder="Ketik nama atau NIP/HP guru..." class="w-full text-xs rounded-2xl border-gray-200 focus:border-amber-500 focus:ring-amber-500 py-2.5 pl-8 pr-8 font-medium text-gray-800">
                    <button type="button" id="exemption_teacher_clear" onclick="clearExemptionTeacher()" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-rose-500 text-base leading-none">&times;</button>
                </div>
                <input type="hidden" name="user_id" id="exemption_user_id" required>
                <div id="exemption_teacher_results" class="hidden absolute z-30 left-0 right-0 mt-1 max-h-48 overflow-y-auto bg-white border border-gray-200 rounded-xl shadow-lg divide-y divide-gray-100"></div>
                <div id="exemption_teacher_badge" class="hidden mt-1.5 text-[11px] font-bold text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1 inline-flex items-center gap-1.5">
                    <i class="ri-check-line text-amber-600"></i>
                    <span id="exemption_teacher_badge_text"></span>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Kategori Status Dispensasi</label>
                <select name="category" id="exemption_category" class="w-full text-xs rounded-2xl border-gray-200 focus:border-amber-500 focus:ring-amber-500 py-2.5 px-3 font-medium text-gray-800">
                    <option value="Guru Senior">Guru Senior (Asatidz Sepuh)</option>
                    <option value="Pimpinan / Pengasuh">Pimpinan / Dewan Pengasuh</option>
                    <option value="Domisili Luar Pondok">Domisili Luar Pondok</option>
                    <option value="Ibu Menyusui / Balita">Ibu Menyusui / Mengasuh Balita</option>
                    <option value="Tugas Khusus">Tugas Khusus / Luar</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
            </div>

            <!-- Cakupan Pembebasan (Scope) -->
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-2">Cakupan Pembebasan (Scope) <span class="text-rose-500">*</span></label>
                <div class="space-y-2">
                    <!-- Option 1: Semua Absensi -->
                    <label class="flex items-start gap-3 p-3 rounded-2xl border border-gray-200 hover:border-amber-300 hover:bg-amber-50/30 cursor-pointer transition has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50/40">
                        <input type="radio" name="scope" value="all" checked onchange="toggleCustomEventsContainer('all')" class="mt-1 text-amber-600 focus:ring-amber-500">
                        <div>
                            <div class="text-xs font-bold text-gray-900 flex items-center gap-1.5">
                                <i class="ri-checkbox-circle-fill text-purple-600"></i>
                                <span>Semua Jadwal Absensi (Penuh)</span>
                            </div>
                            <p class="text-[11px] text-gray-500 mt-0.5 leading-relaxed">
                                Bebas dari sholat berjamaah 5 waktu, piket kantor, rapat, dan seluruh event Smart Tap lainnya. Cocok untuk Kyai Sepuh & Pimpinan Pesantren.
                            </p>
                        </div>
                    </label>

                    <!-- Option 2: Khusus Sholat 5 Waktu -->
                    <label class="flex items-start gap-3 p-3 rounded-2xl border border-gray-200 hover:border-emerald-300 hover:bg-emerald-50/30 cursor-pointer transition has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/40">
                        <input type="radio" name="scope" value="sholat" onchange="toggleCustomEventsContainer('sholat')" class="mt-1 text-emerald-600 focus:ring-emerald-500">
                        <div>
                            <div class="text-xs font-bold text-gray-900 flex items-center gap-1.5">
                                <i class="ri-moon-fill text-emerald-600"></i>
                                <span>Khusus Sholat 5 Waktu Berjamaah</span>
                            </div>
                            <p class="text-[11px] text-gray-500 mt-0.5 leading-relaxed">
                                Bebas dari absensi sholat berjamaah (guru domisili luar pondok atau punya balita), namun <strong>tetap wajib tap</strong> pada jadwal piket kantor, rapat dinas, dan event non-sholat.
                            </p>
                        </div>
                    </label>

                    <!-- Option 3: Kustom Event Tertentu -->
                    <label class="flex items-start gap-3 p-3 rounded-2xl border border-gray-200 hover:border-blue-300 hover:bg-blue-50/30 cursor-pointer transition has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50/40">
                        <input type="radio" name="scope" value="custom" onchange="toggleCustomEventsContainer('custom')" class="mt-1 text-blue-600 focus:ring-blue-500">
                        <div>
                            <div class="text-xs font-bold text-gray-900 flex items-center gap-1.5">
                                <i class="ri-list-check text-blue-600"></i>
                                <span>Pilih Event / Jadwal Tertentu (Kustom)</span>
                            </div>
                            <p class="text-[11px] text-gray-500 mt-0.5 leading-relaxed">
                                Tentukan secara spesifik event-event apa saja yang dibebaskan untuk guru ini.
                            </p>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Checklist Event untuk Scope Custom -->
            <div id="custom-events-container" class="space-y-2 hidden">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-bold text-gray-700">Daftar Event yang Dibebaskan</label>
                    <div class="flex gap-2 text-[11px]">
                        <button type="button" onclick="toggleAllEvents(true)" class="text-blue-600 hover:underline font-semibold">Pilih Semua</button>
                        <span class="text-gray-300">|</span>
                        <button type="button" onclick="toggleAllEvents(false)" class="text-gray-500 hover:underline">Hapus Semua</button>
                    </div>
                </div>

                <div class="max-h-48 overflow-y-auto p-3 bg-gray-50/70 border border-gray-200/80 rounded-2xl space-y-1.5">
                    <?php if (empty($events)): ?>
                        <div class="text-xs text-gray-400 text-center py-2">Belum ada master event yang dibuat.</div>
                    <?php else: ?>
                        <?php foreach ($events as $ev): ?>
                            <label class="flex items-center justify-between p-2 rounded-xl hover:bg-white text-xs cursor-pointer border border-transparent hover:border-gray-200 transition">
                                <div class="flex items-center gap-2">
                                    <input type="checkbox" name="event_ids[]" value="<?= $ev['id'] ?>" class="text-blue-600 focus:ring-blue-500 rounded">
                                    <span class="font-bold text-gray-800"><?= htmlspecialchars($ev['name']) ?></span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-[10px] px-2 py-0.5 rounded-full font-bold <?= ($ev['category'] ?? '') === 'sholat' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' ?>">
                                        <?= htmlspecialchars(ucfirst($ev['category'] ?? 'Event')) ?>
                                    </span>
                                    <span class="text-[11px] text-gray-400 font-mono">
                                        <?= substr($ev['open_time'], 0, 5) ?> - <?= substr($ev['close_time'], 0, 5) ?>
                                    </span>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Keterangan / Alasan (Opsional)</label>
                <textarea name="reason" id="exemption_reason" rows="2" placeholder="Contoh: Guru laju domisili di Parung, punya anak balita sehingga dibebaskan dari sholat Shubuh/Isya." class="w-full text-xs rounded-2xl border-gray-200 focus:border-amber-500 focus:ring-amber-500 py-2 px-3"></textarea>
            </div>

            <div class="bg-amber-50/80 p-3.5 rounded-2xl border border-amber-200/60 text-[11px] text-amber-900 flex items-start gap-2">
                <i class="ri-shield-check-line text-amber-600 text-base mt-0.5 flex-shrink-0"></i>
                <span class="leading-relaxed">Sistem Smart Tap akan mengecualikan guru ini sesuai cakupan yang dipilih sehingga tidak akan terhitung <strong>Alpa/Ghaib</strong> pada jadwal terkait.</span>
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-gray-100 flex-shrink-0">
                <button type="button" onclick="closeExemptionModal()" class="px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100 rounded-xl transition">Batal</button>
                <button type="submit" class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl transition shadow-sm">
                    Simpan Dispensasi
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL 3: FORM CATAT UDZUR / LIBUR PRESENSI     -->
<!-- ============================================== -->
<div id="modal-waiver" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-xl w-full shadow-2xl border border-gray-100 overflow-hidden max-h-[90vh] flex flex-col transform transition-all animate-in fade-in zoom-in-95 duration-200">
        <div class="p-5 sm:p-6 border-b border-gray-100 flex items-center justify-between bg-gradient-to-r from-cyan-50/80 to-blue-50/40 flex-shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-cyan-100 text-cyan-700 flex items-center justify-center text-lg">
                    <i class="ri-umbrella-line"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-900">Catat Udzur / Libur Presensi Massal</h3>
                    <p class="text-[11px] text-gray-500">Pengecualian berbasis tanggal (kekal di riwayat laporan)</p>
                </div>
            </div>
            <button onclick="closeWaiverModal()" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
        </div>

        <form method="POST" action="<?= url('/smart-tap/waivers/store') ?>" class="p-5 sm:p-6 space-y-4 overflow-y-auto">
            <?= csrf_token_field() ?>

            <!-- Preset Buttons -->
            <div>
                <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2">Pilihan Cepat (Preset Template):</label>
                <div class="grid grid-cols-3 gap-2">
                    <button type="button" onclick="applyWaiverPreset('hujan')" class="p-2.5 rounded-xl border border-cyan-200 hover:bg-cyan-50 text-left transition flex flex-col items-start gap-1">
                        <span class="text-xs font-bold text-cyan-900 flex items-center gap-1">🌧️ Hujan Deras</span>
                        <span class="text-[10px] text-cyan-600">Sholat di Kamar</span>
                    </button>
                    <button type="button" onclick="applyWaiverPreset('perpulangan')" class="p-2.5 rounded-xl border border-purple-200 hover:bg-purple-50 text-left transition flex flex-col items-start gap-1">
                        <span class="text-xs font-bold text-purple-900 flex items-center gap-1">🏠 Libur Pulang</span>
                        <span class="text-[10px] text-purple-600">Perpulangan Santri</span>
                    </button>
                    <button type="button" onclick="applyWaiverPreset('teknis')" class="p-2.5 rounded-xl border border-amber-200 hover:bg-amber-50 text-left transition flex flex-col items-start gap-1">
                        <span class="text-xs font-bold text-amber-900 flex items-center gap-1">⚡ Mati Lampu</span>
                        <span class="text-[10px] text-amber-600">Gangguan Mesin</span>
                    </button>
                </div>
            </div>

            <!-- Title -->
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Nama / Judul Pengecualian <span class="text-rose-500">*</span></label>
                <input type="text" name="title" id="waiver_title" required placeholder="Contoh: Sholat Subuh di Kamar (Hujan Deras)" class="w-full text-xs rounded-2xl border-gray-200 focus:border-cyan-500 focus:ring-cyan-500 py-2.5 px-3 font-medium text-gray-800">
            </div>

            <!-- Reason Type & Target Audience Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Kategori Alasan <span class="text-rose-500">*</span></label>
                    <select name="reason_type" id="waiver_reason_type" class="w-full text-xs rounded-2xl border-gray-200 focus:border-cyan-500 focus:ring-cyan-500 py-2.5 px-3 font-medium text-gray-800">
                        <option value="hujan_cuaca">🌧️ Hujan Deras / Cuaca Ekstrem</option>
                        <option value="libur_perpulangan">🏠 Perpulangan Santri (Libur Semester)</option>
                        <option value="kegiatan_pondok">🏆 Kegiatan / Lomba / Acara Pondok</option>
                        <option value="darurat_teknis">⚡ Gangguan Teknis / Mati Lampu</option>
                        <option value="libur_kbm">📚 Libur KBM Kelas</option>
                        <option value="lainnya">📝 Alasan Lainnya</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Sasaran / Target <span class="text-rose-500">*</span></label>
                    <select name="target_audience" id="waiver_target_audience" class="w-full text-xs rounded-2xl border-gray-200 focus:border-cyan-500 focus:ring-cyan-500 py-2.5 px-3 font-medium text-gray-800">
                        <option value="all">Semua (Santri & Guru)</option>
                        <option value="students">Khusus Santri Saja</option>
                        <option value="teachers">Khusus Dewan Guru Saja</option>
                    </select>
                </div>
            </div>

            <!-- Date Range Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Mulai Tanggal <span class="text-rose-500">*</span></label>
                    <input type="date" name="start_date" id="waiver_start_date" value="<?= date('Y-m-d') ?>" required class="w-full text-xs rounded-2xl border-gray-200 focus:border-cyan-500 focus:ring-cyan-500 py-2.5 px-3 font-medium text-gray-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Sampai Tanggal <span class="text-rose-500">*</span></label>
                    <input type="date" name="end_date" id="waiver_end_date" value="<?= date('Y-m-d') ?>" required class="w-full text-xs rounded-2xl border-gray-200 focus:border-cyan-500 focus:ring-cyan-500 py-2.5 px-3 font-medium text-gray-800">
                </div>
            </div>

            <!-- Scope -->
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Ruang Lingkup Presensi Yang Dibebaskan <span class="text-rose-500">*</span></label>
                <select name="scope" id="waiver_scope" onchange="toggleWaiverScope(this.value)" class="w-full text-xs rounded-2xl border-gray-200 focus:border-cyan-500 focus:ring-cyan-500 py-2.5 px-3 font-medium text-gray-800">
                    <option value="all_events">Semua Presensi (KBM, Sholat & Kantor)</option>
                    <option value="category">Berdasarkan Kategori Presensi</option>
                    <option value="specific_event">Khusus 1 Event / Jadwal Tertentu Saja</option>
                </select>
            </div>

            <!-- Category Selector (Conditional) -->
            <div id="waiver_category_container" class="hidden">
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Pilih Kategori Yang Dibebaskan</label>
                <select name="target_category" id="waiver_target_category" class="w-full text-xs rounded-2xl border-gray-200 focus:border-cyan-500 focus:ring-cyan-500 py-2.5 px-3 font-medium text-gray-800">
                    <option value="sholat">Sholat 5 Waktu di Masjid</option>
                    <option value="office">Presensi Kantor (Office)</option>
                    <option value="incidental">Event Insidental</option>
                </select>
            </div>

            <!-- Specific Event Selector (Conditional) -->
            <div id="waiver_event_container" class="hidden">
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Pilih Event / Jadwal Tertentu</label>
                <select name="event_id" id="waiver_event_id" class="w-full text-xs rounded-2xl border-gray-200 focus:border-cyan-500 focus:ring-cyan-500 py-2.5 px-3 font-medium text-gray-800">
                    <option value="">-- Pilih Jadwal Event --</option>
                    <?php if (!empty($events)): ?>
                        <?php foreach ($events as $ev): ?>
                            <option value="<?= $ev['id'] ?>">
                                <?= htmlspecialchars($ev['name']) ?> (<?= htmlspecialchars(ucfirst($ev['category'] ?? 'Event')) ?>)
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <!-- Description -->
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Keterangan Tambahan (Opsional)</label>
                <textarea name="description" id="waiver_description" rows="2" placeholder="Catatan resmi pengasuhan santri..." class="w-full text-xs rounded-2xl border-gray-200 focus:border-cyan-500 focus:ring-cyan-500 py-2 px-3"></textarea>
            </div>

            <div class="bg-cyan-50/80 p-3.5 rounded-2xl border border-cyan-200/60 text-[11px] text-cyan-900 flex items-start gap-2">
                <i class="ri-shield-check-line text-cyan-600 text-base mt-0.5 flex-shrink-0"></i>
                <span class="leading-relaxed">Sistem akan otomatis mengecualikan sesi di atas sehingga santri/guru <strong>tidak tercatat Alpa</strong>. Nilai kedisiplinan tetap adil dan terjaga.</span>
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-gray-100 flex-shrink-0">
                <button type="button" onclick="closeWaiverModal()" class="px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100 rounded-xl transition">Batal</button>
                <button type="submit" class="px-5 py-2.5 bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold rounded-xl transition shadow-sm">
                    Simpan Pengecualian
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Modal Waiver
function openWaiverModal() {
    document.getElementById('modal-waiver').classList.remove('hidden');
}
function closeWaiverModal() {
    document.getElementById('modal-waiver').classList.add('hidden');
}
function toggleWaiverScope(scope) {
    const catBox = document.getElementById('waiver_category_container');
    const evBox = document.getElementById('waiver_event_container');
    if (scope === 'category') {
        catBox.classList.remove('hidden');
        evBox.classList.add('hidden');
    } else if (scope === 'specific_event') {
        catBox.classList.add('hidden');
        evBox.classList.remove('hidden');
    } else {
        catBox.classList.add('hidden');
        evBox.classList.add('hidden');
    }
}
function applyWaiverPreset(type) {
    const today = new Date().toISOString().split('T')[0];
    const startInput = document.getElementById('waiver_start_date');
    const endInput = document.getElementById('waiver_end_date');
    const scopeSelect = document.getElementById('waiver_scope');
    const reasonSelect = document.getElementById('waiver_reason_type');
    const titleInput = document.getElementById('waiver_title');
    const audienceSelect = document.getElementById('waiver_target_audience');
    const catSelect = document.getElementById('waiver_target_category');

    startInput.value = today;
    endInput.value = today;

    if (type === 'hujan') {
        titleInput.value = 'Sholat di Kamar / Asrama (Hujan Deras)';
        reasonSelect.value = 'hujan_cuaca';
        audienceSelect.value = 'all';
        scopeSelect.value = 'category';
        catSelect.value = 'sholat';
        toggleWaiverScope('category');
    } else if (type === 'perpulangan') {
        titleInput.value = 'Perpulangan Santri (Libur Pulang ke Rumah)';
        reasonSelect.value = 'libur_perpulangan';
        audienceSelect.value = 'students';
        scopeSelect.value = 'all_events';
        toggleWaiverScope('all_events');
    } else if (type === 'teknis') {
        titleInput.value = 'Gangguan Mesin Presensi / Mati Lampu';
        reasonSelect.value = 'darurat_teknis';
        audienceSelect.value = 'all';
        scopeSelect.value = 'all_events';
        toggleWaiverScope('all_events');
    }
}
// Modal Permission
function openPermissionModal() {
    resetPermissionModal();
    document.getElementById('modal-permission').classList.remove('hidden');
}
function closePermissionModal() {
    document.getElementById('modal-permission').classList.add('hidden');
}

function toggleDurationType(isFullDay) {
    const contFull = document.getElementById('container_full_day');
    const contPartial = document.getElementById('container_partial_day');
    const lblFull = document.getElementById('label_dur_full');
    const lblPartial = document.getElementById('label_dur_partial');
    const inputStartDate = document.getElementById('perm_start_date');
    const inputEndDate = document.getElementById('perm_end_date');
    const inputPartialDate = document.getElementById('perm_partial_date');

    if (isFullDay == 1 || isFullDay === true) {
        if (contFull) contFull.classList.remove('hidden');
        if (contPartial) contPartial.classList.add('hidden');
        if (lblFull) lblFull.className = "flex items-center gap-2.5 p-3 border rounded-2xl cursor-pointer bg-indigo-50/70 border-indigo-300 text-xs font-bold text-indigo-900 transition";
        if (lblPartial) lblPartial.className = "flex items-center gap-2.5 p-3 border rounded-2xl cursor-pointer hover:bg-gray-50 border-gray-200 text-xs font-bold text-gray-700 transition";
    } else {
        if (contFull) contFull.classList.add('hidden');
        if (contPartial) contPartial.classList.remove('hidden');
        if (lblFull) lblFull.className = "flex items-center gap-2.5 p-3 border rounded-2xl cursor-pointer hover:bg-gray-50 border-gray-200 text-xs font-bold text-gray-700 transition";
        if (lblPartial) lblPartial.className = "flex items-center gap-2.5 p-3 border rounded-2xl cursor-pointer bg-indigo-50/70 border-indigo-300 text-xs font-bold text-indigo-900 transition";

        if (inputPartialDate && inputStartDate) {
            inputStartDate.value = inputPartialDate.value;
            if (inputEndDate) inputEndDate.value = inputPartialDate.value;
        }
        calculateDurationPreview();
    }
}

function syncPartialDate(val) {
    const inputStartDate = document.getElementById('perm_start_date');
    const inputEndDate = document.getElementById('perm_end_date');
    if (inputStartDate) inputStartDate.value = val;
    if (inputEndDate) inputEndDate.value = val;
}

function setQuickTime(start, end) {
    const s = document.getElementById('perm_start_time');
    const e = document.getElementById('perm_end_time');
    if (s) s.value = start;
    if (e) e.value = end;
    calculateDurationPreview();
}

function calculateDurationPreview() {
    const s = document.getElementById('perm_start_time') ? document.getElementById('perm_start_time').value : '';
    const e = document.getElementById('perm_end_time') ? document.getElementById('perm_end_time').value : '';
    const txt = document.getElementById('perm_duration_text');
    if (!txt) return;

    if (!s || !e) {
        txt.innerText = 'Pilih jam mulai & selesai';
        return;
    }

    const [sh, sm] = s.split(':').map(Number);
    const [eh, em] = e.split(':').map(Number);
    let diffMins = (eh * 60 + em) - (sh * 60 + sm);

    if (diffMins <= 0) {
        txt.innerText = 'Waktu selesai harus lebih besar dari mulai';
        return;
    }

    const hours = Math.floor(diffMins / 60);
    const mins = diffMins % 60;
    let durStr = '';
    if (hours > 0) durStr += `${hours} jam `;
    if (mins > 0) durStr += `${mins} menit`;
    txt.innerText = `Durasi: ${durStr.trim()} (${s} - ${e})`;
}

function resetPermissionModal() {
    document.getElementById('modal-permission-title').innerText = 'Form Perizinan Sementara';
    document.getElementById('modal-permission-subtitle').innerText = 'Santri / Guru tidak akan terhitung Alpa selama izin';
    document.getElementById('modal-permission-submit-btn').innerText = 'Simpan Izin';
    document.getElementById('perm_id').value = '';

    const radioStudent = document.getElementById('person_type_student');
    if (radioStudent) radioStudent.checked = true;
    currentType = 'student';

    clearSelectedPerson();
    const permType = document.getElementById('perm_type');
    if (permType) permType.value = 'sakit';

    const durFull = document.getElementById('dur_full_day');
    if (durFull) durFull.checked = true;
    toggleDurationType(1);

    const today = new Date().toISOString().split('T')[0];
    const startDate = document.getElementById('perm_start_date');
    const endDate = document.getElementById('perm_end_date');
    const partialDate = document.getElementById('perm_partial_date');
    if (startDate) startDate.value = today;
    if (endDate) endDate.value = today;
    if (partialDate) partialDate.value = today;

    const sTime = document.getElementById('perm_start_time');
    const eTime = document.getElementById('perm_end_time');
    if (sTime) sTime.value = '09:30';
    if (eTime) eTime.value = '14:00';
    calculateDurationPreview();

    const reason = document.getElementById('perm_reason');
    if (reason) reason.value = '';
}

function editPermission(data) {
    resetPermissionModal();
    document.getElementById('modal-permission-title').innerText = 'Edit Izin / Sakit';
    document.getElementById('modal-permission-subtitle').innerText = 'Perbarui data perizinan santri atau pengajar';
    document.getElementById('modal-permission-submit-btn').innerText = 'Perbarui Izin';

    document.getElementById('perm_id').value = data.id || '';

    const type = data.person_type || 'student';
    if (type === 'teacher') {
        const rTeacher = document.getElementById('person_type_teacher');
        if (rTeacher) rTeacher.checked = true;
    } else {
        const rStudent = document.getElementById('person_type_student');
        if (rStudent) rStudent.checked = true;
    }
    currentType = type;

    if (data.person_id) {
        selectPerson(data.person_id, data.person_name || 'Terpilih');
    }

    const permType = document.getElementById('perm_type');
    if (permType && data.permission_type) {
        permType.value = data.permission_type;
    }

    const isFullDay = (data.is_full_day === undefined || data.is_full_day === null || data.is_full_day == 1);
    if (isFullDay) {
        const rFull = document.getElementById('dur_full_day');
        if (rFull) rFull.checked = true;
        toggleDurationType(1);

        const startDate = document.getElementById('perm_start_date');
        if (startDate && data.start_date) {
            startDate.value = data.start_date;
        }

        const endDate = document.getElementById('perm_end_date');
        if (endDate && data.end_date) {
            endDate.value = data.end_date;
        }
    } else {
        const rPartial = document.getElementById('dur_partial_day');
        if (rPartial) rPartial.checked = true;
        toggleDurationType(0);

        if (data.start_date) {
            const startDate = document.getElementById('perm_start_date');
            const endDate = document.getElementById('perm_end_date');
            const partialDate = document.getElementById('perm_partial_date');
            if (startDate) startDate.value = data.start_date;
            if (endDate) endDate.value = data.start_date;
            if (partialDate) partialDate.value = data.start_date;
        }

        if (data.start_time) {
            const sTime = document.getElementById('perm_start_time');
            if (sTime) sTime.value = data.start_time.substring(0, 5);
        }
        if (data.end_time) {
            const eTime = document.getElementById('perm_end_time');
            if (eTime) eTime.value = data.end_time.substring(0, 5);
        }
        calculateDurationPreview();
    }

    const reason = document.getElementById('perm_reason');
    if (reason) {
        reason.value = data.reason || '';
    }

    document.getElementById('modal-permission').classList.remove('hidden');
}

// Modal Exemption
function openExemptionModal() {
    resetExemptionModal();
    document.getElementById('modal-exemption').classList.remove('hidden');
}
function closeExemptionModal() {
    document.getElementById('modal-exemption').classList.add('hidden');
}

function setExemptionScope(scopeVal) {
    const radios = document.querySelectorAll('input[name="scope"]');
    radios.forEach(r => {
        r.checked = (r.value === scopeVal);
    });
    toggleCustomEventsContainer(scopeVal);
}

function toggleCustomEventsContainer(scopeVal) {
    const container = document.getElementById('custom-events-container');
    if (!container) return;
    if (scopeVal === 'custom') {
        container.classList.remove('hidden');
    } else {
        container.classList.add('hidden');
    }
}

function toggleAllEvents(check) {
    document.querySelectorAll('input[name="event_ids[]"]').forEach(cb => {
        cb.checked = check;
    });
}

const exemptionTeachersData = <?= json_encode($exTeachersList ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

function searchExemptionTeacher(query) {
    const q = (query || '').toLowerCase().trim();
    const box = document.getElementById('exemption_teacher_results');
    const clearBtn = document.getElementById('exemption_teacher_clear');
    if (clearBtn) clearBtn.classList.toggle('hidden', q.length === 0);

    if (q.length < 1) {
        box.innerHTML = '';
        box.classList.add('hidden');
        return;
    }

    const matches = exemptionTeachersData.filter(t =>
        (t.nama || '').toLowerCase().includes(q) || (t.nip || '').toLowerCase().includes(q)
    ).slice(0, 15);

    if (matches.length === 0) {
        box.innerHTML = '<div class="p-3 text-xs text-gray-400 text-center">Guru tidak ditemukan.</div>';
    } else {
        box.innerHTML = matches.map(t => `
            <button type="button"
                    data-id="${t.id}"
                    data-nama="${String(t.nama || '').replace(/"/g, '&quot;')}"
                    onclick="selectExemptionTeacher(this.dataset.id, this.dataset.nama)"
                    class="w-full text-left px-3 py-2 hover:bg-amber-50 text-xs flex items-center justify-between gap-2 transition">
                <span class="font-bold text-gray-900 truncate">${t.nama}</span>
                ${t.is_exempt ? '<span class="text-[10px] font-semibold text-amber-700 bg-amber-100 px-1.5 py-0.5 rounded shrink-0">Sudah Ada</span>' : ''}
            </button>
        `).join('');
    }
    box.classList.remove('hidden');
}

function selectExemptionTeacher(id, nama) {
    document.getElementById('exemption_user_id').value = id;
    document.getElementById('exemption_teacher_search').value = nama;
    document.getElementById('exemption_teacher_badge_text').innerText = 'Dipilih: ' + nama;
    document.getElementById('exemption_teacher_badge').classList.remove('hidden');
    document.getElementById('exemption_teacher_clear').classList.remove('hidden');
    document.getElementById('exemption_teacher_results').classList.add('hidden');
}

function clearExemptionTeacher() {
    document.getElementById('exemption_user_id').value = '';
    document.getElementById('exemption_teacher_search').value = '';
    document.getElementById('exemption_teacher_badge').classList.add('hidden');
    document.getElementById('exemption_teacher_clear').classList.add('hidden');
    document.getElementById('exemption_teacher_results').classList.add('hidden');
}

function validateExemptionForm() {
    if (!document.getElementById('exemption_user_id').value) {
        alert('Silakan cari dan pilih Pengajar / Guru terlebih dahulu.');
        document.getElementById('exemption_teacher_search').focus();
        return false;
    }
    return true;
}

function editExemption(data) {
    openExemptionModal();
    document.getElementById('modal-exemption-title').innerText = 'Edit Dispensasi Guru';
    document.getElementById('modal-exemption-subtitle').innerText = 'Perbarui aturan dan cakupan dispensasi guru';
    
    selectExemptionTeacher(data.user_id, data.nama || '');

    let cat = data.category || 'Guru Senior';
    if (cat === 'Guru Laju / Domisili Luar') cat = 'Domisili Luar Pondok';
    document.getElementById('exemption_category').value = cat;
    document.getElementById('exemption_reason').value = data.reason || '';

    const scope = data.scope || 'all';
    setExemptionScope(scope);

    const eventIds = (data.event_ids || '').split(',').map(s => s.trim());
    document.querySelectorAll('input[name="event_ids[]"]').forEach(cb => {
        cb.checked = eventIds.includes(cb.value);
    });
}

function resetExemptionModal() {
    document.getElementById('modal-exemption-title').innerText = 'Tetapkan Guru Bebas Smart Tap';
    document.getElementById('modal-exemption-subtitle').innerText = 'Dispensasi fleksibel untuk asatidz & pengasuh';
    clearExemptionTeacher();
    document.getElementById('exemption_category').value = 'Guru Senior';
    document.getElementById('exemption_reason').value = '';
    setExemptionScope('all');
    document.querySelectorAll('input[name="event_ids[]"]').forEach(cb => cb.checked = false);
}

let currentType = 'student';
function togglePersonSearch(type) {
    currentType = type;
    clearSelectedPerson();
    document.getElementById('person_search_input').value = '';
    document.getElementById('person_search_results').innerHTML = '';
    document.getElementById('person_search_results').classList.add('hidden');
}

let searchTimer;
function searchPerson(q) {
    clearTimeout(searchTimer);
    if (q.length < 2) {
        document.getElementById('person_search_results').classList.add('hidden');
        return;
    }

    searchTimer = setTimeout(() => {
        fetch('<?= url('/smart-tap/search-person?q=') ?>' + encodeURIComponent(q) + '&type=' + currentType)
            .then(res => res.json())
            .then(data => {
                const box = document.getElementById('person_search_results');
                if (!data || data.length === 0) {
                    box.innerHTML = '<div class="p-3 text-xs text-gray-400 text-center">Nama tidak ditemukan</div>';
                    box.classList.remove('hidden');
                    return;
                }

                let html = '';
                data.forEach(item => {
                    html += `
                        <div onclick="selectPerson(${item.id}, '${item.nama.replace(/'/g, "\\'")}')" class="p-2.5 hover:bg-indigo-50 cursor-pointer text-xs flex items-center justify-between transition">
                            <span class="font-bold text-gray-900">${item.nama}</span>
                            <span class="text-gray-400 text-[11px]">${item.subinfo || item.role || ''}</span>
                        </div>
                    `;
                });
                box.innerHTML = html;
                box.classList.remove('hidden');
            });
    }, 300);
}

function selectPerson(id, name) {
    document.getElementById('selected_person_id').value = id;
    document.getElementById('selected_person_text').innerText = 'Dipilih: ' + name;
    document.getElementById('selected_person_badge').classList.remove('hidden');
    document.getElementById('person_search_results').classList.add('hidden');
    document.getElementById('person_search_input').value = name;
}

function clearSelectedPerson() {
    document.getElementById('selected_person_id').value = '';
    document.getElementById('selected_person_text').innerText = '';
    document.getElementById('selected_person_badge').classList.add('hidden');
    document.getElementById('person_search_input').value = '';
}

let currentPermPeriod = '<?= $defaultPermPeriod ?? "active" ?>';

function setPermPeriod(period) {
    currentPermPeriod = period;
    document.querySelectorAll('.perm-period-tab').forEach(btn => {
        btn.className = 'perm-period-tab px-2.5 py-1 rounded-md transition text-gray-600 hover:text-gray-900';
    });
    const activeBtn = document.getElementById('perm-tab-' + period);
    if (activeBtn) {
        activeBtn.className = 'perm-period-tab px-2.5 py-1 rounded-md transition bg-white text-indigo-700 font-bold shadow-2xs';
    }
    const q = document.getElementById('perm-search') ? document.getElementById('perm-search').value : '';
    filterPermissionsTable(q);
}

function filterPermissionsTable(query) {
    const q = (query || '').toLowerCase().trim();
    const rows = document.querySelectorAll('.perm-row');
    let visible = 0;
    rows.forEach(row => {
        const hay = row.getAttribute('data-search') || '';
        const period = row.getAttribute('data-period') || 'active';
        const periodOk = (currentPermPeriod === 'all') || (period === currentPermPeriod);
        const searchOk = (!q || hay.includes(q));
        if (periodOk && searchOk) {
            row.style.display = '';
            visible++;
        } else {
            row.style.display = 'none';
        }
    });
    const badge = document.getElementById('perm-visible-badge');
    if (badge) {
        badge.innerText = visible + ' Data';
    }
}
function filterExemptionsTable(query) {
    const q = (query || '').toLowerCase().trim();
    const rows = document.querySelectorAll('.exemption-row');
    let visible = 0;
    rows.forEach(row => {
        const hay = row.getAttribute('data-search') || '';
        if (!q || hay.includes(q)) {
            row.style.display = '';
            visible++;
        } else {
            row.style.display = 'none';
        }
    });
    const badge = document.getElementById('exemption-visible-badge');
    if (badge) {
        badge.innerText = visible + ' Guru';
    }
}
</script>

<?php
renderFooter();
?>
