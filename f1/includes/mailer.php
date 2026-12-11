<?php
declare(strict_types=1);
function send_app_mail(PDO $pdo, string $to, string $subject, string $html): bool {
    global $config;
    $s=$config['smtp']; $ok=false; $error=null;
    try {
        $host=$s['host']; $port=(int)$s['port']; $remote=($s['encryption']==='ssl'?'ssl://':'').$host.':'.$port;
        $fp=stream_socket_client($remote,$errno,$errstr,15,STREAM_CLIENT_CONNECT); if(!$fp) throw new RuntimeException($errstr,$errno);
        $read=function()use($fp){$r='';while($l=fgets($fp)){ $r.=$l;if(strlen($l)<4||$l[3]!=='-')break;}return $r;};
        $cmd=function(string $c,array $codes)use($fp,$read){fwrite($fp,$c."\r\n");$r=$read();if(!in_array((int)substr($r,0,3),$codes,true))throw new RuntimeException(trim($r));return $r;};
        $read(); $cmd('EHLO '.($_SERVER['SERVER_NAME']??'localhost'),[250]);
        if($s['encryption']==='tls'){ $cmd('STARTTLS',[220]); stream_socket_enable_crypto($fp,true,STREAM_CRYPTO_METHOD_TLS_CLIENT); $cmd('EHLO '.($_SERVER['SERVER_NAME']??'localhost'),[250]); }
        $cmd('AUTH LOGIN',[334]); $cmd(base64_encode($s['username']),[334]); $cmd(base64_encode($s['password']),[235]);
        $cmd('MAIL FROM:<'.$s['from_email'].'>',[250]); $cmd('RCPT TO:<'.$to.'>',[250,251]); $cmd('DATA',[354]);
        $headers=['From: '.$s['from_name'].' <'.$s['from_email'].'>','To: <'.$to.'>','Subject: =?UTF-8?B?'.base64_encode($subject).'?=','MIME-Version: 1.0','Content-Type: text/html; charset=UTF-8'];
        fwrite($fp,implode("\r\n",$headers)."\r\n\r\n".str_replace("\n.","\n..",$html)."\r\n.\r\n"); $resp=$read(); if((int)substr($resp,0,3)!==250) throw new RuntimeException(trim($resp));
        $cmd('QUIT',[221]); fclose($fp); $ok=true;
    } catch(Throwable $e){ $error=$e->getMessage(); error_log('SMTP: '.$error); }
    $pdo->prepare('INSERT INTO mail_log(recipient,subject,status,error_message) VALUES(?,?,?,?)')->execute([$to,$subject,$ok?'sent':'failed',$error]);
    return $ok;
}
function create_token(PDO $pdo,int $uid,string $purpose,int $ttl): string { $raw=bin2hex(random_bytes(32)); $pdo->prepare('INSERT INTO account_tokens(user_id,purpose,token_hash,expires_at) VALUES(?,?,?,DATE_ADD(NOW(),INTERVAL ? SECOND))')->execute([$uid,$purpose,hash('sha256',$raw),$ttl]); return $raw; }
