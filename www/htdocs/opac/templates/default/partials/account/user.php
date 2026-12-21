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
 *  2026-12-21 rogercgui "Change pic" link removed (it led nowhere); icon when there is no photo.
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
					<?php if (trim((string) $user['photo']) != "") { ?>
						<img width="150" src="../viewer/show_image.php?image=/images/<?php echo htmlspecialchars((string) $user['photo']); ?>&base=users" class="figure-img img-fluid rounded" alt="">
					<?php } else { ?>
						<i class="fas fa-user-circle fa-6x text-secondary"></i>
					<?php } ?>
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
