<?php
/**
 * Shared route map rendering and GPX track support.
 *
 * @package NoiesmoAdventureManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Register shared Leaflet assets for all frontend map components.
add_action(
	'wp_enqueue_scripts',
	function () {

		wp_register_style(
			'aussie-lap-leaflet',
			plugin_dir_url( __FILE__ ) . 'assets/vendor/leaflet/leaflet.css',
			array(),
			'1.9.4'
		);

		wp_register_style(
			'aussie-lap-markercluster',
			plugin_dir_url( __FILE__ ) . 'assets/vendor/leaflet.markercluster/MarkerCluster.css',
			array( 'aussie-lap-leaflet' ),
			'1.5.3'
		);

		wp_register_style(
			'aussie-lap-markercluster-default',
			plugin_dir_url( __FILE__ ) . 'assets/vendor/leaflet.markercluster/MarkerCluster.Default.css',
			array( 'aussie-lap-markercluster' ),
			'1.5.3'
		);

		wp_register_script(
			'aussie-lap-leaflet',
			plugin_dir_url( __FILE__ ) . 'assets/vendor/leaflet/leaflet.js',
			array(),
			'1.9.4',
			true
		);

		wp_register_style(
			'aussie-lap-maptiler-sdk',
			'https://cdn.maptiler.com/maptiler-sdk-js/v4.2.1/maptiler-sdk.css',
			array(),
			'4.2.1'
		);

		wp_register_script(
			'aussie-lap-maptiler-sdk',
			'https://cdn.maptiler.com/maptiler-sdk-js/v4.2.1/maptiler-sdk.umd.min.js',
			array(),
			'4.2.1',
			true
		);

		wp_register_script(
			'aussie-lap-leaflet-maptiler',
			'https://cdn.maptiler.com/leaflet-maptilersdk/v4.1.0/leaflet-maptilersdk.umd.min.js',
			array( 'aussie-lap-leaflet', 'aussie-lap-maptiler-sdk' ),
			'4.1.0',
			true
		);

		wp_register_script(
			'aussie-lap-markercluster',
			plugin_dir_url( __FILE__ ) . 'assets/vendor/leaflet.markercluster/leaflet.markercluster.js',
			array( 'aussie-lap-leaflet' ),
			'1.5.3',
			true
		);

		// Register GPX support separately; it is loaded only when tracks are enabled.
		wp_register_script(
			'aussie-lap-gpx',
			plugin_dir_url( __FILE__ ) . 'assets/vendor/leaflet-gpx/gpx.js',
			array( 'aussie-lap-leaflet' ),
			filemtime( plugin_dir_path( __FILE__ ) . 'assets/vendor/leaflet-gpx/gpx.js' ),
			true
		);
	}
);
/**
 * Public itinerary route map.
 * Displays only selected public itinerary information.
 */

