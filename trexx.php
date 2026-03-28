<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$conn = mysqli_connect("localhost", "root", "", "it_support");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Fetch devices
$devices = [];
$result = mysqli_query($conn, "SELECT device_name, last_seen FROM devices");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $devices[] = $row;
    }
}

// Dummy data
$internet_status = "Connected";
$speed = 50; // Mbps
$total_data = 1234; // MB

// Dummy last 7 days data usage
$usage_data = [120, 200, 150, 170, 90, 220, 180]; // MB per day
$days = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];

mysqli_close($conn);
?>

<!DOCTYPE html>
<html>
<head>
    <title>🌸 System Dashboard 🌸</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: #fff0f5; /* soft pink background */
            margin: 0;
            padding: 0;
        }
        .container {
            width: 90%;
            max-width: 950px;
            margin: 30px auto;
            padding: 25px;
        }
        h2 {
            text-align: center;
            color: #ff69b4;
            font-size: 2em;
            margin-bottom: 30px;
        }
        .card {
            background: #ffe4e1; /* soft pastel pink */
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            transition: 0.3s;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.15);
        }
        .status-box p, .devices-box ul {
            margin: 10px 0;
            font-size: 1.1em;
        }
        .devices-box ul {
            list-style: square inside;
        }
        .actions a {
            text-decoration: none;
            background: #ff1493; /* hot pink */
            color: white;
            padding: 12px 25px;
            border-radius: 15px;
            margin-right: 12px;
            font-weight: bold;
            transition: 0.3s;
        }
        .actions a:hover {
            background: #ff69b4;
        }
        .label {
            font-weight: bold;
            color: #c71585;
        }
        canvas {
            margin-top: 20px;
        }
        .device-info {
            font-size: 0.95em;
            color: #800080;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>🌸 System Dashboard 🌸</h2>

        <div class="card status-box">
            <p>💻 <span class="label">Internet Status:</span> <?php echo $internet_status; ?></p>
            <p>⚡ <span class="label">Speed:</span> <?php echo $speed; ?> Mbps</p>
            <p>📊 <span class="label">Total Data Used:</span> <?php echo $total_data; ?> MB</p>
            <p>📱 <span class="label">Connected Devices:</span> <?php echo count($devices); ?></p>
        </div>

        <div class="card devices-box">
            <h3>🖥️ Devices Connected:</h3>
            <ul>
                <?php foreach ($devices as $device): ?>
                    <li>
                        <?php echo htmlspecialchars($device['device_name']); ?>
                        <span class="device-info">(Last seen: <?php echo $device['last_seen'] ?? 'Unknown'; ?>)</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="card">
            <h3>📈 Data Usage Last 7 Days</h3>
            <canvas id="usageChart" height="150"></canvas>
        </div>

        <div class="actions">
            <a href="reports.php">View Reports 📄</a>
            <a href="change_password.php">Settings ⚙️</a>
            <a href="logout.php">Logout 🔒</a>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('usageChart').getContext('2d');
        const usageChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($days); ?>,
                datasets: [{
                    label: 'Data Used (MB)',
                    data: <?php echo json_encode($usage_data); ?>,
                    backgroundColor: 'rgba(255, 182, 193, 0.3)',
                    borderColor: 'rgba(255, 105, 180, 1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointRadius: 6
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        labels: {
                            color: '#c71585',
                            font: {size: 14, weight: 'bold'}
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { color: '#800080', stepSize: 50 }
                    },
                    x: {
                        ticks: { color: '#800080' }
                    }
                }
            }
        });
    </script>
</body>
</html>