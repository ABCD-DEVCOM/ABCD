<?php
/*
* @file        conf_databases.php
* @author      Roger Craveiro Guilherme
* @date        2023-03-28
* @description Databases shown by the OPAC in the current language
*              (opac_conf/<lang>/bases.dat), with their name, description
*              (<base>/opac/<lang>/<base>.def) and alphabets (<base>.lang).
*              The first time a database is enabled, its first OPAC files are
*              created (_formatos.dat, _libre.tab, formats in the .par).
*
* CHANGE LOG:
* 2023-03-05 rogercgui Adds the variable $actparfolder;
* 2023-09-14 Fixes bugs related to file overwriting, incorrect format, and .lang file logic.
* 2025-09-01 rogercgui Added functionality to update .par files when configuring a database for the first time.
* 2026-12-03 rogercgui The description is saved every time (it was saved only
* 2026-12-04 rogercgui Messages with opac_cfg_message(); help on the documentation site
*                      when <base>.def did not exist yet); alphabets sent as
*                      langdb[<base>][] (names with "_" were lost).
* 2026-12-27 rogercgui Only the databases of the profile can be changed; the others stay as they are
*/


include("conf_opac_top.php");
$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/databases/databases";
include "../../common/inc_div-helper.php";

//foreach ($_REQUEST as $var=>$value) echo "$var=>$value<br>";  die;
?>

<script>
    var idPage = "db_configuration";
</script>

