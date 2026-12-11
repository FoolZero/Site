# F1 Voorspellingen 2027 — volledige website v9

Gebaseerd op het complete v8-installatiepakket. De donkerblauwe/rode vormgeving is behouden. Alle bestaande onderdelen (voorspellingen, uitslagen, scores, gebruikersbeheer, profiel, SMTP, historie en het beheerchangelog) zijn aanwezig.

## Nieuw in v9

1. In **Historie** geven WDC- en WCC-standen hele getallen als `442` weer, halve punten als `12,5` en andere werkelijk voorkomende fracties als `12,25`. Geen overbodige `,00` of `,0`.
2. In **Historie** staat het startnummer bij elke coureur waarvoor een betrouwbaar seizoensnummer beschikbaar is. De installatiedatabase bevat seizoenstarts vanaf 2014 inclusief de wereldkampioensuitzondering voor nummer 1. Voor 1950–2013 staat `–` wanneer geen eenduidig nummer per seizoen is vastgesteld (nummers wisselden destijds soms per race); dit voorkomt verkeerde toekenning. Bestaande 2026-nummers en de speciale reeks voor Max Verstappen (33/1/3) en Lando Norris (4/1/4) blijven verwerkt.
3. Bezoekers krijgen nu in de navigatie en bij inloggen een knop **Registreren**. Ze kunnen een normaal, actief account aanmaken zonder beheerder. De SMTP-mail vanaf `info@baan8.nl` bevat een **eenmalige** 48 uur geldige bevestigingslink. Het wachtwoord wordt pas via die link ingesteld (minimaal 12 tekens); zonder ingesteld wachtwoord kan een nieuw account niet inloggen. Als het SMTP-verzenden mislukt, wordt de registratie teruggedraaid. Gebruikersnaam/e-mail zijn uniek, een CSRF-token en formuliercontrole worden toegepast en een eenvoudige sessielimiet/honeypot beperkt geautomatiseerde aanvragen.
4. De kalender laat per ronde **een circuitlayout van 100 × 100 pixels** zien; via 24 specifieke SVGs van [f1db/f1db](https://github.com/f1db/f1db), versie `main`, geladen van jsDelivr. Bij geen verbinding verschijnt een duidelijke vervangende afbeelding.

## Installatie (nieuw)

```text
hosting-account/
├── f1_hidden/                # NIET toegankelijk via de webserver
│   ├── config.php            # database en SMTP-instellingen
│   ├── database/
│   │   ├── install_complete.sql
│   │   ├── upgrade_v8_to_v9.sql
│   │   └── verify_install.sql
│   ├── uploads/avatars/
│   ├── logs/
│   └── sessions/
└── f1_site/                  # document-root van de site
    ├── index.php
    ├── history.php
    ├── register.php
    └── ...
```

1. Maak `db_f1` in MySQL 8 aan (als deze nog niet bestaat).
2. Maak een back-up van eventuele bestaande gegevens voordat je een SQL-bestand importeert.
3. Bij een nieuwe installatie: voer `mysql -u DB_GEBRUIKER -p < f1_hidden/database/install_complete.sql` uit. **Dit bestand vervangt de tabellen en is niet geschikt voor een bestaande productieomgeving.**
4. Vul de MySQL- en Cloud86-SMTP-gegevens in `f1_hidden/config.php` in. Gebruik de echte SMTP-host, poort en versleuteling uit Cloud86; de afzender is `info@baan8.nl`.
5. Plaats beide directories naast elkaar, zodat `f1_site/includes/bootstrap.php` de verborgen map als `../f1_hidden` kan lezen. Stel de document-root op `f1_site` in. Zorg voor schrijfrechten in de verborgen upload-, sessie- en logmappen. Gebruik HTTPS.
6. Test of je een bevestigingsmail ontvangt bij aanmelding en of het instellen van het wachtwoord werkt. De site vereist PHP 8.1+, PDO MySQL, mbstring, fileinfo, GD en OpenSSL.
7. Standaardadministrator bij een nieuwe installatie: `admin` / `admin`. **Wijzig het wachtwoord onmiddellijk.**

## Upgrade van v8 zonder verlies van gebruikers of voorspellingen

1. Maak een back-up van de database, de huidige PHP-bestanden en de verborgen uploadmap.
2. Importeer **alleen** `f1_hidden/database/upgrade_v8_to_v9.sql` (voegt nummerhistorie toe/corrigeert die en herstelt `historical_driver_standings.car_number`).
3. Vervang de bestanden in `f1_site` door de bestanden uit dit pakket. Bewaar de bestaande configuratie in `f1_hidden/config.php` en avatars.
4. SQL is niet vereist voor de registratiepagina of SVG-miniaturen; de bestaande tabellen `users` en `account_tokens` ondersteunen deze functies al.
5. Controleer de historische jaren 2021, 2022, 2025 en 2026; test de gebruikerregistratie en controleer op mobiel de circuitminiaturen.

## Circuitlayouts en licentie

De 24 circuitafbeeldingen zijn SVG's uit het open-sourceproject **f1db/f1db** en worden **via jsDelivr** van de publieke GitHub-repository geladen. `f1db/f1db` is beschikbaar onder **Creative Commons Attribution 4.0 (CC BY 4.0)**. Bron: https://github.com/f1db/f1db en licentie: https://github.com/f1db/f1db/blob/main/LICENSE. De afbeeldingen zijn niet in het ZIP-bestand gekopieerd; voor weergave is toegang tot `cdn.jsdelivr.net` nodig. Circuits kunnen na een externe update van layout veranderen, omdat bronbranch `main` wordt gebruikt. De website heeft een eigen SVG-reserveafbeelding bij netwerkproblemen.

## Teststatus

Het pakket is op structuur, aantal rondes, SQL-inhoud en PHP-referenties statisch gecontroleerd. Er is in deze werkomgeving geen PHP/MySQL-runtime en geen toegang tot de externe CDN-afbeeldingen beschikbaar. De database, SMTP-verzending, afbeeldingen en de feitelijke browserweergave moeten op hosting worden getest.
