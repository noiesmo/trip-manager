<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Create an unpublished Facebook test post.
 *
 * Always sends published=false.
 * This function does not run unless explicitly called.
 *
 * Returns an array containing:
 * status, post_id and error.
 */
function aussie_lap_facebook_create_unpublished_test_post($message, $post_id) {

    $message = is_string($message) ? trim($message) : '';

    if ($message === '') {
        return array(
            'status'  => 'failed',
            'post_id' => '',
            'error'   => 'The Facebook message is empty.',
        );
    }

    $adventure_id = absint(
        get_post_meta($post_id, '_lap_adventure_id', true)
    );

    $connection = aussie_lap_get_facebook_adventure_connection(
        $adventure_id
    );

    if (is_wp_error($connection)) {
        return array(
            'status'  => 'failed',
            'post_id' => '',
            'error'   => $connection->get_error_message(),
        );
    }

    $page_id = $connection['page_id'];
    $access_token = $connection['access_token'];
    $response = wp_remote_post(
        'https://graph.facebook.com/v27.0/' . rawurlencode($page_id) . '/feed',
        array(
            'method'      => 'POST',
            'timeout'     => 30,
            'redirection' => 0,
            'body'        => array(
                'message'      => $message,
                'published'    => 'false',
		'access_token' => $access_token,
            ),
        )
    );

    // A transport error may occur after Facebook has accepted the post.
    if (is_wp_error($response)) {
        return array(
            'status'  => 'uncertain',
            'post_id' => '',
            'error'   => 'Facebook may have received the request, but WordPress did not receive a reliable response. Check the Facebook Page before attempting another upload.',
        );
    }

    $http_status = (int) wp_remote_retrieve_response_code($response);
    $body = json_decode(wp_remote_retrieve_body($response), true);

    if (
        $http_status >= 200 &&
        $http_status < 300 &&
        is_array($body) &&
        !empty($body['id'])
    ) {
        return array(
            'status'  => 'unpublished_test',
            'post_id' => sanitize_text_field($body['id']),
            'error'   => '',
        );
    }

    // A client-side Graph API rejection is a definite failure.
    if ($http_status >= 400 && $http_status < 500) {
        $api_error = is_array($body) && !empty($body['error']['message'])
            ? sanitize_textarea_field($body['error']['message'])
            : 'Facebook rejected the unpublished test post.';

        return array(
            'status'  => 'failed',
            'post_id' => '',
            'error'   => $api_error,
        );
    }

    // Server errors, redirects, or unexpected responses are treated
    // conservatively because Facebook may have processed the request.
    return array(
        'status'  => 'uncertain',
        'post_id' => '',
        'error'   => 'Facebook returned an unexpected response (HTTP ' .
            $http_status . '). Check the Facebook Page before attempting another upload.',
    );
}


/**
 * Create a publicly published Facebook post.
 *
 * Always sends published=true.
 * This function does not run unless explicitly called.
 *
 * Returns an array containing:
 * status, post_id and error.
 */
function aussie_lap_facebook_create_public_post($message, $post_id) {
    $message = is_string($message) ? trim($message) : '';

    if ($message === '') {
        return array(
            'status'  => 'failed',
            'post_id' => '',
            'error'   => 'The Facebook message is empty.',
        );
    }

    $adventure_id = absint(
        get_post_meta($post_id, '_lap_adventure_id', true)
    );

    $connection = aussie_lap_get_facebook_adventure_connection(
        $adventure_id
    );

    if (is_wp_error($connection)) {
        return array(
            'status'  => 'failed',
            'post_id' => '',
            'error'   => $connection->get_error_message(),
        );
    }

    // The connection helper has already validated the token file.
    $page_id = $connection['page_id'];
    $access_token = $connection['access_token'];

    $response = wp_remote_post(
        'https://graph.facebook.com/v27.0/' . rawurlencode($page_id) . '/feed',
        array(
            'method'      => 'POST',
            'timeout'     => 30,
            'redirection' => 0,
            'body'        => array(
                'message'      => $message,
                'published'    => 'true',
		'access_token' => $access_token,
            ),
        )
    );

    // A transport error may occur after Facebook has accepted the post.
    if (is_wp_error($response)) {
        return array(
            'status'  => 'uncertain',
            'post_id' => '',
            'error'   => 'Facebook may have received the public publishing request, but WordPress did not receive a reliable response. Check the Facebook Page before attempting another upload.',
        );
    }

    $http_status = (int) wp_remote_retrieve_response_code($response);
    $body = json_decode(wp_remote_retrieve_body($response), true);

    if (
        $http_status >= 200 &&
        $http_status < 300 &&
        is_array($body) &&
        !empty($body['id'])
    ) {
        return array(
            'status'  => 'published',
            'post_id' => sanitize_text_field($body['id']),
            'error'   => '',
        );
    }

    // A client-side Graph API rejection is a definite failure.
    if ($http_status >= 400 && $http_status < 500) {
        $api_error = is_array($body) && !empty($body['error']['message'])
            ? sanitize_textarea_field($body['error']['message'])
            : 'Facebook rejected the public post.';

        return array(
            'status'  => 'failed',
            'post_id' => '',
            'error'   => $api_error,
        );
    }

    // Server errors, redirects, or unexpected responses are treated
    // conservatively because Facebook may have processed the request.
    return array(
        'status'  => 'uncertain',
        'post_id' => '',
        'error'   => 'Facebook returned an unexpected response (HTTP ' .
            $http_status . '). Check the Facebook Page before attempting another upload.',
    );
}


/**
 * Add Facebook publishing status panel.
 */
function aussie_lap_facebook_publishing_add_meta_box() {

    add_meta_box(
        'aussie_lap_facebook_publishing',
        'Facebook Publishing Status',
        'aussie_lap_facebook_publishing_status_html',
        'lap_update',
        'normal',
        'default'
    );
}
add_action(
    'add_meta_boxes_lap_update',
    'aussie_lap_facebook_publishing_add_meta_box',
    20
);


/**
 * Display Facebook publishing status.
 *
 * This panel is display-only.
 * It cannot publish anything to Facebook.
 */
