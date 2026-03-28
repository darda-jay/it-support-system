<?php
session_start();

// Redirect to login if not logged in
if(!isset($_SESSION['user_id'])){
    header("Location: login.php"); exit;
}

$conn = mysqli_connect("localhost","root","","it_support");
if(!$conn){ die("Database connection failed"); }

$logged_in_name = $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'User';
$logged_in_role = $_SESSION['role'] ?? 'user';

$device_result = mysqli_query($conn,"SELECT device_name FROM devices");
$devices = [];
while($row = mysqli_fetch_assoc($device_result)) $devices[] = $row['device_name'];
$device_count = count($devices);

$user_result = mysqli_query($conn,"SELECT COUNT(*) as total FROM users");
$user_row    = mysqli_fetch_assoc($user_result);
$total_users = $user_row['total'];

$users_table = mysqli_query($conn,"SELECT * FROM users ORDER BY role");

// Role counts
$role_counts = ['admin'=>0,'support'=>0,'user'=>0];
$rc = mysqli_query($conn,"SELECT role, COUNT(*) as total FROM users GROUP BY role");
if($rc){ while($r = mysqli_fetch_assoc($rc)) { $k = strtolower(trim($r['role'])); $role_counts[$k] = (int)$r['total']; } }

// Handle role update form submission
if(isset($_POST['update_role'], $_POST['user_id'], $_POST['role'])){
    $uid  = intval($_POST['user_id']);
    $role = in_array($_POST['role'],['admin','support','user']) ? $_POST['role'] : 'user';
    mysqli_query($conn,"UPDATE users SET role='$role' WHERE id=$uid");
    header("Location: baby.php?page=users"); exit;
}

$alerts_result = mysqli_query($conn,"SELECT * FROM alerts ORDER BY created_at DESC");
$alerts = [];
if($alerts_result){ while($row = mysqli_fetch_assoc($alerts_result)) $alerts[] = $row; }

$unread_result = mysqli_query($conn,"SELECT COUNT(*) as total FROM alerts WHERE status='unread'");
$unread_row    = $unread_result ? mysqli_fetch_assoc($unread_result) : ['total'=>0];
$unread_count  = $unread_row['total'];

$page = isset($_GET['page']) ? $_GET['page'] : "dashboard";

if($page === 'alerts'){
    mysqli_query($conn,"UPDATE alerts SET status='read' WHERE status='unread'");
    $unread_count = 0;
}
if($page === 'alerts' && isset($_GET['dismiss']) && is_numeric($_GET['dismiss'])){
    mysqli_query($conn,"DELETE FROM alerts WHERE id=".intval($_GET['dismiss']));
    header("Location: baby.php?page=alerts"); exit;
}
if($page === 'alerts' && isset($_GET['clear_all'])){
    mysqli_query($conn,"DELETE FROM alerts");
    header("Location: baby.php?page=alerts"); exit;
}

if(empty($alerts)){
    $alerts = [
        ['id'=>1,'type'=>'offline',        'message'=>'Internet connection dropped at router.',          'status'=>'unread','created_at'=>date('Y-m-d H:i:s',time()-300)],
        ['id'=>2,'type'=>'slow_speed',     'message'=>'Download speed dropped below 1 Mbps threshold.', 'status'=>'unread','created_at'=>date('Y-m-d H:i:s',time()-1320)],
        ['id'=>3,'type'=>'unknown_device', 'message'=>'Unknown device (MAC: 4A:2F:BC:11:09:DE) joined.','status'=>'read',  'created_at'=>date('Y-m-d H:i:s',time()-3600)],
        ['id'=>4,'type'=>'slow_speed',     'message'=>'Upload speed below threshold for 10 minutes.',   'status'=>'read',  'created_at'=>date('Y-m-d H:i:s',time()-10800)],
        ['id'=>5,'type'=>'offline',        'message'=>'Connection restored after 4-minute outage.',     'status'=>'read',  'created_at'=>date('Y-m-d H:i:s',time()-18000)],
    ];
    if($page !== 'alerts') $unread_count = 2;
}

function timeAgo($datetime){
    $diff = abs(time() - strtotime($datetime));
    if($diff < 60)    return $diff.'s ago';
    if($diff < 3600)  return floor($diff/60).'m ago';
    if($diff < 86400) return floor($diff/3600).'h ago';
    return floor($diff/86400).'d ago';
}

function alertStyle($type){
    return match($type){
        'offline' => [
            'color'=>'#b91c1c','icon-bg'=>'#fee2e2','icon'=>'📡','label'=>'Connection Offline',
            'advice'=>[
                'Check that all cables to your router are firmly plugged in.',
                'Switch your router off, wait 30 seconds, then switch it back on.',
                'Check router lights — a red or no light means no signal from your provider.',
                'If it continues, call your internet provider and report the outage.',
            ],
        ],
        'slow_speed' => [
            'color'=>'#b45309','icon-bg'=>'#fef3c7','icon'=>'🐢','label'=>'Slow Speed',
            'advice'=>[
                'Disconnect devices that are not in use — too many devices slow everyone down.',
                'Move closer to the router or connect using a cable instead of Wi-Fi.',
                'Avoid large downloads or streaming videos during the evening.',
                'Restart your router — this often fixes temporary slowdowns.',
                'If speed stays low, call your internet provider about your plan.',
            ],
        ],
        'unknown_device' => [
            'color'=>'#6d28d9','icon-bg'=>'#ede9fe','icon'=>'❓','label'=>'Unknown Device',
            'advice'=>[
                'Go to the Devices page and find the device you do not recognise.',
                'Change your Wi-Fi password immediately from your router settings.',
                'Use a strong password — mix letters, numbers, and symbols.',
                'Do not share your Wi-Fi password with people outside your household.',
                'Ask someone you trust for help if you are unsure what to do.',
            ],
        ],
        default => [
            'color'=>'#1d4ed8','icon-bg'=>'#dbeafe','icon'=>'ℹ️','label'=>'Notice',
            'advice'=>['Keep an eye on this and contact your administrator if it continues.'],
        ],
    };
}

