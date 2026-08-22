<?php
require_once __DIR__.'/../includes/config.php';
try {
    $events = db()->query("
        SELECT
            id,
            gateway_id,
            device_id,
            attack_type,
            threat_level,
            description,
            packet_rate,
            connection_rate,
            outbound_bytes,
            created_at
        FROM security_events
        ORDER BY created_at DESC
        LIMIT 50
    ")->fetchAll();
    out(['ok'=>true,'events'=>$events]);
} catch (Throwable $e) {
    error_log('[events.php] '.$e->getMessage());
    out(['ok'=>false,'events'=>[],'message'=>'Security events unavailable'],500);
}
