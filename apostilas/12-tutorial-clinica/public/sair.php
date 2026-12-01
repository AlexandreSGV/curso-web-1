<?php

require __DIR__ . '/../php/inicio.php';

exigir_login();
exigir_post();

$_SESSION = [];
session_destroy();
redirecionar('/login.php');
