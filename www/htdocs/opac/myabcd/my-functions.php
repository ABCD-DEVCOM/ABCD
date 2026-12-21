<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   opac/myabcd/my-functions.php
 *  Purpose:  Data of the reader for "My account": user record, loans,
 *            suspensions, fines and reserves, read as in Central (WXIS and
 *            the indexes of users, trans, suspml and reserve).
 *
 *  A loan plugin (for example one that keeps its loans in a relational
 *  database) can add to or replace these data with the filter hook
 *  "opac_user_status" (central/common/hooks.php):
 *
 *      abcd_add_hook('opac_user_status', function (array $status, string $user) {
 *          $status['loans'][] = [...];   // same keys as below
 *          return $status;
 *      });
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-21 rogercgui Read with WXIS (indexes) instead of mx shell commands
 *                       over the whole databases; EmpWeb leftovers removed;
 *                       filter hook opac_user_status for loan plugins.
 *  2026-12-21 rogercgui Renewed loans: due date from v40/v45 (it was read from
 *                       v200, which keeps the due date before the renewal).
 * -------------------------------------------------------------------------
 */

$userid = $_SESSION["user_id"] ?? '';

// Same helpers as Central (central/circulation/inc_reserve.php and inc_search.php)
include_once(__DIR__ . "/../../central/circulation/inc_reserve.php");

// Date as "Y-m-d H:i:s" (functions/account.php), or "no date" in red
function fechaAsString($fecha)
{
    global $msgstr;
    $date = opac_account_date($fecha);
    return $date ?? "<font color='red'>" . $msgstr["datenull"] . "</font>";
}

/**
 * Record of the reader (users database), by the key of loans_uskey.tab.
 * Fills $vectorAbrev with id, name, userClass, expirationDate and photo.
 */
function LeerRegistro()
{
    global $userid, $vectorAbrev;

    $vectorAbrev = is_array($vectorAbrev ?? null) ? $vectorAbrev : [];
    $user = trim((string) $userid);
    if ($user == "" || preg_match('/[\s"$*+()^|<>]/', $user)) {
        return "";
    }
    $uskey = trim(explode("\n", LeerPft("loans_uskey.tab", "users"))[0]);
    if ($uskey == "") {
        $uskey = "CO_";
    }
    $rows = circ_search_run("users", $uskey . circ_search_term($user, "users"), "v20,'|',v30,'|',v10^a,'|',v10^b,'|',v18,'|',v620,'|'/", 1);
    if (count($rows) == 0) {
        return "";
    }
    $v = explode("|", circ_search_utf8($rows[0]));
    $vectorAbrev['id'] = trim($v[0]) != "" ? trim($v[0]) : $user;
    $vectorAbrev['name'] = trim($v[1] ?? "");
    $vectorAbrev['userClass'] = trim($v[3] ?? "") . "(" . trim($v[2] ?? "") . ")";
    $vectorAbrev['expirationDate'] = trim($v[4] ?? "");
    $vectorAbrev['photo'] = trim($v[5] ?? "");
    return $vectorAbrev['id'];
}

/** Names of the object types (circulation/def/<lang>/items.tab). */
function opac_account_item_types(): array
{
    global $db_path, $lang, $lang_db;
    $file = $db_path . "circulation/def/" . $lang . "/items.tab";
    if (!is_file($file)) {
        $file = $db_path . "circulation/def/" . $lang_db . "/items.tab";
    }
    $types = [];
    if (is_file($file)) {
        foreach (file($file) as $line) {
            $t = explode("|", trim($line));
            if (trim($t[0]) != "") {
                $types[strtoupper(trim($t[0]))] = circ_search_utf8(trim($t[1] ?? ""));
            }
        }
    }
    return $types;
}

/**
 * Loans, suspensions, fines and reserves of the reader.
 *
 * @return array $vectorAbrev plus
 *   'loans'       => [['startDate', 'endDate', 'copyId', 'recordId' (trans MFN), 'titleobj',
 *                      'profile' => ['objectCategory']]],
 *   'suspensions' => [['startDate', 'endDate', 'obs', 'daysSuspended']],
 *   'fines'       => [['date', 'amount', 'obs', 'type']],
 *   'waits'       => [['!id' (reserve MFN), 'cdb', 'CN', 'date', 'confirmedDate',
 *                      'expirationDate', 'status', 'position']]
 */
