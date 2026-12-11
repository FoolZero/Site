# F1 Voorspellingen 2027 — versie 16

Gebaseerd op de volledige versie 15; alle bestaande PHP-pagina's, historische gegevens, gebruikersbeheer, tests, MySQL-database `db_f1` en private map zijn behouden.

## Nieuw

1. **Kalender:** circuit-SVG's blijven met `object-fit: contain` volledig zichtbaar binnen de begrensde afbeeldingskaart; de informatie blijft onder de afbeelding. De officiële GP-starttijden voor alle 24 races van 2027 worden in **Nederlandse tijd (Europe/Amsterdam, CET/CEST)** getoond, inclusief de Las Vegas-race in Nederland op **zondag 21 november om 05:00 CET**. Tijdbron: [officiële Formule 1-publicatie van 9 december 2026](https://www.formula1.com/en/latest/article/official-grand-prix-start-times-for-2027-f1-season-confirmed.1rQfmyNMmlfKoSXqRXuP6G). Tijden worden in `races.race_start_at` als Nederlandse lokale DATETIME opgeslagen; bestaande tijden worden bij migratie op officiële tijd bijgewerkt.
2. **Beheer → Resultaten:** per race een checkbox **Voorspellingsperiode afgesloten**. Deze wordt automatisch aangevinkt zodra de eerste dag van het raceweekend begint (00:00 Europe/Amsterdam), of zodra een eerdere reeds bestaande deadline is verstreken. Een administrator kan hem handmatig aan- of uitzetten. De knop **Automatische sluiting herstellen** verwijdert de handmatige override (opslag `NULL`); de status wordt dan opnieuw automatisch berekend. Acties gebruiken adminrechten, CSRF-controle, vergrendelde racerecords en auditregistratie.
3. **Voorspellen:** alleen de eerste race op rondevolgorde waarvan de voorspellingen niet zijn afgesloten verschijnt. Opgeslagen voorspellingen zijn nog te wijzigen zolang die race openstaat; direct gefabriceerde POST-verzoeken voor andere races worden geblokkeerd. De server controleert ook bij opslaan (in een transactie) of de betreffende race nog steeds de eerstvolgende open race is.
4. **Ranglijsten:** goud/zilver/brons-emoji voor positie 1, 2 en 3, gevolgd door vetgedrukte bijbehorende rijgegevens. Toegepast in seizoenranglijst, vorige-seizoenstand op Home, historische WDC/WCC-standen, constructeurstand in Beheer en laatste-GP-deelnemersrangschikking. Andere posities blijven numeriek. Medailles hebben toegankelijke labels.

## Upgrade vanaf v15 (bewaar de gebruikersgegevens!)

1. Maak een back-up van de hele publieke site en de productiedatabase `db_f1` en de private map `f1_hidden`.
2. **Voer één keer** `f1_hidden/database/upgrade_v15_to_v16.sql` uit op de **bestaande** `db_f1` (met de juiste database geselecteerd). Hierdoor ontstaat één nieuwe nullable kolom `races.prediction_closed_override` en worden de 24 officiële GP-starttijden ingevuld. De bestaande voorspellingen, scores, historie en gebruikers blijven onaangetast.
3. Upload de **inhoud** van `f1.baan8.nl/` naar de bestaande documentroot; behoud de bestaande `../f1_hidden/config.php`, uploads, logs, sessies en eventuele hostingspecifieke configuratie. De publieke map en `f1_hidden` moeten naast elkaar staan, niet in elkaar.
4. Vernieuw eventuele PHP-opcache en browsercache. Test Kalender, Beheer → Resultaten (aan/uit/reset), Voorspellen met normale gebruiker, Home, Ranglijst en Historie.

**Nooit** `f1_hidden/database/install_complete.sql` uitvoeren op een bestaande productie-installatie: dat script begint met `DROP DATABASE IF EXISTS db_f1` en wist de bestaande gegevens. Het is alleen bestemd voor een nieuwe, lege installatie. De v16-upgrade gebruikt uitsluitend `upgrade_v15_to_v16.sql`.

## Testen en beperkingen

- `node tests/v15_ui_test.js`, `node tests/v16_regression.js`, `node --check f1.baan8.nl/assets/app.js` en afzonderlijke controle van alle 24 tijdzoneconversies geslaagd.
- `php tests/logic_tests.php` test ook handmatige en automatische sluiting en de exclusieve eerstvolgende race, maar vereist PHP 8.1+ en mbstring. Een PHP-executable en MySQL-server zijn niet aanwezig in deze ontwikkelomgeving. Live PHP/MySQL-integratie en deployment naar Cloud86 zijn niet uitgevoerd.
- De raceafbeeldingen komen nog steeds van de externe F1DB CDN. Bij niet-beschikbaarheid wordt de meegeleverde placeholder getoond. De site vereist netwerktoegang tot de CDN voor de echte afbeeldingen.
