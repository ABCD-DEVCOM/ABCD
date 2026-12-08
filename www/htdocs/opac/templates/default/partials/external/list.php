<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/external/list.php
 *  Purpose:  Preview of the records of one external source, opened from
 *            the "Other sources" block of the results page (asked by the
 *            browser to external_count.php?view=preview).
 *
 *  Variables: $source (['id', 'name']), $term, $total, $link (page of the
 *  source with these records), $records (neutral records, see
 *  central/common/external/record.php, each with 'page').
 *
 *  These records are not mixed with the local results: no ranking, no
 *  facets, no selection. A theme may override this partial and
 *  partials/external/card.php.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-05 rogercgui Created (external sources, part 5)
 * -------------------------------------------------------------------------
 */

$h = function ($text) {
	return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
};
// Number in the format of the language (1,234 / 1.234 / 1 234)
$number = function ($n) use ($lang) {
	$separators = ['en' => ',', 'fr' => ' '];
	return number_format((int) $n, 0, '', $separators[$lang] ?? '.');
};
?>
<div class="opac-external-preview">
	<?php if (!$records) { ?>
		<p class="small text-muted mb-0"><?php echo $msgstr['front_ext_none'] ?? 'nothing found'; ?></p>
	<?php } else { ?>
		<ol class="list-unstyled mb-2">
			<?php foreach ($records as $record) {
				render_template('partials/external/card.php', ['record' => $record, 'source' => $source]);
			} ?>
		</ol>
		<?php if ($link !== '' && $total > count($records)) { ?>
			<p class="small mb-0">
				<a href="<?php echo $h($link); ?>" target="_blank" rel="noopener noreferrer"><?php echo str_replace(['{n}', '{source}'], [$h($number($total)), $h($source['name'])], $msgstr['front_ext_see_all'] ?? 'See the {n} records in {source}'); ?> <i class="fas fa-external-link-alt" aria-hidden="true"></i></a>
			</p>
		<?php } ?>
	<?php } ?>
</div>
