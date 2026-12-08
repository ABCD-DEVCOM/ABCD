<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/results/external_sources.php
 *  Purpose:  "Other sources" block of the results page: each external
 *            source with the number of records it has for the visitor's
 *            words and a link to see them in the source. The numbers are
 *            asked by the browser (external_count.php), one source at a
 *            time in parallel, after the page is shown. A source with
 *            records has a button that opens a preview of its first
 *            records (partials/external/list.php, asked with view=preview).
 *
 *  Variables (opac_external_block_data()): $term, $endpoint,
 *  $sources (list of ['id', 'name', 'country', 'link']).
 *
 *  A theme that overrides this partial keeps the data-ext-* attributes,
 *  or writes its own script.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-04 rogercgui Created (external sources, part 4)
 *  2026-12-05 rogercgui Preview of the first records of each source (part 5)
 * -------------------------------------------------------------------------
 */

$h = function ($text) {
	return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
};
$texts = [
	'records' => $msgstr['front_ext_records'] ?? '{n} records',
	'one'     => $msgstr['front_ext_record'] ?? '1 record',
	'none'    => $msgstr['front_ext_none'] ?? 'nothing found',
	'error'   => $msgstr['front_ext_error'] ?? 'did not answer',
	'loading' => $msgstr['front_ext_loading'] ?? 'loading…',
];
?>
<section class="opac-external card shadow-sm my-4" data-ext-endpoint="<?php echo $h($endpoint); ?>" data-ext-term="<?php echo $h($term); ?>" data-ext-lang="<?php echo $h($lang); ?>"
	data-ext-texts="<?php echo $h(json_encode($texts, JSON_UNESCAPED_UNICODE)); ?>" aria-labelledby="opac-external-title">
	<div class="card-body py-3">
		<h2 class="h6 mb-1" id="opac-external-title"><i class="fas fa-globe-americas"></i> <?php echo $msgstr['front_ext_title'] ?? 'Other sources'; ?></h2>
		<p class="text-muted small mb-2"><?php echo str_replace('{term}', '<strong>' . $h($term) . '</strong>', $msgstr['front_ext_intro'] ?? 'Records for {term} in other catalogues. The links open the catalogue of each source.'); ?></p>
		<ul class="list-unstyled mb-0 opac-external-list">
			<?php foreach ($sources as $source) { ?>
				<li class="d-flex flex-wrap align-items-baseline gap-2 py-1 border-top" data-ext-source="<?php echo $h($source['id']); ?>">
					<span class="opac-external-name"><?php echo $h($source['name']); ?><?php if ($source['country'] !== '') echo ' <small class="text-muted">(' . $h($source['country']) . ')</small>'; ?></span>
					<span class="opac-external-count ms-auto small" aria-live="polite"><span class="spinner-border spinner-border-sm text-secondary" role="status"><span class="visually-hidden">…</span></span></span>
					<button type="button" class="opac-external-toggle btn btn-link btn-sm p-0 small" aria-expanded="false" aria-controls="opac-external-<?php echo $h($source['id']); ?>" hidden>
						<i class="fas fa-chevron-down" aria-hidden="true"></i> <?php echo $msgstr['front_ext_preview'] ?? 'see records'; ?>
					</button>
					<?php if ($source['link'] !== '') { ?>
						<a class="opac-external-link small" href="<?php echo $h($source['link']); ?>" target="_blank" rel="noopener noreferrer"><?php echo $msgstr['front_ext_open'] ?? 'open the source'; ?> <i class="fas fa-external-link-alt" aria-hidden="true"></i></a>
					<?php } ?>
					<div class="opac-external-body w-100" id="opac-external-<?php echo $h($source['id']); ?>" hidden></div>
				</li>
			<?php } ?>
		</ul>
	</div>
</section>
<script>
	(function() {
		var box = document.currentScript && document.currentScript.previousElementSibling;
		if (!box || !box.hasAttribute('data-ext-endpoint') || !window.fetch) return;
		var endpoint = box.getAttribute('data-ext-endpoint');
		var term = box.getAttribute('data-ext-term');
		var texts = JSON.parse(box.getAttribute('data-ext-texts'));
		var number = function(n) {
			try { return n.toLocaleString(box.getAttribute('data-ext-lang') || undefined); } catch (e) { return String(n); }
		};
		// Button that opens the first records of a source (asked once, then kept)
		var preview = function(item, url) {
			var button = item.querySelector('.opac-external-toggle');
			var body = item.querySelector('.opac-external-body');
			if (!button || !body) return;
			button.hidden = false;
			var icon = button.querySelector('i');
			button.addEventListener('click', function() {
				var open = button.getAttribute('aria-expanded') !== 'true';
				button.setAttribute('aria-expanded', open ? 'true' : 'false');
				body.hidden = !open;
				if (icon) icon.className = open ? 'fas fa-chevron-up' : 'fas fa-chevron-down';
				if (!open || body.getAttribute('data-loaded')) return;
				body.setAttribute('data-loaded', '1');
				body.textContent = texts.loading;
				fetch(url + '&view=preview', {credentials: 'same-origin'})
					.then(function(r) { return r.json(); })
					.then(function(data) {
						if (!data.ok || typeof data.html !== 'string') throw new Error('source');
						body.innerHTML = data.html;
					})
					.catch(function() {
						body.textContent = texts.error;
						body.removeAttribute('data-loaded');
					});
			});
		};
		box.querySelectorAll('[data-ext-source]').forEach(function(item) {
			var out = item.querySelector('.opac-external-count');
			var url = endpoint + '&source=' + encodeURIComponent(item.getAttribute('data-ext-source')) + '&q=' + encodeURIComponent(term);
			fetch(url, {credentials: 'same-origin'})
				.then(function(r) { return r.json(); })
				.then(function(data) {
					if (!data.ok) throw new Error('source');
					var n = parseInt(data.total, 10) || 0;
					out.textContent = n === 0 ? texts.none : (n === 1 ? texts.one : texts.records.replace('{n}', number(n)));
					if (n === 0) item.classList.add('text-muted');
					var link = item.querySelector('.opac-external-link');
					if (link && data.link) link.href = data.link;
					if (n > 0) preview(item, url);
				})
				.catch(function() {
					out.textContent = texts.error;
					item.classList.add('text-muted');
				});
		});
	})();
</script>
