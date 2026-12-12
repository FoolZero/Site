-- Upgrade v16 naar v17: niet-destructief. Eerst een back-up van db_f1 maken.
-- Alleen uitvoeren op een database die de v16-migratie al heeft gehad.
CREATE TABLE IF NOT EXISTS race_event_factors (
  race_id INT UNSIGNED NOT NULL,
  event_type ENUM('race','sprint') NOT NULL,
  point_factor DECIMAL(4,2) NOT NULL DEFAULT 1.00,
  PRIMARY KEY (race_id,event_type),
  FOREIGN KEY (race_id) REFERENCES races(id) ON DELETE CASCADE
);
