-- Dexi · Seguridad del inicio de sesión: intentos fallidos y bloqueos por cuenta (correo) y por conexión (IP).
-- Equivale a la migración 2026_12_09_000001_create_login_locks_table (MySQL 8 / MariaDB 10.4+). Idempotente.
-- Es de toda la plataforma: no pertenece a una clínica. No necesita seeders.

CREATE TABLE IF NOT EXISTS login_locks (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(10) NOT NULL,
    `key` VARCHAR(191) NOT NULL,
    failures INT UNSIGNED NOT NULL DEFAULT 0,
    lockouts INT UNSIGNED NOT NULL DEFAULT 0,
    locked_until TIMESTAMP NULL,
    last_failed_at TIMESTAMP NULL,
    last_ip VARCHAR(45) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY login_locks_type_key_unique (type, `key`),
    KEY login_locks_locked_until_index (locked_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO migrations (migration, batch)
SELECT m.migration, COALESCE((SELECT MAX(batch) FROM migrations), 0) + 1
FROM (SELECT '2026_12_09_000001_create_login_locks_table' AS migration) m
WHERE NOT EXISTS (SELECT 1 FROM migrations x WHERE x.migration = m.migration);
