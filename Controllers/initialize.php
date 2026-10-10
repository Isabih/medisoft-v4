<?php
  defined('DS') ? null : define('DS', DIRECTORY_SEPARATOR);

  defined('SITE_ROOT') ? null : define('SITE_ROOT', realpath(dirname(__DIR__)));;
  // defined('SITE_ROOT') ? null : define('SITE_ROOT', DS.'xampp'.DS.'htdocs'.DS.'medisoft-API');

  defined('CONN_PATH') ? null : define('CONN_PATH', SITE_ROOT.DS);
  defined('CORE_PATH') ? null : define('CORE_PATH', SITE_ROOT.DS.'Controllers');

  //load the link first
  require_once(CONN_PATH.DS.'link2.php');

  //core classes
  require_once(CORE_PATH.DS.'clients_class.php');
?>