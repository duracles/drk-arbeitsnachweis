# Versionsverlauf

Ältere Einträge dokumentieren den damaligen Stand. Für eine Installation gilt die aktuelle [Setup-Anleitung](SETUP.md).

## Version 2.9.26 – Neuinstallation und Veröffentlichung

- Der Installer aktiviert das erste Administratorkonto und sperrt sich bei vorhandener Konfiguration.
- Das Datenbankschema enthält die Zuordnung zu geplanten Tätigkeiten bereits bei Neuinstallation.
- Die Migration für das optionale Planungsdatum ändert die Tabelle nur, wenn die Spalte noch kein leeres Datum erlaubt.
- README, Setup-Anleitung und Versionsverlauf sind getrennt.

## Version 2.9.25 – Lesbares Audit-Protokoll

Datum und Uhrzeit erscheinen im deutschen Format. Aktionen und Objekte werden auch bei älteren Einträgen mit deutschen Bezeichnungen angezeigt.

## Version 2.9.24 – E-Mail bei neuen Tätigkeitsanfragen

Bei aktiviertem E-Mail-Versand erhalten aktive, bereits freigeschaltete Ausbilder- und Administratorkonten eine Nachricht mit Link zur Prüfung. Unter „Automatische Benachrichtigungen“ kann „Neue Tätigkeitsanfrage“ separat deaktiviert werden. Versandversuche erscheinen im Mailprotokoll.

## Version 2.9.23 – Kategorien während der Nachweisprüfung anpassen

Ausbilder und Administratoren können die Kategorie einzelner Tätigkeiten direkt in der Nachweisprüfung korrigieren. Die Änderung ist serverseitig auf zugeordnete beziehungsweise administrativ sichtbare Nachweise beschränkt, wird im Audit-Protokoll erfasst und ist nur bei eingereichten oder zur Überarbeitung freigegebenen Nachweisen möglich. Bereits bestätigte Nachweise bleiben unverändert.

## Version 2.9.22 – Persönliche Wochenbericht-Erinnerung

Teilnehmende können unter „Mein Profil → Benachrichtigungseinstellungen“ eine wöchentliche E-Mail-Erinnerung aktivieren. Voreinstellung: Freitag, 12:00 Uhr; aus Datenschutz- und Einwilligungsgründen zunächst ausgeschaltet. Tag und Uhrzeit sind persönlich einstellbar, in der Zeitzone der Anwendung (standardmäßig Europe/Berlin, mit Sommer-/Winterzeit).

Einrichtung und Betrieb stehen in der [Setup-Anleitung](SETUP.md).

## Version 2.9.21 – Poolaufgaben vollständig ohne Datum

Beim Anlegen und Bearbeiten einer Poolaufgabe wird kein Datum mehr angezeigt oder übertragen. Die Tageszuordnung entsteht weiterhin erst, wenn eine Aufgabe aus dem Pool in einen konkreten Wochentag verschoben oder in den Arbeitsnachweis übernommen wird.

## Version 2.9.20 – Einheitliche Entscheidung durch Teilnehmende

Die Option „Im Pool behalten“ wurde auch aus dem Anlege- und Bearbeitungsdialog für Poolaufgaben entfernt. Ausbilder und Administratoren verwalten dort nur noch Inhalt, Kategorie und geschätzten Zeitaufwand. Poolaufgaben bleiben grundsätzlich aktiv, bis die teilnehmende Person beim Erfassen eines Zeitanteils entscheidet, ob weitere Arbeit notwendig ist. Die missverständliche Kennzeichnung und der Filter „Daueraufgaben“ wurden aus der Poolansicht entfernt.

## Version 2.9.19 – Pool-Entscheidung beim tatsächlichen Arbeitsnachweis

Beim Genehmigen einer Tätigkeitsanfrage für den Pool muss nicht mehr entschieden werden, ob die Aufgabe nach einem Nachweiseintrag im Pool verbleibt. Genehmigte Aufgaben werden zunächst immer aktiv in den Pool übernommen. Erst die teilnehmende Person entscheidet beim Eintragen des tatsächlich geleisteten Zeitanteils über „Aufgabe im Pool behalten“. Wird die Option deaktiviert, verschwindet die Aufgabe erst nach dem erfolgreichen Speichern des Arbeitsnachweises.

## Version 2.9.18 – Tätigkeitsanfragen in den Pool übernehmen

Beim Genehmigen einer Tätigkeitsanfrage kann nun zwischen „Fester Termin im Wochenplan“ und „Tätigkeitspool ohne Datum“ gewählt werden. Für die Pool-Übernahme ist kein Datum erforderlich. Titel, Beschreibung, Kategorie, geschätzter Zeitaufwand und Anleitung werden übernommen. Wiederkehrende Anfragen werden im Pool automatisch als Daueraufgabe behandelt; bei einmaligen Anfragen kann „Im Pool behalten“ individuell gewählt werden. Auswahl und Rechte werden auch serverseitig geprüft.

## Version 2.9.17 – Passwort vergessen

Auf der Anmeldeseite steht nun „Passwort vergessen?“ zur Verfügung. Nach Eingabe der E-Mail-Adresse versendet die Anwendung – bei aktiviertem SMTP- und Ereignisversand – einen 60 Minuten gültigen Einmal-Link. Die Rückmeldung ist unabhängig davon identisch, ob ein Benutzerkonto existiert, damit keine Konten über die Funktion ermittelt werden können. Neue Anforderungen sind pro Konto kurzzeitig begrenzt, ältere offene Links werden ungültig. Nach erfolgreicher Passwortänderung werden sämtliche Passwort-Reset-Links und gespeicherten „Login merken“-Sitzungen des Kontos widerrufen. Die neue Token-Tabelle wird bei bestehenden Installationen idempotent angelegt.

