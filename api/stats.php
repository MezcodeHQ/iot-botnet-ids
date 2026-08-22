<?php
require_once __DIR__.'/../includes/config.php';

try {
    $pdo = db();

    $gateway = $pdo->query("
        SELECT
            gateway_id,
            ip,
            rssi,
            free_heap,
            sd_ok,
            status,
            last_seen,
            (last_seen > NOW() - INTERVAL '90 seconds') AS online
        FROM gateways
        ORDER BY last_seen DESC
        LIMIT 1
    ")->fetch() ?: null;

   $deviceStmt = $pdo->query("
    SELECT
        id,
        device_id,
        ip,
        mac,
        temperature,
        humidity,
        packet_rate,
        connection_rate,
        outbound_bytes,
        gateway_status,
        simulation_mode,
        last_seen,

        CASE
            WHEN last_seen > NOW() - INTERVAL '90 seconds'
            THEN TRUE
            ELSE FALSE
        END AS online

    FROM devices

    ORDER BY last_seen DESC

    LIMIT 1
");

$device = $deviceStmt->fetch(PDO::FETCH_ASSOC);

if (!$device) {
    $device = null;
}
    $hasMode = (bool)$pdo->query("
        SELECT EXISTS (
            SELECT 1
            FROM information_schema.columns
            WHERE table_schema='public'
              AND table_name='traffic_metrics'
              AND column_name='simulation_mode'
        )
    ")->fetchColumn();

    $modeSelect = $hasMode
        ? "simulation_mode"
        : "'NORMAL' AS simulation_mode";

    $metrics = $pdo->query("
        SELECT
            device_id,
            packet_rate,
            connection_rate,
            outbound_bytes,
            security_status,
            {$modeSelect},
            created_at,
            CASE
                WHEN security_status='CRITICAL' THEN
                    CASE
                        WHEN {$modeSelect}='HIGH_VOLUME' THEN 'HIGH VOLUME TRAFFIC'
                        WHEN {$modeSelect}='CONNECTION_FLOOD' THEN 'CONNECTION FLOOD'
                        WHEN {$modeSelect}='REQUEST_FLOOD' THEN 'REQUEST FLOOD'
                        WHEN outbound_bytes>=12000 THEN 'HIGH VOLUME TRAFFIC'
                        WHEN packet_rate>=20 THEN 'REQUEST FLOOD'
                        WHEN connection_rate>=15 THEN 'CONNECTION FLOOD'
                        ELSE 'RULE THRESHOLD EXCEEDED'
                    END
                WHEN security_status='WARNING' THEN 'SUSPICIOUS TRAFFIC'
                ELSE 'NONE'
            END AS detection_type
        FROM traffic_metrics
        ORDER BY created_at DESC
        LIMIT 1
    ")->fetch() ?: null;

    $alertsToday = (int)($pdo->query("
        SELECT COUNT(*)
        FROM security_events
        WHERE created_at >= CURRENT_DATE
    ")->fetchColumn() ?: 0);

    $criticalToday = (int)($pdo->query("
        SELECT COUNT(*)
        FROM security_events
        WHERE created_at >= CURRENT_DATE
          AND UPPER(threat_level)='CRITICAL'
    ")->fetchColumn() ?: 0);

    $onlineDevices = (int)($pdo->query("
        SELECT COUNT(*)
        FROM devices
        WHERE last_seen > NOW() - INTERVAL '90 seconds'
    ")->fetchColumn() ?: 0);

    out([
        'ok' => true,
        'database' => 'connected',
        'server_time' => date(DATE_ATOM),
        'gateway' => $gateway,
        'device' => $device,
        'metrics' => $metrics,
        'alerts_today' => $alertsToday,
        'critical_today' => $criticalToday,
        'online_devices' => $onlineDevices
    ]);

} catch (Throwable $e) {
    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'message' => 'Dashboard statistics unavailable',
        'error' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ], JSON_PRETTY_PRINT);
}
