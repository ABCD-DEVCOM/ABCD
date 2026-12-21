<?php
/*
 * RESERVE_ACTION.PHP
 * Saves the reservation confirmed by the reader (step 2 of the modal).
 * The title is identified again by database and MFN, and every check is
 * made again (opac_GravarReserva()); nothing sent by the browser is trusted.
 *
 *   POST base, mfn, dias_espera (days the reader can wait)
 *
 * 2026-12-21 rogercgui Same rules and writing as Central (central/circulation/inc_reserve.php);
 *            POST from the site only; database and MFN instead of control number and title.
 */

include_once("myabcd_services.php");

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => $msgstr["err_not_logged_in"] ?? 'You are not logged in.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !circ_request_from_site()) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Forbidden'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $response = opac_GravarReserva(
        (string) $_SESSION['user_id'],
        (string) ($_POST['base'] ?? ''),
        (string) ($_POST['mfn'] ?? ''),
        (string) ($_POST['dias_espera'] ?? '')
    );
} catch (Exception $e) {
    $response = ['status' => 'error', 'message' => $e->getMessage()];
}

echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
exit;
