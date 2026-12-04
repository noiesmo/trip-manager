<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register private Trip Photos management.
 * Only administrators (manage_options) can manage photo entries.
 */
function aussie_lap_register_photo_post_type() {

    register_post_type('lap_photo', array(

	'labels' => array(
            'name'               => 'Trip Photos / Videos',
            'singular_name'      => 'Trip Photo / Video',
            'add_new_item'       => 'Add Trip Photo / Video',
	    'add_new'             => 'Add Trip Photo / Video',
            'edit_item'          => 'Edit Trip Photo / Video',
            'new_item'           => 'New Trip Photo / Video',
            'view_item'          => 'View Trip Photo / Video',
            'search_items'       => 'Search Trip Photos / Videos',
            'not_found'          => 'No trip photos or videos found',
            'menu_name'          => 'Trip Photos / Videos',
        ),

        'public'              => false,
        'publicly_queryable'  => false,
        'show_ui'             => true,
        'show_in_menu'        => 'aussie-lap-manager',
        'show_in_rest'        => false,

        'supports'            => array(
            'title',
            'editor',
            'excerpt',
            'thumbnail'
        ),

        'has_archive'         => false,
        'rewrite'             => false,

        'capability_type'     => array('lap_photo', 'lap_photos'),
        'map_meta_cap'        => true,
    ));

    // Grant photo management permissions to administrators only.
    $admin_role = get_role('administrator');

    if ($admin_role) {
        $photo_caps = array(
            'edit_lap_photo',
            'read_lap_photo',
            'delete_lap_photo',
            'edit_lap_photos',
            'edit_others_lap_photos',
            'publish_lap_photos',
            'read_private_lap_photos',
            'delete_lap_photos',
            'delete_private_lap_photos',
            'delete_published_lap_photos',
            'delete_others_lap_photos',
            'edit_private_lap_photos',
            'edit_published_lap_photos',
        );

        foreach ($photo_caps as $cap) {
            $admin_role->add_cap($cap);
        }
    }
}
add_action('init', 'aussie_lap_register_photo_post_type');

/**
 * Photo details box.
 */
