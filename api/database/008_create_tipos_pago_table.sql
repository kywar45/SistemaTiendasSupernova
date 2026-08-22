CREATE TABLE IF NOT EXISTS tipos_pago (
  id INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(80) NOT NULL,
  icon VARCHAR(60) NOT NULL DEFAULT 'payments',
  requiere_cuenta TINYINT(1) NOT NULL DEFAULT 0,
  requiere_descripcion TINYINT(1) NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tipos_pago_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO tipos_pago (nombre, icon, requiere_cuenta, requiere_descripcion) VALUES
('Efectivo', 'payments', 0, 0),
('Tarjeta', 'credit_card', 1, 0),
('Transferencia', 'account_balance', 1, 0),
('Deposito', 'account_balance_wallet', 1, 0),
('Otras cuentas', 'edit_note', 0, 1);

ALTER TABLE ticket_pagos
  MODIFY tipo_pago VARCHAR(80) NOT NULL;
