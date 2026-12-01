<?php
//foreach ($arrHttp as $var => $value) echo "$var = $value<br>";

$userid = $_SESSION["user_id"] ?? ''; // Evita warning em includes
$converter_path = $cisis_path . "mx";

// Date as "Y-m-d H:i:s" (functions/account.php), or "no date" in red
function fechaAsString($fecha) {
    global $msgstr;
    $date = opac_account_date($fecha);
    return $date ?? "<font color='red'>" . $msgstr["datenull"] . "</font>";
}

function LeerRegistro() {

    $myllave = "";
    global $userid, $llamada, $valortag, $maxmfn, $arrHttp, $OS, $Bases, $xWxis, $Wxis, $Mfn, $db_path, $wxisUrl, $empwebservicequerylocation, $empwebserviceusersdb, $db, $EmpWeb, $MD5, $converter_path, $vectorAbrev;

    if (isset($userid)) {
        $checkuser = $userid;

        $mx = $converter_path . " " . $db_path . "users/data/users \"pft=if v20='" . $checkuser . "' then v20,'|',v30,'|',v10,'|',v10^a,'|',v10^b,'|',v18,'|',v620,fi\" now";
    } elseif (isset($arrHttp["login"])) {
        $checkuser = $arrHttp["login"];

        if ($MD5 == 0) {
            $checkpass = $arrHttp["password"];
        } else {
            $checkpass = md5($arrHttp["password"]);
        }

        //Search the users database
        $mx = $converter_path . " " . $db_path . "users/data/users \"pft=if v20='" . $checkuser . "' then if v610='" . $checkpass . "' then v20,'|',v30,'|',v10,'|',v10^a,'|',v10^b,'|',v18,'|',v620 fi,fi\" now";
    } 
    //	echo "mxcommand=$mx<BR>";
    //mxcommand=/ABCD2/www/cgi-bin_Windows/ansi/mx /ABCD2/www/bases-examples_Windows/users/data/users "pft=if v600='rosa' then if v610='rosa' then v20,'|',v30,'|',v10,'|',v10^a,'|',v10^b,'|',v18,'|',v620 fi,fi" now
    //die;

    $outmx = array();
    exec($mx, $outmx, $banderamx);
    $textoutmx = "";

    for ($i = 0; $i < count($outmx); $i++) {
        $textoutmx .= substr($outmx[$i], 0);
    }
    $currentdatem = date("Ymd");

    if (mb_detect_encoding($textoutmx, 'UTF-8', true) === false) {
        $textoutmx = mb_convert_encoding($textoutmx, "UTF-8", "ISO-8859-1");
    }


    if ($textoutmx != "") {
        $splittxt = explode("|", $textoutmx);


        //	$myuser = var_dump($checkuser);
        $db = "users";
        $valortag[40] = $splittxt[2] . "\n";
        $vectorAbrev['id'] = $splittxt[0];
        $vectorAbrev['name'] = $splittxt[1];
        $vectorAbrev['userClass'] = $splittxt[4] . "(" . $splittxt[3] . ")";
        $vectorAbrev['expirationDate'] = $splittxt[5];
        $vectorAbrev['photo'] = $splittxt[6];


        //Checks the expiration date of the user's registration
        if ($currentdatem < $vectorAbrev['expirationDate']) {
            $myllave = $splittxt[0] . "|";
            $myllave .= "1|";
            $myllave .= $splittxt[1] . "|";


        }
    } 

    //echo "myllave=$myllave<BR>";
    //return $end_key;
} // END LeerRegistro()


