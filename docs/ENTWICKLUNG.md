# Entwicklungsgrundlage

## Versionierung

Der erste gesicherte Stand der aktiven Testphase ist `v0.1.0` auf dem damaligen `dev`-Commit. Ein annotierter Git-Tag hält diesen Stand unveränderlich fest; die laufende Entwicklung bleibt auf `dev`. Kunden-App und Admin-App tragen dieselbe Produktversion in `package.json` und `package-lock.json`. Ein Versionstag allein löst keinen Deploy aus; dafür bleiben die bestehenden Branch-Workflows zuständig. Die native Capacitor-Versionierung wird erst mit den nativen Projekten eingerichtet.

## Technischer Stack

Für die lokale Entwicklung verwendet `start-dev.ps1` Laragons PHP 8.4 für den Symfony-Entwicklungsserver auf `127.0.0.1:6080` und die lokale MySQL-Datenbank. Der PHP-Pfad wird aus der Laragon-Installation auf dem Projektlaufwerk (optional über `LARAGON_ROOT`) ermittelt, damit ein anderes global installiertes PHP nicht versehentlich verwendet wird. Angular-Entwicklungsserver und die Android-USB-Portweiterleitung bleiben eigenständige Entwicklungsschritte; Laragons Start allein startet sie nicht.

Kundenbezogene E-Mail- und Push-Links verwenden weiterhin die kanonische Kunden-PWA-URL aus `APP_CLIENT_URL` beziehungsweise relative Pfade derselben App. Diese HTTPS-Adresse bleibt ohne native Installation vollständig im Browser nutzbar. Die native Kunden-App übernimmt ausschließlich die bekannten Kundenrouten ihres eigenen Ursprungs; dazu zählen Authentifizierung, Einladungen und Benachrichtigungsziele. Fremde Hosts, Admin-Links und unbekannte Pfade werden nicht übernommen. Die Link-Ziele und Parameter sind in `docs/KUNDENLINKS.md` aufgeführt. Im lokalen Android-Dev-Build ist dafür ausschließlich `http://localhost:4200` vorgesehen, erreichbar über eine zusätzliche ADB-Portweiterleitung. Die App-übergreifende Zuordnung öffentlicher HTTPS-Links erfordert für Android einen zur signierten Apotheken-App passenden App-Link-Intent und `/.well-known/assetlinks.json`, für iOS Universal Links mit Associated Domain und Apple-App-Site-Association-Datei. Diese Zuordnungen werden erst mit den jeweiligen separaten, signierten Apotheken-Builds aktiviert; der lokale Dev-Build darf keine Links der Apotheken-PWA abfangen. Ein erfolgreicher Passwort-Reset beendet den lokalen Kunden-Anmeldestatus, bevor der Link zur erneuten Anmeldung angeboten wird.

Die erste Android-Entwicklungsinstallation der Kunden-App liegt unter `client/android` und verwendet die eigenständige Kennung `at.floatbox.aesculapp.dev` mit dem Namen „AesculApp Dev“. Capacitor übernimmt den gebauten Angular-Client aus `client/dist/aesculapp/browser`; die PWA-Auslieferung bleibt davon getrennt. `npm run android:run` baut, synchronisiert und startet die Android-App; dafür sind Android SDK und JDK 21 nötig. Die erste native `versionName` entspricht `0.1.0` (mit `versionCode` 1). Der lokale Android-Entwicklungsbuild verwendet ausschließlich für USB-Debugging `http://localhost` als WebView-Ursprung und erlaubt HTTP zur lokalen API. `adb reverse tcp:6080 tcp:6080` verbindet den API-Port des Geräts mit dem Entwicklungs-PC; ohne laufende lokale API und diese aktive ADB-Verbindung ist keine Anmeldung möglich. `start-dev.ps1` bindet die API deshalb an IPv4 `127.0.0.1`; das Skript `run-android-dev.ps1` prüft die API, setzt die Portweiterleitung und baut/installiert die App auf dem freigegebenen Gerät. Diese HTTP-/Cleartext-Einstellung darf nicht für die Apotheken- oder eine veröffentlichte App übernommen werden. Die zweite Android-Testinstallation liegt unter `client/android-apotheke` und verwendet `at.stadtapotheke.trofaiach` mit eigenem App-Namen. Nur mit `AESCULAPP_NATIVE_TARGET=apotheke` wählt die Capacitor-Konfiguration dieses Projekt; `run-android-apotheke.ps1` setzt die Auswahl aufruflokal und baut Angular mit der separaten HTTPS-API-Konfiguration. Sie benötigt weder Laragon noch `adb reverse`. Der Apotheken-Server muss den nativen WebView-Ursprung `https://localhost` per CORS zulassen und für dessen Kunden-Refresh-Cookie `SameSite=None; Secure` ausgeben; die Browser-PWA und das Adminportal behalten `SameSite=Lax`. Die nativen Test- und Dev-Installationen dürfen keine Firebase-Konfiguration oder privaten Schlüssel austauschen. Der native Scanner-Adapter ist im Android-Entwicklungsbuild eingebaut; die Erkennungsqualität und der vollständige Belegfluss müssen mit echten QR-Codes auf Testgeräten geprüft werden, bevor die App funktional abgenommen oder verteilt wird.

Die zweite Android-Installation bleibt dieselbe Online-App mit Paketkennung `at.stadtapotheke.trofaiach` und eigener Android-App-Registrierung. Aktuell liegen die lokale Dev-App und diese Online-App im selben Firebase-Projekt `aesculapp-dev`; ihre Paketkennungen und API-seitigen Gerätedaten bleiben getrennt. Ab Android-Version `0.1.1` (`versionCode` 2) ist die Apotheken-API das Standardziel für `run-android-apotheke.ps1` und `build-android-apotheke-release.ps1`; `-ApiTarget Floatbox` bleibt eine ausdrückliche Option für Demo-Tests. Dieser Schalter ändert weder App-Kennung noch Firebase-Projekt, sondern nur den HTTPS-API-Endpunkt. Die App verbindet sich niemals direkt mit einer Datenbank. Die jeweilige API muss `https://localhost` für CORS und Refresh-Cookies unterstützen; native Push-Zustellung benötigt zusätzlich auf genau diesem API-Server den Service-Account des Firebase-Projekts der Online-App. Ein Wechsel des API-Ziels wechselt auch Benutzerkonten, Inhalte und Gerätetoken-Datenbestand und ist daher keine reine kosmetische Umstellung.

Für Android-App-Links muss auch die öffentliche Kunden-Domain zum API-Ziel passen: Der Floatbox-Build akzeptiert ausschließlich `aesculapp.floatbox.at`, der Apotheken-Build ausschließlich `app.stadtapotheke-trofaiach.at`. Das Buildskript setzt den Manifest-Host gemeinsam mit der Angular-Konfiguration; die App prüft zusätzlich die erlaubten Routen und denselben Ursprung. `assetlinks.json` liegt unter `client/public/.well-known/` und wird mit dem Kunden-PWA-Build ausgeliefert. Die signierte Android-Test-APK entsteht mit `build-android-apotheke-release.ps1`. Der private Signierschlüssel und sein nur für den aktuellen Windows-Benutzer entschlüsselbares Kennwort liegen ignoriert unter `.runtime/android-signing/` und dürfen weder in Git noch in einen Web-Deploy gelangen. Vor einer dauerhaften Verteilung müssen Schlüssel und Kennwort unabhängig von diesem PC gesichert werden. Details und die Unterscheidung zur bereits installierten Debug-App stehen in `docs/ANDROID_TESTVERTEILUNG.md`.

Die erste iOS-Testinstallation liegt unter `client/ios` und verwendet im persönlichen Apple-Developer-Konto vorübergehend die Kennung `at.floatbox.aesculapp.sta.test` mit dem Namen „Stadtapotheke Trofaiach Test“. Die spätere apothekeneigene Kennung `at.stadtapotheke.trofaiach` bleibt davon getrennt; die bestehende Android-Apotheken-App behält diese Kennung unverändert. Für das iOS-Ziel setzt `AESCULAPP_NATIVE_TARGET=ios-test` die Capacitor-App-Kennung, während der Angular-Build `apotheke-native` die Apotheken-API und deren Kunden-PWA-Domain verwendet. `ios-build-check.yml` baut auf einem macOS-GitHub-Runner ausschließlich eine unsignierte Simulator-App. Der davon unabhängige Workflow `ios-testflight.yml` startet nur manuell, signiert eine IPA mit dem zu dieser Test-App gehörenden Zertifikat und Profil und speichert sie als kurzlebiges Workflow-Artefakt; der Upload zu TestFlight erfolgt nur bei ausdrücklich ausgewählter Upload-Option. Keiner der iOS-Workflows verändert Web- oder Android-Deploys. Das einmalige Skript `create-ios-testflight-csr.ps1` erstellt dafür lokal einen passwortgeschützten RSA-2048-Schlüssel und eine CSR-Datei unter dem ignorierten Verzeichnis `.runtime/ios-signing`; nur die CSR wird bei Apple hochgeladen. `export-ios-testflight-p12.ps1` verbindet das passende Distribution-Zertifikat und den privaten Schlüssel zu einem separat passwortgeschützten PKCS#12-Paket für den Build. Beide privaten Dateien und ihre Passwörter müssen unabhängig vom Arbeits-PC sicher aufbewahrt werden und dürfen nie in Git gelangen. Die iOS-WebView verwendet standardmäßig `capacitor://localhost`, nicht den Android-Ursprung `https://localhost`; auf der Apotheken-API müssen dafür zusätzlich der exakte iOS-CORS-Ursprung und `APP_NATIVE_IOS_ORIGIN` für den Kunden-Refresh-Cookie konfiguriert werden. PWA- und Admin-Cookies bleiben unverändert. Die iOS-Test-App übernimmt nur die dokumentierten Kundenlinks der Apotheken-PWA über eine Associated-Domain-Entitlement und die auf deren Domain ausgelieferte Apple-App-Site-Association-Datei; die temporäre App-ID und der Apple-Team-Identifier sind darin explizit festgelegt. Die Capability muss im Apple Developer Portal aktiviert und das App-Store-Profil erneuert werden, bevor ein neuer signierter Build erstellt wird. Native iOS-Pushs sind noch nicht implementiert.

Die iOS-Kunden-App aktiviert die eingebaute Zurück-/Vorwärts-Kantengeste der `WKWebView` im bestehenden Capacitor-View-Controller. Sie nutzt den WebView-Verlauf für die App-Navigation; eine zweite JavaScript-Wischsteuerung wird nicht ergänzt. Auf Android bleibt die systemeigene Zurück-Geste beziehungsweise Zurück-Taste beim Standardverhalten des vorhandenen Capacitor-App-Plugins. Die PWA wird durch diese native Einstellung nicht verändert. Navigation aus Modaldialogen und über die eingebundene externe Webseite muss auf echten Geräten geprüft werden, bevor daraus weitere Sonderregeln abgeleitet werden.

Für das Projekt werden folgende grundlegende Technologieentscheidungen festgelegt:

### Frontend
- Angular
- Client Side Rendering (CSR)
- Tailwind CSS für Layout, Styling und responsive Oberflächen

### Backend
- Symfony
- REST API als Schnittstelle zwischen Frontend und Backend

### Bereitstellung
- Progressive Web App (PWA)
- Native Apps für iOS und Android auf Basis derselben Angular-Codebasis
- Capacitor als native Laufzeit und Bridge zu gerätespezifischen Funktionen

## Grundprinzip

Das Angular-Frontend ist vom Symfony-Backend getrennt und kommuniziert ausschließlich über die REST API.

Die Anwendung wird primär als clientseitig gerenderte Webanwendung entwickelt. Dieselbe Angular-Codebasis dient sowohl als PWA als auch als Grundlage für die nativen iOS- und Android-Apps über Capacitor.

Die Kundenübersicht zeigt im mobilen Browser einen PWA-Installationshinweis: Unter Android nur dann, wenn der Browser `beforeinstallprompt` bereitstellt; der Button löst genau diesen Browserdialog aus. Auf iPhone/iPad führt der Button zu einer Safari-Anleitung für „Zum Home-Bildschirm“. Im Standalone-Modus einer installierten PWA und im nativen Capacitor-Modus wird der Hinweis ausgeblendet. Browser-Installationsereignisse und Geräteerkennung bleiben in einem eigenen Service gekapselt. Da iOS aus einem gewöhnlichen Safari-Tab keine verlässliche Auskunft über eine separat installierte Home-Screen-App liefert, gilt dort der Standalone-Modus als Nachweis der Installation. Der Nutzer kann den Hinweis im Browser über „Bereits installiert“ dauerhaft für diesen Browser ausblenden; diese Entscheidung wird lokal gespeichert. Ein Android-`appinstalled`-Ereignis speichert dieselbe Ausblendung automatisch.


## Entwicklungsphase 1: Frontend-Prototyp

Die Entwicklung beginnt mit einem reinen Angular-Frontend-Prototypen. Das Symfony-Backend wird in dieser Phase noch nicht umgesetzt.

Ziel ist es, möglichst früh eine visuell und funktional greifbare Version der Anwendung präsentieren und gemeinsam mit der Pilotapotheke testen zu können.

### Mock-Daten

Die benötigten Daten werden zunächst über lokale JSON-Dateien bereitgestellt.

Diese JSON-Strukturen sollen bereits möglichst jener Struktur entsprechen, die später von der Symfony REST API geliefert wird. Dadurch kann das Frontend später mit möglichst wenig Umbau von lokalen Mock-Daten auf echte API-Endpunkte umgestellt werden.

Beispielhafte Struktur:

```text
src/
└── assets/
    └── mock/
        ├── auth.json
        ├── profile.json
        ├── dashboard.json
        ├── rewards.json
        └── receipts.json
```

Der Zugriff auf Mock-Daten erfolgt nicht direkt aus den Komponenten. Stattdessen werden Angular Services verwendet, die später gegen echte API-Services ausgetauscht beziehungsweise umgestellt werden können.

```text
Komponente
    ↓
Angular Service
    ↓
Mock JSON

später:

Komponente
    ↓
Angular Service
    ↓
Symfony REST API
```

### Erste Prototyp-Funktionen

Für den ersten grafischen Prototypen werden folgende Bereiche umgesetzt:

#### Login
- Login-Maske
- simulierte Anmeldung
- Weiterleitung in den geschützten App-Bereich
- noch keine echte Authentifizierung

#### Profil
- persönliche Basisdaten
- Kontaktdaten
- Benachrichtigungseinstellungen
- grundlegende Kontoeinstellungen

#### Dashboard
- Begrüßung
- aktueller Punktestand
- neueste Informationen der Apotheke
- aktuelle Aktionen
- relevante Hinweise
- Schnellzugriffe auf zentrale Funktionen

#### Punkte und Prämien
- aktueller Punktestand
- Punktehistorie
- verfügbare Prämien und Gutscheine
- benötigte Punkte je Prämie
- grafische Darstellung des Fortschritts
- Einlösung im Prototyp nur simuliert

Die Seite verwendet `RewardRepository` als fachliche Grenze. Der aktuelle `MockRewardRepository` liefert Punktestand, Bewegungen und verfügbare Prämien, simuliert deren Einlösung und speichert diesen Testzustand vorübergehend im browserseitigen Local Storage. Prämien können als Auswahl mit mehreren Positionen und Mengen gesammelt werden; dieselbe Prämie ist mehrfach wählbar. Die Gesamtpunktzahl wird vor der Bestätigung sowie im Repository geprüft. Während fachlicher Lese-, Berechnungs- und Schreibvorgänge ersetzt ein seitenweiter Loading-Spinner die Bedienelemente, damit keine parallelen Nutzeraktionen mit veraltetem Punktestand möglich sind. Das Dashboard ruft eine noch gültige aktive Einlösung über dasselbe Repository ab und zeigt sie ganz oben als auffälligen Link zur Mitarbeiteransicht. Eine bestätigte Einlösung erzeugt beziehungsweise ergänzt einen zeitlich auf fünf Minuten begrenzten, persistenten Einlösebeleg; die verbleibende Zeit wird aus `validUntil` berechnet und bleibt dadurch nach App-Neustart korrekt. Scanner-Gutschriften verwenden dasselbe Repository. Der als Debug markierte Reset setzt den lokalen Testzustand zurück. Ein späterer REST-Adapter ersetzt ausschließlich dieses Repository; Local Storage ist ausdrücklich keine produktive Persistenz und keine Berechtigungsgrundlage.

#### Rechnungsscanner
- Oberfläche zum Scannen beziehungsweise Hochladen eines Belegs
- Simulation eines erkannten QR-Codes
- Anzeige der erkannten Einkaufsdaten
- Berechnung beziehungsweise Anzeige der erhaltenen Punkte
- Bestätigung des erfolgreichen Imports
- noch keine echte Anbindung an Kassensystem oder QR-Code-Auswertung

