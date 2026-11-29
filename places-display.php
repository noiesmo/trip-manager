<?php
if (!defined('ABSPATH')) {
    exit;
}

add_shortcode('aussie_lap_places', function ($atts = array()) {

    $atts = shortcode_atts(
        array(
            'adventure' => '',
        ),
        $atts,
        'aussie_lap_places'
    );

    // Resolve the selected Adventure.
    $adventure_id = function_exists('aussie_lap_get_adventure_id')
        ? aussie_lap_get_adventure_id($atts['adventure'])
        : 0;

    // Never display unfiltered content.
    if (!$adventure_id) {
        return '<p>Please select a valid Adventure for Places to See.</p>';
    }

    // Retrieve only stops belonging to this Adventure.
    $stops = get_posts(array(
        'post_type'      => 'lap_stop',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_key'       => '_lap_day_number',
        'orderby'        => 'meta_value_num',
        'order'          => 'ASC',
        'meta_query'     => array(
            array(
                'key'     => '_lap_adventure_id',
                'value'   => $adventure_id,
                'compare' => '=',
                'type'    => 'NUMERIC',
            ),
        ),
    ));

    if (!$stops) {
        return '<p>No itinerary stops are currently available for this Adventure.</p>';
    }

    ob_start();
    ?>


    <div class="lap-places">

    <?php

    $displayed = 0;
    $previous_destination = '';
    $previous_previous_destination = '';

    foreach ($stops as $stop_index => $stop):
        $stop_id = $stop->ID;

        $day = get_post_meta($stop_id, '_lap_day_number', true);
        $destination = get_post_meta($stop_id, '_lap_destination', true);
        $date = get_post_meta($stop_id, '_lap_date', true);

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

    $pois = array();
    $stay_has_places = false;

    if (!$continued_stay || $first_continued_day) {

        $stay_stop_ids = array($stop_id);

        if ($arrival_day || $first_continued_day) {

            // Include the arrival day when displaying the first Continued Stay day.
            if ($first_continued_day) {
                $stay_stop_ids[] = $stops[$stop_index - 1]->ID;
            }

            // Include all further days at the same destination.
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
                        'type'    => 'NUMERIC'
                    ),
                    array(
                        'key'     => '_lap_adventure_id',
                        'value'   => $adventure_id,
                        'compare' => '=',
                        'type'    => 'NUMERIC',
                    ),
                ),	        'orderby' => 'title',
            'order'   => 'ASC'
        ));

    $stay_has_places = !empty($stay_pois);

    // Arrival days check for attractions but do not display them.
    if (!$arrival_day) {
        $pois = $stay_pois;
    }
}


        // Show higher-priority attractions first.
        usort($pois, function ($a, $b) {
            $order = array('High' => 1, 'Medium' => 2, 'Low' => 3);

            $pa = get_post_meta($a->ID, '_lap_poi_priority', true);
            $pb = get_post_meta($b->ID, '_lap_poi_priority', true);

            return ($order[$pa] ?? 4) <=> ($order[$pb] ?? 4);
        });

        $date_display = $date
            ? date_i18n('j F Y', strtotime($date))
            : '';

        $displayed += count($pois);
    ?>

        <section class="lap-places-day">

            <div class="lap-places-header">
                <h3>
                    Day <?php echo esc_html($day); ?> –
                    <?php echo esc_html($destination); ?>
                </h3>

        <?php if ($arrival_day): ?>
            <span class="lap-continued-stay">
                Arrival Day
            </span>
        <?php endif; ?>

        <?php if ($continued_stay): ?>
            <span class="lap-continued-stay">
                Continued Stay
            </span>
        <?php endif; ?>

                <?php if ($date_display): ?>
                    <small><?php echo esc_html($date_display); ?></small>
                <?php endif; ?>
            </div>

            <div class="lap-places-body">

        <?php if (!$pois): ?>

            <p class="lap-no-places">

        <?php if ($arrival_day): ?>

            <?php if ($stay_has_places): ?>

                Arrival day – no places to see listed.
                See the following day for things to do at
                <?php echo esc_html($destination); ?>.

            <?php else: ?>

                No places to see currently listed for this stay in
                <?php echo esc_html($destination); ?>.

            <?php endif; ?>

        <?php elseif ($continued_stay): ?>
                    No additional places to see listed for this day.

                <?php else: ?>

                    No places to see listed for this day.

                <?php endif; ?>

            </p>

        <?php else: ?>
                <?php foreach ($pois as $poi):

                    $category = get_post_meta(
                        $poi->ID, '_lap_poi_category', true
                    );

                    $priority = get_post_meta(
                        $poi->ID, '_lap_poi_priority', true
                    );

                    $address = get_post_meta(
                        $poi->ID, '_lap_poi_address', true
                    );

                    $access = get_post_meta(
                        $poi->ID, '_lap_poi_access', true
                    );

                    $google = get_post_meta(
                        $poi->ID, '_lap_poi_google_link', true
                    );

                    $website = get_post_meta(
                        $poi->ID, '_lap_poi_website', true
                    );

            $booking_link = get_post_meta(
              $poi->ID, '_lap_poi_booking_link', true
            );
                    $description = trim($poi->post_content);

                    $priority_class = 'lap-priority-' .
                        strtolower($priority);
                ?>

                    <article class="lap-place">

                        <h4>
                            <?php echo esc_html(get_the_title($poi)); ?>

                            <?php if ($priority): ?>
                                <span class="lap-place-priority <?php
                                    echo esc_attr($priority_class);
                                ?>">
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
                            <p><strong>Category:</strong>
                                <?php echo esc_html($category); ?>
                            </p>
                        <?php endif; ?>

                        <?php if ($address): ?>
                            <p><strong>Address:</strong>
                                <?php echo esc_html($address); ?>
                            </p>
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

            </div>
        </section>

    <?php endforeach; ?>

    </div>

    <?php
    return ob_get_clean();
});
