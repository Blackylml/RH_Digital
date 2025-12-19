-- Script para eliminar dependencias de LEAN y migrar cambios de categoría directo a RH
-- Este script debe ejecutarse para actualizar el sistema

-- 1. Actualizar solicitudes de cambio de categoría pendientes en LEAN para que vayan directo a RH
UPDATE cambios_categoria 
SET estado_rh = 'pendiente'
WHERE estado_lean = 'pendiente' AND estado_rh = 'pendiente';

-- 2. Migrar solicitudes ya aprobadas por LEAN para que mantengan su estado actual
-- Las solicitudes ya aprobadas por lean que estén pendientes en RH se mantienen como están
-- Las solicitudes ya procesadas por RH se mantienen como están

-- 3. Para solicitudes rechazadas por LEAN, mantener el motivo_rechazo como comentario histórico
-- (No se requiere acción adicional, el campo motivo_rechazo se mantiene)

-- 4. IMPORTANTE: Asegurar que la columna estado_rh permita 'rechazado'
ALTER TABLE cambios_categoria 
MODIFY COLUMN estado_rh ENUM('pendiente', 'revisado', 'rechazado') DEFAULT 'pendiente';

-- NOTA: La columna estado_lean se mantiene en la tabla por compatibilidad y datos históricos
-- pero ya no se usa en la lógica de la aplicación

-- Verificación: Ver el estado actual después de la migración
SELECT 
    COUNT(*) as total_solicitudes,
    SUM(CASE WHEN estado_rh = 'pendiente' THEN 1 ELSE 0 END) as pendientes_rh,
    SUM(CASE WHEN estado_rh = 'revisado' THEN 1 ELSE 0 END) as revisadas_rh,
    SUM(CASE WHEN estado_rh = 'rechazado' THEN 1 ELSE 0 END) as rechazadas_rh,
    SUM(CASE WHEN estado_lean = 'pendiente' THEN 1 ELSE 0 END) as pendientes_lean_legacy,
    SUM(CASE WHEN estado_lean = 'aprobado' THEN 1 ELSE 0 END) as aprobadas_lean_legacy,
    SUM(CASE WHEN estado_lean = 'rechazado' THEN 1 ELSE 0 END) as rechazadas_lean_legacy
FROM cambios_categoria;