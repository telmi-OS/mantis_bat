-- Fixed CRM Core schema v0.2. Enable foreign_keys and busy_timeout on every connection.

CREATE TABLE identity (id TEXT PRIMARY KEY, entity TEXT NOT NULL);

CREATE TABLE counters (prefix TEXT PRIMARY KEY, next_id INTEGER NOT NULL CHECK (next_id > 0));

CREATE TABLE "organization" (
  id TEXT PRIMARY KEY REFERENCES identity(id),
  version INTEGER NOT NULL DEFAULT 1 CHECK (version > 0),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  archived_at TEXT,
  "name" TEXT NOT NULL CHECK (length(trim("name")) > 0),
  "description" TEXT NOT NULL CHECK (length(trim("description")) > 0),
  "country" TEXT,
  "website" TEXT,
  "categories" TEXT,
  "status" TEXT CHECK ("status" IN ('identified', 'active', 'inactive', 'on_hold')),
  "external_reference" TEXT,
  "market" TEXT,
  "priority" TEXT,
  "qualification" TEXT
);

CREATE INDEX "idx_organization_display" ON "organization" ("name" COLLATE NOCASE);

CREATE INDEX "idx_organization_updated" ON "organization" (updated_at);

CREATE TABLE "contact" (
  id TEXT PRIMARY KEY REFERENCES identity(id),
  version INTEGER NOT NULL DEFAULT 1 CHECK (version > 0),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  archived_at TEXT,
  "name" TEXT NOT NULL CHECK (length(trim("name")) > 0),
  "description" TEXT NOT NULL CHECK (length(trim("description")) > 0),
  "email" TEXT,
  "phone" TEXT,
  "preferred_channel" TEXT,
  "contact_url" TEXT,
  "location" TEXT,
  "verified_at" TEXT,
  "introduction_route" TEXT
);

CREATE INDEX "idx_contact_display" ON "contact" ("name" COLLATE NOCASE);

CREATE INDEX "idx_contact_updated" ON "contact" (updated_at);

CREATE TABLE "affiliation" (
  id TEXT PRIMARY KEY REFERENCES identity(id),
  version INTEGER NOT NULL DEFAULT 1 CHECK (version > 0),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  archived_at TEXT,
  "title" TEXT NOT NULL CHECK (length(trim("title")) > 0),
  "description" TEXT NOT NULL CHECK (length(trim("description")) > 0),
  "role" TEXT NOT NULL CHECK (length(trim("role")) > 0),
  "start_date" TEXT,
  "end_date" TEXT,
  "status" TEXT CHECK ("status" IN ('current', 'former', 'unverified'))
);

CREATE INDEX "idx_affiliation_display" ON "affiliation" ("title" COLLATE NOCASE);

CREATE INDEX "idx_affiliation_updated" ON "affiliation" (updated_at);

CREATE TABLE "relationship" (
  id TEXT PRIMARY KEY REFERENCES identity(id),
  version INTEGER NOT NULL DEFAULT 1 CHECK (version > 0),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  archived_at TEXT,
  "title" TEXT NOT NULL CHECK (length(trim("title")) > 0),
  "description" TEXT NOT NULL CHECK (length(trim("description")) > 0),
  "kind" TEXT NOT NULL CHECK (length(trim("kind")) > 0),
  "status" TEXT CHECK ("status" IN ('identified', 'active', 'on_hold', 'ended')),
  "since" TEXT
);

CREATE INDEX "idx_relationship_display" ON "relationship" ("title" COLLATE NOCASE);

CREATE INDEX "idx_relationship_updated" ON "relationship" (updated_at);

CREATE TABLE "interaction" (
  id TEXT PRIMARY KEY REFERENCES identity(id),
  version INTEGER NOT NULL DEFAULT 1 CHECK (version > 0),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  archived_at TEXT,
  "title" TEXT NOT NULL CHECK (length(trim("title")) > 0),
  "description" TEXT NOT NULL CHECK (length(trim("description")) > 0),
  "channel" TEXT NOT NULL CHECK ("channel" IN ('email', 'call', 'meeting', 'message', 'other')),
  "direction" TEXT CHECK ("direction" IN ('inbound', 'outbound', 'mutual')),
  "status" TEXT NOT NULL CHECK ("status" IN ('planned', 'completed', 'cancelled')),
  "occurred_at" TEXT,
  "outcome" TEXT,
  "external_reference" TEXT
);

CREATE INDEX "idx_interaction_display" ON "interaction" ("title" COLLATE NOCASE);

