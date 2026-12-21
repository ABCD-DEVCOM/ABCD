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
 *  2026-12-21 rogercgui Library column removed (the loans databases have none);
 *                       suspensions shown; data may come from loan plugins.
 *  2026-12-21 rogercgui Dates with the time as Central writes it ("08:45 PM").
 * -------------------------------------------------------------------------
 */

/**
 * Date of the loans databases as "Y-m-d H:i:s", or null when there is no date.
 * Accepts YYYYMMDD, YYYYMMDDhhmmss and YYYYMMDD followed by a time as Central
 * writes it ("08:45 PM", "20:45:00").
 */
function opac_account_date($fecha): ?string
{
    $fecha = trim((string) $fecha);
    $day = substr($fecha, 0, 8);
    if (strlen($day) < 8 || !ctype_digit($day)) {
        return null;
    }
    $time = trim(substr($fecha, 8));
    $hms = "00:00:00";
    if ($time !== "" && ctype_digit($time)) {
        $time = str_pad($time, 6, "0");
        $hms = substr($time, 0, 2) . ":" . substr($time, 2, 2) . ":" . substr($time, 4, 2);
    } elseif ($time !== "") {
        $tp = strtotime("2000-01-01 " . $time);
        if ($tp !== false) {
            $hms = date("H:i:s", $tp);
        }
    }
    $tp = strtotime(substr($day, 0, 4) . "-" . substr($day, 4, 2) . "-" . substr($day, 6, 2) . " " . $hms);
    return $tp === false ? null : date("Y-m-d H:i:s", $tp);
}

/**
 * Title of a reserved item: the record with control number $control_number of
 * $base in the format <base>/loans/<lang>/loans_display.pft (WXIS search, as Central).
 */
function opac_account_title(string $control_number, string $base): string
{
    if ($control_number === "" || !function_exists("circ_search_run") || !circ_valid_name($base)) {
        return "";
    }
    $pft = circ_search_pft("loans_display.pft", $base, "v245^a") . ",'|'/";
    $rows = circ_search_run($base, circ_search_conf($base, "NC", "CN_") . circ_search_term($control_number, $base), $pft, 1);
    return trim(strip_tags(circ_search_utf8(explode("|", $rows[0] ?? "")[0])));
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
 *                       'object_category']],
 *   'renewals'     => number of renewals, or null,
 *   'reservations' => [['id', 'title', 'date', 'confirmed_date', 'expiration_date',
 *                       'status', 'position']],
 *   'fines'        => [['date', 'amount', 'type', 'obs']],
 *   'suspensions'  => [['start', 'end', 'days', 'obs']] ]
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
            'record_id'       => $loan["recordId"] ?? "",
            'start'           => $loan_date($loan["startDate"]),
            'end'             => $loan_date($loan["endDate"]),
            'end_raw'         => $loan["endDate"],
            'title'           => $loan["titleobj"] ?? "",
            'object_category' => $loan["profile"]["objectCategory"] ?? "",
        ];
    }

    foreach ($status["waits"] ?? [] as $reserve) {
        $data['reservations'][] = [
            'id'              => $reserve["!id"],
            'title'           => $reserve["title"] ?? opac_account_title((string) $reserve["CN"], (string) $reserve["cdb"]),
            'date'            => opac_account_date($reserve["date"] ?? ""),
            'confirmed_date'  => opac_account_date($reserve["confirmedDate"] ?? ""),
            'expiration_date' => opac_account_date($reserve["expirationDate"] ?? ""),
            'status'          => $reserve["status"] ?? "0",
            'position'        => (int) ($reserve["position"] ?? 0),
        ];
    }

    foreach ($status["fines"] ?? [] as $fine) {
        $data['fines'][] = [
            'date'   => opac_account_date($fine["date"]),
            'amount' => $fine["amount"],
            'type'   => $fine["type"] ?? "",
            'obs'    => $fine["obs"] ?? "",
        ];
    }

    foreach ($status["suspensions"] ?? [] as $suspension) {
        $data['suspensions'][] = [
            'start'    => opac_account_date($suspension["startDate"]),
            'end'      => opac_account_date($suspension["endDate"]),
            'days'     => $suspension["daysSuspended"] ?? "",
            'obs'      => $suspension["obs"] ?? "",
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
