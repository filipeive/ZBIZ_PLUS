# C11 — Correcção de vulnerabilidades e preparação para produção

**Ramo:** `feature/security-data-integrity` · **Base:** `1b84985` (auditoria C10)
Cada workstream tem um commit próprio, testes no grupo `c11-remediation` e a sua secção neste documento.
Nenhum valor secreto real aparece neste documento nem nos testes (todas as palavras-passe e tokens dos testes são fictícios).

---

## C11.1 — Credenciais iniciais do super admin (C10-F03, Crítico)

### Auditoria

| Ponto | Situação encontrada |
|---|---|
| `SuperAdminSeeder` | Palavra-passe por omissão no código. `updateOrCreate` repunha-a em cada `db:seed`, imprimia-a na consola e, em modo offline, ligava o super admin à primeira empresa. |
| `DatabaseSeeder` | Chamava o `SuperAdminSeeder`, por isso cada `db:seed --force` (guia de instalação, `zbiz:offline-setup`) criava ou repunha o super admin. |
| `OperationalMultiBranchSeeder` (README manda correr) | Cria um **super admin** de demonstração com palavra-passe conhecida, em qualquer ambiente. |
| `DemoUserSeeder` | Conta `admin` **sem empresa** (portanto com todas as permissões) e palavra-passe conhecida, em qualquer ambiente. |
| `FarmaciaMuzingaDemoSeeder` | Imprimia as credenciais de demonstração. |
| `zbiz:offline-setup` | O administrador local recebia uma palavra-passe por omissão quando faltava `--admin-password`. |
| `zbiz:new-tenant` | Palavra-passe por omissão quando a pergunta ficava vazia; mínimo de 6 caracteres. |
| `install-windows.bat` | Imprimia as credenciais por omissão da empresa e do super admin no fim da instalação. |
| README / `INSTRUCOES_DE_INSTALACAO_E_USO.md` | Publicam credenciais de demonstração e mandam correr `db:seed --force`. **São ficheiros preservados: não foram alterados.** A correcção torna essas credenciais inúteis para o super admin (o seeder já não o cria). A remoção do texto requer autorização própria. |
| Recuperação de acesso | Não existia mecanismo: a "recuperação" era voltar a correr o seeder, que repunha a palavra-passe pública. |

### Correcção

- **`App\Support\Auth\PrivilegedPasswordPolicy`:**
  - mínimo de 12 caracteres, com maiúsculas, minúsculas, números e símbolos, sem espaços;
  - recusa fragmentos previsíveis (`password`, `senha`, `zbiz`, `123456`, …) e o nome do email;
  - as mensagens nunca repetem a palavra-passe.
- **`App\Services\Auth\SuperAdminProvisioner`:**
  - `create()` nunca altera uma conta existente, cria o super admin sem empresa e regista `super_admin_created` em `user_activities`;
  - `resetPassword()` define a nova palavra-passe, renova o `remember_token`, apaga os tokens Sanctum e as sessões em BD, e regista `super_admin_password_reset`;
  - nenhum dos dois guarda a palavra-passe.
- **Comandos novos:**
  - `zbiz:super-admin:create` (`--email`, `--name`, `--phone`, `--password-stdin`; ou `SUPERADMIN_EMAIL`/`SUPERADMIN_PASSWORD`; ou pergunta oculta com confirmação);
  - `zbiz:super-admin:reset-password --email=… [--password-stdin]` (pede confirmação no modo interactivo).
  - Nenhum aceita a palavra-passe como argumento, porque ficaria no histórico da shell e na lista de processos.
  - Sem palavra-passe, ou com uma fraca, terminam com código 1 sem criar nem alterar nada.
- **`SuperAdminSeeder`:**
  - se já existe um super admin, não faz nada;
  - se não existe, cria-o só com `SUPERADMIN_EMAIL` e `SUPERADMIN_PASSWORD` explícitos e robustos, e falha caso contrário;
  - nunca imprime a palavra-passe.
- **`DatabaseSeeder`:** já não chama o `SuperAdminSeeder`. Avisa quando não existe nenhum super admin.
- **`App\Support\Seeding\DemoSeedGuard`:**
  - os seeders de demonstração só correm em `local`/`testing`, ou com `ZBIZ_ALLOW_DEMO_SEEDERS=true` (servidor de demonstração);
  - o super admin de demonstração só é criado em `local`/`testing`;
  - as credenciais de demonstração deixaram de ser impressas.
- **`zbiz:offline-setup`:** a palavra-passe do administrador local vem de `--admin-password` (validada) ou de uma pergunta oculta. Sem ela, a empresa e o administrador não são criados e a licença não é activada (código 1). As instalações offline deixam de receber um super admin.
- **`zbiz:new-tenant`:** sem palavra-passe por omissão; validada pela mesma política; nunca impressa.
- **`install-windows.bat`:** deixou de imprimir as credenciais. Os instaladores correm `zbiz:offline-setup` de forma interactiva, por isso a pergunta oculta aparece quando se fornece uma licença.

### Impacto nos processos de instalação

| Processo | Antes | Depois |
|---|---|---|
| Instalação cloud nova (`migrate` + `db:seed --force`) | Super admin com palavra-passe pública | Sem super admin. É preciso correr `php artisan zbiz:super-admin:create` (o `db:seed` avisa). |
| Novo `db:seed` num servidor existente | Repunha a palavra-passe pública | Não altera nenhum utilizador existente |
| Instalação offline com licença | Admin local e super admin com palavras-passe públicas | Admin local com a palavra-passe pedida durante a instalação; sem super admin |
| Instalação offline sem licença | Super admin com palavra-passe pública | Nenhuma conta; a licença é activada depois em `/license/activate` |
| Automatização sem terminal | `--admin-password` opcional | `--admin-password` com uma palavra-passe forte, ou `SUPERADMIN_*` para o super admin; ou `--password-stdin` |
| Seeders de demonstração em produção | Corriam | Bloqueados (excepto com `ZBIZ_ALLOW_DEMO_SEEDERS=true`, e mesmo assim sem super admin) |

### Procedimentos

**Instalação inicial (servidor):**
```bash
php artisan migrate --force
php artisan db:seed --force                      # planos, papéis, CMS — não cria utilizadores
php artisan zbiz:super-admin:create --email=owner@exemplo-ficticio.test --name="Owner"
#   (pede a palavra-passe de forma oculta, duas vezes)
# Automatização: printf '%s' "$SEGREDO_DO_COFRE" | php artisan zbiz:super-admin:create --email=… --password-stdin
```

**Recuperação de acesso:**
```bash
php artisan zbiz:super-admin:reset-password --email=owner@exemplo-ficticio.test
#   pede confirmação e a nova palavra-passe; revoga tokens, sessões e "lembrar-me" dessa conta
```

**Verificar se um super admin existente usa a antiga palavra-passe pública** (sem a mostrar): está descrito na secção de validação no ambiente hospedado.

### Testes (`tests/Feature/Security/C11SuperAdminProvisioningTest.php`, 18)

Cobrem os seguintes cenários:
- primeira instalação;
- segundo `db:seed`;
- utilizador já existente;
- palavra-passe ausente, fraca ou que não coincide;
- criação por seeder e por comando;
- recuperação com revogação;
- email que não é de super admin;
- seeders de demonstração em produção;
- servidor de demonstração;
- `offline-setup` sem palavra-passe, com uma fraca e com uma forte;
- `new-tenant` sem palavra-passe, com uma fraca e com uma forte;
- a palavra-passe nunca aparece na saída, na auditoria nem nos logs.

O teste C10-F03 foi invertido. SQLite: suite completa com 520 aprovados e 3 ignorados. MariaDB 10.11.14: ficheiros C11.1 e C10 com 29/29.

---

## C11.2 — Política central de definições sensíveis (C10-F01, Alto)

### Auditoria

