<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/mdb.min.css" />
    <script src="http://ajax.googleapis.com/ajax/libs/jquery/1.9.0/jquery.min.js"></script>
    <title>Document</title>
</head>
<body>



<div class="container">

<div class="col-md-6">
    <h4>Momo</h4>

        <form method="POST">
            <div class="form-outline mb-2">
                <input type="text" id="form12" class="form-control" />
                <label class="form-label" for="form12">Phone Number</label>
            </div>
            <div class="form-outline">
                <button type="button" class="btn btn-block btn-primary" onClick="payMomo()">Submit</button>
            </div>
        </form>
  

</div>
   

<script type="text/javascript">
    function payMomo() {
        var params = {
            // Request parameters
            'X-Reference-Id' : '001',
            'X-Target-Environment':'010'

        };
      
        $.ajax({
            url: "https://sandbox.momodeveloper.mtn.co.rw/collection/v1_0/requesttopay?" + $.param(params),
            beforeSend: function(xhrObj){
                // Request headers
                xhrObj.setRequestHeader("Authorization","");
                xhrObj.setRequestHeader("X-Callback-Url","");
                xhrObj.setRequestHeader("X-Reference-Id","001");
                xhrObj.setRequestHeader("X-Target-Environment","010");
                xhrObj.setRequestHeader("Content-Type","application/json");
                xhrObj.setRequestHeader("Ocp-Apim-Subscription-Key","{79651f74a76d489a813d4d05d5922d17}");
            },
            type: "POST",
            // Request body
            data: {
                "amount": "200",
                "currency": "rwf",
                "externalId": "001",
                "payer": {
                    "partyIdType": "MSISDN",
                    "partyId": "0782983266"
                },
                "payerMessage": "Medical fee",
                "payeeNote": "Medical"
                },
        })
        .done(function(data) {
            alert("success");
        })
        .fail(function(err) {
            alert("error: " + err.message);
        });
    }
</script>
<script type="text/javascript" src="js/mdb.min.js"></script>
    
</body>
</html>

