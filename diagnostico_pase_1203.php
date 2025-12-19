<?php
/**
 * Script de Diagnóstico para investigar el pase ID 1203
 * Determina por qué el pase no aparece en los pases pendientes para vigilancia
 */

require_once __DIR__ . '/config/init.php';

try {
    $db = new Database();
    $pdo = $db->connect();

    echo "═══════════════════════════════════════════════════════════════════\n";
    echo "DIAGNÓSTICO DEL PASE ID 1203\n";
    echo "═══════════════════════════════════════════════════════════════════\n\n";

    // 1. BÚSQUEDA BÁSICA DEL PASE 1203
    echo "1. BÚSQUEDA BÁSICA DEL PASE 1203\n";
    echo "───────────────────────────────────────────────────────────────────\n";

    $stmt = $pdo->prepare("SELECT * FROM pases WHERE id = ?");
    $stmt->execute([1203]);
    $pase = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pase) {
        echo "❌ ERROR: El pase ID 1203 NO EXISTE en la base de datos.\n";
        echo "\n";
    } else {
        echo "✓ Pase encontrado.\n\n";

        // 2. INFORMACIÓN DETALLADA DEL PASE
        echo "2. INFORMACIÓN DETALLADA DEL PASE\n";
        echo "───────────────────────────────────────────────────────────────────\n";
        echo "ID del Pase:                 " . $pase['id'] . "\n";
        echo "Num. Ficha Empleado:         " . $pase['num_ficha'] . "\n";
        echo "Nombre Empleado:             " . $pase['nombre_empleado'] . "\n";
        echo "Puesto:                      " . $pase['puesto'] . "\n";
        echo "Tipo de Pase:                " . strtoupper($pase['tipo_pase']) . " (" . getDescripcionTipoPase($pase['tipo_pase']) . ")\n";
        echo "Es Propio:                   " . ($pase['es_propio'] ? 'Sí' : 'No') . "\n";
        echo "\n";

        // 3. ESTADO DEL PASE (CRÍTICO)
        echo "3. ESTADO DEL PASE (INFORMACIÓN CRÍTICA)\n";
        echo "───────────────────────────────────────────────────────────────────\n";
        echo "Estado Actual:               " . strtoupper($pase['estado']) . "\n";

        // Verificar si aparecería en vigilancia
        $aparece_en_vigilancia = in_array($pase['estado'], ['pendiente', 'activo']);
        echo "¿Aparece en vigilancia?:     " . ($aparece_en_vigilancia ? "✓ SÍ (estados: pendiente, activo)" : "❌ NO (estado no permitido)") . "\n";
        echo "\n";

        // 4. INFORMACIÓN DE FECHAS PROGRAMADAS
        echo "4. HORARIOS PROGRAMADOS\n";
        echo "───────────────────────────────────────────────────────────────────\n";
        echo "Fecha Salida Programada:     " . ($pase['fecha_salida_programada'] ? $pase['fecha_salida_programada'] : "No especificada") . "\n";
        echo "Hora Salida Programada:      " . ($pase['hora_salida_programada'] ? $pase['hora_salida_programada'] : "No especificada") . "\n";
        echo "Fecha Entrada Programada:    " . ($pase['fecha_entrada_programada'] ? $pase['fecha_entrada_programada'] : "No especificada") . "\n";
        echo "Hora Entrada Programada:     " . ($pase['hora_entrada_programada'] ? $pase['hora_entrada_programada'] : "No especificada") . "\n";
        echo "\n";

        // 5. INFORMACIÓN DE REGISTROS REALES
        echo "5. REGISTROS REALES (Marcados por Seguridad)\n";
        echo "───────────────────────────────────────────────────────────────────\n";
        echo "Fecha Salida Real:           " . ($pase['fecha_salida_real'] ? $pase['fecha_salida_real'] : "❌ NO REGISTRADA") . "\n";
        echo "Fecha Entrada Real:          " . ($pase['fecha_entrada_real'] ? $pase['fecha_entrada_real'] : "❌ NO REGISTRADA") . "\n";
        echo "\n";

        // 6. INFORMACIÓN DEL MOTIVO
        echo "6. MOTIVO DEL PASE\n";
        echo "───────────────────────────────────────────────────────────────────\n";
        echo $pase['motivo'] . "\n\n";

        // 7. INFORMACIÓN ADMINISTRATIVA
        echo "7. INFORMACIÓN ADMINISTRATIVA\n";
        echo "───────────────────────────────────────────────────────────────────\n";

        // Obtener nombre del supervisor que creó el pase
        $stmt_supervisor = $pdo->prepare("SELECT nombre FROM empleados WHERE num_ficha = ?");
        $stmt_supervisor->execute([$pase['generado_por']]);
        $supervisor = $stmt_supervisor->fetch(PDO::FETCH_ASSOC);

        echo "Generado por (Num. Ficha):   " . $pase['generado_por'] . "\n";
        echo "Generado por (Nombre):       " . ($supervisor ? $supervisor['nombre'] : "DESCONOCIDO") . "\n";
        echo "Fecha de Solicitud:          " . $pase['fecha_solicitud'] . "\n";
        echo "\n";

        // 8. ANÁLISIS DEL PROBLEMA
        echo "8. ANÁLISIS Y CONCLUSIÓN\n";
        echo "───────────────────────────────────────────────────────────────────\n";

        if (!$aparece_en_vigilancia) {
            echo "❌ PROBLEMA IDENTIFICADO:\n";
            echo "   El pase 1203 NO aparece en vigilancia porque su estado es: " . strtoupper($pase['estado']) . "\n\n";

            if ($pase['estado'] === 'completado') {
                echo "   Esto significa que el pase ya fue COMPLETAMENTE PROCESADO:\n";
                if ($pase['fecha_salida_real']) {
                    echo "   ✓ Salida registrada: " . $pase['fecha_salida_real'] . "\n";
                }
                if ($pase['fecha_entrada_real']) {
                    echo "   ✓ Entrada registrada: " . $pase['fecha_entrada_real'] . "\n";
                }
                echo "\n   Solución: El pase completado no necesita vigilancia adicional.\n";
            } elseif ($pase['estado'] === 'rechazado') {
                echo "   Esto significa que el pase fue RECHAZADO/CANCELADO.\n";
                echo "\n   Solución: El pase rechazado no necesita vigilancia adicional.\n";
            }
        } else {
            echo "✓ El pase DEBE APARECER en vigilancia.\n";
            echo "   Estado: " . strtoupper($pase['estado']) . " (permitido)\n\n";

            if ($pase['estado'] === 'pendiente') {
                echo "   Este es un pase PENDIENTE de procesar.\n";
                echo "   Acciones necesarias según el tipo:\n";
                if ($pase['tipo_pase'] === 'entrada') {
                    echo "   - MARCAR ENTRADA cuando el empleado ingrese\n";
                } elseif ($pase['tipo_pase'] === 'salida') {
                    echo "   - MARCAR SALIDA cuando el empleado egrese\n";
                } elseif ($pase['tipo_pase'] === 'entrada_salida') {
                    echo "   - MARCAR SALIDA primero (estado cambia a 'activo')\n";
                    echo "   - Luego MARCAR ENTRADA (estado cambia a 'completado')\n";
                }
            } elseif ($pase['estado'] === 'activo') {
                echo "   Este es un pase ACTIVO en proceso:\n";
                echo "   - Salida ya fue registrada: " . ($pase['fecha_salida_real'] ?: "No") . "\n";
                echo "   - Falta registrar la entrada\n";
            }
        }

        echo "\n";
    }

    // 9. CONSULTA DE VIGILANCIA
    echo "9. CONSULTA DE VIGILANCIA (Lo que ve el personal de seguridad)\n";
    echo "───────────────────────────────────────────────────────────────────\n";

    $stmt_vigilancia = $pdo->prepare("
        SELECT p.id, p.nombre_empleado, p.tipo_pase, p.estado, p.fecha_solicitud
        FROM pases p
        WHERE p.estado IN ('pendiente', 'activo')
        ORDER BY p.fecha_solicitud DESC
    ");
    $stmt_vigilancia->execute();
    $pases_vigilancia = $stmt_vigilancia->fetchAll(PDO::FETCH_ASSOC);

    echo "Total de pases visibles en vigilancia: " . count($pases_vigilancia) . "\n";
    echo "\nPases pendientes/activos:\n";

    foreach ($pases_vigilancia as $p) {
        echo "  - ID: {$p['id']}, {$p['nombre_empleado']}, {$p['tipo_pase']}, Estado: {$p['estado']}\n";
    }

    // Verificar si 1203 está en la lista
    $ids = array_column($pases_vigilancia, 'id');
    if (in_array(1203, $ids)) {
        echo "\n✓ El pase 1203 APARECE en la lista de vigilancia.\n";
    } else {
        echo "\n❌ El pase 1203 NO APARECE en la lista de vigilancia.\n";
    }

    echo "\n";
    echo "═══════════════════════════════════════════════════════════════════\n";
    echo "FIN DEL DIAGNÓSTICO\n";
    echo "═══════════════════════════════════════════════════════════════════\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Código: " . $e->getCode() . "\n";
}

function getDescripcionTipoPase($tipo) {
    $descripciones = [
        'entrada' => 'Solo ingreso del empleado',
        'salida' => 'Solo egreso del empleado',
        'entrada_salida' => 'Ingreso y egreso del empleado'
    ];
    return $descripciones[$tipo] ?? 'Desconocido';
}
?>
