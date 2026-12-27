<?php

/**
 * Prüfstand WarnHub 1.26.0 -- Gewitterzellen im Anflug (DWD KONRAD3D).
 * Dietmar 27.12.2026: "Mach mit dem KONRAD3D-Gewitterzellen-Feature weiter".
 * Die beiden Dateien in .tools/konrad3d/ sind unveränderte, live abgerufene
 * DWD-Dateien vom 27.12.2026 (eine Zelle über der Nordsee mit Böenmerker,
 * und eine ohne Zellen). Kein Netzzugriff: die Zugbahn-Prüfungen rechnen mit
 * der echten Zelle, der Ablauf durch processWarnings() mit Zellen relativ
 * zur aktuellen Uhrzeit.
 *
 *   php .tools/test-konrad3d.php    # 0 = alle Prüfungen bestanden
 */

$GLOBALS['whub_test_pushCalls'] = [];
$GLOBALS['whub_test_requestActionCalls'] = [];
$GLOBALS['whub_test_variableValues'] = [];

function AIRP_SayAsync(int $id, string $text, int $volume, bool $chime): bool
{
    return true;
}
function IPS_GetName(int $id): string
{
    return 'Objekt ' . $id;
}
function IPS_GetInstanceList(): array
{
    return [];
}
function IPS_VariableExists(int $id): bool
{
    return array_key_exists($id, $GLOBALS['whub_test_variableValues']);
}
function GetValue(int $id)
{
    return $GLOBALS['whub_test_variableValues'][$id] ?? 0;
}
function RequestAction(int $variableID, $value): bool
{
    $GLOBALS['whub_test_requestActionCalls'][] = [$variableID, $value];
    return true;
}
function WFC_PushNotification(int $id, string $title, string $text, string $sound, int $senderId): bool
{
    $GLOBALS['whub_test_pushCalls'][] = ['webfront', $id, $title, $text, $sound];
    return true;
}
function VISU_PostNotificationEx(int $id, string $title, string $text, string $icon, string $sound, int $targetId): bool
{
    $GLOBALS['whub_test_pushCalls'][] = ['kachel', $id, $title, $text, $sound];
    return true;
}
function IPS_GetInstanceListByModuleID(string $guid): array
{
    return [];
}
function IPS_GetModuleList(): array
{
    return [];
}
function IPS_LogMessage(string $sender, string $message): void
{
}

class IPSModule
{
    public function Translate($t)
    {
        // Wie Symcon: Text über locale.json in die Systemsprache (Prüfstand: Deutsch, WHUB_SPRACHE=en für Englisch).
        static $tabelle = null;
        if ($tabelle === null) {
            $tabelle = json_decode((string) @file_get_contents(__DIR__ . '/../WarnHub/locale.json'), true)['translations'][getenv('WHUB_SPRACHE') ?: 'de'] ?? [];
        }
        return $tabelle[$t] ?? $t;
    }
    public int $InstanceID = 999999;
    protected array $props = [];
    protected array $attrs = [];
    public function RegisterPropertyString($n, $v)
    {
        $this->props[$n] ??= $v;
    }
    public function RegisterPropertyBoolean($n, $v)
    {
        $this->props[$n] ??= $v;
    }
    public function RegisterPropertyInteger($n, $v)
    {
        $this->props[$n] ??= $v;
    }
    public function RegisterPropertyFloat($n, $v)
    {
        $this->props[$n] ??= $v;
    }
    public function ReadPropertyFloat($n)
    {
        return (float) ($this->props[$n] ?? 0);
    }
    public function ReadPropertyString($n)
    {
        return (string) ($this->props[$n] ?? '');
    }
    public function ReadPropertyBoolean($n)
    {
        return (bool) ($this->props[$n] ?? false);
    }
    public function ReadPropertyInteger($n)
    {
        return (int) ($this->props[$n] ?? 0);
    }
    public function SetProp($n, $v)
    {
        $this->props[$n] = $v;
    }
    public function RegisterAttributeString($n, $v)
    {
        $this->attrs[$n] ??= $v;
    }
    public function RegisterAttributeBoolean($n, $v)
    {
        $this->attrs[$n] ??= $v;
    }
    public function RegisterAttributeInteger($n, $v)
    {
        $this->attrs[$n] ??= $v;
    }
    public function ReadAttributeString($n)
    {
        return (string) ($this->attrs[$n] ?? '');
    }
    public function ReadAttributeInteger($n)
    {
        return (int) ($this->attrs[$n] ?? 0);
    }
    public function ReadAttributeBoolean($n)
    {
        return (bool) ($this->attrs[$n] ?? false);
    }
    public function WriteAttributeString($n, $v)
    {
        $this->attrs[$n] = $v;
    }
    public function WriteAttributeInteger($n, $v)
    {
        $this->attrs[$n] = $v;
    }
    public function WriteAttributeBoolean($n, $v)
    {
        $this->attrs[$n] = $v;
    }
    public function RegisterTimer($n, $ms, $c)
    {
    }
    public function SetTimerInterval($n, $ms)
    {
    }
    public function SetStatus($c)
    {
    }
    public function SendDebug($s, $m, $f)
    {
    }
    public function LogMessage($Message, $Type)
    {
    }
    public function UpdateFormField($n, $k, $v)
    {
    }
    public function Create()
    {
    }
    public function MaintainVariable($ident, $name, $type, $profile, $position, $keep = true)
    {
    }
    public function SetValue($ident, $value)
    {
    }
}

