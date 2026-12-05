
<?php
require_once 'config.php';
require_login();

$score = 0;
$total = 0;
$porcentaje = 0;
$done = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $respuestas = $_POST['q'] ?? [];

    if (!is_array($respuestas)) {
        $respuestas = [];
    }

    $consulta = $db->query(
        'SELECT id, correct_option FROM quiz_questions ORDER BY id'
    );

    if (!$consulta) {
        exit('No se pudieron consultar las preguntas.');
    }

    $total = $consulta->num_rows;
    $respuestasGuardadas = [];

    while ($pregunta = $consulta->fetch_assoc()) {

        $id = (int) $pregunta['id'];
        $correcta = $pregunta['correct_option'];
        $seleccionada = $respuestas[$id] ?? '';

        if (!in_array($seleccionada, ['A', 'B', 'C'], true)) {
            $seleccionada = '';
        }

        $respuestasGuardadas[$id] = $seleccionada;

        if ($seleccionada === $correcta) {
            $score++;
        }
    }

    if ($total > 0) {

        $porcentaje = round(($score / $total) * 100);

        $json = json_encode(
            $respuestasGuardadas,
            JSON_UNESCAPED_UNICODE
        );

        $usuarioId = (int) $_SESSION['user_id'];

        $guardar = $db->prepare(
            'INSERT INTO quiz_results
            (user_id, score, total, answers_json)
            VALUES (?, ?, ?, ?)'
        );

        if ($guardar) {
            $guardar->bind_param(
                'iiis',
                $usuarioId,
                $score,
                $total,
                $json
            );

            if ($guardar->execute()) {
                $done = true;
            } else {
                $error = 'No se pudo guardar tu resultado.';
            }

            $guardar->close();
        } else {
            $error = 'No se pudo preparar el registro del resultado.';
        }

    } else {
        $error = 'Todavía no hay preguntas registradas.';
    }
}

// Consultar preguntas
$r = $db->query(
    'SELECT id, question, option_a, option_b, option_c
    FROM quiz_questions
    ORDER BY id'
);

if (!$r) {
    exit('No se pudieron cargar las preguntas.');
}

