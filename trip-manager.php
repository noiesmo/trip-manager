<?php
/**
 * Plugin Name: Noiesmo Adventure Manager
 * Description: A flexible trip management system for adventures of all kinds.
 * Version: 1.0.3
 * Author: Michael Noiesen
 * Author URI: https://github.com/noiesmo
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: noiesmo-adventure-manager
 */

if (!defined('ABSPATH')) {
    exit;
}


/**
 * Safely allow the HTML required for WordPress page dropdowns.
 */
function aussie_lap_kses_page_dropdown($html) {
    return wp_kses($html, array(
        'select' => array(
            'name' => true,
            'id' => true,
            'class' => true,
            'multiple' => true,
            'disabled' => true,
            'required' => true,
            'tabindex' => true,
            'aria-describedby' => true,
            'aria-label' => true,
            'data-*' => true,
        ),
        'option' => array(
            'value' => true,
            'selected' => true,
            'class' => true,
            'disabled' => true,
            'data-*' => true,
        ),
    ));
}

/**
 * Add a PayPal donation link to the Plugins screen.
 */
function aussie_lap_trip_manager_add_donation_link($links) {
    $links[] = '<a href="https://paypal.me/MichaelNoiesen" target="_blank" rel="noopener noreferrer">' . esc_html__('Donate', 'noiesmo-adventure-manager') . '</a>';
    return $links;
}
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'aussie_lap_trip_manager_add_donation_link');

/**
 * Decode HTML entities in text supplied to map popups.
 */
if (!function_exists('aussie_lap_decode_map_text')) {
    function aussie_lap_decode_map_text($value) {
        return html_entity_decode(
            (string) $value,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );
    }
}

require_once __DIR__ . '/route-map.php';
require_once __DIR__ . '/places-display.php';
require_once __DIR__ . '/itinerary-display.php';
require_once __DIR__ . '/photos-display.php';
require_once __DIR__ . '/camping-display.php';
require_once __DIR__ . '/updates-display.php';
require_once __DIR__ . '/venues-manager.php';
require_once __DIR__ . '/venues-display.php';
require_once __DIR__ . '/places-venues-display.php';
require_once __DIR__ . '/facebook-connection.php';
require_once __DIR__ . '/facebook-publishing.php';
require_once __DIR__ . '/facebook-feed.php';
require_once __DIR__ . '/countdown-display.php';
require_once __DIR__ . '/cruise-overview-display.php';
require_once __DIR__ . '/previous-adventures.php';
require_once __DIR__ . '/previous-adventures-display.php';
require_once __DIR__ . '/gpx-manager.php';

/**
 * Load public-facing Noiesmo Adventure Manager stylesheets only where needed.
 */
function aussie_lap_enqueue_public_styles() {

    if (!is_singular()) {
        return;
    }

    $post = get_queried_object();

    if (!$post || empty($post->post_content)) {
        return;
    }

    $content = $post->post_content;
    $css_dir = plugin_dir_path(__FILE__) . 'assets/css/';
    $css_url = plugin_dir_url(__FILE__) . 'assets/css/';

    $has_itinerary = has_shortcode($content, 'aussie_lap_itinerary');
    $has_places = has_shortcode($content, 'aussie_lap_places');
    $has_combined_places_venues = has_shortcode($content, 'aussie_lap_places_venues');
    $has_cruise_overview = has_shortcode($content, 'aussie_lap_cruise_overview');
    $has_camping_adventure = has_shortcode($content, 'camping_adventure');

    if ($has_itinerary || $has_places || $has_combined_places_venues || $has_cruise_overview || $has_camping_adventure) {
        wp_enqueue_style(
            'aussie-lap-core',
            $css_url . 'core.css',
            array(),
            filemtime($css_dir . 'core.css')
        );

        wp_enqueue_style(
            'aussie-lap-theme-compatible',
            $css_url . 'theme-compatible.css',
            array('aussie-lap-core'),
            filemtime($css_dir . 'theme-compatible.css')
        );
    }
    // Camping Adventures reuse the shared Trip Photo gallery styles.
    if ($has_camping_adventure) {
        wp_enqueue_style(
            'aussie-lap-photos',
            $css_url . 'photos.css',
            array(),
            filemtime($css_dir . 'photos.css')
        );
    }

    $components = array(
        'aussie_lap_gallery' => 'photos.css',
        'camping_adventure' => 'camping.css',
        'aussie_lap_updates' => 'updates.css',
        'aussie_lap_venues'  => 'venues.css',
        'aussie_lap_places_venues' => 'venues.css',
        'aussie_lap_facebook_feed' => 'facebook-feed.css',
    );

    foreach ($components as $shortcode => $file) {

        if (has_shortcode($content, $shortcode)) {

            $handle = 'aussie-lap-' . str_replace('_', '-', str_replace('aussie_lap_', '', $shortcode));

            wp_enqueue_style(
                $handle,
                $css_url . $file,
                array(),
                filemtime($css_dir . $file)
            );
        }
    }
}
add_action('wp_enqueue_scripts', 'aussie_lap_enqueue_public_styles');

/**
 * Enqueue admin form styles on Trip Update, Venue and Geocode screens.
 */
function aussie_lap_enqueue_admin_form_styles($hook) {

    $screen = get_current_screen();

    if (!$screen) {
        return;
    }

    $post_edit_screen = (
        in_array($hook, array('post.php', 'post-new.php'), true) &&
        in_array($screen->post_type, array('lap_update', 'lap_venue', 'lap_stop', 'lap_photo'), true)
    );

    $post_list_screen = (
        $hook === 'edit.php' &&
        in_array($screen->id, array('edit-lap_update', 'edit-lap_venue', 'edit-lap_photo'), true)
    );

    $geocode_screen = (
        $screen->id === 'aussie-lap-manager_page_aussie-lap-geocode'
    );

    $dashboard_screen = (
        $screen->id === 'toplevel_page_aussie-lap-manager'
    );

    $import_screen = (
        $screen->id === 'aussie-lap-manager_page_aussie-lap-import'
    );

    $bulk_photos_screen = (
        $screen->id === 'aussie-lap-manager_page_aussie-lap-bulk-photos'
    );

    if (
        !$post_edit_screen &&
        !$post_list_screen &&
        !$geocode_screen &&
        !$dashboard_screen &&
        !$import_screen &&
        !$bulk_photos_screen
    ) {
        return;
    }

    $css_file = plugin_dir_path(__FILE__) . 'assets/css/admin-forms.css';

    wp_enqueue_style(
        'noiesmo-adventure-manager-admin-forms',
        plugin_dir_url(__FILE__) . 'assets/css/admin-forms.css',
        array(),
        file_exists($css_file) ? filemtime($css_file) : '1.0.2'
    );
}
add_action('admin_enqueue_scripts', 'aussie_lap_enqueue_admin_form_styles');

/**
 * Enqueue confirmation handling on the Reschedule Itinerary screen.
 */
function aussie_lap_enqueue_admin_confirmations($hook) {

    $screen = get_current_screen();

    if (!$screen || $screen->id !== 'aussie-lap-manager_page_aussie-lap-reschedule') {
        return;
    }

    $js_file = plugin_dir_path(__FILE__) . 'assets/js/admin-confirmations.js';

    wp_enqueue_script(
        'noiesmo-adventure-manager-admin-confirmations',
        plugin_dir_url(__FILE__) . 'assets/js/admin-confirmations.js',
        array(),
        file_exists($js_file) ? filemtime($js_file) : '1.0.2',
        true
    );
}
add_action('admin_enqueue_scripts', 'aussie_lap_enqueue_admin_confirmations');



/**
 * Create the Noiesmo Adventure Manager administration menu.
 */
function aussie_lap_manager_menu() {

    add_menu_page(
        'Noiesmo Adventure Manager',
        'Noiesmo Adventure Manager',
        'edit_posts',
        'aussie-lap-manager',
        'aussie_lap_manager_dashboard',
        'dashicons-location-alt',
        58
    );
}
add_action('admin_menu', 'aussie_lap_manager_menu', 9);

/**
 * Organise the Noiesmo Adventure Manager sidebar submenu.
 * Existing menu entries and permissions are preserved.
 */
function aussie_lap_organise_admin_menu() {

    global $submenu;

    $parent = 'aussie-lap-manager';

    if (empty($submenu[$parent])) {
        return;
    }

    $menu_order = array(
        'aussie-lap-manager',
        'edit.php?post_type=lap_adventure',
        'edit.php?post_type=lap_stop',
        'aussie-lap-reschedule',
        'edit.php?post_type=lap_poi',
        'edit.php?post_type=lap_venue',
        'edit.php?post_type=lap_photo',
        'aussie-lap-bulk-photos',
        'edit.php?post_type=lap_previous_trip',
        'edit.php?post_type=lap_previous_media',
        'lap-previous-import',
        'edit.php?post_type=lap_update',
        'aussie-lap-facebook-publish',
	'aussie-lap-import',
        'aussie-lap-facebook-connection',
        'aussie-lap-geocode',
    );

    $order_lookup = array_flip($menu_order);
    $sortable = array();

    foreach ($submenu[$parent] as $index => $item) {
        $slug = isset($item[2]) ? $item[2] : '';

        $sortable[] = array(
            'rank'  => isset($order_lookup[$slug]) ? $order_lookup[$slug] : PHP_INT_MAX,
            'index' => $index,
            'item'  => $item,
        );
    }

    usort($sortable, function ($a, $b) {
        if ($a['rank'] === $b['rank']) {
            return $a['index'] <=> $b['index'];
        }

        return $a['rank'] <=> $b['rank'];
    });

    $submenu[$parent] = array();

    foreach ($sortable as $entry) {
        $submenu[$parent][] = $entry['item'];
    }
}
add_action('admin_menu', 'aussie_lap_organise_admin_menu', 999);


/**
 * Noiesmo Adventure Manager dashboard.
 */
