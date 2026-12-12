# F1 Voorspellingen 2027 · versie 26

**Actuele upgrade-instructies:** zie `README_V26.md`. De onderstaande tekst beschrijft de eerdere wijzigingen van versie 17; alle bestaande functies uit versie 20 blijven behouden. De voorbeeldconfiguratie staat in `f1_hidden/config_example.php` en moet alleen bij een nieuwe installatie naar `config.php` worden gekopieerd.

Gebaseerd op de volledige versie 16, met behoud van de publieke map `f1.baan8.nl` en de private map `f1_hidden`.

## Nieuwe functies

- Kalender: alleen de eerstvolgende race waarvan voorspellingen open zijn heeft de knop **Voorspellen open**. Niet-afgesloten latere races krijgen **Nog niet beschikbaar voor voorspellen**; server-side blijft de bestaande bescherming gelden.
- Beheer → Resultaten: WCC-punten zonder onnodige decimalen; instelbare kampioenschapspunten voor volledige, ingekorte (50%) of puntloze race. Dit beïnvloedt WDC/WCC-stand, niet het aparte voorspelspel.
- Beheer → Resultaten: een downloadbaar TXT-overzicht van **alle actieve deelnemers**, met expliciete melding **NIET VOORSPELD** als de deelnemer geen inzending heeft. Inclusief coureurs- en constructeurskeuzes.
- Beheer → Resultaten: overzicht van alle actieve deelnemers met hun voorspelpunten voor de gekozen race, aflopend op punten en voorzien van de inzendstatus.
- Testomgeving: testvoorspellingen per gekozen race voor actieve deelnemers, aparte testscores, gegenereerde testuitslagen voor de onderdelen van de in het beheerscherm geselecteerde race en reset van alle voorspellingen/scores. Reset vraagt **twee aparte popups** met exact `OK!`; server valideert beide bevestigingen opnieuw. **Standaard uitgeschakeld**.
- Navigatie: **Seizoen 2027** direct rechts van Kalender, met WDC/WCC, totaalpunten en punten van de laatst afgeronde GP (inclusief sprint van hetzelfde weekend) en de coureurafkortingen. De laatste GP-uitslag toont eveneens afkortingen.
- Alle ranglijsten: gecentreerde positieaanduiding, medailles voor plaatsen 1–3 en nummering daaronder op dezelfde verticale as.

## Upgrade van v16 (geen dataverlies)

1. Maak volledige back-ups van de website en MySQL-database `db_f1`.
2. Voer `f1_hidden/database/upgrade_v16_to_v17.sql` **eenmaal** uit op `db_f1`. De migratie voegt alleen `race_event_factors` toe. Gebruik **niet** `install_complete.sql` voor een bestaande installatie.
3. Upload de vernieuwde bestanden uit `f1.baan8.nl/` en de benodigde nieuwe PHP-bronbestanden. Behoud `f1_hidden/config.php`, uploads, sessies, logs en hostingspecifieke configuratie. De publieke en private map moeten naast elkaar liggen.
4. In een **afzonderlijke testdatabase**, als de testknoppen gewenst zijn: voeg aan de reeds bestaande configuratie-array een key `'testing' => ['enabled' => true]` toe. Op productie niet inschakelen. De meegeleverde voorbeeldconfiguratie bevat de standaard `false`.
5. Controleer de seizoenspagina en de beheerformulieren. Rebuild eventueel de constructeursresultaten van bestaande races via opnieuw opslaan van de uitslag als een historische kortingsfactor wordt ingesteld.

## Tests en beperkingen

`node tests/v17_source_checks.js`, `node tests/v16_regression.js`, `node tests/v15_ui_test.js` en `node --check f1.baan8.nl/assets/app.js` draaien zonder PHP/MySQL en controleren respectievelijk bronstructuur en bestaande UI-verwachtingen. `php tests/logic_tests.php` is bestemd voor een PHP 8.1+ omgeving. Er is **geen PHP/MySQL-runtime beschikbaar** in de huidige omgeving; daarmee zijn de destructieve reset- en dummy-routines niet daadwerkelijk uitgevoerd of live op Cloud86 gevalideerd. Test met een geïsoleerde database alvorens te deployen.

Let op: racefactoren ondersteunen 100%, 50% of 0%; geen volledige FIA-historie voor uiteenlopende gereduceerde-puntenstaffels. Standings gebruiken punten en daarna GP-overwinningen, met alfabetische volgorde als resterende tie-break, niet het volledige FIA-countbacksysteem. Alleen races waarvan het weekend is geëindigd en waarvan het volledige deelnemersveld is ingevoerd, worden meegeteld.
