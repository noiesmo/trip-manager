<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Public itinerary route map.
 * Displays only selected public itinerary information.
 */

add_action('wp_enqueue_scripts', function () {

    if (!is_singular()) {
        return;
    }

    $page = get_queried_object();

    if (!$page instanceof WP_Post) {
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

        $shortcode_atts = shortcode_parse_atts($shortcode_match[1]);

    } elseif (
        preg_match(
            '/\[aussie_lap_cruise_overview([^\]]*)\]/',
            $page->post_content,
            $shortcode_match
        )
    ) {

        $shortcode_atts = shortcode_parse_atts($shortcode_match[1]);

    } else {

        return;
    }

    // Read the Adventure selected in the shortcode.
    $adventure_id = function_exists('aussie_lap_get_adventure_id')
        ? aussie_lap_get_adventure_id(
            is_array($shortcode_atts)
                ? ($shortcode_atts['adventure'] ?? '')
                : ''
        )
        : 0;

    // Do not load map data without a valid Adventure.
    if (!$adventure_id) {
        return;
    }

    $posts = get_posts(array(
        'post_type' => 'lap_stop',
        'post_status' => 'publish',
        'numberposts' => -1,
        'meta_key' => '_lap_day_number',
        'orderby' => 'meta_value_num',
        'order' => 'ASC',
        'meta_query' => array(
            array(
                'key'     => '_lap_adventure_id',
                'value'   => $adventure_id,
                'compare' => '=',
                'type'    => 'NUMERIC',
            ),
        )
    ));

    $trip_details = function_exists('aussie_lap_get_trip_details')
        ? aussie_lap_get_trip_details($adventure_id)
        : array();

    $distance_unit = in_array(
        $trip_details['distance_unit'] ?? 'km',
        array('km', 'mi'),
        true
    ) ? ($trip_details['distance_unit'] ?? 'km') : 'km';

    $decode_map_text = static function ($value) {
        return html_entity_decode(
            (string) $value,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );
    };

    $route = array();

// Add the optional Adventure starting location before Day 1.
$starting_details = function_exists('aussie_lap_get_trip_details')
    ? aussie_lap_get_trip_details($adventure_id)
    : array();

$starting_name = trim((string) ($starting_details['starting_location_name'] ?? ''));
$starting_latitude = $starting_details['starting_location_latitude'] ?? '';
$starting_longitude = $starting_details['starting_location_longitude'] ?? '';

if (
    $starting_name !== '' &&
    is_numeric($starting_latitude) &&
    is_numeric($starting_longitude) &&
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
        'lon'           => (float) $starting_longitude
    );
}

    foreach ($posts as $stop) {

        $latitude = get_post_meta($stop->ID, '_lap_latitude', true);
        $longitude = get_post_meta($stop->ID, '_lap_longitude', true);

        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            continue;
        }

        $date = get_post_meta($stop->ID, '_lap_date', true);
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

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('d/m/Y', strtotime($date));
        }

        $display_day = get_post_meta(
            $stop->ID,
            '_lap_display_day_number',
            true
        );

        if ($display_day === '') {
            $display_day = get_post_meta(
                $stop->ID,
                '_lap_day_number',
                true
            );
        }

        $raw_accommodation = $decode_map_text(get_post_meta(
            $stop->ID, '_lap_accommodation', true
        ));
        $raw_accommodation_type = $decode_map_text(get_post_meta(
            $stop->ID, '_lap_accommodation_type', true
        ));

        $private = (
            strtolower(trim($raw_accommodation_type)) === 'private' ||
            stripos($raw_accommodation, 'private accommodation') !== false
        );

        $accommodation_display = $raw_accommodation;
        if ($raw_accommodation !== '' && $raw_accommodation_type !== '' && !$private) {
            $accommodation_display .= ' – ' . $raw_accommodation_type;
        }

        $route[] = array(
            'day' => (int) $display_day,
            'original_day' => (int) $original_day,
            'delay_note' => $decode_map_text($change_note),
            'date' => $date,
            'destination' => $decode_map_text(get_post_meta(
                $stop->ID, '_lap_destination', true
            )),
            'accommodation' => $accommodation_display,
            'distance' => get_post_meta(
                $stop->ID, '_lap_distance', true
            ),
            'non_travel' => get_post_meta(
                $stop->ID, '_lap_non_travel_day', true
            ) === '1',
            'lat' => (float) $latitude,
            'lon' => (float) $longitude
        );
    }