function aussie_lap_photo_add_meta_box() {
    add_meta_box(
        'aussie_lap_photo_details',
        'Trip Photo Details',
        'aussie_lap_photo_details_html',
        'lap_photo',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes_lap_photo', 'aussie_lap_photo_add_meta_box');
/**
 * Add Adventure Assignment to the Trip Photo editor.
 */
function aussie_lap_photo_add_adventure_metabox() {

    add_meta_box(
        'aussie_lap_photo_adventure',
        'Adventure Assignment',
        'aussie_lap_photo_adventure_html',
        'lap_photo',
        'side',
        'high'
    );
}
add_action('add_meta_boxes_lap_photo', 'aussie_lap_photo_add_adventure_metabox');


/**
 * Display the Adventure Assignment selector.
 */
function aussie_lap_photo_adventure_html($post) {

    wp_nonce_field(
        'aussie_lap_save_photo_adventure',
        'aussie_lap_photo_adventure_nonce'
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
        <label for="lap_photo_adventure_id">
            <strong>Belongs to Adventure</strong>
        </label>
    </p>

    <select name="lap_photo_adventure_id" id="lap_photo_adventure_id"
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
            Create an Adventure before adding photos or videos.
        </p>
    <?php else : ?>
        <p class="description">
            Select which Adventure this photo or video belongs to.
        </p>
    <?php endif; ?>

    <?php
}


/**
 * Save the Adventure Assignment for a Trip Photo.
 */
function aussie_lap_save_photo_adventure($post_id) {

    if (!isset($_POST['aussie_lap_photo_adventure_nonce'])) {
        return;
    }

    if (!wp_verify_nonce(
        sanitize_text_field(wp_unslash($_POST['aussie_lap_photo_adventure_nonce'])),
        'aussie_lap_save_photo_adventure'
    )) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (wp_is_post_revision($post_id)) {
        return;
    }

    if (get_post_type($post_id) !== 'lap_photo') {
        return;
    }

    if (!current_user_can('manage_options')) {
        return;
    }

    $adventure_id = isset($_POST['lap_photo_adventure_id'])
        ? absint($_POST['lap_photo_adventure_id'])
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
add_action('save_post_lap_photo', 'aussie_lap_save_photo_adventure');


/**
 * Load the WordPress Media Library for Trip Photo editing.
 */
function aussie_lap_photo_admin_scripts($hook) {
    if (!in_array($hook, array('post.php', 'post-new.php'), true)) {
        return;
    }

    $screen = get_current_screen();

    if (!$screen || $screen->post_type !== 'lap_photo') {
        return;
    }

    wp_enqueue_media();

    $script = <<<'JS'
jQuery(function($) {
    var videoFrame;

    $('#lap_photo_select_video').on('click', function(e) {
        e.preventDefault();

        if (videoFrame) {
            videoFrame.open();
            return;
        }

        videoFrame = wp.media({
            title: 'Select or Upload Trip Video',
            button: {
                text: 'Use this video'
            },
            library: {
                type: 'video'
            },
            multiple: false
        });

        videoFrame.on('select', function() {
            var attachment = videoFrame.state().get('selection').first().toJSON();

            if (!attachment.mime || attachment.mime.indexOf('video/') !== 0) {
                alert('Please select a valid video file.');
                return;
            }

            $('#lap_photo_video_id').val(attachment.id);

            var video = $('<video>', {
                controls: true,
                preload: 'metadata',
                css: {
                    maxWidth: '500px',
                    width: '100%'
                }
            });

            video.append($('<source>', {
                src: attachment.url,
                type: attachment.mime
            }));

            $('#lap_photo_video_preview').empty().append(video);

            $('#lap_photo_remove_video').show();
        });

        videoFrame.open();
    });

    $('#lap_photo_remove_video').on('click', function(e) {
        e.preventDefault();

        $('#lap_photo_video_id').val('');
        $('#lap_photo_video_preview').empty();
        $(this).hide();
    });
});
JS;

    wp_add_inline_script('jquery', $script);
}
add_action('admin_enqueue_scripts', 'aussie_lap_photo_admin_scripts');

/**
 * Display photo details fields.
 */
function aussie_lap_photo_details_html($post) {
    wp_nonce_field('aussie_lap_save_photo', 'aussie_lap_photo_nonce');

    $selected_stop = absint(get_post_meta($post->ID, '_lap_photo_stop_id', true));
    $photo_order = get_post_meta($post->ID, '_lap_photo_order', true);
    $video_id = absint(get_post_meta($post->ID, '_lap_photo_video_id', true));
    $video_url = $video_id ? wp_get_attachment_url($video_id) : '';


    if ($photo_order === '') {
        $photo_order = 0;
    }

    $stops = get_posts(array(
        'post_type'      => 'lap_stop',
	'post_status'    => array('publish', 'draft', 'private'),
        'posts_per_page' => -1,
        'meta_key'       => '_lap_day_number',
        'orderby'        => 'meta_value_num',
        'order'          => 'ASC',
    ));


    ?>
    <p>
        <label for="lap_photo_stop"><strong>Itinerary Stop</strong></label><br>
        <select name="lap_photo_stop" id="lap_photo_stop" required style="width:100%;max-width:500px;">
            <option value="">— Select an itinerary stop —</option>
            <?php foreach ($stops as $stop) : ?>
                <option value="<?php echo esc_attr($stop->ID); ?>"
                    <?php selected($selected_stop, $stop->ID); ?>>
                    <?php echo esc_html($stop->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>
        <label for="lap_photo_order"><strong>Display Order</strong></label><br>
        <input type="number" min="0" step="1"
            name="lap_photo_order" id="lap_photo_order"
            value="<?php echo esc_attr($photo_order); ?>"
            style="width:100px;">
        <span class="description">Lower numbers appear first within this stop.</span>
    </p>

    <div class="notice notice-info inline">
        <p><strong>How to add a trip photo or video</strong></p>
        <ol>
            <li>Select the relevant <strong>Itinerary Stop</strong>.</li>
            <li>Give this entry a descriptive title that identifies the photo or video.</li>
            <li>For a photograph, select one image using the <strong>Featured Image</strong> panel on the right.</li>
	    <li>For a video, use <strong>Select or Upload Video</strong> below. Do not set a Featured Image for a video.</li>
            <li>Use the main content editor for a description of the photo or video.</li>
            <li>Use the <strong>Excerpt</strong> field for Trip Notes. These notes will be visible to website visitors.</li>
        </ol>
        <p><strong>Important:</strong> Each entry should contain either a photograph or a video, not both. Create a separate entry for every photo or video.</p>
    </div>

    <hr>

    <p><strong>Trip Video (optional)</strong></p>

    <hr>

    <p>
        <strong>Trip Video</strong>
    </p>

    <input type="hidden"
        name="lap_photo_video_id"
        id="lap_photo_video_id"
        value="<?php echo esc_attr($video_id); ?>">

    <button type="button" class="button" id="lap_photo_select_video">
        Select or Upload Video
    </button>

    <button type="button" class="button" id="lap_photo_remove_video"
        <?php echo $video_id ? '' : 'style="display:none;"'; ?>>
        Remove Video
    </button>

    <div id="lap_photo_video_preview" style="margin-top:12px;">
        <?php if ($video_url) : ?>
            <video controls preload="metadata" style="max-width:500px;width:100%;">
                <source src="<?php echo esc_url($video_url); ?>">
            </video>
        <?php endif; ?>
    </div>
    <p class="description">
        Use the main content editor for the photo description. Use the Excerpt
        field for Trip Notes, which will be visible to website visitors.
    </p>
    <?php
}


/**
 * Save photo details.
 */
function aussie_lap_photo_save_details($post_id) {
    if (
        !isset($_POST['aussie_lap_photo_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['aussie_lap_photo_nonce'])),
            'aussie_lap_save_photo'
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
        get_post_type($post_id) !== 'lap_photo'
    ) {
        return;
    }

    if (!current_user_can('manage_options')) {
        return;
    }

    if (isset($_POST['lap_photo_stop'])) {
        $stop_id = absint($_POST['lap_photo_stop']);

        if (
            $stop_id &&
            aussie_lap_stop_belongs_to_adventure(
                $stop_id,
                get_post_meta($post_id, '_lap_adventure_id', true)
            )
        ) {
            update_post_meta($post_id, '_lap_photo_stop_id', $stop_id);
        } else {
            delete_post_meta($post_id, '_lap_photo_stop_id');
        }

    }

    if (isset($_POST['lap_photo_order'])) {
        update_post_meta(
            $post_id,
            '_lap_photo_order',
            absint($_POST['lap_photo_order'])
        );
    }
	// Save the selected trip video.
	if (isset($_POST['lap_photo_video_id'])) {
	    $video_id = absint($_POST['lap_photo_video_id']);

	    if (
	        $video_id &&
	        get_post_type($video_id) === 'attachment' &&
	        strpos(get_post_mime_type($video_id), 'video/') === 0
	    ) {

		update_post_meta($post_id, '_lap_photo_video_id', $video_id);

                // Videos must not have a Featured Image.
                delete_post_thumbnail($post_id);

	    } else {
	        delete_post_meta($post_id, '_lap_photo_video_id');
	    }
}
}
add_action('save_post_lap_photo', 'aussie_lap_photo_save_details');


/**
 * Public Photo Gallery shortcode.
 * Usage: [aussie_lap_gallery]
 */
function aussie_lap_gallery_shortcode($atts = array()) {

    $atts = shortcode_atts(array(
        'adventure' => '',
        'stop_id'   => 0,
    ), $atts, 'aussie_lap_gallery');

    $adventure_id = function_exists('aussie_lap_get_adventure_id')
        ? aussie_lap_get_adventure_id($atts['adventure'])
        : 0;

    if (!$adventure_id) {
        return '<p>Please select a valid Adventure for this photo gallery.</p>';
    }

    $stop_id = absint($atts['stop_id']);

    if ($stop_id) {
        $stop = get_post($stop_id);

        $stops = (
            $stop &&
            $stop->post_type === 'lap_stop' &&
            $stop->post_status === 'publish' &&
            aussie_lap_stop_belongs_to_adventure($stop_id, $adventure_id)
        ) ? array($stop) : array();

    } else {
        $stops = get_posts(array(
            'post_type'      => 'lap_stop',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'ID',
            'order'          => 'ASC',
            'meta_query'     => array(
                array(
                    'key'     => '_lap_adventure_id',
                    'value'   => $adventure_id,
                    'compare' => '=',
                    'type'    => 'NUMERIC',
                ),
            ),
        ));
    }

    if (empty($stops)) {
        return $stop_id ? '' : '<p>Trip photographs will appear here during this Adventure.</p>';
    }

    ob_start();
    ?>
    <div class="lap-photo-gallery-instance">
    <div class="lap-photo-gallery">
        <?php
        $gallery_has_photos = false;

        // Display quick links to stops that have published photos or videos.
        if (!$stop_id) :
            $gallery_navigation = array();

            foreach ($stops as $nav_stop) {
                $nav_photos = get_posts(array(
                    'post_type'      => 'lap_photo',
                    'post_status'    => 'publish',
                    'posts_per_page' => 1,
                    'meta_query'     => array(
                        'relation' => 'AND',
                        array(
                            'key'     => '_lap_photo_stop_id',
                            'value'   => $nav_stop->ID,
                            'compare' => '=',
                            'type'    => 'NUMERIC',
                        ),
                        array(
                            'key'     => '_lap_adventure_id',
                            'value'   => $adventure_id,
                            'compare' => '=',
                            'type'    => 'NUMERIC',
                        ),
                    ),
                ));

                if (!empty($nav_photos)) {
                    $gallery_navigation[] = $nav_stop;
                }
            }

            if (!empty($gallery_navigation)) :
                ?>
                <nav class="lap-photo-navigation" aria-label="Jump to an itinerary stop">
                    <strong>Jump to itinerary stop:</strong>
                    <div>
                        <?php foreach ($gallery_navigation as $nav_stop) : ?>
                            <a href="#lap-photo-stop-<?php echo esc_attr($nav_stop->ID); ?>">
                                <?php echo esc_html($nav_stop->post_title); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </nav>
                <?php
            endif;
        endif;

        foreach ($stops as $stop) {
            $photos = get_posts(array(
                'post_type'      => 'lap_photo',
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'meta_query'     => array(
                    'relation' => 'AND',
                    array(
                        'key'     => '_lap_photo_stop_id',
                        'value'   => $stop->ID,
                        'compare' => '=',
                        'type'    => 'NUMERIC',
                    ),
                    array(
                        'key'     => '_lap_adventure_id',
                        'value'   => $adventure_id,
                        'compare' => '=',
                        'type'    => 'NUMERIC',
                    ),
                ),
                'meta_key'       => '_lap_photo_order',
                'orderby'        => 'meta_value_num',
                'order'          => 'ASC',
            ));

            if (empty($photos)) {
                continue;
            }

            $gallery_has_photos = true;
            ?>
                <section class="lap-photo-stop"
                    id="lap-photo-stop-<?php echo esc_attr($stop->ID); ?>">

                <?php if ($stop_id): ?>
                    <p class="lap-day-label">Photos for the Day:</p>
                <?php else: ?>
                    <h2><?php echo esc_html($stop->post_title); ?></h2>
                <?php endif; ?>

                <div class="lap-photo-grid">
                <?php foreach ($photos as $photo) :
                    $video_id = absint(get_post_meta($photo->ID, '_lap_photo_video_id', true));
                    $video_url = $video_id ? wp_get_attachment_url($video_id) : '';
                    $video_mime = $video_id ? get_post_mime_type($video_id) : '';

                    $is_video = (
                        $video_url &&
                        strpos($video_mime, 'video/') === 0
                    );

                    $image_id = get_post_thumbnail_id($photo->ID);
                    $full_image = $image_id
                        ? wp_get_attachment_image_url($image_id, 'full')
                        : '';

                    if (!$is_video && !$full_image) {
                        continue;
                    }
                    ?>
                        <article class="lap-photo-card">

                        <?php if ($is_video) : ?>
                            <video class="lap-photo-video"
                                   controls
                                   playsinline
                                   preload="metadata">
                                <source src="<?php echo esc_url($video_url); ?>"
                                        type="<?php echo esc_attr($video_mime); ?>">
                                Your browser does not support video playback.
                            </video>
                        <?php else : ?>
                            <a class="lap-photo-enlarge"
                               href="<?php echo esc_url($full_image); ?>"
                               data-photo-title="<?php echo esc_attr(get_the_title($photo)); ?>"
                               aria-label="<?php echo esc_attr('Enlarge ' . get_the_title($photo)); ?>">
                                <?php
                                echo wp_get_attachment_image(
                                    $image_id,
                                    'medium_large',
                                    false,
                                    array(
                                        'class'   => 'lap-photo-image',
                                        'loading' => 'lazy',
                                    )
                                );
                                ?>
                            </a>
                        <?php endif; ?>

                            <div class="lap-photo-caption">
                                <p class="lap-photo-title"><?php echo esc_html(get_the_title($photo)); ?></p>

                                <?php if (trim($photo->post_content) !== '') : ?>
                                    <div class="lap-photo-description">
                                        <?php echo wp_kses_post(wpautop($photo->post_content)); ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (trim($photo->post_excerpt) !== '') : ?>
                                    <div class="lap-photo-notes">
                                        <p class="lap-day-label">Trip Notes:</p>
                                        <?php echo wp_kses_post(wpautop($photo->post_excerpt)); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php
        }

        if (!$gallery_has_photos && !$stop_id) {
            echo '<p>Trip photographs will appear here during this Adventure.</p>';
        }
        ?>
    </div>

    <dialog class="lap-photo-lightbox" aria-label="Enlarged photograph">
        <button type="button" class="lap-photo-close" aria-label="Close photograph">&times;</button>
        <img src="" alt="">
        <p class="lap-photo-lightbox-title"></p>
    </dialog>

    <script>
    (function () {
        const instance = document.currentScript.parentElement;
        if (!instance) return;

        const gallery = instance.querySelector('.lap-photo-gallery');
        const dialog = instance.querySelector('.lap-photo-lightbox');
        if (!gallery || !dialog) return;

        const dialogImage = dialog.querySelector('img');
        const dialogTitle = dialog.querySelector('.lap-photo-lightbox-title');
        const closeButton = dialog.querySelector('.lap-photo-close');

        gallery.querySelectorAll('.lap-photo-enlarge').forEach(function (link) {
            link.addEventListener('click', function (event) {
                event.preventDefault();
                dialogImage.src = link.href;
                dialogImage.alt = link.dataset.photoTitle || '';
                dialogTitle.textContent = link.dataset.photoTitle || '';
                dialog.showModal();
            });
        });

        closeButton.addEventListener('click', function () {
            dialog.close();
            dialogImage.src = '';
        });

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close();
                dialogImage.src = '';
            }
        });

        dialog.addEventListener('close', function () {
            dialogImage.src = '';
        });
    })();
    </script>
    </div>
    <?php

    return ob_get_clean();
}
add_shortcode('aussie_lap_gallery', 'aussie_lap_gallery_shortcode');
/**
 * Add the Bulk Add Photos administration page.
 */
function aussie_lap_bulk_photos_menu() {

    add_submenu_page(
        'aussie-lap-manager',
        'Bulk Add Photos',
        'Bulk Add Photos',
        'manage_options',
        'aussie-lap-bulk-photos',
        'aussie_lap_bulk_photos_page'
    );
}
add_action('admin_menu', 'aussie_lap_bulk_photos_menu');

/**
 * Load Media Library scripts on the Bulk Add Photos page.
 */
function aussie_lap_bulk_photos_admin_scripts($hook) {

    if ($hook !== 'trip-manager_page_aussie-lap-bulk-photos') {
        return;
    }

    wp_enqueue_media();

    wp_add_inline_script('jquery', "
        jQuery(function($) {

            var photoFrame;

            $('#lap_bulk_select_photos').on('click', function(e) {
                e.preventDefault();

                if (photoFrame) {
                    photoFrame.open();
                    return;
                }

                photoFrame = wp.media({
                    title: 'Select Trip Photographs',
                    button: {
                        text: 'Use Selected Photographs'
                    },
                    library: {
                        type: 'image'
                    },
                    multiple: true
                });

                photoFrame.on('select', function() {

                    var selection = photoFrame.state().get('selection');

                    $('#lap_bulk_photo_preview').empty();

		var photoIds = [];

		selection.each(function(attachment) {
		    photoIds.push(attachment.id);
		});

		$('#lap_bulk_photo_ids').val(JSON.stringify(photoIds));
		$('#lap_bulk_create_photos').prop('disabled', photoIds.length === 0);
                    var count = selection.length;

                    $('#lap_bulk_photo_count').text(
                        count + (count === 1
                            ? ' photograph selected.'
                            : ' photographs selected.')
                    );

                    selection.each(function(attachment) {

                        var photo = attachment.toJSON();

                        var item = $('<div>').css({
                            width: '130px',
                            textAlign: 'center'
                        });

                        item.append(
                            $('<img>').attr('src',
                                photo.sizes && photo.sizes.thumbnail
                                    ? photo.sizes.thumbnail.url
                                    : photo.url
                            ).css({
                                width: '120px',
                                height: '120px',
                                objectFit: 'cover'
                            })
                        );

                        item.append(
                            $('<p>').text(photo.title)
                        );

                        $('#lap_bulk_photo_preview').append(item);
                    });
                });

                photoFrame.open();
            });

        });
    ");
}

add_action('admin_enqueue_scripts', 'aussie_lap_bulk_photos_admin_scripts');

/**
 * Process Bulk Add Photos submissions.
 */
function aussie_lap_process_bulk_photos() {

    if (
        !isset($_POST['lap_bulk_create_photos']) ||
        !current_user_can('manage_options')
    ) {
        return;
    }

    if (
        !isset($_POST['aussie_lap_bulk_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['aussie_lap_bulk_nonce'])),
            'aussie_lap_bulk_create_photos'
        )
    ) {
        wp_die('Security verification failed. Please try again.');
    }

    $stop_id = isset($_POST['lap_bulk_photo_stop'])
        ? absint($_POST['lap_bulk_photo_stop'])
        : 0;

    $adventure_id = absint(
        get_post_meta($stop_id, '_lap_adventure_id', true)
    );

    if (
        !$stop_id ||
        get_post_type($stop_id) !== 'lap_stop' ||
        get_post_status($stop_id) !== 'publish' ||
        !$adventure_id ||
        get_post_type($adventure_id) !== 'lap_adventure'
    ) {
        wp_die('Please select a valid published itinerary stop belonging to an Adventure.');
    }
     $photo_ids_json = isset($_POST['lap_bulk_photo_ids'])
        ? sanitize_text_field(wp_unslash($_POST['lap_bulk_photo_ids']))
        : '';

    $photo_ids = json_decode($photo_ids_json, true);

    if (!is_array($photo_ids) || empty($photo_ids)) {
        wp_die('Please select at least one photograph.');
    }

    $created = 0;

    foreach (array_unique(array_map('absint', $photo_ids)) as $photo_id) {

        if (
            !$photo_id ||
            get_post_type($photo_id) !== 'attachment' ||
            strpos(get_post_mime_type($photo_id), 'image/') !== 0
        ) {
            continue;
        }

        $attachment = get_post($photo_id);

        $title = $attachment->post_title;

        if (trim($title) === '') {
            $title = 'Trip Photo ' . $photo_id;
        }

        $new_photo_id = wp_insert_post(array(
            'post_type'   => 'lap_photo',
            'post_status' => 'draft',
            'post_title'  => $title,
        ), true);

        if (is_wp_error($new_photo_id)) {
            continue;
        }

	update_post_meta(
	    $new_photo_id,
	    '_lap_photo_stop_id',
	    $stop_id
	);

	update_post_meta(
	    $new_photo_id,
	    '_lap_adventure_id',
	    $adventure_id
	);
        update_post_meta(
            $new_photo_id,
            '_lap_photo_order',
            0
        );

        set_post_thumbnail($new_photo_id, $photo_id);

        $created++;
    }

    wp_safe_redirect(
        add_query_arg(
            array(
                'page'    => 'aussie-lap-bulk-photos',
                'created' => $created,
            ),
            admin_url('admin.php')
        )
    );

    exit;
}
add_action('admin_init', 'aussie_lap_process_bulk_photos');


/**
 * Display the Bulk Add Photos administration page.
 */
function aussie_lap_bulk_photos_page() {

    if (!current_user_can('manage_options')) {
        return;
    }

    // Read-only redirect parameter used only to display the number of created entries.
    $raw_created_count = '';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only GET parameter; it does not perform an action.
    if (isset($_GET['created']) && is_scalar($_GET['created'])) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only redirect parameter used only to display a success notice.
        $raw_created_count = wp_unslash($_GET['created']);
    }
    $created_count = absint($raw_created_count);

    ?>
    <div class="wrap">
        <h1>Bulk Add Photos</h1>
        <?php if ($created_count > 0) : ?>
            <div class="notice notice-success is-dismissible">
                <p>
                    <?php
                    printf(
                        '%d draft Trip Photo entries created successfully.',
                        esc_html($created_count)
                    );
                    ?>
                </p>
                <p>
                    <a href="<?php echo esc_url(admin_url('edit.php?post_type=lap_photo')); ?>"
                       class="button button-primary">
                        Go to Trip Photos / Videos to Finish and Publish
                    </a>
                </p>
            </div>
        <?php endif; ?>
        <p>
            Use this page to create multiple Trip Photo entries
            from photographs already in the WordPress Media Library.
        </p>

        <p>
            Select an itinerary stop, choose multiple photographs,
            and create a separate draft entry for each photograph.
        </p>

        <div class="notice notice-info inline">
            <p>
                Each photograph will become its own draft Trip Photo entry.
                The Media Library title will be used as the initial entry title.
                You can add descriptions and Trip Notes later.
            </p>
            <p>
                <strong>Important:</strong> After creating the drafts, return to
                <strong>Trip Photos / Videos</strong> to review each entry,
                add descriptions and Trip Notes, and publish it when ready.
            </p>
        </div>

        <?php
	$adventures = get_posts(array(
	    'post_type'      => 'lap_adventure',
	    'post_status'    => array('publish', 'draft', 'private'),
	    'posts_per_page' => -1,
	    'orderby'        => 'title',
	    'order'          => 'ASC',
	));

	$stops = get_posts(array(
	    'post_type'      => 'lap_stop',
	    'post_status'    => 'publish',
	    'posts_per_page' => -1,
	    'orderby'        => 'date',
	    'order'          => 'ASC',
	));
	?>

        <form method="post">
            <?php wp_nonce_field('aussie_lap_bulk_create_photos', 'aussie_lap_bulk_nonce'); ?>

        <table class="form-table">
	<tr>
	    <th scope="row">
	        <label for="lap_bulk_photo_adventure">Adventure</label>
	    </th>
	    <td>
	        <select id="lap_bulk_photo_adventure" required>
	            <option value="">Select an Adventure</option>

	            <?php foreach ($adventures as $adventure) : ?>
	                <option value="<?php echo esc_attr($adventure->ID); ?>">
	                    <?php echo esc_html($adventure->post_title); ?>
	                </option>
	            <?php endforeach; ?>

	        </select>

	        <p class="description">
	            Select the Adventure before choosing an itinerary stop.
	        </p>
	    </td>
	</tr>
            <tr>
                <th scope="row">
                    <label for="lap_bulk_photo_stop">Itinerary Stop</label>
                </th>
                <td>
                    <select name="lap_bulk_photo_stop"
                        id="lap_bulk_photo_stop" required>

                        <option value="">Select an itinerary stop</option>

                        <?php foreach ($stops as $stop) : ?>
		<option
		    value="<?php echo esc_attr($stop->ID); ?>"
		    data-adventure-id="<?php echo esc_attr(get_post_meta($stop->ID, '_lap_adventure_id', true)); ?>">
		    <?php echo esc_html($stop->post_title); ?>
		</option>

	 <?php endforeach; ?>

                    </select>

                    <p class="description">
                        Select the itinerary stop where these photographs belong.
                    </p>
                </td>
            </tr>
        </table>
        <hr>

        <h2>Select Photographs</h2>

        <p>
            <button type="button" class="button button-primary"
                id="lap_bulk_select_photos">
                Select Photographs
            </button>
        </p>

        <p id="lap_bulk_photo_count">
            No photographs selected.
        </p>

        <div id="lap_bulk_photo_preview"
            style="display:flex;flex-wrap:wrap;gap:15px;margin-top:15px;">
        </div>
        <input type="hidden"
            name="lap_bulk_photo_ids"
            id="lap_bulk_photo_ids"
            value="">
        <p>
	<button type="submit" name="lap_bulk_create_photos"
	    id="lap_bulk_create_photos"
	    class="button button-primary" disabled>
	    Create Draft Photos
	</button>
	</form>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const adventureSelect = document.getElementById('lap_bulk_photo_adventure');
    const stopSelect = document.getElementById('lap_bulk_photo_stop');

    if (!adventureSelect || !stopSelect) {
        return;
    }

    stopSelect.disabled = true;

    adventureSelect.addEventListener('change', function () {

        const adventureId = this.value;

        stopSelect.value = '';

        Array.from(stopSelect.options).forEach(function (option) {

            if (!option.value) {
                option.hidden = false;
                return;
            }

            option.hidden = (
                !adventureId ||
                option.dataset.adventureId !== adventureId
            );
        });

        stopSelect.disabled = !adventureId;
    });

});
</script>
    </div>

    <?php
}
/**
 * Display instructions and shortcuts on the Trip Photos / Videos admin screen.
 */
function aussie_lap_photo_admin_instructions() {

    $screen = get_current_screen();

    if (
        !$screen ||
        $screen->id !== 'edit-lap_photo'
    ) {
        return;
    }

    $add_url = admin_url('post-new.php?post_type=lap_photo');
    $bulk_url = admin_url('admin.php?page=aussie-lap-bulk-photos');
    ?>

    <div class="notice notice-info" style="padding:12px 15px;">

        <h2>Managing Trip Photos / Videos</h2>

        <p>
            Use this screen to manage photographs and videos associated with your trip.
            Each entry can be linked to an itinerary stop so visitors can explore
            the images and videos alongside your trip's progress.
        </p>

        <p>
            <a href="<?php echo esc_url($add_url); ?>"
                class="button button-primary">
                Add Trip Photo / Video
            </a>

            <a href="<?php echo esc_url($bulk_url); ?>"
                class="button button-secondary">
                Bulk Add Photos
            </a>
        </p>

        <h3>Adding a Trip Photo or Video</h3>

        <ol>
            <li>
                Create a separate entry for each photograph or video.
            </li>
            <li>
                Select the relevant <strong>Itinerary Stop</strong>.
            </li>
            <li>
                Give the entry a descriptive title.
            </li>
            <li>
                For a photograph, use the <strong>Featured Image</strong> panel.
            </li>
            <li>
                For a video, use <strong>Select or Upload Video</strong>.
                Do not set a Featured Image for a video.
            </li>
            <li>
                Use the main content editor for the photo or video description.
            </li>
            <li>
                Use the <strong>Excerpt</strong> field for Trip Notes
                that visitors will see on the website.
            </li>
        </ol>

        <h3>Bulk Add Photos</h3>

        <p>
            Use Bulk Add Photos to select multiple photographs from the
            Media Library and create a separate draft entry for each one.
            You can then edit their titles, descriptions and Trip Notes.
        </p>

        <p>
            <strong>Remember:</strong> Every entry must be assigned to an
            itinerary stop. An entry should contain either a photograph
            or a video, not both.
        </p>

    </div>

    <?php
}
add_action('admin_notices', 'aussie_lap_photo_admin_instructions');
