<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/images/banner-en-dark.webp">
  <source media="(prefers-color-scheme: light)" srcset="docs/images/banner-en-light.webp">
  <img src="docs/images/banner-en-light.webp" alt="DeclarationOfMembership: Admidio-Plugin für Online-Mitgliedsanträge (Online-Antrag, Prüfung und Aufnahme, Übernahme als Mitglied)" width="100%">
</picture>

# Beitrittserklärung für Admidio (declarationofmembership)

🇬🇧 [English](README.md) · 🇩🇪 **Deutsch**

[![Admidio 6](https://img.shields.io/badge/Admidio-6.x-0c3550)](https://www.admidio.org)
[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777bb4)](https://www.php.net)
[![Lizenz: GPL-2.0-only](https://img.shields.io/badge/Lizenz-GPL--2.0--only-blue)](LICENSE)
[![Release](https://img.shields.io/github/v/release/rmbinder/DeclarationOfMembership)](https://github.com/rmbinder/DeclarationOfMembership/releases)

Eine Online-Beitrittserklärung für [Admidio](https://www.admidio.org): Interessierte füllen das Formular aus, die Daten landen
als Registrierung oder Antrag in Admidio. Mit dem optionalen Antragsverfahren nehmen Genehmiger die Anträge an oder lehnen sie ab,
Papieranträge lassen sich ebenfalls erfassen, und ein Archiv mit Löschfristen und Löschprotokoll unterstützt den Datenschutz.

- Version 4.0.0-beta.3, Plugin-ID `declarationofmembership`
- Repository: <https://github.com/rmbinder/DeclarationOfMembership>
- Downloads: <https://github.com/rmbinder/DeclarationOfMembership/releases>
- Lizenz: GPL-2.0-only

Ausführliche Anleitung: [Dokumentation](docs/documentation-de.pdf) (deutsch, PDF) · [Documentation](docs/documentation-en.pdf) (English, PDF)

## Inhalt

1. [Voraussetzungen](#voraussetzungen)
2. [Installation](#installation)
3. [Update von Version 3.x](#update-von-version-3x)
4. [Einstellungen](#einstellungen)
5. [Antragsverfahren (optional)](#antragsverfahren-optional)
6. [Genehmiger, Papieranträge und Archiv](#genehmiger-papieranträge-und-archiv)
7. [Löschprotokoll und Datenschutz-Rolle](#löschprotokoll-und-datenschutz-rolle)
8. [Wartungsjob (Cron)](#wartungsjob-cron)
9. [Webserver: Ordner der Dokumente schützen](#webserver-ordner-der-dokumente-schützen)
10. [Spamschutz](#spamschutz)
11. [Menüpunkt](#menüpunkt)
12. [Deinstallation](#deinstallation)

## Voraussetzungen

Version 4.0 benötigt Admidio 6.0 oder neuer und PHP 8.2 oder neuer. Für Admidio 5 bitte Version 3.0.2 verwenden.

## Installation

1. Unter Administration > Plugin-Manager die Zip-Datei des Plugins hochladen.
   (Alternativ den Ordner 'declarationofmembership' in den Ordner 'plugins' von Admidio kopieren.)
2. Das Plugin im Plugin-Manager installieren. Unter 'Erweiterungen' wird ein Menüpunkt angelegt.
3. Die Einstellungen stehen unter Einstellungen > Erweiterungen > ONLINE - Beitrittserklärung.

## Update von Version 3.x

Version 3.x war im Ordner 'DeclarationOfMembership' installiert. Ab Version 4.0 werden Ordner und
Plugin-ID kleingeschrieben: 'declarationofmembership'.

1. Die Datenbank und den Ordner adm_my_files sichern.
2. Admidio auf Version 6 aktualisieren. Einstellungen, Menüpunkt und Registrierungen bleiben erhalten.
3. Die Zip-Datei von Version 4.0 (Ordner 'declarationofmembership') im Plugin-Manager hochladen.
   Das Plugin wird installiert und aktiviert.
4. Je nach System wird der alte Ordner 'DeclarationOfMembership' in 'declarationofmembership' umbenannt
   oder er bleibt bestehen. Steht das alte Plugin 'DeclarationOfMembership' noch im Plugin-Manager
   (z. B. unter 'Inkompatible Plugins', weil es keine plugin.json hat), mit dem Papierkorb-Symbol
   ('Plugin entfernen') entfernen. Die Rückfrage meldet, dass alle Daten des Plugins gelöscht werden,
   entfernt werden aber nur die alten Dateien: Einstellungen, Menüpunkt und Registrierungen bleiben erhalten.

Die Einstellungen aus Version 3.x werden übernommen, und der vorhandene Menüpunkt zeigt nun auf den neuen Ordner
(Position und Sichtbarkeit bleiben unverändert). Die Datei system/install.php wird nicht mehr benötigt.

Wird das alte Plugin erst nach dem Hochladen von Version 4.0 entfernt, deaktiviert Admidio dabei unter Umständen
auch Version 4.0. Dann das Plugin im Plugin-Manager wieder aktivieren; sonst geht nichts verloren.

## Einstellungen

Einstellungen → Erweiterungen → ONLINE - Beitrittserklärung fasst die Karten nach Zweck zusammen:

1. **Formular und Felder:** *Anzeigefelder*, *Pflichtfelder und Infotexte*, *Optionen des Formulars* (Kiosk-Modus,
   automatischer Anmeldename, Spamschutz) und *Automatische Antwortmail*.
2. **Antragsverfahren:** die Karte *Antragsverfahren* (an/aus, Opt-in, Ablehnen, Zugangsdaten, Vorstandsbeschluss,
   Texte) und die Organisation für Anträge von Besuchern.
3. **Rollen und Berechtigungen:** alle Rollenauswahlen in einer Karte: Rolle für Antragsteller und Rolle bei Aufnahme,
   Genehmiger (Antragsliste), Datenschutz (Löschprotokoll), Zugriff auf die Einstellungen und die Sichtbarkeit des
   Menüeintrags. Genehmiger, Datenschutz und Einstellungen können nur Administratoren ändern.
4. **Papieranträge, Löschfristen und Protokoll.**

Das Plugin legt selbst keine Rollen an. Neben jeder Rollenauswahl stehen für Benutzer, die Rollen verwalten dürfen, die Links
*Rollen verwalten* (Gruppen & Rollen von Admidio) und *Neue Rolle anlegen*; nach dem Speichern einer neuen Rolle kehrt Admidio
zu den Einstellungen zurück, wo die Rolle ausgewählt werden kann. Vorher nicht gespeicherte Einstellungen gehen verloren.
Die Rolle für Antragsteller braucht unter Gruppen & Rollen → Rolle bearbeiten diese Schalter:

- *Standardrollen bei der Registrierung zuweisen*: aus (Admidio verlangt sie bei mindestens einer anderen Rolle, z. B. der Mitgliederrolle)
- unter *Berechtigungen* keine Rechte angehakt
- *Rollenmitgliedschaft sehen* und *Profile der Rollenmitglieder einsehen*: *Niemand* oder *Leitende*, damit Antragsteller
  einander nicht sehen
- keine Mitglieder von Hand hinzufügen; die Antragsteller ordnet das Plugin zu

## Antragsverfahren (optional)

Ohne Antragsverfahren wird jede Beitrittserklärung wie bisher als Registrierung in Admidio gespeichert.
Mit Antragsverfahren (Einstellungen > Erweiterungen > ONLINE - Beitrittserklärung > Antragsverfahren;
die Rollen vorher unter *Rollen und Berechtigungen* auswählen) wird der Antragsteller als Kontakt ohne Anmeldung in der
Rolle für Antragsteller gespeichert. Optional muss er zuerst seine E-Mail-Adresse bestätigen (Double-Opt-in).
Berechtigte Rollen nehmen die Antragsteller in der Antragsliste auf oder lehnen sie ab; aufgenommene Antragsteller werden
Mitglied der gewählten Rolle bei Aufnahme.

## Genehmiger, Papieranträge und Archiv

Angemeldete Benutzer mit Zugriff auf die Antragsliste (Genehmiger) landen beim Öffnen des Menüeintrags in der Antragsliste;
Besucher sehen das Formular. In der Liste können Genehmiger:

- einen unterschriebenen Papierantrag erfassen (*Papierantrag erfassen*). Er gilt sofort als bestätigt: keine Bestätigungsmail,
  keine automatische Antwortmail. Gespeichert werden das Datum der Unterschrift und der Genehmiger, der ihn erfasst hat.
  Optional kann der eingescannte Antrag als PDF, JPG oder PNG hochgeladen werden (Standard bis 5 MB, nie mehr als
  `upload_max_filesize` und `post_max_size` des Servers). Der Dateityp wird anhand des Inhalts geprüft.
- das Dokument ansehen (*Dokument ansehen*). Nur Genehmiger können es öffnen; die Datei wird über ein Skript ausgeliefert,
  das die Rechte prüft.
- die Reiter *Angenommen* und *Abgelehnt* (Archiv) ansehen.

Mit der Option *Aufnahme per Vorstandsbeschluss* (Karte *Antragsverfahren*, standardmäßig aus) wird beim Annehmen eines
Antrags (online oder auf Papier) das Datum des Vorstandsbeschlusses abgefragt. Es ist mit heute vorbelegt, kann geändert
werden, darf nicht in der Zukunft liegen und wird im Reiter *Angenommen* angezeigt. Ist die Option aus, erscheint davon nichts.

Die Löschfristen werden zentral unter *Papieranträge, Löschfristen und Protokoll* eingestellt: angenommene Anträge
3 Jahre nach dem Ende der Mitgliedschaft in der Mitgliederrolle, abgelehnte oder gelöschte Anträge 3 Monate nach der
Entscheidung (Standardwerte; der Verein legt seine eigenen Fristen fest). Eine automatische Bereinigung löscht den
Archiveintrag und das Dokument, nie den Kontakt. Jeder Antrag erhält einen Eintrag in der Tabelle adm_plugin_pdm_records
(Status, Namen, Angaben zum Papierantrag, Verweis auf das Dokument; keine Formulardaten).

Die Bereinigung läuft einmal am Tag mit dem ersten Seitenaufruf, bei jedem Öffnen der Antragsliste und, falls eingerichtet,
mit den Wartungsjobs von Admidio (siehe unten). Abgelaufene unbestätigte Anträge werden dabei ebenfalls gelöscht.

## Löschprotokoll und Datenschutz-Rolle

Jede Löschung von Antragsdaten wird ins Löschprotokoll geschrieben (Tabelle adm_plugin_pdm_deletion_log): automatische
Löschungen nach Ablauf der Löschfrist, abgelaufene Bestätigungslinks, gelöschte Kontakte und manuelle Löschungen (Löschen
eines unbestätigten Antrags, Ablehnen mit *Abgelehnte Antragsteller löschen*). Ein Eintrag enthält Zeitpunkt, laufende
Nummer des Antrags, Status, Monat von Eingang und Entscheidung, Grund, Frist, Papierantrag ja/nein, Dokument gelöscht
ja/nein und den Auslöser (manuell, täglich, Antragsliste, Wartungsjob). Er enthält **keine Namen, E-Mail-Adressen oder
sonstigen Formulardaten** der Antragsteller und keinen Namen des Benutzers, der gelöscht hat. Die Einträge werden nach einer
eigenen Frist gelöscht (*Aufbewahrung Löschprotokoll*, Standard 3 Jahre, Karte *Papieranträge, Löschfristen und Protokoll*).

Das Protokoll wird über den Link in dieser Karte oder über *Löschprotokoll* in der Antragsliste geöffnet und kann als CSV
exportiert werden (UTF-8, Trennzeichen `;`, öffnet sich in Excel und LibreOffice).

Für Datenschutzbeauftragte ohne Administratorrechte deren Rolle unter *Datenschutz (Löschprotokoll)* in der Karte
*Rollen und Berechtigungen* auswählen (Einstellungen → Erweiterungen → ONLINE - Beitrittserklärung). Mitglieder dieser
Rollen sehen den Menüeintrag, wenn sie angemeldet sind, und landen direkt im Löschprotokoll. Sie dürfen das Protokoll nur
lesen und exportieren: Antragsliste, Archiv, Dokumente, Papieranträge und Einstellungen bleiben ihnen verschlossen, was
der Server bei jeder Seite prüft. Administratoren haben immer Zugriff.

## Wartungsjob (Cron)

Das Plugin meldet den Job `declarationofmembership:cleanup` bei den Wartungsjobs von Admidio 6 an. Er führt die oben
beschriebene Bereinigung unabhängig von Besuchern aus. Dazu auf dem Server einen Cronjob einrichten, zum Beispiel stündlich:

```
0 * * * * cd /path/to/admidio && php admidio --as=<admin login> maintenance:run
```

`maintenance:run` arbeitet je Organisation; bei mehreren Organisationen je Organisation eine Zeile mit
`--organization=<shortname>` ergänzen. Um nur diesen Job auszuführen, `--job=declarationofmembership:cleanup` verwenden.
Ohne Cronjob läuft die Bereinigung weiterhin mit dem täglichen Seitenaufruf und beim Öffnen der Antragsliste.

## Webserver: Ordner der Dokumente schützen

Die hochgeladenen Dokumente liegen in `adm_my_files/declarationofmembership/documents/` mit zufälligen Namen und ohne
Dateiendung. Unter **Apache** sperrt die mitgelieferte `.htaccess` den direkten Zugriff (`AllowOverride` muss das erlauben).
**nginx liest keine `.htaccess`**: Im `server`-Block der Website vor der PHP-`location` eine Regel ergänzen:

```nginx
location ^~ /adm_my_files/declarationofmembership/documents/ {
    deny all;
    return 404;
}
```

Danach die Konfiguration prüfen und neu laden: `nginx -t && systemctl reload nginx`. Zum Testen eine gespeicherte Datei
direkt aufrufen (`curl -I https://example.org/adm_my_files/declarationofmembership/documents/<file>`); die Antwort muss
403 oder 404 sein. *Dokument ansehen* funktioniert weiter, weil PHP die Datei selbst liest. Bei Docker oder einem Reverse
Proxy gehört die Regel auf den Server, der die Dateien ausliefert.

## Spamschutz

Das Formular ist geschützt durch ein unsichtbares Honeypot-Feld, eine Mindestzeit zum Ausfüllen und eine Grenze von
5 Beitrittserklärungen je Absender und 50 Beitrittserklärungen insgesamt pro Stunde. Zusätzlich wird entweder das unsichtbare
ALTCHA (Proof of Work im Browser, läuft auf dem eigenen Server, keine Cookies, keine Dritten; Standard) oder das Bild-Captcha
von Admidio verwendet. Die ALTCHA-Bibliotheken liegen unter libs/altcha-php und assets/altcha (MIT-Lizenz).

## Menüpunkt

Standardmäßig gelten die Rechte der Menüverwaltung von Admidio. Mit der Option *Menüeintrag anzeigen für: Besucher ohne
Anmeldung und berechtigte Rollen* (Einstellungen → Erweiterungen → ONLINE - Beitrittserklärung → Rollen und Berechtigungen)
wird der Menüeintrag Besuchern ohne Anmeldung angezeigt, außerdem Administratoren, den Rollen mit Zugriff auf die
Einstellungen oder die Antragsliste, den Datenschutz-Rollen (Löschprotokoll) und den unter *Menüeintrag zusätzlich für*
gewählten Rollen. Angemeldete Mitglieder sehen ihn dann nicht; der Link zum Formular funktioniert weiterhin für alle.
Neue Installationen verwenden diese Option standardmäßig; aus Version 3.x übernommene Installationen behalten ihre bisherige
Einstellung.

## Deinstallation

Das Plugin im Plugin-Manager entfernen. Alle Einstellungen des Plugins, unbestätigte Anträge, das Archiv der Anträge,
das Löschprotokoll und alle hochgeladenen Dokumente werden gelöscht; bereits gespeicherte Registrierungen und Mitglieder
bleiben erhalten. Der Ordner adm_my_files/declarationofmembership wird ebenfalls gelöscht. Um die Daten zu behalten,
das Plugin deaktivieren statt entfernen.