// Retrieve cruise excursions linked to published itinerary stops.
    $adventure_slug = get_post_field('post_name', $adventure_id);

    $is_cruise = in_array(
        $adventure_slug,
        array('mediterranean-cruise', 'pacific-cruise'),
        true
    );

    $valid_stop_ids = wp_list_pluck($posts, 'ID');
    $poi_posts = array();

    if ($is_cruise && !empty($valid_stop_ids)) {
        $poi_posts = get_posts(array(
            'post_type'      => 'lap_poi',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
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
        ));
    }

    $pois = array();

    foreach ($poi_posts as $poi) {

        $latitude = get_post_meta($poi->ID, '_lap_poi_latitude', true);
        $longitude = get_post_meta($poi->ID, '_lap_poi_longitude', true);

        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            continue;
        }

        $pois[] = array(
            'title' => $decode_map_text($poi->post_title),
            'category' => $decode_map_text(get_post_meta($poi->ID, '_lap_poi_category', true)),
            'address' => $decode_map_text(get_post_meta($poi->ID, '_lap_poi_address', true)),
            'google_link' => get_post_meta($poi->ID, '_lap_poi_google_link', true),
            'access' => $decode_map_text(get_post_meta($poi->ID, '_lap_poi_access', true)),
            'lat' => (float) $latitude,
            'lon' => (float) $longitude
        );
    }

// Load Leaflet only on pages containing the route map.
    wp_register_style(
        'aussie-lap-leaflet',
        plugin_dir_url(__FILE__) . 'assets/vendor/leaflet/leaflet.css',
        array(),
        '1.9.4'
    );

    wp_enqueue_style('aussie-lap-leaflet');

    // Load Leaflet marker clustering styles.
    wp_register_style(
        'aussie-lap-markercluster',
        plugin_dir_url(__FILE__) . 'assets/vendor/leaflet.markercluster/MarkerCluster.css',
        array('aussie-lap-leaflet'),
        '1.5.3'
    );

    wp_enqueue_style('aussie-lap-markercluster');

    wp_register_style(
        'aussie-lap-markercluster-default',
        plugin_dir_url(__FILE__) . 'assets/vendor/leaflet.markercluster/MarkerCluster.Default.css',
        array('aussie-lap-markercluster'),
        '1.5.3'
    );

    wp_enqueue_style('aussie-lap-markercluster-default');

    // Load the custom route map stylesheet after Leaflet and MarkerCluster.
    wp_enqueue_style(
        'aussie-lap-route-map',
        plugin_dir_url(__FILE__) . 'assets/css/route-map.css',
        array('aussie-lap-markercluster-default'),
        filemtime(plugin_dir_path(__FILE__) . 'assets/css/route-map.css')
    );

    wp_register_script(
        'aussie-lap-leaflet',
        plugin_dir_url(__FILE__) . 'assets/vendor/leaflet/leaflet.js',
        array(),
        '1.9.4',
        true
    );

    wp_enqueue_script('aussie-lap-leaflet');

    // Load marker clustering after Leaflet.
    wp_register_script(
        'aussie-lap-markercluster',
        plugin_dir_url(__FILE__) . 'assets/vendor/leaflet.markercluster/leaflet.markercluster.js',
        array('aussie-lap-leaflet'),
        '1.5.3',
        true
    );

    wp_enqueue_script('aussie-lap-markercluster');

    wp_localize_script(
    'aussie-lap-leaflet',
    'AussieLapRouteData',
    array(
        'stops' => $route,
        'pois'  => $pois,
        'distanceUnit' => $distance_unit,
        'pacificCentered' => (stripos(get_the_title($adventure_id), 'Pacific') !== false)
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

        if (!stops.length) {
            element.textContent = 'No itinerary locations are currently available.';
            return;
        }

        const map = L.map(element, {
            scrollWheelZoom: false
        });

        L.tileLayer(
            'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
            {
                maxZoom: 19,
                attribution:
                    '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }
        ).addTo(map);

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

        const routeLine = L.polyline(points, {
            weight: 3,
            opacity: 0.8
        }).addTo(map);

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

// Fit the entire planned route into the map.
        map.fitBounds(routeLine.getBounds(), {
            padding: [20, 20]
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

}, 20);


/**
 * Shortcode: [aussie_lap_route_map]
 */
add_shortcode('aussie_lap_route_map', function ($atts = array()) {

    $atts = shortcode_atts(
        array(
            'adventure' => '',
        ),
        $atts,
        'aussie_lap_route_map'
    );

    $adventure_id = function_exists('aussie_lap_get_adventure_id')
        ? aussie_lap_get_adventure_id($atts['adventure'])
        : 0;

    if (!$adventure_id) {
        return '<p>Please select a valid Adventure for this route map.</p>';
    }

    $trip_details = function_exists('aussie_lap_get_trip_details')
        ? aussie_lap_get_trip_details($adventure_id)
        : array();
    $trip_title = $trip_details['trip_title'] ?? 'planned trip';

    return '
        <div
            id="aussie-lap-route-map"
            class="aussie-lap-route-map"
            role="region"
            aria-label="' . esc_attr('Interactive map for ' . $trip_title) . '">
        </div>

        <p class="aussie-lap-map-note">
            The route line is an overview connecting the planned stops,
            not a turn-by-turn navigation route. Select a marker to see
            the itinerary details for that location.
            Map data © OpenStreetMap contributors.
        </p>
    ';
});
