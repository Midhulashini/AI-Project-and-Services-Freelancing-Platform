document.addEventListener("DOMContentLoaded", async () => {

    
    if (!window.location.pathname.endsWith("my-skills.html")) return;
    const user = await requirePage("Freelancer");

    if (!user) return;

    const result = await api("freelancer/skills.php");

    if (!result.success) {
        alert(result.message);
        return;
    }

    const skills = result.data;

    console.log("Freelancer skills:", skills);

});