<?php
session_start();
$_SESSION = [];
session_destroy();
header('Location: ../../inicio/vista/signin.html');
exit();
