CREATE TABLE IF NOT EXISTS dvwa_brute_guard (
    username VARCHAR(100) PRIMARY KEY,
    failures INT NOT NULL DEFAULT 0,
    locked_until BIGINT NOT NULL DEFAULT 0
);