| Caminho de escrita | Situação |
|---|---|
| `POST /admin/settings` → `AdminController::saveSettings` (ficheiro preservado) | Grava **qualquer chave** de `$request->all()` com `Setting::updateOrCreate`. Não há consumidor na interface (nenhuma vista ou JS chama esta rota). |
| `POST /settings` → `AdminController::updateSettings` (preservado) | Grava só campos nomeados, mais `role_permissions` (C11.3). |
| `ProtectIntegrationSettings` (C9.2) | Lista negra de 2 chaves exactas. As variantes passavam e, em MySQL/MariaDB, a colação `utf8mb4_unicode_ci` (insensível a maiúsculas e acentos, PAD SPACE, caracteres ignoráveis) fazia-as coincidir com a linha canónica. |
| `SyncSettingsController` (dedicado, `manage_integrations`) | Caminho legítimo. |
| `LicenseService::activateForTenant` | Escreve `cloud_sync_url`/`cloud_sync_token` a partir de uma licença verificada (legítimo). |
| `DocumentTemplateController` | Só `rent_contract` em `tenants.settings`. |
| Escritas por query builder (`Setting::where()->update()`) | Não existem em `app/` (só a remoção de `logo_path` no `AdminController`). Não passam pelos eventos do modelo; ficam registadas como limite conhecido. |

### Correcção

- **`App\Support\Settings\SensitiveSettings`, a política central:**
  - `fold()` normaliza os nomes: largura total, caracteres invisíveis (`\p{Cf}`, `\p{Cc}`), marcas combinatórias, acentos (`Str::ascii`, sem depender de `intl`), minúsculas e separadores;
  - chaves de integração (`cloud_sync_token`, `cloud_sync_url`), chaves privilegiadas (`role_permissions`) e chaves com aspecto de segredo (`*_token`, `*_secret`, `*_password`, `api_key`, …);
  - nomes canónicos `^[a-z][a-z0-9_]{0,63}$`.
- **Guarda de persistência nos modelos** (`Setting::saving/deleting`, `Tenant::saving` para o JSON `settings`). Durante um pedido HTTP (marcado pelo middleware global `TrackSensitiveSettingsContext`):
  - uma chave sensível só é gravada ou apagada dentro de `SensitiveSettings::allowWrites()`;
  - os nomes não canónicos são recusados;
  - as variantes não canónicas de chaves sensíveis nunca são gravadas, em nenhum contexto.

  Isto cobre também o caso em que a colação encontra a linha canónica: a chave da linha é canónica, mas o valor muda fora do caminho autorizado. A recusa responde HTTP 403 (`SensitiveSettingWriteException`).
- **`ProtectIntegrationSettings`** (formulários gerais):
  - remove chaves sensíveis e as suas variantes do corpo, da query e do JSON;
  - recusa (422) nomes não canónicos;
  - no modo `kv` (`POST /admin/settings`) bloqueia também `role_permissions` e valores não escalares (payloads aninhados);
  - regista `sensitive_setting_write_blocked` com os nomes normalizados, **nunca valores**.
- **Caminhos autorizados** envolvidos em `allowWrites`: `SyncSettingsController` (rota com `manage_integrations`, que audita `integration_settings_updated`) e `LicenseService`.
- **`SecretSettings::redact`:** remove também variantes e chaves com aspecto de segredo.
- Os formulários gerais deixaram de gravar segredos **para qualquer perfil**, incluindo admin e super admin. O único caminho é o endpoint dedicado.

### Testes (`C11SensitiveSettingsPolicyTest`, 36 com o dataset)

Cobrem:
- 13 variantes do token e do URL, em JSON, formulário e query string;
- admin e super admin no endpoint genérico;
- payloads aninhados e valores não escalares;
- chaves privilegiadas e com aspecto de segredo;
- definições não sensíveis continuam a funcionar;
- auditoria sem valores;
- o endpoint dedicado continua a ser o caminho autorizado;
- o guarda responde 403 em rotas arbitrárias;
- semântica dentro e fora do HTTP;
- redacção.

Os 3 testes C10-F01 foram invertidos. MariaDB 10.11.14: 53/53 (C11.2 + C10 + `SecretSettingsExposureTest`). SQLite: 557 aprovados, 3 ignorados.

---

## C11.3 — Protecção da gestão de permissões (C10-F02, Alto)

### Auditoria

| # | Caminho | Problema | Estado anterior |
|---|---|---|---|
| 1 | `POST /settings` (`AdminController::updateSettings`) | `role_permissions` gravado em bloco por quem tem `manage_settings`. O gerente podia conceder a si próprio `manage_integrations` (F02) ou qualquer permissão privilegiada | Vulnerável |
| 2 | `POST /settings` | Sem validação de formato, de permissões conhecidas nem de papéis existentes | Vulnerável |
| 3 | Qualquer outra rota HTTP que grave `tenants.settings` | Nenhuma protecção ao nível do modelo para `role_permissions` | Vulnerável |
| 4 | Web `POST/PUT /users` | Quem tem `manage_users` podia atribuir os papéis `admin` e `super_admin`, mudar o próprio papel, e editar, desactivar, repor a palavra-passe ou eliminar um admin | Vulnerável |
| 5 | API `/api/v1/users` | O grupo exigia `manage_settings` (não `manage_users`). `role_id` só era validado com `exists:roles,id`, o que permitia criar `super_admin` pela API. `branch_id` não estava restringido ao tenant | Vulnerável (escalada para `super_admin`) |
| 6 | API `/api/v1/users/{id}` | Sem verificação de hierarquia sobre o alvo | Vulnerável |

### Correcção

**`App\Support\Auth\PermissionDelegation` (política central)**
- **Permissões privilegiadas:** `manage_integrations`, `manage_settings`, `backup_system`, `view_logs`, `manage_users`, `create_users`, `edit_users`, `delete_users`, `activate_users`.
- **Papéis não configuráveis pela matriz:** `admin` e `super_admin`.
- **Delegadores plenos:** super admin e admin do tenant.
- **Outros perfis:** só podem delegar permissões **não privilegiadas que já possuem**, e nunca podem alterar o seu próprio papel.
- **Comparação por mapas efectivos:** a comparação é feita entre o mapa efectivo antes e depois, incluindo defaults e herança `_known`. Assim, omitir um papel no payload (o que o reverte para os defaults) também conta como alteração.
- **Validação do payload:** tem de ser um array de arrays; só são aceites permissões conhecidas e papéis existentes (na BD ou na configuração).
- **Atribuição de papéis (`canAssignRole`):**
  - `super_admin` nunca é atribuível a terceiros;
  - o papel `admin` só é atribuível por um admin;
  - os restantes perfis só atribuem papéis cujas permissões efectivas sejam todas não privilegiadas e já detidas por si.
- **Gestão de alvos (`canManageUser`):** um super admin só é gerido pelo próprio nível; um admin só é gerido por admins.

**Aplicação da política**
- **Middleware `role.delegation`** (`EnforceRolePermissionDelegation`) em `POST /settings`:
  - recusa as violações: 403 em JSON, ou redirecção com erro `role_permissions`;
  - audita `privilege_escalation_blocked`;
  - quando a matriz efectiva muda, audita `role_permissions_updated` com o diff (só nomes de papéis e de permissões).
  - O `AdminController` continua **preservado e inalterado**: a política é imposta à sua volta.
- **Guarda no modelo `Tenant`:** dentro de um pedido HTTP, qualquer alteração a `role_permissions` fora do âmbito autorizado do middleware lança `SensitiveSettingWriteException` (403). Isto fecha caminhos alternativos. Consola, seeders e migrações não são afectados.
- **Web `UserController`:**
  - `ensureCanManage` em `edit`, `update`, `destroy`, `toggleStatus`, `resetPassword` e nas palavras-passe temporárias;
  - `role_id` restringido a `assignableRoleIds` (mantém-se o papel actual do alvo);
  - mudar o próprio papel é recusado, excepto ao super admin.
- **API `Api\V1\UserController`:**
  - as mesmas regras: 404 para outro tenant, 403 para um alvo hierarquicamente superior, 422 para um papel não atribuível, para o próprio papel ou para uma filial de outro tenant;
  - `per_page` limitado a 1–100.

**Alteração de contrato da API:** o grupo `/api/v1/users` passa a exigir **`manage_users`** em vez de `manage_settings`.
- Os clientes que usavam um gerente com `manage_settings` para gerir utilizadores recebem 403.
- Admin e super admin não são afectados.
- Nenhum consumidor no repositório (web, desktop, mobile) dependia de `manage_settings` neste grupo.

### Matriz de delegação