$type_filter     = isset($_GET['type']) ? $_GET['type'] : 'all';
$filtered_alerts = $type_filter === 'all' ? $alerts : array_filter($alerts, fn($a) => $a['type'] === $type_filter);
$count_offline   = count(array_filter($alerts, fn($a) => $a['type']==='offline'));
$count_slow      = count(array_filter($alerts, fn($a) => $a['type']==='slow_speed'));
$count_unknown   = count(array_filter($alerts, fn($a) => $a['type']==='unknown_device'));
$recent_alerts   = array_slice($alerts, 0, 4);

// Speed chart — last 12 hours
$speed_labels = [];
$speed_data   = [];
for($i = 11; $i >= 0; $i--){
    $speed_labels[] = date('H:i', time() - $i * 3600);
    $speed_data[]   = rand(1, 10); // swap with real DB data when available
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SupportOS — Internet Monitor</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
  --bg:      #eff6ff;
  --surface: #ffffff;
  --border:  #bfdbfe;
  --faint:   #dbeafe;
  --accent:  #1d4ed8;
  --nav:     #1e3a8a;
  --text:    #1e3a8a;
  --muted:   #2563eb;
  --success: #15803d;  --s-bg: #dcfce7;
  --warning: #b45309;  --w-bg: #fef9c3;
  --danger:  #b91c1c;  --d-bg: #fee2e2;
  --purple:  #6d28d9;  --p-bg: #ede9fe;
  --sidebar: 210px;
}

body {
  font-family: Georgia, 'Times New Roman', serif;
  background: var(--bg);
  color: var(--text);
  display: flex;
  min-height: 100vh;
  font-size: 16px;
  line-height: 1.7;
}

