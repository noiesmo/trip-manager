/**
 * Admin JavaScript for Trip Updates.
 */
(function () {
    'use strict';

    /**
     * Facebook sharing message preview and status.
     */
    function initialiseFacebookSharing() {
        const message = document.getElementById('lap_update_fb_message');
        const preview = document.getElementById('lap-update-fb-preview');
        const shareCheckbox = document.getElementById(
            'lap_update_fb_share_enabled'
        );
        const statusText = document.getElementById(
            'lap-update-fb-status-text'
        );
        const customized = document.getElementById(
            'lap_update_fb_message_customized'
        );
        const resetButton = document.getElementById('lap-update-fb-reset');

        if (
            !message ||
            !preview ||
            !shareCheckbox ||
            !statusText ||
            !customized ||
            !resetButton
        ) {
            return;
        }

        const title = document.getElementById('title');
        const day = document.getElementById('lap_update_day');
        const finish = document.getElementById('lap_update_finish');

        const tripTitle = preview.dataset.tripTitle || 'My Adventure';
        const activitySingular =
            preview.dataset.activitySingular || 'travel day';
        const destination = preview.dataset.destination || '';

        let manuallyEdited = customized.value === '1';

        function updateShareStatus() {
            statusText.textContent = shareCheckbox.checked
                ? 'Ready for review — not published.'
                : 'Not selected.';
        }

        function updateMessage() {
            if (!manuallyEdited) {
                const dayValue = day ? day.value.trim() : '';
                const titleValue = title ? title.value.trim() : '';

                const heading = dayValue
                    ? 'Day ' + dayValue + ' of my ' + tripTitle + '!'
                    : 'Another update from my ' + tripTitle + '!';

                const finishValue = finish ? finish.value.trim() : '';

                message.value =
                    heading + '\n\n' +
                    (titleValue || 'A new trip update') +
                    (
                        finishValue
                            ? '\n\nToday\'s ' + activitySingular +
                              ' ended in ' + finishValue + '.'
                            : ''
                    ) +
                    '\n\nFollow my journey and read the latest updates:\n' +
                    destination;
            }

            preview.textContent = message.value;
        }

        shareCheckbox.addEventListener('change', updateShareStatus);

        message.addEventListener('input', function () {
            manuallyEdited = true;
            customized.value = '1';
            updateMessage();
        });

        resetButton.addEventListener('click', function () {
            manuallyEdited = false;
            customized.value = '0';
            updateMessage();
        });

        if (title) {
            title.addEventListener('input', updateMessage);
        }

        if (day) {
            day.addEventListener('input', updateMessage);
        }

        if (finish) {
            finish.addEventListener('input', updateMessage);
        }

        updateMessage();
    }

    /**
     * Venue reviews and meal photographs.
     */
    function initialiseVenueReviews() {
        if (typeof jQuery === 'undefined') {
            return;
        }

        jQuery(function ($) {
            const container = $('#lap-venue-reviews');

            if (!container.length) {
                return;
            }

            const containerElement = container[0];
            let reviewIndex = parseInt(
                containerElement.dataset.nextReviewIndex || '0',
                10
            );

            if (!Number.isFinite(reviewIndex)) {
                reviewIndex = 0;
            }

            let mealIndexCounter = 0;

            const venueOptionsTemplate = document.getElementById(
                'lap-review-venue-options'
            );

            const venueOptions = venueOptionsTemplate
                ? venueOptionsTemplate.innerHTML
                : '<option value="">Select an existing venue</option>';

            function updateNewVenueFields(row) {
                const select = row.find('.lap-review-venue-select');
                const fields = row.find('.lap-review-new-venue');

                fields.toggle(select.val() === 'new');
            }

            container.on(
                'change',
                '.lap-review-venue-select',
                function () {
                    updateNewVenueFields(
                        $(this).closest('.lap-review-entry')
                    );
                }
            );

            container.on('click', '.lap-review-remove', function () {
                $(this).closest('.lap-review-entry').remove();
            });

            // Add a meal to a venue review.
            container.on('click', '.lap-meal-add', function () {
                const row = $(this).closest('.lap-review-entry');
                const venueSelect = row.find('.lap-review-venue-select');

                const match = (venueSelect.attr('name') || '').match(
                    /lap_update_venue_reviews\[([^\]]+)\]/
                );

                if (!match) {
                    return;
                }

                const currentReviewIndex = match[1];
                const mealIndex = 'new_' + mealIndexCounter++;

                const meal = `
                    <div class="lap-review-meal">

                        <div class="lap-review-field">
                            <label>Meal / Food Ordered</label>
                            <input type="text"
                                name="lap_update_venue_reviews[${currentReviewIndex}][meals][${mealIndex}][name]">
                        </div>

                        <div class="lap-review-field">
                            <label>Meal Rating</label>
                            <select name="lap_update_venue_reviews[${currentReviewIndex}][meals][${mealIndex}][rating]">
                                <option value="">Not rated</option>
                                <option value="5">5 / 5 stars</option>
                                <option value="4">4 / 5 stars</option>
                                <option value="3">3 / 5 stars</option>
                                <option value="2">2 / 5 stars</option>
                                <option value="1">1 / 5 stars</option>
                            </select>
                        </div>

                        <div class="lap-review-field">
                            <label>Meal Feedback</label>
                            <textarea rows="3"
                                name="lap_update_venue_reviews[${currentReviewIndex}][meals][${mealIndex}][feedback]"></textarea>
                        </div>

                        <input type="hidden"
                            class="lap-meal-image-id"
                            name="lap_update_venue_reviews[${currentReviewIndex}][meals][${mealIndex}][image_id]"
                            value="">

                        <div class="lap-meal-image-preview"></div>

                        <button type="button" class="button lap-meal-upload">
                            Choose Meal Photo
                        </button>

                        <button type="button" class="button lap-meal-remove-image">
                            Remove Photo
                        </button>

                        <button type="button" class="button lap-meal-remove">
                            Remove Meal
                        </button>

                    </div>
                `;

                row.find('.lap-review-meals').append(meal);
            });

            // Remove a meal.
            container.on('click', '.lap-meal-remove', function () {
                $(this).closest('.lap-review-meal').remove();
            });

            // Open the WordPress Media Library.
            container.on('click', '.lap-meal-upload', function (event) {
                event.preventDefault();

                if (
                    typeof wp === 'undefined' ||
                    !wp.media
                ) {
                    return;
                }

                const meal = $(this).closest('.lap-review-meal');

                const mediaFrame = wp.media({
                    title: 'Choose Meal Photograph',
                    button: {
                        text: 'Use This Photo'
                    },
                    multiple: false,
                    library: {
                        type: 'image'
                    }
                });

                mediaFrame.on('select', function () {
                    const attachment = mediaFrame
                        .state()
                        .get('selection')
                        .first()
                        .toJSON();

                    meal.find('.lap-meal-image-id').val(attachment.id);

                    const imageUrl = attachment.sizes &&
                        attachment.sizes.medium
                        ? attachment.sizes.medium.url
                        : attachment.url;

                    meal.find('.lap-meal-image-preview').empty().append(
                        $('<img>').attr('src', imageUrl).css({
                            'max-width': '250px',
                            'height': 'auto',
                            'display': 'block',
                            'margin': '10px 0'
                        })
                    );
                });

                mediaFrame.open();
            });

            // Remove a selected meal photograph.
            container.on('click', '.lap-meal-remove-image', function () {
                const meal = $(this).closest('.lap-review-meal');

                meal.find('.lap-meal-image-id').val('');
                meal.find('.lap-meal-image-preview').empty();
            });

            // Add a venue review.
            $('#lap-add-venue-review').on('click', function () {
                const index = reviewIndex++;

                const template = `
                    <div class="lap-review-entry">

                        <h3>Venue Review</h3>

                        <div class="lap-review-field">
                            <label>Venue</label>

                            <select
                                name="lap_update_venue_reviews[${index}][venue_id]"
                                class="lap-review-venue-select">

                                ${venueOptions}

                                <option value="new">+ Add a New Venue</option>

                            </select>
                        </div>

                        <div class="lap-review-new-venue">

                            <div class="lap-review-field">
                                <label>New Venue Name</label>
                                <input type="text"
                                    name="lap_update_venue_reviews[${index}][new_venue_title]">
                            </div>

                            <div class="lap-review-field">
                                <label>Venue Type</label>

                                <select name="lap_update_venue_reviews[${index}][new_venue_type]">
                                    <option value="">Select venue type</option>
                                    <option>Country Pub</option>
                                    <option>Historic Pub</option>
                                    <option>Outback Pub</option>
                                    <option>Roadhouse</option>
                                    <option>Restaurant</option>
                                    <option>Brewery</option>
                                    <option>Hotel Bistro</option>
                                    <option>Other</option>
                                </select>
                            </div>

                            <div class="lap-review-field">
                                <label>Address / Location</label>
                                <input type="text"
                                    name="lap_update_venue_reviews[${index}][new_venue_address]">
                            </div>

                        </div>

                        <div class="lap-review-field">
                            <label>Overall Venue Rating</label>

                            <select name="lap_update_venue_reviews[${index}][rating]">
                                <option value="">Not rated</option>
                                <option value="5">5 / 5 stars</option>
                                <option value="4">4 / 5 stars</option>
                                <option value="3">3 / 5 stars</option>
                                <option value="2">2 / 5 stars</option>
                                <option value="1">1 / 5 stars</option>
                            </select>
                        </div>

                        <div class="lap-review-field">
                            <label>Venue Feedback</label>

                            <textarea rows="4"
                                name="lap_update_venue_reviews[${index}][feedback]"></textarea>
                        </div>

                        <hr>

                        <h4>Meals at this Venue</h4>

                        <div class="lap-review-meals"></div>

                        <button type="button" class="button lap-meal-add">
                            + Add Meal
                        </button>

                        <button type="button"
                            class="button lap-review-remove">
                            Remove Venue Review
                        </button>

                    </div>
                `;

                container.append(template);
            });

            container.find('.lap-review-entry').each(function () {
                updateNewVenueFields($(this));
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initialiseFacebookSharing();
        initialiseVenueReviews();
    });
})();
