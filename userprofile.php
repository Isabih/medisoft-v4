<?php include(__DIR__ . '/head.php'); ?>
<?php include(__DIR__ . '/navbar.php'); ?>
<title>.::USER PROFILE::.</title>

<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
$user = $_GET['user'];
$msg = $_GET['msg']??'';

$select_query = "SELECT * FROM users WHERE fullname='$user'";
$select_query_run = mysqli_query($link, $select_query);

if ($select_query_run) {
  if (mysqli_num_rows($select_query_run) > 0) {
    $row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);

    $user_id = $row['id'];
    $fullname = $row['fullname'];
    $post = $row['post'];
    $username = $row['username'];
    $password = $row['password'];
    $qts1 = $row['1qts'];
    $ans1 = $row['1ans'];
    $qts2 = $row['2qts'];
    $ans2 = $row['2ans'];
    $levels = $row['levels'];
  } else {
    die('Error in the SELECT query' . mysqli_error($link));
  }
}

?>


<div style="width: 472px; height: 640px; box-shadow: 2px 2px 0px  #000; opacity:0.8; border: 1px solid #09F; border-radius: 9px 9px 9px 9px; overflow: auto; background-color: #FFF; margin: auto;margin-top:50px;">

  <table width="0" border="0" cellspacing="10" cellpadding="5" class="text-dark">
    <form action="changepassword.php" method="post" autocomplete="off">
      <th colspan="2">
        <font size=+2>
          <center><u>User Profile</u></center>
        </font>
      </th>
      <tr>
        <td>Name:</td>
        <td>
          <input type="hidden" value=<?php echo $user_id; ?> name="user_id" />
          <input type="text" style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="nom" size="30" value=<?php echo ucwords($fullname); ?> required />
        </td>
      </tr>
      <tr>
        <td>Role:</td>
        <td>

          <input type="text" style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="post" size="30" value=<?php echo $post; ?> disabled />

        </td>
      </tr>
      <tr>
        <td>Username:</td>
        <td><input type="text" style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="username" size="30" value=<?php echo $username; ?> required autocomplete="off" /></td>
      </tr>

      <tr>
        <td colspan="2">
          <font size=+1>
            <center><b>Change Secret Questions</b></center>
          </font>
        </td>
      </tr>

      <td>1<sup>st</sup> Secret Question:</td>
      <td><input type="text" style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="1stQts" size="30" value="<?php echo $qts1; ?>" required autocomplete="off" /></td>
      </tr>

      <td>Answer:</td>
      <td><input type="text" style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="1stAns" size="30" value="" required autocomplete="off" /></td>
      </tr>

      <td>2<sup>nd</sup> Secret Question:</td>
      <td><input type="text" style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="2ndQts" size="30" value="<?php echo $qts2; ?>" required autocomplete="off" /></td>
      </tr>

      <td>Answer:</td>
      <td><input type="text" style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="2ndAns" size="30" value="" required autocomplete="off" /></td>
      </tr>

      <tr>
        <td colspan="2">
          <font size=+1>
            <center><b>Change Password</b></center>
          </font>
        </td>
      </tr>


      <tr>
        <td>Current Password:</td>
        <td><input type="password" placeholder="Enter Your Password..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="currentpsw" size="30" required autocomplete="off" /></td>
      </tr>
      <tr>
        <td>New Password:</td>
        <td><input type="password" placeholder="Enter New Password..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="pw" size="30" required /></td>
      </tr>
      <tr>
        <td>Confirm: </td>
        <td><input type="password" placeholder="Confirm New Password..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="pw2" size="30" required /></td>
      </tr>
      <tr>
        <td></td>

        <td>
          <button class="buttonupd"><span>Update </span></button>
      </tr>
    </form>
  </table>
  <?php echo '<center>' . $msg . '</center>'; ?>
  <br />
</div>
<?php include(__DIR__ . '/foot.php'); ?>