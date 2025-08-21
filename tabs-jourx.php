  <?php include(__DIR__ . '/link.php'); ?>
  <html>

  <head>
     <title>EasyTabs Demo</title>
     <script src="vendor/jquery-1.7.1.min.js" type="text/javascript"></script>
     <script src="vendor/jquery.hashchange.min.js" type="text/javascript"></script>
     <script src="lib/jquery.easytabs.min.js" type="text/javascript"></script>
     <style>
        <?php
         session_start();
         if (!$_SESSION['name']) {
            header("Location: login.php");
            exit;
         }
         ////////////////////////
         $idletime = 900;
         if (isset($_SESSION['timeout'])) {
            $session_life = time() - $_SESSION['timeout'];
            if ($session_life > $idletime) {
               header("Location: logout.php");
            }
         }
         $_SESSION['timeout'] = time();
         /////////////////////
         $name = $_SESSION['name'];
         ?>

        /* Example Styles  */
        .etabs {
           margin: 0;
           padding: 0;
        }

        .tab {
           display: inline-block;
           zoom: 1;
           background: #eee;
           border: solid 1px #06F;
           color: #000;
           border-bottom: none;
           -moz-border-radius: 4px 4px 0 0;
           -webkit-border-radius: 4px 4px 0 0;
        }

        .tab a {
           font-size: 14px;
           text-decoration: none;
           color: #000;
           line-height: 2em;
           display: block;
           padding: 0 10px;
           outline: none;
        }

        .tab a:hover {
           text-decoration: none;
        }

        .tab:hover {
           background-color: #CAE4FF;
        }

        .tab.active {
           background: #fff;
           box-shadow: 0px 0px 5px 0px #000;
           padding-top: 6px;
           position: relative;
           top: 1px;
           border: 3px solid #F00;
        }

        .tab a.active {
           font-weight: bold;
        }

        .tab-container .panel-container {
           background: #fff;
           border: solid #666 1px;
           padding: 10px;
           -moz-border-radius: 0 4px 4px 4px;
           -webkit-border-radius: 0 4px 4px 4px;
        }

        .panel-container {
           margin-bottom: 10px;
           height: 85vh;
        }
     </style>
     <script type="text/javascript">
        $(document).ready(function() {
           $('#tab-container').easytabs();
        });
     </script>
  </head>

  <body>
     <div id="tab-container" class='tab-container'>
        <ul class='etabs'>
           <?php
            include(__DIR__ . '/sections/manage_tabs.php');
            tabline('#reports', 'Reports');
            tabline('#finder', 'Invoice finder');
            tabline('#souches', 'Souches');
            tabline('#analysis', 'Analysis');
            tabline('#Debts', 'Debts');
            tabline('#Users', 'Users');
            tabline('#Deleted', 'Deleted');
            tabline('#Received', 'Received Clients');
            ?>
        </ul>

        <div class='panel-container'>
           <?php
            tab_iframe_full_size('reports', 'globalx.php');
            tab_iframe_full_size('finder', 'cashedx.php');
            tab_iframe_full_size('souches', 'mustpayx.php');
            tab_iframe_full_size('analysis', 'analysis1x.php');
            tab_iframe_full_size('Debts', 'debt2x.php');
            tab_iframe_full_size('Users', 'usersx.php');
            tab_iframe_full_size('Deleted', 'deletedx.php');
            tab_iframe_full_size('Received', 'reclientx .php');
            ?>
        </div>
     </div>
  </body>

  </html>