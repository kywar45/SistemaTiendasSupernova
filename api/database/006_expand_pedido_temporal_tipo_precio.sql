ALTER TABLE pedido_temporal
  MODIFY tipo_precio ENUM('unidad', 'mayoreo', 'caja', 'oferta', 'oferta_general', 'oferta_especial', 'costo')
  NOT NULL DEFAULT 'unidad';
