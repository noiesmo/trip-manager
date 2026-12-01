<?php
if (!defined('ABSPATH')) {
    exit;
}

add_shortcode('aussie_lap_itinerary', function ($atts = array()) {

    $atts = shortcode_atts(
        array(
            'adventure' => '',
            'accordion' => 'false',
        ),
        $atts,
        'aussie_lap_itinerary'
    );

    // Enable day accordions only when explicitly requested.
    $accordion = filter_var($atts['accordion'], FILTER_VALIDATE_BOOLEAN);

    // Resolve the selected Adventure.
    $adventure_id = function_exists('aussie_lap_get_adventure_id')
        ? aussie_lap_get_adventure_id($atts['adventure'])
        : 0;

    // Never display unfiltered content.
    if (!$adventure_id) {
        return '<p>Please select a valid Adventure for this itinerary.</p>';
    }

    // Retrieve only itinerary stops belonging to this Adventure.

    $stops = get_posts(array(
        'post_type'      => 'lap_stop',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_query'     => array(
            array(
                'key'     => '_lap_adventure_id',
                'value'   => $adventure_id,
                'compare' => '=',
                'type'    => 'NUMERIC',
            ),
        ),
    ));

    // Sort by the displayed day number, falling back to the original
    // day number for itinerary stops created before rescheduling.
    usort($stops, function ($a, $b) {
        $day_a = get_post_meta($a->ID, '_lap_display_day_number', true);
        $day_b = get_post_meta($b->ID, '_lap_display_day_number', true);

        if ($day_a === '') {
            $day_a = get_post_meta($a->ID, '_lap_day_number', true);
        }

        if ($day_b === '') {
            $day_b = get_post_meta($b->ID, '_lap_day_number', true);
        }

        $comparison = (int) $day_a <=> (int) $day_b;

        return $comparison !== 0
            ? $comparison
            : ($a->ID <=> $b->ID);
    });

    if (!$stops) {
        return '<p>The itinerary is currently unavailable.</p>';
    }

    ob_start();
    ?>


    <?php
    $trip_details = function_exists('aussie_lap_get_trip_details')
        ? aussie_lap_get_trip_details($adventure_id)
        : array();

    $distance_unit = in_array(
        $trip_details['distance_unit'] ?? 'km',
        array('km', 'mi'),
        true
    ) ? $trip_details['distance_unit'] : 'km';

    $accommodation_currency = preg_match(
        '/^[A-Z]{3}$/',
        $trip_details['accommodation_currency'] ?? ''
    ) ? $trip_details['accommodation_currency'] : 'AUD';

    ?>

    <div class="lap-itinerary">


    <?php
    $current_location = '';

    foreach ($stops as $stop):

        $id = $stop->ID;

        $get = function ($key) use ($id) {
            return get_post_meta($id, '_lap_' . $key, true);
        };

        $day = get_post_meta($id, '_lap_display_day_number', true);
        if ($day === '') {
            $day = $get('day_number');
        }
        $change_note = $get('itinerary_change_note');
        $date        = $get('date');
        $start       = $get('start');
        $destination = $get('destination');
        $distance    = $get('distance');
        $day_type    = $get('day_type');

        // Preserve compatibility with entries created before Day Type existed.
        $allowed_day_types = array(
            'Travel Day',
            'Rest Day',
            'At Sea',
            'Port Day',
            'Activity Day'
        );

        if (!in_array($day_type, $allowed_day_types, true)) {
            $legacy_non_travel = get_post_meta(
                $id,
                '_lap_non_travel_day',
                true
            );
            $day_type = ($legacy_non_travel === '1')
                ? 'Rest Day'
                : 'Travel Day';
        }

        $rest = ($day_type === 'Rest Day');
        $non_travel = in_array(
            $day_type,
            array('Rest Day', 'At Sea'),
            true
        );
	$google_link = $get('google_link');

        // Carry the last arrival location forward on rest days.
        if ($destination !== '') {
            if ($day_type !== 'At Sea') {
                $current_location = $destination;
            }
        } elseif ($rest) {
            $destination = $current_location;
        } elseif ($day_type === 'At Sea') {
            $destination = 'At Sea';
        }
        $route       = $get('route_deviations');
        $notes       = $get('travel_notes');
        $fuel        = $get('fuel_stops');
        $petrol      = $get('petrol_stop');
        $fuel_distance = $get('petrol_distance');

        $accommodation = $get('accommodation');
        $accommodation_type = $get('accommodation_type');
        $private = (
            strtolower(trim($accommodation_type)) === 'private' ||
            stripos($accommodation, 'private accommodation') !== false
        );

        $cost = $get('accommodation_cost');

        $date_display = $date
            ? date_i18n('j F Y', strtotime($date))
            : '';

    ?>
	<?php if ($accordion): ?>
        <details class="lap-day lap-day-accordion">
            <summary class="lap-day-header">
                <h3>
                    Day <?php echo esc_html($day); ?> –
                    <?php echo esc_html($destination); ?>
                </h3>
                <?php if ($date_display): ?>
                    <span><?php echo esc_html($date_display); ?></span>
                <?php endif; ?>
            </summary>

            <?php if ($change_note): ?>
            <div class="lap-delay-notice">
                <strong>TRIP DELAY – DAY <?php echo esc_html($day); ?></strong>
                <p><?php echo esc_html($change_note); ?></p>
            </div>
            <?php endif; ?>

        <?php else: ?>

            <article class="lap-day">
                <div class="lap-day-header">
                    <h3>
                        Day <?php echo esc_html($day); ?> –
                        <?php echo esc_html($destination); ?>
                    </h3>
                    <?php if ($date_display): ?>
                        <span><?php echo esc_html($date_display); ?></span>
                    <?php endif; ?>
                </div>

                <?php if ($change_note): ?>
                <div class="lap-delay-notice">
                    <strong>TRIP DELAY – DAY <?php echo esc_html($day); ?></strong>
                    <p><?php echo esc_html($change_note); ?></p>
                </div>
                <?php endif; ?>

        <?php endif; ?>

            <div class="lap-day-body">

<?php
$day_type_labels = array(
    'Travel Day'   => 'Travel Day',
    'Rest Day'     => 'Rest Day – No Planned Travel',
    'At Sea'       => 'At Sea – Cruise Ship Day',
    'Port Day'     => 'Port Day – Shore Visit',
    'Activity Day' => 'Activity Day'
);
?>

<span class="lap-rest-badge">
    <?php echo esc_html($day_type_labels[$day_type]); ?>
</span>

<?php if (!$non_travel): ?>

    <p>
        <span class="lap-day-label">Route:</span>
        <?php echo esc_html($start); ?>
        &rarr;
        <?php echo esc_html($destination); ?>
    </p>

    <?php if ($google_link && esc_url($google_link)): ?>
        <p>
            <a class="lap-google-route"
               href="<?php echo esc_url($google_link); ?>"
               target="_blank"
               rel="noopener noreferrer">
                📍 View Route in Google Maps
            </a>
        </p>
    <?php endif; ?>

    <?php if ($distance !== ''): ?>
        <p>
            <span class="lap-day-label">Distance:</span>
            <?php echo esc_html($distance); ?> <?php echo esc_html($distance_unit); ?>
        </p>
    <?php endif; ?>

<?php endif; ?>

             <?php if ($route): ?>
                    <p>
                        <span class="lap-day-label">Route Notes:</span>
                        <?php echo esc_html($route); ?>
                    </p>
                <?php endif; ?>

                <?php if ($notes): ?>
                    <p><?php echo esc_html($notes); ?></p>
                <?php endif; ?>

                <?php if ($fuel || $petrol): ?>
                    <p>
                        <span class="lap-day-label">Fuel:</span>
                        <?php echo esc_html($fuel ?: $petrol); ?>
                        <?php if ($fuel_distance !== ''): ?>
                            (<?php echo esc_html($fuel_distance); ?> <?php echo esc_html($distance_unit); ?>)
                        <?php endif; ?>
                    </p>
                <?php endif; ?>

                <?php if ($accommodation): ?>

                    <p>
                        <span class="lap-day-label">Overnight Accommodation:</span>
                        <?php echo esc_html($accommodation); ?>
                        <?php if ($accommodation_type && !$private): ?>
                            – <?php echo esc_html($accommodation_type); ?>
                        <?php endif; ?>
                    </p>

                    <?php if (!$private): ?>

                        <?php if ($cost !== ''): ?>
                            <p>
                                <span class="lap-day-label">Estimated cost:</span>
                                <?php echo esc_html($accommodation_currency); ?> <?php echo esc_html(number_format((float)$cost, 2)); ?>
                            </p>
                        <?php endif; ?>

                        <?php
                        $website = $get('accommodation_website');
                        $booking = $get('accommodation_booking');
                        ?>

                        <?php if ($website && esc_url($website)): ?>
                            <p>
                                <a href="<?php echo esc_url($website); ?>"
                                   target="_blank" rel="noopener noreferrer">
                                    Accommodation website
                                </a>
                            </p>
                        <?php endif; ?>

                        <?php if ($booking && esc_url($booking)): ?>
                            <p>
                                <a href="<?php echo esc_url($booking); ?>"
                                   target="_blank" rel="noopener noreferrer">
                                    Booking information
                                </a>
                            </p>
                        <?php endif; ?>

                    <?php endif; ?>

                <?php endif; ?>



                <?php
                // Display GPX activities attached to this itinerary day.
                if (
                    !empty($trip_details['enable_gpx_tracks']) &&
                    function_exists('aussie_lap_sanitize_gpx_attachment_ids')
                ):
                    $stop_gpx_ids = aussie_lap_sanitize_gpx_attachment_ids(
                        get_post_meta($id, '_aussie_lap_stop_gpx_ids', true)
                    );
                ?>

                    <?php if (!empty($stop_gpx_ids)): ?>
                        <div class="lap-day-gpx-activities">
                            <h4>Tracks &amp; Activities</h4>

                            <?php foreach ($stop_gpx_ids as $gpx_id): ?>
                                <?php
                                $gpx_title = get_the_title($gpx_id);
                                $gpx_key = sanitize_key('stop-' . $id . '-' . $gpx_id);
                                ?>
                                <p>
                                    <button
                                        type="button"
                                        class="aussie-lap-gpx-view-button"
                                        data-gpx-track-key="<?php echo esc_attr($gpx_key); ?>">
                                        View <?php echo esc_html($gpx_title ?: 'GPX Activity'); ?> on Map
                                    </button>
                                </p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                <?php endif; ?>

            </div>

        <?php if ($accordion): ?>
        </details>
        <?php else: ?>
        </article>
        <?php endif; ?>

    <?php endforeach; ?>

    </div>

    <?php
    return ob_get_clean();
});
