<?php
/**
 * Native Facebook Page Feed.
 *
 * Uses the existing Facebook connection and token-file configuration.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Resolve a feed name to its configured Facebook connection.
 */
function aussie_lap_fb_feed_connection($feed_name) {

    if (
        !defined('AUSSIE_LAP_FACEBOOK_FEEDS') ||
        !is_array(AUSSIE_LAP_FACEBOOK_FEEDS)
    ) {
        return new WP_Error(
            'missing_feed_config',
            'Facebook feeds have not been configured.'
        );
    }

    $adventure_slug = AUSSIE_LAP_FACEBOOK_FEEDS[$feed_name] ?? '';

    if (!$adventure_slug) {
        return new WP_Error(
            'invalid_feed',
            'Facebook feed configuration not found.'
        );
    }

    $adventure = get_page_by_path(
        $adventure_slug,
        OBJECT,
        'lap_adventure'
    );

    if (
        !$adventure ||
        $adventure->post_status !== 'publish'
    ) {
        return new WP_Error(
            'missing_adventure',
            'The configured Adventure could not be found.'
        );
    }

    return aussie_lap_get_facebook_adventure_connection(
        $adventure->ID
    );
}


/**
 * Retrieve Facebook Page posts.
 *
 * Successful responses are cached for 15 minutes.
 */
function aussie_lap_fb_feed_get_posts($connection) {

    $page_id = $connection['page_id'];

    $cache_key = 'aussie_lap_fb_feed_' . md5($page_id);

    $cached = get_transient($cache_key);

    if ($cached !== false && is_array($cached)) {
        return $cached;
    }

    $fields = implode(',', array(
        'id',
        'message',
        'created_time',
        'permalink_url',
        'full_picture',
        'attachments{media_type,type,url,media,subattachments,description,target}',
    ));

    $url = add_query_arg(
        array(
            'fields' => $fields,
            'limit'  => 100,
            'access_token' => $connection['access_token'],
        ),
        'https://graph.facebook.com/v27.0/' .
        rawurlencode($page_id) . '/posts'
    );

    $response = wp_remote_get(
        $url,
        array(
            'timeout' => 25,
        )
    );

    if (is_wp_error($response)) {
        return $response;
    }

    $status = wp_remote_retrieve_response_code($response);

    $result = json_decode(
        wp_remote_retrieve_body($response),
        true
    );

    if (
        $status !== 200 ||
        !is_array($result) ||
        !isset($result['data']) ||
        !is_array($result['data'])
    ) {
        return new WP_Error(
            'facebook_feed_error',
            'Facebook posts could not be retrieved.'
        );
    }

    $posts = $result['data'];

    set_transient(
        $cache_key,
        $posts,
        15 * MINUTE_IN_SECONDS
    );

    return $posts;
}


/**
 * Extract photo and video attachments from a post.
 */
function aussie_lap_fb_feed_extract_media($attachments) {

    $media = array(
        'images' => array(),
        'videos' => array(),
    );

    if (empty($attachments['data'])) {
        return $media;
    }

    foreach ($attachments['data'] as $attachment) {

        $type = $attachment['media_type'] ??
                $attachment['type'] ?? '';

        if ($type === 'video') {

            $source = $attachment['media']['source'] ?? '';

            if ($source) {
                $media['videos'][] = esc_url_raw($source);
            }

            continue;
        }

        $image = $attachment['media']['image']['src'] ?? '';

        if ($image) {
            $media['images'][] = esc_url_raw($image);
        }

        if (!empty($attachment['subattachments']['data'])) {

            $nested = aussie_lap_fb_feed_extract_media(
                array(
                    'data' => $attachment['subattachments']['data'],
                )
            );

            $media['images'] = array_merge(
                $media['images'],
                $nested['images']
            );

            $media['videos'] = array_merge(
                $media['videos'],
                $nested['videos']
            );
        }
    }

    // Remove duplicate images while ignoring Facebook's changing URL parameters.
    $unique_images = array();
    $seen_images = array();

    foreach ($media['images'] as $image_url) {
        $image_path = strtok($image_url, '?');

        if (!isset($seen_images[$image_path])) {
            $seen_images[$image_path] = true;
            $unique_images[] = $image_url;
        }
    }

    $media['images'] = $unique_images;
    $media['videos'] = array_values(array_unique($media['videos']));

    return $media;
}
/**
 * Render a Facebook feed.
 *
 * Shortcode:
 * [aussie_lap_facebook_feed page="feed-name"]
 */
