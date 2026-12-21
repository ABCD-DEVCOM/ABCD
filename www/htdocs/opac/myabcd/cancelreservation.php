<?php
/*
 * Cancels a reservation of the reader (AJAX, JSON).
 *
 *   POST waitid (MFN of the reserve)
 *
 * 2026-12-21 rogercgui Only an active reserve of the reader, written through WXIS
 *            (opac_CancelarReserva()); POST from the site only.
 */

// Includes the services script (which pulls all configurations)
include_once("myabcd_services.php");

// --- 1. CONFIGURATION AND AUTHENTICATION ---
if (session_status() == PHP_SESSION_NONE) {
  session_start();
}



$response = [
  'status' => 'error',
  'message' => 'Unknown error.'
];

// Sets the header as JSON
header('Content-Type: application/json; charset=UTF-8');

try {
  // --- 2. VERIFY LOGIN ---
  if (!isset($_SESSION["user_id"]) || empty($_SESSION["user_id"])) {
    throw new Exception($msgstr["err_not_logged_in"] ?? "User not authenticated.");
  }

  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !circ_request_from_site()) {
    throw new Exception('Forbidden');
  }

  // --- 3. PARAMETERS ---
  $user_id = $_SESSION["user_id"];
  $reservation_mfn = $_POST["waitid"] ?? ''; // 'waitid' vem do AJAX

  if (empty($reservation_mfn)) {
    throw new Exception($msgstr["err_cancel_failed"] ?? "Error updating the database.");
  }

  // --- 4. CALL THE CENTRA SERVICE FUNCTIONL ---
  $response = opac_CancelarReserva($reservation_mfn, $user_id);
} catch (Exception $e) {
  $response['status'] = 'error';
  $response['message'] = $e->getMessage();
}

// --- 5. RETURN JSON ---
echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
exit;
