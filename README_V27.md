# F1 Voorspellingen 2027 — versie 27

Gebaseerd op het volledige installatiepakket v26. De bestaande opzet met `f1.baan8.nl/` en de afgeschermde zusterdirectory `f1_hidden/` blijft behouden.

## Wijzigingen

1. **Seizoen 2027, WDC**: de titel is **WDC · Drivers** en de tabelkolom heet **Driver**. De aparte kolom **Afk.** met drielettercodes is verwijderd. De volledige coureurnamen, Wikipedia-links en overige klassementsgegevens blijven zichtbaar. De WCC-tabel en afkortingen in uitslagen blijven ongewijzigd.
2. **Puntentelling**: de navigatielink heet nu **?** en staat helemaal rechts in het hoofdmenu, na aanmelden/afmelden of registreren. Via tooltip en toegankelijke naam blijft de bestemming **Puntentelling** herkenbaar.
3. **Deelnemers**: iedere actieve deelnemer heeft een eigen inklapbaar onderdeel, ook als voor het gekozen raceweekend nog geen voorspelling is ingediend. Alleen de huidige ingelogde gebruiker is bij openen uitgeklapt; de overige deelnemers zijn ingeklapt en kunnen onafhankelijk worden geopend. De eigen gebruiker staat bovenaan. Ontbrekende voorspellingen worden als zodanig aangeduid. Per race blijven punten en gemarkeerde juiste keuzes behouden.
4. **Titel Voorspellingen**: het land van de eerstvolgende race met open voorspellingsperiode blijft op de regel **onder** de kop staan, in rood, volgens de bestaande v26-logica. Bij geen open voorspellingsperiode wordt geen landnaam getoond.

## Upgrade vanaf v26

Maak een back-up. Vervang uitsluitend `f1.baan8.nl/season.php`, `f1.baan8.nl/participants.php`, `f1.baan8.nl/includes/header.php` en `f1.baan8.nl/assets/style.css`. Houd de serverconfiguratie in `../f1_hidden/config.php`, uploads, sessies, logs en de bestaande database in stand. Browsercache legen na upload.

**Er is geen SQL-migratie vereist.** `f1_hidden/database/install_complete.sql` mag niet opnieuw op een bestaande installatie worden uitgevoerd. Het pakket is niet automatisch op f1.baan8.nl geplaatst.

## Controle

De nieuwe regressietest is `node tests/v27_source_checks.js`, naast de bestaande tests onder `tests/`. De tests dekken de bronstructuur en frontendverwachtingen; uitvoer met PHP/MySQL, daadwerkelijke browserweergave en productiehosting zijn in deze omgeving niet geverifieerd.