/* SIDEBAR */
.sidebar {
  width: var(--sidebar);
  background: var(--nav);
  min-height: 100vh;
  position: fixed;
  top: 0; left: 0;
  display: flex;
  flex-direction: column;
  z-index: 100;
}
.sidebar-brand {
  padding: 22px 18px 16px;
  border-bottom: 1px solid rgba(255,255,255,0.12);
  font-size: 19px;
  font-weight: bold;
  color: #ffffff;
}
.sidebar-brand small {
  display: block;
  font-size: 10px;
  color: #93c5fd;
  font-weight: normal;
  letter-spacing: 0.13em;
  text-transform: uppercase;
  margin-bottom: 5px;
}
.sidebar nav { flex: 1; padding: 10px 0; }
.sidebar a {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 13px 18px;
  color: #bfdbfe;
  text-decoration: none;
  font-size: 15px;
  border-left: 3px solid transparent;
}
.sidebar a:hover  { color: #fff; background: rgba(255,255,255,0.09); }
.sidebar a.active { color: #fff; border-left-color: #7dd3fc; background: rgba(255,255,255,0.14); }
.sidebar-footer   { padding: 14px 18px; border-top: 1px solid rgba(255,255,255,0.12); }
.logout-link      { display: block; color: #93c5fd; text-decoration: none; font-size: 14px; }
.logout-link:hover { color: #fca5a5; }

/* BADGES */
.badge {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 5px;
  font-size: 11px;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  font-weight: bold;
  font-family: Georgia, serif;
}
.b-ok   { background: var(--s-bg); color: var(--success); }
.b-warn { background: var(--w-bg); color: var(--warning); }
.b-err  { background: var(--d-bg); color: var(--danger);  }
.b-info { background: var(--faint); color: var(--accent); }

.bell-badge {
  background: var(--danger);
  color: white;
  font-size: 10px;
  font-weight: bold;
  padding: 2px 7px;
  border-radius: 10px;
}

/* TOPBAR */
.main    { margin-left: var(--sidebar); flex: 1; }
.topbar  {
  background: var(--accent);
  padding: 13px 26px;
  font-size: 13px;
  color: #bfdbfe;
  display: flex;
  justify-content: space-between;
  align-items: center;
  position: sticky;
  top: 0; z-index: 50;
}
.topbar strong   { color: #fff; font-size: 15px; }
.topbar-right    { display: flex; align-items: center; gap: 16px; }

/* BELL */
.bell-wrap { position: relative; }
.bell-btn  {
  background: rgba(255,255,255,0.15);
  border: 1px solid rgba(255,255,255,0.3);
  border-radius: 6px;
  padding: 6px 12px;
  cursor: pointer;
  color: #fff;
  font-size: 15px;
  display: flex;
  align-items: center;
  gap: 7px;
  font-family: Georgia, serif;
}
.bell-btn:hover { background: rgba(255,255,255,0.25); }
.bell-dropdown  {
  display: none;
  position: absolute;
  top: calc(100% + 10px); right: 0;
  width: 310px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 10px;
  box-shadow: 0 8px 28px rgba(30,58,138,0.18);
  z-index: 200;
  overflow: hidden;
}
.bell-dropdown.open { display: block; }
.bell-drop-head {
  padding: 12px 16px;
  border-bottom: 1px solid var(--border);
  font-size: 13px; font-weight: bold;
  color: var(--text);
  display: flex; justify-content: space-between; align-items: center;
  background: var(--faint);
}
.bell-drop-head a  { font-size: 12px; color: var(--accent); text-decoration: none; font-weight: normal; }
.drop-item         { display: flex; gap: 10px; padding: 11px 16px; border-bottom: 1px solid var(--faint); font-size: 13px; align-items: flex-start; }
.drop-item:last-child { border-bottom: none; }
.drop-icon         { width: 28px; height: 28px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
.drop-msg          { color: var(--text); line-height: 1.5; }
.drop-time         { font-size: 11px; color: var(--muted); margin-top: 2px; }
.bell-drop-footer  { padding: 10px 16px; border-top: 1px solid var(--border); text-align: center; background: var(--faint); }
.bell-drop-footer a { font-size: 13px; color: var(--accent); text-decoration: none; font-weight: bold; }

/* CONTENT */
.content  { padding: 28px; max-width: 900px; }
h1        { font-size: 25px; font-weight: bold; color: var(--nav); margin-bottom: 4px; }
.subtitle { font-size: 13px; color: var(--muted); margin-bottom: 24px; letter-spacing: 0.03em; }

/* STAT CARDS */
.stat-row {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
  margin-bottom: 24px;
}
.stat {
  background: var(--surface);
  border: 1px solid var(--border);
  border-top: 4px solid var(--top-color, var(--accent));
  border-radius: 8px;
  padding: 18px 20px;
}
.stat-label { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 8px; }
.stat-value { font-size: 34px; font-weight: bold; color: var(--nav); line-height: 1; }
.stat-sub   { font-size: 12px; color: var(--muted); margin-top: 5px; }

/* CHART */
.chart-wrap {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 20px;
  margin-bottom: 20px;
}
.chart-title {
  font-size: 14px; font-weight: bold;
  color: var(--nav);
  margin-bottom: 16px;
  padding-bottom: 10px;
  border-bottom: 1px solid var(--border);
}
canvas { max-height: 230px; }

/* SECTIONS */
.section {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 8px;
  margin-bottom: 20px;
  overflow: hidden;
}
.section-head {
  padding: 14px 20px;
  border-bottom: 1px solid var(--border);
  font-size: 14px; font-weight: bold;
  color: var(--nav);
  display: flex; justify-content: space-between; align-items: center;
  background: var(--faint);
}
.row-item {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding: 13px 20px;
  border-bottom: 1px solid var(--faint);
  font-size: 14px;
  gap: 12px;
}
.row-item:last-child { border-bottom: none; }
.row-item:hover      { background: #f0f7ff; }
.row-label { color: var(--nav); font-size: 14px; }
.row-meta  { font-size: 12px; color: var(--muted); margin-top: 2px; }

/* TABLE */
table { width: 100%; border-collapse: collapse; font-size: 14px; }
th    { text-align: left; padding: 12px 20px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.12em; color: var(--muted); border-bottom: 1px solid var(--border); font-weight: normal; background: var(--faint); }
td    { padding: 12px 20px; border-bottom: 1px solid var(--faint); color: var(--nav); }
tr:last-child td { border-bottom: none; }
tr:hover td      { background: #f0f7ff; }

/* SETTINGS */
.setting-row {
  display: flex; justify-content: space-between; align-items: center;
  padding: 13px 20px;
  border-bottom: 1px solid var(--faint);
  font-size: 14px; gap: 16px;
}
.setting-row:last-child { border-bottom: none; }
.setting-info small { display: block; font-size: 12px; color: var(--muted); }
.toggle {
  width: 40px; height: 22px;
  border-radius: 11px;
  background: #cbd5e1;
  position: relative; cursor: pointer; flex-shrink: 0; border: none;
}
.toggle.on { background: var(--accent); }
.toggle::after {
  content: ''; position: absolute;
  width: 16px; height: 16px; border-radius: 50%;
  background: white; top: 3px; left: 3px; transition: left .15s;
}
.toggle.on::after { left: 21px; }

/* FILTER BAR */
.filter-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
.filters    { display: flex; gap: 8px; flex-wrap: wrap; }
.filter-btn {
  padding: 6px 14px; border-radius: 6px;
  border: 1px solid var(--border);
  background: var(--surface); color: var(--muted);
  font-size: 13px; cursor: pointer;
  font-family: Georgia, serif; text-decoration: none; display: inline-block;
}
.filter-btn:hover    { border-color: var(--accent); color: var(--accent); background: var(--faint); }
.filter-btn.active   { background: var(--accent); border-color: var(--accent); color: #fff; }
.filter-btn.f-danger { border-color: var(--danger); color: var(--danger); }
.filter-btn.f-danger:hover { background: var(--d-bg); }

/* ALERT CARDS */
.alert-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-left: 4px solid var(--card-color, var(--border));
  border-radius: 8px;
  padding: 16px 18px;
  display: flex; align-items: flex-start; gap: 14px;
  margin-bottom: 12px;
}
.alert-card.read { opacity: 0.55; }
.alert-icon {
  width: 38px; height: 38px; border-radius: 8px;
  background: var(--icon-bg, var(--faint));
  display: flex; align-items: center; justify-content: center;
  font-size: 17px; flex-shrink: 0;
}
.alert-body    { flex: 1; }
.alert-type    { font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em; color: var(--card-color); margin-bottom: 3px; font-weight: bold; }
.alert-message { font-size: 15px; color: var(--nav); line-height: 1.6; margin-bottom: 4px; }
.alert-time    { font-size: 12px; color: var(--muted); }
.unread-dot    { width: 8px; height: 8px; border-radius: 50%; background: var(--accent); flex-shrink: 0; margin-top: 7px; }
.dismiss-btn   {
  background: none; border: 1px solid var(--border); border-radius: 6px;
  color: var(--muted); font-size: 13px; padding: 5px 12px;
  cursor: pointer; text-decoration: none; font-family: Georgia, serif;
  white-space: nowrap; display: inline-block; margin-top: 2px;
}
.dismiss-btn:hover { border-color: var(--danger); color: var(--danger); background: var(--d-bg); }

/* ADVICE */
.advice-toggle {
  background: var(--faint); border: 1px solid var(--border);
  border-radius: 6px; color: var(--accent);
  font-size: 14px; padding: 7px 14px; cursor: pointer;
  font-family: Georgia, serif; margin-top: 10px;
  display: inline-flex; align-items: center; gap: 6px; font-weight: bold;
}
.advice-toggle:hover { background: var(--border); }
.advice-panel {
  display: none; margin-top: 10px;
  background: var(--faint); border: 1px solid var(--border);
  border-radius: 8px; padding: 14px 16px;
}
.advice-panel.open { display: block; }
.advice-title      { font-size: 11px; text-transform: uppercase; letter-spacing: 0.12em; color: var(--accent); margin-bottom: 10px; font-weight: bold; }
.advice-list       { list-style: none; display: flex; flex-direction: column; gap: 8px; }
.advice-list li    { font-size: 14px; color: var(--nav); padding-left: 22px; position: relative; line-height: 1.6; }
.advice-list li::before { content: '→'; position: absolute; left: 0; color: var(--accent); font-size: 13px; top: 1px; }

.role-select {
  padding: 5px 10px;
  border: 1px solid var(--border);
  border-radius: 6px;
  background: var(--surface);
  color: var(--nav);
  font-family: Georgia, serif;
  font-size: 13px;
  cursor: pointer;
}
.role-select:focus { outline: none; border-color: var(--accent); }
.role-btn {
  padding: 5px 12px;
  background: var(--accent);
  color: #fff;
  border: none;
  border-radius: 6px;
  font-family: Georgia, serif;
  font-size: 13px;
  cursor: pointer;
  font-weight: bold;
}
.role-btn:hover { background: var(--nav); }
.net-cell {
  padding: 18px 20px;
}
.net-cell-label {
  font-size: 10px;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  color: var(--muted);
  margin-bottom: 10px;
}
.net-cell-value {
  font-size: 14px;
  color: var(--nav);
}
.empty { padding: 36px 20px; text-align: center; color: var(--muted); font-size: 14px; }
::-webkit-scrollbar { width: 5px; }
::-webkit-scrollbar-thumb { background: var(--border); border-radius: 3px; }
</style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="sidebar-brand">
    <small>IT Operations</small>
    SupportOS
  </div>
  <nav>
    <a href="baby.php?page=dashboard" class="<?= $page=='dashboard'?'active':'' ?>">Dashboard</a>
    <a href="baby.php?page=devices"   class="<?= $page=='devices'  ?'active':'' ?>">Devices</a>
    <a href="baby.php?page=users"     class="<?= $page=='users'    ?'active':'' ?>">Users</a>
    <a href="baby.php?page=reports"   class="<?= $page=='reports'  ?'active':'' ?>">
      Reports <span class="badge b-warn" style="font-size:10px">4</span>
    </a>
    <a href="baby.php?page=alerts" class="<?= $page=='alerts'?'active':'' ?>">
      Alerts
      <?php if($unread_count > 0): ?>
        <span class="bell-badge"><?= $unread_count ?></span>
      <?php endif; ?>
    </a>
    <a href="baby.php?page=knowledge" class="<?= $page=='knowledge'?'active':'' ?>">Knowledge Base</a>
    <a href="baby.php?page=settings"  class="<?= $page=='settings' ?'active':'' ?>">Settings</a>
  </nav>
  <div class="sidebar-footer">
    <a href="logout.php" class="logout-link">Sign out</a>
  </div>
</aside>

<!-- MAIN -->
<div class="main">

  <!-- TOPBAR -->
  <div class="topbar">
    <span>SupportOS &rsaquo; <strong><?= ucfirst($page) ?></strong></span>
    <div class="topbar-right">
      <span><?= date('D, d M Y · H:i') ?></span>
      <span style="font-size:12px;color:#bfdbfe">
        👤 <?= htmlspecialchars($logged_in_name) ?>
        <span style="background:rgba(255,255,255,0.2);padding:2px 8px;border-radius:4px;font-size:10px;margin-left:4px;text-transform:uppercase;letter-spacing:.06em">
          <?= $logged_in_role ?>
        </span>
      </span>
      <div class="bell-wrap">
        <button class="bell-btn" onclick="toggleBell()" id="bellBtn">
          🔔
          <?php if($unread_count > 0): ?>
            <span class="bell-badge"><?= $unread_count ?></span>
          <?php endif; ?>
        </button>
        <div class="bell-dropdown" id="bellDropdown">
          <div class="bell-drop-head">
            Recent Alerts
            <a href="baby.php?page=alerts">View all</a>
          </div>
          <?php if(empty($recent_alerts)): ?>
            <div class="drop-item" style="color:var(--muted)">No alerts at this time.</div>
          <?php else: foreach($recent_alerts as $a): $s = alertStyle($a['type']); ?>
          <div class="drop-item">
            <div class="drop-icon" style="background:<?= $s['icon-bg'] ?>"><?= $s['icon'] ?></div>
            <div>
              <div class="drop-msg"><?= htmlspecialchars($a['message']) ?></div>
              <div class="drop-time"><?= timeAgo($a['created_at']) ?></div>
            </div>
          </div>
          <?php endforeach; endif; ?>
          <div class="bell-drop-footer">
            <a href="baby.php?page=alerts">See all <?= count($alerts) ?> alerts &rarr;</a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="content">

<?php /* ═══════ DASHBOARD ═══════ */ if($page == 'dashboard'): ?>

  <h1>Dashboard</h1>
  <p class="subtitle">Overview of your internet connection and household network</p>

  <!-- STAT CARDS -->
  <div class="stat-row">
    <div class="stat" style="--top-color:#1d4ed8">
      <div class="stat-label">Users</div>
      <div class="stat-value"><?= $total_users ?></div>
    </div>
    <div class="stat" style="--top-color:#6d28d9">
      <div class="stat-label">Devices</div>
      <div class="stat-value"><?= $device_count ?></div>
    </div>
    <div class="stat" style="--top-color:#b45309">
      <div class="stat-label">Open Reports</div>
      <div class="stat-value">4</div>
    </div>
    <div class="stat" style="--top-color:#b91c1c">
      <div class="stat-label">Alerts</div>
      <div class="stat-value"><?= count($alerts) ?></div>
      <div class="stat-sub"><?= $unread_count ?> unread</div>
    </div>
  </div>

  <!-- NETWORK STATUS + DATA USAGE -->
  <?php
    $connected       = @fsockopen("8.8.8.8", 53, $errno, $errstr, 2);
    $internet_status = $connected ? 'Connected' : 'Disconnected';
    if($connected) fclose($connected);

    $ip_address = $_SERVER['SERVER_ADDR'] ?? gethostbyname(gethostname());

    $day_r      = mysqli_query($conn,"SELECT SUM(bytes_used) as total FROM usage_log WHERE DATE(recorded_at)=CURDATE()");
    $day_v      = $day_r ? mysqli_fetch_assoc($day_r) : null;
    $data_today = ($day_v && $day_v['total']) ? round($day_v['total']/1048576,1) : 120;

    $mon_r      = mysqli_query($conn,"SELECT SUM(bytes_used) as total FROM usage_log WHERE MONTH(recorded_at)=MONTH(CURDATE()) AND YEAR(recorded_at)=YEAR(CURDATE())");
    $mon_v      = $mon_r ? mysqli_fetch_assoc($mon_r) : null;
    $data_month = ($mon_v && $mon_v['total']) ? round($mon_v['total']/1048576,1) : 1024;
  ?>

  <div class="section" style="margin-bottom:20px">
    <div class="section-head">
      Network Status
      <span style="font-size:11px;color:var(--muted);font-weight:normal">
        <?= date('H:i:s') ?> &nbsp;·&nbsp;
        <a href="baby.php?page=dashboard" style="color:var(--accent);text-decoration:none;font-weight:bold">↻ Refresh</a>
      </span>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr">

      <!-- LEFT: status + IP + usage numbers -->
      <div style="padding:24px 20px;border-right:1px solid var(--border)">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px">
          <div style="width:18px;height:18px;border-radius:50%;flex-shrink:0;
            background:<?= $internet_status=='Connected'?'#16a34a':'#dc2626' ?>;
            box-shadow:0 0 8px 2px <?= $internet_status=='Connected'?'#16a34a':'#dc2626' ?>">
          </div>
          <span style="font-size:18px;font-weight:bold;color:<?= $internet_status=='Connected'?'#15803d':'#b91c1c' ?>">
            <?= $internet_status ?>
          </span>
        </div>
        <div style="font-size:12px;color:var(--muted);margin-bottom:4px">IP Address</div>
        <div style="font-size:16px;font-weight:bold;color:var(--nav);margin-bottom:22px">
          <?= htmlspecialchars($ip_address) ?>
        </div>
        <div style="display:flex;gap:32px">
          <div>
            <div style="font-size:10px;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);margin-bottom:4px">Today</div>
            <div style="font-size:24px;font-weight:bold;color:var(--nav)"><?= $data_today ?> <span style="font-size:13px;color:var(--muted)">MB</span></div>
          </div>
          <div>
            <div style="font-size:10px;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);margin-bottom:4px">This Month</div>
            <div style="font-size:24px;font-weight:bold;color:var(--nav)"><?= $data_month ?> <span style="font-size:13px;color:var(--muted)">MB</span></div>
          </div>
        </div>
      </div>

      <!-- RIGHT: weekly usage chart -->
      <div style="padding:20px">
        <div style="font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);margin-bottom:12px">Weekly Data Usage (MB)</div>
        <canvas id="usageChart" style="max-height:160px"></canvas>
      </div>

    </div>
  </div>

  <script>
  new Chart(document.getElementById('usageChart').getContext('2d'), {
    type: 'line',
    data: {
      labels: ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'],
      datasets: [{
        data: [50,80,65,120,90,130,<?= $data_today ?>],
        borderColor: '#16a34a',
        backgroundColor: 'rgba(16,185,129,0.1)',
        tension: 0.3, fill: true,
        pointRadius: 4,
        pointBackgroundColor: '#16a34a',
        pointBorderColor: '#fff',
        pointBorderWidth: 2,
        borderWidth: 2.5,
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { display: false },
        tooltip: { backgroundColor:'#1e3a8a', titleColor:'#bfdbfe', bodyColor:'#fff',
          callbacks: { label: ctx => '  '+ctx.parsed.y+' MB' } }
      },
      scales: {
        y: { beginAtZero:true, grid:{color:'#dbeafe'}, ticks:{color:'#2563eb',font:{family:'Georgia',size:11}} },
        x: { grid:{color:'#dbeafe'}, ticks:{color:'#2563eb',font:{family:'Georgia',size:11}} }
      }
    }
  });
  </script>

  <!-- UNREAD ALERTS -->
  <?php if($unread_count > 0): ?>
  <div class="section" style="border-left:4px solid #b91c1c;margin-bottom:20px">
    <div class="section-head" style="background:#fee2e2;color:#b91c1c">
      ⚠️ Unread Alerts
      <a href="baby.php?page=alerts" style="font-size:12px;color:var(--accent);text-decoration:none;font-weight:normal">View all &rarr;</a>
    </div>
    <?php foreach($alerts as $a):
      if($a['status'] !== 'unread') continue;
      $s = alertStyle($a['type']); ?>
    <div class="row-item">
      <div>
        <div class="row-label"><?= $s['icon'] ?> <?= htmlspecialchars($a['message']) ?></div>
        <div class="row-meta"><?= timeAgo($a['created_at']) ?></div>
      </div>
      <span class="badge b-err"><?= $s['label'] ?></span>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- SPEED LINE CHART -->
  <div class="chart-wrap">
    <div class="chart-title">📶 Internet Speed — Last 12 Hours (Mbps)</div>
    <canvas id="speedChart"></canvas>
  </div>

  <script>
  new Chart(document.getElementById('speedChart').getContext('2d'), {
    type: 'line',
    data: {
      labels: <?= json_encode($speed_labels) ?>,
      datasets: [{
        label: 'Speed (Mbps)',
        data: <?= json_encode($speed_data) ?>,
        borderColor: '#1d4ed8',
        backgroundColor: 'rgba(29,78,216,0.07)',
        borderWidth: 2.5,
        pointBackgroundColor: '#1d4ed8',
        pointBorderColor: '#ffffff',
        pointBorderWidth: 2,
        pointRadius: 5,
        pointHoverRadius: 7,
        tension: 0.4,
        fill: true,
      }]
    },
    options: {
      responsive: true,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#1e3a8a', titleColor: '#bfdbfe', bodyColor: '#ffffff',
          titleFont: { family: 'Georgia', size: 12 },
          bodyFont:  { family: 'Georgia', size: 13 },
          padding: 10,
          callbacks: { label: ctx => '  ' + ctx.parsed.y + ' Mbps' }
        }
      },
      scales: {
        x: { grid: { color: '#dbeafe' }, ticks: { color: '#2563eb', font: { family: 'Georgia', size: 11 } } },
        y: { grid: { color: '#dbeafe' }, ticks: { color: '#2563eb', font: { family: 'Georgia', size: 11 }, callback: v => v + ' Mbps' }, beginAtZero: true }
      }
    }
  });
  </script>

<?php /* ═══════ DEVICES ═══════ */ elseif($page == 'devices'): ?>

  <h1>Devices</h1>
  <p class="subtitle"><?= $device_count ?> devices currently registered on the network</p>

  <div class="section">
    <div class="section-head">
      Device Registry
      <span style="font-weight:normal;font-size:12px;color:var(--muted)"><?= $device_count ?> total</span>
    </div>
    <?php foreach($devices as $d): ?>
    <div class="row-item">
      <span class="row-label"><?= htmlspecialchars($d) ?></span>
      <span class="badge b-ok">Online</span>
    </div>
    <?php endforeach; ?>
  </div>

<?php /* ═══════ USERS ═══════ */ elseif($page == 'users'): ?>

  <h1>Users</h1>
  <p class="subtitle"><?= $total_users ?> registered family members</p>

  <!-- Role summary cards -->
  <div class="stat-row" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
    <div class="stat" style="--top-color:#b91c1c">
      <div class="stat-label">Admins</div>
      <div class="stat-value"><?= $role_counts['admin'] ?></div>
      <div class="stat-sub">Full access</div>
    </div>
    <div class="stat" style="--top-color:#b45309">
      <div class="stat-label">Support</div>
      <div class="stat-value"><?= $role_counts['support'] ?></div>
      <div class="stat-sub">Can manage alerts</div>
    </div>
    <div class="stat" style="--top-color:#1d4ed8">
      <div class="stat-label">Users</div>
      <div class="stat-value"><?= $role_counts['user'] ?></div>
      <div class="stat-sub">View only</div>
    </div>
  </div>

  <div class="section">
    <div class="section-head">User Directory</div>
    <table>
      <thead>
        <tr><th>#</th><th>Full Name</th><th>Username</th><th>Email</th><th>Role</th><th>Created</th><th>Change Role</th></tr>
      </thead>
      <tbody>
        <?php while($row = mysqli_fetch_assoc($users_table)):
          $role      = strtolower(trim($row['role'] ?? 'user'));
          $role_cls  = match($role){ 'admin'=>'b-err','support'=>'b-warn','user'=>'b-info',default=>'b-info' };
          $role_lbl  = match($role){ 'admin'=>'Admin','support'=>'Support','user'=>'User',default=>ucfirst($role) };
        ?>
        <tr>
          <td style="color:var(--muted)"><?= $row['id'] ?></td>
          <td><?= htmlspecialchars($row['fullname'] ?? '') ?></td>
          <td style="color:var(--muted)"><?= htmlspecialchars($row['username'] ?? '') ?></td>
          <td style="color:var(--muted)"><?= htmlspecialchars($row['email'] ?? '') ?></td>
          <td><span class="badge <?= $role_cls ?>"><?= $role_lbl ?></span></td>
          <td style="color:var(--muted);font-size:12px"><?= isset($row['created_at']) ? date('d M Y', strtotime($row['created_at'])) : '—' ?></td>
          <td>
            <form method="POST" action="baby.php?page=users" style="display:flex;gap:6px;align-items:center">
              <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
              <select name="role" class="role-select">
                <option value="admin"   <?= $role==='admin'  ?'selected':'' ?>>Admin</option>
                <option value="support" <?= $role==='support'?'selected':'' ?>>Support</option>
                <option value="user"    <?= $role==='user'   ?'selected':'' ?>>User</option>
              </select>
              <button type="submit" name="update_role" class="role-btn">Save</button>
            </form>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

<?php /* ═══════ REPORTS ═══════ */ elseif($page == 'reports'): ?>

  <h1>Reports</h1>
  <p class="subtitle">Open issues and network problems being tracked</p>

  <div class="section">
    <div class="section-head">
      Open Reports
      <span class="badge b-warn">4 open</span>
    </div>
    <?php
    $reports = [
      ['Internet connection unstable',      'Connectivity', 'HIGH'],
      ['Slow speeds during evening hours',   'Performance',  'HIGH'],
      ['Unknown device detected on network', 'Security',     'MEDIUM'],
      ['Router firmware update required',    'Maintenance',  'LOW'],
    ];
    foreach($reports as $r):
      $bc = match($r[2]){ 'HIGH'=>'b-err','MEDIUM'=>'b-warn',default=>'b-ok' }; ?>
    <div class="row-item">
      <div>
        <div class="row-label"><?= $r[0] ?></div>
        <div class="row-meta"><?= $r[1] ?></div>
      </div>
      <span class="badge <?= $bc ?>"><?= $r[2] ?></span>
    </div>
    <?php endforeach; ?>
  </div>

<?php /* ═══════ ALERTS ═══════ */ elseif($page == 'alerts'): ?>

  <h1>Alerts &amp; Notifications</h1>
  <p class="subtitle">Network warnings — tap "What should I do?" for help on each alert</p>

  <div class="stat-row" style="grid-template-columns:repeat(3,1fr)">
    <div class="stat" style="--top-color:#b91c1c">
      <div class="stat-label">Connection Drops</div>
      <div class="stat-value"><?= $count_offline ?></div>
      <div class="stat-sub">Offline events</div>
    </div>
    <div class="stat" style="--top-color:#b45309">
      <div class="stat-label">Slow Speed</div>
      <div class="stat-value"><?= $count_slow ?></div>
      <div class="stat-sub">Speed warnings</div>
    </div>
    <div class="stat" style="--top-color:#6d28d9">
      <div class="stat-label">Unknown Devices</div>
      <div class="stat-value"><?= $count_unknown ?></div>
      <div class="stat-sub">Security alerts</div>
    </div>
  </div>

  <div class="filter-bar">
    <div class="filters">
      <a href="baby.php?page=alerts&type=all"            class="filter-btn <?= $type_filter==='all'           ?'active':'' ?>">All (<?= count($alerts) ?>)</a>
      <a href="baby.php?page=alerts&type=offline"        class="filter-btn <?= $type_filter==='offline'       ?'active':'' ?>">📡 Offline (<?= $count_offline ?>)</a>
      <a href="baby.php?page=alerts&type=slow_speed"     class="filter-btn <?= $type_filter==='slow_speed'    ?'active':'' ?>">🐢 Slow Speed (<?= $count_slow ?>)</a>
      <a href="baby.php?page=alerts&type=unknown_device" class="filter-btn <?= $type_filter==='unknown_device'?'active':'' ?>">❓ Unknown (<?= $count_unknown ?>)</a>
    </div>
    <?php if(count($alerts) > 0): ?>
      <a href="baby.php?page=alerts&clear_all=1" class="filter-btn f-danger" onclick="return confirm('Clear all alerts?')">Clear All</a>
    <?php endif; ?>
  </div>

  <?php if(empty($filtered_alerts)): ?>
    <div class="empty">No alerts found.</div>
  <?php else:
    foreach($filtered_alerts as $a):
      $s    = alertStyle($a['type']);
      $read = $a['status'] === 'read'; ?>
  <div class="alert-card <?= $read?'read':'' ?>" style="--card-color:<?= $s['color'] ?>;--icon-bg:<?= $s['icon-bg'] ?>">
    <?php if(!$read): ?><div class="unread-dot"></div><?php endif; ?>
    <div class="alert-icon"><?= $s['icon'] ?></div>
    <div class="alert-body">
      <div class="alert-type"><?= $s['label'] ?></div>
      <div class="alert-message"><?= htmlspecialchars($a['message']) ?></div>
      <div class="alert-time"><?= timeAgo($a['created_at']) ?> &mdash; <?= date('d M Y, H:i', strtotime($a['created_at'])) ?></div>
      <button class="advice-toggle" onclick="toggleAdvice(this)">
        💡 What should I do? <span class="arr">▼</span>
      </button>
      <div class="advice-panel">
        <div class="advice-title">Suggested Steps</div>
        <ul class="advice-list">
          <?php foreach($s['advice'] as $tip): ?>
            <li><?= htmlspecialchars($tip) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <a href="baby.php?page=alerts&dismiss=<?= $a['id'] ?>&type=<?= $type_filter ?>"
       class="dismiss-btn"
       onclick="return confirm('Dismiss this alert?')">Dismiss</a>
  </div>
  <?php endforeach; endif; ?>

<?php /* ═══════ KNOWLEDGE BASE ═══════ */ elseif($page == 'knowledge'): ?>

  <h1>Knowledge Base</h1>
  <p class="subtitle">Simple guides to help your family understand and manage the internet</p>

  <div class="section">
    <div class="section-head">Helpful Articles</div>
    <?php
    $articles = [
      ['Why is my internet slow?',              'Connectivity', '2d ago'],
      ['How to restart your router properly',   'Hardware',     '4d ago'],
      ['What to do when connection drops',      'Connectivity', '1w ago'],
      ['How to secure your Wi-Fi network',      'Security',     '1w ago'],
      ['Understanding your data usage',         'Usage',        '2w ago'],
      ['How to check which devices are online', 'Devices',      '3w ago'],
    ];
    foreach($articles as $a): ?>
    <div class="row-item">
      <div>
        <div class="row-label"><?= $a[0] ?></div>
        <div class="row-meta"><?= $a[1] ?></div>
      </div>
      <span class="row-meta"><?= $a[2] ?></span>
    </div>
    <?php endforeach; ?>
  </div>

<?php /* ═══════ SETTINGS ═══════ */ elseif($page == 'settings'): ?>

  <h1>Settings</h1>
  <p class="subtitle">Adjust how the system works for your household</p>

  <div class="section">
    <div class="section-head">Notifications</div>
    <?php
    $toggles = [
      ['Email Alerts',      'Send alerts to admin email',        true ],
      ['SMS Notifications', 'Text message for critical alerts',  false],
      ['Browser Push',      'In-browser notification support',   true ],
      ['Daily Digest',      'Summary email every morning',       false],
    ];
    foreach($toggles as $t): ?>
    <div class="setting-row">
      <div class="setting-info"><?= $t[0] ?><small><?= $t[1] ?></small></div>
      <button class="toggle <?= $t[2]?'on':'' ?>" onclick="this.classList.toggle('on')"></button>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="section">
    <div class="section-head">System</div>
    <?php
    $sys = [
      ['Alert Thresholds', 'Minimum speed before slow alert fires', true ],
      ['Maintenance Mode', 'Temporarily pause monitoring',          false],
      ['Audit Logging',    'Record all system events',              true ],
      ['Two-Factor Auth',  'Require 2FA for admin login',           true ],
    ];
    foreach($sys as $s): ?>
    <div class="setting-row">
      <div class="setting-info"><?= $s[0] ?><small><?= $s[1] ?></small></div>
      <button class="toggle <?= $s[2]?'on':'' ?>" onclick="this.classList.toggle('on')"></button>
    </div>
    <?php endforeach; ?>
  </div>

<?php endif; ?>

  </div><!-- /content -->
</div><!-- /main -->

<script>
function toggleBell(){
  document.getElementById('bellDropdown').classList.toggle('open');
}
document.addEventListener('click', function(e){
  var btn = document.getElementById('bellBtn');
  var dd  = document.getElementById('bellDropdown');
  if(btn && !btn.contains(e.target) && !dd.contains(e.target)){
    dd.classList.remove('open');
  }
});
function toggleAdvice(btn){
  var panel = btn.nextElementSibling;
  var arr   = btn.querySelector('.arr');
  var open  = panel.classList.toggle('open');
  arr.textContent = open ? '▲' : '▼';
}
</script>
</body>
</html>