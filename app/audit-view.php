<?php
$actions = [
    'remember_login' => 'Mit gemerkter Anmeldung angemeldet',
    'public_activity_request_create' => 'Tätigkeitsanfrage eingereicht',
    'password_reset_requested' => 'Passwort-Reset angefordert',
    'password_reset_completed' => 'Passwort zurückgesetzt',
    'account_activated' => 'Konto aktiviert',
    'login' => 'Angemeldet',
    'logout' => 'Abgemeldet',
    'entry_updated' => 'Tätigkeit bearbeitet',
    'entry_created' => 'Tätigkeit erfasst',
    'entry_deleted' => 'Tätigkeit gelöscht',
    'pool_activity_complete' => 'Poolaufgabe abgeschlossen',
    'week_submitted' => 'Wochenbericht eingereicht',
    'week_approved' => 'Wochenbericht bestätigt',
    'week_revision' => 'Wochenbericht zur Überarbeitung zurückgegeben',
    'review_category_changed' => 'Kategorie in der Prüfung geändert',
    'review_comment' => 'Prüfanmerkung gespeichert',
    'activity_request_reject' => 'Tätigkeitsanfrage abgelehnt',
    'activity_request_accept' => 'Tätigkeitsanfrage angenommen',
    'planned_activity_move' => 'Aufgabe verschoben',
    'planned_activity_series_update' => 'Aufgabenserie bearbeitet',
    'pool_activity_update' => 'Poolaufgabe bearbeitet',
    'planned_activity_update' => 'Geplante Aufgabe bearbeitet',
    'planned_activity_series_create' => 'Aufgabenserie angelegt',
    'pool_activity_create' => 'Poolaufgabe angelegt',
    'planned_activity_create' => 'Aufgabe geplant',
    'pool_activity_copy_to_participant' => 'Poolaufgabe kopiert',
    'planned_activity_series_copy_to_participant' => 'Aufgabenserie kopiert',
    'planned_activity_series_delete' => 'Aufgabenserie gelöscht',
    'planned_activity_delete' => 'Aufgabe gelöscht',
    'user_created' => 'Benutzerkonto angelegt',
    'account_invitation_sent' => 'Einladung versendet',
    'account_invitation_created' => 'Einladung erstellt',
    'account_invitation_resent' => 'Einladung erneut versendet',
    'account_invitation_regenerated' => 'Einladungslink erneuert',
    'user_deleted' => 'Benutzerkonto gelöscht',
    'user_updated' => 'Benutzerkonto bearbeitet',
    'activity_course_person_copy' => 'Aufgaben einer Person kopiert',
    'recurring_activities_copied' => 'Wiederkehrende Aufgaben zwischen Durchgängen kopiert',
    'cohort_updated' => 'Durchgang bearbeitet',
    'cohort_created' => 'Durchgang angelegt',
    'category_updated' => 'Kategorie bearbeitet',
    'category_created' => 'Kategorie angelegt',
    'mail_settings_updated' => 'E-Mail-Einstellungen gespeichert',
];
$objects = [
    'user' => 'Benutzerkonto', 'weekly_report' => 'Wochenbericht',
    'work_entry' => 'Tätigkeit', 'planned_activity' => 'Aufgabe',
    'activity_request' => 'Tätigkeitsanfrage', 'cohort' => 'Durchgang',
    'category' => 'Kategorie', 'settings' => 'Einstellungen',
];
?>
<section class="staff-page audit-page">
 <header class="page-hero"><div><h1>Audit-Protokoll</h1><p>Die letzten 500 protokollierten Vorgänge, neueste zuerst.</p></div></header>
 <?php if (!$rows): ?>
 <div class="card empty-state"><h2>Noch keine Vorgänge protokolliert</h2></div>
 <?php else: ?>
 <div class="table-wrap">
  <table>
   <thead><tr><th scope="col">Datum und Uhrzeit</th><th scope="col">Benutzerkonto</th><th scope="col">Aktion</th><th scope="col">Objekt</th></tr></thead>
   <tbody>
   <?php foreach ($rows as $row):
    $person = trim(($row['first_name'] ?? '').' '.($row['last_name'] ?? ''));
    $entity = $row['entity'] ?? '';
    $action = $row['action'] ?? '';
   ?>
    <tr>
     <td><time datetime="<?=e(date_de($row['created_at'], 'Y-m-d\TH:i:s'))?>"><?=e(date_de($row['created_at'], 'd.m.Y'))?><small><?=e(date_de($row['created_at'], 'H:i:s'))?> Uhr</small></time></td>
     <td><?=e($person ?: ($action === 'public_activity_request_create' ? 'Öffentliches Formular' : '–'))?></td>
     <td><strong title="<?=e($action)?>"><?=e($actions[$action] ?? 'Sonstiger Vorgang')?></strong></td>
     <td><span title="<?=e($entity)?>"><?=e($objects[$entity] ?? ($entity === '' ? '–' : 'Sonstiges Objekt'))?></span><?php if ($row['entity_id'] !== null): ?><small>Nr. <?=(int)$row['entity_id']?></small><?php endif; ?></td>
    </tr>
   <?php endforeach; ?>
   </tbody>
  </table>
 </div>
 <?php endif; ?>
</section>
