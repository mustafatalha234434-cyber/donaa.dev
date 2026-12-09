<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/admin',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$dataFile = __DIR__ . '/data/jobs.json';

function respond($data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function readJobs(string $file): array
{
    return is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
}

function writeJobs(string $file, array $jobs): void
{
    file_put_contents($file, json_encode(array_values($jobs), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}

function clean(mixed $value, int $max = 2000): string
{
    return mb_substr(trim((string) $value), 0, $max);
}

function validDate(string $value): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

$action = $_GET['action'] ?? '';
$body = json_decode((string) file_get_contents('php://input'), true) ?: [];

if ($action === 'login') {
    $userOk = hash_equals(ADMIN_USERNAME, clean($body['username'] ?? '', 100));
    $passOk = ADMIN_PASSWORD_HASH !== '' && password_verify((string) ($body['password'] ?? ''), ADMIN_PASSWORD_HASH);
    if (!$userOk || !$passOk) {
        sleep(1);
        respond(['error' => 'Kullanıcı adı veya şifre hatalı'], 401);
    }
    session_regenerate_id(true);
    $_SESSION['admin'] = true;
    respond(['ok' => true]);
}

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    respond(['ok' => true]);
}

if (empty($_SESSION['admin'])) {
    respond(['error' => 'Giriş gerekli'], 401);
}

if ($action === 'list') {
    respond(readJobs($dataFile));
}

if ($action === 'save') {
    $job = [
        'client' => clean($body['client'] ?? '', 120),
        'request' => clean($body['request'] ?? ''),
        'taken_on' => clean($body['taken_on'] ?? '', 10),
        'delivery_on' => clean($body['delivery_on'] ?? '', 10),
        'status' => ($body['status'] ?? '') === 'teslim' ? 'teslim' : 'aktif',
        'amount' => round(max(0.0, (float) ($body['amount'] ?? 0)), 2),
    ];
    if ($job['client'] === '' || !validDate($job['taken_on']) || ($job['delivery_on'] !== '' && !validDate($job['delivery_on']))) {
        respond(['error' => 'Müşteri adı ve geçerli tarihler gerekli'], 422);
    }

    $jobs = readJobs($dataFile);
    $id = clean($body['id'] ?? '', 40);
    if ($id === '') {
        $job['id'] = uniqid('job_', true);
        $job['created_at'] = date('c');
        $jobs[] = $job;
    } else {
        foreach ($jobs as &$existing) {
            if ($existing['id'] === $id) {
                $job = array_merge($existing, $job);
                $existing = $job;
                break;
            }
        }
        unset($existing);
    }
    writeJobs($dataFile, $jobs);
    respond($job);
}

if ($action === 'delete') {
    $id = clean($body['id'] ?? '', 40);
    $jobs = array_filter(readJobs($dataFile), fn ($j) => $j['id'] !== $id);
    writeJobs($dataFile, $jobs);
    respond(['ok' => true]);
}

respond(['error' => 'Bilinmeyen işlem'], 400);
