# SmokyVerse Listings Widget (Starter)

This starter WordPress plugin provides the shortcode:

`[smokyverse_listings_widget]`

## Install

1. Copy `smokyverse-listings-widget/` into `wp-content/plugins/`.
2. Activate **SmokyVerse Listings Widget** in WordPress Admin.
3. Add `[smokyverse_listings_widget]` using:
   - Elementor **Shortcode** widget, or
   - WordPress **Shortcode** block.

## Behavior

- Attempts to fetch public listing markup from `https://business.smokyfans.com/`.
- Uses a conservative scraper (`wp_remote_get` + `DOMDocument`/`DOMXPath`).
- Caches listing data in a 15-minute transient (`smokyverse_listings_cache_v1`).
- If scraping fails or no parseable listings are found, it falls back to verified demo listings so output always renders.

## Category Filter

Uses server-rendered query-string links, e.g.:

`?smokyverse_category=Services`

Supported categories:

- All
- Attractions
- Cabins
- Dining
- Services
- Weddings
- Religious
- Outdoor

## Notes

- This is a safe starter for shortcode-based true-widget embedding.
- Directorist direct integration is future work and should replace scraping when final data access is defined.