function aussie_lap_manager_dashboard() {

    if (!current_user_can('edit_posts')) {
        return;
    }

	$sections = array(
              'Adventures' => array(
                        array('Manage Adventures', 'edit.php?post_type=lap_adventure'),
                ),

                  'Itinerary' => array(
			array('Itinerary Stops', 'edit.php?post_type=lap_stop'),
			array('Reschedule Itinerary', 'admin.php?page=aussie-lap-reschedule'),
		),

		'Places & Venues' => array(
			array('Places of Interest', 'edit.php?post_type=lap_poi'),
			array('Food & Drink Venues', 'edit.php?post_type=lap_venue'),
		),

		'Photos & Videos' => array(
			array('Trip Photos / Videos', 'edit.php?post_type=lap_photo'),
			array('Bulk Add Photos', 'admin.php?page=aussie-lap-bulk-photos'),
		),

		'Previous Adventures' => array(
                        array('Manage Previous Adventures', 'edit.php?post_type=lap_previous_trip'),
                        array('Manage Previous Adventure Media', 'edit.php?post_type=lap_previous_media'),
                        array('Import Previous Adventure Photos', 'admin.php?page=lap-previous-import'),
                ),

                'Trip Updates' => array(
			array('Trip Updates', 'edit.php?post_type=lap_update'),
		),

		'Facebook' => array(
			array('Facebook Publishing', 'admin.php?page=aussie-lap-facebook-publish'),
		),

		'Trip Setup' => array(
			array('Import Itinerary', 'admin.php?page=aussie-lap-import'),
			array('Facebook Connection', 'admin.php?page=aussie-lap-facebook-connection'),
			array('Geocode Stops', 'admin.php?page=aussie-lap-geocode'),
		),
	);

    ?>

    <div class="wrap">

        <h1>Noiesmo Adventure Manager</h1>

        <p>
            Manage your trips, itineraries, destinations, venues, photos and updates.
        </p>

        <h2>Trip Management</h2>

        <div class="lap-admin-dashboard-grid">

            <?php foreach ($sections as $heading => $items) : ?>

                <div class="card lap-admin-dashboard-card">

                    <h2><?php echo esc_html($heading); ?></h2>

                    <ul class="lap-admin-dashboard-links">

                        <?php foreach ($items as $item) : ?>

                            <li class="lap-admin-dashboard-link">
                                <a href="<?php echo esc_url(admin_url($item[1])); ?>">
                                    <?php echo esc_html($item[0]); ?>
                                </a>
                            </li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            <?php endforeach; ?>

        </div>

        <p class="lap-admin-dashboard-footer">
            Select a management section above to manage your trip.

        </p>

    </div>

    <?php
}
/**
 * Register the trip management content types.
 */
	function aussie_lap_register_post_types() {

	    register_post_type('lap_stop', array(
	        'labels' => array(
	            'name' => 'Itinerary Stops',
	            'singular_name' => 'Itinerary Stop',
	            'add_new_item' => 'Add Itinerary Stop',
	            'edit_item' => 'Edit Itinerary Stop',
	        ),
	        'public' => false,
	        'show_ui' => true,
	        'show_in_menu' => 'aussie-lap-manager',
	        'supports' => array('title', 'editor', 'excerpt'),
	        'has_archive' => false,
	    ));

	    register_post_type('lap_poi', array(
	        'labels' => array(
	            'name' => 'Places of Interest',
	            'singular_name' => 'Place of Interest',
	            'add_new_item' => 'Add Place of Interest',
	            'edit_item' => 'Edit Place of Interest',
	        ),
	        'public' => false,
	        'show_ui' => true,
	        'show_in_menu' => 'aussie-lap-manager',
	        'supports' => array('title', 'editor', 'excerpt', 'thumbnail'),
	        'has_archive' => false,
	    ));
	}
	add_action('init', 'aussie_lap_register_post_types');
	/**
	 * Register the Adventures content type.
	 */
	function aussie_lap_register_adventure_post_type() {

	    register_post_type('lap_adventure', array(
	        'labels' => array(
	            'name'               => 'Adventures',
	            'singular_name'      => 'Adventure',
	            'add_new'            => 'Add New Adventure',
	            'add_new_item'       => 'Add New Adventure',
	            'edit_item'          => 'Edit Adventure',
	            'new_item'           => 'New Adventure',
	            'view_item'          => 'View Adventure',
	            'search_items'       => 'Search Adventures',
	            'not_found'          => 'No adventures found',
	            'not_found_in_trash' => 'No adventures found in Trash',
	            'all_items'          => 'All Adventures',
	        ),
	        'public'       => false,
	        'show_ui'      => true,
	        'show_in_menu' => 'aussie-lap-manager',
	        'show_in_rest' => false,
	        'supports'     => array('title', 'editor', 'excerpt', 'thumbnail'),
	        'has_archive'  => false,
	        'rewrite'      => false,
	    ));
	}
	add_action('init', 'aussie_lap_register_adventure_post_type');
	/**
	 * Add Adventure Details settings to the Adventure editor.
	 */
	function aussie_lap_add_adventure_details_metabox() {

	    add_meta_box(
	        'aussie_lap_adventure_details',
	        'Adventure Details',
	        'aussie_lap_adventure_details_html',
	        'lap_adventure',
	        'normal',
	        'high'
	    );
	}
	add_action('add_meta_boxes', 'aussie_lap_add_adventure_details_metabox');


	/**
	 * Display Adventure Details settings.
	 */
	function aussie_lap_adventure_details_html($post) {

	    wp_nonce_field(
	        'aussie_lap_save_adventure_details',
	        'aussie_lap_adventure_details_nonce'
	    );

	    // Choose a default map type for this Adventure.
            $adventure_slug = get_post_field('post_name', $post->ID);
            $default_map_type = in_array(
                $adventure_slug,
                array('mediterranean-cruise', 'pacific-cruise'),
                true
            ) ? 'cruise' : 'road';

            $defaults = array(
		    'trip_title'              => get_the_title($post->ID),
                    'adventure_type'          => '',
                    'camping_category'        => '',

                    // Camping Adventure details.
                    'camping_destination'       => '',
                    'trip_date_from'            => '',
                    'trip_date_to'              => '',
                    'campground_name'            => '',
                    'campground_address'         => '',
                    'campground_website_url'     => '',
                    'campground_directions_url'  => '',
                    'camping_distance'           => '',
                    'camping_nights'             => '',
                    'camping_motorcycle'         => '',
                    'camping_equipment'          => '',
                    'map_type'                => $default_map_type,
		    'activity_singular'       => 'travel day',
		    'activity_plural'         => 'travel days',
		    'trip_description'        => 'adventure',
		    'trip_website_url'        => '',
		    'introduction_page_id'    => 0,
		    'itinerary_page_id'       => 0,
		    'route_map_page_id'       => 0,
		    'trip_updates_page_id'    => 0,
		    'places_to_see_page_id'   => 0,
		    'food_drink_venues_page_id' => 0,
		    'photo_gallery_page_id'   => 0,
		    'track_distance'          => 1,
		    'distance_unit'           => 'km',
		    'accommodation_currency'  => 'AUD',
		    'starting_location_name'      => '',
		    'starting_location_latitude'  => '',
		    'starting_location_longitude' => '',
		    'adventure_gpx_ids'       => array(),
                    'enable_gpx_tracks'       => 0,
		    'countdown_date'          => '',
		    'countdown_time'          => '',
		);
	                $details = wp_parse_args(
                get_post_meta($post->ID, '_aussie_lap_adventure_details', true),
                $defaults
            );

            // Infer a default type for existing Adventures.
            if (empty($details['adventure_type'])) {
                $details['adventure_type'] =
                    ($details['map_type'] === 'cruise') ? 'cruise' : 'touring';
            }
            ?>

	<table class="form-table" role="presentation">
	    <tr>
	        <th><label for="trip_title">Trip Title</label></th>
	        <td>
	            <input type="text" id="trip_title" name="trip_title"
	                class="regular-text"
	                value="<?php echo esc_attr($details['trip_title']); ?>">
	            <p class="description">The title used to identify this Adventure throughout the website.</p>
	        </td>
	    </tr>

	    <tr>
            <th><label for="adventure_type">Adventure Type</label></th>
            <td>
                <select id="adventure_type" name="adventure_type">
                    <option value="touring" <?php selected($details['adventure_type'], 'touring'); ?>>Touring</option>
                    <option value="camping" <?php selected($details['adventure_type'], 'camping'); ?>>Camping</option>
                    <option value="cruise" <?php selected($details['adventure_type'], 'cruise'); ?>>Cruise</option>
                    <option value="other" <?php selected($details['adventure_type'], 'other'); ?>>Other</option>
                </select>
                <p class="description">Select the type of Adventure.</p>
            </td>
        </tr>

        <tr id="camping_category_row">
            <th><label for="camping_category">Camping Category</label></th>
            <td>
                <select id="camping_category" name="camping_category">
                    <option value="">— Select a category —</option>
                    <option value="overnight" <?php selected($details['camping_category'], 'overnight'); ?>>Overnight Trips</option>
                    <option value="weekend" <?php selected($details['camping_category'], 'weekend'); ?>>Weekend Getaways</option>
                    <option value="short_adventures" <?php selected($details['camping_category'], 'short_adventures'); ?>>Short Camping Adventures</option>
                </select>
            </td>
        </tr>

        <tr class="camping-detail-row">
            <th colspan="2">
                <h3>Camping Details</h3>
            </th>
        </tr>

        <tr class="camping-detail-row">
            <th><label for="camping_destination">Camping Destination</label></th>
            <td>
                <input type="text" id="camping_destination"
                    name="camping_destination" class="regular-text"
                    value="<?php echo esc_attr($details['camping_destination']); ?>">
                <p class="description">The town, region or destination for this camping trip.</p>
            </td>
        </tr>

        <tr class="camping-detail-row">
            <th><label for="trip_date_from">Trip Start Date</label></th>
            <td>
                <input type="date" id="trip_date_from" name="trip_date_from"
                    value="<?php echo esc_attr($details['trip_date_from']); ?>">
            </td>
        </tr>

        <tr class="camping-detail-row">
            <th><label for="trip_date_to">Trip Finish Date</label></th>
            <td>
                <input type="date" id="trip_date_to" name="trip_date_to"
                    value="<?php echo esc_attr($details['trip_date_to']); ?>">
                <p class="description">Optional. Leave blank for a single-day or overnight trip.</p>
            </td>
        </tr>

        <tr class="camping-detail-row">
            <th><label for="campground_name">Campground Name</label></th>
            <td>
                <input type="text" id="campground_name" name="campground_name"
                    class="regular-text"
                    value="<?php echo esc_attr($details['campground_name']); ?>">
            </td>
        </tr>

        <tr class="camping-detail-row">
            <th><label for="campground_address">Campground Address</label></th>
            <td>
                <input type="text" id="campground_address"
                    name="campground_address" class="regular-text"
                    value="<?php echo esc_attr($details['campground_address']); ?>">
            </td>
        </tr>

        <tr class="camping-detail-row">
            <th><label for="campground_website_url">Campground Website / Booking URL</label></th>
            <td>
                <input type="url" id="campground_website_url"
                    name="campground_website_url" class="regular-text"
                    value="<?php echo esc_attr($details['campground_website_url']); ?>">
            </td>
        </tr>

        <tr class="camping-detail-row">
            <th><label for="campground_directions_url">Google Maps Directions URL</label></th>
            <td>
                <input type="url" id="campground_directions_url"
                    name="campground_directions_url" class="regular-text"
                    value="<?php echo esc_attr($details['campground_directions_url']); ?>">
                <p class="description">Paste a Google Maps directions link to the campground.</p>
            </td>
        </tr>

        <tr class="camping-detail-row">
            <th><label for="camping_distance">Distance Travelled (km)</label></th>
            <td>
                <input type="number" id="camping_distance"
                    name="camping_distance" min="0" step="0.1"
                    value="<?php echo esc_attr($details['camping_distance']); ?>">
            </td>
        </tr>

        <tr class="camping-detail-row">
            <th><label for="camping_nights">Number of Nights</label></th>
            <td>
                <input type="number" id="camping_nights"
                    name="camping_nights" min="0" step="1"
                    value="<?php echo esc_attr($details['camping_nights']); ?>">
            </td>
        </tr>

        <tr class="camping-detail-row">
            <th><label for="camping_motorcycle">Motorcycle Used</label></th>
            <td>
                <input type="text" id="camping_motorcycle"
                    name="camping_motorcycle" class="regular-text"
                    value="<?php echo esc_attr($details['camping_motorcycle']); ?>">
            </td>
        </tr>

        <tr class="camping-detail-row">
            <th><label for="camping_equipment">Camping Equipment Tested</label></th>
            <td>
                <textarea id="camping_equipment" name="camping_equipment"
                    rows="4" class="large-text"><?php echo esc_textarea($details['camping_equipment']); ?></textarea>
                <p class="description">Optional notes about camping gear used or tested on this trip.</p>
            </td>
        </tr>

        <tr>
            <th><label for="activity_singular">Activity (singular)</label></th>
                <td>
	            <input type="text" id="activity_singular" name="activity_singular"
	                class="regular-text"
	                value="<?php echo esc_attr($details['activity_singular']); ?>">
	            <p class="description">For example: ride, cruise, hike or tour.</p>
	        </td>
	    </tr>
	        <tr>
	            <th><label for="activity_plural">Activity (plural)</label></th>
	            <td>
	                <input type="text" id="activity_plural" name="activity_plural"
	                    class="regular-text"
	                    value="<?php echo esc_attr($details['activity_plural']); ?>">
	            </td>
	        </tr>

	        <tr>
	            <th><label for="trip_description">Adventure Description</label></th>
	            <td>
	                <input type="text" id="trip_description" name="trip_description"
	                    class="regular-text"
	                    value="<?php echo esc_attr($details['trip_description']); ?>">
	            </td>
	        </tr>

	        <tr>

	            <th><label for="map_type">Map Type</label></th>

	            <td>

	                <select id="map_type" name="map_type">

	                    <option value="road" <?php selected($details['map_type'], 'road'); ?>>Road Adventure</option>

	                    <option value="cruise" <?php selected($details['map_type'], 'cruise'); ?>>Cruise</option>

	                    <option value="standard" <?php selected($details['map_type'], 'standard'); ?>>Standard Itinerary</option>

	                </select>

	                <p class="description">Controls the map features available for this Adventure. GPX activities can be used independently of the map type.</p>

	            </td>

	        </tr>


	        <tr>
	            <th><label for="trip_website_url">Adventure Website URL</label></th>
	            <td>
	                <input type="url" id="trip_website_url" name="trip_website_url"
	                    class="regular-text"
	                    value="<?php echo esc_attr($details['trip_website_url']); ?>">
	            </td>
	        </tr>

            <tr>
                <th><label for="starting_location_name">Starting Location</label></th>
                <td>
                    <input type="text"
                        id="starting_location_name"
                        name="starting_location_name"
                        class="regular-text"
                        value="<?php echo esc_attr($details['starting_location_name']); ?>">
                    <p class="description">
                        Optional starting point displayed before Day 1 on the route map.
                    </p>
                </td>
            </tr>

            <tr>
                <th><label for="starting_location_latitude">Starting Latitude</label></th>
                <td>
                    <input type="number" step="any"
                        id="starting_location_latitude"
                        name="starting_location_latitude"
                        value="<?php echo esc_attr($details['starting_location_latitude']); ?>">
                </td>
            </tr>

            <tr>
                <th><label for="starting_location_longitude">Starting Longitude</label></th>
                <td>
                    <input type="number" step="any"
                        id="starting_location_longitude"
                        name="starting_location_longitude"
                        value="<?php echo esc_attr($details['starting_location_longitude']); ?>">
                </td>
            </tr>

            <tr>
                <th><label for="enable_gpx_tracks">Enable GPX Tracks & Activities</label></th>
                <td>
                    <input type="hidden" name="enable_gpx_tracks_present" value="1">
                    <label>
                        <input type="checkbox" id="enable_gpx_tracks"
                            name="enable_gpx_tracks" value="1"
                            <?php checked(!empty($details['enable_gpx_tracks'])); ?>>
                        Enable GPX tracks and activities on this Adventure's maps.
                    </label>
                </td>
            </tr>

            <tr>
                <th><label>Adventure GPX Tracks & Activities</label></th>
                <td>
                    <div class="aussie-lap-gpx-selector" data-gpx-selector="adventure">
                        <input type="hidden" name="adventure_gpx_present" value="1">
                        <?php
                        $adventure_gpx_ids = aussie_lap_sanitize_gpx_attachment_ids(
                            $details['adventure_gpx_ids'] ?? array()
                        );

                        foreach ($adventure_gpx_ids as $gpx_id) :
                            $gpx_file = get_attached_file($gpx_id);
                            $gpx_name = $gpx_file ? basename($gpx_file) : get_the_title($gpx_id);
                        ?>
                            <div class="aussie-lap-gpx-item">
                                <input type="hidden" name="adventure_gpx_ids[]"
                                    value="<?php echo esc_attr($gpx_id); ?>">
                                <span><?php echo esc_html($gpx_name); ?></span>
                                <button type="button" class="button-link-delete aussie-lap-gpx-remove">
                                    Remove
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="button aussie-lap-gpx-select"
                        data-gpx-target="adventure">
                        Select GPX Tracks
                    </button>

                    <p class="description">
                        Select one or more GPX files covering the whole Adventure.
                        Individual activity tracks can be attached to their itinerary stops.
                    </p>
                </td>
            </tr>

            <tr>
                <th><label for="countdown_date">Adventure Start Date</label></th>
                <td>
                    <input type="date" id="countdown_date" name="countdown_date"
                        value="<?php echo esc_attr($details['countdown_date']); ?>">
                    <p class="description">
                        The date this adventure officially begins. Leave blank to hide its countdown.
                    </p>
                </td>
            </tr>

            <tr>
                <th><label for="countdown_time">Adventure Start Time</label></th>
                <td>
                    <input type="time" id="countdown_time" name="countdown_time"
                        value="<?php echo esc_attr($details['countdown_time']); ?>">
                    <p class="description">
                        Optional. Uses midnight if no time is entered.
                    </p>
                </td>
            </tr>
		<tr>
		    <th><label for="introduction_page_id">Introduction Page</label></th>
		    <td>
		        <?php
		        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The helper sanitises the dropdown HTML using wp_kses() with an explicit allowlist.
		        echo aussie_lap_kses_page_dropdown(wp_dropdown_pages(array(
		            'name' => 'introduction_page_id',
		            'id' => 'introduction_page_id',
		            'selected' => absint($details['introduction_page_id']),
		            'show_option_none' => '— None selected —',
		            'option_none_value' => '0',
		            'post_status' => 'publish',
		            'echo' => false,
		        )));
		        ?>
		    </td>
		</tr>

		<tr>
		    <th><label for="itinerary_page_id">Itinerary Page</label></th>
		    <td>
		        <?php
		        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The helper sanitises the dropdown HTML using wp_kses() with an explicit allowlist.
		        echo aussie_lap_kses_page_dropdown(wp_dropdown_pages(array(
		            'name' => 'itinerary_page_id',
		            'id' => 'itinerary_page_id',
		            'selected' => absint($details['itinerary_page_id']),
		            'show_option_none' => '— None selected —',
		            'option_none_value' => '0',
		            'post_status' => 'publish',
		            'echo' => false,
		        )));
		        ?>
		    </td>
		</tr>

		<tr>
		    <th><label for="route_map_page_id">Route &amp; Map Page</label></th>
		    <td>
		        <?php
		        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The helper sanitises the dropdown HTML using wp_kses() with an explicit allowlist.
		        echo aussie_lap_kses_page_dropdown(wp_dropdown_pages(array(
		            'name' => 'route_map_page_id',
		            'id' => 'route_map_page_id',
		            'selected' => absint($details['route_map_page_id']),
		            'show_option_none' => '— None selected —',
		            'option_none_value' => '0',
		            'post_status' => 'publish',
		            'echo' => false,
		        )));
		        ?>
		    </td>
		</tr>

		<tr>
		    <th><label for="photo_gallery_page_id">Photo Gallery Page</label></th>
		    <td>
		        <?php
		        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The helper sanitises the dropdown HTML using wp_kses() with an explicit allowlist.
		        echo aussie_lap_kses_page_dropdown(wp_dropdown_pages(array(
		            'name' => 'photo_gallery_page_id',
		            'id' => 'photo_gallery_page_id',
		            'selected' => absint($details['photo_gallery_page_id']),
		            'show_option_none' => '— None selected —',
		            'option_none_value' => '0',
		            'post_status' => 'publish',
		            'echo' => false,
		        )));
		        ?>
		    </td>
		</tr>
	        <tr>
	            <th><label for="trip_updates_page_id">Updates Page</label></th>
	            <td>
	                <?php
	                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The helper sanitises the dropdown HTML using wp_kses() with an explicit allowlist.
	                echo aussie_lap_kses_page_dropdown(wp_dropdown_pages(array(
	                    'name' => 'trip_updates_page_id',
	                    'id' => 'trip_updates_page_id',
	                    'selected' => absint($details['trip_updates_page_id']),
	                    'show_option_none' => '— None selected —',
	                    'option_none_value' => '0',
	                    'post_status' => 'publish',
	                    'echo' => false,
	                )));
	                ?>
	            </td>
	        </tr>

	        <tr>
	            <th><label for="places_to_see_page_id">Places to See Page</label></th>
	            <td>
	                <?php
	                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The helper sanitises the dropdown HTML using wp_kses() with an explicit allowlist.
	                echo aussie_lap_kses_page_dropdown(wp_dropdown_pages(array(
	                    'name' => 'places_to_see_page_id',
	                    'id' => 'places_to_see_page_id',
	                    'selected' => absint($details['places_to_see_page_id']),
	                    'show_option_none' => '— None selected —',
	                    'option_none_value' => '0',
	                    'post_status' => 'publish',
	                    'echo' => false,
	                )));
	                ?>
	            </td>
	        </tr>

                <tr>
                    <th><label for="food_drink_venues_page_id">Food &amp; Drink Venues Page</label></th>
                    <td>
                        <?php
                        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The helper sanitises the dropdown HTML using wp_kses() with an explicit allowlist.
                        echo aussie_lap_kses_page_dropdown(wp_dropdown_pages(array(
                            'name' => 'food_drink_venues_page_id',
                            'id' => 'food_drink_venues_page_id',
                            'selected' => absint($details['food_drink_venues_page_id']),
                            'show_option_none' => '— None selected —',
                            'option_none_value' => '0',
                            'post_status' => 'publish',
                            'echo' => false,
                        )));
                        ?>

                    </td>
                </tr>

	        <tr>
	            <th>Distance Tracking</th>
	            <td>
	                <label>
                           <input type="hidden" name="track_distance_present" value="1">
                           <input type="checkbox" name="track_distance" value="1"
                <?php checked(!empty($details['track_distance'])); ?>>
	                    Track adventure distance
	                </label>
	            </td>
	        </tr>

	        <tr>
	            <th><label for="distance_unit">Distance Unit</label></th>
	            <td>
	                <select id="distance_unit" name="distance_unit">
	                    <option value="km" <?php selected($details['distance_unit'], 'km'); ?>>Kilometres (km)</option>
	                    <option value="mi" <?php selected($details['distance_unit'], 'mi'); ?>>Miles (mi)</option>
	                </select>
	            </td>
	        </tr>

	        <tr>
	            <th><label for="accommodation_currency">Accommodation Currency</label></th>
	            <td>
	                <select id="accommodation_currency" name="accommodation_currency">
	                    <?php
	                    $currencies = array(
	                        'AUD' => 'Australian Dollar',
	                        'USD' => 'US Dollar',
	                        'EUR' => 'Euro',
	                        'GBP' => 'British Pound',
	                        'NZD' => 'New Zealand Dollar',
	                        'CAD' => 'Canadian Dollar',
	                        'CHF' => 'Swiss Franc',
	                        'JPY' => 'Japanese Yen',
	                    );

	                    foreach ($currencies as $code => $label) :
	                    ?>
	                        <option value="<?php echo esc_attr($code); ?>"
	                            <?php selected($details['accommodation_currency'], $code); ?>>
	                            <?php echo esc_html($code . ' — ' . $label); ?>
	                        </option>
	                    <?php endforeach; ?>
	                </select>
	            </td>
	        </tr>
	    </table>


        <script>
        jQuery(function($) {
            function toggleCampingCategory() {
                var isCamping = $('#adventure_type').val() === 'camping';

                $('#camping_category_row').toggle(isCamping);
                $('.camping-detail-row').toggle(isCamping);
            }

            $('#adventure_type').on('change', toggleCampingCategory);
            toggleCampingCategory();
        });
        </script>

        <?php
	}

	/**
	 * Save Adventure Details settings.
	 */
	function aussie_lap_save_adventure_details($post_id) {

	    if (
                !isset($_POST['aussie_lap_adventure_details_nonce']) ||
                !is_scalar($_POST['aussie_lap_adventure_details_nonce'])
            ) {
	        return;
	    }

	    if (!wp_verify_nonce(
	        sanitize_text_field(wp_unslash($_POST['aussie_lap_adventure_details_nonce'])),
	        'aussie_lap_save_adventure_details'
	    )) {
	        return;
	    }

	    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
	        return;
	    }

	    if (wp_is_post_revision($post_id)) {
	        return;
	    }

	    if (get_post_type($post_id) !== 'lap_adventure') {
	        return;
	    }

	    if (!current_user_can('edit_post', $post_id)) {
	        return;
	    }

	    $existing_adventure_details = get_post_meta(
                $post_id,
                '_aussie_lap_adventure_details',
                true
            );

        // Start with existing metadata so unrelated settings are preserved.
        $details = is_array($existing_adventure_details)
            ? $existing_adventure_details
            : array();

        // Save Adventure Type.
        $allowed_adventure_types = array('touring', 'camping', 'cruise', 'other');

        $submitted_adventure_type = isset($_POST['adventure_type']) && is_scalar($_POST['adventure_type'])
            ? sanitize_key(wp_unslash($_POST['adventure_type']))
            : '';

        if (in_array($submitted_adventure_type, $allowed_adventure_types, true)) {
            $details['adventure_type'] = $submitted_adventure_type;
        } elseif (!in_array($details['adventure_type'] ?? '', $allowed_adventure_types, true)) {
            // Infer the type for older Adventures that have not been classified.
            $details['adventure_type'] =
                (($details['map_type'] ?? '') === 'cruise') ? 'cruise' : 'touring';
        }


        // Save Camping Category only for Camping Adventures.
        $allowed_camping_categories = array(
            'overnight',
            'weekend',
            'short_adventures',
        );

        if (($details['adventure_type'] ?? '') === 'camping') {
            if (isset($_POST['camping_category']) && is_scalar($_POST['camping_category'])) {
                $submitted_camping_category = sanitize_key(
                    wp_unslash($_POST['camping_category'])
                );

                $details['camping_category'] = in_array(
                    $submitted_camping_category,
                    $allowed_camping_categories,
                    true
                ) ? $submitted_camping_category : '';
            }
        } else {
            $details['camping_category'] = '';
        }

        // Save submitted text fields without overwriting missing values.
        $text_fields = array(
            'trip_title',
            'activity_singular',
            'activity_plural',
            'trip_description',
        );

        foreach ($text_fields as $field) {
            if (isset($_POST[$field]) && is_scalar($_POST[$field])) {
                $details[$field] = sanitize_text_field(
                    wp_unslash($_POST[$field])
                );
            }
        }
            $allowed_map_types = array('road', 'cruise', 'standard');

            $submitted_map_type = isset($_POST['map_type']) && is_scalar($_POST['map_type'])
                ? sanitize_key(wp_unslash($_POST['map_type']))
                : '';

            $existing_map_type = is_array($existing_adventure_details)
                ? ($existing_adventure_details['map_type'] ?? '')
                : '';

            $adventure_slug = get_post_field('post_name', $post_id);
            $default_map_type = in_array(
                $adventure_slug,
                array('mediterranean-cruise', 'pacific-cruise'),
                true
            ) ? 'cruise' : 'road';

            if (in_array($submitted_map_type, $allowed_map_types, true)) {
                $details['map_type'] = $submitted_map_type;
            } elseif (in_array($existing_map_type, $allowed_map_types, true)) {
                $details['map_type'] = $existing_map_type;
            } else {
                $details['map_type'] = $default_map_type;
            }

                        // Save optional website URL when submitted.
            if (isset($_POST['trip_website_url']) && is_scalar($_POST['trip_website_url'])) {
                $details['trip_website_url'] = esc_url_raw(
                    wp_unslash($_POST['trip_website_url'])
                );
            }

            // Save optional starting location name when submitted.
            if (isset($_POST['starting_location_name']) && is_scalar($_POST['starting_location_name'])) {
                $details['starting_location_name'] = sanitize_text_field(
                    wp_unslash($_POST['starting_location_name'])
                );
            }

            // Save and validate starting coordinates when submitted.
            if (isset($_POST['starting_location_latitude']) && is_scalar($_POST['starting_location_latitude'])) {
                $latitude = trim(sanitize_text_field(wp_unslash($_POST['starting_location_latitude'])));

                $details['starting_location_latitude'] =
                    is_numeric($latitude) && $latitude >= -90 && $latitude <= 90
                        ? (float) $latitude
                        : '';
            }

            if (isset($_POST['starting_location_longitude']) && is_scalar($_POST['starting_location_longitude'])) {
                $longitude = trim(sanitize_text_field(wp_unslash($_POST['starting_location_longitude'])));

                $details['starting_location_longitude'] =
                    is_numeric($longitude) && $longitude >= -180 && $longitude <= 180
                        ? (float) $longitude
                        : '';
            }

                        // Save page assignments only when submitted.
            $page_fields = array(
                'introduction_page_id',
                'itinerary_page_id',
                'route_map_page_id',
                'photo_gallery_page_id',
                'trip_updates_page_id',
                'places_to_see_page_id',
                'food_drink_venues_page_id',
            );

            foreach ($page_fields as $field) {
                if (isset($_POST[$field]) && is_scalar($_POST[$field])) {
                    $details[$field] = absint(wp_unslash($_POST[$field]));
                }
            }

            if (isset($_POST['track_distance_present'])) {
                $details['track_distance'] = isset($_POST['track_distance']) ? 1 : 0;
            }

	                // Save distance unit only when submitted.
            if (isset($_POST['distance_unit']) && is_scalar($_POST['distance_unit'])) {
                $distance_unit = sanitize_text_field(wp_unslash($_POST['distance_unit']));

                if (in_array($distance_unit, array('km', 'mi'), true)) {
                    $details['distance_unit'] = $distance_unit;
                }
            }

            // Save accommodation currency only when submitted.
            if (isset($_POST['accommodation_currency']) && is_scalar($_POST['accommodation_currency'])) {
                $currency = sanitize_text_field(wp_unslash($_POST['accommodation_currency']));

                $allowed_currencies = array('AUD', 'USD', 'EUR', 'GBP', 'NZD', 'CAD', 'CHF', 'JPY');

                if (in_array($currency, $allowed_currencies, true)) {
                    $details['accommodation_currency'] = $currency;
                }
            }

                        // Save countdown date only when submitted.
            if (isset($_POST['countdown_date']) && is_scalar($_POST['countdown_date'])) {
                $countdown_date = sanitize_text_field(wp_unslash($_POST['countdown_date']));

                if (
                    $countdown_date !== '' &&
                    preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $countdown_date)
                ) {
                    $date_parts = explode('-', $countdown_date);

                    if (!checkdate((int) $date_parts[1], (int) $date_parts[2], (int) $date_parts[0])) {
                        $countdown_date = '';
                    }
                } else {
                    $countdown_date = '';
                }

                $details['countdown_date'] = $countdown_date;
            }

            // Save countdown time only when submitted.
            if (isset($_POST['countdown_time']) && is_scalar($_POST['countdown_time'])) {
                $countdown_time = sanitize_text_field(wp_unslash($_POST['countdown_time']));

                $details['countdown_time'] = preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $countdown_time)
                    ? $countdown_time
                    : '';
            }

            // Save the GPX display setting. Existing Adventures default to disabled.
              if (isset($_POST['enable_gpx_tracks_present'])) {
                  $enable_gpx_tracks = isset($_POST['enable_gpx_tracks']) && is_scalar($_POST['enable_gpx_tracks'])
                      ? sanitize_text_field(wp_unslash($_POST['enable_gpx_tracks']))
                      : '';

                  $details['enable_gpx_tracks'] = ('1' === $enable_gpx_tracks) ? 1 : 0;
              } else {
                  $details['enable_gpx_tracks'] = (
                      is_array($existing_adventure_details)
                      && !empty($existing_adventure_details['enable_gpx_tracks'])
                  ) ? 1 : 0;
              }

              // Save whole-adventure GPX attachments.
            if (isset($_POST['adventure_gpx_present'])) {
                if (isset($_POST['adventure_gpx_ids']) && is_array($_POST['adventure_gpx_ids'])) {
                      // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each submitted ID is validated by aussie_lap_sanitize_gpx_attachment_ids() below.
                      $submitted_gpx_ids = wp_unslash($_POST['adventure_gpx_ids']);
                  } else {
                      $submitted_gpx_ids = array();
                  }

                if (!is_array($submitted_gpx_ids)) {
                    $submitted_gpx_ids = array();
                }

                $details['adventure_gpx_ids'] =
                    aussie_lap_sanitize_gpx_attachment_ids($submitted_gpx_ids);
            } else {
                $existing_gpx_ids = is_array($existing_adventure_details)
                    ? ($existing_adventure_details['adventure_gpx_ids'] ?? array())
                    : array();

                $details['adventure_gpx_ids'] =
                    aussie_lap_sanitize_gpx_attachment_ids($existing_gpx_ids);
            }

            // Save Camping Adventure fields when submitted.
            $camping_text_fields = array(
                'camping_destination',
                'campground_name',
                'campground_address',
                'camping_motorcycle',
            );

            foreach ($camping_text_fields as $field) {
                if (isset($_POST[$field]) && is_scalar($_POST[$field])) {
                    $details[$field] = sanitize_text_field(wp_unslash($_POST[$field]));
                }
            }

            if (isset($_POST['campground_website_url']) && is_scalar($_POST['campground_website_url'])) {
                $details['campground_website_url'] = esc_url_raw(wp_unslash($_POST['campground_website_url']));
            }

            if (isset($_POST['campground_directions_url']) && is_scalar($_POST['campground_directions_url'])) {
                $details['campground_directions_url'] = esc_url_raw(wp_unslash($_POST['campground_directions_url']));
            }

            if (isset($_POST['camping_equipment']) && is_scalar($_POST['camping_equipment'])) {
                $details['camping_equipment'] = sanitize_textarea_field(wp_unslash($_POST['camping_equipment']));
            }

            // Validate Camping trip dates.
            foreach (array('trip_date_from', 'trip_date_to') as $field) {
                if (isset($_POST[$field]) && is_scalar($_POST[$field])) {
                    $date = sanitize_text_field(wp_unslash($_POST[$field]));

                    if ($date !== '') {
                        if (preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $date)) {
                            $parts = explode('-', $date);

                            if (!checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
                                $date = '';
                            }
                        } else {
                            $date = '';
                        }
                    }

                    $details[$field] = $date;
                }
            }

            // Validate optional Camping distance.
            if (isset($_POST['camping_distance']) && is_scalar($_POST['camping_distance'])) {
                $distance = trim((string) wp_unslash($_POST['camping_distance']));

                $details['camping_distance'] = (
                    $distance !== '' &&
                    is_numeric($distance) &&
                    (float) $distance >= 0
                ) ? (float) $distance : '';
            }

            // Validate optional number of Camping nights.
            if (isset($_POST['camping_nights']) && is_scalar($_POST['camping_nights'])) {
                $nights = trim((string) wp_unslash($_POST['camping_nights']));

                $details['camping_nights'] = (
                    $nights !== '' &&
                    ctype_digit($nights)
                ) ? absint($nights) : '';
            }

            update_post_meta(
	        $post_id,
	        '_aussie_lap_adventure_details',
	        $details
	    );

            // Synchronise the WordPress post title with Trip Title when appropriate.
            // Preserve existing custom WordPress titles.
            $trip_title = trim((string) ($details['trip_title'] ?? ''));
            $previous_trip_title = is_array($existing_adventure_details)
                ? trim((string) ($existing_adventure_details['trip_title'] ?? ''))
                : '';
            $current_post_title = (string) get_post_field('post_title', $post_id);

            $should_sync_title = (
                $current_post_title === '' ||
                (
                    $previous_trip_title !== '' &&
                    $current_post_title === $previous_trip_title
                )
            );

            if (
                $trip_title !== '' &&
                $should_sync_title &&
                $current_post_title !== $trip_title
            ) {
                remove_action('save_post_lap_adventure', 'aussie_lap_save_adventure_details');

                wp_update_post(wp_slash(array(
                    'ID'         => $post_id,
                    'post_title' => $trip_title,
                )));

                add_action('save_post_lap_adventure', 'aussie_lap_save_adventure_details');
            }

	}
	add_action('save_post_lap_adventure', 'aussie_lap_save_adventure_details');

	/**
	 * Add itinerary details to the Itinerary Stop editor.
	 */
	function aussie_lap_add_stop_fields() {

	    add_meta_box(
	        'aussie_lap_stop_details',
	        'Daily Travel Details',
	        'aussie_lap_stop_fields_html',
	        'lap_stop',
	        'normal',
	        'high'
	    );
	}
	add_action('add_meta_boxes', 'aussie_lap_add_stop_fields');

