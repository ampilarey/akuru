<?php

use App\Domains\Academics\Http\Controllers\AbsenceNoteReviewController;
use App\Domains\Academics\Http\Controllers\AbsencesTodayController;
use App\Domains\Academics\Http\Controllers\AbsenceTypeController;
use App\Domains\Academics\Http\Controllers\AcademicYearController;
use App\Domains\Academics\Http\Controllers\AnnouncementController;
use App\Domains\Academics\Http\Controllers\AttendancePolicyController;
use App\Domains\Academics\Http\Controllers\AttendanceReportController;
use App\Domains\Academics\Http\Controllers\BehaviorRecordController;
use App\Domains\Academics\Http\Controllers\CalendarDayController;
use App\Domains\Academics\Http\Controllers\ClassDirectoryController;
use App\Domains\Academics\Http\Controllers\CoursePlanController;
use App\Domains\Academics\Http\Controllers\DailyAttendanceController;
use App\Domains\Academics\Http\Controllers\FoundItemController;
use App\Domains\Academics\Http\Controllers\GateMovementController;
use App\Domains\Academics\Http\Controllers\MaterialFileController;
use App\Domains\Academics\Http\Controllers\MeetingSlotController;
use App\Domains\Academics\Http\Controllers\PeriodDirectoryController;
use App\Domains\Academics\Http\Controllers\PickupConsoleController;
use App\Domains\Academics\Http\Controllers\PromotionController;
use App\Domains\Academics\Http\Controllers\RegisterReportController;
use App\Domains\Academics\Http\Controllers\RoomBookingController;
use App\Domains\Academics\Http\Controllers\RoomDirectoryController;
use App\Domains\Academics\Http\Controllers\SchoolRequestController;
use App\Domains\Academics\Http\Controllers\SchoolRequestDocumentController;
use App\Domains\Academics\Http\Controllers\StudentWorkController;
use App\Domains\Academics\Http\Controllers\SubstitutionRequestController;
use App\Domains\Academics\Http\Controllers\TeacherRegisterController;
use App\Domains\Academics\Http\Controllers\TeachingMaterialController;
use App\Domains\Academics\Http\Controllers\TeachMeetingController;
use App\Domains\Academics\Http\Controllers\TimetableBuilderController;
use App\Domains\Academics\Legacy\Http\Controllers\ELearningController;
use App\Domains\Admissions\Http\Controllers\AdminEnrollmentController;
use App\Domains\Circulation\Http\Controllers\CirculationController;
use App\Domains\Commerce\Http\Controllers\AdminCommerceController;
use App\Domains\Courses\Components\Arabic\Http\Controllers\CatalogArabicReferenceController;
use App\Domains\Courses\Components\Arabic\Http\Controllers\CatalogArabicReportController;
use App\Domains\Courses\Components\Arabic\Http\Controllers\LearnArabicReportController;
use App\Domains\Courses\Components\Clubs\Http\Controllers\ClubController;
use App\Domains\Courses\Components\Quran\Http\Controllers\CatalogQuranReferenceController;
use App\Domains\Courses\Components\Quran\Http\Controllers\LearnQuranController;
use App\Domains\Courses\Components\Quran\Http\Controllers\QuranMushafController;
use App\Domains\Courses\Components\Quran\Http\Controllers\QuranPageController;
use App\Domains\Courses\Components\Quran\Http\Controllers\TeachQuranMilestoneController;
use App\Domains\Courses\Components\Quran\Http\Controllers\TeachQuranSessionController;
use App\Domains\Courses\Components\Quran\Http\Controllers\TeachRecitationController;
use App\Domains\Courses\Http\Controllers\AudienceController;
use App\Domains\Courses\Http\Controllers\CatalogActivityController;
use App\Domains\Courses\Http\Controllers\CatalogAssessmentController;
use App\Domains\Courses\Http\Controllers\CatalogMediaController;
use App\Domains\Courses\Http\Controllers\CatalogQuestionController;
use App\Domains\Courses\Http\Controllers\CatalogQuranOversightController;
use App\Domains\Courses\Http\Controllers\CatalogReportsController;
use App\Domains\Courses\Http\Controllers\CatalogReviewController;
use App\Domains\Courses\Http\Controllers\CatalogRubricController;
use App\Domains\Courses\Http\Controllers\CourseCertificateController;
use App\Domains\Courses\Http\Controllers\CourseCompletionReportController;
use App\Domains\Courses\Http\Controllers\CourseForumController;
use App\Domains\Courses\Http\Controllers\CourseLevelController;
use App\Domains\Courses\Http\Controllers\CourseOutlineController;
use App\Domains\Courses\Http\Controllers\CourseSubjectController;
use App\Domains\Courses\Http\Controllers\EngineCourseController;
use App\Domains\Courses\Http\Controllers\GlossaryController;
use App\Domains\Courses\Http\Controllers\I18nPreviewController;
use App\Domains\Courses\Http\Controllers\LearnActivityController;
use App\Domains\Courses\Http\Controllers\LearnAssessmentController;
use App\Domains\Courses\Http\Controllers\LearnCatalogController;
use App\Domains\Courses\Http\Controllers\LearnCourseController;
use App\Domains\Courses\Http\Controllers\LearnDashboardController;
use App\Domains\Courses\Http\Controllers\LearnLessonController;
use App\Domains\Courses\Http\Controllers\LearnMediaController;
use App\Domains\Courses\Http\Controllers\LearnScheduleController;
use App\Domains\Courses\Http\Controllers\LessonPlayerController;
use App\Domains\Courses\Http\Controllers\TeachQuranAssignmentController;
use App\Domains\ExamsGrades\Http\Controllers\AwardController;
use App\Domains\ExamsGrades\Http\Controllers\CompetencyController;
use App\Domains\ExamsGrades\Http\Controllers\ExamController;
use App\Domains\ExamsGrades\Http\Controllers\ExamMarkController;
use App\Domains\ExamsGrades\Http\Controllers\ExamTypeController;
use App\Domains\ExamsGrades\Http\Controllers\GradebookController;
use App\Domains\ExamsGrades\Http\Controllers\GradeScaleController;
use App\Domains\ExamsGrades\Http\Controllers\ReportCardController;
use App\Domains\ExamsGrades\Http\Controllers\ReportCardTemplateController;
use App\Domains\ExamsGrades\Http\Controllers\StandardController;
use App\Domains\ExamsGrades\Http\Controllers\WeightSchemeController;
use App\Domains\Finance\Http\Controllers\ArrearsController;
use App\Domains\Finance\Http\Controllers\BankStatementController;
use App\Domains\Finance\Http\Controllers\CollectionsController;
use App\Domains\Finance\Http\Controllers\FeeAdjustmentController;
use App\Domains\Finance\Http\Controllers\FeeItemController;
use App\Domains\Finance\Http\Controllers\FeeStructureController;
use App\Domains\Finance\Http\Controllers\FinanceSettingsController;
use App\Domains\Finance\Http\Controllers\InvoiceController;
use App\Domains\Finance\Http\Controllers\ManualReceiptController;
use App\Domains\Finance\Http\Controllers\PaymentPlanController;
use App\Domains\Finance\Http\Controllers\ReceiptDocumentController;
use App\Domains\Finance\Http\Controllers\ReconciliationController;
use App\Domains\Forms\Http\Controllers\FormAdminController;
use App\Domains\Forms\Http\Controllers\PortalFormController;
use App\Domains\Hifz\Http\Controllers\QuranProgressController;
use App\Domains\HR\Http\Controllers\AppraisalController;
use App\Domains\HR\Http\Controllers\ComplianceController;
use App\Domains\HR\Http\Controllers\CpdRecordController;
use App\Domains\HR\Http\Controllers\HrSettingsController;
use App\Domains\HR\Http\Controllers\InstructorController as AdminInstructorController;
use App\Domains\HR\Http\Controllers\JobApplicationController;
use App\Domains\HR\Http\Controllers\JobPostingController;
use App\Domains\HR\Http\Controllers\LeaveBalanceController;
use App\Domains\HR\Http\Controllers\LeaveTypeController;
use App\Domains\HR\Http\Controllers\LessonObservationController;
use App\Domains\HR\Http\Controllers\OnboardingController;
use App\Domains\HR\Http\Controllers\PayrollPeriodController;
use App\Domains\HR\Http\Controllers\PayslipDocumentController;
use App\Domains\HR\Http\Controllers\StaffAttendanceController;
use App\Domains\HR\Http\Controllers\StaffAttendanceReportController;
use App\Domains\HR\Http\Controllers\StaffContractController;
use App\Domains\Identity\Http\Controllers\LinkedAccountController;
use App\Domains\Identity\Http\Controllers\ProfileController;
use App\Domains\Library\Http\Controllers\AdminLibraryController;
use App\Domains\Notifications\Http\Controllers\NotificationController;
use App\Domains\Offerings\Http\Controllers\CourseOfferingController;
use App\Domains\Offerings\Http\Controllers\OfferingSessionController;
use App\Domains\Offerings\Http\Controllers\TeacherScheduleController;
use App\Domains\People\Http\Controllers\CustomFieldDefinitionController;
use App\Domains\People\Http\Controllers\SensitiveNoteController;
use App\Domains\People\Http\Controllers\StaffDirectoryController;
use App\Domains\People\Http\Controllers\StudentConsentController;
use App\Domains\People\Http\Controllers\StudentDirectoryController;
use App\Domains\Portal\Http\Controllers\DashboardController;
use App\Domains\Portal\Http\Controllers\GuardianChildrenController;
use App\Domains\Portal\Http\Controllers\MyAccountController;
use App\Domains\Portal\Http\Controllers\PortalAbsenceNoteController;
use App\Domains\Portal\Http\Controllers\PortalAnnouncementController;
use App\Domains\Portal\Http\Controllers\PortalAppraisalController;
use App\Domains\Portal\Http\Controllers\PortalAttendanceController;
use App\Domains\Portal\Http\Controllers\PortalAwardController;
use App\Domains\Portal\Http\Controllers\PortalBehaviorController;
use App\Domains\Portal\Http\Controllers\PortalEventController;
use App\Domains\Portal\Http\Controllers\PortalExamController;
use App\Domains\Portal\Http\Controllers\PortalFoundItemController;
use App\Domains\Portal\Http\Controllers\PortalHolidayController;
use App\Domains\Portal\Http\Controllers\PortalHomeController;
use App\Domains\Portal\Http\Controllers\PortalHomeworkController;
use App\Domains\Portal\Http\Controllers\PortalInvoiceController;
use App\Domains\Portal\Http\Controllers\PortalLearningController;
use App\Domains\Portal\Http\Controllers\PortalLeaveBalanceController;
use App\Domains\Portal\Http\Controllers\PortalLoanController;
use App\Domains\Portal\Http\Controllers\PortalMeetingController;
use App\Domains\Portal\Http\Controllers\PortalMessageController;
use App\Domains\Portal\Http\Controllers\PortalMovementController;
use App\Domains\Portal\Http\Controllers\PortalNotificationController;
use App\Domains\Portal\Http\Controllers\PortalPayslipController;
use App\Domains\Portal\Http\Controllers\PortalPerformanceController;
use App\Domains\Portal\Http\Controllers\PortalPickupController;
use App\Domains\Portal\Http\Controllers\PortalReportCardController;
use App\Domains\Portal\Http\Controllers\PortalStaffCheckInController;
use App\Domains\Portal\Http\Controllers\PortalStudentWorkController;
use App\Domains\Portal\Http\Controllers\StaffOverviewController;
use App\Domains\Portal\Http\Controllers\TeacherHomeController;
use App\Domains\PrayerTimes\Http\Controllers\Admin\BroadcastController as AdminPrayerBroadcastController;
use App\Domains\PrayerTimes\Http\Controllers\Admin\ImportController as AdminPrayerImportController;
use App\Domains\PrayerTimes\Http\Controllers\Admin\IslandController as AdminPrayerIslandController;
use App\Domains\PrayerTimes\Http\Controllers\Admin\RecipientGroupController as AdminPrayerGroupController;
use App\Domains\Settings\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Domains\Settings\Http\Controllers\AnalyticsController;
use App\Domains\Website\Http\Controllers\Admin\PublicSite\CourseController as AdminCourseController;
use App\Domains\Website\Http\Controllers\Admin\PublicSite\DailyContentController as AdminDailyContentController;
use App\Domains\Website\Http\Controllers\Admin\PublicSite\DailySubscriptionController as AdminDailySubscriptionController;
use App\Domains\Website\Http\Controllers\Admin\PublicSite\FunnelController as AdminFunnelController;
use App\Domains\Website\Http\Controllers\Admin\PublicSite\LeadController as AdminLeadController;
use App\Domains\Website\Http\Controllers\Admin\PublicSite\PageController as AdminPageController;
use App\Domains\Website\Http\Controllers\EventAdminController;
use App\Support\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

// Authentication routes (using Breeze)
require __DIR__.'/auth.php';

// Language switching
Route::get('/locale/{locale}', [LocaleController::class, 'setLocale'])->name('locale');

// Dashboard routes
// Akuru Curriculum S10: what the tool is, for anyone; a member's own home
// (PublicCurriculumController::show resolves the membership itself).
Route::get('curriculum', [\App\Domains\Curriculum\Http\Controllers\PublicCurriculumController::class, 'show'])->name('curriculum.home');

