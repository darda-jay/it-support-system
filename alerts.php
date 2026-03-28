```php
<?php
session_start();

/* LOGIN PROTECTION */
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

/* DATABASE */
$conn = mysqli_connect("localhost","root","","it_support");
if(!$conn){ die("Database connection failed"); }

/* ADD DEVICE */
if(isset($_POST['add_device'])){
    $device = mysqli_real_escape_string($conn,$_POST['device_name']);

    if(!empty($device)){
        mysqli_query($conn,"INSERT INTO devices(device_name) VALUES('$device')");
        header("Location: ?page=devices");
        exit();
    }
}

/* DEVICE DATA */
$device_result = mysqli_query($conn,"SELECT device_name FROM devices");
$devices = [];
while($row = mysqli_fetch_assoc($device_result)){
    $devices[] = $row['device_name'];
}
$device_count = count($devices);

/* USER DATA */
$user_result = mysqli_query($conn,"SELECT COUNT(*) as total FROM users");
$user_row = mysqli_fetch_assoc($user_result);
$total_users = $user_row ? $user_row['total'] : 0;

/* USERS TABLE */
$users_table = mysqli_query($conn,"SELECT * FROM users");

/* PAGE CONTROL */
$page = isset($_GET['page']) ? $_GET['page'] : "dashboard";
?>

<!DOCTYPE html>
<html>
<head>
<title>IT Support Dashboard</title>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>

body{
margin:0;
font-family:Arial;
background:#07090f;
color:#e2e8f0;
}

/* SIDEBAR */

.sidebar{
width:220px;
height:100vh;
background:#0d1117;
position:fixed;
padding-top:20px;
}

.sidebar h2{
text-align:center;
color:#00c9ff;
}

.sidebar a{
display:block;
padding:12px 20px;
color:#94a3b8;
text-decoration:none;
}

.sidebar a:hover{
background:#111827;
color:white;
}

.sidebar a.active{
background:#111827;
color:#00c9ff;
}

/* MAIN */

.main{
margin-left:220px;
padding:20px;
}

/* CARDS */

.cards{
display:flex;
gap:20px;
margin-bottom:20px;
}

.card{
background:#111827;
padding:20px;
flex:1;
border-radius:10px;
}

.card h3{
margin:0;
color:#00c9ff;
}

.card p{
font-size:28px;
font-weight:bold;
}

/* PANEL */

.panel{
background:#111827;
padding:20px;
border-radius:10px;
margin-bottom:20px;
}

/* TABLE */

table{
width:100%;
border-collapse:collapse;
}

th,td{
padding:10px;
border-bottom:1px solid #1e293b;
}

th{
color:#00c9ff;
}

/* MODAL */

#deviceModal{
display:none;
position:fixed;
top:0;
left:0;
width:100%;
height:100%;
background:rgba(0,0,0,0.6);
align-items:center;
justify-content:center;
}

.modal-box{
background:#0d1117;
padding:30px;
border-radius:10px;
width:300px;
}

input{
width:100%;
padding:10px;
background:#07090f;
border:1px solid #1e293b;
color:white;
margin-bottom:15px;
}

button{
padding:10px;
border:none;
background:#00c9ff;
cursor:pointer;
border-radius:5px;
}

</style>

</head>

<body>

<div class="sidebar">

<h2>SupportOS</h2>

<a href="?page=dashboard" class="<?= $page=='dashboard'?'active':'' ?>">Dashboard</a>
<a href="?page=devices" class="<?= $page=='devices'?'active':'' ?>">Devices</a>
<a href="?page=users" class="<?= $page=='users'?'active':'' ?>">Users</a>
<a href="?page=reports" class="<?= $page=='reports'?'active':'' ?>">Reports</a>
<a href="?page=settings" class="<?= $page=='settings'?'active':'' ?>">Settings</a>

</div>


<div class="main">

<div style="display:flex;justify-content:space-between;margin-bottom:20px;">
<h1><?= ucfirst($page) ?></h1>
<div id="clock"></div>
</div>


<?php if($page=="dashboard"){ ?>

<div class="cards">

<div class="card">
<h3>Total Users</h3>
<p><?= $total_users ?></p>
</div>

<div class="card">
<h3>Devices</h3>
<p><?= $device_count ?></p>
</div>

<div class="card">
<h3>Reports</h3>
<p>4</p>
</div>

</div>

<div class="panel">

<h3>Device Activity</h3>

<canvas id="deviceChart"></canvas>

</div>

<script>

const ctx = document.getElementById('deviceChart').getContext('2d');

new Chart(ctx,{
type:'bar',
data:{
labels: <?= json_encode($devices ?: ["No Devices"]) ?>,
datasets:[{
data: <?= json_encode(array_map(fn($i)=>rand(50,300),$devices ?: [0])) ?>,
backgroundColor:'#00c9ff'
}]
},
options:{
plugins:{legend:{display:false}}
}
});

</script>

<?php } ?>


<?php if($page=="devices"){ ?>

<div class="panel">

<div style="display:flex;justify-content:space-between;margin-bottom:10px;">

<h3>Devices</h3>

<button onclick="openDeviceModal()">Add Device</button>

</div>

<ul>

<?php foreach($devices as $d){ ?>

<li><?= htmlspecialchars($d) ?></li>

<?php } ?>

</ul>

</div>

<?php } ?>


<?php if($page=="users"){ ?>

<div class="panel">

<table>

<tr>
<th>ID</th>
<th>Name</th>
<th>Email</th>
</tr>

<?php while($row = mysqli_fetch_assoc($users_table)){ ?>

<tr>

<td><?= $row['id'] ?></td>

<td><?= htmlspecialchars($row['name']) ?></td>

<td><?= htmlspecialchars($row['email']) ?></td>

</tr>

<?php } ?>

</table>

</div>

<?php } ?>


<?php if($page=="reports"){ ?>

<div class="panel">
<p>No reports available.</p>
</div>

<?php } ?>


<?php if($page=="settings"){ ?>

<div class="panel">
<p>System settings here.</p>
</div>

<?php } ?>

</div>


<!-- DEVICE MODAL -->

<div id="deviceModal">

<div class="modal-box">

<h3>Add Device</h3>

<form method="POST">

<input type="text" name="device_name" placeholder="Device name">

<button name="add_device">Add Device</button>

</form>

</div>

</div>


<script>

/* CLOCK */

function clock(){
const d=new Date();
document.getElementById("clock").innerHTML=
d.toLocaleTimeString();
}

setInterval(clock,1000);

/* MODAL */

function openDeviceModal(){
document.getElementById("deviceModal").style.display="flex";
}

window.onclick=function(e){
const modal=document.getElementById("deviceModal");
if(e.target===modal){
modal.style.display="none";
}
}

</script>

</body>
</html>
```
