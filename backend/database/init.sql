SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

CREATE DATABASE IF NOT EXISTS productos_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE productos_db;

CREATE TABLE IF NOT EXISTS productos (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nombre      VARCHAR(255)  NOT NULL,
    descripcion TEXT          NOT NULL,
    precio      DECIMAL(10,2) NOT NULL,
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO productos (nombre, descripcion, precio) VALUES
('Vaca Holando-Argentina',
 'Vaca lechera de alta producción, 5 años, 650 kg, apta para tambo.',
  1850000.00),
('Toro Angus Negro',
 'Toro reproductor Angus Negro, 4 años, 900 kg, genética certificada.',
  3200000.00),
('Vaca Jersey',
 'Vaca Jersey, 3 años, 450 kg, excelente tenor graso en leche.',
  1650000.00),
('Toro Hereford',
 'Toro Hereford, 5 años, 950 kg, buen desarrollo muscular y rusticidad.',
  2950000.00),
('Vaca Brahman',
 'Vaca Brahman, 4 años, 550 kg, adaptada a climas cálidos.',
  1720000.00),
('Toro Brangus',
 'Toro Brangus, 3 años, 880 kg, cruza Angus-Brahman, buena adaptación.',
  3100000.00),
('Vaquillona Braford',
 'Vaquillona Braford, 2 años, 380 kg, preñada, excelente genética.',
  1450000.00),
('Ternero Aberdeen Angus',
 'Ternero Aberdeen Angus, 8 meses, 220 kg, destete reciente.',
  780000.00);
