<?php
require_once __DIR__.'/../includes/config.php';
$p=db(); $gw=$p->query("SELECT * FROM gateways ORDER BY last_seen DESC LIMIT 1")->fetch() ?: null;
$dev=$p->query("SELECT * FROM devices ORDER BY last_seen DESC LIMIT 1")->fetch() ?: null;
$met=$p->query("SELECT * FROM traffic_metrics ORDER BY created_at DESC LIMIT 1")->fetch() ?: null;
$alerts=$p->query("SELECT COUNT(*) c FROM security_events WHERE created_at >= CURRENT_DATE")->fetch()['c'] ?? 0;
$online=$p->query("SELECT COUNT(*) c FROM devices WHERE last_seen > NOW()-INTERVAL '90 seconds'")->fetch()['c'] ?? 0;
if($gw) $gw['online'] = strtotime($gw['last_seen']) > time()-90;
out(['ok'=>true,'gateway'=>$gw,'device'=>$dev,'metrics'=>$met,'alerts_today'=>(int)$alerts,'online_devices'=>(int)$online]);
