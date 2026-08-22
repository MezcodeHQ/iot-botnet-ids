<?php
require_once __DIR__.'/../includes/config.php'; postOnly(); auth(); $d=body();
$id=trim((string)($d['device_id']??$d['device']??'ESP8266-01'));
$pr=(int)($d['packet_rate']??$d['requests']??0); $cr=(int)($d['connection_rate']??$d['connections']??0); $ob=(int)($d['outbound_bytes']??0);
$mode=strtoupper(trim((string)($d['simulation_mode']??'NORMAL'))); if(!in_array($mode,['NORMAL','REQUEST_FLOOD','CONNECTION_FLOOD','HIGH_VOLUME'],true))$mode='NORMAL';
$status='NORMAL'; if($pr>=20||$cr>=15||$ob>=12000)$status='CRITICAL'; elseif($pr>=10||$cr>=8||$ob>=5000)$status='WARNING';
$p=db(); $p->beginTransaction();
$q=$p->prepare("INSERT INTO devices(device_id,ip,mac,temperature,humidity,last_seen) VALUES(?,?,?,?,?,NOW()) ON CONFLICT(device_id) DO UPDATE SET ip=EXCLUDED.ip,mac=EXCLUDED.mac,temperature=EXCLUDED.temperature,humidity=EXCLUDED.humidity,last_seen=NOW()");
$q->execute([$id,$d['ip']??'', $d['mac']??'', (float)($d['temperature']??0),(float)($d['humidity']??0)]);
$hasMode=(bool)$p->query("SELECT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema='public' AND table_name='traffic_metrics' AND column_name='simulation_mode')")->fetchColumn();
if($hasMode){$q=$p->prepare("INSERT INTO traffic_metrics(device_id,packet_rate,connection_rate,outbound_bytes,security_status,simulation_mode) VALUES(?,?,?,?,?,?)");$q->execute([$id,$pr,$cr,$ob,$status,$mode]);}
else{$q=$p->prepare("INSERT INTO traffic_metrics(device_id,packet_rate,connection_rate,outbound_bytes,security_status) VALUES(?,?,?,?,?)");$q->execute([$id,$pr,$cr,$ob,$status]);}
$p->commit(); out(['ok'=>true,'message'=>'Telemetry stored','status'=>$status,'simulation_mode'=>$mode]);
