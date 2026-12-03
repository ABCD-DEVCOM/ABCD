<?php

/**
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/base_home/records.php
 *  Purpose:  Records section of the home page of a database: the cards of
 *            the results list (theme and format of the database) in a grid
 *            or in a carousel that scrolls sideways.
 *
 *  Variables: $section ['id', 'display' => 'grid'|'carousel', 'cards' =>
 *             [['base', 'mfn', 'lines']]], $base, $charset
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-03 rogercgui Created (OPAC themes, part 9)
 * -------------------------------------------------------------------------
 */

$track_id = $section['id'] . '-track';

if ($section['display'] === 'carousel') { ?>
	<div class="base-home-carousel">
		<button type="button" class="btn btn-light shadow-sm base-home-nav base-home-prev" aria-controls="<?php echo $track_id; ?>" aria-label="<?php echo htmlspecialchars($msgstr['front_previous'] ?? 'Previous'); ?>" onclick="document.getElementById('<?php echo $track_id; ?>').scrollBy({left: -340, behavior: 'smooth'})">
			<i class="fas fa-chevron-left" aria-hidden="true"></i>
		</button>
		<div class="base-home-track results-container" id="<?php echo $track_id; ?>">
			<?php
			foreach ($section['cards'] as $card) {
				render_record_template($card['base'], 'partials/results/card.php', ['base' => $card['base'], 'mfn' => $card['mfn'], 'lines' => $card['lines']]);
			}
			?>
		</div>
		<button type="button" class="btn btn-light shadow-sm base-home-nav base-home-next" aria-controls="<?php echo $track_id; ?>" aria-label="<?php echo htmlspecialchars($msgstr['front_next'] ?? 'Next'); ?>" onclick="document.getElementById('<?php echo $track_id; ?>').scrollBy({left: 340, behavior: 'smooth'})">
			<i class="fas fa-chevron-right" aria-hidden="true"></i>
		</button>
	</div>
<?php } else { ?>
	<div class="results-container" id="<?php echo $track_id; ?>">
		<?php
		foreach ($section['cards'] as $card) {
			render_record_template($card['base'], 'partials/results/card.php', ['base' => $card['base'], 'mfn' => $card['mfn'], 'lines' => $card['lines']]);
		}
		?>
	</div>
<?php }
