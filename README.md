# Noiesmo Adventure Manager

**A flexible WordPress trip management plugin for adventures of all kinds.**

Noiesmo Adventure Manager helps you plan, manage and share adventures through your WordPress website.

Designed for road trips, motorcycle journeys, cruises and other adventures, Noiesmo Adventure Manager allows you to manage itineraries, maps, places, venues, photos, updates and previous adventures.

The plugin supports multiple Adventures within one WordPress installation.

## Features

- Create and manage multiple Adventures.
- Configure individual Adventure titles, descriptions and settings.
- Set starting locations and GPS coordinates.
- Build itineraries with stops, distances and accommodation information.
- Display interactive route maps.
- Upload and manage optional GPX tracks for Adventures, itinerary stops and cruise excursions.
- Display multiple GPX tracks with distinct colours, start and finish markers, and track information.
- Show GPX activity links within itinerary days and cruise excursions, with View on Map navigation.
- Manage Places of Interest.
- Manage Food & Drink Venues.
- Display combined Places and Venues maps.
- Publish trip updates and manage delays.
- Display countdowns to upcoming Adventures.
- Create photo and video galleries.
- Manage Previous Adventures and their media.
- Import itinerary information using CSV files.
- Import Previous Adventure photos using CSV files.
- Optional Facebook connection and publishing for individual Adventures.

## Documentation

Four guides are included in the `docs` directory:

| Document | Description |
|---|---|
| [User Guide](docs/USER-GUIDE.md) | Creating Adventures, managing itineraries, media, maps, GPX tracks, updates and CSV imports. |
| [GPX Tracks Guide](docs/GPX-TRACKS-GUIDE.md) | Uploading, assigning and displaying GPX tracks and activities. |
| [Shortcode Reference](docs/SHORTCODE-REFERENCE.md) | All registered shortcodes, their parameters and examples. |
| [Administrator & Installation Guide](docs/ADMIN-INSTALLATION-GUIDE.md) | Installation, configuration, permissions, integrations, security and maintenance. |

## Requirements

- A self-hosted WordPress installation.
- A web server running PHP with standard WordPress requirements.
- Internet access for map tiles and optional external services such as geocoding and Facebook publishing.

Specific minimum WordPress and PHP versions have not yet been formally established.

Mapping libraries are bundled locally with the plugin.

## Installation

1. Download the Noiesmo Adventure Manager plugin ZIP package.
2. In WordPress administration, open **Plugins → Add New Plugin**.
3. Select **Upload Plugin**.
4. Choose the ZIP package and select **Install Now**.
5. Activate **Noiesmo Adventure Manager**.
6. Open the Noiesmo Adventure Manager administration menu to configure your Adventures.

The main plugin file is:

`trip-manager.php`

For detailed installation and configuration instructions, see the [Administrator & Installation Guide](docs/ADMIN-INSTALLATION-GUIDE.md).

## Getting Started

1. Create a new Adventure.
2. Configure its title and activity descriptions.
3. Set the distance unit and currency.
4. Optionally enter a starting location and its GPS coordinates.
5. Add itinerary stops, Places, venues, photos and updates.
6. Create WordPress pages for the information you want to display.
7. Add the relevant Noiesmo Adventure Manager shortcodes to those pages.

Each Adventure can generally be selected using its numeric WordPress post ID or slug.

For example:

`[aussie_lap_route_map adventure="105"]`

Some shortcodes can identify an Adventure automatically from the current WordPress page when an explicit Adventure is not supplied.

See the [Shortcode Reference](docs/SHORTCODE-REFERENCE.md) for all available shortcodes and parameters.

## CSV Importing and Exporting

Noiesmo Adventure Manager includes separate itinerary CSV import and export workflows, as well as a Previous Adventure photo importer.

### Itinerary CSV Import and Export

The itinerary importer validates the CSV and provides a preview before changes are applied. The export function lets administrators download an Adventure's existing itinerary as a CSV file for backup, editing or reuse.

Included resources:

- `resources/itinerary-import-template-v2.csv` — CSV template with optional route-point columns.
- `resources/itinerary-csv-import-guide-v2.pdf` — itinerary CSV import instructions.

Limits:

- Maximum file size: 2 MB.
- Maximum: **5,000 CSV data rows**. This is a row limit, not a limit on itinerary days.

An import can create new itinerary stops or update existing stops by matching day number within the selected Adventure.

The five optional route-point columns are:

- `Route Sequence`
- `Route Point Type`
- `Route Point`
- `Route Point Latitude`
- `Route Point Longitude`

Route-point data uses one CSV row per point. Each route must contain one Start point, zero or more Via points, and one Destination point, ordered by Route Sequence. Multiple rows for the same day are grouped into one itinerary stop. The first route-point row for a day must contain its Day number; subsequent route-point rows may leave Day blank to inherit the preceding Day number, or repeat the Day number.

Existing CSV files remain compatible. If route-point columns are blank or omitted, existing saved via points are preserved. If route-point data is supplied, it replaces the saved via points for that day. Existing Adventures without via points continue to export as one conventional row per day.

Blank itinerary fields can replace existing values when an import updates a stop. Always review the CSV preview carefully before confirming an import.

