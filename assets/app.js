const $ = id => document.getElementById(id);
const history = { req: [], conn: [], kb: [] };
const MAX_POINTS = 28;

function safe(v, fallback='--') {
  return (v === null || v === undefined || v === '') ? fallback : v;
}
function asBool(v) {
  return v === true || v === 1 || v === '1' || v === 'true' || v === 'TRUE' || v === 't' || v === 'T';
}
function bytes(n) {
  n = Number(n || 0);
  if (n >= 1048576) return (n / 1048576).toFixed(1) + ' MB';
  if (n >= 1024) return (n / 1024).toFixed(1) + ' KB';
  return n + ' B';
}
function pct(value, critical) {
  return Math.max(0, Math.min(100, (Number(value || 0) / critical) * 100));
}
function setBar(id, value, critical) {
  const el = $(id);
  if (el) el.style.width = pct(value, critical) + '%';
}
function statusClass(s) {
  s = String(s || 'NORMAL').toUpperCase();
  return s === 'CRITICAL' ? 'critical' : (s === 'WARNING' ? 'warning' : 'normal');
}
function updateStatus(status, detection) {
  status = String(status || 'NORMAL').toUpperCase();
  $('status').textContent = status;
  $('detection').textContent = detection && detection !== 'NONE' ? detection : 'No threat detected';
  $('statusCard').className = 'card kpi status-' + statusClass(status);
}
function updateSimulation(mode) {
  mode = String(mode || 'NORMAL').toUpperCase();
  $('mode').textContent = mode;
  $('simMode').textContent = mode;
  let text = 'Normal telemetry traffic';
  if (mode === 'REQUEST_FLOOD') text = 'Controlled request-rate flood active';
  else if (mode === 'CONNECTION_FLOOD') text = 'Controlled connection-frequency test active';
  else if (mode === 'HIGH_VOLUME') text = 'Controlled high-volume traffic test active';
  $('simText').textContent = text;
  $('simulationBanner').className = 'simulation-banner ' + (mode === 'NORMAL' ? 'normal' : 'active');
}
function drawChart() {
  const c = $('trafficChart');
  if (!c) return;
  const ctx = c.getContext('2d');
  const dpr = window.devicePixelRatio || 1;
  const w = c.clientWidth;
  const h = c.clientHeight;
  if (!w || !h) return;
  if (c.width !== Math.floor(w*dpr) || c.height !== Math.floor(h*dpr)) {
    c.width = Math.floor(w*dpr);
    c.height = Math.floor(h*dpr);
  }
  ctx.setTransform(dpr,0,0,dpr,0,0);
  ctx.clearRect(0,0,w,h);
  const pad = 28, iw = w-pad*2, ih = h-pad*2;
  ctx.strokeStyle = 'rgba(130,180,210,.14)';
  ctx.lineWidth = 1;
  for (let i=0;i<5;i++) {
    const y = pad + (ih/4)*i;
    ctx.beginPath(); ctx.moveTo(pad,y); ctx.lineTo(w-pad,y); ctx.stroke();
  }
  const series = [history.req, history.conn, history.kb];
  const colors = ['#62d7ff','#9a8cff','#55e6a5'];
  series.forEach((arr,si) => {
    if (arr.length < 2) return;
    const max = Math.max(1,...arr);
    ctx.beginPath();
    arr.forEach((v,i) => {
      const x = pad + (i/(MAX_POINTS-1))*iw;
      const y = pad + ih - (v/max)*ih;
      i ? ctx.lineTo(x,y) : ctx.moveTo(x,y);
    });
    ctx.strokeStyle = colors[si];
    ctx.lineWidth = 2;
    ctx.stroke();
  });
}