const VARIABLETYPE_STRING = 3;
const VARIABLETYPE_INTEGER = 1;
const KL_MESSAGE = 10201;
const KL_SUCCESS = 10202;
const KL_NOTIFY = 10203;
const KL_WARNING = 10204;
const KL_ERROR = 10205;
const KL_DEBUG = 10206;
const KL_CUSTOM = 10207;
function IPS_VariableProfileExists(string $name): bool
{
    return true;
}

require __DIR__ . '/../WarnHub/module.php';

function callPrivate(object $obj, string $method, array $args = [])
{
    $ref = new ReflectionMethod($obj, $method);
    return $ref->invokeArgs($obj, $args);
}

$failures = 0;
$checks = 0;
function check(string $label, bool $ok): void
{
    global $failures, $checks;
    $checks++;
    echo ($ok ? '  ok  - ' : 'FEHLT - ') . $label . "\n";
    if (!$ok) {
        $failures++;
    }
}

function standort(string $name, float $lat, float $lon, float $radius = 10.0, int $minSeverity = 1): array
{
    return ['Name' => $name, 'Ort' => '', 'Lat' => $lat, 'Lon' => $lon, 'QuellVarLat' => 0, 'QuellVarLon' => 0,
        'RadiusKm' => $radius, 'MinSeverity' => $minSeverity, 'PushZielFilter' => '', 'Aktiv' => true];
}
function hub(array $props = [], array $standorte = []): WarnHub
{
    $hub = new WarnHub();
    $hub->Create();
    $hub->SetProp('Standorte', json_encode($standorte));
    $hub->SetProp('WebFronts', json_encode([['InstanceID' => 601, 'Name' => 'Handy', 'Typ' => 'kachel', 'Aktiv' => true]]));
    $hub->SetProp('PushAktiv', true);
    $h = (int) date('G');
    $hub->SetProp('RuhezeitVon', ($h + 2) % 24); // Ruhezeit nicht jetzt
    $hub->SetProp('RuhezeitBis', ($h + 3) % 24);
    foreach ($props as $k => $v) {
        $hub->SetProp($k, $v);
    }
    $GLOBALS['whub_test_pushCalls'] = [];
    $GLOBALS['whub_test_requestActionCalls'] = [];
    return $hub;
}
function pushes(): array
{
    return $GLOBALS['whub_test_pushCalls'];
}
/** Synthetische Zelle, die gerade von Westen auf (lat, lon) zuläuft: Abstand jetzt $kmWest, Tempo $kmh, Bahn 60 Minuten. */
function zelle(float $lat, float $lon, float $kmWest, float $kmh, array $extra = [], ?int $ref = null): array
{
    $ref ??= time();
    $kmProGrad = 111.32 * cos(deg2rad($lat));
    $track = [];
    for ($i = 0; $i <= 12; $i++) {
        $km = $kmWest - $kmh * ($i * 5 / 60);
        $track[] = [$ref + $i * 300, $lat, round($lon - $km / $kmProGrad, 5)];
    }
    return $extra + ['code' => 'TEST' . md5(json_encode([$lat, $lon, $kmWest, $kmh, $extra])), 'areaKm2' => 12.0, 'speedKmh' => $kmh,
        'hail' => false, 'rain' => false, 'gust' => false, 'gustKmh' => 0.0, 'rainMm' => 0.0, 'largeHailKm2' => 0.0, 'lightning' => 5, 'track' => $track];
}

