'use strict';
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const root = path.join(__dirname, '..');
const read = rel => fs.readFileSync(path.join(root, rel), 'utf8');
const season = read('f1.baan8.nl/season.php');
const header = read('f1.baan8.nl/includes/header.php');
const participants = read('f1.baan8.nl/participants.php');
const css = read('f1.baan8.nl/assets/style.css');

// The WDC table has complete names and not a separate three-letter driver column.
const wdc = season.split('<article class="card"><h2>🏎 WDC · Drivers</h2>')[1]?.split('</article>')[0];
assert(wdc, 'The WDC title must say Drivers');
assert(wdc.includes('<th>Driver</th>'));
assert(!wdc.includes('<th>Afk.</th>'));
assert(!wdc.includes("$d['abbreviation']"));
assert(wdc.includes("f1_driver_wikipedia_name($d['name'],$wikiLinks)"));
assert(season.includes('WCC · Constructeurs'), 'Constructor table should stay intact');

// The question-mark link is the last link on both anonymous and signed-in navigation.
const nav = header.split('<nav id="site-navigation"')[1]?.split('</nav>')[0];
assert(nav);
assert.equal((nav.match(/href="scoring\.php"/g)||[]).length, 1);
assert(!nav.includes('>Puntentelling</a>'));
assert(nav.includes('<a class="scoring-help-link" href="scoring.php" title="Puntentelling" aria-label="Puntentelling"'));
assert(/>\?<\/a>\s*$/.test(nav));
assert(css.includes('.site-nav .scoring-help-link'));

// ALL active participants are listed, even if they haven't submitted yet.
assert(participants.includes('FROM users u LEFT JOIN predictions p ON p.user_id=u.id AND p.race_id=?'));
assert(participants.includes('WHERE u.is_active=1'));
assert(participants.includes('CASE WHEN u.id=? THEN 0 ELSE 1 END'));
assert(participants.includes('$currentUserId=(int)user()[\'id\'];'));
assert(participants.includes('<details class="card participant-card" <?=(int)$p[\'participant_user_id\']===$currentUserId?\'open\':\'\'?>>'));
assert(participants.includes('<summary class="participant-summary">'));
assert(participants.includes('Nog geen voorspelling voor dit raceweekend.'));
assert(participants.includes("if(!$hasPrediction)"));
assert(participants.includes('Bijgewerkt <?=e($p[\'updated_at\'])?>'));
assert(css.includes('.participant-card>summary.participant-summary:focus-visible'));

// v26 behavior retained: open-race country is directly below the heading.
assert(participants.includes('$nextOpenRace=next_predictable_race($races);'));
assert(participants.includes('<h1>Voorspellingen<?php if($nextOpenRace):?><span class="participants-next-location"><?=e($nextOpenRace[\'country\'])?></span>'));
assert(css.includes('.participants-next-location{display:block'));
console.log('PASS v27: WDC labels/codes, rightmost scoring help, collapsible all-participant list and location');
