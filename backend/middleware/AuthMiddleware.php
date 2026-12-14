<?php

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

final class AuthMiddleware
{
    public static function requireAuth(): array
    {
        $authorization = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        if ($authorization === '' && function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                foreach ($headers as $name => $value) {
                    if (strcasecmp((string) $name, 'Authorization') === 0) {
                        $authorization = (string) $value;
                        break;
                    }
                }
            }
        }

        if (!is_string($authorization) || !preg_match('/^Bearer\s+(\S+)$/i', trim($authorization), $matches)) {
            throw new Exception('Unauthorized: valid token required.', 401);
        }

        $config = require __DIR__ . '/../config/config.php';

        try {
            $decoded = JWT::decode(
                $matches[1],
                new Key($config['jwt']['secret'], 'HS256')
            );
        } catch (Throwable) {
            throw new Exception('Unauthorized: valid token required.', 401);
        }

        $payload = (array) $decoded;
        if (($payload['iss'] ?? null) !== ($config['jwt']['issuer'] ?? null)) {
            throw new Exception('Unauthorized: valid token required.', 401);
        }

        Flight::set('user', $payload);

        return $payload;
    }
}
