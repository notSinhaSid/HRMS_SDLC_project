<?php

use App\Http\Controllers\Attendance\AttendanceController;
use App\Http\Controllers\Attendance\AttendanceCorrectionController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Department\DepartmentController;
use App\Http\Controllers\Designation\DesignationController;
use App\Http\Controllers\Employee\EmployeeController;
use App\Http\Controllers\Employee\ProfileController;
use App\Http\Controllers\Leave\LeaveRequestController;
use App\Http\Controllers\User\UserController;
use App\Http\Middleware\NoCache;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetPassword'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'updatePassword'])->name('password.update');
});

Route::middleware(['auth', NoCache::class, 'user-status-check', 'force-change-password'])->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');

    // password reset
    Route::get('/change-password', [ProfileController::class, 'showChangePassword'])->name('password.change');
    Route::post('/change-password', [ProfileController::class, 'updateChangePassword'])->name('password.change.update');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // user related routes
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create')->middleware('can:employee.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store')->middleware('can:employee.create');

    // department routes
    Route::resource('departments', DepartmentController::class)->only(['index'])->middleware('can:department.view');
    Route::resource('departments', DepartmentController::class)->only(['create', 'store'])->middleware('can:department.create');
    Route::resource('departments', DepartmentController::class)->only(['edit', 'update'])->middleware('can:department.update');

    // designation routes
    Route::resource('designations', DesignationController::class)->only(['index'])->middleware('can:designation.view');
    Route::resource('designations', DesignationController::class)->only(['create', 'store'])->middleware('can:designation.create');
    Route::resource('designations', DesignationController::class)->only(['edit', 'update'])->middleware('can:designation.update');

    // employee routes
    Route::resource('employees', EmployeeController::class)->only(['index'])->middleware('can:employee.view');
    Route::resource('employees', EmployeeController::class)->only(['create', 'store'])->middleware('can:employee.create');
    Route::resource('employees', EmployeeController::class)->only(['edit', 'update'])->middleware('can:employee.update');
    Route::post('employees/{employee}/offboard', [EmployeeController::class, 'offboard'])->name('employees.offboard')->middleware('can:employee.update');

    // attendance routes - check in
    Route::get('my-attendances', [AttendanceController::class, 'index'])->name('attendance.index')->middleware('has-employee');
    Route::post('check-in', [AttendanceController::class, 'store'])->name('attendance.checkin')->middleware('has-employee');
    Route::post('check-out', [AttendanceController::class, 'update'])->name('attendance.checkout')->middleware('has-employee');

    // attendance-correction routes
    Route::post('attendance/{attendance}/corrections', [AttendanceCorrectionController::class, 'store'])
        ->middleware(['has-employee'])->name('attendance.corrections.store');
    Route::get('attendance/review', [AttendanceCorrectionController::class, 'index'])
        ->name('attendance.corrections.index')->middleware(['has-employee', 'can:attendance.correction.view']);
    Route::patch('attendance/review/{correction}', [AttendanceCorrectionController::class, 'update'])
        ->name('attendance.corrections.update')->middleware(['has-employee', 'can:attendance.correction.update']);

    // leave application
    Route::get('leave', [LeaveRequestController::class, 'index'])
        ->name('leave.applications.index')->middleware(['has-employee', 'can:leave.request.view']);
    Route::get('leave/apply', [LeaveRequestController::class, 'create'])
        ->name('leave.applications.create')->middleware(['has-employee', 'can:leave.request.apply']);
    Route::post('leave/apply', [LeaveRequestController::class, 'store'])
        ->name('leave.applications.store')->middleware(['has-employee', 'can:leave.request.apply']);
    Route::patch('leave/review/{leaveRequest}', [LeaveRequestController::class, 'update'])
        ->name('leave.applications.update')->middleware(['has-employee', 'can:leave.request.review']);
});
