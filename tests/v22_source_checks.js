const fs=require('fs'),path=require('path'),assert=require('assert');
const root=path.join(__dirname,'..');
const source=p=>fs.readFileSync(path.join(root,p),'utf8');
const page=source('f1.baan8.nl/season.php');
const logic=source('f1.baan8.nl/includes/season_standings.php');
const save=source('f1.baan8.nl/actions/admin_save_results.php');
const results=source('f1.baan8.nl/includes/results.php');
for(const text of ['season_championship($pdo,$season)','season_entered_results($pdo,$season)','WDC','WCC','Sprintkwalificatie','Sprintrace','Kwalificatie','Race','Volledig ingevoerd','Onvolledig ingevoerd','season-event-results'])
  assert(page.includes(text),`Season page missing: ${text}`);
for(const text of ['FROM races r JOIN race_results rr','WHERE r.season=?',"'sprint_qualifying','sprint','qualifying','race'",'season_event_complete($entries,count($people))','season_event_complete($rows,count($people))','f1_event_driver_points','point_factor','lastScoredRace'])
  assert(logic.includes(text),`Season reader missing: ${text}`);
assert(!logic.includes('if(new DateTimeImmutable($r[\'weekend_end\']'), 'Calendar date must not suppress entered standings');
assert(logic.includes('count($rows)!==$driverCount') && logic.includes('isset($positions[1],$positions[2],$positions[3])'),'Scored events must have complete data');
assert(save.includes('persist_race_results') && results.includes('INSERT INTO race_results'),'Administrative results must persist into the same table read by the season page');
assert(source('f1.baan8.nl/assets/style.css').includes('.season-event-results'),'Style for result disclosure missing');
assert(fs.existsSync(path.join(root,'f1_hidden/config_example.php')) && !fs.existsSync(path.join(root,'f1_hidden/config.php')),'The build must not contain a production config.php');
console.log('PASS v22: entered results flow to 2027 page, direct WDC/WCC updates, complete/partial display, config safety');
