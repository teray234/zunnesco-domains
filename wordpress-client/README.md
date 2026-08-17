# WordPress client

The WordPress plugin bootstrap stays at the package root so WordPress can activate `zunnesco-domains.php`.

PHP classes live in `../src/` (PSR-4 `Zunnesco\Domains`). Shared registrar/DNS packages live in `../control-plane/packages/` and are autoloaded by the plugin.

Sandbox mode (no Laravel): search, register, DNS, transfers, and connections use local tables plus the sandbox registrar. Results are labeled as **not live registrar state**.

Live mode: set `ZNDO_CONTROL_PLANE_URL` and `ZNDO_CONTROL_PLANE_KEY` (wp-config or Settings). Requests are HMAC-signed.
