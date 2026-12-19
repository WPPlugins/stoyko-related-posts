=== Stoyko Related Posts ===
Contributors: stoykome
Tags: related posts, carousel, elementor, content similarity
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.7
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display related posts based on local textual similarity, with carousel, grid and list layouts.

== Description ==
Uses a local FULLTEXT index and weighted word similarity. No external API is required. Configure appearance, result count and responsive columns in Settings > Stoyko Related Posts. Indexing uses WP-Cron. Requires a database supporting FULLTEXT indexes.

== Installation ==
1. Upload and activate the plugin.
2. Open Settings > Stoyko Related Posts.
3. Add [stoyko_related_posts] to a single post template or use the Elementor widget.

== Changelog ==
= 1.1.7 =
* Use unique prefixes for plugin declarations, assets and stored data.
* Migrate legacy settings and index; remove bundled translations and manual text domain loading.
= 1.1.6 =
* Document bundled translation loading and the slide number translation placeholder.
= 1.1.5 =
* Add English interface and bundled Bulgarian translations.
* Add author metadata and GPL license file.
= 1.1.4 =
* Add minimum distinct matching terms, candidate-frequency weighting and conservative Bulgarian article normalization.
* Add administrator-only diagnostics and flexible carousel card height.
* Reuse existing index; no rebuild required.
= 1.1.3 =
* Add left, centered and automatic fill grid alignment.
* Allow grid cards to grow for long titles.
= 1.1.2 =
* Sanitize thumbnail HTML and document escaped Elementor renderer output.
* Add tested WordPress version header.
= 1.1.1 =
* Prepare SQL table identifiers, cache index count and document custom index queries.
* Add license and readme.
= 1.1.0 =
* Add grid and list layouts.