$hub = hub();

echo "== Echte Datei mit einer Zelle (27.12.2026 02:20 UTC, Nordsee) ==\n";
$data = callPrivate($hub, 'parseKonrad3dXml', [file_get_contents(__DIR__ . '/konrad3d/KONRAD3D_20261227T022000.xml')]);
check('lesbar', is_array($data));
check('Bezugszeit 02:20 UTC', ($data['ref'] ?? 0) === strtotime('2026-12-27T02:20:00Z'));
check('genau eine Zelle', count($data['cells'] ?? []) === 1);
$c = $data['cells'][0] ?? [];
check('Code der Zelle (über die Bahn stabil)', ($c['code'] ?? '') === '2026122702100000000000');
check('Fläche 18,6 km², Tempo 65 km/h', abs(($c['areaKm2'] ?? 0) - 18.625) < 0.001 && abs(($c['speedKmh'] ?? 0) - 65.168) < 0.001);
check('Böenmerker, 65 km/h, kein Hagel, kein Starkregen', ($c['gust'] ?? false) === true && abs(($c['gustKmh'] ?? 0) - 65.051) < 0.001 && ($c['hail'] ?? true) === false && ($c['rain'] ?? true) === false);
check('keine Blitze, kein großer Hagel (DWD-Platzhalter -1000000000 = 0)', ($c['lightning'] ?? -1) === 0 && ($c['largeHailKm2'] ?? -1) === 0.0);
check('Bahn: jetzt + 12 Vorhersagepunkte bis 03:20 UTC', count($c['track'] ?? []) === 13 && ($c['track'][12][0] ?? 0) === strtotime('2026-12-27T03:20:00Z'));
check('erster Bahnpunkt = Schwerpunkt jetzt', abs(($c['track'][0][1] ?? 0) - 53.67806) < 0.00001 && abs(($c['track'][0][2] ?? 0) - 6.6423) < 0.00001);
check('gewitterrelevant (Böenmerker)', callPrivate($hub, 'konradRelevant', [$c]) === true);
check('Schweregrad: Böen = Moderate', callPrivate($hub, 'konradSeverity', [$c]) === 'Moderate');
check('Zugrichtung: aus West', callPrivate($hub, 'konradFromDirection', [$c]) === 'aus West');

echo "\n== Echte Datei ohne Zellen und kaputte Daten ==\n";
$leer = callPrivate($hub, 'parseKonrad3dXml', [file_get_contents(__DIR__ . '/konrad3d/KONRAD3D_20261227T195500.xml')]);
check('ohne Zellen: lesbar, Bezugszeit 19:55 UTC, keine Zelle', is_array($leer) && $leer['ref'] === strtotime('2026-12-27T19:55:00Z') && $leer['cells'] === []);
check('kaputtes XML -> null', callPrivate($hub, 'parseKonrad3dXml', ['<konrad3d><cells>']) === null);
check('fremdes XML ohne <cells> -> null', callPrivate($hub, 'parseKonrad3dXml', ['<rss><channel/></rss>']) === null);

echo "\n== Zugbahn am Standort (echte Zelle) ==\n";
// Standort genau auf dem Vorhersagepunkt 02:50 UTC; Zellradius aus 18,6 km² = 2,4 km.
$hit = callPrivate($hub, 'konradTrackHit', [$c, 53.63199, 7.10419, 5.0]);
check('auf der Bahn: Treffer', is_array($hit));
$ankunft = (int) (($hit['arrivalTs'] ?? 0) - strtotime('2026-12-27T02:00:00Z')) / 60;
check(sprintf('Ankunft im 5-km-Umkreis 02:42-02:45 UTC (ist 02:%02d)', $ankunft), $ankunft >= 42 && $ankunft <= 45);
check('Abstand jetzt 28,4 km (30,9 km Mitte minus 2,4 km Zellradius)', abs(($hit['nowKm'] ?? 0) - 28.43) < 0.05);
check('verlässt den Umkreis wieder (Ende vor 03:00 UTC)', ($hit['exitTs'] ?? PHP_INT_MAX) < strtotime('2026-12-27T03:00:00Z') && ($hit['exitTs'] ?? 0) > ($hit['arrivalTs'] ?? 0));
check('20 km neben der Bahn mit 10 km Umkreis: kein Treffer', callPrivate($hub, 'konradTrackHit', [$c, 53.45, 7.10, 10.0]) === null);
check('… mit 30 km Umkreis: Treffer', is_array(callPrivate($hub, 'konradTrackHit', [$c, 53.45, 7.10, 30.0])));
check('Standort hinter der Zelle (westlich): kein Treffer', callPrivate($hub, 'konradTrackHit', [$c, 53.70, 6.20, 5.0]) === null);

