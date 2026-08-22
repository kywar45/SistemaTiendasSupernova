CREATE TABLE IF NOT EXISTS ticket_pagos (
  id INT NOT NULL AUTO_INCREMENT,
  id_ticket INT UNSIGNED NULL,
  id_folio INT NULL,
  folio INT UNSIGNED NULL,
  tipo_pago VARCHAR(80) NOT NULL,
  id_banco INT NULL,
  id_cuenta INT NULL,
  descripcion VARCHAR(255) NULL,
  monto DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ticket_pagos_ticket (id_ticket),
  KEY idx_ticket_pagos_id_folio (id_folio),
  KEY idx_ticket_pagos_folio (folio),
  KEY idx_ticket_pagos_banco (id_banco),
  KEY idx_ticket_pagos_cuenta (id_cuenta),
  CONSTRAINT fk_ticket_pagos_tickets
    FOREIGN KEY (id_ticket) REFERENCES tickets(id)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
