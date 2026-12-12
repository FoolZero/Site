# F1 Voorspellingen 2027 — versie 19

Dit is een **upgradepakket op basis van versie 18**, met de publieke map `f1.baan8.nl/` en de privémap `f1_hidden/` als onderling naast elkaar gelegen mappen.

## Wijzigingen

- **Coureurnamen:** Wikipedia-links blijven klikbaar in een nieuw tabblad, maar zonder onderstreping, ook bij hover en na bezoek. Onbekende Wikipedia-artikelen blijven niet-klikbare tekst.
- **Beheer → Testfuncties:** afzonderlijk beheer-tabblad, alleen bereikbaar voor administrators. De bestaande knoppen voor dummyvoorspellingen, dummyscores, dummyuitslagen en het met twee prompts beveiligde resetten staan erin. In een gewone productieconfiguratie blijven knoppen zichtbaar maar *uitgeschakeld*. Voor het activeren is `testing.enabled = true` nodig in een **afzonderlijke testomgeving**. De server controleert admins, CSRF en testmodus onafhankelijk van de UI.
- **Privéconfiguratie:** het installatiesjabloon heet nu `f1_hidden/config_example.php`. `f1_hidden/config.php` wordt niet meer in ZIP-builds geleverd. Bestaande installaties houden hun eigen actieve `config.php`. De PHP-code blijft `../f1_hidden/config.php` laden.
- **Alle ranglijsten:** vaste, gecentreerde positiecel voor medailles en numerieke posities, o.a. de homepage, Historie, Seizoen 2027, deelnemersranglijst en beheer.
- **Beheer → Changelog:** knop om *alle* logregels als UTF-8 CSV met Excel-compatibele scheiding en veilig ge-escapete waarden te exporteren. Een tweede actie verwijdert logregels ouder dan 90 dagen, ouder dan 180 dagen, of alle logregels. Opschonen vereist het exacte woord `OPSCHONEN`, een geldige sessie, CSRF en een administrator; opschoningen worden opnieuw gelogd. De pagina toont de 250 meest recente regels; export bevat de volledige tabel.

## Update zonder gegevensverlies

1. Maak een back-up van de hele website, de MySQL-database `db_f1` en de **bestaande** privémap inclusief `f1_hidden/config.php`.
2. Werk alleen de inhoud van `f1.baan8.nl/` bij. Voeg desgewenst `f1_hidden/config_example.php` en README-documentatie toe, maar overschrijf of verwijder **nooit** je bestaande `f1_hidden/config.php`.
3. Alleen bij een nieuwe installatie: kopieer `config_example.php` naar `config.php` en vul de echte gegevens in. Plaats de privémap buiten de publieke documentroot.
4. Voer bij een upgrade **geen** `install_complete.sql` uit. Van v18 naar v19 is geen SQL-migratie nodig. Vernieuw de browsercache na upload.
5. Controleer de changelogacties eerst op een testdatabase. Export en opruimen kunnen gegevens verwerken/verwijderen en zijn niet op de live Cloud86-installatie getest.

## Controles

- `node tests/v19_source_checks.js`, `node tests/v18_source_checks.js`, `node tests/v17_source_checks.js`, `node tests/v16_regression.js`, `node tests/v15_ui_test.js`.
- PHP 8.1+ syntax-/logische tests en de echte MySQL-handeling moeten op een omgeving met PHP/MySQL worden uitgevoerd.