function aussie_lap_facebook_publishing_status_html($post) {

    if (!current_user_can('edit_post', $post->ID)) {
        return;
    }

    $facebook_post_id = get_post_meta(
        $post->ID,
        '_lap_update_fb_post_id',
        true
    );

    $published_at = get_post_meta(
        $post->ID,
        '_lap_update_fb_published_at',
        true
    );

    $publish_status = get_post_meta(
        $post->ID,
        '_lap_update_fb_publish_status',
        true
    );

    $last_attempt_at = get_post_meta(
        $post->ID,
        '_lap_update_fb_last_attempt_at',
        true
    );

    $publish_error = get_post_meta(
        $post->ID,
        '_lap_update_fb_error',
        true
    );

    if (!$publish_status) {
        $publish_status = $facebook_post_id
            ? 'published'
            : 'not_attempted';
    }

    if ($publish_status === 'uncertain') {

        echo '<p><strong>Status:</strong> Upload result uncertain</p>';
        echo '<div class="notice notice-warning inline"><p>';
        echo '<strong>Do not upload this update again yet.</strong> ';
        echo 'Facebook may have received the post. Check your Facebook Page ';
        echo 'for the post before attempting another upload.';
        echo '</p></div>';

    } elseif ($facebook_post_id && $publish_status === 'unpublished_test') {

        echo '<p><strong>Status:</strong> Unpublished test post</p>';

        echo '<p><strong>Facebook Post ID:</strong> ' .
            esc_html($facebook_post_id) . '</p>';

        $created_at = get_post_meta(
            $post->ID,
            '_lap_update_fb_created_at',
            true
        );

        if ($created_at) {
            echo '<p><strong>Created:</strong> ' .
                esc_html($created_at) . '</p>';
        }

        echo '<p>This test post was created on Facebook but is not publicly published.</p>';

    } elseif ($facebook_post_id) {

        echo '<p><strong>Status:</strong> Published</p>';

        echo '<p><strong>Facebook Post ID:</strong> ' .
            esc_html($facebook_post_id) . '</p>';

        if ($published_at) {
            echo '<p><strong>Published:</strong> ' .
                esc_html($published_at) . '</p>';
        }

    } else {

        if ($publish_status === 'failed') {

            echo '<p><strong>Status:</strong> Publishing failed</p>';

        } else {

            echo '<p><strong>Status:</strong> Not published</p>';
            echo '<p>This Trip Update has not been published to Facebook.</p>';
        }

        if ($last_attempt_at) {
            echo '<p><strong>Last publishing attempt:</strong> ' .
                esc_html($last_attempt_at) . '</p>';
        }

        if ($publish_error) {
            echo '<p><strong>Last error:</strong><br>' .
                nl2br(esc_html($publish_error)) . '</p>';
        }
    }

    echo '<hr>';

    echo '<p class="description">';
    echo 'Prepare and review your Facebook post before publishing.';
    echo '</p>';
if (!$facebook_post_id && $publish_status !== 'uncertain') {

    $prepare_url = add_query_arg(
        array(
            'page'    => 'aussie-lap-facebook-publish',
            'post_id' => $post->ID,
        ),
        admin_url('admin.php')
    );

    echo '<p>';
    echo '<a class="button button-primary" href="' .
        esc_url($prepare_url) . '">';
    echo 'Prepare Facebook Post';
    echo '</a>';
    echo '</p>';

    echo '<p class="description">';
    echo 'This opens a preview only. Nothing will be published to Facebook.';
    echo '</p>';

} elseif ($publish_status === 'uncertain') {

    echo '<p class="description">';
    echo 'Check the Facebook Page before attempting another upload.';
    echo '</p>';

} else {

    echo '<p class="description">';
    echo 'A Facebook post has already been created for this update.';
    echo '</p>';

}
}

/**
 * Record a failed Facebook publishing attempt.
 *
 * Records WordPress metadata only.
 * Does not contact Facebook.
 */
function aussie_lap_facebook_record_publish_failure(
    $post_id,
    $error
) {

    $post = get_post($post_id);

    if (
        !$post ||
        $post->post_type !== 'lap_update' ||
        !current_user_can('edit_post', $post_id)
    ) {
        return false;
    }

    // Never overwrite an existing successful publication.
    if (
        get_post_meta(
            $post_id,
            '_lap_update_fb_post_id',
            true
        )
    ) {
        return false;
    }

    $error = sanitize_textarea_field($error);

    if ($error === '') {
        $error = 'An unspecified publishing error occurred.';
    }

    update_post_meta(
        $post_id,
        '_lap_update_fb_publish_status',
        'failed'
    );

    update_post_meta(
        $post_id,
        '_lap_update_fb_last_attempt_at',
        current_time('mysql')
    );

    update_post_meta(
        $post_id,
        '_lap_update_fb_error',
        $error
    );

    return true;
}


/**
 * Record an uncertain Facebook publishing outcome.
 *
 * Facebook may have received the request, but WordPress
 * did not receive a reliable confirmation.
 */
function aussie_lap_facebook_record_publish_uncertain(
    $post_id,
    $error
) {

    $post = get_post($post_id);

    if (
        !$post ||
        $post->post_type !== 'lap_update' ||
        !current_user_can('edit_post', $post_id)
    ) {
        return false;
    }

    // Never overwrite an existing Facebook post record.
    if (
        get_post_meta(
            $post_id,
            '_lap_update_fb_post_id',
            true
        )
    ) {
        return false;
    }

    $error = sanitize_textarea_field($error);

    if ($error === '') {
        $error = 'Facebook may have received this post. Check the Facebook Page before attempting another upload.';
    }

    update_post_meta(
        $post_id,
        '_lap_update_fb_publish_status',
        'uncertain'
    );

    update_post_meta(
        $post_id,
        '_lap_update_fb_last_attempt_at',
        current_time('mysql')
    );

    update_post_meta(
        $post_id,
        '_lap_update_fb_error',
        $error
    );

    return true;
}


/**
 * Record a successful Facebook post creation.
 *
 * Records either a published post or an unpublished test post.
 */
function aussie_lap_facebook_record_publish_success(
    $post_id,
    $facebook_post_id,
    $published = true
) {

    $post = get_post($post_id);

    if (
        !$post ||
        $post->post_type !== 'lap_update' ||
        !current_user_can('edit_post', $post_id)
    ) {
        return false;
    }

    $facebook_post_id = sanitize_text_field(
        $facebook_post_id
    );

    if ($facebook_post_id === '') {
        return false;
    }

    // Never overwrite an existing Facebook post record.
    if (
        get_post_meta(
            $post_id,
            '_lap_update_fb_post_id',
            true
        )
    ) {
        return false;
    }

    $recorded_at = current_time('mysql');

    update_post_meta(
        $post_id,
        '_lap_update_fb_post_id',
        $facebook_post_id
    );

    update_post_meta(
        $post_id,
        '_lap_update_fb_publish_status',
        $published ? 'published' : 'unpublished_test'
    );

    update_post_meta(
        $post_id,
        '_lap_update_fb_last_attempt_at',
        $recorded_at
    );

    if ($published) {
        update_post_meta(
            $post_id,
            '_lap_update_fb_published_at',
            $recorded_at
        );
        delete_post_meta($post_id, '_lap_update_fb_created_at');
    } else {
        update_post_meta(
            $post_id,
            '_lap_update_fb_created_at',
            $recorded_at
        );
        delete_post_meta($post_id, '_lap_update_fb_published_at');
    }

    delete_post_meta(
        $post_id,
        '_lap_update_fb_error'
    );

    return true;
}

