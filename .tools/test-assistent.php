<?php

/**
 * Prüfstand WarnHub 1.28.0 -- Einrichtungsassistent (Symcon 9.1: PopupAlert
 * mit mehreren Seiten). Dietmar 27.12.2026: "Ja, bau den Einrichtungsassistenten".
 *
 * Geprüft werden die Regeln aus SUITE.md "Einrichtungsassistent": Die
 * Seitenskripte laufen hier wie in Symcon -- jedes nur mit den Feldern der
 * eigenen Seite (Regel 6, fremde Variablen = Fehler), mit genau so vielen
 * Argumenten wie die WHUB_-Funktion Parameter hat (Regel 7). Jeder
 * UpdateFormField-Aufruf wird mitgeschrieben (Regel 2: nie auf Select,
 * SelectLocation oder Listen des Assistenten). Kein IPS_SetProperty.
 * Der Assistent schreibt nur ins offene Formular; ob die Console das beim
 * "Änderungen übernehmen" speichert, kann nur ein Test am Gerät zeigen
 * (SUITE.md Regel 4).
 *
 *   php .tools/test-assistent.php    # 0 = alle Prüfungen bestanden
 */

$GLOBALS['whub_test_kernel'] = '9.1';
$GLOBALS['whub_test_instances'] = [];   // GUID => [IDs]
$GLOBALS['whub_test_objects'] = [];     // ID => ['name','parent','type','value','ident']
$GLOBALS['whub_test_properties'] = [];  // ID => [Name => Wert]

