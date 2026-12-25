# Architecture and lifecycle

## Deployment

Public module target: `tools/mantis-kids-chat/php/`, with `README.md`, `public/`, private `src/`, private `storage/`, and optional private `templates/`. Hades stages `public/` as `www/`; all filesystem resolution must support that sibling layout. Catalog runtime is `php`, install type `php-public`, and entrypoint `install.php`.

The Teleport AI phonebook is a separate private Hades application. It contains instance identities and endpoints, not message content or a global directory of children or parent emails. Instances register automatically and operators can revoke them. Registration does not attest unmodified code. Instance IDs are stable and never reused; account IDs have the form `INSTANCEID-USERID` with opaque components.

## Parent and child setup

1. Verify parent email through the registry's mail service (or the standalone core's SMTP server).
2. Create a child profile and issue an expiring single-use device-enrollment link.
3. Enroll the child's device and establish its local key material.
4. Invite a contact using their parent's email. Invitation carries the sending instance reference so the receiver can choose their home instance without a global email lookup.
5. Recipient parent verifies access, selects a child, and explicitly approves. Both parents' approval is required before activating the pairing.
6. Exchange authenticated public identity information and encrypted contact profile information. Private decryption keys remain on devices. The exact established encryption protocol and identity-verification UX must be selected before implementation.

Email verification proves mailbox access; it does not independently prove guardianship. Avoid presenting it as age or guardian identity verification.

Parent control links contain short-lived single-use tokens in a URL parameter. A GET must not approve a pairing, revoke a contact, or consume a token automatically: mail scanners may follow links. Exchange the token after explicit confirmation for a secure parent session, then redirect to a clean URL. Store token hashes, redact tokens from application logs, use `Referrer-Policy: no-referrer`, and apply CSRF protection to subsequent changes. Parent control pages show contacts and revocation controls, never chat history.

Revocation disables future messaging and pending delivery for that pairing on both cores. Already delivered local history cannot be remotely recalled. Profile names/photos are available only after pairing; no public avatar URLs or searchable child directory.

## Message delivery

Same-instance: sender device → core → receiver device. Cross-instance: sender device → source core → destination core → receiver device.

- Device encrypts content before upload and supplies a stable message ID.
- Source core resolves/caches the destination instance through the phonebook.
- Federation handler authenticates the peer instance, validates recipient and active pairing, and enforces size/rate limits. Registry lookup alone is not peer authentication.
- Destination acknowledges custody only after durable storage of the entire envelope and any encrypted media. Source then deletes its payload copy.
- Receiver acknowledges delivery only after successful validation and durable encrypted local storage. Destination immediately deletes its payload copy, including media.
- Short-lived ID/status receipts support deduplication and acknowledgement retries without retaining content. Content expiry and receipt retention are separate policies.
- A seven-day absolute expiry travels with the message and is never reset by relays or retries. Expired delivery becomes visible to the sender.
- Cron handles bounded relay retries, expiry and cleanup with overlap locks. Active delivery uses HTTP directly, independent of minute-based cron.

Use SQLite transactions and durable acknowledgements to avoid losing content during handoff. Filesystem media deletion must be retriable, with explicit cleanup state if immediate unlink fails. Transport payload directories must be excluded from routine backups; backup retention must not silently preserve acknowledged messages. SQLite deletion alone does not promise forensic erasure: database/WAL handling and host snapshot policy must be addressed before making any stronger deletion claim.

## Browser and media

Use IndexedDB for encrypted local history/outbox. Keep application shell caching separate from private messages and API responses. No decrypted content in service-worker caches. Local key protection/unlock behavior and device-loss behavior require an explicit implementation design.

Use MediaRecorder with format detection, microphone permission and HTTPS. Provide record/stop/preview/send controls. Enforce both duration and byte limits server-side where observable; server cannot inspect encrypted audio duration, so client duration limits are complemented by server ciphertext byte limits. Photos are resized locally and encrypted before sharing with contacts.

Foreground polling runs every ten seconds without overlapping requests; catch up immediately on resume/network recovery. Browser suspension prevents guaranteed background polling. Do not promise background notifications without push.

## Future Ghost integration

Keep account, pairing, delivery, parent control, email and federation logic in separate PHP services. Later Ghost presets can call an explicitly authenticated API without coupling child chat transport to Ghost execution. Follow Private Mail's private settings-backup and merge-based provisioning pattern when that feature is introduced.
