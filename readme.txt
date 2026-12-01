=== Trip Manager ===
Contributors: Michael Noiesen
Tags: trips, travel, itinerary, adventure, maps, motorcycle, cruise, road trip
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

A flexible WordPress trip management system for adventures of all kinds.

== Description ==

Trip Manager helps you organise, manage and share trips and adventures through your WordPress website.

Originally developed for a motorcycle journey around Australia, the plugin has grown into a flexible trip management system supporting motorcycle trips, road trips, cruises and other types of adventures.

Features include:

* Multiple Adventure management.
* Configurable Adventure details and starting locations.
* Itineraries and interactive route maps.
* Optional GPX track management for Road Adventures, Cruises and Standard Itineraries.
* Multiple coloured GPX tracks with start and finish markers.
* GPX activity links within itinerary days and cruise excursions.
* Track distance and elevation information where available, with View on Map navigation.
* Places and Points of Interest.
* Venue and food and drink management.
* Combined Places and Venues maps.
* Trip updates and delays.
* Adventure countdowns.
* Photo galleries.
* Previous Adventures and media.
* CSV itinerary importing with validation and preview.
* Optional Facebook connection and publishing.

GPX support is enabled separately for each Adventure and is disabled by default for existing Adventures. GPX files can be assigned to an Adventure, an itinerary stop or a cruise excursion. The maximum accepted GPX file size is 20 MB. Files must contain at least one valid GPX track or route.

The plugin retains its original internal identifiers and shortcode names for compatibility.

== Installation ==

1. Upload the Trip Manager folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the WordPress Plugins menu.
3. Open the Trip Manager administration menu.
4. Create an Adventure and configure its details.
5. Add the appropriate shortcodes to your WordPress pages.

The main plugin file is `trip-manager.php`.

== Shortcodes ==

[aussie_lap_itinerary]
[aussie_lap_route_map]
[aussie_lap_places]
[aussie_lap_venues]
[aussie_lap_places_venues]
[aussie_lap_gallery]
[aussie_lap_updates]
[aussie_lap_countdowns]
[aussie_lap_cruise_overview]
[aussie_lap_previous_adventures trip="new-zealand-2026"]

Most Adventure display shortcodes support an `adventure` attribute accepting an Adventure ID or slug.

Example:

[aussie_lap_route_map adventure="105"]

The itinerary shortcode supports an `accordion` attribute.

== GPX Tracks & Activities ==

When GPX support is enabled for an Adventure, its assigned tracks are displayed on the route map. Visitors can see the available tracks in the GPX Tracks & Activities list, including track names and available distance and elevation information.

Tracks associated with itinerary stops or cruise excursions can also be opened from their corresponding itinerary or excursion details. View on Map returns to the map, highlights the selected track and zooms to its extent.

== CSV resources ==

The plugin repository includes an itinerary CSV template and an import guide in the `resources` directory.

Itinerary CSV uploads are limited to 2 MB.

The Previous Adventures photo CSV importer has separate limits of 5 MB per file and 5,000 data rows.

== External services ==

= OpenStreetMap map tiles =

Maps may request tiles from OpenStreetMap tile services when visitors view a map. The visitor's browser makes these requests, which disclose normal web request information such as the visitor's IP address.

OpenStreetMap tile usage policy:
https://operations.osmfoundation.org/policies/tiles/

= OpenStreetMap Nominatim =

When an administrator uses the optional geocoding feature, Trip Manager sends itinerary destination, accommodation and accommodation address search information to the Nominatim service. Returned coordinates and location information are stored in the local WordPress database for the relevant stop. Geocoding is not automatically performed for ordinary visitors.

Nominatim usage policy:
https://operations.osmfoundation.org/policies/nominatim/

= Facebook Graph API =

Facebook integration is optional and supports connection testing, publishing and displaying Facebook Page feeds.

Display a configured feed using:

[aussie_lap_facebook_feed page="feed-name"]

Feed names are mapped to Adventure slugs using the AUSSIE_LAP_FACEBOOK_FEEDS array in wp-config.php.

The AUSSIE_LAP_FACEBOOK_TOKENS array maps Adventure slugs to external JSON token-file paths. Each token file must contain an access_token and page_id. The Page ID must match the Facebook Page ID configured for that Adventure.

Store token files outside publicly accessible website directories and protect them with appropriate file permissions. Do not commit access tokens or token files to source control.

Successful feed responses are cached for 15 minutes.

Trip Manager communicates with the Facebook Graph API to retrieve Page posts. Depending on the action, the Facebook Page ID and configured access token are sent to Meta as part of the API request.

Graph API documentation:
https://developers.facebook.com/docs/graph-api/

Meta Privacy Policy:
https://www.facebook.com/privacy/policy/

= Bundled mapping libraries =

Leaflet 1.9.4, Leaflet.markercluster 1.5.3 and Leaflet-GPX are bundled locally with the plugin and are not loaded from a third-party CDN.

Leaflet is distributed under the BSD 2-Clause licence. Leaflet.markercluster is distributed under the MIT licence. Leaflet-GPX includes its original BSD-style licence and copyright notice. Licence notices are included in the plugin's assets/vendor directories.

== Licence ==

GPL-2.0-or-later.
