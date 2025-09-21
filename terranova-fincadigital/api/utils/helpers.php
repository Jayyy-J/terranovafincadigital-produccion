<?php
// Archivo de funciones de utilidad comunes para la API.

/**
 * Genera un Identificador Único Universal (UUID) v4.
 * Esencial para crear claves primarias que no son secuenciales ni predecibles.
 *
 * @return string El UUID v4 generado.
 */
function generate_uuid() {
    // Esta función genera un UUID compatible con RFC 4122.
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        // 32 bits para "time_low"
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),

        // 16 bits para "time_mid"
        mt_rand(0, 0xffff),

        // 16 bits para "time_hi_and_version", con la versión 4
        mt_rand(0, 0x0fff) | 0x4000,

        // 16 bits para "clk_seq_hi_res" y "clk_seq_low", con la variante DCE1.1
        mt_rand(0, 0x3fff) | 0x8000,

        // 48 bits para el "node"
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}
?>
