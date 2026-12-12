'use strict';
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const root = path.join(__dirname, '..');
const read = rel => fs.readFileSync(path.join(root, rel), 'utf8');
const participants = read('f1.baan8.nl/participants.php');
const header = read('f1.baan8.nl/includes/header.php');
const css = read('f1.baan8.nl/assets/style.css');
const functions = read('f1.baan8.nl/includes/functions.php');

// The heading is one line 'Voorspellingen', followed by the first open race's country only.
assert(participants.includes('$nextOpenRace=next_predictable_race($races);'));
assert(participants.includes('<h1>Voorspellingen<?php if($nextOpenRace):?><span class="participants-next-location"><?=e($nextOpenRace[\'country\'])?></span><?php endif;?></h1>'));
assert(!participants.includes('<span class="accent">deelnemers</span>'));
assert(!participants.includes("$nextOpenRace['circuit_name']"));
assert(css.includes('.participants-next-location{display:block;font:inherit;line-height:1.25;color:var(--red2);'));
assert(css.includes('.accent{color:var(--red2)}'));
assert(functions.includes('function next_predictable_race(') && functions.includes('if (!race_locked($race,$now)) return $race;'));

// For logged-in users, 'Voorspellen' directly precedes 'Profiel' and occurs only once.
const nav = header.slice(header.indexOf('<?php if($u): ?><a href="participants.php"'));
assert.equal((nav.match(/href="predictions\.php"/g) || []).length, 1);
assert(/>Voorspellen<\/a><a href="profile\.php"/.test(nav));
assert(nav.indexOf('href="participants.php"') < nav.indexOf('href="predictions.php"'));
console.log('PASS v26: red next-open-country second line, no circuit/deelnemers subtitle, predictions menu immediately left of profile');
