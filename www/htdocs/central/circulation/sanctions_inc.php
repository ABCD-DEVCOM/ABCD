<?php

/**
 * @program:   ABCD - ABCD-Central - https://abcd-community.org/
 * @file:      sanctions_inc.php
 * @desc:      Calculate suspenctions and fines
 * @author:    Guilda Ascencio
 * @contributor: Roger Craveiro Guilherme
 * @since:     20091203
 * @version:   2.2
 * 
 * CHANGE LOG:
 * 2023-04-14 rogercgui Field 50 of the suspml database now stores the information available in field 85 of the Trans database and no longer from the Lending Policies as in previous versions.
 * 2025-08-23 rogercgui Fix TypeError and Undefined array key errors.
 * 2026-12-21 rogercgui Automatic sanctions follow the policy again: fine = overdue days x Fine column (or the default fine of the Currency page when the column is empty), suspension = overdue days x Days susp column, both when both are set. Records are written with status 0 (they were never indexed as active), one record per sanction. APPLY_SANCTION and FINE_VAL keys are no longer needed. Suspensions are added to the end of the current one when AC_SUSP=Y, up to 365 days.
 */

include("functions.php");
require_once("fecha_de_devolucion.php");


/**
 * Latest end date (v60, YYYYMMDD) of the suspensions in force of a user,
 * or today when there is none.
 */
function AcumularSuspensiones($cod_usuario = "")
{
	global $Wxis, $xWxis, $wxisUrl, $db_path, $locales, $arrHttp, $msgstr;
	if ($cod_usuario == "") $cod_usuario = $arrHttp["usuario"] ?? "";
	$hoy = date("Ymd");
	if ($cod_usuario == "") return $hoy;
	$formato_obj = "v60/";
	$Expresion = "TR_S_" . $cod_usuario . " and ST_0";
	$query = "&Expresion=" . urlencode($Expresion) . "&base=suspml&cipar=" . abcd_par_path("suspml") . "&Pft=" . urlencode($formato_obj);
	$IsisScript = $xWxis . "buscar_ingreso.xis";
	include("../common/wxis_llamar.php");
	$desde = $hoy;
	foreach ($contenido as $linea) {
		$f = substr(trim($linea), 0, 8);
		if (ctype_digit($f) and strlen($f) == 8 and $f > $desde) $desde = $f;
	}
	return $desde;
}

/**
 * Creates one suspml record. $campos = [tag => value].
 */
function SancionGrabar($campos)
{
	global $Wxis, $xWxis, $wxisUrl, $db_path;
	$ValorCapturado = "";
	foreach ($campos as $tag => $valor) {
		if ((string) $valor === "") continue;
		$ValorCapturado .= "<" . $tag . " 0>" . $valor . "</" . $tag . ">";
	}
	$ValorCapturado .= "<120 0>" . ($_SESSION["login"] ?? "") . "^d" . date("Ymd H:i:s") . "</120>";
	$IsisScript = $xWxis . "actualizar_registro.xis";
	$query = "&base=suspml&cipar=" . abcd_par_path("suspml") . "&lang=" . ($_SESSION['lang'] ?? "en") . "&login=" . urlencode($_SESSION["login"] ?? "") . "&Mfn=New&Opcion=crear&ValorCapturado=" . urlencode($ValorCapturado);
	include("../common/wxis_llamar.php");
}

/**
 * Number of a policy column; "" when the column is empty.
 */
function SancionValor($p, $ix)
{
	if (!isset($p[$ix])) return "";
	$v = str_replace(",", ".", trim($p[$ix]));
	return is_numeric($v) ? (float) $v : "";
}


