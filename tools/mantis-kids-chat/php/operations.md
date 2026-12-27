# Installation and operations

## Requirements

- PHP 8.1+ with PDO SQLite, cURL, sodium, mbstring, JSON and sessions.
- HTTPS at a canonical per-instance URL. Microphone and cryptography require a secure browser context.
- A private writable `storage/` directory, outside the document root.
- Network mode: the Teleport AI registry URL and its configured transactional email service.
- Standalone mode: SMTP host, port, TLS settings, sender and, if required, credentials.
- A one-minute Hades HTTP cron schedule calling the generated secret URL.
- Optional push notifications require PHP 8.2+, OpenSSL and outbound HTTPS to the browser's push service, including `*.push.apple.com` for iPhone. The recipient enables notifications on their device.

No Composer, Node, external database, CDN or build process is needed to run the application. Browser cryptography is bundled locally. PHP GD is only a development option for processing artwork and is not required by chat at runtime.

## Hades layout

Deploy `tools/mantis-kids-chat/php/` as a PHP-public module. Hades maps the contents of `public/` to the instance's `www/` and keeps `src/` and `storage/` beside `www/`. On another host expose only `public/`. Do not copy private files into the document root, and do not rely on `.htaccess` to protect them.

Hades terminates TLS before dispatching PHP. The app recognizes the Hades runtime dispatcher and uses secure cookies; the public-facing Hades proxy must enforce HTTPS and redirect HTTP. Other hosts must report HTTPS to PHP through their trusted server configuration. The app does not trust client-supplied forwarding headers.

1. Deploy and open `install.php` over HTTPS in a controlled setup session. Complete setup before making a new instance available to users.
2. Set the canonical app URL and administrator credentials. Choose network mode (default) or standalone mode and provide the requested connection details.
3. Network mode automatically registers the instance and obtains its own private credential. The registry checks control of the endpoint, but registration is not proof of unmodified application code. Standalone instances do not federate.
4. Save the private operational URLs shown by setup and schedule cron once per minute. Afterwards the Hades entrypoint opens chat; open `install.php?admin=1` for the administrator page.
5. Test parent email, create a child, enroll a device, then test a parent-approved contact locally and across two instances.

Do not enable development mode on a public host. Loopback HTTP and local test mail capture are for isolated local testing only. Production must use HTTPS and actual email delivery. Keep operational URL secrets out of analytics, proxy access logs and support screenshots.

## Delivery and retention

Devices send immediately; cron retries failed cross-instance transfers and removes expired work. Each request is bounded, with no background daemon or waiting loop. Prevent overlap with the worker lock. Monitor cron failures privately without recording message ciphertext or tokens in logs.

Each core manages its own Web Push subscriptions. Notifications contain a sender's registered name and no message text. The cron sends queued notifications, typically within a minute; delivery can be delayed by the device or network. On iPhone, install Mantis on the Home Screen and enable notifications from within that app. The iPhone Safari browser and installed app have separate local storage.

Messages expire seven days after original creation, regardless of relay retries. A source transport copy is deleted after the destination core accepts durable custody. The destination deletes its transport copy when the child confirms verified local storage. Delivery receipts retain IDs/status briefly for deduplication and status propagation; they contain no message content.

This first transport profile carries base64 ciphertext in bounded JSON, including encrypted voice. It is intentionally simpler than a separate binary protocol and incurs encoding overhead. Limit the whole request to 2 MiB and voice recordings to 60 seconds with a stricter client byte limit. A future binary endpoint can preserve the same delivery/acknowledgement semantics.

## Backups and device loss

Do not back up message queues or SQLite runtime files indiscriminately: snapshots can preserve already acknowledged payloads. Parent records, pairings and operational identity require a separately defined backup policy with explicit retention. Never advertise forensic secure deletion based only on SQL DELETE; host snapshots, filesystem behavior and database journals matter.

Children's history and private device keys live in their local encrypted vault. The app remembers the unlock key on that device so it can open without asking again. Losing browser storage loses that history. Parent email recovery grants parent controls; it cannot decrypt or recover a child's history. Re-enrollment/key replacement needs an explicit workflow and contact reapproval; do not silently reuse a child identity with different keys.

## Before production

Run the included PHP tests, check the release archive, and test the actual deployment's outbound TLS, SQLite persistence, permissions, cron and email delivery. Test installed PWAs on physical iOS and Android devices: recording formats, playback, keyboard/viewport, app switching, offline outbox, locking/unlocking and storage pressure. Desktop browser checks do not replace these.

The application implements an initial delivery and identity model, not an independently audited messenger. Obtain an independent security review before a production rollout, particularly for the device/key lifecycle, invitation flows and federation. Keep operational and legal review grounded in the actual deployment and age group. Legal navigation points to the company site; deployment-specific notices must reflect the operator's data handling.

A parent issues a short-lived, single-use setup code for each child. Install the home-screen app first and enter the code there. Replacing an enrolled device is not implemented. If device storage or the enrollment response is lost, the current recovery path is a new child profile and fresh parent-approved pairings; old history cannot be recovered. The seven-day expiry is shown while the sender retains local history and reconnects before the corresponding short-lived delivery receipt is removed.
