<?php

/*
 * ============================================================
 * FINAL YEAR PROJECT
 *
 * LIGHTWEIGHT RULE-BASED IOT BOTNET DETECTION
 * AND TRAFFIC MONITORING USING ESP32 GATEWAY
 *
 * FILE:
 * api/stats.php
 *
 * PURPOSE:
 * Provide live dashboard information from PostgreSQL.
 * ============================================================
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/../includes/config.php';

try {

    // ========================================================
    // DATABASE CONNECTION
    // ========================================================

    $pdo = db();


    // ========================================================
    // GATEWAY
    // ========================================================
    //
    // Gateway is ONLINE when heartbeat was received
    // during the last 90 seconds.
    // ========================================================

    $gatewayStmt = $pdo->query("
        SELECT
            *,
            CASE
                WHEN last_seen > NOW() - INTERVAL '90 seconds'
                THEN TRUE
                ELSE FALSE
            END AS online
        FROM gateways
        ORDER BY last_seen DESC
        LIMIT 1
    ");

    $gateway = $gatewayStmt->fetch(PDO::FETCH_ASSOC);

    if (!$gateway) {

        $gateway = null;
    }


    // ========================================================
    // LATEST ESP8266 DEVICE
    // ========================================================
    //
    // IMPORTANT:
    // Device status is calculated by PostgreSQL.
    //
    // We do NOT let JavaScript compare timestamps because
    // browser timezone/date parsing can produce incorrect
    // ONLINE/OFFLINE results.
    // ========================================================

    $deviceStmt = $pdo->query("
        SELECT
            *,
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


    // ========================================================
    // ONLINE DEVICE COUNT
    // ========================================================

    $onlineDeviceStmt = $pdo->query("
        SELECT COUNT(*)
        FROM devices
        WHERE last_seen > NOW() - INTERVAL '90 seconds'
    ");

    $onlineDevices = (int) $onlineDeviceStmt->fetchColumn();


    // ========================================================
    // ALERTS TODAY
    // ========================================================

    $alertsToday = 0;

    try {

        $alertStmt = $pdo->query("
            SELECT COUNT(*)
            FROM security_events
            WHERE created_at >= CURRENT_DATE
        ");

        $alertsToday =
            (int) $alertStmt->fetchColumn();

    } catch (Throwable $e) {

        /*
         * Keep dashboard running even if the security_events
         * table has not been initialized yet.
         */

        $alertsToday = 0;
    }


    // ========================================================
    // CRITICAL EVENTS TODAY
    // ========================================================

    $criticalToday = 0;

    try {

        $criticalStmt = $pdo->query("
            SELECT COUNT(*)
            FROM security_events
            WHERE created_at >= CURRENT_DATE
            AND UPPER(threat_level) = 'CRITICAL'
        ");

        $criticalToday =
            (int) $criticalStmt->fetchColumn();

    } catch (Throwable $e) {

        $criticalToday = 0;
    }


    // ========================================================
    // SECURITY STATUS
    // ========================================================

    $securityStatus = 'NORMAL';

    if (
        $device &&
        !empty($device['gateway_status'])
    ) {

        $securityStatus =
            strtoupper(
                $device['gateway_status']
            );
    }


    // Safety validation

    if (
        !in_array(
            $securityStatus,
            [
                'NORMAL',
                'WARNING',
                'CRITICAL'
            ],
            true
        )
    ) {

        $securityStatus =
            'NORMAL';
    }


    // ========================================================
    // SIMULATION MODE
    // ========================================================

    $simulationMode =
        'NORMAL';

    if (
        $device &&
        isset($device['simulation_mode']) &&
        !empty($device['simulation_mode'])
    ) {

        $simulationMode =
            strtoupper(
                $device['simulation_mode']
            );
    }


    // ========================================================
    // RECENT SECURITY EVENTS
    // ========================================================

    $recentEvents = [];

    try {

        $eventStmt = $pdo->query("
            SELECT *
            FROM security_events
            ORDER BY created_at DESC
            LIMIT 10
        ");

        $recentEvents =
            $eventStmt->fetchAll(
                PDO::FETCH_ASSOC
            );

    } catch (Throwable $e) {

        $recentEvents = [];
    }


    // ========================================================
    // DATABASE TIME
    // ========================================================

    $timeStmt = $pdo->query("
        SELECT NOW()
    ");

    $databaseTime =
        $timeStmt->fetchColumn();


    // ========================================================
    // RESPONSE
    // ========================================================

    echo json_encode(
        [
            'ok' => true,

            'database' =>
                'connected',

            'server_time' =>
                $databaseTime,

            'online_devices' =>
                $onlineDevices,

            'alerts_today' =>
                $alertsToday,

            'critical_today' =>
                $criticalToday,

            'security_status' =>
                $securityStatus,

            'simulation_mode' =>
                $simulationMode,

            'gateway' =>
                $gateway,

            'device' =>
                $device,

            'recent_events' =>
                $recentEvents
        ],
        JSON_UNESCAPED_SLASHES |
        JSON_UNESCAPED_UNICODE
    );

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode(
        [
            'ok' => false,

            'database' =>
                'error',

            'message' =>
                $e->getMessage()
        ],
        JSON_UNESCAPED_SLASHES |
        JSON_UNESCAPED_UNICODE
    );
}
