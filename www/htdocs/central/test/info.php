<?php
/*
 * Script:      test/info.php
 * Description: PHP configuration of the server, to check the installation when
 *              there is no direct access to the server.
 *
 * CHANGE LOG:
 * 2026-12-22 rogercgui Only for the administrator or with the emergency login
 */
include("../config.php");
include("inc_test_access.php");
phpinfo();
