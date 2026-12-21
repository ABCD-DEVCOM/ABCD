<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/account/reservations.php
 *  Purpose:  User area: active reservations, with the cancel button of each
 *            one (CancelReservation() of script_b.js).
 *
 *  Variables:
 *    $reservations   id, title, date, confirmed_date, expiration_date
 *                    ("Y-m-d H:i:s" or null), status (0 waiting,
 *                    3 ready for pickup), position (place in the queue)
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from myabcd/inc/reserve.php (OPAC themes, part 6b)
 *  2026-12-21 rogercgui Situation of each reserve: place in the queue or ready for pickup.
 *  2026-12-21 rogercgui Title first, empty message, unused form and Library column removed.
 * -------------------------------------------------------------------------
 */

$no_date = "<span class='text-danger'>" . $msgstr["datenull"] . "</span>";
?>
<?php if (empty($reservations)) { ?>
	<p class="text-muted mb-0"><?php echo $msgstr["account_no_reserves"] ?? "No reservations."; ?></p>
<?php } else { ?>
	<div class="table-responsive">
		<table class="table table-striped align-middle">
			<tr>
				<th><?php echo $msgstr["publication"]; ?></th>
				<th><?php echo $msgstr["reserve_status"] ?? "Situation"; ?></th>
				<th><?php echo $msgstr["reserveddate"]; ?></th>
				<th></th>
			</tr>
			<?php foreach ($reservations as $reserve) { ?>
				<tr>
					<td><?php echo htmlspecialchars((string) $reserve['title']); ?></td>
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
					<td><?php echo isset($reserve['date']) ? substr($reserve['date'], 0, 10) : $no_date ?></td>
					<td>
						<button type="button" class="btn btn-outline-danger btn-sm" onclick="CancelReservation('<?php echo (int) $reserve['id'] ?>')">
							<?php echo $msgstr["cancel"]; ?>
						</button>
					</td>
				</tr>
			<?php } ?>
		</table>
	</div>
<?php } ?>
