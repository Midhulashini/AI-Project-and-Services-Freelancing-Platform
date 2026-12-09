
document.addEventListener("DOMContentLoaded", async () => {
    // Check freelancer login
    const user = await requirePage("Freelancer");
    if (!user) return;

    // HTML elements
    const form = document.getElementById("sv-form");
    const formTitle = document.getElementById("sv-form-title");
    const submitButton = document.getElementById("sv-submit");

    const categorySelect = document.getElementById("sv-category");
    const nameInput = document.getElementById("sv-name");
    const descriptionInput = document.getElementById("sv-description");
    const priceInput = document.getElementById("sv-price");
    const deliveryInput = document.getElementById("sv-delivery");

    const servicesList = document.getElementById("sv-services-list");
    const searchInput = document.getElementById("sv-search");

    // Store services from database
    let services = [];
    let editingServiceID = null;

    // Check whether a service is active
    function isActive(service) {
        return service.IsActive === true ||
               service.IsActive === 1 ||
               service.IsActive === "1";
    }

    // Escape text before displaying it in HTML
    function escapeHTML(value) {
        const div = document.createElement("div");
        div.textContent = value ?? "";
        return div.innerHTML;
    }

    // Load service categories from database
    async function loadServiceOptions() {
        const result = await api("freelancer/service-options.php");

        if (!result.success) {
            categorySelect.innerHTML =
                '<option value="">Unable to load categories</option>';
            alert(result.message || "Unable to load service categories.");
            return;
        }

        categorySelect.innerHTML =
            '<option value="">Select a category</option>';

        (result.data || []).forEach(service => {
            const option = document.createElement("option");
            option.value = service.ServiceID;
            option.textContent = service.ServiceName;
            categorySelect.appendChild(option);
        });
    }

    // Load freelancer services from database
    async function loadServices() {
        const result = await api("freelancer/services.php");

        if (!result.success) {
            servicesList.innerHTML =
                "<p>Unable to load your services.</p>";
            alert(result.message || "Unable to load services.");
            return;
        }

        services = result.data || [];
        displayServices();
        updateStats();
    }

    // Update statistics
    function updateStats() {
        const total = services.length;
        const active = services.filter(isActive).length;

        const average = total > 0
            ? services.reduce(
                (sum, service) => sum + Number(service.StartingPrice || 0),
                0
            ) / total
            : 0;

        document.getElementById("sv-total").textContent = total;
        document.getElementById("sv-active").textContent = active;
        document.getElementById("sv-average").textContent =
            "Rs. " + average.toLocaleString("en-US", {
                maximumFractionDigits: 2
            });
    }

    // Display services
    function displayServices() {
        const searchText = searchInput.value.toLowerCase().trim();

        const filteredServices = services.filter(service => {
            return (
                String(service.ServiceTitle || "").toLowerCase().includes(searchText) ||
                String(service.ServiceName || "").toLowerCase().includes(searchText) ||
                String(service.Description || "").toLowerCase().includes(searchText)
            );
        });

        if (filteredServices.length === 0) {
            servicesList.innerHTML =
                "<p>No services found.</p>";
            return;
        }

        servicesList.innerHTML = filteredServices.map(service => {
            const active = isActive(service);

            return `
                <div class="service-card">
                    <div class="service-header">
                        <div>
                            <h3>${escapeHTML(service.ServiceTitle)}</h3>
                            <p>${escapeHTML(service.ServiceName)}</p>
                        </div>

                        <span class="service-status">
                            ${active ? "Active" : "Inactive"}
                        </span>
                    </div>

                    <p>${escapeHTML(service.Description)}</p>

                    <p>
                        <strong>Starting Price:</strong>
                        Rs. ${Number(service.StartingPrice || 0).toLocaleString("en-US")}
                    </p>

                    <p>
                        <strong>Delivery:</strong>
                        ${Number(service.DeliveryDays || 0)} days
                    </p>

                    <div class="service-actions">
                        <button type="button"
                            class="edit-service"
                            data-id="${Number(service.ServiceID)}">
                            Edit
                        </button>

                        <button type="button"
                            class="delete-service"
                            data-id="${Number(service.ServiceID)}">
                            Delete
                        </button>
                    </div>
                </div>
            `;
        }).join("");
    }

    // Reset form
    function resetForm() {
        form.reset();
        editingServiceID = null;

        categorySelect.disabled = false;

        formTitle.textContent = "Add New Service";
        submitButton.textContent = "Add Service";
    }

    // Add or update service
    form.addEventListener("submit", async event => {
        event.preventDefault();

        const serviceID = editingServiceID || categorySelect.value;

        if (!serviceID) {
            alert("Please select a service category.");
            return;
        }

        const body = {
            serviceID: Number(serviceID),
            title: nameInput.value.trim(),
            description: descriptionInput.value.trim(),
            price: Number(priceInput.value),
            delivery: Number(deliveryInput.value),
            isActive: true
        };

        const method = editingServiceID ? "PUT" : "POST";

        submitButton.disabled = true;
        submitButton.textContent = "Saving...";

        const result = await api(
            "freelancer/services.php",
            method,
            body
        );

        submitButton.disabled = false;
        submitButton.textContent = editingServiceID
            ? "Update Service"
            : "Add Service";

        if (!result.success) {
            alert(result.message || "Unable to save service.");
            return;
        }

        alert(result.message || "Service saved successfully.");

        resetForm();
        await loadServices();
    });

    // Edit or delete buttons
    servicesList.addEventListener("click", async event => {
        const editButton = event.target.closest(".edit-service");
        const deleteButton = event.target.closest(".delete-service");

        // Edit service
        if (editButton) {
            const serviceID = Number(editButton.dataset.id);

            const service = services.find(
                item => Number(item.ServiceID) === serviceID
            );

            if (!service) return;

            editingServiceID = serviceID;

            categorySelect.value = serviceID;
            categorySelect.disabled = true;

            nameInput.value = service.ServiceTitle || "";
            descriptionInput.value = service.Description || "";
            priceInput.value = service.StartingPrice || "";
            deliveryInput.value = service.DeliveryDays || "";

            formTitle.textContent = "Edit Service";
            submitButton.textContent = "Update Service";

            form.scrollIntoView({
                behavior: "smooth",
                block: "start"
            });

            return;
        }

        // Delete service
        if (deleteButton) {
            const serviceID = Number(deleteButton.dataset.id);

            if (!confirm("Are you sure you want to delete this service?")) {
                return;
            }

            const result = await api(
                "freelancer/services.php",
                "DELETE",
                { serviceID }
            );

            if (!result.success) {
                alert(result.message || "Unable to delete service.");
                return;
            }

            alert(result.message || "Service deleted successfully.");

            await loadServices();
        }
    });

    // Search services
    searchInput.addEventListener("input", displayServices);

    // Load database information
    await loadServiceOptions();
    await loadServices();
});
