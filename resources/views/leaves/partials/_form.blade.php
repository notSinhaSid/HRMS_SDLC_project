<div class="row g-3">
    <div class="col-12">
        <label for="leave_type_id" class="form-label">Leave type <span class="required">*</span></label>
        <select name="leave_type_id" id="leave_type_id"
                class="form-select @error('leave_type_id') is-invalid @enderror" autofocus>
            <option value="">Select leave type</option>
            @foreach ($leaveTypes as $leaveType)
                <option value="{{ $leaveType->id }}" @selected(old('leave_type_id') == $leaveType->id)>{{$leaveType->name}}</option>
            @endforeach
        </select>
        @error('leave_type_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Start date --}}
    <div class="col-sm-6">
        <label for="start_date" class="form-label">Start date <span class="required">*</span></label>
        {{-- TODO: optionally set min / max to the current financial year range --}}
        <input type="date" name="start_date" id="start_date"
                value="{{ old('start_date') }}"
                class="form-control @error('start_date') is-invalid @enderror">
        @error('start_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- End date --}}
    <div class="col-sm-6">
        <label for="end_date" class="form-label">End date <span class="required">*</span></label>
        {{-- TODO: optionally set min / max to the current financial year range --}}
        <input type="date" name="end_date" id="end_date"
                value="{{ old('end_date') }}"
                class="form-control @error('end_date') is-invalid @enderror">
        @error('end_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <div class="form-text mt-0">Both dates must fall in the current financial year and can't overlap a pending or approved leave.</div>
    </div>

    {{-- Reason --}}
    <div class="col-12">
        <label for="reason" class="form-label">Reason <span class="required">*</span></label>
        <textarea name="reason" id="reason" rows="3" maxlength="100"
                    placeholder="e.g. Family function out of town"
                    class="form-control @error('reason') is-invalid @enderror">{{ old('reason') }}</textarea>
        <div class="form-text">Up to 100 characters.</div>
        @error('reason')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>