function IPS_GetKernelVersion(): string
{
    return $GLOBALS['whub_test_kernel'];
}
function IPS_GetInstanceListByModuleID(string $guid): array
{
    return $GLOBALS['whub_test_instances'][$guid] ?? [];
}
function IPS_GetModuleList(): array
{
    return [];
}
function IPS_GetInstanceList(): array
{
    return [];
}
function IPS_GetInstance(int $id): array
{
    return ['ModuleInfo' => ['ModuleID' => '', 'ModuleName' => '']];
}
function IPS_GetModule(string $id): array
{
    return [];
}
function IPS_GetProperty(int $id, string $name)
{
    return $GLOBALS['whub_test_properties'][$id][$name] ?? '';
}
function IPS_GetChildrenIDs(int $id): array
{
    $out = [];
    foreach ($GLOBALS['whub_test_objects'] as $oid => $o) {
        if ($o['parent'] === $id) {
            $out[] = $oid;
        }
    }
    return $out;
}
function IPS_GetObject(int $id): array
{
    $o = $GLOBALS['whub_test_objects'][$id];
    return ['ObjectName' => $o['name'], 'ParentID' => $o['parent'], 'ObjectType' => $o['type'], 'ObjectIdent' => $o['ident'] ?? ''];
}
function IPS_GetName(int $id): string
{
    return $GLOBALS['whub_test_objects'][$id]['name'] ?? ('#' . $id);
}
function IPS_GetParent(int $id): int
{
    return $GLOBALS['whub_test_objects'][$id]['parent'] ?? 0;
}
function IPS_InstanceExists(int $id): bool
{
    return ($GLOBALS['whub_test_objects'][$id]['type'] ?? -1) === 1;
}
function IPS_GetObjectIDByIdent(string $ident, int $parent)
{
    foreach ($GLOBALS['whub_test_objects'] as $oid => $o) {
        if ($o['parent'] === $parent && ($o['ident'] ?? '') === $ident) {
            return $oid;
        }
    }
    return false;
}
function IPS_ObjectExists(int $id): bool
{
    return isset($GLOBALS['whub_test_objects'][$id]);
}
function IPS_VariableExists(int $id): bool
{
    return ($GLOBALS['whub_test_objects'][$id]['type'] ?? -1) === 2;
}
function IPS_GetVariable(int $id): array
{
    return array_merge(['VariableAction' => 0, 'VariableType' => 2, 'VariableProfile' => '', 'VariableCustomProfile' => ''], $GLOBALS['whub_test_objects'][$id]['var'] ?? []);
}
function GetValue(int $id)
{
    return $GLOBALS['whub_test_objects'][$id]['value'] ?? 0;
}
function IPS_SetProperty(int $id, string $n, $v): bool
{
    $GLOBALS['whub_test_setProperty'][] = [$id, $n];
    return true;
}
function IPS_ApplyChanges(int $id): bool
{
    $GLOBALS['whub_test_setProperty'][] = [$id, 'ApplyChanges'];
    return true;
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
        $GLOBALS['whub_test_logMessageCalls'][] = [$Message, $Type];
    }
    public function UpdateFormField($n, $k, $v)
    {
        $GLOBALS['whub_test_updateFormField'][] = [$n, $k, $v];
    }
    public function SetProp($n, $v)
    {
        $this->props[$n] = $v;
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
const VARIABLETYPE_FLOAT = 2;

require __DIR__ . '/../WarnHub/module.php';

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
function callPrivate(object $obj, string $method, array $args = [])
{
    $m = new ReflectionMethod($obj, $method);
    $m->setAccessible(true);
    return $m->invokeArgs($obj, $args);
}

// Symcon erzeugt WHUB_* ohne Standardwerte (Regel 7): die Hüllen hier haben
// genau die Parameter der Modulfunktion, ein falscher Aufruf wirft.
function WHUB_WizardPruefen(int $id, string $seite, string $daten): string
{
    return $GLOBALS['whub_test_hub']->WizardPruefen($seite, $daten);
}
function WHUB_WizardMerken(int $id, string $teil, string $json): void
{
    $GLOBALS['whub_test_hub']->WizardMerken($teil, $json);
}
function WHUB_WizardZurueck(int $id, string $seite): void
{
    $GLOBALS['whub_test_hub']->WizardZurueck($seite);
}
function WHUB_WizardUebernehmen(int $id): string
{
    return $GLOBALS['whub_test_hub']->WizardUebernehmen();
}
function WHUB_WizardOeffnen(int $id): void
{
    $GLOBALS['whub_test_hub']->WizardOeffnen();
}

/** Führt ein Seitenskript aus wie Symcon: nur $id und die Felder DIESER Seite; Warnungen (z. B. fremde Variable) = Fehler. */
function runScript(string $code, array $vars): array
{
    set_error_handler(function ($no, $str) {
        throw new ErrorException($str, 0, $no);
    });
    ob_start();
    $fehler = null;
    $rueck = null;
    try {
        $rueck = (function () use ($code, $vars) {
            extract($vars);
            $id = 12345;
            return eval($code);
        })();
    } catch (Throwable $t) {
        $fehler = $t->getMessage();
    }
    $echo = ob_get_clean();
    restore_error_handler();
    return ['return' => $rueck, 'echo' => $echo, 'error' => $fehler];
}

/** Feldwerte einer Seite (wie vorbelegt), $aendern überschreibt einzelne. */
function pageVars(array $page, array $aendern = []): array
{
    $v = [];
    foreach ($page['items'] as $item) {
        if (isset($item['name']) && $item['type'] !== 'Label') {
            $v[$item['name']] = $item['value'] ?? null;
        }
    }
    return array_merge($v, $aendern);
}
function ff(): array
{
    return $GLOBALS['whub_test_updateFormField'] ?? [];
}
function ffValue(string $name, string $key = 'value')
{
    $last = null;
    foreach (ff() as [$n, $k, $v]) {
        if ($n === $name && $k === $key) {
            $last = $v;
        }
    }
    return $last;
}
function neuerHub(array $props = []): WarnHub
{
    $hub = new WarnHub();
    $hub->Create();
    foreach ($props as $k => $v) {
        $hub->SetProp($k, $v);
    }
    $GLOBALS['whub_test_hub'] = $hub;
    $GLOBALS['whub_test_updateFormField'] = [];
    return $hub;
}
/** OpenStreetMap-Ergebnis vorab in den Zwischenspeicher (kein Netzzugriff im Prüfstand). */
function landFuer(WarnHub $hub, float $lat, float $lon, string $cc): void
{
    $cache = json_decode($hub->ReadAttributeString('ReverseGeoCache'), true) ?: [];
    $cache[sprintf('%.1f_%.1f', $lat, $lon)] = ['countryCode' => $cc, 'names' => [], 'ts' => time()];
    $hub->WriteAttributeString('ReverseGeoCache', json_encode($cache));
}
function wizard(WarnHub $hub): ?array
{
    $form = json_decode($hub->GetConfigurationForm(), true);
    foreach ($form['elements'] as $el) {
        if (($el['name'] ?? '') === 'WizardPopup') {
            return $el;
        }
    }
    return null;
}
function seite(array $wiz, string $name): array
{
    foreach ($wiz['popup']['pages'] as $p) {
        if ($p['name'] === $name) {
            return $p;
        }
    }
    return [];
}
function alleNamen(array $elements, array &$out): void
{
    foreach ($elements as $el) {
        if (isset($el['name'])) {
            $out[] = $el['name'];
        }
        // Spaltennamen gehören zu ihrer Liste und dürfen sich wiederholen.
        if (isset($el['items']) && is_array($el['items'])) {
            alleNamen($el['items'], $out);
        }
        if (isset($el['popup']['items'])) {
            alleNamen($el['popup']['items'], $out);
        }
        foreach ($el['popup']['pages'] ?? [] as $page) {
            alleNamen($page['items'] ?? [], $out);
        }
    }
}
$locale = json_decode((string) file_get_contents(__DIR__ . '/../WarnHub/locale.json'), true)['translations']['de'];
$englisch = array_flip($locale);

$freiburg = json_encode(['latitude' => 47.99590, 'longitude' => 7.85222]);
$salzburg = json_encode(['latitude' => 47.80949, 'longitude' => 13.05501]);

echo "== Formular ==\n";
$hub = neuerHub();
$wiz = wizard($hub);
check('ab Symcon 9.1: Assistent als PopupAlert im Formular', ($wiz['type'] ?? '') === 'PopupAlert');
check('neue Instanz (kein Standort): öffnet sich von selbst', ($wiz['visible'] ?? false) === true);
check('fünf Seiten in fester Folge, Start auf Seite 1', array_column($wiz['popup']['pages'] ?? [], 'name') === ['standort', 'quellen', 'push', 'schutz', 'fertig'] && ($wiz['popup']['initialPage'] ?? '') === 'standort');
check('keine Seite wählt ihre Folgeseite selbst (nur die letzte schließt mit -1)', array_map(fn ($p) => $p['nextPage'] ?? null, $wiz['popup']['pages']) === [null, null, null, null, -1]);
$form = json_decode($hub->GetConfigurationForm(), true);
$knopf = null;
array_walk_recursive($form, function () {});
$sucheKnopf = function (array $els) use (&$sucheKnopf, &$knopf) {
    foreach ($els as $el) {
        if (($el['onClick'] ?? '') === 'WHUB_WizardOeffnen($id);') {
            $knopf = $el;
        }
        if (isset($el['items'])) {
            $sucheKnopf($el['items']);
        }
    }
};
$sucheKnopf($form['elements']);
check('Knopf "Einrichtungsassistent" im Standorte-Panel, sichtbar', $knopf !== null && ($knopf['visible'] ?? false) === true);
$ort = null;
foreach (seite($wiz, 'standort')['items'] as $it) {
    if (($it['name'] ?? '') === 'WizOrt') {
        $ort = $it;
    }
}
check('Kartenfeld des Assistenten: Wert als JSON-Text (Live-Fund "[object Object]")', is_string($ort['value'] ?? null) && is_array(json_decode($ort['value'], true)));

$namen = [];
alleNamen($form['elements'], $namen);
$wizNamen = array_filter($namen, fn ($n) => str_starts_with($n, 'Wiz'));
check('Feldnamen im ganzen Formular eindeutig (Assistent und Formular)', count($namen) === count(array_unique($namen)));
check('alle Felder des Assistenten mit Präfix Wiz (keine Verwechslung mit Eigenschaften)', count($wizNamen) >= 20);

$zuLang = [];
$unuebersetzt = [];
foreach ($wiz['popup']['pages'] as $p) {
    foreach ($p['items'] as $it) {
        $cap = (string) ($it['caption'] ?? '');
        if ($cap === '') {
            continue;
        }
        $en = $englisch[$cap] ?? null;
        if ($it['type'] !== 'Label' && (mb_strlen($cap) > 40 || ($en !== null && mb_strlen($en) > 40))) {
            $zuLang[] = $cap;
        }
        $kern = preg_replace('/^\S+ /u', '', $cap); // Flaggen-Emoji vor dem Ländernamen
        if ($en === null && !isset($englisch[$kern])) {
            $unuebersetzt[] = $cap;
        }
    }
    if (!isset($englisch[$p['caption']])) {
        $unuebersetzt[] = $p['caption'];
    }
}
check('Beschriftungen der Eingabefelder höchstens 40 Zeichen (deutsch und englisch)' . ($zuLang ? ': ' . implode(' | ', $zuLang) : ''), $zuLang === []);
check('alle Texte des Assistenten übersetzt' . ($unuebersetzt ? ': ' . implode(' | ', array_slice($unuebersetzt, 0, 5)) : ''), $unuebersetzt === []);

$GLOBALS['whub_test_kernel'] = '9.0';
$hub90 = neuerHub();
check('Symcon 9.0: kein Assistent, Formular wie bisher', wizard($hub90) === null);
$form90 = json_decode($hub90->GetConfigurationForm(), true);
$knopf = null;
$sucheKnopf($form90['elements']);
check('Symcon 9.0: Knopf unsichtbar', $knopf !== null && ($knopf['visible'] ?? true) === false);
$GLOBALS['whub_test_kernel'] = '10.0';
$hubAlt = neuerHub(['Standorte' => json_encode([['Name' => 'Zuhause', 'Lat' => 48.0, 'Lon' => 7.8]])]);
check('Symcon 10.0 mit gespeichertem Standort: Assistent da, öffnet sich nicht von selbst', ($w = wizard($hubAlt)) !== null && $w['visible'] === false);

echo "\n== Regel 6: Seitenskripte nur mit Feldern der eigenen Seite ==\n";
foreach ($wiz['popup']['pages'] as $p) {
    $eigene = array_keys(pageVars($p));
    foreach (['validate', 'onConfirm', 'onUndo'] as $art) {
        if (!isset($p[$art]) || !is_string($p[$art])) {
            continue;
        }
        preg_match_all('/\$([A-Za-z_]\w*)/', $p[$art], $m);
        $fremd = array_diff(array_unique($m[1]), array_merge($eigene, ['id']));
        check("Seite {$p['name']}, $art: nur \$id und eigene Felder" . ($fremd ? ' -- fremd: ' . implode(', ', $fremd) : ''), $fremd === []);
    }
}

echo "\n== Seite 1: Standort ==\n";
$hub = neuerHub();
$wiz = wizard($hub);
$p1 = seite($wiz, 'standort');
$r = runScript($p1['validate'], pageVars($p1, ['WizName' => '  ', 'WizOrt' => $freiburg]));
check('ohne Namen: bleibt auf der Seite mit Hinweis', $r['error'] === null && $r['return'] === 'Bitte einen Namen für den Standort eingeben.');
$r = runScript($p1['validate'], pageVars($p1, ['WizOrt' => json_encode(['latitude' => 0, 'longitude' => 0])]));
check('Kartenpunkt 0/0: Hinweis "auf der Karte wählen"', $r['return'] === 'Bitte den Standort auf der Karte wählen.');
$r = runScript($p1['validate'], pageVars($p1, ['WizOrt' => $freiburg]));
check('gültig: leer = weiter', $r['error'] === null && $r['return'] === '');
$r = runScript($p1['validate'], pageVars($p1, ['WizOrt' => ['latitude' => 47.9959, 'longitude' => 7.85222]]));
check('Kartenwert als Objekt statt Text: wird ebenfalls verstanden', $r['error'] === null && $r['return'] === '');

landFuer($hub, 47.99590, 7.85222, 'de');
$r = runScript($p1['onConfirm'], pageVars($p1, ['WizName' => 'Zuhause', 'WizOrt' => $freiburg, 'WizRadius' => 15.0, 'WizSchwere' => 3, 'WizMobil' => true]));
check('Weiter: Skript läuft ohne Fehler' . ($r['error'] ? ' -- ' . $r['error'] : ''), $r['error'] === null);
check('Deutschland, neue Instanz: NINA und DWD angehakt', ffValue('WizNina') === true && ffValue('WizDwd') === true);
check('… Österreich, Schweiz, Meteoalarm, Gewitter, Regen nicht', ffValue('WizGeosphere') === false && ffValue('WizAlertswiss') === false && ffValue('WizMeteoalarm') === false && ffValue('WizKonrad') === false && ffValue('WizRegen') === false);
check('… Hinweis nennt das Land', ffValue('WizLandInfo', 'caption') === 'Der Standort liegt in Deutschland -- die empfohlenen Quellen sind angehakt.');

$hubAt = neuerHub();
landFuer($hubAt, 47.80949, 13.05501, 'at');
runScript($p1['onConfirm'], pageVars($p1, ['WizName' => 'Ferienwohnung', 'WizOrt' => $salzburg]));
check('Österreich, neue Instanz: GeoSphere und Meteoalarm an, NINA und DWD aus', ffValue('WizGeosphere') === true && ffValue('WizMeteoalarm') === true && ffValue('WizNina') === false && ffValue('WizDwd') === false);

$hubBestand = neuerHub(['Standorte' => json_encode([['Name' => 'Zuhause', 'Lat' => 48.0, 'Lon' => 7.8]]), 'QuelleKonrad3d' => true]);
landFuer($hubBestand, 47.80949, 13.05501, 'at');
runScript($p1['onConfirm'], pageVars($p1, ['WizName' => 'Ferienwohnung', 'WizOrt' => $salzburg]));
check('schon eingerichtet: nichts abgeschaltet (NINA, DWD, Gewitter bleiben an), GeoSphere kommt dazu', ffValue('WizNina') === true && ffValue('WizDwd') === true && ffValue('WizKonrad') === true && ffValue('WizGeosphere') === true);

$hubOffline = neuerHub(['QuelleMeteoalarm' => true]);
landFuer($hubOffline, 47.99590, 7.85222, '');
runScript($p1['onConfirm'], pageVars($p1, ['WizName' => 'Zuhause', 'WizOrt' => $freiburg]));
check('Land unbekannt (kein OpenStreetMap): Quellen wie eingestellt, Hinweis "selbst anhaken"', ffValue('WizNina') === true && ffValue('WizMeteoalarm') === true && str_contains((string) ffValue('WizLandInfo', 'caption'), 'selbst'));

echo "\n== Seiten 2 bis 4 und Zusammenfassung ==\n";
$GLOBALS['whub_test_hub'] = $hub;
$GLOBALS['whub_test_updateFormField'] = [];
$p2 = seite($wiz, 'quellen');
$r = runScript($p2['onConfirm'], pageVars($p2, ['WizNina' => true, 'WizDwd' => true, 'WizKonrad' => true, 'WizRegen' => false, 'WizPegel' => false, 'WizGeosphere' => false, 'WizAlertswiss' => false, 'WizBafu' => false, 'WizMeteoalarm' => false]));
check('Seite Quellen: Weiter ohne Fehler' . ($r['error'] ? ' -- ' . $r['error'] : ''), $r['error'] === null);
$p3 = seite($wiz, 'push');
$r = runScript($p3['onConfirm'], pageVars($p3, ['WizRuheVon' => 23, 'WizRuheBis' => 6]));
check('Seite Benachrichtigung: Weiter ohne Fehler' . ($r['error'] ? ' -- ' . $r['error'] : ''), $r['error'] === null);
$p4 = seite($wiz, 'schutz');
$r = runScript($p4['onConfirm'], pageVars($p4, ['WizSchutz' => false, 'WizVorlauf' => 45]));
check('Seite Schutzaktionen: Weiter ohne Fehler' . ($r['error'] ? ' -- ' . $r['error'] : ''), $r['error'] === null);
$zus = (string) ffValue('WizZusammenfassung', 'caption');
check('Zusammenfassung: Standort mit Koordinaten, Umkreis und Schweregrad', str_contains($zus, 'Zuhause bei 47.99590 / 7.85222, Umkreis 15 km, ab Schweregrad Hoch (Severe)'));
check('… Fahrzeuge, Quellen, Ruhezeit 23:00 bis 06:00, Vorlauf', str_contains($zus, 'Fahrzeuge werden gesucht') && str_contains($zus, 'Gewitterzellen im Anflug') && !str_contains($zus, 'Regenradar') && str_contains($zus, '23:00 bis 06:00') && str_contains($zus, 'Vorerst keine Schutzaktionen'));

echo "\n== Zurück ==\n";
$GLOBALS['whub_test_updateFormField'] = [];
$r = runScript($p1['onUndo'], pageVars($p1));
check('Zurück auf Seite 1: Name, Umkreis, Fahrzeuge wieder eingesetzt', $r['error'] === null && ffValue('WizName') === 'Zuhause' && ffValue('WizRadius') === 15.0 && ffValue('WizMobil') === true);
runScript($p2['onUndo'], pageVars($p2));
check('Zurück auf Seite 2: Kästchen und Landhinweis wieder eingesetzt', ffValue('WizKonrad') === true && ffValue('WizRegen') === false && str_contains((string) ffValue('WizLandInfo', 'caption'), 'Deutschland'));
runScript($p3['onUndo'], pageVars($p3));
check('Zurück auf Seite 3: Ruhezeit wieder eingesetzt', ffValue('WizRuheVon') === 23 && ffValue('WizRuheBis') === 6);

echo "\n== Übernehmen (Seite 5, OK) ==\n";
// Ein Fahrzeug im Objektbaum (Tessie-Muster), damit "Fahrzeuge suchen" etwas findet.
$GLOBALS['whub_test_objects'] = [
    500 => ['name' => 'Kohlekasten', 'parent' => 0, 'type' => 1],
    501 => ['name' => 'Fahrzeugposition – Breitengrad', 'parent' => 500, 'type' => 2, 'value' => 48.1],
    502 => ['name' => 'Fahrzeugposition – Längengrad', 'parent' => 500, 'type' => 2, 'value' => 7.9],
];
$GLOBALS['whub_test_updateFormField'] = [];
$p5 = seite($wiz, 'fertig');
$r = runScript($p5['onConfirm'], pageVars($p5));
check('OK: Skript läuft ohne Fehler' . ($r['error'] ? ' -- ' . $r['error'] : ''), $r['error'] === null);
$rows = json_decode((string) ffValue('Standorte', 'values'), true) ?: [];
check('Standortliste: neuer Standort plus gefundenes Fahrzeug', count($rows) === 2 && $rows[0]['Name'] === 'Zuhause' && $rows[1]['QuellVarLat'] === 501 && $rows[1]['QuellVarLon'] === 502);
check('… vollständige Zeilen mit allen 10 Spalten', count(array_filter($rows, fn ($x) => count($x) === 10)) === 2);
check('… Werte aus Seite 1 (gerundet auf 5 Stellen, 15 km, ab Hoch, aktiv)', $rows[0]['Lat'] === 47.9959 && $rows[0]['Lon'] === 7.85222 && (float) $rows[0]['RadiusKm'] === 15.0 && $rows[0]['MinSeverity'] === 3 && $rows[0]['Aktiv'] === true);
check('… genau ein Schreibvorgang in die Standortliste', count(array_filter(ff(), fn ($c) => $c[0] === 'Standorte' && $c[1] === 'values')) === 1);
check('Quellen ins Formular: NINA, DWD, Gewitter an; Regen, Meteoalarm aus', ffValue('QuelleNina') === true && ffValue('QuelleDwd') === true && ffValue('QuelleKonrad3d') === true && ffValue('QuelleRegenradar') === false && ffValue('QuelleMeteoalarm') === false);
check('Push an, Ruhezeit 23 bis 6, Vorlauf 45 Min.', ffValue('PushAktiv') === true && ffValue('RuhezeitVon') === 23 && ffValue('RuhezeitBis') === 6 && ffValue('SchutzaktionVorlaufMinuten') === 45);
check('Push-Ziele gesucht (angehakt), Schutzaktionen nicht (nicht angehakt)', ffValue('WebFronts', 'values') !== null && ffValue('Schutzaktionen', 'values') === null);
check('Rückmeldung: hinzugefügt, 1 Fahrzeug, "Änderungen übernehmen"', str_contains($r['echo'], 'Standort „Zuhause“ hinzugefügt') && str_contains($r['echo'], '1 Fahrzeug') && str_contains($r['echo'], 'Änderungen übernehmen'));
check('Zwischenspeicher danach leer', $hub->ReadAttributeString('WizardEntwurf') === '{}');
$GLOBALS['whub_test_updateFormField'] = [];
$r = runScript($p5['onConfirm'], pageVars($p5));
check('zweites OK ohne Entwurf: Hinweis, nichts geschrieben', str_contains($r['echo'], 'neu starten') && ff() === []);

echo "\n== Bestehende Einrichtung ==\n";
$bestand = [
    ['Name' => 'Haus', 'Ort' => '79100', 'Lat' => 47.99600, 'Lon' => 7.85230, 'QuellVarLat' => 0, 'QuellVarLon' => 0, 'RadiusKm' => 10.0, 'MinSeverity' => 2, 'PushZielFilter' => 'iPhone', 'Aktiv' => false],
    ['Name' => 'Auto', 'Ort' => '', 'Lat' => 48.1, 'Lon' => 7.9, 'QuellVarLat' => 501, 'QuellVarLon' => 502, 'RadiusKm' => 20.0, 'MinSeverity' => 2, 'PushZielFilter' => '', 'Aktiv' => true],
];
$hub = neuerHub(['Standorte' => json_encode($bestand)]);
landFuer($hub, 47.99590, 7.85222, 'de');
// Eine Markise wie auf Privat (Z-Wave): erste schaltbare Variable ist die Gerätesicherung.
$GLOBALS['whub_test_objects'][600] = ['name' => 'Markise', 'parent' => 0, 'type' => 1];
$GLOBALS['whub_test_objects'][601] = ['name' => 'Sicherung (lokal)', 'parent' => 600, 'type' => 2, 'ident' => 'ProtectionVariable', 'var' => ['VariableAction' => 1, 'VariableType' => 1, 'VariableProfile' => '~Protection.ZWave']];
$GLOBALS['whub_test_objects'][602] = ['name' => 'Position', 'parent' => 600, 'type' => 2, 'ident' => 'IntensityVariable', 'var' => ['VariableAction' => 1, 'VariableType' => 1, 'VariableProfile' => '~Shutter']];
runScript($p1['onConfirm'], pageVars($p1, ['WizName' => 'Zuhause', 'WizOrt' => $freiburg, 'WizRadius' => 25.0, 'WizSchwere' => 2, 'WizMobil' => true]));
runScript($p4['onConfirm'], pageVars($p4, ['WizSchutz' => true, 'WizVorlauf' => 30]));
$GLOBALS['whub_test_updateFormField'] = [];
$r = runScript($p5['onConfirm'], pageVars($p5));
$rows = json_decode((string) ffValue('Standorte', 'values'), true) ?: [];
check('Standort an derselben Stelle (12 m daneben): geändert statt doppelt', count($rows) === 2 && $rows[0]['Name'] === 'Zuhause' && (float) $rows[0]['RadiusKm'] === 25.0 && $rows[0]['Aktiv'] === true);
check('… eigene Angaben der Zeile bleiben (Ort, Koordinaten, "Push nur an")', $rows[0]['Ort'] === '79100' && $rows[0]['Lat'] === 47.996 && $rows[0]['PushZielFilter'] === 'iPhone');
check('… bekanntes Fahrzeug nicht doppelt, Zeile unverändert', $rows[1] === json_decode(json_encode($bestand[1]), true));
check('Rückmeldung "geändert", kein neues Fahrzeug', str_contains($r['echo'], 'geändert') && str_contains($r['echo'], 'Keine Fahrzeuge gefunden'));
check('Seite 2 übersprungen: Quellen aus dem Vorschlag (DWD/NINA an)', ffValue('QuelleNina') === true && ffValue('QuelleDwd') === true);
$schutz = json_decode((string) ffValue('Schutzaktionen', 'values'), true) ?: [];
check('Schutzaktionen angehakt: Suche läuft, findet die Markise über "Position", nicht "Sicherung (lokal)"', count($schutz) === 1 && $schutz[0]['ZielVariableID'] === 602);
check('… Fund kommt AUSGESCHALTET in die Liste (seit 1.28.1)', ($schutz[0]['Aktiv'] ?? null) === false);
check('… Rückmeldung sagt das', str_contains($r['echo'], 'AUSGESCHALTET'));

echo "\n== Regeln 2 und Store ==\n";
$verboten = array_filter(ff(), fn ($c) => in_array($c[0], ['WizSchwere', 'WizOrt'], true));
check('kein UpdateFormField auf Auswahl- oder Kartenfelder des Assistenten', $verboten === []);
check('kein IPS_SetProperty/IPS_ApplyChanges', ($GLOBALS['whub_test_setProperty'] ?? []) === []);
$src = (string) file_get_contents(__DIR__ . '/../WarnHub/module.php');
$a = strpos($src, '//  Einrichtungsassistent (seit 1.28.0');
$b = strpos($src, '//  Regenradar (DWD-Radarvorhersage RV');
$abschnitt = substr($src, (int) $a, (int) $b - (int) $a);
check('Quelltext des Assistenten ohne IPS_SetProperty/IPS_ApplyChanges', $a !== false && $b > $a && !str_contains($abschnitt, 'IPS_SetProperty') && !str_contains($abschnitt, 'IPS_ApplyChanges'));
check('Öffnen-Knopf: Seite 1, sichtbar, Entwurf geleert', (function () use ($hub) {
    $hub->WriteAttributeString('WizardEntwurf', '{"standort":{}}');
    $GLOBALS['whub_test_updateFormField'] = [];
    $r = runScript('WHUB_WizardOeffnen($id);', []);
    return $r['error'] === null && ffValue('WizardPopup', 'popup.initialPage') === 'standort' && ffValue('WizardPopup', 'visible') === true && $hub->ReadAttributeString('WizardEntwurf') === '{}';
})());

echo "\n" . ($failures === 0 ? "Alle $checks Prüfungen bestanden.\n" : "$failures von $checks Prüfungen fehlgeschlagen.\n");
exit($failures === 0 ? 0 : 1);
