<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/account/loans.php
 *  Purpose:  User area: current loans, with the renewal button of each item
 *            (ExecutarRenovacao() of script_b.js reads the hidden fields).
 *
 *  Variables:
 *    $loans      copy_id, record_id, start, end ("Y-m-d H:i:s" or null), end_raw,
 *                title, object_category
 *    $renewals   number of renewals, or null
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from myabcd/inc/loans.php (OPAC themes, part 6b)
 *  2026-12-21 rogercgui Title first, empty message, unused form and Library
 *                       column removed (the loans databases have no library).
 *  2026-12-21 rogercgui Renewal button only with WEBRENOVATION=Y and for loans of
 *                       the trans database (not for items of loan plugins).
 * -------------------------------------------------------------------------
 */

$no_date = "<span class='text-danger'>" . $msgstr["datenull"] . "</span>";
$can_renew = strtoupper(trim((string) ($GLOBALS['opac_gdef']['WEBRENOVATION'] ?? ''))) === 'Y';
?>
<?php if (empty($loans)) { ?>
	<p class="text-muted mb-0"><?php echo $msgstr["account_no_loans"] ?? "No loans."; ?></p>
<?php } else { ?>
	<div class="table-responsive">
		<table class="table table-striped align-middle">
			<tr>
				<th><?php echo $msgstr["inventory"]; ?></th>
				<th><?php echo $msgstr["publication"]; ?></th>
				<th><?php echo $msgstr["from"]; ?></th>
				<th><?php echo $msgstr["to"]; ?></th>
				<th></th>
			</tr>
			<?php foreach ($loans as $loan) {
				$id = htmlspecialchars((string) $loan['copy_id']); ?>
				<tr>
					<td><span class="badge text-bg-primary"><?php echo $id; ?></span></td>
					<td>
						<?php echo $loan['title']; ?>
						<?php if ($loan['object_category'] != "") { ?>
							<br><small class="text-muted"><?php echo htmlspecialchars((string) $loan['object_category']); ?></small>
						<?php } ?>
					</td>
					<td><?php echo $loan['start'] ?? $no_date; ?></td>
					<td><strong><?php echo $loan['end'] ?? $no_date; ?></strong></td>
					<td>
						<?php if ($can_renew && ctype_digit((string) $loan['record_id'])) { ?>
						<input type="hidden" id="loanidh<?php echo $id; ?>" value="<?php echo htmlspecialchars((string) $loan['record_id']); ?>">
						<input type="hidden" id="copytypeh<?php echo $id; ?>" value="<?php echo htmlspecialchars((string) $loan['object_category']); ?>">
						<button type="button" class="btn btn-primary btn-sm" onclick="ExecutarRenovacao('<?php echo $id; ?>')">
							<?php echo $msgstr["makerenewal"]; ?>
						</button>
						<?php } ?>
					</td>
				</tr>
			<?php } ?>
		</table>
	</div>
<?php } ?>
