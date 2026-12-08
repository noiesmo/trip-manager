<?php
/**
 * Previous Adventures — Administration
 *
 * A separate system for managing completed and previous Adventures.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register the independent Previous Adventures content types.
 */
function aussie_lap_previous_register_post_types() {

    register_post_type('lap_previous_trip', array(
        'labels' => array(
            'name'               => 'Previous Adventures',
            'singular_name'      => 'Previous Adventure',
            'add_new'            => 'Add New',
            'add_new_item'       => 'Add Previous Adventure',
            'edit_item'          => 'Edit Previous Adventure',
            'all_items'          => 'Manage Previous Adventures',
            'search_items'       => 'Search Previous Adventures',
            'not_found'          => 'No previous adventures found',
        ),
        'public'       => false,
        'show_ui'      => true,
        'show_in_menu' => 'aussie-lap-manager',
        'show_in_rest' => false,
        'supports'     => array('title', 'editor', 'excerpt'),
        'has_archive'  => false,
        'rewrite'      => false,
    ));

    register_post_type('lap_previous_media', array(
        'labels' => array(
            'name'               => 'Previous Adventure Media',
            'singular_name'      => 'Previous Adventure Media Item',
            'add_new'            => 'Add Media',
            'add_new_item'       => 'Add Previous Adventure Media',
            'edit_item'          => 'Edit Previous Adventure Media',
            'all_items'          => 'Manage Previous Adventure Media',
            'search_items'       => 'Search Previous Adventure Media',
            'not_found'          => 'No previous adventure media found',
        ),
        'public'       => false,
        'show_ui'      => true,
        'show_in_menu' => 'aussie-lap-manager',
        'show_in_rest' => false,
        'supports'     => array('title', 'editor'),
        'has_archive'  => false,
        'rewrite'      => false,
    ));
}
add_action('init', 'aussie_lap_previous_register_post_types');


/**
 * Add the Previous Adventure Media details editor.
 */
