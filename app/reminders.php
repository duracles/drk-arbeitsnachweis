<?php
function migrate_report_reminders(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS report_reminder_preferences (
        user_id INT PRIMARY KEY, enabled TINYINT(1) NOT NULL DEFAULT 0,
        weekday TINYINT UNSIGNED NOT NULL DEFAULT 5, reminder_time TIME NOT NULL DEFAULT '12:00:00',
        updated_at DATETIME NOT NULL,
        FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS report_reminder_deliveries (
        user_id INT NOT NULL, week_start DATE NOT NULL, sent_at DATETIME NOT NULL,
        PRIMARY KEY(user_id,week_start),
        FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

// ISO-Wochentag (Montag=1), Uhrzeit in der Zeitzone der Anwendung.
function report_reminder_due(DateTimeImmutable $now, int $weekday, string $time): bool {
    $monday=$now->modify('monday this week')->setTime(0,0);
    $due=$monday->modify('+'.($weekday-1).' days')->setTime((int)substr($time,0,2),(int)substr($time,3,2));
    return $now >= $due;
}

function send_due_report_reminders(PDO $pdo): array {
    $result=['sent'=>0,'failed'=>0,'skipped'=>0];
    if(!mail_enabled($pdo,'weekly_reminder')) return $result;
    $cfg=require __DIR__.'/../config/config.php';
    $base=rtrim((string)($cfg['base_url']??''),'/');
    if(!filter_var($base,FILTER_VALIDATE_URL)||!in_array(parse_url($base,PHP_URL_SCHEME),['https','http'],true)) {
        throw new RuntimeException('Für Erinnerungen muss base_url auf die vollständige öffentliche URL gesetzt sein.');
    }
    // Verhindert parallele Versandläufe und doppelte Nachrichten.
    if((int)$pdo->query("SELECT GET_LOCK('drk_weekly_report_reminders',0)")->fetchColumn()!==1) return $result;
    try {
        $now=new DateTimeImmutable('now');
        $start=$now->modify('monday this week')->format('Y-m-d');
        $end=$now->modify('sunday this week')->format('Y-m-d');
        $q=$pdo->prepare("SELECT u.id,u.first_name,u.email,p.weekday,p.reminder_time,w.status
            FROM report_reminder_preferences p JOIN users u ON u.id=p.user_id
            LEFT JOIN cohorts c ON c.id=u.cohort_id
            LEFT JOIN weekly_reports w ON w.user_id=u.id AND w.iso_year=? AND w.calendar_week=?
            LEFT JOIN report_reminder_deliveries d ON d.user_id=u.id AND d.week_start=?
            WHERE p.enabled=1 AND u.active=1 AND u.activated_at IS NOT NULL AND d.user_id IS NULL
            AND EXISTS(SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=u.id AND r.role_key='participant')
            AND (c.start_date IS NULL OR c.start_date<=?) AND (c.end_date IS NULL OR c.end_date>=?)
            AND (w.status IS NULL OR w.status IN ('open','revision'))");
        $q->execute([(int)$now->format('o'),(int)$now->format('W'),$start,$end,$start]);
        foreach($q->fetchAll() as $person) {
            if(!report_reminder_due($now,(int)$person['weekday'],$person['reminder_time'])){$result['skipped']++;continue;}
            // Status und persönliche Aktivierung unmittelbar vor Versand erneut prüfen.
            $check=$pdo->prepare("SELECT p.enabled,p.weekday,p.reminder_time,u.active,(SELECT status FROM weekly_reports WHERE user_id=u.id AND iso_year=? AND calendar_week=?) status FROM users u JOIN report_reminder_preferences p ON p.user_id=u.id WHERE u.id=?");
            $check->execute([(int)$now->format('o'),(int)$now->format('W'),$person['id']]);$current=$check->fetch();
            if(!$current||!$current['enabled']||!$current['active']||!report_reminder_due($now,(int)$current['weekday'],$current['reminder_time'])||in_array($current['status'],['submitted','approved'],true)){$result['skipped']++;continue;}
            $text='Hallo '.$person['first_name'].",\n\nbitte denke daran, deinen Wochenbericht für KW ".$now->format('W/o').' ('.date_de($start).' – '.date_de($end).') abzuschließen. Prüfe deine Einträge und schließe die Woche verbindlich ab.';
            $link=$base.'/?r=week&year='.$now->format('o').'&week='.$now->format('W');
            if(send_app_mail($pdo,$person['email'],'Erinnerung: Wochenbericht KW '.$now->format('W/o').' abschließen',mail_template($pdo,'Dein Wochenbericht ist noch offen',$text,$link),'weekly_reminder')) {
                $pdo->prepare('INSERT INTO report_reminder_deliveries(user_id,week_start,sent_at) VALUES(?,?,NOW())')->execute([$person['id'],$start]);$result['sent']++;
            } else {$result['failed']++;}
        }
    } finally {$pdo->query("SELECT RELEASE_LOCK('drk_weekly_report_reminders')");}
    return $result;
}
