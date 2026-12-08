# Noiesmo Adventure Manager — Administrator & Installation Guide

This guide is for WordPress administrators responsible for installing, configuring and maintaining Noiesmo Adventure Manager.

Noiesmo Adventure Manager is designed for different types of adventures, including road trips, motorcycle journeys, cruises and other travel activities.

## 1. Requirements

Noiesmo Adventure Manager runs as a WordPress plugin.

Before installation:

- Ensure WordPress and PHP are running on supported versions.
- Ensure the PHP **SimpleXML** and **DOM** extensions are enabled. These are required to validate uploaded GPX files.
- Ensure the web server can read the plugin files.
- Ensure WordPress can write to its normal uploads and temporary directories where required.
- Back up the WordPress database and website files before installing or updating the plugin.

The plugin includes its mapping libraries locally. An internet connection is still required for map tile services and optional external integrations.

## 2. Installation

### Installing from a ZIP File

1. Obtain the Noiesmo Adventure Manager plugin ZIP package.
2. Sign in to the WordPress administration area.
3. Open **Plugins → Add New Plugin**.
4. Select **Upload Plugin**.
5. Choose the Noiesmo Adventure Manager ZIP file.
6. Select **Install Now**.
7. Activate Noiesmo Adventure Manager.

Alternatively, an administrator with server access can install the plugin directory in the WordPress `wp-content/plugins` directory and activate it through WordPress.

### Updating the Plugin

Before updating:

1. Back up the database and website files.
2. Keep a copy of the current plugin version.
3. Review the release notes for the new version.
4. Install the new version using the normal WordPress plugin update or replacement process.
5. Check the WordPress dashboard and the Adventure pages after updating.

Do not delete or replace plugin files while an update is in progress.

## 3. Initial Configuration

After activation, Noiesmo Adventure Manager adds its administration menus to the WordPress dashboard.

The main administration areas include:

- Dashboard
- Adventures
- Itinerary Stops
- Reschedule Itinerary
- Places of Interest
- Food & Drink Venues
- Trip Photos / Videos
- Bulk Add Photos
- Previous Adventures
- Previous Adventure Media
- Import Previous Adventure Photos
- Trip Updates
- Facebook Publishing
- Import Itinerary
- Facebook Connection
- Geocode Stops

Some menus and functions require administrator-level permissions.

### Creating an Adventure

Open **Adventures** and create an Adventure.

Configure the Adventure details, including the following where applicable:

| Setting | Purpose |
|---|---|
| Adventure title | Name displayed for the Adventure |
| Activity singular | Name for one activity or day |
| Activity plural | Name for multiple activities or days |
| Description | Description of the Adventure |
| Website URL | Optional external Adventure website |
| Starting location name | Name of the starting location |
| Starting latitude | Optional starting GPS latitude |
| Starting longitude | Optional starting GPS longitude |
| Countdown date and time | Date and time used for the countdown |
| Currency | Currency used for displaying costs |
| Distance unit | Kilometres or miles |
| Track distance | Adventure distance tracking setting |
| Enable GPX Tracks & Activities | Enables optional GPX track display and management for this Adventure |
| Page associations | WordPress pages used for the Adventure's sections |

Available currency choices include AUD, USD, EUR, GBP, NZD, CAD, CHF and JPY.

Starting coordinates are optional. When supplied, latitude must be between -90 and 90, and longitude between -180 and 180.

### Page Associations

An Adventure can be associated with WordPress pages for:

- Introduction
- Itinerary
- Route map
- Places
- Venues
- Photo gallery
- Trip updates

These associations help Noiesmo Adventure Manager identify which Adventure should be displayed when a shortcode does not specify an Adventure explicitly.

Where more than one published Adventure could match a page, use an explicit Adventure ID or slug in the shortcode.

## 4. User Roles and Permissions

Noiesmo Adventure Manager uses WordPress capability checks to restrict administration functions.

The required capabilities vary by function.

Examples include:

| Function | Capability |
|---|---|
| Dashboard | `edit_posts` |
| Import Itinerary | `edit_posts` |
| Geocode Stops | `edit_posts` |
| Import Previous Adventure Photos | `edit_posts` |
| Reschedule Itinerary | `manage_options` |
| Facebook Connection | `manage_options` |
| Facebook Publishing | `manage_options` |
| Bulk Add Photos | `manage_options` |

