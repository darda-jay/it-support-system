<?php
session_start();

$conn = mysqli_connect("localhost","root","","it_support");
if(!$conn){ die("Database connection failed"); }

// Already logged in — go to dashboard
if(isset($_SESSION['user_id'])){
    header("Location: dashboard.php"); exit;
}

$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if(empty($username) || empty($password)){
        $error = 'Please enter your username and password.';
    } else {
        $sql  = "SELECT * FROM users WHERE username='".mysqli_real_escape_string($conn,$username)."' LIMIT 1";
        $res  = mysqli_query($conn,$sql);
        $user = $res ? mysqli_fetch_assoc($res) : null;

        if($user && password_verify($password, $user['password'])){
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['role']     = $user['role'];
            header("Location: dashboard.php"); exit;
        } else {
            $error = 'Incorrect username or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SupportOS — Login</title>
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
  --danger:  #b91c1c;
  --d-bg:    #fee2e2;
}

body {
  font-family: Georgia, 'Times New Roman', serif;
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
}

.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 40px 36px;
  width: 100%;
  max-width: 400px;
  box-shadow: 0 4px 24px rgba(30,58,138,0.08);
}

.brand {
  text-align: center;
  margin-bottom: 32px;
}

.brand-icon {
  width: 56px; height: 56px;
  background: var(--accent);
  border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
  font-size: 26px;
  margin: 0 auto 12px;
}

.brand-name {
  font-size: 22px;
  font-weight: bold;
  color: var(--accent);
}

.brand-sub {
  font-size: 12px;
  color: var(--muted);
  letter-spacing: 0.08em;
  text-transform: uppercase;
  margin-top: 2px;
}

h2 {
  font-size: 20px;
  font-weight: bold;
  color: var(--nav);
  margin-bottom: 6px;
}

.page-sub {
  font-size: 13px;
  color: var(--muted);
  margin-bottom: 24px;
}

.form-group { margin-bottom: 18px; }

label {
  display: block;
  font-size: 13px;
  color: var(--nav);
  margin-bottom: 6px;
  font-weight: bold;
}

input {
  width: 100%;
  padding: 12px 14px;
  border: 1px solid var(--border);
  border-radius: 7px;
  font-size: 15px;
  font-family: Georgia, serif;
  color: var(--nav);
  background: var(--surface);
  outline: none;
  transition: border-color .15s;
}

input:focus { border-color: var(--accent); background: var(--faint); }

.btn {
  width: 100%;
  padding: 13px;
  background: var(--accent);
  color: white;
  border: none;
  border-radius: 7px;
  font-size: 16px;
  font-family: Georgia, serif;
  font-weight: bold;
  cursor: pointer;
  margin-top: 4px;
}

.btn:hover { background: var(--nav); }

.alert-err {
  padding: 12px 14px;
  border-radius: 7px;
  font-size: 13px;
  margin-bottom: 18px;
  background: var(--d-bg);
  color: var(--danger);
  border: 1px solid #fca5a5;
}

.bottom-link {
  text-align: center;
  font-size: 13px;
  color: var(--muted);
  margin-top: 20px;
  padding-top: 18px;
  border-top: 1px solid var(--border);
}

.bottom-link a {
  color: var(--accent);
  text-decoration: none;
  font-weight: bold;
}

.bottom-link a:hover { text-decoration: underline; }
</style>
</head>
<body>

<div class="card">

  <div class="brand">
    <div class="brand-icon">🌐</div>
    <div class="brand-name">SupportOS</div>
    <div class="brand-sub">Internet Monitoring System</div>
  </div>

  <h2>Welcome Back</h2>
  <p class="page-sub">Log in to monitor your network</p>

  <?php if($error): ?>
    <div class="alert-err">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="login.php">

    <div class="form-group">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" placeholder="Enter your username"
             value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
    </div>

    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" placeholder="Enter your password" required>
    </div>

    <button type="submit" class="btn">Log In</button>

    <div style="text-align:right;margin-top:10px">
      <a href="forgotpassword.php" style="font-size:12px;color:var(--muted);text-decoration:none">
        Forgot your password?
      </a>
    </div>

  </form>

  <div class="bottom-link">
    Don't have an account? <a href="signup.php">Sign up here &rarr;</a>
  </div>

</div>

</body>
</html>