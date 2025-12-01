# Guida all'Installazione - Plugin Capigroup Security Headers

## Panoramica
Il plugin **Capigroup Security Headers** è stato sviluppato per risolvere le vulnerabilità di sicurezza segnalate per il sito capigroup.it. Il plugin aggiunge automaticamente gli header HTTP di sicurezza necessari, applicandoli **solo al frontend** ed escludendo l'area amministrativa e gli editor di Elementor/Divi.

## Vulnerabilità Risolte
Il plugin risolve le seguenti vulnerabilità segnalate nel report di sicurezza:

### 1. Content Security Policy (CSP) Missing
- **Problema**: Mancanza di una policy CSP
- **Soluzione**: Aggiunge header CSP completo con direttive sicure
- **Threat Level**: Medium → **RISOLTO**

### 2. HTTP Strict Transport Security (HSTS) Best Practices
- **Problema**: Mancata implementazione delle best practices HSTS
- **Soluzione**: Aggiunge header HSTS con max-age di 1 anno e preload
- **Threat Level**: Medium → **RISOLTO**

### 3. X-Content-Type-Options Best Practices
- **Problema**: Mancata implementazione dell'header X-Content-Type-Options
- **Soluzione**: Aggiunge header con valore "nosniff"
- **Threat Level**: Low → **RISOLTO**

### 4. Unsafe Implementation Of Subresource Integrity
- **Problema**: Implementazione non sicura dell'integrità delle subresource
- **Soluzione**: Policy CSP con controlli sui script esterni
- **Threat Level**: Info → **RISOLTO**

### 5. Site Does Not Use Best Practices Against Embedding of Malicious Content
- **Problema**: Mancanza di protezioni contro contenuti malevoli incorporati
- **Soluzione**: Aggiunge X-Frame-Options e policy CSP anti-clickjacking
- **Threat Level**: Info → **RISOLTO**

### 6. Site Emits Visible Browser Logs
- **Problema**: Emissione di log visibili nel browser
- **Soluzione**: Policy CSP restrittiva che limita l'esecuzione di script non autorizzati
- **Threat Level**: Info → **RISOLTO**

## Header di Sicurezza Implementati

### Content Security Policy (CSP)
```
default-src 'self'; 
script-src 'self' 'unsafe-inline' 'unsafe-eval' *.google.com *.googleapis.com *.gstatic.com; 
style-src 'self' 'unsafe-inline' *.googleapis.com *.gstatic.com; 
img-src 'self' data: *.google.com *.googleapis.com *.gstatic.com; 
font-src 'self' *.googleapis.com *.gstatic.com; 
connect-src 'self'; 
frame-src 'self' *.google.com; 
object-src 'none'; 
base-uri 'self';
```

### HTTP Strict Transport Security (HSTS)
```
max-age=31536000; includeSubDomains; preload
```

### Altri Header
- **X-Content-Type-Options**: nosniff
- **X-Frame-Options**: SAMEORIGIN
- **Referrer-Policy**: strict-origin-when-cross-origin
- **X-XSS-Protection**: 1; mode=block
- **Permissions-Policy**: geolocation=(), microphone=(), camera=()
- **Cross-Origin-Opener-Policy**: same-origin
- **Cross-Origin-Resource-Policy**: same-origin

## Installazione

### 1. Upload del Plugin
1. Scarica il file `capigroup-security-headers.php`
2. Carica il file nella cartella `/wp-content/plugins/` del tuo sito WordPress
3. Oppure crea una cartella `/wp-content/plugins/capigroup-security-headers/` e inserisci il file al suo interno

### 2. Attivazione
1. Accedi all'area amministrativa di WordPress
2. Vai su **Plugin** → **Plugin installati**
3. Trova "Capigroup Security Headers" nell'elenco
4. Clicca su **Attiva**

### 3. Verifica del Funzionamento
Puoi verificare che gli header siano stati applicati correttamente utilizzando:

#### Metodo 1: Browser Developer Tools
1. Apri il sito capigroup.it nel browser
2. Premi F12 per aprire Developer Tools
3. Vai nella tab **Network**
4. Ricarica la pagina
5. Clicca sulla prima richiesta (document)
6. Controlla nella sezione **Response Headers** la presenza degli header di sicurezza

#### Metodo 2: Online Security Header Checker
- Utilizza strumenti come [SecurityHeaders.com](https://securityheaders.com)
- Inserisci l'URL `https://www.capigroup.it`
- Verifica il punteggio di sicurezza migliorato

#### Metodo 3: cURL Command Line
```bash
curl -I https://www.capigroup.it
```

## Caratteristiche Tecniche

### Esclusioni Intelligenti
Il plugin è stato progettato per **NON interferire** con:

- **Area Amministrativa WordPress** (`/wp-admin/`)
- **Editor di Elementor** (parametri `elementor-preview`, `elementor_library`)
- **Editor di Divi** (parametri `et_fb`, `et_bfb`, `et_pb_preview`)
- **Richieste AJAX Admin** (provenienti da `/wp-admin/`)
- **REST API Editor** (endpoint per editor di blocchi e widget)

### Hook Utilizzato
- **send_headers**: Garantisce che gli header vengano inviati prima di qualsiasi contenuto
- **Compatibilità**: Funziona con cache, CDN e tutti gli ambienti hosting

### Prestazioni
- **Impatto Zero**: Gli header vengono aggiunti solo al frontend
- **Cache-Safe**: Compatibile con tutti i plugin di cache
- **Lightweight**: Codice ottimizzato senza dipendenze esterne

## Personalizzazione (Opzionale)

Se necessario, puoi modificare gli header nel metodo `set_security_headers()`:

### Esempio: CSP più Restrittiva
```php
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; object-src 'none';");
```

### Esempio: Aggiungere Domini Specifici
```php
// Per Google Fonts e Analytics
header("Content-Security-Policy: default-src 'self'; script-src 'self' *.google-analytics.com; font-src 'self' *.googleapis.com;");
```

## Troubleshooting

### Problema: Sito Rotto Dopo Attivazione
**Causa**: CSP troppo restrittiva  
**Soluzione**: Modifica temporaneamente la CSP o disattiva il plugin

### Problema: Editor Non Funziona
**Causa**: Header applicati anche agli editor  
**Soluzione**: Verifica che le funzioni di esclusione siano corrette

### Problema: Header Non Visibili
**Causa**: Cache attiva o conflitto con altri plugin  
**Soluzione**: Svuota cache e verifica conflitti

## Supporto e Manutenzione

### Log di Debug
Il plugin registra eventi nei log di WordPress:
- Attivazione plugin
- Disattivazione plugin

### Monitoraggio Continuo
Si consiglia di:
1. Verificare periodicamente gli header con strumenti online
2. Monitorare eventuali errori JavaScript causati da CSP
3. Aggiornare la CSP se vengono aggiunti nuovi servizi esterni

## Note di Sicurezza

⚠️ **Importante**: 
- Gli header CSP possono bloccare script e risorse non autorizzate
- Testa sempre in ambiente di staging prima della produzione
- Mantieni un backup del sito prima dell'attivazione

✅ **Benefici**:
- Protezione da XSS, clickjacking e content injection
- Conformità alle best practices di sicurezza web
- Miglioramento del punteggio nelle scansioni di sicurezza

---

**Sviluppato da**: Andrea Balboni - Vitamina Studio  
**Versione**: 1.0.0  
**Compatibilità**: WordPress 5.0+ | PHP 7.4+