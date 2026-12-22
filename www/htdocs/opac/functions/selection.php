<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/functions/selection.php
 *  Purpose:  Engine of the "selected records" page (index.php?cookie=...):
 *            reads the selection, runs the formats and the reservation
 *            checks and returns plain data for the theme templates
 *            (views/selection.php, partials/selection/*).
 *
 *  The selection comes in the ABCD cookie: "c_=base_=mfn|c_=base_=mfn|...".
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from includes/inc_selection.php, views/view_selection.php
 *                       and classes/SelectionButtons.php (OPAC themes, part 5)
 *  2026-12-04 rogercgui opac_selection_items() keeps only databases of the OPAC
 *                       and records the visitor may see (record restriction)
 *  2026-12-21 rogercgui reserve_items (database and MFN) for the reserve modal instead
 *                       of the data of the old reservation form
 * -------------------------------------------------------------------------
 */

/**
 * Records of the selection, grouped by database, in the order they were selected.
 * Only databases of the OPAC (opac_conf/<lang>/bases.dat) and records the
 * visitor may see (restriction of <base>/opac/relevance.def) are kept, so the
 * selection page, print, Word, e-mail, ISO and XML never show a record that
 * the search hides.
 *
 * @return array [base => [mfn => mfn]]
 */
function opac_selection_items(string $cookie): array
{
    $selection = [];
    $allowed = opac_selection_bases();
    foreach (explode('|', $cookie) as $value) {
        $value = trim($value);
        if ($value != "") {
            $x = explode('_=', $value);
            if (!isset($x[2]) or !isset($allowed[$x[1]]) or !ctype_digit(trim($x[2]))) {
                continue;
            }
            $selection[$x[1]][trim($x[2])] = trim($x[2]);
        }
    }

    // Restriction of each database (same check as the record page)
    $base_before = $GLOBALS['base'] ?? null;
    foreach ($selection as $base => $mfns) {
        $GLOBALS['base'] = $base;
        opac_load_restriction_settings();
        foreach ($mfns as $mfn) {
            if (opac_precheck_record($base, $mfn) !== 'show') {
                unset($selection[$base][$mfn]);
            }
        }
        if (empty($selection[$base])) unset($selection[$base]);
    }
    $GLOBALS['base'] = $base_before;
    opac_load_restriction_settings();

    return $selection;
}

/**
 * Databases of the OPAC (first column of opac_conf/<lang>/bases.dat) that the
 * address of the visitor may use (VALID_IP).
 *
 * @return array [base => true]
 */
function opac_selection_bases(): array
{
    global $db_path, $lang;
    $bases = [];
    $file = $db_path . "opac_conf/" . $lang . "/bases.dat";
    if (is_file($file)) {
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $name = trim(explode('|', $line)[0]);
            if ($name !== "" && opac_base_ip_allowed($name)) $bases[$name] = true;
        }
    }
    return $bases;
}

/**
 * One selected record in the consolidated format of its database
 * (the format with Y in the 3rd column of <base>_formatos.dat, or the first).
 * The format is preceded by opac_reserve.pft (can it be reserved?) and
 * loans_cn.pft (control number) of the loans configuration.
 *
 * @return array ['content' => string, 'cannot_reserve' => bool, 'control_number' => string]
 */
function opac_selection_record(string $base, string $db_path, string $mfn_list): array
{
    global $xWxis;

    $cipar = (isset($_REQUEST["cipar"]) and $_REQUEST["cipar"] != "") ? $_REQUEST["cipar"] : $base;

    $Fmt_reserva = opac_selection_read_pft($db_path . $base . "/loans/" . $_REQUEST["lang"] . "/opac_reserve.pft");
    $Fmt_control = opac_selection_read_pft($db_path . "$base/loans/" . $_REQUEST["lang"] . "/loans_cn.pft");

    $fconsolidado = (string) opac_selection_format($db_path, $base, $_REQUEST["lang"]);

    $Pft = $Fmt_reserva . '`#$$$#`,';
    $Pft .= $Fmt_control . '`#$$$#`,';
    $Pft .= "@" . $fconsolidado . ".pft,";
    $query = "&base=$base&cipar=" . abcd_par_path($cipar) . "&Mfn=$mfn_list&Formato=$Pft&Opcion=buscar&lang=" . $_REQUEST["lang"];
    $resultado = wxisLlamar($base, $query, $xWxis . "opac/imprime_sel.xis");

    $record = ['content' => '', 'cannot_reserve' => false, 'control_number' => ''];
    $primera_linea = "S";
    foreach ($resultado as $value) {
        $value = trim($value);
        if ($value == "") continue;
        $xx_out = explode('#$$$#', $value);
        if (count($xx_out) == 3) {
            $record['control_number'] = $xx_out[1];
            if ($xx_out[0] == 'NO') {
                $record['cannot_reserve'] = true;
            }
            $value = $xx_out[2];
        } else {
            $value = $xx_out[0];
        }
        if (substr($value, 0, 8) == '[TOTAL:]' && $primera_linea == "S") {
            $primera_linea = "N";
            continue;
        }
        if (substr($value, 0, 6) == '$$REF:') {
            // Records of another database shown inside this one
            foreach (opac_record_related($value) as $linea_alt) {
                if (substr(trim($linea_alt), 0, 8) != "[TOTAL:]") $record['content'] .= "$linea_alt\n";
            }
        } else {
            $record['content'] .= "$value\n";
        }
    }

    return $record;
}

