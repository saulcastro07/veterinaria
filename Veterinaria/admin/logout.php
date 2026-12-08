<?php
session_start();

unset(
    $_SESSION["admin_id"],
    $_SESSION["admin_nombre"],
    $_SESSION["admin_usuario"],
    $_SESSION["rol"]
);

header("Location: ../acceso.php");
exit;
?>