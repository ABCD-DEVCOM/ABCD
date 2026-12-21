<?php
/*
 * MYABCD_SERVICES.PHP
 * v3.0 - CENTRALISED LOGIC (No duplication)
 * - Fatal error regarding inclusion paths fixed (chdir removed).
 * - The booking logic is split into opac_CheckBooking() and opac_SaveBooking().
 *
 * 2026-12-21 rogercgui Reserves with the rules and the writing of Central
 *            (central/circulation/inc_reserve.php): WXIS instead of mx commands
 *            built with request values, queue of readers, no empty record when
 *            checking; cancel and renew only for the reader's own records.
 */

// Go up two levels (myabcd -> opac -> htdocs)
include_once(dirname(__FILE__) . "/../../central/config_opac.php");
include_once(dirname(__FILE__) . "/../../central/config.php");

// Go up one level (myabcd -> opac)
include_once(dirname(__FILE__) . "/../functions.php");
include_once(dirname(__FILE__) . "/../functions/send_mails.php");

// Same level (myabcd)
include_once(dirname(__FILE__) . "/my-functions.php");

// Reserves: same rules and same writing as Central
include_once(dirname(__FILE__) . "/../../central/circulation/inc_reserve.php");
// --- END OF CORRECTION ---

/**
 * Global User Validation Function
 * (This function is correct)
 */
function opac_VerificarStatusUsuario($user_id)
{
    global $db_path, $cisis_path, $msgstr, $converter_path; // Set $converter_path

    // Ensure that $converter_path is defined (this function can be called before my-functions)
    if (!isset($converter_path)) $converter_path = $cisis_path . "mx";

    $today = date("Ymd");

    // 1. Check Active Suspensions
    $mxs = $converter_path . " " . $db_path . "suspml/data/suspml \"pft=if v20='" . $user_id . "' then if v1='S' and v10='0' then if '" . $today . "'>=v30 and '" . $today . "'<=v60 then 'SUSPENSO' fi, fi fi\" now";
    exec($mxs, $out_s);
    if (!empty($out_s) && isset($out_s[0]) && trim($out_s[0]) == 'SUSPENSO') {
        return ['status' => 'error', 'message' => ($msgstr["user_suspended"] ?? "User suspended.")];
    }

    // 2. Check for Outstanding Fines
    $mxm = $converter_path . " " . $db_path . "suspml/data/suspml \"pft=if v20='" . $user_id . "' then if v1='M' and v10='0' then 'MULTA' fi, fi\" now";
    exec($mxm, $out_m);
    if (!empty($out_m) && isset($out_m[0]) && trim($out_m[0]) == 'MULTA') {
        return ['status' => 'error', 'message' => ($msgstr["user_fined"] ?? "User with outstanding fines.")];
    }

    // 3. Check Overdue Loans
    $mxl = $converter_path . " " . $db_path . "trans/data/trans \"pft=if v20='" . $user_id . "' then if v1='P' then v40, fi fi\" now";
    exec($mxl, $out_l);
    foreach ($out_l as $data_devolucao) {
        $data_devolucao = trim(substr($data_devolucao, 0, 8)); // Gets YYYYMMDD
        if ($data_devolucao != "" && $today > $data_devolucao) {
            return ['status' => 'error', 'message' => ($msgstr["loanoverduer"] ?? "The user has overdue loans.")];
        }
    }

    return ['status' => 'success', 'message' => 'OK'];
}


/**
 * Messages of the checks of a reserve (codes of circ_reserve_check(), central/circulation/inc_reserve.php).
 */
function opac_reserve_message(string $code): string
{
    global $msgstr;
    $keys = [
        "pending_sanctions"    => ["reserve_err_sanctions", "You have suspensions or unpaid fines."],
        "useroverdued"         => ["loanoverduer", "You have overdue loans."],
        "limituserdate"        => ["reserve_err_expired", "Your registration has expired."],
        "cannot_be_reserved"   => ["cannot_be_reserved", "This item cannot be reserved."],
        "duploan"              => ["reserve_err_on_loan", "You already have a copy of this title on loan."],
        "yareservado"          => ["err_reserve_duplicated", "You already have an active reservation for this item."],
        "no_more_reservations" => ["err_reserve_limit_exceeded", "Your reservation limit has been exceeded."],
        "userne"               => ["reserve_err_user", "Your user was not found in the circulation."],
        "notreserved"          => ["reserve_err_failed", "The reservation could not be saved."],
        "notfound"             => ["err_item_not_found", "Item not found."],
    ];
    $k = $keys[$code] ?? ["reserve_err_failed", "The reservation could not be saved."];
    return (string) ($msgstr[$k[0]] ?? $k[1]);
}

