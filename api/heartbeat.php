<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json; charset=utf-8');

try {

    // ========================================================
    // AUTHENTICATION
    // ========================================================

    $expectedApiKey = getenv('DEVICE_API_KEY') ?: '';

    $receivedApiKey =
        $_SERVER['HTTP_X_API_KEY'] ?? '';

    if (
        $expectedApiKey === '' ||
        !hash_equals(
            $expectedApiKey,
            $receivedApiKey
        )
    ) {

        http_response_code(401);

        echo json_encode([
            'ok' => false,
            'message' => 'Unauthorized'
        ]);

        exit;
    }


    // ========================================================
    // READ JSON
    // ========================================================

    $rawInput =
        file_get_contents('php://input');

    $data =
        json_decode(
            $rawInput,
            true
        );


    if (!is_array($data)) {

        http_response_code(400);

        echo json_encode([
            'ok' => false,
            'message' => 'Invalid JSON'
        ]);

        exit;
    }


    // ========================================================
    // VALUES
    // ========================================================

    $gatewayId =
        trim(
            (string)(
                $data['gateway_id']
                ?? ''
            )
        );

    $ip =
        trim(
            (string)(
                $data['ip']
                ?? ''
            )
        );

    $rssi =
        (int)(
            $data['rssi']
            ?? 0
        );

    $freeHeap =
        (int)(
            $data['free_heap']
            ?? 0
        );


    /*
     * IMPORTANT:
     *
     * PostgreSQL BOOLEAN accepts actual boolean values,
     * but PDO parameter handling can turn PHP false
     * into an empty string.
     *
     * Therefore explicitly send PostgreSQL-compatible
     * text values.
     */

    $sdOk =
        !empty($data['sd_ok'])
        ? 'true'
        : 'false';


    // ========================================================
    // VALIDATION
    // ========================================================

    if ($gatewayId === '') {

        http_response_code(400);

        echo json_encode([
            'ok' => false,
            'message' =>
                'gateway_id is required'
        ]);

        exit;
    }


    // ========================================================
    // DATABASE
    // ========================================================

    $pdo = db();


    // ========================================================
    // UPSERT GATEWAY
    // ========================================================

    $sql = "
        INSERT INTO gateways
        (
            gateway_id,
            ip,
            rssi,
            free_heap,
            sd_ok,
            status,
            last_seen
        )

        VALUES
        (
            :gateway_id,
            :ip,
            :rssi,
            :free_heap,
            CAST(:sd_ok AS BOOLEAN),
            'ONLINE',
            NOW()
        )

        ON CONFLICT (gateway_id)

        DO UPDATE SET

            ip =
                EXCLUDED.ip,

            rssi =
                EXCLUDED.rssi,

            free_heap =
                EXCLUDED.free_heap,

            sd_ok =
                EXCLUDED.sd_ok,

            status =
                'ONLINE',

            last_seen =
                NOW()
    ";


    $stmt =
        $pdo->prepare($sql);


    $stmt->execute([
        ':gateway_id' =>
            $gatewayId,

        ':ip' =>
            $ip,

        ':rssi' =>
            $rssi,

        ':free_heap' =>
            $freeHeap,

        ':sd_ok' =>
            $sdOk
    ]);


    // ========================================================
    // SUCCESS
    // ========================================================

    echo json_encode(
        [
            'ok' => true,

            'message' =>
                'Heartbeat received',

            'gateway_id' =>
                $gatewayId,

            'status' =>
                'ONLINE',

            'ip' =>
                $ip,

            'rssi' =>
                $rssi,

            'free_heap' =>
                $freeHeap,

            'sd_ok' =>
                ($sdOk === 'true'),

            'server_time' =>
                date(DATE_ATOM)
        ],

        JSON_UNESCAPED_SLASHES
    );

}

catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'ok' => false,

        'message' =>
            'Heartbeat processing failed',

        'error' =>
            $e->getMessage()
    ]);
}
