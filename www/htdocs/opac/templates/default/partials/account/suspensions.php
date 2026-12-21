<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/account/suspensions.php
 *  Purpose:  User area: active suspensions (card of views/my_account.php,
 *            shown only when there are suspensions).
 *
 *  Variables:
 *    $suspensions   start, end ("Y-m-d H:i:s" or null), days, obs
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from myabcd/inc/suspensions.php (OPAC themes, part 6b)
 *  2026-12-21 rogercgui Shown in its own card of views/my_account.php; Library column removed.
 * -------------------------------------------------------------------------
 */

$no_date = "<span class='text-danger'>" . $msgstr["datenull"] . "</span>";
?>
<?php if (!empty($suspensions)) { ?>
	<div class="table-responsive">
		<table class="table table-striped">
			<tr>
				<th><?php echo $msgstr["from"]; ?></th>
				<th><?php echo $msgstr["to"]; ?></th>
				<th><?php echo $msgstr["duration"]; ?></th>
				<th><?php echo $msgstr["cause"]; ?></th>
			</tr>
			<?php foreach ($suspensions as $suspension) { ?>
				<tr>
					<td><?php echo $suspension['start'] ?? $no_date; ?></td>
					<td><?php echo $suspension['end'] ?? $no_date; ?></td>
					<td><?php echo $suspension['days'] !== "" ? $suspension['days'] . " " . $msgstr["days"] : ""; ?></td>
					<td><?php echo $suspension['obs']; ?></td>
				</tr>
			<?php } ?>
		</table>
	</div>
<?php } ?>
