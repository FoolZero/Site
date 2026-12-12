<?php
declare(strict_types=1);
function admin_race_score_overview(PDO $pdo,int $raceId): array {
    $q=$pdo->prepare('SELECT u.id,u.username,u.display_name,p.id AS prediction_id,COALESCE(SUM(s.points),0) AS points,COUNT(s.id) AS scored_events FROM users u LEFT JOIN predictions p ON p.user_id=u.id AND p.race_id=? LEFT JOIN participant_scores s ON s.user_id=u.id AND s.race_id=? WHERE u.is_active=1 GROUP BY u.id,p.id ORDER BY points DESC,COALESCE(u.display_name,u.username),u.id');
    $q->execute([$raceId,$raceId]);return $q->fetchAll();
}
