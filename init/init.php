<?php
declare(strict_types=1);


require_once __DIR__ . '/db.init.php';
require_once __DIR__ . '/../includes/session.php';

start_app_session();

require_once __DIR__ . '/function/auth.func.init.php';
require_once __DIR__ . '/function/user.func.init.php';
require_once __DIR__ . '/function/translate.func.php';