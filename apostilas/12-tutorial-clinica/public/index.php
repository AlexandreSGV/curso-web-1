<?php

require __DIR__ . '/../php/inicio.php';

redirecionar($usuarioLogado ? '/consultas/' : '/login.php', 302);