Die Scanner-Seite verwendet `QrScannerService` als Abstraktion für die QR-Erkennung. Im Browser greift der Service über ZXing auf die rückwärtige Kamera zu und kann alternativ eine vom Benutzer gewählte Bilddatei auswerten. Eine Taschenlampen-Aktion erscheint nur, wenn der laufende Kamerastream die Lichtsteuerung tatsächlich unterstützt; beim Beenden des Scans wird sie zurückgesetzt. Auf nativen Geräten öffnet `NativeQrScannerAdapter` das offizielle Capacitor-Barcode-Scanner-Plugin mit Rückkamera, QR-Filter und unter Android ML Kit. Die native Vollbildansicht besitzt eine eigene Taschenlampen- und Abbruchbedienung; das Plugin stellt der Angular-Seite weder einen Videostream noch Tipp-Fokus oder Kameradiagnosen bereit. Der Android-Build benötigt dafür `minSdkVersion = 26`; beim späteren iOS-Projekt ist eine Kamera-Nutzungsbeschreibung in `Info.plist` erforderlich. Ein abgebrochener Scan kehrt ohne Fehlermeldung zur Scanner-Seite zurück. Bildimport und PWA-Scanner bleiben erhalten. Bei einem erfolgreichen Scan wird die Erkennung beendet und über `ReceiptRepository` eine Beleg- und Punkte-Vorschau geladen. Der aktuelle `MockReceiptRepository` simuliert die spätere REST-API; die Fachkomponente kennt weder Mock-Daten noch eine technische API-Implementierung. Nach Bestätigung wird eine Erfolgsmeldung angezeigt und der Scanner erneut aktiviert.

Die Stadtapotheke liefert einen eigenen, signierten Loyalitäts-QR-Code aus der Kasse. Er enthält ausschließlich den bereits von der Kasse ermittelten punktefähigen Betrag; rezeptpflichtige Produkte sind dort ausgeschlossen. Der Client verwendet diesen Betrag nur für die Vorschau. Die spätere API prüft Signatur, Kassenzuordnung und Einmaligkeit des Belegs serverseitig, bevor Punkte gutgeschrieben werden.

Der erwartete Präfix eines Loyalitäts-QR-Codes wird mandantenbezogen im geschützten Adminbereich gespeichert. Ist ein Präfix gesetzt, prüft die API vor dem Parsen, ob der Rohinhalt exakt damit beginnt; fremde, gleich formatierte Belege werden abgewiesen. Ein leerer Präfix deaktiviert diese zusätzliche Prüfung nur zur Entwicklungskompatibilität und wird im Adminbereich sichtbar gewarnt. Der Präfix ist kein Ersatz für eine spätere kryptografische Signaturprüfung.

Für Entwicklungstests kann ein Tenant-Admin im Bereich „Debugging“ die Mehrfacheinlösung vorübergehend erlauben. Die API bucht dann wiederholte Scans desselben QR-Codes als ausdrücklich bezeichnete Debug-Transaktionen; der Scanner zeigt diesen unsicheren Zustand sichtbar an. Die Einstellung ist standardmäßig deaktiviert und darf für den produktiven Betrieb nicht aktiviert bleiben.

Eine zweite mandantenbezogene Debug-Einstellung steuert ausschließlich sichtbare Diagnoseinformationen der Kunden-App, etwa den Rohinhalt eines gescannten QR-Codes und Prototyp-Hilfen. Der Scanner zeigt dann zusätzlich während der Erkennung und nach einem erfolgreichen Scan die vom Kamerastream gemeldete Auflösung, Bildrate, Kamera, Fokus- und Lichtfähigkeit sowie optionale Zoom- und Kontrastbereiche. Nicht gemeldete Gerätewerte werden als solche gekennzeichnet; Diagnosedaten werden nicht an den Server gesendet. Technische Serverdiagnosen, Fehlerdetails und Logs bleiben Umgebungs- beziehungsweise `.env`-Konfiguration und dürfen nie aus der Adminoberfläche aktiviert werden.

Symfony verwendet Monolog mit rotierenden, jeweils 30 Tage aufbewahrten Logdateien unter `server/var/log/`: `dev.log` beziehungsweise `prod.log` für allgemeine Anwendungsfehler, `qr.log` als separates QR-Auditprotokoll und `email.log` für E-Mail-Versandversuche. Das QR-Audit hält Anfrage, Ablehnung und erfolgreiche Gutschrift mit Tenant-ID, Benutzer-ID, Belegnummer, Betrag, Punkten und einem gekürzten SHA-256-Hash fest. Das E-Mail-Audit hält Nachrichtentyp, Tenant-ID, gewählten Transport, einen gekürzten Empfänger-Hash sowie die erfolgreiche Übergabe an den Transport oder Fehlerklasse und bereinigten Fehlergrund fest. QR-Rohinhalte, E-Mail-Adressen, Mailinhalte, Tokens und Zugangsdaten dürfen nicht geloggt werden. Der lokale PHP-Entwicklungsserver schreibt zusätzlich seine Prozessausgabe nach `php-server.log`.

### Ziel der ersten Phase

Der Prototyp soll insbesondere dazu dienen:

- das grundlegende Look & Feel der App festzulegen,
- Navigation und Informationsarchitektur zu testen,
- zentrale Kundenabläufe früh sichtbar zu machen,
- Feedback der Pilotapotheke einzuholen,
- die späteren API-Datenstrukturen vorzubereiten,
- technische Backend-Entwicklung erst nach Klärung der wichtigsten Oberflächen und Abläufe zu beginnen.

Der Prototyp ist ausdrücklich noch keine produktive Anwendung. Persistenz, echte Authentifizierung, serverseitige Validierung, Rechteprüfung und integrationsabhängige Funktionen folgen in späteren Entwicklungsphasen.

## Entwicklungsphase 2: Symfony API

Nach dem ersten validierten Frontend-Ablauf beginnt der Aufbau einer Symfony-API im Projektordner server. Sie ersetzt die temporären Local-Storage-Repositories schrittweise durch REST-Endpunkte; Fachkomponenten bleiben dabei unverändert und greifen weiterhin nur über ihre Angular-Repositories zu.

Für die lokale Entwicklung und die spätere produktive Datenhaltung wird MariaDB beziehungsweise MySQL verwendet. Zugangsdaten sind lokale Konfiguration und gehören ausschließlich in server/.env.local, niemals in versionierte Dateien. Die Datenbank wird zunächst manuell über Laragon angelegt.

Die erste persistente Sicherheitsgrundlage besteht aus drei getrennten Entitäten: Tenant, User und TenantMembership. User enthält die global eindeutige E-Mail-Adresse als externe Login-Identität, den Anzeigenamen und den Passwort-Hash; TenantMembership ordnet einen Benutzer einer Apotheke zu und hält die mandantenspezifischen Rollen. Dadurch kann ein Benutzer zukünftig mehreren Mandanten angehören. Mandantenrollen dürfen nicht als globale Rollen im User gespeichert werden. Der idempotente Entwicklungs-Seed app:seed:sta legt den Partner-Mandanten Stadtapotheke Trofaiach und den Prototyp-Kunden an.

Der erste echte Authentifizierungsschritt verwendet signierte JWT Access Tokens mit einer Laufzeit von 15 Minuten. POST /api/v1/auth/login prüft E-Mail-Adresse und Passwort gegen die Datenbank und liefert Token sowie minimale Profildaten. Die Kunden-App verwendet keine frei wählbaren Benutzernamen; die E-Mail-Adresse ist die eindeutige Login-Kennung. Angular speichert den Access Token nur im Arbeitsspeicher; ein langlebiger Refresh Token und seine sichere native Speicherung werden erst im nächsten Schritt ergänzt. Private JWT-Schlüssel und ihre Passphrase sind ausschließlich lokale, unversionierte Konfiguration.

Beide Angular-Anwendungen behandeln den Ablauf eines Access Tokens zentral und können ihn über getrennte, rotierende HttpOnly-Refresh-Cookies erneuern. Der Adminbereich hält sein Access Token nur für die Browser-Session vor und verwendet `adminRefreshToken` für `/api/v1/admin/auth/refresh`. Seine Erneuerung läuft pro Tab als eine gemeinsame Anfrage, auch wenn Timer, Route und mehrere API-Aufrufe gleichzeitig eine Erneuerung verlangen. Der Timer startet 30 Sekunden vor dem Access-Token-Ablauf; ein geschützter Aufruf mit abgelaufenem Token wird nach erfolgreichem Refresh einmal mit dem neuen Token wiederholt. Nur ein ausdrücklich ungültiger Refresh-Token (`401`) beendet die Sitzung; ein vorübergehender Netzwerk- oder Serverfehler löst keinen sofortigen Logout aus. Der explizite Logout widerruft das Refresh-Cookie serverseitig.

Der browserbasierte, desktoporientierte Adminbereich ist eine eigene Angular-Anwendung im Projektordner `admin`. Er besitzt keine öffentliche Registrierung. POST `/api/v1/admin/auth/login` prüft zusätzlich zur gültigen Mitgliedschaft mindestens eine mandantenbezogene Rolle `ROLE_TENANT_STAFF` oder `ROLE_TENANT_ADMIN`; ein Kundenkonto kann sich dadurch nicht in den Adminbereich anmelden. Künftige Admin-Endpunkte prüfen diese Rolle serverseitig erneut. Mitarbeiterzugänge werden ausschließlich über die geschützte Benutzerverwaltung eingeladen: Eine Einladung speichert nur Mandant, E-Mail-Adresse, Anzeigename, Zielrolle sowie einen gehashten, sieben Tage gültigen Einmal-Token. Noch nicht angenommene Einladungen bleiben auch nach Ablauf des Links in der Übersicht und können erneut versendet werden. Dabei wird ein neuer sieben Tage gültiger Einmal-Token erzeugt und der bisherige Link ungültig; angenommene Einladungen können nicht erneut versendet werden. Zielrolle und Berechtigungen werden beim erneuten Versand serverseitig gegen die Rechte des sendenden Mitarbeiters geprüft. Für eine noch nicht registrierte E-Mail legt die öffentliche Annahmeseite ein aktives Benutzerkonto mit selbst gewähltem Passwort und der zugehörigen TenantMembership an. Existiert bereits ein Kundenkonto mit derselben E-Mail-Adresse, bestätigt der Einladungslink stattdessen den zusätzlichen Mitarbeiterzugang: Die bestehende TenantMembership und ihre Kundenrolle bleiben erhalten, die eingeladene Mitarbeiterrolle wird ergänzt und das bisherige Passwort bleibt unverändert. `ROLE_TENANT_STAFF` darf Mitarbeitende einladen, `ROLE_TENANT_ADMIN` zusätzlich weitere Administratoren.

Die öffentliche „Passwort vergessen?“-Seite des Adminportals nimmt die E-Mail-Adresse eines aktiven Mitarbeiter- oder Administratorkontos entgegen. Die Admin-API prüft die Rolle im aktuellen Mandanten sowohl beim Anfordern als auch beim Bestätigen, antwortet bei der Anforderung unabhängig vom Kontostatus gleich und versendet den Link zur Admin-URL. Sie verwendet die vorhandenen, gehasht gespeicherten, einmalig nutzbaren und 60 Minuten gültigen Passwort-Reset-Tokens; erneute Anfragen für dasselbe Konto werden eine Minute lang unterdrückt. Da Kunden-App und Adminportal denselben globalen User verwenden, ändert ein Reset das Passwort dieses Users für beide Zugänge. Bei jedem Passwort-Reset werden bestehende Refresh-Sitzungen dieses Users widerrufen; bereits ausgegebene Access Tokens laufen spätestens nach 15 Minuten ab.

Die Kundenübersicht ist vom Mitarbeiterbereich getrennt: Sie zeigt ausschließlich Kundenmitgliedschaften des aktuellen Mandanten, ist nach Name, E-Mail-Adresse oder ID durchsuchbar und führt über ein Detailmodal zu Kontaktdaten, Punktestand und Transaktionshistorie. Manuelle Aufladungen erzeugen eine eigene Ledger-Transaktion. Stornierungen löschen niemals Buchungen, sondern erzeugen genau eine eindeutig mit der ursprünglichen Buchung verknüpfte Gegenbuchung. Aktive Einlösungen werden weiterhin ausschließlich über die Einlösungsübersicht abgebrochen, damit deren Sperr- und Gegenbuchungslogik erhalten bleibt. Mitarbeiterrollen und Zugangsdaten sind dort nicht sichtbar oder bearbeitbar.

Kunden ändern ihre E-Mail-Adresse und ihren Benutzernamen nur gemeinsam. Im Kundenbereich muss die neue Kennung eine gültige E-Mail-Adresse sein; nach Eingabe des aktuellen Passworts geht ein 24 Stunden gültiger Einmallink an diese Adresse. Erst nach Bestätigung werden Benutzername und E-Mail-Adresse atomar auf denselben Wert gesetzt, bestehende Refresh-Sitzungen widerrufen und eine neue Anmeldung verlangt. Der bisherige Benutzername wird als Hash für eine Stunde gegen Wiedervergabe reserviert, damit noch gültige Access Tokens nicht einem neu registrierten Konto zugeordnet werden können. Bis zur Bestätigung bleiben beide bisherigen Werte bestehen; direkte Benutzername-Änderungen über das normale Profil-PATCH werden abgewiesen. Bereits vorhandene abweichende Konten werden nicht migriert und der Adminbereich behält seine bisherige Anmelde- und Anlage-Logik. Bestätigungsaktionen in Kunden- und Admin-App verwenden eigene, tastaturbedienbare Modaldialoge statt Browser-`confirm()`.

Ein Kunde kann nach erneuter Passworteingabe und Bestätigung im eigenen Modaldialog ausschließlich seinen Kundenzugang beim aktuellen Mandanten endgültig löschen. Dabei werden mandantenbezogene Termine samt Hinweisen, Chats, Medikamente, Familienverbindungen, Gutscheineinlösungen, Analytics-Ereignisse, Push-Geräte, private kundeneigene Medien und das eigene Punktekonto samt Belegen und Transaktionen in einer Datenbanktransaktion entfernt. Dies ist die ausdrücklich gewünschte Ausnahme von der sonst unveränderlichen Punktehistorie; fremde Punktekonten und andere Mandanten dürfen nicht mitgelöscht werden. Sind weitere Mandanten- oder Mitarbeiterrollen vorhanden, bleiben der globale Benutzer und diese Zugänge bestehen; bei einer kombinierten Kunden-/Mitarbeiterrolle im selben Mandanten wird nur `ROLE_CUSTOMER` entfernt. Öffentliches Apothekenmaterial eines zugleich als Mitarbeiter tätigen Benutzers ist kein Kundendatum und bleibt erhalten. Ohne weitere Mitgliedschaft oder andere zugeordnete Mandantendaten wird auch der globale Benutzer gelöscht und sein ehemaliger Benutzername vorübergehend nur als Hash gegen Wiedervergabe reserviert. Noch gültige Refresh-Sitzungen und Passwort-Reset-Links werden widerrufen; der Kunden-Login und alle Kunden-APIs prüfen ausdrücklich `ROLE_CUSTOMER`. Die Kunden-App meldet sich nach erfolgreicher Löschung ab und entfernt bekannte lokale Dummy- und Hinweisdaten dieses Browsers. Upload-Dateien werden erst nach erfolgreichem Commit und nur unter erlaubten Upload-Pfaden entfernt. Backups und rotierende Serverlogs unterliegen getrennten Löschfristen und sind nicht Teil der synchronen API-Transaktion.

Der erste fachlich verwaltete Inhalt sind Gutscheine/Prämien. Sie gehören immer zu einem Tenant und enthalten Titel, Subtitle, Beschreibung, Bild, Punktekosten und Sichtbarkeit. Im Adminbereich können sie angelegt, bearbeitet, ein- oder ausgeblendet und gelöscht werden. Die Admin-API prüft für jeden Schreibzugriff die Mandantenrolle; die Kunden-App liest ausschließlich sichtbare Prämien über `GET /api/v1/rewards`. Bilder werden in dieser Entwicklungsphase unter `server/public/uploads/rewards` gespeichert und beim Deployment ausdrücklich erhalten. Eine spätere Object-Storage-Implementierung ersetzt nur diese technische Bildspeicherung.

Die Medienbasis ist mandantengetrennt. Öffentliche Apothekenbilder werden als `MediaAsset` mit Dateipfad, ursprünglichem Namen, Größe, Abmessungen, Zweck und Sichtbarkeit gespeichert und serverseitig als optimiertes JPEG mit maximal 1.400 px Breite abgelegt. Sie sind für die spätere Medienbibliothek wiederverwendbar. Die Datenstruktur besitzt zusätzlich einen optionalen Besitzer und die Sichtbarkeiten `public`, `tenant_internal` und `private`, damit Kundenanhänge etwa für Medikamentenplan oder Chat später ausschließlich über berechtigungsgeprüfte, nicht öffentliche Downloads bereitgestellt werden können. Die öffentliche Medienbibliothek darf private Kundenbilder nie auflisten oder ausliefern.

Der Dashboard-Bilder-Slider referenziert ausschließlich öffentliche `MediaAsset`-Einträge des aktuellen Mandanten. Er verwaltet nur Bild, optionales Link-Ziel und Reihenfolge; ohne Link öffnet die Kunden-App das Bild in einer großen Ansicht. Eine referenzierte Datei ist in der Medienbibliothek vor dem Löschen geschützt. Der Slider verschiebt einen horizontalen Bild-Track im überlaufversteckten Viewport. Animationsdauer, Wechselverzögerung und Autoplay sind mandantenweite Einstellungen.

