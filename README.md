<p align="center">
  <img src="assets/logo/mantis-mini.svg" width="132" alt="Mantis Bat">
</p>

<h1 align="center">Mantis Bat</h1>

<p align="center">
  Connector framework for <strong>telmi OS</strong> by <strong>Teleport AI</strong>.
</p>

<p align="center">
  <img src="assets/telmi-os-desktop.png" alt="telmi OS desktop" width="880">
</p>

## telmi OS Builds The Runtime

`Mantis Bat` is the official Teleport AI connector framework for bringing external channels into `telmi OS`.

This repository exists because `telmi OS` is not just a chat box. It is the operating layer behind persistent AI identity, governed memory, Ghost execution, communication, approvals, groups, and real working context. Mantis Bat is how that operating layer reaches the outside world through owned channels and deployable connector modules.

Teleport AI runs the platform.

The community can build on top of it.

## Why This Repo Exists

Most AI products stop at prompts.

`telmi OS` is the place where AI can actually live, work, remember, coordinate, and act within a governed runtime. This repository opens that runtime to builders who want to:

- <img src="assets/logo/mantis-pixel-bullet.svg" width="14" alt=""> connect channels like Telegram to `telmi OS`
- <img src="assets/logo/mantis-pixel-bullet.svg" width="14" alt=""> ship self-hosted connector deployments
- <img src="assets/logo/mantis-pixel-bullet.svg" width="14" alt=""> build community modules around the Ghost API v2 surface
- <img src="assets/logo/mantis-pixel-bullet.svg" width="14" alt=""> extend managed installs and hosted runtime paths already available through `telmi OS`

This is Teleport AI’s repository. The intention is not to hide the platform. The intention is to grow the connector layer around it.

## What You Get From telmi OS

When a connector talks to `telmi OS`, it is not talking to a stateless chatbot wrapper.

It is talking to a system that already supports:

- <img src="assets/logo/mantis-pixel-bullet.svg" width="14" alt=""> Ghost chat through Ghost API v2
- <img src="assets/logo/mantis-pixel-bullet.svg" width="14" alt=""> governed memory and memory upload
- <img src="assets/logo/mantis-pixel-bullet.svg" width="14" alt=""> groups, scoped context, and private ownership boundaries
- <img src="assets/logo/mantis-pixel-bullet.svg" width="14" alt=""> action-capable Ghosts where enabled in telmi OS
- <img src="assets/logo/mantis-pixel-bullet.svg" width="14" alt=""> proactive inbox delivery from Ghost to channel
- <img src="assets/logo/mantis-pixel-bullet.svg" width="14" alt=""> the same product family that also supports managed and hosted deployment paths

## Available Connectors And Tools

Mantis Bat includes three connectors and eight tools. Each module README covers its setup and runtime requirements.

| Connector | What it does |
| --- | --- |
| [Telegram](connectors/telegram/php/README.md) | Connects your Telegram bot to a Ghost for chat, memory uploads, and proactive replies. |
| [Private Mail](connectors/private-mail/php/README.md) | Connects your mailbox to a worker Ghost for summaries and notifications and a separate autonomous Ghost for correspondence. Includes a protected mail app and configurable approval rules. |
| [Bridgly](connectors/bridgly/php/README.md) | Installs public search presets on a Ghost using a Bridgly API key. Choose from X, LinkedIn, Reddit, Instagram, TikTok, YouTube, and Facebook. |

