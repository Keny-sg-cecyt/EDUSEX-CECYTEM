
<?php
require_once 'config.php';
require_login();

$p = $_GET['p'] ?? 'que-es';

if ($p === 'quiz') {
    header('Location: quiz.php');
    exit;
}

if ($p === 'profile') {
    header('Location: profile.php');
    exit;
}

$secciones = [
    'purpose' => 'Qué es EduSex',
    'que-es' => 'Embarazo adolescente',
    'methods' => 'Métodos anticonceptivos',
    'campaigns' => 'Campañas',
    'developers' => 'Desarrolladores',
    'chat' => 'Chatbot',
    'normativa' => 'Normativa e institucional',
    'myths' => 'Mitos y realidades',
    'centers' => 'Centros de atención',
    'stats' => 'Estadísticas e impacto'
];

if (!isset($secciones[$p])) {
    $p = 'que-es';
}

$titulo = $secciones[$p];

$imagenes = 'assents/img/';

function imagenEdu($nombre, $alt = '') {
    return 'assents/img/' . $nombre;
}

/* Obtiene elementos editables del administrador. Si la tabla aún no existe o está vacía,
   conserva los elementos originales de esta página. */
function obtenerElementosEdu($db, $seccion) {
    try {
        $stmt = $db->prepare('SELECT title, image, alt_text, description, extra_text FROM section_items WHERE section_slug = ? AND active = 1 ORDER BY sort_order ASC, id ASC');
        if (!$stmt) return null;
        $stmt->bind_param('s', $seccion);
        if (!$stmt->execute()) { $stmt->close(); return null; }
        $resultado = $stmt->get_result();
        $elementos = [];
        while ($fila = $resultado->fetch_assoc()) $elementos[] = $fila;
        $stmt->close();
        return count($elementos) ? $elementos : null;
    } catch (Throwable $e) {
        return null;
    }
}

$nombreUsuario = $_SESSION['name'] ?? 'Usuario';

$faqs = [];

if ($p === 'chat') {
    $resultado = $db->query(
        "SELECT question, answer FROM faqs WHERE active = 1 ORDER BY id ASC"
    );

    if ($resultado) {
        while ($fila = $resultado->fetch_assoc()) {
            $faqs[] = $fila;
        }
    }
}

$contenido = get_content($db, $p);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= e($titulo) ?> | EduSex</title>

<link rel="stylesheet" href="style.css">

<style>
:root {
    --verde: #24618f;
    --verde2: #5b9ed1;
    --oscuro: #214f78;
    --menta: #e3f2ff;
    --fondo: #eaf5ff;
    --texto: #263b50;
    --gris: #657d94;
    --sombra: 0 12px 35px rgba(40,95,145,.12);
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #eaf5ff;
    color: var(--texto);
    font-family: "Segoe UI", Arial, sans-serif;
}

body::before,
body::after {
    display: none;
}

a {
    text-decoration: none;
}

/* ENCABEZADO */

.edu-header {
    background: linear-gradient(115deg, #14633c, #51c262);
    color: white;
    padding: 13px 4%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    box-shadow: 0 5px 22px rgba(40,90,130,.18);
    position: relative;
    z-index: 5;
}

.edu-brand {
    display: flex;
    align-items: center;
    gap: 12px;
}

.edu-brand img {
    width: 52px;
    height: 52px;
    object-fit: contain;
    background: white;
    padding: 5px;
    border-radius: 13px;
}

.edu-brand h2 {
    color: white;
    margin: 0;
    font-size: 23px;
}

.edu-brand span {
    display: block;
    font-size: 11px;
    opacity: .85;
}

.edu-nav {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 5px;
}

.edu-nav a {
    color: white;
    padding: 9px 11px;
    font-size: 13px;
    font-weight: 600;
    border-radius: 10px;
    transition: .25s;
}

.edu-nav a:hover,
.edu-nav a.activo {
    background: rgba(255,255,255,.20);
}

.edu-user {
    font-size: 13px;
    color: white;
    background: rgba(255,255,255,.13);
    padding: 9px 13px;
    border-radius: 12px;
}

/* CONTENEDOR GENERAL */

.edu-container {
    width: min(1440px, 96%);
    max-width: none;
    margin: 35px auto 60px;
}

.edu-intro {
    background: white;
    padding: 25px;
    border-radius: 20px;
    border: 1px solid #d5e9fa;
    box-shadow: var(--sombra);
    margin-bottom: 28px;
}

.edu-etiqueta,
.edu-tag {
    display: inline-block;
    color: var(--verde);
    background: var(--menta);
    padding: 7px 13px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 800;
}

.edu-title {
    font-size: clamp(30px, 5vw, 46px);
    color: var(--oscuro);
    margin: 13px 0;
}

.edu-subtitle {
    color: var(--gris);
    font-size: 16px;
    max-width: 750px;
    line-height: 1.7;
}

/* BOTONES */

.edu-btn {
    display: inline-block;
    padding: 12px 21px;
    border-radius: 12px;
    color: white;
    background: linear-gradient(120deg, var(--verde), var(--verde2));
    font-weight: 700;
    border: none;
    cursor: pointer;
    transition: .25s;
    margin-top: 8px;
}

.edu-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 9px 20px rgba(40,100,150,.20);
}

.edu-btn.secundario {
    background: white;
    color: var(--verde);
    border: 1px solid #cce0f0;
}

/* PORTADAS */

.edu-hero {
    display: grid;
    grid-template-columns: 1.05fr .95fr;
    align-items: center;
    gap: 35px;
    padding: 35px;
    border-radius: 26px;
    background: white;
    border: 1px solid #d5e9fa;
    box-shadow: var(--sombra);
    overflow: hidden;
}

.edu-hero img {
    width: 100%;
    height: 340px;
    object-fit: cover;
    border-radius: 20px;
}

.edu-hero h1 {
    font-size: clamp(27px, 4vw, 40px);
    color: var(--oscuro);
    margin: 12px 0;
}

.edu-hero p,
.edu-hero li {
    color: #61778c;
    line-height: 1.8;
}

.edu-hero.reverse {
    grid-template-columns: .95fr 1.05fr;
}

.edu-hero.reverse .edu-hero-image {
    order: 2;
}

/* TARJETAS */

.edu-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 22px;
    margin-top: 25px;
}

.edu-card {
    background: #fff;
    border: 1px solid #d5e9fa;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: var(--sombra);
    transition: .3s;
}

.edu-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 18px 35px rgba(40,90,140,.14);
}

.edu-card img {
    width: 100%;
    height: 205px;
    object-fit: cover;
    display: block;
}

.edu-card-body {
    padding: 21px;
}

.edu-card h3 {
    color: var(--oscuro);
    margin: 10px 0;
    font-size: 19px;
}

.edu-card p {
    color: var(--gris);
    line-height: 1.7;
    font-size: 14px;
}

.edu-section-title {
    margin: 48px 0 20px;
    text-align: center;
    background: white;
    padding: 18px;
    border-radius: 18px;
    border: 1px solid #d5e9fa;
}

.edu-section-title h2 {
    color: var(--oscuro);
    font-size: 29px;
}

.edu-section-title p {
    color: var(--gris);
}

/* TARJETAS ESPECIALES */

.metodo-card {
    position: relative;
}

.metodo-card img {
    height: 180px;
}

