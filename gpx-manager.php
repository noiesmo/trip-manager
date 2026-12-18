<?php
/**
 * GPX management for Noiesmo Adventure Manager.
 *
 * @package NoiesmoAdventureManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Maximum accepted GPX file size: 20 MB.
 */
if ( ! defined( 'NOIESMO_ADVENTURE_MANAGER_GPX_MAX_FILE_SIZE' ) ) {
	define( 'NOIESMO_ADVENTURE_MANAGER_GPX_MAX_FILE_SIZE', 20 * 1024 * 1024 );
}

/**
 * Allow GPX files in the WordPress Media Library.
 *
 * @param array $mimes Allowed upload MIME types.
 * @return array
 */
function noiesmo_adventure_manager_gpx_upload_mimes( $mimes ) {
	$mimes['gpx'] = 'application/gpx+xml';
	return $mimes;
}
add_filter( 'upload_mimes', 'noiesmo_adventure_manager_gpx_upload_mimes' );

/**
 * Validate GPX file size, XML structure and namespace.
 *
 * @param string $file_path Local GPX file path.
 * @return true|WP_Error
 */
function noiesmo_adventure_manager_validate_gpx_file( $file_path ) {

	if (
		! is_string( $file_path ) ||
		'' === $file_path ||
		! is_file( $file_path ) ||
		! is_readable( $file_path )
	) {
		return new WP_Error( 'gpx_unreadable', 'The GPX file could not be read.' );
	}

	$file_size = filesize( $file_path );

	if ( false === $file_size || $file_size < 1 ) {
		return new WP_Error( 'gpx_empty', 'The GPX file is empty.' );
	}

	if ( $file_size > NOIESMO_ADVENTURE_MANAGER_GPX_MAX_FILE_SIZE ) {
		return new WP_Error( 'gpx_too_large', 'GPX files must be no larger than 20 MB.' );
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read a validated local upload; wp_remote_get() is for remote URLs.
	$contents = file_get_contents( $file_path );

	if ( false === $contents || trim( $contents ) === '' ) {
		return new WP_Error( 'gpx_unreadable', 'The GPX file could not be read.' );
	}

	// Do not process document type or entity declarations.
	if ( preg_match( '/<!\s*(DOCTYPE|ENTITY)\b/i', $contents ) ) {
		return new WP_Error( 'gpx_entities', 'The GPX file contains unsupported XML declarations.' );
	}

	if ( ! function_exists( 'simplexml_load_string' ) ) {
		return new WP_Error( 'gpx_xml_unavailable', 'SimpleXML is not available on this server.' );
	}

	$previous_error_setting = libxml_use_internal_errors( true );

	try {
		$xml = simplexml_load_string(
			$contents,
			'SimpleXMLElement',
			LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_COMPACT
		);
	} catch ( Throwable $exception ) {
		$xml = false;
	}

	libxml_clear_errors();
	libxml_use_internal_errors( $previous_error_setting );

	if ( ! $xml instanceof SimpleXMLElement || $xml->getName() !== 'gpx' ) {
		return new WP_Error( 'gpx_invalid_xml', 'The file is not a valid GPX document.' );
	}

	if ( ! function_exists( 'dom_import_simplexml' ) ) {
		return new WP_Error( 'gpx_dom_unavailable', 'The PHP DOM extension is not available on this server.' );
	}

	$root = dom_import_simplexml( $xml );

	if ( ! $root ) {
		return new WP_Error( 'gpx_invalid_xml', 'The GPX document could not be inspected.' );
	}

	// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- namespaceURI is the native PHP DOM property name.
	$namespace = $root->namespaceURI;

	$allowed_namespaces = array(
		'http://www.topografix.com/GPX/1/0',
		'http://www.topografix.com/GPX/1/1',
	);

	if ( ! in_array( $namespace, $allowed_namespaces, true ) ) {
		return new WP_Error( 'gpx_invalid_namespace', 'Only GPX 1.0 and GPX 1.1 files are supported.' );
	}

	$gpx_content = $xml->children( $namespace );

	if ( count( $gpx_content->trk ) === 0 && count( $gpx_content->rte ) === 0 ) {
		return new WP_Error( 'gpx_no_track', 'The GPX file must contain at least one track or route.' );
	}

	return true;
}

/**
 * Validate GPX files before WordPress processes an upload.
 *
 * @param array $file Uploaded file data.
 * @return array
 */
function noiesmo_adventure_manager_gpx_upload_prefilter( $file ) {

	$filename = isset( $file['name'] ) ? (string) $file['name'] : '';

	if ( strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) ) !== 'gpx' ) {
		return $file;
	}

	if ( ! empty( $file['error'] ) ) {
		return $file;
	}

	$file_size = isset( $file['size'] ) ? (int) $file['size'] : 0;

	if ( $file_size < 1 || $file_size > NOIESMO_ADVENTURE_MANAGER_GPX_MAX_FILE_SIZE ) {
		$file['error'] = 'GPX files must be greater than zero bytes and no larger than 20 MB.';
		return $file;
	}

	$validation = noiesmo_adventure_manager_validate_gpx_file(
		isset( $file['tmp_name'] ) ? $file['tmp_name'] : ''
	);

	if ( is_wp_error( $validation ) ) {
		$file['error'] = $validation->get_error_message();
	}

	return $file;
}
add_filter( 'wp_handle_upload_prefilter', 'noiesmo_adventure_manager_gpx_upload_prefilter' );

