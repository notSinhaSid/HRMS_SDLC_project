<?php

return [
    'auth' => [
        'invalid_credentials' => 'Invalid credentials',
        'deactivated' => 'Account deactivated. Contact Support',
        'lockedout' => 'Too many attempts. Try again in :seconds seconds.',
        'login_success' => 'Login successful. Welcome back.',
        'logout_success' => 'Logout successful.',
    ],
    'password' => [
        'email_not_found' => 'Email not found',
    ],
    'users' => [
        'create_failed' => 'Failed to create user. Please try again.',
        'create_success' => 'User created. Temporary password sent to :email',
    ],
    'departments' => [
        'create_success' => 'Department :name created.',
        'update_success' => 'Department :name updated.',
    ],
    'designations' => [
        'create_success' => ':name designation added.',
        'update_success' => ':name designation updated.',
    ],
    'employees' => [
        'create_success' => 'Employee :name added',
        'create_failed' => 'Failed. Please try again.',
        'update_success' => 'Employee :name updated',
        'update_failed' => 'Failed to update. Try again.',
        'offboard_failed' => 'Failed to offboard :name. Please try again.',
        'offboard_success' => ':name has been offboarded.',
        'already_offboarded' => ':name is already offboarded.',
    ],
    'attendance' => [
        'check_in_success' => 'Checked-In at :time',
        'check_in_failed' => 'Failed to check-in. Try again.',
        'check_out_success' => 'Checked-out at :time.',
        'check_out_failed' => 'Failed to check out. Try again.',
        'already_checked_in' => 'Already checked in.',
        'no_employee_record' => 'No employee record found. Contact support.',
        'not_checked_in' => 'No check-in found for today.',
        'already_checked_out' => 'Already checked out.',
    ],
    'attendance_corrections' => [
        'request_submit_success' => 'Correction request submitted successfully.',
        'request_pending_found' => 'Pending request found. Contact HR for request status.',
        'request_submit_failed' => 'Failed to submit request. Try again.',
        'request_approved' => 'Correction request has been approved.',
        'request_rejected' => 'Correction request has been rejected.',
        'request_already_reviewed' => 'This request has already been reviewed.',
        'request_resolve_failure' => 'Failed to resolve request. Try again.',
        'request_check_out_before_check_in' => 'Check out time cannot be earlier than check in.',
    ],
    'leave_requests' => [
        'leave_must_be_in_current_financial_year' => 'Leave dates must fall within the current financial year (April to March).',
        'date_overlap' => 'These dates overlap with an existing leave request. Please choose different dates.',
        'insufficient_balance' => "You don't have enough balance under :name leaves",
        'insufficient_balance_for_review' => 'The employee does not have sufficient :name leave balance.',
        'submit_success' => 'Applied successfully.',
        'submit_failure' => 'Failed to apply for leave. Try again.',
        'already_resolved' => 'The request has already been resolved.',
        'review_failure' => 'Failed to resolve request. Please try again.',
        'review_success' => 'Leave request has been resolved.'
    ],
];
