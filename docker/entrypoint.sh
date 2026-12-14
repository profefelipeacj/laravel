#!/bin/sh
set -e

cd /var/www/html

# Crear .env a partir del ejemplo si no existe (útil la primera vez).
if [ ! -f .env ]; then
  cp .env.example .env
  echo "[entrypoint] .env creado desde .env.example"
fi

# Generar APP_KEY si está vacío.
if ! grep -q '^APP_KEY=.\+' .env; then
  php artisan key:generate --force --no-interaction || true
  echo "[entrypoint] APP_KEY generado"
fi

# Generar JWT_SECRET si está vacío (lo usa la API JWT).
if ! grep -q '^JWT_SECRET=.\+' .env; then
  JWT_SECRET=$(php -r 'echo bin2hex(random_bytes(32));')
  if grep -q '^JWT_SECRET=' .env; then
    sed -i "s/^JWT_SECRET=.*/JWT_SECRET=${JWT_SECRET}/" .env
  else
    printf "\nJWT_SECRET=%s\n" "$JWT_SECRET" >> .env
  fi
  echo "[entrypoint] JWT_SECRET generado"
fi

# Asegurar permisos de carpetas escribibles.
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true

# Esperar a que la base de datos esté lista (cuando se usa MariaDB/MySQL).
if [ "${DB_CONNECTION:-}" = "mysql" ] || [ "${DB_CONNECTION:-}" = "mariadb" ]; then
  echo "[entrypoint] Esperando a MariaDB en ${DB_HOST:-db}:${DB_PORT:-3306}..."
  ATTEMPTS=30
  until php -r "try { new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';dbname=' . getenv('DB_DATABASE'), getenv('DB_USERNAME'), getenv('DB_PASSWORD')); echo \"ok\n\"; } catch (Throwable \$e) { exit(1); }" >/dev/null 2>&1; do
    ATTEMPTS=$((ATTEMPTS - 1))
    if [ "$ATTEMPTS" -le 0 ]; then
      echo "[entrypoint] No se pudo conectar a la base de datos. Continuando de todos modos..."
      break
    fi
    sleep 2
  done
fi

# Ejecutar migraciones automáticamente (idempotente).
php artisan migrate --force --no-interaction || echo "[entrypoint] Aviso: migrate falló (se puede ejecutar manualmente)"

# Limpiar/optimizar cachés.
php artisan optimize:clear --no-interaction >/dev/null 2>&1 || true

echo "[entrypoint] Iniciando: $*"
exec "$@"
