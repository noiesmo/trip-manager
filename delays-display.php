<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register private Trip Delays content type.
 */
function aussie_lap_register_delay_post_type() {

    register_post_type('lap_delay', array(
        'labels' => array(
            'name'          => 'Trip Delays',
            'singular_name' => 'Trip Delay',
            'add_new_item'  => 'Add Trip Delay',
            'edit_item'     => 'Edit Trip Delay',
            'menu_name'     => 'Trip Delays',
        ),
        'public'             => false,
        'publicly_queryable' => false,
        'show_ui'            => true,
        'show_in_menu'       => 'aussie-lap-manager',
        'show_in_rest'       => false,
        'supports'           => array('title'),
        'has_archive'        => false,
        'rewrite'            => false,
        'capability_type'    => array('lap_delay', 'lap_delays'),
        'map_meta_cap'       => true,
    ));

    $admin_role = get_role('administrator');

    if ($admin_role) {
        $caps = array(
            'edit_lap_delay',
            'read_lap_delay',
            'delete_lap_delay',
            'edit_lap_delays',
            'edit_others_lap_delays',
            'publish_lap_delays',
            'read_private_lap_delays',
            'delete_lap_delays',
            'delete_private_lap_delays',
            'delete_published_lap_delays',
            'delete_others_lap_delays',
            'edit_private_lap_delays',
            'edit_published_lap_delays',
        );

        foreach ($caps as $cap) {
            $admin_role->add_cap($cap);
        }
    }
}
add_action('init', 'aussie_lap_register_delay_post_type');

/**
 * Remove Noiesmo Adventure Manager custom Administrator capabilities on deactivation.
 */
function aussie_lap_remove_custom_role_capabilities() {

    $admin_role = get_role('administrator');

    if (!$admin_role) {
        return;
    }

    $capability_groups = array(
        'delay'  => 'delays',
        'photo'  => 'photos',
        'update' => 'updates',
    );

    foreach ($capability_groups as $singular => $plural) {

        $caps = array(
            'edit_lap_' . $singular,
            'read_lap_' . $singular,
            'delete_lap_' . $singular,
            'edit_lap_' . $plural,
            'edit_others_lap_' . $plural,
            'publish_lap_' . $plural,
            'read_private_lap_' . $plural,
            'delete_lap_' . $plural,
            'delete_private_lap_' . $plural,
            'delete_published_lap_' . $plural,
            'delete_others_lap_' . $plural,
            'edit_private_lap_' . $plural,
            'edit_published_lap_' . $plural,
        );

        foreach ($caps as $cap) {
            $admin_role->remove_cap($cap);
        }
    }
}

register_deactivation_hook(
    dirname(__FILE__) . '/trip-manager.php',
    'aussie_lap_remove_custom_role_capabilities'
);



/**
 * Add Trip Delay details box.
 */
