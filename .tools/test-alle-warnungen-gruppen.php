<?php

/**
 * Prüfstand WarnHub 1.25.0 -- "Alle Warnungen" fasst dieselbe Warnung für
 * mehrere Standorte zu einer Karte zusammen. Vorschlag der IPSView-Sitzung
 * 27.12.2026 (dreimal "Sturmböen": Mein Standort, Kohlekasten,
 * Schneeflocke), Dietmars Auftrag "Bau die Zusammenfassung doppelter
 * Warnungen in Alle Warnungen". Kein Netzzugriff.
 *
 *   php .tools/test-alle-warnungen-gruppen.php    # 0 = alle Prüfungen bestanden
 */

$GLOBALS['whub_test_sayCalls'] = [];
$GLOBALS['whub_test_sayResult'] = true;
$GLOBALS['whub_test_airplayInstances'] = [];
function AIRP_SayAsync(int $id, string $text, int $volume, bool $chime): bool
{
    $GLOBALS['whub_test_sayCalls'][] = [$id, $text, $volume, $chime];
    return $GLOBALS['whub_test_sayResult'];
}
function IPS_GetName(int $id): string
{
    return 'HomePod ' . $id;
}
function IPS_GetInstanceList(): array
{
    return [];
}
$GLOBALS['whub_test_pushCalls'] = [];
$GLOBALS['whub_test_requestActionCalls'] = [];
$GLOBALS['whub_test_variableValues'] = [];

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
    return $guid === '{2BB8B63A-9A5A-4704-8230-C18259F9F3E7}' ? $GLOBALS['whub_test_airplayInstances'] : [];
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

$standort = [
    'Name' => 'Zuhause', 'Ort' => '', 'Lat' => 48.4785, 'Lon' => 7.9448, 'QuellVarLat' => 0, 'QuellVarLon' => 0,
    'RadiusKm' => 15.0, 'MinSeverity' => 1, 'PushZielFilter' => '', 'Aktiv' => true,
];
$handy = ['InstanceID' => 601, 'Name' => 'Handy', 'Typ' => 'kachel', 'Aktiv' => true];
$kueche = ['InstanceID' => 701, 'Name' => 'HomePod Küche', 'Typ' => 'durchsage', 'Aktiv' => true];
$h = (int) date('G');
$tag = ['RuhezeitVon' => ($h + 2) % 24, 'RuhezeitBis' => ($h + 3) % 24];
$nacht = ['RuhezeitVon' => $h, 'RuhezeitBis' => ($h + 1) % 24];

function warnung(string $id, string $severity, int $onset = -3600, int $expires = 7200, string $event = 'STURMBÖEN'): array
{
    return [
        'identifier' => $id, 'source' => 'dwd_direct', 'msgType' => 'Alert', 'event' => $event,
        'headline' => 'Amtliche WARNUNG vor ' . $event, 'description' => 'Beschreibung', 'instruction' => 'Bleiben Sie im Haus.', 'severity' => $severity,
        'effective' => date('c', time() + $onset), 'onset' => date('c', time() + $onset), 'expires' => date('c', time() + $expires),
        'areaDesc' => 'Ortenaukreis', 'rings' => [], 'circles' => [['lat' => 48.4785, 'lon' => 7.9448, 'radiusKm' => 5.0]],
    ];
}
function hub(array $props = [], ?array $ziele = null, ?array $standorte = null): WarnHub
{
    global $standort, $handy, $kueche;
    $hub = new WarnHub();
    $hub->Create();
    $hub->SetProp('Standorte', json_encode($standorte ?? [$standort]));
    $hub->SetProp('WebFronts', json_encode($ziele ?? [$handy, $kueche]));
    $hub->SetProp('PushAktiv', true);
    foreach ($props as $k => $v) {
        $hub->SetProp($k, $v);
    }
    $GLOBALS['whub_test_sayCalls'] = [];
    $GLOBALS['whub_test_pushCalls'] = [];
    return $hub;
}
function says(): array
{
    return $GLOBALS['whub_test_sayCalls'];
}
function lauf(WarnHub $hub, array $warnungen): void
{
    callPrivate($hub, 'processWarnings', [$warnungen]);
}


function pushes(): array
{
    return $GLOBALS['whub_test_pushCalls'];
}
function nina(string $id, string $severity, string $channel, string $event): array
{
    return ['source' => 'nina', 'channel' => $channel, 'event' => $event, 'headline' => $event . ' im Ortenaukreis'] + warnung($id, $severity);
}

// Live-Variablen: 9001/9002 noch nie beschrieben (0/0), 9003/9004 mit Position.
$GLOBALS['whub_test_variableValues'] = [9001 => 0.0, 9002 => 0.0, 9003 => 48.4785, 9004 => 7.9448];

$bis = time() + 3 * 3600;
function aktiv(string $id, string $standort, string $severity = 'Moderate', ?float $km = null, string $event = 'STURMBÖEN'): array
{
    global $bis;
    $w = ['identifier' => $id, 'standort' => $standort, 'event' => $event, 'headline' => 'Amtliche WARNUNG vor ' . $event,
        'severity' => $severity, 'category' => 'sturm', 'source' => 'nina', 'onset' => date('c', time() - 600),
        'expires' => date('c', $bis), 'description' => 'Es treten Sturmböen auf.', 'instruction' => ''];
    if ($km !== null) {
        $w['distanceKm'] = $km;
    }
    return $w;
}
function karten(string $html): array
{
    preg_match_all('/<div class="whub-card[^"]*" data-key="([^"]*)" data-keys="([^"]*)" data-event="([^"]*)"[^>]*>.*?<div class="whub-card-sub">(.*?)<\/div>/s', $html, $m, PREG_SET_ORDER);
    return array_map(fn ($x) => ['key' => html_entity_decode($x[1]), 'keys' => json_decode(html_entity_decode($x[2]), true), 'event' => $x[3], 'sub' => strip_tags($x[4])], $m);
}
$hub = hub();
$bisText = callPrivate($hub, 'shortTimeLabel', [$bis, time()]);

