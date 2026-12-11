USE db_f1;
SELECT 'historical_driver_standings' AS dataset, COUNT(*) AS records, MIN(season) AS min_season, MAX(season) AS max_season FROM historical_driver_standings
UNION ALL SELECT 'historical_constructor_standings',COUNT(*),MIN(season),MAX(season) FROM historical_constructor_standings
UNION ALL SELECT 'races',COUNT(*),MIN(season),MAX(season) FROM races
UNION ALL SELECT 'drivers',COUNT(*),NULL,NULL FROM drivers
UNION ALL SELECT 'teams',COUNT(*),NULL,NULL FROM teams;
SELECT season,driver_ref,car_number,is_champion_number,note FROM driver_season_numbers WHERE driver_ref IN ('max-verstappen','lando-norris') ORDER BY driver_ref,season;
SELECT COUNT(*) AS sprint_weekends FROM races WHERE season=2027 AND is_sprint=1;
-- v11: new deadline controls and support for DSQ.
SELECT round_number,country,fp1_start_at,deadline_override_at,
       COALESCE(deadline_override_at,fp1_start_at,prediction_deadline_at) AS effective_deadline
FROM races WHERE season=2027 ORDER BY round_number;
SELECT event_type,status,COUNT(*) AS entries FROM race_results GROUP BY event_type,status;
SELECT r.round_number,t.name,ter.event_type,ter.position,ter.points FROM team_event_results ter
JOIN races r ON r.id=ter.race_id JOIN teams t ON t.id=ter.team_id
ORDER BY r.round_number,ter.event_type,ter.position;
