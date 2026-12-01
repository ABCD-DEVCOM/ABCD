<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/functions/account.php
 *  Purpose:  Engine of the user area (myabcd/index.php): turns the status of
 *            the user (getUserStatus() of myabcd/my-functions.php) into plain
 *            data for the theme templates (views/my_account.php,
 *            partials/account/*).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from myabcd/inc/*.php and getInfoBiblio() of
 *                       myabcd/my-functions.php (OPAC themes, part 6b: user area)
 * -------------------------------------------------------------------------
 */

/**
 * Date of the loans databases (YYYYMMDD[hhmmss]) as "Y-m-d H:i:s",
 * or null when there is no date.
 */
function opac_account_date($fecha): ?string
{
    $fecha = (string) $fecha;
    if (strlen($fecha) < 8) {
        return null;
    }
    $tp = mktime(intval(substr($fecha, 8, 2)), intval(substr($fecha, 10, 2)), intval(substr($fecha, 12, 2)), intval(substr($fecha, 4, 2)), intval(substr($fecha, 6, 2)), intval(substr($fecha, 0, 4)));
    return date("Y-m-d H:i:s", $tp);
}

/**
 * Title of a reserved item: the record with control number $control_number of
 * $base in the format <base>/loans/<lang>/loans_display.pft.
 */
function opac_account_title(string $control_number, string $base): string
{
    global $converter_path, $lang, $db_path;

    $formato_obj = $db_path . $base . "/loans/" . $lang . "/loans_display.pft";
    $mx_tit = $converter_path . " " . $db_path . $base . "/data/" . $base . " \"CN_" . $control_number . "\" \"pft=@" . $formato_obj . "\"  now";
    $outmx_tit = [];
    exec($mx_tit, $outmx_tit);

    if (!isset($outmx_tit[3])) {
        return "";
    }
    $title = $outmx_tit[3];
    // ANSI databases: convert to UTF-8
    if (!mb_check_encoding($title, 'UTF-8')) {
        $title = mb_convert_encoding($title, 'UTF-8', 'ISO-8859-1');
    }
    return $title;
}

/**
 * Data of the user (id, name, class, expiration date and photo), from getUserStatus().
 */
function opac_account_user(array $status): array
{
    return [
        'id'              => $status["id"] ?? "",
        'name'            => $status["name"] ?? "",
        'user_class'      => $status["userClass"] ?? "",
        'expiration_date' => opac_account_date($status["expirationDate"] ?? ""),
        'photo'           => $_SESSION['user_photo'] ?? "",
    ];
}

/**
 * Data of the user area, from getUserStatus().
 *
 * @return array [
 *   'user'         => ['id', 'name', 'user_class', 'expiration_date', 'photo'],
 *   'loans'        => [['copy_id', 'record_id', 'start', 'end', 'end_raw', 'title',
 *                       'object_category', 'location']],
 *   'renewals'     => number of renewals, or null,
 *   'reservations' => [['id', 'record_id', 'title', 'date', 'confirmed_date',
 *                       'expiration_date', 'location']],
 *   'fines'        => [['date', 'amount', 'type', 'obs']],
 *   'suspensions'  => [['start', 'end', 'days', 'obs', 'location']] ]
 *   Dates are "Y-m-d H:i:s" or null (no date).
 */
function opac_account_data(array $status): array
{
    // Loan dates may end with a space (date without time)
    $loan_date = function ($date) {
        $date = (string) $date;
        if (substr($date, -1) == ' ') {
            $date = substr($date, 0, -1);
        }
        return opac_account_date($date);
    };

    $data = [
        'user'         => opac_account_user($status),
        'loans'        => [],
        'renewals'     => $status["cantrenewals"] ?? null,
        'reservations' => [],
        'fines'        => [],
        'suspensions'  => [],
    ];

    foreach ($status["loans"] ?? [] as $loan) {
        $data['loans'][] = [
            'copy_id'         => $loan["copyId"],
            'record_id'       => $loan["recordId"],
            'start'           => $loan_date($loan["startDate"]),
            'end'             => $loan_date($loan["endDate"]),
            'end_raw'         => $loan["endDate"],
            'title'           => $loan["titleobj"] ?? "",
            'object_category' => $loan["profile"]["objectCategory"],
            'location'        => $loan["location"],
        ];
    }

    foreach ($status["waits"] ?? [] as $reserve) {
        $data['reservations'][] = [
            'id'              => $reserve["!id"],
            'record_id'       => $reserve["recordId"],
            'title'           => opac_account_title((string) $reserve["CN"], (string) $reserve["cdb"]),
            'date'            => opac_account_date($reserve["date"]),
            'confirmed_date'  => opac_account_date($reserve["confirmedDate"]),
            'expiration_date' => opac_account_date($reserve["expirationDate"]),
            'location'        => $reserve["location"],
        ];
    }

    foreach ($status["fines"] ?? [] as $fine) {
        $data['fines'][] = [
            'date'   => opac_account_date($fine["date"]),
            'amount' => $fine["amount"],
            'type'   => $fine["type"],
            'obs'    => $fine["obs"],
        ];
    }

    foreach ($status["suspensions"] ?? [] as $suspension) {
        $data['suspensions'][] = [
            'start'    => opac_account_date($suspension["startDate"]),
            'end'      => opac_account_date($suspension["endDate"]),
            'days'     => $suspension["daysSuspended"],
            'obs'      => $suspension["obs"],
            'location' => $suspension["location"],
        ];
    }

    return $data;
}

/**
 * Old API: prints the user data block (partials/account/user.php).
 */
function MenuFinalUser()
{
    global $dataarr;
    render_template('partials/account/user.php', ['user' => opac_account_user(is_array($dataarr) ? $dataarr : [])]);
}
