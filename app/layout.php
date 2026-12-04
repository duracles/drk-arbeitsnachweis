<?php
function ui_icon(string $name): string {
    $icons = [
        'home'=>'<path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10.5V21h13V10.5"/><path d="M9.5 21v-6h5v6"/>',
        'book'=>'<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8M8 11h8M8 15h5"/>',
        'archive'=>'<path d="M4 7h16v14H4z"/><path d="M3 3h18v4H3zM9 11h6"/>',
        'chart'=>'<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'check'=>'<path d="m5 12 4 4L19 6"/>',
        'users'=>'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'settings'=>'<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-2.83 2.83-.06-.06a1.7 1.7 0 0 0-1.88-.34 1.7 1.7 0 0 0-1.03 1.56V21h-4v-.09A1.7 1.7 0 0 0 9 19.37a1.7 1.7 0 0 0-1.88.34l-.06.06-2.83-2.83.06-.06A1.7 1.7 0 0 0 4.63 15 1.7 1.7 0 0 0 3.09 14H3v-4h.09A1.7 1.7 0 0 0 4.63 9a1.7 1.7 0 0 0-.34-1.88l-.06-.06 2.83-2.83.06.06A1.7 1.7 0 0 0 9 4.63h.01A1.7 1.7 0 0 0 10 3.09V3h4v.09A1.7 1.7 0 0 0 15 4.63a1.7 1.7 0 0 0 1.88-.34l.06-.06 2.83 2.83-.06.06A1.7 1.7 0 0 0 19.37 9v.01A1.7 1.7 0 0 0 20.91 10H21v4h-.09A1.7 1.7 0 0 0 19.4 15z"/>',
        'user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'lock'=>'<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'bell'=>'<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
        'logout'=>'<path d="M10 17l5-5-5-5M15 12H3M21 19V5a2 2 0 0 0-2-2h-6"/>',
        'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'tag'=>'<path d="M20.6 13.6 13.7 20.5a2 2 0 0 1-2.8 0L3.5 13.1V4h9.1l8 8a2 2 0 0 1 0 2.8z"/><circle cx="8.5" cy="8.5" r="1.5"/>',
        'file'=>'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
        'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'chevron'=>'<path d="m9 18 6-6-6-6"/>',
        'help'=>'<path d="M12 2.4 14.2 4l2.7-.1.8 2.6 2.2 1.6-.9 2.6.9 2.6-2.2 1.6-.8 2.6-2.7-.1L12 21.6l-2.2-1.6-2.7.1-.8-2.6-2.2-1.6.9-2.6-.9-2.6 2.2-1.6.8-2.6 2.7.1L12 2.4Z"/><path class="help-mark" d="M9.7 9.3a2.4 2.4 0 1 1 3.8 2c-.9.6-1.5 1-1.5 2.1M12 16.7h.01"/>',
        'sun'=>'<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"/>',
        'moon'=>'<path d="M21 12.8A9 9 0 1 1 11.2 3 7 7 0 0 0 21 12.8z"/>',
        'monitor'=>'<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',
    ];
    return '<svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true">'.($icons[$name]??$icons['file']).'</svg>';
}
function nav_link(string $route,string $label,string $icon): void { $active=($_GET['r']??'dashboard')===$route; ?><a class="nav-link <?=$active?'active':''?>" href="?r=<?=$route?>"><?=ui_icon($icon)?><span><?=$label?></span></a><?php }
function render_header($title=''){global $config; $u=user();$initials=$u?mb_strtoupper(mb_substr($u['first_name']??'',0,1).mb_substr($u['last_name']??'',0,1)):'';$roleLabel=$u?(role('admin')?'Administrator':(role('supervisor')?'Ausbilder':'')):'';?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#e60005" id="theme-color-meta"><meta name="description" content="Digitaler DRK Arbeitsnachweis"><script>(function(){try{var p=localStorage.getItem('drk-theme')||'system';var d=p==='dark'||(p==='system'&&window.matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.dataset.theme=d?'dark':'light';document.documentElement.dataset.themePreference=p;}catch(e){}})();</script><link rel="manifest" href="manifest.webmanifest"><link rel="icon" href="icons/icon-192.svg"><link rel="stylesheet" href="assets/css/app.css?v=2.9.26"><title><?=e($title?:($config['app_name']??'DRK Arbeitsnachweis'))?></title></head><body>
<header class="topbar"><a class="brand" href="<?=$u?'?r=dashboard':'?r=login'?>" aria-label="Zur Startseite"><div class="cross" aria-hidden="true"></div><div class="drk-wordmark"><strong>Deutsches<br>Rotes<br>Kreuz</strong></div><span class="divider"></span><div class="org-name"><b><?=e(setting($GLOBALS['pdo'],'organization_name','DRK Musterverband'))?></b><small>Digitaler Arbeitsnachweis</small></div></a><?php if($u):?><div class="top-user"><button class="top-icon help-top-icon" id="help-dialog-open" type="button" title="Hilfe – So funktioniert’s" aria-label="Hilfe öffnen" aria-haspopup="dialog" aria-controls="help-dialog"><?=ui_icon('help')?></button><button class="user-trigger" id="user-menu-trigger" type="button" aria-haspopup="true" aria-expanded="false"><span class="avatar"><?=e($initials)?></span><span class="user-label"><b><?=e($u['first_name'].' '.$u['last_name'])?></b><?php if($roleLabel!==''):?><small><?=e($roleLabel)?></small><?php endif;?></span><span class="user-chevron">⌄</span></button><div class="user-menu" id="user-menu" hidden><a href="?r=profile"><?=ui_icon('user')?><span>Mein Profil</span></a><a href="?r=profile#password"><?=ui_icon('lock')?><span>Passwort ändern</span></a><a href="?r=profile#notifications"><?=ui_icon('bell')?><span>Benachrichtigungseinstellungen</span></a><div class="theme-menu" aria-label="Darstellung"><div class="theme-menu-title"><?=ui_icon('moon')?><span>Darstellung</span></div><div class="theme-options" role="radiogroup" aria-label="Farbschema"><button type="button" data-theme-choice="light" role="radio" aria-checked="false"><?=ui_icon('sun')?><span>Hell</span></button><button type="button" data-theme-choice="dark" role="radio" aria-checked="false"><?=ui_icon('moon')?><span>Dunkel</span></button><button type="button" data-theme-choice="system" role="radio" aria-checked="false"><?=ui_icon('monitor')?><span>System</span></button></div></div><hr><a class="logout-link" href="?r=logout"><?=ui_icon('logout')?><span>Abmelden</span></a></div><button class="menu-btn" type="button" aria-label="Navigation öffnen" onclick="document.body.classList.toggle('nav-open')">☰</button></div><?php endif;?></header>
<?php if($u):?><aside class="sidebar"><nav class="primary-nav">
<?php nav_link('dashboard','Übersicht','home');if(role('participant')){nav_link('week','Arbeitsnachweis','book');nav_link('activities','Tätigkeiten','calendar');nav_link('history','Archiv','archive');}if(role('supervisor')||role('admin')){nav_link('reviews','Prüfungen','check');nav_link('activity-requests','Tätigkeitsanfragen','file');nav_link('participants','Teilnehmende','users');nav_link('activities','Tätigkeiten','calendar');nav_link('analytics','Auswertungen','chart');}?>
</nav><?php if(role('admin')):?><div class="nav-section"><span>Verwaltung</span><?php nav_link('admin-users','Benutzer','users');nav_link('admin-cohorts','Durchgänge','calendar');nav_link('admin-recurring-copy','Wiederkehrende kopieren','calendar');nav_link('admin-categories','Kategorien','tag');nav_link('admin-settings','Einstellungen','settings');nav_link('audit','Audit-Protokoll','file');?></div><?php endif;?><div class="nav-bottom"><button id="pwa-install" class="nav-install" type="button" hidden>App installieren</button><footer><b>Version 2.9.26</b><span>© <?=date('Y')?> <?=e(setting($GLOBALS['pdo'],'organization_name','DRK Musterverband'))?></span></footer></div></aside><?php endif;?><main class="content <?= $u?'with-nav':'' ?>"><?php foreach($_SESSION['flash']??[] as [$t,$m]):?><div class="alert <?=$t?>"><?=e($m)?></div><?php endforeach; unset($_SESSION['flash']);?>
<?php }
function render_footer(){?></main><?php if(user()):?>
<dialog class="help-dialog" id="help-dialog" aria-labelledby="help-dialog-title">
 <div class="help-dialog-shell">
  <header><div><p class="eyebrow">Kurzanleitung</p><h2 id="help-dialog-title">So funktioniert's</h2><p>In fünf Schritten vom Wochenplan bis zum bestätigten Arbeitsnachweis.</p></div><button class="help-dialog-close" type="button" aria-label="Hilfe schließen">×</button></header>
  <section class="help-steps">
   <article class="help-step is-highlighted"><span class="help-step-number">1</span><span class="help-step-icon"><?=ui_icon('calendar')?></span><div><h3>Tätigkeiten einsehen</h3><p>Schau dir deine geplanten Aufgaben an und verschaffe dir einen Überblick über deine nächsten Tätigkeiten. Im Menüpunkt <strong>„Tätigkeiten“</strong> findest du alle Details.</p></div></article>
   <article class="help-step"><span class="help-step-number">2</span><span class="help-step-icon"><?=ui_icon('book')?></span><div><h3>Arbeitsnachweis öffnen</h3><p>Öffne den Arbeitsnachweis der aktuellen Kalenderwoche oder übernimm eine geplante Tätigkeit direkt aus deiner Tätigkeitenübersicht.</p></div></article>
   <article class="help-step"><span class="help-step-number">3</span><span class="help-step-icon"><?=ui_icon('file')?></span><div><h3>Tätigkeiten dokumentieren</h3><p>Erfasse deine erledigten Tätigkeiten mit Zeitaufwand und einer kurzen Beschreibung deiner Arbeit.</p></div></article>
   <article class="help-step"><span class="help-step-number">4</span><span class="help-step-icon"><?=ui_icon('check')?></span><div><h3>Woche abschließen</h3><p>Sind alle Tätigkeiten eingetragen, reichst du die Kalenderwoche zur Prüfung bei deinen Ausbildern ein.</p></div></article>
   <article class="help-step"><span class="help-step-number">5</span><span class="help-step-icon"><?=ui_icon('bell')?></span><div><h3>Feedback erhalten</h3><p>Deine Ausbilder prüfen die Einträge. Du erhältst bei Bedarf eine Rückmeldung oder anschließend die Bestätigung des Arbeitsnachweises.</p></div></article>
  </section>
  <footer><div class="help-tip"><span aria-hidden="true">💡</span><p><strong>Tipp:</strong> Schaue regelmäßig unter <strong>„Tätigkeiten“</strong> vorbei. Dort findest du neue Aufgaben, die dir zugewiesen wurden.</p></div><button class="btn red help-dialog-done" type="button">Verstanden</button></footer>
 </div>
</dialog>
<?php $mobileRoute=$_GET['r']??'dashboard'; ?>
<nav class="bottom-nav <?=role('participant')?'bottom-nav-five':''?>" aria-label="Mobile Hauptnavigation">
 <a class="<?=$mobileRoute==='dashboard'?'active':''?>" href="?r=dashboard" <?=$mobileRoute==='dashboard'?'aria-current="page"':''?>><?=ui_icon('home')?><span>Start</span></a>
 <?php if(role('participant')):?>
  <a class="<?=$mobileRoute==='week'?'active':''?>" href="?r=week" <?=$mobileRoute==='week'?'aria-current="page"':''?>><?=ui_icon('book')?><span>Nachweis</span></a>
  <a class="<?=$mobileRoute==='activities'?'active':''?>" href="?r=activities" <?=$mobileRoute==='activities'?'aria-current="page"':''?>><?=ui_icon('calendar')?><span>Tätigkeiten</span></a>
  <a class="<?=$mobileRoute==='history'?'active':''?>" href="?r=history" <?=$mobileRoute==='history'?'aria-current="page"':''?>><?=ui_icon('archive')?><span>Archiv</span></a>
 <?php else:?>
  <a class="<?=$mobileRoute==='reviews'?'active':''?>" href="?r=reviews" <?=$mobileRoute==='reviews'?'aria-current="page"':''?>><?=ui_icon('check')?><span>Prüfungen</span></a>
  <a class="<?=$mobileRoute==='activities'?'active':''?>" href="?r=activities" <?=$mobileRoute==='activities'?'aria-current="page"':''?>><?=ui_icon('calendar')?><span>Tätigkeiten</span></a>
 <?php endif;?>
 <button class="<?=$mobileRoute==='profile'?'active':''?>" type="button" id="mobile-user-trigger" <?=$mobileRoute==='profile'?'aria-current="page"':''?>><?=ui_icon('user')?><span>Profil</span></button>
</nav><?php endif;?><div id="offline-hint" class="offline-hint" hidden>Keine Verbindung – gespeicherte Seiten bleiben verfügbar.</div><script src="assets/js/app.js?v=2.9.26"></script></body></html><?php }
