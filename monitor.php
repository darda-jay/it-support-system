<?php
/**
 * monitor.php — SupportOS Auto-Heal Engine
 * Run this via cron every minute:
 * * * * * php /Applications/XAMPP/xamppfiles/htdocs/monitor.php
 *
 * What it does automatically:
 * 1. Checks internet connection
 * 2. Checks router reachability
 * 3. Logs outages to uptime_log
 * 4. Creates alerts automatically
 * 5. Auto-resolves alerts when connection returns
 * 6. Attempts router restart if router is reachable but internet is down
 * 7. Logs all actions to heal_log table
 */

$conn = mysqli_connect("localhost","root","","it_support");
if(!$conn){ die("DB connection failed\n"); }

// ── Ensure required tables exist ──
mysqli_query($conn,"CREATE TABLE IF NOT EXISTS uptime_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    status ENUM('online','offline') NOT NULL,
    recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

mysqli_query($conn,"CREATE TABLE IF NOT EXISTS heal_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(255) NOT NULL,
    result VARCHAR(255) NOT NULL,
    recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

mysqli_query($conn,"CREATE TABLE IF NOT EXISTS alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('offline','slow_speed','unknown_device') NOT NULL,
    message VARCHAR(255) NOT NULL,
    status ENUM('unread','read') DEFAULT 'unread',
    auto_resolved TINYINT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// Add auto_resolved column if it doesn't exist
mysqli_query($conn,"ALTER TABLE alerts ADD COLUMN IF NOT EXISTS auto_resolved TINYINT DEFAULT 0");
mysqli_query($conn,"ALTER TABLE alerts ADD COLUMN IF NOT EXISTS resolved_at DATETIME NULL");

// ── Africa's Talking SMS ──
function sendSMS($phone, $message){
    $at_username = 'sandbox';
    $at_apikey   = 'YOUR_API_KEY';
    $url = 'https://api.sandbox.africastalking.com/version1/messaging';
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
        'timeout' => 10,
    ]]);
    return @file_get_contents($url, false, $ctx);
}

function sendAlertEmail($conn, $message){
    // Get all users with email
    $users = mysqli_query($conn,"SELECT email, fullname FROM users WHERE email IS NOT NULL AND email != ''");
    if($users) while($u = mysqli_fetch_assoc($users)){
        $to      = $u['email'];
        $name    = $u['fullname'];
        $subject = "SupportOS Network Alert";
        $body    = "Hello $name,\n\nSupportOS has detected an issue with your network:\n\n$message\n\nLog in to your dashboard for more details and troubleshooting steps.\n\nSupportOS Internet Monitoring System";
        $headers = "From: alerts@supportos.local\r\nX-Mailer: PHP/".phpversion();
        @mail($to, $subject, $body, $headers);
        echo "Email sent to $to\n";
    }
}

function notifyAllUsers($conn, $message){
    // Get all users with phone numbers
    $users = mysqli_query($conn,"SELECT phone, fullname FROM users WHERE phone IS NOT NULL AND phone != ''");
    if($users) while($u = mysqli_fetch_assoc($users)){
        sendSMS($u['phone'], "SupportOS - ".$u['fullname'].": ".$message);
        echo "SMS sent to ".$u['phone']."
";
    }
}

function logHeal($conn, $action, $result){
    $a = mysqli_real_escape_string($conn, $action);
    $r = mysqli_real_escape_string($conn, $result);
    mysqli_query($conn,"INSERT INTO heal_log (action, result) VALUES ('$a','$r')");
    echo "[".date('H:i:s')."] $action → $result\n";
}

function createAlert($conn, $type, $message){
    // Don't create duplicate unread alerts of same type
    $t = mysqli_real_escape_string($conn, $type);
    $existing = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id FROM alerts WHERE type='$t' AND status='unread' AND auto_resolved=0 LIMIT 1"
    ));
    if($existing) return false; // already exists
    $m = mysqli_real_escape_string($conn, $message);
    mysqli_query($conn,"INSERT INTO alerts (type, message, status) VALUES ('$t','$m','unread')");
    return true;
}

