// auth.js: Este script se encarga de la lógica de autenticación del lado del cliente.

(function() {
    'use strict';

    const token = localStorage.getItem('token');
    const currentPage = window.location.pathname.split('/').pop();
    const protectedPages = ['dashboard.html', 'farm-details.html'];

    // Si estamos en una página protegida y no hay token, redirigir al login.
    if (protectedPages.includes(currentPage) && !token) {
        window.location.href = 'login.html';
        return; // Detener la ejecución del script
    }

    // Funcionalidad de Logout
    // Se asume que existe un botón con id="logout-btn" en las páginas protegidas.
    const logoutButton = document.getElementById('logout-btn');
    if (logoutButton) {
        logoutButton.addEventListener('click', () => {
            localStorage.removeItem('token');
            localStorage.removeItem('user_email'); // Opcional: limpiar otros datos de usuario
            window.location.href = 'login.html';
        });
    }

})();

/**
 * Función de ayuda para obtener el token de autenticación.
 * Se usará en otros scripts para hacer llamadas a la API.
 * @returns {string|null} El token JWT o null si no existe.
 */
function getAuthToken() {
    return localStorage.getItem('token');
}

/**
 * Función de ayuda para construir los encabezados de autorización.
 * @returns {Headers} Un objeto Headers con el token de autorización.
 */
function getAuthHeaders() {
    const headers = new Headers();
    headers.append('Content-Type', 'application/json');
    const token = getAuthToken();
    if (token) {
        headers.append('Authorization', `Bearer ${token}`);
    }
    return headers;
}
