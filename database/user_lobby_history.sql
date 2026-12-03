CREATE TABLE IF NOT EXISTS lobby_history_hidden (
    lobby_id INTEGER NOT NULL REFERENCES lobbies(id),
    user_id INTEGER NOT NULL REFERENCES users(id),
    PRIMARY KEY (lobby_id, user_id),
    FOREIGN KEY (lobby_id, user_id) REFERENCES members(lobby_id, user_id) ON DELETE CASCADE
);
