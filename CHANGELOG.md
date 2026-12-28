# Changelog

Ältere Versionen: [CHANGELOG-Archiv.md](CHANGELOG-Archiv.md)

## 1.28.1 (2026-12-28)

Schutzaktionen-Suche. Anlass: Dietmars Lauf des Assistenten mit
Gerätesuche auf Privat #15338 am 28.12. (Zeitmaschine-Schritt 1076). Die
Suche hat 21 Zeilen aktiv dazugelegt, die meisten falsch: Verschattung
„Automatik …“, Automat „… gesperrt“, Z-Wave „Sicherung (lokal)“ und
„Status“, Shelly „Aktion Status“ und „Lamellenposition“. Schon unter den
20 alten Zeilen waren falsche (Z-Wave „Sicherung (RF)“). Ursache: bei
einer passenden Instanz nahm die Suche die erste schaltbare Kind-Variable,
bei einer passenden Variable jede schaltbare.

- Neu `schutzzielRang()`: Raffstore/Markise nur mit Positions-Steuerung
  (Rollladen-Darstellung 3 > Rollladen-Profil 2 > Zahl namens
  Position/Level/Höhe 1); Text, Schalter ohne Rollladen-Profil und
  Lamellen 0. Für alle Typen 0 bei Ausschluss-Wörtern in Name oder Ident
  (Automatik, gesperrt, Sperre, Sicherung, Protection, Szene, Fehler,
  Störung …). Bei einer Instanz gewinnt die Variable mit dem höchsten
  Rang.
- Bestehende aktive Zeilen mit untauglichem Ziel nennt die Suche als
  Warnung; die Liste selbst bleibt unverändert.
- Assistent: Funde kommen ausgeschaltet in die Liste
  (`schutzaktionenSuchen(false)`), der Knopf bleibt bei „gefunden =
  aktiviert“ (Dietmars Wunsch 04.09.2026).
- Gegen Privat gelesen (nur lesend, gleiche Regeln nachgebaut): die Suche
  fände genau die acht Positionssteuerungen, sieben davon steuert auch die
  Verschattung, dazu die Tesla-Aktionen wie bisher; 22 der 41 Zeilen
  würden als zweifelhaft gemeldet.
- Prüfstand `.tools/test-schutzziele.php` (28 Prüfungen, Geräte wie auf
  Privat nachgebildet), `test-assistent.php` 65, `test-discovery.php`
  bekommt Variablentypen. Gegenprobe (Ausschluss weg, erste statt beste
  Variable, Assistent aktiv, Warnung auch für ausgeschaltete Zeilen):
  10 Fehler erkannt. Alle 45 Prüfstände grün.

## 1.28.0 (2026-12-27)

Einrichtungsassistent. Kandidat aus der Umschau vom 26.12.2026 („Symcon 9.1/10.0
trimmen, neuer Assistent“), Dietmars Auftrag 27.12.: „Ja, bau den
Einrichtungsassistenten“.

- PopupAlert mit fünf Seiten (Standort, Datenquellen, Benachrichtigung,
  Schutzaktionen, Zusammenfassung), nur ab Symcon 9.1 (`IPS_GetKernelVersion`);
  Mindestversion bleibt 9.0, darunter ist das Formular unverändert. Öffnet sich
  von selbst, solange kein Standort gespeichert ist; Knopf oben im Panel
  „Standorte“.
- Regeln aus SUITE.md „Einrichtungsassistent“ umgesetzt: feste Seitenfolge;
  jede Seite merkt ihre Werte beim „Weiter“ im Attribut `WizardEntwurf`;
  Seitenskripte nur mit Feldern der eigenen Seite; UpdateFormField in den
  Seiten nur auf Text-, Zahl- und Kontrollkästchen-Felder; alle Parameter
  ausgeschrieben; kein IPS_SetProperty.
- Quellen nach Land (Nominatim, gecacht wie für Meteoalarm): DE NINA+DWD,
  AT GeoSphere+Meteoalarm, CH Alertswiss+BAFU+Meteoalarm, sonst Meteoalarm.
  Neue Instanz: genau die Empfehlung; eingerichtete Instanz: nichts wird
  abgeschaltet. Land unbekannt: Quellen bleiben wie eingestellt.
- „OK“ schreibt nur ins offene Formular, wie die Knöpfe „Standort aus Symcon“
  und „Push-Ziele suchen“ (dieser Schreibweg in die Standortliste ist auf
  Privat belegt). Standort und gefundene Fahrzeuge in EINEM Schreibvorgang
  (`mobileStandortRows()` aus `DiscoverMobileStandorte()` herausgelöst),
  vollständige Zeilen. Fester Standort unter 200 m daneben = ändern statt
  doppelt. Push-Ziele und Schutzaktionen über die vorhandenen Suchen.
- Prüfstand `.tools/test-assistent.php` (63 Prüfungen): führt die Seitenskripte
  wie Symcon aus (nur eigene Felder, fremde Variable = Fehler, exakte
  Parameterzahl), schreibt jedes UpdateFormField mit. Gegenprobe (fremde
  Variable, Doppelanlage, Quellen abschalten, Versionsweiche weg): 10 Fehler
  erkannt. Alle 44 Prüfstände grün.
- **Nicht am Gerät geprüft:** Darstellung des Assistenten in der Console und
  ob „Änderungen übernehmen“ die ausgefüllten Felder speichert (SUITE.md
  Regel 4: vor der Freigabe an einer Testinstanz prüfen).

## 1.27.0 (2026-12-27)

Regenradar. Kandidat aus der Umschau vom 26.12.2026, Dietmars Auftrag 27.12.:
„Mach mit dem Radar-Nowcast weiter“.

- Neue Quelle `regenradar` (Datenquellen > Deutschland, `QuelleRegenradar`,
  Standard aus): DWD-Radarvorhersage RV (1 km, 5 Minuten, zwei Stunden voraus)
  über Bright Sky (`api.brightsky.dev/radar`, ohne Schlüssel). Der DWD selbst
  bietet RV nur als 2,9-MB-Tar mit Binärgittern alle 5 Minuten an; Bright Sky
  liefert 3 × 3 km je Standort, rund 0,5 KB. Format live geprüft: Werte in
  0,01 mm je 5 Minuten, `source` nennt den Lauf.
- Bright Sky verlangt für `format=plain` eine komprimierte Antwort (sonst
  HTTP 400). `httpGet()` hat dafür den neuen Schalter `$compressed`
  (`CURLOPT_ENCODING ''`); alle übrigen Quellen bleiben unverändert.
- Ausgewertet werden nur die Vorhersageschritte des neuesten Laufs, je Schritt
  der Median der 9 Pixel. Grund: die Messschritte zeigten am 27.12. in
  Schleswig-Holstein Störechos (0 und 46 mm/h im Wechsel auf einem Pixel).
  Lauf älter als 30 Minuten = keine Vorhersage.
- Variablen `RegenInMinuten` (0 = regnet jetzt, -1 = trocken) und
  `NiederschlagNaechsteStunde` (`~Rainfall`) für einen Standort
  (`RegenradarStandort`, leer = erster); nur angelegt, solange die Quelle an
  ist. Kein Push dafür. Abruf gescheitert = Variablen bleiben stehen.
- Warnung nur bei Starkregen (größte gleitende Stundenmenge, DWD-Schwellen
  15/25/40 mm), für jeden Standort, festes Ereignis „Starkregen (Radar)“,
  Kategorie Starkregen, Beginn = erster Regenschritt, Ende + 10 Minuten.
  Schon gemeldet: 70 % der Mittel-Schwelle halten die Meldung.
- Standorte im selben Kilometer teilen sich einen Abruf. Abdeckung wie
  KONRAD3D (gleiches Radargitter).
- Prüfstand `.tools/test-regenradar.php` (38 Prüfungen) mit drei echten
  Bright-Sky-Antworten vom 27.12.2026 (`.tools/regenradar/`, öffentliche Orte).
  Gegenprobe (Maximum statt Median, Messschritte mitgezählt, ein Abruf je
  Standort): 13 Fehler erkannt. Alle 43 Prüfstände grün.

## 1.26.0 (2026-12-27)

Gewitterzellen im Anflug. Kandidat aus der Umschau vom 26.12.2026, Dietmars
Auftrag 27.12.: „Mach mit dem KONRAD3D-Gewitterzellen-Feature weiter“.

- Neue Quelle `konrad3d_de` (Datenquellen > Deutschland, `QuelleKonrad3d`,
  Standard aus): DWD KONRAD3D, alle 5 Minuten eine XML-Datei mit allen
  verfolgten Zellen und 12 vorhergesagten Schwerpunkten (eine Stunde). Format
  live geprüft, Datenmodell 1.7.
- Dateiname aus der Uhrzeit, keine Verzeichnisliste. Fehlt die erwartete Datei
  noch, gilt die vorige (kein Ausfall). Dieselbe Datei wird nicht zweimal
  geladen (Attribut `Konrad3dCache`, nur gewitterrelevante Zellen).
- Je Standort: Zugbahn minütlich interpoliert, Abstand = Mittelpunkt minus
  Zellradius aus der Fläche. Treffer, wenn die Zelle in der Vorhersagestunde in
  den Umkreis des Standorts kommt. Höchstens eine Zelle je Standort (die
  schwerste, bei Gleichstand die früheste), festes Ereignis „Gewitterzelle“ =
  eine Episode, schwerere Zelle = Hochstufung. Schon gemeldete Standorte
  bekommen einen größeren Umkreis, damit eine Zelle am Rand nicht flackert.
- Beginn = Ankunft im Umkreis (Countdown, Schutzaktions-Vorlauf), Ende =
  Austritt plus 10 Minuten. Schweregrad aus den Merkern: nur Blitze Minor,
  Starkregen/Böen Moderate, Hagel oder Böen ab 90 km/h Severe, großer Hagel
  oder Böen ab 118 km/h Extreme. Kategorie Hagel oder Gewitter.
- Prüfstand: test-konrad3d.php (62) mit zwei echten DWD-Dateien vom
  27.12.2026 in `.tools/konrad3d/`. Gegenprobe (Zellradius, Auswahl der
  schwersten Zelle, größerer Umkreis entfernt): 7 Fehlschläge erkannt.
  Echter Abruf und Rückfall auf die vorige Datei (HTTP 404) live geprüft.

## 1.25.1 (2026-12-27)

Falscher Beginn im aufgeklappten Text von „Alle Warnungen“. Fund der
IPSView-Sitzung auf Privat (27.12.2026): Unterzeile „ab morgen 00:00 bis
22:00 Uhr“, Detailtext derselben DWD-Karte „Beginn: 27.12. 15:53 Uhr“.

