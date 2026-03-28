<?php
session_start();

$conn = mysqli_connect("localhost", "root", "", "it_support");
if (!$conn) {
    die("DB error: " . mysqli_connect_error());
} else {
    echo "DB connected!";
}
exit;
<!-- NETWORK + DATA PANEL -->
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
$connected  = @fsockopen("8.8.8.8", 53, $errno, $errstr, 2);
$internet_status = $connected ? 'Connected' : 'Disconnected';
if($connected) fclose($connected);

$ip_address = $_SERVER['SERVER_ADDR'] ?? gethostbyname(gethostname());

// Usage today/month from DB
$day_r    = mysqli_query($conn,"SELECT SUM(bytes_used) as total FROM usage_log WHERE DATE(recorded_at)=CURDATE()");
$day_v    = $day_r ? mysqli_fetch_assoc($day_r) : null;
$data_today = ($day_v && $day_v['total']) ? round($day_v['total']/1048576,1) : 120;

$mon_r    = mysqli_query($conn,"SELECT SUM(bytes_used) as total FROM usage_log WHERE MONTH(recorded_at)=MONTH(CURDATE()) AND YEAR(recorded_at)=YEAR(CURDATE())");
$mon_v    = $mon_r ? mysqli_fetch_assoc($mon_r) : null;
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
  <div style="display:flex;flex-direction:column;gap:20px;padding:20px">

    <!-- Status light + text -->
    <div style="display:flex;align-items:center;gap:12px">
      <div style="width:16px;height:16px;border-radius:50%;
                  background:<?= $internet_status=='Connected'?'#16a34a':'#dc2626' ?>;
                  box-shadow:0 0 8px <?= $internet_status=='Connected'?'#16a34a':'#dc2626' ?>;">
      </div>
      <span style="font-size:17px;font-weight:bold;color:<?= $internet_status=='Connected'?'#15803d':'#b91c1c' ?>">
        <?= $internet_status ?>
      </span>
    </div>

    <!-- IP Address -->
    <div>
      <div style="font-size:12px;color:var(--muted)">IP Address</div>
      <div style="font-size:15px;font-weight:bold;color:var(--nav)"><?= htmlspecialchars($ip_address) ?></div>
    </div>

    <!-- Data Usage -->
    <div style="display:flex;gap:24px">
      <div>
        <div style="font-size:10px;text-transform:uppercase;color:var(--muted)">Today</div>
        <div style="font-size:22px;font-weight:bold;color:var(--nav)"><?= $data_today ?> MB</div>
      </div>
      <div>
        <div style="font-size:10px;text-transform:uppercase;color:var(--muted)">This Month</div>
        <div style="font-size:22px;font-weight:bold;color:var(--nav)"><?= $data_month ?> MB</div>
      </div>
    </div>

    <!-- Graph -->
    <div>
      <canvas id="usageChart" style="max-height:200px"></canvas>
    </div>
  </div>
</div>

<script>
new Chart(document.getElementById('usageChart').getContext('2d'), {
  type: 'line',
  data: {
    labels: ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'],
    datasets: [{
      label: 'Data Usage (MB)',
      data: [50,80,65,120,90,130,<?= $data_today ?>],
      borderColor: '#16a34a',
      backgroundColor: 'rgba(16,185,129,0.12)',
      tension: 0.3,
      fill: true,
      pointRadius: 4,
      pointBackgroundColor: '#16a34a',
      pointBorderColor: '#fff',
      pointBorderWidth: 2,
      borderWidth: 2.5,
    }]
  },
  options: {
    responsive: true,
    plugins: { legend:{display:false} },
    scales: {
      y: { beginAtZero:true, ticks:{color:'#2563eb', font:{family:'Georgia',size:11}}, grid:{color:'#dbeafe'} },
      x: { ticks:{color:'#2563eb', font:{family:'Georgia',size:11}}, grid:{color:'#dbeafe'} }
    }
  }
});
</script>