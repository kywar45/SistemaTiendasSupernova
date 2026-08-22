ALTER TABLE pedidos
  ADD COLUMN id_cliente INT UNSIGNED NULL AFTER tipo_pedido,
  ADD KEY idx_pedidos_cliente (id_cliente),
  ADD CONSTRAINT fk_pedidos_clientes
    FOREIGN KEY (id_cliente) REFERENCES clientes(id)
    ON UPDATE CASCADE
    ON DELETE SET NULL;
