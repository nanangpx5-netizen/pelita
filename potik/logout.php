<?php
/**
 * PELITA - Logout Workspace POTIK
 */
require_once __DIR__ . '/../config/app.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';

logout();
redirect('potik/login.php');
