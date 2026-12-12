# F1 Voorspellingen 2027 — versie 22

Gebaseerd op versie 21, met behoud van de stijl, alle beheertabbladen en `f1_hidden/config_example.php` (niet de actieve `config.php`).

## Seizoen 2027: ingevoerde uitslagen direct zichtbaar

- `Seizoen 2027` toont nu alle opgeslagen resultaten van het seizoen, per race en per onderdeel: sprintkwalificatie, sprintrace, kwalificatie en race. De laatst ingevoerde ronde staat bovenaan. Uitslagen zijn inklapbaar, waarbij de nieuwste ronde openstaat.
- Volledig/onvolledig wordt per onderdeel aangegeven. Ook gedeeltelijk ingevoerde uitslagen zijn leesbaar, maar leveren geen WDC-/WCC-punten op.
- Volledig ingevoerde sprint- en hoofdrace-uitslagen tellen onmiddellijk mee voor WDC en WCC, ongeacht de kalenderdatum. De actieve race kan dus ook vooraf ingevoerde fictieve testuitslagen bevatten: dit is geen bevestiging van officiële F1-resultaten.
- Een volledige uitslag vereist één regel voor elke voor dat seizoen geregistreerde coureur en minimaal geldige, unieke klasseringen 1, 2 en 3. DNS, DNF, DSQ en N/A worden getoond en verdienen geen punten.
- WDC en WCC delen de bestaande puntenverdeling en puntenfactoren, inclusief ingekorte races. Kwalificatie-uitslagen leveren geen kampioenschapspunten op. Kolom `Laatste ronde` betreft de laatste ronde met minstens één volledige, opgeslagen race of sprint.
- De gewone resultateninvoer in `Beheer → Resultaten` blijft werken; de zichtbare seizoensresultaten worden bij ieder paginabezoek uit `race_results` opgehaald. Voor deze wijziging is geen nieuwe databasekolom of migratie nodig.

## Bestanden

- `f1.baan8.nl/includes/season_standings.php`: verwerking opgeslagen resultaten, controle van volledigheid en direct bijgewerkte WDC/WCC-standen.
- `f1.baan8.nl/season.php`: resultatenoverzicht per ronde en onderdeel.
- `f1.baan8.nl/assets/style.css`: weergave van uitklapbare uitslagen.
- `tests/v22_source_checks.js`: codechecks voor koppeling van administratie naar actuele seizoensresultaten.

## Installatie

1. Maak een back-up van de productiedatabase en site.
2. Vervang de genoemde bestanden onder `f1.baan8.nl/` door de bestanden uit het pakket, of upload het hele webdeel met behoud van eigen bestanden en configuratie.
3. Behoud **altijd** de actieve `../f1_hidden/config.php`, uploads, logs en sessies. Voer `f1_hidden/database/install_complete.sql` **niet** opnieuw uit op een bestaande installatie.
4. Vernieuw de browsercache; open `Seizoen 2027`, sla in de testomgeving een volledige race- of sprintuitslag op en controleer direct de WDC-/WCC-punten.

## Verificatie en beperkingen

De bestaande JavaScript-regressie-/broncodechecks (v15–v21) en de nieuwe v22-check zijn lokaal uitgevoerd. Op deze bouwmachine zijn PHP en MySQL niet beschikbaar: PHP-syntaxis-, database- en end-to-end tests moeten op een PHP 8.1+/MySQL-host worden uitgevoerd. De productieomgeving `f1.baan8.nl` is niet aangepast.
