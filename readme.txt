=== Products Coming Soon for WooCommerce ===
Contributors: fahadmahmood, invoicepress
Tags: coming soon, woocommerce, pre-launch, upcoming products, maintenance mode
Requires at least: 6.0
Tested up to: 7.1
Stable tag: 2.0.2
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show WooCommerce products as Coming Soon, release them automatically by date or stock level, or put your whole store in Coming Soon mode.

== Description ==

**Products Coming Soon for WooCommerce** lets customers see products before they can buy them. Tick one box on a product and the Add to Cart button is replaced by a "Coming Soon" message in the shop, on the product page and in block themes.

= Free features =

* **One-click Coming Soon** in the Publish box of every product.
* **Automatic release** on an arrival date and time (uses WP-Cron, released to the minute, no page-load queries).
* **Stock based availability**: show Coming Soon while stock is at or below a number you choose.
* **Purchase protection**: coming soon products cannot be bought, even through direct add-to-cart links.
* **Works with classic and block themes**, WooCommerce Cart/Checkout blocks and High-Performance Order Storage (HPOS).
* **Custom message** with an `{date}` placeholder, custom button label, message position and CSS.
* **Optional badge** on product images and **hide price** for coming soon products.
* **Product list column and filter** to see what is coming soon at a glance.
* **Site-wide Coming Soon mode**: a clean placeholder page for visitors (503 + noindex for SEO) while logged-in team members see the real site. No core files are modified.
* Lightweight: no Bootstrap, no icon fonts, no external requests.

= Pro features =

The Pro build adds a `pro` folder to the plugin. When the folder is present, Pro features switch on automatically; without it, the free features work as usual.

* **"Notify me when available"** email capture with automatic release emails and one-click unsubscribe.
* **Live countdown timer** on product pages and the site-wide page.
* **Quick Edit and Bulk Edit** for coming soon status and arrival date.
* **Variation level** coming soon status and arrival date.
* **Per-product custom messages.**
* **Subscriber manager** with CSV export, plus WordPress privacy export/erase integration.
* **Site mode extras**: secret preview link, IP allow-list, launch countdown, email capture.
* **Shortcodes**: `[woo_coming_soon product_id="123"]` and `[woo_cs_countdown product_id="123"]`.

[Get Pro](https://shop.androidbubbles.com/product/woo-coming-soon)

= Developers =

Useful hooks: `woo_cs_is_coming_soon` (filter), `woo_cs_notice_html` (filter), `woo_cs_notice_message_raw` (filter), `woo_cs_product_released` (action), `woo_cs_product_saved` (action), `woo_cs_site_bypass` (filter).

== Installation ==

1. Upload the plugin to `/wp-content/plugins/woo-coming-soon` or install it from the Plugins screen.
2. Activate it.
3. Edit any product and tick **Coming Soon** in the Publish box.
4. Optional: go to **WooCommerce > Coming Soon** to customise the message, or **Settings > Coming Soon** for site-wide mode.

== Frequently Asked Questions ==

= How do I mark a product as Coming Soon? =
Open the product, tick Coming Soon in the Publish box and click Update. To release it automatically, enable "arrival date" in WooCommerce > Coming Soon > Products and choose a date and time.

= Can customers still buy a coming soon product? =
No. The product becomes non-purchasable, the add to cart form is removed, and direct add-to-cart URLs are rejected.

= Does it work with block themes? =
Yes. In block themes the message replaces the Add to Cart Form block automatically.

= How does stock based availability work? =
Enable it in the settings, then turn it on per product and choose a number. While the stock is at or below that number the product is shown as Coming Soon.

= How does Coming Soon mode for the whole website work? =
Go to Settings > Coming Soon (or the Site Coming Soon tab), turn it on and save. Visitors see a placeholder page; anyone logged in who can edit posts sees the real site. The page is sent with a 503 status and noindex so search engines do not index it.

= Do I still need the Chameleon plugin? =
No. Site mode is built in. If an older version left a modified index.php in your WordPress root, the plugin restores the standard file automatically on the first admin visit.

= I used the Android app. What happened to it? =
Version 2.0 removes the app's REST API because its authentication could be bypassed. Product management now happens in wp-admin.

= How do I enable Pro? =
Install the Pro build over the free plugin. The `pro` folder is detected automatically. Note that updating from WordPress.org replaces the plugin folder, so update Pro from your Pro download.

= Is any data sent to third parties? =
No. The free plugin makes no external requests. Pro stores subscriber emails in your own database only.

== Screenshots ==

1. Coming Soon box in the product Publish panel.
2. Add to cart replaced by a Coming Soon button in the shop loop.
3. Product page message with custom style.
4. Product list column, filter and Quick/Bulk Edit (Pro).
5. Overview tab with upcoming releases.
6. Site-wide Coming Soon mode settings.
7. Notify me form and countdown (Pro).

== Changelog ==

= 2.0.2 =
* New: Coming Soon can be edited from the WooCommerce mobile app. The custom fields coming_soon (yes/no), coming_soon_date and coming_soon_time are exposed on products in the WooCommerce REST API, with the usual permission checks.

= 2.0.1 =
* Improved the readme wording and the plugin short description (137 characters).
* Refined the readme tags to five relevant ones, replacing "product availability" with "upcoming products".
* Updated the plugin header description to match the readme.

= 2.0.0 =
* Rebuilt from the ground up for WordPress 7.1 and current WooCommerce.
* Security: removed the companion-app REST API (its login check could be bypassed) and deleted any keys it created.
* Security: nonces and capability checks on every save; all output escaped; all SQL removed or prepared.
* Security: the plugin no longer overwrites the site's root index.php; the standard file is restored for sites affected by older versions.
* Fix: add to cart can no longer be re-enabled by other plugins' purchasable filters, and direct add-to-cart URLs are blocked.
* Fix: a past arrival date is honoured instantly, and releases run via WP-Cron instead of a query on every page load.
* New: built-in site-wide Coming Soon mode (503 + noindex), no Chameleon plugin required.
* New: block theme support, WooCommerce Cart/Checkout blocks and HPOS compatibility.
* New: Overview tab, product list filter, badge, hide price, `{date}` placeholder, native date and time pickers.
* New: plug and play Pro directory (notify me, countdown, quick/bulk edit, variations, subscribers).
* Removed ~4.5 MB of unused assets (Bootstrap, Font Awesome, jQuery UI, QR code library).
* Requires WordPress 6.0+ and PHP 7.4+.

= 1.5.0 =
* Fix: Allow reviews for products marked as Coming Soon.

= 1.4.6 =
* Fix: hook position displayed in the left corner after updating.

Older changelog entries are available in the plugin's previous releases.

== Upgrade Notice ==

= 2.0.2 =
Adds Coming Soon custom fields to the WooCommerce REST API for the mobile app.

= 2.0.1 =
Clearer plugin description and tags for easier discovery on WordPress.org. No functional changes.

= 2.0.0 =
Major security and compatibility release. The companion mobile app API has been removed. Back up before updating.
