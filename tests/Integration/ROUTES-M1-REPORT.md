# ROUTES-M1 - Collaudo indipendente della schermata Rotte e del servizio `rwRoutes`

- Data: 2026-12-05
- Collaudatore: Claude (Collaudatore ad Hoc, subagente fresco)
- Commit collaudato: `fb13d0a` ("feat(routes): schermata Rotte e servizio rwRoutes (tappa M1)"), branch `claude/project-thread-f1eqqc`
- Fonti lette: `CLAUDE.md`, `docs/BRIEF-v1.3.md` ("Scelte di M1"), `docs/SPEC.md`, `_AI-LOG.md`, README "### Routes",
  CHANGELOG [Unreleased], `documentation/configuration.html` (riga `routes.view`), `documentation/installation.html`,
  `documentation/api.html` (filtro `can`, panel role nel README). Nessun controller, servizio, view, migrazione,
  file di lingua o test esistente aperto.

## Esito: **PASS**. Stato di approvazione: **approvato**

| # | Punto della definizione di fatto | Esito |
|---|---|---|
| 1 | Accesso solo con `routes.view`; migrazione e rollback | PASS |
| 2 | Ogni rotta dell'app, confrontata con `php spark routes` | PASS |
| 3 | Stato Protetta / Solo accesso / Aperta, anche con gruppi e filtri globali | PASS |
| 4 | Filtri per metodo, origine, stato, permesso, ricerca; combinati; valori sconosciuti | PASS |
| 5 | Auto routing segnalato, rotte auto non elencate | PASS |
| 6 | `service('rwRoutes')->all()` uguale alla pagina | PASS |
| 7 | Escape, nessun errore SQL o stack trace, voce di menu solo con il permesso | PASS |
| 8 | Il routing della richiesta e delle successive non cambia | PASS |

Totale: 22 controlli sulle migrazioni e 222 controlli HTTP/CLI, 0 falliti (`verify-routes-m1.out.txt`).
Difetti trovati: **nessuno**.

## Ambiente

- App di prova `/tmp/rw-app-m1` (fuori dal repository): copia dell'app CI4 4.7.6 + Shield del collaudo MENU-M3
  (appstarter, `--prefer-source`), modulo caricato con `'RoleWarden' => '/home/user/rolewarden-ci4/src'` in Autoload e
  cablato a mano come in "Without the wizard". `verify-routes-m1.setup.sh` sostituisce rotte e controller del collaudo
  precedente con quelli di questo collaudo e aggiunge un modulo terzo finto `Acme\Shop` (rotte scoperte da CI).
