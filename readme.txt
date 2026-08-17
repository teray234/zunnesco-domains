=== Zunnesco Domains ===
Contributors: zunnesco-dev
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Search, register, connect, renew, secure, and resell customer domains. Core includes a sandbox client and a Laravel control plane.

== Description ==

WordPress talks to the Laravel control plane with signed HMAC requests when configured. Without Laravel, the plugin uses a sandbox registrar and local tables, clearly labeled as not live registrar state.

Availability is never claimed without adapter verification. Unsupported TLDs are unsupported, not fake available. Not trademark or legal advice. Hosting owns certificate install.

== Changelog ==

= 1.0.0 =
* Core: sandbox registrar, portfolio, search, register, transfer, renew, DNS versions/rollback, connections, signed control-plane client.
