<?php

/**
 * Prüfstand für die Ziele der Schutzaktionen-Suche (seit 1.28.1): welche
 * Variable eines Geräts die Suche vorschlägt und welche nie. Nachbildung der
 * Geräte auf Privat vom 28.12.2026.
 *
 *   php .tools/test-schutzziele.php    # 0 = alle Prüfungen bestanden
 */

const WEBFRONT_GUID = '{3565B1F2-8F7B-4311-A4B6-1BF1D868F39E}';
const KACHEL_VISU_GUID = '{B5B875BB-9B76-45FD-4E67-2607E45B3AC4}';
const OTHER_MODULE_GUID = '{00000000-0000-0000-0000-000000000000}';
// Frei erfundene GUID, unter der die Kachel-Visualisierung in DIESEM Test
// tatsächlich registriert ist -- bewusst NICHT identisch mit
// KACHEL_VISU_GUID, um exakt Dietmars Live-Fund nachzustellen: die
// exakte GUID liefert null Treffer, erst die Namenssuche ("kachel" im
// Modulnamen) findet die echte Instanz.
const KACHEL_VISU_GUID_ACTUAL = '{11111111-1111-1111-1111-111111111111}';
const TELEGRAM_BOT_GUID = '{32464EBD-4CCC-6174-4031-5AA374F7CD8D}';
// Ebenfalls bewusst über eine Fake-GUID + Namenssuche aufgelöst, analog zu
// KACHEL_VISU_GUID_ACTUAL -- prüft den Rückfallpfad auch für den zweiten,
// neu hinzugekommenen Push-Kanal (nicht nur den ersten).
const PUSHOVER_GUID_ACTUAL = '{22222222-2222-2222-2222-222222222222}';
// Ebenfalls bewusst über eine Fake-GUID + Namenssuche aufgelöst -- prüft den
// Rückfallpfad auch für den dritten, neu hinzugekommenen Push-Kanal (E-Mail).
const SMTP_GUID_ACTUAL = '{33333333-3333-3333-3333-333333333333}';
// Ebenfalls bewusst über eine Fake-GUID + Namenssuche aufgelöst -- prüft den
// Rückfallpfad auch für den vierten, neu hinzugekommenen Push-Kanal
// (Notification Control, 01.10.2026, Praxis-Fund tomfes).
const NOTIFICATION_CONTROL_GUID_ACTUAL = '{44444444-4444-4444-4444-444444444444}';
// Echte, live gegen Dietmars System verifizierte Symcon-Konstante (07.09.2026) --
// nicht selbst erfunden.
const VARIABLE_PRESENTATION_SHUTTER = '{6075FC22-69AF-B110-3749-C24138883082}';


