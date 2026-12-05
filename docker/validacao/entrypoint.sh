#!/usr/bin/env bash
# Sobe o sistema no servidor de validação (docker-compose.validacao.yml). Roda a cada início do contêiner:
#  1. escreve o config.php com os dados do .env.validacao;
#  2. espera o banco de dados;
#  3. na primeira vez: instala, carrega os dados FICTÍCIOS de demonstração e troca TODAS as senhas pelas do
#     .env.validacao (as senhas de demonstração são conhecidas e não podem ficar abertas na internet);
#  4. aplica as alterações novas do banco (migrações);
#  5. inicia o servidor na porta 8000, sem permissão de root.
set -euo pipefail
cd /app

export DB_HOST="${DB_HOST:-db}" DB_NAME="${DB_NAME:-agenda}" DB_USER="${DB_USER:-agenda}"
: "${DB_PASS:?Falta DB_PASS no .env.validacao}"
: "${ADMIN_PASS:?Falta ADMIN_PASS no .env.validacao}"
: "${FISIO_PASS:?Falta FISIO_PASS no .env.validacao}"
: "${RECEPCAO_PASS:?Falta RECEPCAO_PASS no .env.validacao}"
export DB_PASS FISIO_PASS RECEPCAO_PASS

# 1. config.php a partir do modelo, com os valores escapados pelo próprio PHP.
php -r '
    $values = [
        "BASE_URL" => getenv("PUBLIC_URL") ?: "http://localhost:8000",
        "LANGUAGE" => "portuguese-br",
        "DB_HOST" => getenv("DB_HOST"),
        "DB_NAME" => getenv("DB_NAME"),
        "DB_USERNAME" => getenv("DB_USER"),
        "DB_PASSWORD" => getenv("DB_PASS"),
    ];
    $config = file_get_contents("config-sample.php");
    foreach ($values as $name => $value) {
        $config = preg_replace("/const $name = .*;/", "const $name = " . var_export($value, true) . ";", $config, 1);
    }
    file_put_contents("config.php", $config);
'

# 2. Banco de dados.
echo "Esperando o banco de dados..."
for _ in $(seq 1 90); do
    mysqladmin ping -h"${DB_HOST}" -u"${DB_USER}" -p"${DB_PASS}" --silent >/dev/null 2>&1 && break
    sleep 2
done

mysql_cmd() { mysql --default-character-set=utf8mb4 -h"${DB_HOST}" -u"${DB_USER}" -p"${DB_PASS}" "${DB_NAME}" "$@"; }

mkdir -p storage/logs storage/sessions storage/cache storage/uploads storage/backups

# 3. Primeira vez: instala e carrega os dados fictícios.
if ! mysql_cmd -e "SELECT 1 FROM ea_settings LIMIT 1" >/dev/null 2>&1; then
    echo "Instalando o sistema (primeira vez)..."
    php index.php console install
    QUIET_LOGINS=1 bash .devcontainer/demo-data.sh

    admin_hash=$(php -r 'echo password_hash($argv[1], PASSWORD_BCRYPT, ["cost" => 12]);' "${ADMIN_PASS}")
    mysql_cmd -e "UPDATE ea_user_settings SET password = '${admin_hash}', salt = '' WHERE username = 'administrator';"
    echo "Instalado, com dados fictícios e as senhas do .env.validacao."
fi

# 4. Migrações (alterações do banco trazidas por uma versão nova do sistema).
php index.php console migrate

chown -R www-data:www-data storage

# 5. Servidor.
echo "Sistema no ar (porta 8000 do contêiner)."
exec setpriv --reuid=www-data --regid=www-data --clear-groups php -S 0.0.0.0:8000 docker/validacao/router.php