CREATE INDEX "idx_interaction_updated" ON "interaction" (updated_at);

CREATE TABLE "opportunity" (
  id TEXT PRIMARY KEY REFERENCES identity(id),
  version INTEGER NOT NULL DEFAULT 1 CHECK (version > 0),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  archived_at TEXT,
  "title" TEXT NOT NULL CHECK (length(trim("title")) > 0),
  "description" TEXT NOT NULL CHECK (length(trim("description")) > 0),
  "kind" TEXT NOT NULL CHECK (length(trim("kind")) > 0),
  "status" TEXT NOT NULL CHECK ("status" IN ('identified', 'eligibility_confirmed', 'contacted', 'responded', 'meeting', 'qualified', 'proposal', 'diligence', 'negotiation', 'terms', 'signed', 'won', 'lost', 'declined', 'on_hold')),
  "estimated_value_amount_minor" INTEGER,
  "estimated_value_currency" TEXT,
  "expected_close" TEXT,
  "external_board_reference" TEXT,
  "decision_date" TEXT,
  "decision_owner" TEXT,
  "priority" TEXT,
  "qualification" TEXT,
  CHECK (("estimated_value_amount_minor" IS NULL AND "estimated_value_currency" IS NULL) OR ("estimated_value_amount_minor" IS NOT NULL AND "estimated_value_currency" IS NOT NULL))
);

CREATE INDEX "idx_opportunity_display" ON "opportunity" ("title" COLLATE NOCASE);

CREATE INDEX "idx_opportunity_updated" ON "opportunity" (updated_at);

CREATE TABLE "transaction" (
  id TEXT PRIMARY KEY REFERENCES identity(id),
  version INTEGER NOT NULL DEFAULT 1 CHECK (version > 0),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  archived_at TEXT,
  "title" TEXT NOT NULL CHECK (length(trim("title")) > 0),
  "description" TEXT NOT NULL CHECK (length(trim("description")) > 0),
  "kind" TEXT NOT NULL CHECK (length(trim("kind")) > 0),
  "status" TEXT NOT NULL CHECK ("status" IN ('expected', 'agreed', 'partial', 'settled', 'cancelled')),
  "agreed_amount_amount_minor" INTEGER,
  "agreed_amount_currency" TEXT,
  "received_amount_amount_minor" INTEGER,
  "received_amount_currency" TEXT,
  "direction" TEXT CHECK ("direction" IN ('incoming', 'outgoing', 'noncash')),
  "occurred_at" TEXT,
  "external_reference" TEXT,
  CHECK (("agreed_amount_amount_minor" IS NULL AND "agreed_amount_currency" IS NULL) OR ("agreed_amount_amount_minor" IS NOT NULL AND "agreed_amount_currency" IS NOT NULL)),
  CHECK (("received_amount_amount_minor" IS NULL AND "received_amount_currency" IS NULL) OR ("received_amount_amount_minor" IS NOT NULL AND "received_amount_currency" IS NOT NULL))
);

CREATE INDEX "idx_transaction_display" ON "transaction" ("title" COLLATE NOCASE);

CREATE INDEX "idx_transaction_updated" ON "transaction" (updated_at);

CREATE TABLE "initiative" (
  id TEXT PRIMARY KEY REFERENCES identity(id),
  version INTEGER NOT NULL DEFAULT 1 CHECK (version > 0),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  archived_at TEXT,
  "title" TEXT NOT NULL CHECK (length(trim("title")) > 0),
  "description" TEXT NOT NULL CHECK (length(trim("description")) > 0),
  "kind" TEXT NOT NULL CHECK (length(trim("kind")) > 0),
  "status" TEXT NOT NULL CHECK ("status" IN ('planned', 'active', 'on_hold', 'completed', 'cancelled')),
  "objectives" TEXT,
  "start_date" TEXT,
  "end_date" TEXT,
  "external_board_reference" TEXT
);

CREATE INDEX "idx_initiative_display" ON "initiative" ("title" COLLATE NOCASE);

CREATE INDEX "idx_initiative_updated" ON "initiative" (updated_at);

CREATE TABLE "diary_entry" (
  id TEXT PRIMARY KEY REFERENCES identity(id),
  version INTEGER NOT NULL DEFAULT 1 CHECK (version > 0),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  archived_at TEXT,
  "title" TEXT NOT NULL CHECK (length(trim("title")) > 0),
  "description" TEXT NOT NULL CHECK (length(trim("description")) > 0),
  "entry_type" TEXT NOT NULL CHECK ("entry_type" IN ('event', 'decision', 'observation', 'milestone', 'correction', 'update')),
  "importance" TEXT CHECK ("importance" IN ('low', 'normal', 'high')),
  "occurred_at" TEXT NOT NULL,
  "author_label" TEXT,
  "external_reference" TEXT
);

