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
        $name = isset($data['name']) && is_string($data['name']) ? trim($data['name']) : '';
        $email = isset($data['email']) && is_string($data['email']) ? trim($data['email']) : '';
        $password = $data['password'] ?? null;

        if ($name === '') {
            throw new Exception('Name is required.', 400);
        }

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new Exception('A valid email address is required.', 400);
        }

        if ($this->userDao->getByEmail($email) !== null) {
            throw new Exception('Email already registered.', 409);
        }

        $passwordLength = is_string($password) ? preg_match_all('/./us', $password) : false;
        if ($passwordLength === false || $passwordLength < 6) {
            throw new Exception('Password must be at least 6 characters.', 400);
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
        $email = isset($data['email']) && is_string($data['email']) ? trim($data['email']) : '';
        $password = $data['password'] ?? null;

        if ($email === '' || !is_string($password)) {
            throw new Exception('Invalid email or password.', 401);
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
}