.numero {
    position: absolute;
    top: 14px;
    left: 14px;
    background: var(--verde);
    color: white;
    border-radius: 10px;
    padding: 7px 11px;
    font-weight: 800;
}

.campana-card img {
    height: 230px;
}

.developer-card {
    text-align: center;
}

.developer-card img {
    width: 145px;
    height: 145px;
    border-radius: 50%;
    object-fit: cover;
    border: 6px solid var(--menta);
    margin: 22px auto 10px;
}

.mito-card {
    padding: 20px;
}

.mito-card img {
    height: 170px;
    border-radius: 14px;
}

.mito {
    color: #bd5858 !important;
    font-weight: 800;
}

.realidad {
    color: var(--verde) !important;
    font-weight: 800;
}

/* ESPACIOS RESERVADOS PARA IMÁGENES */

.imagen-pendiente {
    width: 100%;
    height: 230px;
    background: #e3f2ff;
    border: 2px dashed #0d4810;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: #289a2a;
    font-weight: 700;
    padding: 15px;
}

.imagen-desarrollador-pendiente {
    width: 145px;
    height: 145px;
    margin: 22px auto 10px;
    border-radius: 50%;
    background: #e3f2ff;
    border: 3px dashed #0e491a;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: #2ea863;
    font-size: 12px;
    font-weight: 700;
    padding: 12px;
}

/* PANELES */

.normativa-panel {
    background: white;
    border: 1px solid #d5e9fa;
    border-radius: 22px;
    padding: 30px;
    box-shadow: var(--sombra);
    line-height: 1.8;
}

.normativa-item {
    padding: 19px;
    border-left: 5px solid var(--verde);
    background: #edf7ff;
    border-radius: 0 13px 13px 0;
    margin: 16px 0;
}

.normativa-item h3 {
    color: var(--oscuro);
    margin: 0 0 7px;
}

/* ESTADÍSTICAS */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: 18px;
    margin: 25px 0;
}

