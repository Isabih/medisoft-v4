<html>

<head>
  <style>
    /* ///////////////////////////POP UP/////////////////////////////////////////////////////// */
    /* Button used to open the contact form - fixed at the bottom of the page */
    .open-button {
      background-color: #555;
      color: white;
      padding: 16px 20px;
      border: none;
      cursor: pointer;
      opacity: 0.8;
      position: absolute;
      bottom: 23px;
      right: 28px;
      width: 280px;
    }

    /* The popup form - hidden by default */
    .form-popup {
      display: none;
      position: absolute;
      bottom: 0;
      right: 15px;
      border: 3px solid #f1f1f1;
      z-index: 9;
    }

    /* Add styles to the form container */
    .form-container {
      max-width: 300px;
      padding: 10px;
      background-color: white;
      /* background-color:#C2E7FC; */
    }

    /* Full-width input fields */
    .form-container input[type=text],
    .form-container input[type=password] {
      width: 70%;
      padding: 5px;
      margin: 5px 0 12px 0;
      border: none;
      background: #f1f1f1;
    }

    /* When the inputs get focus, do something */
    .form-container input[type=text]:focus,
    .form-container input[type=password]:focus {
      background-color: #ddd;
      outline: none;
    }

    /* Set a style for the submit/login button */
    .form-container .btn {
      background-color: #069;
      color: white;
      padding: 16px 20px;
      border: none;
      cursor: pointer;
      width: 40%;
      margin-bottom: 10px;
      opacity: 0.8;
    }

    /* Add a red background color to the cancel button */
    .form-container .cancel {
      background-color: red;
    }

    /* Add some hover effects to buttons */
    .form-container .btn:hover,
    .open-button:hover {
      opacity: 1;
    }

    /* //////////////////////////////////////////////////////////////////////////////////////////// */
  </style>
</head>

<body>
  <form action="popop.php" id="myForm" class="form-container">
    <input type="date" placeholder="DOB" name="age" value="<?php echo date('Y-m-d') ?>" autocomplete="off" required>
    <input type="text" placeholder="Poids" name="poids" autocomplete="off" required><br>
    NC: <input type="radio" id="pcm214" name="case" value="nc" required />&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;AC: <input type="radio" id="pcm213" name="case" value="ac" required /><br><br>
    <input type="text" placeholder="Taille" name="tail" autocomplete="off" required>
    <input type="text" placeholder="Temperature" name="temp" autocomplete="off" required>
    <input type="text" placeholder="Plaintes" name="plaintes" required>
    <button type="submit" class="btn">Save</button>
    <!-- <button type="button" class="btn cancel" onclick="closeForm()">Close</button>     -->
  </form>
  <script>
    function openForm() {
      document.getElementById("myForm").style.display = "block";
    }

    function closeForm() {
      document.getElementById("myForm").style.display = "none";
    }
  </script>
</body>

</html>