- „Beginn“ kommt jetzt aus `onset` wie Unterzeile, Countdown und Push. Bisher
  stand dort `effective`, bei DWD die Ausgabezeit der Meldung.
- Ohne `onset` steht `effective` als „Stand: … Uhr“ da, weil es je nach
  Quelle Ausgabe- oder Messzeit ist (NINA ersatzweise `sent`, Pegel, BAFU,
  BfS), kein Beginn.
- Prüfstand: test-alle-warnungen-gruppen.php um 3 Prüfungen ergänzt (16),
  Gegenprobe mit altem Verhalten: alle 3 erkannt.

## 1.25.0 (2026-12-27)

Eine Karte je Warnung in „Alle Warnungen“. Vorschlag der IPSView-Sitzung
(27.12.2026, dreimal „Sturmböen“ für Mein Standort, Kohlekasten,
Schneeflocke), Dietmars Auftrag: „Bau die Zusammenfassung doppelter
Warnungen in ‚Alle Warnungen‘“.

- `groupSameWarnings()`: gleiche Quelle, Ereignis, Überschrift, Schweregrad,
  Beginn, Ende, Handlungsempfehlung und Beschreibung = eine Karte. Die
  Unterzeile nennt alle Standorte, Entfernungen in Klammern; ein einzelner
  Standort sieht aus wie bisher.
- `data-key` bleibt der Schlüssel des ersten Standorts (fremde Skripte wie die
  IPSView-Seite „Warnungen“ lesen ihn), neu `data-keys` mit allen Schlüsseln.
  Ausblenden trifft die ganze Gruppe; ein früher je Standort ausgeblendeter
  Schlüssel blendet die Gruppe weiter aus (unter Node nachgeprüft).
- Prüfstand: neu `.tools/test-alle-warnungen-gruppen.php` (13 Prüfungen,
  Gegenprobe ohne Gruppierung: 5 erkannt); test-tiles nutzt für die
  12-Warnungen-Liste jetzt verschiedene Überschriften.

## 1.24.1 (2026-12-27)

Mobile Standorte ohne Position. Fund der IPSView-Sitzung auf Privat
(27.12.2026): zwei mobile Standorte, deren Geofency-Variablen noch nie
beschrieben wurden, standen auf 0/0 und erschienen in der Kartenkachel als
grüne Punkte im Golf von Guinea, also „keine Warnung“.

- `resolveStandortCoords()` liefert zusätzlich `known` (falsch bei 0/0).
- Abgleich: ein Standort ohne Position wird übersprungen, ebenso die
  Länderermittlung für Meteoalarm, GeoSphere, Waldbrandindex und die
  Länder-Links (keine Nominatim-Abfrage für 0/0).
- Kartenkachel: kein Punkt, stattdessen „📍 Position unbekannt: …“ unter der
  Karte; nur Standorte ohne Position = Hinweis statt leerer Karte.
- Statuszeile „Mobile Standorte“ warnt (⚠️) mit Variablen-IDs und Quelle.
- Prüfstand: neu `.tools/test-position-unbekannt.php` (12 Prüfungen,
  2 Gegenproben erkannt).

## 1.24.0 (2026-12-27)

Countdown, Schutzaktionen im Push und Ausnahmen der Ruhezeit. Ideen aus der
Umschau 26.12.2026 (Australien/Météo-France „was jetzt tun“, Kanada
„Broadcast Immediate“), Dietmars Auftrag: „Fang mit dem 10.0-Fehler an,
dann 1.24.0“.

- Countdown: der Push nennt bei später beginnenden Warnungen Beginn und
  Abstand („Beginnt 27.12.2026 16:00 (in 3 Std.).“, ab 15 Minuten Vorlauf).
  Übersicht und „Alle Warnungen“ zeigen Beginn und Ende mit Tag („ab morgen
  06:00 bis 12:00 Uhr“) statt nur der Endzeit ohne Tag; „Alle Warnungen“
  zählt im Browser live herunter (alle 30 s).
- Schutzaktionen im Push: neue und hochgestufte Warnungen nennen die
  passenden, noch nicht ausgelösten Aktionen, „jetzt“ oder mit Uhrzeit
  (Beginn minus Vorlauf). Die Prüfung, ob eine Aktion passt, steckt jetzt in
  `actionAppliesTo()` und gilt für Auslösen und Push gleich.
- Ruhezeit-Ausnahmen je Warnart (Standard aus): `RuhezeitDurchBevoelkerungsschutz`
  (NINA-Kanäle MoWaS/KATWARN/BIWAPP, Alertswiss), `RuhezeitDurchHochwasser`,
  `RuhezeitDurchRauch`. Gelten für Push und Durchsage (dort nachts die
  Tagesschwelle).
- Symcon 10.0: dort prüft Symcon die Parameterzahl von Modulfunktionen streng,
  `WHUB_GetHistory($id)` ohne `$limit` bricht mit „Wrong parameter count“ ab
  (auf Privat nachgestellt). README und Formular zeigen jetzt alle Parameter,
  z. B. `WHUB_GetWarningHistory($id, 100, 0)`.
- Prüfstand: neu `.tools/test-1-24.php` (38 Prüfungen, 3 Gegenproben erkannt)
  und `.tools/test-parameterzahl.php` (26 Prüfungen); test-tiles erwartet
  bei fremdem Datum jetzt den Tag in der Endzeit.

## 1.23.1 (2026-12-13)

Weniger Fehlermeldungen bei kurzen Aussetzern der Warnquellen. Praxis-Fund
baslerleckerli, Symcon-Forum 13.12.2026: „Meteoalarm-Feed für switzerland
nicht erreichbar“ rund 120-mal in zwei Tagen, etwa alle 10 Minuten.

- Meteoalarm, BAFU, SED und Alertswiss melden einen fehlgeschlagenen Abruf
  nur noch im Debug. Ins Meldungslog kommt er erst nach einer Stunde Ausfall
  am Stück, dann höchstens alle 6 Stunden, mit Beginn des Ausfalls. Ein
  erfolgreicher Abruf setzt das zurück. Neues Attribut `QuellAusfall`.
- Meteoalarm-Abruf mit 30 s statt 20 s Zeitlimit (Schweizer Feed über 1 MB).
- Typ-Spalte der Konsole: „WarnHub Warnmeldungen“ (Verbundregel 24.11.2026).
- Prüfstand: neu `.tools/test-quellausfall.php` (12 Prüfungen, 2 Gegenproben
  erkannt); test-locale prüft den lesbaren Typnamen.

## 1.23.0 (2026-11-22)

Durchsage auf HomePods. Anfrage aus der Sitzung „AirPlay-Steuerung“,
Dietmars Freigabe: „Ja, bau es, nachts nur Extrem“.

- Neuer Zieltyp „Durchsage (HomePod)“: „Push-Ziele suchen“ findet Instanzen
  des Moduls AirPlay-Steuerung (nur exakte GUID). Sie starten inaktiv.
- Versand über `AIRP_SayAsync($id, $text, -1, $gong)` (ab AirPlay 0.7.0).
  Kehrt sofort zurück, der Abruf wartet nicht auf den Lautsprecher.
  „Eingereiht“ zählt als zugestellt.
- Neue Eigenschaften: `DurchsageMinSeverity` (Standard Severe),
  `DurchsageNachtMinSeverity` (Standard Extreme, „Nie“ = 5),
  `DurchsageGong` (an), `DurchsageEntwarnung` (aus).
  - Nachts gilt die strengere der beiden Schwellen, im Zeitfenster der
    Ruhezeit, auch wenn die Ruhezeit für Pushes aus ist.
- Eigener Sprechtext: Schwere, Standorte („Zuhause und Tesla“), Ereignis,
  Zeitraum („Von 16 Uhr bis morgen 9 Uhr“). Handlungsempfehlung nur bei
  Extrem, ohne Beschreibung. Emojis, Links und `{}` (AirPlay-Platzhalter)
  entfernt, höchstens 900 Zeichen.
- Push-Regeln gelten mit: einmal je Warnung, Hochstufung erneut, Bündelung,
  „Push nur an“-Filter, Pause, Benachrichtigung aus. Sammelmeldung,
  Fensterkontakt- und Rückstellungs-Hinweise werden nicht gesprochen.
- Testbenachrichtigung spricht auch auf aktiven HomePods.
- Prüfstand: neu `.tools/test-durchsage.php` (45 Prüfungen, 3 Gegenproben
  alle erkannt).

## 1.22.0 (2026-11-21)

Schutzaktions-Zustand für andere Module. Abgestimmt mit der Sitzung
„Verschattung“ (Beschattungsmodul, DG65-Toolkit-Kandidat). Den Bau hat
Dietmar dort freigegeben („Ja, bauen lassen“).

- Neu: `WHUB_GetProtectionState()`, Vertrag „protection“ 1.0, rein lesend.
  - Je Schutzaktion: Zielobjekte (Variable, deren Instanz, Zustandsvariable,
    Skript), Kategorien, `active` (hat für eine noch laufende Warnung
    ausgelöst) und `activeEpisodes` mit Standort, standortKey, Ereignis,
    Code und Ende.
  - `neverFired` (angelegt, aber nie ausgelöst) wird ausdrücklich von
    „nicht aktiv“ getrennt. `lastFiredAt`/`lastTrigger` gelten auch nach
    Ende der Warnung.
  - `autoRestore` zeigt eine ausstehende Rückstellung nach der eigenen
    Wetterstation mit frühestem Zeitpunkt. `leadTimeMinutes` ist der Vorlauf.
- Neues Attribut `SchutzaktionLetzteAusloesung`: die letzte Auslösung je
  Aktion, über Name, Typ und Ziel geschlüsselt, damit Umsortieren der Zeilen
  nichts vertauscht. `FiredActions` wird ja mit der Episode geleert.
- Prüfstand: neu `.tools/test-protection.php` (20 Prüfungen, 5 Gegenproben
  alle erkannt).

## 1.21.1 (2026-11-20)

Ein Alarm für Autos zuhause (Dietmars Wunsch 20.11.2026: „Wenn die Autos
zuhause oder z. B. 1 km von zuhause entfernt sind, genügt ein Alarm“).