| Actor | Alterar a matriz de outros papéis | Conceder permissão privilegiada | Alterar o próprio papel | Atribuir `admin` | Atribuir `super_admin` | Gerir um utilizador admin |
|---|---|---|---|---|---|---|
| Super admin | Sim | Sim | n/a | Sim | Sim (provisionamento por CLI recomendado) | Sim |
| Admin do tenant | Sim | Sim | Não (papel não configurável) | Sim | **Não** | Sim |
| Gerente com `manage_settings` | Só permissões não privilegiadas que já possui | **Não** | **Não** | **Não** | **Não** | **Não** |
| Gerente com `manage_users` | — | — | **Não** | **Não** | **Não** | **Não** |
| Caixa ou utilizador normal | Sem acesso (403) | Não | Não | Não | Não | Não |

A matriz legítima mantém-se. Um admin continua a configurar livremente os papéis `manager`, `cashier`, `stock_manager` e `staff`. O formulário completo de definições continua a funcionar para o gerente quando a matriz não muda (`RouteSecurityAndPermissionsTest` 16/16).

### Testes (`tests/Feature/Security/C11PermissionDelegationTest.php`, 17)

**Matriz de permissões**
- o gerente não consegue conceder privilégios a si próprio nem a outro papel;
- o gerente não consegue delegar o que não possui, nem alterar o próprio papel;
- o gerente consegue delegar uma permissão não privilegiada que possui, com auditoria;
- definições gerais com a matriz inalterada continuam a funcionar;
- o admin consegue delegar permissões privilegiadas;
- payloads malformados (permissão desconhecida, papel desconhecido, não array, `admin`) são recusados sem gravar nada;
- o caixa recebe 403;
- uma rota HTTP arbitrária que tente gravar `role_permissions` recebe 403.

**Gestão de utilizadores (web)**
- o gerente não cria `admin` nem `super_admin`;
- o gerente não se promove;
- o gerente não edita, desactiva, repõe a palavra-passe nem elimina o admin;
- o gerente continua a editar um caixa;
- o admin não atribui `super_admin` nem muda o próprio papel.

**API**
- `manage_settings` sem `manage_users` recebe 403;
- `super_admin` e `admin` recebem 422;
- filial de outro tenant recebe 422;
- alteração do próprio papel recebe 422;
- um alvo admin recebe 403 (incluindo a reposição de palavra-passe);
- um utilizador de outro tenant recebe 404;
- a criação de um caixa recebe 201;
- o admin não cria `super_admin` (422).

O teste C10-F02 foi invertido (`test_c10_f02_manage_settings_cannot_self_grant_manage_integrations`).

**Resultados**
- SQLite: 574 aprovados, 3 ignorados.
- MariaDB 10.11.14: 96/96 (C11.1 a C11.3, C10 de definições, `RouteSecurityAndPermissionsTest`), com ligação efectiva verificada pela sonda.

**Observação, fora do âmbito:** as palavras-passe temporárias do `UserController` usam `str_shuffle`, que não é um gerador criptograficamente seguro. Fica registado para o C11.6.

---

## C11.4 — Chave de licença no perfil e autenticação de ingest (C10-F09, Alto)

### Auditoria

| # | Superfície | Achado | Estado anterior |
|---|---|---|---|
| 1 | `/profile` (`profile/edit.blade.php`) | Serial completo (`key_code`) visível a qualquer utilizador do tenant, incluindo o caixa | Vulnerável (F09) |
| 2 | `/settings`, `/api/admin/settings` | Só o sufixo (`activeLicenseSuffix`). `activeLicenseKey` é forçado a `null` | OK desde o C9.2 |
| 3 | Serialização do modelo `LicenseKey` | Sem `$hidden`. Qualquer `toArray`/`toJson` de um tenant com a relação carregada expunha `key_code`, `key_hash`, `signature` e `payload` | Latente |
| 4 | Consola do dono (`/owner/tenants*`, certificados) | Serial completo, mas a rota tem o middleware `owner` (só super admin, bloqueada em modo suporte). Uso legítimo: entregar a licença ao cliente | Aceite (plataforma) |
| 5 | `POST /api/sync/ingest` e `POST /api/sync/backup-upload` | O serial autentica se o estado for `active`/`issued`, **sem verificar `expires_at`**. Um serial expirado continua a dar acesso de escrita à nuvem do tenant (C8-05/R9) | Vulnerável |
| 6 | `/profile/show`, `/profile/stats`, `/profile/performance` | As vistas não existem (HTTP 500). Não expõem a chave | Pré-existente, vai para a secção 6 |
| 7 | `LicenseAuditLog.key_code` (C8-06/07) | Serial em claro no log de auditoria, legível só na consola do dono | Aberto, entra na preparação do licenciamento (secção 7) |

### Correcção

- **Perfil:** mostra o serial mascarado (`••••-••••-••••-XXXX`), o estado (activa, expirada, revogada ou suspensa) e a validade. O serial completo deixa de chegar ao browser do tenant.
- **`LicenseKey`:**
  - `$hidden = ['key_code', 'key_hash', 'signature', 'payload']`;
  - novo método `maskedKeyCode()`.
  - Os ecrãs do dono e os serviços continuam a ler os atributos explicitamente. Nenhum consumidor dependia da serialização (verificado: `LicenseService` lê a resposta HTTP de `verify-license`, não o modelo).
- **Ingest e upload de backup:** o serial só autentica quando `LicenseKey::isUsable()` é verdadeiro (estado `active`/`issued` **e** não expirado).
  - Serial desconhecido ou ausente: **401**, como antes.
  - Serial conhecido mas revogado, suspenso ou expirado: **403** com `code: license_not_usable`. Nada é gravado e os registos ficam pendentes na instalação local.
  - O token mestre não é afectado.

**Compatibilidade**
- As instalações com licença válida não mudam de comportamento.
- As instalações com licença expirada deixam de sincronizar até à renovação. Os dados ficam retidos localmente, não se perdem.
- Nenhuma licença real foi alterada ou invalidada: a regra só se aplica no momento da autenticação.

### Separação serial/credencial de ingest: preparação, sem execução

Hoje **não existe** na nuvem uma credencial de ingest separada por tenant. Só são aceites o token mestre da infraestrutura e o serial. Por isso, o serial continua a autenticar o ingest, agora limitado a licenças utilizáveis. Proposta de transição, para executar numa fase própria com aprovação:

1. **Migração aditiva:** tabela `sync_credentials` com `id`, `tenant_id`, `kid` (identificador público), `secret_hash` (SHA-256 ou HMAC com pepper), `license_key_id` nullable, `created_at`, `last_used_at`, `revoked_at` e `expires_at`. Nenhuma coluna existente é alterada.
2. **Emissão:** `verify-license` passa a devolver `sync_config.sync_token = "<kid>.<segredo>"`. O segredo aparece **uma única vez** e só é guardado como hash. O cliente guarda-o em `cloud_sync_token`, que já é cifrado e protegido pelo C9/C11.2.
3. **Aceitação dupla (transição):** o ingest aceita `kid.segredo`. Durante uma janela configurável (`SYNC_ACCEPT_LICENSE_SERIAL=true`) continua a aceitar o serial utilizável e regista `legacy_serial_auth`.
4. **Fim da transição:** quando a telemetria mostrar 0 usos do serial, a janela fecha. A revogação de uma licença revoga as credenciais associadas.
5. **Testes previstos:** migração e rollback em SQLite e MariaDB 10.11, a preparar para MySQL 5.7.44; aceitação dupla; revogação; rotação de `kid`.

Nenhuma credencial real foi rodada nesta fase.

### Testes (`tests/Feature/Security/C11LicenseKeyExposureTest.php`, 11 com os datasets)

- `/profile` para caixa, gerente e admin: sem serial completo, com sufixo e estado;
- licença expirada mostra "expirada";
- `/settings` e `/api/admin/settings` sem o serial;
- a serialização do modelo e do tenant com as relações carregadas não inclui o serial, o hash nem a assinatura;
- a consola do dono mantém o serial para o super admin e recusa o admin do tenant (403);
- uma licença expirada, revogada ou suspensa recebe 403 no ingest e no upload de backup, sem ficheiro gravado;
- uma licença utilizável continua a autenticar; um serial desconhecido ou ausente recebe 401.

**Testes de caracterização invertidos:**
- `test_c10_f09_profile_masks_license_key_and_expired_key_cannot_ingest`;
- `test_c8_05_ingest_rejects_expired_license_key_code`.

**Resultados**
- SQLite: 585 aprovados, 3 ignorados.
- MariaDB 10.11.14: 44/44 (C11.4, C10 de definições, C8 de credenciais, C10 de sync HTTP).

