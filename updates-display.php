<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register the private Trip Updates content type.
 */
function aussie_lap_register_update_post_type() {

    register_post_type('lap_update', array(
    'labels' => array(
        'name'          => 'Trip Updates',
        'singular_name' => 'Trip Update',
        'add_new_item'  => 'Add Trip Update',
        'add_new'       => 'Add Trip Update',
        'edit_item'     => 'Edit Trip Update',
        'menu_name'     => 'Trip Updates',
    ),
        'public'             => false,
        'publicly_queryable' => false,
        'show_ui'            => true,
        'show_in_menu'       => 'aussie-lap-manager',
        'show_in_rest'       => false,
        'supports'           => array('title', 'editor'),
        'has_archive'        => false,
        'rewrite'            => false,
        'capability_type'    => array('lap_update', 'lap_updates'),
        'map_meta_cap'       => true,
    ));

    $admin_role = get_role('administrator');

    if ($admin_role) {
        $caps = array(
            'edit_lap_update',
            'read_lap_update',
            'delete_lap_update',
            'edit_lap_updates',
            'edit_others_lap_updates',
            'publish_lap_updates',
            'read_private_lap_updates',
            'delete_lap_updates',
            'delete_private_lap_updates',
            'delete_published_lap_updates',
            'delete_others_lap_updates',
            'edit_private_lap_updates',
            'edit_published_lap_updates',
        );

        foreach ($caps as $cap) {
            $admin_role->add_cap($cap);
        }
    }
}
add_action('init', 'aussie_lap_register_update_post_type');


/**
 * Add the daily travel details box.
 */