function aussie_lap_previous_add_media_metaboxes() {

    add_meta_box(
        'lap_previous_media_details',
        'Previous Adventure Media Details',
        'aussie_lap_previous_media_details_html',
        'lap_previous_media',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes_lap_previous_media', 'aussie_lap_previous_add_media_metaboxes');


/**
 * Display the media details editor.
 */
function aussie_lap_previous_media_details_html($post) {

    wp_nonce_field(
        'lap_previous_save_media',
        'lap_previous_media_nonce'
    );

    $trip_id = absint(get_post_meta($post->ID, '_lap_previous_trip_id', true));
    $attachment_id = absint(get_post_meta($post->ID, '_lap_previous_attachment_id', true));
    $captured_at = get_post_meta($post->ID, '_lap_previous_captured_at', true);
    $captured_input = $captured_at
        ? str_replace(' ', 'T', substr($captured_at, 0, 16))
        : '';
    $latitude = get_post_meta($post->ID, '_lap_previous_latitude', true);
    $longitude = get_post_meta($post->ID, '_lap_previous_longitude', true);

    $attachment_url = $attachment_id ? wp_get_attachment_url($attachment_id) : '';
    $attachment_name = $attachment_id ? get_the_title($attachment_id) : '';
    ?>

    <table class="form-table" role="presentation">

        <tr>
            <th><label for="lap_previous_trip_id">Previous Adventure</label></th>
            <td>
                <select name="lap_previous_trip_id" id="lap_previous_trip_id" required>
                    <option value="">— Select a previous adventure —</option>
                    <?php
                    $trips = get_posts(array(
                        'post_type'      => 'lap_previous_trip',
                        'post_status'    => array('publish', 'draft', 'private'),
                        'posts_per_page' => -1,
                        'orderby'        => 'title',
                        'order'          => 'ASC',
                    ));

                    foreach ($trips as $trip) :
                    ?>
                        <option value="<?php echo esc_attr($trip->ID); ?>"
                            <?php selected($trip_id, $trip->ID); ?>>
                            <?php echo esc_html($trip->post_title); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="description">
                    Select the previous adventure this photo or video belongs to.
                </p>
            </td>
        </tr>

        <tr>
            <th>Media Library Item</th>
            <td>
                <input
                    type="hidden"
                    name="lap_previous_attachment_id"
                    id="lap_previous_attachment_id"
                    value="<?php echo esc_attr($attachment_id); ?>"
                >

                <button type="button" class="button" id="lap-previous-select-media">
                    Select Photo or Video
                </button>

                <button type="button"
                    class="button<?php echo $attachment_id ? '' : ' lap-admin-hidden'; ?>"
                    id="lap-previous-remove-media">
                    Remove Selection
                </button>

                <p id="lap-previous-media-selection">
                    <?php
                    echo $attachment_id
                        ? esc_html($attachment_name . ' — ' . $attachment_url)
                        : 'No media selected.';
                    ?>
                </p>

                <p class="description">
                    Choose an existing Media Library item. You can upload new media
                    through the Media Library as well.
                </p>
            </td>
        </tr>

        <tr>
            <th><label for="lap_previous_captured_at">Original Capture Date and Time</label></th>
            <td>
                <input
                    type="datetime-local"
                    class="regular-text"
                    name="lap_previous_captured_at"
                    id="lap_previous_captured_at"
                    value="<?php echo esc_attr($captured_input); ?>"
                >
                <p class="description">
                    Use the original local date and time the photo or video was recorded,
                    not the WordPress upload date.
                </p>
            </td>
        </tr>

        <tr>
            <th><label for="lap_previous_latitude">GPS Latitude</label></th>
            <td>
                <input
                    type="number"
                    step="any"
                    name="lap_previous_latitude"
                    id="lap_previous_latitude"
                    value="<?php echo esc_attr($latitude); ?>"
                >
            </td>
        </tr>

        <tr>
            <th><label for="lap_previous_longitude">GPS Longitude</label></th>
            <td>
                <input
                    type="number"
                    step="any"
                    name="lap_previous_longitude"
                    id="lap_previous_longitude"
                    value="<?php echo esc_attr($longitude); ?>"
                >
            </td>
        </tr>

    </table>

    <?php
}


/**
 * Load the WordPress Media Library selector on the media editor only.
 */
function aussie_lap_previous_admin_media_scripts($hook) {

    if (!in_array($hook, array('post.php', 'post-new.php'), true)) {
        return;
    }

    $screen = get_current_screen();

    if (!$screen || $screen->post_type !== 'lap_previous_media') {
        return;
    }

    wp_enqueue_media();

    $script = <<<'JS'
jQuery(function($) {

    let previousMediaFrame;

    $('#lap-previous-select-media').on('click', function(event) {

        event.preventDefault();

        if (previousMediaFrame) {
            previousMediaFrame.open();
            return;
        }

        previousMediaFrame = wp.media({
            title: 'Select a Previous Adventure Photo or Video',
            button: {
                text: 'Use This Media'
            },
            library: {
                type: ['image', 'video']
            },
            multiple: false
        });

        previousMediaFrame.on('select', function() {

            const attachment = previousMediaFrame
                .state()
                .get('selection')
                .first()
                .toJSON();

            $('#lap_previous_attachment_id').val(attachment.id);

            $('#lap-previous-media-selection').text(
                attachment.filename || attachment.url
            );

            $('#lap-previous-remove-media').show();
        });

        previousMediaFrame.open();
    });

    $('#lap-previous-remove-media').on('click', function(event) {

        event.preventDefault();

        $('#lap_previous_attachment_id').val('');
        $('#lap-previous-media-selection').text('No media selected.');
        $(this).hide();
    });

});
JS;

    wp_add_inline_script('media-editor', $script);
}
add_action('admin_enqueue_scripts', 'aussie_lap_previous_admin_media_scripts');


/**
 * Save Previous Adventure Media details.
 */
function aussie_lap_previous_save_media_details($post_id) {

    if (
        !isset($_POST['lap_previous_media_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['lap_previous_media_nonce'])),
            'lap_previous_save_media'
        )
    ) {
        return;
    }

    if (
        defined('DOING_AUTOSAVE') && DOING_AUTOSAVE
    ) {
        return;
    }

    if (
        wp_is_post_revision($post_id) ||
        !current_user_can('edit_post', $post_id)
    ) {
        return;
    }

    // Validate the selected Previous Adventure.
    $trip_id = isset($_POST['lap_previous_trip_id'])
        ? absint($_POST['lap_previous_trip_id'])
        : 0;

    if (
        $trip_id &&
        get_post_type($trip_id) === 'lap_previous_trip'
    ) {
        update_post_meta($post_id, '_lap_previous_trip_id', $trip_id);
    } else {
        delete_post_meta($post_id, '_lap_previous_trip_id');
    }

    // Validate the selected Media Library attachment.
    $attachment_id = isset($_POST['lap_previous_attachment_id'])
        ? absint($_POST['lap_previous_attachment_id'])
        : 0;

    $mime_type = $attachment_id && get_post_type($attachment_id) === 'attachment'
        ? get_post_mime_type($attachment_id)
        : false;

    if (
        $mime_type &&
        (
            strpos($mime_type, 'image/') === 0 ||
            strpos($mime_type, 'video/') === 0
        )
    ) {
        update_post_meta(
            $post_id,
            '_lap_previous_attachment_id',
            $attachment_id
        );

        update_post_meta(
            $post_id,
            '_lap_previous_media_type',
            strpos($mime_type, 'video/') === 0 ? 'video' : 'photo'
        );

    } else {
        delete_post_meta($post_id, '_lap_previous_attachment_id');
        delete_post_meta($post_id, '_lap_previous_media_type');
    }

    // Save the original capture date and time.
    $captured_at = isset($_POST['lap_previous_captured_at'])
        ? sanitize_text_field(wp_unslash($_POST['lap_previous_captured_at']))
        : '';

    $captured_date = false;
    $captured_date_errors = false;

    if (
        $captured_at !== '' &&
        preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $captured_at)
    ) {
        $captured_date = DateTime::createFromFormat(
            '!Y-m-d\\TH:i',
            $captured_at,
            wp_timezone()
        );

        $captured_date_errors = DateTime::getLastErrors();
    }

    if ($captured_at === '') {

        delete_post_meta($post_id, '_lap_previous_captured_at');

    } elseif (
        $captured_date &&
        (
            $captured_date_errors === false ||
            (
                $captured_date_errors['warning_count'] === 0 &&
                $captured_date_errors['error_count'] === 0
            )
        )
    ) {

        // Store the same timestamp format used by the CSV importer.
        $captured_at = str_replace('T', ' ', $captured_at) . ':00';

        update_post_meta(
            $post_id,
            '_lap_previous_captured_at',
            $captured_at
        );

    } else {
        delete_post_meta($post_id, '_lap_previous_captured_at');
    }

    // Validate GPS coordinates.
    $latitude = isset($_POST['lap_previous_latitude'])
        ? trim(sanitize_text_field(wp_unslash($_POST['lap_previous_latitude'])))
        : '';

    $longitude = isset($_POST['lap_previous_longitude'])
        ? trim(sanitize_text_field(wp_unslash($_POST['lap_previous_longitude'])))
        : '';

    if (
        $latitude !== '' &&
        is_numeric($latitude) &&
        (float) $latitude >= -90 &&
        (float) $latitude <= 90
    ) {
        update_post_meta($post_id, '_lap_previous_latitude', (string) (float) $latitude);
    } else {
        delete_post_meta($post_id, '_lap_previous_latitude');
    }

    if (
        $longitude !== '' &&
        is_numeric($longitude) &&
        (float) $longitude >= -180 &&
        (float) $longitude <= 180
    ) {
        update_post_meta($post_id, '_lap_previous_longitude', (string) (float) $longitude);
    } else {
        delete_post_meta($post_id, '_lap_previous_longitude');
    }
}
add_action('save_post_lap_previous_media', 'aussie_lap_previous_save_media_details');


/**
 * Add the Previous Adventure details editor.
 */
function aussie_lap_previous_add_trip_metaboxes() {

    add_meta_box(
        'lap_previous_trip_details',
        'Previous Adventure Details',
        'aussie_lap_previous_trip_details_html',
        'lap_previous_trip',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes_lap_previous_trip', 'aussie_lap_previous_add_trip_metaboxes');


/**
 * Display Previous Adventure details.
 */
function aussie_lap_previous_trip_details_html($post) {

    wp_nonce_field(
        'lap_previous_save_trip',
        'lap_previous_trip_nonce'
    );

    $start_date = get_post_meta($post->ID, '_lap_previous_start_date', true);
    $end_date = get_post_meta($post->ID, '_lap_previous_end_date', true);
    ?>

    <table class="form-table" role="presentation">

        <tr>
            <th><label for="lap_previous_start_date">Adventure Start Date</label></th>
            <td>
                <input
                    type="date"
                    name="lap_previous_start_date"
                    id="lap_previous_start_date"
                    value="<?php echo esc_attr($start_date); ?>"
                >
            </td>
        </tr>

        <tr>
            <th><label for="lap_previous_end_date">Adventure Finish Date</label></th>
            <td>
                <input
                    type="date"
                    name="lap_previous_end_date"
                    id="lap_previous_end_date"
                    value="<?php echo esc_attr($end_date); ?>"
                >
            </td>
        </tr>

    </table>

    <p class="description">
        Use the main content editor above for the adventure introduction.
        The title and WordPress permalink slug identify this adventure.
    </p>

    <?php
}


/**
 * Save Previous Adventure details.
 */
function aussie_lap_previous_save_trip_details($post_id) {

    if (
        !isset($_POST['lap_previous_trip_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['lap_previous_trip_nonce'])),
            'lap_previous_save_trip'
        )
    ) {
        return;
    }

    if (
        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||
        wp_is_post_revision($post_id) ||
        !current_user_can('edit_post', $post_id)
    ) {
        return;
    }

    $start_date = isset($_POST['lap_previous_start_date'])
        ? sanitize_text_field(wp_unslash($_POST['lap_previous_start_date']))
        : '';

    $end_date = isset($_POST['lap_previous_end_date'])
        ? sanitize_text_field(wp_unslash($_POST['lap_previous_end_date']))
        : '';

    $date_pattern = '/^\d{4}-\d{2}-\d{2}$/';
    $start_date_object = false;
    $end_date_object = false;

    if ($start_date !== '' && preg_match($date_pattern, $start_date)) {
        $start_date_object = DateTime::createFromFormat(
            '!Y-m-d',
            $start_date,
            wp_timezone()
        );

        $start_date_errors = DateTime::getLastErrors();

        if (
            !$start_date_object ||
            (
                $start_date_errors !== false &&
                (
                    $start_date_errors['warning_count'] > 0 ||
                    $start_date_errors['error_count'] > 0
                )
            )
        ) {
            $start_date_object = false;
        }
    }

    if ($end_date !== '' && preg_match($date_pattern, $end_date)) {
        $end_date_object = DateTime::createFromFormat(
            '!Y-m-d',
            $end_date,
            wp_timezone()
        );

        $end_date_errors = DateTime::getLastErrors();

        if (
            !$end_date_object ||
            (
                $end_date_errors !== false &&
                (
                    $end_date_errors['warning_count'] > 0 ||
                    $end_date_errors['error_count'] > 0
                )
            )
        ) {
            $end_date_object = false;
        }
    }

    // Do not allow an end date earlier than the start date.
    if (
        $start_date_object &&
        $end_date_object &&
        $end_date_object < $start_date_object
    ) {
        $end_date_object = false;
    }

    if ($start_date_object) {
        update_post_meta(
            $post_id,
            '_lap_previous_start_date',
            $start_date_object->format('Y-m-d')
        );
    } else {
        delete_post_meta($post_id, '_lap_previous_start_date');
    }

    if ($end_date_object) {
        update_post_meta(
            $post_id,
            '_lap_previous_end_date',
            $end_date_object->format('Y-m-d')
        );
    } else {
        delete_post_meta($post_id, '_lap_previous_end_date');
    }
}
add_action('save_post_lap_previous_trip', 'aussie_lap_previous_save_trip_details');


/**
 * Register the Previous Adventures CSV importer.
 */
function aussie_lap_previous_register_import_menu() {

    add_submenu_page(
        'aussie-lap-manager',
        'Import Previous Adventure Photos',
        'Import Previous Adventure Photos',
        'publish_posts',
        'lap-previous-import',
        'aussie_lap_previous_import_page'
    );
}
add_action('admin_menu', 'aussie_lap_previous_register_import_menu', 20);


/**
 * Display the Previous Adventures CSV importer.
 */
function aussie_lap_previous_import_page() {

    if (!current_user_can('publish_posts')) {
        return;
    }

    $data_dir = plugin_dir_path(__FILE__) . 'data/';
    $csv_files = glob($data_dir . '*.csv');
    ?>

    <div class="wrap">

        <h1>Import Previous Adventure Photos</h1>

        <p>
            Import photo titles, original capture dates and GPS coordinates
            from a CSV file into a selected Previous Adventure.
        </p>

        <div class="notice notice-info inline">
            <p>
                CSV files must contain these columns:
                <code>FileName,TitleName,DateTimeOriginal,GPSLatitude,GPSLongitude</code>
            </p>
            <p>
                Photos must already exist in the WordPress Media Library.
                The importer only links existing originals and does not upload,
                delete or modify media files.
            </p>
        </div>

        <?php if (empty($csv_files)) : ?>

            <div class="notice notice-warning">
                <p>No CSV files were found in the plugin data folder.</p>
            </div>

        <?php else : ?>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">

                <input type="hidden" name="action" value="lap_previous_import_csv">

                <?php
                wp_nonce_field('lap_previous_import_csv', 'lap_previous_import_nonce');
                ?>

                <table class="form-table">

                    <tr>
                        <th><label for="lap_previous_import_trip">Previous Adventure</label></th>
                        <td>
                            <select name="trip_id" id="lap_previous_import_trip" required>
                                <option value="">— Select an adventure —</option>

                                <?php
                                $trips = get_posts(array(
                                    'post_type'      => 'lap_previous_trip',
                                    'post_status'    => array('publish', 'draft', 'private'),
                                    'posts_per_page' => -1,
                                    'orderby'        => 'title',
                                    'order'          => 'ASC',
                                ));

                                foreach ($trips as $trip) :
                                ?>
                                    <option value="<?php echo esc_attr($trip->ID); ?>">
                                        <?php echo esc_html($trip->post_title); ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th><label for="lap_previous_csv_file">CSV File</label></th>
                        <td>
                            <select name="csv_file" id="lap_previous_csv_file" required>

                                <option value="">— Select a CSV file —</option>

                                <?php foreach ($csv_files as $csv_file) :
                                    $filename = basename($csv_file);
                                ?>
                                    <option value="<?php echo esc_attr($filename); ?>">
                                        <?php echo esc_html($filename); ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </td>
                    </tr>

                </table>

                <?php submit_button('Import Previous Adventure Photos'); ?>

            </form>

        <?php endif; ?>

    </div>

    <?php
}


/**
 * Process a Previous Adventures CSV import.
 */
function aussie_lap_previous_process_csv_import() {

    if (!current_user_can('publish_posts')) {
        wp_die('Permission denied.');
    }

    if (
        !isset($_POST['lap_previous_import_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['lap_previous_import_nonce'])),
            'lap_previous_import_csv'
        )
    ) {
        wp_die('Security check failed.');
    }

    $trip_id = isset($_POST['trip_id']) ? absint($_POST['trip_id']) : 0;

    if (!$trip_id || get_post_type($trip_id) !== 'lap_previous_trip') {
        wp_die('Please select a valid Previous Adventure.');
    }

    if (!current_user_can('edit_post', $trip_id)) {
        wp_die('You cannot edit this Previous Adventure.');
    }

    $filename = isset($_POST['csv_file'])
        ? sanitize_file_name(wp_unslash($_POST['csv_file']))
        : '';

    if (!$filename || strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'csv') {
        wp_die('Please select a valid CSV file.');
    }

    $data_dir = realpath(plugin_dir_path(__FILE__) . 'data');

    $csv_path = realpath(
        plugin_dir_path(__FILE__) . 'data/' . $filename
    );

    if (
        !$data_dir ||
        !$csv_path ||
        dirname($csv_path) !== $data_dir ||
        !is_readable($csv_path)
    ) {
        wp_die('The selected CSV file could not be accessed.');
    }

    // Limit CSV size to prevent excessive memory and processing use.
    $csv_size = filesize($csv_path);

    if ($csv_size === false || $csv_size > 5 * MB_IN_BYTES) {
        wp_die('The CSV file exceeds the maximum permitted size of 5 MB.');
    }

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Opens the validated plugin CSV file for streaming CSV parsing.
    $handle = fopen($csv_path, 'r');

    if (!$handle) {
        wp_die('Unable to open the CSV file.');
    }

    $headers = fgetcsv($handle);

    if (!$headers) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closes the CSV stream before reporting a validation error.
        fclose($handle);
        wp_die('The CSV file is empty.');
    }

    // Remove a possible UTF-8 byte-order mark from the first heading.
    $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);

    $required_headers = array(
        'FileName',
        'TitleName',
        'DateTimeOriginal',
        'GPSLatitude',
        'GPSLongitude',
    );

    if ($headers !== $required_headers) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closes the CSV stream before reporting a validation error.
        fclose($handle);
        wp_die('The CSV headings do not match the required format.');
    }

    $imported = 0;
    $skipped = 0;
    $missing = array();
    $errors = array();
    $row_count = 0;
    $maximum_rows = 5000;

    while (($row = fgetcsv($handle)) !== false) {

        $row_count++;

        if ($row_count > $maximum_rows) {
            $errors[] = 'Import stopped: the CSV exceeds the maximum of 5,000 data rows.';
            break;
        }

        if (count($row) !== 5) {
            $errors[] = 'Invalid CSV row encountered.';
            continue;
        }

        list($photo_filename, $title, $captured_at, $latitude, $longitude) = $row;

        $photo_filename = sanitize_file_name(trim($photo_filename));
        $title = sanitize_text_field(trim($title));
        $captured_at = trim($captured_at);
        $latitude = trim($latitude);
        $longitude = trim($longitude);

        // Reject unexpectedly long CSV fields.
        if (
            strlen($photo_filename) > 255 ||
            strlen($title) > 500 ||
            strlen($captured_at) > 19 ||
            strlen($latitude) > 32 ||
            strlen($longitude) > 32
        ) {
            $errors[] = 'A CSV field exceeds its permitted length.';
            continue;
        }

        // Accept JPEG filenames using either .jpg or .jpeg.
        $photo_extension = strtolower(
            pathinfo($photo_filename, PATHINFO_EXTENSION)
        );

        if (
            !$photo_filename ||
            !in_array($photo_extension, array('jpg', 'jpeg'), true)
        ) {
            $errors[] = 'Invalid photo filename: ' . $photo_filename;
            continue;
        }

        // Match scaled or unscaled original JPEGs.
        // Never match thumbnails or numbered duplicate uploads.
        $photo_basename = pathinfo($photo_filename, PATHINFO_FILENAME);

        $expected_basenames = array(
            $photo_basename . '-scaled.jpeg',
            $photo_basename . '-scaled.jpg',
            $photo_basename . '.jpeg',
            $photo_basename . '.jpg',
        );

        // Find all four possible filenames with one Media Library query.
        $attachment_meta_query = array(
            'relation' => 'OR',
        );

        foreach ($expected_basenames as $expected_basename) {
            $attachment_meta_query[] = array(
                'key'     => '_wp_attached_file',
                'value'   => '/' . $expected_basename,
                'compare' => 'LIKE',
            );
        }

        $attachments = get_posts(array(
            'post_type'              => 'attachment',
            'post_status'            => 'inherit',
            'posts_per_page'         => -1,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_meta_cache' => true,
            'meta_query'             => $attachment_meta_query,
        ));

        // Retain the first attachment found for each exact basename.
        $matching_attachments = array();

        foreach ($attachments as $attachment_id_candidate) {
            $attached_file = get_post_meta(
                $attachment_id_candidate,
                '_wp_attached_file',
                true
            );

            $attached_basename = basename($attached_file);

            if (
                in_array($attached_basename, $expected_basenames, true) &&
                !isset($matching_attachments[$attached_basename])
            ) {
                $matching_attachments[$attached_basename] =
                    absint($attachment_id_candidate);
            }
        }

        // Preserve the original filename matching priority.
        $attachment_id = 0;

        foreach ($expected_basenames as $expected_basename) {
            if (isset($matching_attachments[$expected_basename])) {
                $attachment_id = $matching_attachments[$expected_basename];
                break;
            }
        }

        if (!$attachment_id) {
            $missing[] = $photo_filename;
            continue;
        }

        // Only image attachments are accepted by this photo CSV importer.
        if (strpos(get_post_mime_type($attachment_id), 'image/') !== 0) {
            $errors[] = 'Media Library item is not an image: ' . $photo_filename;
            continue;
        }

        // Skip an item already imported for this adventure.
        $existing = get_posts(array(
            'post_type'      => 'lap_previous_media',
            'post_status'    => array('publish', 'draft', 'private'),
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => array(
                'relation' => 'AND',
                array(
                    'key'     => '_lap_previous_trip_id',
                    'value'   => $trip_id,
                    'compare' => '=',
                ),
                array(
                    'key'     => '_lap_previous_attachment_id',
                    'value'   => $attachment_id,
                    'compare' => '=',
                ),
            ),
        ));

        if (!empty($existing)) {
            $skipped++;
            continue;
        }

        // Validate original capture date and time.
        $date = DateTime::createFromFormat('!Y-m-d H:i:s', $captured_at);

        if (!$date || $date->format('Y-m-d H:i:s') !== $captured_at) {
            $errors[] = 'Invalid capture date for ' . $photo_filename;
            continue;
        }

        // Validate GPS values, allowing both to be blank.
        if (
            ($latitude !== '' && (
                !is_numeric($latitude) ||
                (float) $latitude < -90 ||
                (float) $latitude > 90
            )) ||
            ($longitude !== '' && (
                !is_numeric($longitude) ||
                (float) $longitude < -180 ||
                (float) $longitude > 180
            )) ||
            (($latitude === '') !== ($longitude === ''))
        ) {
            $errors[] = 'Invalid GPS coordinates for ' . $photo_filename;
            continue;
        }

        $media_id = wp_insert_post(array(
            'post_type'   => 'lap_previous_media',
            'post_status' => 'publish',
            'post_title'  => $title ?: $photo_filename,
        ), true);

        if (is_wp_error($media_id)) {
            $errors[] = 'Could not create record for ' . $photo_filename;
            continue;
        }

        update_post_meta($media_id, '_lap_previous_trip_id', $trip_id);
        update_post_meta($media_id, '_lap_previous_attachment_id', $attachment_id);
        update_post_meta($media_id, '_lap_previous_media_type', 'photo');
        update_post_meta($media_id, '_lap_previous_source_filename', $photo_filename);
        update_post_meta($media_id, '_lap_previous_captured_at', $captured_at);

        if ($latitude !== '' && $longitude !== '') {
            update_post_meta($media_id, '_lap_previous_latitude', $latitude);
            update_post_meta($media_id, '_lap_previous_longitude', $longitude);
        }

        $imported++;
    }

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closes the CSV stream before reporting a validation error.
    fclose($handle);

    set_transient(
        'lap_previous_import_result_' . get_current_user_id(),
        array(
            'imported' => $imported,
            'skipped'  => $skipped,
            'missing'  => $missing,
            'errors'   => $errors,
            'trip'     => get_the_title($trip_id),
            'file'     => $filename,
        ),
        5 * MINUTE_IN_SECONDS
    );

    wp_safe_redirect(
        admin_url('admin.php?page=lap-previous-import&imported=1')
    );
    exit;
}
add_action('admin_post_lap_previous_import_csv', 'aussie_lap_previous_process_csv_import');


/**
 * Display the CSV import result.
 */
function aussie_lap_previous_import_result_notice() {

    // Read-only redirect parameters used only to display the import result.
    $raw_result_page = '';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only GET parameter; it does not perform an action.
    if (isset($_GET['page']) && is_scalar($_GET['page'])) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only parameter used only to select the import-result notice.
        $raw_result_page = wp_unslash($_GET['page']);
    }
    $result_page = sanitize_key($raw_result_page);

    $raw_imported = '';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only GET parameter; it does not perform an action.
    if (isset($_GET['imported']) && is_scalar($_GET['imported'])) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only parameter used only to control the import-result notice.
        $raw_imported = wp_unslash($_GET['imported']);
    }
    $imported = sanitize_text_field($raw_imported);

    if (
        $result_page !== 'lap-previous-import' ||
        $imported !== '1'
    ) {
        return;
    }

    $result = get_transient(
        'lap_previous_import_result_' . get_current_user_id()
    );

    if (!$result) {
        return;
    }

    delete_transient(
        'lap_previous_import_result_' . get_current_user_id()
    );

    // Validate transient data before displaying the import result.
    if (
        !is_array($result) ||
        !isset($result['trip'], $result['file']) ||
        !isset($result['imported'], $result['skipped']) ||
        !isset($result['missing'], $result['errors']) ||
        !is_string($result['trip']) ||
        !is_string($result['file']) ||
        !is_numeric($result['imported']) ||
        !is_numeric($result['skipped']) ||
        !is_array($result['missing']) ||
        !is_array($result['errors'])
    ) {
        return;
    }

    // Only display string entries from the stored result lists.
    $result['missing'] = array_filter($result['missing'], 'is_string');
    $result['errors'] = array_filter($result['errors'], 'is_string');
    ?>

    <div class="notice notice-success">
        <p>
            <strong>Previous Adventure CSV import completed.</strong><br>
            Adventure: <?php echo esc_html($result['trip']); ?><br>
            File: <?php echo esc_html($result['file']); ?><br>
            Imported: <?php echo esc_html($result['imported']); ?><br>
            Already present (skipped): <?php echo esc_html($result['skipped']); ?><br>
            Missing original Media Library files: <?php echo esc_html(count($result['missing'])); ?><br>
            Errors: <?php echo esc_html(count($result['errors'])); ?>
        </p>

        <?php if (!empty($result['missing'])) : ?>
            <p><strong>Missing files:</strong></p>
            <ul>
                <?php foreach ($result['missing'] as $file) : ?>
                    <li><?php echo esc_html($file); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if (!empty($result['errors'])) : ?>
            <p><strong>Import errors:</strong></p>
            <ul>
                <?php foreach ($result['errors'] as $error) : ?>
                    <li><?php echo esc_html($error); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

    </div>

    <?php
}
add_action('admin_notices', 'aussie_lap_previous_import_result_notice');


/**
 * Add useful columns to the Previous Adventure Media list.
 */
function aussie_lap_previous_media_columns($columns) {

    $new_columns = array();

    foreach ($columns as $key => $label) {

        if ($key === 'date') {
            $new_columns['lap_previous_trip'] = 'Previous Adventure';
            $new_columns['lap_previous_type'] = 'Media Type';
            $new_columns['lap_previous_captured'] = 'Capture Date';
            $new_columns['lap_previous_gps'] = 'GPS Coordinates';
        }

        $new_columns[$key] = $label;
    }

    return $new_columns;
}
add_filter('manage_lap_previous_media_posts_columns', 'aussie_lap_previous_media_columns');


/**
 * Populate the Previous Adventure Media list columns.
 */
function aussie_lap_previous_media_column_content($column, $post_id) {

    switch ($column) {

        case 'lap_previous_trip':

            $trip_id = absint(
                get_post_meta($post_id, '_lap_previous_trip_id', true)
            );

            if ($trip_id) {
                $edit_link = get_edit_post_link($trip_id);

                if ($edit_link) {
                    printf(
                        '<a href="%s">%s</a>',
                        esc_url($edit_link),
                        esc_html(get_the_title($trip_id))
                    );
                } else {
                    echo esc_html(get_the_title($trip_id));
                }
            } else {
                echo '—';
            }

            break;

        case 'lap_previous_type':

            $type = get_post_meta(
                $post_id,
                '_lap_previous_media_type',
                true
            );

            echo esc_html($type ? ucfirst($type) : '—');

            break;

        case 'lap_previous_captured':

            $captured = get_post_meta(
                $post_id,
                '_lap_previous_captured_at',
                true
            );

            echo esc_html($captured ?: '—');

            break;

        case 'lap_previous_gps':

            $latitude = get_post_meta(
                $post_id,
                '_lap_previous_latitude',
                true
            );

            $longitude = get_post_meta(
                $post_id,
                '_lap_previous_longitude',
                true
            );

            if ($latitude !== '' && $longitude !== '') {
                echo esc_html($latitude . ', ' . $longitude);
            } else {
                echo '—';
            }

            break;
    }
}
add_action(
    'manage_lap_previous_media_posts_custom_column',
    'aussie_lap_previous_media_column_content',
    10,
    2
);


/**
 * Make Previous Adventure Media sortable by capture date.
 */
function aussie_lap_previous_media_sortable_columns($columns) {

    $columns['lap_previous_captured'] = 'lap_previous_captured';

    return $columns;
}
add_filter(
    'manage_edit-aussie_lap_previous_media_sortable_columns',
    'aussie_lap_previous_media_sortable_columns'
);


/**
 * Apply capture-date sorting to the Previous Adventure Media list.
 */
function aussie_lap_previous_media_admin_orderby($query) {

    if (
        !is_admin() ||
        !$query->is_main_query() ||
        $query->get('post_type') !== 'lap_previous_media'
    ) {
        return;
    }

    if ($query->get('orderby') === 'lap_previous_captured') {

        $query->set('meta_key', '_lap_previous_captured_at');
        $query->set('orderby', 'meta_value');
    }
}
add_action('pre_get_posts', 'aussie_lap_previous_media_admin_orderby');
