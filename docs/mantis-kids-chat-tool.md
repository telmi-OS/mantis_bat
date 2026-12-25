# Mantis Kids Chat

Mantis Kids Chat gives children a bilingual, parent-approved space for one-to-one conversations with text, emojis and short voice messages. Children use an installable web app; parents manage contacts through email sign-in. Chat history remains on the child's device.

## Getting started

In Hades, choose **Mantis Kids Chat** and open its installer. Network mode registers the core with the Mantis phonebook and uses its transactional email service; standalone mode uses your SMTP settings and keeps conversations within that core. Schedule the private cron URL once per minute.

Parents can begin from the core's home page. They verify their email, create a child's profile, open the single-use setup link on the child's device and approve contacts. The child chooses a device passphrase. Losing that passphrase or browser storage means losing the device's chat history; email access cannot restore it.

The [tool README](../tools/mantis-kids-chat/php/README.md) covers deployment, delivery, privacy, theming, and limitations. Background polling is not guaranteed when the app is suspended; messages are retrieved when it becomes active again. Validate email delivery and real iOS/Android operation on the deployment before launch. The private phonebook is maintained separately and is not included in this repository.
