<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
set_time_limit(30);
ini_set('max_execution_time', 30);
date_default_timezone_set('Africa/Nairobi');
session_start();

// ── 1. Auth check ──
if(!isset($_SESSION['user_id'])){
    header("Location: login.php"); exit;
}

// ── 2. DB connection ──
$conn = mysqli_connect("localhost","root","","it_support");
if(!$conn){ die("Database connection failed"); }

// ── Device registration check ──
// Create table if not exists
mysqli_query($conn,"CREATE TABLE IF NOT EXISTS known_devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    device_fingerprint VARCHAR(64) NOT NULL UNIQUE,
    mac VARCHAR(17),
    friendly_name VARCHAR(100) NOT NULL,
    registered_by INT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// Generate device fingerprint from IP + User Agent
$device_fp = md5(
    ($_SERVER['HTTP_USER_AGENT'] ?? '') .
    ($_SERVER['REMOTE_ADDR'] ?? '') .
    ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')
);

// Check if this device is already registered
$fp_check = mysqli_query($conn,"SELECT * FROM known_devices WHERE device_fingerprint='$device_fp' LIMIT 1");
$device_registered = ($fp_check && mysqli_num_rows($fp_check) > 0);

// Handle device name submission
if(isset($_POST['register_device_name'])){
    $dname = mysqli_real_escape_string($conn, trim($_POST['device_name']));
    $uid   = $_SESSION['user_id'];
    $ip    = mysqli_real_escape_string($conn, $_SERVER['REMOTE_ADDR'] ?? '');
    $ua    = mysqli_real_escape_string($conn, $_SERVER['HTTP_USER_AGENT'] ?? '');
    if(!empty($dname)){
        mysqli_query($conn,"INSERT INTO known_devices
            (device_fingerprint, friendly_name, registered_by, ip_address, user_agent)
            VALUES ('$device_fp','$dname',$uid,'$ip','$ua')
            ON DUPLICATE KEY UPDATE friendly_name='$dname'");
        $_SESSION['device_name'] = $dname;
        header("Location: dashboard.php"); exit;
    }
}

// Show registration screen if device not registered yet


// Handle skip


// ── Device registration check ──
mysqli_query($conn,"CREATE TABLE IF NOT EXISTS known_devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    device_fingerprint VARCHAR(64) NOT NULL UNIQUE,
    friendly_name VARCHAR(100) NOT NULL,
    registered_by INT,
    ip_address VARCHAR(45),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$device_fp = md5(
    ($_SERVER['HTTP_USER_AGENT'] ?? '').
    ($_SERVER['REMOTE_ADDR'] ?? '').
    ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')
);

$fp_check = mysqli_query($conn,"SELECT * FROM known_devices WHERE device_fingerprint='$device_fp' LIMIT 1");
$device_registered = ($fp_check && mysqli_num_rows($fp_check) > 0);

if(isset($_POST['register_device_name'])){
    $dname = mysqli_real_escape_string($conn, trim($_POST['device_name']));
    $uid   = $_SESSION['user_id'];
    $ip    = mysqli_real_escape_string($conn, $_SERVER['REMOTE_ADDR'] ?? '');
    if(!empty($dname)){
        mysqli_query($conn,"INSERT INTO known_devices (device_fingerprint, friendly_name, registered_by, ip_address)
            VALUES ('$device_fp','$dname',$uid,'$ip')
            ON DUPLICATE KEY UPDATE friendly_name='$dname'");
        header("Location: dashboard.php"); exit;
    }
}



// ── 3. Current user ──
$logged_in_name = $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'User';
$logged_in_role = strtolower(trim($_SESSION['role'] ?? 'user'));
$is_admin   = ($logged_in_role === 'admin');
$is_support = ($logged_in_role === 'support');
// DEBUG — remove after checking
// echo "<div style='background:red;color:white;padding:10px'>Role: ".$logged_in_role." | is_admin: ".($is_admin?'YES':'NO')."</div>";

// ── 4. Page routing ──
$page = isset($_GET['page']) ? trim($_GET['page']) : 'dashboard';
$all_pages = ['dashboard','devices','users','reports','alerts','knowledge','settings'];
if(!in_array($page, $all_pages)) $page = 'dashboard';

// ── 5. Translations ──
$cur_lang = $_SESSION['lang'] ?? 'en';
require_once 'translations.php';

// ── 6. Core data ──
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
if($rc){ while($r = mysqli_fetch_assoc($rc)){ $k = strtolower(trim($r['role'])); $role_counts[$k] = (int)$r['total']; } }

// Handle role update
if(isset($_POST['update_role'], $_POST['user_id'], $_POST['role'])){
    $uid  = intval($_POST['user_id']);
    $role = in_array($_POST['role'],['admin','support','user']) ? $_POST['role'] : 'user';
    mysqli_query($conn,"UPDATE users SET role='$role' WHERE id=$uid");
    header("Location: dashboard.php?page=users"); exit;
}

// ── 7. Alerts ──
$alerts_result = mysqli_query($conn,"SELECT * FROM alerts ORDER BY created_at DESC");
$alerts = [];
if($alerts_result){ while($row = mysqli_fetch_assoc($alerts_result)) $alerts[] = $row; }

$unread_result = mysqli_query($conn,"SELECT COUNT(*) as total FROM alerts WHERE status='unread'");
$unread_row    = $unread_result ? mysqli_fetch_assoc($unread_result) : ['total'=>0];
$unread_count  = (int)$unread_row['total'];
$has_real_alerts = !empty($alerts); // track if DB has real alerts

// Mark alerts read on alerts page
if($page === 'alerts'){
    mysqli_query($conn,"UPDATE alerts SET status='read' WHERE status='unread'");
    $unread_count = 0;
}
if($page === 'alerts' && isset($_GET['dismiss']) && is_numeric($_GET['dismiss'])){
    mysqli_query($conn,"DELETE FROM alerts WHERE id=".intval($_GET['dismiss']));
    header("Location: dashboard.php?page=alerts"); exit;
}
if($page === 'alerts' && isset($_GET['clear_all'])){
    mysqli_query($conn,"DELETE FROM alerts");
    header("Location: dashboard.php?page=alerts"); exit;
}

// SMS alerts are handled by monitor.php (cron job) — not on page load
// This avoids API timeout delays when navigating the dashboard

// Auto mark all as read when alerts page is opened
if($page === 'alerts' && !empty($alerts)){
    mysqli_query($conn,"UPDATE alerts SET status='read' WHERE status='unread'");
    foreach($alerts as &$a) $a['status'] = 'read';
    unset($a);
    $unread_count = 0;
}

// No fallback — if DB is empty show empty state

$recent_alerts = array_slice($alerts, 0, 4);

// ── 8. Helpers ──
function sendSMS($phone, $message){
    $at_username = 'sandbox';
    $at_apikey   = 'YOUR_API_KEY';
    $url  = 'https://api.sandbox.africastalking.com/version1/messaging';
    $data = http_build_query([
        'username' => $at_username,
        'to'       => $phone,
        'message'  => $message,
        'from'     => 'SupportOS',
    ]);
    $ctx = stream_context_create(['http'=>[
        'method'  => 'POST',
        'header'  => "Content-Type: application/x-www-form-urlencoded
ApiKey: $at_apikey
Accept: application/json
",
        'content' => $data,
        'timeout' => 5,
    ]]);
    return @file_get_contents($url, false, $ctx);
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
        'offline' => ['color'=>'#b91c1c','icon-bg'=>'#fee2e2','icon'=>'📡','label'=>'Connection Offline',
            'advice'=>['Check that all cables to your router are firmly plugged in.',
                       'Switch your router off, wait 30 seconds, then switch it back on.',
                       'Check router lights — a red or no light means no signal from your provider.',
                       'If it continues, call your internet provider and report the outage.']],
        'slow_speed' => ['color'=>'#b45309','icon-bg'=>'#fef3c7','icon'=>'🐢','label'=>'Slow Speed',
            'advice'=>['Disconnect devices that are not in use — too many devices slow everyone down.',
                       'Move closer to the router or connect using a cable instead of Wi-Fi.',
                       'Avoid large downloads or streaming videos during the evening.',
                       'Restart your router — this often fixes temporary slowdowns.',
                       'If speed stays low, call your internet provider about your plan.']],
        'unknown_device' => ['color'=>'#6d28d9','icon-bg'=>'#ede9fe','icon'=>'❓','label'=>'Unknown Device',
            'advice'=>['Go to the Devices page and find the device you do not recognise.',
                       'Change your Wi-Fi password immediately from your router settings.',
                       'Use a strong password — mix letters, numbers, and symbols.',
                       'Do not share your Wi-Fi password with people outside your household.',
                       'Ask someone you trust for help if you are unsure what to do.']],
        default => ['color'=>'#1d4ed8','icon-bg'=>'#dbeafe','icon'=>'ℹ️','label'=>'Notice',
            'advice'=>['Keep an eye on this and contact your administrator if it continues.']],
    };
}

function calcUptime($conn, $where){
    $total  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as t FROM uptime_log WHERE $where"));
    $online = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as t FROM uptime_log WHERE status='online' AND $where"));
    if(!$total || $total['t']==0) return null;
    return round(($online['t']/$total['t'])*100,1);
}

function formatBytes($bytes){
    if($bytes >= 1073741824) return round($bytes/1073741824,2).' GB';
    if($bytes >= 1048576)    return round($bytes/1048576,1).' MB';
    if($bytes >= 1024)       return round($bytes/1024,1).' KB';
    return $bytes > 0 ? $bytes.' B' : '0 MB';
}

// ── 9. Speed chart data ──
$speed_labels = [];
$speed_data   = [];
for($i = 11; $i >= 0; $i--){
    $speed_labels[] = date('H:i', time() - $i * 3600);
    $speed_data[]   = rand(1,10);
}

// ── 10. Settings handlers ──
$settings_msg = '';
$settings_err = '';

if(isset($_POST['change_password'])){
    $current = $_POST['current_password'] ?? '';
    $new_p   = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $uid     = $_SESSION['user_id'];
    $urow    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM users WHERE id=$uid"));
    if(!password_verify($current, $urow['password']))      { $settings_err = 'Current password is incorrect.'; }
    elseif($new_p !== $confirm)                            { $settings_err = 'New passwords do not match.'; }
    elseif(strlen($new_p) < 6)                            { $settings_err = 'Password must be at least 6 characters.'; }
    else {
        $hashed = password_hash($new_p, PASSWORD_DEFAULT);
        mysqli_query($conn,"UPDATE users SET password='$hashed' WHERE id=$uid");
        $settings_msg = 'Password changed successfully.';
    }
}

if(isset($_POST['update_profile'])){
    $uid      = $_SESSION['user_id'];
    $fullname = mysqli_real_escape_string($conn, trim($_POST['fullname'] ?? ''));
    $email    = mysqli_real_escape_string($conn, trim($_POST['email']   ?? ''));
    $username = mysqli_real_escape_string($conn, trim($_POST['username'] ?? ''));
    // Check username not taken by someone else
    $ucheck = mysqli_fetch_assoc(mysqli_query($conn,"SELECT id FROM users WHERE username='$username' AND id!=$uid"));
    if($ucheck){
        $settings_err = 'That username is already taken. Please choose another.';
    } else {
        mysqli_query($conn,"UPDATE users SET fullname='$fullname', email='$email', username='$username' WHERE id=$uid");
        $_SESSION['fullname'] = $fullname;
        $_SESSION['username'] = $username;
        $logged_in_name = $fullname;
        $settings_msg = 'Profile updated successfully.';
    }
}

if(isset($_POST['update_network'])){
    $_SESSION['router_ip'] = trim($_POST['router_ip'] ?? '');
    $_SESSION['isp_name']  = trim($_POST['isp_name']  ?? '');
    $_SESSION['data_cap']  = intval($_POST['data_cap'] ?? 0);
    $settings_msg = 'Network configuration saved.';
}

if(isset($_POST['update_language'])){
    $langs = ['en'=>'English','sw'=>'Swahili','fr'=>'French','es'=>'Spanish'];
    $new_lang = in_array($_POST['language'], array_keys($langs)) ? $_POST['language'] : 'en';
    $_SESSION['lang'] = $new_lang;
    $cur_lang = $new_lang;
    $settings_msg = 'Language updated to '.$langs[$cur_lang].'.';
}

$router_ip = $_SESSION['router_ip'] ?? '192.168.1.1';
$isp_name  = $_SESSION['isp_name']  ?? 'Not set';
$data_cap  = $_SESSION['data_cap']  ?? 10240;

// ── Live network data — only scan on dashboard/devices, use cache elsewhere ──
$live_device_count = $_SESSION['live_device_count'] ?? 1;
if(in_array($page, ['dashboard','devices'])){
    if(!isset($_SESSION['arp_cache']) || (time()-($_SESSION['arp_time']??0)) > 60){
        $arp_quick = function_exists('shell_exec') ? @shell_exec('arp -a 2>/dev/null') : '';
        if($arp_quick){
            preg_match_all('/\([0-9.]+\)\s+at\s+[0-9a-fA-F:]{17}/i', $arp_quick, $arp_matches);
            $live_device_count = count($arp_matches[0]) + 1;
            $_SESSION['live_device_count'] = $live_device_count;
            $_SESSION['arp_cache'] = $arp_quick;
            $_SESSION['arp_time']  = time();
        }
    }
}

// Network status
// Network check — only on dashboard, cached 30 seconds
if($page === 'dashboard' && (!isset($_SESSION['net_status']) || (time()-($_SESSION['net_time']??0)) > 30)){
    $sock = @fsockopen("8.8.8.8", 53, $e, $s, 1);
    $_SESSION['net_status'] = $sock ? 'Connected' : 'Disconnected';
    $_SESSION['net_time']   = time();
    if($sock) fclose($sock);
}
$internet_status = $_SESSION['net_status'] ?? 'Connected';
$ip_address = $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';

// Usage data
$data_today = 120; $data_month = 1024;
$table_check = mysqli_query($conn,"SHOW TABLES LIKE 'usage_log'");
if($table_check && mysqli_num_rows($table_check) > 0){
    $dr = mysqli_query($conn,"SELECT SUM(bytes_used) as total FROM usage_log WHERE DATE(recorded_at)=CURDATE()");
    if($dr){ $dv=mysqli_fetch_assoc($dr); if($dv&&$dv['total']) $data_today=round($dv['total']/1048576,1); }
    $mr = mysqli_query($conn,"SELECT SUM(bytes_used) as total FROM usage_log WHERE MONTH(recorded_at)=MONTH(CURDATE()) AND YEAR(recorded_at)=YEAR(CURDATE())");
    if($mr){ $mv=mysqli_fetch_assoc($mr); if($mv&&$mv['total']) $data_month=round($mv['total']/1048576,1); }
}

// Uptime
$ut = null; $uw = null; $um = null;
$uptime_check = mysqli_query($conn,"SHOW TABLES LIKE 'uptime_log'");
if($uptime_check && mysqli_num_rows($uptime_check) > 0){
    $ut = calcUptime($conn,"DATE(recorded_at)=CURDATE()");
    $uw = calcUptime($conn,"recorded_at >= DATE_SUB(NOW(),INTERVAL 7 DAY)");
    $um = calcUptime($conn,"MONTH(recorded_at)=MONTH(CURDATE()) AND YEAR(recorded_at)=YEAR(CURDATE())");
}

$dot  = $internet_status=='Connected' ? '#4ade80' : '#f87171';
$glow = $internet_status=='Connected' ? 'rgba(74,222,128,0.6)' : 'rgba(248,113,113,0.6)';
$td   = $data_today >= 1024 ? round($data_today/1024,2).' GB' : $data_today.' MB';
$tm   = $data_month >= 1024 ? round($data_month/1024,2).' GB' : $data_month.' MB';

// Reports count — all for admin/support, own only for users
$all_reports = [
    ['id'=>1,'user_id'=>1],
    ['id'=>2,'user_id'=>2],
    ['id'=>3,'user_id'=>1],
    ['id'=>4,'user_id'=>3],
];
$uid = $_SESSION['user_id'];
$reports_count = ($is_admin || $is_support)
    ? count($all_reports)
    : count(array_filter($all_reports, fn($r) => $r['user_id'] == $uid));

// ── Phone number setup ──
@mysqli_query($conn,"ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(20) DEFAULT NULL");
$user_row = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM users WHERE id=".$_SESSION['user_id']));
$user_phone = $user_row['phone'] ?? '';

if(isset($_POST['save_phone'])){
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone'] ?? ''));
    mysqli_query($conn,"UPDATE users SET phone='$phone' WHERE id=".$_SESSION['user_id']);
    $_SESSION['phone'] = $phone;
    $user_phone = $phone;
    $settings_msg = 'Phone number saved!';

    // Send test SMS
    if(!empty($phone)){
        $sms_result = sendSMS($phone, "SupportOS: Your phone number has been registered for alerts. You will receive SMS notifications when network issues are detected.");
        if($sms_result) $settings_msg = 'Phone saved! A test SMS has been sent to '.$phone;
        else            $settings_msg = 'Phone saved! (SMS not sent — check your AT API key)';
    }
}

// ── Notification preferences ──
$notif_prefs = [
    'email_alerts'  => 1,
    'sms_notif'     => 1,
    'browser_push'  => 1,
    'daily_digest'  => 1,
];
if(isset($_POST['save_notifications'])){
    $notif_prefs['email_alerts']  = isset($_POST['email_alerts'])  ? 1 : 0;
    $notif_prefs['sms_notif']     = isset($_POST['sms_notif'])     ? 1 : 0;
    $notif_prefs['browser_push']  = isset($_POST['browser_push'])  ? 1 : 0;
    $notif_prefs['daily_digest']  = isset($_POST['daily_digest'])  ? 1 : 0;
    $_SESSION['notif_email']   = $notif_prefs['email_alerts'];
    $_SESSION['notif_sms']     = $notif_prefs['sms_notif'];
    $_SESSION['notif_browser'] = $notif_prefs['browser_push'];
    $_SESSION['notif_digest']  = $notif_prefs['daily_digest'];
    $settings_msg = 'Notification preferences saved.';
    header("Location: dashboard.php?page=settings&saved=notifications"); exit;
}

// ── Known devices (user-registered) ──
$known_devices = [];
$kd_check = mysqli_query($conn,"SHOW TABLES LIKE 'known_devices'");
if($kd_check && mysqli_num_rows($kd_check) > 0){
    $kd = mysqli_query($conn,"SELECT * FROM known_devices");
    if($kd) while($row = mysqli_fetch_assoc($kd)) $known_devices[$row['mac']] = $row['friendly_name'];
}

// Handle claim device
if(isset($_POST['claim_device']) && isset($_POST['claim_mac']) && isset($_POST['friendly_name'])){
    $mac  = mysqli_real_escape_string($conn, strtoupper(trim($_POST['claim_mac'])));
    $name = mysqli_real_escape_string($conn, trim($_POST['friendly_name']));
    $uid  = $_SESSION['user_id'];
    // Create table if not exists
    mysqli_query($conn,"CREATE TABLE IF NOT EXISTS known_devices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        mac VARCHAR(17) NOT NULL UNIQUE,
        friendly_name VARCHAR(100) NOT NULL,
        registered_by INT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    mysqli_query($conn,"INSERT INTO known_devices (mac, friendly_name, registered_by)
        VALUES ('$mac','$name',$uid)
        ON DUPLICATE KEY UPDATE friendly_name='$name'");
    header("Location: dashboard.php?page=devices"); exit;
}

// Handle remove known device
if(isset($_GET['remove_device']) && $is_admin){
    $mac = mysqli_real_escape_string($conn, strtoupper(trim($_GET['remove_device'])));
    mysqli_query($conn,"DELETE FROM known_devices WHERE mac='$mac'");
    header("Location: dashboard.php?page=devices"); exit;
}

// ── Auto-heal log ──
$heal_logs = [];
$heal_check = mysqli_query($conn,"SHOW TABLES LIKE 'heal_log'");
if($heal_check && mysqli_num_rows($heal_check) > 0){
    $hl = mysqli_query($conn,"SELECT * FROM heal_log ORDER BY recorded_at DESC LIMIT 6");
    if($hl) while($row = mysqli_fetch_assoc($hl)) $heal_logs[] = $row;
}

// Filters for alerts page
$type_filter     = isset($_GET['type']) ? $_GET['type'] : 'all';
$filtered_alerts = $type_filter === 'all' ? $alerts : array_filter($alerts, fn($a) => $a['type'] === $type_filter);
$count_offline   = count(array_filter($alerts, fn($a) => $a['type']==='offline'));
$count_slow      = count(array_filter($alerts, fn($a) => $a['type']==='slow_speed'));
$count_unknown   = count(array_filter($alerts, fn($a) => $a['type']==='unknown_device'));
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
}

body {
  font-family: Georgia, 'Times New Roman', serif;
  background: #f0f4ff;
  color: var(--text);
  min-height: 100vh;
  font-size: 16px;
  line-height: 1.7;
}

/* SIDEBAR */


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
.main {
  width: 100%;
  display: flex;
  min-height: calc(100vh - 56px);
}
.sidebar-left {
  width: 240px;
  flex-shrink: 0;
  background: #fff;
  border-right: 1px solid var(--border);
  padding: 24px 0;
}
.sidebar-left .side-section {
  padding: 0 20px 20px;
  border-bottom: 1px solid var(--faint);
  margin-bottom: 16px;
}
.sidebar-left .side-label {
  font-size: 10px;
  text-transform: uppercase;
  letter-spacing: .12em;
  color: var(--muted);
  margin-bottom: 10px;
  font-weight: bold;
}
.sidebar-left .side-stat {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 7px 0;
  font-size: 13px;
  color: var(--nav);
  border-bottom: 1px solid var(--faint);
}
.sidebar-left .side-stat:last-child { border-bottom: none; }
.sidebar-left .side-num {
  font-weight: bold;
  font-size: 15px;
  color: var(--accent);
}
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

/* TOP NAV */
  .topnav {
    background: var(--nav);
    position: sticky;
    top: 0;
    z-index: 200;
    box-shadow: 0 2px 10px rgba(30,58,138,0.2);
  }
  .topnav-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 24px;
    height: 56px;
    gap: 16px;
  }
  .topnav-brand {
    font-size: 17px;
    font-weight: bold;
    color: #fff;
    text-decoration: none;
    white-space: nowrap;
    flex-shrink: 0;
  }
  .topnav-links {
    display: flex;
    align-items: center;
    gap: 2px;
    flex: 1;
    justify-content: center;
    flex-wrap: nowrap;
    overflow-x: auto;
  }
  .topnav-links a {
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 7px 13px;
    color: #bfdbfe;
    text-decoration: none;
    font-size: 13px;
    border-radius: 6px;
    border-bottom: 2px solid transparent;
    white-space: nowrap;
  }
  .topnav-links a:hover  { color: #fff; background: rgba(255,255,255,0.08); }
  .topnav-links a.active { color: #fff; border-bottom-color: #7dd3fc; background: rgba(255,255,255,0.1); }
  .topnav-right {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-shrink: 0;
  }
  .logout-link {
    color: #93c5fd;
    text-decoration: none;
    font-size: 13px;
    padding: 5px 12px;
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 6px;
    white-space: nowrap;
  }
  .logout-link:hover { color: #fca5a5; border-color: rgba(252,165,165,0.5); }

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
.content { padding: 24px 28px; flex: 1; min-width: 0; }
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

<?php
// Show device naming screen if not yet registered
$logged_in_name_temp = $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'there';
$fname = explode(' ', $logged_in_name_temp)[0];
if(!$device_registered && $page === 'dashboard'):
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Name Your Device — SupportOS</title>
<style>
  *{box-sizing:border-box;margin:0;padding:0}
  body{font-family:Georgia,serif;background:linear-gradient(135deg,#1e3a8a,#2563eb);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
  .card{background:#fff;border-radius:16px;padding:40px;max-width:480px;width:100%;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,0.2)}
  .icon{font-size:56px;margin-bottom:16px}
  h1{font-size:22px;color:#1e3a8a;margin-bottom:10px}
  p{font-size:14px;color:#64748b;line-height:1.7;margin-bottom:24px}
  .suggestions{display:flex;gap:8px;flex-wrap:wrap;justify-content:center;margin-bottom:20px}
  .sug{padding:7px 16px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:20px;font-size:13px;color:#1d4ed8;cursor:pointer;font-family:Georgia,serif}
  .sug:hover{background:#dbeafe}
  input{width:100%;padding:14px 18px;border:2px solid #bfdbfe;border-radius:10px;font-size:16px;font-family:Georgia,serif;color:#1e3a8a;outline:none;margin-bottom:16px;text-align:center}
  input:focus{border-color:#1d4ed8}
  .btn{width:100%;padding:14px;background:linear-gradient(135deg,#1e3a8a,#2563eb);color:#fff;border:none;border-radius:10px;font-size:16px;font-family:Georgia,serif;font-weight:bold;cursor:pointer;margin-bottom:12px}
  .btn:hover{opacity:.9}
  .skip{font-size:12px;color:#94a3b8;text-decoration:none}
  .skip:hover{color:#64748b}
  .ip-box{background:#f8fafc;border-radius:8px;padding:8px 16px;margin-bottom:20px;font-size:13px;color:#64748b}
</style>
</head>
<body>
<div class="card">
  <div class="icon">👋</div>
  <h1>Welcome, <?= htmlspecialchars($fname) ?>!</h1>
  <p>What should we call this device? This helps the system recognise it on the network. You only need to do this <strong>once</strong>.</p>

  <div class="ip-box">📍 Your IP on this network: <strong><?= $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1' ?></strong></div>

  <div class="suggestions">
    <?php
    $suggestions = ["$fname's Phone","$fname's Laptop","$fname's iPad","$fname's Samsung","$fname's iPhone","$fname's PC"];
    foreach($suggestions as $s):
    ?>
    <button type="button" class="sug" onclick="document.getElementById('dname').value='<?= htmlspecialchars($s) ?>'"><?= htmlspecialchars($s) ?></button>
    <?php endforeach; ?>
  </div>

  <form method="POST" action="dashboard.php">
    <input type="text" id="dname" name="device_name"
      placeholder="e.g. Mama's Phone or My Laptop"
      maxlength="50" autocomplete="off">
    <button type="submit" name="register_device_name" class="btn">✅ Save &amp; Go to Dashboard</button>
  </form>
</div>
</body>
</html>
<?php exit; endif; ?>

<!-- TOP NAV -->
<nav class="topnav">
  <div class="topnav-inner">

    <a href="dashboard.php?page=dashboard" class="topnav-brand">
      🌐 SupportOS
    </a>

    <div class="topnav-links">
      <a href="dashboard.php?page=dashboard" class="<?= $page=='dashboard'?'active':'' ?>"><?= t('nav_dashboard') ?></a>
      <a href="dashboard.php?page=devices"   class="<?= $page=='devices'  ?'active':'' ?>"><?= t('nav_devices') ?></a>
      <a href="dashboard.php?page=alerts"    class="<?= $page=='alerts'   ?'active':'' ?>">
        <?= t('nav_alerts') ?>
        <?php if($unread_count > 0): ?><span class="bell-badge"><?= $unread_count ?></span><?php endif; ?>
      </a>
      <a href="dashboard.php?page=knowledge" class="<?= $page=='knowledge'?'active':'' ?>"><?= t('nav_knowledge') ?></a>
      <a href="dashboard.php?page=reports"   class="<?= $page=='reports'  ?'active':'' ?>"><?= t('nav_reports') ?> <?php if($reports_count>0): ?><span class="bell-badge" style="background:#b45309"><?= $reports_count ?></span><?php endif; ?></a>
      <?php if($is_admin): ?>
      <a href="dashboard.php?page=users"     class="<?= $page=='users'    ?'active':'' ?>"><?= t('nav_users') ?></a>
      <?php endif; ?>
      <a href="dashboard.php?page=settings"  class="<?= $page=='settings' ?'active':'' ?>"><?= t('nav_settings') ?></a>
    </div>

    <div class="topnav-right">
      <span style="font-size:12px;color:#bfdbfe;display:flex;align-items:center;gap:6px">
        👤 <?= htmlspecialchars($logged_in_name) ?>
        <?php
          $badge_bg  = $is_admin ? 'rgba(185,28,28,0.5)' : ($is_support ? 'rgba(180,83,9,0.5)' : 'rgba(255,255,255,0.15)');
          $badge_clr = $is_admin ? '#fca5a5' : ($is_support ? '#fcd34d' : '#bfdbfe');
          $badge_txt = $is_admin ? t('role_admin') : ($is_support ? t('role_support') : t('role_user'));
        ?>
        <span style="background:<?= $badge_bg ?>;color:<?= $badge_clr ?>;padding:2px 7px;border-radius:4px;font-size:10px;text-transform:uppercase;letter-spacing:.06em">
          <?= $badge_txt ?>
        </span>
      </span>

      <div class="bell-wrap">
        <button class="bell-btn" onclick="toggleBell()" id="bellBtn">
          🔔 <?php if($unread_count > 0): ?><span class="bell-badge"><?= $unread_count ?></span><?php endif; ?>
        </button>
        <div class="bell-dropdown" id="bellDropdown">
          <div class="bell-drop-head">
            <?= t('recent_alerts') ?> <a href="dashboard.php?page=alerts"><?= t('view_all') ?></a>
          </div>
          <?php if(empty($recent_alerts)): ?>
            <div class="drop-item" style="color:var(--muted)"><?= t('no_alerts') ?></div>
          <?php else: foreach($recent_alerts as $a): $s=alertStyle($a['type']); ?>
          <div class="drop-item">
            <div class="drop-icon" style="background:<?= $s['icon-bg'] ?>"><?= $s['icon'] ?></div>
            <div>
              <div class="drop-msg"><?= htmlspecialchars($a['message']) ?></div>
              <div class="drop-time"><?= timeAgo($a['created_at']) ?></div>
            </div>
          </div>
          <?php endforeach; endif; ?>
          <div class="bell-drop-footer"><a href="dashboard.php?page=alerts"><?= t('see_all') ?></a></div>
        </div>
      </div>

      <a href="logout.php" class="logout-link"><?= t('sign_out') ?></a>
    </div>

  </div>
</nav>

<!-- MAIN -->
<div class="main">

  <!-- LEFT SIDEBAR -->
  <div class="sidebar-left">
    <div style="padding:0 20px 16px;border-bottom:1px solid var(--faint);margin-bottom:16px">
      <div style="font-size:11px;text-transform:uppercase;letter-spacing:.12em;color:var(--muted);margin-bottom:8px">Network</div>
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
        
        <div style="width:10px;height:10px;border-radius:50%;background:<?= $dot ?>;box-shadow:0 0 6px <?= $dot ?>"></div>
        <span style="font-size:14px;font-weight:bold;color:var(--nav)"><?= $internet_status ?></span>
      </div>
      <div style="font-size:11px;color:var(--muted)"><?= date('H:i · d M Y') ?></div>
    </div>

    <div class="side-section">
      <div class="side-label">Quick Stats</div>
      <div class="side-stat"><span>Users Online</span><span class="side-num"><?= $live_device_count ?></span></div>
      <div class="side-stat"><span>Registered</span><span class="side-num"><?= $total_users ?></span></div>
      <div class="side-stat"><span>Alerts</span><span class="side-num" style="color:#b91c1c"><?= $unread_count ?></span></div>
      <div class="side-stat"><span>Reports</span><span class="side-num" style="color:#b45309"><?= $reports_count ?></span></div>
    </div>

    <div class="side-section">
      <div class="side-label">Navigate</div>
      <?php
      $nav_links = [
        ['dashboard','🏠','Dashboard'],
        ['devices',  '💻','Devices'],
        ['alerts',   '🔔','Alerts'],
        ['knowledge','📖','Knowledge Base'],
      ];
      $nav_links[] = ['reports','📋','Reports'];
      if($is_admin) $nav_links[] = ['users','👥','Users'];
      $nav_links[] = ['settings','⚙️','Settings'];
      foreach($nav_links as $nl):
        $active = $page==$nl[0] ? 'background:var(--faint);color:var(--nav);font-weight:bold' : 'color:var(--muted)';
      ?>
      <a href="dashboard.php?page=<?= $nl[0] ?>" style="display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:7px;text-decoration:none;font-size:13px;margin-bottom:2px;<?= $active ?>">
        <?= $nl[1] ?> <?= $nl[2] ?>
        <?php if($nl[0]==='alerts' && $unread_count>0): ?>
          <span style="background:#b91c1c;color:#fff;font-size:10px;padding:1px 6px;border-radius:8px;margin-left:auto"><?= $unread_count ?></span>
        <?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>

    <div style="padding:0 20px">
      <div class="side-label">System</div>
      <div style="font-size:11px;color:var(--muted);line-height:1.8">
        PHP <?= phpversion() ?><br>
        <?= date('D d M Y') ?><br>
        <span style="color:<?= $internet_status=='Connected'?'#15803d':'#b91c1c' ?>"><?= $internet_status ?></span>
      </div>
    </div>
  </div>

  <div class="content">

<?php /* ═══════ DASHBOARD ═══════ */ if($page == 'dashboard'): ?>

<!-- WEATHER BANNER -->
<div style="background:linear-gradient(135deg,#1e3a8a 0%,#1d4ed8 60%,#2563eb 100%);border-radius:12px;padding:24px 28px;margin-bottom:20px;color:#fff">
  <div style="display:flex;align-items:center;gap:12px;margin-bottom:10px">
    <div style="width:16px;height:16px;border-radius:50%;background:<?= $dot ?>;box-shadow:0 0 10px 3px <?= $glow ?>;flex-shrink:0"></div>
    <span style="font-size:26px;font-weight:bold"><?= $internet_status ?></span>
  </div>
  <div style="font-size:13px;color:#bfdbfe;margin-bottom:20px">
    IP: <strong style="color:#fff"><?= htmlspecialchars($ip_address) ?></strong>
    &nbsp;·&nbsp;
    <a href="dashboard.php?page=dashboard" style="color:#7dd3fc;text-decoration:none">↻ Refresh</a>
  </div>
  <div style="display:flex;gap:0;flex-wrap:wrap">
    <div style="padding-right:28px;border-right:1px solid rgba(255,255,255,0.2)">
      <div style="font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:#93c5fd;margin-bottom:4px">Today</div>
      <div style="font-size:24px;font-weight:bold"><?= $td ?></div>
    </div>
    <div style="padding:0 28px;border-right:1px solid rgba(255,255,255,0.2)">
      <div style="font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:#93c5fd;margin-bottom:4px">This Month</div>
      <div style="font-size:24px;font-weight:bold"><?= $tm ?></div>
    </div>
    <div style="padding-left:28px">
      <div style="font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:#93c5fd;margin-bottom:4px">Uptime</div>
      <div style="font-size:24px;font-weight:bold"><?= $ut !== null ? $ut.'%' : 'N/A' ?></div>
    </div>
  </div>
</div>

<!-- QUICK ACTIONS -->
<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px">
  <a href="dashboard.php?page=dashboard" style="padding:11px 18px;background:#fff;border:1px solid var(--border);border-radius:8px;text-decoration:none;color:var(--nav);font-size:14px;font-weight:bold">🔄 Refresh</a>
  <a href="dashboard.php?page=alerts"    style="padding:11px 18px;background:#fff;border:1px solid var(--border);border-radius:8px;text-decoration:none;color:var(--nav);font-size:14px;font-weight:bold">🔔 Alerts <?php if($unread_count>0) echo '<span style="background:#b91c1c;color:#fff;font-size:11px;padding:1px 7px;border-radius:8px;margin-left:4px">'.$unread_count.'</span>'; ?></a>
  <a href="dashboard.php?page=devices"   style="padding:11px 18px;background:#fff;border:1px solid var(--border);border-radius:8px;text-decoration:none;color:var(--nav);font-size:14px;font-weight:bold">💻 Devices</a>
  <a href="dashboard.php?page=knowledge" style="padding:11px 18px;background:#fff;border:1px solid var(--border);border-radius:8px;text-decoration:none;color:var(--nav);font-size:14px;font-weight:bold">📖 Help</a>
  <a href="dashboard.php?page=settings" style="padding:11px 18px;background:#fff;border:1px solid var(--border);border-radius:8px;text-decoration:none;color:var(--nav);font-size:14px;font-weight:bold">⚙️ Settings</a>
</div>

<!-- STAT CARDS -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px">
  <div style="background:#fff;border:1px solid var(--border);border-top:4px solid #1d4ed8;border-radius:10px;padding:18px 20px">
    <div style="font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.1em;margin-bottom:8px">REGISTERED USERS</div>
    <div style="font-size:36px;font-weight:bold;color:var(--nav)"><?= $total_users ?></div>
    <div style="font-size:12px;color:var(--muted);margin-top:4px">accounts in system</div>
  </div>
  <div style="background:#fff;border:1px solid var(--border);border-top:4px solid #6d28d9;border-radius:10px;padding:18px 20px">
    <div style="font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.1em;margin-bottom:8px">DEVICES ONLINE</div>
    <div style="font-size:36px;font-weight:bold;color:var(--nav)"><?= $live_device_count ?></div>
    <div style="font-size:12px;color:var(--muted);margin-top:4px">connected right now</div>
  </div>
  <div style="background:#fff;border:1px solid var(--border);border-top:4px solid #b45309;border-radius:10px;padding:18px 20px">
    <div style="font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.1em;margin-bottom:8px"><?= t('stat_reports') ?></div>
    <div style="font-size:36px;font-weight:bold;color:var(--nav)"><?= $reports_count ?></div>
  </div>
  <div style="background:#fff;border:1px solid var(--border);border-top:4px solid #b91c1c;border-radius:10px;padding:18px 20px">
    <div style="font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.1em;margin-bottom:8px"><?= t('stat_alerts') ?></div>
    <div style="font-size:36px;font-weight:bold;color:var(--nav)"><?= count($alerts) ?></div>
    <div style="font-size:12px;color:var(--muted);margin-top:4px"><?= $unread_count ?> <?= t('stat_unread') ?></div>
  </div>
</div>

<!-- UNREAD ALERTS -->
<?php if($unread_count > 0): ?>
<div style="background:#fff;border:1px solid #fca5a5;border-left:4px solid #b91c1c;border-radius:10px;margin-bottom:20px;overflow:hidden">
  <div style="padding:14px 20px;background:#fee2e2;font-size:15px;font-weight:bold;color:#b91c1c;display:flex;justify-content:space-between;align-items:center">
    ⚠️ <?= t('unread_alerts') ?>
    <a href="dashboard.php?page=alerts" style="font-size:13px;color:var(--accent);text-decoration:none;font-weight:normal">View all →</a>
  </div>
  <?php foreach($alerts as $a):
    if($a['status'] !== 'unread') continue;
    $s = alertStyle($a['type']); ?>
  <div style="display:flex;justify-content:space-between;align-items:center;padding:13px 20px;border-top:1px solid #fee2e2;font-size:14px">
    <div>
      <div style="font-weight:bold;color:var(--nav)"><?= $s['icon'] ?> <?= htmlspecialchars($a['message']) ?></div>
      <div style="font-size:12px;color:var(--muted);margin-top:2px"><?= timeAgo($a['created_at']) ?></div>
    </div>
    <span style="background:var(--d-bg);color:var(--danger);padding:3px 10px;border-radius:5px;font-size:11px;font-weight:bold;white-space:nowrap"><?= $s['label'] ?></span>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- UPTIME -->
<div style="background:#fff;border:1px solid var(--border);border-radius:10px;overflow:hidden;margin-bottom:20px">
  <div style="padding:14px 20px;background:var(--faint);font-size:15px;font-weight:bold;color:var(--nav);border-bottom:1px solid var(--border)">📡 <?= t('network_uptime') ?></div>
  <div style="display:grid;grid-template-columns:repeat(3,1fr)">
    <?php
    $uptimes = [['Today',$ut],['This Week',$uw],['This Month',$um]];
    foreach($uptimes as $i=>$u):
      $val=$u[1];
      $uc=$val===null?'#64748b':($val>=90?'#15803d':($val>=70?'#b45309':'#b91c1c'));
      $ub=$val===null?'#f1f5f9':($val>=90?'#dcfce7':($val>=70?'#fef9c3':'#fee2e2'));
      $ul=$val===null?'No data':($val>=90?'Excellent':($val>=70?'Fair':'Poor'));
    ?>
    <div style="padding:20px;text-align:center;<?= $i<2?'border-right:1px solid var(--border)':'' ?>">
      <div style="font-size:12px;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);margin-bottom:8px"><?= $u[0] ?></div>
      <div style="font-size:32px;font-weight:bold;color:<?= $uc ?>;line-height:1;margin-bottom:6px"><?= $val!==null?$val.'%':'N/A' ?></div>
      <div style="display:inline-block;padding:3px 12px;border-radius:5px;background:<?= $ub ?>;color:<?= $uc ?>;font-size:12px;font-weight:bold"><?= $ul ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<!-- AUTO-HEAL PANEL — Admin and Support only -->
<?php if($is_admin || $is_support): ?>
<div style="background:#fff;border:1px solid var(--border);border-radius:10px;overflow:hidden;margin-bottom:20px">
  <div style="padding:14px 20px;background:linear-gradient(135deg,#1e3a8a,#1d4ed8);font-size:15px;font-weight:bold;color:#fff;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center">
    🔧 Auto-Heal Engine
    <span style="font-size:11px;font-weight:normal;background:rgba(255,255,255,0.15);padding:3px 10px;border-radius:10px">
      <?= empty($heal_logs) ? '⏸ Not yet running' : '✅ Active' ?>
    </span>
  </div>

  <?php if(empty($heal_logs)): ?>
  <div style="padding:20px 22px">
    <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:16px 20px;margin-bottom:14px">
      <div style="font-size:14px;font-weight:bold;color:#1e3a8a;margin-bottom:6px">🤖 What is the Auto-Heal Engine?</div>
      <div style="font-size:13px;color:#1d4ed8;line-height:1.7">
        The Auto-Heal Engine runs silently in the background every minute. It automatically detects internet outages,
        checks if the router is reachable, attempts to restart it, monitors connection speed,
        detects unknown devices, and marks alerts as resolved when the connection is restored —
        all without any action from the user.
      </div>
    </div>
    <div style="font-size:14px;font-weight:bold;color:var(--nav);margin-bottom:10px">⚙️ How to activate:</div>
    <div style="background:#1e3a8a;color:#bfdbfe;font-family:monospace;font-size:12px;padding:14px 18px;border-radius:8px;line-height:2">
      # Open Terminal and run this command:<br>
      crontab -e<br><br>
      # Add this line to run monitor.php every minute:<br>
      * * * * * php /Applications/XAMPP/xamppfiles/htdocs/monitor.php<br><br>
      # Or run it once manually to test:<br>
      php /Applications/XAMPP/xamppfiles/htdocs/monitor.php
    </div>
  </div>

  <?php else: ?>
  <div style="display:grid;grid-template-columns:repeat(3,1fr);border-bottom:1px solid var(--border)">
    <?php
    $total_actions  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as t FROM heal_log"))['t'] ?? 0;
    $auto_resolved  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as t FROM heal_log WHERE action LIKE '%Auto-resolve%'"))['t'] ?? 0;
    $last_run       = $heal_logs[0]['recorded_at'] ?? 'Never';
    ?>
    <div style="padding:16px 20px;text-align:center;border-right:1px solid var(--border)">
      <div style="font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);margin-bottom:6px">Total Actions</div>
      <div style="font-size:28px;font-weight:bold;color:var(--nav)"><?= $total_actions ?></div>
    </div>
    <div style="padding:16px 20px;text-align:center;border-right:1px solid var(--border)">
      <div style="font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);margin-bottom:6px">Auto-Resolved</div>
      <div style="font-size:28px;font-weight:bold;color:#15803d"><?= $auto_resolved ?></div>
    </div>
    <div style="padding:16px 20px;text-align:center">
      <div style="font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);margin-bottom:6px">Last Run</div>
      <div style="font-size:13px;font-weight:bold;color:var(--nav)"><?= date('H:i', strtotime($last_run)) ?></div>
    </div>
  </div>

  <div style="padding:6px 0">
    <?php foreach($heal_logs as $log):
      $is_ok  = strpos($log['result'],'✅') !== false;
      $is_err = strpos($log['result'],'❌') !== false;
      $bg = $is_ok ? '#f0fdf4' : ($is_err ? '#fff7f7' : '#fff');
      $dot_color = $is_ok ? '#15803d' : ($is_err ? '#b91c1c' : '#1d4ed8');
    ?>
    <div style="display:flex;align-items:center;gap:14px;padding:11px 20px;border-bottom:1px solid var(--faint);background:<?= $bg ?>">
      <div style="width:8px;height:8px;border-radius:50%;background:<?= $dot_color ?>;flex-shrink:0"></div>
      <div style="flex:1">
        <span style="font-weight:bold;color:var(--nav);font-size:13px"><?= htmlspecialchars($log['action']) ?></span>
        <span style="color:var(--muted);font-size:13px"> — <?= htmlspecialchars($log['result']) ?></span>
      </div>
      <div style="font-size:11px;color:var(--muted);white-space:nowrap"><?= date('H:i:s', strtotime($log['recorded_at'])) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<?php endif; ?>

<!-- TWO CHARTS -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px">
  <div style="background:#fff;border:1px solid var(--border);border-radius:10px;padding:18px 20px">
    <div style="font-size:14px;font-weight:bold;color:var(--nav);margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid var(--border)">📶 Speed — Last 12 Hours (Mbps)</div>
    <canvas id="speedChart" style="max-height:180px"></canvas>
  </div>
  <div style="background:#fff;border:1px solid var(--border);border-radius:10px;padding:18px 20px">
    <div style="font-size:14px;font-weight:bold;color:var(--nav);margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid var(--border)">📊 Weekly Data Usage (MB)</div>
    <canvas id="usageChart" style="max-height:180px"></canvas>
  </div>
</div>



<script>
new Chart(document.getElementById('speedChart').getContext('2d'),{
  type:'line',
  data:{labels:<?= json_encode($speed_labels) ?>,datasets:[{data:<?= json_encode($speed_data) ?>,borderColor:'#1d4ed8',backgroundColor:'rgba(29,78,216,0.07)',borderWidth:2,pointBackgroundColor:'#1d4ed8',pointBorderColor:'#fff',pointBorderWidth:2,pointRadius:4,tension:0.4,fill:true}]},
  options:{responsive:true,plugins:{legend:{display:false},tooltip:{backgroundColor:'#1e3a8a',titleColor:'#bfdbfe',bodyColor:'#fff',callbacks:{label:c=>' '+c.parsed.y+' Mbps'}}},scales:{x:{grid:{color:'#dbeafe'},ticks:{color:'#2563eb',font:{family:'Georgia',size:11}}},y:{grid:{color:'#dbeafe'},ticks:{color:'#2563eb',font:{family:'Georgia',size:11},callback:v=>v+' Mbps'},beginAtZero:true}}}
});
new Chart(document.getElementById('usageChart').getContext('2d'),{
  type:'line',
  data:{labels:['Mon','Tue','Wed','Thu','Fri','Sat','Sun'],datasets:[{data:[50,80,65,120,90,130,<?= $data_today ?>],borderColor:'#16a34a',backgroundColor:'rgba(16,185,129,0.07)',borderWidth:2,pointBackgroundColor:'#16a34a',pointBorderColor:'#fff',pointBorderWidth:2,pointRadius:4,tension:0.4,fill:true}]},
  options:{responsive:true,plugins:{legend:{display:false},tooltip:{backgroundColor:'#1e3a8a',titleColor:'#bfdbfe',bodyColor:'#fff',callbacks:{label:c=>' '+c.parsed.y+' MB'}}},scales:{x:{grid:{color:'#dbeafe'},ticks:{color:'#2563eb',font:{family:'Georgia',size:11}}},y:{grid:{color:'#dbeafe'},ticks:{color:'#2563eb',font:{family:'Georgia',size:11},callback:v=>v+' MB'},beginAtZero:true}}}
});
</script>

<?php /* ═══════ DEVICES ═══════ */ elseif($page == 'devices'): ?>

<?php
  // Use session cached arp scan
  $arp_output  = $_SESSION['arp_cache'] ?? '';
  $live_devices = [];

  $mac_vendors = [
    'AC:DE:48'=>'Apple','A4:C3:F0'=>'Apple','F0:DB:F8'=>'Apple','DC:A4:CA'=>'Apple',
    '3C:22:FB'=>'Apple','F8:FF:C2'=>'Apple','B8:09:8A'=>'Apple','C8:2A:14'=>'Apple',
    '34:E2:FD'=>'Samsung','8C:77:12'=>'Samsung','F4:42:8F'=>'Samsung','E8:50:8B'=>'Samsung',
    'CC:07:AB'=>'Samsung','B4:3A:28'=>'Samsung','18:67:B0'=>'Huawei','00:46:4B'=>'Huawei',
    '20:F4:1B'=>'Xiaomi','28:6C:07'=>'Xiaomi','00:15:5D'=>'Microsoft','00:1A:2B'=>'Dell',
    'F8:DB:88'=>'Dell','3C:D9:2B'=>'HP','B4:99:BA'=>'HP','00:1B:78'=>'Lenovo',
    '28:D2:44'=>'Lenovo','E4:AA:5D'=>'TP-Link','C0:4A:00'=>'TP-Link','50:C7:BF'=>'TP-Link',
    '1C:7E:E5'=>'D-Link','20:4E:7F'=>'Netgear','A0:21:B7'=>'Netgear','20:E5:2A'=>'Google',
    '3C:5A:B4'=>'Google','B0:34:95'=>'Amazon','AC:63:BE'=>'Sony','50:76:AF'=>'Cisco',
    '74:24:9F'=>'Ubiquiti','DC:A6:32'=>'Raspberry Pi','B8:27:EB'=>'Raspberry Pi',
    '34:E2:FD'=>'Samsung','E4:8D:8C'=>'Oppo','18:4F:32'=>'Tecno','C8:47:8C'=>'Infinix',
    '00:24:D4'=>'Nokia','B4:CE:F6'=>'Motorola','1C:B7:2C'=>'OnePlus',
  ];

  function getVendor($mac, $vendors){
    $prefix = strtoupper(substr(str_replace(['-','.'],':',$mac),0,8));
    $first  = hexdec(substr($prefix,0,2));
    if($first & 0x02) return 'Private MAC (Phone/Laptop)';
    foreach($vendors as $k=>$v) if(strpos($prefix,$k)===0) return $v;
    return 'Unknown';
  }

  function getIcon($vendor){
    if(in_array($vendor,['Apple']))                                          return '🍎';
    if(in_array($vendor,['Samsung','Xiaomi','Oppo','Tecno','Infinix','Nokia','Motorola','OnePlus','Huawei'])) return '📱';
    if(in_array($vendor,['Dell','HP','Lenovo','Microsoft']))                 return '💻';
    if(in_array($vendor,['TP-Link','D-Link','Netgear','Cisco','Ubiquiti'])) return '📡';
    if($vendor==='Private MAC (Phone/Laptop)')                               return '📱';
    if($vendor==='Google')                                                   return '📱';
    if($vendor==='Amazon')                                                   return '📦';
    if($vendor==='Sony')                                                     return '📺';
    return '❓';
  }

  if($arp_output){
    $lines = explode("
", trim($arp_output));
    foreach($lines as $line){
      if(preg_match('/\((\d+\.\d+\.\d+\.\d+)\)\s+at\s+([0-9a-f:]{17})/i', $line, $m)){
        $ip  = $m[1];
        $mac = strtoupper($m[2]);
        if($mac==='FF:FF:FF:FF:FF:FF') continue;
        $vendor = getVendor($mac, $mac_vendors);
        $icon   = getIcon($vendor);
        $known  = ($vendor !== 'Unknown');

        // Check if this IP is a named device
        $named = null;
        foreach($known_devices as $fp => $dname){
          // Match by IP stored during registration
          $ip_check = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT friendly_name FROM known_devices WHERE ip_address='$ip' LIMIT 1"
          ));
          if($ip_check){ $named = $ip_check['friendly_name']; break; }
        }

        $live_devices[] = [
          'ip'     => $ip,
          'mac'    => $mac,
          'name'   => $named ?? $vendor.' Device',
          'vendor' => $vendor,
          'icon'   => $icon,
          'known'  => $known,
          'named'  => !empty($named),
        ];
      }
    }
  }

  // Add this server
  array_unshift($live_devices, [
    'ip'     => $_SERVER['SERVER_ADDR'] ?? '127.0.0.1',
    'mac'    => 'N/A',
    'name'   => 'This Server ('.gethostname().')',
    'vendor' => 'This Machine',
    'icon'   => '🖥️',
    'known'  => true,
    'named'  => true,
  ]);

  $total   = count($live_devices);
  $unknown = count(array_filter($live_devices, fn($d) => !$d['known']));
?>

  <h1>Devices</h1>
  <p class="subtitle">
    <?= $total ?> devices on your network &nbsp;·&nbsp;
    <a href="dashboard.php?page=devices" style="color:var(--accent);text-decoration:none;font-size:13px">↻ Refresh</a>
  </p>

  <!-- SUMMARY CARDS -->
  <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:20px">
    <div style="background:#fff;border:1px solid var(--border);border-top:4px solid #1d4ed8;border-radius:10px;padding:18px 20px">
      <div style="font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.1em;margin-bottom:8px">Total Online</div>
      <div style="font-size:36px;font-weight:bold;color:var(--nav)"><?= $total ?></div>
      <div style="font-size:12px;color:var(--muted);margin-top:4px">devices detected</div>
    </div>
    <div style="background:#fff;border:1px solid var(--border);border-top:4px solid #15803d;border-radius:10px;padding:18px 20px">
      <div style="font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.1em;margin-bottom:8px">Identified</div>
      <div style="font-size:36px;font-weight:bold;color:#15803d"><?= $total - $unknown ?></div>
      <div style="font-size:12px;color:var(--muted);margin-top:4px">known devices</div>
    </div>
    <div style="background:#fff;border:1px solid var(--border);border-top:4px solid #b91c1c;border-radius:10px;padding:18px 20px">
      <div style="font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.1em;margin-bottom:8px">Unknown</div>
      <div style="font-size:36px;font-weight:bold;color:<?= $unknown>0?'#b91c1c':'#15803d' ?>"><?= $unknown ?></div>
      <div style="font-size:12px;color:var(--muted);margin-top:4px"><?= $unknown>0?'⚠️ investigate!':'all clear' ?></div>
    </div>
  </div>

  <!-- UNKNOWN ALERT -->
  <?php if($unknown > 0): ?>
  <div style="background:#fee2e2;border:1px solid #fca5a5;border-left:4px solid #b91c1c;border-radius:10px;padding:14px 20px;margin-bottom:20px;font-size:14px;color:#b91c1c">
    ⚠️ <strong><?= $unknown ?> unknown device<?= $unknown>1?'s':'' ?></strong> detected on your network.
    If you do not recognise them, change your Wi-Fi password immediately.
    <a href="dashboard.php?page=alerts" style="color:#b91c1c;font-weight:bold;margin-left:8px">View alerts →</a>
  </div>
  <?php endif; ?>

  <!-- DEVICE TABLE -->
  <div style="background:#fff;border:1px solid var(--border);border-radius:10px;overflow:hidden;margin-bottom:20px">
    <div style="padding:14px 20px;background:var(--faint);font-size:15px;font-weight:bold;color:var(--nav);border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center">
      📡 Live Network Devices
      <span style="font-size:12px;font-weight:normal;color:var(--muted)">Auto-scanned at <?= date('H:i:s') ?></span>
    </div>
    <table style="width:100%;border-collapse:collapse;font-size:14px">
      <thead>
        <tr style="background:var(--faint)">
          <th style="text-align:left;padding:11px 20px;font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);border-bottom:1px solid var(--border);font-weight:normal">Device</th>
          <th style="text-align:left;padding:11px 20px;font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);border-bottom:1px solid var(--border);font-weight:normal">IP Address</th>
          <th style="text-align:left;padding:11px 20px;font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);border-bottom:1px solid var(--border);font-weight:normal">MAC Address</th>
          <th style="text-align:left;padding:11px 20px;font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);border-bottom:1px solid var(--border);font-weight:normal">Manufacturer</th>
          <th style="text-align:left;padding:11px 20px;font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);border-bottom:1px solid var(--border);font-weight:normal">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($live_devices as $d):
          $row_bg = !$d['known'] ? '#fff7f7' : '#fff';
          $status_style = $d['known'] ? 'background:#dcfce7;color:#15803d' : 'background:#fee2e2;color:#b91c1c';
          $status_text  = $d['known'] ? '● Online' : '⚠️ Unknown';
          $icon_bg      = $d['named'] ? '#dcfce7' : ($d['known'] ? '#eff6ff' : '#fee2e2');
        ?>
        <tr style="border-bottom:1px solid var(--faint);background:<?= $row_bg ?>">
          <td style="padding:13px 20px">
            <div style="display:flex;align-items:center;gap:12px">
              <div style="width:36px;height:36px;border-radius:8px;background:<?= $icon_bg ?>;display:flex;align-items:center;justify-content:center;font-size:18px"><?= $d['icon'] ?></div>
              <div>
                <div style="font-weight:bold;color:<?= !$d['known']?'#b91c1c':'var(--nav)' ?>"><?= htmlspecialchars($d['name']) ?></div>
                <?php if($d['named']): ?>
                <div style="font-size:11px;color:#15803d">✅ Named device</div>
                <?php endif; ?>
              </div>
            </div>
          </td>
          <td style="padding:13px 20px;font-family:monospace;color:var(--nav);font-size:13px"><?= htmlspecialchars($d['ip']) ?></td>
          <td style="padding:13px 20px;font-family:monospace;color:var(--muted);font-size:12px"><?= htmlspecialchars($d['mac']) ?></td>
          <td style="padding:13px 20px">
            <span style="background:<?= !$d['known']?'#fee2e2':'var(--faint)' ?>;color:<?= !$d['known']?'#b91c1c':'var(--accent)' ?>;padding:3px 10px;border-radius:5px;font-size:12px;font-weight:bold">
              <?= htmlspecialchars($d['vendor']) ?>
            </span>
          </td>
          <td style="padding:13px 20px">
            <span style="<?= $status_style ?>;padding:4px 12px;border-radius:5px;font-size:12px;font-weight:bold"><?= $status_text ?></span>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php /* ═══════ USERS ═══════ */ elseif($page == 'users'): ?>

  <h1><?= t("users_title") ?></h1>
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
          $role_lbl  = match($role){ 'admin'=>t('role_admin'),'support'=>t('support_lbl'),'user'=>t('role_user'),default=>ucfirst($role) };
        ?>
        <tr>
          <td style="color:var(--muted)"><?= $row['id'] ?></td>
          <td><?= htmlspecialchars($row['fullname'] ?? '') ?></td>
          <td style="color:var(--muted)"><?= htmlspecialchars($row['username'] ?? '') ?></td>
          <td style="color:var(--muted)"><?= htmlspecialchars($row['email'] ?? '') ?></td>
          <td><span class="badge <?= $role_cls ?>"><?= $role_lbl ?></span></td>
          <td style="color:var(--muted);font-size:12px"><?= isset($row['created_at']) ? date('d M Y', strtotime($row['created_at'])) : '—' ?></td>
          <td>
            <form method="POST" action="dashboard.php?page=users" style="display:flex;gap:6px;align-items:center">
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

  <?php
  // Create reports table if not exists
  mysqli_query($conn,"CREATE TABLE IF NOT EXISTS reports (
      id INT AUTO_INCREMENT PRIMARY KEY,
      type VARCHAR(50) NOT NULL,
      title VARCHAR(255) NOT NULL,
      description TEXT,
      status ENUM('open','in_progress','resolved') DEFAULT 'open',
      reported_by INT NOT NULL DEFAULT 1,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
  )");
  // Safely add missing columns using error suppression
  $cols = mysqli_query($conn,"SHOW COLUMNS FROM reports");
  $existing_cols = [];
  if($cols) while($c = mysqli_fetch_assoc($cols)) $existing_cols[] = $c['Field'];
  if(!in_array('reported_by',$existing_cols)) mysqli_query($conn,"ALTER TABLE reports ADD COLUMN reported_by INT NOT NULL DEFAULT 1");
  if(!in_array('description',$existing_cols))  mysqli_query($conn,"ALTER TABLE reports ADD COLUMN description TEXT");
  if(!in_array('status',$existing_cols))        mysqli_query($conn,"ALTER TABLE reports ADD COLUMN status ENUM('open','in_progress','resolved') DEFAULT 'open'");

  $report_msg = '';
  $report_err = '';

  // Handle submission
  if(isset($_POST['submit_report'])){
      $rtype = mysqli_real_escape_string($conn, trim($_POST['report_type'] ?? ''));
      $rtitle= mysqli_real_escape_string($conn, trim($_POST['report_title'] ?? ''));
      $rdesc = mysqli_real_escape_string($conn, trim($_POST['report_desc'] ?? ''));
      $uid   = $_SESSION['user_id'];
      if(empty($rtype) || empty($rtitle)){
          $report_err = 'Please fill in the type and title.';
      } else {
          mysqli_query($conn,"INSERT INTO reports (type,title,description,reported_by) VALUES ('$rtype','$rtitle','$rdesc',$uid)");
          $report_msg = 'Report submitted successfully!';
      }
  }

  // Handle status update (admin/support)
  if(isset($_POST['update_status']) && ($is_admin||$is_support)){
      $rid    = intval($_POST['report_id']);
      $status = in_array($_POST['status'],['open','in_progress','resolved']) ? $_POST['status'] : 'open';
      mysqli_query($conn,"UPDATE reports SET status='$status' WHERE id=$rid");
  }

  // Fetch reports
  $uid = $_SESSION['user_id'];
  $q   = ($is_admin||$is_support)
       ? "SELECT r.*,u.fullname as by_name FROM reports r LEFT JOIN users u ON r.reported_by=u.id ORDER BY r.created_at DESC"
       : "SELECT r.*,u.fullname as by_name FROM reports r LEFT JOIN users u ON r.reported_by=u.id WHERE r.reported_by=$uid ORDER BY r.created_at DESC";
  $rep_result  = mysqli_query($conn, $q);
  $reports_data = [];
  if($rep_result) while($row=mysqli_fetch_assoc($rep_result)) $reports_data[]=$row;

  $type_styles = [
    'Connectivity'=>['bg'=>'#dbeafe','color'=>'#1d4ed8','icon'=>'🔌'],
    'Performance' =>['bg'=>'#fef9c3','color'=>'#b45309','icon'=>'🐢'],
    'Security'    =>['bg'=>'#fee2e2','color'=>'#b91c1c','icon'=>'🔒'],
    'Maintenance' =>['bg'=>'#f3e8ff','color'=>'#6d28d9','icon'=>'🔧'],
    'Other'       =>['bg'=>'#f1f5f9','color'=>'#64748b','icon'=>'📋'],
  ];
  $status_styles = [
    'open'        =>['bg'=>'#fef9c3','color'=>'#b45309','label'=>'⏳ Open'],
    'in_progress' =>['bg'=>'#dbeafe','color'=>'#1d4ed8','label'=>'🔄 In Progress'],
    'resolved'    =>['bg'=>'#dcfce7','color'=>'#15803d','label'=>'✅ Resolved'],
  ];
  ?>

  <h1><?= t("reports_title") ?></h1>
  <p class="subtitle"><?= ($is_admin||$is_support) ? "All submitted reports" : "Your submitted reports" ?></p>

  <?php if($report_msg): ?>
  <div style="background:#dcfce7;border:1px solid #86efac;border-radius:8px;padding:12px 18px;margin-bottom:16px;color:#15803d;font-weight:bold;font-size:14px">
    ✅ <?= htmlspecialchars($report_msg) ?>
  </div>
  <?php endif; ?>
  <?php if($report_err): ?>
  <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;padding:12px 18px;margin-bottom:16px;color:#b91c1c;font-size:14px">
    ⚠️ <?= htmlspecialchars($report_err) ?>
  </div>
  <?php endif; ?>

  <!-- SUBMIT FORM -->
  <div style="background:#fff;border:1px solid var(--border);border-radius:10px;overflow:hidden;margin-bottom:20px">
    <div style="padding:14px 20px;background:var(--faint);font-size:15px;font-weight:bold;color:var(--nav);border-bottom:1px solid var(--border)">
      📝 Submit a New Report
    </div>
    <form method="POST" action="dashboard.php?page=reports" style="padding:20px">
      <div style="display:grid;grid-template-columns:1fr 2fr;gap:14px;margin-bottom:14px">
        <div>
          <label style="display:block;font-size:13px;font-weight:bold;color:var(--nav);margin-bottom:6px">Type</label>
          <select name="report_type" required style="width:100%;padding:10px 14px;border:1px solid var(--border);border-radius:8px;font-size:14px;font-family:Georgia,serif;color:var(--nav);background:#fff;outline:none">
            <option value="">Select type...</option>
            <option value="Connectivity">🔌 Connectivity</option>
            <option value="Performance">🐢 Slow Speed</option>
            <option value="Security">🔒 Security</option>
            <option value="Maintenance">🔧 Maintenance</option>
            <option value="Other">📋 Other</option>
          </select>
        </div>
        <div>
          <label style="display:block;font-size:13px;font-weight:bold;color:var(--nav);margin-bottom:6px">Title</label>
          <input type="text" name="report_title" placeholder="Brief description of the problem" required
            style="width:100%;padding:10px 14px;border:1px solid var(--border);border-radius:8px;font-size:14px;font-family:Georgia,serif;color:var(--nav);outline:none">
        </div>
      </div>
      <div style="margin-bottom:14px">
        <label style="display:block;font-size:13px;font-weight:bold;color:var(--nav);margin-bottom:6px">Details <span style="font-weight:normal;color:var(--muted)">(optional)</span></label>
        <textarea name="report_desc" rows="3" placeholder="Describe the problem — when it started, how often it happens..."
          style="width:100%;padding:10px 14px;border:1px solid var(--border);border-radius:8px;font-size:14px;font-family:Georgia,serif;color:var(--nav);outline:none;resize:vertical"></textarea>
      </div>
      <button type="submit" name="submit_report"
        style="padding:10px 24px;background:var(--accent);color:#fff;border:none;border-radius:8px;font-size:14px;font-family:Georgia,serif;font-weight:bold;cursor:pointer">
        📤 Submit Report
      </button>
    </form>
  </div>

  <!-- REPORTS LIST -->
  <div style="background:#fff;border:1px solid var(--border);border-radius:10px;overflow:hidden;margin-bottom:20px">
    <div style="padding:14px 20px;background:var(--faint);font-size:15px;font-weight:bold;color:var(--nav);border-bottom:1px solid var(--border)">
      📋 <?= ($is_admin||$is_support) ? "All Reports" : "My Reports" ?>
      <span style="font-size:12px;font-weight:normal;color:var(--muted);margin-left:8px"><?= count($reports_data) ?> total</span>
    </div>

    <?php if(empty($reports_data)): ?>
    <div style="padding:32px;text-align:center;color:var(--muted);font-size:14px">
      No reports yet. Use the form above to submit your first report.
    </div>
    <?php else: foreach($reports_data as $r):
      $ts = $type_styles[$r['type']]     ?? $type_styles['Other'];
      $ss = $status_styles[$r['status']] ?? $status_styles['open'];
    ?>
    <div style="padding:16px 20px;border-bottom:1px solid var(--faint)">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap">
        <div style="display:flex;align-items:flex-start;gap:12px;flex:1">
          <div style="width:36px;height:36px;border-radius:8px;background:<?= $ts['bg'] ?>;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0"><?= $ts['icon'] ?></div>
          <div>
            <div style="font-weight:bold;color:var(--nav);font-size:14px"><?= htmlspecialchars($r['title']) ?></div>
            <div style="font-size:12px;color:var(--muted);margin-top:3px">
              <?= $ts['icon'] ?> <?= $r['type'] ?>
              &nbsp;·&nbsp; By <?= htmlspecialchars($r['by_name'] ?? 'Unknown') ?>
              &nbsp;·&nbsp; <?= date('d M Y, H:i', strtotime($r['created_at'])) ?>
            </div>
            <?php if(!empty($r['description'])): ?>
            <div style="font-size:13px;color:var(--muted);margin-top:6px;line-height:1.6"><?= htmlspecialchars($r['description']) ?></div>
            <?php endif; ?>
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-shrink:0">
          <span style="background:<?= $ss['bg'] ?>;color:<?= $ss['color'] ?>;padding:4px 12px;border-radius:5px;font-size:12px;font-weight:bold"><?= $ss['label'] ?></span>
          <?php if($is_admin||$is_support): ?>
          <form method="POST" action="dashboard.php?page=reports" style="display:flex;gap:6px;align-items:center">
            <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
            <select name="status" style="padding:4px 8px;border:1px solid var(--border);border-radius:5px;font-size:12px;font-family:Georgia,serif;color:var(--nav);outline:none">
              <option value="open"        <?= $r['status']==='open'        ?'selected':'' ?>>⏳ Open</option>
              <option value="in_progress" <?= $r['status']==='in_progress' ?'selected':'' ?>>🔄 In Progress</option>
              <option value="resolved"    <?= $r['status']==='resolved'    ?'selected':'' ?>>✅ Resolved</option>
            </select>
            <button type="submit" name="update_status" style="padding:4px 10px;background:var(--accent);color:#fff;border:none;border-radius:5px;font-size:12px;cursor:pointer;font-family:Georgia,serif">Save</button>
          </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; endif; ?>
  </div>

<?php /* ═══════ ALERTS ═══════ */ elseif($page == 'alerts'): ?>

  <h1><?= t("alerts_title") ?></h1>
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
      <a href="dashboard.php?page=alerts&type=all"            class="filter-btn <?= $type_filter==='all'           ?'active':'' ?>">All (<?= count($alerts) ?>)</a>
      <a href="dashboard.php?page=alerts&type=offline"        class="filter-btn <?= $type_filter==='offline'       ?'active':'' ?>">📡 Offline (<?= $count_offline ?>)</a>
      <a href="dashboard.php?page=alerts&type=slow_speed"     class="filter-btn <?= $type_filter==='slow_speed'    ?'active':'' ?>">🐢 Slow Speed (<?= $count_slow ?>)</a>
      <a href="dashboard.php?page=alerts&type=unknown_device" class="filter-btn <?= $type_filter==='unknown_device'?'active':'' ?>">❓ Unknown (<?= $count_unknown ?>)</a>
    </div>
    <?php if(count($alerts) > 0): ?>
      <a href="dashboard.php?page=alerts&clear_all=1" class="filter-btn f-danger" onclick="return confirm('Clear all alerts?')">Clear All</a>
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
    <a href="dashboard.php?page=alerts&dismiss=<?= $a['id'] ?>&type=<?= $type_filter ?>"
       class="dismiss-btn"
       onclick="return confirm('Dismiss this alert?')">Dismiss</a>
  </div>
  <?php endforeach; endif; ?>

<?php /* ═══════ KNOWLEDGE BASE ═══════ */ elseif($page == 'knowledge'): ?>

  <h1><?= t("kb_title") ?></h1>
  <p class="subtitle">Simple answers to common internet problems for your family</p>

  <?php
  $faqs = [
    [
      'category' => t('faq_conn'),
      'color'    => '#b91c1c',
      'bg'       => '#fee2e2',
      'items'    => [
        [
          'q' => t('faq_q1'),
          'a' => t('faq_a1')
        ],
        [
          'q' => t('faq_q2'),
          'a' => t('faq_a2')
        ],
        [
          'q' => t('faq_q3'),
          'a' => t('faq_a3')
        ],
      ]
    ],
    [
      'category' => t('faq_slow'),
      'color'    => '#b45309',
      'bg'       => '#fef9c3',
      'items'    => [
        [
          'q' => t('faq_q4'),
          'a' => t('faq_a4')
        ],
        [
          'q' => t('faq_q5'),
          'a' => t('faq_a5')
        ],
        [
          'q' => t('faq_q6'),
          'a' => t('faq_a6')
        ],
      ]
    ],
    [
      'category' => t('faq_security'),
      'color'    => '#6d28d9',
      'bg'       => '#ede9fe',
      'items'    => [
        [
          'q' => t('faq_q7'),
          'a' => t('faq_a7')
        ],
        [
          'q' => t('faq_q8'),
          'a' => t('faq_a8')
        ],
        [
          'q' => t('faq_q9'),
          'a' => t('faq_a9')
        ],
      ]
    ],
    [
      'category' => t('faq_data'),
      'color'    => '#15803d',
      'bg'       => '#dcfce7',
      'items'    => [
        [
          'q' => t('faq_q10'),
          'a' => t('faq_a10')
        ],
        [
          'q' => t('faq_q11'),
          'a' => t('faq_a11')
        ],
        [
          'q' => t('faq_q12'),
          'a' => t('faq_a12')
        ],
      ]
    ],
    [
      'category' => t('faq_router'),
      'color'    => '#1d4ed8',
      'bg'       => '#dbeafe',
      'items'    => [
        [
          'q' => t('faq_q13'),
          'a' => t('faq_a13')
        ],
        [
          'q' => t('faq_q14'),
          'a' => t('faq_a14')
        ],
        [
          'q' => t('faq_q15'),
          'a' => t('faq_a15')
        ],
      ]
    ],
  ];
  ?>

  <!-- SEARCH BAR -->
  <div style="margin-bottom:20px">
    <input type="text" id="faqSearch" placeholder="Search for a question..."
      onkeyup="filterFAQ()"
      style="width:100%;padding:13px 16px;border:1px solid var(--border);border-radius:8px;font-size:15px;font-family:Georgia,serif;color:var(--nav);background:#fff;outline:none">
  </div>

  <!-- FAQ SECTIONS -->
  <div id="faqContainer">
  <?php foreach($faqs as $section): ?>
  <div class="faq-section" style="margin-bottom:20px">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px">
      <div style="width:10px;height:10px;border-radius:50%;background:<?= $section['color'] ?>;flex-shrink:0"></div>
      <div style="font-size:13px;font-weight:bold;color:<?= $section['color'] ?>;text-transform:uppercase;letter-spacing:.08em">
        <?= $section['category'] ?>
      </div>
    </div>
    <?php foreach($section['items'] as $i => $faq): ?>
    <div class="faq-item" style="background:#fff;border:1px solid var(--border);border-left:4px solid <?= $section['color'] ?>;border-radius:8px;margin-bottom:10px;overflow:hidden">
      <button onclick="toggleFAQ(this)"
        style="width:100%;text-align:left;padding:16px 18px;background:none;border:none;cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:12px;font-family:Georgia,serif">
        <span style="font-size:15px;font-weight:bold;color:var(--nav);line-height:1.4"><?= htmlspecialchars($faq['q']) ?></span>
        <span class="faq-arr" style="font-size:16px;color:<?= $section['color'] ?>;flex-shrink:0">▼</span>
      </button>
      <div class="faq-answer" style="display:none;padding:0 18px 16px;font-size:14px;color:var(--nav);line-height:1.8;border-top:1px solid var(--faint)">
        <div style="padding-top:14px"><?= htmlspecialchars($faq['a']) ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
  </div>

  <div id="noResults" style="display:none;text-align:center;padding:36px;color:var(--muted);font-size:14px">
    No questions found matching your search.
  </div>

  <script>
  function toggleFAQ(btn){
    var answer = btn.nextElementSibling;
    var arr    = btn.querySelector('.faq-arr');
    var isOpen = answer.style.display === 'block';
    answer.style.display = isOpen ? 'none' : 'block';
    arr.textContent      = isOpen ? '▼' : '▲';
    btn.style.background = isOpen ? '' : 'var(--faint)';
  }

  function filterFAQ(){
    var query    = document.getElementById('faqSearch').value.toLowerCase();
    var items    = document.querySelectorAll('.faq-item');
    var sections = document.querySelectorAll('.faq-section');
    var found    = 0;

    items.forEach(function(item){
      var text = item.textContent.toLowerCase();
      if(text.includes(query)){
        item.style.display = 'block';
        found++;
      } else {
        item.style.display = 'none';
      }
    });

    // Hide sections with no visible items
    sections.forEach(function(sec){
      var visible = Array.from(sec.querySelectorAll('.faq-item')).some(i => i.style.display !== 'none');
      sec.style.display = visible ? 'block' : 'none';
    });

    document.getElementById('noResults').style.display = found === 0 ? 'block' : 'none';
  }
  </script>

<?php /* ═══════ SETTINGS ═══════ */ elseif($page == 'settings'): ?>

  <?php
  $settings_msg = '';
  $settings_err = '';

  // Handle change password
  if(isset($_POST['change_password'])){
    $current  = $_POST['current_password'] ?? '';
    $new_p    = $_POST['new_password']     ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $uid      = $_SESSION['user_id'];

    $urow = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM users WHERE id=$uid"));
    if(!password_verify($current, $urow['password'])){
      $settings_err = 'Current password is incorrect.';
    } elseif($new_p !== $confirm){
      $settings_err = 'New passwords do not match.';
    } elseif(strlen($new_p) < 6){
      $settings_err = 'Password must be at least 6 characters.';
    } else {
      $hashed = password_hash($new_p, PASSWORD_DEFAULT);
      mysqli_query($conn,"UPDATE users SET password='$hashed' WHERE id=$uid");
      $settings_msg = 'Password changed successfully.';
    }
  }

  // Handle profile update
  if(isset($_POST['update_profile'])){
    $uid      = $_SESSION['user_id'];
    $fullname = mysqli_real_escape_string($conn, trim($_POST['fullname'] ?? ''));
    $email    = mysqli_real_escape_string($conn, trim($_POST['email']   ?? ''));
    mysqli_query($conn,"UPDATE users SET fullname='$fullname', email='$email' WHERE id=$uid");
    $_SESSION['fullname'] = $fullname;
    $settings_msg = 'Profile updated successfully.';
  }

  // Handle network config update
  if(isset($_POST['update_network'])){
    $router_ip  = mysqli_real_escape_string($conn, trim($_POST['router_ip']  ?? ''));
    $isp_name   = mysqli_real_escape_string($conn, trim($_POST['isp_name']   ?? ''));
    $data_cap   = intval($_POST['data_cap'] ?? 0);
    // Store in a settings table if you have one, else session for now
    $_SESSION['router_ip'] = $router_ip;
    $_SESSION['isp_name']  = $isp_name;
    $_SESSION['data_cap']  = $data_cap;
    $settings_msg = 'Network configuration saved.';
  }

  // Current user info
  $uid     = $_SESSION['user_id'];
  $curuser = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM users WHERE id=$uid"));

  // System info
  $php_ver    = phpversion();
  $db_ver     = mysqli_fetch_assoc(mysqli_query($conn,"SELECT VERSION() as v"))['v'];
  $mem_bytes  = memory_get_usage(true);
  $mem_peak   = memory_get_peak_usage(true);
  function fmtMem($b){ return round($b/1048576,2).' MB'; }

  $total_users_s   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as t FROM users"))['t'];
  $total_devices_s = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as t FROM devices"))['t'];
  $total_alerts_s  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as t FROM alerts"))['t'];

  $router_ip = $_SESSION['router_ip'] ?? '192.168.1.1';
  $isp_name  = $_SESSION['isp_name']  ?? 'Not set';
  $data_cap  = $_SESSION['data_cap']  ?? 10240;

  $languages = [
    'en'=>'English','sw'=>'Swahili','fr'=>'French','es'=>'Spanish'
  ];
  if(isset($_POST['update_language'])){
    $new_lang = in_array($_POST['language'], array_keys($languages)) ? $_POST['language'] : 'en';
    $_SESSION['lang'] = $new_lang;
    $cur_lang = $new_lang;
    $settings_msg = t('language_setting').' → '.$languages[$cur_lang];
  }
  ?>

  <h1><?= t("settings_title") ?></h1>
  <p class="subtitle">Manage your account, network and system preferences</p>

  <?php if($settings_msg): ?>
    <div style="padding:12px 16px;background:#dcfce7;border:1px solid #86efac;border-radius:8px;color:#15803d;font-size:13px;margin-bottom:20px">
      ✔ <?= htmlspecialchars($settings_msg) ?>
    </div>
  <?php endif; ?>
  <?php if($settings_err): ?>
    <div style="padding:12px 16px;background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;color:#b91c1c;font-size:13px;margin-bottom:20px">
      ⚠️ <?= htmlspecialchars($settings_err) ?>
    </div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">

    <!-- PROFILE SETTINGS -->
    <div class="section">
      <div class="section-head">👤 Profile Settings</div>
      <div style="padding:18px 20px">
        <form method="POST" action="dashboard.php?page=settings">
          <div style="margin-bottom:14px">
            <label style="display:block;font-size:12px;font-weight:bold;color:var(--nav);margin-bottom:5px">Full Name</label>
            <input type="text" name="fullname" value="<?= htmlspecialchars($curuser['fullname'] ?? '') ?>"
              style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:6px;font-size:14px;font-family:Georgia,serif;color:var(--nav);background:#fff;outline:none">
          </div>
          <div style="margin-bottom:14px">
            <label style="display:block;font-size:12px;font-weight:bold;color:var(--nav);margin-bottom:5px">Email Address</label>
            <input type="email" name="email" value="<?= htmlspecialchars($curuser['email'] ?? '') ?>"
              style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:6px;font-size:14px;font-family:Georgia,serif;color:var(--nav);background:#fff;outline:none">
          </div>
          <div style="margin-bottom:4px">
            <label style="display:block;font-size:12px;font-weight:bold;color:var(--nav);margin-bottom:5px">Username</label>
            <input type="text" value="<?= htmlspecialchars($curuser['username'] ?? '') ?>" disabled
              style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:6px;font-size:14px;font-family:Georgia,serif;color:var(--muted);background:var(--faint)">
            <div style="font-size:11px;color:var(--muted);margin-top:4px">Username cannot be changed</div>
          </div>
          <button type="submit" name="update_profile"
            style="margin-top:16px;padding:10px 20px;background:var(--accent);color:#fff;border:none;border-radius:6px;font-size:14px;font-family:Georgia,serif;font-weight:bold;cursor:pointer;width:100%">
            Save Profile
          </button>
        </form>
      </div>
    </div>

    <!-- CHANGE PASSWORD -->
    <div class="section">
      <div class="section-head">🔑 Change Password</div>
      <div style="padding:18px 20px">
        <form method="POST" action="dashboard.php?page=settings">
          <div style="margin-bottom:14px">
            <label style="display:block;font-size:12px;font-weight:bold;color:var(--nav);margin-bottom:5px">Current Password</label>
            <input type="password" name="current_password" placeholder="Enter current password"
              style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:6px;font-size:14px;font-family:Georgia,serif;color:var(--nav);background:#fff;outline:none">
          </div>
          <div style="margin-bottom:14px">
            <label style="display:block;font-size:12px;font-weight:bold;color:var(--nav);margin-bottom:5px">New Password</label>
            <input type="password" name="new_password" placeholder="Min. 6 characters"
              style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:6px;font-size:14px;font-family:Georgia,serif;color:var(--nav);background:#fff;outline:none">
          </div>
          <div style="margin-bottom:4px">
            <label style="display:block;font-size:12px;font-weight:bold;color:var(--nav);margin-bottom:5px">Confirm New Password</label>
            <input type="password" name="confirm_password" placeholder="Repeat new password"
              style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:6px;font-size:14px;font-family:Georgia,serif;color:var(--nav);background:#fff;outline:none">
          </div>
          <button type="submit" name="change_password"
            style="margin-top:16px;padding:10px 20px;background:var(--accent);color:#fff;border:none;border-radius:6px;font-size:14px;font-family:Georgia,serif;font-weight:bold;cursor:pointer;width:100%">
            Change Password
          </button>
        </form>
      </div>
    </div>

    <!-- NETWORK CONFIGURATION -->
    <div class="section">
      <div class="section-head">🌐 Network Configuration</div>
      <div style="padding:18px 20px">
        <form method="POST" action="dashboard.php?page=settings">
          <div style="margin-bottom:14px">
            <label style="display:block;font-size:12px;font-weight:bold;color:var(--nav);margin-bottom:5px">Router IP Address</label>
            <input type="text" name="router_ip" value="<?= htmlspecialchars($router_ip) ?>" placeholder="e.g. 192.168.1.1"
              style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:6px;font-size:14px;font-family:Georgia,serif;color:var(--nav);background:#fff;outline:none">
          </div>
          <div style="margin-bottom:14px">
            <label style="display:block;font-size:12px;font-weight:bold;color:var(--nav);margin-bottom:5px">Internet Provider (ISP)</label>
            <input type="text" name="isp_name" value="<?= htmlspecialchars($isp_name) ?>" placeholder="e.g. Safaricom"
              style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:6px;font-size:14px;font-family:Georgia,serif;color:var(--nav);background:#fff;outline:none">
          </div>
          <div style="margin-bottom:4px">
            <label style="display:block;font-size:12px;font-weight:bold;color:var(--nav);margin-bottom:5px">Monthly Data Cap (MB)</label>
            <input type="number" name="data_cap" value="<?= $data_cap ?>" placeholder="e.g. 10240 for 10GB"
              style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:6px;font-size:14px;font-family:Georgia,serif;color:var(--nav);background:#fff;outline:none">
          </div>
          <button type="submit" name="update_network"
            style="margin-top:16px;padding:10px 20px;background:var(--accent);color:#fff;border:none;border-radius:6px;font-size:14px;font-family:Georgia,serif;font-weight:bold;cursor:pointer;width:100%">
            Save Network Config
          </button>
        </form>
      </div>
    </div>

    <!-- LANGUAGE -->
    <div class="section">
      <div class="section-head">🌍 Language</div>
      <div style="padding:18px 20px">
        <form method="POST" action="dashboard.php?page=settings">
          <div style="margin-bottom:14px">
            <label style="display:block;font-size:12px;font-weight:bold;color:var(--nav);margin-bottom:5px">Display Language</label>
            <select name="language"
              style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:6px;font-size:14px;font-family:Georgia,serif;color:var(--nav);background:#fff;outline:none">
              <?php foreach($languages as $code=>$name): ?>
                <option value="<?= $code ?>" <?= $cur_lang===$code?'selected':'' ?>><?= $name ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div style="font-size:12px;color:var(--muted);margin-bottom:16px">
            <?= t('currently_showing') ?> <strong><?= $languages[$cur_lang] ?? $cur_lang ?></strong>
          </div>
          <button type="submit" name="update_language"
            style="padding:10px 20px;background:var(--accent);color:#fff;border:none;border-radius:6px;font-size:14px;font-family:Georgia,serif;font-weight:bold;cursor:pointer;width:100%">
            Save Language
          </button>
        </form>
      </div>
    </div>

  </div>

  <!-- PHONE NUMBER FOR SMS ALERTS -->
  <div class="section" style="margin-top:16px">
    <div class="section-head">📱 SMS Alert Phone Number</div>
    <form method="POST" action="dashboard.php?page=settings" style="padding:20px">
      <div style="margin-bottom:14px">
        <label style="display:block;font-size:13px;font-weight:bold;color:var(--nav);margin-bottom:6px">
          Phone Number
          <span style="font-weight:normal;color:var(--muted);font-size:12px">(include country code e.g. +254712345678)</span>
        </label>
        <div style="display:flex;gap:10px">
          <input type="tel" name="phone" value="<?= htmlspecialchars($user_phone) ?>"
            placeholder="+254712345678"
            style="flex:1;padding:11px 14px;border:1px solid var(--border);border-radius:8px;font-size:15px;font-family:Georgia,serif;color:var(--nav);outline:none">
          <button type="submit" name="save_phone"
            style="padding:11px 20px;background:var(--accent);color:#fff;border:none;border-radius:8px;font-size:14px;font-family:Georgia,serif;font-weight:bold;cursor:pointer;white-space:nowrap">
            💾 Save & Test
          </button>
        </div>
        <div style="font-size:12px;color:var(--muted);margin-top:6px">
          💡 A test SMS will be sent when you save. You will receive alerts automatically when the network goes down or unknown devices are detected.
        </div>
      </div>
    </form>
  </div>

  <!-- NOTIFICATIONS -->
  <div class="section" style="margin-top:16px">
    <div class="section-head">🔔 Notifications</div>
    <form method="POST" action="dashboard.php?page=settings">
      <?php
      $notif_rows = [
        ['email_alerts',  t('email_alerts'),  t('email_alerts_sub')],
        ['sms_notif',     t('sms_notif'),     t('sms_notif_sub')],
        ['browser_push',  t('browser_push'),  t('browser_push_sub')],
        ['daily_digest',  t('daily_digest'),  t('daily_digest_sub')],
      ];
      foreach($notif_rows as $nr):
        $is_on = $notif_prefs[$nr[0]] ?? 0;
      ?>
      <div class="setting-row">
        <div class="setting-info"><?= $nr[1] ?><small><?= $nr[2] ?></small></div>
        <div class="toggle on"></div>
      </div>
      <?php endforeach; ?>
      <div style="padding:14px 20px;border-top:1px solid var(--border)">
        <button type="submit" name="save_notifications"
          style="padding:10px 24px;background:var(--accent);color:#fff;border:none;border-radius:8px;font-size:14px;font-family:Georgia,serif;font-weight:bold;cursor:pointer">
          💾 Save Notification Preferences
        </button>
      </div>
    </form>
  </div>

  <!-- SYSTEM INFORMATION -->
  <div class="section" style="margin-top:16px">
    <div class="section-head">🖥️ System Information</div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0">
      <?php
      $sysinfo = [
        [t('sys_version'),    'SupportOS v1.0'],
        [t('php_version'),       $php_ver],
        [t('mysql_version'),     $db_ver],
        [t('memory_usage'),      fmtMem($mem_bytes)],
        [t('peak_memory'),       fmtMem($mem_peak)],
        ['Total Users',       $total_users_s],
        [t('total_devices_lbl'),     $total_devices_s],
        ['Total Alerts',      $total_alerts_s],
        [t('server_time'),       date('D, d M Y H:i:s')],
        [t('last_page_load'),    date('H:i:s')],
      ];
      foreach($sysinfo as $i => $info): ?>
      <div style="padding:12px 20px;border-bottom:1px solid var(--faint);<?= $i%2===0?'border-right:1px solid var(--border)':'' ?>">
        <div style="font-size:10px;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);margin-bottom:3px"><?= $info[0] ?></div>
        <div style="font-size:14px;font-weight:bold;color:var(--nav)"><?= $info[1] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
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