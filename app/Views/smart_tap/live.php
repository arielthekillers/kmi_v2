<?php
/**
 * Smart Tap - Modern Realtime Live Monitoring Feed
 * Focused on incoming RFID taps, concurrent multi-session support, and zero clutter.
 */
renderHeader("Smart Tap Realtime Monitoring");
?>

<div class="py-4 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-4" id="live-monitoring-wrapper">

    <!-- Flash Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <i class="ri-checkbox-circle-fill text-lg text-emerald-600"></i>
                <span class="text-xs font-semibold"><?= $_SESSION['success'] ?></span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">
                <i class="ri-close-line"></i>
            </button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <!-- Compact Header Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white px-4 py-3 rounded-2xl border border-gray-100 shadow-xs">
        <div class="flex items-center gap-3 flex-wrap">
            <h1 class="text-lg sm:text-xl font-black text-gray-900 tracking-tight flex items-center gap-2">
                <i class="ri-radar-fill text-indigo-600"></i> Smart Tap Live Monitor
            </h1>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                Live Streaming
            </span>
        </div>

        <!-- Tanggal & Jam di Sebelah Kanan -->
        <div class="flex items-center sm:justify-end">
            <div class="flex items-center gap-2 bg-gray-50 border border-gray-200 rounded-xl px-3 py-1.5 font-mono text-xs font-semibold text-gray-700 shadow-xs">
                <i class="ri-calendar-2-line text-indigo-600 text-sm"></i>
                <span id="server-clock-display">
                    <?= date('d M Y') ?> &bull; <?= date('H:i:s') ?> WIB
                </span>
            </div>
        </div>
    </div>

    <!-- SPLIT 50/50 LAYOUT: KIRI (2 CARD/ROW) | KANAN (REALTIME FEED + FOTO PROFIL) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

        <!-- BAGIAN KIRI (1/2 Halaman): Session Cards (2 Card per Row) -->
        <div class="lg:col-span-6">
            <?php if (!empty($eventsWithStats)): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    
                    <!-- Master Card: Semua Sesi Aktif Hari Ini -->
                    <?php 
                        $isAllSel = ($selectedEventId === 'all');
                        $masterBorder = $isAllSel 
                            ? 'border-indigo-600 ring-2 ring-indigo-500/25 bg-gradient-to-br from-indigo-50/50 via-white to-white shadow-sm' 
                            : 'border-gray-200 bg-white hover:border-indigo-300 hover:shadow-xs';
                    ?>
                    <a href="<?= url('/smart-tap/live?event_id=all') ?>" class="p-3 rounded-xl border transition-all flex flex-col justify-between group cursor-pointer <?= $masterBorder ?>" title="Klik untuk memantau stream semua sesi secara serentak">
                        <div>
                            <div class="flex items-center justify-between gap-1.5">
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider <?= $isAllSel ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700' ?>">
                                    SEMUA SESI
                                </span>
                                <?php if ($isAllSel): ?>
                                    <span class="inline-flex items-center gap-1 text-[9px] font-bold text-indigo-700 bg-indigo-100 px-1.5 py-0.5 rounded-full">
                                        <i class="ri-check-line"></i> Dipantau
                                    </span>
                                <?php endif; ?>
                            </div>

                            <h3 class="text-sm font-black text-gray-900 mt-1.5 tracking-tight flex items-center gap-1 group-hover:text-indigo-600 transition truncate">
                                <i class="ri-apps-2-line text-indigo-600 text-xs"></i> Semua Sesi Hari Ini
                            </h3>
                            <p class="text-[10px] text-gray-400 truncate">
                                Seluruh tap masuk hari ini
                            </p>
                        </div>

                        <!-- 3 Stats Counters Compact -->
                        <div class="grid grid-cols-3 gap-1.5 mt-2.5 pt-2 border-t border-gray-100 text-center">
                            <div>
                                <div class="text-[9px] text-gray-400 font-bold uppercase">Masuk</div>
                                <div class="text-sm font-black text-indigo-600"><?= $totalAllTaps ?></div>
                            </div>
                            <div>
                                <div class="text-[9px] text-emerald-600 font-bold uppercase">Tepat</div>
                                <div class="text-sm font-black text-emerald-600"><?= $totalAllOnTime ?? 0 ?></div>
                            </div>
                            <div>
                                <div class="text-[9px] text-amber-600 font-bold uppercase">Telat</div>
                                <div class="text-sm font-black text-amber-600"><?= $totalAllLate ?? 0 ?></div>
                            </div>
                        </div>
                    </a>

                    <!-- Individual Event Cards -->
                    <?php foreach ($eventsWithStats as $ev): 
                        $isCurrentlyActive = (date('H:i:s') >= $ev['open_time'] && date('H:i:s') <= $ev['close_time']);
                        $isSel = ($selectedEventId !== 'all' && (int)$selectedEventId === (int)$ev['id']);
                        $cat = $ev['category'] ?? 'sholat';
                        $cardUrl = $isSel ? url('/smart-tap/live?event_id=all') : url('/smart-tap/live?event_id=' . $ev['id']);

                        if ($isSel) {
                            $cardBorder = 'border-indigo-600 ring-2 ring-indigo-500/25 bg-gradient-to-br from-indigo-50/40 via-white to-white shadow-sm';
                        } elseif ($isCurrentlyActive) {
                            $cardBorder = 'border-emerald-300 ring-1 ring-emerald-400/25 bg-gradient-to-br from-emerald-50/40 via-white to-white hover:border-emerald-400';
                        } else {
                            $cardBorder = 'border-gray-200 bg-white hover:border-indigo-300 hover:shadow-xs';
                        }

                        $badgeBg = ($cat === 'office') ? 'bg-blue-100 text-blue-800' : (($cat === 'incidental') ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800');
                    ?>
                        <a href="<?= $cardUrl ?>" class="p-3 rounded-xl border transition-all flex flex-col justify-between group cursor-pointer <?= $cardBorder ?>" title="<?= htmlspecialchars($ev['name']) ?>">
                            <div>
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider <?= $badgeBg ?>">
                                        <?= strtoupper($cat) ?>
                                    </span>

                                    <div class="flex items-center gap-1">
                                        <?php if ($isSel): ?>
                                            <span class="inline-flex items-center gap-0.5 text-[9px] font-bold text-indigo-700 bg-indigo-100 px-1.5 py-0.5 rounded-full">
                                                <i class="ri-check-line"></i> Dipantau
                                            </span>
                                        <?php elseif ($isCurrentlyActive): ?>
                                            <span class="inline-flex items-center gap-1 text-[9px] font-bold text-emerald-600 bg-emerald-100/80 px-1.5 py-0.5 rounded-full animate-pulse">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Buka
                                            </span>
                                        <?php else: ?>
                                            <span class="text-[9px] text-gray-400 font-mono">
                                                <?= substr($ev['open_time'], 0, 5) ?>-<?= substr($ev['close_time'], 0, 5) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <h3 class="text-sm font-black text-gray-900 mt-1.5 tracking-tight truncate group-hover:text-indigo-600 transition">
                                    <?= htmlspecialchars($ev['name']) ?>
                                </h3>
                                <p class="text-[10px] text-gray-400 truncate">
                                    Target: <?= $ev['target_type'] === 'all' ? 'Santri & Pengajar' : ($ev['target_type'] === 'students' ? 'Santri' : 'Pengajar') ?>
                                </p>
                            </div>

                            <!-- 3 Stats Counters Compact -->
                            <div class="grid grid-cols-3 gap-1.5 mt-2.5 pt-2 border-t border-gray-100 text-center">
                                <div>
                                    <div class="text-[9px] text-gray-400 font-bold uppercase">Masuk</div>
                                    <div class="text-sm font-black text-gray-900" id="stat-total-<?= $ev['id'] ?>"><?= $ev['total_hadir'] ?></div>
                                </div>
                                <div>
                                    <div class="text-[9px] text-emerald-600 font-bold uppercase">Tepat</div>
                                    <div class="text-sm font-black text-emerald-600" id="stat-ontime-<?= $ev['id'] ?>"><?= $ev['on_time'] ?></div>
                                </div>
                                <div>
                                    <div class="text-[9px] text-amber-600 font-bold uppercase">Telat</div>
                                    <div class="text-sm font-black text-amber-600" id="stat-late-<?= $ev['id'] ?>"><?= $ev['late'] ?></div>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-2xl border border-gray-200 p-8 text-center text-gray-400 text-xs">
                    Belum ada sesi aktif hari ini.
                </div>
            <?php endif; ?>
        </div>

        <!-- BAGIAN KANAN (1/2 Halaman): REALTIME TAP FEED WITH PROFILE PHOTOS -->
        <div class="lg:col-span-6 bg-white rounded-2xl border border-gray-200 shadow-xs flex flex-col overflow-hidden">
            
            <!-- Feed Top Controls -->
            <div class="p-3 border-b border-gray-100 bg-gray-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-sm shadow-xs shrink-0">
                        <i class="ri-rfid-line"></i>
                    </div>
                    <div>
                        <h2 class="text-xs font-black text-gray-900 tracking-tight">Stream Riwayat Tap Masuk</h2>
                        <p class="text-[10px] text-gray-500">Auto-refresh 3 detik &bull; Terbaru di atas</p>
                    </div>
                </div>

                <!-- Search in feed & Pause Button -->
                <div class="flex items-center gap-1.5">
                    <div class="relative flex-1 sm:w-44">
                        <i class="ri-search-line absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                        <input type="text" id="feed-search" oninput="filterFeed(this.value)" placeholder="Cari nama..." class="w-full text-xs rounded-lg border-gray-200 pl-7 pr-2.5 py-1 bg-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
                    </div>
                    <button type="button" id="btn-pause" onclick="togglePause()" class="px-2.5 py-1 bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 rounded-lg text-xs font-semibold flex items-center gap-1 shadow-xs transition shrink-0" title="Jeda pembaruan otomatis">
                        <i class="ri-pause-line" id="pause-icon"></i> <span id="pause-text">Jeda</span>
                    </button>
                </div>
            </div>

            <!-- Feed List Container -->
            <div id="live-feed-container" class="p-2.5 space-y-1.5 max-h-[calc(100vh-210px)] min-h-[420px] overflow-y-auto">
                <?php if (empty($recentLogs)): ?>
                    <div id="feed-empty-state" class="text-center py-14 text-gray-400">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-500 flex items-center justify-center mx-auto text-2xl mb-2.5 shadow-inner">
                            <i class="ri-rfid-line animate-pulse"></i>
                        </div>
                        <div class="font-bold text-gray-700 text-xs">Menunggu Tap Kartu...</div>
                        <p class="text-[11px] text-gray-400 mt-1 max-w-xs mx-auto">
                            Belum ada kartu presensi yang di-tap untuk sesi ini hari ini.
                        </p>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentLogs as $log): 
                        $tapTime = date('H:i:s', strtotime($log['tapped_at']));
                        $isOntime = ($log['status'] === 'on_time');
                        $statusBadge = $isOntime ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200';
                        $statusIcon = $isOntime ? 'ri-checkbox-circle-fill text-emerald-600' : 'ri-time-fill text-amber-600';
                        $statusText = $isOntime ? 'Tepat' : 'Telat';
                        
                        $cat = $log['event_category'] ?? 'sholat';
                        $evBadge = ($cat === 'office') ? 'bg-blue-50 text-blue-700 border-blue-200' : (($cat === 'incidental') ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200');
                        $avatarUrl = $log['avatar_url'] ?? url('/avatar.php?name=' . urlencode($log['person_name'] ?: 'U'));
                        $fallbackAvatar = url('/avatar.php?name=' . urlencode($log['person_name'] ?: 'U'));
                    ?>
                        <div class="feed-item p-2.5 rounded-xl bg-white hover:bg-slate-50/80 border border-gray-100 shadow-2xs transition-all flex items-center justify-between gap-2.5" data-name="<?= strtolower(htmlspecialchars($log['person_name'])) ?>">
                            <!-- Left: Profile Photo & Info -->
                            <div class="flex items-center gap-2.5 min-w-0">
                                <img src="<?= htmlspecialchars($avatarUrl) ?>"
                                     alt="<?= htmlspecialchars($log['person_name']) ?>"
                                     class="w-10 h-10 rounded-full object-cover flex-shrink-0 border border-gray-200 shadow-2xs bg-gray-100"
                                     onerror="this.onerror=null; this.src='<?= htmlspecialchars($fallbackAvatar) ?>'">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h4 class="text-xs sm:text-sm font-bold text-gray-900 truncate max-w-[190px] sm:max-w-[230px]">
                                            <?= htmlspecialchars($log['person_name']) ?>
                                        </h4>
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-black border uppercase tracking-wider <?= $evBadge ?> truncate max-w-[130px]">
                                            <?= htmlspecialchars($log['event_name'] ?? 'Sesi Umum') ?>
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-gray-500 flex items-center gap-1.5 mt-0.5 truncate">
                                        <span class="font-medium text-gray-600"><?= htmlspecialchars($log['person_subinfo'] ?: '-') ?></span>
                                        <span>&bull;</span>
                                        <span class="text-gray-400 flex items-center gap-1 truncate">
                                            <i class="ri-computer-line text-[10px]"></i> <?= htmlspecialchars($log['device_name'] ?: 'Scanner USB') ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Time & Status Badge -->
                            <div class="flex items-center gap-2 flex-shrink-0 text-right">
                                <div class="text-xs font-mono font-bold text-gray-800 leading-tight"><?= $tapTime ?></div>
                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border text-[10px] font-bold <?= $statusBadge ?>">
                                    <i class="<?= $statusIcon ?> text-xs"></i>
                                    <?= $statusText ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<!-- Modal Pindahkan Log Presensi Hari Ini -->
<div id="modal-reassign-logs" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100">
            <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                <i class="ri-arrow-left-right-line text-amber-600"></i> Pindahkan Log Presensi
            </h3>
            <button type="button" onclick="document.getElementById('modal-reassign-logs').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                <i class="ri-close-line text-xl"></i>
            </button>
        </div>
        <p class="text-xs text-gray-500 mt-2">
            Gunakan fitur ini jika operator mesin sebelumnya salah memilih sesi atau sesi terminal belum terkunci, sehingga log tercatat di sesi lain.
        </p>
        <form method="POST" action="<?= url('/smart-tap/reassign-logs') ?>" class="mt-4 space-y-4">
            <input type="hidden" name="date" value="<?= $today ?>">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Dari Sesi Asal (Salah Catat):</label>
                <select name="from_event_id" required class="w-full rounded-xl border-gray-300 shadow-sm text-sm py-2 px-3 bg-gray-50">
                    <?php foreach ($events as $ev): ?>
                        <option value="<?= $ev['id'] ?>" <?= ($selectedEventId !== 'all' && $ev['id'] == $selectedEventId) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ev['name']) ?> (<?= substr($ev['open_time'], 0, 5) ?> - <?= substr($ev['close_time'], 0, 5) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Pindahkan ke Sesi Tujuan (Yang Seharusnya):</label>
                <select name="to_event_id" required class="w-full rounded-xl border-gray-300 shadow-sm text-sm py-2 px-3 bg-gray-50">
                    <?php foreach ($events as $ev): ?>
                        <option value="<?= $ev['id'] ?>">
                            <?= htmlspecialchars($ev['name']) ?> (<?= substr($ev['open_time'], 0, 5) ?> - <?= substr($ev['close_time'], 0, 5) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="p-3 bg-amber-50 rounded-xl border border-amber-200/60 text-[11px] text-amber-800 flex items-start gap-2">
                <i class="ri-information-line text-base text-amber-600 flex-shrink-0 mt-0.5"></i>
                <span>Status ketepatan waktu (Tepat Waktu / Terlambat) akan otomatis dihitung ulang menyesuaikan jam buka & batas waktu sesi tujuan.</span>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-reassign-logs').classList.add('hidden')" class="px-4 py-2 border border-gray-200 text-gray-700 text-xs font-semibold rounded-xl hover:bg-gray-50">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-xl shadow-sm">
                    Pindahkan Log Sekarang
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Audio element for Tap Beep -->
<audio id="tap-sound" preload="auto">
    <source src="data:audio/wav;base64,UklGRl9vT19XQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YU9vT18A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A/38A" type="audio/wav">
</audio>

<script>
let currentEventFilter = '<?= $selectedEventId ?>';
let isPaused = false;
let audioEnabled = false;
let lastKnownTopLogId = <?= !empty($recentLogs) ? (int)$recentLogs[0]['id'] : 0 ?>;

// Sound toggle
function toggleAudio() {
    audioEnabled = !audioEnabled;
    const icon = document.getElementById('sound-icon');
    const text = document.getElementById('sound-text');
    if (audioEnabled) {
        icon.className = 'ri-volume-up-line text-sm text-indigo-600';
        text.innerText = 'Sound On';
        // Play small dummy sound to satisfy browser user gesture
        playBeep();
    } else {
        icon.className = 'ri-volume-mute-line text-sm';
        text.innerText = 'Mute';
    }
}

function playBeep() {
    if (!audioEnabled) return;
    try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.frequency.setValueAtTime(880, audioCtx.currentTime); // A5 note
        gain.gain.setValueAtTime(0.15, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.15);
        osc.start();
        osc.stop(audioCtx.currentTime + 0.15);
    } catch (e) {}
}

// Pause toggle
function togglePause() {
    isPaused = !isPaused;
    const icon = document.getElementById('pause-icon');
    const text = document.getElementById('pause-text');
    if (isPaused) {
        icon.className = 'ri-play-line';
        text.innerText = 'Lanjut';
    } else {
        icon.className = 'ri-pause-line';
        text.innerText = 'Jeda';
    }
}

// Fullscreen Toggle
function toggleFullScreen() {
    const elem = document.documentElement;
    if (!document.fullscreenElement) {
        if (elem.requestFullscreen) {
            elem.requestFullscreen();
        } else if (elem.webkitRequestFullscreen) {
            elem.webkitRequestFullscreen();
        }
    } else {
        if (document.exitFullscreen) {
            document.exitFullscreen();
        }
    }
}

// Feed Quick Search
function filterFeed(val) {
    val = val.toLowerCase().trim();
    const items = document.querySelectorAll('.feed-item');
    items.forEach(el => {
        const name = el.getAttribute('data-name') || '';
        if (!val || name.includes(val)) {
            el.style.display = 'flex';
        } else {
            el.style.display = 'none';
        }
    });
}

// Color palette generator based on name
function getAvatarColor(name) {
    const colors = ['bg-indigo-600', 'bg-blue-600', 'bg-emerald-600', 'bg-purple-600', 'bg-rose-600', 'bg-amber-600', 'bg-teal-600'];
    let hash = 0;
    for (let i = 0; i < name.length; i++) {
        hash = name.charCodeAt(i) + ((hash << 5) - hash);
    }
    const idx = Math.abs(hash) % colors.length;
    return colors[idx];
}

// Realtime AJAX Polling every 3 seconds
setInterval(function() {
    if (isPaused) return;

    const url = '<?= url("/api/smart-tap/live-data") ?>?event_id=' + encodeURIComponent(currentEventFilter) + '&date=<?= $today ?>';

    fetch(url)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;

            // Update clock
            if (data.server_time) {
                document.getElementById('server-clock-display').innerHTML = '<?= date("d M Y") ?> &bull; ' + data.server_time + ' WIB';
            }

            // Update session counter cards
            if (data.events_with_stats) {
                data.events_with_stats.forEach(ev => {
                    const elTotal = document.getElementById('stat-total-' + ev.id);
                    const elOntime = document.getElementById('stat-ontime-' + ev.id);
                    const elLate = document.getElementById('stat-late-' + ev.id);
                    if (elTotal) elTotal.innerText = ev.total_hadir;
                    if (elOntime) elOntime.innerText = ev.on_time;
                    if (elLate) elLate.innerText = ev.late;
                });
            }

            // Update feed items
            const logs = data.recent_logs || [];
            if (logs.length > 0) {
                // Check if newest log is new
                const topId = parseInt(logs[0].id);
                if (topId > lastKnownTopLogId) {
                    playBeep();
                    lastKnownTopLogId = topId;
                }

                const container = document.getElementById('live-feed-container');
                let html = '';

                logs.forEach(log => {
                    const tapTime = (log.tapped_at || '').substr(11, 8);
                    const isOntime = (log.status === 'on_time');
                    const statusBadge = isOntime ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200';
                    const statusIcon = isOntime ? 'ri-checkbox-circle-fill text-emerald-600' : 'ri-time-fill text-amber-600';
                    const statusText = isOntime ? 'Tepat' : 'Telat';

                    const cat = log.event_category || 'sholat';
                    const evBadge = (cat === 'office') ? 'bg-blue-50 text-blue-700 border-blue-200' : ((cat === 'incidental') ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200');

                    const personName = log.person_name || 'Tidak Diketahui';
                    const fallbackAvatar = '<?= url("/avatar.php?name=") ?>' + encodeURIComponent(personName);
                    const avatarUrl = log.avatar_url || fallbackAvatar;

                    html += `
                        <div class="feed-item p-2.5 rounded-xl bg-white hover:bg-slate-50/80 border border-gray-100 shadow-2xs transition-all flex items-center justify-between gap-2.5" data-name="${personName.toLowerCase()}">
                            <!-- Left: Profile Photo & Info -->
                            <div class="flex items-center gap-2.5 min-w-0">
                                <img src="${avatarUrl}"
                                     alt="${personName}"
                                     class="w-10 h-10 rounded-full object-cover flex-shrink-0 border border-gray-200 shadow-2xs bg-gray-100"
                                     onerror="this.onerror=null; this.src='${fallbackAvatar}'">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h4 class="text-xs sm:text-sm font-bold text-gray-900 truncate max-w-[190px] sm:max-w-[230px]">
                                            ${personName}
                                        </h4>
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-black border uppercase tracking-wider ${evBadge} truncate max-w-[130px]">
                                            ${log.event_name || 'Sesi Umum'}
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-gray-500 flex items-center gap-1.5 mt-0.5 truncate">
                                        <span class="font-medium text-gray-600">${log.person_subinfo || '-'}</span>
                                        <span>&bull;</span>
                                        <span class="text-gray-400 flex items-center gap-1 truncate">
                                            <i class="ri-computer-line text-[10px]"></i> ${log.device_name || 'Scanner USB'}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Time & Status Badge -->
                            <div class="flex items-center gap-2 flex-shrink-0 text-right">
                                <div class="text-xs font-mono font-bold text-gray-800 leading-tight">${tapTime}</div>
                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border text-[10px] font-bold ${statusBadge}">
                                    <i class="${statusIcon} text-xs"></i>
                                    ${statusText}
                                </span>
                            </div>
                        </div>
                    `;
                });

                container.innerHTML = html;

                // Re-apply current search query if user was typing
                const searchVal = document.getElementById('feed-search').value;
                if (searchVal) {
                    filterFeed(searchVal);
                }
            }
        })
        .catch(err => console.log('Polling err:', err));
}, 3000);
</script>

<?php
renderFooter();
?>
