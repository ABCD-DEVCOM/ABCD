<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/selection/records.php
 *  Purpose:  Selected records, grouped by database, with the XML button,
 *            the reservation notices and the titles that the reserve button
 *            sends to ReserveSelection() (OpacSelectionItems).
 *
 *  Variables (see opac_selection_data()):
 *    $bases               list of ['base', 'title', 'xml_ids', 'records' => [['content',
 *                         'cannot_reserve', 'pending_reservations', 'output' (WXIS errors),
 *                         'reservations_output']]]
 *    $reserve_items       [[base, mfn], ...] of the records that can be reserved
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from ShowSelection() in includes/inc_selection.php (OPAC themes, part 5)
 *  2026-12-01 rogercgui Each record with the theme of its database (OPAC themes, part 7b)
 *  2026-12-21 rogercgui OpacSelectionItems for the reserve modal (old reservation form removed).
 * -------------------------------------------------------------------------
 */

foreach ($bases as $group) {
	if ($group['xml_ids'] !== null) {
		echo "<a class='btn btn-light ' href=javascript:SendToXML(\"" . htmlspecialchars($group['xml_ids']) . "\")><i class=\"fa fa-code\"></i><span class=\"d-none d-sm-block\">XML<span></a>";
	}

	echo '<h3 class="my-5">' . $group['title'] . ' (' . htmlspecialchars($group['base']) . ')</h3>';

	foreach ($group['records'] as $record) {
		echo $record['output'];
		echo "<div class=\"card  bg-light-subtle my-2\">\n\t\t\t\t<div class=\"card-body\">";
		echo $record['reservations_output'];

		if ($record['pending_reservations'] > 0) {
			$pending_text = $msgstr["front_pending_reservations"] ?? "Pending reservations for this title: %s";
			echo '<div class="alert alert-warning" role="alert">' . sprintf($pending_text, $record['pending_reservations']) . '</div>';
		}

		render_record_template($group['base'], 'partials/selection/record.php', ['content' => $record['content'], 'cannot_reserve' => $record['cannot_reserve']]);

		echo "</div></div>";
	}
}

echo "<form method=post name=forma1 action=buscar_integrada.php onSubmit=\"Javascript:return false\">\n";
echo "<input type=hidden name=existencias>\n";
echo "</form> ";

echo '<script>var OpacSelectionItems = ' . json_encode($reserve_items, JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>';
