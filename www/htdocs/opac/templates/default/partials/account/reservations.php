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
 *                    ("Y-m-d H:i:s" or null), location, status (0 waiting,
 *                    3 ready for pickup), position (place in the queue)
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from myabcd/inc/reserve.php (OPAC themes, part 6b)
 *  2026-12-21 rogercgui Situation of each reserve: place in the queue or ready for pickup.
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
				<th><?php echo $msgstr["reserve_status"] ?? "Situation"; ?></th>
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
							OnClick="CancelReservation('<?php echo (int) $reserve['id'] ?>')">
							<?php echo $msgstr["cancel"]; ?>
						</button>
					</td>
					<td>
						<p><?php echo htmlspecialchars($reserve['title']); ?></p>

					</td>
					<td>
						<?php if (($reserve['status'] ?? '0') === '3') { ?>
							<span class="badge text-bg-success"><?php echo $msgstr["reserve_ready"] ?? "Ready for pickup"; ?></span>
							<?php if (!empty($reserve['expiration_date'])) { ?>
								<br><small><?php echo str_replace("{date}", htmlspecialchars(substr($reserve['expiration_date'], 0, 10)), $msgstr["reserve_ready_until"] ?? "until {date}"); ?></small>
							<?php } ?>
						<?php } else { ?>
							<span class="badge text-bg-secondary"><?php echo $msgstr["reserve_waiting"] ?? "Waiting"; ?></span>
							<?php if (!empty($reserve['position'])) { ?>
								<br><small><?php echo str_replace("{n}", (int) $reserve['position'], $msgstr["reserve_queue_position"] ?? "Your place in the queue: {n}"); ?></small>
							<?php } ?>
						<?php } ?>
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