/**
 * Add Adventure Assignment to the Itinerary Stop editor.
 */
function aussie_lap_add_stop_adventure_metabox() {

    add_meta_box(
        'aussie_lap_stop_adventure',
        'Adventure Assignment',
        'aussie_lap_stop_adventure_html',
        'lap_stop',
        'side',
        'high'
    );
}
add_action('add_meta_boxes', 'aussie_lap_add_stop_adventure_metabox');


/**
 * Display the Adventure Assignment selector.
 */
function aussie_lap_stop_adventure_html($post) {

    wp_nonce_field(
        'aussie_lap_save_stop_adventure',
        'aussie_lap_stop_adventure_nonce'
    );

    $selected_adventure = absint(
        get_post_meta($post->ID, '_lap_adventure_id', true)
    );

    $adventures = get_posts(array(
        'post_type'      => 'lap_adventure',
        'post_status'    => array('publish', 'draft', 'private'),
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ));
    ?>

    <p>
        <label for="lap_adventure_id">
            <strong>Belongs to Adventure</strong>
        </label>
    </p>

    <select name="lap_adventure_id" id="lap_adventure_id" required
        class="lap-admin-full-width">

        <option value="">— Select an Adventure —</option>

        <?php foreach ($adventures as $adventure) : ?>
            <option value="<?php echo esc_attr($adventure->ID); ?>"
                <?php selected($selected_adventure, $adventure->ID); ?>>
                <?php echo esc_html($adventure->post_title); ?>
            </option>
        <?php endforeach; ?>

    </select>

    <?php if (empty($adventures)) : ?>
        <p class="description">
            Create an Adventure before adding itinerary stops.
        </p>
    <?php else : ?>
        <p class="description">
            Select which Adventure this itinerary stop belongs to.
        </p>
    <?php endif; ?>

    <?php
}


/**
 * Save the Adventure Assignment for an itinerary stop.
 */
