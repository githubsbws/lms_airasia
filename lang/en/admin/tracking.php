<?php

// Learner tracking (TR-11) — keys must match lang/th/admin/tracking.php

return [
    'title' => 'Learner tracking',
    'intro' => 'Follow each learner\'s progress in each course — press "Show details" to see passed lessons, pre-/post-test results and the course exam.',

    'breadcrumb' => [
        'home' => 'Home',
    ],

    'search' => [
        'label' => 'Search',
        'placeholder' => 'First name, last name, email or course',
        'help' => 'Several words separated by spaces are allowed, e.g. "John safety" — every word must match',
        'per_page' => 'Show',
        'per_page_option' => ':count rows',
        'submit' => 'Search',
        'clear' => 'Clear search',
    ],

    'table' => [
        'heading' => 'Learners',
        'showing' => 'Showing :from–:to of :total',
        'empty' => 'No learners in any course yet',
        'no_match' => 'No learners match ":q"',
        'pagination' => 'Pages',
        'previous' => 'Previous',
        'next' => 'Next',
    ],

    'columns' => [
        'no' => 'No.',
        'name' => 'Name',
        'email' => 'Email',
        'course' => 'Course',
        'actions' => 'Details',
    ],

    'buttons' => [
        'detail' => 'Show details',
        'close' => 'Close',
        'back' => 'Back to list',
        'open_tab' => 'Open in new tab',
        'print' => 'Print',
    ],

    'course_type' => [
        'tms' => 'TMS',
        'lms' => 'LMS',
    ],

    'dialog' => [
        'title' => 'Learner details',
        'loading' => 'Loading…',
        'error' => 'Could not load the details (HTTP :status)',
        'network' => 'Could not load the details — check your connection and try again',
        'session_expired' => 'Your session has expired. Refresh the page and sign in again',
        'not_found' => 'This learner or course was not found (it may have been deleted or disabled)',
    ],

    'detail' => [
        'course' => 'Course',
        'registered' => 'Registration',
        'schedule' => 'Schedule #:code',
        'schedule_unknown' => 'Schedule not found',
        'training' => 'Training :start – :end',
        'registered_on' => 'registered :date',
        'started_at' => 'Started',
        'last_at' => 'Last activity',
        'completed_at' => 'Completed',
        'progress' => 'Learning progress',
        'progress_value' => 'Passed :passed / :total lessons',
        'progress_extra' => 'In progress :learning · Not started :not_started',
        'progress_label' => ':percent% of lessons passed',
        'exam' => 'Course exam',
        'attempts' => ':count attempt(s)',
        'attempts_max' => ':count of :max attempts used',
        'remaining' => ':count attempt(s) left',
        'passed_on' => 'Passed on attempt :no',
        'score' => 'Score :score',
        'exam_unavailable' => 'Course exam table not found',
        'lessons' => 'Lessons (:count)',
        'no_lessons' => 'This course has no active lessons yet',
        'exam_attempts' => 'Course exam attempts',
        'no_attempts' => 'No course exam results yet',
        'legend' => '"-" = the lesson has no test · Passed on any attempt = passed · Score = passing attempt (latest attempt if not passed) · Reset results are not counted',
    ],

    'lesson_columns' => [
        'no' => '#',
        'title' => 'Lesson',
        'learn' => 'Learning',
        'pre' => 'Pre-test',
        'post' => 'Post-test',
    ],

    'attempt_columns' => [
        'no' => 'Attempt',
        'date' => 'Date',
        'score' => 'Score',
        'result' => 'Result',
    ],

    'learn_status' => [
        'pass' => 'Passed',
        'learning' => 'In progress',
        'none' => 'Not started',
    ],

    'learn_date' => [
        'passed' => 'passed :date',
        'started' => 'started :date',
    ],

    'course_status' => [
        'complete' => 'Completed',
        'learning' => 'In progress',
        'not_started' => 'Not started',
        'no_lessons' => 'No lessons',
    ],

    'test_state' => [
        'passed' => 'Passed',
        'failed' => 'Failed',
        'pending' => 'Not taken',
        'none' => 'No exam',
    ],

    'test' => [
        'attempts' => ':count attempt(s)',
    ],

    'warnings' => [
        'title' => 'Database setup warnings (:count)',
        'missing_table' => 'Table :table not found',
        'missing_columns' => 'Table :table is missing column(s) :columns',
        'hint' => 'Fix table names in config/tracking.php → tables, or turn off unused sources under sources, then php artisan config:clear (TR-13)',
        'effects' => [
            'users' => 'This page cannot work',
            'course' => 'This page cannot work',
            'lesson' => 'This page cannot work',
            'profiles' => 'Names show as username and searching by name is not possible',
            'learn' => 'Learners with lesson history are not listed and lesson status is not shown',
            'score' => 'Learners with pre-/post-test results are not listed and lesson tests are not shown',
            'coursescore' => 'Learners with course exam results are not listed and the course exam is not shown',
            'auth_course' => 'Course registrations (TMS) are not listed and registration details are not shown',
            'log_startcourse' => 'Learners who started an LMS course are not listed',
            'manage' => 'Cannot tell which lessons have tests — lessons without results show "-"',
            'course_group' => 'Cannot tell whether the course has an exam — no results shows "No exam"',
            'schedule' => 'Schedule codes / training dates are not shown',
            'course_question' => 'Course exam sets are counted without checking they contain questions',
        ],
    ],
];
