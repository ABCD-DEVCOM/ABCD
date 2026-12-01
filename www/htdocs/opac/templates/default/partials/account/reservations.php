<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/account/reservations.php
 *  Purpose:  User area: active reservations, with the cancel button of each
 *            one, and the hidden form sent by CancelReservation() (myabcd.js).
 *
 *  Variables:
 *    $reservations   id, record_id, title, date, confirmed_date, expiration_date
 *                    ("Y-m-d H:i:s" or null), location
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from myabcd/inc/reserve.php (OPAC themes, part 6b)
 * -------------------------------------------------------------------------
 */

$no_date = "<font color='red'>" . $msgstr["datenull"] . "</font>";
?>
<?php if (!empty($reservations)) { ?>
	<h3 id="reserve">
		<?php echo $msgstr["actualreserves"]; ?>
		<span class="badge bg-primary">
			<?php echo count($reservations); ?>
		</span>
	</h3>

	<div class="card mb-5 table-responsive">
		<table class="table table-striped table-responsive">
			<tr>
				<th><?php echo $msgstr["operation"]; ?></th>
				<th><?php echo $msgstr["publication"]; ?></th>
				<th><?php echo $msgstr["reserveddate"]; ?></th>
				<th><?php echo $msgstr["avaiblefrom"]; ?></th>
				<th><?php echo $msgstr["avaibleuntil"]; ?></th>
				<th><?php echo $msgstr["library"]; ?></th>
			</tr>
			<?php foreach ($reservations as $reserve) { ?>
				<tr>
					<td>
						<p><span class="badge text-bg-light"> <?php echo $reserve['record_id'] ?></span></p>
						<button type="button" class="btn btn-danger"
							OnClick="CancelReservation('<?php echo $reserve['id'] ?>')">
							<?php echo $msgstr["cancel"]; ?>
						</button>
					</td>
					<td>
						<p><?php echo $reserve['title']; ?></p>

					</td>
					<td><?php echo $reserve['date'] ?? $no_date ?></td>
					<td><?php echo $reserve['confirmed_date'] ?? $no_date ?></td>
					<td><?php echo $reserve['expiration_date'] ?? $no_date ?></td>
					<td><?php echo $reserve['location'] ?></td>
				</tr>


			<?php } ?>
		</table>
	</div>

<?php } ?>

<form name="formreservation" id="formreservation" method="POST" action="../cancelreservation.php" target="CheckOK">
	<input type="hidden" id="waitid" name="waitid" />
	<input type="hidden" id="userid" name="userid" />
</form>