## Version 2.9.16 – Aktualisierte Wochenarbeitszeit im Soll-/Ist-Vergleich

Wird die Regelarbeitszeit eines Benutzerkontos nachträglich geändert, werden alle offenen und zur Überarbeitung freigegebenen Wochenberichte unmittelbar auf den neuen Sollwert aktualisiert. Der Soll-/Ist-Vergleich und die daraus berechnete Stundenauslastung verwenden für diese bearbeitbaren Wochen ebenfalls stets die aktuelle Wochenarbeitszeit. Bereits eingereichte oder bestätigte Wochen behalten ihren damaligen Sollwert als unveränderlichen historischen Stand.

## Version 2.9.15 – Zeitanteile aus Pool-Aufgaben dokumentieren

Beim Übernehmen einer Pool-Aufgabe wählen Teilnehmende neben dem Wochentag nun direkt den tatsächlich geleisteten Zeitanteil in Stunden und Minuten. Dieser Wert wird im vorausgefüllten Arbeitsnachweis übernommen und kann dort vor dem Speichern nochmals angepasst werden. Die neue Option „Aufgabe im Pool behalten“ ist standardmäßig aktiv, sodass beispielsweise von einer vierstündigen Aufgabe zunächst nur eine Stunde dokumentiert werden kann und die Aufgabe für weitere Teilmengen im Pool verbleibt. Wird die Option bei einer einmaligen Pool-Aufgabe deaktiviert, verschwindet sie wie bisher erst nach erfolgreichem Speichern des Nachweiseintrags.

## Version 2.9.14 – Korrekter Monatsbezug im Soll-/Ist-Vergleich

Der Monatsfilter ordnet Wochenberichte nicht mehr ausschließlich anhand des Wochenmontags zu. Kalenderwochen, die den ausgewählten Monat überschneiden, werden nun korrekt berücksichtigt. Beginn und Ende des zugehörigen Durchgangs begrenzen den Auswertungszeitraum, sodass vor dem Eintritt einer Person keine Monatsstatistik erscheint. Die Ist-Zeit wird bei Monatsauswahl ausschließlich aus Tätigkeiten innerhalb dieses Monats berechnet.

## Version 2.9.13 – Sichtbare Jahresbalken und eindeutiger Datenumfang

Die Balken im Jahresverlauf erhalten feste, aus den Monatswerten berechnete Pixelhöhen sowie kontrastreiche Farben und Konturen für Hell- und Darkmode. Dadurch bleibt die Darstellung unabhängig von prozentualen CSS-Höhen zuverlässig sichtbar. In den Auswertungen gilt nun auch für Administratoren standardmäßig „Meine zugeordneten Personen“. Bei Bedarf können Administratoren den Datenumfang ausdrücklich auf „Gesamte Organisation“ umstellen.

## Version 2.9.12 – Korrekturen in den Auswertungen

Der Jahresverlauf stellt Monatswerte wieder als zuverlässig sichtbare Balken dar. Ausbilder sehen in allen Auswertungsabfragen und in der Jahresauswahl ausschließlich aktive, aktuell zugeordnete Teilnehmende. Eine fehlerhafte Parameterübergabe in der Monatsstatistik wurde korrigiert. Leere, offene Wochenberichte aus der Zukunft werden weder im Soll-/Ist-Vergleich noch in der Detailansicht einer teilnehmenden Person vorzeitig angezeigt.

## Version 2.9.11 – Einzelne Pooleinträge kopieren

Im Bearbeitungsdialog eines aktiven Pooleintrags kann dieser gezielt auf eine einzelne berechtigte Zielperson kopiert werden. Kategorie, Beschreibung, Zeitaufwand und „Im Pool behalten“ werden übernommen. Die Quellaufgabe bleibt unverändert; ein gleichartiger aktiver Pooleintrag wird bei der Zielperson nicht doppelt angelegt. Kopiervorgänge werden im Audit-Protokoll erfasst.

## Version 2.9.10 – Pooleinträge bei Personenkopie

Die Person-zu-Person-Kopie übernimmt zusätzlich zu allen wiederkehrenden Serien auch sämtliche aktiven Pooleinträge. Pool-Typ, Beschreibung, Kategorie, Zeitaufwand und die Option „Im Pool behalten“ bleiben erhalten. Bereits erledigte beziehungsweise ausgeblendete Pool-Aufgaben werden nicht kopiert; gleichartige aktive Pooleinträge der Zielperson werden übersprungen.

## Version 2.9.9 – Kompletter Tätigkeitsdurchgang Person zu Person

Administratoren können im Bereich „Wiederkehrende kopieren“ eine Quellperson und eine Zielperson direkt auswählen. Sämtliche wiederkehrenden Tätigkeitsserien der Quellperson werden gesammelt als unabhängige neue Serien über den Durchgangszeitraum der Zielperson erzeugt. Bereits vorhandene gleichartige Serien werden übersprungen. Die bisherige Massenkopie zwischen zwei Durchgängen bleibt als aufklappbare Zusatzfunktion verfügbar.

## Version 2.9.8 – Wiederkehrende Tätigkeit auf Teilnehmende kopieren

Im Bearbeitungsdialog einer wiederkehrenden Tätigkeit kann die vollständige Serie auf eine einzelne, berechtigte Zielperson kopiert werden. Wochentag und Tätigkeitsdaten bleiben erhalten; die neuen Termine werden automatisch für den Durchgangszeitraum der Zielperson erzeugt. Die Kopie erhält eine eigene Serien-ID. Eine vorhandene gleichartige Serie wird erkannt und nicht doppelt angelegt. Die Aktion ist serverseitig auf Administratoren und jeweils zugeordnete Ausbilder beschränkt und wird im Audit-Protokoll dokumentiert.