add_action(
	'wp_enqueue_scripts',
	function () {

		if ( ! is_singular() ) {
			return;
		}

		$page = get_queried_object();

		if ( ! $page instanceof WP_Post ) {
			return;
		}

		// Detect either the standalone route map or the combined cruise overview.
		if (
		preg_match(
			'/\[aussie_lap_route_map([^\]]*)\]/',
			$page->post_content,
			$shortcode_match
		)
		) {

			$shortcode_atts = shortcode_parse_atts( $shortcode_match[1] );

		} elseif (
		preg_match(
			'/\[aussie_lap_cruise_overview([^\]]*)\]/',
			$page->post_content,
			$shortcode_match
		)
		) {

			$shortcode_atts = shortcode_parse_atts( $shortcode_match[1] );

		} else {

			return;
		}

		// Read the Adventure selected in the shortcode.
		$adventure_id = function_exists( 'noiesmo_adventure_manager_get_adventure_id' )
		? noiesmo_adventure_manager_get_adventure_id(
			is_array( $shortcode_atts )
				? ( $shortcode_atts['adventure'] ?? '' )
				: ''
		)
		: 0;

		// Do not load map data without a valid Adventure.
		if ( ! $adventure_id ) {
			return;
		}

		$posts = get_posts(
			array(
				'post_type'   => 'lap_stop',
				'post_status' => 'publish',
				'numberposts' => -1,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Required metadata-based ordering for the displayed records.
				'meta_key'    => '_lap_day_number',
				'orderby'     => 'meta_value_num',
				'order'       => 'ASC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required metadata filtering for the relevant records.
				'meta_query'  => array(
					array(
						'key'     => '_lap_adventure_id',
						'value'   => $adventure_id,
						'compare' => '=',
						'type'    => 'NUMERIC',
					),
				),
			)
		);

		$trip_details = function_exists( 'noiesmo_adventure_manager_get_trip_details' )
		? noiesmo_adventure_manager_get_trip_details( $adventure_id )
		: array();

		$distance_unit = in_array(
			$trip_details['distance_unit'] ?? 'km',
			array( 'km', 'mi' ),
			true
		) ? ( $trip_details['distance_unit'] ?? 'km' ) : 'km';

		$route = array();

		// Add the optional Adventure starting location before Day 1.
		$starting_details = function_exists( 'noiesmo_adventure_manager_get_trip_details' )
		? noiesmo_adventure_manager_get_trip_details( $adventure_id )
		: array();

		$starting_name      = trim( (string) ( $starting_details['starting_location_name'] ?? '' ) );
		$starting_latitude  = $starting_details['starting_location_latitude'] ?? '';
		$starting_longitude = $starting_details['starting_location_longitude'] ?? '';

		if (
		'' !== $starting_name &&
		is_numeric( $starting_latitude ) &&
		is_numeric( $starting_longitude ) &&
		$starting_latitude >= -90 &&
		$starting_latitude <= 90 &&
		$starting_longitude >= -180 &&
		$starting_longitude <= 180
		) {
			$route[] = array(
				'day'           => 0,
				'is_start'      => true,
				'date'          => '',
				'destination'   => $starting_name . ' (Starting Point)',
				'accommodation' => '',
				'distance'      => '',
				'non_travel'    => false,
				'lat'           => (float) $starting_latitude,
				'lon'           => (float) $starting_longitude,
			);
		}

		foreach ( $posts as $stop ) {

			$latitude  = get_post_meta( $stop->ID, '_lap_latitude', true );
			$longitude = get_post_meta( $stop->ID, '_lap_longitude', true );

			if ( ! is_numeric( $latitude ) || ! is_numeric( $longitude ) ) {
				continue;
			}

			$date         = get_post_meta( $stop->ID, '_lap_date', true );
			$original_day = get_post_meta(
				$stop->ID,
				'_lap_day_number',
				true
			);

			$change_note = get_post_meta(
				$stop->ID,
				'_lap_itinerary_change_note',
				true
			);

			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
				$date = wp_date( 'd/m/Y', strtotime( $date . ' 00:00:00' ) );
			}

			$display_day = get_post_meta(
				$stop->ID,
				'_lap_display_day_number',
				true
			);

			if ( '' === $display_day ) {
				$display_day = get_post_meta(
					$stop->ID,
					'_lap_day_number',
					true
				);
			}

			$raw_accommodation      = noiesmo_adventure_manager_decode_map_text(
				get_post_meta(
					$stop->ID,
					'_lap_accommodation',
					true
				)
			);
			$raw_accommodation_type = noiesmo_adventure_manager_decode_map_text(
				get_post_meta(
					$stop->ID,
					'_lap_accommodation_type',
					true
				)
			);

			$private = (
				strtolower( trim( $raw_accommodation_type ) ) === 'private' ||
				stripos( $raw_accommodation, 'private accommodation' ) !== false
			);

			$accommodation_display = $raw_accommodation;
			if ( '' !== $raw_accommodation && '' !== $raw_accommodation_type && ! $private ) {
				$accommodation_display .= ' – ' . $raw_accommodation_type;
			}

			$route[] = array(
				'day'           => (int) $display_day,
				'original_day'  => (int) $original_day,
				'delay_note'    => noiesmo_adventure_manager_decode_map_text( $change_note ),
				'date'          => $date,
				'destination'   => noiesmo_adventure_manager_decode_map_text(
					get_post_meta(
						$stop->ID,
						'_lap_destination',
						true
					)
				),
				'accommodation' => $accommodation_display,
				'distance'      => get_post_meta(
					$stop->ID,
					'_lap_distance',
					true
				),
				'non_travel'    => get_post_meta(
					$stop->ID,
					'_lap_non_travel_day',
					true
				) === '1',
				'lat'           => (float) $latitude,
				'lon'           => (float) $longitude,
			);
		}

		// Retrieve cruise excursions linked to published itinerary stops.
		$adventure_slug = get_post_field( 'post_name', $adventure_id );

		// Use the saved Map Type, with legacy cruise-slug fallback.
		$saved_map_type = $trip_details['map_type'] ?? '';

		if ( in_array( $saved_map_type, array( 'road', 'cruise', 'standard' ), true ) ) {
			$map_type = $saved_map_type;
		} else {
			$map_type = in_array(
				$adventure_slug,
				array( 'mediterranean-cruise', 'pacific-cruise' ),
				true
			) ? 'cruise' : 'road';
		}

		$is_cruise         = ( 'cruise' === $map_type );
		$is_road_adventure = ( 'road' === $map_type );
		$gpx_enabled       = ! empty( $trip_details['enable_gpx_tracks'] );

		$valid_stop_ids = wp_list_pluck( $posts, 'ID' );
		$poi_posts      = array();

		if ( $is_cruise && ! empty( $valid_stop_ids ) ) {
			$poi_posts = get_posts(
				array(
					'post_type'      => 'lap_poi',
					'post_status'    => 'publish',
					'posts_per_page' => -1,
					'orderby'        => 'title',
					'order'          => 'ASC',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required metadata filtering for the relevant records.
					'meta_query'     => array(
						'relation' => 'AND',
						array(
							'key'     => '_lap_adventure_id',
							'value'   => $adventure_id,
							'compare' => '=',
							'type'    => 'NUMERIC',
						),
						array(
							'key'     => '_lap_poi_stop_id',
							'value'   => $valid_stop_ids,
							'compare' => 'IN',
							'type'    => 'NUMERIC',
						),
					),
				)
			);
		}

		$pois = array();

		foreach ( $poi_posts as $poi ) {

			$latitude  = get_post_meta( $poi->ID, '_lap_poi_latitude', true );
			$longitude = get_post_meta( $poi->ID, '_lap_poi_longitude', true );

			if ( ! is_numeric( $latitude ) || ! is_numeric( $longitude ) ) {
				continue;
			}

			$pois[] = array(
				'id'          => (int) $poi->ID,
				'title'       => noiesmo_adventure_manager_decode_map_text( $poi->post_title ),
				'category'    => noiesmo_adventure_manager_decode_map_text( get_post_meta( $poi->ID, '_lap_poi_category', true ) ),
				'address'     => noiesmo_adventure_manager_decode_map_text( get_post_meta( $poi->ID, '_lap_poi_address', true ) ),
				'google_link' => get_post_meta( $poi->ID, '_lap_poi_google_link', true ),
				'access'      => noiesmo_adventure_manager_decode_map_text( get_post_meta( $poi->ID, '_lap_poi_access', true ) ),
				'lat'         => (float) $latitude,
				'lon'         => (float) $longitude,
			);
		}

		// Prepare unique GPX tracks separately from route and POI data.
		$gpx_tracks        = array();
		$gpx_track_indexes = array();

		if (
		$gpx_enabled &&
		function_exists( 'noiesmo_adventure_manager_is_valid_gpx_attachment' )
		) {

			$add_gpx_tracks = function (
				$attachment_ids,
				$source,
				$label,
				$source_id = 0,
				$stop_id = 0,
				$day = 0
			) use (
				&$gpx_tracks,
				&$gpx_track_indexes
			) {

				if ( ! is_array( $attachment_ids ) ) {
					return;
				}

				$source_id = absint( $source_id );
				$stop_id   = absint( $stop_id );
				$day       = absint( $day );

				$source_priority = array(
					'adventure' => 1,
					'stop'      => 2,
					'excursion' => 3,
				);

				foreach ( $attachment_ids as $attachment_id ) {

					$attachment_id = absint( $attachment_id );

					if (
					! $attachment_id ||
					! noiesmo_adventure_manager_is_valid_gpx_attachment( $attachment_id )
					) {
						continue;
					}

					$track_key = sanitize_key(
						$source . '-' . $source_id . '-' . $attachment_id
					);

					// Reuse an existing record if this file is assigned elsewhere.
					if ( isset( $gpx_track_indexes[ $attachment_id ] ) ) {

						$track_index = $gpx_track_indexes[ $attachment_id ];

						if ( ! in_array(
							$track_key,
							$gpx_tracks[ $track_index ]['aliases'],
							true
						) ) {
							$gpx_tracks[ $track_index ]['aliases'][] = $track_key;
						}

						$existing_source = $gpx_tracks[ $track_index ]['source'];

						if (
						( $source_priority[ $source ] ?? 0 ) >
						( $source_priority[ $existing_source ] ?? 0 )
						) {
							$gpx_tracks[ $track_index ]['title']     = sanitize_text_field(
								$label ? $label : $gpx_tracks[ $track_index ]['filename']
							);
							$gpx_tracks[ $track_index ]['source']    = sanitize_text_field( $source );
							$gpx_tracks[ $track_index ]['source_id'] = $source_id;
							$gpx_tracks[ $track_index ]['stop_id']   = $stop_id;
							$gpx_tracks[ $track_index ]['day']       = $day;
						}

						continue;
					}

					$file_path = get_attached_file( $attachment_id );
					$file_url  = wp_get_attachment_url( $attachment_id );

					if ( ! $file_path || ! $file_url ) {
						continue;
					}

					$filename = basename( $file_path );

					$gpx_track_indexes[ $attachment_id ] = count( $gpx_tracks );

					$gpx_tracks[] = array(
						'key'       => $track_key,
						'aliases'   => array( $track_key ),
						'id'        => $attachment_id,
						'title'     => sanitize_text_field( $label ? $label : $filename ),
						'filename'  => sanitize_text_field( $filename ),
						'source'    => sanitize_text_field( $source ),
						'source_id' => $source_id,
						'stop_id'   => $stop_id,
						'day'       => $day,
						'url'       => esc_url_raw( $file_url ),
					);
				}
			};

			// Whole-Adventure GPX tracks.
			$add_gpx_tracks(
				$trip_details['adventure_gpx_ids'] ?? array(),
				'adventure',
				'Adventure Track',
				$adventure_id
			);

			// Activity tracks attached to itinerary stops.
			foreach ( $posts as $stop ) {

				$stop_gpx_ids = get_post_meta(
					$stop->ID,
					'_aussie_lap_stop_gpx_ids',
					true
				);

				$stop_day = get_post_meta(
					$stop->ID,
					'_lap_display_day_number',
					true
				);

				if ( '' === $stop_day ) {
						$stop_day = get_post_meta(
							$stop->ID,
							'_lap_day_number',
							true
						);
				}

				$stop_title = get_post_meta(
					$stop->ID,
					'_lap_destination',
					true
				);

				$stop_label = 'Day ' . absint( $stop_day );

				if ( '' !== $stop_title ) {
						$stop_label .= ' – ' . noiesmo_adventure_manager_decode_map_text( $stop_title );
				}

				$add_gpx_tracks(
					$stop_gpx_ids,
					'stop',
					$stop_label,
					$stop->ID,
					$stop->ID,
					$stop_day
				);
			}

			// Activity tracks attached to published cruise excursions.
			foreach ( $poi_posts as $poi ) {

				$poi_gpx_ids = get_post_meta(
					$poi->ID,
					'_aussie_lap_poi_gpx_ids',
					true
				);

				$add_gpx_tracks(
					$poi_gpx_ids,
					'excursion',
					noiesmo_adventure_manager_decode_map_text( $poi->post_title ),
					$poi->ID,
					absint( get_post_meta( $poi->ID, '_lap_poi_stop_id', true ) )
				);
			}
		}

		wp_enqueue_style( 'aussie-lap-markercluster' );

		wp_enqueue_style( 'aussie-lap-markercluster-default' );

		// Load the custom route map stylesheet after Leaflet and MarkerCluster.
		wp_enqueue_style(
			'aussie-lap-route-map',
			plugin_dir_url( __FILE__ ) . 'assets/css/route-map.css',
			array( 'aussie-lap-markercluster-default' ),
			filemtime( plugin_dir_path( __FILE__ ) . 'assets/css/route-map.css' )
		);

		wp_enqueue_script( 'aussie-lap-leaflet' );

		// Load MapTiler after Leaflet.
		wp_enqueue_style( 'aussie-lap-maptiler-sdk' );
		wp_enqueue_script( 'aussie-lap-leaflet-maptiler' );

		// Load GPX support after Leaflet when enabled.
		if ( $gpx_enabled ) {
			wp_enqueue_script( 'aussie-lap-gpx' );
		}

		// Load marker clustering after Leaflet and GPX support.
		wp_enqueue_script( 'aussie-lap-markercluster' );

		wp_localize_script(
			'aussie-lap-leaflet',
			'AussieLapRouteData',
			array(
				'stops'           => $route,
				'pois'            => $pois,
				'distanceUnit'    => $distance_unit,
				'pacificCentered' => ( stripos( get_the_title( $adventure_id ), 'Pacific' ) !== false ),
				'gpxEnabled'      => $gpx_enabled,
				'gpxTracks'       => $gpx_enabled ? $gpx_tracks : array(),
				'maptilerApiKey'  => defined( 'NOIESMO_MAPTILER_API_KEY' ) ? NOIESMO_MAPTILER_API_KEY : '',
			)
		);

		$script = <<<'JS'
(function () {

    function initialiseAussieLapMap() {

        const element = document.getElementById('aussie-lap-route-map');

        if (!element || !window.L || !window.AussieLapRouteData) {
            return;
        }

        const stops = AussieLapRouteData.stops || [];
        const pacificCentered = !!AussieLapRouteData.pacificCentered;
        const gpxEnabled = !!AussieLapRouteData.gpxEnabled;
        const gpxTracks = gpxEnabled
            ? (AussieLapRouteData.gpxTracks || [])
            : [];

        if (!stops.length && !gpxTracks.length) {
            element.textContent = 'No itinerary locations are currently available.';
            return;
        }

        const map = L.map(element, {
            scrollWheelZoom: false
        });

        const maptilerApiKey = AussieLapRouteData.maptilerApiKey || '';

        if (
		    maptilerApiKey &&
		    L.maptiler &&
		    L.maptiler.maptilerLayer &&
		    L.maptiler.MapStyle &&
		    L.maptiler.Language
		) {
		L.maptiler.maptilerLayer({
		    apiKey: maptilerApiKey,
		    style: L.maptiler.MapStyle.STREETS,
		    language: L.maptiler.Language.ENGLISH
		}).addTo(map);
        } else {
            L.tileLayer(
                'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                {
                    maxZoom: 19,
                    attribution:
                        '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }
            ).addTo(map);
        }

        // For the Pacific Cruise, unwrap longitudes so the route
        // follows the Pacific across the International Date Line.
        function unwrapLongitude(longitude, referenceLongitude) {
            while (longitude - referenceLongitude > 180) {
                longitude -= 360;
            }
            while (longitude - referenceLongitude < -180) {
                longitude += 360;
            }
            return longitude;
        }

        const mapStops = [];
        let previousLongitude = null;

        stops.forEach(function (stop) {
            let mapLongitude = Number(stop.lon);

            if (pacificCentered && previousLongitude !== null) {
                mapLongitude = unwrapLongitude(
                    mapLongitude,
                    previousLongitude
                );
            }

            previousLongitude = mapLongitude;

            mapStops.push({
                ...stop,
                mapLon: mapLongitude
            });
        });

        // Draw the planned route using the adjusted Pacific longitudes.
        const points = mapStops.map(function (stop) {
            return [stop.lat, pacificCentered ? stop.mapLon : stop.lon];
        });

        const routeLine = points.length
            ? L.polyline(points, {
                weight: 3,
                opacity: 0.8
            }).addTo(map)
            : null;

        // Group days that share exactly the same location.
        // This keeps rest-day markers from hiding one another.
        const grouped = new Map();

        mapStops.forEach(function (stop) {

            const markerLongitude = pacificCentered ? stop.mapLon : stop.lon;

            const key =
                Number(stop.lat).toFixed(5) + ',' +
                Number(markerLongitude).toFixed(5);

            if (!grouped.has(key)) {
                grouped.set(key, {
                    lat: stop.lat,
                    lon: markerLongitude,
                    stops: []
                });
            }

            grouped.get(key).stops.push(stop);
        });

        grouped.forEach(function (group) {

	const hasDelay = group.stops.some(function (stop) {
	    return stop.delay_note && stop.delay_note.trim() !== '';
	});

	const markerOptions = {};

	if (hasDelay) {
	    markerOptions.icon = L.divIcon({
                className: 'aussie-lap-delay-icon',
	        html: '<span class="aussie-lap-delay-dot"></span>',
             iconSize: [22, 22],
            iconAnchor: [11, 11]
	    });
}

	const marker = L.marker([
	    group.lat,
	    group.lon
	], markerOptions).addTo(map);

	const popup = document.createElement('div');
            popup.className = 'aussie-lap-map-popup';

            group.stops.forEach(function (stop) {

                const section = document.createElement('div');
                section.className = 'aussie-lap-map-popup-day';
if (stop.delay_note && stop.delay_note.trim() !== '') {

            const delay = document.createElement('div');
            delay.className = 'aussie-lap-map-delay';

            const delayHeading = document.createElement('strong');
            delayHeading.textContent =
                'TRIP DELAY – DAY ' + stop.original_day;

            delay.appendChild(delayHeading);

            const delayNote = document.createElement('div');
            delayNote.textContent = stop.delay_note;

            delay.appendChild(delayNote);

            section.appendChild(delay);
        }

                const heading = document.createElement('strong');

	heading.textContent = stop.is_start
	       ? 'Starting Point'
	       : 'Day ' + stop.day +
	       (stop.date ? ' – ' + stop.date : '');

                section.appendChild(heading);

                const destination = document.createElement('div');

                destination.textContent =
                    stop.destination || 'Rest day';

                section.appendChild(destination);

                if (stop.accommodation) {

                    const accommodation = document.createElement('div');

                    accommodation.textContent =
                        'Overnight: ' + stop.accommodation;

                    section.appendChild(accommodation);
                }

                if (
                    stop.distance &&
                    Number(stop.distance) > 0 &&
                    !stop.non_travel
                ) {

                    const distance = document.createElement('div');

                    distance.textContent =
                        'Planned distance: ' + stop.distance + ' ' + AussieLapRouteData.distanceUnit;

                    section.appendChild(distance);
                }

                popup.appendChild(section);
            });

            marker.bindPopup(popup);
        });

// Display Places to See using clustering and spiderfying.
        const pois = AussieLapRouteData.pois || [];

        const poiClusters = L.markerClusterGroup({
            maxClusterRadius: 50,
            spiderfyOnMaxZoom: true,
            spiderfyDistanceMultiplier: 1.5,
            zoomToBoundsOnClick: true,
            showCoverageOnHover: false
        });

        pois.forEach(function (poi) {

            let poiLongitude = Number(poi.lon);

            if (pacificCentered) {
                poiLongitude = unwrapLongitude(poiLongitude, 172);
            }

            const marker = L.marker(
                [poi.lat, poiLongitude],
                {
                    icon: L.divIcon({
                        className: 'aussie-lap-poi-icon',
                        html: '<span class="aussie-lap-poi-dot"></span>',
                        iconSize: [22, 22],
                        iconAnchor: [11, 11]
                    })
                }
            );

            const popup = document.createElement('div');
            popup.className = 'aussie-lap-map-popup';

            const heading = document.createElement('strong');
            heading.textContent = poi.title;
            popup.appendChild(heading);

            if (poi.category) {
                const category = document.createElement('div');
                category.textContent = poi.category;
                popup.appendChild(category);
            }

            if (poi.address) {
                const address = document.createElement('div');
                address.textContent = poi.address;
                popup.appendChild(address);
            }

            if (poi.access) {
                const access = document.createElement('p');
                access.textContent = poi.access;
                popup.appendChild(access);
            }

            if (poi.id) {
                const link = document.createElement('a');
                link.href = '#lap-cruise-excursion-' + encodeURIComponent(poi.id);
                link.textContent = 'View excursion details';
                link.className = 'lap-cruise-excursion-link';

                link.addEventListener('click', function (event) {
                    event.preventDefault();

                    const target = document.getElementById(
                        'lap-cruise-excursion-' + poi.id
                    );

                    if (!target) {
                        return;
                    }

                    const accordion = target.closest('details.lap-day-accordion');

                    if (accordion) {
                        accordion.open = true;
                    }

                    marker.closePopup();

                    window.setTimeout(function () {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }, 100);
                });

                popup.appendChild(link);
                popup.appendChild(document.createElement('br'));
            }

            if (poi.google_link) {
                try {
                    const url = new URL(poi.google_link);

                    if (url.protocol === 'https:' || url.protocol === 'http:') {
                        const link = document.createElement('a');
                        link.href = url.href;
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';
                        link.textContent = 'View on Google Maps';
                        popup.appendChild(link);
                    }
                } catch (error) {
                    // Ignore invalid map links.
                }
            }

            marker.bindPopup(popup);
            poiClusters.addLayer(marker);
        });

        map.addLayer(poiClusters);

// Include the planned route and loaded GPX tracks in the map bounds.
        const mapBounds = L.latLngBounds([]);

        if (routeLine) {
            mapBounds.extend(routeLine.getBounds());
        }

        function fitMapToBounds() {
            if (mapBounds.isValid()) {
                map.fitBounds(mapBounds, {
                    padding: [20, 20]
                });
            } else {
                map.setView([0, 0], 2);
            }
        }

        const gpxColours = [
            '#d35400',
            '#2471a3',
            '#239b56',
            '#8e44ad',
            '#c0392b',
            '#117a65'
        ];

        const trackRegistry = Object.create(null);
        const activityList = document.getElementById('aussie-lap-gpx-activity-list');
        const activityItems = activityList
            ? activityList.querySelector('.aussie-lap-gpx-activity-items')
            : null;

        function showGpxTrack(trackKey) {
            const entry = trackRegistry[trackKey];

            if (!entry || !entry.layer) {
                return;
            }

            // Bring the route map into view when an activity is selected.
            const mapContainer = map.getContainer();

            if (mapContainer) {
                mapContainer.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }

            // Style each unique GPX layer once, even when it has several aliases.
            const styledEntries = new Set();

            Object.keys(trackRegistry).forEach(function (key) {
                const current = trackRegistry[key];

                if (
                    styledEntries.has(current) ||
                    !current.layer ||
                    typeof current.layer.eachLayer !== 'function'
                ) {
                    return;
                }

                styledEntries.add(current);

                const selected = current === entry;

                current.layer.eachLayer(function (child) {
                    if (typeof child.setStyle === 'function') {
                        child.setStyle({
                            color: current.colour,
                            opacity: selected ? 1 : 0.72,
                            weight: selected ? 7 : 4
                        });
                    }
                });
            });

            const bounds = entry.layer.getBounds();

            if (bounds && bounds.isValid()) {
                map.fitBounds(bounds, {
                    padding: [40, 40],
                    maxZoom: 16
                });
            }

        }

        window.AussieLapMapControls = {
            showTrack: showGpxTrack
        };

        if (!document.documentElement.dataset.aussieLapGpxClickHandler) {
            document.addEventListener('click', function (event) {
                const control = event.target.closest('[data-gpx-track-key]');

                if (!control) {
                    return;
                }

                const trackKey = control.getAttribute('data-gpx-track-key');

                if (
                    trackKey &&
                    window.AussieLapMapControls &&
                    typeof window.AussieLapMapControls.showTrack === 'function'
                ) {
                    event.preventDefault();
                    window.AussieLapMapControls.showTrack(trackKey);
                }
            });

            document.documentElement.dataset.aussieLapGpxClickHandler = '1';
        }

        function addActivityCard(track, metrics) {
            if (!activityItems) {
                return;
            }

            const card = document.createElement('article');
            card.className = 'aussie-lap-gpx-activity-card';

            const heading = document.createElement('h3');
            heading.textContent = (track.filename || 'GPX Activity').replace(/\.gpx$/i, '');
            card.appendChild(heading);

            const association = document.createElement('p');
            association.className = 'aussie-lap-gpx-activity-association';

            if (track.source === 'stop' && track.day) {
                association.textContent = track.title || ('Day ' + track.day);
            } else if (track.source === 'excursion') {
                association.textContent = 'Excursion: ' + (track.title || 'Cruise activity');
            } else {
                association.textContent = track.title || 'Adventure track';
            }

            card.appendChild(association);

            const details = document.createElement('p');
            details.className = 'aussie-lap-gpx-activity-details';
            const detailParts = [];

            if (metrics.distance) {
                detailParts.push(
                    'Distance: ' + metrics.distance.toFixed(1) + ' ' + metrics.distanceUnit
                );
            }

            if (metrics.hasElevation) {
                detailParts.push(
                    'Elevation gain: ' + Math.round(metrics.elevationGain) + ' ' +
                    metrics.elevationUnit + ' | Loss: ' +
                    Math.round(metrics.elevationLoss) + ' ' + metrics.elevationUnit
                );
            }

            details.textContent = detailParts.length
                ? detailParts.join(' · ')
                : 'Track details unavailable';

            card.appendChild(details);

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'aussie-lap-gpx-view-button';
            button.setAttribute('data-gpx-track-key', track.key);
            button.textContent = 'View on Map';
            card.appendChild(button);

            activityItems.appendChild(card);
            activityList.hidden = false;
        }

        let pendingGpxTracks = gpxTracks.length;

        if (!pendingGpxTracks) {
            fitMapToBounds();
        }

        gpxTracks.forEach(function (track, index) {
            const trackKey = track.key || (
                (track.source || 'gpx') + '-' +
                (track.source_id || 0) + '-' +
                (track.id || index)
            );
            const colour = gpxColours[index % gpxColours.length];

            track.key = trackKey;

            const entry = {
                track: track,
                layer: null,
                colour: colour
            };

            // Every source-specific key resolves to this one shared track entry.
            const trackAliases = Array.isArray(track.aliases)
                ? track.aliases
                : [trackKey];

            trackAliases.forEach(function (alias) {
                if (alias) {
                    trackRegistry[alias] = entry;
                }
            });

            if (!track.url || typeof L.GPX !== 'function') {
                pendingGpxTracks--;

                if (!pendingGpxTracks) {
                    fitMapToBounds();
                }

                return;
            }

            const gpxLayer = new L.GPX(track.url, {
                async: true,
                polyline_options: {
                    color: colour,
                    opacity: 0.9,
                    weight: 4
                }
            });

            entry.layer = gpxLayer;

            gpxLayer.on('loaded', function (event) {
                const loadedLayer = event.target;
                const trackBounds = loadedLayer.getBounds();

                if (trackBounds && trackBounds.isValid()) {
                    mapBounds.extend(trackBounds);
                }

                const popup = document.createElement('div');
                popup.className = 'aussie-lap-map-popup';

                const heading = document.createElement('strong');
                heading.textContent = track.title || track.filename || 'GPX Track';
                popup.appendChild(heading);

                if (track.filename) {
                    const filename = document.createElement('div');
                    filename.textContent = track.filename;
                    popup.appendChild(filename);
                }

                const distanceUnit = AussieLapRouteData.distanceUnit || 'km';
                const distanceValue = distanceUnit === 'mi'
                    ? loadedLayer.get_distance_imp()
                    : loadedLayer.get_distance() / 1000;

                if (Number.isFinite(distanceValue) && distanceValue > 0) {
                    const distance = document.createElement('div');
                    distance.textContent =
                        'Distance: ' + distanceValue.toFixed(1) + ' ' + distanceUnit;
                    popup.appendChild(distance);
                }

                const elevationGain = distanceUnit === 'mi'
                    ? loadedLayer.get_elevation_gain_imp()
                    : loadedLayer.get_elevation_gain();

                const elevationLoss = distanceUnit === 'mi'
                    ? loadedLayer.get_elevation_loss_imp()
                    : loadedLayer.get_elevation_loss();

                const hasElevation =
                    Number.isFinite(elevationGain) &&
                    Number.isFinite(elevationLoss) &&
                    (elevationGain > 0 || elevationLoss > 0);

                const elevationUnit = distanceUnit === 'mi' ? 'ft' : 'm';

                if (hasElevation) {
                    const elevation = document.createElement('div');
                    elevation.textContent =
                        'Elevation gain: ' + Math.round(elevationGain) + ' ' +
                        elevationUnit + ' | Loss: ' +
                        Math.round(elevationLoss) + ' ' + elevationUnit;
                    popup.appendChild(elevation);
                }

                loadedLayer.bindPopup(popup);

                addActivityCard(track, {
                    distance: Number.isFinite(distanceValue) && distanceValue > 0
                        ? distanceValue
                        : null,
                    distanceUnit: distanceUnit,
                    elevationGain: elevationGain,
                    elevationLoss: elevationLoss,
                    elevationUnit: elevationUnit,
                    hasElevation: hasElevation
                });

                pendingGpxTracks--;

                if (!pendingGpxTracks) {
                    fitMapToBounds();
                }
            });

            gpxLayer.on('error', function () {
                pendingGpxTracks--;

                if (!pendingGpxTracks) {
                    fitMapToBounds();
                }
            });

            gpxLayer.addTo(map);
        });

// Ensure correct sizing after the page has rendered.
        setTimeout(function () {
            map.invalidateSize();
        }, 300);
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            initialiseAussieLapMap
        );
    } else {
        initialiseAussieLapMap();
    }

})();
JS;

		wp_add_inline_script(
			'aussie-lap-markercluster',
			$script,
			'after'
		);
	},
	20
);


