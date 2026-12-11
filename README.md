# F1 Voorspellingen 2027 — complete herbouw v8

Volledige PHP/MySQL-herbouw in de donkerblauwe/rode grafische stijl van versie 5. Het pakket bevat de publieke site en daarnaast een afgeschermde zustermap voor configuratie, persoonsgegevens en het complete SQL-installatiebestand.

## Verplichte mappenstructuur

```text
/hosting-account/
├── f1_hidden/                # nooit publiek maken
│   ├── config.php            # database- en SMTP-geheimen
│   ├── database/
│   │   └── install_complete.sql
│   ├── uploads/avatars/      # profielfoto's
│   ├── logs/
│   └── sessions/
└── f1_site/                  # document-root van f1.baan8.nl
    ├── index.php
    ├── admin.php
    ├── assets/
    ├── includes/
    └── actions/
```

`f1_site/includes/bootstrap.php` zoekt uitsluitend naar `../f1_hidden/config.php`. Er staat geen database- of SMTP-wachtwoord in de publieke site.

## Installatie Cloud86 / MySQL 8

1. Pak het archief uit zodat `f1_site` en `f1_hidden` naast elkaar staan.
2. Stel de document-root van het (sub)domein in op `f1_site`.
3. Maak de databasegebruiker aan en geef deze rechten op `db_f1`.
4. Importeer **buiten de document-root**:
   ```bash
   mysql -u DB_GEBRUIKER -p < f1_hidden/database/install_complete.sql
   ```
5. Vul database- en Cloud86-SMTP-gegevens in `f1_hidden/config.php` in.
6. Gebruik voor de afzender `info@baan8.nl`; neem host, poort en TLS-instelling exact over uit het Cloud86-paneel.
7. Geef de PHP-gebruiker schrijfrechten op `f1_hidden/uploads/avatars`, `f1_hidden/logs` en `f1_hidden/sessions`.
8. Log in met `admin` / `admin` en wijzig direct het wachtwoord via **Profiel**.
9. Verstuur een testmail via **Beheer → Externe data & e-mail**.

## Gegevens in het SQL-script

- volledige coureurseindstanden voor ieder seizoen 1950–2026: **1.680 records**;
- volledige constructeureindstanden voor ieder kampioenschap 1958–2026: **714 records**;
- officiële eindstanden van seizoen 2026;
- complete kalender 2027: **24 Grands Prix** en **10 Sprintweekenden**;
- bevestigde 2027-grid: **11 teams en 22 coureurs**;
- expliciete startnummerhistorie:
  - Max Verstappen: nummer **33** in 2015–2021, nummer **1** als regerend kampioen in 2022–2025, nummer **3** in 2026 en 2027;
  - Lando Norris: nummer **4** tot en met 2025, nummer **1** als regerend kampioen in 2026 en nummer **4** in 2027;
  - Kimi Antonelli behoudt als regerend kampioen nummer **12** in 2027.

Het script bevat ook alle tabellen, sleutels, unieke beperkingen, het standaardadminaccount, bronregistratie en een eerste synchronisatielog. Race- en kwalificatieresultaten van 2027 zijn bewust leeg en worden door een administrator ingevoerd.

## Belangrijkste functies

- profielen, wachtwoordwijziging en veilige 256×256 WebP-avatars;
- administrator- en gebruikersrollen, activeren/deactiveren en adminrol toekennen;
- gebruikers uitnodigen per e-mail en resetlinks met gehashte eenmalige tokens;
- voorspellingen wijzigen tot de weekenddeadline;
- voorspellingen van andere deelnemers bekijken;
- geen dubbele coureur of team binnen hetzelfde onderdeel;
- resultateninvoer voor alle coureurs met positie, DNS, DNF en N/A;
- top drie teams per race/Sprint invoeren;
- automatische puntentelling en ranglijsten per race en seizoen;
- historische coureurs- en constructeursstanden;
- beheertabbladen en een uitsluitend voor administrators zichtbaar changelog;
- SMTP-test en e-maillogboek.

## Vereisten

PHP 8.1+, MySQL 8.0+, PDO MySQL, GD, Fileinfo en OpenSSL. Gebruik HTTPS.
