import * as bootstrap from 'bootstrap';

// Offboard modal: fill the form action, name and min leaving date from the clicked button.
const offboardModal = document.getElementById('offboardModal');

if (offboardModal) {
    offboardModal.addEventListener('show.bs.modal', (event) => {
        const button = event.relatedTarget;
        offboardModal.querySelector('form').action = button.dataset.action;
        offboardModal.querySelector('.employee-name').textContent = button.dataset.name;
        offboardModal.querySelector('input[name="date_of_leaving"]').min = button.dataset.joining;
    });
}

// Attendance review modal: fill the form action and request details from the clicked Review button.
const reviewModal = document.getElementById('attendance-review');

if (reviewModal) {
    reviewModal.addEventListener('show.bs.modal', (event) => {
        const data = event.relatedTarget.dataset;
        reviewModal.querySelector('form').action = data.action;
        reviewModal.querySelector('.review-name').textContent = data.name;
        reviewModal.querySelector('.review-email').textContent = data.email;
        reviewModal.querySelector('.review-work-date').textContent = data.workDate;
        reviewModal.querySelector('.review-check-in').textContent = data.checkIn;
        reviewModal.querySelector('.review-check-out').textContent = data.checkOut;
        reviewModal.querySelector('.review-reason').textContent = data.reason;
    });
}

// Attendance correction request modal: fill the form action and work date from the clicked button.
const correctionModal = document.getElementById('request-correction');

if (correctionModal) {
    correctionModal.addEventListener('show.bs.modal', (event) => {
        const data = event.relatedTarget.dataset;
        correctionModal.querySelector('form').action = data.action;
        correctionModal.querySelector('.correction-work-date').textContent = data.workDate;
    });
}

// Show / hide password: <button data-password-toggle="#inputId">
document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.querySelector(button.dataset.passwordToggle);
    if (!input) return;

    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        button.querySelector('.bi')?.classList.toggle('bi-eye', !show);
        button.querySelector('.bi')?.classList.toggle('bi-eye-slash', show);
    });
});

// Enable Bootstrap tooltips: <span data-bs-toggle="tooltip" title="...">
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));

// add check-in / check-out digital clock
const clock = document.getElementById('attendance-time');
if(clock) {
    const updateClock = () => {
        const now = new Date();
        clock.textContent = now.toLocaleTimeString('en-IN', {
            timeZone: 'Asia/Kolkata',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true,
        });
    }
    updateClock();
    setInterval(updateClock, 1000);
}
