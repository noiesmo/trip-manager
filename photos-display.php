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
 * Check whether an Adventure is classified as Camping.
 */
function noiesmo_is_camping_adventure($adventure_id) {

    $details = get_post_meta(
        absint($adventure_id),
        '_aussie_lap_adventure_details',
        true
    );

    return is_array($details) &&
        isset($details['adventure_type']) &&
        $details['adventure_type'] === 'camping';
}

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
        required class="lap-admin-full-width">

        <option value="">— Select an Adventure —</option>

        <?php foreach ($adventures as $adventure) : ?>
            <option value="<?php echo esc_attr($adventure->ID); ?>"
                data-adventure-type="<?php
                    echo esc_attr(
                        noiesmo_is_camping_adventure($adventure->ID)
                            ? 'camping'
                            : 'other'
                    );
                ?>"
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

    function togglePhotoStopField() {
        var selectedOption = $('#lap_photo_adventure_id option:selected');
        var isCamping = selectedOption.attr('data-adventure-type') === 'camping';

        $('#lap_photo_stop_wrapper').toggle(!isCamping);
        $('#lap_photo_stop').prop('required', !isCamping);

        if (isCamping) {
            $('#lap_photo_stop').val('');
        }
    }

    $('#lap_photo_adventure_id').on('change', togglePhotoStopField);
    togglePhotoStopField();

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

    $('#lap_photo_remove_video').removeClass('lap-admin-hidden');
        });

        videoFrame.open();
    });

    $('#lap_photo_remove_video').on('click', function(e) {
        e.preventDefault();

        $('#lap_photo_video_id').val('');
        $('#lap_photo_video_preview').empty();
        $(this).addClass('lap-admin-hidden');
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
    <div id="lap_photo_stop_wrapper">
    <p>
        <label for="lap_photo_stop"><strong>Itinerary Stop</strong></label><br>
        <select name="lap_photo_stop" id="lap_photo_stop" required class="lap-photo-stop-select">
            <option value="">— Select an itinerary stop —</option>
            <?php foreach ($stops as $stop) : ?>
                <option value="<?php echo esc_attr($stop->ID); ?>"
                    <?php selected($selected_stop, $stop->ID); ?>>
                    <?php echo esc_html($stop->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>
    </div>

    <p>
        <label for="lap_photo_order"><strong>Display Order</strong></label><br>
        <input type="number" min="0" step="1"
            name="lap_photo_order" id="lap_photo_order"
            value="<?php echo esc_attr($photo_order); ?>"
            class="lap-photo-order-input">
        <span class="description">Lower numbers appear first within this stop.</span>
    </p>

    <div class="lap-photo-admin-info">
        <p><strong>How to add a trip photo or video</strong></p>
        <ol>
            <li>For Touring and Cruise Adventures, select the relevant <strong>Itinerary Stop</strong>. Camping photos do not use itinerary stops.</li>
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

    <button type="button"
        class="button <?php echo $video_id ? '' : 'lap-admin-hidden'; ?>"
        id="lap_photo_remove_video">
        Remove Video
    </button>

    <div id="lap_photo_video_preview" class="lap-photo-video-preview">
        <?php if ($video_url) : ?>
            <video controls preload="metadata" class="lap-photo-video">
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

    $photo_adventure_id = absint(
        get_post_meta($post_id, '_lap_adventure_id', true)
    );

    if (noiesmo_is_camping_adventure($photo_adventure_id)) {

        delete_post_meta($post_id, '_lap_photo_stop_id');

    } elseif (isset($_POST['lap_photo_stop'])) {

        $stop_id = absint($_POST['lap_photo_stop']);

        if (
            $stop_id &&
            aussie_lap_stop_belongs_to_adventure(
                $stop_id,
                $photo_adventure_id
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

    wp_enqueue_script(
        'aussie-lap-photos-gallery',
        plugins_url('assets/js/photos-gallery.js', __FILE__),
        array(),
        '1.0.2',
        true
    );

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
                    $photo_location = trim((string) get_post_meta($photo->ID, '_lap_photo_location', true));
                    $photo_display_title = $photo_location !== ''
                        ? $photo_location
                        : get_the_title($photo);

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
                               data-photo-title="<?php echo esc_attr($photo_display_title); ?>"
                               aria-label="<?php echo esc_attr('Enlarge ' . $photo_display_title); ?>">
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
                                <p class="lap-photo-title"><?php echo esc_html($photo_display_title); ?></p>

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

    if ($hook !== 'noiesmo-adventure-manager_page_aussie-lap-bulk-photos') {
        return;
    }

    wp_enqueue_media();

    wp_add_inline_script('jquery', "
        jQuery(function($) {

            var photoFrame;
            var reviewedPhotos = {};
            var photoIds = [];

            var adventureSelect = $('#lap_bulk_photo_adventure');
            var stopSelect = $('#lap_bulk_photo_stop');
            var reviewPanel = $('#lap_bulk_photo_review');
            var createButton = $('#lap_bulk_create_photos');

            function selectedAdventureIsCamping() {
                return adventureSelect.find('option:selected')
                    .attr('data-adventure-type') === 'camping';
            }

            var analysisNonce = $('#lap_bulk_analysis_nonce').val();

            function updateReviewData() {
                var data = [];

                photoIds.forEach(function(id) {
                    var photo = reviewedPhotos[id];

                    if (photo) {
                        data.push(photo);
                    }
                });

                $('#lap_bulk_photo_review_data').val(JSON.stringify(data));
                $('#lap_bulk_photo_ids').val(JSON.stringify(photoIds));

                createButton.prop(
                    'disabled',
                    data.length === 0 || data.length !== photoIds.length
                );
            }

            function getStopOptions(selectedStop) {
                var adventureId = adventureSelect.val();
                var html = '<option value=\"\">Select an itinerary stop</option>';

                stopSelect.find('option').each(function() {
                    var option = $(this);

                    if (
                        option.val() &&
                        option.attr('data-adventure-id') === adventureId
                    ) {
                        var selected = String(option.val()) === String(selectedStop)
                            ? ' selected'
                            : '';

                        html += '<option value=\"' +
                            $('<div>').text(option.val()).html() +
                            '\"' + selected + '>' +
                            $('<div>').text(option.text()).html() +
                            '</option>';
                    }
                });

                return html;
            }

            function renderPhoto(photo) {

                var card = $('<div>').css({
                    display: 'flex',
                    gap: '15px',
                    alignItems: 'flex-start',
                    padding: '15px',
                    marginBottom: '12px',
                    background: '#fff',
                    border: '1px solid #ccd0d4',
                    maxWidth: '1000px'
                });

                var image = $('<img>').attr('src', photo.thumbnail).css({
                    width: '130px',
                    height: '130px',
                    objectFit: 'cover'
                });

                var fields = $('<div>').css({
                    flex: '1',
                    minWidth: '250px'
                });

                function addField(label, value, key, type) {

                    var wrapper = $('<p>');
                    var input = $('<input>').attr({
                        type: type || 'text',
                        value: value || ''
                    }).css({
                        width: '100%',
                        maxWidth: '550px'
                    });

                    if (type === 'datetime-local') {
                        input.attr('step', '1');
                        input.val(value ? value.replace(' ', 'T') : '');
                    }

                    input.on('change input', function() {
                        var newValue = $(this).val();

                        if (key === 'captured_at' && newValue) {
                            newValue = newValue.replace('T', ' ');
                            if (newValue.length === 16) {
                                newValue += ':00';
                            }
                        }

                        reviewedPhotos[photo.attachment_id][key] = newValue;
                        updateReviewData();
                    });

                    wrapper.append($('<label>').text(label));
                    wrapper.append('<br>');
                    wrapper.append(input);
                    fields.append(wrapper);
                }

                fields.append(
                    $('<strong>').text(photo.filename)
                );

                addField('Trip Photo title', photo.suggested_title, 'title');
                addField('Capture date and time', photo.captured_at, 'captured_at', 'datetime-local');
                addField('Primary location', photo.location, 'location');

                if (!selectedAdventureIsCamping()) {
                    var stopWrapper = $('<p>');
                    var stopLabel = $('<label>').text('Itinerary stop');
                    var stopDropdown = $('<select>').css({
                        width: '100%',
                        maxWidth: '550px'
                    });

                    stopDropdown.html(getStopOptions(photo.stop_id));

                    stopDropdown.on('change', function() {
                        reviewedPhotos[photo.attachment_id].stop_id = $(this).val();
                        updateReviewData();
                    });

                    stopWrapper.append(stopLabel, '<br>', stopDropdown);
                    fields.append(stopWrapper);
                } else {
                    reviewedPhotos[photo.attachment_id].stop_id = '';
                }

                if (photo.latitude !== null && photo.longitude !== null) {
                    fields.append(
                        $('<p>').text(
                            'GPS: ' + photo.latitude + ', ' + photo.longitude
                        )
                    );
                } else {
                    fields.append(
                        $('<p>').css('color', '#996800').text(
                            'No GPS coordinates found. Location can be entered manually.'
                        )
                    );
                }

                if (photo.geocode_error) {
                    fields.append(
                        $('<p>').css('color', '#996800').text(
                            'Location lookup: ' + photo.geocode_error
                        )
                    );
                }

                card.append(image, fields);
                reviewPanel.append(card);
            }
            function renderGroupedPhotos() {

                reviewPanel.empty();

                var groups = {};

                photoIds.forEach(function(id) {

                    var photo = reviewedPhotos[id];

                    if (!photo) {
                        return;
                    }

                    var date = photo.captured_at
                        ? photo.captured_at.substring(0, 10)
                        : 'Date unavailable';

                    var location = photo.location
                        ? photo.location
                        : 'Location unavailable';

                    if (!groups[date]) {
                        groups[date] = {};
                    }

                    if (!groups[date][location]) {
                        groups[date][location] = [];
                    }

                    groups[date][location].push(photo);
                });

                Object.keys(groups).sort().forEach(function(date) {

                    var dateHeading = $('<h2>').text(date).css({
                        marginTop: '25px',
                        padding: '10px',
                        background: '#e5e5e5',
                        maxWidth: '1000px'
                    });

                    reviewPanel.append(dateHeading);

                    Object.keys(groups[date]).sort().forEach(function(location) {

                        var locationHeading = $('<h3>').text(location).css({
                            marginTop: '15px',
                            maxWidth: '1000px'
                        });

                        reviewPanel.append(locationHeading);

                        groups[date][location].forEach(function(photo) {
                            renderPhoto(photo);
                        });
                    });
                });
            }

    function analyseNextPhoto(index, selectedPhotos) {

        if (index >= selectedPhotos.length) {

            renderGroupedPhotos();

            $('#lap_bulk_photo_count').text(
                selectedPhotos.length + ' photographs analysed. Review the details below.'
            );

            updateReviewData();
            return;
        }

                var attachment = selectedPhotos[index];
                var original = attachment.toJSON();

                $('#lap_bulk_photo_count').text(
                    'Analysing photograph ' + (index + 1) +
                    ' of ' + selectedPhotos.length + '...'
                );

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'lap_analyse_bulk_photo',
                        nonce: analysisNonce,
                        attachment_id: attachment.id
                    }
                }).done(function(response) {

                    var result = response && response.success
                        ? response.data
                        : null;

                    if (!result) {
                        result = {
                            attachment_id: attachment.id,
                            filename: original.filename || original.title,
                            captured_at: '',
                            latitude: null,
                            longitude: null,
                            location: '',
                            location_details: {},
                            display_name: '',
                            suggested_title: original.title || 'Trip Photo ' + attachment.id,
                            geocode_error: response && response.data
                                ? response.data.message
                                : 'Photograph analysis failed.'
                        };
                    }

                    result.thumbnail = original.sizes && original.sizes.thumbnail
                        ? original.sizes.thumbnail.url
                        : original.url;

                    result.title = result.suggested_title;
                    result.stop_id = stopSelect.val() || '';

                    reviewedPhotos[attachment.id] = result;

                }).fail(function(xhr) {

                    reviewedPhotos[attachment.id] = {
                        attachment_id: attachment.id,
                        filename: original.filename || original.title,
                        captured_at: '',
                        latitude: null,
                        longitude: null,
                        location: '',
                        location_details: {},
                        display_name: '',
                        suggested_title: original.title || 'Trip Photo ' + attachment.id,
                        title: original.title || 'Trip Photo ' + attachment.id,
                        stop_id: stopSelect.val() || '',
                        thumbnail: original.sizes && original.sizes.thumbnail
                            ? original.sizes.thumbnail.url
                            : original.url,
                        geocode_error: 'Analysis failed. Details can be entered manually.'
                    };

                }).always(function() {

                    // Sequential processing protects the Nominatim rate limit.
                    window.setTimeout(function() {
                        analyseNextPhoto(index + 1, selectedPhotos);
                    }, 1100);

                });
            }

            $('#lap_bulk_select_photos').on('click', function(e) {
                e.preventDefault();

                if (
                    !adventureSelect.val() ||
                    (!selectedAdventureIsCamping() && !stopSelect.val())
                ) {
                    alert(selectedAdventureIsCamping()
                        ? 'Please select an Adventure first.'
                        : 'Please select an Adventure and default itinerary stop first.');
                    return;
                }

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
                    var selectedPhotos = [];

                    selection.each(function(attachment) {
                        selectedPhotos.push(attachment);
                    });

                    photoIds = selectedPhotos.map(function(attachment) {
                        return attachment.id;
                    });

                    reviewedPhotos = {};
                    reviewPanel.empty();

                    createButton.prop('disabled', true);

                    $('#lap_bulk_photo_preview').empty();

                    if (!selectedPhotos.length) {
                        $('#lap_bulk_photo_count').text('No photographs selected.');
                        updateReviewData();
                        return;
                    }

                    analyseNextPhoto(0, selectedPhotos);
                });

                photoFrame.open();
            });

            if (adventureSelect.length && stopSelect.length) {

                stopSelect.prop('disabled', true);

                function toggleBulkStopField() {
                    var isCamping = selectedAdventureIsCamping();

                    $('#lap_bulk_photo_stop_row').toggle(!isCamping);
                    stopSelect.prop('required', !isCamping);
                    stopSelect.prop('disabled', !adventureSelect.val() || isCamping);

                    if (isCamping) {
                        stopSelect.val('');
                    }
                }

                toggleBulkStopField();

                adventureSelect.on('change', function() {

                    var adventureId = $(this).val();
                    stopSelect.val('');

                    stopSelect.find('option').each(function() {
                        var option = $(this);

                        if (!option.val()) {
                            option.prop('hidden', false);
                        } else {
                            option.prop(
                                'hidden',
                                !adventureId ||
                                option.attr('data-adventure-id') !== adventureId
                            );
                        }
                    });

                    stopSelect.prop('disabled', !adventureId || selectedAdventureIsCamping());
                    toggleBulkStopField();

                    // Existing reviewed assignments must be reselected
                    // if the Adventure changes.
                    photoIds = [];
                    reviewedPhotos = {};
                    reviewPanel.empty();
                    $('#lap_bulk_photo_ids').val('');
                    $('#lap_bulk_photo_review_data').val('');
                    $('#lap_bulk_photo_count').text('No photographs selected.');
                    createButton.prop('disabled', true);
                });
            }

            $('#lap_bulk_create_photos').closest('form').on('submit', function(e) {

                updateReviewData();

                if (!photoIds.length || photoIds.length !== Object.keys(reviewedPhotos).length) {
                    e.preventDefault();
                    alert('Please wait until all photographs have been analysed.');
                    return false;
                }

                var isCamping = selectedAdventureIsCamping();

                var incomplete = photoIds.some(function(id) {
                    var photo = reviewedPhotos[id];
                    return !photo || !photo.title || (!isCamping && !photo.stop_id);
                });

                if (incomplete) {
                    e.preventDefault();
                    alert(isCamping
                        ? 'Please provide a title for every photograph.'
                        : 'Please provide a title and itinerary stop for every photograph.');
                    return false;
                }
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

    // Validate the selected Adventure.
    $adventure_id = isset($_POST['lap_bulk_photo_adventure'])
        ? absint($_POST['lap_bulk_photo_adventure'])
        : 0;

    $adventure = get_post($adventure_id);

    if (
        !$adventure ||
        $adventure->post_type !== 'lap_adventure' ||
        !in_array($adventure->post_status, array('publish', 'draft', 'private'), true)
    ) {
        wp_die('Please select a valid Adventure.');
    }

    // Camping photographs do not require itinerary stops.
    $is_camping = noiesmo_is_camping_adventure($adventure_id);

    // Validate the default stop for Touring and Cruise Adventures.
    $default_stop_id = isset($_POST['lap_bulk_photo_stop'])
        ? absint($_POST['lap_bulk_photo_stop'])
        : 0;

    if (!$is_camping && (
        !$default_stop_id ||
        get_post_type($default_stop_id) !== 'lap_stop' ||
        get_post_status($default_stop_id) !== 'publish' ||
        absint(get_post_meta($default_stop_id, '_lap_adventure_id', true)) !== $adventure_id
    )) {
        wp_die('Please select a valid default itinerary stop belonging to the selected Adventure.');
    }

    // Read the selected attachment IDs.
    $photo_ids_json = isset($_POST['lap_bulk_photo_ids'])
        ? wp_unslash($_POST['lap_bulk_photo_ids'])
        : '';

    $photo_ids = json_decode($photo_ids_json, true);

    if (
        !is_array($photo_ids) ||
        empty($photo_ids) ||
        json_last_error() !== JSON_ERROR_NONE
    ) {
        wp_die('Please select at least one photograph.');
    }

    $photo_ids = array_map('absint', $photo_ids);

    if (
        in_array(0, $photo_ids, true) ||
        count($photo_ids) !== count(array_unique($photo_ids))
    ) {
        wp_die('The selected photograph list is invalid or contains duplicates.');
    }

    // Read the reviewed information for every photograph.
    $review_json = isset($_POST['lap_bulk_photo_review_data'])
        ? wp_unslash($_POST['lap_bulk_photo_review_data'])
        : '';

    $reviewed_photos = json_decode($review_json, true);

    if (
        !is_array($reviewed_photos) ||
        json_last_error() !== JSON_ERROR_NONE ||
        count($reviewed_photos) !== count($photo_ids)
    ) {
        wp_die('The photograph review data is incomplete. Please return to the review screen.');
    }

    // Recursively sanitise the structured OpenStreetMap address.
    $sanitize_location_details = function ($value) use (&$sanitize_location_details) {

        if (is_array($value)) {
            $clean = array();

            foreach ($value as $key => $item) {
                if (!is_string($key) && !is_int($key)) {
                    continue;
                }

                $clean_key = is_string($key) ? sanitize_text_field($key) : $key;
                $clean[$clean_key] = $sanitize_location_details($item);
            }

            return $clean;
        }

        if (is_scalar($value)) {
            return sanitize_text_field((string) $value);
        }

        return '';
    };

    // Index reviewed records by attachment ID.
    $review_by_id = array();

    foreach ($reviewed_photos as $review) {

        if (!is_array($review) || empty($review['attachment_id'])) {
            wp_die('A photograph is missing its attachment information.');
        }

        $review_id = absint($review['attachment_id']);

        if (!$review_id || isset($review_by_id[$review_id])) {
            wp_die('The photograph review contains an invalid or duplicate attachment.');
        }

        $review_by_id[$review_id] = $review;
    }

    // Ensure the review contains exactly the selected attachments.
    $review_ids = array_keys($review_by_id);
    sort($review_ids);

    $expected_ids = $photo_ids;
    sort($expected_ids);

    if ($review_ids !== $expected_ids) {
        wp_die('The reviewed photographs do not match the selected attachments. Please review them again.');
    }

    // Validate the complete batch before creating any posts.
    $prepared_photos = array();

    foreach ($photo_ids as $photo_id) {

        if (
            get_post_type($photo_id) !== 'attachment' ||
            strpos((string) get_post_mime_type($photo_id), 'image/') !== 0
        ) {
            wp_die('One of the selected attachments is not a valid image.');
        }

        $review = $review_by_id[$photo_id];

        $title = isset($review['title'])
            ? sanitize_text_field($review['title'])
            : '';

        if ($title === '') {
            wp_die('Every photograph must have a title.');
        }

        $stop_id = $is_camping
            ? 0
            : (isset($review['stop_id']) ? absint($review['stop_id']) : 0);

        if (!$is_camping && (
            !$stop_id ||
            get_post_type($stop_id) !== 'lap_stop' ||
            get_post_status($stop_id) !== 'publish' ||
            absint(get_post_meta($stop_id, '_lap_adventure_id', true)) !== $adventure_id
        )) {
            wp_die('Every photograph must be assigned to a published itinerary stop belonging to the selected Adventure.');
        }

        // Validate the optional original capture date/time.
        $captured_at = '';

        if (!empty($review['captured_at'])) {

            $raw_date = sanitize_text_field($review['captured_at']);

            $date = DateTime::createFromFormat('!Y-m-d H:i:s', $raw_date);
            $date_errors = DateTime::getLastErrors();

            if (
                !$date ||
                ($date_errors !== false && (
                    $date_errors['warning_count'] > 0 ||
                    $date_errors['error_count'] > 0
                )) ||
                $date->format('Y-m-d H:i:s') !== $raw_date
            ) {
                wp_die('A photograph contains an invalid capture date/time.');
            }

            $captured_at = $date->format('Y-m-d H:i:s');
        }

        // Validate GPS coordinates as a pair.
        $latitude = isset($review['latitude']) && is_numeric($review['latitude'])
            ? (float) $review['latitude']
            : null;

        $longitude = isset($review['longitude']) && is_numeric($review['longitude'])
            ? (float) $review['longitude']
            : null;

        if (
            ($latitude === null) !== ($longitude === null) ||
            ($latitude !== null && (
                $latitude < -90 ||
                $latitude > 90 ||
                $longitude < -180 ||
                $longitude > 180
            ))
        ) {
            wp_die('A photograph contains invalid GPS coordinates.');
        }

        $location = isset($review['location'])
            ? sanitize_text_field($review['location'])
            : '';

        $location_details = isset($review['location_details']) &&
            is_array($review['location_details'])
                ? $sanitize_location_details($review['location_details'])
                : array();

        $prepared_photos[] = array(
            'attachment_id'    => $photo_id,
            'title'             => $title,
            'stop_id'           => $stop_id,
            'captured_at'       => $captured_at,
            'latitude'          => $latitude,
            'longitude'         => $longitude,
            'location'          => $location,
            'location_details'  => $location_details,
        );
    }

    // All submitted photographs have passed validation.
    $created = 0;
    $failed = 0;

    foreach ($prepared_photos as $photo) {

        $new_photo_id = wp_insert_post(array(
            'post_type'   => 'lap_photo',
            'post_status' => 'draft',
            'post_title'  => $photo['title'],
        ), true);

        if (is_wp_error($new_photo_id) || !$new_photo_id) {
            $failed++;
            continue;
        }

        if (!empty($photo['stop_id'])) {
            update_post_meta(
                $new_photo_id,
                '_lap_photo_stop_id',
                $photo['stop_id']
            );
        } else {
            delete_post_meta($new_photo_id, '_lap_photo_stop_id');
        }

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

        // Store the original capture date/time when available.
        if ($photo['captured_at'] !== '') {
            update_post_meta(
                $new_photo_id,
                '_lap_photo_captured_at',
                $photo['captured_at']
            );
        }

        // Store GPS only when valid coordinates were supplied.
        if ($photo['latitude'] !== null) {
            update_post_meta(
                $new_photo_id,
                '_lap_photo_latitude',
                $photo['latitude']
            );

            update_post_meta(
                $new_photo_id,
                '_lap_photo_longitude',
                $photo['longitude']
            );
        }

        if ($photo['location'] !== '') {
            update_post_meta(
                $new_photo_id,
                '_lap_photo_location',
                $photo['location']
            );
        }

        if (!empty($photo['location_details'])) {
            update_post_meta(
                $new_photo_id,
                '_lap_photo_location_details',
                $photo['location_details']
            );
        }

        // Preserve the existing featured-image behaviour.
        set_post_thumbnail(
            $new_photo_id,
            $photo['attachment_id']
        );

        $created++;
    }

    wp_safe_redirect(
        add_query_arg(
            array(
                'page'    => 'aussie-lap-bulk-photos',
                'created' => $created,
                'failed'  => $failed,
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

    // Read-only redirect parameters used to display the import result.
    $raw_created_count = '';
    $raw_failed_count = '';

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect parameters; they do not perform an action.
    if (isset($_GET['created']) && is_scalar($_GET['created'])) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only redirect parameter.
        $raw_created_count = wp_unslash($_GET['created']);
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect parameter; it does not perform an action.
    if (isset($_GET['failed']) && is_scalar($_GET['failed'])) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only redirect parameter.
        $raw_failed_count = wp_unslash($_GET['failed']);
    }

    $created_count = absint($raw_created_count);
    $failed_count = absint($raw_failed_count);

    ?>
    <div class="wrap">
        <h1>Bulk Add Photos</h1>

        <?php if ($created_count > 0 && $failed_count === 0) : ?>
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
        <?php elseif ($created_count > 0 && $failed_count > 0) : ?>
            <div class="notice notice-warning is-dismissible">
                <p>
                    <?php
                    printf(
                        '%1$d draft Trip Photo entries created successfully; %2$d failed.',
                        esc_html($created_count),
                        esc_html($failed_count)
                    );
                    ?>
                </p>
                <p>Please check Trip Photos / Videos before retrying the failed photographs.</p>
                <p>
                    <a href="<?php echo esc_url(admin_url('edit.php?post_type=lap_photo')); ?>"
                       class="button button-primary">
                        Go to Trip Photos / Videos
                    </a>
                </p>
            </div>
        <?php elseif ($failed_count > 0) : ?>
            <div class="notice notice-error is-dismissible">
                <p>
                    No draft Trip Photo entries were created. <?php
                    printf(
                        '%d photograph(s) failed.',
                        esc_html($failed_count)
                    );
                    ?>
                </p>
                <p>Please try again or check the WordPress error log.</p>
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

        <div class="lap-photo-admin-info">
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
            <?php
            wp_nonce_field('aussie_lap_bulk_create_photos', 'aussie_lap_bulk_nonce');
            wp_nonce_field('aussie_lap_analyse_bulk_photo', 'lap_bulk_analysis_nonce');
            ?>

        <table class="form-table">
	<tr>
	    <th scope="row">
	        <label for="lap_bulk_photo_adventure">Adventure</label>
	    </th>
	    <td>
	        <select name="lap_bulk_photo_adventure" id="lap_bulk_photo_adventure" required>
	            <option value="">Select an Adventure</option>

	            <?php foreach ($adventures as $adventure) : ?>
	                <option
                            value="<?php echo esc_attr($adventure->ID); ?>"
                            data-adventure-type="<?php echo noiesmo_is_camping_adventure($adventure->ID) ? 'camping' : 'other'; ?>">
	                    <?php echo esc_html($adventure->post_title); ?>
	                </option>
	            <?php endforeach; ?>

	        </select>

	        <p class="description">
	            For Touring and Cruise Adventures, select an itinerary stop. Camping Adventures do not use itinerary stops.
	        </p>
	    </td>
	</tr>
            <tr id="lap_bulk_photo_stop_row">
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

        <div id="lap_bulk_photo_preview" class="lap-bulk-photo-preview">
        </div>
        <input type="hidden"
            name="lap_bulk_photo_ids"
            id="lap_bulk_photo_ids"
            value="">

        <input type="hidden"
            name="lap_bulk_photo_review_data"
            id="lap_bulk_photo_review_data"
            value="">

        <div id="lap_bulk_photo_review" style="margin-top:20px;"></div>

        <p>
	<button type="submit" name="lap_bulk_create_photos"
	    id="lap_bulk_create_photos"
	    class="button button-primary" disabled>
	    Create Draft Photos
	</button>
	</form>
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

    <div class="notice notice-info lap-admin-notice-padding">

        <h2>Managing Trip Photos / Videos</h2>

        <p>
            Use this screen to manage photographs and videos associated with your trip.
            Touring and Cruise photos can be linked to an itinerary stop, while Camping photos are associated directly with the Adventure.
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
            Use this page to create multiple Trip Photo entries from
            photographs already stored in the WordPress Media Library.
        </p>

        <p>
            Select an Adventure, then choose multiple photographs. For Touring and Cruise Adventures, also select a default itinerary stop. Camping Adventures do not use itinerary stops. Each photograph will be analysed before you create its draft entry.
        </p>

        <div class="lap-photo-admin-info">
            <p><strong>Photograph analysis and review</strong></p>

            <ul>
                <li>
                    Original capture date and time are extracted from
                    photograph metadata when available.
                </li>
                <li>
                    GPS coordinates are extracted and used to look up
                    the location through OpenStreetMap.
                </li>
                <li>
                    Photographs are grouped by capture date and primary
                    location to make reviewing easier.
                </li>
                <li>
                    A suggested Trip Photo title is created using the
                    location and original filename where possible.
                </li>
                <li>
                    You can edit each photograph's title, capture date,
                    primary location and, for Touring and Cruise Adventures, an individual itinerary stop before creating drafts. Camping photos do not use itinerary stops.
                </li>
            </ul>

            <p>
                Photographs without capture dates or GPS information can
                still be imported. Missing information can be entered
                manually during review.
            </p>

            <p>
                <strong>Important:</strong> The original Media Library
                photographs and filenames are not changed. Each selected
                photograph becomes its own draft Trip Photo entry, with
                its original capture date, GPS coordinates and available
                location details saved separately.
            </p>

            <p>
                <strong>Remember:</strong> Touring and Cruise Trip Photo entries must be assigned to an itinerary stop. Camping photos are associated directly with the Adventure. An entry should contain either a photograph or a video, not both.
            </p>

            <p>
                After creating the drafts, return to
                <strong>Trip Photos / Videos</strong> to review each entry,
                add descriptions and Trip Notes, and publish it when ready.
            </p>
        </div>
</div>
    <?php
}
add_action('admin_notices', 'aussie_lap_photo_admin_instructions');

/**
 * Extract original capture date and GPS metadata from a photograph.
 *
 * Uses ExifTool without modifying the original Media Library attachment.
 *
 * @param int $attachment_id WordPress image attachment ID.
 * @return array|WP_Error Extracted metadata or an error.
 */
function aussie_lap_extract_photo_metadata($attachment_id) {

    $attachment_id = absint($attachment_id);

    if (
        !$attachment_id ||
        get_post_type($attachment_id) !== 'attachment' ||
        strpos((string) get_post_mime_type($attachment_id), 'image/') !== 0
    ) {
        return new WP_Error(
            'invalid_photo',
            'The selected attachment is not a valid image.'
        );
    }

    $file_path = get_attached_file($attachment_id);

    if (!$file_path || !is_readable($file_path)) {
        return new WP_Error(
            'photo_unavailable',
            'The original photograph is not readable.'
        );
    }

    $exiftool = '/usr/bin/exiftool';

    if (!is_executable($exiftool) || !function_exists('proc_open')) {
        return new WP_Error(
            'exiftool_unavailable',
            'ExifTool is unavailable on this server.'
        );
    }

    $command = array(
        $exiftool,
        '-json',
        '-n',
        '-DateTimeOriginal',
        '-CreateDate',
        '-GPSLatitude',
        '-GPSLongitude',
        '-FileName',
        $file_path,
    );

    $descriptors = array(
        0 => array('pipe', 'r'),
        1 => array('pipe', 'w'),
        2 => array('pipe', 'w'),
    );

    $process = proc_open($command, $descriptors, $pipes);

    if (!is_resource($process)) {
        return new WP_Error(
            'exiftool_execution_failed',
            'Unable to start ExifTool.'
        );
    }

    fclose($pipes[0]);

    $output = stream_get_contents($pipes[1]);
    $error_output = stream_get_contents($pipes[2]);

    fclose($pipes[1]);
    fclose($pipes[2]);

    $exit_code = proc_close($process);

    if ($exit_code !== 0) {
        return new WP_Error(
            'exiftool_error',
            'ExifTool could not read the photograph.'
        );
    }

    $metadata = json_decode($output, true);

    if (!is_array($metadata) || empty($metadata[0])) {
        return new WP_Error(
            'exif_metadata_error',
            'Unable to interpret the photograph metadata.'
        );
    }

    $metadata = $metadata[0];

    $captured_at = '';

    $date_value = !empty($metadata['DateTimeOriginal'])
        ? $metadata['DateTimeOriginal']
        : (!empty($metadata['CreateDate'])
            ? $metadata['CreateDate']
            : '');

    if ($date_value) {
        $date = DateTime::createFromFormat(
            'Y:m:d H:i:s',
            $date_value
        );

        if ($date instanceof DateTime) {
            $captured_at = $date->format('Y-m-d H:i:s');
        }
    }

    $latitude = isset($metadata['GPSLatitude'])
        && is_numeric($metadata['GPSLatitude'])
        ? (float) $metadata['GPSLatitude']
        : null;

    $longitude = isset($metadata['GPSLongitude'])
        && is_numeric($metadata['GPSLongitude'])
        ? (float) $metadata['GPSLongitude']
        : null;

    if (
        $latitude === null ||
        $longitude === null ||
        $latitude < -90 ||
        $latitude > 90 ||
        $longitude < -180 ||
        $longitude > 180
    ) {
        $latitude = null;
        $longitude = null;
    }

    return array(
        'captured_at' => $captured_at,
        'latitude'    => $latitude,
        'longitude'   => $longitude,
        'filename'    => isset($metadata['FileName'])
            ? sanitize_file_name($metadata['FileName'])
            : basename($file_path),
    );
}

/**
 * Reverse-geocode photograph GPS coordinates using OpenStreetMap Nominatim.
 *
 * @param float $latitude  GPS latitude.
 * @param float $longitude GPS longitude.
 * @return array|WP_Error Location details or an error.
 */
function aussie_lap_reverse_geocode_photo($latitude, $longitude) {

    if (
        !is_numeric($latitude) ||
        !is_numeric($longitude) ||
        $latitude < -90 ||
        $latitude > 90 ||
        $longitude < -180 ||
        $longitude > 180
    ) {
        return new WP_Error(
            'invalid_gps_coordinates',
            'Valid GPS coordinates are required.'
        );
    }

    // Cache locations using coordinates rounded to five decimal places.
    $latitude_key  = number_format((float) $latitude, 5, '.', '');
    $longitude_key = number_format((float) $longitude, 5, '.', '');

    $cache_key = 'noiesmo_photo_location_' . md5(
        $latitude_key . ',' . $longitude_key
    );

    $cached = get_transient($cache_key);

    if ($cached !== false) {
        return $cached;
    }

    // Respect Nominatim's maximum of one request per second.
    $last_request = (float) get_transient('noiesmo_nominatim_last_request');
    $elapsed = microtime(true) - $last_request;

    if ($last_request > 0 && $elapsed < 1) {
        usleep((int) ((1 - $elapsed) * 1000000));
    }

    set_transient(
        'noiesmo_nominatim_last_request',
        microtime(true),
        10
    );

    $url = add_query_arg(
        array(
            'format'         => 'jsonv2',
            'lat'            => $latitude,
            'lon'            => $longitude,
            'zoom'           => 14,
            'addressdetails' => 1,
        ),
        'https://nominatim.openstreetmap.org/reverse'
    );

    $response = wp_remote_get(
        $url,
        array(
            'timeout'     => 15,
            'redirection' => 2,
            'headers'     => array(
                'User-Agent' => 'NoiesmoAdventureManager/1.0.2 (https://github.com/noiesmo/trip-manager)',
                'Accept'     => 'application/json',
            ),
        )
    );

    if (is_wp_error($response)) {
        return new WP_Error(
            'nominatim_request_failed',
            'OpenStreetMap location lookup failed: ' .
                $response->get_error_message()
        );
    }

    $status_code = wp_remote_retrieve_response_code($response);

    if ($status_code !== 200) {
        return new WP_Error(
            'nominatim_http_error',
            'OpenStreetMap returned HTTP status ' . $status_code . '.'
        );
    }

    $data = json_decode(
        wp_remote_retrieve_body($response),
        true
    );

    if (
        !is_array($data) ||
        empty($data['address']) ||
        !is_array($data['address'])
    ) {
        return new WP_Error(
            'nominatim_invalid_response',
            'OpenStreetMap returned no usable address details.'
        );
    }

    $address = $data['address'];

    // Preferred locality hierarchy.
    $location_keys = array(
        'city',
        'town',
        'suburb',
        'city_district',
        'hamlet',
        'village',
        'locality',
    );

    $location = '';

    foreach ($location_keys as $key) {
        if (!empty($address[$key])) {
            $location = sanitize_text_field($address[$key]);
            break;
        }
    }

    // Fall back to county or district if no locality is available.
    if (!$location) {
        foreach (array('county', 'state_district', 'municipality') as $key) {
            if (!empty($address[$key])) {
                $location = sanitize_text_field($address[$key]);
                break;
            }
        }
    }

    $result = array(
        'location'     => $location,
        'display_name' => isset($data['display_name'])
            ? sanitize_text_field($data['display_name'])
            : '',
        'address'      => $address,
        'place_id'     => isset($data['place_id'])
            ? absint($data['place_id'])
            : 0,
    );

    // Cache successful lookups for 30 days.
    set_transient($cache_key, $result, 30 * DAY_IN_SECONDS);

    return $result;
}

/**
 * AJAX handler for analysing a photograph before bulk import.
 */
function aussie_lap_ajax_analyse_bulk_photo() {

    if (!current_user_can('manage_options')) {
        wp_send_json_error(
            array('message' => 'You are not authorised to analyse photographs.'),
            403
        );
    }

    check_ajax_referer(
        'aussie_lap_analyse_bulk_photo',
        'nonce'
    );

    $attachment_id = isset($_POST['attachment_id'])
        ? absint($_POST['attachment_id'])
        : 0;

    if (!$attachment_id) {
        wp_send_json_error(
            array('message' => 'Invalid photograph attachment ID.'),
            400
        );
    }

    $metadata = aussie_lap_extract_photo_metadata($attachment_id);

    if (is_wp_error($metadata)) {
        wp_send_json_error(
            array('message' => $metadata->get_error_message()),
            400
        );
    }

    $attachment = get_post($attachment_id);

    if (!$attachment) {
        wp_send_json_error(
            array('message' => 'The photograph attachment could not be found.'),
            404
        );
    }

    $location = '';
    $location_details = array();
    $display_name = '';
    $geocode_error = '';

    // Only attempt reverse geocoding when valid GPS coordinates exist.
    if (
        $metadata['latitude'] !== null &&
        $metadata['longitude'] !== null
    ) {
        $geocoded = aussie_lap_reverse_geocode_photo(
            $metadata['latitude'],
            $metadata['longitude']
        );

        if (is_wp_error($geocoded)) {
            $geocode_error = $geocoded->get_error_message();
        } else {
            $location = $geocoded['location'];
            $location_details = $geocoded['address'];
            $display_name = $geocoded['display_name'];
        }
    }

    // Suggest a title using the location and original filename.
    $filename_title = pathinfo(
        $metadata['filename'],
        PATHINFO_FILENAME
    );

    $suggested_title = $location
        ? $location . ' - ' . $filename_title
        : $attachment->post_title;

    if (trim($suggested_title) === '') {
        $suggested_title = 'Trip Photo ' . $attachment_id;
    }

    wp_send_json_success(
        array(
            'attachment_id'    => $attachment_id,
            'filename'         => $metadata['filename'],
            'captured_at'      => $metadata['captured_at'],
            'latitude'         => $metadata['latitude'],
            'longitude'        => $metadata['longitude'],
            'location'         => $location,
            'location_details' => $location_details,
            'display_name'     => $display_name,
            'suggested_title'  => $suggested_title,
            'geocode_error'    => $geocode_error,
        )
    );
}

add_action(
    'wp_ajax_lap_analyse_bulk_photo',
    'aussie_lap_ajax_analyse_bulk_photo'
);
