<?php

// Child entry point used only by production-prepare.php with an isolated MySQL schema and cache paths.
$root=dirname(__DIR__);
$directory=getenv('DEPLOY_TEST_DIRECTORY') ?: '';
if (!is_dir($directory) || !str_contains(str_replace('\\','/',$directory),'/tmp/deploy-test-')) {
    fwrite(STDERR,"Run tests/production-prepare.php instead.\n");exit(1);
}
require $root.'/vendor/autoload.php';
$app=require $root.'/bootstrap/app.php';
$app->useStoragePath($directory.'/storage');
exit($app->handleCommand(new Symfony\Component\Console\Input\ArgvInput()));
