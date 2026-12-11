-- Upgrade bestaande db_f1 (eenmaal uitvoeren, zonder bestaande data te verwijderen).
-- Bewaar eerst een back-up. Gebruik NIET install_complete.sql op productie.
ALTER TABLE races ADD COLUMN prediction_closed_override TINYINT(1) NULL DEFAULT NULL;
-- race_start_at heeft de bestaande DATETIME-kolom; alle waarden zijn lokaal Europe/Amsterdam.
UPDATE races SET race_start_at = CASE round_number
  WHEN 1 THEN '2027-03-14 16:00:00'
  WHEN 2 THEN '2027-03-21 19:00:00'
  WHEN 3 THEN '2027-04-04 07:00:00'
  WHEN 4 THEN '2027-04-11 08:00:00'
  WHEN 5 THEN '2027-04-18 09:00:00'
  WHEN 6 THEN '2027-05-02 22:00:00'
  WHEN 7 THEN '2027-05-23 21:00:00'
  WHEN 8 THEN '2027-06-06 15:00:00'
  WHEN 9 THEN '2027-06-20 16:00:00'
  WHEN 10 THEN '2027-07-04 16:00:00'
  WHEN 11 THEN '2027-07-11 15:00:00'
  WHEN 12 THEN '2027-07-25 15:00:00'
  WHEN 13 THEN '2027-08-01 15:00:00'
  WHEN 14 THEN '2027-09-05 15:00:00'
  WHEN 15 THEN '2027-09-12 15:00:00'
  WHEN 16 THEN '2027-09-26 13:00:00'
  WHEN 17 THEN '2027-10-03 14:00:00'
  WHEN 18 THEN '2027-10-10 14:00:00'
  WHEN 19 THEN '2027-10-24 22:00:00'
  WHEN 20 THEN '2027-10-31 21:00:00'
  WHEN 21 THEN '2027-11-07 18:00:00'
  WHEN 22 THEN '2027-11-21 05:00:00'
  WHEN 23 THEN '2027-12-05 17:00:00'
  WHEN 24 THEN '2027-12-12 14:00:00'
  ELSE race_start_at END WHERE season=2027;
