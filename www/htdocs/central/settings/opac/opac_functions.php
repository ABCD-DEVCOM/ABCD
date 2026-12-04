<?php
/*
* @file        opac_functions.php
* @author      Roger Craveiro Guilherme
* @date        2025-10-05
* @description Central file for reusable functions in the OPAC configuration.
*
* CHANGE LOG:
* 2023-03-05 rogercgui - Created the file and implemented get_available_alphabets() and get_dictionary_characters() functions.
* 2026-12-03 rogercgui - opac_cfg_row_buttons(), opac_cfg_add_row_button() and opac_cfg_clean_value() for the editable tables.
* 2026-12-04 rogercgui - opac_cfg_message() and opac_cfg_out(): one way to show messages in every page.
* 2026-12-04 rogercgui - opac_cfg_out() keeps texts in ISO-8859-1 (they were printed empty).
*/


/**
 * Retorna um array com os alfabetos (conjuntos de caracteres) disponíveis.
 * A função varre o diretório opac_conf/alpha para encontrar os arquivos .tab.
 *
 * @param string $db_path O caminho para a pasta de bases de dados (ex: /ABCD/www/bases/).
 * @param string $charset O charset em uso (ex: UTF-8).
 * @return array Um array associativo com os nomes dos alfabetos.
 */
function get_available_alphabets($db_path, $charset = "UTF-8")
{
    $alphabets = array();
    $alpha_dir = $db_path . "opac_conf/alpha/" . $charset;

    if (is_dir($alpha_dir)) {
        if ($handle = opendir($alpha_dir)) {
            while (false !== ($entry = readdir($handle))) {
                // Garante que é um arquivo e que a extensão é .tab
                if (is_file($alpha_dir . "/" . $entry) && pathinfo($entry, PATHINFO_EXTENSION) === 'tab') {
                    // Adiciona o nome completo do arquivo ao array
                    $alphabets[] = $entry;
                }
            }
            closedir($handle);
        }
    }
    sort($alphabets); // Opcional: ordena o array para consistência
    return $alphabets;
}


/**
 * Lê os alfabetos definidos para uma base de dados específica (no arquivo .lang)
 * e retorna um array consolidado com todos os caracteres ("letras") desses alfabetos.
 *
 * @param string $db_path O caminho para a pasta de bases de dados.
 * @param string $base O nome da base de dados.
 * @param string $lang O idioma em uso.
 * @param string $charset O charset em uso.
 * @return array Um array de caracteres para ser usado na extração do dicionário.
 */
