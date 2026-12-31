<?php

require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/../dao/WorkoutDao.php';
require_once __DIR__ . '/../dao/UserDao.php';

class WorkoutService extends BaseService
{
    private WorkoutDao $workoutDao;
    private UserDao $userDao;

    public function __construct(?WorkoutDao $workoutDao = null, ?UserDao $userDao = null)
    {
        $this->workoutDao = $workoutDao ?? new WorkoutDao();
        $this->userDao = $userDao ?? new UserDao();
        parent::__construct($this->workoutDao);
    }

    public function getByUserId(int $userId): array
    {
        return $this->workoutDao->getByUserId($userId);
    }

    protected function validate(array $data, bool $isUpdate): void
    {
        $allowedFields = ['user_id', 'title', 'workout_date', 'notes'];
        if ($isUpdate && array_intersect(array_keys($data), $allowedFields) === []) {
            throw new Exception('At least one valid workout field must be provided.', 400);
        }

        if (!$isUpdate || array_key_exists('user_id', $data)) {
            $userId = $data['user_id'] ?? null;
            if (!is_int($userId) || $userId < 1 || $this->userDao->getById($userId) === null) {
                throw new Exception('A valid existing user_id is required.', 400);
            }
        }

        if (!$isUpdate || array_key_exists('title', $data)) {
            $title = $data['title'] ?? null;
            if (!is_string($title) || trim($title) === '') {
                throw new Exception('Title is required.', 400);
            }
            $titleLength = $this->stringLength($title);
            if ($titleLength === null || $titleLength > 150) {
                throw new Exception('Title must be at most 150 characters.', 400);
            }
        }

        if (!$isUpdate || array_key_exists('workout_date', $data)) {
            if (!$this->isValidDate($data['workout_date'] ?? null)) {
                throw new Exception('A valid workout_date in Y-m-d format is required.', 400);
            }
        }

        if (array_key_exists('notes', $data) && $data['notes'] !== null) {
            if (!is_string($data['notes'])) {
                throw new Exception('Notes must be a string or null.', 400);
            }
            if (strlen($data['notes']) > 65535) {
                throw new Exception('Notes must be no more than 65,535 UTF-8 bytes.', 400);
            }
        }

    }

    private function isValidDate($value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $dateErrors = DateTimeImmutable::getLastErrors();

        return $date !== false
            && $date->format('Y-m-d') === $value
            && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0));
    }
}
