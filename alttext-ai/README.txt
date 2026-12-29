=== Alt Text AI - Automatically generate image alt text for SEO and accessibility  ===
Contributors: alttextai,junaidkbr
Donate link: https://alttext.ai/?utm_source=wp&utm_medium=dl
Tags: image alt text, AI,  accessibility, alternative text, image to text
Requires PHP: 7.4
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 1.11.4
WC requires at least: 3.3
WC tested up to: 11.4.1
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
Terms of use: https://alttext.ai/terms?utm_source=wp&utm_medium=dl

Automatically sets the descriptive alt text of your images. Boosts your SEO and accessibility.

== Description ==

AltText.ai automatically generates alt text for your images.

**Automatic:** Every uploaded image is analyzed and alt text is automatically added to the image properties.

**Supports Multiple Formats:** Handles JPG, PNG, WebP, SVG, and AVIF images for comprehensive coverage across modern image formats.

**Optimized SEO for WooCommerce:** Our Ecommerce Vision system intelligently includes your product name in the generated alt text.

**Keyword-rich alt text:** Seamlessly integrates focus keyphrases from popular SEO plugins, including **Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework, SmartCrawl, and Squirrly SEO**, ensuring natural language optimization.

**Final Pass:** Run your own prompt on the generated alt text to control its final wording.

**Multiple Languages:** Over 130 languages for alternative text. Support for WPML and Polylang translations.

**Bulk Actions:** Use our Bulk Generate tool or bulk action dropdown to add alt text to existing images in your library.

**WP-CLI Support:** Automate alt text generation from the command line with `wp alttext generate`. Perfect for developers, agencies, and automated workflows.

**Review and Edit:** See what was processed and manually edit the generated alt text if desired.

**Try for FREE:** No credit card needed to start on a trial plan.

