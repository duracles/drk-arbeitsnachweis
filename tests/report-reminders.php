<?php
require __DIR__.'/../app/reminders.php';
$cases=[
 ['2026-09-18 11:59:59',5,'12:00:00',false],
 ['2026-09-18 12:00:00',5,'12:00:00',true],
 ['2026-09-19 09:00:00',5,'12:00:00',true],
 ['2026-09-21 09:00:00',5,'12:00:00',false],
 ['2026-09-20 23:59:00',7,'23:59:00',true],
 ['2026-09-21 00:00:00',1,'00:00:00',true],
 ['2026-10-25 12:00:00',7,'12:00:00',true],
 ['2027-01-01 12:00:00',5,'12:00:00',true],
];
foreach($cases as [$when,$day,$time,$expected]){
 if(report_reminder_due(new DateTimeImmutable($when,new DateTimeZone('Europe/Berlin')),$day,$time)!==$expected){
  fwrite(STDERR,'Fehlgeschlagen: '.$when.PHP_EOL);exit(1);
 }
}
echo count($cases).' Zeitplanfälle erfolgreich.'.PHP_EOL;
