@extends('layouts.app')
@section('title', 'Attendance Records')

@section('content')
@use('App\Enums\AttendanceStatus')
@use('Illuminate\Support\Str')
<x-page-header title="My Attendances">
    </x-page-header>

    {{-- Correction request errors ('message' is already shown by the layout). --}}
    @php
        $correctionErrors = collect($errors->getMessages())->except('message')->flatten();
    @endphp
    @if ($correctionErrors->isNotEmpty())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-octagon"></i>
            <ul class="mb-0">
                @foreach ($correctionErrors as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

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
                                            data-action="{{ route('attendance.corrections.store', $attendance->id) }}"
                                            data-work-date="{{ $attendance->work_date->format('d M Y') }}">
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

    <div class="modal fade" id="request-correction" tabindex="-1" aria-labelledby="requestCorrectionTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                {{-- Placeholder: the action is set from the Request Correction button's data-action. --}}
                <form method="post" action="#">
                    @csrf
                    <div class="modal-header border-0 pb-0">
                        <div class="d-flex align-items-center gap-3">
                            <span class="icon-tile tile-blue"><i class="bi bi-pencil-square"></i></span>
                            <h2 class="modal-title fs-5" id="requestCorrectionTitle">Request correction</h2>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <dl class="info-list">
                            <div>
                                <dt>Work date</dt>
                                <dd class="correction-work-date"></dd>
                            </div>
                        </dl>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="requested_check_in_time" class="form-label">Check-in time</label>
                                <input type="time" class="form-control" id="requested_check_in_time" name="requested_check_in_time">
                            </div>
                            <div class="col-sm-6">
                                <label for="requested_check_out_time" class="form-label">Check-out time</label>
                                <input type="time" class="form-control" id="requested_check_out_time" name="requested_check_out_time">
                            </div>
                            <div class="col-12">
                                <div class="form-text mt-0">Times are in IST. Fill at least one.</div>
                            </div>
                            <div class="col-12">
                                <label for="reason" class="form-label">Reason</label>
                                <textarea class="form-control" id="reason" name="reason" rows="3" maxlength="100" required></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection