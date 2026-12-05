# Collaudo MENU-M3: menu filtrati per permesso

- Data: 2026-12-05, Collaudatore ad Hoc (subagente Claude fresco)
- Oggetto: commit `de8e984` sul branch `claude/project-thread-f1eqqc` ("feat(menus): menu dell'applicazione filtrati per permesso (tappa M3)")
- Metodo: collaudo in nero. Ho letto solo `CLAUDE.md`, `docs/BRIEF-v1.3.md`, `docs/SPEC.md`, `_AI-LOG.md`,
  la sezione `menus` di `documentation/api.html`, `documentation/installation.html`, la voce [Unreleased]
  del CHANGELOG e i docblock di `$menus` / `$menuMaxDepth`. Non ho aperto controller, model, view,
  servizi, `src/Menus/`, migrazioni né test esistenti. Nota di trasparenza: ho dato un'occhiata anche
  a `documentation/configuration.html` (non in elenco) solo per lo schema "estendi la classe in
  `app/Config/RoleWarden.php`", che `api.html` dà già per scontato. I nomi delle colonne delle due
  tabelle li ho ricavati con `DESCRIBE` sul database, perché la documentazione non li dice (vedi A3).
  I nomi di file nelle stack trace di sviluppo (es. `src/Menus/Menus.php`) li ho visti solo nelle
  risposte HTTP. Non ho aperto quei file.
