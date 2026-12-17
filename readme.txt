=== Dimenzum AR experiences ===
Contributors: BestRanger
Tags: augmented reality, ar, 3d, try on, woocommerce
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Embed AR experiences made in Dimenzum Studio: a "Try it in AR" button or an inline player.

== Description ==

[Dimenzum](https://dimenzum.com/) lets you create AR experiences in the browser, without an app. This plugin puts them on your WordPress site. Create and publish projects in Dimenzum Studio (https://studio.dimenzum.com), then show them with a block, a shortcode or on WooCommerce products.


* Block "Dimenzum AR" for the block editor.
* Shortcode: `[dimenzum project="glasses-summer" mode="button" label="Try it in AR"]`, `mode="inline" height="640"` for an inline player.
* One-click connection with your Dimenzum account (Settings › Dimenzum › Connect with Dimenzum). No player address is needed: the Dimenzum player is the default, your own domain is picked up automatically on plans that include it.
* WooCommerce: a "Dimenzum project" drop-down on the product (a text field when the site is not connected); the button appears on the product page automatically.

The plugin only loads `embed.js` from your Dimenzum player domain. The experience runs in an iframe on that domain.
The plugin does not collect or store any visitor data. After you connect the site, it asks Dimenzum Studio (studio.dimenzum.com) only for the list of your published projects.

== External services ==

This plugin connects to services operated by VR Master s.r.o. (Dimenzum):

1. **Dimenzum player (https://play.dimenzum.com, or your own player domain on plans that include one).**
Used on every page that shows an experience. The visitor's browser loads the script `embed.js` and the experience runs in an iframe on this domain. The player receives the standard data of a web request (IP address, browser, the page address) and the identifier of the experience. Camera access for AR is requested by the player only after the visitor starts the experience.
Terms: https://dimenzum.com/legal/terms, privacy policy: https://dimenzum.com/legal/privacy

2. **Dimenzum Studio (https://studio.dimenzum.com).**
Used only in the admin area, after an administrator clicks "Connect with Dimenzum". The plugin sends the site address and a one-time code, and receives an access key, the organisation name and the list of published projects. The key can only read the list of published projects. Disconnecting revokes the key.
Terms: https://dimenzum.com/legal/terms, privacy policy: https://dimenzum.com/legal/privacy

The plugin does not collect or store any data about visitors on your site.

== Installation ==

1. Upload the plugin and activate it.
2. Settings › Dimenzum: click "Connect with Dimenzum", sign in to the studio and allow the connection. Experiences are shown from the Dimenzum player; with the Business plan and higher, from your own domain (set automatically).
3. Add the block, the shortcode, or choose the project on a WooCommerce product.

== Changelog ==

= 1.1.0 =
* The Dimenzum AR block offers a list of your published projects once the site is connected.
* One-click connection with Dimenzum Studio, project drop-down on WooCommerce products, HPOS compatibility declaration, default Dimenzum player without any address, translations: Slovak, Czech, German, Polish, Hungarian, Spanish, French, Italian, Bulgarian, Croatian, Danish, Dutch, Estonian, Finnish, Greek, Latvian, Lithuanian, Portuguese, Romanian, Slovenian, Swedish, Norwegian, Ukrainian, Russian, Turkish.

= 1.0.0 =
* First release: block, shortcode, WooCommerce product button, Slovak and Czech translations.