Die bestehende administrative Durchgangskopie erkennt Quellpersonen nun auch bei unvollständigen älteren Rollenzuordnungen, sofern ihnen wiederkehrende Tätigkeiten zugeordnet sind. Leere Quell- und Zieldurchgänge werden getrennt und verständlich gemeldet.

## Version 2.9.7 – Login merken

Auf der Anmeldeseite kann „Login merken“ aktiviert werden. Das Gerät bleibt dann bis zu 30 Tage angemeldet. Gespeichert wird kein Passwort, sondern ein zufälliges, serverseitig gehashtes und bei jeder Wiederanmeldung erneuertes Token. Abmelden widerruft das Token des Geräts; eine Passwortänderung macht alle zuvor ausgestellten Merktokens automatisch ungültig. Auf gemeinsam genutzten Geräten sollte die Option nicht verwendet werden.

Die Tabelle `remember_login_tokens` wird bei bestehenden Installationen idempotent angelegt und ist ebenfalls in `database.sql` enthalten.

## Version 2.9.6 – Tätigkeitspool

Der persönliche Tätigkeitspool enthält Aufgaben ohne Tages- oder Kalenderwochenbezug. Ausbilder und Administratoren können Pool-Aufgaben verwalten und per Drag-and-drop zwischen Pool und Wochentagen verschieben. Teilnehmende sehen ihren Pool lesend und wählen vor der Übernahme einen Tag der aktuellen Woche aus.

- Expliziter Typ `activity_type=pool` mit leerem `planned_date`.
- „Im Pool behalten“ ist standardmäßig aktiv; einmalige Aufgaben werden nach erfolgreicher Übernahme ausgeblendet.
- Filter für Alle, Offen, Daueraufgaben und Kategorie sowie ein eigener Dashboard-Abschnitt.
- Idempotente Migration und serverseitige Rechteprüfung; bestehende Serienlogik bleibt erhalten.

## Version 2.7.5 – SMTP und Prozessmails

- echter SMTP-Versand mit STARTTLS, SSL/TLS oder unverschlüsselter Verbindung
- zentrale Aktivierung und prozessbezogene Schalter in **Administration → Einstellungen**
- Testversand an eine frei wählbare Adresse
- Versandprotokoll mit Erfolg und konkreter Fehlermeldung
- Benachrichtigung aller betreuenden Personen beim Einreichen eines Nachweises
- Benachrichtigung der teilnehmenden Person bei Rückgabe, Bestätigung und sichtbaren Kommentaren
- interne Kommentare lösen keine E-Mail aus

Für Links in E-Mails sollte `base_url` in `config/config.php` auf die öffentliche URL der Anwendung gesetzt werden.
# DRK Arbeitsnachweis 2.7.3

## Wöchentlich wiederkehrende Tätigkeiten

Beim Anlegen einer Tätigkeit im Kanbanboard kann die Option **„Wöchentlich wiederkehrend“** aktiviert werden. Die Aufgabe wird dann automatisch am gewählten Wochentag für den gesamten hinterlegten Zeitraum des Durchgangs angelegt. Voraussetzung sind ein Start- und Enddatum beim Durchgang. Wiederkehrende Karten sind im Board mit **„↻ Wöchentlich“** gekennzeichnet.


Mobiler digitaler Arbeits- und Wochennachweis auf Basis von PHP und MySQL. Die Anwendung nutzt die Zeitzone `Europe/Berlin`, deutsche Wochentage, ISO-Kalenderwochen und das Datumsformat `TT.MM.JJJJ`.

## Voraussetzungen

Zwingend:

- PHP 8.2 oder neuer
- MySQL oder MariaDB
- PHP-Erweiterungen `pdo`, `pdo_mysql`, `mbstring` und `openssl`
- Apache-Webserver oder ein vergleichbarer Webserver
- HTTPS für den Produktivbetrieb

Optional für spätere bzw. erweiterte Funktionen:

- `intl` für zusätzliche Lokalisierungsfunktionen
- `gd` für Bildverarbeitung
- `zip` für ZIP-Exporte

Der Installer zeigt alle Voraussetzungen vor der Einrichtung als Systemprüfung an.

## Empfohlene Verzeichnisstruktur

Der Webserver muss ausschließlich auf den Ordner `public` zeigen. `config`, `app`, `storage` und `database.sql` sollen nicht direkt aus dem Web erreichbar sein.

```text
/var/www/html/nachweis/
├── app/
├── config/
├── public/        ← DocumentRoot
├── storage/
├── database.sql
└── README.md
```

## Installation unter Linux und Apache

1. ZIP nach `/var/www/html/nachweis` entpacken.
2. Eine leere MySQL-Datenbank und einen Datenbankbenutzer anlegen.
3. Den Apache-DocumentRoot auf `/var/www/html/nachweis/public` setzen.
4. Den Ordner `config` für den Webserver beschreibbar machen.
5. `https://deine-domain.example/install.php` aufrufen.
6. Datenbankzugang und ersten Administrator eintragen.
7. Nach erfolgreicher Installation die Rechte wieder einschränken.

### Schreibrechte während der Installation

Beispiel für Debian oder Ubuntu mit Apache-Benutzer `www-data`:

```bash
sudo mkdir -p /var/www/html/nachweis/config
sudo chown -R www-data:www-data /var/www/html/nachweis/config
sudo chmod 775 /var/www/html/nachweis/config
```

Der Installer muss folgende Datei anlegen können:

```text
/var/www/html/nachweis/config/config.php
```

### Rechte nach erfolgreicher Installation

```bash
sudo chmod 750 /var/www/html/nachweis/config
sudo chmod 640 /var/www/html/nachweis/config/config.php
```

Je nach Serverkonfiguration kann es sinnvoll sein, Eigentümer und Gruppe getrennt zu setzen. Entscheidend ist, dass PHP die Datei während der Installation schreiben kann und sie danach nicht öffentlich lesbar ist.