function get_dictionary_characters($db_path, $base, $lang, $charset = "UTF-8")
{
    $character_list = array();
    $lang_file = $db_path . $base . "/opac/" . $lang . "/" . $base . ".lang";

    // Se o arquivo .lang específico da base não existir, retorna um alfabeto padrão como fallback.
    if (!file_exists($lang_file)) {
        return array_merge(range('A', 'Z'), range('0', '9'));
    }

    // Lê os nomes dos alfabetos definidos para esta base (ex: ARABIC, LATIN)
    $selected_alphabets = file($lang_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($selected_alphabets as $alphabet_name_with_ext) {
        // Remove a extensão .tab se ela estiver presente
        $alphabet_name = str_replace('.tab', '', $alphabet_name_with_ext);

        $alphabet_file = $db_path . "opac_conf/alpha/" . $charset . "/" . $alphabet_name . ".tab";

        if (file_exists($alphabet_file)) {
            $characters = file($alphabet_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            // Adiciona os caracteres do arquivo .tab à lista principal
            $character_list = array_merge($character_list, $characters);
        }
    }

    // Remove duplicatas e linhas vazias que possam ter sido adicionadas
    $character_list = array_filter(array_unique($character_list));

    // Se, após tudo, a lista estiver vazia, retorna o fallback
    if (empty($character_list)) {
        return array_merge(range('A', 'Z'), range('0', '9'));
    }

    return $character_list;
}

/**
 * Função helper para ler arquivos de texto e corrigir encoding para UTF-8.
 * Substitui todas as chamadas file() que podem conter acentos.
 */
function file_get_contents_utf8($filepath)
{
    if (!file_exists($filepath)) {
        return false;
    }
    $content = file_get_contents($filepath);

    // Detecta codificação provável (ISO-8859-1, UTF-8, Windows-1252, etc.)
    $encoding = mb_detect_encoding($content, ['UTF-8', 'ISO-8859-1', 'Windows-1252'], true);

    // Converte tudo para UTF-8 se necessário
    if ($encoding && $encoding !== 'UTF-8') {
        $content = mb_convert_encoding($content, 'UTF-8', $encoding);
    }

    // Remove o BOM (Byte Order Mark) UTF-8, se existir
    $content = preg_replace('/^\x{EF}\x{BB}\x{BF}/', '', $content);

    // Retorna um array de linhas, similar a file()
    return preg_split('/[\r\n]+/', $content);
}

/**
 * Buttons of a row of an editable table (pattern of facetas_cnf.php). The
 * functions are in assets/js/opac_config.js.
 *
 * @param array $which buttons to show, in this order: up, down, copy, delete
 * @return string HTML
 */
function opac_cfg_row_buttons(array $which = ['up', 'down', 'copy', 'delete']): string
{
	global $msgstr;
	$buttons = [
		'up'     => "<button type=\"button\" class=\"bt bt-gray\" title=\"" . htmlspecialchars($msgstr["cfg_move_up"] ?? "Move up") . "\" onclick=\"moveRow(this, -1)\"><i class=\"fas fa-arrow-up\"></i></button>",
		'down'   => "<button type=\"button\" class=\"bt bt-gray\" title=\"" . htmlspecialchars($msgstr["cfg_move_down"] ?? "Move down") . "\" onclick=\"moveRow(this, 1)\"><i class=\"fas fa-arrow-down\"></i></button>",
		'copy'   => "<button type=\"button\" class=\"bt bt-blue\" title=\"" . htmlspecialchars($msgstr["cfg_duplicate"] ?? "Duplicate") . "\" onclick=\"duplicateRow(this)\"><i class=\"far fa-copy\"></i></button>",
		'delete' => "<button type=\"button\" class=\"bt bt-red\" title=\"" . htmlspecialchars($msgstr["cfg_delete"] ?? "Delete") . "\" onclick=\"deleteRow(this)\"><i class=\"fas fa-trash-alt\"></i></button>",
	];
	$html = [];
	foreach ($which as $name) {
		if (isset($buttons[$name])) $html[] = $buttons[$name];
	}
	return implode(" ", $html);
}

/**
 * "Add line" button: adds to the table the row of its <template>.
 *
 * @param string $target id of the tbody (or container) that has the <template>
 * @param string $label  text of the button (default: cfg_add_line)
 */
function opac_cfg_add_row_button(string $target, string $label = ""): string
{
	global $msgstr;
	if ($label === "") $label = $msgstr["cfg_add_line"] ?? "Add line";
	return "<button type=\"button\" class=\"bt bt-gray\" onclick=\"addRowFromTemplate('" . htmlspecialchars($target) . "')\"><i class=\"fas fa-plus\"></i> " . htmlspecialchars($label) . "</button>";
}

/**
 * A value saved in a line of a .info/.tab file: one line, without the
 * separator "|".
 */
function opac_cfg_clean_value($value): string
{
	return trim(str_replace(["\r", "\n", "|"], [" ", " ", "/"], (string) $value));
}

/**
 * Changes keys of a KEY=VALUE file (opac.def), keeping the other lines.
 * An empty value removes the key; a key not in the file is added at the end.
 *
 * @param array $values KEY => value
 * @return bool false when the file could not be written
 */
function opac_cfg_def_set(string $file, array $values): bool
{
	$lines = is_file($file) ? preg_split('/\r\n|\n|\r/', rtrim((string) file_get_contents($file), "\r\n")) : [];
	$out = [];
	foreach ($lines as $line) {
		$key = trim(explode("=", $line, 2)[0]);
		if (strpos($line, "=") !== false && array_key_exists($key, $values)) {
			$value = trim(str_replace(["\r", "\n"], "", (string) $values[$key]));
			if ($value !== "") $out[] = $key . "=" . $value;
			unset($values[$key]);
			continue;
		}
		if ($line !== "" || !empty($out)) $out[] = $line;
	}
	foreach ($values as $key => $value) {
		$value = trim(str_replace(["\r", "\n"], "", (string) $value));
		if ($value !== "") $out[] = $key . "=" . $value;
	}
	return file_put_contents($file, implode("\n", $out) . "\n") !== false;
}

/**
 * Text from the request or from a file, ready to be printed in HTML.
 */
function opac_cfg_out($value): string
{
	$value = (string) $value;
	// Pages in ISO-8859-1 have their messages in ISO-8859-1
	return htmlspecialchars($value, ENT_QUOTES, mb_check_encoding($value, 'UTF-8') ? 'UTF-8' : 'ISO-8859-1');
}

/**
 * Message box of the settings pages (assets/css/styles.css, .opac-msg).
 *
 * @param string $type   success | error | warning | info
 * @param string $text   message (plain text, escaped here)
 * @param string $detail optional detail shown below, e.g. the file saved
 * @return string HTML
 */
function opac_cfg_message(string $type, string $text, string $detail = ""): string
{
	$icons = [
		'success' => 'fa-check-circle',
		'error'   => 'fa-times-circle',
		'warning' => 'fa-exclamation-triangle',
		'info'    => 'fa-info-circle',
	];
	if (!isset($icons[$type])) $type = 'info';
	$html = '<div class="opac-msg opac-msg-' . $type . '" role="' . ($type === 'error' ? 'alert' : 'status') . '">'
		. '<i class="fas ' . $icons[$type] . '"></i> <span>' . opac_cfg_out($text) . '</span>';
	if ($detail !== "") $html .= '<code>' . opac_cfg_out($detail) . '</code>';
	return $html . '</div>';
}

/**
 * One line of a list of checks (<ul class="opac-checks">).
 *
 * @param string $status ok | error | warning | info
 * @param string $text   what was checked (plain text, tags removed)
 * @param string $detail optional path or value
 */
function opac_cfg_check(string $status, string $text, string $detail = ""): string
{
	$icons = ['ok' => 'fa-check-circle', 'error' => 'fa-times-circle', 'warning' => 'fa-exclamation-triangle', 'info' => 'fa-info-circle'];
	if (!isset($icons[$status])) $status = 'info';
	$html = '<li class="opac-check opac-check-' . $status . '"><i class="fas ' . $icons[$status] . '"></i> ' . opac_cfg_out(strip_tags($text));
	if ($detail !== "") $html .= ' <code>' . opac_cfg_out($detail) . '</code>';
	return $html . '</li>';
}
