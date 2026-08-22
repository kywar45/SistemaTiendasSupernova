CREATE TABLE IF NOT EXISTS pedido_temporal (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_ticket INT UNSIGNED NOT NULL,
  codigo VARCHAR(50) NOT NULL,
  descripcion VARCHAR(250) NOT NULL,
  cantidad INT UNSIGNED NOT NULL DEFAULT 1,
  precio DECIMAL(12, 2) NOT NULL DEFAULT 0,
  tipo_precio ENUM('unidad', 'mayoreo', 'caja', 'oferta', 'oferta_general', 'oferta_especial', 'costo') NOT NULL DEFAULT 'unidad',
  created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pedido_temporal_ticket_codigo (id_ticket, codigo),
  KEY idx_pedido_temporal_ticket (id_ticket),
  KEY idx_pedido_temporal_codigo (codigo),
  CONSTRAINT fk_pedido_temporal_tickets
    FOREIGN KEY (id_ticket) REFERENCES tickets(id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT fk_pedido_temporal_productos_codigo
    FOREIGN KEY (codigo) REFERENCES productos(codigo)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
