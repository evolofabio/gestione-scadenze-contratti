=== Evolution CRM — Gestione Scadenze Contratti ===
Contributors: evolutionsystem
Tags: crm, contracts, deadlines, dashboard, localstorage
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: MIT

Replica locale del CRM Evolution System per la gestione delle scadenze contrattuali. Gira interamente nel browser (localStorage), senza backend esterno.

== Description ==

Evolution CRM porta su WordPress la dashboard "Evolution System - Gestione Scadenze
Contratti". È pensato per l'uso locale (es. LocalWP): nessun database, nessun servizio
cloud, tutti i dati sono salvati nel browser tramite localStorage.

Modalità d'uso:

* Pagina a schermo intero: /?evolution_crm=1
* Voce di menu in wp-admin: "Evolution CRM"
* Shortcode: [evolution_crm height="820px"]

Funzionalità: gestione aziende e contratti multipli, cantieri, contratti
indeterminati/cessati/gestiti/terminati, analytics, ricerca e ordinamento, dark mode,
verifica causale e proroghe, export Excel/PDF/CSV, import Excel, backup JSON, notifiche
email via mailto o EmailJS.

== Installation ==

1. Copia la cartella del plugin in wp-content/plugins/ (o caricala come zip).
2. Attiva il plugin dalla schermata Plugin di WordPress.
3. Apri la voce di menu "Evolution CRM" oppure visita /?evolution_crm=1.

== Changelog ==

= 1.0.0 =
* Prima versione: replica locale del CRM come plugin WordPress (dati in localStorage).
