@extends('layouts.app')
@section('title', 'Attendance Records')

@section('content')
@use('App\Enums\AttendanceStatus')
@use('Illuminate\Support\Str')
<x-page-header title="My Attendances">
    </x-page-header>

    <div class="card table-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th style="width: 4rem;">#</th>
                        <th>Work date</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Status</th>
                        <th>Late Arrival</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $timezone = config('attendance.office_timezone');
                    @endphp
                    @forelse ($attendances as $index => $attendance)
                        <tr>
                            <td class="cell-muted">{{ $attendances->firstItem() + $index }}</td>
                            <td>{{ $attendance->work_date->format('d M Y') }}</td>
                            <td>
                                {{ $attendance->check_in_time->copy()->timezone($timezone)->format('h:i A') }}
                            </td>
                            <td>
                                {{ $attendance->check_out_time?->copy()->timezone($timezone)->format('h:i A') ?? 'Not checked out yet' }}
                            </td>
                            <td>
                                @if ($attendance->status === (AttendanceStatus::Present))
                                    <span class="status-pill is-success">{{ Str::headline($attendance->status->value) }}</span>    
                                @else
                                    <span class="status-pill is-warning">{{ Str::headline($attendance->status->value)}}</span>
                                @endif
                            </td>
                            <td>
                                @if ($attendance->is_late)
                                    <span class="status-pill is-danger">Late</span>
                                @else
                                    <span class="status-pill is-success">On Time</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @if ($attendance->has_pending_request)
                                    <span class="status-pill is-warning">Pending</span>
                                @else
                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal" data-bs-target="#request-correction"
                                            data-action="{{ route('attendance.corrections.store', $attendance->id) }}">
                                            Request Correction
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty-state icon="check2-circle" title="No attendance yet">
                                    <p>No Record available. Please use check-in/check-out to see your record</p>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($attendances->hasPages())
            <div class="card-footer">{{ $attendances->links() }}</div>
        @endif
    </div>
@endsection