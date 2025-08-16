REGINTEL – FILTRO "SOLO ALIMENTOS/BEBIDAS/SUPLEMENTOS"
=====================================================

Objetivo: eliminar noticias de fármacos (opioides, medicamentos, dispositivos, vacunas, etc.)
y prevenir que vuelvan a entrar, manteniendo SOLO temas de alimentos, bebidas y suplementos.

QUÉ HACE ESTE KIT
-----------------
A) Ajusta la fuente "FDA – Press Releases (Agency-wide)" para exigir palabras clave de alimentos
   y excluir términos de medicamentos.
B) Limpia de la tabla regulation_updates cualquier registro que NO sea de alimentos.
C) (OPCIONAL) Te deja un parche para que el Job aplique el filtro ANTES de insertar.

REQUISITOS
----------
- Proyecto en: ~/Documents/sialico-avant
- macOS, zsh
- Base de datos SQLite en database/database.sqlite

PASOS RÁPIDOS
-------------
1) Abrir Terminal y ejecutar:

   cd ~/Documents/sialico-avant
   bash ./regintel_food_only_filter/scripts/mac/apply_filters.sh

   (El script:
     - Actualiza 'tags' de la fuente FDA Press Releases (id=135) con include/exclude.
     - Muestra CUÁNTOS registros no-alimento detectó en regulation_updates (PREVIEW).
     - Te pedirá confirmación para borrarlos.
   )

2) Vuelve a correr una tanda corta para verificar que ya no entra ruido:
   
   php artisan regintel:fetch --limit=50
   php artisan queue:work --once --tries=3 --timeout=60

3) Revisa conteo y últimos registros:

   sqlite3 database/database.sqlite "SELECT COUNT(*) FROM regulation_updates;"
   sqlite3 database/database.sqlite "SELECT id, title, substr(url,1,90) AS url, published_at FROM regulation_updates ORDER BY published_at DESC LIMIT 15;"

OPCIONAL – PARCHE AL JOB (PREVENTIVO)
-------------------------------------
- Abre app/Jobs/FetchRegulatorySourceJob.php
- Busca donde se construye el insert/update (antes de guardar).
- Pega la función isFoodTopic() y la validación del parche:
  patches/FetchRegulatorySourceJob_apply_filter.php

- Guarda, y vuelve a correr los jobs.

NOTA
----
Este kit asume que SOLO tienes activas las 11 fuentes RSS.
De ellas, la que genera "ruido" es: FDA – Press Releases (Agency-wide) (id=135).
Si activas nuevas fuentes en el futuro y ves ruido, añade términos al EXCLUDE o
restringe por prefijos de ruta (por ejemplo '/food/').

Soporte de filtros en 'tags' (por fuente)
-----------------------------------------
- include_keywords: al menos UNA debe aparecer en título/resumen/URL para pasar (si la lista no está vacía).
- exclude_keywords: si CUALQUIER término aparece, se descarta.
- allow_path_prefixes: si se define, el URL debe contener AL MENOS un prefijo de esta lista.

¡Listo! Con esto, adiós opioides y fármacos.
