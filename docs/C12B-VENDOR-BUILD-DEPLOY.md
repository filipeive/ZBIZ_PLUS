# C12-B — Deploy de `vendor/` e `public/build/`

Estado: implementado em `scripts/deploy/release_guard.py` (`--deploy-assets`, `--rollback-assets`) e
validado localmente contra um servidor falso. **Ainda não executado no servidor.**

## Problema

- `vendor/` e `public/build/` estão no `.gitignore`. O `--deploy` envia o commit exportado com
  `git archive`, por isso nunca os inclui.
- O servidor fica com o `vendor/` e o build da última instalação completa (`deploy.py --bundle`).
- Consequências:
  - Uma alteração do `composer.lock` aborta o deploy. Isto é correcto, mas antes não havia forma
    controlada de seguir.
  - Classes Tailwind novas nas views ficam sem estilo no servidor. As views do C12-B foram ajustadas
    para usar só classes que já existem no CSS publicado (commit `588b615`).
- O `--bundle` do `deploy.py` não serve:
  - extrai tudo por cima da aplicação;
  - mexe no `.env` e na base de dados;
  - não tem troca atómica nem reposição.

## Estratégia

| | vendor/ | public/build/ |
|---|---|---|
| Origem | `composer.lock` do commit exportado | `package-lock.json` do commit exportado |
| Geração | `composer install --no-dev --optimize-autoloader --no-scripts` | `npm ci` + `npm run build` |
| Sem rede (omissão) | Composer com `COMPOSER_DISABLE_NETWORK=1` sobre uma **cópia** do `vendor/` local | `npm ci --offline` (só a cache do npm) |
| Verificação local | pacotes instalados = `composer.lock` (sem dev); poda AdminLTE igual ao bundle | `manifest.json` e todos os ficheiros que refere; sem `public/hot` |
| Pacote | tar.gz + `.zbiz-manifest.json` (sha256 por ficheiro, ligações simbólicas relativas) + `composer.json/lock` | tar.gz + manifesto sha256 |
| Envio | SFTP para `storage/app/` (fora da raiz web); FTPS: nome aleatório, apagado logo a seguir | idem |
| Staging | `vendor.new-<id>`: sha256 do pacote, do manifesto e de **cada** ficheiro, sem ficheiros a mais | `build.new-<id>`: idem |
| Pré-activação | **Sonda**: a aplicação arranca contra `vendor.new-<id>` com caches próprios (`COMPOSER_VENDOR_DIR`, `APP_PACKAGES_CACHE`, `APP_SERVICES_CACHE`); todas as classes de `app/` e os controladores das rotas carregam; o framework vem do staging. O `platform_check` do Composer (PHP/extensões do servidor) corre aqui. | conflitos: um nome com hash que já existe com conteúdo diferente aborta antes de mover |
| Activação | `rename vendor → vendor.prev-<id>`; `rename vendor.new-<id> → vendor`; `packages.php`/`services.php` gerados pela sonda e `composer.json/lock` do commit instalados por rename atómico | assets novos acrescentados a `build/` (os antigos ficam, para páginas já abertas); `manifest.json` substituído **em último lugar** por rename atómico |
| Verificação final | saúde da aplicação (classes, rotas, migrações pendentes = 0) + HTTP (`/up`, `/login` com CSRF, `/dashboard` → login, API 401 JSON) | + cada asset do novo manifest servido por HTTP com o sha256 local |
| Reposição automática | qualquer falha depois da troca: `vendor → vendor.failed-<id>`, `vendor.prev-<id> → vendor`, caches e `composer.*` repostos com verificação sha256 | `manifest.json` anterior reposto (os assets antigos nunca foram apagados) |
| Reposição manual | `--rollback-assets <id>` | idem |

Os registos ficam em `zbiz_releases/<id>/` (0700, ficheiros 0600):
- manifestos;
- `*-stage.json`, `vendor-probe.json`, `vendor-swap.json`, `build-publish.json`;
- cópias anteriores de `packages.php`, `services.php`, `composer.json`, `composer.lock` e `manifest.json`.

Limites conhecidos:
- A troca do vendor são dois `rename` no mesmo sistema de ficheiros. Durante microssegundos um pedido
  pode não encontrar `vendor/autoload.php`.
- `vendor.prev-*` e `vendor.failed-*` ficam no servidor (cerca de 70 MiB cada) até limpeza manual.
- A sonda usa o código actualmente publicado. Se o commit novo depender de um pacote novo, a ordem é:
  1. `--deploy-assets --assets vendor` (o código antigo arranca com o vendor novo);
  2. `--deploy`.
  
  Se um pacote for **removido** e o código antigo ainda o usar, a sonda falha e nada é trocado. Nesse
  caso é preciso uma janela de manutenção.
- `--allow-network` descarrega pacotes do Packagist/npm e exige autorização explícita.

## Ordem de um deploy com dependências alteradas

1. `--plan --assets vendor --assets build`: estado remoto (PHP, disco, `composer.lock` igual ou
   diferente, manifest do build, `public/hot`, staging pendente).
2. `--deploy-assets --assets vendor [--assets build]`.
3. `--plan`, depois `--deploy [--migrate]` (com `--keep`/`--overlay` do dono, ver a memória de deploy).
4. Se falhar: `--rollback <id>` (ficheiros), `--rollback-assets <id>` (vendor/build).

## Validação feita (local, servidor falso)

- **Montagem:**
  - aplicação exportada do HEAD com o `vendor/` actual (com pacotes dev) e um build "antigo";
  - `php -S 127.0.0.1:8799`;
  - base MariaDB descartável;
  - o `release_guard.py` real com um módulo `deploy` falso (transporte local, `curl`).
- **Deploy vendor + build:**
  - 7780 ficheiros verificados;
  - sonda: Laravel 12.20.0, 250 classes, 416 rotas, 0 falhas;
  - troca feita; `phpunit` já não está no vendor;
  - manifest novo publicado; CSS antigo mantido;
  - saúde e HTTP OK.
- **`--rollback-assets`:** `installed.json`, `manifest.json`, `packages.php` e `composer.lock` voltam
  aos sha256 de antes.
- **Pacote adulterado:** abortado no staging, nada mudou.
- **Vendor partido** (pacote removido): a sonda falha com `ServiceProvider` em falta, o staging é
  descartado e o vendor em uso fica intacto.
- **Falha depois da troca** (HTTP simulado): reposição automática; todos os sha256 iguais aos de
  antes; saúde e HTTP OK.
- **`--self-test`:** manifesto, ligações simbólicas, adulteração, ficheiros a mais, ligação absoluta e
  build incompleto.
- **Não executado:**
  - `npm ci`, porque instala dependências e exige autorização. No teste usou-se o `public/build` local.
  - Nada contra o servidor real.
