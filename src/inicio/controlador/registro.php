<?php
// controlador/registro.php
session_start();
require_once __DIR__ . '/conexion.php'; // Ajusta la ruta a tu conexion.php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre    = trim($_POST['usr_nombre'] ?? '');
    $apellido  = trim($_POST['usr_apellido'] ?? '');
    $email     = trim($_POST['usr_email'] ?? '');
    $telefono  = trim($_POST['usr_telefono'] ?? '');
    $password  = $_POST['usr_pass'] ?? '';
    $pass_conf = $_POST['usr_pass_confirm'] ?? '';

    // Validaciones básicas
    if (empty($nombre) || empty($apellido) || empty($email) || empty($password)) {
        header('Location: ../vistas/registro.html?msg=Campos obligatorios incompletos');
        exit();
    }

    if ($password !== $pass_conf) {
        header('Location: ../vistas/registro.html?msg=Las contraseñas no coinciden');
        exit();
    }

    $nombreCompleto = $nombre . ' ' . $apellido;

    try {
        // Verificar si el email ya existe
        $stmtCheck = $pdo->prepare("SELECT id_usuario FROM usuario WHERE email = ?");
        $stmtCheck->execute([$email]);
        if ($stmtCheck->fetch()) {
            header('Location: ../vistas/registro.html?msg=El correo electrónico ya está registrado');
            exit();
        }

        // Generar Salt y Hash de contraseña
        $salt = bin2hex(random_bytes(16));
        $passHash = password_hash($password . $salt, PASSWORD_BCRYPT);

        $pdo->beginTransaction();

        // 1. Insertar en tabla usuario
        $stmtUser = $pdo->prepare("
        INSERT INTO usuario (nombre, email, contraseña_hash, salt, numero_telefono)
        VALUES (?, ?, ?, ?, ?)
        ");
        $stmtUser->execute([$nombreCompleto, $email, $passHash, $salt, $telefono]);
        $idUsuario = $pdo->lastInsertId();

        // 2. Insertar en tabla vecino (asociado al id_usuario)
        $stmtVecino = $pdo->prepare("INSERT INTO vecino (id_usuario) VALUES (?)");
        $stmtVecino->execute([$idUsuario]);

        $pdo->commit();

        // Iniciar sesión automáticamente o redirigir a Login
        $_SESSION['usr_id'] = $idUsuario;
        $_SESSION['usr_email'] = $email;
        $_SESSION['usr_nombre'] = $nombreCompleto;
        $_SESSION['usr_rol'] = 'vecino';

        header('Location: ../index.php');
        exit();

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        header('Location: ../vistas/registro.html?msg=Error interno al registrar el usuario');
        exit();
    }
}