function autoResolveAlert($conn, $type, $resolution){
    $t = mysqli_real_escape_string($conn, $type);
    $r = mysqli_real_escape_string($conn, $resolution);
    mysqli_query($conn,"UPDATE alerts SET status='read', auto_resolved=1,
        message=CONCAT(message, ' — ✅ Auto-resolved: $r'),
        resolved_at=NOW()
        WHERE type='$t' AND status='unread' AND auto_resolved=0");
}

// ── 1. Check internet connection ──
$internet_up = false;
$sock = @fsockopen("8.8.8.8", 53, $errno, $errstr, 3);
if($sock){ fclose($sock); $internet_up = true; }

// Also try secondary check
if(!$internet_up){
    $sock2 = @fsockopen("1.1.1.1", 53, $errno, $errstr, 3);
    if($sock2){ fclose($sock2); $internet_up = true; }
}

// ── 2. Check router reachability ──
$router_ip  = '192.168.1.1';
$router_up  = false;
$sock3 = @fsockopen($router_ip, 80, $errno, $errstr, 2);
if($sock3){ fclose($sock3); $router_up = true; }

// ── 3. Log uptime ──
$status = $internet_up ? 'online' : 'offline';
mysqli_query($conn,"INSERT INTO uptime_log (status) VALUES ('$status')");
logHeal($conn, "Connection check", $internet_up ? "✅ Internet UP" : "❌ Internet DOWN");
logHeal($conn, "Router check",     $router_up   ? "✅ Router reachable at $router_ip" : "❌ Router unreachable");

// ── 4. Handle outage ──
if(!$internet_up){
    logHeal($conn, "Outage detected", "Creating offline alert");
    // Notify all users via SMS and email
    notifyAllUsers($conn, "⚠️ Internet connection lost at ".date('H:i:s').". The auto-heal engine is attempting to restore the connection.");
    sendAlertEmail($conn, "⚠️ Internet connection lost at ".date('H:i:s').". The auto-heal engine is attempting to restore the connection.");
    $created = createAlert($conn, 'offline',
        'Internet connection lost — auto-heal engine activated at '.date('H:i:s')
    );

    if($router_up){
        // Router is up but no internet — try to restart router via HTTP
        logHeal($conn, "Auto-heal attempt", "Router reachable — attempting restart via HTTP");

        // Try common router restart endpoints
        $restart_urls = [
            "http://$router_ip/reboot",
            "http://$router_ip/admin/reboot",
            "http://$router_ip/cgi-bin/reboot",
            "http://$router_ip/api/v1/reboot",
        ];

        $restarted = false;
        foreach($restart_urls as $url){
            $ctx = stream_context_create(['http'=>[
                'timeout'        => 3,
                'ignore_errors'  => true,
                'method'         => 'POST',
                'header'         => "Content-Type: application/x-www-form-urlencoded\r\n",
            ]]);
            $res = @file_get_contents($url, false, $ctx);
            if($res !== false){
                logHeal($conn, "Router restart", "Sent restart command to $url");
                $restarted = true;
                break;
            }
        }

        if(!$restarted){
            logHeal($conn, "Router restart", "Could not reach router admin panel — manual restart may be needed");
        }

        // Log what we tried
        mysqli_query($conn,"INSERT INTO heal_log (action, result) VALUES (
            'Auto-heal summary',
            'Router was reachable but internet was down. Attempted restart at ".date('H:i:s')."'
        )");

    } else {
        // Router itself is unreachable — ISP outage or hardware issue
        logHeal($conn, "Auto-heal", "Router unreachable — possible ISP outage or hardware failure. Cannot auto-fix.");
        createAlert($conn, 'offline',
            'Router is unreachable — possible ISP outage or hardware failure at '.date('H:i:s')
        );
    }

} else {
    // ── 5. Internet is up — auto-resolve any open offline alerts ──
    $open = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id FROM alerts WHERE type='offline' AND status='unread' AND auto_resolved=0 LIMIT 1"
    ));
    if($open){
        autoResolveAlert($conn, 'offline', 'Connection restored at '.date('H:i:s'));
        logHeal($conn, "Auto-resolve", "✅ Offline alert resolved — internet is back online");
        notifyAllUsers($conn, "✅ Internet connection restored at ".date('H:i:s').". All systems are back online.");
        sendAlertEmail($conn, "✅ Internet connection restored at ".date('H:i:s').". All systems are back online.");
    } else {
        logHeal($conn, "Status", "All clear — no open offline alerts");
    }
}

