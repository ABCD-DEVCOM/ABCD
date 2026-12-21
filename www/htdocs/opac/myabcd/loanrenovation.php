<?php
/*
 * LOANRENOVATION.PHP
 * Renewal of a loan of the logged-in reader (AJAX of the "My account" page):
 * calls opac_RenovarEmprestimo() of myabcd_services.php and returns JSON.
 *
 *   POST loanid (MFN of the loan in trans), copytype
 *
 * 2026-12-21 rogercgui Only a loan of the reader (opac_RenovarEmprestimo()); POST from the site only.
 * 2026-12-21 rogercgui Same renewal as Central (circ_renew()).
 * 2026-12-21 rogercgui Comments and messages in English.
 */

include_once("myabcd_services.php");
// Messages of the renewal (prestamo.tab, as Central)
include_once(dirname(__FILE__) . "/../../central/lang/prestamo.php");

if (session_status() == PHP_SESSION_NONE) {
  session_start();
}

$response = [
  'status' => 'error',
  'message' => $msgstr["renew_failed"] ?? 'The renewal could not be saved.'
];

header('Content-Type: application/json; charset=UTF-8');

try {
  if (!isset($_SESSION["user_id"]) || !isset($_SESSION["user_type"])) {
    throw new Exception($msgstr["err_not_logged_in"] ?? "You are not logged in.");
  }
  $user_id = $_SESSION["user_id"];
  $user_type = $_SESSION["user_type"];

  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !circ_request_from_site()) {
    throw new Exception('Forbidden');
  }

  // Parameters of the AJAX call (fields of the old form)
  $copy_type = $_POST["copytype"] ?? '';
  $loan_id_mfn = $_POST["loanid"] ?? '';

  // MFN of the loan (older pages sent "trans MFN")
  $splittxt = explode(" ", $loan_id_mfn);
  if (count($splittxt) > 1) {
    $loan_id_mfn = $splittxt[1];
  }

  if (empty($loan_id_mfn)) {
    throw new Exception($msgstr["renew_failed"] ?? "The renewal could not be saved.");
  }

  // Same renewal as Central (central/circulation/inc_renew.php)
  $response = opac_RenovarEmprestimo($loan_id_mfn, $user_id, $user_type, $copy_type);
} catch (Exception $e) {
  $response['status'] = 'error';
  $response['message'] = $e->getMessage();
}

echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
exit;
