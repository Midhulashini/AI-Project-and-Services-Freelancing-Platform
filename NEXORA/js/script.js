// Freelancer Password Validation

const freelancerForm = document.getElementById("freelancerForm");

if (freelancerForm) {

    freelancerForm.addEventListener("submit", function(event) {

        const password = document.getElementById("password").value;
        const confirmPassword = document.getElementById("confirmPassword").value;

        if (password !== confirmPassword) {

            event.preventDefault();

            alert("Passwords do not match. Please try again.");

        }

    });

}
// Client Password Validation

const clientForm = document.getElementById("clientForm");

if (clientForm) {

    clientForm.addEventListener("submit", function(event) {

        const password = document.getElementById("clientPassword").value;
        const confirmPassword = document.getElementById("clientConfirmPassword").value;

        if (password !== confirmPassword) {

            event.preventDefault();

            alert("Passwords do not match. Please try again.");

        }

    });


}

//connecting freelancer registration
document.addEventListener("DOMContentLoaded", function () {

    const freelancerForm =
        document.getElementById("freelancerForm");

    if (freelancerForm) {

        freelancerForm.addEventListener("submit", async function (e) {

            e.preventDefault();

            const password =
                document.getElementById("password").value;

            const confirmPassword =
                document.getElementById("confirmPassword").value;

            if (password !== confirmPassword) {

                alert("Passwords do not match!");

                return;

            }


            const userData = {

                role: "Freelancer",

                name: document.getElementById("fullName").value,

                email: document.getElementById("email").value,

                phone: document.getElementById("phone").value,

                password: password,

                experience:
                    document.getElementById("experience").value,

                portfolio:
                    document.getElementById("portfolio").value

            };


            try {

                const response = await fetch(
                    "backend/auth/register.php",
                    {
                        method: "POST",

                        headers: {
                            "Content-Type": "application/json"
                        },

                        body: JSON.stringify(userData)
                    }
                );


                const result = await response.json();

                alert(result.message);

                if (result.success) {

                    window.location.href = "login.html";

                }

            } catch (error) {

                console.error(error);

                alert("Unable to connect to the server.");

            }

        });

    }

});


//connecting client registration
//const clientForm = document.getElementById("clientForm");

if (clientForm) {

    clientForm.addEventListener("submit", async function (e) {

        e.preventDefault();

        const password =
            document.getElementById("clientPassword").value;

        const confirmPassword =
            document.getElementById("clientConfirmPassword").value;


        if (password !== confirmPassword) {

            alert("Passwords do not match!");

            return;

        }


        const userData = {

            role: "Client",

            name: document.getElementById("clientName").value,

            email: document.getElementById("clientEmail").value,

            phone: document.getElementById("clientPhone").value,

            password: password,

            companyName:
                document.getElementById("companyName").value

        };


        try {

            const response = await fetch(
                "backend/auth/register.php",
                {
                    method: "POST",

                    headers: {
                        "Content-Type": "application/json"
                    },

                    body: JSON.stringify(userData)
                }
            );


            const result = await response.json();

            alert(result.message);

            if (result.success) {

                window.location.href = "login.html";

            }

        } catch (error) {

            console.error(error);

            alert("Unable to connect to the server.");

        }

    });

}

//connecting login
const loginForm = document.getElementById("loginForm");

if (loginForm) {

    loginForm.addEventListener("submit", async function (e) {

        e.preventDefault();


        const userData = {

            email: document.getElementById("email").value,

            password: document.getElementById("password").value

        };


        try {

            const response = await fetch(
                "backend/auth/login.php",
                {
                    method: "POST",

                    headers: {
                        "Content-Type": "application/json"
                    },

                    body: JSON.stringify(userData)
                }
            );


            const result = await response.json();

            if (result.success) {

                alert(result.message);

                window.location.href = result.redirect;

            } else {

                alert(result.message);

            }

        } catch (error) {

            console.error(error);

            alert("Unable to connect to the server.");

        }

    });

}