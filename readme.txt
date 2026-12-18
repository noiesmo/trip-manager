=== Noiesmo Adventure Manager ===
Contributors: noiesmo
Tags: trips, travel, itinerary, adventure, maps
Stable tag: 1.1.0
Tested up to: 7.2
Requires at least: 5.3
Requires PHP: 7.4
Donate link: https://paypal.me/MichaelNoiesen
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A flexible WordPress trip management system for adventures of all kinds.

== Description ==

Noiesmo Adventure Manager helps you organise, manage and share trips and adventures through your WordPress website.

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
* CSV itinerary importing and exporting with validation and preview.
* Optional Facebook connection and publishing.

GPX support is enabled separately for each Adventure and is disabled by default for existing Adventures. GPX files can be assigned to an Adventure, an itinerary stop or a cruise excursion. The maximum accepted GPX file size is 20 MB. Files must contain at least one valid GPX track or route.

The plugin retains its original internal identifiers and shortcode names for compatibility.

== Installation ==

1. Upload the plugin folder (`noiesmo-adventure-manager`) to the `/wp-content/plugins/` directory.
2. Activate the plugin through the WordPress Plugins menu.
3. Open the Noiesmo Adventure Manager administration menu.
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

== CSV Import and Export ==

Noiesmo Adventure Manager supports importing and exporting Adventure itineraries using CSV files.

The itinerary importer validates CSV data and provides a preview before applying changes. It can create new itinerary stops or update existing stops by matching day numbers within the selected Adventure.

Administrators can also export an existing Adventure itinerary as a CSV file for backup, editing or reuse.

The itinerary CSV template and import guide are included in the plugin repository's `resources` directory.

Itinerary CSV limits:
* Maximum file size: 2 MB.
* Maximum: 5,000 CSV data rows. This is a row limit, not a limit on itinerary days.

The itinerary template includes five optional route-point columns:
* Route Sequence
* Route Point Type
* Route Point
* Route Point Latitude
* Route Point Longitude

These columns support one Start point, zero or more Via points, and one Destination point per itinerary day. Multiple route-point rows for the same day are grouped into one itinerary stop. The first route-point row must contain the Day number; subsequent route-point rows may leave Day blank to inherit the preceding Day number, or repeat it.

Existing CSV files remain compatible. If route-point data is not supplied, existing saved via points are preserved. If route-point data is supplied, it replaces the saved via points for that day.

The Previous Adventures photo CSV importer has separate limits:
* Maximum file size: 5 MB.
* Maximum: 5,000 data rows.

== External services ==

= OpenStreetMap map tiles =

Maps may request tiles from OpenStreetMap tile services when visitors view a map. The visitor's browser makes these requests, which disclose normal web request information such as the visitor's IP address.

OpenStreetMap tile usage policy:
https://operations.osmfoundation.org/policies/tiles/

= OpenStreetMap Nominatim =

When an administrator uses the optional geocoding feature, Noiesmo Adventure Manager sends itinerary destination, accommodation and accommodation address search information to the Nominatim service. Returned coordinates and location information are stored in the local WordPress database for the relevant stop. Geocoding is not automatically performed for ordinary visitors.

Nominatim usage policy:
https://operations.osmfoundation.org/policies/nominatim/

= Facebook Graph API =

Facebook integration is optional and supports connection testing, publishing and displaying Facebook Page feeds.

Display a configured feed using:

[aussie_lap_facebook_feed page="feed-name"]

Feed names are mapped to Adventure slugs using the AUSSIE_LAP_FACEBOOK_FEEDS array in wp-config.php.

The AUSSIE_LAP_FACEBOOK_TOKENS array maps Adventure slugs to external JSON token-file paths. Each token file must contain an access_token and page_id. The Page ID must match the Facebook Page ID configured for that Adventure.

Store token files outside publicly accessible website directories and protect them with appropriate file permissions. Do not commit access tokens or token files to source control.

When an administrator tests a Facebook connection, the plugin sends the configured Page ID and access token to Meta to retrieve the Page ID and name.

When a visitor views a configured Facebook feed, the plugin retrieves Page posts and associated information from Meta, including post messages, dates, links, pictures and attachments. Successful feed responses are cached for 15 minutes, reducing repeated requests to Meta.

When an administrator publishes a post, the plugin sends the Facebook Page ID, configured access token and post message to Meta. Depending on the publishing action, the post is either submitted as unpublished or published publicly.

These requests are made to the Facebook Graph API. The Facebook Page ID and access token are transmitted to Meta as part of the API requests.

Graph API documentation:
https://developers.facebook.com/docs/graph-api/

Meta Privacy Policy:
https://www.facebook.com/privacy/policy/

= Bundled mapping libraries =

Leaflet 1.9.4, Leaflet.markercluster 1.5.3 and Leaflet-GPX are bundled locally with the plugin and are not loaded from a third-party CDN.

Leaflet is distributed under the BSD 2-Clause licence. Leaflet.markercluster is distributed under the MIT licence. Leaflet-GPX includes its original BSD-style licence and copyright notice. Licence notices are included in the plugin's assets/vendor directories.

== Changelog ==

= 1.1.0 =
* Added a Shortcode Directory to help users discover and use available shortcodes.
* Improved WordPress.org compatibility, including plugin-specific function and identifier prefixing.
* Added improved itinerary coordinate validation and CSV formula-injection protection.
* Improved EXIF GPS extraction for uploaded photographs.
* Added links from cruise route map popups to corresponding excursion details.
* Improved Delays post type registration and compatibility.
* Improved code quality, security and WordPress Plugin Check compliance.

= 1.0.3 =
* Added Camping Adventures with Overnight Trips, Weekend Getaways and Short Camping Adventures.
* Added dedicated Camping Adventure pages with campground details and photo albums.
* Added Camping-specific photo importing without itinerary stop requirements.
* Added capture-date grouping and location display for Camping photographs.
* Improved Touring photo gallery titles using clean location names.
* Preserved existing Touring and Cruise functionality.

= 1.0.2 =
* Rebranded the plugin as Noiesmo Adventure Manager.
* Improved security and validation across CSV imports, media management, GPX handling and Facebook publishing.
* Improved Previous Adventures media management and CSV importing.
* Improved Facebook feed and publishing reliability.
* Improved administration interfaces, accessibility and asset loading.
* Updated installation guides, user documentation and shortcode reference.

= 1.0.1 =
* Added optional GPX track and activity support for Road Adventures, Cruises and Standard Itineraries.
* Added multiple GPX tracks, track details and View on Map navigation.
* Added itinerary CSV export.
* Expanded itinerary CSV imports to support up to 5,000 data rows.
* Added ordered Start, Via and Destination route points to itinerary CSV import and export.
* Added support for importing route points into new Adventures and updating existing itineraries.
* Improved Adventure editing with the Classic Editor and administration instructions.
* Improved CSV import validation and compatibility with existing itinerary files.

== Licence ==

GPL-2.0-or-later.
