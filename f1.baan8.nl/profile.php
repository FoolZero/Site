<?php
require __DIR__.'/includes/bootstrap.php';
require_login();
$u=user();
if(is_post()){
    verify_csrf();
    if(isset($_POST['profile'])){
        try{
            $name=profile_name_parts($_POST);
            $pdo->prepare('UPDATE users SET first_name=?,middle_name=?,last_name=?,display_name=? WHERE id=?')->execute([
                $name['first_name'],$name['middle_name']?:null,$name['last_name'],$name['display_name'],$u['id']
            ]);
            flash('success','Profiel bijgewerkt.');
        }catch(InvalidArgumentException $e){flash('error',$e->getMessage());}
        redirect('profile.php');
    }
    if(isset($_POST['password'])){
        if(!password_verify(post('current_password'),$u['password_hash']??'')) flash('error','Het huidige wachtwoord klopt niet.');
        elseif(strlen(post('new_password'))<12) flash('error','Gebruik minimaal 12 tekens.');
        else{
            $pdo->prepare('UPDATE users SET password_hash=?,must_change_password=0 WHERE id=?')->execute([password_hash(post('new_password'),PASSWORD_DEFAULT),$u['id']]);
            flash('success','Wachtwoord gewijzigd.');
        }
        redirect('profile.php');
    }
    if(isset($_POST['avatar'])&&isset($_FILES['avatar'])){
        require __DIR__.'/includes/upload_avatar.php';
        $file=store_avatar($_FILES['avatar'],$config['paths']['avatars']);
        $pdo->prepare('UPDATE users SET avatar_filename=? WHERE id=?')->execute([$file,$u['id']]);
        flash('success','Profielfoto bijgewerkt.');redirect('profile.php');
    }
}
$pageTitle='Profiel';require __DIR__.'/includes/header.php';
?>
<section class="grid">
<form method="post" class="card"><h2>Profiel</h2><img class="avatar avatar-lg" src="<?=e(avatar_url($u['avatar_filename']))?>" alt="Profielfoto">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<label>Gebruikersnaam</label><input value="<?=e($u['username'])?>" disabled>
<label>E-mail</label><input value="<?=e($u['email'])?>" disabled>
<label for="first_name">Voornaam *</label><input id="first_name" name="first_name" maxlength="80" autocomplete="given-name" required value="<?=e($u['first_name'])?>">
<label for="middle_name">Tussenvoegsel (optioneel)</label><input id="middle_name" name="middle_name" maxlength="40" value="<?=e($u['middle_name'])?>" placeholder="bijvoorbeeld van der">
<label for="last_name">Achternaam *</label><input id="last_name" name="last_name" maxlength="80" autocomplete="family-name" required value="<?=e($u['last_name'])?>">
<?php if(empty($u['first_name'])||empty($u['last_name'])):?><p class="muted">Huidige weergavenaam: <?=e($u['display_name']?:$u['username'])?>. Deze blijft behouden totdat je de nieuwe naamvelden opslaat.</p><?php endif;?>
<p class="muted">Je naam wordt op de website getoond als voornaam, eventueel tussenvoegsel en achternaam.</p><p><button name="profile" value="1">Opslaan</button></p></form>
<form method="post" enctype="multipart/form-data" class="card"><h2>Profielfoto</h2><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>JPG, PNG of WebP (max. 5 MB)</label><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required><p><button name="avatar" value="1">Upload en verklein naar 256×256</button></p></form>
<form method="post" class="card"><h2>Wachtwoord wijzigen</h2><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Huidig wachtwoord</label><input type="password" name="current_password" required><label>Nieuw wachtwoord</label><input type="password" name="new_password" minlength="12" required><p><button name="password" value="1">Wijzigen</button></p></form>
</section>
<?php require __DIR__.'/includes/footer.php'; ?>
