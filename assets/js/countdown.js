document.addEventListener('DOMContentLoaded', function () {

    const timers = document.querySelectorAll('.aussie-countdown-timer');

    timers.forEach(function (timer) {

        const target = parseInt(timer.dataset.target, 10);

        const daysElement = timer.querySelector('.aussie-countdown-days');
        const hoursElement = timer.querySelector('.aussie-countdown-hours');
        const minutesElement = timer.querySelector('.aussie-countdown-minutes');
        const secondsElement = timer.querySelector('.aussie-countdown-seconds');
        const statusElement = timer.querySelector('.aussie-countdown-status');

        function updateCountdown() {

            const now = Date.now();
            const difference = target - now;

            let totalSeconds;
            let started = false;

            if (difference > 0) {
                totalSeconds = Math.floor(difference / 1000);
            } else {
                totalSeconds = Math.floor((now - target) / 1000);
                started = true;
            }

            const days = Math.floor(totalSeconds / 86400);
            const hours = Math.floor((totalSeconds % 86400) / 3600);
            const minutes = Math.floor((totalSeconds % 3600) / 60);
            const seconds = totalSeconds % 60;

            daysElement.textContent = days;
            hoursElement.textContent = String(hours).padStart(2, '0');
            minutesElement.textContent = String(minutes).padStart(2, '0');
            secondsElement.textContent = String(seconds).padStart(2, '0');

            if (started) {
                statusElement.textContent = 'OUR ADVENTURE HAS BEGUN!';
            } else {
                statusElement.textContent = 'Counting down to our adventure';
            }
        }

        updateCountdown();
        window.setInterval(updateCountdown, 1000);
    });

});
