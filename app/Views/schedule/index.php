<?php renderHeader("Jadwal Pelajaran"); ?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <div class="mb-8">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-1">Jadwal Pelajaran</h2>
                <p class="text-gray-500 text-sm">Lihat dan atur jadwal pelajaran santri & pengajar.</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="toggleModal('exportScheduleModal')" class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-semibold shadow-sm transition-all hover:shadow-md">
                    <i class="ri-file-excel-2-line text-lg"></i>
                    <span>Download Jadwal Pengajar</span>
                </button>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-200 mb-6">
            <form method="GET" action="<?= url('/schedule') ?>" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                
                <div>
                    <label for="kelas_id" class="block text-xs font-medium text-gray-500 mb-1">Pilih Kelas</label>
                    <select name="kelas_id" id="kelas_id" onchange="if(this.value) { document.getElementById('pengajar_id').value=''; } this.form.submit()" class="tom-select block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm p-2 border">
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($kelasData as $id => $kls): ?>
                            <option value="<?= $id ?>" <?= $selectedKelasId == $id ? 'selected' : '' ?>>
                                Kelas <?= htmlspecialchars($kls['tingkat']) ?>-<?= htmlspecialchars($kls['abjad']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="pengajar_id" class="block text-xs font-medium text-gray-500 mb-1">Pilih Pengajar</label>
                    <select name="pengajar_id" id="pengajar_id" onchange="if(this.value) { document.getElementById('kelas_id').value=''; } this.form.submit()" class="tom-select block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm p-2 border">
                        <option value="">-- Pilih Pengajar --</option>
                        <?php foreach ($teacherOptions as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= $selectedPengajarId == $p['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-transparent mb-1">Aksi</label>
                    <div class="flex gap-2">
                        <a href="<?= url('/schedule') ?>" class="bg-white hover:bg-gray-50 text-gray-500 font-medium py-2 px-3 rounded-md text-sm transition-colors border border-gray-300 flex items-center justify-center w-full">
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <?php if ($selectedKelasId || $selectedPengajarId): ?>
            
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 gap-4">
                <h3 class="text-lg font-semibold text-gray-800"><?= htmlspecialchars($viewTitle) ?></h3>
                
                <?php if ($selectedKelasId): ?>
                    <div class="flex items-center gap-2">
                        <button onclick="openEditModal('editJadwalModal')" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3.5 py-2 rounded-lg text-sm font-medium shadow-sm flex items-center gap-2 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                            Edit Jadwal Utama
                        </button>
                        <button onclick="openEditModal('editPenggantiModal')" class="bg-amber-600 hover:bg-amber-700 text-white px-3.5 py-2 rounded-lg text-sm font-medium shadow-sm flex items-center gap-2 transition-colors">
                            <i class="ri-swap-line text-base"></i>
                            Pergantian Pengajar / Pelajaran
                        </button>
                    </div>
                <?php elseif ($selectedPengajarId): ?>
                    <div class="flex items-center gap-2">
                        <a href="<?= url('/schedule/export?teacher_id=' . $selectedPengajarId . '&format=all') ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-bold shadow-xs transition-colors" title="Download Jadwal Ustadz Ini Saja">
                            <i class="ri-file-excel-line text-sm"></i> Download Jadwal Pengajar Ini (.xls)
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="bg-white shadow overflow-hidden rounded-lg border border-gray-200 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sticky left-0 bg-gray-50 z-10 w-24 border-r">Hari</th>
                            <?php foreach ($hours as $h): ?>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider w-40">Jam ke-<?= $h ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200 text-sm">
                        <?php foreach ($days as $day): ?>
                            <tr>
                                <td class="px-4 py-4 whitespace-nowrap font-medium text-gray-900 bg-gray-50 sticky left-0 border-r">
                                    <?= $day ?>
                                </td>
                                <?php foreach ($hours as $h): ?>
                                    <td class="px-2 py-2.5 text-center align-top border-l border-gray-100 hover:bg-gray-50/90 transition-colors group">
                                        <?php 
                                        if ($selectedKelasId) {
                                            // Class View
                                            $primary = $primaryJadwal[$day][$h] ?? [];
                                            $replacement = $replacementJadwal[$day][$h] ?? [];

                                            $primMapelId = $primary['mapel'] ?? '';
                                            $primPengajarId = $primary['pengajar'] ?? '';
                                            $repMapelId = $replacement['mapel'] ?? '';
                                            $repPengajarId = $replacement['pengajar'] ?? '';

                                            $primMapelName = $pelajaranData[$primMapelId]['nama'] ?? '-';
                                            $primPengajarName = $pengajarData[$primPengajarId]['nama'] ?? '-';

                                            $slotPayload = htmlspecialchars(json_encode([
                                                'day' => $day,
                                                'hour' => (int)$h,
                                                'prim_mapel' => $primMapelId,
                                                'prim_pengajar' => $primPengajarId,
                                                'prim_mapel_name' => $primMapelName,
                                                'prim_pengajar_name' => $primPengajarName,
                                                'rep_mapel' => $repMapelId,
                                                'rep_pengajar' => $repPengajarId,
                                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');

                                            echo '<div class="flex items-center justify-end gap-1 mb-1.5 opacity-60 group-hover:opacity-100 transition-opacity">';
                                            echo '<button type="button" data-slot="' . $slotPayload . '" onclick="openSlotModal(\'utama\', JSON.parse(this.dataset.slot))" class="w-6 h-6 rounded hover:bg-indigo-50 text-gray-400 hover:text-indigo-600 inline-flex items-center justify-center transition-colors" title="Edit Jadwal Utama (Hari ' . htmlspecialchars($day) . ' Jam ke-' . $h . ')"><i class="ri-edit-line text-sm"></i></button>';
                                            echo '<button type="button" data-slot="' . $slotPayload . '" onclick="openSlotModal(\'pengganti\', JSON.parse(this.dataset.slot))" class="w-6 h-6 rounded hover:bg-amber-50 text-gray-400 hover:text-amber-600 inline-flex items-center justify-center transition-colors" title="Pergantian Pengajar / Pelajaran (Hari ' . htmlspecialchars($day) . ' Jam ke-' . $h . ')"><i class="ri-user-shared-line text-sm"></i></button>';
                                            echo '</div>';

                                            $hasReplacement = !empty($repMapelId) && 
                                                              ($repMapelId != $primMapelId || $repPengajarId != $primPengajarId);

                                            if ($hasReplacement) {
                                                // 1. Render Old (Strikethrough / Coret)
                                                echo '<div class="opacity-50 line-through decoration-red-500 decoration-2 mb-2 p-1 bg-gray-50 rounded border border-gray-200" title="Jadwal Sebelumnya">';
                                                echo '<div class="text-xs font-semibold text-gray-500 line-clamp-1">' . htmlspecialchars($primMapelName) . '</div>';
                                                echo '<div class="text-[10px] text-gray-400 line-clamp-1">' . htmlspecialchars($primPengajarName) . '</div>';
                                                echo '</div>';

                                                // 2. Render New Active (Replacement)
                                                $newMapelName = $pelajaranData[$repMapelId]['nama'] ?? '-';
                                                $newPengajarName = $pengajarData[$repPengajarId]['nama'] ?? '-';
                                                echo '<div class="font-semibold text-indigo-700 mb-1 line-clamp-2" title="' . htmlspecialchars($newMapelName) . '">' . htmlspecialchars($newMapelName) . '</div>';
                                                echo '<div class="text-xs text-gray-500 line-clamp-2" title="' . htmlspecialchars($newPengajarName) . '">' . htmlspecialchars($newPengajarName) . '</div>';
                                            } else {
                                                // Normal Active Slot
                                                if ($primMapelId) {
                                                    echo '<div class="font-semibold text-indigo-700 mb-1 line-clamp-2" title="'.htmlspecialchars($primMapelName).'">'.htmlspecialchars($primMapelName).'</div>';
                                                    echo '<div class="text-xs text-gray-500 line-clamp-2" title="'.htmlspecialchars($primPengajarName).'">'.htmlspecialchars($primPengajarName).'</div>';
                                                } else {
                                                    echo '<span class="text-gray-300">-</span>';
                                                }
                                            }
                                        } elseif ($selectedPengajarId) {
                                            // Teacher View
                                            $slot = $teacherSchedule[$day][$h] ?? null;
                                            
                                            if ($slot) {
                                                $mapelId = $slot['mapel'];
                                                $kelasId = $slot['kelas'];
                                                
                                                $mapelName = $pelajaranData[$mapelId]['nama'] ?? '-';
                                                $k = $kelasData[$kelasId] ?? null;
                                                $kelasName = $k ? "Kelas {$k['tingkat']}-{$k['abjad']}" : '-';
                                                
                                                echo '<div class="font-semibold text-indigo-700 mb-1 line-clamp-2" title="'.htmlspecialchars($mapelName).'">'.htmlspecialchars($mapelName).'</div>';
                                                echo '<div class="text-xs text-gray-600 bg-gray-100 rounded px-1.5 py-0.5 inline-block" title="'.htmlspecialchars($kelasName).'">'.htmlspecialchars($kelasName).'</div>';
                                            } else {
                                                echo '<span class="text-gray-300">-</span>';
                                            }
                                        }
                                        ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>
            <div class="text-center py-12 bg-white rounded-lg border border-gray-200">
                <svg class="mx-auto h-12 w-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <p class="mt-2 text-gray-500">Silakan pilih <strong>Kelas</strong> atau <strong>Pengajar</strong> untuk melihat jadwal.</p>
            </div>
        <?php endif; ?>

    </div>

    <!-- 1. Edit Modal: Jadwal Utama (Hard Edit / Fix Typo) -->
    <?php if ($selectedKelasId && isset($kelasData[$selectedKelasId])): 
        $k = $kelasData[$selectedKelasId];
    ?>
    <div id="editJadwalModal" class="hidden fixed z-50 inset-0 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="toggleModal('editJadwalModal')"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all w-full sm:my-8 sm:align-middle sm:max-w-6xl sm:w-full">
                <form action="<?= url('/schedule/store') ?>" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin memperbarui Jadwal Utama ini? (Perbaikan typo / koreksi tidak menambah riwayat)');">
                    <?= csrf_token_field() ?>
                    <input type="hidden" name="kelas_id" value="<?= htmlspecialchars($selectedKelasId) ?>">
                    <input type="hidden" name="mode" value="utama">
                    
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="flex items-center justify-between mb-4 border-b pb-3">
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">Edit Jadwal Utama: Kelas <?= htmlspecialchars($k['tingkat']) ?>-<?= htmlspecialchars($k['abjad']) ?></h3>
                                <p class="text-xs text-gray-500">Perbaikan jadwal awal / koreksi typo. Perubahan di sini langsung memperbarui data jadwal utama tanpa membuat entri baru.</p>
                            </div>
                            <span class="px-2.5 py-1 text-xs font-semibold bg-indigo-100 text-indigo-700 rounded-md">Jadwal Utama</span>
                        </div>
                        
                        <div class="overflow-x-auto max-h-[70vh] border border-gray-200 rounded-md">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50 sticky top-0 z-10 shadow-sm">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sticky left-0 bg-gray-50 z-20 w-24 border-r">Hari</th>
                                        <?php foreach ($hours as $h): ?>
                                            <th class="px-2 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider w-64">Jam ke-<?= $h ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200 text-xs">
                                    <?php foreach ($days as $day): ?>
                                        <tr>
                                            <td class="px-4 py-2 font-medium text-gray-900 bg-gray-50 sticky left-0 border-r z-10">
                                                <?= $day ?>
                                            </td>
                                            <?php foreach ($hours as $h): 
                                                $slot = $primaryJadwal[$day][$h] ?? [];
                                                $currMapel = $slot['mapel'] ?? '';
                                                $currPengajar = $slot['pengajar'] ?? '';
                                            ?>
                                                <td class="px-2 py-2 border-l border-gray-100 bg-white">
                                                    <div class="space-y-2">
                                                        <div class="border-l-4 border-blue-400 pl-2 rounded-r bg-blue-50 py-1">
                                                            <span class="text-[10px] uppercase font-bold text-blue-600 block mb-0.5 px-0.5">Mapel</span>
                                                            <select name="schedule[<?= $day ?>][<?= $h ?>][mapel]" class="tom-select block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 text-xs py-1">
                                                                <option value="">- Mapel -</option>
                                                                <?php foreach ($subjectOptions as $p): ?>
                                                                    <option value="<?= $p['id'] ?>" <?= $currMapel == $p['id'] ? 'selected' : '' ?>>
                                                                        <?= htmlspecialchars($p['nama']) ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="border-l-4 border-orange-400 pl-2 rounded-r bg-orange-50 py-1">
                                                            <span class="text-[10px] uppercase font-bold text-orange-600 block mb-0.5 px-0.5">Pengajar</span>
                                                            <select name="schedule[<?= $day ?>][<?= $h ?>][pengajar]" class="tom-select block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 text-xs py-1">
                                                                <option value="">- Pengajar -</option>
                                                                <?php foreach ($teacherOptions as $p): ?>
                                                                    <option value="<?= $p['id'] ?>" <?= $currPengajar == $p['id'] ? 'selected' : '' ?>>
                                                                        <?= htmlspecialchars($p['nama']) ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-gray-100">
                        <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 sm:ml-3 sm:w-auto sm:text-sm">
                            Simpan Perubahan
                        </button>
                        <button type="button" onclick="toggleModal('editJadwalModal')" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 2. Modal: Pergantian Pengajar / Pelajaran (Pergantian Resmi -> Tampil data ke-2) -->
    <div id="editPenggantiModal" class="hidden fixed z-50 inset-0 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="toggleModal('editPenggantiModal')"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all w-full sm:my-8 sm:align-middle sm:max-w-6xl sm:w-full">
                <form action="<?= url('/schedule/store') ?>" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menyimpan Pergantian Pengajar / Pelajaran ini? (Pelajaran/Pengajar baru akan tercatat di riwayat)');">
                    <?= csrf_token_field() ?>
                    <input type="hidden" name="kelas_id" value="<?= htmlspecialchars($selectedKelasId) ?>">
                    <input type="hidden" name="mode" value="pengganti">
                    
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="flex items-center justify-between mb-4 border-b pb-3">
                            <div>
                                <h3 class="text-lg font-bold text-amber-900">Pergantian Pengajar / Pelajaran: Kelas <?= htmlspecialchars($k['tingkat']) ?>-<?= htmlspecialchars($k['abjad']) ?></h3>
                                <p class="text-xs text-gray-500">Pilih mata pelajaran atau pengajar baru yang menggantikan di pertengahan tahun ajaran. Pelajaran/pengajar lama akan tetap tersimpan di riwayat.</p>
                            </div>
                            <span class="px-2.5 py-1 text-xs font-semibold bg-amber-100 text-amber-800 rounded-md">Jadwal Pengganti</span>
                        </div>
                        
                        <div class="overflow-x-auto max-h-[70vh] border border-gray-200 rounded-md">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50 sticky top-0 z-10 shadow-sm">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sticky left-0 bg-gray-50 z-20 w-24 border-r">Hari</th>
                                        <?php foreach ($hours as $h): ?>
                                            <th class="px-2 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider w-64">Jam ke-<?= $h ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200 text-xs">
                                    <?php foreach ($days as $day): ?>
                                        <tr>
                                            <td class="px-4 py-2 font-medium text-gray-900 bg-gray-50 sticky left-0 border-r z-10">
                                                <?= $day ?>
                                            </td>
                                            <?php foreach ($hours as $h): 
                                                // Display the 2nd / replacement entry if available, fallback to empty
                                                $slot = $replacementJadwal[$day][$h] ?? [];
                                                $currMapel = $slot['mapel'] ?? '';
                                                $currPengajar = $slot['pengajar'] ?? '';
                                            ?>
                                                <td class="px-2 py-2 border-l border-gray-100 bg-white">
                                                    <div class="space-y-2">
                                                        <div class="border-l-4 border-amber-400 pl-2 rounded-r bg-amber-50/60 py-1">
                                                            <span class="text-[10px] uppercase font-bold text-amber-700 block mb-0.5 px-0.5">Mapel Pengganti</span>
                                                            <select name="schedule[<?= $day ?>][<?= $h ?>][mapel]" class="tom-select block w-full border-gray-300 rounded-md shadow-sm focus:ring-amber-500 focus:border-amber-500 text-xs py-1">
                                                                <option value="">- Tidak ada pengganti (Ikut Utama) -</option>
                                                                <?php foreach ($subjectOptions as $p): ?>
                                                                    <option value="<?= $p['id'] ?>" <?= $currMapel == $p['id'] ? 'selected' : '' ?>>
                                                                        <?= htmlspecialchars($p['nama']) ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="border-l-4 border-orange-400 pl-2 rounded-r bg-orange-50 py-1">
                                                            <span class="text-[10px] uppercase font-bold text-orange-600 block mb-0.5 px-0.5">Pengajar Pengganti</span>
                                                            <select name="schedule[<?= $day ?>][<?= $h ?>][pengajar]" class="tom-select block w-full border-gray-300 rounded-md shadow-sm focus:ring-amber-500 focus:border-amber-500 text-xs py-1">
                                                                <option value="">- Pilih Pengajar -</option>
                                                                <?php foreach ($teacherOptions as $p): ?>
                                                                    <option value="<?= $p['id'] ?>" <?= $currPengajar == $p['id'] ? 'selected' : '' ?>>
                                                                        <?= htmlspecialchars($p['nama']) ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-gray-100">
                        <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-amber-600 text-base font-medium text-white hover:bg-amber-700 sm:ml-3 sm:w-auto sm:text-sm">
                            Simpan Pergantian
                        </button>
                        <button type="button" onclick="toggleModal('editPenggantiModal')" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- 3. Modal: Download / Export Jadwal Pengajar (Excel) -->
    <div id="exportScheduleModal" class="hidden fixed z-50 inset-0 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="toggleModal('exportScheduleModal')"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all w-full max-w-lg sm:my-8 sm:align-middle">
                <form action="<?= url('/schedule/export') ?>" method="GET" target="_blank" onsubmit="setTimeout(() => toggleModal('exportScheduleModal'), 500);">
                    <div class="bg-gradient-to-r from-emerald-600 to-teal-700 px-6 py-4 text-white flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-xs flex items-center justify-center text-xl text-white">
                                <i class="ri-file-excel-2-line"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-white leading-tight">Download Jadwal Pengajar</h3>
                                <p class="text-xs text-emerald-100">Ekspor rekap dan jadwal pelajaran ke file Excel (.xls)</p>
                            </div>
                        </div>
                        <button type="button" onclick="toggleModal('exportScheduleModal')" class="text-white/80 hover:text-white text-xl">
                            <i class="ri-close-line"></i>
                        </button>
                    </div>

                    <div class="p-6 space-y-4">
                        <!-- Filter Pengajar -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Pilih Pengajar</label>
                            <select name="teacher_id" class="w-full border-gray-300 rounded-xl shadow-xs focus:ring-emerald-500 focus:border-emerald-500 text-sm p-2.5 border">
                                <option value="">-- Semua Pengajar (Seluruh Guru) --</option>
                                <?php foreach ($teacherOptions as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= $selectedPengajarId == $p['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['nama']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="text-[11px] text-gray-500 mt-1">Biarkan default untuk mengunduh seluruh pengajar sekaligus.</p>
                        </div>

                        <!-- Format Pilihan -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Format Tampilan Excel</label>
                            <div class="space-y-2.5">
                                <label class="flex items-start p-3 border-2 border-emerald-500/80 bg-emerald-50/50 rounded-xl cursor-pointer hover:bg-emerald-50 transition">
                                    <input type="radio" name="format" value="all" checked class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                                    <div class="ml-3">
                                        <div class="text-xs font-bold text-gray-900 flex items-center gap-1.5">
                                            Format Lengkap <span class="px-1.5 py-0.5 rounded text-[10px] bg-emerald-200 text-emerald-800 font-bold uppercase">Rekomendasi</span>
                                        </div>
                                        <div class="text-[11px] text-gray-500 mt-0.5">
                                            Berisi <b>Rekap Tugas & Beban Mengajar</b> dan <b>Matriks Jadwal Mingguan</b> yang dipisahkan ke dalam <b>2 tab terpisah</b> di Excel.
                                        </div>
                                    </div>
                                </label>

                                <label class="flex items-start p-3 border border-gray-200 rounded-xl cursor-pointer hover:bg-gray-50 transition">
                                    <input type="radio" name="format" value="rekap" class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                                    <div class="ml-3">
                                        <div class="text-xs font-bold text-gray-900">Rekap Tugas & Beban Mengajar Saja</div>
                                        <div class="text-[11px] text-gray-500 mt-0.5">
                                            Fokus pada No, NIP, Nama, Total Jam (JP), Rincian Mata Pelajaran & Kelas yang diampu, dan Hari Mengajar.
                                        </div>
                                    </div>
                                </label>

                                <label class="flex items-start p-3 border border-gray-200 rounded-xl cursor-pointer hover:bg-gray-50 transition">
                                    <input type="radio" name="format" value="matriks" class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                                    <div class="ml-3">
                                        <div class="text-xs font-bold text-gray-900">Matriks Jadwal Mingguan Saja</div>
                                        <div class="text-[11px] text-gray-500 mt-0.5">
                                            Tabel roster mingguan per guru (Hari Sabtu s/d Kamis, Jam ke-1 hingga Jam ke-7).
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-amber-800 text-xs flex items-start gap-2">
                            <i class="ri-information-line text-amber-600 mt-0.5"></i>
                            <div>
                                Data yang diunduh berdasarkan Tahun Ajaran Aktif (<b><?= htmlspecialchars($currentYear['name'] ?? '2026-2027') ?></b>). File langsung dapat dibuka di Microsoft Excel, Google Sheets, atau LibreOffice.
                            </div>
                        </div>
                    </div>

                    <div class="bg-gray-50 px-6 py-4 flex flex-col-reverse sm:flex-row sm:justify-end gap-2 border-t border-gray-100">
                        <button type="button" onclick="toggleModal('exportScheduleModal')" class="w-full sm:w-auto px-4 py-2.5 border border-gray-300 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-100 transition">
                            Batal
                        </button>
                        <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold flex items-center justify-center gap-2 shadow-md shadow-emerald-600/20 transition">
                            <i class="ri-download-2-line text-sm"></i> Download File Excel (.xls)
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</main>

<!-- 4. Single Slot Modal: Edit Jadwal Utama / Pergantian Pengajar & Pelajaran (Per Hari & Jam) -->
<style>
.ts-dropdown {
    z-index: 10050 !important;
}
#slotEditModal .ts-wrapper.single {
    border: none !important;
    padding: 0 !important;
    background: transparent !important;
    box-shadow: none !important;
}
#slotEditModal .ts-wrapper.single .ts-control {
    border: 1px solid #d1d5db !important;
    border-radius: 0.75rem !important;
    padding: 0.55rem 0.75rem !important;
    background-color: #f9fafb !important;
    font-size: 0.8125rem !important;
    font-weight: 500 !important;
    color: #111827 !important;
    box-shadow: none !important;
}
#slotEditModal .ts-wrapper.single.focus .ts-control {
    background-color: #ffffff !important;
    border-color: #6366f1 !important;
    box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.2) !important;
}
</style>
<div id="slotEditModal" class="hidden fixed inset-0 z-[9999] bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden">
        <form action="<?= url('/schedule/store') ?>" method="POST" id="slotEditForm" onsubmit="return confirmSlotEditSubmit()">
            <?= csrf_token_field() ?>
            <input type="hidden" name="kelas_id" value="<?= htmlspecialchars($selectedKelasId) ?>">
            <input type="hidden" name="mode" id="slot_mode_input" value="utama">

            <div class="px-5 py-4 border-b border-gray-100 flex items-start justify-between gap-3">
                <div>
                    <span id="slot_mode_badge" class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md mb-1">Jadwal Utama</span>
                    <h3 id="slot_modal_title" class="text-base font-extrabold text-gray-900">Edit Jadwal</h3>
                    <p id="slot_modal_subtitle" class="text-xs text-gray-500 mt-0.5">-</p>
                </div>
                <button type="button" onclick="closeSlotModal()" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="ri-close-line text-xl"></i>
                </button>
            </div>

            <div class="p-5 space-y-4">
                <div id="slot_primary_info" class="hidden p-3 rounded-xl bg-gray-50 border border-gray-200 text-xs">
                    <span class="text-[10px] font-bold uppercase text-gray-400 block mb-0.5">Jadwal Utama Saat Ini</span>
                    <div class="font-bold text-gray-800" id="slot_primary_text">-</div>
                </div>

                <div>
                    <label id="slot_mapel_label" class="block text-xs font-bold text-gray-700 mb-1">Mata Pelajaran</label>
                    <select id="slot_mapel_select" class="w-full text-xs">
                        <option value="" id="slot_mapel_empty_opt">- Kosongkan -</option>
                        <?php foreach ($subjectOptions as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label id="slot_pengajar_label" class="block text-xs font-bold text-gray-700 mb-1">Pengajar</label>
                    <select id="slot_pengajar_select" class="w-full text-xs">
                        <option value="" id="slot_pengajar_empty_opt">- Kosongkan -</option>
                        <?php foreach ($pengajarData as $u): ?>
                            <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="px-5 py-3.5 bg-gray-50 border-t border-gray-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeSlotModal()" class="px-4 py-2 bg-white border border-gray-200 hover:bg-gray-100 text-gray-700 rounded-xl text-xs font-bold transition">
                    Batal
                </button>
                <button type="submit" id="slot_submit_btn" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                    <i class="ri-save-line"></i> <span id="slot_submit_text">Simpan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleModal(id) {
        document.getElementById(id).classList.toggle('hidden');
        if (!document.getElementById(id).classList.contains('hidden')) {
            setTimeout(initTomSelects, 50); // Init TomSelect when modal opens
        }
    }

    function openEditModal(modalId) {
        toggleModal(modalId || 'editJadwalModal');
    }

    let slotMapelTs = null;
    let slotPengajarTs = null;

    function openSlotModal(mode, slot) {
        const modal = document.getElementById('slotEditModal');
        const modeInput = document.getElementById('slot_mode_input');
        const badge = document.getElementById('slot_mode_badge');
        const title = document.getElementById('slot_modal_title');
        const subtitle = document.getElementById('slot_modal_subtitle');
        const primInfo = document.getElementById('slot_primary_info');
        const primText = document.getElementById('slot_primary_text');
        const mapelSel = document.getElementById('slot_mapel_select');
        const pengajarSel = document.getElementById('slot_pengajar_select');
        const mapelLabel = document.getElementById('slot_mapel_label');
        const pengajarLabel = document.getElementById('slot_pengajar_label');
        const submitBtn = document.getElementById('slot_submit_btn');
        const submitText = document.getElementById('slot_submit_text');

        // Destroy existing TomSelect instances before updating option text & values
        if (slotMapelTs) { slotMapelTs.destroy(); slotMapelTs = null; }
        if (slotPengajarTs) { slotPengajarTs.destroy(); slotPengajarTs = null; }

        modeInput.value = mode;
        mapelSel.name = `schedule[${slot.day}][${slot.hour}][mapel]`;
        pengajarSel.name = `schedule[${slot.day}][${slot.hour}][pengajar]`;

        subtitle.textContent = `Hari ${slot.day} • Jam ke-${slot.hour}`;

        if (mode === 'pengganti') {
            badge.className = 'inline-block px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md mb-1 bg-amber-100 text-amber-800';
            badge.textContent = 'Jadwal Pengganti';
            title.textContent = 'Pergantian Pengajar / Pelajaran';
            mapelLabel.textContent = 'Mata Pelajaran Pengganti';
            pengajarLabel.textContent = 'Pengajar Pengganti';
            document.getElementById('slot_mapel_empty_opt').textContent = '- Tidak ada pengganti (Ikut Utama) -';
            document.getElementById('slot_pengajar_empty_opt').textContent = '- Tidak ada pengganti (Ikut Utama) -';

            primInfo.classList.remove('hidden');
            primText.textContent = slot.prim_mapel ? `${slot.prim_mapel_name} — ${slot.prim_pengajar_name}` : '(Slot utama masih kosong)';

            mapelSel.value = slot.rep_mapel ? String(slot.rep_mapel) : '';
            pengajarSel.value = slot.rep_pengajar ? String(slot.rep_pengajar) : '';

            submitBtn.className = 'px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5';
            submitText.textContent = 'Simpan Pergantian';
        } else {
            badge.className = 'inline-block px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md mb-1 bg-indigo-100 text-indigo-800';
            badge.textContent = 'Jadwal Utama';
            title.textContent = 'Edit Jadwal Utama';
            mapelLabel.textContent = 'Mata Pelajaran';
            pengajarLabel.textContent = 'Pengajar';
            document.getElementById('slot_mapel_empty_opt').textContent = '- Kosongkan Slot -';
            document.getElementById('slot_pengajar_empty_opt').textContent = '- Kosongkan Slot -';

            primInfo.classList.add('hidden');

            mapelSel.value = slot.prim_mapel ? String(slot.prim_mapel) : '';
            pengajarSel.value = slot.prim_pengajar ? String(slot.prim_pengajar) : '';

            submitBtn.className = 'px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5';
            submitText.textContent = 'Simpan Jadwal Utama';
        }

        modal.classList.remove('hidden');

        if (typeof TomSelect !== 'undefined') {
            slotMapelTs = new TomSelect(mapelSel, { allowEmptyOption: true, dropdownParent: 'body' });
            slotPengajarTs = new TomSelect(pengajarSel, { allowEmptyOption: true, dropdownParent: 'body' });
        }
    }

    function closeSlotModal() {
        document.getElementById('slotEditModal').classList.add('hidden');
    }

    function confirmSlotEditSubmit() {
        const mode = document.getElementById('slot_mode_input').value;
        if (mode === 'pengganti') {
            return confirm('Simpan Pergantian Pengajar / Pelajaran pada jam ini?');
        }
        return confirm('Simpan perubahan Jadwal Utama pada jam ini?');
    }
</script>

<?php renderFooter(); ?>
