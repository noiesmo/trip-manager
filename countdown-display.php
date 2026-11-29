<?php
/**
 * Public adventure countdown displays.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Display countdown cards for published adventures.
 */
function aussie_lap_countdowns_shortcode($atts = array()) {

    $atts = shortcode_atts(
        array(
            'adventure' => '',
        ),
        $atts,
        'aussie_lap_countdowns'
    );

    $adventure_id = absint($atts['adventure']);
    $query_args = array(
        'post_type'      => 'lap_adventure',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
    );

    // If an adventure ID was supplied, show only that adventure.
    if ($adventure_id) {
        $query_args['p'] = $adventure_id;
    }

    $adventures = get_posts($query_args);
    if (empty($adventures)) {
        return '';
    }

    // Sort adventures by countdown date and time, soonest first.
    usort($adventures, function ($a, $b) {

        $get_start = function ($adventure) {

            $details = get_post_meta(
                $adventure->ID,
                '_aussie_lap_adventure_details',
                true
            );

            $date = is_array($details) && !empty($details['countdown_date'])
                ? $details['countdown_date']
                : '';

            $time = is_array($details) && !empty($details['countdown_time'])
                ? $details['countdown_time']
                : '00:00';

            if (
                !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $date) ||
                !preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $time)
            ) {
                return '9999-12-31 23:59';
            }

            return $date . ' ' . $time;
        };

        return strcmp($get_start($a), $get_start($b));
    });

    $cards = '';

    foreach ($adventures as $adventure) {

        $details = get_post_meta(
            $adventure->ID,
            '_aussie_lap_adventure_details',
            true
        );

        if (!is_array($details)) {
            continue;
        }

        $date = isset($details['countdown_date'])
            ? $details['countdown_date']
            : '';

        if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            continue;
        }

        $time = !empty($details['countdown_time'])
            ? $details['countdown_time']
            : '00:00';

        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
            $time = '00:00';
        }

        $start = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i',
            $date . ' ' . $time,
            wp_timezone()
        );

        if (!$start) {
            continue;
        }

        $target = $start->getTimestamp() * 1000;

        $title = !empty($details['trip_title'])
            ? $details['trip_title']
            : get_the_title($adventure->ID);

        $page_id = !empty($details['introduction_page_id'])
            ? absint($details['introduction_page_id'])
            : 0;

        $link = $page_id && get_post_status($page_id) === 'publish'
            ? get_permalink($page_id)
            : get_permalink($adventure->ID);

        $cards .= '<article class="aussie-countdown-card">';

        $cards .= '<h3>' . esc_html($title) . '</h3>';

        $cards .= '<div class="aussie-countdown-timer"';
        $cards .= ' data-target="' . esc_attr($target) . '">';

        $cards .= '<div class="aussie-countdown-values">';
        $cards .= '<span class="aussie-countdown-days">--</span>';
        $cards .= '<span class="aussie-countdown-unit">Days</span>';
        $cards .= '<span class="aussie-countdown-hours">--</span>';
        $cards .= '<span class="aussie-countdown-unit">Hours</span>';
        $cards .= '<span class="aussie-countdown-minutes">--</span>';
        $cards .= '<span class="aussie-countdown-unit">Minutes</span>';
        $cards .= '<span class="aussie-countdown-seconds">--</span>';
        $cards .= '<span class="aussie-countdown-unit">Seconds</span>';
        $cards .= '</div>';

        $cards .= '<p class="aussie-countdown-status" aria-live="polite">';
        $cards .= 'Counting down to our adventure';
        $cards .= '</p>';

        $cards .= '</div>';

        $cards .= '<a class="aussie-countdown-link" href="';
        $cards .= esc_url($link);
        $cards .= '">Explore this adventure</a>';

        $cards .= '</article>';
    }

    if ($cards === '') {
        return '';
    }

    $css_file = __DIR__ . '/assets/css/countdown.css';
    $js_file  = __DIR__ . '/assets/js/countdown.js';

    wp_enqueue_style(
        'aussie-lap-countdown',
        plugin_dir_url(__FILE__) . 'assets/css/countdown.css',
        array(),
        file_exists($css_file) ? filemtime($css_file) : '1.0'
    );

    wp_enqueue_script(
        'aussie-lap-countdown',
        plugin_dir_url(__FILE__) . 'assets/js/countdown.js',
        array(),
        file_exists($js_file) ? filemtime($js_file) : '1.0',
        true
    );

    return '<div class="aussie-countdown-grid">' . $cards . '</div>';
}

add_shortcode(
    'aussie_lap_countdowns',
    'aussie_lap_countdowns_shortcode'
);
