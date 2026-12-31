<?php

require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/../dao/WorkoutLogDao.php';
require_once __DIR__ . '/../dao/WorkoutDao.php';
require_once __DIR__ . '/../dao/ExerciseDao.php';

class WorkoutLogService extends BaseService
{
    private WorkoutLogDao $workoutLogDao;
    private WorkoutDao $workoutDao;
    private ExerciseDao $exerciseDao;

    public function __construct(
        ?WorkoutLogDao $workoutLogDao = null,
        ?WorkoutDao $workoutDao = null,
        ?ExerciseDao $exerciseDao = null
    ) {
        $this->workoutLogDao = $workoutLogDao ?? new WorkoutLogDao();
        $this->workoutDao = $workoutDao ?? new WorkoutDao();
        $this->exerciseDao = $exerciseDao ?? new ExerciseDao();
        parent::__construct($this->workoutLogDao);
    }

    public function getByWorkoutId(int $workoutId): array
    {
        return array_values(array_filter(
            $this->workoutLogDao->getAll(),
            fn(array $log): bool => (int) $log['workout_id'] === $workoutId
        ));
    }

    protected function validate(array $data, bool $isUpdate): void
    {
        $allowedFields = ['workout_id', 'exercise_id', 'sets', 'reps', 'weight'];
        if ($isUpdate && array_intersect(array_keys($data), $allowedFields) === []) {
            throw new Exception('At least one valid workout log field must be provided.', 400);
        }

        if (!$isUpdate || array_key_exists('workout_id', $data)) {
            $workoutId = $this->positiveInteger($data['workout_id'] ?? null);
            if ($workoutId === null || $this->workoutDao->getById($workoutId) === null) {
                throw new Exception('A valid existing workout_id is required.', 400);
            }
        }

        if (!$isUpdate || array_key_exists('exercise_id', $data)) {
            $exerciseId = $this->positiveInteger($data['exercise_id'] ?? null);
            if ($exerciseId === null || $this->exerciseDao->getById($exerciseId) === null) {
                throw new Exception('A valid existing exercise_id is required.', 400);
            }
        }

        foreach (['sets', 'reps'] as $field) {
            if (!$isUpdate || array_key_exists($field, $data)) {
                $value = $this->positiveInteger($data[$field] ?? null);
                if ($value === null || $value > 65535) {
                    throw new Exception(ucfirst($field) . ' must be a whole number between 1 and 65,535.', 400);
                }
            }
        }

        if (array_key_exists('weight', $data) && $data['weight'] !== null && !$this->isValidWeight($data['weight'])) {
            throw new Exception('Weight must be between 0 and 99,999.99 with at most 2 decimal places.', 400);
        }
    }

    private function isValidWeight($value): bool
    {
        if (
            (!is_int($value) && !is_float($value) && !is_string($value))
            || !is_numeric($value)
            || !is_finite((float) $value)
        ) {
            return false;
        }

        $number = (float) $value;
        return $number >= 0
            && $number <= 99999.99
            && abs($number - round($number, 2)) < 0.00000001;
    }

    private function positiveInteger($value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (!is_string($value) || preg_match('/^[0-9]+$/D', $value) !== 1) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);

        return $integer !== false && $integer > 0 ? $integer : null;
    }
}
