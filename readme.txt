=== Opsetu Shipping & Tracking ===
Contributors: opsetu
Tags: pincode check, cash on delivery, order tracking, india, woocommerce
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.6
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shoppers check delivery time and cash on delivery for their pincode before they buy. Tracking links for Indian couriers. No account needed.

== Description ==

For WooCommerce stores in India. Before they buy, shoppers type their pincode on the product page and see whether you deliver there, your delivery time, and whether cash on delivery is available. After they buy, they find their order with the order number and their phone number or email, then follow the parcel on the courier's own site. Everything runs on your site: no account, no API key, no outside service.

* Pincode check on the product page: deliverable or not, delivery time, and cash on delivery. Enter single pincodes or ranges like `1100*`. Pincodes you do not deliver to are refused even when a range covers them.
* Order tracking page: shoppers enter the order number and their phone number or email. Add `[opsetu_track_order]` to a page.
* Courier and tracking number (AWB) on the order screen, with tracking links for Delhivery, Blue Dart, DTDC, Xpressbees, Ecom Express, Shadowfax, Ekart and India Post, plus DHL, FedEx or any courier with your own link.
* The tracking number shows in My Account and in order emails. The order can be marked completed when it ships.
* Works with order storage in custom tables (HPOS) and the Checkout block. The plugin itself sends nothing outside your site; see External services.

== Installation ==

1. Install and activate the plugin. WooCommerce must be active.
2. Go to WooCommerce > Opsetu Shipping & Tracking. On the Tracking tab, choose whether an order is marked completed when you add a tracking number.
3. Make a page called "Track your order" and add the shortcode `[opsetu_track_order]` to it.
4. On the Pincode check tab, list the pincodes you deliver to, the delivery time and the COD pincodes. The check then shows under Add to cart on every product page.
5. When you ship an order, open it, choose the courier in the Shipment box, enter the tracking number (AWB) and press Update.

== Frequently Asked Questions ==

= Does the plugin show live parcel status? =

No. It stores the courier and tracking number and builds a link to the courier's own tracking page. The shopper sees the live status there.

= Which couriers are listed? =

Delhivery, Blue Dart, DTDC, Xpressbees, Ecom Express, Shadowfax, Ekart, India Post, DHL and FedEx. For any other courier, choose "Other courier" and enter its name and tracking address.

= Where does the shopper see the tracking number? =

In My Account under the order, in the order emails sent after you add it, and on the tracking page.

= How does the tracking page find an order? =

The shopper enters the order number and the email address or phone number used for the order. The phone number matches on its last 10 digits. One visitor can try 10 times in 10 minutes, so nobody can guess orders.

= How do I write pincode ranges? =

End a pincode with * for a range: `1100*` covers every pincode starting with 1100. Put one pincode per line or separate them with commas. Pincodes in the "do not deliver" list are refused even when a range covers them. Leave the delivery list empty to deliver to all of India.

= Does the pincode check stop an order at checkout? =

No. It tells the shopper before they buy. Checkout works as before.

= Does it work with the Checkout block and HPOS? =

Yes. It works with the classic checkout, the Checkout block, and order storage in custom tables (HPOS).

= Does the plugin send data anywhere? =

No. The pincode check and the tracking page use only data on your site. A tracking link opens the courier's website only when someone clicks it.

== Screenshots ==

1. The Shipment box on the order screen: courier and tracking number (AWB).
2. The order email with the courier, the tracking number and a tracking link.
3. The order tracking page: order number plus email or phone.
4. The pincode check under Add to cart: delivery time and cash on delivery.
5. Pincode check settings: pincodes you deliver to, pincodes you do not, delivery time and COD pincodes.

== External services ==

The plugin does not call any outside service by itself. It only builds tracking links. When a shopper or store admin clicks a tracking link, their browser opens the courier's website with the tracking number (AWB) in the address. Each courier's own terms and privacy policy apply on its site:

* Delhivery: delhivery.com
* Blue Dart: bluedart.com
* DTDC: dtdc.in
* Xpressbees: xpressbees.com
* Ecom Express: ecomexpress.in
* Shadowfax: tracker.shadowfax.in
* Ekart: ekartlogistics.com
* India Post: indiapost.gov.in
* DHL: dhl.com
* FedEx: fedex.com
* Any custom courier link you add in the settings.

The pincode check and the order tracking page work only with data on your own site.

== Changelog ==

= 1.0.6 =
* Security: the tracking page, the pincode check and the shipment box escape all HTML they return, including text other plugins add through filters.
* Readme: says first what the plugin does for stores in India.

= 1.0.5 =
* Pincode check and tracking page: messages keep the theme's text colour, with a green or red bar, so they read on dark themes too.
* Readme: installation steps, FAQ and screenshots.

= 1.0.4 =
* Settings: every way of saving the settings now cleans each value (also saves made by code, the REST API or WP-CLI) and drops unknown keys.

= 1.0.3 =
* Code: every screen prints its HTML through WordPress escaping functions, as the plugin guidelines ask.

= 1.0.2 =
* Readme: lists the courier websites that tracking links open.


= 1.0.1 =
* Fix: stays idle when WooCommerce is switched off, instead of stopping the site.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.6 =
Escapes all HTML the tracking page returns. Please update.

= 1.0.5 =
Pincode check messages now read on dark themes.
