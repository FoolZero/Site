<?php
require dirname(__DIR__).'/includes/bootstrap.php';
require_admin();verify_csrf();
$username=post('username');$email=post('email');$role=post('role')==='admin'?'admin':'user';
try{
    $name=profile_name_parts($_POST);
    if(!preg_match('/\A[a-zA-Z0-9_.-]{3,40}\z/D',$username) || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190)throw new InvalidArgumentException('Gebruikersnaam of e-mailadres ongeldig.');
    $pdo->prepare('INSERT INTO users(username,email,first_name,middle_name,last_name,display_name,role,is_active) VALUES(?,?,?,?,?,?,?,1)')->execute([
        $username,$email,$name['first_name'],$name['middle_name']?:null,$name['last_name'],$name['display_name'],$role
    ]);
    $id=(int)$pdo->lastInsertId();$raw=create_token($pdo,$id,'invite',172800);
    $link=url('accept_invite.php?token='.rawurlencode($raw));
    $ok=send_app_mail($pdo,$email,'Welkom bij F1 Voorspellingen','<p>Je account is aangemaakt.</p><p><a href="'.e($link).'">Bevestig je account en kies binnen 48 uur een wachtwoord</a>.</p>');
    audit($pdo,'user.create','users',$id,[],['username'=>$username,'email'=>$email,'role'=>$role,'display_name'=>$name['display_name']]);
    flash($ok?'success':'error',$ok?'Gebruiker aangemaakt en uitnodiging verzonden.':'Gebruiker aangemaakt, maar e-mailverzending mislukte.');
}catch(Throwable $e){
    error_log('Admin maakt gebruiker aan: '.$e->getMessage());
    flash('error',$e instanceof InvalidArgumentException?$e->getMessage():'Account kon niet worden aangemaakt.');
}
redirect('../admin.php?tab=users');
