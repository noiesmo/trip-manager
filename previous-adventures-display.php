<?php
/**
 * Previous Adventures — Front-end Display
 *
 * Independent gallery and map for completed adventures.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enqueue Previous Adventures assets only when its shortcode is present.
 */
function aussie_lap_previous_enqueue_display_assets() {

    if (!is_singular()) {
        return;
    }

    global $post;

    if (
        !$post ||
        !has_shortcode(
            $post->post_content,
            'aussie_lap_previous_adventures'
        )
    ) {
        return;
    }

    $base_url = plugin_dir_url(__FILE__);
    $base_path = plugin_dir_path(__FILE__);

    wp_enqueue_style(
        'lap-previous-leaflet',
        plugin_dir_url(__FILE__) . 'assets/vendor/leaflet/leaflet.css',
        array(),
        '1.9.4'
    );

    wp_enqueue_style(
        'lap-previous-markercluster',
        plugin_dir_url(__FILE__) . 'assets/vendor/leaflet.markercluster/MarkerCluster.css',
        array('lap-previous-leaflet'),
        '1.5.3'
    );

    wp_enqueue_style(
        'lap-previous-markercluster-default',
        plugin_dir_url(__FILE__) . 'assets/vendor/leaflet.markercluster/MarkerCluster.Default.css',
        array('lap-previous-markercluster'),
        '1.5.3'
    );

    wp_enqueue_style(
        'lap-previous-adventures',
        $base_url . 'assets/css/previous-adventures.css',
        array('lap-previous-markercluster-default'),
        file_exists($base_path . 'assets/css/previous-adventures.css')
            ? filemtime($base_path . 'assets/css/previous-adventures.css')
            : '1.0.0'
    );

    wp_enqueue_script(
        'lap-previous-leaflet',
        plugin_dir_url(__FILE__) . 'assets/vendor/leaflet/leaflet.js',
        array(),
        '1.9.4',
        true
    );

    wp_enqueue_script(
        'lap-previous-markercluster',
        plugin_dir_url(__FILE__) . 'assets/vendor/leaflet.markercluster/leaflet.markercluster.js',
        array('lap-previous-leaflet'),
        '1.5.3',
        true
    );

    wp_enqueue_script(
        'lap-previous-adventures',
        $base_url . 'assets/js/previous-adventures.js',
        array(
            'lap-previous-leaflet',
            'lap-previous-markercluster'
        ),
        file_exists($base_path . 'assets/js/previous-adventures.js')
            ? filemtime($base_path . 'assets/js/previous-adventures.js')
            : '1.0.0',
        true
    );
}
add_action('wp_enqueue_scripts', 'aussie_lap_previous_enqueue_display_assets');


/**
 * Display one Previous Adventure gallery.
 *
 * Usage:
 * [aussie_lap_previous_adventures trip="new-zealand-2026"]
 */