function Sanciones($fecha_d, $atraso, $cod_usuario, $inventario, $ppres, $ncontrol, $bd, $tipo_usuario, $tipo_objeto, $politica_str, $referencia, $Mfn_reserva = "", $reservado = "")
{
	global $Wxis, $xWxis, $wxisUrl, $db_path, $locales, $arrHttp, $msgstr, $AC_SUSP;

	$p = explode('|', $ppres);
	$atraso = abs((int) $atraso);
	if ($atraso == 0) return;

	// Policy columns: 7 fine, 8 fine (reserved), 9 days susp, 10 days susp (reserved)
	$u_multa = SancionValor($p, 7);
	$u_suspension = SancionValor($p, 9);
	if ($Mfn_reserva != "" or $reservado != "") {
		$u_multa_r = SancionValor($p, 8);
		$u_suspension_r = SancionValor($p, 10);
		if ($u_multa_r !== "" and $u_multa_r > 0) $u_multa = $u_multa_r;
		if ($u_suspension_r !== "" and $u_suspension_r > 0) $u_suspension = $u_suspension_r;
	}
	// Empty Fine column: default fine per day of the Currency page (locales.tab "fine")
	if ($u_multa === "") {
		$default = str_replace(",", ".", trim((string) ($locales["fine"] ?? "")));
		$u_multa = is_numeric($default) ? (float) $default : 0;
	}

	$total_fine = 0;
	if ($u_multa > 0) {
		$decimals = (int) ($locales["decimals"] ?? 2);
		$total_fine = round($atraso * $u_multa, max(0, $decimals));
	}
	$total_susp = 0;
	if ($u_suspension !== "" and $u_suspension > 0) {
		$total_susp = (int) ceil($atraso * $u_suspension);
		if ($total_susp > 365) $total_susp = 365;
	}

	$fecha_hoy = date("Ymd");
	$concepto = ($msgstr["overdue"] ?? "Overdue") . " (" . trim($inventario) . ")";
	$fecha_v = "";

	if ($total_fine > 0) {
		SancionGrabar(array(1 => "M", 10 => "0", 20 => $cod_usuario, 30 => $fecha_hoy, 40 => $concepto, 50 => $total_fine, 100 => $referencia));
	}
	if ($total_susp > 0) {
		$fecha_inicio = $fecha_hoy;
		if (($AC_SUSP ?? "Y") == "Y") $fecha_inicio = AcumularSuspensiones($cod_usuario);
		$fecha_v = substr(FechaDevolucion($total_susp, "D", $fecha_inicio), 0, 8);
		SancionGrabar(array(1 => "S", 10 => "0", 20 => $cod_usuario, 30 => $fecha_hoy, 40 => $concepto, 60 => $fecha_v, 100 => $referencia));
	}

	if (file_exists($db_path . "logtrans/data/logtrans.mst")) {
		require_once("../circulation/grabar_log.php");
		$datos_trans["CODIGO_USUARIO"] = $cod_usuario;
		$datos_trans["BD"] = $bd;
		$datos_trans["NUM_CONTROL"] = $ncontrol;
		$datos_trans["NUM_INVENTARIO"] = trim($inventario);
		$datos_trans["TIPO_OBJETO"] = $tipo_objeto;
		$datos_trans["FECHA_PROGRAMADA"] = $fecha_d;
		$datos_trans["DIAS_ATRASO"] = $atraso;
		$datos_trans["MULTA"] = $total_fine;
		$datos_trans["DIAS_SUSPENSION"] = $total_susp;
		GrabarLog("S", $datos_trans, $Wxis, $xWxis, $wxisUrl, $db_path, "RETORNAR");
	}

	if ($total_fine > 0 or $total_susp > 0) {
		// HOOK (event): a fine and/or suspension was recorded in suspml
		if (function_exists('abcd_do_action')) {
			abcd_do_action('circulation_sanction_applied', [
				'user_code'       => $cod_usuario,
				'user_type'       => $tipo_usuario,
				'inventory'       => trim($inventario),
				'control_number'  => $ncontrol,
				'database'        => $bd,
				'object_type'     => $tipo_objeto,
				'due_date'        => $fecha_d,
				'overdue_days'    => $atraso,
				'fine'            => $total_fine,
				'suspension_days' => $total_susp,
				'operator'        => $_SESSION["login"] ?? '',
			]);
		}
	}
}
