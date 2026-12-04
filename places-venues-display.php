<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render one venue card for the combined Places & Venues display.
 */
function aussie_lap_render_combined_venue($venue, $distance_unit, $adventure_id) {

    $id = $venue->ID;

    $type      = get_post_meta($id, '_lap_venue_type', true);
    $stop_id   = get_post_meta($id, '_lap_venue_stop_id', true);
    $address   = get_post_meta($id, '_lap_venue_address', true);
    $phone     = get_post_meta($id, '_lap_venue_phone', true);
    $website   = get_post_meta($id, '_lap_venue_website', true);
    $google    = get_post_meta($id, '_lap_venue_google_link', true);
    $latitude  = get_post_meta($id, '_lap_venue_latitude', true);
    $longitude = get_post_meta($id, '_lap_venue_longitude', true);
    $food      = get_post_meta($id, '_lap_venue_food', true);
    $distance  = get_post_meta($id, '_lap_venue_distance', true);

    $google_directions_url = '';

    if ($google && esc_url($google)) {
        $google_directions_url = $google;
    } elseif (is_numeric($latitude) && is_numeric($longitude)) {
        $google_directions_url = 'https://www.google.com/maps/dir/?api=1&destination=' .
            rawurlencode($latitude . ',' . $longitude);
    } elseif ($address) {
        $google_directions_url = 'https://www.google.com/maps/dir/?api=1&destination=' .
            rawurlencode($address);
    } else {
        $google_directions_url = 'https://www.google.com/maps/search/?api=1&query=' .
            rawurlencode(get_the_title($id));
    }

    $day = '';
    $destination = '';

    if (
        $stop_id &&
        aussie_lap_stop_belongs_to_adventure($stop_id, $adventure_id)
    ) {
        $day = get_post_meta($stop_id, '_lap_day_number', true);
        $destination = get_post_meta($stop_id, '_lap_destination', true);
    }
    ?>
    <article class="lap-venue-card" id="lap-venue-<?php echo esc_attr($id); ?>">

        <?php if (has_post_thumbnail($id)): ?>
            <?php
            echo get_the_post_thumbnail(
                $id,
                'large',
                array(
                    'loading' => 'lazy',
                    'alt' => esc_attr(get_the_title($id))
                )
            );
            ?>
        <?php else: ?>
            <div class="lap-venue-no-image">
                Venue photograph coming soon
            </div>
        <?php endif; ?>

        <div class="lap-venue-content">

            <h3><?php echo esc_html(get_the_title($id)); ?></h3>

            <?php if ($type): ?>
                <span class="lap-venue-type">
                    <?php echo esc_html($type); ?>
                </span>
            <?php endif; ?>

            <?php if ($day || $destination): ?>
                <div class="lap-venue-day">
                    <?php if ($day): ?>
                        Day <?php echo esc_html($day); ?>
                    <?php endif; ?>
                    <?php if ($destination): ?>
                        – <?php echo esc_html($destination); ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($address): ?>
                <p><strong>Location:</strong> <?php echo esc_html($address); ?></p>
            <?php endif; ?>

            <?php if ($distance !== ''): ?>
                <p>
                    <strong>Distance from accommodation:</strong>
                    <?php echo esc_html($distance); ?>
                    <?php echo esc_html($distance_unit); ?>
                </p>
            <?php endif; ?>

            <?php if ($venue->post_excerpt): ?>
                <div class="lap-venue-description">
                    <?php echo wp_kses_post(wpautop($venue->post_excerpt)); ?>
                </div>
            <?php endif; ?>

            <?php if ($food): ?>
                <p><strong>Food &amp; Dining:</strong></p>
                <p><?php echo esc_html($food); ?></p>
            <?php endif; ?>

            <?php if ($venue->post_content): ?>
                <div class="lap-venue-description">
                    <?php
                    echo wp_kses_post(
                        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Uses the WordPress core the_content filter.
                        apply_filters('the_content', $venue->post_content)
                    );
                    ?>
                </div>
            <?php endif; ?>

            <div class="lap-venue-links">

                <?php if ($google_directions_url): ?>
                    <a href="<?php echo esc_url($google_directions_url); ?>"
                       target="_blank" rel="noopener noreferrer">
                        Google Maps directions
                    </a>
                <?php endif; ?>

                <?php if ($website && esc_url($website)): ?>
                    <a href="<?php echo esc_url($website); ?>"
                       target="_blank" rel="noopener noreferrer">
                        Official website
                    </a>
                <?php endif; ?>

                <?php if ($phone): ?>
                    <a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $phone)); ?>">
                        Call <?php echo esc_html($phone); ?>
                    </a>
                <?php endif; ?>

            </div>
        </div>
    </article>
    <?php
}


