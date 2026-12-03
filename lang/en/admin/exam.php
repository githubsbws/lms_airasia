<?php

// Exam module screen text (EX-17) — keys must match lang/th/admin/exam.php
return [

    'breadcrumb' => [
        'home' => 'Home',
        'exam' => 'Exams',
    ],

    // Lesson exam sets (Yii: Grouptesting)
    'lesson' => [
        'title' => 'Lesson exam sets',
        'intro' => 'Exam sets attached to a lesson, picked as the pre-test / post-test in the Lessons menu',
        'create' => 'Add lesson exam set',
        'edit' => 'Edit lesson exam set',
        'show' => 'Lesson exam set details',
        'parent' => 'Lesson',
        'placeholder' => '— Select a lesson —',
        'parent_hint' => 'Type a lesson or course name to search',
        'no_options' => 'No lessons to choose from yet (the lesson and its course must be active)',
        'parent_missing' => 'The original lesson ":name" was deleted or its course was disabled. Please choose a new lesson.',
        'parent_deleted' => 'Lesson deleted',
        'usage_title' => 'Lessons using this exam set',
        'usage_empty' => 'No lesson uses this set yet — pick it in the Lessons menu with the "Pre-test" / "Post-test" buttons',
        'confirm_delete' => 'Delete exam set ":name"? Lessons using it as a pre-test / post-test will lose it too.',
    ],

    // Course exam sets (Yii: Coursegrouptesting)
    'course' => [
        'title' => 'Course exam sets',
        'intro' => 'Exam sets for a whole course (the final course exam), picked in the Courses menu with the "Exam sets" button',
        'create' => 'Add course exam set',
        'edit' => 'Edit course exam set',
        'show' => 'Course exam set details',
        'parent' => 'Course',
        'placeholder' => '— Select a course —',
        'parent_hint' => 'Type a course name to search',
        'no_options' => 'No active courses to choose from yet',
        'parent_missing' => 'The original course ":name" was deleted. Please choose a new course.',
        'parent_deleted' => 'Course deleted',
        'usage_title' => 'Courses using this exam set',
        'usage_empty' => 'No course uses this set yet — pick it in the Courses menu with the "Exam sets" button',
        'confirm_delete' => 'Delete exam set ":name"? Courses using it as their course exam will lose it too.',
    ],

    'columns' => [
        'no' => '#',
        'group_title' => 'Exam set name',
        'questions' => 'Questions',
        'question_tools' => 'Questions in set',
        'actions' => 'Actions',
    ],

    'search' => [
        'course' => 'Course',
        'all_courses' => 'All courses',
        'lesson' => 'Lesson name',
        'title' => 'Exam set name',
        'submit' => 'Search',
        'reset' => 'Clear filters',
    ],

    'buttons' => [
        'view' => 'View',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_selected' => 'Delete selected',
        'select_all' => 'Select all',
        'select_row' => 'Select',
        'save' => 'Save',
        'saving' => 'Saving…',
        'cancel' => 'Cancel',
        'back' => 'Back to list',
        'open' => 'Open exam set picker',
    ],

    // Buttons to the questions of a set — enabled once admin.{lesson|course}-exams.questions.* routes exist (EX-03, EX-10)
    'questions' => [
        'import' => 'Import Excel',
        'create' => 'Add questions',
        'manage' => 'Manage questions',
        'pending' => 'The import / add / manage question buttons will work once the Question module has been migrated',
    ],

    'form' => [
        'required_note' => 'Fields marked * are required',
        'title_hint' => 'Up to 250 characters',
        'errors_title' => 'Could not save. Please check the form.',
    ],

    'show' => [
        'course' => 'Course',
        'lesson' => 'Lesson',
        'group_title' => 'Exam set name',
        'questions' => 'Questions',
        'created' => 'Created',
        'updated' => 'Last updated',
        'by' => 'by :name',
        'usage_type' => 'Used as',
        'usage_rows' => 'Questions shown',
    ],

    'exam_types' => [
        'pre' => 'Pre-test',
        'post' => 'Post-test',
        'course' => 'Course exam',
    ],

    'attributes' => [
        'lesson_id' => 'lesson',
        'course_id' => 'course',
        'group_title' => 'exam set name',
    ],

    'messages' => [
        'saved' => 'Exam set added.',
        'updated' => 'Changes saved.',
        'deleted' => 'Exam set deleted.',
        'deleted_count' => ':count exam set(s) deleted.',
        'select_first' => 'Please select the items to delete first.',
    ],

    'confirm' => [
        'delete_selected' => 'Delete :count selected exam set(s)? Lessons / courses using them will lose them too.',
    ],

    'per_page' => 'Show',
    'rows' => 'rows',
    'total' => ':count in total',
    'no_data' => 'No exam sets found',
    'none' => '—',
];
