<?php
return [
  'app_name' => 'DRK Arbeitsnachweis',
  // Für serverseitige E-Mail-Erinnerungen erforderlich: vollständige öffentliche URL.
  'base_url' => '',
  'timezone' => 'Europe/Berlin',
  'db' => ['host'=>'127.0.0.1','port'=>3306,'name'=>'drk_arbeitsnachweis','user'=>'root','pass'=>'','charset'=>'utf8mb4'],
  'mail' => ['host'=>'','port'=>587,'username'=>'','password'=>'','encryption'=>'tls','from_email'=>'','from_name'=>'DRK Arbeitsnachweis'],
];
