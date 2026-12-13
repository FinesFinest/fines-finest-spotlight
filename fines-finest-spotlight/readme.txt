=== Fines Finest Spotlight ===
Contributors: finesfinest
Tags: spotlight, featured, affiliate, seasonal, products
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Put products, offers or anything else in the spotlight for a while. What is no longer current moves to a review section by itself.

== Description ==

Fines Finest Spotlight gives your website one section that changes with the season. You create entries called spotlights, tick the ones that are current, and the plugin shows them with a block or a shortcode. Everything that is no longer current appears in a second section, the review of earlier spotlights. Nothing gets lost, nothing needs to be deleted.

Each spotlight has a title, an image, a short text, a longer text behind a toggle, a link and a button text. You can also set a start and an end date. On the start date the entry goes live, the day after the end date it moves to the review. Plan a season once and forget about it.

**What you can use it for**

* Partner products you recommend, with the link marked as sponsored
* Seasonal offers of a farm shop or a store without a shop system
* The course, workshop or offer of the month
* Events, releases, references or anything else that is current for a while

**Features**

* One block and one shortcode, same output
* Current and earlier spotlights as two views
* Optional start and end date per entry, evaluated in the timezone of your website
* Categories to group entries, with a filter in the block and shortcode
* Manual order plus date order
* One entry shows large with the image on the left, two or three show as cards side by side, the review shows compact cards
* The section disappears when there is nothing to show
* Styling in three steps: full plugin styling with your accent color and corner radius, layout only, or none at all. You can also add your own theme classes to the section, the cards and the button
* Partner links get rel="sponsored" and an optional label like "Ad". You decide per entry
* Maximum width, side space and "buttons from the theme" as settings, so it fits your layout without CSS
* Move an entry in or out of the spotlight with one click in the list
* A reminder in the list of spotlights before an entry ends, and a dashboard widget that warns when nothing would be current afterwards
* A note for logged-in editors on the website where an empty spotlight section sits. Visitors never see it
* A shortcode builder on the settings page: choose, copy, paste
* A quick form: title, text, image, link and dates of a spotlight on one plain page, without the editor
* Get the image from a web address straight into your media library
* Clears the page cache of WP Super Cache, W3 Total Cache, LiteSpeed Cache, WP Rocket and WP Fastest Cache when something changes, and once a day when a season starts or ends
* No tracking, no "powered by", no connection to any service of the author
* Translation ready, German translation available

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install it from the Plugins page.
2. Activate it.
3. Go to Spotlights → Quick add and create your first entry. For longer texts with blocks use Spotlights → Add new.
4. Put the "Spotlight" block on a page, or use the shortcode `[fines_finest_spotlight]`.
5. Choose styling and texts under Spotlights → Settings.

== Frequently Asked Questions ==

= How do I show the current spotlights? =

Add the "Spotlight" block to a page. In the block sidebar you choose the view, a category, the number of entries, the heading and more. Without the block editor use the shortcode:

`[fines_finest_spotlight]`

= How do I show earlier spotlights? =

Set the view of the block to "Earlier spotlights", or use:

`[fines_finest_spotlight view="archive"]`

= Which shortcode attributes are there? =

* `view`: `current` (default) or `archive`
* `category`: one or more category slugs, separated by commas
* `limit`: maximum number of entries. Default from the settings
* `title` and `intro`: heading and intro for this placement
* `header`: `yes` (default) or `no` to hide heading and intro
* `archive_url` and `archive_text`: link to the page with earlier spotlights. Only shown when there are earlier ones
* `anchor`: HTML ID of the section, default `spotlight` or `spotlight-archive`

Example: `[fines_finest_spotlight view="current" category="offers" limit="3" archive_url="/earlier-spotlights/"]`

= When is an entry current, and when is it in the review? =

An entry is current when it is published, the box "Currently in the spotlight" is checked, and today is inside its date range. Without dates it is current as long as the box is checked. Once the end date has passed it moves to the review. An entry with a start date in the future is scheduled and shown nowhere until that day. Entries without the box are always in the review.

"Today" follows the timezone set under Settings → General, not the server time.

= How does the layout work? =

One current entry shows with the image on the left and the text on the right. Two or three show as cards next to each other. More than three wrap into rows. The review shows compact cards.

= Can I use my own theme styles? =

Yes. Under Spotlights → Settings choose "Layout only" to keep the grid and spacing while colors and fonts come from your theme, or "None" to load no stylesheet at all. You can also add your own classes to the section, every card and the button, for example `card` and `btn btn-primary`. All plugin classes start with `ffspot-`, and colors, radius and spacing are CSS variables on `.ffspot`.

= Does the plugin connect to other servers? =

