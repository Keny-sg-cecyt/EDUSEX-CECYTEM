
<?php
require_once 'config.php';
require_login();

$msg = '';
$tipoMsg = '';
$usuarioId = (int) $_SESSION['user_id'];

// Actualizar información
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nombre = trim($_POST['name'] ?? '');
    $correo = trim($_POST['email'] ?? '');

    if ($nombre === '' || $correo === '') {
        $msg = 'Completa todos los campos.';
        $tipoMsg = 'error';

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $msg = 'Escribe un correo electrónico válido.';
        $tipoMsg = 'error';

    } else {

        $verificar = $db->prepare(
            'SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1'
        );

        if (!$verificar) {
            $msg = 'No se pudo verificar el correo.';
            $tipoMsg = 'error';

        } else {
            $verificar->bind_param('si', $correo, $usuarioId);
            $verificar->execute();

            $existe = $verificar->get_result()->num_rows > 0;
            $verificar->close();

            if ($existe) {
                $msg = 'Ese correo ya está registrado en otra cuenta.';
                $tipoMsg = 'error';

            } else {
                $actualizar = $db->prepare(
                    'UPDATE users SET name = ?, email = ? WHERE id = ?'
                );

                if ($actualizar) {
                    $actualizar->bind_param(
                        'ssi',
                        $nombre,
                        $correo,
                        $usuarioId
                    );

                    if ($actualizar->execute()) {
                        $_SESSION['name'] = $nombre;

                        $msg = '¡Tus datos se actualizaron correctamente!';
                        $tipoMsg = 'success';
                    } else {
                        $msg = 'No se pudieron guardar los cambios.';
                        $tipoMsg = 'error';
                    }

                    $actualizar->close();

                } else {
                    $msg = 'Ocurrió un error al preparar la actualización.';
                    $tipoMsg = 'error';
                }
            }
        }
    }
}

// Consultar información actualizada
$consulta = $db->prepare(
    'SELECT name, email, username FROM users WHERE id = ? LIMIT 1'
);

if (!$consulta) {
    exit('No se pudo consultar tu perfil.');
}

$consulta->bind_param('i', $usuarioId);
$consulta->execute();

$u = $consulta->get_result()->fetch_assoc();
$consulta->close();

if (!$u) {
    exit('No se encontró tu información de usuario.');
}

