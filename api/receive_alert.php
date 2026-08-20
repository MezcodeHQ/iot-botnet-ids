<?php
require_once __DIR__.'/../includes/config.php'; postOnly(); auth(); $d=body();
$q=db()->prepare("INSERT INTO security_events(gateway_id,device_id,attack_type,threat_level,description,packet_rate,connection_rate,outbound_bytes) VALUES(?,?,?,?,?,?,?,?)");
$q->execute([$d['gateway_id']??'GW-ESP32-01',$d['device_id']??'ESP8266-01',$d['attack_type']??'Botnet Activity',$d['threat_level']??'HIGH',$d['description']??'Rule-based IDS alert',(int)($d['packet_rate']??0),(int)($d['connection_rate']??0),(int)($d['outbound_bytes']??0)]);
out(['ok'=>true,'message'=>'Alert stored']);