/**
 * Acquire an exclusive Facebook publishing lock.
 *
 * Uses an atomic WordPress database option.
 * Does not contact Facebook.
 *
 * Returns a unique lock token on success, or false if locked.
 */
function aussie_lap_facebook_acquire_publish_lock($post_id) {

    global $wpdb;

    $post = get_post($post_id);

    if (
        !$post ||
        $post->post_type !== 'lap_update' ||
        !current_user_can('edit_post', $post_id)
    ) {
        return false;
    }

    // Do not allow another attempt after successful publication.
    if (
        get_post_meta(
            $post_id,
            '_lap_update_fb_post_id',
            true
        )
    ) {
        return false;
    }

    $lock_name = 'aussie_lap_fb_publish_lock_' . absint($post_id);

    $lock_token = wp_generate_uuid4();

    $lock_value = wp_json_encode(
        array(
            'token'   => $lock_token,
            'expires' => time() + (15 * MINUTE_IN_SECONDS),
        )
    );

    // First attempt: atomically create the lock.
    if (add_option($lock_name, $lock_value, '', false)) {
        return $lock_token;
    }

    // An existing lock was found. Check whether it has expired.
    $existing_value = get_option($lock_name);

    $existing_lock = json_decode($existing_value, true);

    if (
        !is_array($existing_lock) ||
        empty($existing_lock['expires']) ||
        $existing_lock['expires'] > time()
    ) {
        return false;
    }

    /*
     * Remove the expired lock only if its database value
     * is still exactly the value we inspected.
     *
     * This prevents deleting a newer lock created by another request.
     */
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic deletion ensures an expired lock is removed only if its value has not changed since inspection.
    $deleted = $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options}
             WHERE option_name = %s
             AND option_value = %s",
            $lock_name,
            $existing_value
        )
    );

    if ($deleted !== 1) {
        return false;
    }

    wp_cache_delete($lock_name, 'options');

    // Attempt to acquire the lock again.
    if (add_option($lock_name, $lock_value, '', false)) {
        return $lock_token;
    }

    return false;
}


/**
 * Release a Facebook publishing lock.
 *
 * Only the request holding the matching token
 * can release the lock.
 *
 * Does not contact Facebook.
 */
function aussie_lap_facebook_release_publish_lock(
    $post_id,
    $lock_token
) {

    global $wpdb;

    $post = get_post($post_id);

    if (
        !$post ||
        $post->post_type !== 'lap_update' ||
        !current_user_can('edit_post', $post_id) ||
        !is_string($lock_token) ||
        $lock_token === ''
    ) {
        return false;
    }

    $lock_name = 'aussie_lap_fb_publish_lock_' . absint($post_id);

    $existing_value = get_option($lock_name);

    if (!$existing_value) {
        return false;
    }

    $existing_lock = json_decode($existing_value, true);

    if (
        !is_array($existing_lock) ||
        empty($existing_lock['token']) ||
        !is_string($existing_lock['token']) ||
        !hash_equals($existing_lock['token'], $lock_token)
    ) {
        return false;
    }

    // Delete only the exact lock owned by this request.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic deletion prevents this request from removing a newer lock owned by another request.
    $deleted = $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options}
             WHERE option_name = %s
             AND option_value = %s",
            $lock_name,
            $existing_value
        )
    );

    if ($deleted === 1) {
        wp_cache_delete($lock_name, 'options');
        return true;
 }

return false;
 }

/**
 * Perform final server-side Facebook publishing eligibility checks.
 *
 * Must be called immediately before any future publishing operation.
 *
 * Requires the caller to hold the active publishing lock.
 * Does not contact Facebook.
 *
 * Returns:
 * array(
 *     'eligible' => true or false,
 *     'errors'   => array of reasons if not eligible
 * )
 */
function aussie_lap_facebook_check_publish_eligibility(
    $post_id,
    $lock_token
) {

    $errors = array();

    $post_id = absint($post_id);

    // Check that the Trip Update exists.
    $post = get_post($post_id);

    if (!$post || $post->post_type !== 'lap_update') {
        $errors[] = 'Invalid Trip Update.';
    }

    // Check editing permission.
    if (
        !$post ||
        !current_user_can('edit_post', $post_id)
    ) {
        $errors[] = 'You cannot edit this Trip Update.';
    }

    if ($post && $post->post_type === 'lap_update') {

        // The update must still be published on the website.
        if ($post->post_status !== 'publish') {
            $errors[] = 'The Trip Update is no longer published on your website.';
        }

        // Facebook sharing must still be enabled.
        $share_enabled = get_post_meta(
            $post_id,
            '_lap_update_fb_share_enabled',
            true
        );

        if ($share_enabled !== '1') {
            $errors[] = 'Facebook sharing is not enabled for this update.';
        }

        // The saved Facebook message must not be empty.
        $message = get_post_meta(
            $post_id,
            '_lap_update_fb_message',
            true
        );

        if (
            !is_string($message) ||
            trim($message) === ''
        ) {
            $errors[] = 'The Facebook message is empty.';
        }

        // Never allow a second publication.
        $facebook_post_id = get_post_meta(
            $post_id,
            '_lap_update_fb_post_id',
            true
        );

        if ($facebook_post_id) {
            $errors[] = 'This Trip Update has already been published to Facebook.';
        }

        // Never retry an upload whose outcome is uncertain.
        $publish_status = get_post_meta(
            $post_id,
            '_lap_update_fb_publish_status',
            true
        );

        if ($publish_status === 'uncertain') {
            $errors[] = 'The previous Facebook upload has an uncertain result. Check the Facebook Page before attempting another upload.';
        }
    }

    // Verify that this request still owns the publishing lock.
    $lock_name = 'aussie_lap_fb_publish_lock_' . $post_id;

    $lock_value = get_option($lock_name);

    $active_lock = $lock_value
        ? json_decode($lock_value, true)
        : false;

    if (
        !is_array($active_lock) ||
        empty($active_lock['token']) ||
        !is_string($active_lock['token']) ||
        !is_string($lock_token) ||
        $lock_token === '' ||
        !hash_equals($active_lock['token'], $lock_token) ||
        empty($active_lock['expires']) ||
        $active_lock['expires'] <= time()
    ) {
        $errors[] = 'The publishing lock is missing, expired, or no longer belongs to this request.';
    }

    return array(
        'eligible' => empty($errors),
        'errors'   => $errors,
    );
}

