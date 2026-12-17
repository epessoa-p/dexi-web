-- Dexi · Actividad de las clínicas para el superadmin (ficha de la clínica):
--   users.last_login_*        último inicio de sesión (UTC), IP y por dónde (web / app)
--   company_user.last_seen_at último uso de cada persona en cada clínica (hora local de la clínica)
-- Equivale a la migración 2026_12_16_000001_add_activity_tracking (MariaDB 10.4+). Idempotente.

ALTER TABLE users ADD COLUMN IF NOT EXISTS last_login_at TIMESTAMP NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS last_login_ip VARCHAR(45) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS last_login_via VARCHAR(10) NULL;
ALTER TABLE company_user ADD COLUMN IF NOT EXISTS last_seen_at TIMESTAMP NULL;

INSERT INTO migrations (migration, batch)
SELECT m.migration, COALESCE((SELECT MAX(batch) FROM migrations), 0) + 1
FROM (SELECT '2026_12_16_000001_add_activity_tracking' AS migration) m
WHERE NOT EXISTS (SELECT 1 FROM migrations x WHERE x.migration = m.migration);
