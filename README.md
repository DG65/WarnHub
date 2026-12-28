# WarnHub

![Symcon](https://img.shields.io/badge/Symcon-PHPModul-blue)
![Modul Version](https://img.shields.io/badge/Modul-1.28.1-informational)
![Symcon Version](https://img.shields.io/badge/Symcon-9.0%2B-informational)
![License](https://img.shields.io/badge/License-PolyForm%20Noncommercial%201.0.0-orange)
[![PayPal](https://img.shields.io/badge/PayPal-Spenden-blue?logo=paypal)](https://paypal.me/DietmarGureth)

Warn- und Alarmmeldungen für Deutschland, Österreich und die Schweiz -- amtliche Quellen für
Deutschland (Katastrophenschutz, Wetter, Hochwasser, Polizei, Pegelstände, Radioaktivität),
direkte amtliche Quellen für Österreich (GeoSphere Austria) und die Schweiz
(BAFU-Hochwasser-Gefahrenstufen), europaweite Wetterwarnungen für 39 Länder sowie optional die
eigene Wetterstation als unabhängiges Sicherheitsnetz -- gefiltert auf den selbst definierten
Umkreis um eigene (auch mobile) Standorte, mit Mehrkanal-Push-Benachrichtigung an
WebFront-/Kachel-Visualisierung-Geräte, Telegram, Pushover und E-Mail sowie optionalen
Schutzaktionen.

English version: [README.en.md](README.en.md). Seit 1.20.0 folgen Formular, Benachrichtigungen,
Kacheln und Meldungen der Sprache des Symcon-Systems (Deutsch oder Englisch), seit 1.20.1 auch
die Meldungen, die WarnHub selbst erzeugt (Pegel, Strahlung, Waldbrand, Ozon, Erdbeben,
BAFU-Hochwasser, eigene Wetterstation, Hagel-Signalbox). Amtliche Warnungen bleiben in der
Sprache ihrer Quelle (NINA, DWD, GeoSphere Austria und Alertswiss deutsch, Meteoalarm englisch).

## Was tut dieses Modul?

WarnHub bündelt amtliche Warnmeldungen aus mehreren, einzeln zuschaltbaren Quellen:

- **NINA-Aggregation** (`warnung.bund.de`, standardmäßig aktiv) -- dieselbe API, die auch die
  offizielle BBK-Warn-App NINA nutzt. Bündelt MoWaS-Katastrophenwarnungen, KATWARN, BIWAPP,
  DWD-Wetterwarnungen, Hochwasserwarnungen (LHP) und Polizeimeldungen.
- **Direkte DWD-Wetterwarnungen** (`opendata.dwd.de`) -- optional zusätzlich, liefert
  detailliertere Handlungsempfehlungen und präzisere Gemeinde-Polygone als die
  NINA-Zusammenfassung.
- **PEGELONLINE** (`pegelonline.wsv.de`) -- optional, warnt bei Pegeln über dem mittleren
  bzw. bisherigen Höchstwasser einer Wasserstraßen-Messstelle in der Nähe.
- **BfS Ortsdosisleistung** (`imis.bfs.de`) -- optional, warnt bei Überschreitung eines
  selbst eingestellten Radioaktivitäts-Schwellwerts. Ein Formular-Popup ordnet den Wert ein
  (Dosisleistung/rechnerische Verweildauer bis zum Jahres-Vorsorgewert der Bevölkerung).
- **Meteoalarm** (`feeds.meteoalarm.org`) -- optional, europaweite Wetterwarnungen für
  39 Länder **inklusive Österreich und Schweiz**, wichtig für mobile Standorte im Ausland.
  Die frei zugänglichen Feeds liefern keine Warnfläche, nur benannte Gebiete -- der Abgleich
  läuft deshalb über einen separaten, im Meldungstext klar gekennzeichneten Namensvergleich
  statt geometrischem Matching. Für Deutschland übernehmen NINA bzw. die direkte
  DWD-Anbindung automatisch, sobald eine davon aktiv ist (der Meteoalarm-Deutschland-Feed
  würde dieselben DWD-Warnungen sonst nur englisch ein zweites Mal liefern) -- analog zu
  GeoSphere Austria. Für die Schweiz bleibt Meteoalarm die Wetterquelle, auch wenn Alertswiss
  aktiv ist (Alertswiss führt keine MeteoSchweiz-Wetterwarnungen).
- **Alertswiss** (`alert.swiss`, Bundesamt für Bevölkerungsschutz BABS, Schweiz) -- optional,
  das Schweizer Pendant zu NINA: kantonale Feuerverbote, Trockenheit, Fels-/Bergsturz,
  Strassensperrungen und weitere Zivilschutz-Meldungen mit echter Polygon-/Kreis-Geometrie.
  Keine Wetterwarnungen -- ergänzt Meteoalarm, ersetzt es nicht.
- **GeoSphere Austria** (`warnungen.zamg.at`) -- optional, amtliche Warnungen direkt von der
  österreichischen Wetterbehörde (ZAMG), koordinatengenau statt Namensabgleich. Übernimmt für
  österreichische Standorte automatisch von Meteoalarm, sobald aktiviert (analog dazu, wie die
  direkte DWD-Anbindung den entsprechenden NINA-Kanal für deutsche Standorte ersetzt).
- **BAFU-Hochwasserdaten** (`lindas.admin.ch`, Schweiz) -- optional, amtliche 5-stufige
  Gefahrenstufen-Skala des Bundesamts für Umwelt für Fliessgewässer und Seen. Anders als
  PEGELONLINE/BfS/eigene Wetterstation eine echte behördliche Klassifikation, keine
  Eigenkonstruktion -- nur die Schwelle, ab der WarnHub meldet, ist einstellbar.
- **Schweizer Erdbeben** (Schweizerischer Erdbebendienst SED, ETH Zürich,
  `eida.ethz.ch`) -- optional, amtliche seismologische Überwachung, ab Magnitude 2.5
  (laut SED die Spürbarkeitsschwelle). Keine Wetterquelle -- anders als bei den übrigen
  Quellen liefert SED weder eine Warnfläche noch ein "Gültig bis", ein Erdbeben ist ein
  Momentereignis. WarnHub bildet deshalb einen eigenen Kreis um das Epizentrum (Radius
  nach Magnitude gestuft: 15/30/60/120 km -- eine grobe eigene Näherung, KEINE amtliche
  Gefährdungsfläche) sowie ein 2-Stunden-Zeitfenster (Nachbeben-relevant), danach zählt
  ein Ereignis nicht mehr als aktiv. Deckt nur die Schweiz ab.
- **Deutscher Waldbrandgefahrenindex** (DWD, `opendata.dwd.de`) -- optional, amtliche
  5-stufige Skala (1 = sehr geringe Gefahr bis 5 = sehr hohe Gefahr). Es gibt keine
  einzelne Datei für "heute, alle Stationen" -- WarnHub ermittelt deshalb je deutschem
  Standort die nächstgelegene der 484 DWD-Messstationen (eigene Stationsliste im
  Datensatz) und fragt nur deren aktuellen Wert ab, statt alle Stationen bei jeder
  Prüfung abzurufen. Braucht die PHP-Erweiterung `zlib` (für gzip, meist Standard) --
  fehlt sie, bleibt nur diese Quelle inaktiv, alle anderen funktionieren unabhängig
  davon weiter.
- **Deutsche Ozonbelastung** (Umweltbundesamt, `luftdaten.umweltbundesamt.de`) --
  optional, amtlicher Luftqualitätsindex, ausdrücklich NUR Ozon/Sommersmog (kein
  allgemeines Luftgüte-Monitoring über weitere Schadstoffe, und keine private
  Innenraum-Sensorik -- dafür ist WarnHub nicht gedacht). Amtliche 5-stufige Skala
  (0 = sehr gut bis 4 = sehr schlecht), berechnet aus der stündlichen
  Ozonkonzentration je Messstation. Anders als beim Waldbrandgefahrenindex liefert
  die Quelle alle Stationen bundesweit in einem einzigen Abruf.
- **Gewitterzellen im Anflug** (DWD-Radar KONRAD3D, `opendata.dwd.de`, seit 1.26.0) --
  optional, Standard aus. Der DWD verfolgt jede Gewitterzelle in Deutschland und den
  Randgebieten und veröffentlicht alle 5 Minuten Position, Tempo, Merker für Hagel,
  Starkregen und Böen, Blitzrate und die vorhergesagte Zugbahn für die nächste Stunde.
  WarnHub legt diese Zugbahn an jeden Standort an und meldet eine Zelle, sobald sie
  voraussichtlich in den Umkreis des Standorts kommt, zum Beispiel „Gewitterzelle aus
  West (60 km/h): Hagel, Böen bis 85 km/h“ mit Ankunftszeit („Beginnt … (in 20 Min.)“).
  Das kommt oft, bevor es eine amtliche Warnung gibt. Schweregrad aus den Radardaten:
  nur Blitze = gering, Starkregen oder Böen = mittel, Hagel oder Böen ab 90 km/h = hoch,
  großer Hagel oder Böen ab 118 km/h = extrem. Schutzaktionen starten ihren Vorlauf vor
  der Ankunft, die Markise fährt also ein, bevor die Zelle da ist. Je Standort gibt es
  eine Meldung; kommt eine schwerere Zelle nach, ist das eine Hochstufung. Zieht die
  Zelle ab, endet die Meldung still. Gilt auch für Standorte in Österreich, der Schweiz
  und den Nachbarländern nahe der deutschen Grenze, soweit das deutsche Radar reicht.
  Tipp: Prüfintervall 5 Minuten, in diesem Takt kommen die Daten neu.
- **Regenradar** (DWD-Radarvorhersage RV über Bright Sky, `api.brightsky.dev`, seit
  1.27.0) -- optional, Standard aus. Der DWD sagt aus seinen Radardaten den Niederschlag
  für die nächsten zwei Stunden in 5-Minuten-Schritten auf 1 km genau voraus. WarnHub füllt
  damit für einen Standort zwei Variablen: **Regen in (Minuten)** (0 = es regnet jetzt,
  -1 = in den nächsten zwei Stunden kein Regen) und **Niederschlag nächste Stunde** in mm.
  Die sind für eigene Ereignisse gedacht, etwa „Dachfenster schließen, wenn Regen in
  höchstens 15 Minuten“ oder „Wäsche reinholen“ -- dafür gibt es keinen Push. Welcher
  Standort die Variablen füllt, steht unter „Standort für die Regen-Variablen“ (leer =
  erster Standort). Eine **Warnung** kommt nur bei Starkregen nach den DWD-Schwellen, für
  jeden Standort: ab 15 mm in einer Stunde mittel, ab 25 mm hoch, ab 40 mm extrem, mit
  Beginnzeit („Starkregen laut Radar: bis 20 mm in einer Stunde“, „Beginnt … (in 20 Min.)“).
  Schutzaktionen mit der Kategorie Starkregen starten ihren Vorlauf vor dem Beginn.
  Ausgewertet wird je Schritt der Median der 3 × 3 km um den Standort, damit einzelne
  Störechos (etwa von Windparks) keinen Regen vortäuschen. Bright Sky ist ein freier
  Dienst, der die offenen DWD-Daten aufbereitet; WarnHub schickt ihm die Koordinaten der
  Standorte auf etwa 1 km gerundet, je Standort rund 0,5 KB pro Abruf. Tipp: Prüfintervall
  5 Minuten.
- **Eigene Wetterstation** -- optional, unabhängig von allen übrigen Quellen: löst aus,
  sobald die lokal gemessene Windböe oder Regenrate den eigenen Schwellwert überschreitet.
  Beide gestuft in je drei Schwellwerten (Moderate/Severe/Extreme -- Wind Standard 40/65/90
  km/h, Regen Standard 15/25/40 mm/h, beide an DWDs eigene Warnstufen angelehnt) -- eine
  Markise ist windempfindlicher als ein Raffstore, jede Schutzaktions-Zeile wählt über ihr
  "Ab Schweregrad"-Feld selbst, ab welcher Stufe sie reagiert (Popups "Welchen Schwellwert
  wähle ich?" helfen bei der Wahl). Sendet -- anders als bei einer amtlichen Warnung nicht
  über ein Cancel der Quelle, sondern anhand des eigenen Verlaufs erkannt -- auch eine echte
  "✅ Entwarnung"-Push, sobald Windböe/Regenrate wieder unter dem Schwellwert liegen. Ein
  Sicherheitsnetz für den Fall, dass amtliche Warnungen ein tatsächlich lokal auftretendes
  Ereignis nicht oder nicht rechtzeitig melden. Eine Objektbaum-Suche findet eine Froggit-
  (Ecowitt-Protokoll, deckt auch als Sainlogic/HP1000SE/WH3000SE vertriebene Ecowitt-
  Hardware ab -- auch neuere Gateways mit Piezo-Regensensor, z. B. WS90), Sainlogic/ELV- (Wolbolar/
  IPSymconWeatherStation, Wunderground-Protokoll) oder Meteobridge/Meteohub-Instanz
  (Datenlogger-Aggregator, deckt zusätzlich weitere Marken wie DAVIS ab) automatisch --
  Windgeschwindigkeiten werden dabei unabhängig vom Quellprofil (km/h oder m/s) korrekt
  normiert. Findet sich keines der drei Module, hilft als letzter Rückfall eine systemweite
  Suche nach dem passenden Symcon-Standardprofil (z. B. eine bereits profilierte
  KNX-Variable). Für jedes andere Fabrikat (KNX ohne zugewiesenes Profil, Netatmo, TFA,
  Homematic, ...) lassen sich Wind- und Regen-Variable stattdessen manuell auswählen, auch
  gemischt (z. B. Wind von einer KNX-Wetterstation, Regen vom Froggit-Gateway). Optional
  (standardmäßig AUS) stellt WarnHub eine durch die eigene Wetterstation ausgelöste
  Raffstore-/Markisen-/Garagentor-Aktion automatisch zurück, sobald Wind UND Regen seit 20
  Minuten durchgehend wieder unter der Moderate-Schwelle liegen -- die einzige Ausnahme von
  "keine automatische Rückstellung" im ganzen Modul, weil nur die eigene Wetterstation
  einen fortlaufenden, lokalen Live-Wert liefert. Prüft vor dem Zurückstellen, ob der Stand
  seitdem von Hand verändert wurde, und überschreibt in dem Fall nicht. Jede Rückstellung
  wird in der Warnungs-Historie protokolliert; eine noch anstehende Rückstellung steht als
  eigene Statuszeile im Panel "Prüfung & Status" (nur sichtbar, wenn tatsächlich etwas
  ansteht).
- **VKF-Hagelschutz-Signalbox** (Schweiz, `meteo.netitservices.com`) -- **BETA, ungetestet**:
  optional, bindet eine physisch bei einem konkreten Schweizer Gebäude registrierte
  Hagelschutz-Signalbox ein (hagelschutz-einfach-automatisch.ch). Aus der offiziellen
  VKF-Dokumentation und dem Quellcode eines aktiven Community-Adapters gebaut, mangels
  eigener Signalbox aber nicht live gegengeprüft -- Rückmeldungen willkommen.

PEGELONLINE, BfS ODL-Info und die eigene Wetterstation kennen keine amtliche
Warnstufen-Klassifikation -- WarnHub meldet stattdessen einen selbst definierten Schwellwert,
ausdrücklich als solcher gekennzeichnet.

Jeder Standort (eigener Wohnort, Zweitwohnsitz, Angehörige) bekommt einen eigenen Umkreis
und Mindest-Schweregrad. Eine Warnung löst nur aus, wenn der Standort **geometrisch**
innerhalb der tatsächlichen Warnfläche (Polygon/Kreis der Meldung) oder ihres Umkreises
liegt -- nicht anhand grober Postleitzahlen-/Gemeindegrenzen. Ein Standort kann statt fester
Koordinaten auch an zwei Live-Variablen (Lat/Lon, z. B. aus Tessie, Geofency oder einem
Stellantis-, Smartcar-, BMW ConnectedDrive-, Hyundai/Kia-Bluelink- oder OVMS-native-
Fahrzeug) gebunden werden -- WarnHub liest dann bei jeder Prüfung die aktuelle Position.
Eine eigene Objektbaum-Suche findet passende Fahrzeug-/Standort-Variablenpaare automatisch
(Tessie "Fahrzeugposition", Geofency "Current Latitude/Longitude", die fünf genannten
Fahrzeug-Module über deren jeweils stabile Idents) und legt direkt verknüpfte, aktivierte
Standorte an -- kein manuelles Heraussuchen der Variablen-IDs nötig. Über einen
"Push nur an"-Namensfilter lässt sich außerdem festlegen, dass ein Standort nur bestimmte
Push-Ziele benachrichtigt (z. B. je eine Person/ein Fahrzeug bei mehreren gleichzeitig
genutzten Standorten). Steht ein mobiler Standort (z. B. das Auto) näher als ein
einstellbarer Abstand an einem festen Standort (Standard 1 km, 0 = aus, seit 1.21.1), gilt er
als „zuhause“: Eine Warnung, die der feste Standort auch hat, kommt dann nur einmal.
Stehen die Live-Variablen auf 0/0 (die Quelle hat noch nie eine Position geschrieben), gilt
die Position seit 1.24.1 als **unbekannt**: Für diesen Standort prüft WarnHub dann keine
Warnungen, die Kartenkachel setzt keinen Punkt und nennt ihn unter der Karte, die Statuszeile
im Bereich "Standorte" warnt.

Aktive Warnungen erscheinen als Push-Benachrichtigung auf allen **aktivierten**
Push-Zielen -- WebFront- und Kachel-Visualisierung-Instanzen sowie, falls installiert,
Telegram-Bot- (offizielles Symcon-Modul), Pushover- (Community-Modul) und SMTP-Instanzen
(offizielles Symcon-Modul, für E-Mail), jeweils automatisch im Objektbaum gefunden und
vorausgewählt, auch am Handy; einzelne Ziele lassen sich abwählen. Eine gefundene SMTP-Instanz
kennt anders als die übrigen Typen nur den Versandweg, nicht den Empfänger -- deshalb zunächst
inaktiv angelegt, bis eine Zieladresse eingetragen ist. Aktive Warnungen können optional
**Schutzaktionen** auslösen --
z. B. Raffstore/Rollladen hochfahren, Markise einfahren, Garagentor schließen, Autofenster
schließen, eine beliebige Variable auf einen Wert setzen (z. B. Lüftung aus bei Rauchgasen), Kofferraum/Heckklappe schließen (mit zwingender Sicherheitsprüfung gegen ein
versehentliches Öffnen, siehe unten), ein akustisches Signal schalten oder ein eigenes
Skript ausführen. Jede Schutzaktion feuert nur einmal je Warnung; es gibt bewusst keine
automatische Rückstellung -- das bleibt Nutzerhandeln. Eine Schutzaktion ohne eigenen
Standort-Filter feuert automatisch nur noch von festen, nicht von mobilen Standorten aus.
Eine Schutzaktion feuert außerdem nicht schon bei Eingang der Meldung, sondern erst kurz vor
deren tatsächlichem Gültigkeitsbeginn (einstellbarer Vorlauf, Standard 30 Minuten) -- eine
morgens eintreffende, aber erst für den Nachmittag gültige Warnung fährt die Markise also
nicht schon morgens ein. Die Push-Benachrichtigung selbst bleibt davon unberührt und kommt
weiterhin sofort. Seit 1.24.0 sagt sie dazu, was im Haus passiert: „Schutzaktionen: Markise
Terrasse jetzt.“ oder mit Uhrzeit („Markise Terrasse um 15:30“), wenn die Aktion auf ihren
Vorlauf wartet. Genannt werden nur Aktionen, die zu Standort, Alarmtyp und Schweregrad passen
und für diese Warnung noch nicht ausgelöst haben.

Manche Gefahrenquellen lassen sich nicht automatisch schließen -- allen voran ein einfaches
Fenster oder eine Tür, dafür gibt es keinen generischen Aktor. Ist aber ein Öffnungskontakt
vorhanden (Panel "Fenster-/Tür-Überwachung"), erkennt WarnHub, dass er offen ist, und warnt
gezielt bei einer passenden aktiven Warnung -- statt zu schließen, wird gemeldet. Die
Objektbaum-Suche findet Kontakte sowohl über ein klassisches Symcon-Systemprofil
(`~Window`/`~Door`, auch `.Reversed`) als auch über die seit Symcon 9.0 neue
Variablendarstellung mit einer "Geöffnet"/"Offen"-Option (auf einem englischen Symcon
"Opened"/"Open") -- herstellerunabhängig, auch
Matter-basierte Kontakte. Push kommt nur einmal je Warnung und Kontakt; schließt und öffnet
man das Fenster erneut während derselben Warnung, kommt eine neue Meldung.

Verschärft sich eine bereits gemeldete Warnung (z. B. DWD stuft von Moderate auf Severe
hoch), kommt eine erneute Push-Benachrichtigung -- eine Abstufung dagegen nicht, um nicht
unnötig zu beunruhigen. Der Push-Text enthält, falls vorhanden, auch die Handlungsempfehlung
der Quelle (CAP-Feld `instruction`, z. B. "Meiden Sie den Aufenthalt im Wald"). Beginnt eine
Warnung erst später, nennt der Push seit 1.24.0 Beginn und Abstand („Beginnt 27.12.2026 16:00
(in 3 Std.).“, ab 15 Minuten Vorlauf). Die Kacheln zeigen Beginn und Ende mit Tag („ab morgen
06:00 bis 12:00 Uhr“), die Kachel „Alle Warnungen“ zählt zusätzlich live herunter. Die
Benachrichtigung lässt sich außerdem für eine Weile pausieren ("Ruhephase", 1/4/24 Stunden --
z. B. Urlaub, Feier, Nachtruhe): Erkennung, Warnungs-Historie und Schutzaktionen laufen dabei
unverändert weiter, nur die Zustellung selbst ist stumm; ein manueller Testklick kommt
trotzdem an. Eine bereits abgelaufene Warnung zählt außerdem nicht mehr als aktiv, auch
wenn die Quelle sie verzögert oder fehlerhaft weiterliefert.

**Ruhezeit (seit 1.21.0):** Jede Nacht im eingestellten Zeitfenster (Standard 22 bis 7 Uhr,
im Bereich "Benachrichtigung" einschalten) werden nur Warnungen ab dem gewählten Schweregrad
gepusht (Standard "Hoch (Severe)"). Leichtere Warnungen, Entwarnungen und Rückstellungs-Hinweise
bleiben still, stehen aber in Historie und Kacheln; Schutzaktionen laufen unverändert. Nach der
Ruhezeit kommt auf Wunsch eine Sammelmeldung mit den zurückgehaltenen Warnungen, die dann noch
aktiv sind. Einen wirklich lautlosen Push gibt es in Symcon nicht, deshalb hält WarnHub zurück
statt leise zuzustellen. Für den Tag gibt es beim Ton die Auswahl "Standardton des Handys",
meist leiser als "alarm".

**Ausnahmen der Ruhezeit (seit 1.24.0):** Drei Warnarten lassen sich nachts unabhängig vom
Schweregrad durchlassen, jede einzeln (Standard aus): **Bevölkerungsschutz** (NINA-Meldungen
von MoWaS, KATWARN und BIWAPP sowie Alertswiss), **Hochwasser** und **Rauch/Gefahrstoffe**. Das
gilt für den Push und für die Durchsage; für die Durchsage zählt dann nachts die Tagesschwelle,
auch wenn die Nachtschwelle auf "Nie" steht. Vorbild ist Kanadas Stufe „Broadcast Immediate“:
eine Evakuierung oder ein Giftgasaustritt ist auch dann dringend, wenn die Quelle sie nur als
"Moderate" einstuft.

Dieselbe Warnung für mehrere Standorte (z. B. Haus und Auto in der Garage) kommt seit 1.21.0
als **ein** Push mit allen Standortnamen, solange die Standorte dieselben Push-Ziele haben.

**Durchsage auf HomePods (seit 1.23.0):** Ist das Modul „AirPlay-Steuerung“ ab 0.7.0 installiert,
findet "Push-Ziele suchen" auch dessen HomePods (Typ "Durchsage (HomePod)"). Sie starten
**inaktiv** -- eine gesprochene Warnung im Raum stört mehr als ein Push. Eingeschaltet sagen sie
neue Warnungen und Hochstufungen ab einem eigenen Schweregrad an (Standard "Hoch (Severe)"),
nachts im Zeitfenster der Ruhezeit nur ab der Nachtschwelle (Standard "Extrem"; gilt auch, wenn
die Ruhezeit für Pushes aus ist; "Nie" schweigt nachts ganz). Der Text ist kurz und ohne Emojis,
etwa „Achtung, schwere Warnung für Zuhause: Sturmböen. Bis 18 Uhr.“; die Handlungsempfehlung
kommt nur bei "Extrem" dazu. Wahlweise ein Gong davor, Entwarnungen nur auf Wunsch, die
Sammelmeldung am Morgen wird nie gesprochen. Es gelten dieselben Regeln wie beim Push: einmal je
Warnung, Standorte gebündelt, "Push nur an ..."-Filter der Standorte, Pause. Die Durchsage
wartet nicht auf den Lautsprecher, jeder HomePod spielt sie aus seiner eigenen Warteschlange.

## Installation

Über die Symcon-Modulverwaltung als eigene Bibliotheks-URL hinzufügen:

```
https://github.com/DG65/WarnHub
```

Danach eine neue Instanz vom Typ **WarnHub** anlegen.

## Einrichtung

**Einrichtungsassistent (ab Symcon 9.1, seit 1.28.0):** Bei einer neuen Instanz öffnet sich
beim ersten Öffnen des Formulars ein Assistent mit fünf Schritten; später startet ihn der
Knopf „🧙 Einrichtungsassistent“ oben im Panel „Standorte“.

1. **Standort:** Name, Punkt auf der Karte (vorbelegt mit dem Symcon-Standort), Umkreis,
   Schweregrad. Auf Wunsch werden Fahrzeuge als mobile Standorte gesucht.
2. **Datenquellen:** Das Land des Standorts wird über OpenStreetMap bestimmt, die passenden
   Quellen sind angehakt (Deutschland: NINA und DWD; Österreich: GeoSphere Austria und
   Meteoalarm; Schweiz: Alertswiss, BAFU und Meteoalarm; sonst Meteoalarm). Bei einer schon
   eingerichteten Instanz schaltet der Assistent nichts ab, er hakt nur zusätzlich an.
3. **Benachrichtigung:** Push an oder aus, gefundene Push-Ziele eintragen, Ruhezeit.
4. **Schutzaktionen:** auf Wunsch Geräte suchen (siehe unten), Vorlauf. Was der Assistent
   findet, kommt **ausgeschaltet** in die Liste (seit 1.28.1); Gerät und Zielwert prüfen und
   die Zeile dann selbst einschalten.
5. **Zusammenfassung:** „OK“ füllt das Formular aus, gespeichert wird erst mit
   „Änderungen übernehmen“. Liegt schon ein fester Standort an derselben Stelle (unter
   200 m), ändert der Assistent ihn, statt ihn doppelt anzulegen.

Mit Symcon 9.0 gibt es den Assistenten nicht; die Einrichtung läuft dann wie folgt von Hand,
und auch ab 9.1 geht jeder Schritt weiterhin direkt im Formular:

1. Mindestens einen Standort anlegen -- mehrere Wege stehen zur Wahl: Knopf "Standort aus
   Symcon-Systemeinstellungen übernehmen" (liest die Kern-Instanz "Standort"), Adress-/
   PLZ-Suche über OpenStreetMap Nominatim, Punkt auf der Karte auswählen, oder Knopf
   "Fahrzeug-/Standort-Variablen suchen" für einen mobilen Standort (Tessie/Geofency/
   Stellantis/Smartcar/BMW ConnectedDrive/Hyundai-Kia-Bluelink/OVMS native).
2. Datenquellen prüfen (NINA ist standardmäßig aktiv, alle anderen optional zusätzlich) --
   nach Land gruppiert (Allgemein/🇩🇪/🇦🇹/🇨🇭), das erkannte Heimatland klappt automatisch
   auf. Für eine eigene Wetterstation reicht meist der Knopf "Wetterstation suchen".
3. Push-Benachrichtigung: Knopf "Push-Ziele suchen" klicken (findet WebFront-Instanzen,
   Kachel-Visualisierung-Instanzen sowie -- falls installiert -- Telegram-Bot- und
   Pushover-Instanzen).
4. Optional: Knopf "Objektbaum nach Raffstore/Jalousie/Markise/Garage/Fenster
   schließen/Heckklappe/Sirene durchsuchen" klicken. Raffstore-/Jalousie-Steuerungen
   werden zusätzlich über Symcons eingebaute Rollladen-Variablendarstellung erkannt, auch
   wenn ihr Name selbst keinen Hinweis darauf gibt. Seit 1.28.1 nimmt die Suche bei
   Raffstore und Markise die Positions-Steuerung eines Geräts (Rollladen-Darstellung, sonst
   ein Rollladen-Profil wie `~Shutter`, sonst eine Zahl namens Position/Höhe/Level), nicht
   mehr die erste schaltbare Variable. Gerätesicherung („Sicherung“), Status-Schalter,
   Lamellen, Text-Variablen, Automatik-Schalter anderer Module und Sperren schlägt sie nie
   vor. Bestehende aktive Zeilen, die danach falsch aussehen, nennt sie im Ergebnis, ändert
   sie aber nicht.

### Auto-Erkennung: gefunden = aktiviert, Abwahl möglich

Die Standort-, Datenquellen-, Push-Ziel- und Schutzaktionen-Suche folgen demselben Prinzip:
gefundene Treffer werden als **bereits aktivierte** Zeile vorgeschlagen (ein gefundener
mobiler Standort ist sofort mit den Live-Variablen verknüpft, eine gefundene Wetterstation
ist sofort einsatzbereit, Push geht an jedes gefundene Ziel (WebFront/Kachel-Visualisierung/
Telegram/Pushover/E-Mail) -- **Ausnahme E-Mail**: eine gefundene SMTP-Instanz kennt nur den
Versandweg, nicht den Empfänger, und wird deshalb zunächst inaktiv angelegt, bis eine
Zieladresse eingetragen ist --
jede gefundene Raffstore-/Jalousie-/Markise-/Garage-/Fenster-/Sirene-Steuerung ist ab der
nächsten passenden Warnung scharf) -- nicht gewünschte Treffer lassen sich einfach über die
Aktiv-Spalte abwählen. Eine erneute Suche
ergänzt nur neu hinzugekommene Treffer und lässt bereits getroffene Aktiv/Inaktiv-
Entscheidungen unangetastet. Bei Schutzaktionen unbedingt den **Zielwert** jeder gefundenen
Zeile prüfen, bevor eine echte Warnung eintritt -- welcher Wert "offen"/"hochgefahren"
bedeutet, ist herstellerabhängig und wird nicht geraten. Ausnahme Kofferraum/Heckklappe:
diese Zeilen bleiben ohne automatisch gefundene Zustands-Variable ausnahmsweise **inaktiv**
(Sicherheitssperre, siehe "Grenzen" unten).

## Öffentliche Funktionen

- `WHUB_Poll($id): string` -- löst eine sofortige Prüfung aus, liefert eine
  menschenlesbare Zusammenfassung.
- `WHUB_GetActiveWarnings($id): string` -- JSON der aktuell zutreffenden Warnungen je
  Standort (für eigene Auswertungen/Kacheln), Warnungs-Vertrag 1.0 (siehe unten).
- `WHUB_TestSchutzaktionen($id, $kategorie): string` -- löst zu Testzwecken sofort alle
  aktiven Schutzaktionen des angegebenen Alarmtyps aus (`sturm`/`hagel`/`starkregen`/
  `gewitter`/`schnee`/`hitze`), unabhängig von einer echten Warnung, vom Standort-Filter und
  vom Mindest-Schweregrad -- reiner Aktor-Test. Im Formular als sechs Schaltflächen im
  Schutzaktionen-Panel verfügbar.
- `WHUB_GetHistory($id, $limit): string` -- JSON-Liste der zuletzt gepushten
  Warnungen UND Entwarnungen (newest first, bis zu 500 Einträge gespeichert, unabhängig
  davon, ob Push gerade aktiv war) -- für eigene Auswertungen/Skripte, z. B.
  `WHUB_GetHistory($id, 100)`. Bleibt eine reine Liste; die Einträge tragen seit 1.21.0
  zusätzlich die Vertragsfelder.
- `WHUB_GetWarningHistory($id, $limit, $sinceTs): string` -- dieselbe Historie als
  Warnungs-Vertrag 1.0; `$sinceTs` = 0 für alle Einträge, sonst nur Einträge ab dieser
  Unix-Zeit, z. B. `WHUB_GetWarningHistory($id, 100, 0)`.

**Ab Symcon 10.0 immer alle Parameter angeben.** Symcon 10.0 prüft die Zahl der Parameter
streng und kennt bei Modulfunktionen keine Standardwerte mehr: `WHUB_GetHistory($id)` ohne
`$limit` bricht dort mit „Wrong parameter count“ ab. Bis Symcon 9.1 ging die Kurzform noch.
- `WHUB_SnoozePush($id, $minuten): string` -- pausiert die Push-Benachrichtigung für die
  angegebene Dauer (z. B. Urlaub, Feier, Nachtruhe). Erkennung, Warnungs-Historie und
  Schutzaktionen laufen unverändert weiter -- nur die Zustellung selbst pausiert.
  `WHUB_TestPush()` bleibt davon ausgenommen. Im Formular als Schaltflächen (1/4/24 Std.)
  verfügbar.
- `WHUB_CancelSnooze($id): string` -- hebt eine laufende Push-Pause vorzeitig auf.
- `WHUB_Wizard…` (Oeffnen, Pruefen, Merken, Zurueck, Uebernehmen) gehören zum
  Einrichtungsassistenten und sind nur fürs Formular gedacht, kein Vertrag -- bitte nicht
  aus eigenen Skripten aufrufen.

### Warnungs-Vertrag 1.0 (für Skripte und andere Module)

Seit 1.21.0, rein lesend und additiv -- bestehende Felder bleiben unverändert.

`WHUB_GetActiveWarnings()` liefert
`{contractVersion: "1.0", generatedAt, standorte: [...], warnings: [...]}`,
`WHUB_GetWarningHistory()` liefert `{contractVersion: "1.0", generatedAt, standorte: [...], entries: [...]}`.

- **`standorte`**: je Standortzeile `standortKey`, `name`, `active`, `mobile` und
  `isSystemLocation`. Systemstandort ist der feste Standort, der dem Symcon-Standort
  (Kern-Instanzen › Standort) am nächsten liegt, höchstens 1 km entfernt. Ein mobiler Standort
  ist das nie.
- **`standortKey`** (z. B. `loc-3fa2c91b`): fester Schlüssel je Standortzeile. Er bleibt beim
  Umbenennen gleich (Abgleich über Koordinaten bzw. Live-Variablen) und beim Verschieben unter
  gleichem Namen. Nur wer Name und Ort zugleich ändert, bekommt einen neuen.
- **`hazard`**: Gefahrencode `frost`, `ice`, `snow`, `wind`, `thunderstorm`, `heavy_rain`,
  `hail`, `heat`, `fog`, `flood`, `smoke` oder `other`. Er ist feiner als die Kategorie der
  Schutzaktionen (`category` bleibt erhalten) und sprachunabhängig. Herkunft:
  - DWD-eventCode `GROUP` (DWD direkt und NINA-DWD-Kanal),
  - Warntyp bei GeoSphere Austria und Meteoalarm,
  - fester Code bei den eigenen Quellen (Pegel und BAFU = `flood`, Hagel-Signalbox = `hail`),
  - sonst Stichwörter im Meldungstext.
- Je Warnung zusätzlich: `standortKey`, `onset` (Text), `onsetTs` und `expiresTs`
  (Unix-Zeit, `null` = unbekannt; `onsetTs` ersatzweise aus `effective`).
- Historien-Einträge tragen `standortKey`, `hazard`, `onsetTs` und `expiresTs`.
  Neue Art **`ende`**: Eine Warnung ist ohne Entwarnung zu Ende gegangen. `endReason` ist
  `expired` (abgelaufen) oder `gone` (von der Quelle zurückgezogen). Ein Push gibt es dafür
  nicht.
- Ist eine Quelle beim Abruf nicht erreichbar, gelten ihre Warnungen als unbekannt, nicht als
  beendet. Bis zu 6 Stunden lang gibt es dann weder einen `ende`-Eintrag noch einen erneuten
  Push nach der Störung. Läuft die Warnung in dieser Zeit ab, endet sie trotzdem.

### Schutzaktions-Zustand, Vertrag „protection“ 1.0 (seit 1.22.0)

`WHUB_GetProtectionState($id): string` ist rein lesend. Die Funktion ist für Module gedacht, die
dieselben Geräte bewegen, etwa eine Beschattung: Eine von WarnHub eingefahrene Markise soll nicht
gleich wieder ausgefahren werden. Sie liefert
`{contractVersion: "1.0", generatedAt, leadTimeMinutes, actions: [...]}`. `leadTimeMinutes` ist der
Vorlauf, mit dem Schutzaktionen vor Warnbeginn auslösen.

Je Schutzaktion:
- `name`, `type`, `enabled`, `categories`, `minSeverity`, `standortFilter`
- Zielobjekte: `targetVariableID`, `targetInstanceID` (Instanz der Zielvariable, sonst 0),
  `targetValue`, `stateVariableID`, `targetScriptID`
- **`active`**: Die Aktion hat für eine noch laufende Warnung ausgelöst. Solange `true`, das Gerät
  nicht wieder ausfahren. `activeEpisodes` nennt diese Warnungen mit `standort`, `standortKey`,
  `event`, `hazard`, `category`, `source`, `firedAt` und `expiresTs`.
- **`neverFired`**: Die Aktion ist angelegt, hat aber seit 1.22.0 nie ausgelöst. Das ist nicht
  dasselbe wie „nicht aktiv“.
- `lastFiredAt` und `lastTrigger`: die letzte Auslösung, auch nach Ende der Warnung.
- `autoRestore`: eine ausstehende Rückstellung nach der eigenen Wetterstation (`restoreValue`,
  `calmSinceTs`, `dueAt`), sonst `null`. `dueAt` ist der früheste Zeitpunkt; er ist `null`,
  solange Wind oder Regen noch nicht ruhig sind.

Nach Entwarnung oder Ende der Warnung wird `active` wieder `false`. WarnHub selbst stellt bei
amtlichen Warnungen nie zurück. Eine eigene Haltezeit vor dem Wiederausfahren (z. B. 20–30 min)
liegt beim abfragenden Modul.

## IPSView & eigene Dashboards

WarnHub legt vier eigene Statusvariablen an (Aktive Warnungen, Höchster Schweregrad, Status,
Letzte Prüfung) -- Anknüpfungspunkt für ein selbst gebautes Dashboard, z. B. mit IPSView.
IPSView kennt keinen eigenen Push-Kanal, sondern baut Views ausschließlich aus vorhandenen
Symcon-Objekt-IDs zusammen -- eine gesonderte Einrichtung in WarnHub selbst ist deshalb nicht
nötig, die Variablen stehen automatisch im Objektbaum der Instanz.

## Fertige WebFront-Kacheln

Vier weitere Variablen enthalten fertiges, eigenständiges HTML -- kein eigenes Bauen nötig,
einfach im Objektbaum in den Bereich des WebFronts verlinken:

- **Kachel (kompakt)** -- ein Badge mit Farbkreis (Signalfarbe nach höchstem aktivem
  Schweregrad, grün = keine aktive Warnung), Anzahl und "zuletzt geprüft"-Zeitangabe. Für ein
  kleines Kachel-Raster.
- **Kachel (Übersicht)** -- Liste der aktuell aktiven Warnungen als eigene Karten (Icon,
  Ereignis, Standort, Gültigkeitsende), bis zu 8 gleichzeitig (nach Schweregrad sortiert, die
  wichtigsten zuerst), darüber ein "+N weitere"-Hinweis.
- **Kachel (Alle Warnungen)** -- wie "Kachel (Übersicht)", aber OHNE 8er-Deckel: scrollbare
  Liste ALLER aktiven Warnungen, ebenfalls nach Schweregrad sortiert. Dieselbe Warnung für
  mehrere Standorte steht seit 1.25.0 als **eine** Karte mit allen Standortnamen da („Zuhause,
  Garage (2 km entfernt), Auto · bis 18:00 Uhr“); gleich heißt gleiche Quelle, Meldung,
  Schweregrad, Beginn, Ende und Text. Jede Karte hat einen
  eigenen "✕"-Button zum Ausblenden, dazu eine Filterleiste mit einem Chip je aktuell
  vorkommendem Ereignistyp ("🚫 Waldbrandgefahr" etc.) zum gezielten Ausblenden ganzer Typen --
  beides rein im jeweiligen Browser gemerkt (localStorage, wie das Zoom-/Fokus-Merken bei
  "Kachel (Karte)"), kein Rückkanal zu Symcon. Betrifft nur diese eine Anzeige -- Push,
  Warnungs-Historie und Schutzaktionen laufen serverseitig unverändert auf der vollen Liste.
- **Kachel (Karte)** -- Kartenausschnitt (Esri-Straßenkarte) mit JEDEM aktiven Standort
  gleichzeitig als eigenem, farbigen Pin (auch mobile Standorte, folgt deren Live-Position;
  Farbe je Standort nach dessen eigenem höchsten aktiven Schweregrad) plus einer klickbaren
  Legende darunter. Startansicht zeigt alle Standorte gemeinsam; ein Klick auf einen Pin/
  Legenden-Eintrag zoomt auf diesen -- welcher Standort fokussiert ist, merkt sich JEDER
  BROWSER FÜR SICH (nicht die Instanz zentral), damit z. B. unterwegs der eigene mobile
  Standort und zuhause der eigene feste Standort unabhängig voneinander eingestellt bleiben
  (dieselbe Kachel-Variable geht sonst an jeden WebFront-Betrachter gleich). Höhe
  standardmäßig automatisch (an die umgebende WebFront-/Kachel-Visualisierung-Kachel
  angepasst) -- funktioniert nicht in jeder Konfiguration zuverlässig, ersatzweise im Panel
  "Prüfung & Status" eine feste Pixelzahl eintragbar. Merkt sich eine manuell gewählte
  Zoomstufe je Browser/Gerät, damit sie bei der nächsten Prüfung nicht verloren geht.
- **Kachel (ZAMG-Warnkarte, Österreich)** -- bettet die offizielle ZAMG-Warnkarte
  (warnungen.zamg.at) direkt ein. Zeigt aktuell ganz Österreich, noch ohne automatische
  Zentrierung auf einen einzelnen Standort (bräuchte eine verifizierte Umrechnung in Österreichs
  Kartenprojektion -- bewusst noch nicht umgesetzt).

"Kachel (kompakt)", "Kachel (Übersicht)" und "Kachel (Alle Warnungen)" im modernen,
durchscheinenden "Liquid Glass"-Stil (macOS Tahoe), hell/dunkel-adaptiv über
`prefers-color-scheme` -- komplett eigenständiges HTML/CSS, keine externen Abhängigkeiten. Alle
drei enthalten zusätzlich drei kleine Links zu den amtlichen Warnkarten (DWD, ZAMG,
MeteoSchweiz).

"Kachel (Karte)" und "Kachel (ZAMG-Warnkarte)" laden dagegen bewusst externe Ressourcen
(Leaflet.js von unpkg.com + Kartenkacheln von Esri bzw. die eingebettete ZAMG-Seite) -- eine
Einbettung der DWD- und MeteoSchweiz-Warnkarten war technisch nicht möglich, beide senden
`X-Frame-Options: SAMEORIGIN` und verbieten damit ausdrücklich, ihre Seite in einem fremden
iframe darzustellen; nur die ZAMG-Seite erlaubt das. Die Kartenkacheln kommen bewusst NICHT
von OpenStreetMaps eigenen Tile-Servern -- deren Nutzungsrichtlinie verlangt für eingebettete
Drittanbieter-Widgets wie diese Kachel einen Referer-Header, der je nach Browser/WebFront
fehlen kann (Praxis-Fund: HTTP 403 in Firefox, während Chrome/Mobile funktionierten) --
sondern von Esris kostenlosem, referer-freiem Kartendienst (Attribution "Tiles © Esri" wird
deshalb mit angezeigt).

Alle vier werden automatisch nach jeder Prüfung aktualisiert, ohne eigene Einrichtung. Ohne
echtes WebFront nicht selbst gegenprüfbar -- Rückmeldungen willkommen.

## Grenzen

- Liegt zu einer Meldung keine Geometrie vor (selten, meist ältere/administrative
  Meldungstypen), wird sie sicherheitshalber **nicht** automatisch zugeordnet -- keine
  geratene Präzision.
- Die direkte DWD-Anbindung braucht die PHP-Erweiterungen `curl` und `ZipArchive`. Fehlen
  sie, liefert NINA weiterhin DWD-Wetterwarnungen, nur ohne das zusätzliche Detail. Wie PHP-
  Erweiterungen nachinstalliert werden, hängt vom Betriebssystem der Symcon-Installation ab --
  offizielle Installationsanleitungen:
  [Windows](https://www.symcon.de/de/service/dokumentation/installation/windows/),
  [macOS](https://www.symcon.de/de/service/dokumentation/installation/macos/),
  [Linux](https://www.symcon.de/de/service/dokumentation/installation/linux/),
  [Docker](https://www.symcon.de/de/service/dokumentation/installation/docker/),
  [Raspberry Pi](https://www.symcon.de/de/service/dokumentation/installation/raspberry-pi/),
  [Synology](https://www.symcon.de/de/service/dokumentation/installation/synology/),
  [QNAP](https://www.symcon.de/de/service/dokumentation/installation/qnap/). Bei SymBox oder
  einem Catan-Controller ist das nicht nötig -- dort ist PHP fest vorkonfiguriert.
- Meteoalarm liefert keine Warnfläche, nur benannte Verwaltungsgebiete -- der Abgleich läuft
  über einen Namensvergleich (Standort per Reverse-Geocoding einem Kreis/einer Region
  zugeordnet), nicht geometrisch. Ungenauer als die übrigen Quellen, im Meldungstext
  ausdrücklich als "Namensabgleich" gekennzeichnet. Für Deutschland liefert die direkte
  DWD-Anbindung bereits die präziseren Polygone.
- Kofferraum/Heckklappe schließen löst **nur** aus, wenn eine zusätzliche Zustands-Variable
  bestätigt, dass die Klappe aktuell offen ist -- der zugrundeliegende Tesla-Befehl ist ein
  reiner Umschalter ohne Richtung, ein blindes Auslösen könnte eine bereits geschlossene
  Klappe öffnen statt schließen. Ohne gültige Zustands-Variable wird deshalb gar nicht erst
  ausgelöst. Der vordere Kofferraum (Frunk) lässt sich über die Tesla-API grundsätzlich nicht
  schließen, nur öffnen, und wird deshalb von WarnHub nicht automatisiert.
- Die automatische Wetterstations-Suche erkennt drei Module: Froggit (Anzeigename "Windböe"/
  "Regenrate"), Wolbolar/IPSymconWeatherStation für Sainlogic/ELV (Ident "Windgust"/"rainin")
  und Meteobridge/Meteohub (Ident "Wind_Gust_KmH"/"Rain_Rate") -- alle drei quellcodeverifiziert,
  mangels eigenem Testgerät aber nicht live gegengeprüft, wie bei Telegram/Pushover. Findet
  sich keines davon, folgt als letzter Rückfall eine systemweite Suche nach dem Symcon-
  Standardprofil ("~WindSpeed.kmh"/"~WindSpeed.ms"/"~Rainfall") -- nur bei GENAU einem
  eindeutigen Treffer übernommen, sonst wird nichts geraten. Für jedes andere Modul/Fabrikat
  ganz ohne erkennbares Profil (KNX, Netatmo, TFA, Homematic, eigene MQTT-Wetterstation, ...)
  gibt es keine automatische Erkennung. Stattdessen lassen sich Wind- und Regen-Variable
  manuell auswählen (beliebige Symcon-Variable, keine Beschränkung auf ein bestimmtes Modul);
  eine gesetzte manuelle Variable hat Vorrang vor der Instanz-Erkennung. Windgeschwindigkeiten
  werden dabei immer normiert (m/s wird automatisch zu km/h umgerechnet, erkannt am
  Variablenprofil) -- eine Variable ganz ohne Profil wird als bereits km/h angenommen.
  KNX-Wetterstationen insbesondere: Symcons KNX-Integration kennt keine vordefinierte
  Gerätevorlage für Wetterstationen, Gruppenadressen werden frei benannt -- eine automatische
  Verbindung ist hier nur möglich, wenn der eigenen KNX-Variable manuell ein passendes Profil
  zugewiesen wurde, sonst funktioniert nur die manuelle Auswahl.
- Schutzaktionen warten grundsätzlich bis kurz vor dem Gültigkeitsbeginn einer Warnung (siehe
  oben) -- Meldungen ganz ohne Zeitangabe (kommt selten vor) lösen weiterhin sofort aus, da es
  dann nichts zum Abwarten gibt.
- GeoSphere Austria prüft serverseitig, ob eine Warnung an der abgefragten Koordinate gilt --
  WarnHub kennt die zugrundeliegende Gemeinde-Fläche selbst nicht und platziert das Ergebnis
  deshalb als kleinen Kreis exakt an dieser Koordinate. Ein Standort direkt an einer
  Gemeindegrenze kann eine Warnung im nur wenige hundert Meter entfernten Nachbarort dadurch
  knapp verpassen.
- BAFU-Hochwasserdaten decken nur Fliessgewässer und Seen von nationalem Interesse mit eigener
  Messstation ab (rund 180 Stationen schweizweit) -- kleinere Bäche ohne Station liefern keinen
  Wert. Die Schweiz kennt aktuell keine vergleichbare amtliche, öffentlich zugängliche API für
  allgemeine Unwetterwarnungen (Sturm/Hagel/Starkregen) -- dafür bleibt Meteoalarm vorerst die
  einzig verfügbare Quelle.
- Der Umkreis um ein Erdbeben-Epizentrum (15/30/60/120 km je nach Magnitude) sowie das
  2-Stunden-Aktivitätsfenster sind eine eigene, grobe Näherung von WarnHub -- der SED
  selbst liefert weder eine Gefährdungsfläche noch eine "Gültig bis"-Angabe zum
  Ereignis, anders als bei den amtlich klassifizierten Quellen (BAFU, GeoSphere
  Austria). Wie stark ein Beben tatsächlich wo spürbar ist, hängt von Bodenbeschaffenheit
  und weiteren Faktoren ab, die hier nicht berücksichtigt werden.
- Der Waldbrandgefahrenindex bezieht sich auf die NÄCHSTGELEGENE Messstation zum
  jeweiligen Standort, nicht auf den Standort selbst -- bei größerer Entfernung zur
  nächsten Station (dünner besiedelte Gebiete) kann der Wert lokal etwas abweichen. Der
  Meldewert stammt aus der jüngsten in der Stationsdatei verfügbaren Zeile -- je nach
  Aktualisierungsstand der Quelle kann das auch ein paar Tage zurückliegen, nicht
  zwingend der heutige Tag.
- Die Ozonbelastung meldet nur Stationen, die tatsächlich Ozon messen -- längst nicht
  jede der über 1000 UBA-Messstationen tut das (live geprüft: rund ein Viertel). Für
  einen Standort ohne ozonmessende Station in erreichbarer Nähe kommt entsprechend
  keine Meldung, auch wenn die eigentliche Ozonbelastung dort ähnlich sein könnte.
- Die Gewitterzellen sind eine automatische Radarauswertung, keine amtliche Warnung. Die
  Zugbahn ist eine Vorhersage für höchstens eine Stunde; Zellen können sich abschwächen,
  neu entstehen oder die Richtung ändern, deshalb rechnet WarnHub bei jeder Prüfung neu.
  Neu entstehende Zellen kennt das Radar erst, wenn es sie sieht. Während einer
  Gewitterlage ist eine Datei rund 15 KB je Zelle groß (bei 100 Zellen also etwa 1,5 MB
  je Abruf); ohne Gewitter sind es 4 KB.
- Das Regenradar ist eine automatische Radarauswertung, keine amtliche Warnung. Die
  Vorhersage verschiebt das gemessene Regenfeld; Schauer, die erst entstehen, kennt sie
  nicht, und Gewitterregen wird oft unterschätzt -- für Gewitter ist die Quelle
  „Gewitterzellen im Anflug“ gedacht. Fällt Bright Sky aus oder ist die Vorhersage älter als
  30 Minuten, bleiben die Variablen auf dem letzten Wert stehen.
- Die VKF-Hagelschutz-Anbindung ist **BETA und ungetestet**: das Protokoll ist aus der
  offiziellen VKF-Dokumentation und dem Quellcode eines aktiven Community-Adapters gebaut,
  aber mangels eigener Signalbox nicht live gegengeprüft -- anders als jede andere Quelle in
  diesem Modul. Setzt eine physisch bei einem konkreten Schweizer Gebäude registrierte
  Signalbox voraus (hagelschutz-einfach-automatisch.ch, kein reiner Software-Zugang).
- Telegram- und Pushover-Push sind ebenfalls **ohne eigenen Bot-/Account-Zugang nicht live
  gegengeprüft** -- die aufgerufenen Funktionen (`TB_SendMessage` bzw. `TUPO_SendMessage`)
  stammen aber direkt aus dem echten Quellcode der jeweiligen, etablierten Symcon-Module
  (nicht nur deren Dokumentation), das Risiko ist damit geringer als bei der Hagelschutz-Beta.
  Voraussetzung ist jeweils eine bereits eingerichtete TelegramBot- bzw. Pushover-Instanz --
  WarnHub bindet nur an, richtet den Bot/Account selbst nicht ein. Telegram kennt in der
  aufgerufenen Funktion keinen separaten Titel; Titel und Text werden deshalb zu einer
  Nachricht zusammengefasst. Der Signalton (oben einstellbar) gilt nur für WebFront/
  Kachel-Visualisierung -- Telegram und Pushover verwenden ihre eigene, in der jeweiligen App
  konfigurierte Benachrichtigungstonauswahl.
- E-Mail-Push (SMTP): die aufgerufene Funktion `SMTP_SendMailEx` wurde live gegen eine echte
  IP-Symcon-Instanz verifiziert (Funktionssignatur, Modul-GUID) -- solider abgesichert als
  Telegram/Pushover, aber genau wie dort ohne eigenen Testversand nicht vollständig
  gegengeprüft. Voraussetzung ist eine bereits eingerichtete SMTP-Instanz (Mailserver-
  Zugangsdaten) -- WarnHub versendet nur darüber, richtet keinen eigenen Mailserver-Zugang
  ein. Titel wird zum Betreff, Text zum HTML-Inhalt (automatische HTML-Erkennung von Symcon
  am `<html>`-Wrapper).
  Rückmeldungen zur Funktionsfähigkeit sind ausdrücklich willkommen.
- Fenster-/Tür-Überwachung: erkennt einen Kontakt nur, wenn er entweder ein klassisches
  Symcon-Systemprofil trägt (`~Window`/`~Door`, auch `.Reversed`) oder über die seit
  Symcon 9.0 neue Variablendarstellung eine Option mit der Caption "Geöffnet"/"Offen"/
  "Geschlossen" (auf einem englischen Symcon "Opened"/"Open"/"Closed") anbietet -- ohne eines von beidem lässt sich die Bedeutung von wahr/falsch nicht
  zuverlässig bestimmen und WarnHub rät nicht. Live-Fund: welcher Rohwert (true/false)
  tatsächlich "offen" bedeutet, ist **keine feste Konvention** -- Dietmars klassisches
  `~Window`-Profil sagt `true`=offen, seine neuen (Matter-basierten) Kontakte über die
  neue Variablendarstellung sagen für dieselbe Bedeutung `true`=geschlossen, genau
  umgekehrt. Die Erkennung liest deshalb immer die tatsächliche Zuordnung, statt eine
  Richtung anzunehmen.

## Lizenz

PolyForm Noncommercial 1.0.0 -- private/nicht-kommerzielle Nutzung ist frei, gewerbliche
Nutzung erfordert eine gesonderte Lizenz vom Rechteinhaber (DG65). Vollständiger Text:
[LICENSE](LICENSE). Spenden sind willkommen: [paypal.me/DietmarGureth](https://paypal.me/DietmarGureth).

## Danksagung

Gewidmet Sepp Lausch, der zeitgleich an einer eigenen Symcon-Warnmeldungs-Anbindung
arbeitet -- der freundschaftliche Wetteifer hat WarnHub sichtlich gutgetan. 😉