- `CI_ENVIRONMENT = development` (il caso piu' severo per gli errori a schermo), `csrfProtection = 'session'`.
- Database solo `rolewarden_test`; password solo nel `.env` dell'app di prova e in `MYSQL_PWD`. Snapshot con mysqldump
  all'inizio (SHA-256 `86eee80d708332d6...`), ripristino a fine collaudo: dump **identico** allo snapshot. `rolewarden`
  mai toccato. Server `php spark serve` sulla porta 8098, fermato a fine collaudo.
- Utenti: `plain` (ruolo user), `paneladmin` (admin, ruolo del pannello), `superadm` (super-admin), `negadmin`
  (admin + override negativo `routes.view`), `posonly` (user + override positivo `routes.view`).

Comando unico: `MYSQL_PWD=... bash tests/Integration/verify-routes-m1.sh` (snapshot, setup, installazione da zero,
migrazioni, utenti, controlli HTTP, ripristino e confronto del dump).

## Prove per punto

### 1. Accesso e migrazione

- Installazione da zero come da documentazione (Settings, Shield, RoleWarden in batch separati, seeder): `routes.view`
  esiste ed e' assegnato al solo ruolo `admin` (panel role predefinito); il super-admin passa per regola, senza riga.
- Install 1.2 simulata con `RoleWarden.panelRole = helpdesk-admin`: `migrate -n RoleWarden` esegue solo
  `AddRoutePermissions`, in un batch suo, e da' `routes.view` a `helpdesk-admin`. Con `panelRole = ''` il permesso
  nasce ma nessun ruolo lo riceve (come dice il README).
- `migrate:rollback` di quel batch: nessun errore, `routes.view` rimosso, nessuna riga orfana in
  `acl_role_permissions`, gli altri permessi intatti. Nuova migrazione: stessi conteggi dell'installazione da zero;
  una seconda `migrate` non esegue nulla. Rollback completo di RoleWarden e reinstallazione: nessun errore.
- HTTP: ospite -> 302 a `/login`; `plain` e `negadmin` (override negativo che batte il ruolo) -> 302 al
  `permissionDeniedRedirect` di Shield (`/`), senza tabella; `paneladmin`, `superadm`, `posonly` -> 200.

### 2. Elenco completo

`php spark routes` elenca 99 rotte, la pagina 100: tutte quelle di spark ci sono, con nome, handler e filtri "before"
identici; l'unica in piu' e' `GET __hot-reload` (vedi ambiguita' A1). La colonna permesso/gruppo corrisponde, riga per
riga, ai filtri `can:`, `permission:` e `group:` (anche `can:a,b` con due permessi). Origine: `Application` per
`App\`, closure e viste; `RoleWarden`, `CodeIgniter\Shield` e `Acme\Shop` per i moduli. Il conteggio in testa
("Routes", "Open") corrisponde alle righe.

### 3. Stato

Rotte di prova: Aperta per nessun filtro, `csrf`, filtro dell'app non di accesso, closure, vista, rotta di modulo;
Solo accesso per `session`, `tokens`, `chain`, un filtro dell'app che estende `SessionAuth` di Shield, `session` per
pattern in `$filters`; Protetta per `session + can:`, `can:` da solo, `permission:` di Shield, `group:`, gruppo di
rotte con `can:`, `can:` per pattern in `$filters`, rotta di modulo con `can:`. Lo stato di ogni riga e' coerente
con i suoi filtri (regola del brief). Controprova di comportamento: un ospite raggiunge (200) esattamente le rotte
Aperte e viene fermato su tutte le altre.

Con la configurazione modificata durante il collaudo (poi rimessa com'era):
- `$globals['before']` con `session` ed eccezioni: le rotte non escluse diventano Solo accesso (anche POST), quelle
  escluse restano Aperte, le Protette restano Protette; l'ospite viene davvero fermato.
- `$globals['before']` con `can:everything.view`: le rotte coperte diventano Protette con quel permesso; quelle
  escluse (`login`) restano Aperte.
- `$methods = ['POST' => ['session']]`: le rotte POST risultano Solo accesso, coerente con il comportamento.
- Una rotta aggiunta a `Routes.php` dopo aver visitato la pagina compare alla visita successiva (nessuna lista
  vecchia in cache).

### 4. Filtri

`method` (GET, POST, PUT, DELETE, PATCH), `origin` (app, RoleWarden, CodeIgniter\Shield, Acme\Shop), `status`
(protected, login, open: le tre insieme coprono tutte le righe), `permission` (tickets.view, grp.view, users.view,
routes.view) e `q` su percorso, nome e handler danno esattamente le righe attese; combinazioni di cinque filtri
danno la riga attesa; i valori scelti restano selezionati nel modulo. Valori sconosciuti o malformati (`FOO`, origine
inesistente, `bogus`, permesso inesistente o non valido, array `method[]=`, `q[]=`, `q` di 5000 caratteri, `%00`,
`' OR 1=1 --`, HTML): pagina sempre 200, nessun errore a schermo, valori riflessi con escape.

### 5. Auto routing

Con `$autoRoute = true` la pagina mostra "Auto routing is on: pages reached through it are not listed here, and
nothing guarantees they are protected."; il controller `App\Controllers\Autox` raggiungibile solo in auto routing
(`GET /autox` -> 200) non e' elencato e il numero di righe resta lo stesso. Rimesso a `false`, l'avviso sparisce e
`/autox` torna 404.

### 6. Servizio

`service('rwRoutes')->all()` chiamato da una rotta dell'app restituisce le stesse 100 voci della pagina, nello stesso
ordine, con nome, handler, filtri, permessi, gruppi, stato e origine identici. Da un comando spark
(`collaudo:rwroutes`) restituisce le stesse voci tranne `__hot-reload` (A1). Chiavi di ogni voce: `method`, `path`,
`name`, `handler`, `origin` (`app` o namespace), `filters`, `permissions`, `groups`, `status`
(`protected`/`login`/`open`).