/**
 * Combined daily Places & Venues accordion.
 *
 * Shortcode:
 * [aussie_lap_places_venues adventure="around-australia"]
 */
add_shortcode('aussie_lap_places_venues', function ($atts = array()) {

    $atts = shortcode_atts(
        array('adventure' => ''),
        $atts,
        'aussie_lap_places_venues'
    );

    $adventure_id = function_exists('aussie_lap_get_adventure_id')
        ? aussie_lap_get_adventure_id($atts['adventure'])
        : 0;

    if (!$adventure_id) {
        return '<p>Please select a valid Adventure for Places and Venues.</p>';
    }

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

    // Sort stops by effective display day, falling back to the original day.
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

        return $comparison !== 0 ? $comparison : ($a->ID <=> $b->ID);
    });

    if (!$stops) {
        return '<p>No itinerary stops are currently available for this Adventure.</p>';
    }

    $trip_details = function_exists('aussie_lap_get_trip_details')
        ? aussie_lap_get_trip_details($adventure_id)
        : array();

    $distance_unit = in_array(
        $trip_details['distance_unit'] ?? 'km',
        array('km', 'mi'),
        true
    ) ? ($trip_details['distance_unit'] ?? 'km') : 'km';

    $venues = get_posts(array(
        'post_type'      => 'lap_venue',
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

    if (function_exists('aussie_lap_sort_venues_by_route')) {
        aussie_lap_sort_venues_by_route($venues);
    }

    // Group venues by their associated itinerary stop.
    $venues_by_stop = array();
    $other_venues = array();

    foreach ($venues as $venue) {
        $venue_stop_id = (int) get_post_meta(
            $venue->ID,
            '_lap_venue_stop_id',
            true
        );

        if (
            $venue_stop_id &&
            aussie_lap_stop_belongs_to_adventure($venue_stop_id, $adventure_id)
        ) {
            $venues_by_stop[$venue_stop_id][] = $venue;
        } else {
            $other_venues[] = $venue;
        }
    }

    ob_start();
    ?>

    <div class="lap-places-venues lap-venues">


        <div
            id="lap-venues-map"
            class="lap-venues-map"
            role="region"
            aria-label="Map showing Places to See and food and drink venues along the trip">
        </div>

        <p class="lap-venues-map-note">
            <strong>Map legend:</strong>
            Blue line – planned itinerary overview.
            Blue markers – Places to See.
            Orange markers – food and drink venues.
            Select a marker to view its details.
            The route line is not a turn-by-turn navigation route.
            Map data © OpenStreetMap contributors.
        </p>

        <?php
        $previous_destination = '';
        $previous_previous_destination = '';

        foreach ($stops as $stop_index => $stop):

            $stop_id = $stop->ID;
            $day = get_post_meta($stop_id, '_lap_display_day_number', true);
            if ($day === '') {
                $day = get_post_meta($stop_id, '_lap_day_number', true);
            }

            $change_note = get_post_meta(
                $stop_id,
                '_lap_itinerary_change_note',
                true
            );

            $destination = get_post_meta($stop_id, '_lap_destination', true);
            $date = get_post_meta($stop_id, '_lap_date', true);
            $day_type = get_post_meta($stop_id, '_lap_day_type', true);

            $current_destination = strtolower(trim($destination));

            $continued_stay = (
                $previous_destination !== '' &&
                $current_destination !== '' &&
                $current_destination === $previous_destination
            );

            $next_destination = '';

            if (isset($stops[$stop_index + 1])) {
                $next_destination = strtolower(trim(
                    get_post_meta(
                        $stops[$stop_index + 1]->ID,
                        '_lap_destination',
                        true
                    )
                ));
            }

            $arrival_day = (
                !$continued_stay &&
                $current_destination !== '' &&
                $current_destination === $next_destination
            );

            $first_continued_day = (
                $continued_stay &&
                $previous_previous_destination !== $current_destination
            );

            $previous_previous_destination = $previous_destination;
            $previous_destination = $current_destination;

            // Preserve the existing Places display's multi-day stay logic.
            $pois = array();
            $stay_has_places = false;

            if (!$continued_stay || $first_continued_day) {

                $stay_stop_ids = array($stop_id);

                if ($arrival_day || $first_continued_day) {

                    if ($first_continued_day && isset($stops[$stop_index - 1])) {
                        $stay_stop_ids[] = $stops[$stop_index - 1]->ID;
                    }

                    for ($i = $stop_index + 1; $i < count($stops); $i++) {

                        $future_destination = strtolower(trim(
                            get_post_meta(
                                $stops[$i]->ID,
                                '_lap_destination',
                                true
                            )
                        ));

                        if ($future_destination !== $current_destination) {
                            break;
                        }

                        $stay_stop_ids[] = $stops[$i]->ID;
                    }
                }

                $stay_pois = get_posts(array(
                    'post_type'      => 'lap_poi',
                    'post_status'    => 'publish',
                    'posts_per_page' => -1,
                    'meta_query'     => array(
                        'relation' => 'AND',
                        array(
                            'key'     => '_lap_poi_stop_id',
                            'value'   => $stay_stop_ids,
                            'compare' => 'IN',
                            'type'    => 'NUMERIC',
                        ),
                        array(
                            'key'     => '_lap_adventure_id',
                            'value'   => $adventure_id,
                            'compare' => '=',
                            'type'    => 'NUMERIC',
                        ),
                    ),
                    'orderby' => 'title',
                    'order'   => 'ASC',
                ));

                $stay_has_places = !empty($stay_pois);

                if (!$arrival_day) {
                    $pois = $stay_pois;
                }
            }

            usort($pois, function ($a, $b) {
                $order = array('High' => 1, 'Medium' => 2, 'Low' => 3);

                $pa = get_post_meta($a->ID, '_lap_poi_priority', true);
                $pb = get_post_meta($b->ID, '_lap_poi_priority', true);

                return ($order[$pa] ?? 4) <=> ($order[$pb] ?? 4);
            });

            $date_display = $date
                ? date_i18n('j F Y', strtotime($date))
                : '';

            $day_venues = $venues_by_stop[$stop_id] ?? array();
        ?>

            <details class="lap-day lap-day-accordion lap-combined-day">

                <summary class="lap-day-header">
                    <h3>
                        Day <?php echo esc_html($day); ?> –
                        <?php echo esc_html($destination); ?>
                    </h3>

                    <?php if ($day_type !== ''): ?>
                        <span class="lap-day-type"><?php echo esc_html($day_type); ?></span>
                    <?php endif; ?>

                    <?php if ($arrival_day): ?>
                        <span class="lap-continued-stay">Arrival Day</span>
                    <?php endif; ?>

                    <?php if ($continued_stay): ?>
                        <span class="lap-continued-stay">Continued Stay</span>
                    <?php endif; ?>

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

                <div class="lap-combined-day-body">

                    <section class="lap-combined-section lap-combined-places">
                        <h4>Places to See</h4>

                        <?php if (!$pois): ?>
                            <p class="lap-no-places">
                                <?php if ($arrival_day): ?>

                                    <?php if ($stay_has_places): ?>
                                        Arrival day – no places to see listed.
                                        See the following day for things to do at
                                        <?php echo esc_html($destination); ?>.
                                    <?php else: ?>
                                        No places to see currently listed for this
                                        stay in <?php echo esc_html($destination); ?>.
                                    <?php endif; ?>

                                <?php elseif ($continued_stay): ?>
                                    No additional places to see listed for this day.
                                <?php else: ?>
                                    No places to see listed for this day.
                                <?php endif; ?>
                            </p>
                        <?php else: ?>

                            <?php foreach ($pois as $poi):

                                $category = get_post_meta($poi->ID, '_lap_poi_category', true);
                                $priority = get_post_meta($poi->ID, '_lap_poi_priority', true);
                                $address = get_post_meta($poi->ID, '_lap_poi_address', true);
                                $access = get_post_meta($poi->ID, '_lap_poi_access', true);
                                $google = get_post_meta($poi->ID, '_lap_poi_google_link', true);
                                $website = get_post_meta($poi->ID, '_lap_poi_website', true);
                                $booking_link = get_post_meta($poi->ID, '_lap_poi_booking_link', true);
                                $description = trim($poi->post_content);
                                $priority_class = 'lap-priority-' . strtolower($priority);
                            ?>

                                <article class="lap-place" id="lap-place-<?php echo esc_attr($poi->ID); ?>">
                                    <h4>
                                        <?php echo esc_html(get_the_title($poi)); ?>

                                        <?php if ($priority): ?>
                                            <span class="lap-place-priority <?php echo esc_attr($priority_class); ?>">
                                                <?php echo esc_html($priority); ?> Priority
                                            </span>
                                        <?php endif; ?>
                                    </h4>

                                    <?php if ($description): ?>
                                        <div class="lap-place-description">
                                            <?php echo wp_kses_post(wpautop($description)); ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($category): ?>
                                        <p><strong>Category:</strong> <?php echo esc_html($category); ?></p>
                                    <?php endif; ?>

                                    <?php if ($address): ?>
                                        <p><strong>Address:</strong> <?php echo esc_html($address); ?></p>
                                    <?php endif; ?>

                                    <?php if ($access): ?>
                                        <p><?php echo esc_html($access); ?></p>
                                    <?php endif; ?>

                                    <div class="lap-place-links">
                                        <?php if ($google && esc_url($google)): ?>
                                            <a href="<?php echo esc_url($google); ?>"
                                               target="_blank" rel="noopener noreferrer">
                                                Google Maps directions
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($website && esc_url($website)): ?>
                                            <a href="<?php echo esc_url($website); ?>"
                                               target="_blank" rel="noopener noreferrer">
                                                Official website
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($booking_link && esc_url($booking_link)): ?>
                                            <a href="<?php echo esc_url($booking_link); ?>"
                                               target="_blank" rel="noopener noreferrer">
                                                Booking Link
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </article>

                            <?php endforeach; ?>

                        <?php endif; ?>
                    </section>

                    <section class="lap-combined-section lap-combined-venues">
                        <h4>Food &amp; Drink Venues</h4>

                        <?php if (!$day_venues): ?>
                            <p class="lap-venues-empty">
                                No food and drink venues currently listed for this day.
                            </p>
                        <?php else: ?>
                            <div class="lap-venues-grid">
                                <?php foreach ($day_venues as $venue): ?>
                                    <?php
                                    aussie_lap_render_combined_venue(
                                        $venue,
                                        $distance_unit,
                                        $adventure_id
                                    );
                                    ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>

                </div>
            </details>

        <?php endforeach; ?>

        <?php if ($other_venues): ?>
            <details class="lap-day lap-day-accordion lap-combined-day">
                <summary class="lap-day-header">
                    <h3>Other Venues</h3>
                </summary>

                <div class="lap-combined-day-body">
                    <section class="lap-combined-section lap-combined-venues">
                        <h4>Food &amp; Drink Venues</h4>

                        <div class="lap-venues-grid">
                            <?php foreach ($other_venues as $venue): ?>
                                <?php
                                aussie_lap_render_combined_venue(
                                    $venue,
                                    $distance_unit,
                                    $adventure_id
                                );
                                ?>
                            <?php endforeach; ?>
                        </div>
                    </section>
                </div>
            </details>
        <?php endif; ?>

    </div>

    <?php
    return ob_get_clean();
});