/**
 * Help WordPress recognise a validated GPX file when fileinfo reports
 * a generic XML MIME type or application/octet-stream.
 *
 * @param array  $data      File type data.
 * @param string $file      Local file path.
 * @param string $filename Uploaded filename.
 * @param array  $mimes     Allowed MIME types.
 * @param string $real_mime Detected MIME type.
 * @return array
 */
function noiesmo_adventure_manager_gpx_check_filetype_and_ext( $data, $file, $filename, $mimes, $real_mime = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Required WordPress filter callback parameters.

	if ( strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) ) !== 'gpx' ) {
		return $data;
	}

	$validation = noiesmo_adventure_manager_validate_gpx_file( $file );

	if ( is_wp_error( $validation ) ) {
		return $data;
	}

	return array(
		'ext'             => 'gpx',
		'type'            => 'application/gpx+xml',
		'proper_filename' => false,
	);
}
add_filter( 'wp_check_filetype_and_ext', 'noiesmo_adventure_manager_gpx_check_filetype_and_ext', 10, 5 );

/**
 * Check whether a Media Library attachment is a valid GPX file.
 *
 * @param int $attachment_id Media Library attachment ID.
 * @return bool
 */
function noiesmo_adventure_manager_is_valid_gpx_attachment( $attachment_id ) {

	$attachment_id = absint( $attachment_id );

	if ( ! $attachment_id || get_post_type( $attachment_id ) !== 'attachment' ) {
		return false;
	}

	$file_path = get_attached_file( $attachment_id );

	if (
		! $file_path ||
		strtolower( pathinfo( $file_path, PATHINFO_EXTENSION ) ) !== 'gpx'
	) {
		return false;
	}

	return ! is_wp_error( noiesmo_adventure_manager_validate_gpx_file( $file_path ) );
}

/**
 * Sanitise a submitted list of GPX attachment IDs.
 *
 * Invalid and duplicate attachments are discarded.
 *
 * @param array $attachment_ids Submitted attachment IDs.
 * @return array
 */
function noiesmo_adventure_manager_sanitize_gpx_attachment_ids( $attachment_ids ) {

	if ( ! is_array( $attachment_ids ) ) {
		return array();
	}

	$valid_ids = array();

	foreach ( $attachment_ids as $attachment_id ) {

		if ( ! is_scalar( $attachment_id ) ) {
			continue;
		}

		$attachment_id = absint( $attachment_id );

		if (
			! $attachment_id ||
			in_array( $attachment_id, $valid_ids, true )
		) {
			continue;
		}

		if ( noiesmo_adventure_manager_is_valid_gpx_attachment( $attachment_id ) ) {
			$valid_ids[] = $attachment_id;
		}
	}

	return $valid_ids;
}

/**
 * Load the GPX Media Library selector on Adventure, Stop and Place of Interest editors.
 *
 * @param string $hook Current admin page hook.
 * @return void
 */
