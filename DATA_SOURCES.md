# Databronnen en peildatum

Peildatum: **11 december 2026**.

- FIA — 2027-kalender, 24 Grands Prix en 10 Sprintweekenden: https://www.fia.com/news/2027-fia-formula-one-world-championship-calendar-announced
- Formula 1 — officiële kalenderdata 2027: https://www.formula1.com/en/racing/2027
- Formula 1 — officiële historische coureurseindstanden per seizoen: `https://www.formula1.com/en/results/{jaar}/drivers`
- Formula 1 — officiële historische constructeureindstanden per seizoen: `https://www.formula1.com/en/results/{jaar}/team`
- Formula 1 — bevestigde 2027-line-ups: https://www.formula1.com/en/latest/article/2027-f1-line-ups-confirmed-in-full-who-is-on-the-grid-for-next-season.4CSw0BzYUotJ459iJ8jEGX
- Formula 1 — bevestigde nummers 2026 en toelichting op nummers 1, 3, 4 en 33: https://www.formula1.com/en/latest/article/all-the-2026-f1-driver-numbers-confirmed-in-full.5rh7o9mPntG7NerzVk9onc
- Formula 1 — Antonelli behoudt nummer 12 in 2027: https://www.formula1.com/en/latest/article/antonelli-reveals-what-race-number-he-will-use-to-defend-formula-1-title-in-2027.3GBWpLc1FUNDolu43D8Llu

## Interpretatie van historische/huidige/toekomstige data

Binnen deze applicatie betekent dit:

- **historisch:** volledige officiële eindstanden van alle afgeronde kampioenschappen;
- **huidig:** definitieve coureurs- en constructeurseindstand van 2026;
- **toekomstig:** officiële kalender, Sprintstatus, teams, coureurs en startnummers voor 2027.

De operationele sessieresultaten en deelnemersvoorspellingen voor 2027 ontstaan gedurende het seizoen en worden daarom niet vooraf gefingeerd.

## V9 circuitlay-outs en startnummers

- Circuit-SVG's per ronde via het f1db-project, licentie CC BY 4.0: https://github.com/f1db/f1db/tree/main/src/assets/circuits/white-outline. SVG's worden via https://cdn.jsdelivr.net/gh/f1db/f1db@main/src/assets/circuits/white-outline/ geladen, zie README.
- Historische vaste startnummers 2014–2026 zijn op seizoensniveau ingevuld. Voor jaren vóór 2014 of incidentele niet-eenduidige nummerwisselingen zijn geen seizoensnummers gefingeerd; zie SQL-regels in `driver_season_numbers`.
