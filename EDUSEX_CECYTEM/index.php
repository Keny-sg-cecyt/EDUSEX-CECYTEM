
<?php
require_once 'config.php';

$error = '';
$activeTab = 'register';

// Si ya inició sesión, enviarlo a la página principal
if (!empty($_SESSION['user_id'])) {
    header('Location: home.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $mode = $_POST['mode'] ?? '';
    $pass = $_POST['password'] ?? '';

    // REGISTRO DE USUARIO
    if ($mode === 'register') {

        $activeTab = 'register';

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');

        if (
            $name === '' ||
            $username === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($pass) < 8
        ) {
            $error = 'Completa todos los campos correctamente. La contraseña debe tener al menos 8 caracteres.';

        } else {

            // Verificar que correo y usuario no estén registrados
            $verificar = $db->prepare(
                'SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1'
            );

            if (!$verificar) {
                $error = 'No se pudo verificar la información.';

            } else {

                $verificar->bind_param('ss', $email, $username);
                $verificar->execute();

                $existe = $verificar->get_result()->num_rows > 0;
                $verificar->close();

                if ($existe) {

                    $error = 'El correo o nombre de usuario ya está registrado.';

                } else {

                    $hash = password_hash($pass, PASSWORD_DEFAULT);

                    $insertar = $db->prepare(
                        "INSERT INTO users
                        (name, email, username, password_hash, role)
                        VALUES (?, ?, ?, ?, 'user')"
                    );

                    if ($insertar) {

                        $insertar->bind_param(
                            'ssss',
                            $name,
                            $email,
                            $username,
                            $hash
                        );

                        if ($insertar->execute()) {

                            $nuevoId = $db->insert_id;

                            session_regenerate_id(true);

                            $_SESSION['user_id'] = $nuevoId;
                            $_SESSION['name'] = $name;
                            $_SESSION['role'] = 'user';

                            $insertar->close();

                            header('Location: home.php');
                            exit;

                        } else {
                            $error = 'No se pudo crear la cuenta. Verifica los datos.';
                        }

                        $insertar->close();

                    } else {
                        $error = 'No se pudo preparar el registro.';
                    }
                }
            }
        }

    // INICIO DE SESIÓN
    } elseif ($mode === 'user' || $mode === 'admin') {

        $activeTab = $mode;

        $login = trim($_POST['login'] ?? '');

        if ($login === '' || $pass === '') {

            $error = 'Escribe tu usuario y contraseña.';

        } else {

            $consulta = $db->prepare(
                'SELECT id, name, password_hash, role
                 FROM users
                 WHERE email = ? OR username = ?
                 LIMIT 1'
            );

            if (!$consulta) {

                $error = 'No se pudo realizar el inicio de sesión.';

            } else {

                $consulta->bind_param('ss', $login, $login);
                $consulta->execute();

                $usuario = $consulta->get_result()->fetch_assoc();
                $consulta->close();

                $rolCorrecto = (
                    ($mode === 'admin' && $usuario && $usuario['role'] === 'admin') ||
                    ($mode === 'user' && $usuario && $usuario['role'] === 'user')
                );

                if (
                    $usuario &&
                    password_verify($pass, $usuario['password_hash']) &&
                    $rolCorrecto
                ) {

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = (int)$usuario['id'];
                    $_SESSION['name'] = $usuario['name'];
                    $_SESSION['role'] = $usuario['role'];

                    header('Location: home.php');
                    exit;

                } else {

                    $error = 'Credenciales incorrectas o tipo de acceso no válido.';
                }
            }
        }

    } else {

        $error = 'Tipo de acceso no válido.';
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>EduSex | CECyTEM</title>

    <link rel="stylesheet" href="style.css">

    <style>
        .auth {
            max-width: 650px;
        }

        .brand h1 {
            color: #145c35;
            font-size: 42px;
        }

        .tabs button {
            flex: 1;
            min-width: 130px;
        }

        .tabs button.activo {
            background: #145c35;
            color: white;
        }

        .panel h2 {
            color: #145c35;
        }

        .panel {
            animation: aparecer .3s ease;
        }

        .logo {
            background: #eaf5ed;
            color: #145c35;
        }

        .primary {
            width: 100%;
        }

        .hint {
            line-height: 1.5;
        }

        @keyframes aparecer {
            from {
                opacity: 0;
                transform: translateY(8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body class="login-bg">

<main class="auth wrap">

    <header class="brand">

        <div class="logo">
            CECyTEM
        </div>

        <p>Plantel Villa Victoria</p>

        <h1>EduSex</h1>

        <p>
            Información, orientación y decisiones informadas.
        </p>

    </header>

    <?php if ($error !== ''): ?>

        <div class="alert">
            <?= e($error) ?>
        </div>

    <?php endif; ?>

    <div class="tabs">

        <button
            type="button"
            id="btn-register"
            onclick="tab('register')"
        >
            Registro
        </button>

        <button
            type="button"
            id="btn-user"
            onclick="tab('user')"
        >
            Usuario
        </button>

        <button
            type="button"
            id="btn-admin"
            onclick="tab('admin')"
        >
            Administradora
        </button>

    </div>

    <!-- REGISTRO -->
    <form
        id="register"
        class="panel <?= $activeTab === 'register' ? '' : 'hidden' ?>"
        method="POST"
        action="index.php"
    >

        <h2>Crear cuenta</h2>

        <input type="hidden" name="mode" value="register">

        <label for="reg-name">Nombre completo</label>

        <input
            type="text"
            id="reg-name"
            name="name"
            maxlength="100"
            required
        >

        <label for="reg-email">Correo electrónico</label>

        <input
            type="email"
            id="reg-email"
            name="email"
            maxlength="150"
            required
        >

        <label for="reg-username">Nombre de usuario</label>

        <input
            type="text"
            id="reg-username"
            name="username"
            maxlength="50"
            required
        >

        <label for="reg-password">
            Contraseña (mínimo 8 caracteres)
        </label>

        <input
            type="password"
            id="reg-password"
            name="password"
            minlength="8"
            required
        >

        <button type="submit" class="primary">
            Crear mi cuenta
        </button>

    </form>

    <!-- ACCESO USUARIO -->
    <form
        id="user"
        class="panel <?= $activeTab === 'user' ? '' : 'hidden' ?>"
        method="POST"
        action="index.php"
    >

        <h2>Bienvenido a EduSex</h2>

        <input type="hidden" name="mode" value="user">

        <label for="user-login">Correo o nombre de usuario</label>

        <input
            type="text"
            id="user-login"
            name="login"
            required
        >

        <label for="user-password">Contraseña</label>

        <input
            type="password"
            id="user-password"
            name="password"
            required
        >

        <button type="submit" class="primary">
            Iniciar sesión
        </button>

    </form>

    <!-- ACCESO ADMINISTRADORA -->
    <form
        id="admin"
        class="panel <?= $activeTab === 'admin' ? '' : 'hidden' ?>"
        method="POST"
        action="index.php"
    >

        <h2>Acceso de administradora</h2>

        <input type="hidden" name="mode" value="admin">

        <label for="admin-login">Correo o nombre de usuario</label>

        <input
            type="text"
            id="admin-login"
            name="login"
            required
        >

        <label for="admin-password">Contraseña</label>

        <input
            type="password"
            id="admin-password"
            name="password"
            required
        >

        <button type="submit" class="primary">
            Entrar al panel
        </button>

        <p class="hint">
            El acceso de administradora se crea mediante el
            asistente inicial y no mediante el registro público.
        </p>

    </form>

    <footer class="footer">
        Proyecto educativo | CECyTEM Plantel Villa Victoria
    </footer>

</main>

<script src="app.js"></script>

<script>
    // Mostrar la pestaña correspondiente
    function tab(nombre) {

        const formularios = ['register', 'user', 'admin'];

        formularios.forEach(function(id) {

            const formulario = document.getElementById(id);
            const boton = document.getElementById('btn-' + id);

            formulario.classList.toggle('hidden', id !== nombre);

            boton.classList.toggle('activo', id === nombre);
        });
    }

    // Mostrar pestaña inicial
    tab('<?= e($activeTab) ?>');
</script>

</body>
</html>
