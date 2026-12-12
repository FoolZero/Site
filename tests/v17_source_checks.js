const fs=require('fs'),path=require('path'),assert=require('assert');
const root=path.join(__dirname,'..'),read=p=>fs.readFileSync(path.join(root,p),'utf8');
const checks=[
['one open calendar race',read('f1.baan8.nl/calendar.php'),['next_predictable_race','nextPredictable','Nog niet beschikbaar voor voorspellen']],
['fraction formatting',read('f1.baan8.nl/admin.php'),['f1_points($team[\'points\'])','point_factor']],
['partial championship scoring',read('f1.baan8.nl/includes/results.php'),['point_factor','f1_constructor_event_points']],
['shared championship point factor',read('f1.baan8.nl/includes/championship_points.php'),['*$factor','F1_RACE_POINTS','F1_SPRINT_POINTS']],
['dummy buttons disabled by default',read('f1_hidden/config_example.php'),["'enabled' => false"]],
['test tools guard and scoped resets',read('f1.baan8.nl/actions/admin_test_tools.php'),['require_admin();verify_csrf();require_testing_environment();','next_open_test_race($pdo)','reset_test_predictions($pdo,$raceId)','reset_test_results($pdo,$raceId)','dummy_scores','dummy_results']],
['separate changelog cleanup',read('f1.baan8.nl/assets/app.js'),['data-changelog-cleanup','data-mail-log-cleanup']],
['text export',read('f1.baan8.nl/actions/admin_export_predictions.php'),['NIET VOORSPELD','text/plain','Content-Disposition: attachment']],
['race ranking',read('f1.baan8.nl/admin.php'),['admin_race_score_overview','Behaalde voorspelpunten','ranking_position($rank)']],
['season standings',read('f1.baan8.nl/season.php'),['WDC','WCC','abbreviation','last_points']],
['season has completed-event filter',read('f1.baan8.nl/includes/season_standings.php'),['weekend_end','last_points','f1_event_driver_points','point_factor']],
['aligned positions',read('f1.baan8.nl/assets/style.css'),['.rank-number','text-align:center']],
['2027 driver abbreviations',read('f1.baan8.nl/admin.php'),["$d['abbreviation']"]],
['migration',read('f1_hidden/database/upgrade_v16_to_v17.sql'),['CREATE TABLE IF NOT EXISTS race_event_factors']]
];
for(const [name,text,requirements] of checks){for(const r of requirements)assert(text.includes(r),`${name} missing ${r}`);console.log('PASS',name)}
const phpFiles=[];function walk(dir){for(const item of fs.readdirSync(dir,{withFileTypes:true})){const f=path.join(dir,item.name);if(item.isDirectory())walk(f);else if(f.endsWith('.php'))phpFiles.push(f)}}walk(path.join(root,'f1.baan8.nl'));
for(const f of phpFiles){const content=fs.readFileSync(f,'utf8');assert(content.trim().length>0,`empty source ${f}`);assert(!content.includes('<<<<<<<'),`merge artifact ${f}`)}
console.log(`PASS ${phpFiles.length} PHP files basic source sanity (not a PHP syntax check)`);
