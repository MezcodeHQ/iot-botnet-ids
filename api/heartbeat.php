<?php
require_once __DIR__.'/../includes/config.php'; postOnly(); auth(); $d=body();
$gid=trim((string)($d['gateway_id']??'GW-ESP32-01'));
$q=db()->prepare("INSERT INTO gateways(gateway_id,ip,rssi,free_heap,sd_ok,status,last_seen) VALUES(?,?,?,?,?,'ONLINE',NOW())
ON CONFLICT(gateway_id) DO UPDATE SET ip=EXCLUDED.ip,rssi=EXCLUDED.rssi,free_heap=EXCLUDED.free_heap,sd_ok=EXCLUDED.sd_ok,status='ONLINE',last_seen=NOW()");
$q->execute([$gid,$d['ip']??'',(int)($d['rssi']??0),(int)($d['free_heap']??0),!empty($d['sd_ok'])]);
out(['ok'=>true,'message'=>'Heartbeat received','gateway_id'=>$gid]);