Punkte werden als unveränderliches, mandantenbezogenes Transaktionsbuch geführt. Jede Aufladung, Einlösung, Korrektur und auch das Startguthaben erzeugt eine eigene Transaktion mit Betrag, Typ, Zeitstempel und nachvollziehbarem Bezug. Ein Punktestand wird nie direkt verändert, sondern aus diesen Buchungen ermittelt; dadurch bleiben Kundenkonto und Mitarbeiterkorrekturen jederzeit prüfbar. Für jede bestätigte Kunden-Mandanten-Beziehung existiert genau ein `PointAccount`; ein zentraler Provisioner legt ein fehlendes Konto mitsamt Startguthaben idempotent an, damit auch Bestandskonten aus frühen Entwicklungsständen nicht bei einer Gutschrift scheitern. Die Kunden-App verwendet für Einlösungen den serverseitigen API-Ablauf; der frühere Local-Storage-Zustand dient nur noch als Fallback für den Demo-Punktestand, solange Aufladungen noch nicht an die API angebunden sind.

Ein mandantenbezogener, standardmäßig deaktivierter Profilbonus kann im Adminbereich unabhängig vom Startguthaben auf 0 bis 100.000 Punkte eingestellt werden. Er wird pro Kundenmitgliedschaft höchstens einmal als eigene `profile_completion_bonus`-Ledgerbuchung gutgeschrieben, nachdem die einmalige Einrichtung abgeschlossen und Anrede, Vor- und Nachname, Telefon, Straße, Postleitzahl, Ort und Geburtsdatum ausgefüllt sind. Das Geburtsdatum kann bereits im zweiten Einrichtungsschritt eingetragen oder später im Profil ergänzt werden. Nachrichteninteressen, Push-/Newsletter-Einwilligungen und Profilbild sind keine Voraussetzung. Die Gutschrift erfolgt atomar mit dem Speichern des vollständigen Profils; eine Datenbank-Claim-Sperre verhindert doppelte Buchungen bei parallelen Anfragen. Eine spätere Änderung des Bonusbetrags oder der Profildaten führt zu keiner weiteren Gutschrift. Bestehende Kunden können den Bonus nach dem nächsten vollständigen Profil-Speichern ebenfalls einmalig erhalten.

Kunden können einen persönlichen, mandantenbezogenen Einladungslink teilen. Die Einladung ist unabhängig vom Familienzugang und von Mitarbeiter-Einladungen. Nur eine neue Registrierung über einen gültigen Link wird dem Einladenden zugeordnet; bestehende Konten erhalten keine nachträgliche Zuordnung. Erst wenn der eingeladene Kunde seine E-Mail-Adresse bestätigt, wird der zu diesem Zeitpunkt konfigurierte Einladungsbonus von 0 bis 100.000 Punkten dem persönlichen Punktekonto des Einladenden als `referral_bonus` gutgeschrieben. Die Zuordnung wird pro neuem Kunden und Mandant einmalig beansprucht, damit parallele Bestätigungen nicht doppelt buchen. Ein Wert von 0 erzeugt keine Punktebuchung. Nach dem erfolgreichen Datenbank-Commit erhält der Einladende genau für diesen erstmaligen Abschluss eine transaktionale E-Mail und eine Push-Mitteilung an seine registrierten Geräte; deren Texte sind als eigene Nachrichtenvorlagen bearbeitbar. Der tatsächliche Punktebetrag beziehungsweise eine Gutschrift von 0 wird korrekt genannt, aber keine Identität des Eingeladenen preisgegeben. Push erfordert eine Gerätefreigabe, jedoch keine sachfremde News-, Prämien- oder Familienkategorie. Versandfehler machen die Bestätigung und Punktebuchung nicht rückgängig. Beim Löschen eines Kundenzugangs werden dessen Einladungscode und zugehörige Zuordnungsdaten entfernt; historische Punktebuchungen anderer Kunden bleiben unverändert. Der Einladungslink ist eine Weiterempfehlung, keine Freigabe von Kundendaten.

Eine Einlösung erzeugt zusätzlich eine serverseitige aktive Einlösung mit `validUntil` (standardmäßig fünf Minuten, gemäß der mandantenbezogenen Einstellung). Während sie aktiv ist, ist das zugehörige Punktekonto für weitere Einlösungen gesperrt – auch für spätere Familienmitglieder desselben Kontos. Start, Ablauf und Prüfung dieser Sperre erfolgen ausschließlich auf dem Server; der Client zeigt nur den daraus gelieferten Zustand und Timer. Der Server sperrt das Punktekonto beim Start einer Einlösung innerhalb einer Datenbanktransaktion, prüft dort sowohl verfügbares Guthaben als auch das Fehlen einer noch aktiven Einlösung und erzeugt erst dann Einlösung und Punktebuchungen atomar. So sind parallele Anfragen nicht möglich. Das Adminportal fragt aktive Einlösungen alle fünf Sekunden ab und kann sie abbrechen; der Abbruch erzeugt eine Gegenbuchung statt die ursprüngliche Punktebuchung zu verändern. Während der Kunden-Mitarbeiteransicht prüft die Kunden-App denselben Serverzustand ebenfalls im Fünf-Sekunden-Takt; ein Abbruch beendet die Ansicht und wird als Snackbar sowie im Bildschirm selbst erläutert. Prämien- und Gutscheineinlösungen werden im Adminportal über denselben Polling-Service geladen und ihre aktiven Vorgänge für das Menü-Badge addiert; bei null oder fehlgeschlagener Abfrage bleibt das Badge verborgen.

Die klassische Authentifizierung besteht zusätzlich aus Registrierung sowie Passwort-Zurücksetzen. Die Registrierung verwendet ein Double-Opt-In: POST /api/v1/auth/register legt ein zunächst inaktives Konto samt einmaligem, nur gehasht gespeichertem E-Mail-Token an und versendet einen 24 Stunden gültigen Bestätigungslink. Erst POST /api/v1/auth/email-verification/confirm aktiviert das Konto, erzeugt dessen TenantMembership und Punktkonto und bucht das Startguthaben. Ein neues Konto wird daher nie direkt angemeldet. Über POST /api/v1/auth/email-verification/resend kann ein noch nicht aktiviertes Konto einen neuen Link anfordern; die Antwort bleibt unabhängig vom Kontostatus gleichartig, erneute Sends sind je Konto und Mandant für eine Minute begrenzt und ältere ungenutzte Bestätigungslinks werden beim erfolgreichen Neuversand ungültig. Die Mandantenkennung kommt niemals aus dem Client. Passwort-Reset-Tokens werden ausschließlich gehasht gespeichert, sind einmalig verwendbar und nach 60 Minuten ungültig. Die Anforderung antwortet unabhängig davon, ob eine E-Mail existiert, gleichartig; dadurch kann sie keine Konten preisgeben. Der E-Mail-Versand verwendet Symfony Mailer und wird pro Umgebung über MAILER_DSN konfiguriert. In der lokalen Standardkonfiguration null://null werden E-Mails absichtlich nicht ausgeliefert.

Nach der ersten erfolgreichen Kundenanmeldung führt eine eigene, geschützte Einrichtungsroute durch drei horizontal wechselnde Schritte: freiwillige Anrede mit getrenntem Vor- und Nachnamen, freiwillige Kontakt-/Adressdaten sowie Nachrichteninteressen und die bestehenden Benachrichtigungsoptionen. Die Registrierung fragt zuvor nur E-Mail-Adresse und Passwort ab; bis zur Einrichtung verwendet das Benutzerkonto einen neutralen Platzhalter-Anzeigenamen. Vor- und Nachname werden getrennt am globalen User gespeichert und dürfen einzeln ergänzt werden; der zusammengesetzte Anzeigename bleibt für ältere Ansichten bestehen. Die Einrichtung kann in jedem Schritt über „Jetzt nicht“ übersprungen werden; dabei werden bereits eingegebene Angaben gespeichert und der Rundgang abgeschlossen, ohne persönliche Angaben oder Einwilligungen zu erzwingen. Routen der Kunden-App leiten nur bis zum Abschluss oder Überspringen des Rundgangs zur Einrichtung; danach geht es zur ursprünglich angeforderten Seite. Bestehende Konten wurden bei der Migration als bereits eingerichtet markiert und behalten ihren bisherigen Namen unverändert, bis sie ihn im Profil selbst bearbeiten.

Gamification beginnt mit einer geschützten, im Offcanvas-Menü über ein Pokalsymbol erreichbaren Trophäenseite. Eine serverseitige, mandantengeprüfte Achievement-Liste liefert für jede Aufgabe stabile Kennung, Titel, Beschreibung, Punktewert, Fortschritt, Abschlussstatus und Zielroute; weitere Aufgaben wie Einkäufe oder Empfehlungen werden erst bei fachlicher Umsetzung ergänzt. „Profil vervollständigen“ zeigt die acht persönlichen Angaben des Profilbonus als Fortschritt und fehlende Felder, ohne sie verpflichtend zu machen. Erst wenn alle vorhanden sind, erfolgt die bisherige einmalige, getrennte Punktebuchung. Erledigte Aufgaben erscheinen grün und durchgestrichen. Nachrichteninteressen, Benachrichtigungseinwilligungen und Profilbild bleiben ausdrücklich freiwillig und zählen nicht für diesen Erfolg. Die Trophäenseite ist auch als optionaler Fußmenüpunkt auswählbar; die Obergrenze von vier frei wählbaren Punkten bleibt bestehen. Die übrigen Einträge des Offcanvas-Menüs zeigen ebenfalls Icons aus dem vorhandenen Lucide-Satz.

Wenn eine Aufgabe erstmals abgeschlossen wird, löst der erfolgreiche Schreibvorgang in der Kunden-App ein einmaliges, globales Gratulationsmodal aus. Es zeigt die freigeschaltete Trophäe und die in der Antwort tatsächlich gutgeschriebenen Punkte; bloßes Neuladen oder späteres Öffnen einer Seite zeigt es nicht erneut. Beim Profilabschluss gilt dies gleichermaßen für Einrichtung und Profilbearbeitung. Die serverseitige Punktebuchung bleibt die alleinige Quelle für eine Gutschrift; die Darstellung im Modal darf keine Punkte selbst vergeben.

Das Kunden-Dashboard zeigt direkt unter dem Punktekonto die erste noch offene Aufgabe der Achievement-API als schmale, zum Aufgabenziel führende Leiste mit Fortschritt und Punktewert. Weitere vorhandene Aufgaben machen dort zusätzlich den Link „Alle Trophäen“ sichtbar. Sind alle Aufgaben erledigt, bleibt bei mehreren Trophäen nur dieser Link stehen; bei einer einzigen erledigten Aufgabe entfällt die Leiste.

### Gewinnspiele und Glücksrad

Die Vorzeigezeit aller neuen Einlösungen (Prämien, reguläre Gutscheine und Gewinngutscheine) ist mandantenbezogen im Adminbereich unter „Einlösungen“ auf 1 bis 60 Minuten einstellbar; Standard sind fünf Minuten. Die API speichert beim Start einen festen Ablaufzeitpunkt. Eine spätere Änderung der Einstellung verändert bereits gestartete Vorgänge nicht. Die Kunden-App zeigt die aktuelle Dauer vor dem Bestätigen und zählt danach ausschließlich bis zum gespeicherten Ablaufzeitpunkt herunter.

Gewinnspiele sind mandantenbezogene, kostenlos spielbare Aktionen. Der erste Spieltyp ist ein Glücksrad. Ein Spiel besitzt Titel, Beginn und Ende, einen unabhängigen Sichtbarkeitsschalter, einen pflegbaren Hinweis für ein vorzeitiges Ende sowie eine Teilnahmegrenze: einmal, eine feste Gesamtzahl oder eine Anzahl je Wiener Kalendertag bis zum Enddatum. Nur sichtbare Spiele innerhalb des Zeitraums sind für Kunden abrufbar und spielbar. Ist ein limitierter Gewinn aufgebraucht, endet das gesamte Spiel sofort; sein Hinweis bleibt auf der Spielseite bis zum regulären Enddatum sichtbar. Nach der ersten Ziehung sind Beginn, Teilnahmegrenze und Gewinnkonfiguration gesperrt; Titel, Sichtbarkeit, Enddatum und Hinweis bleiben bearbeitbar.

Nur für die interne Testphase gibt es unter Admin-Einstellungen → Debugging einen standardmäßig deaktivierten Override für Apotheken-Admins. Wenn er aktiviert ist, dürfen nach der ersten Ziehung auch Beginn, Teilnahmegrenze, Wahrscheinlichkeiten und bestehende Gewinndaten geändert sowie neue Gewinnfelder hinten angefügt werden. Bestehende Felder bleiben in ihrer Position und dürfen nicht entfernt werden, damit frühere Ziehungen und Gutscheinansprüche unverändert referenzierbar bleiben. Bereits gebuchte Punkte und Gewinne werden nicht rückwirkend geändert; neue Regeln gelten nur für zukünftige Ziehungen. Ein ausverkauftes Testspiel kann wieder geöffnet werden, wenn nach der Änderung kein Gewinnlimit mehr erschöpft ist. **Vor dem Livegang: Override deaktivieren und Debug-Funktion aus Datenmodell, API, Adminoberfläche und Dokumentation entfernen.**

Jeder Gewinn hat Titel, Kurztext auf dem Rad, Art (`points` oder `coupon`), eine Chance in Basispunkten (ein Basispunkt = 0,01 Prozent) und optional ein Mengenlimit. Die Gewinnchancen müssen 100 Prozent ergeben, sofern „Leider nein“ nicht aktiviert ist; andernfalls ergibt der Rest genau dieses zusätzliche Ergebnis. Die Winkelflächen des Glücksrads entsprechen den Chancen. Die serverseitige Ziehung verwendet `random_int(1, 10000)` und speichert ihr Ergebnis zusammen mit der Teilnahme und gegebenenfalls der Punktebuchung in einer Transaktion. Eine Datenbanksperre auf dem Spiel serialisiert parallele Ziehungen, Mengenlimits und das vorzeitige Ende. Ein wiederholter Request mit derselben Kennung liefert dasselbe Ergebnis. Der Client animiert ausschließlich zum gespeicherten Ergebnis und kann dieses nicht bestimmen oder neu würfeln.

Gewonnene Punkte werden als eigene unveränderliche Buchung im bestehenden Punktekonto gutgeschrieben. Gewinngutscheine sind davon und vom normalen Gutscheinheft getrennte, einmalige Ansprüche unter „Meine Gewinne“. Der Kunde kann mehrere Gewinngutscheine auswählen und gemeinsam einen Vorzeigevorgang mit der eingestellten Dauer starten. Wie beim regulären Gutscheinheft gelten sie ab diesem Zeitpunkt als verbraucht und bleiben auch nach Ablauf sichtbar, aber nicht erneut einlösbar. Das Apotheken-Team sieht aktive Gewinn-Einlösungen unter „Einlösungen“ und kann den gesamten Vorgang während der Vorzeigezeit abbrechen; dadurch werden die betroffenen Gewinne wieder freigegeben. Es wird kein Gewinncode angezeigt oder benötigt. Beim Löschen eines Kundenzugangs werden dessen Teilnahmen und Gutscheinansprüche entfernt. Vor einer öffentlichen Ausspielung müssen Teilnahmebedingungen, Preisausschlüsse, steuerliche Behandlung und die rechtliche Zulässigkeit im Zielgebiet gesondert geklärt werden; die technische Implementierung ersetzt diese Prüfung nicht.

Unbestätigte Benutzerkonten werden nach 30 Tagen gelöscht. Der dafür vorbereitete HTTP-Cron POST `/api/v1/internal/maintenance/purge-unverified-users` verlangt den ausschließlich serverseitig konfigurierten Header `X-Cron-Secret`; ohne korrektes `APP_CRON_SECRET` antwortet der Endpunkt absichtlich wie eine nicht vorhandene Route. Die tatsächliche Zeitplanung erfolgt je Bereitstellungsumgebung, täglich ist ausreichend.

SMTP-Zugangsdaten können zusätzlich mandantenbezogen im geschützten Adminbereich hinterlegt werden. Das Passwort wird ausschließlich verschlüsselt gespeichert und nie über eine öffentliche API ausgeliefert. Die gespeicherte Konfiguration einschließlich des verschlüsselten Passworts kann über eine bestätigte Admin-Aktion vollständig entfernt werden; auch das bewusste Leeren von Host und Absender beim Speichern setzt sämtliche SMTP-Felder zurück. Anschließend greift wieder der Server-Standardversand. Für die lokale Entwicklung kann `APP_SMTP_OVERRIDE_DSN` den mandantenspezifischen Versand gezielt an Mailpit umleiten; diese lokale Einstellung darf nicht in die Demo- oder Produktivkonfiguration übernommen werden.

Automatische E-Mail- und Push-Texte sind im Adminbereich unter „Nachrichtenvorlagen“ zentral und mandantenbezogen anpassbar. Der Editor zeigt die bisherigen Standardtexte mit spezifischen Inserttags für dynamische Inhalte, z. B. `{{action_url}}`, `{{appointment_datetime}}` oder `{{customer_name}}`. Er bietet nur die für den jeweiligen Nachrichtentyp verfügbaren Tags an. Sicherheitsrelevante Links und Termindaten müssen als Pflicht-Tags im Text erhalten bleiben; unbekannte oder falsch geschriebene Tags werden serverseitig abgewiesen. Der Versandzeitpunkt, Empfänger, Push-Zielpfad und die bestehenden Einwilligungsprüfungen bleiben unverändert. Nicht angepasste Vorlagen verwenden exakt die bisherigen Anwendungstexte; ein Zurücksetzen löscht nur die mandantenspezifische Abweichung. Bereits gespeicherte ältere Vorlagen mit `{{original_title}}` oder `{{original_body}}` bleiben bis zum Bearbeiten oder Zurücksetzen lesbar. Die Vorlagen-API liegt unter dem bestehenden Einstellungsrecht; HTML aus Vorlagen wird nicht als HTML interpretiert.

