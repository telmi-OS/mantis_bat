# Mantis Kids Chat

Mantis Kids Chat gives children a bilingual, parent-approved space for one-to-one conversations with text, emojis and short voice messages. Children use an installable web app; parents manage contacts through email sign-in. Chat history remains on the child's device.

## Getting started

In Hades, choose **Mantis Kids Chat** and open its installer. Network mode registers the core with the Mantis phonebook and uses its transactional email service; standalone mode uses your SMTP settings and keeps conversations within that core. Schedule the private cron URL once per minute.

Parents verify their email, create a child's profile and create a one-time setup code. On the child's device, install the chat app to the home screen, open it and enter the code. The child chooses a passphrase once; the app remembers this device. Parents connect their own children or request friendships using the local list or an external child ID. The other parent approves the request. Clearing app storage or removing the app may erase local chat history; email access cannot restore it.

The [tool README](../tools/mantis-kids-chat/php/README.md) covers deployment, delivery, privacy, theming, and limitations. Background polling is not guaranteed when the app is suspended; messages are retrieved when it becomes active again. Validate email delivery and real iOS/Android operation on the deployment before launch. The private phonebook is maintained separately and is not included in this repository.
