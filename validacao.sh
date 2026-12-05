#!/usr/bin/env bash
# Servidor de validação (Linux e macOS). No Windows, use o validacao.ps1. Passo a passo: docker/validacao/LEIA-ME.md
#
#   bash validacao.sh            sobe o sistema e mostra o link público e os logins
#   bash validacao.sh link       mostra de novo o link e os logins
#   bash validacao.sh parar      desliga (os dados ficam guardados)
#   bash validacao.sh atualizar  baixa a versão nova do sistema e sobe de novo (os dados ficam)
#   bash validacao.sh apagar     desliga e APAGA tudo (banco, senhas); a próxima subida começa do zero
set -euo pipefail
cd "$(dirname "$0")"

ENV_FILE=.env.validacao
COMPOSE=(docker compose --env-file "${ENV_FILE}" -f docker-compose.validacao.yml)

gen() { LC_ALL=C tr -dc 'A-Za-z0-9' </dev/urandom | head -c "$1"; }

# Senhas aleatórias, criadas uma vez e guardadas só neste computador.
if [ ! -f "${ENV_FILE}" ]; then
    {
        echo "# Senhas do servidor de validação. Não envie este arquivo para ninguém nem para o GitHub."
        echo "DB_PASS=$(gen 24)"
        echo "DB_ROOT_PASS=$(gen 24)"
        echo "ADMIN_PASS=$(gen 12)"
        echo "FISIO_PASS=$(gen 12)"
        echo "RECEPCAO_PASS=$(gen 12)"
        echo "VALIDACAO_PORT=8080"
    } > "${ENV_FILE}"
    chmod 600 "${ENV_FILE}"
fi

value() { grep "^$1=" "${ENV_FILE}" | cut -d= -f2-; }

show_link() {
    echo "Procurando o link público (pode levar até 1 minuto)..."
    local url=""

    for _ in $(seq 1 60); do
        # O link tem palavras separadas por hífen (o endereço da API, que aparece em mensagens de erro, não tem).
        url=$("${COMPOSE[@]}" logs tunnel 2>/dev/null | grep -oE 'https://[a-z0-9]+(-[a-z0-9]+)+\.trycloudflare\.com' | tail -1 || true)
        [ -n "${url}" ] && break
        sleep 2
    done

    echo
    echo "=============================================================="
    if [ -n "${url}" ]; then
        echo " Link para a fisioterapeuta:  ${url}"
        echo " Painel da clínica:           ${url}/index.php/login"
    else
        echo " O link ainda não apareceu. Rode de novo: bash validacao.sh link"
    fi
    echo " Neste computador:            http://localhost:$(value VALIDACAO_PORT)/index.php/login"
    echo
    echo " Logins (senhas criadas só para este servidor):"
    echo "   Fisioterapeuta  fisio          $(value FISIO_PASS)"
    echo "   Recepcionista   recepcao       $(value RECEPCAO_PASS)"
    echo "   Administrador   administrator  $(value ADMIN_PASS)"
    echo
    echo " Só dados FICTÍCIOS. O link muda quando o servidor reinicia."
    echo "=============================================================="
}

case "${1:-subir}" in
    subir)
        "${COMPOSE[@]}" up -d --build --wait
        show_link
        ;;
    link)
        show_link
        ;;
    parar)
        "${COMPOSE[@]}" stop
        ;;
    atualizar)
        git pull --ff-only
        "${COMPOSE[@]}" up -d --build --wait
        show_link
        ;;
    apagar)
        read -r -p "Apagar o banco e as senhas do servidor de validação? Digite SIM: " answer
        if [ "${answer}" = "SIM" ]; then
            "${COMPOSE[@]}" down -v
            rm -f "${ENV_FILE}"
        fi
        ;;
    *)
        echo "Uso: bash validacao.sh [subir|link|parar|atualizar|apagar]"
        exit 1
        ;;
esac
