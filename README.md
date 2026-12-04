
# DRK Arbeitsnachweis

Eine selbst gehostete PHP/MySQL-Anwendung für digitale Wochenberichte, etwa im BFD, FSJ oder in der Ausbildung. Teilnehmende dokumentieren Tätigkeiten und reichen Wochenberichte ein. Ausbilder prüfen Berichte, planen Aufgaben und verwalten den Tätigkeitspool. Die Anwendung bietet außerdem Auswertungen, ein Audit-Protokoll und optionale E-Mail-Benachrichtigungen.

## Einstieg

- [Installation, Updates und Mailversand](SETUP.md)
- [Versionsverlauf](CHANGELOG.md)

Für die Installation brauchst du PHP ab 8.2, eine leere MySQL- oder MariaDB-Datenbank und einen Webserver mit `public/` als Dokumentenstamm. Der Webinstaller legt die Tabellen und das erste Administratorkonto an.

## Veröffentlichung

Das Repository enthält eine Beispielkonfiguration. Produktive Konfigurationen, Datenbankexporte und personenbezogene Daten gehören nicht in die Versionsverwaltung. Vor einer öffentlichen Veröffentlichung bitte eine passende Lizenz festlegen und die Freigabe für DRK-Name und -Kennzeichen klären.