/**
 * Shortcode: [aussie_lap_route_map]
 */
add_shortcode(
	'aussie_lap_route_map',
	function ( $atts = array() ) {

		$atts = shortcode_atts(
			array(
				'adventure' => '',
			),
			$atts,
			'aussie_lap_route_map'
		);

		$adventure_id = function_exists( 'noiesmo_adventure_manager_get_adventure_id' )
		? noiesmo_adventure_manager_get_adventure_id( $atts['adventure'] )
		: 0;

		if ( ! $adventure_id ) {
			return '<p>Please select a valid Adventure for this route map.</p>';
		}

		$trip_details = function_exists( 'noiesmo_adventure_manager_get_trip_details' )
		? noiesmo_adventure_manager_get_trip_details( $adventure_id )
		: array();
		$trip_title   = $trip_details['trip_title'] ?? 'planned trip';

		$gpx_activity_list = ! empty( $trip_details['enable_gpx_tracks'] )
		? '
            <section
                id="aussie-lap-gpx-activity-list"
                class="aussie-lap-gpx-activity-list"
                aria-label="GPX Tracks and Activities"
                hidden>
                <h2>GPX Tracks &amp; Activities</h2>
                <div class="aussie-lap-gpx-activity-items"></div>
            </section>
        '
		: '';

		return '
        <div
            id="aussie-lap-route-map"
            class="aussie-lap-route-map"
            role="region"
            aria-label="' . esc_attr( 'Interactive map for ' . $trip_title ) . '">
        </div>

        <p class="aussie-lap-map-note">
            The route line is an overview connecting the planned stops,
            not a turn-by-turn navigation route. Select a marker to see
            the itinerary details for that location.
            Map data © OpenStreetMap contributors.
        </p>
        ' . $gpx_activity_list . '
    ';
	}
);