**Observação:** em `ProfileController::update`, um admin pode alterar o próprio papel. Isto só lhe permite descer de nível, porque a regra de validação exclui `super_admin`. Não é uma elevação de privilégios. Fica registado como incoerência com a regra do C11.3 ("sem alteração do próprio papel") para decisão posterior.

---

## C11.5 — Isolamento dos logs (C10-F10, Alto)

### Auditoria

| # | Rota | Antes | Problema |
|---|---|---|---|
| 1 | `GET /admin/logs` | `permissions:view_logs` → `AdminController::getLogs` | Lia as últimas 100 linhas do `storage/logs/laravel.log` **global**. Todo o admin de tenant tem `view_logs` (via `isAdmin()`), por isso o admin da empresa A via erros, NUITs e e-mails da empresa B. O ficheiro inteiro era carregado em memória com `file()`. A mensagem de erro do servidor era incluída na resposta |
| 2 | `DELETE /admin/logs/clear` | `permissions:view_logs` → `AdminController::clearLogs` | Truncava o log global: o admin de um tenant apagava as evidências da plataforma inteira. Sem auditoria |
| 3 | `GET /admin/logs/export` | → `AdminController::exportLogs` | O método não existe (uma das 18 rotas da secção 6) |
| 4 | Log do tenant | `/users/activity` (`manage_users`) | Já filtrado por `tenant_id`. O super admin global vê tudo e o super admin em modo suporte vê só o tenant suportado. Sem problemas |
| 5 | Consumidores | Nenhuma vista, JS, desktop ou mobile chama `/admin/logs*` | Mudar a autorização não parte nenhuma interface |

### Correcção

- **Novo `App\Http\Controllers\Platform\PlatformLogController`:**
  - **`index`:** lê só o fim do ficheiro (2 MiB);
    - `lines` de 1 a 1000 (100 por omissão);
    - pesquisa `q` (até 100 caracteres, sem distinguir maiúsculas);
    - a auditoria regista o número de linhas e o **tamanho** do termo, nunca o termo.
  - **`export`:** download `laravel-AAAAMMDD-HHMMSS.log` com `Cache-Control: no-store`, auditado.
  - **`clear`:** **arquiva** o ficheiro como `laravel-archived-<data>-<aleatório>.log` e recria o `laravel.log` vazio. Nada é apagado, o histórico é preservado e a operação é auditada. Um log vazio não gera arquivo.
  - Todas as operações são auditadas em `user_activities` com `tenant_id = null` (`platform_log_viewed`, `platform_log_exported`, `platform_log_archived`), sem conteúdo do log.
- **Rotas `/admin/logs*`:** os URIs mantêm-se, mas agora usam o middleware **`owner`** (só super admin; recusado em modo suporte, porque o log global contém outros tenants). A rota de exportação passa a funcionar.
- O **`AdminController` foi preservado** sem alterações. `getLogs` e `clearLogs` ficam sem rotas (código morto). Proposta para uma fase autorizada: remover esses métodos.
- **Separação:**
  - log da plataforma: `laravel.log` + `/admin/logs*`, só para a plataforma;
  - log do tenant: `user_activities` via `/users/activity`, filtrado por tenant.
  - A permissão `view_logs` mantém-se na matriz, mas deixa de dar acesso ao log global. Proposta: usá-la no futuro para uma vista de auditoria do tenant só de leitura, sem alterar agora a matriz.

### Testes (`tests/Feature/Security/C11PlatformLogsTest.php`, 7)

Usam um `storage_path` temporário: o log real do projecto não é lido, limpo nem arquivado pelos testes.
- Admin A, gerente com `view_logs` explícito, caixa e admin B recebem 403 em ver, pesquisar, exportar e limpar; o ficheiro fica intacto.
- O super admin em modo suporte recebe 403, com controlo de que a sessão de suporte é válida.
- Um convidado é redireccionado.
- O dono da plataforma consegue ver, pesquisar e limitar (422 acima de 1000); a auditoria não inclui o termo.
- A exportação funciona e é auditada.
- `clear` arquiva e preserva o conteúdo; uma segunda chamada não arquiva.
- O registo de actividade continua isolado entre A e B; o caixa é recusado.

O teste C10-F10 foi invertido (`test_c10_f10_tenant_admin_cannot_read_or_clear_platform_wide_log`).

**Resultados**
- SQLite: 592 aprovados, 3 ignorados.
- MariaDB 10.11.14: 33/33 (C11.5, C10 de autenticação, `OwnerConsoleSupportModeTest`).

**Nota operacional:** a suíte de testes (incluindo testes anteriores ao C11) acrescenta linhas `testing.*` ao `storage/logs/laravel.log` de desenvolvimento, porque o canal `single` é resolvido no arranque. Só acrescenta, nunca trunca. Proposta: em `phpunit.xml`, `LOG_CHANNEL=null` ou um caminho temporário, numa fase autorizada.

---

## C11.6 — Ciclo de vida dos tokens Sanctum (C10-E2/R7)

### Auditoria

| # | Ponto | Antes |
|---|---|---|
| 1 | `config/sanctum.php` | `expiration => null`; `createToken` sem `expires_at`: tokens eternos |
| 2 | Mudança de palavra-passe (API, perfil web, recuperação por e-mail, reposição pelo admin) | Nenhum token revogado (C8-12, C10-E2b) |
| 3 | Desactivação da conta | Tokens continuam válidos. Rotas com permissão davam **500** (`CheckPermissions` chamava `Auth::logout()` no `RequestGuard`); `/auth/user` e `/dashboard/counters` continuavam acessíveis (C10-E2c) |
| 4 | `POST /api/v1/auth/logout` | Com autenticação por sessão (Sanctum stateful) o `TransientToken` não tem `delete()`, o que dá 500 |
| 5 | Revogação individual ou administrativa | Inexistente |
| 6 | `UserController::generateSecurePassword` | `str_shuffle` (gerador não criptográfico) na escolha de caracteres e na baralhação |

### Correcção

- **`App\Support\Auth\ApiTokenPolicy`**, registada com `Sanctum::authenticateAccessTokensUsing`:
  - **tokens novos** (login): `expires_at = agora + SANCTUM_TOKEN_TTL_MINUTES` (43200, 30 dias). A resposta de login ganha o campo `expires_at` (alteração aditiva);
  - **inactividade:** todo o token com `last_used_at` (ou `created_at`) mais antigo que `SANCTUM_TOKEN_IDLE_MINUTES` (43200) é recusado;
  - **tokens antigos** (sem `expires_at`) continuam aceites. Não há logout em massa no deploy. Ficam sujeitos à inactividade e, se `SANCTUM_LEGACY_TOKENS_VALID_UNTIL` estiver definido (data ISO), deixam de valer a partir dessa data;
  - **conta activa:** o token de uma conta com `is_active = false` nunca autentica, mesmo que não tenha sido revogado. A resposta é 401 em todas as rotas `auth:sanctum`.
  - `sanctum.expiration` global continua `null`. Se fosse definida, invalidaria de uma vez todos os tokens antigos pelo `created_at`.
- **Revogação automática** no modelo `User` (evento `updated`), que cobre todos os caminhos:
  - desactivação: revoga **todos** os tokens;
  - mudança ou reposição de palavra-passe: revoga todos. A excepção é o próprio utilizador a mudar a palavra-passe pela API: o token do pedido mantém-se e os restantes dispositivos são terminados.
  - Auditoria `api_tokens_revoked` com o número de tokens e o motivo.
- **`CheckPermissions`** (conta inactiva):
  - revoga o token actual;
  - faz logout só em guards com estado;
  - responde 401 em JSON na API e redirige para o login na web. Deixa de haver 500.
- **API:**
  - `POST /auth/logout`: revoga só o token actual, ou termina a sessão quando a autenticação é stateful.
  - `GET /auth/tokens`: lista os tokens da própria conta (id, nome, datas, `current`), **sem o valor do token**.
  - `DELETE /auth/tokens/{id}`: revoga um token próprio; um token de outra conta dá 404.
  - `POST /users/{user}/revoke-tokens` (`manage_users`): revogação administrativa com as regras de hierarquia do C11.3 (403 para alvo superior, 404 para outro tenant).
- **Web:** `POST /users/{user}/revoke-tokens` com `ensureCanManage`.
- **Palavras-passe temporárias:** só `random_int`, com baralhação Fisher–Yates sobre `random_int`.