echo "\n== Schweregrad und Relevanz ==\n";
$basis = ['lightning' => 0, 'hail' => false, 'rain' => false, 'gust' => false, 'gustKmh' => 0.0, 'largeHailKm2' => 0.0];
check('ohne Blitz und Merker: kein Gewitter (Schauer)', callPrivate($hub, 'konradRelevant', [$basis]) === false);
check('nur Blitze: Minor', callPrivate($hub, 'konradSeverity', [['lightning' => 3] + $basis]) === 'Minor');
check('Starkregen: Moderate', callPrivate($hub, 'konradSeverity', [['rain' => true] + $basis]) === 'Moderate');
check('Hagel: Severe', callPrivate($hub, 'konradSeverity', [['hail' => true] + $basis]) === 'Severe');
check('Böen 95 km/h: Severe', callPrivate($hub, 'konradSeverity', [['gust' => true, 'gustKmh' => 95.0] + $basis]) === 'Severe');
check('großer Hagel: Extreme', callPrivate($hub, 'konradSeverity', [['hail' => true, 'largeHailKm2' => 1.5] + $basis]) === 'Extreme');
check('Böen 120 km/h: Extreme', callPrivate($hub, 'konradSeverity', [['gust' => true, 'gustKmh' => 120.0] + $basis]) === 'Extreme');

echo "\n== Datensätze je Standort ==\n";
$ref = strtotime('2026-12-27T02:20:00Z');
$now = $ref + 7 * 60;
$auf = standort('Auf der Bahn', 53.63199, 7.10419, 5.0);
$weg = standort('Weit weg', 48.47, 7.94, 10.0);
$recs = callPrivate($hub, 'konradWarnings', [[$c], $ref, [[$auf, ['lat' => 53.63199, 'lon' => 7.10419]], [$weg, ['lat' => 48.47, 'lon' => 7.94]]], $now]);
check('nur der Standort auf der Bahn bekommt eine Meldung', count($recs) === 1 && ($recs[0]['forStandort'] ?? '') === 'Auf der Bahn');
$r = $recs[0] ?? [];
check('Quelle konrad3d_de, Kategorie Gewitter, Gefahrencode thunderstorm', ($r['source'] ?? '') === 'konrad3d_de' && ($r['category'] ?? '') === 'gewitter' && ($r['hazard'] ?? '') === 'thunderstorm');
check('Ereignis fest "Gewitterzelle" (eine Episode je Standort)', ($r['event'] ?? '') === 'Gewitterzelle');
check('Überschrift "Gewitterzelle aus West (65 km/h): Böen bis 65 km/h"', ($r['headline'] ?? '') === 'Gewitterzelle aus West (65 km/h): Böen bis 65 km/h');
$onsetTs = strtotime((string) ($r['onset'] ?? ''));
check('Beginn = Ankunft im Umkreis', $onsetTs === $hit['arrivalTs']);
check('Ende = Austritt + 10 Minuten Luft', strtotime((string) ($r['expires'] ?? '')) === $hit['exitTs'] + 600);
check('Stand = Bezugszeit der Datei', strtotime((string) ($r['effective'] ?? '')) === $ref);
$desc = (string) ($r['description'] ?? '');
check('Beschreibung: Stand, Abstand jetzt, Ankunft mit Uhrzeit und Abstand', str_contains($desc, 'Stand ' . date('H:i', $ref) . ' Uhr') && str_contains($desc, 'jetzt 28 km entfernt')
    && str_contains($desc, 'ab ' . date('H:i', $onsetTs) . ' Uhr (in '));
check('Beschreibung: keine amtliche Warnung', str_contains($desc, 'keine amtliche Warnung'));
check('hart auf den Standort gebunden, Kreis am Standort', ($r['forStandort'] ?? '') === 'Auf der Bahn' && abs(($r['circles'][0]['lat'] ?? 0) - 53.63199) < 1e-6);

$schon = callPrivate($hub, 'konradWarnings', [[$c], $ref, [[$auf, ['lat' => 53.63199, 'lon' => 7.10419]]], $hit['exitTs'] + 301]);
check('laut Bahn schon durchgezogen: keine Meldung mehr', $schon === []);

