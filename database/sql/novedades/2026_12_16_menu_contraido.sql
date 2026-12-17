-- Dexi · Novedad: menú lateral que se contrae a íconos.
-- Idempotente: se inserta solo si su slug no existe. Fecha en UTC.

INSERT INTO system_updates (slug, title, body, icon, module, published_at, created_at, updated_at)
SELECT n.slug, n.title, n.body, n.icon, NULL, n.published_at, n.published_at, n.published_at
FROM (
    SELECT '2026-12-menu-contraido' AS slug,
           'Más espacio: el menú se contrae a íconos' AS title,
           'El botón ☰ de arriba ya no esconde el menú del todo: lo deja como una columna de íconos de colores. Pasa el mouse por un ícono para ver sus pantallas. Vuelve a tocar ☰ para verlo completo; Dexi recuerda cómo lo dejaste.' AS body,
           'bi-magic' AS icon, '2026-12-16 13:00:00' AS published_at
) n
WHERE NOT EXISTS (SELECT 1 FROM system_updates s WHERE s.slug = n.slug);
