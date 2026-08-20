<?php
require_once __DIR__.'/../includes/config.php';
try { db()->query('SELECT 1'); out(['ok'=>true,'app'=>'Lightweight Rule-Based IoT Botnet Detection and Traffic Monitoring Using ESP32 Gateway','database'=>'connected','time'=>date(DATE_ATOM)]); }
catch(Throwable $e){ out(['ok'=>false,'database'=>'error','message'=>$e->getMessage()],500); }
