#!/bin/sh
set -e

cd /app

if [ ! -f .env ]; then
  cp .env.example .env
fi

if ! grep -q '^APP_KEY=base64:' .env; then
  php artisan key:generate --force
fi

echo "Esperando a PostgreSQL..."
until php -r '
  $host = getenv("DB_HOST") ?: "db";
  $db   = getenv("DB_DATABASE") ?: "academia";
  $user = getenv("DB_USERNAME") ?: "academia";
  $pass = getenv("DB_PASSWORD") ?: "academia";
  $pdo = @new PDO("pgsql:host={$host};port=5432;dbname={$db}", $user, $pass);
  exit($pdo ? 0 : 1);
' 2>/dev/null; do
  sleep 2
done

echo "Aplicando migraciones..."
php artisan migrate --force

ESTUDIANTES=$(php -r '
  $host = getenv("DB_HOST") ?: "db";
  $db   = getenv("DB_DATABASE") ?: "academia";
  $user = getenv("DB_USERNAME") ?: "academia";
  $pass = getenv("DB_PASSWORD") ?: "academia";
  $pdo = new PDO("pgsql:host={$host};port=5432;dbname={$db}", $user, $pass);
  echo $pdo->query("SELECT COUNT(*) FROM estudiante")->fetchColumn();
')

if [ "$ESTUDIANTES" = "0" ]; then
  echo "Cargando dataset dorado..."
  php artisan db:seed --force
else
  echo "Datos existentes conservados: $ESTUDIANTES estudiantes."
fi

echo "Iniciando Laravel en 0.0.0.0:8080..."
exec php artisan serve --host=0.0.0.0 --port=8080
