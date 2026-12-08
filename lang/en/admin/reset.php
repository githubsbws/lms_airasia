<?php

// Learning & exam reset (RS-14) — keys must match lang/th/admin/reset.php

return [

    'menu' => 'Learning & exam reset',
    'home' => 'Home',

    'pages' => [
        'courses' => 'Reset by course',
        'schedules' => 'Reset by schedule',
        'users' => 'Reset by learner',
    ],

    'intro' => [
        'courses' => 'Choose a course to list every learner with learning or exam records in it, then reset one learner at a time.',
        'schedules' => 'Choose a course, then a schedule, to list every learner registered in that schedule, then reset one learner at a time.',
        'users' => 'Search learners by first name, last name, username or email, then reset one learner at a time.',
    ],

    'search' => [
        'course' => 'Course',
        'course_placeholder' => '— Choose a course —',
        'schedule' => 'Schedule',
        'schedule_placeholder' => '— Choose a schedule —',
        'schedule_need_course' => 'Choose a course first',
        'no_schedules' => 'This course has no schedules yet',
        'name' => 'Filter learners',
        'name_placeholder' => 'Name / username / email',
        'keyword' => 'Find learners',
        'keyword_placeholder' => 'Type a name, username or email',
        'submit' => 'Search',
        'clear' => 'Clear',
        'pick_course' => 'Choose a course to list its learners.',
        'pick_schedule' => 'Choose a schedule to list its learners.',
        'type_keyword' => 'Type a search term and press Search to list learners.',
        'course_missing' => 'The selected course was not found (it may have been deleted or disabled).',
        'schedule_missing' => 'The selected schedule was not found in this course.',
    ],

    'schedule_option' => '#:code · :start – :end (:count learners)',

    'schedule_info' => [
        'code' => 'Schedule code',
        'period' => 'Training period',
        'learners' => 'Registered',
        'learners_count' => ':count learners',
    ],

    'tms' => 'TMS',
    'lms' => 'LMS',

    'table' => [
        'heading_course' => 'Learners with learning / exam records in this course',
        'heading_schedule' => 'Learners registered in this schedule',
        'heading_users' => 'Search results',
        'total' => ':count learners',
        'per_page' => 'Show',
        'rows' => 'rows',
        'empty' => 'No learners found.',
        'empty_filtered' => 'No learners match the filter.',
    ],

    'columns' => [
        'no' => 'No.',
        'name' => 'Name',
        'account' => 'Username / email',
        'register_date' => 'Registered on',
        'learn' => 'Reset learning',
        'exam' => 'Reset course exam',
        'history' => 'Notes',
    ],

    'buttons' => [
        'reset' => 'Reset',
        'history' => 'Details',
        'close' => 'Close',
        'confirm_reset' => 'Confirm reset',
        'sending' => 'Resetting…',
    ],

    'count' => [
        'lessons' => ':count lessons',
        'courses' => ':count courses',
        'none' => 'No data',
    ],

    'dialog' => [
        'learn_title' => 'Reset learning — :name',
        'exam_title' => 'Reset course exam — :name',
        'history_title' => 'Reset history — :name',
        'loading' => 'Loading…',
        'load_error' => 'Could not load the data. Please try again.',
        'network_error' => 'cannot reach the server',
        'open_tab' => 'Open this page in a new tab to see the error details',
        'session_expired' => 'Your session has expired. Refresh the page and try again.',
        'error' => 'The reset failed. Please try again.',
        'scope' => 'Only course: :course',
        'select_all' => 'Select all',
        'selected' => ':count selected',
        'select_first' => 'Select what you want to reset.',
        'course_lesson' => 'Course / lesson',
        'learn_status' => 'Learning status',
        'lesson_scores' => 'Pre / post-test',
        'course' => 'Course',
        'attempts' => 'Course exam results',
        'attempts_count' => ':count attempts',
        'no_learn' => 'This learner has no learning records to reset.',
        'no_exam' => 'This learner has no course exam results to reset.',
        'learn_effect' => 'Progress and pre/post-test results of the selected lessons are cleared; the course exam result and course completion of their courses are cleared too, so the learner studies and takes the exams again.',
        'exam_effect' => 'Course exam results, course completion and any pending generated exam of the selected courses are cleared so the learner can retake the course exam (lesson progress is not touched).',
    ],

    'confirm' => [
        'description' => 'Reason for reset',
        'description_help' => 'Saved in the reset history (max :max characters).',
        'email' => 'Confirm with your email',
        'email_help' => 'Type the email of the admin account you are signed in with to confirm.',
    ],

    'lesson_status' => [
        'pass' => 'Passed',
        'learning' => 'In progress',
    ],

    'score_types' => [
        'pre' => 'Pre-test',
        'post' => 'Post-test',
    ],

    'history' => [
        'no' => 'No.',
        'type' => 'Type',
        'course' => 'Course',
        'lesson' => 'Lesson',
        'description' => 'Reason',
        'date' => 'Date',
        'by' => 'By',
        'type_learn' => 'Learning',
        'type_exam' => 'Course exam',
        'empty' => 'No resets yet.',
        'more' => 'Showing the latest :limit entries.',
        'deleted' => '(deleted)',
    ],

    'messages' => [
        'learn_done' => 'Reset learning of :count lesson(s) for :name.',
        'exam_done' => 'Reset the course exam of :count course(s) for :name.',
    ],

    'validation' => [
        'select_lessons' => 'Select the lessons to reset.',
        'select_courses' => 'Select the courses to reset.',
        'invalid_lessons' => 'The selected lessons are invalid.',
        'invalid_courses' => 'The selected courses are invalid.',
        'stale_lessons' => 'Some lesson records have changed (they may have been reset already). Close the dialog and open it again.',
        'stale_courses' => 'Some course exam results have changed (they may have been reset already). Close the dialog and open it again.',
        'confirm_email' => 'The confirmation email does not match your account email.',
        'no_own_email' => 'Your admin account has no email address, so the reset cannot be confirmed. Add an email to your account first.',
    ],

    'attributes' => [
        'description' => 'reason for reset',
        'confirm_email' => 'confirmation email',
        'lessons' => 'lessons',
        'courses' => 'courses',
        'course_id' => 'course',
    ],
];
