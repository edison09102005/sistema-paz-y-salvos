-- Ejecutar este archivo en pgAdmin conectado a la base paz_salvos.
-- Los roles paz_salvos_owner, paz_salvos_php y paz_salvos_python deben existir.

SET ROLE paz_salvos_owner;

CREATE TYPE estado_paz_y_salvo AS ENUM (
    'pendiente_director',
    'pendiente_soporte',
    'aprobado',
    'rechazado',
    'cancelado'
);

CREATE TABLE sedes (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    codigo varchar(10) NOT NULL UNIQUE,
    nombre varchar(120) NOT NULL,
    ciudad varchar(120) NOT NULL,
    activa boolean NOT NULL DEFAULT true,
    creada_en timestamptz NOT NULL DEFAULT now()
);

INSERT INTO sedes (codigo, nombre, ciudad)
VALUES ('BOG', 'Bogota', 'Bogota');

CREATE TABLE usuarios (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nombre varchar(160) NOT NULL,
    email varchar(254) NOT NULL,
    password_hash text NOT NULL,
    activo boolean NOT NULL DEFAULT true,
    creado_en timestamptz NOT NULL DEFAULT now(),
    actualizado_en timestamptz NOT NULL DEFAULT now()
);

CREATE UNIQUE INDEX usuarios_email_lower_uq ON usuarios ((lower(email)));

CREATE TABLE roles (
    codigo varchar(30) PRIMARY KEY,
    nombre varchar(80) NOT NULL
);

INSERT INTO roles (codigo, nombre) VALUES
    ('admin', 'Administrador'),
    ('talento_humano', 'Talento Humano'),
    ('director_sede', 'Director de sede'),
    ('soporte', 'Soporte');

CREATE TABLE usuario_roles (
    usuario_id bigint NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    rol_codigo varchar(30) NOT NULL REFERENCES roles(codigo),
    PRIMARY KEY (usuario_id, rol_codigo)
);

CREATE TABLE usuario_sedes (
    usuario_id bigint NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    sede_id bigint NOT NULL REFERENCES sedes(id),
    activa boolean NOT NULL DEFAULT true,
    PRIMARY KEY (usuario_id, sede_id)
);

CREATE TABLE colaboradores (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    tipo_documento varchar(20) NOT NULL,
    numero_documento varchar(40) NOT NULL,
    nombre_completo varchar(180) NOT NULL,
    cargo varchar(120),
    sede_id bigint NOT NULL REFERENCES sedes(id),
    activo boolean NOT NULL DEFAULT true,
    creado_en timestamptz NOT NULL DEFAULT now(),
    UNIQUE (tipo_documento, numero_documento)
);

CREATE TABLE paz_y_salvos (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    colaborador_id bigint NOT NULL REFERENCES colaboradores(id),
    sede_id bigint NOT NULL REFERENCES sedes(id),
    solicitado_por_id bigint NOT NULL REFERENCES usuarios(id),
    director_id bigint NOT NULL REFERENCES usuarios(id),
    estado estado_paz_y_salvo NOT NULL DEFAULT 'pendiente_director',
    marca varchar(100),
    modelo varchar(120),
    serial varchar(150),
    descripcion_equipo text,
    estado_fisico text,
    firma_storage_key text,
    firma_sha256 varchar(64),
    firmado_en timestamptz,
    director_enviado_en timestamptz,
    resuelto_por_id bigint REFERENCES usuarios(id),
    resuelto_en timestamptz,
    motivo_rechazo text,
    pdf_storage_key text,
    pdf_sha256 varchar(64),
    pdf_generado_en timestamptz,
    creado_en timestamptz NOT NULL DEFAULT now(),
    actualizado_en timestamptz NOT NULL DEFAULT now(),
    CHECK (firma_sha256 IS NULL OR firma_sha256 ~ '^[0-9a-f]{64}$'),
    CHECK (pdf_sha256 IS NULL OR pdf_sha256 ~ '^[0-9a-f]{64}$')
);

CREATE TABLE evidencias_fotograficas (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    paz_y_salvo_id bigint NOT NULL REFERENCES paz_y_salvos(id) ON DELETE CASCADE,
    subido_por_id bigint NOT NULL REFERENCES usuarios(id),
    storage_key text NOT NULL UNIQUE,
    nombre_original varchar(255),
    mime_type varchar(50) NOT NULL
        CHECK (mime_type IN ('image/jpeg', 'image/png', 'image/webp')),
    tamano_bytes bigint NOT NULL
        CHECK (tamano_bytes > 0 AND tamano_bytes <= 20971520),
    sha256 varchar(64) NOT NULL CHECK (sha256 ~ '^[0-9a-f]{64}$'),
    creado_en timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE notificaciones (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    usuario_id bigint NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    paz_y_salvo_id bigint REFERENCES paz_y_salvos(id) ON DELETE CASCADE,
    tipo varchar(60) NOT NULL,
    mensaje text NOT NULL,
    creada_en timestamptz NOT NULL DEFAULT now(),
    leida_en timestamptz
);

CREATE TABLE auditoria (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    actor_id bigint REFERENCES usuarios(id),
    paz_y_salvo_id bigint REFERENCES paz_y_salvos(id),
    accion varchar(100) NOT NULL,
    detalle jsonb NOT NULL DEFAULT '{}'::jsonb,
    creado_en timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX paz_estado_sede_idx ON paz_y_salvos (estado, sede_id);
CREATE INDEX paz_director_estado_idx ON paz_y_salvos (director_id, estado);
CREATE INDEX paz_colaborador_idx ON paz_y_salvos (colaborador_id);
CREATE INDEX notificaciones_usuario_idx
    ON notificaciones (usuario_id, creada_en DESC)
    WHERE leida_en IS NULL;
CREATE INDEX auditoria_paz_y_salvo_idx
    ON auditoria (paz_y_salvo_id, creado_en DESC);

CREATE FUNCTION impedir_cambios_auditoria()
RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Los registros de auditoria son inmutables';
END;
$$;

CREATE TRIGGER auditoria_solo_insert
BEFORE UPDATE OR DELETE ON auditoria
FOR EACH ROW EXECUTE FUNCTION impedir_cambios_auditoria();

GRANT CONNECT ON DATABASE paz_salvos TO paz_salvos_php, paz_salvos_python;
GRANT USAGE ON SCHEMA public TO paz_salvos_php, paz_salvos_python;
GRANT SELECT, INSERT, UPDATE ON ALL TABLES IN SCHEMA public TO paz_salvos_php;
REVOKE UPDATE, DELETE ON auditoria FROM paz_salvos_php;
REVOKE DELETE ON ALL TABLES IN SCHEMA public FROM paz_salvos_php;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO paz_salvos_php;

GRANT SELECT ON ALL TABLES IN SCHEMA public TO paz_salvos_python;
GRANT INSERT ON evidencias_fotograficas TO paz_salvos_python;
GRANT USAGE, SELECT ON SEQUENCE evidencias_fotograficas_id_seq TO paz_salvos_python;
GRANT UPDATE (pdf_storage_key, pdf_sha256, pdf_generado_en)
    ON paz_y_salvos TO paz_salvos_python;

ALTER DEFAULT PRIVILEGES IN SCHEMA public
    GRANT SELECT, INSERT, UPDATE ON TABLES TO paz_salvos_php;
ALTER DEFAULT PRIVILEGES IN SCHEMA public
    GRANT SELECT ON TABLES TO paz_salvos_python;
ALTER DEFAULT PRIVILEGES IN SCHEMA public
    GRANT USAGE, SELECT ON SEQUENCES TO paz_salvos_php;

RESET ROLE;