- Neu: Einstellung „Ein Alarm, wenn mobil näher als (km)“ im Bereich
  Standorte. Standard 1 km, 0 = aus.
  - Steht ein mobiler Standort (Live-Position, z. B. Tesla über Tessie) so
    nah am nächstgelegenen festen Standort, wird er aus dem Push genommen,
    sobald der feste Standort im selben Abruf dieselbe Warnung hat
    (gleiche Quelle und gleiches Ereignis). Das gilt auch für Entwarnungen.
  - Hat der feste Standort die Warnung nicht (z. B. eigene
    Schweregrad-Schwelle), bekommt das Auto weiter seinen Alarm.
  - Historie, Episoden, Schutzaktionen und Vertrag bleiben je Standort
    unverändert.
- Ergänzt die Bündelung aus 1.21.0, die nur bei wortgleicher Meldung griff.
  Ein Auto im Nachbarort bekommt oft eine eigene DWD-Meldung mit anderem
  Gültigkeitsende.
- Live-Kontrolle Privat 20.11.: Seit dem Update auf 1.21.0 gab es keine
  wiederholten Pushes mehr. Die Einträge am 18.11. bis 23:01 Uhr stammen
  noch von 1.20.1 (ohne Vertragsfelder).
- Prüfstand: `test-push-flut.php` jetzt 45 Prüfungen. Gegenproben erkannt;
  eine überflüssige 0/0-Abfrage ist dabei herausgefallen.

## 1.21.0 (2026-11-18)

Push-Flut behoben, Ruhezeit, gebündelte Pushes -- und der Warnungs-Vertrag
1.0 für Skripte und andere Module (erster Abnehmer FrigateHub).

**Push-Flut, Live-Fund auf Dietmars Anlage, 18.11.2026.** STURMBÖEN wurde
zwischen 0 und 5 Uhr bei jeder Prüfung (alle 10 Minuten) erneut gepusht: an
drei Standorte am selben Ort, je an zwei Ziele. Das tägliche Push-Limit der
Anlage (250, Notification Control) war damit erschöpft, auch andere
Module kamen nicht mehr durch (Hinweis der EMS-Sitzung).

- Fix: Lagen für dieselbe Episode zwei DWD-Warnungen gleichzeitig vor (eine
  jetzt, eine später mit Lücke), verkürzte die eine das gemerkte Ende. Die
  andere galt dann als "neu nach Lücke", bei jedem Abruf. Eine echte Lücke
  verlangt jetzt, dass die gemerkte Warnung schon abgelaufen ist.
  Schweregrad und Ende der Episode kommen am Ende des Abrufs aus allen ihren
  Warnungen (höchster Schweregrad, spätestes Ende). Die schwerste Warnung
  wird zuerst behandelt, deshalb gibt es auch kein Hochstufen-Pingpong bei
  gleichzeitig Moderate und Severe.
- Neu: Dieselbe Meldung für mehrere Standorte mit denselben Push-Zielen geht
  als **ein** Push mit allen Standortnamen raus. Historie und Episoden
  bleiben je Standort. Pushes werden dafür gesammelt und am Ende des Abrufs
  verschickt.
- Neu: **Ruhezeit** (Bereich "Benachrichtigung", Standard aus).
  - Zeitfenster in vollen Stunden, auch über Mitternacht, Standard 22 bis 7 Uhr.
  - Nachts werden nur Meldungen ab einem Schweregrad gepusht, Standard
    Severe (Dietmars Wahl).
  - Leichtere Warnungen werden für eine Sammelmeldung nach der Ruhezeit
    gemerkt. Sie nennt nur noch aktive Warnungen. Gemerkte Warnungen, die
    nachts entwarnt werden, fallen weg.
  - Leichtere Entwarnungen, Fenster-Meldungen und Rückstellungs-Hinweise
    bleiben nachts still. Ein offenes Fenster wird nach der Ruhezeit
    gemeldet, falls es noch offen ist.
  - Einen lautlosen Symcon-Push gibt es nicht (paresy, Forum 2016), deshalb
    wird zurückgehalten statt leise zugestellt.
- Neu: Ton-Auswahl "Standardton des Handys" (leerer Ton-Name), meist leiser
  als "alarm". Voreinstellung bleibt "alarm".
- Prüfstand: neu `.tools/test-push-flut.php` (35 Prüfungen, 8 Gegenproben
  alle erkannt). `test-warning-episodes` und `test-fensterkontakte` erwarten
  jetzt gebündelte Pushes und eine andere Reihenfolge.

**Warnungs-Vertrag 1.0.** Erster Abnehmer ist FrigateHub
(Selbstkalibrierung der Umweltbeobachtung, Konzept 9.1, abgestimmt
10.11.2026). Alles additiv, bestehende Felder bleiben.

- Neu: `contractVersion` "1.0" und ein Standort-Katalog `standorte` in
  `WHUB_GetActiveWarnings()`. Neue Funktion
  `WHUB_GetWarningHistory($id, $limit, $sinceTs)` mit derselben Hülle.
  `WHUB_GetHistory()` bleibt eine reine Liste, weil Skripte daran hängen.
- Neu: Gefahrencode `hazard` je Warnung (frost, ice, snow, wind,
  thunderstorm, heavy_rain, hail, heat, fog, flood, smoke, other). Er ist
  feiner als `category`, die Glätte und Schnee zusammenfasst und Frost und
  Nebel unter "sonstige" führt. Herkunft:
  - DWD-eventCode GROUP, live geprüft: FROST, FOG; Glätte geht vor FROST;
  - GeoSphere-Warntyp: Glatteis = ice, Kälte = frost;
  - Meteoalarm-Warntyp, Snow-ice entscheidet dann der Ereignisname;
  - fester Code der eigenen Quellen;
  - sonst Stichwörter Deutsch/Englisch, Rauch vor Wind, Sturmflut vor Sturm.
- Neu: `onsetTs`/`expiresTs` (Unix) und `onset` je aktiver Warnung,
  `onsetTs`/`expiresTs`/`hazard`/`standortKey` je Historien-Eintrag.
- Neu: Historien-Art `ende` (`endReason` expired/gone). Bisher verschwanden
  still abgelaufene Episoden, also der Normalfall, ohne Spur aus dem Verlauf.
  Der gemerkte Episoden-Eintrag (SeenWarnings) trägt dafür jetzt Ereignis,
  Standort, Quelle und Code. Einträge aus älteren Versionen werden beim
  nächsten Treffer ergänzt und enden ohne Phantom-Eintrag.
- Neu: fester `standortKey` je Standortzeile (Attribut StandortKeys).
  - Zuordnung zuerst über den Namen, dann über Koordinaten,
    Live-Variablen oder Ortsname; Umbenennen behält den Schlüssel.
  - `isSystemLocation`: der feste Standort, der dem Symcon-Standort am
    nächsten liegt, höchstens 1 km entfernt.
- Fix: Fiel eine Quelle beim Abruf aus, verschwanden ihre Warnungen aus
  dem Merkspeicher. Nach der Störung wurde dieselbe Warnung erneut gepusht,
  eine Schutzaktion konnte ein zweites Mal auslösen. Jetzt merkt sich jeder
  Poll, welche Quelle einen Abruffehler hatte. Deren fehlende Warnungen
  gelten als unbekannt, nicht als beendet, höchstens 6 Stunden lang;
  abgelaufene enden trotzdem.
- Prüfstand: neu `.tools/test-vertrag.php` mit 78 Prüfungen. 15
  Gegenproben, bei denen absichtlich Fehler eingebaut werden, werden alle
  erkannt.

## 1.20.1 (2026-11-09)

Nachschliff der Zweisprachigkeit nach den neuen Verbund-Regeln (SUITE.md
Punkt 9, Auftrag Dietmar 05.11.2026). Dabei zwei echte Fehler in der
Kategorie-Zuordnung der Schutzaktionen gefunden:

