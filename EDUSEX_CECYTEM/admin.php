<?php
require_once 'config.php';
require_admin();

if (empty($_SESSION['csrf_admin'])) {
    $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_admin'];
$mensaje = '';
$error = '';

function admin_e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function admin_redirect() {
    header('Location: admin.php?ok=1');
    exit;
}

function guardarImagenAdmin($campo, $imagenActual = '') {
    if (empty($_FILES[$campo]) || $_FILES[$campo]['error'] === UPLOAD_ERR_NO_FILE) {
        return $imagenActual;
    }

    if ($_FILES[$campo]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo cargar la imagen.');
    }

    if ($_FILES[$campo]['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('La imagen supera el límite de 5 MB.');
    }

    $tmp = $_FILES[$campo]['tmp_name'];
    $info = @getimagesize($tmp);

    if (!$info) {
        throw new RuntimeException('El archivo seleccionado no es una imagen válida.');
    }

    $mime = $info['mime'] ?? '';

    $permitidos = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif'
    ];

    if (!isset($permitidos[$mime])) {
        throw new RuntimeException('Usa una imagen JPG, PNG, WEBP o GIF.');
    }

    $carpeta = __DIR__ . '/assents/img/uploads';

    if (!is_dir($carpeta) && !mkdir($carpeta, 0755, true)) {
        throw new RuntimeException('No se pudo crear assents/img/uploads.');
    }

    $nombre = 'edusex_' . bin2hex(random_bytes(12)) . '.' . $permitidos[$mime];

    if (!move_uploaded_file($tmp, $carpeta . '/' . $nombre)) {
        throw new RuntimeException('No se pudo guardar la imagen en el servidor.');
    }

    return 'uploads/' . $nombre;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
            throw new RuntimeException('La sesión del formulario venció. Recarga la página e inténtalo de nuevo.');
        }

        if (isset($_POST['save_content'])) {
            $slug = trim($_POST['slug'] ?? '');
            $title = trim($_POST['title'] ?? '');
            $body = trim($_POST['body'] ?? '');

            $stmt = $db->prepare('UPDATE content SET title = ?, body = ? WHERE slug = ?');
            $stmt->bind_param('sss', $title, $body, $slug);
            $stmt->execute();

            $mensaje = 'Información general guardada.';

        } elseif (isset($_POST['save_item']) || isset($_POST['add_item'])) {

            $id = (int)($_POST['id'] ?? 0);
            $section = trim($_POST['section_slug'] ?? '');

            $seccionesPermitidas = [
                'methods',
                'campaigns',
                'developers',
                'myths',
                'centers'
            ];

            if (!in_array($section, $seccionesPermitidas, true)) {
                throw new RuntimeException('Sección no válida.');
            }

            $title = trim($_POST['title'] ?? '');
            $alt = trim($_POST['alt_text'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $extra = trim($_POST['extra_text'] ?? '');
            $sort = max(0, (int)($_POST['sort_order'] ?? 0));
            $active = isset($_POST['active']) ? 1 : 0;
            $imageActual = trim($_POST['current_image'] ?? '');

            $image = guardarImagenAdmin('image_file', $imageActual);

            if ($title === '' || $description === '') {
                throw new RuntimeException('Completa al menos el título y la descripción.');
            }

            if (isset($_POST['add_item'])) {
                $stmt = $db->prepare(
                    'INSERT INTO section_items
                    (section_slug,title,image,alt_text,description,extra_text,sort_order,active)
                    VALUES (?,?,?,?,?,?,?,?)'
                );

                $stmt->bind_param(
                    'ssssssii',
                    $section,
                    $title,
                    $image,
                    $alt,
                    $description,
                    $extra,
                    $sort,
                    $active
                );

                $stmt->execute();

                $mensaje = 'Elemento agregado a la sección.';

            } else {
                $stmt = $db->prepare(
                    'UPDATE section_items
                    SET section_slug=?,title=?,image=?,alt_text=?,description=?,extra_text=?,sort_order=?,active=?
                    WHERE id=?'
                );

                $stmt->bind_param(
                    'ssssssiii',
                    $section,
                    $title,
                    $image,
                    $alt,
                    $description,
                    $extra,
                    $sort,
                    $active,
                    $id
                );

                $stmt->execute();

                $mensaje = 'Elemento actualizado.';
            }

        } elseif (isset($_POST['delete_item'])) {

            $id = (int)($_POST['id'] ?? 0);

            $stmt = $db->prepare('DELETE FROM section_items WHERE id=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();

            $mensaje = 'Elemento eliminado.';

        } elseif (isset($_POST['save_faq'])) {

            $id = (int)($_POST['id'] ?? 0);
            $question = trim($_POST['question'] ?? '');
            $answer = trim($_POST['answer'] ?? '');
            $active = isset($_POST['active']) ? 1 : 0;

            $stmt = $db->prepare(
                'UPDATE faqs SET question=?, answer=?, active=? WHERE id=?'
            );

            $stmt->bind_param('ssii', $question, $answer, $active, $id);
            $stmt->execute();

            $mensaje = 'Pregunta frecuente actualizada.';

        } elseif (isset($_POST['add_faq'])) {

            $question = trim($_POST['question'] ?? '');
            $answer = trim($_POST['answer'] ?? '');

            $stmt = $db->prepare(
                'INSERT INTO faqs(question,answer,active) VALUES(?,?,1)'
            );

            $stmt->bind_param('ss', $question, $answer);
            $stmt->execute();

            $mensaje = 'Pregunta frecuente agregada.';

        } elseif (isset($_POST['add_quiz'])) {

            $q = trim($_POST['question'] ?? '');
            $a = trim($_POST['option_a'] ?? '');
            $b = trim($_POST['option_b'] ?? '');
            $c = trim($_POST['option_c'] ?? '');
            $correct = $_POST['correct_option'] ?? 'A';

            if (!in_array($correct, ['A', 'B', 'C'], true)) {
                throw new RuntimeException('Respuesta correcta no válida.');
            }

            $stmt = $db->prepare(
                'INSERT INTO quiz_questions
                (question,option_a,option_b,option_c,correct_option)
                VALUES (?,?,?,?,?)'
            );

            $stmt->bind_param('sssss', $q, $a, $b, $c, $correct);
            $stmt->execute();

            $mensaje = 'Pregunta del cuestionario agregada.';

        } elseif (isset($_POST['delete_quiz'])) {

            $id = (int)($_POST['id'] ?? 0);

            $stmt = $db->prepare('DELETE FROM quiz_questions WHERE id=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();

            $mensaje = 'Pregunta del cuestionario eliminada.';
        }

    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}

if (isset($_GET['ok'])) {
    $mensaje = 'Cambios guardados correctamente.';
}

$secciones = [
    'methods' => 'Métodos anticonceptivos',
    'campaigns' => 'Campañas',
    'developers' => 'Desarrolladores',
    'myths' => 'Mitos y realidades',
    'centers' => 'Centros de atención'
];

$contenidoRows = $db->query(
    'SELECT slug,title,body FROM content ORDER BY id'
);

$itemsRows = $db->query(
    'SELECT * FROM section_items ORDER BY section_slug,sort_order,id'
);

$items = [];

if ($itemsRows) {
    while ($row = $itemsRows->fetch_assoc()) {
        $items[$row['section_slug']][] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administración | EduSex</title>

    <link rel="stylesheet" href="style.css">

    <style>
        .admin-wrap {
            width: min(1200px, 94%);
            margin: 30px auto 60px;
        }

        .admin-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            background: #245f8c;
            color: #fff;
            padding: 20px 24px;
            border-radius: 18px;
        }

        .admin-top h1 {
            margin: 0;
            color: #fff;
        }

        .admin-panel {
            background: #fff;
            border: 1px solid #d5e9fa;
            border-radius: 18px;
            padding: 22px;
            margin: 22px 0;
            box-shadow: 0 8px 24px rgba(40,95,145,.08);
        }

        .admin-panel h2 {
            color: #214f78;
            margin-top: 0;
        }

        .admin-item {
            border: 1px solid #dbe8f2;
            border-radius: 14px;
            padding: 17px;
            margin: 16px 0;
        }

        .admin-item-grid {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 18px;
            align-items: start;
        }

        .admin-item img {
            width: 150px;
            height: 125px;
            object-fit: cover;
            border-radius: 12px;
            background: #edf5fb;
        }

        .admin-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .admin-form-grid .full {
            grid-column: 1 / -1;
        }

        .admin-panel label {
            display: block;
            font-weight: 700;
            margin: 10px 0 5px;
        }

        .admin-panel input,
        .admin-panel textarea,
        .admin-panel select {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbdbea;
            border-radius: 9px;
            font: inherit;
        }

        .admin-panel textarea {
            min-height: 90px;
        }

        .admin-actions {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
            margin-top: 12px;
        }

        .admin-actions button,
        .admin-btn {
            border: 0;
            border-radius: 9px;
            padding: 10px 15px;
            background: #24618f;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }

        .admin-delete {
            background: #a83e48 !important;
        }

        .admin-note {
            color: #63798e;
            font-size: 13px;
        }

        .admin-alert {
            padding: 13px 16px;
            border-radius: 10px;
            background: #e6f6eb;
            color: #1c6536;
        }

        .admin-error {
            padding: 13px 16px;
            border-radius: 10px;
            background: #fff0f0;
            color: #9a3030;
        }

        .admin-thumb {
            max-width: 150px;
            display: block;
            margin: 8px 0;
        }

        .admin-nav {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin: 18px 0;
        }

        .admin-nav a {
            background: #e8f3fc;
            padding: 9px 13px;
            border-radius: 9px;
            color: #214f78;
            font-weight: 700;
        }

        @media(max-width:700px) {
            .admin-item-grid,
            .admin-form-grid {
                grid-template-columns: 1fr;
            }

            .admin-item img {
                width: 100%;
                height: 190px;
            }
        }
    </style>
</head>

<body>

<header class="admin-top" style="border-radius:0">
    <h1>Administración EduSex</h1>
    <a class="admin-btn" href="home.php">Volver al sitio</a>
</header>

<main class="admin-wrap">

    <?php if ($mensaje): ?>
        <p class="admin-alert"><?= admin_e($mensaje) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="admin-error"><?= admin_e($error) ?></p>
    <?php endif; ?>

    <nav class="admin-nav">
        <a href="#contenido">Textos generales</a>
        <a href="#elementos">Tarjetas e imágenes</a>
        <a href="#faq">Chatbot</a>
        <a href="#quiz">Cuestionario</a>
        <a href="#resultados">Resultados</a>
    </nav>

    <section class="admin-panel" id="contenido">

        <h2>Editar textos generales</h2>

        <p class="admin-note">
            Estos son los textos guardados en la tabla content.
            Se conservan tus secciones y el diseño original.
        </p>

        <?php if ($contenidoRows): ?>

            <?php while ($c = $contenidoRows->fetch_assoc()): ?>

                <details class="admin-item">

                    <summary>
                        <strong><?= admin_e($c['title']) ?></strong>
                        <span class="admin-note">
                            (<?= admin_e($c['slug']) ?>)
                        </span>
                    </summary>

                    <form method="post">

                        <input type="hidden" name="csrf"
                               value="<?= admin_e($csrf) ?>">

                        <input type="hidden" name="slug"
                               value="<?= admin_e($c['slug']) ?>">

                        <label>Título</label>

                        <input name="title"
                               value="<?= admin_e($c['title']) ?>">

                        <label>Contenido</label>

                        <textarea name="body"><?= admin_e($c['body']) ?></textarea>

                        <div class="admin-actions">
                            <button name="save_content" value="1">
                                Guardar texto
                            </button>
                        </div>

                    </form>

                </details>

            <?php endwhile; ?>

        <?php endif; ?>

    </section>

    <section class="admin-panel" id="elementos">

        <h2>Editar tarjetas e imágenes</h2>

        <p class="admin-note">
            Puedes cambiar título, descripción e imagen; también agregar
            o eliminar tarjetas. Las imágenes se guardan en
            <b>assents/img/uploads/</b>.
            Formatos permitidos: JPG, PNG, WEBP y GIF (máximo 5 MB).
        </p>

        <?php foreach ($secciones as $slug => $nombre): ?>

            <h3><?= admin_e($nombre) ?></h3>

            <?php if (!empty($items[$slug])): ?>

                <?php foreach ($items[$slug] as $it): ?>

                    <div class="admin-item">

                        <div class="admin-item-grid">

                            <div>

                                <?php if ($it['image']): ?>

                                    <img
                                        src="<?= admin_e('assents/img/' . $it['image']) ?>"
                                        alt="Imagen actual">

                                <?php else: ?>

                                    <div class="admin-note">
                                        Sin imagen
                                    </div>

                                <?php endif; ?>

                            </div>

                            <div>

                                <form method="post" enctype="multipart/form-data">

                                    <input type="hidden" name="csrf"
                                           value="<?= admin_e($csrf) ?>">

                                    <input type="hidden" name="id"
                                           value="<?= $it['id'] ?>">

                                    <input type="hidden" name="section_slug"
                                           value="<?= admin_e($slug) ?>">

                                    <input type="hidden" name="current_image"
                                           value="<?= admin_e($it['image']) ?>">

                                    <div class="admin-form-grid">

                                        <div class="full">
                                            <label>Título / afirmación</label>
                                            <input name="title" required
                                                   value="<?= admin_e($it['title']) ?>">
                                        </div>

                                        <div>
                                            <label>Texto alternativo de imagen</label>
                                            <input name="alt_text"
                                                   value="<?= admin_e($it['alt_text']) ?>">
                                        </div>

                                        <div>
                                            <label>Orden (número menor aparece primero)</label>
                                            <input type="number" name="sort_order"
                                                   min="0"
                                                   value="<?= $it['sort_order'] ?>">
                                        </div>

                                        <div class="full">
                                            <label>Descripción / realidad</label>
                                            <textarea name="description" required><?= admin_e($it['description']) ?></textarea>
                                        </div>

                                        <div class="full">
                                            <label>Texto adicional (semestre o búsqueda de ubicación)</label>
                                            <input name="extra_text"
                                                   value="<?= admin_e($it['extra_text']) ?>">
                                        </div>

                                        <div class="full">
                                            <label>Cambiar imagen</label>
                                            <input type="file" name="image_file"
                                                   accept="image/jpeg,image/png,image/webp,image/gif">

                                            <span class="admin-note">
                                                Deja vacío para conservar la imagen actual.
                                            </span>
                                        </div>

                                        <div class="full">
                                            <label>
                                                <input type="checkbox" name="active"
                                                       value="1" style="width:auto"
                                                       <?= $it['active'] ? 'checked' : '' ?>>
                                                Mostrar en el sitio
                                            </label>
                                        </div>

                                    </div>

                                    <div class="admin-actions">

                                        <button name="save_item" value="1">
                                            Guardar cambios
                                        </button>

                                </form>

                                <form method="post"
                                      onsubmit="return confirm('¿Eliminar este elemento?')">

                                    <input type="hidden" name="csrf"
                                           value="<?= admin_e($csrf) ?>">

                                    <input type="hidden" name="id"
                                           value="<?= $it['id'] ?>">

                                    <button class="admin-delete"
                                            name="delete_item" value="1">
                                        Eliminar
                                    </button>

                                </form>

                                    </div>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="admin-note">
                    No hay tarjetas registradas para esta sección.
                </p>

            <?php endif; ?>

            <details class="admin-item">

                <summary>
                    <strong>Agregar elemento a <?= admin_e($nombre) ?></strong>
                </summary>

                <form method="post" enctype="multipart/form-data">

                    <input type="hidden" name="csrf"
                           value="<?= admin_e($csrf) ?>">

                    <input type="hidden" name="section_slug"
                           value="<?= admin_e($slug) ?>">

                    <div class="admin-form-grid">

                        <div class="full">
                            <label>Título / afirmación</label>
                            <input name="title" required>
                        </div>

                        <div>
                            <label>Texto alternativo</label>
                            <input name="alt_text">
                        </div>

                        <div>
                            <label>Orden</label>
                            <input type="number" name="sort_order"
                                   min="0" value="99">
                        </div>

                        <div class="full">
                            <label>Descripción / realidad</label>
                            <textarea name="description" required></textarea>
                        </div>

                        <div class="full">
                            <label>Texto adicional</label>
                            <input name="extra_text">
                        </div>

                        <div class="full">
                            <label>Imagen</label>
                            <input type="file" name="image_file"
                                   accept="image/jpeg,image/png,image/webp,image/gif">
                        </div>

                    </div>

                    <div class="admin-actions">
                        <button name="add_item" value="1">
                            Agregar elemento
                        </button>
                    </div>

                </form>

            </details>

        <?php endforeach; ?>

    </section>

    <section class="admin-panel" id="faq">

        <h2>Preguntas frecuentes del chatbot</h2>

        <details class="admin-item">

            <summary>Agregar pregunta frecuente</summary>

            <form method="post">

                <input type="hidden" name="csrf"
                       value="<?= admin_e($csrf) ?>">

                <label>Pregunta</label>
                <input name="question" required>

                <label>Respuesta</label>
                <textarea name="answer" required></textarea>

                <div class="admin-actions">
                    <button name="add_faq" value="1">
                        Agregar pregunta
                    </button>
                </div>

            </form>

        </details>

        <?php
        $faqs = $db->query(
            'SELECT id,question,answer,active FROM faqs ORDER BY id'
        );

        if ($faqs):
            while ($f = $faqs->fetch_assoc()):
        ?>

            <details class="admin-item">

                <summary><?= admin_e($f['question']) ?></summary>

                <form method="post">

                    <input type="hidden" name="csrf"
                           value="<?= admin_e($csrf) ?>">

                    <input type="hidden" name="id"
                           value="<?= $f['id'] ?>">

                    <label>Pregunta</label>
                    <input name="question"
                           value="<?= admin_e($f['question']) ?>">

                    <label>Respuesta</label>
                    <textarea name="answer"><?= admin_e($f['answer']) ?></textarea>

                    <label>
                        <input type="checkbox" name="active"
                               value="1" style="width:auto"
                               <?= $f['active'] ? 'checked' : '' ?>>
                        Activa
                    </label>

                    <div class="admin-actions">
                        <button name="save_faq" value="1">
                            Guardar FAQ
                        </button>
                    </div>

                </form>

            </details>

        <?php
            endwhile;
        endif;
        ?>

    </section>

    <section class="admin-panel" id="quiz">

        <h2>Cuestionario</h2>

        <details class="admin-item">

            <summary>Agregar pregunta al cuestionario</summary>

            <form method="post">

                <input type="hidden" name="csrf"
                       value="<?= admin_e($csrf) ?>">

                <label>Pregunta</label>
                <textarea name="question" required></textarea>

                <label>Opción A</label>
                <input name="option_a" required>

                <label>Opción B</label>
                <input name="option_b" required>

                <label>Opción C</label>
                <input name="option_c" required>

                <label>Respuesta correcta</label>

                <select name="correct_option">
                    <option>A</option>
                    <option>B</option>
                    <option>C</option>
                </select>

                <div class="admin-actions">
                    <button name="add_quiz" value="1">
                        Agregar pregunta
                    </button>
                </div>

            </form>

        </details>

        <?php
        $qs = $db->query(
            'SELECT id,question FROM quiz_questions ORDER BY id'
        );

        if ($qs):
            while ($q = $qs->fetch_assoc()):
        ?>

            <div class="admin-item">

                <form method="post"
                      onsubmit="return confirm('¿Eliminar esta pregunta?')">

                    <input type="hidden" name="csrf"
                           value="<?= admin_e($csrf) ?>">

                    <input type="hidden" name="id"
                           value="<?= $q['id'] ?>">

                    <strong><?= admin_e($q['question']) ?></strong>

                    <div class="admin-actions">
                        <button class="admin-delete"
                                name="delete_quiz" value="1">
                            Eliminar pregunta
                        </button>
                    </div>

                </form>

            </div>

        <?php
            endwhile;
        endif;
        ?>

    </section>

    <section class="admin-panel" id="resultados">

        <h2>Resultados de usuarios</h2>

        <div style="overflow-x:auto">

            <table class="table">

                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Resultado</th>
                        <th>Fecha</th>
                    </tr>
                </thead>

                <tbody>

                    <?php
                    $rr = $db->query(
                        'SELECT r.score,r.total,r.created_at,u.name,u.username
                         FROM quiz_results r
                         LEFT JOIN users u ON u.id=r.user_id
                         ORDER BY r.created_at DESC'
                    );

                    if ($rr):
                        while ($x = $rr->fetch_assoc()):
                    ?>

                        <tr>
                            <td>
                                <?= admin_e($x['name'] ?? 'Usuario') ?>
                                (<?= admin_e($x['username'] ?? '') ?>)
                            </td>

                            <td>
                                <?= (int)$x['score'] ?>/<?= (int)$x['total'] ?>
                            </td>

                            <td>
                                <?= admin_e($x['created_at']) ?>
                            </td>
                        </tr>

                    <?php
                        endwhile;
                    endif;
                    ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>