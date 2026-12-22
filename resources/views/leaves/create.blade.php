@extends('layouts.app')
@section('title', 'Leave application')

@section('content')
    <x-page-header title="Apply for leave" subtitle="Pick a leave type and the dates you'll be away."
                   :breadcrumbs="['Dashboard' => route('dashboard'), 'Leaves' => route('leave.applications.index'), 'Apply' => null]" />

    <form action="{{ route('leave.applications.store') }}" method="post" class="card form-card form-card-sm">
        @csrf
        <div class="card-body">
            @include('leaves.partials._form')
        </div>
        <div class="card-footer">
            <a href="{{ route('leave.applications.index') }}" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i> Submit request</button>
        </div>
    </form>
@endsection
