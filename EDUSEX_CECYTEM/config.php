
<?php

/* =========================================
   1. CONFIGURACIÓN DE SESIÓN
========================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* =========================================
   2. CONEXIÓN A LA BASE DE DATOS
========================================= */

$host = 'localhost';
$usuario = 'root';
$password = '';
$base_datos = 'edusex_db';

$db = new mysqli(
    $host,
    $usuario,
    $password,
    $base_datos
);

if ($db->connect_errno) {
    http_response_code(500);

    exit(
        'No se pudo conectar con la base de datos. ' .
        'Verifica que MySQL esté iniciado y revisa config.php.'
    );
}

$db->set_charset('utf8mb4');

/* =========================================
   3. FUNCIÓN PARA PROTEGER TEXTO HTML
========================================= */

function e($valor) {
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

/* =========================================
   4. VERIFICAR INICIO DE SESIÓN
========================================= */

function require_login() {

    if (empty($_SESSION['user_id'])) {

        header('Location: index.php');
        exit;

    }

}

/* =========================================
   5. VERIFICAR SI ES ADMINISTRADOR
========================================= */

function is_admin() {

    return isset($_SESSION['role']) &&
           $_SESSION['role'] === 'admin';

}

/* =========================================
   6. PROTEGER PANEL ADMINISTRATIVO
========================================= */

function require_admin() {

    require_login();

    if (!is_admin()) {

        http_response_code(403);

        exit('Acceso no autorizado. No tienes permisos de administrador.');

    }

}

/* =========================================
   7. OBTENER CONTENIDO DE LAS SECCIONES
========================================= */

function get_content($db, $slug) {

    $sql = "SELECT title, body
            FROM content
            WHERE slug = ?
            LIMIT 1";

    $stmt = $db->prepare($sql);

    if (!$stmt) {
        error_log('Error al preparar consulta de contenido: ' . $db->error);
        return false;
    }

    $stmt->bind_param('s', $slug);

    if (!$stmt->execute()) {
        error_log('Error al consultar contenido: ' . $stmt->error);
        $stmt->close();
        return false;
    }

    $resultado = $stmt->get_result();

    $contenido = $resultado->fetch_assoc();

    $stmt->close();

    if (!$contenido) {
        return [
            'title' => 'Contenido pendiente',
            'body' => 'Esta sección todavía no tiene información registrada.'
        ];
    }

    return $contenido;

}

?>
