document.addEventListener("DOMContentLoaded", async () => {

    const user = await requirePage("Freelancer");
    if (!user) return;

    const form = document.getElementById("ms-skill-form");
    const skillSelect = document.getElementById("ms-name");
    const levelSelect = document.getElementById("ms-level");
    const experienceInput = document.getElementById("ms-experience");
    const skillsList = document.getElementById("ms-skills-list");
    const searchInput = document.getElementById("ms-search");

    let skills = [];
    let editingSkillID = null;

    // Safely display text
    function escapeHTML(value) {
        return String(value ?? "").replace(/[&<>"']/g, character => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        })[character]);
    }

    // Load all available skills for the dropdown
    async function loadSkillOptions() {

        const result = await api("freelancer/skill-options.php");

        if (!result.success) {
            alert(result.message);
            skillSelect.innerHTML =
                '<option value="">Unable to load skills</option>';
            return false;
        }

        skillSelect.innerHTML =
            '<option value="">Select Skill</option>';

        result.data.forEach(skill => {

            const option = document.createElement("option");

            option.value = skill.SkillID;
            option.textContent = skill.SkillName;

            skillSelect.appendChild(option);

        });

        return true;
    }

    // Load skills belonging to this freelancer
    async function loadSkills() {

        const result = await api("freelancer/skills.php");

        if (!result.success) {
            alert(result.message);
            return;
        }

        skills = result.data || [];

        displaySkills();
    }

    // Calculate proficiency progress
    function getProgress(level) {

        const levels = {
            "Beginner": 25,
            "Intermediate": 50,
            "Advanced": 75,
            "Expert": 100
        };

        return levels[level] || 0;
    }

    // Update statistics
    function updateStats() {

        document.getElementById("ms-total").textContent =
            skills.length;

        const advancedCount = skills.filter(skill =>
            skill.ProficiencyLevel === "Advanced" ||
            skill.ProficiencyLevel === "Expert"
        ).length;

        document.getElementById("ms-advanced").textContent =
            advancedCount;

        const categories = new Set(
            skills.map(skill => skill.Distribution)
        );

        document.getElementById("ms-categories").textContent =
            categories.size;
    }

    // Display database skills
    function displaySkills() {

        const searchValue = searchInput.value.toLowerCase();

        const filteredSkills = skills.filter(skill =>
            String(skill.SkillName).toLowerCase().includes(searchValue) ||
            String(skill.Distribution).toLowerCase().includes(searchValue)
        );

        skillsList.innerHTML = "";

        if (filteredSkills.length === 0) {

            skillsList.innerHTML =
                '<p class="ms-empty">No skills found.</p>';

            updateStats();
            return;
        }

        filteredSkills.forEach(skill => {

            const card = document.createElement("div");

            card.className = "ms-skill-card";

            card.innerHTML = `
                <h3>${escapeHTML(skill.SkillName)}</h3>

                <span class="ms-category">
                    ${escapeHTML(skill.Distribution)}
                </span>

                <p class="ms-level">
                    Proficiency:
                    <strong>${escapeHTML(skill.ProficiencyLevel)}</strong>
                </p>

                <p class="ms-level">
                    Experience: ${Number(skill.ExperienceYears) || 0} year(s)
                </p>

                <div class="ms-progress">
                    <span style="width:${getProgress(skill.ProficiencyLevel)}%"></span>
                </div>

                <div class="ms-card-actions">
                    <button type="button" class="ms-edit"
                        data-action="edit" data-id="${skill.SkillID}">
                        Edit
                    </button>

                    <button type="button" class="ms-delete"
                        data-action="delete" data-id="${skill.SkillID}">
                        Delete
                    </button>
                </div>
            `;

            skillsList.appendChild(card);

        });

        updateStats();
    }

    // Add or update a skill
    form.addEventListener("submit", async event => {

        event.preventDefault();

        const skillID = Number(skillSelect.value);
        const level = levelSelect.value;
        const experience = Number(experienceInput.value || 0);

        if (!skillID || !level || !Number.isInteger(experience) ||
            experience < 0 || experience > 60) {

            alert("Please enter valid skill information.");
            return;
        }

        const isEditing = editingSkillID !== null;

        const result = await api(
            "freelancer/skills.php",
            isEditing ? "PUT" : "POST",
            {
                skillID: isEditing ? editingSkillID : skillID,
                level: level,
                experience: experience
            }
        );

        if (!result.success) {
            alert(result.message);
            return;
        }

        alert(result.message);

        resetForm();
        await loadSkills();

    });

    // Edit or delete buttons
    skillsList.addEventListener("click", async event => {

        const button = event.target.closest("button[data-action]");

        if (!button) return;

        const skillID = Number(button.dataset.id);

        const skill = skills.find(item =>
            Number(item.SkillID) === skillID
        );

        if (!skill) return;

        if (button.dataset.action === "edit") {

            editingSkillID = skillID;

            skillSelect.value = skillID;
            skillSelect.disabled = true;

            levelSelect.value = skill.ProficiencyLevel;
            experienceInput.value = skill.ExperienceYears;

            document.getElementById("ms-form-title").textContent =
                "Edit Skill";

            document.getElementById("ms-submit").textContent =
                "Update Skill";

            window.scrollTo({
                top: 0,
                behavior: "smooth"
            });

        }

        if (button.dataset.action === "delete") {

            if (!confirm("Are you sure you want to delete this skill?")) {
                return;
            }

            const result = await api(
                "freelancer/skills.php",
                "DELETE",
                { skillID: skillID }
            );

            if (!result.success) {
                alert(result.message);
                return;
            }

            alert(result.message);

            if (editingSkillID === skillID) {
                resetForm();
            }

            await loadSkills();

        }

    });

    // Reset the form
    function resetForm() {

        form.reset();

        editingSkillID = null;

        skillSelect.disabled = false;

        document.getElementById("ms-form-title").textContent =
            "Add New Skill";

        document.getElementById("ms-submit").textContent =
            "Add Skill";

    }

    // Search skills
    searchInput.addEventListener("input", displaySkills);

    // Initial loading
    const optionsLoaded = await loadSkillOptions();

    if (optionsLoaded) {
        await loadSkills();
    }

});
