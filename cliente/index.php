<?php
require_once __DIR__ . '/../includes/seguridad.php';
requerir_rol('cliente', '../iniciar_sesion.php');

header("Location: cliente.php");
exit();