/**
 * Handle the administrator's final confirmation.
 *
 * POST requests only.
 * Requires administrator permission, a valid WordPress nonce,
 * and a valid one-time confirmation token.
 *
 * Rechecks eligibility and creates an unpublished Facebook test post.
 * Never creates a publicly published Facebook post.
 */
function aussie_lap_facebook_handle_admin_confirmation() {

    // Require POST.
    $request_method = isset($_SERVER['REQUEST_METHOD']) &&
        is_string($_SERVER['REQUEST_METHOD'])
        ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))
        : '';

    if ($request_method !== 'POST') {
        wp_die('Invalid request method.');
    }

    // Require administrator permissions.
    if (!current_user_can('manage_options')) {
        wp_die('You are not permitted to perform this action.');
    }

    $post_id = isset($_POST['post_id']) && is_scalar($_POST['post_id'])
        ? absint(wp_unslash($_POST['post_id']))
        : 0;

    if (!$post_id) {
        wp_die('Invalid Trip Update.');
    }

	$adventure_id = absint(get_post_meta(
	    $post_id,
	    '_lap_adventure_id',
	    true
	));

	if (
	    !$adventure_id ||
	    get_post_type($adventure_id) !== 'lap_adventure'
	) {
	    wp_die(
	        'This Trip Update is not assigned to a valid Adventure. No Facebook request was made.'
	    );
	}

    if (!current_user_can('edit_post', $post_id)) {
        wp_die('You cannot edit this Trip Update.');
    }

    // Verify the WordPress security nonce.
    $nonce = isset($_POST['aussie_lap_confirm_nonce']) && is_scalar($_POST['aussie_lap_confirm_nonce'])
        ? sanitize_text_field(wp_unslash($_POST['aussie_lap_confirm_nonce']))
        : '';

    if (
        !wp_verify_nonce(
            $nonce,
            'aussie_lap_confirm_' . $post_id
        )
    ) {
        wp_die('Security verification failed. Please try again.');
    }

    // Retrieve the one-time confirmation token.
    $confirmation_token = isset($_POST['confirmation_token']) &&
        is_scalar($_POST['confirmation_token'])
        ? sanitize_text_field(wp_unslash($_POST['confirmation_token']))
        : '';

    if ($confirmation_token === '') {
        wp_die('Missing confirmation token.');
    }

    $transient_name = 'aussie_lap_fb_confirm_' .
        $confirmation_token;

    $confirmation = get_transient($transient_name);

    // Validate the token and its ownership.
    if (
        !is_array($confirmation) ||
        empty($confirmation['user_id']) ||
        empty($confirmation['post_id']) ||
        (int) $confirmation['user_id'] !== get_current_user_id() ||
        (int) $confirmation['post_id'] !== $post_id
    ) {
        wp_die(
            'This confirmation has expired or has already been used.'
        );
    }

    // Use a unique plugin-specific namespace for confirmation claims.
    $claim_prefix = 'noiesmo_adventure_manager_fb_confirm_claim_';

    // Remove expired confirmation claims.
    aussie_lap_facebook_cleanup_expired_claims();

    // Atomically claim this confirmation token.
    $claim_name = $claim_prefix .
        hash('sha256', $confirmation_token);

    if (
        !add_option(
            $claim_name,
            (string) time(),
            '',
            false
        )
    ) {
        wp_die(
            'This confirmation has already been submitted or is being processed.'
        );
    }

    // Remove the original temporary token.
    delete_transient($transient_name);

    // Acquire the exclusive publishing lock.
    $lock_token = aussie_lap_facebook_acquire_publish_lock(
        $post_id
    );

    if (!$lock_token) {
        wp_die(
            'The publishing lock could not be acquired. Please try again.'
        );
    }

    // Perform final server-side eligibility checks.
    $result = aussie_lap_facebook_check_publish_eligibility(
        $post_id,
        $lock_token
    );

    if ($result['eligible']) {

        // Retrieve the exact message saved with this Trip Update.
        $message = get_post_meta(
            $post_id,
            '_lap_update_fb_message',
            true
        );

        // The helper always sends published=false.
	$api_result = aussie_lap_facebook_create_unpublished_test_post(
	    $message,
	    $post_id
	);
        $result['status'] = $api_result['status'];
        $result['post_id'] = $api_result['post_id'];
        $result['error'] = $api_result['error'];

        if ($api_result['status'] === 'unpublished_test') {

            $recorded = aussie_lap_facebook_record_publish_success(
                $post_id,
                $api_result['post_id'],
                false
            );

            if (!$recorded) {
                $result['status'] = 'uncertain';
                $result['error'] = 'Facebook returned a post ID, but WordPress could not safely record it. Do not retry. Check the Facebook Page and Trip Update before taking further action.';
            }

        } elseif ($api_result['status'] === 'failed') {

            aussie_lap_facebook_record_publish_failure(
                $post_id,
                $api_result['error']
            );

        } else {

            aussie_lap_facebook_record_publish_uncertain(
                $post_id,
                $api_result['error']
            );
        }

    } else {

        $result['status'] = 'blocked';
        $result['post_id'] = '';
        $result['error'] = implode(' ', $result['errors']);
    }

    // Release the lock only after the request and result recording.
    aussie_lap_facebook_release_publish_lock(
        $post_id,
        $lock_token
    );

    // Store the result for display on the confirmation page.
    $result_name = 'aussie_lap_fb_result_' .
        get_current_user_id() . '_' . $post_id;

    set_transient(
        $result_name,
        $result,
        5 * MINUTE_IN_SECONDS
    );

    // Return to the confirmation page with the outcome.
    $confirmation_status = isset($result['status'])
        ? $result['status']
        : 'blocked';

    $redirect_url = add_query_arg(
        array(
            'page' => 'aussie-lap-facebook-publish',
            'post_id' => $post_id,
            'confirmation' => $confirmation_status,
        ),
        admin_url('admin.php')
    );

    wp_safe_redirect($redirect_url);
    exit;
}

add_action(
    'admin_post_aussie_lap_fb_confirm',
    'aussie_lap_facebook_handle_admin_confirmation'
);

/**
 * Handle the administrator's final confirmation for public publishing.
 *
 * Uses a separate action and confirmation token from the test workflow.
 * This handler only runs after explicit form submission.
 */
