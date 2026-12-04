# Evolution CRM — WordPress plugin (replica locale)

Replica del CRM **Evolution System – Gestione Scadenze Contratti** confezionata come
**plugin WordPress**, pensata per girare in locale su **[LocalWP](https://localwp.com/)**.

L'app è la stessa single-page application dell'originale (HTML/CSS/JS vanilla), ma il
backend **Supabase è sostituito da uno stub locale**: login automatico come admin, nessun
server esterno, e **tutti i dati vivono nel browser (`localStorage`)**. Funziona quindi
completamente offline.

## Cosa fa il plugin

- **Pagina standalone a schermo intero**: `https://<sito>/?evolution_crm=1` — mostra la
  dashboard identica all'originale, senza l'header/footer del tema WordPress.
- **Voce di menu in wp-admin**: *Evolution CRM* — incorpora la dashboard in un iframe e
  offre il pulsante «Apri a schermo intero».
- **Shortcode** `[evolution_crm]` (attributo opzionale `height`, default `820px`) — per
  incorporare la dashboard in qualsiasi pagina/articolo.

Tutte le funzionalità dell'originale restano disponibili: aziende/contratti multipli,
cantieri, indeterminati/cessati/gestite/terminate, analytics (Chart.js), ricerca,
ordinamento, dark mode, verifica causale/proroghe, export Excel/PDF/CSV, import Excel,
backup JSON, notifiche email via `mailto`/EmailJS.

## Installazione su LocalWP

1. In LocalWP crea (o apri) un sito WordPress e avvialo.
2. Copia la cartella `evolution-crm-wordpress` dentro
   `.../app/public/wp-content/plugins/` del sito (puoi rinominarla `evolution-crm`).
   In alternativa comprimila in uno zip e usa *Plugin → Aggiungi nuovo → Carica plugin*.
3. In **Plugin** attiva **«Evolution CRM — Gestione Scadenze Contratti»**.
4. Apri la voce di menu **Evolution CRM**, oppure visita direttamente
   `http://<sito>.local/?evolution_crm=1`.

Nessuna configurazione di database è richiesta: i dati sono salvati nel browser.

## Struttura

```
evolution-crm-wordpress/
├── evolution-crm.php           # Plugin: render standalone, shortcode, pagina admin
├── includes/render.php         # Markup della dashboard (app-shell)
├── assets/
│   ├── styles/dashboard.css    # CSS dell'app (dall'originale)
│   ├── scripts/
│   │   ├── local-mode.js       # Stub Supabase + login locale + flag local mode
│   │   ├── app-core.js         # Motore (dall'originale)
│   │   ├── app-ui.js           # UI/rendering (dall'originale)
│   │   ├── app-data.js         # Dati/email/export (dall'originale)
│   │   └── app-push.js         # Notifiche push (SW disattivato in locale)
│   └── img/                    # Logo e icone
├── tests/smoke.js              # Smoke test headless (Playwright)
└── readme.txt                  # Readme standard WordPress
```

## Differenze rispetto all'originale (local build)

Gli script del motore sono copiati dall'app originale; le uniche modifiche sono:

- `local-mode.js` sostituisce `scripts/supabaseClient.js`: fornisce uno stub di
  `window.supabaseClient` che simula una sessione admin approvata, così il flusso di
  autenticazione entra direttamente nell'app saltando login/licenza.
- `app-data.js` → `_doEnterApp()`: quando `window.EVOLUTION_LOCAL_MODE` è attivo,
  carica le aziende dalla cache per-utente in `localStorage` (così i dati persistono
  tra i reload, senza backend cloud).
- `app-push.js` → `initPushNotifications()`: il Service Worker è disattivato salvo
  `window.EVOLUTION_SW_URL` (servito da un sottopercorso del plugin non può ottenere lo
  scope su `/`, e registrare un URL che redirige genererebbe un errore in console).

## Test

Con un WordPress locale che serve il plugin (es. `http://localhost:8080`):

```bash
# da un albero dove è installato playwright (es. la repo originale)
APP_URL="http://localhost:8080/?evolution_crm=1" node tests/smoke.js
```

Il test verifica: auto-login/ingresso nell'app, rendering della dashboard, console pulita
e **persistenza dei dati dopo il reload**.

## Roadmap (per una vera app WordPress)

Questa è una replica fedele che gira su WordPress ma con dati nel browser. Evoluzioni
naturali: custom post type per i contratti + REST API per persistere lato server,
mappatura dei ruoli WordPress su quelli dell'app, e invio email via `wp_mail()`.
