<?php
if(!file_exists(__DIR__.'/../config/config.php')){header('Location: install.php');exit;}
require __DIR__.'/../app/bootstrap.php'; require __DIR__.'/../app/layout.php';
if(!$pdo){app_error_page(500,'Dienst vorübergehend nicht verfügbar','Die Anwendung kann die Datenbank aktuell nicht erreichen. Bitte versuche es in wenigen Minuten erneut.','Erneut versuchen','?r=login','Zurück','javascript:history.back()','DATENBANK_NICHT_ERREICHBAR');}
$r=$_GET['r']??'dashboard';
if($r==='request-activity'){
 $categories=$pdo->query('SELECT id,name,description,color FROM categories WHERE active=1 ORDER BY sort_order,name')->fetchAll();
 $success=false;
 if($_SERVER['REQUEST_METHOD']==='POST'){
  check_csrf();
  $title=trim((string)($_POST['title']??''));
  $categoryId=(int)($_POST['category_id']??0);
  $description=trim((string)($_POST['description']??''));
  $benefit=trim((string)($_POST['benefit']??''));
  $instructor=trim((string)($_POST['instructor_contact']??''));
  $recurring=!empty($_POST['is_recurring'])?1:0;
  $estimatedEffort=trim((string)($_POST['estimated_effort']??''));
  $validCategory=in_array($categoryId,array_map(fn($x)=>(int)$x['id'],$categories),true);
  if($title===''||mb_strlen($title)>190||!$validCategory||$description===''||$estimatedEffort===''||mb_strlen($estimatedEffort)>190||$benefit===''||$instructor===''){
   flash('error','Bitte fülle alle Pflichtfelder vollständig aus.');
  }else{
   $st=$pdo->prepare("INSERT INTO activity_requests(title,category_id,description,is_recurring,estimated_effort,benefit,instructor_contact,status,requester_ip,created_at,updated_at) VALUES(?,?,?,?,?,?,?,'pending',?,NOW(),NOW())");
   $st->execute([$title,$categoryId,$description,$recurring,$estimatedEffort,$benefit,$instructor,$_SERVER['REMOTE_ADDR']??null]);
   $requestId=(int)$pdo->lastInsertId();
   audit($pdo,'public_activity_request_create','activity_request',$requestId,$title);
   $success=true;
   try {
    if(mail_enabled($pdo,'activity_request')){
     $recipients=$pdo->query("SELECT DISTINCT u.email FROM users u
      JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id
      WHERE u.active=1 AND u.activated_at IS NOT NULL AND r.role_key IN ('supervisor','admin')")->fetchAll(PDO::FETCH_COLUMN);
     $body=mail_template($pdo,'Neue Tätigkeitsanfrage','Eine neue Tätigkeitsanfrage wartet auf Prüfung.',app_url('r=activity-requests&open='.$requestId));
     foreach($recipients as $email){
      send_app_mail($pdo,(string)$email,'Neue Tätigkeitsanfrage · DRK Arbeitsnachweis',$body,'activity_request');
     }
    }
   } catch(Throwable $error){
    error_log('DRK: Benachrichtigung zur Tätigkeitsanfrage '.$requestId.' konnte nicht verarbeitet werden.');
   }
  }
 }
 render_header('Tätigkeit anfordern');?>
 <section class="public-request-page">
  <div class="public-request-shell">
   <header class="public-request-hero"><p class="eyebrow">Öffentliche Anfrage</p><h1>Tätigkeit vorschlagen</h1><p>Schlage eine sinnvolle Tätigkeit für einen Durchgang vor. Die Anfrage wird von unseren Ausbildern geprüft und anschließend einer teilnehmenden Person zugeordnet.</p></header>
   <?php if($success):?><div class="request-success"><span>✓</span><div><h2>Vielen Dank für die Anfrage</h2><p>Der Vorschlag wurde übermittelt und wird nun durch einen Ausbilder geprüft.</p></div></div><?php else:?>
   <form method="post" class="public-request-form card"><input type="hidden" name="csrf" value="<?=csrf()?>">
    <div class="request-form-grid"><label><span>Tätigkeit *</span><input type="text" name="title" maxlength="190" value="<?=e($_POST['title']??'')?>" placeholder="Kurze Bezeichnung der Tätigkeit" required></label><label><span>Kategorie *</span><select name="category_id" required><option value="">Bitte auswählen</option><?php foreach($categories as $cat):?><option value="<?=$cat['id']?>" <?=((int)($_POST['category_id']??0)===(int)$cat['id'])?'selected':''?>><?=e($cat['name'])?></option><?php endforeach;?></select></label></div>
    <label><span>Genaue Beschreibung *</span><textarea name="description" rows="7" placeholder="Was genau soll durchgeführt werden? Welche Ergebnisse werden erwartet?" required><?=e($_POST['description']??'')?></textarea></label>
    <label class="request-checkbox"><input type="checkbox" name="is_recurring" value="1" data-recurring-effort-toggle <?=!empty($_POST['is_recurring'])?'checked':''?>><span><strong>Wiederkehrende Aufgabe</strong><small>Die Tätigkeit soll während des Durchgangs regelmäßig am gleichen Wochentag stattfinden.</small></span></label>
    <label><span data-estimated-effort-label><?=!empty($_POST['is_recurring'])?'Geschätzter Zeitaufwand (pro Woche) *':'Geschätzter Zeitaufwand (einmalig) *'?></span><input type="text" name="estimated_effort" maxlength="190" value="<?=e($_POST['estimated_effort']??'')?>" placeholder="z. B. 30 Minuten, ca. 2 Stunden oder ein halber Tag" required></label>
    <label><span>Welchen Mehrwert bringt die Tätigkeit? *</span><textarea name="benefit" rows="5" placeholder="Welche Lernziele, Erfahrungen oder Vorteile entstehen für die teilnehmende Person und den Durchgang?" required><?=e($_POST['benefit']??'')?></textarea></label>
    <label><span>Wer leitet sie an? *</span><textarea name="instructor_contact" rows="4" placeholder="Name und Erreichbarkeit der anleitenden Person" required><?=e($_POST['instructor_contact']??'')?></textarea></label>
    <div class="request-form-actions"><button class="btn red">Anfrage absenden</button><a class="btn secondary" href="?r=login">Zur Anmeldung</a></div>
   </form><?php endif;?>
  </div>
 </section><?php render_footer();exit;
}
if($r==='forgot-password'){
 if(user()){header('Location:?r=dashboard');exit;}
 $submitted=false;
 if($_SERVER['REQUEST_METHOD']==='POST'){
  check_csrf();$email=mb_strtolower(trim((string)($_POST['email']??'')));$submitted=true;
  if(filter_var($email,FILTER_VALIDATE_EMAIL)){
   $q=$pdo->prepare('SELECT id,first_name,email FROM users WHERE email=? AND active=1 AND activated_at IS NOT NULL LIMIT 1');$q->execute([$email]);$resetUser=$q->fetch();
   if($resetUser){
    $recent=$pdo->prepare('SELECT created_at FROM password_reset_tokens WHERE user_id=? ORDER BY created_at DESC LIMIT 1');$recent->execute([(int)$resetUser['id']]);$lastRequest=$recent->fetchColumn();
    if(!$lastRequest||strtotime((string)$lastRequest)<=time()-60){
     $raw=bin2hex(random_bytes(32));$expires=(new DateTimeImmutable('+60 minutes'))->format('Y-m-d H:i:s');
     $pdo->beginTransaction();
     try{
      $pdo->prepare('UPDATE password_reset_tokens SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')->execute([(int)$resetUser['id']]);
      $pdo->prepare('INSERT INTO password_reset_tokens(user_id,token_hash,expires_at,created_at,request_ip) VALUES(?,?,?,NOW(),?)')->execute([(int)$resetUser['id'],hash('sha256',$raw),$expires,$_SERVER['REMOTE_ADDR']??null]);
      $pdo->commit();
      $link=app_url('r=reset-password&token='.urlencode($raw));
      $text="Hallo ".$resetUser['first_name'].",\n\nfür dein Benutzerkonto wurde das Zurücksetzen des Passworts angefordert. Über den folgenden Link kannst du innerhalb von 60 Minuten ein neues Passwort festlegen.\n\nWenn du diese Anfrage nicht gestellt hast, kannst du diese Nachricht ignorieren.";
      if(mail_enabled($pdo,'password_reset'))send_app_mail($pdo,$resetUser['email'],'Passwort zurücksetzen · DRK Arbeitsnachweis',mail_template($pdo,'Neues Passwort festlegen',$text,$link),'password_reset');
      audit($pdo,'password_reset_requested','user',(int)$resetUser['id']);
     }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();}
    }
   }
  }
 }
 render_header('Passwort vergessen');?>
 <div class="card login activation-card password-reset-card"><p class="eyebrow">Zugang wiederherstellen</p><h1>Passwort vergessen?</h1>
 <?php if($submitted):?><div class="request-success"><span>✓</span><div><h2>Anfrage erhalten</h2><p>Wenn ein aktives Benutzerkonto zu dieser E-Mail-Adresse existiert und der E-Mail-Versand aktiviert ist, wurde ein Link zum Zurücksetzen des Passworts versendet. Der Link ist 60 Minuten gültig.</p></div></div><a class="btn light" href="?r=login">Zurück zur Anmeldung</a>
 <?php else:?><p class="muted">Gib die E-Mail-Adresse deines Benutzerkontos ein. Du erhältst anschließend einen zeitlich begrenzten Link.</p><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><div class="form-group"><label>E-Mail-Adresse</label><input type="email" name="email" autocomplete="email" required autofocus></div><button class="btn red">Link anfordern</button><a class="login-secondary-link" href="?r=login">Zurück zur Anmeldung</a></form><?php endif;?></div>
 <?php render_footer();exit;
}
if($r==='reset-password'){
 if(user()){header('Location:?r=dashboard');exit;}
 $token=trim((string)($_GET['token']??$_POST['token']??''));$reset=null;
 if($token!==''){$q=$pdo->prepare('SELECT t.id token_id,t.user_id,t.expires_at,t.used_at,u.first_name,u.active,u.activated_at FROM password_reset_tokens t JOIN users u ON u.id=t.user_id WHERE t.token_hash=? LIMIT 1');$q->execute([hash('sha256',$token)]);$reset=$q->fetch();}
 $valid=$reset&&$reset['active']&&$reset['activated_at']&&!$reset['used_at']&&strtotime($reset['expires_at'])>=time();
 if($_SERVER['REQUEST_METHOD']==='POST'){
  check_csrf();$password=(string)($_POST['password']??'');$password2=(string)($_POST['password2']??'');
  if(!$valid){flash('error','Dieser Link ist ungültig oder abgelaufen. Bitte fordere einen neuen Link an.');}
  elseif(strlen($password)<10){flash('error','Das Passwort muss mindestens 10 Zeichen lang sein.');}
  elseif($password!==$password2){flash('error','Die beiden Passwörter stimmen nicht überein.');}
  else{
   $pdo->beginTransaction();
   try{
    $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),(int)$reset['user_id']]);
    $pdo->prepare('UPDATE password_reset_tokens SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')->execute([(int)$reset['user_id']]);
    revoke_remember_logins($pdo,(int)$reset['user_id']);$pdo->commit();audit($pdo,'password_reset_completed','user',(int)$reset['user_id']);
    flash('success','Dein Passwort wurde geändert. Du kannst dich jetzt mit dem neuen Passwort anmelden.');header('Location:?r=login');exit;
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error','Das Passwort konnte nicht geändert werden. Bitte versuche es erneut.');}
  }
 }
 render_header('Neues Passwort');?>
 <div class="card login activation-card password-reset-card"><p class="eyebrow">Zugang wiederherstellen</p><h1>Neues Passwort festlegen</h1>
 <?php if($valid):?><p>Hallo <?=e($reset['first_name'])?>, vergib jetzt ein neues Passwort für dein Benutzerkonto.</p><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="token" value="<?=e($token)?>"><div class="form-group"><label>Neues Passwort</label><input type="password" name="password" minlength="10" autocomplete="new-password" required><small class="muted">Mindestens 10 Zeichen.</small></div><div class="form-group"><label>Passwort wiederholen</label><input type="password" name="password2" minlength="10" autocomplete="new-password" required></div><button class="btn red">Passwort speichern</button></form><p class="activation-expiry">Der Link ist gültig bis <?=e(date_de($reset['expires_at'],'d.m.Y H:i'))?> Uhr.</p>
 <?php else:?><div class="request-success activation-invalid"><span>!</span><div><h2>Link nicht mehr gültig</h2><p>Der Link ist ungültig, wurde bereits verwendet oder ist abgelaufen.</p></div></div><a class="btn red" href="?r=forgot-password">Neuen Link anfordern</a> <a class="btn light" href="?r=login">Zur Anmeldung</a><?php endif;?></div>
 <?php render_footer();exit;
}
if($r==='activate-account'){
 if(user()){header('Location:?r=dashboard');exit;}
 $token=trim((string)($_GET['token']??$_POST['token']??''));
 $activation=null;
 if($token!==''){
  $q=$pdo->prepare("SELECT t.id token_id,t.user_id,t.expires_at,t.used_at,u.first_name,u.last_name,u.email,u.active FROM account_activation_tokens t JOIN users u ON u.id=t.user_id WHERE t.token_hash=? LIMIT 1");
  $q->execute([hash('sha256',$token)]);$activation=$q->fetch();
 }
 $valid=$activation&&$activation['active']&&!$activation['used_at']&&strtotime($activation['expires_at'])>=time();
 if($_SERVER['REQUEST_METHOD']==='POST'){
  check_csrf();
  $password=(string)($_POST['password']??'');$password2=(string)($_POST['password2']??'');
  if(!$valid){flash('error','Dieser Aktivierungslink ist ungültig oder abgelaufen. Bitte fordere über deine Administration eine neue Einladung an.');}
  elseif(strlen($password)<10){flash('error','Das Passwort muss mindestens 10 Zeichen lang sein.');}
  elseif($password!==$password2){flash('error','Die beiden Passwörter stimmen nicht überein.');}
  else{
   $pdo->beginTransaction();
   try{
    $pdo->prepare('UPDATE users SET password_hash=?,activated_at=NOW() WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),(int)$activation['user_id']]);
    $pdo->prepare('UPDATE account_activation_tokens SET used_at=NOW() WHERE id=?')->execute([(int)$activation['token_id']]);
    $pdo->prepare('UPDATE account_activation_tokens SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')->execute([(int)$activation['user_id']]);
    $pdo->commit();audit($pdo,'account_activated','user',(int)$activation['user_id']);
    flash('success','Dein Passwort wurde gespeichert. Du kannst dich jetzt anmelden.');header('Location:?r=login');exit;
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error','Das Passwort konnte nicht gespeichert werden. Bitte versuche es erneut.');}
  }
 }
 render_header('Account aktivieren');?>
 <div class="card login activation-card"><p class="eyebrow">Neuer Zugang</p><h1>Account aktivieren</h1>
 <?php if($valid):?><p>Hallo <?=e($activation['first_name'])?>, lege jetzt dein persönliches Passwort für den DRK Arbeitsnachweis fest.</p><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="token" value="<?=e($token)?>"><div class="form-group"><label>Neues Passwort</label><input type="password" name="password" minlength="10" autocomplete="new-password" required><small class="muted">Mindestens 10 Zeichen.</small></div><div class="form-group"><label>Passwort wiederholen</label><input type="password" name="password2" minlength="10" autocomplete="new-password" required></div><button class="btn red">Passwort festlegen</button></form><p class="activation-expiry">Der Link ist gültig bis <?=e(date_de($activation['expires_at'],'d.m.Y H:i'))?> Uhr.</p>
 <?php else:?><div class="request-success activation-invalid"><span>!</span><div><h2>Link nicht mehr gültig</h2><p>Der Aktivierungslink ist ungültig, wurde bereits verwendet oder ist abgelaufen. Bitte wende dich an deine Administration.</p></div></div><a class="btn light" href="?r=login">Zur Anmeldung</a><?php endif;?></div>
 <?php render_footer();exit;
}
if($r==='login'){
 if(user()){header('Location:?r=dashboard');exit;}
 if($_SERVER['REQUEST_METHOD']==='POST'){check_csrf();$s=$pdo->prepare('SELECT * FROM users WHERE email=? AND active=1 AND activated_at IS NOT NULL');$s->execute([trim($_POST['email'])]);$u=$s->fetch();if($u&&password_verify($_POST['password'],$u['password_hash'])){$pdo->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?')->execute([$u['id']]);$u['last_login_at']=date('Y-m-d H:i:s');$rs=$pdo->prepare('SELECT r.role_key FROM roles r JOIN user_roles ur ON ur.role_id=r.id WHERE ur.user_id=?');$rs->execute([$u['id']]);$u['roles']=$rs->fetchAll(PDO::FETCH_COLUMN);session_regenerate_id(true);$_SESSION['user']=$u;if(!empty($_POST['remember_login']))create_remember_login($pdo,(int)$u['id']);else clear_remember_login($pdo);audit($pdo,'login','user',$u['id'],!empty($_POST['remember_login'])?'30 Tage gemerkt':null);header('Location:?r=dashboard');exit;}flash('error','Anmeldung fehlgeschlagen.');}
 render_header('Anmelden');?><div class="card login"><h1>Arbeitsnachweis</h1><p class="muted">Bitte melde dich mit deinem persönlichen Account an.</p><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><div class="form-group"><label>E-Mail-Adresse</label><input type="email" name="email" autocomplete="username" required autofocus></div><div class="form-group"><div class="login-label-row"><label>Passwort</label><a href="?r=forgot-password">Passwort vergessen?</a></div><input type="password" name="password" autocomplete="current-password" required></div><label class="remember-login-option"><input type="checkbox" name="remember_login" value="1"><span><strong>Login merken</strong><small>Auf diesem Gerät 30 Tage angemeldet bleiben. Nicht auf gemeinsam genutzten Geräten verwenden.</small></span></label><button class="btn red">Anmelden</button></form></div><?php render_footer();exit;
}
if($r==='logout'){audit($pdo,'logout');clear_remember_login($pdo);session_destroy();header('Location:?r=login');exit;}
require_login();
function get_report($pdo,$uid,$year,$week){
 $m=new DateTime();$m->setISODate($year,$week);$start=$m->format('Y-m-d');$m->modify('+6 days');$end=$m->format('Y-m-d');
 $u=$pdo->prepare('SELECT cohort_id,weekly_minutes FROM users WHERE id=?');$u->execute([$uid]);$x=$u->fetch();
 $s=$pdo->prepare('SELECT * FROM weekly_reports WHERE user_id=? AND iso_year=? AND calendar_week=?');$s->execute([$uid,$year,$week]);$rep=$s->fetch();
 if(!$rep){
  $pdo->prepare('INSERT INTO weekly_reports(user_id,cohort_id,iso_year,calendar_week,week_start,week_end,target_minutes,actual_minutes,status,created_at,updated_at) VALUES(?,?,?,?,?,?,?,0,"open",NOW(),NOW())')->execute([$uid,$x['cohort_id'],$year,$week,$start,$end,$x['weekly_minutes']]);
  $id=$pdo->lastInsertId();$s=$pdo->prepare('SELECT * FROM weekly_reports WHERE id=?');$s->execute([$id]);$rep=$s->fetch();
 }elseif(in_array($rep['status'],['open','revision'],true)&&(int)$rep['target_minutes']!==(int)$x['weekly_minutes']){
  $pdo->prepare('UPDATE weekly_reports SET target_minutes=?,updated_at=NOW() WHERE id=?')->execute([(int)$x['weekly_minutes'],(int)$rep['id']]);$rep['target_minutes']=(int)$x['weekly_minutes'];
 }
 return $rep;
}
if($r==='dashboard'){
 render_header('Übersicht');$uid=user()['id'];
 if(role('participant')){
  $now=new DateTime();$rep=get_report($pdo,$uid,(int)$now->format('o'),(int)$now->format('W'));
  $stat=$pdo->prepare('SELECT COUNT(*) activities,COUNT(DISTINCT work_date) documented_days,COUNT(DISTINCT category_id) used_categories FROM work_entries WHERE weekly_report_id=?');$stat->execute([$rep['id']]);$stats=$stat->fetch()?:['activities'=>0,'documented_days'=>0,'used_categories'=>0];
  $comment=$pdo->prepare("SELECT c.comment_text,c.created_at,u.first_name,u.last_name FROM report_comments c JOIN weekly_reports w ON w.id=c.weekly_report_id JOIN users u ON u.id=c.author_user_id WHERE w.user_id=? AND c.visibility='visible' ORDER BY c.created_at DESC LIMIT 1");$comment->execute([$uid]);$lastComment=$comment->fetch();
  $activities=$pdo->prepare('SELECT e.description,e.work_date,e.created_at,c.name category,c.color FROM work_entries e JOIN weekly_reports w ON w.id=e.weekly_report_id JOIN categories c ON c.id=e.category_id WHERE w.user_id=? ORDER BY e.created_at DESC LIMIT 5');$activities->execute([$uid]);$recent=$activities->fetchAll();
  $upcomingStmt=$pdo->prepare('SELECT pa.id,DATE(pa.planned_date) planned_date,pa.title,pa.estimated_effort,pa.recurrence_series_id,c.name category,c.color category_color,EXISTS(SELECT 1 FROM work_entries we WHERE we.planned_activity_id=pa.id) imported FROM planned_activities pa LEFT JOIN categories c ON c.id=pa.category_id WHERE pa.participant_id=? AND DATE(pa.planned_date)>=CURDATE() ORDER BY DATE(pa.planned_date),pa.created_at,pa.id LIMIT 6');$upcomingStmt->execute([$uid]);$upcomingTasks=$upcomingStmt->fetchAll();
  $poolDashboardStmt=$pdo->prepare('SELECT pa.id,pa.title,pa.estimated_effort,pa.keep_in_pool,c.name category,c.color category_color FROM planned_activities pa LEFT JOIN categories c ON c.id=pa.category_id WHERE pa.participant_id=? AND pa.activity_type="pool" AND pa.pool_completed_at IS NULL ORDER BY pa.created_at,pa.id LIMIT 6');$poolDashboardStmt->execute([$uid]);$dashboardPoolTasks=$poolDashboardStmt->fetchAll();
  $start=new DateTimeImmutable($rep['week_start']);$end=new DateTimeImmutable($rep['week_end']);
  ?>
  <section class="dashboard-page">
   <header class="dashboard-hero"><h1>Hallo <?=e(user()['first_name'])?> <span aria-hidden="true">👋</span></h1><p>Schön, dass du da bist. Hier behältst du den Überblick über deine Woche.</p></header>
   <div class="week-heading-row"><div class="week-heading"><span class="heading-icon"><?=ui_icon('calendar')?></span><div><h2>Kalenderwoche <?=e($rep['calendar_week'])?></h2><p><?=e($start->format('d.'))?> <?=e(month_de($start))?> – <?=e($end->format('d.'))?> <?=e(month_de($end))?> <?=e($end->format('Y'))?></p></div></div><a class="btn red dashboard-primary dashboard-primary-quick" href="?r=week"><?=ui_icon('calendar')?> Arbeitsnachweis öffnen <span>›</span></a></div>
   <section class="upcoming-tasks-card">
    <header><div><p class="eyebrow">Dein Wochenplan</p><h2>Deine nächsten Aufgaben</h2><p>Die nächsten für dich geplanten Tätigkeiten auf einen Blick.</p></div><a href="?r=activities">Alle Tätigkeiten anzeigen →</a></header>
    <?php if($upcomingTasks):?><div class="upcoming-tasks-list"><?php foreach($upcomingTasks as $task):$taskDate=new DateTimeImmutable($task['planned_date']);$taskWeek=(int)$taskDate->format('W');$taskYear=(int)$taskDate->format('o');?><a class="upcoming-task-item <?=$task['imported']?'is-imported':''?>" href="?r=activities&year=<?=$taskYear?>&week=<?=$taskWeek?>"><span class="upcoming-task-date"><b><?=e(weekday_de($taskDate,true))?></b><strong><?=e($taskDate->format('d.m.'))?></strong></span><span class="upcoming-task-main"><span class="upcoming-task-title"><?=e($task['title'])?></span><small><?php if($task['category']):?><i style="--task-color:<?=e($task['category_color'])?>"></i><?=e($task['category'])?><?php else:?>Ohne Kategorie<?php endif;?><?php if($task['estimated_effort']):?> · <?=e($task['estimated_effort'])?><?php endif;?><?php if($task['recurrence_series_id']):?> · ↻ wöchentlich<?php endif;?></small></span><?php if($task['imported']):?><span class="upcoming-task-status" title="Bereits in den Arbeitsnachweis übernommen" aria-label="Bereits übernommen">✓</span><?php else:?><span class="upcoming-task-arrow" aria-hidden="true">›</span><?php endif;?></a><?php endforeach;?></div><?php else:?><div class="upcoming-tasks-empty"><span aria-hidden="true">✓</span><div><strong>Aktuell sind keine weiteren Aufgaben geplant.</strong><p>Neue Tätigkeiten erscheinen hier automatisch, sobald sie deinem Wochenplan hinzugefügt wurden.</p></div></div><?php endif;?>
   </section>
   <?php if($dashboardPoolTasks):?><section class="upcoming-tasks-card pool-dashboard-card"><header><div><p class="eyebrow">Tätigkeitspool</p><h2>Offene Aufgaben aus deinem Pool</h2><p>Aufgaben ohne feste Tageszuordnung.</p></div><a href="?r=activities">Pool öffnen →</a></header><div class="upcoming-tasks-list"><?php foreach($dashboardPoolTasks as $task):?><a class="upcoming-task-item" href="?r=activities"><span class="upcoming-task-date pool-pin">📌</span><span class="upcoming-task-main"><span class="upcoming-task-title"><?=e($task['title'])?></span><small><?=e($task['category']?:'Ohne Kategorie')?><?=$task['estimated_effort']?' · '.e($task['estimated_effort']):''?></small></span><span class="upcoming-task-arrow">›</span></a><?php endforeach;?></div></section><?php endif;?>
   <div class="dashboard-stats">
    <article class="dashboard-stat stat-blue"><span class="stat-icon"><?=ui_icon('calendar')?></span><div><small>Aktuelle Woche</small><strong>KW <?=e($rep['calendar_week'])?></strong><span class="badge status-<?=e($rep['status'])?>"><?=e(status_label($rep['status']))?></span></div></article>
    <article class="dashboard-stat stat-green"><span class="stat-icon"><?=ui_icon('file')?></span><div><small>Tätigkeiten</small><strong><?=e($stats['activities'])?></strong><span class="soft-label">dokumentiert</span></div></article>
    <article class="dashboard-stat stat-orange"><span class="stat-icon"><?=ui_icon('clock')?></span><div><small>Dokumentierte Tage</small><strong><?=e($stats['documented_days'])?> von 7</strong><span class="soft-label">Tage erfasst</span></div></article>
    <article class="dashboard-stat stat-purple"><span class="stat-icon"><?=ui_icon('tag')?></span><div><small>Kategorien genutzt</small><strong><?=e($stats['used_categories'])?></strong><span class="soft-label">in dieser Woche</span></div></article>
   </div>
   <?php if($lastComment):?><section class="info-card feedback-card"><span class="info-icon">💬</span><div><h3>Letzte Rückmeldung deines Ausbilders</h3><p><?=nl2br(e($lastComment['comment_text']))?></p></div><time>Stand: <?=e(date_de($lastComment['created_at']))?></time></section><?php endif;?>
   <section class="workflow-card"><h3>So funktioniert dein Arbeitsnachweis</h3><div class="workflow-grid workflow-grid-five"><div class="workflow-featured"><span class="workflow-icon red"><?=ui_icon('calendar')?></span><div><b>Tätigkeiten einsehen</b><p>Prüfe deinen Wochenplan und öffne die Details deiner nächsten Aufgaben.</p></div></div><div><span class="workflow-icon blue"><?=ui_icon('book')?></span><div><b>Arbeitsnachweis öffnen</b><p>Öffne die aktuelle Woche oder übernimm eine geplante Tätigkeit direkt.</p></div></div><div><span class="workflow-icon orange"><?=ui_icon('file')?></span><div><b>Tätigkeiten dokumentieren</b><p>Erfasse deine Arbeit mit Zeitaufwand und einer kurzen Beschreibung.</p></div></div><div><span class="workflow-icon green"><?=ui_icon('check')?></span><div><b>Woche abschließen</b><p>Reiche den vollständigen Nachweis bei deinen Ausbildern ein.</p></div></div><div><span class="workflow-icon purple"><?=ui_icon('bell')?></span><div><b>Feedback erhalten</b><p>Erhalte eine Rückmeldung oder die Bestätigung deiner Woche.</p></div></div></div></section>
   <section class="recent-card"><header><h3>Deine letzten Aktivitäten</h3><a href="?r=history">Alle Aktivitäten anzeigen →</a></header><?php if($recent):?><div class="recent-list"><?php foreach($recent as $a):?><div class="recent-item"><span class="recent-dot" style="--activity-color:<?=e($a['color'])?>"><?=ui_icon('file')?></span><div><b><?=e($a['description'])?></b><small><?=e(date_de($a['work_date']))?> · <?=e($a['category'])?></small></div></div><?php endforeach;?></div><?php else:?><p class="empty-inline">Noch keine Tätigkeiten dokumentiert.</p><?php endif;?></section>
  </section>
  <?php
 }
 if(role('supervisor')||role('admin')){
  $scope=role('admin')?'1=1':supervisor_scope_sql('u');
  $q=(int)$pdo->query("SELECT COUNT(*) FROM weekly_reports w JOIN users u ON u.id=w.user_id WHERE $scope AND w.status='submitted'")->fetchColumn();
  $o=(int)$pdo->query("SELECT COUNT(*) FROM weekly_reports w JOIN users u ON u.id=w.user_id WHERE $scope AND w.status='open'")->fetchColumn();
  $rev=(int)$pdo->query("SELECT COUNT(*) FROM weekly_reports w JOIN users u ON u.id=w.user_id WHERE $scope AND w.status='revision'")->fetchColumn();
  $a=(int)$pdo->query("SELECT COUNT(*) FROM weekly_reports w JOIN users u ON u.id=w.user_id WHERE $scope AND w.status='approved' AND w.reviewed_at>=DATE_FORMAT(NOW(),'%Y-%m-01')")->fetchColumn();
  $people=(int)$pdo->query("SELECT COUNT(*) FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id WHERE $scope AND r.role_key='participant' AND u.active=1")->fetchColumn();
  $recentReviews=$pdo->query("SELECT w.id,w.calendar_week,w.iso_year,w.status,w.submitted_at,u.first_name,u.last_name,(SELECT COUNT(*) FROM work_entries e WHERE e.weekly_report_id=w.id) activity_count FROM weekly_reports w JOIN users u ON u.id=w.user_id WHERE $scope AND w.status IN ('submitted','revision') ORDER BY COALESCE(w.submitted_at,w.updated_at) DESC LIMIT 6")->fetchAll();
  ?>
  <section class="dashboard-page staff-dashboard">
   <header class="dashboard-hero"><p class="eyebrow">Ausbilder- und Administrationsbereich</p><h1>Guten Tag, <?=e(user()['first_name'])?></h1><p>Alle offenen Prüfungen, Teilnehmenden und Verwaltungsaufgaben auf einen Blick.</p></header>
   <div class="dashboard-stats staff-stats">
    <a class="dashboard-stat stat-orange" href="?r=reviews&status=submitted"><span class="stat-icon"><?=ui_icon('check')?></span><div><small>Neu eingereicht</small><strong><?=$q?></strong><span class="soft-label">jetzt prüfen</span></div></a>
    <a class="dashboard-stat stat-purple" href="?r=reviews&status=revision"><span class="stat-icon"><?=ui_icon('book')?></span><div><small>In Überarbeitung</small><strong><?=$rev?></strong><span class="soft-label">zurückgegeben</span></div></a>
    <a class="dashboard-stat stat-blue" href="?r=participants"><span class="stat-icon"><?=ui_icon('users')?></span><div><small>Zugeordnete Personen</small><strong><?=$people?></strong><span class="soft-label">aktive Teilnehmende</span></div></a>
    <a class="dashboard-stat stat-green" href="?r=reviews&status=approved"><span class="stat-icon"><?=ui_icon('check')?></span><div><small>Diesen Monat bestätigt</small><strong><?=$a?></strong><span class="soft-label"><?=$o?> offene Wochen</span></div></a>
   </div>
   <div class="staff-grid">
    <section class="workbasket-card">
     <header><div><p class="eyebrow">Prüfungsarbeitskorb</p><h2>Nachweise mit Handlungsbedarf</h2></div><a href="?r=reviews">Alle anzeigen →</a></header>
     <?php if(!$recentReviews):?><div class="empty-state compact"><h3>Aktuell ist alles erledigt</h3><p>Es liegen keine eingereichten oder zurückgegebenen Wochen vor.</p></div><?php else:?><div class="workbasket-list"><?php foreach($recentReviews as $x):?><a href="?r=review&id=<?=$x['id']?>" class="workbasket-item"><span class="person-avatar"><?=e(mb_strtoupper(mb_substr($x['first_name'],0,1).mb_substr($x['last_name'],0,1)))?></span><span class="workbasket-main"><b><?=e($x['first_name'].' '.$x['last_name'])?></b><small>KW <?=$x['calendar_week']?>/<?=$x['iso_year']?> · <?=$x['activity_count']?> Tätigkeiten</small></span><span class="badge status-<?=e($x['status'])?>"><?=e(status_label($x['status']))?></span><span class="chevron">›</span></a><?php endforeach;?></div><?php endif;?>
    </section>
    <aside class="staff-actions-card"><h2>Schnellzugriffe</h2><a href="?r=reviews"><?=ui_icon('check')?><span><b>Prüfungen bearbeiten</b><small>Eingereichte Wochen prüfen</small></span></a><a href="?r=participants"><?=ui_icon('users')?><span><b>Teilnehmende</b><small>Fortschritt und Nachweise ansehen</small></span></a><a href="?r=analytics"><?=ui_icon('chart')?><span><b>Auswertungen</b><small>Kategorien und Entwicklungen</small></span></a><?php if(role('admin')):?><a href="?r=admin-users"><?=ui_icon('settings')?><span><b>Administration</b><small>Konten und Stammdaten verwalten</small></span></a><?php endif;?></aside>
   </div>
  </section><?php }
 render_footer();exit;
}
if($r==='week'){
 require_role('participant','admin');
 $year=(int)($_GET['year']??date('o'));$week=(int)($_GET['week']??date('W'));
 $uid=role('admin')&&isset($_GET['user_id'])?(int)$_GET['user_id']:user()['id'];
 $rep=get_report($pdo,$uid,$year,$week);
 $baseUrl="?r=week&year=$year&week=$week".($uid!=user()['id']?'&user_id='.$uid:'');
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if($isReadOnly){app_error_page(403,'Änderung nicht möglich','Dieser Bereich steht für dein Benutzerkonto nur lesend zur Verfügung. Deine Daten wurden nicht verändert.','Zur Übersicht','?r=dashboard','Zurück','javascript:history.back()','NUR_LESEND');}
  check_csrf();
  if(in_array($rep['status'],['submitted','approved'])){flash('error','Diese Woche ist gesperrt.');header('Location:'.$baseUrl);exit;}
  $action=$_POST['action']??'';
  if(in_array($action,['add','update'],true)){
   $mins=(int)($_POST['hours']??0)*60+(int)($_POST['minutes']??0);
   $description=trim($_POST['description']??'');$workDate=$_POST['work_date']??'';$category=(int)($_POST['category_id']??0);$sourcePlannedActivity=max(0,(int)($_POST['planned_activity_id']??0));
   if($mins<=0||$description===''||$category<=0||$workDate<$rep['week_start']||$workDate>$rep['week_end']){flash('error','Bitte Tätigkeit, Kategorie, Datum und Zeit vollständig angeben.');}
   elseif($action==='update'){
    $entryId=(int)($_POST['entry_id']??0);
    $pdo->prepare('UPDATE work_entries SET work_date=?,category_id=?,description=?,duration_minutes=?,notes=?,updated_at=NOW() WHERE id=? AND weekly_report_id=?')->execute([$workDate,$category,$description,$mins,trim($_POST['notes']??''),$entryId,$rep['id']]);
    audit($pdo,'entry_updated','work_entry',$entryId);flash('success','Tätigkeit aktualisiert.');
    }else{
     $sourceTask=null;
     if($sourcePlannedActivity){$sourceStmt=$pdo->prepare('SELECT id,activity_type,keep_in_pool FROM planned_activities WHERE id=? AND participant_id=?');$sourceStmt->execute([$sourcePlannedActivity,$uid]);$sourceTask=$sourceStmt->fetch();if(!$sourceTask)$sourcePlannedActivity=0;}
     $pdo->prepare('INSERT INTO work_entries(weekly_report_id,planned_activity_id,work_date,category_id,description,duration_minutes,notes,created_at,updated_at) VALUES(?,?,?,?,?,?,?,NOW(),NOW())')->execute([$rep['id'],$sourcePlannedActivity?:null,$workDate,$category,$description,$mins,trim($_POST['notes']??'')]);
     $keepPoolAfterEntry=!empty($_POST['keep_pool_after_entry']);
     if($sourceTask&&$sourceTask['activity_type']==='pool'&&!$keepPoolAfterEntry){$pdo->prepare('UPDATE planned_activities SET pool_completed_at=NOW(),updated_by=?,updated_at=NOW() WHERE id=? AND participant_id=? AND activity_type="pool"')->execute([user()['id'],$sourcePlannedActivity,$uid]);audit($pdo,'pool_activity_complete','planned_activity',$sourcePlannedActivity);}
    audit($pdo,'entry_created','weekly_report',$rep['id']);flash('success','Tätigkeit gespeichert.');
   }
   $pdo->prepare('UPDATE weekly_reports SET actual_minutes=(SELECT COALESCE(SUM(duration_minutes),0) FROM work_entries WHERE weekly_report_id=?),updated_at=NOW() WHERE id=?')->execute([$rep['id'],$rep['id']]);
   header('Location:'.$baseUrl.'&date='.urlencode($workDate));exit;
  }
  if($action==='delete'){
   $entryId=(int)($_POST['entry_id']??0);$returnDate=$_POST['return_date']??$rep['week_start'];
   $pdo->prepare('DELETE FROM work_entries WHERE id=? AND weekly_report_id=?')->execute([$entryId,$rep['id']]);
   $pdo->prepare('UPDATE weekly_reports SET actual_minutes=(SELECT COALESCE(SUM(duration_minutes),0) FROM work_entries WHERE weekly_report_id=?),updated_at=NOW() WHERE id=?')->execute([$rep['id'],$rep['id']]);
   audit($pdo,'entry_deleted','work_entry',$entryId);flash('success','Tätigkeit gelöscht.');header('Location:'.$baseUrl.'&date='.urlencode($returnDate));exit;
  }
  if($action==='submit'){
   $pdo->prepare("UPDATE weekly_reports SET status='submitted',submitted_at=NOW(),locked_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$rep['id']]);
   $pdo->prepare('INSERT INTO report_status_history(weekly_report_id,user_id,old_status,new_status,created_at) VALUES(?,?,?,?,NOW())')->execute([$rep['id'],user()['id'],$rep['status'],'submitted']);
   if(mail_enabled($pdo,'submission')){
    $sup=$pdo->prepare('SELECT DISTINCT s.email,s.first_name,s.last_name FROM user_supervisors us JOIN users s ON s.id=us.supervisor_id WHERE us.participant_id=? AND s.active=1 AND s.email IS NOT NULL');$sup->execute([$uid]);
    foreach($sup->fetchAll() as $recipient){
     $subject='Neuer Arbeitsnachweis: '.user()['first_name'].' '.user()['last_name'].' · KW '.$week.'/'.$year;
     $body=mail_template($pdo,'Ein Arbeitsnachweis wurde eingereicht',user()['first_name'].' '.user()['last_name'].' hat den Arbeitsnachweis für die Kalenderwoche '.$week.'/'.$year.' verbindlich abgeschlossen. Der Nachweis liegt nun im Prüfungsarbeitskorb bereit.',app_url('r=review&id='.$rep['id']));
     send_app_mail($pdo,$recipient['email'],$subject,$body,'submission');
    }
   }
   audit($pdo,'week_submitted','weekly_report',$rep['id']);flash('success','Die Woche wurde verbindlich abgeschlossen.');header('Location:'.$baseUrl);exit;
  }
 }
 $rep=get_report($pdo,$uid,$year,$week);
 $cats=$pdo->query('SELECT * FROM categories WHERE active=1 ORDER BY sort_order,name')->fetchAll();
 $plannedPrefill=null;
 $plannedActivityId=max(0,(int)($_GET['planned_activity']??0));
 // Geplante Tätigkeiten dürfen nicht in bereits eingereichte oder bestätigte Wochen übernommen werden.
 // Die Prüfung erfolgt serverseitig, damit auch direkte oder veraltete Links verständlich abgefangen werden.
 if($plannedActivityId&&in_array($rep['status'],['submitted','approved'],true)){
  flash('error','Die Kalenderwoche '.sprintf('%02d',$week).'/'.$year.' wurde bereits abgeschlossen und kann nicht mehr bearbeitet werden. Die geplante Tätigkeit kann daher nicht in den Arbeitsnachweis übernommen werden. Bitte wende dich bei Bedarf an deine Ausbilderin oder deinen Ausbilder.');
  header('Location:'.$baseUrl);exit;
 }
 if($plannedActivityId){
   $st=$pdo->prepare("SELECT pa.id,pa.activity_type,pa.keep_in_pool,CASE WHEN pa.activity_type='pool' THEN ? ELSE DATE(pa.planned_date) END planned_date,pa.title,pa.description,pa.category_id,c.name category_name FROM planned_activities pa LEFT JOIN categories c ON c.id=pa.category_id WHERE pa.id=? AND pa.participant_id=? AND ((pa.activity_type='planned' AND DATE(pa.planned_date) BETWEEN ? AND ?) OR (pa.activity_type='pool' AND pa.pool_completed_at IS NULL))");
   $st->execute([$_GET['date']??$rep['week_start'],$plannedActivityId,$uid,$rep['week_start'],$rep['week_end']]);
  $plannedPrefill=$st->fetch()?:null;
 }
 $s=$pdo->prepare('SELECT e.*,c.name category,c.color category_color FROM work_entries e JOIN categories c ON c.id=e.category_id WHERE weekly_report_id=? ORDER BY work_date,created_at');$s->execute([$rep['id']]);$entries=$s->fetchAll();
 $by=[];$catCounts=[];$documentedDays=[];foreach($entries as $x){$by[$x['work_date']][]=$x;$catCounts[$x['category']]=($catCounts[$x['category']]??0)+1;$documentedDays[$x['work_date']]=true;}
 $selected=$_GET['date']??'';if($selected<$rep['week_start']||$selected>$rep['week_end']){$today=date('Y-m-d');$selected=($today>=$rep['week_start']&&$today<=$rep['week_end'])?$today:(array_key_first($by)?:$rep['week_start']);}
 $view=($_GET['view']??'calendar')==='report'?'report':'calendar';
 $editEntry=null;if(isset($_GET['edit'])){foreach($entries as $x){if((int)$x['id']===(int)$_GET['edit']){$editEntry=$x;break;}}}
 $showEditor=isset($_GET['new'])||$editEntry||$plannedPrefill;
 $editorDate=$editEntry['work_date']??($plannedPrefill['planned_date']??($_GET['date']??$selected));
 $editorCategory=$editEntry['category_id']??($plannedPrefill['category_id']??0);
 $editorDescription=$editEntry['description']??($plannedPrefill['title']??'');
 $editorNotes=$editEntry['notes']??($plannedPrefill['description']??'');
 $prefillMinutes=$plannedPrefill&&($plannedPrefill['activity_type']??'')==='pool'?max(0,min(1440,(int)($_GET['prefill_minutes']??0))):0;
 $editorMinutes=(int)($editEntry['duration_minutes']??$prefillMinutes);
 $keepPoolAfterEntry=$plannedPrefill&&($plannedPrefill['activity_type']??'')==='pool'&&($_GET['keep_pool']??'1')!=='0';
 $m=new DateTime($rep['week_start']);$selectedDt=new DateTime($selected);$selectedEntries=$by[$selected]??[];$selectedSum=array_sum(array_column($selectedEntries,'duration_minutes'));
 $prev=(clone $m)->modify('-7 days');$next=(clone $m)->modify('+7 days');
 render_header('Arbeitsnachweis');?>
 <div class="v2-page">
  <section class="v2-titlebar">
   <div><p class="eyebrow">Mein Arbeitsnachweis</p><h1>Kalenderwoche <?=$week?></h1><div class="title-meta"><?=date_de($rep['week_start'])?> – <?=date_de($rep['week_end'])?> <span class="badge status-<?=e($rep['status'])?>"><?=e(status_label($rep['status']))?></span></div></div>
   <div class="week-toolbar"><div class="view-switch"><a class="<?=$view==='calendar'?'active':''?>" href="<?=$baseUrl?>&view=calendar&date=<?=e($selected)?>">Kalenderansicht</a><a class="<?=$view==='report'?'active':''?>" href="<?=$baseUrl?>&view=report">Berichtsansicht</a></div><a class="btn light" href="?r=week&year=<?=$prev->format('o')?>&week=<?=$prev->format('W')?>">← Vorherige Woche</a><a class="btn light" href="?r=week">Heute</a><a class="btn red" href="?r=week&year=<?=$next->format('o')?>&week=<?=$next->format('W')?>">Nächste Woche →</a></div>
  </section>
  <div class="week-summary-strip">
   <div><span class="summary-icon">▤</span><strong><?=count($entries)?></strong><small>Tätigkeiten dokumentiert</small></div>
   <div><span class="summary-icon">◆</span><strong><?=count($catCounts)?></strong><small>Kategorien genutzt</small></div>
   <div><span class="summary-icon">✓</span><strong><?=count($documentedDays)?> von 7</strong><small>Tage dokumentiert</small></div>
   <div class="time-secondary"><span class="summary-icon">◷</span><strong><?=floor($rep['actual_minutes']/60)?>:<?=str_pad($rep['actual_minutes']%60,2,'0',STR_PAD_LEFT)?> h</strong><small>ergänzende Zeitangabe</small></div>
  </div>
  <?php if($view==='calendar'):?>
  <div class="day-tabs"><?php for($i=0;$i<7;$i++):$d=$m->format('Y-m-d');$dayEntries=$by[$d]??[];$sum=array_sum(array_column($dayEntries,'duration_minutes'));$isToday=$d===date('Y-m-d');?>
   <a class="day-tab <?=$d===$selected?'selected':''?>" href="<?=$baseUrl?>&view=calendar&date=<?=$d?>">
    <div class="day-tab-head"><b><?=e(weekday_de($m,true))?></b><?php if($isToday):?><span class="today-pill">Heute</span><?php elseif($dayEntries):?><span class="day-check">✓</span><?php endif;?></div>
    <span class="day-date"><?=$m->format('d.m.')?></span><strong><?=count($dayEntries)?> <?=count($dayEntries)===1?'Tätigkeit':'Tätigkeiten'?></strong>
    <div class="chip-stack"><?php foreach(array_slice($dayEntries,0,2) as $x):?><span class="category-chip" style="--chip:<?=e($x['category_color'])?>"><?=e($x['category'])?></span><?php endforeach;?><?php if(count($dayEntries)>2):?><span class="more-chip">+<?=count($dayEntries)-2?> weitere</span><?php endif;?></div>
    <small class="day-time">◷ <?=floor($sum/60)?>:<?=str_pad($sum%60,2,'0',STR_PAD_LEFT)?> h</small>
   </a><?php $m->modify('+1 day');endfor;?></div>
  <div class="v2-content-grid">
   <section class="journal-card">
    <header><div><p class="eyebrow">Tagesjournal</p><h2><?=e(weekday_de($selectedDt))?>, <?=$selectedDt->format('d.')?> <?=e(month_de($selectedDt))?> <?=$selectedDt->format('Y')?></h2></div><?php if(in_array($rep['status'],['open','revision'])):?><a class="btn red" href="<?=$baseUrl?>&view=calendar&date=<?=e($selected)?>&new=1">＋ Tätigkeit hinzufügen</a><?php endif;?></header>
    <?php if(!$selectedEntries):?><div class="empty-state"><div>▤</div><h3>Noch keine Tätigkeit dokumentiert</h3><p>Halte fest, womit du dich an diesem Tag beschäftigt hast.</p><?php if(in_array($rep['status'],['open','revision'])):?><a class="btn red" href="<?=$baseUrl?>&date=<?=e($selected)?>&new=1">Erste Tätigkeit hinzufügen</a><?php endif;?></div><?php else:?>
    <div class="activity-list"><?php foreach($selectedEntries as $x):?><article class="activity-item"><span class="activity-dot" style="background:<?=e($x['category_color'])?>"></span><div class="activity-body"><div class="activity-title"><h3><?=e($x['description'])?></h3><span class="category-chip" style="--chip:<?=e($x['category_color'])?>"><?=e($x['category'])?></span></div><?php if($x['notes']):?><p><?=nl2br(e($x['notes']))?></p><?php endif;?><small>◷ <?=floor($x['duration_minutes']/60)?>:<?=str_pad($x['duration_minutes']%60,2,'0',STR_PAD_LEFT)?> h</small></div><?php if(in_array($rep['status'],['open','revision'])):?><div class="activity-actions"><a class="icon-btn" title="Bearbeiten" href="<?=$baseUrl?>&date=<?=e($selected)?>&edit=<?=$x['id']?>">✎</a><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="entry_id" value="<?=$x['id']?>"><input type="hidden" name="return_date" value="<?=e($selected)?>"><button class="icon-btn danger-text" data-confirm="Tätigkeit wirklich löschen?" title="Löschen">⌫</button></form></div><?php endif;?></article><?php endforeach;?></div>
    <footer class="day-total"><span><?=count($selectedEntries)?> dokumentierte <?=count($selectedEntries)===1?'Tätigkeit':'Tätigkeiten'?></span><small>Gesamtzeit dieses Tages: <b><?=floor($selectedSum/60)?>:<?=str_pad($selectedSum%60,2,'0',STR_PAD_LEFT)?> h</b></small></footer><?php endif;?>
   </section>
   <aside class="week-side">
    <section class="side-card"><h3>Wochenüberblick</h3><div class="side-stat"><b><?=count($entries)?></b><span>Tätigkeiten</span></div><div class="side-stat"><b><?=count($documentedDays)?></b><span>dokumentierte Tage</span></div><div class="side-stat"><b><?=count($catCounts)?></b><span>Kategorien</span></div></section>
    <section class="side-card"><h3>Kategorien dieser Woche</h3><?php if(!$catCounts):?><p class="muted">Noch keine Kategorien verwendet.</p><?php else:foreach($catCounts as $name=>$count):$color='#002d55';foreach($cats as $c)if($c['name']===$name)$color=$c['color'];?><div class="category-row"><span><i style="background:<?=e($color)?>"></i><?=e($name)?></span><b><?=$count?> <?= $count===1?'Eintrag':'Einträge' ?></b></div><?php endforeach;endif;?></section>
    <section class="side-card quick-actions"><h3>Schnellaktionen</h3><?php if(in_array($rep['status'],['open','revision'])):?><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="submit"><button class="quick-action danger-text" data-confirm="Woche verbindlich abschließen? Danach sind keine Änderungen mehr möglich."><span>▣</span><div><b>Woche abschließen</b><small>Nachweis zur Prüfung einreichen</small></div></button></form><?php else:?><div class="locked-note">Diese Woche ist <?=e(status_label($rep['status']))?> und kann nicht bearbeitet werden.</div><?php endif;?></section>
   </aside>
  </div>
  <?php else:?>
  <section class="report-view card"><header><div><p class="eyebrow">Berichtsansicht</p><h2>Wochennachweis KW <?=$week?></h2></div><span class="badge status-<?=e($rep['status'])?>"><?=e(status_label($rep['status']))?></span></header><?php $rm=new DateTime($rep['week_start']);for($i=0;$i<7;$i++):$d=$rm->format('Y-m-d');$dayEntries=$by[$d]??[];if($dayEntries):?><section class="report-day"><h3><?=e(weekday_de($rm))?>, <?=$rm->format('d.')?> <?=e(month_de($rm))?></h3><?php foreach($dayEntries as $x):?><article><span class="activity-dot" style="background:<?=e($x['category_color'])?>"></span><div><div class="activity-title"><h4><?=e($x['description'])?></h4><span class="category-chip" style="--chip:<?=e($x['category_color'])?>"><?=e($x['category'])?></span></div><?php if($x['notes']):?><p><?=nl2br(e($x['notes']))?></p><?php endif;?><small>◷ <?=floor($x['duration_minutes']/60)?>:<?=str_pad($x['duration_minutes']%60,2,'0',STR_PAD_LEFT)?> h</small></div></article><?php endforeach;?></section><?php endif;$rm->modify('+1 day');endfor;if(!$entries):?><div class="empty-state"><h3>Noch keine Tätigkeiten vorhanden</h3></div><?php endif;?></section>
  <?php endif;?>
 </div>
 <?php if($showEditor&&in_array($rep['status'],['open','revision'])):?><div class="editor-backdrop" data-close-editor></div><aside class="editor-panel" aria-label="Tätigkeit bearbeiten"><header><div><p class="eyebrow"><?=$editEntry?'Tätigkeit bearbeiten':'Neue Dokumentation'?></p><h2><?=$editEntry?'Eintrag anpassen':'Tätigkeit hinzufügen'?></h2></div><a class="editor-close" href="<?=$baseUrl?>&date=<?=e($selected)?>">×</a></header><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="<?=$editEntry?'update':'add'?>"><?php if($editEntry):?><input type="hidden" name="entry_id" value="<?=$editEntry['id']?>"><?php endif;?><?php if($plannedPrefill):?><input type="hidden" name="planned_activity_id" value="<?=$plannedPrefill['id']?>"><?php if(($plannedPrefill['activity_type']??'')==='pool'&&$keepPoolAfterEntry):?><input type="hidden" name="keep_pool_after_entry" value="1"><?php endif;?><?php endif;?><div class="form-group"><label>Datum</label><input type="date" name="work_date" min="<?=$rep['week_start']?>" max="<?=$rep['week_end']?>" value="<?=e($editorDate)?>" required></div><div class="form-group"><label>Kategorie</label><select name="category_id" required><option value="" <?=$editorCategory?'':'selected'?>>Bitte auswählen</option><?php foreach($cats as $c):?><option value="<?=$c['id']?>" <?=$editorCategory==$c['id']?'selected':''?>><?=e($c['name'])?></option><?php endforeach;?></select></div><div class="form-group activity-field"><label>Was hast du gemacht?</label><textarea name="description" required placeholder="Beschreibe deine Tätigkeit möglichst konkret …"><?=e($editorDescription)?></textarea></div><div class="form-group"><label>Bemerkung <span>(optional)</span></label><textarea name="notes" placeholder="Ergänzende Hinweise, Ergebnisse oder Besonderheiten …"><?=e($editorNotes)?></textarea></div><fieldset class="time-fieldset"><legend>Zeitanteil <span><?=$plannedPrefill&&($plannedPrefill['activity_type']??'')==='pool'?'heute geleistete Teilmenge':'ergänzende Angabe'?></span></legend><div class="time-inputs"><div><label>Stunden</label><input type="number" min="0" max="24" name="hours" value="<?=floor($editorMinutes/60)?>"></div><div><label>Minuten</label><select name="minutes"><?php foreach([0,15,30,45] as $mi):?><option value="<?=$mi?>" <?=$editorMinutes%60===$mi?'selected':''?>><?=$mi?></option><?php endforeach;?></select></div></div><?php if($plannedPrefill&&($plannedPrefill['activity_type']??'')==='pool'&&$keepPoolAfterEntry):?><small class="pool-partial-hint">Es wird nur dieser Zeitanteil dokumentiert. Die Aufgabe bleibt weiterhin im Tätigkeitspool.</small><?php endif;?></fieldset><footer><a class="btn light" href="<?=$baseUrl?>&date=<?=e($selected)?>">Abbrechen</a><button class="btn red">Tätigkeit speichern</button></footer></form></aside><?php endif;?>
 <?php render_footer();exit;
}
if($r==='history'){require_role('participant','admin');$s=$pdo->prepare('SELECT * FROM weekly_reports WHERE user_id=? ORDER BY iso_year DESC,calendar_week DESC');$s->execute([user()['id']]);render_header('Frühere Nachweise');?><h1>Frühere Nachweise</h1><div class="table-wrap"><table><tr><th>Woche</th><th>Zeitraum</th><th>Stunden</th><th>Status</th><th></th></tr><?php foreach($s as $x):?><tr><td>KW <?=$x['calendar_week']?>/<?=$x['iso_year']?></td><td><?=date('d.m.Y',strtotime($x['week_start']))?> – <?=date('d.m.Y',strtotime($x['week_end']))?></td><td><?=round($x['actual_minutes']/60,2)?></td><td><?=e(status_label($x['status']))?></td><td><a href="?r=week&year=<?=$x['iso_year']?>&week=<?=$x['calendar_week']?>">Öffnen</a></td></tr><?php endforeach;?></table></div><?php render_footer();exit;}
if($r==='reviews'){
 require_role('supervisor','admin');
 $scope=role('admin')?'1=1':supervisor_scope_sql('u');
 $status=$_GET['status']??'attention';$cohort=(int)($_GET['cohort']??0);$search=trim($_GET['q']??'');
 $conditions=[$scope];$params=[];
 if($status==='attention')$conditions[]="w.status IN ('submitted','revision')";
 elseif(in_array($status,['open','submitted','revision','approved'],true)){$conditions[]='w.status=?';$params[]=$status;}
 if($cohort>0){$conditions[]='u.cohort_id=?';$params[]=$cohort;}
 if($search!==''){$conditions[]="CONCAT(u.first_name,' ',u.last_name) LIKE ?";$params[]='%'.$search.'%';}
 $sql="SELECT w.*,u.first_name,u.last_name,c.name cohort,(SELECT COUNT(*) FROM work_entries e WHERE e.weekly_report_id=w.id) activity_count,(SELECT COUNT(*) FROM report_comments rc WHERE rc.weekly_report_id=w.id) comment_count FROM weekly_reports w JOIN users u ON u.id=w.user_id LEFT JOIN cohorts c ON c.id=u.cohort_id WHERE ".implode(' AND ',$conditions)." ORDER BY FIELD(w.status,'submitted','revision','open','approved'),COALESCE(w.submitted_at,w.updated_at) DESC";
 $st=$pdo->prepare($sql);$st->execute($params);$rows=$st->fetchAll();
 $cohorts=$pdo->query('SELECT id,name FROM cohorts ORDER BY active DESC,name')->fetchAll();
 $counts=[];foreach(['submitted','revision','open','approved'] as $s){$cs=$pdo->query("SELECT COUNT(*) FROM weekly_reports w JOIN users u ON u.id=w.user_id WHERE $scope AND w.status=".$pdo->quote($s));$counts[$s]=(int)$cs->fetchColumn();}
 render_header('Prüfungsarbeitskorb');?>
 <section class="staff-page">
  <header class="page-hero"><div><p class="eyebrow">Ausbilderbereich</p><h1>Prüfungsarbeitskorb</h1><p>Nachweise filtern, prüfen und gezielt zur Überarbeitung zurückgeben.</p></div></header>
  <?php $attentionCount=(int)$counts['submitted']+(int)$counts['revision']; ?>
  <nav class="status-tabs" aria-label="Nachweisstatus filtern">
   <a class="status-filter <?=$status==='attention'?'active ':''?><?=$attentionCount===0?'is-empty':''?>" href="?r=reviews" <?=$status==='attention'?'aria-current="page"':''?>><span>Handlungsbedarf</span><b><?=$attentionCount?></b></a>
   <a class="status-filter <?=$status==='submitted'?'active ':''?><?=$counts['submitted']==0?'is-empty':''?>" href="?r=reviews&amp;status=submitted" <?=$status==='submitted'?'aria-current="page"':''?>><span>Eingereicht</span><b><?=$counts['submitted']?></b></a>
   <a class="status-filter <?=$status==='revision'?'active ':''?><?=$counts['revision']==0?'is-empty':''?>" href="?r=reviews&amp;status=revision" <?=$status==='revision'?'aria-current="page"':''?>><span>Überarbeitung</span><b><?=$counts['revision']?></b></a>
   <a class="status-filter <?=$status==='open'?'active ':''?><?=$counts['open']==0?'is-empty':''?>" href="?r=reviews&amp;status=open" <?=$status==='open'?'aria-current="page"':''?>><span>Offen</span><b><?=$counts['open']?></b></a>
   <a class="status-filter <?=$status==='approved'?'active ':''?><?=$counts['approved']==0?'is-empty':''?>" href="?r=reviews&amp;status=approved" <?=$status==='approved'?'aria-current="page"':''?>><span>Bestätigt</span><b><?=$counts['approved']?></b></a>
  </nav>
  <form class="filter-bar" method="get"><input type="hidden" name="r" value="reviews"><input type="hidden" name="status" value="<?=e($status)?>"><div><label>Suche</label><input name="q" value="<?=e($search)?>" placeholder="Name der teilnehmenden Person"></div><div><label>Durchgang</label><select name="cohort"><option value="0">Alle Durchgänge</option><?php foreach($cohorts as $c):?><option value="<?=$c['id']?>" <?=$cohort===$c['id']?'selected':''?>><?=e($c['name'])?></option><?php endforeach;?></select></div><button class="btn dark">Filtern</button><a class="btn light" href="?r=reviews&status=<?=e($status)?>">Zurücksetzen</a></form>
  <?php if(!$rows):?><div class="card empty-state"><h2>Keine Nachweise gefunden</h2><p>Für die gewählten Filter liegen keine Ergebnisse vor.</p></div><?php else:?><div class="review-cards"><?php foreach($rows as $x):?><article class="review-card"><div class="review-person"><span class="person-avatar"><?=e(mb_strtoupper(mb_substr($x['first_name'],0,1).mb_substr($x['last_name'],0,1)))?></span><div><h2><?=e($x['first_name'].' '.$x['last_name'])?></h2><p><?=e($x['cohort']?:'Kein Durchgang')?> · KW <?=$x['calendar_week']?>/<?=$x['iso_year']?></p></div><span class="badge status-<?=e($x['status'])?>"><?=e(status_label($x['status']))?></span></div><div class="review-meta"><span><b><?=$x['activity_count']?></b>Tätigkeiten</span><span><b><?=$x['comment_count']?></b>Anmerkungen</span><span><b><?=floor($x['actual_minutes']/60)?>:<?=str_pad($x['actual_minutes']%60,2,'0',STR_PAD_LEFT)?></b>ergänzende Zeit</span></div><footer><small><?= $x['submitted_at']?'Eingereicht am '.e(date_de($x['submitted_at'])):'Zuletzt aktualisiert '.e(date_de($x['updated_at'])) ?></small><a class="btn red" href="?r=review&id=<?=$x['id']?>"><?=in_array($x['status'],['submitted','revision'])?'Prüfen':'Öffnen'?></a></footer></article><?php endforeach;?></div><?php endif;?>
 </section><?php render_footer();exit;
}
if($r==='participants'){
 require_role('supervisor','admin');$scope=role('admin')?'1=1':supervisor_scope_sql('u');$search=trim($_GET['q']??'');$conditions=[$scope,"r.role_key='participant'"];$params=[];if($search!==''){$conditions[]="CONCAT(u.first_name,' ',u.last_name) LIKE ?";$params[]='%'.$search.'%';}
 $sql="SELECT u.id,u.first_name,u.last_name,u.email,u.weekly_minutes,u.active,c.name cohort,(SELECT COUNT(*) FROM weekly_reports w WHERE w.user_id=u.id AND w.status='submitted') submitted_count,(SELECT COUNT(*) FROM weekly_reports w WHERE w.user_id=u.id AND w.status='approved') approved_count,(SELECT MAX(COALESCE(w.submitted_at,w.updated_at)) FROM weekly_reports w WHERE w.user_id=u.id) last_activity FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id LEFT JOIN cohorts c ON c.id=u.cohort_id WHERE ".implode(' AND ',$conditions)." ORDER BY u.active DESC,u.last_name,u.first_name";
 $st=$pdo->prepare($sql);$st->execute($params);$rows=$st->fetchAll();render_header('Teilnehmende');?>
 <section class="staff-page"><header class="page-hero"><div><p class="eyebrow">Betreuung</p><h1>Teilnehmende</h1><p>Zugeordnete Personen, Abgabestatus und bisherige Nachweise.</p></div></header><form class="filter-bar compact" method="get"><input type="hidden" name="r" value="participants"><div><label>Suche</label><input name="q" value="<?=e($search)?>" placeholder="Name suchen"></div><button class="btn dark">Suchen</button></form><div class="participant-grid"><?php foreach($rows as $x):?><article class="participant-card"><header><span class="person-avatar large"><?=e(mb_strtoupper(mb_substr($x['first_name'],0,1).mb_substr($x['last_name'],0,1)))?></span><div><h2><?=e($x['first_name'].' '.$x['last_name'])?></h2><p><?=e($x['cohort']?:'Kein Durchgang')?></p></div><span class="badge"><?=$x['active']?'Aktiv':'Inaktiv'?></span></header><div class="participant-stats"><span><b><?=$x['submitted_count']?></b>zu prüfen</span><span><b><?=$x['approved_count']?></b>bestätigt</span></div><p class="muted"><?=e($x['email'])?><br>Letzte Aktivität: <?=e($x['last_activity']?date_de($x['last_activity']):'–')?></p><footer><a class="btn light" href="?r=participant&id=<?=$x['id']?>">Details öffnen</a></footer></article><?php endforeach;?></div></section><?php render_footer();exit;
}
if($r==='participant'){
 require_role('supervisor','admin');$id=(int)($_GET['id']??0);$scope=role('admin')?'1=1':supervisor_scope_sql('u');$st=$pdo->prepare("SELECT u.*,c.name cohort FROM users u LEFT JOIN cohorts c ON c.id=u.cohort_id WHERE u.id=? AND $scope");$st->execute([$id]);$person=$st->fetch();if(!$person){app_error_page(404,'Eintrag nicht gefunden','Die angeforderte Person wurde nicht gefunden oder ist für dein Benutzerkonto nicht sichtbar.','Zur Teilnehmerübersicht','?r=participants','Zur Übersicht','?r=dashboard','NICHT_GEFUNDEN');}
 $reports=$pdo->prepare("SELECT w.*,(SELECT COUNT(*) FROM work_entries e WHERE e.weekly_report_id=w.id) activity_count FROM weekly_reports w WHERE w.user_id=? AND (w.week_start<=CURDATE() OR w.status<>'open' OR EXISTS(SELECT 1 FROM work_entries future_entry WHERE future_entry.weekly_report_id=w.id)) ORDER BY w.iso_year DESC,w.calendar_week DESC");$reports->execute([$id]);$reports=$reports->fetchAll();render_header('Teilnehmerdetail');?>
 <section class="staff-page"><a class="back-link" href="?r=participants">← Zur Personenübersicht</a><header class="person-hero"><span class="person-avatar xl"><?=e(mb_strtoupper(mb_substr($person['first_name'],0,1).mb_substr($person['last_name'],0,1)))?></span><div><p class="eyebrow">Teilnehmerdetail</p><h1><?=e($person['first_name'].' '.$person['last_name'])?></h1><p><?=e($person['cohort']?:'Kein Durchgang')?> · <?=e($person['email'])?></p></div></header><div class="table-wrap"><table><tr><th>Woche</th><th>Zeitraum</th><th>Tätigkeiten</th><th>Status</th><th></th></tr><?php foreach($reports as $x):?><tr><td><b>KW <?=$x['calendar_week']?>/<?=$x['iso_year']?></b></td><td><?=e(date_de($x['week_start']))?> – <?=e(date_de($x['week_end']))?></td><td><?=$x['activity_count']?></td><td><span class="badge status-<?=e($x['status'])?>"><?=e(status_label($x['status']))?></span></td><td><a href="?r=review&id=<?=$x['id']?>">Öffnen</a></td></tr><?php endforeach;?></table></div></section><?php render_footer();exit;
}
if($r==='review'){
 require_role('supervisor','admin');$id=(int)($_GET['id']??0);$s=$pdo->prepare('SELECT w.*,u.first_name,u.last_name,u.email,c.name cohort FROM weekly_reports w JOIN users u ON u.id=w.user_id LEFT JOIN cohorts c ON c.id=u.cohort_id WHERE w.id=?');$s->execute([$id]);$rep=$s->fetch();if(!$rep||(!role('admin')&&!in_array((int)user()['id'],participant_supervisor_ids($pdo,(int)$rep['user_id']),true))){app_error_page(404,'Nachweis nicht gefunden','Der angeforderte Arbeitsnachweis wurde nicht gefunden oder ist für dein Benutzerkonto nicht sichtbar.','Zum Prüfungsarbeitskorb','?r=reviews','Zur Übersicht','?r=dashboard','NACHWEIS_NICHT_GEFUNDEN');}
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if($isReadOnly){app_error_page(403,'Änderung nicht möglich','Dieser Bereich steht für dein Benutzerkonto nur lesend zur Verfügung. Deine Daten wurden nicht verändert.','Zur Übersicht','?r=dashboard','Zurück','javascript:history.back()','NUR_LESEND');}
  check_csrf();$action=$_POST['action']??'comment';$comment=trim($_POST['comment']??'');$visibility=in_array($_POST['visibility']??'visible',['visible','internal'],true)?$_POST['visibility']:'visible';
  if($action==='update_category'){
   if(!in_array($rep['status'],['submitted','revision'],true)){flash('error','Die Kategorie kann in diesem Status nicht mehr geändert werden.');header('Location:?r=review&id='.$id);exit;}
   $entryId=(int)($_POST['entry_id']??0);$categoryId=(int)($_POST['category_id']??0);
   $entryCheck=$pdo->prepare('SELECT e.id,e.category_id,c.name category_name FROM work_entries e JOIN categories c ON c.id=e.category_id WHERE e.id=? AND e.weekly_report_id=?');$entryCheck->execute([$entryId,$id]);$entry=$entryCheck->fetch();
   $categoryCheck=$pdo->prepare('SELECT id,name FROM categories WHERE id=? AND active=1');$categoryCheck->execute([$categoryId]);$newCategory=$categoryCheck->fetch();
   if(!$entry||!$newCategory){flash('error','Tätigkeit oder Kategorie wurde nicht gefunden.');header('Location:?r=review&id='.$id);exit;}
   if((int)$entry['category_id']!==$categoryId){
    $pdo->prepare('UPDATE work_entries SET category_id=?,updated_at=NOW() WHERE id=? AND weekly_report_id=?')->execute([$categoryId,$entryId,$id]);
    audit($pdo,'review_category_changed','work_entry',$entryId,$entry['category_name'].' → '.$newCategory['name'].'; Nachweis '.$id);
    flash('success','Kategorie der Tätigkeit wurde angepasst.');
   }else flash('success','Die gewählte Kategorie war bereits zugeordnet.');
   header('Location:?r=review&id='.$id.'#entry-'.$entryId);exit;
  }
  if($comment!=='')$pdo->prepare('INSERT INTO report_comments(weekly_report_id,author_user_id,comment_text,visibility,created_at) VALUES(?,?,?,?,NOW())')->execute([$id,user()['id'],$comment,$visibility]);
  if(in_array($action,['approved','revision'],true)){
   $new=$action;$pdo->prepare('UPDATE weekly_reports SET status=?,reviewed_at=NOW(),reviewed_by=?,locked_at=IF(?="approved",NOW(),NULL),updated_at=NOW() WHERE id=?')->execute([$new,user()['id'],$new,$id]);
   $pdo->prepare('INSERT INTO report_status_history(weekly_report_id,user_id,old_status,new_status,note,created_at) VALUES(?,?,?,?,?,NOW())')->execute([$id,user()['id'],$rep['status'],$new,$comment]);audit($pdo,'week_'.$new,'weekly_report',$id);
   $event=$new==='approved'?'approval':'revision';
   if(mail_enabled($pdo,$event)){
    $subject=$new==='approved'?'Arbeitsnachweis bestätigt · KW '.$rep['calendar_week'].'/'.$rep['iso_year']:'Arbeitsnachweis zur Überarbeitung · KW '.$rep['calendar_week'].'/'.$rep['iso_year'];
    $text=$new==='approved'?'Dein Arbeitsnachweis wurde von '.user()['first_name'].' '.user()['last_name'].' bestätigt.':'Dein Arbeitsnachweis wurde von '.user()['first_name'].' '.user()['last_name'].' zur Überarbeitung freigegeben.';
    if($comment!==''&&$visibility==='visible')$text.="\n\nRückmeldung: ".$comment;
    send_app_mail($pdo,$rep['email'],$subject,mail_template($pdo,$new==='approved'?'Arbeitsnachweis bestätigt':'Überarbeitung erforderlich',$text,app_url('r=week&year='.$rep['iso_year'].'&week='.$rep['calendar_week'])),$event);
   }
  }else{
   audit($pdo,'review_comment','weekly_report',$id);
   if($comment!==''&&$visibility==='visible'&&mail_enabled($pdo,'comment')){
    send_app_mail($pdo,$rep['email'],'Neue Rückmeldung zum Arbeitsnachweis · KW '.$rep['calendar_week'].'/'.$rep['iso_year'],mail_template($pdo,'Neue Rückmeldung',user()['first_name'].' '.user()['last_name'].' hat eine neue Rückmeldung hinterlegt:'."\n\n".$comment,app_url('r=week&year='.$rep['iso_year'].'&week='.$rep['calendar_week'])),'comment');
   }
  }
  flash('success',$action==='approved'?'Nachweis bestätigt.':($action==='revision'?'Nachweis zur Überarbeitung freigegeben.':'Anmerkung gespeichert.'));header('Location:?r=review&id='.$id);exit;
 }
 $en=$pdo->prepare('SELECT e.*,c.name category,c.color category_color FROM work_entries e JOIN categories c ON c.id=e.category_id WHERE weekly_report_id=? ORDER BY work_date,e.created_at');$en->execute([$id]);$entries=$en->fetchAll();$by=[];foreach($entries as $e)$by[$e['work_date']][]=$e;$reviewCategories=$pdo->query('SELECT id,name,color FROM categories WHERE active=1 ORDER BY sort_order,name')->fetchAll();$canChangeCategory=in_array($rep['status'],['submitted','revision'],true)&&!$isReadOnly;$co=$pdo->prepare('SELECT c.*,u.first_name,u.last_name FROM report_comments c JOIN users u ON u.id=c.author_user_id WHERE c.weekly_report_id=? ORDER BY c.created_at DESC');$co->execute([$id]);$comments=$co->fetchAll();render_header('Prüfung');?>
 <section class="review-page"><a class="back-link" href="?r=reviews">← Zurück zum Arbeitskorb</a><header class="review-hero"><div><p class="eyebrow">Nachweisprüfung</p><h1><?=e($rep['first_name'].' '.$rep['last_name'])?></h1><p><?=e($rep['cohort']?:'Kein Durchgang')?> · Kalenderwoche <?=$rep['calendar_week']?>/<?=$rep['iso_year']?> · <?=e(date_de($rep['week_start']))?> – <?=e(date_de($rep['week_end']))?></p></div><span class="badge status-<?=e($rep['status'])?>"><?=e(status_label($rep['status']))?></span></header><div class="review-layout"><main class="review-document"><?php $d=new DateTime($rep['week_start']);for($i=0;$i<7;$i++):$date=$d->format('Y-m-d');$day=$by[$date]??[];?><section class="review-day"><header><h2><?=e(weekday_de($d))?>, <?=$d->format('d.')?> <?=e(month_de($d))?></h2><span><?=count($day)?> <?=count($day)===1?'Tätigkeit':'Tätigkeiten'?></span></header><?php if(!$day):?><p class="empty-day">Keine Tätigkeit dokumentiert.</p><?php else:foreach($day as $x):?><article id="entry-<?=$x['id']?>"><span class="activity-dot" style="background:<?=e($x['category_color'])?>"></span><div><div class="activity-title"><h3><?=e($x['description'])?></h3><span class="category-chip" style="--chip:<?=e($x['category_color'])?>"><?=e($x['category'])?></span></div><?php if($x['notes']):?><p><?=nl2br(e($x['notes']))?></p><?php endif;?><small>◷ <?=floor($x['duration_minutes']/60)?>:<?=str_pad($x['duration_minutes']%60,2,'0',STR_PAD_LEFT)?> h</small><?php if($canChangeCategory):?><form method="post" class="review-category-form"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="update_category"><input type="hidden" name="entry_id" value="<?=$x['id']?>"><label for="category-<?=$x['id']?>">Kategorie anpassen</label><div><select id="category-<?=$x['id']?>" name="category_id" required><?php foreach($reviewCategories as $category):?><option value="<?=$category['id']?>" <?=(int)$x['category_id']===(int)$category['id']?'selected':''?>><?=e($category['name'])?></option><?php endforeach;?></select><button class="btn light" type="submit">Speichern</button></div></form><?php endif;?></div></article><?php endforeach;endif;?></section><?php $d->modify('+1 day');endfor;?></main><aside class="review-sidebar"><section class="side-card"><h2>Prüfung abschließen</h2><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><div class="form-group"><label>Anmerkung</label><textarea name="comment" placeholder="Rückmeldung oder interne Notiz …"></textarea></div><div class="form-group"><label>Sichtbarkeit</label><select name="visibility"><option value="visible">Für teilnehmende Person sichtbar</option><option value="internal">Nur intern</option></select></div><button class="btn light full" name="action" value="comment">Anmerkung speichern</button><button class="btn warn full" name="action" value="revision" data-confirm="Nachweis zur Überarbeitung freigeben?">Zur Überarbeitung</button><button class="btn red full" name="action" value="approved" data-confirm="Nachweis verbindlich bestätigen?">Nachweis bestätigen</button></form></section><section class="side-card"><h2>Anmerkungen</h2><?php if(!$comments):?><p class="muted">Noch keine Anmerkungen vorhanden.</p><?php else:foreach($comments as $c):?><article class="review-comment <?=$c['visibility']==='internal'?'internal':''?>"><header><b><?=e($c['first_name'].' '.$c['last_name'])?></b><span><?=$c['visibility']==='internal'?'Intern':'Sichtbar'?></span></header><p><?=nl2br(e($c['comment_text']))?></p><small><?=e(date_de($c['created_at']))?></small></article><?php endforeach;endif;?></section></aside></div></section><?php render_footer();exit;
}
if($r==='activity-requests'){
 require_role('supervisor','admin');
 $scope=role('admin')?'1=1':supervisor_scope_sql('u');
 if($_SERVER['REQUEST_METHOD']==='POST'){
  check_csrf();
  $id=max(0,(int)($_POST['request_id']??0));$action=$_POST['action']??'';
  $st=$pdo->prepare("SELECT ar.*,c.name category_name FROM activity_requests ar JOIN categories c ON c.id=ar.category_id WHERE ar.id=? AND ar.status='pending'");$st->execute([$id]);$request=$st->fetch();
  if(!$request){flash('error','Die Anfrage ist nicht mehr verfügbar.');header('Location:?r=activity-requests');exit;}
  if($action==='reject'){
   $note=trim((string)($_POST['decision_note']??''));
   $pdo->prepare("UPDATE activity_requests SET status='rejected',decision_note=?,reviewed_by=?,reviewed_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$note?:null,user()['id'],$id]);
   audit($pdo,'activity_request_reject','activity_request',$id,$request['title']);flash('success','Die Tätigkeitsanfrage wurde abgelehnt.');header('Location:?r=activity-requests');exit;
  }
  if($action==='accept'){
   $participantId=max(0,(int)($_POST['participant_id']??0));$targetType=($_POST['target_type']??'planned')==='pool'?'pool':'planned';$plannedDate=trim((string)($_POST['planned_date']??''));$date=null;
   if($targetType==='planned'){try{$date=new DateTimeImmutable($plannedDate);}catch(Throwable $e){$date=null;}}
   $pst=$pdo->prepare("SELECT u.id,u.cohort_id,c.start_date cohort_start,c.end_date cohort_end FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id AND r.role_key='participant' LEFT JOIN cohorts c ON c.id=u.cohort_id WHERE u.id=? AND u.active=1 AND $scope");$pst->execute([$participantId]);$participant=$pst->fetch();
   if(!$participant||($targetType==='planned'&&!$date)){flash('error',$targetType==='pool'?'Bitte wähle eine gültige teilnehmende Person.':'Bitte wähle eine gültige teilnehmende Person und ein Startdatum.');header('Location:?r=activity-requests&open='.$id);exit;}
   $description=$request['description']."\n\nAnleitung / Kontakt:\n".$request['instructor_contact'];
   $createdIds=[];$pdo->beginTransaction();
   try{
    if($targetType==='pool'){
     $ins=$pdo->prepare('INSERT INTO planned_activities(participant_id,planned_date,activity_type,keep_in_pool,pool_completed_at,title,description,category_id,estimated_effort,recurrence_series_id,created_by,updated_by,created_at,updated_at) VALUES(?,NULL,"pool",?,NULL,?,?,?,?,NULL,?,?,NOW(),NOW())');
     $ins->execute([$participantId,1,$request['title'],$description,$request['category_id'],$request['estimated_effort']?:null,user()['id'],user()['id']]);$createdIds[]=(int)$pdo->lastInsertId();
    }elseif((int)$request['is_recurring']===1){
     if(empty($participant['cohort_start'])||empty($participant['cohort_end']))throw new RuntimeException('Für wiederkehrende Aufgaben muss beim Durchgang ein Start- und Enddatum hinterlegt sein.');
     $start=new DateTimeImmutable($participant['cohort_start']);$end=new DateTimeImmutable($participant['cohort_end']);
     $candidate=$date;while($candidate<$start)$candidate=$candidate->modify('+7 days');while($candidate>$start&&$candidate->modify('-7 days')>=$start)$candidate=$candidate->modify('-7 days');
     $series=bin2hex(random_bytes(16));$ins=$pdo->prepare('INSERT INTO planned_activities(participant_id,planned_date,title,description,category_id,estimated_effort,recurrence_series_id,created_by,updated_by,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,NOW(),NOW())');
     for($d=$candidate;$d<=$end;$d=$d->modify('+7 days')){$ins->execute([$participantId,$d->format('Y-m-d'),$request['title'],$description,$request['category_id'],$request['estimated_effort']?:null,$series,user()['id'],user()['id']]);$createdIds[]=(int)$pdo->lastInsertId();}
    }else{
     $ins=$pdo->prepare('INSERT INTO planned_activities(participant_id,planned_date,title,description,category_id,estimated_effort,created_by,updated_by,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,NOW(),NOW())');$ins->execute([$participantId,$date->format('Y-m-d'),$request['title'],$description,$request['category_id'],$request['estimated_effort']?:null,user()['id'],user()['id']]);$createdIds[]=(int)$pdo->lastInsertId();
    }
    $first=$createdIds[0]??null;
    $pdo->prepare("UPDATE activity_requests SET status='accepted',assigned_participant_id=?,planned_activity_id=?,decision_note=?,reviewed_by=?,reviewed_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$participantId,$first,trim((string)($_POST['decision_note']??''))?:null,user()['id'],$id]);
    $pdo->commit();audit($pdo,'activity_request_accept','activity_request',$id,$request['title'].' · '.($targetType==='pool'?'Pool':count($createdIds).' Termin(e)'));flash('success',$targetType==='pool'?'Die Anfrage wurde angenommen und in den Tätigkeitspool übernommen.':'Die Anfrage wurde angenommen und in den Wochenplan übernommen.');
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());header('Location:?r=activity-requests&open='.$id);exit;}
   header('Location:?r=activity-requests');exit;
  }
 }
 $status=$_GET['status']??'pending';if(!in_array($status,['pending','accepted','rejected','all'],true))$status='pending';
 $where=$status==='all'?'1=1':'ar.status=?';$params=$status==='all'?[]:[$status];
 $st=$pdo->prepare("SELECT ar.*,c.name category_name,c.color category_color,CONCAT(rv.first_name,' ',rv.last_name) reviewer_name,CONCAT(ap.first_name,' ',ap.last_name) participant_name FROM activity_requests ar JOIN categories c ON c.id=ar.category_id LEFT JOIN users rv ON rv.id=ar.reviewed_by LEFT JOIN users ap ON ap.id=ar.assigned_participant_id WHERE $where ORDER BY CASE ar.status WHEN 'pending' THEN 0 WHEN 'accepted' THEN 1 ELSE 2 END,ar.created_at DESC");$st->execute($params);$requests=$st->fetchAll();
 $counts=$pdo->query("SELECT status,COUNT(*) count FROM activity_requests GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
 $participantSql="SELECT u.id,u.first_name,u.last_name,c.name cohort_name FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id AND r.role_key='participant' LEFT JOIN cohorts c ON c.id=u.cohort_id WHERE u.active=1".(!role('admin')?' AND '.supervisor_scope_sql('u'):'')." ORDER BY u.last_name,u.first_name";$participants=$pdo->query($participantSql)->fetchAll();
 $openId=max(0,(int)($_GET['open']??0));
 render_header('Tätigkeitsanfragen');?>
 <section class="staff-page request-review-page"><header class="page-hero"><div><p class="eyebrow">Ausbilderbereich</p><h1>Tätigkeitsanfragen</h1><p>Öffentlich eingereichte Vorschläge prüfen, annehmen, ablehnen und einem Wochenplan zuordnen.</p></div><div class="request-page-actions"><a class="btn secondary" href="?r=request-activity" target="_blank" rel="noopener">Öffentliches Formular öffnen</a><button class="btn red" type="button" data-share-activity-request data-share-url="?r=request-activity" data-share-title="Tätigkeit für den DRK-Arbeitsnachweis vorschlagen">Formular teilen</button></div></header>
 <?php $allRequestCount=(int)array_sum(array_map('intval',$counts)); ?>
 <nav class="request-status-tabs status-tabs" aria-label="Tätigkeitsanfragen filtern" data-request-status-tabs>
  <a class="status-filter <?=$status==='pending'?'active':''?>" href="?r=activity-requests&amp;status=pending" data-request-status="pending" <?=$status==='pending'?'aria-current="page"':''?>><span>Offen</span><b><?=(int)($counts['pending']??0)?></b></a>
  <a class="status-filter <?=$status==='accepted'?'active':''?>" href="?r=activity-requests&amp;status=accepted" data-request-status="accepted" <?=$status==='accepted'?'aria-current="page"':''?>><span>Angenommen</span><b><?=(int)($counts['accepted']??0)?></b></a>
  <a class="status-filter <?=$status==='rejected'?'active':''?>" href="?r=activity-requests&amp;status=rejected" data-request-status="rejected" <?=$status==='rejected'?'aria-current="page"':''?>><span>Abgelehnt</span><b><?=(int)($counts['rejected']??0)?></b></a>
  <a class="status-filter <?=$status==='all'?'active':''?>" href="?r=activity-requests&amp;status=all" data-request-status="all" <?=$status==='all'?'aria-current="page"':''?>><span>Alle</span><b><?=$allRequestCount?></b></a>
 </nav>
 <?php if(!$requests):?><div class="card empty-state"><h2>Keine Anfragen vorhanden</h2><p>Für den gewählten Status liegen aktuell keine Tätigkeitsanfragen vor.</p></div><?php else:?><div class="request-review-list"><?php foreach($requests as $req):?><article class="request-review-card <?=$req['status']?>"><header><div><span class="category-chip" style="--chip:<?=e($req['category_color'])?>"><?=e($req['category_name'])?></span><?php if($req['is_recurring']):?><span class="recurring-badge">↻ Wiederkehrend</span><?php endif;?><h2><?=e($req['title'])?></h2><small>Eingegangen am <?=e(date_de($req['created_at']))?></small></div><span class="request-state state-<?=e($req['status'])?>"><?=['pending'=>'Offen','accepted'=>'Angenommen','rejected'=>'Abgelehnt'][$req['status']]?></span></header><div class="request-review-grid"><section><h3>Genaue Beschreibung</h3><p><?=nl2br(e($req['description']))?></p></section><section><h3><?=!empty($req['is_recurring'])?'Geschätzter Zeitaufwand pro Woche':'Geschätzter einmaliger Zeitaufwand'?></h3><p><?=e($req['estimated_effort']?:'Keine Angabe')?></p></section><section><h3>Mehrwert</h3><p><?=nl2br(e($req['benefit']))?></p></section><section><h3>Anleitung und Erreichbarkeit</h3><p><?=nl2br(e($req['instructor_contact']))?></p></section></div><?php if($req['status']==='pending'):?><footer><a class="btn red" href="?r=activity-requests&status=<?=$status?>&open=<?=$req['id']?>#request-<?=$req['id']?>">Anfrage bearbeiten</a></footer><?php else:?><footer class="request-decision"><span>Bearbeitet von <b><?=e($req['reviewer_name']?:'Unbekannt')?></b><?= $req['reviewed_at']?' am '.e(date_de($req['reviewed_at'])):''?></span><?php if($req['participant_name']):?><span>Zugeordnet an <b><?=e($req['participant_name'])?></b></span><?php endif;?></footer><?php endif;?></article><?php endforeach;?></div><?php endif;?>
 <?php $activeRequest=null;foreach($requests as $x)if((int)$x['id']===$openId&&$x['status']==='pending')$activeRequest=$x;if($activeRequest):?><div class="editor-backdrop" data-close-editor></div><aside class="editor-panel request-decision-panel" id="request-<?=$activeRequest['id']?>" role="dialog" aria-modal="true"><header><div><p class="eyebrow">Tätigkeitsanfrage prüfen</p><h2><?=e($activeRequest['title'])?></h2></div><a class="editor-close" href="?r=activity-requests&status=<?=$status?>">×</a></header><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="request_id" value="<?=$activeRequest['id']?>"><label>Teilnehmende Person<select name="participant_id" required><option value="">Bitte auswählen</option><?php foreach($participants as $person):?><option value="<?=$person['id']?>"><?=e($person['last_name'].', '.$person['first_name'].($person['cohort_name']?' · '.$person['cohort_name']:''))?></option><?php endforeach;?></select></label><label>Übernahmeziel<select name="target_type" data-request-target-type><option value="planned">Fester Termin im Wochenplan</option><option value="pool">Tätigkeitspool ohne Datum</option></select></label><label data-request-planned-date><?= $activeRequest['is_recurring']?'Erster Wochentag der Serie':'Geplantes Datum' ?><input type="date" name="planned_date" required></label><div class="request-pool-info" data-request-pool-option hidden><strong>Entscheidung bei der Bearbeitung</strong><p>Die Aufgabe bleibt zunächst im Pool. Die teilnehmende Person entscheidet beim Eintragen des Zeitanteils, ob sie für weitere Arbeiten im Pool bleiben soll.</p></div><label>Interne Entscheidungsnotiz<textarea name="decision_note" rows="4" placeholder="Optional"></textarea></label><div class="editor-actions"><button class="btn red" name="action" value="accept">Annehmen und zuordnen</button><button class="btn danger" name="action" value="reject" formnovalidate data-confirm="Tätigkeitsanfrage wirklich ablehnen?">Ablehnen</button></div></form></aside><?php endif;?>
 </section><?php render_footer();exit;
}
if($r==='activities'){
 require_role('participant','supervisor','admin');
 $uid=(int)user()['id'];
 $year=max(2020,min(2100,(int)($_GET['year']??date('o'))));
 $week=max(1,min(53,(int)($_GET['week']??date('W'))));
 $monday=new DateTimeImmutable();$monday=$monday->setISODate($year,$week);
 $sunday=$monday->modify('+6 days');
 $isReadOnly=role('participant');
 if($isReadOnly){
  $st=$pdo->prepare("SELECT DISTINCT u.id,u.first_name,u.last_name,u.cohort_id,c.name cohort_name,c.start_date cohort_start,c.end_date cohort_end FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles ro ON ro.id=ur.role_id LEFT JOIN cohorts c ON c.id=u.cohort_id WHERE ro.role_key='participant' AND u.active=1 AND u.id=?");
  $st->execute([$uid]);$people=$st->fetchAll();
 }else{
  $scope=role('admin')?'1=1':supervisor_scope_sql('u');
  $people=$pdo->query("SELECT DISTINCT u.id,u.first_name,u.last_name,u.cohort_id,c.name cohort_name,c.start_date cohort_start,c.end_date cohort_end FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles ro ON ro.id=ur.role_id LEFT JOIN cohorts c ON c.id=u.cohort_id WHERE ro.role_key='participant' AND u.active=1 AND $scope ORDER BY u.last_name,u.first_name")->fetchAll();
 }
 $allowedIds=array_map('intval',array_column($people,'id'));
 $participantId=(int)($_GET['participant']??($allowedIds[0]??0));
 $selectedPerson=null;foreach($people as $person){if((int)$person['id']===$participantId){$selectedPerson=$person;break;}}
 if($participantId&&!in_array($participantId,$allowedIds,true)){app_error_page(403,'Zugriff nicht möglich','Diese teilnehmende Person ist deinem Benutzerkonto nicht zugeordnet.','Zur Tätigkeitenübersicht','?r=activities','Zur Übersicht','?r=dashboard','KEINE_BERECHTIGUNG');}
 $redirect=function()use($year,$week,$participantId){return '?r=activities&year='.$year.'&week='.$week.'&participant='.$participantId;};
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if($isReadOnly){app_error_page(403,'Änderung nicht möglich','Dieser Bereich steht für dein Benutzerkonto nur lesend zur Verfügung. Deine Daten wurden nicht verändert.','Zur Übersicht','?r=dashboard','Zurück','javascript:history.back()','NUR_LESEND');}
  check_csrf();$action=$_POST['action']??'';$id=(int)($_POST['id']??0);
   if($action==='move'){
    header('Content-Type: application/json; charset=utf-8');
    $targetType=($_POST['target_type']??'planned')==='pool'?'pool':'planned';$targetDate=null;
    if($targetType==='planned'){try{$date=new DateTimeImmutable((string)($_POST['planned_date']??''));$targetDate=$date->format('Y-m-d');}catch(Throwable $e){http_response_code(422);echo json_encode(['ok'=>false]);exit;}}
    $st=$pdo->prepare("UPDATE planned_activities pa JOIN users u ON u.id=pa.participant_id SET pa.activity_type=?,pa.planned_date=?,pa.recurrence_series_id=IF(?='pool',NULL,pa.recurrence_series_id),pa.pool_completed_at=NULL,pa.updated_by=?,pa.updated_at=NOW() WHERE pa.id=? AND ".(role('admin')?'1=1':supervisor_scope_sql('u')));
    $st->execute([$targetType,$targetDate,$targetType,$uid,$id]);audit($pdo,'planned_activity_move','planned_activity',$id,$targetType.($targetDate?' · '.$targetDate:''));echo json_encode(['ok'=>$st->rowCount()>0]);exit;
   }
   if(in_array($action,['save','save_series'],true)){
   $pid=(int)($_POST['participant_id']??0);if(!in_array($pid,$allowedIds,true)){app_error_page(403,'Zugriff nicht möglich','Diese teilnehmende Person ist deinem Benutzerkonto nicht zugeordnet.','Zur Tätigkeitenübersicht','?r=activities','Zur Übersicht','?r=dashboard','KEINE_BERECHTIGUNG');}
   $title=trim((string)($_POST['title']??''));$description=trim((string)($_POST['description']??''));$category=(int)($_POST['category_id']??0)?:null;
    $existingType='planned';if($id){$existingTypeStmt=$pdo->prepare('SELECT activity_type FROM planned_activities WHERE id=? AND participant_id=?');$existingTypeStmt->execute([$id,$pid]);$existingType=(string)($existingTypeStmt->fetchColumn()?:'planned');}
    $activityType=($_POST['activity_type']??$existingType)==='pool'?'pool':'planned';$keepInPool=$activityType==='pool'?1:(!empty($_POST['keep_in_pool'])?1:0);
    try{$date=new DateTimeImmutable((string)($_POST['planned_date']??''));}catch(Throwable $e){$date=$monday;}
   if($title===''){flash('error','Bitte eine Bezeichnung für die Tätigkeit eingeben.');header('Location:'.$redirect());exit;}
   $estimatedEffort=trim((string)($_POST['estimated_effort']??''));
   if($id && $action==='save_series'){
    $seriesStmt=$pdo->prepare('SELECT pa.recurrence_series_id,pa.participant_id,u.cohort_id,c.start_date,c.end_date FROM planned_activities pa JOIN users u ON u.id=pa.participant_id LEFT JOIN cohorts c ON c.id=u.cohort_id WHERE pa.id=? AND pa.participant_id=?');
    $seriesStmt->execute([$id,$pid]);$seriesInfo=$seriesStmt->fetch();
    if(!$seriesInfo||empty($seriesInfo['recurrence_series_id'])){flash('error','Für diese Tätigkeit wurde keine wiederkehrende Serie gefunden.');header('Location:'.$redirect());exit;}
    if(empty($seriesInfo['start_date'])||empty($seriesInfo['end_date'])){flash('error','Beim Durchgang fehlen Beginn oder Ende. Die Serie konnte nicht bearbeitet werden.');header('Location:'.$redirect());exit;}
    $seriesId=$seriesInfo['recurrence_series_id'];$weekday=(int)$date->format('N');
    $seriesRows=$pdo->prepare("SELECT pa.id,DATE(pa.planned_date) planned_date,EXISTS(SELECT 1 FROM work_entries we WHERE we.planned_activity_id=pa.id) imported,EXISTS(SELECT 1 FROM weekly_reports wr WHERE wr.user_id=pa.participant_id AND wr.iso_year=FLOOR(YEARWEEK(pa.planned_date,3)/100) AND wr.calendar_week=MOD(YEARWEEK(pa.planned_date,3),100) AND wr.status IN ('submitted','approved')) locked FROM planned_activities pa WHERE pa.participant_id=? AND pa.recurrence_series_id=? ORDER BY pa.planned_date");
    $seriesRows->execute([$pid,$seriesId]);$rows=$seriesRows->fetchAll();$changed=0;$protected=0;
    $pdo->beginTransaction();
    try{
     $update=$pdo->prepare('UPDATE planned_activities SET planned_date=?,title=?,description=?,category_id=?,estimated_effort=?,updated_by=?,updated_at=NOW() WHERE id=?');
     foreach($rows as $row){
      if(!empty($row['imported'])||!empty($row['locked'])){$protected++;continue;}
      $oldDate=new DateTimeImmutable($row['planned_date']);$weekMonday=$oldDate->modify('monday this week');$newDate=$weekMonday->modify('+'.($weekday-1).' days');
      $update->execute([$newDate->format('Y-m-d'),$title,$description?:null,$category,$estimatedEffort?:null,$uid,$row['id']]);$changed++;
     }
     $pdo->commit();audit($pdo,'planned_activity_series_update','planned_activity',$id,$seriesId.' · geändert '.$changed.' · geschützt '.$protected);
     flash('success',$changed.' Termine der Serie wurden bearbeitet.'.($protected?' '.$protected.' bereits übernommene oder abgeschlossene Termine blieben unverändert.':''));
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error','Die Serie konnte nicht bearbeitet werden: '.$e->getMessage());}
   }
    elseif($id){$st=$pdo->prepare('UPDATE planned_activities SET participant_id=?,planned_date=?,activity_type=?,keep_in_pool=?,pool_completed_at=NULL,recurrence_series_id=IF(?="pool",NULL,recurrence_series_id),title=?,description=?,category_id=?,estimated_effort=?,updated_by=?,updated_at=NOW() WHERE id=?');$st->execute([$pid,$activityType==='pool'?null:$date->format('Y-m-d'),$activityType,$keepInPool,$activityType,$title,$description?:null,$category,$estimatedEffort?:null,$uid,$id]);audit($pdo,$activityType==='pool'?'pool_activity_update':'planned_activity_update','planned_activity',$id);flash('success','Tätigkeit gespeichert.');}
    elseif($activityType==='planned'&&!empty($_POST['weekly_recurring'])){
    $person=null;foreach($people as $candidate){if((int)$candidate['id']===$pid){$person=$candidate;break;}}
    if(!$person||empty($person['cohort_start'])||empty($person['cohort_end'])){flash('error','Für eine wöchentliche Wiederholung müssen beim Durchgang ein Beginn und ein Ende hinterlegt sein.');header('Location:'.$redirect().'&new_date='.$date->format('Y-m-d'));exit;}
    $cohortStart=new DateTimeImmutable($person['cohort_start']);$cohortEnd=new DateTimeImmutable($person['cohort_end']);
    $weekday=(int)$date->format('N');$first=$cohortStart->modify('+'.(($weekday-(int)$cohortStart->format('N')+7)%7).' days');
    $series=bin2hex(random_bytes(16));$count=0;
    $pdo->beginTransaction();
    try{
     $st=$pdo->prepare('INSERT INTO planned_activities(participant_id,planned_date,title,description,category_id,estimated_effort,recurrence_series_id,created_by,updated_by,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,NOW(),NOW())');
     for($run=$first;$run<=$cohortEnd;$run=$run->modify('+7 days')){$st->execute([$pid,$run->format('Y-m-d'),$title,$description?:null,$category,$estimatedEffort?:null,$series,$uid,$uid]);$count++;}
     $pdo->commit();audit($pdo,'planned_activity_series_create','planned_activity',null,$series.' · '.$count.' Termine');flash('success',$count.' wöchentlich wiederkehrende Tätigkeiten für den gesamten Durchgang angelegt.');
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error','Die wiederkehrenden Tätigkeiten konnten nicht angelegt werden: '.$e->getMessage());}
   }
    else{$st=$pdo->prepare('INSERT INTO planned_activities(participant_id,planned_date,activity_type,keep_in_pool,title,description,category_id,estimated_effort,created_by,updated_by,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,NOW(),NOW())');$st->execute([$pid,$activityType==='pool'?null:$date->format('Y-m-d'),$activityType,$keepInPool,$title,$description?:null,$category,$estimatedEffort?:null,$uid,$uid]);$id=(int)$pdo->lastInsertId();audit($pdo,$activityType==='pool'?'pool_activity_create':'planned_activity_create','planned_activity',$id);flash('success','Tätigkeit gespeichert.');}
   header('Location:'.$redirect());exit;
  }
   if($action==='copy_pool_to_participant'&&$id){
    $targetParticipantId=(int)($_POST['target_participant_id']??0);
    if(!in_array($targetParticipantId,$allowedIds,true)||$targetParticipantId===$participantId){app_error_page(403,'Kopieren nicht möglich','Die ausgewählte Zielperson ist nicht zulässig.','Zur Tätigkeitenübersicht',$redirect(),'Zur Übersicht','?r=dashboard','KEINE_BERECHTIGUNG');}
    $sourceStmt=$pdo->prepare("SELECT pa.* FROM planned_activities pa JOIN users u ON u.id=pa.participant_id WHERE pa.id=? AND pa.participant_id=? AND pa.activity_type='pool' AND pa.pool_completed_at IS NULL AND ".(role('admin')?'1=1':supervisor_scope_sql('u')));$sourceStmt->execute([$id,$participantId]);$sourcePoolTask=$sourceStmt->fetch();
    if(!$sourcePoolTask){flash('error','Der aktive Pooleintrag wurde nicht gefunden.');header('Location:'.$redirect());exit;}
    $dupe=$pdo->prepare('SELECT COUNT(*) FROM planned_activities WHERE participant_id=? AND activity_type="pool" AND pool_completed_at IS NULL AND title=? AND (category_id <=> ?)');$dupe->execute([$targetParticipantId,$sourcePoolTask['title'],$sourcePoolTask['category_id']!==null?(int)$sourcePoolTask['category_id']:null]);
    if((int)$dupe->fetchColumn()>0){flash('error','Für diese Person besteht bereits ein gleichartiger aktiver Pooleintrag. Es wurde nichts doppelt angelegt.');header('Location:'.$redirect().'&edit='.$id);exit;}
    $insert=$pdo->prepare('INSERT INTO planned_activities(participant_id,planned_date,activity_type,keep_in_pool,pool_completed_at,title,description,category_id,estimated_effort,recurrence_series_id,created_by,updated_by,created_at,updated_at) VALUES(?,NULL,"pool",?,NULL,?,?,?,?,NULL,?,?,NOW(),NOW())');
    $insert->execute([$targetParticipantId,(int)$sourcePoolTask['keep_in_pool'],$sourcePoolTask['title'],$sourcePoolTask['description'],$sourcePoolTask['category_id'],$sourcePoolTask['estimated_effort']??null,$uid,$uid]);$newId=(int)$pdo->lastInsertId();audit($pdo,'pool_activity_copy_to_participant','planned_activity',$newId,'Quelle '.$id.' · Ziel '.$targetParticipantId);flash('success','Der Pooleintrag wurde auf die ausgewählte Person kopiert.');header('Location:'.$redirect());exit;
   }
   if($action==='copy_series_to_participant'&&$id){
    $targetParticipantId=(int)($_POST['target_participant_id']??0);
    if(!in_array($targetParticipantId,$allowedIds,true)||$targetParticipantId===$participantId){app_error_page(403,'Kopieren nicht möglich','Die ausgewählte Zielperson ist nicht zulässig.','Zur Tätigkeitenübersicht',$redirect(),'Zur Übersicht','?r=dashboard','KEINE_BERECHTIGUNG');}
    $sourceStmt=$pdo->prepare("SELECT pa.*,u.cohort_id FROM planned_activities pa JOIN users u ON u.id=pa.participant_id WHERE pa.id=? AND pa.participant_id=? AND pa.recurrence_series_id IS NOT NULL AND ".(role('admin')?'1=1':supervisor_scope_sql('u')));
    $sourceStmt->execute([$id,$participantId]);$source=$sourceStmt->fetch();
    $targetStmt=$pdo->prepare('SELECT u.id,c.start_date,c.end_date FROM users u LEFT JOIN cohorts c ON c.id=u.cohort_id WHERE u.id=? AND u.active=1');$targetStmt->execute([$targetParticipantId]);$target=$targetStmt->fetch();
    if(!$source){flash('error','Die wiederkehrende Tätigkeit wurde nicht gefunden.');header('Location:'.$redirect());exit;}
    if(!$target||empty($target['start_date'])||empty($target['end_date'])){flash('error','Bei der Zielperson fehlen Beginn oder Ende des Durchgangs.');header('Location:'.$redirect().'&edit='.$id);exit;}
    $weekday=(int)(new DateTimeImmutable($source['planned_date']))->format('N');$targetStart=new DateTimeImmutable($target['start_date']);$targetEnd=new DateTimeImmutable($target['end_date']);
    $duplicate=$pdo->prepare('SELECT COUNT(*) FROM planned_activities WHERE participant_id=? AND recurrence_series_id IS NOT NULL AND title=? AND (category_id <=> ?) AND WEEKDAY(planned_date)=? AND planned_date BETWEEN ? AND ?');
    $duplicate->execute([$targetParticipantId,$source['title'],$source['category_id']!==null?(int)$source['category_id']:null,$weekday-1,$targetStart->format('Y-m-d'),$targetEnd->format('Y-m-d')]);
    if((int)$duplicate->fetchColumn()>0){flash('error','Für diese Person besteht bereits eine gleichartige wiederkehrende Serie. Es wurde nichts doppelt angelegt.');header('Location:'.$redirect().'&edit='.$id);exit;}
    $first=$targetStart->modify('+'.(($weekday-(int)$targetStart->format('N')+7)%7).' days');$newSeries=bin2hex(random_bytes(16));$created=0;$pdo->beginTransaction();
    try{$insert=$pdo->prepare('INSERT INTO planned_activities(participant_id,planned_date,activity_type,keep_in_pool,title,description,category_id,estimated_effort,recurrence_series_id,created_by,updated_by,created_at,updated_at) VALUES(?,?,"planned",1,?,?,?,?,?,?,?,NOW(),NOW())');
     for($run=$first;$run<=$targetEnd;$run=$run->modify('+7 days')){$insert->execute([$targetParticipantId,$run->format('Y-m-d'),$source['title'],$source['description'],$source['category_id'],$source['estimated_effort']??null,$newSeries,$uid,$uid]);$created++;}
     $pdo->commit();audit($pdo,'planned_activity_series_copy_to_participant','planned_activity',$id,'Ziel '.$targetParticipantId.' · Serie '.$newSeries.' · '.$created.' Termine');flash('success','Die wiederkehrende Tätigkeit wurde mit '.$created.' Terminen auf die ausgewählte Person kopiert.');
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error','Die wiederkehrende Tätigkeit konnte nicht kopiert werden.');}
    header('Location:'.$redirect());exit;
   }
   if($action==='delete_series'&&$id){
   $seriesStmt=$pdo->prepare("SELECT pa.recurrence_series_id,pa.participant_id FROM planned_activities pa JOIN users u ON u.id=pa.participant_id WHERE pa.id=? AND ".(role('admin')?'1=1':supervisor_scope_sql('u')));
   $seriesStmt->execute([$id]);$seriesInfo=$seriesStmt->fetch();
   if(!$seriesInfo||empty($seriesInfo['recurrence_series_id'])){flash('error','Für diese Tätigkeit wurde keine wiederkehrende Serie gefunden.');header('Location:'.$redirect());exit;}
   $seriesId=$seriesInfo['recurrence_series_id'];
   $delete=$pdo->prepare("DELETE pa FROM planned_activities pa WHERE pa.participant_id=? AND pa.recurrence_series_id=? AND NOT EXISTS(SELECT 1 FROM work_entries we WHERE we.planned_activity_id=pa.id) AND NOT EXISTS(SELECT 1 FROM weekly_reports wr WHERE wr.user_id=pa.participant_id AND wr.iso_year=FLOOR(YEARWEEK(pa.planned_date,3)/100) AND wr.calendar_week=MOD(YEARWEEK(pa.planned_date,3),100) AND wr.status IN ('submitted','approved'))");
   $delete->execute([(int)$seriesInfo['participant_id'],$seriesId]);$deleted=$delete->rowCount();
   $remainingStmt=$pdo->prepare('SELECT COUNT(*) FROM planned_activities WHERE participant_id=? AND recurrence_series_id=?');$remainingStmt->execute([(int)$seriesInfo['participant_id'],$seriesId]);$remaining=(int)$remainingStmt->fetchColumn();
   audit($pdo,'planned_activity_series_delete','planned_activity',$id,$seriesId.' · gelöscht '.$deleted.' · geschützt '.$remaining);
   flash('success',$deleted.' Termine der Serie wurden gelöscht.'.($remaining?' '.$remaining.' bereits übernommene oder abgeschlossene Termine blieben erhalten.':''));header('Location:'.$redirect());exit;
  }
  if($action==='delete'&&$id){
   $st=$pdo->prepare("DELETE pa FROM planned_activities pa JOIN users u ON u.id=pa.participant_id WHERE pa.id=? AND ".(role('admin')?'1=1':supervisor_scope_sql('u')));$st->execute([$id]);audit($pdo,'planned_activity_delete','planned_activity',$id);flash('success','Tätigkeit gelöscht.');header('Location:'.$redirect());exit;
  }
 }
 $categories=$pdo->query('SELECT id,name,color FROM categories WHERE active=1 ORDER BY sort_order,name')->fetchAll();
  $tasks=[];$poolTasks=[];$editTask=null;$importedTaskIds=[];$activityWeekStatus='open';$activityWeekLocked=false;
  $poolFilter=in_array($_GET['pool_filter']??'all',['all','open','category'],true)?($_GET['pool_filter']??'all'):'all';$poolCategory=max(0,(int)($_GET['pool_category']??0));
 if($participantId){
  $weekStatusStmt=$pdo->prepare('SELECT status FROM weekly_reports WHERE user_id=? AND iso_year=? AND calendar_week=? LIMIT 1');
  $weekStatusStmt->execute([$participantId,$year,$week]);
  $activityWeekStatus=strtolower(trim((string)($weekStatusStmt->fetchColumn()?:'open')));
  // Nur tatsächlich eingereichte oder bestätigte Wochen sperren. Offene Wochen und
  // Wochen in Überarbeitung bleiben vollständig bearbeitbar.
  $activityWeekLocked=in_array($activityWeekStatus,['submitted','approved'],true);
  $imported=$pdo->prepare('SELECT DISTINCT we.planned_activity_id FROM work_entries we JOIN weekly_reports wr ON wr.id=we.weekly_report_id WHERE wr.user_id=? AND we.planned_activity_id IS NOT NULL');
  $imported->execute([$participantId]);$importedTaskIds=array_map('intval',$imported->fetchAll(PDO::FETCH_COLUMN));
  // DATE() macht die Anzeige auch dann robust, wenn eine ältere Installation
  // planned_date noch als DATETIME statt DATE angelegt hat.
  $st=$pdo->prepare('SELECT pa.*,DATE(pa.planned_date) display_date,c.name category_name,c.color category_color,CONCAT(cb.first_name," ",cb.last_name) creator_name FROM planned_activities pa LEFT JOIN categories c ON c.id=pa.category_id LEFT JOIN users cb ON cb.id=pa.created_by WHERE pa.participant_id=? AND DATE(pa.planned_date) BETWEEN ? AND ? ORDER BY DATE(pa.planned_date),pa.created_at,pa.id');
  $st->execute([$participantId,$monday->format('Y-m-d'),$sunday->format('Y-m-d')]);
   foreach($st->fetchAll() as $task){
    $date=(string)($task['display_date']??substr((string)$task['planned_date'],0,10));
    if($date!=='')$tasks[$date][]=$task;
   }
   $poolSql='SELECT pa.*,c.name category_name,c.color category_color,CONCAT(cb.first_name," ",cb.last_name) creator_name FROM planned_activities pa LEFT JOIN categories c ON c.id=pa.category_id LEFT JOIN users cb ON cb.id=pa.created_by WHERE pa.participant_id=? AND pa.activity_type="pool" AND pa.pool_completed_at IS NULL';$poolArgs=[$participantId];
   if($poolFilter==='category'&&$poolCategory){$poolSql.=' AND pa.category_id=?';$poolArgs[]=$poolCategory;}
   $poolSql.=' ORDER BY pa.created_at,pa.id';$poolStmt=$pdo->prepare($poolSql);$poolStmt->execute($poolArgs);$poolTasks=$poolStmt->fetchAll();
  $editId=$isReadOnly?0:(int)($_GET['edit']??0);if($editId){$st=$pdo->prepare('SELECT *,DATE(planned_date) display_date FROM planned_activities WHERE id=? AND participant_id=?');$st->execute([$editId,$participantId]);$editTask=$st->fetch()?:null;if($editTask&&!empty($editTask['display_date']))$editTask['planned_date']=$editTask['display_date'];}
 }
  $newPool=!$isReadOnly&&!empty($_GET['new_pool']);$newDate=$isReadOnly?null:($newPool?$monday->format('Y-m-d'):($_GET['new_date']??null));
 $prev=$monday->modify('-7 days');$next=$monday->modify('+7 days');
 render_header('Tätigkeiten');?>
 <section class="dashboard-page activities-page">
  <header class="dashboard-hero activities-hero"><div><p class="eyebrow"><?=$isReadOnly?'Deine Aufgaben':'Ausbilderbereich'?></p><h1>Tätigkeiten</h1><p><?=$isReadOnly?'Hier siehst du die von deinen betreuenden Personen für diese Woche geplanten Tätigkeiten.':'Plane Aufgaben für Teilnehmende und verteile sie übersichtlich auf die Wochentage.'?></p></div></header>
  <section class="card kanban-toolbar">
   <?php if(!$isReadOnly):?><form method="get"><input type="hidden" name="r" value="activities"><input type="hidden" name="year" value="<?=$year?>"><input type="hidden" name="week" value="<?=$week?>"><label><span>Teilnehmende Person</span><select name="participant" onchange="this.form.submit()" <?=!$people?'disabled':''?>><?php if(!$people):?><option>Keine Zuordnung vorhanden</option><?php endif;?><?php foreach($people as $person):?><option value="<?=$person['id']?>" <?=(int)$participantId===(int)$person['id']?'selected':''?>><?=e($person['last_name'].', '.$person['first_name'])?></option><?php endforeach;?></select></label></form><?php else:?><div class="kanban-readonly-person"><span>Wochenplan für</span><strong><?=e(($selectedPerson['first_name']??'').' '.($selectedPerson['last_name']??''))?></strong></div><?php endif;?>
   <div class="kanban-week-nav"><a class="btn secondary" href="?r=activities&year=<?=$prev->format('o')?>&week=<?=$prev->format('W')?>&participant=<?=$participantId?>">← Vorherige Woche</a><div><strong>Kalenderwoche <?=$week?></strong><span><?=date_de($monday)?> – <?=date_de($sunday)?></span></div><a class="btn secondary" href="?r=activities&year=<?=date('o')?>&week=<?=date('W')?>&participant=<?=$participantId?>">Heute</a><a class="btn red" href="?r=activities&year=<?=$next->format('o')?>&week=<?=$next->format('W')?>&participant=<?=$participantId?>">Nächste Woche →</a></div>
  </section>
  <?php if($isReadOnly&&$participantId&&$activityWeekLocked):?><section class="activity-week-locked-note" role="status"><span aria-hidden="true">🔒</span><div><strong>Diese Kalenderwoche wurde bereits abgeschlossen.</strong><p>Geplante Tätigkeiten können nicht mehr in den Arbeitsnachweis übernommen werden. Bitte wende dich bei Bedarf an deine Ausbilderin oder deinen Ausbilder.</p></div></section><?php endif;?>
   <?php if(!$participantId):?><section class="card empty-state"><h3>Keine teilnehmende Person verfügbar</h3><p>Ordne zunächst mindestens eine teilnehmende Person einem Ausbilder zu.</p></section><?php else:?>
   <nav class="pool-filters" aria-label="Tätigkeitspool filtern"><a class="<?=$poolFilter==='all'?'active':''?>" href="<?=$redirect()?>&pool_filter=all">Alle</a><a class="<?=$poolFilter==='open'?'active':''?>" href="<?=$redirect()?>&pool_filter=open">Offen</a><form method="get"><input type="hidden" name="r" value="activities"><input type="hidden" name="year" value="<?=$year?>"><input type="hidden" name="week" value="<?=$week?>"><input type="hidden" name="participant" value="<?=$participantId?>"><input type="hidden" name="pool_filter" value="category"><select name="pool_category" onchange="this.form.submit()"><option value="">Kategorie</option><?php foreach($categories as $cat):?><option value="<?=$cat['id']?>" <?=$poolCategory===(int)$cat['id']?'selected':''?>><?=e($cat['name'])?></option><?php endforeach;?></select></form></nav>
   <div class="kanban-board kanban-pool-board" data-csrf="<?=csrf()?>"><section class="kanban-column kanban-pool" data-type="pool"><header><div><span>Ohne Termin</span><strong>📌 Tätigkeitspool</strong></div><b><?=count($poolTasks)?></b></header><div class="kanban-stack"><?php foreach($poolTasks as $task):?><article class="kanban-card <?=$isReadOnly?'is-readonly':''?>" draggable="<?=$isReadOnly?'false':'true'?>" data-task-id="<?=$task['id']?>" data-activity-open data-activity-pool="1" data-activity-title="<?=e($task['title'])?>" data-activity-date="Ohne Tageszuordnung" data-activity-category="<?=e($task['category_name']??'Keine Kategorie')?>" data-activity-description="<?=e($task['description']??'')?>" data-activity-effort="<?=e($task['estimated_effort']??'')?>" data-activity-creator="<?=e($task['creator_name'])?>" data-activity-recurring="0" data-activity-imported="0"><div class="kanban-card-top"><?php if($task['category_name']):?><span class="kanban-category" style="--category-color:<?=e($task['category_color'])?>"><?=e($task['category_name'])?></span><?php endif;?><?php if(!$isReadOnly):?><a href="<?=$redirect()?>&edit=<?=$task['id']?>" data-activity-edit aria-label="Tätigkeit bearbeiten">✎</a><?php endif;?></div><h3><?=e($task['title'])?></h3><small>Erstellt von <?=e($task['creator_name'])?></small></article><?php endforeach;?></div><?php if(!$isReadOnly):?><a class="kanban-add" href="<?=$redirect()?>&new_pool=1">+ Pool-Aufgabe hinzufügen</a><?php endif;?></section></div>
  <div class="kanban-board" data-csrf="<?=csrf()?>"><?php for($i=0;$i<7;$i++):$day=$monday->modify('+'.$i.' days');$date=$day->format('Y-m-d');$dayTasks=$tasks[$date]??[];?><section class="kanban-column <?=date('Y-m-d')===$date?'is-today':''?>" data-date="<?=$date?>"><header><div><span><?=weekday_de($day,true)?></span><strong><?=$day->format('d.m.')?></strong></div><b><?=count($dayTasks)?></b></header><div class="kanban-stack"><?php foreach($dayTasks as $task):?><article class="kanban-card <?=$isReadOnly?'is-readonly':''?> <?=in_array((int)$task['id'],$importedTaskIds,true)?'is-imported':''?> <?=$isReadOnly&&$activityWeekLocked?'is-week-locked':''?>" draggable="<?=$isReadOnly?'false':'true'?>" data-task-id="<?=$task['id']?>" data-activity-locked="<?=$activityWeekLocked?'1':'0'?>" data-activity-open data-activity-title="<?=e($task['title'])?>" data-activity-date="<?=e(date_de($date))?>" data-activity-weekday="<?=e(weekday_de($date))?>" data-activity-category="<?=e($task['category_name']??'Keine Kategorie')?>" data-activity-description="<?=e($task['description']??'')?>" data-activity-effort="<?=e($task['estimated_effort']??'')?>" data-activity-creator="<?=e($task['creator_name'])?>" data-activity-recurring="<?=!empty($task['recurrence_series_id'])?'1':'0'?>" data-activity-imported="<?=in_array((int)$task['id'],$importedTaskIds,true)?'1':'0'?>" data-worklog-url="?r=week&year=<?=date('o',strtotime($date))?>&week=<?=date('W',strtotime($date))?>&date=<?=e($date)?>&planned_activity=<?=$task['id']?>"><div class="kanban-card-top"><?php if($isReadOnly&&$activityWeekLocked):?><span class="locked-activity-badge" title="Kalenderwoche abgeschlossen" aria-label="Kalenderwoche abgeschlossen">🔒</span><?php elseif(in_array((int)$task['id'],$importedTaskIds,true)):?><span class="imported-badge" title="In den Arbeitsnachweis übernommen" aria-label="In den Arbeitsnachweis übernommen">✓</span><?php endif;?><?php if($task['category_name']):?><span class="kanban-category" style="--category-color:<?=e($task['category_color'])?>"><?=e($task['category_name'])?></span><?php endif;?><?php if(!$isReadOnly):?><a href="?r=activities&year=<?=$year?>&week=<?=$week?>&participant=<?=$participantId?>&edit=<?=$task['id']?>" data-activity-edit aria-label="Tätigkeit bearbeiten">✎</a><?php endif;?></div><h3><?=e($task['title'])?></h3><small><?php if(!empty($task['recurrence_series_id'])):?><span class="recurring-badge" title="Wöchentlich wiederkehrend">↻ Wöchentlich</span> · <?php endif;?>Erstellt von <?=e($task['creator_name'])?></small></article><?php endforeach;?></div><?php if(!$isReadOnly):?><a class="kanban-add" href="?r=activities&year=<?=$year?>&week=<?=$week?>&participant=<?=$participantId?>&new_date=<?=$date?>">+ Tätigkeit hinzufügen</a><?php endif;?></section><?php endfor;?></div>
  <?php endif;?>
  <?php if($participantId):?><dialog class="activity-detail-dialog" id="activity-detail-dialog"><form method="dialog" class="activity-dialog-shell"><header><div class="activity-dialog-heading"><span class="activity-dialog-icon" aria-hidden="true">▤</span><div><p class="eyebrow">Geplante Tätigkeit</p><h2 data-activity-dialog-title></h2></div></div><button class="activity-dialog-close" value="cancel" aria-label="Schließen">×</button></header><div class="activity-dialog-meta"><span class="meta-date" data-activity-dialog-date></span><span class="meta-category" data-activity-dialog-category></span><span class="meta-recurring" data-activity-dialog-recurring hidden>↻ Wöchentlich wiederkehrend</span><span class="meta-imported" data-activity-dialog-imported hidden>✓</span><span class="meta-locked" data-activity-dialog-locked hidden>🔒 Woche abgeschlossen</span></div><section><div class="activity-dialog-content-block"><h3>Beschreibung und Hinweise</h3><p data-activity-dialog-description></p></div><div class="activity-dialog-content-block activity-dialog-effort" data-activity-dialog-effort-block hidden><h3 data-activity-dialog-effort-title>Geschätzter Zeitaufwand</h3><p data-activity-dialog-effort></p></div><div class="activity-dialog-locked-message" data-activity-dialog-locked-message hidden><span aria-hidden="true">🔒</span><div><strong>Arbeitsnachweis nicht möglich</strong><p>Diese Kalenderwoche wurde bereits abgeschlossen und kann nicht mehr bearbeitet werden. Bitte wende dich bei Bedarf an deine Ausbilderin oder deinen Ausbilder.</p></div></div></section><footer><div class="activity-dialog-author"><span>Angelegt von</span><strong data-activity-dialog-creator></strong></div><?php if($isReadOnly):?><a class="btn red activity-dialog-primary" data-activity-dialog-worklog href="#"><span aria-hidden="true">→</span> In Arbeitsnachweis übernehmen</a><?php endif;?></footer></form></dialog><?php endif;?>
 </section>
 
<?php if($participantId&&($newDate||$editTask)): $formDate=$editTask['planned_date']??$newDate;$poolEditor=$newPool||(($editTask['activity_type']??'planned')==='pool');?>
<div class="editor-backdrop" data-close-editor>
</div>
<aside class="editor-panel kanban-editor" role="dialog" aria-modal="true" aria-label="Tätigkeit bearbeiten">
<header>
<div>
<p class="eyebrow">
<?=$editTask?'Tätigkeit bearbeiten':'Neue Tätigkeit'?>
</p>
<h2>
<?=$poolEditor?'Tätigkeitspool':sprintf('%s, %s',weekday_de($formDate),date_de($formDate))?>
</h2>
</div>
<a class="editor-close" href="<?=$redirect()?>" aria-label="Schließen">×</a>
</header>
<form method="post">
<input type="hidden" name="csrf" value="<?=csrf()?>">
<input type="hidden" name="action" value="save">
<input type="hidden" name="id" value="<?=$editTask['id']??0?>">
<input type="hidden" name="participant_id" value="<?=$participantId?>">
<?php if($poolEditor):?>
<input type="hidden" name="activity_type" value="pool">
<?php else:?>
<label>Wochentag<input type="date" name="planned_date" value="<?=e($formDate)?>" required>
</label>
<?php endif;?>
<label>Tätigkeit<input type="text" name="title" maxlength="190" value="<?=e($editTask['title']??'')?>" placeholder="z. B. Materialbestand prüfen" required autofocus>
</label>
<label>Kategorie<select name="category_id">
<option value="">Keine Kategorie</option>
<?php foreach($categories as $cat):?>
<option value="<?=$cat['id']?>" <?=($editTask['category_id']??null)==$cat['id']?'selected':''?>>
<?=e($cat['name'])?>
</option>
<?php endforeach;?>
</select>
</label>
<label>Beschreibung<textarea name="description" rows="8" placeholder="Beschreibe die Aufgabe, das gewünschte Ergebnis oder wichtige Hinweise.">
<?=e($editTask['description']??'')?>
</textarea>
</label>
<label>Geschätzter Zeitaufwand<input type="text" name="estimated_effort" maxlength="190" value="<?=e($editTask['estimated_effort']??'')?>" placeholder="z. B. 30 Minuten oder ca. 2 Stunden">
</label>
<?php if(!$editTask&&!$poolEditor):?>
<label class="recurring-option">
<input type="checkbox" name="weekly_recurring" value="1">
<span>
<strong>Wöchentlich wiederkehrend</strong>
<small>Die Tätigkeit wird am gewählten Wochentag für den gesamten Durchgang angelegt<?php if($selectedPerson&&$selectedPerson['cohort_start']&&$selectedPerson['cohort_end']):?> (<?=date_de($selectedPerson['cohort_start'])?> bis <?=date_de($selectedPerson['cohort_end'])?>)<?php endif;?>.</small>
</span>
</label>
<?php endif;?>
<div class="editor-actions">
<button class="btn red" name="action" value="save">
<?=$poolEditor?'Poolaufgabe speichern':($editTask?'Diesen Termin speichern':'Speichern')?>
</button>
<?php if($editTask&&!empty($editTask['recurrence_series_id'])):?>
<button class="btn dark" name="action" value="save_series" data-confirm="Änderungen auf alle bearbeitbaren Termine dieser Serie im Durchgang anwenden?">Ganze Serie speichern</button>
<?php endif;?>
<a class="btn secondary" href="<?=$redirect()?>">Abbrechen</a>
</div>
<?php if($editTask&&!empty($editTask['recurrence_series_id'])):?>
<p class="series-action-hint">
<strong>↻ Wiederkehrende Serie:</strong> Beim Bearbeiten der ganzen Serie werden alle noch bearbeitbaren Termine dieses Durchgangs angepasst. Bereits übernommene Tätigkeiten und abgeschlossene Wochen bleiben unverändert.</p>
<?php endif;?>
</form>
<?php if($editTask):?>
<form method="post" class="kanban-delete-form series-delete-actions">
<input type="hidden" name="csrf" value="<?=csrf()?>">
<input type="hidden" name="id" value="<?=$editTask['id']?>">
<button class="btn danger" name="action" value="delete" data-confirm="Diesen einzelnen Termin wirklich löschen?">Diesen Termin löschen</button>
<?php if(!empty($editTask['recurrence_series_id'])):?>
<button class="btn danger-outline" name="action" value="delete_series" data-confirm="Wirklich die gesamte bearbeitbare Serie in diesem Durchgang löschen? Bereits übernommene Tätigkeiten und abgeschlossene Wochen bleiben erhalten.">Ganze Serie löschen</button>
<?php endif;?>
</form>
<?php endif;?>
</aside>
<?php endif;?>
  <?php if($editTask&&($editTask['activity_type']??'planned')==='pool'&&empty($editTask['pool_completed_at'])):?><template id="pool-copy-template"><section class="series-copy-card pool-single-copy-card"><header><div><span class="series-copy-icon" aria-hidden="true">📌</span><div><strong>Pooleintrag kopieren</strong><small>Diesen einzelnen Eintrag in den Pool einer anderen Person übernehmen.</small></div></div></header><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="copy_pool_to_participant"><input type="hidden" name="id" value="<?=$editTask['id']?>"><label>Zielperson<select name="target_participant_id" required><option value="">Bitte auswählen</option><?php foreach($people as $person):if((int)$person['id']===$participantId)continue;?><option value="<?=$person['id']?>"><?=e($person['last_name'].', '.$person['first_name'].($person['cohort_name']?' · '.$person['cohort_name']:''))?></option><?php endforeach;?></select></label><button class="btn secondary" type="submit" data-confirm="Diesen Pooleintrag auf die ausgewählte Person kopieren?">Pooleintrag kopieren</button></form></section></template><?php endif;?>
  <?php if($editTask&&!empty($editTask['recurrence_series_id'])):?><template id="series-copy-template"><section class="series-copy-card"><header><div><span class="series-copy-icon" aria-hidden="true">⇄</span><div><strong>Wiederkehrende Tätigkeit kopieren</strong><small>Als eigenständige Serie in den Durchgang einer anderen Person übernehmen.</small></div></div></header><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="copy_series_to_participant"><input type="hidden" name="id" value="<?=$editTask['id']?>"><label>Zielperson<select name="target_participant_id" required><option value="">Bitte auswählen</option><?php foreach($people as $person):if((int)$person['id']===$participantId)continue;?><option value="<?=$person['id']?>"><?=e($person['last_name'].', '.$person['first_name'].($person['cohort_name']?' · '.$person['cohort_name']:''))?></option><?php endforeach;?></select></label><button class="btn secondary" type="submit" data-confirm="Diese wiederkehrende Tätigkeit als neue Serie auf die ausgewählte Person kopieren?">Serie kopieren</button></form></section></template><?php endif;?>
  <?php render_footer();exit;
 }
 if($r==='analytics'){
 require_role('supervisor','admin');

 $currentYear=(int)date('Y');
 $filterYear=max(2020,min(2100,(int)($_GET['year']??$currentYear)));
 $filterMonth=max(0,min(12,(int)($_GET['month']??0)));
 $filterPerson=max(0,(int)($_GET['person']??0));
 $showAll=role('admin')&&($_GET['scope']??'assigned')==='all';

 $participantSql="SELECT u.id,u.first_name,u.last_name,c.name cohort_name FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles ro ON ro.id=ur.role_id AND ro.role_key='participant' LEFT JOIN cohorts c ON c.id=u.cohort_id WHERE u.active=1";
 $participantParams=[];
 if(!$showAll){$participantSql.=' AND '.supervisor_scope_sql('u');}
 $participantSql.=" ORDER BY u.last_name,u.first_name";
 $st=$pdo->prepare($participantSql);$st->execute($participantParams);$participants=$st->fetchAll();
 $allowedParticipantIds=array_map(fn($x)=>(int)$x['id'],$participants);
 if($filterPerson && !in_array($filterPerson,$allowedParticipantIds,true))$filterPerson=0;

 $where=["YEAR(e.work_date)=?","u.active=1"];$params=[$filterYear];
 if(!$showAll){$where[]=supervisor_scope_sql('u');}
 if($filterMonth){$where[]="MONTH(e.work_date)=?";$params[]=$filterMonth;}
 if($filterPerson){$where[]="w.user_id=?";$params[]=$filterPerson;}
 $whereSql=implode(' AND ',$where);

 $st=$pdo->prepare("SELECT c.id,c.name,c.color,COUNT(e.id) entries,COALESCE(SUM(e.duration_minutes),0) minutes,COUNT(DISTINCT w.user_id) people FROM work_entries e JOIN categories c ON c.id=e.category_id JOIN weekly_reports w ON w.id=e.weekly_report_id JOIN users u ON u.id=w.user_id WHERE $whereSql GROUP BY c.id,c.name,c.color ORDER BY minutes DESC,entries DESC");
 $st->execute($params);$categoryRows=$st->fetchAll();

 $st=$pdo->prepare("SELECT MONTH(e.work_date) month,COUNT(e.id) entries,COALESCE(SUM(e.duration_minutes),0) minutes,COUNT(DISTINCT e.work_date) documented_days FROM work_entries e JOIN weekly_reports w ON w.id=e.weekly_report_id JOIN users u ON u.id=w.user_id WHERE YEAR(e.work_date)=? AND u.active=1".(!$showAll?' AND '.supervisor_scope_sql('u'):'').($filterPerson?" AND w.user_id=?":"")." GROUP BY MONTH(e.work_date) ORDER BY month");
 $trendParams=[$filterYear];if($filterPerson)$trendParams[]=$filterPerson;
 $st->execute($trendParams);$monthlyRaw=$st->fetchAll();
 $monthly=[];for($m=1;$m<=12;$m++)$monthly[$m]=['month'=>$m,'entries'=>0,'minutes'=>0,'documented_days'=>0];foreach($monthlyRaw as $x)$monthly[(int)$x['month']]=$x;

 $reportWhere=["w.iso_year=?","u.active=1","(w.week_start<=CURDATE() OR w.status<>'open' OR EXISTS(SELECT 1 FROM work_entries report_entry WHERE report_entry.weekly_report_id=w.id))"];$reportParams=[$filterYear];
 if(!$showAll){$reportWhere[]=supervisor_scope_sql('u');}
 $monthStart=$monthEnd=null;
 if($filterMonth){
  $monthStart=sprintf('%04d-%02d-01',$filterYear,$filterMonth);$monthEnd=date('Y-m-t',strtotime($monthStart));
  $reportWhere[]="w.week_end>=? AND w.week_start<=?";$reportParams[]=$monthStart;$reportParams[]=$monthEnd;
  $reportWhere[]="(report_cohort.start_date IS NULL OR report_cohort.start_date<=?)";$reportParams[]=$monthEnd;
  $reportWhere[]="(report_cohort.end_date IS NULL OR report_cohort.end_date>=?)";$reportParams[]=$monthStart;
 }
 if($filterPerson){$reportWhere[]="w.user_id=?";$reportParams[]=$filterPerson;}
 $reportWhereSql=implode(' AND ',$reportWhere);
 $actualSql=$filterMonth?"COALESCE(SUM((SELECT COALESCE(SUM(month_entry.duration_minutes),0) FROM work_entries month_entry WHERE month_entry.weekly_report_id=w.id AND month_entry.work_date BETWEEN ? AND ?)),0)":"COALESCE(SUM(w.actual_minutes),0)";
 $utilizationParams=$filterMonth?array_merge([$monthStart,$monthEnd],$reportParams):$reportParams;
 $st=$pdo->prepare("SELECT u.id,u.first_name,u.last_name,COUNT(w.id) report_count,COALESCE(SUM(CASE WHEN w.status IN ('open','revision') THEN u.weekly_minutes ELSE w.target_minutes END),0) target_minutes,$actualSql actual_minutes,SUM(CASE WHEN w.status='approved' THEN 1 ELSE 0 END) approved_count FROM weekly_reports w JOIN users u ON u.id=w.user_id LEFT JOIN cohorts report_cohort ON report_cohort.id=COALESCE(w.cohort_id,u.cohort_id) WHERE $reportWhereSql GROUP BY u.id,u.first_name,u.last_name ORDER BY u.last_name,u.first_name");
 $st->execute($utilizationParams);$utilizationRows=$st->fetchAll();

 $totalEntries=array_sum(array_map(fn($x)=>(int)$x['entries'],$categoryRows));
 $totalMinutes=array_sum(array_map(fn($x)=>(int)$x['minutes'],$categoryRows));
 $totalPeople=count(array_unique(array_merge(...array_map(fn($x)=>[(int)$x['people']],$categoryRows?:[]))));
 $targetMinutes=array_sum(array_map(fn($x)=>(int)$x['target_minutes'],$utilizationRows));
 $actualMinutes=array_sum(array_map(fn($x)=>(int)$x['actual_minutes'],$utilizationRows));
 $utilization=$targetMinutes>0?round($actualMinutes/$targetMinutes*100,1):0;
 $monthNames=[0=>'Gesamtes Jahr',1=>'Januar',2=>'Februar',3=>'März',4=>'April',5=>'Mai',6=>'Juni',7=>'Juli',8=>'August',9=>'September',10=>'Oktober',11=>'November',12=>'Dezember'];
 if($showAll){$availableYears=$pdo->query("SELECT DISTINCT w.iso_year FROM weekly_reports w JOIN users u ON u.id=w.user_id WHERE u.active=1 ORDER BY w.iso_year DESC")->fetchAll(PDO::FETCH_COLUMN);}
 else{$st=$pdo->prepare("SELECT DISTINCT w.iso_year FROM weekly_reports w JOIN users u ON u.id=w.user_id WHERE u.active=1 AND ".supervisor_scope_sql('u')." ORDER BY w.iso_year DESC");$st->execute();$availableYears=$st->fetchAll(PDO::FETCH_COLUMN);}
 if(!$availableYears)$availableYears=[$currentYear];

 render_header('Auswertungen');?>
 <section class="staff-page analytics-page">
  <header class="page-hero analytics-hero"><div><p class="eyebrow">Ausbilderbereich</p><h1>Auswertungen</h1><p>Kategorienutzung, Tätigkeitsumfang und Stundenauslastung nach Zeitraum und Person.</p></div></header>

  <form class="analytics-filter card" method="get">
   <input type="hidden" name="r" value="analytics">
   <?php if(role('admin')):?><label><span>Datenumfang</span><select name="scope"><option value="assigned" <?=$showAll?'':'selected'?>>Meine zugeordneten Personen</option><option value="all" <?=$showAll?'selected':''?>>Gesamte Organisation</option></select></label><?php endif;?>
   <label><span>Jahr</span><select name="year"><?php foreach($availableYears as $year):?><option value="<?=(int)$year?>" <?=$filterYear===(int)$year?'selected':''?>><?=(int)$year?></option><?php endforeach;?></select></label>
   <label><span>Monat</span><select name="month"><?php foreach($monthNames as $number=>$name):?><option value="<?=$number?>" <?=$filterMonth===$number?'selected':''?>><?=e($name)?></option><?php endforeach;?></select></label>
   <label><span>Person</span><select name="person"><option value="0">Alle zugeordneten Personen</option><?php foreach($participants as $participant):?><option value="<?=(int)$participant['id']?>" <?=$filterPerson===(int)$participant['id']?'selected':''?>><?=e($participant['last_name'].', '.$participant['first_name'])?></option><?php endforeach;?></select></label>
   <button class="btn primary" type="submit"><?=ui_icon('filter')?>Auswertung anwenden</button>
   <a class="btn secondary" href="?r=analytics">Zurücksetzen</a>
  </form>

  <div class="analytics-kpis">
   <article class="analytics-kpi"><span><?=ui_icon('document')?></span><div><small>Tätigkeiten</small><strong><?=$totalEntries?></strong><p><?=e($monthNames[$filterMonth])?> <?=$filterYear?></p></div></article>
   <article class="analytics-kpi"><span><?=ui_icon('clock')?></span><div><small>Erfasste Zeit</small><strong><?=number_format($totalMinutes/60,1,',','.')?> h</strong><p>ergänzende Zeitangaben</p></div></article>
   <article class="analytics-kpi"><span><?=ui_icon('users')?></span><div><small>Ausgewertete Personen</small><strong><?=count($utilizationRows)?></strong><p>im gewählten Zeitraum</p></div></article>
   <article class="analytics-kpi"><span><?=ui_icon('chart')?></span><div><small>Stundenauslastung</small><strong><?=number_format($utilization,1,',','.')?> %</strong><p>Ist im Verhältnis zum Soll</p></div></article>
  </div>

  <div class="analytics-chart-grid">
   <section class="card chart-card"><header><div><p class="eyebrow">Kategorienutzung</p><h2>Verteilung nach Zeitanteil</h2></div><span class="chart-context"><?=e($monthNames[$filterMonth])?> <?=$filterYear?></span></header>
    <?php if($categoryRows):?><div class="pie-layout"><div class="pie-wrap"><canvas id="category-pie" width="340" height="340" aria-label="Tortendiagramm Kategorienutzung"></canvas><div class="pie-center"><strong><?=number_format($totalMinutes/60,1,',','.')?></strong><span>Stunden</span></div></div><div class="chart-legend"><?php foreach($categoryRows as $row):$percent=$totalMinutes>0?round($row['minutes']/$totalMinutes*100,1):0;?><div><i style="--legend-color:<?=e($row['color'])?>"></i><span><b><?=e($row['name'])?></b><small><?=$row['entries']?> Tätigkeiten · <?=number_format($row['minutes']/60,1,',','.')?> h</small></span><strong><?=number_format($percent,1,',','.')?> %</strong></div><?php endforeach;?></div></div><?php else:?><div class="empty-state"><h3>Keine Daten vorhanden</h3><p>Für die gewählte Kombination wurden noch keine Tätigkeiten dokumentiert.</p></div><?php endif;?>
   </section>

   <section class="card chart-card"><header><div><p class="eyebrow">Jahresverlauf</p><h2>Tätigkeiten und Stunden pro Monat</h2></div></header><div class="bar-chart" aria-label="Monatlicher Jahresverlauf"><?php $maxMonth=max(array_map(fn($x)=>(int)$x['minutes'],$monthly)?:[1]);foreach($monthly as $month):$barPixels=(int)$month['minutes']>0?max(8,round((int)$month['minutes']/$maxMonth*210)):3;?><div class="bar-column" title="<?=$monthNames[(int)$month['month']]?>: <?=number_format((int)$month['minutes']/60,1,',','.')?> h"><div class="bar-value"><?=((int)$month['minutes']>0)?number_format((int)$month['minutes']/60,1,',','.').' h':''?></div><div class="bar-track"><i style="height:<?=$barPixels?>px"></i></div><span><?=mb_substr($monthNames[(int)$month['month']],0,3)?></span></div><?php endforeach;?></div><p class="chart-note">Die Balkenhöhe basiert auf den ergänzend dokumentierten Zeitanteilen. Monate ohne Einträge werden mit einer Grundlinie dargestellt.</p></section>
  </div>

  <section class="card utilization-card"><header><div><p class="eyebrow">Soll-/Ist-Vergleich</p><h2>Stundenauslastung nach Person</h2></div><span class="chart-context"><?=e($monthNames[$filterMonth])?> <?=$filterYear?></span></header>
   <?php if($utilizationRows):?><div class="utilization-table"><div class="utilization-row utilization-head"><span>Person</span><span>Wochen</span><span>Soll</span><span>Ist</span><span>Auslastung</span><span>Bestätigt</span></div><?php foreach($utilizationRows as $row):$rate=(int)$row['target_minutes']>0?round((int)$row['actual_minutes']/(int)$row['target_minutes']*100,1):0;$bar=min(100,max(0,$rate));?><div class="utilization-row"><span class="person-cell"><b><?=e($row['first_name'].' '.$row['last_name'])?></b><small><?=e($filterMonth?$monthNames[$filterMonth].' '.$filterYear:(string)$filterYear)?></small></span><span data-label="Wochen"><?=(int)$row['report_count']?></span><span data-label="Soll"><?=number_format((int)$row['target_minutes']/60,1,',','.')?> h</span><span data-label="Ist"><?=number_format((int)$row['actual_minutes']/60,1,',','.')?> h</span><span class="utilization-progress" data-label="Auslastung"><b><?=number_format($rate,1,',','.')?> %</b><i><em style="--progress:<?=$bar?>%"></em></i></span><span data-label="Bestätigt"><?=(int)$row['approved_count']?> / <?=(int)$row['report_count']?></span></div><?php endforeach;?></div><?php else:?><div class="empty-state"><h3>Keine Wochenberichte vorhanden</h3><p>Für die gewählte Auswahl stehen noch keine Soll-/Ist-Daten zur Verfügung.</p></div><?php endif;?>
  </section>
 </section>
 <script type="application/json" id="category-chart-data"><?=json_encode(array_map(fn($x)=>['label'=>$x['name'],'value'=>(int)$x['minutes'],'color'=>$x['color']],$categoryRows),JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP)?></script>
 <?php render_footer();exit;
}

if($r==='admin-users'){
 require_role('admin');
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if($isReadOnly){app_error_page(403,'Änderung nicht möglich','Dieser Bereich steht für dein Benutzerkonto nur lesend zur Verfügung. Deine Daten wurden nicht verändert.','Zur Übersicht','?r=dashboard','Zurück','javascript:history.back()','NUR_LESEND');}
  check_csrf();
  $action=$_POST['action']??'create';
  try{
   if($action==='create'){
    $email=trim($_POST['email']??'');
    if($email===''||!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Bitte eine gültige E-Mail-Adresse angeben.');
    $hash=password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT);
    $supervisorIds=$_POST['supervisor_ids']??[];
    $pdo->prepare('INSERT INTO users(first_name,last_name,email,password_hash,weekly_minutes,cohort_id,supervisor_id,active,invited_at,activated_at,created_at) VALUES(?,?,?,?,?,?,?,?,NULL,NULL,NOW())')->execute([
     trim($_POST['first_name']),trim($_POST['last_name']),$email,$hash,(int)round((float)$_POST['weekly_hours']*60),$_POST['cohort_id']?:null,null,isset($_POST['active'])?1:0
    ]);
    $uid=(int)$pdo->lastInsertId();
    save_participant_supervisors($pdo,$uid,$supervisorIds);
    $rid=$pdo->prepare('SELECT id FROM roles WHERE role_key=?');$rid->execute([$_POST['role']]);
    $pdo->prepare('INSERT INTO user_roles(user_id,role_id) VALUES(?,?)')->execute([$uid,$rid->fetchColumn()]);
    audit($pdo,'user_created','user',$uid);
    $invite=create_account_invitation($pdo,$uid,$email,trim($_POST['first_name']));
    audit($pdo,$invite['sent']?'account_invitation_sent':'account_invitation_created','user',$uid);
    flash($invite['sent']?'success':'error',$invite['sent']?'Account angelegt und Einladung per E-Mail versendet.':'Account angelegt, die Einladungs-E-Mail konnte jedoch nicht versendet werden. Prüfe die SMTP-Einstellungen und sende die Einladung erneut.');
   }elseif($action==='resend_invitation'){
    $uid=(int)($_POST['user_id']??0);
    $q=$pdo->prepare('SELECT id,first_name,email,active,activated_at FROM users WHERE id=?');$q->execute([$uid]);$inviteUser=$q->fetch();
    if(!$inviteUser)throw new RuntimeException('Benutzer nicht gefunden.');
    if(!$inviteUser['active'])throw new RuntimeException('Der Account ist inaktiv. Aktiviere ihn vor dem erneuten Versand.');
    if($inviteUser['activated_at'])throw new RuntimeException('Dieser Account wurde bereits aktiviert.');
    $invite=create_account_invitation($pdo,$uid,$inviteUser['email'],$inviteUser['first_name']);
    audit($pdo,$invite['sent']?'account_invitation_resent':'account_invitation_regenerated','user',$uid);
    flash($invite['sent']?'success':'error',$invite['sent']?'Einladung wurde erneut versendet.':'Der Aktivierungslink wurde erneuert, die E-Mail konnte aber nicht versendet werden. Prüfe die SMTP-Einstellungen.');
   }elseif($action==='delete'){
    $uid=(int)($_POST['user_id']??0);
    if($uid<=0)throw new RuntimeException('Ungültiger Benutzer.');
    if($uid===(int)(user()['id']??0))throw new RuntimeException('Du kannst dein eigenes Benutzerkonto nicht löschen.');
    $q=$pdo->prepare('SELECT id,first_name,last_name,email FROM users WHERE id=?');$q->execute([$uid]);$deleteUser=$q->fetch();
    if(!$deleteUser)throw new RuntimeException('Benutzer nicht gefunden.');
    $adminId=(int)user()['id'];
    $pdo->beginTransaction();
    // Von Ausbildern oder Administratoren erstellte Inhalte bleiben erhalten und werden dem löschenden Administrator zugeordnet.
    $pdo->prepare('UPDATE planned_activities SET created_by=? WHERE created_by=?')->execute([$adminId,$uid]);
    $pdo->prepare('UPDATE planned_activities SET updated_by=? WHERE updated_by=?')->execute([$adminId,$uid]);
    $pdo->prepare('UPDATE report_comments SET author_user_id=? WHERE author_user_id=?')->execute([$adminId,$uid]);
    // Personenbezogene Arbeitsnachweise der gelöschten Person werden über die vorhandenen Fremdschlüssel mit entfernt.
    $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$uid]);
    audit($pdo,'user_deleted','user',$uid,trim($deleteUser['first_name'].' '.$deleteUser['last_name']).' <'.$deleteUser['email'].'>');
    $pdo->commit();
    flash('success','Benutzerkonto wurde gelöscht. Zugehörige persönliche Arbeitsnachweise und Planungen wurden entfernt.');
   }elseif($action==='update'){
    $uid=(int)$_POST['user_id'];
    $email=trim($_POST['email']??'');
    if($uid<=0) throw new RuntimeException('Ungültiger Benutzer.');
    if($email===''||!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Bitte eine gültige E-Mail-Adresse angeben.');
    $pdo->beginTransaction();
    $supervisorIds=$_POST['supervisor_ids']??[];
    $weeklyMinutes=(int)round((float)$_POST['weekly_hours']*60);
    $sql='UPDATE users SET first_name=?,last_name=?,email=?,weekly_minutes=?,cohort_id=?,active=?';
    $params=[trim($_POST['first_name']),trim($_POST['last_name']),$email,$weeklyMinutes,$_POST['cohort_id']?:null,isset($_POST['active'])?1:0];
    if(trim($_POST['password']??'')!==''){
     if(strlen($_POST['password'])<10) throw new RuntimeException('Das neue Passwort muss mindestens 10 Zeichen haben.');
     $sql.=',password_hash=?,activated_at=NOW()';$params[]=password_hash($_POST['password'],PASSWORD_DEFAULT);
    }
    $sql.=' WHERE id=?';$params[]=$uid;$pdo->prepare($sql)->execute($params);
    $pdo->prepare("UPDATE weekly_reports SET target_minutes=?,updated_at=NOW() WHERE user_id=? AND status IN ('open','revision')")->execute([$weeklyMinutes,$uid]);
    save_participant_supervisors($pdo,$uid,$supervisorIds);
    $pdo->prepare('DELETE FROM user_roles WHERE user_id=?')->execute([$uid]);
    $rid=$pdo->prepare('SELECT id FROM roles WHERE role_key=?');$rid->execute([$_POST['role']]);
    $pdo->prepare('INSERT INTO user_roles(user_id,role_id) VALUES(?,?)')->execute([$uid,$rid->fetchColumn()]);
    $pdo->commit();
    if($uid===(int)(user()['id']??0)){
     $_SESSION['user']['first_name']=trim($_POST['first_name']);$_SESSION['user']['last_name']=trim($_POST['last_name']);$_SESSION['user']['email']=$email;$_SESSION['user']['roles']=[$_POST['role']];
    }
    audit($pdo,'user_updated','user',$uid);flash('success','Benutzer gespeichert.');
   }
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e instanceof PDOException&&$e->getCode()==='23000'?'Die E-Mail-Adresse wird bereits verwendet.':$e->getMessage());}
  header('Location:?r=admin-users'.(($action==='update'&&!empty($_POST['user_id']))?'&edit='.(int)$_POST['user_id']:''));exit;
 }
 $users=$pdo->query("SELECT u.*,c.name cohort,GROUP_CONCAT(DISTINCT r.role_name SEPARATOR ', ') roles,MIN(r.role_key) role_key,(SELECT GROUP_CONCAT(CONCAT(s.first_name,' ',s.last_name) ORDER BY s.last_name,s.first_name SEPARATOR ', ') FROM user_supervisors us JOIN users s ON s.id=us.supervisor_id WHERE us.participant_id=u.id) supervisors,(SELECT MAX(t.expires_at) FROM account_activation_tokens t WHERE t.user_id=u.id AND t.used_at IS NULL) invitation_expires_at FROM users u LEFT JOIN cohorts c ON c.id=u.cohort_id LEFT JOIN user_roles ur ON ur.user_id=u.id LEFT JOIN roles r ON r.id=ur.role_id GROUP BY u.id ORDER BY u.last_name,u.first_name")->fetchAll();
 $co=$pdo->query('SELECT * FROM cohorts ORDER BY active DESC,name')->fetchAll();
 $sup=$pdo->query("SELECT DISTINCT u.id,u.first_name,u.last_name FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id WHERE r.role_key IN ('supervisor','admin') AND u.active=1 ORDER BY u.last_name,u.first_name")->fetchAll();
 $edit=null;$editSupervisorIds=[];if(isset($_GET['edit'])){$q=$pdo->prepare("SELECT u.*,r.role_key FROM users u LEFT JOIN user_roles ur ON ur.user_id=u.id LEFT JOIN roles r ON r.id=ur.role_id WHERE u.id=? LIMIT 1");$q->execute([(int)$_GET['edit']]);$edit=$q->fetch();if($edit)$editSupervisorIds=participant_supervisor_ids($pdo,(int)$edit['id']);}
 render_header('Benutzer');?><div class="week-head"><h1>Benutzer</h1><?php if($edit):?><a class="btn light" href="?r=admin-users">Bearbeitung abbrechen</a><?php endif;?></div><div class="table-wrap"><table><tr><th>Name</th><th>E-Mail</th><th>Rolle</th><th>Durchgang</th><th>Betreuende Personen</th><th>Wochenzeit</th><th>Letzter Login</th><th>Konto</th><th></th></tr><?php foreach($users as $u):$invitePending=!$u['activated_at']&&!empty($u['invitation_expires_at'])&&strtotime($u['invitation_expires_at'])>=time();?><tr><td><?=e($u['first_name'].' '.$u['last_name'])?></td><td><?=e($u['email'])?></td><td><?=e($u['roles'])?></td><td><?=e($u['cohort'])?></td><td><?=e($u['supervisors']?:'–')?></td><td><?=number_format($u['weekly_minutes']/60,2,',','.')?> h</td><td><?php if(!empty($u['last_login_at'])):?><span class="last-login-value"><?=e(date_de($u['last_login_at'],'d.m.Y H:i'))?> Uhr</span><?php else:?><span class="muted">Noch nie</span><?php endif;?></td><td><?php if(!$u['active']):?><span class="badge">Inaktiv</span><?php elseif($u['activated_at']):?><span class="badge status-approved">✓ Konto aktiviert</span><?php elseif($invitePending):?><span class="badge status-submitted">⏳ Einladung ausstehend</span><small class="account-status-note">bis <?=e(date_de($u['invitation_expires_at'],'d.m.Y H:i'))?> Uhr</small><?php else:?><span class="badge status-revision">Einladung abgelaufen</span><?php endif;?></td><td><div class="account-actions"><a class="btn light" href="?r=admin-users&edit=<?=$u['id']?>">Bearbeiten</a><?php if($u['active']&&!$u['activated_at']):?><form method="post" class="inline-form"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="resend_invitation"><input type="hidden" name="user_id" value="<?=$u['id']?>"><button class="btn light" type="submit">Einladung erneut senden</button></form><?php endif;?><?php if((int)$u['id']!==(int)(user()['id']??0)):?><form method="post" class="inline-form"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?=$u['id']?>"><button class="btn danger-outline" type="submit" data-confirm="Benutzer <?=e($u['first_name'].' '.$u['last_name'])?> wirklich dauerhaft löschen? Zugehörige persönliche Arbeitsnachweise und Planungen werden ebenfalls entfernt. Diese Aktion kann nicht rückgängig gemacht werden.">Löschen</button></form><?php endif;?></div></td></tr><?php endforeach;?></table></div><div class="card"><h2><?=$edit?'Benutzer bearbeiten':'Account anlegen'?></h2><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="<?=$edit?'update':'create'?>"><?php if($edit):?><input type="hidden" name="user_id" value="<?=$edit['id']?>"><?php endif;?><div class="form-grid"><div><label>Vorname</label><input name="first_name" value="<?=e($edit['first_name']??'')?>" required></div><div><label>Nachname</label><input name="last_name" value="<?=e($edit['last_name']??'')?>" required></div><div><label>E-Mail</label><input type="email" name="email" value="<?=e($edit['email']??'')?>" required></div><?php if($edit):?><div><label>Neues Passwort (optional)</label><input type="password" name="password" minlength="10"><small class="muted">Leer lassen, um das bestehende Passwort beizubehalten.</small></div><?php else:?><div class="account-invite-info"><strong>Passwortvergabe per E-Mail</strong><small class="muted">Nach dem Anlegen erhält die Person automatisch einen 48 Stunden gültigen Link und legt ihr Passwort selbst fest.</small></div><?php endif;?><div><label>Rolle</label><select name="role"><?php foreach(['participant'=>'Teilnehmende Person','supervisor'=>'Ausbilder','admin'=>'Administrator'] as $key=>$label):?><option value="<?=$key?>" <?=($edit['role_key']??'participant')===$key?'selected':''?>><?=$label?></option><?php endforeach;?></select></div><div><label>Regelarbeitszeit/Woche</label><input type="number" min="0" step="0.25" name="weekly_hours" value="<?=e(isset($edit['weekly_minutes'])?$edit['weekly_minutes']/60:40)?>"></div><div><label>Durchgang</label><select name="cohort_id"><option value="">–</option><?php foreach($co as $x):?><option value="<?=$x['id']?>" <?=((string)($edit['cohort_id']??'')===(string)$x['id'])?'selected':''?>><?=e($x['name'].($x['active']?'':' (inaktiv)'))?></option><?php endforeach;?></select></div><div class="supervisor-selection"><label>Betreuende Personen</label><div class="multi-check-list"><?php foreach($sup as $x):if($edit&&(int)$edit['id']===(int)$x['id'])continue;?><label class="multi-check-option"><input type="checkbox" name="supervisor_ids[]" value="<?=$x['id']?>" <?=in_array((int)$x['id'],$editSupervisorIds,true)?'checked':''?>><span><?=e($x['first_name'].' '.$x['last_name'])?></span></label><?php endforeach;?></div><small class="muted">Mehrere Personen können gleichzeitig ausgewählt werden.</small></div></div><label class="check-row"><input type="checkbox" name="active" value="1" <?=!$edit||$edit['active']?'checked':''?>> Account aktiv</label><button class="btn red"><?=$edit?'Änderungen speichern':'Account anlegen'?></button></form></div><?php render_footer();exit;
}
if($r==='admin-recurring-copy'){
 require_role('admin');
 $cohorts=$pdo->query("SELECT id,name,start_date,end_date,active FROM cohorts ORDER BY active DESC,start_date DESC,name")->fetchAll();
 $copyPeople=$pdo->query("SELECT DISTINCT u.id,u.first_name,u.last_name,u.active,c.name cohort_name,c.start_date,c.end_date,(SELECT COUNT(DISTINCT pa.recurrence_series_id) FROM planned_activities pa WHERE pa.participant_id=u.id AND pa.recurrence_series_id IS NOT NULL) series_count,(SELECT COUNT(*) FROM planned_activities pp WHERE pp.participant_id=u.id AND pp.activity_type='pool' AND pp.pool_completed_at IS NULL) pool_count FROM users u LEFT JOIN cohorts c ON c.id=u.cohort_id WHERE EXISTS(SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=u.id AND r.role_key='participant') OR EXISTS(SELECT 1 FROM planned_activities pa WHERE pa.participant_id=u.id AND (pa.recurrence_series_id IS NOT NULL OR (pa.activity_type='pool' AND pa.pool_completed_at IS NULL))) ORDER BY u.active DESC,u.last_name,u.first_name")->fetchAll();
 $sourceId=max(0,(int)($_REQUEST['source_cohort_id']??0));
 $targetId=max(0,(int)($_REQUEST['target_cohort_id']??0));
 $source=null;$target=null;$sourcePeople=[];$targetPeople=[];
 if($sourceId){$q=$pdo->prepare('SELECT * FROM cohorts WHERE id=?');$q->execute([$sourceId]);$source=$q->fetch();}
 if($targetId){$q=$pdo->prepare('SELECT * FROM cohorts WHERE id=?');$q->execute([$targetId]);$target=$q->fetch();}
  if($source&&$target){
   $q=$pdo->prepare("SELECT u.id,u.first_name,u.last_name,COUNT(DISTINCT pa.recurrence_series_id) series_count,COUNT(pa.id) occurrence_count FROM users u LEFT JOIN planned_activities pa ON pa.participant_id=u.id AND pa.recurrence_series_id IS NOT NULL WHERE u.cohort_id=? AND (EXISTS(SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=u.id AND r.role_key='participant') OR pa.id IS NOT NULL) GROUP BY u.id,u.first_name,u.last_name ORDER BY u.last_name,u.first_name");$q->execute([$sourceId]);$sourcePeople=$q->fetchAll();
   $q=$pdo->prepare("SELECT DISTINCT u.id,u.first_name,u.last_name FROM users u WHERE u.cohort_id=? AND u.active=1 AND EXISTS(SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=u.id AND r.role_key='participant') ORDER BY u.last_name,u.first_name");$q->execute([$targetId]);$targetPeople=$q->fetchAll();
  }
  if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='copy_participant_series'){
   check_csrf();$sourceParticipantId=(int)($_POST['source_participant_id']??0);$targetParticipantId=(int)($_POST['target_participant_id']??0);
   try{
    if($sourceParticipantId<=0||$targetParticipantId<=0)throw new RuntimeException('Bitte Quell- und Zielperson auswählen.');
    if($sourceParticipantId===$targetParticipantId)throw new RuntimeException('Quell- und Zielperson müssen unterschiedlich sein.');
    $personStmt=$pdo->prepare('SELECT u.id,u.first_name,u.last_name,u.active,c.start_date,c.end_date FROM users u LEFT JOIN cohorts c ON c.id=u.cohort_id WHERE u.id=?');
    $personStmt->execute([$sourceParticipantId]);$sourcePerson=$personStmt->fetch();$personStmt->execute([$targetParticipantId]);$targetPerson=$personStmt->fetch();
    if(!$sourcePerson||!$targetPerson)throw new RuntimeException('Eine ausgewählte Person wurde nicht gefunden.');
    if(!(int)$targetPerson['active'])throw new RuntimeException('Die Zielperson ist nicht aktiv.');
    $seriesStmt=$pdo->prepare('SELECT pa.* FROM planned_activities pa JOIN (SELECT recurrence_series_id,MIN(id) representative_id FROM planned_activities WHERE participant_id=? AND recurrence_series_id IS NOT NULL GROUP BY recurrence_series_id) x ON x.representative_id=pa.id ORDER BY pa.planned_date,pa.title');$seriesStmt->execute([$sourceParticipantId]);$sourceSeries=$seriesStmt->fetchAll();
    $poolStmt=$pdo->prepare('SELECT * FROM planned_activities WHERE participant_id=? AND activity_type="pool" AND pool_completed_at IS NULL ORDER BY created_at,id');$poolStmt->execute([$sourceParticipantId]);$sourcePool=$poolStmt->fetchAll();
    if(!$sourceSeries&&!$sourcePool)throw new RuntimeException('Für die Quellperson wurden keine wiederkehrenden Tätigkeitsserien oder aktiven Pooleinträge gefunden.');
    if($sourceSeries&&(empty($targetPerson['start_date'])||empty($targetPerson['end_date'])))throw new RuntimeException('Beim Durchgang der Zielperson müssen Beginn und Ende hinterlegt sein, um wiederkehrende Serien zu kopieren.');
    $targetStart=$sourceSeries?new DateTimeImmutable($targetPerson['start_date']):null;$targetEnd=$sourceSeries?new DateTimeImmutable($targetPerson['end_date']):null;$createdSeries=0;$createdOccurrences=0;$skippedSeries=0;$createdPool=0;$skippedPool=0;$pdo->beginTransaction();
    $dupe=$pdo->prepare('SELECT COUNT(*) FROM planned_activities WHERE participant_id=? AND recurrence_series_id IS NOT NULL AND title=? AND (category_id <=> ?) AND WEEKDAY(planned_date)=? AND planned_date BETWEEN ? AND ?');
    $insert=$pdo->prepare('INSERT INTO planned_activities(participant_id,planned_date,activity_type,keep_in_pool,title,description,category_id,estimated_effort,recurrence_series_id,created_by,updated_by,created_at,updated_at) VALUES(?,?,"planned",1,?,?,?,?,?,?,?,NOW(),NOW())');
    foreach($sourceSeries as $series){$weekday=(int)(new DateTimeImmutable($series['planned_date']))->format('N');$dupe->execute([$targetParticipantId,$series['title'],$series['category_id']!==null?(int)$series['category_id']:null,$weekday-1,$targetStart->format('Y-m-d'),$targetEnd->format('Y-m-d')]);if((int)$dupe->fetchColumn()>0){$skippedSeries++;continue;}
     $first=$targetStart->modify('+'.(($weekday-(int)$targetStart->format('N')+7)%7).' days');$newSeries=bin2hex(random_bytes(16));$seriesOccurrences=0;
     for($run=$first;$run<=$targetEnd;$run=$run->modify('+7 days')){$insert->execute([$targetParticipantId,$run->format('Y-m-d'),$series['title'],$series['description'],$series['category_id'],$series['estimated_effort']??null,$newSeries,user()['id'],user()['id']]);$seriesOccurrences++;$createdOccurrences++;}
     if($seriesOccurrences)$createdSeries++;
    }
    $poolDupe=$pdo->prepare('SELECT COUNT(*) FROM planned_activities WHERE participant_id=? AND activity_type="pool" AND pool_completed_at IS NULL AND title=? AND (category_id <=> ?)');
    $poolInsert=$pdo->prepare('INSERT INTO planned_activities(participant_id,planned_date,activity_type,keep_in_pool,pool_completed_at,title,description,category_id,estimated_effort,recurrence_series_id,created_by,updated_by,created_at,updated_at) VALUES(?,NULL,"pool",?,NULL,?,?,?,?,NULL,?,?,NOW(),NOW())');
    foreach($sourcePool as $poolTask){$poolDupe->execute([$targetParticipantId,$poolTask['title'],$poolTask['category_id']!==null?(int)$poolTask['category_id']:null]);if((int)$poolDupe->fetchColumn()>0){$skippedPool++;continue;}$poolInsert->execute([$targetParticipantId,(int)$poolTask['keep_in_pool'],$poolTask['title'],$poolTask['description'],$poolTask['category_id'],$poolTask['estimated_effort']??null,user()['id'],user()['id']]);$createdPool++;}
    $pdo->commit();audit($pdo,'activity_course_person_copy','user',$targetParticipantId,'Quelle '.$sourceParticipantId.' · Serien '.$createdSeries.' · Termine '.$createdOccurrences.' · Pool '.$createdPool.' · übersprungen Serien '.$skippedSeries.' / Pool '.$skippedPool);
    $message=$createdSeries.' wiederkehrende '.($createdSeries===1?'Serie wurde':'Serien wurden').' mit '.$createdOccurrences.' Terminen und '.$createdPool.' '.($createdPool===1?'Pooleintrag wurde':'Pooleinträge wurden').' auf '.$targetPerson['first_name'].' '.$targetPerson['last_name'].' kopiert.';if($skippedSeries||$skippedPool)$message.=' Bereits vorhanden und übersprungen: '.$skippedSeries.' Serien, '.$skippedPool.' Pooleinträge.';flash('success',$message);
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());}
   header('Location:?r=admin-recurring-copy');exit;
  }
  if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='copy'){
  if($isReadOnly){app_error_page(403,'Änderung nicht möglich','Dieser Bereich steht für dein Benutzerkonto nur lesend zur Verfügung. Deine Daten wurden nicht verändert.','Zur Übersicht','?r=dashboard','Zurück','javascript:history.back()','NUR_LESEND');}
  check_csrf();
  try{
   if(!$source||!$target)throw new RuntimeException('Bitte Quell- und Zieldurchgang auswählen.');
   if($sourceId===$targetId)throw new RuntimeException('Quell- und Zieldurchgang müssen unterschiedlich sein.');
   if(empty($target['start_date'])||empty($target['end_date']))throw new RuntimeException('Beim Zieldurchgang müssen Beginn und Ende gepflegt sein.');
   $mapping=$_POST['participant_map']??[];
   $createdSeries=0;$createdOccurrences=0;$skippedSeries=0;$unmapped=0;
   $pdo->beginTransaction();
   foreach($sourcePeople as $sourcePerson){
    $sourceParticipantId=(int)$sourcePerson['id'];
    $targetParticipantId=(int)($mapping[$sourceParticipantId]??0);
    if($targetParticipantId<=0){if((int)$sourcePerson['series_count']>0)$unmapped+=(int)$sourcePerson['series_count'];continue;}
    $valid=$pdo->prepare("SELECT COUNT(*) FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id WHERE u.id=? AND u.cohort_id=? AND r.role_key='participant'");$valid->execute([$targetParticipantId,$targetId]);
    if(!(int)$valid->fetchColumn())throw new RuntimeException('Eine gewählte Zielperson gehört nicht zum Zieldurchgang.');
    $seriesQ=$pdo->prepare("SELECT pa.* FROM planned_activities pa JOIN (SELECT recurrence_series_id,MIN(id) representative_id FROM planned_activities WHERE participant_id=? AND recurrence_series_id IS NOT NULL GROUP BY recurrence_series_id) x ON x.representative_id=pa.id ORDER BY pa.planned_date,pa.title");
    $seriesQ->execute([$sourceParticipantId]);
    foreach($seriesQ->fetchAll() as $series){
     $weekday=(int)(new DateTimeImmutable($series['planned_date']))->format('N');
     $dupe=$pdo->prepare("SELECT COUNT(*) FROM planned_activities WHERE participant_id=? AND recurrence_series_id IS NOT NULL AND title=? AND (category_id <=> ?) AND WEEKDAY(planned_date)=? AND planned_date BETWEEN ? AND ?");
     $dupe->execute([$targetParticipantId,$series['title'],$series['category_id']!==null?(int)$series['category_id']:null,$weekday-1,$target['start_date'],$target['end_date']]);
     if((int)$dupe->fetchColumn()>0){$skippedSeries++;continue;}
     $start=new DateTimeImmutable($target['start_date']);$end=new DateTimeImmutable($target['end_date']);
     $offset=($weekday-(int)$start->format('N')+7)%7;$date=$start->modify('+'.$offset.' days');
     $newSeries=bin2hex(random_bytes(16));$seriesInserted=0;
     $insert=$pdo->prepare('INSERT INTO planned_activities(participant_id,planned_date,title,description,category_id,estimated_effort,recurrence_series_id,created_by,updated_by,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,NOW(),NOW())');
     while($date<=$end){
      $insert->execute([$targetParticipantId,$date->format('Y-m-d'),$series['title'],$series['description'],$series['category_id'],$series['estimated_effort']??null,$newSeries,user()['id'],user()['id']]);
      $createdOccurrences++;$seriesInserted++;$date=$date->modify('+7 days');
     }
     if($seriesInserted>0)$createdSeries++;
    }
   }
   audit($pdo,'recurring_activities_copied','cohort',$targetId,'Quelle '.$sourceId.', Serien '.$createdSeries.', Termine '.$createdOccurrences.', übersprungen '.$skippedSeries);
   $pdo->commit();
   $message=$createdSeries.' wiederkehrende '.($createdSeries===1?'Tätigkeitsserie wurde':'Tätigkeitsserien wurden').' mit '.$createdOccurrences.' Terminen kopiert.';
   if($skippedSeries)$message.=' '.$skippedSeries.' bereits vorhandene '.($skippedSeries===1?'Serie wurde':'Serien wurden').' übersprungen.';
   if($unmapped)$message.=' '.$unmapped.' '.($unmapped===1?'Serie blieb':'Serien blieben').' ohne Zuordnung unberücksichtigt.';
   flash('success',$message);
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());}
  header('Location:?r=admin-recurring-copy&source_cohort_id='.$sourceId.'&target_cohort_id='.$targetId);exit;
 }
 render_header('Wiederkehrende Tätigkeiten kopieren');?>
  <section class="staff-page recurring-copy-page">
   <header class="page-hero"><div><p class="eyebrow">Verwaltung</p><h1>Wiederkehrende Tätigkeiten kopieren</h1><p>Übertrage vollständige Tätigkeitsserien aus einem bisherigen Durchgang in einen neuen Durchgang. Die Termine werden anhand des bisherigen Wochentags für den neuen Zeitraum erzeugt.</p></div></header>
   <form method="post" class="card participant-series-copy"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="copy_participant_series"><div class="week-head"><div><p class="eyebrow">Person → Person</p><h2>Kompletten Tätigkeitsdurchgang kopieren</h2><p class="muted">Alle wiederkehrenden Serien und aktiven Pooleinträge einer Person gesammelt übertragen.</p></div><span class="badge">Empfohlen</span></div><div class="form-grid"><div><label>Quellperson</label><select name="source_participant_id" required><option value="">Bitte auswählen</option><?php foreach($copyPeople as $person):?><option value="<?=$person['id']?>"><?=e($person['last_name'].', '.$person['first_name'].($person['cohort_name']?' · '.$person['cohort_name']:' ohne Durchgang').' · '.(int)$person['series_count'].' Serien · '.(int)$person['pool_count'].' Pool')?></option><?php endforeach;?></select></div><div><label>Zielperson</label><select name="target_participant_id" required><option value="">Bitte auswählen</option><?php foreach($copyPeople as $person):if(!(int)$person['active'])continue;?><option value="<?=$person['id']?>"><?=e($person['last_name'].', '.$person['first_name'].($person['cohort_name']?' · '.$person['cohort_name']:' ohne Durchgang'))?></option><?php endforeach;?></select></div></div><div class="participant-copy-note"><span aria-hidden="true">↻</span><p>Die Zielperson erhält neue, unabhängige Serien über ihren eigenen Durchgangszeitraum sowie alle aktiven Pool-Aufgaben. Bereits vorhandene gleichartige Einträge werden nicht dupliziert.</p></div><button class="btn red" data-confirm="Alle wiederkehrenden Tätigkeitsserien und aktiven Pooleinträge der Quellperson auf die ausgewählte Zielperson kopieren?">Kompletten Durchgang kopieren</button></form>
   <details class="batch-copy-details"><summary>Mehrere Personen zwischen zwei Durchgängen zuordnen</summary>
   <form method="get" class="card"><input type="hidden" name="r" value="admin-recurring-copy"><h2>Durchgänge auswählen</h2><div class="form-grid"><div><label>Quelldurchgang</label><select name="source_cohort_id" required><option value="">Bitte auswählen</option><?php foreach($cohorts as $c):?><option value="<?=$c['id']?>" <?=$sourceId===(int)$c['id']?'selected':''?>><?=e($c['name'])?></option><?php endforeach;?></select></div><div><label>Zieldurchgang</label><select name="target_cohort_id" required><option value="">Bitte auswählen</option><?php foreach($cohorts as $c):?><option value="<?=$c['id']?>" <?=$targetId===(int)$c['id']?'selected':''?>><?=e($c['name'])?></option><?php endforeach;?></select></div></div><button class="btn dark">Zuordnung vorbereiten</button></form>
  <?php if($source&&$target):?>
   <?php if($sourceId===$targetId):?><div class="alert error">Quell- und Zieldurchgang müssen unterschiedlich sein.</div>
   <?php elseif(!$target['start_date']||!$target['end_date']):?><div class="alert error">Beim Zieldurchgang müssen zunächst Beginn und Ende hinterlegt werden.</div>
    <?php elseif(!$sourcePeople):?><div class="card empty-state"><h2>Keine wiederkehrenden Tätigkeiten gefunden</h2><p>Im Quelldurchgang wurden weder teilnehmende Personen noch zugeordnete wiederkehrende Tätigkeiten gefunden. Prüfe bitte die Durchgangszuordnung der Quellperson.</p></div>
    <?php elseif(!$targetPeople):?><div class="card empty-state"><h2>Keine Zielpersonen gefunden</h2><p>Im Zieldurchgang ist keine aktive teilnehmende Person vorhanden.</p></div>
   <?php else:?>
   <form method="post" class="card"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="copy"><input type="hidden" name="source_cohort_id" value="<?=$sourceId?>"><input type="hidden" name="target_cohort_id" value="<?=$targetId?>">
    <div class="week-head"><div><h2>Zuordnung festlegen</h2><p class="muted"><?=e($source['name'])?> → <?=e($target['name'])?> (<?=e(date_de($target['start_date']))?> bis <?=e(date_de($target['end_date']))?>)</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>Person im Quelldurchgang</th><th>Wiederkehrende Serien</th><th>Zielperson im neuen Durchgang</th></tr></thead><tbody><?php foreach($sourcePeople as $sp):?><tr><td><b><?=e($sp['first_name'].' '.$sp['last_name'])?></b></td><td><?=(int)$sp['series_count']?> Serien · <?=(int)$sp['occurrence_count']?> Termine</td><td><select name="participant_map[<?=$sp['id']?>]" <?=(int)$sp['series_count']>0?'':'disabled'?><option value="">Nicht kopieren</option><?php foreach($targetPeople as $tp):?><option value="<?=$tp['id']?>"><?=e($tp['first_name'].' '.$tp['last_name'])?></option><?php endforeach;?></select></td></tr><?php endforeach;?></tbody></table></div>
    <div class="info-card"><span class="info-icon">↻</span><div><h3>Was wird übernommen?</h3><p>Titel, Beschreibung, Kategorie, geschätzter Zeitaufwand und Wochentag bleiben erhalten. Für jede Serie werden neue Termine vom Beginn bis zum Ende des Zieldurchgangs erzeugt. Bereits vorhandene gleichartige Serien werden nicht doppelt angelegt.</p></div></div>
    <button class="btn red" data-confirm="Wiederkehrende Tätigkeiten jetzt in den Zieldurchgang kopieren?">Wiederkehrende Tätigkeiten kopieren</button>
   </form>
    <?php endif;?>
   <?php endif;?></details>
 </section><?php render_footer();exit;
}
if($r==='admin-cohorts'){
 require_role('admin');
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if($isReadOnly){app_error_page(403,'Änderung nicht möglich','Dieser Bereich steht für dein Benutzerkonto nur lesend zur Verfügung. Deine Daten wurden nicht verändert.','Zur Übersicht','?r=dashboard','Zurück','javascript:history.back()','NUR_LESEND');}
  check_csrf();$action=$_POST['action']??'create';
  try{
   $name=trim($_POST['name']??'');if($name==='')throw new RuntimeException('Bitte eine Bezeichnung angeben.');
   if(!empty($_POST['start_date'])&&!empty($_POST['end_date'])&&$_POST['end_date']<$_POST['start_date'])throw new RuntimeException('Das Enddatum darf nicht vor dem Beginn liegen.');
   if($action==='update'){$id=(int)$_POST['cohort_id'];$pdo->prepare('UPDATE cohorts SET name=?,start_date=?,end_date=?,active=? WHERE id=?')->execute([$name,$_POST['start_date']?:null,$_POST['end_date']?:null,isset($_POST['active'])?1:0,$id]);audit($pdo,'cohort_updated','cohort',$id);flash('success','Durchgang gespeichert.');}
   else{$pdo->prepare('INSERT INTO cohorts(name,start_date,end_date,active,created_at) VALUES(?,?,?,?,NOW())')->execute([$name,$_POST['start_date']?:null,$_POST['end_date']?:null,isset($_POST['active'])?1:0]);$id=(int)$pdo->lastInsertId();audit($pdo,'cohort_created','cohort',$id);flash('success','Durchgang angelegt.');}
  }catch(Throwable $e){flash('error',$e->getMessage());}
  header('Location:?r=admin-cohorts'.(($action==='update'&&!empty($_POST['cohort_id']))?'&edit='.(int)$_POST['cohort_id']:''));exit;
 }
 $rows=$pdo->query('SELECT c.*,(SELECT COUNT(*) FROM users u WHERE u.cohort_id=c.id) user_count FROM cohorts c ORDER BY active DESC,start_date DESC,name')->fetchAll();$edit=null;if(isset($_GET['edit'])){$q=$pdo->prepare('SELECT * FROM cohorts WHERE id=?');$q->execute([(int)$_GET['edit']]);$edit=$q->fetch();}
 render_header('Durchgänge');?><div class="week-head"><h1>Durchgänge</h1><?php if($edit):?><a class="btn light" href="?r=admin-cohorts">Bearbeitung abbrechen</a><?php endif;?></div><div class="grid cards"><?php foreach($rows as $x):?><div class="card"><h3><?=e($x['name'])?></h3><p><?=e(date_de($x['start_date']))?><?=($x['start_date']||$x['end_date'])?' – ':''?><?=e(date_de($x['end_date']))?></p><p><span class="badge"><?=$x['active']?'Aktiv':'Inaktiv'?></span> · <?=e($x['user_count'])?> Benutzer</p><a class="btn light" href="?r=admin-cohorts&edit=<?=$x['id']?>">Bearbeiten</a></div><?php endforeach;?></div><form method="post" class="card"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="<?=$edit?'update':'create'?>"><?php if($edit):?><input type="hidden" name="cohort_id" value="<?=$edit['id']?>"><?php endif;?><h2><?=$edit?'Durchgang bearbeiten':'Durchgang anlegen'?></h2><div class="form-grid"><div><label>Bezeichnung</label><input name="name" placeholder="z. B. 2026/2027" value="<?=e($edit['name']??'')?>" required></div><div><label>Beginn</label><input type="date" name="start_date" value="<?=e($edit['start_date']??'')?>"></div><div><label>Ende</label><input type="date" name="end_date" value="<?=e($edit['end_date']??'')?>"></div></div><label class="check-row"><input type="checkbox" name="active" value="1" <?=!$edit||$edit['active']?'checked':''?>> Durchgang aktiv</label><button class="btn red"><?=$edit?'Änderungen speichern':'Anlegen'?></button></form><?php render_footer();exit;
}
if($r==='admin-categories'){
 require_role('admin');
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if($isReadOnly){app_error_page(403,'Änderung nicht möglich','Dieser Bereich steht für dein Benutzerkonto nur lesend zur Verfügung. Deine Daten wurden nicht verändert.','Zur Übersicht','?r=dashboard','Zurück','javascript:history.back()','NUR_LESEND');}
  check_csrf();$action=$_POST['action']??'create';
  try{
   $name=trim($_POST['name']??'');if($name==='')throw new RuntimeException('Bitte einen Kategorienamen angeben.');
   $color=preg_match('/^#[0-9a-fA-F]{6}$/',$_POST['color']??'')?$_POST['color']:'#002d55';
   if($action==='update'){$id=(int)$_POST['category_id'];$pdo->prepare('UPDATE categories SET name=?,description=?,color=?,active=?,sort_order=? WHERE id=?')->execute([$name,trim($_POST['description']??''),$color,isset($_POST['active'])?1:0,(int)$_POST['sort_order'],$id]);audit($pdo,'category_updated','category',$id);flash('success','Kategorie gespeichert.');}
   else{$pdo->prepare('INSERT INTO categories(name,description,color,active,sort_order,created_at) VALUES(?,?,?,?,?,NOW())')->execute([$name,trim($_POST['description']??''),$color,isset($_POST['active'])?1:0,(int)$_POST['sort_order']]);$id=(int)$pdo->lastInsertId();audit($pdo,'category_created','category',$id);flash('success','Kategorie angelegt.');}
  }catch(Throwable $e){flash('error',$e->getMessage());}
  header('Location:?r=admin-categories'.(($action==='update'&&!empty($_POST['category_id']))?'&edit='.(int)$_POST['category_id']:''));exit;
 }
 $rows=$pdo->query('SELECT c.*,(SELECT COUNT(*) FROM work_entries e WHERE e.category_id=c.id) usage_count FROM categories c ORDER BY active DESC,sort_order,name')->fetchAll();$edit=null;if(isset($_GET['edit'])){$q=$pdo->prepare('SELECT * FROM categories WHERE id=?');$q->execute([(int)$_GET['edit']]);$edit=$q->fetch();}
 render_header('Kategorien');?><div class="week-head"><h1>Kategorien</h1><?php if($edit):?><a class="btn light" href="?r=admin-categories">Bearbeitung abbrechen</a><?php endif;?></div><div class="table-wrap"><table><tr><th>Name</th><th>Beschreibung</th><th>Farbe</th><th>Sortierung</th><th>Status</th><th>Verwendung</th><th></th></tr><?php foreach($rows as $x):?><tr><td><?=e($x['name'])?></td><td><?=e($x['description'])?></td><td><span class="color-dot" style="background:<?=e($x['color'])?>"></span><?=e($x['color'])?></td><td><?=$x['sort_order']?></td><td><span class="badge"><?=$x['active']?'Aktiv':'Inaktiv'?></span></td><td><?=$x['usage_count']?> Einträge</td><td><a class="btn light" href="?r=admin-categories&edit=<?=$x['id']?>">Bearbeiten</a></td></tr><?php endforeach;?></table></div><form method="post" class="card"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="<?=$edit?'update':'create'?>"><?php if($edit):?><input type="hidden" name="category_id" value="<?=$edit['id']?>"><?php endif;?><h2><?=$edit?'Kategorie bearbeiten':'Kategorie anlegen'?></h2><div class="form-grid"><div><label>Name</label><input name="name" value="<?=e($edit['name']??'')?>" required></div><div><label>Farbe</label><input type="color" name="color" value="<?=e($edit['color']??'#002d55')?>"></div><div><label>Sortierung</label><input type="number" name="sort_order" value="<?=e($edit['sort_order']??100)?>"></div></div><div class="form-group"><label>Beschreibung</label><textarea name="description"><?=e($edit['description']??'')?></textarea></div><label class="check-row"><input type="checkbox" name="active" value="1" <?=!$edit||$edit['active']?'checked':''?>> Kategorie aktiv</label><button class="btn red"><?=$edit?'Änderungen speichern':'Anlegen'?></button></form><?php render_footer();exit;
}
if($r==='admin-settings'){
 require_role('admin');
 $eventKeys=['activity_request'=>'Neue Tätigkeitsanfrage','weekly_reminder'=>'Persönliche Wochenbericht-Erinnerung','activation'=>'Einladung neuer Benutzer','password_reset'=>'Passwort zurücksetzen','submission'=>'Einreichung an betreuende Personen','revision'=>'Rückgabe zur Überarbeitung','approval'=>'Bestätigung des Nachweises','comment'=>'Neue sichtbare Rückmeldung'];
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if($isReadOnly){app_error_page(403,'Änderung nicht möglich','Dieser Bereich steht für dein Benutzerkonto nur lesend zur Verfügung. Deine Daten wurden nicht verändert.','Zur Übersicht','?r=dashboard','Zurück','javascript:history.back()','NUR_LESEND');}
  check_csrf();$action=$_POST['action']??'save';
  $cfg=require __DIR__.'/../config/config.php';
  if($action==='save'){
   $pdo->prepare('REPLACE INTO settings(setting_key,setting_value) VALUES("organization_name",?)')->execute([trim($_POST['organization_name']??'')]);
   $pdo->prepare('REPLACE INTO settings(setting_key,setting_value) VALUES("mail_enabled",?)')->execute([isset($_POST['mail_enabled'])?'1':'0']);
   foreach($eventKeys as $key=>$label)$pdo->prepare('REPLACE INTO settings(setting_key,setting_value) VALUES(?,?)')->execute(['mail_event_'.$key,isset($_POST['mail_event_'.$key])?'1':'0']);
   foreach(['host','port','username','encryption','from_email','from_name'] as $k)$cfg['mail'][$k]=trim((string)($_POST['mail_'.$k]??''));
   if(trim((string)($_POST['mail_password']??''))!=='')$cfg['mail']['password']=(string)$_POST['mail_password'];
   $cfg['mail']['port']=(int)($cfg['mail']['port']?:587);
   $cfgFile=__DIR__.'/../config/config.php';
   $written=@file_put_contents($cfgFile,'<?php return '.var_export($cfg,true).';',LOCK_EX);
   if($written===false){flash('error','Die SMTP-Konfiguration konnte nicht gespeichert werden. Bitte Schreibrechte für config/config.php prüfen.');}
   else{audit($pdo,'mail_settings_updated','settings');flash('success','E-Mail- und SMTP-Einstellungen gespeichert.');}
  }elseif($action==='test'){
   $testTo=trim($_POST['test_email']??user()['email']??'');
   $ok=send_app_mail($pdo,$testTo,'Testmail · DRK Arbeitsnachweis',mail_template($pdo,'SMTP-Test erfolgreich','Diese Nachricht wurde über die im Arbeitsnachweis hinterlegte SMTP-Konfiguration versendet.',app_url()),'test');
   flash($ok?'success':'error',$ok?'Test-E-Mail wurde an '.$testTo.' versendet.':'Der Testversand ist fehlgeschlagen. Details stehen im Versandprotokoll.');
  }
  header('Location:?r=admin-settings');exit;
 }
 $cfg=require __DIR__.'/../config/config.php';
 try{$mailLogs=$pdo->query('SELECT * FROM mail_log ORDER BY created_at DESC LIMIT 20')->fetchAll();}catch(Throwable $e){$mailLogs=[];}
 render_header('Einstellungen');?><section class="staff-page"><header class="page-hero"><div><p class="eyebrow">Administration</p><h1>E-Mail-Versand</h1><p>SMTP-Verbindung, Absender und automatische Benachrichtigungen zentral verwalten.</p></div></header>
 <form method="post" class="card"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="save">
  <h2>Organisation und Absender</h2><div class="form-grid"><div><label>Organisationsname</label><input name="organization_name" value="<?=e(setting($pdo,'organization_name','DRK Musterverband'))?>" required></div><div><label>Absendername</label><input name="mail_from_name" value="<?=e($cfg['mail']['from_name']??'DRK Arbeitsnachweis')?>" required></div><div><label>Absender-E-Mail</label><input type="email" name="mail_from_email" value="<?=e($cfg['mail']['from_email']??'')?>" required></div></div>
  <h2>SMTP-Zugang</h2><div class="form-grid"><div><label>SMTP-Server</label><input name="mail_host" value="<?=e($cfg['mail']['host']??'')?>" placeholder="smtp.example.de" required></div><div><label>Port</label><input type="number" name="mail_port" value="<?=e($cfg['mail']['port']??587)?>" min="1" max="65535" required></div><div><label>Verschlüsselung</label><select name="mail_encryption"><option value="tls" <?=($cfg['mail']['encryption']??'tls')==='tls'?'selected':''?>>STARTTLS / TLS</option><option value="ssl" <?=($cfg['mail']['encryption']??'')==='ssl'?'selected':''?>>SSL/TLS direkt</option><option value="none" <?=($cfg['mail']['encryption']??'')==='none'?'selected':''?>>Keine</option></select></div><div><label>Benutzername</label><input name="mail_username" value="<?=e($cfg['mail']['username']??'')?>" autocomplete="off"></div><div><label>Neues SMTP-Passwort</label><input type="password" name="mail_password" autocomplete="new-password" placeholder="Leer lassen zum Beibehalten"><small class="muted">Das vorhandene Passwort wird nicht angezeigt.</small></div></div>
  <h2>Automatische Benachrichtigungen</h2><label class="check-row"><input type="checkbox" name="mail_enabled" value="1" <?=setting($pdo,'mail_enabled','0')==='1'?'checked':''?>> E-Mail-Versand insgesamt aktivieren</label><div class="multi-check-list"><?php foreach($eventKeys as $key=>$label):?><label class="multi-check-option"><input type="checkbox" name="mail_event_<?=$key?>" value="1" <?=setting($pdo,'mail_event_'.$key,'1')==='1'?'checked':''?>><span><?=e($label)?></span></label><?php endforeach;?></div><button class="btn red">Einstellungen speichern</button>
 </form>
 <form method="post" class="card"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="test"><h2>SMTP-Verbindung testen</h2><div class="form-grid"><div><label>Empfänger der Testmail</label><input type="email" name="test_email" value="<?=e(user()['email']??'')?>" required></div></div><p class="muted">Der Test verwendet die bereits gespeicherten SMTP-Daten.</p><button class="btn dark">Test-E-Mail senden</button></form>
 <section class="card"><h2>Letzte Versandversuche</h2><?php if(!$mailLogs):?><p class="muted">Noch keine Versandversuche protokolliert.</p><?php else:?><div class="table-wrap"><table><tr><th>Zeit</th><th>Empfänger</th><th>Betreff</th><th>Prozess</th><th>Status</th><th>Hinweis</th></tr><?php foreach($mailLogs as $log):?><tr><td><?=e(date_de($log['created_at'],'d.m.Y H:i'))?></td><td><?=e($log['recipient'])?></td><td><?=e($log['subject'])?></td><td><?=e($log['event_key']?:'–')?></td><td><span class="badge <?=$log['status']==='sent'?'status-approved':'status-revision'?>"><?=$log['status']==='sent'?'Versendet':'Fehlgeschlagen'?></span></td><td><?=e($log['error_message']?:'–')?></td></tr><?php endforeach;?></table></div><?php endif;?></section></section><?php render_footer();exit;
}
if ($r === 'audit') {
 require_role('admin');
 $rows = $pdo->query('SELECT a.*,u.first_name,u.last_name FROM audit_log a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.created_at DESC,a.id DESC LIMIT 500')->fetchAll();
 render_header('Audit-Protokoll');
 require __DIR__.'/../app/audit-view.php';
 render_footer();
 exit;
}
if($r==='profile'){
 if($_SERVER['REQUEST_METHOD']==='POST'){
  check_csrf();
  if(($_POST['action']??'password')==='reminder'){
   if(!role('participant')){app_error_page(403,'Nicht erlaubt','Diese Einstellung ist nur für Teilnehmende verfügbar.');}
   $day=(string)($_POST['reminder_weekday']??'');$time=(string)($_POST['reminder_time']??'');
   if(!preg_match('/^[1-7]$/D',$day)||!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$time)){
    flash('error','Bitte einen gültigen Wochentag und eine gültige Uhrzeit auswählen.');
   }else{
    try{
     $pdo->prepare('INSERT INTO report_reminder_preferences(user_id,enabled,weekday,reminder_time,updated_at) VALUES(?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),weekday=VALUES(weekday),reminder_time=VALUES(reminder_time),updated_at=NOW()')->execute([user()['id'],!empty($_POST['reminder_enabled'])?1:0,(int)$day,$time.':00']);
     flash('success','Deine Erinnerungseinstellungen wurden gespeichert.');
    }catch(Throwable $e){flash('error','Die Erinnerungseinstellungen konnten nicht gespeichert werden. Bitte informiere die Administration.');}
   }
   header('Location:?r=profile#notifications');exit;
  }
  if(($_POST['password']??'')!==($_POST['password2']??''))flash('error','Passwörter stimmen nicht überein.');
  elseif(strlen($_POST['password']??'')<10)flash('error','Das Passwort muss mindestens 10 Zeichen haben.');
  else{$pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($_POST['password'],PASSWORD_DEFAULT),user()['id']]);flash('success','Passwort geändert.');}
  header('Location:?r=profile');exit;
 }
 $reminder=['enabled'=>0,'weekday'=>5,'reminder_time'=>'12:00:00'];$reminderAvailable=true;
 if(role('participant')){try{$q=$pdo->prepare('SELECT enabled,weekday,reminder_time FROM report_reminder_preferences WHERE user_id=?');$q->execute([user()['id']]);$reminder=$q->fetch()?:$reminder;}catch(Throwable $e){$reminderAvailable=false;}}
 render_header('Mein Profil');?>
 <section class="dashboard-page profile-page">
 <header class="dashboard-hero"><h1>Mein Profil</h1><p>Persönliche Angaben und Kontoeinstellungen.</p></header>
 <div id="profile" class="card"><h2>Persönliche Angaben</h2><p><b><?=e(user()['first_name'].' '.user()['last_name'])?></b><br><?=e(user()['email'])?></p></div>
 <form method="post" class="card" id="password"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="password"><h2>Passwort ändern</h2><div class="form-grid"><div><label>Neues Passwort</label><input type="password" name="password" minlength="10" required></div><div><label>Wiederholen</label><input type="password" name="password2" minlength="10" required></div></div><button class="btn red">Ändern</button></form>
 <?php if(role('participant')):?>
 <form method="post" class="card" id="notifications">
 <input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="reminder">
 <h2>Erinnerung an deinen Wochenbericht</h2>
 <p class="muted">Eine E-Mail erinnert dich daran, den Bericht der aktuellen Woche verbindlich abzuschließen. Bereits abgeschlossene oder bestätigte Wochen werden nicht erinnert.</p>
 <?php if(!$reminderAvailable):?><div class="alert error">Die Datenbankerweiterung für Erinnerungen fehlt. Bitte informiere die Administration.</div><?php endif;?>
 <label class="remember-login-option"><input type="checkbox" name="reminder_enabled" value="1" <?=$reminder['enabled']?'checked':''?>><span><strong>Wöchentliche E-Mail-Erinnerung aktivieren</strong><small>Versand an <?=e(user()['email'])?>. Du kannst die Erinnerung jederzeit ausschalten.</small></span></label>
 <div class="form-grid">
 <div><label for="reminder-weekday">Wochentag</label><select id="reminder-weekday" name="reminder_weekday"><?php foreach([1=>'Montag',2=>'Dienstag',3=>'Mittwoch',4=>'Donnerstag',5=>'Freitag',6=>'Samstag',7=>'Sonntag'] as $key=>$label):?><option value="<?=$key?>" <?=(int)$reminder['weekday']===$key?'selected':''?>><?=$label?></option><?php endforeach;?></select></div>
 <div><label for="reminder-time">Uhrzeit</label><input id="reminder-time" type="time" name="reminder_time" value="<?=e(substr($reminder['reminder_time'],0,5))?>" required><small class="muted">Zeitzone: <?=e($config['timezone']??'Europe/Berlin')?>. Der Versand erfolgt beim nächsten Zeitplanlauf.</small></div>
 </div>
 <?php if(!mail_enabled($pdo,'weekly_reminder')):?><p class="muted">Der E-Mail-Versand für Erinnerungen ist zentral noch nicht aktiviert. Deine Auswahl wird trotzdem gespeichert.</p><?php endif;?>
 <button class="btn red" <?=$reminderAvailable?'':'disabled'?>>Erinnerung speichern</button>
 </form>
 <?php else:?><section class="card" id="notifications"><h2>Benachrichtigungseinstellungen</h2><p class="muted">Benachrichtigungen werden über die zentralen Einstellungen und die Zuordnung zur betreuenden Person gesteuert.</p></section><?php endif;?>
 </section><?php render_footer();exit;
}
app_error_page(404,'Seite nicht gefunden','Die aufgerufene Seite existiert nicht oder wurde verschoben.','Zur Übersicht','?r=dashboard','Zur Anmeldung','?r=login','SEITE_NICHT_GEFUNDEN');
