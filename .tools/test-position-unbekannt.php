<?php

/**
 * Prüfstand WarnHub 1.24.1 -- mobile Standorte ohne Position (0/0) gelten
 * als "Position unbekannt": kein Abgleich, kein Kartenpunkt, Hinweis im
 * Formular. Fund der IPSView-Sitzung 27.12.2026 auf Privat (zwei mobile
 * Standorte auf 0/0, in der Karte grün). Kein Netzzugriff.
 *
 *   php .tools/test-position-unbekannt.php    # 0 = alle Prüfungen bestanden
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
function IPS_GetParent(int $id): int
{
    return 1;
}
$unbekannt = ['Name' => 'Svetlana', 'Lat' => 0.0, 'Lon' => 0.0, 'QuellVarLat' => 9001, 'QuellVarLon' => 9002] + $standort;
$bekannt = ['Name' => 'Dietmar', 'Lat' => 0.0, 'Lon' => 0.0, 'QuellVarLat' => 9003, 'QuellVarLon' => 9004] + $standort;
// Warnung genau bei 0/0 -- vorher hätte der 0/0-Standort sie "getroffen".
$nullInsel = ['circles' => [['lat' => 0.0, 'lon' => 0.0, 'radiusKm' => 50.0]], 'areaDesc' => 'Golf von Guinea'] + warnung('N', 'Severe');

echo "== Koordinaten ==\n";
$hub = hub();
check('Live-Variablen 0/0: known = false', callPrivate($hub, 'resolveStandortCoords', [$unbekannt])['known'] === false);
check('Live-Variablen mit Position: known = true', callPrivate($hub, 'resolveStandortCoords', [$bekannt])['known'] === true);
check('fester Standort mit Koordinaten: known = true', callPrivate($hub, 'resolveStandortCoords', [$standort])['known'] === true);
check('Längengrad 0, Breitengrad gesetzt (Greenwich-Meridian): known = true', callPrivate($hub, 'resolveStandortCoords', [['Lat' => 51.48, 'Lon' => 0.0, 'QuellVarLat' => 0, 'QuellVarLon' => 0]])['known'] === true);

echo "\n== Abgleich ==\n";
$hub = hub($tag + ['MobilZusammenfassenKm' => 0], null, [$unbekannt]);
lauf($hub, [$nullInsel]);
check('Warnung bei 0/0, Standort ohne Position: kein Push', count(pushes()) === 0);
$hub = hub($tag + ['MobilZusammenfassenKm' => 0], null, [$unbekannt, $bekannt]);
lauf($hub, [warnung('A', 'Severe')]);
check('Warnung am echten Ort: nur der Standort mit Position meldet', count(pushes()) === 1 && str_starts_with(pushes()[0][3], 'Dietmar:'));

echo "\n== Karte ==\n";
$hub = hub([], null, [$unbekannt, $bekannt]);
$html = callPrivate($hub, 'renderKachelKarte', [[]]);
preg_match('/var markers = (\[.*?\]);/', $html, $m);
$marker = json_decode($m[1] ?? '[]', true);
check('nur der Standort mit Position bekommt einen Punkt', count($marker) === 1 && $marker[0]['name'] === 'Dietmar');
check('Hinweis "Position unbekannt: Svetlana" unter der Karte', str_contains($html, 'Position unbekannt: Svetlana'));
$hub = hub([], null, [$unbekannt]);
$html = callPrivate($hub, 'renderKachelKarte', [[]]);
check('nur Standorte ohne Position: keine leere Karte, sondern Hinweis', !str_contains($html, 'var markers') && str_contains($html, 'Position unbekannt: Svetlana'));

echo "\n== Formular ==\n";
$hub = hub([], null, [$unbekannt, $bekannt]);
$zeile = callPrivate($hub, 'mobileStandorteStatusLine', []);
check('Statuszeile warnt (⚠️) und nennt Svetlana mit Position unbekannt', str_starts_with($zeile, '⚠️') && str_contains($zeile, 'Svetlana: Position unbekannt'));
check('… Dietmar weiter mit Koordinaten', str_contains($zeile, 'Dietmar: 48,4785 / 7,9448'));
check('standorteOhnePosition() = [Svetlana]', callPrivate($hub, 'standorteOhnePosition', []) === ['Svetlana']);

echo "\n" . ($failures === 0 ? "✅ Alle $checks Prüfungen bestanden." : "❌ $failures von $checks Prüfungen fehlgeschlagen.") . "\n";
exit($failures === 0 ? 0 : 1);