<div class="middle form row m-0">
    <div class="formContent col-2 m-2 p-0">
        <?php include("conf_opac_menu.php"); ?>
    </div>
    <div class="formContent col-9 m-2">
        <h3><?php echo $msgstr["databases"] ?></h3>
        <p><?php echo $msgstr["cfg_db_enable_tip"] ?></p>
        <?php
        // Function to verify that a value is present in bases.dat of the OPAC
        function isInDbopac($valor, $dbopacData)
        {
            foreach ($dbopacData as $dbopacLinha) {
                list($dbopacValor) = explode('|', $dbopacLinha);
                if ($valor === $dbopacValor) {
                    return true;
                }
            }
            return false;
        }

        // Read the base content.dat (master) and bases.dat (OPAC)
        $file_conf_opac = $db_path . 'opac_conf/' . $lang . '/bases.dat';
        $masterData = file($db_path . 'bases.dat', FILE_IGNORE_NEW_LINES);
        $dbopacData = file_exists($file_conf_opac) ? file($file_conf_opac, FILE_IGNORE_NEW_LINES) : [];

        // Process the sending of the form
        if (isset($_POST['submit'])) {
            // Initialize an array to store updated bases.dat OPAC data
            $updatedDbopacData = array();
            $uniqueLangValues = array();

            foreach ($masterData as $linha) {
                if (trim($linha) == '') continue;
                list($valor, $HumanNameDb) = array_pad(explode('|', $linha), 2, '');
                $dbName = str_replace(array('.def', '.par'), '', $valor);
                if (!opac_cfg_valid_name($dbName)) continue;
                // A database that is not in the profile of the operator stays as it is
                if (!abcd_can_use_base($dbName)) {
                    foreach ($dbopacData as $dbopacLinha) {
                        if (explode('|', $dbopacLinha)[0] === $dbName) $updatedDbopacData[] = $dbopacLinha;
                    }
                    continue;
                }
                $checkboxName = 'checkbox_' . $dbName;
                $textInputName = 'text_' . $dbName;
                $textInputDescName = 'text_desc_' . $dbName;

                // Check if checkbox was marked
                if (isset($_POST[$checkboxName])) {
                    $textInputValue = trim(str_replace(["\r", "\n", "|"], " ", (string) ($_POST[$textInputName] ?? '')));
                    $updatedDbopacData[] = "$dbName|$textInputValue";

                    // Create the Opac/$ Lang Directory if it doesn't exist
                    $opacDir = $db_path . $dbName . '/opac/' . $lang . '/';
                    if (!is_dir($opacDir)) {
                        mkdir($opacDir, 0777, true);
                    }

                    // Description of the database (saved every time)
                    $defFile = $opacDir . $dbName . '.def';
                    $first_time = !file_exists($defFile);
                    file_put_contents($defFile, trim((string) ($_POST[$textInputDescName] ?? '')));

                    // Alphabets of the database
                    $alphabets = [];
                    foreach ((array) ($_POST['langdb'][$dbName] ?? []) as $alpha_name) {
                        if (opac_cfg_valid_name($alpha_name)) $alphabets[] = $alpha_name;
                    }
                    file_put_contents($opacDir . $dbName . '.lang', implode(PHP_EOL, array_unique($alphabets)));

                    // First OPAC files of the database
                    if ($first_time) {


                        // Create the base_de_dados_formatos.dat file
                        $formato_file_opac = $opacDir . $dbName . "_formatos.dat";
                        if (!file_exists($formato_file_opac)) {
                            $formato_file_original = $db_path . $dbName . "/pfts/$lang/formatos.dat";
                            $fp_opac_formatos = fopen($formato_file_opac, "w");
                            if (file_exists($formato_file_original)) {
                                $fp_formatos = file($formato_file_original);
                                $first_line = true; // Flag to ensure that the first format is y
                                foreach ($fp_formatos as $linha_formato) {
                                    $l = explode('|', trim($linha_formato));
                                    $output_line = trim($l[0]) . "|" . trim($l[1]);

                                    if ($first_line) {
                                        $output_line .= "|Y";
                                        $first_line = false;
                                    } else {
                                        $output_line .= "|N";
                                    }
                                    fwrite($fp_opac_formatos, $output_line . "\n");
                                }
                            } else {
                                fwrite($fp_opac_formatos, "default|Default|Y\n");
                            }
                            fclose($fp_opac_formatos);
                        }

                        // creates the dbn_libre.tab file
                        $libre_file = $opacDir . $dbName . "_libre.tab";
                        if (!file_exists($libre_file)) {
                            $fp_libre = fopen($libre_file, "w");
                            fwrite($fp_libre, "Free search|TW_");
                            fclose($fp_libre);
                        }

                        // =================================================================================
                        // Start of functionality added (in the correct location)
                        // Updates .Par only when the base is first configured
                        // =================================================================================
                        $par_file = abcd_par_path($dbName);
                        if (file_exists($formato_file_opac)) {
                            $formatos = file($formato_file_opac, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

                            $par_content = array();
                            if (file_exists($par_file)) {
                                $par_lines = file($par_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                                foreach ($par_lines as $line) {
                                    if (strpos($line, "=") !== false) {
                                        list($key, $value) = explode("=", $line, 2);
                                        $par_content[trim($key)] = trim($value);
                                    }
                                }
                            }

                            // Add the new PFT format inputs
                            foreach ($formatos as $formato_linha) {
                                $formato_parts = explode('|', $formato_linha);
                                $pft_name = trim($formato_parts[0]);
                                if (!empty($pft_name)) {
                                    $par_key = $pft_name . ".pft";
                                    $par_value = "%path_database%" . $dbName . "/pfts/%lang%/" . $pft_name . ".pft";
                                    $par_content[$par_key] = $par_value;
                                }
                            }

                            //$par_content["select_record.pft"] = "%path_database%opac_conf/%lang%/select_record.pft";

                            $new_par_file_content = "";
                            foreach ($par_content as $key => $value) {
                                $new_par_file_content .= $key . "=" . $value . "\n";
                            }

                            file_put_contents($par_file, $new_par_file_content);
                        }
                    }
                }
            }

            // Record the updated data in the Opac Bases.dat file
            file_put_contents($file_conf_opac, implode(PHP_EOL, $updatedDbopacData));

            echo opac_cfg_message("success", $msgstr["updated"], $file_conf_opac);

            // Recharge the data from dbopac.dat after updating
            $dbopacData = file_exists($file_conf_opac) ? file($file_conf_opac, FILE_IGNORE_NEW_LINES) : [];
        }

        $alpha = get_available_alphabets($db_path, $charset);

        // Display the form
        ?>

        <form method="POST">
            <input type="hidden" name="lang" value="<?php echo $lang; ?>">
            <?php foreach ($masterData as $linha) {
                $linha = trim($linha);
                if (empty($linha)) continue;
                list($valor, $HumanNameDb) = explode('|', $linha);
                $valor = str_replace(array('.def', '.par'), '', $valor);
                if (!abcd_can_use_base($valor)) continue;

                if ((substr($HumanNameDb, 0, 3) != "Acq") and (substr($HumanNameDb, 0, 4) != "Circ") and (substr($HumanNameDb, 0, 3) != "Sys")) {
                    $isChecked = isInDbopac($valor, $dbopacData);

                    echo '<h3><input class="m-1 p-2" type="checkbox" name="checkbox_' . $valor . '" value="' . $valor . '" ' . ($isChecked ? 'checked' : '') . '>';
                    echo '<label class="w-3 p-2" >' . $HumanNameDb . '</label></h3>';
            ?>
                    <div class="w-10" style="display: flex;">
                        <div class="w-4 p-3">

                            <?php
                            echo "<label title=" . $file_conf_opac . ">" . $msgstr["db_name"] . "</label>";
                            echo '<input class="w-10"  type="text" name="text_' . $valor . '" value="';

                            $opacHumanName = '';
                            foreach ($dbopacData as $dbopacLinha) {
                                list($dbopacValor, $dbopacHumanName) = explode('|', $dbopacLinha);
                                if ($valor === $dbopacValor) {
                                    $opacHumanName = $dbopacHumanName;
                                    break;
                                }
                            }

                            echo htmlspecialchars($opacHumanName) . '">';
                            ?>
                        </div>

                        <div class="w-4 p-3">
                            <?php
                            $defFile = $db_path . $valor . '/opac/' . $lang . '/' . $valor . '.def';
                            echo "<label title=" . $defFile . ">" . $msgstr["db_desc"] . "</label>";

                            $defContents = '';
                            if (file_exists($defFile)) {
                                $defContents = file_get_contents($defFile);
                            }

                            echo '<input class="w-10"  type="text" name="text_desc_' . $valor . '" value="' . htmlspecialchars($defContents) . '">';

                            $ix_lang = 0;
                            $langdb = array();
                            if (file_exists($db_path . $valor . '/opac/' . $lang . '/' . $valor . '.lang')) {
                                $fp_lang = file($db_path . $valor . '/opac/' . $lang . '/' . $valor . '.lang');
                                foreach ($fp_lang as $value_lang) {
                                    if (trim($value_lang) != "") {
                                        $fll = explode('|', $value_lang);
                                        foreach ($fll as $xfll) {
                                            $xfll = trim($xfll);
                                            $langdb[$xfll] = $xfll;
                                        }
                                    }
                                }
                            }
                            ?>
                        </div>
                    </div>

            <?php

                    echo "<label>" . $msgstr["avail_db_lang"] . " " . $valor . '</label><br>';
                    foreach ($alpha as $value) {
                        $ix_lang = $ix_lang + 1;
                        $ix_00 = strrpos($value, ".");
                        $value = substr($value, 0, $ix_00);
                        echo '<input class="m-2" type="checkbox" name="langdb[' . htmlspecialchars($valor) . '][]" value="' . htmlspecialchars($value) . '"';
                        if (isset($langdb[$value])) echo " checked";
                        echo ">" . $value;
                        if ($ix_lang > 3) {
                            $ix_lang = 0;
                        }
                    }

                    echo '<br><br><hr>';
                }
            }
            ?>
            <button class="bt bt-green" type="submit" name="submit" value="1"><i class="fas fa-save"></i> <?php echo $msgstr["save"]; ?></button>
        </form>
    </div>
</div>

<?php include("../../common/footer.php"); ?>