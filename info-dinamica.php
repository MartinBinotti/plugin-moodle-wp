<?php
/*
Plugin Name: Información Dinámica de Usuario
Description: Muestra el aula, plan y puntaje dinámicamente según el usuario autenticado.
Version: 1.0.0
Author: Martin Augusto Binotti
*/

defined('ABSPATH') || die;

// Establecer conexión con la base de datos de Moodle si no existe
require_once plugin_dir_path(__FILE__) . 'db-connection.php';

// Función para obtener el aula del usuario autenticado
function obtener_aula_usuario_actual_info() {
    global $moodle_db;

    $current_user = wp_get_current_user();
    if (!$current_user || empty($current_user->user_email)) {
        return 'Sin Aula'; // Usuario no autenticado o sin email
    }

    $user_email = $current_user->user_email;

    try {
        $aula = $moodle_db->get_var($moodle_db->prepare("
            SELECT g.name
            FROM mdl_user u
            JOIN mdl_groups_members gm ON u.id = gm.userid
            JOIN mdl_groups g ON gm.groupid = g.id
            WHERE u.email = %s AND g.idnumber >= 123
            LIMIT 1
        ", $user_email));

        return $aula ?: 'Sin Aula';
    } catch (Exception $e) {
        error_log("Error al obtener el aula: " . $e->getMessage());
        return 'Error al obtener Aula';
    }
}

// Función para obtener el plan del usuario autenticado
function obtener_plan_usuario_actual_info() {
    global $moodle_db;

    $current_user = wp_get_current_user();
    if (!$current_user || empty($current_user->user_email)) {
        return 'Sin Plan'; // Usuario no autenticado o sin email
    }

    $user_email = $current_user->user_email;

    try {
        $plan = $moodle_db->get_var($moodle_db->prepare("
            SELECT g.name
            FROM mdl_user u
            JOIN mdl_groups_members gm ON u.id = gm.userid
            JOIN mdl_groups g ON gm.groupid = g.id
            WHERE u.email = %s AND g.idnumber BETWEEN 1 AND 5
            LIMIT 1
        ", $user_email));

        return $plan ?: 'Sin Plan';
    } catch (Exception $e) {
        error_log("Error al obtener el plan: " . $e->getMessage());
        return 'Error al obtener Plan';
    }
}

// Función para obtener el puntaje total del usuario autenticado
function obtener_puntaje_usuario_actual() {
    global $moodle_db;

    $current_user = wp_get_current_user();
    if (!$current_user || empty($current_user->user_email)) {
        return '0'; // Usuario no autenticado
    }

    $user_email = $current_user->user_email;

    // Consulta SQL para obtener el puntaje total del usuario autenticado
    $query = "
        SELECT 
            COALESCE(v.scoreTeacher, 0) AS puntaje_profesor, 
            COALESCE(xp.xp, 0) AS puntos_xp, 
            COALESCE((
                SELECT SUM(qg.grade)
                FROM mdl_quiz_grades qg
                WHERE qg.userid = u.id
            ), 0) AS puntos_quiz
        FROM mdl_user u
        LEFT JOIN mdl_video v ON u.id = v.userID
        LEFT JOIN mdl_block_xp xp ON u.id = xp.userid
        WHERE u.email = %s
        LIMIT 1
    ";

    $datos = $moodle_db->get_row($moodle_db->prepare($query, $user_email));

    if (!$datos) {
        return '0';
    }

    // Sumar puntajes
    $puntaje_total = $datos->puntaje_profesor + $datos->puntos_xp + $datos->puntos_quiz;

    return $puntaje_total;
}

// Shortcode para mostrar el aula
function shortcode_aula_dinamica_info() {
    return obtener_aula_usuario_actual_info();
}
add_shortcode('aula-dinamica', 'shortcode_aula_dinamica_info');

// Shortcode para mostrar el plan
function shortcode_plan_dinamico_info() {
    return obtener_plan_usuario_actual_info();
}
add_shortcode('plan-dinamico', 'shortcode_plan_dinamico_info');

// Shortcode para mostrar el puntaje total del usuario
function shortcode_puntaje_usuario() {
    return obtener_puntaje_usuario_actual();
}
add_shortcode('puntaje-usuario', 'shortcode_puntaje_usuario');
