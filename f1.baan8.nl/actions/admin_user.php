<?php
require dirname(__DIR__).'/includes/bootstrap.php';
require_admin();verify_csrf();
$id=(int)post('user_id');$q=$pdo->prepare('SELECT * FROM users WHERE id=?');$q->execute([$id]);
$before=$q->fetch();if(!$before)exit('Gebruiker niet gevonden.');
$role=post('role')==='admin'?'admin':'user';$active=post('is_active')==='1'?1:0;
try{
    // Older accounts may only have a display_name. Permit unrelated admin changes
    // without forcing a name migration; the profile editor will complete it later.
    $legacyName=post('first_name')===''&&post('last_name')===''&&empty($before['first_name'])&&empty($before['last_name']);
    $name=$legacyName
        ? ['first_name'=>null,'middle_name'=>null,'last_name'=>null,'display_name'=>$before['display_name']]
        : profile_name_parts($_POST);
    $username=post('username');$email=post('email');
    if(!preg_match('/\A[a-zA-Z0-9_.-]{3,40}\z/D',$username) || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190)throw new InvalidArgumentException('Gebruikersnaam of e-mailadres ongeldig.');
    if($before['role']==='admin'&&($role!=='admin'||!$active)){
        $c=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn();
        if($c<=1)throw new InvalidArgumentException('De laatste actieve administrator kan niet worden gedegradeerd of uitgeschakeld.');
    }
    $pdo->prepare('UPDATE users SET username=?,email=?,first_name=?,middle_name=?,last_name=?,display_name=?,role=?,is_active=? WHERE id=?')->execute([
        $username,$email,$name['first_name'],$name['middle_name']?:null,$name['last_name'],$name['display_name'],$role,$active,$id
    ]);
    audit($pdo,'user.update','users',$id,$before,['username'=>$username,'email'=>$email,'display_name'=>$name['display_name'],'role'=>$role,'is_active'=>$active]);
    if(isset($_POST['send_reset'])){
        $raw=create_token($pdo,$id,'reset',3600);$link=url('reset_password.php?token='.rawurlencode($raw));
        send_app_mail($pdo,$email,'Wachtwoord opnieuw instellen','<p><a href="'.e($link).'">Stel binnen één uur een nieuw wachtwoord in</a>.</p>');
    }
    flash('success','Gebruiker bijgewerkt.');
}catch(Throwable $e){
    error_log('Admin wijzigt gebruiker: '.$e->getMessage());
    flash('error',$e instanceof InvalidArgumentException?$e->getMessage():'Gebruiker kon niet worden bijgewerkt.');
}
redirect('../admin.php?tab=users');
