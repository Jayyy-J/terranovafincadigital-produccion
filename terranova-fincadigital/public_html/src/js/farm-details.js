// farm-details.js: Lógica para la página de detalles de la finca.

document.addEventListener('DOMContentLoaded', () => {
    // auth.js ya ha verificado la autenticación.

    const urlParams = new URLSearchParams(window.location.search);
    const farmId = urlParams.get('id');
    const farmName = urlParams.get('name');

    const farmNameHeader = document.getElementById('farm-name-header');
    const animalsListDiv = document.getElementById('animals-list');
    const lotsListDiv = document.getElementById('lots-list');
    const addAnimalForm = document.getElementById('add-animal-form');
    const addLotForm = document.getElementById('add-lot-form');
    const animalErrorDiv = document.getElementById('animal-error-message');
    const lotErrorDiv = document.getElementById('lot-error-message');

    if (!farmId) {
        alert("No se ha especificado una finca.");
        window.location.href = 'dashboard.html';
        return;
    }

    farmNameHeader.textContent = `Finca: ${decodeURIComponent(farmName || 'Detalles')}`;

    // Cargar datos iniciales
    loadAnimals();
    loadLots();

    // Manejar formularios
    addAnimalForm.addEventListener('submit', handleAddAnimal);
    addLotForm.addEventListener('submit', handleAddLot);

    // --- ANIMALES ---
    async function loadAnimals() {
        animalsListDiv.innerHTML = '<p>Cargando animales...</p>';
        try {
            const response = await fetch(`../api/animals.php?farm_id=${farmId}`, {
                headers: getAuthHeaders()
            });
            const animals = await response.json();
            if (response.ok) {
                displayAnimals(animals);
            } else {
                throw new Error(animals.message || 'Error al cargar animales');
            }
        } catch (error) {
            animalsListDiv.innerHTML = `<p class="error-message" style="display:block;">${error.message}</p>`;
        }
    }

    function displayAnimals(animals) {
        animalsListDiv.innerHTML = '';
        if (animals.length === 0) {
            animalsListDiv.innerHTML = '<p>No hay animales registrados en esta finca.</p>';
            return;
        }
        animals.forEach(animal => {
            const card = document.createElement('div');
            card.className = 'card';
            card.innerHTML = `
                <h3>${animal.animal_code}</h3>
                <p><strong>Raza:</strong> ${animal.breed || 'No especificada'}</p>
                <p><strong>Nacimiento:</strong> ${animal.birth_date ? new Date(animal.birth_date).toLocaleDateString() : 'No especificada'}</p>
                <p><strong>Peso:</strong> ${animal.weight_kg ? animal.weight_kg + ' kg' : 'No especificado'}</p>
            `;
            animalsListDiv.appendChild(card);
        });
    }

    async function handleAddAnimal(event) {
        event.preventDefault();
        const animalData = {
            farm_id: farmId,
            animal_code: document.getElementById('animal-code').value,
            breed: document.getElementById('animal-breed').value,
            birth_date: document.getElementById('animal-birth-date').value,
            weight_kg: document.getElementById('animal-weight').value
        };

        showError('', animalErrorDiv); // Clear previous errors

        try {
            const response = await fetch('../api/animals.php', {
                method: 'POST',
                headers: getAuthHeaders(),
                body: JSON.stringify(animalData)
            });
            const result = await response.json();
            if (response.ok) {
                addAnimalForm.reset();
                loadAnimals();
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            showError(error.message, animalErrorDiv);
        }
    }

    // --- LOTES ---
    async function loadLots() {
        lotsListDiv.innerHTML = '<p>Cargando lotes...</p>';
        try {
            const response = await fetch(`../api/lots.php?farm_id=${farmId}`, {
                headers: getAuthHeaders()
            });
            const lots = await response.json();
            if (response.ok) {
                displayLots(lots);
            } else {
                throw new Error(lots.message || 'Error al cargar lotes');
            }
        } catch (error) {
            lotsListDiv.innerHTML = `<p class="error-message" style="display:block;">${error.message}</p>`;
        }
    }

    function displayLots(lots) {
        lotsListDiv.innerHTML = '';
        if (lots.length === 0) {
            lotsListDiv.innerHTML = '<p>No hay lotes registrados en esta finca.</p>';
            return;
        }
        lots.forEach(lot => {
            const card = document.createElement('div');
            card.className = 'card';
            card.innerHTML = `
                <h3>${lot.lot_name}</h3>
                <p><strong>Cultivo:</strong> ${lot.crop_type || 'No especificado'}</p>
                <p><strong>Área:</strong> ${lot.area_hectares ? lot.area_hectares + ' ha' : 'No especificada'}</p>
            `;
            lotsListDiv.appendChild(card);
        });
    }

    async function handleAddLot(event) {
        event.preventDefault();
        const lotData = {
            farm_id: farmId,
            lot_name: document.getElementById('lot-name').value,
            area_hectares: document.getElementById('lot-area').value,
            crop_type: document.getElementById('lot-crop-type').value
        };

        showError('', lotErrorDiv);

        try {
            const response = await fetch('../api/lots.php', {
                method: 'POST',
                headers: getAuthHeaders(),
                body: JSON.stringify(lotData)
            });
            const result = await response.json();
            if (response.ok) {
                addLotForm.reset();
                loadLots();
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            showError(error.message, lotErrorDiv);
        }
    }

    function showError(message, element) {
        element.textContent = message;
        element.style.display = message ? 'block' : 'none';
    }
});
