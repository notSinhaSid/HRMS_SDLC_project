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
                        <th class="text-end">Actions</th>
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
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-x-circle"></i> Cancel
                            </button>
                        </td>
                    @empty
                        <tr>
                            <td colspan="9">
                                <x-empty-state icon="airplane" title="No leave requests yet">
                                    <p>Requests you apply for will show up here.</p>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                    {{-- TODO: loop over the employee's leave requests (@forelse ... @empty ... @endforelse) --}}

                    {{-- Row template, one per leave request:
                    <tr>
                        <td class="cell-muted">  serial number  </td>
                        <td class="cell-primary">  leave type name  </td>
                        <td>  start date, e.g. 21 Dec 2026  </td>
                        <td>  end date  </td>
                        <td>  days  </td>
                        <td><span class="cell-muted text-truncate-2">  reason  </span></td>
                        <td>
                            status pill, pick the class by status:
                              pending   -> <span class="status-pill is-warning">Pending</span>
                              approved  -> <span class="status-pill is-success">Approved</span>
                              rejected  -> <span class="status-pill is-danger">Rejected</span>
                              cancelled -> <span class="status-pill is-muted">Cancelled</span>
                        </td>
                        <td>
                            reviewer name + reviewed_at, or <span class="cell-muted">—</span> when not reviewed
                        </td>
                        <td class="text-end text-nowrap">
                            cancel button for pending requests (permission: leave.request.cancel), e.g.
                            <button type="button" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-x-circle"></i> Cancel
                            </button>
                        </td>
                    </tr>
                    --}}

                    {{-- Empty state: move this into the @empty branch of the loop --}}
                    
                </tbody>
            </table>
        </div>
    </div>
@endsection
