# Noiesmo Adventure Manager — Shortcode Reference

Noiesmo Adventure Manager provides WordPress shortcodes for displaying Adventure information on pages and posts.

This reference documents the available shortcodes, their parameters and examples.

## 1. Selecting an Adventure

Most Adventure shortcodes accept an optional `adventure` parameter.

You can identify an Adventure using either:

- Its WordPress Adventure ID.
- Its Adventure slug.

For example:

`[aussie_lap_itinerary adventure="107"]`

Or:

`[aussie_lap_itinerary adventure="pacific-cruise"]`

If the `adventure` parameter is omitted, Noiesmo Adventure Manager can attempt to identify the Adventure from the current WordPress page.

Automatic page selection works when exactly one published Adventure is associated with the current page through its configured page associations.

If more than one Adventure matches, or no Adventure matches, specify the Adventure explicitly.

The countdown and Previous Adventures shortcodes have their own selection rules, described below.

## 2. Available Shortcodes

There are 10 registered display shortcodes.

### 2.1 Adventure Venues

**Shortcode:**

`[aussie_lap_venues]`

Displays Food & Drink Venues associated with an Adventure.

**Parameters:**

| Parameter | Required | Description |
|---|---|---|
| `adventure` | No | Adventure ID or slug. If omitted, page-based Adventure selection is attempted. |

**Examples:**

`[aussie_lap_venues]`

`[aussie_lap_venues adventure="107"]`

### 2.2 Cruise Overview

**Shortcode:**

`[aussie_lap_cruise_overview]`

Displays the cruise overview for the selected Adventure.

**Parameters:**

| Parameter | Required | Description |
|---|---|---|
| `adventure` | No | Adventure ID or slug. If omitted, page-based Adventure selection is attempted. |

**Examples:**

`[aussie_lap_cruise_overview]`

`[aussie_lap_cruise_overview adventure="mediterranean-cruise"]`

### 2.3 Route Map

**Shortcode:**

`[aussie_lap_route_map]`

Displays the route map for an Adventure, including its itinerary stop markers.

**Parameters:**

| Parameter | Required | Description |
|---|---|---|
| `adventure` | No | Adventure ID or slug. If omitted, page-based Adventure selection is attempted. |

**Examples:**

`[aussie_lap_route_map]`

`[aussie_lap_route_map adventure="107"]`

### 2.4 Itinerary

**Shortcode:**

`[aussie_lap_itinerary]`

Displays the itinerary for an Adventure.

**Parameters:**

| Parameter | Required | Description |
|---|---|---|
| `adventure` | No | Adventure ID or slug. If omitted, page-based Adventure selection is attempted. |
| `accordion` | No | Set to `true` to request accordion display. |

**Examples:**

`[aussie_lap_itinerary]`

`[aussie_lap_itinerary adventure="107"]`

`[aussie_lap_itinerary adventure="107" accordion="true"]`

### 2.5 GPX Tracks & Activities

GPX Tracks & Activities is integrated into the existing map, itinerary and cruise displays. It does not use a separate shortcode.

To display GPX tracks for an Adventure:

1. Edit the Adventure in WordPress.
2. Enable **Enable GPX Tracks & Activities** in the Adventure Details.
3. Assign GPX files to the Adventure, relevant itinerary stops or Places of Interest (including cruise excursions).
4. Make sure the page uses the appropriate existing shortcode for the content you want to display.

The existing shortcodes that can display GPX information include:

- `[aussie_lap_route_map]` — displays the map and its assigned GPX tracks.
- `[aussie_lap_itinerary]` — displays itinerary activities and links to their associated GPX tracks.
- `[aussie_lap_cruise_overview]` — supports GPX tracks assigned to cruise excursions.

Each shortcode accepts the normal `adventure` parameter described in this reference. No additional GPX shortcode parameter is required.

GPX tracks can be assigned at Adventure, Itinerary Stop and Place of Interest level. Multiple files can be assigned. The display can include distinct track colours, start and finish markers, track distance and elevation where available, and a **View on Map** action that highlights the selected track.

GPX support is disabled by default for existing Adventures. Enable it separately for each Adventure where GPX tracks are required.

Uploaded GPX files must be valid GPX 1.0 or GPX 1.1 XML, contain at least one track or route, and be no larger than 20 MB.

### 2.6 Adventure Countdowns

**Shortcode:**

`[aussie_lap_countdowns]`

Displays countdown cards for published Adventures.

**Parameters:**

| Parameter | Required | Description |
|---|---|---|
| `adventure` | No | Numeric Adventure ID. When omitted, countdowns for all published Adventures are displayed. |

**Examples:**

Display all published Adventure countdowns:

`[aussie_lap_countdowns]`

Display a countdown for one Adventure:

`[aussie_lap_countdowns adventure="107"]`

The countdown shortcode uses a numeric Adventure ID rather than the general ID-or-slug selection rule.

### 2.7 Adventure Gallery

**Shortcode:**

`[aussie_lap_gallery]`

Displays photos and videos associated with an Adventure.

**Parameters:**

| Parameter | Required | Description |
|---|---|---|
| `adventure` | No | Adventure ID or slug. If omitted, page-based Adventure selection is attempted. |
| `stop_id` | No | Numeric itinerary stop ID to restrict the gallery to that stop. |

**Examples:**

Display the Adventure gallery:

`[aussie_lap_gallery adventure="107"]`

Display media associated with one itinerary stop:

`[aussie_lap_gallery adventure="107" stop_id="123"]`

