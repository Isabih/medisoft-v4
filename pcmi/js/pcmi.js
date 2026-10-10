function autoRefresh(service) {
  var x = 1;
  $.ajax({
    url: "co-waiting-list.php",
    type: "GET",
    data: "service=" + service,
    success: function (data) {
      $("#form_output").html(data);
      // console.log(data);
    },
    error: function (jXHR, textStatus, errorThrown) {
      alert(errorThrown);
    },
  }); // AJAX Get Jquery statment
  //},3600);
}

function run(service, id, date) {
  window.location =
    "pcmi.php?service=" + service + "&code=" + id + "&date=" + date;
}

function checkthis(type, date, value, name, client, comment) {
  if (
    type == "text" ||
    type == "textarea" ||
    type == "date" ||
    type == "select-one"
  ) {
    $.ajax({
      url: "pcmdata.php",
      type: "GET",
      data:
        "value=" +
        value +
        "&date=" +
        date +
        "&name=" +
        name +
        "&client=" +
        client +
        "&type=" +
        type +
        "&comment=" +
        comment,
      success: function (data) {
        console.log(data);
      },
      error: function (jXHR, textStatus, errorThrown) {
        alert(errorThrown);
      },
    });
  } else {
    var y = document.getElementById("pcm" + value).type;
    if (y == "checkbox") {
      var x = document.getElementById("pcm" + value).checked;
      if (x) {
        $.ajax({
          url: "pcmdata.php",
          type: "GET",
          data:
            "value=" +
            value +
            "&date=" +
            date +
            "&name=" +
            name +
            "&client=" +
            client +
            "&type=" +
            y +
            "&comment=" +
            comment +
            "&action=" +
            x,
          success: function (data) {
            console.log(data);
          },
          error: function (jXHR, textStatus, errorThrown) {
            alert(errorThrown);
          },
        });
      }

      if (!x) {
        $.ajax({
          url: "pcmdata.php",
          type: "GET",
          data:
            "value=" +
            value +
            "&date=" +
            date +
            "&name=" +
            name +
            "&client=" +
            client +
            "&type=" +
            y +
            "&comment=" +
            comment +
            "&action=" +
            x,
          success: function (data) {
            console.log(data);
          },
          error: function (jXHR, textStatus, errorThrown) {
            alert(errorThrown);
          },
        });
      }
    }

    if (y == "radio") {
      var x = document.getElementById("pcm" + value).checked;
      if (x) {
        $.ajax({
          url: "pcmdata.php",
          type: "GET",
          data:
            "value=" +
            value +
            "&date=" +
            date +
            "&name=" +
            name +
            "&client=" +
            client +
            "&type=" +
            y +
            "&comment=" +
            comment +
            "&action=" +
            x,
          success: function (data) {
            console.log(data);
          },
          error: function (jXHR, textStatus, errorThrown) {
            alert(errorThrown);
          },
        });
      }

      if (!x) {
        $.ajax({
          url: "pcmdata.php",
          type: "GET",
          data:
            "value=" +
            value +
            "&date=" +
            date +
            "&name=" +
            name +
            "&client=" +
            client +
            "&type=" +
            y +
            "&comment=" +
            comment +
            "&action=" +
            x,
          success: function (data) {
            console.log(data);
          },
          error: function (jXHR, textStatus, errorThrown) {
            alert(errorThrown);
          },
        });
      }
    }
  }
}
