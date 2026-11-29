<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Trip Manager - Food & Drink Venues display.
 *
 */


/**
 * Load Leaflet on pages containing the venues shortcode.
 */
add_action('wp_enqueue_scripts', function () {

    if (!is_singular()) {
        return;
    }

    $page = get_queried_object();

    if (
        !$page instanceof WP_Post ||
        (
            !has_shortcode($page->post_content, 'aussie_lap_venues') &&
            !has_shortcode($page->post_content, 'aussie_lap_places_venues')
        )
    ) {
        return;
    }

    // Resolve the Adventure selected in the venues shortcode.
    $matches = array();

    preg_match(
        '/\[(aussie_lap_places_venues|aussie_lap_venues)([^\]]*)\]/',
        $page->post_content,
        $matches
    );

    $atts = !empty($matches[2])
            ? shortcode_parse_atts($matches[2])
            : array();

    $adventure = is_array($atts) && isset($atts['adventure'])
        ? $atts['adventure']
        : '';

    $adventure_id = aussie_lap_get_adventure_id($adventure);

    if (!$adventure_id) {
        return;
    }

    wp_enqueue_style(
        'aussie-lap-venues-leaflet',
        'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
        array(),
        '1.9.4'
    );

    wp_enqueue_style(
        'aussie-lap-venues-markercluster',
        'https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css',
        array('aussie-lap-venues-leaflet'),
        '1.5.3'
    );

    wp_enqueue_style(
        'aussie-lap-venues-markercluster-default',
        'https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css',
        array('aussie-lap-venues-markercluster'),
        '1.5.3'
    );
    wp_enqueue_script(
        'aussie-lap-venues-leaflet',
        'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
        array(),
        '1.9.4',
        true
    );

    wp_enqueue_script(
        'aussie-lap-venues-markercluster',
        'https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js',
        array('aussie-lap-venues-leaflet'),
        '1.5.3',
        true
    );

    wp_localize_script(
        'aussie-lap-venues-leaflet',
        'AussieLapVenuesData',
        array(
      'venues' => aussie_lap_get_public_venues($adventure_id),
      'places' => aussie_lap_get_public_places($adventure_id),
      'route'  => aussie_lap_get_public_route($adventure_id)
        )
    );

    $script = <<<'JS'
(function () {

    function initialiseVenuesMap() {

        const element = document.getElementById('lap-venues-map');

        if (!element || !window.L || !window.AussieLapVenuesData) {
            return;
        }

        const data = AussieLapVenuesData;
        const venues = data.venues || [];
        const places = data.places || [];
        const route = data.route || [];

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

        const allPoints = [];

    const markerGroup = L.markerClusterGroup({
        showCoverageOnHover: false,
        zoomToBoundsOnClick: true,
        spiderfyOnMaxZoom: true,
        spiderfyDistanceMultiplier: 1.5,
        maxClusterRadius: 35
    });

        // Draw the planned itinerary overview.
        if (route.length > 1) {

            const routePoints = route.map(function (point) {
                return [point.lat, point.lon];
            });

            L.polyline(routePoints, {
                color: '#2879b9',
                weight: 3,
                opacity: 0.8
            }).addTo(map);

            routePoints.forEach(function (point) {
                allPoints.push(point);
            });
        }

        // Add pub and roadhouse markers.
        venues.forEach(function (venue) {

            if (!venue.lat || !venue.lon) {
                return;
            }

            const marker = L.marker(
                [venue.lat, venue.lon],
                {
                    icon: L.divIcon({
                        className: 'lap-venues-map-icon',
                        html: '<span class="lap-venues-map-dot"></span>',
                        iconSize: [22, 22],
                        iconAnchor: [11, 11]
                    })
                }
);

            const popup = document.createElement('div');
            popup.className = 'lap-venues-map-popup';

            const heading = document.createElement('strong');
            heading.textContent = venue.title;
            popup.appendChild(heading);

            if (venue.type) {
                const type = document.createElement('div');
                type.textContent = venue.type;
                popup.appendChild(type);
            }

            const link = document.createElement('a');
            link.href = '#' + venue.card_id;
            link.textContent = 'View venue details';

            link.addEventListener('click', function (event) {
                  event.preventDefault();

                  const card = document.getElementById(venue.card_id);

                  if (!card) {
                      return;
                  }

                  const accordion = card.closest('details.lap-day-accordion');

                  if (accordion) {
                      accordion.open = true;
                  }

                  setTimeout(function () {
                      card.scrollIntoView({
                          behavior: 'smooth',
                          block: 'start'
                      });
                  }, 100);
              });

            popup.appendChild(link);

            marker.bindPopup(popup);

        markerGroup.addLayer(marker);

       allPoints.push([venue.lat, venue.lon]);
        });

    // Add blue markers for Places to See.
    places.forEach(function (place) {
        if (!Number.isFinite(place.lat) || !Number.isFinite(place.lon)) {
            return;
        }

        const marker = L.marker([place.lat, place.lon], {
            icon: L.divIcon({
                className: 'lap-places-map-icon',
                html: '<span class="lap-places-map-dot"></span>',
                iconSize: [22, 22],
                iconAnchor: [11, 11]
            })
        });

        const popup = document.createElement('div');
        popup.className = 'lap-venues-map-popup';

        const heading = document.createElement('strong');
        heading.textContent = place.title || 'Place to See';
        popup.appendChild(heading);

        if (place.category) {
            const category = document.createElement('p');
            category.textContent = place.category;
            popup.appendChild(category);
        }

        if (place.address) {
            const address = document.createElement('p');
            address.textContent = place.address;
            popup.appendChild(address);
        }

        if (place.access) {
            const access = document.createElement('p');
            access.textContent = place.access;
            popup.appendChild(access);
        }

        const link = document.createElement('a');
        link.href = '#' + place.card_id;
        link.textContent = 'View place details';

        link.addEventListener('click', function (event) {
            event.preventDefault();

            const card = document.getElementById(place.card_id);
            if (!card) {
                return;
            }

            const accordion = card.closest('details.lap-day-accordion');
            if (accordion) {
                accordion.open = true;
            }

            setTimeout(function () {
                card.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }, 100);
        });

        popup.appendChild(link);
        marker.bindPopup(popup);

        markerGroup.addLayer(marker);
        allPoints.push([place.lat, place.lon]);
    });

    markerGroup.addTo(map);

if (allPoints.length) {
            map.fitBounds(allPoints, {
                padding: [25, 25]
            });
        } else {
            map.setView([-25.5, 134], 4);
        }

        setTimeout(function () {
            map.invalidateSize();
        }, 300);
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            initialiseVenuesMap
        );
    } else {
        initialiseVenuesMap();
    }

})();
JS;

wp_add_inline_script(
    'aussie-lap-venues-markercluster',
    $script,
    'after'
);

}, 20);