function noiesmo_adventure_manager_gpx_admin_media_scripts( $hook ) {

	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	$screen = get_current_screen();

	if (
		! $screen ||
		! in_array( $screen->post_type, array( 'lap_adventure', 'lap_stop', 'lap_poi' ), true )
	) {
		return;
	}

	wp_enqueue_media();

	$script = <<<'JS'
jQuery(function($) {

    let gpxMediaFrame;

    $('.aussie-lap-gpx-select').on('click', function(event) {

        event.preventDefault();

        const selector = $(this).data('gpx-target');
        const container = $('.aussie-lap-gpx-selector[data-gpx-selector="' + selector + '"]');

        if (!container.length) {
            return;
        }

        if (!gpxMediaFrame) {

            gpxMediaFrame = wp.media({
                title: 'Select GPX Tracks & Activities',
                button: {
                    text: 'Add Selected GPX Tracks'
                },
                multiple: true
            });
        }

        gpxMediaFrame.off('select').on('select', function() {

            const selection = gpxMediaFrame.state().get('selection');

            selection.each(function(model) {

                const attachment = model.toJSON();
                const filename = attachment.filename || '';

                // Only accept GPX filenames in the selector.
                if (!/\.gpx$/i.test(filename)) {
                    window.alert(
                        'Please select a GPX file. This file is not a GPX track: ' + filename
                    );
                    return;
                }

                const attachmentId = String(attachment.id);
                const inputName = selector === 'stop'
                    ? 'stop_gpx_ids[]'
                    : (selector === 'poi'
                        ? 'poi_gpx_ids[]'
                        : 'adventure_gpx_ids[]');

                // Avoid adding the same attachment more than once.
                const alreadySelected = container.find('input[name="' + inputName + '"]').filter(function() {
                    return $(this).val() === attachmentId;
                }).length > 0;

                if (alreadySelected) {
                    return;
                }

                const item = $('<div>', {
                    class: 'aussie-lap-gpx-item'
                });

                $('<input>', {
                    type: 'hidden',
                    name: inputName,
                    value: attachmentId
                }).appendTo(item);

                $('<span>').text(filename).appendTo(item);

                $('<button>', {
                    type: 'button',
                    class: 'button-link-delete aussie-lap-gpx-remove',
                    text: 'Remove'
                }).appendTo(item);

                container.append(item);
            });
        });

        gpxMediaFrame.open();
    });

    $(document).on('click', '.aussie-lap-gpx-remove', function(event) {

        event.preventDefault();
        $(this).closest('.aussie-lap-gpx-item').remove();
    });

});
JS;

	wp_add_inline_script( 'media-editor', $script );
}
add_action( 'admin_enqueue_scripts', 'noiesmo_adventure_manager_gpx_admin_media_scripts' );

/**
 * Register the GPX Tracks & Activities metabox for itinerary stops.
 */
function noiesmo_adventure_manager_gpx_add_stop_metabox() {

	add_meta_box(
		'aussie_lap_stop_gpx',
		'GPX Tracks & Activities',
		'noiesmo_adventure_manager_gpx_stop_metabox_html',
		'lap_stop',
		'normal',
		'default'
	);
}
add_action( 'add_meta_boxes', 'noiesmo_adventure_manager_gpx_add_stop_metabox' );

/**
 * Display GPX attachments assigned to an itinerary stop.
 *
 * @param WP_Post $post Current itinerary stop post.
 * @return void
 */
function noiesmo_adventure_manager_gpx_stop_metabox_html( $post ) {

	wp_nonce_field(
		'aussie_lap_save_stop_gpx',
		'aussie_lap_stop_gpx_nonce'
	);

	$gpx_ids = noiesmo_adventure_manager_sanitize_gpx_attachment_ids(
		get_post_meta( $post->ID, '_aussie_lap_stop_gpx_ids', true )
	);
	?>

	<div class="aussie-lap-gpx-selector"
		data-gpx-selector="stop">

		<input type="hidden" name="stop_gpx_present" value="1">

		<?php
		foreach ( $gpx_ids as $gpx_id ) :

			$gpx_file = get_attached_file( $gpx_id );
			$gpx_name = $gpx_file
				? basename( $gpx_file )
				: get_the_title( $gpx_id );
			?>
			<div class="aussie-lap-gpx-item">

				<input type="hidden"
						name="stop_gpx_ids[]"
						value="<?php echo esc_attr( $gpx_id ); ?>">

				<span><?php echo esc_html( $gpx_name ); ?></span>

				<button type="button"
						class="button-link-delete aussie-lap-gpx-remove">
					Remove
				</button>

			</div>
		<?php endforeach; ?>

	</div>

	<button type="button"
			class="button aussie-lap-gpx-select"
			data-gpx-target="stop">
		Select GPX Tracks
	</button>

	<p class="description">
		Select one or more GPX tracks for activities associated
		with this itinerary day or destination.
	</p>

	<?php
}

/**
 * Save GPX attachments assigned to an itinerary stop.
 *
 * @param int $post_id Current post ID.
 * @return void
 */
