const fs=require('fs'),path=require('path'),assert=require('node:assert/strict');
const root=path.join(__dirname,'..');const read=p=>fs.readFileSync(path.join(root,p),'utf8');
const wiki=read('f1.baan8.nl/includes/wikipedia.php');
for(const s of ['curl_init','w/api.php','missing','disambiguation','target="_blank"','noopener noreferrer','return $label','f1_hidden/cache/wikipedia_drivers.json']) assert.ok(wiki.includes(s),`Wikipedia implementation missing ${s}`);
for(const page of ['season.php','history.php']){
 const text=read('f1.baan8.nl/'+page);
 assert.ok(text.includes("require_once __DIR__ . '/includes/wikipedia.php'") || text.includes("require_once __DIR__.'/includes/wikipedia.php'"));
 assert.ok(text.includes('f1_wikipedia_driver_links('));
 assert.ok(text.includes('f1_driver_wikipedia_name('));
}
const css=read('f1.baan8.nl/assets/style.css');
for(const state of [':link',':visited',':hover',':active',':focus'])assert.ok(css.includes('a.driver-wiki'+state),`Wiki CSS missing ${state}`);
for(const s of ['color:inherit!important','text-decoration:none!important','font:inherit!important'])assert.ok(css.includes(s),`Wiki CSS missing ${s}`);
const points=read('f1.baan8.nl/includes/championship_points.php');
for(const s of ['F1_RACE_POINTS','F1_SPRINT_POINTS','f1_event_driver_points','f1_constructor_event_points','+f1_event_driver_points','*$factor'])assert.ok(points.includes(s),`Point calculator missing ${s}`);
const results=read('f1.baan8.nl/includes/results.php');
assert.ok(results.includes('f1_constructor_event_points($rows,$event,$factor)'));
const standings=read('f1.baan8.nl/includes/season_standings.php');
assert.ok(standings.includes('f1_event_driver_points($event,$place,$factor)'));
assert.ok(standings.includes('f1_event_driver_points($event,(int)$row[\'finish_position\'],$factor)'));
console.log('PASS: Wikipedia links, state-invariant font, cached existence checks, shared race/sprint WCC logic.');
