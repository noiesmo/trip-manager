# Noiesmo Adventure Manager — User Guide

Noiesmo Adventure Manager is a WordPress plugin for planning, managing and sharing adventures. It supports road trips, motorcycle journeys, cruises and other types of travel.

This guide covers the main features available to adventure owners and website administrators.

## 1. Getting Started

### Installing Noiesmo Adventure Manager

1. Install and activate the Noiesmo Adventure Manager plugin through the WordPress administration area.
2. After activation, the Noiesmo Adventure Manager menus will appear in the WordPress dashboard.
3. Open **Adventures** to create your first adventure.

### Creating an Adventure

Create a new Adventure and configure its details.

Depending on your plans, the settings can include:

- Adventure title and description.
- Singular and plural activity names, such as "Travel Day" and "Travel Days".
- Starting location name and optional GPS coordinates.
- Currency for displaying costs.
- Distance unit (kilometres or miles).
- Countdown date and time.
- Links to the WordPress pages used for the adventure's introduction, itinerary, route map, places, venues, gallery and updates.

Save the Adventure before adding its itinerary and related information.

## 2. Managing an Adventure

Noiesmo Adventure Manager provides separate areas for the main information associated with an Adventure.

### Itinerary Stops

Use **Itinerary Stops** to manage the individual days or activities in an Adventure.

An itinerary stop can contain information such as:

- Day number and date.
- Day type.
- Departure and arrival locations.
- Distance and route information.
- Travel notes and things to see.
- GPS coordinates and Google Maps links.
- Fuel stops.
- Accommodation details and costs.
- Itinerary change notes.

The available fields depend on the information relevant to your trip.

### Places of Interest

Use **Places of Interest** to manage attractions and other locations associated with an Adventure.

Places can be associated with an itinerary stop and displayed on the relevant maps and pages.

### Food and Drink Venues

Use **Food & Drink Venues** to manage restaurants, cafes, pubs and other venues.

Venue information can include its name, type, address, contact details, website and GPS coordinates.

### Trip Updates and Delays

Use **Trip Updates** to record news and information about an Adventure.

Delay information can be associated with itinerary stops where applicable.

### Photos and Videos

Use **Trip Photos / Videos** to manage media associated with an Adventure.

Media can be associated with relevant itinerary stops so visitors can browse photos and videos in the context of the trip.

### Maps and GPS

Noiesmo Adventure Manager uses GPS coordinates to display itinerary stops, Places of Interest and venues on interactive maps.

Check that latitude and longitude values are valid when entering location information. Latitude ranges from -90 to 90, and longitude ranges from -180 to 180.

#### GPX Tracks & Activities

Noiesmo Adventure Manager can display GPX tracks alongside the existing route map. GPX support is available for Road Adventures, Cruises and Standard Itineraries.

GPX tracks are optional and are enabled separately for each Adventure. Existing Adventures have GPX display disabled by default, so their existing maps are not changed unless you enable the feature.

**Enable GPX support**

1. Open the relevant Adventure in the WordPress dashboard.
2. Find the Adventure Details settings.
3. Enable **Enable GPX Tracks & Activities**.
4. Save or update the Adventure.

**Assigning GPX files**

GPX files can be assigned in three places:

- **Adventure:** Assign tracks to the Adventure itself when they apply to the overall trip rather than one particular day or excursion.
- **Itinerary Stop:** Edit the relevant itinerary stop and use its GPX track selection control to select one or more tracks for that day.
- **Cruise Excursion:** Edit the relevant Place of Interest or excursion and select its GPX track or tracks. The excursion should be associated with the appropriate itinerary stop.

Use the GPX selection control to choose existing GPX files from the WordPress Media Library or upload files through the media selector. Save or update the relevant Adventure, stop or excursion after making your selections.

The maximum accepted GPX file size is 20 MB. A file must contain at least one valid GPX track or route. Invalid or unsupported GPX files will not be accepted.

**What visitors see**

When GPX support is enabled and tracks have been assigned:

- Tracks appear on the route map using distinct colours.
- Start and finish markers identify the ends of each track.
- A **GPX Tracks & Activities** list appears below the map.
- The list displays the track name and available distance and elevation information.
- Tracks associated with itinerary stops or cruise excursions can also be opened from the corresponding day or excursion details.

Visitors can select **View on Map** to return to the map, highlight the selected track and zoom to its extent.

