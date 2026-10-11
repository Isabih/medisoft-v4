
function deleteUser(id) {
  var confirmation = confirm("Are you sure?");
  if(confirmation) {
    var xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function() {
      if(xhttp.readyState = 4 && xhttp.status == 200)
        document.getElementById('users_div').innerHTML = xhttp.responseText;
    };
    xhttp.open("GET", "php/manage_user.php?action=delete&id=" + id, true);
    xhttp.send();
  }
}

function editUser(id) {
  var xhttp = new XMLHttpRequest();
  xhttp.onreadystatechange = function() {
    if(xhttp.readyState = 4 && xhttp.status == 200)
      document.getElementById('users_div').innerHTML = xhttp.responseText;
  };
  xhttp.open("GET", "php/manage_user.php?action=edit&id=" + id, true);
  xhttp.send();
}

function updateUser(id) {
  var user_name = document.getElementById("user_name");
  var user_post = document.getElementById("user_post");
  var username = document.getElementById("username");
  if(!validateName(user_name.value, "name_error"))
    user_name.focus();
  else if(!validateName(user_post.value, "user_post_error"))
    user_post.focus();
  else if(!validateName(username.value, "username_error"))
    username.focus();
  else {
    var xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function() {
      if(xhttp.readyState = 4 && xhttp.status == 200)
        document.getElementById('users_div').innerHTML = xhttp.responseText;
    };
    xhttp.open("GET", "php/manage_user.php?action=update&id=" + id + "&name=" + user_name.value + "&user_post=" + user_post.value + "&username=" + username.value, true);
    xhttp.send();
  }
}

function cancel() {
  var xhttp = new XMLHttpRequest();
  xhttp.onreadystatechange = function() {
    if(xhttp.readyState = 4 && xhttp.status == 200)
      document.getElementById('users_div').innerHTML = xhttp.responseText;
  };
  xhttp.open("GET", "php/manage_user.php?action=cancel", true);
  xhttp.send();
}

function searchUser(text) {
  var xhttp = new XMLHttpRequest();
  xhttp.onreadystatechange = function() {
    if(xhttp.readyState = 4 && xhttp.status == 200)
      document.getElementById('users_div').innerHTML = xhttp.responseText;
  };
  xhttp.open("GET", "php/manage_user.php?action=search&text=" + text, true);
  xhttp.send();
}
