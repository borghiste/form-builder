# Registrazione tramite invito: problemi e soluzioni

Date: December 10, 2026

## Flusso previsto

1. Un amministratore invia un invito all'indirizzo email dell'utente.
2. Il sistema genera un token casuale, ne salva lo SHA-256 e invia al frontend un link contenente il token nel fragment.
3. Il frontend legge il token, rimuove il fragment dall'indirizzo e mostra il modulo.
4. Il frontend invia token e dati di registrazione all'endpoint `POST /api/register-invitation` tramite HTTPS.
5. Il backend verifica l'invito e, in una transazione con lock, crea l'utente nell'organizzazione e con il ruolo dell'invito, quindi marca l'invito come accettato.

L'apertura del link non deve consumare l'invito: l'accettazione avviene solo quando la registrazione termina con successo.

## Implementazione attuale

### Invio dell'invito

`SendInvitationsService` genera il token, salva il relativo hash, imposta la scadenza a sette giorni e invia una mail tramite `InvitationMail`.

Il link usa questo formato:

```text
https://frontend.example/signup?email=utente%40example.com#token=<token>
```

La mail precompila l'indirizzo email nel parametro di query. Il ruolo e l'organizzazione sono derivati dal record dell'invito nel database e non vengono accettati direttamente dall'endpoint di registrazione.

### Validazione del token

Il backend cerca nel database il record associato a `SHA-256(token)`. Verifica che:
- l'invito esista;
- lo stato sia `pending`;
- la scadenza sia presente e non sia passata;
- l'email inviata dal frontend corrisponda all'email invitata, ignorando la differenza tra maiuscole e minuscole.

La transazione usa `lockForUpdate()` prima della creazione dell'utente e dell'aggiornamento dello stato. Questo impedisce il riutilizzo competitivo dello stesso invito.

## Problemi individuati e soluzioni

### Esposizione del token negli URL

Un token nella query string o nel percorso può essere registrato da server, proxy e strumenti di monitoraggio; può inoltre finire nella cronologia del browser o nell'header `Referer`.

**Soluzione adottata:** il link inviato usa il fragment, nel formato `/signup#token=...`. Il fragment non viene inviato automaticamente nelle richieste HTTP né incluso nel `Referer`. Il frontend lo legge e rimuove il fragment dall'indirizzo con `history.replaceState`, prima di mostrare la pagina.

**Limiti:** il fragment non è segreto rispetto a JavaScript eseguito nella pagina. Codice malevolo, vulnerabilità XSS o script di terze parti possono leggerlo; possono esporlo anche estensioni o un dispositivo compromesso. La rimozione avviene quando React esegue il componente e non protegge da script eseguiti prima di quel momento. Il link ricevuto via email resta inoltre utilizzabile da chiunque vi abbia accesso.

### Protezione del token nel database

Salvare il token in chiaro permetterebbe a chi legge il database di usare gli inviti ancora validi.

**Soluzione adottata:** il sistema genera un token casuale di 64 caratteri e salva `SHA-256(token)`. In fase di registrazione calcola lo stesso hash sul token ricevuto e cerca la corrispondenza. Il token scade dopo sette giorni.

### Uso singolo e assegnazione dei dati

Un token non deve permettere di registrare un utente fuori dall'organizzazione invitante, con un ruolo diverso o con un indirizzo email arbitrario.

**Soluzione adottata:** il backend accetta solo inviti `pending`, controlla scadenza e email, ricava organizzazione e ruolo dal record dell'invito e usa una transazione con lock. Crea l'utente e aggiorna l'invito ad `accepted` nella stessa transazione.

### Esposizione nelle risposte di listing

La password hash o il token di invito non devono essere restituiti alle API di amministrazione.

**Soluzione adottata:** la risposta di `getInvitations()` restituisce i record di invito ma i test verificano che il campo `token` non sia incluso. La risorsa dovrebbe essere formalizzata come DTO o risorsa Laravel prima di esporre nuovi campi in futuro.

