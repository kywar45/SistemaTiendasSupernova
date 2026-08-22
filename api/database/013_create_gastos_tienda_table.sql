CREATE TABLE IF NOT EXISTS gastos_tienda (
  id INT NOT NULL AUTO_INCREMENT,
  fecha DATE NOT NULL,
  tipo ENUM('Alimentos', 'Nomina', 'Repuestos', 'CFE', 'Telmex', 'Renta', 'Otros') NOT NULL,
  descripcion VARCHAR(255) NULL,
  monto DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_gastos_tienda_fecha (fecha),
  KEY idx_gastos_tienda_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
