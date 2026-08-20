<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Kuala_Lumpur');

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $url = getenv('DATABASE_URL');
    if (!$url) throw new RuntimeException('DATABASE_URL is not configured.');
    $p = parse_url($url);
    $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s;sslmode=require",
        $p['host'], $p['port'] ?? 5432, ltrim($p['path'], '/'));
    $pdo = new PDO($dsn, $p['user'] ?? '', $p['pass'] ?? '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    return $pdo;
}
function out(array $data, int $code=200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}
function body(): array {
    $raw = file_get_contents('php://input') ?: '';
    $d = json_decode($raw, true);
    return is_array($d) ? $d : [];
}
function apiKey(): string {
    if (!empty($_SERVER['HTTP_X_API_KEY'])) return trim($_SERVER['HTTP_X_API_KEY']);
    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $k=>$v) if (strtolower($k)==='x-api-key') return trim($v);
    }
    return '';
}
function auth(): void {
    $expected = getenv('DEVICE_API_KEY') ?: '';
    if (!$expected || !hash_equals($expected, apiKey())) out(['ok'=>false,'message'=>'Unauthorized'],401);
}
function postOnly(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(['ok'=>false,'message'=>'POST required'],405);
}
