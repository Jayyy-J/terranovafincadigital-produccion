// dashboard.js: Lógica para el panel de control principal.

document.addEventListener('DOMContentLoaded', () => {
    // auth.js ya se ha ejecutado y ha verificado el token.

    const farmsListDiv = document.getElementById('farms-list');
    const addFarmForm = document.getElementById('add-farm-form');
    const errorMessageDiv = document.getElementById('farm-error-message');

    if (!farmsListDiv || !addFarmForm) {
        console.error("No se encontraron los elementos del DOM necesarios en dashboard.html");
        return;
    }

    // Cargar las fincas del usuario al cargar la página
    loadFarms();

    // Manejar el envío del formulario para añadir una nueva finca
    addFarmForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const farmNameInput = document.getElementById('farm-name');
        const farmName = farmNameInput.value.trim();

        errorMessageDiv.style.display = 'none';

        if (!farmName) {
            showError("El nombre de la finca no puede estar vacío.");
            return;
        }

        try {
            const response = await fetch('../api/farms.php', {
                method: 'POST',
                headers: getAuthHeaders(),
                body: JSON.stringify({ farm_name: farmName })
            });

            const result = await response.json();

            if (response.status === 201) {
                farmNameInput.value = ''; // Limpiar el input
                loadFarms(); // Recargar la lista de fincas
            } else {
                showError(result.message || 'Error al crear la finca.');
            }
        } catch (error) {
            console.error('Error al crear la finca:', error);
            showError('No se pudo conectar al servidor.');
        }
    });

    /**
     * Carga las fincas del usuario desde la API y las muestra en la página.
     */
    async function loadFarms() {
        farmsListDiv.innerHTML = '<p>Cargando fincas...</p>';

        try {
            const response = await fetch('../api/farms.php', {
                method: 'GET',
                headers: getAuthHeaders()
            });

            if (response.status === 401) {
                // Si el token es inválido o expiró, auth.js debería haber redirigido.
                // Esta es una segunda capa de seguridad.
                window.location.href = 'login.html';
                return;
            }

            const farms = await response.json();

            if (response.ok) {
                displayFarms(farms);
            } else {
                farmsListDiv.innerHTML = `<p class="error-message" style="display:block;">${farms.message || 'Error al cargar las fincas.'}</p>`;
            }
        } catch (error) {
            console.error('Error al cargar fincas:', error);
            farmsListDiv.innerHTML = `<p class="error-message" style="display:block;">No se pudo conectar al servidor.</p>`;
        }
    }

    /**
     * Muestra las fincas en el DOM.
     * @param {Array} farms - Un array de objetos de finca.
     */
    function displayFarms(farms) {
        farmsListDiv.innerHTML = ''; // Limpiar la lista
        if (farms.length === 0) {
            farmsListDiv.innerHTML = '<p>No tienes fincas registradas. ¡Añade una para empezar!</p>';
            return;
        }

        farms.forEach(farm => {
            const farmCard = document.createElement('a');
            farmCard.href = `farm-details.html?id=${farm.farm_id}&name=${encodeURIComponent(farm.farm_name)}`;
            farmCard.className = 'card';

            const cardContent = `
                <div class="card-content">
                    <h3>${farm.farm_name}</h3>
                    <p>Registrada el: ${new Date(farm.created_at).toLocaleDateString()}</p>
                </div>
            `;
            farmCard.innerHTML = cardContent;
            farmsListDiv.appendChild(farmCard);
        });
    }

    function showError(message) {
        errorMessageDiv.textContent = message;
        errorMessageDiv.style.display = 'block';
    }
});