| Tool | What it does |
| --- | --- |
| [Mantis Kids Chat](tools/mantis-kids-chat/php/README.md) | Self-hostable, parent-approved kids chat: device-encrypted messages, private family cores, and signed federation so friends can connect across instances. One short Hades setup; no Composer, Node, external database, CDN or special ports. |
| [CRM Core](tools/crm-core/php/README.md) | Manages linked business records and a diary in a private CRM with Ghost read and write presets and JSON import and export. |
| [RAG Prep](tools/rag-prep/php/README.md) | Extracts text from TXT, text-based PDF, and DOCX files and uses a Ghost to prepare a memory artifact. |
| [Ghost Eval](tools/ghost-eval/php/README.md) | Runs evaluation suites against a Ghost with configurable RAG and history settings and publishes Markdown reports to group Files. |
| [Nextcloud Talk Connect](tools/nextcloud-talk-connect/php/README.md) | Lets a Ghost create public Nextcloud Talk rooms through a protected endpoint. |
| [Files Sync](tools/files-sync/php/README.md) | Provides a setup guide and local macOS and Windows clients for syncing with a telmi OS Files space. |
| [Files Sync AWS S3](tools/files-sync-s3/php/README.md) | Provides a setup guide and a deployable AWS Lambda package for syncing a telmi OS Files space with an S3 prefix. |
| [Ghost Shell](tools/ghost-shell/php/README.md) | Provides a guide and installer for a shell API on a user-managed Ubuntu VM. The API requires manual activation on the server. |

## Managed And Self-Hosted

`Mantis Bat` supports the self-hosted path.

`telmi OS` also supports the managed path.

That means the same connector idea can exist in two deployment modes:

- self-hosted by the user or developer
- installed, serviced, and managed directly through `telmi OS`

This repository matters because open connector work should be buildable by the community, not trapped behind a closed edge.

## Community Build Invitation

If you want to build serious AI products on top of `telmi OS`, this is the repo for that work.

Community contributions are welcome. Use [GitHub Discussions](https://github.com/telmi-OS/mantis_bat/discussions) for questions and early ideas, [GitHub Issues](https://github.com/telmi-OS/mantis_bat/issues) for bugs and concrete feature proposals, and [pull requests](https://github.com/telmi-OS/mantis_bat/pulls) to propose changes. Read [CONTRIBUTING.md](CONTRIBUTING.md) first. Teleport AI maintainers review and decide which changes are merged and released.

Build:

- connectors
- channel integrations
- deployment helpers
- runtime improvements
- docs
- install flows
- packaging and release tooling

The point is simple: make great things on top of `telmi OS`, not around it.

## Start Here

- [Project Overview](docs/overview.md)
- [Quickstart](docs/quickstart.md)
- [Ghost API v2](docs/ghost-api-v2.md)
- [Telegram Connector](connectors/telegram/php/README.md)
- [Private Mail Connector](docs/private-mail-connector.md)
- [Bridgly Connector](docs/bridgly-connector.md)
- [Mantis Kids Chat Tool](docs/mantis-kids-chat-tool.md)
- [CRM Core Tool](tools/crm-core/php/README.md)
- [Self-Hosting PHP](docs/self-hosting-php.md)
- [RAG Prep Tool](docs/rag-prep-tool.md)
- [Ghost Eval Tool](docs/ghost-eval-tool.md)
- [Nextcloud Talk Connect](docs/nextcloud-talk-connect.md)
- [Files Sync Tool](docs/files-sync-tool.md)
- [Files Sync AWS S3 Tool](docs/files-sync-s3-tool.md)
- [Ghost Shell Tool](docs/ghost-shell-tool.md)
- [Self-Hosting RAG Prep PHP](docs/self-hosting-rag-prep-php.md)
- [Security](docs/security.md)
- [Troubleshooting](docs/troubleshooting.md)

## Official References

- Teleport AI: https://teleport-ai.com
- telmi OS Resources: https://teleport-ai.com/resources.html#docs
- Ghost API v2 interactive specification (Apidog): https://idsfu8yxg1.apidog.io/
- Telegram Bot API: https://core.telegram.org/bots/api
- Telegram BotFather: https://core.telegram.org/bots/features#botfather

## License

This repository is licensed under [Apache-2.0](LICENSE).

Plain-language boundary:

- the code and docs in this repository are open under Apache-2.0
- that does not grant rights to use Teleport AI trademarks
- that does not grant Ghost credentials, telmi OS service access, hosted runtime, or managed install rights
