CREATE TABLE IF NOT EXISTS devoluciones_ventas (
  id INT NOT NULL AUTO_INCREMENT,
  id_folio INT NOT NULL,
  folio INT UNSIGNED NOT NULL,
  id_registro_pedido INT NOT NULL,
  codigo VARCHAR(50) NOT NULL,
  producto VARCHAR(250) NOT NULL,
  cantidad INT UNSIGNED NOT NULL,
  precio_venta DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  monto_devolver DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  motivo VARCHAR(255) NULL,
  created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_devoluciones_folio (folio),
  KEY idx_devoluciones_id_folio (id_folio),
  KEY idx_devoluciones_registro (id_registro_pedido),
  KEY idx_devoluciones_codigo (codigo),
  CONSTRAINT fk_devoluciones_folios
    FOREIGN KEY (id_folio) REFERENCES folios(id)
    ON DELETE CASCADE,
  CONSTRAINT fk_devoluciones_registro_pedidos
    FOREIGN KEY (id_registro_pedido) REFERENCES registro_pedidos(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