function noiesmo_adventure_manager_gpx_save_stop_tracks( $post_id ) {

	if (
		! isset( $_POST['aussie_lap_stop_gpx_nonce'] ) ||
		! wp_verify_nonce(
			sanitize_text_field(
				wp_unslash( $_POST['aussie_lap_stop_gpx_nonce'] )
			),
			'aussie_lap_save_stop_gpx'
		)
	) {
		return;
	}

	if (
		( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ||
		wp_is_post_revision( $post_id ) ||
		get_post_type( $post_id ) !== 'lap_stop' ||
		! current_user_can( 'edit_post', $post_id )
	) {
		return;
	}

	if ( ! isset( $_POST['stop_gpx_present'] ) ) {
		return;
	}

	$submitted_gpx_ids = array();
	if ( isset( $_POST['stop_gpx_ids'] ) && is_array( $_POST['stop_gpx_ids'] ) ) {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each submitted ID is validated by noiesmo_adventure_manager_sanitize_gpx_attachment_ids() below.
		$submitted_gpx_ids = wp_unslash( $_POST['stop_gpx_ids'] );
	}

	$gpx_ids = noiesmo_adventure_manager_sanitize_gpx_attachment_ids(
		$submitted_gpx_ids
	);

	update_post_meta(
		$post_id,
		'_aussie_lap_stop_gpx_ids',
		$gpx_ids
	);
}
add_action( 'save_post_lap_stop', 'noiesmo_adventure_manager_gpx_save_stop_tracks' );


/**
 * Register the GPX Tracks & Activities metabox for Places of Interest
 * and cruise excursions.
 */
function noiesmo_adventure_manager_gpx_add_poi_metabox() {

	add_meta_box(
		'aussie_lap_poi_gpx',
		'GPX Tracks & Activities',
		'noiesmo_adventure_manager_gpx_poi_metabox_html',
		'lap_poi',
		'normal',
		'default'
	);
}
add_action( 'add_meta_boxes', 'noiesmo_adventure_manager_gpx_add_poi_metabox' );

/**
 * Display GPX attachments assigned to a Place of Interest or excursion.
 *
 * @param WP_Post $post Current Place of Interest post.
 * @return void
 */
function noiesmo_adventure_manager_gpx_poi_metabox_html( $post ) {

	wp_nonce_field(
		'aussie_lap_save_poi_gpx',
		'aussie_lap_poi_gpx_nonce'
	);

	$gpx_ids = noiesmo_adventure_manager_sanitize_gpx_attachment_ids(
		get_post_meta( $post->ID, '_aussie_lap_poi_gpx_ids', true )
	);
	?>

	<div class="aussie-lap-gpx-selector"
		data-gpx-selector="poi">

		<input type="hidden" name="poi_gpx_present" value="1">

		<?php
		foreach ( $gpx_ids as $gpx_id ) :

			$gpx_file = get_attached_file( $gpx_id );
			$gpx_name = $gpx_file
				? basename( $gpx_file )
				: get_the_title( $gpx_id );
			?>
			<div class="aussie-lap-gpx-item">

				<input type="hidden"
						name="poi_gpx_ids[]"
						value="<?php echo esc_attr( $gpx_id ); ?>">

				<span><?php echo esc_html( $gpx_name ); ?></span>

				<button type="button"
						class="button-link-delete aussie-lap-gpx-remove">
					Remove
				</button>

			</div>
		<?php endforeach; ?>

	</div>

	<button type="button"
			class="button aussie-lap-gpx-select"
			data-gpx-target="poi">
		Select GPX Tracks
	</button>

	<p class="description">
		Select one or more GPX tracks for this Place of Interest,
		cruise excursion or associated activity.
	</p>

	<?php
}

/**
 * Save GPX attachments assigned to a Place of Interest or excursion.
 *
 * @param int $post_id Current post ID.
 * @return void
 */
function noiesmo_adventure_manager_gpx_save_poi_tracks( $post_id ) {

	if (
		! isset( $_POST['aussie_lap_poi_gpx_nonce'] ) ||
		! wp_verify_nonce(
			sanitize_text_field(
				wp_unslash( $_POST['aussie_lap_poi_gpx_nonce'] )
			),
			'aussie_lap_save_poi_gpx'
		)
	) {
		return;
	}

	if (
		( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ||
		wp_is_post_revision( $post_id ) ||
		get_post_type( $post_id ) !== 'lap_poi' ||
		! current_user_can( 'edit_post', $post_id )
	) {
		return;
	}

	if ( ! isset( $_POST['poi_gpx_present'] ) ) {
		return;
	}

	$submitted_gpx_ids = array();
	if ( isset( $_POST['poi_gpx_ids'] ) && is_array( $_POST['poi_gpx_ids'] ) ) {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each submitted ID is validated by noiesmo_adventure_manager_sanitize_gpx_attachment_ids() below.
		$submitted_gpx_ids = wp_unslash( $_POST['poi_gpx_ids'] );
	}

	$gpx_ids = noiesmo_adventure_manager_sanitize_gpx_attachment_ids(
		$submitted_gpx_ids
	);

	update_post_meta(
		$post_id,
		'_aussie_lap_poi_gpx_ids',
		$gpx_ids
	);
}
add_action( 'save_post_lap_poi', 'noiesmo_adventure_manager_gpx_save_poi_tracks' );
