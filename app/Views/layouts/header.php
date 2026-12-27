<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'KMI App') ?></title>
    <?php render_meta_tags($title ?? null, $metaDescription ?? null, $metaImage ?? null); ?>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%234f46e5' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'/%3E%3C/svg%3E">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        /* Flatpickr Indigo Theme */
        .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange, .flatpickr-day.selected.continueSelection, .flatpickr-day.startRange.continueSelection, .flatpickr-day.endRange.continueSelection, .flatpickr-day.selected:hover, .flatpickr-day.startRange:hover, .flatpickr-day.endRange:hover, .flatpickr-day.selected.prevMonthDay, .flatpickr-day.startRange.prevMonthDay, .flatpickr-day.endRange.prevMonthDay, .flatpickr-day.selected.nextMonthDay, .flatpickr-day.startRange.nextMonthDay, .flatpickr-day.endRange.nextMonthDay {
            background: #4f46e5 !important;
            border-color: #4f46e5 !important;
        }
        .flatpickr-months .flatpickr-month, .flatpickr-current-month .flatpickr-monthDropdown-months, .flatpickr-weekdays {
            background: transparent;
        }
        .flatpickr-calendar {
            border-radius: 12px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            border: 1px solid #f3f4f6;
        }
        
        /* Tom Select Tailwind Tweaks */
        .ts-control, .ts-wrapper.single .ts-control {
            border-radius: 0.75rem !important;
            padding: 0.75rem 1rem !important;
            border-color: #e2e8f0 !important;
            background-color: #ffffff !important;
            font-size: 0.875rem !important;
            line-height: 1.25rem !important;
            min-height: 46px !important;
            display: flex !important;
            align-items: center !important;
        }
        .ts-wrapper.single .ts-control {
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        }
        .ts-dropdown {
            border-radius: 0.75rem !important;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            z-index: 50;
        }
        .ts-wrapper {
            min-width: 150px;
        }
        
        /* Hide scrollbar but keep functionality */
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none; /* IE and Edge */
            scrollbar-width: none; /* Firefox */
        }

        /* Print styles - Hide nav, header, logo, sidebar, and print buttons */
        @media print {
            nav, header, footer, aside, #sidebar, .no-print {
                display: none !important;
            }
            body {
                background: white !important;
                color: #111827 !important;
            }
        }
    </style>
