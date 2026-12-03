<?php

// PHASE_0_CHECKLIST §0.5 rule 1: cross-domain Models imports.
// Baseline may only shrink when violations are fixed — never grow.
// Baseline count: 61

return [
    // NEXT_WORK_PLAN H7d — the Academics models keep their People relations:
    // ClassRoom's `students`/`roster`, and the `teacher`, `absentTeacher` and
    // `substituteTeacher` relations that the register, timetable and
    // substitution screens eager-load (`absentTeacher.user`). A relation
    // needs the related class; replacing these is a new People read API for
    // every screen that walks them.
    'app/Domains/Academics/Models/ClassRoom.php',
    'app/Domains/Academics/Models/LessonLog.php',
    'app/Domains/Academics/Models/SubstitutionAssignment.php',
    'app/Domains/Academics/Models/SubstitutionRequest.php',
    'app/Domains/Academics/Models/TeacherAbsence.php',
    'app/Domains/Academics/Models/Timetable.php',
    // NEXT_WORK_PLAN H7e — what Admissions still names, and why it stays:
    // - AdminEnrollmentController, CheckoutController and
    //   CourseRegistrationController bind `{enrollment}` / `{course}` by type
    //   on their routes; a lookup in the method would run after the route's
    //   middleware. The registration and checkout controllers also take
    //   Finance's and Identity's services (BML, payments, OTP, contacts,
    //   account resolution) by injection — those are the services' own
    //   interfaces, and wrapping each in an action would be a new API.
    // - AdmissionApplication and RegistrationFlow: relations to `Course`,
    //   `User`, `UserContact` and `Payment`.
    // - EnrollmentService and EnrollmentResult: enrolment writes the course's
    //   enrolment and the Finance payment together, in one transaction, and
    //   returns both — the cross-domain write this service exists for.
    'app/Domains/Admissions/Http/Controllers/AdminEnrollmentController.php',
    'app/Domains/Admissions/Http/Controllers/CheckoutController.php',
    'app/Domains/Admissions/Http/Controllers/CourseRegistrationController.php',
    'app/Domains/Admissions/Models/AdmissionApplication.php',
    'app/Domains/Admissions/Models/RegistrationFlow.php',
    'app/Domains/Admissions/Services/Enrollment/EnrollmentResult.php',
    'app/Domains/Admissions/Services/Enrollment/EnrollmentService.php',
    // NEXT_WORK_PLAN H7f — the rest, and why each stays:
    // - Models (CourseEnrollment, Payment, PaymentItem, User, ParentGuardian,
    //   Student, Teacher, School, DashboardAnalytics, Report, UserActivity):
    //   Eloquent relations across domains — a relation needs the related
    //   class. User's `student`/`teacher`/`guardian` and the person models'
    //   `user` are the joins the whole platform walks.
    // - PaymentService: a course payment's items name the course and the
    //   enrolment they pay for; it reads and confirms both.
    // - The two Notifications classes take the record they announce.
    // - AnalyticsService: the analytics screens' counts and charts across
    //   five domains — replacing it is some fifteen new read actions, a new
    //   API for one dashboard.
    'app/Domains/Courses/Models/CourseEnrollment.php',
    'app/Domains/Finance/Models/Payment.php',
    'app/Domains/Finance/Models/PaymentItem.php',
    'app/Domains/Finance/Services/Payment/PaymentService.php',
    // NEXT_WORK_PLAN H7b — what Hifz still names, and why it stays:
    // - QuranProgressController: two routes bind `{student}` by type. A lookup
    //   in the method would run after the role middleware, turning a missing
    //   student's 404 into a 403 — a behaviour change.
    // - The Hifz models: Eloquent relations (`student`, `teacher`, `creator`,
    //   `classRoom`, `academicYear`) that the Blade screens walk
    //   (`$enrollment->student->full_name`). A relation needs the related
    //   class; a contract in its place would be a new People/Identity read
    //   API for every screen — larger than this list is worth.
    // - HifzScopeService: authorises the signed-in `User` the Gate passes,
    //   asking its roles and its student/teacher record.
    'app/Domains/Hifz/Http/Controllers/QuranProgressController.php',
    'app/Domains/Hifz/Models/HifzAssignment.php',
    'app/Domains/Hifz/Models/HifzEnrollment.php',
    'app/Domains/Hifz/Models/HifzMilestone.php',
    'app/Domains/Hifz/Models/HifzMistake.php',
    'app/Domains/Hifz/Models/HifzProgram.php',
    'app/Domains/Hifz/Models/HifzSession.php',
    'app/Domains/Hifz/Models/HifzSessionRecord.php',
    'app/Domains/Hifz/Models/QuranProgress.php',
    'app/Domains/Hifz/Models/RecitationPractice.php',
    'app/Domains/Hifz/Services/HifzScopeService.php',
    'app/Domains/Identity/Models/User.php',
    'app/Domains/Notifications/Notifications/NewAdmissionApplication.php',
    'app/Domains/Notifications/Notifications/NewContactMessage.php',
    'app/Domains/People/Models/ParentGuardian.php',
    'app/Domains/People/Models/Student.php',
    'app/Domains/People/Models/Teacher.php',
    'app/Domains/Portal/Http/Controllers/DashboardController.php',
    'app/Domains/Settings/Models/DashboardAnalytics.php',
    'app/Domains/Settings/Models/Report.php',
    'app/Domains/Settings/Models/School.php',
    'app/Domains/Settings/Models/UserActivity.php',
    'app/Domains/Settings/Services/AnalyticsService.php',
    // NEXT_WORK_PLAN H7c — what Website still names, and why it stays:
    // - Admin\PublicSite\CourseController is the office's create, edit,
    //   publish, delete and restore for Courses' own model, by route binding.
    //   Taking the import away means moving the controller into Courses — a
    //   relocation, not a replaced import.
    // - PublicSite\CourseController binds `{course}` by type on three routes
    //   (by slug); a lookup would run after the route's middleware.
    // - ContactInquiry and Post: their author/handler relations to `User`.
    'app/Domains/Website/Http/Controllers/Admin/PublicSite/CourseController.php',
    'app/Domains/Website/Http/Controllers/PublicSite/CourseController.php',
    'app/Domains/Website/Models/ContactInquiry.php',
    'app/Domains/Website/Models/Post.php',
];
