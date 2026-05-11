document.addEventListener("DOMContentLoaded", function () {

    const saveBtn = document.getElementById("saveReferralBtn");

    saveBtn.addEventListener("click", function () {

        let form = document.getElementById("referralForm");

        let formData = new FormData(form);

        fetch("../transfert/api/insert_referral.php", {

            method: "POST",
            body: formData

        })

        .then(response => response.json())

        .then(data => {

            let alertBox = document.getElementById("referralAlert");

            alertBox.classList.remove("d-none");

            if (data.status === "success") {

                alertBox.className = "alert alert-success";
                alertBox.innerHTML = data.message;

                form.reset();

            } else {

                alertBox.className = "alert alert-danger";

                if (data.errors) {

                    alertBox.innerHTML = data.errors.join("<br>");

                } else {

                    alertBox.innerHTML = data.message;
                }
            }

        })

        .catch(error => {

            let alertBox = document.getElementById("referralAlert");

            alertBox.className = "alert alert-danger";
            alertBox.classList.remove("d-none");

            alertBox.innerHTML = "Something went wrong";

            console.log(error);

        });

    });

});