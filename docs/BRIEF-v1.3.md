# Brief v1.3 - RoleWarden (bozza)

Aperto il 2026-12-05. La "Mappa degli accessi" era stata pensata per la 1.2 (documento su Claude
"Rolewarden 1.2 - Mappa degli accessi: menu e rotte", 2026-11-04, moduli A vista rotte, B editor
menu, C creatore rotte, tappe M1-M7), ma la 1.2.0 e' uscita col wizard di installazione. Passa
quindi alla 1.3, con le stesse tappe.

## Ordine deciso il 2026-12-05

Fabio ha chiesto di partire dai menu dinamici che rispettano i permessi: si fa prima la tappa
M3 (dati e rendering dei menu), poi le altre. Le tappe M1-M2 (lettura rotte) servono all'editor
dei menu (M4) per il selettore delle rotte.

## Scelte di M3, dove scostano dal documento della Mappa

Da confermare con Fabio, nessuna cambia l'API pubblica descritta nel documento.

1. **Niente campo `groups` sulle voci.** Il documento prevedeva i gruppi Shield in alternativa ai
   permessi. Va contro il vincolo 2 (il codice controlla permessi, mai ruoli): le voci hanno solo
   permessi, con `match` any o all.
2. **Nomi delle tabelle col prefisso del modulo**, `acl_menus` e `acl_menu_items`, invece di
   `rw_menus` e `rw_menu_items`, come tutte le altre tabelle (`Config\RoleWarden::table()`).
3. **Cache delle definizioni, non degli alberi filtrati.** Si mette in cache l'insieme dei menu
   salvati, non filtrato, svuotato da ogni scrittura dei modelli; il filtro gira a ogni richiesta
   sui permessi che il resolver ha gia' in cache. Cosi' un cambio di ruoli o permessi si vede
   subito senza una seconda invalidazione, e il costo e' una scansione dell'albero.
4. **URL delle rotte con `url_to()`**, che da' l'indirizzo completo come `site_url()`. Una voce
   con rotta inesistente o con parametri sbagliati non si mostra.
5. **Indirizzi ammessi** per le voci `url`: http, https, mailto, tel, percorsi che iniziano con
   `/`, `#` o `?`, e percorsi relativi dell'applicazione; ogni altro schema (`javascript:`)
   nasconde la voce.
6. **Icone:** la voce porta solo il nome dell'icona (`data-icon`); il set incluso resta una
   decisione aperta del documento, da prendere con l'editor (M4).
7. **Ospiti:** le voci senza permessi si mostrano a chi ha fatto l'accesso, come dice il
   documento; agli ospiti vanno solo le voci `guestOnly` (piu' intestazioni e separatori senza
   permessi, che spariscono se restano vuoti).

8. **Dopo il collaudo (MENU-M3, PASS):** un permesso non valido su una voce (`tickets.*`)
   nasconde la voce invece di mandare in errore la pagina, e `MenuItemModel` lo rifiuta al
   salvataggio; un JSON di permessi illeggibile nasconde la voce invece di aprirla a tutti; uno
   slug di menu gia' usato fallisce la validazione di `MenuModel` invece di dare un errore SQL.
   Scelte prudenti, da confermare con Fabio insieme alle ambiguita' del report.

## Scelte di M1 (lettura rotte)

1. Fonte: `DefinedRouteCollector` e `FilterCollector` di CodeIgniter, gli stessi di `spark routes`;
   il verbo della collezione condivisa si rimette com'era dopo la lettura.
2. **Rotte dell'auto routing non elencate**: il collettore di CI per l'auto routing svuota le rotte
   della collezione condivisa e non si puo' usare dentro una richiesta. La pagina dice in testa
   che l'auto routing e' attivo, come chiede il documento.
3. Stato: Protetta con `can:` (RoleWarden), `permission:` o `group:` (Shield), anche da soli
   (chi non ha fatto l'accesso viene comunque respinto); Solo accesso con `session`, `tokens`,
   `chain`, `jwt`, `hmac` o un filtro che li estende; Aperta altrimenti. Un filtro che non si
   riesce a calcolare non rende mai una rotta Protetta.
4. Origine: `app` per gli handler `App\`, le closure e le viste; altrimenti il namespace
   registrato piu' lungo dell'handler (es. `RoleWarden`, `CodeIgniter\Shield`). Il "file
   Rolewarden" del documento arriva con il creatore di rotte (M6).
5. Permesso nuovo `routes.view`, al ruolo del pannello; voce "Rotte" nel gruppo Sicurezza.
   Eccezioni, CSV, `rolewarden:routes:audit` e tester URL restano in M2.

## Aperte

- Dal report MENU-M3: un indirizzo `//host/x` porta a un altro sito ed e' ammesso come
  indirizzo scritto a mano (A4); la voce `/tickets` non risulta aperta su `/tickets/42`, il
  confronto della pagina corrente e' esatto sul percorso (A6). Documentati cosi', da decidere.

- ~~SortableJS~~ deciso il 2026-12-05 da Fabio: l'editor dei menu (M4) usa SortableJS per
  l'albero drag and drop, copiato come file in `src/Assets/js/vendor/` come Alpine (niente npm),
  con la licenza (MIT) in `THIRD-PARTY-LICENSES.md`. E' l'unica eccezione al "JS scritto a mano".
- Le decisioni aperte del documento (versione minima, set di icone, creatore rotte nella 1.3 o
  dopo, voci su rotte senza nome, prezzo).
