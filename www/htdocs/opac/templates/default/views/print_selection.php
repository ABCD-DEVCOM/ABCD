<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/views/print_selection.php
 *  Purpose:  Printable page of the selected records (components/sendtoprint.php),
 *            opened in a new window that calls the print dialog.
 *
 *  Variables:
 *    $charset      charset of the page
 *    $site_title   title of the OPAC
 *    $groups       records by database: base, title, content, has_format
 *    $url          address of the site
 *    $date         date and time of the printing
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from components/sendtoprint.php (OPAC themes, part 6c)
 * -------------------------------------------------------------------------
 */
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
	<meta charset="<?php echo $charset; ?>">
	<title><?php echo $site_title; ?></title>
	<style>
		/* Define margens da página impressa */
		@page {
			margin: 20mm;
		}

		body {
			font-family: Arial, sans-serif;
			margin: 0;
		}

		header {
			text-align: center;
			margin-bottom: 20px;
		}

		main {
			margin-bottom: 80px;
			/* espaço para o rodapé */
		}

		/* Rodapé fixo na impressão */
		footer {
			position: fixed;
			bottom: 0;
			left: 0;
			right: 0;
			font-size: 10pt;
			color: #555;
			text-align: center;
			border-top: 1px solid #aaa;
			padding: 5px 0;
		}

		/* Apenas na tela (útil se quiser ocultar algo na impressão) */
		@media screen {
			footer {
				position: static;
			}
		}
	</style>
</head>

<body>
	<header>
		<h2><?php echo $site_title; ?></h2>
	</header>
	<main>
		<?php foreach ($groups as $group) { ?>
			<h3><?php echo $group['title'] . " (" . $group['base'] . ")"; ?></h3><br><br>
			<?php
			if (!$group['has_format']) {
				echo "Formato não encontrado para a base " . $group['base'] . ".";
			}
			echo $group['content'];
			?>
		<?php } ?>
	</main>

	<footer>
		<div>
			<strong><?php echo $site_title; ?></strong> |
			URL: <?php echo $url; ?> |
			 <?php echo $date; ?>
		</div>
	</footer>
</body>

</html>

<script type="text/javascript">
	window.print();
</script>
