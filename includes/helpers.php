<?php
// Archivo: includes/helpers.php

/**
 * Obtiene un objeto DateTime con la fecha y hora actual 
 * en la zona horaria de Coahuila, México (America/Monterrey).
 *
 * @return DateTime Un objeto DateTime representando la hora actual.
 */
function getCoahuilaTime() {
    // La zona horaria para la mayor parte de Coahuila es la Central, representada por America/Monterrey
    $timezone = new DateTimeZone('America/Monterrey');
    return new DateTime('now', $timezone);
}

/**
 * Formatea un objeto DateTime al formato estándar de MySQL (Y-m-d H:i:s)
 * para ser almacenado correctamente en la base de datos.
 *
 * @param DateTime $dateTime El objeto DateTime que se va a formatear.
 * @return string La fecha y hora formateada como una cadena de texto.
 */
function formatDateTimeForDB(DateTime $dateTime) {
    return $dateTime->format('Y-m-d H:i:s');
}

// Puedes agregar más funciones de ayuda aquí en el futuro.