Other content-management screens also use WordPress post and object editing permissions.

Custom content types can have their own capabilities. A site using customised roles or a membership plugin may need additional capability configuration.

Do not assume that every user who can edit ordinary WordPress posts can access every Noiesmo Adventure Manager administration screen.

## 5. Itinerary CSV Import and Export

The **Import Itinerary** screen allows an administrator or authorised editor to preview and import itinerary information. The same screen provides **Export Existing Itinerary**, which downloads an Adventure's current itinerary as a CSV file for backup, editing or reuse.

### File Requirements

- CSV format.
- Maximum file size: 2 MB.
- Maximum **5,000 CSV data rows**. This is a row limit, not a limit on itinerary days.
- A `Day` or `Day Number` heading is required.
- Day numbers must be positive integers.

The importer recognises the headings in the supplied itinerary template and supported aliases.

The template is located at:

`resources/itinerary-import-template-v2.csv`

A PDF explanation is also provided:

`resources/itinerary-csv-import-guide-v2.pdf`

### Preview and Validation

The importer validates the CSV before applying changes.

The preview displays the imported itinerary information. Review the preview and any validation messages before confirming the import.

The importer checks values including:

- Day numbers and repeated day numbers used for route-point rows.
- Dates and date formats.
- Day Types.
- Distance values.
- GPS coordinates.
- Route-point sequence, type and location.
- Required and optional fields.

Supported Day Types are:

- Travel Day
- Rest Day
- At Sea
- Port Day
- Activity Day

The older `Non-Travel Day` field is also supported for compatibility when a Day Type is not supplied.

### Route Points and Via Points

Five optional CSV columns support ordered route points within an itinerary day:

- `Route Sequence`
- `Route Point Type`
- `Route Point`
- `Route Point Latitude`
- `Route Point Longitude`

When route-point data is supplied, each route must contain one `Start` point, zero or more `Via` points, and one `Destination` point. The `Route Sequence` value determines their order.

Each route point occupies a separate CSV row. Rows with the same Day number are grouped into one itinerary stop; they do not create additional itinerary days. The first route-point row for a day must contain its Day number. Subsequent route-point rows may leave Day blank to inherit the preceding Day number, or repeat the Day number.

Latitude and longitude must either both be supplied or both be blank. Supplied coordinates must be valid.

The route-point columns are optional, so existing CSV files remain compatible. If route-point columns are blank or omitted, existing saved via points are preserved. If route-point data is supplied, it replaces the saved via points for that day. Supplying only Start and Destination points clears any saved via points.

### Important: Existing Stops Are Updated

The importer matches existing itinerary stops by day number within the selected Adventure.

A matching stop is updated. A day number that does not already exist creates a new stop.

When an existing stop is updated, imported itinerary values replace existing values. Blank itinerary CSV cells can clear existing information. The stop title and content are also replaced, and the stop is set to Published.

Existing via points are preserved when route-point data is not supplied. When route-point data is supplied, the imported Via points replace the saved Via points for that day.

Always use a complete and carefully reviewed CSV when updating an existing itinerary.

For routine schedule changes, use **Reschedule Itinerary** rather than importing an incomplete CSV.

## 6. Previous Adventure Photo Import

The **Import Previous Adventure Photos** function associates existing WordPress Media Library JPEG images with a Previous Adventure.

It does not upload image files and does not import videos.

### CSV Requirements

The CSV must contain these five headings in this exact order:

`FileName,TitleName,DateTimeOriginal,GPSLatitude,GPSLongitude`

Limits:

- Maximum CSV size: 5 MB.
- Maximum: 5,000 data rows.
- Supported image extensions: `.jpg` and `.jpeg`.
- Date format: `YYYY-MM-DD HH:MM:SS`.

GPS latitude and longitude must either both be supplied or both be blank. Supplied coordinates must be valid.

### Matching Media Library Images

The image must already exist in the WordPress Media Library.

The importer looks for supported filename variants, including:

- `filename-scaled.jpeg`
- `filename-scaled.jpg`
- `filename.jpeg`
- `filename.jpg`

The matching is based on the image filename. The attachment must be an image.

Images already associated with the same Previous Adventure are skipped rather than imported again.