function getUserStatus() {
    global $empwebservicequerylocation, $empwebserviceusersdb, $userid, $EmpWeb, $converter_path, $db_path, $vectorAbrev, $lang;

//Search the trans database
    $mxl = $converter_path . " " . $db_path . "trans/data/trans \"pft=if v20='" . $userid . "' then if v1='P' then v10,'|',v30,' ',v35,'|',v40,' ',v45,'|',mfn,'|',v80,'|',v100^a,' 'v100^b,'<br>'v100^d,'|',if p(v200) then (v200,'+-+'), fi,'|+~+', fi fi\" now";
    //echo "<h1>".$mxl."</h1>";
    exec($mxl, $outmxl, $banderamxl);
    $textoutmx = "";
    for ($i = 0; $i < count($outmxl); $i++) {
        $textoutmx .= substr($outmxl[$i], 0);
    }

    if (mb_detect_encoding($textoutmx, 'UTF-8', true) === false) {
        $textoutmx = mb_convert_encoding($textoutmx, "UTF-8", "ISO-8859-1");
    }

    $splittxt = explode("+~+", $textoutmx);
    $loanslist = array();
    for ($i = 0; $i < (count($splittxt) - 1); $i++) {
        $values = explode("|", $splittxt[$i]);
//Get the document type
        $objtype = "";
        $fp = file($db_path . "circulation/def/" . $lang . "/items.tab");
        foreach ($fp as $value) {
            $value = trim($value);
            $val = explode('|', $value);
            if (trim($val[0]) == trim($values[4])) {
                $objtype = $val[1];
            }
        }
        if ($objtype == "") {
            $objtype = $values[4];
        }

        $sdate = $values[1];
        $edate = $values[2];
//get the renewals
        if ($values[6] != "") {
            $splittxtren = explode("+-+", $values[6]);
            if (isset($vectorAbrev['cantrenewals'])) {
                $vectorAbrev['cantrenewals'] += count($splittxtren) - 1;
            }

            $last = $splittxtren[(count($splittxtren) - 2)];
            $listalast = explode("^", $last);
            foreach ($listalast as $one) {
                if ((substr($one, 1) != "") and ($one[0] == 'a')) {
                    $sdate = substr($one, 1);
                }

                if ((substr($one, 1) != "") and ($one[0] == 'b')) {
                    $sdate .= " " . substr($one, 1);
                }

                if ((substr($one, 1) != "") and ($one[0] == 'c')) {
                    $edate = substr($one, 1);
                }

                if ((substr($one, 1) != "") and ($one[0] == 'd')) {
                    $edate .= " " . substr($one, 1);
                }

            }
        }
        $loanslist[] = array("startDate" => $sdate, "endDate" => $edate, "copyId" => $values[0], "recordId" => "trans " . $values[3], "location" => "-", "titleobj" => $values[5],"profile" => array("objectCategory" => $objtype));
    }
    if (count($loanslist) > 0) {
        $vectorAbrev['loans'] = $loanslist;
    }


    // Suspensiones
    // Search the suspml database
    $mxs = $converter_path . " " . $db_path . "suspml/data/suspml \"pft=if v20='" . $userid . "' then if v1='S' then if v10='0' then v30,'|',v60,'|',v100,'+~+', fi fi fi\" now";
    exec($mxs, $outmxs, $banderamxs);
    $textoutmx = "";
    for ($i = 0; $i < count($outmxs); $i++) {
        $textoutmx .= substr($outmxs[$i], 0);
    }
    $splittxt = explode("+~+", $textoutmx);
    $suspensionslist = array();
    for ($i = 0; $i < (count($splittxt) - 1); $i++) {
        $values = explode("|", $splittxt[$i]);
        $days = $values[1] - $values[0];
        $suspensionslist[] = array("startDate" => $values[0], "endDate" => $values[1], "obs" => $values[2], "daysSuspended" => $days, "location" => "-");
    }
    if (count($suspensionslist) > 0) {
        $vectorAbrev['suspensions'] = $suspensionslist;
    }


    //Multas
    //Search the suspml database
    $mxm = $converter_path . " " . $db_path . "suspml/data/suspml \"pft=if v20='" . $userid . "' then if v1='M' then if v10='0' then v30,'|',v50,'|',v100,'+~+', fi fi fi\" now";
    exec($mxm, $outmxm, $banderamxm);
    $textoutmx = "";
    for ($i = 0; $i < count($outmxm); $i++) {
        $textoutmx .= substr($outmxm[$i], 0);
    }
    $splittxt = explode("+~+", $textoutmx);
    $finelist = array();
    for ($i = 0; $i < (count($splittxt) - 1); $i++) {
        $values = explode("|", $splittxt[$i]);
        $days = $values[1] - $values[0];
        $finelist[] = array("date" => $values[0], "amount" => $values[1], "obs" => $values[2], "type" => "-");
    }
    if (count($finelist) > 0) {
        $vectorAbrev['fines'] = $finelist;
    }


    //Reservas

    //Search the reserve database
    $mxr = $converter_path . " " . $db_path . "reserve/data/reserve \"pft=if v10='" . $userid . "' then if v1='0' then if v1<>'4' then mfn,'|',v30,' ',v31,'|',v60,'|',v15,'|',v20,'|',v40,'|','+~+', fi fi fi\" now";
    
    exec($mxr, $outmxr);
    $textoutmx = "";
    for ($i = 0; $i < count($outmxr); $i++) {
        $textoutmx .= substr($outmxr[$i], 0);
    }
    $splittxt = explode("+~+", $textoutmx);
    $waitslist = array();
    for ($i = 0; $i < (count($splittxt) - 1); $i++) {
        $values = explode("|", $splittxt[$i]);
        $days = substr($values[1], 0, 8) - substr($values[0], 0, 8);
        
        $waitslist[] = array("date" => $values[1], "confirmedDate" => $values[2], "recordId" => "reserve " . $values[0], "location" => "-", "!id" => $values[0],"cdb" => $values[3],"CN" => $values[4], "expirationDate" => $values[5]);
    }
    if (count($waitslist) > 0) {
        $vectorAbrev['waits'] = $waitslist;
    }

    return $vectorAbrev;

}