### Apotheken-Testinstallation

Die separate Apotheken-Testinstallation verwendet den dauerhaft gepflegten Branch `apotheke-test`. Nur ein Push auf diesen Branch kann den eigenen World4You-Workflow auslösen; `main` bleibt die Demo. Auf dem Shared Hosting liegen die Angular-Builds in `web/aesculapp-client` und `web/aesculapp-admin`. Die vollständige Symfony-Anwendung liegt unter `web/aesculapp-api`, weil World4Yous `open_basedir` nur Zugriffe innerhalb von `web` erlaubt. **Ausschließlich** `web/aesculapp-api/public` ist das DocumentRoot der API-Subdomain; das Symfony-Projektverzeichnis selbst wird zusätzlich per `.htaccess` gesperrt. Die Zielpfade der Subdomains sind `/aesculapp-client/`, `/aesculapp-admin/` und `/aesculapp-api/public/`. Die URL-Adressen sind `app`, `admin` und `api` unter `stadtapotheke-trofaiach.at`. Der Build ersetzt nur für diese Installation die Demo-API-Adresse durch die Apotheken-API. Die Installation erfordert getrennte Umgebungsdaten und Schlüssel; der Workflow ist bis zur Freigabe durch `APOTHEKE_DEPLOY_ENABLED=true` gesperrt. Details stehen in `docs/APOTHEKE-DEPLOY.md`.

Die erste Admin-Anlage erfolgt ausschließlich über `app:bootstrap:tenant-admin` in einer leeren Datenbank mit verdeckter, interaktiver Passworteingabe. Der Demo-Seed mit bekannten Zugangsdaten wird auf dem Apothekenserver nicht ausgeführt.

### Demo-Bereitstellung

Die öffentliche Demo trennt Kunden-App, Adminportal und API über drei HTTPS-Subdomains. `aesculapp.floatbox.at` liefert ausschließlich den Angular-Build aus `/var/www/html/aesculapp/client`; `admin.aesculapp.floatbox.at` liefert den separaten Admin-Build aus `/var/www/html/aesculapp/admin`; `api.aesculapp.floatbox.at` liefert Symfony ausschließlich über `/var/www/html/aesculapp/server/public` aus. Die API erlaubt per CORS ausschließlich die beiden HTTPS-Ursprünge der Kunden-App und des Adminportals. Die zugehörigen Nginx-Vorlagen liegen versioniert unter `ops/nginx/`. Der Deployment-Mechanismus darf lokale Server-Konfiguration (`server/.env.local`), JWT-Schlüssel (`server/config/jwt/`) sowie Laufzeitdaten (`server/var/`) nicht überschreiben.

Der Demo-Build wird mit `npm run build:demo --prefix client` erzeugt. Die API-Basisadresse wird in der Browser-Demo anhand des Hosts aufgelöst: `localhost` und `127.0.0.1` verwenden `http://localhost:6080/api/v1`; alle anderen Browser-Hosts verwenden `https://api.aesculapp.floatbox.at/api/v1`. Die native Online-App läuft in ihrer WebView ebenfalls unter `https://localhost`; deshalb ersetzt ihr Floatbox-Build diese hostabhängige Konfiguration ausdrücklich durch die feste HTTPS-Demo-API-Adresse. Der native Apotheken-Build verwendet entsprechend eine eigene feste Apotheken-API-Adresse. Das Installationsskript lehnt Builds ab, in denen zusätzlich die lokale oder andere Online-API-Adresse vorkommt. Der GitHub-Workflow `.github/workflows/deploy-demo.yml` baut Kunden-App und Adminportal auf dem GitHub-Runner und überträgt anschließend nur deren Builds sowie den produktionsbereiten Symfony-Code einschließlich `vendor/`. Der alte Composer auf dem Demo-Server wird dadurch nicht verwendet.

Der Demo-Workflow akzeptiert als Ziel ausschließlich `/var/www/html/aesculapp` und stellt nach dem Symfony-Cache-Clear die Lese- und Schreibrechte für den PHP-FPM-Benutzer `www-data` her. Das auf dem VPS installierte Wartungsskript behält für eigene Sperr- und Statusdateien `umask 077`, startet nur die Demo-PHP-Befehle aber mit `umask 0007`, damit ein neu erzeugter Symfony-Cache für die Gruppe `www-data` nutzbar bleibt. Der Apotheken-Workflow und dessen World4You-Pfade werden dadurch nicht verändert.


## UX- und Theme-Grundlagen

Die Anwendung wird zunächst mit einem leichten, hellen Erscheinungsbild für den Gesundheits- und Apothekenbereich gestaltet.

Das visuelle Design soll ruhig, vertrauenswürdig, freundlich und klar wirken. Die Oberfläche verwendet bewusst wenige Farben und vermeidet eine überladene oder stark dekorative Gestaltung.

### Erstes Theme

Das erste Theme ist ein helles Standard-Theme mit folgenden Grundprinzipien:

- helle, freundliche Flächen
- hoher Weißanteil
- wenige Akzentfarben
- zurückhaltende Farbgebung passend zu Gesundheit und Apotheke
- klare Hierarchien
- gut lesbare Typografie
- großzügige Abstände
- einfache, verständliche Icons
- ausreichend große Touch-Flächen
- hoher Kontrast und gute Lesbarkeit
- keine rein dekorativen Farbunterschiede für wichtige Zustände

Die konkrete Farbpalette wird separat festgelegt.

#### Theme STA

Das erste konkrete Mandanten-Theme trägt den technischen Namen `sta` und orientiert sich am Erscheinungsbild der Stadt-Apotheke Trofaiach.

- Primärfarbe: STA-Blau (`#4b86b0`)
- dunkle Vordergrundfarbe: Schieferblau (`#223645`)
- heller Hintergrund: Eisblau (`#f1f6fa`)
- Überschriften: Google Font Nunito
- Fließtext und Bedienelemente: Google Font Rubik
- Logo und Favicon: lokale Tenant-Assets unter `assets/tenants/sta/`

Die Google Fonts werden über lokale Font-Pakete gebündelt und nicht zur Laufzeit von Google geladen. Das Theme wird über `data-theme="sta"` aktiviert; Komponenten verwenden weiterhin ausschließlich semantische Tokens und enthalten keine STA-spezifischen Farbwerte.

### Auswahl und Auslieferung von Themes

Eine Kundeninstallation liefert grundsätzlich genau ein Theme aus. Endkundinnen und Endkunden erhalten keine Theme-Auswahl in der App.

Während der Entwicklung wird das auszuliefernde Theme zentral in `client/src/app/core/theme/theme.config.ts` festgelegt. Für ein neues Theme genügt es, den dort definierten Theme-Namen und die zugehörigen Assets aus dem jeweiligen Tenant-Ordner auszuwählen. Komponenten greifen ausschließlich über den `ThemeService` auf Theme-Metadaten wie Logo und Apothekenname zu; Browser- und Apple-Touch-Icon werden ebenfalls aus dieser Theme-Konfiguration gesetzt.

Langfristig darf ausschließlich die Admin-Oberfläche die Theme-Konfiguration ändern. Diese administrative Änderung bestimmt die Konfiguration einer Installation beziehungsweise eines neuen Builds; sie wird nicht als frei verfügbare Umschaltfunktion in der Kunden-App umgesetzt.

### Theme-Fähigkeit von Beginn an

Farben, Abstände, Typografie, Radien, Schatten und andere wiederkehrende Designwerte werden nicht direkt in Komponenten fest codiert.

Stattdessen werden zentrale Design Tokens beziehungsweise CSS Custom Properties verwendet.

Beispiel:

```css
:root {
  --color-background: #ffffff;
  --color-surface: #f7f8f8;
  --color-text: #1f2525;
  --color-text-muted: #667070;
  --color-primary: #3a7d70;
  --color-border: #dfe5e4;

  --radius-small: 0.5rem;
  --radius-medium: 0.75rem;

  --spacing-small: 0.5rem;
  --spacing-medium: 1rem;
  --spacing-large: 1.5rem;
}
```

Komponenten verwenden ausschließlich diese semantischen Variablen und keine apothekenspezifischen Farbwerte.

Beispiel:

```css
.card {
  background: var(--color-surface);
  color: var(--color-text);
  border: 1px solid var(--color-border);
}
```



### Tailwind CSS und Theme-System

Für das Frontend wird Tailwind CSS verwendet.

Tailwind dient als Grundlage für:

- Layout und Responsive Design
- Abstände und Größen
- Typografie
- Komponenten-Styling
- Zustände und Interaktionen
- mobile-first Gestaltung

Das Theme-System wird trotzdem über semantische Design Tokens aufgebaut. Tailwind-Klassen sollen nicht dazu führen, dass konkrete Markenfarben direkt in allen Komponenten verteilt werden.

Zu vermeiden:

```html
<button class="bg-emerald-600 text-white">
```

Bevorzugt wird eine semantische Theme-Abstraktion, sodass Komponenten beispielsweise mit Rollen wie `primary`, `surface`, `foreground`, `muted`, `border`, `success`, `warning` und `danger` arbeiten.

Die zugrunde liegenden Werte sollen zentral über CSS Custom Properties beziehungsweise die Tailwind-Theme-Konfiguration steuerbar sein.

Dadurch bleiben folgende Erweiterungen möglich:

- Dark Mode
- apothekenspezifische Farben
- unterschiedliche SaaS-Themes
- spätere White-Label-Apps
- zentrale Anpassung des Designs ohne Änderungen an den Fachkomponenten

Tailwind wird damit als Styling-Werkzeug verwendet, während die eigentliche visuelle Identität über das zentrale Theme-System definiert wird.

### Icon-System

Für Bedien- und Statusicons wird Lucide verwendet. Die Angular-22-kompatible Integration erfolgt über `@ng-icons/core` und `@ng-icons/lucide`; benötigte Icons werden zentral in `client/src/app/core/icons/lucide-icons.ts` registriert. Dadurch werden ausschließlich verwendete Icons gebündelt und ihre Farbe folgt weiterhin den semantischen Theme-Token der jeweiligen Komponente. Neue handgezeichnete Inline-SVGs für Standard-UI-Icons sollen nicht ergänzt werden.

### Vorbereitung für Dark Mode

Ein Dark Mode ist für eine spätere Entwicklungsphase vorgesehen.

Bereits das erste Theme wird daher so aufgebaut, dass ein alternatives Farbschema ergänzt werden kann, ohne Komponenten neu gestalten zu müssen.

Beispiel:

```css
[data-theme="dark"] {
  --color-background: #111515;
  --color-surface: #1a2020;
  --color-text: #f3f6f5;
  --color-text-muted: #adb8b5;
  --color-primary: #74b7a7;
  --color-border: #303a38;
}
```

Komponenten dürfen daher nicht davon ausgehen, dass Hintergründe immer weiß oder Texte immer dunkel sind.

### Vorbereitung für SaaS-Themes

Langfristig sollen einzelne Apotheken ihr Erscheinungsbild konfigurieren können.

Mögliche konfigurierbare Werte:

- Primärfarbe
- Sekundär- beziehungsweise Akzentfarbe
- Logo
- App-Icon
- gegebenenfalls Schriftfamilie
- Border-Radius beziehungsweise visuelle Ausprägung
- Light- und Dark-Theme

Die fachlichen Komponenten bleiben unabhängig vom jeweiligen Kunden-Theme.

Eine spätere Mandantenkonfiguration könnte beispielsweise folgende Struktur liefern:

```json
{
  "theme": {
    "name": "stadtapotheke",
    "logo": "/assets/tenant/stadtapotheke/logo.svg",
    "colors": {
      "primary": "#39796d",
      "accent": "#dceee9"
    }
  }
}
```

Diese Konfiguration dient ausschließlich der Darstellung. Sicherheits- oder fachliche Logik darf nicht von Theme-Werten abhängig sein.

### UX-Grundsatz

Die Anwendung soll wie eine eigenständige Gesundheits-App wirken und nicht wie eine klassische Website innerhalb eines App-Rahmens.

Mobile Nutzung wird als primärer Anwendungsfall betrachtet. Desktop und Tablet bleiben vollständig nutzbar, werden jedoch ausgehend von einer mobilen Informationsarchitektur entwickelt.

### Arbeitsviewport im Prototyp

Während der ersten Prototyping-Phase wird die App auch auf Desktop-Bildschirmen in einem maximal 500 px breiten App-Viewport dargestellt. Dadurch werden die zentralen Kundenabläufe konsequent für Smartphone-Breiten einschließlich größerer Geräte gestaltet und getestet.

Diese Begrenzung ist eine Darstellungsvorgabe für die aktuelle Phase und keine dauerhafte technische Einschränkung. Layouts werden weiterhin mobile-first, mit klaren Layout-Containern, sinnvollen Spaltenstrukturen und erweiterbaren Breakpoints aufgebaut. Fachliche Komponenten dürfen deshalb nicht auf eine unveränderliche Einzelspalte oder fixe Bildschirmbreite fest verdrahtet werden. Spätere Tablet- und Desktop-Layouts können so ergänzt werden, ohne die Informationsarchitektur neu aufzubauen.

Das Designsystem soll konsistent, zugänglich und wiederverwendbar aufgebaut werden, damit spätere neue Module und kundenspezifische Themes ohne grundlegende Neugestaltung ergänzt werden können.


## Erste UI-Komponenten

### Schlanke Headerbar

Die Anwendung erhält eine kompakte Headerbar als wiederkehrendes Navigationselement.

Bestandteile:

- Hamburger-Menü zum Öffnen der Hauptnavigation
- kleines Apotheken- beziehungsweise App-Logo
- kleines Profilbild des angemeldeten Benutzers
- Klick auf das Profilbild führt direkt zur Profilseite

Grundprinzipien:

- geringe Höhe
- mobile-first
- zurückhaltende Gestaltung
- klare Touch-Flächen trotz kompakter Optik
- keine unnötigen Texte oder zusätzlichen Bedienelemente
- Logo und Profilbild werden theme- beziehungsweise mandantenfähig aufgebaut
- die Headerbar darf keine festen Markenfarben enthalten, sondern verwendet die zentralen Theme-Tokens

Die genaue Positionierung kann im Prototypen visuell getestet werden. Funktional gilt:

```text
Header
├── Hamburger-Menü
├── Mini-Logo
└── Mini-Profilbild → Profilseite
```

Auf kleinen Displays soll die Headerbar möglichst wenig vertikalen Raum beanspruchen und den eigentlichen App-Inhalt nicht dominieren.


### Footerbar / Bottom Navigation

Die mobile Anwendung erhält eine dauerhaft gut erreichbare Footerbar beziehungsweise Bottom Navigation für die wichtigsten App-Bereiche.

Die endgültigen Navigationseinträge werden erst nach Ausarbeitung der Informationsarchitektur festgelegt.

Bereits vorgesehen:

- zentraler beziehungsweise besonders hervorgehobener Zugang zum QR-/Rechnungsscanner
- weitere wichtige Hauptbereiche der App werden später ergänzt

Grundprinzipien:

- mobile-first
- wenige, klar erkennbare Hauptaktionen
- Kombination aus Icon und bei Bedarf kurzer Beschriftung
- ausreichend große Touch-Flächen
- aktive Seite klar erkennbar
- Safe Areas von iOS und Android berücksichtigen
- keine apothekenspezifischen Farben direkt in der Komponente
- Scanner-Aktion darf visuell stärker hervorgehoben werden als normale Navigationseinträge

Vorläufige Struktur:

```text
Bottom Navigation
├── [noch offen]
├── [noch offen]
├── QR-/Rechnungsscanner
├── [noch offen]
└── [noch offen]
```

Die Anzahl und Auswahl der Einträge wird im Prototyp anhand der wichtigsten Kundenabläufe festgelegt. Es sollen nicht vorsorglich Funktionen in die Bottom Navigation aufgenommen werden, die dort später keinen regelmäßigen Zugriff benötigen.


### Seitenweises Loading-Verhalten

Um sichtbare Layoutsprünge beim Laden von Seiten und deren Daten zu vermeiden, wird für Seitenwechsel und initiale Datenladevorgänge ein einheitlicher Loading-Zustand verwendet.

Grundregel:

- Headerbar bleibt sichtbar.
- Footerbar beziehungsweise Bottom Navigation bleibt sichtbar.
- Der eigentliche Seiteninhalt wird während des Ladens vollständig durch einen Loader ersetzt beziehungsweise überdeckt.
- Der Loading-Bereich verwendet zunächst einen weißen beziehungsweise durch das aktuelle Theme definierten Hintergrund.
- In der Mitte des Inhaltsbereichs wird ein klar erkennbarer Loading Spinner angezeigt.
- Der Benutzer soll währenddessen keine teilweise geladenen oder springenden Inhalte sehen.

Konzeptionell:

```text
┌──────────────────────────────┐
│ Headerbar                    │
├──────────────────────────────┤
│                              │
│                              │
│        Loading Spinner       │
│                              │
│                              │
├──────────────────────────────┤
│ Bottom Navigation            │
└──────────────────────────────┘
```

Der Loader bezieht sich auf den jeweiligen Seiteninhalt und nicht auf die gesamte Anwendung.

