// Client-Side Validation Helper - Group 5
document.addEventListener("DOMContentLoaded", function () {
    const regForm = document.getElementById("registerForm");
    if (regForm) {
        regForm.addEventListener("submit", function (e) {
            const password = document.getElementById("password").value;
            const confirm = document.getElementById("confirm_password").value;
            if (password.length < 6) {
                e.preventDefault();
                alert("Password must be at least 6 characters long.");
            } else if (password !== confirm) {
                e.preventDefault();
                alert("Passwords do not match.");
            }
        });
    }
});