// Nachbildung der Geräte auf Privat (28.12.2026, Lauf des Assistenten mit
// Gerätesuche), IDs neu vergeben. Was die Verschattung dort wirklich steuert,
// ist die Messlatte: Z-Wave "Position" (IntensityVariable, ~Shutter) und
// Shelly "Aktion Position" (cover_0_current_pos_ExtraAction, Rollladen-
// Darstellung). Alles andere darf die Suche nicht vorschlagen.
$GLOBALS['whub_test_tree'] = [
    0 => [30, 31, 32, 33, 34, 35, 36, 37, 38],
    30 => [301, 302, 303, 304],
    31 => [311, 312, 313, 314],
    32 => [321, 322, 323],
    33 => [331],
    34 => [341],
    35 => [351],
    36 => [364, 361, 362, 363],
    37 => [371, 372],
    38 => [381],
];
$o = fn (int $typ, string $name, string $ident = '') => ['ObjectType' => $typ, 'ObjectName' => $name, 'ObjectIdent' => $ident];
$GLOBALS['whub_test_objects'] = [
    30 => $o(1, 'Markise'),
    301 => $o(2, 'Sicherung (lokal)', 'ProtectionVariable'),
    302 => $o(2, 'Status', 'StatusVariable'),
    303 => $o(2, 'Position', 'IntensityVariable'),
    304 => $o(2, 'Sicherung (RF)', 'ProtectionRFVariable'),
    31 => $o(1, 'Jalousie-Kind-1'),
    311 => $o(2, 'Lamellenposition', 'cover_0_slat_pos'),
    312 => $o(2, 'Aktion Status', 'cover_0_state_ExtraAction'),
    313 => $o(2, 'Aktion Position', 'cover_0_current_pos_ExtraAction'),
    314 => $o(2, 'Aktuelle Position', 'cover_0_current_pos'),
    32 => $o(1, 'NRG-Stack Verschattung'),
    321 => $o(2, 'Automatik Jalousie Schlafzimmer', 'Aktiv313'),
    322 => $o(2, 'Automatik Markise', 'Aktiv303'),
    323 => $o(2, 'Status', 'Status'),
    33 => $o(1, 'DG65-Toolkit Automat'),
    331 => $o(2, 'Jalousien morgens auf, abends zu · gesperrt', 'l_a8737a'),
    34 => $o(1, 'Jalousien Drehwinkel Wohnzimmer'),
    341 => $o(2, 'Drehwinkel', 'Status'),
    35 => $o(1, 'Jalousien Position Wohnzimmer'),
    351 => $o(2, 'Position', 'Status'),
    36 => $o(1, 'Jalousie Wohnen Rechts'),
    361 => $o(2, 'Status', 'StatusVariable'),
    362 => $o(2, 'Sicherung (RF)', 'ProtectionRFVariable'),
    363 => $o(2, 'Position', 'IntensityVariable'),
    364 => $o(2, 'Zielposition', 'target'),
    37 => $o(1, 'Garagentor'),
    371 => $o(2, 'Sperre', 'lock'),
    372 => $o(2, 'Tor', 'door'),
    38 => $o(1, 'Kohlekasten'),
    381 => $o(2, 'Hupe', 'act_honk'),
];
$v = fn (int $typ, string $profil = '', bool $aktion = true, bool $rollladen = false) => ['VariableType' => $typ, 'VariableProfile' => $profil, 'VariableCustomProfile' => '', 'VariableAction' => $aktion ? 1 : 0, 'VariablePresentation' => $rollladen ? ['PRESENTATION' => VARIABLE_PRESENTATION_SHUTTER] : []];
$GLOBALS['whub_test_variables'] = [
    301 => $v(1, '~Protection.ZWave'),
    302 => $v(0, '~Switch'),
    303 => $v(1, '~Shutter'),
    304 => $v(1, '~ProtectionRF.ZWave'),
    311 => $v(1),
    312 => $v(3),
    313 => $v(1, '', true, true),
    314 => $v(1, '', false),
    321 => $v(0, '~Switch'),
    322 => $v(0, '~Switch'),
    323 => $v(3, '', false),
    331 => $v(0),
    341 => $v(1, '~Lamella'),
    351 => $v(1, '~Shutter'),
    361 => $v(0, '~Switch'),
    362 => $v(1, '~ProtectionRF.ZWave'),
    363 => $v(1, '~Shutter'),
    364 => $v(1),
    371 => $v(0, '~Switch'),
    372 => $v(0, '~Switch'),
    381 => $v(0),
];
$GLOBALS['whub_test_instancesByModule'] = [];
$GLOBALS['whub_test_moduleNames'] = [];

