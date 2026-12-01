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
 * -------------------------------------------------------------------------
 */

$no_date = "<font color='red'>" . $msgstr["datenull"] . "</font>";
?>
<?php if (!empty($fines)) { ?>
	<h3 id="fines">
		<?php echo $msgstr["fines"]; ?>
		<span class="badge bg-warning">
			<?php echo count($fines); ?>
		</span>
	</h3>


	<input type="hidden" id="finest" name="finest" value="<?php echo count($fines); ?>" />

	<div class="card mb-5 table-responsive">
		<table class="table table-striped ">
			<tr>
				<th><?php echo $msgstr["from"]; ?></th>
				<th><?php echo $msgstr["amount"]; ?></th>
				<th><?php echo $msgstr["type"]; ?></th>
				<th><?php echo $msgstr["observations"]; ?></th>

			</tr>
			<?php foreach ($fines as $fine) { ?>
				<tr>
					<td><?php echo $fine['date'] ?? $no_date ?></td>
					<td><?php echo $fine['amount'] ?></td>
					<td><?php echo $fine['type'] ?></td>
					<td><?php echo $fine['obs'] ?></td>

				</tr>
			<?php } ?>
		</table>
	</div>

<?php } ?>
