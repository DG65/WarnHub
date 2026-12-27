<?php

/**
 * Prüfstand WarnHub 1.27.0 -- Regenradar (DWD-Radarvorhersage RV über
 * Bright Sky). Dietmar 27.12.2026: "Mach mit dem Radar-Nowcast weiter".
 * Die drei Dateien in .tools/regenradar/ sind unveränderte, live abgerufene
 * Bright-Sky-Antworten vom 27.12.2026, Lauf 20:20 UTC, an öffentlichen
 * Orten: Schleswig-Holstein (Störechos in den Messschritten, leichter Regen
 * in der Vorhersage), bei Magdeburg (einzelner heller Schritt) und Frankfurt
 * (trocken). Starkregen gab es nicht -- dafür baut der Prüfstand Antworten
 * im selben Format relativ zur aktuellen Uhrzeit. Kein Netzzugriff.
 *
 *   php .tools/test-regenradar.php    # 0 = alle Prüfungen bestanden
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
        $GLOBALS['whub_test_setValues'][$ident] = $value;
    }
}

const VARIABLETYPE_STRING = 3;
const VARIABLETYPE_INTEGER = 1;
const VARIABLETYPE_FLOAT = 2;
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
    $GLOBALS['whub_test_setValues'] = [];
    return $hub;
}
function pushes(): array
{
    return $GLOBALS['whub_test_pushCalls'];
}
function fixture(string $name): string
{
    return (string) file_get_contents(__DIR__ . '/regenradar/' . $name);
}
/**
 * Antwort im Bright-Sky-Format: Lauf $run, Vorhersage in 5-Minuten-Schritten
 * ab $run + 5 Min. $werte = je Schritt der Wert aller 9 Pixel (0,01 mm/5 Min.).
 */
function antwort(int $run, array $werte, ?array $stoerecho = null): string
{
    $run = intdiv($run, 300) * 300;
    $radar = [];
    $iso = fn ($ts) => gmdate('Y-m-d\TH:i:00+00:00', $ts);
    $radar[] = ['timestamp' => $iso($run), 'source' => 'RADARCOMP::RV::' . $iso($run), 'precipitation_5' => [[400, 0, 0], [0, 0, 0], [0, 0, 0]]]; // Messschritt mit Störecho
    foreach ($werte as $i => $v) {
        $grid = [[$v, $v, $v], [$v, $v, $v], [$v, $v, $v]];
        if ($stoerecho !== null && isset($stoerecho[$i])) {
            $grid[1][1] = $stoerecho[$i];
        }
        $radar[] = ['timestamp' => $iso($run + ($i + 1) * 300), 'source' => 'RADARCOMP::RV::' . $iso($run), 'precipitation_5' => $grid];
    }
    return json_encode(['radar' => $radar]);
}

$hub = hub();
$t2027 = strtotime('2026-12-27T20:27:00Z');
$t2021 = strtotime('2026-12-27T20:21:00Z');

echo "== Echte Antworten (27.12.2026, Lauf 20:20 UTC) ==\n";
$sh = callPrivate($hub, 'parseBrightSkyRadar', [fixture('brightsky-54.05-10.10-20261227T2020.json'), $t2027]);
check('Schleswig-Holstein: lesbar, Lauf 20:20 UTC', is_array($sh) && $sh['run'] === strtotime('2026-12-27T20:20:00Z'));
check('… nur die 24 Vorhersageschritte (20:25 bis 22:20 UTC), Messschritte mit Störechos nicht', count($sh['steps'] ?? []) === 24
    && ($sh['steps'][0]['ts'] ?? 0) === strtotime('2026-12-27T20:25:00Z') && ($sh['steps'][23]['ts'] ?? 0) === strtotime('2026-12-27T22:20:00Z'));