function getUserStatus_H() {
    global $empwebservicequerylocation, $empwebserviceusersdb, $userid, $EmpWeb, $converter_path, $db_path, $vectorAbrev, $lang;

//Search the trans database
    $mxl = $converter_path . " " . $db_path . "trans/data/trans \"pft=if v20='" . $userid . "' then if v1='X' then v10,'|',v30,' ',v35,'|',v40,' ',v45,'|',mfn,'|',v80,'|',if p(v200) then (v200,'+-+'), fi,'|+~+', fi fi\" now";
    //echo "<h1>".$mxl."</h1>";
    exec($mxl, $outmxl, $banderamxl);
    $textoutmx = "";
    for ($i = 0; $i < count($outmxl); $i++) {
        $textoutmx .= substr($outmxl[$i], 0);
    }
    $splittxt = explode("+~+", $textoutmx);
    $loanslist = array();
    for ($i = 0; $i < (count($splittxt) - 1); $i++) {
        $values = explode("|", $splittxt[$i]);
//Get the document type
        $objtype = "";
        $fp = file($db_path . "circulation/def/" . $lang . "/items.tab");
        foreach ($fp as $value) {
            $value = trim($value);
            $val = explode('|', $value);
            if (trim($val[0]) == trim($values[4])) {
                $objtype = $val[1];
            }
        }
        if ($objtype == "") {
            $objtype = $values[4];
        }

        $sdate = $values[1];
        $edate = $values[2];
//get the renewals
        if ($values[5] != "") {
            $splittxtren = explode("+-+", $values[5]);
            if (isset($vectorAbrev['cantrenewals'])) {
                $vectorAbrev['cantrenewals'] += count($splittxtren) - 1;
            }

            $last = $splittxtren[(count($splittxtren) - 2)];
            $listalast = explode("^", $last);
            foreach ($listalast as $one) {
                if ((substr($one, 1) != "") and ($one[0] == 'a')) {
                    $sdate = substr($one, 1);
                }

                if ((substr($one, 1) != "") and ($one[0] == 'b')) {
                    $sdate .= " " . substr($one, 1);
                }

                if ((substr($one, 1) != "") and ($one[0] == 'c')) {
                    $edate = substr($one, 1);
                }

                if ((substr($one, 1) != "") and ($one[0] == 'd')) {
                    $edate .= " " . substr($one, 1);
                }

            }
        }
        $loanslist[] = array("startDate" => $sdate, "endDate" => $edate, "copyId" => $values[0], "recordId" => "trans " . $values[3], "location" => "-", "profile" => array("objectCategory" => $objtype));
    }
    if (count($loanslist) > 0) {
        $vectorAbrev['loans'] = $loanslist;
    }

    // Suspensiones
    // Search the suspml database
    $mxs = $converter_path . " " . $db_path . "suspml/data/suspml \"pft=if v20='" . $userid . "' then if v1='S' then if v10='0' then v30,'|',v60,'|',v100,'+~+', fi fi fi\" now";
    exec($mxs, $outmxs, $banderamxs);
    $textoutmx = "";
    for ($i = 0; $i < count($outmxs); $i++) {
        $textoutmx .= substr($outmxs[$i], 0);
    }
    $splittxt = explode("+~+", $textoutmx);
    $suspensionslist = array();
    for ($i = 0; $i < (count($splittxt) - 1); $i++) {
        $values = explode("|", $splittxt[$i]);
        $days = $values[1] - $values[0];
        $suspensionslist[] = array("startDate" => $values[0], "endDate" => $values[1], "obs" => $values[2], "daysSuspended" => $days, "location" => "-");
    }
    if (count($suspensionslist) > 0) {
        $vectorAbrev['suspensions'] = $suspensionslist;
    }

    //Multas
    //Search the suspml database
    $mxm = $converter_path . " " . $db_path . "suspml/data/suspml \"pft=if v20='" . $userid . "' then if v1='M' then if v10='0' then v30,'|',v50,'|',v100,'+~+', fi fi fi\" now";
    exec($mxm, $outmxm, $banderamxm);
    $textoutmx = "";
    for ($i = 0; $i < count($outmxm); $i++) {
        $textoutmx .= substr($outmxm[$i], 0);
    }
    $splittxt = explode("+~+", $textoutmx);
    $finelist = array();
    for ($i = 0; $i < (count($splittxt) - 1); $i++) {
        $values = explode("|", $splittxt[$i]);
        $days = $values[1] - $values[0];
        $finelist[] = array("date" => $values[0], "amount" => $values[1], "obs" => $values[2], "type" => "-");
    }
    if (count($finelist) > 0) {
        $vectorAbrev['fines'] = $finelist;
    }

    //Reservas

    //Search the reserve database
    $mxr = $converter_path . " " . $db_path . "reserve/data/reserve \"pft=if v10='" . $userid . "' then if v1<>'1' then if v1<>'4' then mfn,'|',v30,' ',v31,'|',v60,'|',v15,'|',v20,'|',v40,'|','+~+', fi fi fi\" now";

    exec($mxr, $outmxr);
    $textoutmx = "";
    for ($i = 0; $i < count($outmxr); $i++) {
        $textoutmx .= substr($outmxr[$i], 0);
    }
    $splittxt = explode("+~+", $textoutmx);
    $waitslist = array();
    for ($i = 0; $i < (count($splittxt) - 1); $i++) {
        $values = explode("|", $splittxt[$i]);
        $days = substr($values[1], 0, 8) - substr($values[0], 0, 8);

        $waitslist[] = array("date" => $values[1], "confirmedDate" => $values[2], "recordId" => "reserve " . $values[0], "location" => "-", "!id" => $values[0], "cdb" => $values[3], "CN" => $values[4], "expirationDate" => $values[5]);
    }
    if (count($waitslist) > 0) {
        $vectorAbrev['waits'] = $waitslist;
    }

    return $vectorAbrev;

}


// Prints the title of a reserved item (functions/account.php: opac_account_title())
function getInfoBiblio($CN_item, $DB_item) {
    echo opac_account_title((string) $CN_item, (string) $DB_item);
}
