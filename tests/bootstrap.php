<?php

use Quantum\App\Enums\AppType;

error_reporting(E_ALL | E_STRICT);

if (!defined('DS')) {
    define('DS', DIRECTORY_SEPARATOR);
}

if (!defined('PROJECT_ROOT')) {
    define('PROJECT_ROOT', __DIR__ . DS . '_root');
}

require_once dirname(__DIR__) . DS . 'vendor' . DS . 'autoload.php';

require_once __DIR__ . DS . 'Helpers' . DS . 'functions.php';

createEnvFile();

createApp(AppType::CONSOLE, PROJECT_ROOT);

removeModule();

createModule('Api', 'DemoApiMulti');

$user = createUser();
$posts = createUserPosts($user);
createPostComments($user, $posts);

register_shutdown_function(function () {
    dbCleanUp();
    removeModule();
    removeEnvFile();
});