$s = callPrivate($hub, 'regenradarSummary', [$sh, $t2027]);
check('… Regen ab 21:40 UTC = in 73 Minuten (um 20:27)', $s['rainInMin'] === 73 && $s['rainStartTs'] === strtotime('2026-12-27T21:40:00Z'));
check('… nächste Stunde 0,0 mm (gerundet), größte Stundenmenge 0,3 mm', $s['mmNextHour'] === 0.0 && $s['maxHourMm'] === 0.3);
check('… keine Starkregen-Warnung', callPrivate($hub, 'regenradarWarning', [$s, standort('SH', 54.05, 10.10), ['lat' => 54.05, 'lon' => 10.10], $t2027]) === null);
$s = callPrivate($hub, 'regenradarSummary', [$sh, $t2021]);
check('… um 20:21 UTC: in 79 Minuten', $s['rainInMin'] === 79);

$md = callPrivate($hub, 'parseBrightSkyRadar', [fixture('brightsky-52.12-11.27-20261227T2020.json'), $t2021]);
$s = callPrivate($hub, 'regenradarSummary', [$md, $t2021]);
check('Magdeburg: heller Einzelschritt 20:25 (max. 1,25 mm, Median 0) zählt nicht -> kein Regen (-1)', $s['rainInMin'] === -1 && $s['mmNextHour'] === 0.0);
$ffm = callPrivate($hub, 'parseBrightSkyRadar', [fixture('brightsky-50.11-8.68-20261227T2020.json'), $t2027]);
check('Frankfurt: trocken (-1, 0 mm)', callPrivate($hub, 'regenradarSummary', [$ffm, $t2027])['rainInMin'] === -1);
check('Lauf älter als 30 Minuten: keine Vorhersage', callPrivate($hub, 'parseBrightSkyRadar', [fixture('brightsky-50.11-8.68-20261227T2020.json'), $t2027 + 1800]) === null);
check('kaputte Antwort -> null', callPrivate($hub, 'parseBrightSkyRadar', ['<html>Bad Gateway</html>', $t2027]) === null);
check('Fehlerantwort ohne "radar" -> null', callPrivate($hub, 'parseBrightSkyRadar', ['{"detail":"must accept br, zstd, or gzip encoding"}', $t2027]) === null);

echo "\n== Abfrage-URL ==\n";
$url = callPrivate($hub, 'brightSkyRadarUrl', [48.47851, 7.94483, $t2027]);
check('Koordinaten auf 0,01 Grad gerundet', str_contains($url, 'lat=48.48&lon=7.94&'));
check('3x3 km, Format plain', str_contains($url, 'distance=1000') && str_contains($url, 'format=plain'));
check('Zeitfenster 10 Min. zurück bis 130 Min. voraus (UTC)', str_contains($url, 'date=2026-12-27T20%3A17%3A00Z') && str_contains($url, 'last_date=2026-12-27T22%3A37%3A00Z'));
setlocale(LC_NUMERIC, 'de_DE.UTF-8', 'de_DE', 'German');
check('mit deutscher Zahlendarstellung trotzdem Punkt', str_contains(callPrivate($hub, 'brightSkyRadarUrl', [48.47851, 7.94483, $t2027]), 'lat=48.48&lon=7.94&'));
setlocale(LC_NUMERIC, 'C');

