<?php
require_once __DIR__ . '/../../includes/functions.php';
session_unset();
session_destroy();
setcookie(session_name(), '', time()-3600);
redirect_to(url('login'));
