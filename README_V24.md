# F1 Voorspellingen 2027 — versie 24

Gebaseerd op het volledige installatiepakket van v23. Bestaande vormgeving, kalender, voorspellingen, historische resultaten en de 3-lettercodes voor coureurs/constructeurs blijven behouden.

## Gewijzigd

### Beheer → Testfuncties

De algemene knop **Alle voorspellingen en scores resetten** is verwijderd en vervangen door twee afzonderlijke knoppen:

1. **Voorspellingen eerstvolgende open race resetten:** verwijdert uitsluitend alle voorspellingen voor de eerstvolgende race waarvan de voorspellingsperiode nog open is, inclusief gekoppelde coureur-/teamkeuzes en de daarbij horende deelnemersscores. Ingevoerde raceuitslagen blijven staan.
2. **Weekenduitslagen eerstvolgende open race resetten:** verwijdert uitsluitend de opgeslagen uitslagen van sprintkwalificatie, sprintrace, kwalificatie en race van die race, inclusief teamresultaten en de daarvan afhankelijke deelnemersscores. Voorspellingen blijven staan.

De knoppen werken direct bij aanklikken, **zonder extra bevestigingsvenster**. Er is geen herstelactie. Beide acties vereisen nog steeds een aangemelde administrator, een geldig CSRF-token en ingeschakelde testmodus (`testing.enabled`). De doelrace wordt bij uitvoering door de server opnieuw bepaald op basis van de allereerste open voorspellingsperiode in 2027; handmatig geselecteerde andere races hebben geen invloed op resetacties. Als er geen open race is, zijn de knoppen uitgeschakeld. Iedere reset heeft een eigen changelogregistratie.

### Kalender

Een race met minimaal één opgeslagen onderdeel én een **gesloten voorspellingsperiode** is klikbaar, ook als het geplande weekend nog niet verstreken is (bijvoorbeeld bij testuitslagen). De racekaart bevat **Bekijk uitslagen** en leidt naar de resultaten van die Grand Prix. Alle ingevoerde onderdelen verschijnen afzonderlijk. Het raceonderdeel wordt standaard opengeklapt als het is ingevoerd; anders het beschikbare kwalificatie- of sprintonderdeel. De tabellen gebruiken de bestaande drielettercodes voor coureurs en teams en markeren incomplete resultaten. Races met nog open voorspellingen of zonder ingevoerde resultaten zijn niet als uitslag klikbaar.

## Installatie (upgrade vanaf v23)

1. Maak een back-up van website, MySQL-database `db_f1` en uploads voordat je bestanden vervangt.
2. Upload de vernieuwde bestanden uit `f1.baan8.nl/`, vooral `admin.php`, `actions/admin_test_tools.php`, `includes/admin_testing.php`, `calendar.php`, `assets/app.js` en `assets/style.css`.
3. Behoud het bestaande actieve `../f1_hidden/config.php` en de privébestanden buiten de publieke websiteroot. Het pakket bevat uitsluitend `config_example.php`, geen productiegeheimen.
4. Vernieuw je browsercache. Test in een aparte testomgeving met testmodus ingeschakeld en met voorbeelden van open/gesloten races, deels ingevulde uitslagen en sprintweekenden.

**Er is geen SQL-migratie nodig.** Voer op een bestaande database niet `install_complete.sql` uit: dit script is uitsluitend bedoeld voor een schone installatie.

## Verificatie

De JavaScript-syntax- en versiespecifieke broncontroles, inclusief `tests/v24_source_checks.js`, zijn uitgevoerd. De controles valideren de racegebonden SQL-verwijderingen, het verschil tussen de twee knoppen, het ontbreken van bevestigingsvragen, autorisatiecontroles en de uitgelezen kalenderresultaten. Er was geen PHP-runtime of MySQL-server aanwezig om de integratie met de live database te testen. De live website op `f1.baan8.nl` is niet gewijzigd.