**Compatibilidade**
- Os clientes da API têm de tratar o 401 voltando a pedir o login. Nenhum cliente no repositório usa tokens da API: o desktop carrega a interface web e o mobile só tem o script de build.
- Os utilizadores da API terão de voltar a autenticar-se ao fim de 30 dias (configurável) ou após 30 dias sem uso.
- Os tokens existentes continuam a funcionar até ficarem inactivos ou até à data de corte, se for definida.
- Não há migração: a coluna `personal_access_tokens.expires_at` já existe (Sanctum 4.3.3).

### Achado pré-existente (não corrigido nesta fase)

**`POST /users/{user}/reset-password` (web) responde sempre 500.**
- **Causa:** o modelo `TemporaryPassword` escreve `token`, `password_hash` e `used_at`, mas a tabela `temporary_passwords` (migração `0001_01_01_000003`) tem `password` (NOT NULL) e não tem nenhuma dessas colunas.
- O erro é apanhado no controlador e devolvido como 500 genérico.
- **Afecta** a reposição de palavra-passe pelo admin na web, a vista de palavras-passe temporárias e a invalidação.
- **Proposta:** migração **aditiva**, sem alterar a migração histórica:
  - acrescentar `token` (nullable, único), `password_hash` (nullable) e `used_at` (nullable);
  - tornar `password` nullable, numa migração nova com `change()` testada em SQLite, MariaDB e MySQL 5.7;
  - ou ajustar o modelo ao esquema existente.
  - Fica para decisão, porque altera o fluxo funcional de reposição.
- A reposição pela API (`/api/v1/users/{user}/reset-password`) funciona e revoga os tokens.

### Testes (`tests/Feature/Security/C11SanctumTokenLifecycleTest.php`, 14)

- O login emite um token com `expires_at` de cerca de 30 dias, igual ao valor na resposta.
- Token expirado: 401. Token inactivo: 401. Token antigo usado recentemente: 200.
- Data de corte para tokens antigos: só afecta tokens sem `expires_at`.
- A desactivação pelo admin (web e API) revoga os tokens e audita.
- Uma conta desactivada sem eventos (update directo) recebe 401 em `/auth/user`, `/products` e `/dashboard/counters`; nunca 500.
- Um utilizador inactivo com sessão web é redireccionado para o login e fica sem sessão.
- Revogação por mudança de palavra-passe no perfil web, reposição pelo admin (API) e recuperação por e-mail (password broker).
- O logout revoga só o token actual; o logout por sessão não dá 500.
- Listar e revogar tokens próprios funciona sem expor valores; o token de outra conta dá 404.
- Revogação administrativa: o admin consegue; o gerente com `manage_users` sobre o admin recebe 403; sobre o tenant B recebe 404; o caixa recebe 403; na web o gerente recebe 403.
- O gerador de palavras-passe temporárias produz todas as classes de caracteres e não repete valores (50 amostras).

**Testes de caracterização invertidos:**
- `test_c10_e2_sanctum_tokens_have_expiry_policy`;
- `test_c10_e2b_password_change_revokes_other_tokens`;
- `test_c10_e2c_deactivated_user_token_is_revoked`;
- `test_c8_12_password_change_revokes_other_api_tokens`.

**Resultados**
- SQLite: 606 aprovados, 3 ignorados.
- MariaDB 10.11.14: 73/73 (C11.6, C10 de autenticação, C8 de credenciais, C11.1, C11.3).

---

## C11.7 — Resultado real da sincronização (C10-F04, Médio)

### Auditoria

| # | Ponto | Antes |
|---|---|---|
| 1 | `zbiz:sync-push`, resposta 2xx | Marcava **todos** os registos pendentes como sincronizados, ignorando `sales_results`/`movements_results`. Um 200 com registos rejeitados (`status: error`), uma resposta sem resultados ou um HTML de um proxy contavam como sucesso |
| 2 | `zbiz:sync-push`, resposta não 2xx ou excepção de rede | Exit code **0** (C10-F04). Só a falta de credenciais ou de destino davam 1 |
| 3 | Output e log | O corpo inteiro da resposta era impresso no terminal e no `laravel.log` |
| 4 | Ecrã de definições (`POST /settings/sync/push` → `AdminController::syncPush`) | "Sucesso" sempre que o exit code era 0. O erro mostrava os primeiros 200 caracteres do output, que são o cabeçalho decorativo do comando |
| 5 | Idempotência | O `offline_id` é persistido antes do envio e o servidor responde `already_exists` aos repetidos. O reenvio já era seguro, mas os registos nunca ficavam pendentes |
| 6 | Compatibilidade | O servidor devolve `sales_results` e `movements_results` desde a criação do endpoint (`4db605b`). Exigi-los não parte nenhuma versão do servidor |

### Correcção

**`App\Support\Sync\SyncPushOutcome`** classifica o resultado:

| Situação | Estado | Registos | Exit |
|---|---|---|---|
| Todos confirmados (`created`/`already_exists` por `offline_id` enviado) | `success` | confirmados | 0 |
| Alguns confirmados | `partial` | só os confirmados; os restantes ficam pendentes | **2** |
| Todos com `status: error`, ou `success: false` | `rejected` | nenhum | 1 |
| HTTP 401/403 (o código `license_not_usable` é mostrado) | `auth_error` | nenhum | 1 |
| HTTP 422 | `validation_error` | nenhum | 1 |
| HTTP 5xx | `server_error` | nenhum | 1 |
| Tempo limite ou ligação recusada | `network_error` | nenhum | 1 |
| 2xx não JSON, sem resultados por registo, ou com registos sem resposta | `invalid_response` | nenhum | 1 |

- O comando marca `synced_at` **só** para os `offline_id` confirmados, limitado ao tenant e a registos ainda pendentes.
- Mostra contagens por tipo e até 5 erros resumidos.
- Regista no log o estado, o código HTTP e as contagens, **sem o corpo da resposta**.
- Guarda o resultado em cache (`tenant_{id}_last_sync_outcome`). `last_sync_push` só é actualizado em caso de sucesso.
- `license_meta` só é lido de um lote válido (`success` ou `partial`). A falta de assinatura é tratada na secção 7.
- **Ecrã:** `POST /settings/sync/push` passa para `Sync\SyncPushController`. O `AdminController` fica preservado e `syncPush` fica sem rota. O controlador mostra:
  - sucesso, com contagens;
  - **aviso de sincronização PARCIAL**, com contagens e número de pendentes;
  - erro com a categoria (rede, autenticação, validação, servidor, resposta inválida) e a indicação de que os registos continuam pendentes.
  - Sem output do comando no browser.
- **Compatibilidade:**
  - O agendamento `zbiz:sync-push --auto` mantém o comportamento offline: sem internet, o envio é adiado com exit 0.
  - O exit code passa a ser 1 em falhas reais e 2 em resultados parciais. Os scripts que tratavam qualquer valor diferente de zero como erro continuam correctos.

### Testes (`tests/Feature/Security/C11SyncResultTest.php`, 22 com os datasets; servidor `php -S` local)

- Sucesso total.
- `already_exists` conta como confirmado.
- Rejeição total: tudo fica pendente e o erro é resumido.
- Parcial: exit 2, só o confirmado é marcado; o reenvio com o mesmo `offline_id` completa.
- Exit 1 e nada marcado, sem corpo impresso, para:
  - 401;
  - 403 (com `license_not_usable`);
  - 422;
  - 500;
  - não JSON;
  - `success: false`;
  - sem resultados;
  - resultados vazios.
- Tempo limite e ligação recusada (porta fechada) são classificados como `network_error`.
- Credenciais em falta: exit 1.
- O ecrã mostra sucesso, aviso parcial ou erro (rejeição, servidor, autenticação) de forma exclusiva; sem credenciais mostra erro.

**Outros testes ajustados**
- C10-F04 invertido (`test_c10_f04_rejected_push_is_reported_as_failure`).
- O router local `tests/Support/C10/sync-router.php` devolve agora resultados por registo, como o servidor real, e tem novos segmentos de teste.
- `LocalCloudSyncTest`: o mock passa a devolver o formato real do ingest; a falha de rede passa a terminar com exit 1.

