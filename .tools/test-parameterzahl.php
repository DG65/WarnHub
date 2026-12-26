<?php

/**
 * Prüfstand Parameterzahl (WarnHub 1.23.2) -- Symcon 10.0 prüft die Zahl der
 * Parameter von PREFIX_-Funktionen streng und kennt keine Standardwerte mehr
 * (live auf Privat 26.12.2026: WHUB_GetWarningHistory($id) -> "Wrong parameter
 * count"). Geprüft wird:
 *  - jeder WHUB_-Aufruf in module.php (Timer, Formular-Knöpfe, onChange) hat
 *    genau so viele Argumente wie die Funktion Parameter (+ Instanz-ID);
 *  - öffentliche Funktionen mit Standardwerten gibt es nur in der bekannten,
 *    in der README mit vollen Parametern dokumentierten Liste;
 *  - die README zeigt keine Kurzform mit "= Standardwert" mehr.
 *
 *   php .tools/test-parameterzahl.php    # 0 = alle Prüfungen bestanden
 */

$root = dirname(__DIR__);
$src = file_get_contents($root . '/WarnHub/module.php');
$checks = 0;
$failures = 0;
function check(string $name, bool $ok): void
{
    global $checks, $failures;
    $checks++;
    if (!$ok) {
        $failures++;
    }
    echo ($ok ? '  ok    ' : 'FEHLT - ') . $name . "\n";
}

preg_match_all('/public function ([A-Z][A-Za-z]+)\(([^)]*)\)/', $src, $m, PREG_SET_ORDER);
$sig = [];
$mitStandard = [];
foreach ($m as $f) {
    $sig[$f[1]] = trim($f[2]) === '' ? 0 : count(explode(',', $f[2]));
    if (str_contains($f[2], '=')) {
        $mitStandard[] = $f[1];
    }
}
$lebenszyklus = ['Create', 'ApplyChanges', 'Destroy', 'MessageSink', 'RequestAction', 'GetConfigurationForm', 'ReceiveData'];

echo "== Aufrufe in Timern und Formular ==\n";
preg_match_all('/WHUB_([A-Za-z]+)\((.*?)\)\s*;/', $src, $calls, PREG_SET_ORDER);
$gesehen = [];
foreach ($calls as $c) {
    $args = $c[2];
    $tiefe = 0;
    $n = trim($args) === '' ? 0 : 1;
    for ($i = 0, $len = strlen($args); $i < $len; $i++) {
        $ch = $args[$i];
        if ($ch === '(' || $ch === '[') {
            $tiefe++;
        } elseif ($ch === ')' || $ch === ']') {
            $tiefe--;
        } elseif ($ch === ',' && $tiefe === 0) {
            $n++;
        }
    }
    $key = $c[1] . ':' . $n;
    if (isset($gesehen[$key])) {
        continue;
    }
    $gesehen[$key] = true;
    $erwartet = isset($sig[$c[1]]) ? $sig[$c[1]] + 1 : null;
    check(sprintf('WHUB_%s mit %d Argumenten (Funktion braucht %s)', $c[1], $n, $erwartet ?? 'unbekannt'), $erwartet === $n);
}
check('mindestens 15 Aufrufe gefunden (Suchmuster greift)', count($gesehen) >= 15);

echo "\n== Standardwerte ==\n";
$erlaubt = ['GetHistory', 'GetWarningHistory'];
$neu = array_values(array_diff($mitStandard, $erlaubt, $lebenszyklus));
check('keine weitere öffentliche Funktion mit Standardwert' . ($neu ? ' (neu: ' . implode(', ', $neu) . ')' : ''), $neu === []);

echo "\n== README ==\n";
foreach (['README.md', 'README.en.md'] as $datei) {
    $text = file_get_contents($root . '/' . $datei);
    check($datei . ': keine Kurzform mit Standardwert', !preg_match('/WHUB_[A-Za-z]+\([^)]*=/', $text));
    check($datei . ': Hinweis auf Symcon 10.0', str_contains($text, 'Symcon 10.0'));
}

echo "\n" . ($failures === 0 ? "✅ Alle $checks Prüfungen bestanden." : "❌ $failures von $checks Prüfungen fehlgeschlagen.") . "\n";
exit($failures === 0 ? 0 : 1);