Route::middleware(['auth', 'trackActivity'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    // The full dashboards administrators used to land on; `/dashboard` now
    // sends them to `/admin`, which links these (STATUS §5ia).
    Route::get('/dashboard/numbers', [DashboardController::class, 'numbers'])->middleware('role:super_admin')->name('dashboard.numbers');
    Route::get('/dashboard/supervisor', [DashboardController::class, 'supervisor'])->middleware('role:supervisor')->name('dashboard.supervisor');
    Route::get('/portal/home/export', [PortalHomeController::class, 'export'])->name('portal.home.export');
    Route::get('/portal/home', [PortalHomeController::class, 'index'])->name('portal.home');
    // *My account* — the home of a person with no other workspace — and every
    // course enrolment a login made, inside the shell (docs/SIGN_IN_PLAN.md
    // ID2b). `my.enrollments` kept its name and address: the registration
    // flow, the receipt and the payment pages send people to it.
    Route::get('/my-account', [MyAccountController::class, 'index'])->name('account.home');
    // BLOG_PLAN BL1: a student asks to start a blog, and sees it once approved.
    Route::get('/my-blog', [\App\Domains\Library\Http\Controllers\StudentBlogController::class, 'index'])->name('my-blog');
    Route::post('/my-blog', [\App\Domains\Library\Http\Controllers\StudentBlogController::class, 'store'])->name('my-blog.store')->middleware('throttle:10,60,blog-request');
    // BL2a: posts, written on My blog and sent to be checked; a class teacher's queue.
    Route::post('/my-blog/posts', [\App\Domains\Library\Http\Controllers\BlogPostController::class, 'store'])->name('my-blog.posts.store')->middleware('throttle:60,60,blog-post');
    Route::post('/my-blog/posts/{post}', [\App\Domains\Library\Http\Controllers\BlogPostController::class, 'update'])->name('my-blog.posts.update')->whereNumber('post')->middleware('throttle:60,60,blog-post');
    Route::post('/my-blog/posts/{post}/submit', [\App\Domains\Library\Http\Controllers\BlogPostController::class, 'submit'])->name('my-blog.posts.submit')->whereNumber('post')->middleware('throttle:20,60,blog-post-submit');
    // BL6a: the writer's tip box switch, and their tips as CSV.
    Route::post('/my-blog/tips', [\App\Domains\Library\Http\Controllers\WriterTipsController::class, 'update'])->name('my-blog.tips')->middleware('throttle:20,60,blog-tips-switch');
    Route::post('/my-blog/payout', [\App\Domains\Library\Http\Controllers\WriterTipsController::class, 'payout'])->name('my-blog.payout')->middleware('throttle:5,60,blog-payout');
    Route::get('/my-blog/tips/export', [\App\Domains\Library\Http\Controllers\WriterTipsController::class, 'export'])->name('my-blog.tips.export');
    // BL5: the writer's comments switch.
    Route::post('/my-blog/comments', [\App\Domains\Library\Http\Controllers\StudentBlogController::class, 'comments'])->name('my-blog.comments')->middleware('throttle:20,60,blog-comments-switch');
    // BL3a: the page designer — a draft, sent to the office.
    Route::get('/my-blog/design', [\App\Domains\Library\Http\Controllers\BlogDesignController::class, 'index'])->name('my-blog.design');
    Route::post('/my-blog/design', [\App\Domains\Library\Http\Controllers\BlogDesignController::class, 'save'])->name('my-blog.design.save')->middleware('throttle:60,60,blog-design');
    Route::get('/my-blog/design/image/{kind}', [\App\Domains\Library\Http\Controllers\BlogDesignController::class, 'image'])->name('my-blog.design.image')->where('kind', 'banner|photo');
    Route::post('/my-blog/design/submit', [\App\Domains\Library\Http\Controllers\BlogDesignController::class, 'submit'])->name('my-blog.design.submit')->middleware('throttle:20,60,blog-design-submit');
    Route::get('/teach/blog-posts', [\App\Domains\Library\Http\Controllers\TeacherBlogPostController::class, 'index'])->name('teach.blog-posts');
    Route::post('/teach/blog-posts/{post}/decide', [\App\Domains\Library\Http\Controllers\TeacherBlogPostController::class, 'decide'])->name('teach.blog-posts.decide')->whereNumber('post')->middleware('throttle:60,60,blog-post-check');
    Route::get('/my-enrollments/export', [MyAccountController::class, 'export'])->name('my.enrollments.export');
    Route::get('/my-enrollments', [MyAccountController::class, 'enrolments'])->name('my.enrollments');
    // COMMERCE_PARITY_PLAN P6b: a driver's deliveries, and the proof photo (the office, or the driver who took it).
    Route::get('/deliveries', [\App\Domains\Bookshop\Http\Controllers\DriverController::class, 'index'])->name('deliveries.index');
    Route::post('/deliveries/{delivery}/picked-up', [\App\Domains\Bookshop\Http\Controllers\DriverController::class, 'pickUp'])->name('deliveries.picked-up')->whereNumber('delivery');
    Route::post('/deliveries/{delivery}/delivered', [\App\Domains\Bookshop\Http\Controllers\DriverController::class, 'deliver'])->name('deliveries.delivered')->whereNumber('delivery')->middleware('throttle:30,1,delivery-proof');
    // P7a: a complaint's photo — the customer, the shop, or the office.
    Route::get('/complaints/{complaint}/photo', [\App\Domains\Bookshop\Http\Controllers\AdminComplaintController::class, 'photo'])->name('complaints.photo')->whereNumber('complaint');
    Route::get('/deliveries/{delivery}/proof', [\App\Domains\Bookshop\Http\Controllers\DriverController::class, 'proof'])->name('deliveries.proof')->whereNumber('delivery');
    // COMMERCE_PARITY_PLAN P3: a learner's ID card, sent again after the office rejected it. Not under
    // my-enrollments: ConvertEnroll403ToRedirect turns any 403 on a POST path holding "enroll" into a redirect.
    Route::post('/my-account/id-card/{student}', [MyAccountController::class, 'idCard'])->name('account.id-card')->whereNumber('student')->middleware('throttle:10,60,learner-id-card');
    // A teacher's own home (E1b), distinct from the school-wide staff overview.
    Route::get('/portal/teacher', [TeacherHomeController::class, 'index'])->name('portal.teacher');
    Route::get('/portal/overview/export', [StaffOverviewController::class, 'export'])->name('portal.overview.export');
    Route::get('/portal/overview', [StaffOverviewController::class, 'index'])->name('portal.overview');
    Route::get('/portal/meetings/export', [PortalMeetingController::class, 'export'])->name('portal.meetings.export');
    Route::get('/portal/meetings', [PortalMeetingController::class, 'index'])->name('portal.meetings');
    Route::post('/portal/meetings/{slot}/book', [PortalMeetingController::class, 'book'])->name('portal.meetings.book')->whereNumber('slot');
    Route::post('/portal/meetings/bookings/{booking}/cancel', [PortalMeetingController::class, 'cancel'])->name('portal.meetings.cancel')->whereNumber('booking');
    Route::get('/portal/children', [GuardianChildrenController::class, 'index'])->name('portal.children');
    // B8 (LIBRARY_PLAN §10): what a child is reading and has bought, for their parent.
    Route::get('/portal/children/{student}/library/export', [\App\Domains\Portal\Http\Controllers\GuardianChildLibraryController::class, 'export'])->name('portal.children.library.export')->whereNumber('student');
    Route::get('/portal/children/{student}/library', [\App\Domains\Portal\Http\Controllers\GuardianChildLibraryController::class, 'show'])->name('portal.children.library')->whereNumber('student');
    // BLOG_PLAN BL1 (D7): a parent agrees to a child's blog, or says no.
    Route::get('/portal/children/{student}/blog', [\App\Domains\Portal\Http\Controllers\GuardianChildBlogController::class, 'show'])->name('portal.children.blog')->whereNumber('student');
    Route::post('/portal/children/{student}/blog/links', [\App\Domains\Portal\Http\Controllers\GuardianChildBlogController::class, 'links'])->name('portal.children.blog.links')->whereNumber('student')->middleware('throttle:20,60,blog-consent');
    Route::post('/portal/children/{student}/blog/consent', [\App\Domains\Portal\Http\Controllers\GuardianChildBlogController::class, 'consent'])->name('portal.children.blog.consent')->whereNumber('student')->middleware('throttle:20,60,blog-consent');
    Route::get('/portal/holidays', [PortalHolidayController::class, 'index'])->name('portal.holidays');
    // E15: what is still on the shelf. Families only ever see unreturned items.
    // E8, the family side.
    Route::get('/portal/pickup', [PortalPickupController::class, 'index'])->name('portal.pickup');
    Route::post('/portal/pickup/pin', [PortalPickupController::class, 'setPin'])->name('portal.pickup.pin');
    Route::post('/portal/pickup/request', [PortalPickupController::class, 'request'])->name('portal.pickup.request');
    Route::post('/portal/pickup/{notice}/confirm', [PortalPickupController::class, 'confirm'])->name('portal.pickup.confirm')->whereNumber('notice');

    // E18 — parent visibility is the point of the gate log, not a bolt-on.
    Route::get('/portal/movements', [PortalMovementController::class, 'index'])->name('portal.movements');

    // E16 — a parent who can see a due date can act on it.
    Route::get('/portal/loans', [PortalLoanController::class, 'index'])->name('portal.loans');

    // E21 — the half that makes photographing paper worth doing.
    Route::get('/portal/work', [PortalStudentWorkController::class, 'index'])->name('portal.work');
    Route::get('/portal/work/{work}/photo', [PortalStudentWorkController::class, 'photo'])->name('portal.work.photo')->whereNumber('work');
    Route::get('/portal/found-items', [PortalFoundItemController::class, 'index'])->name('portal.found-items');
    Route::get('/portal/found-items/{foundItem}/photo', [PortalFoundItemController::class, 'photo'])->name('portal.found-items.photo')->whereNumber('foundItem');
    Route::get('/portal/attendance', [PortalAttendanceController::class, 'index'])->name('portal.attendance');
    Route::get('/portal/behavior', [PortalBehaviorController::class, 'index'])->name('portal.behavior');
    Route::get('/portal/absence-notes', [PortalAbsenceNoteController::class, 'index'])->name('portal.absence-notes');
    Route::post('/portal/absence-notes', [PortalAbsenceNoteController::class, 'store'])->name('portal.absence-notes.store');
    // The note's attachment, for its reviewer or the pupil's guardian — the
    // action decides which the caller is.
    Route::get('/absence-notes/{absenceNote}/attachment', [\App\Domains\Academics\Http\Controllers\AbsenceNoteAttachmentController::class, 'show'])->name('absence-notes.attachment')->whereNumber('absenceNote');
    // Sign-up forms (E6a) — families answer, staff read the results.
    Route::get('/portal/forms', [PortalFormController::class, 'index'])->name('portal.forms');
    Route::post('/portal/forms/{form}/submit', [PortalFormController::class, 'submit'])->name('portal.forms.submit')->whereNumber('form');
    Route::post('/portal/forms/responses/{response}/confirm', [PortalFormController::class, 'confirm'])->name('portal.forms.confirm')->whereNumber('response');
    Route::get('/forms', [FormAdminController::class, 'index'])->name('forms.index');
    Route::post('/forms', [FormAdminController::class, 'store'])->name('forms.store');
    Route::put('/forms/{form}', [FormAdminController::class, 'update'])->name('forms.update')->whereNumber('form');
    Route::get('/forms/{form}/results', [FormAdminController::class, 'results'])->name('forms.results')->whereNumber('form');
    Route::get('/forms/{form}/export', [FormAdminController::class, 'export'])->name('forms.export')->whereNumber('form');

    // Notification centre (E22a) — the page for rows five features already write.
    Route::get('/portal/notifications', [PortalNotificationController::class, 'index'])->name('portal.notifications');
    Route::post('/portal/notifications/preferences', [PortalNotificationController::class, 'savePreferences'])->name('portal.notifications.preferences');
    Route::post('/portal/notifications/read', [PortalNotificationController::class, 'markRead'])->name('portal.notifications.read');

    // Noticeboard (E4) — the reader for announcements' audience targeting.
    Route::get('/portal/announcements/export', [PortalAnnouncementController::class, 'export'])->name('portal.announcements.export');
    Route::get('/portal/announcements', [PortalAnnouncementController::class, 'index'])->name('portal.announcements');

    // Homework (E3a) — the reader for lesson_logs.homework.
    Route::get('/portal/homework', [PortalHomeworkController::class, 'index'])->name('portal.homework');
    Route::post('/portal/homework/{lessonLog}/tick', [PortalHomeworkController::class, 'tick'])->name('portal.homework.tick')->whereNumber('lessonLog');

    // Messages (E2a). `new` is declared before `{thread}` so the compose route
    // is not swallowed by the numeric-looking segment matcher.
    Route::get('/portal/messages', [PortalMessageController::class, 'index'])->name('portal.messages');
    Route::get('/portal/messages/new', [PortalMessageController::class, 'create'])->name('portal.messages.create');
    Route::post('/portal/messages', [PortalMessageController::class, 'store'])->name('portal.messages.store');
    Route::get('/portal/messages/{thread}', [PortalMessageController::class, 'show'])->name('portal.messages.show')->whereNumber('thread');
    Route::post('/portal/messages/{thread}/poll', [PortalMessageController::class, 'respondToPoll'])->name('portal.messages.poll')->whereNumber('thread');
    Route::post('/portal/messages/{thread}/reply', [PortalMessageController::class, 'reply'])->name('portal.messages.reply')->whereNumber('thread');
    Route::get('/portal/events', [PortalEventController::class, 'index'])->name('portal.events');
    Route::post('/portal/events/{event}/register', [PortalEventController::class, 'register'])->name('portal.events.register')->whereNumber('event');
    Route::post('/portal/events/registrations/{registration}/confirm', [PortalEventController::class, 'confirm'])->name('portal.events.confirm')->whereNumber('registration');
    Route::get('/portal/exams', [PortalExamController::class, 'index'])->name('portal.exams');
    Route::get('/portal/report-cards', [PortalReportCardController::class, 'index'])->name('portal.report-cards');
    Route::get('/portal/report-cards/{reportCard}/download', [PortalReportCardController::class, 'download'])->name('portal.report-cards.download');
    Route::get('/portal/transcript', [PortalReportCardController::class, 'transcript'])->name('portal.transcript');
    Route::get('/portal/awards', [PortalAwardController::class, 'index'])->name('portal.awards');
    Route::get('/portal/invoices', [PortalInvoiceController::class, 'index'])->name('portal.invoices');
    Route::post('/portal/invoices/{invoice}/pay', [PortalInvoiceController::class, 'pay'])->name('portal.invoices.pay');
    Route::get('/portal/staff-check-in', [PortalStaffCheckInController::class, 'index'])->name('portal.staff-check-in');
    Route::post('/portal/staff-check-in', [PortalStaffCheckInController::class, 'store'])->name('portal.staff-check-in.store');
    Route::get('/portal/leave', [PortalLeaveBalanceController::class, 'index'])->name('portal.leave');
    Route::get('/portal/appraisals', [PortalAppraisalController::class, 'index'])->name('portal.appraisals');
    Route::post('/portal/appraisals/{appraisal}/acknowledge', [PortalAppraisalController::class, 'acknowledge'])->name('portal.appraisals.acknowledge');
    Route::get('/portal/payslips', [PortalPayslipController::class, 'index'])->name('portal.payslips');
    Route::get('/portal/learning', [PortalLearningController::class, 'index'])->name('portal.learning');
    Route::get('/portal/performance/export', [PortalPerformanceController::class, 'export'])->name('portal.performance.export');
    Route::get('/portal/performance', [PortalPerformanceController::class, 'index'])->name('portal.performance');
    Route::get('/learn', [LearnDashboardController::class, 'index'])->name('learn.dashboard');
    // SPEC §24 "Certificates". Every §39 route sat behind `courses.manage`, so
    // the student the certificate was issued to could not open it.
    Route::get('/learn/certificates/{certificate}', [LearnDashboardController::class, 'certificate'])->name('learn.certificates.show')->whereNumber('certificate');
    Route::get('/learn/schedule', [LearnScheduleController::class, 'index'])->name('learn.schedule');
    Route::get('/learn/arabic-report', [LearnArabicReportController::class, 'index'])->name('learn.arabic-report');
    Route::get('/learn/quran', [LearnQuranController::class, 'index'])->name('learn.quran');
    // SPEC §52.9 manual recording mode. F4 deferred this with the note "needs
    // private media upload + authenticated streaming"; both shipped afterwards,
    // so the student half of the recitation loop had an Action, a queue, an
    // audio route and no way in.
    Route::post('/learn/quran/recitations', [LearnQuranController::class, 'store'])->name('learn.quran.recitations.store')->middleware('throttle:30,1,learn-recitation');
    // Arabic B (§51): pronunciation practice + teacher review queue.
    Route::get('/learn/pronounce', [\App\Domains\Pronunciation\Http\Controllers\PronunciationPracticeController::class, 'index'])->name('learn.pronounce');
    Route::post('/learn/pronounce', [\App\Domains\Pronunciation\Http\Controllers\PronunciationPracticeController::class, 'store'])->name('learn.pronounce.store')->middleware('throttle:30,1,learn-pronounce');
    Route::get('/teach/pronunciation', [\App\Domains\Pronunciation\Http\Controllers\TeachPronunciationController::class, 'index'])->name('teach.pronunciation');
    Route::post('/teach/pronunciation/{attempt}/review', [\App\Domains\Pronunciation\Http\Controllers\TeachPronunciationController::class, 'review'])->name('teach.pronunciation.review')->whereNumber('attempt');
    Route::get('/teach/schedule', [TeacherScheduleController::class, 'index'])->name('teach.schedule');
    // A teacher's own parent-teacher meetings. `/academics/meetings` is the
    // office's screen and is gated on `meetings.manage`, which teachers do not
    // hold — so until this existed, the person the meeting was *with* was the
    // only one who could not see it. Scoped to their own `teacher_id`, so no
    // permission is widened (STATUS §5ec).
    Route::get('/teach/meetings/export', [TeachMeetingController::class, 'export'])->name('teach.meetings.export');
    Route::get('/teach/meetings', [TeachMeetingController::class, 'index'])->name('teach.meetings');
    Route::get('/teach/recitations', [TeachRecitationController::class, 'index'])->name('teach.recitations');
    Route::post('/teach/recitations/{submission}/review', [TeachRecitationController::class, 'review'])->name('teach.recitations.review')->whereNumber('submission');
    // SPEC §36: play the student's recitation, and the teacher's correction.
    // Authorized inside `ServeRecitationAudioAction` — the student it belongs
    // to, or a reviewing teacher — because these are recordings of a named
    // child's voice, not catalogue media.
    Route::get('/recitations/{submission}/audio/{kind}', [TeachRecitationController::class, 'audio'])
        ->name('recitations.audio')
        ->whereNumber('submission')
        ->where('kind', 'submission|correction');
    Route::get('/teach/assignments', [TeachQuranAssignmentController::class, 'index'])->name('teach.assignments');
    Route::post('/teach/assignments', [TeachQuranAssignmentController::class, 'store'])->name('teach.assignments.store');
    Route::put('/teach/assignments/{assignment}', [TeachQuranAssignmentController::class, 'update'])->name('teach.assignments.update')->whereNumber('assignment');
    Route::get('/teach/milestones', [TeachQuranMilestoneController::class, 'index'])->name('teach.milestones');
    Route::post('/teach/milestones', [TeachQuranMilestoneController::class, 'store'])->name('teach.milestones.store');
    Route::post('/teach/milestones/{milestone}/review', [TeachQuranMilestoneController::class, 'review'])->name('teach.milestones.review')->whereNumber('milestone');
    Route::post('/teach/milestones/{milestone}/decide', [TeachQuranMilestoneController::class, 'decide'])->name('teach.milestones.decide')->whereNumber('milestone');
    Route::get('/teach/quran-sessions/{session}', [TeachQuranSessionController::class, 'show'])->name('teach.quran-sessions.show')->whereNumber('session');
    // The halaqa sheet's door: the Qur'an component's own session list (STATUS §5pu).
    Route::get('/teach/quran-sessions', [TeachQuranSessionController::class, 'index'])->name('teach.quran-sessions.index');
    Route::post('/teach/quran-sessions/{session}/records', [TeachQuranSessionController::class, 'storeRecord'])->name('teach.quran-sessions.records.store')->whereNumber('session');
    Route::post('/teach/quran-session-records/{record}/review', [TeachQuranSessionController::class, 'review'])->name('teach.quran-sessions.records.review')->whereNumber('record');
    // Mushaf editorial (F5). These were `hifz.quran.*` and moved with the
    // dataset; `QuranMushafPolicy` still decides, so authorization is unchanged
    // and the routes deliberately sit outside the catalog role group, which
    // would have shut out the Hifz dean the policy is written for.
    Route::get('/quran/mushafs', [QuranMushafController::class, 'index'])->name('quran.mushafs.index');
    Route::get('/quran/mushafs/create', [QuranMushafController::class, 'create'])->name('quran.mushafs.create');
    Route::post('/quran/mushafs', [QuranMushafController::class, 'store'])->name('quran.mushafs.store');
    Route::get('/quran/mushafs/{mushaf}', [QuranMushafController::class, 'show'])->name('quran.mushafs.show')->whereNumber('mushaf');
    Route::post('/quran/mushafs/{mushaf}/approve', [QuranMushafController::class, 'approve'])->name('quran.mushafs.approve')->whereNumber('mushaf');
    Route::post('/quran/mushafs/{mushaf}/lock', [QuranMushafController::class, 'lock'])->name('quran.mushafs.lock')->whereNumber('mushaf');
    Route::post('/quran/mushafs/{mushaf}/import-ayah', [QuranMushafController::class, 'importAyah'])->name('quran.mushafs.import-ayah')->whereNumber('mushaf');
    // A mushaf's pages after the upload, and a page's image (STATUS §5pt).
    Route::post('/quran/mushafs/{mushaf}/pages', [QuranMushafController::class, 'storePages'])->name('quran.mushafs.pages.store')->whereNumber('mushaf');
    Route::post('/quran/mushafs/{mushaf}/pages/{page}/image', [QuranPageController::class, 'storeImage'])->name('quran.pages.image.store')->whereNumber('mushaf')->whereNumber('page')->middleware('throttle:30,1,quran-page-image');
    Route::get('/quran/mushafs/{mushaf}/pages/{pageNumber}', [QuranPageController::class, 'show'])->name('quran.pages.show')->whereNumber('mushaf')->whereNumber('pageNumber');
    Route::post('/quran/mushafs/{mushaf}/pages/{page}/positions', [QuranPageController::class, 'storePosition'])->name('quran.pages.positions.store')->whereNumber('mushaf')->whereNumber('page');
    Route::get('/learn/catalog', [LearnCatalogController::class, 'index'])->name('learn.catalog');
    Route::post('/learn/courses/{course}/enroll', [LearnCatalogController::class, 'enroll'])->name('learn.courses.enroll')->whereNumber('course');
    Route::get('/learn/courses/{course}', [LearnCourseController::class, 'show'])->name('learn.courses.show')->whereNumber('course');
    // Moodle parity slice M3 (STATUS §5oj): the course's discussion forum,
    // for its learners and teachers (ResolveForumAccessAction).
    Route::get('/learn/courses/{course}/forum', [CourseForumController::class, 'index'])->name('courses.forum.index')->whereNumber('course');
    Route::post('/learn/courses/{course}/forum', [CourseForumController::class, 'store'])->name('courses.forum.store')->whereNumber('course')->middleware('throttle:20,10,forum-topic');
    Route::get('/learn/courses/{course}/forum/{topic}', [CourseForumController::class, 'show'])->name('courses.forum.topic')->whereNumber('course')->whereNumber('topic');
    Route::post('/learn/courses/{course}/forum/{topic}/replies', [CourseForumController::class, 'reply'])->name('courses.forum.reply')->whereNumber('course')->whereNumber('topic')->middleware('throttle:60,10,forum-reply');
    Route::post('/learn/courses/{course}/forum/{topic}/moderate', [CourseForumController::class, 'moderateTopic'])->name('courses.forum.moderate')->whereNumber('course')->whereNumber('topic');
    Route::post('/learn/courses/{course}/forum/posts/{post}/moderate', [CourseForumController::class, 'moderatePost'])->name('courses.forum.posts.moderate')->whereNumber('course')->whereNumber('post');
    Route::get('/learn/lessons/{lesson}', [LearnLessonController::class, 'show'])->name('learn.lessons.show')->whereNumber('lesson');
    Route::post('/learn/lessons/{lesson}/complete', [LearnLessonController::class, 'complete'])->name('learn.lessons.complete')->whereNumber('lesson');
    Route::get('/learn/media/{media}', [LearnMediaController::class, 'show'])->name('learn.media.show')->whereNumber('media');
    Route::get('/learn/activities/{activity}', [LearnActivityController::class, 'show'])->name('learn.activities.show')->whereNumber('activity');
    Route::post('/learn/activities/{activity}/autosave', [LearnActivityController::class, 'autosave'])->name('learn.activities.autosave')->whereNumber('activity');
    Route::post('/learn/activities/{activity}/submit', [LearnActivityController::class, 'submit'])->name('learn.activities.submit')->whereNumber('activity');
    // SPEC §36 "Play audio/voice submissions · View uploaded files". The
    // submission kind was storable and unreadable until this slice: no route
    // accepted a file against an attempt, so the teacher had nothing to open.
    Route::post('/learn/activities/{activity}/upload', [LearnActivityController::class, 'upload'])->name('learn.activities.upload')->whereNumber('activity')->middleware('throttle:30,1,learn-upload');
    Route::delete('/learn/activities/{activity}/attachments/{media}', [LearnActivityController::class, 'removeAttachment'])->name('learn.activities.attachments.destroy')->whereNumber('activity')->whereNumber('media');
    Route::get('/learn/assessments/{assessment}', [LearnAssessmentController::class, 'show'])->name('learn.assessments.show')->whereNumber('assessment');
    Route::post('/learn/assessments/{assessment}/autosave', [LearnAssessmentController::class, 'autosave'])->name('learn.assessments.autosave')->whereNumber('assessment');
    Route::post('/learn/assessments/{assessment}/submit', [LearnAssessmentController::class, 'submit'])->name('learn.assessments.submit')->whereNumber('assessment');
    // An assessment retake has to be *started*, not merely answered again: the
    // attempt carries question snapshots, frozen when it begins and randomised
    // per attempt where the author asked for that. Activities need no such
    // route — submitting creates the next attempt itself.
    Route::post('/learn/assessments/{assessment}/retake', [LearnAssessmentController::class, 'retake'])->name('learn.assessments.retake')->whereNumber('assessment');
    Route::get('/hr/payslips/{payslip}/document', [PayslipDocumentController::class, 'show'])->name('hr.payslips.document')->whereNumber('payslip');
    Route::get('/finance/receipts/{receipt}/document', [ReceiptDocumentController::class, 'show'])->name('finance.receipts.show')->whereNumber('receipt');

    Route::get('exams/{exam}/marks/export', [ExamMarkController::class, 'export'])->name('exams.marks.export');
    Route::get('exams/{exam}/marks', [ExamMarkController::class, 'show'])->name('exams.marks.show');
    Route::put('exams/{exam}/marks', [ExamMarkController::class, 'update'])->name('exams.marks.update');
    Route::post('exams/{exam}/marks/import', [ExamMarkController::class, 'import'])->name('exams.marks.import');

    Route::get('exams/gradebook/export', [GradebookController::class, 'export'])->name('exams.gradebook.export');
    Route::get('exams/gradebook', [GradebookController::class, 'index'])->name('exams.gradebook.index');
    Route::post('exams/gradebook/compute', [GradebookController::class, 'compute'])->name('exams.gradebook.compute');
    Route::get('academics/gradebook', [GradebookController::class, 'redirectFromAcademics'])->name('academics.gradebook.redirect');
    Route::post('exams/competencies/assess', [CompetencyController::class, 'assess'])->name('exams.competencies.assess');

    Route::get('academics/registers/today', [TeacherRegisterController::class, 'today'])->name('academics.registers.today');
    Route::post('academics/registers/today/generate', [TeacherRegisterController::class, 'generateToday'])->name('academics.registers.today.generate');
    Route::get('academics/registers/export', [RegisterReportController::class, 'export'])->name('academics.registers.export');
    Route::post('academics/registers/generate', [RegisterReportController::class, 'generate'])->name('academics.registers.generate');
    Route::get('academics/registers', [RegisterReportController::class, 'index'])->name('academics.registers.index');
    Route::get('academics/registers/{lessonLog}', [TeacherRegisterController::class, 'show'])->name('academics.registers.show');
    Route::put('academics/registers/{lessonLog}', [TeacherRegisterController::class, 'update'])->name('academics.registers.update');
    Route::post('academics/registers/{lessonLog}/unlock', [RegisterReportController::class, 'unlock'])->name('academics.registers.unlock');

    Route::get('academics/plans/export', [CoursePlanController::class, 'export'])->name('academics.plans.export');
    Route::get('academics/plans', [CoursePlanController::class, 'index'])->name('academics.plans.index');
    Route::post('academics/plans', [CoursePlanController::class, 'store'])->name('academics.plans.store');
    Route::post('academics/plans/{coursePlan}/topics', [CoursePlanController::class, 'storeTopic'])->name('academics.plans.topics.store');
    Route::post('academics/plans/{coursePlan}/copy', [CoursePlanController::class, 'copy'])->name('academics.plans.copy');

    Route::get('academics/materials', [TeachingMaterialController::class, 'index'])->name('academics.materials.index');
    Route::get('academics/materials/export', [TeachingMaterialController::class, 'export'])->name('academics.materials.export');
    Route::post('academics/materials', [TeachingMaterialController::class, 'store'])->name('academics.materials.store');
    Route::put('academics/materials/{material}', [TeachingMaterialController::class, 'update'])->name('academics.materials.update')->whereNumber('material');
    Route::post('academics/materials/{material}/files', [TeachingMaterialController::class, 'storeFile'])->name('academics.materials.files.store')->whereNumber('material');
    Route::delete('academics/materials/files/{file}', [TeachingMaterialController::class, 'destroyFile'])->name('academics.materials.files.destroy')->whereNumber('file');
    // Reachable by families too, for materials sent home (E13b/E13c) — the rule
    // lives in ServeMaterialFileAction, not in a route group.
    Route::get('academics/materials/files/{file}', [MaterialFileController::class, 'show'])->name('academics.materials.files.show')->whereNumber('file');
    Route::get('academics/attendance/export', [AttendanceReportController::class, 'export'])->name('academics.attendance.export');
    // E10b: the office's morning list, and the only place an absence with no
    // note is visible as such.
    Route::get('academics/attendance/absences/export', [AbsencesTodayController::class, 'export'])->name('academics.attendance.absences.export');
    Route::get('academics/attendance/absences', [AbsencesTodayController::class, 'index'])->name('academics.attendance.absences');
    Route::get('academics/attendance/daily', [DailyAttendanceController::class, 'index'])->name('academics.attendance.daily');
    Route::post('academics/attendance/daily', [DailyAttendanceController::class, 'store'])->name('academics.attendance.daily.store');
    Route::get('academics/attendance', [AttendanceReportController::class, 'index'])->name('academics.attendance.index');

    Route::get('academics/absence-notes/export', [AbsenceNoteReviewController::class, 'export'])->name('academics.absence-notes.export');
    Route::get('academics/absence-notes', [AbsenceNoteReviewController::class, 'index'])->name('academics.absence-notes.index');
    Route::post('academics/absence-notes/{absenceNote}/approve', [AbsenceNoteReviewController::class, 'approve'])->name('academics.absence-notes.approve');
    Route::post('academics/absence-notes/{absenceNote}/reject', [AbsenceNoteReviewController::class, 'reject'])->name('academics.absence-notes.reject');

    Route::get('academics/behavior/export', [BehaviorRecordController::class, 'export'])->name('academics.behavior.export');
    Route::get('academics/behavior', [BehaviorRecordController::class, 'index'])->name('academics.behavior.index');
    Route::post('academics/behavior', [BehaviorRecordController::class, 'store'])->name('academics.behavior.store');
    Route::put('academics/behavior/{behaviorRecord}', [BehaviorRecordController::class, 'update'])->name('academics.behavior.update');
    Route::delete('academics/behavior/{behaviorRecord}', [BehaviorRecordController::class, 'destroy'])->name('academics.behavior.destroy');

    Route::get('academics/requests/export', [SchoolRequestController::class, 'export'])->name('academics.requests.export');
    Route::get('academics/requests', [SchoolRequestController::class, 'index'])->name('academics.requests.index');
    Route::post('academics/requests', [SchoolRequestController::class, 'store'])->name('academics.requests.store');
    Route::post('academics/requests/{schoolRequest}/review', [SchoolRequestController::class, 'review'])->name('academics.requests.review');
    Route::get('academics/requests/{schoolRequest}/document', [SchoolRequestDocumentController::class, 'show'])->name('academics.requests.document')->whereNumber('schoolRequest');

    // Legacy Blade student screens — retired (S1 DoD: "corresponding legacy
    // Blade screens removed").
    //
    // They duplicated `people.students.*` with one difference that mattered:
    // the Blade `store`/`update` wrote `students.class_id` and never a
    // `class_student` row, while every roster reader — registers, attendance,
    // the class page — reads `class_student`. A pupil added or moved on the
    // Blade screen was therefore on no register. The two entry points below
    // keep old bookmarks and the Blade navigation working; everything else
    // (`create`/`store`/`edit`/`update`/`destroy`) is gone rather than
    // redirected, so a stale form cannot post into it.
    //
    // The Hifz progress tab survives: it renders `quran_progress` rows, which
    // are module data with no React equivalent yet, so it moves to the Hifz
    // controller that owns them (and under the §52.27 flag by namespace).
    Route::middleware(['role:super_admin|admin|headmaster|supervisor'])->group(function () {
        Route::get('/students', fn () => redirect()->route('people.students.index', request()->query()))->name('students.index');
        Route::get('/students/{student}', fn (int $student) => redirect()->route('people.students.show', $student))
            ->whereNumber('student')
            ->name('students.show');
        Route::get('/students/{student}/quran-progress', [QuranProgressController::class, 'student'])->name('students.quran-progress');

        // Teacher screens, retired the same way once `people.staff.store`
        // could create the account itself (STATUS §5et). `/teachers/{id}` was
        // keyed on the `teachers` row; the React profile is keyed on
        // `staff_profiles`, so the redirect crosses through the shared user.
        Route::get('/teachers', fn () => redirect()->route('people.staff.index'))->name('teachers.index');
        Route::get('/teachers/{teacher}', function (int $teacher) {
            $profileId = \App\Domains\People\Models\StaffProfile::query()
                ->where('user_id', \App\Domains\People\Models\Teacher::query()->whereKey($teacher)->value('user_id'))
                ->value('id');

            return $profileId
                ? redirect()->route('people.staff.show', $profileId)
                : redirect()->route('people.staff.index');
        })->whereNumber('teacher')->name('teachers.show');
    });

    // Quran Progress routes (legacy Blade screens, same block as the student
    // and teacher ones above).
    //
    // These were `auth`-only, so any signed-in account could write Quran
    // progress for any pupil. Rule 7 freezes Hifz to "namespace/route changes
    // only" — a route guard is exactly a route change, and the freeze is scope
    // discipline rather than production-safety (ADR-021), so this is in scope.
    //
    // ⚠ The Hifz **module** (`app/Domains/Hifz/routes.php`) is still `auth`-only
    // throughout — see STATUS §5bj. That is a larger question than these two
    // legacy routes and is not settled here.
    Route::middleware(['role:super_admin|admin|headmaster|supervisor|teacher'])->group(function () {
        Route::resource('quran-progress', QuranProgressController::class);
        Route::post('/quran-progress/{student}/update', [QuranProgressController::class, 'updateProgress'])->name('quran-progress.update-progress');
    });

    // Hifz Progress module
    require base_path('app/Domains/Hifz/routes.php');

    // Announcement routes. `AnnouncementController` implements index, create,
    // store and show — never edit, update or destroy. A bare `Route::resource`
    // registers all seven regardless, so `GET announcements/{a}/edit` and the
    // PUT and DELETE both answered **500** to anyone who reached them. Nothing
    // in the UI links to them, so this removes three dead routes rather than a
    // working feature; the editing screens are a separate piece of work.
    //
    // SPEC §45 "Backend must enforce permissions", §44 "Do not rely only on
    // frontend button hiding".
    //
    // Reading is for everyone signed in — that is what a noticeboard is for,
    // and `/portal/announcements` is the audience-targeted reader. **Writing
    // was too.** `store` was `auth`-only with no check in the controller body,
    // so any signed-in account — a pupil, a parent — could post a school-wide
    // announcement, `type: emergency` and `priority: urgent` included, at any
    // audience or class.
    //
    // This is the same defect, in the same file, as the students/teachers block
    // twenty lines above ("Any signed-in account — a parent, a pupil — could
    // therefore list, create, edit and delete students and teachers"), and it
    // got the same guard. That slice fixed three route groups and walked past
    // this one.
    // Since 2026-09-22 (STATUS §5ew) the admin is one React screen: the form
    // lives on `index`, so `create` redirects there — still behind the role,
    // because the compose screen was the second half of the §44 defect. `show`
    // was the family-facing read of one notice; that reader is
    // `/portal/announcements`, which `index` also sends non-staff accounts to.
    // Both names stay so the Blade navigation and old bookmarks still land.
    Route::middleware(['role:super_admin|admin|headmaster|supervisor'])->group(function () {
        Route::get('announcements/create', fn () => redirect()->route('announcements.index'))->name('announcements.create');
        Route::post('announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    });
    Route::get('announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('announcements/{announcement}', fn () => redirect()->route('portal.announcements'))
        ->whereNumber('announcement')
        ->name('announcements.show');

    // E-Learning routes
    Route::get('/e-learning', [ELearningController::class, 'index'])->name('e-learning.index');
    Route::get('/e-learning/quran', [ELearningController::class, 'quranLessons'])->name('e-learning.quran');
    Route::get('/e-learning/arabic', [ELearningController::class, 'arabicLessons'])->name('e-learning.arabic');
    Route::get('/e-learning/islamic-studies', [ELearningController::class, 'islamicStudies'])->name('e-learning.islamic-studies');
    Route::get('/e-learning/{subject}', [ELearningController::class, 'show'])->name('e-learning.show');

    // Profile routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Notification routes
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');

    // Analytics routes (admin only)
    Route::middleware(['role:admin|super_admin'])->group(function () {
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/reports', [AnalyticsController::class, 'reports'])->name('analytics.reports');
        Route::post('/analytics/reports/generate', [AnalyticsController::class, 'generateReport'])->name('analytics.reports.generate');
        Route::get('/analytics/reports/{id}/download', [AnalyticsController::class, 'downloadReport'])->name('analytics.reports.download');
        Route::delete('/analytics/reports/{id}', [AnalyticsController::class, 'deleteReport'])->name('analytics.reports.delete');
    });

    // Substitution routes
    Route::middleware(['role:super_admin|admin|headmaster|supervisor|teacher'])->group(function () {
        Route::get('substitutions/absences', [SubstitutionRequestController::class, 'absencesIndex'])->name('absences.index');
        Route::get('substitutions/absences/create', [SubstitutionRequestController::class, 'absencesCreate'])->name('absences.create');
        Route::post('substitutions/absences', [SubstitutionRequestController::class, 'absencesStore'])->name('absences.store');
        Route::get('substitutions/absences/{absence}/edit', [SubstitutionRequestController::class, 'absencesEdit'])->name('absences.edit');
        Route::put('substitutions/absences/{absence}', [SubstitutionRequestController::class, 'absencesUpdate'])->name('absences.update');
        Route::delete('substitutions/absences/{absence}', [SubstitutionRequestController::class, 'absencesDestroy'])->name('absences.destroy');
        // `{substitutionRequest}`, the name every method's model takes: under
        // the resource's default `{request}`, update, take and assign were
        // handed an empty request, so none of them ever worked (slice TS1).
        Route::resource('substitutions/requests', SubstitutionRequestController::class)
            ->parameters(['requests' => 'substitutionRequest'])
            ->names('substitutions.requests');
        Route::post('substitutions/requests/{substitutionRequest}/take', [SubstitutionRequestController::class, 'take'])->name('substitutions.requests.take');
        Route::post('substitutions/requests/{substitutionRequest}/assign', [SubstitutionRequestController::class, 'assign'])->name('substitutions.requests.assign');
        // The office closes a covered request or cancels one no longer needed.
        Route::post('substitutions/requests/{substitutionRequest}/finish', [SubstitutionRequestController::class, 'finish'])->name('substitutions.requests.finish');
    });

    // The workspace homes (STATUS §5id): `/admin` is the Institute's, `/school`
    // the School's. `auth` only — each shows what the routes admit, and a
    // person who does not hold the workspace is sent to their own home.
    Route::get('admin', [\App\Domains\Portal\Http\Controllers\WorkspaceHomeController::class, 'institute'])->name('admin.index');
    Route::get('school', [\App\Domains\Portal\Http\Controllers\WorkspaceHomeController::class, 'school'])->name('school.index');
    // The switcher: make one of this person's workspaces the active one.
    Route::post('workspace/{workspace}', [\App\Domains\Portal\Http\Controllers\WorkspaceController::class, 'switch'])->name('workspace.switch');

    // Admin user management (super_admin only)
    Route::prefix('admin/users')->middleware(['role:super_admin'])->group(function () {
        Route::get('export', [\App\Domains\Identity\Http\Controllers\AdminUserController::class, 'export'])->name('admin.users.export');
        Route::get('/', [\App\Domains\Identity\Http\Controllers\AdminUserController::class, 'index'])->name('admin.users.index');
        // SPEC §32: "OTP abuse event logging for admin review." Declared before
        // the {user} delete route is irrelevant (different verb), but kept next
        // to the index it is linked from.
        Route::get('otp-abuse/export', [\App\Domains\Identity\Http\Controllers\OtpAbuseController::class, 'export'])->name('admin.users.otp-abuse.export');
        Route::get('otp-abuse', [\App\Domains\Identity\Http\Controllers\OtpAbuseController::class, 'index'])->name('admin.users.otp-abuse');
        // The role and access screen (ADR-040 slice 4, BACKLOG C8): opened
        // from the users list; the system admin hands out roles and
        // reactivates accounts without the server.
        Route::get('/{user}/roles', [\App\Domains\Identity\Http\Controllers\AdminUserRolesController::class, 'edit'])->name('admin.users.roles')->whereNumber('user');
        Route::put('/{user}/roles', [\App\Domains\Identity\Http\Controllers\AdminUserRolesController::class, 'update'])->name('admin.users.roles.update')->whereNumber('user');
        Route::post('/{user}/active', [\App\Domains\Identity\Http\Controllers\AdminUserRolesController::class, 'setActive'])->name('admin.users.active')->whereNumber('user');
        Route::delete('/{user}', [\App\Domains\Identity\Http\Controllers\AdminUserController::class, 'destroy'])->name('admin.users.destroy');
    });

    // Admissions: the educational admin's, and the dean sees fees (ADR-040
    // slice 2, STATUS §5ie). `supervisor` left the list — a supervisor could
    // grant a place on a paid course (KNOWN_ISSUES 12). `super_admin` stays
    // because the Institute home's "paid today" tile opens the payments list.
    Route::prefix('admin/enrollments')->middleware(['role:super_admin|admin|headmaster'])->group(function () {
        Route::get('/', [AdminEnrollmentController::class, 'index'])->name('admin.enrollments.index');
        Route::get('/export', [AdminEnrollmentController::class, 'export'])->name('admin.enrollments.export');
        Route::get('/payments', [AdminEnrollmentController::class, 'payments'])->name('admin.enrollments.payments');
        Route::get('/payments/export', [AdminEnrollmentController::class, 'exportPayments'])->name('admin.enrollments.payments.export');
        Route::get('/{enrollment}', [AdminEnrollmentController::class, 'show'])->name('admin.enrollments.show');
        Route::patch('/{enrollment}/activate', [AdminEnrollmentController::class, 'activate'])->name('admin.enrollments.activate');
        Route::patch('/{enrollment}/reject', [AdminEnrollmentController::class, 'reject'])->name('admin.enrollments.reject');
        // SPEC §23's sixth enrollment status, which had no writer at all.
        Route::patch('/{enrollment}/suspend', [AdminEnrollmentController::class, 'suspend'])->name('admin.enrollments.suspend');
        Route::patch('/{enrollment}/reinstate', [AdminEnrollmentController::class, 'reinstate'])->name('admin.enrollments.reinstate');
        // SPEC §11.7's "Access starts at" / "Access ends at", which existed
        // nowhere — so access to a course had no time dimension at all.
        Route::patch('/{enrollment}/access-window', [AdminEnrollmentController::class, 'setAccessWindow'])->name('admin.enrollments.access-window');
    });

    // Admin payment refunds (P4.3 — money-sensitive, tighter than the payments listing)
    Route::prefix('admin/payments')->middleware(['role:super_admin|admin', 'can:payments.refund'])->group(function () {
        Route::post('/{payment}/refund', [\App\Domains\Finance\Http\Controllers\AdminPaymentRefundController::class, 'store'])->name('admin.payments.refund');
    });

    // Manual payment recording (P4.4 — money-sensitive, tighter than enrollment admin)
    Route::prefix('admin/enrollments')->middleware(['role:super_admin|admin', 'can:payments.record'])->group(function () {
        Route::post('/{enrollment}/record-payment', [AdminEnrollmentController::class, 'recordManualPayment'])->name('admin.enrollments.record-payment');
    });

    // The Institute's screens — the website, the shops, the library office, the
    // system — admit the system admin alone (ADR-040 slice 2, STATUS §5ie):
    // the educational admin runs the school's office and holds none of these.
    // Operator close-out checklist (docs/OPERATOR_CHECKLIST.md, in-app)
    Route::prefix('admin/operations')->middleware(['role:super_admin', 'can:operations.manage'])->group(function () {
        Route::get('/', [\App\Domains\Settings\Http\Controllers\Admin\OperationsController::class, 'index'])->name('admin.operations.index');
        Route::post('/{item}/toggle', [\App\Domains\Settings\Http\Controllers\Admin\OperationsController::class, 'toggle'])->name('admin.operations.toggle');
        Route::get('/export', [\App\Domains\Settings\Http\Controllers\Admin\OperationsController::class, 'export'])->name('admin.operations.export');
        Route::get('/features', [\App\Domains\Settings\Http\Controllers\Admin\OperationsController::class, 'features'])->name('admin.operations.features');
        Route::get('/features/export', [\App\Domains\Settings\Http\Controllers\Admin\OperationsController::class, 'featuresExport'])->name('admin.operations.features.export');
        Route::post('/features/{item}', [\App\Domains\Settings\Http\Controllers\Admin\OperationsController::class, 'recordFeature'])->name('admin.operations.features.record');
    });

    // Dhivehi translation overrides (UI strings; override wins, file is fallback)
    // E7 account switching. Not admin-gated: it is every signed-in person's
    // own identity, and the Actions refuse anything that is not a proved link.
    Route::get('/account/linked', [LinkedAccountController::class, 'index'])->name('account.linked');
    Route::post('/account/linked', [LinkedAccountController::class, 'store'])->name('account.linked.store');
    Route::delete('/account/linked/{account}', [LinkedAccountController::class, 'destroy'])->name('account.linked.destroy')->whereNumber('account');
    Route::post('/account/switch/{account}', [LinkedAccountController::class, 'switch'])->name('account.switch')->whereNumber('account');
    // STATUS §5lk: the signed-in person's own two-step sign-in.
    Route::get('/account/two-factor', [\App\Domains\Identity\Http\Controllers\TwoFactorController::class, 'show'])->name('account.two-factor');
    Route::post('/account/two-factor/start', [\App\Domains\Identity\Http\Controllers\TwoFactorController::class, 'start'])->name('account.two-factor.start')->middleware('throttle:10,1,two-factor-setup');
    Route::post('/account/two-factor/confirm', [\App\Domains\Identity\Http\Controllers\TwoFactorController::class, 'confirm'])->name('account.two-factor.confirm')->middleware('throttle:10,1,two-factor-setup');
    Route::post('/account/two-factor/recovery-codes', [\App\Domains\Identity\Http\Controllers\TwoFactorController::class, 'recoveryCodes'])->name('account.two-factor.codes')->middleware('throttle:10,1,two-factor-setup');
    Route::post('/account/two-factor/disable', [\App\Domains\Identity\Http\Controllers\TwoFactorController::class, 'disable'])->name('account.two-factor.disable')->middleware('throttle:10,1,two-factor-setup');
    // SPEC §50: the mobile app's push registration. Every route is the
    // signed-in person's own devices; the Actions scope by user id.
    Route::post('/account/devices', [\App\Domains\Notifications\Http\Controllers\DeviceController::class, 'store'])->name('account.devices.store');
    Route::post('/account/devices/forget', [\App\Domains\Notifications\Http\Controllers\DeviceController::class, 'forget'])->name('account.devices.forget');
    Route::delete('/account/devices/{device}', [\App\Domains\Notifications\Http\Controllers\DeviceController::class, 'destroy'])->name('account.devices.destroy')->whereNumber('device');

    // E16 Circulation — physical lending. Deliberately *not* under
    // admin/library: the L-track Library is a digital reader and bookstore,
    // and the plan asks for the two never to be confused in code or nav.
    Route::prefix('circulation')->middleware(['role:super_admin|admin|headmaster|supervisor'])->group(function () {
        Route::get('export', [CirculationController::class, 'export'])->name('circulation.export');
        Route::get('/', [CirculationController::class, 'index'])->name('circulation.index');
        Route::post('titles', [CirculationController::class, 'storeTitle'])->name('circulation.titles.store');
        Route::get('titles/{title}', [CirculationController::class, 'show'])->name('circulation.titles.show')->whereNumber('title');
        Route::post('titles/{title}/copies', [CirculationController::class, 'addCopies'])->name('circulation.copies.add')->whereNumber('title');
        Route::get('titles/{title}/labels', [CirculationController::class, 'labels'])->name('circulation.labels')->whereNumber('title');
        Route::post('titles/{title}/issue', [CirculationController::class, 'bulkIssue'])->name('circulation.bulk.issue')->whereNumber('title');
        Route::post('titles/{title}/collect', [CirculationController::class, 'bulkReturn'])->name('circulation.bulk.return')->whereNumber('title');
        Route::post('lend', [CirculationController::class, 'lend'])->name('circulation.lend');
        Route::post('return', [CirculationController::class, 'return'])->name('circulation.return');
        Route::get('cards', [CirculationController::class, 'borrowerCard'])->name('circulation.cards');
        Route::get('barcode/{value}', [CirculationController::class, 'barcode'])->name('circulation.barcode')->where('value', '[A-Za-z0-9\-\.]+');
    });

    // E19 sensitive information. Narrower than every other admin group on
    // purpose: `admin` is not in the role list and is not granted
    // `sensitive.read` (the educational admin's set, `RoleGrants`, leaves it
    // out by decision — OWNER_ACTIONS 12). Widening this is a decision for
    // the Institute to make explicitly — see the E19 migration.
    Route::prefix('people/sensitive')->middleware(['role:super_admin|headmaster', 'can:sensitive.read'])->group(function () {
        Route::get('/', [SensitiveNoteController::class, 'index'])->name('people.sensitive.index');
        Route::post('/', [SensitiveNoteController::class, 'store'])->middleware('can:sensitive.write')->name('people.sensitive.store');
        Route::put('/{note}', [SensitiveNoteController::class, 'update'])->middleware('can:sensitive.write')->name('people.sensitive.update')->whereNumber('note');
        Route::post('/{note}/archive', [SensitiveNoteController::class, 'archive'])->middleware('can:sensitive.write')->name('people.sensitive.archive')->whereNumber('note');
    });

    Route::prefix('admin/translations')->middleware(['role:super_admin', 'can:translations.manage'])->group(function () {
        Route::get('/', [\App\Domains\Settings\Http\Controllers\Admin\TranslationController::class, 'index'])->name('admin.translations.index');
        Route::post('/save', [\App\Domains\Settings\Http\Controllers\Admin\TranslationController::class, 'save'])->name('admin.translations.save');
        Route::post('/suggest', [\App\Domains\Settings\Http\Controllers\Admin\TranslationController::class, 'suggest'])->name('admin.translations.suggest');
        Route::get('/export', [\App\Domains\Settings\Http\Controllers\Admin\TranslationController::class, 'export'])->name('admin.translations.export');
    });

    // The instructors shown on the public website: website content, the
    // system admin's (the owner, 2026-09-27).
    Route::prefix('admin/instructors')->middleware(['role:super_admin'])->group(function () {
        Route::get('/', [AdminInstructorController::class, 'index'])->name('admin.instructors.index');
        Route::get('/export', [AdminInstructorController::class, 'export'])->name('admin.instructors.export');
        Route::get('/create', [AdminInstructorController::class, 'create'])->name('admin.instructors.create');
        Route::post('/', [AdminInstructorController::class, 'store'])->name('admin.instructors.store');
        Route::get('/{instructor}/edit', [AdminInstructorController::class, 'edit'])->name('admin.instructors.edit');
        Route::put('/{instructor}', [AdminInstructorController::class, 'update'])->name('admin.instructors.update');
        Route::delete('/{instructor}', [AdminInstructorController::class, 'destroy'])->name('admin.instructors.destroy');
    });

    // Admin Settings
    // ST1 (STATUS §5ut): the Settings index — a card per product's own settings
    // page. Gated to the roles that hold an Institute settings page, so the menu
    // offers it to nobody else; the handler still shows only the cards that open.
    Route::get('admin/settings', [AdminSettingsController::class, 'home'])->name('admin.settings.index')->middleware('role:super_admin|bookshop_manager');
    Route::prefix('admin/settings')->middleware(['role:super_admin'])->group(function () {
        Route::get('/system', [AdminSettingsController::class, 'index'])->name('admin.settings.system');
        Route::post('/clear-cache', [AdminSettingsController::class, 'clearCache'])->name('admin.settings.clear-cache');
        Route::put('/languages', [AdminSettingsController::class, 'languages'])->name('admin.settings.languages');
    });
    // ST4 (STATUS §5uw): a product's business settings, on its own page —
    // the values that lived in `.env` (config/office-knobs.php). Fixed
    // addresses, each behind the gate of the office it belongs to.
    foreach ([
        'lending' => ['role:super_admin|bookshop_manager', 'can:bookshop.manage'],
        'wallet' => ['role:super_admin', 'can:commerce.manage'],
        // ST4b: the Bookstore's rules are its office's; its money, tax and bank are the system admin's alone.
        'bookstore' => ['role:super_admin|bookshop_manager', 'can:bookshop.manage'],
        'bookstore_money' => ['role:super_admin', 'can:bookshop.manage'],
        'blogs' => ['role:super_admin', 'can:library.manage'],
        // Akuru Curriculum S7: the writing assistant's switches and models.
        'curriculum' => ['role:super_admin'],
    ] as $product => $gate) {
        Route::get("admin/settings/office/{$product}", [\App\Domains\Settings\Http\Controllers\Admin\OfficeSettingsController::class, 'show'])->defaults('product', $product)->middleware($gate)->name("admin.settings.office.{$product}");
        Route::post("admin/settings/office/{$product}", [\App\Domains\Settings\Http\Controllers\Admin\OfficeSettingsController::class, 'save'])->defaults('product', $product)->middleware($gate)->name("admin.settings.office.{$product}.save");
    }

    // Admin CMS routes: the public website is the system admin's. Until
    // ADR-040 slice 2 a headmaster or supervisor could edit the public site by
    // URL (the admin-panel audit, finding 7).
    Route::prefix('admin/public-site')->middleware(['role:super_admin'])->group(function () {
        // "Every listing gets CSV export" (admin-panel audit, STATUS §5hs).
        // Declared before the resources, or `pages/export` is swallowed by
        // `pages/{page}` and `courses/export` by `courses/{course}`.
        Route::get('pages/export', [AdminPageController::class, 'export'])->name('admin.pages.export');
        // RESEARCH_ARTICLES_PLAN R4: the news editor, and its categories.
        Route::get('news/export', [\App\Domains\Website\Http\Controllers\Admin\PublicSite\NewsController::class, 'export'])->name('admin.news.export');
        Route::get('news/categories', [\App\Domains\Website\Http\Controllers\Admin\PublicSite\NewsController::class, 'categoriesIndex'])->name('admin.news.categories');
        Route::post('news/categories', [\App\Domains\Website\Http\Controllers\Admin\PublicSite\NewsController::class, 'storeCategory'])->name('admin.news.categories.store');
        Route::put('news/categories/{category}', [\App\Domains\Website\Http\Controllers\Admin\PublicSite\NewsController::class, 'updateCategory'])->name('admin.news.categories.update')->whereNumber('category');
        Route::get('news/create', [\App\Domains\Website\Http\Controllers\Admin\PublicSite\NewsController::class, 'create'])->name('admin.news.create');
        Route::get('news', [\App\Domains\Website\Http\Controllers\Admin\PublicSite\NewsController::class, 'index'])->name('admin.news.index');
        Route::post('news', [\App\Domains\Website\Http\Controllers\Admin\PublicSite\NewsController::class, 'store'])->name('admin.news.store');
        Route::get('news/{post}/edit', [\App\Domains\Website\Http\Controllers\Admin\PublicSite\NewsController::class, 'edit'])->name('admin.news.edit')->whereNumber('post');
        Route::get('news/{post}', [\App\Domains\Website\Http\Controllers\Admin\PublicSite\NewsController::class, 'show'])->name('admin.news.show')->whereNumber('post');
        Route::put('news/{post}', [\App\Domains\Website\Http\Controllers\Admin\PublicSite\NewsController::class, 'update'])->name('admin.news.update')->whereNumber('post');
        Route::get('courses/export', [AdminCourseController::class, 'export'])->name('admin.courses.export');
        Route::resource('pages', AdminPageController::class)->names([
            'index' => 'admin.pages.index',
            'create' => 'admin.pages.create',
            'store' => 'admin.pages.store',
            'show' => 'admin.pages.show',
            'edit' => 'admin.pages.edit',
            'update' => 'admin.pages.update',
            'destroy' => 'admin.pages.destroy',
        ]);

        // `->except('show')` is load-bearing, not tidiness. The `names()` array
        // below already omitted `show`, which reads like the route was excluded
        // — but omitting a name only leaves the route **unnamed**, it still
        // registers. `AdminCourseController` has no `show` method, so
        // `GET admin/public-site/courses/{course}` answered 500 on every hit.
        // Recovery for #272's safe delete. Declared BEFORE the resource, or
        // `courses/deleted` is swallowed by `courses/{course}` (which binds by
        // slug, so it would 404 looking for a course called "deleted").
        Route::get('courses/deleted', [AdminCourseController::class, 'deleted'])->name('admin.courses.deleted');
        Route::post('courses/{course}/restore', [AdminCourseController::class, 'restore'])
            ->name('admin.courses.restore')->whereNumber('course');
        // BACKLOG C16 slice N2: the course categories screen (before the
        // resource for the same reason as `courses/deleted`), and publishing
        // to the website from the CMS list.
        Route::get('courses/categories', [\App\Domains\Website\Http\Controllers\Admin\PublicSite\CourseCategoryController::class, 'index'])->name('admin.courses.categories');
        Route::post('courses/categories', [\App\Domains\Website\Http\Controllers\Admin\PublicSite\CourseCategoryController::class, 'store'])->name('admin.courses.categories.store');
        Route::put('courses/categories/{category}', [\App\Domains\Website\Http\Controllers\Admin\PublicSite\CourseCategoryController::class, 'update'])->name('admin.courses.categories.update')->whereNumber('category');
        Route::delete('courses/categories/{category}', [\App\Domains\Website\Http\Controllers\Admin\PublicSite\CourseCategoryController::class, 'destroy'])->name('admin.courses.categories.destroy')->whereNumber('category');
        Route::post('courses/{course}/publish', [AdminCourseController::class, 'publish'])->name('admin.courses.publish');

        Route::resource('courses', AdminCourseController::class)->except('show')->names([
            'index' => 'admin.courses.index',
            'create' => 'admin.courses.create',
            'store' => 'admin.courses.store',
            'edit' => 'admin.courses.edit',
            'update' => 'admin.courses.update',
            'destroy' => 'admin.courses.destroy',
        ]);

        Route::get('leads/export', [AdminLeadController::class, 'export'])->name('admin.leads.export');
        Route::get('leads', [AdminLeadController::class, 'index'])->name('admin.leads.index');
        Route::get('funnel/export', [AdminFunnelController::class, 'export'])->name('admin.funnel.export');
        Route::get('funnel', [AdminFunnelController::class, 'index'])->name('admin.funnel.index');
        Route::get('daily-subscriptions/export', [AdminDailySubscriptionController::class, 'export'])->name('admin.daily-subscriptions.export');
        Route::get('daily-subscriptions', [AdminDailySubscriptionController::class, 'index'])->name('admin.daily-subscriptions.index');
        Route::get('daily-content/export', [AdminDailyContentController::class, 'export'])->name('admin.daily-content.export');
        Route::get('daily-content/queue', [AdminDailyContentController::class, 'queue'])->name('admin.daily-content.queue');
        Route::get('daily-content/ayah-preview', [AdminDailyContentController::class, 'ayahPreview'])->name('admin.daily-content.ayah-preview');
        Route::post('daily-content/batch', [AdminDailyContentController::class, 'batch'])->name('admin.daily-content.batch');
        Route::get('daily-content/create', [AdminDailyContentController::class, 'create'])->name('admin.daily-content.create');
        Route::get('daily-content', [AdminDailyContentController::class, 'index'])->name('admin.daily-content.index');
        Route::post('daily-content', [AdminDailyContentController::class, 'store'])->name('admin.daily-content.store');
        Route::get('daily-content/{dailyContent}/edit', [AdminDailyContentController::class, 'edit'])->name('admin.daily-content.edit')->whereNumber('dailyContent');
        Route::put('daily-content/{dailyContent}', [AdminDailyContentController::class, 'update'])->name('admin.daily-content.update')->whereNumber('dailyContent');
        Route::post('daily-content/{dailyContent}/approve', [AdminDailyContentController::class, 'approve'])->name('admin.daily-content.approve')->whereNumber('dailyContent');

        // The website research CMS was retired in R2 (RESEARCH_ARTICLES_PLAN):
        // research is written and reviewed in the Digital Library.
    });

    Route::prefix('admin/commerce')->middleware(['role:super_admin', 'can:commerce.manage'])->group(function () {
        Route::get('/', [AdminCommerceController::class, 'index'])->name('admin.commerce.index');
        Route::post('gift-cards', [AdminCommerceController::class, 'issueGiftCard'])->name('admin.commerce.gift-cards.store');
        // B10 (§15.2): deactivate a card, reason on the ledger.
        Route::post('gift-cards/{card}/deactivate', [AdminCommerceController::class, 'deactivateGiftCard'])->name('admin.commerce.gift-cards.deactivate')->whereNumber('card');
        Route::get('gift-card-orders/export', [AdminCommerceController::class, 'exportGiftCardOrders'])->name('admin.commerce.gift-card-orders.export');
        Route::post('wallet-credits', [AdminCommerceController::class, 'creditWallet'])->name('admin.commerce.wallet-credits.store');
        Route::post('discount-codes', [AdminCommerceController::class, 'storeDiscount'])->name('admin.commerce.discount-codes.store');
    });

    // COMMERCE_PARITY_PLAN P2/P3: identity cards — the office opens one side
    // and decides; the controller checks the card's purpose against the person.
    Route::get('admin/identity-checks/{verification}/{side}', [\App\Domains\Identity\Http\Controllers\IdentityCheckController::class, 'document'])
        ->name('identity.document')->whereNumber('verification')->where('side', 'front|back');
    Route::post('admin/identity-checks/{verification}', [\App\Domains\Identity\Http\Controllers\IdentityCheckController::class, 'decide'])
        ->name('identity.decide')->whereNumber('verification')->middleware('throttle:60,1,identity-decide');

    Route::prefix('admin/library')->middleware(['role:super_admin', 'can:library.manage'])->group(function () {
        Route::get('/', [AdminLibraryController::class, 'index'])->name('admin.library.index');
        // BLOG_PLAN BL1: students' requests to start a blog.
        Route::get('blog-requests', [\App\Domains\Library\Http\Controllers\AdminBlogRequestController::class, 'index'])->name('admin.library.blog-requests');
        Route::get('blog-requests/export', [\App\Domains\Library\Http\Controllers\AdminBlogRequestController::class, 'export'])->name('admin.library.blog-requests.export');
        Route::post('blog-requests/{blogRequest}/decide', [\App\Domains\Library\Http\Controllers\AdminBlogRequestController::class, 'decide'])->name('admin.library.blog-requests.decide')->whereNumber('blogRequest');
        // BLOG_PLAN BL3a: blog page changes, checked before they show.
        // BLOG_PLAN BL7: the blogs' insights, and Featured this month with its reward.
        Route::get('blog-insights', [\App\Domains\Library\Http\Controllers\AdminBlogInsightsController::class, 'index'])->name('admin.library.blog-insights');
        Route::get('blog-insights/export', [\App\Domains\Library\Http\Controllers\AdminBlogInsightsController::class, 'export'])->name('admin.library.blog-insights.export');
        Route::post('blog-insights/{item}/feature', [\App\Domains\Library\Http\Controllers\AdminBlogInsightsController::class, 'feature'])->name('admin.library.blog-insights.feature')->whereNumber('item');
        // BLOG_PLAN BL6a: tips, and their notes checked.
        Route::get('tips', [\App\Domains\Library\Http\Controllers\AdminBlogTipController::class, 'index'])->name('admin.library.tips');
        Route::get('tips/export', [\App\Domains\Library\Http\Controllers\AdminBlogTipController::class, 'export'])->name('admin.library.tips.export');
        Route::post('tips/{tip}/note', [\App\Domains\Library\Http\Controllers\AdminBlogTipController::class, 'note'])->name('admin.library.tips.note')->whereNumber('tip');
        // BLOG_PLAN BL5: comments, checked before they show.
        Route::get('comments', [\App\Domains\Library\Http\Controllers\AdminBlogCommentController::class, 'index'])->name('admin.library.comments');
        Route::get('comments/export', [\App\Domains\Library\Http\Controllers\AdminBlogCommentController::class, 'export'])->name('admin.library.comments.export');
        Route::post('comments/{comment}/decide', [\App\Domains\Library\Http\Controllers\AdminBlogCommentController::class, 'decide'])->name('admin.library.comments.decide')->whereNumber('comment');
        Route::get('blog-pages', [\App\Domains\Library\Http\Controllers\AdminBlogPageController::class, 'index'])->name('admin.library.blog-pages');
        Route::get('blog-pages/export', [\App\Domains\Library\Http\Controllers\AdminBlogPageController::class, 'export'])->name('admin.library.blog-pages.export');
        Route::get('blog-pages/{profile}/image/{kind}', [\App\Domains\Library\Http\Controllers\AdminBlogPageController::class, 'image'])->name('admin.library.blog-pages.image')->whereNumber('profile')->where('kind', 'banner|photo');
        Route::post('blog-pages/{profile}/decide', [\App\Domains\Library\Http\Controllers\AdminBlogPageController::class, 'decide'])->name('admin.library.blog-pages.decide')->whereNumber('profile');
        // B12 (LIBRARY_PLAN §42): the commercial knobs, on a screen.
        Route::get('settings', [\App\Domains\Library\Http\Controllers\AdminLibrarySettingsController::class, 'edit'])->name('admin.library.settings');
        Route::put('settings', [\App\Domains\Library\Http\Controllers\AdminLibrarySettingsController::class, 'update'])->name('admin.library.settings.update');
        // R3b (RESEARCH_ARTICLES_PLAN): the peer-reviewer pool.
        Route::get('reviewers/export', [\App\Domains\Library\Http\Controllers\AdminLibraryReviewersController::class, 'export'])->name('admin.library.reviewers.export');
        Route::get('reviewers', [\App\Domains\Library\Http\Controllers\AdminLibraryReviewersController::class, 'index'])->name('admin.library.reviewers');
        Route::post('reviewers', [\App\Domains\Library\Http\Controllers\AdminLibraryReviewersController::class, 'store'])->name('admin.library.reviewers.store');
        Route::delete('reviewers/{user}', [\App\Domains\Library\Http\Controllers\AdminLibraryReviewersController::class, 'destroy'])->name('admin.library.reviewers.destroy')->whereNumber('user');
        // B14 (LIBRARY_PLAN §29): the Library over a period.
        Route::get('insights/export', [\App\Domains\Library\Http\Controllers\AdminLibraryInsightsController::class, 'export'])->name('admin.library.insights.export');
        Route::get('insights', [\App\Domains\Library\Http\Controllers\AdminLibraryInsightsController::class, 'index'])->name('admin.library.insights');
        // LIBRARY_PLAN §19 (B4d): bundles.
        Route::get('bundles/export', [\App\Domains\Library\Http\Controllers\AdminLibraryBundlesController::class, 'export'])->name('admin.library.bundles.export');
        Route::get('bundles', [\App\Domains\Library\Http\Controllers\AdminLibraryBundlesController::class, 'index'])->name('admin.library.bundles');
        Route::post('bundles/{bundle?}', [\App\Domains\Library\Http\Controllers\AdminLibraryBundlesController::class, 'store'])->name('admin.library.bundles.store')->whereNumber('bundle');
        // B4 (LIBRARY_PLAN §18): promotion campaigns.
        Route::get('promotions/export', [\App\Domains\Library\Http\Controllers\AdminLibraryPromotionsController::class, 'export'])->name('admin.library.promotions.export');
        Route::get('promotions', [\App\Domains\Library\Http\Controllers\AdminLibraryPromotionsController::class, 'index'])->name('admin.library.promotions');
        Route::post('promotions', [\App\Domains\Library\Http\Controllers\AdminLibraryPromotionsController::class, 'store'])->name('admin.library.promotions.store');
        Route::post('promotions/{campaign}/end', [\App\Domains\Library\Http\Controllers\AdminLibraryPromotionsController::class, 'end'])->name('admin.library.promotions.end')->whereNumber('campaign');
        Route::post('items', [AdminLibraryController::class, 'storeItem'])->name('admin.library.items.store');
        Route::put('items/{item}', [AdminLibraryController::class, 'updateItem'])->name('admin.library.items.update')->whereNumber('item');
        Route::post('items/{item}/publish', [AdminLibraryController::class, 'publish'])->name('admin.library.items.publish')->whereNumber('item');
        Route::post('items/{item}/feature', [AdminLibraryController::class, 'feature'])->name('admin.library.items.feature')->whereNumber('item');
        Route::post('items/{item}/review', [AdminLibraryController::class, 'reviewSubmission'])->name('admin.library.items.review')->whereNumber('item');
        Route::post('applications/{application}/decide', [AdminLibraryController::class, 'decideApplication'])->name('admin.library.applications.decide')->whereNumber('application');
        // B9 (§11.1): the applicant's identity document, for the office only.
        Route::get('applications/{application}/document', [AdminLibraryController::class, 'applicationDocument'])->name('admin.library.applications.document')->whereNumber('application');
        Route::post('payouts/{payout}/decide', [AdminLibraryController::class, 'decidePayout'])->name('admin.library.payouts.decide')->whereNumber('payout');
        Route::post('items/{item}/assign-reviewer', [AdminLibraryController::class, 'assignReviewer'])->name('admin.library.items.assign-reviewer')->whereNumber('item');
        Route::get('earnings/export', [AdminLibraryController::class, 'exportEarnings'])->name('admin.library.earnings.export');
        Route::post('categories', [AdminLibraryController::class, 'storeCategory'])->name('admin.library.categories.store');
        Route::post('categories/{category}', [AdminLibraryController::class, 'updateCategory'])->name('admin.library.categories.update')->whereNumber('category');
        // BP3 (BACKLOG B11): copyright reports — the list, a decision on each, the CSV.
        Route::get('copyright/export', [\App\Domains\Library\Http\Controllers\AdminCopyrightReportsController::class, 'export'])->name('admin.library.copyright.export');
        Route::get('copyright', [\App\Domains\Library\Http\Controllers\AdminCopyrightReportsController::class, 'index'])->name('admin.library.copyright');
        Route::post('copyright/{report}', [\App\Domains\Library\Http\Controllers\AdminCopyrightReportsController::class, 'decide'])->name('admin.library.copyright.decide')->whereNumber('report');
        // L2b (§29 "suspicious activity", §30.3): the reading-abuse queue.
        Route::get('reading-alerts/export', [AdminLibraryController::class, 'exportReadingAlerts'])->name('admin.library.reading-alerts.export');
        Route::get('reading-alerts', [AdminLibraryController::class, 'readingAlerts'])->name('admin.library.reading-alerts');
        Route::post('reading-alerts/{alert}/review', [AdminLibraryController::class, 'reviewReadingAlert'])->name('admin.library.reading-alerts.review')->whereNumber('alert');
    });

    // Arabic B (§51.16 steps 6–9): dataset, samples, model shelf.
    Route::prefix('admin/pronunciation')->middleware(['role:super_admin', 'can:pronunciation.manage'])->group(function () {
        Route::get('/', [\App\Domains\Pronunciation\Http\Controllers\AdminPronunciationController::class, 'index'])->name('admin.pronunciation.index');
        Route::post('samples/{sample}/decide', [\App\Domains\Pronunciation\Http\Controllers\AdminPronunciationController::class, 'decideSample'])->name('admin.pronunciation.samples.decide')->whereNumber('sample');
        Route::post('export', [\App\Domains\Pronunciation\Http\Controllers\AdminPronunciationController::class, 'export'])->name('admin.pronunciation.export');
        Route::post('versions', [\App\Domains\Pronunciation\Http\Controllers\AdminPronunciationController::class, 'storeVersion'])->name('admin.pronunciation.versions.store');
        Route::post('versions/{version}/activate', [\App\Domains\Pronunciation\Http\Controllers\AdminPronunciationController::class, 'activateVersion'])->name('admin.pronunciation.versions.activate')->whereNumber('version');
    });

    // L5 writer portal (§7.4) — any authed user may apply; item routes
    // self-gate on an approved writer profile inside the actions.
    Route::prefix('write')->middleware(['auth'])->group(function () {
        Route::get('/', [\App\Domains\Library\Http\Controllers\WriterPortalController::class, 'index'])->name('write.index');
        Route::post('apply', [\App\Domains\Library\Http\Controllers\WriterPortalController::class, 'apply'])->name('write.apply');
        // COMMERCE_PARITY_PLAN P2: an approved writer's ID card, front and back.
        Route::post('identity', [\App\Domains\Library\Http\Controllers\WriterPortalController::class, 'identity'])->name('write.identity')->middleware('throttle:10,60,write-identity');
        Route::post('items', [\App\Domains\Library\Http\Controllers\WriterPortalController::class, 'storeItem'])->name('write.items.store');
        Route::put('items/{item}', [\App\Domains\Library\Http\Controllers\WriterPortalController::class, 'updateItem'])->name('write.items.update')->whereNumber('item');
        Route::post('items/{item}/submit', [\App\Domains\Library\Http\Controllers\WriterPortalController::class, 'submit'])->name('write.items.submit')->whereNumber('item');
        Route::post('bank-details', [\App\Domains\Library\Http\Controllers\WriterPortalController::class, 'saveBankDetails'])->name('write.bank-details');
        Route::post('profile', [\App\Domains\Library\Http\Controllers\WriterPortalController::class, 'saveProfile'])->name('write.profile');
        Route::post('payout-request', [\App\Domains\Library\Http\Controllers\WriterPortalController::class, 'requestPayout'])->name('write.payout-request');
    });

    // BOOKSHOP_PLAN B1a: the office invites vendors and keeps the shared
    // catalogue taxonomy.
    // B10b: a Bookstore admin (`bookshop_manager`) runs this screen without
    // being a full admin. The Bookstore is the Institute's, so the system
    // admin and the Bookstore admin, and not the school's office (ADR-040).
    // LENDING_AND_USED_BOOKS_PLAN L1: the office's view of book lending; the Bookstore team runs it (D6).
    // Akuru Curriculum (CURRICULUM_BUILD_SPEC, S1). The member side is `auth`
    // only on the route: every controller method resolves the person's
    // workspace from their membership row and refuses anyone without one
    // (CurriculumController::authorizeCurriculum, ADR-049). The office side
    // is the system admin's.
    Route::prefix('curriculum')->group(function () {
        $c = \App\Domains\Curriculum\Http\Controllers\WorkspaceController::class;
        Route::post('workspace/{workspace}', [$c, 'choose'])->name('curriculum.choose')->whereNumber('workspace')->middleware('throttle:30,1,curriculum-choose');
        Route::get('members', [$c, 'members'])->name('curriculum.members');
        Route::get('members/export', [$c, 'exportMembers'])->name('curriculum.members.export');
        Route::post('members', [$c, 'addMember'])->name('curriculum.members.store')->middleware('throttle:30,1,curriculum-members');
        Route::post('members/{member}/role', [$c, 'changeRole'])->name('curriculum.members.role')->whereNumber('member')->middleware('throttle:30,1,curriculum-members');
        Route::post('members/{member}/remove', [$c, 'removeMember'])->name('curriculum.members.remove')->whereNumber('member')->middleware('throttle:30,1,curriculum-members');
        // S2: courses and subjects. Writes are an owner's or an editor's (the controller's gate).
        $courses = \App\Domains\Curriculum\Http\Controllers\CourseController::class;
        Route::get('courses', [$courses, 'index'])->name('curriculum.courses');
        Route::get('courses/export', [$courses, 'export'])->name('curriculum.courses.export');
        Route::post('courses', [$courses, 'store'])->name('curriculum.courses.store')->middleware('throttle:30,1,curriculum-course-create');
        Route::get('courses/{course}', [$courses, 'show'])->name('curriculum.courses.show')->whereNumber('course');
        Route::post('courses/{course}', [$courses, 'update'])->name('curriculum.courses.update')->whereNumber('course')->middleware('throttle:120,1,curriculum-course-write');
        Route::post('courses/{course}/objectives', [$courses, 'objectives'])->name('curriculum.courses.objectives')->whereNumber('course')->middleware('throttle:120,1,curriculum-course-write');
        Route::post('courses/{course}/document-fields', [$courses, 'documentFields'])->name('curriculum.courses.document-fields')->whereNumber('course')->middleware('throttle:120,1,curriculum-course-write');
        Route::post('courses/{course}/clauses', [$courses, 'clauses'])->name('curriculum.courses.clauses')->whereNumber('course')->middleware('throttle:120,1,curriculum-course-write');
        Route::post('courses/{course}/subjects', [$courses, 'storeSubject'])->name('curriculum.courses.subjects.store')->whereNumber('course')->middleware('throttle:60,1,curriculum-subject-create');
        Route::get('courses/{course}/subjects/export', [$courses, 'exportSubjects'])->name('curriculum.courses.subjects.export')->whereNumber('course');
        $subjects = \App\Domains\Curriculum\Http\Controllers\SubjectController::class;
        Route::get('subjects/{subject}', [$subjects, 'show'])->name('curriculum.subjects.show')->whereNumber('subject');
        Route::post('subjects/{subject}', [$subjects, 'update'])->name('curriculum.subjects.update')->whereNumber('subject')->middleware('throttle:120,1,curriculum-subject-write');
        Route::post('subjects/{subject}/outcomes', [$subjects, 'outcomes'])->name('curriculum.subjects.outcomes')->whereNumber('subject')->middleware('throttle:120,1,curriculum-subject-write');
        Route::post('subjects/{subject}/weeks/{number}', [$subjects, 'week'])->name('curriculum.subjects.week')->whereNumber('subject')->whereNumber('number')->middleware('throttle:240,1,curriculum-weeks');
        Route::post('subjects/{subject}/assessments', [$subjects, 'assessments'])->name('curriculum.subjects.assessments')->whereNumber('subject')->middleware('throttle:120,1,curriculum-subject-write');
        Route::post('subjects/{subject}/texts', [$subjects, 'texts'])->name('curriculum.subjects.texts')->whereNumber('subject')->middleware('throttle:120,1,curriculum-subject-write');
        Route::post('subjects/{subject}/delete', [$subjects, 'destroy'])->name('curriculum.subjects.delete')->whereNumber('subject')->middleware('throttle:30,1,curriculum-subject-delete');
        $documents = \App\Domains\Curriculum\Http\Controllers\DocumentController::class;
        Route::post('subjects/{subject}/documents', [$documents, 'storeSubject'])->name('curriculum.subjects.documents.store')->whereNumber('subject')->middleware('throttle:20,1,curriculum-documents');
        Route::post('courses/{course}/documents', [$documents, 'storeCourse'])->name('curriculum.courses.documents.store')->whereNumber('course')->middleware('throttle:10,1,curriculum-documents');
        Route::get('documents/{document}', [$documents, 'download'])->name('curriculum.documents.download')->whereNumber('document');
        $work = \App\Domains\Curriculum\Http\Controllers\CourseWorkController::class;
        Route::post('courses/{course}/versions', [$work, 'startVersion'])->name('curriculum.courses.versions.store')->whereNumber('course')->middleware('throttle:10,1,curriculum-versions');
        Route::post('courses/{course}/versions/notes', [$work, 'notes'])->name('curriculum.courses.versions.notes')->whereNumber('course')->middleware('throttle:60,1,curriculum-course-write');
        Route::post('courses/{course}/stage', [$work, 'stage'])->name('curriculum.courses.stage')->whereNumber('course')->middleware('throttle:30,1,curriculum-course-write');
        Route::post('courses/{course}/reviews', [$work, 'addReview'])->name('curriculum.courses.reviews.store')->whereNumber('course')->middleware('throttle:60,1,curriculum-reviews');
        Route::get('courses/{course}/reviews/export', [$work, 'exportReviews'])->name('curriculum.courses.reviews.export')->whereNumber('course');
        Route::post('reviews/{review}/reply', [$work, 'reply'])->name('curriculum.reviews.reply')->whereNumber('review')->middleware('throttle:60,1,curriculum-reviews');
        Route::post('reviews/{review}/status', [$work, 'reviewStatus'])->name('curriculum.reviews.status')->whereNumber('review')->middleware('throttle:60,1,curriculum-reviews');
        Route::post('courses/{course}/rounds', [$work, 'createRound'])->name('curriculum.courses.rounds.store')->whereNumber('course')->middleware('throttle:20,1,curriculum-rounds');
        Route::post('rounds/items/{item}/done', [$work, 'roundDone'])->name('curriculum.rounds.done')->whereNumber('item')->middleware('throttle:120,1,curriculum-rounds');
        $imports = \App\Domains\Curriculum\Http\Controllers\ImportController::class;
        Route::post('courses/{course}/imports', [$imports, 'store'])->name('curriculum.courses.imports.store')->whereNumber('course')->middleware('throttle:10,1,curriculum-imports');
        Route::get('imports/{import}', [$imports, 'show'])->name('curriculum.imports.show')->whereNumber('import');
        Route::post('imports/{import}/accept', [$imports, 'accept'])->name('curriculum.imports.accept')->whereNumber('import')->middleware('throttle:30,1,curriculum-imports');
        Route::post('imports/{import}/discard', [$imports, 'discard'])->name('curriculum.imports.discard')->whereNumber('import')->middleware('throttle:30,1,curriculum-imports');
        $assist = \App\Domains\Curriculum\Http\Controllers\AssistController::class;
        Route::post('subjects/{subject}/assist', [$assist, 'askSubject'])->name('curriculum.subjects.assist')->whereNumber('subject')->middleware('throttle:20,1,curriculum-assist');
        Route::post('courses/{course}/assist', [$assist, 'askCourse'])->name('curriculum.courses.assist')->whereNumber('course')->middleware('throttle:10,1,curriculum-assist');
        Route::get('assist/runs/{run}', [$assist, 'run'])->name('curriculum.assist.run')->whereNumber('run')->middleware('throttle:240,1,curriculum-assist-poll');
        Route::post('assist/runs/{run}/accept', [$assist, 'accept'])->name('curriculum.assist.accept')->whereNumber('run')->middleware('throttle:60,1,curriculum-assist');
        Route::post('subjects/{subject}/reading-copy', [$assist, 'readingCopy'])->name('curriculum.subjects.reading-copy')->whereNumber('subject')->middleware('throttle:10,1,curriculum-documents');
        $billing = \App\Domains\Curriculum\Http\Controllers\BillingController::class;
        Route::get('usage', [$billing, 'usage'])->name('curriculum.usage');
        Route::post('courses/{course}/buy', [$billing, 'buyCourse'])->name('curriculum.courses.buy')->whereNumber('course')->middleware('throttle:10,1,curriculum-buy');
        Route::post('topup', [$billing, 'topup'])->name('curriculum.topup')->middleware('throttle:10,1,curriculum-buy');
        Route::post('start', [\App\Domains\Curriculum\Http\Controllers\PublicCurriculumController::class, 'start'])->name('curriculum.start')->middleware('throttle:5,10,curriculum-signup');
        // S11: MQA's programme document — Part A once per workspace, Part B per course.
        $mqa = \App\Domains\Curriculum\Http\Controllers\MqaController::class;
        Route::get('institution', [$mqa, 'institution'])->name('curriculum.institution');
        Route::post('institution', [$mqa, 'saveInstitution'])->name('curriculum.institution.update')->middleware('throttle:30,1,curriculum-mqa');
        Route::post('courses/{course}/mqa', [$mqa, 'saveProgramme'])->name('curriculum.courses.mqa')->whereNumber('course')->middleware('throttle:60,1,curriculum-mqa');
        $limits = \App\Domains\Curriculum\Http\Controllers\LimitsController::class;
        Route::get('limits', [$limits, 'show'])->name('curriculum.limits');
        Route::post('limits', [$limits, 'update'])->name('curriculum.limits.update')->middleware('throttle:30,1,curriculum-limits');
    });
    Route::prefix('admin/curriculum')->middleware(['role:super_admin'])->group(function () {
        $c = \App\Domains\Curriculum\Http\Controllers\AdminCurriculumController::class;
        Route::get('/', [$c, 'index'])->name('admin.curriculum.index');
        Route::get('export', [$c, 'export'])->name('admin.curriculum.export');
        Route::post('/', [$c, 'store'])->name('admin.curriculum.store')->middleware('throttle:30,1,curriculum-office');
        Route::post('{workspace}/status', [$c, 'status'])->name('admin.curriculum.status')->whereNumber('workspace')->middleware('throttle:30,1,curriculum-office');
        Route::post('{workspace}/billing', [$c, 'paying'])->name('admin.curriculum.paying')->whereNumber('workspace')->middleware('throttle:30,1,curriculum-office');
        Route::get('billing', [$c, 'billing'])->name('admin.curriculum.billing');
        Route::post('billing/{entitlement}/refund', [$c, 'refund'])->name('admin.curriculum.billing.refund')->whereNumber('entitlement')->middleware('throttle:30,1,curriculum-office');
        $assistant = \App\Domains\Curriculum\Http\Controllers\AdminAssistantController::class;
        Route::get('assistant', [$assistant, 'show'])->name('admin.curriculum.assistant');
        Route::get('assistant/export', [$assistant, 'export'])->name('admin.curriculum.assistant.export');
        Route::post('assistant', [$assistant, 'update'])->name('admin.curriculum.assistant.update')->middleware('throttle:20,1,curriculum-office');
        Route::post('assistant/forget', [$assistant, 'forget'])->name('admin.curriculum.assistant.forget')->middleware('throttle:20,1,curriculum-office');
        $framework = \App\Domains\Curriculum\Http\Controllers\AdminFrameworkController::class;
        Route::get('framework', [$framework, 'show'])->name('admin.curriculum.framework');
        Route::get('framework/export', [$framework, 'export'])->name('admin.curriculum.framework.export');
        Route::post('framework', [$framework, 'update'])->name('admin.curriculum.framework.update')->middleware('throttle:30,1,curriculum-office');
    });
    Route::prefix('admin/lending')->middleware(['role:super_admin|bookshop_manager', 'can:bookshop.manage'])->group(function () {
        Route::get('/', [\App\Domains\Lending\Http\Controllers\AdminLendingController::class, 'index'])->name('admin.lending.index');
        Route::get('export', [\App\Domains\Lending\Http\Controllers\AdminLendingController::class, 'export'])->name('admin.lending.export');
        // L2: the lenders as CSV; pause or resume a lender; take a book down — each with a note.
        Route::get('lenders/export', [\App\Domains\Lending\Http\Controllers\AdminLendingController::class, 'exportLenders'])->name('admin.lending.lenders.export');
        Route::post('lenders/{lender}/{action}', [\App\Domains\Lending\Http\Controllers\AdminLendingController::class, 'lender'])->name('admin.lending.lender')->middleware('throttle:30,1,lending-moderate')->whereNumber('lender')->where('action', 'pause|resume');
        Route::post('books/{book}/remove', [\App\Domains\Lending\Http\Controllers\AdminLendingController::class, 'removeBook'])->name('admin.lending.books.remove')->middleware('throttle:30,1,lending-moderate')->whereNumber('book');
    });
    Route::prefix('admin/bookshop')->middleware(['role:super_admin|bookshop_manager', 'can:bookshop.manage'])->group(function () {
        Route::get('/', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'index'])->name('admin.bookshop.index');
        // ST2 (STATUS §5uu): the office's other pages — shops, storefront, checks, money, reports.
        foreach (['shops', 'storefront', 'checks', 'money', 'reports'] as $officeTab) {
            Route::get('office/'.$officeTab, [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'index'])->name('admin.bookshop.office.'.$officeTab)->defaults('tab', $officeTab);
        }
        Route::get('settings', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'settings'])->name('admin.bookshop.settings');
        Route::get('vendors/export', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'exportVendors'])->name('admin.bookshop.vendors.export');
        Route::post('vendors', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'storeVendor'])->name('admin.bookshop.vendors.store');
        Route::put('vendors/{vendor}', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'updateVendor'])->name('admin.bookshop.vendors.update')->whereNumber('vendor');
        Route::post('categories', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'storeCategory'])->name('admin.bookshop.categories.store');
        Route::post('brands', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'storeBrand'])->name('admin.bookshop.brands.store');
        // B2: bank-transfer slips and the orders list.
        Route::post('slips/{slip}/decide', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'decideSlip'])->name('admin.bookshop.slips.decide')->whereNumber('slip');
        Route::get('orders/export', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'exportOrders'])->name('admin.bookshop.orders.export');
        // B8: order lines, low stock across shops, the email/SMS switches.
        Route::get('orders/lines/export', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'exportOrderLines'])->name('admin.bookshop.orders.lines.export');
        Route::get('low-stock/export', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'exportLowStock'])->name('admin.bookshop.low-stock.export');
        Route::post('notices', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'saveNotices'])->name('admin.bookshop.notices.save');
        // B9a: shop applications.
        Route::post('applications/{application}/decide', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'decideApplication'])->name('admin.bookshop.applications.decide')->whereNumber('application');
        Route::post('applications/open', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'setApplicationsOpen'])->name('admin.bookshop.applications.open');
        // COMMERCE_PARITY_PLAN P6a: Akuru packs and delivers for the shops that choose it.
        Route::get('akuru', [\App\Domains\Bookshop\Http\Controllers\AdminAkuruController::class, 'index'])->name('admin.bookshop.akuru');
        Route::get('akuru/export', [\App\Domains\Bookshop\Http\Controllers\AdminAkuruController::class, 'export'])->name('admin.bookshop.akuru.export');
        Route::post('akuru/settings', [\App\Domains\Bookshop\Http\Controllers\AdminAkuruController::class, 'settings'])->name('admin.bookshop.akuru.settings');
        Route::post('akuru/orders/{order}', [\App\Domains\Bookshop\Http\Controllers\AdminAkuruController::class, 'advance'])->name('admin.bookshop.akuru.advance')->whereNumber('order');
        Route::post('akuru/stock/{product}', [\App\Domains\Bookshop\Http\Controllers\AdminAkuruController::class, 'stock'])->name('admin.bookshop.akuru.stock')->whereNumber('product');
        // P6b: drivers, and who delivers which order.
        Route::post('akuru/drivers', [\App\Domains\Bookshop\Http\Controllers\AdminAkuruController::class, 'driver'])->name('admin.bookshop.akuru.drivers.store');
        Route::post('akuru/drivers/{driver}', [\App\Domains\Bookshop\Http\Controllers\AdminAkuruController::class, 'driver'])->name('admin.bookshop.akuru.drivers.update')->whereNumber('driver');
        Route::post('akuru/orders/{order}/driver', [\App\Domains\Bookshop\Http\Controllers\AdminAkuruController::class, 'assign'])->name('admin.bookshop.akuru.assign')->whereNumber('order');
        // COMMERCE_PARITY_PLAN P7a: problems customers reported, and the office's answers.
        Route::get('complaints', [\App\Domains\Bookshop\Http\Controllers\AdminComplaintController::class, 'index'])->name('admin.bookshop.complaints');
        Route::get('complaints/export', [\App\Domains\Bookshop\Http\Controllers\AdminComplaintController::class, 'export'])->name('admin.bookshop.complaints.export');
        Route::post('complaints/{complaint}/reply', [\App\Domains\Bookshop\Http\Controllers\AdminComplaintController::class, 'reply'])->name('admin.bookshop.complaints.reply')->whereNumber('complaint');
        // COMMERCE_PARITY_PLAN P7b: SMS offers to customers who asked for them.
        Route::get('campaigns', [\App\Domains\Bookshop\Http\Controllers\AdminSmsCampaignController::class, 'index'])->name('admin.bookshop.campaigns');
        Route::get('campaigns/export', [\App\Domains\Bookshop\Http\Controllers\AdminSmsCampaignController::class, 'export'])->name('admin.bookshop.campaigns.export');
        Route::post('campaigns', [\App\Domains\Bookshop\Http\Controllers\AdminSmsCampaignController::class, 'send'])->name('admin.bookshop.campaigns.send')->middleware('throttle:10,1,shop-campaign-send');
        Route::post('campaigns/settings', [\App\Domains\Bookshop\Http\Controllers\AdminSmsCampaignController::class, 'settings'])->name('admin.bookshop.campaigns.settings');
        // COMMERCE_PARITY_PLAN P7c: the customers, with the office's tags and notes.
        Route::get('customers', [\App\Domains\Bookshop\Http\Controllers\AdminCustomerController::class, 'index'])->name('admin.bookshop.customers');
        Route::get('customers/export', [\App\Domains\Bookshop\Http\Controllers\AdminCustomerController::class, 'export'])->name('admin.bookshop.customers.export');
        Route::get('customers/{customer}', [\App\Domains\Bookshop\Http\Controllers\AdminCustomerController::class, 'show'])->name('admin.bookshop.customers.show')->whereNumber('customer');
        Route::post('customers/{customer}/tags', [\App\Domains\Bookshop\Http\Controllers\AdminCustomerController::class, 'tags'])->name('admin.bookshop.customers.tags')->whereNumber('customer');
        Route::post('customers/{customer}/notes', [\App\Domains\Bookshop\Http\Controllers\AdminCustomerController::class, 'note'])->name('admin.bookshop.customers.notes')->whereNumber('customer');
        Route::post('customers/{customer}/notes/{note}/done', [\App\Domains\Bookshop\Http\Controllers\AdminCustomerController::class, 'done'])->name('admin.bookshop.customers.notes.done')->whereNumber('customer')->whereNumber('note');
        // COMMERCE_PARITY_PLAN P8c: credit accounts for schools.
        Route::get('credit', [\App\Domains\Bookshop\Http\Controllers\AdminCreditController::class, 'index'])->name('admin.bookshop.credit');
        Route::get('credit/export', [\App\Domains\Bookshop\Http\Controllers\AdminCreditController::class, 'export'])->name('admin.bookshop.credit.export');
        Route::post('credit', [\App\Domains\Bookshop\Http\Controllers\AdminCreditController::class, 'open'])->name('admin.bookshop.credit.open');
        Route::post('credit/{account}', [\App\Domains\Bookshop\Http\Controllers\AdminCreditController::class, 'update'])->name('admin.bookshop.credit.update')->whereNumber('account');
        // NAME_TAGS_PLAN NT1: the print desk's settings and lists.
        Route::get('print', [\App\Domains\Bookshop\Http\Controllers\AdminPrintController::class, 'index'])->name('admin.bookshop.print');
        // ST3 (STATUS §5uv): the desk's other pages — papers and finishing, layouts, products.
        foreach (['papers', 'layouts', 'products'] as $deskPage) {
            Route::get('print/desk/'.$deskPage, [\App\Domains\Bookshop\Http\Controllers\AdminPrintController::class, 'index'])->name('admin.bookshop.print.desk.'.$deskPage)->defaults('page', $deskPage);
        }
        Route::get('print/export', [\App\Domains\Bookshop\Http\Controllers\AdminPrintController::class, 'export'])->name('admin.bookshop.print.export');
        Route::post('print/settings', [\App\Domains\Bookshop\Http\Controllers\AdminPrintController::class, 'settings'])->name('admin.bookshop.print.settings');
        // PP7a: the office approves a shop to print, or stops it.
        Route::post('print/shops/{vendor}', [\App\Domains\Bookshop\Http\Controllers\AdminPrintController::class, 'shop'])->name('admin.bookshop.print.shop')->whereNumber('vendor');
        // PRINT_PRODUCTS_PLAN PP6b: Akuru's own print quotes, priced by the office.
        Route::get('print/quotes', [\App\Domains\Bookshop\Http\Controllers\AdminPrintController::class, 'quotes'])->name('admin.bookshop.print.quotes');
        Route::post('print/quotes/{quote}', [\App\Domains\Bookshop\Http\Controllers\AdminPrintController::class, 'quote'])->name('admin.bookshop.print.quotes.quote')->whereNumber('quote');
        Route::post('print/quotes/{quote}/decline', [\App\Domains\Bookshop\Http\Controllers\AdminPrintController::class, 'declineQuote'])->name('admin.bookshop.print.quotes.decline')->whereNumber('quote');
        Route::post('print/products/{kind}', [\App\Domains\Bookshop\Http\Controllers\AdminPrintController::class, 'product'])->name('admin.bookshop.print.product')->whereIn('kind', ['name_tags', 'cards', 'stickers', 'photos']);
        Route::post('print/papers/{paper?}', [\App\Domains\Bookshop\Http\Controllers\AdminPrintController::class, 'paper'])->name('admin.bookshop.print.paper')->whereNumber('paper');
        Route::post('print/finishing/{finishing?}', [\App\Domains\Bookshop\Http\Controllers\AdminPrintController::class, 'finishing'])->name('admin.bookshop.print.finishing')->whereNumber('finishing');
        Route::post('print/layouts/{layout?}', [\App\Domains\Bookshop\Http\Controllers\AdminPrintController::class, 'layout'])->name('admin.bookshop.print.layout')->whereNumber('layout');
        Route::post('print/subject-sets/{set?}', [\App\Domains\Bookshop\Http\Controllers\AdminPrintController::class, 'subjectSet'])->name('admin.bookshop.print.subject-set')->whereNumber('set');
        // NAME_TAGS_PLAN NT2: the templates and the designer in template mode.
        Route::get('print/templates', [\App\Domains\Bookshop\Http\Controllers\AdminPrintTemplateController::class, 'index'])->name('admin.bookshop.print.templates');
        Route::get('print/templates/export', [\App\Domains\Bookshop\Http\Controllers\AdminPrintTemplateController::class, 'export'])->name('admin.bookshop.print.templates.export');
        Route::get('print/templates/new', [\App\Domains\Bookshop\Http\Controllers\AdminPrintTemplateController::class, 'designer'])->name('admin.bookshop.print.templates.create');
        Route::get('print/templates/{template}', [\App\Domains\Bookshop\Http\Controllers\AdminPrintTemplateController::class, 'designer'])->name('admin.bookshop.print.templates.edit')->whereNumber('template');
        Route::get('print/templates/{template}/sheet', [\App\Domains\Bookshop\Http\Controllers\AdminPrintTemplateController::class, 'sheet'])->name('admin.bookshop.print.templates.sheet')->whereNumber('template');
        Route::post('print/templates/check', [\App\Domains\Bookshop\Http\Controllers\AdminPrintTemplateController::class, 'check'])->name('admin.bookshop.print.templates.check');
        Route::post('print/templates/images', [\App\Domains\Bookshop\Http\Controllers\AdminPrintTemplateController::class, 'uploadImages'])->name('admin.bookshop.print.templates.images');
        Route::post('print/templates/{template?}', [\App\Domains\Bookshop\Http\Controllers\AdminPrintTemplateController::class, 'save'])->name('admin.bookshop.print.templates.save')->whereNumber('template');
        Route::post('print/templates/{template}/status', [\App\Domains\Bookshop\Http\Controllers\AdminPrintTemplateController::class, 'status'])->name('admin.bookshop.print.templates.status')->whereNumber('template');
        // NT3: a job's print-ready PDF, the office's only (decision D6).
        // NT4: the queue — paid jobs, printed, finished, reprinted or flagged.
        Route::get('print/queue', [\App\Domains\Bookshop\Http\Controllers\AdminPrintQueueController::class, 'index'])->name('admin.bookshop.print.queue');
        Route::get('print/queue/export', [\App\Domains\Bookshop\Http\Controllers\AdminPrintQueueController::class, 'export'])->name('admin.bookshop.print.queue.export');
        Route::post('print/jobs/{job}/{step}', [\App\Domains\Bookshop\Http\Controllers\AdminPrintQueueController::class, 'step'])->name('admin.bookshop.print.jobs.step')->whereNumber('job')->whereIn('step', ['start', 'finish', 'reprint', 'problem']);
        Route::get('print/jobs/{job}/file', [\App\Domains\Bookshop\Http\Controllers\AdminPrintController::class, 'jobFile'])->name('admin.bookshop.print.jobs.file')->whereNumber('job');
        Route::post('credit/{account}/payments', [\App\Domains\Bookshop\Http\Controllers\AdminCreditController::class, 'payment'])->name('admin.bookshop.credit.payment')->whereNumber('account');
        Route::get('credit/{account}/statement', [\App\Domains\Bookshop\Http\Controllers\AdminCreditController::class, 'statement'])->name('admin.bookshop.credit.statement')->whereNumber('account');
        // COMMERCE_PARITY_PLAN P4: listings awaiting the office's approval.
        Route::post('listings/{product}/decide', [\App\Domains\Bookshop\Http\Controllers\AdminListingController::class, 'decide'])->name('admin.bookshop.listings.decide')->whereNumber('product');
        Route::get('listings/export', [\App\Domains\Bookshop\Http\Controllers\AdminListingController::class, 'export'])->name('admin.bookshop.listings.export');
        // B9b: cash on delivery.
        Route::post('cod', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'setCod'])->name('admin.bookshop.cod');
        // STATUS §5lm: rewards into the wallet, off until the office turns them on.
        Route::post('rewards', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'saveRewards'])->name('admin.bookshop.rewards');
        Route::get('rewards/export', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'exportRewards'])->name('admin.bookshop.rewards.export');
        // STATUS §5ln: referral credit, off until the office turns it on.
        Route::post('referrals', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'saveReferrals'])->name('admin.bookshop.referrals');
        Route::get('referrals/export', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'exportReferrals'])->name('admin.bookshop.referrals.export');
        // B11: the whole shop open or closed.
        Route::post('open', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'setShopOpen'])->name('admin.bookshop.open');
        Route::get('applications/export', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'exportApplications'])->name('admin.bookshop.applications.export');
        // B10d: the theme gallery — publish, decline, withdraw.
        Route::post('themes/{theme}', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'decideTheme'])->name('admin.bookshop.themes.decide')->whereNumber('theme');
        // B10c: shops' own CSS — approve, send back, take down.
        Route::post('storefronts/{vendor}/css', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'decideCss'])->name('admin.bookshop.storefront.css')->whereNumber('vendor');
        // B10b: the Bookstore admins — full admins add and remove them.
        Route::post('team', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'addTeamMember'])->name('admin.bookshop.team.store');
        Route::post('team/{user}/remove', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'removeTeamMember'])->name('admin.bookshop.team.remove')->whereNumber('user');
        // B9f: shops' own domains.
        Route::post('hosts/{vendor}/check', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'checkHost'])->name('admin.bookshop.hosts.check')->whereNumber('vendor');
        Route::post('hosts/{vendor}', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'decideHost'])->name('admin.bookshop.hosts.decide')->whereNumber('vendor');
        // B9e: every shop's funnel.
        Route::get('insights/export', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'exportInsights'])->name('admin.bookshop.insights.export');
        // NT7: print sales by paper and month.
        Route::get('insights/print-sales/export', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'exportPrintSales'])->name('admin.bookshop.insights.print-sales.export');
        // B9d: bulk quotes across every shop.
        Route::get('quotes/export', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'exportQuotes'])->name('admin.bookshop.quotes.export');
        // B3: card refunds, returned through BML and recorded.
        Route::get('refunds/export', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'exportRefunds'])->name('admin.bookshop.refunds.export');
        Route::post('refunds/{refund}', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'processRefund'])->name('admin.bookshop.refunds.process')->whereNumber('refund');
        // B5: storefront moderation (§6.6) and the office's look at a draft.
        Route::post('vendors/{vendor}/storefront', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'moderateStorefront'])->name('admin.bookshop.storefront.moderate')->whereNumber('vendor');
        Route::get('storefronts/{vendor}/preview', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'previewStorefront'])->name('admin.bookshop.storefront.preview');
        // B6: payouts, commission invoices, the tax report.
        Route::post('payouts/{payout}/decide', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'decidePayout'])->name('admin.bookshop.payouts.decide')->whereNumber('payout');
        Route::post('commission-invoices/issue', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'issueInvoices'])->name('admin.bookshop.invoices.issue');
        Route::get('commission-invoices/{invoice}', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'invoice'])->name('admin.bookshop.invoices.show')->whereNumber('invoice');
        Route::get('money/{what}/export', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'exportMoney'])->name('admin.bookshop.money.export')->where('what', 'payouts|tax-report|balances');
        // B7: review moderation and the shop home's merchandising.
        Route::post('reviews/{review}/moderate', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'moderateReview'])->name('admin.bookshop.reviews.moderate')->whereNumber('review');
        Route::post('questions/{question}/moderate', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'moderateQuestion'])->name('admin.bookshop.questions.moderate')->whereNumber('question');
        Route::post('home', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'saveHomeFeature'])->name('admin.bookshop.home.store');
        Route::post('home/{feature}', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'saveHomeFeature'])->name('admin.bookshop.home.update')->whereNumber('feature');
        Route::delete('home/{feature}', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'removeHomeFeature'])->name('admin.bookshop.home.destroy')->whereNumber('feature');
        Route::post('home/{feature}/move', [\App\Domains\Bookshop\Http\Controllers\AdminBookshopController::class, 'moveHomeFeature'])->name('admin.bookshop.home.move')->whereNumber('feature');
    });

    // BOOKSHOP_PLAN B1a: the vendor portal. `auth` only on the route: the
    // gate is the membership (VendorScope), checked in every method.
    Route::prefix('vendor')->middleware(['auth'])->group(function () {
        Route::get('/', [\App\Domains\Bookshop\Http\Controllers\VendorPortalController::class, 'index'])->name('vendor.index');
        // B9a: "Open a shop" — anyone signed in may apply.
        Route::get('apply', [\App\Domains\Bookshop\Http\Controllers\VendorApplyController::class, 'index'])->name('vendor.apply');
        Route::post('apply', [\App\Domains\Bookshop\Http\Controllers\VendorApplyController::class, 'store'])->name('vendor.apply.store')->middleware('throttle:5,60,vendor-apply');
        // COMMERCE_PARITY_PLAN P2: the owner's ID card, front and back.
        Route::post('identity', [\App\Domains\Bookshop\Http\Controllers\VendorPortalController::class, 'identity'])->name('vendor.identity')->middleware('throttle:10,60,vendor-identity');
        Route::post('agreement', [\App\Domains\Bookshop\Http\Controllers\VendorPortalController::class, 'acceptAgreement'])->name('vendor.agreement');
        Route::post('switch', [\App\Domains\Bookshop\Http\Controllers\VendorPortalController::class, 'switchVendor'])->name('vendor.switch');
        Route::post('members', [\App\Domains\Bookshop\Http\Controllers\VendorPortalController::class, 'addMember'])->name('vendor.members.store');
        Route::get('products/export', [\App\Domains\Bookshop\Http\Controllers\VendorPortalController::class, 'exportProducts'])->name('vendor.products.export');
        Route::post('products', [\App\Domains\Bookshop\Http\Controllers\VendorProductController::class, 'store'])->name('vendor.products.store');
        Route::post('products/{product}', [\App\Domains\Bookshop\Http\Controllers\VendorProductController::class, 'update'])->name('vendor.products.update')->whereNumber('product');
        // B8: duplicate a product, act on a selection, the stock page and the product sheet.
        Route::post('products/{product}/duplicate', [\App\Domains\Bookshop\Http\Controllers\VendorProductController::class, 'duplicate'])->name('vendor.products.duplicate')->whereNumber('product');
        Route::post('products/bulk', [\App\Domains\Bookshop\Http\Controllers\VendorProductController::class, 'bulk'])->name('vendor.products.bulk');
        // PP7b: a shop approved to print keeps its own print desk.
        Route::get('print', [\App\Domains\Bookshop\Http\Controllers\VendorPrintController::class, 'index'])->name('vendor.print.index');
        Route::get('print/export', [\App\Domains\Bookshop\Http\Controllers\VendorPrintController::class, 'export'])->name('vendor.print.export');
        Route::post('print/papers/{paper?}', [\App\Domains\Bookshop\Http\Controllers\VendorPrintController::class, 'paper'])->name('vendor.print.paper')->whereNumber('paper');
        Route::post('print/finishing/{finishing?}', [\App\Domains\Bookshop\Http\Controllers\VendorPrintController::class, 'finishing'])->name('vendor.print.finishing')->whereNumber('finishing');
        Route::post('print/jobs/{job}/{step}', [\App\Domains\Bookshop\Http\Controllers\VendorPrintController::class, 'step'])->name('vendor.print.jobs.step')->whereNumber('job')->whereIn('step', ['start', 'finish', 'reprint', 'problem']);
        Route::get('print/jobs/{job}/file', [\App\Domains\Bookshop\Http\Controllers\VendorPrintController::class, 'file'])->name('vendor.print.jobs.file')->whereNumber('job');
        Route::get('stock', [\App\Domains\Bookshop\Http\Controllers\VendorStockController::class, 'index'])->name('vendor.stock.index');
        Route::post('stock/adjust', [\App\Domains\Bookshop\Http\Controllers\VendorStockController::class, 'adjust'])->name('vendor.stock.adjust');
        Route::post('stock/import', [\App\Domains\Bookshop\Http\Controllers\VendorStockController::class, 'preview'])->name('vendor.stock.import');
        Route::post('stock/import/{token}', [\App\Domains\Bookshop\Http\Controllers\VendorStockController::class, 'apply'])->name('vendor.stock.import.apply')->where('token', '[A-Za-z0-9]{32}');
        Route::get('stock/template', [\App\Domains\Bookshop\Http\Controllers\VendorStockController::class, 'template'])->name('vendor.stock.template');
        Route::get('stock/movements/export', [\App\Domains\Bookshop\Http\Controllers\VendorStockController::class, 'exportMovements'])->name('vendor.stock.movements.export');
        Route::get('stock/low/export', [\App\Domains\Bookshop\Http\Controllers\VendorStockController::class, 'exportLowStock'])->name('vendor.stock.low.export');
        Route::post('notices', [\App\Domains\Bookshop\Http\Controllers\VendorPortalController::class, 'saveNotices'])->name('vendor.notices.save');
        // B9e: the shop's funnel.
        Route::get('insights', [\App\Domains\Bookshop\Http\Controllers\VendorInsightsController::class, 'index'])->name('vendor.insights.index');
        Route::get('insights/export', [\App\Domains\Bookshop\Http\Controllers\VendorInsightsController::class, 'export'])->name('vendor.insights.export');
        // B9d: bulk quotes for schools — price a request or decline it.
        Route::get('quotes', [\App\Domains\Bookshop\Http\Controllers\VendorQuotesController::class, 'index'])->name('vendor.quotes.index');
        Route::get('quotes/export', [\App\Domains\Bookshop\Http\Controllers\VendorQuotesController::class, 'export'])->name('vendor.quotes.export');
        Route::post('quotes/{quote}', [\App\Domains\Bookshop\Http\Controllers\VendorQuotesController::class, 'quote'])->name('vendor.quotes.quote')->whereNumber('quote');
        Route::post('quotes/{quote}/decline', [\App\Domains\Bookshop\Http\Controllers\VendorQuotesController::class, 'decline'])->name('vendor.quotes.decline')->whereNumber('quote');
        // B9c: the shop's newsletter list.
        Route::get('newsletter/export', [\App\Domains\Bookshop\Http\Controllers\VendorPortalController::class, 'exportSubscribers'])->name('vendor.newsletter.export');
        Route::post('product-images/{image}', [\App\Domains\Bookshop\Http\Controllers\VendorProductController::class, 'arrangeImage'])->name('vendor.product-images.arrange')->whereNumber('image');
        // B2: the owner's delivery methods.
        Route::post('delivery-methods', [\App\Domains\Bookshop\Http\Controllers\VendorPortalController::class, 'saveDeliveryMethods'])->name('vendor.delivery-methods.save');
        Route::post('delivery-methods/template', [\App\Domains\Bookshop\Http\Controllers\VendorPortalController::class, 'useDeliveryTemplate'])->name('vendor.delivery-methods.template');
        // B3: returns and holiday mode; the order queue.
        Route::post('settings', [\App\Domains\Bookshop\Http\Controllers\VendorPortalController::class, 'saveShopSettings'])->name('vendor.settings.save');
        // B9f: the shop's own domain.
        Route::post('host', [\App\Domains\Bookshop\Http\Controllers\VendorPortalController::class, 'saveHost'])->name('vendor.host.save');
        Route::get('orders', [\App\Domains\Bookshop\Http\Controllers\VendorOrderController::class, 'index'])->name('vendor.orders.index');
        Route::get('orders/export', [\App\Domains\Bookshop\Http\Controllers\VendorOrderController::class, 'export'])->name('vendor.orders.export');
        Route::get('orders/lines/export', [\App\Domains\Bookshop\Http\Controllers\VendorOrderController::class, 'exportLines'])->name('vendor.orders.lines.export');
        Route::get('orders/{order}/print', [\App\Domains\Bookshop\Http\Controllers\VendorOrderController::class, 'print'])->name('vendor.orders.print')->whereNumber('order');
        Route::post('orders/{order}/advance', [\App\Domains\Bookshop\Http\Controllers\VendorOrderController::class, 'advance'])->name('vendor.orders.advance')->whereNumber('order');
        Route::post('orders/{order}/cancel', [\App\Domains\Bookshop\Http\Controllers\VendorOrderController::class, 'cancel'])->name('vendor.orders.cancel')->whereNumber('order');
        Route::post('orders/{order}/message', [\App\Domains\Bookshop\Http\Controllers\VendorOrderController::class, 'message'])->name('vendor.orders.message')->whereNumber('order');
        Route::post('returns/{return}/decide', [\App\Domains\Bookshop\Http\Controllers\VendorOrderController::class, 'decideReturn'])->name('vendor.returns.decide')->whereNumber('return');
        Route::post('slips/{slip}/decide', [\App\Domains\Bookshop\Http\Controllers\VendorOrderController::class, 'decideSlip'])->name('vendor.slips.decide')->whereNumber('slip');
        Route::get('slips/{slip}', [\App\Domains\Bookshop\Http\Controllers\VendorOrderController::class, 'slip'])->name('vendor.slips.show')->whereNumber('slip');
        // B4: the storefront designer.
        Route::get('storefront', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'index'])->name('vendor.storefront.index');
        Route::get('storefront/preview', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'preview'])->name('vendor.storefront.preview');
        Route::post('storefront/draft', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'saveDraft'])->name('vendor.storefront.draft');
        Route::post('storefront/publish', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'publish'])->name('vendor.storefront.publish');
        // B10d: the theme gallery — apply a look, offer the shop's own.
        Route::post('storefront/themes/{theme}/apply', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'applyTheme'])->name('vendor.storefront.theme.apply')->whereNumber('theme');
        Route::post('storefront/themes/offer', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'offerTheme'])->name('vendor.storefront.theme.offer')->middleware('throttle:5,60,storefront-theme-offer');
        // B10c: the shop's own CSS, approved by the office.
        Route::post('storefront/css', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'saveCss'])->name('vendor.storefront.css')->middleware('throttle:20,1,storefront-css');
        Route::post('storefront/css/remove', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'removeCss'])->name('vendor.storefront.css.remove');
        Route::post('storefront/versions/{version}/roll-back', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'rollBack'])->name('vendor.storefront.roll-back')->whereNumber('version');
        // B5: sections, the menu and SEO; pages; collections; the image library.
        Route::get('storefront/sections', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'sections'])->name('vendor.storefront.sections');
        Route::post('storefront/sections', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'saveSections'])->name('vendor.storefront.sections.save');
        Route::post('storefront/pages', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'storePage'])->name('vendor.storefront.pages.store');
        Route::post('storefront/pages/{page}', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'updatePage'])->name('vendor.storefront.pages.update')->whereNumber('page');
        Route::delete('storefront/pages/{page}', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'destroyPage'])->name('vendor.storefront.pages.destroy')->whereNumber('page');
        Route::post('storefront/pages/{page}/sections', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'savePageSections'])->name('vendor.storefront.pages.sections')->whereNumber('page');
        Route::get('storefront/pages/{page}/preview', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'previewPage'])->name('vendor.storefront.pages.preview')->whereNumber('page');
        Route::post('storefront/collections', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'saveCollection'])->name('vendor.storefront.collections.store');
        Route::post('storefront/collections/{collection}', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'saveCollection'])->name('vendor.storefront.collections.update')->whereNumber('collection');
        Route::delete('storefront/collections/{collection}', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'destroyCollection'])->name('vendor.storefront.collections.destroy')->whereNumber('collection');
        Route::post('storefront/images', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'uploadImages'])->name('vendor.storefront.images.upload');
        Route::post('storefront/images/{image}', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'updateImage'])->name('vendor.storefront.images.update')->whereNumber('image');
        Route::delete('storefront/images/{image}', [\App\Domains\Bookshop\Http\Controllers\VendorStorefrontController::class, 'destroyImage'])->name('vendor.storefront.images.destroy')->whereNumber('image');
        // B6: the shop's money.
        Route::get('money', [\App\Domains\Bookshop\Http\Controllers\VendorMoneyController::class, 'index'])->name('vendor.money.index');
        Route::get('money/earnings/export', [\App\Domains\Bookshop\Http\Controllers\VendorMoneyController::class, 'exportEarnings'])->name('vendor.money.earnings.export');
        Route::get('money/statements/export', [\App\Domains\Bookshop\Http\Controllers\VendorMoneyController::class, 'exportStatements'])->name('vendor.money.statements.export');
        Route::get('money/invoices/{invoice}', [\App\Domains\Bookshop\Http\Controllers\VendorMoneyController::class, 'invoice'])->name('vendor.money.invoices.show')->whereNumber('invoice');
        Route::post('money/bank-details', [\App\Domains\Bookshop\Http\Controllers\VendorMoneyController::class, 'saveBankDetails'])->name('vendor.money.bank-details');
        Route::post('money/payout-request', [\App\Domains\Bookshop\Http\Controllers\VendorMoneyController::class, 'requestPayout'])->name('vendor.money.payout-request');
        // B7: reviews and the shop's own discount codes.
        Route::get('reviews', [\App\Domains\Bookshop\Http\Controllers\VendorReviewController::class, 'index'])->name('vendor.reviews.index');
        Route::get('reviews/export', [\App\Domains\Bookshop\Http\Controllers\VendorReviewController::class, 'export'])->name('vendor.reviews.export');
        Route::post('reviews/{review}/reply', [\App\Domains\Bookshop\Http\Controllers\VendorReviewController::class, 'reply'])->name('vendor.reviews.reply')->whereNumber('review');
        // §5le: product questions, answered on the reviews page.
        Route::post('questions/{question}/answer', [\App\Domains\Bookshop\Http\Controllers\VendorReviewController::class, 'answer'])->name('vendor.questions.answer')->whereNumber('question');
        Route::get('questions/export', [\App\Domains\Bookshop\Http\Controllers\VendorReviewController::class, 'exportQuestions'])->name('vendor.questions.export');
        Route::post('discount-codes', [\App\Domains\Bookshop\Http\Controllers\VendorPortalController::class, 'saveDiscountCode'])->name('vendor.discount-codes.store');
        Route::post('discount-codes/{code}', [\App\Domains\Bookshop\Http\Controllers\VendorPortalController::class, 'saveDiscountCode'])->name('vendor.discount-codes.update')->whereNumber('code');
        Route::post('discount-codes/{code}/status', [\App\Domains\Bookshop\Http\Controllers\VendorPortalController::class, 'setDiscountCodeStatus'])->name('vendor.discount-codes.status')->whereNumber('code');
    });

    // L7 reviewer portal (§12.2) — own assignments only, enforced in actions.
    Route::prefix('review')->middleware(['auth'])->group(function () {
        Route::get('/', [\App\Domains\Library\Http\Controllers\ReviewerPortalController::class, 'index'])->name('review.index');
        Route::post('{assignment}', [\App\Domains\Library\Http\Controllers\ReviewerPortalController::class, 'store'])->name('review.store')->whereNumber('assignment');
        // R3b: the conflict-of-interest declaration, before the text is shown.
        Route::post('{assignment}/declare', [\App\Domains\Library\Http\Controllers\ReviewerPortalController::class, 'declare'])->name('review.declare')->whereNumber('assignment');
    });

    // Prayer times and their broadcasts are website content (ADR-040 slice 2).
    Route::prefix('admin/prayer-times')->middleware(['role:super_admin', 'can:prayer.manage'])->group(function () {
        Route::get('islands/export', [AdminPrayerIslandController::class, 'export'])->name('admin.prayer-times.islands.export');
        Route::get('islands', [AdminPrayerIslandController::class, 'index'])->name('admin.prayer-times.islands');
        Route::get('import', [AdminPrayerImportController::class, 'index'])->name('admin.prayer-times.import');
        Route::post('import', [AdminPrayerImportController::class, 'store'])->name('admin.prayer-times.import.store');
        Route::get('groups/export', [AdminPrayerGroupController::class, 'export'])->name('admin.prayer-times.groups.export');
        Route::get('groups', [AdminPrayerGroupController::class, 'index'])->name('admin.prayer-times.groups.index');
        Route::get('groups/create', [AdminPrayerGroupController::class, 'create'])->name('admin.prayer-times.groups.create');
        Route::post('groups', [AdminPrayerGroupController::class, 'store'])->name('admin.prayer-times.groups.store');
        Route::get('groups/{group}/edit', [AdminPrayerGroupController::class, 'edit'])->name('admin.prayer-times.groups.edit')->whereNumber('group');
        Route::put('groups/{group}', [AdminPrayerGroupController::class, 'update'])->name('admin.prayer-times.groups.update')->whereNumber('group');
        Route::get('broadcasts/export', [AdminPrayerBroadcastController::class, 'export'])->name('admin.prayer-times.broadcasts.export');
        Route::get('broadcasts/create', [AdminPrayerBroadcastController::class, 'create'])->name('admin.prayer-times.broadcasts.create');
        Route::get('broadcasts', [AdminPrayerBroadcastController::class, 'index'])->name('admin.prayer-times.broadcasts.index');
        Route::post('broadcasts', [AdminPrayerBroadcastController::class, 'store'])->name('admin.prayer-times.broadcasts.store');
        Route::get('broadcasts/{broadcast}/edit', [AdminPrayerBroadcastController::class, 'edit'])->name('admin.prayer-times.broadcasts.edit')->whereNumber('broadcast');
        Route::put('broadcasts/{broadcast}', [AdminPrayerBroadcastController::class, 'update'])->name('admin.prayer-times.broadcasts.update')->whereNumber('broadcast');
        Route::post('broadcasts/{broadcast}/preview', [AdminPrayerBroadcastController::class, 'preview'])->name('admin.prayer-times.broadcasts.preview')->whereNumber('broadcast');
        Route::post('broadcasts/{broadcast}/confirm', [AdminPrayerBroadcastController::class, 'confirm'])->name('admin.prayer-times.broadcasts.confirm')->whereNumber('broadcast');
    });

    Route::prefix('people')->middleware(['role:super_admin|admin|headmaster|supervisor'])->group(function () {
        Route::get('students/export', [StudentDirectoryController::class, 'export'])->name('people.students.export');
        Route::get('students', [StudentDirectoryController::class, 'index'])->name('people.students.index');
        Route::post('students', [StudentDirectoryController::class, 'store'])->name('people.students.store');
        Route::get('students/{student}', [StudentDirectoryController::class, 'show'])->name('people.students.show');
        Route::put('students/{student}', [StudentDirectoryController::class, 'update'])->name('people.students.update');
        Route::put('students/{student}/custom-fields', [StudentDirectoryController::class, 'updateCustomFields'])->name('people.students.custom-fields.update');
        Route::post('students/{student}/guardians', [StudentDirectoryController::class, 'attachGuardian'])->name('people.students.guardians.attach');
        Route::delete('students/{student}/guardians/{guardian}', [StudentDirectoryController::class, 'detachGuardian'])->name('people.students.guardians.detach');
        // SPEC §9's consent status, verification status, `verified_at` and
        // notes — four of the nine fields the pivot "must support" that nothing
        // could write, so every link read `unknown` / `unverified` from the day
        // it was created.
        Route::put('students/{student}/guardians/{guardian}', [StudentDirectoryController::class, 'updateGuardianPolicy'])->name('people.students.guardians.policy');
        // Emergency contacts: the table shipped in August and nothing has ever
        // written to it or read it.
        Route::post('students/{student}/emergency-contacts', [StudentDirectoryController::class, 'storeEmergencyContact'])->name('people.students.emergency-contacts.store');
        Route::put('students/{student}/emergency-contacts/{contact}', [StudentDirectoryController::class, 'updateEmergencyContact'])->name('people.students.emergency-contacts.update')->whereNumber('contact');
        Route::delete('students/{student}/emergency-contacts/{contact}', [StudentDirectoryController::class, 'destroyEmergencyContact'])->name('people.students.emergency-contacts.destroy')->whereNumber('contact');
        Route::post('students/{student}/consents', [StudentConsentController::class, 'store'])->name('people.students.consents.store');

        Route::get('staff', [StaffDirectoryController::class, 'index'])->name('people.staff.index');
        Route::get('staff/export', [StaffDirectoryController::class, 'export'])->name('people.staff.export');
        Route::post('staff', [StaffDirectoryController::class, 'store'])->name('people.staff.store');
        Route::get('staff/{staffProfile}', [StaffDirectoryController::class, 'show'])->name('people.staff.show');
        Route::put('staff/{staffProfile}', [StaffDirectoryController::class, 'update'])->name('people.staff.update');
        Route::put('staff/{staffProfile}/custom-fields', [StaffDirectoryController::class, 'updateCustomFields'])->name('people.staff.custom-fields.update');
        Route::post('staff/{staffProfile}/qualifications', [StaffDirectoryController::class, 'storeQualification'])->name('people.staff.qualifications.store');
        Route::delete('staff/{staffProfile}/qualifications/{qualification}', [StaffDirectoryController::class, 'destroyQualification'])->name('people.staff.qualifications.destroy');

        Route::get('custom-fields/admission-preview', [CustomFieldDefinitionController::class, 'admissionPreview'])->name('people.custom-fields.admission-preview');
        Route::get('custom-fields', [CustomFieldDefinitionController::class, 'index'])->name('people.custom-fields.index');
        Route::post('custom-fields', [CustomFieldDefinitionController::class, 'store'])->name('people.custom-fields.store');
        Route::put('custom-fields/{definition}', [CustomFieldDefinitionController::class, 'update'])->name('people.custom-fields.update');
        Route::delete('custom-fields/{definition}', [CustomFieldDefinitionController::class, 'destroy'])->name('people.custom-fields.destroy');
    });

    Route::prefix('academics')->middleware(['role:super_admin|admin|headmaster|supervisor'])->group(function () {
        Route::get('years/export', [AcademicYearController::class, 'export'])->name('academics.years.export');
        Route::get('years', [AcademicYearController::class, 'index'])->name('academics.years.index');
        Route::post('years', [AcademicYearController::class, 'store'])->name('academics.years.store');
        Route::post('years/{academicYear}/terms', [AcademicYearController::class, 'storeTerm'])->name('academics.years.terms.store');
        Route::post('years/{academicYear}/terms/{term}/close', [AcademicYearController::class, 'closeTerm'])->name('academics.years.terms.close');
        Route::post('years/{academicYear}/activate', [AcademicYearController::class, 'activate'])->name('academics.years.activate');
        Route::post('years/{academicYear}/close', [AcademicYearController::class, 'close'])->name('academics.years.close');

        Route::get('classes/export', [ClassDirectoryController::class, 'export'])->name('academics.classes.export');
        Route::get('classes', [ClassDirectoryController::class, 'index'])->name('academics.classes.index');
        Route::post('classes', [ClassDirectoryController::class, 'store'])->name('academics.classes.store');
        Route::get('classes/{classRoom}', [ClassDirectoryController::class, 'show'])->name('academics.classes.show');
        Route::get('classes/{classRoom}/assessments/export', [ClassDirectoryController::class, 'exportAssessments'])->name('academics.classes.assessments.export');
        Route::put('classes/{classRoom}', [ClassDirectoryController::class, 'update'])->name('academics.classes.update');
        Route::post('classes/{classRoom}/assign', [ClassDirectoryController::class, 'assign'])->name('academics.classes.assign');

        Route::get('rooms/export', [RoomDirectoryController::class, 'export'])->name('academics.rooms.export');
        Route::get('rooms', [RoomDirectoryController::class, 'index'])->name('academics.rooms.index');
        Route::post('rooms', [RoomDirectoryController::class, 'store'])->name('academics.rooms.store');
        Route::put('rooms/{room}', [RoomDirectoryController::class, 'update'])->name('academics.rooms.update');

        Route::get('periods/export', [PeriodDirectoryController::class, 'export'])->name('academics.periods.export');
        Route::get('periods', [PeriodDirectoryController::class, 'index'])->name('academics.periods.index');
        Route::post('periods', [PeriodDirectoryController::class, 'store'])->name('academics.periods.store');
        Route::put('periods/{period}', [PeriodDirectoryController::class, 'update'])->name('academics.periods.update');

        Route::get('bookings/export', [RoomBookingController::class, 'export'])->name('academics.bookings.export');
        Route::get('bookings', [RoomBookingController::class, 'index'])->name('academics.bookings.index');
        Route::post('bookings', [RoomBookingController::class, 'store'])->name('academics.bookings.store');
        Route::put('bookings/{roomBooking}', [RoomBookingController::class, 'update'])->name('academics.bookings.update');
        Route::delete('bookings/{roomBooking}', [RoomBookingController::class, 'destroy'])->name('academics.bookings.destroy');

        Route::get('meetings/export', [MeetingSlotController::class, 'export'])->name('academics.meetings.export');
        Route::get('meetings', [MeetingSlotController::class, 'index'])->name('academics.meetings.index');
        Route::post('meetings', [MeetingSlotController::class, 'store'])->name('academics.meetings.store');
        Route::put('meetings/{meetingSlot}', [MeetingSlotController::class, 'update'])->name('academics.meetings.update');
        Route::delete('meetings/{meetingSlot}', [MeetingSlotController::class, 'destroy'])->name('academics.meetings.destroy');

        Route::get('calendar/export', [CalendarDayController::class, 'export'])->name('academics.calendar.export');
        Route::get('calendar', [CalendarDayController::class, 'index'])->name('academics.calendar.index');
        Route::post('calendar', [CalendarDayController::class, 'store'])->name('academics.calendar.store');
        Route::put('calendar/{calendarDay}', [CalendarDayController::class, 'update'])->name('academics.calendar.update');
        Route::delete('calendar/{calendarDay}', [CalendarDayController::class, 'destroy'])->name('academics.calendar.destroy');

        Route::get('events/export', [EventAdminController::class, 'export'])->name('academics.events.export');
        Route::get('events', [EventAdminController::class, 'index'])->name('academics.events.index');
        Route::post('events', [EventAdminController::class, 'store'])->name('academics.events.store');
        Route::get('events/{event}', [EventAdminController::class, 'show'])->name('academics.events.show')->whereNumber('event');
        Route::put('events/{event}', [EventAdminController::class, 'update'])->name('academics.events.update')->whereNumber('event');
        Route::post('events/{event}/register', [EventAdminController::class, 'register'])->name('academics.events.register')->whereNumber('event');
        Route::post('events/{event}/second-round', [EventAdminController::class, 'secondRound'])->name('academics.events.second-round')->whereNumber('event');
        Route::post('events/{event}/registrations/{registration}/confirm', [EventAdminController::class, 'confirm'])->name('academics.events.confirm')->whereNumber('event')->whereNumber('registration');
        Route::get('events/{event}/registrations/export', [EventAdminController::class, 'exportRegistrations'])->name('academics.events.registrations.export')->whereNumber('event');

        // E8 student pick-up — the office console. Releasing a child, so every
        // gate lives in the Actions rather than here.
        Route::get('pickup/export', [PickupConsoleController::class, 'export'])->name('academics.pickup.export');
        Route::get('pickup', [PickupConsoleController::class, 'index'])->name('academics.pickup.index');
        Route::post('pickup/open', [PickupConsoleController::class, 'open'])->name('academics.pickup.open');
        Route::post('pickup/close', [PickupConsoleController::class, 'close'])->name('academics.pickup.close');
        Route::post('pickup/{notice}/send', [PickupConsoleController::class, 'send'])->name('academics.pickup.send')->whereNumber('notice');
        Route::post('pickup/{notice}/cancel', [PickupConsoleController::class, 'cancel'])->name('academics.pickup.cancel')->whereNumber('notice');

        // E10d the school's attendance policy — read since August, never
        // writable until now.
        Route::get('attendance-policy', [AttendancePolicyController::class, 'index'])->name('academics.attendance-policy.index');
        Route::put('attendance-policy', [AttendancePolicyController::class, 'update'])->name('academics.attendance-policy.update');

        // E10c absence reasons the school defines for itself.
        Route::get('absence-types', [AbsenceTypeController::class, 'index'])->name('academics.absence-types.index');
        Route::post('absence-types', [AbsenceTypeController::class, 'store'])->name('academics.absence-types.store');
        Route::put('absence-types/{absenceType}', [AbsenceTypeController::class, 'update'])->name('academics.absence-types.update')->whereNumber('absenceType');

        // E18 gate arrivals and departures. Search-driven: somebody at a gate
        // deals with one child at a time.
        Route::get('gate', [GateMovementController::class, 'index'])->name('academics.gate.index');
        Route::post('gate/record', [GateMovementController::class, 'record'])->name('academics.gate.record');
        Route::post('gate/{movement}/void', [GateMovementController::class, 'void'])->name('academics.gate.void')->whereNumber('movement');
        // E18 gate cards (owner decision 11): a printed QR per pupil, scanned by
        // a camera or a handheld scanner, or typed off the card.
        Route::post('gate/scan', [GateMovementController::class, 'scan'])->name('academics.gate.scan');
        Route::get('gate/cards', [\App\Domains\Academics\Http\Controllers\GateCardController::class, 'index'])->name('academics.gate.cards');
        Route::post('gate/cards/issue', [\App\Domains\Academics\Http\Controllers\GateCardController::class, 'issue'])->name('academics.gate.cards.issue');
        Route::post('gate/cards/{student}/reissue', [\App\Domains\Academics\Http\Controllers\GateCardController::class, 'reissue'])->name('academics.gate.cards.reissue')->whereNumber('student');
        Route::get('gate/cards/print', [\App\Domains\Academics\Http\Controllers\GateCardController::class, 'print'])->name('academics.gate.cards.print');
        Route::get('gate/cards/export', [\App\Domains\Academics\Http\Controllers\GateCardController::class, 'export'])->name('academics.gate.cards.export');

        // E21 student work showcase. Reassignment is a first-class verb, not
        // an edit form — wrong-parent is the documented failure mode.
        Route::get('work/export', [StudentWorkController::class, 'export'])->name('academics.work.export');
        Route::get('work', [StudentWorkController::class, 'index'])->name('academics.work.index');
        Route::post('work', [StudentWorkController::class, 'store'])->name('academics.work.store');
        Route::post('work/{work}/reassign', [StudentWorkController::class, 'reassign'])->name('academics.work.reassign')->whereNumber('work');
        Route::post('work/{work}/hide', [StudentWorkController::class, 'hide'])->name('academics.work.hide')->whereNumber('work');
        Route::post('work/{work}/restore', [StudentWorkController::class, 'restore'])->name('academics.work.restore')->whereNumber('work');
        Route::get('work/{work}/photo', [StudentWorkController::class, 'photo'])->name('academics.work.photo')->whereNumber('work');

        // E17 clubs. A club is a course (course_type='club'); these routes are
        // a roster screen over the engine, not a second enrolment system.
        Route::get('clubs', [ClubController::class, 'index'])->name('academics.clubs.index');
        Route::get('clubs/{club}', [ClubController::class, 'show'])->name('academics.clubs.show')->whereNumber('club');
        Route::get('clubs/{club}/attendance-sheet', [ClubController::class, 'attendanceSheet'])->name('academics.clubs.attendance-sheet')->whereNumber('club');
        Route::get('clubs/{club}/export', [ClubController::class, 'export'])->name('academics.clubs.export')->whereNumber('club');
        Route::post('clubs/{club}/members', [ClubController::class, 'addMember'])->name('academics.clubs.members.add')->whereNumber('club');
        Route::delete('clubs/{club}/members/{enrollment}', [ClubController::class, 'removeMember'])->name('academics.clubs.members.remove')->whereNumber('club')->whereNumber('enrollment');

        // E15 lost and found. Any member of staff in this group may log an
        // item and hand one back — see SaveFoundItemAction on why editing is
        // not restricted to the finder.
        Route::get('found-items/export', [FoundItemController::class, 'export'])->name('academics.found-items.export');
        Route::get('found-items', [FoundItemController::class, 'index'])->name('academics.found-items.index');
        Route::post('found-items', [FoundItemController::class, 'store'])->name('academics.found-items.store');
        Route::post('found-items/{foundItem}', [FoundItemController::class, 'update'])->name('academics.found-items.update')->whereNumber('foundItem');
        Route::post('found-items/{foundItem}/return', [FoundItemController::class, 'return'])->name('academics.found-items.return')->whereNumber('foundItem');
        Route::get('found-items/{foundItem}/photo', [FoundItemController::class, 'photo'])->name('academics.found-items.photo')->whereNumber('foundItem');

        Route::get('timetable/export', [TimetableBuilderController::class, 'export'])->name('academics.timetable.export');
        Route::get('timetable', [TimetableBuilderController::class, 'index'])->name('academics.timetable.index');
        Route::post('timetable', [TimetableBuilderController::class, 'store'])->name('academics.timetable.store');
        Route::post('timetable/preview', [TimetableBuilderController::class, 'preview'])->name('academics.timetable.preview');
        Route::post('timetable/copy-from-class', [TimetableBuilderController::class, 'copyFromClass'])->name('academics.timetable.copy-from-class');
        Route::post('timetable/copy-week', [TimetableBuilderController::class, 'copyWeek'])->name('academics.timetable.copy-week');
        Route::put('timetable/{timetable}', [TimetableBuilderController::class, 'update'])->name('academics.timetable.update');
        Route::delete('timetable/{timetable}', [TimetableBuilderController::class, 'destroy'])->name('academics.timetable.destroy');

        Route::get('promotion', [PromotionController::class, 'create'])->name('academics.promotion.create');
        Route::post('promotion/dry-run', [PromotionController::class, 'dryRun'])->name('academics.promotion.dry-run');
        Route::post('promotion', [PromotionController::class, 'commit'])->name('academics.promotion.commit');
    });

    Route::prefix('exams')->middleware(['role:super_admin|admin|headmaster|supervisor'])->group(function () {
        Route::get('scales/export', [GradeScaleController::class, 'export'])->name('exams.scales.export');
        Route::get('scales', [GradeScaleController::class, 'index'])->name('exams.scales.index');
        Route::post('scales', [GradeScaleController::class, 'store'])->name('exams.scales.store');
        Route::put('scales/{gradeScale}', [GradeScaleController::class, 'update'])->name('exams.scales.update');

        Route::get('types/export', [ExamTypeController::class, 'export'])->name('exams.types.export');
        Route::get('types', [ExamTypeController::class, 'index'])->name('exams.types.index');
        Route::post('types', [ExamTypeController::class, 'store'])->name('exams.types.store');
        Route::put('types/{examType}', [ExamTypeController::class, 'update'])->name('exams.types.update');

        Route::get('weights/export', [WeightSchemeController::class, 'export'])->name('exams.weights.export');
        Route::get('weights', [WeightSchemeController::class, 'index'])->name('exams.weights.index');
        Route::post('weights', [WeightSchemeController::class, 'store'])->name('exams.weights.store');
        Route::put('weights/{weightScheme}', [WeightSchemeController::class, 'update'])->name('exams.weights.update');

        Route::get('schedule/export', [ExamController::class, 'export'])->name('exams.export');
        Route::get('schedule', [ExamController::class, 'index'])->name('exams.index');
        Route::post('schedule', [ExamController::class, 'store'])->name('exams.store');
        Route::post('schedule/bulk', [ExamController::class, 'bulk'])->name('exams.bulk');
        Route::put('schedule/{exam}', [ExamController::class, 'update'])->name('exams.update');
        Route::post('schedule/{exam}/transition', [ExamController::class, 'transition'])->name('exams.transition');

        Route::get('competencies/export', [CompetencyController::class, 'export'])->name('exams.competencies.export');
        Route::get('competencies', [CompetencyController::class, 'index'])->name('exams.competencies.index');
        Route::post('competencies', [CompetencyController::class, 'store'])->name('exams.competencies.store');

        Route::get('standards/export', [StandardController::class, 'export'])->name('exams.standards.export');
        Route::get('standards', [StandardController::class, 'index'])->name('exams.standards.index');
        Route::post('standards', [StandardController::class, 'store'])->name('exams.standards.store');
        Route::post('standards/tag', [StandardController::class, 'tag'])->name('exams.standards.tag');

        Route::get('report-templates/export', [ReportCardTemplateController::class, 'export'])->name('exams.report-templates.export');
        Route::get('report-templates', [ReportCardTemplateController::class, 'index'])->name('exams.report-templates.index');
        Route::post('report-templates', [ReportCardTemplateController::class, 'store'])->name('exams.report-templates.store');
        Route::put('report-templates/{reportCardTemplate}', [ReportCardTemplateController::class, 'update'])->name('exams.report-templates.update');

        Route::get('report-cards/export', [ReportCardController::class, 'export'])->name('exams.report-cards.export');
        Route::get('report-cards', [ReportCardController::class, 'index'])->name('exams.report-cards.index');
        Route::post('report-cards/generate', [ReportCardController::class, 'generate'])->name('exams.report-cards.generate');
        Route::post('report-cards/publish', [ReportCardController::class, 'publish'])->name('exams.report-cards.publish');
        Route::post('report-cards/comment', [ReportCardController::class, 'comment'])->name('exams.report-cards.comment');
        Route::get('report-cards/{reportCard}/download', [ReportCardController::class, 'download'])->name('exams.report-cards.download');
        Route::get('transcript', [ReportCardController::class, 'transcript'])->name('exams.transcript');

        Route::get('awards/export', [AwardController::class, 'export'])->name('exams.awards.export');
        Route::get('awards', [AwardController::class, 'index'])->name('exams.awards.index');
        Route::post('awards', [AwardController::class, 'store'])->name('exams.awards.store');
        Route::post('awards/issue', [AwardController::class, 'issue'])->name('exams.awards.issue');
        Route::get('awards/id-card', [AwardController::class, 'idCard'])->name('exams.awards.id-card');
        Route::get('awards/transfer', [AwardController::class, 'transfer'])->name('exams.awards.transfer');
        Route::get('awards/issued/{studentAward}/download', [AwardController::class, 'download'])->name('exams.awards.download')->whereNumber('studentAward');
    });

    Route::prefix('finance')->middleware(['role:super_admin|admin|headmaster'])->group(function () {
        Route::get('fee-items/export', [FeeItemController::class, 'export'])->name('finance.fee-items.export');
        Route::get('fee-items', [FeeItemController::class, 'index'])->name('finance.fee-items.index');
        Route::post('fee-items', [FeeItemController::class, 'store'])->name('finance.fee-items.store');
        Route::put('fee-items/{feeItem}', [FeeItemController::class, 'update'])->name('finance.fee-items.update');
        Route::get('fee-structures/export', [FeeStructureController::class, 'export'])->name('finance.fee-structures.export');
        Route::post('fee-structures/copy-last-year', [FeeStructureController::class, 'copyLastYear'])->name('finance.fee-structures.copy-last-year');
        Route::get('fee-structures', [FeeStructureController::class, 'index'])->name('finance.fee-structures.index');
        Route::post('fee-structures', [FeeStructureController::class, 'store'])->name('finance.fee-structures.store');
        Route::put('fee-structures/{feeStructure}', [FeeStructureController::class, 'update'])->name('finance.fee-structures.update');
        Route::get('invoices/export', [InvoiceController::class, 'export'])->name('finance.invoices.export');
        Route::post('invoices/generate', [InvoiceController::class, 'generate'])->name('finance.invoices.generate');
        Route::post('invoices/issue', [InvoiceController::class, 'issue'])->name('finance.invoices.issue');
        Route::get('invoices', [InvoiceController::class, 'index'])->name('finance.invoices.index');
        Route::get('arrears/export', [ArrearsController::class, 'export'])->name('finance.arrears.export');
        Route::get('arrears', [ArrearsController::class, 'index'])->name('finance.arrears.index');
        Route::get('payment-plans/export', [PaymentPlanController::class, 'export'])->name('finance.payment-plans.export');
        Route::get('payment-plans', [PaymentPlanController::class, 'index'])->name('finance.payment-plans.index');
        Route::post('payment-plans', [PaymentPlanController::class, 'store'])->name('finance.payment-plans.store');
        Route::get('adjustments/export', [FeeAdjustmentController::class, 'export'])->name('finance.adjustments.export');
        Route::get('adjustments', [FeeAdjustmentController::class, 'index'])->name('finance.adjustments.index');
        Route::post('adjustments', [FeeAdjustmentController::class, 'store'])->name('finance.adjustments.store');
        Route::get('receipts/manual', [ManualReceiptController::class, 'index'])->name('finance.receipts.manual');
        Route::post('receipts/manual', [ManualReceiptController::class, 'store'])->name('finance.receipts.store');
        Route::get('collections/export', [CollectionsController::class, 'export'])->name('finance.collections.export');
        Route::get('collections', [CollectionsController::class, 'index'])->name('finance.collections.index');
        Route::get('reconciliation/export', [ReconciliationController::class, 'export'])->name('finance.reconciliation.export');
        Route::get('reconciliation', [ReconciliationController::class, 'index'])->name('finance.reconciliation.index');
        Route::get('settings', [FinanceSettingsController::class, 'index'])->name('finance.settings.index');
        Route::put('settings', [FinanceSettingsController::class, 'update'])->name('finance.settings.update');
        // S4 backlog: bank-statement import. `confirm` writes a receipt, so the
        // controller demands `finance.record-manual-payment` on top of this
        // group's role — reading the bank's file and deciding the school has
        // been paid are not the same privilege.
        Route::get('bank-statements/export', [BankStatementController::class, 'export'])->name('finance.bank-statements.export');
        Route::get('bank-statements', [BankStatementController::class, 'index'])->name('finance.bank-statements.index');
        Route::post('bank-statements', [BankStatementController::class, 'store'])->name('finance.bank-statements.store');
        Route::post('bank-statements/lines/{line}/confirm', [BankStatementController::class, 'confirm'])->name('finance.bank-statements.confirm')->whereNumber('line');
        Route::post('bank-statements/lines/{line}/ignore', [BankStatementController::class, 'ignore'])->name('finance.bank-statements.ignore')->whereNumber('line');
    });

    // SPEC §8.4 "Dean / Supervisor" — "Review submitted courses · Approve
    // courses · Reject courses · Request changes · Review assessments · Review
    // course offerings where needed · View academic reports" — and §8.3
    // "Course Creator", which manages modules, lessons, content blocks,
    // activities, assessments, the question bank and glossary.
    //
    // Both were missing from this group, so §8.4's role answered **403 to every
    // one of its own duties** and §8.3's role did not exist at all. That also
    // left #316's §35 approve/reject control on a screen the supervisor could
    // not open — reachable by everyone except the role §35 is named after.
    //
    // The permission check inside each controller is unchanged and still the
    // real gate; `course_creator` holds `courses.manage` without
    // `courses.publish`, which is §8.3's "should not publish courses directly".
    // Teacher review (SPEC §36) admits the teacher too since C16 slice N6
    // (OWNER_ACTIONS 16): `courses.review` is the door, and the controller
    // narrows a reviewer without `courses.manage` to the courses assigned
    // to them. The rest of the catalogue stays the authoring roles' below.
    Route::prefix('catalog')->middleware(['role:super_admin|admin|headmaster|supervisor|course_creator|teacher'])->group(function () {
        Route::get('reviews/export', [CatalogReviewController::class, 'export'])->name('catalog.reviews.export');
        Route::get('reviews', [CatalogReviewController::class, 'index'])->name('catalog.reviews.index');
        Route::post('reviews', [CatalogReviewController::class, 'store'])->name('catalog.reviews.store');
    });

    Route::prefix('catalog')->middleware(['role:super_admin|admin|headmaster|supervisor|course_creator'])->group(function () {
        Route::get('glossary/export', [GlossaryController::class, 'export'])->name('catalog.glossary.export');
        Route::get('glossary', [GlossaryController::class, 'index'])->name('catalog.glossary.index');
        Route::post('glossary', [GlossaryController::class, 'store'])->name('catalog.glossary.store');
        Route::put('glossary/{glossaryItem}', [GlossaryController::class, 'update'])->name('catalog.glossary.update')->whereNumber('glossaryItem');
        Route::delete('glossary/{glossaryItem}', [GlossaryController::class, 'destroy'])->name('catalog.glossary.destroy')->whereNumber('glossaryItem');
        Route::get('certificates/export', [CourseCertificateController::class, 'export'])->name('catalog.certificates.export');
        Route::get('certificates', [CourseCertificateController::class, 'index'])->name('catalog.certificates.index');
        Route::post('certificates', [CourseCertificateController::class, 'store'])->name('catalog.certificates.store');
        Route::post('certificates/issue', [CourseCertificateController::class, 'issue'])->name('catalog.certificates.issue');
        Route::put('certificates/{template}', [CourseCertificateController::class, 'update'])->name('catalog.certificates.update')->whereNumber('template');
        Route::get('certificates/{certificate}/download', [CourseCertificateController::class, 'download'])->name('catalog.certificates.download')->whereNumber('certificate');
        Route::post('certificates/{certificate}/revoke', [CourseCertificateController::class, 'revoke'])->name('catalog.certificates.revoke')->whereNumber('certificate');
        // SPEC §33 "Admin Dashboard → Reports": the ten reports the section
        // names, in one place. Six were computed and scattered across three
        // screens; three had no reader at all.
        Route::get('reports/export', [CatalogReportsController::class, 'export'])->name('catalog.reports.export');
        Route::get('reports', [CatalogReportsController::class, 'index'])->name('catalog.reports.index');
        Route::get('reports/completions/export', [CourseCompletionReportController::class, 'export'])->name('catalog.reports.completions.export');
        Route::get('reports/completions', [CourseCompletionReportController::class, 'index'])->name('catalog.reports.completions');
        Route::get('subjects/export', [CourseSubjectController::class, 'export'])->name('catalog.subjects.export');
        Route::get('subjects', [CourseSubjectController::class, 'index'])->name('catalog.subjects.index');
        Route::post('subjects', [CourseSubjectController::class, 'store'])->name('catalog.subjects.store');
        Route::put('subjects/{subject}', [CourseSubjectController::class, 'update'])->name('catalog.subjects.update');
        Route::get('audiences/export', [AudienceController::class, 'export'])->name('catalog.audiences.export');
        Route::get('audiences', [AudienceController::class, 'index'])->name('catalog.audiences.index');
        Route::post('audiences', [AudienceController::class, 'store'])->name('catalog.audiences.store');
        Route::put('audiences/{audience}', [AudienceController::class, 'update'])->name('catalog.audiences.update');
        Route::get('levels/export', [CourseLevelController::class, 'export'])->name('catalog.levels.export');
        Route::get('levels', [CourseLevelController::class, 'index'])->name('catalog.levels.index');
        Route::post('levels', [CourseLevelController::class, 'store'])->name('catalog.levels.store');
        Route::put('levels/{level}', [CourseLevelController::class, 'update'])->name('catalog.levels.update');
        Route::get('i18n-preview', [I18nPreviewController::class, 'show'])->name('catalog.i18n.preview');
        Route::get('offerings/export', [CourseOfferingController::class, 'export'])->name('catalog.offerings.export');
        Route::get('offerings', [CourseOfferingController::class, 'index'])->name('catalog.offerings.index');
        Route::post('offerings', [CourseOfferingController::class, 'store'])->name('catalog.offerings.store');
        Route::put('offerings/{offering}', [CourseOfferingController::class, 'update'])->name('catalog.offerings.update')->whereNumber('offering');
        Route::post('offerings/{offering}/pin', [CourseOfferingController::class, 'pin'])->name('catalog.offerings.pin')->whereNumber('offering');
        Route::get('offerings/{offering}/sessions/export', [OfferingSessionController::class, 'export'])->name('catalog.offerings.sessions.export')->whereNumber('offering');
        Route::get('offerings/{offering}/sessions', [OfferingSessionController::class, 'index'])->name('catalog.offerings.sessions.index')->whereNumber('offering');
        Route::post('offerings/{offering}/sessions', [OfferingSessionController::class, 'store'])->name('catalog.offerings.sessions.store')->whereNumber('offering');
        Route::put('offerings/{offering}/sessions/{session}', [OfferingSessionController::class, 'update'])->name('catalog.offerings.sessions.update')->whereNumber('offering')->whereNumber('session');
        Route::get('offerings/{offering}/sessions/{session}/attendance', [OfferingSessionController::class, 'attendance'])->name('catalog.offerings.sessions.attendance')->whereNumber('offering')->whereNumber('session');
        Route::post('offerings/{offering}/sessions/{session}/attendance', [OfferingSessionController::class, 'mark'])->name('catalog.offerings.sessions.attendance.mark')->whereNumber('offering')->whereNumber('session');
        Route::post('offerings/{offering}/sessions/{session}/attendance/bulk', [OfferingSessionController::class, 'bulk'])->name('catalog.offerings.sessions.attendance.bulk')->whereNumber('offering')->whereNumber('session');
        Route::post('offerings/{offering}/halaqa', [OfferingSessionController::class, 'storeHalaqa'])->name('catalog.offerings.halaqa.store')->whereNumber('offering');
        Route::post('offerings/{offering}/halaqa/sync', [OfferingSessionController::class, 'syncHalaqa'])->name('catalog.offerings.halaqa.sync')->whereNumber('offering');
        Route::post('offerings/{offering}/sessions/{session}/halaqa', [OfferingSessionController::class, 'storeHalaqaSession'])->name('catalog.offerings.sessions.halaqa.store')->whereNumber('offering')->whereNumber('session');
        Route::get('quran/export', [CatalogQuranReferenceController::class, 'export'])->name('catalog.quran.export');
        Route::get('quran/oversight', [CatalogQuranOversightController::class, 'index'])->name('catalog.quran.oversight');
        Route::get('quran', [CatalogQuranReferenceController::class, 'index'])->name('catalog.quran.index');
        Route::get('arabic/reports', [CatalogArabicReportController::class, 'index'])->name('catalog.arabic.reports');
        Route::get('arabic/export', [CatalogArabicReferenceController::class, 'export'])->name('catalog.arabic.export');
        Route::get('arabic', [CatalogArabicReferenceController::class, 'index'])->name('catalog.arabic.index');
        Route::post('arabic/letters', [CatalogArabicReferenceController::class, 'storeLetter'])->name('catalog.arabic.letters.store');
        Route::put('arabic/letters/{letter}', [CatalogArabicReferenceController::class, 'updateLetter'])->name('catalog.arabic.letters.update')->whereNumber('letter');
        Route::post('arabic/harakas', [CatalogArabicReferenceController::class, 'storeHarakah'])->name('catalog.arabic.harakas.store');
        Route::put('arabic/harakas/{harakah}', [CatalogArabicReferenceController::class, 'updateHarakah'])->name('catalog.arabic.harakas.update')->whereNumber('harakah');
        Route::get('questions/export', [CatalogQuestionController::class, 'export'])->name('catalog.questions.export');
        Route::get('questions', [CatalogQuestionController::class, 'index'])->name('catalog.questions.index');
        Route::post('questions', [CatalogQuestionController::class, 'store'])->name('catalog.questions.store');
        Route::put('questions/{question}', [CatalogQuestionController::class, 'update'])->name('catalog.questions.update')->whereNumber('question');
        Route::get('courses/export', [EngineCourseController::class, 'export'])->name('catalog.courses.export');
        Route::get('courses', [EngineCourseController::class, 'index'])->name('catalog.courses.index');
        Route::post('courses', [EngineCourseController::class, 'store'])->name('catalog.courses.store');
        Route::put('courses/{course}', [EngineCourseController::class, 'update'])->name('catalog.courses.update')->whereNumber('course');
        Route::post('courses/{course}/transition', [EngineCourseController::class, 'transition'])->name('catalog.courses.transition')->whereNumber('course');
        Route::post('courses/{course}/copy', [EngineCourseController::class, 'copy'])->name('catalog.courses.copy')->whereNumber('course');
        // SPEC §35 "Approve courses · Reject courses · Request changes" and
        // §34 "View supervisor comments". `transition` moves a course and
        // records no reason; this records the reason and moves it.
        Route::post('courses/{course}/review-decision', [EngineCourseController::class, 'decide'])->name('catalog.courses.review-decision')->whereNumber('course');
        Route::get('courses/{course}/assessments/export', [CatalogAssessmentController::class, 'export'])->name('catalog.courses.assessments.export')->whereNumber('course');
        Route::get('courses/{course}/assessments', [CatalogAssessmentController::class, 'index'])->name('catalog.courses.assessments.index')->whereNumber('course');
        Route::post('courses/{course}/assessments', [CatalogAssessmentController::class, 'store'])->name('catalog.courses.assessments.store')->whereNumber('course');
        Route::put('courses/{course}/assessments/{assessment}', [CatalogAssessmentController::class, 'update'])->name('catalog.courses.assessments.update')->whereNumber('course')->whereNumber('assessment');
        Route::post('courses/{course}/assessments/{assessment}/questions', [CatalogAssessmentController::class, 'attach'])->name('catalog.courses.assessments.questions.attach')->whereNumber('course')->whereNumber('assessment');
        // SPEC §21 "Position": the order was fixed at attach time and could
        // never be changed.
        Route::post('courses/{course}/assessments/{assessment}/questions/reorder', [CatalogAssessmentController::class, 'reorderQuestions'])->name('catalog.courses.assessments.questions.reorder')->whereNumber('course')->whereNumber('assessment');
        Route::delete('courses/{course}/assessments/{assessment}/questions/{question}', [CatalogAssessmentController::class, 'detach'])->name('catalog.courses.assessments.questions.detach')->whereNumber('course')->whereNumber('assessment')->whereNumber('question');
        Route::get('courses/{course}/activities/export', [CatalogActivityController::class, 'export'])->name('catalog.courses.activities.export')->whereNumber('course');
        Route::get('courses/{course}/activities', [CatalogActivityController::class, 'index'])->name('catalog.courses.activities.index')->whereNumber('course');
        Route::post('courses/{course}/activities', [CatalogActivityController::class, 'store'])->name('catalog.courses.activities.store')->whereNumber('course');
        Route::put('courses/{course}/activities/{activity}', [CatalogActivityController::class, 'update'])->name('catalog.courses.activities.update')->whereNumber('course')->whereNumber('activity');
        Route::delete('courses/{course}/activities/{activity}', [CatalogActivityController::class, 'destroy'])->name('catalog.courses.activities.destroy')->whereNumber('course')->whereNumber('activity');
        // Moodle parity slice M2 (STATUS §5oi): a course's marking rubrics.
        Route::get('courses/{course}/rubrics', [CatalogRubricController::class, 'index'])->name('catalog.courses.rubrics.index')->whereNumber('course');
        Route::post('courses/{course}/rubrics', [CatalogRubricController::class, 'store'])->name('catalog.courses.rubrics.store')->whereNumber('course');
        Route::put('courses/{course}/rubrics/{rubric}', [CatalogRubricController::class, 'update'])->name('catalog.courses.rubrics.update')->whereNumber('course')->whereNumber('rubric');
        Route::delete('courses/{course}/rubrics/{rubric}', [CatalogRubricController::class, 'destroy'])->name('catalog.courses.rubrics.destroy')->whereNumber('course')->whereNumber('rubric');
        Route::get('courses/{course}/outline', [CourseOutlineController::class, 'show'])->name('catalog.courses.outline')->whereNumber('course');
        Route::post('courses/{course}/modules', [CourseOutlineController::class, 'storeModule'])->name('catalog.courses.modules.store')->whereNumber('course');
        // SPEC §12 Module Management: edit, reorder, publish/unpublish. Only
        // create and delete existed.
        Route::put('courses/{course}/modules/{module}', [CourseOutlineController::class, 'updateModule'])->name('catalog.courses.modules.update')->whereNumber('course')->whereNumber('module');
        Route::post('courses/{course}/modules/reorder', [CourseOutlineController::class, 'reorderModules'])->name('catalog.courses.modules.reorder')->whereNumber('course');
        Route::post('courses/{course}/modules/{module}/status', [CourseOutlineController::class, 'publishModule'])->name('catalog.courses.modules.status')->whereNumber('course')->whereNumber('module');
        // SPEC §12 "Delete draft modules if safe". Refuses readably rather than
        // letting the RESTRICT foreign keys surface as a 500.
        Route::delete('courses/{course}/modules/{module}', [CourseOutlineController::class, 'destroyModule'])
            ->name('catalog.courses.modules.destroy')->whereNumber('course')->whereNumber('module');
        Route::post('courses/{course}/lessons', [CourseOutlineController::class, 'storeLesson'])->name('catalog.courses.lessons.store')->whereNumber('course');
        Route::post('courses/{course}/blocks', [CourseOutlineController::class, 'storeBlock'])->name('catalog.courses.blocks.store')->whereNumber('course');
        Route::post('courses/{course}/blocks/reorder', [CourseOutlineController::class, 'reorderBlocks'])->name('catalog.courses.blocks.reorder')->whereNumber('course');
        Route::post('courses/{course}/blocks/{block}/duplicate', [CourseOutlineController::class, 'duplicateBlock'])->name('catalog.courses.blocks.duplicate')->whereNumber('course')->whereNumber('block');
        Route::delete('courses/{course}/blocks/{block}', [CourseOutlineController::class, 'destroyBlock'])->name('catalog.courses.blocks.destroy')->whereNumber('course')->whereNumber('block');
        Route::post('courses/{course}/lessons/{lesson}/publish', [CourseOutlineController::class, 'publishLesson'])->name('catalog.courses.lessons.publish')->whereNumber('course');
        Route::post('courses/{course}/lessons/{lesson}/preview', [CourseOutlineController::class, 'togglePreview'])->name('catalog.courses.lessons.preview')->whereNumber('course');
        // SPEC §13 Lesson Management: "Set completion rules."
        Route::post('courses/{course}/lessons/{lesson}/completion-rule', [CourseOutlineController::class, 'setCompletionRule'])->name('catalog.courses.lessons.completion-rule')->whereNumber('course');
        // SPEC §26 "Pass quiz first" at §26's lesson level (§13's "Unlock rule").
        Route::post('courses/{course}/lessons/{lesson}/unlock-rule', [CourseOutlineController::class, 'setUnlockRule'])->name('catalog.courses.lessons.unlock-rule')->whereNumber('course');
        Route::post('courses/{course}/lessons/{lesson}/glossary', [CourseOutlineController::class, 'attachGlossary'])->name('catalog.courses.lessons.glossary.attach')->whereNumber('course');
        Route::delete('courses/{course}/lessons/{lesson}/glossary/{glossaryItem}', [CourseOutlineController::class, 'detachGlossary'])->name('catalog.courses.lessons.glossary.detach')->whereNumber('course')->whereNumber('glossaryItem');
        Route::get('player/{lesson}', [LessonPlayerController::class, 'show'])->name('catalog.player.show')->whereNumber('lesson');
        Route::get('media/{media}', [CatalogMediaController::class, 'show'])->name('catalog.media.show')->whereNumber('media');
    });

    Route::prefix('hr')->middleware(['role:super_admin|admin|headmaster'])->group(function () {
        Route::get('attendance/export', [StaffAttendanceController::class, 'export'])->name('hr.attendance.export');
        Route::post('attendance/import', [StaffAttendanceController::class, 'import'])->name('hr.attendance.import');
        Route::post('attendance/holidays', [StaffAttendanceController::class, 'fillHolidays'])->name('hr.attendance.holidays');
        Route::get('attendance/reports/export', [StaffAttendanceReportController::class, 'export'])->name('hr.attendance.reports.export');
        Route::get('attendance/reports', [StaffAttendanceReportController::class, 'index'])->name('hr.attendance.reports');
        Route::get('attendance', [StaffAttendanceController::class, 'index'])->name('hr.attendance.index');
        Route::post('attendance', [StaffAttendanceController::class, 'store'])->name('hr.attendance.store');
        Route::get('leave-types/export', [LeaveTypeController::class, 'export'])->name('hr.leave-types.export');
        Route::get('leave-types', [LeaveTypeController::class, 'index'])->name('hr.leave-types.index');
        Route::post('leave-types', [LeaveTypeController::class, 'store'])->name('hr.leave-types.store');
        Route::put('leave-types/{leaveType}', [LeaveTypeController::class, 'update'])->name('hr.leave-types.update');
        Route::get('leave-balances/export', [LeaveBalanceController::class, 'export'])->name('hr.leave-balances.export');
        Route::post('leave-balances/carry-over', [LeaveBalanceController::class, 'carryOver'])->name('hr.leave-balances.carry-over');
        Route::post('leave-balances/{entitlement}/adjust', [LeaveBalanceController::class, 'adjust'])->name('hr.leave-balances.adjust');
        Route::get('leave-balances', [LeaveBalanceController::class, 'index'])->name('hr.leave-balances.index');
        Route::post('leave-balances', [LeaveBalanceController::class, 'store'])->name('hr.leave-balances.store');
        Route::get('contracts/export', [StaffContractController::class, 'export'])->name('hr.contracts.export');
        Route::get('contracts', [StaffContractController::class, 'index'])->name('hr.contracts.index');
        Route::post('contracts', [StaffContractController::class, 'store'])->name('hr.contracts.store');
        Route::get('compliance/export', [ComplianceController::class, 'export'])->name('hr.compliance.export');
        Route::post('compliance/notify', [ComplianceController::class, 'notify'])->name('hr.compliance.notify');
        Route::get('compliance', [ComplianceController::class, 'index'])->name('hr.compliance.index');
        Route::get('postings/export', [JobPostingController::class, 'export'])->name('hr.postings.export');
        Route::get('postings', [JobPostingController::class, 'index'])->name('hr.postings.index');
        Route::post('postings', [JobPostingController::class, 'store'])->name('hr.postings.store');
        Route::put('postings/{jobPosting}', [JobPostingController::class, 'update'])->name('hr.postings.update');
        Route::get('applications/export', [JobApplicationController::class, 'export'])->name('hr.applications.export');
        Route::post('applications/{application}/hire', [JobApplicationController::class, 'hire'])->name('hr.applications.hire');
        Route::get('applications', [JobApplicationController::class, 'index'])->name('hr.applications.index');
        Route::post('applications', [JobApplicationController::class, 'store'])->name('hr.applications.store');
        Route::get('onboarding/export', [OnboardingController::class, 'export'])->name('hr.onboarding.export');
        Route::post('onboarding/seed', [OnboardingController::class, 'seed'])->name('hr.onboarding.seed');
        Route::post('onboarding/{item}/toggle', [OnboardingController::class, 'toggle'])->name('hr.onboarding.toggle');
        Route::get('onboarding', [OnboardingController::class, 'index'])->name('hr.onboarding.index');
        Route::get('appraisals/export', [AppraisalController::class, 'export'])->name('hr.appraisals.export');
        Route::post('appraisals/cycles', [AppraisalController::class, 'storeCycle'])->name('hr.appraisals.cycles.store');
        Route::get('appraisals', [AppraisalController::class, 'index'])->name('hr.appraisals.index');
        Route::post('appraisals', [AppraisalController::class, 'store'])->name('hr.appraisals.store');
        Route::get('observations/export', [LessonObservationController::class, 'export'])->name('hr.observations.export');
        Route::get('observations', [LessonObservationController::class, 'index'])->name('hr.observations.index');
        Route::post('observations', [LessonObservationController::class, 'store'])->name('hr.observations.store');
        Route::get('cpd/export', [CpdRecordController::class, 'export'])->name('hr.cpd.export');
        Route::get('cpd/summary/export', [CpdRecordController::class, 'exportSummary'])->name('hr.cpd.summary.export');
        Route::get('cpd', [CpdRecordController::class, 'index'])->name('hr.cpd.index');
        Route::post('cpd', [CpdRecordController::class, 'store'])->name('hr.cpd.store');
        Route::get('payroll/{payrollPeriod}/export', [PayrollPeriodController::class, 'export'])->name('hr.payroll.export');
        Route::post('payroll/run', [PayrollPeriodController::class, 'run'])->name('hr.payroll.run');
        Route::post('payroll/{payrollPeriod}/approve', [PayrollPeriodController::class, 'approve'])->name('hr.payroll.approve');
        Route::post('payroll/{payrollPeriod}/pay', [PayrollPeriodController::class, 'pay'])->name('hr.payroll.pay');
        Route::post('payroll/{payrollPeriod}/lock', [PayrollPeriodController::class, 'lock'])->name('hr.payroll.lock');
        Route::get('payroll', [PayrollPeriodController::class, 'index'])->name('hr.payroll.index');
        Route::get('settings', [HrSettingsController::class, 'index'])->name('hr.settings.index');
        Route::put('settings', [HrSettingsController::class, 'update'])->name('hr.settings.update');
        Route::put('settings/payroll', [HrSettingsController::class, 'updatePayroll'])->name('hr.settings.payroll');
    });
});
