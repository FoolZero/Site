# F1 Voorspellingen 2027 — versie 13

Dit pakket bouwt voort op de volledige versie 12, met het bestaande ontwerp, de uitslagenmodule, de scorelogica, de 2027-kalender en het MySQL-schema `db_f1`.

## Nieuwe functies

- **Voorspellen en kalender:** zodra voor een race een volledige geklasseerde top 3 van de Grand Prix in `db_f1` beschikbaar is, wordt het laatst beschikbare raceweekend getoond met de vastgelegde uitslagen per compleet onderdeel. De winnaar(s) van dat raceweekend zijn deelnemers met de hoogste berekende punten voor die ronde. Ook gelijke eindstanden worden getoond, elk met de oorspronkelijke voorspellingen. Exact correcte coureur- en teamposities worden **groen**; een coureur die wél in de top 3 voorkomt maar op de verkeerde positie staat wordt **goud**. Teams tellen alleen bij exact de juiste positie. Nog niet afgeronde onderdelen krijgen geen markering. De uitslag en winnaars zijn zichtbaar op **Voorspellen** en, voor ingelogde deelnemers, op **Kalender**; bij ontbreken van uitslagen blijft het blok verborgen.
- **Bestandsstructuur:** de publieke website staat in de map `f1.baan8.nl` in plaats van `f1_site`. `f1_hidden` staat ernaast en blijft buiten de webroot. De configuratie-URL blijft `https://f1.baan8.nl`.
- **Kalenderzoekfunctie:** zoekt live op land, Grand Prix-naam of circuitnaam. Hoofdletters, accenten, spaties en meerwoordige zoektermen worden verwerkt. Het Sprintfilter werkt samen met de zoekfunctie. Bij geen treffers volgt een melding.
- **Profiel en registratie:** voornaam en achternaam zijn verplicht, tussenvoegsel is optioneel. De weergavenaam wordt samengevoegd als `voornaam [tussenvoegsel] achternaam`. Ook in Beheer → Gebruikers zijn deze velden beschikbaar. Oudere accounts behouden hun oude weergavenaam zolang ze de velden niet invullen.

## Upgrade van v12 naar v13 op Cloud86

1. **Maak eerst back-ups** van de bestaande database `db_f1`, de publiek gehoste bestanden en de privémap `f1_hidden`, inclusief avatars en configuratie.
2. Voer **eenmalig** `f1_hidden/database/upgrade_v12_to_v13.sql` uit op de **bestaande database**. Deze upgrade voegt uitsluitend `first_name`, `middle_name`, `last_name` toe en laat bestaande data en `display_name` intact. Herhaald uitvoeren geeft een duplicate-column-fout.
3. Upload de inhoud van de map **`f1.baan8.nl/`** naar de documentroot van `https://f1.baan8.nl`. Als je hosting de documentroot als `f1.baan8.nl` noemt, vervang dan de inhoud ervan; maak **niet** per ongeluk een extra geneste submap aan. De map `f1_hidden/` moet er als **sibling buiten de publieke documentroot** naast staan, zoals voorheen.
4. **Vervang de actieve privéconfiguratie niet** door het voorbeeld in dit pakket. Behoud `f1_hidden/config.php`, sessies, uploads en de ingestelde database-, e-mail- en API-sleutels. Upload het nieuwe migratiescript apart naar een veilige locatie als je het op de server wilt bewaren.
5. Test na het uploaden: Profiel en registratie (met en zonder tussenvoegsel), kalender zoeken (land, circuit, race) en Sprintfilter. Maak een gecontroleerde testuitslag voor een afgesloten weekend en bereken punten via Beheer → Resultaten om de winnaar(s) en groene/gouden markeringen te controleren.

**Nooit `f1_hidden/database/install_complete.sql` importeren bij een upgrade**: dit nieuwe-installatiescript bevat `DROP DATABASE IF EXISTS db_f1` en zou de gegevens wissen.

## Nieuwe installatie

Alleen voor een geheel nieuwe omgeving is `f1_hidden/database/install_complete.sql` geschikt; het schema omvat de nieuwe naamvelden. Stel vervolgens de privéconfiguratie veilig in en wijs de documentroot naar `f1.baan8.nl/`.

## Randvoorwaarden en status

PHP 8.1+ met PDO MySQL en mbstring, MySQL 8+, HTTPS. Voor externe uitslagenimports gelden de bestaande v12-vereisten. Voor de winnaarsvergelijking moeten officiële uitslagen en (automatisch herberekende) deelnemerspunten in `db_f1` zijn opgeslagen. De nieuwe functionaliteit is **niet live op Cloud86 geïnstalleerd**; de PHP/MySQL-flow moet na deployment op de hosting worden getest. De bron is gecontroleerd, en de JavaScript-zoekfunctie is lokaal getest. Zonder een PHP-runtime kan `php tests/logic_tests.php` hier niet worden uitgevoerd.
