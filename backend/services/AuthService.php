<?php

require_once __DIR__ . '/../dao/UserDao.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Firebase\JWT\JWT;

class AuthService
{
    private UserDao $userDao;
    private array $config;

    public function __construct(?UserDao $userDao = null)
    {
        $this->userDao = $userDao ?? new UserDao();
        $this->config = require __DIR__ . '/../config/config.php';
    }

    public function register(array $data): array
    {
        $nameInput = isset($data['name']) && is_string($data['name']) ? $data['name'] : '';
        $emailInput = isset($data['email']) && is_string($data['email']) ? $data['email'] : '';
        $name = trim($nameInput);
        $email = trim($emailInput);
        $password = $data['password'] ?? null;

        if ($name === '') {
            throw new Exception('Name is required.', 400);
        }
        $nameLength = $this->stringLength($nameInput);
        if ($nameLength === null || $nameLength > 100) {
            throw new Exception('Name must be at most 100 characters.', 400);
        }

        $emailLength = $this->stringLength($emailInput);
        if ($emailLength === null || $emailLength > 254) {
            throw new Exception('Email must be at most 254 characters.', 400);
        }
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new Exception('A valid email address is required.', 400);
        }

        $passwordLength = is_string($password) ? $this->stringLength($password) : null;
        if ($passwordLength === null || $passwordLength < 6) {
            throw new Exception('Password must be at least 6 characters.', 400);
        }

        if ($this->userDao->getByEmail($email) !== null) {
            throw new Exception('Email already registered.', 409);
        }

        $id = $this->userDao->insert([
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'user',
        ]);

        $user = $this->userDao->getById($id);
        if ($user === null) {
            throw new Exception('Failed to create user.', 500);
        }

        return $this->withoutPasswordHash($user);
    }

    public function login(array $data): array
    {
        $emailInput = isset($data['email']) && is_string($data['email']) ? $data['email'] : '';
        $email = trim($emailInput);
        $password = $data['password'] ?? null;

        $emailLength = $this->stringLength($emailInput);
        if ($emailLength === null || $emailLength > 254) {
            throw new Exception('Email must be at most 254 characters.', 400);
        }
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new Exception('A valid email address is required.', 400);
        }
        if (!is_string($password) || $password === '') {
            throw new Exception('Password is required.', 400);
        }

        $user = $this->userDao->getByEmail($email);
        if (
            $user === null
            || !isset($user['password_hash'])
            || !is_string($user['password_hash'])
            || !password_verify($password, $user['password_hash'])
        ) {
            throw new Exception('Invalid email or password.', 401);
        }

        $issuedAt = time();
        $payload = [
            'iss' => $this->config['jwt']['issuer'],
            'iat' => $issuedAt,
            'exp' => $issuedAt + (int) $this->config['jwt']['ttl'],
            'sub' => (int) $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        return [
            'token' => JWT::encode($payload, $this->config['jwt']['secret'], 'HS256'),
            'user' => $this->withoutPasswordHash($user),
        ];
    }

    private function withoutPasswordHash(array $user): array
    {
        unset($user['password_hash'], $user['password']);

        return $user;
    }

    private function stringLength(string $value): ?int
    {
        $length = preg_match_all('/./us', $value);
        $surrogatePairs = preg_match_all('/[\x{10000}-\x{10FFFF}]/u', $value);
        if ($length === false || $surrogatePairs === false) {
            return null;
        }

        return $length + $surrogatePairs;
    }
}
