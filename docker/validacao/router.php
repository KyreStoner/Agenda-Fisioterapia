<?php
/*
 * Roteador do servidor embutido do PHP no servidor de validação (docker-compose.validacao.yml).
 *
 * 1. O link público (túnel da Cloudflare) entrega a página em https, mas o pedido chega aqui em http na porta 8000.
 *    Sem avisar o sistema, ele montaria os links de CSS, JS e imagens em http e o navegador bloquearia.
 * 2. O servidor embutido do PHP não lê os .htaccess: sem este bloqueio, qualquer pessoa com o link conseguiria baixar
 *    arquivos internos (sessões, logs, configuração). Só ficam públicos o index.php e a pasta assets.
 *
 * Não use em produção: lá o servidor web (Apache ou Nginx) cuida disso.
 */

if (!empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
    $_SERVER['HTTP_HOST'] = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_HOST'])[0]);
}

$forwarded_https =
    strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ||
    str_contains($_SERVER['HTTP_CF_VISITOR'] ?? '', 'https');

if ($forwarded_https) {
    $_SERVER['HTTPS'] = 'on';
    $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
}

$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

$public =
    $path === '/' ||
    $path === '/index.php' ||
    str_starts_with($path, '/index.php/') ||
    (str_starts_with($path, '/assets/') && !str_contains($path, '..'));

if (!$public) {
    // Caminho sem arquivo (ex.: /booking): o sistema decide pelo index.php. Arquivo interno: não existe para fora.
    if (is_file(__DIR__ . '/../..' . $path) || is_dir(__DIR__ . '/../..' . $path)) {
        http_response_code(404);
        echo 'Not Found';

        return true;
    }

    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../../index.php';

    require __DIR__ . '/../../index.php';

    return true;
}

// index.php e arquivos de assets: comportamento normal do servidor embutido.
return false;
