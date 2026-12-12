-- Upgrade existing 2027 installation from v22 to v23. Run ONCE, after database backup.
-- Never run install_complete.sql on a populated database: it drops db_f1.
USE db_f1;
ALTER TABLE teams ADD COLUMN abbreviation CHAR(3) NULL AFTER name;
UPDATE teams SET abbreviation = CASE team_ref
    WHEN 'mercedes' THEN 'MER'
    WHEN 'ferrari' THEN 'FER'
    WHEN 'red-bull-racing' THEN 'RBR'
    WHEN 'mclaren' THEN 'MCL'
    WHEN 'racing-bulls' THEN 'RBU'
    WHEN 'alpine' THEN 'ALP'
    WHEN 'haas' THEN 'HAA'
    WHEN 'audi' THEN 'AUD'
    WHEN 'williams' THEN 'WIL'
    WHEN 'aston-martin' THEN 'AMR'
    WHEN 'cadillac' THEN 'CAD'
    ELSE UPPER(LEFT(REGEXP_REPLACE(name, '[^A-Za-z]', ''),3))
END;
ALTER TABLE teams MODIFY COLUMN abbreviation CHAR(3) NOT NULL;