### 7. Escape, errori, barra laterale

Nome di rotta `x"<script>alert(1)</script>`, argomento di filtro `can:esc.x"><svg onload=alert(3)>` e
`noop:<img src=x onerror=alert(2)>`: nell'HTML compaiono solo in forma escapata (anche nell'`<option>` del filtro per
permesso, che funziona con quel valore). In nessuna risposta del collaudo compaiono SQLSTATE, eccezioni, stack trace
o percorsi di file. La voce "Routes" della barra laterale c'e' per paneladmin, superadm e posonly, e manca per
negadmin (che apre il pannello ma ha l'override negativo).

### 8. Routing dopo la schermata

Dopo aver aperto la pagina (anche con `method=POST` o `method=PUT&status=open`), POST, PUT, DELETE, PATCH e
`match(['GET','POST'])` rispondono 200 col contenuto giusto, una GET su una rotta solo POST resta 404. Dentro una
richiesta POST, `all()` lascia il verbo della collezione condiviso a `post` e `route_to()` di una rotta POST funziona
ancora dopo la chiamata; la lista ottenuta da una richiesta POST e' identica a quella da GET. Anche con auto routing
attivo le POST funzionano dopo la pagina.

## Difetti

Nessuno.

## Ambiguita' di specifica (non decise)

- **A1 - `__hot-reload` e la "stessa lista" fuori dalla richiesta.** In `development` CodeIgniter 4.7 registra la
  rotta `GET __hot-reload` solo nelle richieste web. La pagina e `all()` dentro una richiesta la elencano (Aperta,
  origine "Application"), `php spark routes` e `all()` da un comando no. Il README promette "as `php spark routes`
  does" e "the same list in code": da decidere se la rotta del framework vada nascosta o etichettata con un'altra
  origine, e se `all()` debba dare la stessa lista anche da CLI.
- **A2 - Contratto di `all()` non documentato.** README e CHANGELOG dicono solo "the same list in code". Forma delle
  voci, valori di `status` (`login` per "Sign-in only"), `origin` (`app` contro l'etichetta "Application"), ordine e
  `path` come espressione regolare di CI (`grp/b/([0-9]+)`) non sono scritti da nessuna parte. Servira' all'editor dei
  menu (M4): conviene fissarlo in `api.html`.
- **A3 - Valori dei filtri sconosciuti.** Un valore sconosciuto di `method`, `origin`, `status` o `permission` (o un
  array) viene ignorato e la pagina mostra tutte le rotte senza segnalarlo; `method=post` in minuscolo e' trattato
  come sconosciuto, mentre `q` non distingue maiuscole e minuscole. Comportamento ragionevole ma non specificato
  (alternative: lista vuota, avviso).
- **A4 - Filtri per metodo (`$methods`).** La definizione di fatto cita gruppi di rotte e filtri globali per pattern;
  la pagina conta anche `$globals` e `$methods`, coerente con `spark routes` e con il comportamento reale. Lo segnalo
  solo perche' README e brief non lo dicono.

## File

- `tests/Integration/verify-routes-m1.sh` - esecuzione completa (snapshot, setup, migrazioni, utenti, HTTP, ripristino)
- `tests/Integration/verify-routes-m1.setup.sh` - preparazione dell'app di prova `/tmp/rw-app-m1`
- `tests/Integration/verify-routes-m1.migrations.sh` - punto 1, migrazione e rollback
- `tests/Integration/verify-routes-m1.py` - controlli HTTP e CLI (punti 1-8, fasi B e C con config modificata)
- `tests/Integration/verify-routes-m1.out.txt` - output dell'esecuzione completa
- Nota per chi rilancia: `php spark serve` tiene l'opcache con `revalidate_freq=2` e mtime al secondo; lo script
  sposta in avanti l'mtime dei file di config che modifica e aspetta 3 s, altrimenti il server usa la versione
  vecchia (in una prima esecuzione una config rimessa a posto nello stesso secondo restava attiva nel server e
  bloccava i login: era un difetto dello script di collaudo, non del modulo). Gli accessi sono uno per utente.