When `stop_id` is omitted, the gallery can display media across the Adventure's stops.

A stop ID must belong to the selected Adventure. An invalid stop or a stop belonging to another Adventure will not return that stop's gallery.

### 2.8 Previous Adventures

**Shortcode:**

`[aussie_lap_previous_adventures trip="your-trip-slug"]`

Displays a Previous Adventure gallery.

**Parameters:**

| Parameter | Required | Description |
|---|---|---|
| `trip` | Yes | Slug identifying the Previous Adventure. |

**Example:**

`[aussie_lap_previous_adventures trip="new-zealand-2026"]`

The `trip` parameter is required. It identifies a Previous Adventure rather than a current Adventure.

### 2.9 Places of Interest

**Shortcode:**

`[aussie_lap_places]`

Displays Places of Interest associated with an Adventure.

**Parameters:**

| Parameter | Required | Description |
|---|---|---|
| `adventure` | No | Adventure ID or slug. If omitted, page-based Adventure selection is attempted. |

**Examples:**

`[aussie_lap_places]`

`[aussie_lap_places adventure="107"]`

### 2.10 Combined Places and Venues

**Shortcode:**

`[aussie_lap_places_venues]`

Displays Places of Interest and Food & Drink Venues together.

**Parameters:**

| Parameter | Required | Description |
|---|---|---|
| `adventure` | No | Adventure ID or slug. If omitted, page-based Adventure selection is attempted. |

**Examples:**

`[aussie_lap_places_venues]`

`[aussie_lap_places_venues adventure="107"]`

This shortcode is useful when you want visitors to explore places and venues together on one page.

### 2.11 Trip Updates

**Shortcode:**

`[aussie_lap_updates]`

Displays updates associated with an Adventure.

**Parameters:**

| Parameter | Required | Description |
|---|---|---|
| `adventure` | No | Adventure ID or slug. If omitted, page-based Adventure selection is attempted. |

**Examples:**

`[aussie_lap_updates]`

`[aussie_lap_updates adventure="107"]`

## 3. Quick Reference Table

| Shortcode | Purpose | Main parameter |
|---|---|---|
| `[aussie_lap_venues]` | Food & Drink Venues | `adventure` |
| `[aussie_lap_cruise_overview]` | Cruise overview | `adventure` |
| `[aussie_lap_route_map]` | Route map | `adventure` |
| `[aussie_lap_itinerary]` | Itinerary | `adventure`, `accordion` |
| `[aussie_lap_countdowns]` | Adventure countdowns | `adventure` (numeric ID) |
| `[aussie_lap_gallery]` | Adventure media gallery | `adventure`, `stop_id` |
| `[aussie_lap_previous_adventures]` | Previous Adventure gallery | `trip` (required) |
| `[aussie_lap_places]` | Places of Interest | `adventure` |
| `[aussie_lap_places_venues]` | Combined Places and Venues | `adventure` |
| `[aussie_lap_updates]` | Trip updates | `adventure` |

## 4. Using Shortcodes in WordPress

1. Open the WordPress page or post where the information should appear.
2. Add a Shortcode block in the WordPress editor.
3. Paste the required shortcode into the block.
4. Save or update the page.
5. View the page on the website to check the result.

You can place different Noiesmo Adventure Manager shortcodes on separate pages or combine them where appropriate.

## 5. Troubleshooting

### Nothing is displayed

- Check that the shortcode name is correct.
- Confirm that the selected Adventure exists and is published.
- Check the Adventure ID or slug.
- If relying on page-based selection, confirm that the current page is associated with exactly one published Adventure.

### The wrong Adventure is displayed

Specify the intended Adventure explicitly using its ID or slug.

### A gallery is empty

- Confirm that media is associated with the selected Adventure.
- If using `stop_id`, confirm that the stop belongs to that Adventure.
- Check that the relevant media items are published and available.

### A map is empty

Check that the relevant itinerary stops, Places of Interest or venues have valid GPS coordinates, as appropriate.

### GPX tracks or activities are missing

- Edit the Adventure and confirm **Enable GPX Tracks & Activities** is enabled.
- Confirm that GPX files are assigned to the intended Adventure, itinerary stop or Place of Interest.
- Confirm that the relevant Adventure, stop or Place of Interest has been saved or updated.
- Check that the page uses the appropriate existing route map, itinerary or cruise overview shortcode.
- Confirm that each GPX file is no larger than 20 MB and contains valid GPX 1.0 or GPX 1.1 data with at least one track or route.

---

For installation and configuration instructions, see the **User Guide** and **Administrator & Installation Guide** in the `docs` directory.


## Facebook Integration

### Facebook Page Feed

Display recent posts from a configured Facebook Page.

**Shortcode:**

`[aussie_lap_facebook_feed page="feed-name"]`

**Attributes:**

- `page` — The configured feed name from the AUSSIE_LAP_FACEBOOK_FEEDS array in wp-config.php.

**Configuration:**

- AUSSIE_LAP_FACEBOOK_FEEDS maps feed names to Adventure slugs.
- AUSSIE_LAP_FACEBOOK_TOKENS maps Adventure slugs to secure JSON token-file paths.
- Each token file must contain an access_token and page_id.
- The Facebook Page ID must match the Page ID configured for the Adventure.

**Features:**

- Displays recent Facebook Page posts.
- Supports post text, dates, images, multiple attachments and supported video attachments.
- Includes a link to the original Facebook post.
- Successful feed responses are cached for 15 minutes.

**Security:** Keep token files outside publicly accessible website directories. Never publish access tokens or commit token files to source control.
