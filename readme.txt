=== LakesideDigital Tax Exemption Certificates for Online Shops ===
Contributors: lakesidedigital, freemius
Tags: tax exempt, tax exemption, resale certificate, b2b, woocommerce
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Customers upload a tax exemption certificate in My account, you review it, and approved customers pay no tax at checkout.

== Description ==

Resellers, non-profits and public bodies send you exemption certificates by email, and someone has to remember who may buy without tax. This plugin gives that process a place in your WooCommerce shop.

**For your customers**

* **Tax exemption page in My account** – exemption type, certificate number, issuing state or country and a file upload (PDF, JPG or PNG).
* **Status at a glance** – pending, approved, rejected or revoked, with your message.

**For you**

* **Review queue** – WooCommerce > Tax Exemptions lists all requests, filterable by status, with approve, reject and revoke.
* **No tax for approved customers** – cart, classic checkout and block checkout treat approved, logged-in customers as tax exempt.
* **Proof on every order** – certificate type, number and region are saved on the order and added as an order note.
* **Private files** – certificates get random file names in a protected folder and are downloaded through a permission check. On servers that ignore .htaccess files (for example nginx), block the folder `wp-content/uploads/ldte-certificates` in your server configuration.
* **Email notifications** – to the shop for every new request and to the customer for every decision.
* **Your own exemption types** and instructions in WooCommerce > Settings > Tax > Exemption certificates.
* **HPOS compatible.**

The free plugin is fully functional and has no limits on customers or orders.

**Pro version**

* Expiry dates with automatic revocation and reminder emails
* Limit an exemption to selected ship-to states
* Assign a user role to approved customers
* Audit log of all submissions and decisions with CSV export

It does not check whether a certificate is genuine or valid and does not give tax advice. The decision to approve a customer is yours.

== Installation ==

1. Install and activate the plugin. WooCommerce with taxes enabled is required.
2. Open WooCommerce > Settings > Tax > Exemption certificates and adjust the exemption types and instructions.
3. Customers apply in My account > Tax exemption. Review them in WooCommerce > Tax Exemptions.

== Frequently Asked Questions ==

= Do guests get a tax exemption? =

No. The customer needs an account, because the exemption is tied to the user.

= Does it validate EU VAT numbers? =

No. It is built for certificates that a person reviews, such as resale or non-profit certificates.

= The Tax exemption page shows a "not found" error =

Save Settings > Permalinks once.

== External services ==

The plugin includes the Freemius SDK. Only if you opt in on the activation screen, basic site and account data is sent to Freemius (freemius.com) for license management and product improvement. If you skip the opt-in, nothing is sent. Terms: https://freemius.com/terms/ – Privacy: https://freemius.com/privacy/

== Screenshots ==

1. Tax exemption page in My account.
2. Review queue with approve, reject and revoke.
3. Exemption certificate settings.

== Changelog ==

= 1.0.0 =
* First release.