- Ambiente: app CI4 4.7.6 + Shield 1.5 creata da zero in `/tmp/rw-app` (fuori dal repository), con il
  modulo caricato dalla riga di Autoload `'RoleWarden' => '/home/user/rolewarden-ci4/src'`, cablata a
  mano come in "Wiring by hand". Servita con `php spark serve --port 8099` in `CI_ENVIRONMENT=development`
  (la debug toolbar è spenta per leggere l'HTML). Database solo `rolewarden_test` su MariaDB locale.
  La password è passata da `MYSQL_PWD` e scritta solo nel `.env` dell'app di prova.
- Scenario helpdesk: permessi `tickets.view|create|assign` e `reports.view` più quelli del modulo. Ruoli:
  - Cliente: view, create.
  - Operatore: view, assign, users.view.
  - Helpdesk admin: tutto il ticketing più reports.view, users.view, users.edit e roles.view.

  Utenti:
  - `cliente`, `operatore`, `hdadmin`: uno per ruolo.
  - `superu`: super-admin, con override negativo su reports.view.
  - `inactiveu`: hdadmin, disattivato durante il test.
  - `overrideu`: hdadmin con override negativo su tickets.view.

  Accesso con il form di Shield (`/login` con CSRF) e cookie jar.

## File

| File | Contenuto |
|---|---|
| `verify-menu-m3.setup.sh` | costruisce l'app di prova: config dei menu, rotte, controller di prova, utenti e ruoli, fixture |
| `verify-menu-m3.py` | i controlli HTTP: fase `main` (punti 1-9) e fase `premigration` (punto 10) |
| `verify-menu-m3.sh` | runner: ripristina la fixture, lancia le fasi e prova migrate e rollback |
| `verify-menu-m3.out.txt` | output completo dell'ultima esecuzione: **127 controlli + migrazioni, 0 falliti** |

Il controller di prova `T` dell'app (non del modulo) espone solo chiamate all'API pubblica:
- `rolewarden_menu()` e `rolewarden_menu_tree()`;
- `service('rwMenu')->forUser()` e `registerBadge()`;
- le operazioni `insert`, `update` e `delete` di `MenuModel` e `MenuItemModel`;
- `service('rolewarden')->forgetRole()`, `forgetUser()` ed `explain()`.

## Esito per punto

| # | Punto della definizione di fatto | Esito |
|---|---|---|
| 1 | Tre utenti, tre menu diversi; ospite solo `guestOnly` | **PASS** |
| 2 | match any/all, figli del genitore nascosto, intestazioni, separatori, `active => false`, profondità | **PASS** |
| 3 | Rotta inesistente / `javascript:` nascoste; indirizzi relativi, `/x`, `#x`, https, mailto; `newTab` | **PASS** |
| 4 | Pagina corrente: `aria-current="page"`, `is-current`, genitori `is-open` | **PASS** |
| 5 | Badge con `registerBadge()`; 0 / null / '' non mostrano nulla | **PASS** |
| 6 | Menu nel database con i modelli, vince sul config; scrittura visibile alla richiesta dopo; cambio permessi subito | **PASS** |
| 7 | `rolewarden_menu_tree()`, `forUser()`; slug sconosciuto => stringa vuota | **PASS** |
| 8 | Escape di etichette, nome del menu e indirizzi; nessun errore SQL a schermo | **PASS** |
| 9 | Super admin vede tutte le voci con permessi; utente disattivato no | **PASS** |
| 10 | `migrate -n RoleWarden` crea le due tabelle, il rollback le toglie; senza tabelle i menu da config funzionano | **PASS** |

**Esito complessivo: PASS.** Nessun difetto contro i contratti pubblici. Restano due difetti di
documentazione minori (D1, D2) e sette ambiguità di specifica (A1-A7) da decidere, non decise qui.

## Prove principali (estratti da `verify-menu-m3.out.txt`)

### 1. Utenti diversi, menu diversi
Menu `helpdesk` da config su `/page`, stessa vista per tutti:
- cliente: `["Tickets", "New ticket", "---", "Help"]`
- operatore: `["Tickets", {"H:Desk": ["Queue"]}, "---", "Help"]`
- hdadmin: `["Tickets", "New ticket", {"H:Desk": ["Queue", {"Reports": ["Monthly"]}]}, "---", {"H:Admin": ["Users", "Roles"]}, "---", "Help"]`
- ospite: `["Sign in"]`. Nessun utente collegato vede "Sign in".
- Menu `guests`, ospite: `["H:G-heading-noperm", "G-guest", "---", "G-guest2", {"H:G-heading-guestonly-children": ["G-guest3"]}]`.
  Restano visibili le intestazioni e i separatori senza permessi. Spariscono la voce senza permessi
  e l'intestazione con permessi.
- Lo stesso menu con hdadmin: `["G-noperm"]`.

### 2. Regole di struttura
- `match => all` (users.view + users.edit): "Users" c'è per hdadmin, manca per l'operatore che ha
  solo users.view. `match => any` su "Roles" funziona.
- L'intestazione "Admin" sparisce quando nessun figlio è visibile.
- Menu `dividers`, con separatori in testa, doppi, attorno a voci nascoste e in coda: `["DA", "---", "DC"]`.
- Menu `headings`, con il caso giusto per ogni regola:
  `["H:H2-empty-followed-by-visible", "HV", "---", "HW", {"H:H5-children-one-visible": ["HC2"]}]`.
- Menu `parents`: i figli spariscono sia sotto un genitore senza permesso sia sotto `active => false`
  (voce e intestazione). Resta solo `[{"P-visible": ["P-visible-child"]}]`.
- Profondità: L1 > L2 > L3 > L4 dà `[{"L1": [{"L2": ["L3"]}]}]` e non c'è nessun `data-level` oltre 3.
  Con `rolewarden.menuMaxDepth = 2` in `.env` dà `[{"L1": ["L2"]}]`.

### 3. Indirizzi
| Voce | Risultato |
|---|---|
| `admin/users` | `http://127.0.0.1:8099/index.php/admin/users` |
| `/abs/path`, `#frag`, `?q=1`, https, http, `mailto:`, `tel:` | tenuti come scritti |
| `javascript:` (anche `JaVaScRiPt:`, con spazio iniziale, con tab interno), `data:`, `vbscript:`, `ftp:` | nascosti |
| rotta inesistente, rotta con parametro mancante o non valido (`tickets/(:num)` con `abc`) | nascosti |
| rotta con params `[42]` | `.../index.php/tickets/42` |

`newTab` produce `target="_blank" rel="noopener noreferrer"`. Senza `newTab` non c'è nessun `target`.

### 4. Pagina corrente
- Su `/reports/monthly`, "Monthly" ha `is-current` e `aria-current="page"`, ed è l'unica voce corrente.
  "Reports" e l'intestazione "Desk" hanno `is-open`, "Tickets" no.
- La voce `url` `admin/users` è corrente sulla sua pagina e l'intestazione "Admin" è aperta.
- La rotta con params è corrente su `/tickets/42`.
- Catena a tre livelli: L3 corrente, L2 e L1 aperti.

### 5. Badge
- 5 mostra `5`; `'new'` mostra `new`; `'<b>x</b>'` è mostrato escapato.
- 0, null, '' e una chiave non registrata: nessun elemento `rw-menu-badge`, la voce resta.
- La callback riceve l'id dell'utente collegato (`u1`).

### 6. Database
- `MenuModel::insert(['slug' => 'shared', ...])` più le voci con `MenuItemModel` (permissions e
  route_params come array PHP, salvati come JSON). Il menu salvato vince su quello da config con lo
  stesso slug, anche per il nome.
- Le voci salvate rispettano permessi, `match_mode=all`, `guest_only`, `is_active=0`, il rifiuto di
  `javascript:`, badge, `new_tab`, figli tramite `parent_id` e l'escape dell'etichetta.
- `update` sulla voce e sul menu, `delete` della voce: visibili alla richiesta successiva.
- Un UPDATE diretto in SQL non si vede finché un'altra scrittura tramite modello non svuota la cache,
  come documentato.
- Permesso `tickets.assign` tolto all'operatore, più `forgetRole()` come documentato per le scritture
  dirette: alla richiesta successiva spariscono sia la voce dal database sia "Queue" dal config.
  Ridato il permesso, tornano subito.
- Un menu solo nel database viene stampato. Cancellato il menu salvato, torna quello da config, e le
  sue voci vengono cancellate in cascata (0 orfani).

### 7. API
- `rolewarden_menu_tree('helpdesk')` per l'operatore restituisce Tickets, Desk (con il figlio Queue),
  divider, Help.
- Slug sconosciuto: `rolewarden_menu()` dà `''` con HTTP 200; `rolewarden_menu_tree()` dà `[]`.
- `forUser($entity, 'helpdesk')` chiamato da un ospite dà le voci di hdadmin. Accetta anche l'id intero.
- `['view' => 'App\Views\nav']` riceve `$menu` (slug, nome, descrizione) e `$items`.
- Un'etichetta scritta come chiave di lingua (`Menu.tickets`) viene tradotta.

### 8. Escape e SQL
- Nome del menu `<script>alert("name")</script>`: escapato in `aria-label`.
- Etichetta `<script>...`: escapata.
- href `/x?a="onmouseover="alert(1)` e `/y'onclick='alert(3)`: nessun attributo iniettato.
- Icona `"><img ...>`: escapata in `data-icon`.
- Nessun `<script>`, `<img>` o `<i>` dentro i `<nav>`.
- Nessun testo SQL e nessun 5xx nelle risposte dei 6 utenti e dell'ospite.
- Prove extra con colonne delle tabelle rinominate: HTTP 500 senza testo SQL. In sviluppo appare
  `ErrorException: Undefined array key`; in produzione la pagina "Whoops!" generica.

### 9. Super admin, disattivato, override
- `superu`: menu completo tranne "Reports", che il suo override negativo su reports.view nega (la
  regola 6 di precedenza vale anche nei menu). Vede anche le voci con un permesso che non esiste
  (`nobody.has`).
- `inactiveu` con `users.active = 0` e `forgetUser()`: `explain()` dà `rule: inactive`. Il menu HTTP
  e `forUser()` mostrano solo `["Help"]`, la voce senza permessi.
- `overrideu`: "Tickets" sparisce per l'override negativo.

### 10. Migrazioni
- Senza le tabelle (`DROP` delle due tabelle e della riga in `migrations`, cache svuotata):
  - l'accesso funziona e il menu da config si vede per hdadmin e per l'ospite;
  - `rolewarden_menu_tree()` funziona;
  - uno slug presente solo nel database dà `''` con HTTP 200;
  - `/rolewarden` non dà 5xx;
  - nessun testo SQL.
- `php spark migrate -n RoleWarden` crea `acl_menus` e `acl_menu_items` (batch 4).
- `php spark migrate:rollback -b 3 -f` toglie le due tabelle e lascia le altre `acl_`. Un nuovo
  `migrate` le ricrea.

## Difetti

Nessun difetto di comportamento contro la documentazione pubblica. Due difetti di documentazione minori:

- **D1 (documentazione).** `documentation/api.html` ("stored in the database, in the menus and
  menu_items tables") e la voce [Unreleased] del CHANGELOG ("the new `menus` and `menu_items`
  tables") nominano tabelle che non esistono. Le tabelle sono `acl_menus` e `acl_menu_items`, con il
  prefisso, come vogliono il brief (scelta 2) e la SPEC. Chi scrive una query diretta seguendo la doc
  sbaglia tabella.
  - Riproduzione: `SHOW TABLES LIKE '%menu%'` dopo `php spark migrate -n RoleWarden`.
- **D2 (documentazione).** Il docblock di `$menus` in `src/Config/RoleWarden.php` dice
  "route and params (for route_to())". `api.html` e il brief (scelta 4) dicono `url_to()`, e
  l'indirizzo prodotto è completo (`http://127.0.0.1:8099/index.php/tickets/42`), quindi è
  `url_to()`. Il docblock va allineato.

## Ambiguità di specifica (da decidere, non decise qui)

- **A1. Slug di permesso non valido in una voce: pagina in errore.** Una voce con `permissions`
  `['tickets.*']` o `['notaslug']` fa lanciare `InvalidArgumentException` a `rolewarden_menu()` per
  ogni utente collegato, e la pagina intera va in 500. È coerente con "checks never accept
  wildcards". Però `MenuItemModel::insert` accetta questi valori senza errori, mentre valida `type`
  e `match_mode`. Così una sola voce salvata male (per esempio dal futuro editor M4) rompe tutte le
  pagine che stampano quel menu. Da decidere tra:
  - rifiutarla nel modello;
  - nasconderla e scrivere nel log;
  - lasciare l'eccezione.
- **A2. Errori del database propagati dai modelli.** `MenuModel::insert` con uno slug già esistente
  non ha una regola di validazione: lancia `DatabaseException: Duplicate entry 'edge' for key 'slug'`.
  Se il chiamante non la cattura, in sviluppo il testo SQL finisce a schermo, contro la regola
  "mai errori SQL a schermo, in nessun ambiente". Uno slug malformato invece viene rifiutato dalla
  validazione. Da decidere se i modelli debbano validare l'unicità dello slug.
- **A3. Campi dei modelli non documentati.** `api.html` dice solo "through MenuModel and
  MenuItemModel (permissions and route_params as PHP arrays)". I nomi dei campi differiscono dalle
  chiavi del config e un acquirente deve leggerli dal database:
  - `route_name`, `route_params`, `match_mode`, `guest_only`, `badge_key`, `is_active`, `new_tab`,
    `sort`, `parent_id`, `menu_id`, contro `route`, `params`, `match`, `guestOnly`, `badge`,
    `active`, `newTab`.

  Inoltre né `api.html` né `configuration.html` elencano `menus` e `menuMaxDepth` tra le opzioni.
- **A4. Indirizzo protocol-relative.** `//evil.example.com/p` "inizia con `/`" e viene tenuto come
  scritto, ma è un link a un altro host. Da decidere se trattarlo come un indirizzo assoluto
  ammesso o come un percorso.
- **A5. `?x` non documentato.** Il brief (scelta 5) ammette i percorsi che iniziano con `?`, e
  funzionano; `api.html` cita solo `/x`, `#x` e gli schemi. Documentarlo o no.
- **A6. Pagina corrente.**
  - Su `/tickets/42` la voce "Tickets" (`/tickets`) non è né corrente né aperta: il confronto è
    esatto, non per prefisso.
  - Su `/tickets?page=2` "Tickets" è corrente: la query string viene ignorata.

  Nessuna delle due cose è specificata.
- **A7. Dati incoerenti scritti direttamente nel database.** Sono casi fuori dai modelli, quindi
  fuori dal contratto, ma vanno decisi:
  - `permissions` con JSON non valido viene trattato come "nessun permesso", e la voce si mostra a
    tutti gli utenti collegati. Fallisce aperto.
  - `match_mode = 'xyz'` vale come `any`.
  - `type = 'weird'` viene reso come intestazione.
  - Una voce con `parent_id` uguale al proprio id non si mostra, senza loop.
  - Un'etichetta vuota, accettata anche dal modello, produce un link senza testo.

  Da decidere se debbano fallire chiusi.

Osservazioni minori, non ambiguità:
- un menu in cui l'ospite non ha voci visibili non stampa niente (nemmeno un `<nav>` vuoto), coerente
  con "unknown slug => stringa vuota";
- in produzione l'errore A1 mostra la pagina "Whoops!" generica, senza dettagli.

## Pulizia

- `rolewarden_test`: snapshot iniziale con `mysqldump --skip-dump-date --routines`, ripristinato a fine
  collaudo. Il dump finale ha lo stesso SHA-256 dell'iniziale
  (`21db17641c392c48d35a74ef148218fd117f877ba9340435e6cadb644ea865ae`) e ci sono di nuovo 18 tabelle.
- `rolewarden` non è stato toccato.
- Server fermato. L'app di prova e i dump restano in `/tmp/rw-app` e `/tmp/rw-m3`, fuori dal repository.
- Scritto solo in `tests/Integration/`, più la voce in `_AI-LOG.md`. Nessun file di `src/` toccato,
  nessun commit.

## Come rieseguire

```
export MYSQL_PWD=...            # password di root del MariaDB locale
mysqldump -h127.0.0.1 -uroot --skip-dump-date --routines rolewarden_test > /tmp/rw-m3/snapshot-before.sql
bash tests/Integration/verify-menu-m3.setup.sh      # crea /tmp/rw-app, avvia il server su :8099, scrive la fixture
bash tests/Integration/verify-menu-m3.sh            # 127 controlli + migrazioni
# poi: fermare il server e ripristinare snapshot-before.sql
```
