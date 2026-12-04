<?php
// Nur als geschützter serverseitiger CLI-Zeitplan aufrufen, nicht über HTTP.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/reminders.php';
try {
    if(empty($pdo))throw new RuntimeException('Konfiguration oder Datenbank nicht verfügbar.');
    migrate_report_reminders($pdo);
    $result=send_due_report_reminders($pdo);
    echo json_encode($result,JSON_UNESCAPED_UNICODE).PHP_EOL;
    exit($result['failed']>0?1:0);
} catch(Throwable $e){fwrite(STDERR,'Erinnerungsversand fehlgeschlagen: '.$e->getMessage().PHP_EOL);exit(1);}
