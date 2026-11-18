
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Untitled Document</title>
    <script>
      function getVote(int,insu,id,date,service) {
        if (window.XMLHttpRequest) {
          // code for IE7+, Firefox, Chrome, Opera, Safari
          xmlhttp=new XMLHttpRequest();
        } else {  // code for IE6, IE5
          xmlhttp=new ActiveXObject("Microsoft.XMLHTTP");
        }
        xmlhttp.onreadystatechange=function() {
          if (xmlhttp.readyState==4 && xmlhttp.status==200) {
            document.getElementById("poll").innerHTML=xmlhttp.responseText;
          }
        }
        xmlhttp.open("GET","find_lab.php?product="+int+"&insu="+insu+"&id="+id+"&date="+date+"&service="+service,true);
        xmlhttp.send();
      }
    </script>
  </head>
  <body>
    <center>   
    <form action="actadd-co.php" method="POST">
      <table>
        <tr>
          <td>   
            <!---------------------------------------------------------------------------------------->   
            <form action="" method="post">
              <input  type="text" placeholder="Exam name " style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" autocomplete="off" name="product" size="30" onKeyUp="getVote(this.value,<?php echo $insu; ?>,<?php echo $id; ?>,<?php echo $date; ?>,<?php echo $service; ?>)"/>
            </form>
            <!---------------------------------------------------------------------------------------->
          </td>
        </tr>
      </table>
    </form>
    <div id="poll"></div>
    </center>
  </body>
</html>