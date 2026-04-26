<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

const WAVELOG_API_KEY = 'YOUR_READ_ONLY_API_KEY';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'failed', 'reason' => 'Only POST is allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['status' => 'failed', 'reason' => 'Invalid JSON']);
    exit;
}

$action = (string)($data['action'] ?? '');
$baseUrl = normalize_base_url((string)($data['wavelog'] ?? ''));

if ($baseUrl === '') {
    http_response_code(400);
    echo json_encode(['status' => 'failed', 'reason' => 'Missing wavelog']);
    exit;
}

if ($action === 'station_info') {
    $url = $baseUrl . '/index.php/api/station_info/' . rawurlencode(WAVELOG_API_KEY);
    $result = http_request($url, 'GET', null);
    respond_result($result);
    exit;
}

if ($action === 'get_contacts_adif') {
    $allowedFields = ['CALL', 'DXCC', 'COUNTRY', 'QSO_DATE', 'TIME_ON', 'BAND', 'MODE', 'SUBMODE', 'RST_SENT', 'RST_RCVD'];
    $requestedFields = isset($data['fields']) && is_array($data['fields']) ? $data['fields'] : [];
    $safeFields = array_values(array_intersect($requestedFields, $allowedFields));

    if (count($safeFields) === 0) {
        $safeFields = $allowedFields;
    }

    $payload = [
        'key' => WAVELOG_API_KEY,
        'station_id' => (string)($data['station_id'] ?? ''),
        'fetchfromid' => (int)($data['fetchfromid'] ?? 0),
        'output_format' => (string)($data['output_format'] ?? 'json'),
        'fields' => $safeFields
    ];

    if ($payload['station_id'] === '') {
        http_response_code(400);
        echo json_encode(['status' => 'failed', 'reason' => 'Missing station_id']);
        exit;
    }

    $url = $baseUrl . '/index.php/api/get_contacts_adif';
    $result = http_request($url, 'POST', json_encode($payload));
    respond_result($result);
    exit;
}

http_response_code(400);
echo json_encode(['status' => 'failed', 'reason' => 'Unsupported action']);

function normalize_base_url(string $url): string
{
    $url = rtrim($url, '/');
    return preg_replace('#/index\.php$#i', '', $url) ?? $url;
}

function http_request(string $url, string $method, ?string $body): array
{
    $ch = curl_init($url);
    if ($ch === false) {
        return ['status' => 500, 'body' => json_encode(['status' => 'failed', 'reason' => 'Curl init failed'])];
    }

    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json', 'Content-Type: application/json']);

    if ($method === 'POST' && $body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    $responseBody = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    if ($responseBody === false) {
        $err = curl_error($ch);
        curl_close($ch);
        return ['status' => 502, 'body' => json_encode(['status' => 'failed', 'reason' => 'Upstream request failed: ' . $err])];
    }

    curl_close($ch);
    return ['status' => $httpCode > 0 ? $httpCode : 500, 'body' => $responseBody];
}

function respond_result(array $result): void
{
    $status = (int)($result['status'] ?? 500);
    $body = (string)($result['body'] ?? '{}');

    http_response_code($status);
    echo $body;
}
