#!/bin/sh
set -e

mkdir -p secrets

echo "Building image..."
docker compose build app

echo "Generating OAuth keys..."
docker run --rm \
  --entrypoint /bin/sh \
  -v "$(pwd)/secrets:/var/www/secrets" \
  miractal-app \
  -c "php generate_keys.php"

echo "Generating database credentials..."
printf "currency_user"              > secrets/db_username
printf "$(openssl rand -hex 16)"   > secrets/db_password
printf "$(openssl rand -hex 16)"   > secrets/db_root_password
chmod 600 secrets/db_username secrets/db_password secrets/db_root_password

echo ""
echo "Done. Run: docker compose up -d"