/**
 * Sort venues by their associated itinerary day.
 */
function aussie_lap_sort_venues_by_route(&$venues) {

    usort($venues, function ($a, $b) {

        $stop_a = get_post_meta(
            $a->ID,
            '_lap_venue_stop_id',
            true
        );

        $stop_b = get_post_meta(
            $b->ID,
            '_lap_venue_stop_id',
            true
        );

        $day_a = $stop_a
            ? (int) get_post_meta($stop_a, '_lap_day_number', true)
            : 999999;

        $day_b = $stop_b
            ? (int) get_post_meta($stop_b, '_lap_day_number', true)
            : 999999;

        if ($day_a === $day_b) {
            return strcasecmp(
                get_the_title($a),
                get_the_title($b)
            );
        }

        return $day_a <=> $day_b;
    });
}
/**
 * Retrieve published venues for the map.
 */
function aussie_lap_get_public_venues($adventure_id) {
$posts = get_posts(array(
        'post_type'      => 'lap_venue',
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
aussie_lap_sort_venues_by_route($posts);

    $venues = array();

    foreach ($posts as $venue) {

        $latitude = get_post_meta(
            $venue->ID,
            '_lap_venue_latitude',
            true
        );

        $longitude = get_post_meta(
            $venue->ID,
            '_lap_venue_longitude',
            true
        );

        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            continue;
        }

        $venues[] = array(
            'title'   => html_entity_decode(
                get_the_title($venue),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            ),
            'type'    => html_entity_decode(
                get_post_meta(
                    $venue->ID,
                    '_lap_venue_type',
                    true
                ),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            ),
            'lat'     => (float) $latitude,
            'lon'     => (float) $longitude,
            'card_id' => 'lap-venue-' . $venue->ID
        );
    }

    return $venues;
}


/**
 * Retrieve published Places to See for the combined map.
 */
function aussie_lap_get_public_places($adventure_id) {
    $posts = get_posts(array(
        'post_type'      => 'lap_poi',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_query'     => array(
            array(
                'key'     => '_lap_adventure_id',
                'value'   => $adventure_id,
                'compare' => '='
            )
        )
    ));

    $places = array();

    foreach ($posts as $post) {
        $lat = get_post_meta($post->ID, '_lap_poi_latitude', true);
        $lon = get_post_meta($post->ID, '_lap_poi_longitude', true);

        if (!is_numeric($lat) || !is_numeric($lon)) {
            continue;
        }

        $places[] = array(
            'title'    => get_the_title($post->ID),
            'category' => get_post_meta($post->ID, '_lap_poi_category', true),
            'address'  => get_post_meta($post->ID, '_lap_poi_address', true),
            'access'   => get_post_meta($post->ID, '_lap_poi_access', true),
            'lat'      => (float) $lat,
            'lon'      => (float) $lon,
            'card_id'  => 'lap-place-' . $post->ID
        );
    }

    return $places;
}


