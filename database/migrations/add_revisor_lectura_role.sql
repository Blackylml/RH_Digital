-- Migración: Agregar rol 'revisor_lectura' a la tabla usuarios
-- Fecha: 2025-10-10
-- Descripción: Agrega el nuevo tipo de usuario 'revisor_lectura' al campo ENUM tipo_usuario

-- Modificar la columna tipo_usuario para incluir 'revisor_lectura'
ALTER TABLE `usuarios`
MODIFY COLUMN `tipo_usuario` ENUM(
    'admin',
    'empleado',
    'supervisor',
    'revisor',
    'rh',
    'lean',
    'seguridad',
    'revisor_lectura'
) DEFAULT NULL;

-- Verificar cambio
SELECT DISTINCT tipo_usuario FROM usuarios;