GPX tracks supplement the existing itinerary and map information. Assigning a GPX track does not create an additional itinerary stop or day.

## 3. Previous Adventures

Previous Adventures allow you to publish galleries from completed trips independently of your current Adventures.

### Creating a Previous Adventure

Create a Previous Adventure and enter its title and other relevant details.

### Managing Previous Adventure Media

Use **Previous Adventure Media** to manage photos and videos and associate them with the appropriate Previous Adventure.

Photos with GPS information can be displayed on maps.

### Bulk Adding Photos

The **Bulk Add Photos** feature allows an administrator to select multiple existing images from the WordPress Media Library and associate them with a published itinerary stop.

The selected images are used to create separate Trip Photo records associated with that stop and its Adventure.

Important:

- The selected images must already exist in the Media Library.
- The selected itinerary stop must be published and belong to an Adventure.
- Bulk Add Photos requires administrator-level permissions.
- Newly created Trip Photo records are saved as Drafts.
- Review the new records and publish them when they are ready to appear publicly.

### Importing Previous Adventure Photos

The **Import Previous Adventure Photos** tool can associate existing WordPress Media Library JPEG images with a Previous Adventure using a CSV file.

The CSV importer does not upload image files. The images must already exist in the WordPress Media Library.

The required CSV headings, in this exact order, are:

`FileName,TitleName,DateTimeOriginal,GPSLatitude,GPSLongitude`

Important requirements:

- Supported image extensions are `.jpg` and `.jpeg`.
- The filename must match an image in the Media Library.
- The date format must be `YYYY-MM-DD HH:MM:SS`.
- GPS latitude and longitude must both be supplied or both be blank.
- GPS coordinates must be valid.
- Images already associated with the same Previous Adventure are skipped.

The importer looks for the original image and supported WordPress scaled-image filename variants.

CSV files must be placed in the plugin's `data` directory on the server. The importer does not provide a browser file-upload field for these CSV files.

## 4. CSV Importing

Noiesmo Adventure Manager provides CSV importing for itinerary stops and Previous Adventure photos.

### Itinerary CSV Import and Export

Use **Import Itinerary** to preview and import itinerary information. The same administration page also provides **Export Existing Itinerary**, allowing you to download an Adventure's current itinerary as a CSV file for backup, editing or reuse.

The CSV template and import guide are available in the plugin's `resources` directory.

Import limits:

- Maximum CSV file size: 2 MB.
- Maximum **5,000 CSV data rows**. This is a row limit, not a limit on itinerary days.

The `Day` heading is required. Day numbers must be positive integers. A day can appear on multiple rows when those rows contain route-point information; the rows are grouped into one itinerary stop.

The importer validates the data and displays a preview before changes are applied. Review the preview carefully before confirming the import.

Supported Day Types include:

- Travel Day
- Rest Day
- At Sea
- Port Day
- Activity Day

The older `Non-Travel Day` field is also supported for compatibility when a Day Type is not supplied.

#### Route Points and Via Points

Five optional columns support ordered route points within an itinerary day:

- `Route Sequence` — the order of the point in the route.
- `Route Point Type` — `Start`, `Via` or `Destination`.
- `Route Point` — the point's location name or description.
- `Route Point Latitude` — optional GPS latitude.
- `Route Point Longitude` — optional GPS longitude.

When route-point data is supplied, each route must contain:

1. One `Start` point.
2. Zero or more `Via` points.
3. One `Destination` point.

Use `Route Sequence` to define their order. Each route point occupies its own CSV row. Multiple rows with the same Day number are grouped into one itinerary stop; they do not create additional itinerary days. The first route-point row for a day must contain its Day number. Subsequent route-point rows may leave Day blank to inherit the preceding Day number, or repeat the Day number.

Latitude and longitude must either both be supplied or both be blank. Supplied coordinates must be valid.

For example, one itinerary day could contain a Start at Walloon, Via points at Esk and Kilcoy, and a Destination at Gympie.

Existing CSV files remain compatible. The route-point columns are optional. If route-point columns are blank or omitted, existing saved via points are preserved. If route-point data is supplied, it replaces the saved via points for that day. Supplying only Start and Destination points therefore clears any saved via points.

#### Important: Updating Existing Itinerary Stops

An imported row updates an existing stop when its day number matches a stop in the selected Adventure. Otherwise, a new stop is created.

