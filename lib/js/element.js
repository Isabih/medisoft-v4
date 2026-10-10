function checkthis(type, date, value, name, client, comment, service) {
  if (type == 'text' || type == 'textarea' || type == 'date' || type == 'select-one') {
    $.ajax({
      url: "../lib/php/element.php",
      type: "GET",
      data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client + "&service=" + service + "&type=" + type + "&comment=" + comment,
      success: function(data) {
        console.log(data);
      },
      error: function(jXHR, textStatus, errorThrown) {
        alert(errorThrown);
      }
    });
  } else {
    var y = document.getElementById('pcm' + value).type;
    if (y == 'checkbox') {
      var x = document.getElementById('pcm' + value).checked;
      if (x) {
        $.ajax({
          url: "pcmdata_old.php",
          type: "GET",
          data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client + "&service=" + service + "&type=" + y + "&comment=" + comment + "&action=" + x,
          success: function(data) {
            console.log(data);
          },
          error: function(jXHR, textStatus, errorThrown) {
            alert(errorThrown);
          }
        });
      }

      if (!x) {
        $.ajax({
          url: "pcmdata_old.php",
          type: "GET",
          data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client + "&service=" + service + "&type=" + y + "&comment=" + comment + "&action=" + x,
          success: function(data) {
            console.log(data);
          },
          error: function(jXHR, textStatus, errorThrown) {
            alert(errorThrown);
          }
        });
      }
    }

    if (y == 'radio') {
      var x = document.getElementById('pcm' + value).checked;
      if (x) {
        $.ajax({
          url: "pcmdata_old.php",
          type: "GET",
          data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client + "&service=" + service + "&type=" + y + "&comment=" + comment + "&action=" + x,
          success: function(data) {
            console.log(data);
          },
          error: function(jXHR, textStatus, errorThrown) {
            alert(errorThrown);
          }
        });
      }

      if (!x) {
        $.ajax({
          url: "pcmdata_old.php",
          type: "GET",
          data: "value=" + value + "&date=" + date + "&name=" + name + "&client=" + client + "&service=" + service + "&type=" + y + "&comment=" + comment + "&action=" + x,
          success: function(data) {
            console.log(data);
          },
          error: function(jXHR, textStatus, errorThrown) {
            alert(errorThrown);
          }
        });
      }
    }
  }
}

