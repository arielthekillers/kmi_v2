<?php

namespace App\Core;

class App
{
    protected $router;

    public function __construct()
    {
        $this->router = new Router();
        $this->registerRoutes();
    }

    protected function registerRoutes()
    {
        // Root Route
        $this->router->get('/', ['App\Controllers\DashboardController', 'index']);

        // Auth Routes
        $this->router->get('/login', ['App\Controllers\AuthController', 'login']);
        $this->router->post('/authenticate', ['App\Controllers\AuthController', 'authenticate']);
        $this->router->get('/logout', ['App\Controllers\AuthController', 'logout']);

        // Profile Routes
        $this->router->get('/profil', ['App\Controllers\ProfileController', 'index']);
        $this->router->post('/profil/simpan', ['App\Controllers\ProfileController', 'update']);
        $this->router->get('/settings/password', ['App\Controllers\SettingsController', 'adminPassword']);
        $this->router->post('/settings/password/update', ['App\Controllers\SettingsController', 'updateAdminPassword']);
        $this->router->get('/admin/password', ['App\Controllers\SettingsController', 'adminPassword']);
        $this->router->get('/change-password', ['App\Controllers\SettingsController', 'adminPassword']);
        $this->router->post('/change-password/update', ['App\Controllers\SettingsController', 'updateAdminPassword']);

        // Teacher Schedule
        $this->router->get('/jadwal-saya', ['App\Controllers\ScheduleController', 'mySchedule']);

        // Media & Showcase Routes
        $this->router->get('/avatar', ['App\Controllers\MediaController', 'avatar']);
        $this->router->get('/tvshowcase', ['App\Controllers\TvShowcaseController', 'index']);
        $this->router->get('/api/tv-data', ['App\Controllers\TvShowcaseController', 'apiData']);

        // Settings Routes (admin only)
        $this->router->get('/settings/general', ['App\Controllers\SettingsController', 'general']);
        
        $this->router->get('/settings/whatsapp', ['App\Controllers\SettingsController', 'whatsappApi']);
        $this->router->post('/settings/whatsapp/update', ['App\Controllers\SettingsController', 'updateWhatsappApi']);

        $this->router->get('/settings/tv/layout', ['App\Controllers\SettingsController', 'tvShowcaseLayout']);
        $this->router->get('/settings/messaging', ['App\Controllers\MessagingController', 'index']);
        $this->router->post('/settings/messaging/send', ['App\Controllers\MessagingController', 'sendManualMessage']);
        $this->router->post('/settings/messaging/delete', ['App\Controllers\MessagingController', 'deleteMessage']);
        $this->router->post('/settings/messaging/bulk-delete', ['App\Controllers\MessagingController', 'bulkDelete']);
        $this->router->post('/settings/messaging/bulk-resend', ['App\Controllers\MessagingController', 'bulkResend']);
        $this->router->get('/api/users/search', ['App\Controllers\MessagingController', 'searchUsers']);
        $this->router->post('/api/messaging/status', ['App\Controllers\MessagingController', 'getStatuses']);
        $this->router->get('/api/cron/whatsapp', ['App\Controllers\WhatsappWorkerController', 'processQueue']);
        $this->router->post('/api/db-sync', ['App\Controllers\ApiSyncController', 'handleSync']);
        $this->router->get('/settings/tv/layout', ['App\Controllers\SettingsController', 'tvShowcaseLayout']);
        $this->router->get('/activity-logs', ['App\Controllers\ActivityLogController', 'index']);
        $this->router->get('/settings/tv/bgm', ['App\Controllers\SettingsController', 'tvShowcaseBgm']);
        $this->router->get('/settings/tv/hours', ['App\Controllers\SettingsController', 'tvShowcaseHours']);
        $this->router->get('/settings/tv/quotes', ['App\Controllers\SettingsController', 'tvShowcaseQuotes']);
        $this->router->post('/settings/tv/bgm-youtube', ['App\Controllers\SettingsController', 'updateYoutubeBgm']);
        $this->router->post('/settings/tv/update-mode', ['App\Controllers\SettingsController', 'updateShowcaseMode']);
        $this->router->post('/settings/upload-audio', ['App\Controllers\SettingsController', 'uploadAudio']);
        $this->router->post('/settings/update-hours', ['App\Controllers\SettingsController', 'updateHours']);
        $this->router->post('/settings/update-quotes', ['App\Controllers\SettingsController', 'updateQuotes']);

        // Subjects Routes
        $this->router->get('/subjects', ['App\Controllers\SubjectController', 'index']);
        $this->router->post('/subjects/store', ['App\Controllers\SubjectController', 'store']);
        $this->router->get('/subjects/delete', ['App\Controllers\SubjectController', 'delete']);

        // Teachers Routes
        $this->router->get('/teachers', ['App\Controllers\TeacherController', 'index']);
        $this->router->get('/teachers/history', ['App\Controllers\TeacherController', 'history']);
        $this->router->post('/teachers/store', ['App\Controllers\TeacherController', 'store']);
        $this->router->get('/teachers/delete', ['App\Controllers\TeacherController', 'delete']);
        $this->router->get('/teachers/toggle-status', ['App\Controllers\TeacherController', 'toggleStatus']);
        $this->router->get('/teachers/trash', ['App\Controllers\TeacherController', 'trash']);
        $this->router->get('/teachers/restore', ['App\Controllers\TeacherController', 'restore']);
        $this->router->get('/teachers/forceDelete', ['App\Controllers\TeacherController', 'forceDelete']);
        $this->router->post('/teachers/reset-password', ['App\Controllers\TeacherController', 'resetPassword']);
        $this->router->post('/teachers/export', ['App\Controllers\TeacherController', 'export']);
        $this->router->post('/teachers/share-credentials', ['App\Controllers\TeacherController', 'shareCredentials']);

        // Classes Routes
        $this->router->get('/classes', ['App\Controllers\KelasController', 'index']);
        $this->router->get('/classes/detail', ['App\Controllers\KelasController', 'detail']);
        $this->router->get('/classes/export-leger', ['App\Controllers\KelasController', 'exportLeger']);
        $this->router->get('/classes/export-students', ['App\Controllers\KelasController', 'exportStudents']);
        $this->router->post('/classes/store', ['App\Controllers\KelasController', 'store']);
        $this->router->get('/classes/delete', ['App\Controllers\KelasController', 'delete']);
        $this->router->post('/classes/save-perilaku', ['App\Controllers\KelasController', 'savePerilaku']);
        $this->router->post('/classes/save-raport-adjustment', ['App\Controllers\KelasController', 'saveRaportAdjustment']);
        $this->router->get('/kelas/edit-student', ['App\Controllers\KelasController', 'editStudent']);
        $this->router->post('/kelas/update-student', ['App\Controllers\KelasController', 'updateStudent']);

        // Schedule Routes
        $this->router->get('/schedule', ['App\Controllers\ScheduleController', 'index']);
        $this->router->get('/schedule/export', ['App\Controllers\ScheduleController', 'export']);
        $this->router->post('/schedule/store', ['App\Controllers\ScheduleController', 'store']);

        // Grades Routes
        $this->router->get('/grades', ['App\Controllers\GradeController', 'index']);
        $this->router->get('/grades/rekap_rata_rata', ['App\Controllers\GradeController', 'rekap_rata_rata']);
        $this->router->get('/grades/adjustment-report', ['App\Controllers\GradeController', 'adjustmentReport']);
        $this->router->get('/grades/panitia-report', ['App\Controllers\PanitiaController', 'report']);
        $this->router->post('/grades/create', ['App\Controllers\GradeController', 'create']);
        $this->router->get('/grades/edit', ['App\Controllers\GradeController', 'edit']);
        $this->router->post('/grades/update', ['App\Controllers\GradeController', 'update']);
        $this->router->get('/grades/delete', ['App\Controllers\GradeController', 'delete']);
        $this->router->get('/grades/trash', ['App\Controllers\GradeController', 'trash']);
        $this->router->get('/grades/restore', ['App\Controllers\GradeController', 'restore']);
        $this->router->get('/grades/forceDelete', ['App\Controllers\GradeController', 'force_delete']);
        $this->router->post('/grades/unlock', ['App\Controllers\GradeController', 'unlock']);
        
        // Panitia Ujian Routes
        $this->router->get('/grades/panitia', ['App\Controllers\PanitiaController', 'index']);
        $this->router->post('/grades/panitia/session/status', ['App\Controllers\PanitiaController', 'updateSessionStatus']);
        $this->router->post('/grades/panitia/committee/update', ['App\Controllers\PanitiaController', 'updateCommittee']);

        // Piket Routes
        $this->router->get('/piket/office', ['App\Controllers\PiketController', 'indexOffice']);
        $this->router->post('/piket/office/update', ['App\Controllers\PiketController', 'updateOffice']);
        $this->router->get('/piket/roaming', ['App\Controllers\PiketController', 'indexRoaming']);
        $this->router->post('/piket/roaming/update', ['App\Controllers\PiketController', 'updateRoaming']);

        // Page Routes
        $this->router->get('/tanqih', ['App\Controllers\TanqihController', 'index']);
        $this->router->post('/tanqih/verify', ['App\Controllers\TanqihController', 'verify']);
        $this->router->get('/tanqih/report', ['App\Controllers\TanqihController', 'report']);

        // Weekly Report Routes
        $this->router->get('/weekly-report', ['App\Controllers\WeeklyReportController', 'index']);
        $this->router->get('/weekly-report/teacher-attendance', ['App\Controllers\WeeklyReportController', 'printTeacherAttendance']);
        $this->router->get('/weekly-report/student-attendance', ['App\Controllers\WeeklyReportController', 'printStudentAttendance']);
        $this->router->get('/weekly-report/tanqih', ['App\Controllers\WeeklyReportController', 'printTanqih']);

        // Attendance Routes
        $this->router->get('/attendance', ['App\Controllers\AttendanceController', 'index']);
        $this->router->post('/attendance/store', ['App\Controllers\AttendanceController', 'store']);
        $this->router->get('/attendance/report', ['App\Controllers\AttendanceController', 'report']);
        $this->router->get('/attendance/teacher-report', ['App\Controllers\AttendanceController', 'teacherReport']);
        $this->router->get('/teacher-attendance/report', ['App\Controllers\AttendanceController', 'teacherReport']);

        // Student Attendance Routes (Absensi Santri)
        $this->router->get('/student-attendance', ['App\Controllers\StudentAttendanceController', 'index']);
        $this->router->post('/student-attendance/store', ['App\Controllers\StudentAttendanceController', 'store']);

        // Modul Pemantauan Perkembangan Santri (Student Development)
        $this->router->get('/student-development', ['App\Modules\StudentDevelopment\Controllers\DevelopmentController', 'index']);
        $this->router->get('/student-development/observe', ['App\Modules\StudentDevelopment\Controllers\DevelopmentController', 'observe']);
        $this->router->get('/student-development/observe/edit', ['App\Modules\StudentDevelopment\Controllers\DevelopmentController', 'edit']);
        $this->router->post('/student-development/observe/store', ['App\Modules\StudentDevelopment\Controllers\DevelopmentController', 'storeObservation']);
        $this->router->post('/student-development/observe/update', ['App\Modules\StudentDevelopment\Controllers\DevelopmentController', 'updateObservation']);
        $this->router->get('/student-development/student', ['App\Modules\StudentDevelopment\Controllers\DevelopmentController', 'studentProfile']);
        $this->router->post('/student-development/observation/delete', ['App\Modules\StudentDevelopment\Controllers\DevelopmentController', 'deleteObservation']);
        $this->router->post('/student-development/observation/context', ['App\Modules\StudentDevelopment\Controllers\DevelopmentController', 'updateContext']);
        $this->router->post('/student-development/observation/respond', ['App\Modules\StudentDevelopment\Controllers\DevelopmentController', 'addResponse']);
        $this->router->get('/api/student-development/class-subjects', ['App\Modules\StudentDevelopment\Controllers\DevelopmentController', 'getClassSubjects']);
        
        // Admin category settings
        $this->router->get('/student-development/categories', ['App\Modules\StudentDevelopment\Controllers\DevelopmentController', 'categories']);
        $this->router->post('/student-development/categories/store', ['App\Modules\StudentDevelopment\Controllers\DevelopmentController', 'storeCategory']);
        $this->router->post('/student-development/categories/update', ['App\Modules\StudentDevelopment\Controllers\DevelopmentController', 'updateCategory']);
        $this->router->get('/student-development/categories/delete', ['App\Modules\StudentDevelopment\Controllers\DevelopmentController', 'deleteCategory']);

        // PBM Committee Routes (Bagian PBM)
        $this->router->get('/student-attendance/pbm', ['App\Controllers\StudentAttendanceController', 'pbmIndex']);
        $this->router->post('/student-attendance/pbm/session/status', ['App\Controllers\StudentAttendanceController', 'updateSessionStatus']);
        $this->router->post('/student-attendance/pbm/committee/update', ['App\Controllers\StudentAttendanceController', 'updateCommittee']);

        // Students Routes (Modul)
        $this->router->get('/students', ['App\Modules\Students\Controllers\StudentController', 'index']);
        $this->router->get('/students/create', ['App\Modules\Students\Controllers\StudentController', 'create']);
        $this->router->post('/students/store', ['App\Modules\Students\Controllers\StudentController', 'store']);
        $this->router->get('/students/edit', ['App\Modules\Students\Controllers\StudentController', 'edit']);
        $this->router->post('/students/update', ['App\Modules\Students\Controllers\StudentController', 'update']);
        $this->router->get('/students/delete', ['App\Modules\Students\Controllers\StudentController', 'delete']);
        $this->router->get('/students/trash', ['App\Modules\Students\Controllers\StudentController', 'trash']);
        $this->router->get('/students/restore', ['App\Modules\Students\Controllers\StudentController', 'restore']);
        $this->router->get('/students/forceDelete', ['App\Modules\Students\Controllers\StudentController', 'forceDelete']);
        $this->router->get('/students/promote', ['App\Modules\Students\Controllers\StudentController', 'promote']);
        $this->router->post('/students/promote/store', ['App\Modules\Students\Controllers\StudentController', 'processPromotion']);
        $this->router->post('/students/export', ['App\Modules\Students\Controllers\StudentController', 'export']);
        $this->router->get('/students/statistik', ['App\Modules\Students\Controllers\StudentController', 'statistics']);

        // API regions proxy
        $this->router->get('/api/regions', ['App\Modules\Students\Controllers\StudentController', 'apiRegions']);
        $this->router->get('/api/postal-codes', ['App\Modules\Students\Controllers\StudentController', 'apiPostalCode']);
        $this->router->get('/api/kelas', ['App\Modules\Students\Controllers\StudentController', 'apiGetKelas']);

        // Public PPSB Routes
        $this->router->get('/ppsb/daftar', ['App\Modules\Students\Controllers\PpsbController', 'register']);
        $this->router->post('/ppsb/store', ['App\Modules\Students\Controllers\PpsbController', 'storePublic']);
        $this->router->get('/ppsb/success', ['App\Modules\Students\Controllers\PpsbController', 'success']);

        // Admin PPSB Routes
        $this->router->get('/admin/ppsb', ['App\Modules\Students\Controllers\PpsbController', 'adminIndex']);
        $this->router->get('/admin/ppsb/statistik', ['App\Modules\Students\Controllers\PpsbController', 'statistics']);
        $this->router->get('/admin/ppsb/edit', ['App\Modules\Students\Controllers\PpsbController', 'edit']);
        $this->router->post('/admin/ppsb/update', ['App\Modules\Students\Controllers\PpsbController', 'updateData']);
        $this->router->post('/admin/ppsb/status', ['App\Modules\Students\Controllers\PpsbController', 'updateStatus']);
        $this->router->post('/admin/ppsb/bulk', ['App\Modules\Students\Controllers\PpsbController', 'bulkAction']);
        $this->router->post('/admin/ppsb/enroll', ['App\Modules\Students\Controllers\PpsbController', 'enroll']);
        $this->router->post('/admin/ppsb/cancel-enroll', ['App\Modules\Students\Controllers\PpsbController', 'cancelEnroll']);
        $this->router->get('/admin/ppsb/delete', ['App\Modules\Students\Controllers\PpsbController', 'delete']);
        $this->router->post('/admin/ppsb/import-csv', ['App\Modules\Students\Controllers\PpsbController', 'importCsv']);

        // Student History & Inactive Management
        $this->router->get('/students/history', ['App\Modules\Students\Controllers\StudentController', 'history']);
        $this->router->post('/students/history/update-status', ['App\Modules\Students\Controllers\StudentController', 'updateStatus']);
        $this->router->post('/students/history/re-enroll', ['App\Modules\Students\Controllers\StudentController', 'reEnroll']);
        $this->router->post('/students/history/rollback', ['App\Modules\Students\Controllers\StudentController', 'rollbackHistory']);

        // Academic Year Routes
        $this->router->get('/academic-years', ['App\Controllers\AcademicYearController', 'index']);
        $this->router->post('/academic-years/store', ['App\Controllers\AcademicYearController', 'store']);
        $this->router->post('/academic-years/set-active', ['App\Controllers\AcademicYearController', 'setActive']);

        // Academic Calendar Routes
        $this->router->get('/academic-calendar', ['App\Controllers\AcademicCalendarController', 'index']);
        $this->router->post('/academic-calendar/store', ['App\Controllers\AcademicCalendarController', 'store']);
        $this->router->get('/academic-calendar/edit', ['App\Controllers\AcademicCalendarController', 'edit']);
        $this->router->post('/academic-calendar/update', ['App\Controllers\AcademicCalendarController', 'update']);
        $this->router->get('/academic-calendar/delete', ['App\Controllers\AcademicCalendarController', 'delete']);


        // Teacher Leaves (Izin Mengajar)
        $this->router->get('/leaves', ['App\Controllers\TeacherLeaveController', 'index']);
        $this->router->post('/leaves/delete', ['App\Controllers\TeacherLeaveController', 'delete']);
        $this->router->post('/leaves/store', ['App\Controllers\TeacherLeaveController', 'store']);
        $this->router->post('/leaves/store_ajax', ['App\Controllers\TeacherLeaveController', 'storeAjax']);
        $this->router->post('/leaves/details', ['App\Controllers\TeacherLeaveController', 'getLeaveDetails']);
        $this->router->post('/leaves/schedules', ['App\Controllers\TeacherLeaveController', 'getSchedules']);
        $this->router->post('/leaves/daily_substitutes', ['App\Controllers\TeacherLeaveController', 'getDailySubstitutes']);
        $this->router->post('/leaves/recommendations', ['App\Controllers\TeacherLeaveController', 'getRecommendations']);
        $this->router->get('/leaves/print_substitute', ['App\Controllers\TeacherLeaveController', 'printSubstitute']);
        $this->router->get('/leaves/assistants', ['App\Controllers\TeacherLeaveController', 'assistants']);
        $this->router->post('/leaves/assistants/store', ['App\Controllers\TeacherLeaveController', 'storeAssistant']);
        $this->router->post('/leaves/assistants/delete', ['App\Controllers\TeacherLeaveController', 'deleteAssistant']);
        $this->router->post('/leaves/teacher_subjects', ['App\Controllers\TeacherLeaveController', 'getTeacherSubjects']);
        $this->router->get('/leaves/statistics', ['App\Controllers\TeacherLeaveController', 'statistics']);
        $this->router->post('/leaves/statistics/details', ['App\Controllers\TeacherLeaveController', 'statisticsDetails']);
        $this->router->post('/leaves/statistics/full-list', ['App\Controllers\TeacherLeaveController', 'statisticsFullList']);

        // WhatsApp Worker Route
        $this->router->get('/whatsapp/process', ['App\Controllers\WhatsappWorkerController', 'processQueue']);

        // Muwajjah (Belajar Malam Wali Kelas) Routes
        $this->router->get('/muwajjah', ['App\Controllers\MuwajjahController', 'index']);
        $this->router->post('/muwajjah/store', ['App\Controllers\MuwajjahController', 'store']);
        $this->router->get('/muwajjah/report', ['App\Controllers\MuwajjahController', 'report']);
        $this->router->get('/piket/muwajjah', ['App\Controllers\MuwajjahController', 'piketSchedule']);
        $this->router->post('/piket/muwajjah/update', ['App\Controllers\MuwajjahController', 'updatePiketSchedule']);

        // Smart Tap RFID Attendance Routes
        $this->router->get('/smart-tap/live', ['App\Controllers\SmartTapController', 'live']);
        $this->router->post('/smart-tap/reassign-logs', ['App\Controllers\SmartTapController', 'reassignLogs']);
        $this->router->get('/smart-tap/reports', ['App\Controllers\SmartTapController', 'reports']);
        $this->router->get('/smart-tap/reports/export', ['App\Controllers\SmartTapController', 'exportReports']);
        $this->router->get('/smart-tap/permissions', ['App\Controllers\SmartTapController', 'permissions']);
        $this->router->get('/smart-tap/search-person', ['App\Controllers\SmartTapController', 'searchPerson']);
        $this->router->post('/smart-tap/permissions/store', ['App\Controllers\SmartTapController', 'storePermission']);
        $this->router->get('/smart-tap/permissions/delete', ['App\Controllers\SmartTapController', 'deletePermission']);
        $this->router->post('/smart-tap/exemptions/store', ['App\Controllers\SmartTapController', 'storeExemption']);
        $this->router->get('/smart-tap/exemptions/delete', ['App\Controllers\SmartTapController', 'deleteExemption']);
        $this->router->post('/smart-tap/waivers/store', ['App\Controllers\SmartTapController', 'storeWaiver']);
        $this->router->get('/smart-tap/waivers/delete', ['App\Controllers\SmartTapController', 'deleteWaiver']);
        $this->router->get('/smart-tap/events', ['App\Controllers\SmartTapController', 'events']);
        $this->router->post('/smart-tap/events/store', ['App\Controllers\SmartTapController', 'storeEvent']);
        $this->router->post('/smart-tap/events/update-participants', ['App\Controllers\SmartTapController', 'updateParticipants']);
        $this->router->get('/smart-tap/events/delete', ['App\Controllers\SmartTapController', 'deleteEvent']);
        $this->router->get('/smart-tap/cards', ['App\Controllers\SmartTapController', 'cards']);
        $this->router->post('/smart-tap/cards/pair', ['App\Controllers\SmartTapController', 'pairCard']);
        $this->router->post('/smart-tap/cards/unpair', ['App\Controllers\SmartTapController', 'unpairCard']);
        $this->router->get('/smart-tap/devices', ['App\Controllers\SmartTapController', 'devices']);
        $this->router->post('/smart-tap/devices/store', ['App\Controllers\SmartTapController', 'storeDevice']);
        $this->router->get('/smart-tap/devices/token', ['App\Controllers\SmartTapController', 'regenerateDeviceToken']);
        $this->router->post('/smart-tap/devices/start-setup', ['App\Controllers\SmartTapController', 'startSetup']);
        $this->router->get('/smart-tap/devices/setup-status', ['App\Controllers\SmartTapController', 'setupStatus']);
        $this->router->post('/smart-tap/devices/cancel-setup', ['App\Controllers\SmartTapController', 'cancelSetup']);
        $this->router->post('/smart-tap/devices/pairing-code', ['App\Controllers\SmartTapController', 'generatePairingCode']);
        $this->router->get('/smart-tap/devices/pairing-code', ['App\Controllers\SmartTapController', 'generatePairingCode']);
        $this->router->post('/smart-tap/devices/unpair', ['App\Controllers\SmartTapController', 'unpairDevice']);
        $this->router->get('/smart-tap/devices/unpair', ['App\Controllers\SmartTapController', 'unpairDevice']);
        $this->router->get('/smart-tap/devices/delete', ['App\Controllers\SmartTapController', 'deleteDevice']);
        $this->router->get('/smart-tap/download-client', ['App\Controllers\SmartTapController', 'downloadClient']);
        $this->router->get('/smart-tap/officers', ['App\Controllers\SmartTapController', 'officers']);
        $this->router->post('/smart-tap/officers/update', ['App\Controllers\SmartTapController', 'updateOfficers']);
        $this->router->get('/smart-tap/officers/delete', ['App\Controllers\SmartTapController', 'deleteOfficer']);

        // Smart Tap PWA Tablet Kiosk Routes
        $this->router->get('/smart-tap/kiosk', ['App\Controllers\SmartTapController', 'kiosk']);
        $this->router->get('/smart-tap/manifest.json', ['App\Controllers\SmartTapController', 'kioskManifest']);

        // Smart Tap Offline Sync & API Routes
        $this->router->post('/api/smart-tap/handshake', ['App\Controllers\SmartTapApiController', 'handshake']);
        $this->router->post('/api/smart-tap/pair', ['App\Controllers\SmartTapApiController', 'pairDevice']);
        $this->router->get('/api/smart-tap/version', ['App\Controllers\SmartTapApiController', 'version']);
        $this->router->get('/api/smart-tap/download-update', ['App\Controllers\SmartTapApiController', 'downloadUpdate']);
        $this->router->get('/downloads/smart-tap-update.zip', ['App\Controllers\SmartTapApiController', 'downloadUpdate']);
        $this->router->get('/api/smart-tap/sync-master', ['App\Controllers\SmartTapApiController', 'syncMaster']);
        $this->router->post('/api/smart-tap/sync-logs', ['App\Controllers\SmartTapApiController', 'syncLogs']);
        $this->router->get('/api/smart-tap/live-data', ['App\Controllers\SmartTapApiController', 'liveData']);
        $this->router->get('/api/smart-tap/ping', ['App\Controllers\SmartTapApiController', 'ping']);
        $this->router->post('/api/smart-tap/ping', ['App\Controllers\SmartTapApiController', 'ping']);

        // KMI Mobile App REST API Routes
        $this->router->post('/api/mobile/login', ['App\Controllers\MobileApiController', 'login']);
        $this->router->post('/api/mobile/logout', ['App\Controllers\MobileApiController', 'logout']);
        $this->router->get('/api/mobile/profile', ['App\Controllers\MobileApiController', 'profile']);
        $this->router->post('/api/mobile/profile/update', ['App\Controllers\MobileApiController', 'updateProfile']);
        $this->router->post('/api/mobile/profile/photo', ['App\Controllers\MobileApiController', 'updatePhoto']);
        $this->router->post('/api/mobile/profile/password', ['App\Controllers\MobileApiController', 'updatePassword']);
        $this->router->get('/api/mobile/avatar', ['App\Controllers\MobileApiController', 'avatar']);
        $this->router->get('/api/mobile/dashboard', ['App\Controllers\MobileApiController', 'dashboard']);
        $this->router->get('/api/mobile/presensi', ['App\Controllers\MobileApiController', 'presensi']);
        $this->router->get('/api/mobile/tanqih', ['App\Controllers\MobileApiController', 'tanqih']);
        $this->router->get('/api/mobile/jadwal', ['App\Controllers\MobileApiController', 'jadwal']);
        $this->router->get('/api/mobile/absensi-mengajar', ['App\Controllers\MobileApiController', 'absensiMengajar']);
        $this->router->get('/api/mobile/kalender-akademik', ['App\Controllers\MobileApiController', 'kalenderAkademik']);
        $this->router->get('/api/mobile/berita', ['App\Controllers\MobileApiController', 'berita']);
        $this->router->get('/api/mobile/berita/image', ['App\Controllers\MobileApiController', 'beritaImage']);
        $this->router->get('/api/mobile/student-development', ['App\Controllers\MobileApiController', 'studentDevelopmentList']);
        $this->router->get('/api/mobile/student-development/options', ['App\Controllers\MobileApiController', 'studentDevelopmentOptions']);
        $this->router->get('/api/mobile/student-development/detail', ['App\Controllers\MobileApiController', 'studentDevelopmentDetail']);
        $this->router->post('/api/mobile/student-development/store', ['App\Controllers\MobileApiController', 'studentDevelopmentStore']);
        $this->router->post('/api/mobile/student-development/respond', ['App\Controllers\MobileApiController', 'studentDevelopmentRespond']);
        $this->router->get('/api/mobile/piket-keliling', ['App\Controllers\MobileApiController', 'piketKeliling']);
        $this->router->post('/api/mobile/piket-keliling/store', ['App\Controllers\MobileApiController', 'piketKelilingStore']);
        $this->router->get('/api/mobile/notifications', ['App\Controllers\MobileApiController', 'notifications']);
        $this->router->post('/api/mobile/notifications/read', ['App\Controllers\MobileApiController', 'markNotificationRead']);
        $this->router->post('/api/mobile/notifications/fcm-token', ['App\Controllers\MobileApiController', 'registerFcmToken']);
        $this->router->post('/api/mobile/notifications/test', ['App\Controllers\MobileApiController', 'sendTestNotification']);

        // Ekskul - Olahraga & Kebugaran Module Routes
        $this->router->get('/ekskul/runner', ['App\Controllers\SportController', 'redirectLegacy']);
        $this->router->get('/ekskul/olahraga', ['App\Controllers\SportController', 'index']);
        $this->router->get('/ekskul/olahraga/user-activities', ['App\Controllers\SportController', 'getUserActivities']);
        $this->router->get('/ekskul/olahraga/recap-slip', ['App\Controllers\SportController', 'getUserRecapSlip']);
        $this->router->post('/ekskul/olahraga/join', ['App\Controllers\SportController', 'join']);
        $this->router->post('/ekskul/olahraga/activity/store', ['App\Controllers\SportController', 'submitActivity']);
        $this->router->post('/ekskul/olahraga/activity/update', ['App\Controllers\SportController', 'updateActivity']);
        $this->router->post('/ekskul/olahraga/activity/delete', ['App\Controllers\SportController', 'deleteActivity']);
        $this->router->post('/ekskul/olahraga/activity/verify', ['App\Controllers\SportController', 'verifyActivity']);
        $this->router->post('/ekskul/olahraga/events/store', ['App\Controllers\SportController', 'saveEvent']);
        $this->router->post('/ekskul/olahraga/events/delete', ['App\Controllers\SportController', 'deleteEvent']);
        $this->router->post('/ekskul/olahraga/groups/store', ['App\Controllers\SportController', 'saveGroup']);
        $this->router->post('/ekskul/olahraga/groups/delete', ['App\Controllers\SportController', 'deleteGroup']);
        $this->router->post('/ekskul/olahraga/managers/store', ['App\Controllers\SportController', 'saveManager']);
        $this->router->post('/ekskul/olahraga/managers/delete', ['App\Controllers\SportController', 'deleteManager']);
    }

    public function run()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS' && strpos($_SERVER['REQUEST_URI'] ?? '', '/api/mobile/') !== false) {
            http_response_code(204);
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Headers: Authorization, Content-Type');
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            exit;
        }
        try {
            echo $this->router->dispatch($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD']);
        } catch (\Throwable $e) {
            if (defined('APP_ENV') && APP_ENV === 'development') {
                echo "<h1>App Error</h1>";
                echo "<p><strong>Message:</strong> " . $e->getMessage() . "</p>";
                echo "<p><strong>File:</strong> " . $e->getFile() . " on line " . $e->getLine() . "</p>";
                echo "<pre>" . $e->getTraceAsString() . "</pre>";
            } else {
                error_log("App Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
                http_response_code(500);
                $errorView = __DIR__ . '/../Views/errors/500.php';
                if (file_exists($errorView)) {
                    include $errorView;
                } else {
                    echo "<h1>500 Internal Server Error</h1>";
                    echo "<p>Something went wrong. Please try again later.</p>";
                }
            }
        }
    }
}
