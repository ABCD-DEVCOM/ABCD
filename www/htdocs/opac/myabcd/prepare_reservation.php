<?php
/*
 * PREPARE_RESERVATION.PHP
 * Step 1 of a reservation: checks it (opac_VerificarReserva()) without saving
 * anything, and returns the title and the place in the queue for the modal.
 *
 *   GET base, mfn
 *
 * 2026-12-21 rogercgui Same checks as Central; no record is written here
 *            (the old availability check created an empty reserve record).
 * 2026-12-21 rogercgui Errors carry the title too (reserve of several selected titles).
 * 2026-12-21 rogercgui Comments and messages in English.
 */

global $lang;


// --- 1. Configuration and session (myabcd_services.php starts the session) ---
include_once("myabcd_services.php");

// Language of the request (?lang=en) has priority over the session
if (isset($_REQUEST["lang"]) && !empty($_REQUEST["lang"])) {

    $lang = $_REQUEST["lang"];
    $_SESSION["lang"] = $lang;

} elseif (isset($_SESSION["lang"])) {

    $lang = $_SESSION["lang"];
}

header('Content-Type: application/json; charset=UTF-8');

// --- 2. Login ---
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {

    $login_button = '<a class="nav-link text-dark custom-top-link mx-2" href="#" data-bs-toggle="modal" data-bs-target="#loginModal">
            <i class="fas fa-sign-in-alt"></i>' . ($msgstr['front_login'] ?? 'Login') .
        '</a>';
    $message_html = '<div class="mb-2">' .
        ($msgstr['err_not_logged_in'] ?? 'You are not logged in. Please log in to continue.') .
        '</div>' .
        '<div>' . $login_button . '</div>';

    echo json_encode([
        'status'  => 'auth_required',
        'message' => $message_html
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// --- 3. Checks of the reserve ---
$response = ['status' => 'error', 'message' => opac_reserve_message("notreserved")];

try {
    $user_id = $_SESSION['user_id'];
    $user_type = $_SESSION['user_type'];
    $item_mfn = isset($_GET['mfn']) ? trim((string) $_GET['mfn']) : '';
    $item_base = isset($_GET['base']) ? trim((string) $_GET['base']) : '';

    if (empty($item_mfn)) {
        throw new Exception($msgstr["err_mfn_not_provided"] ?? "Item not found.");
    }

    // Same checks as Central (myabcd_services.php, central/circulation/inc_reserve.php)
    $item_data = opac_VerificarReserva($user_id, $user_type, $item_mfn, $item_base);

    // Data of the confirmation modal (escaped: the modal shows it as HTML)
    $response = [
        'status'   => 'confirmation_required',
        'title'    => htmlspecialchars($item_data['title'], ENT_QUOTES, 'UTF-8'),
        'cn'       => htmlspecialchars($item_data['control_number'], ENT_QUOTES, 'UTF-8'),
        'base'     => strtolower($item_base),
        'mfn'      => (int) $item_mfn,
        'position' => $item_data['position'],
        'queue'    => opac_reserve_text("reserve_queue_position", "Your place in the queue: {n}", ["n" => $item_data['position']]),
    ];
} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
    // Title of the record, for the list of the reserve of several titles
    $record = (isset($item_base, $item_mfn) && ctype_digit($item_mfn) && circ_valid_name(strtolower($item_base)))
        ? circ_reserve_record(strtolower($item_base), (int) $item_mfn) : null;
    if ($record !== null) {
        $response['title'] = htmlspecialchars($record['title'], ENT_QUOTES, 'UTF-8');
    }
}


// --- 4. JSON ---
echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
exit;
