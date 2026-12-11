-- Jalankan sekali pada database Neon kosong melalui koneksi langsung (bukan pooler).
BEGIN;

CREATE TABLE IF NOT EXISTS piket_storage_lock (
    id integer PRIMARY KEY CHECK (id = 1)
);
INSERT INTO piket_storage_lock (id) VALUES (1) ON CONFLICT DO NOTHING;

CREATE TABLE IF NOT EXISTS piket_documents (
    entity text PRIMARY KEY CHECK (entity IN ('penghuni', 'tugas', 'users', 'jadwal')),
    document jsonb NOT NULL CHECK (jsonb_typeof(document) = 'object')
);

CREATE TABLE IF NOT EXISTS piket_evidence (
    path text PRIMARY KEY,
    photo bytea NOT NULL CHECK (octet_length(photo) BETWEEN 1 AND 2097152)
);

CREATE TABLE IF NOT EXISTS sessions (
    id varchar(255) PRIMARY KEY,
    user_id bigint NULL,
    ip_address varchar(45) NULL,
    user_agent text NULL,
    payload text NOT NULL,
    last_activity integer NOT NULL
);
CREATE INDEX IF NOT EXISTS sessions_user_id_index ON sessions (user_id);
CREATE INDEX IF NOT EXISTS sessions_last_activity_index ON sessions (last_activity);

CREATE TABLE IF NOT EXISTS cache (
    key varchar(255) PRIMARY KEY,
    value text NOT NULL,
    expiration integer NOT NULL
);
CREATE TABLE IF NOT EXISTS cache_locks (
    key varchar(255) PRIMARY KEY,
    owner varchar(255) NOT NULL,
    expiration integer NOT NULL
);

COMMIT;
