<?php
declare(strict_types=1);
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/config/auth.php';

if (current_user()) {
    header('Location: views/dashboard.php');
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = clean_text((string)($_POST['usuario'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    if ($usuario === '' || $pass === '') {
        $error = 'Ingrese usuario y contraseña.';
    } else {
        $pdo = db();
        $st = $pdo->prepare('SELECT id, nombre, usuario, password_hash, rol, proceso_id, activo FROM usuarios WHERE usuario = ? LIMIT 1');
        $st->execute([$usuario]);
        $u = $st->fetch();
        if (!$u || !(int)$u['activo'] || !password_verify($pass, $u['password_hash'])) {
            $error = 'Credenciales inválidas o usuario inactivo.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int)$u['id'],
                'nombre' => $u['nombre'],
                'usuario' => $u['usuario'],
                'rol' => $u['rol'],
                'proceso_id' => $u['proceso_id'] ? (int)$u['proceso_id'] : null,
            ];
            header('Location: ' . ($u['rol'] === 'planeamiento' ? 'views/dashboard.php' : 'views/proceso.php'));
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TEXTILIA AI - Iniciar sesión</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="public/css/app.css" rel="stylesheet">
</head>
<body class="login-page">
  <div class="login-shape shape-1"></div>
  <div class="login-shape shape-2"></div>
  <div class="login-shape shape-3"></div>
  <div class="login-shape shape-4"></div>

  <div class="container py-5 min-vh-100 d-flex align-items-center justify-content-center">
    <div class="row g-4 w-100 login-wrap">
      <div class="col-lg-7">
        <div class="login-hero h-100 p-4 p-md-5 d-flex flex-column justify-content-between">
          <div class="text-center">
            <div class="login-brand d-flex flex-column align-items-center mb-3">
              <div class="login-logo-wrap"><img src="logo.png" alt="Logo de Textil del Valle" class="login-logo"></div>
              <div class="h3 mb-0 fw-bold mt-3">Textil del Valle</div>
              <div class="small text-white-50">Chincha · TEXTILIA AI</div>
            </div>
            <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
              <span class="badge badge-glow">Tejiendo confianza cada día</span>
              <a class="btn btn-facebook btn-sm" href="https://www.facebook.com/textildelvalle/?locale=es_LA" target="_blank" rel="noopener noreferrer">
                <i class="bi bi-facebook me-1"></i> Facebook
              </a>
            </div>
            <div class="hero-phrase">
              <div class="phrase-label"><i class="bi bi-stars"></i> Frase motivacional</div>
              <p class="login-title">"Inspiramos la transformación para vestir al mundo con Calidad, Sostenibilidad e innovación"</p>
            </div>
            <div class="row g-2 mt-4 mb-2" id="heroChips">
              <div class="col-6 col-sm-3"><div class="hero-chip"><i class="bi bi-scissors"></i> Corte</div></div>
              <div class="col-6 col-sm-3"><div class="hero-chip"><i class="bi bi-palette"></i> Confección</div></div>
              <div class="col-6 col-sm-3"><div class="hero-chip"><i class="bi bi-patch-check"></i> Calidad</div></div>
              <div class="col-6 col-sm-3"><div class="hero-chip"><i class="bi bi-box-seam"></i> Empaque</div></div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card login-card border-0 shadow-lg h-100">
          <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
              <div class="login-avatar mx-auto mb-3"><i class="bi bi-person-badge"></i></div>
              <h1 class="login-welcome-title mb-2">Bienvenido de nuevo</h1>
              <p class="login-welcome-sub mb-0">Ingresa a tu espacio de trabajo</p>
            </div>
            <?php if ($error): ?>
              <div class="alert alert-danger py-2 small"><?php echo e($error); ?></div>
            <?php endif; ?>
            <form method="post" id="loginForm" autocomplete="off" novalidate>
              <div class="mb-3">
                <label class="form-label small fw-semibold text-secondary">Usuario</label>
                <div class="input-group login-input-group">
                  <span class="input-group-text"><i class="bi bi-person"></i></span>
                  <input type="text" name="usuario" id="usuarioField" class="form-control" placeholder="Tu usuario" required maxlength="50" value="<?php echo e((string)($_POST['usuario'] ?? '')); ?>">
                </div>
              </div>
              <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center">
                  <label class="form-label small fw-semibold text-secondary">Contraseña</label>
                  <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none small" id="togglePassword" aria-label="Mostrar contraseña">
                    <span id="togglePasswordIcon">👁️</span> <span id="togglePasswordText">Ver</span>
                  </button>
                </div>
                <div class="input-group login-input-group">
                  <span class="input-group-text"><i class="bi bi-lock"></i></span>
                  <input type="password" name="password" id="passwordField" class="form-control" placeholder="Tu contraseña" required>
                </div>
              </div>
              <button class="btn btn-login w-100 mt-2" type="submit" id="loginSubmit">
                <i class="bi bi-box-arrow-in-right me-2"></i>Ingresar
              </button>
            </form>
            <p class="text-center text-muted small mt-4 mb-0"><i class="bi bi-shield-lock"></i> Acceso local · Textil del Valle</p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>window.PAGE='login';</script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="public/js/app.js"></script>
</body>
</html>