### Previous Adventure Photo Import

The Previous Adventure photo importer associates existing WordPress Media Library JPEG images with a Previous Adventure.

Limits:

- Maximum CSV file size: 5 MB.
- Maximum: 5,000 data rows.

The images must already exist in the Media Library. The importer does not upload image files or import videos.

See the User Guide and Administrator & Installation Guide for the required CSV formats and further details.

## GPX Tracks & Activities

Noiesmo Adventure Manager supports optional GPX track uploads for Road Adventures, Cruises and Standard Itineraries. GPX display is controlled independently for each Adventure and is disabled by default for existing Adventures.

GPX files can be assigned to an Adventure, an individual itinerary stop, or a cruise excursion. When enabled, tracks are displayed on the route map using distinct colours, with start and finish markers. A GPX Tracks & Activities list provides the track name and available distance and elevation information. Where a track is associated with an itinerary day or cruise excursion, visitors can open it using the activity link. The View on Map action returns to the map, highlights the selected track and zooms to its extent.

The maximum accepted GPX file size is 20 MB. Files must contain at least one valid GPX track or route. See the [GPX Tracks Guide](docs/GPX-TRACKS-GUIDE.md) for setup and usage instructions.

## Facebook Integration

Facebook integration is optional and includes connection testing, publishing and displaying Facebook Page feeds.

### Facebook Feeds

Display a configured Facebook Page feed using:

`[aussie_lap_facebook_feed page="feed-name"]`

Feeds are configured in `wp-config.php` using the `AUSSIE_LAP_FACEBOOK_FEEDS` array. Each feed name maps to an Adventure slug.

The `AUSSIE_LAP_FACEBOOK_TOKENS` array maps Adventure slugs to secure JSON token-file paths. Each token file must contain an `access_token` and `page_id`. The Page ID must match the Facebook Page ID configured for that Adventure.

Store token files outside publicly accessible website directories and protect them with appropriate file permissions. Never commit token files or access tokens to source control.

Successful feed responses are cached for 15 minutes.

### Facebook Connection and Publishing

The plugin also includes Facebook connection testing and publishing functionality. Connections are configured for individual Adventures.

A Facebook Page and appropriately configured access credentials are required. Facebook permissions and API requirements are controlled by Meta and may change.

The plugin communicates with the Facebook Graph API.

See the Administrator & Installation Guide and Shortcode Reference for further details.

## Maps and External Services

### Bundled Mapping Libraries

Noiesmo Adventure Manager bundles the following mapping libraries locally. They are not loaded from a third-party CDN:

- Leaflet 1.9.4 — https://leafletjs.com/
- Leaflet.markercluster 1.5.3 — https://github.com/Leaflet/Leaflet.markercluster
- Leaflet-GPX — GPX track display and track information.

Their licence notices are included in:

- `assets/vendor/leaflet/LICENSE`
- `assets/vendor/leaflet.markercluster/LICENSE`
- `assets/vendor/leaflet-gpx/LICENSE`

Leaflet is distributed under the BSD 2-Clause licence. Leaflet.markercluster is distributed under the MIT licence. Leaflet-GPX is distributed under a BSD 2-Clause-style licence; its original copyright and licence notice is retained in the bundled licence file.

### OpenStreetMap Map Tiles

Noiesmo Adventure Manager maps may request map tiles from OpenStreetMap tile services. These requests are made by visitors' browsers when maps are displayed.

The tile service receives normal technical information associated with web requests, such as the visitor's IP address.

OpenStreetMap attribution is displayed with the maps.

Tile usage policy:

https://operations.osmfoundation.org/policies/tiles/

### OpenStreetMap Nominatim Geocoding

An administrator can optionally request geocoding for itinerary stops.

When this feature is used, Noiesmo Adventure Manager sends relevant destination, accommodation and accommodation address search information to the OpenStreetMap Nominatim service.

Nominatim returns location information, including coordinates, which Noiesmo Adventure Manager stores in the local WordPress database for the relevant stop.

Geocoding is initiated by an administrator; it is not performed automatically for ordinary site visitors.

Nominatim usage policy:

https://operations.osmfoundation.org/policies/nominatim/

### Facebook

When an administrator tests a Facebook connection or publishes an update, Noiesmo Adventure Manager communicates with the Facebook Graph API.

Depending on the action, information sent to Meta includes the Facebook Page ID, update message and configured access token required to authenticate the request.

Further information:

- Graph API documentation: https://developers.facebook.com/docs/graph-api/
- Meta Privacy Policy: https://www.facebook.com/privacy/policy/

## Compatibility

Noiesmo Adventure Manager retains its original internal PHP function prefixes, shortcode names, custom post type identifiers and existing data structures.

These identifiers are intentionally retained to support existing installations and data.

The plugin is designed to support multiple Adventures within one WordPress installation.

## Licence

Noiesmo Adventure Manager is licensed under the GNU General Public License version 2 or, at your option, any later version.

See the `LICENSE` file for the full licence text.

## Author

**Michael Noiesen**

GitHub: https://github.com/noiesmo

## Contributions and Feedback

Bug reports, suggestions and contributions are welcome through the GitHub repository:

https://github.com/noiesmo/trip-manager
