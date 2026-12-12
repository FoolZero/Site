# F1 Voorspellingen 2027 — versie 20

Compleet upgradepakket op basis van versie 19, voor `https://f1.baan8.nl`. De openbare map is `f1.baan8.nl/`. De map `f1_hidden/` moet er als **zuster-directory buiten de documentroot** naast staan.

## Wijzigingen

1. **Coureurnamen en URL's:** globale linkstijlen zonder onderstreping, ook na bezoek, bij aanwijzen en bij toetsenbordfocus. Wikipedia-links behouden hun bestaande opmaak en openen in een nieuw tabblad waar beschikbaar.
2. **Beheer:** de tabbladen Resultaten, Gebruikers, Externe data & e-mail, Changelog en Testfuncties zijn zichtbaar voor ingelogde administrators. Testfuncties blijven standaard uitgeschakeld en kunnen alleen in een aparte testomgeving worden geactiveerd via `testing.enabled = true` in de actieve private configuratie. De POST-handler controleert de adminrol, CSRF en testmodus onafhankelijk van de knoppen.
3. **Configuratie:** het pakket bevat uitsluitend `f1_hidden/config_example.php`; de applicatie laadt nog steeds `../f1_hidden/config.php`. Een actieve configuratie wordt nooit meegeleverd of overschreven.
4. **Ranglijsten:** vaste breedte en uitlijning voor medailles (plaatsen 1 t/m 3) en gecentreerde positienummers op de overige plaatsen.
5. **Beheer → Externe data & e-mail → E-maillog:** knoppen voor export van *alle* e-maillogrecords als UTF-8 CSV en het verwijderen van records ouder dan 90 dagen, ouder dan 180 dagen of alle records. Op de pagina blijven de 20 nieuwste regels zichtbaar. Export is voorzien van Excel-compatibele UTF-8 BOM, puntkomma's en afscherming tegen CSV-formule-injectie. Opschonen vereist exacte invoer van `OPSCHONEN`, een administrator, POST en een geldige CSRF-token. Opschoonacties worden in de afzonderlijke beheerschangelog vastgelegd. De CSV-export verandert geen databasegegevens.

## Veilige upgrade vanaf versie 19

1. Maak een back-up van de website, de productie-MySQL-database `db_f1` en de privémap `f1_hidden/`, inclusief **de bestaande `config.php`**, uploads, sessies en logs.
2. Upload uitsluitend de bijgewerkte **inhoud** van `f1.baan8.nl/` naar de bestaande publieke site. Voeg het nieuwe bestand `actions/admin_mail_log.php` toe.
3. **Behoud** de aanwezige actieve `../f1_hidden/config.php` en de huidige database. Kopieer `config_example.php` uitsluitend bij een volledig nieuwe installatie, nooit over de bestaande configuratie. De privémap mag niet als documentroot worden ingesteld.
4. **Geen SQL-migratie nodig.** Voer `install_complete.sql` niet uit op een bestaande database; dat kan gegevens wissen. Vernieuw de browsercache na upload.
5. Gebruik eerst een aparte testomgeving voor het opschonen van logs en voor de gevaarlijke dummy-/resetfuncties. Testmodus hoort in productie uit te staan.

## Controle

Uitvoerbaar zonder PHP: `node tests/v20_source_checks.js`, `node tests/v19_source_checks.js`, `node tests/v18_source_checks.js`, `node tests/v17_source_checks.js`, `node tests/v16_regression.js`, `node tests/v15_ui_test.js`, `node --check f1.baan8.nl/assets/app.js`. De code is aan broncodecontroles onderworpen; echte PHP-runtime-, database-, SMTP- en browserproeven op Cloud86 moeten op de host of een vergelijkbare testomgeving plaatsvinden.
