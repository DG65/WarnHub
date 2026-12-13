<?php

/**
 * Prüfstand Abrufausfälle (WarnHub 1.24.0) -- Praxis-Fund baslerleckerli,
 * Symcon-Forum, 13.12.2026: "fetchMeteoalarmCountry: Meteoalarm-Feed für
 * switzerland nicht erreichbar" rund 120-mal in zwei Tagen, etwa alle
 * 10 Minuten. Ein Aussetzer gehört nur ins Debug; ins Meldungslog erst nach
 * einer Stunde Ausfall am Stück, dann höchstens alle 6 Stunden. Kein Netzzugriff.
 *
 *   php .tools/test-quellausfall.php    # 0 = alle Prüfungen bestanden
 */

$GLOBALS['whub_test_log'] = [];
function IPS_GetName(int $id): string
{
    return '#' . $id;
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
        $GLOBALS['whub_test_log'][] = $Message;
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


function logs(): int
{
    return count($GLOBALS['whub_test_log']);
}
$hub = new WarnHub();
$hub->Create();
$t0 = 1_800_000_000;
// Über $GLOBALS, nicht per Pfeilfunktion: die hielte die erste Instanz fest.
$fail = function (int $t, string $key = 'meteoalarm-switzerland'): void {
    callPrivate($GLOBALS['hub'], 'fetchFailed', [$key, 'fetchMeteoalarmCountry', 'Meteoalarm-Feed für „switzerland“ nicht erreichbar.', $t]);
};

echo "== Einzelne Aussetzer ==\n";
$fail($t0);
check('erster Aussetzer: keine Meldung im Log', logs() === 0);
$fail($t0 + 600);
$fail($t0 + 1800);
$fail($t0 + 3000);
check('50 Minuten Ausfall (6 Abrufe): weiter keine Meldung', logs() === 0);
callPrivate($hub, 'fetchSucceeded', ['meteoalarm-switzerland']);
$fail($t0 + 3600);
$fail($t0 + 3600 + 3000);
check('Erfolg dazwischen setzt zurück: nach 50 min wieder still', logs() === 0);

echo "\n== Dauerhafter Ausfall ==\n";
$hub = new WarnHub();
$hub->Create();
$GLOBALS['whub_test_log'] = [];
for ($t = $t0; $t <= $t0 + 3600; $t += 600) {
    $fail($t);
}
check('nach 1 Stunde am Stück: genau eine Meldung', logs() === 1);
check('… nennt Beginn und Takt', str_contains($GLOBALS['whub_test_log'][0], 'seit ' . date('d.m. H:i', $t0)) && str_contains($GLOBALS['whub_test_log'][0], '6 Stunden'));
check('… mit Quelle und Text', str_starts_with($GLOBALS['whub_test_log'][0], 'fetchMeteoalarmCountry: Meteoalarm-Feed'));
for ($t = $t0 + 4200; $t < $t0 + 3600 + 6 * 3600; $t += 600) {
    $fail($t);
}
check('weitere 6 Stunden alle 10 min: keine zweite Meldung', logs() === 1);
$fail($t0 + 3600 + 6 * 3600);
check('nach 6 Stunden: zweite Meldung', logs() === 2);
$zwei = 2 * 24 * 3600 / 600;
$GLOBALS['whub_test_log'] = [];
$hub = new WarnHub();
$hub->Create();
for ($i = 0; $i < $zwei; $i++) {
    $fail($t0 + $i * 600);
}
check('zwei Tage Dauerausfall: höchstens 8 statt 288 Meldungen', logs() <= 8 && logs() >= 7);

echo "\n== Quellen getrennt ==\n";
$hub = new WarnHub();
$hub->Create();
$GLOBALS['whub_test_log'] = [];
$fail($t0, 'bafu');
$fail($t0 + 3600, 'sed');
check('andere Quelle startet eigene Frist', logs() === 0);
$fail($t0 + 3600, 'bafu');
check('… BAFU nach 1 Stunde gemeldet', logs() === 1 && str_contains($GLOBALS['whub_test_log'][0], 'seit'));
callPrivate($hub, 'fetchSucceeded', ['sed']);
$state = json_decode($hub->ReadAttributeString('QuellAusfall'), true);
check('Erfolg löscht nur die eigene Quelle', isset($state['bafu']) && !isset($state['sed']));

echo "\n" . ($failures === 0 ? "✅ Alle $checks Prüfungen bestanden." : "❌ $failures von $checks Prüfungen fehlgeschlagen.") . "\n";
exit($failures === 0 ? 0 : 1);
