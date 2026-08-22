CREATE TABLE IF NOT EXISTS pedidos (
  id INT NOT NULL AUTO_INCREMENT,
  folio_pedido INT UNSIGNED NULL,
  tipo_pedido ENUM('tienda', 'cliente') NOT NULL,
  id_cliente INT UNSIGNED NULL,
  nombre_cliente VARCHAR(150) NULL,
  observaciones TEXT NULL,
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_subida DATETIME NULL,
  estatus_proceso ENUM('Preparando', 'procesado pero no subido', 'procesado y subido') NOT NULL DEFAULT 'Preparando',
  created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pedidos_folio_pedido (folio_pedido),
  KEY idx_pedidos_cliente (id_cliente),
  KEY idx_pedidos_tipo (tipo_pedido),
  KEY idx_pedidos_fecha_creacion (fecha_creacion),
  KEY idx_pedidos_estatus (estatus_proceso),
  CONSTRAINT fk_pedidos_clientes
    FOREIGN KEY (id_cliente) REFERENCES clientes(id)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
