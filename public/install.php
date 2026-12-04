<?php
$configDir = realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR . 'config';
if (!is_dir($configDir)) {
    @mkdir($configDir, 0775, true);
}
$configFile = $configDir . DIRECTORY_SEPARATOR . 'config.php';
header('Cache-Control: no-store');
if (file_exists($configFile)) {
    header('Location: index.php?r=login', true, 303);
    exit;
}

$msg = '';
$success = '';

$systemChecks = [
    ['PHP-Version >= 8.2', version_compare(PHP_VERSION, '8.2.0', '>='), PHP_VERSION, true],
    ['PDO', extension_loaded('pdo'), extension_loaded('pdo') ? 'verfügbar' : 'fehlt', true],
    ['PDO MySQL', extension_loaded('pdo_mysql'), extension_loaded('pdo_mysql') ? 'verfügbar' : 'fehlt', true],
    ['mbstring', extension_loaded('mbstring'), extension_loaded('mbstring') ? 'verfügbar' : 'fehlt', true],
    ['OpenSSL', extension_loaded('openssl'), extension_loaded('openssl') ? 'verfügbar' : 'fehlt', true],
    ['intl (optional)', extension_loaded('intl'), extension_loaded('intl') ? 'verfügbar' : 'nicht installiert', false],
    ['GD (optional)', extension_loaded('gd'), extension_loaded('gd') ? 'verfügbar' : 'nicht installiert', false],
    ['ZIP (optional)', extension_loaded('zip'), extension_loaded('zip') ? 'verfügbar' : 'nicht installiert', false],
    ['Konfigurationsordner beschreibbar', is_dir($configDir) && is_writable($configDir), $configDir, true],
];
$requiredChecksOk = true;
foreach ($systemChecks as $check) {
    if ($check[3] && !$check[1]) { $requiredChecksOk = false; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$requiredChecksOk) { throw new RuntimeException('Mindestens eine zwingende Systemvoraussetzung ist nicht erfüllt.'); }
        $installLock = fopen($configDir . '/.install.lock', 'c');
        if (!$installLock || !flock($installLock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Eine Installation läuft bereits.');
        }
        clearstatcache(true, $configFile);
        if (file_exists($configFile)) {
            header('Location: index.php?r=login', true, 303);
            exit;
        }
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['admin_password'] ?? '';
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || strlen($password) < 10
            || $firstName === '' || $lastName === '' || mb_strlen($firstName) > 100 || mb_strlen($lastName) > 100) {
            throw new RuntimeException('Bitte prüfe Name, E-Mail-Adresse und Passwort (mindestens 10 Zeichen).');
        }

        $cfg = [
            'app_name' => 'DRK Arbeitsnachweis',
            'base_url' => '',
            'timezone' => 'Europe/Berlin',
            'db' => [
                'host' => trim($_POST['db_host']),
                'port' => (int) $_POST['db_port'],
                'name' => trim($_POST['db_name']),
                'user' => trim($_POST['db_user']),
                'pass' => (string) $_POST['db_pass'],
                'charset' => 'utf8mb4',
            ],
            'mail' => [
                'host' => '',
                'port' => 587,
                'username' => '',
                'password' => '',
                'encryption' => 'tls',
                'from_email' => '',
                'from_name' => 'DRK Arbeitsnachweis',
            ],
        ];

        $dsn = 'mysql:host=' . $cfg['db']['host'] . ';port=' . $cfg['db']['port'] . ';dbname=' . $cfg['db']['name'] . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $cfg['db']['user'], $cfg['db']['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        if ($pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn() !== false
            && $pdo->query('SELECT id FROM users LIMIT 1')->fetchColumn() !== false) {
            throw new RuntimeException('Die Datenbank enthält bereits Benutzerkonten. Verwende für eine Neuinstallation eine leere Datenbank.');
        }
        $sql = file_get_contents(__DIR__ . '/../database.sql');
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException('Das Installationsschema database.sql fehlt oder ist leer.');
        }
        foreach (array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql))) as $query) {
            $pdo->exec($query);
        }

        $pdo->beginTransaction();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insert = $pdo->prepare('INSERT INTO users(first_name,last_name,email,password_hash,weekly_minutes,active,activated_at,created_at) VALUES(?,?,?,?,2400,1,NOW(),NOW())');
        $insert->execute([$firstName, $lastName, $email, $hash]);
        $uid = $pdo->lastInsertId();

        $rid = $pdo->query("SELECT id FROM roles WHERE role_key='admin'")->fetchColumn();
        $pdo->prepare('INSERT IGNORE INTO user_roles(user_id,role_id) VALUES(?,?)')->execute([$uid, $rid]);

        if (!is_dir($configDir) && !mkdir($configDir, 0775, true) && !is_dir($configDir)) {
            throw new RuntimeException('Der Konfigurationsordner konnte nicht erstellt werden: ' . $configDir);
        }
        if (!is_writable($configDir)) {
            throw new RuntimeException('Der Konfigurationsordner ist für PHP nicht beschreibbar: ' . $configDir . '. Bitte z. B. chown www-data:www-data und chmod 775 setzen.');
        }

        $cfgText = "<?php\nreturn " . var_export($cfg, true) . ";\n";
        $tmpFile = $configFile . '.tmp-' . bin2hex(random_bytes(4));
        $bytes = @file_put_contents($tmpFile, $cfgText, LOCK_EX);
        if ($bytes === false || $bytes < strlen($cfgText)) {
            @unlink($tmpFile);
            $lastError = error_get_last();
            throw new RuntimeException('Die temporäre Konfigurationsdatei konnte nicht geschrieben werden: ' . ($lastError['message'] ?? 'unbekannter Dateisystemfehler'));
        }
        @chmod($tmpFile, 0640);
        if (!@rename($tmpFile, $configFile)) {
            @unlink($tmpFile);
            $lastError = error_get_last();
            throw new RuntimeException('Die Konfigurationsdatei konnte nicht an ihren Zielort verschoben werden: ' . ($lastError['message'] ?? $configFile));
        }
        clearstatcache(true, $configFile);
        if (!is_file($configFile) || filesize($configFile) < 20) {
            throw new RuntimeException('Die Konfigurationsdatei wurde nach dem Schreiben nicht gefunden oder ist unvollständig: ' . $configFile);
        }

        try {
            $pdo->commit();
        } catch (Throwable $e) {
            @unlink($configFile);
            throw $e;
        }
        header('Location: index.php?r=login&installed=1', true, 303);
        exit;
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
        $msg = $e->getMessage();
    }
}

