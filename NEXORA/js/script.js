
// NEXORA FORM CONNECTIONS

document.addEventListener("DOMContentLoaded", function () {

    // FREELANCER REGISTRATION

    const freelancerForm = document.getElementById("freelancerForm");

    if (freelancerForm) {

        freelancerForm.addEventListener("submit", async function (e) {

            e.preventDefault();

            const password = document.getElementById("password").value;
            const confirmPassword = document.getElementById("confirmPassword").value;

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
                experience: document.getElementById("experience").value,
                portfolio: document.getElementById("portfolio").value
            };

            const result = await api("auth/register.php", "POST", userData);

            alert(result.message);

            if (result.success) {
                window.location.href = "login.html";
            }

        });

    }


    // CLIENT REGISTRATION

    const clientForm = document.getElementById("clientForm");

    if (clientForm) {

        clientForm.addEventListener("submit", async function (e) {

            e.preventDefault();

            const password = document.getElementById("clientPassword").value;
            const confirmPassword = document.getElementById("clientConfirmPassword").value;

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
                companyName: document.getElementById("companyName").value
            };

            const result = await api("auth/register.php", "POST", userData);

            alert(result.message);

            if (result.success) {
                window.location.href = "login.html";
            }

        });

    }


    // LOGIN

    const loginForm = document.getElementById("loginForm");

    if (loginForm) {

        loginForm.addEventListener("submit", async function (e) {

            e.preventDefault();

            const userData = {
                email: document.getElementById("email").value,
                password: document.getElementById("password").value
            };

            const result = await api("auth/login.php", "POST", userData);

            if (result.success) {

                alert(result.message);

                window.location.href = result.redirect;

            } else {

                alert(result.message);

            }

        });

    }

});
