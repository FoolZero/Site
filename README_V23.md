# F1 Voorspellingen 2027 — versie 23

Vervolg op het volledige installatiepakket van v22. De donkerblauwe/rode layout, administratie, voorspellingen en historie blijven aanwezig.

## Wijzigingen

1. **Kalender → afgeronde Grands Prix**: na het einde van een raceweekend wordt de Grand Prix selecteerbaar onder de aankomende racekaarten. Kies de afgeronde ronde en klik **Toon uitslagen**. De gegevens komen rechtstreeks uit de opgeslagen `race_results`-tabel: sprintkwalificatie, sprintrace, kwalificatie en hoofdrace, voor zover ingevoerd. Ook onvolledige uitslagen worden als zodanig weergegeven. Lege ronden tonen een duidelijke melding. De eerstvolgende Grand Prix blijft goud gemarkeerd.
2. **Uitslagen → coureurafkortingen**: de uitslagtabellen in Kalender en Seizoen 2027 en de laatste-race-uitslag en voorspellingen op Home, Voorspellen en Deelnemers tonen drielettercodes (zoals VER, NOR en HAM) in plaats van volledige coureurnamen. De volledige naam is via een tooltip op de uitslagtabellen zichtbaar.
3. **Constructeurafkortingen**: unieke drielettercodes voor de elf teams: Mercedes MER, Ferrari FER, Red Bull Racing RBR, McLaren MCL, Racing Bulls RBU, Alpine ALP, Haas F1 Team HAA, Audi AUD, Williams WIL, Aston Martin AMR en Cadillac CAD. De codes verschijnen in kalenderuitslagen, seizoensuitslagen, home-uitslagen, Deelnemers en het WCC-klassement. De teamnaam en teamkleur blijven behouden in de klassementen.

De kalender selecteert een race pas als `weekend_end` om 23:59:59 (Europe/Amsterdam) voorbij is. Het is de kalenderdatum, niet een ingevuld testresultaat of afgesloten voorspeldeadline, die bepaalt of een race afgerond is. Opgeslagen testresultaten zijn niet automatisch officiële F1-resultaten.

## Installatie bij bestaande v22-website

1. Maak een volledige back-up van de website en de MySQL-database `db_f1`.
2. Voer **eenmalig** `f1_hidden/database/upgrade_v22_to_v23.sql` uit op `db_f1`. De migratie voegt `teams.abbreviation` toe en vult de elf bestaande teams in. Voer niet `install_complete.sql` uit op een bestaande database: dit script verwijdert de database.
3. Upload de bijgewerkte bestanden in `f1.baan8.nl/` (met name `calendar.php`, `season.php`, `participants.php`, `index.php`-afhankelijke include `includes/prediction_recap.php`, `includes/season_standings.php`, `includes/functions.php` en `assets/style.css`). Alle overige bestanden zijn in het volledige ZIP-pakket opgenomen.
4. Behoud het bestaande actieve bestand `../f1_hidden/config.php` en de mappen voor uploads, logs en sessies. Maak de map `f1_hidden` **niet** publiek toegankelijk.
5. Vernieuw de browsercache. Controleer de kalender na een afgeronde ronde en de WCC-afkortingen, bij voorkeur eerst in een testomgeving.

**Schone installatie:** `f1_hidden/database/install_complete.sql` bevat de nieuwe codes al. Gebruik het uitsluitend voor een nieuwe, lege installatie. Voer in dat geval de v22→v23-migratie niet uit.

## Verificatie

De bestaande JavaScript-codechecks en `tests/v23_source_checks.js` controleren structuur, datakoppelingen, weergave en alle elf codes. PHP/MySQL-integratie en de live website moeten na installatie op de hosting worden getest. De productieomgeving wordt door dit pakket niet gewijzigd.
