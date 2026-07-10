#!/bin/sh
set -e

cd /var/www/html

if [ ! -f .env ]; then
  cp .env.example .env
fi

# O bind mount do código-fonte pode trazer um cache de descoberta de pacotes
# gerado em outro ambiente (ex: host local, com dependências de dev instaladas).
# Um manifesto desatualizado referenciando uma classe ausente impede até o boot
# do framework, então ele precisa ser removido antes de qualquer comando artisan.
rm -f bootstrap/cache/packages.php bootstrap/cache/services.php

if ! grep -q "^APP_KEY=base64" .env 2>/dev/null; then
  php artisan key:generate --ansi --force
fi

php artisan package:discover --ansi

echo "Aguardando MySQL e aplicando migrations..."
until php artisan migrate --force; do
  echo "MySQL ainda não está pronto, tentando novamente em 2s..."
  sleep 2
done

echo "Pronto. Iniciando aplicação..."
exec "$@"