CREATE INDEX "idx_diary_entry_display" ON "diary_entry" ("title" COLLATE NOCASE);

CREATE INDEX "idx_diary_entry_updated" ON "diary_entry" (updated_at);

CREATE TABLE "note" (
  id TEXT PRIMARY KEY REFERENCES identity(id),
  version INTEGER NOT NULL DEFAULT 1 CHECK (version > 0),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  archived_at TEXT,
  "title" TEXT NOT NULL CHECK (length(trim("title")) > 0),
  "description" TEXT NOT NULL CHECK (length(trim("description")) > 0),
  "kind" TEXT
);

CREATE INDEX "idx_note_display" ON "note" ("title" COLLATE NOCASE);

CREATE INDEX "idx_note_updated" ON "note" (updated_at);

CREATE TABLE "evidence" (
  id TEXT PRIMARY KEY REFERENCES identity(id),
  version INTEGER NOT NULL DEFAULT 1 CHECK (version > 0),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  archived_at TEXT,
  "title" TEXT NOT NULL CHECK (length(trim("title")) > 0),
  "description" TEXT NOT NULL CHECK (length(trim("description")) > 0),
  "source_type" TEXT NOT NULL CHECK (length(trim("source_type")) > 0),
  "source_url" TEXT,
  "external_reference" TEXT,
  "verified_at" TEXT,
  "verification_status" TEXT NOT NULL CHECK ("verification_status" IN ('unverified', 'verified', 'stale', 'contradicted'))
);

CREATE INDEX "idx_evidence_display" ON "evidence" ("title" COLLATE NOCASE);

CREATE INDEX "idx_evidence_updated" ON "evidence" (updated_at);

CREATE TABLE "disclosure" (
  id TEXT PRIMARY KEY REFERENCES identity(id),
  version INTEGER NOT NULL DEFAULT 1 CHECK (version > 0),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  archived_at TEXT,
  "title" TEXT NOT NULL CHECK (length(trim("title")) > 0),
  "description" TEXT NOT NULL CHECK (length(trim("description")) > 0),
  "asset_reference" TEXT NOT NULL CHECK (length(trim("asset_reference")) > 0),
  "status" TEXT NOT NULL CHECK ("status" IN ('planned', 'shared', 'revoked')),
  "shared_at" TEXT,
  "expires_at" TEXT,
  "scope" TEXT,
  "level" TEXT
);

CREATE INDEX "idx_disclosure_display" ON "disclosure" ("title" COLLATE NOCASE);

CREATE INDEX "idx_disclosure_updated" ON "disclosure" (updated_at);

CREATE TABLE "tag" (
  id TEXT PRIMARY KEY REFERENCES identity(id),
  version INTEGER NOT NULL DEFAULT 1 CHECK (version > 0),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  archived_at TEXT,
  "name" TEXT NOT NULL CHECK (length(trim("name")) > 0),
  "description" TEXT NOT NULL CHECK (length(trim("description")) > 0),
  "category" TEXT
);

CREATE INDEX "idx_tag_display" ON "tag" ("name" COLLATE NOCASE);

CREATE INDEX "idx_tag_updated" ON "tag" (updated_at);

CREATE INDEX idx_identity_entity ON identity(entity, id);

CREATE TABLE links (id TEXT PRIMARY KEY, type TEXT NOT NULL, from_id TEXT NOT NULL REFERENCES identity(id), to_id TEXT NOT NULL REFERENCES identity(id), created_at TEXT NOT NULL, UNIQUE(type, from_id, to_id), CHECK(from_id <> to_id));

CREATE INDEX idx_links_from ON links(from_id, type);

CREATE INDEX idx_links_to ON links(to_id, type);

CREATE INDEX idx_diary_chronology ON diary_entry(occurred_at, id);

CREATE TABLE audit (id INTEGER PRIMARY KEY AUTOINCREMENT, actor TEXT NOT NULL, action TEXT NOT NULL, subject_id TEXT NOT NULL, occurred_at TEXT NOT NULL, changes TEXT NOT NULL);

CREATE TABLE requests (request_id TEXT PRIMARY KEY, payload_hash TEXT NOT NULL, response TEXT NOT NULL);
