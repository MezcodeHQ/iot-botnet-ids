<?php
require_once __DIR__.'/../includes/config.php';
out(['ok'=>true,'events'=>db()->query("SELECT * FROM security_events ORDER BY created_at DESC LIMIT 50")->fetchAll()]);