**External service:** This plugin relies on the AltText.ai API (https://alttext.ai/?utm_source=wp&utm_medium=dl) to generate alt text. When generating alt text, your image and your site's URL are sent to the AltText.ai API. See the [terms of use](https://alttext.ai/terms?utm_source=wp&utm_medium=dl) and [privacy policy](https://alttext.ai/privacy?utm_source=wp&utm_medium=dl).

== What we collect ==

* Sent only if you opt in: setup steps, and activation, reactivation, deactivation and uninstall events, with your plan and any deactivation reason or comment.
* Each event also carries an installation ID and event number, the site URL, environment, timestamp, your consent setting and the plugin version.
* Events are linked to your AltText.ai account. After a deactivation we may email the account owner once.
* Never sent: image contents, alt text, WordPress user IDs or other users' details.
* Never opted in: no automatic activity reports are sent, and Skip & deactivate sends no deactivation report.
* Turning reporting off sends one final consent-withdrawal event with your installation ID, event number, site URL, environment and timestamp to stop pending follow-up. It may be retried until received.
* A deactivation survey you submit is always sent. When reporting is off, it includes the site URL, environment and timestamp but no installation ID.
* Change it any time in Settings → Technical.

== External services ==

* Connect: clicking Connect to AltText.ai sends you to https://alttext.ai/connect/wordpress/new with your site URL, the address to return to, and your WordPress first name, last name and email address, so a new account can be filled in for you. When you return, the plugin sends the one-time code and your site URL to https://alttext.ai/api/v1/integrations/wordpress/exchange to get your API key. If usage data sharing is on, both steps also send the installation ID.

Accessibility fixes are off unless AltText.ai turns them on for your verified site. Until then the plugin loads no script on your pages.

* Settings sync: a connected site asks https://alttext.ai/api/v1/site_health/installation_credential whether fixes are available for it, hourly at first and once a day after AltText.ai answers no, sending your API key, the site URL and an ID the plugin makes for fixing. When they are, it gets a credential for this site, and every hour it reads this site's fix settings from https://alttext.ai/api/v1/site_health/delivery and reports the plugin version, the fixing script version, whether you paused fixes here, whether the plugin is active, deactivated or uninstalled, and the time. Deactivating or uninstalling the plugin sends that report once, even when usage data sharing is off.
* Image alt text: when the settings sync reports alt text waiting for images on this site, the plugin reads the list from https://alttext.ai/api/v1/site_health/source_writes (an image address and its alt text for each), saves the text on the matching Media Library image when that image's alt text is empty or was written by this plugin, and reports one result for each image to the same address: saved, already in place, saved with different text, image not found, or failed. If the image already has alt text that someone else wrote, the plugin leaves it as it is and sends that current alt text to AltText.ai with the result. Nothing is read or saved while fixes are paused on this site.
* The fixing script: when fixes are on, the plugin adds its bundled script, public/js/alttext-repairs.js, to your pages. In visitors' browsers it fetches this site's fix list from https://ujs.alttext.ai/r/ (a small pointer file and the list it names). No visitor data goes with those requests beyond the ordinary network details every request carries, such as the IP address and browser user agent.
* Error reports: if the script hits an error it sends one report with this site's public key, the script version, a reason code and the browser family. Never page content, cookies or the page address.
* Missed fixes: when a page has no fixes yet, the script may send one bounded request with the public key, the fix list version and the page path, without the query string, page content or cookies, so AltText.ai can check that page.
* Requests from visitors' browsers send no referrer.
* Terms: https://alttext.ai/terms?utm_source=wp&utm_medium=dl. Privacy: https://alttext.ai/privacy?utm_source=wp&utm_medium=dl.

== Demo Video ==
https://youtu.be/LpMXPbMds4U

== Installation ==

1. **Visit** Plugins > Add New
2. **Search** for "Alt Text AI"
3. **Install and Activate** Alt Text AI from your Plugins page
4. **Connect** your account: after activation the plugin opens its setup screen. Click **Connect to AltText.ai**. If you left setup, open AltText.ai in your WordPress admin menu and click **Continue setup** first.
5. **Sign in** or create a free account on [alttext.ai](https://alttext.ai/solutions/wordpress?utm_source=wp&utm_medium=dl) and you'll be sent back to WordPress, connected. An API key still works too: paste it in the setup screen or on the Settings page.
6. **Upload** an image to have alt text generated automatically!

== Frequently Asked Questions ==

See [our FAQ](https://alttext.ai/support?utm_source=wp&utm_medium=dl) for answers to our most common questions.

== Screenshots ==

1. Alt Text is automatically added when you upload an image.
2. WooCommerce product images have alt text optimized with the product name.
3. Add your API key on the settings page. You will see your current plan and usage.
4. The Bulk Update tool can be used to generate alt text for images already in your library.
5. Use the History page to review the generated alt text.

== Upgrade Notice ==
= 1.0.31 =
Added support for SEOPress keywords.

= 1.0.28 =
We now integrate Yoast, AllInOne, and RankMath focus keyphrases for alt text.

== Changelog ==

= 1.11.4 - 2026-12-28 =
* Improved: A site you add in AltText.ai after connecting the plugin is now verified within minutes of opening the plugin's settings.

= 1.11.3 - 2026-12-22 =
* Fixed: Bulk Generate now finishes on sites whose database tables don't support transactions, or use an older text encoding.
* Fixed: Bulk Generate now saves alt text on sites using database index plugins such as Index WP MySQL For Speed.
* Fixed: On WPML sites, editing alt text in the media pop-up no longer changes the image's other languages.
* Improved: Tested with WooCommerce 11.4.

= 1.11.2 - 2026-12-10 =
* Fixed: Deleting the plugin from the Plugins screen no longer fails with a critical error.

= 1.11.1 - 2026-12-07 =
* NEW: Connect your AltText.ai account without copying an API key. Setup shows what a full run of your library will cost before you start.
* NEW: Bulk Generate runs in the background, keeps going after you close the tab, and never charges you twice for the same image.
* NEW: Run out of credits mid-run? Buy more and the run picks up where it left off.
* NEW: Every run gets a results page listing each skipped image, why it was skipped, and how to fix it. Export it to CSV.
* NEW: Site checks confirm your connection, your credits, and that AltText.ai can reach your images. Settings got simpler too.
* Improved: Bulk runs never overwrite alt text a person wrote.
* Improved: AltText.ai now adds your prefix and suffix when it generates alt text, so they match your other AltText.ai integrations.
* Fixed: Images uploaded on WordPress 7.2 now get alt text, and upload notices display correctly.
* Fixed: Regenerating alt text and CSV sync both skip images you don't have permission to edit.
* Changed: Requires WordPress 6.0 or later.

= 1.10.46 - 2026-10-22 =
* Improved: Alt text generation for translated images on Polylang sites is more efficient.

= 1.10.45 - 2026-10-05 =
* Added: wp alttext generate --wc-products and --wc-only-featured match the Bulk Generate WooCommerce filters.

= 1.10.44 - 2026-10-02 =
* Changed: Credited The Builder for responsibly disclosing the issue fixed in 1.10.43.

= 1.10.43 - 2026-10-02 =
* Security: Bulk Generate now checks that you're allowed to edit each image before it generates or changes its alt text, so it skips images other users own that you can't edit. Thanks to The Builder for the responsible disclosure.

= 1.10.42 - 2026-10-01 =
* Security: Refresh Alt Text now checks that you're allowed to edit a post before it changes the post's content, including from the bulk action on the Posts screen. Thanks to Webbernaut and Wordfence for the responsible disclosure.

= 1.10.41 - 2026-09-30 =
* Added: Divi 5 support. Alt text is now generated for images and galleries built with the Divi 5 page builder.
* Improved: Refresh Alt Text now uses your SEO focus keyphrase for images that aren't attached to a post, including images in page builders.
* Improved: Tested with WordPress 7.1 and WooCommerce 11.1.

= 1.10.40 - 2026-09-29 =
* Improved: The custom prompt setting is now called Final Pass: run your own prompt on the generated alt text. The setting, its help text, and its docs link no longer mention ChatGPT; your saved prompt is unchanged.

= 1.10.39 - 2026-09-23 =
* Fixed: Multilingual sites using regional languages in Polylang or WPML (like French (Canada)) now get alt text in that language instead of the site's default language.

= 1.10.38 - 2026-09-02 =
* Fixed: Images that failed to download because your host was slow or briefly unreachable are now retried automatically instead of being skipped on the first attempt.

= 1.10.37 - 2026-08-19 =
* NEW: Option to remove the space between your custom prefix/suffix and the generated alt text, so you can wrap alt text in parentheses or brackets.
* NEW: The Generate button now appears in WordPress's "Image details" panel - the one that opens when you click an image already placed in a post and hit the pencil icon.
* Improved: The "file not found" setting is now labeled to match what it does. These images are always skipped; the checkbox controls whether each one is recorded in the error log.
* Improved: Connect to AltText.ai now appears above the API key field on the settings page, so the one-click option comes first.
* Fixed: The History screen no longer reports "Updated!" when a save actually failed.

= 1.10.36 - 2026-07-22 =
* NEW: Connect to AltText.ai in one click — link your account from the settings page without copying and pasting an API key.
* Fixed: On Polylang sites, images auto-generated on upload now get alt text in the correct language instead of falling back to the site default.

= 1.10.35 - 2026-05-04 =
* Fixed: WPML sites using modern BCP-47 codes (zh-Hans, zh-Hant, zh-SG, zh-Hant-HK, etc.) now generate Chinese alt text correctly instead of falling back to English. Also covers underscore variants (pt_PT, pt_BR, en_GB, en_US).

= 1.10.34 - 2026-04-21 =
* Fixed: Refresh Alt Text now works on YOOtheme Pro pages built with recent YOOtheme versions.
* Fixed: Chinese (Simplified) and Chinese (Traditional) alt text now generate correctly on WPML and Polylang sites. Previously both were falling back to English.

= 1.10.33 - 2026-03-25 =
* NEW: YOOtheme Pro page builder support — alt text now syncs correctly on YOOtheme-built pages

= 1.10.30 - 2026-03-06 =
* Fixed: Account verification timeout causing false "no credits" and "invalid API key" errors on slower hosts
* Improved: Clearer error message when API key verification fails due to connectivity issues

= 1.10.29 - 2026-02-24 =
* Improved: Plugin version now included in API requests

= 1.10.28 - 2026-02-22 =
* Fixed: Missing Elementor sync file that caused fatal error on plugin activation

= 1.10.26 - 2026-02-22 =
* Fixed: Stability improvements

= 1.10.22 - 2026-02-17 =
* NEW: Alt text now appears on page builder pages (Elementor, Divi, Beaver Builder, etc.) even when the builder strips it during editing
* Improved: Faster alt text syncing with batch processing for pages with many images

= 1.10.21 - 2026-02-06 =
* Fixed: Settings like "Automatically generate alt text" and "Use SEO keywords" could appear unchecked on fresh installs
* Fixed: WP-CLI status command reported incorrect auto-generation state on new installations

= 1.10.20 - 2026-02-04 =
* NEW: Better support for custom media storage plugins (S3, Cloudinary, etc.)
* Fixed: Occasionally, language dropdown could default to a language other than your WordPress site language

= 1.10.18 - 2026-01-30 =
* NEW: WP-CLI commands for developers — automate alt text generation from the command line with `wp alttext generate` and `wp alttext status`
* NEW: Full WordPress Multisite support — share one API key across your entire network and manage settings centrally
* NEW: Multilingual CSV import — upload alt text for thousands of images in multiple languages at once
* NEW: Polylang users now get automatic translations, matching the seamless WPML experience
* Improved: Stronger security controls for multisite network administrators
* Fixed: Bulk generation progress now displays correctly

= 1.10.15 - 2025-11-25 =
* Improved: WPML translations now process automatically when generating alt text for primary images
* Improved: Bulk generation prevents double-processing of WPML translated images
* Improved: Better error handling and tracking for multilingual alt text generation

= 1.10.13 - 2025-10-06 =
* Fixed: Non-administrator users can now save settings when given permission to access the plugin

= 1.10.12 - 2025-10-02 =
* Improved: Better language detection for multilingual sites using WPML and Polylang
* Improved: More reliable alt text generation with automatic retry on temporary errors
* Fixed: Alt text now generates correctly in the right language for translated images
* Fixed: Plugin no longer processes trashed or deleted images

= 1.10.11 - 2025-09-18 =
* Fixed: Alt text generated in media modal now more reliably persists

= 1.10.10 - 2025-09-11 =
* Fixed: Media Library bulk action now displays current progress

= 1.10.9 - 2025-09-10 =
* Improved: Bulk processing now runs up to 10x faster for sites with large media libraries
* Improved: Better handling of SVG images - they'll now process correctly without size restrictions
* Improved: If bulk generation gets interrupted, you can seamlessly continue right where you left off
* Improved: Memory usage optimized for shared hosting - plays nicer with resource limits

= 1.10.5 - 2025-08-01 =
* Improved: Enhanced bulk generation reliability with automatic progress saving and recovery
* Improved: Smarter error detection and handling during bulk operations
* Improved: Better user interface with cleaner notifications and consistent styling
* Fixed: Security improvements following WordPress best practices

= 1.10.4 - 2025-07-17 =
* Added: You can now choose regional variants for English (American/British) and Portuguese (Brazil/Portugal). Visit Settings → AltText.ai to select your preferred variant.

= 1.10.3 - 2025-07-02 =
* Added: Post type exclusion feature - Exclude images attached to specific post types from alt text generation
* Added: Bulk operation support for post type exclusions
* Fixed: Plugin conflict with Phoenix Media Rename causing fatal errors during bulk generation
* Tested: WordPress 6.8 compatibility

= 1.10.1 - 2025-06-24 =
* Fix potential bulk generation lockups on small images

= 1.10.0 - 2025-06-06 =
* Added: Configurable admin menu capability - Site admins can now control which user roles can access the AltText.ai admin menu

= 1.9.95 - 2025-04-23 =
* Introducing SVG & AVIF support! AltText.Ai is the only platform to support these new formats. Advanced image formats cost 2 credits per image; you can manage this feature in your account settings.

= older versions =
* see changelog.txt for details