## Installation unter Windows und XAMPP

1. Anwendung beispielsweise nach `C:\xampp\htdocs\nachweis` entpacken.
2. In Apache einen VirtualHost mit DocumentRoot auf `C:\xampp\htdocs\nachweis\public` anlegen.
3. In phpMyAdmin eine leere Datenbank erstellen.
4. `http://deine-domain/install.php` aufrufen.
5. Nach der Installation prüfen, ob `config\config.php` angelegt wurde.

Unter Windows sind klassische Unix-Dateirechte meist nicht relevant. Der Benutzer, unter dem Apache läuft, benötigt jedoch Schreibzugriff auf den Ordner `config`.

## Apache-Hinweis

Die mitgelieferte Datei `public/.htaccess` enthält einen korrekt geschlossenen `FilesMatch`-Block. Apache muss `AllowOverride` für den DocumentRoot erlauben, damit `.htaccess` ausgewertet wird.

Beispiel:

```apache
<Directory /var/www/html/nachweis/public>
    AllowOverride All
    Require all granted
</Directory>
```

Danach Apache neu laden:

```bash
sudo systemctl reload apache2
```

## Typische Installationsprobleme

### Der Aufruf von install.php führt zur Anmeldung

Meist existiert bereits eine `config/config.php`. Das kann nach einer früheren oder abgebrochenen Installation vorkommen. Ab Version 1.0.2 kann der Installer eine vorhandene Konfiguration prüfen und die Einrichtung fortsetzen. Alternativ kann eine offensichtlich unvollständige Konfiguration nach vorheriger Sicherung gelöscht werden.

### Es wird keine config.php erstellt

Prüfe:

- Existiert der Ordner `config`?
- Ist er für den PHP-/Webserver-Benutzer beschreibbar?
- Zeigt der im Installer genannte Pfad auf das erwartete Verzeichnis?
- Verhindern SELinux, AppArmor oder Hosting-Einschränkungen das Schreiben?
- Ist auf dem Datenträger ausreichend Speicherplatz vorhanden?

Der Installer zeigt den tatsächlichen Konfigurationspfad sowie den Schreibstatus an. Die Datei wird zuerst temporär geschrieben, anschließend atomar umbenannt und abschließend auf Existenz und Mindestgröße geprüft.

### Apache meldet „FilesMatch was not closed“

Ersetze `public/.htaccess` durch die mitgelieferte aktuelle Version. Der relevante Block muss mehrzeilig geschlossen sein:

```apache
<FilesMatch "^(config\.php|.*\.sql)$">
    Require all denied
</FilesMatch>
```

### Datenbankverbindung fehlgeschlagen

Prüfe Host, Port, Datenbankname, Benutzer und Passwort. Bei einer Datenbank auf demselben Server funktionieren je nach MySQL-Konfiguration entweder `127.0.0.1` oder `localhost`.

## Deutsche Datumsanzeige

Die Anwendung übersetzt Wochentage intern und ist deshalb nicht von der installierten Server-Locale abhängig. Angezeigt werden beispielsweise:

```text
Mo. 27.07.
Dienstag
KW 31
29.07.2026
```

Die Standardzeitzone ist `Europe/Berlin`. Sommer- und Winterzeit werden durch PHP automatisch berücksichtigt.

## PWA

Die Anwendung kann über einen unterstützten Browser auf dem Startbildschirm installiert werden. Sobald der Browser die Installation anbietet, erscheint im Menü die Schaltfläche „App installieren“.

Der Service Worker speichert statische Dateien und bereits abgerufene GET-Seiten. Verbindliche Änderungen, Einträge und Wochenabschlüsse benötigen weiterhin eine Serververbindung. Bei fehlender Verbindung erscheint ein Offline-Hinweis.

## SMTP

SMTP-Daten können im Administrationsbereich gepflegt werden. In Version 1.1.0 nutzt der eigentliche Versand weiterhin die PHP-Mailfunktion. Für einen echten SMTP-Versand ist die spätere Einbindung von PHPMailer vorgesehen. Absenderadresse und Absendername müssen gepflegt sein, damit Benachrichtigungen versendet werden.

## Sicherheit und Betrieb

- HTTPS aktivieren
- tägliche Datenbanksicherungen einrichten
- `config/config.php` außerhalb des DocumentRoot belassen
- PHP- und Webserver-Updates regelmäßig installieren
- starke Passwörter verwenden
- Audit-Protokoll regelmäßig prüfen
- Installer nach erfolgreicher Einrichtung serverseitig sperren oder entfernen, sofern keine Reparaturinstallation benötigt wird

## Update von 1.0.x auf 1.1.0

1. Anwendung und Datenbank sichern.
2. Die vorhandene `config/config.php` separat sichern.
3. Neue Programmdateien einspielen, die bestehende `config/config.php` jedoch nicht überschreiben.
4. Browser-Cache bzw. installierte PWA einmal neu laden, damit der neue Service Worker aktiv wird.
5. Anmeldung, Wochenansicht und E-Mail-Einstellungen prüfen.

Für dieses Update sind keine neuen Datenbanktabellen erforderlich.

## Änderungen in Version 1.1.0

- deutsche Wochentage unabhängig von der Server-Locale
- deutsches Datumsformat und Zeitzone `Europe/Berlin`
- deutsche Statusbezeichnungen in der Oberfläche
- erweiterte Systemprüfung im Installer
- ausführliche Linux-, Apache- und XAMPP-Hinweise
- sicherere Session- und HTTP-Header
- Session-ID-Wechsel nach erfolgreicher Anmeldung
- verbesserte PWA mit Installationsschaltfläche und Offline-Hinweis
- aktualisierter Service-Worker-Cache
- Versionsanzeige auf 1.1.0 aktualisiert

