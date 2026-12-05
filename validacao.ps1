# Servidor de validação (Windows, PowerShell). No Linux e no macOS, use o validacao.sh.
# Passo a passo: docker/validacao/LEIA-ME.md
#
#   .\validacao.ps1             sobe o sistema e mostra o link público e os logins
#   .\validacao.ps1 link        mostra de novo o link e os logins
#   .\validacao.ps1 parar       desliga (os dados ficam guardados)
#   .\validacao.ps1 atualizar   baixa a versão nova do sistema e sobe de novo (os dados ficam)
#   .\validacao.ps1 apagar      desliga e APAGA tudo (banco, senhas); a próxima subida começa do zero
#
# Se o Windows bloquear o script, rode antes (só nesta janela):
#   Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass

param([string]$Acao = 'subir')

$ErrorActionPreference = 'Stop'
Set-Location -Path $PSScriptRoot

$EnvFile = '.env.validacao'
$ComposeArgs = @('compose', '--env-file', $EnvFile, '-f', 'docker-compose.validacao.yml')

function New-Senha([int]$Tamanho) {
    $chars = [char[]]'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789'
    $bytes = New-Object byte[] $Tamanho
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    -join ($bytes | ForEach-Object { $chars[$_ % $chars.Length] })
}

# Senhas aleatórias, criadas uma vez e guardadas só neste computador.
if (-not (Test-Path $EnvFile)) {
    @(
        '# Senhas do servidor de validacao. Nao envie este arquivo para ninguem nem para o GitHub.'
        "DB_PASS=$(New-Senha 24)"
        "DB_ROOT_PASS=$(New-Senha 24)"
        "ADMIN_PASS=$(New-Senha 12)"
        "FISIO_PASS=$(New-Senha 12)"
        "RECEPCAO_PASS=$(New-Senha 12)"
        'VALIDACAO_PORT=8080'
    ) | Set-Content -Path $EnvFile -Encoding ascii
}

function Get-Valor([string]$Nome) {
    $linha = Get-Content $EnvFile | Where-Object { $_ -like "$Nome=*" } | Select-Object -First 1
    return $linha.Substring($Nome.Length + 1)
}

function Invoke-Compose([string[]]$Extra) {
    & docker @ComposeArgs @Extra
    if ($LASTEXITCODE -ne 0) { throw "O Docker devolveu erro ($LASTEXITCODE). Confira se o Docker Desktop está aberto." }
}

function Show-Link {
    # Avisos do Docker na saída de erro não podem interromper a busca do link (Windows PowerShell 5.1).
    $ErrorActionPreference = 'Continue'
    Write-Host 'Procurando o link público (pode levar até 1 minuto)...'
    $url = $null

    for ($i = 0; $i -lt 60 -and -not $url; $i++) {
        $logs = (& docker @ComposeArgs logs tunnel 2>&1) | Out-String
        # O link tem palavras separadas por hífen (o endereço da API, que aparece em mensagens de erro, não tem).
        $found = [regex]::Matches($logs, 'https://[a-z0-9]+(-[a-z0-9]+)+\.trycloudflare\.com')
        if ($found.Count -gt 0) { $url = $found[$found.Count - 1].Value } else { Start-Sleep -Seconds 2 }
    }

    Write-Host ''
    Write-Host '=============================================================='
    if ($url) {
        Write-Host " Link para a fisioterapeuta:  $url"
        Write-Host " Painel da clínica:           $url/index.php/login"
    } else {
        Write-Host ' O link ainda não apareceu. Rode de novo: .\validacao.ps1 link'
    }
    Write-Host " Neste computador:            http://localhost:$(Get-Valor 'VALIDACAO_PORT')/index.php/login"
    Write-Host ''
    Write-Host ' Logins (senhas criadas só para este servidor):'
    Write-Host "   Fisioterapeuta  fisio          $(Get-Valor 'FISIO_PASS')"
    Write-Host "   Recepcionista   recepcao       $(Get-Valor 'RECEPCAO_PASS')"
    Write-Host "   Administrador   administrator  $(Get-Valor 'ADMIN_PASS')"
    Write-Host ''
    Write-Host ' Só dados FICTÍCIOS. O link muda quando o servidor reinicia.'
    Write-Host '=============================================================='
}

switch ($Acao) {
    'subir' {
        Invoke-Compose @('up', '-d', '--build', '--wait')
        Show-Link
    }
    'link' { Show-Link }
    'parar' { Invoke-Compose @('stop') }
    'atualizar' {
        if (-not (Get-Command git -ErrorAction SilentlyContinue)) {
            throw 'Para atualizar é preciso o Git (ou baixe o ZIP novo do GitHub e rode .\validacao.ps1 na pasta nova).'
        }
        git pull --ff-only
        if ($LASTEXITCODE -ne 0) { throw 'O git pull falhou. Veja a mensagem acima.' }
        Invoke-Compose @('up', '-d', '--build', '--wait')
        Show-Link
    }
    'apagar' {
        $resposta = Read-Host 'Apagar o banco e as senhas do servidor de validação? Digite SIM'
        if ($resposta -ceq 'SIM') {
            Invoke-Compose @('down', '-v')
            Remove-Item $EnvFile
        }
    }
    default {
        Write-Host 'Uso: .\validacao.ps1 [subir|link|parar|atualizar|apagar]'
        exit 1
    }
}
