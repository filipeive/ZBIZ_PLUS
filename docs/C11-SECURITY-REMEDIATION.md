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
