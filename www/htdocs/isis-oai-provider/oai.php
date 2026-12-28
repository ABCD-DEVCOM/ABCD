<?php

define('APPLICATION_PATH', dirname(__FILE__));

$startdate = time();

require_once(APPLICATION_PATH . '/lib/parse_config.php');
require_once(APPLICATION_PATH . '/oai-metadataformats.php');
require(APPLICATION_PATH . '/lib/parse_databases.php');
require_once(APPLICATION_PATH . '/lib/functions.php');
require_once(APPLICATION_PATH . '/lib/OAIServer.php');
require(APPLICATION_PATH . '/lib/ISISItemFactory.php');
require(APPLICATION_PATH . '/lib/ISISItem.php');
require(APPLICATION_PATH . '/lib/ISISDb.php');
require_once(APPLICATION_PATH . '/lib/app_version.php');

// default verb: Identify
$verb = ($_REQUEST['verb'] == "")? "Identify" : $_REQUEST['verb'];

// usado no lugar de ITem Factory, pois necessita se passado por referencia.
$item_factory = new ISISItemFactory($databases, NULL);

$repository_description = array(
    "Name" => $CONFIG['INFORMATION']['NAME'], // nome da bvs
    "AdminEmail" => array($CONFIG['INFORMATION']['EMAIL']), // email admin
    "EarliestDate" => $CONFIG['INFORMATION']['EARLIESTDATESTAMP'], 
    "DateGranularity" => "DATE", // ??
    "IDPrefix" =>  $CONFIG['INFORMATION']['IDPREFIX'], 
    "IDDomain" => $CONFIG['INFORMATION']['IDDOMAIN'], 
    "BaseURL" => "http://" . oai_public_host() . $_SERVER['SCRIPT_NAME'],
    "AppVersion" => APPLICATION_VERSION,
);

$server = new OAIServer($repository_description, $item_factory, TRUE, 0);

foreach ($METADATAFORMATS as $name => $format ){
	$server->AddFormat($name, $format['TagName'], $format['SchemaNamespace'], $format['SchemaDefinition'],  $format['SchemaVersion'], $format['NamespaceList'], null, array() );	
}

$response = $server->GetResponse();
// show XML
header("Content-type: text/xml;");
print trim($response);

$enddate = time();
$time = $enddate - $startdate;

if(isset($_REQUEST['debug'])) {
	
	print "<!-- Execution Time: $time sec -->";
}


?>