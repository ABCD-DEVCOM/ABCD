<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/views/selection.php
 *  Purpose:  Selected records page (index.php?cookie=...): title, e-mail and
 *            reservation forms, toolbar and the records.
 *
 *  Variables:
 *    $accion            action of the page (mail_one, reserve_one, print, print_one...)
 *    $hidden_fields     [name => value] of the request, kept in the e-mail form
 *    $disclaimer        lines of opac_conf/<lang>/disclaimer.txt (shown in the reserve modal)
 *    $show_toolbar      true when the toolbar is shown (not in the "one record" actions)
 *    $toolbar           data of partials/selection/toolbar.php
 *    $selection         data of partials/selection/records.php, or null without selection
 *    $selection_output  messages printed by WXIS while reading the selection (errors)
 *    $print             true when the page opens the print dialog
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from views/view_selection.php (OPAC themes, part 5)
 *  2026-12-01 rogercgui E-mail and reservation forms in partials/selection (OPAC themes, part 6c)
 *  2026-12-21 rogercgui Reservation form removed: the reserve button opens a modal for all titles.
 * -------------------------------------------------------------------------
 */
?>

<div id="page">
	<div id="content">
		<div class="d-flex justify-content-between py-3 my-3">
			<?php
			$backButtonHTML = '<a href="javascript:history.back()" class="btn btn-secondary" title="' . $msgstr["back"] . '"><i class="fas fa-arrow-left"></i> ' . $msgstr["back"] . '</a>';
			echo "<h2>" . $msgstr["front_records_selected"] . "</h2> " . $backButtonHTML;
			?>
		</div>

		<div id="myMail" class="card bg-white p-2 my-4" style="display:<?php if ($accion == "mail_one") echo "block"; else echo "none"; ?>;">
			<?php render_template('partials/selection/mail_form.php', ['fields' => $hidden_fields]); ?>
		</div>
		<?php if (!empty($disclaimer)) { ?>
			<!-- Shown in the reserve modal (ReserveSelection()) -->
			<div id="opacReserveDisclaimer" hidden><?php foreach ($disclaimer as $line) echo $line . "<br>"; ?></div>
		<?php } ?>

		<?php if ($show_toolbar) { ?>

			<div class="btn-toolbar" role="toolbar">
				<?php
				render_template('partials/selection/toolbar.php', ['buttons' => $toolbar]);
				?>
			</div>
			<hr>
		<?php } ?>

		<?php if ($selection !== null) { echo $selection_output; render_template('partials/selection/records.php', $selection); } ?>

		<?php if ($print) { ?>
			<script>
				window.print()
			</script>

		<?php
		}
		?>
	</div>
</div>