Auch diese Darstellung muss theme-fähig umgesetzt werden. Statt eines fest codierten weißen Hintergrunds wird langfristig ein semantischer Hintergrundwert wie `--color-background` beziehungsweise ein entsprechender Tailwind-Theme-Token verwendet.

Ziel ist ein ruhiger, stabiler Seitenwechsel ohne sichtbares Nachladen einzelner Komponenten oder nachträgliche Größenänderungen.

### Globale Statusmeldungen

Kurze, nicht blockierende Status- und Fehlermeldungen werden zentral über `StatusMessageService` ausgelöst und in der App Shell als Snackbar angezeigt. Die Snackbar erscheint oberhalb der Bottom Navigation, verschwindet nach kurzer Zeit automatisch und kann durch seitliches Wischen oder über eine zugängliche Schließen-Aktion beendet werden. Sie liegt immer über allen interaktiven Layern, insbesondere Dialogen, Offcanvas-Navigation und Seiteninhalten, damit Fehlermeldungen unmittelbar lesbar bleiben. Fachkomponenten dürfen keine eigenen, dauerhaften Snackbar-Implementierungen erzeugen.

Werden Formular- oder Seitenfehler eingeblendet, scrollen Kunden-App und Adminportal zum ersten sichtbaren Fehler. In einem Modal soll dessen scrollbarer Bereich bewegt werden, damit die Meldung nicht unterhalb des sichtbaren Ausschnitts verborgen bleibt; reduzierte Bewegung wird respektiert.

Interaktive Layer wie Seitennavigation und Snackbar verwenden kurze, sanfte CSS-Transitions für Ein- und Ausblendungen. Beim Wischen verlässt eine Snackbar die Ansicht in Wischrichtung; bei automatischem Schließen blendet sie nach unten aus. `prefers-reduced-motion` verkürzt alle diese Übergänge für Nutzerinnen und Nutzer mit reduzierter Bewegungseinstellung.

Texte für Status- und Fehlermeldungen werden als `$localize`-Nachrichten mit stabilen benutzerdefinierten IDs gepflegt. Die deutsche Ausgangssprache (`de`) ist in `angular.json` definiert; die extrahierte Übersetzungsdatei liegt unter `client/src/locale/messages.de.json` und wird mit `npm run extract-i18n` aktualisiert. Fachkomponenten verwenden zentrale i18n-Nachrichten statt sichtbare Meldungstexte direkt zu hinterlegen.


## Mandantenstrategie

Zum aktuellen Stand erhält jede Apotheke eine eigene, separat gebrandete App.

Eine zentrale App mit Apothekenauswahl ist für die erste Version nicht vorgesehen.

Das bedeutet für die Benutzeroberfläche:

- keine Apothekenauswahl
- keine Mandantenumschaltung durch Kunden
- keine Auswahl einer Stammapotheke
- Branding und Inhalte beziehen sich immer auf genau eine Apotheke
- Login und Registrierung gelten innerhalb der jeweiligen Apotheken-App

Trotzdem wird die technische Architektur von Beginn an mandantenfähig vorbereitet.

### Grundprinzip

Auch wenn eine App zunächst nur genau eine Apotheke repräsentiert, sollen fachliche Daten intern einer Apotheke beziehungsweise einem Mandanten zugeordnet werden können.

Beispielhafte spätere Struktur:

```text
Tenant / Pharmacy
├── Users
├── CustomerRelations
├── Appointments
├── Rewards
├── Receipts
├── News
├── Messages
└── Settings
```

Die aktuell aktive Apotheke wird in der ersten Version nicht vom Benutzer gewählt, sondern ergibt sich aus der jeweiligen App-Konfiguration.

Beispiel:

```json
{
  "tenant": {
    "id": "stadtapotheke-trofaiach",
    "name": "Stadtapotheke Trofaiach"
  }
}
```

Diese Information kann zunächst fest in der Build- beziehungsweise App-Konfiguration hinterlegt sein und später durch eine zentrale Mandantenauflösung ersetzt werden.

### Sicherheitsgrundsatz

Die Mandanten-ID ist niemals ein ausreichendes Sicherheitsmerkmal.

Das Backend muss später bei jedem Zugriff prüfen:

- welcher Benutzer angemeldet ist,
- zu welchem Mandanten der angefragte Datensatz gehört,
- ob der Benutzer für diesen Mandanten berechtigt ist,
- ob der konkrete Datensatz innerhalb dieses Mandanten sichtbar oder bearbeitbar ist.

Eine vom Frontend übermittelte `tenantId` darf daher nie ungeprüft als Berechtigungsnachweis verwendet werden.

### Ziel

Die erste Version bleibt für Kunden möglichst einfach:

```text
App der Apotheke öffnen
        ↓
Login / Registrierung
        ↓
direkt in die eigene Apotheken-App
```

Die technische Struktur soll jedoch einen späteren Ausbau ermöglichen, beispielsweise:

- zentrale App mit Apothekenauswahl
- Benutzer mit Beziehungen zu mehreren Apotheken
- SaaS-Backend für mehrere Mandanten
- White-Label-Apps auf gemeinsamer Codebasis
- getrennte oder gemeinsame Store-Apps


## Regel für native Gerätefunktionen

Für native Gerätefunktionen gilt folgende Priorität:

1. Offizielle Capacitor-Plugins verwenden
2. Nur wenn kein offizielles Plugin vorhanden oder ausreichend geeignet ist: etabliertes Community-Plugin prüfen
3. Eigenes Capacitor-Plugin beziehungsweise eigener nativer Swift-/Kotlin-Code nur dann entwickeln, wenn keine geeignete bestehende Lösung verfügbar ist

Ziel ist es, die native Codebasis so klein wie möglich zu halten und möglichst viel Funktionalität über offiziell gepflegte Capacitor-Schnittstellen abzudecken.

Typische Bereiche, die bevorzugt über offizielle Capacitor-Plugins umgesetzt werden sollen:

- Barcode-/QR-Scanning
- Kamera
- Push Notifications
- App Lifecycle
- Browser / externe Links
- Device Information
- Network Status
- Filesystem
- Share
- Haptics
- Keyboard
- Status Bar
- Splash Screen

Auch bei Verwendung offizieller Plugins greift die Fachlogik nicht direkt auf Capacitor zu.

Stattdessen werden eigene Angular Services beziehungsweise Adapter verwendet:

```text
Feature-Komponente
        ↓
eigener Angular Service / Adapter
        ↓
offizielles Capacitor Plugin
        ↓
native Plattform
```

Beispiel:

```text
ReceiptScannerComponent
        ↓
BarcodeScannerService
        ↓
@capacitor/barcode-scanner
        ↓
iOS / Android
```

Dadurch bleiben:

- Komponenten testbar
- Browser-/Mock-Implementierungen möglich
- spätere Plugin-Wechsel beherrschbar
- native Details aus der Fachlogik herausgehalten

Eigener nativer Code ist ausdrücklich keine Standardlösung, sondern eine Ausnahme für Funktionen, die sich mit offiziellen oder geeigneten bestehenden Plugins nicht umsetzen lassen.


## KI-gestützte Angular-Entwicklung

Da das Projekt mit KI-Unterstützung entwickelt wird, gelten zusätzlich die offiziellen Angular-Empfehlungen für LLM- und AI-gestützte Entwicklung:

https://angular.dev/ai/develop-with-ai

Die jeweils aktuelle offizielle Angular-Best-Practices-Datei für KI-Werkzeuge soll als zusätzliche Entwicklungsregel in das Repository übernommen und bei der Arbeit mit Codex berücksichtigt werden.

Die Angular-Empfehlungen werden nicht vollständig in dieser Projektdatei dupliziert, da sie vom Angular-Team regelmäßig aktualisiert werden. Die offizielle Quelle hat für allgemeine Angular-Konventionen Vorrang, sofern sie nicht einer bewussten projektspezifischen Entscheidung in dieser Datei widerspricht.

Zum aktuellen Stand gehören insbesondere folgende Grundsätze dazu:

- striktes TypeScript Type Checking
- `any` vermeiden; bei unbekannten Typen `unknown` verwenden
- moderne Standalone Components verwenden
- Signals für lokalen und reaktiven State bevorzugen
- Feature-Routen lazy laden
- Komponenten klein und auf eine Verantwortung begrenzen
- moderne `input()`, `output()`, `model()` und `computed()` APIs verwenden
- neue Formulare bevorzugt mit Signal Forms umsetzen; andernfalls Reactive Forms
- natives Angular Control Flow mit `@if`, `@for` und `@switch` verwenden
- `ngClass` und `ngStyle` vermeiden und stattdessen Class-/Style-Bindings verwenden
- Services nach dem Single-Responsibility-Prinzip strukturieren
- Dependency Injection über `inject()` verwenden
- statische Bilder mit `NgOptimizedImage` behandeln
- Accessibility von Beginn an berücksichtigen, insbesondere WCAG AA und AXE-Prüfungen

### Angular-Kontext für Codex

Zusätzlich stellt Angular speziell für LLMs aufbereitete Dokumentationsdateien bereit:

- `llms.txt` als Index relevanter Angular-Ressourcen
- `llms-full.txt` als umfangreicheren Angular-Kontext

Diese Ressourcen können Codex bei Bedarf als aktuelle Referenz für Angular-Konventionen und APIs dienen.

### Priorität der Regeln

Bei der KI-gestützten Entwicklung gilt:

```text
projektspezifische Entscheidungen in ENTWICKLUNG.md
        ↓
aktuelle offizielle Angular AI Best Practices
        ↓
allgemeine Angular-Dokumentation
```

Bewusste Architekturentscheidungen dieses Projekts – beispielsweise CSR, Tailwind CSS, Capacitor-Abstraktionen oder die Mock-/Repository-Struktur – werden nicht durch allgemeinere AI-Empfehlungen überschrieben.

## Kundenprofil

Das Kundenprofil wird über geschützte, mandantenprüfende Endpunkte gelesen und aktualisiert. Es enthält Anzeigename, E-Mail-Adresse sowie optionale Kontakt- und Adressdaten. Profilbilder werden im Client vor dem Upload in einen 512×512-Pixel-Kreis-Ausschnitt gebracht; der Server prüft Dateityp und Größe und legt sie unter server/public/uploads/profiles ab. Dadurch bleibt die Bildbearbeitung ohne zusätzliche Browser- oder Native-Abhängigkeit in PWA und Capacitor gleich. Die Symfony-Laufzeit verwendet Europe/Vienna als Zeitzone und Deutsch als Standard-Locale.

Die Kunden-App öffnet über den Profilavatar eine kompakte Kontoübersicht unter `/profil`. Von dort führen eigene, geschützte Unterseiten zum Bearbeiten der Profil- und Benachrichtigungseinstellungen (`/profil/bearbeiten`), zur gemeinsamen Änderung von E-Mail-Adresse und Benutzername mit Passwort- und E-Mail-Bestätigung (`/profil/benutzername`) und zur Löschung des Kundenzugangs mit Passwort und Bestätigungsdialog (`/profil/konto-loeschen`). Das normale Profilformular bietet keine separate E-Mail-Änderung. Die übrigen Sicherheits- und Löschabläufe der API bleiben unverändert.

Die Adminlisten für Punktebuchungen und aktive Einlösungen enthalten einen klickbaren Kundenavatar. Vollständige Kundendaten werden erst nach diesem Klick über einen geschützten, mandantengeprüften Admin-Endpunkt geladen und in einem gemeinsamen Modal angezeigt.

Die Kunden-App behält Access Tokens ausschließlich im Arbeitsspeicher. Beim Login und bei der Registrierung wird zusätzlich ein rotierendes, 30 Tage gültiges Refresh Token als HttpOnly-Cookie für die API ausgestellt. Nach einem Hard Reload fragt die App damit ein neues Access Token an. Ein expliziter Logout widerruft das Refresh Token serverseitig und entfernt das Cookie.

Der im Kunden-Dashboard und in der Prämienansicht dargestellte Punktestand wird über denselben geschützten API-Endpunkt aus dem Transaktionsbuch berechnet. Dadurch gibt es keine abweichenden, fest eingebauten Anzeige-Werte.

Die Kunden-Punktehistorie liest ausschließlich echte Transaktionen aus dem serverseitigen Transaktionsbuch. Die Prämienseite zeigt die zehn neuesten Einträge; eine separate, geschützte Buchungsseite lädt weitere Einträge in serverseitig paginierten Seiten zu je zehn Buchungen. Bei einer QR-basierten Punktegutschrift wird die Buchung mit dem zugehörigen Loyalitätsbeleg verknüpft; so kann die Historie zusätzlich zum Buchungszeitpunkt das Rechnungsdatum anzeigen. Historische, noch nicht zuordenbare Buchungen bleiben weiterhin vollständig sichtbar, jedoch ohne Rechnungsdatum.

Apotheken-News sind mandantengebundene Inhalte mit Titel, Untertitel, optionalem Beitragsbild, editierbarem Beitragsdatum, Sichtbarkeit und optionalem Anzeigezeitraum. Die Adminoberfläche verwaltet sie in einer serverseitig paginierten Liste und einem separaten Editor. Der Detailtext wird als begrenztes HTML aus einer kleinen eingebauten Formatierungsleiste gespeichert und auf dem Server bereinigt; so bleibt die Kunden-App vor eingebettetem Skriptinhalt geschützt, ohne eine schwere Editor-Abhängigkeit einzuführen. Der Editor kann geprüfte Bilddateien in den Text hochladen und Bilder sowie Links einfügen. Die Kunden-App lädt ausschließlich aktuell sichtbare Beiträge innerhalb ihres Anzeigezeitraums über einen öffentlichen, auf den Build-Tenant begrenzten Endpunkt und zeigt sie auf einer eigenen Blog-Detailseite an.

Neue Apotheken-News werden standardmäßig als nicht sichtbarer Entwurf gespeichert. Die Freigabe erfolgt über die ausdrückliche Aktion „Veröffentlichen“ mit Bestätigung im Admin-Modal; dort werden der früheste Sichtbarkeitszeitpunkt und der Zeitpunkt des möglichen Push-Versands erläutert. „Anzeigen ab“ und das Beitragsdatum müssen zusätzlich erreicht sein, bevor ein Beitrag in der Kunden-App erscheint oder für News-Push eingereiht wird. Eine spätere Verschiebung des Anzeige- oder Beitragsdatums darf bereits eingereihte, noch nicht versandte News-Push-Mitteilungen nicht vorzeitig auslösen. Der Admin sieht Entwürfe, geplante, live geschaltete und abgelaufene Beiträge als solche. Für Apotheken-News ist derzeit nur Push-Versand implementiert; ein E-Mail-Kanal erfordert eine gesonderte Entscheidung über Einwilligung und Empfängerauswahl.

Das Adminportal verwaltet unter Einstellungen mandantengebundene Marken-Assets: Logo, quadratisches Logo und Favicon. Sie werden unabhängig vom jeweiligen Angular-Build unter `server/public/uploads/tenant-branding/` gespeichert und durch die Admin-API mit derselben Datei-Prüfung und Drag-and-Drop-Interaktion wie andere Inhaltsbilder verwaltet. Kunden-App und Adminportal laden das Favicon beim Start über den öffentlichen, auf den Build-Mandanten begrenzten Endpunkt `GET /api/v1/branding`; der Adminbereich verwendet damit bewusst dasselbe Apotheken-Favicon. Fehlen Dateien oder ist die API vorübergehend nicht erreichbar, verwenden sie die mit dem Build ausgelieferten Platzhalter `LOGO` beziehungsweise `L` und ein lokales Favicon. Eine Theme-Auswahl durch Kundinnen und Kunden gibt es weiterhin nicht.

Unter Einstellungen kann zusätzlich eine optionale HTTPS-Webadresse der Apotheke hinterlegt werden. Die Kunden-App zeigt sie auf einer eigenen, authentifizierten Seite im iFrame und bietet immer einen Link zum externen Öffnen. Die Webseite selbst bleibt für ihre Darstellung verantwortlich: AesculApp greift nicht per CSS oder JavaScript auf fremde iFrame-Inhalte zu. Die Zielseite muss das Einbetten über ihre Sicherheitsheader erlauben; blockiert sie dies, steht zumindest der externe Link zur Verfügung.

Nach dem ersten Öffnen der eingebundenen Webseite bleibt ihr iFrame während der angemeldeten App-Sitzung in der App-Shell verbunden und wird beim Wechsel auf andere App-Seiten nur ausgeblendet. Dadurch bleiben die innerhalb der fremden Webseite erreichte Unterseite, deren Formularzustand und Scrollposition beim Zurückkehren erhalten, ohne fremde iFrame-Inhalte auszulesen oder deren Cookies zu übertragen. Abmelden, Hard Reload oder ein vollständiges Schließen der App starten die Webseite neu; die Einbettung wird erst beim ersten Aufruf geladen.

Kunden können pro Mandant im Profil bis zu vier optionale Schnellzugriffe für den Footer auswählen: Home, Chat, Prämien, Gutscheine, Nachrichten, Termine, Medikamentenplan, Familie, Kontakt und – sofern eingerichtet – die Webseite. Die Auswahl beeinflusst ausschließlich die untere Schnellnavigation; alle Bereiche bleiben über das Hauptmenü erreichbar. Der Rechnungsscanner belegt unabhängig von diesen Einstellungen stets die mittlere Footer-Position; die ausgewählten Einträge werden automatisch links und rechts davon angeordnet. Die Terminseite bündelt „Neuer Termin“ und „Meine Termine“ in zwei Tabs. Bestehende Direktlinks auf `/termine/meine` öffnen den zweiten Tab; ältere Footer-Einstellungen mit `my-appointments` werden im Kunden-Frontend als „Termine“ angezeigt.

