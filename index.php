<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>IoT Botnet IDS Command Center</title>
<link rel="stylesheet" href="/assets/style.css?v=20260822-2">
</head>
<body>
<div class="bg"></div>
<main>
<header>
  <div><small>FINAL YEAR PROJECT • ESP32 GATEWAY</small><h1>IoT Botnet Detection <span>Command Center</span></h1><p>Lightweight Rule-Based IoT Botnet Detection and Traffic Monitoring Using ESP32 Gateway</p></div>
  <div class="header-badges"><div id="db" class="pill on">DATABASE LIVE</div><div id="gw" class="pill off">GATEWAY OFFLINE</div></div>
</header>

<section class="grid kpis">
  <div class="card kpi"><label>ONLINE DEVICES</label><strong id="online">0</strong><small>seen in last 90 sec</small></div>
  <div class="card kpi"><label>ALERTS TODAY</label><strong id="alerts">0</strong><small>security events</small></div>
  <div id="statusCard" class="card kpi status-normal"><label>SECURITY STATUS</label><strong id="status">NORMAL</strong><small id="detection">No threat detected</small></div>
  <div class="card kpi"><label>SIMULATION MODE</label><strong id="mode" class="mode">NORMAL</strong><small>controlled FYP test</small></div>
</section>

<section class="grid two">
  <div class="card">
    <div class="section-head"><div><small>EDGE NODE</small><h3>ESP8266 Sensor</h3></div><span id="deviceState" class="mini-pill off">OFFLINE</span></div>
    <div class="metric"><span>Device ID</span><b id="device">--</b></div>
    <div class="metric"><span>IP Address</span><b id="deviceIp">--</b></div>
    <div class="metric"><span>MAC</span><b id="mac">--</b></div>
    <div class="sensor-row"><div><span>Temperature</span><strong id="temp">--</strong></div><div><span>Humidity</span><strong id="hum">--</strong></div></div>
  </div>
  <div class="card">
    <div class="section-head"><div><small>GATEWAY HEALTH</small><h3>ESP32 IDS Gateway</h3></div><span id="sdBadge" class="mini-pill">SD --</span></div>
    <div class="metric"><span>Gateway ID</span><b id="gatewayId">--</b></div>
    <div class="metric"><span>Internet IP</span><b id="gatewayIp">--</b></div>
    <div class="metric"><span>Wi-Fi RSSI</span><b id="rssi">--</b></div>
    <div class="metric"><span>Free Heap</span><b id="heap">--</b></div>
  </div>
</section>

<section class="grid three traffic-cards">
  <div class="card meter"><label>REQUEST RATE</label><strong><span id="rate">0</span> <small>/ 10 sec</small></strong><div class="bar"><i id="requestBar"></i></div><p>Warning 10 • Critical 20</p></div>
  <div class="card meter"><label>CONNECTIONS</label><strong><span id="conn">0</span> <small>/ 10 sec</small></strong><div class="bar"><i id="connectionBar"></i></div><p>Warning 8 • Critical 15</p></div>
  <div class="card meter"><label>TRAFFIC VOLUME</label><strong id="bytes">0 B</strong><div class="bar"><i id="bytesBar"></i></div><p>Warning 5 KB • Critical 12 KB</p></div>
</section>

<section class="grid two">
  <div class="card chart-card"><div class="section-head"><div><small>REAL-TIME</small><h3>Traffic Monitor</h3></div><span class="live-dot">LIVE</span></div><canvas id="trafficChart" height="210"></canvas><div class="legend"><span>Requests</span><span>Connections</span><span>Traffic KB</span></div></div>
  <div class="card simulation">
    <small>CONTROLLED TESTING</small><h3>Botnet Simulation Monitor</h3>
    <div id="simulationBanner" class="simulation-banner normal"><b id="simMode">NORMAL</b><span id="simText">Normal telemetry traffic</span></div>
    <div class="sim-grid"><div><span>N</span><b>Normal</b></div><div><span>R</span><b>Request Flood</b></div><div><span>C</span><b>Connection Flood</b></div><div><span>V</span><b>High Volume</b></div></div>
    <p class="hint">Start a controlled test from the NodeMCU Serial Monitor. Tests automatically return to NORMAL.</p>
  </div>
</section>

<section class="card events-card">
  <div class="section-head"><div><small>IDS EVENT LOG</small><h3>Recent Security Events</h3></div><button id="refreshEvents" type="button">Refresh</button></div>
  <div class="table-wrap"><table><thead><tr><th>Time</th><th>Device</th><th>Detection</th><th>Requests</th><th>Connections</th><th>Traffic</th><th>Level</th></tr></thead><tbody id="eventsBody"><tr><td colspan="7" class="empty">No security events recorded.</td></tr></tbody></table></div>
</section>

<section class="card flow-card"><small>SYSTEM ARCHITECTURE</small><h3>Live System Flow</h3><div class="flow"><i>DHT11</i><em>→</em><i>ESP8266</i><em>→</em><i>ESP32 IDS</i><em>→</em><i>Render API</i><em>→</em><i>PostgreSQL</i><em>→</em><i>Dashboard</i></div><p id="updated">Waiting for telemetry…</p></section>
</main>
<script src="/assets/app.js?v=20260822-2"></script>
</body></html>
