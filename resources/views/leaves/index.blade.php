@extends('layouts.app')
@section('title', 'Leaves')

@section('content')
    <x-page-header title="Leaves" subtitle="Your leave requests and where each one stands."
                   :breadcrumbs="['Dashboard' => route('dashboard'), 'Leaves' => null]">
        @can('leave.request.apply')
            <x-slot:actions>
                <a href="{{ route('leave.applications.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Apply for leave
                </a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <div class="card table-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th style="width: 4rem;">#</th>
                        <th>Leave type</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Days</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Reviewed by</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ownLeaves as $index => $leave)
                        <td class="cell-muted">{{$index + 1}}</td>
                        <td class="cell-primary">{{$leave->leaveType->name}}</td>
                        <td>{{$leave->start_date->toDateString()}}</td>
                        <td>{{$leave->end_date->toDateString()}}</td>
                        <td>{{$leave->days}}</td>
                        <td><span class="cell-muted text-truncate-2">{{$leave->reason}}</span></td>
                        <td>
                            @php
                                $statusClasses = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'cancelled' => 'muted'];
                            @endphp
                            <span class="status-pill is-{{ $statusClasses[$leave->status->value] ?? 'muted' }}">{{ucfirst($leave->status->value)}}</span>
                        </td>
                        <td>
                            @if ($leave->reviewed_by)
                                {{ $leave->reviewer->name }} at {{ $leave->reviewed_at->toDateString() }}
                            @else
                                <span class="cell-muted">—</span>
                            @endif
                        </td>
                        
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty-state icon="airplane" title="No leave requests yet">
                                    <p>Requests you apply for will show up here.</p>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                    
                </tbody>
            </table>
        </div>
    </div>
@endsection
