# Riverifica MENU-M3: correzioni D1/D2 e comportamento documentato per A1, A2, A3, A5, A7

- Data: 2026-12-05, Collaudatore ad Hoc (subagente Claude fresco)
- Oggetto: commit `7d660b4` ("fix(menus): permesso non valido nasconde la voce, slug di menu unico in
  validazione; collaudo MENU-M3 (PASS)"), dopo il primo collaudo su `de8e984` (`MENU-M3-REPORT.md`).
- Metodo: in nero, come il primo collaudo. Ho letto solo `CLAUDE.md`, `_AI-LOG.md`, `docs/BRIEF-v1.3.md`
  (scelta 8 e "Aperte"), la sezione `menus` di `documentation/api.html`, le righe `menus` e `menuMaxDepth`
  di `documentation/configuration.html`, la voce [Unreleased] del CHANGELOG e i docblock di `$menus` e
  `$menuMaxDepth`. Non ho aperto controller, model, view, servizi, `src/Menus/`, migrazioni né test.
- Ambiente: la stessa app di prova `/tmp/rw-app` (CI4 4.7.6 + Shield 1.5, modulo via Autoload dal
  repository, quindi col codice del commit in esame), servita su `:8099` (il server era già avviato
  quando ho iniziato e l'ho lasciato così). Database solo `rolewarden_test`; password da `MYSQL_PWD`.
  All'app di prova (non al modulo) ho aggiunto un menu da config `badperm` con permessi non validi.

## File

| File | Contenuto |
|---|---|
| `verify-menu-m3-reverify.py` | i nuovi controlli R1-R6 (riusa gli helper di `verify-menu-m3.py`) |
| `verify-menu-m3-reverify.sh` | runner: aggiunge `badperm` all'app di prova se manca, ripristina la fixture, lancia i controlli |
| `verify-menu-m3-reverify.out.txt` | output completo: controlli sui documenti, 61 controlli R1-R6, suite del primo collaudo rilanciata |

## Esito

| # | Punto | Esito |
|---|---|---|
| 1 | D1 nomi delle tabelle e D2 `url_to()` corretti nei documenti | **PASS** |
| 2a | A1: permesso non valido rifiutato da `MenuItemModel` al salvataggio (insert e update) | **PASS** (vedi A8) |
| 2b | A1: permesso non valido scritto nel database o nel config => voce nascosta, pagina senza errore | **PASS** |
| 2c | A7: JSON dei permessi illeggibile => voce nascosta | **PASS** |
| 2d | A2: slug di menu già usato => `insert()` false con errore su `slug`, nessun errore SQL; update che tiene il proprio slug funziona | **PASS** |
| 2e | A3: i 15 nomi di campo documentati sono quelli accettati e rispettati | **PASS** |
| 2f | A5: `?x` documentato | **PASS** (già funzionante nel primo collaudo, ora in `api.html`) |
| 3 | Nessuna regressione sui 10 punti del primo collaudo | **PASS** (121 + 6 controlli + migrate/rollback, 0 falliti, come prima) |

**Esito complessivo: PASS.** Nessun difetto. Una nuova ambiguità (A8), A4 e A6 restano aperte.

## Prove

### 1. D1 e D2
- `api.html`, testo senza tag: "in the acl_menus and acl_menu_items tables (with the default
  $tablePrefix)". CHANGELOG [Unreleased]: "the new `acl_menus` and `acl_menu_items` tables". Nessuna
  occorrenza residua di `menus and menu_items` senza prefisso in `documentation/*.html` e nel CHANGELOG.
  Tabelle reali in `rolewarden_test`: `acl_menus`, `acl_menu_items`.
- Docblock di `$menus` (`src/Config/RoleWarden.php`, riga 116): "route and params (for url_to())".
  Nessun `route_to` nel docblock né nella sezione menus di `api.html`.
- In più `configuration.html` elenca ora `menus` e `menuMaxDepth` tra le opzioni (seconda parte di A3).

### 2. Comportamento documentato
Menu `rv` creato con `MenuModel`, voci con `MenuItemModel`, utenti cliente, hdadmin, superu (super
admin), operatore e ospite.

- **R4, slug unico (A2).**
  - Un secondo `insert(['slug' => 'rv'])` dà `[false, {"errors": {"slug": "The slug field must contain a unique value."}}]`,
    con HTTP 200, nessuna eccezione e nessun testo SQL. In tabella resta una sola riga.
  - `update($id, ['slug' => 'rv', 'name' => ...])` sul menu stesso dà `true`, e anche un update senza slug.
  - L'update di un altro menu verso `rv` dà false con errore su `slug`.
- **R5, nomi dei campi (A3).**
  - Una `insert` con tutti e 15 i campi documentati (`menu_id, parent_id, type, label, icon, route_name,
    route_params, url, new_tab, permissions, match_mode, guest_only, badge_key, sort, is_active`) viene
    accettata e salvata identica.
  - Nella pagina:
    - `route_name` e `route_params` danno `…/index.php/tickets/7`;
    - `new_tab` dà `target="_blank"`, `icon` dà `data-icon`, `badge_key` dà il badge `5`;
    - `match_mode=all` e `any` funzionano (operatore e hdadmin vedono voci diverse);
    - `guest_only` vale solo per l'ospite;
    - `is_active=0` nasconde la voce;
    - `parent_id` annida la voce e `sort`, cambiato con update, la sposta.
- **R1, rifiuto al salvataggio (A1).**
  - `insert` con permissions `["tickets.*"]`, `["notaslug"]`, `["Tickets.View"]`, `["tickets.view","*"]`
    o `[""]` viene rifiutata. Anche l'update di una voce valida a `["tickets.*"]` viene rifiutato.
  - In tutti i casi nessuna riga è scritta e i permessi già salvati restano invariati.
  - Il rifiuto avviene con un'eccezione:
    `InvalidArgumentException: Menu item permissions must be "area.action" slugs in lowercase, without wildcards.`
    Non viene restituito `false` con un errore di validazione (vedi A8). Il messaggio non contiene SQL.
- **R2, permesso non valido scritto direttamente (A1).**
  - Righe inserite in SQL con `["tickets.*"]`, `["notaslug"]` e `["tickets.view","tickets.*"]`. La cache
    è stata svuotata con una scrittura tramite modello, come documentato.
  - Per cliente, hdadmin e superu la pagina risponde 200, il menu è stampato e le voci non valide mancano.
    Le altre voci restano: anche la voce mista è nascosta, anche al super admin.
  - Lo stesso vale per `rolewarden_menu_tree()` e `forUser()`.
  - Nessun 5xx e nessun testo SQL o `InvalidArgumentException` in pagina, per tutti gli utenti e l'ospite.
- **R6, stesso caso dal config.** Nel menu `badperm`, le voci con `tickets.*` e `notaslug` sono nascoste
  a cliente, hdadmin e superu. Le altre voci si vedono e la pagina risponde 200. Prima di questo commit
  quella pagina andava in 500.
- **R3, JSON illeggibile (A7).** Una riga con `permissions = '{bad json'` è nascosta a tutti, super admin
  compreso. Anche una riga con un JSON valido che non è una lista (`"tickets.view"`) è nascosta.

### 3. Regressione
`verify-menu-m3.sh` rilanciato sul commit in esame: fase main 121 controlli e fase premigration 6
controlli, 0 falliti. Migrate, rollback e un nuovo migrate creano e tolgono `acl_menus` e
`acl_menu_items`. Le osservazioni sono le stesse del primo collaudo (A4 e A6 invariati).

## Difetti

Nessuno.

## Ambiguità di specifica (riportate, non decise)

- **A4 (aperta).** `//evil.example.com/p` è tenuto come scritto. Ora `api.html` lo documenta ("//host/x
  (another site)"), ma il brief lo lascia "da decidere".
- **A6 (aperta).** Il confronto della pagina corrente è esatto sul percorso: `/tickets/42` non marca
  `/tickets`, e la query string è ignorata. Ora è documentato, ma il brief lo lascia "da decidere".
- **A8 (nuova).** Come rifiuta `MenuItemModel` un permesso non valido. `api.html` dice "is refused on
  save"; per lo slug di menu dice invece "fails validation", e infatti `MenuModel` restituisce `false`
  con `errors()`. `MenuItemModel` invece lancia `InvalidArgumentException`, mentre per `type` e
  `match_mode` validava (primo collaudo).
  - Il contratto scritto è rispettato.
  - Però chi chiama il modello, a partire dall'editor M4, deve catturare l'eccezione: se non lo fa,
    la sua pagina va in 500, senza SQL.
  - Due modelli dello stesso modulo segnalano l'input non valido in due modi diversi.
  - Da decidere se uniformare a `false` con un errore su `permissions` e se documentare il meccanismo.
- **A7, residui (non riverificati, non toccati dalla scelta 8).** Per dati scritti direttamente nel
  database:
  - `match_mode = 'xyz'` vale come `any`;
  - `type = 'weird'` viene reso come intestazione;
  - un'etichetta vuota produce un link senza testo.

  Restano da decidere.

## Pulizia

- `rolewarden_test`: snapshot `mysqldump --skip-dump-date --routines` prima, ripristinato alla fine.
  SHA-256 identico prima e dopo, `8f9024d4c28917a2d5981e2331767e9d212b3593a5b889931cd362c3fc6a10a9`,
  con 18 tabelle. `rolewarden` non è stato toccato.
- App di prova e dump fuori dal repository (`/tmp/rw-app`, `/tmp/rw-m3r`). Il server su `:8099` era
  avviato quando ho iniziato ed è rimasto avviato. Il menu `badperm` resta nel config dell'app di prova.
- Ho scritto solo in `tests/Integration/` e la voce in `_AI-LOG.md`. Nessun file di `src/` toccato,
  nessun commit.

## Come rieseguire

```
export MYSQL_PWD=...      # password di root del MariaDB locale
mysqldump -h127.0.0.1 -uroot --skip-dump-date --routines rolewarden_test > snapshot.sql
bash tests/Integration/verify-menu-m3-reverify.sh   # R1-R6
bash tests/Integration/verify-menu-m3.sh            # regressione del primo collaudo
mysql -h127.0.0.1 -uroot rolewarden_test < snapshot.sql
```
