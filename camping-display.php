<?php
/**
 * Public Camping Adventure page.
 *
 * Usage: [camping_adventure adventure="123"]
 */

if (!defined('ABSPATH')) {
    exit;
}

function noiesmo_camping_adventure_shortcode($atts = array()) {

    $atts = shortcode_atts(
        array('adventure' => ''),
        $atts,
        'camping_adventure'
    );

    $adventure_id = function_exists('aussie_lap_get_adventure_id')
        ? aussie_lap_get_adventure_id($atts['adventure'])
        : 0;

    if (!$adventure_id) {
        return '<p>Please select a valid Camping Adventure.</p>';
    }

    $adventure = get_post($adventure_id);

    if (!$adventure || $adventure->post_status !== 'publish') {
        return '<p>This Camping Adventure is not available.</p>';
    }

    $details = get_post_meta(
        $adventure_id,
        '_aussie_lap_adventure_details',
        true
    );

    if (
        !is_array($details) ||
        ($details['adventure_type'] ?? '') !== 'camping'
    ) {
        return '<p>This Adventure is not classified as a Camping Adventure.</p>';
    }

    // Format optional trip dates.
    $format_date = function ($date) {
        if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return '';
        }

        $timestamp = strtotime($date);

        return $timestamp
            ? date_i18n(get_option('date_format'), $timestamp)
            : '';
    };

    $date_from = $format_date($details['trip_date_from'] ?? '');
    $date_to   = $format_date($details['trip_date_to'] ?? '');

    // Build Google Maps directions link if one wasn't supplied.
    $directions_url = $details['campground_directions_url'] ?? '';

    if (!$directions_url && !empty($details['campground_address'])) {
        $directions_url = 'https://www.google.com/maps/search/?api=1&query='
            . rawurlencode($details['campground_address']);
    }

    // Retrieve every published Trip Photo linked to this Adventure.
    // No itinerary stop association is required.
    $photos = get_posts(array(
        'post_type'      => 'lap_photo',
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
        'orderby' => 'date',
        'order'   => 'ASC',
    ));

    // Group photos by original capture date, newest date first.
    // Preserve the existing photo order within each date.
    usort($photos, function ($a, $b) {
        $date_a = get_post_meta($a->ID, '_lap_photo_captured_at', true);
        $date_b = get_post_meta($b->ID, '_lap_photo_captured_at', true);

        $date_a = preg_match('/^\d{4}-\d{2}-\d{2}/', $date_a)
            ? substr($date_a, 0, 10)
            : '';
        $date_b = preg_match('/^\d{4}-\d{2}-\d{2}/', $date_b)
            ? substr($date_b, 0, 10)
            : '';

        if ($date_a !== $date_b) {
            if ($date_a === '') {
                return 1;
            }
            if ($date_b === '') {
                return -1;
            }
            return strcmp($date_b, $date_a);
        }

        $order_a = get_post_meta($a->ID, '_lap_photo_order', true);
        $order_b = get_post_meta($b->ID, '_lap_photo_order', true);

        $order_a = ($order_a === '') ? PHP_INT_MAX : (int) $order_a;
        $order_b = ($order_b === '') ? PHP_INT_MAX : (int) $order_b;

        return $order_a <=> $order_b;
    });

    wp_enqueue_script(
        'aussie-lap-photos-gallery',
        plugins_url('assets/js/photos-gallery.js', __FILE__),
        array(),
        filemtime(plugin_dir_path(__FILE__) . 'assets/js/photos-gallery.js'),
        true
    );

    ob_start();
    ?>

    <div class="camping-adventure">

        <header class="camping-adventure-header">

            <h1><?php echo esc_html(get_the_title($adventure_id)); ?></h1>

            <?php if (!empty($details['camping_destination'])) : ?>
                <p class="camping-destination">
                    <?php echo esc_html($details['camping_destination']); ?>
                </p>
            <?php endif; ?>

            <?php if ($date_from || $date_to) : ?>
                <p class="camping-dates">
                    <?php
                    echo esc_html(
                        $date_from && $date_to
                            ? $date_from . ' – ' . $date_to
                            : ($date_from ?: $date_to)
                    );
                    ?>
                </p>
            <?php endif; ?>

            <?php
            if (has_post_thumbnail($adventure_id)) {
                echo get_the_post_thumbnail(
                    $adventure_id,
                    'large',
                    array('class' => 'camping-featured-image')
                );
            }
            ?>

        </header>

        <?php if (trim($adventure->post_content) !== '') : ?>
            <section class="camping-story">
                <h2>Our Story</h2>
                <?php
                echo apply_filters(
                    'the_content',
                    $adventure->post_content
                );
                ?>
            </section>
        <?php endif; ?>

        <?php
        $campground_name = $details['campground_name'] ?? '';
        $campground_address = $details['campground_address'] ?? '';
        $campground_website = $details['campground_website_url'] ?? '';
        ?>

        <?php if (
            $campground_name ||
            $campground_address ||
            $campground_website ||
            $directions_url
        ) : ?>

            <section class="camping-accommodation">
                <h2>Where We Stayed</h2>

                <?php if ($campground_name) : ?>
                    <h3><?php echo esc_html($campground_name); ?></h3>
                <?php endif; ?>

                <?php if ($campground_address) : ?>
                    <p><?php echo esc_html($campground_address); ?></p>
                <?php endif; ?>

                <?php if ($campground_website) : ?>
                    <p>
                        <a href="<?php echo esc_url($campground_website); ?>"
                           target="_blank" rel="noopener noreferrer">
                            Campground Website
                        </a>
                    </p>
                <?php endif; ?>

                <?php if ($directions_url) : ?>
                    <p>
                        <a href="<?php echo esc_url($directions_url); ?>"
                           target="_blank" rel="noopener noreferrer">
                            Get Directions
                        </a>
                    </p>
                <?php endif; ?>

            </section>

        <?php endif; ?>

        <section class="camping-photo-album">
            <h2>Camping Photo Album</h2>

            <?php if (!empty($photos)) : ?>

                <div class="lap-photo-gallery-instance">
                    <div class="lap-photo-gallery">
                        <div class="lap-photo-grid">

                            <?php
                            $current_photo_date = null;
                            $previous_photo_date = null;
                            foreach ($photos as $photo) :

                                $video_id = absint(
                                    get_post_meta(
                                        $photo->ID,
                                        '_lap_photo_video_id',
                                        true
                                    )
                                );

                                $video_url = $video_id
                                    ? wp_get_attachment_url($video_id)
                                    : '';

                                $video_mime = $video_id
                                    ? get_post_mime_type($video_id)
                                    : '';

                                // Original photo capture date.
                                $captured_at = get_post_meta(
                                    $photo->ID,
                                    '_lap_photo_captured_at',
                                    true
                                );

                                $photo_date = '';

                                if ($captured_at) {
                                    $capture_date = DateTime::createFromFormat(
                                        'Y-m-d H:i:s',
                                        $captured_at,
                                        wp_timezone()
                                    );

                                    if (!$capture_date) {
                                        $capture_date = DateTime::createFromFormat(
                                            'Y-m-d',
                                            substr($captured_at, 0, 10),
                                            wp_timezone()
                                        );
                                    }

                                    if ($capture_date) {
                                        $photo_date = wp_date(
                                            'j F Y',
                                            $capture_date->getTimestamp()
                                        );
                                    }
                                }

                                // Build a readable location from the saved
                                // reverse-geocoded location information.
                                $photo_location = get_post_meta(
                                    $photo->ID,
                                    '_lap_photo_location',
                                    true
                                );

                                $location_details = get_post_meta(
                                    $photo->ID,
                                    '_lap_photo_location_details',
                                    true
                                );

                                if (!is_array($location_details)) {
                                    $location_details = array();
                                }

                                $locality = '';

                                foreach (
                                    array(
                                        'suburb',
                                        'neighbourhood',
                                        'village',
                                        'hamlet',
                                        'town',
                                        'city_district',
                                        'municipality',
                                        'city',
                                    ) as $location_key
                                ) {
                                    if (!empty($location_details[$location_key])) {
                                        $locality = $location_details[$location_key];
                                        break;
                                    }
                                }

                                $region = '';

                                foreach (
                                    array('city', 'town', 'municipality', 'county') as $region_key
                                ) {
                                    if (
                                        !empty($location_details[$region_key]) &&
                                        $location_details[$region_key] !== $locality
                                    ) {
                                        $region = $location_details[$region_key];
                                        break;
                                    }
                                }

                                if ($locality && $region) {
                                    $photo_location_display = $locality . ', ' . $region;
                                } elseif ($locality) {
                                    $photo_location_display = $locality;
                                } else {
                                    $photo_location_display = $photo_location;
                                }

                                // Use the clean location as the photo title,
                                // without changing the stored WordPress title.
                                $photo_display_title = $photo_location
                                    ? $photo_location
                                    : get_the_title($photo);

                                $is_video = (
                                    $video_url &&
                                    strpos($video_mime, 'video/') === 0
                                );

                                $image_id = get_post_thumbnail_id($photo->ID);

                                $full_image = $image_id
                                    ? wp_get_attachment_image_url($image_id, 'full')
                                    : '';

                                $photo_date_key = (
                                    $captured_at &&
                                    preg_match('/^\d{4}-\d{2}-\d{2}/', $captured_at)
                                ) ? substr($captured_at, 0, 10) : '';

                                if ($photo_date_key !== $current_photo_date) {
                                    $current_photo_date = $photo_date_key;
                                    $group_date_label = $photo_date
                                        ? $photo_date
                                        : 'Date not recorded';
                                }
                                ?>

                                <?php if ($photo_date_key !== $previous_photo_date) : ?>
                                    <h3 class="camping-photo-date-heading">
                                        <?php echo esc_html($group_date_label); ?>
                                    </h3>
                                <?php endif; ?>

                                <?php $previous_photo_date = $photo_date_key; ?>

                                <article class="lap-photo-card">

                                    <?php if ($is_video) : ?>

                                        <video class="lap-photo-video"
                                               controls playsinline
                                               preload="metadata">
                                            <source
                                                src="<?php echo esc_url($video_url); ?>"
                                                type="<?php echo esc_attr($video_mime); ?>">
                                        </video>

                                    <?php else : ?>

                                        <a class="lap-photo-enlarge"
                                           href="<?php echo esc_url($full_image); ?>"
                                           data-photo-title="<?php echo esc_attr($photo_display_title); ?>"
                                           aria-label="<?php echo esc_attr('Enlarge ' . $photo_display_title); ?>">
                                            <?php
                                            echo wp_get_attachment_image(
                                                $image_id,
                                                'medium_large',
                                                false,
                                                array(
                                                    'class'   => 'lap-photo-image',
                                                    'loading' => 'lazy',
                                                )
                                            );
                                            ?>
                                        </a>

                                    <?php endif; ?>

                                    <div class="lap-photo-caption">

                                        <?php if ($photo_location_display) : ?>
                                            <p class="camping-photo-location">
                                                <?php echo esc_html($photo_location_display); ?>
                                            </p>
                                        <?php endif; ?>

                                        <?php if (trim($photo->post_content) !== '') : ?>
                                            <div class="lap-photo-description">
                                                <?php echo wp_kses_post(wpautop($photo->post_content)); ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (trim($photo->post_excerpt) !== '') : ?>
                                            <div class="lap-photo-notes">
                                                <p class="lap-day-label">Trip Notes:</p>
                                                <?php echo wp_kses_post(wpautop($photo->post_excerpt)); ?>
                                            </div>
                                        <?php endif; ?>

                                    </div>
                                </article>

                            <?php endforeach; ?>

                        </div>
                    </div>

                    <dialog class="lap-photo-lightbox"
                            aria-label="Enlarged photograph">
                        <button type="button"
                                class="lap-photo-close"
                                aria-label="Close photograph">&times;</button>
                        <img src="" alt="">
                        <p class="lap-photo-lightbox-title"></p>
                    </dialog>

                </div>

            <?php else : ?>

                <p>Camping photographs will appear here during this Adventure.</p>

            <?php endif; ?>

        </section>

        <?php
        $optional_details = array();

        if (
            isset($details['camping_distance']) &&
            $details['camping_distance'] !== ''
        ) {
            $optional_details[] = array(
                'Distance Travelled',
                number_format_i18n((float) $details['camping_distance'], 1) . ' km',
            );
        }

        if (
            isset($details['camping_nights']) &&
            $details['camping_nights'] !== ''
        ) {
            $optional_details[] = array(
                'Number of Nights',
                absint($details['camping_nights']),
            );
        }

        if (!empty($details['camping_motorcycle'])) {
            $optional_details[] = array(
                'Motorcycle',
                $details['camping_motorcycle'],
            );
        }

        if (!empty($details['camping_equipment'])) {
            $optional_details[] = array(
                'Camping Equipment Tested',
                $details['camping_equipment'],
            );
        }
        ?>

        <?php if (!empty($optional_details)) : ?>
            <section class="camping-trip-details">
                <h2>Trip Details</h2>

                <dl>
                    <?php foreach ($optional_details as $item) : ?>
                        <dt><?php echo esc_html($item[0]); ?></dt>
                        <dd><?php echo nl2br(esc_html((string) $item[1])); ?></dd>
                    <?php endforeach; ?>
                </dl>

            </section>
        <?php endif; ?>

    </div>

    <?php

    return ob_get_clean();
}

add_shortcode(
    'camping_adventure',
    'noiesmo_camping_adventure_shortcode'
);
