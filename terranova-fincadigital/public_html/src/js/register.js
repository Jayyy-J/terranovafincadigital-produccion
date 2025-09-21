// register.js: Lógica para el formulario de registro.

document.addEventListener('DOMContentLoaded', () => {
    const registerForm = document.getElementById('register-form');
    const errorMessageDiv = document.getElementById('error-message');

    if (!registerForm) {
        return; // Salir si el formulario no existe en la página actual
    }

    registerForm.addEventListener('submit', async (event) => {
        event.preventDefault(); // Prevenir el envío tradicional del formulario

        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm-password').value;

        // Limpiar mensajes de error previos
        errorMessageDiv.style.display = 'none';
        errorMessageDiv.textContent = '';

        // Validación del lado del cliente
        if (password !== confirmPassword) {
            showError("Las contraseñas no coinciden.");
            return;
        }
        if (password.length < 8) {
            showError("La contraseña debe tener al menos 8 caracteres.");
            return;
        }

        const registrationData = {
            email: email,
            password: password
        };

        try {
            const response = await fetch('../api/register.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(registrationData)
            });

            const result = await response.json();

            if (response.ok) {
                // Registro exitoso
                alert('¡Registro exitoso! Serás redirigido a la página de inicio de sesión.');
                window.location.href = 'login.html';
            } else {
                // Error en el registro
                showError(result.message || 'Ocurrió un error desconocido.');
            }
        } catch (error) {
            console.error('Error en la solicitud de registro:', error);
            showError('No se pudo conectar con el servidor. Inténtalo de nuevo más tarde.');
        }
    });

    function showError(message) {
        errorMessageDiv.textContent = message;
        errorMessageDiv.style.display = 'block';
    }
});