.stat-box {
    padding: 25px;
    background: linear-gradient(135deg,#397eae,#79b9e8);
    color: white;
    text-align: center;
    border-radius: 18px;
}

.stat-box h3,
.stat-box p {
    color: white;
}

/* CHATBOT */

.chat-layout {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 20px;
}

.chat-side,
.chat-main {
    background: white;
    border: 1px solid #d5e9fa;
    border-radius: 20px;
    box-shadow: var(--sombra);
    overflow: hidden;
}

.chat-side {
    padding: 20px;
}

.chat-side h3 {
    color: var(--oscuro);
}

.chat-main {
    display: flex;
    flex-direction: column;
    min-height: 520px;
}

.chat-head {
    padding: 18px 22px;
    background: linear-gradient(120deg,#285e89,#5b9ed1);
    color: white;
}

.chat-head strong {
    display: block;
    font-size: 17px;
}

.chat-head small {
    color: #e1f2ff;
}

.chat-messages {
    padding: 22px;
    flex: 1;
    overflow-y: auto;
    max-height: 420px;
    background: #f1f8ff;
}

.chat-bubble {
    padding: 12px 16px;
    max-width: 85%;
    border-radius: 15px;
    margin: 10px 0;
    line-height: 1.6;
    font-size: 14px;
    white-space: pre-line;
}

.chat-bubble.bot {
    background: white;
    border: 1px solid #e3edf7;
    border-bottom-left-radius: 4px;
}

.chat-bubble.user {
    background: #dceeff;
    margin-left: auto;
    border-bottom-right-radius: 4px;
}

.chat-form {
    display: flex;
    gap: 10px;
    padding: 15px;
    border-top: 1px solid #e7eee9;
}

.chat-form input {
    flex: 1;
    min-width: 0;
    margin: 0;
}

.pregunta-faq {
    display: block;
    width: 100%;
    padding: 10px;
    margin: 8px 0;
    border: 1px solid #d5e9fa;
    background: #f1f8ff;
    color: var(--oscuro);
    text-align: left;
    border-radius: 10px;
    cursor: pointer;
    font-size: 13px;
}

.pregunta-faq:hover {
    background: var(--menta);
}

/* PIE DE PÁGINA */

.edu-footer {
    background: #285e89;
    color: white;
    padding: 25px;
    text-align: center;
    font-size: 13px;
}

/* PÁGINA QUÉ ES EDUSEX */

.contenido-pagina {
    width: 100%;
}

.presentacion {
    text-align: center;
    padding: 35px 20px;
    margin-bottom: 28px;
    border-radius: 22px;
    background: linear-gradient(120deg,#397eae,#79b9e8);
    color: white;
}

.presentacion h1 {
    color: white;
    font-size: clamp(32px, 5vw, 48px);
    margin: 0 0 10px;
}

.presentacion p {
    color: white;
    font-size: 18px;
    margin: 0;
}

.campana-contenido {
    display: grid;
    grid-template-columns: minmax(280px, .9fr) minmax(0, 1.1fr);
    gap: 32px;
    align-items: center;
    padding: 30px;
    background: white;
    border: 1px solid #d5e9fa;
    border-radius: 24px;
    box-shadow: var(--sombra);
}

.campana-imagen img {
    display: block;
    width: 100%;
    min-height: 320px;
    max-height: 520px;
    object-fit: cover;
    border-radius: 18px;
}

.campana-texto h2,
.campana-texto h3 {
    color: var(--oscuro);
}

.campana-texto p,
.campana-texto li {
    color: var(--gris);
    line-height: 1.8;
}

.campana-texto ul {
    padding-left: 22px;
}

.campana-texto .frase {
    color: var(--verde);
    font-weight: 800;
    font-size: 17px;
    margin-top: 22px;
}

/* RESPONSIVE */

@media(max-width: 900px) {
    .edu-grid {
        grid-template-columns: repeat(2,1fr);
    }

    .edu-header {
        justify-content: center;
        text-align: center;
    }

    .edu-nav {
        width: 100%;
    }

    .chat-layout {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 700px) {
    .campana-contenido {
        grid-template-columns: 1fr;
        padding: 20px;
    }

    .campana-imagen img {
        min-height: 220px;
        max-height: 320px;
    }
}

@media(max-width: 650px) {
    .edu-container {
        width: 94%;
        margin-top: 22px;
    }

    .edu-hero,
    .edu-hero.reverse {
        grid-template-columns: 1fr;
        padding: 20px;
    }

    .edu-hero.reverse .edu-hero-image {
        order: 0;
    }

    .edu-hero img {
        height: 230px;
    }

    .edu-grid,
    .stats-grid {
        grid-template-columns: 1fr;
    }

    .edu-brand {
        justify-content: center;
    }

    .edu-nav a {
        font-size: 12px;
        padding: 8px;
    }

    .chat-form {
        flex-wrap: wrap;
    }

    .chat-form button {
        width: 100%;
    }
}
</style>
</head>

<body>

<header class="edu-header">

    <div class="edu-brand">
        <img src="<?= e($imagenes) ?>LOGO.png" alt="CECyTEM">
        <div>
            <h2>EduSex</h2>
            <span>CECyTEM · Plantel Villa Victoria</span>
        </div>
    </div>

    <nav class="edu-nav">
        <?php foreach ($secciones as $slug => $nombre): ?>
            <a class="<?= $p === $slug ? 'activo' : '' ?>"
               href="section.php?p=<?= e($slug) ?>">
                <?= e($nombre) ?>
            </a>
        <?php endforeach; ?>

        <a href="quiz.php">Cuestionario</a>
        <a href="profile.php">Mi información</a>
        <a href="home.php">Inicio</a>
        <?php if (is_admin()): ?>
            <a href="admin.php">Administración</a>
        <?php endif; ?>
    </nav>

    <div class="edu-user">
        Hola, <?= e($nombreUsuario) ?>
    </div>

</header>

<main class="edu-container">

<?php if ($p === 'purpose'): ?>

    <div class="contenido-pagina">

        <section class="presentacion">
            <h1>EDU-SEX</h1>
            <p>Informar es una forma de cuidar nuestra salud.</p>
        </section>

        <section class="campana-contenido">

            <div class="campana-imagen">
                <img src="<?= e($imagenes . 'cecyto.jpg') ?>"
                     alt="CECyTEM Plantel Villa Victoria">
            </div>

            <div class="campana-texto">
                <h2>Infórmate, cuídate y decide responsablemente</h2>

                <p>
                    Nuestra campaña tiene como objetivo informar
                    a los estudiantes del CECyTEM Plantel Villa Victoria
                    mediante esta página web sobre la importancia de
                    conocer las causas, consecuencias, riesgos y cómo
                    prevenir un embarazo adolescente a través de los métodos
                    anticonceptivos.
                </p>

                <p>
                    Esta página busca promover la educación sexual,
                    el autocuidado y la toma de decisiones
                    responsables mediante información clara
                    y confiable.
                </p>

                <h3>¿Qué queremos lograr?</h3>

                <ul>
                    <li>Promover el conocimiento de los métodos anticonceptivos.</li>
                    <li>Fomentar el autocuidado y la responsabilidad.</li>
                    <li>Prevenir embarazos no planeados.</li>
                    <li>Fomentar la toma de decisiones responsables.</li>
                    <li>Promover información confiable sobre salud sexual.</li>
                    <li>Resolver dudas de los estudiantes de manera respetuosa.</li>
                </ul>

                <p class="frase">
                    ¡Tu salud y tu futuro son importantes, infórmate y decide!
                </p>
            </div>

        </section>

    </div>

<?php elseif ($p === 'que-es'): ?>

    <div class="edu-intro">
        <span class="edu-etiqueta">Información y prevención</span>
        <h1 class="edu-title">La prevención del embarazo adolescente</h1>
        <p class="edu-subtitle">
            Conocer, prevenir y decidir también es parte de cuidar nuestra salud.
            La información confiable nos ayuda a tomar decisiones responsables
            sobre nuestro futuro.
        </p>
    </div>

    <section class="edu-hero">
        <div>
            <span class="edu-etiqueta">Conocimiento y prevención</span>
            <h1>¿Qué es el embarazo adolescente?</h1>
            <p>
                El embarazo adolescente ocurre cuando una persona queda embarazada
                durante esta etapa de la vida. Es un tema que involucra la salud,
                la educación, el entorno familiar y las oportunidades de desarrollo.
            </p>
            <p>
                La adolescencia es una etapa de cambios físicos, emocionales y
                sociales. Por eso es importante contar con información confiable,
                orientación y acceso a servicios de salud.
            </p>
            <p>
                Entre los factores que pueden relacionarse con el embarazo
                adolescente se encuentran la falta de información, las barreras
                para acceder a anticonceptivos, la desigualdad y la violencia.
            </p>
            <a href="section.php?p=methods" class="edu-btn">
                Conocer métodos anticonceptivos
            </a>
        </div>

        <img src="<?= e($imagenes) ?>QUE_ES.jpg"
             alt="Información sobre el embarazo adolescente">
    </section>

    <div class="edu-section-title">
        <h2>¿Por qué sucede?</h2>
        <p>Existen diferentes factores personales, familiares, educativos y sociales.</p>
    </div>

    <div class="edu-grid">

        <article class="edu-card">
            <img src="<?= e($imagenes) ?>faltainformacion.jpg" alt="Educación e información">
            <div class="edu-card-body">
                <span class="edu-tag">01 · Educación</span>
                <h3>Falta de información</h3>
                <p>
                    No contar con información clara sobre sexualidad, reproducción
                    y prevención puede dificultar la toma de decisiones informadas.
                </p>
            </div>
        </article>

        <article class="edu-card">
            <img src="<?= e($imagenes) ?>anticonceptivos.jpg" alt="Métodos anticonceptivos">
            <div class="edu-card-body">
                <span class="edu-tag">02 · Prevención</span>
                <h3>Dificultad para acceder a anticonceptivos</h3>
                <p>
                    La falta de acceso a métodos anticonceptivos y a orientación
                    profesional puede aumentar el riesgo de embarazos no planeados.
                </p>
            </div>
        </article>

        <article class="edu-card">
            <img src="<?= e($imagenes) ?>presionsocial.jpg" alt="Apoyo y decisiones personales">
            <div class="edu-card-body">
                <span class="edu-tag">03 · Entorno social</span>
                <h3>Presión social o de pareja</h3>
                <p>
                    La presión, la desigualdad y la falta de comunicación pueden
                    afectar la capacidad de tomar decisiones libres e informadas.
                </p>
            </div>
        </article>

        <article class="edu-card">
            <img src="<?= e($imagenes) ?>causas1.jpg" alt="Entorno familiar y social">
            <div class="edu-card-body">
                <span class="edu-tag">04 · Familia</span>
                <h3>Entorno familiar desfavorable</h3>
                <p>
                    La falta de comunicación, apoyo y acompañamiento puede aumentar
                    la vulnerabilidad de las y los adolescentes.
                </p>
            </div>
        </article>

        <article class="edu-card">
            <img src="<?= e($imagenes) ?>embarazoadolecente.jpg" alt="Prevención de la violencia">
            <div class="edu-card-body">
                <span class="edu-tag">05 · Derechos</span>
                <h3>Violencia o uniones tempranas</h3>
                <p>
                    La coerción, el abuso sexual y las uniones tempranas vulneran
                    derechos y pueden estar relacionados con embarazos a edades
                    tempranas.
                </p>
            </div>
        </article>

        <article class="edu-card">
            <img src="<?= e($imagenes) ?>futuro.jpg" alt="Proyecto de vida">
            <div class="edu-card-body">
                <span class="edu-tag">06 · Oportunidades</span>
                <h3>Desigualdad y falta de oportunidades</h3>
                <p>
                    Las barreras para continuar estudiando y acceder a servicios
                    pueden limitar las opciones y los proyectos de vida.
                </p>
            </div>
        </article>

    </div>

    <div class="edu-section-title">
        <h2>Riesgos y posibles complicaciones</h2>
        <p>Un embarazo durante la adolescencia requiere atención y seguimiento profesional.</p>
    </div>

    <section class="edu-hero reverse">
        <div>
            <h1>La atención médica es fundamental.</h1>
            <p>
                Algunos embarazos en adolescentes pueden presentar mayores
                probabilidades de complicaciones. Recibir atención médica
                oportuna permite identificar necesidades y cuidar la salud.
            </p>
            <p>Entre los posibles riesgos se encuentran:</p>
            <ul>
                <li>Mayor probabilidad de presión arterial alta durante el embarazo.</li>
                <li>Riesgo de anemia materna.</li>
                <li>Mayor posibilidad de parto prematuro.</li>
                <li>Posibles complicaciones durante el embarazo y el parto.</li>
                <li>Necesidad de seguimiento médico especializado.</li>
            </ul>
            <p>
                Estos riesgos no ocurren en todos los casos. Cada embarazo
                requiere valoración individual por personal de salud.
            </p>
        </div>

        <img class="edu-hero-image"
             src="<?= e($imagenes) ?>RIESGOS.jpg"
             alt="Orientación sobre los riesgos y la atención médica">
    </section>

    <div class="edu-section-title">
        <h2>¿Cómo puede afectar la vida de una adolescente?</h2>
        <p>Puede tener consecuencias en diferentes ámbitos de su vida.</p>
    </div>

    <div class="edu-grid">

        <article class="edu-card">
            <img src="<?= e($imagenes) ?>educacion.jpg" alt="Continuidad de los estudios">
            <div class="edu-card-body">
                <h3>Educación</h3>
                <p>
                    Puede dificultar la continuidad escolar debido a nuevas
                    responsabilidades y a la falta de apoyos.
                </p>
            </div>
        </article>

        <article class="edu-card">
            <img src="<?= e($imagenes) ?>familia.jpg" alt="Apoyo familiar">
            <div class="edu-card-body">
                <h3>Entorno familiar</h3>
                <p>
                    Puede generar cambios en la dinámica familiar y requerir
                    nuevas formas de organización y apoyo.
                </p>
            </div>
        </article>

        <article class="edu-card">
            <img src="<?= e($imagenes) ?>futuro.jpg" alt="Proyecto de vida">
            <div class="edu-card-body">
                <h3>Proyecto de vida</h3>
                <p>
                    Puede modificar los planes personales, académicos y
                    profesionales de la adolescente.
                </p>
            </div>
        </article>

    </div>

    <div class="edu-section-title">
        <h2>¿Cómo se puede prevenir?</h2>
        <p>La prevención comienza con información, respeto y acceso a servicios.</p>
    </div>

    <section class="edu-hero">
        <div>
            <h1>Informarse también es prevenir.</h1>
            <p>
                La prevención del embarazo adolescente requiere educación
                sexual integral, acceso a métodos anticonceptivos y servicios
                de salud adecuados.
            </p>
            <ul>
                <li>Recibir educación sexual basada en información confiable.</li>
                <li>Conocer los diferentes métodos anticonceptivos.</li>
                <li>Acudir a servicios de salud para recibir orientación.</li>
                <li>Respetar las decisiones y el consentimiento.</li>
                <li>Identificar situaciones de presión o violencia y buscar apoyo.</li>
            </ul>
            <a href="section.php?p=centers" class="edu-btn">
                Consultar centros de atención
            </a>
        </div>

        <img src="<?= e($imagenes) ?>prevencion.jpg"
             alt="Prevención y educación">
    </section>

    <div class="normativa-panel" style="margin-top:35px;text-align:center">
        <h2>Tu futuro también importa</h2>
        <p>
            Todas las personas adolescentes tienen derecho a recibir información,
            orientación y atención de salud sin discriminación. Aprender sobre
            prevención permite tomar decisiones informadas y construir un
            proyecto de vida.
        </p>
    </div>
        <div style="text-align:center; margin:40px auto 25px;">
        <a href="https://www.who.int/es/news-room/fact-sheets/detail/adolescent-pregnancy"
        class="edu-btn"
        target="_blank"
        rel="noopener noreferrer">
            Más información
        </a>
    </div>

<?php elseif ($p === 'methods'): ?>

    <div class="edu-intro">
        <span class="edu-etiqueta">Conoce tus opciones</span>
        <h1 class="edu-title">Métodos anticonceptivos</h1>
        <p class="edu-subtitle">
            Conoce qué son, cómo funcionan y para qué sirven.
        </p>
    </div>

    <section class="edu-hero">
        <div>
            <h1>Infórmate para decidir responsablemente.</h1>
            <p>
                Existen diferentes métodos anticonceptivos. Algunos ayudan a
                prevenir embarazos y el preservativo también ayuda a reducir
                el riesgo de infecciones de transmisión sexual.
            </p>
            <p>
                Para elegir un método, puedes recibir orientación confidencial
                de personal de salud capacitado.
            </p>
        </div>
        <img src="<?= e($imagenes) ?>metodos.jpg" alt="Educación sobre prevención">
    </section>

    <div class="edu-section-title">
        <h2>Tipos de métodos anticonceptivos</h2>
        <p>Explora las principales alternativas.</p>
    </div>

    <div class="edu-grid">

        <?php
        $metodos = [
            ['Preservativo externo','condon.jpg','Es una funda delgada que se coloca sobre el pene. Ayuda a evitar que el semen entre en la vagina y reduce el riesgo de ITS.'],
            ['Preservativo interno','condonf.jpg','Es una funda flexible que se coloca dentro de la vagina. Ayuda a prevenir embarazos y reduce el riesgo de ITS.'],
            ['Pastillas anticonceptivas','pastillas.jpg','Son medicamentos hormonales que se toman siguiendo indicaciones de salud. Ayudan a prevenir embarazos.'],
            ['Implante subdérmico','implante.jpg','Es una pequeña varilla que un profesional coloca debajo de la piel del brazo. Libera hormonas para prevenir embarazos.'],
            ['Inyección anticonceptiva','inyeccion.jpg','Es un método hormonal administrado mediante una inyección en los intervalos indicados por personal de salud.'],
            ['Parche anticonceptivo','parche.jpg','Es un parche que se coloca sobre la piel y libera hormonas para prevenir embarazos.'],
            ['DIU de cobre','diu.jpg','Es un pequeño dispositivo que un profesional coloca dentro del útero. No contiene hormonas y previene embarazos.'],
            ['DIU hormonal','diu1.jpg','Es un dispositivo intrauterino que libera una hormona y ofrece protección anticonceptiva durante varios años.'],
            ['Anticoncepción de emergencia','emergencia.jpg','Son métodos que pueden utilizarse después de una relación sexual sin protección o cuando falla un método. No protegen contra ITS.'],
            ['Métodos permanentes','pemanentes.jpg','Son procedimientos médicos destinados a brindar anticoncepción permanente. Requieren información y decisión libre e informada.'],
            ['Métodos basados en fertilidad','naturales.jpg','Consisten en identificar los días fértiles del ciclo menstrual. Su eficacia puede variar y no protegen contra ITS.']
        ];
        $elementosBD = obtenerElementosEdu($db, 'methods');
        if ($elementosBD !== null) {
            $metodos = array_map(fn($x) => [$x['title'], $x['image'], $x['description']], $elementosBD);
        }
        ?>

        <?php foreach ($metodos as $i => $m): ?>
            <article class="edu-card metodo-card">
                <span class="numero"><?= $i + 1 ?></span>
                <img src="<?= e($imagenes . $m[1]) ?>" alt="<?= e($m[0]) ?>">
                <div class="edu-card-body">
                    <span class="edu-tag">Método anticonceptivo</span>
                    <h3><?= e($m[0]) ?></h3>
                    <p><?= e($m[2]) ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <div style="text-align:center; margin:40px auto 25px;"> 
        <a href="https://www.gob.mx/salud/cnegssr/acciones-y-programas/fichas-informativas-metodos-anticonceptivos?utm_source=chatgpt.com"
        class="edu-btn"
        target="_blank"
        rel="noopener noreferrer">
            Más información
        </a>
    </div>

    <div class="normativa-panel" style="margin-top:35px">
        <h2>Recuerda</h2>
        <p>
            La mayoría de los métodos anticonceptivos no protege contra las ITS.
            El preservativo ayuda a reducir ese riesgo. Para elegir un método,
            consulta a personal de salud capacitado.
        </p>
    </div>


<?php elseif ($p === 'campaigns'): ?>

    <div class="edu-intro">
        <span class="edu-etiqueta">Participa y aprende</span>
        <h1 class="edu-title">Campañas EduSex</h1>
        <p class="edu-subtitle">
            Conoce nuestras campañas educativas.
        </p>
    </div>

    <section class="edu-hero">
        <div>
            <h1>Pequeñas acciones pueden generar grandes cambios.</h1>
            <p>
                Las campañas de EduSex buscan compartir información,
                promover el respeto y crear espacios de aprendizaje
                para toda la comunidad escolar.
            </p>
        </div>

        <img src="<?= e($imagenes) ?>embarazoadolecente.jpg"
             alt="Campañas educativas">
    </section>

    <div class="edu-section-title">
        <h2>Campañas realizadas para EDUSEX</h2>
        <p>
            Conoce las actividades que han formado parte de EDUSEX,
            una campaña de educación sexual. En cada apartado encontrarás
            imágenes y los pasos que se siguieron para realizar cada actividad.
        </p>
    </div>

    <section class="edu-section-title">
        <h2>ACTIVIDADES</h2>
        <p>
            Explora cada actividad realizada dentro del plantel y descubre
            cómo se organizó, preparó y presentó a la comunidad estudiantil.
        </p>
    </section>

    <div class="edu-grid">

        <?php
        $campanas = [
            [
                'titulo' => '1. Mural de prevención del embarazo',
                'imagen' => 'murall2.jpg',
                'alt' => 'Prevención del embarazo: mural',
                'texto' => 'Este mural se realizó con ayuda de varios estudiantes del plantel, miembros del Servicio Social Comunitario, como parte de sus prácticas. Asimismo, fue creado con materiales comprados que fueron solicitados por todo el equipo. Por ello, con el trabajo de todos los integrantes, se elaboró de manera creativa, responsable y eficaz, con el objetivo de informar, concientizar y ayudar a prevenir decisiones que dañen el futuro de los miembros del plantel.',
                'semestre' => 'Quinto semestre, Servicio Social Comunitario'
            ],
            [
                'titulo' => '2. Folletos de prevención',
                'imagen' => 'prevencion.jpg',
                'alt' => 'Prevención de embarazos: folleto',
                'texto' => 'Estos folletos se realizaron con el equipo del Servicio Social Comunitario. A través de la plataforma Canva, se elaboró un folleto sobre la prevención del embarazo, buscando información en distintas fuentes confiables. Además, se sacaron varias copias del folleto para entregarlas a los estudiantes dentro del plantel. Asimismo, se recopiló la evidencia correspondiente.',
                'semestre' => 'Quinto semestre, Servicio Social Comunitario'
            ],
            [
                'titulo' => '3. Folletos de planificación familiar',
                'imagen' => 'folleto23.jpg',
                'alt' => 'Planificación familiar: folleto',
                'texto' => 'Estos folletos se realizaron de manera individual. Yo elaboré uno mediante la plataforma Canva. Para ello, recopilé información necesaria sobre la planificación familiar y así empecé a organizar la información más relevante. Este folleto se imprimió varias veces para después repartirlo a varios estudiantes del plantel.',
                'semestre' => 'Quinto semestre, Actividad individual'
            ]
        ];
        $elementosBD = obtenerElementosEdu($db, 'campaigns');
        if ($elementosBD !== null) {
            $campanas = array_map(fn($x) => ['titulo'=>$x['title'], 'imagen'=>$x['image'], 'alt'=>$x['alt_text'], 'texto'=>$x['description'], 'semestre'=>$x['extra_text']], $elementosBD);
        }
        ?>

        <?php foreach ($campanas as $c): ?>
            <article class="edu-card campana-card">

                <img src="<?= e($imagenes) ?><?= e($c['imagen']) ?>"
                     alt="<?= e($c['alt']) ?>">

                <div class="edu-card-body">

                    <span class="edu-tag">Campaña EduSex</span>

                    <h3><?= e($c['titulo']) ?></h3>

                    <p><?= e($c['texto']) ?></p>

                    <p>
                        <strong><?= e($c['semestre']) ?></strong>
                    </p>

                </div>
            </article>
        <?php endforeach; ?>

    </div>


<?php elseif ($p === 'developers'): ?>

    <div class="edu-intro">
        <span class="edu-etiqueta">Nuestro equipo</span>
        <h1 class="edu-title">Galería de los desarrolladores</h1>
        <p class="edu-subtitle">
            Conoce las fotos que se tomaron durante su elaboración,
            sin dar demasiado contexto.
        </p>
    </div>

    <section class="edu-hero">
        <div>
            <h1>Detrás de EduSex hay un equipo con una idea.</h1>
        </div>

        <div class="imagen-pendiente">
            <img src="<?= $imagenes ?>actividad.jpg"
                alt="Fotografía de la actividad del equipo">
        </div>
    </section>

    <div class="edu-section-title">
        <h2>Conoce lo que vivieron los desarrolladores.</h2>
        <p>Proyecto EduSex.</p>
    </div>

    <div class="edu-grid">

        <?php
        $desarrolladores = [
            [
                'imagen' => 'cambiando.jpg',
                'alt' => 'Fotografía del desarrollador 1',
                'texto' => 'MOD: No sé qué le pasa al código.'
            ],
            [
                'imagen' => 'ayudando.jpg',
                'alt' => 'Fotografía del desarrollador 2',
                'texto' => 'MOD: Aportó ideas.'
            ],
            [
                'imagen' => 'bren_codigo.jpg',
                'alt' => 'Fotografía del desarrollador 3',
                'texto' => 'MOD: ¿Ya están los diagramas?'
            ],
            [
                'imagen' => 'mari_codigo.jpg',
                'alt' => 'Fotografía del desarrollador 4',
                'texto' => 'MOD: ¡Qué más hago!'
            ],
            [
                'imagen' => 'lucesita_codigo.jpg',
                'alt' => 'Fotografía del desarrollador 5',
                'texto' => 'MOD: Ayudó a programar.'
            ],
            [
                'imagen' => 'estresada.jpg',
                'alt' => 'Fotografía del desarrollador 6',
                'texto' => 'MOD: Estresadas.'
            ],
            [
                'imagen' => 'mucho_codigo.jpg',
                'alt' => 'Fotografía del desarrollador 7',
                'texto' => 'MOD: Mucho código.'
            ],
            [
                'imagen' => 'asiendo_codigo.jpg',
                'alt' => 'Fotografía del desarrollador 8',
                'texto' => 'MOD: Concentrada.'
            ],
            [
                'imagen' => 'pensando.jpg',
                'alt' => 'Fotografía del desarrollador 9',
                'texto' => 'MOD: ¿Qué más hago?'
            ]
        ];
        $elementosBD = obtenerElementosEdu($db, 'developers');
        if ($elementosBD !== null) {
            $desarrolladores = array_map(fn($x) => ['imagen'=>$x['image'], 'alt'=>$x['alt_text'], 'texto'=>$x['description']], $elementosBD);
        }
        ?>

        <?php foreach ($desarrolladores as $i => $d): ?>

            <article class="edu-card developer-card">

                <img
                    src="<?= $imagenes . e($d['imagen']) ?>"
                    alt="<?= e($d['alt']) ?>"
                    class="developer-img"
                >

                <div class="edu-card-body">
                    <span class="edu-tag">Equipo EduSex</span>

                    <h3>Fotografía <?= $i + 1 ?></h3>

                    <p><?= e($d['texto']) ?></p>
                </div>

            </article>

        <?php endforeach; ?>

    </div>

    <div class="normativa-panel" style="margin-top:30px;text-align:center">
        <h2>Un proyecto creado para informar y aprender</h2>
        <p>EduSex combina tecnología, educación y responsabilidad social.</p>
    </div>
<?php elseif ($p === 'normativa'): ?>

    <div class="edu-intro">
        <span class="edu-etiqueta">Derechos e instituciones</span>
        <h1 class="edu-title">Normativa e institucional</h1>
        <p class="edu-subtitle">
            Conoce la importancia de los derechos, la orientación y los servicios de salud.
        </p>
    </div>

    <section class="edu-hero reverse">
        <div>
            <h1>La educación y la salud son derechos.</h1>
            <p>
                Las y los adolescentes tienen derecho a recibir información
                adecuada, orientación y atención en salud sexual y reproductiva,
                con respeto a su dignidad y privacidad.
            </p>
            <p>
                La atención debe ofrecerse sin discriminación, con información
                clara y respetando los derechos de cada persona.
            </p>
        </div>
        <img class="edu-hero-image"
             src="<?= e($imagenes) ?>normativa.jpg"
             alt="Derechos y orientación institucional">
    </section>

    <div class="edu-section-title">
        <h2>Principios importantes</h2>
    </div>

    <div class="normativa-panel">

        <div class="normativa-item">
            <h3>Derecho a la salud</h3>
            <p>Todas las personas tienen derecho a recibir atención y orientación para cuidar su salud.</p>
        </div>

        <div class="normativa-item">
            <h3>Derecho a la información</h3>
            <p>La información sobre salud debe ser comprensible, adecuada y basada en conocimientos confiables.</p>
        </div>

        <div class="normativa-item">
            <h3>Igualdad y no discriminación</h3>
            <p>La atención debe brindarse con respeto, sin distinciones injustificadas.</p>
        </div>

        <div class="normativa-item">
            <h3>Privacidad y confidencialidad</h3>
            <p>Los servicios de salud deben proteger la información personal conforme a las disposiciones aplicables.</p>
        </div>

        <div class="normativa-item">
            <h3>Consentimiento informado</h3>
            <p>Las decisiones relacionadas con la atención deben explicarse de forma clara y respetar los derechos de las personas.</p>
        </div>

    </div>

    <div class="normativa-panel" style="margin-top:25px">
        <h2>Instituciones y recursos de consulta</h2>
        <p>
            Puedes consultar información oficial en la Secretaría de Salud,
            CENSIDA y UNICEF México.
        </p>
        <a class="edu-btn" href="https://www.gob.mx/salud" target="_blank" rel="noopener">Secretaría de Salud</a>
        <a class="edu-btn secundario" href="https://www.gob.mx/censida" target="_blank" rel="noopener">CENSIDA</a>
        <a class="edu-btn secundario" href="https://www.unicef.org/mexico/" target="_blank" rel="noopener">UNICEF México</a>
    </div>

<?php elseif ($p === 'myths'): ?>

    <div class="edu-intro">
        <span class="edu-etiqueta">Aprende a identificar información falsa</span>
        <h1 class="edu-title">Mitos y realidades</h1>
        <p class="edu-subtitle">
            No toda la información que circula es verdadera. Aprende a distinguir los mitos de los hechos.
        </p>
    </div>

    <section class="edu-hero">
        <div>
            <h1>Una buena decisión comienza con información confiable.</h1>
            <p>
                Los mitos pueden generar confusión. Por eso es importante consultar
                fuentes confiables y acudir a profesionales de salud cuando tengas dudas.
            </p>
        </div>
        <img src="<?= e($imagenes) ?>mito1.jpg" alt="Mitos y realidades">
    </section>

    <div class="edu-section-title">
        <h2>10 mitos que debes conocer</h2>
        <p>Lee cada afirmación y descubre su realidad.</p>
    </div>

    <div class="edu-grid">

        <?php
        $mitos = [
            ['¿El preservativo solamente evita embarazos?','No. También ayuda a reducir el riesgo de muchas infecciones de transmisión sexual.','mito1.jpg'],
            ['¿La primera relación sexual no puede producir un embarazo?','Falso. Un embarazo puede ocurrir desde la primera relación sexual con posibilidad de fecundación.','mito2.jpg'],
            ['¿Los anticonceptivos hormonales protegen contra ITS?','No. Los métodos hormonales previenen embarazos, pero no protegen contra infecciones de transmisión sexual.','mito3.jpg'],
            ['¿La anticoncepción de emergencia es para uso habitual?','No está diseñada para sustituir un método anticonceptivo regular. Es una opción de emergencia.','mito4.jpg'],
            ['¿Todas las personas deben utilizar el mismo método?','No. La elección depende de las necesidades, preferencias y condiciones de cada persona.','mito5.jpg'],
            ['¿Hablar de educación sexual fomenta conductas irresponsables?','La educación sexual brinda información para tomar decisiones informadas, responsables y respetuosas.','mito6.jpg'],
            ['¿Los métodos anticonceptivos causan infertilidad permanente?','La mayoría de los métodos reversibles no causa infertilidad permanente.','mito7.jpg'],
            ['¿Se puede saber si alguien tiene una ITS solamente por su apariencia?','No. Algunas infecciones pueden no presentar síntomas. Las pruebas médicas son importantes.','mito8.jpg'],
            ['¿El consentimiento puede retirarse?','Sí. El consentimiento debe ser libre y puede cambiarse o retirarse en cualquier momento.','mito9.jpg'],
            ['¿Buscar orientación en salud es motivo de vergüenza?','No. Solicitar información y atención profesional es una decisión responsable.','mito10.jpg']
        ];
        $elementosBD = obtenerElementosEdu($db, 'myths');
        if ($elementosBD !== null) {
            $mitos = array_map(fn($x) => [$x['title'], $x['description'], $x['image']], $elementosBD);
        }
        ?>

        <?php foreach ($mitos as $i => $m): ?>
            <article class="edu-card mito-card">
                <img src="<?= e($imagenes . $m[2]) ?>"
                     alt="Ilustración sobre mitos y realidades">
                <span class="edu-tag">Mito <?= $i + 1 ?></span>
                <p class="mito"><?= e($m[0]) ?></p>
                <p class="realidad">Realidad:</p>
                <p><?= e($m[1]) ?></p>
            </article>
        <?php endforeach; ?>

    </div>
    <div style="text-align:center; margin:40px auto 25px;">
        <a href="https://puntogenero.mujeres.gob.mx/docs/libres-seguras/LYS_MITOS%20Y%20REALIDADES.pdf?utm_source=chatgpt.com#page=1"
        class="edu-btn"
        target="_blank"
        rel="noopener noreferrer">
            Más información
        </a>
    </div>

<?php elseif ($p === 'centers'): ?>

    <div class="edu-intro">
        <span class="edu-etiqueta">Orientación y atención</span>
        <h1 class="edu-title">Centros de atención</h1>
        <p class="edu-subtitle">
            Conoce los servicios a los que puedes acudir para recibir orientación y atención profesional.
        </p>
    </div>

    <section class="edu-hero">
        <div>
            <h1>Tu salud merece atención y orientación.</h1>
            <p>
                Los centros y servicios de salud pueden brindar orientación sobre
                salud sexual y reproductiva, anticoncepción, prevención de ITS y atención médica.
            </p>
            <p>
                Verifica los servicios, horarios y requisitos directamente con la institución antes de acudir.
            </p>
        </div>
        <img src="<?= e($imagenes) ?>centro1.jpg" alt="Servicios de atención en salud">
    </section>

    <div class="edu-section-title">
        <h2>Servicios que puedes buscar</h2>
        <p>Opciones de atención para recibir orientación.</p>
    </div>

    <div class="edu-grid">

        <?php
        $centros = [
            ['Centros de salud','centro1.jpg','Orientación general, consultas y servicios de salud.','centros de salud en Villa Victoria Estado de México'],
            ['Servicios de planificación familiar','centro2.jpg','Información y orientación sobre métodos anticonceptivos.','planificación familiar en Villa Victoria Estado de México'],
            ['Servicios de atención a adolescentes','centro3.jpg','Orientación adecuada para adolescentes y jóvenes.','servicios amigables para adolescentes Villa Victoria Estado de México'],
            ['Servicios de prevención de ITS','centro4.jpg','Información, prevención y orientación sobre ITS.','pruebas ITS centros de salud Villa Victoria Estado de México'],
            ['Instituciones de salud pública','centro5.jpg','Acceso a información y servicios de instituciones públicas.','instituciones de salud pública Villa Victoria Estado de México'],
            ['Centro de Salud Urbano Toluca','centro6.jpg','Centro de atención de salud. Consulta directamente los servicios disponibles, horarios y requisitos antes de acudir.','Centro de Salud Urbano Toluca Estado de México']
        ];
        $elementosBD = obtenerElementosEdu($db, 'centers');
        if ($elementosBD !== null) {
            $centros = array_map(fn($x) => [$x['title'], $x['image'], $x['description'], $x['extra_text']], $elementosBD);
        }
        ?>

        <?php foreach ($centros as $c): ?>
            <article class="edu-card">
                <img src="<?= e($imagenes . $c[1]) ?>" alt="<?= e($c[0]) ?>">
                <div class="edu-card-body">
                    <span class="edu-tag">Servicio de salud</span>
                    <h3><?= e($c[0]) ?></h3>
                    <p><?= e($c[2]) ?></p>
                    <a class="edu-btn"
                       href="<?= e('https://www.google.com/maps/search/?api=1&query=' . rawurlencode($c[3])) ?>"
                       target="_blank" rel="noopener">
                        Buscar ubicación
                    </a>
                </div>
            </article>
        <?php endforeach; ?>

    </div>

    <div class="normativa-panel" style="margin-top:30px">
        <h2>Antes de acudir</h2>
        <p>
            Confirma que el establecimiento exista, sus horarios y los servicios disponibles.
            Los enlaces muestran búsquedas en mapas, no direcciones verificadas de centros específicos.
        </p>
    </div>
    <div style="text-align:center; margin:40px auto;">
        <a href="https://edomex.gob.mx/ubicacion-unidades-medicas-edomex"
        class="edu-btn"
        target="_blank"
        rel="noopener noreferrer">
            Más información sobre centros de salud
        </a>
    </div>

<?php elseif ($p === 'stats'): ?>

    <div class="edu-intro">
        <span class="edu-etiqueta">Conoce la realidad en México</span>
        <h1 class="edu-title">Estadísticas e impacto</h1>
        <p class="edu-subtitle">
            Conoce las cifras del embarazo adolescente en México,
            sus principales consecuencias y los retos que enfrenta la sociedad.
        </p>
    </div>

    <section class="edu-hero reverse">
        <div>
            <h1>El embarazo adolescente: una realidad que debemos conocer.</h1>

            <p>
                El embarazo adolescente es un tema importante de salud pública
                en México. Está relacionado con distintos factores, como la
                falta de acceso a información, las desigualdades sociales,
                la violencia y las dificultades para recibir orientación
                y servicios de salud sexual y reproductiva.
            </p>

            <p>
                Conocer las estadísticas permite comprender la dimensión
                del problema y reconocer la importancia de la educación,
                la prevención y el acceso a servicios de salud.
            </p>
        </div>

        <img class="edu-hero-image"
             src="<?= e($imagenes) ?>estadisticas.jpg"
             alt="Estadísticas del embarazo adolescente en México">
    </section>

    <div class="edu-section-title">
        <h2>El embarazo adolescente en cifras</h2>
        <p>
            Algunos datos oficiales publicados por el INEGI y el CONAPO.
        </p>
    </div>

    <div class="stats-grid">

        <div class="stat-box">
            <h3>89,527</h3>
            <p>
                Nacimientos registrados en 2024 de madres de entre
                10 y 17 años en México.
            </p>
        </div>

        <div class="stat-box">
            <h3>5,983</h3>
            <p>
                Nacimientos registrados en 2024 de niñas de entre
                10 y 14 años.
            </p>
        </div>

        <div class="stat-box">
            <h3>10.1</h3>
            <p>
                Nacimientos por cada mil mujeres de 10 a 17 años
                durante 2024.
            </p>
        </div>

        <div class="stat-box">
            <h3>14.6 %</h3>
            <p>
                De los nacimientos registrados en 2024 correspondieron
                a madres menores de 20 años.
            </p>
        </div>

    </div>

    <div class="edu-section-title">
        <h2>Diferencias y desigualdad</h2>
        <p>
            Las condiciones sociales y el acceso a la educación y a los
            servicios de salud influyen en esta problemática.
        </p>
    </div>

    <div class="stats-grid">

        <div class="stat-box">
            <h3>45.2</h3>
            <p>
                Nacimientos por cada mil mujeres de 15 a 19 años
                en México, según la ENADID 2023, para el periodo
                2020-2022.
            </p>
        </div>

        <div class="stat-box">
            <h3>90.3</h3>
            <p>
                Nacimientos por cada mil adolescentes de 15 a 19 años
                hablantes de lengua indígena, según la ENADID 2023.
            </p>
        </div>

    </div>

    <div class="normativa-panel">

        <h2>¿Qué impacto tiene el embarazo adolescente?</h2>

        <p>
            <strong>Salud:</strong> El embarazo durante la adolescencia
            requiere atención médica adecuada, ya que puede presentar
            mayores riesgos para la salud de la madre y del bebé.
        </p>

        <p>
            <strong>Educación:</strong> La maternidad o paternidad temprana
            puede dificultar la continuidad de los estudios y reducir
            las oportunidades de formación académica.
        </p>

        <p>
            <strong>Economía:</strong> La llegada de un hijo o hija implica
            nuevas responsabilidades y gastos, lo que puede aumentar
            las dificultades económicas de las familias.
        </p>

        <p>
            <strong>Sociedad:</strong> El embarazo adolescente está relacionado
            con desigualdades sociales. La falta de oportunidades, la
            discriminación y la violencia pueden aumentar la vulnerabilidad
            de niñas y adolescentes.
        </p>

        <p>
            <strong>Desarrollo personal:</strong> La maternidad y paternidad
            tempranas pueden modificar los planes personales, familiares
            y profesionales de las y los adolescentes.
        </p>

    </div>

    <div class="normativa-panel">

        <h2>La importancia de la prevención</h2>

        <p>
            Prevenir el embarazo adolescente requiere educación sexual
            integral, información científica y confiable, acceso a métodos
            anticonceptivos, servicios de salud adecuados y orientación
            sin prejuicios.
        </p>

        <p>
            También es importante promover relaciones basadas en el respeto,
            la igualdad y el consentimiento, así como garantizar que niñas,
            niños y adolescentes puedan tomar decisiones informadas y libres
            de presiones.
        </p>

    </div>

    <div class="normativa-panel">

        <h2>Fuentes de información</h2>

        <p>
            Los datos presentados fueron obtenidos de instituciones oficiales:
        </p>

        <p>
            <strong>INEGI:</strong>
            <a href="https://www.inegi.org.mx/contenidos/saladeprensa/boletines/2025/enr/enr2024_RR.pdf"
               target="_blank" rel="noopener">
                Estadística de Nacimientos Registrados 2024.
            </a>
        </p>

        <p>
            <strong>INEGI:</strong>
            <a href="https://www.inegi.org.mx/contenidos/saladeprensa/aproposito/2025/EAP_EmbAdolesnt25.pdf"
               target="_blank" rel="noopener">
                Estadísticas sobre el embarazo no planificado en adolescentes, 2025.
            </a>
        </p>

        <p>
            <strong>CONAPO:</strong>
            <a href="https://www.gob.mx/conapo/articulos/dia-mundial-de-prevencion-del-embarazo-en-adolescentes-26-de-septiembre-2024"
               target="_blank" rel="noopener">
                Día Mundial de Prevención del Embarazo en Adolescentes.
            </a>
        </p>

    </div>


<?php elseif ($p === 'chat'): ?>

    <div class="edu-intro">
        <span class="edu-etiqueta">Tu espacio de orientación</span>
        <h1 class="edu-title">Chatbot EduSex</h1>
        <p class="edu-subtitle">
            Resuelve tus dudas, aprende y encuentra información
            sobre educación y salud sexual.
        </p>
    </div>

    <div class="chat-layout">

        <aside class="chat-side">
            <h3>Preguntas frecuentes</h3>

            <p>
                Selecciona alguna pregunta para consultar su respuesta.
            </p>

            <div id="listaFaq">
                <?php foreach ($faqs as $i => $faq): ?>
                    <button class="pregunta-faq"
                        type="button"
                        onclick="preguntarFaq(<?= $i ?>)">
                        <?= e($faq['question']) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <?php if (empty($faqs)): ?>
                <p>
                    Todavía no hay preguntas registradas.
                    Puedes agregarlas desde la tabla faqs
                    de tu base de datos.
                </p>
            <?php endif; ?>
        </aside>

        <section class="chat-main">

            <div class="chat-head">
                <strong>EduSex · Asistente virtual</strong>
                <small>Orientación educativa para ti</small>
            </div>

            <div class="chat-messages" id="chatMessages">
                <div class="chat-bubble bot">
                    ¡Hola! Bienvenido al chatbot de EduSex.

                    Puedes preguntarme sobre métodos anticonceptivos,
                    prevención, consentimiento y salud sexual.

                    ¿Qué te gustaría conocer?
                </div>
            </div>

            <form class="chat-form" id="chatForm">
                <input
                    type="text"
                    id="chatInput"
                    placeholder="Escribe tu pregunta..."
                    autocomplete="off"
                    required
                >

                <button type="submit" class="edu-btn">
                    Enviar
                </button>
            </form>

        </section>

    </div>

    <!-- ENLACE A GEMINI -->

    <section class="gemini-card">
        <div>
            <h3>¿Quieres explorar otra herramienta?</h3>
            <p>
                También puedes visitar Gemini para realizar otras
                consultas y explorar sus herramientas de inteligencia artificial.
            </p>
        </div>

        <a
            href="https://gemini.google.com/"
            target="_blank"
            rel="noopener noreferrer"
            class="gemini-link"
        >
            Visitar Gemini ↗
        </a>
    </section>

    <p class="chat-nota">
        Recuerda: este chatbot ofrece orientación educativa.
        Para dudas personales sobre salud, consulta a profesionales
        de salud capacitados.
    </p>

    <script>
    const preguntasEdu = <?= json_encode(
        $faqs,
        JSON_UNESCAPED_UNICODE |
        JSON_HEX_TAG |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_HEX_AMP
    ) ?>;

    const mensajes = document.getElementById('chatMessages');
    const entrada = document.getElementById('chatInput');

    function agregarMensaje(texto, tipo) {
        const burbuja = document.createElement('div');

        burbuja.className = 'chat-bubble ' + tipo;
        burbuja.textContent = texto;

        mensajes.appendChild(burbuja);
        mensajes.scrollTop = mensajes.scrollHeight;
    }

    function normalizar(texto) {
        return texto.toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[¿?¡!.,;:]/g, '')
            .trim();
    }

    function responder(pregunta) {
        const texto = normalizar(pregunta);

        if (!texto) return;

        agregarMensaje(pregunta, 'user');

        let mejor = null;
        let mejorPuntaje = 0;

        const palabras = texto.split(/\s+/)
            .filter(p => p.length > 2);

        preguntasEdu.forEach(faq => {
            const q = normalizar(faq.question);
            let puntaje = 0;

            palabras.forEach(palabra => {
                if (q.includes(palabra)) {
                    puntaje++;
                }
            });

            if (q.includes(texto) || texto.includes(q)) {
                puntaje += 5;
            }

            if (puntaje > mejorPuntaje) {
                mejorPuntaje = puntaje;
                mejor = faq;
            }
        });

        if (mejor && mejorPuntaje > 0) {
            agregarMensaje(mejor.answer, 'bot');
        } else {
            agregarMensaje(
                'No encontré una respuesta exacta en mis preguntas frecuentes. ' +
                'Intenta escribir tu pregunta de otra manera o consulta ' +
                'a personal de salud capacitado.',
                'bot'
            );
        }
    }

    document.getElementById('chatForm').addEventListener('submit', function(e) {
        e.preventDefault();

        const texto = entrada.value.trim();

        if (!texto) return;

        responder(texto);

        entrada.value = '';
        entrada.focus();
    });

    function preguntarFaq(indice) {
        const faq = preguntasEdu[indice];

        if (!faq) return;

        responder(faq.question);
    }
    </script>

<?php endif; ?>


</main>

<footer class="edu-footer">
    <strong>EduSex · CECyTEM Plantel Villa Victoria</strong>
    <p>Educación, prevención, respeto e información.</p>
</footer>

</body>
</html>
