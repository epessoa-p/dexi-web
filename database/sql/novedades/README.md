# Novedades de Dexi por script

Cada actualización del sistema trae aquí un archivo `AAAA_MM_DD_<tema>.sql` con las novedades que aparecen en la campana de las clínicas.

- **Cómo se ejecuta:** en el servidor, `mysql -u <usuario> -p <base> < database/sql/novedades/<archivo>.sql`, o pegando el archivo en phpMyAdmin o HeidiSQL.
- **Se puede ejecutar más de una vez:** cada novedad tiene un `slug` único y solo se inserta si falta. Para corregir un texto ya publicado, usa Plataforma › «Novedades de Dexi».
- **Requisito:** antes debe estar aplicado `database/sql/2026_12_15_campana_novedades.sql`, que crea la tabla.
- **Fechas:** se escriben en UTC (la zona de la aplicación). Una novedad no aparece hasta que llega su `published_at`.
