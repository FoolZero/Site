# F1 Voorspellingen 2027 — versie 25

Gebaseerd op het volledige installatiepakket van versie 24. De bestaande MySQL-database `db_f1`, rollen, voorspellingen, resultaten, ranglijsten en administratie blijven behouden.

## Wijzigingen

1. **Kalender → ingevoerde uitslagen:** bij **Race** en **Sprintrace** staat nu **Punten** in plaats van **Status**. De getoonde kampioenschapspunten per coureur volgen de bestaande puntentabellen voor race/sprint én de bij de race ingestelde puntenfactor (100%, 50% of 0%). Voor volledig ingevoerde onderdelen krijgen niet-geklasseerde coureurs 0 punten. Bij een onvolledige uitslag verschijnt `–`, omdat die nog geen kampioenschapspunten oplevert. Bij **Kwalificatie** en **Sprintkwalificatie** worden **noch Status noch Punten** getoond.
2. **Kalender:** onderaan de pagina staat de knop **↑ Terug naar boven**. De knop gebruikt een normale ankerlink en werkt ook zonder JavaScript; vloeiend scrollen wordt alleen gebruikt als de browser dat toestaat.
3. **Deelnemers → Voorspellingen deelnemers:** direct onder de titel staat in dezelfde letterfamilie/stijl de locatie (`land · circuit`) van de eerstvolgende race waarvan de voorspellingsperiode nog open is. De keuze gebruikt dezelfde deadline- en administratoroverride-logica als Voorspellen. Als alle races afgesloten zijn, wordt er geen locatie getoond.

## Bestaande installatie upgraden van v24

1. Maak vooraf een back-up van de publieke website, `db_f1` en de privémap inclusief uploads.
2. Upload de vernieuwde bestanden uit `f1.baan8.nl/`. Functioneel gewijzigd zijn `calendar.php`, `participants.php` en `assets/style.css`.
3. **Behoud** de werkelijke `../f1_hidden/config.php`, uploads, logs en sessies. Gebruik het meegeleverde `config_example.php` niet om de productieconfiguratie te overschrijven.
4. Ververs de browsercache en controleer op de hosting de Kalender met een volledig én gedeeltelijk ingevoerde race, sprint en beide kwalificaties, plus de Deelnemers-pagina met open en afgesloten races.

**Geen SQL-migratie nodig.** Voer `install_complete.sql` bij een bestaande installatie **niet** opnieuw uit. Versie 25 is een installatiepakket en is niet automatisch op f1.baan8.nl gepubliceerd.

## Controles

`node --check f1.baan8.nl/assets/app.js` en alle JavaScript-/broncode-regressietests in `tests/*.js`, inclusief `tests/v25_source_checks.js`, zijn uitgevoerd en geslaagd. Deze controles toetsen de conditionele tabelkolom, puntenberekening met factor, ankerlink, volgende open race en het niet meeleveren van de productieconfiguratie. De PHP/MySQL-integratie en browserweergave moeten nog op de hosting worden getest; in de bouwomgeving is geen PHP-runtime of MySQL-server aanwezig.
