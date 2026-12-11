<?php $pageTitle=$pageTitle??'F1 Voorspellingen'; $u=user(); ?>
<!doctype html><html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($pageTitle)?> · F1 2027</title><link rel="stylesheet" href="assets/style.css"></head><body>
<header class="site-header"><a class="brand" href="index.php"><span>F1</span> PREDICT 2027</a><button class="menu-toggle" aria-label="Menu">☰</button><nav>
<a href="index.php">Kalender</a><a href="history.php">Historie</a><a href="scoring.php">Puntentelling</a>
<?php if($u): ?><a href="predictions.php">Voorspellen</a><a href="participants.php">Deelnemers</a><a href="leaderboard.php">Ranglijst</a><a href="profile.php">Profiel</a><?php if(is_admin()): ?><a class="admin-link" href="admin.php">Beheer</a><?php endif; ?><a href="logout.php">Uitloggen</a><?php else: ?><a href="login.php">Inloggen</a><a class="register-link" href="register.php">Registreren</a><?php endif; ?>
</nav></header><main class="container">
<?php foreach(flashes() as $f): ?><div class="flash <?=e($f['type'])?>"><?=e($f['message'])?></div><?php endforeach; ?>