**Resultados**
- SQLite: 628 aprovados, 3 ignorados.
- MariaDB 10.11.14: 55/57 nos testes de sync, licenciamento e C11.7. As 2 falhas são as pré-existentes já registadas no C10: fixture de `LocalCloudSyncTest` com `license_keys.plan_id` sem plano (FK), sem relação com o C11.7.

**Achado lateral (servidor):** o ingest devolve `'error' => $e->getMessage()` por registo, o que pode incluir mensagens SQL internas. Proposta: devolver um código estável (`product_not_found`, `invalid_payload`, `internal_error`) e registar o detalhe só no servidor.

---

## C11.8 — Backups fail-closed (C10-F08 e C10-E4)

### Auditoria

| # | Ponto | Antes |
|---|---|---|
| 1 | `BackupService::adoptLegacyFiles` | Numa instalação com uma só empresa, **qualquer** ficheiro sem registo em `storage/app/backups` era adoptado como backup **dessa empresa**, sem prova de conteúdo, e ficava descarregável pelo administrador (F08). Podia ser um dump de quando havia várias empresas ou um ficheiro copiado de outro servidor |
| 2 | `BackupService::create` | "Só uma empresa" era a única condição para um dump completo ser backup do tenant. O dump inclui também linhas sem tenant: contas da plataforma (super admin, com hash da palavra-passe e tokens), chaves de licença por atribuir, auditoria global (E4) |
| 3 | Registos `legacy` adoptados como `tenant` antes do C11 | Continuavam acessíveis ao tenant |
| 4 | Envio para a nuvem (web e CLI) | Recusava `platform`, mas aceitava registos `legacy` adoptados automaticamente |
| 5 | Restauro | **Não existe** funcionalidade de restauro na aplicação (sem rota, controlador ou comando). O restauro é manual (importação do dump pelo operador) |
| 6 | Backups recebidos na nuvem (`/api/sync/backup-upload`) | Guardados em `storage/app/cloud_backups/tenant_{id}`, fora do directório adoptado. Sem impacto |

### Correcção

- **`TenantDumpEligibility`:** um dump completo só é backup de uma empresa se a instalação tiver uma só empresa **e** nenhuma tabela com `tenant_id` tiver linhas de outro tenant ou sem tenant.
  - Excepções documentadas:
    - `backup_records` e `migrations` (metadados);
    - linhas `tenant_id NULL` de `financial_accounts`: contas-modelo criadas pelas migrações históricas `2026_04_15_120000` e `2026_04_28_120000` em todas as instalações, com saldo 0 e invisíveis aos tenants. Linhas de **outro** tenant nessa tabela continuam a contar.
  - Caso contrário o dump é `platform`: só o super admin o cria, vê, descarrega ou elimina, e nunca é enviado para o cofre de uma empresa.
  - **Não se gera uma exportação parcial.** Ou o dump completo é comprovadamente só da empresa, ou é da plataforma.
- **Ficheiros antigos:**
  - passam a ser registados como `unclassified` (`tenant_id` NULL, `source = legacy`, com **sha256** calculado no registo) e só a plataforma os vê;
  - os registos `legacy` adoptados como `tenant` pelo C9.4 deixam de dar acesso ao tenant (`BackupRecord::isTenantOwned()`);
  - nenhum ficheiro é alterado, movido ou apagado.
- **Classificação explícita** (`php artisan zbiz:backups:classify`), só na consola do servidor (operador da plataforma):
  - sem argumentos lista os backups antigos por classificar (uuid, ficheiro, tamanho, início do sha256);
  - `{uuid} --platform --note="…"` ou `{uuid} --tenant=ID --attest --note="…"`. `--attest` é uma declaração explícita de que o ficheiro só contém dados dessa empresa;
  - pede confirmação interactiva;
  - recusa se o ficheiro mudou desde o registo (sha256), se o registo não for antigo, se a empresa não existir, ou se faltar a justificação ou a atestação;
  - marca `source = legacy_classified` e audita `backup_classified` com o sha256 e a nota.
- **Envio para a nuvem** (web e `zbiz:backup-cloud-push`): só backups `isTenantOwned()`.
- **Auditoria** de operações de CLI (sem utilizador): fica associada ao dono do backup, em vez de `tenant_id NULL`, para não criar linhas "de plataforma" numa instalação de uma só empresa.

### Processo de classificação (operador da plataforma)

1. `php artisan zbiz:backups:classify` para listar os ficheiros por classificar.
2. Inspeccionar o ficheiro **numa cópia** e numa base descartável: que empresas, que contas sem tenant, de quando é.
3. Se contiver mais do que uma empresa, ou contas e dados da plataforma: `--platform --note="…"`.
4. Só se contiver exclusivamente dados de uma empresa: `--tenant=ID --attest --note="verificado em <data> por <operador>"`.
5. Em caso de dúvida, não classificar. O ficheiro continua preservado e acessível à plataforma.

### Restauro

Não há restauro na aplicação. Requisitos para qualquer restauro futuro:
- usar o `BackupService` (`findForUser`) para a autorização;
- um tenant só pode restaurar um backup `isTenantOwned()` seu, e nunca um dump `platform` ou `unclassified`, porque isso sobrescreveria dados de outras empresas ou da plataforma;
- auditar o restauro;
- exigir um backup prévio do estado actual.

### Compatibilidade e funcionamento offline

- Uma instalação offline típica (uma empresa, sem contas da plataforma) continua a criar, listar, descarregar e enviar os seus backups.
- Se a instalação tiver uma conta da plataforma (super admin) ou dados de outra empresa, o administrador da empresa recebe "Esta base de dados contém dados de outras empresas ou da plataforma…". Os backups dessa instalação passam a ser feitos pelo operador.
- Os ficheiros antigos de instalações offline deixam de aparecer ao administrador até o operador os classificar. Continuam preservados.
- Sem migração: `scope` (string 20) e `source` (string 20) aceitam os novos valores.

### Testes (`tests/Feature/Security/C11BackupOwnershipTest.php`, 11)

**Elegibilidade**
- Instalação limpa: com as contas-modelo NULL, o backup é do tenant, com sha256, e é descarregável.
- Uma conta da plataforma torna o dump `platform`: o admin não cria nem descarrega; o super admin consegue.
- Linhas de outro tenant tornam o dump `platform`.
- Num servidor com várias empresas o dump é sempre `platform`.

**Ficheiros antigos**
- Ficam `unclassified` com sha256; o admin recebe 404 em descarregar, eliminar e enviar; o ficheiro fica intacto; a plataforma vê-o.
- Registos adoptados como tenant pelo C9.4 perdem o acesso do tenant; o envio por CLI é recusado sem pedido HTTP.

**Classificação**
- A listagem funciona.
- Faltar destino, nota ou atestação, ou indicar uma empresa inexistente, é recusado.
- Cancelar não altera nada.
- A classificação `platform` é auditada e continua só da plataforma.
- Um ficheiro alterado ou um registo não antigo é recusado.

**Testes actualizados**
- C10-F08 e C10-E4 invertidos:
  - `test_c10_f08_legacy_file_is_not_adopted_as_tenant_backup`;
  - `test_c10_e4_sole_tenant_backup_with_platform_rows_is_platform_scoped`.
- `BackupIsolationTest`: os ficheiros antigos ficam `unclassified`, com sha256.
- `SingleTenantBackupTest`: o backup antigo continua recuperável **através da classificação explícita**.

**Resultados**
- SQLite: 639 aprovados, 3 ignorados.
- MariaDB 10.11.14: 29/29 (C11.8, C10 de backups, isolamento, instalação de uma empresa, dumper).
- O backup real do repositório (`storage/app/backups/backup_t1_…sql`) foi verificado por checksum e está inalterado.

---

## Secção 6 — Rotas que apontam para métodos inexistentes (C10-E3)

**Método:**
- **Varrimento:** todas as rotas `Controller@método` com `method_exists`, sobre o estado actual.
- **Consumidores:** procurados em `route('nome')` em `app/` e `resources/`, nos URIs em vistas, `resources/js`, `public/js`, `desktop/*.js` e `mobile/`, e nos testes.
- **Resultado:** havia 18 no C10. Uma foi corrigida no C11.5 (`admin/logs/export`), uma foi removida e uma foi reencaminhada. Ficam 15, protegidas por um teste de regressão.

### Tabela

Todas as rotas abaixo são **web, protegidas**, excepto a primeira. Nenhuma tem consumidor em vistas, JS, desktop, mobile ou testes, salvo indicação em contrário.

