<?php

/**
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/base_home/slides.php
 *  Purpose:  Featured slides section of a home page (site or database): a
 *            large image with heading, text and link, changed by the arrows,
 *            the dots or every few seconds. The timer stops while the mouse
 *            or the keyboard is on the slides, and when the visitor asks
 *            the system for less motion.
 *
 *  Variables: $section ['id', 'rows' => [['image', 'heading', 'text',
 *             'link']], 'interval' (seconds, 0 = no timer), 'height'],
 *             $base, $charset
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-04 rogercgui Created (replaces slide_integrada.php)
 * -------------------------------------------------------------------------
 */

$enc = $charset;
$h = function ($text) use ($enc) {
	return htmlspecialchars((string) $text, ENT_QUOTES, $enc);
};
$slides = $section['rows'];
$total = count($slides);
$label_prev = $msgstr['front_previous'] ?? 'Previous';
$label_next = $msgstr['front_next'] ?? 'Next';

if (empty($GLOBALS['opac_home_slides_css'])) {
	$GLOBALS['opac_home_slides_css'] = true; ?>
	<style>
		.home-slides { position: relative; overflow: hidden; border-radius: .5rem; background: #1f2937; height: var(--slides-h, 380px); }
		.home-slide { position: absolute; inset: 0; margin: 0; opacity: 0; visibility: hidden; transition: opacity .6s ease, visibility .6s; }
		.home-slide.is-active { opacity: 1; visibility: visible; }
		.home-slide img { width: 100%; height: 100%; object-fit: cover; display: block; }
		.home-slide > a, .home-slide > div { display: block; height: 100%; color: inherit; text-decoration: none; }
		.home-slide figcaption { position: absolute; left: 0; right: 0; bottom: 0; padding: 2.5rem 4rem 2.25rem; color: #fff; background: linear-gradient(transparent, rgba(0, 0, 0, .75)); }
		.home-slide figcaption h3 { margin: 0 0 .25rem; font-size: 1.6rem; color: #fff; }
		.home-slide figcaption p { margin: 0; max-width: 60ch; }
		.home-slides-nav { position: absolute; top: 50%; transform: translateY(-50%); z-index: 2; width: 2.75rem; height: 2.75rem; border: 0; border-radius: 50%; background: rgba(255, 255, 255, .85); color: #111; }
		.home-slides-nav:hover, .home-slides-nav:focus-visible { background: #fff; }
		.home-slides-prev { left: .75rem; }
		.home-slides-next { right: .75rem; }
		.home-slides-dots { position: absolute; bottom: .6rem; left: 0; right: 0; z-index: 2; display: flex; justify-content: center; gap: .4rem; }
		.home-slides-dots button { width: .7rem; height: .7rem; padding: 0; border: 2px solid #fff; border-radius: 50%; background: transparent; }
		.home-slides-dots button[aria-current="true"] { background: #fff; }
		@media (max-width: 576px) {
			.home-slide figcaption { padding: 1.5rem 1rem 2rem; }
			.home-slide figcaption h3 { font-size: 1.2rem; }
			.home-slides-nav { display: none; }
		}
		@media (prefers-reduced-motion: reduce) {
			.home-slide { transition: none; }
		}
	</style>
<?php } ?>

<div class="home-slides" id="<?php echo $h($section['id']); ?>-slides" role="region" aria-roledescription="carousel" aria-label="<?php echo $h($section['title'] !== '' ? $section['title'] : ($msgstr['bh_type_slides'] ?? 'Featured')); ?>" data-interval="<?php echo (int) $section['interval']; ?>" style="--slides-h: <?php echo (int) $section['height']; ?>px">
	<?php foreach ($slides as $i => $slide) {
		$tag = $slide['link'] !== '' ? 'a' : 'div'; ?>
		<figure class="home-slide<?php if ($i === 0) echo ' is-active'; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo ($i + 1) . ' / ' . $total; ?>" <?php if ($i !== 0) echo 'aria-hidden="true"'; ?>>
			<<?php echo $tag; ?><?php if ($tag === 'a') echo ' href="' . $h($slide['link']) . '"' . ($i !== 0 ? ' tabindex="-1"' : ''); ?>>
				<img src="<?php echo $h($slide['image']); ?>" alt="<?php echo $h($slide['heading']); ?>" <?php if ($i > 0) echo 'loading="lazy"'; ?>>
				<?php if ($slide['heading'] !== '' || $slide['text'] !== '') { ?>
					<figcaption>
						<?php if ($slide['heading'] !== '') { ?><h3><?php echo $h($slide['heading']); ?></h3><?php } ?>
						<?php if ($slide['text'] !== '') { ?><p><?php echo nl2br($h($slide['text'])); ?></p><?php } ?>
					</figcaption>
				<?php } ?>
			</<?php echo $tag; ?>>
		</figure>
	<?php } ?>

	<?php if ($total > 1) { ?>
		<button type="button" class="home-slides-nav home-slides-prev" aria-label="<?php echo $h($label_prev); ?>"><i class="fas fa-chevron-left" aria-hidden="true"></i></button>
		<button type="button" class="home-slides-nav home-slides-next" aria-label="<?php echo $h($label_next); ?>"><i class="fas fa-chevron-right" aria-hidden="true"></i></button>
		<div class="home-slides-dots">
			<?php for ($i = 0; $i < $total; $i++) { ?>
				<button type="button" aria-label="<?php echo ($i + 1) . ' / ' . $total; ?>" <?php if ($i === 0) echo 'aria-current="true"'; ?>></button>
			<?php } ?>
		</div>
	<?php } ?>
</div>

<?php if ($total > 1) { ?>
	<script>
		(function() {
			var box = document.getElementById(<?php echo json_encode($section['id'] . '-slides'); ?>);
			if (!box) return;
			var slides = box.querySelectorAll('.home-slide');
			var dots = box.querySelectorAll('.home-slides-dots button');
			var current = 0, timer = null;
			var seconds = parseInt(box.getAttribute('data-interval'), 10) || 0;
			var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

			function show(n) {
				current = (n + slides.length) % slides.length;
				slides.forEach(function(slide, i) {
					var on = (i === current);
					slide.classList.toggle('is-active', on);
					if (on) slide.removeAttribute('aria-hidden'); else slide.setAttribute('aria-hidden', 'true');
					var link = slide.querySelector('a');
					if (link) { if (on) link.removeAttribute('tabindex'); else link.setAttribute('tabindex', '-1'); }
				});
				dots.forEach(function(dot, i) {
					if (i === current) dot.setAttribute('aria-current', 'true'); else dot.removeAttribute('aria-current');
				});
			}
			function start() {
				stop();
				if (seconds > 0 && !still) timer = setInterval(function() { show(current + 1); }, seconds * 1000);
			}
			function stop() {
				if (timer) clearInterval(timer);
				timer = null;
			}

			box.querySelector('.home-slides-prev').addEventListener('click', function() { show(current - 1); start(); });
			box.querySelector('.home-slides-next').addEventListener('click', function() { show(current + 1); start(); });
			dots.forEach(function(dot, i) { dot.addEventListener('click', function() { show(i); start(); }); });
			box.addEventListener('mouseenter', stop);
			box.addEventListener('mouseleave', start);
			box.addEventListener('focusin', stop);
			box.addEventListener('focusout', start);
			box.addEventListener('keydown', function(e) {
				if (e.key === 'ArrowLeft') { show(current - 1); }
				if (e.key === 'ArrowRight') { show(current + 1); }
			});
			// Swipe on touch screens (the arrows are hidden on small screens)
			var touchX = null;
			box.addEventListener('touchstart', function(e) { touchX = e.touches[0].clientX; stop(); }, { passive: true });
			box.addEventListener('touchend', function(e) {
				if (touchX === null) return;
				var dx = e.changedTouches[0].clientX - touchX;
				touchX = null;
				if (Math.abs(dx) > 40) show(current + (dx < 0 ? 1 : -1));
				start();
			});
			start();
		})();
	</script>
<?php } ?>
