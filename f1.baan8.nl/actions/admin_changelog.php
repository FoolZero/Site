<?php
/** Changelog CSV export and deliberate cleanup; both actions require an admin and a CSRF token. */
require dirname(__DIR__).'/includes/bootstrap.php';
require_admin();
if (!is_post()) { http_response_code(405); header('Allow: POST'); exit('Alleen POST toegestaan.'); }
verify_csrf();
$mode=post('mode');
if ($mode==='export') {
    // Stream *all* rows, not just the 250 most recent records displayed in admin.php.
    // Use CSV quoting and escape spreadsheet formula prefixes in every text field.
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="f1-changelog-'.date('Ymd-His').'.csv"');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    $out=fopen('php://output','wb');
    fwrite($out,"\xEF\xBB\xBF"); // UTF-8 BOM for Excel.
    fputcsv($out,['ID','Tijd','Administrator','Actie','Objecttype','Object-ID','Voor (JSON)','Na (JSON)','IP-adres'],';');
    $stmt=$pdo->query('SELECT c.id,c.created_at,u.username,c.action_name,c.entity_type,c.entity_id,c.before_json,c.after_json,c.ip_address FROM admin_changelog c LEFT JOIN users u ON u.id=c.actor_user_id ORDER BY c.created_at ASC,c.id ASC');
    while ($row=$stmt->fetch(PDO::FETCH_ASSOC)) {
        $fields=[];
        foreach ($row as $value) {
            $text=(string)($value??'');
            // Even with intervening whitespace, a leading spreadsheet operator must be literal.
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
        flash('error','Opschonen geannuleerd: bevestig met exact OPSCHONEN.');
        redirect('../admin.php?tab=changelog');
    }
    try {
        $pdo->beginTransaction();
        if ($retention==='all') {
            $deleted=$pdo->exec('DELETE FROM admin_changelog');
        } else {
            $cutoff=(new DateTimeImmutable('now',new DateTimeZone('Europe/Amsterdam')))
                ->modify('-'.(int)$retention.' days')->format('Y-m-d H:i:s');
            $stmt=$pdo->prepare('DELETE FROM admin_changelog WHERE created_at < ?');
            $stmt->execute([$cutoff]);
            $deleted=$stmt->rowCount();
        }
        // Preserve an audit record *of the cleanup itself*, even for a full reset.
        audit($pdo,'changelog.cleanup','admin_changelog',null,[],['retention'=>$retention,'deleted'=>$deleted]);
        $pdo->commit();
        flash('success',$deleted.' changelogregels opgeschoond; de opschoonactie is geregistreerd.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('F1 changelog opschonen mislukt: '.$e->getMessage());
        flash('error','Het opschonen is mislukt. Er zijn geen logregels verwijderd.');
    }
    redirect('../admin.php?tab=changelog');
}
http_response_code(400);
exit('Ongeldige changelog-actie.');