When an existing stop is updated:

- Its title is replaced using the arrival location, departure location or day number.
- Its content is replaced by the imported Travel Notes.
- Its status is set to Published.
- Its imported itinerary fields are updated.
- Blank CSV itinerary fields can replace existing values with blank values.
- Existing via points are preserved when route-point data is not supplied.

Do not use an incomplete CSV to make routine changes to existing stops. Check that the file contains all the information you want to retain before confirming an import.

For schedule changes after importing, use **Reschedule Itinerary** where appropriate.

### Previous Adventure Photo CSV Import

The Previous Adventure photo importer has a separate CSV format and workflow. It accepts JPEG images already present in the Media Library; it does not import itinerary information or video files.

If an import reports errors, check the CSV headings, row structure, filenames, dates and GPS coordinates.

## 5. Shortcodes

Noiesmo Adventure Manager uses WordPress shortcodes to display Adventure information on website pages.

Examples include:

- `[aussie_lap_itinerary]` — displays an itinerary.
- `[aussie_lap_route_map]` — displays a route map.
- `[aussie_lap_places]` — displays Places of Interest.
- `[aussie_lap_venues]` — displays Food & Drink Venues.
- `[aussie_lap_places_venues]` — displays Places and Venues together.
- `[aussie_lap_gallery]` — displays trip media.
- `[aussie_lap_updates]` — displays trip updates.
- `[aussie_lap_countdowns]` — displays Adventure countdowns.
- `[aussie_lap_cruise_overview]` — displays a cruise overview.
- `[aussie_lap_previous_adventures trip="your-trip-slug"]` — displays a Previous Adventure gallery.

Many shortcodes accept an `adventure` parameter to select the Adventure to display. Some can also use the Adventure associated with the current WordPress page.

For all shortcode parameters and examples, see the separate **Shortcode Reference** in the `docs` directory.

## 6. Facebook Integration

Noiesmo Adventure Manager includes optional Facebook integration for publishing Adventure updates to Facebook Pages.

The integration requires Facebook Page configuration and an appropriately configured access token.

Administrators can use the Facebook Connection and Facebook Publishing screens to configure and manage the integration.

Access tokens are sensitive credentials. Store token files securely outside the publicly accessible website directory and restrict access to authorised server users.

A connection test checks the configured Facebook Page connection. It does not publish a post.

The publishing screen distinguishes between creating an unpublished test post and publishing a post publicly. Check the selected publishing option before proceeding.

Facebook integration is optional. Noiesmo Adventure Manager's core itinerary, map, gallery and Adventure features do not require it.

## 7. Troubleshooting

### Maps are missing or do not display correctly

- Check that the relevant locations have valid latitude and longitude values.
- Confirm that the correct Adventure is selected.
- Check that the page contains the appropriate Noiesmo Adventure Manager shortcode.
- Check the browser console for JavaScript errors.
- Ensure the website can load its map tile provider.

### GPX tracks are not displaying

- Confirm that **Enable GPX Tracks & Activities** is enabled in the relevant Adventure's Details.
- Check that the GPX file is assigned to the intended Adventure, itinerary stop or cruise excursion.
- Save or update the Adventure, stop or excursion after changing its GPX selections.
- Confirm that the file is a valid GPX track or route and is no larger than 20 MB.
- Check that the page uses the appropriate route map, itinerary or cruise overview shortcode.
- Check the browser console for JavaScript errors if the map loads but the GPX track does not appear.

### Itinerary locations are missing

- Check that the itinerary stops belong to the intended Adventure.
- Confirm that the stops have valid coordinates.
- Check that the correct Adventure is selected by the shortcode or page configuration.

### Images are not displaying

- Confirm that the image exists in the WordPress Media Library.
- Check that the media item is associated with the correct Adventure or Previous Adventure.
- Check the image URL and WordPress media permissions.

### CSV imports report errors

- Use the correct CSV template and headings.
- Check that the file is within the size and row limits.
- Check that required values are present.
- Check dates, day numbers and GPS coordinates.
- Review the import preview and any reported errors before confirming.

### A shortcode does not display the expected information

- Check the shortcode spelling.
- Check the Adventure ID or slug, if supplied.
- Confirm that the Adventure and related content are published.
- Check that the shortcode is placed on the intended WordPress page.

---

For detailed shortcode options, installation settings and administrator configuration, see the other documents in the `docs` directory.