| # | Método e URI | Controlador@método | Protecção | Finalidade provável | Diagnóstico | Decisão |
|---|---|---|---|---|---|---|
| 1 | POST `register/verify-admin` | `Auth\RegisterController@verifyAdminPasswordAjax` | **pública** (`guest`), sem limite de pedidos | Validar por AJAX uma "palavra-passe administrativa" global antes do registo | **Legado perigoso:** removido em `cd175ec`; o original comparava com `===` com um valor de `config` com omissão. Consumidor: só o teste C10 | **Removida** (ver análise abaixo) |
| 2 | POST `orders/{order}/convert-to-debt` | `OrderController@convertToDebt` | `view_orders` + `create_debts` | Converter pedido em dívida | **Mal configurada:** é o mesmo acto que `OrderController@createDebt` (existe) | **Reencaminhada** para `createDebt`, mantendo o nome e a permissão |
| 3 | GET `products/export/{format}` | `ProductController@exportProducts` | `view_products` | Exportar produtos | Incompleta (nunca implementada) | Proposta: implementar com formato validado (csv/xlsx) e `export_reports`, ou remover |
| 4 | POST `sales/{sale}/create-debt` | `SaleController@createDebt` | `create_sales` | Venda a crédito para dívida | Incompleta na web. Existe na API (`Api\V1\SaleController@createDebt`) | Proposta: reutilizar a acção da API num serviço comum e exigir `create_debts`. **Não implementada:** regra contabilística |
| 5 | GET `sales/export/{format}` | `SaleController@exportSales` | `view_sales` | Exportar vendas | Incompleta. `SaleController@export` (`sales/reports/export`) também é um marcador ("será implementada") | Proposta: implementar uma vez e remover o duplicado |
| 6 | POST `sales/{sale}/items/{item}/discount` | `SaleController@applyItemDiscount` | `edit_sales` + `apply_discount` | Desconto por linha | Incompleta: `DiscountService::applyItemDiscount` existe; o controlador não | **Não implementada:** altera totais e IVA de vendas fechadas (regra fiscal). Requer decisão |
| 7 | DELETE `sales/{sale}/items/{item}/discount` | `SaleController@removeItemDiscount` | idem | Remover desconto por linha | idem | idem |
| 8 | GET `sales/reports/discounts` | `SaleController@discountReport` | `view_reports` | Relatório de descontos | Incompleta (`DiscountService::getDiscountStats` existe) | Proposta: implementar só leitura, com `TenantScope` |
| 9 | GET `sales/reports/discount-impact` | `SaleController@discountImpactReport` | `view_reports` | Impacto dos descontos | Incompleta | idem |
| 10 | GET `sales/reports/discounts/export/{format}` | `SaleController@exportDiscountReport` | `view_reports` | Exportação do 8 | Incompleta | Depois do 8, com `export_reports` |
| 11 | GET `sales/api/discount-stats` | `SaleController@getDiscountStats` | `view_sales` | JSON para gráficos | Incompleta | idem 8 |
| 12 | POST `sales/api/discount/validate` | `SaleController@validateDiscount` | `view_sales` | Validar um desconto antes de aplicar | Incompleta. O POS valida no servidor (`SalePricingService`) | Proposta: remover (a validação autoritária já é feita na criação da venda) |
| 13 | GET `suppliers/{supplier}` | `SupplierController@show` | `view_suppliers` | Detalhe do fornecedor | Incompleta: não há vista `suppliers/show`; a lista usa `suppliers.edit` | Proposta: redireccionar para `edit` (se `manage_suppliers`) ou implementar a vista |
| 14 | GET `reports/export-pdf` | `ReportController@exportPDF` | `view_reports` | Exportar relatório em PDF | Legada: `ReportController@export`/`exportExcel` existem noutras rotas | Proposta: reencaminhar depois de confirmar o formato, ou remover |
| 15 | GET `reports/export-csv` | `ReportController@exportCSV` | `view_reports` | Exportar em CSV | Legada (idem) | idem |
| 16 | GET `api/products/available` | `DebtController@getAvailableProducts` | só `auth` + tenant | Pesquisa de produtos (Select2) no formulário de dívidas | Legada | Proposta: remover |
| 17 | GET `api/dashboard/counters` (sem nome) | `DashboardController@getCounters` | só `auth` + tenant | Contadores do dashboard | Legada: a API v1 tem `Api\V1\DashboardController@counters` | Proposta: remover |

### Relacionadas: vistas em falta (não são métodos em falta)

| Método e URI | Controlador | Estado | Proposta |
|---|---|---|---|
| GET `profile/show`, `profile/stats`, `profile/performance` | `ProfileController@show/stats/performance` (existem) | As vistas `profile.show`, `profile.stats` e `profile.performance` não existem: HTTP 500. Sem consumidores | Remover as rotas, ou criar as vistas (dados só do próprio utilizador) |

### Análise especial: `POST /register/verify-admin`

- **Origem:**
  - o commit `8e7011f` (base inicial) tinha `verifyAdminPasswordAjax` e `verifyAdminPassword`, que comparavam o valor recebido com uma palavra-passe administrativa global vinda de `config(...)`, com valor por omissão no código e comparação `===` (sem tempo constante);
  - o registo exigia esse valor (`admin_password`);
  - em `cd175ec` o registo passou a ser o assistente de onboarding SaaS: o método foi removido, mas a rota ficou.
- **Risco de restaurar:**
  - seria um **oráculo público** sem autenticação nem limite de pedidos (a rota não tinha `throttle`) para descobrir uma palavra-passe global, com resposta diferenciada (200/400);
  - não há nenhum consumidor actual.
- **Decisão:** remover a rota. Hoje responde 404. O teste C10-E3a foi invertido (`test_c10_e3a_register_verify_admin_route_removed`).

### Achado durante a análise (corrigido): criação de dívidas sem `create_debts`

- `POST /orders/{order}/create-debt` (implementado) só exigia `view_orders` (permissão do grupo). Por omissão o perfil **staff** tem `view_orders` mas não `create_debts`, por isso podia criar dívidas.
- `POST /orders/{order}/process-completion` (`edit_orders`) aceitava `action=create_debt` ou `create_sale` sem verificar `create_debts` ou `create_sales`.
- **Correcção:**
  - `create-debt` passa a exigir `permissions:create_debts`;
  - `processCompletion` exige a permissão do acto escolhido (403).
  - Não muda nenhuma regra contabilística: os perfis com essas permissões fazem o mesmo que antes.

### Testes (`tests/Feature/Security/C11RouteIntegrityTest.php`, 5)

- **Regressão:** a lista de rotas sem método tem de ser exactamente a das 15 documentadas.
- `/register/verify-admin` responde 404.
- O staff (com `view_orders` e sem `create_debts`) é recusado em `create-debt` e `convert-to-debt`, sem dívida criada.
- `process-completion` com `create_debt` sem permissão responde 403.
- `convert-to-debt` chega à implementação existente (antes dava 500).

**Resultados:** SQLite 644 aprovados, 3 ignorados. MariaDB 10.11.14: 20/20 (C11 §6, C10 de autenticação, testes de pedidos).

---

## Secção 7 — Licenciamento (C10-E1, C8-04)

### Obrigatório: corrigido

| # | Problema | Correcção |
|---|---|---|
| 1 | **PII no endpoint público** `POST /api/sync/verify-license`: devolvia `email`, `phone` e `nuit` da empresa a quem tivesse o serial. O serial esteve visível a caixas no `/profile` (C10-F09), segue por SMS e fica nos logs de auditoria | O bloco `tenant` passa a ter só `id`, `slug`, `name` e `business_type`. O `OfflineSetupCommand` já tratava esses campos como opcionais: a empresa local é criada sem eles e o administrador preenche-os localmente |
| 2 | **`license_meta` sem assinatura** (C10-E1): qualquer resposta 2xx de um host autorizado prolongava a licença local (`remote_license_expires_at`) | Assinatura **ECDSA P-256/SHA-256** (openssl, sem dependências novas; `sodium` não está disponível) com **`kid`**, detalhada abaixo |
| 3 | **Activação pela nuvem sem data de expiração:** `LicenseService::verifyToken` assumia `now()->addYear()` quando a resposta não trazia `expires_at` | Sem `expires_at` válido e futuro, a activação é recusada |
| 4 | Licença expirada aceite no ingest (C8-05/R9) | Corrigido no C11.4 (`isUsable()`) |

