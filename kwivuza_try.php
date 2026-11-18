<!DOCTYPE html>
<html>

<head>
  <title>Voting Example</title>
  <style>
    #loader {
      display: none;
      font-weight: bold;
      color: green;
    }
  </style>
</head>

<body>

  <input type="text" id="inputID" placeholder="Enter code">
  <button onclick="getVote2()">Submit</button>

  <div id="poll2">Result will show here</div>
  <div id="loader">Loading...</div>

  <script>
    function getVote2() {
      const value = document.getElementById('inputID').value;
      alert(value);

      let xmlhttp;
      if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
      } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
      }

      xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
          document.getElementById("poll2").innerHTML = xmlhttp.responseText;

          // Only call getVote5 if input length is 16
          if (value.length == 16) {
            getVote5(value);
          }
        }
      };

      xmlhttp.open("GET", "clid.php?codec=" + encodeURIComponent(value), true);
      xmlhttp.send();
    }

    function getVote5(idx) {
      let xmlhttp;

      if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
      } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
      }

      xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
          console.log("Response from sending.php: " + xmlhttp.responseText);
          document.getElementById('loader').style.display = 'none';
        } else {
          document.getElementById('loader').style.display = 'block';
        }
      };

      xmlhttp.open("GET", "scrape_login/sending.php?idx=" + encodeURIComponent(idx), true);
      xmlhttp.send();
    }
  </script>

</body>

</html>