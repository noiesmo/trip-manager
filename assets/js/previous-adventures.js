(function () {
    'use strict';

    function initialisePreviousMaps() {

        document.querySelectorAll('.lap-previous-map').forEach(function (mapElement) {

            if (mapElement.dataset.initialised === 'true') {
                return;
            }

            mapElement.dataset.initialised = 'true';

            if (typeof L === 'undefined') {
                console.error('Previous Adventures: Leaflet is unavailable.');
                return;
            }

            var points;

            try {
                points = JSON.parse(mapElement.dataset.mapPoints || '[]');
            } catch (error) {
                console.error('Previous Adventures: Invalid map data.', error);
                return;
            }

            if (!points.length) {
                return;
            }

            var map = L.map(mapElement);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(map);

            var markers = L.markerClusterGroup();
            var bounds = [];

            points.forEach(function (point) {

                var latitude = Number(point.latitude);
                var longitude = Number(point.longitude);

                if (
                    !Number.isFinite(latitude) ||
                    !Number.isFinite(longitude) ||
                    latitude < -90 ||
                    latitude > 90 ||
                    longitude < -180 ||
                    longitude > 180
                ) {
                    return;
                }

                var marker = L.marker([latitude, longitude]);

                marker.bindPopup(
                    '<strong>' + escapeHtml(point.title || 'Photo') + '</strong>'
                );

                marker.on('click', function () {

                    var target = document.getElementById(
                        'lap-previous-media-' + point.post_id
                    );

                    if (!target) {
                        return;
                    }

                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });

                    target.classList.add('is-map-highlighted');

                    window.setTimeout(function () {
                        target.classList.remove('is-map-highlighted');
                    }, 2500);
                });

                markers.addLayer(marker);
                bounds.push([latitude, longitude]);
            });

            map.addLayer(markers);

            if (bounds.length === 1) {
                map.setView(bounds[0], 15);
            } else if (bounds.length > 1) {
                map.fitBounds(bounds, {
                    padding: [35, 35],
                    maxZoom: 15
                });
            } else {
                map.setView([0, 0], 2);
            }

            var section = mapElement.closest('.lap-previous-map-section');

            if (!section) {
                return;
            }

            var toggle = section.querySelector('.lap-previous-map-toggle');

            if (toggle) {

                toggle.addEventListener('click', function () {

                    var currentlyHidden = mapElement.classList.contains('is-hidden');

                    if (currentlyHidden) {

                        mapElement.classList.remove('is-hidden');

                        toggle.textContent = 'Hide Photo Map';
                        toggle.setAttribute('aria-expanded', 'true');

                        window.setTimeout(function () {
                            map.invalidateSize();
                        }, 100);

                    } else {

                        mapElement.classList.add('is-hidden');

                        toggle.textContent = 'Show Photo Map';
                        toggle.setAttribute('aria-expanded', 'false');
                    }
                });
            }

        });
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function (character) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[character];
        });
    }


    function initialisePreviousLightboxes() {

        document.querySelectorAll('.lap-previous-adventure').forEach(function (root) {

            var lightbox = root.querySelector('.lap-previous-lightbox');

            if (!lightbox || lightbox.dataset.initialised) {
                return;
            }

            lightbox.dataset.initialised = 'true';

            var triggers = Array.from(
                root.querySelectorAll('.lap-previous-photo-trigger')
            );

            var image = lightbox.querySelector('.lap-previous-lightbox-image');
            var caption = lightbox.querySelector('.lap-previous-lightbox-caption');
            var closeButton = lightbox.querySelector('.lap-previous-lightbox-close');
            var previousButton = lightbox.querySelector('.lap-previous-lightbox-prev');
            var nextButton = lightbox.querySelector('.lap-previous-lightbox-next');

            var currentIndex = -1;
            var lastTrigger = null;

            /* Make video entries span the full gallery width. */
            root.querySelectorAll('.lap-previous-item').forEach(function (item) {
                if (item.querySelector('.lap-previous-video')) {
                    item.classList.add('lap-previous-item-video');
                }
            });

            if (!image || !caption || !closeButton || !previousButton || !nextButton) {
                return;
            }

            function showPhoto(index) {

                if (!triggers.length) {
                    return;
                }

                currentIndex = (index + triggers.length) % triggers.length;

                var trigger = triggers[currentIndex];
                var thumbnail = trigger.querySelector('img');

                image.src = trigger.getAttribute('data-full-src') || '';
                image.alt = thumbnail
                    ? thumbnail.alt
                    : (trigger.getAttribute('data-title') || 'Adventure photo');

                var title = trigger.getAttribute('data-title') || '';
                var date = trigger.getAttribute('data-date') || '';

                caption.textContent = [date, title].filter(Boolean).join(' — ');

                lightbox.classList.add('is-open');
                lightbox.setAttribute('aria-hidden', 'false');
                document.body.classList.add('lap-previous-lightbox-open');

                closeButton.focus();
            }

            function closeLightbox() {

                if (!lightbox.classList.contains('is-open')) {
                    return;
                }

                lightbox.classList.remove('is-open');
                lightbox.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('lap-previous-lightbox-open');

                image.src = '';
                caption.textContent = '';

                if (lastTrigger) {
                    lastTrigger.focus();
                }
            }

            triggers.forEach(function (trigger, index) {

                trigger.addEventListener('click', function () {
                    lastTrigger = trigger;
                    showPhoto(index);
                });

            });

            closeButton.addEventListener('click', closeLightbox);

            previousButton.addEventListener('click', function () {
                showPhoto(currentIndex - 1);
            });

            nextButton.addEventListener('click', function () {
                showPhoto(currentIndex + 1);
            });

            lightbox.addEventListener('click', function (event) {
                if (event.target === lightbox) {
                    closeLightbox();
                }
            });

            document.addEventListener('keydown', function (event) {

                if (!lightbox.classList.contains('is-open')) {
                    return;
                }

                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeLightbox();
                } else if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    showPhoto(currentIndex - 1);
                } else if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    showPhoto(currentIndex + 1);
                }

            });

        });
    }

    function initialisePreviousAdventures() {
        initialisePreviousMaps();
        initialisePreviousLightboxes();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialisePreviousAdventures);
    } else {
        initialisePreviousAdventures();
    }

})();
