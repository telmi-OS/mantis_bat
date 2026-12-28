# Mantis Kids Chat

Mantis Kids Chat is a self-hostable chat space for children under 15. Kids can send one-to-one messages, emojis and short voice notes to friends their parents approve. The English/German PWA is designed to feel at home on phones and tablets, while each family keeps control of its own core.

## The good part: private cores can still connect

Each family has a Mantis core. A core stores parent and child account records, approved contact details and encrypted messages waiting for delivery. The browser encrypts message content before it leaves a device. Chat history and private device keys stay in the child's encrypted browser storage; parent controls do not expose chat history.

Families on different cores can still become friends. The private Mantis phonebook lets cores discover registered peers and their public signing keys. It does not hold a global child directory or carry chat messages. Cores send signed, authenticated requests directly to one another over HTTPS, and verify that the other core is registered before accepting federation traffic. The registry checks endpoint control, not that the running application code is unmodified.

This means federation adds reach without making the phonebook a central inbox. It does not remove all trust: cores can see account, pairing, timing and delivery metadata, and the registry is part of routing and initial identity trust. A compromised device, host or software update can still put users at risk. Read the [security boundaries](../tools/mantis-kids-chat/php/privacy-and-security.md) before operating a public service.

## Deploy in Hades

1. Choose **Mantis Kids Chat** from the Hades catalog and open its installer.
2. Set the public HTTPS address and an administrator password.
3. Keep the default **Mantis Network** option to auto-register with the private phonebook and use its email service. Choose **Standalone** only when you want a non-federating core with your own SMTP settings.
4. Save the private cron URL and schedule it once per minute.
5. Open the chat entrypoint and test parent email, device setup and a friendship.

The Hades deployment is a short module install plus setup, not an infrastructure project: PHP, SQLite and bundled code are enough. Hades keeps `src/` and `storage/` private beside the public `www/` directory. No Composer, Node, external database, CDN or special network port is needed. The PHP module guide has the exact [requirements and operating details](../tools/mantis-kids-chat/php/operations.md).

## How a family starts

Parents verify an email address, create a child profile and give the child a setup code. The child opens Mantis on their device, enters the code, chooses a device passphrase and can then use the app without repeating setup on that device. Parents connect their own children directly or request a friendship using a child's ID. The other child's parent approves an external request before chat begins.

Core transport copies are deleted after the next core accepts durable custody or the receiving device confirms it saved the encrypted message. Undelivered messages expire after seven days. Messages already delivered to a device cannot be remotely recalled. Optional push notifications come from the child's own core and contain the sender's registered name, never message text; the phonebook is not involved.

Clearing browser storage or removing the app may erase local keys and chat history. Parent email access cannot recover them. Background polling is not guaranteed while a browser or PWA is suspended.

See the [module README](../tools/mantis-kids-chat/php/README.md), [architecture](../tools/mantis-kids-chat/php/architecture.md), and [privacy and security](../tools/mantis-kids-chat/php/privacy-and-security.md) for the full picture. Validate email delivery and real iOS/Android operation on the deployment before launch. The private phonebook is maintained separately and is not included in this repository.
