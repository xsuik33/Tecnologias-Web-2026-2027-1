-- =====================================================================
-- nexo. — Bolsa de trabajo multi-institucional (TWEB 4CV3, Kukulkán Nexus)
-- Esquema para MySQL 8 / MariaDB 10.5+ · 30 tablas · 45 llaves foráneas
--
-- Cómo usarlo en phpMyAdmin: elegir la base del equipo → Importar → este
-- archivo → Continuar. Después importar 02_datos_mysql.sql.
-- El script borra y vuelve a crear todas las tablas (se puede repetir).
-- La búsqueda sin acentos la resuelve la intercalación utf8mb4_unicode_ci
-- y el porcentaje de compatibilidad se calcula en PHP (función sql_match),
-- porque el servidor de la escuela no permite funciones guardadas.
-- =====================================================================
SET NAMES utf8mb4;


SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS bitacora, notificacion, reporte_vacante, vacante_guardada,
  entrevista, postulacion_historial, postulacion, requisito_idioma,
  requisito_habilidad, vacante_perfil, vacante_centro, vacante_prestacion,
  vacante, curriculum_certificacion, curriculum_idioma, curriculum_habilidad,
  experiencia_laboral, curriculum, empresa, alumno_egresado, administrador,
  usuario, perfil_habilidad, habilidad, perfil, plan_estudios,
  centro_educativo, institucion, idioma, estado;
SET FOREIGN_KEY_CHECKS = 1;