function aussie_lap_previous_adventures_shortcode($atts) {

    $atts = shortcode_atts(
        array(
            'trip' => '',
        ),
        $atts,
        'aussie_lap_previous_adventures'
    );

    $trip_slug = sanitize_title($atts['trip']);

    if ($trip_slug === '') {
        return '<p class="lap-previous-error">Please specify a previous adventure.</p>';
    }

    $trip = get_page_by_path(
        $trip_slug,
        OBJECT,
        'lap_previous_trip'
    );

    if (!$trip || $trip->post_status !== 'publish') {
        return '<p class="lap-previous-error">This previous adventure could not be found.</p>';
    }

    $media_query = new WP_Query(array(
        'post_type'      => 'lap_previous_media',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_query'     => array(
            array(
                'key'     => '_lap_previous_trip_id',
                'value'   => $trip->ID,
                'compare' => '=',
                'type'    => 'NUMERIC',
            ),
        ),
        'meta_key'       => '_lap_previous_captured_at',
        'orderby'        => 'meta_value',
        'order'          => 'ASC',
    ));

    $items = array();
    $map_points = array();

    foreach ($media_query->posts as $media_post) {

        $attachment_id = absint(
            get_post_meta(
                $media_post->ID,
                '_lap_previous_attachment_id',
                true
            )
        );

        if (!$attachment_id) {
            continue;
        }

        $media_type = get_post_meta(
            $media_post->ID,
            '_lap_previous_media_type',
            true
        );

        // Accept only supported media types and valid matching attachments.
        if (
            !in_array($media_type, array('photo', 'video'), true) ||
            get_post_type($attachment_id) !== 'attachment'
        ) {
            continue;
        }

        $mime_type = get_post_mime_type($attachment_id);

        if (
            !is_string($mime_type) ||
            (
                $media_type === 'photo' &&
                strpos($mime_type, 'image/') !== 0
            ) ||
            (
                $media_type === 'video' &&
                strpos($mime_type, 'video/') !== 0
            )
        ) {
            continue;
        }

        $captured_at = get_post_meta(
            $media_post->ID,
            '_lap_previous_captured_at',
            true
        );

        $latitude = get_post_meta(
            $media_post->ID,
            '_lap_previous_latitude',
            true
        );

        $longitude = get_post_meta(
            $media_post->ID,
            '_lap_previous_longitude',
            true
        );

        $url = wp_get_attachment_url($attachment_id);

        if (!$url) {
            continue;
        }

        $item = array(
            'post_id'      => $media_post->ID,
            'attachment_id'=> $attachment_id,
            'type'         => $media_type,
            'title'        => get_the_title($media_post->ID),
            'date'         => $captured_at,
            'url'          => $url,
            'latitude'     => $latitude,
            'longitude'    => $longitude,
        );

        $items[] = $item;

        if (
            $media_type === 'photo' &&
            $latitude !== '' &&
            $longitude !== '' &&
            is_numeric($latitude) &&
            is_numeric($longitude) &&
            (float) $latitude >= -90 &&
            (float) $latitude <= 90 &&
            (float) $longitude >= -180 &&
            (float) $longitude <= 180
        ) {
            $map_points[] = array(
                'post_id'  => $media_post->ID,
                'latitude' => (float) $latitude,
                'longitude'=> (float) $longitude,
                'title'    => get_the_title($media_post->ID),
            );
        }
    }

    wp_reset_postdata();

    $map_id = 'lap-previous-map-' . $trip->ID . '-' . wp_rand(1000, 999999);

    ob_start();
    ?>

    <div
        class="lap-previous-adventure"
        data-trip-id="<?php echo esc_attr($trip->ID); ?>"
    >

        <header class="lap-previous-header">

            <h2><?php echo esc_html(get_the_title($trip->ID)); ?></h2>

            <?php if (trim($trip->post_content) !== '') : ?>
                <div class="lap-previous-introduction">
                    <?php // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Uses the WordPress core the_content filter.
                    echo wp_kses_post(apply_filters('the_content', $trip->post_content)); ?>
                </div>
            <?php endif; ?>

        </header>

        <?php if (!empty($map_points)) : ?>

            <section class="lap-previous-map-section">

                <button
                    type="button"
                    class="lap-previous-map-toggle"
                    aria-expanded="true"
                    aria-controls="<?php echo esc_attr($map_id); ?>"
                >
                    Hide Photo Map
                </button>

                <div
                    id="<?php echo esc_attr($map_id); ?>"
                    class="lap-previous-map"
                    data-map-points="<?php echo esc_attr(wp_json_encode($map_points)); ?>"
                ></div>

            </section>

        <?php endif; ?>

        <?php if (!empty($items)) : ?>

            <div class="lap-previous-gallery">

                <?php
                $previous_gallery_date = '';

                foreach ($items as $item) :

                    $gallery_date = '';
                    $date_object = false;

                    if (!empty($item['date']) && is_string($item['date'])) {

                        $date_object = DateTime::createFromFormat(
                            '!Y-m-d H:i:s',
                            $item['date'],
                            wp_timezone()
                        );

                        $date_errors = DateTime::getLastErrors();

                        if (
                            $date_object &&
                            (
                                $date_errors === false ||
                                (
                                    $date_errors['warning_count'] === 0 &&
                                    $date_errors['error_count'] === 0
                                )
                            )
                        ) {
                            $gallery_date = $date_object->format('Y-m-d');
                        } else {
                            $date_object = false;
                        }
                    }

                    if ($gallery_date && $gallery_date !== $previous_gallery_date) :
                ?>

                    <h3 class="lap-previous-day-heading">
                        <?php
                        echo esc_html(
                            wp_date(
                                'j F Y',
                                $date_object->getTimestamp(),
                                wp_timezone()
                            )
                        );
                        ?>
                    </h3>

                <?php
                    endif;

                    $previous_gallery_date = $gallery_date;
                ?>

                    <article
                        id="lap-previous-media-<?php echo esc_attr($item['post_id']); ?>"
                        class="lap-previous-item"
                    >



                        <?php if ($item['type'] === 'video') : ?>

                            <video
                                class="lap-previous-video"
                                controls
                                preload="metadata"
                                playsinline
                            >
                                <source
                                    src="<?php echo esc_url($item['url']); ?>"
                                    type="<?php echo esc_attr(get_post_mime_type($item['attachment_id'])); ?>"
                                >
                                Your browser does not support video playback.
                            </video>

                        <?php else : ?>

                            <?php
                            $full_image_url = wp_get_attachment_image_url(
                                $item['attachment_id'],
                                'full'
                            );

                            $thumbnail = wp_get_attachment_image(
                                $item['attachment_id'],
                                'medium',
                                false,
                                array(
                                    'class'    => 'lap-previous-photo',
                                    'loading'  => 'lazy',
                                    'decoding' => 'async',
                                )
                            );
                            ?>

                            <?php if ($full_image_url && $thumbnail) : ?>

                                <button
                                    type="button"
                                    class="lap-previous-photo-trigger"
                                    data-full-src="<?php echo esc_url($full_image_url); ?>"
                                    data-title="<?php echo esc_attr($item['title']); ?>"
                                    data-date="<?php echo esc_attr($item['date']); ?>"
                                    aria-label="<?php echo esc_attr('Enlarge ' . $item['title']); ?>"
                                >
                                    <?php echo wp_kses_post($thumbnail); ?>
                                    <span class="lap-previous-photo-hint">Click to enlarge</span>
                                </button>

                            <?php else : ?>

                                <?php echo wp_kses_post($thumbnail); ?>

                            <?php endif; ?>

                        <?php endif; ?>

                        <?php if ($item['title']) : ?>
                            <div class="lap-previous-caption">
                                <?php echo esc_html($item['title']); ?>
                            </div>
                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </div>

            <div
                class="lap-previous-lightbox"
                role="dialog"
                aria-modal="true"
                aria-label="Enlarged adventure photo"
                aria-hidden="true"
            >
                <button type="button" class="lap-previous-lightbox-close" aria-label="Close enlarged photo">&times;</button>
                <button type="button" class="lap-previous-lightbox-prev" aria-label="Previous photo">&#10094;</button>

                <figure class="lap-previous-lightbox-figure">
                    <img class="lap-previous-lightbox-image" src="" alt="">
                    <figcaption class="lap-previous-lightbox-caption"></figcaption>
                </figure>

                <button type="button" class="lap-previous-lightbox-next" aria-label="Next photo">&#10095;</button>
            </div>

        <?php else : ?>

            <p class="lap-previous-empty">
                No photos or videos have been added to this adventure yet.
            </p>

        <?php endif; ?>

    </div>

    <?php

    return ob_get_clean();
}
add_shortcode(
    'aussie_lap_previous_adventures',
    'aussie_lap_previous_adventures_shortcode'
);
