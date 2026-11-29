=== Trip Manager ===
Contributors: noiesmo
Tags: trips, travel, itinerary, adventure, maps, motorcycle, cruise, road trip
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

A flexible WordPress trip management system for adventures of all kinds.

== Description ==

Trip Manager helps you organise, manage and share trips and adventures through your WordPress website.

Originally developed for a motorcycle journey around Australia, the plugin has grown to support different types of adventures, including motorcycle trips, road trips and cruises.

Features include:

* Multiple Adventure management.
* Configurable Adventure details and starting locations.
* Itineraries and interactive route maps.
* Places and Points of Interest.
* Venue and food and drink management.
* Combined Places and Venues maps.
* Trip updates and delays.
* Adventure countdowns.
* Photo galleries.
* Previous Adventures and media.
* CSV itinerary importing with validation and preview.
* Optional Facebook connection and publishing.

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

== CSV resources ==

The plugin repository includes an itinerary CSV template and an import guide in the `resources` directory.

CSV uploads are limited to 2 MB.

== External services ==

Maps use Leaflet and Leaflet.markercluster, loaded from the unpkg CDN. Map tiles may use OpenStreetMap data.

Facebook integration is optional and communicates with the Facebook Graph API when configured.

== Licence ==

GPL-2.0-or-later.
