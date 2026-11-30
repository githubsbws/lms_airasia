<?php

return [
    'title' => 'Courses',
    'create' => 'Add course',
    'edit' => 'Edit course',
    'required_note' => 'Fields marked * are required',
    'no_data' => 'No records found',
    'per_page' => 'Show :count rows',
    'select_first' => 'Please select at least one item',

    'search' => [
        'all_categories' => 'All categories',
        'title' => 'Course title',
        'submit' => 'Search',
    ],

    'columns' => [
        'picture' => 'Picture',
        'title' => 'Course title',
        'category' => 'Category',
        'created' => 'Created',
        'lessons' => 'Lesson order',
        'exams' => 'Exams',
        'move' => 'Move',
        'status' => 'Visible',
        'actions' => 'Actions',
    ],

    'buttons' => [
        'save' => 'Save',
        'cancel' => 'Cancel',
        'back' => 'Back',
        'view' => 'View',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_selected' => 'Delete selected',
        'on' => 'On',
        'off' => 'Off',
        'sort_lessons' => 'Sort lessons (:count)',
        'choose_exams' => 'Choose exams (:count)',
        'drag' => 'Drag to reorder',
        'processing' => 'Processing…',
    ],

    'confirm' => [
        'delete' => 'Delete this course?',
        'delete_selected' => 'Delete the selected items?',
    ],

    'messages' => [
        'saved' => 'Saved successfully',
        'deleted' => 'Deleted successfully',
        'deleted_count' => 'Deleted :count item(s)',
        'order_saved' => 'Order saved',
        'order_failed' => 'Could not save the order',
        'order_invalid' => 'Invalid order data',
    ],

    'form' => [
        'day_learn_auto' => 'Calculated from the start and end dates when saved',
        'picture_hint' => 'Recommended size: 250x180 (landscape) or 250x(any height) (portrait)',
        'units' => [
            'day' => 'days',
            'percent' => '%',
            'times' => 'times',
            'minutes' => 'minutes',
        ],
    ],

    'lessons' => [
        'title' => 'Lesson order',
        'all' => 'All lessons',
        'empty' => 'No lessons yet',
        'saved' => 'Saved',
        'failed' => 'Could not save',
        'invalid' => 'Invalid lesson data',
    ],

    'exams' => [
        'title' => 'Choose exam sets',
        'edit' => 'Edit number of questions shown',
        'selected' => 'Selected exam sets',
        'group' => 'Exam set',
        'choose_group' => '-- Choose exam set --',
        'search' => 'Search exam sets',
        'question_count' => ':count questions',
        'available' => 'Questions available',
        'empty' => 'No exam sets selected yet',
        'delete_selected' => 'Delete selected exam sets',
        'confirm_delete' => 'Delete this exam set?',
        'too_many' => 'The number of questions to show is more than this set has (:count questions)',
    ],


    'attributes' => [
        'cate_id' => 'Category',
        'course_number' => 'Course code',
        'course_title' => 'Course title',
        'course_short_title' => 'Short description',
        'course_detail' => 'Course details',
        'course_note' => 'Note',
        'course_date_start' => 'Start date',
        'course_date_end' => 'End date',
        'course_day_learn' => 'Study days',
        'percen_test' => 'Pass mark',
        'cate_amount' => 'Exam attempts',
        'time_test' => 'Exam time',
        'course_refer' => 'course_refer',
        'recommend' => 'Recommended course',
        'course_picture' => 'Picture',
        'create_date' => 'Created',
        'create_by' => 'Created by',
        'update_date' => 'Updated',
        'update_by' => 'Updated by',
        'group_id' => 'Exam set',
        'manage_row' => 'Questions to show',
    ],
];