echo "== Zusammenfassen ==\n";
$k = karten(callPrivate($hub, 'renderKachelAlleWarnungen', [[aktiv('A', 'Mein Standort'), aktiv('A', 'Kohlekasten', 'Moderate', 8.3), aktiv('A', 'Schneeflocke')], time()]));
check('dreimal dieselbe Sturmböen-Warnung -> eine Karte', count($k) === 1);
check('… Unterzeile beginnt mit dem ersten Standort und nennt alle, Entfernung in Klammern', ($k[0]['sub'] ?? '') === 'Mein Standort, Kohlekasten (8 km entfernt), Schneeflocke · bis ' . $bisText . ' Uhr');
check('… data-key bleibt der Schlüssel des ersten Standorts', ($k[0]['key'] ?? '') === 'A|Mein Standort');
check('… data-keys trägt alle drei Schlüssel', ($k[0]['keys'] ?? []) === ['A|Mein Standort', 'A|Kohlekasten', 'A|Schneeflocke']);

$k = karten(callPrivate($hub, 'renderKachelAlleWarnungen', [[aktiv('A', 'Zuhause'), aktiv('B', 'Büro')], time()]));
check('verschiedene identifier, aber gleicher Inhalt und gleiche Zeiten -> eine Karte', count($k) === 1);

$k = karten(callPrivate($hub, 'renderKachelAlleWarnungen', [[aktiv('A', 'Zuhause', 'Severe'), aktiv('A', 'Büro', 'Moderate')], time()]));
check('gleiche Warnung, anderer Schweregrad -> zwei Karten', count($k) === 2);
$anders = aktiv('A', 'Büro');
$anders['expires'] = date('c', $bis + 3600);
$k = karten(callPrivate($hub, 'renderKachelAlleWarnungen', [[aktiv('A', 'Zuhause'), $anders], time()]));
check('anderes Ende -> zwei Karten', count($k) === 2);
$k = karten(callPrivate($hub, 'renderKachelAlleWarnungen', [[aktiv('A', 'Zuhause'), aktiv('H', 'Zuhause', 'Moderate', null, 'HITZE')], time()]));
check('zwei verschiedene Warnungen am selben Ort -> zwei Karten', count($k) === 2);

echo "\n== Einzelner Standort unverändert ==\n";
$k = karten(callPrivate($hub, 'renderKachelAlleWarnungen', [[aktiv('A', 'Home BL', 'Moderate', 8.3)], time()]));
check('Unterzeile wie bisher: "Home BL · 8 km entfernt · bis …"', ($k[0]['sub'] ?? '') === 'Home BL · 8 km entfernt · bis ' . $bisText . ' Uhr');
check('… data-keys mit genau einem Schlüssel', ($k[0]['keys'] ?? []) === ['A|Home BL']);

echo "\n== Reihenfolge und Filter ==\n";
$html = callPrivate($hub, 'renderKachelAlleWarnungen', [[aktiv('A', 'Zuhause'), aktiv('X', 'Zuhause', 'Extreme', null, 'ORKAN'), aktiv('A', 'Büro')], time()]);
$k = karten($html);
check('Extrem-Warnung steht oben, Gruppe darunter', count($k) === 2 && $k[0]['event'] === 'ORKAN' && $k[1]['sub'] === 'Zuhause, Büro · bis ' . $bisText . ' Uhr');
check('Filterleiste: ein Chip je Ereignistyp', substr_count($html, 'class="whub-map-pill" data-event=') === 2);
check('Skript prüft alle Schlüssel einer Karte (keysOf)', str_contains($html, 'function keysOf(c)') && str_contains($html, 'keysOf(c).some('));

echo "\n== Detailtext: Beginn aus onset ==\n";
$morgen0 = mktime(0, 0, 0, (int) date('n'), (int) date('j') + 1);
$dwd = aktiv('D', 'Zuhause');
$dwd['onset'] = date('c', $morgen0);
$dwd['effective'] = date('c', time() - 1800); // Ausgabezeit, Stunden vor dem Ereignis
$html = callPrivate($hub, 'renderKachelAlleWarnungen', [[$dwd], time()]);
check('onset morgen 00:00, effective heute: "Beginn: <morgen> 00:00 Uhr."', str_contains($html, 'Beginn: ' . date('d.m.', $morgen0) . ' 00:00 Uhr.'));
check('… Ausgabezeit nicht als Beginn', !str_contains($html, 'Beginn: ' . date('d.m. H:i', time() - 1800)));
$pegel = aktiv('P', 'Zuhause');
$pegel['onset'] = null;
$pegel['effective'] = date('c', time() - 900); // Messzeit
$html = callPrivate($hub, 'renderKachelAlleWarnungen', [[$pegel], time()]);
check('ohne onset: effective als "Stand: … Uhr.", nicht als Beginn', str_contains($html, 'Stand: ' . date('d.m. H:i', time() - 900) . ' Uhr.') && !str_contains($html, 'Beginn:'));

echo "\n" . ($failures === 0 ? "✅ Alle $checks Prüfungen bestanden." : "❌ $failures von $checks Prüfungen fehlgeschlagen.") . "\n";
exit($failures === 0 ? 0 : 1);
