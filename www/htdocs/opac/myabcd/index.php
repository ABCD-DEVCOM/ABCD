<?php
include_once(realpath(__DIR__ . '/../../central/config_opac.php'));
include_once(realpath(__DIR__ . '/../functions.php'));

if (isset($_REQUEST['ctx'])) {
    // Apenas garante que a variável $ctx_path (usada em links) exista,
    // caso o config_opac.php não a tenha criado por algum motivo de escopo.
    if (!isset($ctx_path)) {
        $ctx_path = "&ctx=" . $_REQUEST['ctx'];
    }
}

// --- 2. VERIFICAÇÃO DE SEGURANÇA (ANTES DE QUALQUER HTML) ---
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {

    // Pega a URL exata que o usuário tentou acessar
    $RedirectUrl = $_SERVER['REQUEST_URI'];

    // $link_logo vem do config_opac.php
    $login_page_url = $link_logo . "login.php?RedirectUrl=" . urlencode($RedirectUrl);

    // Redireciona e PARA
    header("Location: " . $login_page_url);
    exit;
}

include("../head-my.php");       // 1. Inclui o <head> do OPAC
$page_title = $msgstr["my_account"]; // Define o título da página
include("../../$app_path/lang/prestamo.php");
include("../../$app_path/lang/mysite.php");
include("my-functions.php");
// Reserves not picked up in time go to the next reader (central/circulation/inc_reserve.php)
circ_reserve_housekeeping();

$user_iso = LeerRegistro();
$dataarr = getUserStatus();

// Data of the user area, shown by the theme (views/my_account.php)
render_template('views/my_account.php', opac_account_data(is_array($dataarr) ? $dataarr : []));

include get_template_file("views/footer.php");
