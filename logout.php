<?php
require_once 'auth.php';

cerrarSesion();

// ① sin barra inicial → ruta relativa
// ② extensión .php  → tu nueva home dinámica
header('Location: index.php?bye=1');
exit;