// Zwei Zellen: die schwerere gewinnt, auch wenn sie später kommt.
$lat = 48.4785;
$lon = 7.9448;
$zu = standort('Zuhause', $lat, $lon, 10.0);
$frueh = zelle($lat, $lon, 20.0, 60.0, ['gust' => true, 'gustKmh' => 70.0]);
$spaetHagel = zelle($lat, $lon, 40.0, 60.0, ['hail' => true]);
$zwei = callPrivate($hub, 'konradWarnings', [[$frueh, $spaetHagel], time(), [[$zu, ['lat' => $lat, 'lon' => $lon]]], time()]);
check('zwei Zellen: genau ein Datensatz je Standort', count($zwei) === 1);
check('… die mit Hagel (Severe, Kategorie Hagel, Gefahrencode hail)', ($zwei[0]['severity'] ?? '') === 'Severe' && ($zwei[0]['category'] ?? '') === 'hagel' && ($zwei[0]['hazard'] ?? '') === 'hail');
$gleich = callPrivate($hub, 'konradWarnings', [[zelle($lat, $lon, 40.0, 60.0), zelle($lat, $lon, 20.0, 60.0)], time(), [[$zu, ['lat' => $lat, 'lon' => $lon]]], time()]);
check('gleich schwer: die frühere', abs(strtotime((string) ($gleich[0]['onset'] ?? '')) - (time() + 7 * 60)) <= 120);

// Rand: Zelle zieht 12 km nördlich vorbei (Zellradius ~2 km).
$rand = zelle($lat + 12.0 / 111.2, $lon, 20.0, 60.0);
check('knapp außerhalb (10 km Umkreis): keine Meldung', callPrivate($hub, 'konradWarnings', [[$rand], time(), [[$zu, ['lat' => $lat, 'lon' => $lon]]], time()]) === []);
check('… schon gemeldet: größerer Umkreis hält die Meldung', count(callPrivate($hub, 'konradWarnings', [[$rand], time(), [[$zu, ['lat' => $lat, 'lon' => $lon]]], time(), ['Zuhause' => true]])) === 1);
check('stehende Zelle: "fast stationär", keine Richtung', str_starts_with((string) (callPrivate($hub, 'konradWarnings', [[zelle($lat, $lon, 3.0, 2.0)], time(), [[$zu, ['lat' => $lat, 'lon' => $lon]]], time()])[0]['headline'] ?? ''), 'Gewitterzelle (fast stationär)'));

echo "\n== Ablauf: Push, keine Wiederholung, Hochstufung, Schutzaktion nach Ankunft ==\n";
$markise = ['Name' => 'Markise Terrasse', 'Aktiv' => true, 'Typ' => 'markise', 'KatSturm' => true, 'KatHagel' => true, 'KatGewitter' => true, 'MinSeverity' => 2,
    'StandortFilter' => '', 'ZielVariableID' => 5001, 'ZielWert' => 0, 'ZustandsVariableID' => 0, 'ZielSkriptID' => 0, 'AutoOffSekunden' => 60];
$GLOBALS['whub_test_variableValues'] = [5001 => 100];
$hub = hub(['QuelleKonrad3d' => true, 'Schutzaktionen' => json_encode([$markise]), 'SchutzaktionVorlaufMinuten' => 10], [$zu]);
$st = [[$zu, ['lat' => $lat, 'lon' => $lon]]];
// Zelle 30 km westlich, 60 km/h, 12 km² -> im 10-km-Umkreis in rund 18 Minuten.
$w1 = callPrivate($hub, 'konradWarnings', [[zelle($lat, $lon, 30.0, 60.0, ['gust' => true, 'gustKmh' => 70.0, 'code' => 'Z1'])], time(), $st, time()]);
callPrivate($hub, 'processWarnings', [$w1]);
$p = pushes();
check('neue Zelle: ein Push', count($p) === 1);
$text = $p[0][3] ?? '';
check('… mit Standort und Überschrift', str_contains($text, 'Zuhause: Gewitterzelle aus West (60 km/h): Böen bis 70 km/h'));
check('… mit Countdown "Beginnt … (in 20 Min.)" oder "(in 15 Min.)"', str_contains($text, 'Beginnt ') && (str_contains($text, '(in 20 Min.)') || str_contains($text, '(in 15 Min.)')));
check('… Schutzaktion mit Uhrzeit (Vorlauf 10 Min. vor Ankunft)', str_contains($text, 'Schutzaktionen: Markise Terrasse um '));
check('Markise noch NICHT ausgelöst (Ankunft erst in ~18 Min.)', $GLOBALS['whub_test_requestActionCalls'] === []);

