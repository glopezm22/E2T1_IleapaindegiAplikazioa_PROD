#!/bin/sh
set -e
cd /var/www

echo "[WAG] Esperando conexión a la base de datos..."
RETRIES=30
until php -r "
  try {
    \$pdo = new PDO(
      'mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: 3306) . ';dbname=' . getenv('DB_DATABASE'),
      getenv('DB_USERNAME'),
      getenv('DB_PASSWORD')
    );
    echo 'ok';
  } catch (Exception \$e) {
    exit(1);
  }
" 2>/dev/null | grep -q ok; do
  RETRIES=$((RETRIES - 1))
  if [ "$RETRIES" -le 0 ]; then
    echo "[WAG] Error: tiempo de espera agotado esperando la base de datos"
    exit 1
  fi
  echo "[WAG] Reintentando conexión... ($RETRIES intentos restantes)"
  sleep 2
done

echo "[WAG] Ejecutando migraciones..."
php artisan migrate --force

echo "[WAG] Creando enlace de almacenamiento..."
php artisan storage:link 2>/dev/null || true

echo "[WAG] Limpiando cachés..."
php artisan config:clear
php artisan cache:clear

echo "[WAG] Iniciando servidor Laravel en :8000..."
exec php artisan serve --host=0.0.0.0 --port=8000
