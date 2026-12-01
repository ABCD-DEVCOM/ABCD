<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/functions/send.php
 *  Purpose:  Engine of the "send" actions of the selected records: print,
 *            Word, e-mail and the reservation form. Returns plain data for
 *            the theme templates (views/print_selection.php,
 *            views/export_word.php, views/mail_sent.php,
 *            partials/selection/mail_form.php, partials/selection/reserve_form.php).
 *
 *  The selection comes in the ABCD cookie: "c_=base_=mfn|c_=base_=mfn|...".
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from components/sendtoprint.php, components/sendtoword.php,
 *                       components/mail_form.php, controllers/control_mail.php and
 *                       reserve_iframe.php (OPAC themes, part 6c)
 * -------------------------------------------------------------------------
 */

/**
 * Selected records of one database in its consolidated format, with the
 * records of other databases shown inside them ($$REF: lines).
 */
function opac_send_records(string $base, array $mfns, string $format): string
{
    global $xWxis, $lang;

    $lista_mfn = "";
    foreach ($mfns as $mfn) {
        $lista_mfn .= ($lista_mfn == "") ? "'$mfn'" : "/,'$mfn'";
    }
    $query = "&base=" . $base . "&cipar=" . abcd_par_path($base) . "&Mfn=$lista_mfn&Formato=@$format.pft&lang=" . $lang;
    $resultado = wxisLlamar($base, $query, $xWxis . "opac/imprime_sel.xis");

    $content = "";
    if (is_array($resultado)) {
        foreach ($resultado as $line) {
            if (substr(trim($line), 0, 8) == '[TOTAL:]') continue;
            if (substr($line, 0, 6) == '$$REF:') {
                foreach (opac_record_related($line) as $linea_alt) {
                    if (substr(trim($linea_alt), 0, 8) != "[TOTAL:]") $content .= $linea_alt . "\n";
                }
            } else {
                $content .= $line . "\n";
            }
        }
    }
    return $content;
}

/**
 * Selected records grouped by database, for print and Word.
 *
 * @return array list of ['base', 'title' (description of bases.dat, or the base),
 *               'content' (records in the consolidated format), 'has_format' => bool
 *               (false when the database has no _formatos.dat)]
 */
function opac_send_groups(string $cookie): array
{
    global $db_path, $bd_list, $lang;

    $groups = [];
    foreach (opac_selection_items($cookie) as $base => $mfns) {
        $base = basename($base);
        $format = opac_selection_format($db_path, $base, basename($lang));
        $groups[] = [
            'base'       => $base,
            'title'      => isset($bd_list[$base]["descripcion"]) ? $bd_list[$base]["descripcion"] : $base,
            'content'    => ($format === null) ? "" : opac_send_records($base, $mfns, $format),
            'has_format' => ($format !== null),
        ];
    }
    return $groups;
}

/**
 * Selected records for the e-mail body: each record in the consolidated
 * format of its database, followed by <hr>.
 */
function opac_mail_records(string $cookie): string
{
    global $db_path, $xWxis;

    $mensaje = "";
    foreach (opac_selection_items($cookie) as $base => $mfns) {
        $format = (string) opac_selection_format($db_path, $base, $_REQUEST["lang"]);
        $Pft = "@" . $format . ".pft,'<hr>'";
        foreach ($mfns as $mfn_X) {
            $query = "&base=" . $base . "&cipar=" . abcd_par_path($base) . "&Mfn='" . $mfn_X . "'&Formato=" . $Pft . "&Opcion=buscar&lang=" . $_REQUEST["lang"];
            foreach (wxisLlamar($base, $query, $xWxis . "opac/imprime_sel.xis") as $contenido) {
                $mensaje .= $contenido;
            }
        }
    }
    return $mensaje;
}

/**
 * Parameters of the request kept as hidden fields of a form
 * (only strings; arrays are left out), except the names in $skip.
 *
 * @return array [name => value]
 */
function opac_send_hidden_fields(array $request, array $skip = []): array
{
    $fields = [];
    foreach ($request as $var => $value) {
        if (is_string($value) && !in_array($var, $skip, true)) {
            $fields[$var] = $value;
        }
    }
    return $fields;
}

/**
 * Lines of opac_conf/<lang>/disclaimer.txt (shown under the reservation form),
 * or an empty list.
 */
function opac_reserve_disclaimer(string $db_path, string $lang): array
{
    $file = $db_path . "opac_conf/" . basename($lang) . "/disclaimer.txt";
    return file_exists($file) ? file($file) : [];
}