Der Medikamentenplan ist ein geschützter, mandantengebundener Privatbereich eines Kunden. Medikamentenname, Stärke beziehungsweise Einheit, das klassische vierteilige Einnahmeschema Morgens–Mittags–Abends–Nachts (zum Beispiel `1-0-0-1`), Notizen und optionale Fotos werden mit dem bestehenden authentifizierten Verschlüsselungsdienst verschlüsselt gespeichert; Fotos gehören nie zur öffentlichen Mediathek und sind nur über einen authentifizierten Abruf des Besitzers sichtbar. Der erste Stand verwaltet die Angaben sowie ein optionales Nachkaufdatum. Kunden können im Profil die Uhrzeiten für Morgens, Mittags, Abends und Nachts zentral einstellen; diese gelten später für alle ihre Medikamente und verhindern eine redundante Zeitangabe je Medikament. Die separate Push-Freigabe für Medikamentenerinnerungen ist standardmäßig deaktiviert. Zeitgesteuerte Einnahmeerinnerungen werden ausdrücklich erst mit dem nativen Capacitor-Build umgesetzt: Dann plant das Gerät lokale Benachrichtigungen selbst. Für die Browser-/PWA-Version wird bewusst kein häufig laufender Web-Push-Cronjob eingeführt. Familienfreigaben benötigen zusätzlich ein eigenes Berechtigungsmodell.

Im nativen Build setzt `MedicationReminderService` diese Entscheidung über einen eigenen Adapter zum offiziellen `@capacitor/local-notifications`-Plugin um. Ausschließlich Medikamente des angemeldeten Kunden mit einer Dosis größer als null erzeugen tägliche lokale Erinnerungen zu dessen vier Profil-Uhrzeiten; gleiche Uhrzeiten werden zusammengefasst. Der Sperrbildschirmtext nennt keine Medikamentennamen oder Dosierungen. Die App gleicht den Plan bei Anmeldung, Änderungen am eigenen Medikamentenplan beziehungsweise Profil und beim erneuten Aktivieren der App ab. Beim Abmelden oder Deaktivieren werden nur die reservierten Medikamenten-Benachrichtigungen gelöscht; andere App-Mitteilungen bleiben unberührt. Ein vorübergehend nicht erreichbarer Server löscht bereits geplante Erinnerungen nicht. Die PWA plant weiterhin keine lokalen Einnahmeerinnerungen. Die Geräteberechtigung wird im Profil gesondert angezeigt und angefordert; die serverseitige Option allein ist keine Betriebssystemfreigabe. Unter Android kann eine fehlende Berechtigung für exakte Alarme zu verspäteter Zustellung führen und wird sichtbar ausgewiesen. Auch lokale Systembenachrichtigungen sind keine medizinisch garantierte Alarmfunktion.

Die native Planung verwendet einzelne, datierte Benachrichtigungen für jeweils 14 Kalendertage statt der täglichen Wiederholungsregel des Plugins: Unter Android wurde bei dieser Regel nur die erste Auslösung aufweckend geplant, spätere Auslösungen nicht. Bis zu 56 zukünftige Einnahmezeiten bleiben damit zugleich geplant; beim nächsten App-Start oder Aktivieren wird der Zeitraum ergänzt. Datum, Tagesabschnitt und Uhrzeit ergeben eine eigene stabile Benachrichtigungs-ID. Bei einem Kaltstart werden künftige Termine einmal neu bewaffnet, weil Android etwa nach einem erzwungenen App-Stopp Alarme verlieren kann, während das Plugin sie noch als geplant meldet. Beim normalen Aktivieren der laufenden App bleiben unveränderte Alarme und bereits ausgelöste Meldungen unangetastet; nur geänderte oder entfallene zukünftige Termine werden ersetzt. Bei länger als 14 Tagen ohne App-Öffnung endet der vorab geplante Zeitraum; das Feature bleibt deshalb eine unterstützende Erinnerung und kein medizinisch verlässlicher Alarmdienst.

Nur zur Migration der früheren täglichen Android-Alarme räumt `LegacyMedicationAlarmMigration` beim Start der nativen App die vier fest reservierten Alt-IDs direkt über `AlarmManager` auf. Auf dem Huawei-Testgerät blieb ein alter Alarm trotz `LocalNotifications.cancel()` bestehen. Die Migration erstellt keine neuen Alarme, berührt keine anderen Benachrichtigungen oder App-Daten und ist bei wiederholtem Start idempotent. Die reguläre Erinnerungsplanung verbleibt vollständig im gekapselten Adapter des offiziellen Capacitor-Plugins; PWA und iOS sind von diesem Android-Sonderfall nicht betroffen.

Die vier Profil-Uhrzeiten sind freiwillig. Ein bewusst geleertes Zeitfeld wird als leerer Wert gespeichert und deaktiviert nur die Erinnerung für diesen Tagesabschnitt; ausgefüllte Uhrzeiten werden weiterhin auf `HH:mm` geprüft. Die persönlichen Profilangaben bleiben auch bei aktivierten Medikamentenerinnerungen freiwillig und sind lediglich für den separaten Profilbonus relevant.

### Medikamentenverfügbarkeit (lokaler Implementierungsstand)

Die Verfügbarkeitsabfrage ist je Apotheke in den Backend-Einstellungen ausdrücklich aktivierbar und standardmäßig ausgeschaltet. Solange sie aus ist, blendet die Kunden-App Suchseite, Menülink, Katalogauswahl und Statusangaben vollständig aus; ein direkter Aufruf wird zum persönlichen Medikamentenplan umgeleitet und die Kunden-Such-API gibt 404 zurück. Freitext-Medikamente und Einnahmeerinnerungen bleiben nutzbar. Bereits gespeicherte Katalogverknüpfungen bleiben beim Bearbeiten erhalten und werden bei erneuter Aktivierung wieder angezeigt. Die öffentliche Branding-Antwort überträgt nur den Schalter, keine Bestandsdaten. Der Admin-Debug-Zugriff bleibt für die Einrichtung möglich.

Nur für die Testphase kann ein Mandantenadministrator unter „Debugging“ die Frischeprüfung des Bestands ausdrücklich übergehen. Der Importzeitpunkt in der Datenbank bleibt dabei unverändert; Katalog **und** mandantenbezogener Bestandsimport müssen vorhanden sein. Suche und persönlicher Plan berechnen dann Farben aus dem alten Snapshot und kennzeichnen diese Ergebnisse in der Kunden-App sichtbar als Testdaten. Die Funktion darf nicht als aktuelle Lagerauskunft verstanden werden und muss vor dem Livegang wieder deaktiviert und aus dem Produkt entfernt werden.

Der serverseitige Import `app:medicines:import --catalogue=<APGDA.001> --stock-log=<ApoScout.txt>` liest die lokalen Dateien ein. Der APGDA-Festbreitendatensatz wird als CP850 mit 128 Nutzbytes je Zeile geprüft. PZN, Bezeichnung, Packungsangabe, Liefercode und die nur intern sichtbaren Preisfelder liegen im indexierten Katalog. Der ApoScout-Log wird ab dem letzten vollständigen `UpdateFull` als Bestands-Snapshot rekonstruiert und durch abgeschlossene `UpdateDelta`-Blöcke aktualisiert. Gleiche Dateiinhalte werden anhand SHA-256 übersprungen; unvollständige Dateien brechen vor einer Datenbankänderung ab. Die Datenbank hält Katalog, mandantenbezogene Bestände und Importzeitpunkte getrennt. Die Importdateien bleiben außerhalb von Git und Webverzeichnis. Für künftige GET-Quellen sind noch URL, Authentifizierung, Download in temporäre Dateien und der Zeitplan pro Server festzulegen. Für interne Tests liegen die Oktober-2026-Dateien inzwischen in den privaten Importordnern beider Remote-Server (`server/var/imports` auf Floatbox und `web/aesculapp-api/var/imports` auf World4You), mit SHA-256-Abgleich und Dateimodus 0600. Sie werden nicht in Git oder einen öffentlichen Webroot kopiert. Der ApoScout-Bestandsstand stammt weiterhin vom 21.10.2026 und ist keine aktuelle Warenwirtschaftsauskunft.

Die Kunden-API empfängt den Suchtext im POST-Body, damit Medikamentennamen nicht in URL- und Zugriffslogs landen, und liefert zu höchstens 20 Namenstreffern nur PZN, Bezeichnung, Packung und Status. Bei positivem freiem Bestand ist er grün (`available`), sonst nach vorläufigem Liefercode gelb (`orderable`) oder rot (`unavailable`). Liegt der letzte abgeschlossene Bestandsstand mehr als 45 Minuten zurück oder fehlt einer der Importe, ist der Status grau (`unknown`) und behauptet keine aktuelle Verfügbarkeit. Der vorhandene lokale ApoScout-Log vom Oktober 2026 ist daher im November bewusst **veraltet**. Preise und genaue Mengen liefert ausschließlich die Admin-Debug-API an Mandantenadministratoren; sie erscheinen nicht in der Kunden-API. Vor Veröffentlichung müssen Lizenz und zulässige öffentliche Nutzung der Lieferantendaten geklärt werden.

Persönliche Medikamenteneinträge bleiben optional freitextbasiert. Bei einer Katalogauswahl wird die PZN ebenso wie Name und Einnahmeschema verschlüsselt am persönlichen Eintrag gespeichert; der eigene Anzeigename kann abweichen. Die API löst nur für berechtigte Besitzer oder freigegebene Familienmitglieder den aktuellen Katalogstatus auf. Ein später nicht mehr im Katalog vorhandener Artikel löscht den persönlichen Eintrag nicht.

**TODO vor Veröffentlichung:** Die dritte Zahl des ApoScout-Tripels `PZN;Zahl;Zahl` ist noch nicht dokumentiert. Sie wird vorläufig als Reservierung und die zweite Zahl als Bestand interpretiert. Die Bedeutung muss mit dem Apothekenanbieter bestätigt werden; anschließend Bestandsformel und Statusprüfung gegebenenfalls korrigieren.

Für die geplante Verfügbarkeitsanzeige gilt vorläufig: Ein leerer Liefercode an Position 106 der APGDA-Datei wird als „lieferbar“ behandelt; `0` bedeutet laut Handbuch „nicht lieferbar“. Vorhandener freier Apothekenbestand hat bei der Kundenanzeige Vorrang vor dem Liefercode. Diese Annahme ist noch keine bestätigte Definition des leeren Codes.

**TODO vor Veröffentlichung:** Die Bedeutung des leeren Liefercodes anhand der offiziellen Codeliste `ZUSKENNZ` oder einer verbindlichen Auskunft des Datenanbieters bestätigen. Falls sie abweicht, Statuslogik und Anzeigetexte vor dem Release korrigieren.

### Familienzugang für Medikamentenpläne

Eine Familienverbindung ist mandantenbezogen und verbindet zwei bestehende Kundenkonten nach einer per E-Mail zugestellten, sieben Tage gültigen Einladung. Der Einladungs-Token wird ausschließlich gehasht gespeichert und kann nur von dem eingeladenen, angemeldeten Kundenkonto angenommen werden. Eine Verbindung erzeugt ausdrücklich keine automatische Datenfreigabe. Jede Seite erteilt ihre Freigaben unabhängig für den jeweils anderen Nutzer. Im ersten Umfang existieren pro Richtung die Berechtigungen `Medikamentenplan ansehen` und `Medikamentenplan verwalten`; Verwalten setzt Ansehen voraus. Die API prüft diese Freigaben bei jedem Lesen, Bildabruf, Bearbeiten und Löschen anhand des tatsächlichen Medikamentenbesitzers. Bekannte IDs eines anderen Kunden oder Mandanten reichen nicht aus und liefern keine Daten. Weitere Familienfunktionen (Punkte, Chat oder andere Gesundheitsdaten) werden nicht vorsorglich aus der Verbindung abgeleitet.

Eine gemeinsame Punkteteilung ist eine davon unabhängige, beidseitig bestätigte Funktion. Sie bildet keinen separaten, übertragbaren Guthabentopf: Der verfügbare Betrag ist stets die Summe der persönlichen, unveränderlichen Konten aller über bestätigte Punkteteilungen verbundenen Familienmitglieder. Eine Einlösung sperrt diese Gruppe für die Mitarbeiteransicht während der eingestellten Vorzeigezeit und erzeugt pro betroffenem persönlichen Konto eine eigene, proportionale Minusbuchung. Es wird ausschließlich mit ganzen Punkten gerechnet: Zunächst werden Teilbeträge abgerundet, verbleibende Rundungspunkte werden zuerst dem Konto mit dem größten aktuellen Guthaben belastet. So entsprechen die Teilbuchungen stets exakt dem Preis der Prämie. Beim Trennen der Verbindung ist keine Rückverteilung nötig, da nie Guthaben übertragen wurde; nur künftige Einlösungen verwenden wieder die dann getrennten Konten. Der Mandant besitzt dafür eine geschützte Admin-Einstellung „Punkteteilung für Familien erlauben“, standardmäßig deaktiviert. Sobald für den Mandanten erstmals eine gemeinsame Einlösung erfolgt, ist diese Einstellung serverseitig dauerhaft gesperrt und kann nicht mehr deaktiviert werden. Dies verhindert, dass bestehende gemeinsame Abläufe durch eine Konfigurationsänderung unbrauchbar werden. Die Freigabe von Medikamenten und die Punktepool-Zustimmung bleiben immer voneinander getrennt. Familien-Einladungen benachrichtigen beide Seiten per E-Mail: den Empfänger bei Erstellung und den Einladenden nach Annahme. Punkteteilungs-Anfrage und -Annahme verwenden dieselbe Regel.

### Chat und private Anhänge (Testphase)

Kunden verwenden eine eigene Chatseite, Mitarbeiter eine Gesprächsübersicht mit Antworten und Abschließen. Pro Kunde und Mandant gibt es zunächst ein offenes Gespräch; Erstellen und Senden werden durch Datenbanksperren serialisiert. Abgeschlossene Gespräche bleiben lesbar. Mitarbeitende dürfen einen Kunden über einen Termin zuerst anschreiben, auch wenn der Kunde den Chat-Datenschutzhinweisen noch nicht zugestimmt hat. Solche Gespräche haben bis zur ersten Kundenantwort keinen Zustimmungszeitpunkt und keine Zustimmungsfassung. Vor dem eigenen Senden muss der Kunde die aktuelle versionierte Zustimmung bestätigen; dies wird serverseitig geprüft und mit Zeitpunkt gespeichert. Eine bereits gültige Zustimmung desselben Kunden und Mandanten darf für ein neues Gespräch übernommen werden. Der aktuelle Datenschutztext ist ausdrücklich ein Testphasenentwurf; echte Gesundheitsdaten dürfen vor Klärung von Rechtsgrundlage, Aufbewahrung, Widerruf und Löschverfahren nicht verwendet werden.

Nachrichtentexte und Bildanhänge werden mit libsodium XChaCha20-Poly1305 authentifiziert verschlüsselt in separaten Chattabellen gespeichert. Die Metadaten (Teilnehmer, Status, Zeitpunkte) bleiben für die Verwaltung unverschlüsselt. Dies ist keine Ende-zu-Ende-Verschlüsselung. Bilder gelangen nicht in die öffentliche Mediathek; der Abruf erfolgt authentifiziert mit erneuter Mandanten- und Teilnehmerprüfung und `Cache-Control: private, no-store`. JPEG/PNG/WebP sind auf 5 MB und 16 Megapixel begrenzt und werden ohne Originaldatei als JPEG mit maximal 2.000 px Kantenlänge neu kodiert; diese bewusste Ausnahme zu öffentlichen Inhaltsbildern dient der Lesbarkeit von Dokumenten. Die Lesbarkeit ist in Tests zu prüfen.

Der separate Schlüssel wird einmalig mit `php bin/console app:private-data:initialize-key` angelegt, lokal standardmäßig unter `server/var/private/private-data.key`. Alternativ konfiguriert `PRIVATE_DATA_KEY_FILE` einen externen Pfad, auf dem Demo-Server vorzugsweise außerhalb des Deployments (etwa `/etc/aesculapp/private-data.key`). Niemals einen verlorenen Schlüssel neu erzeugen, wenn verschlüsselte Nachrichten oder Medikamentendaten existieren: Ohne den ursprünglichen Schlüssel sind diese nicht wiederherstellbar. Schlüssel getrennt und sicher sichern, nicht in Git oder Deployment-Artefakte aufnehmen. Die Datei ist ausschließlich für den PHP-Benutzer und einen nötigen Hintergrundprozess lesbar (typisch 0640); der Ordner ist nicht öffentlich zugänglich (typisch 0750). Andere Anwendungen und Dienste werden nicht neu gestartet. Bei bestehenden Installationen muss für die Umbenennung die vorhandene Schlüsseldatei unverändert nach `private-data.key` verschoben werden. `CHAT_KEY_FILE` und der alte Standardpfad werden nur vorübergehend als Rückwärtskompatibilität gelesen. Neue Installationen benötigen diesen Einrichtungsschritt vor Chat- oder Medikamentennutzung.

