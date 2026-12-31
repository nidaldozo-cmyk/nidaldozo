<?php

class ExternalExerciseService
{
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function searchExercises($term): array
    {
        if (!is_string($term)) {
            throw new Exception('Search term must be between 2 and 100 characters.', 400);
        }
        $termLength = $this->stringLength($term);
        $term = trim($term);
        $trimmedLength = $this->stringLength($term);
        if ($termLength === null || $termLength > 100 || $trimmedLength === null || $trimmedLength < 2) {
            throw new Exception('Search term must be between 2 and 100 characters.', 400);
        }

        $data = $this->requestExerciseData([
            'name__search' => $term,
            'language__code' => 'en',
            'format' => 'json',
        ]);

        return $this->formatExercises($data['results']);
    }

    public function getRandomExercises(): array
    {
        $query = [
            'language__code' => 'en',
            'format' => 'json',
            'limit' => 1,
        ];
        $metadata = $this->requestExerciseData($query);
        if (!isset($metadata['count']) || !is_int($metadata['count']) || $metadata['count'] < 0) {
            throw new Exception('External exercise API returned an invalid response.', 502);
        }

        if ($metadata['count'] === 0) {
            return [];
        }

        $limit = min(6, $metadata['count']);
        $query['limit'] = $limit;
        $query['offset'] = random_int(0, max(0, $metadata['count'] - $limit));
        $data = $this->requestExerciseData($query);

        return $this->formatExercises($data['results']);
    }

    private function requestExerciseData(array $query): array
    {
        $url = rtrim($this->config['base_url'], '/')
            . '/exerciseinfo/?'
            . http_build_query($query);

        $headers = [];
        if ($this->config['api_key'] !== '') {
            $headers[] = 'Authorization: Token ' . $this->config['api_key'];
        }

        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_CONNECTTIMEOUT => $this->config['connect_timeout'],
            CURLOPT_TIMEOUT => $this->config['timeout'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
        ]);

        $response = curl_exec($handle);
        $curlError = curl_errno($handle);
        $httpStatus = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        if ($curlError === CURLE_OPERATION_TIMEDOUT) {
            throw new Exception('External exercise API request timed out.', 504);
        }

        if ($response === false || $curlError !== 0) {
            throw new Exception('External exercise API request failed.', 502);
        }

        if ($httpStatus !== 200) {
            throw new Exception('External exercise API returned an unsuccessful status.', 502);
        }

        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE || !isset($data['results']) || !is_array($data['results'])) {
            throw new Exception('External exercise API returned an invalid response.', 502);
        }

        return $data;
    }

    private function formatExercises(array $results): array
    {
        $exercises = [];
        foreach ($results as $item) {
            $name = null;
            foreach ($item['translations'] ?? [] as $translation) {
                if (($translation['language'] ?? null) === 2) {
                    $name = $translation['name'] ?? null;
                    break;
                }
            }

            $equipmentNames = [];
            foreach ($item['equipment'] ?? [] as $equipment) {
                if (isset($equipment['name'])) {
                    $equipmentNames[] = $equipment['name'];
                }
            }

            $exercises[] = [
                'external_api_id' => $item['id'] ?? null,
                'name' => $name ?? ($item['translations'][0]['name'] ?? 'Unknown'),
                'muscle_group' => $item['category']['name'] ?? null,
                'equipment' => $equipmentNames === [] ? null : implode(', ', $equipmentNames),
                'image' => $item['images'][0]['image'] ?? null,
            ];
        }

        return $exercises;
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