function aussie_lap_facebook_feed_shortcode($atts) {

    $atts = shortcode_atts(
        array(
            'page' => '',
        ),
        $atts,
        'aussie_lap_facebook_feed'
    );

    $feed_name = sanitize_key($atts['page']);

    if (!$feed_name) {
        return '';
    }

    $connection = aussie_lap_fb_feed_connection($feed_name);

    if (is_wp_error($connection)) {
        return '<p class="aussie-lap-fb-error">' .
            esc_html('Facebook feed is currently unavailable.') .
            '</p>';
    }

    $posts = aussie_lap_fb_feed_get_posts($connection);

    if (is_wp_error($posts)) {
        return '<p class="aussie-lap-fb-error">' .
            esc_html('Facebook posts could not currently be loaded.') .
            '</p>';
    }

    if (empty($posts)) {
        return '<p class="aussie-lap-fb-empty">' .
            esc_html('There are currently no Facebook posts.') .
            '</p>';
    }

    ob_start();
    ?>

    <div class="aussie-lap-facebook-feed">

        <?php foreach ($posts as $post) :

            $message = $post['message'] ?? '';
            $created = $post['created_time'] ?? '';
            $permalink = $post['permalink_url'] ?? '';

            $timestamp = $created
                ? strtotime($created)
                : false;

            $date = $timestamp
                ? wp_date(
                    get_option('date_format') . ' ' .
                    get_option('time_format'),
                    $timestamp
                )
                : '';

            $attachments = $post['attachments'] ?? array();

            $media = aussie_lap_fb_feed_extract_media(
                $attachments
            );

            $images = $media['images'];

            if (!empty($post['full_picture'])) {
                array_unshift(
                    $images,
                    esc_url_raw($post['full_picture'])
                );
            }

            // Remove duplicate Facebook images, ignoring signed URL parameters.
            $unique_images = array();
            $seen_images = array();

            foreach ($images as $image_url) {
                $parts = wp_parse_url($image_url);

                $image_key = strtolower(
                    ($parts['host'] ?? '') . ($parts['path'] ?? $image_url)
                );

                if (!isset($seen_images[$image_key])) {
                    $seen_images[$image_key] = true;
                    $unique_images[] = $image_url;
                }
            }

            $images = $unique_images;

        ?>

            <article class="aussie-lap-fb-card">

                <div class="aussie-lap-fb-card-header">

                    <span class="aussie-lap-fb-page-name">
                        <?php echo esc_html($connection['page_name']); ?>
                    </span>

                    <?php if ($date) : ?>
                        <time
                            class="aussie-lap-fb-date"
                            datetime="<?php echo esc_attr($created); ?>"
                        >
                            <?php echo esc_html($date); ?>
                        </time>
                    <?php endif; ?>

                </div>

                <?php if ($message) : ?>

                    <div class="aussie-lap-fb-message">
                        <?php echo nl2br(esc_html($message)); ?>
                    </div>

                <?php endif; ?>

                <?php if (!empty($images)) : ?>

                    <div class="aussie-lap-fb-images">

                        <?php foreach ($images as $image) : ?>

                            <a
                                href="<?php echo esc_url($permalink); ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <img
                                    src="<?php echo esc_url($image); ?>"
                                    alt="<?php echo esc_attr('Facebook post image'); ?>"
                                    loading="lazy"
                                >
                            </a>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

                <?php if (!empty($media['videos'])) : ?>

                    <div class="aussie-lap-fb-videos">

                        <?php foreach ($media['videos'] as $video) : ?>

                            <video controls preload="metadata">
                                <source src="<?php echo esc_url($video); ?>">
                            </video>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

                <?php if ($permalink) : ?>

                    <div class="aussie-lap-fb-footer">

                        <a
                            href="<?php echo esc_url($permalink); ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            View original Facebook post →
                        </a>

                    </div>

                <?php endif; ?>

            </article>

        <?php endforeach; ?>

    </div>

    <?php

    return ob_get_clean();
}

add_shortcode(
    'aussie_lap_facebook_feed',
    'aussie_lap_facebook_feed_shortcode'
);
