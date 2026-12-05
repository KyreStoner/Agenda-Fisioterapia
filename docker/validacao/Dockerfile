# Servidor de validação: o sistema completo para rodar com o docker-compose.validacao.yml (veja LEIA-ME.md).
#
# Três etapas: compila JS e CSS (gulp), instala as bibliotecas PHP (composer) e monta a imagem final só com o PHP e o
# que o sistema precisa. Não precisa de Node, PHP nem Composer instalados no computador: só o Docker.

# 1) JS e CSS
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json gulpfile.js babel.config.json ./
RUN npm ci --no-audit --no-fund
COPY assets ./assets
RUN npx gulp compile

# 2) Bibliotecas PHP
FROM composer:2.8 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --ignore-platform-reqs

# 3) O sistema: Ubuntu 24.04 com o PHP 8.3 do próprio Ubuntu (o mesmo do ambiente do Codespaces).
FROM ubuntu:24.04

RUN apt-get update \
    && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends \
        php8.3-cli php8.3-mysql php8.3-gd php8.3-mbstring php8.3-curl php8.3-xml php8.3-intl php8.3-zip \
        mariadb-client ca-certificates tzdata \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY . .
# Se o código veio do Windows com quebra de linha CRLF, os scripts não rodariam no Linux.
RUN sed -i 's/\r$//' docker/validacao/entrypoint.sh .devcontainer/*.sh
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/assets ./assets

# Vários processos do servidor embutido do PHP atendendo ao mesmo tempo.
ENV PHP_CLI_SERVER_WORKERS=4

EXPOSE 8000

ENTRYPOINT ["bash", "docker/validacao/entrypoint.sh"]
