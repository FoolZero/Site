<?php
/** E-maillog beheren: volledige CSV-export en expliciet bevestigde opschoning. */
require dirname(__DIR__).'/includes/bootstrap.php';
require_admin();
if (!is_post()) { http_response_code(405); header('Allow: POST'); exit('Alleen POST toegestaan.'); }
verify_csrf();
$mode=post('mode');
if ($mode==='export') {
    // Export all rows, including records older than the twenty shown in the admin panel.
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="f1-email-log-'.date('Ymd-His').'.csv"');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    $out=fopen('php://output','wb');
    fwrite($out,"\xEF\xBB\xBF"); // Excel UTF-8 BOM.
    fputcsv($out,['ID','Tijd','Ontvanger','Onderwerp','Status','Foutmelding'],';');
    $stmt=$pdo->query('SELECT id,created_at,recipient,subject,status,error_message FROM mail_log ORDER BY created_at ASC,id ASC');
    while ($row=$stmt->fetch(PDO::FETCH_ASSOC)) {
        $fields=[];
        foreach ($row as $value) {
            $text=(string)($value??'');
            // Prevent spreadsheet formulas on open, including leading whitespace and operators.
            if (preg_match('/^[\x00-\x20]*[=+@\-]/u',$text)) $text="'".$text;
            $fields[]=$text;
        }
        fputcsv($out,$fields,';');
    }
    fclose($out);
    exit;
}
if ($mode==='cleanup') {
    $retention=post('retention');
    if (!in_array($retention,['90','180','all'],true) || post('confirm_cleanup')!=='OPSCHONEN') {
        flash('error','E-maillog opschonen geannuleerd: bevestig met exact OPSCHONEN.');
        redirect('../admin.php?tab=external');
    }
    try {
        $pdo->beginTransaction();
        if ($retention==='all') {
            $deleted=$pdo->exec('DELETE FROM mail_log');
        } else {
            $cutoff=(new DateTimeImmutable('now',new DateTimeZone(date_default_timezone_get())))
                ->modify('-'.(int)$retention.' days')->format('Y-m-d H:i:s');
            $stmt=$pdo->prepare('DELETE FROM mail_log WHERE created_at < ?');
            $stmt->execute([$cutoff]);
            $deleted=$stmt->rowCount();
        }
        // Log cleanup in the independent admin audit trail, not the mail log being cleaned.
        audit($pdo,'mail_log.cleanup','mail_log',null,[],['retention'=>$retention,'deleted'=>$deleted]);
        $pdo->commit();
        flash('success',$deleted.' e-maillogregels opgeschoond; de actie is geregistreerd in de changelog.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('F1 e-maillog opschonen mislukt: '.$e->getMessage());
        flash('error','Het opschonen van het e-maillog is mislukt.');
    }
    redirect('../admin.php?tab=external');
}
http_response_code(400);
exit('Ongeldige e-maillogactie.');
