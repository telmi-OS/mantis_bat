-- Reserve retired link IDs so that an insert-only import cannot recycle them.
CREATE TABLE retired_links (id TEXT PRIMARY KEY);
