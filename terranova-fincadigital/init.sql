-- Tabla de Usuarios
CREATE TABLE users (
    user_id VARCHAR(36) PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Fincas
CREATE TABLE farms (
    farm_id VARCHAR(36) PRIMARY KEY,
    user_id VARCHAR(36) NOT NULL,
    farm_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Tabla de Animales (Módulo de Ganadería)
CREATE TABLE animals (
    animal_id VARCHAR(36) PRIMARY KEY,
    farm_id VARCHAR(36) NOT NULL,
    animal_code VARCHAR(100) NOT NULL,
    breed VARCHAR(100),
    birth_date DATE,
    weight_kg DECIMAL(7, 2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farm_id) REFERENCES farms(farm_id) ON DELETE CASCADE,
    UNIQUE(farm_id, animal_code)
);

-- Tabla de Lotes (Módulo de Agricultura)
CREATE TABLE lots (
    lot_id VARCHAR(36) PRIMARY KEY,
    farm_id VARCHAR(36) NOT NULL,
    lot_name VARCHAR(100) NOT NULL,
    area_hectares DECIMAL(10, 4),
    crop_type VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farm_id) REFERENCES farms(farm_id) ON DELETE CASCADE,
    UNIQUE(farm_id, lot_name)
);