echo "\n== Starkregen ==\n";
$now = time();
$run = $now - 120;
// 20 Minuten trocken, dann 40 Minuten 2,5 mm je 5 Min. (30 mm/h), danach trocken: 20 mm in einer Stunde.
$werte = array_merge(array_fill(0, 4, 0), array_fill(0, 8, 250), array_fill(0, 12, 0));
$p = callPrivate($hub, 'parseBrightSkyRadar', [antwort($run, $werte), $now]);
$s = callPrivate($hub, 'regenradarSummary', [$p, $now]);
check('20 mm in einer Stunde erkannt', $s['maxHourMm'] === 20.0);
check('Spitze 30 mm/h', $s['peakMmH'] === 30.0);
$zu = standort('Zuhause', 48.4785, 7.9448);
$w = callPrivate($hub, 'regenradarWarning', [$s, $zu, ['lat' => 48.4785, 'lon' => 7.9448], $now]);
check('-> Warnung Moderate, Kategorie Starkregen, Gefahrencode heavy_rain', ($w['severity'] ?? '') === 'Moderate' && ($w['category'] ?? '') === 'starkregen' && ($w['hazard'] ?? '') === 'heavy_rain');
check('Ereignis fest "Starkregen (Radar)", Überschrift mit Menge', ($w['event'] ?? '') === 'Starkregen (Radar)' && ($w['headline'] ?? '') === 'Starkregen laut Radar: bis 20 mm in einer Stunde');
$beginn = intdiv($run, 300) * 300 + 4 * 300;
check('Beginn = erster Regenschritt (Lauf + 20 Min.), Ende = letzter + 10 Min.', strtotime((string) $w['onset']) === $beginn && strtotime((string) $w['expires']) === $beginn + 8 * 300 + 600);
check('Beschreibung mit Stand, Beginn, Menge, Spitze, keine amtliche Warnung', str_contains((string) $w['description'], 'Starkregen ab ' . date('H:i', $beginn) . ' Uhr, bis etwa 20 mm in einer Stunde, in der Spitze 30 mm/h')
    && str_contains((string) $w['description'], 'keine amtliche Warnung'));
check('hart auf den Standort gebunden', ($w['forStandort'] ?? '') === 'Zuhause');

$s30 = callPrivate($hub, 'regenradarSummary', [callPrivate($hub, 'parseBrightSkyRadar', [antwort($run, array_fill(0, 24, 250)), $now]), $now]);
check('durchgehend 30 mm/h: 30 mm/Stunde -> Severe', (callPrivate($hub, 'regenradarWarning', [$s30, $zu, ['lat' => 1, 'lon' => 1], $now])['severity'] ?? '') === 'Severe');
$s45 = callPrivate($hub, 'regenradarSummary', [callPrivate($hub, 'parseBrightSkyRadar', [antwort($run, array_fill(0, 24, 375)), $now]), $now]);
check('45 mm/Stunde -> Extreme', (callPrivate($hub, 'regenradarWarning', [$s45, $zu, ['lat' => 1, 'lon' => 1], $now])['severity'] ?? '') === 'Extreme');
$s12 = callPrivate($hub, 'regenradarSummary', [callPrivate($hub, 'parseBrightSkyRadar', [antwort($run, array_fill(0, 24, 100)), $now]), $now]);
check('12 mm/Stunde: keine Warnung', callPrivate($hub, 'regenradarWarning', [$s12, $zu, ['lat' => 1, 'lon' => 1], $now]) === null);
check('… schon gemeldet: 12 mm halten die Meldung (70 % von 15 mm)', (callPrivate($hub, 'regenradarWarning', [$s12, $zu, ['lat' => 1, 'lon' => 1], $now, true])['severity'] ?? '') === 'Moderate');
$stoer = callPrivate($hub, 'regenradarSummary', [callPrivate($hub, 'parseBrightSkyRadar', [antwort($run, array_fill(0, 24, 0), array_fill(0, 24, 500)), $now]), $now]);
check('Störecho auf einem Pixel (60 mm/h, Rest trocken): kein Regen, keine Warnung', $stoer['rainInMin'] === -1 && callPrivate($hub, 'regenradarWarning', [$stoer, $zu, ['lat' => 1, 'lon' => 1], $now]) === null);