### CSV File Location

Place the CSV file in the plugin's `data` directory on the server.

The public release contains an empty data directory. Personal CSV files are not included in the plugin package.

Use secure server access when transferring CSV files. Remove import files when they are no longer required, and do not leave personal information in a publicly accessible location.

## 7. Maps and GPS

Noiesmo Adventure Manager uses Leaflet and MarkerCluster libraries for interactive maps.

These libraries are bundled with the plugin under:

`assets/vendor/`

This avoids relying on a third-party JavaScript CDN to load the mapping libraries themselves.

### Map Tiles

The actual map background is supplied by an external map tile provider.

Consequently:

- Website visitors need an internet connection to load external map tiles.
- Map tile providers may receive visitor IP addresses and tile requests.
- The provider's terms and usage limits apply.
- Administrators should review the current provider configuration and applicable privacy requirements.

The locally bundled mapping libraries do not mean that map backgrounds are hosted locally.

### GPS Coordinates

Check coordinates when adding or importing locations.

Valid ranges are:

- Latitude: -90 to 90.
- Longitude: -180 to 180.

Incorrect or missing coordinates can prevent locations from appearing in their expected map positions.

### GPX Tracks & Activities

Noiesmo Adventure Manager supports optional GPX tracks and activity routes for Road Adventures, Cruises and Standard Itineraries.

#### Enabling GPX support

1. Open **Adventures** and edit the required Adventure.
2. Locate the Adventure Details settings.
3. Enable **Enable GPX Tracks & Activities**.
4. Save or update the Adventure.

GPX support is disabled by default for existing Adventures. Enabling it is an individual Adventure setting and does not change the map behaviour of other Adventures.

#### Assigning GPX files

GPX files can be assigned at three levels:

- **Adventure:** tracks associated with the overall Adventure.
- **Itinerary Stop:** tracks associated with a particular day or destination.
- **Place of Interest:** tracks associated with a place or cruise excursion.

Use the **Select GPX Tracks** button in the relevant editor to choose files from the WordPress Media Library or upload new files. Multiple GPX files can be assigned.

Save or update the relevant Adventure, itinerary stop or Place of Interest after making changes.

For cruise excursions, associate the excursion with its relevant itinerary stop as usual. GPX tracks assigned to the excursion can then be displayed with that activity.

#### GPX file requirements

Uploaded GPX files are validated before WordPress processes the upload.

- Maximum file size: **20 MB**.
- The file must contain valid GPX XML.
- GPX 1.0 and GPX 1.1 formats are supported.
- The document must contain at least one track or route.
- The PHP SimpleXML and DOM extensions must be available.

Files that do not meet these requirements are rejected with an upload error.

#### How GPX tracks are displayed

When GPX support is enabled and tracks have been assigned, the relevant map and itinerary displays can show:

- Multiple tracks using distinct colours.
- Start and finish markers.
- An activity list below the map.
- Track distance and elevation information where available.
- Links from itinerary days and cruise excursions to their associated tracks.

The **View on Map** action takes visitors to the map, highlights the selected track and adjusts the map view to show its extent.

GPX tracks supplement the existing itinerary and map information. Assigning a GPX file does not create another itinerary stop or day.

The GPX display uses the locally bundled Leaflet-GPX library. It does not require a separate GPX mapping library to be loaded from a third-party JavaScript CDN. Map backgrounds still use the configured external map tile provider described above.

## 8. Facebook Integration

Facebook integration is optional.

It allows authorised administrators to connect Facebook Pages and publish Adventure updates.

### Facebook Page Configuration

The Facebook Connection administration screen is used to configure the Facebook Page ID and test the connection.

The connection test checks the configured Page and returns identifying information. It does not publish a post.

### Access Token Configuration

Facebook access tokens are sensitive credentials.

Noiesmo Adventure Manager supports configuring token file locations using the `AUSSIE_LAP_FACEBOOK_TOKENS` array in `wp-config.php`, keyed by Adventure slug.

The configured token file contains the following JSON fields:

- `access_token`
- `page_id`

The Page ID in the token file must match the configured Facebook Page ID.

Important security requirements:

- Do not publish access tokens in website content, documentation or source control.
- Do not store token files in a publicly accessible website directory.
- Restrict file permissions to authorised server users.
- Do not share token files with other website administrators unless they are authorised to manage the integration.
- Review and replace tokens when they expire or are revoked.

