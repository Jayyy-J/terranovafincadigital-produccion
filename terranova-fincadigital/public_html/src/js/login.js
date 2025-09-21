// login.js: Lógica para el formulario de inicio de sesión.

document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('login-form');
    const errorMessageDiv = document.getElementById('error-message');

    if (!loginForm) {
        return; // Salir si el formulario no se encuentra
    }

    loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;

        errorMessageDiv.style.display = 'none';
        errorMessageDiv.textContent = '';

        if (!email || !password) {
            showError("Por favor, introduce tu email y contraseña.");
            return;
        }

        const loginData = {
            email: email,
            password: password
        };

        try {
            const response = await fetch('../api/login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(loginData)
            });

            const result = await response.json();

            if (response.ok) {
                // Inicio de sesión exitoso
                localStorage.setItem('token', result.token);
                localStorage.setItem('user_email', email); // Guardar email para mostrarlo si es necesario
                window.location.href = 'dashboard.html';
            } else {
                // Error en el inicio de sesión
                showError(result.message || 'Error al iniciar sesión.');
            }

        } catch (error) {
            console.error('Error en la solicitud de inicio de sesión:', error);
            showError('No se pudo conectar con el servidor.');
        }
    });

    function showError(message) {
        errorMessageDiv.textContent = message;
        errorMessageDiv.style.display = 'block';
    }
});
