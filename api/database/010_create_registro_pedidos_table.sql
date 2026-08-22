CREATE TABLE IF NOT EXISTS registro_pedidos (
  id INT NOT NULL AUTO_INCREMENT,
  id_folio INT NOT NULL,
  folio INT UNSIGNED NOT NULL,
  id_ticket INT UNSIGNED NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  codigo VARCHAR(50) NOT NULL,
  producto VARCHAR(250) NOT NULL,
  cantidad INT UNSIGNED NOT NULL,
  costo_venta DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  tipo_precio VARCHAR(40) NOT NULL,
  importe DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_registro_pedidos_folio (folio),
  KEY idx_registro_pedidos_id_folio (id_folio),
  KEY idx_registro_pedidos_ticket (id_ticket),
  KEY idx_registro_pedidos_codigo (codigo),
  KEY idx_registro_pedidos_fecha (fecha),
  CONSTRAINT fk_registro_pedidos_folios
    FOREIGN KEY (id_folio) REFERENCES folios(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
