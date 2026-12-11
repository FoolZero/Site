-- Eenmalig op bestaande v10 installatie, zonder gegevens te wissen.
-- Maak eerst een backup van db_f1 en f1_hidden.
USE db_f1;
ALTER TABLE races
  ADD COLUMN fp1_start_at DATETIME NULL AFTER prediction_deadline_at,
  ADD COLUMN deadline_override_at DATETIME NULL AFTER fp1_start_at;
ALTER TABLE race_results
  MODIFY COLUMN status ENUM('classified','dns','dnf','dsq','na') NOT NULL DEFAULT 'na';
-- Vul FP1 per race via Beheer > Resultaten na verificatie van officiële sessietijden.
-- De bestaande vroege deadline blijft gelden zolang FP1 niet bekend is.