function aussie_lap_facebook_handle_public_confirmation() {

    $request_method = isset($_SERVER['REQUEST_METHOD']) &&
        is_string($_SERVER['REQUEST_METHOD'])
        ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))
        : '';

    if ($request_method !== 'POST') {
        wp_die('Invalid request method.');
    }

    if (!current_user_can('manage_options')) {
        wp_die('You are not permitted to perform this action.');
    }

    $post_id = isset($_POST['post_id']) && is_scalar($_POST['post_id'])
        ? absint(wp_unslash($_POST['post_id']))
        : 0;

    if (!$post_id) {
        wp_die('Invalid Trip Update.');
    }

    if (!current_user_can('edit_post', $post_id)) {
        wp_die('You cannot edit this Trip Update.');
    }

    $nonce = isset($_POST['aussie_lap_public_confirm_nonce']) && is_scalar($_POST['aussie_lap_public_confirm_nonce'])
        ? sanitize_text_field(wp_unslash($_POST['aussie_lap_public_confirm_nonce']))
        : '';

    if (
        !wp_verify_nonce(
            $nonce,
            'aussie_lap_public_confirm_' . $post_id
        )
    ) {
        wp_die('Security verification failed. Please try again.');
    }

    $confirmation_token = isset($_POST['confirmation_token']) &&
        is_scalar($_POST['confirmation_token'])
        ? sanitize_text_field(wp_unslash($_POST['confirmation_token']))
        : '';

    if ($confirmation_token === '') {
        wp_die('Missing confirmation token.');
    }

    $transient_name = 'aussie_lap_fb_public_confirm_' .
        $confirmation_token;

    $confirmation = get_transient($transient_name);

    if (
        !is_array($confirmation) ||
        empty($confirmation['user_id']) ||
        empty($confirmation['post_id']) ||
        (int) $confirmation['user_id'] !== get_current_user_id() ||
        (int) $confirmation['post_id'] !== $post_id
    ) {
        wp_die(
            'This public publishing confirmation has expired or has already been used.'
        );
    }

    // Use a unique plugin-specific namespace for confirmation claims.
    $claim_prefix = 'noiesmo_adventure_manager_fb_confirm_claim_';

    // Remove expired confirmation claims.
    aussie_lap_facebook_cleanup_expired_claims();

    // Use a namespaced hash so public and test confirmations cannot collide.
    $claim_name = $claim_prefix .
        hash('sha256', 'public:' . $confirmation_token);

    if (
        !add_option(
            $claim_name,
            (string) time(),
            '',
            false
        )
    ) {
        wp_die(
            'This public publishing confirmation has already been submitted or is being processed.'
        );
    }

    delete_transient($transient_name);

    $lock_token = aussie_lap_facebook_acquire_publish_lock(
        $post_id
    );

    if (!$lock_token) {
        wp_die(
            'The publishing lock could not be acquired. No Facebook request was made. Please return to the Trip Update and check its status.'
        );
    }

    $result = aussie_lap_facebook_check_publish_eligibility(
        $post_id,
        $lock_token
    );

    if ($result['eligible']) {

        $message = get_post_meta(
            $post_id,
            '_lap_update_fb_message',
            true
        );

        $api_result = aussie_lap_facebook_create_public_post(
            $message,
            $post_id
        );
        $result['status'] = $api_result['status'];
        $result['post_id'] = $api_result['post_id'];
        $result['error'] = $api_result['error'];

        if ($api_result['status'] === 'published') {

            $recorded = aussie_lap_facebook_record_publish_success(
                $post_id,
                $api_result['post_id'],
                true
            );

            if (!$recorded) {
                $result['status'] = 'uncertain';
                $result['error'] = 'Facebook returned a post ID, but WordPress could not safely record it. Do not retry. Check the Facebook Page and Trip Update before taking further action.';
            }

        } elseif ($api_result['status'] === 'failed') {

            aussie_lap_facebook_record_publish_failure(
                $post_id,
                $api_result['error']
            );

        } else {

            aussie_lap_facebook_record_publish_uncertain(
                $post_id,
                $api_result['error']
            );
        }

    } else {

        $result['status'] = 'blocked';
        $result['post_id'] = '';
        $result['error'] = implode(' ', $result['errors']);
    }

    aussie_lap_facebook_release_publish_lock(
        $post_id,
        $lock_token
    );

    $result_name = 'aussie_lap_fb_public_result_' .
        get_current_user_id() . '_' . $post_id;

    set_transient(
        $result_name,
        $result,
        5 * MINUTE_IN_SECONDS
    );

    $confirmation_status = isset($result['status'])
        ? $result['status']
        : 'blocked';

    $redirect_url = add_query_arg(
        array(
            'page' => 'aussie-lap-facebook-publish',
            'post_id' => $post_id,
            'public_confirmation' => $confirmation_status,
        ),
        admin_url('admin.php')
    );

    wp_safe_redirect($redirect_url);
    exit;
}

add_action(
    'admin_post_aussie_lap_fb_public_confirm',
    'aussie_lap_facebook_handle_public_confirmation'
);

/**
 * Register the Facebook publishing confirmation page.
 */
function aussie_lap_facebook_publishing_confirmation_menu() {

    add_submenu_page(
        'aussie-lap-manager',
        'Facebook Publishing',
        'Facebook Publishing',
        'manage_options',
        'aussie-lap-facebook-publish',
        'aussie_lap_facebook_publishing_confirmation_page'
    );
}
add_action(
    'admin_menu',
    'aussie_lap_facebook_publishing_confirmation_menu',
    25
);


/**
 * Display the Facebook publishing dashboard.
 *
 * This dashboard is for local preparation and review only.
 * It does not contact Facebook.
 */
