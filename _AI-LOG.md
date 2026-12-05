# AI Collaboration Log - rolewarden-ci4

> File di coordinamento tra AI diverse che lavorano sullo stesso progetto.
> Ogni agente legge questo file prima di iniziare una sessione e scrive una voce prima di terminare.

---

## Stato corrente (lock)

**In lavorazione:** nessuno
**Agente:** -
**Dalle:** -
**Scope:** -

Regola: se trovi "In lavorazione" diverso da "nessuno" e il tuo scope si sovrappone a quello indicato, fermati e segnala all'utente invece di procedere. Se non si sovrappone, puoi lavorare in parallelo ma aggiorna comunque questa sezione aggiungendo il tuo intervento.

Quando inizi una sessione, aggiorna questi campi. Quando finisci, riporta "In lavorazione" a "nessuno" e aggiungi la voce corrispondente nel log sotto.

---

## Log interventi

Formato di ogni voce:

```
### [YYYY-MM-DD HH:MM] - Nome agente
- Tipo: feature | fix | refactor | review | setup | docs
- Scope: file o moduli toccati
- Cosa ho fatto: descrizione breve
- Stato: completato | parziale | bloccato
- Note per il prossimo: eventuali avvisi, TODO lasciati, decisioni prese
```

---

<!-- Aggiungi le nuove voci qui sotto, in ordine cronologico crescente -->

### [2026-09-20 22:52] - Claude
- Tipo: setup
- Scope: `composer.json`, `.gitignore`, `.gitattributes`, `phpunit.xml.dist`, `README.md`, `CLAUDE.md`, `AGENTS.md`, `_AI-LOG.md`, `docs/`, albero `src/` e `tests/`
- Cosa ho fatto: scheletro iniziale del pacchetto (M0 parziale) su progetto PhpStorm vuoto, nessun codice PHP scritto; specifica e brief esportati in `docs/SPEC.md` e `docs/BRIEF-MVP.md` perche' gli agenti non possono aprire i documenti su claude.ai
- Stato: parziale
- Note per il prossimo: restano da fare, sempre dentro M0, il `composer install`, la creazione dell'app CI4 di prova come cartella sorella `../rolewarden-app-test` con `composer create-project codeigniter4/appstarter` e l'aggancio del modulo come repository di tipo path (tenuta fuori dal pacchetto per evitare che il symlink in `vendor/` punti alla propria cartella genitrice), piu' l'inizializzazione di git. Due vincoli in `composer.json` sono da verificare al primo `composer update`: `codeigniter4/shield: ^1.2`, da fissare sull'ultima stabile e da registrare come intervallo supportato, e `phpunit/phpunit: ^11.5`, che potrebbe non combaciare con quanto richiede CI4 4.5 (in tal caso allargare a `^10.5 || ^11.5`). Nessun file PHP e' stato creato: `src/` contiene solo cartelle con `.gitkeep`.

### [2026-09-20 23:10] - Claude
- Tipo: docs
- Scope: `docs/SPEC.md`
- Cosa ho fatto: aggiunta alla specifica la sezione sull'ambiente della demo pubblica su rolewarden.com (reset periodico dei dati, isolamento verso l'esterno, noindex, ambiente di test separato dalla demo) e riallineata la copia locale all'originale su Claude
- Stato: completato
- Note per il prossimo: il lavoro su staging, deploy e test e' rinviato di proposito. Si imposta quando l'MVP e' verificato, prima di iniziare la v1.0, e prima della pubblicazione dell'item: provare gli aggiornamenti direttamente sulla demo che i compratori guardano non e' accettabile. Nessuna infrastruttura da predisporre adesso.

### [2026-09-20 23:13] - Claude
- Tipo: setup
- Scope: `docker-compose.yml`, `docker/mariadb/init/01-databases.sql`, `.gitattributes`, `README.md`
- Cosa ho fatto: ambiente database locale in Docker (MariaDB 11 con `rolewarden` e `rolewarden_test`, piu' Adminer), escluso dal pacchetto distribuito via export-ignore
- Stato: completato
- Note per il prossimo: solo il database sta in container, PHP e Composer girano sull'host. Porte sovrascrivibili con `DB_PORT` e `ADMINER_PORT`. Le credenziali sono volutamente banali perche' lo stack non e' mai esposto: se un giorno serve raggiungerlo da fuori, vanno cambiate prima.

### [2026-09-20 23:22] - Claude
- Tipo: fix
- Scope: `composer.json`
- Cosa ho fatto: rimosso `codeigniter4/devkit` dalle dipendenze di sviluppo e sostituito con php-cs-fixer, phpstan e phpunit diretti
- Stato: completato
- Note per il prossimo: devkit fino alla v1.2.3 vincola PHPUnit a ^9.3 || ^10.5.16, incompatibile con il nostro ^11.5; la v1.3.0 richiede `roave/security-advisories dev-latest` e imporrebbe `minimum-stability: dev` su tutto il pacchetto. Nessuna delle due e' accettabile per un pacchetto venduto, quindi gli strumenti sono richiesti direttamente. Restano da aggiungere i file di configurazione `.php-cs-fixer.dist.php` e `phpstan.neon.dist`, che devkit avrebbe portato con se': vanno scritti in M0.

### [2026-09-20 23:25] - Claude
- Tipo: setup
- Scope: `composer.json`, `docs/SPEC.md`, `docs/BRIEF-MVP.md`
- Cosa ho fatto: primo `composer update` riuscito; fissato l'intervallo di versioni Shield supportate a `^1.4` e riallineati i due documenti
- Stato: completato
- Note per il prossimo: versioni risolte al 20 settembre 2026, cioe' Shield v1.4.1, CodeIgniter v4.7.4, PHPUnit 11.5.56, PHPStan 2.2.14, php-cs-fixer 3.95.26. Il vincolo su Shield era `^1.2` ed e' stato alzato a `^1.4` perche' si dichiara supportato solo cio' che viene collaudato davvero; serve un `composer update` per riallineare il lock. M0 non e' ancora chiusa: mancano l'app CI4 di prova, i file di configurazione di phpstan e php-cs-fixer, e il primo commit.

### [2026-09-20 23:30] - Claude
- Tipo: setup
- Scope: `phpstan.neon.dist`, `.php-cs-fixer.dist.php`, `.gitignore`, app di prova `../rolewarden-app-test`
- Cosa ho fatto: aggiunti i file di configurazione di phpstan (livello 5) e php-cs-fixer (PSR-12); configurato il `.env` dell'app di prova con `CI_ENVIRONMENT = development` e `app.baseURL` su porta 8000; verificato che il modulo e' agganciato via repository path, che Shield e' installato e che il login funziona
- Stato: completato
- Note per il prossimo: M0 e' chiusa tranne il primo commit. Lo stack locale e' Docker per il solo database (MariaDB 11, database `rolewarden` e `rolewarden_test`), PHP e Composer sull'host, `php spark serve --port 8000` perche' la 8080 e' occupata sulla macchina dell'autore. Il vincolo Shield e' stato alzato a `^1.4` dopo che il lock era gia' stato scritto: serve un `composer update` nel modulo per riallinearlo. Lo stile e' PSR-12 semplice e non `codeigniter4/coding-standard`, che sarebbe piu' idiomatico per CI4 ma aggiunge dipendenze di sviluppo: decisione da riportare all'autore prima di cambiarla. Prossima tappa M1, migrazioni e seed, partendo da `docs/BRIEF-MVP.md`.

### [2026-09-20 23:50] - Claude
- Tipo: feature
- Scope: `src/Config/RoleWarden.php`, `src/Database/Migrations/` (5 file), `src/Database/Seeds/RoleWardenSeeder.php`
- Cosa ho fatto: tappa M1. Cinque migrazioni reversibili (roles, permissions, role_permissions, user_roles, user_permissions), prefisso da `RoleWarden::$tablePrefix` (default `acl_`, override da `.env` `rolewarden.tablePrefix` o da `app/Config/RoleWarden.php`), nome della tabella utenti letto da `config('Auth')->tables['users']`. Seeder idempotente (per slug): ruoli `super-admin` (is_super_admin), `admin`, `user`, tutti `is_system`; 12 permessi `users.{view,create,update,delete,activate}`, `roles.{view,create,update,delete,assign}`, `permissions.{view,override}`; `admin` li riceve tutti, gli altri nessuno. Verificato sull'app di prova: migrate --all scopre il namespace, seed due volte = stessi conteggi (3/12/12), rollback lascia solo tabelle Shield + `migrations`, prefisso `xx_` funziona e si annulla, phpstan ok, php-cs-fixer ok su `src/`.
- Stato: completato (in attesa di Codex)
- Note per il prossimo: scelte non nella spec, da confermare e riportare nell'originale su Claude: (1) colonna `acl_roles.is_super_admin`, non nell'elenco colonne ma la spec dice "flag sul ruolo"; (2) contenuto del seed, la spec non lo elenca; (3) `acl_roles.slug` unique anche sui ruoli con `deleted_at`, quindi lo slug di un ruolo cancellato non si riusa; (4) `user_permissions.granted` 1/0, PK composte sulle tabelle ponte, nessuna colonna `id` li'. Il seeder si lancia con `spark db:seed "RoleWarden\Database\Seeds\RoleWardenSeeder"`, il comando di setup che lo concatena non c'e' ancora. Il prefisso va deciso prima di migrare: cambiarlo dopo non rinomina le tabelle. Non ancora fatto: `composer update` nel modulo per il lock Shield `^1.4`; `php-cs-fixer` su `.php-cs-fixer.dist.php` stesso segnala differenze (file M0, non toccato). Nessun commit fatto.

### [2026-09-20 23:48] - Codex
- Tipo: review
- Scope: `tests/Integration/verify-m1.php`, `tests/Integration/verify-m1.ps1`, `tests/Integration/m1-output.txt`, `tests/Integration/M1-REPORT.md`
- Cosa ho fatto: verifica indipendente M1 sul commit `80a60ba`, senza aprire implementazione, config del modulo o seeders. Script Spark/MariaDB riproducibili contro specifica e criteri espliciti dell'utente; entrambi i prefissi, dotenv, seed, vincoli, cancellazioni, rollback e failure paths development/production. 55 controlli: 47 PASS, 8 FAIL (due problemi ripetuti). App temporanea nel repository con dipendenze della app sorella; rolewarden_test inizialmente vuoto ripristinato, app temporanea rimossa, .env originale della app sorella mai modificato.
- Stato: completato (M1 non approvata)
- Note per il prossimo: report e output completi in tests/Integration. Errori SQL visibili anche in produzione e exit code 0 sui fallimenti. `migrate:rollback -n RoleWarden` non isola il namespace: help espone solo -b/-f, rollback di ultimo batch; installazione fresca --all elimina anche Shield/Settings, mentre Shield in batch precedente viene preservato. Remigrazione riuscita con entrambi i prefissi. Ambiguita' da risolvere nella specifica: baseline Settings/batch del rollback, enforcement dominio granted (2 accettato dal DB), semantica eliminazione padre, riuso slug dopo soft delete, contratto schema/seed da allineare ai requisiti concordati. Nessuna correzione al modulo e nessun commit.

### [2026-09-21 00:10] - Claude
- Tipo: fix
- Scope: `README.md`, `_AI-LOG.md`
- Cosa ho fatto: chiuso D2 della verifica di Codex. Documentato in README il rollback per batch e l'installazione in passi separati. Correzione alla mia voce M1 delle 23:50: il comando `migrate:rollback -n RoleWarden` che avevo indicato come verificato NON isola il namespace; nel mio test funzionava solo perche' Shield e Settings stavano nel batch 1 e RoleWarden nel 2. Procedura corretta verificata su `rolewarden_test`: `migrate -n` separato per Settings, Shield e RoleWarden (batch 1, 2, 3), poi `migrate:rollback -b 2` toglie solo RoleWarden e lascia Shield e Settings; `-b 0` toglie tutto.
- Stato: completato per D2. D1 (dettagli del database a schermo sui fallimenti da riga di comando, exit code 0) e le ambiguita' della spec restano aperti in attesa di decisione dell'autore.
- Note per il prossimo: incidente durante la verifica: un override del database via variabile d'ambiente non ha avuto effetto e `migrate:rollback -b 2` e `-b 0` sono girati per errore sul database `rolewarden` invece che su `rolewarden_test`, cancellando tutte le tabelle. Ripristinati con `migrate --all` e il seed (3 ruoli, 12 permessi). Dati persi: nessuno noto oltre a eventuali utenti di prova di M0 (la tabella `users` ora e' vuota; se serve il login di prova, va ricreato). Per usare un altro database negli script di prova modificare `.env` con backup, non le variabili d'ambiente. Il `.env` e' stato riportato com'era. I file di Codex in `tests/Integration/` non sono ancora committati.

### [2026-09-21 00:25] - Claude
- Tipo: docs
- Scope: `_AI-LOG.md` (nessun file di codice, `docs/SPEC.md` non toccato)
- Cosa ho fatto: decisioni su D1 e sulle ambiguita' della verifica M1, delegate dall'autore ("decidi tu"). Da riportare nell'originale della specifica su Claude e poi riesportare in `docs/`. Nessuna modifica allo schema.
  1. D1, errori a schermo. La regola "mai errori SQL a schermo" vale per le risposte HTTP, cioe' quello che vede l'utente finale, ed e' verificata da M5 in poi (voce della definizione di fatto). I comandi `spark` girano sotto il controllo dello sviluppatore e mostrano la diagnostica del framework, che il modulo non intercetta ne' riscrive; l'exit code 0 e' anch'esso del framework. Vincolo per il codice del modulo: non cattura mai un'eccezione del database per stamparla. ATTENZIONE: e' una lettura piu' stretta del testo attuale ("in nessun ambiente e in nessun percorso"), quindi e' uno scostamento da confermare esplicitamente dall'autore.
  2. Rollback. "Senza residui" significa nessuna tabella del modulo e nessuna riga del modulo in `migrations`, con Shield e Settings intatti. Procedura per batch come nel README; `settings` e' del framework, non un residuo.
  3. `granted` fuori da 0/1. Non si aggiunge un CHECK nel database: non e' portabile su MySQL vecchi, dove viene ignorato in silenzio, e sarebbe una modifica di schema non prevista. Il vincolo va nello strato di scrittura (modello in M2/M3), con test.
  4. Eliminazione di un ruolo padre. Il `SET NULL` sulla chiave esterna resta come rete di sicurezza per le cancellazioni fisiche. In M4 lo strato di scrittura rifiuta di eliminare un ruolo che ha figli attivi, con messaggio che dice di spostarli o eliminarli prima.
  5. Slug dopo cancellazione logica. Un ruolo cancellato logicamente continua a riservare il suo slug. Il messaggio di errore deve dire di ripristinare quel ruolo o scegliere un altro slug.
  6. Contratto schema e seed da scrivere nella specifica: colonna `acl_roles.is_super_admin`; `acl_user_permissions.granted` 1 concesso, 0 negato; seed con ruoli `super-admin` (flag super admin), `admin`, `user`, tutti di sistema, e i 12 permessi `users.{view,create,update,delete,activate}`, `roles.{view,create,update,delete,assign}`, `permissions.{view,override}`; `admin` li ha tutti.
- Stato: completato, in attesa di conferma dell'autore sul punto 1
- Note per il prossimo: Codex deve riverificare M1 con la procedura di rollback per batch e senza il punto 9 sui comandi da terminale (resta valido per l'HTTP dopo M5). I punti 3 e 4 sono lavoro futuro di M2/M3 e M4: ricordarli quando si scrivono i modelli.


### [2026-09-21 00:20] - Codex
- Tipo: review
- Scope: tests/Integration/verify-m1.php, verify-m1.ps1, m1-output.txt, M1-REPORT.md; _AI-LOG.md
- Cosa ho fatto: riverifica indipendente M1 su HEAD 4fc333f (src invariato da 80a60ba), contro specifica e decisioni autore, senza leggere implementazione. 79 controlli PASS, zero FAIL; entrambi i prefissi, vincoli, soft delete con slug riservato, override 1/0 e unicita', seed esatto e idempotente. Installazione Settings/Shield/RoleWarden in batch 1/2/3; rollback -b 2 -f e procedura README letterale con conferma, senza residui modulo, tabelle e righe migrazione framework preservate; remigrazioni riuscite. Output comandi senza query/segreti; diagnostica framework CLI esclusa secondo D1.
- Stato: completato, M1 approvata nel perimetro concordato.
- Note per il prossimo: nessun difetto residuo M1 e nessuna delle cinque ambiguita' ancora aperta; resta da sincronizzare la specifica con le decisioni. Dominio granted in M2/M3, protezione figli attivi in M4, HTTP da M5. Preflight: trovata solo migrations vuota in rolewarden_test; rimossa dopo verifica prima del collaudo. Database finale vuoto, app temporanea rimossa, hash .env sorella invariato. Nessun accesso al DB rolewarden, nessuna modifica sorgente, nessun commit. Docker CLI non accessibile; usata connessione MySQL locale disponibile. Orari di questa sessione dal clock host (anteriore alla precedente voce 00:25).

### [2026-09-21 07:40] - Claude
- Tipo: feature
- Scope: `src/Authorization/` (Resolver, AuthorizationException, Contracts/AuthorizationStore, Contracts/Cache), `tests/Unit/Authorization/ResolverTest.php`, `tests/_support/` (InMemoryStore, ArrayCache)
- Cosa ho fatto: tappa M2. Resolver in PHP puro (zero riferimenti a CodeIgniter/Shield in `src/Authorization`) con la precedenza della spec, `can/canAny/canAll/authorize/permissions`, cache per utente con chiave `rolewarden.user.{id}` e invalidazione `forgetUser/forgetUsers/forgetRole` (quest'ultima raggiunge anche i discendenti). 21 test unitari senza database, phpstan e php-cs-fixer puliti sui file nuovi.
- Stato: completato (in attesa di Codex)
- Note per il prossimo: scelte non nella spec, da confermare: (1) il flag super admin vale solo per il ruolo assegnato direttamente, non si eredita dai figli (piu' restrittivo); (2) ruolo cancellato o padre mancante = non concede nulla, e lo store deve gia' escludere i cancellati logicamente; (3) `canAny([])` falso, `canAll([])` vero; (4) formato slug `area.azione` minuscolo con cifre, `_` e `-`, jolly rifiutato nella verifica; (5) niente classi Snapshot/SnapshotBuilder separate, lo snapshot e' un array dentro il Resolver; (6) il contratto store ha `childRoleIds` in piu' rispetto al piano, serve a `forgetRole`. `permissions()` elenca solo l'insieme esplicito: un super admin passa anche slug non elencati. Gli adattatori CI4 di store e cache sono M3; chi scrive su ruoli/permessi/assegnazioni dovra' chiamare `forget*`. Restano 10 errori phpstan preesistenti in `tests/Integration/verify-m1.php` (file di Codex, non toccato).

### [2026-09-21 07:31] - Codex
- Tipo: review
- Scope: `tests/Integration/verify-m2.php`, `tests/Integration/M2-REPORT.md`, `tests/Integration/m2-output.txt`; `_AI-LOG.md`
- Cosa ho fatto: collaudo indipendente M2 sul commit `2f5cde1fb6d87b9a140eff37a622e8b56744d339`, contro SPEC/BRIEF e contratti pubblici, senza aprire Resolver o test esistenti. Eseguiti 100 controlli su PHP 8.3 con E_ALL: 95 PASS, 5 FAIL, un solo difetto. Matrice completa precedenza, gerarchia/nonno, duplicati e ordine assegnazioni, super admin padre anche diretto, soft delete tramite store conforme, slug malformati, API, cache condivisa e invalidazione selettiva anche dei discendenti. Grep CodeIgniter/Shield: solo commento nel contratto, nessun uso del framework.
- Stato: completato, M2 non approvata.
- Note per il prossimo: D1: slug con LF finale (`users.view\n`) accettato; super admin con override negativo `users.view` ottiene true da can/canAny/canAll sullo slug malformato e authorize non lancia. Cinque FAIL riproducono questo difetto, nessuna lettura della causa implementativa. Ambiguita' e osservazioni separate nel report: liste vuote anche per inattivi, ereditarieta' super flag, espansione jolly in assegnazione, validazione completa delle liste contro short-circuit, dominio ID e permissions() del super admin. Override opposti simultanei non rappresentabili nella mappa del contratto; dopo rimozione assegnazione forgetRole non puo' ritrovare l'ex utente, serve invalidare gli ID precedenti con forgetUser/forgetUsers nello strato di scrittura M3. SPEC non modificata per scope autorizzato. Sorgenti invariati, HEAD invariato, nessun database usato e nessun commit. Orario dal clock host, anteriore alla voce Claude 07:40 gia' presente.

### [2026-09-21 08:10] - Claude
- Tipo: fix
- Scope: `src/Authorization/Resolver.php`, `tests/Unit/Authorization/ResolverTest.php`
- Cosa ho fatto: corretto il difetto D1 di Codex su M2. Il regex degli slug usava `$`, che in PHP combacia anche prima di un `\n` finale: `users.view\n` passava la validazione, non incontrava l'override negativo e un super admin risultava autorizzato. Ora `\z`. In piu' `canAny` e `canAll` validano tutti gli slug prima di rispondere (prima `canAny(['users.view','users.*'])` dava vero senza eccezione). 3 test unitari nuovi (24 totali). `verify-m2.php` di Codex: 99/100; l'unico FAIL rimasto e' il grep di confine, che usa `rg` non presente nel PATH della mia shell, quindi problema d'ambiente e non del codice (il grep equivalente sul confine da' solo il commento gia' ammesso).
- Stato: completato, da riverificare da Codex
- Note per il prossimo: ambiguita' di spec segnalate da Codex e non decise da me, da portare all'autore: `canAll([])` vero anche per utente inattivo (in tensione con "inattivo nega tutto"); conflitto override positivo e negativo sullo stesso slug (lo store restituisce una mappa, va risolto nell'adattatore M3); jolly ricevuto dallo store come permesso di ruolo (chi lo espande, scrittura o resolver); `forgetRole` dopo aver rimosso assegnazioni non raggiunge gli ex titolari, chi scrive deve chiamare `forgetUser/forgetUsers`. Da M3 in poi ricordarli.

### [2026-09-21 07:50] - Codex
- Tipo: review
- Scope: `tests/Integration/verify-m2.php`, `tests/Integration/m2-output.txt`, `tests/Integration/M2-REPORT.md`; `_AI-LOG.md`
- Cosa ho fatto: riverifica indipendente M2 su HEAD `9e22678fcf9458ab8c89e33c8dd41cf3df8e97fd`, letta anche la correzione delle 08:10, senza aprire Resolver o test unitari. 700 controlli, 700 PASS, zero FAIL su PHP 8.3.11 con E_ALL; tutti i 100 originali e i 5 sul LF finale passano. Aggiunti 600 controlli su C0, DEL, ottetti C1, Unicode U+0085/U+2028 e spazi/separatori invisibili, UTF-8 invalido, slug lunghi con suffissi malformati, tramite can/canAny/canAll/authorize. Liste miste validate integralmente con elemento malformato in ogni posizione, permessi validi concessi/negati, utenti ordinari/super/inattivi. Sostituita dipendenza da rg con scansione meccanica PHP dei nomi framework, senza esposizione del sorgente: nessuna occorrenza inattesa. Aggiornati report e output, sintassi PHP e git diff --check superati.
- Stato: completato, D1 chiuso; M2 approvata nel perimetro collaudato, nessun difetto trovato.
- Note per il prossimo: osservazioni di specifica riesaminate e separate, mai scored come FAIL: liste vuote, ereditarieta' super flag, permissions() super admin, jolly dallo store, override opposti non rappresentabili, dominio ID e invalidazione ex assegnatari in M3. Lunghezza massima e alfabeto esteso non specificati: slug alfabetici fino a 1048576 byte di azione osservati sulle quattro API senza imporre un limite. Validazione completa liste richiesta esplicitamente dall'autore in questa riverifica, da sincronizzare nella specifica insieme alla risposta d'errore. Nessuna modifica src/, nessun database o commit; modifica preesistente CLAUDE.md preservata; HEAD invariato. Orario del clock host anteriore alla voce 08:10 gia' presente: voce aggiunta dopo la correzione per mantenere l'ordine effettivo degli interventi. Lock rilasciato.

### [2026-09-21 22:20] - Claude
- Tipo: feature
- Scope: `src/Adapters/` (DatabaseStore, CiCache), `src/Entities/User.php`, `src/Models/UserModel.php`, `src/Filters/PermissionFilter.php`, `src/Config/` (Services, Registrar), `src/Helpers/rolewarden_helper.php`, `src/Language/en/RoleWarden.php`
- Cosa ho fatto: M3 Aggancio Shield. Store su DB CI4 e cache sul driver CI4 dietro i contratti di M2; servizio `rolewarden`; entita' utente che estende quella di Shield con `can()`/`hasPermission()` instradati al resolver (semantica "almeno uno" come Shield); `inGroup()`/`getGroups()` mappati sugli slug dei ruoli assegnati, senza ereditarieta'; filtro di rotta con alias `can`; helper `can`, `can_any`, `can_all`, `permissions`. `src/Authorization/` non toccato. Unit test e phpstan verdi.
- Stato: parziale (in attesa del collaudo Codex)
- Note per il prossimo: decisioni dell'utente: l'host imposta `Config\Auth::$userProvider = \RoleWarden\Models\UserModel::class` con una riga (nessun Registrar che lo sovrascrive); `inGroup('x')` = ruolo assegnato con slug `x`. Limiti noti: `addGroup/removeGroup/addPermission` di Shield scrivono ancora nelle tabelle Shield e non influenzano il resolver; l'invalidazione della cache alle scritture arriva con M4/M5. Alias filtro `can` (non `permission`, gia' di Shield). Uno slug non valido in `can()` lancia `InvalidArgumentException`, anche dal filtro. Collaudare solo su `rolewarden_test`, mai su `rolewarden`.

### [2026-09-21 22:12] - Codex
- Tipo: review
- Scope: `tests/Integration/verify-m3.php`, `verify-m3.ps1`, `m3-output.txt`, `M3-REPORT.md`; `_AI-LOG.md`
- Cosa ho fatto: preparato collaudo M3 contro specifica e decisioni sul commit `41db1d1`: provider Shield, precedenza, gruppi diretti, filtro/helper, richieste HTTP con stessa sessione e invalidazione, soft delete e nome tabella utenti configurabile. Esecuzione bloccata prima di ogni operazione DB: connessione 127.0.0.1:3306 rifiutata (mysqli 2002), Docker engine assente. Quattro controlli eseguiti PASS (commit, Authorization invariato da 246d031, scansione meccanica confine framework, pulizia app temporanea/hash .env sorella); zero FAIL, controlli funzionali NON ESEGUITI. Sintassi PHP e diff --check superati.
- Stato: bloccato, M3 non approvata; verificatore funzionale e fixture ancora da validare quando il DB sara' disponibile.
- Note per il prossimo: avviare il DB previsto e rilanciare verify-m3.ps1 con RW_DB_PASSWORD nell'ambiente (mai in file); override opzionali RW_DB_HOSTNAME/RW_DB_PORT/RW_DB_USERNAME. Nessun accesso al DB rolewarden e nessuna modifica a rolewarden_test; app temporanea rimossa, sorella invariata. Ambiguita' pregresse separate nel report, nessuna scelta arbitraria. Deviazione metodologica dichiarata: estrazione iniziale firme Resolver con contesto ha esposto accidentalmente alcune righe di corpo; nessuna lettura degli altri file implementativi vietati o test unitari. Nessuna modifica produzione/spec, nessun commit. Lock rilasciato. Timestamp host; voce collocata dopo il passaggio M3 indipendentemente dagli orari precedenti.

### [2026-09-21 22:54] - Codex
- Tipo: review
- Scope: `tests/Integration/verify-m3.php`, `verify-m3.ps1`, `m3-output.txt`, `M3-REPORT.md`; `_AI-LOG.md`
- Cosa ho fatto: ripreso e completato il collaudo M3 su `41db1d1`, con DB disponibile. Corrette solo le fixture e l'isolamento del runner (classmap Composer della app sorella, bootstrap router HTTP, colonna permission inesistente). Esito finale: 70 PASS, 3 FAIL, un difetto D1: can('USERS.view') dell'entita' non rifiuta lo slug maiuscolo, mentre il resolver lancia InvalidArgumentException; riprodotto su utente ordinario, super admin e inattivo. Precedenza, gruppi diretti case-insensitive, filtri/helper, invalidazione tra richieste senza logout, soft delete e tabella utenti configurabile passano.
- Stato: completato, M3 non approvata; dettagli e riproduzione minima nel report.
- Note per il prossimo: runtime PHP 8.3.11 / CI4 4.7.4 / Shield 1.4.1. Authorization invariato da 246d031, src invariato dal commit richiesto; nessuna lettura implementativa o test unitario nella ripresa. Ambiguita' pregresse separate, non decise. rolewarden_test svuotato dopo snapshot e ripristinato con confronto riuscito; rolewarden mai selezionato o modificato. Server fermato, app temporanea rimossa, .env sorella invariato. Nessuna credenziale in file, nessun commit. Lock trovato libero e riacquisito all'inizio della ripresa, ora rilasciato.

### [2026-09-21 22:50] - Claude
- Tipo: fix
- Scope: `src/Entities/User.php`, `src/Filters/PermissionFilter.php`
- Cosa ho fatto: correzione del difetto D1 del collaudo M3 di Codex (70 PASS, 3 FAIL): l'entita' e il filtro portavano gli slug in minuscolo prima del resolver, mascherando uno slug maiuscolo non valido. Rimossa la normalizzazione: `can('USERS.view')` ora lancia `InvalidArgumentException` come il resolver. Nessun cambio a `inGroup()`, che resta case-insensitive.
- Stato: parziale (in attesa della riverifica Codex)
- Note per il prossimo: le sei ambiguita' di specifica elencate in `tests/Integration/M3-REPORT.md` restano aperte e vanno decise dall'autore, non da noi.

### [2026-09-21 22:59] - Codex
- Tipo: review
- Scope: `tests/Integration/verify-m3.php`, `M3-REPORT.md`, `m3-output.txt`; `_AI-LOG.md`
- Cosa ho fatto: riverifica M3 a HEAD `1f77d6b8074e271b232596f580a5f7dfc697cc9b` mediante `verify-m3.ps1`, senza leggere implementazione o test unitari. Conservati tutti i 73 controlli precedenti, aggiornato il target commit; i 70 PASS restano verdi e i tre FAIL D1 ora passano. Aggiunti due controlli: filtro can con USERS.view lancia InvalidArgumentException e rotta HTTP maiuscola non esegue il controller (500 con InvalidArgumentException), per lo stesso utente autorizzato sulla rotta minuscola. Totale finale 75 PASS, 0 FAIL (74 PHP piu' cleanup PowerShell), exit code 0. Aggiornati report e output.
- Stato: completato; D1 chiuso, M3 approvata nel perimetro concordato.
- Note per il prossimo: sei ambiguita' di specifica separate e non decise. PHP 8.3.11 / CI4 4.7.4 / Shield 1.4.1, E_ALL senza diagnostica PHP. Solo rolewarden_test, snapshot e ripristino con confronto esatto riuscito; rolewarden mai selezionato o modificato. Server fermato, app temporanea rimossa, hash .env sorella invariato. Authorization invariato da 246d031, src e HEAD invariati; lint PHP e diff --check superati. Nessuna credenziale scritta in file, nessun commit. Lock acquisito prima delle modifiche e rilasciato a fine verifica.

### [2026-09-21 23:35] - Claude
- Tipo: feature
- Scope: `src/Authorization/` (Guard, ProtectionException, Contracts/ProtectionStore), `src/Adapters/DatabaseStore.php`, `src/Models/` (RoleModel, PermissionModel, UserRoles, UserModel), `src/Config/Services.php`, `src/Language/en/RoleWarden.php`, `tests/Unit/Authorization/GuardTest.php`, `tests/_support/InMemoryProtection.php`
- Cosa ho fatto: M4 Protezioni. `Guard` senza framework, con test scritti prima (15 test): rifiuta cicli nella gerarchia e padre inesistente, record di sistema (ruoli e permessi) non cancellabili, ultimo super admin attivo non eliminabile/disattivabile/togliibile (delete o disattivazione utente, revoca dell'assegnazione, eliminazione del ruolo, spegnimento del flag). Nuovo contratto `ProtectionStore` separato da `AuthorizationStore`, cosi' il contratto del resolver e i test di M2 non cambiano. Nel livello CI4 il Guard e' agganciato ai callback di `RoleModel`, `PermissionModel` e del nostro `UserModel`, e a `UserRoles::assign/revoke`; gli stessi punti invalidano la cache (`forgetRole`/`forgetUsers`). Messaggi in `RoleWarden.protection.*`. Unit test (39) e phpstan verdi.
- Stato: parziale (in attesa del collaudo Codex)
- Note per il prossimo: scelte mie da confermare o correggere. (1) "Super admin attivo" = utente con `users.active = 1` che ha direttamente un ruolo `is_super_admin` non eliminato; il flag non si eredita. (2) Le protezioni stanno nei callback dei model e in `UserRoles`, quindi scritture con query builder o SQL diretto le aggirano: e' un limite dichiarato. (3) Le scritture vanno per chiave primaria; un `where()` non vincolato lancia `InvalidArgumentException`. (4) Invalidazione cache coperta per ruoli, permessi, utenti e assegnazioni; restano fuori `acl_role_permissions` e `acl_user_permissions`, che avranno il loro punto di scrittura in M5 e dovranno chiamare `forgetRole`/`forgetUser`. (5) Un ruolo eliminato logicamente mantiene `parent_id`: i figli restano collegati ma il resolver si ferma al padre mancante.

### [2026-09-21 23:17] - Codex
- Tipo: review
- Scope: `tests/Integration/verify-m4.php`, `verify-m4.ps1`, `M4Cases.php`, `m4-output.txt`, `M4-REPORT.md`; `_AI-LOG.md`
- Cosa ho fatto: ripreso il lock Codex e il verificatore M4 gia' preparato; completato il collaudo indipendente su HEAD `9ca97d574620e737a8ec627fc21773e8033b090e` (`7e688c0` piu' correzione di una riga del log), senza leggere corpi implementativi, adapter o test unitari. Esito: 224 PASS, 5 FAIL, due difetti: PermissionModel permette update senza argomento chiave primaria; UserModel lancia InvalidArgumentException ma dopo aver aggiornato le righe. Riproduzioni isolate e differenze DB nel report/output. Passano cicli/padre mancante, record di sistema, matrice ultimo super admin e secondo ruolo, invalidazione immediata e HTTP nella stessa sessione senza forget/logout. Conservati tutti i controlli funzionali M3; Resolver/AuthorizationStore/Cache invariati da 246d031 e confine framework superato.
- Stato: completato; M4 non approvata, due difetti da correggere.
- Note per il prossimo: PHP 8.3.11 / CI4 4.7.4 / Shield 1.4.1. Solo rolewarden_test, snapshot e ripristino esatto verificati; rolewarden mai selezionato o modificato. Server fermato, app temporanea rimossa, hash .env sorella invariato, nessuna credenziale scritta nei file. 223 PASS nel footer PHP piu' un PASS cleanup PowerShell. Ambiguita' separate e non decise, compreso contrasto fra precedente rifiuto eliminazione padre con figli e comportamento dichiarato alle 23:35. Nessuna modifica produzione/spec, nessun commit. Lock rilasciato; timestamp host anteriore alla voce Claude 23:35, ordine effettivo mantenuto.

### [2026-09-22 00:10] - Claude
- Tipo: fix
- Scope: `src/Authorization/Guard.php`, `src/Authorization/ProtectionException.php`, `src/Models/PermissionModel.php`, `src/Models/UserModel.php`, `src/Language/en/RoleWarden.php`, `tests/Unit/Authorization/GuardTest.php`
- Cosa ho fatto: correzione dei due difetti del collaudo M4 (224 PASS, 5 FAIL) e di una mia omissione. D1: `PermissionModel` non richiedeva la chiave primaria sugli update; ora la richiede e, prima e dopo la scrittura, raccoglie e invalida i ruoli che detengono il permesso (rinominarlo cambia cosa possono fare). D2: `UserModel` controllava la chiave solo dopo la scrittura, quando l'eccezione di `afterUpdate` arrivava a righe gia' modificate; ora la esige in `beforeUpdate`, prima di scrivere. Omissione: la decisione 4 dell'autore (voce D1/M1, "in M4 lo strato di scrittura rifiuta di eliminare un ruolo che ha figli attivi, con messaggio che dice di spostarli o eliminarli prima") non era implementata, e nella voce di M4 avevo scritto il contrario per il ruolo eliminato logicamente. Ora `Guard::assertRoleDeletable` rifiuta con `ProtectionException::ROLE_HAS_CHILDREN` e messaggio `RoleWarden.protection.roleHasChildren`; test scritto prima. L'ambiguita' 3 del report M4 va quindi considerata risolta dalla decisione dell'autore e non una scelta libera: la voce di M4 sul padre eliminato logicamente e' superata.
- Stato: parziale (in attesa della riverifica Codex)
- Note per il prossimo: decisioni gia' prese dall'autore e NON ancora implementate, da fare in M5 sui punti di scrittura: (3) `granted` di `acl_user_permissions` solo 0/1, validato nel model con test; (5) uno slug di ruolo riservato da un ruolo eliminato logicamente deve produrre un errore che dice di ripristinare quel ruolo o scegliere un altro slug, non un errore SQL. Restano anche i punti gia' elencati: invalidazione per `acl_role_permissions` e `acl_user_permissions`.

### [2026-09-21 23:25] - Codex
- Tipo: review
- Scope: `tests/Integration/verify-m4.php`, `M4Cases.php`, `M4-REPORT.md`, `m4-output.txt`; `_AI-LOG.md`
- Cosa ho fatto: riverifica indipendente M4 a HEAD `91039c7f4e873ac6e0978f0b634f42c4866706f5`, senza leggere corpi implementativi, adapter o test unitari. Esito finale 340 PASS, 4 FAIL: D1 e D2 chiusi, tutti i cinque FAIL precedenti ora PASS e regressione M3 conservata. Aggiunti rifiuti senza PK con where(id)/senza where e delete logico/fisico, regola figli attivi con snapshot completo, padre di sistema, soli figli soft-deleted, spostamento/eliminazione figli e cancellazione successiva del padre. Ambiguita' 3 risolta dalla decisione autore 4. Adeguate le vecchie fixture di invalidazione da cancellazione padre a cancellazione foglia consentita. Rinomina per PK verificata per titolari diretti, discendenti, altro ruolo e override: nuovo D3, un titolare con solo override positivo conserva la cache del vecchio slug. Riprodotto immediatamente e via HTTP nella stessa sessione; forgetUser corregge entrambe le risposte. Quattro FAIL, un difetto, dettagli nel report.
- Stato: completato; M4 non approvata per D3. D1/D2 e regola figli superati.
- Note per il prossimo: restante ambiguita' separata e non decisa; nessuna modifica SPEC/src e nessun commit. PHP 8.3.11 / CI4 4.7.4 / Shield 1.4.1, E_ALL; lint PHP e diff --check superati. Footer PHP 339 PASS/4 FAIL piu' un PASS cleanup PowerShell. Solo rolewarden_test, snapshot e ripristino esatto riusciti; rolewarden mai selezionato o modificato. Server fermato, app temporanea rimossa, hash .env sorella invariato, credenziali solo da ambiente. HEAD/src invariati; lock acquisito prima delle modifiche e rilasciato. Timestamp host, voce aggiunta dopo la correzione 00:10 per rispettare l'ordine effettivo degli interventi.

### [2026-09-22 00:40] - Claude
- Tipo: fix
- Scope: `src/Models/PermissionModel.php`
- Cosa ho fatto: correzione di D3 del collaudo M4 (340 PASS, 4 FAIL). Rinominare o eliminare un permesso invalidava solo i ruoli che lo detengono; ora invalida anche gli utenti che lo hanno come override diretto in `acl_user_permissions` (raccolti prima della scrittura, dimenticati dopo). Vale sia per l'update sia per la cancellazione, che ha la stessa causa.
- Stato: parziale (in attesa della riverifica Codex)
- Note per il prossimo: la modifica non tocca il resto di M4; D1, D2 e la regola dei figli risultano gia' chiusi dal collaudo precedente.

### [2026-09-22 00:55] - Claude
- Tipo: docs
- Scope: `_AI-LOG.md`
- Cosa ho fatto: la riverifica Codex di M4 (fix D3, commit 4ce25ad) e' partita ma Codex ha esaurito la quota di utilizzo prima di eseguire qualsiasi cosa ("try again at Sep 22nd, 2026 3:05 AM") e aveva gia' preso il lock senza modificare altro; ho ripristinato il lock a "nessuno".
- Stato: bloccato (M4 non ancora chiusa)
- Note per il prossimo: M4 e' approvata da Codex solo fino alla riverifica con 340 PASS / 4 FAIL (D3); la correzione di D3 e' committata ma NON riverificata. Non aprire M5 prima della riverifica. Rilanciare Codex dopo le 03:05 del 2026-09-22 con lo stesso prompt (verifica D3 + controllo di eliminazione per override positivi e negativi + regressione dei 340 controlli).

### [2026-09-22 07:10] - Codex
- Tipo: review
- Scope: `tests/Integration/verify-m4.php`, `M4Cases.php`, `m4-output.txt`, `M4-REPORT.md`; `_AI-LOG.md`
- Cosa ho fatto: preparata riverifica indipendente M4 a HEAD `52d8726874e4ae9f52a9eb0b00d323615c59ff62`, senza leggere implementazione o test unitari. Conservata regressione funzionale; aggiunte rinomina/eliminazione permesso per titolari tramite ruolo, override positivo e override negativo, immediatamente e via HTTP nella stessa sessione. Override negativo su super admin senza grant del permesso al ruolo per rendere osservabile la cache obsoleta. Rimossi i forget diagnostici dai casi D3. Esecuzione bloccata da connessione DB rifiutata (MySQLi 2002), prima di snapshot o scritture: 4 PASS preliminari, 0 FAIL, controlli funzionali NON ESEGUITI, exit code 2.
- Stato: bloccato; M4 NON approvata. D3 e regressione restano da riverificare; i 340 PASS / 4 FAIL storici non sono risultati di questa esecuzione.
- Note per il prossimo: avviare il database locale e rilanciare verify-m4.ps1 con credenziali solo da ambiente. Docker fermo, avvio servizio negato dall'ambiente e tentativo Docker Desktop senza engine disponibile; chiesto all'utente di avviare il DB. Nessuna modifica ai dati, unico tentativo di connessione a rolewarden_test; rolewarden mai selezionato. App temporanea rimossa, server HTTP mai avviato, hash .env sorella invariato. Lint PHP superato; casi nuovi ancora da validare a runtime. Ambiguita' pregresse riportate nel report, non decise; regola figli attivi gia' decisa dall'autore. Nessuna modifica src/SPEC/BRIEF e nessun commit. Lock rilasciato a nessuno.

### [2026-09-22 08:10] - Claude
- Tipo: feature
- Scope: `src/Controllers/` (Base, Users, Roles, Permissions, Asset), `src/Config/RouteRegistrar.php`, `src/Models/` (RolePermissions, UserPermissions), `src/Views/` (layouts, partials, users, roles, permissions), `src/Assets/` (css, js, vendor Alpine.js), `src/Helpers/rolewarden_helper.php`, `src/Language/en/RoleWarden.php`, `README.md`
- Cosa ho fatto: M5 Pannello. Layout con barra laterale condizionata dai permessi (`can()`); CRUD utenti (creazione con attivazione immediata, modifica, eliminazione soft, attivazione/disattivazione, assegnazione/revoca ruolo, override permesso concesso/negato) e CRUD ruoli (creazione, modifica, eliminazione, matrice permessi Alpine.js con selezione per riga/colonna e salvataggio parziale via fetch, celle ereditate dal padre selezionate e bloccate con l'origine indicata); elenco permessi in sola lettura (l'MVP non prevede CRUD permessi). Risoluzione delle view sovrascrivibili non scritta da me: e' gia' nativa in CI4 (`appOverridesFolder`, cartella `overrides/` nell'host), quindi i controller chiamano `view('RoleWarden\Views\...')` e basta. Instradamento con `RoleWarden\Config\RouteRegistrar::register($routes)`, una riga che l'host aggiunge a fianco di `service('auth')->routes($routes)`, non un `Config/Routes.php` (che CI4 include automaticamente in ogni namespace registrato, causando la ridichiarazione della classe: scoperto e corretto in questa sessione). CSS scritto a mano con un livello di token in variabili CSS (`--rw-color-*`, `--rw-space-*`, ecc.), Alpine.js 3.17.4 vendorizzato in `src/Assets/js/vendor/` (nessuna CDN), tutto servito da `AssetController` direttamente dal pacchetto senza comando di pubblicazione ne' percorso `public/`. Collaudo manuale end-to-end sull'app sorella con server locale e utente reale: login, matrice (concessione/revoca con invalidazione cache verificata senza logout), CRUD utenti e ruoli, protezione ultimo super admin attivo verificata sul rifiuto di disattivazione. Unit test (40), phpstan e php-cs-fixer verdi su tutto `src/` nuovo.
- Stato: parziale (in attesa del collaudo Codex)
- Note per il prossimo: (1) ambiguita' da confermare con l'autore: la specifica cita Tailwind per il pannello, ma la regola di CLAUDE.md "HTML, CSS e JavaScript scritti a mano, nessuno script di generazione" esclude una pipeline di build come quella di Tailwind; ho scritto CSS a mano con un solo livello di token invece di introdurre npm/Tailwind CLI. Da confermare prima della v1.0, quando il design system vero entra in gioco. (2) Difetto CI4 scoperto e aggirato, non del modulo ma della piattaforma: `Config\Routing::$multipleSegmentsOneParam` e' `false` di default in questa versione (4.7.4), quindi un placeholder `(:any)` con slash viene spezzato in piu' argomenti invece di uno solo; `AssetController::serve()` usa un parametro variadico e li ricongiunge, cosi' funziona indipendentemente dal valore di quell'opzione lato host. Chi tocca altre rotte con segmenti multipli in futuro deve ricordarselo. (3) Creazione utente da pannello attiva l'account subito, senza verifica email: e' una scelta deliberata per un flusso amministrativo (l'utente non si registra da solo), da confermare. (4) Validazione univocita' email corretta per puntare a `auth_identities.secret` (Shield non ha una colonna `email` su `users`): individuato e risolto durante il collaudo manuale, non prima. (5) Matrice permessi: le colonne sono l'insieme di tutte le azioni viste tra i permessi seminati (`view`, `create`, `update`, `delete`, `activate`, `assign`, `override`); una cella senza permesso corrispondente per quell'area appare vuota e non interagibile. (6) Nessun comando `spark` di pubblicazione asset: `AssetController` legge direttamente da `src/Assets/`, quindi un aggiornamento del pacchetto aggiorna anche CSS/JS senza passi in piu'. Collaudato solo sul database `rolewarden` (mai `rolewarden_test`), dati di prova creati e rimossi a fine sessione, server locale fermato. Pronto per il collaudo indipendente Codex sulla definizione di fatto M5.

### [2026-09-22 07:12] - Codex
- Tipo: review
- Scope: `tests/Integration/verify-m4.php`, `M4Cases.php`, `m4-output.txt`, `M4-REPORT.md`; `_AI-LOG.md`
- Cosa ho fatto: ripreso il collaudo indipendente M4 dopo fix D3 a HEAD `52d8726874e4ae9f52a9eb0b00d323615c59ff62`, con DB ora disponibile e lock Codex preesistente. Eseguito il verificatore preparato nella sessione interrotta, senza leggere implementazione o test unitari. Rinomina/eliminazione permesso verificate per ruoli titolari e override diretti positivi/negativi, subito e via HTTP nella stessa sessione senza logout o forget manuali esterni; fixture negativa su super admin senza grant del permesso sul ruolo. Regressione funzionale M4/M3 completa del verificatore precedente superata, inclusi D1/D2 e rifiuto eliminazione padre con figli attivi. Esito: 422 PASS, 0 FAIL (421 nel footer PHP piu' un PASS cleanup PowerShell), exit code 0.
- Stato: completato; D3 chiuso, M4 approvata nel perimetro richiesto. Nessun nuovo difetto.
- Note per il prossimo: ambiguita' pregresse solo segnalate nel report, non decise: flag super ereditato, confine SQL/query builder/cascate, ripristino ruoli eliminati, API assegnazioni M5 e questioni resolver gia' aperte. Solo rolewarden_test su 127.0.0.1:3306, snapshot e ripristino esatto verificati; rolewarden mai selezionato o modificato. Server fermato (nessun listener sulla porta 18973), app temporanea rimossa, hash .env sorella invariato, credenziali solo nell'ambiente del processo. PHP 8.3.11 / CI4 4.7.4 / Shield 1.4.1, E_ALL senza diagnostica PHP; lint e diff --check superati. HEAD/src/SPEC/BRIEF invariati, nessun commit. Lock rilasciato: In lavorazione nessuno.

### [2026-09-22 07:57] - Codex
- Tipo: review
- Scope: tests/Integration/verify-m5.php, verify-m5.md, verify-m5.output.txt, M5-REPORT.md; _AI-LOG.md
- Cosa ho fatto: avviato collaudo indipendente M5 su HEAD 670dd97730bb121d06f2c355034ecec0fef96089; letti solo SPEC/BRIEF/log e contratti pubblici, nessuna implementazione pannello o test esistente. Preparati casi contro specifica e preflight eseguibile (non ancora suite funzionale). Esito preflight: 5 PASS, 1 BLOCKED, exit code 2; test funzionali 0 eseguiti, nessun PASS/FAIL funzionale. Sintassi PHP superata.
- Stato: bloccato; M5 non approvata. Mancano RW_DB_USERNAME/RW_DB_PASSWORD nell'ambiente del processo (assenti anche negli scope User/Machine).
- Note per il prossimo: fornire credenziali esclusivamente via ambiente, poi realizzare/eseguire il runner sulla copia temporanea con snapshot/ripristino esatto. Nessuna connessione a rolewarden_test o rolewarden, nessuna mutazione dati: snapshot/ripristino non eseguiti per blocco preliminare. Nessuna app temporanea o server creati; app sorella e .env non modificati; nessuna credenziale in file. Ambiguita' CSS/Tailwind, attivazione immediata e permessi personalizzati separate nel report, non decise. src/SPEC/BRIEF invariati, nessun commit. Lock finale nessuno: il tentativo iniziale di acquisizione via PowerShell non risultava persistito alla rilettura finale; nessun lock altrui sovrascritto. Timestamp host, ordine effettivo degli interventi mantenuto.

### [2026-09-22 08:01] - Codex
- Tipo: review
- Scope: `tests/Integration/M5-REPORT.md`, `tests/Integration/verify-m5.output.txt`; `_AI-LOG.md`
- Cosa ho fatto: ripresa M5 a HEAD `670dd97730bb121d06f2c355034ecec0fef96089`, lettura di SPEC/BRIEF/log e contratti pubblici; nessuna implementazione pannello o test unitario consultati. Verificata presenza delle quattro variabili RW_DB_* senza mostrarne i valori: tutte assenti dal processo, e negli scope Windows User/Machine. Esito BLOCKED; 0 PASS / 0 FAIL funzionali, nessun controllo funzionale eseguito in questa ripresa.
- Stato: bloccato; M5 NON approvata.
- Note per il prossimo: occorre rendere le credenziali disponibili al processo degli strumenti Codex, esclusivamente tramite ambiente. Nessuna connessione DB, snapshot o scrittura dati; rolewarden mai selezionato. Nessuna app temporanea/server creati. Report aggiornato con copertura mancante e ambiguita' CSS/Tailwind e attivazione immediata separate dai difetti, senza decisioni. src/SPEC/BRIEF invariati, nessun commit. Lock acquisito e rilasciato a nessuno. Timestamp host; ordine effettivo degli interventi mantenuto.

### [2026-09-22 08:22] - Claude
- Tipo: docs
- Scope: `_AI-LOG.md`
- Cosa ho fatto: dopo la voce Codex precedente (variabili RW_DB_* assenti), ho impostato le quattro variabili come variabili d'ambiente persistenti dell'utente Windows (autorizzato dall'utente, credenziali locali banali gia' note dal docker-compose) e rilanciato Codex. Le ha viste, ha ripreso il collaudo (log confermato letto, M4 approvata), ha scritto lo scheletro dei file in `tests/Integration/` (verify-m5.*, M5-REPORT.md) ma ha esaurito la quota di utilizzo prima di eseguire qualsiasi controllo funzionale ("try again at 12:04 PM"). Ho ripristinato il lock a "nessuno".
- Stato: bloccato (M5 non ancora chiusa)
- Note per il prossimo: le variabili RW_DB_* restano impostate a livello utente su questa macchina, quindi il prossimo rilancio non dovrebbe piu' bloccarsi su quello. Rilanciare Codex con lo stesso prompt dopo le 12:04 (fuso orario del messaggio di quota, da verificare all'atto del rilancio). Gli scheletri di file lasciati da Codex in `tests/Integration/` sono innocui e riusabili dal prossimo tentativo.

### [2026-09-22] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-m5-adhoc.php`, `tests/Integration/verify-m5-adhoc.output.txt`, `tests/Integration/M5-REPORT.md`; `_AI-LOG.md`
- Cosa ho fatto: collaudo indipendente M5 sostitutivo di Codex (bloccato da quota), stesso protocollo "Collaudatore ad Hoc" del CLAUDE.md, HEAD `41f30b7` (pannello al commit `670dd97`). Nessuna implementazione del pannello letta (`src/Controllers/`, `src/Views/`, `src/Models/`, `src/Config/RouteRegistrar.php`, `src/Assets/`, `src/Helpers/rolewarden_helper.php`, `tests/Unit/` mai aperti); nomi dei campi form e formato dell'endpoint della matrice dedotti solo dall'HTML/JSON restituito via HTTP (curl), mai dal sorgente. Copia temporanea isolata di `rolewarden-app-test` in `%TEMP%`, `.env` puntato su `rolewarden_test`, porta 8030; ricreata a mano la junction Composer path-repo verso `E:\progetti_lavoro\ASP\rolewarden-ci4` (robocopy non copia le junction, le materializza come cartella vuota); corretto `app/Config/Auth.php::$userProvider` nella copia sorella, che era rimasto sul `UserModel` di Shield invece di `\RoleWarden\Models\UserModel` (wiring host documentato da M3, non implementazione). Migrazioni + seed su `rolewarden_test`, due utenti Shield di prova (un super admin attivo, un utente con ruolo limitato a `users.view`), server `php spark serve` su 8030. Script black-box PHP/curl/mysqli (`verify-m5-adhoc.php`, non PHPUnit) con sessioni via cookie jar, CSRF reale per ogni scrittura, verifica incrociata su DB per ogni mutazione: 77 controlli sugli 8 punti del Passo 2 (accesso, CRUD utenti, CRUD ruoli, matrice permessi con verifica dell'ereditarieta' anche a livello di accesso effettivo per un utente reale assegnato al ruolo figlio, elenco permessi sola lettura, view sovrascrivibile, CSRF/errori SQL/caratteri speciali, revoca immediata senza logout). Esito finale: 77 PASS, 0 FAIL, exit code 0 (un primo run aveva 14 FAIL per due bug nello script stesso — pagina sbagliata per il refresh CSRF su due form di creazione, confronto del markup di eliminazione sulla lista invece che sul dettaglio — corretti nello script, non nel modulo).
- Stato: completato, M5 approvata nel perimetro collaudato (Passo 2, punti 1-8). Nessun difetto trovato.
- Note per il prossimo: due ambiguita' gia' note (CSS a mano vs Tailwind, attivazione immediata senza verifica email) riportate senza deciderle, come da Passo 3. Nuova osservazione non classificata come difetto: in ambiente `development` il Debugbar/renderer di eccezioni di CI4 mostra percorsi file e il nome del driver DB (`MySQLi`) nei propri pannelli diagnostici; non e' un errore SQL applicativo e il pannello non ha mai stampato testo di errore SQL nei 77 controlli, inclusi tutti i percorsi di fallimento forzato. `rolewarden_test` ripristinato vuoto (rollback completo + drop della tabella `migrations` residua, come da precedente di Codex su M1); mai toccato `rolewarden`. Server fermato, copia temporanea in `%TEMP%` rimossa. App sorella `rolewarden-app-test` MAI toccata: la correzione di `app/Config/Auth.php::$userProvider` e' stata fatta solo nella copia temporanea (gia' cancellata). Segnalo pero' che la sorella originale ha ancora `$userProvider` sul `UserModel` di Shield invece di `\RoleWarden\Models\UserModel`: se serve per test manuali futuri sulla sorella, va corretto li' pure, e' wiring host documentato da M3, non un difetto del modulo. Nessun commit. Lock rilasciato a "nessuno".

### [2026-09-22 09:20] - Claude
- Tipo: feature
- Scope: `src/Database/Migrations/2026-09-22-090001_ImportAuthGroups.php`, `README.md`
- Cosa ho fatto: M6 Innesto, prima parte (manca ancora il collaudo indipendente completo dell'installazione su app esistente). Migrazione reversibile che legge `app/Config/AuthGroups.php` dell'host (`$groups`, `$permissions`, `$matrix`) e le righe gia' presenti in `auth_groups_users`, e li trasforma in `acl_roles`/`acl_permissions`/`acl_role_permissions`/`acl_user_roles`. I jolly nella matrice (`area.*`) si espandono su tutti i permessi elencati in quell'area; uno slug fuori formato `area.azione` viene scartato senza bloccare l'importazione. Testata a mano sul database `rolewarden` (mai `rolewarden_test`) contro un caso reale: un utente gia' presente con un'assegnazione in `auth_groups_users`, piu' i gruppi di default di Shield (`superadmin`, `admin`, `developer`, `user`, `beta`).
- Stato: parziale (in attesa del collaudo indipendente)
- Note per il prossimo: (1) difetto trovato e corretto durante il collaudo manuale, non prima: la prima versione fondeva un gruppo Shield in un ruolo esistente con lo stesso slug per riuso dell'id, quindi i gruppi di serie `admin` e `user` di Shield (nomi comuni, in collisione con due nostri ruoli di sistema seminati) finivano per aggiungere i permessi del gruppo Shield al ruolo di sistema `admin` — verificato con una query diretta sul database, non solo sul codice. Corretto: un gruppo il cui slug coincide con un ruolo gia' esistente (di sistema o no) viene ora saltato per intero (non fuso, nessuna concessione, nessuna assegnazione importata per quel gruppo); i permessi restano invece un vocabolario condiviso e vengono riusati se lo slug coincide gia'. Verificato di persona: rollback pulito, nessun residuo nel ruolo `admin` dopo il fix, `down()` non tocca mai un record `is_system`. (2) Limite dichiarato: un gruppo Shield con slug in collisione non e' importabile ne' lui ne' le sue assegnazioni utente; da segnalare nella pagina prodotto insieme al percorso di importazione. (3) Resta da fare per chiudere M6: verifica end-to-end dell'installazione completa su un'app CI4 "esistente" (non solo l'app sorella di sviluppo, che e' gia' stata modificata molte volte in questa sessione) senza toccare file del framework o del modulo, e il collaudo indipendente (Codex se la quota lo permette, altrimenti Collaudatore ad Hoc) sulla definizione di fatto completa dell'MVP.

### [2026-09-22] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-m6-adhoc.php`, `tests/Integration/verify-m6-adhoc.output.txt`, `tests/Integration/M6-REPORT.md`; `_AI-LOG.md`
- Cosa ho fatto: collaudo indipendente M6 sostitutivo di Codex (bloccato da quota fino alle 12:03, troppo tardi), stesso protocollo "Collaudatore ad Hoc", HEAD `f705290`. Nessuna implementazione del pannello ne' la migrazione di importazione `2026-09-22-090001_ImportAuthGroups.php` mai letta. Copia temporanea isolata di `rolewarden-app-test` in `%TEMP%`, junction Composer ricostruita a mano (robocopy `/XJ` salta le junction senza materializzarle), `.env` puntato su `rolewarden_test`, porta 8040. Simulata un'app "esistente": solo Settings+Shield migrati, due utenti Shield attivati via SQL, `AuthGroups.php` esteso con un gruppo non in collisione (`editor`, permesso proprio + jolly su un'area gia' elencata) e lasciato il gruppo di serie Shield `admin` (in collisione con il ruolo di sistema omonimo, con permessi reali nella sua matrice) assegnato a un secondo utente. Installato RoleWarden per i passi esatti del README (`migrate -n RoleWarden` poi `db:seed`). Trovato un difetto grave e riproducibile due volte: poiche' `migrate -n RoleWarden` esegue le cinque migrazioni di schema E la migrazione di importazione nello stesso comando, PRIMA che `db:seed` crei i ruoli di sistema, il controllo di collisione dell'importazione non trova ancora nessun ruolo `admin`/`user` e li importa come ruoli ordinari; il seeder poi trova lo slug gia' occupato, non inserisce la propria riga di sistema, ma concede comunque tutti i 12 permessi di sistema al ruolo gia' esistente (la logica di grant in `RoleWardenSeeder` cerca per slug, non per provenienza della riga). Risultato osservato sul ruolo `admin`: `is_system=0` invece di 1, 17 permessi invece dei 12 seminati (5 in piu' provenienti dal gruppo Shield in collisione), e l'utente Shield del gruppo `admin` ha ricevuto un'assegnazione automatica in `acl_user_roles` — tutte e tre le cose che il README dichiara esplicitamente di non fare. Conseguenza minore collegata: `users.create`/`users.delete` (slug condivisi tra `AuthGroups.php` e il vocabolario di RoleWarden) restano `is_system=0` perche' creati dall'importazione prima del seed. Il gruppo non in collisione (`editor`) invece importa correttamente: ruolo non di sistema, permessi propri + jolly espanso, utente assegnato ottiene davvero l'accesso via HTTP (200 su una rotta protetta da `users.create`, 302 dove non ha il permesso). Rollback per batch pulito (nessun residuo, Shield/Settings intatti; rollback completo idem). Conferme mirate (non batteria completa) su HEAD `f705290` per M2/M4: override negativo batte super admin, ultimo super admin non disattivabile, ciclo di gerarchia rifiutato al salvataggio — tutte confermate fresche via HTTP reale.
- Stato: completato, M6 NON approvata per il difetto D1 (collisione admin/user vanificata dall'ordine import-poi-seed nello stesso comando `migrate -n RoleWarden`). Non ritengo la definizione di fatto dell'intero MVP soddisfatta: la voce "La migrazione di importazione trasforma i gruppi di AuthGroups.php in ruoli e permessi in database" e implicitamente anche l'affidabilita' dei ruoli di sistema dopo l'innesto (rilevante per "il sistema rifiuta l'operazione che eliminerebbe l'ultimo super admin attivo" e "record di sistema non cancellabili" su installazioni con gruppi Shield di serie, che quasi ogni app li ha) non sono verificate come corrette nello scenario canonico d'innesto, che e' proprio lo scopo di M6.
- Note per il prossimo: riproduzione minima nel report, eseguibile su qualunque `rolewarden_test` pulito con l'`AuthGroups.php` di serie di Shield (che gia' include `admin` e `user`) seguendo alla lettera i due comandi del README. Probabile correzione: il controllo di collisione nella migrazione di importazione deve considerare protetti gli slug che il seeder seminera' (`super-admin`, `admin`, `user`), non solo quelli gia' presenti in `acl_roles` al momento dell'esecuzione — oppure invertire l'ordine (seed prima, poi import) andrebbe rivalutato ma cambierebbe il contratto documentato nel README. Ambiguita' separate, non decise: CSS/Tailwind e attivazione immediata (invariate da M5); assenza di un rollback "solo import" ora che schema+import condividono sempre lo stesso batch nell'installazione documentata. `rolewarden_test` ripristinato vuoto (rollback completo + drop tabella `migrations` residua), mai toccato `rolewarden`. Server fermato, copia temporanea rimossa. Nessun commit. Lock rilasciato a "nessuno".

### [2026-09-22 09:44] - Claude
- Tipo: fix
- Scope: `src/Database/Migrations/2026-09-22-090001_ImportAuthGroups.php`, `src/Database/Seeds/RoleWardenSeeder.php`, `README.md`
- Cosa ho fatto: corretto il difetto D1 del Collaudatore ad Hoc su M6 (ruolo di sistema `admin` non protetto, 17 permessi invece di 12, dopo l'installazione documentata nel README). Causa: `migrate -n RoleWarden` esegue import prima che `db:seed` crei i ruoli di sistema, quindi il controllo di collisione dell'importazione non trova ancora nulla da saltare. Fix: la migrazione di importazione chiama essa stessa `RoleWardenSeeder` (idempotente) come prima riga del suo `up()`, cosi' i ruoli e permessi di sistema esistono sempre prima che il controllo di collisione giri, indipendentemente dall'ordine dei due comandi. Trovato durante la riproduzione un secondo difetto collegato, non ancora segnalato dal Collaudatore: rieseguire `RoleWardenSeeder` DOPO l'importazione (come da sequenza documentata) faceva salire i permessi di `admin` da 12 a 17, perche' il ciclo di concessione leggeva "tutti i permessi in tabella" invece dei soli 12 slug definiti dal seeder; con permessi importati gia' presenti (da gruppi non in collisione), la riesecuzione del seed li concedeva tutti ad `admin`. Corretto filtrando la selezione dei permessi da concedere ai soli slug di `RoleWardenSeeder::PERMISSIONS`. Riprodotto l'intero scenario del report (schema pulito via drop tabelle, `migrate -n RoleWarden` poi `db:seed`, sui gruppi di serie Shield `admin`/`user` piu' un gruppo non in collisione): ruolo `admin` resta `is_system=1` con esattamente 12 permessi sia prima sia dopo il secondo `db:seed`; `users.create`/`users.delete` restano `is_system=1`; i gruppi non in collisione importano correttamente. Rollback per batch e completo verificati puliti di nuovo. Unit test (40) e phpstan verdi su tutto `src/`.
- Stato: parziale (in attesa di una nuova riverifica indipendente)
- Note per il prossimo: entrambi i difetti erano dipendenti dall'ordine "import prima del seed" nello stesso comando `migrate -n RoleWarden`; il fix rende il comportamento indipendente dall'ordine effettivo dei due comandi documentati, quindi non serve cambiare il README oltre alla nota gia' aggiunta. Ambiguita' pregresse invariate (CSS/Tailwind, attivazione immediata, assenza di rollback "solo import" dato che import e schema condividono sempre lo stesso batch). Serve una nuova riverifica indipendente di M6 sullo stesso scenario del report del Collaudatore precedente (Codex se la quota lo permette dopo le 12:03, altrimenti un nuovo Collaudatore ad Hoc) prima di considerare la definizione di fatto dell'MVP soddisfatta.

### [2026-09-22] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-m6-reverify.php`, `tests/Integration/verify-m6-reverify.output.txt`, `tests/Integration/M6-REPORT.md`; `_AI-LOG.md`
- Cosa ho fatto: riverifica indipendente di M6 su HEAD `48ab158` (fix D1/D2), sostitutiva di Codex (bloccato da quota fino alle ~12:04, troppo tardi), stesso protocollo "Collaudatore ad Hoc". Non ho mai aperto `src/Controllers`, `src/Views`, `src/Models`, `src/Config/RouteRegistrar.php`, `src/Assets`, `src/Helpers/rolewarden_helper.php`, `tests/Unit/`, ne' i due file appena corretti (`src/Database/Migrations/2026-09-22-090001_ImportAuthGroups.php`, `src/Database/Seeds/RoleWardenSeeder.php`). Copia temporanea isolata di `rolewarden-app-test` in `%TEMP%\rw-m6-reverify` (robocopy `/E /XJ`, junction Composer ricreata a mano verso `E:\progetti_lavoro\ASP\rolewarden-ci4`), `.env` su `rolewarden_test`, porta 8060; `app/Config/Auth.php` e `app/Config/Routes.php` gia' correttamente agganciati nella copia, nessuna modifica necessaria. Riprodotto lo scenario esatto del report precedente: `AuthGroups.php` con il gruppo di serie Shield `admin` (permessi reali nella matrice) lasciato cosi' com'e', piu' un gruppo non in collisione (`editor`, permesso proprio + jolly `users.*`); due utenti Shield attivati via SQL, uno per gruppo. Installazione letterale da README (`migrate -n RoleWarden` poi `db:seed`), verificata due volte (installazione fresca e riesecuzione del seed). Risultato: ruolo `admin` resta `is_system=1` con ESATTAMENTE i 12 permessi seminati sia subito dopo l'installazione sia dopo il secondo `db:seed` (nessuna delle 17 permissioni gonfiate del vecchio difetto); nessuna assegnazione automatica in `acl_user_roles` per l'utente del gruppo `admin` in collisione; i due permessi a slug condiviso (`users.create`/`users.delete`) risultano ora `is_system=1` (chiudeva anche il "bonus" difetto non segnalato in precedenza). Il gruppo non in collisione (`editor`) importa correttamente (ruolo non di sistema, permesso proprio + jolly espanso sul vocabolario di `AuthGroups.php`) e l'utente assegnato ottiene davvero l'accesso via richiesta HTTP reale (200 su `users/create`, 302 su `roles`/`users`). L'utente del gruppo `admin` in collisione, verificato via HTTP reale, non ha alcun accesso al pannello (302 ovunque) e puo' ancora autenticarsi normalmente. Rollback per batch e rollback completo entrambi puliti, nessun residuo `acl_*`, utenti Shield preservati. Conferme mirate Passo 3: login e rotta CRUD protetta per un utente super admin (200), ultimo super admin attivo non disattivabile dal pannello (rifiutato, `users.active` resta 1).
- Stato: completato, M6 approvata sui due difetti D1/D2 della riverifica precedente, nessun nuovo difetto trovato. Ritengo la definizione di fatto dell'intero MVP ora soddisfatta nel perimetro collaudato in M1-M6: lo scenario canonico d'innesto su un'app che porta ancora i gruppi di serie Shield (`admin`/`user`) produce ruoli di sistema integri, permessi esatti e nessuna assegnazione indebita, e le protezioni M4 (ultimo super admin, record di sistema) restano valide dopo l'innesto.
- Note per il prossimo: osservazione metodologica registrata nel report, non un difetto del modulo: `robocopy /E` copia anche `writable/cache` della app sorella, che puo' contenere file di cache per-utente residui da lavori precedenti su `rolewarden` (chiave solo per user id, non per database); se il nuovo utente di test ottiene lo stesso id gia' usato in precedenza, eredita permessi cache stantii finche' non si svuota `writable/cache` prima di qualunque controllo HTTP. Raccomandazione per le prossime sessioni black-box: pulire sempre `writable/cache` (e `writable/session`) subito dopo la copia, prima di ogni richiesta. Ambiguita' pregresse (CSS/Tailwind, attivazione immediata, assenza di rollback "solo import") riportate senza deciderle, invariate. `rolewarden_test` ripristinato vuoto (rollback a batch 0 + drop tabella `migrations` residua), mai toccato `rolewarden`. Server fermato (incluso il processo figlio sulla porta auto-assegnata), copia temporanea rimossa. Nessun commit. Lock rilasciato a "nessuno".

### [2026-09-22 09:52] - Claude
- Tipo: docs
- Scope: `_AI-LOG.md`
- Cosa ho fatto: decisione dell'autore su una delle due ambiguita' aperte segnalate in M5. Confermato: un utente creato da pannello viene attivato subito, senza verifica email. E' una scelta deliberata per un flusso amministrativo (l'admin crea l'account, non e' l'utente stesso a registrarsi), non un difetto da correggere.
- Stato: completato
- Note per il prossimo: resta aperta una sola ambiguita', quella su CSS scritto a mano invece di Tailwind (vedi voce M5 delle 2026-09-22 08:10 e il report M5 del Collaudatore ad Hoc).

### [2026-09-22 10:20] - Claude
- Tipo: docs
- Scope: `docs/BRIEF-MVP.md`, `docs/SPEC.md`, `_AI-LOG.md`
- Cosa ho fatto: decisione dell'autore sull'ultima ambiguita' aperta (CSS a mano vs Tailwind). Confermato: Tailwind e il design system completo restano pianificati per la v1.0; l'MVP resta con il CSS a mano gia' scritto in M5, un solo tema spartano. Aggiornati i due documenti esportati in `docs/` per riflettere la decisione (tabella "Stack e struttura" in BRIEF-MVP.md, apertura della sezione "Pannello admin" in SPEC.md), con nota datata.
- Stato: completato
- Note per il prossimo: le copie originali dei documenti vivono su Claude (fuori da questo repository); vanno allineate a mano con la stessa modifica quando possibile, come richiesto da CLAUDE.md ("se una decisione cambia si aggiorna prima l'originale e poi si riesporta in docs/"). Nessuna ambiguita' aperta residua da M5/M6: tutte e due sono state decise dall'autore.

### [2026-09-22 19:55] - Claude
- Tipo: feature
- Scope: `src/Assets/` (css, js, fonts nuovi), `src/Views/` (layouts, auth nuovo, users, roles, permissions, partials/pager nuovo), `src/Controllers/{Users,Roles,Asset}Controller.php`, `src/Config/RouteRegistrar.php`, `src/Helpers/rolewarden_helper.php`, `src/Language/en/RoleWarden.php`, `README.md`, app sorella `app/Config/Auth.php` (wiring della view di login)
- Cosa ho fatto: v1.0, prima implementazione completa del design system "editorial ledger" prodotto nell'incubatore (`docs/design-system/`) sulle 5 schermate con funzionalita' reale (Login, UsersList, UserDetail, RolesList, PermissionMatrix), come da piano approvato con l'utente. Token e primitivi (`tokens.css`+`bundle.css` del design system) portati in `src/Assets/css/panel.css` scritto a mano, coerente con la regola di CLAUDE.md contro gli script di generazione gia' applicata in M5: niente pipeline Tailwind, IBM Plex Sans/Serif/Mono vendorizzati in `.woff2` (nessuna CDN Google Fonts a runtime, stesso ragionamento di Alpine.js in M5). Layout condiviso (sidebar, barra in alto, gutter numerato) riscritto in `layouts/panel.php`. Due upgrade comportamentali richiesti dal design system rispetto all'MVP: (1) la matrice permessi del ruolo passa da salvataggio per-cella immediato a barra Scarta/Salva con stato `saved`/`cur`, riepilogo override per-utente per cella (nuova query `RolesController::holderOverrides`), riga "Effective" nel footer — il salvataggio resta N chiamate all'endpoint esistente innescate dal bottone Save, nessun endpoint batch nuovo; (2) UserDetail guadagna una matrice interattiva per gli override per-utente (`UsersController::buildUserMatrix`, nuovo), sostituendo il vecchio form a tendina: click aggiunge una negazione su una cella concessa dal ruolo o una concessione su una cella vuota, riusando `UserPermissions::set()/clear()` di M5. `setOverride`/`clearOverride` unificati in un solo endpoint JSON (`granted` assente = cancella), la rotta `clear` separata e' stata rimossa da `RouteRegistrar`. Login: nuova view `src/Views/auth/login.php` che sostituisce quella di Shield tramite `Config\Auth::$views['login']` (stesso pattern one-line delle altre integrazioni), verificato che Shield la risolve con `setting('Auth.views')['login']` senza bisogno di estendere il suo layout. RolesList: ordine per profondita' con indentazione (`RolesController::depthFirst`), conteggi propri+ereditati, dialog nativo `<dialog>` di conferma eliminazione che nomina gli utenti coinvolti. Form di creazione/modifica (utenti e ruoli) non sono una schermata del design system: riscritte nello stesso linguaggio visivo con pattern generico proprio (`.rw-form`), non specificato altrove.
- Stato: parziale (collaudo manuale end-to-end fatto a mano su `rolewarden`, manca il collaudo indipendente)
- Note per il prossimo: (1) fuori scopo per decisione dell'utente, non dimenticati: schermata Settings (richiede funzionalita' non ancora costruite), Export CSV, flusso di invito via email (creazione utente resta diretta, solo l'etichetta e' cambiata da "Invite user" a "New user"). (2) Semplificazioni dichiarate: "Send reset link" e "Sign out everywhere" della sezione Account di UserDetail non sono stati implementati (richiedono funzionalita' di Shield non ancora esplorate: reset password via email, invalidazione sessioni) — la riga "Password" rimanda invece al form di modifica esistente, che gia' permette di impostare una nuova password; nessun bottone finto mostrato. (3) Il tema scuro esiste nei token CSS (`[data-theme="dark"]`) ma non ha ancora un controllo per attivarlo: nessuna Settings, nessun personalizzatore in questo giro, quindi resta irraggiungibile dall'interfaccia finche' non c'e' un punto dove metterlo. (4) Collaudo manuale eseguito su `rolewarden` (mai `rolewarden_test`): login con la nuova view, le 5 schermate senza warning/errori PHP, salvataggio e ripristino di una cella sulla matrice di ruolo, concessione e rimozione di un override sulla matrice utente, creazione e cancellazione di un utente di prova, protezione ultimo super admin e auto-protezione visibili come bottoni disabilitati con spiegazione. Non ancora collaudato in un vero browser (solo via curl): l'interattivita' Alpine (tri-state, tooltip al passaggio del mouse, dialog nativi) andrebbe ancora verificata visivamente. Unit test (40), phpstan e php-cs-fixer verdi su tutto `src/`. Serve il collaudo indipendente (Codex se la quota lo permette, altrimenti Collaudatore ad Hoc) prima di considerare la v1.0 chiusa.

### [2026-09-22 20:15] - Claude
- Tipo: fix
- Scope: `src/Assets/css/panel.css`, `src/Views/layouts/panel.php`
- Cosa ho fatto: due difetti visivi trovati dall'utente controllando il pannello v1.0 in un browser reale (io non ho un tool di controllo browser in questa sessione, ho aperto la pagina con `Start-Process` e l'utente ha guardato lui). (1) La classe `.rw-page` era usata sia per il contenitore principale (`<main class="rw-page">`) sia per i bottoni di paginazione (dal bundle del design system): passare il mouse su qualunque riga dentro il contenuto attivava anche lo sfondo hover del pager sull'intero `<main>`, tingendo di grigio anche l'intestazione della pagina. Rinominato il contenitore in `.rw-content`, i bottoni di paginazione restano `.rw-page` come nel design system originale. (2) Il bottone primario "New user" (un `<a>`, non un `<button>`) era invisibile: testo blu su sfondo blu, perche' la regola generale dei link `.rw a { color: var(--accent) }` ha specificita' piu' alta di `.rw-btn--primary { color: var(--on-accent) }` e vinceva nonostante venisse dopo nel foglio di stile. Colpiva tutti i bottoni `<a class="rw-btn ...">` del pannello (9 istanze in roles/users index, show, form), non solo quello visto dall'utente. Corretto alla fonte escludendo i bottoni dalla regola generale (`.rw a:not(.rw-btn)`), cosi' tutte le istanze sono risolte insieme senza toccarle una per una. Collaudo Codex (`/codex:review`, in background) sulla modifica: nessuna regressione, verifiche PHP e diff superate.
- Stato: completato
- Note per il prossimo: entrambi i difetti erano invisibili al collaudo via curl fatto in precedenza (verifica solo l'HTML/JSON, non la resa CSS) — prova concreta che serve un controllo visivo vero prima di considerare una schermata finita, non solo l'assenza di errori PHP. Restano da controllare le altre schermate (Ruoli, Permessi, Dettaglio utente/ruolo) in browser: l'utente sta proseguendo il giro.

### [2026-09-22 21:48] - Claude
- Tipo: review
- Scope: `_AI-LOG.md`; `tests/Integration/verify-v1.*` (residui del run interrotto)
- Cosa ho fatto: il collaudo Codex del v1.0 (lock preso alle 21:34) e' stato interrotto a forza dal sistema per esaurimento memoria (non un crash del comando ne' un difetto trovato) mentre Codex stava ancora scrivendo il report finale; il lock era rimasto occupato. Ho verificato `rolewarden_test`: 0 tabelle, database gia' correttamente ripristinato vuoto prima dell'interruzione (nessuna corruzione). Ho pero' trovato 7 processi `php.exe` orfani (server di sviluppo residui di riverifiche precedenti in questa sessione, porte 8000/8001/8010/8020/8021, puntati su copie temporanee di `rolewarden-app-test` probabilmente gia' cancellate) che sono la causa piu' probabile della pressione di memoria che ha ucciso Codex; il permesso per chiuderli mi e' stato negato dal classificatore automatico della sessione, segnalato all'utente per farlo lui o autorizzarmi. Rilasciato il lock stale di Codex (era rimasto su "collaudo indipendente design system v1.0" delle 21:34).
- Stato: interrotto, da rifare
- Note per il prossimo: prima di un nuovo collaudo, verificare che i processi `php.exe` orfani siano stati chiusi (altrimenti rischio di essere di nuovo uccisi per memoria) e che `tests/Integration/verify-v1.*`/`verify-v1.app` residui del run interrotto siano stati rimossi (contenevano risultati parziali con diversi FAIL non confermati, alcuni chiaramente dovuti a un bug nello script di collaudo stesso — riuso di un token CSRF scaduto tra richieste sequenziali, stesso tipo di falso positivo gia' visto in M5 — non del modulo). Nessun difetto del modulo confermato da questo run parziale: da riverificare da capo con un collaudo completo prima di trarre conclusioni.

### [2026-09-22 22:48] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v1.sh`, `verify-v1.php`, `verify-v1.prod.php`, `verify-v1.lib.php`, `verify-v1.fixtures.php`, `verify-v1.output.txt`, `tests/Integration/V1-REPORT.md`; `_AI-LOG.md`
- Cosa ho fatto: collaudo indipendente in nero della v1.0 "design system" su HEAD `7f5c629`, sostitutivo di Codex (quota esaurita), stesso protocollo. Letti solo SPEC, BRIEF, questo log, `src/Authorization/Contracts/`, `docs/design-system/` e la sezione di wiring del README; mai aperti controller, model, view, asset, helper, `RouteRegistrar` ne' `tests/Unit/`. Nomi dei campi e formato degli endpoint (`permission_id`/`granted`, risposta `{ok, csrfHash}`) ricavati solo dall'HTML/JSON servito. Copia isolata di `rolewarden-app-test` nello scratchpad, junction ricreata a mano, `.env` senza password e credenziali solo da `RW_DB_*`; installazione da README su `rolewarden_test` ricreato da zero; un solo `php -S` alla volta, chiuso da trap a fine fase; fase development e controllo mirato in production (`CI_ENVIRONMENT` impostato nel `.env` della copia: la variabile di processo non vince sul `.env` in CI4). CSRF riletto dalla pagina prima di ogni POST (o preso dal `csrfHash` restituito). Ogni FAIL ricontrollato contro un possibile errore dello script: quattro falsi FAIL dei primi giri erano miei (ordine atteso per ultimo accesso, snapshot a cascata su permission_id, regex del percorso della view, override ambiente) e sono stati corretti nello script.
- Stato: completato. Esito FAIL: 140 PASS, 14 FAIL, 2 ambiguita'. **v1.0 NON approvata.**
- Note per il prossimo: sei difetti confermati, dettagli e riproduzione in `tests/Integration/V1-REPORT.md`. D1 (alto) ricerca utenti `GET rolewarden/users?q=<qualunque>` -> 500 `Unknown column 'email' in 'WHERE'`, testo SQL a schermo in development, "Whoops" in production, ricerca inutilizzabile. D2 (medio) `POST users/{id}/roles` con `role_id=99999` -> 500 con errore di chiave esterna a schermo in development. D3 (alto) un utente puo' disattivare se stesso (`POST users/{proprio id}/deactivate` -> 303, `active=0`), riprodotto come admin e come super admin con un secondo super admin presente: il bottone e' disabilitato solo nell'interfaccia. D4 (alto) idem per l'eliminazione di se stesso (`deleted_at` impostato). D5 (medio) la view di login non ha il link di recupero password benche' Shield lo serva (`login/magic-link` 200): SPEC "Login | Credenziali, recupero password" e README del componente Login. D6 (basso) il campo password ha solo `:type` di Alpine, nessun `type="password"` statico: in chiaro finche' Alpine non parte o senza JS. Ambiguita' da decidere, non decise: A1 il messaggio di login fallito e' quello di Shield e distingue email esistente ("check your password") da inesistente ("check your credentials"), in conflitto con "Never say which of email or password was wrong" del README Login; A2 un admin puo' rimuovere il proprio ruolo `admin`, il README UserDetail vieta di togliersi "the last Administrator role" ma non dice quale ruolo RoleWarden sia "Administrator"; nota minore: la revoca diretta di una cella ereditata risponde `ok: true` pur non facendo nulla (comportamento accettato dal mandato). Pregresse invariate: CSS a mano, tema scuro senza controllo, nessun rollback "solo import". Non regredito: gating M5, matrice ruolo con ereditarieta' bloccata e revoca del padre propagata, salvataggio cella con effetto alla richiesta successiva senza logout, override concesso/negato/rimosso con effetto reale, negazione che batte il super admin, protezioni ultimo super admin, cicli, record di sistema, CSRF, override delle view, route degli asset senza path traversal, token del design system tutti definiti in `panel.css`. Non verificabile senza browser: resa visiva, comportamento Alpine, `aria-label` delle celle della matrice (disegnate lato client). Trovato all'avvio `rolewarden_test` NON vuoto (14 tabelle, utenti `V1*` delle 21:54, probabile residuo del run Codex interrotto, in contrasto con la voce delle 21:48): snapshot con `mariadb-dump` e ripristino byte per byte dello stato trovato (md5 identico), non ripulito di mia iniziativa; mai toccato `rolewarden`. Un processo `codex.exe app-server` (avviato alle 22:11) era attivo durante la sessione, estraneo al collaudo. Server chiusi (0 `php.exe`), copia temporanea rimossa (prima la junction), cookie jar cancellati. Nessun commit. Lock rilasciato.

### [2026-09-22 23:00] - Claude
- Tipo: fix
- Scope: `src/Controllers/UsersController.php`, `src/Views/auth/login.php`
- Cosa ho fatto: corretti i 6 difetti confermati dal Collaudatore ad Hoc in `tests/Integration/V1-REPORT.md` (Codex fuori quota fino al 23/09 02:16). D1: la ricerca utenti filtrava su una colonna `email` inesistente, ora cerca l'email nella tabella identities di Shield (tipo `email_password`) con una sottoquery. D2: l'assegnazione di un ruolo o a un utente inesistente risponde 404 invece di far esplodere la chiave esterna. D3/D4: disattivare o eliminare il proprio account ora viene rifiutato anche lato server, con il messaggio `cannotDisableSelf` gia' usato dal bottone disabilitato. D5: link di recupero sulla riga dell'etichetta password, verso il magic link di Shield, mostrato solo se `Auth.allowMagicLinkLogins` e' attivo (e' il recupero che Shield offre). D6: `type="password"` statico sull'input, cosi' la password e' mascherata anche prima che parta Alpine o senza JS. PHPUnit 40/40, phpstan pulito su `src/` (gli errori riportati stanno solo negli script di collaudo in `tests/Integration/`).
- Stato: completato, in attesa di riverifica
- Note per il prossimo: A1 (messaggi di login fallito di Shield diversi per email esistente e inesistente, contro "Never say which of email or password was wrong" del README Login) e A2 (quale ruolo sia il "last Administrator role" del README UserDetail) sono ambiguita' di specifica, lasciate all'autore. Il collaudatore ha trovato `rolewarden_test` non vuoto all'avvio (residuo del run Codex ucciso), in contrasto con la voce delle 21:48: lo ha ripristinato com'era, da ripulire se serve.

### [2026-09-22 23:05] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v1.php`, `verify-v1.lib.php`, `verify-v1.prod.php`, `verify-v1.output.txt`, `tests/Integration/V1-REPORT.md` (sezione di riverifica aggiunta, report precedente intatto); `_AI-LOG.md`
- Cosa ho fatto: riverifica in nero della v1.0 dopo le correzioni D1-D6 delle 23:00, sul working tree non committato (non HEAD), in sostituzione di Codex (quota esaurita), stesso protocollo: letti solo SPEC, BRIEF, questo log, `src/Authorization/Contracts/`, `docs/design-system/`, README e i file di collaudo; mai aperti controller, model, view, asset, helper, test unitari ne' il diff di `src/`. Copia isolata nuova di `rolewarden-app-test`, reinstallazione da README su `rolewarden_test`, fase development e fase production, un solo `php -S` alla volta. Aggiunti controlli mirati sulle correzioni (ricerca per solo frammento email, nessun risultato, stringhe di iniezione, ricerca combinata con filtro, ruolo esistente su utente inesistente, disattivazione/eliminazione di un ALTRO utente ancora possibili, messaggio di rifiuto, link di recupero che risolve, binding Alpine conservato accanto al `type` statico; in production auto-disattivazione, auto-eliminazione, login).
- Stato: completato. Esito **PASS**: development 166 PASS / 0 FAIL, production 12 PASS / 0 FAIL. **v1.0 approvata.**
- Note per il prossimo: D1-D6 tutti risolti, nessuna regressione sulle verifiche prima PASS; Z01 ora pulito su 137 risposte. Trovato e corretto un errore dello script del primo giro (non del modulo): P10 e G06-G08 inviavano un token CSRF vuoto (preso da pagine senza form) e passavano per il rifiuto CSRF invece che per il controllo in esame; ora il token viene dalla sessione dell'attore quando la pagina non ha form e quei controlli verificano anche di non essere un rifiuto CSRF: ripassano tutti sul percorso reale. Ambiguita' da decidere, non decise: A1 (messaggi di login fallito di Shield diversi per email esistente/inesistente, contro il README Login), A2 (quale ruolo sia il "last Administrator role" del README UserDetail: Priya puo' ancora togliersi `admin`), A3 minore (revoca diretta di cella ereditata risponde `ok: true` senza effetto), **A4 nuova**: nella ricerca utenti `%` e `_` agiscono da jolly LIKE (`q=%` trova tutti, `q=d_na` trova Dana), senza iniezione ne' testo SQL; la specifica dice solo "ricerca". Pregresse invariate: CSS a mano, tema scuro senza controllo, nessun rollback "solo import". Limite invariato: resa visiva e comportamento Alpine non certificabili senza browser. `rolewarden_test` ripristinato allo stato trovato (md5 del dump identico, `cda54cd2...`), mai toccato `rolewarden`; 0 `php.exe`, copia temporanea rimossa (prima la junction), dump/probe/log del server/cookie jar cancellati. Nessun commit. Lock rilasciato.

### [2026-09-23 07:35] - Claude
- Tipo: fix
- Scope: `src/Views/auth/login.php`, `src/Views/users/show.php`, `src/Authorization/Guard.php`, `src/Authorization/ProtectionException.php`, `src/Controllers/UsersController.php`, `src/Controllers/RolesController.php`, `src/Language/en/RoleWarden.php`, `tests/Unit/Authorization/GuardTest.php`, `docs/SPEC.md`, `docs/design-system/components/UserDetail/README.md`
- Cosa ho fatto: applicate le decisioni dell'autore (2026-09-23) sulle ambiguita' A1-A4 del collaudo v1.0. A1: la view di login sostituisce il testo "check your password" di Shield con il suo "check your credentials", stesso messaggio per email esistente o no. A2: nuova regola framework-free `Guard::assertKeepsPermission()` (eccezione `lastAdminRole`): un utente non puo' revocarsi un ruolo senza il quale perderebbe `roles.assign` (un override sul permesso decide da solo; super admin e catena dei padri contano); applicata lato server in `revokeRole` e nel pannello come bottone Revoke disabilitato con spiegazione. A3: revocare direttamente una cella ereditata dal padre risponde 422 con il nome del ruolo d'origine. A4: `%` e `_` nella ricerca utenti ora cercati come testo (CI4 aggiunge ESCAPE ma non fa l'escape del valore legato). Decisioni riportate in SPEC ("Pannello admin") e nel README UserDetail. PHPUnit 44/44 (4 nuovi test sul Guard), phpstan pulito su `src/`.
- Stato: completato, in attesa di collaudo indipendente (Codex lanciato subito dopo)
- Note per il prossimo: le copie originali di SPEC e design system su Claude vanno allineate a mano. `CLAUDE.md` ha una modifica non committata dell'utente che punta a `docs/design-system/claudeCLAUDE.md`, file inesistente: probabile refuso, lasciato com'e' in attesa dell'autore.

### [2026-09-23 08:00] - Claude
- Tipo: review
- Scope: `_AI-LOG.md`
- Cosa ho fatto: il collaudo Codex di A1-A4 (lanciato alle 07:35) e' stato interrotto dal sistema per memoria insufficiente, non per un difetto trovato ne' per un errore del comando. Stato lasciato: `rolewarden_test` con 0 tabelle (vuoto come prima), nessun `php.exe` attivo, nessuna copia temporanea dell'app trovata; restano modifiche parziali di Codex in `tests/Integration/` (`verify-v1.lib.php`, `verify-v1.php` modificati per leggere il token CSRF in modo diverso, `verify-v1-a1a4.php` e `verify-v1-a1a4.run.py` nuovi), nessun report scritto. Rilasciato il lock di Codex rimasto occupato.
- Stato: interrotto, da rifare
- Note per il prossimo: le correzioni A1-A4 restano non collaudate e non committate. Rilanciare il collaudo solo con memoria libera (PhpStorm occupa ~1,4 GB); gli script parziali di Codex si possono riusare o scartare al prossimo giro.

### [2026-09-23 10:51] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v1-a1a4.php`, `verify-v1-a1a4.sh` (nuovi, sostituiscono `verify-v1-a1a4.run.py` del run Codex interrotto, rimosso), `verify-v1.php` (L08/U13w/P15 da ambiguita' a controlli, M12a nuovo), `verify-v1.lib.php` (ripristinato come in HEAD), output `verify-v1.output.txt`, `verify-v1.prod.output.txt`, `verify-v1-a1a4.development.output.txt`, `verify-v1-a1a4.production.output.txt`, sezione nuova in `tests/Integration/V1-REPORT.md`; `_AI-LOG.md`
- Cosa ho fatto: collaudo in nero delle decisioni A1-A4 del 2026-09-23 e regressione v1.0 sul working tree non committato, in sostituzione di Codex (ucciso per memoria), stesso protocollo: letti solo SPEC, BRIEF, questo log, `docs/design-system/`, `src/Authorization/Contracts/`, README e i file di collaudo; mai aperti controller, model, view, asset, helper, `RouteRegistrar`, `Guard.php`, test unitari ne' il diff di `src/`. Rivisti gli script parziali di Codex prima di usarli (fallback CSRF via magic-link non validato e scorciatoia su X05 annullati). Copia isolata dell'app nello scratchpad, junction a mano, installazione da README su `rolewarden_test` ricreato prima di ogni fase, un solo `php -S` alla volta, development e production. CSRF riletto dalla pagina prima di ogni POST, ogni controllo verifica anche di non essere un rifiuto CSRF.
- Stato: completato. Esito **PASS**: A1-A4 development 49 PASS / 0 FAIL, production 49 PASS / 0 FAIL; regressione `verify-v1.php` 171 PASS / 0 FAIL, `verify-v1.prod.php` 12 PASS / 0 FAIL. **A1-A4 approvate.**
- Note per il prossimo: nessun difetto. Un falso FAIL del primo giro era dello script (cercava un bottone "Revoke", il pannello lo chiama "Remove" come il README), corretto. Ambiguita' da decidere, non decise: (1) A2.DENY, con override negato su `roles.assign` la revoca del proprio ruolo non e' esercitabile via HTTP (la rotta rifiuta con 303 verso la home, ruolo intatto): verificato solo che il rifiuto non viene dall'auto-protezione; (2) minore, la spiegazione del Remove disabilitato sta solo nel `title` del bottone, la nota marginale `rw-anno` e' vuota, mentre il README UserDetail dice "explain in the marginal note" (stesso schema gia' accettato per l'auto-disattivazione). `rolewarden_test` ripristinato allo stato trovato (0 tabelle, md5 del dump identico `b98a95c1...`), mai toccato `rolewarden`; 0 `php.exe`, copia temporanea rimossa (prima la junction), cookie jar e log del server cancellati. Nessun commit. Lock rilasciato.

### [2026-09-23 18:20] - Claude
- Tipo: fix
- Scope: `src/Views/users/show.php`
- Cosa ho fatto: decisione dell'autore sull'ambiguita' minore del collaudo A1-A4: la spiegazione dei controlli disabilitati ora compare nella nota a margine (`rw-anno` + `rw-note`), come chiede il README UserDetail, e non solo nel `title` del bottone (resta anche li'). Vale per Remove del ruolo protetto, Deactivate (la nota sostituisce "reversible" quando il bottone e' bloccato) e Delete. Motivo unico calcolato una volta in cima alla view. PHPUnit 44/44.
- Stato: completato, non committato, non collaudato
- Note per il prossimo: resta aperta l'ambiguita' A2.DENY (override negato su `roles.assign` non esercitabile via HTTP perche' la route di revoca richiede quel permesso). Resa visiva della nota da controllare nel browser.

### [2026-09-23 18:34] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v1-anno.php` (nuovo), `verify-v1-a1a4.php` (A2.UIa aggiunto), `verify-v1-a1a4.sh` (fase "marginal notes" in development e production), output `verify-v1-anno.{development,production}.output.txt`, `verify-v1-a1a4.*.output.txt`, `verify-v1.output.txt`, `verify-v1.prod.output.txt`, sezione nuova in `tests/Integration/V1-REPORT.md`; `_AI-LOG.md`
- Cosa ho fatto: collaudo in nero della decisione delle 18:20 (spiegazione dei controlli disabilitati nella nota a margine di UserDetail) e regressione A1-A4 e v1.0 sul working tree non committato, in sostituzione di Codex (memoria insufficiente), stesso protocollo: letti solo SPEC, BRIEF, questo log, `docs/design-system/`, `src/Authorization/Contracts/`, README e i file di collaudo; mai aperti controller, model, view, asset, helper, `RouteRegistrar`, `Guard.php`, test unitari ne' il diff di `src/`. Copia isolata dell'app nello scratchpad, junction a mano, installazione da README su `rolewarden_test` ricreato prima di ogni fase, un solo `php -S` alla volta, development e production.
- Stato: completato. Esito **PASS**: note a margine development 24 PASS / 0 FAIL, production 24 PASS / 0 FAIL; A1-A4 development 50/0, production 50/0; `verify-v1.php` 171/0; `verify-v1.prod.php` 12/0. **Decisione approvata.**
- Note per il prossimo: nessun difetto. Verificato riga per riga: Remove del ruolo protetto, Deactivate e Delete sulla propria pagina e su quella dell'ultimo super admin disabilitati con la spiegazione nella `rw-anno` della stessa riga e su nessun'altra; controlli attivi e nota ordinaria ("reversible" su Status, vuota su Delete) per utente normale, utente inattivo (Activate) e quando esiste un secondo super admin; note escapate, nessun testo SQL. L'ambiguita' minore "spiegazione solo nel `title`" del collaudo delle 10:51 e' chiusa (A2.UIa). Resta aperta A2.DENY. Osservazione non decisa: se valgono insieme auto-protezione e ultimo super admin la pagina mostra solo il primo motivo. Resa visiva della nota non certificabile senza browser. `rolewarden_test` ripristinato allo stato trovato (0 tabelle, md5 identico `b98a95c1...`), mai toccato `rolewarden`; 0 `php.exe`, copia temporanea rimossa (prima la junction), cookie jar e log del server cancellati. Nessun commit. Lock rilasciato.

### [2026-09-23 19:00] - Claude
- Tipo: docs
- Scope: `README.md`
- Cosa ho fatto: aggiunta la sezione "Creating the first super admin": creazione e attivazione dell'account con `shield:user create` / `activate` (Shield lo crea inattivo), poi assegnazione del ruolo `super-admin` con un solo `INSERT ... SELECT` su `acl_user_roles` per email, con nota sul `tablePrefix`. Query controllata con EXPLAIN sul database locale.
- Stato: completato, non committato
- Note per il prossimo: e' la via manuale; l'installer guidato con creazione del primo super admin resta nella v1.x prevista dalla SPEC ("Installer guidato via browser"), non anticipato.

### [2026-09-25 22:41] - Collaudatore ad Hoc A (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-matrix-ci45.sh`, `verify-matrix-ci45-graft.php` (nuovi), output `verify-matrix-ci45.*.output.txt`, `verify-matrix-ci45.logcheck.txt`, sezione "PHP 8.3 + CI4 4.5" di `tests/Integration/MVP-MATRIX-REPORT.md` (file nuovo); `_AI-LOG.md` (voce trascritta dall'orchestratore)
- Cosa ho fatto: collaudo in nero della voce di fatto "Funziona su PHP 8.3 ... su CI4 4.5" per PHP 8.3.11 + CodeIgniter 4.5.8 + Shield 1.4.1 (Settings 2.4.0), modulo HEAD `e6a20d3`, in sostituzione di Codex, stesso protocollo. La copia della sorella portata a framework 4.5.* non parte (`Config\Kint::$richSort`: scheletro 4.7 su system 4.5, non del modulo), quindi app ricostruita come un acquirente su 4.5 (appstarter 4.5.*, framework fissato, modulo via repository path, `shield:setup`, wiring del README piu' `$userProvider`). E_ALL anche in production, suite v1 riusate senza modifiche in development e production, innesto dal vivo con `AuthGroups.php` di serie piu' `editor`, rollback al batch di Shield e a 0.
- Stato: completato. Esito **FAIL**: 388 PASS / 1 FAIL (verify-v1 dev 170/1, anno dev 24/0, a1a4 dev 50/0, anno prod 24/0, a1a4 prod 50/0, v1.prod 12/0, innesto 58/0). 0 warning/notice/deprecation in 7 fasi. **CI4 4.5 non approvato.**
- Note per il prossimo: D1 (alto) l'override delle view in `app/Views/overrides/RoleWarden/Views/...` non funziona su CI4 4.5: `Config\View::$appOverridesFolder` esiste in `system/View/View.php` solo da v4.7.0 (assente in 4.5.8, 4.6.0, 4.6.4), quindi vale anche per la 4.6. Scelta fra minimo 4.7 o meccanismo alternativo lasciata all'autore. Osservazioni non decise: il README non elenca `$userProvider`; `composer audit` segnala 6 advisory su framework 4.5.8; README "Requirements" per Shield dice ancora "fixed during M0". A2.DENY decisa dall'autore il 2026-09-25 (va bene cosi'). Docker Desktop era spento, avviato dal collaudatore. `rolewarden_test` ripristinato (0 tabelle, md5 `b98a95c1...`), mai toccato `rolewarden`; 0 `php.exe`, copia rimossa. Nessun commit.

### [2026-09-25 22:58] - Collaudatore ad Hoc B (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-matrix-php85.sh`, `verify-matrix-php85-m6.php`, `verify-matrix-php85.load.php`, `verify-matrix-php85.*.output.txt`, sezione "PHP 8.5 + CI4 4.7.4" di `tests/Integration/MVP-MATRIX-REPORT.md` (sezione di A intatta); `_AI-LOG.md` (voce trascritta dall'orchestratore)
- Cosa ho fatto: collaudo in nero della combinazione PHP 8.5.11 (zip ufficiale NTS x64, portable, E_ALL) + CI4 4.7.4 + Shield 1.4.1 + Settings 2.4.0 (ultime su Packagist), in sostituzione di Codex, stesso protocollo; su `src/` solo `php -l` e caricamento delle classi. Copia isolata di `rolewarden-app-test`, installazione da README con lo spark di PHP 8.5 su `rolewarden_test` ricreato a ogni fase, un solo `php -S` su :8085, development e production (E_ALL e soglia di log 9 anche in production); client curl con il PHP 8.3 di sistema (`curl_close()` della lib di collaudo e' deprecata in 8.5). Suite v1 riusate senza modifiche; innesto M6 rieseguito dal vivo.
- Stato: completato. Esito **PASS**: statica pulita (46 file, 33 classi, spark senza deprecation); `verify-v1.php` 170/1, unico FAIL U03 falso positivo per pareggio al secondo (rilanciato: 171/0); anno 24/0 dev e prod; A1-A4 50/0 dev e prod; `verify-v1.prod.php` 12/0; innesto M6 31/0. X05 PASS su PHP 8.5. Log: 0 deprecation/warning/notice. **Combinazione PHP 8.5 + CI4 4.7.4 approvata.**
- Note per il prossimo: nessun difetto del modulo. Ambiguita' non decise: il README UsersList dice "sorting by last login" ma il pannello ordina per ultima attivita' di Shield, cosa che rende U03 sensibile ai tempi. Nella fase 1, senza DB, una prova HTTP ha causato 5 tentativi di connessione a MariaDB come root senza password, tutti rifiutati, nessun dato letto o scritto. `rolewarden_test` ripristinato (0 tabelle, md5 `b98a95c1...`), mai toccato `rolewarden`; copia, PHP portable e composer.phar rimossi, 0 `php.exe`. Per rilanciare `verify-matrix-php85.sh` servono `RW_APP85` e `RW_PHP85`. Nessun commit.

### [2026-09-25 23:10] - Claude
- Tipo: docs
- Scope: `composer.json`, `composer.lock`, `README.md`, `docs/SPEC.md`, `docs/BRIEF-MVP.md`, `_AI-LOG.md`
- Cosa ho fatto: decisioni dell'autore del 2026-09-25. A2.DENY accettata cosi' (registrata in SPEC). D1 del Collaudatore A: minimo alzato a CodeIgniter 4.7 (`codeigniter4/framework: ^4.7` spostato da require-dev a require, cosi' Composer rifiuta l'installazione su 4.5/4.6 invece di rompere in silenzio la sovrascrittura delle view); README, SPEC, BRIEF (tabella stack e voce di fatto) allineati. README: requisito Shield `^1.4` al posto di "fixed during M0" e aggiunta la riga `$userProvider` nella sezione di wiring, che mancava (osservazione di A). PHPUnit 44/44.
- Stato: parziale, in attesa del collaudo PHP 8.3 + CI4 4.7.0 (nuovo minimo)
- Note per il prossimo: ambiguita' UsersList "last login" vs ultima attivita' ancora da decidere dall'autore.

### [2026-09-26 03:44] - Collaudatore ad Hoc C (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-matrix-ci470.sh`, `verify-matrix-ci470.wire.php` (nuovi), output `verify-matrix-ci470.*.output.txt`, `verify-matrix-ci470.logcheck.txt`, sezione "PHP 8.3 + CI4 4.7.0" di `tests/Integration/MVP-MATRIX-REPORT.md` (sezioni di A e B intatte); `_AI-LOG.md` (voce trascritta dall'orchestratore)
- Cosa ho fatto: collaudo in nero del nuovo minimo, PHP 8.3.11 + CodeIgniter 4.7.0 esatta + Shield 1.4.1 (Settings 2.4.0), modulo HEAD `e6a20d3` con working tree (`composer.json` con `codeigniter4/framework ^4.7`), in sostituzione di Codex, stesso protocollo. App ricostruita come un acquirente (appstarter 4.7.0, framework fissato, modulo via repository path, `shield:setup`) con il wiring SOLO del README attuale: `$userProvider`, `RouteRegistrar`, vista di login. Suite v1 e innesto di A riusati senza modifiche, E_ALL e soglia di log 9 anche in production. In piu', rifiuto su 4.6: appstarter 4.6.* con framework fissato, `composer require` del modulo senza e con `-W`.
- Stato: completato. Esito **PASS**: 389 PASS / 0 FAIL (verify-v1 dev 171/0, anno dev 24/0, a1a4 dev 50/0, anno prod 24/0, a1a4 prod 50/0, v1.prod 12/0, innesto 58/0). X05 PASS (D1 chiuso sul minimo). 0 warning/notice/deprecation in 7 fasi. Rifiuto su 4.6: 2 su 2 (exit 2, conflitto con `^4.7`, nulla installato). **PHP 8.3 + CI4 4.7.0 approvata; il README basta per il wiring.**
- Note per il prossimo: nessun difetto. Osservazione non decisa: con il solo wiring del README, dopo il login si atterra sulla `/` di serie di Shield e non sul pannello; SPEC e BRIEF non lo stabiliscono. Informativo: `composer audit` su 4.7.0 segnala 5 advisory, tutte corrette in 4.7.4. `rolewarden_test` ripristinato (0 tabelle, md5 `b98a95c1...`), mai toccato `rolewarden`; 0 `php.exe`, app rimosse. Nessun commit.

### [2026-09-26 08:00] - Claude
- Tipo: docs
- Scope: `docs/BRIEF-MVP.md`, `_AI-LOG.md`
- Cosa ho fatto: chiusura della matrice di versioni con tre collaudatori ad Hoc (A: PHP 8.3 + CI4 4.5.8 FAIL per D1, da cui il minimo alzato a 4.7; B: PHP 8.5 + CI4 4.7.4 PASS; C: PHP 8.3 + CI4 4.7.0 PASS, rifiuto Composer su 4.6 confermato). Spuntata la definizione di fatto in BRIEF-MVP con riferimento ai report. Lock rilasciato.
- Stato: completato. **Definizione di fatto dell'MVP interamente verificata.**
- Note per il prossimo: aperte per l'autore, non bloccanti: (1) README UsersList "sorting by last login" contro ordinamento per ultima attivita' di Shield; (2) dove atterrare dopo il login con il solo wiring del README (oggi la `/` di Shield); (3) valutare se consigliare nel README CI4 >= 4.7.4 per le 5 advisory di 4.7.0. Copie originali di SPEC/BRIEF/design system su Claude da riallineare a mano (minimo CI4 4.7, A2.DENY, DoD spuntata).

### [2026-09-26 03:58] - Claude
- Tipo: docs
- Scope: `docs/design-system/components/UsersList/README.md`, `_AI-LOG.md`
- Cosa ho fatto: decisione dell'autore sull'ambiguita' di B: l'elenco utenti ordina per ultima attivita' (timestamp last-active di Shield), non per ultimo login. Allineato il README del componente UsersList (descrizione, dati forniti, colonna "Last active", ordinamento).
- Stato: completato
- Note per il prossimo: l'etichetta della colonna nel pannello (`src/Language/en/RoleWarden.php`, chiave `lastLogin`, "Last login") e i `preview.html` di UsersList/UserDetail dicono ancora "Last login": da allineare se l'autore lo chiede. Copia originale del design system su Claude da riallineare a mano.

### [2026-09-26 04:15] - Collaudatore ad Hoc D (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v1.php` (U02-U05 riscritti, U02b e U05b nuovi), output `verify-v1.output.txt`, `verify-v1.prod.output.txt`, sezione nuova in fondo a `tests/Integration/V1-REPORT.md`; `_AI-LOG.md` (voce trascritta dall'orchestratore)
- Cosa ho fatto: collaudo in nero della decisione del 2026-09-26 (elenco utenti ordinato per ultima attivita' di Shield, etichetta "Last active" in elenco e dettaglio) sul working tree non committato, in sostituzione di Codex, stesso protocollo. U03/U04 ora ricavano l'ordine atteso da `users.last_active` impostato via SQL con valori distinti e distanti giorni: niente piu' dipendenza dai tempi. Nuovi controlli: nessun "Last login" in elenco e dettaglio, `<dt>Last active</dt>` nel dettaglio, "Never" nella riga di un utente senza attivita'. Development e production.
- Stato: completato. Esito **PASS**: `verify-v1.php` 173 PASS / 0 FAIL, `verify-v1.prod.php` 12 PASS / 0 FAIL. **Decisione approvata.**
- Note per il prossimo: nessun difetto. Ambiguita' minore non decisa: posizione degli utenti senza attivita' nei due versi dell'ordinamento (oggi in fondo in decrescente, in testa in crescente), non specificata dal README UsersList. Incidente di procedura: al primo lancio il `.env` della copia puntava ancora a `rolewarden`, quindi `spark migrate` e `RoleWardenSeeder` sono girati su `rolewarden` prima che le fixture fallissero, senza richieste HTTP. `verify-v1.sh` non prepara da solo il `.env` della copia: va fatto a mano come in `verify-v1-a1a4.sh`. `rolewarden_test` ripristinato (0 tabelle, md5 `b98a95c1...`); 0 `php.exe`, copia rimossa. Nessun commit.

### [2026-09-26 04:25] - Claude
- Tipo: fix
- Scope: `src/Language/en/RoleWarden.php`, `src/Views/users/{index,show}.php`, `docs/design-system/` (README, tokens.json, UsersList e UserDetail README/preview), `composer.json`, `README.md`, `docs/SPEC.md`, `docs/BRIEF-MVP.md`, `_AI-LOG.md`
- Cosa ho fatto: decisioni dell'autore del 2026-09-26. Etichetta del pannello "Last login" -> "Last active" (chiave `lastActive`) in elenco e dettaglio, allineati preview ed esempi del design system; U03 adattato dal Collaudatore D (PASS). README: come atterrare sul pannello dopo il login (`$redirects['login']`). Minimo CodeIgniter portato a `^4.7.4` (advisory di sicurezza di 4.7.0), gia' coperto dalla matrice. Primo push su `origin` (github.com:Tullio69/rolewarden-ci4, branch `master`). Verificato in sola lettura l'incidente di D su `rolewarden`: ultima migrazione ancora del 2026-09-22 (batch 2), nessuna tabella con `update_time` dall'avvio del container (2026-09-25 20:22), conteggi `acl_*` invariati: nessuna scrittura. PHPUnit 44/44.
- Stato: completato
- Note per il prossimo: aperta per l'autore la posizione degli utenti senza attivita' nell'ordinamento. Rischio da chiudere: `verify-v1.sh` usato da solo lascia la copia puntata su `rolewarden`; chi lo lancia deve preparare il `.env` o usare i driver `verify-matrix-*.sh`. Copie originali di SPEC/BRIEF/design system su Claude da riallineare a mano.

### [2026-09-26 04:40] - Claude
- Tipo: fix
- Scope: `tests/Integration/verify-v1.sh`, `_AI-LOG.md`
- Cosa ho fatto: chiuso il rischio emerso dall'incidente del Collaudatore D. `verify-v1.sh` ora si ferma (exit 4, nulla eseguito) se il `.env` della copia non contiene esattamente una riga `database.default.database = rolewarden_test`: CI4 fa vincere il `.env` sulle variabili passate dallo script, quindi senza controllo una copia puntata su `rolewarden` veniva migrata e seminata li'. Provato su copie finte (senza `.env`, `rolewarden`, tra virgolette, due righe, solo commentata, `rolewarden_test2`: tutti fermati) e sulla sola condizione con le varianti valide (passano). Nessun accesso al database durante le prove. Push su `origin` del commit precedente.
- Stato: completato
- Note per il prossimo: il controllo e' infrastruttura del collaudo, non un'asserzione: non cambia cosa viene verificato.

### [2026-09-26 04:50] - Claude
- Tipo: docs
- Scope: `docs/design-system/components/UsersList/README.md`, `_AI-LOG.md`
- Cosa ho fatto: decisione dell'autore sull'ambiguita' del Collaudatore D: si tiene il comportamento attuale e lo si scrive nel README di UsersList. Gli utenti senza attivita' ("Never") vanno in fondo nell'ordine dal piu' recente e in testa nell'ordine dal meno recente.
- Stato: completato
- Note per il prossimo: U04 in `verify-v1.php` oggi stampa la posizione degli utenti senza attivita' senza giudicarla (riga `[INFO]`); ora che la specifica la fissa, al prossimo collaudo va trasformata in controllo.

### [2026-09-26 05:20] - Collaudatore ad Hoc E (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v1.php`, `verify-v1.output.txt`, `verify-v1.prod.output.txt`, `V1-REPORT.md`; database `rolewarden_test`; `_AI-LOG.md` (voce trascritta dall'orchestratore)
- Cosa ho fatto: collaudo in nero, in sostituzione di Codex, stesso protocollo. La riga [INFO] U04 diventa quattro controlli (U04a-d) contro la voce "Sorting" del README UsersList: elenco percorso tutto seguendo "Next" in entrambi i versi, utenti senza attivita' in fondo dal piu' recente e in testa dal meno recente, righe con attivita' nell'ordine esatto del database, ogni utente una sola volta, `aria-sort` mantenuto su ogni pagina. Condizioni di U04c/U04d provate anche su ordini sbagliati costruiti a mano: falliscono come devono. verify-v1.sh completo sul codice committato (HEAD `dafd861`), `.env` della copia preparato prima del lancio (il controllo su `rolewarden_test` non ha fermato nulla).
- Stato: completato. Esito **PASS**: development 177 PASS / 0 FAIL, production 12 PASS / 0 FAIL. **Approvato.**
- Note per il prossimo: nessun difetto, nessuna nuova ambiguita'. `rolewarden_test` ripristinato, md5 `e682501e...` identico prima e dopo (0 tabelle; l'md5 differisce dal `b98a95c1...` delle sessioni precedenti pur con 0 tabelle, probabilmente per l'intestazione del dump dopo la ricreazione del database); `rolewarden` non toccato (solo metadati `information_schema`, invariati); 0 `php.exe`, copia rimossa. Nessun commit.

### [2026-09-26 05:30] - Claude
- Tipo: docs
- Scope: `docs/BRIEF-v1.0.md` (nuovo), `CLAUDE.md`, `_AI-LOG.md`
- Cosa ho fatto: aperta la v1.0. Scritto con l'autore il brief v1.0 come documento su Claude (originale: https://claude.ai/code/artifact/795055ee-64e6-4f32-90e7-7e8be2dc3d3b), approvato ed esportato in `docs/BRIEF-v1.0.md`. Nove tappe V0-V8 (ambiente demo, riscontri e impostazioni, account, log attivita', email di sicurezza, temi, importazione CSV, confezione, demo e documentazione), definizione di fatto con 12 voci funzionali e 8 di pubblicazione. `CLAUDE.md` ora rimanda anche al brief v1.0.
- Stato: completato
- Note per il prossimo: la prima tappa e' V0 e richiede hosting e accessi per rolewarden.com dall'autore. Decisioni aperte nel brief: Tailwind o CSS a mano (blocca V5), lingue dell'interfaccia e pacchetto senza Composer (V7), prezzo e licenza (pubblicazione). Da riportare nella SPEC: il nome RoleWarden risulta ancora "da scegliere" nella tabella delle decisioni aperte.

### [2026-09-26 11:22] - Codex
- Tipo: review
- Scope: `tests/Integration/verify-v0.py`, `verify-v0.output.json`, `verify-v0.environment.txt`, `V0-REPORT.md`; `_AI-LOG.md`
- Cosa ho fatto: collaudo indipendente V0 limitato alle prove accessibili via HTTP sulla replica. Letti contratti pubblici e specifica, nessun file implementativo vietato aperto. Esecuzione finale 64 PASS / 0 FAIL, 22 risposte: quattro login e identita' nel pannello, noindex su 200/302/303/404, robots.txt, home finali identiche. Scansioni segreti solo con nomi dei file; assenza di credenziali reali non certificata.
- Stato: bloccato, V0 non approvata. Docker engine nega l'accesso al pipe; anche Git Bash termina con Win32 error 5. Deploy, reset, cancellazioni, mail sink, rifiuti fast-forward e guardia database non eseguiti. Nessun difetto V0 dimostrato; ambiguita' confine V0/V8 separata nel rapporto.
- Note per il prossimo: riprendere in sessione con accesso autorizzato a Docker. Deploy finali non eseguibili, quindi stato pulito DB NON certificato; login possono avere aggiornato sessioni/log/ultima attivita'. Nessuna cancellazione ne' modifica a origin/.env. Repo demo host pulito e HEAD invariato fc75c2b; nessun database/container vietato toccato, nessun commit, nessuna credenziale in file. Lock rilasciato.

### [2026-09-26 09:40] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v0.docker.py`, `verify-v0.mailprobe.php` (nuovi), sezione aggiunta in `V0-REPORT.md`; container `rolewarden-demo-web` e `rolewarden-demo-db` (database `rolewarden_staging`, `rolewarden_demo`); `_AI-LOG.md`
- Cosa ho fatto: collaudo in nero della parte Docker di V0, in sostituzione di Codex, stesso protocollo (nessun file vietato aperto). Eseguiti: deploy di staging e demo, login, cancellazione HTTP di un ruolo non di sistema e di un utente, reset e confronto delle righe (staging), 503 osservato durante tre reset con noindex, email di `mail()`, del servizio Email di CI4 e del link magico via Apache tutte nel sink. Segreti classificati a mano senza leggere la logica.
- Stato: parziale. Esito **PARZIALE, 0 FAIL, V0 non approvata**: l'esecuzione e' stata interrotta dall'host per memoria insufficiente durante il punto 2 sulla demo; punti 6 (fast-forward) e 7 (guardia `.env`) non eseguiti, output JSON non scritto. Ripristino fatto: `deploy.sh demo` (exit 0), `.eml` di prova rimossi. Stato finale: `fc75c2b` su entrambi, origin `/origin`, `.env` intatti, righe uguali al primo reset.
- Note per il prossimo: nessun difetto. Ambiguita' A1 (vetrina, confermata), A2 (replica senza cron per il reset orario), A3 (la home di staging dice reset orario, il README no). Rilanciare `verify-v0.docker.py` completo con `RW_REPLICA_DB_PASSWORD` nell'ambiente quando c'e' memoria: le fasi 6, 7, 8 e il ripristino finale dello script non sono mai state eseguite. Non toccati rolewarden-db, scolibro_*, repo host rolewarden-demo. Nessun commit.

### [2026-09-26 23:21] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v0.docker.py` (fasi separate con stato in `RW_V0_STATE`, poller a 100 ms, controlli A2/A3, niente 503 durante i deploy rifiutati, `sql()` restituisce liste), `verify-v0.docker.output.json` (nuovo), sezione aggiunta in fondo a `V0-REPORT.md`; container `rolewarden-demo-web` e `rolewarden-demo-db` (database `rolewarden_staging`, `rolewarden_demo`); `_AI-LOG.md`
- Cosa ho fatto: collaudo V0 completo e ripetuto dall'inizio sulla versione `ab9348f`, in sostituzione di Codex, stesso protocollo, nessun file vietato aperto. Tutti gli 8 punti, il 2 su entrambi gli ambienti. Punto 6 in tre casi (main avanti a staging, staging non fast-forward, main=staging entrambi riscritti) con divergenza creata solo in `/tmp` del container. Punto 7 in tre casi su una copia di riserva del `.env`. Riverificate A2 (il runbook dichiara che la replica non ha cron, e cron non gira) e A3 (la home di staging non promette piu' un reset orario).
- Stato: completato. Esito **PASS**: 330 PASS / 0 FAIL, 38 INFO, 92 risposte HTTP. Per punto: 1 15, 2 36, 3 16, 4 5, 5 184, 6 26, 7 15, 8 2, A2 2, A3 2, finale 14, contorno 13. **V0 approvata per quanto verificabile sulla replica.**
- Note per il prossimo: nessun difetto, nessuna nuova ambiguita' (A1 decisa, A2 e A3 chiuse). Incidente dello script, non dell'app: la prima esecuzione della fase reset ha dato 12 FAIL falsi (tupla contro lista dopo il JSON dello stato), causa verificata, script corretto e fase rieseguita per intero. Restano limiti: firewall SMTP e cron orario solo sul VPS, scansione segreti limitata alle righe con parole sensibili. Osservazione informativa: header `X-Powered-By: PHP/8.3.35`. Stato finale: `ab9348f` su staging e demo, origin `/origin`, `.env` intatti, righe uguali al primo reset (4/12/8/8/15, 0 override, 10 migrazioni), sink e `/tmp` vuoti. Non toccati rolewarden-db, scolibro_*, repo host rolewarden-demo. Nessun commit. Lock rilasciato.

### [2026-09-26 23:20] - Claude
- Tipo: feature
- Scope: repo `../rolewarden-demo` (nuovo, commit fino a `ab9348f` su `main` e `staging`, solo locale); qui `docs/SPEC.md`, `_AI-LOG.md` e i file V0 dei collaudatori in `tests/Integration/`
- Cosa ho fatto: V0 Ambiente preparata e collaudata in locale. Nuovo repo `rolewarden-demo`: app ospite CI4 4.7.4 con Shield e il modulo dal repo privato (git via SSH, commit fissato nel lock), wiring solo da README, `DemoSeeder` con due account pubblici, `ops/` (deploy solo fast-forward, reset con guardia sul nome del database e 503, vhost Apache con noindex, mail sink per `mail()`, firewall SMTP e cron orario in `provision.sh`), replica Docker su porte 8090/3310. Corrette durante le prove: gruppi di esempio di Shield importati come ruoli (AuthGroups ridotto a `user`), `php.ini` di produzione nella replica, URL senza `index.php`; poi A2/A3 del collaudo (testi su reset orario e cron). Decisione dell'autore su A1 registrata in SPEC: la modalita' vetrina nasce in V8.
- Stato: completato. Collaudo: Codex solo parte HTTP (Docker negato alla sua sandbox), poi Collaudatore ad Hoc, interrotto una volta per memoria dell'host e rieseguito completo: **330 PASS / 0 FAIL, V0 approvata sulla replica.**
- Note per il prossimo: restano da fare sul VPS vero, quando l'autore da' gli accessi: messa online e verifica dal vivo di firewall SMTP e reset orario. Il repo `rolewarden-demo` va creato su GitHub dall'autore (privato) per il push. Osservazioni non bloccanti dal collaudo: header `X-Powered-By` esposto (valutare `expose_php = Off` nel provisioning), un deploy rifiutato aggiorna comunque i riferimenti remoti con `git fetch`.

### [2026-09-26 23:30] - Claude
- Tipo: fix
- Scope: repo `../rolewarden-demo` (`ops/php/rolewarden.ini`, ex `mail-sink.ini`; `ops/server/provision.sh`, `docker/web/entrypoint.sh`), commit `43817b0` su `staging` e `main`, solo locale
- Cosa ho fatto: su richiesta dell'autore, chiusa l'osservazione del collaudo V0 sull'header `X-Powered-By`: l'ini PHP condiviso da web e CLI ora imposta anche `expose_php = Off`. Verificato sulla replica ricostruita: nessun `X-Powered-By` su staging e demo, `mail()` finisce ancora nel sink (messaggio di prova rimosso), deploy di staging e fast-forward della demo riusciti.
- Stato: completato
- Note per il prossimo: il repo `rolewarden-demo` non ha ancora un remoto; il push si fa quando l'autore crea `Tullio69/rolewarden-demo` su GitHub.

### [2026-09-27 02:05] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v0-live.py` e `verify-v0-live.output.json` (nuovi), sezione "Collaudo V0 dal vivo sul VPS" in fondo a `V0-REPORT.md`; sul VPS solo `/home/rolewarden` (checkout staging e demo, `~/tmp/v0live` temporanea, `~/mail-sink`) e i database `rolewarden_staging` e `rolewarden_demo`; `_AI-LOG.md`
- Cosa ho fatto: collaudo in nero dal vivo di V0 su staging.rolewarden.com e demo.rolewarden.com (`48971ef`), in sostituzione di Codex, stesso protocollo, nessun file vietato aperto. Lo script gira sul server via SSH, con HTTP `curl --resolve` e certificato verificato. Eseguiti tutti gli 8 punti, piu' l'osservazione del reset orario vero delle 02:00.
- Stato: completato. Esito **PASS**: 399 PASS / 0 FAIL, 24 INFO, 73 risposte HTTP. Per punto: 1 19, 2 36, 3 24, 4 4, 5 14+219, 6 32, 7 16, 8 11, contorno 8, finale 16. **V0 approvata dal vivo.**
- Note per il prossimo: nessun difetto. Ambiguita' non decise: B1, `HEAD /` risponde 404 su entrambi (il check del runbook usa `curl -sI`); B2, HTTP in chiaro serve l'app senza redirect a HTTPS. Osservazione: la regola firewall SMTP facoltativa NON e' attiva (porta 587 verso smtp.gmail.com OPEN). Stato finale: `48971ef` su entrambi, origin, `.env` (sha256) e crontab invariati, righe 4/12/8/8/15/0/0/10 come al primo deploy, `~/mail-sink` e `~/tmp` vuoti. Nulla toccato fuori da `/home/rolewarden` e dai due database. Nessun commit, nessun push.

### [2026-09-27 02:10] - Claude
- Tipo: feature
- Scope: repo `../rolewarden-demo` (fino a `48971ef` su `staging` e `main`, pushati); VPS `rolewarden.com` (solo `/home/rolewarden`: checkout, `~/bin/mail-sink`, deploy key, crontab); qui `_AI-LOG.md` e i file del collaudo dal vivo
- Cosa ho fatto: V0 messa online. Il VPS si e' rivelato un host Virtualmin condiviso con una ventina di siti (utente `rolewarden` senza sudo): abbandonati provision.sh e vhost propri; noindex, 503 e rimozione di X-Powered-By spostati in `public/.htaccess` (con `SymLinksIfOwnerMatch`, l'unica opzione symlink ammessa da Virtualmin); `public_html` dei due sottodomini come symlink a `app/public`; reset che svuota le tabelle invece di ricreare il database; mail sink per pool FPM impostato dall'autore in Virtualmin. Durante l'impostazione, una riga `sendmail_path` scritta senza `php_admin_value[...]` ha fermato PHP-FPM 8.4 (00:29-00:31) per tutti i siti 8.4 del server; corretta dall'autore da root, tutti i pool ripartiti. Risolti anche il redirect di staging (alias `*.rolewarden.com` del dominio principale, tolto in Virtualmin) e il certificato autofirmato di staging (Let's Encrypt richiesto sul sottodominio).
- Stato: completato. **V0 chiusa**: approvata sulla replica (330/0) e dal vivo (Collaudatore ad Hoc, 399 PASS / 0 FAIL, compreso un reset orario reale alle 02:00).
- Note per il prossimo: ambiguita' dal collaudo dal vivo, da decidere dall'autore: B1 `HEAD /` risponde 404 mentre `GET /` 200; B2 `http://` serve l'app senza redirect a HTTPS. Osservazione: la regola firewall SMTP facoltativa non e' attiva, l'isolamento email regge sul solo `sendmail_path` del pool. Lezione: prima di ricaricare PHP-FPM su un server condiviso si lancia `php-fpm8.4 -t`. Prossima tappa del brief: V1 (riscontri e impostazioni).

### [2026-09-27 13:50] - Claude
- Tipo: review
- Scope: `_AI-LOG.md`; runtime del plugin Codex (fuori dal repo)
- Cosa ho fatto: collaudo indipendente V1 (commit 86f6935) non ancora eseguito. Primo lancio: Codex si e' fermato correttamente per due server residui di una mia prova (spark serve 8000, php -S 8001), chiusi da me. Nel rilancio ho usato per errore `&` invece del lancio in background previsto da CLAUDE.md; chiudendo quel processo ho lasciato rotto un broker del plugin Codex (`broker.json` del 2026-09-26 11:19), e i due rilanci successivi sono rimasti fermi a "Starting Codex task thread" per circa 2h40 senza che me ne accorgessi. Chiusa la catena di processi Codex, `broker.json` rinominato in `broker.json.stale-2026-09-26`, rilanciato: il thread e' partito, ma il sistema ha fermato il processo per memoria insufficiente. Nessun rilancio automatico, come da istruzioni.
- Stato: bloccato, V1 non collaudata. `rolewarden_test` vuoto; nessun processo Codex/PHP attivo; resta uno script parziale di Codex, `tests/Integration/verify-v1-m1.py` (75 righe), non committato.
- Note per il prossimo: rilanciare il collaudo V1 con lo stesso mandato (scratchpad `v1-collaudo.md`) quando la memoria lo permette, verificando subito che il thread parta. Il database di collaudo gira su rolewarden-db porta 3307 (la 3306 e' di scolibro). Lezione: dopo ogni lancio di Codex controllare entro pochi secondi che compaia "Thread ready"; mai chiudere a forza i processi del plugin senza ripulirne lo stato.

### [2026-09-27 14:50] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v1-m1.php`, `verify-v1-m1.output.txt`, `verify-v1-m1.server.log`, `verify-v1-m1.regression.output.txt`, `V1M1-REPORT.md` (rimosso lo script parziale `verify-v1-m1.py` di Codex); `_AI-LOG.md`; copia isolata di rolewarden-app-test e `rolewarden_test` su rolewarden-db porta 3307
- Cosa ho fatto: collaudo indipendente in nero della V1 (commit 86f6935) al posto di Codex, fermato per memoria. Installazione per README a 3631fd2 e aggiornamento a 86f6935 per sostituzione della cartella, rollback della migrazione, installazione nuova; toast in forma statica e JSON della matrice, permessi `settings.view`/`settings.update` e voce di menu, schermata Impostazioni, ruolo predefinito via `/register` di Shield e dal pannello, regressione `verify-v1.sh`, log a soglia massima.
- Stato: completato. **PASS**: 58/58 in `verify-v1-m1.php`; regressione 176/177 in development e 12/12 in production, con l'unico FAIL (D04) dovuto al pattern `rolewarden/settings` ormai superato dalla decisione V1, il resto del pattern ricontrollato da G05. Nessun difetto. Approvazione del collaudo HTTP; resta il controllo visivo in browser chiesto dal brief.
- Note per il prossimo: sei ambiguita' da decidere dall'autore, dettagli in `V1M1-REPORT.md`: aria-live assente sulla pila statica in `<noscript>`; errori di validazione in un blocco sopra il modulo invece che sotto il controllo; messaggi JSON 404 che dicono cosa e' successo ma non cosa fare, e successo senza messaggio; ruolo predefinito cancellato che resta salvato come slug e tornerebbe attivo se ricreato; ruolo importato "Super Admin" (non flaggato) offerto come predefinito; POST senza `default_role` salvato come None. D04 di `verify-v1.php` va aggiornato. Snapshot e ripristino di `rolewarden_test` con md5 identico `7342dc7c43a82c7b84781d76de51d6d1`; `rolewarden` non toccato; nessun `php.exe` attivo, copia e file temporanei rimossi. Nessun commit.

### [2026-09-27 18:30] - Claude
- Tipo: feature
- Scope: repo `../rolewarden-demo` (`2f3ffe4` su `staging` e `main`, pushati); VPS (deploy di staging e demo); qui `_AI-LOG.md`
- Cosa ho fatto: V1 messa online. Push del modulo (`483bf3d`); nel repo demo il lock porta il modulo da `028e6e4` a `483bf3d` su `staging`; deploy di staging, con la migrazione `AddSettingsPermissions` applicata; verifica dal vivo (admin: voce Settings, pagina 200, salvataggio con toast "Settings saved."; viewer: nessuna voce Settings, pagina respinta con 302; noindex presente); fast-forward di `main` e deploy della demo, anche li' migrazione applicata, Settings 200 per l'admin e certificato valido.
- Stato: completato. **V1 chiusa**: collaudo indipendente 58/58 (Collaudatore ad Hoc) e verifica dal vivo.
- Note per il prossimo: sei questioni del collaudo V1, da decidere dall'autore: (1) ruolo predefinito cancellato che resta salvato per slug e torna attivo se lo slug viene ricreato; (2) il ruolo "Super Admin" importato da Shield e' ordinario e viene offerto come predefinito; (3) un POST senza `default_role` salva "None" invece di essere rifiutato; (4) errori di validazione sopra il form invece che "under the control"; (5) i messaggi JSON "not found" della matrice non dicono cosa fare; (6) `aria-live` mancante sulla pila statica senza JS. Il controllo D04 di `verify-v1.php` e' superato da V1 (si aspetta che il menu non abbia la voce Settings) e va aggiornato al prossimo collaudo. `rolewarden-db` resta acceso sulla porta 3307. Prossima tappa: V2 (account).

### [2026-09-27 23:23] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v2.php`, `verify-v2.extra.php`, `verify-v2.run.py` (di Codex, completati), `verify-v2.adapt.php` (nuovo), output `verify-v2.*.output.txt`, `verify-v2.environment.txt`, `V2-REPORT.md` riscritto; `_AI-LOG.md`; copia isolata di rolewarden-app-test e `rolewarden_test` su rolewarden-db porta 3307
- Cosa ho fatto: collaudo in nero di V2 Account su `5c7bfc5`, in sostituzione di Codex (quota esaurita), stesso protocollo, nessun file vietato aperto. Ripresi gli script di Codex rimasti bloccati dal suo ambiente. Corretta la scelta non verificabile della sessione in D05 e aggiunti i toast delle azioni nuove, l'elenco della sessione rientrata, i controlli negativi, l'escape dello user agent, la finestra di aggiornamento e il ruolo predefinito col modulo V2. Eseguita la regressione `verify-v1.sh` e `verify-v1-m1.php`, entrambi invariati.
- Stato: completato. Esito **FAIL per un solo difetto minore**: 280/282 PASS (principale 188/188, extra 77/77, adapt 15/17). Regressione: v1 176/177 (D04 già noto) + 12/12 production; m1 48/58, con 8 FAIL superati da V2 e 2 = D1. **V2 non approvata** finché D1 non è corretto o l'autore non decide A2. Controllo visivo in browser dovuto.
- Note per il prossimo: D1: con la cartella V2 e senza `acl_sessions` (tra sostituzione della cartella e migrate, oppure dopo il rollback delle migrazioni V2), chi è connesso riceve HTTP 500 sul pannello, in development con il testo SQL a schermo, e chi ha navigato nella finestra viene disconnesso. Verificate le affermazioni dello sviluppatore: E04/X02/X03 corretti da a0327fe; toast CSRF in production corretto da 5c7bfc5; D05 plausibilmente dovuto allo script, non dimostrabile. Ambiguità A1-A7 in `V2-REPORT.md`: revoca con solo `sessions.revoke` riuscita via POST diretto; pannello durante la finestra di aggiornamento; errore super admin in un toast invece che sotto il controllo; tentativi rimanenti non nominati al login; POST parziale delle impostazioni; default di Remember me non documentato; README "one option". Dump di `rolewarden_test` identico prima e dopo (SHA256 `f7f37c04…e21e64`, 10 esecuzioni, 0 tabelle alla fine); nessun php.exe o python.exe residuo; `verify-v2.work` rimossa. Restano in `%TEMP%` 26 file `rwv1-*.jar`, cancellazione negata dai permessi. Nessun commit.

### [2026-09-27 23:45] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v2.run.py` (revisione 37bb47f), `verify-v2.adapt.php` (nuovi controlli U02s/U04s/U05s e U06), output `verify-v2.output.txt`, `verify-v2.extra.output.txt`, `verify-v2.adapt.output.txt`, `verify-v2.environment.txt`, sezione di riverifica in `V2-REPORT.md`; `_AI-LOG.md`; copia isolata di rolewarden-app-test e `rolewarden_test` su porta 3307
- Cosa ho fatto: riverifica di V2 su `37bb47f` (5c7bfc5 + correzione di D1), stesso mandato e stesse regole, nessun file d'implementazione aperto. Rieseguite la suite di aggiornamento, compresa la verifica che chi naviga nella finestra tra sostituzione della cartella e migrate resti connesso, poi la suite principale e la extra in development e production.
- Stato: completato. Esito **PASS**: 290/290 (adapt 25/25, principale 188/188, extra 77/77). **D1 corretto**: nella finestra e dopo il rollback con la cartella V2, login, pannello e home rispondono 200, senza testo SQL e con log vuoti; chi naviga nella finestra resta connesso (U06). A7 corretta nel README. **V2 approvata per il collaudo HTTP.**
- Note per il prossimo: restano dovuti il controllo visivo in browser e le decisioni dell'autore su A1-A6, riportate in `V2-REPORT.md` e non decise. Regressione V1 non rieseguita (non richiesta): vale l'esito su 5c7bfc5. Dump di `rolewarden_test` identico prima e dopo (SHA256 `f7f37c04…e21e64`, 0 tabelle alla fine); nessun php.exe o python.exe residuo; `verify-v2.work` rimossa. Nessun commit.

### [2026-09-27 23:05] - Claude
- Tipo: feature
- Scope: `src/Account/Sessions.php`, `src/Settings/SignIn.php`, `src/Filters/SignInThrottle.php`, `src/Controllers/AccountController.php`, `SettingsController.php`, `UsersController.php`, `src/Config/` (Events, Registrar, RouteRegistrar, RoleWarden), migrazioni `CreateSessions` e `AddSessionPermissions`, seeder, viste `account/`, `partials/sessions.php`, `partials/flash.php`, `settings/index.php`, `users/show.php`, `layouts/panel.php`, `auth/login.php`, `permissions/index.php`, lingua, CSS, JS, `docs/SPEC.md`, `README.md`, `tests/Unit/Settings/SignInTest.php`; commit 0ffc76e, dd56279, a0327fe, 5c7bfc5, 37bb47f
- Cosa ho fatto: V2 Account. Decisioni approvate dall'autore e scritte nella specifica prima del codice: tabella `acl_sessions` (con `remember_selector`), throttling per IP e blocco per email contati da `auth_logins`, durata sessione per inattivita'. Profilo con cambio password (chiude le altre sessioni), schermata Sessioni, sessioni altrui nel dettaglio utente con `sessions.view`/`sessions.revoke`, sezione Sign-in delle Impostazioni (ricordami salvato nella `Auth.sessionConfig` di Shield). Su richiesta dell'autore, margine della schermata Permissions allineato a Roles. Corretti tre difetti emersi dal collaudo: rientro con remember-me tracciato solo alla richiesta successiva (a0327fe), messaggio flash `error` di CI4 non mostrato come toast in production (5c7bfc5), pannello in 500 senza la tabella delle sessioni (37bb47f).
- Stato: completato. **V2 approvata dal collaudo HTTP**: Codex bloccato prima dall'ambiente (processi negati) e poi dalla quota; Collaudatore ad Hoc 280/282 su 5c7bfc5, riverifica 290/290 su 37bb47f.
- Note per il prossimo: resta il controllo visivo in browser di Profilo, Sessioni e sezione Sign-in. Ambiguita' A1-A6 in `tests/Integration/V2-REPORT.md`, da decidere dall'autore (A1: `sessions.revoke` senza `sessions.view` revoca via POST diretto). Il `.env` di `../rolewarden-app-test` ora punta alla porta 3307 (prima 3306, che e' scolibro). In `%TEMP%` restano 26 file `rwv1-*.jar` degli script di collaudo, da togliere a mano. Nessun push.

### [2026-09-28 22:44] - Codex
- Tipo: review
- Scope: `tests/Integration/verify-v3.*`, `tests/Integration/V3-REPORT.md`; questa voce in `_AI-LOG.md` (Stato corrente non modificato)
- Cosa ho fatto: collaudo indipendente HTTP V3 su `0e3d6f6` in main, baseline `162ccd4`, contro le sole sezioni di specifica/documentazione autorizzate e l'HTML servito, senza leggere implementazione, test unitari o diff dei commit. Riutilizzato l'impianto V2 in copie temporanee: sostituzione cartella da git archive, migrazione, rollback, installazione nuova, eventi del pannello/account/Shield, ricerca e paginazione, storico, conservazione, permessi, CSRF ed escape, development/production. Adattamenti V2 e correzioni dello strumento espliciti nel report.
- Stato: completato. **V3 NON APPROVATA: 489 PASS / 8 FAIL su 497 controlli** (V3 principale 142/150, supplementare 57/57, regressione V2 188/188 + 77/77 + 25/25). Un difetto D1: filtri activity passati come array causano HTTP 500, errore PHP a schermo in development e CRITICAL Array to string conversion nei log in entrambi gli ambienti.
- Note per il prossimo: riproduzione D1 e ambiguita' separate in `V3-REPORT.md`: A1 ricerca di vecchie email dopo cambio email/cancellazione fisica; A2 CRUD del catalogo permessi non esposto dal pannello (concessioni/revoche/override collaudati). Controllo visivo in browser dovuto. Solo `rolewarden_test` su 127.0.0.1:3317; nove snapshot/ripristini identici SHA256 `f7f37c04ce251be86330196bed3e209bfeaff8fde5b8be79fd293aa09de21e64`, database finale vuoto. Nessuna email reale, nessun processo PHP/Python residuo, junction rimossa prima di `verify-v3.work`; app sorella non modificata. Nessun commit o push. Modifiche preesistenti al log preservate.

### [2026-09-28 23:10] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v3.run.py` (destinazione `a602071`, ambiente come argomento, `RW_V3_NEW` per il controllo di sensibilita'), `verify-v3.cases.php` (`rows3` su corpo vuoto, controlli `SCALAR-*` in `arrays3`), output `verify-v3.recheck.*`, `verify-v3.environment.txt`, sezione di riverifica in cima a `V3-REPORT.md`; questa voce in `_AI-LOG.md` (Stato corrente non modificato)
- Cosa ho fatto: riverifica di V3 su `a602071` (0e3d6f6 + correzione dei filtri) in sostituzione di Codex (quota esaurita), stesso protocollo, nessun file d'implementazione, test unitario o diff aperto. Rieseguite suite V3 principale, supplementare e regressione V2 adattata (test, extra, adapt) in development e production, piu' la nuova suite `arrays`: 24 varianti di parametri array per `/rolewarden/activity` (`user`, `action`, `from`, `to`, `page`) e 24 per `/rolewarden/users` (`q`, `role`, `status`, `sort`, `page`), con combinazioni, e controlli dei filtri con valori normali.
- Stato: completato. Esito **PASS: 899/899** (v3 139+139, edges 57+57, arrays 55+55, test 141+154, extra 31+39, adapt 16+16). **D1 corretto** anche sull'elenco utenti: tutte le richieste HTTP 200, log applicativo a soglia 9 e log del server PHP senza warning o errori. Controllo di sensibilita': la stessa suite su `0e3d6f6` fallisce 39/55, su entrambe le rotte. **V3 approvata per il collaudo HTTP.**
- Note per il prossimo: restano dovuti il controllo visivo in browser e le decisioni dell'autore su A1 (email storiche nella ricerca) e A2 (CRUD del catalogo permessi), in `V3-REPORT.md`, non decise. Un primo `v3 production` si e' interrotto per un difetto dello strumento (`loadHTML('')` sul 403 a corpo vuoto), corretto e rieseguito. Dump di `rolewarden_test` identico prima e dopo in tutti i 14 cicli (SHA256 `f7f37c04…e21e64`, 0 tabelle alla fine); nessun php.exe o python.exe residuo; `verify-v3.work` rimossa (prima la junction). Nessun commit.

### [2026-09-28 23:30] - Claude
- Tipo: feature
- Scope: `src/Account/ActivityLog.php`, `src/Controllers/ActivityController.php`, `src/Views/activity/index.php`, strumentazione in `UsersController`, `RolesController`, `SettingsController`, `AccountController`, `Config/Events.php`; migrazioni `CreateActivityLog` e `AddActivityPermissions`; seeder, rotte, menu, `partials/pager.php` (puntini), sezione C delle Impostazioni, lingua, `rw_query()` nell'helper; `docs/SPEC.md`, `README.md`, `tests/Unit/Account/ActivityLogTest.php`; commit 0e3d6f6, a602071
- Cosa ho fatto: V3 Log attivita'. Decisioni approvate e scritte nella specifica prima del codice: tabella `acl_activity_log` con nomi copiati e FK autore ON DELETE SET NULL, accessi letti da `auth_logins` di Shield e uniti nella stessa lista (UNION ALL), conservazione 90 giorni / 1 anno / per sempre con pulizia giornaliera senza cron, permesso `activity.view`, evento `rolewarden.activity`. Corretto il difetto D1 del collaudo (filtri ricevuti come array -> HTTP 500), anche sull'elenco utenti dove esisteva dall'MVP.
- Stato: completato. **V3 approvata dal collaudo HTTP**: Codex 489/497 (D1), riverifica interrotta dalla quota di Codex e completata dal Collaudatore ad Hoc, 899/899 su a602071.
- Note per il prossimo: resta il controllo visivo in browser della schermata Activity e della sezione C delle Impostazioni. Ambiguita' A1 (email storiche nella ricerca) e A2 (CRUD del catalogo permessi, che il pannello non ha) in `tests/Integration/V3-REPORT.md`, da decidere dall'autore. `rolewarden-db` ora sulla porta 3317 (3307 occupata da qrart-mysql). Decisioni V4 gia' approvate, da scrivere nella specifica: nuovo IP o dispositivo, permesso `security.alerts`, invio a fine richiesta con evento `rolewarden.mail`, mailpit nel docker-compose.

### [2026-09-29 00:20] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v4.run.py`, `verify-v4.php`, `verify-v4.snapshot.php` (nuovi), output `verify-v4.*.output.txt`, `verify-v4.v4.*.mail-events.json`, `verify-v4.environment.txt`, `V4-REPORT.md`; questa voce in `_AI-LOG.md` (Stato corrente non modificato)
- Cosa ho fatto: collaudo in nero di V4 Email di sicurezza su `2028ea2`, baseline `3805640`, in sostituzione di Codex (quota esaurita), stesso protocollo: nessun controller, model, view (template email compresi), sorgente vietato, test unitario o diff aperto; contenuto delle email letto solo da Mailpit, nomi dei template dal campo `view` dell'evento `rolewarden.mail`. Aggiornamento, rollback e installazione nuova; nuovo dispositivo/IP (IP nuovo via HTTP rilegando il server su `[::1]`, storico aggiuntivo con insert dichiarati in `auth_logins`); password dal profilo e dall'admin; blocco con soglia 3 e 5 dalle Impostazioni, destinatari per permesso (super admin, admin, override positivo sì; admin disattivato e override negativo no); contenuto ed escape; Mailpit fermato e server SMTP appeso; listener che restituisce false, override dei tre template, `fromEmail` vuoto; regressione V2/V3 adattata; CSRF, array nel login, log.
- Stato: completato. Esito **FAIL per un solo difetto: 1079 PASS / 10 FAIL su 1089** (V4 90/95 in development e in production; regressione 899/899). **V4 non approvata** finché D1 non è corretto. Controllo visivo in browser e client di posta dovuto.
- Note per il prossimo: D1, `email[]` nel login dà HTTP 500 sul GET /login successivo (`Array to string conversion` in `src/Views/auth/login.php` riga 35, dal log); su 3805640 il 500 era sulla POST, in `SignInThrottle.php`. Ambiguità non decise in `V4-REPORT.md`: A1 login senza token CSRF accettato (rotta Shield, csrf globale spento nell'app di prova, anche su 3805640); A2 con `php -S` la risposta aspetta l'SMTP (+15 s con server appeso), l'invio dopo la risposta sotto FPM resta da verificare altrove; A3 password come array: 500 dentro Shield; A4 data in UTC senza fuso. Osservazioni: parte text/plain senza separatori e con entità HTML. Email: solo Mailpit, destinatari tutti `*.test`, Mailpit vuoto alla fine, container acceso. Dump di `rolewarden_test` identico in tutti i 19 cicli (SHA256 `f7f37c04…e21e64`, 0 tabelle alla fine); nessun php.exe o python.exe residuo; `verify-v4.work` rimossa (prima la junction). Incidente: un `taskkill /IM php.exe` globale usato una volta per chiudere un mio server di prova. Nessun commit.

### [2026-09-29 00:30] - Claude
- Tipo: feature
- Scope: `src/Account/SecurityMail.php`, `src/Views/emails/`, `src/Settings/SignIn.php` (`recentFailures`), `src/Filters/SignInThrottle.php`, `Config/Events.php`, `AccountController`, `UsersController`, migrazione `AddSecurityPermissions`, seeder, lingua, `src/Views/auth/login.php`, `docker-compose.yml` (servizio `mail`, Mailpit), `docs/SPEC.md`, `README.md`, test unitari; commit 2028ea2, c0ab8fc
- Cosa ho fatto: V4 Email di sicurezza, con le decisioni approvate scritte nella specifica prima del codice (nuovo IP o dispositivo, password cambiata anche da admin, avviso di blocco una volta per blocco a utente e titolari di `security.alerts`, invio dopo la risposta con evento `rolewarden.mail`, template sovrascrivibili, Mailpit per il collaudo). Collaudo del Collaudatore ad Hoc (Codex senza quota): 1079/1089, un solo difetto D1 (email come array al login -> 500 sulla GET successiva, preesistente). Corretto in c0ab8fc, insieme a parte testo leggibile delle email e fuso orario nell'ora.
- Stato: parziale. **V4 non ancora approvata**: manca la riverifica di c0ab8fc.
- Note per il prossimo: riprendere con la riverifica di D1 su c0ab8fc (Codex, se ha quota, altrimenti Collaudatore ad Hoc; mandato come `tests/Integration/V4-REPORT.md`, porta DB 3317, email solo su Mailpit 1026/8026). Ambiguita' da decidere dall'autore, dettagli nel report: A1 login senza token CSRF accettato perche' il filtro `csrf` globale dell'ospite e' spento (proteggere la rotta nel modulo o documentarlo), A2 fuori da PHP-FPM la risposta attende l'SMTP, A3 password come array -> 500 dentro la validazione di Shield, A4 ore in UTC (ora con fuso indicato). Il Collaudatore ha eseguito una volta `taskkill /F /IM php.exe` generico: nessun altro PHP risultava attivo. Poi V5 (temi): prima decisione "Tailwind o CSS a mano". Il `.env` di `../rolewarden-app-test` invia email a Mailpit (127.0.0.1:1026). Nessun push.

### [2026-09-30 22:46] - Codex
- Tipo: review
- Scope: `tests/Integration/verify-v4.run.py`, `verify-v4.php`, nuovo `verify-v4.recheck.php`, output/catture/log `verify-v4.*c0ab8fc*`, `verify-v4.recheck-summary.json`, `verify-v4.environment.txt`, sezione di riverifica in cima a `V4-REPORT.md`; questa voce in `_AI-LOG.md` (Stato corrente non modificato).
- Cosa ho fatto: riverifica indipendente di V4 su `c0ab8fc`, baseline `3805640`, HEAD rimasto `05ad4eb`; nessuna implementazione, template email, test unitario o diff aperto. Suite V4 e regressione V2/V3 adattata nei due ambienti. D1: 24 varianti per ambiente di email[], email[0], email[_], email[a][b], con/senza password e combinazioni remember[]/remember[_], controllando POST, GET successiva e log senza esclusioni. Confrontate sette email per ambiente con le catture su 2028ea2, verificati testo su righe distinte, entita' decodificate e UTC nel testo/HTML. Replay offline delle stesse catture dopo correzione del controllo per il wrapping MIME delle date; output grezzi conservati, nessun doppio conteggio.
- Stato: parziale per le prove SMTP bloccate dall'ambiente. **D1 corretto; regressione 899/899 PASS. Totale verificato 1287 PASS / 14 FAIL su 1301, piu' 6 controlli SMTP bloccati. V4 non approvata integralmente.** I 14 FAIL sono un unico scostamento minore D2: titolo iniziale duplicato nella parte text/plain delle tre email; tolto quel prefisso, corpo restante, mittente, destinatari e oggetto coincidono con le catture precedenti, salvo le modifiche dichiarate.
- Note per il prossimo: Docker nega l'accesso alla pipe dockerDesktopLinuxEngine; Mailpit non e' stato fermato, quindi M01-M03 e misura M05 non sono riverificati. Corretto il runner che prima ignorava questo fallimento producendo falsi PASS; il primo giro e' archiviato come preliminary ed escluso dai totali. Restano A1-A4 separate e non decise; sintomo A4 superato da UTC esplicito. Controllo visivo browser/client email e verifica FPM ancora dovuti. Solo rolewarden_test su 127.0.0.1:3317, credenziali esclusivamente RW_DB_USERNAME/RW_DB_PASSWORD; 15 snapshot/ripristini identici (14 definitivi + 1 preliminare), SHA256 f7f37c04ce251be86330196bed3e209bfeaff8fde5b8be79fd293aa09de21e64. SMTP solo 127.0.0.1:1026 con crypto vuoto, destinatari @*.test, nessun invio reale, Mailpit finale vuoto. Processi propri chiusi per PID, nessun taskkill globale; junction rimossa prima della copia, verify-v4.work assente, zero processi PHP/Python residui. Nessun commit o push; modifiche concorrenti di Claude preservate.

### [2026-10-03 09:40] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v4.recheck.php` (nuova `recheck_d2`), `verify-v4.run.py` (guardia `.env` anche su `fromEmail`), output/catture/log `verify-v4.*.a107e94.*`, `verify-v4.environment.txt`, sezione "Riverifica finale" in cima a `V4-REPORT.md`; questa voce (Stato corrente non modificato)
- Cosa ho fatto: riverifica finale in nero di V4 su `a107e94`, baseline `3805640`. Ho seguito lo stesso protocollo di Codex: nessuna implementazione, template email, test unitario o diff aperto. Suite V4 completa e regressione V2/V3 adattata, in development e in production. D2 verificato contro le catture Mailpit di `c0ab8fc`: titolo una sola volta, testo identico salvo la prima riga, HTML identico, intestazioni invariate; sensibilita' confermata sulle vecchie catture. M01-M03 eseguiti con `docker stop/start rolewarden-mail` e con un listener SMTP appeso su 1026; M05 misurato. Ripetute le 24 varianti di D1.
- Stato: completato. Esito **PASS: 1363/1363, 0 FAIL, 0 bloccati** (V4 232+232, regressione 439+460 = 899). **D2 corretto, D1 resta corretto, V4 approvata per il collaudo HTTP.**
- Note per il prossimo: restano da decidere A1-A4 (vedi `V4-REPORT.md`). A2 misurato con `php -S`: base 1,3-1,6 s, SMTP rifiutato 3,3-3,6 s, SMTP appeso 16,2-16,6 s; la verifica sotto FPM e' ancora dovuta, cosi' come il controllo visivo in browser e client di posta. Pulizia: 14 cicli con dump identico (SHA256 `f7f37c04…e21e64`, database vuoto); email solo su Mailpit con destinatari `*.test`, Mailpit vuoto, `rolewarden-mail` healthy. Processi chiusi per PID, nessuno residuo; `verify-v4.work` rimossa (prima la junction). Nessun commit.

### [2026-10-03] - Claude
- Tipo: fix
- Scope: `src/Account/SecurityMail.php`, `src/Views/auth/login.php`, `tests/Unit/Account/SecurityMailTest.php`, `CLAUDE.md`; commit c0ab8fc, a107e94, d1291a5
- Cosa ho fatto: chiusa la V4. Corretti D1 (login con email come array -> 500 sulla GET successiva) e D2 (titolo duplicato nella parte text/plain delle email), piu' fuso orario nelle ore delle email. Codex ha riverificato c0ab8fc (1287/1301, D2 trovato, prove SMTP bloccate perche' non puo' usare Docker); il Collaudatore ad Hoc ha chiuso la riverifica finale su a107e94. CLAUDE.md aggiornato con la decisione V5 su Tailwind.
- Stato: completato. **V4 approvata dal collaudo HTTP: 1363/1363 su a107e94.**
- Note per il prossimo: ambiguita' V4 da decidere dall'autore (A1 login senza CSRF col filtro globale dell'ospite spento; A2 con `php -S` la risposta attende l'SMTP, verifica sotto FPM dovuta; A3 password come array -> 500 dentro Shield; A4 formato dell'ora). Restano anche A1/A2 della V3 e il controllo visivo in browser e client di posta per V2-V4. Prossima tappa V5 Temi, decisioni Tailwind gia' prese (CLI standalone v4, CSS compilato committato, classi `rw-*` dentro Tailwind).

### [2026-10-03 14:05] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v5.run.py`, `verify-v5.php`, `verify-v5.browser.mjs` (Chrome headless via CDP), `verify-v5.css.py` (audit dei token sul CSS servito), output `verify-v5.<modo>.<ambiente>.d3c7dbb.*`, `verify-v5.environment.txt`, `V5-REPORT.md`; questa voce (Stato corrente non modificato)
- Cosa ho fatto: collaudo in nero di V5 Temi su `d3c7dbb`, baseline `bd7488e`, in sostituzione di Codex (errore di configurazione del modello), stesso protocollo. Nessun file vietato aperto: CSS e JS esaminati solo come serviti via HTTP. Ho verificato: aggiornamento per sostituzione della cartella, rollback, installazione nuova e assenza di build; token sul CSS servito; resa di login e 14 schermate in 3 temi x chiaro/scuro in Chrome; chiaro/scuro per utente; personalizzatore (validazione, file, download, ripristino con conferma, precedenza di `app/Config/RoleWarden/theme.json`, 26 file di tema ostili); sopravvivenza del tema all'aggiornamento; quarto tema e componente dell'ospite; pubblicazione. Regressione V2/V3/V4 sul nuovo commit in development e production.
- Stato: completato. Esito **FAIL**: V5 160/170 in development e 160/170 in production (piu' 1 ambiguita'); regressione 1385/1387, con 2 FAIL superati da V5 (V2 G07, intento ricontrollato da G07v5 PASS). **V5 non approvata.**
- Note per il prossimo: D1 bloccante, anteriore alla V5 (presente gia' su `bd7488e`). `panel.js` registra i componenti su `alpine:init`, ma viene eseguito dopo `alpine.min.js` (entrambi `defer`), che parte in un microtask; in Chrome quindi nessun componente Alpine si avvia (`rwToasts`/`rwAppearance is not defined`). Effetti: niente anteprima e niente avvisi WCAG nel personalizzatore, e il salvataggio dal browser perde i colori (`colors: []`). Con il componente avviato a mano dal collaudo, avvisi e anteprima funzionano (W01-W13). Difetti minori:
  - D2: valori grezzi nel CSS (`1px` dei bordi, offset di `4px`/`-2px -8px`) e `style` inline nelle viste ruoli e permessi;
  - D3: raggio `8abc` convertito in 8 e salvato invece di essere rifiutato;
  - D4: messaggio «three themes» anche con un quarto tema;
  - D5: il warning per un file di tema non valido nomina `src/Settings/Theme.php` invece del file di tema.

  Ambiguita' da decidere, non decise: A1, dimensioni fisse fuori dalle eccezioni dichiarate; A2, il controllo WCAG confronta solo con lo sfondo (`surface`), non con `surface-raised`/`surface-sunk`; A3, valori fuori formato accettati o scartati in silenzio. Correzioni del runner: i glob dei log del server nelle suite V3/V4 non trovavano file anche nel runner V4. Pulizia:
  - database: 22 cicli con dump identico (SHA256 `f7f37c04…e21e64`), database vuoto;
  - email: Mailpit vuoto, `rolewarden-mail` healthy;
  - processi: nessun php/python/Chrome mio attivo;
  - da sistemare a mano: due coppie `tail`/`grep` orfane dei miei monitor (PID 26328/42716, 29472/26372), chiusura negata dai permessi; restano le cartelle di profili Chrome bloccati da Windows `tests/Integration/verify-v5.work` (junction gia' rimossa) e `scratchpad/chrome`.

  Controllo visivo in browser vero dovuto all'autore. Nessun commit.

### [2026-10-03 16:30] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-v5.php` (nuovi controlli di riverifica W00b, J01-J04, X03b, H-LOG-PATH; nessuna asserzione precedente cambiata), output `verify-v5.<modo>.<ambiente>.95c90e7.*`, `verify-v5.environment.txt`, sezione "Riverifica" in cima a `V5-REPORT.md`; questa voce (Stato corrente non modificato)
- Cosa ho fatto: riverifica in nero di V5 su `95c90e7` (d3c7dbb + correzioni), baseline `bd7488e`, stesso mandato e perimetro, nessun file vietato ne' diff aperto. Ho rieseguito la suite V5 completa con la parte in Chrome, sulla pagina servita senza registrazione manuale dei componenti. Ho controllato i componenti Alpine su toast, Impostazioni, matrice del ruolo e dell'utente, e rieseguito la regressione V2/V3/V4 in development e production.
- Stato: completato. Esito **PASS**: V5 177/177 in development e 177/177 in production; regressione 1562/1564, con 2 FAIL di V2 G07 gia' noto come superato (G07v5 PASS). **D1-D5 corretti, V5 approvata per il collaudo.**
- Note per il prossimo:
  - D1: i componenti partono, nessun errore in console su nessuna schermata, e il salvataggio dal browser scrive i colori scelti e quelli derivati.
  - D2: nessun valore grezzo fuori dalla geometria delle icone, ne' nel CSS ne' negli stili inline.
  - D3: il raggio non valido viene rifiutato con errore sotto il campo.
  - D4: il messaggio dice «listed themes».
  - D5: il warning nomina il file `theme.json`.
  - Restano da decidere A1-A3, non decise: dimensioni fisse, confronto WCAG solo con `surface`, valori fuori formato silenziosi. Resta dovuto anche il controllo visivo in un browser vero.
  - Pulizia: 16 cicli con dump identico (SHA256 `f7f37c04…e21e64`), database vuoto; Mailpit vuoto e healthy; nessun php/python mio attivo, Chrome chiusi.
  - Restano dal collaudo precedente: tail/grep orfani (PID 26328/42716, 29472/26372) e le cartelle di profili Chrome bloccate da Windows, `tests/Integration/verify-v5.work` e `scratchpad/chrome`. Nessun commit.

### [2026-10-03] - Claude
- Tipo: feature
- Scope: `resources/css/panel.css` (sorgente Tailwind), `src/Assets/css/panel.css` (compilato), `bin/build-css`, `src/Settings/Theme.php`, `src/Settings/ColorScheme.php`, `src/Controllers/AppearanceController.php`, `src/Views/appearance/`, layout, login, helper, migrazione `AddAppearancePermissions`, seeder, lingua, font Plex Sans 700, `documentation/design-guide.html`, `CLAUDE.md`, `docs/SPEC.md`, `README.md`, `tests/Unit/Settings/ThemeTest.php`; commit d1291a5, a402fee, d3c7dbb, 95c90e7
- Cosa ho fatto: V5 Temi. Decisioni approvate e scritte nella specifica: Tailwind v4 con CLI standalone e CSS compilato committato, classi `rw-*` dentro Tailwind, file di tema in `writable/rolewarden/theme.json` (vince `app/Config/RoleWarden/theme.json`), chiaro/scuro per utente, permesso `appearance.update`, niente tipografia personalizzata in v1.0, temi approvati su anteprima. Token su tre livelli, temi Console/Clarity/Contrast in chiaro e scuro, personalizzatore con anteprima dal vivo e avvisi WCAG AA, temi e componenti dell'ospite (`$extraThemes`, `$themeStylesheet`), design guide con i valori letti dal CSS vero. Corretto il difetto D1 del collaudo, preesistente: Alpine partiva prima che `panel.js` registrasse i componenti, quindi in un browser vero toast JS, barra delle Impostazioni, matrice e personalizzatore non funzionavano; piu' D2-D5 minori.
- Stato: completato. **V5 approvata dal collaudo**: Codex fermato da un errore di configurazione del modello (`gpt-6.1-sol` non ammesso con l'account ChatGPT); Collaudatore ad Hoc, anche in Chrome headless con profilo isolato: FAIL su d3c7dbb (D1-D5), riverifica PASS su 95c90e7, 177/177 per ambiente, regressione con il solo G07 superato da V5.
- Note per il prossimo: ambiguita' V5 da decidere dall'autore (A1 misure fisse non colonne/icone; A2 controllo WCAG solo su `surface`; A3 valori fuori formato ignorati in silenzio). Restano il controllo visivo in browser vero per V2-V5 e le ambiguita' aperte di V3/V4. Da sistemare a mano: processi orfani `tail`/`grep` (PID 26328/42716, 29472/26372) e cartelle di profili Chrome non cancellabili (`tests/Integration/verify-v5.work`, `scratchpad/chrome`). Codex richiede di cambiare il modello predefinito nella sua configurazione. Prossima tappa V6 Importazione CSV. Nessun push.

### [2026-10-05 07:25] - Claude
- Tipo: feature
- Scope: repo `../rolewarden-demo` (`9895088` e `699b332` su `staging` e `main`, pushati); VPS (deploy di staging e demo, mail sink); qui `_AI-LOG.md`
- Cosa ho fatto: V2-V5 messe online, su autorizzazione esplicita dell'autore. Push del modulo (`866857d`); nel repo demo il lock porta il modulo da `483bf3d` a `866857d` e `ops/reset.sh` cancella anche `writable/rolewarden/theme.json` (un tema salvato da un visitatore non sopravvive al reset); il messaggio di `9895088` annunciava la modifica al reset che e' entrata solo in `699b332`. Deploy di staging con le migrazioni nuove (sessioni, log attivita', permessi di sessioni, attivita', avvisi, aspetto); verifica dal vivo come demo-admin: otto schermate 200 senza errori, `panel.js` prima di Alpine, log con gli accessi, email "New sign-in" del secondo accesso da dispositivo nuovo finita nel mail sink (poi rimossa), tema salvato e ripristinato (writable scrivibile, `theme.css` e `panel.css` 200), viewer senza Aspetto, noindex. Fast-forward di `main` e deploy della demo, verifica rapida: schermate 200, noindex, certificato valido, mail sink vuoto, cron del reset presente.
- Stato: completato. **V2-V5 online su staging e demo (`699b332`).**
- Note per il prossimo: `HEAD /` risponde ancora 404 (ambiguita' B1 di V0, invariata). Restano il controllo visivo in browser vero di V2-V5 e le ambiguita' aperte di V3-V5. Prossima tappa V6 Importazione CSV.

### [2026-10-06 10:00] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-v6.php`, `verify-v6.upload.php`, `verify-v6.browser.mjs`, `verify-v6.run.py`, `verify-v6.*` output ed evidenze, `V6-REPORT.md`) e questa voce; nessun file del modulo
- Cosa ho fatto: collaudo in nero della V6 Importazione CSV su `98636ea` (baseline `6c9fd04`), al posto di Codex fermo per la configurazione del modello. Perimetro di lettura del protocollo; nessuna implementazione aperta. Copia isolata di `rolewarden-app-test`, solo `rolewarden_test` su 3317, email solo a Mailpit, Chrome headless con profilo temporaneo. Suite V6 di 143 controlli in development e production, piu' regressione V5/V4/V2/V3 nei due ambienti.
- Stato: completato. **Esito FAIL, V6 non approvata.** V6 137/143 per ambiente piu' 1 ambiguita'; regressione V5 177/177, V2/V3/V4 682/683 (dev) e 703/704 (prod), con il solo V2 G07 gia' superato da V5. Difetti: **D1 bloccante**, ~0,5 s a riga (hash di Shield): con `max_execution_time` 30 l'importazione va in HTTP 500 gia' a 100 righe (1000 promesse da SPEC/README), tutto o niente comunque rispettato; **D2 minore**, le password del file saltano il controllo "nothing personal" di Shield (`r.sixd.r.sixd` per username `r.sixd` accettata, la registrazione di Shield la rifiuta). Osservazione: il toast "Fix the rows marked below" anche quando non c'e' nessuna riga.
- Note per il prossimo: ambiguita' non decise in `V6-REPORT.md` (A1 errori dell'intero file nella sezione Preview invece che sotto il campo; A2 la conferma ricontrolla solo l'unicita', non ruoli diventati super admin o cancellati; A3 la scadenza di 30 minuti non e' scritta in SPEC/README; A4 ruolo e intestazioni senza distinzione di maiuscole). Pulizia: 25 cicli snapshot/ripristino identici (`f7f37c04…`), Mailpit vuoto, nessun processo, `verify-v6.work` rimossa (nessuna junction rimasta); da rimuovere a mano i profili Chrome in `scratchpad/chrome6` (accesso negato da Windows). Controllo visivo in browser vero dovuto all'autore. Nessun commit.

### [2026-10-06 22:30] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-v6.php` con 8 controlli di riverifica e F13d adeguato alla decisione del 2026-10-06, `verify-v6.*.aeead96.*`, `V6-REPORT.md`) e questa voce
- Cosa ho fatto: riverifica in nero di V6 su `aeead96` (V6 = `98636ea` + `aeead96`), stesso perimetro e regole; suite V6 e regressione V5/V4/V2/V3 in development e production, `max_execution_time` 30.
- Stato: completato. **Esito PASS, V6 approvata per il collaudo.** V6 151/151 per ambiente (+1 ambiguita'), regressione V5 177/177, V2/V3/V4 682/683 e 703/704 con il solo G07 gia' superato da V5. D1 corretto: 1000 righe senza password in 6-8 s, 50 con password in ~19-20 s di anteprima e ~1-2 s di conferma, 51 rifiutate con "More than 50 rows have a password...", file misti a entrambi i limiti ok, nessun 500. D2 corretto: verdetti delle password identici alla registrazione di Shield. Toast del rifiuto per intero corretto ("The reason is under Preview"). Prima esecuzione con 5 FAIL dovuti a password del collaudo che contenevano lo username: corretto il collaudo e rieseguito.
- Note per il prossimo: ambiguita' A1-A4 aperte (A3 ora nel README ma non in SPEC; A2 righe ERROR nel log per ruolo cancellato tra anteprima e conferma). Anteprima di 50 password a circa 2/3 del budget di 30 s su questa macchina: margine stretto su host lenti, segnalato e non contato. Pulizia: 45 cicli snapshot identici, Mailpit vuoto, nessun processo; profili Chrome in `scratchpad/chrome6` da rimuovere a mano. Controllo visivo in browser vero dovuto all'autore. Nessun commit.

### [2026-10-06] - Claude
- Tipo: feature
- Scope: `src/Users/CsvImport.php`, `src/Users/UserImport.php`, `src/Controllers/ImportController.php`, `src/Views/users/import.php`, elenco utenti, rotte, migrazione `AddImportPermissions`, seeder, lingua, CSS, `docs/SPEC.md`, `README.md`, `tests/Unit/Users/CsvImportTest.php`; commit 98636ea, aeead96
- Cosa ho fatto: V6 Importazione CSV, con le decisioni dell'autore scritte nella specifica prima del codice (colonne email/username/role/password, password facoltativa con hash di Shield gia' all'anteprima, permesso `users.import`, 1000 righe). Collaudo FAIL su 98636ea: D1 timeout (Shield calcolava l'hash di una password vuota per ogni utente creato col suo model; le password del file costano ~0,4 s l'una), D2 password senza il controllo "nothing personal". Corretti in aeead96: utente salvato attivo e senza email, identita' inserita con `UserIdentityModel` di Shield e l'hash gia' fatto; un solo hash inutilizzabile per le righe senza password; al massimo 50 righe con password (decisione dell'autore del 2026-10-06, scritta in SPEC); controllo password di Shield con il contesto dell'utente; toast proprio per il file rifiutato per intero.
- Stato: completato. **V6 approvata dal collaudo** (Collaudatore ad Hoc; Codex non si avvia per il modello configurato): riverifica 151/151 per ambiente, regressione con il solo G07 superato da V5.
- Note per il prossimo: ambiguita' V6 da decidere dall'autore (A1 errori di file nella sezione Preview e non sotto il campo; A2 la conferma ricontrolla solo l'unicita', un ruolo cancellato nel frattempo lascia due ERROR nel log pur con rollback pulito; A3 i 30 minuti dell'anteprima sono nel README ma non in SPEC; A4 ruolo per nome e intestazioni maiuscole accettati). L'anteprima di 50 password usa ~20 s su 30 sulla macchina di sviluppo: su host lenti il margine cala. Da cancellare a mano i profili Chrome in `scratchpad/chrome6` e `tests/Integration/verify-v5.work`. Prossima tappa V7 Confezione (decisioni aperte del brief: lingue dell'interfaccia, pacchetto senza Composer). Nessun push.

### [2026-10-07 21:42] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-v7.php`, `verify-v7.lib.php`, `verify-v7.router.php`, `verify-v7.suite.py`, `verify-v7.package.py`, `verify-v7.lang.php`, `verify-v7.run.py`, `verify-v7.regression.sh`, output ed evidenze `verify-v7.*`, `V7-REPORT.md`) e questa voce; nessun file del modulo, `build/` non toccata
- Cosa ho fatto: collaudo in nero della V7 Confezione su `2836697` e sui due zip `build/*-1.0.0-rc.v7.zip`, al posto di Codex. Perimetro di lettura del protocollo, nessuna implementazione aperta. Zip dell'applicazione estratto e servito con `php -S` alla radice e in sottocartella (junction); copia dell'app di prova per B06 e per le regressioni. Solo `rolewarden_test` su 3317, email solo a Mailpit.
- Stato: completato. **Esito FAIL, V7 non approvata.** Suite V7 151/162 (+1 ambiguita'), pacchetti 11/13, lingue 482/482 chiavi; regressione V2-V6 1014/1015 (dev) e 1037/1038 (prod), il solo G07 gia' superato da V5. Percorso principale da zero al primo super admin funzionante, e rifiuto di ripartire, PASS in tutte le varianti. Difetti: **D1 grave**, prima dell'installazione `rolewarden/assets/css/panel.css` risponde 500 (controllo di Shield sull'utente → Settings → database), installer senza stile; **D2 grave**, con `.env` che ha `CI_ENVIRONMENT = development` home e installer rispondono 500 con la DatabaseException di CodeIgniter a schermo ("Access denied for user ''@..."), installazione impossibile; **D3 medio**, righe ERROR nel log durante un'installazione normale e connessione automatica al database predefinito (`localhost:3306`, utente vuoto) prima della configurazione; **D4 medio**, inglese nel codice del pannello anche in italiano (barra "N unsaved changes to …", aria "Grant every action on …", tooltip della matrice "Granted by …/Not granted", "Error:" nel riepilogo errori del modulo utente); **D5 medio**, il README spedito negli zip contiene note di sviluppo interne e la credenziale dello stack locale; **D6 minore**, difetti di testo dell'italiano (plurali "1 utenti", "1 collegati", "1 permessi", nota "ruolo di sistema" sui permessi, "Browser ricordato dimenticato", "Accessi"/"Accesso", data ISO nelle email).
- Note per il prossimo: ambiguita' non decise in `V7-REPORT.md` (A1 ruoli e permessi di sistema seminati in inglese visibili nel pannello italiano; A2 senza file di blocco e con l'unico super admin inattivo l'installer riparte). Non verificati: ultima PHP 8.x e ultima CI 4.x (solo 8.3.11 e 4.7.4), reverse proxy, Apache, valori con virgolette nel `.env` (servirebbe un secondo utente MySQL). Pulizia: snapshot `f7f37c04…` identico dopo 18 regressioni e 8 esecuzioni della suite, Mailpit vuoto (all'avvio conteneva un messaggio di una sessione precedente dell'autore, cancellato), nessun processo, cartelle di lavoro rimosse; nella prima esplorazione due tentativi con utente vuoto sono arrivati alla 3306 (D3) prima che impostassi le variabili. Da cancellare a mano i profili Chrome in `scratchpad/chrome7` (accesso negato da Windows). Controllo visivo in browser vero dovuto all'autore. Nessun commit.

### [2026-10-07 22:52] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-v7.php` con i controlli di riverifica, `verify-v7.lang.php` con i plurali ICU, `verify-v7.package.py` P14-P16, `verify-v7.maildiff.php` nuovo, runner parametrizzati sul commit, output `verify-v7.*.2314cfb.*`, sezione di riverifica in `V7-REPORT.md`) e questa voce
- Cosa ho fatto: riverifica in nero di V7 su `2314cfb` e sugli zip `rc.v7c`, stesso protocollo e stesse regole del collaudo; punti falliti, varianti dell'installer (compreso `.env` con `CI_ENVIRONMENT = development`, ora percorso completo) e regressione V2-V6 in development e production.
- Stato: completato. **Esito PASS, V7 approvata per il collaudo.** Suite V7 181/181 (+1 ambiguita'), pacchetti 16/16, lingue 499/499. D1-D6 corretti: CSS dell'installer 200 prima dell'installazione; in development nessun dettaglio di debug prima del blocco; zero righe WARNING/ERROR/CRITICAL nel log oltre alle connessioni fallite chieste dal collaudo; testi del pannello dai file di lingua; README spediti puliti, README dell'app di RoleWarden, PHP ^8.3; plurali, note e date delle email corretti. Regressione 989/1015 (dev) e 1012/1038 (prod): G07 gia' superato da V5, e 25 controlli V4 delle email (data ISO e testo identico a capo per a capo) superati dalla data localizzata di D6, segnalati e non modificati; `verify-v7.maildiff.php` prova che sette email su sette sono identiche salvo la data. Una prima esecuzione aveva 1 FAIL di strumento (messaggio di Windows in italiano per la porta chiusa non filtrato), corretto il filtro e rieseguito.
- Note per il prossimo: ambiguita' A1 e A2 aperte e non decise. Le aspettative V4 sulla data delle email vanno aggiornate da chi possiede quella suite. Non verificati: ultima PHP 8.x e CI 4.x, reverse proxy, Apache, virgolette nel `.env`. Pulizia: snapshot `f7f37c04…` identico in 20 esecuzioni, Mailpit vuoto, nessun processo, cartelle di lavoro rimosse; profili Chrome in `scratchpad/chrome7` e `chrome7c` da rimuovere a mano. Controllo visivo in browser vero dovuto all'autore. Nessun commit.

### [2026-10-07 23:59] - Claude
- Tipo: feature
- Scope: `src/` (Language/it, Settings/UserLanguage, Filters/PanelLanguage, Install/, Controllers/InstallController, viste install, matrici, email), `bin/build-package`, `.gitattributes`, `README.md`, `docs/SPEC.md`, `docs/DEVELOPMENT.md`
- Cosa ho fatto: V7 Confezione. Traduzione italiana con lingua scelta per utente dal profilo (filtro sulle rotte del pannello) ed email nella lingua del destinatario; installer guidato su `/rolewarden/install` (requisiti, codice di installazione da file, database e `.env`, migrazioni, primo super admin, blocco); `bin/build-package` per i due zip (modulo con `git archive`, applicazione completa con vendor e modulo in `modules/rolewarden`). Collaudo del Collaudatore ad Hoc (Codex fermo per il modello non supportato): primo giro FAIL D1-D6, corretti in c927ea1 e 2314cfb, riverifica PASS 181/181, pacchetti 16/16, lingue 499/499.
- Stato: completato
- Note per il prossimo: decisioni prese dall'autore e in SPEC (due zip, installer che configura tutto, inglese e italiano, lingua per utente, codeigniter4/translations); scelte di Claude da confermare (codice di installazione, gruppi di esempio di Shield tolti dallo zip, CSRF globale nello zip, debug spento in development fino all'installazione). Aperte all'autore: A1 (ruoli e permessi di sistema seminati in inglese) e A2 (installer che riparte con l'unico super admin inattivo e senza file di blocco). La suite V4 si aspetta la data ISO nelle email: aspettative superate da V7, da aggiornare. Dovuti: controllo visivo in un browser vero, prova su ultima PHP 8.x e CI 4.x, reverse proxy. Da cancellare a mano: `scratchpad/chrome7`, `scratchpad/chrome7c`, `tests/Integration/verify-v5.work`. Niente push.

### [2026-10-10 14:20] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-v8.php`, `verify-v8.lib.php`, `verify-v8.run.py`, `verify-v8.docs.py`, `verify-v8.regress.py`, `verify-v8.suite7.py`, `verify-v8.regression.sh`, output `verify-v8.*`, `V8-REPORT.md`) e questa voce; nessun file del modulo, `build/` non toccata, Stato corrente non modificato
- Cosa ho fatto: collaudo in nero della V8 "Demo e documentazione" su `f06a29d` e sui tre zip `rc.v8`, al posto di Codex. Perimetro di lettura del protocollo: nessun controller, model, installer, comando, vista, config, diff o test unitario aperti. Copia di `rolewarden-app-test` con modulo da `git archive` e demo da `git archive f06a29d:demo`; applicazione completa servita con `rewrite.php`. Solo `rolewarden_test` su 3317, credenziali solo come variabili di processo, email solo a Mailpit.
- Stato: completato con riserva. **Esito FAIL, V8 non approvata.** Suite V8 215/221 PASS, 6 FAIL, 4 AMB; documentazione renderizzata offline 8/8. Installazione e rimozione, anche dopo un uso reale, senza residui della demo; permessi, vetrina, indipendenza, zip completo, esempi della documentazione e traduzione PASS. Difetti:
  - **D1 medio**: `demo:install` con uno username della demo già usato (es. `demo-author`) esce con l'errore SQL grezzo «Duplicate entry» e lascia l'installazione a metà (permessi, ruoli, account reader); `demo:uninstall` poi ripulisce senza toccare l'utente vero;
  - **D2 minore**: in `CI_ENVIRONMENT = demo` il 404 mostra «Can't find a route for ...»;
  - **D3 minore**: THIRD-PARTY-LICENSES elenca CodeIgniter 4.7.4, lo zip spedisce 4.7.5;
  - **D4 minore (doc)**: `RoleWarden\Models\UserRoles::assign()` scritto come statico non funziona chiamato così;
  - **D5 minore (doc)**: il README alla radice dell'app rimanda a `documentation/`, CHANGELOG e licenze che stanno solo in `modules/rolewarden/`.
- Note per il prossimo:
  - Ambiguità non decise: A1, voci del log scritte da un admin vero su ruoli e permessi della demo, che restano dopo la rimozione; A2, autoloader di Composer non elencato; A3, versione di IBM Plex vuota; A4, dati seminati in inglese (A1 di V7).
  - **Regressione V2-V7 non completata**: il job è stato fermato da Claude Code per memoria di sistema insufficiente e non l'ho rilanciato. Prima la V6 in development aveva dato 151/151 e adapt 16/16. I runner sono pronti: `verify-v8.regression.sh` con `RW_V8_SCRATCH`.
  - Pulizia: snapshot `f7f37c04…e21e64` identico, anche dopo le interruzioni ripristinate a mano; Mailpit vuoto; nessun processo mio; `.env` cancellati. Da cancellare a mano i profili Chrome bloccati da Windows in `tests/Integration/verify-v8.regress.locked-chrome`, `scratchpad/v8reg` e `scratchpad/v8run-docs`.
  - Controllo visivo in un browser vero dovuto all'autore. Nessun commit.

### [2026-10-10 15:30] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-v8.php` con i controlli di riverifica A22-mid, C13a, C15b, P06e, P08b; `verify-v8.docs.py` e `verify-v8.regression.sh` parametrizzati; `verify-v8.regression-all.sh` nuovo; output `verify-v8.*.50894c9.*`; sezione di riverifica in testa a `V8-REPORT.md`) e questa voce. Stato corrente non modificato
- Cosa ho fatto: riverifica in nero di V8 su `50894c9` e sugli zip `rc.v8b`, stesso protocollo e stesse regole. Ho rieseguito la suite V8 completa e la documentazione in Chrome. Ho provocato un guasto a metà installazione con un trigger del database, rimosso subito dopo, e applicato l'istruzione del README per l'ambiente `demo`. Poi la regressione V2-V7, una suite alla volta, con un controllo per PID tra una suite e l'altra.
- Stato: completato con riserva. **Esito PASS, D1-D5 corretti.** Suite V8 226/227, con l'unico FAIL (P06d, il `design-guide.html` nominato «from the module folder») giudicato a mano. Documentazione 8/8. V7 181/181. Pacchetti 15/16: P04 è superato dai file CHANGELOG e licenze che V8 richiede.
  - D1: lo username già preso è rifiutato senza SQL; un guasto a metà installazione toglie tutto, con il motivo solo nel log.
  - D2: in `demo` il 404 non mostra dettagli.
  - D3, A2, A3: le licenze coincidono con lo zip.
  - D4: l'esempio con `(new UserRoles())->assign()` funziona.
  - D5: CHANGELOG e licenze sono alla radice, il link punta in `modules/rolewarden`.
- Regressione: production completa e pulita.
  - V6 151, V5 177, V4 207/232 (solo i 25 della data ISO, noti), V2 156/157 (G07, noto) + 42 + 16, V3 139 + 69 + 55.
  - Development uguale, ma **V5 e V4 non sono chiuse**: bloccate dallo strumento al primo lancio (file cercati nella cartella superiore, ora copiati); la riesecuzione è stata fermata da Claude Code per memoria insufficiente e non l'ho rilanciata.
- Note per il prossimo:
  - Per chiudere la regressione: `bash verify-v8.regression-all.sh v5:development v4:development`, con le variabili di processo impostate.
  - A1 e A4 restano aperte e non decise. Osservazione nuova: O7.
  - Pulizia: snapshot `f7f37c04…e21e64` identico in 20 esecuzioni e dopo ogni ripristino manuale; Mailpit vuoto; nessun processo mio.
  - Da cancellare a mano i profili Chrome bloccati da Windows in `scratchpad/v8reg2`, `scratchpad/v8rv-docs` e quelli del primo giro.
  - Nessun commit.

### [2026-10-10 15:35] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: solo `tests/Integration/` (output `verify-v8.{v5,v4}.development.50894c9.*`, chiusura nella sezione di riverifica di `V8-REPORT.md`) e questa voce
- Cosa ho fatto: chiuse le due suite di regressione rimaste su `50894c9`, una alla volta, con lo stesso protocollo.
- Stato: completato. **V8 approvata per il collaudo: PASS, regressione V2-V7 chiusa.**
  - V5 development 177/177. V4 development 207/232: i 25 FAIL sono quelli già noti della data ISO nelle email, nessun altro.
  - Totale della regressione esclusi i 25 noti: development 989/990 e production 1012/1013, con il solo G07 già superato da V5, come in V7.
- Note per il prossimo: snapshot `f7f37c04…e21e64` identico; Mailpit vuoto; nessun processo mio. Restano da cancellare a mano i profili Chrome bloccati, ora anche `scratchpad/v8reg2/locked-v5-development`. Nessun commit.

### [2026-10-10 23:59] - Claude
- Tipo: feature
- Scope: `demo/` (namespace `RoleWardenDemo`), `documentation/`, `CHANGELOG.md`, `THIRD-PARTY-LICENSES.md`, licenze in `src/Assets/`, `bin/build-package`, `.gitattributes`, `README.md`, `docs/SPEC.md`; repo `../rolewarden-demo` (branch staging, commit 09473ab e dd06df9, non pushati)
- Cosa ho fatto: V8 Demo e documentazione. App demo dei documenti con tre ruoli in catena, `demo:install` e `demo:uninstall` senza residui, modalita' vetrina (mai in production, ambiente `demo` per il sito); documentazione HTML in sette pagine, changelog, licenze di terze parti; terzo zip e demo nell'applicazione completa. Sito demo preparato in locale (reset che installa la demo, ambiente demo, 404 senza dettagli). Collaudo del Collaudatore ad Hoc (Codex ancora fermo): primo giro FAIL D1-D5, corretti in 50894c9; riverifica PASS 226/227 (P06d giudicato corretto), regressione V2-V7 chiusa in entrambi gli ambienti con i soli fallimenti noti (G07, 25 date ISO in V4).
- Stato: completato
- Note per il prossimo: aperte all'autore A1 di V8 (voci di log di un admin vero sugli oggetti della demo dopo la rimozione), A1/A2 di V7, conferma delle scelte di Claude in V7 e della password pubblica `demo-docs-2026`. Messa online (push modulo e demo, tre righe nel .env del server, composer update, deploy staging poi demo) solo con autorizzazione esplicita. Suite V4 da aggiornare alla data localizzata. Controllo visivo in browser vero dovuto. Profili Chrome da cancellare a mano in scratchpad (v8reg, v8reg2, v8rv-docs, v8run-docs, chrome7, chrome7c) e `tests/Integration/verify-v8.regress.locked-chrome`, `verify-v5.work`. Niente push.

### [2026-10-10 20:52] - Claude
- Tipo: deploy
- Scope: push del modulo (`main` a be64b53), repo `../rolewarden-demo` (`staging` e `main` a f3acd60), VPS staging.rolewarden.com e demo.rolewarden.com
- Cosa ho fatto: messa online della V8 su autorizzazione esplicita dell'utente. Modulo fissato a be64b53 nel `composer.lock` della demo; deploy staging, poi fast-forward di `main` e deploy demo. Nei due `.env` del server `CI_ENVIRONMENT = demo`, `demo.password`, `demo.showcase = true` (copia del precedente in `.env.bak-20261010`), poi reset. Verificato su entrambi: accesso di reader@example.com, barra vetrina su `/demo`, 404 senza dettagli, `X-Robots-Tag` noindex, robots.txt, cron di reset presente, nessun errore nei log.
- Stato: completato
- Note per il prossimo: decisione dell'utente: ruoli e permessi di sistema vanno tradotti (righe nei file di lingua, sessione separata). Restano aperte A2 di V7, A1 di V8, conferma delle scelte di Claude in V7. Controllo visivo in browser vero dovuto.

### [2026-10-11 01:25] - Claude
- Tipo: feature
- Scope: CSS del pannello (gutter, allineamento permessi, intestazioni matrice), `src/Views/partials/language.php`, layout pannello e demo, `AccountController::language`, `PermissionsController`, `src/Views/permissions`, `src/Views/roles/show.php`, `src/Views/users/show.php`, `panel.js`, lingue, `docs/SPEC.md`, `docs/design-system/README.md`, README, documentation, CHANGELOG
- Cosa ho fatto: dopo il deploy delle 20:52, dal controllo visivo dell'autore: colonna dei numeri larga un gutter in ogni schermata (07af67a, f8b2f57); SPEC con la decisione A2 di V7, installer che riparte senza super admin attivo (96b551c); selettore EN/IT nella barra in alto di pannello e demo (0e9687b, 771e7fe); matrice dei permessi con il quadratino tratteggiato "non concesso" nelle celle esistenti e una riga di istruzioni, pagina Permissions con la colonna "Concesso da" (ruoli diretti ed ereditati) e intro riscritta (949f056, 11da43e; demo deployata a 3af4489). Ogni passo verificato su staging e poi messo sulla demo; unit 72/72.
- Stato: completato
- Note per il prossimo: selettore lingua, matrice e colonna "Concesso da" sono funzioni nuove senza collaudo indipendente. Il numero di riga tagliato visto dall'autore nella matrice non si riproduce a 1050/1280/1600 px. Restano: traduzione di ruoli e permessi di sistema (sessione separata), suite V4 sulla data localizzata, zip da ricostruire (build/ ha rc.v8b), cartelle Chrome in scratchpad (chrome-ux compresa) e `tests/Integration/verify-v5.work`, `verify-v8.regress.locked-chrome` da cancellare a mano.

### [2026-10-14 09:10] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-v8b.php`, `verify-v8b.phase-{l,m,p,y,i,g}.php`, `verify-v8b.run.py`, `verify-v8b.browser.mjs`, `verify-v8b.regress.py`, `verify-v8b.regression-all.sh`, uscite `verify-v8b.*`, `V8b-REPORT.md`) e questa voce
- Cosa ho fatto: collaudo V8b in nero delle modifiche dopo la V8 (`be64b53`..`6d21875`), al posto di Codex (modello non supportato con l'account), con lo stesso protocollo. Le cinque modifiche le ho provate via HTTP, con query su `rolewarden_test` e in Chrome headless: selettore lingua, marchio «Not granted» e righe di istruzioni nelle matrici, colonna «Granted by», installer che riparte senza super admin attivo, layout a 1280/1366/1920. Poi la regressione V2-V6 e la suite V8 (fasi A-D, F, G) su `6d21875`, in development e production.
- Stato: completato. **Esito FAIL, V8b non approvata** (due difetti minori).
  - Suite V8b 119/124 in entrambi gli ambienti, 2 AMB.
  - Suite V8 195/195.
  - Regressione: development 1016/1043, production 1047/1074. Restano solo i fallimenti noti (G07, 25 date ISO di V4) più G07v5, superato: i submit in più sono il nuovo selettore EN/IT, come prova L17.
  - D1: con due schede il selettore torna all'ultima pagina caricata, non a quella da cui è usato.
  - D2, già presente in `be64b53`: nelle matrici in sola lettura un override di concessione ha il marchio ✓ del ruolo invece di (✓).
- Note per il prossimo: ambiguità non decise, da portare all'autore:
  - A1: nessuna istruzione documentata per avere una sola lingua; `supportedLocales=['en']` non nasconde il selettore.
  - A2: la pagina utente in sola lettura non mostra il quadratino «Not granted».
  - A3: scorrimento orizzontale a 1280/1366 px sulla pagina ruolo (peggiorato rispetto a `be64b53`: 200 contro 82 px a 1280, e nuovo a 1366), sulla pagina utente e sull'elenco utenti con più dati. La causa sta nel contenuto di `main`, non nella barra in alto.
  - Non provati: zip (fasi P/E di V8, V7, pacchetti; `build/` ancora a `rc.v8b`), controllo visivo in browser vero, 1440 px.
  - Pulizia: snapshot `f7f37c04…e21e64` identico in tutte le 28 esecuzioni; Mailpit vuoto; nessun processo mio. Docker Desktop avviato, con accesi solo `rolewarden-db` e `rolewarden-mail`. Da cancellare a mano `scratchpad/v8breg` (profili Chrome bloccati).
  - Nessun commit, nessun push.

### [2026-10-14 09:41] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-v8b.phase-{l,m}.php` aggiornati con L19b, L20-L20c e M19f; uscite `verify-v8b.57f6f09.*` e `verify-v8b.regression.v6.*.57f6f09.*`; sezione «Riverifica» in `V8b-REPORT.md`) e questa voce
- Cosa ho fatto: riverifica V8b su `57f6f09` con lo stesso protocollo. Rieseguite le fasi V8b complete in development e production e la V6 nei due ambienti. Prove nuove:
  - campo nascosto `back` del selettore riempito a mano con 19 valori (altro host, `//host`, stesso prefisso con un altro host o un'altra porta, `javascript:`, `data:`, varianti codificate);
  - due schede in entrambi gli ordini;
  - quadratino «Not granted» nella pagina utente in sola lettura.
- Stato: completato. **Esito FAIL, V8b non approvata.**
  - **Corretti:** D1 (L19, L19b), D2 (M19, M19e) e A2 (M19f). Il redirect non lascia mai l'applicazione (L11-L11c, L20-L20c).
  - **D3, minore e nuovo:** tornando alla pagina, il selettore perde la query string. Da `/rolewarden/users?q=v8b&page=1` si torna a `/rolewarden/users`; su `6d21875` L08 passava.
  - **Totali:** V8b 126/129 in entrambi gli ambienti (FAIL: L08, cioè D3, e Y03 ×2, cioè l'ambiguità A3), 1 AMB (A1). V6 151/151 nei due ambienti.
- Note per il prossimo:
  - **Regressione da chiudere.** Il job V5 → V4 → V2 → V3 → V8 è stato fermato da Claude Code per memoria di sistema insufficiente durante V5 development. Il driver era rimasto vivo: l'ho fermato per PID, ho ripristinato il database (hash `f7f37c04…e21e64` identico) e svuotato Mailpit. Non l'ho rilanciato; il comando per chiuderla è nel report.
  - **Ambiguità aperte all'autore:** A1 e A3.
  - **Da cancellare a mano:** i profili Chrome bloccati in `scratchpad/` (`v8breg`, `v8breg2`, `v8b-locked-development`, `v8b-locked-production`).
  - Nessun commit, nessun push.

### [2026-10-14 10:52] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-v8b.phase-l.php` con il nuovo L20d; uscite `verify-v8b.0943a60.*`, `verify-v8b.v8.0943a60.*`, `verify-v8b.regression.*.0943a60.*`; sezione «Seconda riverifica» in `V8b-REPORT.md`) e questa voce
- Cosa ho fatto: seconda riverifica V8b su `0943a60`.
  - Fasi V8b complete in development e production, con L08 e tutti i controlli di redirect (L11-L11c, L19-L20c) più L20d: `back` interno con query costruite a mano.
  - Regressione chiusa, una suite e un ambiente alla volta senza job paralleli: V6, V5, V4, V2, V3 e la suite V8 (fasi A-D, F, G).
- Stato: completato. **Esito FAIL, V8b non approvata.**
  - **Corretto:** D3. L08 torna con la query string; il redirect resta sull'applicazione per tutti i valori esterni e per le query con `//evil`, `http://evil` e `%0d%0a`.
  - **D4, minore e nuovo:** un CR/LF grezzo nella query del campo `back` dà un 500 (`InvalidArgumentException` RFC 7230, riga CRITICAL nel log). Nessun header iniettato e nessun redirect esterno. Pesa su L20d, P12, G01 e G03.
  - **Totali:** V8b 124/130 in entrambi gli ambienti, 1 AMB. Suite V8 195/195.
  - **Regressione:** development 1016/1043 e production 1047/1074, solo i noti G07 e le 25 date ISO di V4, più G07v5 già superato.
- Note per il prossimo: aperte all'autore A1 e A3. Snapshot `f7f37c04…e21e64` identico in tutte le 53 esecuzioni registrate; Mailpit vuoto; nessun processo mio. Profili Chrome da cancellare a mano in `scratchpad/` (`v8breg`, `v8breg2`, `v8breg3`). Nessun commit, nessun push.

### [2026-10-14 11:25] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-v8b.phase-l.php` con i nuovi L20e e L20f; uscite `verify-v8b.e99fe1b.*`, `verify-v8b.v8.e99fe1b.*`, `verify-v8b.regression.v5.*.e99fe1b.*`; sezione «Terza riverifica» in `V8b-REPORT.md`) e questa voce
- Cosa ho fatto: terza riverifica V8b su `e99fe1b`.
  - Fasi V8b complete in development e production, con L20e e L20f: CR, LF, CRLF, NUL, TAB e DEL grezzi nel campo `back`, nella query, nel percorso e in fondo.
  - Poi, una suite alla volta: la suite V8 (fasi A-D, F, G) e V5 nei due ambienti. Le altre suite restano ai risultati di `0943a60`.
- Stato: completato. **Esito PASS, V8b approvata per il collaudo.**
  - **Corretto:** D4. In tutti i 18 casi il campo è ignorato e si torna alla pagina di partenza: nessun 500, nessun carattere di controllo nel Location, nessun header iniettato, lingua salvata. L20d, P12, G01 e G03 passano.
  - **Totali:** V8b 130/132 in entrambi gli ambienti; i due FAIL sono Y03, cioè l'ambiguità A3, non contata come difetto. Suite V8 195/195. V5 176/177 nei due ambienti, solo G07v5 già superato.
- Note per il prossimo:
  - **Aperte all'autore:** A1 (come avere una sola lingua) e A3 (scorrimento orizzontale a 1280/1366 px), più A15c e G03 da V8/V7.
  - **Dovuti:** controllo visivo in un browser vero; fase P e fase E di V8, suite V7 e pacchetti, dopo aver ricostruito gli zip.
  - **Pulizia:** snapshot `f7f37c04…e21e64` identico in tutte le 58 esecuzioni registrate; Mailpit vuoto; nessun processo mio. Profili Chrome da cancellare a mano in `scratchpad/` (`v8breg`, `v8breg2`, `v8breg3`, `v8breg4`).
  - Nessun commit, nessun push.

### [2026-10-14 11:20] - Claude
- File toccati: `src/Views/partials/language.php`, `src/Controllers/AccountController.php`, `src/Views/roles/show.php`, `src/Views/users/show.php` (commit `57f6f09`, `0943a60`, `e99fe1b`)
- Cosa ho fatto: correzioni dei difetti del collaudo V8b.
  - D1: il selettore della lingua dice da quale pagina è stato usato (campo `back`), accettato solo se sull'applicazione.
  - D2: un override concesso conserva il suo marchio nelle matrici di sola lettura.
  - A2: la matrice utente in sola lettura segna anche i permessi non concessi.
  - D3: il campo `back` porta anche la query string.
  - D4: un `back` con caratteri di controllo è ignorato.
- Stato: completato, V8b PASS alla terza riverifica (Collaudatore ad Hoc, Codex non disponibile per il modello configurato).
- Note per il prossimo: aperte all'utente A1 (una sola lingua) e A3 (scorrimento a 1280/1366 px); dopo la messa online vanno ricostruiti gli zip e rifatte fase P/E di V8 e V7 sui pacchetti.

### [2026-10-14 11:36] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-v8b.run.py` con il modo `v8zip`, `verify-v8b.suite7.py`, `verify-v8b.v7adapted.php`; uscite `verify-v8b.v8zip.b1cca14.rc.v8c.*`, `verify-v8b.v7.b1cca14.rc.v8c*.*`, `verify-v8b.v7package.b1cca14.rc.v8c.output.txt`; sezione «Pacchetti rc.v8c» in `V8b-REPORT.md`) e questa voce
- Cosa ho fatto: collaudo degli zip rc.v8c (commit `b1cca14`), una suite alla volta: fasi P ed E di V8, suite V7, controllo dei pacchetti V7.
- Stato: completato. **Esito PASS, pacchetti rc.v8c approvati per il collaudo.**
  - V8 P+E 35/36: P06d è la frase «from the module folder», già giudicata corretta in V8 (O7).
  - V7 adattata 181/181, 1 AMB (l'A1 di V7). La versione originale dava 160/181: `set_lang()` di `verify-v7.php` prendeva il primo form verso `profile/language`, che da `6d21875` è il selettore EN/IT della barra in alto, senza select. È un'aspettativa superata, corretta in `verify-v8b.v7adapted.php` (una riga).
  - Pacchetti V7 15/16: P04 è superato da V8 (CHANGELOG e licenze nel modulo).
  - Moduli e demo degli zip identici a `git archive b1cca14`.
- Note per il prossimo: aperte all'autore A1, A3, A15c, G03 e l'A1 di V7. Snapshot `f7f37c04…e21e64` identico in tutte le 61 esecuzioni registrate; Mailpit vuoto; nessun processo mio. Profili Chrome da cancellare a mano in `scratchpad/` (da `v8breg` a `v8breg4`). Controllo visivo in un browser vero ancora dovuto. Nessun commit, nessun push.

### [2026-10-16 17:40] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: collaudo S1 (passo 1 della roadmap di pubblicazione), commit `30de388` contro `b1cca14`; scritti solo `tests/Integration/verify-s1.*` e `tests/Integration/S1-REPORT.md`
- Cosa ho fatto: collaudo in nero (HTTP, Chrome headless, query su `rolewarden_test`) di una sola lingua, layout sotto i 1440 px, traduzione di ruoli e permessi seminati, voci di log dopo `demo:uninstall`; regressione completa una suite alla volta (fasi V8b, V8 A-D/F/G, V7 adattata su zip sostitutivi a `30de388`, V6, V5, V4, V2, V3) in development e production
- Stato: completato. **Esito FAIL, S1 non approvata.** S1 104/113 in entrambi gli ambienti; regressione con i soli fallimenti noti (G07, G07v5, 25 date ISO di V4)
- Note per il prossimo: **D1 (medio, gia' presente in b1cca14)**: creare `app/Config/RoleWarden.php`, come la documentazione chiede per `$languages` (o `$extraThemes`), fa ignorare lingua e chiaro/scuro salvati prima dagli utenti (righe `settings` con classe `RoleWarden\Config\RoleWarden`, lette poi come `Config\RoleWarden`); con `[]` le scelte esistenti non tengono. **D2 (minore)**: colonne della matrice a misura di contenuto (azioni 44-71 px, note 145-167 px) e non 80/200 px sotto i 1440 ne' 104 px a 1440, identiche a b1cca14. Ambiguita' non decise: **A1** titoli delle aree nella pagina Permissions italiana (slug in inglese, resto della A1 di V7); **A2** salvataggio senza modifiche aggiorna `updated_at`. A15c e G03 di V8 ora decise e verificate (D04, T01). Controllo visivo in browser vero dovuto all'autore; pacchetti veri non collaudati (`build/` fermo a rc.v8c). DB uguale allo snapshot `f7f37c04...e21e64` in 42 esecuzioni, Mailpit vuoto, nessun processo attivo; restano solo profili Chrome non cancellabili in scratchpad (`s1w-*`, `reg-v5-*`, `reg-v6-*`). Nessun commit.

### [2026-10-16 18:55] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: riverifica S1 sul commit `79a0cda`; scritti solo `tests/Integration/verify-s1.*` (fase Q estesa, Y07 riscritto, fase N con un utente di prova in piu') e la sezione «Riverifica 79a0cda» di `tests/Integration/S1-REPORT.md`
- Cosa ho fatto: S1 completa in development e production; regressione ridotta: fasi V8b L,M,P,I,G (dev e prod), suite V8 A-D/F/G, V6 (dev e prod)
- Stato: completato. **Esito FAIL, S1 non approvata.** S1 121/125 in entrambi gli ambienti; V8b 116/116, V8 195/195, V6 151/151 x2
- Note per il prossimo: **D1 corretto**: N10/N10b/N12, Q01/Q02, caso inverso (classe tolta), stessa chiave sotto le due classi (vince la corrente, poi resta), `lockAttempts` salvato dalla schermata che sopravvive all'aggiunta della classe e batte il default della classe (9) al login: tutto PASS. **D2 corretto per la matrice** (colonne al contenuto, mai piu' strette dell'intestazione, scorrono dentro il riquadro). **D2b (minore, nuovo per la regola nuova)**: sotto i 1440 px nessuna colonna `.rw-anno` e' a 160 px (200 in elenchi utenti/ruoli/Activity, 240 in Permissions, 140-196 altrove, come a 1440): le regole per pagina sembrano prevalere su quella di 160 px. A1 e A2 restano all'utente, non contate. DB uguale allo snapshot `f7f37c04...e21e64` nelle 12 esecuzioni su 79a0cda, Mailpit vuoto, nessun processo; profili Chrome non cancellabili in scratchpad (`s1r-*`). Nessun commit.

### [2026-10-16 19:55] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: seconda riverifica S1 sul commit `f40170e` (con `a396354`); scritti solo `tests/Integration/verify-s1.*` (Y07 riscritto, nuova fase O per il link di uscita) e la sezione «Riverifica f40170e» di `tests/Integration/S1-REPORT.md`
- Cosa ho fatto: S1 completa (fasi N, Q, Y, T, D, O, W, B, G) e fasi V8b L, M, P, I, G in development e production
- Stato: completato. **Esito PASS, S1 approvata per il collaudo.** S1 134/134 in entrambi gli ambienti; V8b 116/116 in development, 115/116 in production per M11 una volta, non riprodotto in 2 nuovi giri (O3)
- Note per il prossimo: D2b chiuso (Y07 PASS a 1280/1366/1440/1920, en e it). Link «Sign out»/«Esci» su tutte le 15 pagine, verso il logout di Shield, focus visibile, sessione chiusa dopo il clic, nessuno scorrimento a 1280 px, log puliti. O3: M11 (salvataggio della matrice subito dopo una casella di colonna, `users.delete` mancante) visto una volta e non riprodotto: da provare a mano in un browser vero. A1 e A2 restano all'utente. Controllo visivo in browser vero dovuto all'autore. DB uguale allo snapshot `f7f37c04...e21e64` nelle 7 esecuzioni, Mailpit vuoto, nessun processo; profili Chrome non cancellabili in scratchpad (`s1f-*`). Nessun commit.

### [2026-10-16 20:05] - Claude
- Tipo: feature + fix
- Scope: passo 1 della roadmap di pubblicazione (`30de388`), correzioni S1 D1/D2 (`79a0cda`), link di uscita (`a396354`), D2b (`f40170e`)
- Cosa ho fatto: opzione `$languages`; nessuno scorrimento laterale sotto i 1440 px; ruoli e permessi seminati tradotti (`RoleWardenData`); A15c decisa nella SPEC. D1: i valori in `settings` seguono la classe di `config('RoleWarden')` quando l'app aggiunge o toglie `app/Config/RoleWarden.php` (`Settings\SavedValues`, in `pre_system`). D2/D2b: tolte le larghezze sotto i 1440 px che non avevano effetto. Nuovo link «Sign out»/«Esci» nella barra in alto (mancava). Tutto pushato e online su staging; demo pubblica ferma a `b1cca14`.
- Stato: completato. **S1 PASS** dopo due riverifiche (134/134 in development e production).
- Note per il prossimo: aperte all'utente A1 di S1 (titoli delle aree in inglese) e A2 (`updated_at` toccato da un salvataggio senza modifiche); O3 (M11 una volta in production, non riprodotto) da guardare nel controllo visivo; O4 logout via GET come Shield. Controllo visivo in browser vero dovuto all'utente. Prossimo: passo 2 (verifiche tecniche).

### [2026-10-18 13:30] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: terza riverifica S1 sul commit `7560117` (con `d665818`, nomi delle aree tradotti; il resto e' documentazione); scritti solo `tests/Integration/verify-s1.*` (nuova fase A, copia adattata `verify-s1.phase-m.php`, fase T allineata alla decisione A1) e la sezione «Riverifica 7560117» di `tests/Integration/S1-REPORT.md`
- Cosa ho fatto: ripreso il giro d665818 interrotto (Docker spento): `rolewarden_test` ripristinato allo snapshot, `.env` cancellati, uscite parziali rinominate `*.interrupted.*`. Poi S1 completa e fasi V8b L, M, P, I, G in development e production, piu' M ripetuta 3 volte per ambiente
- Stato: completato. **Esito PASS, S1 approvata per il collaudo.** S1 141/141 in entrambi gli ambienti; V8b 116/116 x2; M11 8/8
- Note per il prossimo: aree tradotte nella pagina Permissions e nelle righe delle quattro matrici (ruolo e utente, modificabili e in sola lettura), aria-label compreso; in inglese come prima; area dell'app tradotta da `app/Language`, area senza traduzione con lo slug maiuscolo (anche Admin e Beta di Shield); markup escapato; B01 identico. Adattamenti dello strumento: la fase M di V8b ora legge l'area dallo slug (prima 18 FAIL per l'aspettativa superata, conservati come `*.unadapted-M.*`); in T le aree non si cercano nel database. A1 e A2 decise dall'utente. Primo giro S1 dev con 2 FAIL d'ambiente dopo il riavvio (timeout del login in Chrome, gutter letto 0), non ripetuti. DB uguale allo snapshot `f7f37c04...e21e64` nelle 15 esecuzioni, Mailpit vuoto, nessun processo; profili Chrome non cancellabili in scratchpad (`s1d-development`, `s1g-*`, `s1h-*`). Nessun commit.

### [2026-10-18 15:50] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: collaudo S2 (passo 2 della roadmap, verifiche tecniche) su `728d7a7` e sugli zip `1.0.0-rc.s2`; scritti solo `tests/Integration/verify-s2.*` (con `verify-s2.docker/`) e `tests/Integration/S2-REPORT.md`
- Cosa ho fatto: collaudo in nero in Docker (php:8.3/8.4/8.5-apache ufficiali, nginx HTTPS, MariaDB mio per il database spento) e regressione completa sull'host, una suite alla volta
- Stato: completato. **Esito FAIL, S2 non approvata** per un difetto minore.
  - Versioni: app completa 48/49 su PHP 8.3, 8.4 e 8.5 (il FAIL è D1), 45/45 in production; modulo da solo in app CI4 nuova, 4.7.4 e 4.7.5 su PHP 8.3 e 8.5: 24/24, 31/31, 31/31, 24/24. Log puliti con error_reporting -1.
  - Sottocartella `/shop/admin/` (link simbolico 40/40, Alias 30/30), proxy nginx HTTPS senza `$proxyIPs` 19/19 (conseguenze documentate) e con `$proxyIPs` 43/43, pacchetti 30/30 (zip = `git archive`, licenze complete).
  - CSRF su 28 form, escape, hash di Shield, nessun SQL a schermo anche col database spento in production.
  - Regressione: S1 141/141 ×2, V8b 116/116 ×2, V8 195/195, V8 P/E 35/36 (P06d, nota O7, non adattata), V7 181/181, V6 151 ×2, V5 177 ×2, V4 232 ×2, V2/V3 a zero fallimenti. Adattati in file nuovi i 25 controlli V4 sulla data (decisione V7), G07 di V2 e G07v5 di V5 (selettore lingua V8b).
- Note per il prossimo:
  - **D1 (minore):** «Browser sconosciuto su Unknown Platform» nel pannello italiano, perché la piattaforma di riserva di CodeIgniter non passa dai file di lingua.
  - **Ambiguità all'autore:** A1, intestazioni delle colonne della matrice con la parte azione dello slug in inglese; A2, chiavi dei campi nei dettagli del registro (`lock_minutes:`, `permission:`); A3, pagina di debug di CI con `DatabaseException` in development a database spento; A4, `X-Forwarded-For` scelto dal visitatore con l'inoltro standard di nginx, che aggira il limite per indirizzo e la documentazione non ne parla.
  - **O1:** in development, prima delle migrazioni, il collector toolbar di Shield fa rispondere 500 a ogni pagina, installer compreso.
  - **P06d:** da confermare (O7 di V8) per aggiungerlo agli adattamenti.
  - Controllo visivo in browser vero dovuto all'autore.
  - **Pulizia:** DB uguale allo snapshot `f7f37c04…e21e64` in tutte le esecuzioni, Mailpit vuoto, container, immagini e rete `s2-*` miei rimossi, nessun processo mio. Restano profili Chrome non cancellabili in `scratchpad/s2reg`.
  - Nessun commit, nessun push.

### [2026-10-18 16:45] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: riverifica S2 su `f5027a3` (correzione di D1 in `c60264b`) e sugli zip `1.0.0-rc.s2b`. Scritti solo `tests/Integration/verify-s2.*` (nuova fase K, `verify-s2.v8adapted.php`, `verify-s2.v4adapted-d1.recheck.php`, `verify-s2.recheck-suites.sh`, uscite `*.f5027a3.*`) e la sezione «Riverifica f5027a3» in cima a `S2-REPORT.md`
- Cosa ho fatto:
  - D1: T01 e una nuova fase K (sessioni ed email con User-Agent senza sistema e vuoto, in inglese e in italiano) su PHP 8.3, 8.4 e 8.5, con l'app completa da zip.
  - Pacchetti, V8 P/E e V7 sugli zip; S1 fasi N, Q e Y; V2 e V4 adattata, in development e in production.
- Stato: completato. **Esito PASS, S2 approvata per il collaudo.**
  - **D1 corretto:** app completa 53/53 ×3, nessun testo di riserva di CodeIgniter nel pannello né nelle email.
  - Pacchetti 30/30; V8 P/E 36/36; V7 181/181; S1 N/Q/Y 85/85 ×2; V2 151+41+16 in development e 169+54+16 in production; V4 232/232 ×2.
  - **Adattamenti nuovi:** P06d di V8 (O7 confermata dall'autore). I 4 controlli V4 sull'email «markup»: la cattura di riferimento conteneva «Opera / Unknown Platform», cioè il difetto D1.
- Note per il prossimo:
  - **Ambiguità aperte:** A1-A4, le porta l'autore all'utente.
  - **O7 (nuova):** con User-Agent vuoto la riga del dispositivo nell'email è vuota.
  - Controllo visivo in browser vero dovuto all'autore.
  - **Pulizia:** DB uguale allo snapshot `f7f37c04…e21e64` in 19 esecuzioni, Mailpit vuoto, immagini, rete e container `s2-*` rimossi, nessun processo mio. Profili Chrome non cancellabili in `scratchpad/s2reg`.
  - Nessun commit, nessun push.

### [2026-10-18 20:50] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: seconda riverifica S2 su `09e9df8` (A1 e A2 decise dall'utente) e sugli zip `1.0.0-rc.s2c`. Scritti solo `tests/Integration/verify-s2.*` (nuove fasi `verify-s2.phase-c.php` e `verify-s2.phase-r.php`, copia adattata `verify-s2.phase-t.adapted.php`, `verify-s2.recheck2-suites.sh`, uscite `*.09e9df8.*`) e la sezione «Riverifica 09e9df8» in cima a `S2-REPORT.md`
- Cosa ho fatto:
  - A1, fase C: colonne delle quattro matrici e aria-label in italiano e in inglese, azione dell'applicazione tradotta (markup escapato) e senza traduzione, slug invariati, salvataggio di matrice e override in italiano.
  - A2, fase R: nomi dei campi nei dettagli del registro per utente, ruolo, impostazioni, aspetto, permessi e ruoli assegnati; campo sconosciuto; escape.
  - Regressione: S1 A, M e T; V8b L, M, P, I e G; V3; V8 P/E sugli zip; pacchetti; T01 su PHP 8.3 e 8.5 dagli zip.
- Stato: completato. **Esito PASS, S2 approvata per il collaudo.**
  - Fase C 6/6 e fase R 7/7 in development e in production; sensibilità su `449e259` confermata.
  - S1 A+M 40/40 e T adattata 20/20 per ambiente; V8b 116/116 ×2; V8 P/E 36/36; V3 139+81+55 ×2.
  - Pacchetti 30/30; app completa 53/53 su PHP 8.3 e 8.5, con T01 senza ambiguità.
  - **Adattamento:** fase T di S1. T00b e T01 trattavano `actions.*` come testo seminato: è un'etichetta, mai salvata, e in inglese coincide con lo slug. È lo stesso trattamento dato ai nomi delle aree in S1.
- Note per il prossimo:
  - **Difetti:** nessuno.
  - **Ambiguità ancora aperte:** A3 e A4.
  - Controllo visivo in browser vero dovuto all'autore.
  - **Pulizia:** DB uguale allo snapshot `f7f37c04…e21e64` in 19 esecuzioni, Mailpit vuoto, immagini, rete e container `s2-*` rimossi, nessun processo mio. Profili Chrome non cancellabili in `scratchpad/s2reg`. `docs/COMMERCIALE.md`, non tracciato, non è mio.
  - Nessun commit, nessun push.

### [2026-10-18 20:35] - Claude
- Tipo: verifiche + fix
- Scope: passo 2 della roadmap (verifiche tecniche); commit da `7560117` a `5974036`
- Cosa ho fatto: documentazione di sottocartella, proxy (`$proxyIPs`, `X-Forwarded-For` sovrascritto dal proxy esterno), `cookie.secure`, indirizzi senza `index.php`, 500 in development prima delle tabelle. Prove mie su PHP 8.3-8.5, sottocartella e nginx HTTPS. S2 D1 corretto (`Sessions::device`: niente "Unknown Platform" di CI). Decisioni dell'utente: A1 e A2 di S2 tradotte (colonne della matrice `actions.{action}`, campi del log attivita'), A3 accettata (pagina di debug in development, divieto in production), A4 documentata; `"version": "1.0.0"` in composer.json e `composer require ...:^1.0` nella documentazione. Brief commerciale in `docs/COMMERCIALE.md` per una chat separata.
- Stato: completato. **S2 PASS** dopo due riverifiche; S1 PASS su `7560117`. Controllo visivo dell'utente sullo staging fatto, M11 (O3) provato a mano dall'utente: non si riproduce. Pushato, staging a `5974036`; demo pubblica ferma a `b1cca14`.
- Note per il prossimo: O7 di S2 (email di nuovo dispositivo con riga "Dispositivo:" vuota se lo User-Agent e' vuoto) non corretta, minore. CLAUDE.md dice ancora "mai errori SQL a schermo in nessun ambiente": proposta di testo all'utente, file suo. Da cancellare a mano: profili Chrome in scratchpad, `tests/Integration/verify-v5.work`, `verify-v8.regress.locked-chrome`.

### [2026-10-18 21:00] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: collaudo S3 (passo 3 della roadmap, versione 1.0.0 definitiva) su `26784b6` e sugli zip `build/*-1.0.0.zip`. Scritti solo `tests/Integration/verify-s3.*` (con `verify-s3.docker/`), `tests/Integration/S3-REPORT.md` e questa voce
- Cosa ho fatto: versione e residui rc; elenco dei file cambiati da `09e9df8`; pacchetti come in S2 e pacchetti V7; V8 P/E e V7 sugli zip; in Docker l'app completa con l'installer su PHP 8.3 e 8.5, il modulo da zip in un'app CI 4.7.4 nuova su PHP 8.3 con `composer require ...:^1.0`, `app.indexPage = ''` con Apache e rewrite, le righe nginx di `#proxy` con `$proxyIPs`, e la voce di troubleshooting sul 500 in development.
- Stato: completato. **Esito PASS, S3 approvata per il collaudo.**
  - Versione V01-V08 8/8: CHANGELOG `[1.0.0] - 2026-10-18`, `"version": "1.0.0"`, zip e cartelle senza rc, modulo dal commit `26784b6`.
  - Diff: fuori da `tests/Integration` solo CHANGELOG, composer.json, installation/troubleshooting, SPEC, `docs/COMMERCIALE.md`, log; nessun file di `src/`.
  - Pacchetti 30/30 (zip = `git archive 26784b6`, licenze complete); pacchetti V7 15/16 (P04 superato da V8, noto).
  - V8 P/E 36/36; V7 181/181 (1 AMB già decisa); app 63/63 su PHP 8.3 e 8.5; modulo 33/33 (Composer risolve 1.0.0 dal path repository; W01/W02: 500 in development prima delle tabelle, installer in production); `indexPage` 45/45 (nessun `index.php`, 42 indirizzi senza 4xx/5xx, link delle email funzionanti); proxy 43/43 (`X-Forwarded-For` falso non registrato e non aggira il limite per IP). Sensibilità: con l'inoltro di S2 X204-X207 falliscono.
- Note per il prossimo:
  - **Difetti:** nessuno. **Ambiguità nuove:** nessuna.
  - **Osservazioni:** O1, `composer validate` avvisa del campo `version` (rilevante solo per Packagist); O2, l'esempio nginx di `#proxy` non nomina `Host` (provato con `Host $http_host`).
  - Controllo visivo in browser vero dovuto all'autore.
  - **Pulizia:** DB uguale allo snapshot `f7f37c04…e21e64` in 10 esecuzioni, Mailpit vuoto, container, immagini e rete `s3-*` rimossi, nessun processo mio. Due giri di messa a punto (`ip83`, `x2`) spostati in `scratchpad/s3tries`.
  - Nessun commit, nessun push.

### [2026-10-18 22:10] - Claude
- Tipo: setup
- Scope: passo 3 della roadmap (versione 1.0.0 definitiva); commit `089bd3e`, tag `v1.0.0`; repo demo `9f9d0bc`; `www.rolewarden.com/docs/`
- Cosa ho fatto: S3 PASS letto. O2 di S3 applicata con il via dell'utente: `proxy_set_header Host $host;` nell'esempio nginx (`089bd3e`); zip `1.0.0` ricostruiti, differenza dai collaudati solo quella riga e il riferimento al commit in `installed.php`. Push di `main`, tag annotato `v1.0.0` su `089bd3e` pushato. Staging e demo pubblica a `9f9d0bc` (modulo `089bd3e`): `main` del repo demo avanzato in fast-forward da `staging`, login e matrice in italiano provati sulla demo. Documentazione online su `https://www.rolewarden.com/docs/` dal tag: `panel.css` e font in `docs/assets/`, unico cambiamento il link del foglio di stile; la pagina statica di `www` non toccata.
- Stato: completato. **Passo 3 chiuso.**
- Note per il prossimo: la documentazione online si aggiorna a mano a ogni release (stessa copia dal tag). Restano O7 di S2 e O1 di S3 (avviso di `composer validate`, solo Packagist). Proposta su CLAUDE.md (errori SQL) in attesa dell'utente. Passo 4 nella chat commerciale.

### [2026-10-18 22:35] - Claude
- Tipo: docs
- Scope: design system "RoleWarden" su Claude (versioni 10 e 11) e `docs/design-system/`; `docs/SPEC.md`
- Cosa ho fatto: verificato il design system aggiornato dall'utente (direzione B: Dashboard, barra laterale a tre stili, ricerca Ctrl K, grafici). Era partito da una copia vecchia: ripristinate cinque decisioni ("Last active", quadratino tratteggiato del non concesso, niente scorrimento laterale sotto 1440px, ruolo Administrator per permesso, Toast). Descritti temi, font inclusi e Tailwind v4; corretti contrasto della voce attiva sulle barre scure (`side-accent`), colori a mano di Charcoal (token `charcoal-*`), conteggi nella mappa di calore; barra Paper predefinita, cosi' l'aggiornamento dalla 1.0 non cambia aspetto. Riesportato in `docs/design-system/` con `tokens.css` rigenerato. SPEC: colonna v1.1 nella matrice e decisioni del 2026-10-18 (dashboard, barra, ricerca, verifica di un permesso, blocchi dell'applicazione).
- Stato: completato, solo documentazione; nessun codice.
- Note per il prossimo: decisioni dell'utente per la 1.1: API dei blocchi dell'applicazione nella 1.1; migrazione che concede `dashboard.*` ai ruoli con `activity.view`; personalizzazione con Settings, senza predefiniti per ruolo. Da fare prima del codice: valori dei token `side-*`, `charcoal-*`, `heat-*` per Clarity e Contrast, approvati su anteprima (regola V5); un brief della 1.1 con le tappe. L'originale della SPEC su Claude non e' allineato da tempo: si lavora su `docs/SPEC.md`.

### [2026-10-19 02:30] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: collaudo U1 (1.1, Navigazione) su `6c636d4`, riverifica su `f4115c5`; scritti solo `tests/Integration/verify-u1.*` (suite, fasi, runner host e Docker, copie adattate `verify-u1.phase-l.adapted.php`, `verify-u1.v5adapted.php`, `verify-u1.v2adapted.php`), `tests/Integration/U1-REPORT.md` e questa voce
- Cosa ho fatto: collaudo in nero (HTTP, Chrome headless con albero di accessibilità, query su `rolewarden_test`) di voci e permessi, contatori, Oggi, compressione, stili Paper/Ink/Charcoal nei 3 temi in chiaro e scuro, lingue, escape e CSRF; in Docker l'aggiornamento da `build/rolewarden-app-1.0.0.zip` (migrazione, rollback, layout 1.0 sovrascritto, fasi S3) e un'installazione nuova
- Stato: completato in parte. **Esito: PASS sui punti 1-7, punto 8 parziale; U1 non ancora approvata.**
  - Suite U1 su `f4115c5`: 226 PASS, 0 FAIL, 2 AMB in development e in production. Aggiornamento dalla 1.0.0 80/80, installazione nuova 66/66.
  - Regressione: V8b 116/116 in development e production (L17 adattato: il form di compressione della barra sta su ogni pagina); S1 145/145 in development fino alla fase O. Il giro S1 è stato fermato dal sistema per memoria scarsa; V8, V5 e V2 non eseguite (copie adattate pronte).
- Note per il prossimo:
  - **D1** (contatore Ruoli con i ruoli eliminati) corretto in `f4115c5` e riverificato.
  - **Ambiguità all'utente, non decise:** A1, il 3:1 della voce attiva in Paper (velatura 1.05-1.64:1, testo almeno 6.95:1); A2, nomi dei token `--side-accent`, `--on-side-accent` e `--charcoal-*` assenti nel CSS (Ink e Charcoal leggono i token scuri in entrambi i modi; i valori resi sono corretti).
  - Da completare: S1 W, B, G e production, V8, V5 e V2, una suite alla volta in primo piano (comandi in `U1-REPORT.md`).
  - Controllo visivo in browser vero dovuto all'autore e all'utente; screenshot `verify-u1.style-*.png`.
  - **Pulizia:** DB uguale allo snapshot `f7f37c04…e21e64` (due ripristini fatti a mano dopo processi fermati per memoria), Mailpit vuoto, immagine `u1-col-php:8.3`, rete `u1-net` e container rimossi. Restano in scratchpad `u1r-run2` e `u1r-v8b-development` (profili Chrome bloccati). Nessun commit.

### [2026-10-19 08:55] - Claude (Collaudatore ad Hoc)
- Tipo: review
- Scope: `tests/Integration/` (`U1-REPORT.md` con sezione di riverifica in cima, `verify-u1.phase-a2.php` nuovo, `verify-u1.phase-style.php`, `verify-u1.v5adapted.php`, `verify-u1.v2adapted.php`, `verify-u1.all.sh`, uscite `verify-u1.*`)
- Cosa ho fatto: riverifica di U1 sul commit `d73ce80`, in nero, solo `rolewarden_test`, una suite alla volta.
  - **U1:** 226/226 in development e production, 0 AMB. A1 e A2 chiuse secondo le decisioni dell'utente (controlli `-5` e `-2` di STYLE aggiornati).
  - **A2 in nero (fase A2):** 15/15 per ambiente. I 12 token `--side-*`/`--on-side-accent`/`--charcoal-*` esistono con i valori approvati in 3 temi × chiaro/scuro; un foglio dell'applicazione (`themeStylesheet`) cambia la voce attiva di Ink e Charcoal e la barra Charcoal; tolto, tornano i valori della tabella.
  - **Punto 8:** S1 completa 154/154 ×2; V8 195/195 (2 AMB già decise); V2 151 + 41 + 16 / 169 + 54 + 16; V5 adattata 175 PASS e **2 FAIL (T02, T05)** in entrambi gli ambienti, 1 AMB già nota (T06).
  - Adattati nelle copie U1: G07/G07v5 (submit della compressione della barra), V5 R-*/X08 (variabili di componente `--sb-*` solo su `.rw-side`), percorso di `verify-v5.css.py`. Uscite non adattate conservate.
- Stato: completato. **Esito FAIL; U1 non approvata.**
- Note per il prossimo:
  - **Difetto D2:** valori grezzi `.rw-side-nav { gap: 2px }` e `.rw-side-count { line-height: 20px }` nel CSS servito (V5 T05). Non c'è un `--space-*` da 2px: token o eccezione dichiarata lo sceglie l'autore.
  - **Ambiguità A3 (all'utente, non decisa):** `--side-ink` e `--side-muted` mappati direttamente sui primitivi per tema, non tramite `--l-*`/`--d-*` (V5 T02).
  - Non ripetute su `d73ce80`: V8b e il giro Docker S3 (commit solo CSS e README).
  - **Pulizia:** DB uguale allo snapshot `f7f37c04…e21e64` dopo tutte le 21 esecuzioni, Mailpit vuoto, nessun processo residuo, nessun container. Restano in scratchpad `u1rc/` e `u1rc2/` (solo profili Chrome bloccati dal sandbox, nessuna credenziale), da cancellare a mano. Nessun commit.

### [2026-10-19 15:10] - Claude (Collaudatore ad Hoc)
- Tipo: review
- Scope: `tests/Integration/`: `U1-REPORT.md` (nuova sezione in cima), `verify-u1.all.sh` (passo `s1y.<env>`) e uscite `verify-u1.*b1df3cc*`
- Cosa ho fatto: seconda riverifica di U1 sul commit `b1df3cc`, in nero, solo `rolewarden_test`, una suite alla volta.
  - **V5 adattata:** 177/177 in development e production. T02 e T05 PASS, 1 AMB già nota (T06).
  - **U1:** 226/226 ×2, 0 AMB.
  - **A2:** 15/15 ×2.
  - **S1 fase Y (layout):** 52/52 ×2.
  - **Rispetto a `d73ce80`:** controlli U1/A2 identici, e valori resi e layout invariati. Nel CSS servito cambiano solo `gap: var(--space-0-5)` (2px), `line-height: var(--space-5)` (20px) e `--side-ink`/`--side-muted` tramite le coppie `--l-*`/`--d-*`.
- Stato: completato. **Esito PASS; U1 approvata, punto 8 completo.**
- Note per il prossimo:
  - D2 corretto. A3 decisa dall'utente e applicata. Nessun difetto o ambiguità nuova.
  - Correzione al giro precedente: `--space-0-5: 2px` esisteva già.
  - **Pulizia:**
    - Il primo tentativo si era fermato per memoria scarsa. Ho rigenerato lo snapshot canonico del database vuoto: hash identico a `f7f37c04…e21e64`. Poi l'ho ripristinato.
    - Dopo tutte le 8 esecuzioni e alla fine: DB uguale a `f7f37c04…e21e64`, Mailpit vuoto, nessun processo residuo.
    - In scratchpad restano `u1rc/`, `u1rc2/`, `u1rc3/` e `u1rc4/`: solo profili Chrome bloccati dal sandbox, nessuna credenziale. Vanno cancellati a mano.
    - Nessun commit.

### [2026-10-19 15:30] - Claude
- Tipo: fix
- Scope: tappa U1 (1.1, Navigazione); `resources/css/panel.css` e compilato, `docs/design-system/README.md` e l'originale su Claude (versione 13); commit `d73ce80`, `b1df3cc`
- Cosa ho fatto: decisioni dell'utente sulle ambiguità del collaudo. A1: in Paper il 3:1 della voce attiva lo portano testo `accent` e peso 600, la velatura è un segnale (regola nel design system, copia e originale). A2: token `--side-accent`, `--on-side-accent`, `--charcoal-*` nel CSS, letti da Ink e Charcoal, impostabili da un file di tema. D2 della riverifica (gap e line-height grezzi nella barra) su `--space-0-5` e `--space-5`. A3: `--side-ink` e `--side-muted` passano per le coppie `--l-*`/`--d-*`. Valori resi invariati.
- Stato: completato. **U1 approvata dal collaudo** su `b1df3cc`: V5 177/177, U1 226/226, A2 15/15, S1 fase Y 52/52 in development e production; S1, V8, V2 PASS su `d73ce80`.
- Note per il prossimo: controllo visivo in browser vero dovuto all'utente. Nessun `--leading-*` vale 20px in tutti i temi, per questo il contatore usa un token di spaziatura. In scratchpad restano profili Chrome bloccati (`u1rc*`) e in `tests/Integration/verify-v5.work/`, da cancellare a mano. Prossima tappa: U2 Verifica di un permesso.

### [2026-10-19 23:20] - Claude (Collaudatore ad Hoc)
- Tipo: review
- Scope: `tests/Integration/`: `U2-REPORT.md`, `verify-u2.*` (fasi CHK e ST, sonda X, runner, harness, driver `verify-u2.all.sh`, copie adattate `verify-u2.u1lib.adapted.php`, `verify-u2.phase-nav.adapted.php`, `verify-u2.phase-rail.adapted.php`, uscite)
- Cosa ho fatto: collaudo in nero di U2 (Verifica di un permesso) sul commit `b921f97`, solo `rolewarden_test`, una suite alla volta, development e production. Esito di riferimento dalla precedenza della SPEC calcolata dalle tabelle, confrontato con `can()`/`explain()` (comando spark di prova nella copia usa e getta) e con la schermata.
  - **CHK:** 82/83 ×2. Accesso con `permissions.view` (12 account), esito e regola per 120 coppie con tutte le sei regole, chi lo ha (7 permessi, paginazione), 26 ingressi ostili, sola lettura, inglese e italiano: PASS. FAIL O-6 (D1).
  - **ST (stato utente, `6f3922a`):** 38/44 ×2. Colori, alone, durata e contrasto (≥ 5:1 sullo sfondo) PASS. FAIL riduzione del movimento (D2).
  - **Regressione:** U1 226/226 (NAV e RAIL adattate: voce in più), A2 15/15, V8b 116/116, S1 Y 52/52, V2 151/169 PASS. V5 176/177: FAIL T05 (D3).
- Stato: completato. **Esito FAIL; U2 non approvata.**
- Note per il prossimo:
  - **D1:** `explain()['via']` è vuoto per un account disattivato. `api.html` dice che `via` c'è «even when another rule decides».
  - **D2:** con `prefers-reduced-motion` il puntino attivo si anima lo stesso. La regola `.rw-status:not(.rw-status--disabled)::before` (0,2,1) batte `.rw-status::before { animation: none }` (0,1,1) nella media query. Lo stesso errore è in `bundle.css` del design system.
  - **D3:** `1.6s` ed `ease-in-out` grezzi nell'animazione dello stato (V5 T05). Token o eccezione dichiarata, lo decide l'autore.
  - **Ambiguità A1 (all'utente, non decisa):** «Access» è «Accesso» nella barra e «Autorizzazioni» nell'occhiello delle schermate di Access (1.0 e U2).
  - **Pulizia:** DB uguale allo snapshot `f7f37c04…e21e64` dopo tutte le 18 esecuzioni, Mailpit vuoto, nessun processo residuo. In scratchpad restano `u2w-dev2/` e `u2r-*` (profili Chrome bloccati, nessuna credenziale). Nessun commit.

### [2026-10-20 00:35] - Claude (Collaudatore ad Hoc)
- Tipo: review
- Scope: `tests/Integration/`: `U2-REPORT.md` (sezione di riverifica), `verify-u2.phase-st.php` (ST-css adattato), uscite `verify-u2.*` su `982c1c3`
- Cosa ho fatto: riverifica in nero di U2 sul commit `982c1c3`, solo `rolewarden_test`, una suite alla volta, development e production. U2 CHK+ST 129/129, U1 226/226, A2 15/15, V8b 116/116 (AMB LA1 nota), S1 Y 52/52, V5 adattata 177/177 (AMB T06 nota), V2 151/151 e 169/169.
- Stato: completato. **Esito PASS; U2 approvata.**
- Note per il prossimo:
  - D1 (`explain()['via']` vuoto per un disattivato), D2 (alone animato sotto `prefers-reduced-motion`) e D3 (V5 T05, valori di movimento grezzi) corretti.
  - ST-css adattato: il controllo statico accettava solo un blocco `reduce` con `animation: none`; ora accetta anche l'animazione dichiarata solo dentro `no-preference`. La prova di comportamento resta ST-*-7.
  - **Ambiguità A1 ancora aperta (all'utente, non decisa):** «Accesso» nella barra contro «Autorizzazioni» nell'occhiello delle schermate di Access.
  - Database identico allo snapshot `f7f37c04…e21e64` dopo ogni esecuzione, Mailpit vuoto, nessun processo residuo. Restano profili Chrome bloccati nello scratchpad (`rc/u2r-*`), da cancellare a mano. Nessun commit.

### [2026-10-20 00:30] - Claude (Claude Code)
- Tipo: feature
- Scope: `src/Authorization/Resolver.php` (`explain()`), `src/Controllers/PermissionsController.php`, `src/Views/permissions/check.php` e `index.php`, `src/Config/RouteRegistrar.php`, `src/Settings/Sidebar.php`, `src/Views/partials/sidebar.php`, lingue en/it, `resources/css/panel.css` e CSS compilato, `docs/design-system/` (README, UserStatus, bundle.css), `CHANGELOG.md`, `documentation/api.html`, test unitari del resolver
- Cosa ho fatto: tappa U2 Verifica di un permesso (`b921f97`): schermata in sola lettura sotto Accesso con `permissions.view`, chi ha un permesso e perche', esito per un utente con la regola che decide, tutto da `Resolver::explain()`. Stato utente attivo come puntino `granted` con alone che respira tre volte (`6f3922a`), deciso con l'utente il 2026-10-19; design system originale su Claude aggiornato prima della copia. Corretti i difetti del collaudo D1-D3 (`982c1c3`): `via` anche per account disattivato, animazione solo sotto `prefers-reduced-motion: no-preference`, token `--motion-breath` ed `--ease-in-out`.
- Stato: completato. **U2 approvata** dalla riverifica su `982c1c3` (PASS, vedi `tests/Integration/U2-REPORT.md`).
- Note per il prossimo: ambiguita' A1 aperta, da decidere con l'utente: il gruppo della barra e' "Accesso", l'occhiello delle schermate di Access e' "Autorizzazioni". La voce Verifica resta in Accesso per scelta dell'utente, anche se il design system la disegna in Sicurezza. Da rimuovere a mano: `tests/Integration/verify-v5.work/` e i profili Chrome nella scratchpad della sessione. Nessun push.

### [2026-10-20 09:40] - Claude (Collaudatore ad Hoc)
- Tipo: review
- Scope: `tests/Integration/`: `U3-REPORT.md`, `verify-u3.*` (fasi SRCH e OV, sonde X e X2, runner, harness, driver `verify-u3.all.sh`, browser `verify-u3.browser.mjs`, copia adattata `verify-u3.u1lib.adapted.php`, uscite e schermate)
- Cosa ho fatto: collaudo in nero di U3 (Ricerca comandi) sul commit `fdb37dc`, solo `rolewarden_test`, una suite alla volta, development e production.
  - **U3:** 156/165 ×2, 1 AMB. Mai fuori portata e completa (30 account × 41 query, ogni indirizzo aperto come l'utente), filtro sul server (overlay = pagina), identificatori e «chi può farlo» coerenti con `can()`/`explain()` e Verifica, azioni solo GET senza scritture, overlay da tastiera e ARIA, Cmd K, barra compressa, senza JS, lingue: PASS.
  - **Regressione:** U2 129/129, U1 220/226 (lib adattata: il contenitore del pulsante di ricerca non è un gruppo; i 6 FAIL sono D2), A2 15/15, V8b 116/116 (AMB LA1 nota), S1 Y 52/52, V5 177/177 (AMB T06 nota), V2 151/169 PASS.
- Stato: completato. **Esito FAIL; U3 non approvata.**
- Note per il prossimo:
  - **D1:** `GET /rolewarden/search?q=%FF%FE` (UTF-8 non valido) dà 500 in development e production (Laminas Escaper, MessageFormatter nel log).
  - **D2:** nelle barre Ink e Charcoal in modo chiaro l'etichetta del pulsante di ricerca usa il colore d'accento della pagina: contrasto 1:1-2,1:1 nei tre temi. Lo vede anche U1 (S-*-light-4).
  - **Ambiguità (all'utente, non decise):** A1 velo fisso `rgba(23,25,28,.45)` contro «45% `ink` scrim»; A2 «N users through M roles» conta i ruoli assegnati ai titolari (figli compresi), non quelli che concedono il permesso. Resta aperta A1 di U2.
  - Osservazione non di U3: revoche e disattivazioni scritte direttamente nel database valgono solo dopo `cache:clear`; dal pannello valgono subito.
  - DB uguale allo snapshot `f7f37c04…e21e64` dopo tutte le 22 esecuzioni, Mailpit vuoto, nessun processo residuo. Restano profili Chrome bloccati in `scratchpad/u3/`. Nessun commit.

### [2026-10-20 10:40] - Claude (Collaudatore ad Hoc)
- Tipo: review
- Scope: `tests/Integration/`: `U3-REPORT.md` (sezione di riverifica), uscite `verify-u3.*` su `fd25932`
- Cosa ho fatto: riverifica in nero di U3 sul commit `fd25932`, solo `rolewarden_test`, una suite alla volta.
  - **U3 SRCH+OV:** 165/165 in development e production, 1 AMB (velo). **D1 risolto** (H-1, K-1, K-2 PASS: nessun 5xx né log ERROR/CRITICAL con `%FF%FE`), **D2 risolto** (pulsante nelle barre Ink e Charcoal in chiaro ≥ 7,04:1 in tutti i temi).
  - **Regressione development:** U2 129/129, U1 226/226, A2 15/15, V8b 116/116 (AMB LA1 nota), S1 Y 52/52.
  - Nessuna suite di questa regressione si aspettava «Autorizzazioni»: nulla da adattare (lo cercano solo V7 E12b e la sua copia V8b, non eseguite qui).
- Stato: parziale. **Esito: nessun FAIL, ma riverifica incompleta; U3 non ancora approvata.**
- Note per il prossimo:
  - Claude Code ha fermato il driver per memoria di sistema insufficiente; non rilanciato per regola. Mancano: U2, U1, A2, V8b, S1 Y in production; V5 e V2 in entrambi gli ambienti. Comando in fondo a `U3-REPORT.md`.
  - Il ripristino finale di `s1y.development` (processo rimasto orfano) è fallito; le partenze successive si sono fermate sul controllo di DB non vuoto senza toccare nulla. Ripristinato a mano: hash `f7f37c04…e21e64` identico. Mailpit vuoto, nessun processo residuo, profili Chrome bloccati in `scratchpad/u3r/`. Nessun commit.
  - Ambiguità aperte, non decise: A1 velo fisso contro «45% `ink` scrim»; A2 conteggio «N users through M roles».

### [2026-10-20 11:20] - Claude (Collaudatore ad Hoc)
- Tipo: review
- Scope: `tests/Integration/`: `U3-REPORT.md` (riverifica aggiornata), uscite `verify-u3.*` su `fd25932`
- Cosa ho fatto: completata la regressione della riverifica U3 su `fd25932` (suite mancanti rilanciate una alla volta dopo `6cb1030`). Development: U3 165/165, U2 129/129, U1 226/226, A2 15/15, V8b 116/116, S1 Y 52/52, V5 177/177, V2 151/151. Production: U3 165/165, U2 129/129, U1 216/218, A2 15/15, V8b 116/116, S1 Y 52/52, V5 177/177, V2 169/169. AMB solo quelle note (velo, LA1, T06).
- Stato: completato salvo un controllo. **Esito: nessun difetto del prodotto, D1 e D2 risolti, nessuna regressione; U3 non ancora approvata formalmente.**
- Note per il prossimo:
  - **U1 production, 2 FAIL di misura:** S-console-ink-{light,dark}-0, perché il driver del browser non ha potuto aprire il file di profilo (`EBUSY … DevToolsActivePort`), quindi nessuna misura per Console Ink. Non è un difetto del prodotto: la stessa combinazione passa in development e in U3 production (LK-console-ink-light-5).
  - **Ripetizione di U1 production:** fermata di nuovo da Claude Code per memoria insufficiente. DB ripristinato e verificato (`f7f37c04…e21e64` identico), poi mi sono fermato.
  - **Per approvare:** ripetere solo `verify-u3.all.sh u1.production`, dopo aver rimosso `u3w-u1-production` se esiste. Con 226/226, U3 è approvata.
  - Mailpit vuoto, nessun processo residuo, nessun `.env` nello scratchpad. Nessun commit.
  - **Ambiguità aperte, non decise:** A1, velo fisso contro «45% `ink` scrim»; A2, conteggio «N users through M roles».

### [2026-10-20 11:25] - Claude (Collaudatore ad Hoc)
- Tipo: review
- Scope: `tests/Integration/`: `U3-REPORT.md` (esito finale della riverifica), uscite `verify-u3.*` di `u1.production` su `fd25932`
- Cosa ho fatto: ripetuta solo `verify-u3.all.sh u1.production` (`RW_V8_NEW=fd25932`): 226/226, Console Ink chiaro e scuro misurati e PASS; i 2 FAIL di misura (EBUSY) del giro precedente non si ripetono.
- Stato: completato. **Esito finale PASS; U3 approvata.** D1 e D2 risolti, regressione completa senza FAIL in development e production (U3 165/165, U2 129/129, U1 226/226, A2 15/15, V8b 116/116, S1 Y 52/52, V5 177/177, V2 151/151 e 169/169).
- Note per il prossimo:
  - Database identico allo snapshot `f7f37c04…e21e64`, Mailpit vuoto, nessun processo residuo, nessun `.env` nello scratchpad; restano profili Chrome bloccati in `scratchpad/u3r/`. Nessun commit.
  - Ambiguità aperte, all'utente, non decise: A1 velo fisso `rgba(23,25,28,.45)` contro «45% `ink` scrim»; A2 conteggio «N users through M roles» (ruoli assegnati ai titolari, non ruoli che concedono). AMB note LA1 (V8b) e T06 (V5) invariate.

### [2026-10-20 11:35] - Claude
- Tipo: feature
- Scope: 1.1 U3 Ricerca comandi (`fdb37dc`), correzioni D1-D2 (`fd25932`), file dei collaudi
- Cosa ho fatto: corretti D1 (`rw_query()` sostituisce i byte non UTF-8, niente più 500) e D2 (il pulsante di ricerca usa i colori della barra anche in Ink e Charcoal chiari). Decisa con l'utente l'ambiguità A1 di U2: l'occhiello italiano delle schermate di Accesso passa da «Autorizzazioni» ad «Accesso», come il gruppo della barra.
- Stato: completato. **U3 approvata** (riverifica PASS su `fd25932`, development e production).
- Note per il prossimo:
  - Ambiguità di U3 all'utente, non decise: A1 velo fisso contro «45% `ink` scrim» (proposta: velo sempre scuro, correggere il README); A2 conteggio «N users through M roles» (proposta: contare solo i ruoli che concedono il permesso).
  - V7 E12b e la copia in V8b cercano ancora «Autorizzazioni»: da adattare se si rilanciano.
  - Da cancellare a mano: `tests/Integration/verify-v5.work/` e le cartelle di profili Chrome nello scratchpad (`u3`, `u3r`).

### [2026-10-20 21:20] - Claude (Collaudatore ad Hoc)
- Tipo: review
- Scope: `tests/Integration/`: `verify-u3.phase-ov.php` (LK-scrim), `verify-u3.phase-srch.php` (ID-R, ID-D2), `U3-REPORT.md` (sezione A1-A2), uscite `verify-u3.*` su `6d65c48`
- Cosa ho fatto: con le ambiguità A1 e A2 di U3 decise dall'utente (README di CommandSearch, `6d65c48`) le ho trasformate in controlli veri.
  - **LK-scrim:** velo fisso `rgba(23,25,28,.45)` in chiaro e in scuro.
  - **ID-R:** M = ruoli non eliminati che concedono il permesso direttamente.
  - **Nuovo ID-D2:** K = utenti non eliminati con override negativo.
  - Ripetuta solo `verify-u3.all.sh u3.development u3.production` con `RW_V8_NEW=6d65c48`: 167/167 in development e production, 0 AMB.
- Stato: completato. **Esito PASS; U3 resta approvata.**
- Note per il prossimo:
  - Database identico allo snapshot `f7f37c04…e21e64` prima e dopo ogni esecuzione, Mailpit vuoto, nessun processo residuo, nessun `.env` nello scratchpad.
  - Restano profili Chrome bloccati in `scratchpad/u3r/` (`old-*` e `u3*-*`), da cancellare a mano.
  - Nessun commit.

### [2026-10-20 21:30] - Claude
- Tipo: decisione
- Scope: ambiguità A1-A2 di U3 (`6d65c48`), README di CommandSearch (originale su Claude versione 20, poi copia in `docs/`)
- Cosa ho fatto: su decisione dell'utente, il velo della ricerca resta scuro fisso `rgba(23, 25, 28, 0.45)` in chiaro e scuro (README corretto); in «N users through M roles» M conta solo i ruoli non eliminati che concedono il permesso direttamente.
- Stato: completato. Riverifica U3 167/167 in development e production, nessuna ambiguità aperta: **U3 approvata**.
- Note per il prossimo: da cancellare a mano `tests/Integration/verify-v5.work/` e le cartelle `u3`, `u3r` nello scratchpad. V7 E12b e la copia in V8b cercano ancora «Autorizzazioni».

### [2026-10-24 16:40] - Claude (Claude Code)
- Tipo: feature
- Scope: 1.1 U4 Dashboard: `src/Dashboard/Dashboard.php`, `src/Controllers/DashboardController.php`, `src/Views/dashboard/` (index e cinque blocchi), migrazione `2026-10-21-100001_AddDashboardPermissions`, `src/Settings/Sidebar.php` (voce Dashboard nel gruppo Panoramica), `src/Config/RouteRegistrar.php` (`/rolewarden`), lingue en/it e `RoleWardenData` (cinque `dashboard.*`, letti dal seeder), `resources/css/panel.css` e CSS compilato, `tests/Unit/Dashboard/DashboardTest.php`, `docs/SPEC.md` (decisioni U4 del 21/10), CHANGELOG, README, documentazione e layout demo per il redirect dopo l'accesso
- Cosa ho fatto: ripresa e chiusura della sessione del 21/10 rimasta senza voce e senza commit. Riletto il codice contro la spec U4: periodo di N giorni di calendario con precedente, cifre con variazione con segno, accessi per giorno (riusciti e falliti), mappa di calore con livello `ceil(4n/max)`, avviso di sicurezza (IP alla soglia in un giorno, oppure email bloccate adesso), utenti per ruolo (assegnazioni dirette, primi quattro piu' "altri"), ultime cinque modifiche ai permessi, tabella dei numeri sotto ogni grafico, redirect alla prima voce della barra senza nessun `dashboard.*`. Migrazione: seeder richiamato, concessione a ogni ruolo con `activity.view` diretto, rollback che cancella solo i cinque permessi. Controlli su copia del working tree con PHP 8.3.6: 84 test unitari OK (2847 asserzioni), php-cs-fixer pulito su `src/` e `tests/`, PHPStan pulito sui file della U4 (restano i 3 avvisi preesistenti in RolesController, UsersController e SignInThrottle, non toccati). Rimossi i file temporanei `_u4-snapshot.tar.gz` e `_vendor.tar.gz` usati per i controlli.
- Stato: completato, in attesa del collaudo indipendente (Collaudatore ad Hoc) su `rolewarden_test`
- Note per il prossimo: il collaudo va fatto dalla macchina con il database: cifre e grafici confrontati con query dirette sullo stesso periodo per 7, 30 e 90 giorni (brief 1.1, "Su U4"); aggiornamento da una 1.0.0 con la migrazione e rollback; redirect senza permessi. `tests/Integration/verify-v5.work/` non si e' lasciata cancellare (profili Chrome bloccati): resta da rimuovere a mano, non e' tracciata. Decisione dell'utente del 24/10 nella specifica su Claude (Variante 1): impersonazione e starter alla v1.5, Shield nel pacchetto gia' coperto dalla 1.0.0; da riesportare in `docs/SPEC.md` alla prossima riesportazione.

### [2026-10-24 18:15] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: collaudo in nero della tappa U4 (Dashboard) su `cc26ffb`; scritti solo `tests/Integration/verify-u4.*` e `tests/Integration/U4-REPORT.md`; database `rolewarden_test`, ripristinato e confrontato a ogni esecuzione (hash identico)
- Cosa ho fatto: fasi DASH (blocchi per permesso, redirect senza `dashboard.*`, cifre, grafici, mappa di calore, utenti per ruolo, ultime modifiche ricalcolati con query dirette per 7/30/90 giorni, avviso di sicurezza, colori, lingue, valori ostili, errori, fuso) e UPG (seed, aggiornamento da 1.0.0 diretto e via 8dc8a49, rollback) in development e production; regressione U1, U2, U3 SRCH
- Stato: completato. **Esito FAIL, U4 non approvata.** U4: 515/523 (DASH 238/238 dev, 239/239 prod; UPG 19/23 in ciascun ambiente). Regressione: U2 129/129, U1 226/226 adattata, U3 SRCH 40/41 (L-1 = adattamento per «Dashboard»)
- Difetti: **D1** la migrazione `AddDashboardPermissions` ridà ad `admin` i permessi di serie revocati dall'acquirente (`users.delete`, `activity.view` osservati) e il rollback non li toglie (UPG-A3, A4, B3, B5)
- Ambiguita' di specifica (non decise): **A1** mappa di calore in griglia HTML `role="img"`, non SVG; **A2** numeri degli utenti per ruolo in elenco visibile, non in `<details>`; **A3** un ruolo cancellato con `activity.view` riceve i `dashboard.*`; **A4** con piu' motivi di avviso (due IP/giorni, IP ed email bloccata) l'avviso nomina solo l'IP del giorno piu' recente
- Note per il prossimo: dettagli e riproduzione in `tests/Integration/U4-REPORT.md`; driver `verify-u4.all.sh`. Una riesecuzione adattata di U3 development e' stata interrotta dall'host per memoria (uscita `*.adapted-interrupted.*`, non valida; DB ripristinato a mano dallo snapshot). Docker: `rolewarden-db` ricreato con `DB_PORT=3317` (il `.env` del repository dice 3306). Nessun commit

### [2026-10-24 19:10] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: riverifica in nero della U4 (Dashboard) su `c998ac8` dopo D1. Scritti solo `tests/Integration/verify-u4.*` (aggiunti UPG-fresh-3/4 e UPG-A6/A7 a `verify-u4.phase-upg.php`, nuove uscite) e la sezione «Riverifica su c998ac8» di `U4-REPORT.md`. Database `rolewarden_test`, ripristinato e confrontato a ogni esecuzione (hash identico).
- Cosa ho fatto:
  - U4 UPG: 27/27 in development e in production. DASH: 238/238 in development, 239/239 in production.
  - Regressioni, una alla volta: U3 SRCH 41/41, U2 129/129, U1 226/226 adattata, in tutti e due gli ambienti.
- Stato: completato. **Esito PASS. D1 chiuso: U4 approvata quanto ai difetti.**
  - La migrazione aggiunge solo le concessioni dei cinque `dashboard.*`, sia dalla 1.0.0 sia da `8dc8a49`.
  - Il rollback riporta il database esattamente allo stato precedente, nei percorsi A e B.
  - Un'installazione nuova dà ad `admin` gli stessi permessi di serie della 1.0.0, più i cinque `dashboard.*`.
- Ambiguita' di specifica: **A1-A4 ancora aperte**, non toccate dal commit e non decise.
- Note per il prossimo:
  - Ad `admin`, come gia' nella 1.0.0, mancano `admin.access`, `admin.settings`, `beta.access`, `users.edit` e `users.manage-admins`. E' un'osservazione, non un difetto.
  - Da cancellare a mano i profili Chrome bloccati in `scratchpad/u4r-u2-development` e `scratchpad/old-u4r-u2-development`.
  - Nessun commit.

### [2026-10-25] - Claude (Claude Code)
- Tipo: decisione + fix
- Scope: ambiguita' A1-A4 di U4: `src/Dashboard/Dashboard.php`, `src/Views/dashboard/blocks/{security,roles,signins}.php`, migrazione `AddDashboardPermissions`, `resources/css/panel.css` e CSS compilato, `tests/Unit/Dashboard/DashboardTest.php`, `docs/SPEC.md`, `docs/design-system/components/Dashboard/README.md`, CHANGELOG
- Cosa ho fatto: su decisione dell'utente. A1: mappa di calore in SVG (rect con `<title>`, livelli `heat-0..4`). A2: i numeri degli utenti per ruolo in un `<details>`, a vista resta la barra con la legenda dei nomi. A3: la migrazione non concede `dashboard.*` ai ruoli cancellati. A4: l'avviso elenca tutti i motivi, una riga ciascuno (ogni IP alla soglia per giorno, il piu' recente per primo, poi tutte le email bloccate); l'azione apre `auth.failed` dal giorno piu' vecchio citato al piu' recente, oggi se c'e' un'email bloccata. `busiestAddress()` sostituita da `addresses()`. 84 test unitari OK, PHPStan pulito sui file toccati.
- Stato: completato, in attesa della riverifica del Collaudatore ad Hoc
- Note per il prossimo: SPEC e README del componente Dashboard aggiornati solo in `docs/`: gli originali su Claude (specifica e design system "RoleWarden") vanno allineati.

### [2026-10-25 01:20] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-u4.phase-dash.php` (A1 mappa di calore SVG, A2 numeri dei ruoli in `<details>`, A4 avviso con tutti i motivi), `verify-u4.phase-upg.php` (A3 ruolo cancellato escluso), uscite `verify-u4.*` su 29a5df6 e di sensibilita' su c998ac8, sezione "Seconda riverifica su 29a5df6" in `U4-REPORT.md`; questa voce e il lock
- Cosa ho fatto: seconda riverifica in nero di U4 su `29a5df6` dopo le decisioni dell'utente su A1-A4, stesse regole di lettura (in piu' solo il diff di `docs/` e `CHANGELOG.md`). Adattati e aggiunti i controlli A1-A4, rilanciati DASH e UPG in development e production e le regressioni U3, U2, U1 adattate, una alla volta. Controllo di sensibilita': su c998ac8 i controlli nuovi falliscono (UPG 25/29, DASH 235/256).
- Stato: completato. Esito **PASS, 1363/1363**: DASH 256/256 e 257/257, UPG 29/29 e 29/29, U3 41/41 e 41/41, U2 129/129 e 129/129, U1 226/226 e 226/226. Nessuna regressione su D1. **U4 approvata.** Difetti: nessuno. A1-A4 chiuse come decise.
- Note per il prossimo: nuova ambiguita' A5, non bloccante: con piu' email bloccate l'avviso le mette in una sola riga ("2 emails are locked ...: a, b"), mentre ogni IP ha la sua riga; SPEC e README non dicono se le email siano un solo motivo o una riga ciascuna. Non decisa. Database `rolewarden_test` identico allo snapshot `f7f37c04…e21e64` in ogni esecuzione, Mailpit vuoto, nessun processo residuo. Il primo `u2.development` si e' fermato all'avvio per il profilo Chrome bloccato in `scratchpad/u4r-u2-development`, rilanciato con un'altra cartella di lavoro; quel profilo resta da cancellare a mano. Nessun commit.

### [2026-10-25 11:20] - Claude (Claude Code)
- Tipo: feature
- Scope: U5 (personalizzazione della dashboard e blocchi dell'applicazione), commit `fa95c53`: `src/Dashboard/{Block,Layout,Dashboard}.php`, `DashboardController` (nuova `POST rolewarden/dashboard/layout`), `Config\RoleWarden::$dashboardBlocks`, view `dashboard/{index,customize}.php` e `dashboard/blocks/app.php`, `panel.js` (`rwDashboard`), CSS del pannello, lingue en/it, `docs/SPEC.md`, README del componente Dashboard, `documentation/{api,configuration}.html`, CHANGELOG, `tests/Unit/Dashboard/LayoutTest.php`
- Cosa ho fatto: decisioni dell'utente del 2026-10-25 scritte in SPEC: API come classe astratta `RoleWarden\Dashboard\Block` registrata in `$dashboardBlocks`; pannello "Personalizza" sulla dashboard (mostra/nascondi, su/giu', periodo; "Salva per me", "Torna al predefinito", "Salva come predefinito per tutti" con `settings.update`, registrato come `settings.updated`); avviso di sicurezza nascondibile ma sempre in cima; A5 chiusa, le email bloccate restano una riga. Settings `RoleWarden.dashboardLayout` globale e `user:{id}`. 89 test unitari OK, PHPStan e php-cs-fixer puliti sui file toccati.
- Stato: completato, in attesa del collaudo del Collaudatore ad Hoc
- Note per il prossimo: il rifiuto di `scope=global` senza `settings.update` segue il filtro `can:` del modulo (redirect con errore), non un 403. Il blocco d'esempio della demo va nel repo `rolewarden-demo` dopo il collaudo. Gli originali su Claude (specifica e design system) vanno allineati. Docker Desktop era spento durante la sessione: nessuna prova su database prima del collaudo.

### [2026-10-25 11:45] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: collaudo in nero della U5 (personalizzazione e blocchi) su `09b9159`. Ho scritto solo `tests/Integration/verify-u5.*` e `tests/Integration/U5-REPORT.md`. Database `rolewarden_test`, ripristinato e confrontato a ogni esecuzione (hash `f7f37c04…e21e64` identico).
- Cosa ho fatto:
  - Fase CUST in development e production. I blocchi dell'applicazione sono registrati solo nella copia dell'app di prova (migrazione dei permessi come da api.html, `app/Config/RoleWarden.php`, due blocchi validi e nove non validi), poi rimossi.
  - Controlli: scelte per utente, predefinito globale e `settings.updated`, POST globale forgiata, "Torna al predefinito", `?period=`, avviso in cima, salvataggio solo sui blocchi visibili, valori ostili, CSRF, form senza JS, su/giu' e fuoco in Chrome headless, lingue, A5, schema contro `29a5df6`.
  - Regressione: U4 DASH e UPG.
- Stato: completato con regressione parziale. **Esito FAIL, U5 non approvata.**
  - CUST: 119/124 in development e 119/124 in production.
  - Regressione in development: U4 DASH 258/258, UPG 29/29.
- Difetti:
  - **D1** la view di un blocco dell'applicazione riceve anche i dati del modulo e degli altri blocchi, oltre a `data()`, `$period` e `$userId` (APP-isol).
  - **D2** una POST di layout con array annidati (`order[a][b]=…`) da' 500, «Array to string conversion» (HOS, LOG-5xx, LOG-app).
  - **D3** con su/giu', quando una riga arriva all'ultimo posto il pulsante si disabilita e il fuoco torna a `BODY` (JS-edge).
  - Riproduzioni in `U5-REPORT.md`.
- Ambiguita' di specifica (non decise):
  - **A1** `?period=` non valido con un periodo salvato apre 30 giorni, non il salvato;
  - **A2** con tutti i blocchi nascosti la dashboard resta vuota, salvo il pannello;
  - **A3** non e' definita la posizione dei blocchi che chi salva il globale non vede (osservato: l'ordine relativo resta).
- Note per il prossimo:
  - La regressione e' stata interrotta dall'host per memoria insufficiente. U3 development non e' valida (spark `rc=-1073741502`, snapshot ripristinato a mano con hash identico).
  - U2 e U1 development e le regressioni in production non sono state eseguite: ogni passo si e' fermato prima di toccare il database.
  - Da rilanciare uno alla volta con `verify-u5.all.sh`, solo su richiesta.
  - Nessun commit.

### [2026-10-25 12:50] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: riverifica in nero della U5 su `89971ed` dopo D1-D3. Ho scritto solo `tests/Integration/verify-u5.*` (in `verify-u5.phase-cust.php` il nuovo controllo JS-edge-up, piu' le nuove uscite) e la sezione «Riverifica su 89971ed» di `U5-REPORT.md`. Database `rolewarden_test`, ripristinato e confrontato a ogni esecuzione (hash `f7f37c04…e21e64` identico).
- Cosa ho fatto: CUST in development e production, poi la regressione una suite alla volta (U4 DASH, U4 UPG, U3, U2, U1; development e poi production per ciascuna), aspettando ogni volta che i processi fossero chiusi. Memoria libera tra 2,8 e 3,2 GB, nessuna interruzione.
- Stato: completato. **Esito PASS, 1616/1616. D1, D2, D3 chiusi; U5 approvata quanto ai difetti.**
  - CUST 125/125 e 125/125
  - DASH 258/258 e 259/259
  - UPG 29/29 e 29/29
  - U3 41/41 e 41/41
  - U2 129/129 e 129/129
  - U1 226/226 e 226/226
- Ambiguita' di specifica: **A1-A3 ancora aperte**, osservate invariate e non decise:
  - A1: un `?period=` non valido con un periodo salvato apre 30 giorni;
  - A2: con tutti i blocchi nascosti resta solo il pannello;
  - A3: la posizione dei blocchi che chi salva il globale non vede non e' definita.
  Nessuna ambiguita' nuova.
- Note per il prossimo: nessun processo residuo, scratchpad pulito. Nessun commit.

### [2026-10-25 12:45] - Claude (Claude Code)
- Tipo: fix
- Scope: `src/Controllers/DashboardController.php`, `src/Views/dashboard/index.php`, `resources/css/panel.css` e `src/Assets/css/panel.css`, `src/Language/{en,it}/RoleWarden.php`, `docs/SPEC.md`
- Cosa ho fatto: ambiguita' U5 A1-A3 decise dall'utente con le scelte raccomandate. A1: un `?period=` non offerto vale il periodo salvato. A2: con tutti i blocchi nascosti la pagina mostra un messaggio (`rw-dash-empty`, stringa `panel.dashboard.customize.empty`) che rimanda a Personalizza. A3: comportamento attuale confermato (i blocchi che chi salva il globale non vede tengono posizione relativa e stato), scritto in SPEC.
- Stato: completato, in attesa della riverifica del Collaudatore ad Hoc su A1-A2 piu' CUST.
- Note per il prossimo: 89 test unitari e PHPStan verdi. Originali su Claude (specifica) da allineare a cura dell'utente. Lock rilasciato per il collaudo.

### [2026-10-25 13:40] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: riverifica in nero della U5 su `cf007ae`, dopo le decisioni dell'utente su A1-A3 (SPEC U5, *Risoluzione*). Ho scritto solo `tests/Integration/verify-u5.phase-cust.php` (controlli A1, A2, A3 adattati e nuovi), le uscite `verify-u5.*` e la sezione «Riverifica su cf007ae (A1-A3)» di `U5-REPORT.md`. Database `rolewarden_test`, ripristinato e confrontato a ogni esecuzione (hash `f7f37c04…e21e64` identico).
- Cosa ho fatto:
  - A1: un `?period=` non offerto vale il periodo salvato, oppure quello globale, oppure 30.
  - A2: con tutti i blocchi nascosti compare il messaggio che rimanda a Personalizza, in en e in it, e manca quando almeno un blocco e' visibile.
  - A3: nel globale, i blocchi che chi salva non vede tengono ordine relativo e stato, compreso un blocco nascosto.
  - CUST in development e production, poi U4 DASH in development e production, una suite alla volta.
- Stato: completato. **Esito PASS, 801/801**: CUST 142/142 e 142/142, DASH 258/258 e 259/259. **U5 approvata.** Difetti: nessuno. A1-A3 chiuse come decise.
- Note per il prossimo:
  - Nuova ambiguita' **A4**, non bloccante e non decisa. Dopo il salvataggio globale di g l'ordine relativo dei blocchi che g non vede resta, ma i blocchi di g finiscono subito dopo `security`, e `roles` passa da prima a dopo di loro. La SPEC non dice se «posizione relativa» valga anche rispetto ai blocchi di chi salva.
  - Nessun processo residuo. Nessun commit.

### [2026-10-25 13:10] - Claude (Claude Code)
- Tipo: fix
- Scope: `src/Dashboard/Layout.php` (nuovo `Layout::reorder()`), `src/Controllers/DashboardController.php`, `tests/Unit/Dashboard/LayoutTest.php`, `docs/SPEC.md`
- Cosa ho fatto: ambiguita' A4 decisa dall'utente con la scelta raccomandata. Salvando (per me o globale), i blocchi che chi salva non vede restano nei loro posti; i suoi si riordinano solo tra i posti che occupavano. Lock preso e rilasciato in questa sessione breve.
- Stato: completato, in attesa della riverifica del Collaudatore ad Hoc (CUST e DASH).
- Note per il prossimo: 90 test unitari e PHPStan verdi. Blocco d'esempio della demo: l'utente ha scelto "solo in locale", senza push del modulo e senza toccare il `composer.lock` committato della demo.

### [2026-10-25 14:30] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: riverifica in nero della U5 su `2fb290d`, dopo la decisione dell'utente su A4 (SPEC U5, *Risoluzione*). Ho scritto solo `tests/Integration/verify-u5.phase-cust.php` (9 controlli A4 nuovi e LANG-it adattato), le uscite `verify-u5.*` e la sezione «Riverifica su 2fb290d (A4)» di `U5-REPORT.md`. Database `rolewarden_test`, ripristinato e confrontato a ogni esecuzione (hash `f7f37c04…e21e64` identico).
- Cosa ho fatto:
  - La regola A4: salvando, i blocchi che chi salva non vede restano nei loro posti e nel loro stato, e i suoi si riordinano solo tra i posti che occupavano.
  - L'ho verificata confrontando la riga di Settings prima e dopo ogni salvataggio, letta con query dirette, con l'atteso calcolato nella fase. Casi coperti: il globale salvato da g (tre casi, compreso un blocco nascosto tra quelli di g) e "Salva per me" di v4, partendo da un globale con Stock e signins in mezzo.
  - CUST in development e production, poi U4 DASH in development e production, una suite alla volta.
- Stato: completato. **Esito PASS, 819/819**: CUST 151/151 e 151/151, DASH 258/258 e 259/259. **U5 approvata.** A4 chiusa come decisa. Difetti: nessuno. Ambiguita' nuove: nessuna.
- Note per il prossimo:
  - Osservazione non bloccante: un super admin che salva un ordine con l'avviso non in testa lo trova registrato in testa, coerente con l'avviso fisso.
  - Nessun processo residuo. Nessun commit.

### [2026-10-25 13:30] - Claude (Claude Code)
- Tipo: feature
- Scope: `demo/src/Dashboard/DocumentsBlock.php`, `demo/src/Config/Registrar.php`, `demo/src/Views/dashboard/documents.php`, `demo/src/Language/{en,it}/Demo.php`, `demo/README.md`, `documentation/api.html`, `CHANGELOG.md` (commit 0c136e6, fatto mentre il collaudatore teneva il lock su scope non sovrapposto)
- Cosa ho fatto: blocco d'esempio della demo "Demo documents" (chiave `demo-documents`, permesso `documents.view`): documenti per stato e scritti nel periodo; registrato con un Registrar CI4 (auto-discovery), senza righe nell'app; prima di `demo:install` mostra un avviso invece di interrogare la tabella.
- Stato: completato, in attesa del collaudo del blocco demo.
- Note per il prossimo: smoke test di resa en/it passato; query e auto-discovery da collaudare in un'app reale.

### [2026-10-25 15:10] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: collaudo in nero del blocco d'esempio della demo (U5) su `0c136e6`. Ho scritto solo `tests/Integration/verify-u5.phase-demo.php` (nuova), `verify-u5.phase-cust.php` (adattamento `SET-nodemo`), `verify-u5.all.sh` (passo `demo`), le uscite `verify-u5.*` e la sezione «Blocco della demo su 0c136e6» di `U5-REPORT.md`. Database `rolewarden_test`, ripristinato e confrontato a ogni esecuzione (hash `f7f37c04…e21e64` identico).
- Cosa ho fatto:
  - Fase DEMO in development e production, sull'app di prova collegata come dice il README, senza registrare il blocco a mano.
  - Controlli: prima di `demo:install`; chi vede il blocco; numeri per stato e nel periodo per 7/30/90 giorni, prima e dopo aver creato e approvato un documento dalla demo; Personalizza; lingue en/it; escape; dopo `demo:uninstall`; demo installata senza la sua tabella.
  - Poi CUST in development come regressione.
- Stato: completato. **Esito FAIL.**
  - DEMO 50/52 in development e in production.
  - CUST 152/152 adattata (138/151 non adattata, tutti i FAIL dovuti al blocco della demo negli elenchi esatti).
- Difetti:
  - **D1** con la demo segnata come installata (`writable/rolewarden/demo-installed`) ma senza la tabella `demo_documents`, `/rolewarden` da' 500 a chi vede il blocco, e nel log c'e' `Table … demo_documents doesn't exist`. Succede in development e in production (ROB-1, ROB-2).
- Ambiguita' di specifica (non decise):
  - **A1** cosa fa il modulo quando `data()` o la view di un blocco valido lancia un'eccezione: la SPEC copre solo le classi non valide;
  - **A2** prima di `demo:install` e dopo `demo:uninstall` il super admin vede ancora "Demo documents" con l'invito a installare, finche' la demo resta collegata.
- Note per il prossimo:
  - Osservazione: uno stato sconosciuto scritto direttamente in tabella compare come chiave grezza `Demo.statuses.*`, escapata.
  - `../rolewarden-app-test` non e' stata toccata. Nessun processo residuo. Nessun commit.

### [2026-10-25 14:40] - Claude (Claude Code)
- Tipo: fix
- Scope: `demo/src/Dashboard/DocumentsBlock.php` (b2c23a1), `src/Controllers/DashboardController.php` (nuovo `body()`), `src/Views/dashboard/blocks/app.php` (ora riceve `body`), `src/Views/dashboard/index.php`, `src/Language/{en,it}/RoleWarden.php`, `docs/SPEC.md`, `documentation/api.html`, `demo/README.md`
- Cosa ho fatto: collaudo del blocco demo. D1 corretto nel blocco (controlla la tabella, non il file d'installazione; stati sconosciuti scartati). A1 e A2 decise dall'utente con le scelte raccomandate: A1, il modulo isola un blocco dell'applicazione il cui `data()` o la cui view lanciano (errore nel log, nota al posto del corpo, buffer chiusi, resto della dashboard aperto); A2, il super admin vede il blocco con l'invito a `demo:install` finche' la demo e' collegata, scritto nel README.
- Stato: completato, in attesa della riverifica del Collaudatore ad Hoc.
- Note per il prossimo: 90 test unitari, PHPStan e smoke test di isolamento verdi. Lock rilasciato per il collaudo.

### [2026-10-25 15:40] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: riverifica in nero del blocco della demo (U5) su `db68a26`: D1 corretto in `b2c23a1`, A1 e A2 decise. Ho scritto solo `tests/Integration/verify-u5.phase-demo.php` (controlli A2 PRE-A2/UNI-A2 e la nuova sezione THROW per A1), le uscite `verify-u5.*` e la sezione «Riverifica su db68a26 (blocco demo)» di `U5-REPORT.md`. Database `rolewarden_test`, ripristinato e confrontato a ogni esecuzione (hash `f7f37c04…e21e64` identico).
- Cosa ho fatto:
  - DEMO in development e production, con D1 (demo installata senza la sua tabella), A2 e i controlli del giro precedente.
  - A1: tre blocchi nella copia dell'app (uno che lancia in `data()`, uno che lancia nella view dopo aver scritto output, uno valido dopo di loro), poi rimossi.
  - Regressione: CUST in development e production, DASH in development, una suite alla volta.
- Stato: completato. **Esito PASS, 692/692**: DEMO 65/65 e 65/65, CUST 152/152 e 152/152, DASH 258/258. **D1 chiuso, A1 e A2 chiuse come decise, blocco della demo approvato.** Difetti: nessuno. Ambiguita' nuove: nessuna.
- Note per il prossimo: il blocco che lancia mostra titolo e messaggio in en e it, scrive un ERROR per blocco nel log, l'output a meta' della view non arriva nella pagina e il markup resta bilanciato. Nessun processo residuo. Nessun commit.

### [2026-10-25 16:40] - Claude (Claude Code)
- Tipo: feature
- Scope: `resources/css/panel.css` e compilato, `src/Assets/js/panel.js`, `src/Views/partials/sidebar.php` (`rw-side-pill`), `src/Views/dashboard/blocks/figures.php` (`data-rw-count`), `docs/design-system/README.md` (Motion riscritta), `docs/design-system/components/Toast/README.md`, `CHANGELOG.md`
- Cosa ho fatto: movimento in tutto il pannello ("/impeccable animate overdrive", direzione "Overdrive pieno" scelta dall'utente, che cambia la regola Motion del design system). View Transitions tra pagine (barra e top bar ferme, contenuto che passa, evidenziazione della voce attiva che scorre con un FLIP tra documenti via sessionStorage); dialog e ricerca che crescono dal pulsante (`rwMorph`); righe a cascata; dashboard che si disegna (conteggio cifre, grafico a tendina, barre, mappa di calore a onda, quote e avviso); segni della matrice che si disegnano; Personalizza con FLIP; toast con barra del tempo e FLIP; riflesso sui pulsanti primari (`@property`); pressione 97%; titoli di sezione legati allo scroll. Tutto spento con `prefers-reduced-motion`. Verificato a vista con Chrome headless via CDP su una pagina di prova con CSS e JS veri (fotogrammi a tempi fissi): corretti in corso l'evidenziazione che copriva il testo, il contenuto che si sdoppiava nel morph dei dialog e le quote che si separavano.
- Stato: completato, in attesa del Collaudatore ad Hoc.
- Note per il prossimo: l'originale del design system su Claude va allineato dall'utente (sezione Motion e Toast). Lock rilasciato per il collaudo.

### [2026-10-25 18:30] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: collaudo in nero del movimento del pannello su `b38e350`. Ho scritto solo `tests/Integration/verify-motion.*` (harness, suite, driver Chrome, fasi `motion`, `style` adattata e `x` sonda, uscite, fotogrammi) e `MOTION-REPORT.md`. Database `rolewarden_test`, ripristinato e confrontato a ogni esecuzione (hash `f7f37c04…e21e64` identico, 19 su 19).
- Cosa ho fatto:
  - Fase MOTION in development e production:
    - errori in console nei 3 temi per le 3 barre;
    - movimento ridotto, con un registratore di animazioni calibrato;
    - cifre in en e it;
    - dialog col mouse e con la tastiera;
    - ricerca comandi;
    - matrice e override, con controllo del database;
    - Personalizza;
    - toast (5 s, pausa, errore, ordine);
    - pagine senza JavaScript;
    - navigazione, rail e fotogrammi.
  - Regressione in development: U5 CUST, U4 DASH, U3 SRCH, U1 NAV/RAIL/STYLE/ESC.
- Stato: completato. **Esito FAIL**:
  - MOTION 123/131 in development e 120/128 in production;
  - CUST 151/152, con il FAIL dovuto a D1;
  - DASH 258/258, SRCH 41/41;
  - U1 196/196 con STYLE adattata alla nuova `.rw-side-pill` (154/196 senza).
- Difetti:
  - **D1** il passaggio tra pagine non avviene mai: `pagereveal` senza view transition, e ogni clic sulla barra lascia `Uncaught (in promise) InvalidStateError: Transition was aborted … ViewTransition opt-in disabled`. Le mie pagine di calibrazione la fanno nello stesso Chrome. È lo stesso errore che fa fallire U5 CUST JS-console.
  - **D2** l'evidenziazione che scorre copre il testo delle voci, e anche quello della voce d'arrivo. Si vede nei fotogrammi a velocità reale e rallentati, in Paper, Ink e Charcoal.
  - **D3** le cifre scrivono valori negativi all'inizio del conteggio (per esempio `-1,309`), in en e it, in tutti e due gli ambienti.
  - **D4** con `prefers-reduced-motion` il `form.rw-dash-panel` ha ancora una transizione di `transform` di 320 ms.
  - **D5** l'evidenziazione sta circa 0,8 s sulla voce nuova, poi torna sulla vecchia e scorre. È misurato con screenshot CDP, da confermare a occhio.
- Ambiguita' di specifica (non decise):
  - **A1** con il movimento ridotto resta la pressione al 97% (transizione di `transform` di 120 ms su pulsanti, summary e celle). Va deciso se è «movement».
- Note per il prossimo:
  - Il toast di avviso non è raggiungibile via HTTP, quindi non è testato.
  - Restano nello scratchpad profili Chrome `mw-*` che il sandbox non lascia cancellare (EPERM), senza `.env`.
  - Nessun processo residuo. Nessun commit.

### [2026-10-25 17:55] - Claude Code
- Tipo: fix
- Scope: `resources/css/panel.css`, `src/Assets/css/panel.css`, `src/Assets/js/panel.js`, `src/Helpers/rolewarden_helper.php`, `src/Views/layouts/panel.php`, `docs/design-system/README.md`
- Cosa ho fatto: corretti i difetti D1-D5 del collaudo del movimento (af6dab7).
  - D1: l'opt-in alle View Transitions sta in uno `<style>` nella testa della pagina, tramite `rw_stylesheets()`. Letto da panel.css, Chrome lo vedeva troppo tardi mentre panel.js era in attesa.
  - D2: l'evidenziazione sta sotto tutte le voci e le due etichette cambiano colore con lei.
  - D3: il conteggio parte dal tempo del primo fotogramma, con le cifre raggruppate come il testo del server.
  - D4: con il movimento ridotto Personalizza e tooltip si limitano alla dissolvenza.
  - D5: panel.js blocca il primo render, quindi l'evidenziazione parte dalla voce lasciata.
  - A1 decisa dall'utente: la pressione al 97% resta anche con il movimento ridotto (a790b3a, design system).
- Stato: completato, riverifica del Collaudatore ad Hoc lanciata su a790b3a
- Note per il prossimo: l'originale del design system su Claude va allineato (Motion, Toast, A1).

### [2026-10-25 20:25] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: riverifica in nero del movimento su a790b3a e su 933154b. Ho scritto solo `tests/Integration/verify-motion.*` (fase motion aggiornata, uscite `-rv1`…`-rv4`, fotogrammi) e la sezione «Riverifica su 933154b» di `MOTION-REPORT.md`. Database solo `rolewarden_test`.
- Cosa ho fatto:
  - Fase MOTION in development:
    - rv1 e rv2 su a790b3a;
    - rv3 su 933154b: 138/139, con l'unico FAIL dovuto al mio strumento, poi corretto.
  - Strumento:
    - A1 come decisa;
    - raggruppamento delle cifre per D3;
    - D5 dal registro `requestAnimationFrame` della pagina, con tolleranza di metà voce;
    - D2 misurato come contrasto di ogni etichetta sui fotogrammi veri, al posto della sonda rossa, che non distingueva la velatura.
- Stato: **parziale, nessuna approvazione** (esito INCOMPLETO). Due giri (rv2, rv4) interrotti da Claude Code per memoria bassa; non li ho rilanciati da solo. Non sono state eseguite MOTION in production e la regressione (U5 CUST, U4 DASH, U3 SRCH, U1).
- Esiti per difetto:
  - D1, D3, D4, D5: corretti;
  - A1: chiusa come decisa;
  - D2: ancora presente su a790b3a, corretto su 933154b secondo rv3, in attesa della conferma con lo strumento definitivo.
- Ambiguita' di specifica: nessuna nuova. Soglia 3:1 per «illeggibile»: interpretazione mia, scritta nel report.
- Note per il prossimo:
  - dopo le interruzioni ho ripristinato a mano `rolewarden_test` dagli snapshot di rv2 e rv4: hash `f7f37c04…e21e64` identico, Mailpit vuoto;
  - nessun `.env` e nessun processo residuo; restano profili Chrome `mw-motion-development-rv1…rv4` nello scratchpad (EPERM);
  - per chiudere: `RW_MOTION_RUN=-rv5`, prima `motion.development`, poi `motion.production`, poi la regressione, uno alla volta e con memoria libera;
  - nessun commit. Lock rilasciato.

### [2026-10-25 20:50] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: riverifica finale in nero del movimento su 933154b (rv5). Ho scritto solo:
  - `tests/Integration/verify-motion.*`: driver e fase, cioe' D2 con la geometria letta prima e dopo lo screenshot, piu' le uscite `-rv5` e i fotogrammi;
  - la sezione «Riverifica finale su 933154b (rv5)» di `MOTION-REPORT.md`.
  Database solo `rolewarden_test`.
- Cosa ho fatto:
  - Hash verificato all'inizio: `f7f37c04…e21e64`.
  - MOTION development: **136/139**. I 3 FAIL NAV-d2 (paper, ink, charcoal) sono falsi positivi dello strumento: la geometria era letta dopo lo screenshot, quando l'evidenziazione si era gia' spostata o la pagina era cambiata. A occhio tutte le etichette sono leggibili; Ink a velocita' reale passa (7,9:1). Ho corretto lo strumento, ma la correzione non e' ancora stata eseguita.
  - D5: scarto della partenza **0 px** in Paper, Ink, Charcoal e Ink a velocita' reale, sempre monotono verso Settings.
  - D1, D3, D4 e A1: PASS.
  - MOTION production: interrotta da Claude Code per memoria dopo 6 PASS e 0 FAIL. Non l'ho rilanciata.
  - Regressione non eseguita.
- Stato: **parziale, nessuna approvazione** (esito INCOMPLETO, nessun difetto del prodotto trovato).
- Ambiguita' di specifica: nessuna nuova. Soglia 3:1 per «illeggibile»: interpretazione mia, da confermare.
- Osservazione non decisa: durante il cambio di pagina (fotogrammi 02-03, rallentati 10 volte) la pagina compare circa 5 px piu' in alto. Probabilmente e' l'istantanea della view transition; da valutare.
- Note per il prossimo:
  - dopo l'interruzione ho fermato i processi orfani e ripristinato a mano dallo snapshot di production-rv5: hash identico, Mailpit vuoto;
  - ho cancellato il `.env` e la cartella di lavoro, tranne i profili Chrome (EPERM);
  - per chiudere, uno alla volta e con piu' memoria: `motion.development` (conferma di D2), `motion.production`, `cust.development`, `dash.development`, `u3.development`, `u1.development`;
  - nessun commit. Lock rilasciato.

### [2026-10-25 23:40] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: riverifica in nero del movimento su 933154b (rv6). Ho scritto solo le uscite `-rv6` di `tests/Integration/verify-motion.*` (console, fotogrammi, `environment.txt`, `progress.txt`) e la sezione «Riverifica su 933154b (rv6)» di `MOTION-REPORT.md`. Database solo `rolewarden_test`.
- Cosa ho fatto:
  - Hash verificato all'inizio: `f7f37c04…e21e64`.
  - MOTION development: **135/139**. I 4 FAIL sono NAV-d2 (paper, ink, ink-realtime, charcoal) per copertura insufficiente, non per illeggibilita': nessuna etichetta sotto 3:1 nei fotogrammi giudicati (minimi 5,39, 4,22, 4,03:1), ma lo strumento corretto giudica solo 7-9 fotogrammi rallentati su 25, e a velocita' reale nessuno con un'etichetta sotto l'evidenziazione. A occhio tutte le etichette sono leggibili.
  - D5 0 px in tutti e quattro i casi; D1, D3, D4 e A1: PASS.
  - MOTION production: interrotta da Claude Code per memoria dopo 94 PASS e 0 FAIL, prima di D2/D5. Non l'ho rilanciata. Regressione non eseguita.
- Stato: **parziale, nessuna approvazione** (esito INCOMPLETO, nessun difetto del prodotto trovato).
- Ambiguita' di specifica: nessuna nuova. Soglia 3:1 per «illeggibile»: interpretazione mia, da confermare.
- Note per il prossimo:
  - dopo l'interruzione ho fermato i processi orfani (python, 2 php, node), ripristinato a mano dallo snapshot di production-rv6: hash identico, Mailpit vuoto; `.env` cancellato, cartelle di lavoro svuotate tranne i profili Chrome (EPERM);
  - D2 va confermato con uno strumento che misuri i fotogrammi in movimento senza i falsi positivi di rv5, oppure va deciso se basta il controllo a occhio;
  - restano `motion.production`, `cust.development`, `dash.development`, `u3.development`, `u1.development`, un passo per sessione;
  - nessun commit. Lock rilasciato.

### [2026-10-26 00:30] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: passo `motion.production` del movimento su 933154b (rv7), in nero. Scritto solo in `tests/Integration/` (uscite `-rv7`, `verify-motion.phase-motion.php`, sezione «Riverifica a passi su 933154b (rv7)» di `MOTION-REPORT.md`). Database solo `rolewarden_test`.
- Cosa ho fatto:
  - Strumento: NAV-d2 corretto come deciso il 2026-10-26 (copertura come INFO, FAIL solo con un'etichetta giudicata sotto 3:1).
  - Hash `f7f37c04…e21e64` verificato prima e dopo.
  - `motion.production`: **128/128 PASS**, 0 FAIL, 0 AMB, completo. NAV-d2/d5 non fanno parte di production (lo strumento li esegue solo in development).
- Stato: **passo PASS**; movimento non ancora approvato (restano `motion.development`, `cust.development`, `dash.development`, `u3.development`, `u1.development`).
- Ambiguita' di specifica: nessuna nuova.
- Note per il prossimo: nessun processo residuo, `.env` cancellato, restano i profili `chrome-mo-*` (EPERM) in `work/mw-motion-production-rv7`. Nessun commit. Lock rilasciato.

### [2026-10-26 18:40] - Claude (chat commerciale, sessione cloud su origin/main)
- Tipo: docs
- Scope: `docs/codecanyon/inventario.md`, `docs/codecanyon/scheda-prodotto.md`, `docs/codecanyon/screenshot.md`; nessun file in `src/`
- Cosa ho fatto: inventario verificato sul codice della 1.0.0 (commit 6313215), scheda prodotto CodeCanyon in HTML semplice (nome, tagline, descrizione, feature laterali, FAQ, changelog, metadati, prezzo), piano screenshot e immagine di anteprima 590x300.
- Stato: completato
- Note per il prossimo: lavorato sul repo GitHub, non sul repo locale (computer non raggiungibile): le tappe U1-U4 della 1.1 non sono nei testi. Voci [DA VERIFICARE] elencate in fondo a `inventario.md` (PHP 8.5, DB diversi da MySQL, browser minimi, prima immagine 1.0 vs 1.1, testo licenza Envato). La memoria di progetto parlava di JWT/2FA/OAuth/webhook: sono AuthConnect, non Rolewarden, e non compaiono in scheda. Lock: In lavorazione nessuno.

### [2026-10-26 19:05] - Claude
- Tipo: setup
- Scope: merge di `origin/main` (80d7b99) in `main`, commit `e9933dc`; `_AI-LOG.md`; `tests/Integration/verify-motion.environment.txt`; database solo `rolewarden_test`
- Cosa ho fatto: risolto il conflitto in `_AI-LOG.md` tenendo le voci di entrambi i lati. Il passo `motion.development` rv7 su 933154b si era fermato alle 00:31 dopo SET-1 ed ERR-console, senza report e con il lock ancora preso; la causa non è registrata (Docker trovato spento in serata). `rolewarden_test` aveva ancora le 17 tabelle della run: ripristinato dal suo `snapshot.sql` (hash `f7f37c04…e21e64`) con `verify-v4.snapshot.php restore`, hash riverificato identico, Mailpit vuoto, nessun processo php residuo. Committate le uscite parziali `-rv7` del passo.
- Stato: completato. Il passo `motion.development` resta **da rifare**: le uscite rv7 sono parziali e non valgono come esito.
- Note per il prossimo: il movimento non è ancora approvato (restano `motion.development`, `cust.development`, `dash.development`, `u3.development`, `u1.development`). `tests/Integration/verify-v5.work/` (profili Chrome, ~40 MB, non tracciato) è ancora da cancellare. Nessun push. Lock rilasciato.

### [2026-10-26 19:55] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: passo `motion.development` del movimento su 933154b (rv8), in nero. Scritto solo in `tests/Integration/` (uscite `-rv8`: console, output, server log, fotogrammi; `environment.txt`, `progress.txt`; sezione «Riverifica a passi su 933154b (rv8)» di `MOTION-REPORT.md`). Strumento non modificato. Database solo `rolewarden_test`.
- Cosa ho fatto:
  - Prima di partire: hash `f7f37c04…e21e64` verificato, Mailpit vuoto, Docker attivo, nessun processo residuo, memoria libera circa 2,4 GB.
  - `motion.development`: **139/139 PASS**, 0 FAIL, 0 AMB, passo completo (exit 0, 19:27-19:52).
  - NAV-d2 con la sola regola dei 3:1: PASS in paper, ink, ink a velocita' reale e charcoal; nessuna etichetta giudicata sotto 3:1 (minimi sotto l'evidenziazione 5,39, 4,24, 4,03:1); copertura sotto soglia in tutti e quattro, come INFO.
  - NAV-d5: PASS in tutti e quattro i casi.
- Stato: **passo PASS**. Movimento non ancora approvato: restano `cust.development`, `dash.development`, `u3.development`, `u1.development`.
- Difetti: nessuno.
- Ambiguita' di specifica: nessuna nuova.
- Note per il prossimo: hash identico prima e dopo (ripristino del runner), Mailpit vuoto, nessun processo residuo, `.env` cancellato; restano i profili `chrome-mo-*` (EPERM) in `work/mw-motion-development-rv8`. Nessun commit. Lock rilasciato.

### [2026-10-26 21:23] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: passo di regressione `cust.development` (U5 CUST) del movimento su 933154b (rv8), in nero. Scritto solo in `tests/Integration/`:
  - uscite `-rv8` (console e output di `cust` e della sonda `cvt`), `environment.txt`, `progress.txt`;
  - la sonda esplorativa `verify-motion.phase-cvt.php`;
  - la sezione «Regressione a passi su 933154b (rv8): `cust.development`» di `MOTION-REPORT.md`.
  Database solo `rolewarden_test`.
- Cosa ho fatto:
  - Prima di partire: hash `f7f37c04…e21e64` verificato, Mailpit vuoto, nessun processo residuo, circa 2,7 GB liberi.
  - `cust.development`: **151/152**, 1 FAIL (JS-console), 0 AMB, passo completo.
  - Il FAIL: una volta `InvalidStateError: Transition was aborted … ViewTransition opt-in disabled` (su b38e350 erano due). La sonda CVT, job per job, lo attribuisce al **form di login**: `v1@u5.test` atterra su `/index.php`, home dell'app fuori dal pannello. Personalizza e Save non aggiungono errori.
  - Calibrazione in Chrome 155 headless con due pagine statiche senza script: da una pagina con opt-in a una senza, Chrome stampa lo stesso errore; da opt-in a opt-in, niente. Il messaggio quindi e' del browser all'uscita dal pannello.
- Stato: **passo FAIL formale (151/152), nessun difetto attribuito al modulo; l'esito dipende da A-CUST-1**. Movimento non ancora approvato: restano `dash.development`, `u3.development`, `u1.development`.
- Difetti: nessuno.
- Ambiguita' di specifica (non decisa): **A-CUST-1**, uscita dal pannello verso una pagina senza opt-in, che lascia l'errore di Chrome in console. Le strade:
  - si accetta: JS-console lo tratta come VT nel passo MOTION, e il passo e' PASS;
  - oppure il modulo non deve chiedere la transizione verso pagine fuori dal pannello: allora e' un difetto.
  Il design system non tratta il caso.
- Note per il prossimo:
  - hash identico prima e dopo entrambe le esecuzioni (ripristino del runner), Mailpit vuoto;
  - nessun processo residuo, `.env` cancellati, cartelle di lavoro e calibrazione rimosse;
  - nessun profilo EPERM in questo passo.
  Nessun commit. Lock rilasciato.

### [2026-10-26 21:28] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: passo di regressione `dash.development` (U4 DASH) del movimento su 933154b (rv8), in nero. Scritto solo in `tests/Integration/`: uscite `-rv8` (`verify-motion.console.dash.development-rv8.txt`, `verify-motion.s1.dash.933154b.development-rv8.*`), `environment.txt`, `progress.txt` e la sezione «Regressione a passi su 933154b (rv8): `dash.development`» di `MOTION-REPORT.md`. Database solo `rolewarden_test`.
- Cosa ho fatto:
  - Prima di partire: hash `f7f37c04…e21e64` verificato, Mailpit vuoto, nessun processo residuo, circa 3,3 GB liberi.
  - `dash.development`: **PASS, 256/256**, 0 FAIL, 0 AMB, passo completo (exit 0). Strumento invariato.
  - 256 invece dei 258 di b38e350: i controlli `N*-neg-*` sono uno per variazione negativa in pagina e dipendono dai dati generati rispetto alla data (qui 2, allora 4). Tutti gli altri identificativi coincidono.
- Stato: **passo PASS**. Movimento non ancora approvato: restano `u3.development`, `u1.development`; `cust.development` attende A-CUST-1.
- Difetti: nessuno.
- Ambiguita' di specifica: nessuna nuova (resta aperta A-CUST-1).
- Note per il prossimo: hash identico prima e dopo (ripristino del runner), Mailpit vuoto, nessun processo residuo, `.env` cancellato, cartella di lavoro rimossa, nessun profilo EPERM. Nessun commit. Lock rilasciato.

### [2026-10-26 21:45] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: regressione 1.1 motion, passo `u3.development` su 933154b (rv8); scritti solo `tests/Integration/verify-motion.console.u3.development-rv8.txt`, `tests/Integration/verify-motion.s1.u3.933154b.development-rv8.*`, righe in `verify-motion.progress.txt` e `verify-motion.environment.txt`, sezione in `tests/Integration/MOTION-REPORT.md`, questa voce
- Cosa ho fatto: collaudo in nero del passo U3 SRCH in development con lo strumento invariato (`RW_V8_NEW=933154b RW_MOTION_RUN=-rv8 bash verify-motion.all.sh u3.development`, 21:29:57-21:43:13, exit 0). **PASS, 41/41**, 0 FAIL, 0 AMB, passo completo; stessi 41 identificativi ed esiti del giro su b38e350
- Stato: completato. Approvazione del movimento: non ancora, resta `u1.development` (una sessione a parte) e A-CUST-1 aperta su `cust.development`
- Difetti: nessuno
- Ambiguità di specifica: nessuna nuova; resta aperta A-CUST-1 (non decisa)
- Ambiente: `rolewarden_test` hash `f7f37c04…e21e64` prima e dopo, identico (ripristinato dal runner); Mailpit vuoto prima e dopo; nessun processo residuo; `.env` cancellato e cartella di lavoro rimossa, nessun profilo EPERM; memoria libera alla partenza circa 3,4 GB. Lock preso e rilasciato. Nessun commit

### [2026-10-26 21:50] - Collaudatore ad Hoc (Claude)
- Tipo: review
- Scope: `tests/Integration/verify-motion.phase-cust.php` (nuovo), `tests/Integration/verify-motion.console.cust.development-rv9.txt`, `verify-motion.s1.cust.933154b.development-rv9.output.txt`, `verify-motion.s1.cust.933154b.development-rv9.server-CUST.log` (ignorato da git), `verify-motion.progress.txt`, `verify-motion.environment.txt`, `tests/Integration/MOTION-REPORT.md` (sezione rv9 di `cust.development`)
- Cosa ho fatto:
  - Riverifica in nero del passo di regressione `cust.development` su 933154b (rv9), dopo la decisione dell'utente su A-CUST-1.
  - Decisione (2026-10-26): A-CUST-1 è accettata. Il messaggio di Chrome `InvalidStateError: Transition was aborted because of invalid state. ViewTransition opt-in disabled` compare quando si esce dal pannello verso una pagina senza opt-in, per esempio la home dell'app dopo il login, e non è un difetto del modulo.
  - Modifica allo strumento: nuova copia MOTION `verify-motion.phase-cust.php`. `verify-u5.phase-cust.php` resta invariato e il loader del harness sceglie la copia per prima. JS-console ignora solo quel messaggio, per uguaglianza esatta, e lo conta in un INFO. Ogni altro errore JavaScript resta un FAIL.
  - Esito: **PASS, 152/152**, 0 FAIL, 0 AMB, passo completo. JS-console PASS con un solo messaggio ignorato. Gli altri controlli hanno gli stessi id ed esiti di rv8.
- Stato: completato
- Note per il prossimo:
  - Difetti: nessuno.
  - A-CUST-1 è chiusa come decisa dall'utente. Nessuna nuova ambiguità.
  - Resta il passo di regressione `u1.development`.
  - Ambiente: `rolewarden_test` hash `f7f37c04…e21e64` prima e dopo, identico (ripristinato dal runner e ricontrollato a mano). Mailpit vuoto prima e dopo; nessun processo residuo; `.env` cancellati e cartella di lavoro rimossa, nessun profilo EPERM; memoria libera alla partenza circa 3,3 GB.
  - Lock preso e rilasciato. Nessun commit.

### [2026-10-26 21:59] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: regressione 1.1 motion, passo `u1.development` su 933154b (rv8), in nero. Scritti solo `tests/Integration/verify-motion.console.u1.development-rv8.txt`, `verify-motion.s1.u1.933154b.development-rv8.*`, `verify-motion.u1.style-*-rv8.png`, righe in `verify-motion.progress.txt` e `verify-motion.environment.txt`, la sezione in `MOTION-REPORT.md` e questa voce. Database solo `rolewarden_test`.
- Cosa ho fatto: `RW_V8_NEW=933154b RW_MOTION_RUN=-rv8 bash verify-motion.all.sh u1.development` (21:52:14-21:57:27, exit 0), strumento invariato. **PASS, 196/196**, 0 FAIL, 0 AMB, passo completo. Le 196 righe di esito sono identiche a quelle del giro su b38e350 (r5). U1 non ha un controllo sulla console: il messaggio di A-CUST-1 non compare e la regola non è servita.
- Gestione uscite: gli screenshot di STYLE, scritti dallo strumento senza suffisso, avevano sovrascritto quelli di b38e350. I nuovi sono ora `verify-motion.u1.style-*-rv8.png` (18), gli originali ripristinati da git.
- Stato: **passo PASS. Tutti i passi su 933154b sono PASS** (motion.production rv7, motion.development rv8, dash/u3/u1.development rv8, cust.development rv9): non resta nessun passo di regressione; l'approvazione del movimento spetta a chi lancia.
- Difetti: nessuno.
- Ambiguità di specifica: nessuna nuova; A-CUST-1 chiusa (decisa dall'utente).
- Ambiente: hash `f7f37c04…e21e64` prima e dopo, identico (runner e controllo a mano); Mailpit vuoto prima e dopo; nessun processo residuo; `.env` cancellato, cartella di lavoro rimossa, nessun profilo EPERM; memoria libera alla partenza circa 3 GB. Lock preso e rilasciato. Nessun commit.

### [2026-10-26 23:05] - Claude
- Tipo: deploy
- Scope: repo `../rolewarden-demo`, branch `staging` a `2d692b0` (`composer.lock` col modulo a `4be1a8d`); VPS staging.rolewarden.com. Nessun file del modulo.
- Cosa ho fatto: con il via dell'utente, ho portato lo staging dalla 1.0.0 (`089bd3e`) al `main` del modulo con la 1.1 collaudata (`4be1a8d`, tutti i passi del movimento PASS su 933154b). Prima ho controllato i punti di "Upgrading" del CHANGELOG sulla demo: il redirect dopo il login resta `demo` per scelta della demo, non ci sono override di view né estensioni di `Resolver`. Commit e push di `staging`, poi `ops/deploy.sh staging` via SSH (`rolewarden-vps`). Applicate le migrazioni nuove `SidebarTodayOnUpdate` e `AddDashboardPermissions`, reset completato. Verifiche: modulo installato `4be1a8d`, `X-Robots-Tag` noindex e robots.txt invariati, manutenzione spenta. Login di admin@example.com riuscito; dashboard, utenti, ruoli, permessi, Check a permission, ricerca, attività, aspetto, impostazioni e la pagina dei documenti rispondono 200 senza errori; nessun errore nel log dopo il deploy.
- Stato: completato. Demo pubblica (`main` del repo demo) ferma alla 1.0.0 (`9f9d0bc`).
- Note per il prossimo: la HEAD sulla home risponde 404 anche sulla demo 1.0, mentre la GET risponde 200: è un comportamento già presente, non dipende da questo deploy. Il fast-forward di `main` e il deploy della demo si fanno solo su richiesta dell'utente. Lock rilasciato.

### [2026-10-26 23:59] - Claude
- Tipo: deploy
- Scope: repo `../rolewarden-demo`, branch `main` portato a `2d692b0` per fast-forward da `staging`; VPS demo.rolewarden.com. Nessun file del modulo.
- Cosa ho fatto: su richiesta dell'utente ho promosso la demo pubblica dalla 1.0.0 (`9f9d0bc`) alla 1.1 (modulo `4be1a8d`), già verificata sullo staging. `git merge --ff-only staging` su `main`, push, poi `ops/deploy.sh demo` via SSH (`rolewarden-vps`). Applicate le migrazioni `SidebarTodayOnUpdate` e `AddDashboardPermissions`, reset completato. Verifiche: checkout `2d692b0`, modulo installato `4be1a8d`, home e robots.txt 200, `X-Robots-Tag` noindex invariato. Login di admin@example.com riuscito; dashboard, utenti, ruoli, permessi, Check a permission, attività, aspetto, impostazioni e /demo rispondono 200 senza errori. Nel log del 26 solo due `BadRequestException` delle 15:53 (URI con `*`), di prima del deploy.
- Stato: completato. Staging e demo pubblica allineati a `2d692b0`.
- Note per il prossimo: lock rilasciato.

### [2026-10-27 21:43] - Claude
- Tipo: review
- Scope: `docs/codecanyon/audit.md` (nuovo), `.regista.json` (nuovo), `.gitattributes` (export-ignore di `.regista.json`)
- Cosa ho fatto: audit contro la checklist CodeCanyon (passo 1 della roadmap del Regista) su `main`. 90 test unitari OK su PHP 8.3.11, `composer audit` pulito, licenze di terzi coerenti con l'app zip 1.0.0, nessun CDN, nessun residuo di debug, CSRF e query parametrizzate ok, zip modulo pulito.
- Stato: completato
- Note per il prossimo: da correggere: lock non allineato a composer.json (`composer update --lock`), 3 errori PHPStan in `src` (RolesController:173, UsersController:50, SignInThrottle:54), `composer analyse` fallisce perche' analizza `tests/Integration`; la 1.1 non e' passata su PHP 8.4/8.5. Decisione dell'utente: release 1.1.0 (composer dice 1.0.0, CHANGELOG Unreleased). `tests/Integration/verify-v5.work/` non tracciata, non toccata. Lock rilasciato.

### [2026-10-28 20:55] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: review
- Scope: tappa R1, cancello di pubblicazione della 1.1.0 su `7e3730a` (ripresa della sessione interrotta il 2026-10-27 alle 23:29). Scritti solo `tests/Integration/verify-r1.*`, `tests/Integration/verify-r1.docker/*`, `tests/Integration/R1-REPORT.md` e questa voce. Database solo `rolewarden_test`.
- Cosa ho fatto:
  - Rimesso in ordine l'ambiente lasciato dall'interruzione: `rolewarden_test` non era vuoto ed è stato ripristinato dallo snapshot di `m474p85` (hash di riferimento); container `r1-web` rimosso dopo averne salvato il log.
  - Completati gli scenari mancanti e rieseguiti quelli con FAIL. Risultati: v83, v84 e v85 85/85; v8xprod 67/67; sub 62/62; alias 30/30; x2 43/43; x0 19/19; zprod e zprod83 21/21; m474p83 46/46; m474p85 53/53; m475p83 53/53; m475p84 e m475p85 46/46; pacchetti 31/31; zdev 20/21.
  - I tre comportamenti dopo `4be1a8d` (protezione dei ruoli, lista utenti per ruolo anche col filtro vuoto, `rw-signin` con le soglie delle Impostazioni) sono PASS ovunque.
- Natura dei FAIL del 27:
  - m474p83: difetto dello strumento (indirizzo del proprietario in `module-app.sh`).
  - T01 "set" su v83, v84 e v85: difetto dello strumento. "set" è settembre abbreviato sull'asse della dashboard, e il filtro delle date non lo riconosceva.
  - x2: ambiente. Il gateway della rete Docker veniva restituito vuoto; nella riesecuzione senza modifiche è PASS.
  - zdev Z01: atteso per la decisione "Esiti di S2" della SPEC (in development la pagina di debug di CodeIgniter può mostrare l'errore del database). Il conteggio INFO dà 66 risposte su 66 sulla pagina di debug di development, 0 altrove.
- Regressione U1-U5 e motion su PHP 8.5 + CI 4.7.5: **non eseguita**.
  - Corretti due difetti dello strumento in `verify-r1.v7lib.php`: `--entrypoint php`, e il container `r1-fwd` per raggiungere database e Mailpit.
  - L'app servita dal bind mount di Windows risponde in 2-8 s per richiesta e Chrome va in timeout; `motion.development` è stato fermato a 10 minuti. È un limite dello strumento, non un esito sul modulo.
- Stato: **punti 1-4 PASS, punto 5 non eseguito; non approvabile così com'è.** Decide chi lancia se accettare la copertura PHP 8.5 data dalla matrice HTTP oppure far rifare la regressione con l'app copiata dentro il container o con un PHP 8.5 nativo. Dettagli in `tests/Integration/R1-REPORT.md`.
- Difetti del modulo: nessuno.
- Ambiguità di specifica: nessuna nuova. Già nota dall'audit: `composer.json` dichiara ancora `1.0.0` e il CHANGELOG non ha una voce 1.1.0.
- Ambiente:
  - `rolewarden_test`: hash `f7f37c04…e21e64` prima e dopo ogni scenario e a fine collaudo.
  - Mailpit vuoto. Container `r1-*` rimossi, rete `r1-net` rimossa (le immagini `r1-col-php:8.3/8.4/8.5` restano).
  - Worktree `r1/wt` rimosso e `git worktree prune` eseguito; `build/*-1.0.0.zip` invariati.
  - Cartella r1 della scratch cancellata tranne un profilo Chrome bloccato (EPERM, file del sandbox di un altro SID; nessun `.env`, nessuna credenziale).
  - Nessun commit. Sezione del lock non toccata.

### [2026-10-28 21:00] - Claude
- Tipo: review
- Scope: `tests/Integration/` (output R1), `_AI-LOG.md`
- Cosa ho fatto: ho fatto ripartire il collaudo R1, che si era interrotto il 27/10, e ne ho letto il report. I punti 1-4 sono PASS su 7e3730a, nessun difetto del modulo. Il punto 5 (regressione U1-U5 e motion su PHP 8.5 con CI 4.7.5) non è stato eseguito per la lentezza del bind mount Docker su Windows.
- Stato: completato
- Note per il prossimo: decisione dell'utente del 2026-10-28: la copertura attuale basta per 8.5 + 4.7.5. Vale come copertura la matrice HTTP (v85, v85prod, sub, x2, m475p85) più la regressione 1.1 già PASS su PHP 8.3 (MOTION-REPORT). R1 è quindi approvata. Resta la preparazione del rilascio 1.1.0 (versione in composer.json, sezione 1.1.0 nel CHANGELOG). Lock rilasciato.

### [2026-10-29 21:30] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: collaudo
- Scope: `tests/Integration/` (`verify-shot.*`, `SHOT-REPORT.md`, output), `_AI-LOG.md`
- Cosa ho fatto: ho ripreso e chiuso il collaudo SHOT di `782fb64` (padre `603a94c`), che si era interrotto il 28/10 durante u1a.
  - Ripresa dell'ambiente: Docker era spento e l'ho avviato. `rolewarden_test` non era vuoto (u1a non aveva fatto il ripristino) e l'ho ripristinato dallo snapshot fino all'hash di riferimento.
  - Ho eseguito u1a r2 (196/196), u3 r2 (41/41) e motion r2, r3, r4.
  - Ho rieseguito shot.b come r3 e r4: le correzioni di V-7 e K-3 erano state salvate dopo il run r2 e non erano mai state eseguite.
- Esito: **PASS con riserva; non approvabile senza decisione di chi lancia.** Nessun difetto del modulo.
  - Altri step validi: shot.parent 14/14; shot.a 16/16; dash 256/256; cust 152/152; u2 129/129; u1b 103/103; x 2/2.
  - shot.b r4 103/110: 5 FAIL di V-7, che è un'ambiguità, e 2 FAIL dovuti all'ambiente (MX-F11 e A11Y-5, PASS in r2 il 28).
  - motion: 129, 133 e 133 su 139; sull'unione dei tre run, 137/137 PASS.
- Ambiente degradato il 29/10: Windows esaurisce i buffer dei socket (`net::ERR_NO_BUFFER_SPACE` in Chrome, WSAENOBUFS nel log dell'app).
  - Tutti i FAIL di motion e di shot.b r3/r4, V-7 escluso, nascono da una risorsa non caricata (`panel.js`, `alpine.min.js`, `panel.css`, font).
  - Lo prova `verify-shot.phase-motion.php`: copia identica con una sola riga INFO per gli errori di rete; nessun verdetto cambiato.
  - Decide chi lancia: accettare l'unione dei run, oppure far ripetere motion e shot.b dopo un riavvio di Windows. Il riavvio libera anche i tre socket orfani in LISTENING su 8071 con PID 0.
- Difetti del modulo: nessuno.
- Ambiguità di specifica (non decise):
  - Username numerico uguale all'id di un altro utente nella verifica di un permesso: il modulo osservato fa vincere l'id, la specifica non lo dice.
  - V-7: il percorso di "Saved in" in Appearance esce di 3 px (en) e di 11 px (it) dal margine destro della page head, ed è visibile a occhio. La definizione di fatto chiede solo sezioni allineate e niente a capo, entrambi PASS.
- Correzioni dello strumento: elencate con il motivo in `tests/Integration/SHOT-REPORT.md`.
- Ambiente a fine collaudo:
  - `rolewarden_test`: hash `f7f37c04…e21e64` prima e dopo ogni run e a fine collaudo.
  - Mailpit vuoto.
  - Worktree `shot/wt` e `shot/wt-parent` rimossi e `git worktree prune` eseguito.
  - Nessun processo del collaudo attivo. Container `rolewarden-*` lasciati accesi.
  - Restano nella scratch del 28 solo profili Chrome non cancellabili (EPERM): nessun `.env`, nessuna credenziale.
  - Nessun commit. Sezione del lock non toccata.

### [2026-10-30 07:30] - Claude
- Tipo: review
- Scope: `_AI-LOG.md`, esito del collaudo SHOT
- Cosa ho fatto: ho letto il report SHOT e riportato all'utente le decisioni aperte.
- Stato: completato
- Note per il prossimo: decisioni dell'utente del 2026-10-30:
  - I FAIL da `ERR_NO_BUFFER_SPACE` sono dovuti all'ambiente: vale l'unione dei run di motion (137/137) e shot.b r2 per MX-F11 e A11Y-5.
  - V-7 va corretto (il percorso "Saved in" non deve uscire dalla page head), con una riverifica dopo.
  - Username numerico uguale all'id di un altro utente nella verifica di un permesso: vince l'id. Lo documenta la SPEC.
  - SHOT è approvato, a condizione che la riverifica di V-7 sia PASS.

### [2026-10-30 08:20] - Claude (Collaudatore ad Hoc)
- Tipo: review
- Scope: `tests/Integration/` (`verify-v7.shotfix.*`, `verify-v7.*.png`, sezione in testa a `V7-REPORT.md`), app di prova copiata nella scratch, `rolewarden_test`
- Cosa ho fatto: riverifica in nero di SHOT V-7 sul fix `f38debd` (padre `885b018`).
  - Matrice V-7: 3 stati del tema (nessun file, salvato in writable, bloccato da `app/Config/RoleWarden/theme.json`) × en/it × 1440/1600 × chiaro/scuro, tolleranza 0,5 px su dlRight.
  - Regressione di Appearance: asserzioni di shot.b, console, salvataggio e download del tema.
  - Dashboard e dettaglio ruolo.
- Stato: completato
- Esito: **PASS**, 103/108 nel run r2.
  - V-7, V-7w e V-7t: 72/72. Il percorso ora finisce esattamente su dlRight; sul padre sporgeva di 3-26 px, di più nel caso bloccato.
  - Nessun difetto del modulo.
  - I 5 FAIL sono V-5/V-6 di SHOT come scritti: il percorso ora va a capo su 2 righe dentro la colonna dei fatti, come permette il prompt.
- Approvazione: SHOT è approvabile secondo la condizione dell'utente del 30/10. Resta da confermare che V-5/V-6 sono superati.
- Ambiguità (non decise): il percorso va sempre a capo, anche a 1600 px dove sembra esserci spazio; V-5/V-6 superati o no.
- Note per il prossimo:
  - Hash di `rolewarden_test` prima e dopo: `f7f37c04ce251be86330196bed3e209bfeaff8fde5b8be79fd293aa09de21e64`.
  - Worktree rimossi.
  - Nessun `ERR_NO_BUFFER_SPACE`.
  - `V7-REPORT.md` e `verify-v7.*` erano già usati dalla tappa V7 Confezione: ho aggiunto una sezione in testa senza sovrascrivere nessun file.
  - Nessun commit.
- Decisione dell'utente del 2026-10-30 sull'ambiguità V-5/V-6: il percorso di "Saved in" resta su due righe, a capo dopo la `/`. V-5/V-6 nella forma "una riga sola" sono superati. SHOT è approvato.

### [2026-10-30 17:30] - Claude
- Tipo: docs
- Scope: `docs/codecanyon/screenshots/`, app di prova locale (database `rolewarden_shots`)
- Fatto: gli 8 screenshot del piano `docs/codecanyon/screenshot.md`, a 1440x900, in inglese e in production, salvati in `docs/codecanyon/screenshots/`. Per la 3 e la 7 c'è anche la pagina intera, così il ritaglio si fa in Claude Design. L'utente ha approvato la 3, la 6 e la 7 così come sono.
- Dati: database separato `rolewarden_shots`, mai quello di sviluppo. Contiene installazione e `demo:install`, la super admin Maya Lindqvist, 10 utenti importati da CSV (due disattivati, uno senza ruolo), gli override su author@example.com, modifiche a ruoli e impostazioni, e 30 giorni di accessi inseriti con date all'indietro. Il database resta per eventuali nuovi scatti.
- Script: `shoot.mjs` (Chrome headless via CDP) e `appearance.js`, copiati accanto agli screenshot. La cartella `docs/` è export-ignore, quindi lo script non finisce nel pacchetto. Resta aperta la decisione se spostarlo in `bin/`.
- Ambiente: il `.env` dell'app di prova è ripristinato (`rolewarden`, development), la cache è svuotata e il server è fermo.
- Prossimo: immagine di anteprima 590x300 e tavole con didascalia in Claude Design; prep del rilascio 1.1.0.

### [2026-10-30 22:00] - Claude
- Tipo: docs
- Scope: `docs/codecanyon/scheda-prodotto.md`, canvas Claude Design "RoleWarden CodeCanyon" (fuori repo)
- Fatto: canvas con anteprima 590x300, miniatura 80x80 e 8 tavole con didascalia ed evidenziatori, sul design system RoleWarden. Nella scheda prodotto sono chiusi tutti i [DA VERIFICARE]:
  - licenza riscritta sui testi Envato ufficiali;
  - data del changelog fissata al rilascio, insieme al CHANGELOG;
  - categoria PHP Scripts > Miscellaneous;
  - database dichiarato "tested on MariaDB 11.8" (MySQL 8 mai provato);
  - browser minimi presi da Tailwind v4: Chrome/Edge 111+, Firefox 128+, Safari 16.4+.

### [2026-10-30 22:50] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: collaudo
- Scope: tappa MY8 (compatibilità MySQL 8) su `22bfc01`. Scritti solo `tests/Integration/verify-my8.*`, `tests/Integration/MY8-REPORT.md` e questa voce.
- Cosa ho fatto: collaudo in nero su container temporanei `mysql:8.4` e `mysql:8.0` (porta 3318, configurazione di serie dell'immagine: `ONLY_FULL_GROUP_BY` e strict attivi, `utf8mb4_0900_ai_ci`, utente con `caching_sha2_password`). Ho usato una copia di `../rolewarden-app-test` collegata a un worktree del commit. Verificato:
  - installazione a mano (tre lotti, seeder, `demo:install`) e installer da browser;
  - rollback del lotto di RoleWarden;
  - pannello in uso, verificato con query: dashboard, utenti, import CSV, ruoli e matrice, override e precedenza, Check a permission, ricerca, activity, impostazioni, sessioni, appearance, filtro `can:` ed helper;
  - integrità: charset, chiavi esterne e cascade, testo non ASCII;
  - production a database fermo;
  - confronto su MariaDB.
- Esito: **FAIL**, un difetto del modulo specifico di MySQL.
  - MySQL 8.4.13: 89/91, nel run r2. Il run r1 aveva 2 FAIL in più per un difetto dello strumento, poi corretto.
  - MySQL 8.0.39: 89/91.
  - MariaDB 11.8.9 (confronto): 18/18.
  - Tutto il resto è PASS. Nessun errore `ONLY_FULL_GROUP_BY` o di collation.
- Difetto D1: `/rolewarden/activity?from=2026-13-45` (o `to=2026-02-30`) risponde 500 su MySQL 8. Su MariaDB risponde 200.
  - Nel log: `Incorrect DATETIME value: '2026-13-45 00:00:00'` (DatabaseException, mysqli_sql_exception).
  - In production non mostra SQL a schermo.
- Stato: **non approvabile così com'è.** Dopo la correzione di D1 serve la riverifica di X02b e Z01 su 8.4 e 8.0 (`bash verify-my8.run.sh 84|80`, con `MY8_WORK` = cartella con la copia dell'app). Il resto della frase "MySQL or MariaDB with InnoDB" regge.
- Ambiguità di specifica (non decise):
  1. Nessun limite di lunghezza per slug, nome e descrizione dei ruoli e per lo username: valori di 300+ caratteri sono accettati e salvati, uguale su MariaDB.
  2. Username con accenti o emoji accettati (regole di Shield).
  3. Utente senza `dashboard.*` ma con il permesso di un blocco dell'app: vede la dashboard con quel blocco. La SPEC U4 dice che va rimandato alla prima voce della barra.
- Ambiente:
  - container `rolewarden-my8-*` e i loro volumi rimossi (restano le immagini mysql:8.4/8.0);
  - worktree rimosso e `git worktree prune` eseguito;
  - `../rolewarden-app-test` mai modificata: hash di `.env`, `composer.json`, `composer.lock`, symlink e `writable/rolewarden` identici;
  - copia dell'app cancellata;
  - MariaDB `rolewarden_test`: hash `f7f37c04…e21e64` prima e dopo, ripristino esatto;
  - Mailpit non toccato;
  - nessuna credenziale nei file;
  - nessun commit, lock non toccato.

### [2026-10-30 23:00] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: collaudo
- Scope: riverifica MY8 su `ee4f9d9` (correzione D1). Scritti solo:
  - `tests/Integration/verify-my8.phase-ix.php`: X02c e X02d, altre date impossibili e bisestili valide;
  - `tests/Integration/verify-my8.run.sh`: `MY8_LABEL`;
  - `verify-my8.84-r2.*`;
  - la sezione "Riverifica su ee4f9d9" in `MY8-REPORT.md`;
  - questa voce.
- Esito: **NON CONCLUSO per ambiente.** Nessun PASS o FAIL su D1.
  - Su MySQL 8.4.13 il lanciatore è stato fermato da Claude Code per memoria di sistema quasi esaurita. La suite è
    arrivata fino alla fase I: A, RB, B, P e I tutti PASS tranne P16, P17 e P36, passi da browser sotto pressione di
    memoria, da rieseguire. Poi "server did not start".
  - Le fasi X e Z (X02b, X02c, X02d, Z01) non sono state eseguite.
  - MySQL 8.0 non avviato.
- Stato di approvazione: **non approvabile, verifica da ripetere** a memoria libera:
  `MY8_LABEL=84-r2 bash verify-my8.run.sh 84`, poi `80`.
- Ambiguità di specifica: nessuna nuova.
- Ambiente:
  - container 8.4 risulta distrutto alle 22:56, senza volumi rimasti;
  - worktree rimosso e prune eseguito;
  - copia dell'app cancellata;
  - hash di `../rolewarden-app-test` identico prima e dopo;
  - MariaDB non toccato;
  - nessun commit, lock non toccato.

### [2026-10-31 10:35] - Collaudatore ad Hoc (Claude, subagente)
- Tipo: collaudo
- Scope: riverifica MY8 r3 su `ee4f9d9` (correzione D1). Scritti solo `tests/Integration/verify-my8.84-r3.*`, `tests/Integration/verify-my8.80-r2.*`, la sezione "Riverifica r3 su ee4f9d9" in testa a `MY8-REPORT.md` e questa voce. Strumento non modificato.
- Esito: **PASS**, suite completa `A,RB,B,P,I,X,Z`.
  - MySQL 8.4.13: 93/93.
  - MySQL 8.0.39: 93/93.
  - D1 corretto: X02b, X02c, X02d e Z01 PASS su entrambe. Con le date impossibili la risposta è 200, senza SQL a schermo né nel log, e il filtro è ignorato. Le date bisestili valide sono applicate.
  - P16, P17 e P36 PASS su entrambe: i FAIL di r2 erano ambiente.
- Stato di approvazione: **approvabile.** La frase "MySQL or MariaDB with InnoDB" regge.
- Ambiguità di specifica: restano le tre del collaudo originale. Un'osservazione nuova, non decisa: con una data impossibile il filtro è ignorato, ma il campo mostra ancora il valore scritto (`2026-13-45`).
- Ambiente:
  - Docker Desktop era spento e l'ho avviato io. Al riavvio ha rimesso su i container con restart policy (`rolewarden-db`, `rolewarden-mail`, `rolewarden-adminer`, `qrart-mysql`), lasciati attivi.
  - Run uno alla volta, ciascuno con almeno 1,8 GB disponibili alla partenza.
  - Container `rolewarden-my8-*` e i loro volumi rimossi.
  - Worktree rimosso e prune eseguito, copia dell'app cancellata.
  - Nessun processo php o Chrome del collaudo ancora attivo.
  - Hash di `../rolewarden-app-test` identico prima e dopo.
  - MariaDB `rolewarden_test`: hash del dump identico prima e dopo. `rolewarden` non toccato.
  - Nessuna credenziale nei file, nessun commit, lock non toccato.

### [2026-10-31 11:00] - Claude
- Tipo: review
- Scope: `_AI-LOG.md`, `docs/codecanyon/scheda-prodotto.md`, esito della riverifica MY8 r3
- Fatto: ho letto il report della riverifica r3 su `ee4f9d9`: PASS, 93/93 su MySQL 8.4.13 e su 8.0.39, D1 corretto.
  MY8 è approvato. La scheda prodotto ora dichiara "tested on MariaDB 11.8, MySQL 8.0 and MySQL 8.4". Lock rilasciato.
- Da decidere da parte dell'utente (ambiguità di specifica, non decise): lunghezza massima di slug, nomi e username;
  username non ASCII; dashboard senza `dashboard.*` (SPEC U4); il campo del filtro Activity che, con una data impossibile,
  mostra ancora il valore scritto.
- Altro: in `.claude/brand-voice-guidelines.md` ci sono le linee guida di voce del brand, non committate.
  `tests/Integration/verify-v5.work/` contiene solo profili Chrome rimasti dal 3/10: da cancellare.

### [2026-10-31 12:00] - Claude
- Tipo: docs
- Scope: `docs/codecanyon/scheda-prodotto.md`
- Fatto: passo "Screenshot e testo della scheda prodotto" chiuso. Fabio ha approvato il canvas Claude Design (anteprima,
  miniatura, 8 tavole), il titolo "RoleWarden - CodeIgniter 4 Shield Roles, Permissions & User Management Panel" e i tag (19:
  aggiunti user roles and permissions, authentication, login e secure; tolti tailwind, alpinejs e csv import). Compilati i link della
  demo e della documentazione, oltre alle credenziali pubbliche della demo. Resta `[RELEASE_DATE]`.
- Prossimo: prep del rilascio 1.1.0 (versione in `composer.json`, CHANGELOG, data nella scheda, documentazione online alla 1.1.0).

### [2026-10-31 16:20] - Claude
- Cosa ho fatto: prep rilascio 1.1.0, prima parte. `composer.json` a 1.1.0; nel CHANGELOG `[Unreleased]` diventa `[1.1.0] - [RELEASE_DATE]`. Ortografia britannica decisa da Fabio: "Customize" -> "Customise" nelle tre stringhe inglesi (`RoleWarden.php` 147, 148, 161), nel CHANGELOG, in `documentation/api.html` e "customisation" nel README. Chiavi di lingua, id e codice invariati, nessuna view pubblica toccata. `.gitattributes`: `/assets`, `/promo-video`, `/renders` in export-ignore (materiale del video promo, fuori dagli zip). PHPUnit 91/91 OK.
- Decisione di Fabio: la data di rilascio si mette il giorno dell'invio a CodeCanyon, uguale in CHANGELOG e scheda (`[RELEASE_DATE]`).
- Note per il prossimo: restano data, tag `v1.1.0`, zip (`bin/build-package 1.1.0` cancella `build/`: conservare prima gli zip 1.0.0), demo e staging alla 1.1.0, documentazione online alla 1.1.0. Lo screenshot `01-dashboard.png` mostra ancora il pulsante "Customize": da rifare o accettare. Lock rilasciato.

### [2026-11-02 13:00] - Claude
- Tipo: docs
- Scope: `docs/brand/` (nuovo), `docs/design-system/README.md`, `docs/codecanyon/screenshot.md`, `docs/BRIEF-v1.2.md` (nuovo); fuori da git: progetti `promo-video*/` e `renders/`
- Cosa ho fatto: Warden Shield diventa il logo ufficiale (decisione di Fabio). Kit rigenerato con la scritta "RoleWarden" (prima "Rolewarden") e versionato in `docs/brand/`; tolti dai testi del kit 2FA, OAuth, JWT e webhook, residui di AuthConnect. Video promo 16:9 e 9:16 renderizzati di nuovo con la scritta corretta, -14 LUFS.
- Stato: completato
- Note per il prossimo: logo nel pannello, favicon e white-label (`$brandName`, `$brandMark`) rimandati alla 1.2 (`docs/BRIEF-v1.2.md`). Da decidere con Fabio quale anteprima 590x300 usare (canvas del 31/10 o kit). La riga sul logo va riportata anche nel design system originale su Claude. `tests/Integration/verify-v5.work/` non si cancella (accesso negato), va tolta a mano da amministratore.

### 2026-11-02 14:00 - Claude
- Tipo: docs
- Scope: `docs/codecanyon/screenshot.md`
- Cosa ho fatto: Fabio ha scelto l'anteprima 590x300 del kit del logo (`docs/brand/png/codecanyon/inline-preview-590x300.png`). La composizione a registro del canvas del 31/10 esce dal piano.
- Stato: completato
- Note per il prossimo: resta da riportare la regola del logo nel design system originale su Claude, poi il giorno dell'invio.

### [2026-11-02 17:00] - Claude (sessione cloud)
- Tipo: docs
- Scope: `docs/brand/` (kit rigenerato), `docs/brand/README.md`, `docs/design-system/README.md`, `docs/codecanyon/screenshot.md`, `docs/BRIEF-v1.2.md`; fuori da git: `assets/rolewarden-brand/`, `promo-video*/`, `renders/`
- Cosa ho fatto: correzione della voce delle 13:00. Il logo ufficiale è **Keyhole Shield**, scelto da Fabio il 2026-11-01 nella tela Claude Design "Rolewarden Logo Concepts" (tavola E), non Warden Shield. `build.py` ora disegna il Keyhole Shield con la geometria della tela (scudo di tre archi di un cerchio da 610, R geometrica con la serratura, margine a registro solo sul marchio completo); i file `medium` e `small` sono il marchio compatto, senza margine, come l'icona app e le favicon. Scritta "RoleWarden" invariata. Kit rigenerato (34 SVG e i PNG), confrontato con le favicon della tela. Testi corretti nei quattro documenti. Copiato lo stesso kit in `assets/rolewarden-brand/` al posto di quello del 31/10. Video promo 16:9 e 9:16: marchio sostituito nelle scene di apertura e chiusura mantenendo gli stessi id animati (lunghezze dei tratteggi aggiornate a 456 e 16), check hyperframes pulito, render rifatto e normalizzato a -14 LUFS.
- Stato: completato
- Note per il prossimo: la tela "Rolewarden Logo Concepts" scrive ancora "Rolewarden" nelle tavole del kit; il kit nel repo usa "RoleWarden". L'anteprima 590x300 e la miniatura 80x80 sono quelle del kit (docs/brand/png/codecanyon).

### [2026-11-02 19:05] - Claude (sessione cloud)
- Tipo: promo
- Scope: nuovi progetti `promo-video-v2/` e `promo-video-v2-9x16/` (fuori da git), `renders/rolewarden-promo-v2-16x9.mp4` e `-9x16.mp4`; `.gitignore` e `.gitattributes` per le due cartelle
- Cosa ho fatto: video promo nuovo da zero, sul prompt di Fabio (motion design "editorial ledger", logo Keyhole Shield, solo interfaccia reale). 42,4 s, senza voce: apertura col logo che si disegna; `app/Config/AuthGroups.php` con la matrice di Shield barrata e "Move them to the database."; cinque schermate degli screenshot 1.1 (dashboard, matrice di Author con la cella ereditata, override di demo-author, Check a permission con la regola che decide, Ctrl K in scuro) con avvicinamento lento e riquadro sul dettaglio; sei righe numerate delle funzioni; chiusura "Available on CodeCanyon". Versione 9:16 ricomposta (inquadratura quadrata più vicina, didascalie sotto), non ritagliata. Check hyperframes pulito sui due progetti, tempi di lettura rispettati, audio a -14 LUFS (musica del progetto precedente più tick e strike).
- Stato: completato
- Note per il prossimo: la dashboard nel video è lo screenshot 01, che mostra ancora "Customize": se si rifà lo screenshot, va rifatto anche il render. Nel 9:16 il codice di AuthGroups.php è accorciato per stare in larghezza (righe valide ma non identiche al default di Shield). I video del 31/10 restano in `renders/`.

### [2026-11-02 20:30] - Claude (sessione cloud)
- Tipo: promo
- Scope: `promo-video-v2/`, `promo-video-v2-9x16/` (fuori da git), `renders/rolewarden-promo-v2-voce-16x9.mp4` e `-9x16.mp4`
- Cosa ho fatto: aggiunto il parlato al video v2. Voce ElevenLabs "Brian" (premade, `nPczCjzI2devNBz1zQrb`), modello `eleven_multilingual_v2`, nove frasi in inglese in `assets/audio/vo/`. Scene ritemperate sulle frasi (opening 5,6 s, problem 9,6, panel 22,8 con una schermata per frase, features 10, closing 4,4; totale 52,4 s), barrature e righe delle funzioni sincronizzate sulle pause del parlato, musica circa 20 dB sotto la voce, mix finale a -14 LUFS. Check hyperframes pulito sui due formati. Le versioni senza voce restano in `renders/`.
- Stato: completato
- Note per il prossimo: la chiave ElevenLabs sta in `promo-video-v2/.elevenlabs-key` (cartella esclusa da git e dal pacchetto); ha il permesso di sintesi ma non `voices_read`. La riga 05 delle funzioni ("Dashboard and command search") non è nominata nel parlato.

### [2026-11-02 22:00] - Claude (sessione cloud)
- Tipo: release
- Scope: `CHANGELOG.md`, `docs/codecanyon/scheda-prodotto.md`, `_AI-LOG.md`; tag `v1.1.0`; `build/1.1.0/`
- Cosa ho fatto: rilascio 1.1.0. Data decisa da Fabio: 2026-11-02, uguale in CHANGELOG e scheda (sezione 6). Commit di rilascio e tag annotato `v1.1.0`, push di `main` e del tag su GitHub. I tre zip (`bin/build-package 1.1.0`) costruiti da un clone pulito del tag nella sessione cloud (PHP 8.3, Composer) e copiati in `build/1.1.0/`; gli zip 1.0.0 restano in `build/1.0.0/`.
- Stato: completato
- Note per il prossimo: `bin/build-package` cancella tutta `build/`: prima di rilanciarlo in locale spostare altrove `build/1.0.0/` e `build/1.1.0/`. Restano: staging e documentazione online alla 1.1.0, prova di aggiornamento dallo zip 1.0.0 sull'app 1.1.0, screenshot `01-dashboard.png` con "Customize" (rifare o accettare), ricerca marchi EUIPO, invio a CodeCanyon.

### [2026-11-02 22:45] - Claude (sessione cloud)
- Tipo: release
- Scope: `_AI-LOG.md`
- Correzione della voce delle 22:00: `main` è su GitHub (`b02e4b6`), il tag `v1.1.0` no, perché il proxy della sessione cloud rifiuta il push dei tag. Il tag esiste in locale e va pushato dal PC: `git push origin main v1.1.0`.
- Build: nella sessione cloud Composer non riusciva a scaricare le versioni dist (403) e ha installato i pacchetti da sorgente. In `vendor/` dello zip app ogni pacchetto è stato riportato alla forma dist con `git archive HEAD` del pacchetto (rispetta gli `export-ignore`, come gli zip di GitHub) e `installed.json` segna `dist`; numero di file per pacchetto identico allo zip 1.0.0. Prova d'avvio dello zip: `/` porta all'installer, l'installer risponde 200, `spark` vede i comandi della demo. Checksum in `build/1.1.0/SHA256SUMS`.
- Nota: lo zip app contiene CodeIgniter **4.7.6** (uscita dopo i collaudi R1 su 4.7.4/4.7.5). Shield 1.4.1, Settings 2.4.0, Translations 4.7.4 invariati.

### [2026-11-08 17:50] - Claude (Collaudatore ad Hoc, tappa W2)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-w2.php`, `verify-w2-lib.php`, `verify-w2-*.out.txt`, `verify-w2-manifest-*.json`, `verify-w2-odd-stop.html`, `verify-w2-s1-applog.txt`, `W2-REPORT.md`) e questa voce
- Cosa ho fatto: collaudo in nero del wizard `/rolewarden/setup` al commit `e7ebbef`, senza aprire l'implementazione, su app nuove CI 4.7.6 + Shield ^1.4 nella scratchpad: host con gruppi propri e filtro `session` globale, host con gruppi di serie, host senza gruppi, host con provider proprio, riga RouteRegistrar commentata ed `except` stringa. Scenari: import (Unisci/Salta), import (rename/Unisci), adatta, ripresa con Filters.php in sola lettura, file non riconosciuto con "ho modificato a mano".
- Esito: **FAIL**. Stato di approvazione: **non approvato**. Review Focus 1–5 tutti PASS.
- Difetti:
  - D1: il nuovo super admin con username o email già in uso viene accettato alle domande e fa fallire l'apply al passo "Super admin".
  - D2: dopo un apply interrotto, la pagina di conferma dice "Nothing has been written yet." anche se migrazioni e ruoli sono già applicati.
- Ambiguità di specifica (separate dai difetti, non decise):
  - il conteggio del "Salta" non è netto: conta anche chi conserva il permesso tramite un altro gruppo;
  - una riga RouteRegistrar commentata viene trattata come assente: il wizard aggiunge la riga, non dà istruzioni a mano;
  - il passo Requisiti non controlla le versioni di CI e Shield;
  - numerazione dei passi;
  - gli utenti cancellati vengono importati nei ruoli.
- DB: `rolewarden_test` ripristinato. Il dump è identico allo snapshot (SHA-256) e i CHECKSUM delle 16 tabelle sono uguali. `rolewarden` non toccato. Server fermati, app di prova solo nella scratchpad. Nessun commit.
- Stato: completato
- Note per il prossimo: dettagli ed evidenze in `tests/Integration/W2-REPORT.md`. Dopo le correzioni serve una riverifica di D1 e D2 (casi 12 e 15 del report).

### [2026-11-08 18:15] - Claude (Collaudatore ad Hoc, riverifica W2)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-w2.php` con il nuovo scenario `recheck`, `verify-w2-recheck.out.txt`, `verify-w2-adapt.out.txt`, `verify-w2-adapt-e7ebbef.out.txt`, `verify-w2-manifest-r-*.json`, sezione "Riverifica su 610bca9" in `W2-REPORT.md`) e questa voce
- Cosa ho fatto: riverifica in nero del commit `610bca9`. Modulo ripreso con `git archive` e host ricostruiti da zero.
  - D1 e D2 riverificati con gli stessi passi del report.
  - Regressione rapida: codice e CSRF, nessuna scrittura alle domande, import con collisioni, adatta completo, ripresa con Filters.php in sola lettura, 403 a fine flusso, nessun SQL a schermo.
- Esito: **PASS**. Stato di approvazione: **approvato** dal collaudo.
  - D1 corretto: username o email già in uso, anche con maiuscole diverse, vengono rifiutati al passo Super admin.
  - D2 corretto: dopo un'interruzione la conferma dice "Part of the installation is already applied" ed elenca "Already applied" con i passi fatti.
- Ambiguità di specifica: restano aperte le 5 del report (conteggio del Salta, riga RouteRegistrar commentata, versioni nei requisiti, numerazione dei passi, utenti cancellati importati).
- DB: `rolewarden_test` ripristinato. Il dump è identico allo snapshot della riverifica (SHA-256) e i CHECKSUM delle 16 tabelle sono uguali. Server fermati, app di prova solo nella scratchpad. Nessun commit.
- Stato: completato

### [2026-11-08 18:25] - Claude (controller subagent-driven, piano 2)
- Tipo: feature
- Scope: `src/Install/` (SetupState, HostScan, ConfigEditor, RoleSetup, Setup, GroupImport), `src/Config/Routes.php`, `src/Controllers/SetupController.php`, `src/Views/setup/`, `src/Database/Seeds/RoleWardenSeeder.php`, migrazione ImportAuthGroups, file di lingua (sezione `setup`), CSS del pannello, test, README, CHANGELOG
- Cosa ho fatto: eseguito il piano 2 (`docs/superpowers/plans/2026-11-08-wizard-installazione.md`) in modalità subagent-driven: 8 task, ognuno con revisione di specifica e qualità, revisione finale dell'intero ramo con un'ondata di correzioni, collaudo in nero del Collaudatore ad Hoc (W2: FAIL su D1/D2, corretti, riverifica PASS su 610bca9). Collaudo da zero sull'helpdesk (worktree 544b9eb, DB `helpdesk_wizard`, poi rimossi): tutto PASS. Suite 230 test verde in entrambi gli ordini, PHPStan pulito. Commit da 23eb847 a 610bca9 su `main`, non pushati.
- Stato: completato
- Note per il prossimo: restano per Fabio le 5 ambiguità di specifica del report W2 (conteggio del Salta non netto, riga RouteRegistrar commentata trattata come assente, requisiti senza controllo versioni CI4/Shield e scrittura `app/Config`/`modules/`, numerazione "step 1 of 7" doppia, membri cancellati/disattivati/bannati importati nei ruoli) e la decisione se importare i permessi diretti di Shield (`auth_permissions_users`) come override utente: oggi il wizard li segnala soltanto. Minori rimandati: la cartella `app/Config/` che deve essere scrivibile per la scrittura atomica, il confronto del provider sensibile alle maiuscole, i nomi delle tabelle Shield fissi in HostScan.


### [2026-11-08 21:00] - Claude (sessione locale, helpdesk)
- Tipo: release
- Scope: `composer.json`, `CHANGELOG.md`, `_AI-LOG.md`; tag `v1.2.0`; `build/1.2.0/`
- Cosa ho fatto: rilascio 1.2.0 (wizard `/rolewarden/setup` per app esistenti). Prima: collaudo reale del wizard su helpdesk dal pacchetto dev `6594c71` (tutto ok), documentazione HTML passo per passo del wizard (`1a5197d`), `bin/build-package` che scrive in `build/<versione>/`. Verifiche: PHPStan pulito, PHPUnit 230 test OK. Bump a 1.2.0, CHANGELOG datato 2026-11-08, tag annotato `v1.2.0` (non pushato), zip con `bin/build-package 1.2.0`.
- Stato: completato
- Note per il prossimo: destinazione Codester (non CodeCanyon): la scheda in `docs/codecanyon/` resta alla 1.1.0. `composer test` va in timeout (300 s di Composer, la suite dura ~270 s): usare `vendor/bin/phpunit`. Push di `main` e del tag da decidere con Fabio.

### [2026-11-09 18:05] - Claude
- Tipo: docs
- Scope: `brag-output/` (nuovo, non committato); nessun file del modulo
- Cosa ho fatto: video brag di 21,5 s con voce Kokoro (af_heart), musica e SFX: gancio sulla regola 2 ("Even a super admin can be told no"), schermata Check a permission ricostruita in HTML, chiusura `can()` contro `hasRole()`. Render 1920x1080, poster nel frame 0, audio a -15,6 LUFS.
- Stato: completato
- Note per il prossimo: decidere se committare `brag-output/` o metterlo in `.gitignore`. Il venv con kokoro-onnx sta nella scratchpad di sessione, non nel repo.
- Aggiunta (18:15): versione verticale 9:16 in `brag-output/brag-9x16.mp4` (progetto `brag-output/composition-9x16/`), stessi audio e tempi, impaginazione rifatta per 1080x1920.
- Aggiunta (18:30): entrambe le versioni allungate a 24,0 s con pause tra le frasi della voce (voce divisa in 5 clip), DECIDES ora a 16,38 s e logo a 21,28 s.

### [2026-11-09 18:20] - Claude
- Tipo: promo
- Scope: `promo-video-v2/`, `promo-video-v2-9x16/` (fuori da git), `renders/rolewarden-promo-v2-voce-16x9-codester.mp4` e `-9x16-codester.mp4`
- Cosa ho fatto: video v2 con voce spostato da CodeCanyon a Codester. Chiusura "Available on Codester" (`compositions/closing.html`); battuta `vo-09` rigenerata con la stessa voce Brian, `eleven_multilingual_v2`: "Available now on Codester." (1,67 s, alzata di 1,3 dB come le altre), `data-duration` aggiornato in `index.html` dei due formati. Check pulito, render ripetuto, audio normalizzato a -14 LUFS (picco -0,8 dBFS) come gli originali.
- Stato: completato
- Note per il prossimo: i render originali con CodeCanyon restano in `renders/`. La variabile `codecanyonUrl` in closing.html mantiene il nome vecchio (non visibile). La chiave ElevenLabs non ha i permessi `speech_to_text`: il copione delle battute non è salvato da nessuna parte.

### 2026-11-10 - Claude Code (Opus 5.5) - Licenza Codester nel pacchetto 1.2.0
- Scope: `README.md`, `THIRD-PARTY-LICENSES.md`, `Codester_assets/codester-listing.md` (fuori da git), `build/1.2.0/`
- Motivo: Codester ha restituito l'articolo ("sostituire i riferimenti a CodeCanyon nel testo della licenza destinato all'acquirente con i termini di acquisto di Codester; mantenere copyright e diritti di terzi").
- Fatto: sezione License del README riscritta (copyright, licenza Codester Regular/Extended, link https://www.codester.com/info/licenses/, rimando alle licenze di terzi); stessa correzione in THIRD-PARTY-LICENSES; versione di CodeIgniter corretta a 4.7.6, quella che l'app completa conteneva gia' l'8/11 (la tabella diceva 4.7.5). Scheda Codester: la sezione Licence descriveva Regular/Extended alla Envato, ora segue Codester (un progetto / progetti illimitati). Pacchetti ricostruiti con `bin/build-package 1.2.0`, bundle di upload ricomposto (documentation/assets con panel.css aggiornato), SHA256SUMS rigenerato; nessun "codecanyon/envato" in nessun file del bundle ne' degli zip annidati (vendor escluso).
- Note per il prossimo: il titolare del copyright e' scritto "Fabio Gulotta": da confermare. Reinviare `build/1.2.0/rolewarden-1.2.0.zip` a Codester.

### [2026-11-15] - Claude (Agent Regia)
- Tipo: setup
- Scope: `.regista.json` (rimosso), file di primo livello ripristinati nel working tree
- Cosa ho fatto: il progetto entra in Regia (progetto 2). I 14 file di primo livello mancanti dal working tree (spostamento della cartella il 14/11) sono stati ripristinati da HEAD; `.regista.json`, registrazione del vecchio Regista Progetti su Notion, e' stato rimosso dal repository.
- Stato: completato
- Note per il prossimo: `CLAUDE.md` e `docs/codecanyon/scheda-prodotto.md` parlano ancora di CodeCanyon. Push di `main` e del tag `v1.2.0` da decidere con Fabio.

### [2026-12-05 10:55] - Claude (Collaudatore ad Hoc, tappa MENU-M3)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-menu-m3.setup.sh`, `verify-menu-m3.py`, `verify-menu-m3.sh`, `verify-menu-m3.out.txt`, `MENU-M3-REPORT.md`) e questa voce
- Cosa ho fatto: collaudo in nero del commit `de8e984` (menu filtrati per permesso) su un'app CI4 4.7.6 + Shield 1.5 creata da zero in `/tmp/rw-app`, con il modulo caricato via Autoload e cablato a mano, database `rolewarden_test`. Scenario helpdesk (Cliente, Operatore, Helpdesk admin, super admin, utente disattivato, override negativo), richieste HTTP con login Shield, scritture tramite `MenuModel`/`MenuItemModel`, migrate/rollback.
- Esito: **PASS** sui 10 punti della definizione di fatto (127 controlli HTTP più migrate/rollback, 0 falliti). Stato di approvazione: **approvato** dal collaudo, con due correzioni di documentazione consigliate.
  - D1: `api.html` e CHANGELOG nominano le tabelle `menus`/`menu_items`, quelle vere sono `acl_menus`/`acl_menu_items`.
  - D2: il docblock di `$menus` dice `route_to()`, il comportamento e la doc dicono `url_to()`.
- Ambiguità di specifica (non decise): 7, dettagliate nel report.
  - A1: uno slug di permesso non valido in una voce manda in 500 la pagina, e `MenuItemModel` lo accetta.
  - A2: uno slug di menu duplicato via `MenuModel` dà una `DatabaseException` col testo SQL.
  - A3: i campi dei modelli non sono documentati.
  - A4: un URL protocol-relative `//host` viene ammesso.
  - A5: gli indirizzi `?x` non sono documentati.
  - A6: per la pagina corrente il confronto è esatto e ignora la query string.
  - A7: con dati incoerenti scritti direttamente nel database alcuni casi falliscono aperti (es. JSON dei permessi non valido).
- DB: `rolewarden_test` ripristinato. Il dump è identico allo snapshot (SHA-256 `21db1764...65ae`), con 18 tabelle. `rolewarden` non toccato. Server fermato, app di prova fuori dal repository. Nessun commit.
- Stato: completato
- Note per il prossimo: report in `tests/Integration/MENU-M3-REPORT.md`. Le ambiguità A1 e A2 conviene deciderle prima dell'editor M4, che scriverà proprio tramite questi modelli.

### [2026-12-05 12:30] - Claude (Collaudatore ad Hoc, riverifica MENU-M3)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-menu-m3-reverify.py`, `verify-menu-m3-reverify.sh`, `verify-menu-m3-reverify.out.txt`, `MENU-M3-REVERIFY-REPORT.md`) e questa voce
- Cosa ho fatto: riverifica in nero del commit `7d660b4` sulla stessa app di prova `/tmp/rw-app`, database `rolewarden_test`.
  - D1 e D2 controllati nei documenti.
  - 61 nuovi controlli sul comportamento ora documentato per A1, A2, A3, A5 e A7.
  - Suite del primo collaudo rilanciata: 127 controlli più migrate e rollback.
- Esito: **PASS**, 0 falliti. Stato di approvazione: **approvato** dal collaudo.
  - D1 e D2 corretti.
  - Un permesso non valido viene rifiutato da `MenuItemModel` in insert e update. Se arriva dal database o dal config, la voce viene nascosta e la pagina risponde 200.
  - Un JSON dei permessi illeggibile nasconde la voce.
  - Uno slug di menu già usato dà `false` con un errore su `slug`, senza SQL. L'update che tiene il proprio slug funziona.
  - I 15 campi documentati sono quelli accettati.
  - Nessuna regressione.
- Ambiguità di specifica (non decise):
  - A4 e A6 restano aperte, anche se ora sono documentate.
  - A8 (nuova): `MenuItemModel` rifiuta il permesso non valido lanciando `InvalidArgumentException`, mentre `MenuModel` restituisce `false` con `errors()`. Il chiamante, cioè l'editor M4, deve catturare l'eccezione.
  - Residui di A7 non toccati: `match_mode` sconosciuto, `type` sconosciuto, etichetta vuota.
- DB: `rolewarden_test` ripristinato. Il dump è identico allo snapshot (SHA-256 `8f9024d4...a10a9`), con 18 tabelle. `rolewarden` non toccato. Nessun file di `src/` toccato, nessun commit.
- Stato: completato
- Note per il prossimo: report in `tests/Integration/MENU-M3-REVERIFY-REPORT.md`. Conviene decidere A8 prima dell'editor M4.

### [2026-12-05 12:40] - Claude
- Tipo: feature
- Scope: `src/Menus/` (nuovi `MenuTree`, `Menus`), migrazione `2026-12-05-100001_CreateMenus` (`acl_menus`, `acl_menu_items`), `src/Models/MenuModel.php`, `src/Models/MenuItemModel.php`, `src/Views/menu/default.php`, `src/Config/RoleWarden.php` (`$menus`, `$menuMaxDepth`), `src/Config/Services.php` (`rwMenu`), helper `rolewarden_menu()` e `rolewarden_menu_tree()`, `documentation/api.html` (sezione `menus`), `documentation/configuration.html`, `CHANGELOG.md`, `docs/SPEC.md`, nuovo `docs/BRIEF-v1.3.md`, test `tests/Unit/Menus/MenuTreeTest.php` e `tests/Integration/MenusTest.php`
- Cosa ho fatto: tappa M3 della Mappa degli accessi (spostata alla 1.3), menu dell'applicazione filtrati per permesso, su richiesta di Fabio. Collaudo indipendente MENU-M3 PASS, corretti due errori di documentazione e tre fragilita', riverifica PASS (report in `tests/Integration/MENU-M3-*.md`)
- Stato: completato, sul branch `claude/project-thread-f1eqqc` (non ancora pushato)
- Note per il prossimo: scelte da confermare con Fabio in `docs/BRIEF-v1.3.md` (niente campo `groups` per il vincolo 2, prefisso `acl_`, cache delle definizioni). Ambiguita' aperte: A4 (`//host`), A6 (pagina corrente a percorso esatto), A8 (`MenuItemModel` lancia eccezione su permesso non valido invece di `errors()`, da decidere prima di M4), SortableJS per M4. Nel cloud, eseguendo come root, 4 test dell'installer che usano `chmod 0444` falliscono: dipende dall'ambiente, non dal codice.

### [2026-12-05 21:00] - Claude (Collaudatore ad Hoc, tappa ROUTES-M1)
- Tipo: review
- Scope: solo `tests/Integration/` (`verify-routes-m1.sh`, `verify-routes-m1.setup.sh`, `verify-routes-m1.migrations.sh`, `verify-routes-m1.py`, `verify-routes-m1.out.txt`, `ROUTES-M1-REPORT.md`) e questa voce
- Cosa ho fatto: collaudo in nero del commit `fb13d0a` (schermata Rotte e servizio `rwRoutes`) su un'app CI4 4.7.6 + Shield in `/tmp/rw-app-m1` (copia di quella di MENU-M3, rotte e controller rifatti), modulo via Autoload, un modulo terzo finto `Acme\Shop`, database `rolewarden_test` svuotato e reinstallato come da documentazione. Confronto con `php spark routes`, rotte di prova per ogni stato, config modificata e rimessa (`$globals` con `session` e con `can:`, `$methods`, auto routing), utenti con ruolo del pannello, super admin, override negativo e positivo.
- Esito: **PASS** sugli 8 punti della definizione di fatto (22 controlli su migrazione/rollback, 222 controlli HTTP/CLI, 0 falliti). Stato di approvazione: **approvato** dal collaudo. Difetti: nessuno.
- Ambiguita' di specifica (non decise), dettagliate nel report:
  - A1: in development la rotta `__hot-reload` di CI compare nella pagina e in `all()` da richiesta (origine "Application"), non in `spark routes` ne' in `all()` da comando.
  - A2: la forma delle voci di `all()` (chiavi, `status` = `login`, `origin` = `app`, `path` come regex) non e' documentata; servira' a M4.
  - A3: valori sconosciuti dei filtri (e `method=post` minuscolo) ignorati in silenzio, lista completa.
  - A4: i filtri `$methods` sono contati (coerente con spark e col comportamento), README e brief non lo dicono.
- DB: `rolewarden_test` ripristinato, dump identico allo snapshot (SHA-256 `86eee80d...`). `rolewarden` non toccato. Server fermato, app di prova fuori dal repository. Nessun file di `src/` toccato, nessun commit.
- Stato: completato
- Note per il prossimo: report in `tests/Integration/ROUTES-M1-REPORT.md`. Conviene documentare il contratto di `all()` (A2) prima dell'editor dei menu.

### [2026-12-05 21:20] - Claude
- Tipo: feature
- Scope: tappa M1 (lettura rotte): `src/Access/RouteList.php`, `src/Controllers/RoutesController.php`, `src/Views/routes/index.php`, rotta e voce di barra laterale, migrazione `2026-12-05-200001_AddRoutePermissions` (`routes.view` al ruolo del pannello), servizio `rwRoutes`, file di lingua en/it, README, `documentation/configuration.html`, CHANGELOG, `docs/BRIEF-v1.3.md`, test `tests/Unit/Access/RouteListTest.php` e `tests/Integration/RoutesScreenTest.php`
- Cosa ho fatto: schermata Rotte (`/rolewarden/routes`) e `service('rwRoutes')->all()`, su scelta di Fabio (M1 prima di M4). Collaudo indipendente ROUTES-M1 PASS senza difetti (voce sopra). Push sul branch della PR 1 su richiesta di Fabio. Inoltre, su sua richiesta, staging.rolewarden.com portato alla PR 1 (`2543441`) dal repo demo, branch `staging` `1df5ecf`.
- Stato: completato
- Note per il prossimo: ambiguita' A1-A4 del report ROUTES-M1 da portare a Fabio (A2, contratto di `all()`, prima di M4). Staging dipende dal branch della PR: prima di un fast-forward su `main` del demo il vincolo va riportato a `dev-main`. `/rolewarden/setup` della 1.2.0 e' raggiungibile da ospiti (chiede il codice di installazione): decidere se bloccarlo sulla demo pubblica.

### [2026-12-05 21:50] - Claude
- Tipo: deploy
- Scope: repo `rolewarden-demo`, branch `staging` a `4d5aca3` (`f2b6847`: modulo a `dafaf97`, `app/Config/RoleWarden.php` con `$menus['demo']`, menu e CSS in `app/Views/demo_home.php`; `4d5aca3`: rotta `rolewarden/setup` dell'app che risponde 404); VPS staging.rolewarden.com. Nessun file del modulo.
- Cosa ho fatto: su richiesta di Fabio, menu d'esempio filtrato per permesso nella home della demo, wizard di installazione bloccato nella demo, modulo all'ultima versione della PR 1. Deploy staging: migrazione `AddRoutePermissions` applicata; cancellato `writable/rolewarden/install-code.txt` sul server. Verifiche dal vivo: menu ospite "Sign in", admin "Panel, Users, Roles, Routes, Activity, Documents, Sign out", viewer "Panel, Users, Roles, Documents, Sign out"; `/rolewarden/setup` 404 in GET e POST per tutti; noindex presente; log senza errori.
- Stato: completato. Demo pubblica (`main` del repo demo) ferma alla 1.1 (`2d692b0`).
- Note per il prossimo: dopo il merge della PR 1 riportare il vincolo del modulo a `dev-main` su `staging`, poi fast-forward di `main` del demo solo su richiesta di Fabio.
