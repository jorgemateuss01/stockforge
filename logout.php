<?php

require_once __DIR__ . '/config/auth.php';

fazerLogout();
header('Location: ' . urlBase() . 'pages/login.php');
exit;
