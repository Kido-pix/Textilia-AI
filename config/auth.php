<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: ../login.php');
        exit;
    }
    return $user;
}

function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['rol'], $roles, true)) {
        http_response_code(403);
        echo 'Acceso denegado.';
        exit;
    }
    return $user;
}

function require_login_api(): array
{
    $user = current_user();
    if (!$user) {
        json_response(['ok' => false, 'error' => 'No autenticado.'], 401);
    }
    return $user;
}

function require_role_api(array $roles): array
{
    $user = require_login_api();
    if (!in_array($user['rol'], $roles, true)) {
        json_response(['ok' => false, 'error' => 'No autorizado para esta acción.'], 403);
    }
    return $user;
}

