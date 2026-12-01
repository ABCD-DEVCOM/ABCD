<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/account/loans.php
 *  Purpose:  User area: current loans, with the renewal button of each item,
 *            and the hidden form sent by ExecutarRenovacao() (myabcd.js).
 *
 *  Variables:
 *    $loans      copy_id, record_id, start, end ("Y-m-d H:i:s" or null), end_raw,
 *                title, object_category, location
 *    $renewals   number of renewals, or null
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from myabcd/inc/loans.php (OPAC themes, part 6b)
 * -------------------------------------------------------------------------
 */

$no_date = "<font color='red'>" . $msgstr["datenull"] . "</font>";
?>
<?php if (!empty($loans)) { ?>
	<h3 id="loans">
		<?php echo $msgstr["actualloans"]; ?>
		<span class="badge bg-primary">
			<?php echo count($loans); ?>
		</span>
	</h3>


	<div class="card mb-5 table-responsive">
		<table class="table table-striped">
			<tr>
				<th><?php echo $msgstr["inventory"]; ?>
					<input type="hidden" id="cantrenewalst" name="cantrenewalst"
						value="<?php if (isset($renewals)) echo $renewals; ?>" />/<?php echo $msgstr["operation"]; ?>
				</th>
				<th><?php echo $msgstr["from"]; ?></th>
				<th><?php echo $msgstr["to"]; ?></th>
				<th><?php echo $msgstr["publication"]; ?></th>
				<th><?php echo $msgstr["library"]; ?></th>
			</tr>
			<?php foreach ($loans as $loan) { ?>
				<tr>
					<td>
						<p><span class="badge text-bg-primary"> <?php echo $loan['copy_id']; ?></span></p>
						<button type="button" class="btn btn-primary" id="renew" OnClick="ExecutarRenovacao('<?php echo $loan['copy_id'] ?>')">
							<?php echo $msgstr["makerenewal"]; ?>
						</button>
					</td>
					<input type="hidden" id="loanidh<?php echo $loan['copy_id']; ?>"
						name="loanidh<?php echo $loan['copy_id']; ?>"
						value="<?php echo $loan['record_id']; ?>" /></td>
					<td><?php echo $loan['start'] ?? $no_date; ?></td>
					<td><strong><?php echo $loan['end'] ?? $no_date; ?>
							<input type="hidden" id="endatet<?php echo $loan['copy_id']; ?>"
								name="endatet<?php echo $loan['copy_id']; ?>"
								value="<?php echo $loan['end_raw']; ?>" />
						</strong>
					</td>
					<td>
						<p><?php echo $loan['title']; ?></p>
						<a
							href="javascript: ajaxPublication('<?php echo "loan-" . $loan['record_id']; ?>','<?php echo $loan['record_id']; ?>','*');"><?php echo $loan['record_id'] . " / " . $loan['object_category']; ?>
						</a>
						<input type="hidden" id="copytypeh<?php echo $loan['copy_id']; ?>"
							name="copytypeh<?php echo $loan['copy_id']; ?>"
							value="<?php echo $loan['object_category']; ?>" />
					</td>
					<td>
						<?php echo $loan['location'] ?>
					</td>
				</tr>
			<?php } ?>
		</table>
	</div>

<?php } ?>

<form name="formrenovation" id="formrenovation" method="POST" action="../loanrenovation.php" target="CheckOK">
	<input type="hidden" id="copyId" name="copyId" />
	<input type="hidden" id="userId" name="userId" />
	<input type="hidden" id="db" name="db" />
	<input type="hidden" id="library" name="library" />
	<input type="hidden" id="usertype" name="usertype" />
	<input type="hidden" id="copytype" name="copytype" />
	<input type="hidden" id="loanid" name="loanid" />
	<input type="hidden" id="cantrenewals" name="cantrenewals" />
	<input type="hidden" id="suspensions" name="suspensions" />
	<input type="hidden" id="fines" name="fines" />
	<input type="hidden" id="endatev" name="endatev" />
</form>
