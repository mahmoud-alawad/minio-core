# Admin panel — analisi UI e piano di miglioramento

Branch: `fix/admin-ui-improvements`. Ambito: `packages/Minio/resources` (Blade, TS, CSS) e `AdminMenu`.

## Fase 1 — Correzioni (fatte in questo branch)

**Bug funzionali**
- Mancava la view `sidebar-item-child`: qualsiasi gruppo di menu con figli dava errore "view not found".
- Nessuna voce di menu risultava mai attiva: le risorse (`['resource' => 'roles']`) non hanno `route`, ora il default è `admin.{name}.*` (`AdminMenu::routePatterns`).
- `data-crud-form` / `data-crud-submit` non erano usati da nessuna view: Ctrl+S e stato "Salvataggio…" erano codice morto. Ora collegati (anche per il pulsante nella toolbar, fuori dal `<form>`), con un solo handler Ctrl+S invece di due duplicati.
- Rich text: il listener `submit` era `async` ma il browser non lo attende → le ultime modifiche potevano non essere inviate. Ora l'invio viene trattenuto, gli editor sincronizzati, poi reinviato.
- Filtri della tabella calcolati dal controller ma non passati alla view (mai visibili).
- Colonne marcate ordinabili per default ma ignorate dal controller (link che non facevano nulla): default allineato a `false`.
- Selezione righe/bulk delete mostrata anche a chi non può eliminare.
- Token CSS `--theme-color-ui-accent-text` non definito.
- Dashboard: scorciatoia "Nuovo prodotto" in un CMS di pagine → "Nuova pagina".
- Badge di stato duplicato (`__($status)` + `ucfirst`) → un'unica etichetta tradotta.
- Menu azioni riga tagliato dal wrapper scrollabile della tabella → posizionamento `fixed`, flip verso l'alto.

**Accessibilità**
- Sidebar: `aria-expanded` corretto, `aria-controls`, `inert` quando nascosta, Escape non riespande più la sidebar desktop, focus gestito, stato collapsed ripristinato prima del paint (niente flash).
- Pulsanti icona con nome accessibile; `aria-current="page"`; `scope="col"`; label su ricerca, filtri e checkbox riga; `nav` con label per paginazione; `role=alert/status` per errori e flash.
- Command palette: combobox/listbox con `aria-activedescendant`, titoli di sezione nascosti senza risultati, focus restituito, Tab contenuto.
- Niente handler inline (`onchange`) → `data-auto-submit` (compatibile con CSP).

**i18n / RTL / varie**
- Chiavi mancanti en/it/ar (inclusi `search_*` nel posto giusto per l'arabo); "Salvataggio…" non più hardcoded.
- Avatar con `Str::substr` (multibyte-safe per l'arabo).
- Drawer mobile: trasformazione corretta in RTL.
- Colori hardcoded dell'editor sostituiti con i token del tema (link button non più indigo).

## Fase 2 — Da fare (non inclusa, serve decisione)
1. **Tab**: aggiungere `aria-controls`/`id`, roving `tabindex` e frecce sinistra/destra (`tabs.ts`, `tab-group`, `tabs`, `form`).
2. **Modali** (media picker, form-field modal): `role="dialog"`, `aria-modal`, focus trap, ritorno del focus.
3. **Validazione form**: errori inline con `aria-describedby`/`aria-invalid` sui campi.
4. **Tabella su mobile**: vista a card o colonne prioritarie sotto `sm`.
5. **Toolbar**: spaziatura/ordine pulsanti e stato disabled in mobile.
6. **Tooling**: ESLint è rotto in baseline (config legacy con ESLint 10) e Prettier non è pulito su 29 file: sistemare in un PR separato per non sporcare questo diff.
7. **Test E2E/visuali** (Playwright) su sidebar, command palette e salvataggio.

## Verifica
- `tsc --noEmit` pulito; build Vite ok (in sandbox con font disattivati: `fonts.bunny.net` non raggiungibile).
- Nuovi test `tests/Feature/AdminUiTest.php` (5, verdi). Suite: 9/15 verdi; i 6 falliti sono identici alla baseline (form submission) e non toccano la UI.
- Non verificato in un browser reale: comportamento visivo del menu azioni, drawer mobile e command palette.
