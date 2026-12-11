# F1 Voorspellingen 2027 – versie 11 (upgrade vanaf v10)

Deze uitgave behoudt de layout en de functionaliteit van versie 10. De map `f1_site` is de webroot; `f1_hidden` staat er **naast**, buiten de webroot.

## Wijzigingen

- Een voorspelling wordt gesloten zodra de eerste vrije training (FP1) begint, waarbij de app tijdstippen in `Europe/Amsterdam` uitleest (of de in `f1_hidden/config.php` geconfigureerde tijdzone). De administrator beheert per race `fp1_start_at` en een onafhankelijke `deadline_override_at` waarmee voorspellingen ook ná FP1 weer open kunnen of juist eerder sluiten. Zowel de weergave als de beveiligde opslag gebruiken dezelfde effectieve deadline. Bij opslaan wordt de racerij met `FOR UPDATE` vergrendeld zodat gelijktijdige deadlinewijzigingen niet omzeild worden.
- Als nog geen geverifieerde FP1-tijd bekend is, blijft de *bestaande conservatieve* `prediction_deadline_at` gelden. Omdat de 2027 FP1-sessietijden nog niet zijn meegeleverd, moet de administrator deze per race invullen zodra de officiële tijden beschikbaar zijn. Een leeg override-veld gebruikt FP1, of bij onbekende FP1 de bestaande deadline.
- Uitslagen kennen numerieke posities, DNS, DNF, DSQ en N/A. Numerieke klasseringen zijn uniek en moeten opeenvolgend beginnen bij 1; bij een ontbrekende plek wordt de hele wijziging geweigerd.
- Bij een race en sprint worden constructorpunten automatisch opgeteld uit de resultaten van de coureurs van hun team: GP: 25–18–15–12–10–8–6–4–2–1, Sprint: 8–7–6–5–4–3–2–1. De teamrangschikking ontstaat uit punten, daarna countback van de beste finishplaatsen, en als laatste een vaste ID-volgorde voor exacte gelijke standen. Alle teams worden getoond als minstens de top drie van coureurs is ingevoerd; teamtop-3 wordt niet meer handmatig gekozen. De bestaande deelnemerspuntentelling voor teams blijft op de top drie van de berekende ranking werken. Officiële gedeelde plaatsen worden dus niet gemodelleerd, omdat de bestaande `team_event_results` voor unieke plaatsen ontworpen is.
- In Beheer → Resultaten staat een **AI-resultaten ophalen**-knop. Vul een exacte officiële URL in, bijvoorbeeld `https://www.formula1.com/en/results/2027/races/NNNN/slug/race-result` of een resultaat-URL voor kwalificatie of sprint. De server accepteert alleen het HTTPS-domein van Formula 1 en het gekozen seizoen en onderdeel. PHP haalt de officiële HTML op; een geconfigureerd OpenAI-model converteert de tabel naar coureurs en posities. Het voorstel wordt ter beoordeling getoond in het resultatenformulier, **niet automatisch opgeslagen**. Controleer de voorgestelde uitslag en druk op de expliciete AI-bevestigingsknop of pas resultaten handmatig aan en sla handmatig op. AI kan fouten maken: een ontbrekende of onjuiste bron veroorzaakt een melding, niet een verzonnen uitslag. De bron-URL wordt na bevestiging in de administrator-changelog vastgelegd.

## Upgrade van v10 – behoud bestaande gegevens

1. Maak een volledige back-up van de bestaande MySQL-database `db_f1`, de website en de verborgen map met configuratie/avatars.
2. Importeer uitsluitend `f1_hidden/database/upgrade_v10_to_v11.sql` **eenmalig** op de bestaande database. Dit script voegt twee kolommen toe en breidt de result-status uit. Het verwijdert geen data.
3. Vervang de publieke bestanden onder `f1_site` door de nieuwe bestanden, inclusief `includes/results.php`, `includes/ai_results.php` en de nieuwe `actions/`-bestanden.
4. Behoud het bestaande `f1_hidden/config.php` en **voeg** er optioneel een `ai`-blok aan toe (dus niet het meegeleverde voorbeeld over je geheime instellingen kopiëren):

```php
'ai' => [
    'api_key' => 'JOUW_EIGEN_OPENAI_API_SLEUTEL',
    'model' => 'gpt-4.1-mini',
],
```

5. Controleer onder Beheer → Resultaten voor elke race de FP1-starttijd (lokale app-tijdzone) en kies desgewenst een afwijkende sluiting. Test raceuitslag en sprintuitslag inclusief DSQ, posities zonder gaten en constructeursrangschikking. Test daarna de deelnemersranglijst. Test de AI-knop op een **afgelopen** wedstrijd met een officiële resultatenpagina, controleer de preview en sla pas na verificatie op.

Voor een **nieuwe installatie** is `f1_hidden/database/install_complete.sql` beschikbaar (dit script is destructief: `DROP DATABASE IF EXISTS db_f1`). **Importeer het niet op een bestaande installatie.**

## Vereisten en opmerkingen

PHP 8.1+, MySQL 8, PDO MySQL; voor AI-import daarnaast `curl`, `dom`, `mbstring`, een werkende HTTPS-verbinding naar `www.formula1.com` en `api.openai.com`, een eigen OpenAI API-sleutel en bijbehorende API-kosten. De AI-knop maakt geen gebruik van een ingebouwd Copilot-account; een aparte sleutel is nodig. De sleutel staat uitsluitend onder `f1_hidden` en wordt niet naar de browser gestuurd. De officiële website kan de automatische toegang of tabelstructuur veranderen; import kan dan falen en handmatige invoer blijft beschikbaar.

De historie van 1950–2026, 2027-grid, gebruikers, SMTP, profielen, voorspellingen, adminrollen en de v10-vormgeving blijven behouden. SQL-data uit het oudere pakket zijn hier niet opnieuw live geverifieerd.

Een onafhankelijk PHP-testscript staat in `tests/logic_tests.php`; voer het op de doelserver uit met `php tests/logic_tests.php`.

**Teststatus:** Statische structuur-, migratie- en controlechecks uitgevoerd. De uitvoeromgeving heeft geen PHP/MySQL-runtime en geen toegang tot de beschermde Cloud86-site. Voer functionele eindtests uit in een PHP/MySQL-testinstallatie vóór productie.
