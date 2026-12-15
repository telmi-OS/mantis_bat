# Bridgly Connector

Bridgly lets your Ghost search public posts and videos. Choose which platforms to enable from X, LinkedIn, Reddit, Instagram, TikTok, YouTube, and Facebook. Each selected platform gets its own search preset.

## How Searches Work

Your Ghost calls Bridgly directly using your Bridgly API key. Searches can reuse results up to one hour old. Fresh searches can use Bridgly credits.

## Getting Started

Have your Bridgly API key and a Ghost JWT with settings access ready. Turn on Autonomous Mode for the target Ghost. Setup enables Action Mode when it deploys the presets.

In Hades, choose **Bridgly** from the Mantis Bat catalog and open its installer. Create an admin password, choose **Yes** for each platform you want to enable, and enter the Ghost API v2 base URL, Ghost JWT, and Bridgly key. Select **Deploy and verify presets**.

You can return to setup to change platforms or rotate your Bridgly key. Choosing **No** removes the corresponding preset if the installer manages it.

The [connector README](../connectors/bridgly/php/README.md) covers the full setup, search presets, credential handling, and updates.
