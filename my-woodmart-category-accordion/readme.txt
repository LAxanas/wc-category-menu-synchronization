=== My WoodMart Category Accordion ===
Tags: woocommerce, product-categories, woodmart, accordion
Requires at least: 6.5
Requires PHP: 7.4
Stable tag: 1.3.3
License: GPL-2.0-or-later

== Description ==

AJAX-loaded WooCommerce product category accordion for large catalogs, with support for
WoodMart Header Builder HTML blocks.

== Requirements ==

* WordPress 6.5 or later
* PHP 7.4 or later
* WooCommerce 8.0 or later

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`.
2. Activate **My WoodMart Category Accordion** from the Plugins page.
3. Open **Category Accordion** from the WordPress admin sidebar to configure the menu.
4. Add `[mwca_accordion_menu]` to a page, widget, or WoodMart Header Builder HTML block.

== Settings ==

The settings page controls the defaults for categories per request, maximum menu height,
product counts, empty categories, search, the “Show more” button, compact WoodMart styling,
and sorting by category name or slug. The **Product Category Accordion (MWCA)** widget is
also available in WordPress widget areas and has independent options. Search results can
be appended in further batches with a separate “Show more” button.

Shortcode attributes override the global defaults for that instance:

`[mwca_accordion_menu limit="12" height="420" show_count="0" hide_empty="1" search="1" load_more="1" style="compact" orderby="slug"]`

Supported values: `limit` (1-50), `height` (100-2000), `show_count`, `hide_empty`,
`search`, `load_more` (each accepts 1/0, true/false, yes/no, or on/off), `style`
(`standard` or `compact`), and `orderby` (`name` or `slug`).

The uninstall setting is off by default. If enabled, deleting the plugin removes its
settings, widget settings and cached data. Deactivation does not delete data; products
and product categories are not removed. On multisite, cleanup applies to the current site.

== Changelog ==

= 1.3.3 =
* Added an opt-in setting for deleting plugin data on uninstall.

= 1.3.2 =
* Security: AJAX handlers verify signed per-instance options and reject tampered or stale configurations.
* Fixed: plugin no longer depends on the product_cat taxonomy being registered before init.
* Fixed: "Show more" button no longer appears when all categories are already loaded.
* Search requests no longer create persistent plugin transients.
* Added: uninstall cleanup removes plugin options and cached transients.
