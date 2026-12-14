<?php

// Member management (MB-20) — keys must match lang/th/admin/member.php

return [

    'pages' => [
        'pending' => 'Approve members',
        'general' => 'Members (general users)',
        'admins' => 'Members (administrators)',
        'create' => 'Add member',
        'edit' => 'Edit member',
        'show' => 'Member details',
    ],

    'intro' => [
        'pending' => 'Members who are not active yet (waiting for approval or suspended) — approve to activate the account and email the user',
        'general' => 'Members who are not administrators',
        'admins' => 'Members with administrator rights',
        'create' => 'Add a member from the admin panel — the account is active right away, no approval needed',
    ],

    'breadcrumb' => [
        'home' => 'Home',
        'module' => 'Member management',
    ],

    'filters' => [
        'q' => 'Search',
        'q_placeholder' => 'Name, surname, email, username or ID number',
        'status' => 'Status',
        'online' => 'Online',
        'per_page' => 'Rows',
        'all' => 'All',
    ],

    'columns' => [
        'no' => 'No.',
        'name' => 'Name',
        'email' => 'Email',
        'registered_at' => 'Registered',
        'created_at' => 'Registered',
        'last_visit' => 'Last visit',
        'role' => 'Role',
        'status' => 'Status',
        'online' => 'Online',
        'approve' => 'Approve',
        'actions' => 'Actions',
    ],

    'table' => [
        'showing' => 'Showing :from–:to of :total',
        'no_match' => 'No members match your search',
        'empty_pending' => 'No members are waiting for approval',
        'empty_general' => 'No members yet',
        'empty_admins' => 'No administrators yet',
    ],

    'status' => [
        '1' => 'Active',
        '0' => 'Suspended',
        'pending_or_suspended' => 'Waiting for approval / suspended',
    ],

    'role' => [
        '0' => 'User',
        '1' => 'Administrator',
    ],

    'online' => [
        '1' => 'Online',
        '0' => 'Offline',
    ],

    'id_type' => [
        '1' => 'Thai national ID',
        '2' => 'Passport',
    ],

    'never_logged_in' => 'Never logged in',

    'buttons' => [
        'search' => 'Search',
        'clear' => 'Clear filters',
        'create' => 'Add member',
        'export' => 'Export Excel',
        'approve' => 'Approve',
        'view' => 'View',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'save' => 'Save',
        'cancel' => 'Cancel',
        'close' => 'Close',
        'back_to' => 'Back to :page',
    ],

    'confirm' => [
        'approve' => 'Approve :name and email the user?',
        'delete' => 'Delete :name?',
    ],

    'form' => [
        'section_account' => 'Account',
        'section_personal' => 'Personal details',
        'section_org' => 'Organisation',
        'error_summary' => 'Please check the form',
        'email_placeholder' => 'name@example.com',
        'email_help_create' => 'Used as the username for signing in',
        'email_help_edit' => 'If the current username is the same as the email, the username changes with the new email',
        'initial_password_note' => 'The initial password is the member\'s email — ask the member to change it after the first sign-in',
        'password_placeholder' => 'At least 4 characters',
        'password_help' => 'Leave blank to keep the current password',
        'status_help' => 'Suspended = cannot sign in, and the member moves to the approval page',
        'self_locked' => 'This is your own account — you cannot change your own status or role',
        'identification_placeholder' => '13-digit national ID or passport number',
        'choose_title' => '--- Select title ---',
        'choose_division' => '--- Select division ---',
        'choose_department' => '--- Select department ---',
        'choose_station' => '--- Select station ---',
        'no_results' => 'No matches',
        'inactive_option' => '(inactive)',
        'ldap_note' => 'If this email is in Active Directory, the email, division, department and station from AD are used instead of the values below',
    ],

    'attributes' => [
        'email' => 'Email (username)',
        'username' => 'Username',
        'new_password' => 'New password',
        'new_password_confirmation' => 'Confirm new password',
        'status' => 'Status',
        'superuser' => 'Role',
        'type_iden' => 'ID type',
        'identification' => 'National ID / passport number',
        'title_id' => 'Title',
        'firstname' => 'First name',
        'lastname' => 'Last name',
        'tel' => 'Phone',
        'division_id' => 'Division',
        'department_id' => 'Department',
        'station_id' => 'Station',
    ],

    'validation' => [
        'email_taken' => 'This email is already used by another account (including pending / suspended members)',
        'thai_id' => 'Invalid national ID (must be 13 digits with a valid check digit)',
        'id_taken' => 'This national ID is already in the system',
        'passport_taken' => 'This passport number is already in the system',
        'not_found' => 'The selected item was not found',
        'self_status' => 'You cannot suspend your own account',
        'self_role' => 'You cannot remove your own administrator role',
    ],

    'messages' => [
        'created' => 'Member added',
        'updated' => 'Changes saved',
        'deleted' => ':name deleted',
        'approved' => ':name approved',
        'already_active' => 'This member is already active',
        'mail_failed' => 'Approved, but the email to the user could not be sent (see storage/logs/laravel.log)',
        'directory_used' => 'This email is in Active Directory — email, division, department and station were taken from AD',
        'self_delete' => 'You cannot delete your own account',
        'delete_unsupported' => 'Cannot delete: the users table has no del_status column',
    ],

    'export' => [
        'generated_at' => 'Generated :date',
        'filters' => 'Filters',
    ],

    'mail' => [
        'subject' => 'Your membership has been approved',
        'greeting' => 'Dear :name',
        'body' => 'Your AirAsia e-Learning account is ready. Your sign-in details are:',
        'username' => 'User',
        'password' => 'Password',
        'change_password' => 'Please change your password after signing in',
        'login_at' => 'Sign in at',
    ],

];