function IPS_GetChildrenIDs(int $id): array
{
    return $GLOBALS['whub_test_tree'][$id] ?? [];
}
function IPS_GetObject(int $id)
{
    return $GLOBALS['whub_test_objects'][$id] ?? false;
}
function IPS_GetVariable(int $id)
{
    return $GLOBALS['whub_test_variables'][$id] ?? false;
}
function IPS_VariableExists(int $id): bool
{
    return isset($GLOBALS['whub_test_variables'][$id]);
}
function IPS_GetName(int $id): string
{
    return $GLOBALS['whub_test_objects'][$id]['ObjectName'] ?? '';
}
function IPS_GetParent(int $id): int
{
    foreach ($GLOBALS['whub_test_tree'] as $parentID => $children) {
        if (in_array($id, $children, true)) {
            return $parentID;
        }
    }
    return 0;
}
function IPS_GetInstanceListByModuleID(string $guid): array
{
    return [];
}
function IPS_InstanceExists(int $id): bool
{
    return ($GLOBALS['whub_test_objects'][$id]['ObjectType'] ?? -1) === 1;
}
function IPS_GetModuleList(): array
{
    return [];
}
function IPS_GetModule(string $guid): array
{
    return ['ModuleName' => 'Irgendwas'];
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
    public array $formFieldUpdates = [];
    public function UpdateFormField($n, $k, $v)
    {
        $this->formFieldUpdates[] = [$n, $k, $v];
    }
    /** Letzter 'values'-Schreibzugriff auf ein bestimmtes Listenfeld -- ein Discovery-Aufruf schreibt inzwischen ZWEI Felder ('values' und 'rowCount'), 'values' ist das für die Tests relevante. */
    public function lastValuesUpdate(string $fieldName): ?array
    {
        for ($i = count($this->formFieldUpdates) - 1; $i >= 0; $i--) {
            [$n, $k, $v] = $this->formFieldUpdates[$i];
            if ($n === $fieldName && $k === 'values') {
                return [$n, $k, $v];
            }
        }
        return null;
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

$zeilen = function (WarnHub $h): array {
    [, , $json] = $h->lastValuesUpdate('Schutzaktionen') ?? [null, null, '[]'];
    return json_decode((string) $json, true) ?: [];
};
$nie = [301, 302, 304, 311, 312, 314, 321, 322, 323, 331, 341, 361, 362, 371];

echo "== Knopf „Suchen“: richtige Variable je Gerät ==\n";
$hub = new WarnHub();
$hub->Create();
$msg = $hub->DiscoverSchutzaktionen();
$rows = $zeilen($hub);
$ziele = array_column($rows, 'ZielVariableID');
sort($ziele);
check('genau sechs Funde: 303, 313, 351, 363, 372, 381 -- ' . json_encode($ziele), $ziele === [303, 313, 351, 363, 372, 381]);
check('Meldung nennt 6 neue', str_contains($msg, '6 neue'));
check('Z-Wave-Markise: "Position" statt der ersten schaltbaren "Sicherung (lokal)"', in_array(303, $ziele, true) && !in_array(301, $ziele, true));
check('Z-Wave-Jalousie: "Position" statt "Status" (~Switch) oder "Sicherung (RF)"', in_array(363, $ziele, true) && !in_array(361, $ziele, true) && !in_array(362, $ziele, true));
check('Shelly: "Aktion Position" statt "Lamellenposition" oder "Aktion Status"', in_array(313, $ziele, true) && !in_array(311, $ziele, true) && !in_array(312, $ziele, true));
check('Shelly: nur EINE Zeile, obwohl Instanz UND Variable passen', count(array_filter($rows, fn ($r) => $r['ZielVariableID'] === 313)) === 1);
check('Verschattung "Automatik Jalousie …" und "Automatik Markise" nicht vorgeschlagen', !in_array(321, $ziele, true) && !in_array(322, $ziele, true));
check('Automat "… gesperrt" nicht vorgeschlagen', !in_array(331, $ziele, true));
check('Gruppe "Drehwinkel" (~Lamella) nicht vorgeschlagen, Gruppe "Position" (~Shutter) schon', !in_array(341, $ziele, true) && in_array(351, $ziele, true));
check('Garage: "Sperre" übersprungen, "Tor" genommen', in_array(372, $ziele, true) && !in_array(371, $ziele, true));
check('zwei taugliche Variablen: die sicherere (~Shutter) gewinnt vor der ersten (nur Name "position")', in_array(363, $ziele, true) && !in_array(364, $ziele, true));
check('Auto-Hupe (kein Rollladen) unverändert gefunden', in_array(381, $ziele, true));
check('keine Variable aus der Ausschlussliste', array_intersect($nie, $ziele) === []);
check('Knopf: Funde aktiv wie bisher (Dietmars Wunsch 04.09.2026)', count(array_filter($rows, fn ($r) => $r['Aktiv'] === true)) === 6);
check('keine Warnung ohne bestehende Zeilen', !str_contains($msg, '⚠️'));

echo "\n== Assistent: Funde ausgeschaltet ==\n";
$hub2 = new WarnHub();
$hub2->Create();
$msg2 = callPrivate($hub2, 'schutzaktionenSuchen', [false]);
$rows2 = $zeilen($hub2);
check('dieselben sechs Funde', count($rows2) === 6);
check('alle sechs AUSGESCHALTET', count(array_filter($rows2, fn ($r) => $r['Aktiv'] === false)) === 6);
check('Meldung sagt "ausgeschaltet" und "Zielwert" -- ' . $msg2, mb_stripos($msg2, 'ausgeschaltet') !== false && str_contains($msg2, 'Zielwert'));

echo "\n== Bestehende Zeilen: prüfen, nicht ändern ==\n";
$zeile = fn (string $name, int $vid, string $typ, bool $aktiv, int $skript = 0) => ['Name' => $name, 'Aktiv' => $aktiv, 'Typ' => $typ, 'MinSeverity' => 3, 'StandortFilter' => '', 'ZielVariableID' => $vid, 'ZielWert' => 0, 'ZustandsVariableID' => 0, 'ZielSkriptID' => $skript, 'AutoOffSekunden' => 0, 'KatSturm' => true, 'KatHagel' => true, 'KatStarkregen' => false, 'KatGewitter' => false, 'KatSchnee' => false, 'KatHitze' => false, 'KatRauch' => false];
$bestand = [
    $zeile('Markise Sicherung', 301, 'markise', true),
    $zeile('Automatik Schlafzimmer', 321, 'raffstore', true),
    $zeile('Drehwinkel Gruppe', 341, 'raffstore', true),
    $zeile('Markise Position', 303, 'markise', true),
    $zeile('Kohlekasten Hupe', 381, 'sirene', true),
    $zeile('Skript-Rollladen', 0, 'raffstore', true, 777),
    $zeile('Gelöschte Variable', 99999, 'raffstore', true),
    $zeile('Sicherung RF aus', 304, 'markise', false),
];
$hub3 = new WarnHub();
$hub3->Create();
$hub3->SetProp('Schutzaktionen', json_encode($bestand));
$msg3 = $hub3->DiscoverSchutzaktionen();
$rows3 = $zeilen($hub3);
check('Warnung nennt die drei falschen aktiven Zeilen -- ' . $msg3, str_contains($msg3, '⚠️') && str_contains($msg3, 'Markise Sicherung') && str_contains($msg3, 'Automatik Schlafzimmer') && str_contains($msg3, 'Drehwinkel Gruppe'));
check('… nicht die richtigen, das Skript, die gelöschte Variable und die ausgeschaltete Zeile', !str_contains($msg3, 'Markise Position') && !str_contains($msg3, 'Kohlekasten Hupe') && !str_contains($msg3, 'Skript-Rollladen') && !str_contains($msg3, 'Gelöschte Variable') && !str_contains($msg3, 'Sicherung RF aus'));
check('bestehende Zeilen bleiben unverändert (auch die falschen)', array_slice($rows3, 0, 8) === json_decode(json_encode($bestand), true));
check('neu dazu nur die fehlenden: 313, 351, 363, 372', array_column(array_slice($rows3, 8), 'ZielVariableID') === [313, 351, 363, 372]);

echo "\n== Rang einzelner Variablen ==\n";
check('Rollladen-Darstellung = 3', callPrivate($hub, 'schutzzielRang', [313, 'raffstore']) === 3);
check('Profil ~Shutter = 2', callPrivate($hub, 'schutzzielRang', [303, 'markise']) === 2);
check('ohne Aktion = 0', callPrivate($hub, 'schutzzielRang', [314, 'raffstore']) === 0);
check('Text-Variable = 0', callPrivate($hub, 'schutzzielRang', [312, 'raffstore']) === 0);
check('Ausschluss-Wort gilt für jeden Typ (Sirene "Automatik …" = 0)', callPrivate($hub, 'schutzzielRang', [321, 'sirene']) === 0);
check('Schalter bei Garage erlaubt (1)', callPrivate($hub, 'schutzzielRang', [372, 'garage']) === 1);

echo "\n" . ($failures === 0 ? "✅ Alle $checks Prüfungen bestanden.\n" : "❌ $failures von $checks Prüfungen fehlgeschlagen.\n");
exit($failures === 0 ? 0 : 1);
