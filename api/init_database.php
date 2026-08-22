<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json; charset=utf-8');

try {

    $pdo = db();

    // ========================================================
    // GATEWAYS
    // ========================================================

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS gateways (
            id BIGSERIAL PRIMARY KEY,

            gateway_id VARCHAR(64)
                UNIQUE
                NOT NULL,

            ip VARCHAR(64),

            rssi INTEGER DEFAULT 0,

            free_heap BIGINT DEFAULT 0,

            sd_ok BOOLEAN DEFAULT FALSE,

            status VARCHAR(20)
                DEFAULT 'ONLINE',

            last_seen TIMESTAMPTZ
                DEFAULT NOW()
        )
    ");


    // ========================================================
    // DEVICES
    // ========================================================

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS devices (
            id BIGSERIAL PRIMARY KEY,

            device_id VARCHAR(64)
                UNIQUE
                NOT NULL,

            ip VARCHAR(64),

            mac VARCHAR(32),

            temperature NUMERIC(6,2),

            humidity NUMERIC(6,2),

            last_seen TIMESTAMPTZ
                DEFAULT NOW()
        )
    ");


    // ========================================================
    // TRAFFIC METRICS
    // ========================================================

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS traffic_metrics (
            id BIGSERIAL PRIMARY KEY,

            device_id VARCHAR(64)
                NOT NULL,

            packet_rate INTEGER
                DEFAULT 0,

            connection_rate INTEGER
                DEFAULT 0,

            outbound_bytes BIGINT
                DEFAULT 0,

            security_status VARCHAR(20)
                DEFAULT 'NORMAL',

            created_at TIMESTAMPTZ
                DEFAULT NOW()
        )
    ");


    // Add simulation mode for upgraded dashboard / controlled testing
    $pdo->exec("ALTER TABLE traffic_metrics ADD COLUMN IF NOT EXISTS simulation_mode VARCHAR(32) DEFAULT 'NORMAL'");

    // ========================================================
    // SECURITY EVENTS
    // ========================================================

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS security_events (
            id BIGSERIAL PRIMARY KEY,

            gateway_id VARCHAR(64),

            device_id VARCHAR(64),

            attack_type VARCHAR(100),

            threat_level VARCHAR(20),

            description TEXT,

            packet_rate INTEGER
                DEFAULT 0,

            connection_rate INTEGER
                DEFAULT 0,

            outbound_bytes BIGINT
                DEFAULT 0,

            created_at TIMESTAMPTZ
                DEFAULT NOW()
        )
    ");


    // ========================================================
    // INDEXES
    // ========================================================

    $pdo->exec("
        CREATE INDEX IF NOT EXISTS
        idx_metrics_created
        ON traffic_metrics(created_at DESC)
    ");


    $pdo->exec("
        CREATE INDEX IF NOT EXISTS
        idx_events_created
        ON security_events(created_at DESC)
    ");


    // ========================================================
    // VERIFY TABLES
    // ========================================================

    $stmt = $pdo->query("
        SELECT table_name
        FROM information_schema.tables
        WHERE table_schema = 'public'
        ORDER BY table_name
    ");

    $tables = $stmt->fetchAll(
        PDO::FETCH_COLUMN
    );


    echo json_encode(
        [
            'ok' => true,

            'message' =>
                'IoT Botnet IDS database initialized successfully',

            'database' =>
                'connected',

            'tables' =>
                $tables,

            'time' =>
                date(DATE_ATOM)
        ],

        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_SLASHES
    );

}

catch (Throwable $e) {

    http_response_code(500);

    echo json_encode(
        [
            'ok' => false,

            'message' =>
                'Database initialization failed',

            'error' =>
                $e->getMessage()
        ],

        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_SLASHES
    );
}
