# F1 Voorspellingen 2027 — versie 15

Gebaseerd op het complete v14-pakket. De donkere F1-stijl, MySQL-database `db_f1`, gebruikersbeheer, administrator, historische standen en de aparte private map zijn behouden.

## Wijzigingen

1. **Voorspellen** — Toon bij de laatste race waarvoor een complete GP-top 3 is ingevoerd alle deelnemers met een voorspelling, met hun totale behaalde punten (of “Punten nog niet berekend”). Bij de afzonderlijke keuzes blijft groen/vet zichtbaar wat goed voorspeld is, inclusief de punten per juiste keuze (coureurs: juiste top drie + positiebonus; teams: exacte positie). Gedeelde winnaars krijgen een label. Op **Deelnemers** wordt bij het openen standaard de laatst beschikbare race getoond en zijn de punten per deelnemer en keuze zichtbaar; bij andere raceweekenden blijven de voorspellingen zoals voorheen zichtbaar.
2. **Laatst beschikbare race-uitslag** — De onderdelen worden in deze volgorde getoond: **Sprintkwalificatie, Sprintrace, Kwalificatie, Race**, met eventueel onder elk onderdeel de bijbehorende teams (alleen waar van toepassing). Deelnemersvoorspellingen gebruiken dezelfde volgorde.
3. **Kalender** — Nieuwe `calendar.php` toont alleen races waarvan het weekend nog niet is geëindigd. Lopende raceweekenden blijven zichtbaar tot 23:59:59 op de laatste dag (Europe/Amsterdam), ook na de voorspeldeadline; de eerstvolgende race blijft gemarkeerd. Circuits krijgen een afbeelding over de volle breedte van het bovenste deel van iedere kaart, met alle race-informatie **onder** de afbeelding. Geen zoek- of sprintfilters.
4. **Home** — `index.php` is nu een aparte startpagina met de oorspronkelijke introductie, de countdown naar de eerstvolgende open voorspeldeadline, de seizoensstatistieken, de opgegeven 2026-eindstand van twaalf deelnemers en (voor ingelogde gebruikers) de laatste race-uitslag en de bijbehorende voorspellingen. Een knop leidt naar **Kalender**. De menubalk bevat **Home** en **Kalender** afzonderlijk; **Historie** blijft rechts vóór aanmelden/uitloggen.

## Upgrade vanaf versie 14

1. Maak een back-up van de productiedatabase en de bestaande publieke en private bestanden.
2. Upload uitsluitend de inhoud van `f1.baan8.nl/` naar de bestaande documentroot van `https://f1.baan8.nl`, inclusief het nieuwe `calendar.php`, en vervang de bestaande PHP, CSS en includes.
3. **Bewaar** je bestaande `../f1_hidden/config.php`, gebruikersuploads, sessies, logs en gegevens. `f1_hidden` staat naast de publieke map en niet eronder.
4. **Geen SQL-migratie nodig** voor de upgrade. Draai `f1_hidden/database/install_complete.sql` **niet** op productie; het bestand begint met `DROP DATABASE IF EXISTS db_f1` en vernietigt bestaande gegevens.
5. Vernieuw eventuele browser-/servercache. Open Home, Kalender en (ingelogd) Voorspellen/Deelnemers om de weergave en toegang te controleren.

## Teststatus en beperkingen

- `node tests/v15_ui_test.js` controleert de pagina-opbouw, navigatie, filtering, afbeeldingen en scoreweergave. `node --check f1.baan8.nl/assets/app.js` controleert JavaScript-syntaxis.
- De v14 UI-test (met de oude kalender als startpagina) staat ter documentatie in `tests/archive` en is door de nieuwe paginaverdeling niet meer van toepassing.
- `tests/logic_tests.php` bevat de bestaande tests voor scores, deadlines en validaties, uit te voeren met PHP 8.1+ en mbstring. PHP en een MySQL-testdatabase zijn in deze ontwikkelomgeving niet aanwezig; integratietests en live deployment op Cloud86 zijn **niet** uitgevoerd.
- De puntentotalen lezen `participant_scores`, zoals berekend door de bestaande admin-resultatenverwerking. Indien na het invoeren van uitslagen scores ontbreken, gebruik in het beheerscherm de bestaande functie **Alle deelnemerspunten opnieuw berekenen**. Er worden geen uitslagen of scores verzonnen.
- De circuitafbeeldingen worden zoals in v14 vanaf de externe f1db CDN geladen; bij een laadfout verschijnt een standaardafbeelding.
