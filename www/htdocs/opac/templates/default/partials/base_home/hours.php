<?php

/**
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/base_home/hours.php
 *  Purpose:  Opening hours section of the home page of a database.
 *
 *  Variables: $section ['rows' => [[days, hours]], 'note'], $base, $charset
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-03 rogercgui Created (OPAC themes, part 9)
 * -------------------------------------------------------------------------
 */

$enc = $charset;
?>
<div class="card rounded-0 bg-white">
	<div class="card-body p-4">
		<?php if (!empty($section['rows'])) { ?>
			<table class="base-home-hours mb-2">
				<?php foreach ($section['rows'] as $row) { ?>
					<tr>
						<th scope="row"><i class="far fa-clock me-2 text-secondary" aria-hidden="true"></i><?php echo htmlspecialchars($row[0], ENT_QUOTES, $enc); ?></th>
						<td><?php echo htmlspecialchars($row[1], ENT_QUOTES, $enc); ?></td>
					</tr>
				<?php } ?>
			</table>
		<?php } ?>
		<?php if ($section['note'] !== '') { ?>
			<p class="mb-0 text-secondary"><?php echo nl2br(htmlspecialchars($section['note'], ENT_QUOTES, $enc)); ?></p>
		<?php } ?>
	</div>
</div>
