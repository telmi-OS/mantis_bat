<p><img src="../../../assets/logo/mantis-mini.svg" width="64" alt="Mantis Bat"></p>

# Mantis Kids Chat — PHP module

Parent-approved one-to-one chat for children under 15, with German/English UI, text, emojis, short voice messages and a locally installed PWA. **teleport AI Solutions Ltd · Powered by telmi OS** · <https://teleport-ai.com>

## Deploy

Requires PHP 8.1+ with PDO SQLite, cURL, sodium, mbstring and sessions. No Composer, Node or external database is needed. All browser libraries, artwork and styles are bundled locally.

Expose only `public/`; keep `src/` and writable `storage/` private. On Hades, `public/` becomes `www/` alongside those private directories. Open `install.php` over HTTPS and complete setup. Network mode automatically registers with the registry and uses its email service; standalone mode uses your SMTP settings. Schedule the generated private cron URL every minute.

On a development machine, the PHP built-in server can serve `public/` on loopback. Enable development mode explicitly during setup; test emails are then captured privately if Brevo is left unset. Never use development mode on a public host.

## Use

Parents open the home page, request an email login link, and explicitly confirm sign-in. They can create child profiles, issue device-enrollment links, connect their own enrolled children directly, invite other contacts through parents' email addresses, approve invitations and revoke contacts. Invitation approval requires access to the invited parent's email. Each child initially has one device. Parents do not receive access to chat history.

Children use `chat.php`, enroll from a parent-generated link, and choose a local unlock passphrase. Keep that passphrase and device storage: email recovery cannot restore private keys or local history. Use the browser's Add to Home Screen / Install function to install the PWA. An active app polls every ten seconds and catches up on resume; background delivery without push is not guaranteed.

Transport payloads are encrypted in the browser. The core deletes its copy after the next core acknowledges custody or the receiving device acknowledges local storage. Undelivered messages expire after seven days. Encrypted voice currently travels as base64 within bounded JSON, for a simple single-protocol implementation.

Themes use semantic CSS tokens, allowlisted local stylesheets, and an independent language dictionary. Mantis and Ocean are the initial visual styles. Keep company/legal attribution in every theme.

## Operate and verify

`api.php` implements authenticated device operations and signed instance federation. `parent.php` provides email-controlled parent operations. `cron.php`, `status.php` and `health.php` use private operational credentials; save the URLs shown by setup. Never publish live `storage/config.php`, SQLite files, captured development mail, message queues or secret URLs.

Run the PHP tests under `tests/` from a local CLI. The repository-level release checks additionally verify that packages exclude runtime storage and the private registry. Release packaging runs from the public repository root with `tools/mantis-kids-chat/php/scripts/package-release.sh 0.1.0`.

See [operations](operations.md) and [privacy and security](privacy-and-security.md) for deployment boundaries and limitations. Physical iOS/Android and live Hades/Brevo checks remain necessary before launch.
