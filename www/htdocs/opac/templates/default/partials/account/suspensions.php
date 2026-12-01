<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/account/suspensions.php
 *  Purpose:  User area: active suspensions. Not shown by views/my_account.php
 *            (as before); a theme can add it with
 *            render_template('partials/account/suspensions.php', ['suspensions' => $suspensions]).
 *
 *  Variables:
 *    $suspensions   start, end ("Y-m-d H:i:s" or null), days, obs, location
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from myabcd/inc/suspensions.php (OPAC themes, part 6b)
 * -------------------------------------------------------------------------
 */

$no_date = "<font color='red'>" . $msgstr["datenull"] . "</font>";
?>
<?php if (!empty($suspensions)) { ?>

	<h3 id="suspensions">
		<?php echo $msgstr["activesuspensions"]; ?>
		<span class="badge bg-warning">
			<?php echo count($suspensions); ?>
		</span>
	</h3>

	<input type="hidden" id="suspensionst" name="suspensionst" value="<?php echo count($suspensions); ?>" />


	<div class="card mb-5 table-responsive">
		<table class="table table-striped">
			<tr>
				<th><?php echo $msgstr["from"]; ?></th>
				<th><?php echo $msgstr["to"]; ?></th>
				<th><?php echo $msgstr["duration"]; ?></th>
				<th><?php echo $msgstr["cause"]; ?></th>
				<th><?php echo $msgstr["library"]; ?></th>
			</tr>

			<?php foreach ($suspensions as $suspension) { ?>

				<tr>
					<td><?php echo $suspension['start'] ?? $no_date; ?></td>
					<td><?php echo $suspension['end'] ?? $no_date; ?></td>
					<td><?php echo $suspension['days'] . " " . $msgstr["days"]; ?></td>
					<td><?php echo $suspension['obs']; ?></td>
					<td><?php echo $suspension['location']; ?></td>
				</tr>

			<?php } ?>
		</table>
	</div>

<?php } ?>
