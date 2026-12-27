# Data boundaries and security model

## What goes where

| Data | Device | Home core | Remote core | Registry |
| --- | --- | --- | --- | --- |
| Local chat history and private device keys | Encrypted local vault | No | No | No |
| Parent email and child account records | As needed for setup | Yes | Invitation email only when needed | No |
| Approved contact public keys and IDs | Yes | Yes | Paired peer information | No |
| Message content | Decrypted while unlocked | Ciphertext until handoff/expiry | Ciphertext until device ACK/expiry | No |
| Display photo/name exchanged with contacts | Encrypted local vault | Encrypted transport; account setup name may exist | Encrypted transport | No |
| Instance identity, signing public key and URL | As needed | Directory cache | Directory cache | Yes |

Message timing, recipient IDs, ciphertext sizes, parent account records and pairings are metadata visible to the relevant cores. End-to-end encryption does not conceal that metadata or protect against an actively compromised unlocked device or malicious application update.

When a child enables push notifications, their core stores the device's push subscription and sends a notification containing the sender's registered name through the device vendor's push service. It contains no message text. Names may be visible on a device's lock screen, depending on its notification settings. The registry does not manage push subscriptions.

## Encryption integration

The browser uses the bundled official libsodium implementation for sealed-box encryption and detached Ed25519 signatures. Public encryption and signing keys are pinned to approved contact identities. The encrypted inner envelope binds message ID, sender, recipient and content kind, which the recipient checks against transport metadata. Signatures verify the sender's ciphertext. Sealed boxes alone do not authenticate senders.

This initial profile is not a Signal implementation and does not provide a ratchet or claim forward secrecy for stored messages after recipient-key compromise. A contact verification fingerprint helps parents/contacts compare identities outside the app; trust in initial key distribution remains part of the system model.

Local records and credentials use AES-GCM with fresh random IVs and a key derived from the device unlock passphrase using PBKDF2. The app remembers its local unlock key on the device for automatic access. Anyone with access to the unlocked device or scripts executing in the same origin can access its chats; the passphrase does not protect against that access. Serve only maintained application code, bundle assets locally and avoid third-party scripts. Do not put secret keys, bearer tokens or plaintext history in localStorage or service-worker caches.

The recipient acknowledges only after authentication/decryption validation and an IndexedDB transaction completes. Browser persistence is still subject to the platform's storage policies; request persistent storage where supported and explain device-loss behavior clearly.

## Accounts and invitations

Email verification demonstrates control of an email inbox, not independent proof of parenthood or age. A parent creates a child profile; another verified parent explicitly approves a contact invitation. Authenticated parents can see the names and IDs of children on their own core. Contact photos are shared only after pairing; the registry is not a directory of children. Parent control views expose contact management, not message content.

Email links are short-lived single-use capabilities stored hashed server-side. Following a GET does not change account/pairing state or consume the capability; explicit confirmation exchanges it for a session, then removes the URL token. Use CSRF tokens, secure/HttpOnly/SameSite cookies, no-referrer responses and generic email-initiation responses. Rate-limit email and invitation requests so they cannot become a spam relay.

Contact revocation stops future and queued delivery and is propagated to the other core. It does not erase previously delivered copies from someone else's device. Parents can request contact revocation even when the child's device is offline.

## Federation

Automatically registered active registry entries may participate; registry operators can revoke them. Registration verifies control of an endpoint, not that it runs unmodified code. Verify signed federation requests using the sender's registered Ed25519 key, bounded timestamp skew and a nonce replay ledger. Keys and each core's unique registry credential stay in private instance storage, never browser code.

Resolve federation endpoints only from the authenticated registry. Require HTTPS, reject redirects and private/reserved destination addresses, and pin the resolved connection address during outbound requests. An explicit isolated development mode can permit loopback. Registry/operator compromise affects routing and initial identity trust; the system does not promise to withstand a malicious operator replacing all served application code.

## Payload deletion

Delete transport content on acknowledged custody/delivery, and remove undelivered content after its absolute seven-day expiry. Short-lived content-free receipts support deduplication. Use SQLite secure deletion and journal handling appropriate to the deployment, and keep transport storage out of backups. These controls implement application-level deletion; they are not a claim that storage hardware or hosting snapshots can never retain bytes.

## Branding and legal navigation

Product: **Mantis Kids Chat**. Company: **teleport AI Solutions Ltd**. Attribution: **Powered by telmi OS**. Legal information: <https://teleport-ai.com>. These are application labels and navigation, not a substitute for deployment-specific privacy disclosures.