-- ===== Catálogos =====
CREATE TABLE estado (                       -- 32 entidades federativas
  id_estado   SMALLINT AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(40) NOT NULL UNIQUE,
  abreviatura VARCHAR(6)  NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE idioma (
  id_idioma INT AUTO_INCREMENT PRIMARY KEY,
  nombre    VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== Jerarquía académica =====
CREATE TABLE institucion (
  id_institucion INT AUTO_INCREMENT PRIMARY KEY,
  nombre   VARCHAR(150) NOT NULL,
  siglas   VARCHAR(20)  NOT NULL UNIQUE,
  logo_url VARCHAR(100),
  estatus  VARCHAR(10)  NOT NULL DEFAULT 'activa' CHECK (estatus IN ('activa','inactiva'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE centro_educativo (
  id_centro      INT AUTO_INCREMENT PRIMARY KEY,
  id_institucion INT NOT NULL,
  nombre         VARCHAR(150) NOT NULL,
  siglas         VARCHAR(20)  NOT NULL,
  ciudad         VARCHAR(80)  NOT NULL,
  id_estado      SMALLINT     NOT NULL,
  codigo_postal  CHAR(5)      NOT NULL CHECK (codigo_postal REGEXP '^[0-9]{5}$'),
  dominio_correo VARCHAR(80),                -- alumno.ipn.mx → validación automática
  estatus        VARCHAR(10)  NOT NULL DEFAULT 'activo' CHECK (estatus IN ('activo','inactivo')),
  UNIQUE (id_institucion, siglas),
  FOREIGN KEY (id_institucion) REFERENCES institucion(id_institucion),
  FOREIGN KEY (id_estado) REFERENCES estado(id_estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE plan_estudios (
  id_plan         INT AUTO_INCREMENT PRIMARY KEY,
  id_centro       INT NOT NULL,
  carrera         VARCHAR(120) NOT NULL,
  anio_vigencia   SMALLINT NOT NULL CHECK (anio_vigencia BETWEEN 1950 AND 2100),
  nivel_educativo VARCHAR(15) NOT NULL CHECK (nivel_educativo IN ('tecnico','licenciatura','posgrado')),
  estatus         VARCHAR(12) NOT NULL DEFAULT 'vigente' CHECK (estatus IN ('vigente','liquidacion')),
  UNIQUE (id_centro, carrera, anio_vigencia),
  FOREIGN KEY (id_centro) REFERENCES centro_educativo(id_centro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE perfil (
  id_perfil     INT AUTO_INCREMENT PRIMARY KEY,
  id_plan       INT NOT NULL,
  nombre_perfil VARCHAR(100) NOT NULL,
  descripcion   TEXT,
  UNIQUE (id_plan, nombre_perfil),
  FOREIGN KEY (id_plan) REFERENCES plan_estudios(id_plan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE habilidad (                    -- catálogo único de la plataforma
  id_habilidad     INT AUTO_INCREMENT PRIMARY KEY,
  nombre_habilidad VARCHAR(80) NOT NULL UNIQUE,
  categoria        VARCHAR(12) NOT NULL CHECK (categoria IN ('tecnica','herramienta','blanda'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE perfil_habilidad (
  id_perfil    INT NOT NULL,
  id_habilidad INT NOT NULL,
  PRIMARY KEY (id_perfil, id_habilidad),
  FOREIGN KEY (id_perfil) REFERENCES perfil(id_perfil) ON DELETE CASCADE,
  FOREIGN KEY (id_habilidad) REFERENCES habilidad(id_habilidad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== Autenticación y actores =====
CREATE TABLE usuario (
  id_usuario         INT AUTO_INCREMENT PRIMARY KEY,
  correo             VARCHAR(120) NOT NULL UNIQUE,
  password_hash      VARCHAR(255) NOT NULL,  -- password_hash() de PHP (bcrypt)
  rol                VARCHAR(16)  NOT NULL CHECK (rol IN ('admin_global','admin_centro','alumno_egresado','empresa')),
  estatus_cuenta     VARCHAR(10)  NOT NULL DEFAULT 'activa' CHECK (estatus_cuenta IN ('activa','inactiva')),
  token_recuperacion VARCHAR(64),
  token_expira       DATETIME,
  fecha_registro     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ultimo_acceso      DATETIME,
  correo_procesos    TINYINT(1) NOT NULL DEFAULT TRUE,   -- preferencias de la vista 19
  correo_vacantes    TINYINT(1) NOT NULL DEFAULT TRUE,
  correo_resumen     TINYINT(1) NOT NULL DEFAULT FALSE,
  correo_escuela     TINYINT(1) NOT NULL DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE administrador (
  id_admin           INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario         INT NOT NULL UNIQUE,
  id_centro          INT,  -- NULL solo para admin_global
  nombre             VARCHAR(80) NOT NULL,
  apellido_paterno   VARCHAR(60) NOT NULL,
  apellido_materno   VARCHAR(60),
  telefono_extension VARCHAR(25),
  cargo_departamento VARCHAR(100),
  FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario),
  FOREIGN KEY (id_centro) REFERENCES centro_educativo(id_centro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE alumno_egresado (
  id_egresado      INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario       INT NOT NULL UNIQUE,
  id_plan          INT NOT NULL,  -- el centro sale del plan
  nombre           VARCHAR(80) NOT NULL,
  apellido_paterno VARCHAR(60) NOT NULL,
  apellido_materno VARCHAR(60),
  boleta_matricula VARCHAR(40) NOT NULL,
  telefono         VARCHAR(20),
  ciudad           VARCHAR(80),
  id_estado        SMALLINT,
  modalidad_preferida VARCHAR(10) CHECK (modalidad_preferida IN ('presencial','remoto','hibrido')),
  disponibilidad_reubicacion TINYINT(1) NOT NULL DEFAULT FALSE,
  foto_url         VARCHAR(100),
  estatus_validacion VARCHAR(10) NOT NULL DEFAULT 'pendiente'
                   CHECK (estatus_validacion IN ('pendiente','aprobado','rechazado','suspendido')),
  motivo_rechazo   VARCHAR(500),
  validado_por     INT,
  fecha_validacion DATETIME,
  UNIQUE (id_plan, boleta_matricula),
  FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario),
  FOREIGN KEY (id_plan) REFERENCES plan_estudios(id_plan),
  FOREIGN KEY (id_estado) REFERENCES estado(id_estado),
  FOREIGN KEY (validado_por) REFERENCES administrador(id_admin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE empresa (
  id_empresa            INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario            INT NOT NULL UNIQUE,
  razon_social          VARCHAR(160) NOT NULL,
  nombre_comercial      VARCHAR(120) NOT NULL,
  rfc                   CHAR(13) NOT NULL UNIQUE,
  constancia_fiscal_url VARCHAR(100) NOT NULL,
  sector                VARCHAR(80) NOT NULL,
  tamanio_empresa       VARCHAR(8) NOT NULL CHECK (tamanio_empresa IN ('micro','pequena','mediana','grande')),
  descripcion           TEXT,
  mision                VARCHAR(400),
  vision                VARCHAR(400),
  sitio_web             VARCHAR(200),
  logo_url              VARCHAR(100),
  direccion             VARCHAR(200) NOT NULL,
  ciudad                VARCHAR(100) NOT NULL,
  id_estado             SMALLINT NOT NULL,
  nombre_contacto_rh    VARCHAR(80) NOT NULL,
  apellidos_contacto_rh VARCHAR(100) NOT NULL,
  cargo_contacto        VARCHAR(80),
  correo_corporativo    VARCHAR(120) NOT NULL,
  telefono_contacto     VARCHAR(20) NOT NULL,
  estatus_validacion VARCHAR(10) NOT NULL DEFAULT 'pendiente'
                     CHECK (estatus_validacion IN ('pendiente','aprobado','rechazado','suspendido')),
  motivo_rechazo     VARCHAR(500),
  validado_por       INT,
  fecha_validacion   DATETIME,
  FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario),
  FOREIGN KEY (id_estado) REFERENCES estado(id_estado),
  FOREIGN KEY (validado_por) REFERENCES administrador(id_admin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== Currículum híbrido =====
CREATE TABLE curriculum (
  id_curriculum        INT AUTO_INCREMENT PRIMARY KEY,
  id_egresado          INT NOT NULL UNIQUE,
  id_perfil            INT,
  estatus_academico    VARCHAR(10) NOT NULL CHECK (estatus_academico IN ('estudiante','pasante','titulado')),
  anio_egreso          SMALLINT CHECK (anio_egreso BETWEEN 1950 AND 2100),
  titulo_profesional   VARCHAR(120),
  objetivo_profesional TEXT,
  archivo_cv_pdf_url   VARCHAR(100),
  nombre_archivo_original VARCHAR(150),
  url_linkedin         VARCHAR(150),
  url_github_portafolio VARCHAR(200),
  visibilidad_cv       TINYINT(1) NOT NULL DEFAULT TRUE,
  fecha_actualizacion  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (id_egresado) REFERENCES alumno_egresado(id_egresado),
  FOREIGN KEY (id_perfil) REFERENCES perfil(id_perfil)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE experiencia_laboral (
  id_experiencia     INT AUTO_INCREMENT PRIMARY KEY,
  id_curriculum      INT NOT NULL,
  tipo_experiencia   VARCHAR(16) NOT NULL CHECK (tipo_experiencia IN ('empleo','practicas','servicio_social','freelance','proyecto')),
  puesto_rol         VARCHAR(100) NOT NULL,
  empresa_organizacion VARCHAR(120) NOT NULL,
  ubicacion          VARCHAR(80),
  fecha_inicio       DATE NOT NULL,
  fecha_fin          DATE,
  actualmente_activo TINYINT(1) NOT NULL DEFAULT FALSE,
  descripcion_logros TEXT,
  CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio),
  FOREIGN KEY (id_curriculum) REFERENCES curriculum(id_curriculum) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE curriculum_habilidad (
  id_curriculum     INT NOT NULL,
  id_habilidad      INT NOT NULL,
  nivel_dominio     VARCHAR(10) NOT NULL CHECK (nivel_dominio IN ('basico','intermedio','avanzado','experto')),
  anios_experiencia DECIMAL(3,1),
  PRIMARY KEY (id_curriculum, id_habilidad),
  FOREIGN KEY (id_curriculum) REFERENCES curriculum(id_curriculum) ON DELETE CASCADE,
  FOREIGN KEY (id_habilidad) REFERENCES habilidad(id_habilidad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE curriculum_idioma (
  id_idioma_cv  INT AUTO_INCREMENT PRIMARY KEY,
  id_curriculum INT NOT NULL,
  id_idioma     INT NOT NULL,
  nivel_mcer    VARCHAR(6) NOT NULL CHECK (nivel_mcer IN ('A1','A2','B1','B2','C1','C2','nativo')),
  certificacion_oficial VARCHAR(100),
  UNIQUE (id_curriculum, id_idioma),
  FOREIGN KEY (id_curriculum) REFERENCES curriculum(id_curriculum) ON DELETE CASCADE,
  FOREIGN KEY (id_idioma) REFERENCES idioma(id_idioma)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE curriculum_certificacion (
  id_certificacion     INT AUTO_INCREMENT PRIMARY KEY,
  id_curriculum        INT NOT NULL,
  nombre_certificacion VARCHAR(120) NOT NULL,
  entidad_emisora      VARCHAR(100) NOT NULL,
  fecha_obtencion      DATE NOT NULL,
  fecha_expiracion     DATE,
  folio_url_credencial VARCHAR(300),
  CHECK (fecha_expiracion IS NULL OR fecha_expiracion >= fecha_obtencion),
  FOREIGN KEY (id_curriculum) REFERENCES curriculum(id_curriculum) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== Vacantes y postulaciones =====
CREATE TABLE vacante (
  id_vacante    INT AUTO_INCREMENT PRIMARY KEY,
  id_empresa    INT NOT NULL,
  titulo        VARCHAR(120) NOT NULL,
  descripcion   TEXT NOT NULL,
  modalidad     VARCHAR(10) NOT NULL CHECK (modalidad IN ('presencial','remoto','hibrido')),
  tipo_contrato VARCHAR(16) NOT NULL CHECK (tipo_contrato IN ('practicas','medio_tiempo','tiempo_completo','proyecto')),
  sueldo_min    DECIMAL(10,2) NOT NULL,
  sueldo_max    DECIMAL(10,2) NOT NULL,
  ubicacion     VARCHAR(120) NOT NULL,
  numero_plazas INT NOT NULL DEFAULT 1 CHECK (numero_plazas > 0),
  horario       VARCHAR(80) NOT NULL,
  fecha_publicacion DATE,
  fecha_cierre  DATE,
  estatus       VARCHAR(10) NOT NULL DEFAULT 'borrador'
                CHECK (estatus IN ('borrador','publicada','pausada','cerrada','baja')),
  motivo_baja   VARCHAR(500),                -- obligatorio en PHP cuando estatus = 'baja'
  CHECK (sueldo_min >= 0 AND sueldo_max >= sueldo_min),
  FOREIGN KEY (id_empresa) REFERENCES empresa(id_empresa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX idx_vacante_busqueda ON vacante (estatus, modalidad, tipo_contrato);
CREATE INDEX idx_vacante_cierre   ON vacante (fecha_cierre);

CREATE TABLE vacante_prestacion (
  id_vacante INT NOT NULL,
  prestacion VARCHAR(80) NOT NULL,
  PRIMARY KEY (id_vacante, prestacion),
  FOREIGN KEY (id_vacante) REFERENCES vacante(id_vacante) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vacante_centro (
  id_vacante INT NOT NULL,
  id_centro  INT NOT NULL,
  PRIMARY KEY (id_vacante, id_centro),
  FOREIGN KEY (id_vacante) REFERENCES vacante(id_vacante) ON DELETE CASCADE,
  FOREIGN KEY (id_centro) REFERENCES centro_educativo(id_centro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vacante_perfil (
  id_vacante INT NOT NULL,
  id_perfil  INT NOT NULL,
  PRIMARY KEY (id_vacante, id_perfil),
  FOREIGN KEY (id_vacante) REFERENCES vacante(id_vacante) ON DELETE CASCADE,
  FOREIGN KEY (id_perfil) REFERENCES perfil(id_perfil)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE requisito_habilidad (
  id_vacante      INT NOT NULL,
  id_habilidad    INT NOT NULL,
  nivel_requerido VARCHAR(10) NOT NULL CHECK (nivel_requerido IN ('basico','intermedio','avanzado','experto')),
  es_excluyente   TINYINT(1) NOT NULL DEFAULT FALSE,
  anios_experiencia_min DECIMAL(3,1),
  PRIMARY KEY (id_vacante, id_habilidad),
  FOREIGN KEY (id_vacante) REFERENCES vacante(id_vacante) ON DELETE CASCADE,
  FOREIGN KEY (id_habilidad) REFERENCES habilidad(id_habilidad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE requisito_idioma (
  id_vacante    INT NOT NULL,
  id_idioma     INT NOT NULL,
  nivel_minimo  VARCHAR(2) NOT NULL CHECK (nivel_minimo IN ('A1','A2','B1','B2','C1','C2')),
  es_excluyente TINYINT(1) NOT NULL DEFAULT FALSE,
  PRIMARY KEY (id_vacante, id_idioma),
  FOREIGN KEY (id_vacante) REFERENCES vacante(id_vacante) ON DELETE CASCADE,
  FOREIGN KEY (id_idioma) REFERENCES idioma(id_idioma)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE postulacion (
  id_postulacion    INT AUTO_INCREMENT PRIMARY KEY,
  id_vacante        INT NOT NULL,
  id_egresado       INT NOT NULL,
  fecha_postulacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  porcentaje_match  DECIMAL(5,2) NOT NULL CHECK (porcentaje_match BETWEEN 0 AND 100),
  estatus VARCHAR(16) NOT NULL DEFAULT 'postulado'
          CHECK (estatus IN ('postulado','cv_visto','entrevista','seleccionado','no_seleccionado')),
  retroalimentacion TEXT,
  UNIQUE (id_vacante, id_egresado),
  FOREIGN KEY (id_vacante) REFERENCES vacante(id_vacante),
  FOREIGN KEY (id_egresado) REFERENCES alumno_egresado(id_egresado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX idx_postulacion_estatus ON postulacion (id_vacante, estatus);

CREATE TABLE postulacion_historial (        -- línea de tiempo (vistas 14 y 17)
  id_historial   INT AUTO_INCREMENT PRIMARY KEY,
  id_postulacion INT NOT NULL,
  estatus VARCHAR(16) NOT NULL
          CHECK (estatus IN ('postulado','cv_visto','entrevista','seleccionado','no_seleccionado')),
  fecha          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cambiado_por   INT,   -- NULL si fue el sistema
  comentario     VARCHAR(300),
  FOREIGN KEY (id_postulacion) REFERENCES postulacion(id_postulacion) ON DELETE CASCADE,
  FOREIGN KEY (cambiado_por) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE entrevista (
  id_entrevista  INT AUTO_INCREMENT PRIMARY KEY,
  id_postulacion INT NOT NULL,
  fecha_hora     DATETIME NOT NULL,
  modalidad      VARCHAR(10) NOT NULL CHECK (modalidad IN ('presencial','en_linea')),
  lugar_enlace   VARCHAR(500) NOT NULL,
  estatus        VARCHAR(10) NOT NULL DEFAULT 'agendada' CHECK (estatus IN ('agendada','realizada','cancelada')),
  FOREIGN KEY (id_postulacion) REFERENCES postulacion(id_postulacion) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== Tablas de apoyo =====
CREATE TABLE vacante_guardada (
  id_egresado INT NOT NULL,
  id_vacante  INT NOT NULL,
  fecha       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_egresado, id_vacante),
  FOREIGN KEY (id_egresado) REFERENCES alumno_egresado(id_egresado),
  FOREIGN KEY (id_vacante) REFERENCES vacante(id_vacante)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reporte_vacante (              -- reportes de alumnos (vistas 05 y 09)
  id_reporte   INT AUTO_INCREMENT PRIMARY KEY,
  id_vacante   INT NOT NULL,
  id_egresado  INT NOT NULL,
  motivo       VARCHAR(20) NOT NULL CHECK (motivo IN ('sueldo_distinto','cobro','discriminacion','informacion_falsa','otro')),
  detalle      VARCHAR(500),
  fecha        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estatus      VARCHAR(10) NOT NULL DEFAULT 'pendiente' CHECK (estatus IN ('pendiente','atendido','descartado')),
  atendido_por INT,
  UNIQUE (id_vacante, id_egresado),
  FOREIGN KEY (id_vacante) REFERENCES vacante(id_vacante),
  FOREIGN KEY (id_egresado) REFERENCES alumno_egresado(id_egresado),
  FOREIGN KEY (atendido_por) REFERENCES administrador(id_admin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notificacion (
  id_notificacion INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  tipo       VARCHAR(12) NOT NULL CHECK (tipo IN ('validacion','postulacion','entrevista','sistema')),
  mensaje    VARCHAR(320) NOT NULL,
  enlace     VARCHAR(150),
  leida      TINYINT(1) NOT NULL DEFAULT FALSE,
  fecha      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX idx_notif_pendientes ON notificacion (id_usuario, leida);

CREATE TABLE bitacora (
  id_bitacora    INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario     INT NOT NULL,
  accion         VARCHAR(60) NOT NULL,
  tabla_afectada VARCHAR(40) NOT NULL,
  id_registro    INT NOT NULL,
  detalle        TEXT,
  fecha          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX idx_bitacora_fecha ON bitacora (fecha);

-- ===== Algoritmo de coincidencia (vistas 12, 13, 14 y 17) =====
-- Cada requisito vale p = 1 si el CV cumple el nivel, 0.5 si le falta un
-- nivel y 0 si le faltan dos o más o no tiene la habilidad o el idioma.
-- Los requisitos excluyentes pesan 2 y los demás 1.
-- Resultado = round(100 · Σ(peso · p) / Σ(peso)); sin requisitos = 100.
-- Se calcula en PHP con la función sql_match() de includes/consultas.php.

-- ===== Datos iniciales de los catálogos =====
INSERT INTO estado (nombre, abreviatura) VALUES
('Aguascalientes','AGS'),('Baja California','BC'),('Baja California Sur','BCS'),
('Campeche','CAMP'),('Chiapas','CHIS'),('Chihuahua','CHIH'),('Ciudad de México','CDMX'),
('Coahuila','COAH'),('Colima','COL'),('Durango','DGO'),('Estado de México','MEX'),
('Guanajuato','GTO'),('Guerrero','GRO'),('Hidalgo','HGO'),('Jalisco','JAL'),
('Michoacán','MICH'),('Morelos','MOR'),('Nayarit','NAY'),('Nuevo León','NL'),
('Oaxaca','OAX'),('Puebla','PUE'),('Querétaro','QRO'),('Quintana Roo','QROO'),
('San Luis Potosí','SLP'),('Sinaloa','SIN'),('Sonora','SON'),('Tabasco','TAB'),
('Tamaulipas','TAMS'),('Tlaxcala','TLAX'),('Veracruz','VER'),('Yucatán','YUC'),
('Zacatecas','ZAC');

INSERT INTO idioma (nombre) VALUES
('Español'),('Inglés'),('Francés'),('Alemán'),('Portugués'),('Italiano'),
('Japonés'),('Chino mandarín'),('Coreano'),('Náhuatl'),('Lengua de Señas Mexicana');