echo "\n== Variablen und Ablauf ==\n";
$fern = standort('Ferienhaus', 54.05, 10.10);
$hub = hub(['QuelleRegenradar' => true, 'RegenradarStandort' => 'Ferienhaus'], [$zu, $fern]);
$abrufe = [];
$holen = function (float $lat, float $lon) use (&$abrufe, $run, $werte) {
    $abrufe[] = [$lat, $lon];
    return $lat > 50 ? antwort($run, array_merge(array_fill(0, 6, 0), array_fill(0, 18, 30))) : antwort($run, $werte);
};
$out = callPrivate($hub, 'regenradarAuswerten', [callPrivate($hub, 'konradStandorte', []), $holen, $now]);
check('zwei Standorte, zwei Abrufe', count($abrufe) === 2);
check('Variablen vom gewählten Standort (Ferienhaus: Regen ab Lauf + 30 Min.)', ($GLOBALS['whub_test_setValues']['RegenInMinuten'] ?? null) === max(0, (int) round((intdiv($run, 300) * 300 + 1800 - $now) / 60)));
check('… Niederschlag nächste Stunde vom Ferienhaus (0,3 mm je 5 Min.)', is_float($GLOBALS['whub_test_setValues']['NiederschlagNaechsteStunde'] ?? null) && $GLOBALS['whub_test_setValues']['NiederschlagNaechsteStunde'] > 1.0 && $GLOBALS['whub_test_setValues']['NiederschlagNaechsteStunde'] < 3.7);
check('Warnung nur für Zuhause (20 mm), nicht fürs Ferienhaus (3,6 mm/h)', count($out) === 1 && ($out[0]['forStandort'] ?? '') === 'Zuhause');

$hub = hub(['QuelleRegenradar' => true], [$zu, standort('Garage', 48.4801, 7.9439)]);
$abrufe = [];
callPrivate($hub, 'regenradarAuswerten', [callPrivate($hub, 'konradStandorte', []), $holen, $now]);
check('zwei Standorte im selben Kilometer: ein Abruf', count($abrufe) === 1);
check('ohne Auswahl: Variablen vom ersten Standort (Zuhause, Regen ab Lauf + 20 Min.)', ($GLOBALS['whub_test_setValues']['RegenInMinuten'] ?? null) === max(0, (int) round((intdiv($run, 300) * 300 + 1200 - $now) / 60)));

$hub = hub(['QuelleRegenradar' => true], [$zu]);
callPrivate($hub, 'regenradarAuswerten', [callPrivate($hub, 'konradStandorte', []), fn () => null, $now]);
check('Abruf gescheitert: Variablen bleiben unangetastet', $GLOBALS['whub_test_setValues'] === []);

$dach = ['Name' => 'Dachfenster', 'Aktiv' => true, 'Typ' => 'fenster', 'KatStarkregen' => true, 'MinSeverity' => 2,
    'StandortFilter' => '', 'ZielVariableID' => 5003, 'ZielWert' => 0, 'ZustandsVariableID' => 0, 'ZielSkriptID' => 0, 'AutoOffSekunden' => 0];
$GLOBALS['whub_test_variableValues'] = [5003 => 1];
$hub = hub(['QuelleRegenradar' => true, 'Schutzaktionen' => json_encode([$dach]), 'SchutzaktionVorlaufMinuten' => 30], [$zu]);
$ws = callPrivate($hub, 'regenradarAuswerten', [callPrivate($hub, 'konradStandorte', []), fn () => antwort($run, $werte), $now]);
callPrivate($hub, 'processWarnings', [$ws]);
$p = pushes();
check('Starkregen im Anflug: ein Push mit Überschrift', count($p) === 1 && str_contains($p[0][3] ?? '', 'Zuhause: Starkregen laut Radar: bis 20 mm in einer Stunde'));
check('Dachfenster ausgelöst (Beginn innerhalb des Vorlaufs von 30 Min.)', count($GLOBALS['whub_test_requestActionCalls']) === 1 && $GLOBALS['whub_test_requestActionCalls'][0][0] === 5003);
$GLOBALS['whub_test_pushCalls'] = [];
callPrivate($hub, 'processWarnings', [callPrivate($hub, 'regenradarAuswerten', [callPrivate($hub, 'konradStandorte', []), fn () => antwort($run, $werte), $now])]);
check('nächste Prüfung, gleiche Lage: kein weiterer Push', pushes() === []);
check('Quelle zählt als aktive Quelle', callPrivate(hub(['QuelleNina' => false, 'QuelleDwd' => false, 'QuelleRegenradar' => true]), 'hasAnyActiveSource', []) === true);

echo "\n" . ($failures === 0 ? "Alle $checks Prüfungen bestanden.\n" : "$failures von $checks Prüfungen fehlgeschlagen.\n");
exit($failures === 0 ? 0 : 1);
