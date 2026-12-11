# SEO Técnico, Segurança Web e Credibilidade Digital (`zbizplus.online`)

**Empresa Titular:** FDS MULTISERVICES - Soluções de Negócios, Lda  
**Sede:** Av. Eduardo Mondlane, ao lado da Bana Shop, Cidade de Quelimane, Zambézia, Moçambique  
**Área de Atuação:** Prestação de Serviços de Informática (desenvolvimento de sistemas web/software), Gráfica e Reprografia  
**Estatuto Legal:** Empresa devidamente registada e documentada em Moçambique  

---

## 1. Arquitetura Implementada

### 1.1 Middleware de Cabeçalhos de Segurança HTTP
- **Ficheiro:** `app/Http/Middleware/SecurityHeaders.php` (registado globalmente em `bootstrap/app.php`).
- **Cabeçalhos injetados em todas as respostas:**
  - `X-Frame-Options: SAMEORIGIN` — protege contra ataques de *clickjacking*.
  - `X-Content-Type-Options: nosniff` — impede *MIME-type sniffing*.
  - `Referrer-Policy: strict-origin-when-cross-origin` — restringe exposição de URLs internas para domínios externos.
  - `Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=()` — bloqueia APIs sensíveis do navegador quando não autorizadas.
  - `Strict-Transport-Security: max-age=31536000; includeSubDomains` — ativo automaticamente em HTTPS fora de `localhost`/`127.0.0.1` (não afeta o servidor offline local `http://127.0.0.1:8000`).

### 1.2 Proteção Anti-Scraping & Anti-Spam nos Contactos Públicos
- **Componente:** `resources/views/components/public/protected-contact.blade.php`
  - Substitui todos os links `mailto:` e `https://wa.me/...` das páginas públicas (`/`, `/login`, `/register`, `/register/success`, `/sobre`, `/termos`, `/privacidade`, `/contacto`).
  - Os valores (e-mails `support@zbizplus.online`, `fdsmultiservices@gmail.com` e WhatsApp `+258 86 21 34 230`) **não aparecem em texto puro** nem com `mailto:`/`wa.me` no HTML bruto.
  - Os dados são transportados em Base64 (`data-zb-v`, `data-zb-l`, `data-zb-m`), com reconstrução dinâmica no navegador via JavaScript e fallback visual por entidades HTML numéricas (`&#...;`) para utilizadores sem JavaScript.
- **Formulário `/contacto`:** `app/Http/Controllers/PublicPagesController.php` + `resources/views/public/contact.blade.php`
  - Campo **Honeypot** invisível (`name="website_url"`, `tabindex="-1"`, `autocomplete="off"`, `aria-hidden="true"`): submissões preenchidas por bots são descartadas silenciosamente.
  - Controlo temporal (`_form_ts`) em produção para rejeitar submissões instantâneas (< 2 segundos).
  - Rate-limiting Laravel (`throttle:5,1`) na rota `POST /contacto` (máximo 5 envios por minuto por IP).

### 1.3 Páginas Institucionais, Legais & Rodapé Global
- **Layout & Rodapé:** `resources/views/layouts/public.blade.php` e `resources/views/components/public/footer.blade.php` (presente em todas as páginas públicas, incluindo `/`, `/login` e `/register`).
- **Controlador & Rotas:** `app/Http/Controllers/PublicPagesController.php` e `routes/web.php`:
  - `GET /sobre` → Identidade empresarial da FDS MULTISERVICES - Soluções de Negócios, Lda e propósito do ZBizPlus.
  - `GET /termos` → Termos de Uso do software, responsabilidades e foro da República de Moçambique (Cidade de Quelimane, Zambézia).
  - `GET /privacidade` → Política de Privacidade transparente (compromisso expresso de não venda nem comercialização de dados a terceiros).
  - `GET /contacto` e `POST /contacto` → Horário comercial, atendimento em Quelimane, botão protegido para WhatsApp e formulário anti-spam.

### 1.4 Dados Estruturados (`Schema.org JSON-LD`) & SEO Técnico
- **Componente:** `resources/views/components/public/schema-org.blade.php` incluído no `<head>` da página inicial, páginas institucionais e layouts públicos de autenticação.
  - Declara entidades `Organization` + `LocalBusiness` (`FDS MULTISERVICES - Soluções de Negócios, Lda`, endereço em Quelimane, telefone `+258 86 21 34 230`, e-mails `support@zbizplus.online` e `fdsmultiservices@gmail.com`) e `SoftwareApplication` (`ZBizPlus`).
- **`public/robots.txt`:** permite rastreamento das rotas públicas (`/`, `/sobre`, `/termos`, `/privacidade`, `/contacto`), bloqueia rotas administrativas/privadas (`/owner`, `/admin`, `/dashboard`, `/api`, `/storage`, `/pos`, `/settings`, `/users`, `/license`, `/register/success`) e declara `Sitemap: https://zbizplus.online/sitemap.xml`.
- **`GET /sitemap.xml`:** gerado dinamicamente com protocolo HTTPS e datas atualizadas para todas as páginas públicas indexáveis.

---

## 2. Verificação Recomendada Pós-Deploy (Google Search Console & Trust)
1. Aceder ao **Google Search Console** e adicionar a propriedade `https://zbizplus.online` (ou domínio `zbizplus.online`).
2. Submeter o sitemap **`https://zbizplus.online/sitemap.xml`**.
3. Executar a ferramenta **Rich Results Test** do Google sobre `https://zbizplus.online` para confirmar a deteção de `LocalBusiness` / `Organization` / `SoftwareApplication`.
4. Confirmar os cabeçalhos HTTP em produção com `curl -sSI https://zbizplus.online/`.
