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
 */

global $lang;


// --- 1. CONFIGURAÇÃO E AUTENTICAÇÃO ---

// REMOVIDO: Bloco if (session_status() ...) e session_start() removidos daqui.

// (myabcd_services.php é incluído e os includes DENTRO dele agora funcionam)
include_once("myabcd_services.php"); // Este arquivo agora é o primeiro e controla a sessão.

// 1. Verifica se um idioma foi passado na URL (ex: ?lang=en)
if (isset($_REQUEST["lang"]) && !empty($_REQUEST["lang"])) {

    // Se sim, este idioma tem PRIORIDADE.
    $lang = $_REQUEST["lang"];
    $_SESSION["lang"] = $lang; // Atualiza a sessão para o futuro

} elseif (isset($_SESSION["lang"])) {

    // 2. Se não veio na URL, usa o que já estava na sessão
    $lang = $_SESSION["lang"];
}

header('Content-Type: application/json; charset=UTF-8');

// --- 2. VERIFICAR LOGIN ---
// Agora $_SESSION['user_id'] será lido da sessão correta (OPAC_SESSION_ID)
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {

    $login_button = '<a class="nav-link text-dark custom-top-link mx-2" href="#" data-bs-toggle="modal" data-bs-target="#loginModal">
            <i class="fas fa-sign-in-alt"></i>' . ($msgstr['front_login'] ?? 'Entrar') .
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

// --- 3. INÍCIO DA VALIDAÇÃO (SE ESTIVER LOGADO) ---
$response = ['status' => 'error', 'message' => 'Erro desconhecido.'];

try {
    $user_id = $_SESSION['user_id'];
    $user_type = $_SESSION['user_type'];
    $item_mfn = isset($_GET['mfn']) ? trim((string) $_GET['mfn']) : '';
    $item_base = isset($_GET['base']) ? trim((string) $_GET['base']) : '';

    if (empty($item_mfn)) {
        throw new Exception($msgstr["err_mfn_not_provided"] ?? "MFN do item não fornecido.");
    }

    // --- 4. CHAMA A FUNÇÃO DE VERIFICAÇÃO CENTRAL ---
    // (Esta função faz TODAS as 5 validações e retorna os dados do item)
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


// --- 5. RETORNO JSON ---
echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
exit;
