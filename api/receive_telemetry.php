<?php
require_once __DIR__.'/../includes/config.php'; postOnly(); auth(); $d=body();
$id=trim((string)($d['device_id']??$d['device']??'ESP8266-01'));
$pr=(int)($d['packet_rate']??$d['requests']??0); $cr=(int)($d['connection_rate']??$d['connections']??0); $ob=(int)($d['outbound_bytes']??0);
$status='NORMAL'; if($pr>=20||$cr>=15||$ob>=50000)$status='CRITICAL'; elseif($pr>=10||$cr>=8||$ob>=20000)$status='WARNING';
$p=db(); $p->beginTransaction();
$q=$p->prepare("INSERT INTO devices(device_id,ip,mac,temperature,humidity,last_seen) VALUES(?,?,?,?,?,NOW())
ON CONFLICT(device_id) DO UPDATE SET ip=EXCLUDED.ip,mac=EXCLUDED.mac,temperature=EXCLUDED.temperature,humidity=EXCLUDED.humidity,last_seen=NOW()");
$q->execute([$id,$d['ip']??'', $d['mac']??'', (float)($d['temperature']??0),(float)($d['humidity']??0)]);
$q=$p->prepare("INSERT INTO traffic_metrics(device_id,packet_rate,connection_rate,outbound_bytes,security_status) VALUES(?,?,?,?,?)");
$q->execute([$id,$pr,$cr,$ob,$status]);
if($status!=='NORMAL'){ $q=$p->prepare("INSERT INTO security_events(gateway_id,device_id,attack_type,threat_level,description,packet_rate,connection_rate,outbound_bytes) VALUES(?,?,?,?,?,?,?,?)");
$q->execute(['GW-ESP32-01',$id,'Rule Threshold Exceeded',$status,'Gateway traffic threshold exceeded',$pr,$cr,$ob]); }
$p->commit(); out(['ok'=>true,'message'=>'Telemetry stored','status'=>$status]);
