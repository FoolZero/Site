<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) redirect('index.php');
if (!isset($_SESSION['register_window'])) {
    $_SESSION['register_window'] = time();
    $_SESSION['register_attempts'] = 0;
}
if (time() - (int) $_SESSION['register_window'] > 3600) {
    $_SESSION['register_window'] = time();
    $_SESSION['register_attempts'] = 0;
}
if (is_post()) {
    verify_csrf();
    // Honeypot for automated submissions; do not confirm success.
    if (post('website') !== '') { http_response_code(400); exit('Aanvraag geweigerd.'); }
    if ((int) $_SESSION['register_attempts'] >= 5) {
        flash('error', 'Te veel registratiepogingen. Probeer het later opnieuw.');
        redirect('register.php');
    }
    $_SESSION['register_attempts']++;
    $username = post('username');
    $email = strtolower(post('email'));
    try {$name = profile_name_parts($_POST);} catch (InvalidArgumentException $ex) {$name = null; $nameError = $ex->getMessage();}
    if (!preg_match('/\A[a-zA-Z0-9_.-]{3,40}\z/D', $username)) {
        flash('error', 'Kies een gebruikersnaam van 3–40 tekens (letters, cijfers, punt, streep of underscore).');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        flash('error', 'Vul een geldig e-mailadres in.');
    } elseif ($name === null) {
        flash('error', $nameError);
    } else {
        try {
            // Guests never choose their role or account status.
            $pdo->beginTransaction();
            $q = $pdo->prepare("INSERT INTO users(username,email,first_name,middle_name,last_name,display_name,role,is_active,must_change_password) VALUES(?,?,?,?,?,?,'user',1,0)");
            $q->execute([$username, $email, $name['first_name'], $name['middle_name'] ?: null, $name['last_name'], $name['display_name']]);
            $id = (int)$pdo->lastInsertId();
            $token = create_token($pdo, $id, 'invite', 172800);
            $link = url('accept_invite.php?token=' . rawurlencode($token));
            $html = '<p>Welkom ' . e($username) . ',</p><p>Bevestig je registratie en stel binnen 48 uur een wachtwoord in via de volgende link:</p><p><a href="' . e($link) . '">Account bevestigen en wachtwoord instellen</a></p><p>Heb je je niet aangemeld? Dan kun je dit bericht negeren.</p>';
            if (!send_app_mail($pdo, $email, 'Bevestig je F1-registratie', $html)) {
                $pdo->rollBack();
                flash('error', 'Registratie kon niet worden afgerond: de bevestigingsmail kon niet worden verzonden. Probeer het later opnieuw.');
            } else {
                $pdo->commit();
                flash('success', 'Je registratie is ontvangen. Open de bevestigingsmail en stel binnen 48 uur je wachtwoord in.');
                redirect('login.php');
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($ex->getCode() === '23000') flash('error', 'Deze gebruikersnaam of dit e-mailadres is al in gebruik.');
            else { error_log('Registratie: ' . $ex->getMessage()); flash('error', 'Registratie kon niet worden afgerond.'); }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Registratie: ' . $ex->getMessage());
            flash('error', 'Registratie kon niet worden afgerond.');
        }
    }
}
$pageTitle = 'Registreren';
require __DIR__ . '/includes/header.php';
?>
<form method="post" class="card" autocomplete="on">
  <span class="eyebrow">Nieuw bij F1 Predict?</span>
  <h1>Registreer jezelf</h1>
  <p class="muted">Maak gratis een deelnemersaccount aan. Je ontvangt op je e-mailadres een bevestigingslink waarmee je zelf een wachtwoord kiest. De link is 48 uur geldig.</p>
  <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
  <div class="form-grid">
    <div><label for="username">Gebruikersnaam</label><input id="username" name="username" pattern="[A-Za-z0-9_.-]{3,40}" maxlength="40" minlength="3" required autocomplete="username" value="<?=e(post('username'))?>"></div>
    <div><label for="first_name">Voornaam *</label><input id="first_name" name="first_name" maxlength="80" required autocomplete="given-name" value="<?=e(post('first_name'))?>"></div>
    <div><label for="middle_name">Tussenvoegsel (optioneel)</label><input id="middle_name" name="middle_name" maxlength="40" value="<?=e(post('middle_name'))?>"></div>
    <div><label for="last_name">Achternaam *</label><input id="last_name" name="last_name" maxlength="80" required autocomplete="family-name" value="<?=e(post('last_name'))?>"></div>
  </div>
  <label for="email">E-mailadres</label><input id="email" name="email" type="email" maxlength="190" required autocomplete="email" value="<?=e(post('email'))?>">
  <div style="position:absolute;left:-10000px" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
  <p><button type="submit">Bevestigingsmail aanvragen</button></p>
  <p>Al een account? <a class="action-link" href="login.php">Log in</a>.</p>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
