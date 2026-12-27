<?php

/**
 * Prüfstand WarnHub 1.24.0 -- Countdown bis Beginn (Push und Kachel),
 * Schutzaktionen im Push ("was im Haus passiert") und Ausnahmen für die
 * Ruhezeit je Warnart (Bevölkerungsschutz, Hochwasser, Rauch). Dietmar
 * 26.12.2026: "Fang mit dem 10.0-Fehler an, dann 1.24.0". Kein Netzzugriff.
 *
 *   php .tools/test-1-24.php    # 0 = alle Prüfungen bestanden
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
$markise = ['Name' => 'Markise Terrasse', 'Aktiv' => true, 'Typ' => 'markise', 'KatSturm' => true, 'KatHagel' => true, 'MinSeverity' => 2,
    'StandortFilter' => '', 'ZielVariableID' => 5001, 'ZielWert' => 0, 'ZustandsVariableID' => 0, 'ZielSkriptID' => 0, 'AutoOffSekunden' => 60];
$garage = ['Name' => 'Garagentor', 'Typ' => 'garage', 'KatSturm' => false, 'KatHagel' => true, 'ZielVariableID' => 5002] + $markise;
$GLOBALS['whub_test_variableValues'] = [5001 => 100, 5002 => 1];

echo "== Abstand als Text ==\n";
$hub = hub();
foreach ([[2 * 60, 'in 5 Min.'], [40 * 60, 'in 40 Min.'], [120 * 60, 'in 2 Std.'], [130 * 60, 'in 2 Std. 10 Min.'], [26 * 3600, 'in 1 Tag'], [3 * 86400, 'in 3 Tagen']] as [$sek, $soll]) {
    $ist = callPrivate($hub, 'relativeTimeText', [$sek]);
    check(sprintf('%d s -> "%s" (ist "%s")', $sek, $soll, $ist), $ist === $soll);
}

echo "\n== Countdown im Push ==\n";
$hub = hub($tag);
lauf($hub, [warnung('A', 'Severe', 3 * 3600, 6 * 3600)]);
$text = pushes()[0][3] ?? '';
check('Beginn in 3 h: "Beginnt … (in 3 Std.)."', str_contains($text, 'Beginnt ') && str_contains($text, '(in 3 Std.).'));
check('… vor "Gültig bis"', strpos($text, 'Beginnt ') < strpos($text, 'Gültig bis'));
$hub = hub($tag);
lauf($hub, [warnung('A', 'Severe')]);
check('laufende Warnung: kein "Beginnt"', !str_contains(pushes()[0][3] ?? '', 'Beginnt'));
$hub = hub($tag);
lauf($hub, [warnung('A', 'Severe', 10 * 60, 3600)]);
check('Beginn in 10 Min.: kein Countdown (erst ab 15 Min.)', !str_contains(pushes()[0][3] ?? '', 'Beginnt'));

echo "\n== Schutzaktionen im Push ==\n";
$hub = hub($tag + ['Schutzaktionen' => json_encode([$markise, $garage]), 'SchutzaktionVorlaufMinuten' => 30]);
$GLOBALS['whub_test_requestActionCalls'] = [];
lauf($hub, [warnung('A', 'Severe')]);
$text = pushes()[0][3] ?? '';
check('laufender Sturm: "Schutzaktionen: Markise Terrasse jetzt."', str_contains($text, 'Schutzaktionen: Markise Terrasse jetzt.'));
check('… Garagentor (nur Hagel) nicht genannt', !str_contains($text, 'Garagentor'));
check('… Markise wirklich ausgelöst', count($GLOBALS['whub_test_requestActionCalls']) === 1 && $GLOBALS['whub_test_requestActionCalls'][0][0] === 5001);

$beginn = time() + 3 * 3600;
$hub = hub($tag + ['Schutzaktionen' => json_encode([$markise]), 'SchutzaktionVorlaufMinuten' => 30]);
$GLOBALS['whub_test_requestActionCalls'] = [];
lauf($hub, [warnung('A', 'Severe', 3 * 3600, 6 * 3600)]);
$text = pushes()[0][3] ?? '';
$zeit = $beginn - 1800;
$soll = date('Y-m-d', $zeit) === date('Y-m-d') ? 'Markise Terrasse um ' . date('H:i', $zeit) : 'Markise Terrasse ' . callPrivate($hub, 'shortTimeLabel', [$zeit, time()]);
check('Sturm in 3 h, Vorlauf 30 Min.: "' . $soll . '"', str_contains($text, 'Schutzaktionen: ' . $soll . '.'));
check('… noch nicht ausgelöst', count($GLOBALS['whub_test_requestActionCalls']) === 0);
$GLOBALS['whub_test_pushCalls'] = [];
lauf($hub, [warnung('A', 'Severe', 3 * 3600, 6 * 3600)]);
check('nächster Abruf: kein zweiter Push', count(pushes()) === 0);

$hub = hub($tag + ['Schutzaktionen' => json_encode([$markise])]);
lauf($hub, [warnung('A', 'Moderate')]);
$GLOBALS['whub_test_pushCalls'] = [];
lauf($hub, [warnung('A', 'Moderate'), warnung('B', 'Severe')]);
check('Hochstufung nach schon ausgelöster Markise: Markise nicht erneut genannt', count(pushes()) === 1 && str_contains(pushes()[0][3], 'Hochgestuft') && !str_contains(pushes()[0][3], 'Schutzaktionen'));

$hub = hub($tag + ['Schutzaktionen' => json_encode([['MinSeverity' => 4] + $markise])]);
lauf($hub, [warnung('A', 'Severe')]);
check('Aktion erst ab Extrem: bei Severe nicht genannt', !str_contains(pushes()[0][3] ?? '', 'Schutzaktionen'));
$auto = ['Name' => 'Auto', 'QuellVarLat' => 8001, 'QuellVarLon' => 8002] + $standort;
$GLOBALS['whub_test_variableValues'] += [8001 => 48.4785, 8002 => 7.9448];
$hub = hub($tag + ['Schutzaktionen' => json_encode([$markise]), 'MobilZusammenfassenKm' => 0], null, [$auto]);
lauf($hub, [warnung('A', 'Severe')]);
check('nur mobiler Standort getroffen: Markise (ohne Filter) nicht genannt', count(pushes()) === 1 && !str_contains(pushes()[0][3], 'Schutzaktionen'));

echo "\n== Ruhezeit-Ausnahmen ==\n";
$ruhe = $nacht + ['RuhezeitAktiv' => true, 'RuhezeitMinSeverity' => 3, 'RuhezeitSammelmeldung' => false];
$hub = hub($ruhe);
lauf($hub, [nina('M', 'Moderate', 'mowas', 'Gefahreninformation')]);
check('MoWaS Moderate nachts, ohne Ausnahme: still', count(pushes()) === 0);
$hub = hub($ruhe + ['RuhezeitDurchBevoelkerungsschutz' => true]);
lauf($hub, [nina('M', 'Moderate', 'mowas', 'Gefahreninformation')]);
check('… mit Ausnahme Bevölkerungsschutz: Push', count(pushes()) === 1);
$hub = hub($ruhe + ['RuhezeitDurchBevoelkerungsschutz' => true]);
lauf($hub, [nina('K', 'Moderate', 'katwarn', 'Gefahreninformation'), nina('B', 'Moderate', 'biwapp', 'Warnung Trinkwasser')]);
check('… KATWARN und BIWAPP ebenso', count(pushes()) === 2);
$hub = hub($ruhe + ['RuhezeitDurchBevoelkerungsschutz' => true]);
lauf($hub, [warnung('D', 'Moderate')]);
check('… DWD-Sturm Moderate bleibt still (kein Bevölkerungsschutz)', count(pushes()) === 0);
$hub = hub($ruhe + ['RuhezeitDurchBevoelkerungsschutz' => true]);
lauf($hub, [['source' => 'alertswiss_ch'] + nina('S', 'Moderate', '', 'Felssturz')]);
check('… Alertswiss zählt als Bevölkerungsschutz', count(pushes()) === 1);

$hub = hub($ruhe);
lauf($hub, [nina('H', 'Moderate', 'lhp', 'Hochwasser')]);
check('Hochwasser Moderate nachts, ohne Ausnahme: still', count(pushes()) === 0);
$hub = hub($ruhe + ['RuhezeitDurchHochwasser' => true]);
lauf($hub, [nina('H', 'Moderate', 'lhp', 'Hochwasser')]);
check('… mit Ausnahme Hochwasser: Push', count(pushes()) === 1);
$hub = hub($ruhe + ['RuhezeitDurchRauch' => true]);
lauf($hub, [nina('H', 'Moderate', 'lhp', 'Hochwasser')]);
check('… Ausnahme nur Rauch: Hochwasser bleibt still', count(pushes()) === 0);
$hub = hub($ruhe + ['RuhezeitDurchRauch' => true]);
lauf($hub, [nina('R', 'Moderate', 'mowas', 'Rauchentwicklung nach Großbrand')]);
check('Rauch mit Ausnahme Rauch: Push', count(pushes()) === 1);

$hub = hub($nacht);
lauf($hub, [nina('H', 'Severe', 'lhp', 'Hochwasser')]);
check('Durchsage nachts (Schwelle Extrem): Hochwasser Severe ohne Ausnahme still', count(says()) === 0);
$hub = hub($nacht + ['RuhezeitDurchHochwasser' => true]);
lauf($hub, [nina('H', 'Severe', 'lhp', 'Hochwasser')]);
check('… mit Ausnahme: angesagt (Tagesschwelle Severe)', count(says()) === 1);
$hub = hub($nacht + ['RuhezeitDurchHochwasser' => true]);
lauf($hub, [nina('H', 'Moderate', 'lhp', 'Hochwasser')]);
check('… Moderate bleibt unter der Tagesschwelle: still', count(says()) === 0);

echo "\n== Kacheln ==\n";
$hub = hub();
$morgen6 = mktime(6, 0, 0, (int) date('n'), (int) date('j') + 1);
$morgen12 = mktime(12, 0, 0, (int) date('n'), (int) date('j') + 1);
$w = ['onset' => date('c', $morgen6), 'expires' => date('c', $morgen12)];
check('beginnt morgen: " · ab morgen 06:00 bis 12:00 Uhr"', callPrivate($hub, 'tileWindowSuffix', [$w, time()]) === ' · ab morgen 06:00 bis 12:00 Uhr');
$w = ['onset' => date('c', time() - 600), 'expires' => date('c', $morgen12)];
check('läuft schon, endet morgen: " · bis morgen 12:00 Uhr"', callPrivate($hub, 'tileWindowSuffix', [$w, time()]) === ' · bis morgen 12:00 Uhr');
check('ohne Zeiten: leer', callPrivate($hub, 'tileWindowSuffix', [[], time()]) === '');
$aktiv = [['identifier' => 'x', 'standort' => 'Zuhause', 'event' => 'Sturm', 'headline' => '', 'severity' => 'Severe', 'category' => 'sturm', 'source' => 'test',
    'onset' => date('c', $morgen6), 'expires' => date('c', $morgen12)]];
$html = callPrivate($hub, 'renderKachelAlleWarnungen', [$aktiv, time()]);
check('Alle Warnungen: Countdown-Feld mit Beginn und Ende', str_contains($html, 'class="whub-countdown" data-onset="' . $morgen6 . '" data-expires="' . $morgen12 . '"'));
check('… Texte deutsch mit {}-Platzhaltern', str_contains($html, '"starts":"beginnt {t}"') && str_contains($html, '"hm":"in {h} Std. {m} Min."'));
check('… kein sprintf-Rest im Skript', !preg_match('/%\d?\$?[ds]/', substr($html, strpos($html, 'var cdT'))));
$html = callPrivate($hub, 'renderKachelUebersicht', [$aktiv, time()]);
check('Übersicht: "ab morgen 06:00 bis 12:00 Uhr"', str_contains($html, 'ab morgen 06:00 bis 12:00 Uhr'));

echo "\n" . ($failures === 0 ? "✅ Alle $checks Prüfungen bestanden." : "❌ $failures von $checks Prüfungen fehlgeschlagen.") . "\n";
exit($failures === 0 ? 0 : 1);
