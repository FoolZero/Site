'use strict';
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const root=path.join(__dirname,'..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');
const calendar=read('f1.baan8.nl/calendar.php');
const participants=read('f1.baan8.nl/participants.php');
const css=read('f1.baan8.nl/assets/style.css');
const scoring=read('f1.baan8.nl/includes/season_standings.php');
const results=read('f1.baan8.nl/includes/results.php');
const functions=read('f1.baan8.nl/includes/functions.php');

// Display condition: qualifying (including sprint qualifying) has no status or points column;
// sprint and race have a single points column instead of the old status column.
assert(calendar.includes("$isPointsEvent=in_array($event,['sprint','race'],true)"));
assert(calendar.includes('<?php if($isPointsEvent):?><th>Punten</th><?php endif;?>'));
assert(calendar.includes('<?php if($isPointsEvent):?><td><?=e(f1_points($points))?></td><?php endif;?>'));
assert(!calendar.includes('<th>Status</th>'));
assert(!calendar.includes("$classified?'Geklasseerd':strtoupper($row['status'])"));
assert(calendar.includes("$part['complete'] && $classified") && calendar.includes('if($isPointsEvent && $part[\'complete\'] && $points===null)$points=0.0;'));
assert(calendar.includes('f1_event_driver_points($event,(int)$row[\'finish_position\'],$resultPointFactors[$event]??1.0)'));
assert(calendar.includes('FROM race_event_factors WHERE race_id=?'));
assert(scoring.includes('season_event_complete($entries,count($people))'));
assert(results.includes('const F1_RACE_POINTS') && results.includes('const F1_SPRINT_POINTS'));
assert(functions.includes('function f1_points('));

// Back-to-top is visible at the bottom of the calendar and works without JS.
assert(calendar.includes('id="pagina-boven"'));
assert(calendar.includes('class="calendar-back-to-top"'));
assert(calendar.includes('href="#pagina-boven"'));
assert(calendar.indexOf('class="calendar-back-to-top"')>calendar.indexOf('id="calendar-results"'));
assert(css.includes('.calendar-back-to-top') && css.includes('prefers-reduced-motion:no-preference'));

// Location is tied to the first UNLOCKED race, not the race currently selected in the dropdown.
assert(participants.includes('$nextOpenRace=next_predictable_race($races);'));
assert(participants.includes('<?php if($nextOpenRace):?><span class="participants-next-location">'));
assert(participants.includes("$nextOpenRace['country']") && participants.includes("$nextOpenRace['circuit_name']"));
assert(css.includes('.participants-next-location{display:block;font:inherit'));
assert(!fs.existsSync(path.join(root,'f1_hidden/config.php')),'Private production credentials must not be shipped');
console.log('PASS v25: calendar event points, no qualifying status, return-to-top, next unlocked race location, configuration safety');
