<p><img src="../../../assets/logo/mantis-mini.svg" width="64" alt="Mantis Bat"></p>

# Mantis Kids Chat

**A little place for kids to chat with friends their parents approve.** Mantis is a self-hostable, bilingual (English/German) chat for children under 15, with one-to-one text, emojis, voice notes and an installable PWA. It is built for families who want a friendly chat experience while keeping conversation content on the children's devices and out of a central chat service.

**teleport AI Solutions Ltd · Powered by telmi OS** · <https://teleport-ai.com>

## Why it feels different

- **Your core, your home.** Each family uses a Mantis core hosted on its own Hades instance or PHP host. The core handles parent accounts, approved contacts and encrypted message delivery; the child's chat history and private device keys stay in the browser's encrypted local vault.
- **Friends need a grown-up's OK.** A parent verifies their email, creates a child profile and approves each friendship. Kids can chat one to one with as many approved friends as they like, including friends on another core.
- **Federation without a central chat inbox.** The private Mantis phonebook lets cores find and authenticate one another. It stores core identities and endpoints, not a global directory of children or their messages. Each core signs federation requests with its own key. Message content is encrypted on the sending device and remains ciphertext while cores relay it.
- **A simple Hades install.** Choose Mantis Kids Chat in the Hades catalog and open its installer. There is no Composer or Node setup on Hades, no external database and no CDN dependency. The PHP libraries and browser assets ship with the module.
- **Parents stay in control; kids keep their conversations.** Parent controls manage profiles and contacts but do not expose chat history. Revoking a contact stops future delivery; it cannot erase messages already delivered to another child's device.

## Deploy

Requires PHP 8.1+ with PDO SQLite, cURL, sodium, mbstring and sessions. Optional Web Push requires PHP 8.2+, OpenSSL and outbound HTTPS. No Composer, Node or external database is needed at runtime.

In Hades, install the catalog module and complete its setup page over HTTPS: choose network mode (the default) to register with the private phonebook and use its email service, or standalone mode to configure SMTP. Save the private cron URL and schedule it every minute. Hades serves `public/` as `www/`; keep `src/` and writable `storage/` private beside it. On another host, expose only `public/`.

On a development machine, the PHP built-in server can serve `public/` on loopback. Enable development mode explicitly during setup; test emails are then captured privately if Brevo is left unset. Never use development mode on a public host.

## Start a family chat

1. A parent enters their email and opens the private sign-in link.
2. They create a child's profile and open the child's setup link on the device.
3. The child installs Mantis to the home screen, enters the approval code, and chooses a device passphrase. That device is remembered for future visits.
4. The parent connects siblings directly or requests a friendship with a child ID from another core. The other child's parent approves that request.
5. Kids chat in the app. Messages are encrypted before leaving the device. A core deletes its queued copy after the next core accepts delivery or the receiving device confirms local storage; undelivered messages expire after seven days.

Each child initially has one active device. Parents do not get a chat-history viewer. Clearing browser data or removing the app may erase local keys and chat history; email access cannot restore them.

## Security, plainly

Mantis is designed to keep message text and voice content away from the cores and phonebook. The browser encrypts content before upload. Federation uses authenticated, signed core-to-core requests, and endpoint resolution is restricted to registered HTTPS instances. The phonebook is a routing and trust directory, not a message relay.

This is not a claim that any software is “fully secure.” Cores still see account, pairing, timing and delivery metadata. A compromised device, malicious application update, host administrator, or registry operator can affect users or trust. Registration checks control of an endpoint; it does not attest that an instance runs unchanged code. See [privacy and security](privacy-and-security.md) for the full boundaries and limits.

Optional push notifications are sent by each child's own core. They say that messages are waiting from a registered contact and include no message text. Push delivery uses the platform's HTTPS service and does not involve the phonebook.

## Project notes

- [Architecture and message lifecycle](architecture.md)
- [Installation and operations](operations.md)
- [Privacy and security boundaries](privacy-and-security.md)
- [Themes](theming.md)

`api.php` implements authenticated device operations and signed instance federation. `parent.php` provides email-controlled parent operations. `cron.php`, `status.php` and `health.php` use private operational credentials. Never publish live `storage/config.php`, SQLite files, captured development mail, message queues or secret URLs.

Run the PHP tests under `tests/` from a local CLI. Release packaging runs from the public repository root with `tools/mantis-kids-chat/php/scripts/package-release.sh 0.1.0`. Physical iOS/Android and live Hades/email checks remain necessary before launch.
