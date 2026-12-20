=== Tadrik Restock – Low Stock & Dead Stock Email Report for WooCommerce ===
Contributors: tadrik
Tags: woocommerce, low stock, out of stock, inventory, email report
Requires at least: 6.5
Requires PHP: 7.4
Requires Plugins: woocommerce
Tested up to: 7.2
WC requires at least: 8.6
WC tested up to: 11.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Low stock email for WooCommerce: one daily or weekly report of out of stock, low stock, reorder soon and dead stock.

== Description ==

**How do you get one low stock report for your whole WooCommerce store?** This free plugin emails it to you daily or weekly. It was called Tadrik Stock Digest; it is now part of Tadrik Restock, and the slug and your settings stay the same.

WooCommerce sends one email per product when it hits its low-stock level, with no overview, no value and no dead stock. This report replaces that with a single daily or weekly email that shows:

* **Out of stock** — products with zero or negative stock.
* **Low stock** — products at or below their low-stock threshold.
* **Reorder soon** — products whose current sales pace will run out within your cover window.
* **Dead stock** — products that haven't sold in months but still sit on shelves.
* **Stock value** — total value of tracked inventory at cost or price, plus a count of products missing cost data.

The digest is sent to one or more recipients (up to 10) at a store-local hour you choose, daily or weekly. A **Send a test digest now** button lets you preview the exact email before the next scheduled run. The preview on the settings page shows the same four lists, counts, and stock value in real time.

All product types with stock management enabled are included (simple and variation). Variable parents are skipped because they don't hold stock themselves. Sales pace is calculated from completed and processing orders within a configurable window. Cost comes from WooCommerce's own cost of goods or the popular cost-of-goods plugins (`get_cogs_value()`, `_wc_cog_cost`, `_alg_wc_cog_cost`); products with no cost are counted separately, so you can see what's missing.

Works with HPOS (High-Performance Order Storage) and the block cart and checkout. Made by Tadrik. Questions: hello@tadrik.com.

**Also from Tadrik**
* [Tadrik Restock](https://tadrik.com/restock/): shoppers join a waitlist on a sold-out product and get an email when it is back. Free.
* [Tadrik Offers](https://tadrik.com/offers/): free gifts over a spend level and quantity deals. Free.
* [Tadrik Profit](https://tadrik.com/profit/): see what each order leaves you.

== Installation ==

1. Install and activate WooCommerce (8.6 or later).
2. Upload the plugin files to `/wp-content/plugins/tadrik-stock-digest`, or install via the WordPress plugins screen.
3. Activate the plugin through the **Plugins** screen.
4. Go to **WooCommerce > Stock Digest** to configure recipients, schedule, thresholds, and value basis.
5. Click **Send a test digest now** to verify the email looks right.

== Frequently Asked Questions ==

= How do I get a low stock email for all my WooCommerce products at once? =

Set a recipient, daily or weekly, and a send hour under WooCommerce > Stock Digest. Each email lists out of stock, low stock, reorder soon and dead stock together.

= Does this plugin send back-in-stock emails to my customers? =

No. It emails you, the store owner. For emails to shoppers, use the free [Tadrik Restock plugin](https://tadrik.com/restock/).

= How can customers join a waitlist for an out-of-stock product? =

Not with this report. Tadrik Restock adds a "notify me" form to sold-out products and emails the people on the list when stock returns.

= What is the difference between a waitlist and a pre-order? =

A waitlist only records who wants to hear when a product is back; nobody pays. A pre-order takes the order, and often a payment or deposit, before the stock arrives.

= Which products are included? =

Any product with **Manage stock** enabled and type **Simple product** or **Variation**. Variable parents are not tracked because they don't hold stock themselves.

= How is "Reorder soon" calculated? =

Sales pace = units sold in the lookback window ÷ window days. Days of cover = current stock ÷ pace. If days of cover is less than your **Reorder cover days** setting, the product appears in Reorder soon.

= What counts as "Dead stock"? =

A tracked product with stock > 0 that was created more than **Dead stock days** ago, and whose last sale (if any) was also more than **Dead stock days** ago.

= Where does the cost come from? =

The plugin checks, in order: `get_cogs_value()` (if the method exists), the `_wc_cog_cost` meta, the `_alg_wc_cog_cost` meta. If none are set, the product is counted under "products have no cost set" and its value is excluded from the total.

= Can I send to multiple emails? =

Yes. Enter up to 10 emails in the Recipients field, one per line or separated by commas, semicolons, spaces, or new lines. If the field is empty, the digest goes to the site admin email.

= Does it work with HPOS? =

Yes. The plugin uses `wc_get_orders()` and `wc_get_products()`, which are HPOS-compatible.

== Screenshots ==

1. The digest email: out of stock, low stock, reorder soon and dead stock in one message, with the value of your stock.
2. The settings page: recipients, daily or weekly, send hour, and the limits for each list.
3. The preview on the settings page, the same lists the email will contain.

== External services ==

The digest is sent through your own site's email (wp_mail) to the addresses you enter. The plugin sends no other data anywhere while you use it. The one exception is optional: when you deactivate it, the Plugins screen asks why. Only if you click "Send & deactivate" does it send your chosen reason, your optional note (up to 500 characters) and the plugin, WordPress, WooCommerce and PHP versions to Tadrik's feedback service at ops.tadrik.com. It never sends your site address, your email address or any other personal data, and "Skip & deactivate" sends nothing. Privacy: https://tadrik.com/privacy.

== Privacy ==

The Plugins screen shows a short question when you deactivate this plugin: why are you deactivating? It is optional. Only if you click "Send & deactivate" does the plugin send your chosen reason, your optional note (up to 500 characters) and the plugin, WordPress, WooCommerce and PHP versions to Tadrik's feedback service at ops.tadrik.com. It never sends your site address, your email address or any other personal data, and "Skip & deactivate" sends nothing. Privacy: https://tadrik.com/privacy.

== Changelog ==

= 1.0.2 =
* New plugin name and listing text. No changes to how the plugin works.

= 1.0.1 =
* Fix: the email showed currency symbols as HTML code (`&#36;` instead of the dollar sign), and the same for apostrophes and ampersands in some store and product names. Values and names now read as they should.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.1 =
Fixes the currency symbol in the digest email (it showed `&#36;` instead of the dollar sign).

= 1.0.0 =
Initial release.