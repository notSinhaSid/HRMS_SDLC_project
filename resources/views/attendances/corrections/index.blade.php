@extends('layouts.app')
@section('title', 'Attendance Corrections')

@section('content')
    <x-page-header title="Attendance Corrections">
    </x-page-header>

    <div class="card table-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th style="width: 4rem;">#</th>
                        <th>Employee</th>
                        <th>Work date</th>
                        <th>Requested Check-in</th>
                        <th>Requested Check-out</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($corrections as $index => $correction)
                        @php
                            $employee = $correction->attendance->employee;
                            $timezone = config('attendance.office_timezone');
                        @endphp
                        <tr>
                            <td class="cell-muted">{{ $index + 1 }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <x-avatar :name="$employee->user->name" size="sm" class="avatar-soft" />
                                    <div class="min-w-0">
                                        <div class="cell-primary text-truncate">{{ $employee->user->name }}</div>
                                        <div class="cell-muted text-truncate">{{ $employee->user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $correction->attendance->work_date->format('d M Y') }}</td>
                            <td>
                                {{ $correction->requested_check_in_time?->copy()->timezone($timezone)->format('d M, h:i A') ?? 'Not requested' }}
                            </td>
                            <td>
                                {{ $correction->requested_check_out_time?->copy()->timezone($timezone)->format('d M, h:i A') ?? 'Not requested' }}
                            </td>
                            <td>{{ $correction->reason }}</td>
                            <td>
                                <span class="status-pill is-muted">{{ $correction->status->name }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                        data-bs-toggle="modal" data-bs-target="#attendance-review"
                                        data-action="{{ route('attendance.corrections.update', $correction) }}"
                                        data-name="{{ $employee->user->name }}"
                                        data-email="{{ $employee->user->email }}"
                                        data-work-date="{{ $correction->attendance->work_date->format('d M Y') }}"
                                        data-check-in="{{ $correction->requested_check_in_time?->copy()->timezone($timezone)->format('d M, h:i A') ?? 'Not requested' }}"
                                        data-check-out="{{ $correction->requested_check_out_time?->copy()->timezone($timezone)->format('d M, h:i A') ?? 'Not requested' }}"
                                        data-reason="{{ $correction->reason }}">
                                    <i class="bi bi-eye"></i> Review
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty-state icon="check2-circle" title="No pending requests">
                                    <p>All attendance corrections have been reviewed.</p>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('layouts.partials.attendance-review-modal')
@endsection