## Enthaltene Kernfunktionen

- Rollen Administrator, Ausbilder und teilnehmende Person
- Durchgänge und individuelle Regelarbeitszeit
- Wochenansicht mit Tätigkeiten, Kategorien und Zeitanteilen
- verbindlicher Wochenabschluss mit Sperrung
- Prüfung, sichtbare und interne Anmerkungen
- Rückgabe zur Überarbeitung und abschließende Bestätigung
- Dashboard und Kategorieauswertung
- Benutzer-, Durchgangs-, Kategorien- und SMTP-Einstellungen
- Audit-Protokoll
- responsive PWA

## Änderungen in Version 2.0.0

- Benutzer können nachträglich bearbeitet, aktiviert oder deaktiviert werden.
- Rolle, Durchgang, betreuende Person und Regelarbeitszeit können geändert werden.
- Passwörter lassen sich beim Bearbeiten optional neu setzen.
- Durchgänge können bearbeitet und aktiviert oder deaktiviert werden.
- Kategorien können einschließlich Beschreibung, Farbe, Sortierung und Status bearbeitet werden.
- Inaktive Kategorien bleiben in bestehenden Nachweisen erhalten, stehen aber nicht mehr für neue Einträge zur Auswahl.

## Version 2.0.0 – neues Bedienkonzept

Die Wochenansicht wurde vollständig überarbeitet. Der Arbeitsnachweis stellt nun die dokumentierten Tätigkeiten in den Mittelpunkt; Zeitangaben werden nur noch ergänzend dargestellt.

Neu sind insbesondere:

- moderne, responsive Navigation und überarbeiteter Seitenkopf
- Wochenübersicht mit Tätigkeiten, Kategorien und dokumentierten Tagen
- anklickbare Tageskarten mit Kategorie-Chips
- Tagesjournal für den ausgewählten Wochentag
- Tätigkeitserfassung in einem seitlichen Editor
- bestehende Tätigkeiten direkt bearbeiten oder löschen
- Umschaltung zwischen Kalender- und Berichtsansicht
- kompakte Wochenzusammenfassung und Schnellaktion zum Abschluss
- optimierte Mobilansicht mit unterer App-Navigation

Für das Update sind keine Änderungen an der bestehenden Datenbank notwendig. Die vorhandene `config/config.php` darf beim Austausch der Dateien nicht überschrieben werden.


## Änderungen in Version 2.1.1

- eigenes, zentral steuerbares DRK-Design-System mit CSS-Variablen für Abstände, Radien, Schatten und Farben
- großzügigere Abstände zwischen Begrüßung, Wochenüberschrift und Statuskarten
- einheitlich hohe Dashboardkarten mit Icons und klarer Informationshierarchie
- Startseite mit Fokus auf Tätigkeiten, dokumentierte Tage und genutzte Kategorien statt auf Arbeitszeit
- Benutzer-Menü oben rechts mit Profil, Passwortänderung, Benachrichtigungseinstellungen und Abmeldung
- Profil und Abmeldung aus der linken Navigation entfernt
- schmalere und aufgeräumte Sidebar mit rollenabhängigen Hauptpunkten
- letzte sichtbare Rückmeldung des Ausbilders auf dem Teilnehmer-Dashboard
- kompakte Erklärung des Workflows sowie Übersicht der zuletzt dokumentierten Tätigkeiten
- überarbeitete mobile Navigation und mobil nutzbares Benutzer-Menü
- neue wiederverwendbare UI-Elemente und SVG-Icons ohne externe Abhängigkeiten

Für das Update von Version 2.0.0 sind keine Datenbankänderungen erforderlich. Die vorhandene `config/config.php` darf nicht überschrieben werden.

## Version 2.1.1

- Darstellungsfehler im Benutzer-Menü behoben.
- Lange Menüpunkte umbrechen nun sauber und ragen nicht mehr aus dem Dropdown heraus.
- Breite und Position des Dropdowns passen sich an kleine Browserfenster an.
- Benutzername und Organisationsname werden bei wenig Platz gekürzt statt abgeschnitten.
- Mobile Darstellung des Headers weiter stabilisiert.


## Änderungen in Version 2.2.2

- Vollständiger Dark Mode für Header, Navigation, Karten, Formulare, Tabellen, Dialoge und Benutzer-Menü.
- Farbschema im Benutzer-Menü auf **Hell**, **Dunkel** oder **System** einstellbar.
- Die Auswahl wird lokal im Browser gespeichert und beim nächsten Aufruf vor dem Rendern angewendet.
- Bei Auswahl **System** folgt die Anwendung automatisch der Betriebssystemeinstellung.
- Für Teilnehmende wird die Rollenbezeichnung im Kopfbereich ausgeblendet; Ausbilder- und Administratorrollen bleiben sichtbar.
- Verbesserte Kontraste, Fokusdarstellung, Scrollbars und reduzierte Animationen bei aktivierter Systemeinstellung „Bewegung reduzieren“.
- PWA-Cache und Versionsanzeige auf 2.2.2 aktualisiert.

Für das Update sind keine Änderungen an der Datenbank erforderlich. Die vorhandene `config/config.php` muss beibehalten werden.


## Änderungen in Version 2.7.5

