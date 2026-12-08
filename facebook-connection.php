<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register Facebook Connection submenu.
 */
function aussie_lap_facebook_connection_menu() {

    add_submenu_page(
        'aussie-lap-manager',
        'Facebook Connection',
        'Facebook Connection',
        'manage_options',
        'aussie-lap-facebook-connection',
        'aussie_lap_facebook_connection_page'
    );
}
add_action('admin_menu', 'aussie_lap_facebook_connection_menu', 20);


/**
 * Facebook read-only connection test.
 */
function aussie_lap_facebook_connection_page() {

    if (!current_user_can('manage_options')) {
        wp_die('You do not have permission to access this page.');
    }

    $message = '';
    $message_type = '';

    $adventures = get_posts(array(
        'post_type'      => 'lap_adventure',
        'post_status'    => array('publish', 'draft', 'private'),
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ));

    $request_adventure_id = 0;

    if (isset($_POST['adventure_id']) && is_scalar($_POST['adventure_id'])) {
        $request_adventure_id = sanitize_text_field(wp_unslash($_POST['adventure_id']));
    } elseif (isset($_GET['adventure_id']) && is_scalar($_GET['adventure_id'])) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET is used only to select an Adventure for this admin page; no action is performed.
        $request_adventure_id = sanitize_text_field(wp_unslash($_GET['adventure_id']));
    }

    $adventure_id = absint($request_adventure_id);

    $request_method = isset($_SERVER['REQUEST_METHOD']) &&
        is_string($_SERVER['REQUEST_METHOD'])
        ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))
        : '';

    if (
        !$adventure_id ||
        get_post_type($adventure_id) !== 'lap_adventure' ||
        !in_array(
            get_post_status($adventure_id),
            array('publish', 'draft', 'private'),
            true
        )
    ) {
        $adventure_id = 0;
    }

    // Save the Facebook Page ID for the selected Adventure.
    if (
        isset($_POST['aussie_lap_fb_save_page_id']) &&
        is_scalar($_POST['aussie_lap_fb_save_page_id']) &&
        $request_method === 'POST'
    ) {

        check_admin_referer(
            'aussie_lap_fb_save_page_id',
            'aussie_lap_fb_page_id_nonce'
        );

        $submitted_page_id = isset($_POST['aussie_lap_fb_page_id']) &&
            is_scalar($_POST['aussie_lap_fb_page_id'])
            ? sanitize_text_field(wp_unslash($_POST['aussie_lap_fb_page_id']))
            : '';

        if (!$adventure_id) {

            $message = 'Please select a valid Adventure.';
            $message_type = 'error';

        } elseif (preg_match('/^[0-9]+$/', $submitted_page_id)) {

            update_post_meta(
                $adventure_id,
                '_lap_fb_page_id',
                $submitted_page_id
            );

            $message = 'Facebook Page ID saved successfully.';
            $message_type = 'success';

        } else {

            $message = 'Please enter a valid numeric Facebook Page ID.';
            $message_type = 'error';
        }
    }

    // Test the Facebook connection for the selected Adventure.
    if (
        isset($_POST['aussie_lap_fb_test']) &&
        is_scalar($_POST['aussie_lap_fb_test']) &&
        $request_method === 'POST'
    ) {

        check_admin_referer(
            'aussie_lap_fb_test_connection',
            'aussie_lap_fb_nonce'
        );

        if (!$adventure_id) {

            $message = 'Please select a valid Adventure.';
            $message_type = 'error';

        } else {

            $connection = aussie_lap_get_facebook_adventure_connection(
                $adventure_id
            );

            if (is_wp_error($connection)) {

                $message = $connection->get_error_message();
                $message_type = 'error';

            } else {

                $url = add_query_arg(
                    array(
                        'fields' => 'id,name',
                        'access_token' => $connection['access_token'],
                    ),
                    'https://graph.facebook.com/v27.0/' .
                    rawurlencode($connection['page_id'])
                );

                $response = wp_remote_get(
                    $url,
                    array('timeout' => 20)
                );

                if (is_wp_error($response)) {

                    $message = 'Could not contact Facebook. Please check the server connection.';
                    $message_type = 'error';

                } else {

                    $status = wp_remote_retrieve_response_code($response);

                    $result = json_decode(
                        wp_remote_retrieve_body($response),
                        true
                    );

                    if (
                        $status === 200 &&
                        ($result['id'] ?? '') === $connection['page_id']
                    ) {

                        $page_name = sanitize_text_field(
                            $result['name'] ?? 'Unknown'
                        );

                        update_post_meta(
                            $adventure_id,
                            '_lap_fb_page_name',
                            $page_name
                        );

                        $message = 'SUCCESS! Connected to Facebook Page: ' .
                            $page_name;

                        $message_type = 'success';

                                       } else {

                        $facebook_error = (
                            is_array($result) &&
                            isset($result['error']) &&
                            is_array($result['error'])
                        ) ? $result['error'] : array();

                        $error_message = sanitize_text_field(
                            $facebook_error['message'] ?? ''
                        );

                        $error_code = absint(
                            $facebook_error['code'] ?? 0
                        );

                        $error_subcode = absint(
                            $facebook_error['error_subcode'] ?? 0
                        );

                        $message = 'Facebook connection test failed. HTTP response: ' . $status . '.';

                        if ($error_message) {
                            $message .= ' Facebook says: ' . $error_message;
                        }

                        if ($error_code) {
                            $message .= ' Error code: ' . $error_code;
                        }

                        if ($error_subcode) {
                            $message .= ' Error subcode: ' . $error_subcode;
                        }

                        $message_type = 'error';
                    }
                }
            }
        }

        // Record the result against this Adventure.
        if ($adventure_id) {

            $tested_at = current_time('mysql');

            update_post_meta(
                $adventure_id,
                '_lap_fb_last_tested',
                $tested_at
            );

            update_post_meta(
                $adventure_id,
                '_lap_fb_connection_status',
                $message_type === 'success' ? 'connected' : 'error'
            );

            if ($message_type === 'success') {

                update_post_meta(
                    $adventure_id,
                    '_lap_fb_last_success',
                    $tested_at
                );
            }
        }
    }

    $page_id = $adventure_id
        ? get_post_meta($adventure_id, '_lap_fb_page_id', true)
        : '';

    $page_name = $adventure_id
        ? get_post_meta($adventure_id, '_lap_fb_page_name', true)
        : '';

    $connection_status = $adventure_id
        ? get_post_meta($adventure_id, '_lap_fb_connection_status', true)
        : '';

    $last_tested = $adventure_id
        ? get_post_meta($adventure_id, '_lap_fb_last_tested', true)
        : '';

    $last_success = $adventure_id
        ? get_post_meta($adventure_id, '_lap_fb_last_success', true)
        : '';

    ?>

    <div class="wrap">

        <h1>Facebook Connection</h1>

        <p>
            Configure and test the Facebook connection for each Adventure.
            Each Adventure uses its own Facebook Page and secure token file.
        </p>

        <h2>Select Adventure</h2>

        <form method="get">

            <input type="hidden" name="page" value="aussie-lap-facebook-connection">

            <select name="adventure_id" required>

                <option value="">Select an Adventure</option>

                <?php foreach ($adventures as $adventure) : ?>

                    <option
                        value="<?php echo esc_attr($adventure->ID); ?>"
                        <?php selected($adventure_id, $adventure->ID); ?>
                    >
                        <?php echo esc_html($adventure->post_title); ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <?php submit_button('Load Adventure', 'secondary', 'submit', false); ?>

        </form>

        <?php if ($adventure_id) : ?>

            <hr>

            <h2>
                <?php echo esc_html(get_the_title($adventure_id)); ?>
                — Facebook Settings
            </h2>

            <p>
                <strong>Facebook Page:</strong>
                <?php echo esc_html($page_name ?: 'Not tested yet'); ?>
            </p>

            <p>
                <strong>Page ID:</strong>
                <?php echo esc_html($page_id ?: 'Not configured'); ?>
            </p>

            <p>
                <strong>Connection status:</strong>
                <?php echo esc_html($connection_status ?: 'Not tested'); ?>
            </p>

            <p>
                <strong>Last tested:</strong>
                <?php echo esc_html($last_tested ?: 'Never'); ?>
            </p>

            <p>
                <strong>Last successful test:</strong>
                <?php echo esc_html($last_success ?: 'Never'); ?>
            </p>

            <?php if ($message) : ?>

                <div class="notice notice-<?php echo esc_attr($message_type); ?> is-dismissible">
                    <p><?php echo esc_html($message); ?></p>
                </div>

            <?php endif; ?>

            <h2>Facebook Page Settings</h2>

            <form method="post">

                <?php
                wp_nonce_field(
                    'aussie_lap_fb_save_page_id',
                    'aussie_lap_fb_page_id_nonce'
                );
                ?>

                <input
                    type="hidden"
                    name="adventure_id"
                    value="<?php echo esc_attr($adventure_id); ?>"
                >

                <p>
                    <label for="aussie_lap_fb_page_id">
                        Facebook Page ID
                    </label><br>

                    <input
                        type="text"
                        id="aussie_lap_fb_page_id"
                        name="aussie_lap_fb_page_id"
                        value="<?php echo esc_attr($page_id); ?>"
                        class="regular-text"
                    >
                </p>

                <input
                    type="hidden"
                    name="aussie_lap_fb_save_page_id"
                    value="1"
                >

                <?php submit_button('Save Facebook Page ID'); ?>

            </form>

            <hr>

            <h2>Test Facebook Connection</h2>

            <p>
                This is a read-only test. No Facebook posts or updates
                will be published.
            </p>

            <form method="post">

                <?php
                wp_nonce_field(
                    'aussie_lap_fb_test_connection',
                    'aussie_lap_fb_nonce'
                );
                ?>

                <input
                    type="hidden"
                    name="adventure_id"
                    value="<?php echo esc_attr($adventure_id); ?>"
                >

                <input
                    type="hidden"
                    name="aussie_lap_fb_test"
                    value="1"
                >

                <?php submit_button('Test Facebook Connection'); ?>

            </form>

            <?php endif; ?>

    </div>

    <?php
}
/**
 * Retrieve and validate Facebook configuration for an Adventure.
 *
 * Page IDs are stored against the Adventure.
 * Token-file paths are configured in wp-config.php.
 * Access tokens are never stored in the WordPress database.
 */
