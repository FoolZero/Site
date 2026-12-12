const fs=require('node:fs');
const path=require('node:path');
const assert=require('node:assert/strict');
const root=path.join(__dirname,'..');
const read=file=>fs.readFileSync(path.join(root,file),'utf8');
const admin=read('f1.baan8.nl/admin.php');
const func=read('f1.baan8.nl/includes/functions.php');
const handler=read('f1.baan8.nl/actions/admin_test_tools.php');
const css=read('f1.baan8.nl/assets/style.css');

assert.match(func,/function default_admin_race\(/);
assert.match(func,/return next_predictable_race\(\$races,\$now\)/);
assert.match(func,/function selected_admin_race\(/);
assert.match(func,/if \(\(int\)\$race\['id'\] === \$requestedId\) return \$race;/);
assert.equal((admin.match(/selected_admin_race\(\$races,isset\(\$_GET\['race_id'\]\)/g)||[]).length,2,
  'Both Results and Testfuncties must choose the default race the same way');
assert.ok(admin.includes("in_array($k,['results','testing'],true)?'&amp;race_id='"),
  'Preserve the chosen race when switching between the admin Results and Testfuncties tabs');
assert.match(admin,/Testuitslagen voor de race/);
for (const label of ['Testvoorspellingen voor alle deelnemers','Testscores voor alle deelnemers']) {
  assert.ok(admin.includes(label),`Missing ${label}`);
}
assert.doesNotMatch(admin,/>Dummy-[^<]*<\/button>/);
assert.match(css,/\.test-actions\{display:grid;grid-template-columns:repeat\(auto-fit,minmax\(190px,1fr\)\)/);
assert.match(css,/@media\(max-width:580px\)\{\.test-actions\{grid-template-columns:1fr\}\}/);
assert.ok(handler.includes('$count=create_dummy_results($pdo,$raceId);'));
assert.doesNotMatch(handler,/\$raceId=\(int\)\$next\['id'\]/);
assert.ok(handler.includes('require_admin();verify_csrf();require_testing_environment();'));
assert.ok(read('f1.baan8.nl/includes/admin_testing.php').includes('SELECT * FROM races WHERE id=? AND season=2027 FOR UPDATE'));
console.log('PASS v21: admin default races, selection continuity, test layout and selected-race fixtures');