$totalPreguntas = $r->num_rows;
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cuestionario | EduSex</title>

    <link rel="stylesheet" href="style.css">

    <style>
        body {
            background: #edf5ef;
            font-family: Arial, sans-serif;
        }

        .quiz-contenedor {
            max-width: 850px;
            margin: 30px auto;
            padding: 15px;
        }

        .quiz-cabecera {
            background: linear-gradient(135deg, #145c35, #269653);
            color: white;
            padding: 30px;
            border-radius: 18px;
            margin-bottom: 22px;
        }

        .quiz-cabecera h1 {
            margin-top: 0;
        }

        .quiz-info {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 18px;
        }

        .quiz-info span {
            background: #ffffff25;
            padding: 9px 14px;
            border-radius: 20px;
        }

        .pregunta {
            background: white;
            border: 1px solid #dce9df;
            border-radius: 15px;
            padding: 22px;
            margin-bottom: 17px;
            box-shadow: 0 5px 16px #163d2508;
        }

        .pregunta legend {
            font-size: 17px;
            font-weight: bold;
            color: #145c35;
            padding-bottom: 12px;
        }

        .numero-pregunta {
            display: inline-block;
            background: #e4f3e8;
            color: #145c35;
            padding: 5px 11px;
            border-radius: 20px;
            font-size: 13px;
            margin-bottom: 10px;
            font-weight: bold;
        }

        .opcion {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f6faf7;
            padding: 13px;
            border-radius: 9px;
            margin: 9px 0;
            cursor: pointer;
            font-weight: normal;
            transition: .2s;
        }

        .opcion:hover {
            background: #e5f3e9;
        }

        .opcion input {
            width: auto;
            accent-color: #21864b;
        }

        .resultado {
            background: white;
            padding: 30px;
            border-radius: 18px;
            text-align: center;
            box-shadow: 0 8px 25px #163d2510;
        }

        .resultado-numero {
            font-size: 48px;
            color: #145c35;
            font-weight: bold;
            margin: 15px 0;
        }

        .resultado-circulo {
            width: 145px;
            height: 145px;
            border-radius: 50%;
            border: 9px solid #21864b;
            margin: 20px auto;
            display: grid;
            place-items: center;
            background: #eaf5ed;
        }

        .resultado-circulo strong {
            font-size: 28px;
            color: #145c35;
        }

        .quiz-enlaces {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .quiz-enlace {
            text-decoration: none;
            background: white;
            color: #145c35;
            padding: 11px 15px;
            border-radius: 9px;
            font-weight: bold;
        }

        .quiz-error {
            background: #fee2e2;
            color: #991b1b;
            padding: 13px;
            border-radius: 9px;
            margin-bottom: 15px;
        }

        .quiz-progreso {
            height: 9px;
            background: #dce9df;
            border-radius: 20px;
            overflow: hidden;
            margin-top: 15px;
        }

        .quiz-progreso div {
            height: 100%;
            width: 0;
            background: #b8e2c4;
            transition: width .3s;
        }

        @media(max-width: 600px) {
            .quiz-cabecera {
                padding: 22px;
            }

            .pregunta {
                padding: 17px;
            }

            .resultado-numero {
                font-size: 38px;
            }
        }
    </style>
</head>

<body>

<main class="quiz-contenedor">

    <div class="quiz-enlaces">
        <a href="home.php" class="quiz-enlace">← Volver al inicio</a>
        <a href="profile.php" class="quiz-enlace">Mi información</a>
    </div>

    <section class="quiz-cabecera">
        <h1>Cuestionario EduSex</h1>

        <p>
            Comprueba lo que has aprendido sobre educación,
            prevención y salud sexual y reproductiva.
        </p>

        <div class="quiz-info">
            <span>📝 <?= (int)$totalPreguntas ?> preguntas</span>
            <span>🎯 Una respuesta por pregunta</span>
            <span>📚 Aprende y participa</span>
        </div>
    </section>

    <?php if ($error !== ''): ?>
        <div class="quiz-error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($done): ?>

        <section class="resultado">

            <h2>¡Cuestionario terminado!</h2>

            <p>Este es tu resultado:</p>

            <div class="resultado-circulo">
                <strong><?= $porcentaje ?>%</strong>
            </div>

            <div class="resultado-numero">
                <?= $score ?>/<?= $total ?>
            </div>

            <?php if ($porcentaje >= 90): ?>
                <h3>¡Excelente trabajo!</h3>
                <p>Demostraste un gran conocimiento de los temas.</p>

            <?php elseif ($porcentaje >= 70): ?>
                <h3>¡Muy bien!</h3>
                <p>Vas por buen camino. Sigue aprendiendo.</p>

            <?php elseif ($porcentaje >= 50): ?>
                <h3>¡Buen esfuerzo!</h3>
                <p>Puedes repasar los temas y volver a intentarlo.</p>

            <?php else: ?>
                <h3>Sigue aprendiendo</h3>
                <p>Repasa las secciones de EduSex y vuelve a participar.</p>
            <?php endif; ?>

            <p>
                Tu resultado quedó registrado en EduSex.
            </p>

            <a href="quiz.php" class="primary">
                Volver a intentar
            </a>

            <a href="home.php" class="quiz-enlace">
                Ir al inicio
            </a>

        </section>

    <?php else: ?>

        <?php if ($totalPreguntas > 0): ?>

            <form method="POST" action="quiz.php" id="formQuiz">

                <?php
                $numero = 0;

                while ($q = $r->fetch_assoc()):
                    $numero++;
                ?>

                    <fieldset class="pregunta">

                        <span class="numero-pregunta">
                            Pregunta <?= $numero ?> de <?= $totalPreguntas ?>
                        </span>

                        <legend>
                            <?= e($q['question']) ?>
                        </legend>

                        <?php
                        $opciones = [
                            'A' => 'option_a',
                            'B' => 'option_b',
                            'C' => 'option_c'
                        ];

                        foreach ($opciones as $letra => $columna):
                        ?>

                            <label class="opcion">

                                <input
                                    type="radio"
                                    name="q[<?= (int)$q['id'] ?>]"
                                    value="<?= $letra ?>"
                                    required
                                >

                                <span>
                                    <strong><?= $letra ?>.</strong>
                                    <?= e($q[$columna]) ?>
                                </span>

                            </label>

                        <?php endforeach; ?>

                    </fieldset>

                <?php endwhile; ?>

                <button type="submit" class="primary">
                    Enviar respuestas y ver resultado
                </button>

            </form>

        <?php else: ?>

            <p>
                Todavía no hay preguntas disponibles.
                La administradora puede agregarlas desde el panel.
            </p>

        <?php endif; ?>

    <?php endif; ?>

</main>

</body>
</html>
