# Servidor de validação

Roda o sistema no seu computador, com banco de dados, dados **fictícios** e um **link público** (https) para a
fisioterapeuta testar pelo celular ou pelo computador dela. Não precisa instalar PHP, Node nem banco: só o Docker.

O que sobe (arquivo `docker-compose.validacao.yml`, na raiz do projeto):

- **app**: o sistema (imagem montada a partir do código, `docker/validacao/Dockerfile`);
- **db**: banco de dados MariaDB, com os dados guardados num volume do Docker;
- **tunnel**: túnel da Cloudflare, que cria o link `https://<palavras>.trycloudflare.com` sem conta, sem domínio e sem
  abrir portas no roteador.

## Antes de começar

- **Docker Desktop** instalado e **aberto** (o ícone da baleia precisa estar ativo).
- O computador precisa ficar **ligado e sem hibernar** enquanto ela testa.
- **Só dados fictícios.** O link é público e o seu computador não tem as proteções de um servidor de produção
  (backup, monitoramento). Pela LGPD, não cadastre pacientes reais neste servidor.

## 1. Baixar o código

No Windows, abra o **Windows PowerShell** comum (o que **não** tem "(x86)" no nome), sem "Executar como
administrador", e vá para a sua pasta pessoal antes de baixar. Não baixe dentro de `C:\Windows\system32` (a pasta em
que o PowerShell abre como administrador): ali o Windows desvia os arquivos e o `cd` não encontra a pasta baixada.

Com o Git (recomendado, porque depois é só rodar `atualizar`):

```
cd $HOME
git clone --branch claude/beautiful-carson-frxgwm https://github.com/KyreStoner/Agenda-Fisioterapia.git
cd Agenda-Fisioterapia
```

Sem o Git: no GitHub, abra o ramo `claude/beautiful-carson-frxgwm`, clique em **Code → Download ZIP** e extraia.

## 2. Subir o servidor

**Windows** (PowerShell, dentro da pasta do sistema):

```
Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass
.\validacao.ps1
```

**Linux ou macOS** (terminal, dentro da pasta do sistema):

```
bash validacao.sh
```

A primeira vez demora alguns minutos: baixa as imagens, monta o sistema, instala o banco e carrega os pacientes
fictícios. No fim aparece:

```
 Link para a fisioterapeuta:  https://exemplo-de-link.trycloudflare.com
 Painel da clínica:           https://exemplo-de-link.trycloudflare.com/index.php/login
 Neste computador:            http://localhost:8080/index.php/login

 Logins (senhas criadas só para este servidor):
   Fisioterapeuta  fisio          (senha aleatória)
   Recepcionista   recepcao       (senha aleatória)
   Administrador   administrator  (senha aleatória)
```

As senhas são criadas uma vez, aleatórias, e ficam no arquivo `.env.validacao` (só no seu computador; o Git ignora
esse arquivo). As senhas de demonstração conhecidas (`fisio1234` etc.) **não** são usadas aqui.

## 3. Mandar para a fisioterapeuta

- **Agendamento do paciente:** o link sozinho.
- **Painel (agenda e prontuário):** o link com `/index.php/login`, usuário `fisio` e a senha mostrada.
- Se puder, mande a senha por um canal diferente do link (por exemplo, o link por mensagem e a senha por ligação).

## Comandos

| Windows | Linux/macOS | O que faz |
| --- | --- | --- |
| `.\validacao.ps1` | `bash validacao.sh` | Sobe o servidor e mostra o link e os logins |
| `.\validacao.ps1 link` | `bash validacao.sh link` | Mostra de novo o link e os logins |
| `.\validacao.ps1 parar` | `bash validacao.sh parar` | Desliga (os dados ficam guardados) |
| `.\validacao.ps1 atualizar` | `bash validacao.sh atualizar` | Baixa a versão nova do sistema e sobe de novo (os dados ficam) |
| `.\validacao.ps1 apagar` | `bash validacao.sh apagar` | Apaga tudo (banco e senhas); a próxima subida começa do zero |

## O link muda

O link `trycloudflare.com` muda sempre que o túnel reinicia: quando o computador ou o Docker reinicia, ou quando você
sobe o servidor de novo. Rode `link` e mande o novo. Para ter um **link fixo** (ex.: `validacao.suaclinica.com.br`) é
preciso uma conta gratuita na Cloudflare e um domínio; dá para trocar o serviço `tunnel` por um túnel com nome.

## Limites deste servidor

- É para **validação**, não para uso real: servidor embutido do PHP, sem backup automático e sem e-mail configurado
  (os avisos por e-mail não saem).
- A hospedagem definitiva ainda vai ser decidida.

## Problemas comuns

- **Erro dizendo que não encontra o Docker:** abra o Docker Desktop e espere ele terminar de iniciar.
- **Porta 8080 ocupada:** troque `VALIDACAO_PORT=8080` no `.env.validacao` por outra (ex.: 8090) e suba de novo.
- **O link não aparece:** rode `link` de novo depois de 1 minuto. Para ver o que o túnel diz:
  `docker compose --env-file .env.validacao -f docker-compose.validacao.yml logs tunnel`.
- **Ver o que o sistema diz:** troque `tunnel` por `app` no comando acima.
- **Recomeçar do zero** (pacientes fictícios de novo, senhas novas): `apagar` e depois subir.