function getUserStatus()
{
    global $userid, $vectorAbrev;

    $status = is_array($vectorAbrev ?? null) ? $vectorAbrev : [];
    $user = trim((string) $userid);
    if ($user == "" || preg_match('/[\s"$*+()^|<>]/', $user)) {
        return $status;
    }

    // Loans (trans, TRU_P_<user>): due date v40/v45; v200 keeps the dates before each renewal
    $types = opac_account_item_types();
    $pft = "v10,'|',v30,' ',v35,'|',v40,' ',v45,'|',f(mfn,1,0),'|',v80,'|',v100^a,' 'v100^b,'|',(v200^a,' ',v200^b,'~',v200^c,' ',v200^d,'+'),'|'/";
    $renewals = 0;
    foreach (circ_search_run("trans", "TRU_P_" . circ_search_term($user, "trans"), $pft, 500) as $line) {
        $v = explode("|", circ_search_utf8($line));
        $start = trim($v[1] ?? "");
        $end = trim($v[2] ?? "");
        $renew = array_values(array_filter(explode("+", (string) ($v[6] ?? "")), 'strlen'));
        if (count($renew) > 0) {
            $renewals += count($renew);
            // v30/v40 hold the dates of the last renewal; the first v200 keeps the original loan
            $first = explode("~", $renew[0]);
            if (trim($first[0]) != "") $start = trim($first[0]);
        }
        $type = trim($v[4] ?? "");
        $status['loans'][] = [
            "startDate" => $start,
            "endDate"   => $end,
            "copyId"    => trim($v[0]),
            "recordId"  => trim($v[3] ?? ""),
            "titleobj"  => trim($v[5] ?? ""),
            "profile"   => ["objectCategory" => $types[strtoupper($type)] ?? $type],
        ];
    }
    $status['cantrenewals'] = $renewals;

    // Active suspensions and fines (suspml indexes TR_S_ / TR_M_ only the active ones)
    $term = circ_search_term($user, "suspml");
    foreach (circ_search_run("suspml", "TR_S_" . $term . " + TR_M_" . $term, "v1,'|',v30,'|',v60,'|',v50,'|',v100,'|'/", 500) as $line) {
        $v = explode("|", circ_search_utf8($line));
        if (trim($v[0]) == "S") {
            $from = substr(trim($v[1] ?? ""), 0, 8);
            $to = substr(trim($v[2] ?? ""), 0, 8);
            $days = (ctype_digit($from) && ctype_digit($to)) ? (int) ((strtotime($to) - strtotime($from)) / 86400) : "";
            $status['suspensions'][] = ["startDate" => $from, "endDate" => $to, "obs" => trim($v[4] ?? ""), "daysSuspended" => $days];
        } elseif (trim($v[0]) == "M") {
            $status['fines'][] = ["date" => trim($v[1] ?? ""), "amount" => trim($v[3] ?? ""), "obs" => trim($v[4] ?? ""), "type" => ""];
        }
    }

    // Reserves still active (waiting or ready for pickup), with the place in the queue
    foreach (circ_reserve_user_list($user) as $r) {
        $status['waits'][] = [
            "!id" => $r["mfn"], "cdb" => $r["base"], "CN" => $r["cn"], "date" => $r["date"],
            "confirmedDate" => $r["assigned"], "expirationDate" => $r["until"],
            "status" => $r["status"], "position" => $r["position"],
        ];
    }

    // Loan plugins (relational databases, other systems) can add or replace data
    if (function_exists('abcd_run_hook')) {
        $hooked = abcd_run_hook('opac_user_status', $status, $user);
        if (is_array($hooked)) {
            $status = $hooked;
        }
    }

    $vectorAbrev = $status;
    return $status;
}

// Prints the title of a reserved item (functions/account.php: opac_account_title())
function getInfoBiblio($CN_item, $DB_item)
{
    echo opac_account_title((string) $CN_item, (string) $DB_item);
}