$GLOBALS['whub_test_pushCalls'] = [];
// Fünf Minuten später: dieselbe Zelle, jetzt 22 km entfernt -> Ankunft in ~10 Min.
$w2 = callPrivate($hub, 'konradWarnings', [[zelle($lat, $lon, 22.0, 60.0, ['gust' => true, 'gustKmh' => 70.0, 'code' => 'Z1'])], time(), $st, time(), ['Zuhause' => true]]);
callPrivate($hub, 'processWarnings', [$w2]);
check('nächste Prüfung, gleiche Zelle näher: kein weiterer Push', pushes() === []);
check('… Markise jetzt ausgelöst (Ankunft innerhalb des Vorlaufs)', count($GLOBALS['whub_test_requestActionCalls']) === 1 && $GLOBALS['whub_test_requestActionCalls'][0][0] === 5001);

$w3 = callPrivate($hub, 'konradWarnings', [[zelle($lat, $lon, 15.0, 60.0, ['gust' => true, 'gustKmh' => 70.0, 'hail' => true, 'code' => 'Z1'])], time(), $st, time(), ['Zuhause' => true]]);
callPrivate($hub, 'processWarnings', [$w3]);
$p = pushes();
check('Zelle bekommt Hagel: Push als Hochstufung', count($p) === 1 && str_contains($p[0][3] ?? '', 'Hagel'));
check('Markise nicht doppelt ausgelöst', count($GLOBALS['whub_test_requestActionCalls']) === 1);

$GLOBALS['whub_test_pushCalls'] = [];
callPrivate($hub, 'processWarnings', [[]]);
check('Zelle weg: kein Push (stilles Ende)', pushes() === []);
$hist = json_decode($hub->ReadAttributeString('WarnHistory'), true) ?: [];
$typen = array_column($hist, 'kind');
check('Historie: Warnung, Hochstufung, Ende', in_array('warnung', $typen, true) && in_array('eskalation', $typen, true) && in_array('ende', $typen, true));

echo "\n== Mindest-Schweregrad des Standorts ==\n";
$hub = hub(['QuelleKonrad3d' => true], [standort('Zuhause', $lat, $lon, 10.0, 2)]);
callPrivate($hub, 'processWarnings', [callPrivate($hub, 'konradWarnings', [[zelle($lat, $lon, 5.0, 40.0)], time(), [[standort('Zuhause', $lat, $lon, 10.0, 2), ['lat' => $lat, 'lon' => $lon]]], time()])]);
check('nur Blitze (Minor) bei Standort ab "Mittel": kein Push', pushes() === []);

echo "\n== Abruf: Zwischenspeicher, Abdeckungsgebiet ==\n";
$candidate = intdiv(time() - 300, 300) * 300;
$hub = hub(['QuelleKonrad3d' => true], [$zu]);
$hub->WriteAttributeString('Konrad3dCache', json_encode(['ref' => $candidate, 'cells' => [zelle($lat, $lon, 10.0, 50.0, ['rain' => true], $candidate)]]));
$out = callPrivate($hub, 'fetchKonrad3d', []);
check('aktuelle Datei schon im Zwischenspeicher: kein Abruf, Meldung daraus', count($out) === 1 && ($out[0]['severity'] ?? '') === 'Moderate');
$hub = hub(['QuelleKonrad3d' => true], [standort('Wien', 48.21, 16.37), standort('Madrid', 40.42, -3.70)]);
check('Wien im Abdeckungsgebiet, Madrid nicht', array_map(fn ($s) => $s[0]['Name'], callPrivate($hub, 'konradStandorte', [])) === ['Wien']);
$hub = hub(['QuelleKonrad3d' => true], [standort('Madrid', 40.42, -3.70)]);
check('kein Standort im Gebiet: leer, ohne Abruf', callPrivate($hub, 'fetchKonrad3d', []) === []);
check('Quelle zählt als aktive Quelle', callPrivate(hub(['QuelleNina' => false, 'QuelleDwd' => false, 'QuelleKonrad3d' => true]), 'hasAnyActiveSource', []) === true);

echo "\n" . ($failures === 0 ? "Alle $checks Prüfungen bestanden.\n" : "$failures von $checks Prüfungen fehlgeschlagen.\n");
exit($failures === 0 ? 0 : 1);
