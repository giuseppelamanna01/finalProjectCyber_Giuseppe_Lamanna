## Rate limiter mancante

### Scenario:
Creare ed eseguire uno script (es. in bash con curl) che lancia moltissime richieste sulla stessa rotta con il pericolo di un denial of service

### Mitigazione:
- Rate limiter su /careers/submit
- Rate limiter su /article/search
- Rate limiter globale

## Logging mancante per operazioni critiche

### Scenario:
Sui tentativi precedenti di DoS non si può risalire al colpevole violando il principiio di accountability e no repudiation

### Mitigazione:
Log di:
- login/registrazione/logout
- creazione/modifica/eliminazione articolo
- assegnazione/cambi di ruolo

## Operazioni critiche in post e non in get

### Scenario: 
Ci si espone a possibili attacchi CSRF portando in questo caso ad una vertical escalation of privileges.
Provare un attacco csrf creando un piccolo server php che visualizzi una pagina html in cui in background scatta una chiamata ajax ad una rotta potenzialmente critica e non protetta (es. /admin/{user}/set-admin). Partendo dal browser dell'utente è possibile che l'azione vada in porto in quanto l'utente ha i privilegi adeguati.

### Mitigazione
Cambiare da get a post, facendo i dovuti controlli

## Uso non corretto di fillable nei modelli

### Scenario 
Un utente malevolo può provare a indovinare campi tipici di ruoli utente tipo isAdmin, is_admin etc.. alterando il form dal browser 

### Mitigazione
Nella proprietà fillable del modello in questione inserire tutti solo i campi gestiti nel form

## ssrf attack per api delle news

### Scenario
Esiste la funzionalità di suggerimento news recenti in fase di scrittura dell'articolo per prendere ispirazione. E' presente un menu a scelta facilmente alterabile da ispeziona elemento. L'utente malintenzionato con un minimo di conoscenza del sistema cambia l'url e prova a far lanciare al server una richiesta che lui non sarebbe autorizzato.
Per esempio il server recupera dei dati sugli utenti da un altro server in esecuzione sulla porta 8001. 


### Mitigazione
Rimodellare la funzionalità in modo tale da non poter lasciare spazio di modifica dell'url da parte di utenti malevoli. Implementare o migliorare la validazione delgli input.

https://newsapi.org/docs/endpoints/top-headlines
NewsAPI - api key 5fbe92849d5648eabcbe072a1cf91473

## Stored XSS Attack

### Scenario
Durante la creazione di un articlo si può manomettere il body della richiesta con un tool tipo burpsuite in modalità proxy in modo da evitare l'auto escape eseguito dall'editor stesso e far arrivare alla funzionalità di creazione articolo uno script malevelo nel testo.
Questo script verra memorizzato ed eseguito quando un utente visualizza l'articolo infettato.
Supponiamo che ci sia una misconfiguration a livello di CORS (config/cors.php) che quindi permetta richieste da domini esterni, utile quando frontend e backend sono separati ma se non opportunamente configurato risulta essere un grave problema.

### Mitigazione
Creare un meccanismo che filtri il testo prima di salvarlo e per essere sicuri anche in fase di visualizzazione dell'articolo.



Paper svolgimento
Scenario 1: La rotta di login non aveva nessun limite di tentativi, per cui un attaccante poteva provare migliaia di password in automatico (brute force) senza mai essere bloccato. Quindi ho aggiunto un throttle alla rotta di login in web.php, così facendo in modo che il server risponda con il 429 Too Many Requests
![Login bloccato dopo 5 tentativi](screenshot/manyrequests.png)


Scenario 2: Effettuate modifiche delle 3 rotte da get a patch, dato che erano senza il @csrf, quindi un admin loggato poteva essere ingannato a cliccare su un link malevolo per far diventare admin un attacker. Inoltre, nel file blade ho commentato i link 'a href' e decommentato poi i form contenenti @csrf e @method('PATCH')


Scenario 3: Il sito non registrava le operazioni critiche, quindi non era possibile risalire a chi aveva fatto cosa. Ho aggiunto i log con Log::info() e Log::warning() in storage/logs/laravel.log per:
login riuscito/fallito, registrazione e logout (tramite eventi Login, Failed, Registered, Logout in AppServiceProvider), creazione/modifica/eliminazione articoli in ArticleController e cambio ruolo in AdminController.
Ogni log salva user_id, IP e data/ora. Ora ogni azione critica è tracciabile, garantendo accountability e non-repudiation.


Scenario 4:
Il parametro dell'URL delle news arrivava dal frontend, quindi un utente poteva modificarlo con 'Ispeziona elemento' e far fare al server una richiesta a internal.finance:8001/user-data.php, ottenendo dati interni non accessibili. Quindi, in LatestNews.php ho rimodellato la funzionalità, la select ora invia solo una chiave (italia, usa) e l'URL vero viene scelto dal server da una mappa di URL consentiti, con validazione dell'input. In HttpService.php ho mantenuto la whitelist di domini e protocolli e ho aggiunto il controllo sui ruoli: anche se internal.finance è permesso, la richiesta viene eseguita solo se l'utente è admin, un writer (ruolo dell'attaccante) viene bloccato.
Ora un utente malintenzionato non può più modificare l'URL né accedere a servizi interni.


Scenario 5:
Il campo body dell'articolo veniva salvato senza filtri e visualizzato con {!! $article->body !!}, quindi un attaccante con Burp poteva effettuare il bypass e iniettare il:
<!-- <script>alert('hacked')</script> -->,
che veniva eseguito a ogni visita dell'articolo.
Per la mitigazione, in ArticleController.php, sia in store() che in update(), filtro il testo prima di salvarlo con strip_tags consentendo solo tag sicuri (p, b, i, ul, li, a, h1-h4 ecc.) e rimuovendo event handler (onerror, onclick). In show.blade.php ho sostituito {!! !!} con {{ }}, così Blade fa l'escape in visualizzazione.
Ora il payload viene salvato come testo innocuo e non viene più eseguito.


Scenario 6:
Nel modello User.php il $fillable conteneva anche is_admin, is_revisor e is_writer. Un attaccante poteva modificare il form del profilo con gli strumenti del browser e aggiungere is_admin=1, ottenendo privilegi di amministratore.
Per la mitigazione, in $fillable ho lasciato solo i campi gestiti dal form profilo, ovvero name, email e password. Ho creato la pagina profilo con ProfileController + profile.blade.php, e nell'update() leggo solo quei 3 campi con assegnazione diretta, mai $request->all(). I cambi di ruolo restano solo in AdminController con assegnazione diretta ($user->is_admin = true; $user->save()), quindi non sono più raggiungibili dall'utente.
Ora il campo is_admin=1 iniettato viene ignorato.