Not by itself. There is one optional field on the edit screen, "Get the image from a web address". If you enter the address of an image there and save, your website downloads that one file from the address you entered, with the WordPress function `media_sideload_image()`, and stores it in your media library. The request goes only to the server you named and contains nothing but the address of the file. Without an address in that field the plugin makes no outgoing requests.

= The section is empty. How do I notice? =

On the website, logged-in users who can edit posts see a small note where the empty section sits, with a link to the spotlights. Visitors see nothing. In the backend the list of spotlights reminds you up to seven days before an entry ends, and the Spotlight widget on the dashboard warns you when nothing would be current afterwards. You can hide the widget under Screen Options. Developers can switch the note on the website off with the filter `ffspot_show_editor_hint`.

= What does "partner link" mean? =

A partner link is a link you earn a commission from, or any other advertising link. For these entries the plugin adds `rel="sponsored"` to the link and shows the label from the settings, for example "Ad". You tick the box per entry, the default comes from the settings. Links to your own pages should not be partner links.

= Why does my page still show the old spotlights? =

Probably a page cache. The plugin clears WP Super Cache, W3 Total Cache, LiteSpeed Cache, WP Rocket and WP Fastest Cache when you save, trash or delete a spotlight and when a season starts or ends. For other caching setups hook into the action `ffspot_flush_cache`. A hosting cache in front of WordPress has to be cleared by hand or through the host.

= Does the daily check depend on visitors? =

It runs through WP-Cron, which WordPress triggers on page visits. On a quiet website the check may run a few hours late. If you want it exact, let your host call `wp-cron.php` once an hour.

= I used TL Spotlight before. What happens to my entries? =

Fines Finest Spotlight finds entries of the old type `tl_spotlight` and offers to take them over with one click. IDs and images stay, the current flag, link, button text and brand (as category) are carried across. Afterwards you replace the old shortcodes with the new ones. The notice tells you exactly which.

= Is the plugin available in German? =

Yes. A German translation exists and is maintained by the author. In the WordPress.org directory it is delivered as a language pack once it has been approved on translate.wordpress.org.

= What gets deleted when I remove the plugin? =

Nothing, unless you turn on "Remove all data" under Spotlights → Settings before you delete the plugin. Then spotlights, categories and settings go. Images always stay in the media library. Updates and deactivation never delete anything.

== External services ==

This plugin does not connect to any service by itself.

There is one optional field, "Get the image from a web address", on the edit screen and in the quick form. If an administrator or editor enters the address of an image there and saves, the website downloads that one file from the server named in the address, using the WordPress function `media_sideload_image()`, and stores it in the media library. The request is sent only to the server the user entered, only at that moment, and contains nothing but the request for that file. Which terms and privacy policy apply depends on the server the user chooses. Without an address in that field the plugin makes no outgoing requests.

== Screenshots ==

1. One current spotlight: image left, text right.
2. Three current spotlights as cards.
3. The review of earlier spotlights.
4. The edit screen with the spotlight settings box.
5. The settings page.
6. The shortcode builder.
7. The quick form.

== Changelog ==

= 2.1.2 =
* Fixed: on narrow screens the full-width button could be a few pixels wider than the card with some themes.
* Tested with WordPress 7.2.

= 2.1.1 =
* Changed: notices of the plugin only appear on its own screens. The welcome and migration hints also show on the Plugins page.
* Changed: the warning on the dashboard is now a regular dashboard widget that you can move or hide.

= 2.1.0 =
* New: settings for maximum width and space left and right.
* New: setting "Button from the theme". The buttons then get the standard WordPress button class and no colors from the plugin.
* New: move an entry in or out of the spotlight directly in the list.
* New: reminder in the list before a spotlight ends, with a clear warning when nothing would be current afterwards.
* New: logged-in editors see a note on the website where a spotlight section is empty. Visitors see nothing.
* New: shortcode builder on the settings page.
* New: quick form under Spotlights → Quick add to create or change a spotlight on one page.
* New: notices of the plugin appear in the block editor right after saving.
* Improved: settings page with tabs, status as colored labels in the list, tidier edit box.
* Improved: stricter escaping and input handling in the backend.

= 2.0.0 =
* First public release. This is the public continuation of a solution built for a client website, rewritten to work with any theme and any kind of entry.
* Categories instead of fixed brands.
* Start and end date per entry, evaluated in the site timezone.
* Manual order.
* Block for the editor, shortcode with English attributes.
* Settings page for styling, texts, limits and link behavior.
* Own stylesheet with CSS variables, three styling levels, no !important.
* Partner link flag per entry with rel="sponsored" and an optional label.
* Cache flushing for five caching plugins and a daily check for season changes.
* Migration from TL Spotlight.
* Translation ready, German translation available.

== Upgrade Notice ==

= 2.0.0 =
First public release.
