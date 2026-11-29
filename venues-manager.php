<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Trip Manager - Food & Drink Venues
 *
 * Provides an administration area for food and drink venues
 * associated with a trip.
 */

/**
 * Register the venue post type.
 */
add_action('init', function () {

    register_post_type('lap_venue', array(
        'labels' => array(
            'name'               => 'Food & Drink Venues',
            'singular_name'      => 'Venue',
            'add_new'            => 'Add Venue',
            'add_new_item'       => 'Add New Venue',
            'edit_item'          => 'Edit Venue',
            'new_item'           => 'New Venue',
            'view_item'          => 'View Venue',
            'search_items'       => 'Search Venues',
            'not_found'          => 'No venues found',
            'not_found_in_trash' => 'No venues found in Trash',
            'all_items'          => 'Food & Drink Venues',
            'menu_name'          => 'Food & Drink Venues'
        ),

        'public'       => false,
        'show_ui'      => true,
        'show_in_menu' => 'aussie-lap-manager',
        'show_in_rest' => true,

        'supports' => array(
            'title',
            'editor',
            'excerpt',
            'thumbnail'
        ),

        'menu_icon' => 'dashicons-store'
    ));

});


/**
 * Add venue information meta box.
 */
add_action('add_meta_boxes', function () {

    add_meta_box(
        'aussie_lap_venue_details',
        'Venue Details',
        'aussie_lap_venue_details_callback',
        'lap_venue',
        'normal',
        'high'
    );

});

/**
 * Add Adventure Assignment to the Venue editor.
 */
add_action('add_meta_boxes', function () {

    add_meta_box(
        'aussie_lap_venue_adventure',
        'Adventure Assignment',
        'aussie_lap_venue_adventure_html',
        'lap_venue',
        'side',
        'high'
    );

});


/**
 * Display the Adventure Assignment selector.
 */
