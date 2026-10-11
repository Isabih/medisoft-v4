$(document).ready(function() {

  $('textarea').tokenfield({
    autocomplete: {
      source: function(request, response) {
        jQuery.get('../lib/php/fetch.php', {
          query: request.term
        }, function(data) {
          data = JSON.parse(data);
          response(data);
        });
      },
      delay: 100
    }
  });

  $('#search').click(function() {
    $('#country_name').text($('#search_data').val());
  });

});