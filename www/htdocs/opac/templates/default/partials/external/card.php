<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/external/card.php
 *  Purpose:  One record of an external source in the preview of the
 *            "Other sources" block.
 *
 *  Variables: $record (neutral record: title, authors, publisher, year,
 *  type, isbn, issn, doi, subjects, language, link, 'page' = its page in
 *  the source or ''), $source (['id', 'name']).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-05 rogercgui Created (external sources, part 5)
 * -------------------------------------------------------------------------
 */

$h = function ($text) {
	return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
};
$title = $record['title'] !== '' ? $record['title'] : ($msgstr['front_ext_no_title'] ?? '[no title]');
$type = $record['type'] !== '' ? ($msgstr['front_ext_type_' . $record['type']] ?? '') : '';
$authors = array_slice($record['authors'], 0, 3);
$imprint = array_filter([$record['publisher'], $record['year']], 'strlen');
$numbers = [];
foreach (['isbn' => 'ISBN', 'issn' => 'ISSN', 'doi' => 'DOI'] as $key => $label) {
	if (!empty($record[$key])) $numbers[] = $label . ' ' . $record[$key][0];
}
$subjects = array_slice($record['subjects'], 0, 3);
?>
<li class="opac-external-card border-start border-3 ps-2 py-1 mb-2">
	<div>
		<?php if ($type !== '') { ?><span class="badge text-bg-light border me-1"><?php echo $h($type); ?></span><?php } ?>
		<?php if ($record['page'] !== '') { ?>
			<a class="fw-semibold" href="<?php echo $h($record['page']); ?>" target="_blank" rel="noopener noreferrer"><?php echo $h($title); ?></a>
		<?php } else { ?>
			<span class="fw-semibold"><?php echo $h($title); ?></span>
		<?php } ?>
	</div>
	<?php if ($authors) { ?><div class="small"><?php echo $h(implode('; ', $authors)); ?><?php if (count($record['authors']) > 3) echo ' …'; ?></div><?php } ?>
	<?php if ($imprint || $numbers) { ?>
		<div class="small text-muted"><?php echo $h(implode(', ', $imprint)); ?><?php if ($imprint && $numbers) echo ' &middot; '; ?><?php echo $h(implode(' · ', $numbers)); ?></div>
	<?php } ?>
	<?php if ($subjects) { ?><div class="small text-muted fst-italic"><?php echo $h(implode(' — ', $subjects)); ?></div><?php } ?>
</li>
