'use strict';
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const root=path.join(__dirname,'..'),read=p=>fs.readFileSync(path.join(root,p),'utf8');
const admin=read('f1.baan8.nl/admin.php'),testHandler=read('f1.baan8.nl/actions/admin_test_tools.php');
const helper=read('f1.baan8.nl/includes/admin_testing.php');
const calendar=read('f1.baan8.nl/calendar.php');
const js=read('f1.baan8.nl/assets/app.js'),css=read('f1.baan8.nl/assets/style.css');
const schema=read('f1_hidden/database/install_complete.sql');
for(const mode of ['reset_predictions','reset_results']){
 assert(admin.includes(`name="mode" value="${mode}"`),`Button ${mode} missing`);
 assert(testHandler.includes(`$mode==='${mode}'`),`Handler ${mode} missing`);
}
assert(!admin.includes('name="mode" value="reset"'),'Old global reset must be removed');
assert(!admin.includes('data-double-reset')&&!js.includes('data-double-reset')&&!helper.includes('reset_confirmation_valid'),'No confirmation prompts for resets');
assert(!testHandler.includes('confirm_one')&&!testHandler.includes('confirm_two'),'No server confirmation required');
assert(testHandler.includes('require_admin();verify_csrf();require_testing_environment()'),'Only test admin CSRF POST may reset');
assert(testHandler.indexOf('$pdo->beginTransaction()')<testHandler.indexOf('$race=next_open_test_race($pdo)'),'Race selection and deletion must be in one transaction');
assert(helper.includes('FOR UPDATE')&&helper.includes('next_predictable_race($races)'),'Server must find earliest unlocked race under row locks');
assert(!testHandler.includes('DELETE FROM predictions')&&!testHandler.includes('DELETE FROM participant_scores'),'No global unfiltered deletes in reset handler');
for(const q of [
 'DELETE FROM participant_scores WHERE race_id=?',
 'DELETE FROM predictions WHERE race_id=?',
 'DELETE FROM race_results WHERE race_id=?',
 'DELETE FROM team_event_results WHERE race_id=?'
])assert(helper.includes(q),`Scoped delete missing: ${q}`);
assert(/prediction_driver_choices\([\s\S]*?FOREIGN KEY\(prediction_id\) REFERENCES predictions\(id\) ON DELETE CASCADE/.test(schema),'Deleting prediction must cascade driver choices');
assert(/prediction_team_choices\([\s\S]*?FOREIGN KEY\(prediction_id\) REFERENCES predictions\(id\) ON DELETE CASCADE/.test(schema),'Deleting prediction must cascade team choices');
assert(testHandler.includes('reset_test_results($pdo,$raceId)')&&!testHandler.includes('recalculate_scores($pdo,$raceId)'), 'Results reset must invalidate scores without regenerating them');
assert(helper.includes("function reset_test_results")&&helper.includes("function reset_test_predictions"));
assert(calendar.includes('season_entered_results($pdo,2027)')&&calendar.includes('race_locked($r) && isset($enteredByRace'), 'Only entered and closed races may show results');
assert(calendar.includes('isset($viewableRaces[$requestedRaceId])'),'Direct race_id must be validated');
assert(calendar.includes('calendar.php?race_id=')&&calendar.includes('calendar-view-results'),'Visible cards must open saved result detail');
assert(calendar.includes("$defaultOpenEvent")&&calendar.includes('season-event-results'),'Open whichever saved event actually exists');
assert(calendar.includes("$row['abbreviation']")&&calendar.includes('f1_constructor_code('),'Keep 3-letter driver and constructor codes');
assert(css.includes('.calendar-view-results::after')&&css.includes('.calendar-race-detail{scroll-margin-top'),'Full card should be clickable and detail target visible');
assert(!fs.existsSync(path.join(root,'f1_hidden/config.php')),'No production config may be packaged');
console.log('PASS v24: separate race-scoped reset, transaction/auth/CSRF, no confirmation, completed/closed calendar result cards');