## Accettazione dei termini

Il modulo frontend richiede il campo “Accept terms and privacy policy” e il store lo include nel payload.

Il backend attuale richiede invece `accepted_terms` anche nell'endpoint `register-invitation`. Questo è coerente con il modulo frontend, ma i payload di cinque test backend `InvitationsTest` non includono ancora il campo. Di conseguenza le richieste vengono bloccate dalla validazione prima dei controlli sull'invito.

**Decisione richiesta prima della chiusura:**
- se l'accettazione è obbligatoria per tutti gli utenti, aggiornare i test backend con `accepted_terms: true` e mantenere il contratto;
- se è obbligatoria solo per la prima registrazione autonoma, rimuovere il requisito dall'endpoint tramite invito;
- se il prodotto richiede una versione/data delle condizioni, aggiungere un valore versionato invece di un semplice booleano.

## Protezione dei dati sensibili nei log

Il progetto include un processor Monolog centrale che redige:
- chiavi sensibili come `token`, `password`, `password_confirmation`, `authorization`, `cookie`, `api_key` e `secret`;
- parametri sensibili nelle query string;
- assegnazioni sensibili in messaggi testuali.

La configurazione attiva il processor sui canali `stack`, `single` e `daily`. L'implementazione è documentata in [Protezione dei dati sensibili nei log](logging-security.md).

Lato applicazione devono essere evitati log come:

```php
Log::info(json_encode($request->all()));
Log::info('Request', $request->all());
```

Anche con la redazione centrale, registrare l'intero payload aumenta inutilmente dati sensibili e personale nei log.

## Rate limiting e trasporto

Gli endpoint di registrazione sono limitati a cinque richieste al minuto:
- `POST /api/register`;
- `POST /api/register-invitation`.

Il login è limitato a cinque richieste al minuto e la richiesta di nuovo magic link a tre.

In produzione:
- il frontend e l'API devono essere serviti esclusivamente tramite HTTPS;
- `APP_URL` e `VITE_BACKEND_URL` devono usare URL HTTPS;
- `APP_FRONTEND_URL` deve puntare alla base corretta del frontend;
- se il TLS termina su un reverse proxy, `TRUSTED_PROXIES` deve contenere gli IP esatti del proxy;
- il redirect applicativo HTTP verso HTTPS non sostituisce TLS e redirect configurati al livello proxy/server;
- HSTS deve essere verificato su risposte HTTPS reali.

## Stato delle verifiche

### Superate

La suite `InvitationsTest` supera i test relativi a:
- invio delle mail;
- permessi di invito;
- listing organizzativo senza token;
- reindirizzamento da token valido;
- token sconosciuto;
- invito già accettato;
- invito scaduto;
- apertura del link firmato senza consumo dell'invito.

Il test frontend `InvitationRegistrationFlow.test.tsx` verifica che:
- il token venga letto dal fragment;
- l'indirizzo sia rimosso dall'URL;
- email e token vengano inviati al backend;
- il payload venga costruito con i dati richiesti.

Il test è passato.

### Da completare

I test backend per la registrazione tramite invito non sono tutti verdi nella verifica del 10 dicembre 2026:
- 12 test passano;
- 5 test falliscono perché i payload non includono `accepted_terms` oppure perché un campo richiesto blocca i controlli successivi.

La suite diventata verde richiede:
1. una decisione documentata sull'accettazione dei termini;
2. aggiornamento dei payload backend coerenti con il contratto;
3. verifiche con invito valido, email errata, token invalido e invito scaduto;
4. verifica del comportamento di duplicazione e riuso simultaneo.

Ulteriori controlli richiesti:
- gestire esplicitamente un indirizzo email già associato a un account;
- verificare che l'invito usato non possa essere accettato una seconda volta;
- controllare i log reali e i sistemi esterni di monitoraggio;
- verificare CSP e le connessioni del frontend contro `VITE_BACKEND_URL`;
- verificare che `APP_FRONTEND_URL` venga generato correttamente dall'ambiente.