/**
 * Retrieve itinerary coordinates for the route overview.
 */
function aussie_lap_get_public_route($adventure_id) {
    $posts = get_posts(array(
        'post_type'      => 'lap_stop',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_key'       => '_lap_day_number',
        'orderby'        => 'meta_value_num',
        'order'          => 'ASC',
        'meta_query'     => array(
            array(
                'key'     => '_lap_adventure_id',
                'value'   => $adventure_id,
                'compare' => '=',
            ),
        ),
    ));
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
        'lat' => (float) $starting_latitude,
        'lon' => (float) $starting_longitude
    );
}


    foreach ($posts as $stop) {

        $latitude = get_post_meta(
            $stop->ID,
            '_lap_latitude',
            true
        );

        $longitude = get_post_meta(
            $stop->ID,
            '_lap_longitude',
            true
        );

        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            continue;
        }

        $route[] = array(
            'lat' => (float) $latitude,
            'lon' => (float) $longitude
        );
    }

    return $route;
}

/**
 * Shortcode: [aussie_lap_venues adventure="around-australia"]
 */
add_shortcode('aussie_lap_venues', function ($atts = array()) {

    $atts = shortcode_atts(
        array(
            'adventure' => '',
        ),
        $atts,
        'aussie_lap_venues'
    );

    $adventure_id = function_exists('aussie_lap_get_adventure_id')
        ? aussie_lap_get_adventure_id($atts['adventure'])
        : 0;

    if (!$adventure_id) {
        return '<p>Please select a valid Adventure for these venues.</p>';
    }

    $trip_details = function_exists('aussie_lap_get_trip_details')
        ? aussie_lap_get_trip_details($adventure_id)
        : array();


    $distance_unit = in_array($trip_details['distance_unit'] ?? 'km', array('km', 'mi'), true)
        ? ($trip_details['distance_unit'] ?? 'km') : 'km';

    $venues = get_posts(array(
    'post_type'      => 'lap_venue',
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

aussie_lap_sort_venues_by_route($venues);

    ob_start();
    ?>

    <div class="lap-venues">

        <div class="lap-venues-intro">
            <h2>Food &amp; Drink Venues</h2>

            <p>
                A selection of restaurants, cafes, pubs, roadhouses and other
                food and drink venues associated with this trip.
            </p>
        </div>

        <div
            id="lap-venues-map"
            class="lap-venues-map"
            role="region"
            aria-label="Map showing food and drink venues along the trip">
        </div>

        <p class="lap-venues-map-note">
            <strong>Map legend:</strong>
            Blue line – planned itinerary overview.
            Orange markers – food and drink venues.
            Select a marker to view venue details.
            The route line is not a turn-by-turn navigation route.
            Map data © OpenStreetMap contributors.
        </p>

        <?php if (!$venues): ?>

            <div class="lap-venues-empty">
                No food and drink venues have been added yet.
            </div>

        <?php else: ?>

            <div class="lap-venues-grid">

                <?php foreach ($venues as $venue):

                    $id = $venue->ID;

                    $type = get_post_meta(
                        $id,
                        '_lap_venue_type',
                        true
                    );

                    $stop_id = get_post_meta(
                        $id,
                        '_lap_venue_stop_id',
                        true
                    );

                    $address = get_post_meta(
                        $id,
                        '_lap_venue_address',
                        true
                    );

                    $phone = get_post_meta(
                        $id,
                        '_lap_venue_phone',
                        true
                    );

                    $website = get_post_meta(
                        $id,
                        '_lap_venue_website',
                        true
                    );

                    $google = get_post_meta(
                        $id,
                        '_lap_venue_google_link',
                        true
                    );

            $latitude = get_post_meta(
            $id,
            '_lap_venue_latitude',
            true
            );

             $longitude = get_post_meta(
            $id,
            '_lap_venue_longitude',
            true
            );

    $google_directions_url = '';

        if ($google && esc_url($google)) {

        // Keep the manually entered Google Maps link.
        $google_directions_url = $google;

    } elseif (is_numeric($latitude) && is_numeric($longitude)) {

        // Use the venue coordinates.
        $google_directions_url = 'https://www.google.com/maps/dir/?api=1&destination=' .
            rawurlencode($latitude . ',' . $longitude);

    } elseif (!empty($address)) {

        // Fall back to the venue address.
        $google_directions_url = 'https://www.google.com/maps/dir/?api=1&destination=' .
            rawurlencode($address);

    } else {

    // Final fallback: search Google Maps for the venue name.
    $google_directions_url = 'https://www.google.com/maps/search/?api=1&query=' .
        rawurlencode(get_the_title($id));
}

                   $food = get_post_meta(
                        $id,
                        '_lap_venue_food',
                        true
                    );

                    $distance = get_post_meta(
                        $id,
                        '_lap_venue_distance',
                        true
                    );

                    $day = '';
                    $destination = '';

                    if (
                $stop_id &&
                aussie_lap_stop_belongs_to_adventure(
                    $stop_id,
                    $adventure_id
                )
            ) {
                        $day = get_post_meta(
                            $stop_id,
                            '_lap_day_number',
                            true
                        );

                        $destination = get_post_meta(
                            $stop_id,
                            '_lap_destination',
                            true
                        );
                    }

                ?>

                    <article
                        class="lap-venue-card"
                        id="lap-venue-<?php echo esc_attr($id); ?>"
                    >

                        <?php if (has_post_thumbnail($id)): ?>

                            <?php
                            echo get_the_post_thumbnail(
                                $id,
                                'large',
                                array(
                                    'loading' => 'lazy',
                                    'alt' => esc_attr(get_the_title($id))
                                )
                            );
                            ?>

                        <?php else: ?>

                            <div class="lap-venue-no-image">
                                Venue photograph coming soon
                            </div>

                        <?php endif; ?>


                        <div class="lap-venue-content">

                            <h3>
                                <?php echo esc_html(get_the_title($id)); ?>
                            </h3>

                            <?php if ($type): ?>

                                <span class="lap-venue-type">
                                    <?php echo esc_html($type); ?>
                                </span>

                            <?php endif; ?>


                            <?php if ($day || $destination): ?>

                                <div class="lap-venue-day">

                                    <?php if ($day): ?>
                                        Day <?php echo esc_html($day); ?>
                                    <?php endif; ?>

                                    <?php if ($destination): ?>
                                        – <?php echo esc_html($destination); ?>
                                    <?php endif; ?>

                                </div>

                            <?php endif; ?>


                            <?php if ($address): ?>

                                <p>
                                    <strong>Location:</strong>
                                    <?php echo esc_html($address); ?>
                                </p>

                            <?php endif; ?>


                            <?php if ($distance !== ''): ?>

                                <p>
                                    <strong>Distance from accommodation:</strong>
                                    <?php echo esc_html($distance); ?> <?php echo esc_html($distance_unit); ?>
                                </p>

                            <?php endif; ?>


                            <?php if ($venue->post_excerpt): ?>

                                <div class="lap-venue-description">
                                    <?php
                                    echo wp_kses_post(
                                        wpautop($venue->post_excerpt)
                                    );
                                    ?>
                                </div>

                            <?php endif; ?>


                            <?php if ($food): ?>

                                <p>
                                    <strong>Food & Dining:</strong>
                                </p>

                                <p>
                                    <?php echo esc_html($food); ?>
                                </p>

                            <?php endif; ?>


                            <?php if ($venue->post_content): ?>

                                <div class="lap-venue-description">
                                    <?php
                                    echo wp_kses_post(
                                        apply_filters(
                                            'the_content',
                                            $venue->post_content
                                        )
                                    );
                                    ?>
                                </div>

                            <?php endif; ?>


                            <div class="lap-venue-links">

            <?php if ($google_directions_url): ?>

                <a
                    href="<?php echo esc_url($google_directions_url); ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Google Maps directions
                    </a>

                <?php endif; ?>


                <?php if ($website && esc_url($website)): ?>
                                    <a
                                        href="<?php echo esc_url($website); ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Official website
                                    </a>

                                <?php endif; ?>


                                <?php if ($phone): ?>

                                    <a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $phone)); ?>">
                                        Call <?php echo esc_html($phone); ?>
                                    </a>

                                <?php endif; ?>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>

    <?php

    return ob_get_clean();

});
