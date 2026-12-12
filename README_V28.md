# F1 Voorspellingen 2027 — versie 28

Dit upgradepakket bouwt voort op versie 27. De publieke website staat onder `f1.baan8.nl/`; de private configuratie blijft in de naastgelegen `f1_hidden/config.php`. Er is geen SQL-migratie nodig.

## Wijzigingen

1. **Deelnemers + Ranglijst**: het losse menu-item Deelnemers vervalt. Onder Ranglijst staan eerst de huidige stand, daarna de voorspellingen en scores van de laatst afgesloten ronde (aflopend op behaalde punten), daarna een inklapbaar overzicht van de voorspellingen per deelnemer. De eigen inzending is standaard geopend. Oude links naar `participants.php` sturen door naar deze samengevoegde pagina. De tekst **Details** is verwijderd.
2. **Voorspellen**: onder de invoervelden verschijnen de voorspellingen van alle actieve deelnemers voor de eerstvolgende race met open voorspellingen. Het overzicht bevat ook deelnemers die nog niet hebben voorspeld. De landennaam en ronde worden getoond. De keuze-tabel gebruikt de vier kolommen **Onderdeel**, **P1**, **P2**, **P3**, elk precies 25% van de tabelbreedte. Op kleine schermen kan horizontaal worden gescrold; posities en namen staan links uitgelijnd.
3. **Afgesloten race**: de uitslag- en voorspellingenrecap op Ranglijst gaat over de laatst afgesloten voorspellingsperiode; uitslagen en scores die nog niet zijn berekend, worden als ontbrekend weergegeven. Deelnemers met score worden aflopend naar punten getoond, inclusief 0-puntenscores. De vorige-race-weergave is beschikbaar los van de voorspellingen van de eerstvolgende open race.
4. **Beheer → Testfuncties**: de twee resetknoppen gelden nu voor **alle raceweekenden van seizoen 2027**, onafhankelijk van de racekeuze. De knop Voorspellingen verwijdert de voorspellingen plus bijbehorende scores; de knop Weekenduitslagen verwijdert alle coureur- en teamuitslagen, puntenfactoren en bijbehorende scores, maar niet de voorspellingen. Er zijn geen extra bevestigingsdialogen. De actie blijft alleen mogelijk voor administrators met ingeschakelde testmodus, wordt binnen een databasetransactie uitgevoerd en in de changelog geregistreerd. **Deze bewerkingen zijn onomkeerbaar zonder back-up.**
5. **Seizoen 2027**: in zowel WDC als WCC heet de kolom **Vorige** in plaats van **Laatste ronde**.

## Upgrade vanaf versie 27

1. Maak eerst een back-up van de hele website en database `db_f1`. De resets zijn opzettelijk destructief als de testmodus aanstaat.
2. Vervang het bestand `f1.baan8.nl/leaderboard.php`, `participants.php`, `predictions.php`, `season.php`, `admin.php`, `assets/style.css`, `includes/header.php`, `includes/prediction_recap.php`, `includes/prediction_recap_view.php`, `includes/admin_testing.php` en `actions/admin_test_tools.php`.
3. Voeg het nieuwe bestand `f1.baan8.nl/includes/participant_predictions_view.php` toe.
4. Behoud het bestaande `../f1_hidden/config.php` en alle gebruikersuploads, logs, sessies en database-inhoud. De ZIP bevat alleen `f1_hidden/config_example.php` als voorbeeld. Importeer **niet** `install_complete.sql` op een bestaande installatie.
5. Ververs browser- en servercache.

**Geen SQL-migratie nodig.** De ZIP is geen live deployment: upload naar Cloud86 moet afzonderlijk gebeuren. Test de globale reset eerst op een geïsoleerde database met testmodus ingeschakeld.

## Verificatie

- Broncode-regressietest: `node tests/v28_source_checks.js`.
- Ook ongewijzigde onderdelen: `node tests/v16_regression.js`, `node tests/v18_source_checks.js`, `node tests/v19_source_checks.js`, `node tests/v20_source_checks.js`, `node tests/v21_source_checks.js`, `node tests/v22_source_checks.js`.
- Oudere tests voor de losse pagina Deelnemers en voor de vroegere alleen-eerstvolgende-race-reset zijn bewust achterhaald door de nieuwe specificatie.
- PHP-lint, werkelijke databasebewerkingen en browserweergave konden in deze omgeving niet live worden uitgevoerd (geen PHP/MySQL-runtime).
