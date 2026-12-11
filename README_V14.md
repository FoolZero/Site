# F1 Voorspellingen 2027 — versie 14

Deze versie bouwt voort op versie 13, met dezelfde PHP/MySQL-website, donkere F1-vormgeving, racekalender en beveiligde mapindeling.

## Aanpassingen

- **Kalender**: zoek- en Sprintfilters en de bijbehorende JavaScript-functionaliteit verwijderd. Alle races blijven zichtbaar. De eerstvolgende race krijgt een goudkleurige rand en het label **Eerstvolgende race**; de markering blijft staan gedurende het betreffende weekend, ook nadat FP1 of de voorspeldeadline voorbij is. Na zondag 23:59:59 (Europe/Amsterdam) verschuift de markering naar het volgende weekend. Na de laatste race is er geen gemarkeerde race.
- **Navigatie**: Historie staat rechts na de andere navigatieopties, direct vóór Inloggen/Uitloggen (op de ingelogde versie na Beheer).
- **Kalenderintro**: de gevraagde introductietekst en vraag over JIA-President Jack staan zichtbaar bovenaan.
- **Eindstand voorspellingen 2026**: de twaalf opgegeven deelnemers met hun exact opgegeven scores staan als afzonderlijke, vaste rijen op de kalender. Dit is een handmatig aangeleverde eindstand en **geen** live uitslag of wijziging in `db_f1`.
- **Voorspellen**: bij de winnaar(s) van het laatst afgeronde raceweekend wordt iedere juiste keuze groen en vet getoond, inclusief de door die afzonderlijke keuze verdiende punten. Een coureur in de top 3 op de verkeerde plaats verdient 1 punt; exact juiste P1/P2/P3 verdienen respectievelijk 4/3/2 punten. Een team verdient alleen 1 punt bij de juiste plaats. Niet ingevulde of incomplete onderdelen krijgen geen punten of groene markering. De bestaande winnaarsberekening en gedeelde eerste plaatsen blijven behouden.

## Upgrade vanaf v13

1. Maak eerst een back-up van de bestaande MySQL-database `db_f1`, de publiek gehoste bestanden en de beveiligde map `f1_hidden`.
2. Upload de **inhoud** van `f1.baan8.nl/` naar de bestaande publieke documentroot van `https://f1.baan8.nl` en overschrijf alleen de websitebestanden. Verwijder het niet meer gebruikte `assets/calendar.js` van de server als dit daar nog staat.
3. Behoud je bestaande productieconfiguratie `f1_hidden/config.php`, uploads, sessies, logs en gegevens. De map `f1_hidden` hoort naast, **niet binnen**, de publieke map te staan.
4. **Geen SQL-migratie nodig.** Voer `install_complete.sql` bij een upgrade **niet** uit: dat script begint met `DROP DATABASE IF EXISTS db_f1`.
5. Controleer de kalender op een desktop en mobiel, en controleer op een ingelogd account de samenvatting van een race met een complete uitslag en berekende deelnemerspunten.

## Tests en beperkingen

- `node tests/v14_ui_test.js` controleert de zichtbare code, menupositie, twaalf scores, markering, verwijderde filters en weergave van de keuze-punten.
- `php tests/logic_tests.php` test de puntentelling en de selectie van de volgende race, inclusief datums tijdens en na een weekend. Dit vereist een lokale PHP 8.1+-installatie met mbstring.
- Voor uitvoerende PHP/MySQL-integratietests is een testomgeving nodig; de site is **niet live op Cloud86 geïnstalleerd**.

Voor de volledige installatie- en beveiligingsvoorwaarden zie `README_V13.md` (v13), die in het pakket bewaard blijft.
