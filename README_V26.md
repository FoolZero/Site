# F1 Voorspellingen 2027 — versie 26

Gebaseerd op het volledige installatiepakket van versie 25. Dit is een gerichte tekst- en navigatieaanpassing; alle bestaande functies voor de kalender, voorspellingen, gebruikers, uitslagen, scores, administratie en database blijven behouden.

## Wijzigingen

1. **Deelnemers → koptekst**: de titel luidt nu alleen **Voorspellingen**. Daaronder staat op een afzonderlijke regel **alleen het land** van de eerstvolgende race waarvan de voorspellingsperiode niet is afgesloten. Het land staat in dezelfde rode accentkleur als voorheen het woord **deelnemers** (`--red2`). De regel gebruikt dezelfde letterstijl als de titel. De bestaande functie `next_predictable_race()` houdt rekening met de datum en administratoroverrides. Wanneer geen voorspelling meer openstaat, wordt er geen land getoond.
2. **Hoofdmenu**: voor aangemelde gebruikers staat **Voorspellen** nu onmiddellijk links van **Profiel**. De overige menu-items blijven behouden.

## Upgrade van v25

1. Maak vooraf een back-up van de publieke site en eventuele eigen aanpassingen. De database hoeft voor deze release niet te worden aangepast.
2. Upload de gewijzigde bestanden uit `f1.baan8.nl/`: `participants.php`, `includes/header.php` en `assets/style.css`.
3. Behoud `../f1_hidden/config.php`, uploads, logs, sessies en bestaande serverconfiguratie. De meegeleverde `config_example.php` is alleen een voorbeeld.
4. Vernieuw de browsercache en controleer op de hosting de Deelnemers-pagina met een open en een afgesloten race, plus de menunavigatie voor aangemelde gebruikers.

**Geen SQL-migratie nodig** en `install_complete.sql` mag niet opnieuw op een bestaande installatie worden uitgevoerd. Het pakket is niet automatisch op f1.baan8.nl gepubliceerd.

## Controles

Alle JavaScript-broncode- en regressietests (`tests/*.js`) inclusief de nieuwe `tests/v26_source_checks.js`, en `node --check f1.baan8.nl/assets/app.js`, zijn geslaagd. PHP/MySQL-integratie en browserweergave op productie zijn nog niet getest; er is in deze bouwomgeving geen PHP-runtime of MySQL-server aanwezig.
