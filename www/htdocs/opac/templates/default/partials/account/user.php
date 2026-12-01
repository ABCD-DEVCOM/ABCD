<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/account/user.php
 *  Purpose:  User area: data of the user (photo, id, name, class and
 *            expiration date of the registration).
 *
 *  Variables:
 *    $user   id, name, user_class, expiration_date ("Y-m-d H:i:s" or null), photo
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from myabcd/inc/user.php (OPAC themes, part 6b)
 * -------------------------------------------------------------------------
 */
?>

<div class="sectionTitle">
	<h2><?php echo $msgstr["generaldata"]; ?></h2>
</div>
<div class="card mb-5 table-responsive">
	<table class="table table-striped">
		<tr>
			<td rowspan="4" width="150">
				<figure class="figure">
					<img width="150" src="../viewer/show_image.php?image=/images/<?php echo $user['photo']; ?>&base=users" class="figure-img img-fluid rounded" alt="...">
					<figcaption class="figure-caption"><a href="#">Change pic</a></figcaption>
				</figure>
			</td>
			<td rowspan="4">&nbsp;</td>
			<td><?php echo $msgstr["myuserid"]; ?></td>
			<td><?php echo $user['id'] ?></td>
		</tr>
		<tr>
			<td><?php echo $msgstr["name"]; ?></td>
			<td><?php echo $user['name'] ?></td>
		</tr>
		<tr>
			<td><?php echo $msgstr["userclass"]; ?></td>
			<td><?php echo $user['user_class'] ?></td>
		</tr>
		<tr>
			<td><?php echo $msgstr["datelimit"]; ?></td>
			<td><?php echo $user['expiration_date'] ?? "<font color='red'>" . $msgstr["datenull"] . "</font>"; ?></td>
		</tr>
	</table>
</div>
