# F1 Voorspellingen 2027 — versie 29

Upgrade op basis van versie 28: punten van **alle voorspellingen** staan voortaan onder **Ranglijst**, niet meer onder **Voorspellen**.

## Wijzigingen

- **Voorspellen** behoudt het invoerformulier en de inklapbare voorspellingen van alle deelnemers voor de eerstvolgende open race. Er worden hier geen individuele punten, puntentotalen of vorige-race-puntenrecap meer getoond. Correctheidsmarkeringen die op uitkomsten/punten zijn gebaseerd verschijnen hier evenmin.
- **Ranglijst** blijft alle seizoen- en rondepunten tonen en toont de punten van alle voorspellingen voor de laatst afgesloten race, aflopend gesorteerd naar punten. De inklapbare deelnemersvoorspellingen voor gekozen eerdere races behouden de individuele punten en de bijbehorende markeringen. Je kunt dus per raceweekend nakijken waar punten zijn verdiend.
- De bestaande berekening, opslag van scores, race- en voorspellingsgegevens en beheerfuncties zijn ongewijzigd.

## Upgraden van versie 28

1. Maak een back-up van de website en `db_f1`.
2. Vervang alleen `f1.baan8.nl/predictions.php` en `f1.baan8.nl/includes/participant_predictions_view.php` uit dit pakket.
3. Behoud het bestaande `../f1_hidden/config.php`, uploads en andere private bestanden. Importeer **geen** `install_complete.sql` bij een upgrade.
4. Vernieuw eventuele browser- of servercache.

Er is **geen SQL-migratie** nodig. Deze ZIP is niet automatisch op f1.baan8.nl gepubliceerd.

## Controle

- `node tests/v29_source_checks.js`
- `node tests/v28_source_checks.js`
- `node tests/v16_regression.js`, `node tests/v18_source_checks.js` t/m `node tests/v22_source_checks.js`

De broncode- en regressiecontroles controleren de weergave en onveranderde scoreberekening. PHP/MySQL en de daadwerkelijke browserweergave op hosting moeten na installatie worden getest; dit pakket bevat geen productiegegevens.
