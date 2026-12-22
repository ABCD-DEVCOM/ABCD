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
 * 2026-12-21 rogercgui Renewal with circ_renew() of Central (calendar, policy, reserves).
 * 2026-12-21 rogercgui Reserves only with WEBRESERVATION=Y and renewals only with
 *            WEBRENOVATION=Y in opac.def, as the buttons of the pages.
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
// Renewals: same rules and same writing as Central
include_once(dirname(__FILE__) . "/../../central/circulation/grabar_log.php");
include_once(dirname(__FILE__) . "/../../central/circulation/inc_renew.php");
// --- END OF CORRECTION ---

/** Is an online service of opac.def (WEBRESERVATION, WEBRENOVATION) turned on? */
function opac_service_enabled(string $key): bool
{
    return strtoupper(trim((string) ($GLOBALS['opac_gdef'][$key] ?? ''))) === 'Y';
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
    if (!opac_service_enabled('WEBRESERVATION')) throw new Exception(opac_reserve_message("cannot_be_reserved"));
    if (!ctype_digit($mfn) || !circ_valid_name($base)) throw new Exception(opac_reserve_message("notfound"));
    if (!opac_base_ip_allowed($base)) throw new Exception(opac_ip_denied_message());
    circ_reserve_housekeeping();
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
// Renew and cancel
// -------------------------------------------------------------------

/**
 * Renews a loan of the reader, with the rules and the writing of Central
 * (circ_renew(), central/circulation/inc_renew.php): only an active loan of
 * that reader, renewals allowed by the policy, limit dates, no reader waiting
 * for the title, overdue only when the policy allows it, no sanctions; the new
 * due date follows the calendar and the opening days.
 */
function opac_RenovarEmprestimo($loan_id_mfn, $user_id, $user_type = "", $copy_type = "")
{
    global $msgstr;
    $mfn = trim((string) $loan_id_mfn);
    if (!opac_service_enabled('WEBRENOVATION') || !ctype_digit($mfn)) {
        return ['status' => 'error', 'message' => $msgstr["renew_failed"] ?? "The renewal could not be saved."];
    }
    $r = circ_renew((int) $mfn, ["user" => (string) $user_id, "operator" => "OPAC", "source" => "OPAC"]);
    $text = (string) ($msgstr[$r["code"]] ?? $r["code"]);
    if ($r["detail"] != "") $text .= ". " . $r["detail"];
    if (!$r["ok"]) {
        return ['status' => 'error', 'message' => $text];
    }
    $due = substr($r["due"], 6, 2) . "/" . substr($r["due"], 4, 2) . "/" . substr($r["due"], 0, 4);
    return ['status' => 'success', 'message' => str_replace("{date}", $due, $msgstr["renew_ok_until"] ?? "Renewed until {date}."), 'due' => $r["due"]];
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