function aussie_lap_venue_adventure_html($post) {

    wp_nonce_field(
        'aussie_lap_save_venue_adventure',
        'aussie_lap_venue_adventure_nonce'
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
        <label for="lap_venue_adventure_id">
            <strong>Belongs to Adventure</strong>
        </label>
    </p>

    <select name="lap_venue_adventure_id" id="lap_venue_adventure_id"
        required style="width:100%;">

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
            Create an Adventure before adding venues.
        </p>
    <?php else : ?>
        <p class="description">
            Select which Adventure this venue belongs to.
        </p>
    <?php endif; ?>

    <?php
}


/**
 * Save the Adventure Assignment for a venue.
 */
function aussie_lap_save_venue_adventure($post_id) {

    if (!isset($_POST['aussie_lap_venue_adventure_nonce'])) {
        return;
    }

    if (!wp_verify_nonce(
        sanitize_text_field(wp_unslash($_POST['aussie_lap_venue_adventure_nonce'])),
        'aussie_lap_save_venue_adventure'
    )) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (wp_is_post_revision($post_id)) {
        return;
    }

    if (get_post_type($post_id) !== 'lap_venue') {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $adventure_id = isset($_POST['lap_venue_adventure_id'])
        ? absint($_POST['lap_venue_adventure_id'])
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
add_action('save_post_lap_venue', 'aussie_lap_save_venue_adventure');


/**
 * Display venue information fields.
 */
function aussie_lap_venue_details_callback($post) {

    $adventure_id = absint(
        get_post_meta($post->ID, '_lap_adventure_id', true)
    );

    $trip_details = function_exists('aussie_lap_get_trip_details')
        ? aussie_lap_get_trip_details($adventure_id)
        : array();

    $distance_unit = isset($trip_details['distance_unit'])
        && in_array($trip_details['distance_unit'], array('km', 'mi'), true)
        ? $trip_details['distance_unit']
        : 'km';

    wp_nonce_field(
        'aussie_lap_save_venue',
        'aussie_lap_venue_nonce'
    );

    $fields = array(
        'stop_id'   => get_post_meta($post->ID, '_lap_venue_stop_id', true),
        'type'      => get_post_meta($post->ID, '_lap_venue_type', true),
        'address'   => get_post_meta($post->ID, '_lap_venue_address', true),
        'phone'     => get_post_meta($post->ID, '_lap_venue_phone', true),
        'website'   => get_post_meta($post->ID, '_lap_venue_website', true),
        'google'    => get_post_meta($post->ID, '_lap_venue_google_link', true),
        'latitude'  => get_post_meta($post->ID, '_lap_venue_latitude', true),
        'longitude' => get_post_meta($post->ID, '_lap_venue_longitude', true),
        'food'      => get_post_meta($post->ID, '_lap_venue_food', true),
        'distance'  => get_post_meta($post->ID, '_lap_venue_distance', true)
    );

	$stops = get_posts(array(
	    'post_type'      => 'lap_stop',
	    'post_status'    => array('publish', 'draft', 'private'),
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
    ?>

    <style>
        .lap-venue-field {
            margin-bottom: 18px;
        }

        .lap-venue-field label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .lap-venue-field input,
        .lap-venue-field select,
        .lap-venue-field textarea {
            width: 100%;
            max-width: 650px;
        }

        .lap-venue-field .description {
            color: #666;
            margin-top: 5px;
        }

        .lap-venue-coordinates {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .lap-venue-coordinates > div {
            flex: 1;
            min-width: 180px;
        }
    </style>

    <div class="lap-venue-field">

        <label for="lap_venue_stop_id">
            Associated Itinerary Stop
        </label>

        <select name="lap_venue_stop_id" id="lap_venue_stop_id">

            <option value="">Select an itinerary day</option>

            <?php foreach ($stops as $stop):

                $day = get_post_meta(
                    $stop->ID,
                    '_lap_day_number',
                    true
                );

                $destination = get_post_meta(
                    $stop->ID,
                    '_lap_destination',
                    true
                );

                $label = 'Day ' . $day . ' – ' . $destination;

            ?>

                <option
                    value="<?php echo esc_attr($stop->ID); ?>"
                    <?php selected($fields['stop_id'], $stop->ID); ?>
                >
                    <?php echo esc_html($label); ?>
                </option>

            <?php endforeach; ?>

        </select>

        <p class="description">
            Select the itinerary day associated with this venue.
        </p>

    </div>


    <div class="lap-venue-field">

        <label for="lap_venue_type">
            Venue Type
        </label>

        <select name="lap_venue_type" id="lap_venue_type">

            <?php
            $types = array(
                'Country Pub',
                'Historic Pub',
                'Outback Pub',
                'Roadhouse',
                'Restaurant',
                'Brewery',
                'Hotel Bistro',
                'Other'
            );

            ?>

            <option value="">Select venue type</option>

            <?php foreach ($types as $type): ?>

                <option
                    value="<?php echo esc_attr($type); ?>"
                    <?php selected($fields['type'], $type); ?>
                >
                    <?php echo esc_html($type); ?>
                </option>

            <?php endforeach; ?>

        </select>

    </div>


    <div class="lap-venue-field">

        <label for="lap_venue_address">
            Address / Location
        </label>

        <input
            type="text"
            id="lap_venue_address"
            name="lap_venue_address"
            value="<?php echo esc_attr($fields['address']); ?>"
        >

    </div>


    <div class="lap-venue-field">

        <label for="lap_venue_phone">
            Telephone
        </label>

        <input
            type="text"
            id="lap_venue_phone"
            name="lap_venue_phone"
            value="<?php echo esc_attr($fields['phone']); ?>"
        >

    </div>


    <div class="lap-venue-field">

        <label for="lap_venue_website">
            Official Website
        </label>

        <input
            type="url"
            id="lap_venue_website"
            name="lap_venue_website"
            value="<?php echo esc_attr($fields['website']); ?>"
            placeholder="https://"
        >

    </div>


    <div class="lap-venue-field">

        <label for="lap_venue_google_link">
            Google Maps Directions Link
        </label>

        <input
            type="url"
            id="lap_venue_google_link"
            name="lap_venue_google_link"
            value="<?php echo esc_attr($fields['google']); ?>"
            placeholder="https://maps.app.goo.gl/"
        >

    </div>


    <div class="lap-venue-field">

        <label>
            Map Coordinates
        </label>

        <div class="lap-venue-coordinates">

            <div>
                <label for="lap_venue_latitude">Latitude</label>

                <input
                    type="text"
                    id="lap_venue_latitude"
                    name="lap_venue_latitude"
                    value="<?php echo esc_attr($fields['latitude']); ?>"
                >
            </div>

            <div>
                <label for="lap_venue_longitude">Longitude</label>

                <input
                    type="text"
                    id="lap_venue_longitude"
                    name="lap_venue_longitude"
                    value="<?php echo esc_attr($fields['longitude']); ?>"
                >
            </div>

        </div>

        <p class="description">
            Required for displaying this venue on the interactive map.
        </p>

    </div>


    <div class="lap-venue-field">

        <label for="lap_venue_food">
            Food & Dining Information
        </label>

        <textarea
            id="lap_venue_food"
            name="lap_venue_food"
            rows="4"
        ><?php echo esc_textarea($fields['food']); ?></textarea>

        <p class="description">
            For example: meals available, opening hours or dining recommendations.
        </p>

    </div>


    <div class="lap-venue-field">

        <label for="lap_venue_distance">
            Distance from Overnight Accommodation (<?php echo esc_html($distance_unit); ?>)
        </label>

        <input
            type="number"
            min="0"
            step="0.1"
            id="lap_venue_distance"
            name="lap_venue_distance"
            value="<?php echo esc_attr($fields['distance']); ?>"
        >

    </div>

    <?php
}


/**
 * Save venue information.
 */
add_action('save_post_lap_venue', function ($post_id) {

    if (
        !isset($_POST['aussie_lap_venue_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(
                wp_unslash($_POST['aussie_lap_venue_nonce'])
            ),
            'aussie_lap_save_venue'
        )
    ) {
        return;
    }

    if (
        defined('DOING_AUTOSAVE') &&
        DOING_AUTOSAVE
    ) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $stop_id = isset($_POST['lap_venue_stop_id'])
        ? absint($_POST['lap_venue_stop_id'])
        : 0;

    if (
        $stop_id &&
        !aussie_lap_stop_belongs_to_adventure(
            $stop_id,
            get_post_meta($post_id, '_lap_adventure_id', true)
        )
    ) {
        $stop_id = 0;
    }

    update_post_meta(
        $post_id,
        '_lap_venue_stop_id',
        $stop_id
    );


    $text_fields = array(
        'type'    => '_lap_venue_type',
        'address' => '_lap_venue_address',
        'phone'   => '_lap_venue_phone',
        'food'    => '_lap_venue_food',
        'distance'=> '_lap_venue_distance'
    );

    foreach ($text_fields as $field => $meta_key) {

        if (!isset($_POST['lap_venue_' . $field])) {
            continue;
        }

        $value = sanitize_text_field(
            wp_unslash($_POST['lap_venue_' . $field])
        );

        if ($field === 'food') {
            $value = sanitize_textarea_field(
                wp_unslash($_POST['lap_venue_' . $field])
            );
        }

        if ($field === 'distance') {
            $value = is_numeric($value)
                ? (string) max(0, (float) $value)
                : '';
        }

        update_post_meta(
            $post_id,
            $meta_key,
            $value
        );
    }


    $url_fields = array(
        'website' => '_lap_venue_website',
        'google'  => '_lap_venue_google_link'
    );

    foreach ($url_fields as $field => $meta_key) {

        $value = isset($_POST['lap_venue_' . $field])
            ? esc_url_raw(
                wp_unslash($_POST['lap_venue_' . $field])
            )
            : '';

        update_post_meta(
            $post_id,
            $meta_key,
            $value
        );
    }


    $coordinate_fields = array(
        'latitude'  => '_lap_venue_latitude',
        'longitude' => '_lap_venue_longitude'
    );

    foreach ($coordinate_fields as $field => $meta_key) {

        $value = isset($_POST['lap_venue_' . $field])
            ? trim(
                sanitize_text_field(
                    wp_unslash($_POST['lap_venue_' . $field])
                )
            )
            : '';

        if ($value !== '' && !is_numeric($value)) {
            $value = '';
        }

        update_post_meta(
            $post_id,
            $meta_key,
            $value
        );
    }

});


/**
 * Add a helpful note to the featured image box.
 */
add_filter(
    'admin_post_thumbnail_html',
    function ($content, $post_id) {

        if (get_post_type($post_id) !== 'lap_venue') {
            return $content;
        }

        $content .= '<p class="description">
            Add a photograph of this pub or roadhouse.
            This photograph will appear on the public venue card.
        </p>';

        return $content;

    },
    10,
    2
);
/**
 * Display instructions on the All Venues admin screen.
 */
function aussie_lap_venue_admin_instructions() {

    $screen = get_current_screen();

    if (
        !$screen ||
        $screen->id !== 'edit-lap_venue'
    ) {
        return;
    }

    $add_url = admin_url('post-new.php?post_type=lap_venue');
    ?>

    <div class="notice notice-info" style="padding:12px 15px;">

        <h2>Managing Food &amp; Drink Venues</h2>

        <p>
            Use this screen to manage restaurants, cafes, pubs, roadhouses
            and other food and drink venues associated with your trip.
        </p>

        <p>
            <a href="<?php echo esc_url($add_url); ?>"
                class="button button-primary">
                Add New Venue
            </a>
        </p>

        <h3>Adding a Venue</h3>

        <ol>
            <li>
                Enter the venue name as the title, for example
                <strong>Birdsville Hotel</strong>.
            </li>
            <li>
                Add a description in the main content editor.
            </li>
            <li>
                Select the associated <strong>Itinerary Stop</strong>
                to link the venue to a trip day.
            </li>
            <li>
                Select the appropriate <strong>Venue Type</strong>,
                such as Restaurant, Cafe, Country Pub or Roadhouse.
            </li>
            <li>
                Enter the venue's <strong>Address / Location</strong>
                and <strong>Telephone</strong>.
            </li>
            <li>
                Add the venue's <strong>Official Website</strong>,
                if available.
            </li>
            <li>
                Add a <strong>Google Maps Directions Link</strong>
                to help visitors find the venue.
            </li>
        </ol>

        <h3>Map Coordinates</h3>

        <p>
            Enter the venue's <strong>Latitude</strong> and
            <strong>Longitude</strong> to display it on the
            interactive Food &amp; Drink Venues map.
        </p>

        <p>
            Both coordinates are required for the map marker.
        </p>

        <h3>Food & Dining Information</h3>

        <p>
            Include useful information such as meals available,
            opening hours, dining options or recommendations.
        </p>

        <h3>Featured Photograph</h3>

        <p>
            Add a featured image showing the venue.
            This photograph will appear on its public venue card.
        </p>

        <h3>Saving and Publishing</h3>

        <p>
            Save the venue as a <strong>Draft</strong> while
            preparing its details. Select <strong>Publish</strong>
            when the information is complete and ready for visitors.
        </p>

    </div>

    <?php
}
add_action('admin_notices', 'aussie_lap_venue_admin_instructions');
