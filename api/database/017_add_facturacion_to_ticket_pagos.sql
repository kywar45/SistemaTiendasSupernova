ALTER TABLE ticket_pagos
  ADD COLUMN facturacion_porcentaje DECIMAL(5,2) NULL AFTER monto,
  ADD COLUMN facturacion_impuesto DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER facturacion_porcentaje;
