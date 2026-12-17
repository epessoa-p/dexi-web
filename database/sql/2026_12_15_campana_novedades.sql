-- Dexi · Campana de notificaciones: tabla de «Novedades de Dexi» y hasta cuándo las vio cada persona.
-- Equivale a la migración 2026_12_15_000001_create_system_updates_table (MySQL 8 / MariaDB 10.4+). Idempotente.
-- Los pendientes de la campana (stock bajo, citas sin confirmar, cobros vencidos…) no usan tabla: se calculan en vivo.
-- Las novedades en sí se cargan con los scripts de database/sql/novedades/.

CREATE TABLE IF NOT EXISTS system_updates (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(120) NOT NULL,
    title VARCHAR(160) NOT NULL,
    body TEXT NULL,
    icon VARCHAR(40) NOT NULL DEFAULT 'bi-stars',
    module VARCHAR(40) NULL,
    published_at TIMESTAMP NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY system_updates_slug_unique (slug),
    KEY system_updates_published_at_index (published_at),
    CONSTRAINT system_updates_created_by_foreign FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE users ADD COLUMN IF NOT EXISTS updates_seen_at TIMESTAMP NULL;

INSERT INTO migrations (migration, batch)
SELECT m.migration, COALESCE((SELECT MAX(batch) FROM migrations), 0) + 1
FROM (SELECT '2026_12_15_000001_create_system_updates_table' AS migration) m
WHERE NOT EXISTS (SELECT 1 FROM migrations x WHERE x.migration = m.migration);
