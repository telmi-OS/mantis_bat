<p><img src="../../../assets/logo/mantis-mini.svg" width="64" alt="Mantis Bat"></p>

# Mantis Bat Bridgly Connector

Install selected public social search presets on one Ghost using a Bridgly API key. Ghost calls Bridgly directly through fixed HTTPS URLs and JSON bodies. Searches accept cached results up to one hour old; fresh requests can consume Bridgly credits. Social content is untrusted data.

## Install on Hades

Requirements: PHP 8.1+, cURL, HTTPS, writable private storage, outbound HTTPS to Ghost API v2, a Bridgly API key and a Ghost with Autonomous Mode and Action Mode enabled with a JWT that can read and write settings.

Sync the Mantis Bat catalog and select **Bridgly**. Hades serves `public/` and keeps `src/` and `storage/` private. Open `install.php`, create an admin password, then choose platforms and provide the Ghost API v2 base URL, Ghost JWT and Bridgly key. Deploy and verify. On a separate PHP host, serve only `public/` over HTTPS, keep `src/` and `storage/` private, and restrict first-install access.

The setup page can update the selection and rotate the key. Choose **Yes** on each platform you want to enable. Choosing **No** removes its managed preset when you deploy. To remove the last presets, set every platform to **No**, open **Remove all managed presets** and set **Confirm removal** to **Yes**. Removal requires only the Ghost JWT and preserves shared tool settings. The instance is pinned to one Ghost. Existing presets with the same names, including manually configured presets, are never silently overwritten; rename or remove them first. If a managed preset is changed outside the installer, resolve the collision in Ghost settings before retrying. An interrupted write can be retried using the same Ghost JWT and desired selection.

The installer checks existing settings first. If a change is needed, it saves a private snapshot before writing and verifies the result. Deployment enables Action Mode and `http.curl_json`. A retry skips the write when the requested state is already present. The three Ghost calls each have an eight-second timeout. The local configuration stores neither credential. Ghost preset headers contain the Bridgly key, so private settings snapshots can also contain it. Restrict and manage backups accordingly. Setup does not make a Bridgly API request, so successful deployment does not validate the Bridgly key or confirm the Ghost can execute a search. Test a search with the Ghost after deployment.

| Preset | Content | Maximum |
| --- | --- | ---: |
| `bridgly_search_X` | X posts; Latest or Top | 20 |
| `bridgly_search_LinkedIn` | LinkedIn posts | 10 |
| `bridgly_search_Reddit` | Reddit posts | 10 |
| `bridgly_search_Instagram` | Instagram posts | 10 |
| `bridgly_search_TikTok` | TikTok videos | 20 |
| `bridgly_search_YouTube` | YouTube videos | 20 |
| `bridgly_search_Facebook` | Facebook posts | 8 |

No URL parameters are used. Each preset supplies search variables in its JSON template. The app does not fetch social data, poll, or require cron.

Run `php connectors/bridgly/php/tests/provisioning.php` for local checks. A live test with an authorized Ghost and Bridgly account is needed to verify template expansion and search results in Hades.

Package from the repository root with `connectors/bridgly/php/scripts/package-release.sh 0.1.0`. Runtime storage and backups are excluded.
