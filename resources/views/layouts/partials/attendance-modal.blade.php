<div class="modal fade" id="attendance-clock" tabindex="-1" aria-labelledby="attendanceModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="attendanceModalTitle">Attendance</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <div id="attendance-time" class="display-6"></div>
            </div>
            <div class="modal-footer">
                <form action="{{ route('attendance.checkin') }}" method="post">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary" 
                    @disabled($todayAttendance !== null)>Check-In</button>
                </form>
                <form action="{{ route('attendance.checkout') }}" method="post">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger" 
                    @disabled($todayAttendance === null || $todayAttendance->check_out_time !== null)>Check-Out</button>
                </form>
            </div>
        </div>
    </div>
</div>