- Fix Schutzaktionen, Kategorie "Schnee": das Stichwort "eis" traf als
  Teiltext jedes Wort mit "eis" -- "Landkreis", "Hinweis",
  "Ortsdosisleistung". Die BfS-Strahlungswarnung ("Erhöhte
  Ortsdosisleistung") und NINA-Meldungen wie "Großbrand im Landkreis X"
  zählten damit als "Schnee"; eine Schutzaktion mit Haken bei "Schnee"
  hätte bei Strahlung ausgelöst. "eis" gilt jetzt nur am Wortanfang
  (Eisglätte, Eisregen; "Glatteis" hat ein eigenes Stichwort). Im Probelauf
  gegen die Texte aller eigenen Quellen gefunden, nicht im Forum.
- Fix Meteoalarm: die Ereignisnamen sind englisch und frei ("moderate wind
  warning", "gale-force gusts", "frost") und trafen kein deutsches
  Stichwort -- Meteoalarm-Warnungen zählten immer als "sonstige", eine
  Sturm-Schutzaktion mit Kategorie-Haken löste bei Meteoalarm nie aus. Das
  traf vor allem Schweizer Standorte, für die Meteoalarm die einzige
  Sturmquelle ist. Die Kategorie kommt jetzt aus dem genormten
  Meteoalarm-Warntyp im Titel (Wind, Thunderstorm, Rain/Rain-flood/Flooding,
  Snow-ice, High-temperature; Fog/Low-temperature/Coastalevent u. a. =
  sonstige), live geprüft an zehn Länder-Feeds.
- Eigene Quellen (Pegel, BfS, Wetterstation, BAFU, SED, Waldbrand, Ozon,
  Hagel-Signalbox, GeoSphere je Warntyp) setzen ihre Kategorie jetzt selbst
  (Feld `category` der Warnung) -- mit genau der Zuordnung, die die
  Stichwortsuche bisher aus ihren deutschen Texten ergab, außer BfS
  (jetzt "sonstige" statt fälschlich "Schnee"). Damit hängt keine Logik
  mehr am Anzeigetext, und ihre Texte (Ereignis, Überschrift,
  Beschreibung, Stufenbezeichnungen) sind übersetzt. Auf deutschen Systemen
  bleiben die Texte wortgleich, laufende Warnungen behalten ihre Episode.
  Fremdtexte (NINA, DWD, Alertswiss) laufen weiter über die Stichwörter.
- Objektbaum-Suchen auf einem englischen Symcon: Fensterkontakte über die
  Variablendarstellung erkennen jetzt auch "Opened"/"Open"/"Closed" (bisher
  nur deutsche Optionstexte -- auf Englisch fand die Suche keinen Kontakt),
  Tessie-Position "Location – Latitude/Longitude", Tessie-Zustand
  "DoorState" mit "TrunkRear" für die Kofferraum-Sicherheitsprüfung,
  englische Aktor-Namen (Awning, Siren, Close windows, Tailgate, Venetian
  blind).
- Ganze Sätze statt geklebter Satzteile in den Statuszeilen (Push-Ziele,
  Systemstandort, Wetterstation, mobile Standorte, Version).
- README.en.md ist jetzt die vollständige englische Fassung.
- Prüfstände: neu `.tools/test-kategorien.php` (33); `test-locale.php`
  prüft zusätzlich "kein deutscher Text mehr im Code" (Ausnahmen nur
  Kennungen, Suchwörter für fremde Namen, Adressen, Debug) und
  "keine ungenutzten Einträge in locale.json"; `test-fensterkontakte.php`
  +3 englische Fälle.

## 1.20.0 (2026-11-04)

- Neu: **WarnHub spricht Englisch.** Formular, Rückmeldungen der Knöpfe,
  Statuszeilen, Push-Texte, Kacheln, Variablennamen und Log-Meldungen
  folgen der Sprache des Symcon-Systems. Nach Verbund-Regel (SUITE.md
  Punkt 9, wie RoboHub 0.35): Quelltexte im Code englisch über
  `$this->Translate()`, die deutsche Fassung in `WarnHub/locale.json`
  (rund 400 Einträge) -- deutsche Systeme sehen dieselben Texte wie bisher.
  Die **Warnungen selbst bleiben in der Sprache ihrer Quelle** (NINA, DWD
  und die übrigen deutschen/Schweizer Behörden deutsch, Meteoalarm
  englisch), ebenso WarnHubs Texte zu Pegel, Strahlung, Waldbrand, Ozon,
  Erdbeben und eigener Wetterstation: an Ereignis und Überschrift hängt die
  Kategorie-Erkennung der Schutzaktionen. Kennungen (Idents, Property-Namen,
  Kategorie-Schlüssel, Suchwörter) bleiben deutsch. Neu `README.en.md`.
  Prüfstand `.tools/test-locale.php`: jeder `Translate()`-Text hat eine
  deutsche Fassung, Platzhalter stimmen überein, Formular/Kacheln/
  Statuszeilen/Push im englischen Modus ohne deutsche Reste, auf Deutsch
  unverändert. Alle übrigen Prüfstände übersetzen über dieselbe Tabelle
  (`WHUB_SPRACHE=en` für Englisch).
- "Neu"-Panel nach der Verbund-Konvention `NEWS_VERSIONS` (Referenz
  NRGDashboard): zeigt genau die Versionen seit der zuletzt bestätigten,
  gruppiert nach Version, und merkt beim Bestätigen die installierte
  Bibliotheksversion. Die bisherige, seit der Erstversion gewachsene Liste
  mit 80 Zeilen entfällt (Geschichte im CHANGELOG); Einträge ab 1.18.0.
- Fix Ozon (Umweltbundesamt): wie beim Waldbrandindex in 1.19.1 lud WarnHub
  Stationsliste und Messwerte bei jeder Prüfung neu und meldete jeden
  Aussetzer als Fehler (Praxis-Fund baslerleckerli, Symcon-Forum,
  04.11.2026: beide UBA-Meldungen zusammen 9-mal in 24 Stunden). Jetzt
  allgemeiner Zwischenspeicher `cachedSourceData()` (Attribut `UbaCache`):
  Stationsliste höchstens wöchentlich neu, Messwerte höchstens alle
  20 Minuten; bei einem Aussetzer gilt der Stand weiter (Stationsliste
  unbegrenzt, Messwerte höchstens 3 Stunden, älter wäre keine aktuelle
  Belastung mehr). Fehlermeldung höchstens alle 6 Stunden. Prüfungen in
  `.tools/test-ozon-de.php` (+13).

## 1.19.1 (2026-11-02)

- Fix Waldbrandgefahrenindex (DWD): ein zeitweiser Aussetzer von
  opendata.dwd.de erschien bei jeder Prüfung als Fehler
  "fetchWaldbrandDe: WBI-Stationsliste (opendata.dwd.de) nicht erreichbar"
  (Praxis-Fund baslerleckerli, Symcon-Forum, 02.11.2026; die Datei war zur
  selben Zeit von hier aus abrufbar, 3x HTTP 200). Ursache: WarnHub lud die
  Stationsliste (484 Stationen, ~97 KB, ändert sich praktisch nie) bei
  JEDER Prüfung neu, im Standardtakt also ~144-mal am Tag, und meldete
  jeden Aussetzer. Jetzt Zwischenspeicher im Attribut `WbiCache`:
  Stationsliste höchstens alle 7 Tage neu, Tageswert je Station höchstens
  alle 6 Stunden. Schlägt ein Abruf fehl, gilt der gespeicherte Stand
  weiter (die Altersgrenze von 1.18.2 greift trotzdem, sie hängt am Datum
  des Werts). Eine Fehlermeldung kommt nur noch, wenn es noch nie eine
  Liste gab, und dann höchstens alle 6 Stunden. Zeitlimit beider Abrufe
  15 -> 30 s (wie die DWD-Warnungen). Zusätzlich wird erst nach deutschen
  Standorten gefiltert und nur dann überhaupt etwas geladen.
  Prüfungen in `.tools/test-waldbrand-de.php` (+16).

## 1.19.0 (2026-10-30)

- Neu: **"🪟 Formular: Aufbau"** (Verbund-Konvention SUITE.md 3a, Dietmar
  29.10.2026, Referenz Batteriewächter). Neues Panel unten vor dem
  Forum-Hinweis, standardmäßig eingeklappt: je Fachbereich (Standorte,
  Datenquellen, Benachrichtigung, Schutzaktionen, Fenster-/Tür-Überwachung,
  Prüfung & Status) wählt der Nutzer "Aufgeklappt", "Zugeklappt" oder
  "🙈 Ausgeblendet" und eine Position 1-99. Kein Haken = Standard (der
  bisherige, per Klick gemerkte Zustand bleibt). Ausgeblendet heißt
  `visible: false`, nie weglassen -- die Werte des Bereichs bleiben beim
  "Übernehmen" erhalten und wirken weiter. Unbekannte Schlüssel fallen auf
  Standard zurück, neue Panels erscheinen automatisch. Knopf "↩️ Auf
  Standard zurücksetzen" (`WHUB_ResetFormLayout`) setzt nur die Liste
  zurück, gespeichert wird erst mit "Übernehmen". Property `FormLayout`.
  Die festen Panels oben (Wozu, Neu, Doku) und unten (Forum, Über dieses
  Modul) sind nicht wählbar. Prüfungen in `.tools/test-form.php`
  (Reihenfolge, Zustand, `visible:false`, Rückfall, Vorrang, Reset).

## 1.18.2 (2026-10-24)

Drei Punkte aus einer Rückmeldung von baslerleckerli (Symcon-Forum,
24.10.2026, Standorte in BL/BS und Rheinfelden Baden, Sturmwochenende):

- Fix Schweiz: **Alertswiss ersetzte seit 1.16.0 Meteoalarm** für Schweizer
  Standorte -- Alertswiss (BABS) ist aber Zivilschutz (Feuerverbot,
  Trockenheit, Sperrungen) und führt die MeteoSchweiz-Wetterwarnungen NICHT.
  Live 24.10.2026: Meteoalarm-CH "Gale force wind" für Basel/Oberes
  Baselbiet, Alertswiss zugleich ohne eine einzige Wetterwarnung. Ein
  Schweizer Standort mit Alertswiss verlor dadurch die Sturmwarnung des
  eigenen Wetterdienstes, bekam aber die deutschen DWD-Warnungen der
  Grenzgemeinden über den Umkreis. Alertswiss ergänzt Meteoalarm jetzt nur
  noch; die Übernahme-Regel gilt weiter für Österreich (GeoSphere) und
  Deutschland (NINA/DWD), die beide Wetter mitliefern. Formular-Hinweis,
  README und Tests entsprechend berichtigt -- die 1.16.0-Begründung "analog
  zur DWD-/GeoSphere-Anbindung" war falsch, weil Alertswiss kein
  Wetterdienst ist.
- Fix Waldbrandgefahrenindex (DWD): außerhalb der Waldbrandsaison (DWD
  rechnet etwa März bis September/Oktober) bleibt die "recent"-Stationsdatei
  beim letzten Saisonwert stehen, wird aber täglich neu erzeugt. WarnHub
  nahm den letzten Wert ohne Altersprüfung -- Station Rheinfelden (4175)
  endete am 24.09.2026 mit Stufe 4 und stand einen Monat später noch als
  aktive "Waldbrandgefahr" in der Kachel. Ein Stationswert älter als 3 Tage
  gilt jetzt als veraltet (`wbiReadingIsCurrent()`, Tests in
  `.tools/test-waldbrand-de.php`).
- Kacheln: Umkreis-Treffer zeigen die Entfernung ("Home BL · 8 km entfernt
  · bis 18:00 Uhr"). Die Sturmböen für Home BL waren die DWD-Warnung für
  Rheinfelden (Baden) 8 km weiter, über den eingestellten Umkreis getroffen
  -- in der Kachel sah das aus wie eine Warnung für den Standort selbst
  ("In Alertswiss ist nichts"). Bei Standort in der Warnfläche (0 km) und
  beim Meteoalarm-Namensabgleich (keine Entfernung) ändert sich nichts.

## 1.18.1 (2026-10-23)

- Fix: war **Meteoalarm zusätzlich zu NINA/DWD** aktiv, erschien eine
  DWD-Warnung für deutsche Standorte zweimal -- einmal deutsch ("Sturmböen",
  aus NINA/DWD) und einmal englisch ("Gale-Force Gusts", aus dem
  Meteoalarm-Deutschland-Feed). Der Feed reicht genau die DWD-Warnungen
  weiter, nur mit englischem Ereignisnamen -- für den Episoden-Schlüssel
  (Quelle+Ereignis+Standort) also eine zweite Meldung, keine Dublette.
  Deutschland übernehmen jetzt NINA bzw. die direkte DWD-Anbindung
  automatisch von Meteoalarm, sobald eine davon aktiv ist -- wie schon
  Österreich (GeoSphere Austria) und die Schweiz (Alertswiss). Meteoalarm
  bleibt für Standorte im übrigen Europa unverändert. Live gegen den Feed
  geprüft: Kreis Osterholz, "gale-force gusts", gültig bis 02:00 UTC =
  04:00 Uhr MESZ, exakt die Kachel des Anwenders. Praxis-Fund hbraun,
  Symcon-Forum, 23.10.2026. Die Länderauswahl ist jetzt eine eigene,
  netzfreie Funktion (`meteoalarmSlugsForStandorte()`) mit Prüfungen in
  `.tools/test-meteoalarm.php`.

## 1.18.0 (2026-10-17)

- Neu: **Alarmtyp "💨 Rauch/Gefahrstoffe"** und **Aktionstyp "Variable auf
  Wert setzen"** (Praxis-Wunsch mike256, Symcon-Forum, 17.10.2026: bei einer
  NINA-Meldung wie "Rauchgase, Fenster schließen" die Stufe der
  Wohnraumlüftung auf 0 setzen). Bisher gab es dafür keine Kategorie:
  Rauch-Meldungen landeten in "sonstige", und "keine Kategorie angekreuzt"
  heißt "jede Warnung" -- die Lüftung wäre bei jedem Sturm ausgegangen.
  - Neues Kästchen "💨 Rauch/Gefahrstoffe" bei den Schutzaktionen und der
    Fenster-/Tür-Überwachung, plus eigener Test-Knopf. Erkannt wird über
    Stichwörter in Meldungsart und Überschrift: rauch (deckt Rauchgase,
    Rauchentwicklung), brandgas, gefahrstoff, schadstoff, gasaustritt,
    gaswolke, chemieunfall, chemikalien, giftig. "Brand"/"Großbrand" allein
    bewusst nicht -- ein fernes Feuer ohne Rauchgefahr soll z. B. keine Lüftung
    abschalten. Das Stichwort steht in der Reihenfolge VOR den übrigen,
    weil das Schnee-Stichwort "eis" in Wörtern wie "Hinweis" steckt und eine
    Rauch-Meldung sonst wegnähme. Die Stichwörter sind aus dem Beispiel des
    Anwenders und allgemeinem Meldungsvokabular gewählt, NICHT an echten
    NINA-Meldungen geprüft (zum Zeitpunkt lag keine passende vor) --
    Rückmeldung mit echten Überschriften willkommen.
  - Aktionstyp "Variable auf Wert setzen (z. B. Lüftung aus)": Ziel-Variable
    plus Zielwert, sonst nichts. Bisher ging das nur über den Typ
    "Raffstore/Markise/Garagentor" oder ein Skript. WarnHub stellt den Wert
    nach einer Entwarnung NICHT zurück (wie bei allen Schutzaktionen, außer
    der Wetterstations-Rückstellung).
  - Gespeicherte Zeilen aus älteren Versionen haben kein Rauch-Kästchen und
    gelten dort als nicht angekreuzt -- bestehendes Verhalten bleibt gleich.
- Intern: `IPS_LogMessage` kommt im Quelltext nicht mehr vor, auch nicht im
  Kommentar (SUITE.md Store-Review-Checkliste Punkt 15, Prüfung in
  `.tools/test-form.php`); der Code nutzte schon `$this->LogMessage()`.
- Test: neuer Prüfstand `.tools/test-kategorie-rauch.php` (16 Prüfungen:
  Klassifikation, Ende zu Ende "Lüftung auf 0 nur bei Rauch");
  `.tools/test-form.php` auf 99 Prüfungen.

## 1.17.3 (2026-10-05)

- Fix Notification Control, zweiter Anlauf: 1.17.2 rief je eindeutigem
  Konfigurator einmal auf. Ein Gerät, das bei MEHREREN Konfiguratoren aktiv
  ist (typisch: dasselbe Handy bei Kachel-Visualisierung, IPSView und
  WebFront), bekam so weiter je Konfigurator eine Kopie -- Rückmeldung
  baslerleckerli, Symcon-Forum, 05.10.2026: je Meldung 3 Kopien auf der
  Symcon-App, 3 auf Visu und 4 auf IPSView, genau die Zahl der aktiven
  Konfiguratoren seiner Geräte. Jetzt werden so wenige Konfiguratoren
  angestoßen wie nötig, damit jedes Gerät mindestens einmal erreicht wird
  (Greedy: zuerst der Konfigurator mit den meisten noch nicht erreichten
  Geräten, bei Gleichstand die kleinste ID). Schlägt ein Aufruf fehl,
  springt ein anderer Konfigurator für die offenen Geräte ein. Bei der
  echten Geräteliste von Dietmars System (12 Geräte, 9 davon aktiv) sind
  das 6 Aufrufe statt 12, und jedes Gerät wird genau einmal erreicht.
  Wie bei 1.17.2 stützt sich das darauf, dass ein Push an einen
  Konfigurator allen seinen Geräten gilt (Verhalten von
  `WFC_PushNotification`, Geräte-ID als Zieladresse lieferte `false`); die
  tatsächliche Zustellzahl je Gerät ist nicht gemessen. Test:
  `.tools/test-notification-control-push.php` auf 30 Prüfungen.

## 1.17.2 (2026-10-04)

- Alertswiss: **flächige Meldungen gelten nur noch für Standorte IN der
  Fläche.** Alertswiss liefert zwei Meldungsarten ohne eigenes Kennzeichen:
  flächige (kantonal/regional, z. B. "Gesamter Kanton Solothurn",
  Waldbrandgefahr, Feuerverbot, Trockenheit) und örtliche (Fels-/
  Bergsturz, Strassensperrung, Grossveranstaltung). Live-Feed 04.10.2026
  (14 Meldungen): flächige Meldungen haben 14-114 km Diagonale, örtliche
  0,5-6 km. Ab 10 km Diagonale (`ALERTSWISS_FLAECHIG_AB_KM`) zählt jetzt nur
  noch "Standort liegt in der Fläche"; der Umkreis des Standorts gilt dort
  nicht mehr. Vorher bekam ein Standort in Basel auch die Solothurner
  Kantonsmeldung, nur weil der Kanton in Umkreisnähe beginnt -- bei mehreren
  Standorten in Grenznähe wiederholte sich dieselbe Meldung je Standort.
  Örtliche Meldungen behalten den Umkreis. Keine neue Einstellung und keine
  Kantonseingabe nötig. Gegen den echten Feed geprüft (Umkreis 15 km): Basel,
  Liestal und Aesch (BL) bekommen je eine Meldung weniger, Solothurn und
  Chur ihre eigene weiterhin. Der Landesweit-Näherungskreis zählt nicht als
  flächig. Anfrage baslerleckerli, Symcon-Forum, 04.10.2026.
- Fix Notification Control: `NC_PushNotification` gilt wie
  `WFC_PushNotification` allen Geräten eines Konfigurators gleichzeitig.
  1.17.0/1.17.1 riefen es aber je Gerät UND Konfigurator auf -- jedes Gerät
  bekam so viele Kopien, wie Geräte denselben Konfigurator teilen. Jetzt
  genau EIN Aufruf je eindeutigem aktivem Konfigurator. Die Annahme "ein
  Push gilt allen Geräten des Konfigurators" stützt sich auf das Verhalten
  von `WFC_PushNotification` und den Befund, dass die Geräte-ID als
  Zieladresse `false` lieferte; die Zustellzahl je Gerät ist nicht gemessen.
  Rückmeldung baslerleckerli.
- Test: `.tools/test-alertswiss-ch.php` auf 42 Prüfungen erweitert (flächig
  vs. örtlich, Abgleich im `processWarnings()`),
  `.tools/test-notification-control-push.php` auf 26.

## 1.17.1 (2026-10-02)

- Fix: die Suche nach der Notification-Control-Instanz (neu in 1.17.0)
  fand sie bei einem Anwender nicht, obwohl die Kerninstanz vorhanden war
  (Praxis-Fund tomfes, Symcon-Forum, 02.10.2026, Instanz #25900). Welcher
  der beiden bisherigen Wege dort scheiterte (exakte GUID bzw. Modulliste),
  ließ sich nicht klären -- die Suche prüft deshalb jetzt zusätzlich alle
  Instanzen nach Modulname "Notification Control" bzw. Präfix "NC",
  unabhängig von GUID und Modulliste. Dabei behoben: der Namens-Rückfall
  suchte nur nach "notification" und hätte damit auch das Store-Modul
  "Notification/Benachrichtigung" mit der Kerninstanz verwechseln können.
  Die Meldung "keine Push-Ziele gefunden" nennt Notification Control jetzt
  ebenfalls. Test: `.tools/test-notification-control-push.php` auf 24
  Prüfungen erweitert.

## 1.17.0 (2026-10-01)

- Neu: **Notification Control als sechster Push-Kanal.** Praxis-Fund
  tomfes (Symcon-Forum, 01.10.2026): ein Gerät, das nur über die
  IPSView-App eingeloggt ist, kann bei KEINER WebFront- oder Kachel-
  Visualisierung-Instanz als Konfigurator eingetragen sein --
  `WFC_PushNotification`/`VISU_PostNotificationEx` (WarnHubs bisherige
  Push-Kanäle) erreichen so ein Gerät strukturell nie, unabhängig davon,
  welche WebFront-Zeile aktiviert ist. Notification Control verwaltet
  Geräte dagegen unabhängig vom Konfigurator-Typ.
  "🔎 Push-Ziele suchen" findet eine vorhandene Notification-Control-
  Instanz jetzt automatisch (Typ "Notification Control" in der
  Push-Ziele-Tabelle). Push geht an jedes Gerät mit mindestens einem
  aktiven Konfigurator -- bei mehreren aktiven Konfiguratoren je Gerät
  (WebFront UND Kachel-Visualisierung UND IPSView gleichzeitig möglich)
  bewusst einmal je Konfigurator, da Notification Control keine
  geräteweite Sammeladresse kennt.
  `NC_GetDevices()`/`NC_PushNotification()` sind offiziell UNDOKUMENTIERT
  (kein Eintrag in der Symcon-Modulreferenz) -- live gegen eine echte
  Instanz getestet (01.10.2026, 12 echte Geräte, echter Testpush).
  Wichtiger Live-Fund dabei: der zweite Parameter von
  `NC_PushNotification()` ist die Konfigurator-Instanz-ID aus der
  Geräte-eigenen `Visualizations`-Zuordnung, NICHT die geräteeigene `ID`
  (Letztere lieferte im Test `false`); die Rückgabe ist außerdem keine
  Bool, sondern eine Benachrichtigungs-ID bei Erfolg -- Erfolgsprüfung
  deshalb `!== false`, nie `=== true`.
- Test: neuer Prüfstand `.tools/test-notification-control-push.php` (20
  Prüfungen, u. a. mit der wörtlichen, anonymisierten Geräteliste aus dem
  Live-Test); `.tools/test-discovery.php` um die neue Discovery-Erkennung
  erweitert.

## 1.16.0 (2026-09-22)

- Neu: **Alertswiss** (alert.swiss, Bundesamt für Bevölkerungsschutz BABS)
  als weitere Schweizer Datenquelle -- das Schweizer Pendant zu NINA:
  kantonale Feuerverbote, Waldbrand, Trockenheit, Fels-/Bergsturz und
  weitere Zivilschutz-Meldungen, nicht nur Wetter. Anders als Meteoalarm
  liefert der Feed echte Polygon-/Kreis-Geometrie je Meldung -- Abgleich
  läuft koordinatengenau über das bestehende Umkreis-Matching, kein
  Namensabgleich. Ist die Quelle aktiv, übernimmt sie Schweizer Standorte
  automatisch von Meteoalarm (analog zur direkten DWD-/GeoSphere-Austria-
  Anbindung). Endpunkt live geprüft 22.09.2026 (15 aktive Meldungen);
  `technicalTestAlert`/`testAlert` (CAP status=Test/Exercise-Äquivalent,
  im Feed real als dauerhafter "Cap Test Event" vorhanden) wird von Anfang
  an gefiltert. Die Quelle liefert kein Gültig-bis-Datum -- eine aus dem
  Feed verschwundene Meldung räumt sich wie bei BAFU/SED über das
  bestehende Verfahren automatisch auf. Landesweite Meldungen ohne eigene
  Geometrie (Feld `nationWide`) bekommen einen groben Kreis über die ganze
  Schweiz statt verworfen zu werden -- dieser Zweig ist mangels
  Live-Beispiel ausdrücklich ungetestet, Rückmeldungen willkommen.
  Anfrage baslerleckerli, Symcon-Forum, 22.09.2026.
- Test: neuer Prüfstand `.tools/test-alertswiss-ch.php` (echte Feed-Struktur
  als Fixture, inkl. Testalarm-Filterung, Polygon-/Kreis-Parsing,
  Meteoalarm-Ausschluss).

## 1.15.1 (2026-09-21)

- Die Verbindungs-Statuszeilen aus 1.15.0 folgen jetzt der Farbregel des
  Verbunds (SUITE.md 21.09.2026): eine automatisch übernommene,
  funktionierende Verbindung (✅ mit 🔗) ist grün (`0x2E8B3D`), ⛔ rot
  (`0xFF0000`), alles andere (✏️ von Hand, ℹ️, ⚠️) Standardfarbe (`-1`).
  Ein ⚠️ mit 🔗-Teil bleibt bewusst ungefärbt. Caption UND Farbe kommen aus
  einer Stelle (`statusLineColor()`/`statusLabelItem()`/`setStatusLabel()`),
  im Formular wie bei jedem `UpdateFormField()` -- die Farbe wechselt also
  beim Umwählen im `onChange` der Wetterstation mit. Die Systemstandort-Zeile
  ist als automatische Übernahme (🔗) gekennzeichnet und damit grün.
- Test: `.tools/test-verbindungs-status.php` auf 79 Prüfungen erweitert
  (Farbe je Zustand, im Formular und beim Aktualisieren).

## 1.15.0 (2026-09-21)

- Neu: **Verbindungs-Statuszeilen** nach der neuen Verbund-Formularregel
  (SUITE.md 21.09.2026: eine automatisch aufgebaute Verbindung zeigt live,
  ob sie steht). Vier Zeilen im Konfigurationsformular, alle mit den
  Zuständen ✅ / ⚠️ / ℹ️ / ⛔ und dem Hinweis, ob ein Wert automatisch
  (🔗) oder von Hand (✏️) gewählt wurde:
  - **Push-Ziele** (`WebFrontStatusLabel`): nennt die tatsächlich
    funktionierenden Ziele. ⛔ bei aktivem E-Mail-Ziel ohne Zieladresse,
    ⚠️ bei aktivem Ziel, dessen Instanz nicht mehr existiert, oder wenn
    keines aktiviert ist -- bisher zeigte die Zeile in all diesen Fällen
    ein "✅", obwohl dort nichts ankam.
  - **Systemstandort** (`SystemLocationStatusLabel`): Instanz, Koordinaten
    und Land der Symcon-Kerninstanz "Standort"; ⛔, wenn eine Quelle ihn
    braucht (eigene Wetterstation, Hagelschutz Schweiz), aber keiner
    eingetragen ist.
  - **Eigene Wetterstation** (`WetterstationStatusLabel`): Variablenname,
    -ID, aktueller Wert und Herkunft je Größe (Wind/Regen), über dieselbe
    `resolveWetterstationSource()`-Logik wie der Abruf. ⚠️ bei nur einer
    gefundenen Größe oder gelöschter Instanz. Die drei Auswahlfelder
    führen die Zeile per `onChange` (`WHUB_OnChangeWetterstation()`) der
    AUSWAHL nach, nicht erst dem Speicherstand.
  - **Mobile Live-Standorte** (`MobileStandorteStatusLabel`): aktuelle
    Live-Position und Quelle je mobilem Standort; ⚠️, wenn eine
    Live-Variable fehlt oder nur eine Achse gesetzt ist (WarnHub fiel
    dann bisher stumm auf die festen Koordinaten zurück).
  Alle vier werden im Hintergrund-Abruf (`Poll()`) und nach den
  jeweiligen Such-Knöpfen aufgefrischt.
- Intern: die Wind-/Regen-Idents der Wetterstation stehen jetzt einmal in
  den Konstanten `WETTERSTATION_WIND_IDENTS`/`WETTERSTATION_REGEN_IDENTS`
  (vorher doppelt in Abruf und Auto-Rückstellung); `getSystemLocation()`
  liefert zusätzlich die Instanz-ID; `hasWetterstationConfigured()` ersetzt
  die dreifach kopierte Bedingung in `Poll()`/`hasAnyActiveSource()`.
- Unverändert bewusst: die Wetterstations-Suche schreibt ihr Ergebnis
  weiterhin per `UpdateFormField('value')` in die Auswahlfelder -- eine
  ausdrücklich ausgelöste, sicherheitsrelevante Vorbelegung, die erst mit
  "Übernehmen" wirksam wird, kein still ersetzter Eingabewert.
- Test: neuer Prüfstand `.tools/test-verbindungs-status.php` (57
  Prüfungen, alle Zustände je Zeile plus Formular-Verdrahtung); ältere
  Prüfstände um die nötigen Symcon-Attrappen ergänzt.

## 1.14.2 (2026-09-16)

- Fix: eine Übungs-/Testmeldung einer Quelle kam bisher unverändert wie
  eine echte Warnung durch ("ACHTUNG! TEST TEST ... Heute scheint der
  Mond."). WarnHub prüfte das CAP-Standardfeld `status`
  (Actual/Exercise/System/Test/Draft -- eigens für genau diese
  Unterscheidung Teil der CAP-1.2-Spezifikation) bisher an keiner Stelle.
  Neue `isCapStatusActual()` wird jetzt in `fetchNinaDetail()` (NINA),
  `parseCapXml()` (direkte DWD-Anbindung) und `parseMeteoalarmAtom()`
  (Meteoalarm) angewendet -- alles außer `Actual` wird verworfen, ein
  fehlendes Feld (nicht jede Quelle liefert es) weiterhin wie bisher als
  echte Meldung behandelt. Live gegen NINA (`"status":"Actual"` im JSON)
  und Meteoalarm (`<cap:status>Actual</cap:status>` im Atom-Feed)
  verifiziert, dass das Feld tatsächlich vorhanden ist. GeoSphere Austria
  nutzt keine CAP-Struktur und liefert kein vergleichbares Feld, bleibt
  deshalb unverändert. Praxis-Fund ralf, Symcon-Forum, 16.09.2026.

## 1.14.1 (2026-09-10)

- Härtung: Text aus externen Quellen (`headline`/`description`/
  `instruction`, gilt für alle Datenquellen gleichermaßen) wird jetzt
  zentral am Eingang von `processWarnings()` von HTML-Resten bereinigt
  (`sanitizeCapText()`) -- `<br>`-Varianten werden zu echten
  Zeilenumbrüchen, übrige Tags entfernt, HTML-Entities aufgelöst. Kein
  WarnHub-Bug: die amtliche NINA-Quelle lieferte beim bundesweiten
  Warntag 2026 ein rohes `<br/>` mitten im Beschreibungstext, das z. B.
  in `WFC_PushNotification` (kein HTML-Rendering) wörtlich sichtbar
  wurde -- unabhängig über zwei verschiedene Push-Kanäle (Symcon-App,
  Pushover) bestätigt. Praxis-Fund kronos/ralf, Symcon-Forum,
  10.09.2026. Behebt NICHT fehlenden Leerraum zwischen aneinander-
  gereihten Quelltextabschnitten (z. B. "...umfrage.deBeginn: ...") --
  das ließe sich nicht sicher von echtem, gewolltem Text ohne
  Leerzeichen unterscheiden.

## 1.14.0 (2026-09-09)

- NEU: die Kartenlinks am Ende jeder Kachel decken jetzt 17 europäische
  Länder ab (bisher nur D/A/CH) und richten sich automatisch nach dem
  Land JEDES aktiven Standorts -- auch mobiler. Neue Klassenkonstante
  `COUNTRY_MAP_LINKS` (Frankreich, Italien, Spanien, Niederlande, Belgien,
  Polen, Tschechien, Dänemark, Norwegen, Schweden, Finnland, UK, Irland,
  Portugal, zusätzlich zu D/A/CH), neues Attribut `StandortLaenderCodes`
  (JSON-Array der Ländercodes aller aktiven Standorte, in `Poll()` im
  Hintergrund über `refreshStandortLaenderCodes()` aktualisiert -- exakt
  dasselbe Cache-/Netzwerk-Muster wie schon `HeimLandCode` aus 1.13.0,
  KEIN Netzwerkaufruf beim Öffnen der Konsole). Reist ein mobiler
  Standort ins Ausland, taucht dessen Land automatisch mit auf, sobald
  der nächste Abgleich gelaufen ist. `officialMapLinksHtml()` bildet die
  Vereinigung aus Standort-Ländern und Ländern mit aktiver direkter
  Quelle; ist gar kein bekanntes Land ermittelbar, bleiben sicherheitshalber
  weiterhin D/A/CH als Auffangwert. Die 14 neuen Länder-URLs wurden
  bewusst NICHT einzeln live gegen jede Webseite verifiziert (anders als
  sonst in diesem Modul durchgehend praktiziert) -- reine
  Informationslinks ohne eingebetteten/geparsten Inhalt, Rückmeldungen zu
  falschen/veralteten Links willkommen. Dietmars Recherchewunsch
  09.09.2026: "wenn man in Europa auf Reisen ist ... auch im Ausland".

## 1.13.3 (2026-09-09)

- Fix: die Kartenlinks am Ende jeder Kachel (🇩🇪 DWD/🇦🇹 ZAMG/🇨🇭
  MeteoSchweiz) zeigten bisher immer alle drei fest, unabhängig davon,
  welche Länder-Quellen tatsächlich aktiviert waren -- z. B. der
  DWD-Link auch für einen Nutzer, der ausschließlich GeoSphere Austria
  aktiviert hat. `officialMapLinksHtml()` zeigt jetzt nur noch den Link
  zu einem Land, dessen direkte Quelle (NINA/DWD, GeoSphere Austria,
  BAFU/SED-Erdbeben/Hagelschutz-CH) tatsächlich aktiv ist. Ist gar keine
  davon aktiv (z. B. nur Meteoalarm/eigene Wetterstation), erscheinen
  weiterhin sicherheitshalber alle drei, statt eines leer wirkenden
  Bereichs. Praxis-Wunsch hfichtinger, Symcon-Forum, 09.09.2026.

## 1.13.2 (2026-09-09)

- NEU: "Kachel (Alle Warnungen)" kann jetzt wahlweise alle Karten von
  vornherein aufgeklappt zeigen -- neuer Schalter "AlleWarnungenAufgeklappt"
  im Panel "Prüfung & Status" (Standard: eingeklappt wie bisher). Das
  Ein-/Ausklappen per Klick bleibt trotzdem für jede Karte einzeln
  verfügbar, nur der Startzustand ändert sich. Praxis-Wunsch ruan,
  Symcon-Forum, 09.09.2026: "alles sofort sehen und lesen zu können".

## 1.13.1 (2026-09-09)

- Fix "Kachel (Alle Warnungen)": derselbe DWD-Reissue-Effekt, der bereits
  in 1.12.1 zu Push-/Schutzaktions-Schwärmen führte (der DWD vergibt bei
  seinen "Vorabinformationen vor Unwetter" für dieselbe andauernde Gefahr
  alle 15-30 Minuten eine neue Meldungs-ID statt eines Updates der alten),
  betraf bislang auch die Anzeige: mehrere, gleichzeitig im selben Poll
  vorliegende Reissues erschienen als mehrere fast identische, leicht
  unterschiedlich formulierte Karten für ein und dasselbe Ereignis --
  sowohl der offizielle DWD-Auftritt als auch ein zum Vergleich
  herangezogenes drittes Symcon-Modul zeigen dafür nur einen Eintrag.
  `processWarnings()` dedupliziert die `active`-Liste jetzt je Episode
  (Quelle+Ereignistyp+Standort) und behält nur die jeweils aktuellste
  Fassung (spätestes `effective`, sonst höherer Schweregrad) -- betrifft
  automatisch auch "Kachel (Übersicht)", "Kachel (Karte)" und
  `WHUB_GetActiveWarnings()`, da alle dieselbe Liste konsumieren.
  Push-Zustellung selbst war bereits seit 1.12.1 korrekt (nur ein Push je
  Episode), nur die Anzeige war betroffen. Praxis-Fund ruan, Symcon-Forum,
  09.09.2026.

## 1.13.0 (2026-09-09)

- NEU: "Datenquellen" nach D-A-CH gruppiert. "Allgemein" (grenzüberschreitend:
  Meteoalarm, eigene Wetterstation, Abfragetakt) bleibt immer offen, darunter
  je ein zuklappbares Länder-Panel (🇩🇪 Deutschland: NINA/DWD/PEGELONLINE/
  BfS-ODL/Waldbrand/Ozon; 🇦🇹 Österreich: GeoSphere Austria; 🇨🇭 Schweiz:
  BAFU/SED-Erdbeben/Hagelschutz-CH-BETA, Letzteres jetzt darin verschachtelt
  statt eigenes Top-Level-Panel). Dietmars Vorschlag 09.09.2026, angeregt
  durch hfichtingers Rückmeldung, dass ihn als österreichischen Nutzer die
  deutschen Quellen gar nicht interessieren.
- NEU: das Länder-Panel des über den Symcon-Systemstandort erkannten
  Heimatlands (reverseGeocodeStandort(), im Hintergrund über Poll()
  aktualisiert -- KEIN Netzwerkaufruf beim Öffnen der Konsole) klappt beim
  allerersten Öffnen automatisch auf. Eine spätere manuelle Wahl hat immer
  Vorrang.
- NEU: alle Panels merken sich jetzt selbst (PanelExpandedState), ob sie
  zuletzt auf- oder zugeklappt waren, und stellen das nach jedem Speichern
  wieder her -- kein "Formular scrollt sich von vorne auf" mehr. Der
  Sicherheitshinweis zu Fenster/Kofferraum bleibt bewusst davon
  ausgenommen (fest immer aufgeklappt). Dietmars Wunsch 09.09.2026.
- Fix: `hasAnyActiveSource()` prüfte die eigene Wetterstation nur über
  `WetterstationInstanceID`, nicht über die beiden manuellen Wind-/
  Regen-Variablen -- eine Instanz, die NUR über die manuellen Variablen
  (z. B. KNX/Netatmo/TFA) läuft, konnte bei abgeschalteten NINA/DWD
  ebenfalls fälschlich lahmgelegt werden. Beim Bau der D-A-CH-Gruppierung
  gefunden.

## 1.12.4 (2026-09-09)

- Fix: die 256-Byte-Kürzung (`truncateBytes()`) galt bisher zentral für
  ALLE Push-Kanäle gleichermaßen, wurde in `buildPushText()`/
  `buildPushTitle()` angewendet, bevor der Text überhaupt an den
  jeweiligen Kanal ging. Diese Grenze ist aber nachweislich nur eine
  Vorgabe von `WFC_PushNotification`/`VISU_PostNotificationEx`
  (WebFront/Kachel-Visualisierung) laut offizieller Symcon-Doku. Telegram
  (~4096 Zeichen erlaubt), Pushover (~1024 Zeichen) und vor allem E-Mail
  (keine bekannte Längenbeschränkung) bekamen bisher denselben
  künstlich gekappten Text. Die Kürzung passiert jetzt erst unmittelbar
  vor den beiden betroffenen Aufrufen in `pushToAllWebfronts()`, alle
  anderen Kanäle erhalten den vollen Text. Praxis-Fund hfichtinger,
  Symcon-Forum, 09.09.2026: "Ist das auch den 256 Zeichen geschuldet?
  [...] Mail kann auch mehr".

## 1.12.3 (2026-09-09)

- Fix: schaltet man NINA-Aggregation UND die direkten DWD-Wetterwarnungen
  bewusst ab (z. B. in Österreich/der Schweiz, wo andere Quellen die
  amtlichen Warnungen abdecken), legte die bisherige
  "gibt es überhaupt eine aktive Datenquelle"-Prüfung
  (`QuelleNina || QuelleDwd`, unverändert seit der allerersten Version)
  die KOMPLETTE Instanz lahm (`SetStatus(104)`, Poll-Timer auf 0) --
  obwohl z. B. GeoSphere Austria oder eine der sieben anderen seither
  dazugekommenen Quellen aktiv war. Neue, vollständige Prüfung
  (`hasAnyActiveSource()`) über alle zehn Ein/Aus-Datenquellen plus
  Hagelschutz-CH (URL-Property) und die eigene Wetterstation
  (Instanz-ID-Property), mit einem Drift-Schutztest, der künftig
  automatisch fehlschlägt, falls eine neue Datenquelle wieder vergessen
  wird. Praxis-Fund hfichtinger, Symcon-Forum, 09.09.2026.
- E-Mail-Push: eine Zieladresse kann jetzt mehrere Empfänger enthalten,
  mit Komma oder Semikolon getrennt -- WarnHub trennt die Adressen selbst
  auf und ruft `SMTP_SendMailEx()` für jede einzeln auf (das offizielle
  SMTP-Modul ist Symcon-intern/closed-source, sein Verhalten bei einem
  kombinierten Mehrfach-Empfänger-String war am Quellcode nicht
  verifizierbar). Ein Fehlschlag bei einer Adresse verhindert nicht den
  Versand an die übrigen. Praxis-Wunsch hfichtinger, Symcon-Forum,
  09.09.2026.

## 1.12.2 (2026-09-09)

- "Kachel (Alle Warnungen)": jede Karte lässt sich jetzt per Klick
  aufklappen und zeigt dann die vollständige Handlungsempfehlung, den
  genauen Gültigkeitszeitraum (Beginn + Ende) sowie die komplette amtliche
  Beschreibung -- unabgekürzt, XSS-sicher escaped, zeilenumbruch-sicher.
  Klick auf den vorhandenen "✕"-Ausblenden-Button klappt dabei bewusst
  NICHT gleichzeitig den Detailbereich auf (`stopPropagation`).
- Push-Text-Reihenfolge geändert: Handlungsempfehlung (CAP `instruction`)
  und Gültigkeitszeitraum stehen jetzt VOR der (oft langen) amtlichen
  Beschreibung, nicht mehr danach. `WFC_PushNotification`/
  `VISU_PostNotificationEx` kappen Text laut Symcon-Doku hart auf 256 Byte
  -- vorher konnte eine lange Beschreibung (bei DWD häufig) dieses Budget
  komplett aufbrauchen, sodass die eigentlich handlungsrelevante
  Empfehlung und die Gültigkeit im Push praktisch nie ankamen. Beide
  Änderungen zusammen: Praxis-Wunsch kronos, Symcon-Forum, 09.09.2026
  ("Push-Meldungen werden abgeschnitten" / "Detail-Text auch im Webfront
  abrufbar"). Der 256-Byte-Deckel selbst ist eine Plattformgrenze der
  genannten Symcon-Funktionen und lässt sich nicht umgehen -- die volle
  Information steht dafür jetzt vollständig in der Kachel.

## 1.12.1 (2026-09-08)

- Fix Push-/Schutzaktions-Schwall: der DWD vergibt bei seinen
  "Vorabinformationen vor Unwetter" (PVW) für dieselbe andauernde Gefahr
  alle 15-30 Minuten eine NEUE CAP-`identifier` statt eines Updates der
  alten (live beobachtet: 6 verschiedene Identifier für "Starkes Gewitter"
  binnen einer Stunde). Push-Dedup UND Schutzaktions-Auslösung hingen
  bisher ausschließlich an dieser rohen `identifier`, dadurch löste jedes
  Reissue erneut aus -- bei mehreren betroffenen Standorten (Zuhause +
  mobile Standorte) ein Schwall mehrerer Pushes für ein und dasselbe
  Ereignis. Dietmars Meldung 08.09.2026: "Mit jedem Push 10 Meldungen auf
  einmal". Neuer, stabiler Episoden-Schlüssel aus Quelle+Ereignistyp+
  Standort (`warningEpisodeKey()`) statt der wechselnden `identifier`:
  Reissues mit fortlaufender/überlappender Gültigkeit aktualisieren den
  Zustand nur still, ohne erneut zu pushen oder eine Schutzaktion erneut
  auszulösen. Eine ECHTE Lücke (die vorige Episode war bereits abgelaufen,
  bevor die neue beginnt) sowie eine Eskalation im Schweregrad lösen
  weiterhin wie gewohnt erneut aus.
- Fix Sprachauswahl bei NINA-aggregierten Meldungen: eine Gewitterwarnung
  (Ortenaukreis) erschien komplett auf Englisch, weil ihr deutschsprachiger
  `info`-Eintrag nicht exakt als `de-DE`/`de` geschrieben war und der
  bisherige exakte Stringvergleich sie deshalb verfehlte -- stillschweigender
  Rückfall auf den ersten, englischsprachigen Eintrag. Erkennung jetzt
  toleranter (Groß-/Kleinschreibung, umgebender Leerraum). Live an Dietmars
  eigener Instanz gefunden, nicht aus dem Forum.

## 1.12.0 (2026-09-07)

- NEU: mobiler Standort erkennt jetzt auch OVMS-native-Fahrzeuge
  (community Modul lorbetzki/net.lorbetzki.native.ovms, für OVMS-Boxen
  mit der älteren API V2). Dietmars eigener Fund 07.09.2026: bei der
  Recherche nach der Stellantis-Anbindung auf "OVMS native" gestoßen.
  Idents "location_latitude"/"location_longitude" sind im Quellcode FEST
  vorregistriert (kein dynamischer Fallback wie beim Rest der
  OVMS-Datenpunkte) -- verifiziert. Bewusst OHNE Schutzaktions-Anbindung
  wie bei den vier anderen Fahrzeug-Modulen: `RequestAction()` ist im
  Quellcode ein reiner Logging-Stub ohne echten Befehlsversand, trotz
  vorhandener Trunk-STATUS-Variable ("status_bt_open"/"status_tr_open")
  keine tatsächliche Fernsteuerung, kein Fenster überhaupt als Datenpunkt
  vorgesehen.

## 1.11.1 (2026-09-07)

- Dokumentation nachgezogen: drei Formular-Labels im Standorte-Panel
  nannten nach 1.11.0 noch immer nur "Tessie oder Geofency" statt aller
  sechs unterstützten mobilen-Standort-Quellen (waren zuvor nur in
  Code-Kommentaren/CHANGELOG erfasst, nicht im sichtbaren Formulartext).
  Neues Label nennt jetzt zusätzlich explizit, um welche Module es sich
  handelt und wo man sie findet (Store-Suchname bzw. GitHub-Repo) --
  Dietmars Nachfrage 07.09.2026: "um welche Module es sich handelt die
  wir angebunden haben".

## 1.11.0 (2026-09-07)

- NEU: mobiler Standort erkennt jetzt zusätzlich zu Stellantis auch
  Smartcar- (community Modul mb-stern/Smartcar, Symcon-Store-gelistet,
  40+ Marken), BMW ConnectedDrive- (community Modul, GUID identisch
  zwischen demel42-Original und Wolbolar-Fork) und Hyundai/Kia-Bluelink-
  Fahrzeuge (community Modul da8ter/Bluelink) automatisch. Nachtrag zur
  Forum-Recherche aus 1.10.0: bei genauerem Hinsehen liefern alle drei
  zusätzlich untersuchten Module (die schon für die Fenster-/Kofferraum-
  Recherche geprüft wurden) tatsächlich einen echten Standort-Datenpunkt
  mit stabilem Ident -- Smartcar/Bluelink nutzen dieselbe "Latitude"/
  "Longitude"-Konvention wie Stellantis, BMW eigene, markenspezifische
  Idents ("bmw_current_latitude"/"...longitude"). Alle drei bewusst NUR
  für den mobilen Standort genutzt, aus denselben Gründen wie bei
  Stellantis keine Schutzaktions-Anbindung (kein EnableAction() auf einer
  Fenster-/Kofferraum-Variable in irgendeinem der vier Module).
- Der bisherige Stellantis-spezifische Suchpfad in
  `DiscoverMobileStandorte()` wurde zu einer generischen, tabellengetriebenen
  GUID+Ident-Suche (`DISCOVERY_LATLON_IDENTS`) verallgemeinert, damit
  weitere Fahrzeug-/Fernzugriffs-Module künftig durch einen einzigen neuen
  Tabelleneintrag ergänzt werden können, statt vier nahezu identische
  Codeblöcke zu pflegen.

## 1.10.0 (2026-09-07)

- NEU: mobiler Standort erkennt jetzt auch Stellantis-Fahrzeuge (Opel u. a.
  ehemalige PSA-Marken, community Modul slausch/Symcon-Stellantis-Vehicles,
  GUID `{55719996-CD7E-4825-8B64-294601469EB5}`) automatisch. Anders als
  bei Tessie über die STABILEN Idents "Latitude"/"Longitude" statt über
  einen Namensabgleich -- robuster, da "Breitengrad"/"Längengrad" hier
  ohne unterscheidenden Namens-Prefix direkt unter der Fahrzeuginstanz
  liegen. GUID und Idents gegen den echten Quellcode verifiziert.
- Bewusst OHNE Schutzaktions-Anbindung (Fenster/Kofferraum schließen):
  das Stellantis-Modul ist Stand Version 0.4 ein reiner Auslese-Prototyp
  ohne jede Fernbefehls-Funktion (kein einziges `EnableAction()` im
  Quellcode) und warnt selbst ausdrücklich vor unbeaufsichtigten/
  sicherheitskritischen Automationen.
- Auf Dietmars Bitte zusätzlich im Symcon-Forum recherchiert, ob es
  ANDERE Fahrzeug-Module analog zu Tessie gibt, die Fenster/Kofferraum
  tatsächlich schließen können: vier reale Module wurden im Quellcode
  geprüft (Stellantis, Smartcar -- Store-gelistet, 40+ Marken, aktiv
  gepflegt bis v4.8, BMW ConnectedDrive, Hyundai/Kia Bluelink). Keines
  davon bietet eine echte Fenster-/Kofferraum-Schließfunktion -- überall
  nur Status (offen/zu), keine Aktion. Fenster-/Kofferraum-Fernsteuerung
  bleibt damit ein Tesla-/Tessie-Spezifikum, keine Symcon-Modul-Lücke.

## 1.9.0 (2026-09-07)

- Schutzaktionen-Panel: neuer, unübersehbarer Sicherheitshinweis zu
  "Fenster schließen" und "Kofferraum/Heckklappe schließen" -- als eigenes,
  standardmäßig aufgeklapptes Panel ganz oben, statt wie bisher nur
  versteckt im "Welche Felder brauche ich für welchen Aktionstyp?"-Popup,
  das ein Nutzer erst aktiv anklicken musste. Dietmars ausdrücklicher
  Wunsch 07.09.2026: "Da weder das Fahrzeug noch das SmartHome erkennen
  kann, ob sich jemand im Gefahrenbereich des Schliessmechanismusses
  befindet, müssen wir diese Stelle im Formular so stark hervorheben, dass
  der Fokus des Nutzers auf diese Einstellungen gelenkt wird." Der Text
  beschreibt die konkrete Gefahr (weder Fahrzeug noch WarnHub können eine
  Person/Körperteil im Bewegungsbereich der schließenden Scheibe/Klappe
  erkennen, keine Einklemmschutz-/Hinderniserkennung wie bei vielen
  Garagentoren) und rät ausdrücklich, die Funktion im Zweifel nicht zu
  nutzen. Der bestehende Hinweis im Hilfe-Popup (Teslas Kofferraum-Befehl
  als reiner Umschalter ohne Richtung) bleibt zusätzlich bestehen und
  verweist jetzt auf das neue Panel.

## 1.8.3 (2026-09-07)

- Fix eigene Wetterstation (Froggit/Ecowitt): neuere Gateway-Generationen
  mit Piezo-Regensensor (z. B. WS90) senden gar kein "rainratein"-Feld
  mehr, nur noch die "*_piezo"-Feldfamilie -- der Froggit-Quellcode legt
  für jedes Feld, dessen Name "rain" enthält, per generischem Catch-all
  eine eigene Variable an (Ident UND Anzeigename = roher, unübersetzter
  Gateway-Feldname). "rrain_piezo" ist darunter laut Ecowitts eigener
  Protokolldokumentation die aktuelle Regenrate (die anderen --
  erain/hrain/drain/wrain/mrain/yrain_piezo -- sind kumulierte Zeiträume,
  kein Rate-Wert, deshalb bewusst nicht mitgeprüft). Praxis-Fund ralf,
  Symcon-Forum, 07.09.2026: hatte trotz vollständiger Froggit-Instanz
  (Windböe korrekt erkannt, aber keine "Regenrate"-Variable) weiterhin
  eine "Instanz gefunden, aber ohne die benötigten Felder"-Meldung
  gesehen.
- Dabei einen zweiten, unabhängigen Fund behoben: `fetchWetterstation()`
  und `checkWetterstationAutoRestore()` verließen sich für eine Froggit-
  Instanz beim eigentlichen Auslesen (nicht nur bei der Suche) bisher
  AUSSCHLIESSLICH auf den (sprachabhängigen, umbenennbaren) Anzeigenamen
  "Windböe"/"Regenrate" -- die robusteren Idents "windgustmph"/
  "rainratein" fehlten dort im Ident-Rückfall komplett, obwohl
  `DiscoverWetterstation()` schon seit dem 05.09.2026 genau deshalb auf
  Ident-Abgleich umgestellt worden war. Beide Stellen sind jetzt
  konsistent.
- Telegram-Push (`TB_SendMessage`) auf Nachfrage im Forum noch einmal
  geprüft: keine Code-Änderung, der Aufruf ist korrekt (identisch mit dem
  offiziellen TelegramBot-Modul selbst). Ein per Community-Modul
  (Fremdmodul, nicht das offizielle symcon/TelegramBot) eingebundener
  Telegram-Bot wird von WarnHub nicht unterstützt.