function aussie_lap_get_facebook_adventure_connection($adventure_id) {

    $adventure_id = absint($adventure_id);

    if (
        !$adventure_id ||
        get_post_type($adventure_id) !== 'lap_adventure'
    ) {
        return new WP_Error(
            'invalid_adventure',
            'A valid Adventure must be selected.'
        );
    }

    $slug = get_post_field('post_name', $adventure_id);

    $page_id = (string) get_post_meta(
        $adventure_id,
        '_lap_fb_page_id',
        true
    );

    if (!preg_match('/^[0-9]+$/', $page_id)) {
        return new WP_Error(
            'invalid_page_id',
            'The Facebook Page ID is missing or invalid for this Adventure.'
        );
    }

    if (
        !defined('AUSSIE_LAP_FACEBOOK_TOKENS') ||
        !is_array(AUSSIE_LAP_FACEBOOK_TOKENS)
    ) {
        return new WP_Error(
            'missing_token_config',
            'Facebook token-file paths have not been configured in wp-config.php.'
        );
    }

    $token_file = AUSSIE_LAP_FACEBOOK_TOKENS[$slug] ?? '';

    if (!$token_file || !is_string($token_file)) {
        return new WP_Error(
            'missing_token_file',
            'No Facebook token file has been configured for this Adventure.'
        );
    }

    if (
        !is_file($token_file) ||
        !is_readable($token_file)
    ) {
        return new WP_Error(
            'unreadable_token_file',
            'The Facebook token file cannot be read.'
        );
    }

    $token_file_size = filesize($token_file);

    if (
        $token_file_size === false ||
        $token_file_size > 65536
    ) {
        return new WP_Error(
            'invalid_token_file_size',
            'The Facebook token file is invalid or exceeds the permitted size.'
        );
    }

    $contents = file_get_contents($token_file);

    $token_data = is_string($contents)
        ? json_decode($contents, true)
        : null;

    if (
        !is_array($token_data) ||
        empty($token_data['access_token']) ||
        !is_string($token_data['access_token']) ||
        empty($token_data['page_id']) ||
        (!is_string($token_data['page_id']) && !is_int($token_data['page_id'])) ||
        !hash_equals($page_id, (string) $token_data['page_id'])
    ) {
        return new WP_Error(
            'invalid_token',
            'The Facebook token is missing, invalid, or belongs to a different Page.'
        );
    }

    return array(
        'adventure_id' => $adventure_id,
        'adventure_slug' => $slug,
        'page_id' => $page_id,
        'page_name' => get_post_meta(
            $adventure_id,
            '_lap_fb_page_name',
            true
        ),
        'token_file' => $token_file,
        'access_token' => $token_data['access_token'],
    );
}
