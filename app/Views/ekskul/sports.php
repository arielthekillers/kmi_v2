<?php 
$title = "Olahraga & Kebugaran - KMI";
renderHeader($title); 

function runner_format_hms($seconds) {
    if (!$seconds || $seconds <= 0) return '00:00:00';
    $h = floor($seconds / 3600);
    $m = floor(($seconds % 3600) / 60);
    $s = $seconds % 60;
    return sprintf('%02d:%02d:%02d', $h, $m, $s);
}

function runner_format_pace($seconds) {
    if (!$seconds || $seconds <= 0) return '-';
    $m = floor($seconds / 60);
    $s = $seconds % 60;
    return sprintf('%02d:%02d', $m, $s);
}

function runner_format_speed($km, $seconds) {
    if ($km <= 0 || $seconds <= 0) return '-';
    return number_format($km / ($seconds / 3600), 1) . ' km/jam';
}
?>

<main class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-4 sm:py-6 space-y-4 sm:space-y-5 overflow-x-hidden">

    <!-- Top Bar: Header & Event Dropdown Selector -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="min-w-0">
            <div class="text-[11px] font-bold text-emerald-600 uppercase tracking-widest">EKSKUL &amp; KEBUGARAN</div>
            <h1 class="text-lg sm:text-2xl font-extrabold text-gray-900 tracking-tight mt-0.5">Olahraga &amp; Leaderboard Kebugaran</h1>
            <p class="text-xs text-gray-500 mt-1">Papan peringkat otomatis dari seluruh cabang olahraga aktif, diurutkan dari cabang yang paling diminati.</p>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:flex-wrap lg:flex-nowrap items-center gap-2 w-full lg:w-auto shrink-0">
            <?php if (!empty($events)): ?>
                <div class="relative col-span-2 sm:w-56">
                    <label for="event_selector" class="sr-only">Pilih Event</label>
                    <select id="event_selector" onchange="changeRunnerEvent(this.value)" 
                            class="w-full pl-3 pr-8 py-2 bg-gray-50 hover:bg-gray-100 border border-gray-200 rounded-xl text-xs font-semibold text-gray-800 focus:ring-2 focus:ring-emerald-500 focus:bg-white transition-all cursor-pointer outline-none truncate">
                        <?php foreach ($events as $ev): ?>
                            <option value="<?= $ev['id'] ?>" <?= ($eventId == $ev['id']) ? 'selected' : '' ?>>
                                Event: <?= htmlspecialchars($ev['name']) ?> (<?= htmlspecialchars($ev['sport_type'] ?? 'Lari') ?> &middot; <?= (float)$ev['target_km'] ?>K)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <button type="button" onclick="openRecapSlipModal(<?= (int)$user['id'] ?>)"
                    class="px-3 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0" title="Lihat & Cetak Slip Rekap Aktivitas Saya">
                <i class="ri-file-list-3-line text-sm"></i> Slip Rekap
            </button>

            <?php if ($isAdmin): ?>
                <button type="button" onclick="openModal('modal-manage-groups')" 
                        class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0" title="Kelola Kategori Event">
                    <i class="ri-folder-settings-line text-sm text-gray-500"></i> Kategori Event
                </button>
                <button type="button" onclick="openAddEventModal()" 
                        class="col-span-2 sm:col-span-1 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition-all shadow-sm flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0">
                    <i class="ri-add-line text-sm"></i> Event Baru
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php
        $resolvedTab = ($activeTab === 'admin_panel') ? 'validation' : $activeTab;
    ?>
    <!-- Navigation Tabs -->
    <div class="flex border-b border-gray-200 gap-2 overflow-x-auto">
        <button type="button" onclick="switchRunnerTab('leaderboard')" id="tab-btn-leaderboard"
                class="tab-btn pb-3 px-4 text-sm font-semibold border-b-2 transition-all flex items-center gap-2 whitespace-nowrap <?= ($resolvedTab === 'leaderboard') ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-gray-500 hover:text-gray-700' ?>">
            <i class="ri-trophy-line text-base"></i> Leaderboard
        </button>

        <button type="button" onclick="switchRunnerTab('my_activities')" id="tab-btn-my_activities"
                class="tab-btn pb-3 px-4 text-sm font-semibold border-b-2 transition-all flex items-center gap-2 whitespace-nowrap <?= ($resolvedTab === 'my_activities') ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-gray-500 hover:text-gray-700' ?>">
            <i class="ri-run-line text-base"></i> Aktivitas Saya
            <?php if (!empty($myActivities)): ?>
                <span class="ml-1 px-1.5 py-0.5 text-[10px] bg-emerald-100 text-emerald-700 rounded-full font-bold">
                    <?= count($myActivities) ?>
                </span>
            <?php endif; ?>
        </button>

        <?php if ($canManage): ?>
            <button type="button" onclick="switchRunnerTab('validation')" id="tab-btn-validation"
                    class="tab-btn pb-3 px-4 text-sm font-semibold border-b-2 transition-all flex items-center gap-2 whitespace-nowrap <?= ($resolvedTab === 'validation') ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-gray-500 hover:text-gray-700' ?>">
                <i class="ri-shield-check-line text-base"></i> Validasi
                <?php if (!empty($pendingActivities) && count($pendingActivities) > 0): ?>
                    <span class="ml-1 px-2 py-0.5 text-[10px] bg-amber-500 text-white rounded-full font-extrabold animate-pulse">
                        <?= count($pendingActivities) ?> Pending
                    </span>
                <?php endif; ?>
            </button>
        <?php endif; ?>

        <?php if ($isAdmin): ?>
            <button type="button" onclick="switchRunnerTab('events')" id="tab-btn-events"
                    class="tab-btn pb-3 px-4 text-sm font-semibold border-b-2 transition-all flex items-center gap-2 whitespace-nowrap <?= ($resolvedTab === 'events') ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-gray-500 hover:text-gray-700' ?>">
                <i class="ri-calendar-event-line text-base"></i> Event
                <?php if (!empty($allEvents)): ?>
                    <span class="ml-1 px-1.5 py-0.5 text-[10px] bg-emerald-100 text-emerald-700 rounded-full font-bold">
                        <?= count($allEvents) ?>
                    </span>
                <?php endif; ?>
            </button>

            <button type="button" onclick="switchRunnerTab('approvers')" id="tab-btn-approvers"
                    class="tab-btn pb-3 px-4 text-sm font-semibold border-b-2 transition-all flex items-center gap-2 whitespace-nowrap <?= ($resolvedTab === 'approvers') ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-gray-500 hover:text-gray-700' ?>">
                <i class="ri-user-settings-line text-base"></i> Approver
                <?php if (!empty($managers)): ?>
                    <span class="ml-1 px-1.5 py-0.5 text-[10px] bg-indigo-100 text-indigo-700 rounded-full font-bold">
                        <?= count($managers) ?>
                    </span>
                <?php endif; ?>
            </button>
        <?php endif; ?>
    </div>

    <!-- ======================================================== -->
    <!-- TAB 1: LEADERBOARD (ALL SPORT & LEADERBOARD EVENT)       -->
    <!-- ======================================================== -->
    <div id="tab-content-leaderboard" class="tab-pane <?= ($resolvedTab === 'leaderboard') ? '' : 'hidden' ?> space-y-5">

        <!-- 2 Sub-Tab Switcher: All Sport vs Leaderboard Event -->
        <div class="grid grid-cols-2 sm:inline-flex w-full sm:w-auto p-1 bg-gray-100 rounded-xl border border-gray-200/70 gap-1">
            <button type="button" onclick="switchLeaderboardSubtab('all_sport')" id="subtab-btn-all_sport"
                    class="lb-subtab-btn px-3 sm:px-4 py-2 rounded-lg text-xs font-bold transition bg-white text-emerald-700 shadow-xs flex items-center justify-center gap-1.5">
                <i class="ri-bar-chart-2-line"></i> All Sport
            </button>
            <button type="button" onclick="switchLeaderboardSubtab('event')" id="subtab-btn-event"
                    class="lb-subtab-btn px-3 sm:px-4 py-2 rounded-lg text-xs font-bold transition text-gray-500 hover:text-gray-800 flex items-center justify-center gap-1.5">
                <i class="ri-flag-2-line"></i> Leaderboard Event
            </button>
        </div>

        <!-- SUB-TAB 1A: ALL SPORT LEADERBOARD -->
        <div id="subtab-content-all_sport" class="lb-subtab-pane space-y-5">
        <!-- Multi-Sport Leaderboards (Only sports with approved data, sorted by entry count DESC) -->
        <?php if (empty($sportLeaderboards)): ?>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-10 text-center text-gray-400">
                <i class="ri-trophy-line text-4xl text-gray-300 block mb-2"></i>
                <p class="text-sm font-bold text-gray-700">Belum Ada Data Aktivitas Olahraga yang Disetujui</p>
                <p class="text-xs text-gray-400 mt-1">Cabang olahraga akan otomatis muncul di Leaderboard setelah ada kiriman aktivitas yang disetujui.</p>
            </div>
        <?php else: ?>
            <!-- Quick Sport Filter Pills -->
            <div class="flex items-center gap-2 overflow-x-auto pb-1 sm:flex-wrap">
                <button type="button" onclick="filterSportBoard('all', this)" class="sport-board-pill shrink-0 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 shadow-xs transition">
                    Semua Aktif (<?= count($sportLeaderboards) ?>)
                </button>
                <?php foreach ($sportLeaderboards as $sp): ?>
                    <button type="button" onclick="filterSportBoard('<?= htmlspecialchars($sp['sport_type'], ENT_QUOTES) ?>', this)"
                            class="sport-board-pill shrink-0 px-3 py-1.5 rounded-full text-xs font-semibold bg-white border border-gray-200 text-gray-700 hover:bg-emerald-50 hover:border-emerald-200 transition flex items-center gap-1.5">
                        <i class="pill-icon <?= htmlspecialchars($sp['meta']['icon']) ?> text-emerald-600"></i>
                        <span><?= htmlspecialchars($sp['sport_type']) ?></span>
                        <span class="pill-count px-1.5 py-0.2 rounded-full text-[10px] bg-gray-100 text-gray-600 font-bold"><?= (int)$sp['entry_count'] ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="space-y-5">
                <?php foreach ($sportLeaderboards as $sp):
                    $spName = $sp['sport_type'];
                    $spMetric = $sp['meta']['metric']; // 'distance_duration' or 'duration'
                    $isLari = (strcasecmp($spName, 'Lari') === 0);
                    $isSepeda = (strcasecmp($spName, 'Bersepeda') === 0);
                ?>
                    <div class="sport-leaderboard-card bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden" data-sport="<?= htmlspecialchars($spName) ?>">
                        <div class="px-5 py-3.5 border-b border-gray-100 bg-gray-50/50 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg">
                                    <i class="<?= htmlspecialchars($sp['meta']['icon']) ?>"></i>
                                </span>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-sm sm:text-base font-extrabold text-gray-900"><?= htmlspecialchars($spName) ?></h3>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-600"><?= htmlspecialchars($sp['sport_category']) ?></span>
                                    </div>
                                    <p class="text-[11px] text-gray-500">
                                        <?= (int)$sp['entry_count'] ?> aktivitas tercatat &bull; <?= (int)$sp['participant_count'] ?> peserta
                                    </p>
                                </div>
                            </div>
                            <div class="text-right text-xs font-mono">
                                <?php if ($spMetric === 'distance_duration'): ?>
                                    <span class="font-bold text-emerald-700"><?= number_format((float)$sp['total_km'], 2) ?> KM</span>
                                    <span class="text-gray-400 mx-1">&bull;</span>
                                <?php endif; ?>
                                <span class="text-gray-600 font-semibold"><?= runner_format_hms((int)$sp['total_duration_seconds']) ?></span>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-gray-50/70 text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100">
                                        <th class="py-2.5 px-4 text-center w-12">#</th>
                                        <th class="py-2.5 px-4">Pengajar</th>
                                        <?php if ($isLari): ?>
                                            <th class="py-2.5 px-4 text-right">Total KM</th>
                                            <th class="py-2.5 px-4 text-center">Pace (m/km)</th>
                                            <th class="py-2.5 px-4 text-right">Total Durasi</th>
                                        <?php elseif ($isSepeda): ?>
                                            <th class="py-2.5 px-4 text-right">Total KM</th>
                                            <th class="py-2.5 px-4 text-center">Kecepatan (km/jam)</th>
                                            <th class="py-2.5 px-4 text-right">Total Durasi</th>
                                        <?php else: ?>
                                            <th class="py-2.5 px-4 text-right">Total Durasi</th>
                                        <?php endif; ?>
                                        <th class="py-2.5 px-4 text-center">Event</th>
                                        <th class="py-2.5 px-4 text-center">Sesi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 text-xs sm:text-sm">
                                    <?php $sRank = 1; foreach ($sp['leaders'] as $ld):
                                        $isMeRow = ((int)$ld['user_id'] === (int)$user['id']);
                                        $lPhoto = get_teacher_photo_url($ld['user_id'], $ld['profile_picture'] ?? null);
                                        $avgPace = ((float)$ld['total_km'] > 0) ? (int)round((int)$ld['total_duration_seconds'] / (float)$ld['total_km']) : 0;
                                    ?>
                                        <tr class="hover:bg-slate-50/80 transition <?= $isMeRow ? 'bg-emerald-50/40' : '' ?>">
                                            <td class="py-2.5 px-4 text-center font-bold">
                                                <?php if ($sRank === 1): ?>
                                                    <i class="ri-medal-fill text-xl text-amber-400" title="Juara 1"></i>
                                                <?php elseif ($sRank === 2): ?>
                                                    <i class="ri-medal-fill text-xl text-slate-400" title="Juara 2"></i>
                                                <?php elseif ($sRank === 3): ?>
                                                    <i class="ri-medal-fill text-xl text-amber-700" title="Juara 3"></i>
                                                <?php else: ?>
                                                    <span class="text-xs text-gray-400"><?= $sRank ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-2.5 px-4">
                                                <div class="flex items-center gap-2.5">
                                                    <img src="<?= htmlspecialchars($lPhoto) ?>" alt="<?= htmlspecialchars($ld['nama']) ?>"
                                                         class="w-8 h-8 rounded-full object-cover flex-shrink-0 border border-emerald-200 bg-emerald-50"
                                                         onerror="this.onerror=null; this.src='<?= url('/avatar.php?name=' . urlencode($ld['nama'])) ?>'">
                                                    <div class="min-w-0">
                                                        <div class="font-bold text-gray-900 truncate max-w-[230px]"><?= htmlspecialchars($ld['nama']) ?></div>
                                                        <?php
                                                        $ldSub = !empty($ld['hp'])
                                                            ? $ld['hp']
                                                            : (!empty($ld['nip'])
                                                                ? $ld['nip']
                                                                : ((!empty($ld['username']) && !preg_match('/^\d{16}$/', (string)$ld['username'])) ? $ld['username'] : '-'));
                                                        ?>
                                                        <div class="text-[11px] text-gray-400 font-mono"><?= htmlspecialchars($ldSub) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <?php if ($isLari): ?>
                                                <td class="py-2.5 px-4 text-right font-extrabold text-emerald-700 font-mono"><?= number_format((float)$ld['total_km'], 2) ?> KM</td>
                                                <td class="py-2.5 px-4 text-center font-mono text-gray-700"><?= runner_format_pace($avgPace) ?> /km</td>
                                                <td class="py-2.5 px-4 text-right font-mono text-gray-600"><?= runner_format_hms((int)$ld['total_duration_seconds']) ?></td>
                                            <?php elseif ($isSepeda): ?>
                                                <td class="py-2.5 px-4 text-right font-extrabold text-emerald-700 font-mono"><?= number_format((float)$ld['total_km'], 2) ?> KM</td>
                                                <td class="py-2.5 px-4 text-center font-mono text-gray-700"><?= runner_format_speed((float)$ld['total_km'], (int)$ld['total_duration_seconds']) ?></td>
                                                <td class="py-2.5 px-4 text-right font-mono text-gray-600"><?= runner_format_hms((int)$ld['total_duration_seconds']) ?></td>
                                            <?php else: ?>
                                                <td class="py-2.5 px-4 text-right font-extrabold text-emerald-700 font-mono"><?= runner_format_hms((int)$ld['total_duration_seconds']) ?></td>
                                            <?php endif; ?>
                                            <td class="py-2.5 px-4 text-center">
                                                <span class="px-2 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 text-[11px] font-bold font-mono"><?= (int)($ld['total_events_joined'] ?? 0) ?> Event</span>
                                            </td>
                                            <td class="py-2.5 px-4 text-center">
                                                <span class="px-2 py-0.5 rounded-lg bg-gray-100 text-gray-700 text-xs font-bold font-mono"><?= (int)$ld['session_count'] ?></span>
                                            </td>
                                        </tr>
                                    <?php $sRank++; endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        </div><!-- end subtab-content-all_sport -->

        <!-- SUB-TAB 1B: LEADERBOARD EVENT -->
        <div id="subtab-content-event" class="lb-subtab-pane hidden space-y-5">
        <?php if ($event): ?>
            <!-- Event Hero / Summary Card (Virtual Run Challenge) -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 relative overflow-hidden">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                            <span class="px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100 uppercase tracking-wider">
                                <?= htmlspecialchars($event['sport_type'] ?? 'Lari') ?>
                            </span>
                            <span class="px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-slate-100 text-slate-600 uppercase tracking-wider">
                                <?= htmlspecialchars($event['mode']) ?>
                            </span>
                            <?php if (!empty($event['group_name'])): ?>
                                <span class="px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-gray-100 text-gray-600">
                                    <?= htmlspecialchars($event['group_name']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <h2 class="text-xl md:text-2xl font-bold text-gray-900 tracking-tight">
                            <?= htmlspecialchars($event['name']) ?>
                        </h2>
                        <p class="text-xs text-gray-500 mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span><i class="ri-calendar-line mr-1 text-gray-400"></i><?= date('d M Y', strtotime($event['start_date'])) ?> &ndash; <?= date('d M Y', strtotime($event['end_date'])) ?></span>
                            <span>&bull;</span>
                            <span><i class="ri-flag-2-line mr-1 text-gray-400"></i>Target: <strong><?= (float)$event['target_km'] ?> KM</strong></span>
                            <span>&bull;</span>
                            <span><i class="ri-medal-line mr-1 text-emerald-500"></i>Finisher: <strong class="text-emerald-600"><?= (int)$event['finisher_count'] ?> orang</strong></span>
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        <?php if ($myParticipant): ?>
                            <div class="text-right">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                                    <i class="ri-checkbox-circle-fill text-emerald-600"></i> Anda Terdaftar
                                    <?= $myParticipant['bib_number'] ? '(BIB: ' . htmlspecialchars($myParticipant['bib_number']) . ')' : '' ?>
                                </span>
                                <div class="text-[11px] text-gray-400 mt-1">
                                    Total Lari: <strong class="text-gray-700"><?= number_format($myParticipant['total_km'], 2) ?> KM</strong>
                                </div>
                            </div>
                        <?php else: ?>
                            <button type="button" onclick="openJoinModal(<?= $event['id'] ?>, '<?= htmlspecialchars($event['name'], ENT_QUOTES) ?>', <?= (float)$event['cost'] ?>)"
                                    class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-bold shadow-md hover:shadow-lg transition-all flex items-center gap-2">
                                <i class="ri-user-add-line"></i> Gabung Event Ini
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Leaderboard Table -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                        <i class="ri-bar-chart-grouped-line text-emerald-600"></i>
                        Peringkat Peserta Terdaftar (<?= count($leaderboard) ?> Runner)
                    </h3>
                    <span class="text-[11px] text-gray-400 italic">*Hanya aktivitas yang telah disetujui (Approved) yang dihitung ke Total KM</span>
                </div>

                <?php if (empty($leaderboard)): ?>
                    <div class="p-12 text-center text-gray-400">
                        <i class="ri-run-line text-5xl text-gray-300 block mb-2"></i>
                        <p class="text-sm font-medium">Belum ada peserta yang bergabung di event ini.</p>
                        <p class="text-xs text-gray-400 mt-1">Jadilah yang pertama bergabung dan catat lari Anda!</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50/80 text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100">
                                    <th class="py-3.5 px-4 text-center w-12">#</th>
                                    <th class="py-3.5 px-6">RUNNER</th>
                                    <th class="py-3.5 px-4 text-center">BIB</th>
                                    <th class="py-3.5 px-6 text-right">TOTAL KM</th>
                                    <th class="py-3.5 px-6 text-center">FINISH TARGET</th>
                                    <th class="py-3.5 px-6 text-right">TOTAL DURASI</th>
                                    <th class="py-3.5 px-4 text-center">AKTIVITAS</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                <?php 
                                $rank = 1;
                                foreach ($leaderboard as $row): 
                                    $isMe = ($row['user_id'] == $user['id']);
                                    $targetKm = (float)($event['target_km'] ?? 42.0);
                                    $percent = ($targetKm > 0) ? min(100, round(($row['total_km'] / $targetKm) * 100, 1)) : 0;
                                ?>
                                    <tr class="hover:bg-slate-50/80 transition-colors <?= $isMe ? 'bg-emerald-50/40' : '' ?>">
                                        <!-- Rank (Podium Medali RemixIcon) -->
                                        <td class="py-4 px-4 text-center font-bold text-gray-500">
                                            <?php if ($rank === 1): ?>
                                                <i class="ri-medal-fill text-2xl text-amber-400 inline-block transform hover:scale-110 transition-transform cursor-default" title="Juara 1 (Medali Emas)"></i>
                                            <?php elseif ($rank === 2): ?>
                                                <i class="ri-medal-fill text-2xl text-slate-400 inline-block transform hover:scale-110 transition-transform cursor-default" title="Juara 2 (Medali Perak)"></i>
                                            <?php elseif ($rank === 3): ?>
                                                <i class="ri-medal-fill text-2xl text-amber-700 inline-block transform hover:scale-110 transition-transform cursor-default" title="Juara 3 (Medali Perunggu)"></i>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-xs font-semibold"><?= $rank ?></span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Runner Profile -->
                                        <td class="py-4 px-6">
                                            <?php
                                            $photoSrc = get_teacher_photo_url($row['user_id'], $row['profile_picture'] ?? null);
                                            ?>
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-emerald-500 to-teal-400 text-white font-bold flex items-center justify-center text-sm shadow-sm flex-shrink-0 overflow-hidden ring-2 ring-white">
                                                    <?php if ($photoSrc): ?>
                                                        <img src="<?= htmlspecialchars($photoSrc) ?>" 
                                                             alt="<?= htmlspecialchars($row['nama']) ?>" 
                                                             class="w-full h-full object-cover"
                                                             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex');">
                                                        <span class="w-full h-full items-center justify-center hidden">
                                                            <?= mb_strtoupper(mb_substr($row['nama'], 0, 1)) ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span><?= mb_strtoupper(mb_substr($row['nama'], 0, 1)) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <div class="font-bold text-gray-900 leading-snug flex items-center gap-1.5">
                                                        <?php if ($isAdmin): ?>
                                                            <button type="button" onclick="openUserActivitiesModal(<?= $row['user_id'] ?>, '<?= htmlspecialchars(addslashes($row['nama'])) ?>', <?= $event['id'] ?>)" class="text-left hover:text-emerald-600 hover:underline cursor-pointer">
                                                                <?= htmlspecialchars($row['nama']) ?>
                                                            </button>
                                                        <?php else: ?>
                                                            <?= htmlspecialchars($row['nama']) ?>
                                                        <?php endif; ?>
                                                        <?php if ($isMe): ?>
                                                            <span class="px-1.5 py-0.5 rounded text-[10px] bg-emerald-100 text-emerald-800 font-bold">Saya</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="text-xs text-gray-400 flex flex-wrap items-center gap-1.5 mt-0.5">
                                                        <?php
                                                        $rowSub = !empty($row['hp'])
                                                            ? $row['hp']
                                                            : (!empty($row['nip'])
                                                                ? $row['nip']
                                                                : ((!empty($row['username']) && !preg_match('/^\d{16}$/', (string)$row['username'])) ? $row['username'] : '-'));
                                                        ?>
                                                        <span><?= htmlspecialchars($rowSub) ?></span>
                                                        <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold"
                                                              title="<?= htmlspecialchars($row['joined_events_names'] ?? '') ?>">
                                                            <?= (int)($row['total_events_joined'] ?? 1) ?> Event diikuti
                                                        </span>
                                                        <?php if ($isAdmin || $isManager || $isMe): ?>
                                                            <button type="button" onclick="openRecapSlipModal(<?= (int)$row['user_id'] ?>)"
                                                                    class="px-1.5 py-0.5 rounded bg-gray-100 hover:bg-indigo-100 text-gray-600 hover:text-indigo-700 text-[10px] font-bold transition"
                                                                    title="Lihat Slip Rekap Peserta">
                                                                <i class="ri-file-list-3-line"></i> Slip
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- BIB -->
                                        <td class="py-4 px-4 text-center text-xs font-mono font-medium text-gray-500">
                                            <?= htmlspecialchars($row['bib_number'] ?? '-') ?>
                                        </td>

                                        <!-- Total KM -->
                                        <td class="py-4 px-6 text-right font-extrabold text-base text-gray-900 tracking-tight">
                                            <?= number_format($row['total_km'], 2) ?>
                                            <span class="text-xs font-normal text-gray-400">KM</span>
                                        </td>

                                        <!-- Finish Target -->
                                        <td class="py-4 px-6 text-center">
                                            <?php if (!empty($row['is_finisher'])): ?>
                                                <div class="inline-flex flex-col items-center">
                                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-black shadow-sm">
                                                        #<?= $row['finisher_rank'] ?>
                                                    </span>
                                                    <span class="text-[10px] font-semibold text-emerald-600 mt-1">
                                                        Finish <?= !empty($row['finished_at']) ? date('d M Y', strtotime($row['finished_at'])) : '' ?>
                                                    </span>
                                                </div>
                                            <?php else: ?>
                                                <div class="w-32 mx-auto">
                                                    <div class="flex justify-between text-[10px] text-gray-400 font-bold mb-1">
                                                        <span><?= $percent ?>%</span>
                                                        <span><?= (float)$row['total_km'] ?> / <?= $targetKm ?>K</span>
                                                    </div>
                                                    <div class="w-full bg-gray-100 rounded-full h-1.5 overflow-hidden">
                                                        <div class="bg-emerald-500 h-1.5 rounded-full transition-all" style="width: <?= $percent ?>%"></div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Total Duration -->
                                        <td class="py-4 px-6 text-right font-mono text-xs text-gray-600 font-medium">
                                            <?= runner_format_hms($row['total_duration_seconds']) ?>
                                        </td>

                                        <!-- Total Activity -->
                                        <td class="py-4 px-4 text-center">
                                            <?php if ($isAdmin): ?>
                                                <button type="button" onclick="openUserActivitiesModal(<?= $row['user_id'] ?>, '<?= htmlspecialchars(addslashes($row['nama'])) ?>', <?= $event['id'] ?>)" 
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold font-mono transition shadow-xs group" 
                                                        title="Klik untuk melihat & kelola aktivitas runner ini">
                                                    <i class="ri-list-check-2 text-emerald-600"></i>
                                                    <span><?= (int)$row['activity_count'] ?></span>
                                                </button>
                                            <?php else: ?>
                                                <span class="px-2 py-1 rounded-lg bg-gray-100 text-gray-700 text-xs font-bold font-mono">
                                                    <?= (int)$row['activity_count'] ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php 
                                    $rank++;
                                endforeach; 
                                ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-12 text-center text-gray-400">
                <i class="ri-calendar-event-line text-5xl text-gray-300 block mb-2"></i>
                <p class="text-base font-bold text-gray-700">Belum ada event lari yang dipilih atau aktif.</p>
                <p class="text-xs text-gray-400 mt-1">Silakan pilih event lain dari menu atas atau hubungi Admin untuk membuat event baru.</p>
            </div>
        <?php endif; ?>

        <?php if (!empty($eventComparison['overall'])): ?>
            <!-- Grafik Perbandingan Pencapaian Antar-Event -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 sm:p-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                            <i class="ri-bar-chart-2-line text-indigo-600"></i>
                            Grafik Perbandingan Pencapaian Antar-Event
                        </h3>
                        <p class="text-[11px] text-gray-400">Hanya menampilkan event yang sudah memiliki aktivitas disetujui.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <select id="chart_scope_select" onchange="renderEventComparisonChart()"
                                class="px-3 py-1.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700 outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="me">Pencapaian Saya</option>
                            <option value="overall">Total Seluruh Peserta</option>
                            <?php if (($isAdmin || $isManager) && !empty($eventComparison['by_user'])): ?>
                                <optgroup label="Per Peserta">
                                    <?php foreach ($eventComparison['by_user'] as $cu): ?>
                                        <option value="user_<?= (int)$cu['user_id'] ?>"><?= htmlspecialchars($cu['nama']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                        </select>
                        <select id="chart_metric_select" onchange="renderEventComparisonChart()"
                                class="px-3 py-1.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700 outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="km">Jarak (KM)</option>
                            <option value="minutes">Durasi (Menit)</option>
                        </select>
                    </div>
                </div>
                <div id="eventComparisonEmpty" class="hidden py-8 text-center text-xs text-gray-400 italic">
                    Belum ada pencapaian disetujui pada event manapun untuk pilihan ini.
                </div>
                <div id="eventComparisonWrap" class="h-56 w-full">
                    <canvas id="eventComparisonChart"></canvas>
                </div>
            </div>
        <?php endif; ?>
        </div><!-- end subtab-content-event -->

    </div>

    <!-- ======================================================== -->
    <!-- TAB 2: AKTIVITAS SAYA (Riwayat + Tombol Popup Input)     -->
    <!-- ======================================================== -->
    <div id="tab-content-my_activities" class="tab-pane <?= ($resolvedTab === 'my_activities') ? '' : 'hidden' ?> space-y-6">

        <?php if ($event && $myParticipant): ?>
            <!-- Event Hero Banner (Progress Event Terdaftar) -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100 uppercase tracking-wider">
                                <?= htmlspecialchars($event['mode']) ?>
                            </span>
                            <?php if ($myParticipant['is_finisher']): ?>
                                <span class="px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-amber-100 text-amber-800">
                                    <i class="ri-trophy-fill text-amber-500"></i> Finisher #<?= $myParticipant['finisher_rank'] ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <h2 class="text-lg font-extrabold text-gray-900 tracking-tight">
                            <?= htmlspecialchars($event['name']) ?>
                        </h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Periode: <strong><?= date('d M Y', strtotime($event['start_date'])) ?> &ndash; <?= date('d M Y', strtotime($event['end_date'])) ?></strong>
                            <?= $myParticipant['bib_number'] ? ' &middot; BIB: <strong>' . htmlspecialchars($myParticipant['bib_number']) . '</strong>' : '' ?>
                        </p>
                    </div>

                    <div class="bg-gray-50 border border-gray-100 rounded-xl p-3.5 min-w-[210px]">
                        <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Progres Event</div>
                        <div class="flex items-baseline gap-1 mt-0.5">
                            <span class="text-xl font-black text-emerald-600"><?= number_format($myParticipant['total_km'], 2) ?></span>
                            <span class="text-xs text-gray-400 font-semibold">/ <?= (float)$event['target_km'] ?> KM</span>
                        </div>
                        <?php $myPercent = ($event['target_km'] > 0) ? min(100, round(($myParticipant['total_km'] / $event['target_km']) * 100, 1)) : 0; ?>
                        <div class="w-full bg-gray-200 rounded-full h-1.5 mt-1.5 overflow-hidden">
                            <div class="bg-emerald-500 h-1.5 rounded-full" style="width: <?= $myPercent ?>%"></div>
                        </div>
                        <div class="flex justify-between text-[10px] text-gray-500 font-semibold mt-1">
                            <span><?= $myPercent ?>% tercapai</span>
                            <span><?= runner_format_hms($myParticipant['total_duration_seconds']) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- List: Riwayat Aktivitas Saya -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-100 pb-3 mb-4">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                        <i class="ri-history-line text-emerald-600"></i> Riwayat Aktivitas Saya
                    </h3>
                    <span class="text-xs text-gray-400"><?= count($myActivities) ?> catatan tersimpan</span>
                </div>
                <button type="button" onclick="openModal('modal-submit-activity')"
                        class="w-full sm:w-auto px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center justify-center gap-1.5">
                    <i class="ri-add-line text-sm"></i> Catat Aktivitas
                </button>
            </div>

            <?php if (empty($myActivities)): ?>
                <div class="p-8 text-center text-gray-400">
                    <i class="ri-file-list-line text-4xl text-gray-300 block mb-2"></i>
                    <p class="text-xs font-medium">Belum ada aktivitas olahraga yang disetor.</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Gunakan formulir di atas untuk mencatat aktivitas perdana Anda!</p>
                </div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($myActivities as $act):
                        $actSport = $act['sport_type'] ?: 'Lari';
                        $actMeta = \App\Models\SportModel::getSportMeta($actSport);
                        $actIsDist = ($actMeta['metric'] === 'distance_duration');
                        $actIsSepeda = (strcasecmp($actSport, 'Bersepeda') === 0);
                    ?>
                        <div class="p-4 rounded-xl border border-gray-100 bg-gray-50/50 hover:bg-white hover:border-gray-200 hover:shadow-sm transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                        <i class="<?= htmlspecialchars($actMeta['icon']) ?>"></i>
                                        <?= htmlspecialchars($actSport) ?>
                                    </span>

                                    <span class="font-bold text-gray-900 text-sm">
                                        <?php if ($actIsDist): ?>
                                            <?= number_format((float)$act['distance_km'], 2) ?> KM
                                        <?php else: ?>
                                            <?= runner_format_hms((int)$act['duration_seconds']) ?>
                                        <?php endif; ?>
                                    </span>

                                    <?php if (!empty($act['event_name'])): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-indigo-50 text-indigo-700">
                                            <?= htmlspecialchars($act['event_name']) ?>
                                        </span>
                                    <?php endif; ?>

                                    <!-- Status Badge -->
                                    <?php if ($act['status'] === 'approved'): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 flex items-center gap-1">
                                            <i class="ri-checkbox-circle-fill"></i> Disetujui
                                        </span>
                                    <?php elseif ($act['status'] === 'rejected'): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 flex items-center gap-1" title="<?= htmlspecialchars($act['rejection_reason'] ?? 'Tidak memenuhi syarat') ?>">
                                            <i class="ri-close-circle-fill"></i> Ditolak
                                        </span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 flex items-center gap-1">
                                            <i class="ri-time-line"></i> Menunggu Verifikasi
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="text-xs text-gray-500 mt-1 flex flex-wrap items-center gap-x-2">
                                    <span><?= date('d M Y', strtotime($act['activity_date'])) ?></span>
                                    <span>|</span>
                                    <span>Durasi: <strong><?= runner_format_hms((int)$act['duration_seconds']) ?></strong></span>
                                    <?php if ($actIsDist): ?>
                                        <span>|</span>
                                        <?php if ($actIsSepeda): ?>
                                            <span>Kecepatan: <strong><?= runner_format_speed((float)$act['distance_km'], (int)$act['duration_seconds']) ?></strong></span>
                                        <?php else: ?>
                                            <span>Pace: <strong><?= runner_format_pace((int)$act['pace_seconds']) ?>/km</strong></span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>

                                <?php if (!empty($act['notes'])): ?>
                                    <p class="text-[11px] text-gray-400 italic mt-1"><?= htmlspecialchars($act['notes']) ?></p>
                                <?php endif; ?>

                                <?php if ($act['status'] === 'rejected' && !empty($act['rejection_reason'])): ?>
                                    <p class="text-[11px] text-rose-600 font-semibold mt-1">Alasan ditolak: <?= htmlspecialchars($act['rejection_reason']) ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 self-start sm:self-center">
                                <?php if (!empty($act['strava_url'])): ?>
                                    <a href="<?= htmlspecialchars($act['strava_url']) ?>" target="_blank" 
                                       class="px-2.5 py-1.5 text-orange-600 hover:text-orange-700 bg-orange-50 hover:bg-orange-100 rounded-lg text-xs font-semibold flex items-center gap-1 transition-colors" title="Lihat Link">
                                        <i class="ri-external-link-line text-sm"></i> Link
                                    </a>
                                <?php endif; ?>
                                <?php
                                $actProofs = \App\Models\SportModel::decodeProofImages($act['proof_image'] ?? '');
                                $actProofUrls = array_map(fn($p) => url('/' . ltrim($p, '/')), $actProofs);
                                $actProofUrlsJson = htmlspecialchars(json_encode($actProofUrls, JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
                                foreach ($actProofUrls as $pIdx => $pUrl):
                                ?>
                                    <button type="button" onclick="openProofGalleryModal(<?= $actProofUrlsJson ?>, <?= $pIdx ?>)"
                                            class="px-2.5 py-1.5 text-indigo-600 hover:text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg text-xs font-semibold flex items-center gap-1 transition-colors cursor-pointer" title="Lihat Foto Bukti <?= $pIdx + 1 ?>">
                                        <i class="ri-image-line text-sm"></i> Bukti<?= count($actProofUrls) > 1 ? ' ' . ($pIdx + 1) : '' ?>
                                    </button>
                                <?php endforeach; ?>

                                <button type="button" 
                                        data-act="<?= htmlspecialchars(json_encode($act, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>" 
                                        onclick="openEditActivityModal(JSON.parse(this.dataset.act))"
                                        class="p-2 text-emerald-600 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors" title="Edit Data">
                                    <i class="ri-edit-line text-sm"></i>
                                </button>

                                <form action="<?= url('/ekskul/olahraga/activity/delete') ?>" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus catatan aktivitas ini?');" class="inline">
                                    <input type="hidden" name="activity_id" value="<?= $act['id'] ?>">
                                    <input type="hidden" name="event_id" value="<?= (int)$act['event_id'] ?>">
                                    <input type="hidden" name="redirect_tab" value="my_activities">
                                    <button type="submit" class="p-2 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition-colors" title="Hapus">
                                        <i class="ri-delete-bin-line text-sm"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- ======================================================== -->
    <!-- TAB 3: VALIDASI AKTIVITAS (Admin & Approver)             -->
    <!-- ======================================================== -->
    <?php if ($canManage): ?>
    <div id="tab-content-validation" class="tab-pane <?= ($resolvedTab === 'validation') ? '' : 'hidden' ?> space-y-6">

        <!-- 3A: Validasi Aktivitas Guru (Pending Queue) -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                        <i class="ri-checkbox-multiple-line text-amber-500"></i>
                        Antrean Approval Aktivitas Olahraga
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        <?php if ($isAdmin): ?>
                            Menampilkan semua cabang olahraga yang menunggu persetujuan.
                        <?php else: ?>
                            Cabang yang Anda kelola: <strong><?= in_array('*', $managerSports, true) ? 'Semua Olahraga' : htmlspecialchars(implode(', ', $managerSports)) ?></strong>
                        <?php endif; ?>
                    </p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-extrabold <?= (count($pendingActivities) > 0) ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-600' ?>">
                    <?= count($pendingActivities) ?> Menunggu
                </span>
            </div>

            <?php if (empty($pendingActivities)): ?>
                <div class="p-10 text-center text-gray-400">
                    <i class="ri-shield-check-line text-5xl text-emerald-400 block mb-2"></i>
                    <p class="text-sm font-bold text-gray-700">Semua aktivitas telah divalidasi!</p>
                    <p class="text-xs text-gray-400 mt-1">Tidak ada antrean aktivitas yang menunggu persetujuan saat ini.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/80 text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100">
                                <th class="py-3 px-4">PENGAJAR</th>
                                <th class="py-3 px-4">OLAHRAGA</th>
                                <th class="py-3 px-4">TANGGAL</th>
                                <th class="py-3 px-4">CAPAIAN</th>
                                <th class="py-3 px-4 text-center">BUKTI / STRAVA</th>
                                <th class="py-3 px-4 text-center">AKSI VALIDASI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs">
                            <?php foreach ($pendingActivities as $pAct):
                                $pSport = $pAct['sport_type'] ?: 'Lari';
                                $pMeta = \App\Models\SportModel::getSportMeta($pSport);
                                $pIsDist = ($pMeta['metric'] === 'distance_duration');
                                $pIsSepeda = (strcasecmp($pSport, 'Bersepeda') === 0);
                            ?>
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="py-3 px-4 font-bold text-gray-900">
                                        <?= htmlspecialchars($pAct['nama']) ?>
                                        <?php
                                        $pSub = !empty($pAct['hp'])
                                            ? $pAct['hp']
                                            : (!empty($pAct['nip'])
                                                ? $pAct['nip']
                                                : ((!empty($pAct['username']) && !preg_match('/^\d{16}$/', (string)$pAct['username'])) ? $pAct['username'] : '-'));
                                        ?>
                                        <div class="text-[10px] text-gray-400 font-normal">
                                            <?= htmlspecialchars($pSub) ?>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                            <i class="<?= htmlspecialchars($pMeta['icon']) ?>"></i>
                                            <?= htmlspecialchars($pSport) ?>
                                        </span>
                                        <?php if (!empty($pAct['event_name'])): ?>
                                            <div class="text-[10px] text-indigo-600 font-semibold mt-0.5"><?= htmlspecialchars($pAct['event_name']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4 text-gray-600 whitespace-nowrap">
                                        <?= date('d M Y', strtotime($pAct['activity_date'])) ?>
                                    </td>
                                    <td class="py-3 px-4 font-mono whitespace-nowrap">
                                        <?php if ($pIsDist): ?>
                                            <div class="font-bold text-emerald-600 text-sm"><?= number_format((float)$pAct['distance_km'], 2) ?> KM</div>
                                            <div class="text-[10px] text-gray-500">
                                                <?= runner_format_hms((int)$pAct['duration_seconds']) ?> &bull;
                                                <?= $pIsSepeda ? runner_format_speed((float)$pAct['distance_km'], (int)$pAct['duration_seconds']) : (runner_format_pace((int)$pAct['pace_seconds']) . '/km') ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="font-bold text-emerald-600 text-sm"><?= runner_format_hms((int)$pAct['duration_seconds']) ?></div>
                                            <div class="text-[10px] text-gray-400">Durasi Latihan</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <?php if (!empty($pAct['strava_url'])): ?>
                                                <a href="<?= htmlspecialchars($pAct['strava_url']) ?>" target="_blank" 
                                                   class="inline-flex items-center gap-1 px-2.5 py-1 bg-orange-50 hover:bg-orange-100 text-orange-600 rounded-lg font-bold text-xs transition-colors">
                                                    <i class="ri-external-link-line"></i> Strava
                                                </a>
                                            <?php endif; ?>
                                            <?php
                                            $pActProofs = \App\Models\SportModel::decodeProofImages($pAct['proof_image'] ?? '');
                                            $pActProofUrls = array_map(fn($p) => url('/' . ltrim($p, '/')), $pActProofs);
                                            $pActProofUrlsJson = htmlspecialchars(json_encode($pActProofUrls, JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
                                            foreach ($pActProofUrls as $pIdx => $pUrl):
                                            ?>
                                                <button type="button" onclick="openProofGalleryModal(<?= $pActProofUrlsJson ?>, <?= $pIdx ?>)"
                                                        class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-600 rounded-lg font-bold text-xs transition-colors cursor-pointer">
                                                    <i class="ri-image-line"></i> Foto<?= count($pActProofUrls) > 1 ? ' ' . ($pIdx + 1) : '' ?>
                                                </button>
                                            <?php endforeach; ?>
                                            <?php if (empty($pAct['strava_url']) && empty($pActProofs)): ?>
                                                <span class="text-gray-400 italic">Tidak ada</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <form action="<?= url('/ekskul/olahraga/activity/verify') ?>" method="POST" class="inline">
                                                <input type="hidden" name="activity_id" value="<?= $pAct['id'] ?>">
                                                <input type="hidden" name="status" value="approved">
                                                <input type="hidden" name="event_id" value="<?= (int)$pAct['event_id'] ?>">
                                                <button type="submit" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold text-xs transition-colors shadow-sm" title="Setujui">
                                                    <i class="ri-check-line"></i> Setujui
                                                </button>
                                            </form>

                                            <button type="button" onclick="openRejectModal(<?= $pAct['id'] ?>, '<?= htmlspecialchars($pAct['nama'], ENT_QUOTES) ?>', '<?= htmlspecialchars($pSport, ENT_QUOTES) ?>')"
                                                    class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg font-bold text-xs transition-colors" title="Tolak">
                                                <i class="ri-close-line"></i> Tolak
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>
    <?php endif; ?>

    <!-- ======================================================== -->
    <!-- TAB 3B: MANAJEMEN EVENT OLAHRAGA (Admin Only)            -->
    <!-- ======================================================== -->
    <?php if ($isAdmin): ?>
    <div id="tab-content-events" class="tab-pane <?= ($resolvedTab === 'events') ? '' : 'hidden' ?> space-y-6">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                        <i class="ri-calendar-event-line text-emerald-600"></i>
                        Daftar Event Olahraga (Master Event)
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">Kelola event, cabang olahraga, periode tanggal, dan target pencapaian</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="openModal('modal-manage-groups')" 
                            class="px-3.5 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5">
                        <i class="ri-folder-settings-line text-sm text-gray-500"></i> Kelola Kategori (<?= count($groups) ?>)
                    </button>
                    <button type="button" onclick="openAddEventModal()" 
                            class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition-all shadow-sm flex items-center gap-1.5">
                        <i class="ri-add-line text-sm"></i> Tambah Event Baru
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/80 text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100">
                            <th class="py-3 px-6">NAMA</th>
                            <th class="py-3 px-4">GRUP</th>
                            <th class="py-3 px-4">PERIODE</th>
                            <th class="py-3 px-4 text-center">MODE</th>
                            <th class="py-3 px-4 text-center">BIAYA</th>
                            <th class="py-3 px-4 text-center">TIM</th>
                            <th class="py-3 px-4 text-center">STATUS</th>
                            <th class="py-3 px-6 text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        <?php foreach ($allEvents as $ev): ?>
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-4 px-6 font-bold text-gray-900">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-sm font-bold"><?= htmlspecialchars($ev['name']) ?></span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <?= htmlspecialchars($ev['sport_type'] ?? 'Lari') ?>
                                        </span>
                                    </div>
                                    <div class="text-[10px] text-gray-400 font-normal mt-0.5">
                                        <?= (($ev['sport_category'] ?? 'Kardio & Daya Tahan') === 'Kardio & Daya Tahan') ? 'Target: <strong>' . (float)$ev['target_km'] . ' KM</strong> &middot; ' : '' ?>Peserta: <strong><?= (int)$ev['participant_count'] ?></strong> &middot; Finisher: <strong><?= (int)$ev['finisher_count'] ?></strong>
                                    </div>
                                </td>
                                <td class="py-4 px-4 text-gray-600 font-medium">
                                    <?= htmlspecialchars($ev['group_name'] ?? 'Umum') ?>
                                </td>
                                <td class="py-4 px-4 font-mono text-gray-500 whitespace-nowrap">
                                    <?= $ev['start_date'] ?> &ndash; <br><?= $ev['end_date'] ?>
                                </td>
                                <td class="py-4 px-4 text-center font-bold text-gray-700">
                                    <?= htmlspecialchars($ev['mode']) ?>
                                </td>
                                <td class="py-4 px-4 text-center font-semibold text-gray-600">
                                    <?= ($ev['cost'] > 0) ? 'Rp ' . number_format($ev['cost'], 0, ',', '.') : 'Gratis' ?>
                                </td>
                                <td class="py-4 px-4 text-center text-gray-600">
                                    <?= ucfirst($ev['team_mode'] ?? 'Solo') ?>
                                </td>
                                <td class="py-4 px-4 text-center">
                                    <?php if ($ev['status'] === 'ACTIVE'): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">ACTIVE</span>
                                    <?php elseif ($ev['status'] === 'DRAFT'): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-700">DRAFT</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800"><?= $ev['status'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6 text-center">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button" 
                                                data-ev="<?= htmlspecialchars(json_encode($ev, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>" 
                                                onclick="openEditEventModal(JSON.parse(this.dataset.ev))"
                                                class="text-emerald-600 hover:text-emerald-800 font-bold transition-colors">
                                            Edit
                                        </button>

                                        <form action="<?= url('/ekskul/olahraga/events/delete') ?>" method="POST" onsubmit="return confirm('Hapus event lari ini beserta seluruh data pesertanya?');" class="inline">
                                            <input type="hidden" name="id" value="<?= $ev['id'] ?>">
                                            <button type="submit" class="text-rose-500 hover:text-rose-700 font-bold transition-colors">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ======================================================== -->
    <!-- TAB 4: MANAJEMEN APPROVER OLAHRAGA (Admin Only)          -->
    <!-- ======================================================== -->
    <?php if ($isAdmin): ?>
    <div id="tab-content-approvers" class="tab-pane <?= ($resolvedTab === 'approvers') ? '' : 'hidden' ?> space-y-6">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                        <i class="ri-user-settings-line text-indigo-600"></i>
                        Manajemen Approver Olahraga
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">Tunjuk pengajar aktif sebagai Approver untuk menyetujui kiriman aktivitas (bisa pilih 1, 2, beberapa olahraga, atau Pilih Semua)</p>
                </div>
                <button type="button" onclick="openAddApproverModal()"
                        class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-1.5">
                    <i class="ri-user-add-line"></i> Tambah Approver
                </button>
            </div>

            <div class="p-6">
                <?php if (empty($managers)): ?>
                    <p class="text-xs text-gray-400 italic text-center py-4">Belum ada Approver Olahraga yang ditugaskan. Saat ini hanya Admin yang bisa menyetujui aktivitas.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50/80 text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100">
                                    <th class="py-2.5 px-4">Nama Approver</th>
                                    <th class="py-2.5 px-4">Cabang Olahraga Dikelola</th>
                                    <th class="py-2.5 px-4 text-center w-32">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-xs">
                                <?php foreach ($managers as $mgr): ?>
                                    <tr class="hover:bg-slate-50">
                                        <td class="py-3 px-4 font-bold text-gray-900">
                                            <?= htmlspecialchars($mgr['nama']) ?>
                                            <?php
                                            $mSub = !empty($mgr['hp'])
                                                ? $mgr['hp']
                                                : (!empty($mgr['nip'])
                                                    ? $mgr['nip']
                                                    : ((!empty($mgr['username']) && !preg_match('/^\d{16}$/', (string)$mgr['username'])) ? $mgr['username'] : '-'));
                                            ?>
                                            <div class="text-[10px] text-gray-400 font-normal"><?= htmlspecialchars($mSub) ?></div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="flex flex-wrap gap-1">
                                                <?php if (in_array('*', $mgr['sports_list'], true)): ?>
                                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-800">Semua Olahraga (Select All)</span>
                                                <?php else: ?>
                                                    <?php foreach ($mgr['sports_list'] as $ms): ?>
                                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"><?= htmlspecialchars($ms) ?></span>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <div class="inline-flex items-center gap-2">
                                                <button type="button"
                                                        data-mgr="<?= htmlspecialchars(json_encode($mgr, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>"
                                                        onclick="openEditApproverModal(JSON.parse(this.dataset.mgr))"
                                                        class="text-indigo-600 hover:text-indigo-800 font-bold">Edit</button>
                                                <form action="<?= url('/ekskul/olahraga/managers/delete') ?>" method="POST" onsubmit="return confirm('Hapus akses Approver dari <?= htmlspecialchars(addslashes($mgr['nama'])) ?>?');" class="inline">
                                                    <input type="hidden" name="user_id" value="<?= $mgr['user_id'] ?>">
                                                    <button type="submit" class="text-rose-500 hover:text-rose-700 font-bold">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal Tambah / Edit Approver Olahraga (Admin Only) -->
    <div id="modal-approver" class="fixed inset-0 z-50 hidden bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-3xl w-full p-6 shadow-2xl relative max-h-[90vh] overflow-y-auto">
            <button type="button" onclick="closeModal('modal-approver')" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
                <i class="ri-close-line text-xl"></i>
            </button>

            <h3 id="approver-modal-title" class="text-base font-extrabold text-gray-900 mb-1 flex items-center gap-2">
                <i class="ri-user-settings-line text-indigo-600"></i> Tambah Approver Olahraga
            </h3>
            <p class="text-xs text-gray-500 mb-4">Cari pengajar aktif lalu pilih cabang olahraga yang dapat di-approve.</p>

            <form action="<?= url('/ekskul/olahraga/managers/store') ?>" method="POST" onsubmit="return validateApproverForm()" class="space-y-4">
                <input type="hidden" name="user_id" id="approver_user_id" value="">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                    <div class="relative">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Cari Pengajar Aktif *</label>
                        <div class="relative">
                            <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                            <input type="text" id="approver_teacher_search" autocomplete="off"
                                   placeholder="Ketik minimal 2 huruf nama / NIP..."
                                   oninput="filterApproverTeachers(this.value)"
                                   onfocus="filterApproverTeachers(this.value)"
                                   class="w-full pl-8 pr-8 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm font-medium focus:ring-2 focus:ring-indigo-500 focus:bg-white outline-none">
                            <button type="button" id="approver_clear_teacher" onclick="clearApproverTeacher()" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                <i class="ri-close-circle-fill text-sm"></i>
                            </button>
                        </div>
                        <div id="approver_teacher_results" class="hidden absolute left-0 right-0 mt-1 max-h-56 overflow-y-auto bg-white border border-gray-200 rounded-xl shadow-xl z-50 divide-y divide-gray-100"></div>
                        <p id="approver_teacher_selected_info" class="text-[11px] text-emerald-700 font-semibold mt-1 hidden"></p>
                    </div>

                    <div class="flex items-center justify-between bg-indigo-50/70 border border-indigo-200/80 rounded-xl px-4 py-2.5">
                        <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-indigo-800">
                            <input type="checkbox" name="select_all" value="1" id="manager_select_all" onchange="toggleAllManagerSports(this.checked)" class="rounded text-indigo-600 focus:ring-indigo-500">
                            <span>Pilih Semua Olahraga (Select All)</span>
                        </label>
                    </div>
                </div>

                <div id="manager_sports_grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <?php foreach ($sportCatalog as $catName => $catInfo): ?>
                        <div class="bg-gray-50/70 p-3 rounded-xl border border-gray-200/70">
                            <div class="text-[11px] font-extrabold text-gray-700 mb-2 flex items-center gap-1.5">
                                <i class="<?= htmlspecialchars($catInfo['icon']) ?> text-emerald-600"></i>
                                <?= htmlspecialchars($catName) ?>
                            </div>
                            <div class="space-y-1.5">
                                <?php foreach ($catInfo['sports'] as $spItem): ?>
                                    <label class="flex items-center gap-2 text-xs text-gray-700 cursor-pointer hover:text-indigo-700">
                                        <input type="checkbox" name="sports[]" value="<?= htmlspecialchars($spItem['name']) ?>" class="manager-sport-cb rounded text-indigo-600 focus:ring-indigo-500">
                                        <span><?= htmlspecialchars($spItem['name']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                    <button type="button" onclick="closeModal('modal-approver')" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-bold transition">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                        <i class="ri-save-line"></i> Simpan Approver
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- ======================================================== -->
    <!-- MODAL: INPUT AKTIVITAS OLAHRAGA (POPUP)                  -->
    <!-- ======================================================== -->
    <div id="modal-submit-activity" class="fixed inset-0 z-50 hidden bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl relative max-h-[92vh] overflow-y-auto">
            <button type="button" onclick="closeModal('modal-submit-activity')" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
                <i class="ri-close-line text-xl"></i>
            </button>

            <h3 class="text-base font-extrabold text-gray-900 mb-1 flex items-center gap-2">
                <i class="ri-add-circle-line text-emerald-600 text-lg"></i> Input Aktivitas Olahraga
            </h3>
            <p class="text-xs text-gray-500 mb-4">Sertakan link Strava atau foto bukti untuk validasi Approver/Admin.</p>

            <form action="<?= url('/ekskul/olahraga/activity/store') ?>" method="POST" enctype="multipart/form-data" id="form-submit-activity" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Ikut Event (Opsional)</label>
                        <select id="act_event_id" name="event_id" onchange="onSubmitEventChange(this)" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white outline-none">
                            <option value="0" data-sport="">Aktivitas Reguler (Non-Event)</option>
                            <?php foreach ($events as $evOpt): ?>
                                <option value="<?= $evOpt['id'] ?>" data-sport="<?= htmlspecialchars($evOpt['sport_type'] ?? 'Lari') ?>" <?= ($eventId == $evOpt['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($evOpt['name']) ?> (<?= htmlspecialchars($evOpt['sport_type'] ?? 'Lari') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span id="act_event_lock_hint" class="hidden text-[10px] text-emerald-700 font-semibold mt-1 block">
                            <i class="ri-lock-line"></i> Cabang olahraga otomatis mengikuti event terpilih.
                        </span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Kelompok Olahraga *</label>
                        <select id="act_sport_category" name="sport_category" onchange="onSportCategoryChange('act_sport_category', 'act_sport_type', 'act_distance_fields', 'act_metric_label', 'act_dist')"
                                class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white outline-none">
                            <?php foreach ($sportCatalog as $catName => $catInfo): ?>
                                <option value="<?= htmlspecialchars($catName) ?>"><?= htmlspecialchars($catName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Cabang Olahraga *</label>
                        <select id="act_sport_type" name="sport_type" onchange="onSportTypeChange('act_sport_type', 'act_distance_fields', 'act_metric_label', 'act_dist', 'act_dur', 'act_pace')"
                                class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white outline-none">
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Tanggal *</label>
                        <input type="date" name="activity_date" value="<?= date('Y-m-d') ?>" required
                               class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Durasi (HH:MM:SS) *</label>
                        <input type="text" name="duration" id="act_dur" placeholder="00:45:00" required
                               oninput="calculateSportMetric('act_sport_type', 'act_dist', 'act_dur', 'act_pace')"
                               pattern="([0-9]{1,2}:)?[0-9]{2}:[0-9]{2}"
                               title="Format: HH:MM:SS atau MM:SS (contoh 01:05:30 atau 45:00)"
                               class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium font-mono focus:ring-2 focus:ring-emerald-500 focus:bg-white outline-none">
                        <span class="text-[10px] text-gray-400 mt-0.5 block">Contoh: 00:45:00 untuk 45 menit</span>
                    </div>
                </div>

                <div id="act_distance_fields" class="grid grid-cols-1 md:grid-cols-3 gap-3 p-3.5 rounded-xl bg-emerald-50/40 border border-emerald-100">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Jarak (KM) *</label>
                        <input type="number" step="0.01" min="0.01" name="distance_km" id="act_dist" placeholder="5.25"
                               oninput="calculateSportMetric('act_sport_type', 'act_dist', 'act_dur', 'act_pace')"
                               class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-sm font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1" id="act_metric_label">Pace (otomatis, m/km)</label>
                        <input type="text" name="pace" id="act_pace" placeholder="06:30" readonly
                               class="w-full px-3 py-2 bg-gray-100 border border-gray-200 rounded-xl text-sm font-medium font-mono text-gray-700 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Elevation Gain (m)</label>
                        <input type="number" name="elevation_gain_m" value="0" min="0" placeholder="0"
                               class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-sm font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Link Strava / Aktivitas</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-orange-500">
                                <i class="ri-external-link-line"></i>
                            </div>
                            <input type="url" name="strava_url" placeholder="https://www.strava.com/activities/..."
                                   class="w-full pl-9 pr-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Atau Upload Foto Bukti (Maks. 3 Foto)</label>
                        <input type="file" name="proof_images[]" multiple accept="image/jpeg,image/png,image/webp"
                               onchange="previewMultiProof(this, 'submit-proof-preview')"
                               class="w-full text-xs text-gray-500 bg-gray-50 border border-gray-200 rounded-xl p-1.5 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700">
                        <div id="submit-proof-preview" class="flex flex-wrap gap-2 mt-2"></div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Catatan (opsional)</label>
                    <input type="text" name="notes" placeholder="Lokasi latihan, keterangan sesi, dsb."
                           class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500 focus:bg-white outline-none">
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                    <button type="button" onclick="closeModal('modal-submit-activity')" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-bold transition">
                        Batal
                    </button>
                    <button type="submit" id="btn-submit-activity" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                        <i class="ri-save-line"></i> <span>Simpan &amp; Kirim Aktivitas</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</main>

<!-- ======================================================== -->
<!-- MODAL: GABUNG EVENT LARI                                 -->
<!-- ======================================================== -->
<div id="modal-join-event" class="fixed inset-0 z-50 hidden bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl relative animate-fade-in">
        <button type="button" onclick="closeModal('modal-join-event')" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
            <i class="ri-close-line text-xl"></i>
        </button>

        <div class="text-center mb-5">
            <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-3 text-2xl font-bold">
                <i class="ri-run-line"></i>
            </div>
            <h3 class="text-lg font-extrabold text-gray-900">Gabung Event Lari</h3>
            <p id="join-event-title" class="text-xs text-gray-500 mt-1 font-semibold"></p>
        </div>

        <form action="<?= url('/ekskul/olahraga/join') ?>" method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="event_id" id="join-event-id" value="">

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nomor BIB / Dada (opsional)</label>
                <input type="text" name="bib_number" placeholder="contoh: 087"
                       class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>

            <div id="join-cost-container" class="hidden">
                <label class="block text-xs font-bold text-gray-700 mb-1">Bukti Transfer Biaya (opsional)</label>
                <input type="file" name="payment_proof" accept="image/*"
                       class="w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
            </div>

            <div class="pt-2">
                <button type="submit" 
                        class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-bold shadow-md transition-all">
                    Konfirmasi Gabung Event
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: EDIT AKTIVITAS LARI                               -->
<!-- ======================================================== -->
<div id="modal-edit-activity" class="fixed inset-0 z-50 hidden bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl relative animate-fade-in max-h-[90vh] overflow-y-auto">
        <button type="button" onclick="closeModal('modal-edit-activity')" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
            <i class="ri-close-line text-xl"></i>
        </button>

        <h3 class="text-base font-extrabold text-gray-900 mb-4 flex items-center gap-2">
            <i class="ri-edit-line text-emerald-600"></i> Edit Catatan Aktivitas
        </h3>

        <form action="<?= url('/ekskul/olahraga/activity/update') ?>" method="POST" enctype="multipart/form-data" id="form-edit-activity" class="space-y-4">
            <input type="hidden" name="activity_id" id="edit_act_id">
            <input type="hidden" name="event_id" id="edit_act_event_id" value="<?= $eventId ?>">
            <input type="hidden" name="redirect_tab" id="edit_redirect_tab" value="my_activities">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Kelompok Olahraga</label>
                    <select name="sport_category" id="edit_act_sport_category" onchange="onSportCategoryChange('edit_act_sport_category', 'edit_act_sport_type', 'edit_distance_fields', 'edit_metric_label', 'edit_act_dist')"
                            class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
                        <?php foreach ($sportCatalog as $catName => $catInfo): ?>
                            <option value="<?= htmlspecialchars($catName) ?>"><?= htmlspecialchars($catName) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Cabang Olahraga</label>
                    <select name="sport_type" id="edit_act_sport_type" onchange="onSportTypeChange('edit_act_sport_type', 'edit_distance_fields', 'edit_metric_label', 'edit_act_dist', 'edit_act_dur', 'edit_act_pace')"
                            class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Tanggal</label>
                    <input type="date" name="activity_date" id="edit_act_date" required
                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Durasi (HH:MM:SS)</label>
                    <input type="text" name="duration" id="edit_act_dur" required
                           oninput="calculateSportMetric('edit_act_sport_type', 'edit_act_dist', 'edit_act_dur', 'edit_act_pace')"
                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium font-mono focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
            </div>

            <div id="edit_distance_fields" class="grid grid-cols-1 md:grid-cols-3 gap-3 p-3 rounded-xl bg-emerald-50/40 border border-emerald-100">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Jarak (KM)</label>
                    <input type="number" step="0.01" min="0.01" name="distance_km" id="edit_act_dist"
                           oninput="calculateSportMetric('edit_act_sport_type', 'edit_act_dist', 'edit_act_dur', 'edit_act_pace')"
                           class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-sm font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1" id="edit_metric_label">Pace (m/km)</label>
                    <input type="text" name="pace" id="edit_act_pace" readonly
                           class="w-full px-3 py-2 bg-gray-100 border border-gray-200 rounded-xl text-sm font-medium font-mono text-gray-700 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Kenaikan (m)</label>
                    <input type="number" name="elevation_gain_m" id="edit_act_elev" value="0" min="0"
                           class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-sm font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Link Strava / Aktivitas</label>
                <input type="url" name="strava_url" id="edit_act_strava" placeholder="https://www.strava.com/activities/..."
                       class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Ganti Foto Bukti (opsional, maks. 3 foto)</label>
                <input type="file" name="proof_images[]" multiple accept="image/jpeg,image/png,image/webp"
                       onchange="previewMultiProof(this, 'edit-proof-preview')"
                       class="w-full text-xs text-gray-500 bg-gray-50 border border-gray-200 rounded-xl p-1.5 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700">
                <div id="edit-proof-preview" class="flex flex-wrap gap-2 mt-2"></div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Catatan</label>
                <input type="text" name="notes" id="edit_act_notes"
                       class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>

            <div class="pt-2">
                <button type="submit" id="btn-edit-activity"
                        class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-bold shadow-md transition-all flex items-center justify-center gap-2">
                    <i class="ri-save-line"></i> <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: TOLAK AKTIVITAS DENGAN ALASAN (Admin)            -->
<!-- ======================================================== -->
<div id="modal-reject-activity" class="fixed inset-0 z-50 hidden bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl relative animate-fade-in">
        <button type="button" onclick="closeModal('modal-reject-activity')" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
            <i class="ri-close-line text-xl"></i>
        </button>

        <div class="mb-4">
            <h3 class="text-base font-extrabold text-gray-900">Tolak Aktivitas Lari</h3>
            <p id="reject-subinfo" class="text-xs text-gray-500 mt-1"></p>
        </div>

        <form action="<?= url('/ekskul/olahraga/activity/verify') ?>" method="POST" class="space-y-4">
            <input type="hidden" name="activity_id" id="reject_activity_id" value="">
            <input type="hidden" name="status" value="rejected">
            <input type="hidden" name="event_id" value="<?= $eventId ?>">

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Alasan Penolakan *</label>
                <textarea name="rejection_reason" rows="3" required placeholder="Contoh: Link Strava tidak dapat diakses, atau durasi tidak sesuai dengan rute Strava..."
                          class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-rose-500 outline-none"></textarea>
            </div>

            <div class="pt-2 flex items-center gap-2">
                <button type="button" onclick="closeModal('modal-reject-activity')" class="flex-1 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-bold transition-all">
                    Batal
                </button>
                <button type="submit" class="flex-1 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold transition-all shadow-md">
                    Konfirmasi Tolak
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: KELOLA AKTIVITAS USER RUNNER (Khusus Admin)       -->
<!-- ======================================================== -->
<div id="modal-user-activities" class="fixed inset-0 z-50 hidden bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl relative animate-fade-in max-h-[90vh] flex flex-col">
        <button type="button" onclick="closeModal('modal-user-activities')" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
            <i class="ri-close-line text-xl"></i>
        </button>

        <div class="border-b border-gray-100 pb-3 mb-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold text-gray-900 flex items-center gap-2">
                    <i class="ri-run-line text-emerald-600"></i>
                    <span id="modal-user-act-title">Aktivitas Runner</span>
                </h3>
                <p class="text-xs text-gray-500 mt-0.5" id="modal-user-act-subtitle">Riwayat aktivitas lari</p>
            </div>
            <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700" id="modal-user-act-count">0 Catatan</span>
        </div>

        <div id="modal-user-act-content" class="overflow-y-auto flex-1 space-y-3 pr-1 min-h-[150px]">
            <!-- Dynamic content loaded via JS -->
            <div class="p-8 text-center text-gray-400">
                <i class="ri-loader-4-line text-3xl animate-spin text-emerald-600 block mb-2 mx-auto"></i>
                <p class="text-xs">Memuat catatan lari...</p>
            </div>
        </div>

        <div class="pt-4 border-t border-gray-100 flex justify-end">
            <button type="button" onclick="closeModal('modal-user-activities')" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-bold transition">
                Tutup
            </button>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: TAMBAH / EDIT MASTER EVENT (Admin)                -->
<!-- ======================================================== -->
<div id="modal-add-event" class="fixed inset-0 z-50 hidden bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-2xl relative animate-fade-in max-h-[90vh] overflow-y-auto">
        <button type="button" onclick="closeModal('modal-add-event')" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
            <i class="ri-close-line text-xl"></i>
        </button>

        <h3 id="modal-event-title" class="text-base font-extrabold text-gray-900 mb-4 flex items-center gap-2">
            <i class="ri-calendar-event-line text-emerald-600"></i> Tambah Event Olahraga Baru
        </h3>

        <form action="<?= url('/ekskul/olahraga/events/store') ?>" method="POST" class="space-y-4">
            <input type="hidden" name="id" id="event_form_id" value="">
            <input type="hidden" name="mode" id="event_form_mode" value="MANUAL">

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nama Event *</label>
                <input type="text" name="name" id="event_form_name" required placeholder="Contoh: Asatidz - Active Challenge"
                       class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Cabang Olahraga Event *</label>
                    <select name="sport_type" id="event_form_sport_type" onchange="onEventSportTypeChange()" class="w-full text-xs font-semibold">
                        <?php foreach ($sportCatalog as $catName => $catInfo): ?>
                            <optgroup label="<?= htmlspecialchars($catName) ?>">
                                <?php foreach ($catInfo['sports'] as $spItem): ?>
                                    <option value="<?= htmlspecialchars($spItem['name']) ?>"><?= htmlspecialchars($spItem['name']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Grup Kategori</label>
                    <div class="flex items-center gap-1.5">
                        <select name="group_id" id="event_form_group" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-emerald-500 outline-none">
                            <option value="">Pilih Grup...</option>
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" onclick="openModal('modal-manage-groups')" title="Tambah / Kelola Grup Kategori"
                                class="px-3 py-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-xl text-xs font-bold transition shrink-0 flex items-center gap-1">
                            <i class="ri-add-line"></i> Grup
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Tanggal Mulai *</label>
                    <input type="date" name="start_date" id="event_form_start" value="<?= date('Y-m-01') ?>" required
                           class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Tanggal Berakhir *</label>
                    <input type="date" name="end_date" id="event_form_end" value="<?= date('Y-m-t') ?>" required
                           class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>

                <div id="event_target_km_wrap">
                    <label class="block text-xs font-bold text-gray-700 mb-1">Target Jarak (KM) *</label>
                    <input type="number" step="0.1" min="0" name="target_km" id="event_form_target" value="42.0" required
                           class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Mode Input</label>
                    <div class="w-full px-3.5 py-2 bg-gray-100 border border-gray-200 rounded-xl text-xs font-semibold text-gray-600">
                        MANUAL (Setor Mandiri via Form)
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Biaya Pendaftaran (Rp)</label>
                    <input type="number" name="cost" id="event_form_cost" value="0" placeholder="0 jika Gratis"
                           class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Status Event</label>
                    <select name="status" id="event_form_status" class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-emerald-500 outline-none">
                        <option value="ACTIVE">ACTIVE (Sedang Berlangsung)</option>
                        <option value="DRAFT">DRAFT (Disembunyikan)</option>
                        <option value="CLOSED">CLOSED (Ditutup)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi &amp; Syarat Event (opsional)</label>
                <textarea name="description" id="event_form_desc" rows="2" placeholder="Ketentuan aktivitas, target pencapaian, dsb."
                          class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500 outline-none"></textarea>
            </div>

            <div class="pt-2">
                <button type="submit" 
                        class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-bold shadow-md transition-all">
                    Simpan Data Event
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: KELOLA KATEGORI EVENT (Group Management)          -->
<!-- ======================================================== -->
<div id="modal-manage-groups" class="fixed inset-0 z-50 hidden bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl relative animate-fade-in max-h-[90vh] overflow-y-auto">
        <button type="button" onclick="closeModal('modal-manage-groups')" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
            <i class="ri-close-line text-xl"></i>
        </button>

        <div class="mb-4">
            <h3 class="text-base font-extrabold text-gray-900 flex items-center gap-2">
                <i class="ri-folder-settings-line text-emerald-600"></i> Kelola Kategori Event Lari
            </h3>
            <p class="text-xs text-gray-500 mt-0.5">Kelompokkan event berdasarkan kategori/edisi (misal: Special Edition, Monthly Challenges, Kewajiban Bulanan Guru)</p>
        </div>

        <!-- Form Tambah / Edit Kategori -->
        <div class="bg-gray-50 rounded-xl p-4 border border-gray-200 mb-5">
            <h4 id="group-form-heading" class="text-xs font-bold text-gray-800 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                <i class="ri-add-line text-emerald-600"></i> Tambah Kategori Baru
            </h4>
            <form action="<?= url('/ekskul/olahraga/groups/store') ?>" method="POST" class="space-y-3">
                <input type="hidden" name="id" id="group_form_id" value="">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-gray-700 mb-1">Nama Kategori *</label>
                        <input type="text" name="name" id="group_form_name" required placeholder="Contoh: Special Edition"
                               class="w-full px-3 py-2 bg-white border border-gray-200 rounded-lg text-xs font-semibold focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-700 mb-1">Deskripsi Singkat</label>
                        <input type="text" name="description" id="group_form_desc" placeholder="Keterangan kategori..."
                               class="w-full px-3 py-2 bg-white border border-gray-200 rounded-lg text-xs font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" id="btn-cancel-edit-group" onclick="resetGroupForm()" class="hidden px-3 py-1.5 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg text-xs font-bold transition-all">
                        Batal Edit
                    </button>
                    <button type="submit" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-sm transition-all flex items-center gap-1">
                        <i class="ri-save-line"></i> Simpan Kategori
                    </button>
                </div>
            </form>
        </div>

        <!-- Daftar Kategori Terdaftar -->
        <div>
            <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider mb-2 flex items-center justify-between">
                <span>Daftar Kategori Terdaftar</span>
                <span class="text-[11px] text-gray-400 font-normal"><?= count($groups) ?> Kategori</span>
            </h4>

            <?php if (empty($groups)): ?>
                <p class="text-xs text-gray-400 italic p-4 text-center">Belum ada kategori yang dibuat.</p>
            <?php else: ?>
                <div class="overflow-x-auto border border-gray-100 rounded-xl">
                    <table class="w-full text-left text-xs divide-y divide-gray-100">
                        <thead class="bg-gray-50/80 text-[10px] font-bold text-gray-400 uppercase tracking-wider">
                            <tr>
                                <th class="py-2.5 px-3">NAMA KATEGORI</th>
                                <th class="py-2.5 px-3">DESKRIPSI</th>
                                <th class="py-2.5 px-3 text-center">JUMLAH EVENT</th>
                                <th class="py-2.5 px-3 text-center">AKSI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($groups as $grp): ?>
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="py-2.5 px-3 font-bold text-gray-900">
                                        <?= htmlspecialchars($grp['name']) ?>
                                    </td>
                                    <td class="py-2.5 px-3 text-gray-500">
                                        <?= htmlspecialchars($grp['description'] ?? '-') ?>
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[11px]">
                                            <?= (int)($grp['event_count'] ?? 0) ?> Event
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <div class="inline-flex items-center gap-2">
                                            <button type="button" 
                                                    data-grp="<?= htmlspecialchars(json_encode($grp, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>" 
                                                    onclick="editGroup(JSON.parse(this.dataset.grp))" 
                                                    class="text-emerald-600 hover:text-emerald-800 font-bold transition-colors">
                                                Edit
                                            </button>
                                            <form action="<?= url('/ekskul/olahraga/groups/delete') ?>" method="POST" onsubmit="return confirm('Hapus kategori ini? Event yang terhubung akan diset menjadi Umum.');" class="inline">
                                                <input type="hidden" name="id" value="<?= $grp['id'] ?>">
                                                <button type="submit" class="text-rose-500 hover:text-rose-700 font-bold transition-colors">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    let currentTab = '<?= $activeTab ?>';
    let currentEventId = '<?= $eventId ?>';

    function switchRunnerTab(tabName) {
        currentTab = tabName;
        document.querySelectorAll('.tab-pane').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.tab-btn').forEach(el => {
            el.classList.remove('border-emerald-600', 'text-emerald-600');
            el.classList.add('border-transparent', 'text-gray-500');
        });

        const targetPane = document.getElementById('tab-content-' + tabName);
        const targetBtn = document.getElementById('tab-btn-' + tabName);

        if (targetPane) targetPane.classList.remove('hidden');
        if (targetBtn) {
            targetBtn.classList.remove('border-transparent', 'text-gray-500');
            targetBtn.classList.add('border-emerald-600', 'text-emerald-600');
        }

        // Update URL state without reload
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabName);
        window.history.replaceState({}, '', url);
    }

    function changeRunnerEvent(evId) {
        if (!evId) return;
        window.location.href = '<?= url('/ekskul/olahraga') ?>?event_id=' + evId + '&tab=' + currentTab;
    }

    const SPORT_CATALOG = <?= json_encode($sportCatalog, JSON_UNESCAPED_UNICODE) ?>;

    function isDistanceSport(sportName) {
        return sportName === 'Lari' || sportName === 'Bersepeda';
    }

    function onSportCategoryChange(catSelectId, typeSelectId, distBoxId, metricLabelId, distInputId) {
        const catEl = document.getElementById(catSelectId);
        const typeEl = document.getElementById(typeSelectId);
        if (!catEl || !typeEl) return;
        const cat = SPORT_CATALOG[catEl.value];
        const sports = cat ? (cat.sports || []) : [];
        typeEl.innerHTML = sports.map(s => `<option value="${escapeHtml(s.name)}">${escapeHtml(s.name)}</option>`).join('');
        onSportTypeChange(typeSelectId, distBoxId, metricLabelId, distInputId);
    }

    function onSportTypeChange(typeSelectId, distBoxId, metricLabelId, distInputId, durInputId, paceInputId) {
        const typeEl = document.getElementById(typeSelectId);
        const distBox = document.getElementById(distBoxId);
        const metricLabel = document.getElementById(metricLabelId);
        const distInput = document.getElementById(distInputId);
        if (!typeEl || !distBox) return;

        const sport = typeEl.value;
        const isDist = isDistanceSport(sport);
        distBox.classList.toggle('hidden', !isDist);
        if (distInput) {
            distInput.required = isDist;
            distInput.disabled = !isDist;
            distInput.min = isDist ? '0.01' : '0';
        }
        if (metricLabel) {
            metricLabel.textContent = (sport === 'Bersepeda')
                ? 'Kecepatan (otomatis, km/jam)'
                : 'Pace (otomatis, m/km)';
        }
        if (isDist && durInputId && paceInputId) {
            calculateSportMetric(typeSelectId, distInputId, durInputId, paceInputId);
        }
    }

    function calculateSportMetric(typeSelectId, distId, durId, paceId) {
        const typeEl = document.getElementById(typeSelectId);
        const distEl = document.getElementById(distId);
        const durEl = document.getElementById(durId);
        const paceEl = document.getElementById(paceId);
        if (!distEl || !durEl || !paceEl) return;

        const sport = typeEl ? typeEl.value : 'Lari';
        const dist = parseFloat(distEl.value) || 0;
        const durStr = durEl.value.trim();
        if (dist <= 0 || !durStr) {
            paceEl.value = '';
            return;
        }

        const parts = durStr.split(':').map(p => parseInt(p, 10) || 0);
        let totalSeconds = 0;
        if (parts.length === 3) totalSeconds = (parts[0] * 3600) + (parts[1] * 60) + parts[2];
        else if (parts.length === 2) totalSeconds = (parts[0] * 60) + parts[1];

        if (totalSeconds > 0) {
            if (sport === 'Bersepeda') {
                const speed = dist / (totalSeconds / 3600);
                paceEl.value = speed.toFixed(1) + ' km/jam';
            } else {
                const paceSec = Math.round(totalSeconds / dist);
                const pMin = Math.floor(paceSec / 60);
                const pSec = paceSec % 60;
                paceEl.value = String(pMin).padStart(2, '0') + ':' + String(pSec).padStart(2, '0');
            }
        }
    }

    function switchLeaderboardSubtab(subtab) {
        document.querySelectorAll('.lb-subtab-pane').forEach(p => p.classList.add('hidden'));
        document.querySelectorAll('.lb-subtab-btn').forEach(b => {
            b.classList.remove('bg-white', 'text-emerald-700', 'shadow-xs');
            b.classList.add('text-gray-500', 'hover:text-gray-800');
        });
        const pane = document.getElementById('subtab-content-' + subtab);
        const btn = document.getElementById('subtab-btn-' + subtab);
        if (pane) pane.classList.remove('hidden');
        if (btn) {
            btn.classList.remove('text-gray-500', 'hover:text-gray-800');
            btn.classList.add('bg-white', 'text-emerald-700', 'shadow-xs');
        }
    }

    function filterSportBoard(sportName, btn) {
        document.querySelectorAll('.sport-board-pill').forEach(p => {
            p.classList.remove('bg-emerald-600', 'text-white', 'hover:bg-emerald-700', 'shadow-xs', 'font-bold');
            p.classList.add('bg-white', 'border', 'border-gray-200', 'text-gray-700', 'hover:bg-emerald-50', 'hover:border-emerald-200', 'font-semibold');
            const ic = p.querySelector('.pill-icon');
            if (ic) { ic.classList.remove('text-white'); ic.classList.add('text-emerald-600'); }
            const cnt = p.querySelector('.pill-count');
            if (cnt) { cnt.classList.remove('bg-white/20', 'text-white'); cnt.classList.add('bg-gray-100', 'text-gray-600'); }
        });
        if (btn) {
            btn.classList.remove('bg-white', 'border', 'border-gray-200', 'text-gray-700', 'hover:bg-emerald-50', 'hover:border-emerald-200', 'font-semibold');
            btn.classList.add('bg-emerald-600', 'text-white', 'hover:bg-emerald-700', 'shadow-xs', 'font-bold');
            const ic = btn.querySelector('.pill-icon');
            if (ic) { ic.classList.remove('text-emerald-600'); ic.classList.add('text-white'); }
            const cnt = btn.querySelector('.pill-count');
            if (cnt) { cnt.classList.remove('bg-gray-100', 'text-gray-600'); cnt.classList.add('bg-white/20', 'text-white'); }
        }
        document.querySelectorAll('.sport-leaderboard-card').forEach(card => {
            if (sportName === 'all' || card.dataset.sport === sportName) {
                card.classList.remove('hidden');
            } else {
                card.classList.add('hidden');
            }
        });
    }

    const ACTIVE_TEACHERS = <?= json_encode($allTeachers ?? [], JSON_UNESCAPED_UNICODE) ?>;

    function filterApproverTeachers(query) {
        const box = document.getElementById('approver_teacher_results');
        if (!box) return;
        const q = String(query || '').trim().toLowerCase();
        if (q.length < 2) {
            box.classList.add('hidden');
            box.innerHTML = '';
            return;
        }
        const matches = ACTIVE_TEACHERS.filter(t => {
            const nama = String(t.nama || '').toLowerCase();
            const nip = String(t.nip || '').toLowerCase();
            const uname = String(t.username || '').toLowerCase();
            return nama.includes(q) || nip.includes(q) || uname.includes(q);
        }).slice(0, 15);

        if (matches.length === 0) {
            box.innerHTML = '<div class="px-3.5 py-2.5 text-xs text-gray-400 italic">Pengajar aktif tidak ditemukan</div>';
        } else {
            box.innerHTML = matches.map(t => {
                const idNum = t.hp || t.nip || (t.username && !/^\d{16}$/.test(String(t.username)) ? t.username : '-');
                return `<button type="button" onclick="selectApproverTeacher(${t.id}, '${escapeHtml(t.nama).replace(/'/g, "\\'")}', '${escapeHtml(idNum).replace(/'/g, "\\'")}')"
                    class="w-full text-left px-3.5 py-2 hover:bg-indigo-50 transition flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-gray-900 truncate">${escapeHtml(t.nama)}</span>
                    <span class="text-[11px] font-mono text-gray-400 shrink-0">${escapeHtml(idNum)}</span>
                </button>`;
            }).join('');
        }
        box.classList.remove('hidden');
    }

    function selectApproverTeacher(id, nama, idNum) {
        document.getElementById('approver_user_id').value = id;
        document.getElementById('approver_teacher_search').value = nama;
        document.getElementById('approver_teacher_results').classList.add('hidden');
        document.getElementById('approver_clear_teacher').classList.remove('hidden');
        const infoEl = document.getElementById('approver_teacher_selected_info');
        if (infoEl) {
            infoEl.textContent = 'Terpilih: ' + nama + ' (' + idNum + ')';
            infoEl.classList.remove('hidden');
        }
    }

    function clearApproverTeacher() {
        document.getElementById('approver_user_id').value = '';
        const inp = document.getElementById('approver_teacher_search');
        inp.value = '';
        inp.readOnly = false;
        inp.classList.remove('bg-gray-100');
        document.getElementById('approver_clear_teacher').classList.add('hidden');
        document.getElementById('approver_teacher_results').classList.add('hidden');
        const infoEl = document.getElementById('approver_teacher_selected_info');
        if (infoEl) infoEl.classList.add('hidden');
        inp.focus();
    }

    function openAddApproverModal() {
        document.getElementById('approver-modal-title').innerHTML = '<i class="ri-user-add-line text-indigo-600"></i> Tambah Approver Olahraga';
        clearApproverTeacher();
        const allCb = document.getElementById('manager_select_all');
        if (allCb) allCb.checked = false;
        toggleAllManagerSports(false);
        openModal('modal-approver');
    }

    function openEditApproverModal(mgr) {
        document.getElementById('approver-modal-title').innerHTML = '<i class="ri-edit-line text-indigo-600"></i> Edit Approver Olahraga';
        const mgrId = mgr.hp || mgr.nip || (mgr.username && !/^\d{16}$/.test(String(mgr.username)) ? mgr.username : '-');
        selectApproverTeacher(mgr.user_id, mgr.nama, mgrId);
        const inp = document.getElementById('approver_teacher_search');
        if (inp) {
            inp.readOnly = true;
            inp.classList.add('bg-gray-100');
        }
        document.getElementById('approver_clear_teacher').classList.add('hidden');

        const list = mgr.sports_list || [];
        const isAll = list.includes('*');
        const allCb = document.getElementById('manager_select_all');
        if (allCb) allCb.checked = isAll;
        toggleAllManagerSports(isAll);
        if (!isAll) {
            document.querySelectorAll('.manager-sport-cb').forEach(cb => {
                cb.checked = list.includes(cb.value);
            });
        }
        openModal('modal-approver');
    }

    function validateApproverForm() {
        const uid = document.getElementById('approver_user_id').value;
        if (!uid) {
            alert('Silakan cari dan pilih pengajar aktif terlebih dahulu.');
            return false;
        }
        const allCb = document.getElementById('manager_select_all');
        const anyChecked = Array.from(document.querySelectorAll('.manager-sport-cb')).some(cb => cb.checked);
        if (!(allCb && allCb.checked) && !anyChecked) {
            alert('Pilih minimal 1 cabang olahraga atau centang Pilih Semua.');
            return false;
        }
        return true;
    }

    function toggleAllManagerSports(checked) {
        document.querySelectorAll('.manager-sport-cb').forEach(cb => {
            cb.checked = checked;
            cb.disabled = checked;
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        onSportCategoryChange('act_sport_category', 'act_sport_type', 'act_distance_fields', 'act_metric_label', 'act_dist');
    });

    function calculatePace(distId, durId, paceId) {
        const distEl = document.getElementById(distId);
        const durEl = document.getElementById(durId);
        const paceEl = document.getElementById(paceId);

        if (!distEl || !durEl || !paceEl) return;

        const dist = parseFloat(distEl.value) || 0;
        const durStr = durEl.value.trim();

        if (dist <= 0 || !durStr) return;

        // Parse HH:MM:SS or MM:SS
        const parts = durStr.split(':').map(p => parseInt(p, 10) || 0);
        let totalSeconds = 0;
        if (parts.length === 3) {
            totalSeconds = (parts[0] * 3600) + (parts[1] * 60) + parts[2];
        } else if (parts.length === 2) {
            totalSeconds = (parts[0] * 60) + parts[1];
        }

        if (totalSeconds > 0) {
            const paceSec = Math.round(totalSeconds / dist);
            const pMin = Math.floor(paceSec / 60);
            const pSec = paceSec % 60;
            paceEl.value = String(pMin).padStart(2, '0') + ':' + String(pSec).padStart(2, '0');
        }
    }

    function openModal(id) {
        const m = document.getElementById(id);
        if (m) m.classList.remove('hidden');
    }

    function closeModal(id) {
        const m = document.getElementById(id);
        if (m) m.classList.add('hidden');
    }

    function openJoinModal(eventId, eventName, cost) {
        document.getElementById('join-event-id').value = eventId;
        document.getElementById('join-event-title').textContent = eventName;
        const costContainer = document.getElementById('join-cost-container');
        if (cost > 0) {
            costContainer.classList.remove('hidden');
        } else {
            costContainer.classList.add('hidden');
        }
        openModal('modal-join-event');
    }

    function openRejectModal(activityId, teacherName, distance) {
        document.getElementById('reject_activity_id').value = activityId;
        document.getElementById('reject-subinfo').textContent = 'Guru: ' + teacherName + ' (' + distance + ')';
        openModal('modal-reject-activity');
    }

    function openEditActivityModal(act) {
        document.getElementById('edit_act_id').value = act.id;
        const editEvInput = document.getElementById('edit_act_event_id');
        if (editEvInput) editEvInput.value = act.event_id || 0;
        document.getElementById('edit_act_date').value = act.activity_date;
        const editPreview = document.getElementById('edit-proof-preview');
        if (editPreview) editPreview.innerHTML = '';

        const catSel = document.getElementById('edit_act_sport_category');
        const typeSel = document.getElementById('edit_act_sport_type');
        if (catSel && typeSel) {
            catSel.value = act.sport_category || 'Kardio & Daya Tahan';
            onSportCategoryChange('edit_act_sport_category', 'edit_act_sport_type', 'edit_distance_fields', 'edit_metric_label', 'edit_act_dist');
            typeSel.value = act.sport_type || 'Lari';
            onSportTypeChange('edit_act_sport_type', 'edit_distance_fields', 'edit_metric_label', 'edit_act_dist', 'edit_act_dur', 'edit_act_pace');
        }

        document.getElementById('edit_act_dist').value = act.distance_km;
        
        // Format seconds to HH:MM:SS
        const s = parseInt(act.duration_seconds, 10) || 0;
        const h = String(Math.floor(s / 3600)).padStart(2, '0');
        const m = String(Math.floor((s % 3600) / 60)).padStart(2, '0');
        const sec = String(s % 60).padStart(2, '0');
        document.getElementById('edit_act_dur').value = h + ':' + m + ':' + sec;

        calculateSportMetric('edit_act_sport_type', 'edit_act_dist', 'edit_act_dur', 'edit_act_pace');

        document.getElementById('edit_act_elev').value = act.elevation_gain_m || 0;
        document.getElementById('edit_act_strava').value = act.strava_url || '';
        document.getElementById('edit_act_notes').value = act.notes || '';

        const redTab = document.getElementById('edit_redirect_tab');
        if (redTab && !redTab.dataset.custom) {
            redTab.value = 'my_activities';
        }

        openModal('modal-edit-activity');
    }

    function openEditActivityModalFromLeaderboard(act) {
        const redTab = document.getElementById('edit_redirect_tab');
        if (redTab) {
            redTab.value = 'leaderboard';
            redTab.dataset.custom = '1';
        }
        openEditActivityModal(act);
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function openUserActivitiesModal(userId, userName, eventId) {
        document.getElementById('modal-user-act-title').textContent = 'Aktivitas: ' + userName;
        document.getElementById('modal-user-act-subtitle').textContent = 'Memuat riwayat aktivitas runner...';
        document.getElementById('modal-user-act-count').textContent = '...';
        
        const container = document.getElementById('modal-user-act-content');
        container.innerHTML = `
            <div class="p-8 text-center text-gray-400">
                <i class="ri-loader-4-line text-3xl animate-spin text-emerald-600 block mb-2 mx-auto"></i>
                <p class="text-xs font-medium">Memuat catatan lari...</p>
            </div>
        `;
        openModal('modal-user-activities');

        fetch('<?= url('/ekskul/olahraga/user-activities') ?>?user_id=' + userId + '&event_id=' + eventId)
            .then(res => res.json())
            .then(data => {
                const list = data.activities || [];
                document.getElementById('modal-user-act-count').textContent = list.length + ' Catatan';
                document.getElementById('modal-user-act-subtitle').textContent = 'Riwayat aktivitas lari untuk event ini';

                if (list.length === 0) {
                    container.innerHTML = `
                        <div class="p-8 text-center text-gray-400">
                            <i class="ri-file-list-line text-4xl text-gray-300 block mb-2"></i>
                            <p class="text-xs font-medium">Runner ini belum memiliki catatan aktivitas pada event ini.</p>
                        </div>
                    `;
                    return;
                }

                let html = '';
                list.forEach(act => {
                    let badge = '';
                    if (act.status === 'approved') {
                        badge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 flex items-center gap-1"><i class="ri-checkbox-circle-fill"></i> Disetujui</span>';
                    } else if (act.status === 'rejected') {
                        badge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 flex items-center gap-1"><i class="ri-close-circle-fill"></i> Ditolak</span>';
                    } else {
                        badge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 flex items-center gap-1"><i class="ri-time-line"></i> Menunggu Verifikasi</span>';
                    }

                    const s = parseInt(act.duration_seconds, 10) || 0;
                    const h = String(Math.floor(s / 3600)).padStart(2, '0');
                    const m = String(Math.floor((s % 3600) / 60)).padStart(2, '0');
                    const sec = String(s % 60).padStart(2, '0');
                    const durStr = h + ':' + m + ':' + sec;

                    const ps = parseInt(act.pace_seconds, 10) || 0;
                    const pm = String(Math.floor(ps / 60)).padStart(2, '0');
                    const psec = String(ps % 60).padStart(2, '0');
                    const paceStr = pm + ':' + psec;

                    const actJson = JSON.stringify(act).replace(/"/g, '&quot;');

                    html += `
                        <div class="p-3.5 rounded-xl border border-gray-100 bg-gray-50/60 hover:bg-white hover:border-gray-200 transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-gray-900 text-sm">
                                        ${escapeHtml(act.activity_type)} &middot; ${parseFloat(act.distance_km).toFixed(2)} KM
                                    </span>
                                    ${badge}
                                </div>
                                <div class="text-xs text-gray-500 mt-1 flex flex-wrap items-center gap-x-2">
                                    <span>${act.activity_date}</span>
                                    <span>|</span>
                                    <span>Durasi: <strong>${durStr}</strong></span>
                                    <span>|</span>
                                    <span>Pace: <strong>${paceStr}/km</strong></span>
                                    ${parseInt(act.elevation_gain_m) > 0 ? `<span>|</span><span>Elev: ${act.elevation_gain_m}m</span>` : ''}
                                </div>
                                ${act.notes ? `<p class="text-[11px] text-gray-400 italic mt-1">${escapeHtml(act.notes)}</p>` : ''}
                                ${act.rejection_reason ? `<p class="text-[11px] text-rose-600 font-semibold mt-1">Alasan ditolak: ${escapeHtml(act.rejection_reason)}</p>` : ''}
                            </div>

                            <div class="flex items-center gap-1.5 self-end sm:self-center">
                                ${act.strava_url ? `
                                    <a href="${escapeHtml(act.strava_url)}" target="_blank" class="p-1.5 text-orange-600 hover:text-orange-700 hover:bg-orange-50 rounded-lg text-xs font-semibold flex items-center gap-1 transition" title="Lihat di Strava">
                                        <i class="ri-external-link-line"></i>
                                    </a>
                                ` : ''}
                                ${(Array.isArray(act.proof_images) ? act.proof_images : []).map((imgPath, idx) => {
                                    const allUrlsJson = JSON.stringify(act.proof_images.map(p => '<?= url('/') ?>' + p.replace(/^\/+/, ''))).replace(/"/g, '&quot;');
                                    return `<button type="button" onclick="openProofGalleryModal(${allUrlsJson}, ${idx})" class="px-1.5 py-1 text-indigo-600 hover:bg-indigo-50 rounded-lg text-[11px] font-bold flex items-center gap-0.5 transition cursor-pointer" title="Lihat Foto Bukti ${idx + 1}">
                                        <i class="ri-image-line"></i>${act.proof_images.length > 1 ? idx + 1 : ''}
                                    </button>`;
                                }).join('')}

                                <button type="button" onclick="closeModal('modal-user-activities'); openEditActivityModalFromLeaderboard(${actJson})" class="p-1.5 text-emerald-600 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition" title="Edit Data Lari">
                                    <i class="ri-edit-line text-sm"></i>
                                </button>

                                <form action="<?= url('/ekskul/olahraga/activity/delete') ?>" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus catatan lari ini?');" class="inline">
                                    <input type="hidden" name="activity_id" value="${act.id}">
                                    <input type="hidden" name="event_id" value="${eventId}">
                                    <input type="hidden" name="redirect_tab" value="leaderboard">
                                    <button type="submit" class="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition" title="Hapus">
                                        <i class="ri-delete-bin-line text-sm"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    `;
                });
                container.innerHTML = html;
            })
            .catch(err => {
                container.innerHTML = `
                    <div class="p-8 text-center text-rose-500">
                        <i class="ri-error-warning-line text-3xl block mb-2"></i>
                        <p class="text-xs">Gagal memuat aktivitas runner. Silakan coba lagi.</p>
                    </div>
                `;
            });
    }

    let eventSportTomSelect = null;

    function initEventSportTomSelect() {
        const el = document.getElementById('event_form_sport_type');
        if (!el || typeof TomSelect === 'undefined' || eventSportTomSelect) return;
        eventSportTomSelect = new TomSelect(el, {
            create: false,
            placeholder: 'Cari cabang olahraga...',
            allowEmptyOption: false,
            onChange: () => onEventSportTypeChange()
        });
    }

    function onEventSportTypeChange() {
        const sportVal = eventSportTomSelect
            ? eventSportTomSelect.getValue()
            : (document.getElementById('event_form_sport_type')?.value || 'Lari');
        const cardioSports = (SPORT_CATALOG['Kardio & Daya Tahan']?.sports || []).map(s => s.name.toLowerCase());
        const isCardio = cardioSports.includes(String(sportVal).toLowerCase());
        const wrap = document.getElementById('event_target_km_wrap');
        const input = document.getElementById('event_form_target');
        if (wrap && input) {
            wrap.classList.toggle('hidden', !isCardio);
            input.required = isCardio;
            if (!isCardio) {
                input.value = '0';
            } else if (!parseFloat(input.value)) {
                input.value = '42.0';
            }
        }
    }

    function openAddEventModal() {
        initEventSportTomSelect();
        document.getElementById('modal-event-title').innerHTML = '<i class="ri-calendar-event-line text-emerald-600"></i> Tambah Event Olahraga Baru';
        document.getElementById('event_form_id').value = '';
        document.getElementById('event_form_name').value = '';
        if (eventSportTomSelect) {
            eventSportTomSelect.setValue('Lari', true);
        } else {
            document.getElementById('event_form_sport_type').value = 'Lari';
        }
        document.getElementById('event_form_group').value = '';
        document.getElementById('event_form_target').value = '42.0';
        document.getElementById('event_form_mode').value = 'MANUAL';
        document.getElementById('event_form_cost').value = '0';
        document.getElementById('event_form_status').value = 'ACTIVE';
        document.getElementById('event_form_desc').value = '';
        onEventSportTypeChange();
        openModal('modal-add-event');
    }

    function openEditEventModal(ev) {
        initEventSportTomSelect();
        document.getElementById('modal-event-title').innerHTML = '<i class="ri-edit-line text-emerald-600"></i> Edit Event Olahraga';
        document.getElementById('event_form_id').value = ev.id;
        document.getElementById('event_form_name').value = ev.name;
        const spType = ev.sport_type || 'Lari';
        if (eventSportTomSelect) {
            eventSportTomSelect.setValue(spType, true);
        } else {
            document.getElementById('event_form_sport_type').value = spType;
        }
        document.getElementById('event_form_group').value = ev.group_id || '';
        document.getElementById('event_form_start').value = ev.start_date;
        document.getElementById('event_form_end').value = ev.end_date;
        document.getElementById('event_form_target').value = ev.target_km;
        document.getElementById('event_form_mode').value = 'MANUAL';
        document.getElementById('event_form_cost').value = ev.cost;
        document.getElementById('event_form_status').value = ev.status;
        document.getElementById('event_form_desc').value = ev.description || '';
        onEventSportTypeChange();
        openModal('modal-add-event');
    }

    function editGroup(grp) {
        document.getElementById('group-form-heading').innerHTML = '<i class="ri-edit-line text-emerald-600"></i> Edit Kategori';
        document.getElementById('group_form_id').value = grp.id;
        document.getElementById('group_form_name').value = grp.name;
        document.getElementById('group_form_desc').value = grp.description || '';
        document.getElementById('btn-cancel-edit-group').classList.remove('hidden');
    }

    function resetGroupForm() {
        document.getElementById('group-form-heading').innerHTML = '<i class="ri-add-line text-emerald-600"></i> Tambah Kategori Baru';
        document.getElementById('group_form_id').value = '';
        document.getElementById('group_form_name').value = '';
        document.getElementById('group_form_desc').value = '';
        document.getElementById('btn-cancel-edit-group').classList.add('hidden');
    }

    function onSubmitEventChange(selectEl) {
        if (!selectEl) return;
        const opt = selectEl.options[selectEl.selectedIndex];
        const evSport = opt ? (opt.dataset.sport || '') : '';
        const catSel = document.getElementById('act_sport_category');
        const typeSel = document.getElementById('act_sport_type');
        const hint = document.getElementById('act_event_lock_hint');

        if (parseInt(selectEl.value || '0', 10) > 0 && evSport) {
            for (const [catName, catInfo] of Object.entries(SPORT_CATALOG)) {
                const match = (catInfo.sports || []).find(s => s.name.toLowerCase() === evSport.toLowerCase());
                if (match && catSel && typeSel) {
                    catSel.value = catName;
                    onSportCategoryChange('act_sport_category', 'act_sport_type', 'act_distance_fields', 'act_metric_label', 'act_dist');
                    typeSel.value = match.name;
                    onSportTypeChange('act_sport_type', 'act_distance_fields', 'act_metric_label', 'act_dist', 'act_dur', 'act_pace');
                    catSel.classList.add('pointer-events-none', 'bg-gray-100', 'text-gray-500');
                    typeSel.classList.add('pointer-events-none', 'bg-gray-100', 'text-gray-500');
                    if (hint) hint.classList.remove('hidden');
                    break;
                }
            }
        } else {
            if (catSel) catSel.classList.remove('pointer-events-none', 'bg-gray-100', 'text-gray-500');
            if (typeSel) typeSel.classList.remove('pointer-events-none', 'bg-gray-100', 'text-gray-500');
            if (hint) hint.classList.add('hidden');
        }
    }

    let isCompressingProof = false;

    function compressSingleImageFile(file, maxDim = 1280, quality = 0.75) {
        return new Promise((resolve) => {
            const reader = new FileReader();
            reader.onerror = () => resolve(file);
            reader.onload = (ev) => {
                const img = new Image();
                img.onerror = () => resolve(file);
                img.onload = () => {
                    let w = img.width;
                    let h = img.height;
                    if (w > maxDim || h > maxDim) {
                        if (w >= h) {
                            h = Math.round((h * maxDim) / w);
                            w = maxDim;
                        } else {
                            w = Math.round((w * maxDim) / h);
                            h = maxDim;
                        }
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, w, h);
                    canvas.toBlob((blob) => {
                        if (!blob || blob.size >= file.size) {
                            resolve(file);
                            return;
                        }
                        const baseName = file.name.replace(/\.[^/.]+$/, '');
                        resolve(new File([blob], `${baseName}.jpg`, { type: 'image/jpeg', lastModified: Date.now() }));
                    }, 'image/jpeg', quality);
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    async function previewMultiProof(input, containerId) {
        const box = document.getElementById(containerId);
        if (!box) return;
        const rawFiles = Array.from(input.files || []);
        if (rawFiles.length === 0) {
            box.innerHTML = '';
            return;
        }
        if (rawFiles.length > 3) {
            alert('Maksimal 3 foto bukti aktivitas. Hanya 3 foto pertama yang akan diproses.');
        }

        isCompressingProof = true;
        box.innerHTML = `<div class="flex items-center gap-1.5 text-[11px] font-semibold text-indigo-600 py-1"><i class="ri-loader-4-line animate-spin"></i> Mengompres ${Math.min(rawFiles.length, 3)} foto...</div>`;

        try {
            const selected = rawFiles.slice(0, 3);
            const compressed = await Promise.all(selected.map(f => compressSingleImageFile(f)));

            if (typeof DataTransfer !== 'undefined') {
                const dt = new DataTransfer();
                compressed.forEach(cf => dt.items.add(cf));
                input.files = dt.files;
            }

            box.innerHTML = '';
            compressed.forEach((cf, idx) => {
                const kb = Math.max(1, Math.round(cf.size / 1024));
                const url = URL.createObjectURL(cf);
                const wrap = document.createElement('div');
                wrap.className = 'relative w-14 h-14 rounded-lg overflow-hidden border border-emerald-200 bg-gray-50';
                wrap.innerHTML = `<img src="${url}" class="w-full h-full object-cover" alt="Bukti ${idx + 1}"><span class="absolute bottom-0 inset-x-0 bg-black/65 text-white text-[9px] text-center leading-tight py-0.5">${kb}KB</span>`;
                box.appendChild(wrap);
            });
        } finally {
            isCompressingProof = false;
        }
    }

    function bindUploadLoadingState(formId, btnId) {
        const form = document.getElementById(formId);
        const btn = document.getElementById(btnId);
        if (!form || !btn) return;
        form.addEventListener('submit', (e) => {
            if (isCompressingProof) {
                e.preventDefault();
                alert('Foto masih sedang dikompres, tunggu sebentar lalu klik simpan lagi.');
                return;
            }
            btn.disabled = true;
            btn.classList.add('opacity-75', 'cursor-wait');
            btn.innerHTML = '<i class="ri-loader-4-line animate-spin"></i> <span>Mengunggah &amp; Menyimpan...</span>';
        });
    }

    function fmtHmsClient(totalSec) {
        const s = parseInt(totalSec, 10) || 0;
        const h = String(Math.floor(s / 3600)).padStart(2, '0');
        const m = String(Math.floor((s % 3600) / 60)).padStart(2, '0');
        const sec = String(s % 60).padStart(2, '0');
        return `${h}:${m}:${sec}`;
    }

    function openRecapSlipModal(userId) {
        const body = document.getElementById('recap-slip-body');
        if (!body) return;
        body.innerHTML = `<div class="p-8 text-center text-gray-400 text-xs"><i class="ri-loader-4-line text-2xl animate-spin text-indigo-600 block mb-2"></i>Memuat slip rekap peserta...</div>`;
        openModal('modal-recap-slip');

        fetch('<?= url('/ekskul/olahraga/recap-slip') ?>?user_id=' + encodeURIComponent(userId))
            .then(r => r.json())
            .then(data => {
                if (data.error) {
                    body.innerHTML = `<div class="p-6 text-center text-rose-600 text-xs font-bold">${escapeHtml(data.error)}</div>`;
                    return;
                }
                const u = data.user || {};
                const events = data.events || [];
                const sports = data.sports || [];

                const sportsHtml = sports.length === 0
                    ? `<p class="text-xs text-gray-400 italic">Belum ada aktivitas disetujui pada cabang olahraga manapun.</p>`
                    : `<table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-gray-50 text-[10px] uppercase text-gray-500 border-b border-gray-200">
                                <th class="py-2 px-3">Cabang Olahraga</th>
                                <th class="py-2 px-3 text-center">Sesi</th>
                                <th class="py-2 px-3 text-right">Total Jarak</th>
                                <th class="py-2 px-3 text-right">Total Durasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            ${sports.map(sp => {
                                const isDist = sp.meta && sp.meta.metric === 'distance_duration';
                                return `<tr>
                                    <td class="py-2 px-3 font-bold text-gray-900">${escapeHtml(sp.sport_type)} <span class="text-[10px] text-gray-400 font-normal">(${escapeHtml(sp.sport_category)})</span></td>
                                    <td class="py-2 px-3 text-center font-mono">${parseInt(sp.session_count, 10)}</td>
                                    <td class="py-2 px-3 text-right font-mono">${isDist ? parseFloat(sp.total_km).toFixed(2) + ' KM' : '-'}</td>
                                    <td class="py-2 px-3 text-right font-mono font-semibold">${fmtHmsClient(sp.total_duration_seconds)}</td>
                                </tr>`;
                            }).join('')}
                        </tbody>
                    </table>`;

                const eventsHtml = events.length === 0
                    ? `<p class="text-xs text-gray-400 italic">Belum pernah bergabung pada event manapun.</p>`
                    : `<table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-gray-50 text-[10px] uppercase text-gray-500 border-b border-gray-200">
                                <th class="py-2 px-3">Nama Event</th>
                                <th class="py-2 px-3">Cabang</th>
                                <th class="py-2 px-3 text-right">Capaian</th>
                                <th class="py-2 px-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            ${events.map(ev => {
                                const statusBadge = parseInt(ev.is_finisher, 10) === 1
                                    ? `<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Finisher #${ev.finisher_rank || '-'}</span>`
                                    : `<span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 text-[10px] font-semibold">Peserta</span>`;
                                return `<tr>
                                    <td class="py-2 px-3 font-bold text-gray-900">${escapeHtml(ev.event_name)}<div class="text-[10px] text-gray-400 font-normal">${escapeHtml(ev.start_date)} s.d. ${escapeHtml(ev.end_date)}</div></td>
                                    <td class="py-2 px-3">${escapeHtml(ev.sport_type)}</td>
                                    <td class="py-2 px-3 text-right font-mono">${parseFloat(ev.total_km || 0).toFixed(2)} / ${parseFloat(ev.target_km || 0)} KM<div class="text-[10px] text-gray-400">${fmtHmsClient(ev.total_duration_seconds)}</div></td>
                                    <td class="py-2 px-3 text-center">${statusBadge}</td>
                                </tr>`;
                            }).join('')}
                        </tbody>
                    </table>`;

                body.innerHTML = `
                    <div id="recap-slip-printable" class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-200">
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Slip Rekap Aktivitas Olahraga Guru</div>
                                <h4 class="text-base font-extrabold text-gray-900">${escapeHtml(u.nama || '-')}</h4>
                                <p class="text-xs text-gray-500">No. HP: ${escapeHtml(u.hp || u.nip || (u.username && !/^\d{16}$/.test(String(u.username)) ? u.username : '-'))} ${u.jabatan ? '&bull; ' + escapeHtml(u.jabatan) : ''}</p>
                            </div>
                            <div class="text-right text-[10px] text-gray-400">
                                <div>Total Event: <strong class="text-gray-700">${events.length}</strong></div>
                                <div>Cabang Aktif: <strong class="text-gray-700">${sports.length}</strong></div>
                                <div>Dicetak: ${escapeHtml(data.generated_at || '')}</div>
                            </div>
                        </div>
                        <div>
                            <h5 class="text-xs font-extrabold text-gray-800 uppercase tracking-wider mb-2">Rekap Per Cabang Olahraga</h5>
                            <div class="border border-gray-200 rounded-xl overflow-x-auto">${sportsHtml}</div>
                        </div>
                        <div>
                            <h5 class="text-xs font-extrabold text-gray-800 uppercase tracking-wider mb-2">Riwayat Event yang Diikuti</h5>
                            <div class="border border-gray-200 rounded-xl overflow-x-auto">${eventsHtml}</div>
                        </div>
                    </div>
                `;
            })
            .catch(() => {
                body.innerHTML = `<div class="p-6 text-center text-rose-600 text-xs font-bold">Gagal memuat slip rekap.</div>`;
            });
    }

    function printRecapSlip() {
        const el = document.getElementById('recap-slip-printable');
        if (!el) return;
        const win = window.open('', '_blank', 'width=820,height=650');
        if (!win) return;
        win.document.write(`<!DOCTYPE html><html><head><title>Slip Rekap Aktivitas Olahraga</title><script src="https://cdn.tailwindcss.com"><\/script></head><body class="p-6 bg-white">${el.innerHTML}<script>setTimeout(() => { window.print(); }, 400);<\/script></body></html>`);
        win.document.close();
    }

    const EVENT_COMPARISON_DATA = <?= json_encode($eventComparison ?? ['overall' => [], 'by_user' => [], 'current_user_id' => 0], JSON_UNESCAPED_UNICODE) ?>;
    let eventComparisonChartInstance = null;
    let chartScopeInitialized = false;

    function renderEventComparisonChart() {
        const canvas = document.getElementById('eventComparisonChart');
        const wrap = document.getElementById('eventComparisonWrap');
        const emptyEl = document.getElementById('eventComparisonEmpty');
        const scopeSel = document.getElementById('chart_scope_select');
        const metricSel = document.getElementById('chart_metric_select');
        if (!canvas || typeof Chart === 'undefined') return;

        const byUser = EVENT_COMPARISON_DATA.by_user || [];
        const overall = EVENT_COMPARISON_DATA.overall || [];
        const myId = parseInt(EVENT_COMPARISON_DATA.current_user_id || 0, 10);
        const myEntry = byUser.find(u => parseInt(u.user_id, 10) === myId);

        if (!chartScopeInitialized && scopeSel) {
            chartScopeInitialized = true;
            if (!myEntry || !(myEntry.events || []).length) {
                scopeSel.value = 'overall';
            }
        }

        const scopeVal = scopeSel ? scopeSel.value : 'overall';
        const metricVal = metricSel ? metricSel.value : 'km';

        let items = [];
        if (scopeVal === 'me') {
            items = myEntry ? (myEntry.events || []) : [];
        } else if (scopeVal.startsWith('user_')) {
            const targetId = parseInt(scopeVal.replace('user_', ''), 10);
            const found = byUser.find(u => parseInt(u.user_id, 10) === targetId);
            items = found ? (found.events || []) : [];
        } else {
            items = overall;
        }

        items = items.filter(it => parseInt(it.approved_count || 0, 10) > 0);

        if (items.length === 0) {
            if (wrap) wrap.classList.add('hidden');
            if (emptyEl) emptyEl.classList.remove('hidden');
            if (eventComparisonChartInstance) {
                eventComparisonChartInstance.destroy();
                eventComparisonChartInstance = null;
            }
            return;
        }
        if (wrap) wrap.classList.remove('hidden');
        if (emptyEl) emptyEl.classList.add('hidden');

        if (eventComparisonChartInstance) eventComparisonChartInstance.destroy();

        const isKm = (metricVal === 'km');
        const labels = items.map(e => `${e.name} (${e.sport_type})`);
        const values = items.map(e => isKm
            ? parseFloat(parseFloat(e.total_km || 0).toFixed(2))
            : Math.round((parseInt(e.total_duration_seconds || 0, 10)) / 60)
        );

        eventComparisonChartInstance = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: isKm ? 'Total Jarak (KM)' : 'Total Durasi (Menit)',
                    data: values,
                    backgroundColor: isKm ? 'rgba(16, 185, 129, 0.8)' : 'rgba(99, 102, 241, 0.8)',
                    borderColor: isKm ? 'rgb(5, 150, 105)' : 'rgb(79, 70, 229)',
                    borderWidth: 1,
                    borderRadius: 8,
                    maxBarThickness: 56
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const item = items[ctx.dataIndex];
                                const kmStr = parseFloat(item.total_km || 0).toFixed(2) + ' KM';
                                const durStr = fmtHmsClient(item.total_duration_seconds || 0);
                                const cnt = parseInt(item.approved_count || 0, 10);
                                return `${kmStr} • ${durStr} • ${cnt} sesi`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: { display: true, text: isKm ? 'KM' : 'Menit', font: { size: 11, weight: 'bold' } }
                    },
                    x: {
                        ticks: { font: { size: 11 } }
                    }
                }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initEventSportTomSelect();
        onEventSportTypeChange();
        onSubmitEventChange(document.getElementById('act_event_id'));
        renderEventComparisonChart();
        bindUploadLoadingState('form-submit-activity', 'btn-submit-activity');
        bindUploadLoadingState('form-edit-activity', 'btn-edit-activity');
    });
</script>

<!-- MODAL: SLIP REKAP AKTIVITAS PESERTA -->
<div id="modal-recap-slip" class="fixed inset-0 z-50 hidden bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl relative max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
            <h3 class="text-base font-extrabold text-gray-900 flex items-center gap-2">
                <i class="ri-file-list-3-line text-indigo-600"></i> Slip Rekap Pencapaian Peserta
            </h3>
            <div class="flex items-center gap-2">
                <button type="button" onclick="printRecapSlip()" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold flex items-center gap-1 transition">
                    <i class="ri-printer-line"></i> Cetak / PDF
                </button>
                <button type="button" onclick="closeModal('modal-recap-slip')" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="ri-close-line text-xl"></i>
                </button>
            </div>
        </div>
        <div id="recap-slip-body"></div>
    </div>
</div>

<!-- MODAL: LIGHTBOX FOTO BUKTI AKTIVITAS -->
<div id="modal-proof-gallery" class="fixed inset-0 z-[60] hidden bg-black/85 backdrop-blur-sm flex items-center justify-center p-4" onclick="if(event.target===this) closeModal('modal-proof-gallery')">
    <div class="relative max-w-4xl w-full flex flex-col items-center">
        <div class="w-full flex items-center justify-between text-white mb-2 px-1">
            <span id="proof-gallery-counter" class="text-xs font-bold bg-white/10 px-3 py-1 rounded-full">1 / 1</span>
            <button type="button" onclick="closeModal('modal-proof-gallery')" class="w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition">
                <i class="ri-close-line text-xl"></i>
            </button>
        </div>
        <div class="relative w-full flex items-center justify-center bg-black/40 rounded-2xl overflow-hidden border border-white/10">
            <button type="button" id="proof-gallery-prev" onclick="stepProofGallery(-1)" class="hidden absolute left-3 z-10 w-10 h-10 rounded-full bg-black/60 hover:bg-black/80 text-white flex items-center justify-center transition">
                <i class="ri-arrow-left-s-line text-2xl"></i>
            </button>
            <img id="proof-gallery-img" src="" alt="Bukti Aktivitas" class="max-h-[78vh] w-auto object-contain select-none">
            <button type="button" id="proof-gallery-next" onclick="stepProofGallery(1)" class="hidden absolute right-3 z-10 w-10 h-10 rounded-full bg-black/60 hover:bg-black/80 text-white flex items-center justify-center transition">
                <i class="ri-arrow-right-s-line text-2xl"></i>
            </button>
        </div>
        <div id="proof-gallery-thumbs" class="flex items-center gap-2 mt-3 overflow-x-auto max-w-full"></div>
    </div>
</div>

<script>
    let proofGalleryImages = [];
    let proofGalleryIndex = 0;

    function openProofGalleryModal(images, startIndex = 0) {
        if (!Array.isArray(images) || images.length === 0) return;
        proofGalleryImages = images;
        proofGalleryIndex = Math.max(0, Math.min(startIndex, images.length - 1));
        renderProofGallery();
        openModal('modal-proof-gallery');
    }

    function stepProofGallery(delta) {
        if (proofGalleryImages.length <= 1) return;
        proofGalleryIndex = (proofGalleryIndex + delta + proofGalleryImages.length) % proofGalleryImages.length;
        renderProofGallery();
    }

    function renderProofGallery() {
        const img = document.getElementById('proof-gallery-img');
        const counter = document.getElementById('proof-gallery-counter');
        const prevBtn = document.getElementById('proof-gallery-prev');
        const nextBtn = document.getElementById('proof-gallery-next');
        const thumbs = document.getElementById('proof-gallery-thumbs');
        if (!img) return;

        img.src = proofGalleryImages[proofGalleryIndex];
        if (counter) counter.textContent = `${proofGalleryIndex + 1} / ${proofGalleryImages.length}`;
        const multi = proofGalleryImages.length > 1;
        if (prevBtn) prevBtn.classList.toggle('hidden', !multi);
        if (nextBtn) nextBtn.classList.toggle('hidden', !multi);

        if (thumbs) {
            thumbs.innerHTML = multi ? proofGalleryImages.map((u, idx) => `
                <button type="button" onclick="proofGalleryIndex=${idx}; renderProofGallery();" class="w-12 h-12 rounded-lg overflow-hidden border-2 ${idx === proofGalleryIndex ? 'border-emerald-400' : 'border-transparent opacity-60 hover:opacity-100'} transition">
                    <img src="${escapeHtml(u)}" class="w-full h-full object-cover" alt="Thumb ${idx + 1}">
                </button>
            `).join('') : '';
        }
    }

    document.addEventListener('keydown', (e) => {
        const m = document.getElementById('modal-proof-gallery');
        if (!m || m.classList.contains('hidden')) return;
        if (e.key === 'Escape') closeModal('modal-proof-gallery');
        else if (e.key === 'ArrowLeft') stepProofGallery(-1);
        else if (e.key === 'ArrowRight') stepProofGallery(1);
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" onload="renderEventComparisonChart()"></script>

<?php renderFooter(); ?>
