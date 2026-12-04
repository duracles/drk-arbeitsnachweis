# Installation und Betrieb

## Neuinstallation

1. PHP ab 8.2 mit PDO, PDO MySQL, mbstring und OpenSSL bereitstellen. intl, GD und ZIP sind optional. Eine leere MySQL- oder MariaDB-Datenbank mit InnoDB und utf8mb4 sowie ein eigenes Datenbankkonto anlegen. Das Konto benötigt in dieser Datenbank Lese- und Schreibrechte sowie Rechte zum Erstellen und Ändern der Tabellen für Setup und Migrationen.
2. Das Projekt vollständig auf den Server kopieren. In Apache oder einem anderen Webserver ausschließlich `public/` als Dokumentenstamm konfigurieren. Das gilt auch für XAMPP. Über HTTPS betreiben und den Zugriff während der Erstinstallation auf das eigene Netz oder per Webserver-Authentifizierung begrenzen.
3. Dem PHP-Prozess vorübergehend Schreibrechte auf `config/` geben. `/install.php` öffnen, Datenbankzugang und Erstkonto eintragen und die Installation starten. Das Schema wird automatisch importiert. Das Erstkonto ist sofort mit dem gewählten Passwort anmeldbar.
4. Nach erfolgreicher Anmeldung die temporäre Zugriffsbeschränkung aufheben und den Installer optional zusätzlich auf Webserver-Ebene sperren. Die Konfigurationsdatei muss für PHP lesbar bleiben. Schreibrechte sind nur erforderlich, wenn die SMTP-Konfiguration aus der Administration geändert werden soll.

Erscheint ein Fehler, prüfe die Systemprüfung im Installer, die Datenbankverbindung und die Rechte von `config/`. Bei vorhandener Konfiguration leitet der Installer zur Anmeldung. Eine bestehende Installation wird über eine Sicherung oder die Passwort-Zurücksetzen-Funktion wiederhergestellt.

## Updates

Datenbank und `config/config.php` sichern. Die neuen Projektdateien übernehmen und die vorhandene Konfiguration beibehalten. Die Anwendung führt ihre vorhandenen Schemaerweiterungen beim Start aus. Bei fehlenden Datenbankrechten die nötigen Migrationen mit einem entsprechend berechtigten Konto ausführen. `database.sql` ist das Schema für Neuinstallationen.

## E-Mail und Wochenbericht-Erinnerung

SMTP in der Administration konfigurieren, Testmail senden und die gewünschten Mail-Ereignisse einschalten. In `config/config.php` die vollständige öffentliche Adresse als `base_url` hinterlegen, beispielsweise `https://nachweis.example.org`. Für Erinnerungen einen serverseitigen Zeitplan einrichten, der folgendes Kommando alle fünf Minuten aufruft. Die Pfade an das Hosting anpassen.

```cron
*/5 * * * * /usr/bin/php /var/www/arbeitsnachweis/bin/send-report-reminders.php
```

Teilnehmende können die Erinnerung im Profil aktivieren. Voreingestellt sind Freitag und 12:00 Uhr in der Anwendungszeitzone. Der Versand prüft die aktuelle Kalenderwoche und überspringt eingereichte und bestätigte Berichte. Bei fehlenden automatischen DDL-Rechten können die Erinnerungstabellen mit `migrations/2.9.22-report-reminders.sql` angelegt werden.
