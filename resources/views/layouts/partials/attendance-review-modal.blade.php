<div class="modal fade" id="attendance-review" tabindex="-1" aria-labelledby="attendanceReviewTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            {{-- Placeholder: the action is set from the Review button's data-action. --}}
            <form method="post" action="#">
                @csrf
                @method('PATCH')
                <div class="modal-header border-0 pb-0">
                    <div class="d-flex align-items-center gap-3">
                        <span class="icon-tile tile-blue"><i class="bi bi-clipboard-check"></i></span>
                        <h2 class="modal-title fs-5" id="attendanceReviewTitle">Review request</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <dl class="info-list">
                        <div>
                            <dt>Employee</dt>
                            <dd>
                                <span class="review-name"></span>
                                <span class="d-block cell-muted review-email"></span>
                            </dd>
                        </div>
                        <div>
                            <dt>Work date</dt>
                            <dd class="review-work-date"></dd>
                        </div>
                        <div>
                            <dt>Requested check-in</dt>
                            <dd class="review-check-in"></dd>
                        </div>
                        <div>
                            <dt>Requested check-out</dt>
                            <dd class="review-check-out"></dd>
                        </div>
                        <div>
                            <dt>Reason</dt>
                            <dd class="review-reason text-break"></dd>
                        </div>
                    </dl>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="submit" name="status" value="rejected" class="btn btn-outline-danger">
                        <i class="bi bi-x-lg me-1"></i> Reject
                    </button>
                    <button type="submit" name="status" value="approved" class="btn btn-approve">
                        <i class="bi bi-check-lg me-1"></i> Approve
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
