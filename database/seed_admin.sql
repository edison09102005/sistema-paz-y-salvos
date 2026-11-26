-- Ejecutar en pgAdmin conectado a la base paz_salvos despues de schema.sql.
-- Genera el usuario administrador con contraseña temporal.
-- Cambie la contraseña inmediatamente desde la aplicacion.

CREATE EXTENSION IF NOT EXISTS pgcrypto;

INSERT INTO usuarios (nombre, email, password_hash)
VALUES (
    'Administrador',
    'admin@empresa.local',
    replace(crypt('Cambiar123!', gen_salt('bf', 12)), '$2a$', '$2y$')
);

INSERT INTO usuario_roles (usuario_id, rol_codigo)
SELECT id, 'admin'
FROM usuarios
WHERE email = 'admin@empresa.local';