- neues Ausbilder- und Administrator-Dashboard als echter Arbeitskorb
- rollenbezogen gefilterte Kennzahlen für eingereichte, offene, zurückgegebene und bestätigte Wochen
- neuer Prüfungsarbeitskorb mit Status-Tabs, Suche und Durchgangsfilter
- moderne Kartenansicht der zu prüfenden Nachweise mit Tätigkeits- und Kommentaranzahl
- neue Übersicht aller zugeordneten Teilnehmenden
- Teilnehmerdetailseite mit vollständiger Historie der Wochennachweise
- vollständig überarbeitete Nachweisprüfung als chronologischer Wochenbericht
- sichtbare und interne Anmerkungen direkt in der Prüfungsansicht
- klarer Workflow zum Bestätigen oder Zurückgeben eines Nachweises
- überarbeitete Auswertungen mit Tätigkeitsfokus, Kategorien und Monatsentwicklung
- rollenabhängige Navigation um „Teilnehmende“ ergänzt
- vollständige Dark-Mode- und Mobilunterstützung der neuen Bereiche
- keine Datenbankmigration erforderlich

### Updatehinweis

Die vorhandene `config/config.php` muss beim Einspielen erhalten bleiben. Nach dem Update sollte die PWA beziehungsweise der Browser einmal vollständig neu geladen werden, damit der Cache `2.7.3` aktiv wird.

## Version 2.7.5 – Erweiterte Auswertungen

- Filter nach Jahr, Monat und Person
- Tortendiagramm zur Kategorienutzung nach dokumentiertem Zeitanteil
- Kategorienlegende mit Tätigkeitsanzahl, Stunden und prozentualem Anteil
- Jahresverlauf der dokumentierten Stunden je Monat
- Soll-/Ist-Auswertung der Stundenauslastung pro Person
- Anzeige bestätigter Wochenberichte
- responsive Auswertungstabellen und vollständige Dark-Mode-Unterstützung

Die Diagramme werden ohne externe JavaScript-Bibliothek erzeugt und stehen damit auch innerhalb der PWA zuverlässig zur Verfügung.


## Version 2.7.5 – Mehrfachbetreuung

- Pro teilnehmender Person können mehrere betreuende Personen ausgewählt werden.
- Alle zugeordneten Ausbilder erhalten die Information beim Abschluss eines Wochennachweises.
- Prüfungsarbeitskorb, Teilnehmendenansicht und Auswertungen berücksichtigen sämtliche Zuordnungen.
- Vorhandene Einzelzuordnungen werden automatisch in die neue Zuordnungstabelle übernommen.
- Die Datenbanktabelle `user_supervisors` wird bei ausreichenden Datenbankrechten automatisch angelegt.


## Version 2.7.5 – Kontrastfix Prüfungsarbeitskorb

- Statusfilter im Prüfungsarbeitskorb optisch vereinheitlicht.
- Aktiver Filter verwendet zuverlässig DRK-Rot mit weißer Schrift.
- Leere Filter bleiben dezent, aber gut lesbar.
- Zähler als kontrastreiche Badges und vollständige Klickfläche.
- Hover-, Fokus-, Light- und Dark-Mode-Zustände korrigiert.


## Fehlerkorrektur 2.7.3

- Angelegte Tätigkeiten werden im Kanbanboard zuverlässig dem jeweiligen Wochentag zugeordnet.
- Ältere Datenbanken mit einem `DATETIME`-Feld für `planned_date` werden ebenfalls unterstützt.
- Die Abfrage normalisiert das Datum serverseitig und sortiert Karten stabil.
- Die ausgewählte teilnehmende Person bleibt nach dem Speichern korrekt markiert.

## Tätigkeiten-Kanbanboard (Version 2.7.5)

Ausbilder und Administratoren finden im Hauptmenü den Bereich **Tätigkeiten**. Dort können sie pro teilnehmender Person und Kalenderwoche Tätigkeiten anlegen, kategorisieren, beschreiben, bearbeiten und löschen. Die sieben Wochentage werden als Kanban-Spalten dargestellt. Karten lassen sich per Drag-and-drop auf einen anderen Tag verschieben.

Die dafür benötigte Tabelle `planned_activities` wird beim ersten Aufruf automatisch angelegt. Der Datenbankbenutzer benötigt dafür einmalig das Recht `CREATE TABLE`. Alternativ kann die Tabelle aus `database.sql` manuell angelegt werden.


## Korrektur in Version 2.7.5

- Der Dialog „Tätigkeit hinzufügen“ verwendet nun korrekt das vorhandene Slide-over-Panel.
- Die Eingabemaske erscheint wieder über der abgedunkelten Seite.
- Darstellung, Scrollverhalten, Dark Mode und mobile Abstände wurden abgesichert.


## Lesende Tätigkeitenansicht für Teilnehmende (Version 2.7.5)

Teilnehmende sehen den Menüpunkt **Tätigkeiten** nun ebenfalls. Dort werden ausschließlich die für die eigene Person geplanten Tätigkeiten der gewählten Kalenderwoche angezeigt. Die Ansicht ist vollständig lesend: Tätigkeiten können nicht angelegt, verschoben, bearbeitet oder gelöscht werden. Ausbilder und Administratoren behalten den bisherigen vollständigen Bearbeitungszugriff.

## Tätigkeitendetails und vorausgefüllter Arbeitsnachweis (Version 2.7.5)

- Ein Klick auf eine geplante Tätigkeit öffnet eine übersichtliche Detailansicht.
- Angezeigt werden Wochentag, Datum, Kategorie, Beschreibung beziehungsweise Hinweise, Ersteller und Wiederholungsstatus.
- Teilnehmende können aus der Detailansicht den passenden Arbeitsnachweis öffnen.
- Datum, Kategorie, Tätigkeitsbezeichnung und Beschreibung werden aus der Planung vorausgefüllt.
- Die Zeitangabe bleibt bewusst offen und wird von der teilnehmenden Person ergänzt.
- Der Zugriff ist serverseitig auf eigene geplante Tätigkeiten und die betreffende Kalenderwoche begrenzt.


## Version 2.7.6 – Tätigkeitendialog und Übernahmestatus

