<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/account/fines.php
 *  Purpose:  User area: pending fines.
 *
 *  Variables:
 *    $fines   date ("Y-m-d H:i:s" or null), amount, type, obs
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from myabcd/inc/fines.php (OPAC themes, part 6b)
 *  2026-12-21 rogercgui Empty message; type shown with the observations.
 * -------------------------------------------------------------------------
 */

$no_date = "<span class='text-danger'>" . $msgstr["datenull"] . "</span>";
?>
<?php if (empty($fines)) { ?>
	<p class="text-muted mb-0"><?php echo $msgstr["account_no_fines"] ?? "No fines."; ?></p>
<?php } else { ?>
	<div class="table-responsive">
		<table class="table table-striped">
			<tr>
				<th><?php echo $msgstr["finedate"] ?? "Date"; ?></th>
				<th><?php echo $msgstr["amount"]; ?></th>
				<th><?php echo $msgstr["observations"]; ?></th>
			</tr>
			<?php foreach ($fines as $fine) { ?>
				<tr>
					<td><?php echo $fine['date'] ?? $no_date ?></td>
					<td><?php echo $fine['amount'] ?></td>
					<td><?php echo trim($fine['type'] . " " . $fine['obs']) ?></td>
				</tr>
			<?php } ?>
		</table>
	</div>
<?php } ?>