/**
 * Consolidated format of a database: the format with Y in the 3rd column of
 * <base>/opac/<lang>/<base>_formatos.dat, or the first one. Returns the name
 * without ".pft", or null when the database has no _formatos.dat.
 */
function opac_selection_format(string $db_path, string $base, string $lang): ?string
{
    $archivo = $db_path . $base . "/opac/" . $lang . "/" . $base . "_formatos.dat";
    if (!file_exists($archivo)) {
        return null;
    }
    $fconsolidado = "";
    $primeravez = "S";
    foreach (file($archivo) as $ff) {
        $ff = trim($ff);
        if ($ff != "") {
            $ff_arr = explode('|', $ff);
            if (isset($ff_arr[2]) and $ff_arr[2] == "Y") {
                $fconsolidado = $ff_arr[0];
                break;
            } elseif ($primeravez == "S") {
                $primeravez = "N";
                $fconsolidado = $ff_arr[0];
            }
        }
    }
    return str_replace(".pft", "", $fconsolidado);
}

/**
 * Content of a PFT file in one line ("" when the file does not exist).
 */
function opac_selection_read_pft(string $file): string
{
    $pft = "";
    if (file_exists($file)) {
        foreach (file($file) as $value) {
            $value = trim($value);
            if ($value != "") $pft .= $value . " ";
        }
    }
    return $pft;
}

/**
 * Number of active reservations (waiting or assigned) of a title.
 */
function opac_selection_pending_reservations(string $db_path, string $base, string $control_number): int
{
    global $msgstr;

    $count = 0;
    foreach (DeterminarReservasActivas($db_path, $base, $_REQUEST["lang"], $msgstr, $control_number) as $xx) {
        $xx = trim($xx);
        if ($xx != "" && substr($xx, 0, 8) != "[TOTAL:]") {
            $count++;
        }
    }
    return $count;
}

/**
 * Data of the selected records page.
 *
 * @return array [
 *   'bases' => [['base', 'title', 'xml_ids' => ?string (records for SendToXML, when the
 *               database has dcxml.pft or marcxml.pft), 'records' => [['content',
 *               'cannot_reserve', 'pending_reservations', 'output', 'reservations_output']]]],
 *               ('output' and 'reservations_output' are messages printed by WXIS: errors)
 *   'reserve_items' => [[base, mfn], ...] records that can be reserved ]
 */
function opac_selection_data(string $cookie): array
{
    global $db_path, $bd_list, $WebReservation;

    $data = ['bases' => [], 'reserve_items' => []];
    $reservations = (isset($WebReservation) and $WebReservation == "Y");

    foreach (opac_selection_items($cookie) as $base => $mfns) {
        // Only the databases of the OPAC (bases.dat) can be shown
        if (!isset($bd_list[$base])) {
            continue;
        }

        $xml_ids = [];
        foreach ($mfns as $mfn) {
            $xml_ids[] = "c_=" . $base . "_=" . $mfn;
        }
        $has_xml = file_exists($db_path . $base . "/pfts/dcxml.pft") || file_exists($db_path . $base . "/pfts/marcxml.pft");

        $group = [
            'base'    => $base,
            'title'   => $bd_list[$base]["descripcion"],
            'xml_ids' => $has_xml ? implode('|', $xml_ids) : null,
            'records' => [],
        ];

        foreach ($mfns as $mfn) {
            ob_start();
            $record = opac_selection_record($base, $db_path, "'$mfn'");
            $record['output'] = ob_get_clean();
            $record['pending_reservations'] = 0;
            $record['reservations_output'] = '';

            if (!$record['cannot_reserve'] && $reservations) {
                $data['reserve_items'][] = [$base, (int) $mfn];
                ob_start();
                $record['pending_reservations'] = opac_selection_pending_reservations($db_path, $base, $record['control_number']);
                $record['reservations_output'] = ob_get_clean();
            }
            $group['records'][] = $record;
        }
        $data['bases'][] = $group;
    }

    return $data;
}

/**
 * Buttons of the toolbar of the selection page, from record_toolbar.tab of the
 * current database (session) or of opac_conf/<lang>. Only print, iso, word,
 * email and reserve are used here; reserve only when $show_reserve is true.
 *
 * @return array|null list of ['action', 'icon', 'label', 'login_required' => bool],
 *                    or null when there is no record_toolbar.tab
 */
function opac_selection_toolbar_data(string $db_path, string $lang, bool $show_reserve): ?array
{
    $file = "";
    $base = isset($_SESSION['base']) ? $_SESSION['base'] : '';
    if (!empty($base) && file_exists($db_path . $base . '/opac/' . $lang . '/record_toolbar.tab')) {
        $file = $db_path . $base . '/opac/' . $lang . '/record_toolbar.tab';
    } elseif (file_exists($db_path . "opac_conf/" . $lang . "/record_toolbar.tab")) {
        $file = $db_path . "opac_conf/" . $lang . "/record_toolbar.tab";
    }
    if ($file === "") {
        return null;
    }

    $buttons = [];
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $parts = explode('|', $line);
        if (count($parts) < 4) continue;

        $action = trim($parts[0]);
        if (strtoupper(trim($parts[1])) !== 'Y' || !in_array($action, ['print', 'iso', 'word', 'email', 'reserve'], true)) {
            continue;
        }
        if ($action === 'reserve' && !$show_reserve) {
            continue;
        }

        $buttons[] = [
            'action'         => $action,
            'icon'           => trim($parts[2]),
            'label'          => trim($parts[3]),
            'login_required' => ($action === 'reserve' && empty($_SESSION['user_id'])),
        ];
    }
    return $buttons;
}