$db = [];
?><!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Installation · DRK Arbeitsnachweis</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<main class="content">
    <div class="card login">
        <h1>Installation</h1>

        <?php if ($msg): ?>
            <div class="alert error"><strong>Installation nicht abgeschlossen:</strong><br><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="alert">
            <strong>Konfigurationspfad:</strong><br>
            <code><?= htmlspecialchars($configFile, ENT_QUOTES, 'UTF-8') ?></code><br>
            Ordner vorhanden: <?= is_dir($configDir) ? 'ja' : 'nein' ?> ·
            für PHP beschreibbar: <?= is_writable($configDir) ? 'ja' : 'nein' ?> ·
            config.php vorhanden: <?= is_file($configFile) ? 'ja' : 'nein' ?>
        </div>

        <h2>Systemprüfung</h2>
        <div class="system-check">
            <?php foreach ($systemChecks as $check): ?>
                <div><?= htmlspecialchars($check[0], ENT_QUOTES, 'UTF-8') ?></div>
                <div class="<?= $check[1] ? 'check-ok' : ($check[3] ? 'check-error' : 'check-warn') ?>">
                    <?= $check[1] ? '✓' : ($check[3] ? '✕' : '!') ?>
                    <?= htmlspecialchars((string)$check[2], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (!$requiredChecksOk): ?><div class="alert error">Die Installation ist gesperrt, bis alle zwingenden Voraussetzungen erfüllt sind.</div><?php endif; ?>

        <form method="post">
            <h3>Datenbank</h3>
            <div class="form-grid">
                <div><label>Host</label><input name="db_host" value="<?= htmlspecialchars($db['host'] ?? '127.0.0.1', ENT_QUOTES, 'UTF-8') ?>" required></div>
                <div><label>Port</label><input name="db_port" value="<?= htmlspecialchars((string)($db['port'] ?? 3306), ENT_QUOTES, 'UTF-8') ?>" required></div>
                <div><label>Datenbank</label><input name="db_name" value="<?= htmlspecialchars($db['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required></div>
                <div><label>Benutzer</label><input name="db_user" value="<?= htmlspecialchars($db['user'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required></div>
            </div>
            <div class="form-group"><label>Datenbank-Passwort</label><input type="password" name="db_pass" value="<?= htmlspecialchars($db['pass'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>

            <h3>Administrator</h3>
            <div class="form-grid">
                <div><label>Vorname</label><input name="first_name" required></div>
                <div><label>Nachname</label><input name="last_name" required></div>
                <div><label>E-Mail</label><input type="email" name="email" required></div>
                <div><label>Passwort</label><input type="password" name="admin_password" minlength="10" required></div>
            </div>

            <button class="btn red" <?= !$requiredChecksOk ? 'disabled' : '' ?>>Installation ausführen</button>
        </form>
    </div>
</main>
</body>
</html>
