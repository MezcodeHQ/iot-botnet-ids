<?php
require_once __DIR__.'/../includes/config.php';
try {
    $p=db();
    $gw=$p->query("SELECT * FROM gateways ORDER BY last_seen DESC LIMIT 1")->fetch() ?: null;
    $dev=$p->query("SELECT * FROM devices ORDER BY last_seen DESC LIMIT 1")->fetch() ?: null;
    $hasMode=(bool)$p->query("SELECT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema='public' AND table_name='traffic_metrics' AND column_name='simulation_mode')")->fetchColumn();
    $modeSelect=$hasMode ? ", simulation_mode" : ", 'NORMAL' AS simulation_mode";
    $met=$p->query("SELECT *, CASE WHEN security_status='CRITICAL' THEN CASE WHEN outbound_bytes>=12000 THEN 'HIGH VOLUME TRAFFIC' WHEN packet_rate>=20 THEN 'REQUEST FLOOD' WHEN connection_rate>=15 THEN 'CONNECTION FLOOD' ELSE 'RULE THRESHOLD EXCEEDED' END WHEN security_status='WARNING' THEN 'SUSPICIOUS TRAFFIC' ELSE 'NONE' END AS detection_type {$modeSelect} FROM traffic_metrics ORDER BY created_at DESC LIMIT 1")->fetch() ?: null;
    $alerts=(int)($p->query("SELECT COUNT(*) FROM security_events WHERE created_at >= CURRENT_DATE")->fetchColumn() ?: 0);
    $online=(int)($p->query("SELECT COUNT(*) FROM devices WHERE last_seen > NOW()-INTERVAL '90 seconds'")->fetchColumn() ?: 0);
    if($gw) $gw['online']=strtotime($gw['last_seen'])>time()-90;
    out(['ok'=>true,'gateway'=>$gw,'device'=>$dev,'metrics'=>$met,'alerts_today'=>$alerts,'online_devices'=>$online]);
} catch(Throwable $e) { out(['ok'=>false,'message'=>'Dashboard statistics unavailable'],500); }
