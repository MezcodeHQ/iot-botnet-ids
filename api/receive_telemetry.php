<?php
require_once __DIR__.'/../includes/config.php';
postOnly();
auth();

$d = body();

$deviceId = trim((string)($d['device_id'] ?? $d['device'] ?? 'ESP8266-01'));
$ip       = trim((string)($d['ip'] ?? ''));
$mac      = trim((string)($d['mac'] ?? ''));
$temp     = (float)($d['temperature'] ?? 0);
$humidity = (float)($d['humidity'] ?? 0);
$requests = (int)($d['packet_rate'] ?? $d['requests'] ?? 0);
$connections = (int)($d['connection_rate'] ?? $d['connections'] ?? 0);
$bytes    = (int)($d['outbound_bytes'] ?? 0);

$mode = strtoupper(trim((string)($d['simulation_mode'] ?? $d['mode'] ?? 'NORMAL')));
$allowedModes = ['NORMAL','REQUEST_FLOOD','CONNECTION_FLOOD','HIGH_VOLUME'];
if (!in_array($mode, $allowedModes, true)) {
    $mode = 'NORMAL';
}

$status = 'NORMAL';
if ($requests >= 20 || $connections >= 15 || $bytes >= 12000) {
    $status = 'CRITICAL';
} elseif ($requests >= 10 || $connections >= 8 || $bytes >= 5000) {
    $status = 'WARNING';
}

try {
    $pdo = db();
    $pdo->beginTransaction();

    // Preserve a previously known IP/MAC if a later telemetry packet omits it.
    // Once the ESP32 supplies valid values, this upsert refreshes last_seen every cycle.
    $stmt = $pdo->prepare("
        INSERT INTO devices
            (device_id, ip, mac, temperature, humidity, last_seen)
        VALUES
            (:device_id, NULLIF(:ip,''), NULLIF(:mac,''), :temperature, :humidity, NOW())
        ON CONFLICT(device_id)
        DO UPDATE SET
            ip = COALESCE(NULLIF(EXCLUDED.ip,''), devices.ip),
            mac = COALESCE(NULLIF(EXCLUDED.mac,''), devices.mac),
            temperature = EXCLUDED.temperature,
            humidity = EXCLUDED.humidity,
            last_seen = NOW()
    ");

    $stmt->execute([
        ':device_id' => $deviceId,
        ':ip' => $ip,
        ':mac' => $mac,
        ':temperature' => $temp,
        ':humidity' => $humidity
    ]);

    $hasMode = (bool)$pdo->query("
        SELECT EXISTS (
            SELECT 1
            FROM information_schema.columns
            WHERE table_schema='public'
              AND table_name='traffic_metrics'
              AND column_name='simulation_mode'
        )
    ")->fetchColumn();

    if ($hasMode) {
        $stmt = $pdo->prepare("
            INSERT INTO traffic_metrics
                (device_id, packet_rate, connection_rate, outbound_bytes, security_status, simulation_mode)
            VALUES
                (:device_id, :packet_rate, :connection_rate, :outbound_bytes, :security_status, :simulation_mode)
        ");
        $stmt->execute([
            ':device_id' => $deviceId,
            ':packet_rate' => $requests,
            ':connection_rate' => $connections,
            ':outbound_bytes' => $bytes,
            ':security_status' => $status,
            ':simulation_mode' => $mode
        ]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO traffic_metrics
                (device_id, packet_rate, connection_rate, outbound_bytes, security_status)
            VALUES
                (:device_id, :packet_rate, :connection_rate, :outbound_bytes, :security_status)
        ");
        $stmt->execute([
            ':device_id' => $deviceId,
            ':packet_rate' => $requests,
            ':connection_rate' => $connections,
            ':outbound_bytes' => $bytes,
            ':security_status' => $status
        ]);
    }

    $pdo->commit();

    out([
        'ok' => true,
        'message' => 'Telemetry stored',
        'device_id' => $deviceId,
        'ip' => $ip,
        'mac' => $mac,
        'status' => $status,
        'simulation_mode' => $mode
    ]);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[receive_telemetry.php] '.$e->getMessage());
    out([
        'ok' => false,
        'message' => 'Telemetry storage failed'
    ], 500);
}
