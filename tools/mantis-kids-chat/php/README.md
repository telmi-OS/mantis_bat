<p><img src="../../../assets/logo/mantis-mini.svg" width="64" alt="Mantis Bat"></p>

# Mantis Kids Chat — PHP module

Parent-approved one-to-one chat for children under 15, with German/English UI, text, emojis, short voice messages and a locally installed PWA. **teleport AI Solutions Ltd · Powered by telmi OS** · <https://teleport-ai.com>

## Deploy

Requires PHP 8.1+ with PDO SQLite, cURL, sodium, mbstring and sessions. No Composer, Node or external database is needed. All browser libraries, artwork and styles are bundled locally.

Expose only `public/`; keep `src/` and writable `storage/` private. On Hades, `public/` becomes `www/` alongside those private directories. Open `install.php` over HTTPS and complete setup. Network mode automatically registers with the registry and uses its email service; standalone mode uses your SMTP settings. Schedule the generated private cron URL every minute.

On a development machine, the PHP built-in server can serve `public/` on loopback. Enable development mode explicitly during setup; test emails are then captured privately if Brevo is left unset. Never use development mode on a public host.

## Use

Parents sign in by email, create a child profile and generate a one-time device setup code. On the child's device, open the core's chat page, add it to the home screen and enter the code in the installed app. Choose a device passphrase once; the app remembers the device for subsequent visits. Each child initially has one device. Parents do not receive access to chat history.

Parents can connect their own enrolled children, request contacts from the local list or enter a child ID from another core. A different parent must approve each request. Parents may revoke a contact. The app polls while open and catches up on resume; background delivery without push is not guaranteed. Clearing browser data or removing the app may erase local keys and chat history.

Transport payloads are encrypted in the browser. The core deletes its copy after the next core acknowledges custody or the receiving device acknowledges local storage. Undelivered messages expire after seven days. Encrypted voice currently travels as base64 within bounded JSON, for a simple single-protocol implementation.

Themes use semantic CSS tokens, allowlisted local stylesheets, and an independent language dictionary. Mantis and Ocean are the initial visual styles. Keep company/legal attribution in every theme.

## Operate and verify

`api.php` implements authenticated device operations and signed instance federation. `parent.php` provides email-controlled parent operations. `cron.php`, `status.php` and `health.php` use private operational credentials; save the URLs shown by setup. Never publish live `storage/config.php`, SQLite files, captured development mail, message queues or secret URLs.

Run the PHP tests under `tests/` from a local CLI. The repository-level release checks additionally verify that packages exclude runtime storage and the private registry. Release packaging runs from the public repository root with `tools/mantis-kids-chat/php/scripts/package-release.sh 0.1.0`.

See [operations](operations.md) and [privacy and security](privacy-and-security.md) for deployment boundaries and limitations. Physical iOS/Android and live Hades/Brevo checks remain necessary before launch.
