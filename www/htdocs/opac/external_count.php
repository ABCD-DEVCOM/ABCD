<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/external_count.php
 *  Purpose:  AJAX endpoint of the "Other sources" block of the results
 *            page: number of records of one external source for the
 *            visitor's words.
 *
 *            external_count.php?source=loc&q=dom+casmurro
 *            -> {"ok":true,"total":61,"link":"https://..."}
 *
 *            With view=preview, the first records of the source as HTML
 *            (partials/external/list.php of the active theme):
 *            -> {"ok":true,"total":61,"link":"https://...","html":"..."}
 *
 *            Only sources turned on for the OPAC (bases/external_sources.json)
 *            and only with EXTERNAL_SOURCES=Y in opac.def. Answers are kept
 *            in the OPAC cache (see functions/external_sources.php).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-04 rogercgui Created (external sources, part 4)
 *  2026-12-05 rogercgui view=preview: first records of the source (part 5)
 *  2026-12-17 rogercgui X-Robots-Tag: noindex
 *  2026-12-17 rogercgui No new session for a visitor without one; crawler check
 * -------------------------------------------------------------------------
 */

// Blank lines printed by the included files would come before the JSON
ob_start();
$opac_session_optional = true; // no new session for a visitor without one
include("../central/config_opac.php");
include("functions.php");
ob_end_clean();
// Only reads the session: other requests of the visitor do not wait for this one
session_write_close();

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

function opac_external_answer(int $status, array $data): void
{
	http_response_code($status);
	echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	exit;
}

if (($restricted_opac ?? 'N') === 'Y' && empty($_SESSION['user_id'])) {
	opac_external_answer(403, ['ok' => false, 'error' => 'login']);
}
if (!opac_external_on()) {
	opac_external_answer(404, ['ok' => false, 'error' => 'off']);
}

$id = (string) ($_GET['source'] ?? '');
$term = opac_external_clean_term((string) ($_GET['q'] ?? ''));
if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,39}$/', $id) || $term === '') {
	opac_external_answer(400, ['ok' => false, 'error' => 'request']);
}

opac_external_library();
$source = abcd_ext_source($id, 'opac', $db_path);
if ($source === null) {
	opac_external_answer(404, ['ok' => false, 'error' => 'source']);
}

if (($_GET['view'] ?? '') === 'preview') {
	$preview = opac_external_preview($source, $term);
	$html = render_template('partials/external/list.php', [
		'source' => ['id' => $source['id'], 'name' => $source['name']],
		'term' => $term,
		'total' => $preview['total'],
		'link' => $preview['link'],
		'records' => $preview['records'],
	], true);
	header('Cache-Control: private, max-age=600');
	opac_external_answer(200, ['ok' => $preview['ok'], 'total' => $preview['total'], 'link' => $preview['link'], 'html' => $html]);
}

$count = opac_external_count($source, $term);
header('Cache-Control: private, max-age=600');
opac_external_answer(200, ['ok' => $count['ok'], 'total' => $count['total'], 'link' => $count['link']]);
