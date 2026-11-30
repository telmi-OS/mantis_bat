<p><img src="../../../assets/logo/mantis-mini.svg" width="64" alt="Mantis Bat"></p>

# Mantis Bat CRM Core

CRM Core is a private PHP and SQLite tool for managing linked business records and a chronological diary in telmi OS. One administrator can search records, follow links, correct data, and import or export JSON. One authorized Ghost can read and write through 14 focused presets.

## Requirements

- PHP 8.1+ with PDO SQLite, cURL, mbstring, and HTTPS
- Writable private module storage and outbound HTTPS access to Ghost API v2
- A Ghost with agentic mode enabled and a JWT that can read and update its settings
- For 4 MiB imports, PHP `upload_max_filesize` of at least `4M`, `post_max_size` larger than 4 MiB, and a web server request limit that permits the multipart upload

## Install on Hades

1. Sync the Mantis Bat catalog and select **CRM Core**. The module is cataloged as `tools:crm-core:php` with `install.php` as its entry point.
2. Open the installer from the Hades PHP instance. Supply the HTTPS app base URL, a strong admin password, the Ghost API v2 base URL, and the Ghost JWT.
3. Setup creates the SQLite database and signs you in. It backs up the Ghost's current settings privately before a write, merges the CRM presets into the existing agent tools, and reads settings again to verify all 14 presets. Local installation succeeds independently of remote provisioning.
4. If provisioning fails, open **Setup** and use **Verify or retry provisioning** with the JWT. A retry checks the existing settings before attempting another write. CRM saves the Ghost identity before sending credentials. If a settings write is interrupted, retry with a JWT for that same Ghost.
5. Open **Import and export** to upload a `crm-data-v1` file. The [synthetic example](tests/fixtures/crm.example-data.json) imports six records and seven links and can be used to explore an initiative, its opportunity, and their shared diary entry.

Setup follows the Private Mail public/private split. Hades serves `public/` and keeps `src/` and `storage/` in private instance storage. The browser session opens the app after setup. Future sessions use the admin password.

For another PHP host, copy the module with `public/`, `src/`, and `storage/` as siblings. Serve only `public/` over HTTPS. Make `storage/` writable by PHP and restrict it to the application account. Restrict access to the site while completing the first install, then allow HTTPS access from the Ghost. Open `install.php` and follow the same steps.

## Records and history

The fixed schema has organizations, contacts, affiliations, relationships, opportunities, transactions, interactions, disclosures, initiatives, diary entries, notes, evidence, and tags. Each type has its own SQLite table. [The supplied model and preset reference](src/crm.default.json) describes every field, enum, relation, and preset example. The SQL migrations and PHP code define the runtime schema and operations.

Every record has an ID, a version, and UTC timestamps. Use returned IDs for later calls and references in native telmi OS. Archive keeps records and attached links available by ID and excludes them from normal lists. Links have typed directions and enforce required participants, recipients, and contexts. New links require active endpoints. Existing cross-links may still point to archived records.

Diary entries store dated business prose. They are ordered by `occurred_at`, then ID, and can appear under more than one context. A correction adds a new entry with `entry_type=correction`, exactly one `diary_supersedes` predecessor, and all its predecessor's context links. An entry can also carry evidence and tags. Original diary entries and their context and supersession links stay intact. The internal audit records committed CRM operations separately.

Amounts are objects with an integer `amount_minor` and an ISO 4217 `currency`. Opportunity estimates, transaction agreed amounts, verified receipts, and noncash contributions have distinct meanings. CRM performs no currency conversion. External evidence and Board references are stored as text.

## API and Ghost presets

All endpoints use fixed URLs under `api.php?action=…`. Include `X-CRM-Key` as a header. The installer generates distinct read and write credentials and places each credential in the corresponding Ghost preset. These credentials grant access to this instance's data at their respective permission level. A shared Ghost credential cannot identify the human behind a tool call. Use a single CRM instance per Ghost because the 14 preset keys are stable. The provisioning JWT is used for the settings request only and is never retained by CRM.

| Action | Method | Entities or scope |
| --- | --- | --- |
| `people_read` / `people_write` | GET / POST | Organization, contact, affiliation |
| `business_read` / `business_write` | GET / POST | Relationship, opportunity |
| `transactions_read` / `transactions_write` | GET / POST | Transaction |
| `history_read` / `history_write` | GET / POST | Interaction, disclosure |
| `diary_read` / `diary_write` | GET / POST | Initiative, diary entry |
| `context_read` / `context_write` | GET / POST | Note, evidence, tag |
| `links_read` / `links_write` | GET / POST | Typed links |

A GET sends one JSON object in `X-CRM-Query`, up to 6,144 bytes subject to the web server's header limit. Example header for `api.php?action=diary_read`:

```json
{"operation":"list","entity":"diary_entry","context_id":"INI-000001","limit":25}
```

Entity reads accept `get` with `entity` and `id`, or `list` with `entity`. List accepts a case-insensitive substring `search`, exact `filters` on declared scalar attributes (string sets match a member), inclusive `updated_since`, `include_archived`, `limit` (1–100, default 50), and `offset` (default 0). Diary lists additionally accept `context_id`, `occurred_from`, `occurred_to`, `entry_type`, and `importance`. They include `context_ids`, `supersedes_id`, and `superseded_by_ids`. Date ranges are inclusive. Timestamps use `YYYY-MM-DDTHH:MM:SSZ`. Link lists accept `operation=list`, an existing record `id`, optional `type`, `direction` (`in`, `out`, or `both`), and the same pagination.