/** Text of a message with {name} values. */
function opac_reserve_text(string $key, string $default, array $vars = []): string
{
    global $msgstr;
    $text = (string) ($msgstr[$key] ?? $default);
    foreach ($vars as $name => $value) $text = str_replace("{" . $name . "}", (string) $value, $text);
    return $text;
}

/**
 * Checks a reserve without saving it (step 1, prepare_reservation.php).
 * The rules are the ones of Central (circ_reserve_check): sanctions, overdue
 * loans, expiry, copies of the title, loan policy (column "reserve" = Y),
 * pft_reserve.pft, title already on loan or reserved, limit of the type of user.
 *
 * @return array ['title', 'control_number', 'position' (place in the queue if confirmed)]
 * @throws Exception with the message for the reader
 */
function opac_VerificarReserva($user_id, $user_type, $item_mfn, $item_base)
{
    $base = strtolower(trim((string) $item_base));
    $mfn = trim((string) $item_mfn);
    if (!ctype_digit($mfn) || !circ_valid_name($base)) throw new Exception(opac_reserve_message("notfound"));
    $record = circ_reserve_record($base, (int) $mfn);
    if ($record === null) throw new Exception(opac_reserve_message("notfound"));
    $state = circ_reserve_user_state((string) $user_id);
    if ($state === null) throw new Exception(opac_reserve_message("userne"));
    $error = circ_reserve_check((string) $user_id, $state, $base, $record["cn"], true);
    if ($error != "") throw new Exception(opac_reserve_message($error));
    return [
        'title' => $record["title"],
        'control_number' => $record["cn"],
        'position' => count(circ_reserve_queue($base, $record["cn"])) + 1,
        'type' => $state["type"],
    ];
}

/**
 * Saves a reserve (step 2, reserve_action.php): checks everything again and
 * creates the record through WXIS, as the reserves made in Central.
 *
 * @param int|string $dias_espera days the reader can wait (kept in v41)
 */
function opac_GravarReserva($user_id, $item_base, $item_mfn, $dias_espera = "")
{
    $item = opac_VerificarReserva($user_id, "", $item_mfn, $item_base);
    $extra = [];
    $days = trim((string) $dias_espera);
    if (ctype_digit($days) && (int) $days > 0 && (int) $days <= 365) $extra[41] = (int) $days;
    $base = strtolower(trim((string) $item_base));
    if (!circ_reserve_create((string) $user_id, $item["type"], $base, $item["control_number"], "OPAC", $extra)) {
        throw new Exception(opac_reserve_message("notreserved"));
    }
    return [
        'status' => 'success',
        'message' => opac_reserve_text("reserve_success_position", "Reservation confirmed! Your place in the queue: {n}.", ["n" => $item["position"]]),
        'position' => $item["position"],
    ];
}


// -------------------------------------------------------------------
// OLD FUNCTIONS (RENEW, CANCEL) - THESE WERE CORRECT AND REMAIN UNCHANGED
// -------------------------------------------------------------------

/**
 * Renews a loan of the reader. Only an active loan of that reader, with the
 * policy of its type of object, and not when other readers wait for the title.
 */