### Displaying Facebook Feeds

Noiesmo Adventure Manager can display recent posts from a configured Facebook Page on a WordPress page.

Use this shortcode:

`[aussie_lap_facebook_feed page="feed-name"]`

The page attribute is the feed name configured in wp-config.php. It is not the Facebook Page ID or Adventure slug.

Two configuration arrays are required:

- AUSSIE_LAP_FACEBOOK_TOKENS maps Adventure slugs to secure JSON token-file paths.
- AUSSIE_LAP_FACEBOOK_FEEDS maps feed names to Adventure slugs.

Each Adventure must have its Facebook Page ID configured through the Facebook Connection administration screen.

Each token file must contain valid JSON with these fields:

- access_token
- page_id

The page_id must match the Page ID saved against the Adventure.

Security requirements:

- Store token files outside publicly accessible website directories.
- Restrict file permissions so only authorised server users can read them.
- Never put access tokens in shortcodes, page content or source control.
- Replace tokens if they expire or are revoked.

Successful feed responses are cached for 15 minutes.

The feed retrieves Page posts through the Facebook Graph API. Visitors see the returned post content and supported media on the WordPress page.

### Publishing Updates

The Facebook Publishing screen provides publishing options.

An unpublished test post is created with Facebook's `published=false` setting and is not shown publicly in the Page feed.

A public post uses `published=true` and can be visible to visitors of the Facebook Page.

Check the selected option and the destination Page before publishing.

If the result of a publishing request is uncertain, check the Facebook Page before trying again. This helps avoid accidentally publishing duplicate posts.

Facebook publishing requires administrator-level permissions.

## 9. Troubleshooting

### Plugin menus are missing

- Confirm that Noiesmo Adventure Manager is activated.
- Check that the current WordPress user has the required capability.
- Check for PHP errors in the WordPress or server logs.

### CSV importer rejects a file

- Confirm that the file is CSV format.
- Check the file size and row limits.
- Confirm that the headings match the required format.
- Check for duplicate day numbers or malformed rows.
- Review date and GPS values.
- Read the validation messages shown by the importer.

### Previous Adventure images cannot be matched

- Confirm that the images exist in the WordPress Media Library.
- Check the CSV filename against the original image filename.
- Confirm that the image is JPEG.
- Check that the CSV is in the plugin's `data` directory.
- Check that the web server can read the CSV file.

### Maps do not display

- Check the GPS coordinates.
- Check that the browser can reach the configured map tile provider.
- Check browser developer tools for JavaScript or network errors.
- Confirm that the map page contains the correct shortcode.

### GPX tracks are not displaying

- Edit the Adventure and confirm **Enable GPX Tracks & Activities** is enabled.
- Confirm that the GPX file is assigned to the intended Adventure, itinerary stop or Place of Interest.
- Confirm that the relevant item has been saved or updated after assigning the file.
- Check that the file is no larger than 20 MB and contains valid GPX 1.0 or GPX 1.1 data.
- Confirm that the GPX file contains at least one track or route.
- Check that the PHP SimpleXML and DOM extensions are enabled.
- Check the browser developer console for JavaScript errors.

### Facebook connection fails

- Confirm the Facebook Page ID.
- Check the token file path and file permissions.
- Confirm that the token file contains valid JSON with `access_token` and `page_id`.
- Confirm that the Page ID in the token file matches the configured Page ID.
- Check whether the access token has expired or been revoked.

## 10. Backups and Maintenance

Before making significant changes:

1. Back up the WordPress database.
2. Back up the website files, including the Noiesmo Adventure Manager plugin directory.
3. Keep copies of any CSV import files that are required for future reference.
4. Protect Facebook token files separately.
5. Test plugin updates on a staging or test website before applying them to a live website where possible.

Regularly review WordPress, PHP and plugin updates.

Keep the plugin's `data` directory free of unnecessary personal or temporary files.

## 11. Further Documentation

Other documentation supplied with Noiesmo Adventure Manager:

- `USER-GUIDE.md` — everyday Adventure management and user workflows.
- `SHORTCODE-REFERENCE.md` — shortcode names, parameters and examples.

The project README provides an overview of the plugin and links to the documentation.
