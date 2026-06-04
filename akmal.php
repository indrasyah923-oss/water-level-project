<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Water Level Monitor</title>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Segoe UI', sans-serif; background: #0f1117; color: #e2e8f0; min-height: 100vh; }
    .header { background: #1a1d27; border-bottom: 1px solid #2d3748; padding: 16px 24px; display: flex; align-items: center; gap: 12px; }
    .header h1 { font-size: 18px; font-weight: 600; }
    .header .dot { width: 10px; height: 10px; border-radius: 50%; background: #48bb78; animation: pulse 2s infinite; }
    @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.4} }
    .container { max-width: 800px; margin: 0 auto; padding: 24px 16px; }
    .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px; margin-bottom: 24px; }
    .card { background: #1a1d27; border: 1px solid #2d3748; border-radius: 12px; padding: 16px; }
    .card-label { font-size: 12px; color: #718096; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.05em; }
    .card-value { font-size: 28px; font-weight: 700; }
    .card-unit { font-size: 14px; color: #718096; margin-left: 4px; }
    .gauge-wrap { background: #1a1d27; border: 1px solid #2d3748; border-radius: 12px; padding: 24px; margin-bottom: 24px; text-align: center; }
    .gauge-label { font-size: 13px; color: #718096; margin-bottom: 16px; }
    .gauge-bar { background: #2d3748; border-radius: 8px; height: 24px; overflow: hidden; margin-bottom: 8px; }
    .gauge-fill { height: 100%; border-radius: 8px; transition: width 1s ease, background 0.5s; }
    .gauge-ticks { display: flex; justify-content: space-between; font-size: 11px; color: #718096; }
    .status-badge { display: inline-block; padding: 6px 16px; border-radius: 99px; font-size: 14px; font-weight: 600; margin-top: 12px; }
    .status-PENUH { background: #fc8181; color: #1a1d27; }
    .status-HAMPIR { background: #f6ad55; color: #1a1d27; }
    .status-NORMAL { background: #48bb78; color: #1a1d27; }
    .status-RENDAH { background: #63b3ed; color: #1a1d27; }
    .status-KOSONG { background: #718096; color: #fff; }
    .history { background: #1a1d27; border: 1px solid #2d3748; border-radius: 12px; padding: 20px; }
    .history h2 { font-size: 14px; color: #a0aec0; margin-bottom: 12px; }
    .log-item { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #2d3748; font-size: 13px; }
    .log-item:last-child { border-bottom: none; }
    .log-time { color: #718096; font-size: 11px; }
    .alert-banner { background: #fc8181; color: #1a1d27; padding: 12px 20px; border-radius: 10px; font-weight: 600; text-align: center; margin-bottom: 20px; display: none; font-size: 15px; animation: shake 0.5s; }
    @keyframes shake { 0%,100%{transform:translateX(0)} 25%{transform:translateX(-6px)} 75%{transform:translateX(6px)} }
  </style>
</head>
<body>

<div class="header">
  <div class="dot" id="conn-dot"></div>
  <h1>💧 Water Level Monitor</h1>
</div>

<div class="container">
  <div class="alert-banner" id="alert-banner">
    ⚠️ TANGKI AIR PENUH! Segera matikan pompa!
  </div>

  <div class="grid">
    <div class="card">
      <div class="card-label">Level Air</div>
      <div class="card-value" id="val-persen" style="color:#48bb78">—<span class="card-unit">%</span></div>
    </div>
    <div class="card">
      <div class="card-label">Jarak Sensor</div>
      <div class="card-value" id="val-jarak" style="color:#63b3ed">—<span class="card-unit">cm</span></div>
    </div>
    <div class="card">
      <div class="card-label">Kontak Air</div>
      <div class="card-value" id="val-kontak" style="font-size:20px">—</div>
    </div>
    <div class="card">
      <div class="card-label">Update Terakhir</div>
      <div class="card-value" id="val-waktu" style="font-size:14px;color:#a0aec0;margin-top:8px">—</div>
    </div>
  </div>

  <div class="gauge-wrap">
    <div class="gauge-label">Ketinggian Air</div>
    <div class="gauge-bar"><div class="gauge-fill" id="gauge-fill" style="width:0%;background:#48bb78"></div></div>
    <div class="gauge-ticks"><span>0%</span><span>25%</span><span>50%</span><span>75%</span><span>100%</span></div>
    <span class="status-badge status-NORMAL" id="status-badge">Memuat...</span>
  </div>

  <div class="history">
    <h2>Riwayat Log</h2>
    <div id="log-list"><p style="color:#718096;font-size:13px">Menunggu data...</p></div>
  </div>
</div>
<!-- Firebase SDK -->
<script src="https://www.gstatic.com/firebasejs/9.22.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.22.0/firebase-database-compat.js"></script>

<script>
  // ======= GANTI DENGAN CONFIG FIREBASE ANDA =======
  const firebaseConfig = {
  apiKey: "AIzaSyCCkdIVtS_nz_nu8YYv2pW9ovErVMWtPWk",
  authDomain: "air2-41cba.firebaseapp.com",
  databaseURL: "https://air2-41cba-default-rtdb.asia-southeast1.firebasedatabase.app",
  projectId: "air2-41cba",
  storageBucket: "air2-41cba.firebasestorage.app",
  messagingSenderId: "317393851486",
  appId: "1:317393851486:web:208dc3c8b4ce0460f210cf",
  measurementId: "G-HENNCJ9318"
};
  // =================================================

  firebase.initializeApp(firebaseConfig);
  const db = firebase.database();
  const ref = db.ref('water_monitor');
  const logs = [];

  function getStatusClass(s) {
    if (s.includes('PENUH')) return 'PENUH';
    if (s.includes('HAMPIR')) return 'HAMPIR';
    if (s.includes('NORMAL')) return 'NORMAL';
    if (s.includes('RENDAH')) return 'RENDAH';
    return 'KOSONG';
  }

  function getGaugeColor(p) {
    if (p >= 90) return '#fc8181';
    if (p >= 70) return '#f6ad55';
    if (p >= 30) return '#48bb78';
    return '#63b3ed';
  }

  ref.on('value', snap => {
    const d = snap.val();
    if (!d) return;

    const persen = d.level_persen || 0;
    const jarak  = d.jarak_cm || 0;
    const status = d.status || 'KOSONG';
    const kontak = d.air_kontak;

    // Update cards
    document.getElementById('val-persen').innerHTML = persen + '<span class="card-unit">%</span>';
    document.getElementById('val-jarak').innerHTML  = jarak  + '<span class="card-unit">cm</span>';
    document.getElementById('val-kontak').textContent = kontak ? '🔵 Terdeteksi' : '⚪ Kering';

    const now = new Date();
    document.getElementById('val-waktu').textContent =
      now.toLocaleTimeString('id-ID');

    // Gauge
    const fill = document.getElementById('gauge-fill');
    fill.style.width  = persen + '%';
    fill.style.background = getGaugeColor(persen);

    // Badge
    const badge = document.getElementById('status-badge');
    const sc = getStatusClass(status);
    badge.className = 'status-badge status-' + sc;
    badge.textContent = status;

    // Alert
    const alert = document.getElementById('alert-banner');
    alert.style.display = status.includes('PENUH') ? 'block' : 'none';

    // Connection dot
    document.getElementById('conn-dot').style.background = '#48bb78';

    // Log
    logs.unshift({ persen, jarak, status, time: now.toLocaleTimeString('id-ID') });
    if (logs.length > 10) logs.pop();
    const logEl = document.getElementById('log-list');
    logEl.innerHTML = logs.map(l =>
      `<div class="log-item">
        <span>Level: <b>${l.persen}%</b> | Jarak: ${l.jarak}cm</span>
        <span><span class="status-badge status-${getStatusClass(l.status)}" style="padding:2px 10px;font-size:11px">${l.status}</span>
        <span class="log-time" style="margin-left:8px">${l.time}</span></span>
      </div>`
    ).join('');
  });

  ref.on('value', () => {}, err => {
    document.getElementById('conn-dot').style.background = '#fc8181';
  });
</script>

</body>
</html>