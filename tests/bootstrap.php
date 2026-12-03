<?php

// PHPUnit only. Set all environment sources before Laravel or Dotenv boots.
$testEnvironment = [
    'APP_ENV' => 'testing',
    'APP_RUNNING_IN_CONSOLE' => 'true',
    'APP_MAINTENANCE_DRIVER' => 'file',
    'BCRYPT_ROUNDS' => '4',
    'BROADCAST_CONNECTION' => 'null',
    'CACHE_STORE' => 'array',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'DB_URL' => '',
    'MAIL_MAILER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'SESSION_DRIVER' => 'array',
    'PULSE_ENABLED' => 'false',
    'TELESCOPE_ENABLED' => 'false',
    'NIGHTWATCH_ENABLED' => 'false',
    'LUNASKU_CAPTCHA' => 'math',
    'LUNASKU_REMINDERS_ENABLED' => 'false',
    'APP_BASE_PATH' => dirname(__DIR__),
    'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
    'APP_PREVIOUS_KEYS' => '',
];

// Do not read or delete an existing production/development config or route cache.
$cachePrefix = sys_get_temp_dir().DIRECTORY_SEPARATOR.'lunasku-phpunit-'.bin2hex(random_bytes(16));
$testEnvironment['APP_CONFIG_CACHE'] = $cachePrefix.'.config.php';
$testEnvironment['APP_ROUTES_CACHE'] = $cachePrefix.'.routes.php';

foreach ($testEnvironment as $name => $value) {
    if (!putenv($name.'='.$value)) {
        throw new RuntimeException('Unable to set PHPUnit environment: '.$name);
    }
    $_SERVER[$name] = $_ENV[$name] = $value;
}
unset($testEnvironment, $cachePrefix, $name, $value);

require dirname(__DIR__).'/vendor/autoload.php';