- Tätigkeitendetails als kontrastreiches, responsives Dialogfenster überarbeitet
- Beschreibung, Kategorie, Datum, Wiederholung und anlegende Person klar gegliedert
- Schaltfläche „In Arbeitsnachweis übernehmen“
- übernommene Tätigkeiten werden mit einem grünen Haken markiert
- Doppelübernahme wird im Dialog verhindert
- automatische Erweiterung von `work_entries` um `planned_activity_id`


## Version 2.7.8 – Darstellungsfix

- Übernahmestatus in Tätigkeitskarten auf einen kompakten grünen Haken reduziert.
- Kategorie und Übernahmestatus überlagern sich nicht mehr.
- Schließen-Schaltfläche des Tätigkeitendialogs bleibt im Hell- und Dunkelmodus auch bei Hover und Tastaturfokus sichtbar.


## Version 2.8.0 – öffentliche Tätigkeitsanforderungen

Über `?r=request-activity` steht ein öffentliches Formular zur Verfügung. Abgefragt werden Tätigkeit, Kategorie, genaue Beschreibung, Wiederholung, Mehrwert sowie Name und Erreichbarkeit der anleitenden Person.

Ausbilder und Administratoren finden die Anfragen im Menü **Tätigkeitsanfragen**. Dort können sie Vorschläge annehmen oder ablehnen. Beim Annehmen werden eine teilnehmende Person und ein Datum gewählt. Wiederkehrende Anfragen werden ab dem gewählten Wochentag bis zum Ende des Durchgangs als Serie angelegt. Das Mehrwertfeld wird nicht in den Wochenplan übernommen; die Angaben zur Anleitung werden der Tätigkeitsbeschreibung hinzugefügt.


## Version 2.8.2 – geschätzter Zeitaufwand
- Öffentliches Anfrageformular um den geschätzten Zeitaufwand erweitert.
- Feldbeschriftung wechselt dynamisch zwischen einmaligem Aufwand und Aufwand pro Woche.
- Zeitaufwand wird im Prüfungsarbeitskorb angezeigt und bei Annahme in den Wochenplan übernommen.
- Anzeige im Detaildialog der geplanten Tätigkeit.


## Version 2.8.3 – Wiederkehrende Tätigkeiten kopieren

Administratoren können im neuen Verwaltungsbereich „Wiederkehrende kopieren“ alle wiederkehrenden Tätigkeitsserien eines Durchgangs auf einen anderen Durchgang übertragen. Die Zuordnung der bisherigen teilnehmenden Personen zu den Personen des Zieldurchgangs wird vor dem Kopieren festgelegt. Wochentag, Titel, Beschreibung, Kategorie und geschätzter Zeitaufwand bleiben erhalten; die Termine werden automatisch passend zum Zeitraum des Zieldurchgangs neu erzeugt. Bereits vorhandene gleichartige Serien werden übersprungen.


## Version 2.8.4 – Hinweis bei abgeschlossenen Wochen

- Teilnehmende erkennen in der Tätigkeitenübersicht bereits am Schloss-Symbol, dass die ausgewählte Kalenderwoche abgeschlossen ist.
- Im Detaildialog wird die Übernahme in den Arbeitsnachweis deaktiviert und ein verständlicher Hinweis angezeigt.
- Auch direkte oder ältere Übernahmelinks werden serverseitig geprüft und mit einer Fehlermeldung abgefangen.
- Eingereichte und bestätigte Wochen bleiben unverändert gesperrt; Wochen in Überarbeitung können weiterhin bearbeitet werden.


## Version 2.8.5 – Korrektur der Wochensperre im Tätigkeitsdialog

- Sperrhinweise und Schloss-Metadaten bleiben bei offenen Wochen zuverlässig ausgeblendet.
- CSS-Regeln überschreiben das HTML-Attribut `hidden` nicht mehr.
- Statuswerte werden vor der Prüfung normalisiert.
- Nur `submitted` und `approved` sperren die Übernahme; `open` und `revision` bleiben bearbeitbar.


## Version 2.8.6 – Deine nächsten Aufgaben auf der Übersicht

- Auf der Übersicht der teilnehmenden Person erscheint ein neuer, hervorgehobener Bereich „Deine nächsten Aufgaben“.
- Die nächsten sechs geplanten Tätigkeiten werden direkt aus der Tätigkeitenübersicht geladen.
- Angezeigt werden Datum, Titel, Kategorie, geschätzter Zeitaufwand und Wiederholungsstatus.
- Bereits übernommene Tätigkeiten sind mit einem grünen Haken gekennzeichnet.
- Jeder Eintrag führt direkt in die passende Kalenderwoche der Tätigkeitenübersicht.
- Responsive Darstellung und Dark Mode ergänzt.


## Version 2.8.7 – Aufgaben direkt unter der Kalenderwoche

- Der Bereich „Deine nächsten Aufgaben“ steht auf der Teilnehmenden-Übersicht nun unmittelbar unter der aktuellen Kalenderwoche.
- Die Statuskacheln folgen erst danach, sodass geplante Tätigkeiten direkt nach dem Anmelden ins Auge fallen.
- Funktion und Inhalt der Aufgabenübersicht bleiben unverändert.


## Version 2.8.8 – Erweiterte Kurzanleitung
- Der Block „So funktioniert dein Arbeitsnachweis“ enthält nun fünf Schritte einschließlich „Tätigkeiten einsehen“.
- Das Fragezeichen oben rechts öffnet einen ausführlichen, responsiven Hilfedialog.
- Der erste Schritt verweist auf den Wochenplan und den Menüpunkt „Tätigkeiten“.
- Light Mode, Dark Mode, Tastaturbedienung und Schließen per Hintergrundklick werden unterstützt.


## Version 2.8.9 – Arbeitsnachweis im Schnellzugriff

