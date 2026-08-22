CREATE TABLE IF NOT EXISTS configuracion_tienda (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code_tienda VARCHAR(80) NOT NULL,
  identificador VARCHAR(120) NULL,
  nombre_tienda VARCHAR(180) NOT NULL,
  direccion_tienda VARCHAR(255) NULL,
  contact_tienda VARCHAR(120) NULL,
  phone_tienda VARCHAR(40) NULL,
  rfc_tienda VARCHAR(20) NULL,
  responsable VARCHAR(120) NULL,
  usuario VARCHAR(120) NOT NULL,
  password VARCHAR(255) NOT NULL,
  created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_configuracion_tienda_code (code_tienda),
  KEY idx_configuracion_tienda_usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