function aussie_lap_facebook_render_dashboard() {

    echo '<h1>Facebook Publishing Dashboard</h1>';

    // Load available Adventures.
    $adventures = get_posts(array(
        'post_type'      => 'lap_adventure',
        'post_status'    => array('publish', 'draft', 'private'),
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ));

    // Read selected Adventure.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only GET parameter; scalar value is unslashed and validated below.
    $raw_selected_adventure_id = $_GET['adventure_id'] ?? '';
    $selected_adventure_id = is_scalar($raw_selected_adventure_id)
        ? absint(wp_unslash($raw_selected_adventure_id))
        : 0;

    if (
        $selected_adventure_id &&
        get_post_type($selected_adventure_id) !== 'lap_adventure'
    ) {
        $selected_adventure_id = 0;
    }

    // Adventure selector.
    echo '<form method="get" class="lap-fb-adventure-filter">';

    echo '<input type="hidden" name="page" value="aussie-lap-facebook-publish">';

    echo '<label for="facebook_adventure_id"><strong>Select Adventure:</strong></label> ';

    echo '<select name="adventure_id" id="facebook_adventure_id">';

    echo '<option value="0">Select an Adventure</option>';

    foreach ($adventures as $adventure) {

        echo '<option value="' . esc_attr($adventure->ID) . '" ' .
            selected($selected_adventure_id, $adventure->ID, false) . '>';

        echo esc_html($adventure->post_title);

        echo '</option>';
    }

    echo '</select> ';

    submit_button('Load Adventure', 'secondary', 'submit', false);

    echo '</form>';

    if (!$selected_adventure_id) {

        echo '<p>Select an Adventure to view its Facebook publishing dashboard.</p>';

        return;
    }

    // Display the Facebook Page configured for this Adventure.
    $facebook_page_name = get_post_meta(
        $selected_adventure_id,
        '_lap_fb_page_name',
        true
    );

    echo '<p><strong>Facebook Page:</strong> ';
    echo esc_html($facebook_page_name ?: 'Not connected');
    echo '</p>';

    echo '<div class="notice notice-info"><p>';
    echo '<strong>Facebook publishing is enabled.</strong> ';
    echo 'You can create unpublished test posts, which will not appear in the public Page feed, ';
    echo 'or choose to publish a Trip Update publicly to your Facebook Page. ';
    echo 'Public publishing requires a separate final confirmation.';
    echo '</p></div>';

    // Load only Trip Updates assigned to this Adventure.
    $updates = new WP_Query(array(
        'post_type'      => 'lap_update',
        'post_status'    => 'any',
        'posts_per_page' => -1,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'meta_query'     => array(
            array(
                'key'     => '_lap_adventure_id',
                'value'   => $selected_adventure_id,
                'compare' => '=',
            ),
        ),
    ));

    if (!$updates->have_posts()) {

        echo '<p>No Trip Updates were found for this Adventure.</p>';

        wp_reset_postdata();

        return;
    }

    echo '<table class="widefat striped">';
    echo '<thead><tr>';
    echo '<th>Trip Update</th>';
    echo '<th>Website Status</th>';
    echo '<th>Facebook Sharing</th>';
    echo '<th>Facebook Status</th>';
    echo '<th>Action</th>';
    echo '</tr></thead><tbody>';

    while ($updates->have_posts()) {

        $updates->the_post();

        $post_id = get_the_ID();

        $share_enabled = get_post_meta(
            $post_id,
            '_lap_update_fb_share_enabled',
            true
        );

        $facebook_post_id = get_post_meta(
            $post_id,
            '_lap_update_fb_post_id',
            true
        );

        $publish_status = get_post_meta(
            $post_id,
            '_lap_update_fb_publish_status',
            true
        );

        echo '<tr>';

        echo '<td><strong>' . esc_html(get_the_title()) . '</strong>';
        echo '<br><small>' . esc_html(get_the_date()) . '</small></td>';

        echo '<td>' . esc_html(get_post_status($post_id)) . '</td>';

        echo '<td>' . (
            $share_enabled === '1' ? 'Selected' : 'Not selected'
        ) . '</td>';

        echo '<td>';

        if ($publish_status === 'uncertain') {

            echo '<strong class="lap-fb-status-uncertain">Upload result uncertain</strong>';
            echo '<br><small>Check Facebook before attempting another upload.</small>';

        } elseif ($facebook_post_id && $publish_status === 'unpublished_test') {

            echo '<strong class="lap-fb-status-uncertain">Unpublished test post</strong>';
            echo '<br><small>Post ID: ';
            echo esc_html($facebook_post_id) . '</small>';

        } elseif ($facebook_post_id) {

            echo '<strong class="lap-fb-status-published">Published</strong>';
            echo '<br><small>Post ID: ';
            echo esc_html($facebook_post_id) . '</small>';

        } elseif ($publish_status === 'failed') {

            echo '<strong class="lap-fb-status-failed">Publishing failed</strong>';

        } else {

            echo '<strong class="lap-fb-status-failed">Not published</strong>';
        }

        echo '</td>';

        $review_url = add_query_arg(
            array(
                'page'         => 'aussie-lap-facebook-publish',
                'post_id'      => $post_id,
                'adventure_id' => $selected_adventure_id,
            ),
            admin_url('admin.php')
        );

        echo '<td><a class="button" href="' .
            esc_url($review_url) . '">Review</a></td>';

        echo '</tr>';
    }

    echo '</tbody></table>';

    wp_reset_postdata();
}


/**
 * Display the Facebook publishing confirmation page.
 *
 * This page validates and previews an update only.
 * It does not publish anything to Facebook.
 */
