# F1 Voorspellingen 2027 — versie 18

Voortbouwend op het volledige v17-pakket. Zowel `f1.baan8.nl/` (publiek) als `f1_hidden/` (privé) blijven in dezelfde structuur staan.

## Wijzigingen

1. **Wikipedia bij coureurs**: de namen in de WDC-standen van Seizoen 2027 én Historie zijn klikbaar als er een Wikipedia-artikel bekend is. De uitslag van de laatste GP gebruikt dezelfde links. Links openen Wikipedia in een nieuw tabblad (`target="_blank"` plus `rel="noopener noreferrer"`). De lettervorm, grootte, kleur en opmaak blijven identiek op normaal, hover, focus en bezocht. Als geen artikel bevestigd kan worden, blijft de naam normale tekst. De 22 coureurs in de voorgevulde 2027-line-up hebben bekende artikelen; historische coureurs worden in batches tegen de Wikipedia API geverifieerd en 30 dagen privé gecachet. Internettoegang vanuit de PHP-host is nodig om onbekende namen te verifiëren. Niet gevonden pagina's worden niet gelinkt.
2. **WCC automatisch berekend**: per race levert elke geklasseerde coureur de gebruikelijke GP-punten op voor P1–P10 (25, 18, 15, 12, 10, 8, 6, 4, 2, 1), ongeacht zijn teamgenoot. De constructeurscore per onderdeel is de som van alle bij het team ingedeelde coureurs; Norris P2 (18) plus Piastri P5 (10) geeft bijvoorbeeld 28 punten voor McLaren. Voor sprintraces geldt P1–P8 (8, 7, 6, 5, 4, 3, 2, 1). Geen punten buiten de puntengrens of voor DNS/DNF/DSQ. Bestaande 0%, 50% of 100% puntenfactoren worden op de individuele coureurscores toegepast voordat de teamsom wordt bepaald. Hetzelfde gedeelde puntenmodel wordt gebruikt in het opgeslagen constructeursklassement en de seizoens-WDC/WCC-standen.
3. **Beheer → Resultaten**: de berekening wordt in de hulptekst uitgelegd. Na opslaan van een volledige race- of sprintuitslag wordt het klassement opnieuw opgebouwd.

## Bestaande installatie upgraden

1. Maak een back-up van de website en `db_f1`.
2. Zorg dat de **v17-databasestructuur** al aanwezig is (inclusief `race_event_factors`). Bij een installatie op v16 eerst `f1_hidden/database/upgrade_v16_to_v17.sql` uitvoeren.
3. Upload alle bestanden uit `f1.baan8.nl/`, vooral de nieuwe `includes/wikipedia.php`, `includes/championship_points.php` en de vernieuwde PHP/CSS-bestanden. `f1_hidden/` blijft **buiten** de publieke webroot, als map naast `f1.baan8.nl/`.
4. **Behoud** de werkelijke `f1_hidden/config.php`, gebruikersbestanden, sessies, logs en de bestaande database. Maak `f1_hidden/cache/` optioneel beschrijfbaar voor de webserver (alleen om Wikipedia-verificaties te onthouden). Deze map wordt zo nodig automatisch aangemaakt; bij ontbrekende schrijfrechten werken de links nog, maar blijft de cache niet bewaard.
5. Er is **geen nieuwe SQL-migratie** nodig van v17 naar v18. Voor oude ingevoerde resultaten die nog niet met het huidige puntensysteem zijn opgebouwd: open Beheer → Resultaten, sla iedere relevante race-/sprintuitslag opnieuw op, zodat de opgeslagen `team_event_results` worden ververst.
6. Gebruik `f1_hidden/database/install_complete.sql` **niet** bij een upgrade; dat script maakt de database opnieuw aan.

## Testen

- `node tests/v18_source_checks.js`: controles op nieuwe link- en puntenstructuur.
- `node tests/v17_source_checks.js`, `node tests/v16_regression.js`, `node tests/v15_ui_test.js`: bestaande regressies.
- `php tests/v18_logic_tests.php` en `php tests/logic_tests.php`: uitvoeren op PHP 8.1+; testen de exacte WCC-voorbeeldberekeningen, de sprintstaffel, fracties en bestaande serverlogica zonder MySQL.

De Node-broncontroles zijn uitgevoerd; een actieve PHP/MySQL-omgeving en live Wikipedia-opvragingen waren in de bouwomgeving niet beschikbaar. Test deze onderdelen op de eigen hosting voor ingebruikname. De website is niet automatisch op f1.baan8.nl geplaatst.