function aussie_lap_update_add_meta_box() {
    add_meta_box(
        'aussie_lap_update_details',
        'Daily Travel Details',
        'aussie_lap_update_details_html',
        'lap_update',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes_lap_update', 'aussie_lap_update_add_meta_box');
/**
 * Add Adventure Assignment to the Trip Update editor.
 */
function aussie_lap_update_add_adventure_metabox() {

    add_meta_box(
        'aussie_lap_update_adventure',
        'Adventure Assignment',
        'aussie_lap_update_adventure_html',
        'lap_update',
        'side',
        'high'
    );
}
add_action('add_meta_boxes_lap_update', 'aussie_lap_update_add_adventure_metabox');


/**
 * Display the Adventure Assignment selector.
 */
function aussie_lap_update_adventure_html($post) {

    wp_nonce_field(
        'aussie_lap_save_update_adventure',
        'aussie_lap_update_adventure_nonce'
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
        <label for="lap_update_adventure_id">
            <strong>Belongs to Adventure</strong>
        </label>
    </p>

    <select name="lap_update_adventure_id" id="lap_update_adventure_id"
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
            Create an Adventure before adding trip updates.
        </p>
    <?php else : ?>
        <p class="description">
            Select which Adventure this update belongs to.
        </p>
    <?php endif; ?>

    <?php
}


/**
 * Save the Adventure Assignment for a Trip Update.
 */
function aussie_lap_save_update_adventure($post_id) {

    if (!isset($_POST['aussie_lap_update_adventure_nonce'])) {
        return;
    }

    if (!wp_verify_nonce(
        sanitize_text_field(wp_unslash($_POST['aussie_lap_update_adventure_nonce'])),
        'aussie_lap_save_update_adventure'
    )) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (wp_is_post_revision($post_id)) {
        return;
    }

    if (get_post_type($post_id) !== 'lap_update') {
        return;
    }

    if (!current_user_can('manage_options')) {
        return;
    }

    $adventure_id = isset($_POST['lap_update_adventure_id'])
        ? absint($_POST['lap_update_adventure_id'])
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
add_action('save_post_lap_update', 'aussie_lap_save_update_adventure');

/**
 * Display the daily travel fields.
 */
function aussie_lap_update_details_html($post) {

    wp_nonce_field('aussie_lap_save_update', 'aussie_lap_update_nonce');

    $adventure_id = absint(
        get_post_meta($post->ID, '_lap_adventure_id', true)
    );

    $fields = array(
        'day'           => get_post_meta($post->ID, '_lap_update_day', true),
        'date'          => get_post_meta($post->ID, '_lap_update_date', true),
        'stop'          => absint(get_post_meta($post->ID, '_lap_update_stop_id', true)),
        'start'         => get_post_meta($post->ID, '_lap_update_start', true),
        'finish'        => get_post_meta($post->ID, '_lap_update_finish', true),
        'distance'      => get_post_meta($post->ID, '_lap_update_distance', true),
        'highlights'    => get_post_meta($post->ID, '_lap_update_highlights', true),
        'accommodation' => get_post_meta($post->ID, '_lap_update_accommodation', true),
    );

    $stops = array();

    if ($adventure_id) {
        $stops = get_posts(array(
            'post_type'      => 'lap_stop',
            'post_status'    => array('publish', 'draft', 'private'),
            'posts_per_page' => -1,
            'orderby'        => 'ID',
            'order'          => 'ASC',
            'meta_query'     => array(
                array(
                    'key'     => '_lap_adventure_id',
                    'value'   => $adventure_id,
                    'compare' => '=',
                ),
            ),
        ));
    }

    ?>

    <table class="form-table">
        <tr>
            <th><label for="lap_update_day">Trip Day</label></th>
            <td>
                <input type="number" min="1" step="1"
                    name="lap_update_day" id="lap_update_day"
                    value="<?php echo esc_attr($fields['day']); ?>"
                    style="width:120px;">
                <p class="description">For example, 1 for Day 01.</p>
            </td>
        </tr>

        <tr>
            <th><label for="lap_update_date">Date</label></th>
            <td>
                <input type="date"
                    name="lap_update_date" id="lap_update_date"
                    value="<?php echo esc_attr($fields['date']); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_update_stop">Itinerary Stop</label></th>
            <td>
                <select name="lap_update_stop" id="lap_update_stop"
                    style="width:100%;max-width:400px;">
                    <option value="">— Select an itinerary stop —</option>
                    <?php foreach ($stops as $stop) : ?>
                        <option value="<?php echo esc_attr($stop->ID); ?>"
                            <?php selected($fields['stop'], $stop->ID); ?>>
                            <?php echo esc_html($stop->post_title); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>

        <tr>
            <th><label for="lap_update_start">Starting Location</label></th>
            <td>
                <input type="text" class="regular-text"
                    name="lap_update_start" id="lap_update_start"
                    value="<?php echo esc_attr($fields['start']); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_update_finish">Finishing Location</label></th>
            <td>
                <input type="text" class="regular-text"
                    name="lap_update_finish" id="lap_update_finish"
                    value="<?php echo esc_attr($fields['finish']); ?>">
            </td>
        </tr>

        <tr>
            <th><label for="lap_update_distance">Actual Distance (<?php echo esc_html($distance_unit); ?>)</label></th>
            <td>
                <input type="number" min="0" step="0.1"
                    name="lap_update_distance" id="lap_update_distance"
                    value="<?php echo esc_attr($fields['distance']); ?>"
                    style="width:120px;">
                <p class="description">
                    Enter the actual distance travelled in <?php echo esc_html($distance_unit); ?>, not the planned distance.
                </p>
            </td>
        </tr>

        <tr>
            <th><label for="lap_update_highlights">Highlights</label></th>
            <td>
                <textarea name="lap_update_highlights"
                    id="lap_update_highlights" rows="5"
                    class="large-text"><?php echo esc_textarea($fields['highlights']); ?></textarea>
            </td>
        </tr>

        <tr>
            <th><label for="lap_update_accommodation">Accommodation</label></th>
            <td>
                <textarea name="lap_update_accommodation"
                    id="lap_update_accommodation" rows="3"
                    class="large-text"><?php echo esc_textarea($fields['accommodation']); ?></textarea>
            </td>
        </tr>
    </table>

    <p class="description">
        Use the main editor above for the Trip Report. Save as Draft while
        preparing an update, and Publish when you are ready for visitors to see it.
    </p>

    <?php
}


/**
 * Save daily travel details.
 */
function aussie_lap_update_save_details($post_id) {

    if (
        !isset($_POST['aussie_lap_update_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['aussie_lap_update_nonce'])),
            'aussie_lap_save_update'
        )
    ) {
        return;
    }

    if (
        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||
        wp_is_post_revision($post_id) ||
        get_post_type($post_id) !== 'lap_update'
    ) {
        return;
    }

    if (!current_user_can('manage_options')) {
        return;
    }

    $text_fields = array(
        'start'         => 'lap_update_start',
        'finish'        => 'lap_update_finish',
        'highlights'    => 'lap_update_highlights',
        'accommodation' => 'lap_update_accommodation',
    );

    foreach ($text_fields as $meta_key => $field) {
        if (isset($_POST[$field])) {
            $value = sanitize_textarea_field(wp_unslash($_POST[$field]));
            update_post_meta($post_id, '_lap_update_' . $meta_key, $value);
        }
    }

    if (isset($_POST['lap_update_day'])) {
        update_post_meta(
            $post_id,
            '_lap_update_day',
            absint($_POST['lap_update_day'])
        );
    }

    if (isset($_POST['lap_update_date'])) {
        $date = sanitize_text_field(wp_unslash($_POST['lap_update_date']));

        if ($date === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            update_post_meta($post_id, '_lap_update_date', $date);
        }
    }

    if (isset($_POST['lap_update_distance']) && is_scalar($_POST['lap_update_distance'])) {
        $distance_input = sanitize_text_field(wp_unslash($_POST['lap_update_distance']));
        $distance = is_numeric($distance_input)
            ? max(0, (float) $distance_input)
            : 0;

        update_post_meta($post_id, '_lap_update_distance', $distance);
    }

    if (isset($_POST['lap_update_stop'])) {
        $stop_id = absint($_POST['lap_update_stop']);

    if (
        $stop_id &&
        aussie_lap_stop_belongs_to_adventure(
            $stop_id,
            get_post_meta($post_id, '_lap_adventure_id', true)
        )
      ) {
          update_post_meta($post_id, '_lap_update_stop_id', $stop_id);
      } else {
          delete_post_meta($post_id, '_lap_update_stop_id');
      }
    }
}
add_action('save_post_lap_update', 'aussie_lap_update_save_details');

/**
 * Facebook sharing panel for individual Trip Updates.
 *
 * Stage 1 only:
 * Stores sharing preferences and message drafts.
 * Does not connect to Facebook or publish anything.
 */
function aussie_lap_facebook_add_meta_box() {

    add_meta_box(
        'aussie_lap_facebook_sharing',
        'Facebook Sharing',
        'aussie_lap_facebook_sharing_html',
        'lap_update',
        'normal',
        'default'
    );
}
add_action('add_meta_boxes_lap_update', 'aussie_lap_facebook_add_meta_box');


/**
 * Display Facebook sharing settings.
 */
function aussie_lap_facebook_sharing_html($post) {

    wp_nonce_field(
        'aussie_lap_save_facebook',
        'aussie_lap_facebook_nonce'
    );

    $share_enabled = get_post_meta(
        $post->ID,
        '_lap_update_fb_share_enabled',
        true
    );

    $saved_message = get_post_meta(
        $post->ID,
        '_lap_update_fb_message',
        true
    );

    $day = get_post_meta(
        $post->ID,
        '_lap_update_day',
        true
    );

    $title = get_the_title($post->ID);

    $finish = get_post_meta(
       $post->ID,
       '_lap_update_finish',
       true
    );

   $adventure_id = absint(
       get_post_meta($post->ID, '_lap_adventure_id', true)
    );

   $trip_details = function_exists('aussie_lap_get_trip_details')
    ? aussie_lap_get_trip_details($adventure_id)
    : array();

    $trip_title = $trip_details['trip_title'] ?? 'My Adventure';
    $activity_singular = $trip_details['activity_singular'] ?? 'travel day';

    $trip_website_url = !empty($trip_details['trip_website_url'])
        ? untrailingslashit($trip_details['trip_website_url'])
        : untrailingslashit(home_url());

    $trip_updates_page_id = !empty($trip_details['trip_updates_page_id'])
        ? absint($trip_details['trip_updates_page_id'])
        : 0;

    $trip_updates_page_url = (
        $trip_updates_page_id &&
        get_post_status($trip_updates_page_id) === 'publish'
    )
        ? get_permalink($trip_updates_page_id)
        : '';

    $trip_updates_url = $trip_updates_page_url
        ? $trip_updates_page_url
        : trailingslashit($trip_website_url) . 'trip-updates/';

    $heading = $day
        ? 'Day ' . $day . ' of my ' . $trip_title . '!'
        : 'Another update from my ' . $trip_title . '!';

    $customized_message = get_post_meta(
        $post->ID,
        '_lap_update_fb_message_customized',
        true
    );

    // Preserve older saved messages until the user chooses to reset them.
    $manually_edited = ($customized_message === '1') ||
        ($customized_message === '' && $saved_message !== '');

    $message = $manually_edited
        ? $saved_message
        : $heading . "\n\n" .
          ($title ?: 'A new trip update') .
          ($finish ? "\n\nToday's " . $activity_singular . " ended in " . $finish . "." : '') .
          "\n\nFollow my journey and read the latest updates:\n" .
          $trip_updates_url;

    ?>

    <p>
        <label>
    <input type="checkbox"
        id="lap_update_fb_share_enabled"
        name="lap_update_fb_share_enabled"
        value="1"
        <?php checked($share_enabled, '1'); ?>>

            <strong>Share this update on Facebook</strong>
        </label>
    </p>

    <p class="description">
        Tick this when you want to prepare this update for Facebook.
        Nothing will be published automatically.
    </p>
    <div id="lap-update-fb-status"
        style="margin:12px 0;padding:12px;background:#f0f6fc;
        border-left:4px solid #2271b1;">

        <strong>Facebook sharing status:</strong>

        <span id="lap-update-fb-status-text">
            <?php
            echo $share_enabled === '1'
                ? 'Ready for review — not published.'
                : 'Not selected.';
            ?>
        </span>

    </div>

    <hr>

    <p>
        <strong>Facebook message</strong>
    </p>

    <textarea
        name="lap_update_fb_message"
        id="lap_update_fb_message"
        rows="7"
        class="large-text"><?php echo esc_textarea($message); ?></textarea>

    <input type="hidden"
        name="lap_update_fb_message_customized"
        id="lap_update_fb_message_customized"
        value="<?php echo $manually_edited ? '1' : '0'; ?>">

    <p>
        <button type="button" class="button"
            id="lap-update-fb-reset">
            Reset to suggested message
        </button>
    </p>

    <p class="description">
        A suggested message is prepared using the trip day and update title.
        You can change it whenever you like.
    </p>

    <p>
        <strong>Website destination</strong>
    </p>

    <p>
        <a href="<?php echo esc_url($trip_updates_url); ?>"
           target="_blank" rel="noopener">
            <?php echo esc_html($trip_updates_url); ?>
        </a>
    </p>

    <hr>

    <p><strong>Facebook post preview</strong></p>

    <div id="lap-update-fb-preview"
        style="background:#f6f7f7;color:#1d2327;
        border:1px solid #c3c4c7;padding:15px;
        border-radius:5px;white-space:pre-wrap;
        min-height:100px;"><?php echo esc_html($message); ?></div>
    <script>
    (function () {

        const message = document.getElementById('lap_update_fb_message');
        const preview = document.getElementById('lap-update-fb-preview');
    const shareCheckbox = document.getElementById(
        'lap_update_fb_share_enabled'
    );

    const statusText = document.getElementById(
        'lap-update-fb-status-text'
    );

    function updateShareStatus() {

        statusText.textContent = shareCheckbox.checked
            ? 'Ready for review — not published.'
            : 'Not selected.';
    }

    shareCheckbox.addEventListener('change', updateShareStatus);
        const title = document.getElementById('title');
        const day = document.getElementById('lap_update_day');
        const finish = document.getElementById('lap_update_finish');

        const customized = document.getElementById(
            'lap_update_fb_message_customized'
        );

        let manuallyEdited = customized.value === '1';

        const tripTitle = <?php echo wp_json_encode($trip_title); ?>;
        const activitySingular = <?php echo wp_json_encode($activity_singular); ?>;
        const destination = <?php echo wp_json_encode($trip_updates_url); ?>;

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
            (finishValue ? '\n\nToday\'s ' + activitySingular + ' ended in ' + finishValue + '.' : '') +
            '\n\nFollow my journey and read the latest updates:\n' +
            destination;

            }

            preview.textContent = message.value;
        }

        message.addEventListener('input', function () {
            manuallyEdited = true;
            customized.value = '1';
            updateMessage();
        });

        document.getElementById('lap-update-fb-reset')
            .addEventListener('click', function () {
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

    })();
    </script>

    <?php
}


/**
 * Save Facebook sharing preferences.
 *
 * This only stores local WordPress data.
 * It cannot publish to Facebook.
 */
function aussie_lap_facebook_save_details($post_id) {
    if (
        !isset($_POST['aussie_lap_facebook_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(
                wp_unslash($_POST['aussie_lap_facebook_nonce'])
            ),
            'aussie_lap_save_facebook'
        )
    ) {
        return;
    }

    if (
        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||
        wp_is_post_revision($post_id) ||
        get_post_type($post_id) !== 'lap_update'
    ) {
        return;
    }

    if (!current_user_can('manage_options')) {
        return;
    }

    $share_enabled = isset($_POST['lap_update_fb_share_enabled'])
        ? '1'
        : '0';

    update_post_meta(
        $post_id,
        '_lap_update_fb_share_enabled',
        $share_enabled
    );

    if (isset($_POST['lap_update_fb_message'])) {

        $message = sanitize_textarea_field(
            wp_unslash($_POST['lap_update_fb_message'])
        );

        update_post_meta(
            $post_id,
            '_lap_update_fb_message',
            $message
        );
    $day = get_post_meta($post_id, '_lap_update_day', true);
    $title = get_the_title($post_id);
    $finish = get_post_meta($post_id, '_lap_update_finish', true);

    $adventure_id = absint(
        get_post_meta($post_id, '_lap_adventure_id', true)
    );

    $trip_details = function_exists('aussie_lap_get_trip_details')
    ? aussie_lap_get_trip_details($adventure_id)
    : array();
    $trip_title = $trip_details['trip_title'] ?? 'My Adventure';
    $activity_singular = $trip_details['activity_singular'] ?? 'travel day';

    $trip_website_url = !empty($trip_details['trip_website_url'])
        ? untrailingslashit($trip_details['trip_website_url'])
        : untrailingslashit(home_url());

    $trip_updates_page_id = !empty($trip_details['trip_updates_page_id'])
        ? absint($trip_details['trip_updates_page_id'])
        : 0;

    $trip_updates_page_url = (
        $trip_updates_page_id &&
        get_post_status($trip_updates_page_id) === 'publish'
    )
        ? get_permalink($trip_updates_page_id)
        : '';

    $trip_updates_url = $trip_updates_page_url
        ? $trip_updates_page_url
        : trailingslashit($trip_website_url) . 'trip-updates/';

    $heading = $day
        ? 'Day ' . $day . ' of my ' . $trip_title . '!'
        : 'Another update from my ' . $trip_title . '!';

    $suggested_message =
        $heading . "\n\n" .
        ($title ?: 'A new trip update') .
        ($finish ? "\n\nToday's " . $activity_singular . " ended in " . $finish . "." : '') .
        "\n\nFollow my journey and read the latest updates:\n" .
        $trip_updates_url;

    $normalised_message = str_replace(
        array("\r\n", "\r"),
        "\n",
        trim($message)
    );

    $normalised_suggestion = str_replace(
        array("\r\n", "\r"),
        "\n",
        trim($suggested_message)
    );

    $customized = (
        $normalised_message !== $normalised_suggestion
    ) ? '1' : '0';

    update_post_meta(
        $post_id,
        '_lap_update_fb_message_customized',
        $customized
    );

    }
}
    add_action(
        'save_post_lap_update',
        'aussie_lap_facebook_save_details'
    );

    /**
     * Public Trip Updates page.
     * Usage: [aussie_lap_updates]
     */
function aussie_lap_updates_shortcode($atts = array()) {

    $atts = shortcode_atts(
        array(
            'adventure' => '',
        ),
        $atts,
        'aussie_lap_updates'
    );

    $adventure_id = function_exists('aussie_lap_get_adventure_id')
        ? aussie_lap_get_adventure_id($atts['adventure'])
        : 0;

    if (!$adventure_id) {
        return '<p>Please select a valid Adventure for these Trip Updates.</p>';
    }

    $updates = get_posts(array(
        'post_type'      => 'lap_update',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_query'     => array(
            array(
                'key'     => '_lap_adventure_id',
                'value'   => $adventure_id,
                'compare' => '=',
            ),
        ),
    ));

    // Sort by actual trip date, newest first.
    usort($updates, function ($a, $b) {
        $date_a = get_post_meta($a->ID, '_lap_update_date', true);
        $date_b = get_post_meta($b->ID, '_lap_update_date', true);

        $date_a = $date_a ?: $a->post_date;
        $date_b = $date_b ?: $b->post_date;

        return strcmp($date_b, $date_a);
    });

    $trip_details = function_exists('aussie_lap_get_trip_details')
       ? aussie_lap_get_trip_details($adventure_id)
        : array();

    $distance_unit = isset($trip_details['distance_unit'])
        && in_array($trip_details['distance_unit'], array('km', 'mi'), true)
        ? $trip_details['distance_unit']
        : 'km';

    // Keep distance tracking enabled for existing configurations.
    $track_distance = !array_key_exists('track_distance', $trip_details)
        || !empty($trip_details['track_distance']);

    $total_distance = 0;

    foreach ($updates as $update) {
        $total_distance += (float) get_post_meta(
            $update->ID,
            '_lap_update_distance',
            true
        );
    }

    $latest = $updates ? $updates[0] : null;

    $current_day = $latest
        ? get_post_meta($latest->ID, '_lap_update_day', true)
        : '';

    $current_location = $latest
        ? get_post_meta($latest->ID, '_lap_update_finish', true)
        : '';

    ob_start();
    ?>

<style>
        .lap-review-meal {
            background: #f5f7f8;
            border: 1px solid #dcdcde;
            padding: 15px;
            margin: 12px 0;
            border-radius: 5px;
        }

        .lap-review-meal label {
            font-weight: 600;
        }

        .lap-meal-image-preview img {
            max-width: 250px;
            height: auto;
            display: block;
            margin: 10px 0;
            border-radius: 4px;
        }

        .lap-meal-remove {
            color: #b32d2e !important;
        }

</style>

<div class="lap-trip-updates">

    <section class="lap-trip-progress">
        <h2>Trip Progress</h2>

        <div class="lap-trip-progress-grid">
            <div>
                <strong>Current Trip Day</strong>
                <span><?php echo $current_day ? 'Day ' . esc_html($current_day) : 'Not started'; ?></span>
            </div>

            <div>
                <strong>Current Location</strong>
                <span><?php echo $current_location ? esc_html($current_location) : 'Awaiting departure'; ?></span>
            </div>

            <?php if ($track_distance) : ?>
                <div>
                    <strong>Total Distance</strong>
                    <span><?php echo esc_html(number_format($total_distance, 1)); ?> <?php echo esc_html($distance_unit); ?></span>
                </div>
            <?php endif; ?>

            <div>
                <strong>Published Updates</strong>
                <span><?php echo esc_html(count($updates)); ?></span>
            </div>
        </div>
    </section>

    <?php if (empty($updates)) : ?>

        <p>My trip hasn't started yet. Updates will appear here once I get underway.</p>

    <?php else : ?>

        <?php foreach ($updates as $update) :

            $day = get_post_meta($update->ID, '_lap_update_day', true);
            $date = get_post_meta($update->ID, '_lap_update_date', true);
            $start = get_post_meta($update->ID, '_lap_update_start', true);
            $finish = get_post_meta($update->ID, '_lap_update_finish', true);
            $distance = get_post_meta($update->ID, '_lap_update_distance', true);
            $highlights = get_post_meta($update->ID, '_lap_update_highlights', true);
            $accommodation = get_post_meta($update->ID, '_lap_update_accommodation', true);
            $stop_id = absint(get_post_meta($update->ID, '_lap_update_stop_id', true));

            $stop_title = $stop_id ? get_the_title($stop_id) : '';
        ?>

            <article class="lap-day lap-trip-update">

                <div class="lap-day-header">
                    <h3>
                        <?php
                        echo $day
                            ? 'Day ' . esc_html($day) . ' – '
                            : '';
                        echo esc_html(get_the_title($update));
                        ?>
                    </h3>

                    <?php if ($date) : ?>
                        <span><?php echo esc_html(date_i18n('l, j F Y', strtotime($date))); ?></span>
                    <?php endif; ?>
                </div>

                <div class="lap-day-body">

                    <?php if ($start || $finish) : ?>
                        <p>
                            <span class="lap-day-label">Travel Details:</span>
                            <?php echo esc_html($start); ?>
                            <?php if ($start && $finish) : ?> &rarr; <?php endif; ?>
                            <?php echo esc_html($finish); ?>
                        </p>
                    <?php endif; ?>

                    <?php if ($track_distance && $distance !== '') : ?>
                        <p>
                            <span class="lap-day-label">Actual Distance:</span>
                            <?php echo esc_html(number_format((float) $distance, 1)); ?> <?php echo esc_html($distance_unit); ?>
                        </p>
                    <?php endif; ?>

                    <?php if ($stop_title) : ?>
                        <p>
                            <span class="lap-day-label">Itinerary Stop:</span>
                            <?php echo esc_html($stop_title); ?>
                        </p>
                    <?php endif; ?>

                    <?php if (trim($update->post_content) !== '') : ?>
                        <h4>Trip Report</h4>
                        <div class="lap-update-report">
                            <?php // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Uses the WordPress core the_content filter.
                        echo wp_kses_post(apply_filters('the_content', $update->post_content)); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($highlights) : ?>
                        <h4>Highlights</h4>
                        <div><?php echo wp_kses_post(wpautop(esc_html($highlights))); ?></div>
                    <?php endif; ?>

                    <?php if ($accommodation) : ?>
                        <h4>Accommodation</h4>
                        <div><?php echo wp_kses_post(wpautop(esc_html($accommodation))); ?></div>
                    <?php endif; ?>


                    <?php
                    $venue_reviews = get_post_meta(
                        $update->ID,
                        '_lap_update_venue_reviews',
                        true
                    );

                    if (is_array($venue_reviews) && !empty($venue_reviews)) :
                    ?>

                        <div class="lap-update-venue-reviews">

                            <h4>Food &amp; Drink Venue Reviews</h4>

                            <?php foreach ($venue_reviews as $review) :

                                $venue_id = absint($review['venue_id'] ?? 0);
                                $venue = get_post($venue_id);

        if (
            !$venue ||
            $venue->post_status !== 'publish' ||
            get_post_type($venue_id) !== 'lap_venue' ||
            !aussie_lap_post_belongs_to_adventure(
                $venue_id,
                $adventure_id
            )
        ) {
            continue;
        }
                                $venue_rating = absint($review['rating'] ?? 0);
                                $venue_feedback = $review['feedback'] ?? '';
                                $meals = $review['meals'] ?? array();

                            ?>

                                <div class="lap-update-venue-review">

                                    <h5>
                                        <?php echo esc_html($venue->post_title); ?>

                                        <?php if ($venue_rating) : ?>
                                            <span class="lap-review-stars">
                                                <?php echo esc_html(str_repeat('★', $venue_rating)); ?>
                                                <?php echo esc_html(str_repeat('☆', 5 - $venue_rating)); ?>
                                            </span>
                                        <?php endif; ?>
                                    </h5>

                                    <?php if ($venue_feedback) : ?>
                    <h6>Venue Feedback</h6>
                    <div class="lap-review-feedback">
                                            <?php echo wp_kses_post(wpautop(esc_html($venue_feedback))); ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (is_array($meals) && !empty($meals)) : ?>

                                        <div class="lap-review-meals-public">

                                            <h6>Food & Meals</h6>

                                            <?php foreach ($meals as $meal) :

                                                $meal_name = $meal['name'] ?? '';
                                                $meal_rating = absint($meal['rating'] ?? 0);
                                                $meal_feedback = $meal['feedback'] ?? '';
                                                $image_id = absint($meal['image_id'] ?? 0);

                                            ?>


                <div class="lap-review-meal-public">

                    <div class="lap-review-meal-heading">

                    <?php if ($meal_name) : ?>
                        <span class="lap-review-meal-name">
                            <?php echo esc_html($meal_name); ?>
                        </span>
                    <?php endif; ?>

                    <?php if ($meal_rating) : ?>
                        <span class="lap-review-stars">
                            <?php echo esc_html(str_repeat('★', $meal_rating)); ?>
                            <?php echo esc_html(str_repeat('☆', 5 - $meal_rating)); ?>
                        </span>
                    <?php endif; ?>

                </div>

                <?php if ($meal_feedback) : ?>
                    <div class="lap-review-meal-feedback">
                        <?php echo wp_kses_post(wpautop(esc_html($meal_feedback))); ?>
                    </div>
                <?php endif; ?>

                <?php
                if (
                    $image_id &&
                    wp_attachment_is_image($image_id)
                ) {
                    echo wp_get_attachment_image(
                        $image_id,
                        'medium',
                        false,
                        array(
                            'class' => 'lap-review-meal-photo',
                            'loading' => 'lazy',
                        )
                    );
                }
                ?>

        </div>

                    <?php endforeach; ?>

                                        </div>

                                    <?php endif; ?>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>


              <?php

        if (
            $stop_id &&
            aussie_lap_stop_belongs_to_adventure(
                $stop_id,
                $adventure_id
            )
        ) {
            echo do_shortcode(
                '[aussie_lap_gallery adventure="' . $adventure_id . '" stop_id="' . $stop_id . '"]'
            );
        }
            ?>
                </div>
            </article>

        <?php endforeach; ?>

    <?php endif; ?>

</div>
    <?php
    return ob_get_clean();
}
add_shortcode('aussie_lap_updates', 'aussie_lap_updates_shortcode');
/**
 * Add Venue Reviews administration panel to Trip Updates.
 */
add_action('add_meta_boxes_lap_update', function () {

    add_meta_box(
        'aussie_lap_venue_reviews',
        'Venue Reviews',
        'aussie_lap_venue_reviews_meta_box',
        'lap_update',
        'normal',
        'default'
    );

});


/**
 * Display Venue Reviews administration panel.
 */
function aussie_lap_venue_reviews_meta_box($post) {

    wp_nonce_field(
        'aussie_lap_save_venue_reviews',
        'aussie_lap_venue_reviews_nonce'
    );

    $reviews = get_post_meta(
        $post->ID,
        '_lap_update_venue_reviews',
        true
    );

    if (!is_array($reviews)) {
        $reviews = array();
    }

    $adventure_id = absint(
        get_post_meta($post->ID, '_lap_adventure_id', true)
    );

    $venues = array();

    if ($adventure_id) {
        $venues = get_posts(array(
            'post_type'      => 'lap_venue',
            'post_status'    => array('publish', 'draft', 'private'),
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'meta_query'     => array(
                array(
                    'key'     => '_lap_adventure_id',
                    'value'   => $adventure_id,
                    'compare' => '=',
                ),
            ),
        ));
    }
    ?>

    <style>
        .lap-review-entry {
            border: 1px solid #ccd0d4;
            background: #fff;
            padding: 16px;
            margin: 15px 0;
            border-radius: 5px;
        }

        .lap-review-entry h3 {
            margin-top: 0;
        }

        .lap-review-field {
            margin-bottom: 14px;
        }

        .lap-review-field label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .lap-review-field input,
        .lap-review-field select,
        .lap-review-field textarea {
            width: 100%;
            max-width: 650px;
        }

        .lap-review-new-venue {
            background: #f5f7f8;
            padding: 12px;
            margin-top: 12px;
            border-left: 3px solid #2271b1;
        }

        .lap-review-remove {
            color: #b32d2e !important;
        }
    </style>

    <p>
        Add a review for each pub, roadhouse or restaurant visited
        during this day's trip.
    </p>

    <div id="lap-venue-reviews">

        <?php foreach ($reviews as $index => $review) : ?>

            <div class="lap-review-entry">

                <h3>Venue Review</h3>

                <div class="lap-review-field">

                    <label>Venue</label>

                    <select
                        name="lap_update_venue_reviews[<?php echo esc_attr($index); ?>][venue_id]"
                        class="lap-review-venue-select"
                    >

                        <option value="">Select an existing venue</option>

                        <?php foreach ($venues as $venue) : ?>

                            <option
                                value="<?php echo esc_attr($venue->ID); ?>"
                                <?php selected(
                                    absint($review['venue_id'] ?? 0),
                                    $venue->ID
                                ); ?>
                            >
                                <?php echo esc_html($venue->post_title); ?>
                            </option>

                        <?php endforeach; ?>

                        <option value="new">+ Add a New Venue</option>

                    </select>

                </div>

                <div class="lap-review-new-venue"
                    style="display:none;">

                    <div class="lap-review-field">
                        <label>New Venue Name</label>
                        <input type="text"
                            name="lap_update_venue_reviews[<?php echo esc_attr($index); ?>][new_venue_title]"
                            value="<?php echo esc_attr($review['new_venue_title'] ?? ''); ?>">
                    </div>

                    <div class="lap-review-field">
                        <label>Venue Type</label>

                        <select
                            name="lap_update_venue_reviews[<?php echo esc_attr($index); ?>][new_venue_type]"
                        >
                            <option value="">Select venue type</option>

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

                            foreach ($types as $type) :
                            ?>

                                <option value="<?php echo esc_attr($type); ?>"
                                    <?php selected(
                                        $review['new_venue_type'] ?? '',
                                        $type
                                    ); ?>>
                                    <?php echo esc_html($type); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="lap-review-field">
                        <label>Address / Location</label>

                        <input type="text"
                            name="lap_update_venue_reviews[<?php echo esc_attr($index); ?>][new_venue_address]"
                            value="<?php echo esc_attr($review['new_venue_address'] ?? ''); ?>">
                    </div>

                    <p class="description">
                        The new venue will be added to the existing
                        Pubs & Roadhouses directory.
                    </p>

                </div>

                <div class="lap-review-field">

                    <label>Overall Venue Rating</label>

                    <select
                        name="lap_update_venue_reviews[<?php echo esc_attr($index); ?>][rating]"
                    >
                        <option value="">Not rated</option>

                        <?php for ($rating = 5; $rating >= 1; $rating--) : ?>

                            <option value="<?php echo esc_html($rating); ?>"
                                <?php selected(
                                    absint($review['rating'] ?? 0),
                                    $rating
                                ); ?>>
                                <?php echo esc_html($rating); ?> / 5 stars
                            </option>

                        <?php endfor; ?>

                    </select>

                </div>

                <div class="lap-review-field">

                    <label>Venue Feedback</label>

                    <textarea rows="4"
                        name="lap_update_venue_reviews[<?php echo esc_attr($index); ?>][feedback]"><?php
                        echo esc_textarea($review['feedback'] ?? '');
                    ?></textarea>

                </div>

                <hr>

                <h4>Meals at this Venue</h4>

                <div class="lap-review-meals">

                    <?php
                    $meals = $review['meals'] ?? array();

                    if (!is_array($meals)) {
                        $meals = array();
                    }

                    foreach ($meals as $meal_index => $meal) :
                        $image_id = absint($meal['image_id'] ?? 0);
                    ?>

                        <div class="lap-review-meal">

                            <div class="lap-review-field">
                                <label>Meal / Food Ordered</label>

                                <input type="text"
                                    name="lap_update_venue_reviews[<?php echo esc_attr($index); ?>][meals][<?php echo esc_attr($meal_index); ?>][name]"
                                    value="<?php echo esc_attr($meal['name'] ?? ''); ?>">
                            </div>

                            <div class="lap-review-field">
                                <label>Meal Rating</label>

                                <select name="lap_update_venue_reviews[<?php echo esc_attr($index); ?>][meals][<?php echo esc_attr($meal_index); ?>][rating]">

                                    <option value="">Not rated</option>

                                    <?php for ($r = 5; $r >= 1; $r--) : ?>
                                        <option value="<?php echo esc_html($r); ?>"
                                            <?php selected(absint($meal['rating'] ?? 0), $r); ?>>
                                            <?php echo esc_html($r); ?> / 5 stars
                                        </option>
                                    <?php endfor; ?>

                                </select>
                            </div>

                            <div class="lap-review-field">
                                <label>Meal Feedback</label>

                                <textarea rows="3"
                                    name="lap_update_venue_reviews[<?php echo esc_attr($index); ?>][meals][<?php echo esc_attr($meal_index); ?>][feedback]"><?php echo esc_textarea($meal['feedback'] ?? ''); ?></textarea>
                            </div>

                            <input type="hidden"
                                class="lap-meal-image-id"
                                name="lap_update_venue_reviews[<?php echo esc_attr($index); ?>][meals][<?php echo esc_attr($meal_index); ?>][image_id]"
                                value="<?php echo esc_attr($image_id); ?>">

                            <div class="lap-meal-image-preview">
                                <?php if ($image_id) : ?>
                                    <?php echo wp_get_attachment_image($image_id, 'medium'); ?>
                                <?php endif; ?>
                            </div>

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

                    <?php endforeach; ?>

                </div>

                <button type="button" class="button lap-meal-add">
                    + Add Meal
                </button>

                <button type="button"
                    class="button lap-review-remove">
                    Remove Venue Review
                </button>

            </div>

        <?php endforeach; ?>

    </div>

    <button type="button" class="button button-primary"
        id="lap-add-venue-review">
        + Add Venue Review
    </button>

    <p class="description">
        You can add several venue reviews to the same Trip Update.
        Meal details and photographs will be added in the next stage.
    </p>

    <script>
    jQuery(function($) {

        let reviewIndex = <?php echo count($reviews); ?>;

        function updateNewVenueFields(row) {

            const select = row.find('.lap-review-venue-select');
            const fields = row.find('.lap-review-new-venue');

            fields.toggle(select.val() === 'new');
        }

        $('#lap-venue-reviews').on(
            'change',
            '.lap-review-venue-select',
            function() {
                updateNewVenueFields($(this).closest('.lap-review-entry'));
            }
        );

        $('#lap-venue-reviews').on(
            'click',
            '.lap-review-remove',
            function() {
                $(this).closest('.lap-review-entry').remove();
            }
        );

        // Generate unique meal field indexes.
        let mealIndexCounter = 0;

        // Add a meal to a venue review.
        $('#lap-venue-reviews').on('click', '.lap-meal-add', function() {

            const row = $(this).closest('.lap-review-entry');

            const venueSelect = row.find('.lap-review-venue-select');
            const match = venueSelect.attr('name').match(
                /lap_update_venue_reviews\[([^\]]+)\]/
            );

            if (!match) {
                return;
            }

            const reviewIndex = match[1];
            const mealIndex = 'new_' + mealIndexCounter++;

            const meal = `
                <div class="lap-review-meal">

                    <div class="lap-review-field">
                        <label>Meal / Food Ordered</label>
                        <input type="text"
                            name="lap_update_venue_reviews[${reviewIndex}][meals][${mealIndex}][name]">
                    </div>

                    <div class="lap-review-field">
                        <label>Meal Rating</label>
                        <select name="lap_update_venue_reviews[${reviewIndex}][meals][${mealIndex}][rating]">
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
                            name="lap_update_venue_reviews[${reviewIndex}][meals][${mealIndex}][feedback]"></textarea>
                    </div>

                    <input type="hidden"
                        class="lap-meal-image-id"
                        name="lap_update_venue_reviews[${reviewIndex}][meals][${mealIndex}][image_id]"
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
        $('#lap-venue-reviews').on('click', '.lap-meal-remove', function() {
            $(this).closest('.lap-review-meal').remove();
        });


        // Open the WordPress Media Library.
        $('#lap-venue-reviews').on('click', '.lap-meal-upload', function(event) {

            event.preventDefault();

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

            mediaFrame.on('select', function() {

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

                meal.find('.lap-meal-image-preview').html(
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
        $('#lap-venue-reviews').on('click', '.lap-meal-remove-image', function() {

            const meal = $(this).closest('.lap-review-meal');

            meal.find('.lap-meal-image-id').val('');
            meal.find('.lap-meal-image-preview').empty();

        });

        $('#lap-add-venue-review').on('click', function() {

            const index = reviewIndex++;

            const template = `
                <div class="lap-review-entry">

                    <h3>Venue Review</h3>

                    <div class="lap-review-field">
                        <label>Venue</label>

                        <select
                            name="lap_update_venue_reviews[${index}][venue_id]"
                            class="lap-review-venue-select">

                            <option value="">Select an existing venue</option>

                            <?php foreach ($venues as $venue) : ?>
                                <option value="<?php echo esc_attr($venue->ID); ?>">
                                    <?php echo esc_html($venue->post_title); ?>
                                </option>
                            <?php endforeach; ?>

                            <option value="new">+ Add a New Venue</option>

                        </select>
                    </div>

                    <div class="lap-review-new-venue" style="display:none;">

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

            $('#lap-venue-reviews').append(template);

        });

        $('#lap-venue-reviews .lap-review-entry').each(function() {
            updateNewVenueFields($(this));
        });

    });
    </script>

    <?php
}


/**
 * Save venue reviews attached to a Trip Update.
 */
add_action('save_post_lap_update', function ($post_id) {

    if (
        !isset($_POST['aussie_lap_venue_reviews_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(
                wp_unslash($_POST['aussie_lap_venue_reviews_nonce'])
            ),
            'aussie_lap_save_venue_reviews'
        )
    ) {
        return;
    }

    if (
        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||
        wp_is_post_revision($post_id) ||
        !current_user_can('manage_options')
    ) {
        return;
    }

    $adventure_id = absint(
        get_post_meta($post_id, '_lap_adventure_id', true)
    );

    $submitted = array();
    if (isset($_POST['lap_update_venue_reviews']) && is_array($_POST['lap_update_venue_reviews'])) {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each review field is validated and sanitised in the processing loop below.
        $submitted = wp_unslash($_POST['lap_update_venue_reviews']);
    }

    $saved = array();

    if (is_array($submitted)) {

        foreach ($submitted as $review) {

            if (!is_array($review)) {
                continue;
            }

            $venue_id = absint($review['venue_id'] ?? 0);

            $new_title = sanitize_text_field(
                $review['new_venue_title'] ?? ''
            );

            $new_type = sanitize_text_field(
                $review['new_venue_type'] ?? ''
            );

            $new_address = sanitize_text_field(
                $review['new_venue_address'] ?? ''
            );

            $created_by_update = false;

            /*
             * Create a new venue if requested.
             * Check for an existing venue with the same title first.
             */
            if (
                ($review['venue_id'] ?? '') === 'new' &&
                $new_title !== ''
            ) {

        $existing = get_posts(array(
               'post_type'      => 'lap_venue',
             'post_status'    => array('publish', 'draft', 'private'),
           'title'          => $new_title,
           'posts_per_page' => 1,
            'meta_query'     => array(
                array(
                        'key'     => '_lap_adventure_id',
                    'value'   => $adventure_id,
                    'compare' => '=',
                ),
             ),
         ));

           if ($existing) {

                    $venue_id = $existing[0]->ID;

                } else {

                    $venue_id = wp_insert_post(array(
                        'post_type'   => 'lap_venue',
                        'post_title'  => $new_title,
                        'post_status' => get_post_status($post_id) === 'publish'
                            ? 'publish'
                            : 'draft',
                    ), true);

                    if (!is_wp_error($venue_id) && $venue_id) {

                        $created_by_update = true;

            update_post_meta(
                $venue_id,
                '_lap_adventure_id',
                $adventure_id
            );

                        update_post_meta(
                            $venue_id,
                            '_lap_venue_type',
                            $new_type
                        );

                        update_post_meta(
                            $venue_id,
                            '_lap_venue_address',
                            $new_address
                        );

                        $stop_id = absint(
                            get_post_meta(
                                $post_id,
                                '_lap_update_stop_id',
                                true
                            )
                        );

                        if (
                $stop_id &&
                aussie_lap_stop_belongs_to_adventure(
                    $stop_id,
                    $adventure_id
                )
            ) {
                update_post_meta(
                    $venue_id,
                    '_lap_venue_stop_id',
                    $stop_id
                );
            }
                    } else {
                        $venue_id = 0;
                    }
                }
            }

            if (!$venue_id || get_post_type($venue_id) !== 'lap_venue') {
                continue;
            }

          if (
            !$venue_id ||
            get_post_type($venue_id) !== 'lap_venue' ||
            !aussie_lap_post_belongs_to_adventure(
                $venue_id,
                $adventure_id
            )
        ) {
            continue;
        }

            $rating = absint($review['rating'] ?? 0);

            if ($rating < 1 || $rating > 5) {
                $rating = 0;
            }

            // Save meals associated with this venue.
            $saved_meals = array();

            $submitted_meals = $review['meals'] ?? array();

            if (is_array($submitted_meals)) {

                foreach ($submitted_meals as $meal) {

                    if (!is_array($meal)) {
                        continue;
                    }

                    $meal_name = sanitize_text_field(
                        $meal['name'] ?? ''
                    );

                    $meal_rating = absint(
                        $meal['rating'] ?? 0
                    );

                    if ($meal_rating < 1 || $meal_rating > 5) {
                        $meal_rating = 0;
                    }

                    $meal_feedback = sanitize_textarea_field(
                        $meal['feedback'] ?? ''
                    );

                    $image_id = absint(
                        $meal['image_id'] ?? 0
                    );

                    // Only accept actual image attachments.
                    if (
                        $image_id &&
                        (
                            get_post_type($image_id) !== 'attachment' ||
                            !wp_attachment_is_image($image_id)
                        )
                    ) {
                        $image_id = 0;
                    }

                    // Ignore completely empty meal entries.
                    if (
                        $meal_name === '' &&
                        $meal_feedback === '' &&
                        !$meal_rating &&
                        !$image_id
                    ) {
                        continue;
                    }

                    $saved_meals[] = array(
                        'name'     => $meal_name,
                        'rating'   => $meal_rating,
                        'feedback' => $meal_feedback,
                        'image_id' => $image_id,
                    );
                }
            }

            // Save the complete venue review.
            $saved[] = array(
                'venue_id'          => $venue_id,
                'created_by_update' => $created_by_update,
                'rating'            => $rating,
                'feedback'          => sanitize_textarea_field(
                    $review['feedback'] ?? ''
                ),
                'meals'             => $saved_meals,
            );

        }
    }

    update_post_meta(
        $post_id,
        '_lap_update_venue_reviews',
        $saved
    );

}, 20);

/**
 * Publish newly created venues when their Trip Update is published.
 */
add_action('transition_post_status', function ($new_status, $old_status, $post) {

    if (
        $post->post_type !== 'lap_update' ||
        $new_status !== 'publish' ||
        $old_status === 'publish'
    ) {
        return;
    }

    $adventure_id = absint(
        get_post_meta($post->ID, '_lap_adventure_id', true)
    );

    $reviews = get_post_meta(
        $post->ID,
        '_lap_update_venue_reviews',
        true
    );

    if (!is_array($reviews)) {
        return;
    }

    foreach ($reviews as $review) {

        if (
            !empty($review['created_by_update']) &&
            !empty($review['venue_id'])
        ) {

            $venue = get_post(absint($review['venue_id']));

            if (
                $venue &&
                $venue->post_type === 'lap_venue' &&
                $venue->post_status === 'draft' &&
                aussie_lap_post_belongs_to_adventure(
                    $venue->ID,
                    $adventure_id
                )
            ) {
                wp_update_post(array(
                    'ID'          => $venue->ID,
                    'post_status' => 'publish',
                ));
            }
        }
    }

}, 10, 3);



/**
 * Enable the WordPress Media Library on Trip Update editing screens.
 */
add_action('admin_enqueue_scripts', function ($hook) {

    if (!in_array($hook, array('post.php', 'post-new.php'), true)) {
        return;
    }

    $screen = get_current_screen();

    if (!$screen || $screen->post_type !== 'lap_update') {
        return;
    }

    wp_enqueue_media();

});
/**
 * Display instructions on the Trip Updates admin screen.
 */
function aussie_lap_update_admin_instructions() {

    $trip_details = function_exists('aussie_lap_get_trip_details')
        ? aussie_lap_get_trip_details()
        : array();

    $distance_unit = isset($trip_details['distance_unit'])
        && in_array($trip_details['distance_unit'], array('km', 'mi'), true)
        ? $trip_details['distance_unit']
        : 'km';

    $screen = get_current_screen();

    if (
        !$screen ||
        $screen->id !== 'edit-lap_update'
    ) {
        return;
    }

    $add_url = admin_url('post-new.php?post_type=lap_update');
    ?>

    <div class="notice notice-info" style="padding:12px 15px;">

        <h2>Managing Trip Updates</h2>

        <p>
            Use this screen to manage trip updates, daily reports
            and travel experiences.
        </p>

        <p>
            <a href="<?php echo esc_url($add_url); ?>"
                class="button button-primary">
                Add Trip Update
            </a>
        </p>

        <h3>Adding a Trip Update</h3>

        <ol>
            <li>
                Give the update a descriptive title, such as
                <strong>Day 01 – Arrival at Destination</strong>.
            </li>
            <li>
                Enter the <strong>Trip Day</strong> and
                <strong>Date</strong>.
            </li>
            <li>
                Select the relevant <strong>Itinerary Stop</strong>.
            </li>
            <li>
                Enter your <strong>Starting Location</strong> and
                <strong>Finishing Location</strong>.
            </li>
            <li>
                Enter the <strong>Actual Distance</strong>, using the
                units configured for the assigned Adventure, if applicable,
                rather than the planned distance.
        </li>
            <li>
                Add your day's <strong>Highlights</strong>.
            </li>
            <li>
                Enter your <strong>Accommodation</strong> details, if applicable.
            </li>
            <li>
                Use the main content editor for your full
                <strong>Trip Report</strong>.
            </li>
        </ol>

        <h3>Facebook Sharing</h3>

        <p>
            The Facebook Sharing panel lets you prepare and save a
            message for sharing your update later. It does not
            automatically connect to Facebook or publish anything.
        </p>

        <h3>Saving and Publishing</h3>

        <p>
            Save your update as a <strong>Draft</strong> while you are
            preparing it. Select <strong>Publish</strong> when the
            update is complete and ready for visitors to read.
        </p>

    </div>

    <?php
}
add_action('admin_notices', 'aussie_lap_update_admin_instructions');
