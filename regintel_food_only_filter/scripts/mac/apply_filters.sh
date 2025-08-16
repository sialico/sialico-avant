#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="${PROJECT_DIR:-$HOME/Documents/sialico-avant}"
DB="$PROJECT_DIR/database/database.sqlite"

if [ ! -f "$DB" ]; then
  echo "ERROR: No encuentro la base en $DB"
  exit 1
fi

here="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
SQL_DIR="$here/sql"

echo ">> Proyecto: $PROJECT_DIR"
echo ">> Base de datos: $DB"
echo

# 1) Actualiza filtros en la fuente FDA Press Releases (id=135)
echo ">> 1) Actualizando filtros (tags) en regulatory_sources para FDA Press Releases (id=135)..."
sqlite3 "$DB" < "$SQL_DIR/update_source_filters.sql"
echo "OK"
echo

# 2) Preview de candidatos a borrar
echo ">> 2) PREVIEW de registros NO-ALIMENTO:"
sqlite3 "$DB" < "$SQL_DIR/preview_non_food.sql"
echo

# 3) Confirmación
read -p "¿Borrar AHORA los registros NO-ALIMENTO detectados? (y/N): " yn
yn="${yn:-N}"
if [[ "$yn" =~ ^[Yy]$ ]]; then
  echo ">> Borrando..."
  sqlite3 "$DB" < "$SQL_DIR/delete_non_food.sql"
  echo "Hecho."
else
  echo "No se borró nada."
fi

echo
echo "Listo. Vuelve a correr una tanda pequeña para verificar:"
echo "  php artisan regintel:fetch --limit=50"
echo "  php artisan queue:work --once --tries=3 --timeout=60"
