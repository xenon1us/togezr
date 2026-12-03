PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY,
    username TEXT NOT NULL UNIQUE,
    display_name TEXT NOT NULL,
    password_hash TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS friendships (
    low_user_id INTEGER NOT NULL REFERENCES users(id),
    high_user_id INTEGER NOT NULL REFERENCES users(id),
    requested_by INTEGER NOT NULL REFERENCES users(id),
    status TEXT NOT NULL CHECK (status IN ('pending', 'accepted', 'declined')),
    PRIMARY KEY (low_user_id, high_user_id),
    CHECK (low_user_id < high_user_id),
    CHECK (requested_by IN (low_user_id, high_user_id))
);

CREATE TABLE IF NOT EXISTS lobbies (
    id INTEGER PRIMARY KEY,
    owner_id INTEGER NOT NULL REFERENCES users(id),
    name TEXT NOT NULL CHECK (length(name) BETWEEN 1 AND 60),
    capacity INTEGER NOT NULL CHECK (capacity BETWEEN 2 AND 8),
    closed_at TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS members (
    lobby_id INTEGER NOT NULL REFERENCES lobbies(id),
    user_id INTEGER NOT NULL REFERENCES users(id),
    joined_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (lobby_id, user_id)
);

CREATE TABLE IF NOT EXISTS invitations (
    id INTEGER PRIMARY KEY,
    lobby_id INTEGER NOT NULL REFERENCES lobbies(id),
    invitee_id INTEGER NOT NULL REFERENCES users(id),
    status TEXT NOT NULL CHECK (status IN ('pending', 'accepted', 'declined', 'revoked')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at TEXT NOT NULL DEFAULT (datetime('now', '+1 day'))
);

CREATE UNIQUE INDEX IF NOT EXISTS one_pending_invite
ON invitations (lobby_id, invitee_id) WHERE status = 'pending';

CREATE INDEX IF NOT EXISTS invitations_for_user ON invitations (invitee_id, id);