function aussie_lap_save_stop_adventure($post_id) {

    if (!isset($_POST['aussie_lap_stop_adventure_nonce'])) {
        return;
    }

    if (!wp_verify_nonce(
        sanitize_text_field(wp_unslash($_POST['aussie_lap_stop_adventure_nonce'])),
        'aussie_lap_save_stop_adventure'
    )) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (wp_is_post_revision($post_id)) {
        return;
    }

    if (get_post_type($post_id) !== 'lap_stop') {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $adventure_id = isset($_POST['lap_adventure_id'])
        ? absint(wp_unslash($_POST['lap_adventure_id']))
        : 0;

    if (
        !$adventure_id ||
        get_post_type($adventure_id) !== 'lap_adventure' ||
        get_post_status($adventure_id) === 'trash'
    ) {
        return;
    }

    // Confirm the current user can edit the selected Adventure.
    if (!current_user_can('edit_post', $adventure_id)) {
        return;
    }

    update_post_meta(
        $post_id,
        '_lap_adventure_id',
        $adventure_id
    );
}
add_action('save_post_lap_stop', 'aussie_lap_save_stop_adventure');


/**
 * Display itinerary fields.
 */
function aussie_lap_stop_fields_html($post) {

    wp_nonce_field('aussie_lap_save_stop', 'aussie_lap_stop_nonce');
    $adventure_id = absint(
        get_post_meta($post->ID, '_lap_adventure_id', true)
    );

    $trip_details = aussie_lap_get_trip_details($adventure_id);
    $distance_unit = in_array($trip_details['distance_unit'], array('km', 'mi'), true)
        ? $trip_details['distance_unit'] : 'km';
    $accommodation_currency = preg_match('/^[A-Z]{3}$/', $trip_details['accommodation_currency'])
        ? $trip_details['accommodation_currency'] : 'AUD';

    $fields = array(
        'lap_date' => '',
        'lap_start' => '',
        'lap_destination' => '',
        'lap_distance' => '',
        'lap_accommodation' => '',
        'lap_accommodation_cost' => '',
        'lap_fuel_stops' => '',
        'lap_itinerary_change_note' => '',
        'lap_latitude' => '',
        'lap_longitude' => ''
    );

    foreach ($fields as $key => $default) {
        $fields[$key] = get_post_meta($post->ID, '_' . $key, true);
    }
    ?>

    <table class="form-table">

        <tr>
            <th><label for="lap_date">Travel Date</label></th>
            <td>
                <input type="date" id="lap_date" name="lap_date"
                    value="<?php echo esc_attr($fields['lap_date']); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_start">Starting Location</label></th>
            <td>
                <input type="text" class="regular-text"
                    id="lap_start" name="lap_start"
                    value="<?php echo esc_attr($fields['lap_start']); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_destination">Destination</label></th>
            <td>
                <input type="text" class="regular-text"
                    id="lap_destination" name="lap_destination"
                    value="<?php echo esc_attr($fields['lap_destination']); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_distance">Distance (<?php echo esc_html($distance_unit); ?>)</label></th>
            <td>
                <input type="number" step="0.1" min="0"
                    id="lap_distance" name="lap_distance"
                    value="<?php echo esc_attr($fields['lap_distance']); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_accommodation">Overnight Accommodation</label></th>
            <td>
                <input type="text" class="regular-text"
                    id="lap_accommodation" name="lap_accommodation"
                    value="<?php echo esc_attr($fields['lap_accommodation']); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_accommodation_cost">Accommodation Cost (<?php echo esc_html($accommodation_currency); ?>)</label></th>
            <td>
                <input type="number" step="0.01" min="0"
                    id="lap_accommodation_cost" name="lap_accommodation_cost"
                    value="<?php echo esc_attr($fields['lap_accommodation_cost']); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_fuel_stops">Fuel Stops</label></th>
            <td>
                <textarea class="large-text" rows="3"
                    id="lap_fuel_stops" name="lap_fuel_stops"><?php
                    echo esc_textarea($fields['lap_fuel_stops']);
                ?></textarea>
            </td>
        </tr>

        <tr>
            <th><label for="lap_itinerary_change_note">Itinerary Change Note</label></th>
            <td>
                <textarea class="large-text" rows="3"
                    id="lap_itinerary_change_note" name="lap_itinerary_change_note"><?php
                    echo esc_textarea($fields['lap_itinerary_change_note']);
                ?></textarea>
                <p class="description">Optional public explanation for a change to this part of the itinerary.</p>
            </td>
        </tr>

        <tr>
            <th><label for="lap_latitude">Destination Latitude</label></th>
            <td>
                <input type="text" id="lap_latitude" name="lap_latitude"
                    value="<?php echo esc_attr($fields['lap_latitude']); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_longitude">Destination Longitude</label></th>
            <td>
                <input type="text" id="lap_longitude" name="lap_longitude"
                    value="<?php echo esc_attr($fields['lap_longitude']); ?>">
            </td>
        </tr>

    </table>

    <?php
}


/**
 * Save itinerary details.
 */
function aussie_lap_save_stop_fields($post_id) {

    if (
        !isset($_POST['aussie_lap_stop_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['aussie_lap_stop_nonce'])),
            'aussie_lap_save_stop'
        )
    ) {
        return;
    }

    if (
        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||
        wp_is_post_revision($post_id) ||
        get_post_type($post_id) !== 'lap_stop'
    ) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $fields = array(
        'lap_date' => 'sanitize_text_field',
        'lap_start' => 'sanitize_text_field',
        'lap_destination' => 'sanitize_text_field',
        'lap_distance' => 'sanitize_text_field',
        'lap_accommodation' => 'sanitize_text_field',
        'lap_accommodation_cost' => 'sanitize_text_field',
        'lap_fuel_stops' => 'sanitize_textarea_field',
        'lap_itinerary_change_note' => 'sanitize_textarea_field',
        'lap_latitude' => 'sanitize_text_field',
        'lap_longitude' => 'sanitize_text_field'
    );

    foreach ($fields as $field => $sanitizer) {

        if (isset($_POST[$field]) && is_scalar($_POST[$field])) {

            // Each field uses the sanitiser defined in the fields map above.
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The scalar POST value is unslashed here and passed immediately to its field-specific sanitiser.
            $raw_value = wp_unslash($_POST[$field]);

            $value = call_user_func($sanitizer, $raw_value);

            update_post_meta($post_id, '_' . $field, $value);
        }
    }
}
add_action('save_post_lap_stop', 'aussie_lap_save_stop_fields');

/**
 * Keep the itinerary stop title in sync with its destination.
 */
function aussie_lap_sync_stop_title($post_id) {

    static $updating = false;

    if (
        $updating ||
        wp_is_post_revision($post_id) ||
        wp_is_post_autosave($post_id)
    ) {
        return;
    }

    $destination = get_post_meta(
        $post_id,
        '_lap_destination',
        true
    );

    if ($destination === '') {
        return;
    }

    $post = get_post($post_id);

    if (!$post || $post->post_title === $destination) {
        return;
    }

    $updating = true;

    wp_update_post(array(
        'ID' => $post_id,
        'post_title' => $destination
    ));

    $updating = false;
}
add_action('save_post_lap_stop', 'aussie_lap_sync_stop_title', 20);
/**
 * Additional route, fuel and accommodation fields.
 */
function aussie_lap_add_extra_stop_fields() {

    add_meta_box(
        'aussie_lap_extra_details',
        'Route, Fuel & Accommodation Information',
        'aussie_lap_extra_stop_fields_html',
        'lap_stop',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'aussie_lap_add_extra_stop_fields');


/**
 * Display additional itinerary fields.
 */
function aussie_lap_extra_stop_fields_html($post) {

    wp_nonce_field('aussie_lap_save_extra', 'aussie_lap_extra_nonce');

    $adventure_id = absint(
        get_post_meta($post->ID, '_lap_adventure_id', true)
    );

    $trip_details = aussie_lap_get_trip_details($adventure_id);
    $distance_unit = in_array($trip_details['distance_unit'], array('km', 'mi'), true)
        ? $trip_details['distance_unit'] : 'km';

    $fields = array(
        'lap_day_number',
        'lap_route_deviations',
        'lap_day_type',
        'lap_travel_notes',
        'lap_google_link',
        'lap_petrol_stop',
        'lap_petrol_distance',
        'lap_accommodation_type',
        'lap_accommodation_address',
        'lap_accommodation_phone',
        'lap_accommodation_website',
        'lap_accommodation_booking'
    );

    foreach ($fields as $field) {
        $$field = get_post_meta($post->ID, '_' . $field, true);
    }
    ?>

    <table class="form-table">

        <tr>
            <th><label for="lap_day_number">Day Number</label></th>
            <td>
                <input type="number" min="1" step="1"
                    id="lap_day_number" name="lap_day_number"
                    value="<?php echo esc_attr($lap_day_number); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_route_deviations">Route Deviations</label></th>
            <td>
                <textarea class="large-text" rows="2"
                    id="lap_route_deviations" name="lap_route_deviations"><?php
                    echo esc_textarea($lap_route_deviations);
                ?></textarea>
            </td>
        </tr>

        <tr>
            <th><label for="lap_day_type">Day Type</label></th>
            <td>
                <?php
                $day_type = $lap_day_type;
                if ($day_type === '') {
                    $day_type = $lap_non_travel_day === '1'
                        ? 'Rest Day'
                        : 'Travel Day';
                }
                ?>
                <select id="lap_day_type" name="lap_day_type">
                    <?php
                    $day_types = array(
                        'Travel Day',
                        'Rest Day',
                        'At Sea',
                        'Port Day',
                        'Activity Day'
                    );
                    foreach ($day_types as $type) :
                    ?>
                        <option value="<?php echo esc_attr($type); ?>"
                            <?php selected($day_type, $type); ?>>
                            <?php echo esc_html($type); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="description">
                    Select the type of day for this itinerary entry.
                </p>
            </td>
        </tr>

        <tr>
            <th><label for="lap_travel_notes">Travel Notes</label></th>
            <td>
                <textarea class="large-text" rows="3"
                    id="lap_travel_notes" name="lap_travel_notes"><?php
                    echo esc_textarea($lap_travel_notes);
                ?></textarea>
            </td>
        </tr>

        <tr>
            <th><label for="lap_google_link">Google Maps Link</label></th>
            <td>
                <input type="url" class="large-text"
                    id="lap_google_link" name="lap_google_link"
                    value="<?php echo esc_attr($lap_google_link); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_petrol_stop">Petrol Stop</label></th>
            <td>
                <input type="text" class="regular-text"
                    id="lap_petrol_stop" name="lap_petrol_stop"
                    value="<?php echo esc_attr($lap_petrol_stop); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_petrol_distance">Petrol Stop Distance (<?php echo esc_html($distance_unit); ?>)</label></th>
            <td>
                <input type="number" step="0.1" min="0"
                    id="lap_petrol_distance" name="lap_petrol_distance"
                    value="<?php echo esc_attr($lap_petrol_distance); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_accommodation_type">Accommodation Type</label></th>
            <td>
                <input type="text" class="regular-text"
                    id="lap_accommodation_type" name="lap_accommodation_type"
                    value="<?php echo esc_attr($lap_accommodation_type); ?>"
                    placeholder="Camping, Room, Hotel, etc.">
            </td>
        </tr>

        <tr>
            <th><label for="lap_accommodation_address">Accommodation Address</label></th>
            <td>
                <textarea class="large-text" rows="2"
                    id="lap_accommodation_address"
                    name="lap_accommodation_address"><?php
                    echo esc_textarea($lap_accommodation_address);
                ?></textarea>
            </td>
        </tr>

        <tr>
            <th><label for="lap_accommodation_phone">Accommodation Phone</label></th>
            <td>
                <input type="text" class="regular-text"
                    id="lap_accommodation_phone"
                    name="lap_accommodation_phone"
                    value="<?php echo esc_attr($lap_accommodation_phone); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_accommodation_website">Accommodation Website</label></th>
            <td>
                <input type="url" class="large-text"
                    id="lap_accommodation_website"
                    name="lap_accommodation_website"
                    value="<?php echo esc_attr($lap_accommodation_website); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_accommodation_booking">Booking Link</label></th>
            <td>
                <input type="url" class="large-text"
                    id="lap_accommodation_booking"
                    name="lap_accommodation_booking"
                    value="<?php echo esc_attr($lap_accommodation_booking); ?>">
            </td>
        </tr>

    </table>

    <?php
}


/**
 * Save additional itinerary fields.
 */
function aussie_lap_save_extra_stop_fields($post_id) {

    if (
        !isset($_POST['aussie_lap_extra_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['aussie_lap_extra_nonce'])),
            'aussie_lap_save_extra'
        )
    ) {
        return;
    }

    if (
        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||
        wp_is_post_revision($post_id) ||
        get_post_type($post_id) !== 'lap_stop'
    ) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $fields = array(
        'lap_day_number' => 'absint',
        'lap_route_deviations' => 'sanitize_textarea_field',
        'lap_travel_notes' => 'sanitize_textarea_field',
        'lap_google_link' => 'esc_url_raw',
        'lap_petrol_stop' => 'sanitize_text_field',
        'lap_petrol_distance' => 'sanitize_text_field',
        'lap_accommodation_type' => 'sanitize_text_field',
        'lap_accommodation_address' => 'sanitize_textarea_field',
        'lap_accommodation_phone' => 'sanitize_text_field',
        'lap_accommodation_website' => 'esc_url_raw',
        'lap_accommodation_booking' => 'esc_url_raw'
    );

    foreach ($fields as $field => $sanitizer) {

        if (isset($_POST[$field]) && is_scalar($_POST[$field])) {
            // Each field uses the sanitiser defined in the fields map above.
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The scalar POST value is unslashed here and passed immediately to its field-specific sanitiser.
            $raw_value = wp_unslash($_POST[$field]);

            $value = call_user_func($sanitizer, $raw_value);

            update_post_meta($post_id, '_' . $field, $value);
        }
    }

    // Save the selected Day Type and maintain the legacy non-travel flag.
    $allowed_day_types = array(
        'Travel Day',
        'Rest Day',
        'At Sea',
        'Port Day',
        'Activity Day'
    );

    if (isset($_POST['lap_day_type']) && is_scalar($_POST['lap_day_type'])) {
        $day_type = sanitize_text_field(
            wp_unslash($_POST['lap_day_type'])
        );

        if (in_array($day_type, $allowed_day_types, true)) {
            update_post_meta($post_id, '_lap_day_type', $day_type);

            update_post_meta(
                $post_id,
                '_lap_non_travel_day',
                in_array($day_type, array('Rest Day', 'At Sea'), true)
                    ? '1'
                    : '0'
            );
        }
    }
}
add_action('save_post_lap_stop', 'aussie_lap_save_extra_stop_fields');
/**
 * Noiesmo Adventure Manager - CSV Itinerary Importer
 */

add_action('admin_menu', function () {
    add_submenu_page(
        'aussie-lap-manager',
        'Import Itinerary',
        'Import Itinerary',
        'edit_posts',
        'aussie-lap-import',
        'aussie_lap_import_page'
    );
});

/**
 * Return saved trip details, using current site wording as defaults.
 */
/**
 * Return saved trip details.
 *
 * When an Adventure ID is supplied, load that Adventure's settings.
 * Otherwise, retain the legacy global settings during migration.
 */
function aussie_lap_get_trip_details($adventure_id = 0) {

$defaults = array(
    'trip_title'                 => 'My Adventure',
    'activity_singular'          => 'travel day',
    'activity_plural'            => 'travel days',
    'trip_description'           => 'adventure',
    'trip_website_url'           => home_url('/'),
    'trip_updates_page_id'       => 0,
    'places_to_see_page_id'      => 0,
    'food_drink_venues_page_id'  => 0,
    'track_distance'             => true,
    'distance_unit'              => 'km',
    'accommodation_currency'     => 'AUD',
    'starting_location_name'     => '',
    'starting_location_latitude'  => '',
    'starting_location_longitude' => '',
);
    $adventure_id = absint($adventure_id);

    if ($adventure_id && get_post_type($adventure_id) === 'lap_adventure') {

        $saved = get_post_meta(
            $adventure_id,
            '_aussie_lap_adventure_details',
            true
        );

        if (!is_array($saved)) {
            $saved = array();
        }

// Use the saved Trip Title, falling back to the Adventure post title.
	if (empty($saved['trip_title'])) {
	    $saved['trip_title'] = get_the_title($adventure_id);
	}

	return wp_parse_args($saved, $defaults);
      }

    // Legacy fallback while existing features are being converted.
    $saved = get_option('aussie_lap_trip_details', array());

    return wp_parse_args(
        is_array($saved) ? $saved : array(),
        $defaults
    );
}
/**
 * Resolve an Adventure from its ID, slug or current WordPress page.
 *
 * Explicit Adventure ID or slug takes priority.
 * Otherwise, identify the Adventure using the current page ID
 * stored in Adventure Details.
 *
 * Returns the Adventure post ID, or 0 if it cannot be found
 * or the page is associated with multiple Adventures.
 */
function aussie_lap_get_adventure_id($adventure = 0) {

    // An explicitly supplied Adventure ID or slug takes priority.
    if (
        $adventure !== 0 &&
        $adventure !== '0' &&
        $adventure !== ''
    ) {

        if (is_numeric($adventure)) {

            $adventure_id = absint($adventure);

            return (
                $adventure_id &&
                get_post_type($adventure_id) === 'lap_adventure'
            ) ? $adventure_id : 0;
        }

        if (is_string($adventure)) {

            $slug = sanitize_title($adventure);

            $post = get_page_by_path(
                $slug,
                OBJECT,
                'lap_adventure'
            );

            return $post ? absint($post->ID) : 0;
        }

        return 0;
    }

    // No explicit Adventure supplied.
    // Try to identify it from the current WordPress page.
    if (!is_page()) {
        return 0;
    }

    $current_page_id = get_queried_object_id();

    if (!$current_page_id) {
        return 0;
    }

    // Retrieve published Adventures.
    $adventures = get_posts(array(
        'post_type'      => 'lap_adventure',
        'post_status'    => 'publish',
        'numberposts'    => -1,
        'fields'         => 'ids',
        'orderby'        => 'ID',
        'order'          => 'ASC',
        'no_found_rows'  => true,
    ));

    $matching_adventures = array();

    // Check the six page associations for each Adventure.
    $page_fields = array(
        'introduction_page_id',
        'itinerary_page_id',
        'route_map_page_id',
        'places_to_see_page_id',
        'food_drink_venues_page_id',
        'photo_gallery_page_id',
        'trip_updates_page_id',
    );

    foreach ($adventures as $adventure_id) {

        $details = get_post_meta(
            $adventure_id,
            '_aussie_lap_adventure_details',
            true
        );

        if (!is_array($details)) {
            continue;
        }

        foreach ($page_fields as $field) {

            if (
                !empty($details[$field]) &&
                absint($details[$field]) === $current_page_id
            ) {
                $matching_adventures[] = absint($adventure_id);
                break;
            }
        }
    }

    // Only return an Adventure if exactly one match exists.
    if (count($matching_adventures) === 1) {
        return $matching_adventures[0];
    }

    return 0;
}

/**
 * Return query arguments restricting content to one Adventure.
 *
 * Use these arguments with get_posts() or WP_Query.
 */
function aussie_lap_get_adventure_query_args($adventure) {

    $adventure_id = aussie_lap_get_adventure_id($adventure);

    return array(
        'meta_query' => array(
            array(
                'key'     => '_lap_adventure_id',
                'value'   => $adventure_id,
                'compare' => $adventure_id ? '=' : 'IN',
            ),
        ),
        'post__in' => $adventure_id ? array() : array(0),
    );
}


/**
 * Check whether a content item belongs to an Adventure.
 */
function aussie_lap_post_belongs_to_adventure($post_id, $adventure_id) {

    $post_id = absint($post_id);

    $adventure_id = aussie_lap_get_adventure_id($adventure_id);

    if (!$post_id || !$adventure_id) {
        return false;
    }

    return absint(
        get_post_meta($post_id, '_lap_adventure_id', true)
    ) === $adventure_id;
}


/**
 * Check whether an itinerary stop belongs to an Adventure.
 */
function aussie_lap_stop_belongs_to_adventure($stop_id, $adventure_id) {

    $stop_id = absint($stop_id);

    if (!$stop_id || get_post_type($stop_id) !== 'lap_stop') {
        return false;
    }

    return aussie_lap_post_belongs_to_adventure(
        $stop_id,
        $adventure_id
    );
}

/**
 * Normalise CSV column headings.
 */
function aussie_lap_normalise_header($header) {
    $header = strtolower(trim($header));
    $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);
    return preg_replace('/[^a-z0-9]/', '', $header);
}


/**
 * Find a CSV value using alternative column headings.
 */
function aussie_lap_csv_value($row, $aliases) {
    foreach ($aliases as $alias) {
        $key = aussie_lap_normalise_header($alias);

        if (isset($row[$key])) {
            return trim($row[$key]);
        }
    }

    return '';
}


/**
 * Convert spreadsheet dates to ISO format.
 */
function aussie_lap_import_date($value) {
    $value = trim($value);

    foreach (array('d/m/Y', 'd/m/y', 'Y-m-d') as $format) {

        $date = DateTime::createFromFormat('!' . $format, $value);
        $date_errors = DateTime::getLastErrors();

        if (
            $date &&
            (
                $date_errors === false ||
                (
                    $date_errors['warning_count'] === 0 &&
                    $date_errors['error_count'] === 0
                )
            ) &&
            $date->format($format) === $value
        ) {
            return $date->format('Y-m-d');
        }
    }

    return '';
}

/**
 * Display the importer page.
 */
function aussie_lap_import_page() {
    if (!current_user_can('edit_posts')) {
        return;
    }

    $preview = get_transient(
        'aussie_lap_import_' . get_current_user_id()
    );

    $preview_adventure_id = (
        is_array($preview) &&
        !empty($preview['adventure_id'])
    ) ? absint($preview['adventure_id']) : 0;

    $trip_details = function_exists('aussie_lap_get_trip_details')
        ? aussie_lap_get_trip_details($preview_adventure_id)
        : array();

    $distance_unit = isset($trip_details['distance_unit'])
        && in_array($trip_details['distance_unit'], array('km', 'mi'), true)
        ? $trip_details['distance_unit']
        : 'km';

?>

    <div class="wrap">
        <h1>Import Trip Itinerary</h1>

        <p>Select your prepared CSV file to create the initial itinerary.</p>

        <div class="notice notice-info inline lap-admin-notice-padding">
            <p><strong>Before importing:</strong> Download the resources below to help prepare your itinerary.</p>
            <p>
                <a href="<?php echo esc_url(plugins_url('resources/itinerary-import-template-v2.csv', __FILE__)); ?>" class="button">
                    Download CSV Template
                </a>
                <a href="<?php echo esc_url(plugins_url('resources/itinerary-csv-import-guide-v2.pdf', __FILE__)); ?>" class="button" target="_blank" rel="noopener noreferrer">
                    Download Import Guide (PDF)
                </a>
            </p>
            <p><strong>Import and Export:</strong> Import a CSV to create new itinerary stops or update existing stops by matching day numbers. You can also export an Adventure's current itinerary as a CSV file for backup, editing or reuse.</p>
            <p><strong>Import limits:</strong> CSV files can be up to 2 MB and contain up to 5,000 data rows. This is a row limit, not a limit on itinerary days.</p>
            <p><strong>Important:</strong> Imported itinerary fields replace existing values. Blank itinerary fields can clear existing information, so review the preview carefully before confirming an import. Existing route via points are preserved when route-point data is not supplied. Supplying route-point data replaces the saved via points for that day.</p>
            <p><strong>Route Points:</strong> The optional Route Sequence, Route Point Type, Route Point, Route Point Latitude and Route Point Longitude columns support one Start point, zero or more Via points and one Destination point. Multiple route-point rows for the same day are grouped into one itinerary stop.</p>
            <p><strong>Day Type:</strong> This optional column accepts Travel Day, Rest Day, At Sea, Port Day or Activity Day. Older CSV files using the Non-Travel Day column are still supported.</p>
        </div>

        <div class="notice notice-info inline lap-admin-notice-padding">
            <h2>Export Existing Itinerary</h2>
            <p>Download an Adventure's current itinerary as a CSV file. The export includes route via points when they have been saved.</p>

            <form method="post"
                  action="<?php echo esc_url(admin_url('admin-post.php')); ?>">

                <input type="hidden" name="action"
                       value="aussie_lap_export_itinerary">

                <?php wp_nonce_field('aussie_lap_export_itinerary'); ?>

                <p>
                    <label for="export_adventure_id">
                        <strong>Select Adventure to Export:</strong>
                    </label><br>

                    <select name="adventure_id" id="export_adventure_id" required>
                        <option value="">— Select an Adventure —</option>
                        <?php
                        $export_adventures = get_posts(array(
                            'post_type'      => 'lap_adventure',
                            'post_status'    => array('publish', 'draft', 'private'),
                            'posts_per_page' => -1,
                            'orderby'        => 'title',
                            'order'          => 'ASC'
                        ));

                        foreach ($export_adventures as $export_adventure) :
                            if (!current_user_can('edit_post', $export_adventure->ID)) {
                                continue;
                            }
                        ?>
                            <option value="<?php echo esc_attr($export_adventure->ID); ?>">
                                <?php echo esc_html($export_adventure->post_title); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <?php submit_button('Export Itinerary CSV', 'secondary', 'submit', false); ?>
            </form>
        </div>

        <hr>

        <form method="post"
              action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
              enctype="multipart/form-data">

            <input type="hidden" name="action"
                   value="aussie_lap_preview_import">

                        <?php wp_nonce_field('aussie_lap_preview_import'); ?>

            <p>
                <label for="import_adventure_id">
                    <strong>Select Adventure:</strong>
                </label><br>

                <select name="adventure_id" id="import_adventure_id" required>
                    <option value="">— Select an Adventure —</option>

                    <?php
                    $adventures = get_posts(array(
                        'post_type'      => 'lap_adventure',
                        'post_status'    => array('publish', 'draft', 'private'),
                        'posts_per_page' => -1,
                        'orderby'        => 'title',
                        'order'          => 'ASC'
                    ));

                    foreach ($adventures as $adventure) :
                    ?>
                        <option value="<?php echo esc_attr($adventure->ID); ?>">
                            <?php echo esc_html($adventure->post_title); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <p>
                <label for="csv_file">
                    <strong>Select CSV File:</strong>
                </label><br>

                <input type="file" name="csv_file" id="csv_file"
                       accept=".csv,text/csv" required>
            </p>
            <?php submit_button('Preview Itinerary'); ?>

        </form>

	<?php if (
	    $preview &&
	    (
	        !empty($preview['rows']) ||
	        !empty($preview['errors']) ||
	        !empty($preview['warnings'])
	    )
	) : ?>
	<hr>

	<h2>Import Preview</h2>
        <?php
        $preview_adventure_id = isset($preview['adventure_id'])
            ? absint($preview['adventure_id'])
            : 0;

        $preview_adventure = $preview_adventure_id
            ? get_post($preview_adventure_id)
            : null;
        ?>

        <p>
            <strong>Importing into Adventure:</strong>
            <?php
            echo (
                $preview_adventure &&
                $preview_adventure->post_type === 'lap_adventure'
            )
                ? esc_html($preview_adventure->post_title)
                : 'Invalid Adventure';
            ?>
        </p>

	<?php if (!empty($preview['errors'])) : ?>

	    <div class="notice notice-error">
	        <p><strong>Import blocked — please correct these errors:</strong></p>

	        <ul>
	            <?php foreach ($preview['errors'] as $error) : ?>
	                <li><?php echo esc_html($error); ?></li>
	            <?php endforeach; ?>
	        </ul>
	    </div>

	<?php endif; ?>

	<?php if (!empty($preview['warnings'])) : ?>

	    <div class="notice notice-warning">
	        <p><strong>Warnings:</strong></p>

	        <ul>
	            <?php foreach ($preview['warnings'] as $warning) : ?>
	                <li><?php echo esc_html($warning); ?></li>
	            <?php endforeach; ?>
	        </ul>
	    </div>

	<?php endif; ?>
            <p>
                Found <strong><?php echo count($preview['rows']); ?></strong>
                itinerary days, containing
                <strong><?php echo absint(array_sum(array_map(function ($row) {
                    return isset($row['via_points']) && is_array($row['via_points'])
                        ? count($row['via_points'])
                        : 0;
                }, $preview['rows']))); ?></strong> route via points.
            </p>

            <p>
                The importer will update existing day numbers and create
                new entries for days that do not already exist. For route-point
                CSVs, the first row for each day must contain the itinerary
                details; subsequent rows for that day contain route-point
                details only. All route-point rows are grouped into one itinerary day.
            </p>

            <table class="widefat striped">
                <thead>
                    <tr>
                        <th>Day</th>
                        <th>Date</th>
                        <th>Day Type</th>
                        <th>Depart</th>
                        <th>Arrive</th>
                        <th>Distance</th>
                        <th>Accommodation</th>
                        <th>Via Points</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach (array_slice($preview['rows'], 0, 10) as $row) : ?>
                    <tr>
                        <td><?php echo esc_html($row['day']); ?></td>
                        <td><?php echo esc_html($row['date']); ?></td>
                        <td><?php echo esc_html($row['day_type']); ?></td>
                        <td><?php echo esc_html($row['depart']); ?></td>
                        <td><?php echo esc_html($row['arrive']); ?></td>
                        <td><?php echo esc_html($row['km']); ?> <?php echo esc_html($distance_unit); ?></td>
                        <td><?php echo esc_html($row['accommodation']); ?></td>
                        <td><?php echo isset($row['via_points']) && is_array($row['via_points'])
                            ? count($row['via_points'])
                            : 0; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <?php if (count($preview['rows']) > 10) : ?>
                <p>Showing the first 10 itinerary days as a preview.</p>
            <?php endif; ?>
	    <?php if (empty($preview['errors']) && !empty($preview['rows'])) : ?>
            <form method="post"
                  action="<?php echo esc_url(admin_url('admin-post.php')); ?>">

                <input type="hidden" name="action"
                       value="aussie_lap_confirm_import">
		<input type="hidden" name="confirm_import" value="1">
                <input type="hidden" name="token"
                       value="<?php echo esc_attr($preview['token']); ?>">

                <?php wp_nonce_field('aussie_lap_confirm_import'); ?>

		<?php submit_button(
		    'Import All Itinerary Days',
		    'primary',
		    'submit',
		    true,
		    array(
		        'onclick' => "return confirm('Are you sure you want to import this itinerary? Existing days with matching day numbers will be updated.');"
		    )
		); ?>
            </form>
	<?php else : ?>

	    <p>
	        <strong>Import is unavailable until all validation errors are corrected.</strong>
	        Please upload a corrected CSV file.
	    </p>

	<?php endif; ?>
            <form method="post"
                  action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                  class="lap-admin-cancel-import-form">

                <input type="hidden" name="action"
                       value="aussie_lap_cancel_import">

                <?php wp_nonce_field('aussie_lap_cancel_import'); ?>

                <?php submit_button(
                    'Cancel / Reset Preview',
                    'secondary',
                    'submit',
                    false
                ); ?>

            </form>
        <?php endif; ?>
    </div>

    <?php
}
/**
 * Upload and preview the CSV file.
 */

/**
 * Export an Adventure itinerary to CSV.
 */
add_action('admin_post_aussie_lap_export_itinerary', function () {

    if (!current_user_can('edit_posts')) {
        wp_die('Permission denied.');
    }

    check_admin_referer('aussie_lap_export_itinerary');

    $adventure_id = isset($_POST['adventure_id']) && is_scalar($_POST['adventure_id'])
        ? absint(wp_unslash($_POST['adventure_id']))
        : 0;

    $adventure = $adventure_id ? get_post($adventure_id) : null;

    if (
        !$adventure ||
        $adventure->post_type !== 'lap_adventure' ||
        !in_array($adventure->post_status, array('publish', 'draft', 'private'), true) ||
        !current_user_can('edit_post', $adventure_id)
    ) {
        wp_die('Please select a valid Adventure that you are permitted to export.');
    }

    $stops = get_posts(array(
        'post_type'      => 'lap_stop',
        'post_status'    => array('publish', 'draft', 'private', 'pending'),
        'posts_per_page' => -1,
        'meta_key'       => '_lap_day_number',
        'orderby'        => 'meta_value_num',
        'order'          => 'ASC',
        'meta_query'     => array(
            array(
                'key'     => '_lap_adventure_id',
                'value'   => $adventure_id,
                'compare' => '='
            )
        )
    ));

    $headers = array(
        'Day',
        'Date',
        'Day Type',
        'Depart',
        'Arrive',
        'Kilometres',
        'Route Deviations',
        'Non-Travel Day',
        'Travel Notes',
        'Things To See',
        'Extra Riding / Access',
        'Priority',
        'Google Maps Link',
        'Petrol Stop',
        'Petrol Distance From',
        'Accommodation',
        'Accommodation Type',
        'Accommodation Cost',
        'Accommodation Address',
        'Accommodation Phone',
        'Accommodation Website',
        'Booking Link',
        'Latitude',
        'Longitude',
        'Itinerary Change Note',
        'Route Sequence',
        'Route Point Type',
        'Route Point',
        'Route Point Latitude',
        'Route Point Longitude'
    );

    $details = get_post_meta(
        $adventure_id,
        '_aussie_lap_adventure_details',
        true
    );

    $details = is_array($details) ? $details : array();

    $adventure_start_latitude = isset($details['starting_location_latitude'])
        ? (string) $details['starting_location_latitude']
        : '';

    $adventure_start_longitude = isset($details['starting_location_longitude'])
        ? (string) $details['starting_location_longitude']
        : '';

    $filename_slug = sanitize_title($adventure->post_title);
    $filename = 'trip-manager-itinerary-' . ($filename_slug ?: $adventure_id) . '.csv';

    nocache_headers();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Required to stream the CSV download directly to the browser.
    $output = fopen('php://output', 'w');

    if (!$output) {
        wp_die('Could not create the CSV export.');
    }

    // UTF-8 BOM helps spreadsheet applications recognise the file encoding.
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Writes the UTF-8 BOM to the browser download stream.
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, $headers, ',', '"', '');

    $previous_destination_latitude = $adventure_start_latitude;
    $previous_destination_longitude = $adventure_start_longitude;

    // Prevent spreadsheet formula injection in untrusted CSV text fields.
    $csv_safe_row = function ($row, $text_columns) {
        foreach ($text_columns as $column) {
            if (!isset($row[$column]) || !is_string($row[$column])) {
                continue;
            }

            if (preg_match('/^[\\x00-\\x20]*[=+\\-@]/', $row[$column])) {
                $row[$column] = "'" . $row[$column];
            }
        }

        return $row;
    };

    // Text columns in the 25-column itinerary section.
    $csv_text_columns = array(
        1, 2, 3, 4, 6, 7, 8, 9, 10, 11, 12, 13,
        15, 16, 18, 19, 20, 21, 24
    );

    foreach ($stops as $stop) {
        $meta_value = function ($key) use ($stop) {
            $value = get_post_meta($stop->ID, '_' . $key, true);

            if (is_array($value) || is_object($value)) {
                return '';
            }

            return (string) $value;
        };

        $day = $meta_value('lap_day_number');
        $depart = $meta_value('lap_start');
        $arrive = $meta_value('lap_destination');
        $latitude = $meta_value('lap_latitude');
        $longitude = $meta_value('lap_longitude');

        $day_fields = array(
            $day,
            $meta_value('lap_date'),
            $meta_value('lap_day_type'),
            $depart,
            $arrive,
            $meta_value('lap_distance'),
            $meta_value('lap_route_deviations'),
            $meta_value('lap_non_travel_day'),
            $meta_value('lap_travel_notes') !== ''
                ? $meta_value('lap_travel_notes')
                : $stop->post_content,
            $meta_value('lap_things_to_see'),
            $meta_value('lap_extra_riding'),
            $meta_value('lap_priority'),
            $meta_value('lap_google_link'),
            $meta_value('lap_petrol_stop') !== ''
                ? $meta_value('lap_petrol_stop')
                : $meta_value('lap_fuel_stops'),
            $meta_value('lap_petrol_distance'),
            $meta_value('lap_accommodation'),
            $meta_value('lap_accommodation_type'),
            $meta_value('lap_accommodation_cost'),
            $meta_value('lap_accommodation_address'),
            $meta_value('lap_accommodation_phone'),
            $meta_value('lap_accommodation_website'),
            $meta_value('lap_accommodation_booking'),
            $latitude,
            $longitude,
            $meta_value('lap_itinerary_change_note')
        );

        $via_points = get_post_meta(
            $stop->ID,
            '_lap_route_via_points',
            true
        );

        if (!is_array($via_points)) {
            $via_points = array();
        }

        // Ignore malformed saved entries before sorting route via points.
        $via_points = array_values(array_filter($via_points, 'is_array'));

        // Existing Adventures without via points retain one conventional CSV row.
        if (empty($via_points)) {
            $csv_row = array_merge($day_fields, array('', '', '', '', ''));
            fputcsv(
                $output,
                $csv_safe_row($csv_row, $csv_text_columns),
                ',',
                '"',
                ''
            );
        } else {
            usort($via_points, function ($a, $b) {
                return (int) ($a['sequence'] ?? 0) <=> (int) ($b['sequence'] ?? 0);
            });

            $start_latitude = $previous_destination_latitude;
            $start_longitude = $previous_destination_longitude;

            $route_rows = array();

            $route_rows[] = array(
                1,
                'Start',
                $depart,
                $start_latitude,
                $start_longitude
            );

            $max_sequence = 1;

            foreach ($via_points as $point) {
                if (!is_array($point)) {
                    continue;
                }

                $sequence = isset($point['sequence'])
                    ? absint($point['sequence'])
                    : 0;

                if ($sequence < 1) {
                    continue;
                }

                $max_sequence = max($max_sequence, $sequence);

                $route_rows[] = array(
                    $sequence,
                    'Via',
                    isset($point['location']) ? (string) $point['location'] : '',
                    isset($point['latitude']) ? (string) $point['latitude'] : '',
                    isset($point['longitude']) ? (string) $point['longitude'] : ''
                );
            }

            $route_rows[] = array(
                $max_sequence + 1,
                'Destination',
                $arrive,
                $latitude,
                $longitude
            );

            usort($route_rows, function ($a, $b) {
                return $a[0] <=> $b[0];
            });

            foreach ($route_rows as $index => $route_row) {
                $csv_row = array_merge(
                    $index === 0
                        ? $day_fields
                        : array_fill(0, count($day_fields), ''),
                    $route_row
                );

                // Route columns 26-28 contain text; sequence and coordinates remain numeric.
                $route_text_columns = array_merge(
                    $csv_text_columns,
                    array(26, 27)
                );

                fputcsv(
                    $output,
                    $csv_safe_row($csv_row, $route_text_columns),
                    ',',
                    '"',
                    ''
                );
            }
        }

        // The next day's Start uses this day's destination coordinates.
        if ($latitude !== '' && $longitude !== '') {
            $previous_destination_latitude = $latitude;
            $previous_destination_longitude = $longitude;
        }
    }

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closes the CSV browser output stream.
    fclose($output);
    exit;
});

add_action('admin_post_aussie_lap_preview_import', function () {

    if (!current_user_can('edit_posts')) {
        wp_die('Permission denied.');
    }

    check_admin_referer('aussie_lap_preview_import');

    $adventure_id = isset($_POST['adventure_id']) && is_scalar($_POST['adventure_id'])
        ? absint(wp_unslash($_POST['adventure_id']))
        : 0;

    $adventure = $adventure_id ? get_post($adventure_id) : null;

    if (
        !$adventure ||
        $adventure->post_type !== 'lap_adventure' ||
        !in_array($adventure->post_status, array('publish', 'draft', 'private'), true)
    ) {
        wp_die('Please select a valid Adventure before importing.');
    }

    if (!current_user_can('edit_post', $adventure_id)) {
        wp_die('You are not permitted to import into this Adventure.');
    }

    if (!isset($_FILES['csv_file'])) {
        wp_die('Please select a CSV file.');
    }

    // Read and sanitise the PHP upload error code.
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- PHP upload error metadata is unslashed and sanitised before numeric validation.
    $raw_upload_error = isset($_FILES['csv_file']['error']) && is_scalar($_FILES['csv_file']['error'])
        ? sanitize_text_field(wp_unslash($_FILES['csv_file']['error']))
        : UPLOAD_ERR_NO_FILE;

    $upload_error = is_numeric($raw_upload_error)
        ? (int) $raw_upload_error
        : UPLOAD_ERR_NO_FILE;

    if ($upload_error !== UPLOAD_ERR_OK) {
        $upload_messages = array(
            UPLOAD_ERR_INI_SIZE => 'The file exceeds the server upload size limit.',
            UPLOAD_ERR_FORM_SIZE => 'The file exceeds the maximum permitted upload size.',
            UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded. Please select a CSV file.',
            UPLOAD_ERR_NO_TMP_DIR => 'The server temporary upload directory is unavailable.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not save the uploaded file.',
            UPLOAD_ERR_EXTENSION => 'A server extension prevented the file upload.'
        );

        wp_die(esc_html(
            $upload_messages[$upload_error] ?? 'An unknown file upload error occurred.'
        ));
    }

    // Validate the uploaded temporary file path before using it.
    $tmp_name = '';

    if (isset($_FILES['csv_file']['tmp_name']) && is_string($_FILES['csv_file']['tmp_name'])) {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- PHP supplies this temporary path; it is unslashed and verified with is_uploaded_file() before use.
        $tmp_name = wp_unslash($_FILES['csv_file']['tmp_name']);
    }

    if ($tmp_name === '' || !is_uploaded_file($tmp_name)) {
        wp_die('Please select a valid CSV file.');
    }

    $max_file_size = 2 * 1024 * 1024;

    // Validate the uploaded file size.
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- PHP upload size metadata is unslashed and sanitised before numeric validation.
    $raw_file_size = isset($_FILES['csv_file']['size']) && is_scalar($_FILES['csv_file']['size'])
        ? sanitize_text_field(wp_unslash($_FILES['csv_file']['size']))
        : '';

    if (!is_numeric($raw_file_size) || (int) $raw_file_size > $max_file_size) {
        wp_die('The CSV file is too large. Maximum allowed size is 2 MB.');
    }

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Opens the validated PHP upload temporary file for CSV parsing.
    $handle = fopen($tmp_name, 'r');

    if (!$handle) {
        wp_die('Unable to read the CSV file.');
    }

    $headers = fgetcsv($handle, 0, ',', '"', '');
    $rows = array();
    $errors = array();
    $warnings = array();

    if (!$headers) {
        $errors[] = 'The CSV file is empty or its headings could not be read.';
    } else {
        $headers = array_map('aussie_lap_normalise_header', $headers);

        if (in_array('', $headers, true)) {
            $errors[] = 'The CSV contains an empty column heading. Please correct the headings.';
        }

        if (count($headers) !== count(array_unique($headers))) {
            $errors[] = 'The CSV contains duplicate column headings. Please correct the headings.';
        }

        if (
            !in_array('day', $headers, true) &&
            !in_array('daynumber', $headers, true)
        ) {
            $errors[] = 'Required column missing: Day or Day Number.';
        }

        $grouped_days = array();
        $line_number = 1;
        $max_rows = 5000;
        $row_count = 0;
        $previous_day = 0;

        while (($data = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $line_number++;

            if (count(array_filter($data, 'strlen')) === 0) {
                continue;
            }

            // Count only non-empty CSV data rows.
            $row_count++;

            if ($row_count > $max_rows) {
                $errors[] = 'The CSV contains more than 5,000 data rows. Please split it into smaller files.';
                break;
            }

            if (count($data) !== count($headers)) {
                $errors[] = 'CSV row ' . $line_number . ' has ' .
                    count($data) . ' fields; expected ' . count($headers) . '.';
                continue;
            }

            $row = array();

            foreach ($headers as $index => $header) {
                if ($header !== '') {
                    $row[$header] = trim($data[$index]);
                }
            }

            $day_value = aussie_lap_csv_value($row, array('Day', 'Day Number'));

            // Route-point columns are optional for compatibility with older CSV files.
            $route_sequence = aussie_lap_csv_value($row, array('Route Sequence'));
            $route_type = aussie_lap_csv_value($row, array('Route Point Type'));
            $route_location = aussie_lap_csv_value($row, array('Route Point'));
            $route_latitude = aussie_lap_csv_value($row, array('Route Point Latitude'));
            $route_longitude = aussie_lap_csv_value($row, array('Route Point Longitude'));

            $has_route_data = (
                $route_sequence !== '' ||
                $route_type !== '' ||
                $route_location !== '' ||
                $route_latitude !== '' ||
                $route_longitude !== ''
            );

            // Continuation route-point rows may inherit the preceding Day number.
            if ($day_value === '' && $has_route_data && $previous_day > 0) {
                $day_value = (string) $previous_day;
            }

            if (
                $day_value === '' ||
                !preg_match('/^[0-9]+$/', $day_value) ||
                (int) $day_value < 1
            ) {
                $errors[] = 'CSV row ' . $line_number . ': Missing or invalid day number.';
                continue;
            }

            $day = (int) $day_value;
            $previous_day = $day;

            if ($has_route_data) {
                if (
                    $route_sequence === '' ||
                    !preg_match('/^[0-9]+$/', $route_sequence) ||
                    (int) $route_sequence < 1
                ) {
                    $errors[] = 'Day ' . $day . ', CSV row ' . $line_number .
                        ': Route Sequence must be a positive whole number.';
                }

                $route_type = ucfirst(strtolower(trim($route_type)));

                if (!in_array($route_type, array('Start', 'Via', 'Destination'), true)) {
                    $errors[] = 'Day ' . $day . ', CSV row ' . $line_number .
                        ': Route Point Type must be Start, Via or Destination.';
                }

                if ($route_location === '') {
                    $errors[] = 'Day ' . $day . ', CSV row ' . $line_number .
                        ': Route Point location is required.';
                }

                if (
                    ($route_latitude === '' && $route_longitude !== '') ||
                    ($route_latitude !== '' && $route_longitude === '')
                ) {
                    $errors[] = 'Day ' . $day . ', CSV row ' . $line_number .
                        ': Route Point Latitude and Longitude must both be supplied.';
                }

                if (
                    $route_latitude !== '' &&
                    (
                        !is_numeric($route_latitude) ||
                        (float) $route_latitude < -90 ||
                        (float) $route_latitude > 90
                    )
                ) {
                    $errors[] = 'Day ' . $day . ', CSV row ' . $line_number .
                        ': Route Point Latitude must be between -90 and 90.';
                }

                if (
                    $route_longitude !== '' &&
                    (
                        !is_numeric($route_longitude) ||
                        (float) $route_longitude < -180 ||
                        (float) $route_longitude > 180
                    )
                ) {
                    $errors[] = 'Day ' . $day . ', CSV row ' . $line_number .
                        ': Route Point Longitude must be between -180 and 180.';
                }
            }

            // The first row for a day carries its itinerary fields.
            if (!isset($grouped_days[$day])) {
                $date = aussie_lap_csv_value($row, array('Dates', 'Date'));

                if ($date !== '' && aussie_lap_import_date($date) === '') {
                    $errors[] = 'Day ' . $day .
                        ': Invalid date format or date value: ' . $date;
                }

                $nontravel = aussie_lap_csv_value(
                    $row,
                    array('Non-Travel Day', 'Non-Travel')
                );

                $day_type = aussie_lap_csv_value($row, array('Day Type'));

                if ($day_type !== '') {
                    $day_type_options = array(
                        'travel day' => 'Travel Day',
                        'rest day' => 'Rest Day',
                        'at sea' => 'At Sea',
                        'port day' => 'Port Day',
                        'activity day' => 'Activity Day'
                    );

                    $day_type_key = strtolower(trim(preg_replace('/\s+/', ' ', $day_type)));

                    if (!isset($day_type_options[$day_type_key])) {
                        $errors[] = 'Day ' . $day . ': Invalid Day Type "' .
                            $day_type . '". Use Travel Day, Rest Day, At Sea, Port Day or Activity Day.';
                    } else {
                        $day_type = $day_type_options[$day_type_key];
                    }
                }

                if ($day_type === '') {
                    $legacy_nontravel = strtolower(trim($nontravel));

                    if (in_array($legacy_nontravel, array('1', 'yes', 'true', 'y'), true)) {
                        $day_type = 'Rest Day';
                    } elseif (in_array($legacy_nontravel, array('', '0', 'no', 'false', 'n'), true)) {
                        $day_type = 'Travel Day';
                    } else {
                        $errors[] = 'Day ' . $day .
                            ': Invalid Non-Travel Day value "' . $nontravel . '". Use Yes or No.';
                        $day_type = 'Travel Day';
                    }
                }

                $latitude = aussie_lap_csv_value($row, array('Latitude'));
                $longitude = aussie_lap_csv_value($row, array('Longitude'));

                if (
                    $latitude !== '' &&
                    (
                        !is_numeric($latitude) ||
                        (float) $latitude < -90 ||
                        (float) $latitude > 90
                    )
                ) {
                    $errors[] = 'Day ' . $day . ': Latitude must be between -90 and 90.';
                }

                if (
                    $longitude !== '' &&
                    (
                        !is_numeric($longitude) ||
                        (float) $longitude < -180 ||
                        (float) $longitude > 180
                    )
                ) {
                    $errors[] = 'Day ' . $day . ': Longitude must be between -180 and 180.';
                }

                if (
                    ($latitude === '' && $longitude !== '') ||
                    ($latitude !== '' && $longitude === '')
                ) {
                    $warnings[] = 'Day ' . $day . ': Only one coordinate has been supplied.';
                }

                $km = aussie_lap_csv_value(
                    $row,
                    array('Kilometres', 'Kilometers', 'KM', 'Distance')
                );

                if ($km !== '' && (!is_numeric($km) || (float) $km < 0)) {
                    $errors[] = 'Day ' . $day . ': Distance must be numeric and cannot be negative.';
                }

                $grouped_days[$day] = array(
                    'day' => $day,
                    'date' => $date,
                    'depart' => aussie_lap_csv_value($row, array('Depart', 'Starting Location')),
                    'arrive' => aussie_lap_csv_value($row, array('Arrive', 'Destination')),
                    'km' => $km,
                    'route' => aussie_lap_csv_value($row, array('Route Deviations')),
                    'nontravel' => $nontravel,
                    'day_type' => $day_type,
                    'notes' => aussie_lap_csv_value($row, array('Travel Notes', 'Travels Notes')),
                    'things_to_see' => aussie_lap_csv_value($row, array('Things To See')),
                    'extra_riding' => aussie_lap_csv_value($row, array('Extra Riding / Access')),
                    'priority' => aussie_lap_csv_value($row, array('Priority')),
                    'google' => aussie_lap_csv_value($row, array('Google Link', 'Google Maps Link')),
                    'petrol' => aussie_lap_csv_value($row, array('Petrol', 'Petrol Stop')),
                    'petrol_distance' => aussie_lap_csv_value($row, array('Petrol Distance From')),
                    'accommodation' => aussie_lap_csv_value($row, array('Accommodation')),
                    'type' => aussie_lap_csv_value($row, array('Accommodation Type')),
                    'cost' => aussie_lap_csv_value($row, array('Approximate Cost', 'Accommodation Cost')),
                    'address' => aussie_lap_csv_value($row, array('Address', 'Accommodation Address')),
                    'phone' => aussie_lap_csv_value($row, array('Phone', 'Accommodation Phone')),
                    'website' => aussie_lap_csv_value($row, array('Accommodation Web Link', 'Accommodation Website')),
                    'booking' => aussie_lap_csv_value($row, array('Booking Link', 'Accommodation Booking Link')),
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'change_note' => aussie_lap_csv_value($row, array('Itinerary Change Note')),
                    'route_points_supplied' => false,
                    'route_points' => array()
                );
            } elseif (!$has_route_data) {
                $errors[] = 'Duplicate day number ' . $day .
                    ' on CSV row ' . $line_number .
                    ' without route-point information.';
            }

            if ($has_route_data) {
                $grouped_days[$day]['route_points_supplied'] = true;

                if (
                    $route_sequence !== '' &&
                    preg_match('/^[0-9]+$/', $route_sequence) &&
                    (int) $route_sequence > 0 &&
                    in_array($route_type, array('Start', 'Via', 'Destination'), true) &&
                    $route_location !== ''
                ) {
                    $grouped_days[$day]['route_points'][] = array(
                        'sequence' => (int) $route_sequence,
                        'type' => $route_type,
                        'location' => $route_location,
                        'latitude' => $route_latitude,
                        'longitude' => $route_longitude
                    );
                }
            }
        }

        foreach ($grouped_days as $day => &$day_record) {
            if (empty($day_record['route_points_supplied'])) {
                continue;
            }

            $points = $day_record['route_points'];

            usort($points, function ($a, $b) {
                return $a['sequence'] <=> $b['sequence'];
            });

            $sequences = array_column($points, 'sequence');

            if (count($sequences) !== count(array_unique($sequences))) {
                $errors[] = 'Day ' . $day . ': Route Sequence values must be unique.';
            }

            $types = array_column($points, 'type');

            if (
                count($types) < 2 ||
                $types[0] !== 'Start' ||
                end($types) !== 'Destination' ||
                count(array_filter($types, function ($type) {
                    return $type === 'Start';
                })) !== 1 ||
                count(array_filter($types, function ($type) {
                    return $type === 'Destination';
                })) !== 1
            ) {
                $errors[] = 'Day ' . $day .
                    ': Route points must contain one Start first, zero or more Via points, and one Destination last.';
            }

            $day_record['route_points'] = $points;
            $day_record['via_points'] = array_values(array_filter(
                $points,
                function ($point) {
                    return $point['type'] === 'Via';
                }
            ));
        }

        unset($day_record);

        $rows = array_values($grouped_days);
        usort($rows, function ($a, $b) {
            return $a['day'] <=> $b['day'];
        });
    }

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closes the CSV input stream after parsing.
    fclose($handle);

    if (empty($rows) && empty($errors)) {
        $errors[] = 'No itinerary records were found in the CSV file.';
    }

    $token = wp_generate_password(24, false);

    set_transient(
        'aussie_lap_import_' . get_current_user_id(),
        array(
            'token' => $token,
            'adventure_id' => $adventure_id,
            'rows' => $rows,
            'errors' => $errors,
            'warnings' => array_values(array_unique($warnings))
        ),
        30 * MINUTE_IN_SECONDS
    );

    wp_safe_redirect(admin_url('admin.php?page=aussie-lap-import'));
    exit;
});

/**
 * Cancel and reset the itinerary import preview.
 */
add_action('admin_post_aussie_lap_cancel_import', function () {

    if (!current_user_can('edit_posts')) {
        wp_die('Permission denied.');
    }

    check_admin_referer('aussie_lap_cancel_import');

    delete_transient(
        'aussie_lap_import_' . get_current_user_id()
    );

    wp_safe_redirect(admin_url('admin.php?page=aussie-lap-import'));
    exit;
});
/**
 * Import the approved itinerary.
 */
add_action('admin_post_aussie_lap_confirm_import', function () {

    if (!current_user_can('edit_posts')) {
        wp_die('Permission denied.');
    }

    check_admin_referer('aussie_lap_confirm_import');

    $preview = get_transient(
        'aussie_lap_import_' . get_current_user_id()
    );

    $token = isset($_POST['token']) && is_scalar($_POST['token'])
        ? sanitize_text_field(wp_unslash($_POST['token']))
        : '';

    if (
        !is_array($preview) ||
        empty($preview['token']) ||
        !is_string($preview['token']) ||
        !hash_equals($preview['token'], $token)
    ) {
        wp_die('The preview has expired. Please upload the CSV again.');
    }
    // Revalidate the Adventure saved with the preview.
    $adventure_id = isset($preview['adventure_id'])
        ? absint($preview['adventure_id'])
        : 0;

    $adventure = $adventure_id
        ? get_post($adventure_id)
        : null;

    if (
        !$adventure ||
        $adventure->post_type !== 'lap_adventure' ||
        !in_array(
            $adventure->post_status,
            array('publish', 'draft', 'private'),
            true
        )
    ) {
        wp_die('Import blocked. The selected Adventure is no longer valid. Please start again.');
    }

    // Confirm the current user can still edit this Adventure.
    if (!current_user_can('edit_post', $adventure_id)) {
        wp_die('You are not permitted to import into this Adventure.');
    }

    // Refuse to import a preview containing validation errors.
    if (!empty($preview['errors'])) {
        wp_die(
            'Import blocked. The CSV contains validation errors. ' .
            'Please upload the file again and correct the errors.'
        );
    }

    if (
        empty($preview['rows']) ||
        !is_array($preview['rows'])
    ) {
        wp_die('Import blocked. No valid itinerary records were found.');
    }

    // Revalidate stored rows immediately before importing.
    $confirmation_errors = array();
    $confirmation_days = array();

    foreach ($preview['rows'] as $row) {

        if (!is_array($row)) {
            $confirmation_errors[] = 'An itinerary row contains invalid data.';
            continue;
        }

        // Check that the day number is valid.
        if (
            !isset($row['day']) ||
            !is_int($row['day']) ||
            $row['day'] < 1
        ) {
            $confirmation_errors[] = 'An itinerary row contains an invalid day number.';
            continue;
        }

        $day = $row['day'];

        // Reject negative or non-numeric itinerary distances.
        if (
            $row['km'] !== '' &&
            (!is_numeric($row['km']) || (float)$row['km'] < 0)
        ) {
            $confirmation_errors[] =
                'Day ' . $day . ' contains an invalid or negative distance.';
        }

        // Check that every expected text field exists.
        $required_fields = array(
            'date',
            'depart',
            'arrive',
            'km',
            'route',
            'nontravel',
            'day_type',
            'notes',
            'things_to_see',
            'extra_riding',
            'priority',
            'google',
            'petrol',
            'petrol_distance',
            'accommodation',
            'type',
            'cost',
            'address',
            'phone',
            'website',
            'booking',
            'latitude',
            'longitude',
            'change_note'
        );

        foreach ($required_fields as $field) {

            if (
                !array_key_exists($field, $row) ||
                !is_string($row[$field])
            ) {
                $confirmation_errors[] =
                    'Day ' . $day . ' contains missing or invalid field data.';
                break;
            }
        }

        // Continue checking this row's remaining fields.
        if (
            array_diff($required_fields, array_keys($row)) ||
            count(array_filter($required_fields, function ($field) use ($row) {
                return !is_string($row[$field]);
            }))
        ) {
            continue;
        }

        if (isset($confirmation_days[$day])) {
            $confirmation_errors[] = 'Duplicate day number ' . $day . ' detected.';
            continue;
        }

        $confirmation_days[$day] = true;

        if (!isset($row['date']) || (
            $row['date'] !== '' &&
            aussie_lap_import_date($row['date']) === ''
        )) {
            $confirmation_errors[] = 'Day ' . $day . ' contains an invalid date.';
        }

        $latitude = isset($row['latitude']) ? $row['latitude'] : '';
        $longitude = isset($row['longitude']) ? $row['longitude'] : '';

        if (
            $latitude !== '' &&
            (
                !is_numeric($latitude) ||
                (float)$latitude < -90 ||
                (float)$latitude > 90
            )
        ) {
            $confirmation_errors[] = 'Day ' . $day . ' contains an invalid latitude.';
        }

        if (
            $longitude !== '' &&
            (
                !is_numeric($longitude) ||
                (float)$longitude < -180 ||
                (float)$longitude > 180
            )
        ) {
            $confirmation_errors[] = 'Day ' . $day . ' contains an invalid longitude.';
        }

        // Independently validate optional route-point data before importing.
        if (
            !array_key_exists('route_points_supplied', $row) ||
            !is_bool($row['route_points_supplied']) ||
            !isset($row['route_points']) ||
            !is_array($row['route_points'])
        ) {
            $confirmation_errors[] = 'Day ' . $day . ' contains invalid route-point data.';
        } elseif (!$row['route_points_supplied']) {
            if (!empty($row['route_points'])) {
                $confirmation_errors[] = 'Day ' . $day . ' contains unexpected route points.';
            }
        } else {
            $sequences = array();
            $types = array();
            $valid_points = true;

            foreach ($row['route_points'] as $point) {
                if (
                    !is_array($point) ||
                    !isset($point['sequence'], $point['type'], $point['location'],
                        $point['latitude'], $point['longitude']) ||
                    !is_int($point['sequence']) ||
                    $point['sequence'] < 1 ||
                    !is_string($point['type']) ||
                    !in_array($point['type'], array('Start', 'Via', 'Destination'), true) ||
                    !is_string($point['location']) ||
                    trim($point['location']) === '' ||
                    !is_string($point['latitude']) ||
                    !is_string($point['longitude'])
                ) {
                    $confirmation_errors[] = 'Day ' . $day . ' contains an invalid route point.';
                    $valid_points = false;
                    continue;
                }

                $sequences[] = $point['sequence'];
                $types[] = $point['type'];

                if (
                    ($point['latitude'] === '' && $point['longitude'] !== '') ||
                    ($point['latitude'] !== '' && $point['longitude'] === '')
                ) {
                    $confirmation_errors[] = 'Day ' . $day . ' has a route point with incomplete coordinates.';
                    $valid_points = false;
                }

                if (
                    $point['latitude'] !== '' &&
                    (
                        !is_numeric($point['latitude']) ||
                        (float) $point['latitude'] < -90 ||
                        (float) $point['latitude'] > 90
                    )
                ) {
                    $confirmation_errors[] = 'Day ' . $day . ' has a route point with an invalid latitude.';
                    $valid_points = false;
                }

                if (
                    $point['longitude'] !== '' &&
                    (
                        !is_numeric($point['longitude']) ||
                        (float) $point['longitude'] < -180 ||
                        (float) $point['longitude'] > 180
                    )
                ) {
                    $confirmation_errors[] = 'Day ' . $day . ' has a route point with an invalid longitude.';
                    $valid_points = false;
                }
            }

            if (
                count($sequences) !== count($row['route_points']) ||
                count($sequences) !== count(array_unique($sequences))
            ) {
                $confirmation_errors[] = 'Day ' . $day . ' has missing or duplicate route sequence values.';
                $valid_points = false;
            }

            if ($valid_points) {
                $sorted_points = $row['route_points'];
                usort($sorted_points, function ($a, $b) {
                    return $a['sequence'] <=> $b['sequence'];
                });

                $sorted_types = array_column($sorted_points, 'type');

                if (
                    count($sorted_types) < 2 ||
                    $sorted_types[0] !== 'Start' ||
                    end($sorted_types) !== 'Destination' ||
                    count(array_filter($sorted_types, function ($type) {
                        return $type === 'Start';
                    })) !== 1 ||
                    count(array_filter($sorted_types, function ($type) {
                        return $type === 'Destination';
                    })) !== 1
                ) {
                    $confirmation_errors[] = 'Day ' . $day .
                        ' must have one Start first, zero or more Via points, and one Destination last.';
                }
            }
        }

    }

    if (!empty($confirmation_errors)) {
        wp_die(
            '<h1>Import Blocked</h1><ul><li>' .
            implode('</li><li>', array_map('esc_html', $confirmation_errors)) .
            '</li></ul><p>Please upload the CSV again.</p>'
        );
    }
	$created = 0;
	$updated = 0;
	$failed = 0;
	$errors = array();
    foreach ($preview['rows'] as $row) {

        $day = (int)$row['day'];

        // Find an existing entry with this day number in this Adventure only.
        $existing = get_posts(array(
            'post_type'      => 'lap_stop',
            'post_status'    => array('publish', 'draft', 'private', 'pending'),
            'numberposts'    => 1,
            'meta_query'     => array(
                'relation' => 'AND',
                array(
                    'key'     => '_lap_day_number',
                    'value'   => $day,
                    'compare' => '='
                ),
                array(
                    'key'     => '_lap_adventure_id',
                    'value'   => $adventure_id,
                    'compare' => '='
                )
            )
        ));

	$title = $row['arrive'] ?: ($row['depart'] ?: 'Day ' . $day);
        $post_data = array(
            'post_type' => 'lap_stop',
            'post_title' => $title,
            'post_content' => $row['notes'],
            'post_status' => 'publish'
        );

	if ($existing) {
              // Verify permission before updating an existing itinerary stop.
              $existing_stop_id = absint($existing[0]->ID);

              if (!current_user_can('edit_post', $existing_stop_id)) {
                  $failed++;
                  $errors[] = 'Day ' . $day . ': You do not have permission to edit the existing stop.';
                  continue;
              }

              $post_data['ID'] = $existing_stop_id;
	    $post_id = wp_update_post($post_data, true);
	} else {
	    $post_id = wp_insert_post($post_data, true);
	}

	if (is_wp_error($post_id)) {
	    $failed++;
	    $errors[] = 'Day ' . $day . ': ' . $post_id->get_error_message();
	    continue;
	}

	if (!$post_id) {
	    $failed++;
	    $errors[] = 'Day ' . $day . ': WordPress did not return a valid post ID.';
	    continue;
	}
        $date = aussie_lap_import_date($row['date']);

        update_post_meta($post_id, '_lap_adventure_id', $adventure_id);

        $meta = array(
            'lap_day_number' => $day,
            'lap_date' => $date,
            'lap_start' => $row['depart'],
            'lap_destination' => $row['arrive'],
            'lap_distance' => $row['km'],
            'lap_route_deviations' => $row['route'],
            'lap_day_type' => $row['day_type'],
            'lap_non_travel_day' => ($row['day_type'] !== '')
                ? (
                    in_array(
                        $row['day_type'],
                        array('Rest Day', 'At Sea'),
                        true
                    ) ? '1' : '0'
                )
                : (
                    in_array(
                        strtolower(trim($row['nontravel'])),
                        array('1', 'yes', 'true', 'y'),
                        true
                    ) ? '1' : '0'
                ),
            'lap_travel_notes' => $row['notes'],
            'lap_things_to_see' => $row['things_to_see'],
            'lap_extra_riding' => $row['extra_riding'],
            'lap_priority' => $row['priority'],
            'lap_google_link' => $row['google'],
            'lap_petrol_stop' => $row['petrol'],
            'lap_petrol_distance' => $row['petrol_distance'],
            'lap_fuel_stops' => $row['petrol'],
            'lap_accommodation' => $row['accommodation'],
            'lap_accommodation_type' => $row['type'],
            'lap_accommodation_cost' => preg_replace('/[^0-9.]/', '', $row['cost']),
            'lap_accommodation_address' => $row['address'],
            'lap_accommodation_phone' => $row['phone'],
	    'lap_accommodation_website' => $row['website'],
	    'lap_accommodation_booking' => $row['booking'],
          'lap_latitude' => $row['latitude'],
	    'lap_longitude' => $row['longitude'],
	    'lap_itinerary_change_note' => $row['change_note']
        );

	$meta_failed = false;

	foreach ($meta as $key => $value) {

	    update_post_meta($post_id, '_' . $key, $value);

	    $saved_value = get_post_meta($post_id, '_' . $key, true);

	    if ((string) $saved_value !== (string) $value) {
	        $meta_failed = true;
	        $errors[] = 'Day ' . $day . ': Could not save metadata field ' . $key . '.';
	    }
	}

        // Preserve existing via points unless this CSV explicitly supplies route points.
        if ($row['route_points_supplied']) {
            $via_points = array();
            $sorted_route_points = $row['route_points'];

            usort($sorted_route_points, function ($a, $b) {
                return $a['sequence'] <=> $b['sequence'];
            });

            foreach ($sorted_route_points as $point) {
                if ($point['type'] !== 'Via') {
                    continue;
                }

                $via_points[] = array(
                    'sequence' => (int) $point['sequence'],
                    'location' => sanitize_text_field($point['location']),
                    'latitude' => $point['latitude'],
                    'longitude' => $point['longitude']
                );
            }

            update_post_meta($post_id, '_lap_route_via_points', $via_points);

            $saved_via_points = get_post_meta($post_id, '_lap_route_via_points', true);

            if ($saved_via_points !== $via_points) {
                $meta_failed = true;
                $errors[] = 'Day ' . $day . ': Could not save route via points.';
            }
        }

	if ($meta_failed) {
	    $failed++;
	} elseif ($existing) {
	    $updated++;
	} else {
	    $created++;
	}

    }

    delete_transient(
        'aussie_lap_import_' . get_current_user_id()
    );
	wp_die(
	    '<h1>Itinerary Import Complete</h1>' .
	    '<p>New entries created: ' . esc_html($created) . '</p>' .
	    '<p>Existing entries updated: ' . esc_html($updated) . '</p>' .
	    '<p>Failed entries: ' . esc_html($failed) . '</p>' .

	    (!empty($errors)
	        ? '<h2>Import Errors</h2><ul><li>' .
	            implode('</li><li>', array_map('esc_html', $errors)) .
	            '</li></ul>'
	        : '<p>All entries were imported successfully.</p>'
	    ) .

	    '<p><a href="' .
	    esc_url(admin_url('edit.php?post_type=lap_stop')) .
	    '">View Itinerary Stops</a></p>'
	);


});
/**
 * Additional sightseeing and activity information.
 */

function aussie_lap_add_sightseeing_fields() {

    add_meta_box(
        'aussie_lap_sightseeing',
        'Sightseeing & Additional Activities',
        'aussie_lap_sightseeing_fields_html',
        'lap_stop',
        'normal',
        'default'
    );
}
add_action('add_meta_boxes', 'aussie_lap_add_sightseeing_fields');


function aussie_lap_sightseeing_fields_html($post) {

    wp_nonce_field(
        'aussie_lap_save_sightseeing',
        'aussie_lap_sightseeing_nonce'
    );

    $things = get_post_meta($post->ID, '_lap_things_to_see', true);
    $extra = get_post_meta($post->ID, '_lap_extra_riding', true);
    $priority = get_post_meta($post->ID, '_lap_priority', true);
    ?>

    <table class="form-table">

        <tr>
            <th><label for="lap_things_to_see">Things To See</label></th>
            <td>
                <textarea class="large-text" rows="4"
                    name="lap_things_to_see"
                    id="lap_things_to_see"><?php
                    echo esc_textarea($things);
                ?></textarea>
            </td>
        </tr>

        <tr>
            <th><label for="lap_extra_riding">Additional Activities / Access</label></th>
            <td>
                <textarea class="large-text" rows="3"
                    name="lap_extra_riding"
                    id="lap_extra_riding"><?php
                    echo esc_textarea($extra);
                ?></textarea>
            </td>
        </tr>

        <tr>
            <th><label for="lap_priority">Priority</label></th>
            <td>
                <select name="lap_priority" id="lap_priority">
                    <option value="">Not specified</option>
                    <option value="High" <?php selected($priority, 'High'); ?>>High</option>
                    <option value="Medium" <?php selected($priority, 'Medium'); ?>>Medium</option>
                    <option value="Low" <?php selected($priority, 'Low'); ?>>Low</option>
                </select>
            </td>
        </tr>

    </table>

    <?php
}


function aussie_lap_save_sightseeing_fields($post_id) {

    if (
        !isset($_POST['aussie_lap_sightseeing_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['aussie_lap_sightseeing_nonce'])),
            'aussie_lap_save_sightseeing'
        )
    ) {
        return;
    }

    if (
        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||
        wp_is_post_revision($post_id) ||
        get_post_type($post_id) !== 'lap_stop'
    ) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $fields = array(
        'lap_things_to_see' => 'sanitize_textarea_field',
        'lap_extra_riding' => 'sanitize_textarea_field',
        'lap_priority' => 'sanitize_text_field'
    );

    foreach ($fields as $field => $sanitizer) {

        if (isset($_POST[$field]) && is_scalar($_POST[$field])) {
            // Each field uses the sanitiser defined in the fields map above.
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The scalar POST value is unslashed here and passed immediately to its field-specific sanitiser.
            $raw_value = wp_unslash($_POST[$field]);

            $value = call_user_func($sanitizer, $raw_value);

            update_post_meta($post_id, '_' . $field, $value);
        }
    }
}
add_action('save_post_lap_stop', 'aussie_lap_save_sightseeing_fields');
/**
 * Places of Interest - itinerary linking and details.
 */

function aussie_lap_poi_add_meta_box() {

    add_meta_box(
        'aussie_lap_poi_details',
        'Place Details & Itinerary Link',
        'aussie_lap_poi_details_html',
        'lap_poi',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'aussie_lap_poi_add_meta_box');

/**
 * Add Adventure Assignment to the POI editor.
 */
function aussie_lap_poi_add_adventure_metabox() {

    add_meta_box(
        'aussie_lap_poi_adventure',
        'Adventure Assignment',
        'aussie_lap_poi_adventure_html',
        'lap_poi',
        'side',
        'high'
    );
}
add_action('add_meta_boxes', 'aussie_lap_poi_add_adventure_metabox');


/**
 * Display the Adventure Assignment selector.
 */
function aussie_lap_poi_adventure_html($post) {

    wp_nonce_field(
        'aussie_lap_save_poi_adventure',
        'aussie_lap_poi_adventure_nonce'
    );

    $selected_adventure = absint(
        get_post_meta($post->ID, '_lap_adventure_id', true)
    );

    $adventures = get_posts(array(
        'post_type'      => 'lap_adventure',
        'post_status'    => array('publish', 'draft', 'private'),
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ));
    ?>

    <p>
        <label for="lap_poi_adventure_id">
            <strong>Belongs to Adventure</strong>
        </label>
    </p>

    <select name="lap_poi_adventure_id" id="lap_poi_adventure_id"
        required class="lap-admin-full-width">

        <option value="">— Select an Adventure —</option>

        <?php foreach ($adventures as $adventure) : ?>
            <option value="<?php echo esc_attr($adventure->ID); ?>"
                <?php selected($selected_adventure, $adventure->ID); ?>>
                <?php echo esc_html($adventure->post_title); ?>
            </option>
        <?php endforeach; ?>

    </select>

    <?php if (empty($adventures)) : ?>
        <p class="description">
            Create an Adventure before adding places of interest.
        </p>
    <?php else : ?>
        <p class="description">
            Select which Adventure this place belongs to.
        </p>
    <?php endif; ?>

    <?php
}


/**
 * Save the Adventure Assignment for a POI.
 */
function aussie_lap_save_poi_adventure($post_id) {

    if (
        !isset($_POST['aussie_lap_poi_adventure_nonce']) ||
        !is_scalar($_POST['aussie_lap_poi_adventure_nonce'])
    ) {
        return;
    }

    if (!wp_verify_nonce(
        sanitize_text_field(wp_unslash($_POST['aussie_lap_poi_adventure_nonce'])),
        'aussie_lap_save_poi_adventure'
    )) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (wp_is_post_revision($post_id)) {
        return;
    }

    if (get_post_type($post_id) !== 'lap_poi') {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $adventure_id = isset($_POST['lap_poi_adventure_id']) && is_scalar($_POST['lap_poi_adventure_id'])
        ? absint(wp_unslash($_POST['lap_poi_adventure_id']))
        : 0;

    if (
        !$adventure_id ||
        get_post_type($adventure_id) !== 'lap_adventure' ||
        get_post_status($adventure_id) === 'trash'
    ) {
        return;
    }

    update_post_meta(
        $post_id,
        '_lap_adventure_id',
        $adventure_id
    );
}
add_action('save_post_lap_poi', 'aussie_lap_save_poi_adventure');

function aussie_lap_poi_details_html($post) {
    $adventure_id = absint(
        get_post_meta($post->ID, '_lap_adventure_id', true)
    );

    wp_nonce_field(
        'aussie_lap_save_poi',
        'aussie_lap_poi_nonce'
    );

    $stop_id = get_post_meta($post->ID, '_lap_poi_stop_id', true);
    $category = get_post_meta($post->ID, '_lap_poi_category', true);
    $priority = get_post_meta($post->ID, '_lap_poi_priority', true);
    $address = get_post_meta($post->ID, '_lap_poi_address', true);
    $latitude = get_post_meta($post->ID, '_lap_poi_latitude', true);
    $longitude = get_post_meta($post->ID, '_lap_poi_longitude', true);
    $google = get_post_meta($post->ID, '_lap_poi_google_link', true);
    $website = get_post_meta($post->ID, '_lap_poi_website', true);
    $booking_link = get_post_meta($post->ID, '_lap_poi_booking_link', true);
    $access = get_post_meta($post->ID, '_lap_poi_access', true);
  ?>

    <table class="form-table">

        <tr>
            <th><label for="lap_poi_stop_id">Related Itinerary Stop</label></th>
            <td>
                <select name="lap_poi_stop_id" id="lap_poi_stop_id"
                        class="regular-text">
                    <option value="">Select an itinerary stop</option>

                    <?php
                    $stops = get_posts(array(
			    'post_type'      => 'lap_stop',
			    'post_status'    => array('publish', 'draft', 'private'),
			    'numberposts'    => -1,
			    'meta_key'       => '_lap_day_number',
			    'orderby'        => 'meta_value_num',
			    'order'          => 'ASC',
			    'meta_query'     => array(
			        array(
			            'key'     => '_lap_adventure_id',
			            'value'   => $adventure_id,
			            'compare' => '='
			        )
			    )
			));
                    foreach ($stops as $stop) :
                        $day = get_post_meta($stop->ID, '_lap_day_number', true);
                        ?>
                        <option value="<?php echo esc_attr($stop->ID); ?>"
                            <?php selected($stop_id, $stop->ID); ?>>
                            <?php
                            echo esc_html(
                                'Day ' . $day . ' – ' . $stop->post_title
                            );
                            ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="description">
                    Select the overnight stop associated with this place.
                </p>
            </td>
        </tr>

        <tr>
            <th><label for="lap_poi_category">Category</label></th>
            <td>
                <select name="lap_poi_category" id="lap_poi_category">
                    <?php
                    $categories = array(
                        'Scenic Lookout',
                        'Historical Site',
                        'Museum',
                        'Natural Attraction',
                        'Waterfall',
                        'National Park',
                        'Town or Village',
                        'Motorcycle Route',
                        'Scenic Route',
			'Excursion',
                        'Other'
                    );

                    echo '<option value="">Select category</option>';

                    foreach ($categories as $item) {
                        printf(
                            '<option value="%1$s" %2$s>%1$s</option>',
                            esc_attr($item),
                            selected($category, $item, false)
                        );
                    }
                    ?>
                </select>
            </td>
        </tr>

        <tr>
            <th><label for="lap_poi_priority">Priority</label></th>
            <td>
                <select name="lap_poi_priority" id="lap_poi_priority">
                    <option value="">Not specified</option>
                    <option value="High" <?php selected($priority, 'High'); ?>>High</option>
                    <option value="Medium" <?php selected($priority, 'Medium'); ?>>Medium</option>
                    <option value="Low" <?php selected($priority, 'Low'); ?>>Low</option>
                </select>
            </td>
        </tr>

        <tr>
            <th><label for="lap_poi_address">Address / Location</label></th>
            <td>
                <textarea class="large-text" rows="2"
                    name="lap_poi_address" id="lap_poi_address"><?php
                    echo esc_textarea($address);
                ?></textarea>
            </td>
        </tr>

        <tr>
            <th><label for="lap_poi_latitude">Latitude</label></th>
            <td>
                <input type="number" step="any" class="regular-text"
                    name="lap_poi_latitude" id="lap_poi_latitude"
                    value="<?php echo esc_attr($latitude); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_poi_longitude">Longitude</label></th>
            <td>
                <input type="number" step="any" class="regular-text"
                    name="lap_poi_longitude" id="lap_poi_longitude"
                    value="<?php echo esc_attr($longitude); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_poi_google_link">Google Maps Link</label></th>
            <td>
                <input type="url" class="large-text"
                    name="lap_poi_google_link" id="lap_poi_google_link"
                    value="<?php echo esc_attr($google); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_poi_website">Website</label></th>
            <td>
                <input type="url" class="large-text"
                    name="lap_poi_website" id="lap_poi_website"
                    value="<?php echo esc_attr($website); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_poi_access">Access / Additional Activities</label></th>
            <td>
                <textarea class="large-text" rows="3"
                    name="lap_poi_access" id="lap_poi_access"><?php
                    echo esc_textarea($access);
                ?></textarea>
            </td>
        </tr>
        <tr>
            <th><label for="lap_poi_booking_link">Booking Link</label></th>
            <td>
                <input type="url" class="large-text"
                    name="lap_poi_booking_link" id="lap_poi_booking_link"
                    value="<?php echo esc_attr($booking_link); ?>">
                <p class="description">
                    Direct link to book or reserve this excursion or attraction.
                </p>
            </td>
        </tr>


    </table>

    <?php
}


function aussie_lap_poi_save_details($post_id) {

    if (
        !isset($_POST['aussie_lap_poi_nonce']) ||
        !is_scalar($_POST['aussie_lap_poi_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['aussie_lap_poi_nonce'])),
            'aussie_lap_save_poi'
        )
    ) {
        return;
    }

    if (
        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||
        wp_is_post_revision($post_id) ||
        get_post_type($post_id) !== 'lap_poi'
    ) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $stop_id = isset($_POST['lap_poi_stop_id']) && is_scalar($_POST['lap_poi_stop_id'])
        ? absint(wp_unslash($_POST['lap_poi_stop_id']))
        : 0;

    if (
        $stop_id &&
        (
            get_post_type($stop_id) !== 'lap_stop' ||
            !aussie_lap_stop_belongs_to_adventure(
                $stop_id,
                get_post_meta($post_id, '_lap_adventure_id', true)
            )
        )
    ) {
        $stop_id = 0;
    }

    update_post_meta($post_id, '_lap_poi_stop_id', $stop_id);

    $fields = array(
        'lap_poi_category' => 'sanitize_text_field',
        'lap_poi_priority' => 'sanitize_text_field',
        'lap_poi_address' => 'sanitize_textarea_field',
        'lap_poi_latitude' => 'sanitize_text_field',
        'lap_poi_longitude' => 'sanitize_text_field',
	'lap_poi_google_link' => 'esc_url_raw',
	'lap_poi_website' => 'esc_url_raw',
	'lap_poi_booking_link' => 'esc_url_raw',
	'lap_poi_access' => 'sanitize_textarea_field'
    );

    foreach ($fields as $field => $sanitizer) {
        if (isset($_POST[$field]) && is_scalar($_POST[$field])) {
            // Each field uses the sanitiser defined in the fields map above.
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The scalar POST value is unslashed here and passed immediately to its field-specific sanitiser.
            $raw_value = wp_unslash($_POST[$field]);

            $value = call_user_func($sanitizer, $raw_value);

            update_post_meta($post_id, '_' . $field, $value);
        }
    }
}
add_action('save_post_lap_poi', 'aussie_lap_poi_save_details');
/**
 * Noiesmo Adventure Manager - OpenStreetMap geocoding tool.
 */

// Add Geocode Stops to the Noiesmo Adventure Manager menu.
function aussie_lap_geocode_menu() {

    add_submenu_page(
        'aussie-lap-manager',
        'Geocode Stops',
        'Geocode Stops',
        'edit_posts',
        'aussie-lap-geocode',
        'aussie_lap_geocode_page'
    );
}
add_action('admin_menu', 'aussie_lap_geocode_menu');


/**
 * Display the geocoding administration page.
 */
function aussie_lap_geocode_page() {

    if (!current_user_can('edit_posts')) {
        return;
    }

    // Get the selected Adventure. This GET value only selects what is displayed.
    $raw_geocode_adventure_id = '';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only GET parameter; it does not perform an action.
    if (isset($_GET['adventure_id']) && is_scalar($_GET['adventure_id'])) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only page selection; no action is performed.
        $raw_geocode_adventure_id = wp_unslash($_GET['adventure_id']);
    }
    $adventure_id = absint(wp_unslash($raw_geocode_adventure_id));

    // Read-only redirect parameter used to display the completed batch count.
    $raw_processed_notice = '';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only GET parameter; it does not perform an action.
    if (isset($_GET['processed']) && is_scalar($_GET['processed'])) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only status parameter; it only controls a notice.
        $raw_processed_notice = wp_unslash($_GET['processed']);
    }
    $processed_notice = sanitize_text_field(wp_unslash($raw_processed_notice));
    $has_processed_notice = $processed_notice !== '';
    $processed_count = $has_processed_notice ? absint($processed_notice) : 0;

    $adventures = get_posts(array(
        'post_type'      => 'lap_adventure',
        'post_status'    => array('publish', 'draft', 'private'),
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC'
    ));

    $stops = array();

    if (
        $adventure_id &&
        get_post_type($adventure_id) === 'lap_adventure'
    ) {
        $stops = get_posts(array(
            'post_type'      => 'lap_stop',
            'post_status'    => array('publish', 'draft', 'private', 'pending'),
            'numberposts'    => -1,
            'meta_key'       => '_lap_day_number',
            'orderby'        => 'meta_value_num',
            'order'          => 'ASC',
            'meta_query'     => array(
                array(
                    'key'     => '_lap_adventure_id',
                    'value'   => $adventure_id,
                    'compare' => '='
                )
            )
        ));
    }
    $total = count($stops);
    $located = 0;
    $attempted = 0;
    $pending = 0;

    foreach ($stops as $stop) {

        $lat = get_post_meta($stop->ID, '_lap_latitude', true);
        $lon = get_post_meta($stop->ID, '_lap_longitude', true);
        $status = get_post_meta($stop->ID, '_lap_geocode_attempted', true);

        if ($lat !== '' && $lon !== '') {
            $located++;
        } elseif ($status === '1') {
            $attempted++;
        } else {
            $pending++;
        }
    }
    ?>

    <div class="wrap">

        <h1>Geocode Itinerary Stops</h1>

        <p>
            This tool looks up the coordinates of itinerary destinations
            using OpenStreetMap.
        </p>

        <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
            <input type="hidden" name="page" value="aussie-lap-geocode">

            <label for="adventure_id">
                <strong>Select Adventure:</strong>
            </label>

            <select name="adventure_id" id="adventure_id" required>
                <option value="">— Select an Adventure —</option>

                <?php foreach ($adventures as $adventure) : ?>
                    <option value="<?php echo esc_attr($adventure->ID); ?>"
                        <?php selected($adventure_id, $adventure->ID); ?>>
                        <?php echo esc_html($adventure->post_title); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php submit_button('Load Adventure', 'secondary', 'submit', false); ?>
        </form>

        <?php if ($adventure_id) : ?>

        <table class="widefat striped lap-geocode-summary">
            <tr>
                <th>Total itinerary stops</th>
                <td><?php echo esc_html($total); ?></td>
            </tr>
            <tr>
                <th>Coordinates successfully saved</th>
                <td><?php echo esc_html($located); ?></td>
            </tr>
            <tr>
                <th>Lookups without coordinates</th>
                <td><?php echo esc_html($attempted); ?></td>
            </tr>
            <tr>
                <th>Still to process</th>
                <td><?php echo esc_html($pending); ?></td>
            </tr>
        </table>

        <?php if ($has_processed_notice) : ?>
            <div class="notice notice-success">
                <p>
                    Batch completed.
                    Stops processed:
                    <?php echo esc_html($processed_count); ?>
                </p>
            </div>
        <?php endif; ?>

        <?php if ($pending > 0) : ?>

            <h2>Process next batch</h2>

            <p>
                The tool processes up to five stops at a time,
                respecting OpenStreetMap's request limit.
            </p>

            <form method="post"
                  action="<?php echo esc_url(admin_url('admin-post.php')); ?>">

                <input type="hidden" name="action"
                       value="aussie_lap_geocode_batch">
                <input type="hidden" name="adventure_id"
                       value="<?php echo esc_attr($adventure_id); ?>">

                <?php wp_nonce_field('aussie_lap_geocode_batch'); ?>

                <?php submit_button('Geocode Next 5 Stops'); ?>

            </form>

        <?php else : ?>

            <h2>Geocoding complete</h2>

            <p>There are no more unprocessed itinerary stops.</p>

        <?php endif; ?>

        <hr>

        <p>
            <small>
                Geocoding data supplied by OpenStreetMap contributors.
                Coordinates should be checked for accuracy before use.
            </small>
        </p>

        <p>
            <a href="https://operations.osmfoundation.org/policies/nominatim/"
               target="_blank" rel="noopener">
                OpenStreetMap Nominatim usage policy
            </a>
        </p>

	     <?php endif; ?>

	</div>

    <?php
}


/**
 * Process one batch of up to five itinerary stops.
 */
add_action('admin_post_aussie_lap_geocode_batch', function () {

    if (!current_user_can('edit_posts')) {
        wp_die('Permission denied.');
    }

    check_admin_referer('aussie_lap_geocode_batch');

    $adventure_id = isset($_POST['adventure_id']) && is_scalar($_POST['adventure_id'])
        ? absint(wp_unslash($_POST['adventure_id']))
        : 0;

    if (
        !$adventure_id ||
        get_post_type($adventure_id) !== 'lap_adventure' ||
        !in_array(
            get_post_status($adventure_id),
            array('publish', 'draft', 'private'),
            true
        )
    ) {
        wp_die('Please select a valid Adventure.');
    }

    // Confirm the current user can edit this Adventure.
    if (!current_user_can('edit_post', $adventure_id)) {
        wp_die('You are not permitted to geocode this Adventure.');
    }

    $stops = get_posts(array(
        'post_type' => 'lap_stop',
        'post_status' => array('publish', 'draft', 'private', 'pending'),
        'numberposts' => -1,
        'meta_key' => '_lap_day_number',
        'orderby' => 'meta_value_num',
        'order' => 'ASC',
        'meta_query' => array(
            array(
                'key' => '_lap_adventure_id',
                'value' => $adventure_id,
                'compare' => '='
            )
        )
    ));

    $processed = 0;

    foreach ($stops as $stop) {

        if ($processed >= 5) {
            break;
        }

        // Confirm permission to modify this individual stop.
        if (!current_user_can('edit_post', $stop->ID)) {
            continue;
        }

        $latitude = get_post_meta($stop->ID, '_lap_latitude', true);
        $longitude = get_post_meta($stop->ID, '_lap_longitude', true);
        $attempted = get_post_meta(
            $stop->ID,
            '_lap_geocode_attempted',
            true
        );

        // Skip stops already located or previously attempted.
        if (
            $latitude !== '' &&
            $longitude !== ''
        ) {
            continue;
        }

        if ($attempted === '1') {
            continue;
        }

        $destination = get_post_meta(
            $stop->ID,
            '_lap_destination',
            true
        );

        $accommodation = get_post_meta(
            $stop->ID,
            '_lap_accommodation',
            true
        );

        $address = get_post_meta(
            $stop->ID,
            '_lap_accommodation_address',
            true
        );

        // Reuse the previous stop's coordinates for rest days
        // where accommodation is recorded as "As Above".
        if (strcasecmp(trim($accommodation), 'As Above') === 0) {

            $previous = get_posts(array(
                'post_type' => 'lap_stop',
                'post_status' => array('publish', 'draft', 'private', 'pending'),
                'numberposts' => -1,
                'meta_key' => '_lap_day_number',
                'orderby' => 'meta_value_num',
                'order' => 'DESC',
                'meta_query' => array(
                    array(
                        'key' => '_lap_adventure_id',
                        'value' => $adventure_id,
                        'compare' => '='
                    )
                )
            ));

            foreach ($previous as $previous_stop) {

                $previous_day = (int)get_post_meta(
                    $previous_stop->ID,
                    '_lap_day_number',
                    true
                );

                $current_day = (int)get_post_meta(
                    $stop->ID,
                    '_lap_day_number',
                    true
                );

                if ($previous_day >= $current_day) {
                    continue;
                }

                $previous_lat = get_post_meta(
                    $previous_stop->ID,
                    '_lap_latitude',
                    true
                );

                $previous_lon = get_post_meta(
                    $previous_stop->ID,
                    '_lap_longitude',
                    true
                );

                if ($previous_lat !== '' && $previous_lon !== '') {

                    update_post_meta(
                        $stop->ID,
                        '_lap_latitude',
                        $previous_lat
                    );

                    update_post_meta(
                        $stop->ID,
                        '_lap_longitude',
                        $previous_lon
                    );

                    update_post_meta(
                        $stop->ID,
                        '_lap_geocode_attempted',
                        '1'
                    );

                    update_post_meta(
                        $stop->ID,
                        '_lap_geocode_status',
                        'Reused previous stop coordinates'
                    );

                    $latitude = $previous_lat;
                    $longitude = $previous_lon;
                    break;
                }
            }

            if ($latitude !== '' && $longitude !== '') {
                $processed++;
                continue;
            }
        }

        if (trim($destination) === '') {

            update_post_meta(
                $stop->ID,
                '_lap_geocode_attempted',
                '1'
            );

            update_post_meta(
                $stop->ID,
                '_lap_geocode_status',
                'No destination supplied'
            );

            $processed++;
            continue;
        }

        // Try several search phrases, from specific to general.
        $queries = array();

        if (
            $accommodation !== '' &&
            strcasecmp(trim($accommodation), 'Home') !== 0 &&
            strcasecmp(trim($accommodation), 'As Above') !== 0
        ) {
            $queries[] = $accommodation . ', ' . $destination;
        }

        if ($destination !== '') {
            $queries[] = $destination;
        }

        if ($address !== '') {
            $queries[] = $address . ', ' . $destination;
        }

        $queries = array_values(array_unique($queries));

        $found = false;
        $last_error = 'No matching location found';

        update_post_meta(
            $stop->ID,
            '_lap_geocode_attempted',
            '1'
        );

        foreach ($queries as $index => $search_query) {

            $url = add_query_arg(
                array(
                    'q' => $search_query,
                    'format' => 'jsonv2',
                    'limit' => 1,
                ),
                'https://nominatim.openstreetmap.org/search'
            );
$response = wp_remote_get($url, array(
                'timeout' => 20,
                'headers' => array(
                    'User-Agent' => 'NoiesmoAdventureManager/1.0.2 (https://github.com/noiesmo/trip-manager)'
                )
            ));

            if (is_wp_error($response)) {

                $last_error = $response->get_error_message();

            } else {

                $http_code = wp_remote_retrieve_response_code($response);
                $body = json_decode(
                    wp_remote_retrieve_body($response),
                    true
                );

                // Validate the returned coordinates before saving.
                $result = (
                    is_array($body) &&
                    isset($body[0]) &&
                    is_array($body[0])
                ) ? $body[0] : array();

                $result_latitude = (
                    isset($result['lat']) &&
                    is_numeric($result['lat'])
                ) ? (float) $result['lat'] : null;

                $result_longitude = (
                    isset($result['lon']) &&
                    is_numeric($result['lon'])
                ) ? (float) $result['lon'] : null;

                if (
                    $http_code === 200 &&
                    $result_latitude !== null &&
                    $result_longitude !== null &&
                    $result_latitude >= -90 &&
                    $result_latitude <= 90 &&
                    $result_longitude >= -180 &&
                    $result_longitude <= 180
                ) {

                    update_post_meta(
                        $stop->ID,
                        '_lap_latitude',
                        $result_latitude
                    );

                    update_post_meta(
                        $stop->ID,
                        '_lap_longitude',
                        $result_longitude
                    );

                    update_post_meta(
                        $stop->ID,
                        '_lap_geocode_status',
                        isset($result['display_name']) && is_scalar($result['display_name'])
                            ? sanitize_text_field((string) $result['display_name'])
                            : 'Location found'
                    );

                    $found = true;
                    break;

                } else {

                    $last_error = 'No result (HTTP ' . $http_code . ')';
                }
            }

            // Respect the Nominatim request limit.
            if ($index < count($queries) - 1) {
                sleep(2);
            }
        }

        if (!$found) {
            update_post_meta(
                $stop->ID,
                '_lap_geocode_status',
                'No coordinates found: ' . $last_error
            );
        }

        $processed++;

        // Stay below the public service's one-request-per-second limit.
        if ($processed < 5) {
            sleep(2);
        }
    }

    wp_safe_redirect(
        add_query_arg(
            array(
                'page' => 'aussie-lap-geocode',
                'processed' => $processed
            ),
            admin_url('admin.php')
        )
    );

    exit;
});


/**
 * Reschedule itinerary dates from a selected day onwards.
 */
add_action('admin_menu', function () {
    add_submenu_page(
        'aussie-lap-manager',
        'Reschedule Itinerary',
        'Reschedule Itinerary',
        'manage_options',
        'aussie-lap-reschedule',
        'aussie_lap_reschedule_page'
    );
});


/**
 * Retrieve itinerary stops in day-number order.
 */
function aussie_lap_reschedule_get_stops($adventure_id) {

    $adventure_id = aussie_lap_get_adventure_id($adventure_id);

    if (!$adventure_id) {
        return array();
    }

    return get_posts(array(
        'post_type'      => 'lap_stop',
        'post_status'    => array('publish', 'draft', 'private', 'pending'),
        'posts_per_page' => -1,
        'meta_key'       => '_lap_day_number',
        'orderby'        => 'meta_value_num',
        'order'          => 'ASC',
        'meta_query'     => array(
            array(
                'key'     => '_lap_adventure_id',
                'value'   => $adventure_id,
                'compare' => '='
            )
        )
    ));
}

/**
 * Calculate a shifted itinerary date.
 */
function aussie_lap_reschedule_date($date, $days) {

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

    $original = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $date,
        new DateTimeZone('UTC')
    );

    if (!$original || $original->format('Y-m-d') !== $date) {
        return false;
    }

    return $original->modify(
        ($days > 0 ? '+' : '') . $days . ' days'
    )->format('Y-m-d');
}


/**
 * Display the rescheduling administration page.
 */
function aussie_lap_reschedule_page() {

    if (!current_user_can('manage_options')) {
        wp_die('You do not have permission to access this page.');
    }

    // Get the selected Adventure.
    $adventure_id = isset($_POST['adventure_id']) && is_scalar($_POST['adventure_id'])
        ? absint(wp_unslash($_POST['adventure_id']))
        : (isset($_GET['adventure_id']) && is_scalar($_GET['adventure_id'])
            ? absint(wp_unslash($_GET['adventure_id']))
            : 0);

    $adventures = get_posts(array(
        'post_type'      => 'lap_adventure',
        'post_status'    => array('publish', 'draft', 'private'),
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC'
    ));

    $stops = $adventure_id
        ? aussie_lap_reschedule_get_stops($adventure_id)
        : array();

    $action = isset($_POST['aussie_lap_reschedule_action']) && is_scalar($_POST['aussie_lap_reschedule_action'])
        ? sanitize_text_field(wp_unslash($_POST['aussie_lap_reschedule_action']))
        : '';

    $start_id = isset($_POST['start_stop_id']) && is_scalar($_POST['start_stop_id'])
        ? absint(wp_unslash($_POST['start_stop_id']))
        : 0;

    $days = isset($_POST['days_shift']) && is_scalar($_POST['days_shift'])
        ? filter_var(wp_unslash($_POST['days_shift']), FILTER_VALIDATE_INT)
        : false;

    $note = isset($_POST['change_note']) && is_scalar($_POST['change_note'])
        ? sanitize_textarea_field(wp_unslash($_POST['change_note']))
        : '';
	/*
 * Clear an existing itinerary delay notification.
 */
    if ($action === 'clear_note') {

    check_admin_referer(
        'aussie_lap_clear_note',
        'aussie_lap_clear_note_nonce'
    );

    $clear_stop_id = isset($_POST['clear_note_stop_id']) && is_scalar($_POST['clear_note_stop_id'])
        ? absint(wp_unslash($_POST['clear_note_stop_id']))
        : 0;
    $clear_stop = get_post($clear_stop_id);
	if (
	    !$clear_stop ||
	    $clear_stop->post_type !== 'lap_stop' ||
	    !aussie_lap_stop_belongs_to_adventure($clear_stop_id, $adventure_id)
     ) {

        wp_die('Invalid itinerary stop selected.');
    }

    delete_post_meta(
        $clear_stop_id,
        '_lap_itinerary_change_note'
    );

	wp_safe_redirect(add_query_arg(
	    array(
	        'page'           => 'aussie-lap-reschedule',
	        'delay_cleared'  => '1',
	        'adventure_id'   => $adventure_id
	    ),
	    admin_url('admin.php')
	));

	exit;

    }
    /*
     * Find the first valid itinerary date. This allows the first
     * reschedule to initialise actual trip-day numbers from dates.
     */
    $baseline_date = '';
    $baseline_day = 1;

    foreach ($stops as $stop) {

        $candidate_date = get_post_meta($stop->ID, '_lap_date', true);

        if (aussie_lap_reschedule_date($candidate_date, 0)) {
            $baseline_date = $candidate_date;
            $baseline_day = (int)get_post_meta(
                $stop->ID,
                '_lap_day_number',
                true
            );
            break;
        }
    }

    /*
     * Get the current displayed day number.
     * Existing saved values take priority. Otherwise calculate it
     * from the actual date relative to the first itinerary date.
     */
    $get_display_day = function ($stop) use ($baseline_date, $baseline_day) {

        $saved = get_post_meta(
            $stop->ID,
            '_lap_display_day_number',
            true
        );

        if ($saved !== '') {
            return (int)$saved;
        }

        $reference_day = (int)get_post_meta(
            $stop->ID,
            '_lap_day_number',
            true
        );

        $date = get_post_meta($stop->ID, '_lap_date', true);

        if (!$baseline_date || !$date) {
            return $reference_day;
        }

        try {
            $base = new DateTimeImmutable(
                $baseline_date,
                new DateTimeZone('UTC')
            );

            $current = new DateTimeImmutable(
                $date,
                new DateTimeZone('UTC')
            );

            $difference = (int)$base->diff($current)->format('%r%a');

            return $baseline_day + $difference;

        } catch (Exception $e) {
            return $reference_day;
        }
    };

    /*
     * Build the proposed date and day-number changes.
     */
    $build_changes = function ($start_day, $shift) use ($stops, $get_display_day) {

        $changes = array();
        $skipped = 0;

        foreach ($stops as $stop) {

            $reference_day = (int)get_post_meta(
                $stop->ID,
                '_lap_day_number',
                true
            );

            if ($reference_day < $start_day) {
                continue;
            }

            $date = get_post_meta($stop->ID, '_lap_date', true);
            $new_date = aussie_lap_reschedule_date($date, $shift);

            if (!$new_date) {
                $skipped++;
                continue;
            }

            $current_display_day = $get_display_day($stop);

            $changes[$stop->ID] = array(
                'stop' => $stop,
                'old_date' => $date,
                'new_date' => $new_date,
                'old_day' => $current_display_day,
                'new_day' => $current_display_day + $shift
            );
        }

        /*
         * Detect clashes between shifted and unshifted itinerary entries.
         * Nothing is automatically deleted or combined.
         */
        $date_groups = array();

        foreach ($stops as $stop) {

            $date = get_post_meta($stop->ID, '_lap_date', true);
            $is_shifted = isset($changes[$stop->ID]);

            if ($is_shifted) {
                $date = $changes[$stop->ID]['new_date'];
            }

            if (!$date) {
                continue;
            }

            if (!isset($date_groups[$date])) {
                $date_groups[$date] = array();
            }

            $date_groups[$date][] = array(
                'stop' => $stop,
                'shifted' => $is_shifted
            );
        }

        $conflicts = array();

        foreach ($date_groups as $date => $entries) {

            if (count($entries) < 2) {
                continue;
            }

            $has_shifted = false;
            $has_unshifted = false;

            foreach ($entries as $entry) {
                if ($entry['shifted']) {
                    $has_shifted = true;
                } else {
                    $has_unshifted = true;
                }
            }

            if ($has_shifted && $has_unshifted) {
                $conflicts[$date] = $entries;
            }
        }

        return array(
            'changes' => $changes,
            'skipped' => $skipped,
            'conflicts' => $conflicts
        );
    };

    echo '<div class="wrap">';
    echo '<h1>Reschedule Itinerary</h1>';

    echo '<p>Move the planned dates and displayed trip-day numbers for a selected day and all subsequent days.</p>';

    // Adventure selection form.
    echo '<form method="get" action="' . esc_url(admin_url('admin.php')) . '">';

    echo '<input type="hidden" name="page" value="aussie-lap-reschedule">';

    echo '<label for="adventure_id"><strong>Select Adventure:</strong></label> ';

    echo '<select name="adventure_id" id="adventure_id" required>';

    echo '<option value="">— Select an Adventure —</option>';

    foreach ($adventures as $adventure) {

        echo '<option value="' . esc_attr($adventure->ID) . '" ' .
            selected($adventure_id, $adventure->ID, false) . '>';

        echo esc_html($adventure->post_title);

        echo '</option>';
    }

    echo '</select> ';

    submit_button('Load Adventure', 'secondary', 'submit', false);

    echo '</form>';

    if (!$adventure_id) {
        echo '<p>Please select an Adventure to manage its itinerary dates.</p>';
    }


    if (isset($_GET['updated'])) {
        echo '<div class="notice notice-success is-dismissible"><p>';
        echo esc_html(absint($_GET['updated'])) . ' itinerary entries updated. ';
        echo esc_html(absint($_GET['skipped'] ?? 0)) . ' entries skipped because they had no valid date.';
        echo '</p></div>';
    }

    if (isset($_GET['delay_cleared'])) {
        echo '<div class="notice notice-success is-dismissible"><p>';
	echo 'The itinerary delay notification has been cleared successfully.';
	echo '</p></div>';
    }
    /*
     * Apply confirmed changes.
     */
    if ($action === 'apply') {

        check_admin_referer(
            'aussie_lap_reschedule_apply',
            'aussie_lap_reschedule_nonce'
        );

        // Load the selected itinerary stop before validating it.
        $start_stop = get_post($start_id);

        if ($days === false || $days === 0 || abs($days) > 365) {

            echo '<div class="notice notice-error"><p>Invalid number of days.</p></div>';

        } else {

	if (
	    !$start_stop ||
	    $start_stop->post_type !== 'lap_stop' ||
	    !aussie_lap_stop_belongs_to_adventure($start_id, $adventure_id)
		) {
                echo '<div class="notice notice-error"><p>Please select a valid itinerary stop.</p></div>';

            } else {

                $start_day = (int)get_post_meta(
                    $start_id,
                    '_lap_day_number',
                    true
                );

                $result = $build_changes($start_day, $days);

                if (
                    !empty($result['conflicts']) &&
                    !(
                        isset($_POST['acknowledge_date_conflicts']) &&
                        is_scalar($_POST['acknowledge_date_conflicts']) &&
                        sanitize_text_field(wp_unslash($_POST['acknowledge_date_conflicts'])) === '1'
                    )
                ) {

                    echo '<div class="notice notice-error"><p>';
                    echo 'Date conflicts were detected. Please return to the preview and acknowledge them before applying the changes.';
                    echo '</p></div>';

                } else {

                    $updated = 0;

                    foreach ($result['changes'] as $change) {

                        $stop_id = $change['stop']->ID;

                        update_post_meta(
                            $stop_id,
                            '_lap_date',
                            $change['new_date']
                        );

                        update_post_meta(
                            $stop_id,
                            '_lap_display_day_number',
                            $change['new_day']
                        );

                        $updated++;
                    }

                    if ($note !== '') {
                        update_post_meta(
                            $start_id,
                            '_lap_itinerary_change_note',
                            $note
                        );
                    }

                    wp_safe_redirect(add_query_arg(array(
				'adventure_id' => $adventure_id,
                                'page' => 'aussie-lap-reschedule',
                                'updated' => $updated,
                                'skipped' => $result['skipped']
                            ),
                            admin_url('admin.php')
                        )
                    );

                    exit;
                }
            }
        }
    }

    /*
     * Display preview.
     */
    if ($action === 'preview') {

        check_admin_referer(
            'aussie_lap_reschedule_preview',
            'aussie_lap_reschedule_nonce'
        );

        $start_stop = get_post($start_id);

        if (
            !$start_stop ||
            $start_stop->post_type !== 'lap_stop' ||
            $days === false ||
            $days === 0 ||
            abs($days) > 365
        ) {

            echo '<div class="notice notice-error"><p>Please select a valid starting day and enter a shift between -365 and 365 days (excluding zero).</p></div>';

        } else {

            $start_day = (int)get_post_meta(
                $start_id,
                '_lap_day_number',
                true
            );

            $result = $build_changes($start_day, $days);

            echo '<h2>Preview Changes</h2>';

            echo '<p>Starting from <strong>';
            echo 'Day ' . esc_html($get_display_day($start_stop));
            echo ' – ' . esc_html($start_stop->post_title);
            echo '</strong>, dates and trip-day numbers will move ';
            echo esc_html(abs($days)) . ' day(s) ';
            echo ($days > 0 ? 'later' : 'earlier') . '.</p>';

            echo '<table class="widefat striped">';
            echo '<thead><tr>';
            echo '<th>Reference Day</th>';
            echo '<th>Current Trip Day</th>';
            echo '<th>New Trip Day</th>';
            echo '<th>Starting Location</th>';
            echo '<th>Destination</th>';
            echo '<th>Current Date</th>';
            echo '<th>New Date</th>';
            echo '</tr></thead><tbody>';

            foreach ($stops as $stop) {

                $reference_day = (int)get_post_meta(
                    $stop->ID,
                    '_lap_day_number',
                    true
                );

                if ($reference_day < $start_day) {
                    continue;
                }

                $start = get_post_meta($stop->ID, '_lap_start', true);
                $destination = get_post_meta($stop->ID, '_lap_destination', true);
                $date = get_post_meta($stop->ID, '_lap_date', true);

                echo '<tr>';
                echo '<td>' . esc_html($reference_day) . '</td>';

                if (isset($result['changes'][$stop->ID])) {

                    $change = $result['changes'][$stop->ID];

                    echo '<td>' . esc_html($change['old_day']) . '</td>';
                    echo '<td>' . esc_html($change['new_day']) . '</td>';
                    echo '<td>' . esc_html($start) . '</td>';
                    echo '<td>' . esc_html($destination) . '</td>';
                    echo '<td>' . esc_html($change['old_date']) . '</td>';
                    echo '<td>' . esc_html($change['new_date']) . '</td>';

                } else {

                    echo '<td>' . esc_html($get_display_day($stop)) . '</td>';
                    echo '<td>—</td>';
                    echo '<td>' . esc_html($start) . '</td>';
                    echo '<td>' . esc_html($destination) . '</td>';
                    echo '<td>' . esc_html($date ?: 'No date') . '</td>';
                    echo '<td><strong>No valid date – will be skipped</strong></td>';
                }

                echo '</tr>';
            }

            echo '</tbody></table>';

            echo '<p><strong>' . count($result['changes']) .
                '</strong> entries will be updated. <strong>' .
                esc_html($result['skipped']) .
                '</strong> entries will be skipped.</p>';

            if (!empty($result['conflicts'])) {

                echo '<div class="notice notice-warning"><p><strong>Warning: the proposed dates create date clashes.</strong></p>';
                echo '<p>These dates will have more than one itinerary entry:</p><ul>';

                foreach ($result['conflicts'] as $date => $entries) {

                    $names = array();

                    foreach ($entries as $entry) {
                        $names[] = $entry['stop']->post_title;
                    }

                    echo '<li><strong>' . esc_html($date) . ':</strong> ';
                    echo esc_html(implode('; ', $names));
                    echo '</li>';
                }

                echo '</ul><p>No entries will be deleted or combined. Please check these dates carefully.</p></div>';
            }

            if (!empty($result['changes'])) {

                echo '<form method="post" class="lap-admin-reschedule-form">';

                wp_nonce_field(
                    'aussie_lap_reschedule_apply',
                    'aussie_lap_reschedule_nonce'
                );

                echo '<input type="hidden" name="aussie_lap_reschedule_action" value="apply">';
		echo '<input type="hidden" name="adventure_id" value="' . esc_attr($adventure_id) . '">';
		echo '<input type="hidden" name="start_stop_id" value="' . esc_attr($start_id) . '">';
                echo '<input type="hidden" name="days_shift" value="' . esc_attr($days) . '">';
                echo '<input type="hidden" name="change_note" value="' . esc_attr($note) . '">';

                if (!empty($result['conflicts'])) {
                    echo '<p><label>';
                    echo '<input type="checkbox" name="acknowledge_date_conflicts" value="1" required> ';
                    echo 'I have reviewed the date clashes and want to proceed without deleting or combining any entries.';
                    echo '</label></p>';
                }

                submit_button(
                    'Confirm and Apply Changes',
                    'primary',
                    'submit',
                    false
                );

                echo '</form>';
            }
        }

        echo '<p><a href="' .
            esc_url(admin_url('admin.php?page=aussie-lap-reschedule')) .
            '">Cancel and return</a></p>';
    }

    /*
     * Initial selection form.
     */
    else {

        if (!$adventure_id) {

            echo '<p>Please select an Adventure above to manage its itinerary.</p>';

        } else {

        echo '<form method="post">';
        wp_nonce_field(
            'aussie_lap_reschedule_preview',
            'aussie_lap_reschedule_nonce'
        );

        echo '<input type="hidden" name="aussie_lap_reschedule_action" value="preview">';

        echo '<input type="hidden" name="adventure_id" value="' . esc_attr($adventure_id) . '">';

        echo '<table class="form-table">';

        echo '<tr>';
        echo '<th><label for="start_stop_id">Start rescheduling from</label></th>';
        echo '<td><select name="start_stop_id" id="start_stop_id" required>';
        echo '<option value="">Select starting day</option>';

        foreach ($stops as $stop) {

            $reference_day = get_post_meta(
                $stop->ID,
                '_lap_day_number',
                true
            );

            $display_day = $get_display_day($stop);

            echo '<option value="' . esc_attr($stop->ID) . '">';
            echo esc_html(
                'Day ' . $display_day . ' – ' . $stop->post_title
            );
            echo '</option>';
        }

        echo '</select></td></tr>';

        echo '<tr>';
        echo '<th><label for="days_shift">Move dates by</label></th>';
        echo '<td>';
        echo '<input type="number" name="days_shift" id="days_shift" min="-365" max="365" step="1" required>';
        echo '<p class="description">Positive numbers move dates later. Negative numbers move dates earlier.</p>';
        echo '</td></tr>';

        echo '<tr>';
        echo '<th><label for="change_note">Itinerary Change Note</label></th>';
        echo '<td>';
        echo '<textarea class="large-text" rows="3" name="change_note" id="change_note"></textarea>';
        echo '<p class="description">Optional public explanation displayed beneath the selected day on the itinerary.</p>';
        echo '</td></tr>';

        echo '</table>';

        submit_button('Preview Date and Day Changes');

        echo '</form>';
/*
 * Clear an existing delay notification.
 */
echo '<hr class="lap-admin-section-divider">';
echo '<h2>Clear Delay Notification</h2>';
echo '<p>Select an itinerary day to remove its public trip-delay notification. No dates or day numbers will be changed.</p>';

$noted_stops = array();

foreach ($stops as $stop) {

    $existing_note = get_post_meta(
        $stop->ID,
        '_lap_itinerary_change_note',
        true
    );

    if (trim((string)$existing_note) !== '') {
        $noted_stops[] = $stop;
    }
}

if (empty($noted_stops)) {

    echo '<p>No active delay notifications found.</p>';

} else {

    echo '<form method="post" class="lap-clear-delay-form">';

    wp_nonce_field(
        'aussie_lap_clear_note',
        'aussie_lap_clear_note_nonce'
    );

    echo '<input type="hidden" name="aussie_lap_reschedule_action" value="clear_note">';
    echo '<input type="hidden" name="adventure_id" value="' . esc_attr($adventure_id) . '">';
    echo '<select name="clear_note_stop_id" required>';
    echo '<option value="">Select itinerary day</option>';

    foreach ($noted_stops as $stop) {

        $display_day = $get_display_day($stop);

        echo '<option value="' . esc_attr($stop->ID) . '">';
        echo esc_html('Day ' . $display_day . ' – ' . $stop->post_title);
        echo '</option>';
    }

    echo '</select> ';

    submit_button(
        'Clear Delay Notification',
        'secondary',
        'submit',
        false
    );

    echo '</form>';
	}
    }
    }
    echo '</div>';
}

/**
 * Display administration instructions for Places of Interest.
 */
function aussie_lap_poi_admin_instructions() {

    $screen = get_current_screen();

    if (!$screen || $screen->id !== 'edit-lap_poi') {
        return;
    }

    ?>
    <div class="notice notice-info lap-admin-notice-padding">

        <h2>Managing Places of Interest</h2>

        <p>
            Use this section to add interesting places and attractions
            associated with your trip. These may include scenic lookouts,
            historical sites, museums, waterfalls, national parks and other
            attractions worth visiting.
        </p>

        <p>
            <a href="<?php echo esc_url(admin_url('post-new.php?post_type=lap_poi')); ?>"
               class="button button-primary">
                Add New Place of Interest
            </a>
        </p>

        <h3>Adding a Place of Interest</h3>

        <ol>
            <li>
                <strong>Title:</strong> Enter the name of the attraction.
            </li>
            <li>
                <strong>Description:</strong> Use the main content editor
                to describe the attraction and why it is worth visiting.
            </li>
            <li>
                <strong>Related Itinerary Stop:</strong> Select the
                itinerary day associated with this attraction.
            </li>
            <li>
                <strong>Category:</strong> Select the most appropriate
                category from the list.
            </li>
            <li>
                <strong>Priority:</strong> Choose High, Medium or Low
                to indicate how important the attraction is to visit.
            </li>
            <li>
                <strong>Address / Location:</strong> Enter the attraction's
                street address or general location.
            </li>
            <li>
                <strong>Latitude and Longitude:</strong> Enter the
                coordinates of the attraction to help locate it on the map.
            </li>
            <li>
                <strong>Google Maps Link:</strong> Add a Google Maps link
                to make navigation easier.
            </li>
            <li>
                <strong>Website:</strong> Add the attraction's official
                website, if available.
            </li>
            <li>
                <strong>Access / Additional Activities:</strong> Include
                information about access routes, detours, additional distances
                or anything useful to know before visiting.
            </li>
            <li>
                <strong>Featured Image:</strong> Add a photograph of the
                attraction where available.
            </li>
        </ol>

        <h3>Publishing</h3>

        <p>
            Save attractions as drafts while preparing the itinerary.
            Publish them when they are ready to appear on the public
            Places of Interest page.
        </p>

    </div>
    <?php
}
add_action('admin_notices', 'aussie_lap_poi_admin_instructions');
/**
 * Display administration instructions for Itinerary Stops.
 */
function aussie_lap_stop_admin_instructions() {

    $screen = get_current_screen();

    if (!$screen || $screen->id !== 'edit-lap_stop') {
        return;
    }

    ?>
    <div class="notice notice-info lap-admin-notice-padding">

        <h2>Managing Itinerary Stops</h2>

        <p>
            Use this section to manage the itinerary for your trip. Each entry
            represents a day or scheduled activity, including travel details,
            destinations, accommodation and other important information.
        </p>

        <p>
            <a href="<?php echo esc_url(admin_url('post-new.php?post_type=lap_stop')); ?>"
               class="button button-primary">
                Add New Itinerary Stop
            </a>
        </p>

        <h3>Daily Itinerary Details</h3>

        <ol>
            <li>
                <strong>Title / Destination:</strong> Enter the destination
                in the Destination field. The itinerary entry title will
                automatically update to match it when saved.
            </li>
            <li>
                <strong>Travel Date:</strong> Enter the planned date for
                this day of the trip.
            </li>
            <li>
                <strong>Starting Location:</strong> Enter the town or
                location where the day's travel begins.
            </li>
            <li>
                <strong>Destination:</strong> Enter the overnight
                destination or location for the day.
            </li>
            <li>
                <strong>Distance:</strong> Enter the planned travel
		distance using the units configured for the assigned Adventure.
            </li>
            <li>
                <strong>Overnight Accommodation:</strong> Enter the name
                of the campground, motel, hotel, resort, cruise ship or other accommodation.
            </li>
            <li>
                <strong>Accommodation Cost:</strong> Enter the estimated
		or actual cost using the currency configured for the assigned Adventure.
	   </li>
            <li>
                <strong>Fuel Stops:</strong> List planned fuel stops
                along the route.
            </li>
        </ol>

        <h3>Route, Fuel & Accommodation Information</h3>

        <ul>
            <li>
                <strong>Day Number:</strong> Enter the sequential day
                number of the trip.
            </li>
            <li>
                <strong>Route Deviations:</strong> Record optional detours
                or alternative routes.
            </li>
            <li>
                <strong>Day Type:</strong> Select the type of day from
                the dropdown:
                <ul>
                    <li><strong>Travel Day:</strong> Travelling between locations.</li>
                    <li><strong>Rest Day:</strong> A day without planned travel or activities.</li>
                    <li><strong>At Sea:</strong> A cruise ship day spent at sea.</li>
                    <li><strong>Port Day:</strong> A day visiting a port or destination.</li>
                    <li><strong>Activity Day:</strong> A day centred around an activity or excursion.</li>
                </ul>
            </li>
            <li>
                <strong>Travel Notes:</strong> Add useful information
                about the day's activities, travel conditions or places to visit.
            </li>
            <li>
                <strong>Google Maps Link:</strong> Add a Google Maps
                directions link for the day's route.
            </li>
            <li>
                <strong>Petrol Stop:</strong> Enter the planned fuel stop.
            </li>
            <li>
                <strong>Petrol Stop Distance:</strong> Enter the distance
                in <?php echo esc_html($distance_unit); ?> to the fuel stop.
            </li>
            <li>
                <strong>Accommodation Type:</strong> Enter the type of
                accommodation, such as Camping, Cabin, Room, Hotel, Resort or Cruise Ship.
            </li>
            <li>
                <strong>Accommodation Address:</strong> Enter the full
                address or location.
            </li>
            <li>
                <strong>Accommodation Phone:</strong> Enter a contact
                telephone number.
            </li>
            <li>
                <strong>Accommodation Website:</strong> Enter the
                accommodation provider's website.
            </li>
            <li>
                <strong>Booking Link:</strong> Add a direct online
                booking link where available.
            </li>
        </ul>

        <h3>Maps & Location</h3>

        <p>
            Enter the destination latitude and longitude to identify
            the destination on the trip map. Check that both
            coordinates are correct.
        </p>

        <h3>Itinerary Changes</h3>

        <p>
            Use the Itinerary Change Note field to explain any changes
            to the planned itinerary. This note can be displayed publicly
            to explain changes caused by weather, schedule changes, closures
            or other circumstances.
        </p>

        <h3>Publishing</h3>

        <p>
            Save entries as drafts while planning. Publish them when
            the daily itinerary details are ready to appear on the
            public website.
        </p>

    </div>
    <?php
}
add_action('admin_notices', 'aussie_lap_stop_admin_instructions');


/**
 * Display administration instructions for Adventures.
 */
function aussie_lap_adventure_admin_instructions() {

    $screen = get_current_screen();

    if (!$screen || $screen->id !== 'edit-lap_adventure') {
        return;
    }

    ?>
    <div class="notice notice-info lap-admin-notice-padding">

        <h2>Managing Adventures</h2>

        <p>
            Create an Adventure before adding itinerary stops, places of
            interest, photos, updates or other trip information. Each
            Adventure represents a separate trip or journey.
        </p>

        <p>
            <a href="<?php echo esc_url(admin_url('post-new.php?post_type=lap_adventure')); ?>"
               class="button button-primary">
                Add New Adventure
            </a>
        </p>

        <h3>Creating an Adventure</h3>

        <ol>
            <li>
                <strong>WordPress Title:</strong> Enter a title in the
                main title field. This identifies the Adventure in the
                administration area.
            </li>
            <li>
                <strong>Trip Title:</strong> In Adventure Details, enter
                the name displayed throughout your website, such as
                Around Australia or Mediterranean Cruise.
            </li>
            <li>
                <strong>Activity Names:</strong> Set the singular and
                plural descriptions used for activities, such as
                travel day and travel days, or cruise day and cruise days.
            </li>
            <li>
                <strong>Adventure Description:</strong> Enter a short
                description of the type of trip.
            </li>
            <li>
                <strong>Map Type:</strong> Select Road Adventure, Cruise
                or Standard Itinerary to control the map features.
            </li>
            <li>
                <strong>Starting Location:</strong> Enter the starting
                location and, if available, its latitude and longitude.
            </li>
            <li>
                <strong>GPX Tracks &amp; Activities:</strong> Enable this
                option if you want to display GPX tracks on the Adventure's
                maps. You can attach tracks to the Adventure and individual
                itinerary stops.
            </li>
            <li>
                <strong>Countdown:</strong> Enter the Adventure start date
                and optional time to display a countdown.
            </li>
            <li>
                <strong>Page Assignments:</strong> Select the WordPress
                pages used for the introduction, itinerary, route map,
                updates, places, food and drink, and photo gallery.
            </li>
            <li>
                <strong>Distance and Currency:</strong> Choose the distance
                unit and accommodation currency used for this Adventure.
            </li>
        </ol>

        <h3>Adding Trip Content</h3>

        <p>
            After creating the Adventure, add its itinerary stops, places
            of interest, venues, photos and updates using the corresponding
            sections in Noiesmo Adventure Manager. Make sure each item is associated
            with the correct Adventure.
        </p>

        <h3>Publishing</h3>

        <p>
            Save the Adventure as a draft while preparing it. Publish it
            when its details are ready. You can continue updating the
            Adventure as your plans develop.
        </p>

    </div>
    <?php
}
add_action('admin_notices', 'aussie_lap_adventure_admin_instructions');
