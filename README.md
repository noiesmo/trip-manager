# Trip Manager

**A flexible WordPress trip management plugin for adventures of all kinds.**

Trip Manager helps you organise, manage and share trips and adventures through your WordPress website.

It was originally developed to manage a motorcycle journey around Australia and has grown to support different types of adventures, including motorcycle trips, road trips and cruises.

The plugin retains its original internal identifiers and shortcode names to maintain compatibility with existing installations.

## Features

- Create and manage multiple Adventures.
- Configure individual Adventure titles and activity descriptions.
- Set a starting location and map coordinates for each Adventure.
- Build itineraries with stops, distances and accommodation information.
- Display interactive route maps.
- Manage Places and Points of Interest.
- Manage venues and food and drink locations.
- Display combined Places and Venues maps.
- Publish trip updates.
- Manage trip delays.
- Display countdowns to upcoming Adventures.
- Create photo galleries.
- Manage previous Adventures and their media.
- Import itinerary information using CSV files.
- Optional Facebook connection and publishing for individual Adventures.

## Requirements

- A self-hosted WordPress installation.
- A web server running PHP with standard WordPress requirements.
- Internet access for externally hosted map libraries and map tiles.

Specific minimum WordPress and PHP versions have not yet been formally established.

## Installation

1. Download or clone this repository.
2. Place the `trip-manager` plugin folder in your WordPress `wp-content/plugins/` directory.
3. In WordPress administration, open **Plugins**.
4. Activate **Trip Manager**.
5. Open the Trip Manager administration menu to configure your Adventures.

The main plugin file is:

`trip-manager.php`

## Getting started

1. Create a new Adventure.
2. Open its Adventure Details settings.
3. Enter the Adventure title and activity descriptions.
4. Configure the distance unit and accommodation currency.
5. Optionally enter a starting location name and its latitude and longitude.
6. Add the relevant itinerary stops, Places, venues, photos and updates.
7. Create WordPress pages for the information you want to display.
8. Add the relevant Trip Manager shortcodes to those pages.

Each Adventure can be selected by its numeric WordPress post ID or its slug.

For example:

`[aussie_lap_route_map adventure="105"]`

If an Adventure is not explicitly specified, some shortcodes can identify the Adventure from the current WordPress page.

## Shortcodes

The plugin retains its existing `aussie_lap_` shortcode prefix for compatibility.

| Shortcode | Purpose |
|---|---|
| `[aussie_lap_itinerary]` | Displays an Adventure itinerary. |
| `[aussie_lap_route_map]` | Displays the Adventure route map. |
| `[aussie_lap_places]` | Displays Places. |
| `[aussie_lap_venues]` | Displays venues. |
| `[aussie_lap_places_venues]` | Displays the combined Places and Venues map and listings. |
| `[aussie_lap_gallery]` | Displays a photo gallery. |
| `[aussie_lap_updates]` | Displays trip updates. |
| `[aussie_lap_countdowns]` | Displays upcoming Adventure countdowns. |
| `[aussie_lap_cruise_overview]` | Displays a cruise overview. |
| `[aussie_lap_previous_adventures trip="new-zealand-2026"]` | Displays a previous Adventure. |

### Shortcode examples

Display an itinerary:

`[aussie_lap_itinerary adventure="105"]`

Display a route map:

`[aussie_lap_route_map adventure="105"]`

Display Places and Venues:

`[aussie_lap_places_venues adventure="around-australia"]`

Display a cruise overview:

`[aussie_lap_cruise_overview adventure="105"]`

Display a previous Adventure:

`[aussie_lap_previous_adventures trip="new-zealand-2026"]`

The itinerary shortcode also supports an `accordion` attribute.

For example:

`[aussie_lap_itinerary adventure="105" accordion="true"]`

## Itinerary CSV import

Trip Manager includes an itinerary CSV importer with file validation and a preview process before importing.

The repository includes two useful resources:

- `resources/itinerary-import-template-v2.csv` — example CSV template.
- `resources/itinerary-csv-import-guide-v2.pdf` — CSV import instructions.

CSV uploads are limited to 2 MB.

Use the supplied template and guide when preparing itinerary data.

## Facebook integration

Facebook integration is optional.

The plugin includes Facebook connection testing and publishing functionality. Connections are configured for individual Adventures.

A Facebook Page and the appropriate Facebook access credentials are required to use publishing features. Facebook permissions and API requirements are controlled by Meta and may change.

The plugin communicates with the Facebook Graph API.

## Maps and external services

Trip Manager uses externally hosted mapping libraries:

- Leaflet 1.9.4 — https://leafletjs.com/
- Leaflet.markercluster 1.5.3 — https://github.com/Leaflet/Leaflet.markercluster

These libraries are loaded from the unpkg CDN.

Map tiles may use OpenStreetMap data. OpenStreetMap attribution is displayed with the maps.

OpenStreetMap tile usage information:
https://operations.osmfoundation.org/policies/tiles/

Leaflet is distributed under the BSD 2-Clause licence. Leaflet.markercluster is distributed under the MIT licence. Their respective licence terms apply to those projects.

## Compatibility

Trip Manager retains its original internal PHP function prefixes, shortcode names, custom post type identifiers and existing data structures.

These identifiers are intentionally retained to support existing installations and data.

The plugin is designed to support multiple Adventures within one WordPress installation.

## Licence

Trip Manager is licensed under the GNU General Public License version 2 or, at your option, any later version.

See the `LICENSE` file for the full licence text.

## Author

**Michael Noiesen**

GitHub: https://github.com/noiesmo

## Contributions and feedback

Bug reports, suggestions and contributions are welcome through the GitHub repository:

https://github.com/noiesmo/trip-manager
