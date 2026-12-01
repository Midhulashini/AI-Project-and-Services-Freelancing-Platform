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