- Der rote Button „Arbeitsnachweis öffnen“ steht auf dem Teilnehmer-Dashboard nun rechts neben der aktuellen Kalenderwoche.
- Auf schmalen Displays wird der Button direkt unter der Kalenderwoche über die volle Breite dargestellt.
- Der bisherige Button unterhalb der Statistik-Kacheln wurde entfernt.


## Version 2.8.10 – Kontrastreicher Hilfe-Dialog

- Hilfe-Dialog mit vollständig deckendem weißen Hintergrund.
- Nur der Seitenhintergrund wird abgedunkelt und leicht weichgezeichnet.
- Schritte in einer übersichtlichen zweispaltigen Kartenansicht; erster Schritt über die volle Breite hervorgehoben.
- Verbesserte Kontraste für Überschriften, Beschreibungstexte, Schließen-Schaltfläche und Tippbereich.
- Auf kleinen Displays einspaltige, platzsparende Darstellung.
- Die helle Hilfeansicht bleibt auch im Dark Mode bewusst weiß und gut lesbar.


## Version 2.8.11 – Modernes Hilfe-Symbol

- Das bisherige einfache Fragezeichen wurde durch ein modernes, plakettenförmiges Hilfe-Icon ersetzt.
- Der Hilfe-Schnellzugriff ist als runder weißer Button mit Schatten gestaltet.
- Beim Überfahren wechselt der Button in DRK-Rot mit weißem Symbol.
- Fokusdarstellung, Dark Mode und mobile Bedienung wurden angepasst.


## Version 2.9.0 – Wiederkehrende Tätigkeiten als Serie verwalten

- Wiederkehrende Tätigkeiten können wahlweise als einzelner Termin oder als gesamte Serie bearbeitet werden.
- Titel, Beschreibung, Kategorie, geschätzter Zeitaufwand und Wochentag lassen sich auf alle bearbeitbaren Termine des Durchgangs übertragen.
- Eine vollständige Serie kann mit einer Sicherheitsabfrage gelöscht werden.
- Bereits in einen Arbeitsnachweis übernommene Termine sowie Termine in eingereichten oder bestätigten Wochen bleiben geschützt und unverändert.
- Bearbeitung und Löschung von Serien werden im Audit-Protokoll dokumentiert.


## Version 2.9.1 – Benutzeraktivierung per E-Mail

- Neue Benutzer erhalten nach dem Anlegen automatisch eine Willkommensmail mit einem 48 Stunden gültigen Aktivierungslink.
- Das persönliche Passwort wird durch die eingeladene Person selbst festgelegt; ein Startpasswort durch die Administration ist nicht mehr erforderlich.
- Aktivierungslinks werden ausschließlich gehasht in `account_activation_tokens` gespeichert, sind einmalig verwendbar und verfallen automatisch.
- Die Benutzerverwaltung zeigt „Konto aktiviert“, „Einladung ausstehend“ oder „Einladung abgelaufen“.
- Ausstehende oder abgelaufene Einladungen können durch Administratoren erneut versendet werden.
- Der E-Mail-Prozess „Einladung neuer Benutzer“ kann in den SMTP-Einstellungen separat ein- oder ausgeschaltet werden.
- Für korrekte Links muss `base_url` in `config/config.php` auf die öffentlich erreichbare Adresse gesetzt sein.


## Version 2.9.2 – Benutzer löschen und letzter Login

- In der Benutzerverwaltung wird der letzte erfolgreiche Login mit Datum und Uhrzeit angezeigt.
- Konten ohne bisherige Anmeldung werden mit „Noch nie“ gekennzeichnet.
- Administratoren können andere Benutzerkonten nach einer deutlichen Sicherheitsabfrage dauerhaft löschen.
- Das eigene aktuell angemeldete Administratorkonto kann nicht gelöscht werden.
- Beim Löschen einer teilnehmenden Person werden deren persönliche Arbeitsnachweise und Planungen entfernt.
- Von gelöschten Ausbildern oder Administratoren erstellte Tätigkeiten und Kommentare bleiben erhalten und werden dem ausführenden Administrator zugeordnet.
- Löschvorgänge werden im Audit-Protokoll dokumentiert.


## Version 2.9.4 – Mobile UI Polish

- Mobile Bottom-Navigation für Teilnehmende auf fünf gleich breite Punkte erweitert.
- Neuer Schnellzugriff „Tätigkeiten“ in der unteren Navigation.
- Aktiver Menüpunkt wird mit DRK-rotem Icon und Indikator hervorgehoben.
- Ausrichtung, Abstände und Safe-Area-Unterstützung für Android und iOS verbessert.
- Kopfbereich und Dashboard auf Smartphones kompakter gestaltet.
- Der Schnellzugriff „Arbeitsnachweis öffnen“ steht ab 400 px Bildschirmbreite neben der Kalenderwoche und fällt auf sehr schmalen Displays darunter.


## Version 2.9.4 – Filter Tätigkeitsanfragen
- Aktiver Statusfilter wird einheitlich mit rotem Hintergrund und weißer Schrift dargestellt.
- Zähler-Badges für alle Filter einschließlich „Alle“.
- Der zuletzt verwendete Filter wird lokal im Browser gespeichert.
- Optimierte Darstellung im Light Mode, Dark Mode und auf Mobilgeräten.


## Version 2.9.5 – Verständliche Fehlerseiten

- Zentrale DRK-konforme Fehlerseite für abgelaufene Sitzungen/CSRF-Fehler (HTTP 419).
- Verständliche Hinweise und passende Aktionen statt weißer Seite mit Rohtext.
- Fehlerseiten für fehlende Berechtigung, Nur-Lese-Zugriff, nicht gefundene Inhalte und Datenbankfehler.
- Keine sensiblen technischen Details werden angezeigt; ein kurzer Fehlercode erleichtert die Zuordnung.
- Light-/Dark-Mode sowie mobile/PWA-Darstellung werden unterstützt.
