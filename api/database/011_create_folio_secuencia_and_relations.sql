CREATE TABLE IF NOT EXISTS folios_consecutivo (
  id TINYINT UNSIGNED NOT NULL,
  ultimo_folio INT UNSIGNED NOT NULL DEFAULT 0,
  updated TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO folios_consecutivo (id, ultimo_folio)
SELECT 1, GREATEST(
  COALESCE((SELECT MAX(folio) FROM folios), 0),
  COALESCE((SELECT MAX(folio) FROM registro_pedidos), 0),
  COALESCE((SELECT MAX(folio) FROM ticket_pagos), 0),
  COALESCE((
    SELECT AUTO_INCREMENT - 1
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'folios'
  ), 0)
)
ON DUPLICATE KEY UPDATE
  ultimo_folio = GREATEST(ultimo_folio, VALUES(ultimo_folio));

ALTER TABLE folios
  ADD COLUMN id_cliente INT UNSIGNED NULL AFTER id_ticket,
  ADD COLUMN nombre_ticket VARCHAR(150) NULL AFTER id_cliente,
  ADD KEY idx_folios_cliente (id_cliente);

ALTER TABLE ticket_pagos
  ADD CONSTRAINT fk_ticket_pagos_folios
    FOREIGN KEY (id_folio) REFERENCES folios(id)
    ON DELETE SET NULL;
