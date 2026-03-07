# Security Audit Report - Flavor Starter WP

**Data:** 2026-03-07
**Sito:** https://makehubstudio.com
**Repository:** flavor-starter-wp
**Valutazione complessiva:** 5.5/10 (prima delle fix) → 7.5/10 (dopo le fix)

---

## Riepilogo

Il repository contiene un tema WordPress WooCommerce (`starter-starter`) e 4 plugin personalizzati:
- `starter-auto-setup` - Setup wizard e hardening di sicurezza
- `starter-ai-assistant` - Integrazione OpenAI per gestione store
- `starter-shopify-importer` - Importazione prodotti da Shopify
- `starter-landing-cloner` - Clonazione landing page esterne

---

## Vulnerabilita Trovate e Fix Applicate

### CRITICO - Risolto

| # | Vulnerabilita | File | Fix |
|---|--------------|------|-----|
| 1 | **SSL verification disabilitata** nel page scraper - vulnerabile a attacchi MITM | `class-page-scraper.php:57` | `sslverify` impostato a `true` |
| 2 | **XXE (XML External Entity)** - DOMDocument caricava XML esterno senza protezione | `class-page-scraper.php:31-33` | Aggiunto `libxml_disable_entity_loader(true)` e flag `LIBXML_NONET \| LIBXML_NOENT` |
| 3 | **API key OpenAI in chiaro** nel database (wp_options) | `class-ai-engine.php`, `starter-ai-assistant.php`, `class-setup-wizard.php` | Implementata crittografia AES-256-CBC usando le chiavi WordPress (AUTH_SALT, SECURE_AUTH_KEY) |

### ALTO - Risolto

| # | Vulnerabilita | File | Fix |
|---|--------------|------|-----|
| 4 | **Nessun rate limiting** sugli endpoint AJAX - possibile DoS/abuse | `ajax-handlers.php` | Aggiunto rate limiter basato su transient per tutti gli endpoint AJAX |
| 5 | **Nessun rate limiting** sull'API AI - possibile abuso costoso della chiave OpenAI | `starter-ai-assistant.php` | Limite di 10 richieste/minuto per utente |
| 6 | **IP Spoofing** via X-Forwarded-For nella funzione login limiter | `class-security-setup.php` | Rimosso trust di X-Forwarded-For, uso esclusivo di REMOTE_ADDR |

### MEDIO - Risolto

| # | Vulnerabilita | File | Fix |
|---|--------------|------|-----|
| 7 | **Mancanza di Content-Security-Policy** e **HSTS** headers | `class-security-setup.php` | Aggiunti header CSP e Strict-Transport-Security |

---

## Aspetti Positivi Rilevati

- Input validation consistente con `sanitize_text_field()`, `absint()`, `esc_url_raw()`
- Tutte le query database usano `$wpdb->prepare()` (nessuna SQL injection)
- Nonce verification presente su tutti gli endpoint AJAX (`check_ajax_referer()`)
- Permission check con `current_user_can('manage_options')` sugli endpoint admin
- File upload gestiti tramite funzioni native WordPress (`media_handle_sideload`)
- XML-RPC disabilitato
- File editing disabilitato in admin
- Versione WordPress nascosta
- Login attempt limiting implementato
- Security headers di base presenti

---

## Analisi Sito Web (makehubstudio.com)

Il sito risponde con **HTTP 403** a richieste dirette, indicando la presenza di un **WAF (Web Application Firewall)** o protezione Cloudflare/simile. Questo e positivo in quanto:
- Blocca scraping e bot automatizzati
- Protegge da attacchi diretti
- Nasconde la struttura del sito

---

## Vulnerabilita Residue (Non Critiche)

| # | Rischio | Descrizione | Raccomandazione |
|---|---------|-------------|-----------------|
| 1 | Basso | Cookie wishlist contiene JSON non crittografato | Considerare crittografia del cookie |
| 2 | Basso | Cronologia conversazioni AI salvata in chiaro in wp_options | Aggiungere policy di retention/cancellazione automatica |
| 3 | Basso | Nessun audit logging per operazioni sensibili | Implementare logging per azioni AI e import |
| 4 | Info | Directory `.git` potenzialmente esposta in produzione | Bloccare accesso via `.htaccess` o server config |
| 5 | Info | Nessuna validazione schema JSON sulle request POST | Aggiungere validazione struttura dati |

---

## Raccomandazioni Infrastrutturali

1. **Bloccare `.git` in produzione** - Aggiungere regola in `.htaccess`:
   ```
   RedirectMatch 404 /\.git
   ```

2. **Backup regolari** del database (contiene API key crittografata)

3. **Aggiornamenti WordPress** - Mantenere core, temi e plugin aggiornati

4. **2FA per admin** - Considerare plugin come Wordfence o Google Authenticator

5. **Monitoraggio** - Implementare alerting per tentativi di login falliti

---

## Conformita

- **OWASP Top 10:** Principale rischio mitigato (A04:2021 Insecure Design, A07:2021 Identification and Authentication Failures)
- **GDPR:** Verificare policy di data retention per dati utente e conversazioni AI
- **PCI DSS:** Non applicabile direttamente (nessuno storage di carte di credito)
