<?php
require 'config.php';
require_login();

$links = [
    'que-es' => 'Qué es',
    'methods' => 'Métodos anticonceptivos',
    'campaigns' => 'Campañas',
    'developers' => 'Desarrolladores',
    'chat' => 'Chatbot',
    'normativa' => 'Normativa e institucional',
    'myths' => 'Mitos y realidades',
    'centers' => 'Centros de atención',
    'stats' => 'Estadísticas e impacto',
    'quiz' => 'Cuestionario',
    'profile' => 'Mi información'
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>EduSex | CECyTEM</title>

    <link rel="stylesheet" href="style.css">
</head>

<body class="pagina-principal">

    <header class="barra-superior">
        <div class="marca">
            <div class="logo-cecytem">
                <img src="assents/img/LOGO.png" alt="Logotipo CECyTEM">
            </div>
            <div>
                <strong>CECyTEM</strong>
                <small>Plantel Villa Victoria</small>
            </div>
        </div>

        <div class="usuario">
            Hola, <?= e($_SESSION['name']) ?>
            <a href="logout.php">Cerrar sesión</a>
        </div>
    </header>

    <nav class="menu-principal">
        <?php foreach ($links as $k => $v): ?>
            <a href="section.php?p=<?= urlencode($k) ?>">
                <?= e($v) ?>
            </a>
        <?php endforeach; ?>

        <?php if (is_admin()): ?>
            <a href="admin.php">Administración</a>
        <?php endif; ?>
    </nav>

    <main class="contenido-principal">

        <section class="bienvenida">
            <div class="bienvenida-contenido">
                <span class="etiqueta">EDUCACIÓN · PREVENCIÓN · INFORMACIÓN</span>

                <h1>¡Bienvenido a EduSex!</h1>

                <h2>
                    Un espacio educativo creado para informarte,
                    aprender y tomar decisiones responsables
                    sobre tu salud y bienestar.
                </h2>
                <p>
                    Kenia Tenorio | Brenda Uribe | Lucero Vilchis | Mariale Orozco | María de Jésus Piña
                </p>
                <p>
                    Implementa Aplicaciones Web
                </p>
                <p>
                    Jésus Eduardo Álvarez García
                </p>

                <a class="boton-conocer" href="section.php?p=purpose">
                    Conoce nuestro Edu-Sex
                </a>
            </div>
        </section>

    </main>

    <footer class="pie-pagina">
        Proyecto educativo | CECyTEM Plantel Villa Victoria
    </footer>

</body>
</html>