</head>
<body class="bg-slate-50 text-gray-800 flex flex-col min-h-screen">
    <?php
    if (session_status() === PHP_SESSION_NONE) session_start();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    // Fetch Current Academic Year
    if (function_exists('get_active_academic_year')) {
        $__currentYearName = get_active_academic_year();
    } else {
        $__currentYearName = (isset($currentYear) && is_array($currentYear) && isset($currentYear['name'])) ? $currentYear['name'] : 'None';
    }
    ?>

    <?php if ($flash): ?>
        <div id="flash-message" class="fixed top-20 left-4 right-4 sm:left-auto sm:right-5 z-50 sm:max-w-sm sm:w-full bg-white shadow-lg rounded-lg pointer-events-auto ring-1 ring-black ring-opacity-5 overflow-hidden">
            <div class="p-4">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <?php if ($flash['type'] === 'success'): ?>
                            <svg class="h-6 w-6 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        <?php else: ?>
                            <svg class="h-6 w-6 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        <?php endif; ?>
                    </div>
                    <div class="ml-3 w-0 flex-1 pt-0.5">
                        <p class="text-sm font-medium text-gray-900"><?= $flash['type'] === 'success' ? 'Sukses!' : 'Gagal!' ?></p>
                        <p class="mt-1 text-sm text-gray-500"><?= htmlspecialchars($flash['message']) ?></p>
                    </div>
                    <div class="ml-4 flex-shrink-0 flex">
                        <button class="bg-white rounded-md inline-flex text-gray-400 hover:text-gray-500" onclick="document.getElementById('flash-message').remove()">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <script>
            setTimeout(() => {
                const el = document.getElementById('flash-message');
                if(el) { el.style.transition = 'opacity 0.5s ease-out'; el.style.opacity = '0'; setTimeout(() => el.remove(), 500); }
            }, 3000);
        </script>
    <?php endif; ?>

    <nav class="bg-white/80 backdrop-blur-md border-b border-gray-200 sticky top-0 z-[999]">
        <div class="max-w-[1440px] mx-auto px-3 sm:px-4 lg:px-6">
            <div class="flex justify-between h-16">
                <div class="flex items-center gap-3 lg:gap-5">
                    <a href="<?= url('/') ?>" class="text-lg lg:text-xl font-bold text-indigo-600 flex items-center gap-1.5 whitespace-nowrap flex-shrink-0">
                        <svg class="w-5 h-5 lg:w-6 lg:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                        KMI App
                    </a>

                    <div class="hidden md:flex items-center space-x-0.5 xl:space-x-1">
                        <a href="<?= url('/') ?>" class="px-2 xl:px-2.5 py-1.5 rounded-lg text-xs xl:text-sm font-medium whitespace-nowrap inline-flex items-center gap-1 <?= ($_SERVER['REQUEST_URI'] === '/' || $_SERVER['REQUEST_URI'] === '/index.php' || strpos($_SERVER['REQUEST_URI'], '/kmi/') === 0 && strlen($_SERVER['REQUEST_URI']) <= 5) ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-700 hover:text-indigo-600 hover:bg-gray-50' ?>">
                            <i class="ri-dashboard-line"></i> Dashboard
                        </a>
                        
                        <?php if (auth_get_role() === 'admin'): ?>
                            <!-- Group 1: Manajemen Data & Kesiswaan -->
                            <div class="relative group">
                                <button class="px-2 xl:px-2.5 py-1.5 rounded-lg text-xs xl:text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-50 inline-flex items-center gap-1 whitespace-nowrap">
                                    <i class="ri-database-2-line"></i> Data & Kesiswaan <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                </button>
                                <div class="absolute left-0 mt-0 w-60 bg-white rounded-xl shadow-xl border border-gray-100 hidden group-hover:block py-2 z-[999]">
                                     <div class="px-4 py-1 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Master Data</div>
                                     <a href="<?= url('/academic-years') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-calendar-2-line text-sky-500 transition-colors"></i> Tahun Ajaran
                                     </a>
                                     <a href="<?= url('/subjects') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-book-open-line text-emerald-500 transition-colors"></i> Master Pelajaran
                                     </a>
                                     <a href="<?= url('/teachers') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-user-star-line text-indigo-500 transition-colors"></i> Data Pengajar
                                     </a>
                                     <a href="<?= url('/students') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors border-b border-gray-50 pb-3 mb-1 group/item">
                                         <i class="ri-user-heart-line text-pink-500 transition-colors"></i> Data Santri
                                     </a>

                                     <div class="px-4 py-1 text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Administrasi Santri</div>
                                     <a href="<?= url('/admin/ppsb') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-user-add-line text-teal-500 transition-colors"></i> Penerimaan Baru (PPSB)
                                     </a>
                                     <a href="<?= url('/students/promote') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-graduation-cap-line text-purple-500 transition-colors"></i> Mutasi Kelas Santri
                                     </a>
                                 </div>
                             </div>

                             <!-- Group 2: Akademik & Operasional -->
                             <div class="relative group">
                                 <button class="px-2 xl:px-2.5 py-1.5 rounded-lg text-xs xl:text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-50 inline-flex items-center gap-1 whitespace-nowrap">
                                     <i class="ri-community-line"></i> Akademik & Jadwal <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                 </button>
                                 <div class="absolute left-0 mt-0 w-56 bg-white rounded-xl shadow-xl border border-gray-100 hidden group-hover:block py-2 z-[999]">
                                     <div class="px-4 py-1 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Manajemen Kelas</div>
                                     <a href="<?= url('/classes') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-layout-masonry-line text-indigo-500 transition-colors"></i> Data Kelas
                                     </a>
                                     <a href="<?= url('/schedule') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors border-b border-gray-50 pb-3 mb-1 group/item">
                                         <i class="ri-calendar-todo-line text-blue-500 transition-colors"></i> Jadwal Pelajaran
                                     </a>

                                     <div class="px-4 py-1 text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Operasional</div>
                                     <a href="<?= url('/piket/office') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-government-line text-amber-500 transition-colors"></i> Jadwal Syeikh Diwan
                                     </a>
                                     <a href="<?= url('/piket/roaming') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-walk-line text-emerald-500 transition-colors"></i> Jadwal Piket Keliling
                                     </a>
                                     <a href="<?= url('/piket/muwajjah') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-moon-line text-purple-500 transition-colors"></i> Jadwal Piket Muwajjah
                                     </a>
                                     <?php if (auth_get_role() === 'admin' || auth_is_pbm()): ?>
                                         <a href="<?= url('/student-attendance/pbm') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                             <i class="ri-group-line text-teal-500 transition-colors"></i> Petugas PBM
                                         </a>
                                         <a href="<?= url('/leaves') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                             <i class="ri-user-unfollow-fill text-rose-500 transition-colors"></i> Izin Mengajar
                                         </a>
                                     <?php endif; ?>
                                     <div class="px-4 py-1 text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Kalender</div>
                                     <a href="<?= url('/academic-calendar') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-calendar-event-line text-orange-500 transition-colors"></i> Kalender Akademik
                                     </a>
                                 </div>
                             </div>
                         <?php endif; ?>

                         <?php if (auth_get_role() === 'admin' || auth_get_role() === 'pengajar'): ?>
                             <!-- Group 3: Ta'lim & Evaluasi -->
                             <div class="relative group">
                                 <button class="px-2 xl:px-2.5 py-1.5 rounded-lg text-xs xl:text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-50 inline-flex items-center gap-1 whitespace-nowrap">
                                     <i class="ri-honor-line"></i> Ta'lim & Evaluasi <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                 </button>
                                 <div class="absolute left-0 mt-0 w-56 bg-white rounded-xl shadow-xl border border-gray-100 hidden group-hover:block py-2 z-[999]">
                                     <div class="px-4 py-1 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Kehadiran Harian</div>
                                     <a href="<?= url('/attendance') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-user-received-2-line text-blue-500 transition-colors"></i> Absensi Pengajar
                                     </a>
                                     <a href="<?= url('/student-attendance') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-user-unfollow-line text-teal-500 transition-colors"></i> Absensi Santri
                                     </a>
                                     <a href="<?= url('/muwajjah') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-moon-clear-line text-purple-500 transition-colors"></i> Absensi Muwajjah
                                     </a>
                                    <?php if (auth_get_role() !== 'admin' && auth_is_pbm()): ?>
                                        <a href="<?= url('/leaves') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                            <i class="ri-user-unfollow-fill text-gray-400 group-hover/item:text-indigo-600 transition-colors"></i> Izin Mengajar
                                        </a>
                                    <?php endif; ?>
                                     
                                     <div class="border-b border-gray-50 pb-2 mb-1"></div>

                                     <div class="px-4 py-1 text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Ujian & Penilaian</div>
                                     <a href="<?= url('/tanqih') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-checkbox-circle-line text-emerald-500 transition-colors"></i> Tanqih Idad
                                     </a>
                                     <a href="<?= url('/grades') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-edit-2-line text-amber-500 transition-colors"></i> Koreksi Ujian
                                     </a>
                                     <?php if (auth_get_role() === 'admin' || auth_is_panitia()): ?>
                                         <a href="<?= url('/grades/panitia') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                             <i class="ri-team-line text-indigo-500 transition-colors"></i> Panitia Ujian
                                         </a>
                                     <?php endif; ?>
                                     <a href="<?= url('/student-development') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                         <i class="ri-heart-pulse-line text-rose-500 transition-colors"></i> Perkembangan Santri
                                     </a>
                                    
                                    <div class="border-b border-gray-50 pb-2 mb-1"></div>

                                    <div class="px-4 py-1 text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Pusat Laporan</div>
                                    <a href="<?= url('/muwajjah/report') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                        <i class="ri-file-chart-line text-violet-500 transition-colors"></i> Laporan Muwajjah
                                    </a>
                                    <a href="<?= url('/tanqih/report') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                        <i class="ri-file-list-3-line text-cyan-500 transition-colors"></i> Laporan Tanqih
                                    </a>
                                    <a href="<?= url('/weekly-report') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                        <i class="ri-calendar-todo-fill text-blue-600 transition-colors"></i> Laporan Mingguan
                                    </a>
                                    <a href="<?= url('/attendance/report') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                        <i class="ri-file-chart-line text-violet-500 transition-colors"></i> Laporan Piket Keliling
                                    </a>
                                    <a href="<?= url('/attendance/teacher-report') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                        <i class="ri-user-star-line text-amber-600 transition-colors"></i> Laporan Kehadiran Pengajar
                                    </a>
                                    <?php if (auth_get_role() === 'admin'): ?>
                                        <a href="<?= url('/grades/adjustment-report') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                            <i class="ri-scales-3-line text-amber-600 transition-colors"></i> Laporan Penyesuaian Nilai
                                        </a>
                                    <?php endif; ?>
                                    <?php if (auth_get_role() === 'admin' || auth_is_panitia()): ?>
                                        <a href="<?= url('/grades/panitia-report') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                            <i class="ri-file-chart-2-line text-indigo-600 transition-colors"></i> Laporan Panitia Ujian
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (auth_is_smart_tap_officer()): ?>
                        <!-- Smart Tap RFID Module -->
                        <div class="relative group">
                            <button class="px-2 xl:px-2.5 py-1.5 rounded-lg text-xs xl:text-sm font-semibold text-indigo-700 bg-indigo-50/70 hover:bg-indigo-100/80 inline-flex items-center gap-1 whitespace-nowrap transition-all">
                                Smart Tap <svg class="w-3.5 h-3.5 ml-0.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </button>
                            <div class="absolute left-0 mt-0 w-64 bg-white rounded-xl shadow-xl border border-gray-100 hidden group-hover:block py-2 z-[999]">
                                <div class="px-4 py-1 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Operasional Presensi</div>
                                <a href="<?= url('/smart-tap/live') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                    <i class="ri-radar-line text-emerald-500"></i> Live Monitor Kehadiran
                                </a>
                                <a href="<?= url('/smart-tap/reports') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                    <i class="ri-file-chart-line text-blue-500"></i> Rekapitulasi & Disiplin
                                </a>
                                <a href="<?= url('/smart-tap/permissions') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                    <i class="ri-hotel-bed-line text-amber-500"></i> Perizinan (Izin / Sakit)
                                </a>

                                    <div class="border-b border-gray-100 my-1"></div>
                                    <div class="px-4 py-1 text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Konfigurasi & Alat</div>
                                    <a href="<?= url('/smart-tap/events') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                        <i class="ri-calendar-event-line text-purple-500"></i> Master Event & Jam Absen
                                    </a>
                                    <a href="<?= url('/smart-tap/cards') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                        <i class="ri-bank-card-line text-teal-500"></i> Pairing Kartu RFID
                                    </a>
                                    <?php if (auth_get_role() === 'admin'): ?>
                                        <a href="<?= url('/smart-tap/devices') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                            <i class="ri-device-line text-blue-500"></i> Terminal (Device)
                                        </a>
                                        <a href="<?= url('/smart-tap/officers') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                            <i class="ri-user-star-line text-amber-600"></i> Petugas Smart Tap
                                        </a>
                                    <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (auth_get_role() === 'pengajar'): ?>
                            <a href="<?= url('/jadwal-saya') ?>" class="px-2 xl:px-2.5 py-1.5 rounded-lg text-xs xl:text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-50 whitespace-nowrap inline-flex items-center gap-1">
                                <i class="ri-calendar-check-line mr-1"></i> Jadwal Mengajar
                            </a>
                            <?php 
                            $myClasses = auth_get_wali_kelas_kelas();
                            if (!empty($myClasses)): 
                                if (count($myClasses) === 1): 
                                    $c = $myClasses[0];
                            ?>
                                    <a href="<?= url('/classes/detail?id=' . $c['id']) ?>" class="px-2 xl:px-2.5 py-1.5 rounded-lg text-xs xl:text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-50 whitespace-nowrap inline-flex items-center gap-1">
                                        <i class="ri-community-line"></i> Kelas <?= htmlspecialchars($c['tingkat'] . '-' . $c['abjad']) ?>
                                    </a>
                                <?php else: ?>
                                    <div class="relative group">
                                        <button class="px-2 xl:px-2.5 py-1.5 rounded-lg text-xs xl:text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-50 inline-flex items-center gap-1 whitespace-nowrap">
                                            <i class="ri-community-line"></i> Kelas Wali <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                        </button>
                                        <div class="absolute left-0 mt-0 w-48 bg-white rounded-xl shadow-xl border border-gray-100 hidden group-hover:block py-2 z-[999]">
                                            <?php foreach ($myClasses as $c): ?>
                                                <a href="<?= url('/classes/detail?id=' . $c['id']) ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors">
                                                    Kelas <?= htmlspecialchars($c['tingkat'] . '-' . $c['abjad']) ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (is_logged_in()): ?>
                            <!-- Group Ekskul -->
                            <div class="relative group">
                                <button class="px-2 xl:px-2.5 py-1.5 rounded-lg text-xs xl:text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-50 inline-flex items-center gap-1 whitespace-nowrap <?= (strpos($_SERVER['REQUEST_URI'] ?? '', '/ekskul/') !== false) ? 'text-indigo-600 font-semibold' : '' ?>">
                                    <i class="ri-run-line text-emerald-600"></i> Ekskul <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                </button>
                                <div class="absolute left-0 mt-0 w-56 bg-white rounded-xl shadow-xl border border-gray-100 hidden group-hover:block py-2 z-[999]">
                                    <div class="px-4 py-1 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Klub & Kebugaran</div>
                                    <a href="<?= url('/ekskul/olahraga') ?>" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors group/item">
                                        <i class="ri-run-line text-emerald-500"></i> Olahraga & Kebugaran
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="flex items-center md:hidden">
                    <button onclick="document.getElementById('mobile-menu').classList.toggle('hidden')" class="text-gray-500 p-2"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg></button>
                </div>

                <div class="hidden md:flex items-center gap-2 lg:gap-3 flex-shrink-0">
                    <div class="flex items-center px-2.5 py-1 bg-indigo-50 border border-indigo-100 rounded-full text-indigo-700 text-[11px] xl:text-xs font-semibold whitespace-nowrap">
                        <i class="ri-calendar-event-line mr-1"></i> TA: <?= htmlspecialchars($__currentYearName) ?>
                    </div>

                    <?php if (is_logged_in()): 
                        $__display_name = auth_get_display_name();
                        $__role = auth_get_role();
                        $__initials = mb_strtoupper(mb_substr(trim($__display_name), 0, 1));
                    ?>
                    <div class="relative" id="user-dropdown-wrapper">
                        <button onclick="toggleUserDropdown()" class="flex items-center gap-1.5 p-1 rounded-full hover:bg-gray-100 transition-colors group" id="user-dropdown-btn" title="<?= htmlspecialchars($__display_name) ?> (<?= htmlspecialchars($__role) ?>)">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white text-xs font-bold shadow-sm flex-shrink-0 ring-2 ring-white">
                                <?= htmlspecialchars($__initials) ?>
                            </div>
                            <svg class="w-3.5 h-3.5 text-gray-400 group-hover:text-gray-600 transition-transform duration-200" id="user-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                            <div id="user-dropdown-panel" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-gray-100 py-1 z-[999] origin-top-right" role="menu">
                                 <!-- User info header -->
                                 <div class="px-4 py-3 border-b border-gray-100">
                                    <div class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($__display_name) ?></div>
                                    <div class="text-xs text-gray-500 capitalize"><?= htmlspecialchars($__role) ?></div>
                                </div>

                                <?php if ($__role === 'pengajar'): ?>
                                <!-- Update Profil -->
                                <a href="<?= url('/profil') ?>" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 transition-colors" role="menuitem">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    Update Profil
                                </a>
                                <?php endif; ?>

                                <?php if ($__role === 'admin'): ?>
                                <a href="<?= url('/settings/general') ?>" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 transition-colors" role="menuitem">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/></svg>
                                    Settings
                                </a>
                                <a href="<?= url('/settings/password') ?>" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 transition-colors" role="menuitem">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    Ganti Password
                                </a>
                                <a href="<?= url('/settings/messaging') ?>" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 transition-colors" role="menuitem">
                                    <i class="ri-message-3-line text-gray-400"></i>
                                    Messaging
                                </a>
                                <a href="<?= url('/activity-logs') ?>" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 transition-colors" role="menuitem">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6M9 16h6M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    Log Aktivitas
                                </a>
                                <a href="<?= url('/tvshowcase') ?>" target="_blank" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 transition-colors" role="menuitem">
                                    <i class="ri-tv-2-line text-gray-400"></i>
                                    TV Showcase
                                </a>
                                <?php endif; ?>

                                <div class="border-t border-gray-100 my-1"></div>

                                <!-- Logout -->
                                <a href="<?= url('/logout') ?>" class="flex items-center gap-3 px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition-colors" role="menuitem">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                    Logout
                                </a>
                            </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <!-- Mobile menu -->
        <div id="mobile-menu" class="hidden md:hidden border-t border-gray-100 bg-white">
            <div class="px-2 pt-2 pb-3 space-y-1">
                <a href="<?= url('/') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-indigo-600 bg-indigo-50">
                    <i class="ri-dashboard-line mr-1"></i> Dashboard
                </a>
                
                <?php if (auth_get_role() === 'admin'): ?>
                    <div class="px-3 py-2 text-xs font-bold text-gray-400 uppercase tracking-widest mt-2 border-t pt-2">Data & Kesiswaan</div>
                    <a href="<?= url('/academic-years') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-calendar-2-line mr-2 text-sky-500"></i>Tahun Ajaran
                    </a>
                    <a href="<?= url('/subjects') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-book-open-line mr-2 text-emerald-500"></i>Master Pelajaran
                    </a>
                    <a href="<?= url('/teachers') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-user-star-line mr-2 text-indigo-500"></i>Data Pengajar
                    </a>
                    <a href="<?= url('/students') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-user-heart-line mr-2 text-pink-500"></i>Data Santri
                    </a>
                    <a href="<?= url('/admin/ppsb') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50 mt-1">
                        <i class="ri-user-add-line mr-2 text-teal-500"></i>Penerimaan Baru (PPSB)
                    </a>
                    <a href="<?= url('/students/promote') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-graduation-cap-line mr-2 text-purple-500"></i>Mutasi Kelas
                    </a>
                    
                    <div class="px-3 py-2 text-xs font-bold text-gray-400 uppercase tracking-widest mt-2 border-t pt-2">Akademik & Jadwal</div>
                    <a href="<?= url('/classes') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-layout-masonry-line mr-2 text-indigo-500"></i>Data Kelas
                    </a>
                    <a href="<?= url('/schedule') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-calendar-todo-line mr-2 text-blue-500"></i>Jadwal Pelajaran
                    </a>
                    <a href="<?= url('/piket/office') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50 mt-1">
                        <i class="ri-government-line mr-2 text-amber-500"></i>Jadwal Syeikh Diwan
                    </a>
                    <a href="<?= url('/piket/roaming') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-walk-line mr-2 text-emerald-500"></i>Jadwal Piket Keliling
                    </a>
                    <a href="<?= url('/piket/muwajjah') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-moon-line mr-2 text-purple-500"></i>Jadwal Piket Muwajjah
                    </a>
                    <a href="<?= url('/student-attendance/pbm') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-group-line mr-2 text-teal-500"></i>Petugas PBM
                    </a>
                    <a href="<?= url('/leaves') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-user-unfollow-fill mr-2 text-rose-500"></i>Izin Mengajar
                    </a>
                    <a href="<?= url('/academic-calendar') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-calendar-event-line mr-2 text-orange-500"></i>Kalender Akademik
                    </a>
                <?php endif; ?>

                <?php if (auth_get_role() === 'admin' || auth_get_role() === 'pengajar'): ?>
                    <div class="px-3 py-2 text-xs font-bold text-gray-400 uppercase tracking-widest mt-2 border-t pt-2">Ta'lim & Evaluasi</div>
                    <a href="<?= url('/attendance') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-user-received-2-line mr-2 text-blue-500"></i>Absensi Pengajar
                    </a>
                    <a href="<?= url('/student-attendance') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-user-unfollow-line mr-2 text-teal-500"></i>Absensi Santri
                    </a>
                    <a href="<?= url('/muwajjah') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-moon-clear-line mr-2 text-purple-500"></i>Absensi Muwajjah
                    </a>
                    <?php if (auth_get_role() !== 'admin' && auth_is_pbm()): ?>
                        <a href="<?= url('/leaves') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                            <i class="ri-user-unfollow-fill mr-2 text-rose-500"></i>Izin Mengajar
                        </a>
                    <?php endif; ?>

                    <a href="<?= url('/tanqih') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50 mt-1">
                        <i class="ri-checkbox-circle-line mr-2 text-emerald-500"></i>Tanqih Idad
                    </a>
                    <a href="<?= url('/grades') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-edit-2-line mr-2 text-amber-500"></i>Koreksi Ujian
                    </a>
                    <?php if (auth_get_role() === 'admin' || auth_is_panitia()): ?>
                        <a href="<?= url('/grades/panitia') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                            <i class="ri-team-line mr-2 text-indigo-500"></i>Panitia Ujian
                        </a>
                    <?php endif; ?>
                    <a href="<?= url('/student-development') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-heart-pulse-line mr-2 text-rose-500"></i>Perkembangan Santri
                    </a>

                    <a href="<?= url('/tanqih/report') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50 mt-1">
                        <i class="ri-file-list-3-line mr-2 text-cyan-500"></i>Laporan Tanqih
                    </a>
                    <a href="<?= url('/weekly-report') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-calendar-todo-fill mr-2 text-blue-600"></i>Laporan Mingguan
                    </a>
                    <a href="<?= url('/attendance/report') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-file-chart-line mr-2 text-violet-500"></i>Laporan Piket Keliling
                    </a>
                    <a href="<?= url('/attendance/teacher-report') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-user-star-line mr-2 text-indigo-500"></i>Laporan Kehadiran Pengajar
                    </a>
                    <?php if (auth_get_role() === 'admin'): ?>
                        <a href="<?= url('/grades/adjustment-report') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                            <i class="ri-scales-3-line mr-2 text-amber-600"></i>Laporan Penyesuaian Nilai
                        </a>
                    <?php endif; ?>
                    <?php if (auth_get_role() === 'admin' || auth_is_panitia()): ?>
                        <a href="<?= url('/grades/panitia-report') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                            <i class="ri-file-chart-2-line mr-2 text-indigo-600"></i>Laporan Panitia Ujian
                        </a>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (auth_is_smart_tap_officer()): ?>
                    <div class="px-3 py-2 text-xs font-bold text-indigo-600 uppercase tracking-widest mt-2 border-t pt-2">
                        Smart Tap
                    </div>
                    <a href="<?= url('/smart-tap/live') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-radar-line mr-2 text-emerald-500"></i>Live Monitor Kehadiran
                    </a>
                    <a href="<?= url('/smart-tap/reports') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-file-chart-line mr-2 text-blue-500"></i>Rekapitulasi & Disiplin
                    </a>
                    <a href="<?= url('/smart-tap/permissions') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-hotel-bed-line mr-2 text-amber-500"></i>Perizinan (Izin / Sakit)
                    </a>
                    <a href="<?= url('/smart-tap/events') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-calendar-event-line mr-2 text-purple-500"></i>Master Event & Jam Absen
                    </a>
                    <a href="<?= url('/smart-tap/cards') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-bank-card-line mr-2 text-teal-500"></i>Pairing Kartu RFID
                    </a>
                    <?php if (auth_get_role() === 'admin'): ?>
                        <a href="<?= url('/smart-tap/devices') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                            <i class="ri-device-line mr-2 text-blue-500"></i>Terminal (Device)
                        </a>
                        <a href="<?= url('/smart-tap/officers') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                            <i class="ri-user-star-line mr-2 text-amber-500"></i>Petugas Smart Tap
                        </a>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (auth_get_role() === 'pengajar'): ?>
                    <a href="<?= url('/jadwal-saya') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-calendar-check-line mr-2 text-gray-400"></i>Jadwal Mengajar
                    </a>
                    <?php 
                    $myClasses = auth_get_wali_kelas_kelas();
                    if (!empty($myClasses)): 
                    ?>
                        <div class="px-3 py-2 text-xs font-bold text-gray-400 uppercase tracking-widest mt-2 border-t pt-2">Kelas Wali</div>
                        <?php foreach ($myClasses as $c): ?>
                            <a href="<?= url('/classes/detail?id=' . $c['id']) ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                                <i class="ri-community-line mr-2 text-gray-400"></i>Kelas <?= htmlspecialchars($c['tingkat'] . '-' . $c['abjad']) ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (is_logged_in()): ?>
                    <div class="px-3 py-2 text-xs font-bold text-emerald-600 uppercase tracking-widest mt-2 border-t pt-2">Ekskul</div>
                    <a href="<?= url('/ekskul/olahraga') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50">
                        <i class="ri-run-line mr-2 text-emerald-500"></i>Olahraga &amp; Kebugaran
                    </a>
                <?php endif; ?>

                <?php if (is_logged_in()): 
                    $__display_name = auth_get_display_name();
                    $__role = auth_get_role();
                    $__initials = mb_strtoupper(mb_substr(trim($__display_name), 0, 1));
                ?>
                    <div class="border-t border-gray-100 my-2"></div>
                    <div class="px-3 py-3 flex items-center gap-3 bg-gray-50 rounded-lg mx-2">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white text-sm font-bold shadow-sm">
                            <?= htmlspecialchars($__initials) ?>
                        </div>
                        <div>
                            <div class="text-sm font-bold text-gray-900"><?= htmlspecialchars($__display_name) ?></div>
                            <div class="text-xs text-gray-500 capitalize"><?= htmlspecialchars($__role) ?></div>
                        </div>
                    </div>
                    
                    <?php if ($__role === 'pengajar'): ?>
                        <a href="<?= url('/profil') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50 flex items-center gap-2">
                            <i class="ri-user-settings-line text-gray-400"></i> Profil Saya
                        </a>
                    <?php endif; ?>

                    <?php if ($__role === 'admin'): ?>
                        <div class="px-3 py-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">Settings</div>
                        <a href="<?= url('/settings/general') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50 flex items-center gap-2">
                            <i class="ri-settings-4-line text-gray-400"></i> Settings
                        </a>
                        <a href="<?= url('/settings/password') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50 flex items-center gap-2">
                            <i class="ri-lock-password-line text-gray-400"></i> Ganti Password
                        </a>
                        <a href="<?= url('/settings/messaging') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50 flex items-center gap-2">
                            <i class="ri-message-3-line text-gray-400"></i> Messaging
                        </a>
                        <a href="<?= url('/activity-logs') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50 flex items-center gap-2">
                            <i class="ri-file-list-2-line text-gray-400"></i> Log Aktivitas
                        </a>
                        <a href="<?= url('/tvshowcase') ?>" target="_blank" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50 flex items-center gap-2">
                            <i class="ri-tv-2-line text-gray-400"></i> TV Showcase
                        </a>
                    <?php endif; ?>

                    <a href="<?= url('/logout') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-red-600 hover:bg-red-50 flex items-center gap-2">
                        <i class="ri-logout-box-line"></i> Logout
                    </a>
                <?php else: ?>
                    <a href="<?= url('/login') ?>" class="block px-3 py-2 rounded-md text-base font-medium text-indigo-600 hover:bg-indigo-50 flex items-center gap-2">
                        <i class="ri-login-box-line"></i> Login
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <div class="flex-1 w-full">
