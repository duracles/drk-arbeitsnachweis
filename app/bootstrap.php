<?php
// Sichere Standards, bevor die Session gestartet wird.
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

$cfgFile = __DIR__ . '/../config/config.php';
if (!file_exists($cfgFile)) { return; }
$config = require $cfgFile;
date_default_timezone_set($config['timezone'] ?? 'Europe/Berlin');

try {
    $dsn = 'mysql:host=' . $config['db']['host'] . ';port=' . $config['db']['port'] . ';dbname=' . $config['db']['name'] . ';charset=' . ($config['db']['charset'] ?? 'utf8mb4');
    $pdo = new PDO($dsn, $config['db']['user'], $config['db']['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (Throwable $e) {
    $pdo = null;
}

// Datenbankerweiterung für die Mehrfachzuordnung betreuender Personen.
if ($pdo) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS mail_log (id BIGINT AUTO_INCREMENT PRIMARY KEY, recipient VARCHAR(190) NOT NULL, subject VARCHAR(255) NOT NULL, event_key VARCHAR(80) NULL, status ENUM('sent','failed') NOT NULL, error_message TEXT NULL, created_at DATETIME NOT NULL, INDEX(created_at), INDEX(status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS activity_requests (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(190) NOT NULL,
            category_id INT NOT NULL,
            description TEXT NOT NULL,
            is_recurring TINYINT(1) NOT NULL DEFAULT 0,
            estimated_effort VARCHAR(190) NOT NULL,
            benefit TEXT NOT NULL,
            instructor_contact TEXT NOT NULL,
            status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
            assigned_participant_id INT NULL,
            planned_activity_id BIGINT NULL,
            reviewed_by INT NULL,
            reviewed_at DATETIME NULL,
            decision_note TEXT NULL,
            requester_ip VARCHAR(64) NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX idx_activity_requests_status_created(status,created_at),
            INDEX idx_activity_requests_category(category_id),
            CONSTRAINT fk_activity_requests_category FOREIGN KEY(category_id) REFERENCES categories(id),
            CONSTRAINT fk_activity_requests_participant FOREIGN KEY(assigned_participant_id) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_activity_requests_reviewer FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS account_activation_tokens (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_activation_user (user_id),
            INDEX idx_activation_expires (expires_at),
            CONSTRAINT fk_activation_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS password_reset_tokens (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            request_ip VARCHAR(64) NULL,
            INDEX idx_password_reset_user (user_id),
            INDEX idx_password_reset_expires (expires_at),
            CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS remember_login_tokens (
            selector CHAR(32) PRIMARY KEY,
            user_id INT NOT NULL,
            validator_hash CHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            last_used_at DATETIME NULL,
            INDEX idx_remember_user (user_id),
            INDEX idx_remember_expires (expires_at),
            CONSTRAINT fk_remember_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS user_supervisors (
            participant_id INT NOT NULL,
            supervisor_id INT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (participant_id, supervisor_id),
            CONSTRAINT fk_user_supervisors_participant FOREIGN KEY (participant_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_user_supervisors_supervisor FOREIGN KEY (supervisor_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        // Bestehende Einzelzuordnungen werden einmalig übernommen.
        $pdo->exec("INSERT IGNORE INTO user_supervisors(participant_id, supervisor_id)
                    SELECT id, supervisor_id FROM users WHERE supervisor_id IS NOT NULL");
        $pdo->exec("CREATE TABLE IF NOT EXISTS planned_activities (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            participant_id INT NOT NULL,
            planned_date DATE NULL,
            activity_type ENUM('planned','pool') NOT NULL DEFAULT 'planned',
            keep_in_pool TINYINT(1) NOT NULL DEFAULT 1,
            pool_completed_at DATETIME NULL,
            title VARCHAR(190) NOT NULL,
            description TEXT NULL,
            category_id INT NULL,
            estimated_effort VARCHAR(190) NULL,
            recurrence_series_id CHAR(32) NULL,
            created_by INT NOT NULL,
            updated_by INT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX idx_planned_activities_participant_date (participant_id, planned_date),
            INDEX idx_planned_activities_pool (participant_id, activity_type, pool_completed_at),
            INDEX idx_planned_activities_recurrence (recurrence_series_id),
            CONSTRAINT fk_planned_activity_participant FOREIGN KEY (participant_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_planned_activity_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
            CONSTRAINT fk_planned_activity_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_planned_activity_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {
        // Die Anwendung bleibt auch bei eingeschränkten DDL-Rechten erreichbar.
    }
    try {
        $lastLoginColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'last_login_at'")->fetch();
        if (!$lastLoginColumn) {
            $pdo->exec("ALTER TABLE users ADD last_login_at DATETIME NULL AFTER activated_at");
        }

        $invitedColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'invited_at'")->fetch();
        if (!$invitedColumn) {
            $pdo->exec("ALTER TABLE users ADD invited_at DATETIME NULL AFTER active, ADD activated_at DATETIME NULL AFTER invited_at");
            // Bereits vorhandene Konten gelten als aktiviert; nur neue Einladungen starten ohne Aktivierungszeitpunkt.
            $pdo->exec("UPDATE users SET activated_at=COALESCE(created_at,NOW()) WHERE activated_at IS NULL");
        } else {
            $activatedColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'activated_at'")->fetch();
            if (!$activatedColumn) {
                $pdo->exec("ALTER TABLE users ADD activated_at DATETIME NULL AFTER invited_at");
                $pdo->exec("UPDATE users SET activated_at=COALESCE(created_at,NOW()) WHERE activated_at IS NULL");
            }
        }

        $requestEffortColumn = $pdo->query("SHOW COLUMNS FROM activity_requests LIKE 'estimated_effort'")->fetch();
        if (!$requestEffortColumn) {
            $pdo->exec("ALTER TABLE activity_requests ADD estimated_effort VARCHAR(190) NULL AFTER is_recurring");
        }
        $plannedEffortColumn = $pdo->query("SHOW COLUMNS FROM planned_activities LIKE 'estimated_effort'")->fetch();
        if (!$plannedEffortColumn) {
            $pdo->exec("ALTER TABLE planned_activities ADD estimated_effort VARCHAR(190) NULL AFTER category_id");
        }

        $column = $pdo->query("SHOW COLUMNS FROM planned_activities LIKE 'recurrence_series_id'")->fetch();
        if (!$column) {
            $pdo->exec("ALTER TABLE planned_activities ADD recurrence_series_id CHAR(32) NULL AFTER category_id, ADD INDEX idx_planned_activities_recurrence (recurrence_series_id)");
        }

        // Version 2.9.6: kalenderwochenunabhängiger Tätigkeitspool. Jede Prüfung
        // macht die Migration auch nach einem unterbrochenen Lauf sicher wiederholbar.
        $typeColumn = $pdo->query("SHOW COLUMNS FROM planned_activities LIKE 'activity_type'")->fetch();
        if (!$typeColumn) {
            $pdo->exec("ALTER TABLE planned_activities MODIFY planned_date DATE NULL, ADD activity_type ENUM('planned','pool') NOT NULL DEFAULT 'planned' AFTER planned_date");
        } elseif ($pdo->query("SHOW COLUMNS FROM planned_activities LIKE 'planned_date'")->fetch()['Null'] === 'NO') {
            $pdo->exec("ALTER TABLE planned_activities MODIFY planned_date DATE NULL");
        }
        $keepColumn = $pdo->query("SHOW COLUMNS FROM planned_activities LIKE 'keep_in_pool'")->fetch();
        if (!$keepColumn) {
            $pdo->exec("ALTER TABLE planned_activities ADD keep_in_pool TINYINT(1) NOT NULL DEFAULT 1 AFTER activity_type");
        }
        $completedColumn = $pdo->query("SHOW COLUMNS FROM planned_activities LIKE 'pool_completed_at'")->fetch();
        if (!$completedColumn) {
            $pdo->exec("ALTER TABLE planned_activities ADD pool_completed_at DATETIME NULL AFTER keep_in_pool");
        }
        $poolIndex = $pdo->query("SHOW INDEX FROM planned_activities WHERE Key_name='idx_planned_activities_pool'")->fetch();
        if (!$poolIndex) {
            $pdo->exec("ALTER TABLE planned_activities ADD INDEX idx_planned_activities_pool (participant_id,activity_type,pool_completed_at)");
        }

        // Verknüpft übernommene Plan-Tätigkeiten mit dem tatsächlichen Arbeitsnachweis.
        $workEntryColumn = $pdo->query("SHOW COLUMNS FROM work_entries LIKE 'planned_activity_id'")->fetch();
        if (!$workEntryColumn) {
            $pdo->exec("ALTER TABLE work_entries ADD planned_activity_id INT NULL AFTER weekly_report_id, ADD INDEX idx_work_entries_planned_activity (planned_activity_id)");
        }
    } catch (Throwable $e) {
        // Bei fehlenden ALTER-Rechten bleibt die übrige Anwendung erreichbar.
    }
}

function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function app_error_page(int $status, string $title, string $message, string $primaryText='Zur Anmeldung', string $primaryHref='?r=login', string $secondaryText='Zur Startseite', string $secondaryHref='?r=dashboard', string $code=''): never {
    global $config;
    http_response_code($status);
    $appName=$config['app_name']??'DRK Arbeitsnachweis';
    $statusText=$code!==''?$code:('HTTP '.$status);
    $showHome=user()!==null;
    if(!$showHome && $secondaryHref==='?r=dashboard'){$secondaryHref='?r=login';$secondaryText='Zur Anmeldung';}
    ?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#e60005"><meta name="robots" content="noindex,nofollow"><script>(function(){try{var p=localStorage.getItem('drk-theme')||'system';var d=p==='dark'||(p==='system'&&window.matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.dataset.theme=d?'dark':'light';}catch(e){}})();</script><link rel="manifest" href="manifest.webmanifest"><link rel="stylesheet" href="assets/css/app.css"><title><?=e($title)?> · <?=e($appName)?></title></head><body class="error-page-body">
<main class="error-page-shell" role="main">
 <section class="error-page-card" aria-labelledby="error-page-title">
  <div class="error-page-brand"><span class="error-cross" aria-hidden="true"></span><div><strong>Deutsches<br>Rotes<br>Kreuz</strong><small>Digitaler Arbeitsnachweis</small></div></div>
  <div class="error-page-icon" aria-hidden="true">!</div>
  <p class="eyebrow">Hinweis</p>
  <h1 id="error-page-title"><?=e($title)?></h1>
  <p class="error-page-message"><?=e($message)?></p>
  <div class="error-page-actions">
   <a class="btn red" href="<?=e($primaryHref)?>"><?=e($primaryText)?></a>
   <?php if($secondaryHref!==$primaryHref):?><a class="btn light" href="<?=e($secondaryHref)?>"><?=e($secondaryText)?></a><?php endif;?>
  </div>
  <p class="error-page-code"><?=e($statusText)?></p>
 </section>
</main>
</body></html><?php
    exit;
}
function csrf(){ if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function check_csrf(){ if(!hash_equals($_SESSION['csrf']??'', $_POST['csrf']??'')){ app_error_page(419,'Sitzung abgelaufen','Deine Sitzung ist abgelaufen oder die Seite war längere Zeit geöffnet. Bitte öffne die Anmeldung erneut und melde dich noch einmal an.','Erneut anmelden','?r=login','Zur Startseite','?r=dashboard','SESSION_ABGELAUFEN'); } }
function user(){ return $_SESSION['user']??null; }
function remember_cookie_options(int $expires): array {
    return ['expires'=>$expires,'path'=>'/','secure'=>(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'),'httponly'=>true,'samesite'=>'Lax'];
}
function clear_remember_login(PDO $pdo, bool $allForUser=false): void {
    $cookie=(string)($_COOKIE['drk_remember']??'');$parts=explode(':',$cookie,2);$selector=$parts[0]??'';
    try{if($allForUser&&user()){$pdo->prepare('DELETE FROM remember_login_tokens WHERE user_id=?')->execute([(int)user()['id']]);}
    elseif(preg_match('/^[a-f0-9]{32}$/',$selector)){$pdo->prepare('DELETE FROM remember_login_tokens WHERE selector=?')->execute([$selector]);}}catch(Throwable $e){}
    setcookie('drk_remember','',remember_cookie_options(time()-3600));unset($_COOKIE['drk_remember']);
}
function revoke_remember_logins(PDO $pdo, int $userId): void {$pdo->prepare('DELETE FROM remember_login_tokens WHERE user_id=?')->execute([$userId]);}
function create_remember_login(PDO $pdo, int $userId): void {
    try{$selector=bin2hex(random_bytes(16));$validator=bin2hex(random_bytes(32));$expires=time()+30*86400;
    $passwordStmt=$pdo->prepare('SELECT password_hash FROM users WHERE id=?');$passwordStmt->execute([$userId]);$passwordHash=(string)$passwordStmt->fetchColumn();
    $pdo->prepare('DELETE FROM remember_login_tokens WHERE expires_at<NOW()')->execute();
    $pdo->prepare('INSERT INTO remember_login_tokens(selector,user_id,validator_hash,expires_at,created_at) VALUES(?,?,?,FROM_UNIXTIME(?),NOW())')->execute([$selector,$userId,hash('sha256',$validator.$passwordHash),$expires]);
    setcookie('drk_remember',$selector.':'.$validator,remember_cookie_options($expires));$_COOKIE['drk_remember']=$selector.':'.$validator;}catch(Throwable $e){setcookie('drk_remember','',remember_cookie_options(time()-3600));}
}
function load_login_user(PDO $pdo, int $userId): ?array {
    $st=$pdo->prepare('SELECT * FROM users WHERE id=? AND active=1 AND activated_at IS NOT NULL');$st->execute([$userId]);$u=$st->fetch();if(!$u)return null;
    $roles=$pdo->prepare('SELECT r.role_key FROM roles r JOIN user_roles ur ON ur.role_id=r.id WHERE ur.user_id=?');$roles->execute([$userId]);$u['roles']=$roles->fetchAll(PDO::FETCH_COLUMN);return $u;
}
function restore_remembered_login(PDO $pdo): void {
    if(user()||empty($_COOKIE['drk_remember']))return;
    $parts=explode(':',(string)$_COOKIE['drk_remember'],2);if(count($parts)!==2||!preg_match('/^[a-f0-9]{32}$/',$parts[0])||!preg_match('/^[a-f0-9]{64}$/',$parts[1])){clear_remember_login($pdo);return;}
    [$selector,$validator]=$parts;$st=$pdo->prepare('SELECT user_id,validator_hash FROM remember_login_tokens WHERE selector=? AND expires_at>NOW()');$st->execute([$selector]);$token=$st->fetch();
    if(!$token){clear_remember_login($pdo);return;}$u=load_login_user($pdo,(int)$token['user_id']);
    if(!$u||!hash_equals((string)$token['validator_hash'],hash('sha256',$validator.(string)$u['password_hash']))){clear_remember_login($pdo);return;}
    $pdo->prepare('DELETE FROM remember_login_tokens WHERE selector=?')->execute([$selector]);session_regenerate_id(true);$_SESSION['user']=$u;create_remember_login($pdo,(int)$u['id']);audit($pdo,'remember_login','user',(int)$u['id']);
}
function require_login(){ if(!user()){ header('Location: ?r=login'); exit; } }
function role($r){ return in_array($r, user()['roles']??[], true); }
function require_role(...$rs){ require_login(); foreach($rs as $r) if(role($r)) return; app_error_page(403,'Zugriff nicht möglich','Für diesen Bereich besitzt dein Benutzerkonto keine ausreichende Berechtigung.','Zur Übersicht','?r=dashboard','Zurück','javascript:history.back()','KEINE_BERECHTIGUNG'); }
function flash($type,$msg){ $_SESSION['flash'][]=[$type,$msg]; }
function audit($pdo,$action,$entity=null,$entityId=null,$details=null){ if(!$pdo)return; $s=$pdo->prepare('INSERT INTO audit_log(user_id,action,entity,entity_id,details,ip_address,created_at) VALUES(?,?,?,?,?,?,NOW())'); $s->execute([user()['id']??null,$action,$entity,$entityId,$details,$_SERVER['REMOTE_ADDR']??null]); }
function supervisor_scope_sql(string $userAlias='u'): string {
    $sid=(int)(user()['id']??0);
    return "EXISTS (SELECT 1 FROM user_supervisors us WHERE us.participant_id={$userAlias}.id AND us.supervisor_id={$sid})";
}
function participant_supervisor_ids(PDO $pdo, int $participantId): array {
    $st=$pdo->prepare('SELECT supervisor_id FROM user_supervisors WHERE participant_id=? ORDER BY supervisor_id');
    $st->execute([$participantId]);
    return array_map('intval',$st->fetchAll(PDO::FETCH_COLUMN));
}
function save_participant_supervisors(PDO $pdo, int $participantId, array $supervisorIds): void {
    $ids=array_values(array_unique(array_filter(array_map('intval',$supervisorIds),fn($id)=>$id>0&&$id!==$participantId)));
    $pdo->prepare('DELETE FROM user_supervisors WHERE participant_id=?')->execute([$participantId]);
    $ins=$pdo->prepare('INSERT INTO user_supervisors(participant_id,supervisor_id,created_at) VALUES(?,?,NOW())');
    foreach($ids as $sid)$ins->execute([$participantId,$sid]);
    // Legacy-Spalte für Abwärtskompatibilität mit älteren Erweiterungen.
    $pdo->prepare('UPDATE users SET supervisor_id=? WHERE id=?')->execute([$ids[0]??null,$participantId]);
}
function setting($pdo,$key,$default=null){ $s=$pdo->prepare('SELECT setting_value FROM settings WHERE setting_key=?'); $s->execute([$key]); $v=$s->fetchColumn(); return $v===false?$default:$v; }

/** Deutsche, serverunabhängige Datumsdarstellung. */
function date_de($date, string $format='d.m.Y'): string {
    if (!$date) return '';
    try { $dt = $date instanceof DateTimeInterface ? $date : new DateTimeImmutable((string)$date); }
    catch (Throwable $e) { return (string)$date; }
    return $dt->format($format);
}
function weekday_de($date, bool $short=false): string {
    $days = [1=>'Montag',2=>'Dienstag',3=>'Mittwoch',4=>'Donnerstag',5=>'Freitag',6=>'Samstag',7=>'Sonntag'];
    try { $dt = $date instanceof DateTimeInterface ? $date : new DateTimeImmutable((string)$date); }
    catch (Throwable $e) { return ''; }
    $name = $days[(int)$dt->format('N')];
    return $short ? mb_substr($name,0,2).'.' : $name;
}
function month_de($date): string {
    $months=[1=>'Januar',2=>'Februar',3=>'März',4=>'April',5=>'Mai',6=>'Juni',7=>'Juli',8=>'August',9=>'September',10=>'Oktober',11=>'November',12=>'Dezember'];
    try { $dt=$date instanceof DateTimeInterface?$date:new DateTimeImmutable((string)$date); }
    catch(Throwable $e){ return ''; }
    return $months[(int)$dt->format('n')];
}
function status_label(string $status): string {
    return ['open'=>'Offen','submitted'=>'Abgeschlossen','revision'=>'Überarbeitung','approved'=>'Bestätigt'][$status] ?? $status;
}

function app_url(string $query=''): string {
    $cfg=require __DIR__.'/../config/config.php';
    $base=rtrim((string)($cfg['base_url']??''),'/');
    if($base===''){
        $scheme=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http';
        $host=$_SERVER['HTTP_HOST']??'';
        $path=rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME']??'/')),'/');
        $base=$host!==''?$scheme.'://'.$host.$path:'';
    }
    return $base.($query!==''?'/?'.ltrim($query,'?'):'');
}
function mail_enabled($pdo,string $event): bool { return setting($pdo,'mail_enabled','0')==='1' && setting($pdo,'mail_event_'.$event,'1')==='1'; }
function send_app_mail($pdo,string $to,string $subject,string $body,string $event='general'): bool {
    if(!filter_var($to,FILTER_VALIDATE_EMAIL)) return false;
    $cfg=require __DIR__.'/../config/config.php';$mail=$cfg['mail']??[];$ok=false;$error=null;
    try{
        require_once __DIR__.'/mailer.php';
        (new DrkSmtpMailer($mail))->send($to,$subject,$body,false);$ok=true;
    }catch(Throwable $e){$error=$e->getMessage();}
    try{$pdo->prepare('INSERT INTO mail_log(recipient,subject,event_key,status,error_message,created_at) VALUES(?,?,?,?,?,NOW())')->execute([$to,$subject,$event,$ok?'sent':'failed',$error]);}catch(Throwable $ignore){}
    return $ok;
}
function mail_template($pdo,string $headline,string $text,string $link=''): string {
    $org=setting($pdo,'organization_name','DRK Arbeitsnachweis');
    $body=$headline."\n\n".$text;
    if($link!=='')$body.="\n\nDirekt öffnen: ".$link;
    return $body."\n\nViele Grüße\n".$org;
}
function create_account_invitation(PDO $pdo,int $userId,string $email,string $firstName,int $validHours=48): array {
    $raw=bin2hex(random_bytes(32));
    $hash=hash('sha256',$raw);
    $pdo->prepare('DELETE FROM account_activation_tokens WHERE user_id=? AND used_at IS NULL')->execute([$userId]);
    $expires=(new DateTimeImmutable('now'))->modify('+'.$validHours.' hours')->format('Y-m-d H:i:s');
    $pdo->prepare('INSERT INTO account_activation_tokens(user_id,token_hash,expires_at,created_at) VALUES(?,?,?,NOW())')->execute([$userId,$hash,$expires]);
    $pdo->prepare('UPDATE users SET invited_at=NOW(),activated_at=NULL WHERE id=?')->execute([$userId]);
    $link=app_url('r=activate-account&token='.urlencode($raw));
    $text="Hallo ".$firstName.",

für dich wurde ein Benutzerkonto im DRK Arbeitsnachweis eingerichtet. Über den folgenden Link kannst du innerhalb von ".$validHours." Stunden dein persönliches Passwort festlegen.

Solltest du diese Nachricht nicht erwartet haben, wende dich bitte an deine Ausbilder.";
    $sent=false;
    if(mail_enabled($pdo,'activation')){
        $sent=send_app_mail($pdo,$email,'Dein neuer Zugang · DRK Arbeitsnachweis',mail_template($pdo,'Willkommen beim DRK Arbeitsnachweis',$text,$link),'activation');
    }
    return ['sent'=>$sent,'link'=>$link,'expires_hours'=>$validHours];
}
function send_mail_simple($pdo,$to,$subject,$body){ return send_app_mail($pdo,(string)$to,(string)$subject,(string)$body,'legacy'); }

require_once __DIR__.'/reminders.php';
if($pdo){try{migrate_report_reminders($pdo);}catch(Throwable $e){error_log('DRK Erinnerungsmigration fehlgeschlagen: '.$e->getMessage());}}
if($pdo){try{restore_remembered_login($pdo);}catch(Throwable $e){setcookie('drk_remember','',remember_cookie_options(time()-3600));}}
