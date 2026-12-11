<?php
declare(strict_types=1);
function user(): ?array { static $u=false; global $pdo; if ($u!==false) return $u; if (empty($_SESSION['user_id'])) return $u=null; $s=$pdo->prepare('SELECT * FROM users WHERE id=?'); $s->execute([$_SESSION['user_id']]); return $u=$s->fetch() ?: null; }
function require_login(): void { if (!user()) { flash('error','Log eerst in.'); redirect('login.php'); } if (!(bool)user()['is_active']) { session_destroy(); exit('Dit account is uitgeschakeld.'); } }
function is_admin(): bool { return (user()['role'] ?? '') === 'admin'; }
function require_admin(): void { require_login(); if (!is_admin()) { http_response_code(403); exit('Alleen toegankelijk voor administrators.'); } }