function opac_RenovarEmprestimo($loan_id_mfn, $user_id, $user_type, $copy_type = "")
{
    global $db_path, $cisis_path, $lang, $msgstr, $converter_path;
    $today = date("Ymd");
    $time = date("h:i:s");

    try {
        // --- Validation 1: User Status (OK) ---
        $status_usuario = opac_VerificarStatusUsuario($user_id);
        if ($status_usuario['status'] == 'error') {
            throw new Exception($status_usuario['message']);
        }


        // [Validation 2] The loan is an active loan of this reader (trans: v1 P, v20 user,
        // v70 type of user, v80 type of object, v95 control number, v98 database)
        $mfn = trim((string) $loan_id_mfn);
        if (!ctype_digit($mfn) || preg_match('/[\s"$*+()^|<>\'\\\\]/', (string) $user_id)) {
            throw new Exception($msgstr["err_renewal_failed"] ?? "Failed to save the renewal to the database.");
        }
        $loan_id_mfn = (int) $mfn;
        $rows = circ_reserve_read_mfn("trans", $loan_id_mfn, "v1,'|',v20,'|',v70,'|',v80,'|',v95,'|',v98,'|',f(nocc(v200),1,0),'|'/");
        $t = explode("|", $rows[0] ?? "");
        if (trim($t[0]) !== "P" || trim($t[1] ?? "") !== (string) $user_id) {
            throw new Exception($msgstr["err_renewal_failed"] ?? "Failed to save the renewal to the database.");
        }

        // [Validation 3] Loan policy of the type of object and of the type of user
        $policy = circ_reserve_policy();
        $type_user = strtoupper(trim($t[2] ?? "")) ?: strtoupper(trim((string) $user_type));
        $LoanPolicy = $policy[strtoupper(trim($t[3] ?? ""))][$type_user] ?? "";
        if ($LoanPolicy == "") {
            throw new Exception($msgstr["err_policy_not_found"] ?? "Loan policy not found for user type: $user_type");
        }
        $splitpolicies = explode("|", $LoanPolicy);
        $allowrenewals = (int) ($splitpolicies[6] ?? 0); // Column 7 = Renewal limit
        $loanterm = $splitpolicies[5] ?? 'D';  // Column 6 = Term (D/H)
        $loanlong = (int) ($splitpolicies[3] ?? 7);   // Column 4 = Duration

        // [Validation 4] Renewal limit
        if ((int) trim($t[6] ?? "0") >= $allowrenewals) {
            throw new Exception($msgstr["renewallimitreached"] ?? "Renewal limit reached.");
        }

        // [Validation 5] Other readers wait for the title
        if (trim($t[4] ?? "") != "" && count(circ_reserve_queue(strtolower(trim($t[5] ?? "")), trim($t[4]))) > 0) {
            throw new Exception($msgstr["documentreserved"] ?? "This item has been reserved by another user and cannot be renewed.");
        }

        // --- SUCCESS: Execute the Renewal ---
        $timeto = "";
        if ($loanterm == "H") {
            $dateto_obj = new DateTime("+$loanlong hours");
            $dateto = $dateto_obj->format("Ymd");
            $timeto = $dateto_obj->format("h:i:s");
        } else {
            $dateto_obj = new DateTime("+$loanlong days");
            $dateto = $dateto_obj->format("Ymd");
        }

        $mxa = $converter_path . " " . $db_path . "trans/data/trans \"proc='<200>^a" . $today . "^b" . $time . "^c" . $dateto . "^d" . $timeto . "^e" . $user_id . "<" . "/200>'\" from=" . $loan_id_mfn . " count=1 copy=" . $db_path . "trans/data/trans now";
        exec($mxa, $out_update, $banderamx);

        if ($banderamx != 0) {
            throw new Exception($msgstr["err_renewal_failed"] ?? "Failed to save the renewal to the database.");
        }

        return ['status' => 'success', 'message' => $msgstr["success_operation"] ?? "Renewal confirmed!"];
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => $e->getMessage()];
    }
}

/** Cancels a reserve of the reader (only an active reserve of that reader). */
function opac_CancelarReserva($reservation_mfn, $user_id)
{
    global $msgstr;
    $mfn = trim((string) $reservation_mfn);
    if (!ctype_digit($mfn) || !circ_reserve_cancel((int) $mfn, (string) $user_id, "OPAC")) {
        return ['status' => 'error', 'message' => $msgstr["err_cancel_failed"] ?? "Error updating the database."];
    }
    return ['status' => 'success', 'message' => $msgstr["reserve_cancel_success"] ?? "Reservation successfully cancelled."];
}
