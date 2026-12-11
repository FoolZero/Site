# F1 Voorspellingen 2027 — versie 12

Volledige website op basis van versie 11, met de donkerblauwe/rode vormgeving. De publiek toegankelijke map `f1_site` en de privémap `f1_hidden` moeten **naast elkaar** staan. Het standaardadres in `f1_hidden/config.php` is `https://f1.baan8.nl`.

## Wijzigingen

1. Kalender: live zoeken op land/Grand Prix/circuit, accent-insensitief; de CSS respecteert nu ook daadwerkelijk `hidden`. De Sprintfilter blijft werken. Bij nul treffers verschijnt een duidelijke melding.
2. Beheer → Resultaten: knop **Uitslag automatisch ophalen** zonder een handmatig in te voeren URL. De functie zoekt na de geplande race in de officiële Formula1.com resultatenindex het race-ID en gebruikt dit voor het gekozen onderdeel. De HTML wordt via het bestaande AI-proces verwerkt tot een **voorstel**. De beheerder controleert alle posities en bevestigt expliciet voordat de database wordt bijgewerkt. Alleen `formula1.com`/`www.formula1.com` via HTTPS zijn toegestaan. De handmatige officiële resultatenlink blijft beschikbaar als fallback. Een exact racebegin (`race_start_at`) geeft toegang drie uur later; als de starttijd ontbreekt wordt pas de dag na `weekend_end` import toegestaan. De echte uitslag moet gepubliceerd zijn en de officiële website moet het uitlezen toestaan; beide zijn extern afhankelijk.
3. Deelnemerspunten: elke goed voorspelde top-driecoureur levert 1 basispunt op; bij exact juist voorspelde **P1 komt 3**, **P2 komt 2**, **P3 komt 1** bonuspunt(en) bij. Maximaal 9 coureurspunten per onderdeel. Teampunten blijven ongewijzigd (1 per team op exact de juiste plaats). Maximaal 21 per normaal weekend en 42 bij sprintweekenden.
4. Puntentelling-scherm bevat de nieuwe regels, een voorbeeld per positie, maximale weekendscore en uitleg over deadlines.
5. Deelnemers → Voorspellingen: deelnemerskaarten staan verticaal onder elkaar en tonen coureurs én teams, ook bij al gesloten weekenden.
6. Voorspellen: raceweekenden waarvan de voorspeldeadline is verstreken staan niet meer in het keuzemenu. Een directe POST naar een gesloten race wordt geweigerd; tijdens opslaan blijft de server-side deadlinecontrole bestaan. Als een administrator de deadline opnieuw openstelt, verschijnt het weekend weer.
7. Beheer → Resultaten bevat een knop **Alle deelnemerspunten opnieuw berekenen**, nodig om bestaande opgeslagen ranglijsten naar het nieuwe systeem te brengen.

## Upgrade van versie 11 (gegevens behouden)

1. Maak eerst een back-up van de MySQL-database `db_f1`, de publieke site en de map `f1_hidden`.
2. Upload alle bestanden uit `f1_site/` en vervang de versie-11 bestanden. Houd `f1_hidden/config.php` en bestaande private bestanden intact. **Voor v11 → v12 is geen SQL-migratie nodig**: de tabellen en kolommen blijven identiek.
3. Controleer dat het adres in de bestaande private configuratie staat op `https://f1.baan8.nl`. Configureer een eigen OpenAI API-sleutel voor AI-import indien dit nog niet is gebeurd. De bestaande SMTP-instellingen blijven behouden.
4. Open **Beheer → Resultaten** en klik één keer op **Alle deelnemerspunten opnieuw berekenen**. Hierdoor worden bestaande punten opnieuw opgebouwd op basis van de originele voorspellingen en daadwerkelijke uitslagen. Dit verandert geen voorspellingen of uitslagen.
5. Test de racezoekfunctie, filter, deelnemersoverzicht, deadline-override en automatische import op een afgeronde race (zodra een 2027-resultaat bestaat). Controleer de invoer voordat deze wordt opgeslagen.

Voor een **nieuwe installatie** staat het originele volledige script in `f1_hidden/database/install_complete.sql`, inclusief historische standen. **LET OP:** dit script bevat `DROP DATABASE IF EXISTS db_f1` en wist een bestaande installatie. Nooit gebruiken als upgrade.

## Randvoorwaarden en controle

PHP 8.1+, MySQL 8+, PDO MySQL; voor de import PHP cURL, DOM en mbstring, een API-sleutel met budget, internettoegang tot Formula1.com en api.openai.com. Een externe site kan de HTML of linkstructuur wijzigen of scraping blokkeren; in dat geval verschijnt een fout en blijft handmatige invoer beschikbaar. Er is **geen** live verbinding met Cloud86 gebruikt en de gepubliceerde site op f1.baan8.nl is **niet** gewijzigd. De broncode en pakketstructuur zijn statisch gecontroleerd; er was geen PHP/MySQL-runtime beschikbaar voor eindtests. Tests kunnen op hosting worden uitgevoerd met `php tests/logic_tests.php`.
