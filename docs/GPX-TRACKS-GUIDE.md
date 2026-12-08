# Noiesmo Adventure Manager — GPX Tracks & Activities Guide

This guide explains how to enable, upload, assign and display GPX tracks using Noiesmo Adventure Manager.

GPX Tracks & Activities is an optional feature for Road Adventures, Cruises and Standard Itineraries. It adds GPS track information to the existing maps and itinerary displays without changing the underlying itinerary structure.

## 1. Overview

GPX files contain GPS track or route information recorded by navigation devices, GPS applications and other mapping tools.

Noiesmo Adventure Manager can use these files to display activities and routes alongside an Adventure's existing itinerary.

The feature supports:

- GPX tracks assigned to an entire Adventure.
- GPX tracks assigned to individual itinerary stops.
- GPX tracks assigned to Places of Interest, including cruise excursions.
- Multiple GPX tracks displayed using distinct colours.
- Start and finish markers.
- Track distance and elevation information where available.
- Links from itinerary days and cruise excursions to their associated tracks.
- A View on Map action to locate and highlight a selected track.

GPX support is controlled separately for each Adventure.

## 2. Enable GPX Tracks & Activities

GPX support must be enabled for an Adventure before its GPX tracks can be displayed.

1. Open the WordPress administration dashboard.
2. Go to **Adventures**.
3. Edit the Adventure.
4. Locate the Adventure Details settings.
5. Enable **Enable GPX Tracks & Activities**.
6. Save or update the Adventure.

GPX support is disabled by default for existing Adventures. This ensures their current map displays remain unchanged unless an administrator enables the feature.

Enable the setting separately for each Adventure that requires GPX tracks.

## 3. GPX File Requirements

Noiesmo Adventure Manager validates GPX files before WordPress processes an upload.

The requirements are:

| Requirement | Details |
|---|---|
| File type | GPX |
| Maximum file size | 20 MB |
| XML format | Valid GPX XML |
| Supported versions | GPX 1.0 and GPX 1.1 |
| Required content | At least one track or route |

Files containing only waypoints, without a track or route, do not meet the upload requirements.

The PHP SimpleXML and DOM extensions must be enabled on the web server for GPX validation.

Invalid, empty, unsupported or oversized files are rejected.

## 4. Assign GPX Files

GPX files can be assigned at three levels.

### Adventure-level tracks

Assign a GPX file directly to an Adventure when the track relates to the overall trip rather than one particular itinerary day or excursion.

1. Edit the Adventure.
2. Locate its GPX Tracks & Activities selection control.
3. Select one or more existing GPX files or upload new files.
4. Save or update the Adventure.

### Itinerary Stop tracks

Assign GPX files to an individual itinerary stop when the track relates to a particular day, destination or activity.

1. Open **Itinerary Stops**.
2. Edit the required stop.
3. Locate the GPX Tracks & Activities section.
4. Select one or more GPX files.
5. Save or update the itinerary stop.

### Place of Interest and cruise excursion tracks

Assign GPX files to a Place of Interest when the track relates to that particular place or activity.

For cruise excursions:

1. Open **Places of Interest**.
2. Edit the relevant excursion.
3. Locate its GPX Tracks & Activities section.
4. Select one or more GPX files.
5. Save or update the excursion.

The excursion should be associated with its appropriate itinerary stop so that it appears in the correct itinerary context.

### Selecting and uploading files

Use the **Select GPX Tracks** button in the relevant editor.

The media selector allows administrators to:

- Select existing GPX files from the WordPress Media Library.
- Upload new GPX files.
- Select multiple GPX files for the same Adventure, stop or Place of Interest.

Save or update the relevant record after changing its GPX selections.

## 5. How GPX Tracks Are Displayed

When GPX support is enabled and tracks have been assigned, Noiesmo Adventure Manager integrates them into the existing map and itinerary displays.

### Route map

The route map can display:

- The Adventure's existing itinerary stop markers.
- Assigned GPX tracks using distinct colours.
- Start and finish markers for each track.
- The associated GPX activity information.

The GPX tracks supplement the existing map content.

### GPX Tracks & Activities list

An activity list appears below the map when GPX tracks are available.

The list can include:

- Track name.
- Distance.
- Elevation information where available.
- The associated Adventure, itinerary stop or excursion.

### View on Map

Visitors can use **View on Map** from an associated activity.

This action:

1. Returns the visitor to the route map.
2. Highlights the selected GPX track.
3. Adjusts the map view to show the track's extent.

### Itinerary days and cruise excursions

Tracks assigned to itinerary stops or cruise excursions can be opened from their corresponding day or excursion details.

This allows visitors to explore the GPS activity without searching through an unrelated list of tracks.

Assigning a GPX file does not create an additional itinerary stop, day or excursion.

## 6. Existing Shortcodes

GPX Tracks & Activities does not introduce a separate shortcode.

It integrates with the existing Noiesmo Adventure Manager shortcodes.

| Shortcode | GPX integration |
|---|---|
| `[aussie_lap_route_map]` | Displays the route map and assigned GPX tracks. |
| `[aussie_lap_itinerary]` | Displays itinerary activities and links to their associated GPX tracks. |
| `[aussie_lap_cruise_overview]` | Supports GPX tracks assigned to cruise excursions. |

Use the normal `adventure` parameter to select an Adventure when required.

For example:

`[aussie_lap_route_map adventure="107"]`

`[aussie_lap_itinerary adventure="107"]`

`[aussie_lap_cruise_overview adventure="107"]`

The Adventure must have **Enable GPX Tracks & Activities** enabled, and the relevant GPX files must be assigned.

## 7. Troubleshooting

### GPX Tracks & Activities is not available

- Edit the Adventure and check that **Enable GPX Tracks & Activities** is enabled.
- Confirm that the Adventure has been saved or updated.
- Check that you are editing the intended Adventure.

### A GPX file cannot be uploaded

- Confirm that the file is no larger than 20 MB.
- Confirm that it is a valid GPX 1.0 or GPX 1.1 document.
- Confirm that it contains at least one track or route.
- Check that the PHP SimpleXML and DOM extensions are enabled.
- Review the upload error displayed by WordPress.

### A GPX track does not appear on the map

- Confirm that GPX support is enabled for the Adventure.
- Check that the file is assigned to the correct Adventure, itinerary stop or Place of Interest.
- Save or update the relevant record after changing its GPX selection.
- Confirm that the page contains the appropriate route map, itinerary or cruise overview shortcode.
- Check the browser developer console for JavaScript errors.

### An excursion activity is missing

- Confirm that the GPX file is assigned to the correct Place of Interest or excursion.
- Check that the excursion is associated with the appropriate itinerary stop.
- Confirm that the relevant records have been saved or updated.

### Distance or elevation information is missing

Distance and elevation information depends on the data available in the GPX file. Some files may not contain elevation values.

## 8. Mapping Libraries and External Services

Noiesmo Adventure Manager bundles its GPX display library locally with the plugin.

The GPX display uses Leaflet and Leaflet-GPX. These libraries do not need to be loaded from a third-party JavaScript CDN.

The actual map background is supplied by the configured external map tile provider. Visitors therefore still need an internet connection to load map tiles.

The map tile provider's terms, usage limits and privacy requirements continue to apply.

---

For general Adventure and itinerary instructions, see the **User Guide**.

For server requirements, installation and administrator configuration, see the **Administrator & Installation Guide**.

For shortcode parameters and examples, see the **Shortcode Reference**.
