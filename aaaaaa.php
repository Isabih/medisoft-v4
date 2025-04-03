
<?php
defined('DS') ? null : define('DS', DIRECTORY_SEPARATOR);

// Define the root directory of the site
defined('SITE_ROOT') ? null : define('SITE_ROOT', realpath(dirname(__DIR__)));

// Define the path for the connection file
defined('CONN_PATH') ? null : define('CONN_PATH', SITE_ROOT . DS);

// Define the core path for controllers
defined('CORE_PATH') ? null : define('CORE_PATH', SITE_ROOT . DS . 'controllers');

// Define the path for models (if any)
defined('MODEL_PATH') ? null : define('MODEL_PATH', SITE_ROOT . DS . 'models');

// Define the path for views (if any)
defined('VIEW_PATH') ? null : define('VIEW_PATH', SITE_ROOT . DS . 'views');

// Define the path for config files (if needed)
defined('CONFIG_PATH') ? null : define('CONFIG_PATH', SITE_ROOT . DS . 'config');

// Load the link first (if necessary)
require_once(CONN_PATH . DS . 'link2.php');

// Core classes
require_once(CORE_PATH . DS . 'ClientController.php');
require_once(CORE_PATH . DS . 'ConsultController.php');

// If you have models, you can include them too
require_once(MODEL_PATH . DS . 'ClientModel.php');
require_once(MODEL_PATH . DS . 'ConsultModel.php');

// If you have any configuration files, you can include them as well
require_once(CONFIG_PATH . DS . 'config.php');
?>
