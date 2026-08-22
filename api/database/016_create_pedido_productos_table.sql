CREATE TABLE IF NOT EXISTS pedido_productos (
  id INT NOT NULL AUTO_INCREMENT,
  id_pedido INT NOT NULL,
  id_producto INT UNSIGNED NULL,
  codigo VARCHAR(50) NOT NULL,
  nombre VARCHAR(250) NOT NULL,
  cantidad INT UNSIGNED NOT NULL DEFAULT 1,
  notas VARCHAR(255) NULL,
  created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pedido_productos_pedido_codigo (id_pedido, codigo),
  KEY idx_pedido_productos_pedido (id_pedido),
  KEY idx_pedido_productos_producto (id_producto),
  KEY idx_pedido_productos_codigo (codigo),
  CONSTRAINT fk_pedido_productos_pedidos
    FOREIGN KEY (id_pedido) REFERENCES pedidos(id)
    ON DELETE CASCADE,
  CONSTRAINT fk_pedido_productos_productos
    FOREIGN KEY (id_producto) REFERENCES productos(id)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
