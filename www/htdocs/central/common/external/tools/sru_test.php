<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/common/external/tools/sru_test.php
 *  Purpose:  Command line test of the sources of sources.json (runs only
 *            from the command line, never through the web server):
 *
 *    php sru_test.php                      every source, title "dom casmurro"
 *    php sru_test.php loc title "dom casmurro"
 *    php sru_test.php bnf isbn 286424019X --format=marc --abcd
 *    php sru_test.php dnb any casmurro --format=dc --max=3
 *    php sru_test.php loc --explain
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-04 rogercgui Created (external sources, part 1)
 * -------------------------------------------------------------------------
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/external.php';

$args = [];
$flags = ['format' => 'marc', 'max' => '2', 'abcd' => false, 'explain' => false, 'charset' => 'UTF-8'];
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--([a-z]+)(?:=(.*))?$/', $arg, $m)) {
        $flags[$m[1]] = isset($m[2]) ? $m[2] : true;
    } else {
        $args[] = $arg;
    }
}
$catalog = abcd_ext_catalog();
$ids = (isset($args[0]) && $args[0] !== 'all') ? [$args[0]] : array_keys($catalog);
$index = $args[1] ?? 'title';
$term = $args[2] ?? 'dom casmurro';
$failed = 0;

foreach ($ids as $id) {
    if (!isset($catalog[$id])) {
        echo "Unknown source: $id\n";
        $failed++;
        continue;
    }
    $source = $catalog[$id];
    echo str_repeat('=', 70), "\n", $source['name'], " ($id)\n";

    if ($flags['explain']) {
        $explain = abcd_ext_sru_explain($source);
        echo $explain['url'], "\n";
        if (!$explain['ok']) {
            echo "ERROR: ", $explain['error'], "\n";
            $failed++;
            continue;
        }
        echo "Title:   ", $explain['title'], "\nSchemas: ", implode(', ', array_keys($explain['schemas'])), "\n";
        echo "Indexes: ", implode(', ', array_slice(array_keys($explain['indexes']), 0, 40)), "\n";
        continue;
    }

    $found = abcd_ext_search($source, [$index => $term], [
        'format' => $flags['format'], 'max' => (int) $flags['max'], 'keep_marc' => (bool) $flags['abcd'],
    ]);
    echo $found['query'], "\n", $found['url'], "\n";
    if (!$found['ok']) {
        echo "ERROR: ", $found['error'], "\n";
        $failed++;
        continue;
    }
    echo "Found: ", $found['total'], " in ", $found['time'], " s\n";
    foreach ($found['records'] as $record) {
        echo "\n#", $record['position'], " [", $record['format'], "] ", $record['title'], "\n";
        foreach (['authors', 'year', 'publisher', 'type', 'isbn', 'issn', 'doi', 'subjects', 'language', 'link', 'id'] as $key) {
            $value = is_array($record[$key]) ? implode(' | ', $record[$key]) : $record[$key];
            if ($value !== '') printf("  %-9s %s\n", $key, $value);
        }
        if ($flags['abcd'] && isset($record['marc'])) {
            echo "  --- text for the cataloguing import ---\n";
            echo preg_replace('/^/m', '  ', abcd_ext_marc_to_abcd($record['marc'], (string) $flags['charset']));
        }
    }
}
exit($failed ? 1 : 0);
