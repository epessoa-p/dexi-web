-- Dexi · Novedades de la campana: lo nuevo hasta diciembre de 2026.
-- Idempotente: cada novedad se inserta solo si su slug no existe. Fechas en UTC.

INSERT INTO system_updates (slug, title, body, icon, module, published_at, created_at, updated_at)
SELECT n.slug, n.title, n.body, n.icon, NULL, n.published_at, n.published_at, n.published_at
FROM (
    SELECT '2026-12-manual-de-usuario' AS slug,
           'Nuevo: manual de usuario' AS title,
           'En Inicio › Manual de usuario tienes la guía paso a paso de cada pantalla, solo con lo que tu cargo puede usar. El botón «?» de arriba abre la ayuda de la pantalla en la que estás. También está en la app.' AS body,
           'bi-book' AS icon, '2026-12-08 13:00:00' AS published_at
    UNION ALL SELECT '2026-12-bloqueo-inicio-sesion',
           'Más seguridad al iniciar sesión',
           'Tras 5 contraseñas equivocadas la cuenta se bloquea 15 minutos (y la conexión, tras 20). Mientras dura no se entra ni con la contraseña correcta. El administrador puede desbloquear a su personal en Equipo › Odontólogos y personal.',
           'bi-shield-check', '2026-12-09 13:00:00'
    UNION ALL SELECT '2026-12-buscador-en-listas',
           'Busca dentro de las listas largas',
           'Al elegir un procedimiento, producto, proveedor o profesional, escribe parte del nombre y la lista se filtra al instante, sin importar tildes ni mayúsculas.',
           'bi-magic', '2026-12-12 13:00:00'
    UNION ALL SELECT '2026-12-formularios-en-ventana',
           'Cajas, consultorios y proveedores sin salir de la lista',
           'Ahora se crean y editan en una ventana sobre la misma lista: más rápido y sin cambiar de página.',
           'bi-magic', '2026-12-12 13:05:00'
    UNION ALL SELECT '2026-12-campana-notificaciones',
           'Nueva campana de notificaciones',
           'La campana de arriba te avisa lo que requiere atención: stock bajo, citas sin confirmar, laboratorio atrasado, controles y cobros vencidos. Cada aviso desaparece solo al resolverlo. Aquí también verás lo nuevo de Dexi.',
           'bi-bell', '2026-12-15 13:00:00'
) n
WHERE NOT EXISTS (SELECT 1 FROM system_updates s WHERE s.slug = n.slug);
