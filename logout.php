<?php
/**
 * Logout Action - KomikStation
 */
require_once 'includes/auth.php';
require_once 'config/database.php';

logoutUser();
header('Location: ' . baseUrl());
exit;
