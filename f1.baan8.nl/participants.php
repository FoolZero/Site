<?php
// Previous bookmarks remain usable; the participant screen now lives on Ranglijst.
require __DIR__.'/includes/bootstrap.php';
require_login();
$requested=(int)($_GET['race_id']??0);
redirect('leaderboard.php'.($requested>0?'?predictions_race_id='.$requested:'').'#participant-predictions');
