// NEXORA API CONNECTION

// Base path of PHP backend
const API_BASE = "backend/";


//MAIN API FUNCTION


async function api(path, method = "GET", body = null) {

    const options = {
        method: method,

        headers: {
            "Accept": "application/json",
            "Content-Type": "application/json"
        },

        // Send PHP session cookie
        credentials: "same-origin"
    };

    // Add request data when available
    if (body !== null) {
        options.body = JSON.stringify(body);
    }

    try {

        const response = await fetch(API_BASE + path, options);

        // Handle unauthorized access
        if (response.status === 401) {

            window.location.href = "login.html";

            return {
                success: false,
                data: null,
                message: "Please log in."
            };
        }

        // Read JSON response
        const result = await response.json();

        // Handle other HTTP errors
        if (!response.ok) {

            return {
                success: false,
                data: null,
                message: result.message || "Request failed."
            };
        }

        return result;

    }

    catch (error) {

        console.error("API Error:", error);

        return {
            success: false,
            data: null,
            message: "Unable to connect to the server."
        };

    }

}


//  PROTECT HTML PAGES
async function requirePage(role = null) {

    const result = await api("auth/me.php");

    // Check login
    if (!result.success || !result.data) {

        window.location.href = "login.html";

        return null;
    }

    // Check user role
    if (role && result.data.role !== role) {

        window.location.href = "login.html";

        return null;
    }

    return result.data;

}


// ESCAPE USER INPUT
function esc(text) {

    const div = document.createElement("div");

    div.textContent = text ?? "";

    return div.innerHTML;

}


// FORMAT CURRENCY


function money(amount) {

    const value = Number(amount);

    if (!Number.isFinite(value)) {
        return "Rs. 0";
    }

    return "Rs. " + value.toLocaleString("en-US");

}


//LOGOUT

async function logout() {

    const result = await api("auth/logout.php", "POST");

    if (result.success) {

        window.location.href = "login.html";

    } else {

        alert(result.message || "Logout failed.");

    }

}
