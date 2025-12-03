<?php
// adduser.php  (updated - preserves layout & style, fixes apostrophes and other bugs)
// Assumes link.php sets $link = mysqli_connect(...)

include(__DIR__ . '/link.php');
session_start();

// Require login (preserve original behavior but check existence safely)
if (!isset($_SESSION['valid_user']) || !$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Untitled Document</title>
  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #069;
      color: #FFF;
      text-align: center;
      font-size: 16px;
      padding: 7px;
      width: auto;
      transition: all 0.5s;
      cursor: pointer;
      margin: 2px;
    }

    .button span {
      cursor: pointer;
      display: inline-block;
      position: relative;
      transition: 0.5s;
    }

    .button span:after {
      content: 'Create';
      position: absolute;
      opacity: 0;
      top: 0;
      right: -20px;
      transition: 0.5s;
    }

    /* .button:hover span { padding-right: 25px;} */
    .button:hover span:after {
      opacity: 1;
      right: 0;
    }
  </style>
  <script>
    function fp(event) {
      event.preventDefault();
      if (window.XMLHttpRequest) {
        // code for IE7+, Firefox, Chrome, Opera, Safari
        xmlhttp = new XMLHttpRequest();
      } else { // code for IE6, IE5
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
      }
      xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
          console.log(xmlhttp.responseText);
        }
      }
      xmlhttp.open("GET", "adduse.php?x=user", true);
      xmlhttp.send();
    }
  </script>
</head>

<body>
  <div class="content"><br /><br /><br />
    <div
      style="width:429px;height:370px;box-shadow: 0px 0px 0px 0px #000;border:1px solid #09F;overflow:auto;position:absolute;background-color:#FFF;left:1px;top:11px;">
      <table width="0" border="0" cellspacing="10" cellpadding="0">
        <form action="" method="post" autocomplete="off">
          <tr>
            <td>Name</td>
            <td><input type="text" style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;"
                name="nom" size="30" required value="<?php echo isset($_POST['nom']) ? htmlspecialchars($_POST['nom'], ENT_QUOTES, 'UTF-8') : ''; ?>" /></td>
          </tr>
          <tr>
            <td>Role</td>
            <td>
              <select style="border: 1px solid #069;  height:30px; width:310px; padding-left:30px;  font-size:16px;"
                name="post" required>
                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == 1) { ?>
                  <option value="titulaire">Director</option>
                  <option value="accountant">accountant</option>
                <?php } ?>
                <option value="reception">Reception</option>
                <option value="caissiere">caissière</option>
                <option value="Verification">Verification</option>
                <option value="laboratin">Laboratin</option>
                <option value="pharmacist">Pharmacist</option>
                <option value="doctor">Doctor</option>
                <option value="dentist">Dentist</option>
                <option value="midwife">Midwife</option>
                <option value="nurse">Nurse</option>
                <option value="manager">Data Manager</option>
                <option value="babyl">Babyl</option>
                <option value="other">Other</option>
              </select>
            </td>
          </tr>
          <tr>
            <td>Username</td>
            <td><input type="text" style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;"
                name="user" size="30" required value="<?php echo isset($_POST['user']) ? htmlspecialchars($_POST['user'], ENT_QUOTES, 'UTF-8') : ''; ?>" /></td>
          </tr>
          <tr>
            <td>Password</td>
            <td><input type="password" style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;"
                name="pw" size="30" required /></td>
          </tr>
          <tr>
            <td>Confirm </td>
            <td><input type="password" style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;"
                name="pw2" size="30" required /></td>
          </tr>
          <tr>
            <td></td>
            <td><button class="button" type="submit"><span>Create
                </span></button><!--<button class="button" onclick="fp(event)"><span>Enroll </span></button>--></td>
          </tr>
        </form>
      </table>

      <?php
      // POST processing (kept in same position as original)
      if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['user']) && !empty($_POST['pw'])) {
        // Collect & trim inputs
        $fname = isset($_POST['nom']) ? trim($_POST['nom']) : '';
        $post  = isset($_POST['post']) ? trim($_POST['post']) : '';
        $user  = isset($_POST['user']) ? trim($_POST['user']) : '';
        $pw    = $_POST['pw'];
        $pw2   = $_POST['pw2'];

        if ($pw !== $pw2) {
          echo '<p style="background-color:red;"><strong>Les deux mots de pass sont differents.</strong><p/>';
        } else {
          // Hash password securely
          $hpw = password_hash($pw, PASSWORD_DEFAULT);

          // Find last id (kept to maintain your DB structure / style)
          $select_query = "SELECT MAX(id) AS last_id FROM users";
          $select_query_run = mysqli_query($link, $select_query);
          if ($select_query_run) {
            $last_id = 0;
            if (mysqli_num_rows($select_query_run) > 0) {
              $row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
              if (isset($row['last_id']) && $row['last_id'] !== null) {
                $last_id = (int)$row['last_id'];
              }
            }
            $last_id++; // increment for new record

            // Prepare INSERT using a prepared statement (prevents injection and handles apostrophes)
            $query = "INSERT INTO users (id, fullname, post, username, password, `1qts`, `1ans`, `2qts`, `2ans`, levels, signature)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            if ($stmt = mysqli_prepare($link, $query)) {
              // legacy columns - keep empty strings to preserve original schema usage
              $one_qts = '';
              $one_ans = '';
              $two_qts = '';
              $two_ans = '';
              $levels = 0;
              $signature = '';

              // bind params: i = id, then s (strings), last is i for levels, s for signature
              mysqli_stmt_bind_param($stmt, 'issssssssis', $last_id, $fname, $post, $user, $hpw, $one_qts, $one_ans, $two_qts, $two_ans, $levels, $signature);

              $exec = mysqli_stmt_execute($stmt);
              if (!$exec) {
                $err = mysqli_stmt_error($stmt);
                $errno = mysqli_stmt_errno($stmt);
                // Duplicate username or duplicate primary key handling
                if ($errno === 1062) {
                  // Duplicate entry (could be username or id)
                  echo '<p style="background-color:red;"><strong>Erreur: entrée dupliquée (nom d\'utilisateur ou ID). Vérifiez et réessayez.</strong></p>';
                } else {
                  // Show a safe error message; if debugging, you can uncomment the next line
                  // echo '<p style="background-color:red;"><strong>Erreur lors de l\'insertion: ' . htmlspecialchars($err) . '</strong></p>';
                  echo '<p style="background-color:red;"><strong>Erreur lors de l\'insertion. Contactez l\'administrateur.</strong></p>';
                }
              } else {
                echo '<p style="background-color:green;"><strong>Utilisateur crée avec succès!</strong><p/>';
              }

              mysqli_stmt_close($stmt);
            } else {
              echo '<p style="background-color:red;"><strong>La préparation de la requête a échoué: ' . htmlspecialchars(mysqli_error($link)) . '</strong></p>';
            }
          } else {
            echo '<p style="background-color:red;"><strong>Erreur dans la requête SELECT: ' . htmlspecialchars(mysqli_error($link)) . '</strong></p>';
          }
        }
      }
      ?>
      <br />
    </div>
  </div>
</body>
</html>