**Assinatura de `license_meta`:**
- A nuvem acrescenta `tenant_slug`, `kid` e `signature` quando tem `LICENSE_META_KID` e `LICENSE_META_PRIVATE_KEY` configurados.
- A instalação só aplica uma **renovação** se `LicenseMetaSignature::verify` for verdadeiro:
  - `kid` presente em `LICENSE_META_PUBLIC_KEYS`;
  - assinatura válida;
  - `tenant_slug` igual ao local;
  - `server_time` com menos de 72 h e não no futuro.
- Caso contrário a renovação é ignorada, com aviso no output e no log. O lote é sincronizado normalmente.

**Compatibilidade da transição**

| Nuvem | Instalação | Resultado |
|---|---|---|
| antiga (sem assinatura) | nova | Sincroniza normalmente; renovações por sync são ignoradas. A renovação faz-se por nova activação, como antes |
| nova, sem chave | nova | Igual à linha anterior (fail-closed) |
| nova, com chave | nova, com a chave pública | Renovações aplicadas |
| nova | antiga | A instalação antiga ignora os campos novos e mantém o comportamento antigo (vulnerável até ser actualizada) |

- Nenhuma licença real foi alterada nem invalidada.
- A revogação e a suspensão continuam a ser aplicadas mesmo sem assinatura. É a direcção segura (bloquear, não estender) e vem só de um host autorizado (C9.3). Fica proposto exigir também assinatura, depois de todas as nuvens assinarem.

### Preparado, não executado

- **Separação entre serial e credencial de ingest:** plano em C11.4 (`sync_credentials` com `kid.segredo`, aceitação dupla com janela, telemetria, fim da transição).
- **`kid` e transição de chaves:**
  - `LICENSE_META_PUBLIC_KEYS` aceita várias chaves (`kid:pem_base64,...`);
  - para rodar: gerar a nova chave, publicar a pública nas instalações juntamente com a antiga, mudar a nuvem para o novo `kid`, e retirar a antiga quando nenhuma instalação a usar (testado).
- **Geração e armazenamento seguro:**
  - `php artisan zbiz:license:meta-keygen --out=/caminho/seguro/lm.pem [--kid=...]`;
  - escreve a privada num ficheiro **novo** com permissões 0600;
  - **nunca a imprime**;
  - mostra só a linha pública para as instalações.
  - Recomendação: guardar a privada num cofre de segredos do servidor da nuvem, fora do repositório e do `.env` partilhado, com cópia offline.
  - **Não foi gerada nem instalada nenhuma chave real.**
- **Política de revogação proposta:**
  1. revogar na consola, o que dá estado `revoked`;
  2. o ingest passa a recusar com 403 `license_not_usable` (C11.4);
  3. `license_meta` assinado propaga a revogação;
  4. quando existirem credenciais de ingest separadas, a revogação da licença revoga as credenciais associadas.
- **Activação assinada (proposta):** assinar também a resposta de `verify-license` com o mesmo `kid`. Hoje a assinatura HMAC (`LICENSE_SIGNING_KEY`) não pode ser verificada pela instalação sem partilhar o segredo, e partilhá-lo permitiria forjar licenças. Até lá a activação confia no destino HTTPS configurado.
- **Serial em claro** em `license_keys.key_code` e em `license_audit_logs.key_code` (C8-06/07): proposta de guardar só o hash e um sufixo depois da separação de credenciais. Exige migração aditiva e um período de transição; não foi feito.

### Testes (`tests/Feature/Security/C11LicensingIntegrityTest.php`, 11)

- Sem chaves configuradas: nada é assinado e nada verifica.
- Uma assinatura válida verifica. Falham:
  - expiração ou estado adulterados;
  - outro tenant;
  - `kid` desconhecido;
  - assinatura inválida.
- Metadados antigos (mais de 72 h) ou com hora no futuro são recusados.
- Rotação de chaves: aceita qualquer `kid` listado e deixa de aceitar o retirado; uma chave privada no lugar da pública não serve para verificar.
- O ingest assina `license_meta` e a assinatura verifica com a pública.
- `verify-license` não devolve e-mail, telefone nem NUIT.
- `sync-push`: uma renovação assinada é aplicada; uma sem assinatura ou forjada (mesmo `kid`, chave errada) é ignorada.
- `meta-keygen`: ficheiro 0600, privada nunca impressa, não sobrescreve.
- Activação pela nuvem sem expiração, com expiração inválida ou já passada é recusada; com expiração válida funciona.

**Testes de caracterização invertidos:**
- `test_c10_e1_unsigned_license_meta_does_not_extend_local_license`;
- `test_c8_04_public_verify_license_returns_no_pii`.

**Resultados**
- SQLite: 655 aprovados, 3 ignorados.
- MariaDB 10.11.14: 55/55 (secção 7, credenciais C8, sync HTTP C10, `tests/Feature/Licensing`) e, depois do ponto 3, 32/32 (secção 7 e `tests/Feature/Licensing`).

---

## Secção 8 — Migrações

- **O C11 não criou migrações** (`git diff 1b84985..HEAD -- database/migrations` está vazio). Todas as correcções usam colunas existentes:
  - `personal_access_tokens.expires_at`;
  - `backup_records.scope` e `backup_records.source` (string 20);
  - configuração.
- As migrações propostas e não executadas (credenciais de ingest separadas; esquema de `temporary_passwords`) ficam descritas nas secções C11.4 e C11.6. Quando forem autorizadas serão aditivas e testadas em SQLite, MariaDB 10.11 e MySQL 5.7.44.
- **Script de compatibilidade** (`scripts/security/c9-migration-compat-check.sh`) na MariaDB 10.11.14 descartável (base `zbiz_c11_compat_test`):
  - migração completa;
  - restrições;
  - rollback e reaplicação da migração `backup_records`;
  - dados existentes intactos;
  - base temporária apagada.
  - Resultado: **OK**.
- **MySQL 5.7.44 / Percona:** **NÃO VALIDADO** (sem Docker ou Podman neste ambiente).
- **Suíte completa na MariaDB 10.11.14:** 656 aprovados, 3 falhados. As 3 falhas são as pré-existentes do C10, sem relação com o C11:
  - `SettingsUpdateTest`: dependente da ordem (`tenant_id ?? 1` com auto-incrementos que não são repostos); passa isolado (1/1);
  - `LocalCloudSyncTest` ×2: fixture com `license_keys.plan_id` sem plano (FK).

---

## Estado consolidado do C11

| Workstream | Achado C10 | Commit | Testes novos |
|---|---|---|---|
| C11.1 Super admin | F03 (Crítico) | `16ff08f` | 18 |
| C11.2 Definições sensíveis | F01 (Alto) | `048ba55` | 36 |
| C11.3 Delegação de permissões | F02 (Alto) | `721670c` | 17 |
| C11.4 Serial de licença | F09 (Alto), C8-05 | `95c4376` | 11 |
| C11.5 Logs | F10 (Alto) | `daf920b` | 7 |
| C11.6 Tokens Sanctum | E2, C8-12 | `cf3e9b3` | 14 |
| C11.7 Resultado do sync | F04 (Médio) | `9a66bbf` | 22 |
| C11.8 Backups | F08, E4 | `19bfe57` | 11 |
| §6 Rotas | E3 | `5970dc3` | 5 |
| §7 Licenciamento | E1, C8-04 | `5ffefac` | 11 |

**Resultados finais**
- SQLite: **655 aprovados, 3 ignorados, 0 falhas**.
- MariaDB 10.11.14: **656/659**, com as 3 falhas pré-existentes acima.

**Fora do âmbito do C11** (achados C10 que não constavam da lista de workstreams recebida):
- F05 (limite de resposta só por `Content-Length`);
- F06 (variáveis de proxy sobrepõem-se à fixação de IP);
- F07 (token aceite na query string).
- Continuam abertos, com as caracterizações C10 activas.

**Achados novos registados, não corrigidos:**
- esquema de `TemporaryPassword` (a reposição web responde 500);
- `'error' => $e->getMessage()` por registo no ingest;
- `ProfileController::update` permite ao admin alterar o próprio papel (só para baixo);
- os testes escrevem no `laravel.log` de desenvolvimento;
- 15 rotas sem método e 3 vistas de perfil em falta.

**Pendente:** secção 9, validação no ambiente alojado de testes.