POST takes a JSON operation object, up to 256 KiB. For example, send this body to `api.php?action=diary_write`:

```json
{
  "operation": "create",
  "entity": "diary_entry",
  "attributes": {
    "title": "Initial review",
    "description": "Research completed. No commitments yet.",
    "entry_type": "update",
    "occurred_at": "2026-11-30T12:00:00Z"
  },
  "links": [{"type":"diary_context","target_id":"INI-000001","direction":"out"}],
  "request_id": "initial-review-1"
}
```

On create, `out` means the new record is the link source and `in` means it is the target. Include any required links in the create request. Update requires `entity`, `id`, `version`, and changed `attributes`. Use `null` to clear optional attributes. Archive requires `entity`, `id`, and `version`. Link create requires `type`, `from_id`, and `to_id`. Link removal requires the link `id`. Use the same optional `request_id` and payload for a retry of the same write. CRM returns the original committed result. Reusing the request ID for different data is a conflict.

Ghost settings use the `http.curl_json` preset shape from the [Ghost API v2 specification](https://teleport-ai.com/assets/api/ghost-api-v2.openapi.json). The GET preset substitutes `crm_query` into the `X-CRM-Query` header. The POST preset uses a one-field `json_template`, `{"crm_payload":"{{crm_payload}}"}`. Pass the same complete operation object serialized as JSON text in `crm_payload`. This lets one preset represent create, update and archive with the same template. Direct POST callers can send the plain operation object above. The descriptions in **Setup** show the full supplied prose with these transport notes appended. The settings readback checks every description and template for completeness.

One record returns `{"ok":true,"record":{...},"links":[...]}` with the record's `id`, `entity`, `attributes`, `version`, `created_at`, `updated_at`, and `archived_at`. A list returns `ok`, `records` (or `links`), `total`, `limit`, and `offset`. A link mutation returns `ok` and the affected `link`. Validation errors return `{"ok":false,"error":{"code":"validation_error","message":"…","details":[]}}`. Version conflicts return HTTP 409 with `error.details.current_version`. Authentication, authorization, unavailable IDs, bad methods and malformed input use their corresponding HTTP error statuses.

## Private backup, recovery, and erasure

The admin export is a portable data snapshot. It contains record metadata and current links and can be uploaded to an empty instance. Imports are insert-only and transactional. Export does not include credentials, the internal audit, counters for retired IDs, or saved retry responses. An instance backup is the recovery source when preserving those details matters.

For a full backup, have the hosting administrator take the instance offline so browser and Ghost requests stop. Use the SQLite `.backup` command with the live database as the source, then copy `config.json` into the same restricted backup location. Keep any selected Ghost settings snapshots restricted because they can contain credentials. Verify the copy with `PRAGMA integrity_check;` and `PRAGMA foreign_key_check;`. For example, run this from the private storage directory with a backup destination accessible only to the hosting administrator:

```sh
umask 077
sqlite3 crm.sqlite '.backup /private/backups/crm.sqlite'
sqlite3 /private/backups/crm.sqlite 'PRAGMA integrity_check; PRAGMA foreign_key_check;'
cp -p config.json /private/backups/config.json
```

If the database exists but its configuration is missing, the installer displays a recovery message. To recover, take the instance offline, snapshot the current private storage, and verify the recovery backup in a temporary private directory. Replace the offline database and matching configuration as a pair, keeping old SQLite journal files with the old copy. Restore restrictive permissions, bring the app online, verify a known record, and recheck Ghost settings from **Setup**. A backup can only restore counters and idempotency state through its own snapshot date. Retain the newer snapshot until the operator verifies recovery and accounts for later IDs and writes.

Routine application operations support archive and corrections. For an exceptional erasure, an authorized hosting administrator should take the instance offline, identify the affected records, and review their dependencies and retention requirements. Preserve a restricted recovery copy for the approved recovery window. Have the administrator apply the explicit cleanup offline, including any affected audit and retry records, and preserve the retired IDs and allocation counters if the same instance stays in service. Validate the resulting data and links against the fixed model before restoring access. For complete instance erasure, remove its 14 CRM presets from the Ghost and delete the private instance storage, along with exports, settings snapshots and backups when permitted. Ghost conversation or memory copies are managed in telmi OS.

## Local verification

From the repository root:

```sh
php tools/crm-core/php/tests/database.php
php tools/crm-core/php/tests/crm.php
php tools/crm-core/php/tests/provisioning.php
php tools/crm-core/php/tests/http.php
```

The HTTP test runs a temporary PHP server, provisions against a loopback TLS Ghost mock, and uploads the synthetic fixture. This test also needs PHP OpenSSL and permission to bind a local test socket. A live Hades test with an authorized Ghost is still required to confirm the platform accepts the full description lengths and expands the header and body templates in actual Ghost tool calls. In Hades, install with a dedicated test Ghost, import the synthetic fixture, then issue one diary read and one write through the installed presets and inspect their committed results.

## Release archive

Run `tools/crm-core/php/scripts/package-release.sh 0.1.0` from the repository root. The archive includes the module, synthetic test fixture and checks. It excludes live instance storage.