$inicial = strtoupper(substr($u['name'], 0, 1));
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mi información | EduSex</title>

    <link rel="stylesheet" href="style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #e8f0e9;
            font-family: Arial, sans-serif;
            color: #26382c;
        }

        /* ENCABEZADO */

        .perfil-header {
            background: #145c35;
            color: white;
            padding: 22px 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .perfil-header h1 {
            margin: 0;
            font-size: 25px;
            color: white;
        }

        .perfil-header p {
            margin: 5px 0 0;
            color: #d8eee0;
            font-size: 13px;
        }

        .perfil-header a {
            color: white;
            text-decoration: none;
            background: #ffffff20;
            padding: 11px 16px;
            border-radius: 9px;
            font-weight: bold;
        }

        .perfil-header a:hover {
            background: #ffffff35;
        }

        /* CONTENEDOR */

        .perfil-principal {
            max-width: 1050px;
            margin: 35px auto;
            padding: 0 18px;
        }

        .perfil-layout {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 22px;
            align-items: start;
        }

        /* TARJETA DE USUARIO */

        .perfil-lateral {
            background: white;
            border-radius: 17px;
            padding: 28px 20px;
            text-align: center;
            box-shadow: 0 5px 20px #173d2410;
        }

        .perfil-avatar {
            width: 115px;
            height: 115px;
            border-radius: 50%;
            background: linear-gradient(135deg, #145c35, #39a965);
            border: 5px solid #e4f2e7;
            color: white;
            display: grid;
            place-items: center;
            margin: 0 auto 17px;
            font-size: 43px;
            font-weight: bold;
        }

        .perfil-lateral h2 {
            color: #145c35;
            margin: 8px 0;
            font-size: 21px;
        }

        .perfil-lateral p {
            color: #78867c;
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .perfil-estado {
            display: inline-block;
            margin-top: 12px;
            padding: 8px 14px;
            background: #e4f5e8;
            color: #21864b;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        /* INFORMACIÓN */

        .perfil-contenido {
            background: white;
            border-radius: 17px;
            padding: 30px;
            box-shadow: 0 5px 20px #173d2410;
        }

        .perfil-contenido h2 {
            color: #145c35;
            margin-top: 0;
            font-size: 23px;
        }

        .perfil-descripcion {
            color: #718076;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .perfil-mensaje {
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .perfil-mensaje.success {
            background: #dcfce7;
            color: #166534;
        }

        .perfil-mensaje.error {
            background: #fee2e2;
            color: #991b1b;
        }

        /* CAMPOS */

        .campo-perfil {
            margin-bottom: 21px;
        }

        .campo-perfil label {
            display: block;
            font-weight: bold;
            color: #365441;
            margin-bottom: 9px;
        }

        .campo-perfil input {
            width: 100%;
            padding: 14px;
            border: 1px solid #dce8de;
            border-radius: 10px;
            background: #f8fbf8;
            font-size: 15px;
            outline: none;
        }

        .campo-perfil input:focus {
            border-color: #21864b;
            box-shadow: 0 0 0 3px #21864b18;
        }

        .campo-perfil input:disabled {
            background: #edf1ed;
            color: #77847a;
            cursor: not-allowed;
        }

        .campo-perfil small {
            display: block;
            margin-top: 7px;
            color: #849087;
        }

        /* BOTONES */

        .perfil-botones {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 25px;
        }

        .btn-guardar {
            background: #21864b;
            color: white;
            border: none;
            padding: 14px 22px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-guardar:hover {
            background: #145c35;
        }

        .btn-cancelar {
            background: #eaf5ed;
            color: #145c35;
            padding: 14px 22px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: bold;
        }

        .btn-cancelar:hover {
            background: #d6eadb;
        }

        /* TARJETA INFERIOR */

        .perfil-seguridad {
            margin-top: 22px;
            padding: 18px;
            background: #f0f8f1;
            border-left: 4px solid #21864b;
            border-radius: 10px;
            line-height: 1.6;
        }

        .perfil-seguridad strong {
            color: #145c35;
        }

        /* PIE */

        .perfil-footer {
            text-align: center;
            color: #718076;
            padding: 25px;
            font-size: 13px;
        }

        @media(max-width: 750px) {
            .perfil-layout {
                grid-template-columns: 1fr;
            }

            .perfil-header {
                padding: 20px;
                flex-wrap: wrap;
            }

            .perfil-contenido {
                padding: 22px;
            }

            .perfil-principal {
                margin: 20px auto;
            }
        }
    </style>
</head>

<body>

<header class="perfil-header">
    <div>
        <h1>EduSex</h1>
        <p>Mi información personal</p>
    </div>

    <a href="home.php">← Inicio</a>
</header>

<main class="perfil-principal">

    <div class="perfil-layout">

        <!-- TARJETA LATERAL -->

        <aside class="perfil-lateral">

            <div class="perfil-avatar">
                <?= e($inicial) ?>
            </div>

            <h2><?= e($u['name']) ?></h2>

            <p><?= e($u['email']) ?></p>

            <span class="perfil-estado">
                Cuenta EduSex
            </span>

        </aside>

        <!-- INFORMACIÓN DE LA CUENTA -->

        <section class="perfil-contenido">

            <h2>Mi información</h2>

            <p class="perfil-descripcion">
                Administra los datos de tu cuenta.
                Puedes actualizar tu nombre y correo electrónico.
            </p>

            <?php if ($msg !== ''): ?>
                <div class="perfil-mensaje <?= e($tipoMsg) ?>">
                    <?= e($msg) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="profile.php">

                <div class="campo-perfil">
                    <label for="name">Nombre completo</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="<?= e($u['name']) ?>"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="campo-perfil">
                    <label for="email">Correo electrónico</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= e($u['email']) ?>"
                        maxlength="150"
                        required
                    >
                </div>

                <div class="campo-perfil">
                    <label for="username">Nombre de usuario</label>

                    <input
                        type="text"
                        id="username"
                        value="<?= e($u['username']) ?>"
                        disabled
                    >

                    <small>
                        El nombre de usuario no puede modificarse desde aquí.
                    </small>
                </div>

                <div class="perfil-botones">

                    <button type="submit" class="btn-guardar">
                        Guardar cambios
                    </button>

                    <a href="home.php" class="btn-cancelar">
                        Cancelar
                    </a>

                </div>

            </form>

            <div class="perfil-seguridad">
                <strong>Información de tu cuenta</strong>
                <p>
                    Tus datos se utilizan para identificar tu cuenta
                    dentro de la plataforma EduSex.
                </p>
            </div>

        </section>

    </div>

</main>

<footer class="perfil-footer">
    EduSex | CECyTEM Plantel Villa Victoria
    <br>
    Proyecto educativo
</footer>

</body>
</html>