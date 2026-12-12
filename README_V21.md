# F1 Voorspellingen 2027 — versie 21

Volledig installatiepakket en veilige code-upgrade op basis van versie 20. De documentroot is `f1.baan8.nl/`, met `f1_hidden/` als zuster-directory **buiten** de documentroot.

## Wijzigingen

1. **Beheer → Resultaten:** bij openen zonder `race_id` wordt de eerstvolgende race geselecteerd waarvan de voorspellingen nog openstaan. Zowel de automatische sluiting (start raceweekend/deadline) als de handmatige administratoroverride wordt gerespecteerd. Een expliciet gekozen race blijft geselecteerd.
2. **Beheer → Testfuncties:** dezelfde standaardselectie, inclusief handmatige overrides. De gekozen race wordt meegenomen bij het wisselen tussen de tabs Resultaten en Testfuncties.
3. **Testfuncties:** vier opties naast elkaar op brede schermen, twee per rij op middelgrote schermen en één per rij op mobiel. De knoppen zijn beter leesbaar en hebben geen `Dummy` in de tekst.
4. **Testuitslagen voor de race:** de bestaande serveractie genereert fictieve uitslagen en herberekent voorspelscores nu voor de **geselecteerde** 2027-race, in plaats van zelf altijd het eerstvolgende raceweekend te kiezen. Niet-sprintweekenden krijgen kwalificatie en race; sprintweekenden ook sprintkwalificatie en sprintrace. Bestaande resultaten kunnen worden overschreven.
5. Als geen enkele voorspellingsperiode meer open is, verschijnt bij standaardselectie het eerstvolgende nog lopende raceweekend. Na het seizoen valt de selectie terug op de laatste race, niet op de eerste.

## Upgrade vanaf versie 20

1. Maak een back-up van de website en de bestaande MySQL-database `db_f1`, en bewaar de huidige private map `f1_hidden/` met `config.php`, uploads, sessies en logs.
2. Plaats de bijgewerkte bestanden in `f1.baan8.nl/`. Voor deze upgrade zijn met name `admin.php`, `includes/functions.php`, `actions/admin_test_tools.php` en `assets/style.css` gewijzigd.
3. Behoud de bestaande database en `../f1_hidden/config.php`. **Geen SQL-migratie nodig.** Voer `f1_hidden/database/install_complete.sql` niet uit op een bestaande installatie.
4. Vernieuw de browsercache om de nieuwe CSS te laden. Test de acties eerst op een afzonderlijke testomgeving en database. `testing.enabled` moet op de productiesite uit blijven; de POST-handler eist administratorrechten, CSRF en ingeschakelde testmodus.

## Controle

- `node tests/v21_source_checks.js`: controles van standaardselecties, behoud van racekeuze, testknoppen, layout en serveractie.
- `node tests/v20_source_checks.js`, `node tests/v19_source_checks.js`, `node tests/v18_source_checks.js`, `node tests/v17_source_checks.js`, `node tests/v16_regression.js`, `node tests/v15_ui_test.js`: regressiecontroles.
- `php tests/logic_tests.php` op een PHP 8.1+-host: gedragscontroles voor standaardselectie en bestaande functies zonder database.

Er is in de bouwomgeving geen PHP-runtime of MySQL-database beschikbaar. De PHP-functietests en echte browser-/databasetests moeten daarom na plaatsing op een geïsoleerde testomgeving worden uitgevoerd; er zijn **geen live wijzigingen** op `f1.baan8.nl` uitgevoerd.