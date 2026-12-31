<?php
$appEnvironment = strtolower((string) (getenv('APP_ENV') ?: 'development'));
$isProduction = $appEnvironment === 'production';
$environment = static function (string $name, string $default = ''): string {
    $value = getenv($name);

    return $value === false || $value === '' ? $default : $value;
};

if ($isProduction) {
    foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS', 'JWT_SECRET', 'CORS_ORIGIN'] as $requiredVariable) {
        if (trim($environment($requiredVariable)) === '') {
            throw new RuntimeException("{$requiredVariable} must be configured in production.");
        }
    }
}

$databasePort = filter_var($environment('DB_PORT', '3306'), FILTER_VALIDATE_INT);
if ($databasePort === false || $databasePort < 1 || $databasePort > 65535) {
    throw new RuntimeException('DB_PORT must be an integer between 1 and 65535.');
}

$jwtTtl = filter_var($environment('JWT_TTL', '3600'), FILTER_VALIDATE_INT);
if ($jwtTtl === false || $jwtTtl < 1) {
    throw new RuntimeException('JWT_TTL must be a positive integer.');
}

$jwtSecret = $environment('JWT_SECRET', $isProduction ? '' : 'local-development-only-change-this');
if ($isProduction && strlen($jwtSecret) < 32) {
    throw new RuntimeException('JWT_SECRET must be at least 32 bytes in production.');
}

return [
    'host'     => $environment('DB_HOST', 'localhost'),
    'port'     => $databasePort,
    'dbname'   => $environment('DB_NAME', 'fitpulse'),
    'user'     => $environment('DB_USER', 'root'),
    'password' => $environment('DB_PASS'),
    'external_api' => [
        'base_url'        => 'https://wger.de/api/v2',
        'api_key'         => '',
        'connect_timeout' => 3,
        'timeout'         => 8,
    ],
    'jwt' => [
        'secret' => $jwtSecret,
        'issuer' => $environment('JWT_ISSUER', 'fitpulse-api'),
        'ttl' => $jwtTtl,
    ],
];