function aussie_lap_facebook_publishing_confirmation_page() {

    if (!current_user_can('manage_options')) {
        wp_die('You are not permitted to access this page.');
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only GET parameter; scalar value is unslashed and validated below.
    $raw_confirmation_post_id = $_GET['post_id'] ?? '';
    $post_id = is_scalar($raw_confirmation_post_id)
        ? absint(wp_unslash($raw_confirmation_post_id))
        : 0;

    echo '<div class="wrap">';

    if ($post_id < 1) {
        aussie_lap_facebook_render_dashboard();
        echo '</div>';
        return;
    }
    echo '<h1>Facebook Publishing Confirmation</h1>';
// Display the result of a previous public publishing attempt.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only status parameter; scalar value is unslashed and sanitised below.
$raw_public_confirmation = $_GET['public_confirmation'] ?? '';
if (is_scalar($raw_public_confirmation) && $raw_public_confirmation !== '') {

    $public_confirmation_status = sanitize_key(
        wp_unslash($raw_public_confirmation)
    );

    $public_result_name = 'aussie_lap_fb_public_result_' .
        get_current_user_id() . '_' . $post_id;

    $public_confirmation_result = get_transient($public_result_name);

    if ($public_confirmation_result) {

        delete_transient($public_result_name);

        if ($public_confirmation_status === 'published') {

            echo '<div class="notice notice-success"><p>';
            echo '<strong>Facebook post published successfully.</strong>';
            echo '</p></div>';

            echo '<p>Your message has been publicly published on your Facebook Page.</p>';

            if (!empty($public_confirmation_result['post_id'])) {
                echo '<p><strong>Facebook Post ID:</strong> ';
                echo esc_html($public_confirmation_result['post_id']) . '</p>';
            }

            echo '<p>This Trip Update cannot be used for another Facebook post.</p>';

        } elseif ($public_confirmation_status === 'uncertain') {

            echo '<div class="notice notice-error"><p>';
            echo '<strong>Facebook publishing result is uncertain.</strong>';
            echo '</p></div>';

            echo '<p>' . esc_html($public_confirmation_result['error'] ?? '') . '</p>';
            echo '<p><strong>Do not retry.</strong> Check the Facebook Page before taking any further action.</p>';

        } elseif ($public_confirmation_status === 'failed') {

            echo '<div class="notice notice-error"><p>';
            echo '<strong>Facebook rejected the public post.</strong>';
            echo '</p></div>';

            echo '<p>' . esc_html($public_confirmation_result['error'] ?? '') . '</p>';

        } else {

            echo '<div class="notice notice-error"><p>';
            echo '<strong>Public publishing was blocked.</strong>';
            echo '</p>';

            $public_display_errors = !empty($public_confirmation_result['errors'])
                ? $public_confirmation_result['errors']
                : array($public_confirmation_result['error'] ?? 'The update could not be processed.');

            echo '<ul>';
            foreach ($public_display_errors as $error) {
                echo '<li>' . esc_html($error) . '</li>';
            }
            echo '</ul></div>';
        }

        echo '<p><a class="button button-primary" href="' .
            esc_url(get_edit_post_link($post_id)) .
            '">Return to Trip Update</a></p>';
        echo '</div>';
        return;
    }
}

// Display the result of a previous confirmation attempt.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only status parameter; scalar value is unslashed and sanitised below.
$raw_confirmation = $_GET['confirmation'] ?? '';
if (is_scalar($raw_confirmation) && $raw_confirmation !== '') {

    $confirmation_status = sanitize_key(
        wp_unslash($raw_confirmation)
    );

    $result_name = 'aussie_lap_fb_result_' .
        get_current_user_id() . '_' .
        $post_id;

    $confirmation_result = get_transient($result_name);

    if ($confirmation_result) {

        delete_transient($result_name);

        if ($confirmation_status === 'unpublished_test') {

            echo '<div class="notice notice-success"><p>';
            echo '<strong>Unpublished Facebook test post created successfully.</strong>';
            echo '</p></div>';

            echo '<p>The post has been created on your Facebook Page, ';
            echo 'but it has <strong>not been publicly published</strong>.</p>';

            if (!empty($confirmation_result['post_id'])) {
                echo '<p><strong>Facebook Post ID:</strong> ';
                echo esc_html($confirmation_result['post_id']) . '</p>';
            }

            echo '<p>You cannot reuse this Trip Update for another Facebook post.</p>';

        } elseif ($confirmation_status === 'uncertain') {

            echo '<div class="notice notice-error"><p>';
            echo '<strong>Facebook upload result is uncertain.</strong>';
            echo '</p></div>';

            echo '<p>' . esc_html($confirmation_result['error'] ?? '') . '</p>';
            echo '<p><strong>Do not retry.</strong> Check the Facebook Page ';
            echo 'before taking any further action.</p>';

        } elseif ($confirmation_status === 'failed') {

            echo '<div class="notice notice-error"><p>';
            echo '<strong>Facebook rejected the test post.</strong>';
            echo '</p></div>';

            echo '<p>' . esc_html($confirmation_result['error'] ?? '') . '</p>';

        } else {

            echo '<div class="notice notice-error"><p>';
            echo '<strong>Confirmation blocked.</strong>';
            echo '</p>';

            $display_errors = !empty($confirmation_result['errors'])
                ? $confirmation_result['errors']
                : array($confirmation_result['error'] ?? 'The update could not be processed.');

            echo '<ul>';
            foreach ($display_errors as $error) {
                echo '<li>' . esc_html($error) . '</li>';
            }
            echo '</ul></div>';
        }
    }
}

if (
    isset($confirmation_status) &&
    $confirmation_status === 'unpublished_test' &&
    !empty($confirmation_result)
) {
    echo '<p><a class="button button-primary" href="' .
        esc_url(get_edit_post_link($post_id)) .
        '">Return to Trip Update</a></p>';
    echo '</div>';
    return;
}

    $post = get_post($post_id);

    if (!$post || $post->post_type !== 'lap_update') {
        echo '<div class="notice notice-error"><p>';
        echo 'Invalid Trip Update.';
        echo '</p></div>';
        echo '</div>';
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        echo '<div class="notice notice-error"><p>';
        echo 'You cannot edit this Trip Update.';
        echo '</p></div>';
        echo '</div>';
        return;
    }

    $share_enabled = get_post_meta(
        $post_id,
        '_lap_update_fb_share_enabled',
        true
    );

    $message = get_post_meta(
        $post_id,
        '_lap_update_fb_message',
        true
    );

    $facebook_post_id = get_post_meta(
        $post_id,
        '_lap_update_fb_post_id',
        true
    );

    $publish_status = get_post_meta(
        $post_id,
        '_lap_update_fb_publish_status',
        true
    );

    if ($facebook_post_id && $publish_status === 'unpublished_test') {
        echo '<div class="notice notice-success"><p>';
        echo '<strong>Unpublished Facebook test post already created.</strong>';
        echo '</p></div>';
        echo '<p>This post exists on your Facebook Page but has not been publicly published.</p>';
        echo '<p><strong>Facebook Post ID:</strong> ' .
            esc_html($facebook_post_id) . '</p>';
        echo '<p>This Trip Update cannot be reused for another Facebook post.</p>';
        echo '<p><a class="button button-primary" href="' .
            esc_url(get_edit_post_link($post_id)) .
            '">Return to Trip Update</a></p>';
        echo '</div>';
        return;
    }

	$adventure_id = absint(get_post_meta(
	    $post_id,
	    '_lap_adventure_id',
	    true
	));

	$trip_details = function_exists('aussie_lap_get_trip_details')
	    ? aussie_lap_get_trip_details($adventure_id)
	    : array();

	$facebook_page_name = get_post_meta(
	    $adventure_id,
	    '_lap_fb_page_name',
	    true
	);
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

    $errors = array();

    if ($post->post_status !== 'publish') {
        $errors[] = 'The Trip Update must first be published on your website.';
    }

    if ($share_enabled !== '1') {
        $errors[] = 'Facebook sharing has not been selected for this update.';
    }

    if (trim($message) === '') {
        $errors[] = 'The Facebook message is empty.';
    }

    if ($facebook_post_id) {
        $errors[] = 'A Facebook post has already been created for this Trip Update. It cannot be reused.';
    }

    if ($publish_status === 'uncertain') {
        $errors[] = 'The previous Facebook upload has an uncertain result. Check the Facebook Page before attempting another upload.';
    }

    if (!empty($errors)) {

        echo '<div class="notice notice-error"><p>';
        echo '<strong>This update is not ready for Facebook.</strong>';
        echo '</p><ul>';

        foreach ($errors as $error) {
            echo '<li>' . esc_html($error) . '</li>';
        }

        echo '</ul></div>';

    } else {

        echo '<div class="notice notice-warning"><p>';
        echo '<strong>Ready to create an unpublished Facebook test post.</strong>';
        echo '</p></div>';

        echo '<p><strong>Important:</strong> This action sends the message to Facebook ';
        echo 'as an unpublished post. It will not appear in the public Page feed. ';
        echo 'Review the exact message below before proceeding.</p>';

       echo '<h2>Facebook Page</h2>';
	echo '<p>' . esc_html(
	    $facebook_page_name ?: 'Not connected'
	) . '</p>';
        echo '<h2>Message to be published</h2>';

        echo '<div class="lap-fb-message-preview">';
        echo esc_html($message);
        echo '</div>';

        echo '<p><strong>Website destination:</strong><br>';
        echo '<a href="' . esc_url($trip_updates_url) . '" target="_blank" rel="noopener">';
        echo esc_html($trip_updates_url) . '</a></p>';

        echo '<p><strong>Publishing status:</strong> Not yet sent to Facebook</p>';

        echo '<p>';
        echo 'Clicking the confirmation button will contact Facebook and ';
        echo 'create an unpublished test post only. It will not publish publicly.';
        echo '</p>';
        // Create a temporary confirmation token.
        $confirmation_token = wp_generate_password(48, false, false);

        $confirmation_transient = 'aussie_lap_fb_confirm_' .
            $confirmation_token;

        set_transient(
            $confirmation_transient,
            array(
                'user_id' => get_current_user_id(),
                'post_id' => $post_id,
            ),
            10 * MINUTE_IN_SECONDS
        );

        // Display the local confirmation form.
        echo '<hr>';
        echo '<h2>Final Safety Check</h2>';

        echo '<p>After you confirm, WordPress will recheck eligibility and ';
        echo 'send the exact message shown above to Facebook as an unpublished ';
        echo 'test post. This action cannot be undone from this screen.</p>';

        echo '<form method="post" action="' .
            esc_url(admin_url('admin-post.php')) . '">';

        echo '<input type="hidden" name="action" value="aussie_lap_fb_confirm">';

        echo '<input type="hidden" name="post_id" value="' .
            esc_attr($post_id) . '">';

        echo '<input type="hidden" name="confirmation_token" value="' .
            esc_attr($confirmation_token) . '">';

        wp_nonce_field(
            'aussie_lap_confirm_' . $post_id,
            'aussie_lap_confirm_nonce'
        );

        echo '<p><button type="submit" class="button button-primary">';
        echo 'Create Unpublished Facebook Test Post';
        echo '</button></p>';

        echo '</form>';

        // Separate public publishing confirmation form.
        $public_confirmation_token = wp_generate_password(48, false, false);

        $public_confirmation_transient = 'aussie_lap_fb_public_confirm_' .
            $public_confirmation_token;

        set_transient(
            $public_confirmation_transient,
            array(
                'user_id' => get_current_user_id(),
                'post_id' => $post_id,
            ),
            10 * MINUTE_IN_SECONDS
        );

        echo '<hr>';
        echo '<h2>Public Facebook Publishing</h2>';

        echo '<div class="aussie-lap-public-warning lap-fb-public-warning"><p>';
        echo '<strong>Warning: This option publishes the message publicly.</strong> ';
        echo 'It will appear on your Facebook Page and may be visible to the public.';
        echo '</p></div>';

        echo '<p>Review the exact message that will be publicly published:</p>';

        echo '<div class="lap-fb-message-preview">';
        echo esc_html($message);
        echo '</div>';

        echo '<p><strong>Destination Page:</strong><br>';
	echo esc_html(
	    $facebook_page_name ?: 'Not connected'
	);
	echo '</p>';
        echo '<p><strong>Final confirmation:</strong> Clicking the button below ';
        echo 'will send this exact message to Facebook for public publishing. ';
        echo 'This action cannot be undone from WordPress.</p>';

        echo '<form method="post" action="' .
            esc_url(admin_url('admin-post.php')) . '">';

        echo '<input type="hidden" name="action" value="aussie_lap_fb_public_confirm">';

        echo '<input type="hidden" name="post_id" value="' .
            esc_attr($post_id) . '">';

        echo '<input type="hidden" name="confirmation_token" value="' .
            esc_attr($public_confirmation_token) . '">';

        wp_nonce_field(
            'aussie_lap_public_confirm_' . $post_id,
            'aussie_lap_public_confirm_nonce'
        );

        echo '<p><button type="submit" class="button button-primary">';
        echo 'Publish Publicly to Facebook';
        echo '</button></p>';

        echo '</form>';

    }

    echo '<p><a class="button" href="' .
        esc_url(get_edit_post_link($post_id)) .
        '">Return to Trip Update</a></p>';

    echo '</div>';
}

/**
 * Remove expired Facebook confirmation claim records.
 *
 * Claims older than 15 minutes are no longer valid.
 * This function only removes local WordPress options.
 */
function aussie_lap_facebook_cleanup_expired_claims() {

    global $wpdb;

    $claim_prefix = 'noiesmo_adventure_manager_fb_confirm_claim_';

    $expired_claims_query = $wpdb->prepare(
        "SELECT option_name
         FROM {$wpdb->options}
         WHERE option_name LIKE %s
         AND CAST(option_value AS UNSIGNED) < %d",
        $wpdb->esc_like($claim_prefix) . '%',
        time() - 15 * MINUTE_IN_SECONDS
    );

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- This scheduled cleanup uses a prepared options-table query; delete_option() handles cache invalidation.
    $expired_claims = $wpdb->get_col($expired_claims_query);

    foreach ($expired_claims as $claim_name) {
        delete_option($claim_name);
    }
}

/**
 * Schedule daily cleanup if it is not already scheduled.
 */
function aussie_lap_facebook_schedule_claim_cleanup() {

    if (!wp_next_scheduled('aussie_lap_fb_cleanup_expired_claims')) {

        wp_schedule_event(
            time() + 300,
            'daily',
            'aussie_lap_fb_cleanup_expired_claims'
        );
    }
}
add_action(
    'init',
    'aussie_lap_facebook_schedule_claim_cleanup'
);

/**
 * Run the scheduled cleanup.
 */
add_action(
    'aussie_lap_fb_cleanup_expired_claims',
    'aussie_lap_facebook_cleanup_expired_claims'
);

/**
 * Clear the scheduled event when the main plugin is deactivated.
 */
function aussie_lap_facebook_unschedule_claim_cleanup() {

    wp_clear_scheduled_hook(
        'aussie_lap_fb_cleanup_expired_claims'
    );
}

register_deactivation_hook(
  dirname(__FILE__) . '/trip-manager.php',
  'aussie_lap_facebook_unschedule_claim_cleanup'
);