function aussie_lap_delay_add_meta_box() {

    add_meta_box(
        'aussie_lap_delay_details',
        'Trip Delay Details',
        'aussie_lap_delay_details_html',
        'lap_delay',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes_lap_delay', 'aussie_lap_delay_add_meta_box');


/**
 * Display Trip Delay fields.
 */
function aussie_lap_delay_details_html($post) {

    wp_nonce_field(
        'aussie_lap_save_delay',
        'aussie_lap_delay_nonce'
    );

    $day = get_post_meta($post->ID, '_lap_delay_day', true);
    $date = get_post_meta($post->ID, '_lap_delay_date', true);
    $location = get_post_meta($post->ID, '_lap_delay_location', true);
    $reason = get_post_meta($post->ID, '_lap_delay_reason', true);
    $details = get_post_meta($post->ID, '_lap_delay_details', true);
    ?>

    <table class="form-table">

        <tr>
            <th>
                <label for="lap_delay_day">Trip Day</label>
            </th>
            <td>
                <input type="number"
                    name="lap_delay_day"
                    id="lap_delay_day"
                    min="1"
                    step="1"
                    value="<?php echo esc_attr($day); ?>"
                    class="lap-admin-day-number">

                <p class="description">
                    Enter the affected trip day number.
                </p>
            </td>
        </tr>

        <tr>
            <th>
                <label for="lap_delay_date">Date</label>
            </th>
            <td>
                <input type="date"
                    name="lap_delay_date"
                    id="lap_delay_date"
                    value="<?php echo esc_attr($date); ?>">
            </td>
        </tr>

        <tr>
            <th>
                <label for="lap_delay_location">Location</label>
            </th>
            <td>
                <input type="text"
                    class="regular-text"
                    name="lap_delay_location"
                    id="lap_delay_location"
                    value="<?php echo esc_attr($location); ?>">

                <p class="description">
                    Enter the actual location where the delay occurred.
                    This can be somewhere between planned destinations.
                </p>
            </td>
        </tr>

        <tr>
            <th>
                <label for="lap_delay_reason">Reason for Delay</label>
            </th>
            <td>
                <input type="text"
                    class="regular-text"
                    name="lap_delay_reason"
                    id="lap_delay_reason"
                    value="<?php echo esc_attr($reason); ?>">

                <p class="description">
                    For example: Weather, Mechanical, Road Closure,
                    Personal or Accommodation.
                </p>
            </td>
        </tr>

        <tr>
            <th>
                <label for="lap_delay_details">Additional Details</label>
            </th>
            <td>
                <textarea
                    name="lap_delay_details"
                    id="lap_delay_details"
                    rows="5"
                    class="large-text"><?php echo esc_textarea($details); ?></textarea>
            </td>
        </tr>

    </table>

    <p class="description">
        Save as Draft while preparing a delay entry.
        Publish when ready for visitors to see it.
    </p>

    <?php
}


/**
 * Save Trip Delay details.
 */
function aussie_lap_delay_save_details($post_id) {

    if (
        !isset($_POST['aussie_lap_delay_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(
                wp_unslash($_POST['aussie_lap_delay_nonce'])
            ),
            'aussie_lap_save_delay'
        )
    ) {
        return;
    }

    if (
        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||
        wp_is_post_revision($post_id) ||
        get_post_type($post_id) !== 'lap_delay'
    ) {
        return;
    }

    if (!current_user_can('manage_options')) {
        return;
    }

    $text_fields = array(
        'location' => 'lap_delay_location',
        'reason'   => 'lap_delay_reason',
        'details'  => 'lap_delay_details',
    );

    foreach ($text_fields as $meta_key => $field) {

        if (isset($_POST[$field])) {

            $value = sanitize_textarea_field(
                wp_unslash($_POST[$field])
            );

            update_post_meta(
                $post_id,
                '_lap_delay_' . $meta_key,
                $value
            );
        }
    }

    if (isset($_POST['lap_delay_day'])) {

        update_post_meta(
            $post_id,
            '_lap_delay_day',
            absint($_POST['lap_delay_day'])
        );
    }

    if (isset($_POST['lap_delay_date'])) {

        $date = sanitize_text_field(
            wp_unslash($_POST['lap_delay_date'])
        );

        if ($date === '') {

            update_post_meta($post_id, '_lap_delay_date', '');

        } elseif (
            preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
        ) {

            $parsed = DateTime::createFromFormat('!Y-m-d', $date);

            if ($parsed && $parsed->format('Y-m-d') === $date) {
                update_post_meta(
                    $post_id,
                    '_lap_delay_date',
                    $date
                );
            }
        }
    }
}
add_action('save_post_lap_delay', 'aussie_lap_delay_save_details');


/**
 * Display published delays for a particular trip day.
 */
function aussie_lap_render_delays_for_day($day) {

    if ($day === '' || $day === null) {
        return;
    }

    $delays = get_posts(array(
        'post_type'      => 'lap_delay',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_key'       => '_lap_delay_day',
        'meta_value'     => (string) $day,
    ));

    if (!$delays) {
        return;
    }

    // Sort multiple delays on the same day by date.
    usort($delays, function ($a, $b) {

        $date_a = get_post_meta(
            $a->ID,
            '_lap_delay_date',
            true
        );

        $date_b = get_post_meta(
            $b->ID,
            '_lap_delay_date',
            true
        );

        return strcmp($date_a, $date_b);
    });

    foreach ($delays as $delay) {

        $date = get_post_meta(
            $delay->ID,
            '_lap_delay_date',
            true
        );

        $location = get_post_meta(
            $delay->ID,
            '_lap_delay_location',
            true
        );

        $reason = get_post_meta(
            $delay->ID,
            '_lap_delay_reason',
            true
        );

        $details = get_post_meta(
            $delay->ID,
            '_lap_delay_details',
            true
        );
        ?>

        <article class="lap-trip-delay">

            <div class="lap-trip-delay-header">
                <span class="lap-trip-delay-label">
                    TRIP DELAY
                </span>

                <h3>
                    <?php echo esc_html(get_the_title($delay)); ?>
                </h3>

                <?php if ($date) : ?>
                    <span>
                        <?php
                        echo esc_html(
                            date_i18n('l, j F Y', strtotime($date))
                        );
                        ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="lap-trip-delay-body">

                <?php if ($location) : ?>
                    <p>
                        <strong>Location:</strong>
                        <?php echo esc_html($location); ?>
                    </p>
                <?php endif; ?>

                <?php if ($reason) : ?>
                    <p>
                        <strong>Reason:</strong>
                        <?php echo esc_html($reason); ?>
                    </p>
                <?php endif; ?>

                <?php if ($details) : ?>
                    <div class="lap-trip-delay-details">
                        <?php echo wp_kses_post(wpautop(esc_html($details))); ?>
                    </div>
                <?php endif; ?>

            </div>

        </article>

        <?php
    }
}