async function refresh() {
  try {
    const r = await fetch('/api/stats.php?t=' + Date.now(), { cache: 'no-store' });
    const d = await r.json();
    if (!r.ok || !d.ok) throw new Error(d.message || 'Stats API error');

    const g = d.gateway || {};
    const v = d.device || {};
    const m = d.metrics || {};
    const gatewayOnline = asBool(g.online);
    const deviceOnline = asBool(v.online);
    const sdReady = asBool(g.sd_ok);

    $('online').textContent = Number(d.online_devices || 0);
    $('alerts').textContent = Number(d.alerts_today || 0);

    $('gw').textContent = gatewayOnline ? 'GATEWAY ONLINE' : 'GATEWAY OFFLINE';
    $('gw').className = 'pill ' + (gatewayOnline ? 'on' : 'off');

    $('gatewayId').textContent = safe(g.gateway_id);
    $('gatewayIp').textContent = safe(g.ip);
    $('rssi').textContent = g.rssi !== null && g.rssi !== undefined ? g.rssi + ' dBm' : '--';
    $('heap').textContent = g.free_heap !== null && g.free_heap !== undefined ? Math.round(Number(g.free_heap)/1024) + ' KB' : '--';
    $('sdBadge').textContent = 'SD ' + (sdReady ? 'READY' : 'OFFLINE');
    $('sdBadge').className = 'mini-pill ' + (sdReady ? 'on' : 'off');

    $('deviceState').textContent = deviceOnline ? 'ONLINE' : 'OFFLINE';
    $('deviceState').className = 'mini-pill ' + (deviceOnline ? 'on' : 'off');
    $('device').textContent = safe(v.device_id, 'ESP8266-01');
    $('deviceIp').textContent = safe(v.ip);
    $('mac').textContent = safe(v.mac);
    $('temp').textContent = v.temperature !== null && v.temperature !== undefined ? Number(v.temperature).toFixed(1) + ' °C' : '--';
    $('hum').textContent = v.humidity !== null && v.humidity !== undefined ? Number(v.humidity).toFixed(1) + ' %' : '--';

    const req = Number(m.packet_rate || 0);
    const con = Number(m.connection_rate || 0);
    const b = Number(m.outbound_bytes || 0);
    $('rate').textContent = req;
    $('conn').textContent = con;
    $('bytes').textContent = bytes(b);
    setBar('requestBar', req, 20);
    setBar('connectionBar', con, 15);
    setBar('bytesBar', b, 12000);
    updateStatus(m.security_status, m.detection_type);
    updateSimulation(m.simulation_mode || 'NORMAL');

    history.req.push(req);
    history.conn.push(con);
    history.kb.push(Number((b/1024).toFixed(2)));
    for (const a of Object.values(history)) while (a.length > MAX_POINTS) a.shift();
    drawChart();

    $('updated').textContent = 'Last dashboard refresh: ' + new Date().toLocaleTimeString();
    $('db').textContent = 'DATABASE LIVE';
    $('db').className = 'pill on';
  } catch (e) {
    console.error(e);
    $('updated').textContent = 'Waiting for Render service / API…';
    $('db').textContent = 'API UNAVAILABLE';
    $('db').className = 'pill off';
  }
}

async function refreshEvents() {
  try {
    const r = await fetch('/api/events.php?t=' + Date.now(), { cache: 'no-store' });
    const d = await r.json();
    if (!r.ok || !d.ok) throw new Error(d.message || 'Events API error');
    const rows = d.events || [];
    $('eventsBody').innerHTML = rows.length
      ? rows.slice(0,12).map(e => `<tr>
          <td>${e.created_at ? new Date(e.created_at).toLocaleString() : '--'}</td>
          <td>${safe(e.device_id)}</td>
          <td>${safe(e.attack_type)}</td>
          <td>${Number(e.packet_rate||0)}</td>
          <td>${Number(e.connection_rate||0)}</td>
          <td>${bytes(e.outbound_bytes)}</td>
          <td><span class="level ${statusClass(e.threat_level)}">${safe(e.threat_level)}</span></td>
        </tr>`).join('')
      : '<tr><td colspan="7" class="empty">No security events recorded.</td></tr>';
  } catch (e) {
    console.error(e);
    $('eventsBody').innerHTML = '<tr><td colspan="7" class="empty">Security events temporarily unavailable.</td></tr>';
  }
}

$('refreshEvents').addEventListener('click', refreshEvents);
window.addEventListener('resize', drawChart);
refresh();
refreshEvents();
setInterval(refresh, 3000);
setInterval(refreshEvents, 10000);