Offene angezeigte Gespräche werden alle fünf Sekunden aktualisiert, ohne überlappende Requests; bei geschlossener Unterhaltung, unsichtbarer Seite und während des Sendens pausieren die Abfragen. Gesprächslisten sind paginiert und werden beim Öffnen aktualisiert. Beim Senden werden bestätigte Nachrichten ohne seitenweiten Loader in den bestehenden Verlauf übernommen; anschließend scrollt die Ansicht zur neuesten Nachricht. Bilder werden getrennt geladen und ihre temporären Browser-URLs beim Verlassen freigegeben. Schlüsselrotation, endgültige Löschfristen, Ungelesen-Status und produktive Datenschutzfreigabe sind noch offen.

Ein Kunde kann pro Gespräch höchstens zehn Nachrichten einschließlich reiner Bildnachrichten hintereinander senden. Die elfte Nachricht wird serverseitig mit `429` abgewiesen, bis ein Mitarbeiter in demselben Gespräch antwortet. Die Prüfung erfolgt innerhalb der bestehenden Chat-Sperre, damit mehrere Geräte die Grenze nicht umgehen. Erneute Zustellversuche mit derselben Request-ID bleiben idempotent. Die Kundenoberfläche zeigt die Wartebedingung an und deaktiviert das Eingabefeld, bis die Mitarbeiterantwort eingetroffen ist.

### Web-Push und ungelesene Kundenantworten

Kundenbadges zählen ausschließlich noch nicht bestätigte Mitarbeiterantworten. Ein lesender GET verändert den Lesestatus nicht; die sichtbare Chatseite bestätigt explizit die zuletzt angezeigte Nachrichten-ID. Die API prüft dabei Teilnehmer und Mandant und markiert keine später hinzugekommenen Antworten. Historische Nachrichten werden bei Einführung des Lesestatus als gelesen übernommen.

Im Adminbereich zählt die Badge ausschließlich noch nicht bestätigte Kundennachrichten aus offenen Gesprächen. Der Lesestatus gilt in der Testphase für das gesamte Apothekenteam: Öffnet ein Mitarbeiter ein Gespräch, werden dessen bis dahin sichtbare Kundennachrichten für die Team-Badge als gelesen markiert. Beide Badges werden zentral in ihren App-Shells sofort sowie alle fünf Sekunden aktualisiert, aber nicht während die jeweilige Seite im Hintergrund liegt.

### Kunden-Benachrichtigungseinstellungen

Benachrichtigungseinstellungen werden mandantenbezogen auf der Kunden-Mandantenbeziehung gespeichert, nicht global am Benutzerkonto. Damit kann ein späterer Mehrmandantenkunde für jede Apotheke getrennt entscheiden. Die Kundenprofilseite verwaltet Newsletter per E-Mail sowie die Push-Kategorien Chatantworten, neue Prämien, neue News, Medikamentenerinnerungen, Termine und Familienzugang. Werbliche Kategorien, insbesondere neue News und Prämien, sind standardmäßig deaktiviert. Die kontobezogenen Kategorien „Termine“ und „Familienzugang“ sind nach der Registrierung standardmäßig aktiviert und jederzeit abschaltbar. Eine aktivierte Push-Kategorie setzt zusätzlich eine Browser- beziehungsweise Betriebssystemfreigabe und ein angemeldetes Gerät voraus. Die Chat-Push-Zustellung prüft die gespeicherte Chat-Option unmittelbar vor dem Versand. Prämien- und Medikamenten-Push verwenden die bereits gespeicherten Optionen erst, wenn ihre Veröffentlichungs- beziehungsweise Hintergrundprozesse implementiert sind.

Für Apotheken-News sind die zuvor nur gespeicherten Push-Optionen nun wirksam: Kategorien werden je Mandant in der Admin-News-Übersicht gepflegt, Beiträgen zugeordnet und im Kundenprofil als Interessen gewählt. Eine News-Push-Mitteilung erfordert gleichzeitig die News-Push-Option, eine gemeinsame Kategorie und ein registriertes Gerät. Ohne gewählte Kategorie erfolgt kein News-Push. Die selbst gewählte Anrede `Frau`, `Herr` oder `Divers` ist ein freiwilliges Profilmerkmal, keine Feststellung des Geschlechts. Nur der News-Push kann nach ausgewählten Anreden gefiltert werden; der Beitrag selbst bleibt für alle Kunden sichtbar. Ohne Anrede-Zielgruppe im Beitrag kommen alle Anreden einschließlich fehlender Angaben infrage. Zusätzlich sind ein optionales Mindest- und Höchstalter (jeweils einschließlich der Grenze, 0 bis 120 Jahre) für den News-Push auswählbar. Das Alter wird beim Einreihen der Mitteilung in vollendeten Jahren nach Kalenderdatum in `Europe/Vienna` aus dem Geburtsdatum berechnet; ohne gesetzte Altersgrenze bleibt die bisherige Empfängerauswahl einschließlich Kunden ohne Geburtsdatum erhalten. Sobald mindestens eine Altersgrenze gesetzt ist, werden fehlende Geburtsdaten standardmäßig ausgeschlossen und nur über die explizite Option „User ohne Geburtsdatum einschließen“ zugelassen. Die Interessen liegen mandantenbezogen in der Kundenbeziehung, Anrede und Geburtsdatum global im Benutzerprofil.

Die bloße Auswahl von Nachrichtenkategorien oder die technische Gerätefreigabe stellt keine News-Push-Einwilligung dar. Beim ersten Login und im Profil erläutert derselbe, von der API gelieferte Text die gesonderte News-Push-Aktivierung. Jede tatsächliche Änderung dieses Schalters erzeugt serverseitig zusammen mit der Profiländerung ein mandantengebundenes Ereignis mit Zustimmung oder Widerruf, Zeitpunkt, Textversion, vollständigem Text und Herkunft (`setup` oder `profile`). Unverändertes Speichern erzeugt kein neues Ereignis. Beim Löschen des Kundenzugangs werden die Ereignisse über die Kundenmitgliedschaft mitgelöscht. Vor Einführung des Ereignisprotokolls aktivierte Schalter erhalten ausdrücklich keinen rückwirkend erfundenen Zustimmungsnachweis; sie müssen vor produktiver Nutzung rechtlich bewertet und gegebenenfalls erneut bestätigt werden.

Die periodische Ausführung von `app:push:send` nimmt sichtbare, bereits datierte News einmalig in eine mandantenbezogene Empfänger-Warteschlange auf. Die Auswahl berücksichtigt die Interessen und Anrede zum Zeitpunkt der Veröffentlichung; Änderungen am Beitrag lösen keinen erneuten Versand aus. Einzelne fehlgeschlagene Zustellungen werden erneut versucht, eine garantierte oder Exactly-once-Zustellung gibt es nicht. Die Push-Nachricht enthält nur einen allgemeinen Hinweis und einen internen Link zum Beitrag, nicht dessen Titel oder Inhalt. Der bestehende VPS-Scheduler führt denselben Befehl auf Demo- und Apothekenserver aus; ohne diesen Cron-Lauf werden geplante News nicht zugestellt.

Newsletter-Versand und sein rechtssicherer Double-Opt-In werden separat ergänzt. Die aktuelle Einstellung ist daher noch keine Versandfreigabe für Kampagnen.

Solange keine Push-Kategorie ausgewählt ist, zeigt das Kunden-Dashboard einen Hinweis auf die frei wählbaren Benachrichtigungseinstellungen. Der Kunde kann ihn schließen; diese lokale Ausblendung gilt pro Konto und Gerät für 30 Tage. Das Schließen verändert keine gespeicherten Benachrichtigungseinstellungen und ist keine Einwilligung.

Die PWA nutzt Web-Push (`minishlink/web-push` mit Guzzle als HTTP-Client); die Android-App ergänzt dies durch native FCM-Zustellung. Ein ausschließlich für Web-Push zuständiger Service Worker speichert keine API-Antworten oder privaten Inhalte offline. Er wird beim Start der angemeldeten Browser-App registriert, auch wenn der jeweilige Browser noch keine Web-Push-Funktion anbietet. Die Registrierung fordert weder Berechtigung noch erzeugt sie ein Push-Abonnement. Nach dem ersten Login zeigt die Kunden-App einmalig einen eigenen Hinweis; erst ein Klick auf dessen Aktion „Aktivieren“ löst den Berechtigungsdialog aus. Das aktiviert ausschließlich Push auf diesem Gerät; welche Kategorien tatsächlich zugestellt werden, legt der Kunde separat im Profil für den aktuellen Mandanten fest. Web-Push erfordert HTTPS beziehungsweise localhost und Browserunterstützung; iOS/iPadOS benötigt hierfür eine installierte Home-Screen-Web-App. Gerätefreigabe und Zustellung können durch das Betriebssystem eingeschränkt sein.

Push enthält nur allgemeine Hinweise wie „Sie haben eine neue Antwort von Ihrer Apotheke“ oder „Sie haben eine neue Einladung zum Familienzugang“, niemals Betreff, Namen, Nachrichtentext oder Gesundheitsdaten. Familien-Einladungen, ihre Annahmen sowie Anfragen und Annahmen zur Punkteteilung führen beim Antippen zu `/familie` und prüfen vor dem Versand die standardmäßig aktivierte, aber abschaltbare Familienzugangs-Kategorie. Geräteabonnements sind mandanten- und nutzergebunden, ihre Endpoints und Schlüssel werden verschlüsselt gespeichert. Maximal fünf Geräte pro Kunde/Mandant sind erlaubt; ausgehende URLs werden auf bekannte Browser-Push-Anbieter beschränkt, Weiterleitungen deaktiviert. Explizites Abmelden deaktiviert das Browserabonnement. Abgelaufene Abonnements werden beim Versand entfernt.

Ein separater VAPID-Schlüssel wird einmalig mit `php bin/console app:push:initialize-key` erzeugt, standardmäßig unter `server/var/private/web-push.json` (alternativ `WEB_PUSH_KEY_FILE`). Nicht versionieren, nicht rotieren ohne erneute Browseranmeldung, separat sichern und dem PHP-Benutzer lesbar machen. Bei lokalem Windows-PHP kann `OPENSSL_CONF` für die Schlüsselerzeugung erforderlich sein. Der öffentliche Schlüssel wird über die geschützte API ausgeliefert; der private bleibt auf dem Server. `WEB_PUSH_VAPID_SUBJECT` ist eine öffentlich erreichbare HTTPS-Kontaktseite oder eine `mailto:`-Adresse und darf nie die lokale `http://localhost`-App-URL übernehmen. GMP oder BCMath beschleunigen die VAPID-Berechnungen, sind aber nicht zwingend: Der Web-Push-Service übergibt seinen Logger an die Bibliothek, sodass deren Hinweis zu den optionalen Erweiterungen nicht als Symfony-Ausnahme den funktionalen Fallback beendet. Die Kundenprofilseite bietet nach erfolgreicher Geräte-Registrierung einen technischen Push-Test. Er sendet ausschließlich an die beim eigenen Konto und aktuellen Mandanten hinterlegten Abonnements, um weder andere Kunden noch fachliche Push-Kategorien für Konfigurationsprüfungen zu verwenden. Eine erfolgreiche Serverantwort bestätigt nur die Annahme durch den Push-Anbieter; Betriebssystem, Browser und Netzverbindung können die sichtbare Zustellung weiterhin beeinflussen.

Mitarbeiterantworten speichern eine ausstehende Push-Zustellung zusammen mit der Nachricht. Der erste Versand erfolgt nach der HTTP-Antwort über `kernel.terminate`, ohne die Chattransaktion bei Push-Fehlern zurückzurollen. Für erneute Zustellversuche existiert `php bin/console app:push:send`; dessen wiederkehrende Ausführung muss auf dem Zielserver noch eingerichtet werden. Es gibt keine garantierte Zustellung oder Exactly-once-Zusage; Benachrichtigungen desselben Browsers werden über einen gemeinsamen Tag zusammengefasst. Logs enthalten nur interne IDs und Fehlerklassen. Menü und Gesprächsliste funktionieren auch ohne Push-Freigabe.

Für die native Kunden-App wird das offizielle Capacitor-Push-Plugin verwendet. Android erhält FCM-Token, iOS später APNs-Token; die Android-Implementierung ergänzt das bestehende Web-Push. Das Token wird nach ausdrücklicher Gerätefreigabe pro Kunde und Mandant verschlüsselt gespeichert und bei der Abmeldung entfernt. Alle fachlichen Kategorie-Einwilligungen einschließlich der separaten News-Push-Einwilligung bleiben maßgeblich. An FCM gehen nur ein neutraler Titel und Hinweis sowie die Dashboard-Route; konkrete Termin-, Chat- und andere Inhaltsdaten werden nicht an den externen Push-Dienst übermittelt. Ohne passende Firebase-Konfiguration und Server-Zugangsdaten gibt es keine native Registrierung oder Zustellung. `google-services.json` und private Server-Zugangsdaten sind installationsspezifisch und werden nicht versioniert. Details stehen in `docs/NATIVE_PUSH_ANDROID.md`. Das Adminportal bleibt eine reine PWA und erhält keine native Push-Integration.

### Gutschein-Editor und Rich Text

Gutscheine sind unabhängig von Punkte-Prämien und verbrauchen keine Punkte. Ein angemeldeter Kunde kann mehrere unterschiedliche, aktuell sichtbare und verfügbare Gutscheine in einem Warenkorb zusammenstellen und atomar einlösen. Die API sperrt den Kunden innerhalb der Transaktion, prüft die Mandantenzugehörigkeit und verhindert parallele, wiederholte oder teilweise Einlösungen. Jede Auswahl erzeugt einen gemeinsamen Vorzeigevorgang mit der eingestellten Dauer für die Apotheke und eine eigene Kundenansicht. Nach Ablauf bleiben alle Gutscheine dieses Vorgangs verbraucht; während des Fensters kann ein Mitarbeiter den gesamten Vorgang abbrechen und damit alle enthaltenen Gutscheine wieder freigeben. Pro Kunde kann nur ein Gutschein-Vorzeigefenster gleichzeitig aktiv sein. Die Kundenliste zeigt eingelöste, weiterhin sichtbare Gutscheine auch nach Ende des Verfügbarkeitszeitraums ausgegraut und ohne Einlöseaktion. Ausgeblendete Gutscheine bleiben verborgen.

Die Admin-Prämienverwaltung trennt die Liste unter `/praemien` von `/praemien/neu` und `/praemien/:id`. Inhalte und Gutscheine nutzen dieselbe `RichTextEditorComponent` mit Tiptap und Medienauswahl einschließlich Upload. Die bestehende Textspalte `Reward.description` speichert bereinigtes HTML; alte Textbeschreibungen bleiben lesbar. Beide API-Schreibwege verwenden `RichTextSanitizer` mit einer Positivliste für Elemente, Attribute und URL-Protokolle. Angular rendert mit normalem `innerHTML` und ohne Umgehung seiner Sanitization. Galeriebilder werden mandantenbezogen geprüft und bei Löschung eines Gutscheins nicht automatisch entfernt. Die Medien-Löschprüfung berücksichtigt auch Gutscheinbeschreibungen und verlinkt die konkrete Bearbeitungsroute.

### Kontaktseite der Apotheke

Kontaktinformationen gehören zum Mandanten: Adresse, Telefon, E-Mail, Öffnungszeiten, Kartenkoordinaten, Zoomstufe, optionaler Google-Maps-Link und bereinigter Rich Text werden über den Einstellungsbereich gepflegt und von der Kunden-App über eine eigene, lesende Kontakt-API abgerufen. Die Kundenansicht verwendet Leaflet mit OpenStreetMap-Kacheln und lädt die Karte nur, wenn vollständige Koordinaten hinterlegt sind. Ein gespeicherter HTTPS-Google-Maps-Link erscheint als externer Kartenlink. Zusätzlicher Text verwendet denselben `RichTextSanitizer` wie Inhalte und Gutscheine; damit bleiben Medien und Links konsistent abgesichert.

Ein mandantenbezogener App-Start-Hinweis wird über die Einstellungen mit Aktivierung, Titel und bereinigtem Rich Text gepflegt und im Branding-Abruf bereitgestellt. Er öffnet sich nach dem Login über dem App-Inhalt. Normales Schließen ist nur für den laufenden App-Start gültig; „Nicht mehr anzeigen“ speichert pro Kunde, Mandant und Gerät eine lokale Ausblendung für 30 Tage. Eine inhaltliche Änderung des Hinweises hebt diese lokale Ausblendung auf.

Der mandantenbezogene Geburtstagsgruß ist davon unabhängig. Aktivierung, Titel, Klartext, optionales Bild und der Punktebonus werden im gemeinsamen Geburtstagsbereich der Einstellungen gepflegt und über den öffentlichen Branding-Abruf ausgeliefert. Das Dashboard zeigt den Banner ausschließlich am Monat und Tag des im Kundenprofil gespeicherten Geburtstags. Der separate Befehl `app:award-birthday-bonuses` bucht den konfigurierten Punktebonus je Punktekonto höchstens einmal je Kalenderjahr und muss produktiv täglich geplant ausgeführt werden. Wurde er für den aktuellen Tag tatsächlich gebucht, zeigt der Banner die gutgeschriebene Punktzahl; ein konfigurierter, aber noch nicht gebuchter Wert wird nie als Geschenk dargestellt.

