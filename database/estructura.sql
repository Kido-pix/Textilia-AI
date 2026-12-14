CREATE DATABASE IF NOT EXISTS textilia_ai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE textilia_ai;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  usuario VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  rol ENUM('operario','supervisor','planeamiento') NOT NULL,
  proceso_id INT DEFAULT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  descripcion VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fuentes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre_documento VARCHAR(150) NOT NULL,
  referencia VARCHAR(150) DEFAULT NULL,
  fecha DATE DEFAULT NULL,
  version VARCHAR(20) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS responsables (
  id INT AUTO_INCREMENT PRIMARY KEY,
  area VARCHAR(100) NOT NULL,
  rol VARCHAR(100) NOT NULL,
  contacto VARCHAR(100) DEFAULT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS base_conocimientos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  categoria_id INT NOT NULL,
  pregunta TEXT NOT NULL,
  respuesta TEXT NOT NULL,
  palabras_clave TEXT NOT NULL,
  sinonimos TEXT DEFAULT NULL,
  fuente_id INT NOT NULL,
  version VARCHAR(20) DEFAULT NULL,
  fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estado TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_bc_categoria FOREIGN KEY (categoria_id) REFERENCES categorias(id),
  CONSTRAINT fk_bc_fuente FOREIGN KEY (fuente_id) REFERENCES fuentes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pedidos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  cliente VARCHAR(120) NOT NULL DEFAULT 'Textil del Valle',
  nombre_producto VARCHAR(120) NOT NULL DEFAULT 'Prenda Textil',
  descripcion_producto TEXT DEFAULT NULL,
  etapa VARCHAR(100) NOT NULL,
  ubicacion VARCHAR(100) NOT NULL,
  cantidad_productos INT UNSIGNED NOT NULL DEFAULT 0,
  avance TINYINT UNSIGNED NOT NULL DEFAULT 0,
  estado VARCHAR(50) NOT NULL DEFAULT 'En proceso',
  fecha_inicio DATE DEFAULT NULL,
  fecha_entrega DATE DEFAULT NULL,
  verificado_supervisor TINYINT(1) NOT NULL DEFAULT 0,
  ultima_verificacion DATETIME DEFAULT NULL,
  fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_avance CHECK (avance <= 100)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS incidencias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo VARCHAR(100) NOT NULL,
  descripcion TEXT NOT NULL,
  palabras_clave TEXT DEFAULT NULL,
  responsable_id INT NOT NULL,
  prioridad ENUM('baja','media','alta') NOT NULL DEFAULT 'media',
  estado VARCHAR(50) NOT NULL DEFAULT 'Activo',
  fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_inc_responsable FOREIGN KEY (responsable_id) REFERENCES responsables(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS consultas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  pregunta TEXT NOT NULL,
  tipo VARCHAR(30) NOT NULL,
  resultado VARCHAR(30) NOT NULL,
  fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  conocimiento_id INT DEFAULT NULL,
  pedido_id INT DEFAULT NULL,
  respuesta_mostrada TEXT DEFAULT NULL,
  CONSTRAINT fk_con_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  CONSTRAINT fk_con_conocimiento FOREIGN KEY (conocimiento_id) REFERENCES base_conocimientos(id),
  CONSTRAINT fk_con_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS procesos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  orden TINYINT UNSIGNED NOT NULL,
  nombre VARCHAR(100) NOT NULL,
  tipo ENUM('principal','subproceso') NOT NULL DEFAULT 'principal',
  modalidades VARCHAR(255) DEFAULT NULL,
  etapa_anterior VARCHAR(100) DEFAULT NULL,
  etapa_siguiente VARCHAR(100) DEFAULT NULL,
  descripcion TEXT NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pedido_ruta (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT NOT NULL,
  proceso_id INT NOT NULL,
  orden_ruta TINYINT UNSIGNED NOT NULL,
  estado_etapa ENUM('pendiente','en_proceso','detenido','terminado') NOT NULL DEFAULT 'pendiente',
  cantidad_programada INT UNSIGNED NOT NULL DEFAULT 0,
  cantidad_procesada INT UNSIGNED NOT NULL DEFAULT 0,
  area_responsable VARCHAR(100) DEFAULT NULL,
  fecha_inicio_etapa DATETIME DEFAULT NULL,
  fecha_fin_etapa DATETIME DEFAULT NULL,
  observacion VARCHAR(255) DEFAULT NULL,
  UNIQUE KEY uq_pedido_proceso (pedido_id, proceso_id),
  CONSTRAINT fk_pr_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
  CONSTRAINT fk_pr_proceso FOREIGN KEY (proceso_id) REFERENCES procesos(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS operarios_proceso (
  id INT AUTO_INCREMENT PRIMARY KEY,
  proceso_id INT NOT NULL,
  pedido_id INT DEFAULT NULL,
  codigo_operario VARCHAR(20) NOT NULL UNIQUE,
  nombre VARCHAR(100) NOT NULL,
  dni VARCHAR(20) DEFAULT NULL,
  telefono VARCHAR(30) DEFAULT NULL,
  puesto VARCHAR(100) NOT NULL,
  maquina_estacion VARCHAR(100) DEFAULT NULL,
  especialidad VARCHAR(100) DEFAULT NULL,
  turno ENUM('Mañana','Tarde','Noche') NOT NULL DEFAULT 'Mañana',
  unidades_asignadas INT UNSIGNED NOT NULL DEFAULT 0,
  unidades_realizadas INT UNSIGNED NOT NULL DEFAULT 0,
  estado ENUM('En labor','Pausa','Finalizado') NOT NULL DEFAULT 'En labor',
  fecha_ingreso DATE DEFAULT NULL,
  observaciones VARCHAR(255) DEFAULT NULL,
  verificado_supervisor TINYINT(1) NOT NULL DEFAULT 0,
  fecha_verificacion DATETIME DEFAULT NULL,
  CONSTRAINT fk_op_proceso FOREIGN KEY (proceso_id) REFERENCES procesos(id),
  CONSTRAINT fk_op_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS derivaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  consulta_id INT NOT NULL,
  responsable_id INT NOT NULL,
  motivo VARCHAR(255) NOT NULL,
  estado VARCHAR(30) NOT NULL DEFAULT 'Pendiente',
  fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_der_consulta FOREIGN KEY (consulta_id) REFERENCES consultas(id),
  CONSTRAINT fk_der_responsable FOREIGN KEY (responsable_id) REFERENCES responsables(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reportes_incidencias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  proceso_id INT DEFAULT NULL,
  pedido_id INT DEFAULT NULL,
  incidencia_id INT DEFAULT NULL,
  titulo VARCHAR(150) NOT NULL,
  descripcion TEXT NOT NULL,
  prioridad ENUM('baja','media','alta') NOT NULL DEFAULT 'media',
  estado ENUM('Reportado','En atención','Resuelto') NOT NULL DEFAULT 'Reportado',
  fecha_reporte DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rep_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  CONSTRAINT fk_rep_proceso FOREIGN KEY (proceso_id) REFERENCES procesos(id),
  CONSTRAINT fk_rep_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id),
  CONSTRAINT fk_rep_incidencia FOREIGN KEY (incidencia_id) REFERENCES incidencias(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notificaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_destino_id INT NOT NULL,
  reporte_id INT NOT NULL,
  mensaje VARCHAR(255) NOT NULL,
  leida TINYINT(1) NOT NULL DEFAULT 0,
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_not_usuario FOREIGN KEY (usuario_destino_id) REFERENCES usuarios(id),
  CONSTRAINT fk_not_reporte FOREIGN KEY (reporte_id) REFERENCES reportes_incidencias(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS turnos_produccion (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre ENUM('Mañana','Tarde','Noche') NOT NULL UNIQUE,
  horario VARCHAR(50) NOT NULL,
  hora_inicio TIME NOT NULL,
  hora_fin TIME NOT NULL,
  meta_prendas INT UNSIGNED NOT NULL DEFAULT 10000,
  prendas_realizadas INT UNSIGNED NOT NULL DEFAULT 0,
  avance_pct TINYINT UNSIGNED NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 0,
  ultimo_reinicio DATETIME DEFAULT NULL,
  actualizado_por INT DEFAULT NULL,
  fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS avance_turno_proceso (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fecha DATE NOT NULL,
  turno_id INT NOT NULL,
  proceso_id INT NOT NULL,
  avance_pct TINYINT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_fecha_turno_proceso (fecha, turno_id, proceso_id),
  CONSTRAINT fk_atp_turno FOREIGN KEY (turno_id) REFERENCES turnos_produccion(id),
  CONSTRAINT fk_atp_proceso FOREIGN KEY (proceso_id) REFERENCES procesos(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS resumen_turno_dia (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fecha DATE NOT NULL,
  turno_id INT NOT NULL,
  meta_prendas INT UNSIGNED NOT NULL DEFAULT 10000,
  prendas_realizadas INT UNSIGNED NOT NULL DEFAULT 0,
  avance_pct TINYINT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_fecha_turno (fecha, turno_id),
  CONSTRAINT fk_rtd_turno FOREIGN KEY (turno_id) REFERENCES turnos_produccion(id)
) ENGINE=InnoDB;
