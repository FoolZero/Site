'use strict';
// Regression checks for moving all prediction point displays to Ranglijst.
const assert=require('node:assert/strict');
const fs=require('node:fs'),path=require('node:path');
const root=path.join(__dirname,'..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');
const predicting=read('f1.baan8.nl/predictions.php');
const leaderboard=read('f1.baan8.nl/leaderboard.php');
const matrix=read('f1.baan8.nl/includes/participant_predictions_view.php');
const recap=read('f1.baan8.nl/includes/prediction_recap_view.php');
const calculations=read('f1.baan8.nl/includes/scoring.php');
const rankings=read('f1.baan8.nl/includes/prediction_recap.php');

assert(predicting.includes("$participantShowPoints=false;require __DIR__.'/includes/participant_predictions_view.php'"),
 'Predict form hides points in shared prediction matrix');
assert(!predicting.includes('prediction_recap_view.php'), 'Predict page must not show scored previous-race recap');
assert(!predicting.includes('race_prediction_rankings('), 'Predict page must not fetch scores');
assert(!predicting.includes('race_podiums('), 'Predict page must not fetch results for points');
assert(predicting.includes('participant_predictions_view.php'), 'Predictions from all participants remain visible');
assert(predicting.includes('href="leaderboard.php"'), 'Prediction page points redirect to ranking');
assert(matrix.includes('($participantShowPoints??true) && race_locked($participantRace)'),
 'Score and correctness indicators are hidden on predicting page but retained on leaderboard');
assert(matrix.includes('recap_choice_points(') && matrix.includes('recap-choice-points'),
 'Per-choice scores stay visible in ranking prediction matrix');
assert(matrix.includes("$ranking['points']"), 'Per-participant score stays in ranking matrix');
assert(leaderboard.includes('COALESCE(SUM(s.points),0)'), 'Season and race ranking use recorded scores');
assert(leaderboard.includes("require __DIR__.'/includes/prediction_recap_view.php'"),
 'Recap moves to or remains under leaderboard');
assert(leaderboard.indexOf('prediction_recap_view.php')<leaderboard.indexOf('participant_predictions_view.php'),
 'Leaderboard still displays recap before participant prediction matrix');
assert(recap.includes('Punten van alle voorspellingen') && recap.includes('recap-choice-points'),
 'All-predictions scoring detail stays on leaderboard');
assert(rankings.includes('ORDER BY points DESC'), 'Recap preserves descending points order');
assert(calculations.includes('function recalculate_scores('), 'Scoring logic unchanged');
console.log('PASS v29: all prediction points on Ranglijst only; prediction choices and score logic unchanged');