Reservierte Termine werden am Vortag vom täglich geplanten Befehl `app:appointments:send-reminders` erinnert. Jede E-Mail- und Push-Erinnerung wird getrennt am Termin als verarbeitet gespeichert, damit auch bei wiederholter Ausführung keine Doppelzustellung entsteht. Die E-Mail ist eine transaktionale Terminbenachrichtigung und wird unabhängig vom Newsletter versendet. Push bleibt vom Kunden im Profil steuerbar, benötigt eine registrierte Browser-/Gerätefreigabe und enthält nur Uhrzeit sowie den allgemeinen Hinweis auf einen Termin in der Apotheke. Nach erfolgreicher Terminbuchung führt die Kunden-App direkt zur Übersicht „Meine Termine“. Dort werden nur noch nicht beendete Termine angezeigt; vergangene Termine bleiben für die Verwaltung erhalten, erscheinen aber nicht mehr in der Kundenliste.

Bei Selbstbuchungen durch Kunden müssen zwischen den Startzeiten zweier Termine derselben Terminart mindestens sieben Tage liegen. Die Prüfung berücksichtigt sowohl reservierte als auch auf Mitarbeiterbestätigung wartende Termine des Kunden im aktuellen Mandanten, unabhängig davon, wer sie angelegt hat. Stornierte Termine zählen nicht. Andere Terminarten bleiben buchbar; ein Termin genau sieben Tage später ist erlaubt. Unzulässige Uhrzeiten werden aus der Kundenauswahl gefiltert und beim endgültigen Buchen unter Sperre der Kundenmitgliedschaft nochmals geprüft, auch wenn mehrere Geräte parallel buchen. Mitarbeitende können im Adminbereich weiterhin bewusst manuell buchen.

Das Adminportal aktualisiert die geöffnete Terminliste alle fünf Sekunden, lädt dabei aber nur Buchungen statt aller Stammdaten neu. Im Menü wird die Zahl neuer, noch nicht angesehener reservierter Termine angezeigt. Der Lesestand ist pro Mitarbeiter und Mandant in der `TenantMembership` als höchste angesehene Termin-ID gespeichert; der erstmalige Abruf setzt einen Ausgangsstand für bereits vorhandene Termine. Beim erfolgreichen Anzeigen der Terminliste bestätigt die Admin-App nur die IDs, die in dieser Antwort enthalten waren, damit zwischenzeitlich neu gebuchte Termine nicht versehentlich als angesehen gelten. Hintergrund-Tabs pausieren das Polling.

Die Admin-Terminübersicht zeigt Buchungen in einer Wochen- oder Tagesansicht mit Stundenraster. Zeit und Kundenname stehen direkt im farbigen Terminblock; Terminart, betreuende Person, Status und Anmerkung erscheinen erst im Detaildialog. Überlappende Termine werden innerhalb desselben Tages nebeneinander angeordnet, unmittelbar aufeinanderfolgende Blöcke nutzen wieder die volle Breite. Ein Klick auf eine freie, zukünftige Kalenderfläche öffnet die manuelle Terminmaske mit Datum und Beginn im Halbstundenraster vorausgefüllt; vergangene Zeitfelder sind deaktiviert. Der separate „Termin anlegen“-Button bleibt als Tastatur-Alternative. Die Kalenderzeit wird stets in `Europe/Vienna` berechnet. Auf schmalen Bildschirmen beginnt die Ansicht als Tageskalender; die manuell wählbare Wochenansicht bleibt horizontal scrollbar. Das bestehende Polling aktualisiert die sichtbaren Blöcke ohne die Kalendernavigation zurückzusetzen.

Mitarbeitende können Termine auch manuell anlegen. Die Eingabemaske erlaubt entweder die Suche und Auswahl eines Kundenkontos des aktuellen Mandanten oder einen freien Gastnamen ohne App-Konto. Nur verknüpfte Kunden sehen den Termin in „Meine Termine“ und erhalten automatische Termin-Erinnerungen; für Gäste gibt es mangels Kontaktkonto weder App-Anzeige noch E-Mail-/Push-Versand. Nach einer erfolgreich gespeicherten manuellen Buchung für einen Appkunden wird eine transaktionale E-Mail mit Terminangaben und App-Link versendet; eine Push-Nachricht wird nach der HTTP-Antwort angestoßen und nur bei aktivierter Termin-Push-Kategorie und registriertem Gerät zugestellt. Gasttermine, fehlgeschlagene Buchungen und Konflikte lösen keine Buchungsbenachrichtigung aus. Ein Versandfehler macht den bereits gespeicherten Termin nicht rückgängig. Manuelle Termine dürfen außerhalb der online angebotenen Verfügbarkeiten liegen, aber nur in der Zukunft. Die API sperrt die gewählte Person beim Anlegen und verhindert auch bei gleichzeitigen Anfragen eine Überschneidung mit bestehenden reservierten Terminen einschließlich Pufferzeiten. Jeder manuelle Termin gehört weiter eindeutig zum aktuellen Mandanten.

Eine durchführende Person (`AppointmentResource`) kann optional einem tatsächlichen Mitarbeiter- oder Adminkonto desselben Mandanten zugeordnet werden; reine Namenseinträge ohne Benutzerkonto bleiben möglich. Die Zuordnung wird serverseitig gegen die aktuelle Mandantenrolle geprüft. Nach erfolgreicher neuer Kunden- oder Adminbuchung erhält ein zugeordnetes Mitarbeiterkonto eine transaktionale E-Mail mit den Termindaten und einem Link zur Admin-Terminseite. Ein Mailfehler rollt die Buchung nicht zurück; reine Namenseinträge erhalten keine Mitarbeiter-E-Mail. Ein Termin eines Appkunden kann außerdem mit einem Chatgespräch genau dieses Kunden und Mandanten verknüpft werden. Der Adminbereich öffnet das zugehörige Gespräch direkt aus dem Termindetail und bietet beim Verknüpfen vorhandene Gespräche an. Mitarbeitende können dabei unabhängig von einer bisherigen Kundenzustimmung ein neues Gespräch eröffnen und den Kunden anschreiben; die Kunden-App holt die Zustimmung vor der ersten Kundenantwort ein. Gasttermine haben keinen App-Chat.

Sperrtage und Sperrzeiten werden im Admin-Kalender als graue, beschriftete Flächen über den betroffenen Stunden angezeigt. Ganztägige Sperren reichen über die gesamte sichtbare Tageshöhe; bei Sperren für einzelne Terminarten ist die Terminart ausdrücklich angegeben. Globale Sperren deaktivieren die betroffenen Anlege-Zeitfelder, auch beim Klick in das Kalenderraster. Vergangene Tage sind ebenfalls ausgegraut und nicht per Rasterklick buchbar. Im manuellen Formular wird die gesamte Termindauer gegen die Sperren der gewählten Terminart geprüft und die Anlegeaktion bei einem Treffer deaktiviert; eine nur für eine Terminart geltende Sperre lässt andere Terminarten weiterhin zu. Die manuelle Admin-API prüft dieselben Regeln verbindlich. Durchführende Personen haben eine eigene, im Personen-Editor änderbare Farbe; ältere Datensätze erhalten bis zur ersten individuellen Wahl eine stabile Standardfarbe. Diese Farbe kennzeichnet ihre Terminblöcke und erscheint als Quadrat in der Personenübersicht.

Nur eine durch den Kunden ausgelöste Terminabsage erzeugt einen Kundenstorno-Hinweis im Adminbereich. Eine wiederholte Absage desselben Termins erzeugt keinen zweiten Hinweis; ein Admin-Abbruch erzeugt keinen. Die Terminseite fragt neue Hinweise beim Öffnen und mit dem vorhandenen Fünf-Sekunden-Polling ab und zeigt sie über dem Kalender. Mitarbeitende schließen die Hinweise für sich selbst; der bestätigte Lesestand wird pro TenantMembership gespeichert, sodass andere Mitarbeitende ihre eigenen Hinweise behalten und geschlossene Hinweise nach einem Neuladen nicht wieder erscheinen.

### Mitarbeiterrechte und Terminbestätigung

Mitarbeiterrechte sind mandantenbezogen und werden pro Adminbereich auf der `TenantMembership` gespeichert. Administratoren behalten Vollzugriff. Bei neuen Mitarbeiter-Einladungen und direkt angelegten Konten sind standardmäßig alle Bereiche außer Einstellungen, Benutzer und Statistik ausgewählt; die Auswahl kann vor dem Anlegen geändert werden. Eine Einladung kann ein bestehendes Kundenkonto um einen Mitarbeiterzugang erweitern. Die direkte Anlage erstellt nur ein neues Konto mit vom Admin vergebenem Anfangspasswort; bestehende E-Mail-Adressen werden nicht übernommen oder mit einem neuen Passwort überschrieben. Das Anfangspasswort muss sicher übermittelt werden. Bestehende Mitarbeiterkonten ohne explizite Rechteauswahl behalten aus Kompatibilitätsgründen zunächst ihren bisherigen Vollzugriff. Die API prüft Rechte bei jedem geschützten Adminaufruf serverseitig; ausgeblendete Menüpunkte und Routenschutz dienen nur der Bedienbarkeit. „Meine Termine“ ist für Mitarbeiter mit zugeteilten Terminen unabhängig vom allgemeinen Recht zur Terminverwaltung erreichbar. Bestehende Rechte können nur Administratoren ändern; ein Mitarbeiter darf bei einer Einladung oder direkten Anlage keine Rechte vergeben, die er selbst nicht besitzt.

Nur Administratoren dürfen in der Benutzerverwaltung das Passwort eines Mitarbeiter- oder Administratorkontos desselben Mandanten direkt ändern. Andere Mitarbeitende nutzen weiterhin ausschließlich „Passwort vergessen“. Die Änderung betrifft das globale Benutzerkonto und damit gegebenenfalls weitere Zugänge desselben Benutzers. Bestehende Passwort-Reset-Links und Refresh-Sitzungen werden widerrufen; bereits ausgestellte Access Tokens bleiben bis zu ihrem Ablauf (höchstens 15 Minuten) gültig. Ändert ein Administrator sein eigenes Passwort, meldet ihn die Admin-App unmittelbar ab.

Die mandantenbezogene Option „Termine durch Mitarbeiter bestätigen lassen“ ist standardmäßig aus. Ist sie aktiv und die durchführende Person einem Mitarbeiterkonto zugeordnet, erzeugt eine Kunden- oder manuelle Buchung zunächst einen slotbelegenden Termin mit Status `pending_staff_confirmation`. Der Kunde sieht den Wartezustand und erhält die E-Mail „Ihr Termin wartet auf Bestätigung“. Die zugeordnete Person wird per E-Mail auf „Meine Termine“ verwiesen und kann den Termin dort bestätigen. Erst dann wechselt er zu `reserved`; der Kunde erhält „Ihr Termin wurde bestätigt“ und erst dann greifen Buchungs-Push und Erinnerung. Die Zuordnung zum bestätigenden Konto wird bei der Buchung am Termin festgehalten, damit eine spätere Änderung der Person nicht den Empfänger austauscht. Ausstehende Kundenanfragen können bis zum Terminbeginn zurückgezogen werden; nach Bestätigung gilt die eingestellte Stornofrist. Ein reiner Namenseintrag ohne Mitarbeiterkonto kann nicht bestätigen und wird deshalb unmittelbar reserviert. Bereits reservierte Termine werden durch spätere Änderungen der Option nicht rückwirkend umgestellt.

Das Adminportal zeigt pro angemeldeter Person genau einen zusammengefassten Terminhinweis und aktualisiert ihn im sichtbaren Browser-Tab regelmäßig. Bei aktivierter Mitarbeiterbestätigung sieht ein Mitarbeiter die Anzahl seiner zukünftigen, noch offenen Bestätigungen mit Link zu „Meine Termine“; ein Mandantenadministrator sieht die offenen Bestätigungen des ganzen Mandanten mit Link zum Terminkalender. Der Hinweis verschwindet nach Bestätigung. Ein Mandantenadministrator kann einen solchen Termin im Termindetail stellvertretend bestätigen. Die API prüft dafür die Administratorrolle im aktuellen Mandanten; dieselbe transaktionale Statusänderung sendet die Kundenbestätigung und plant die Buchungs-Push-Nachricht genau einmal ein. Bei deaktivierter Mitarbeiterbestätigung zeigt derselbe Hinweis stattdessen neue reservierte Termine: einem Mitarbeiter nur seine Zuteilungen, einem Administrator die Termine des ganzen Mandanten. Der jeweilige Hinweis wird nach Öffnen von „Meine Termine“ beziehungsweise des Terminkalenders über den bestehenden benutzerbezogenen Lesestand zurückgesetzt; bereits vorhandene Termine werden beim ersten Abruf nicht rückwirkend als neu gezählt.

Die Terminmenü-Badge und Hinweise auf vom Kunden stornierte Termine sind für Mitarbeiter ebenfalls auf Termine begrenzt, denen ihr Mitarbeiterkonto beim Buchen zugewiesen wurde. Administratoren sehen diese Hinweise apothekenweit. Lesestände und das Schließen von Stornierungshinweisen gelten weiterhin pro angemeldeter Person.

Die ebenfalls mandantenbezogene Option „Kunden Mitarbeiternamen bei Terminen anzeigen“ ist standardmäßig aus. Nur bei aktivierter Option liefern Kundentermin-API und Termin-E-Mails den Namen der durchführenden Person aus. Adminansichten bleiben davon unberührt.

### Nachvollziehbarkeit von Adminänderungen

Änderungen durch angemeldete Backendbenutzer werden mandantenbezogen serverseitig in `admin_change_log` festgehalten. Ein Eintrag enthält die Benutzer-ID, den damaligen Anzeigenamen, Zeitpunkt, Aktion (Anlage, Bearbeitung oder Löschung), Entitätstyp und Datensatz-ID sowie den Admin-API-Pfad. Formulareingaben, Passwörter, Chattexte und andere Inhaltswerte werden im Audit-Log nicht dupliziert. Die Historie ist append-only; der Name bleibt auch nach späterer Umbenennung des Mitarbeiterkontos nachvollziehbar. Die Erfassung erfolgt bei Doctrine-Entitätsänderungen im Admin-Request während des Flushs. Direkte SQL-/DQL-Schreiboperationen oder Änderungen außerhalb des Admin-Request-Pfades erfordern eine explizite Audit-Erfassung, wenn sie als Backendaktion gelten sollen. Die Admin-API liefert nur den aktuellen Mandanten und prüft die Berechtigung für den betroffenen Bereich; Formulare zeigen die letzte Änderung und die zugehörige Historie. Administratoren können in den Einstellungen den bereichsübergreifenden Verlauf inklusive Löschungen seitenweise einsehen. Ältere, vor dieser Migration angelegte Änderungen sind nicht rekonstruierbar. Chatantworten zeigen zusätzlich direkt an der Nachricht den zugehörigen Backendabsender.

### Statistik und Ereignisse

Das Adminportal zeigt eine mandantenbezogene Statistik zu Kundenwachstum, Inhaltsbestand, Einlösungen, Inhaltsinteresse und App-Nutzung. Historische Registrierungen und Einlösungen werden aus ihren Fachdatensätzen berechnet. Neue Nutzungsdaten werden nur über den zentralen Kunden-Service `AnalyticsService` als schlanke Ereignisse gespeichert; Fachkomponenten senden keine technischen Tracking-Requests direkt.

Der Ereignisvertrag verwendet bewusst GA4-kompatible Namen und Datenfelder: `view_item`, `select_item`, `begin_checkout`, `redeem_item` und `user_engagement` sowie `item_id`, `item_name`, `item_category`, `quantity` und `engagement_time_msec`. Eine spätere GA4- oder Google-Tag-Manager-Anbindung wird ausschließlich im zentralen Dispatch-Punkt dieses Services ergänzt. Es werden keine E-Mail-Adressen, Namen, Chat- oder Gesundheitsdaten an ein externes Analysewerkzeug übergeben. Die serverseitige Auswertung bleibt mandantenbezogen und speichert für Inhaltsereignisse nur Typ und interne ID; Verweildauer wird in kurzen Vordergrund-Intervallen gemessen. Vor einer externen Analytics-Anbindung müssen Einwilligung, Datenschutzerklärung, Aufbewahrungsfrist und gegebenenfalls ein Consent-Management rechtlich geprüft und umgesetzt werden.

### Regressionstests

Die ausführbaren Symfony-Regressionstests liegen unter `server/tests/`. `php tests/receipt-integration.php` prüft den Loyalitäts-QR-Präfix, die Punkteberechnung aus dem punktefähigen Betrag, die unveränderliche Punktebuchung, den Dublettenschutz und den Debug-Modus für Wiederholungen. `php tests/chat-integration.php` prüft Zustimmung, Verschlüsselung, Zugriffsgrenzen, Idempotenz sowie Kunden- und Team-Badges für ungelesene Nachrichten. `php tests/authorization-integration.php` prüft nicht angemeldete Zugriffe, Fremdzugriff zwischen Kunden, Mandantentrennung, gefälschte Token-Rollen sowie die Grenzen echter Mitarbeiterrollen anhand bekannter IDs. `php tests/notification-templates.php` prüft Standardtexte, Inserttags, Pflichtangaben und Validierung. Die Tests laufen innerhalb einer äußeren, am Ende zurückgerollten Datenbanktransaktion und hinterlassen keine Daten. `php tests/web-push.php` verwendet nur einen Mock-Transport und sendet keine echte Benachrichtigung; unter Laragon kann dafür `OPENSSL_CONF` auf die lokale OpenSSL-Konfiguration gesetzt werden.