// ── 6. Check for slow speed ──
// Measure rough speed by downloading a small file
$speed_mbps = 0;
$start = microtime(true);
$ctx = stream_context_create(['http'=>['timeout'=>5]]);
$data = @file_get_contents('http://speedtest.tele2.net/1MB.zip', false, $ctx);
if($data){
    $elapsed = microtime(true) - $start;
    $bytes   = strlen($data);
    $speed_mbps = round(($bytes * 8) / ($elapsed * 1000000), 2);
    logHeal($conn, "Speed test", "$speed_mbps Mbps download speed");

    if($speed_mbps < 1){
        createAlert($conn, 'slow_speed',
            "Speed dropped to {$speed_mbps} Mbps — below 1 Mbps threshold at ".date('H:i:s')
        );
        logHeal($conn, "Slow speed alert", "Created slow speed alert at {$speed_mbps} Mbps");
    } else {
        // Auto-resolve slow speed alert if speed is back
        $slow_open = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id FROM alerts WHERE type='slow_speed' AND status='unread' AND auto_resolved=0 LIMIT 1"
        ));
        if($slow_open){
            autoResolveAlert($conn, 'slow_speed', "Speed restored to {$speed_mbps} Mbps at ".date('H:i:s'));
            logHeal($conn, "Auto-resolve", "✅ Slow speed alert resolved — speed is now {$speed_mbps} Mbps");
        }
    }
} else {
    logHeal($conn, "Speed test", "Could not run speed test — skipped");
}

// ── 7. Check for unknown devices ──
$arp = @shell_exec('arp -a 2>/dev/null');
if($arp){
    $mac_vendors = [
        'AC:DE:48'=>'Apple','A4:C3:F0'=>'Apple','F0:DB:F8'=>'Apple',
        '74:24:9F'=>'Ubiquiti','DC:A6:32'=>'Raspberry Pi',
        '34:E2:FD'=>'Samsung','8C:77:12'=>'Samsung',
        '00:1A:2B'=>'Dell','3C:D9:2B'=>'HP','00:1B:78'=>'Lenovo',
    ];
    preg_match_all('/\((\d+\.\d+\.\d+\.\d+)\)\s+at\s+([0-9a-f:]{17})/i', $arp, $m);
    foreach($m[2] as $mac){
        $mac = strtoupper($mac);
        $first = hexdec(substr($mac,0,2));
        $is_randomized = ($first & 0x02);
        $prefix = substr($mac,0,8);
        $known  = isset($mac_vendors[$prefix]) || $is_randomized;
        if(!$known){
            createAlert($conn, 'unknown_device',
                "Unrecognised device detected — MAC: $mac at ".date('H:i:s')
            );
            logHeal($conn, "Unknown device", "Alert created for MAC: $mac");
        }
    }
}

// ── 8. Clean old heal logs (keep last 500) ──
mysqli_query($conn,"DELETE FROM heal_log WHERE id NOT IN (
    SELECT id FROM (SELECT id FROM heal_log ORDER BY id DESC LIMIT 500) t
)");

logHeal($conn, "Monitor cycle complete", "Next run in 1 minute");
mysqli_close($conn);
?>