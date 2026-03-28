<?php
session_start();

$conn = mysqli_connect("localhost","root","","it_support");
if(!$conn){ die("Database connection failed"); }

$error   = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $phone    = trim($_POST['phone']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm']  ?? '');
    $role     = 'user'; // default role for new signups

    // Validation
    if(empty($fullname) || empty($username) || empty($email) || empty($password) || empty($confirm)){
        $error = 'Please fill in all fields.';
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $error = 'Please enter a valid email address.';
    } elseif($password !== $confirm){
        $error = 'Passwords do not match.';
    } elseif(strlen($password) < 6){
        $error = 'Password must be at least 6 characters.';
    } else {
        // Check if username or email already exists
        $check = mysqli_query($conn,"SELECT id FROM users WHERE username='".mysqli_real_escape_string($conn,$username)."' OR email='".mysqli_real_escape_string($conn,$email)."'");
        if(mysqli_num_rows($check) > 0){
            $error = 'Username or email already exists. Please try another.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            // Add phone column if not exists
            @mysqli_query($conn,"ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(20) DEFAULT NULL");
            $sql    = "INSERT INTO users (fullname, username, email, phone, password, role, created_at)
                       VALUES ('".mysqli_real_escape_string($conn,$fullname)."',
                               '".mysqli_real_escape_string($conn,$username)."',
                               '".mysqli_real_escape_string($conn,$email)."',
                               '".mysqli_real_escape_string($conn,$phone)."',
                               '$hashed','$role', NOW())";
            if(mysqli_query($conn,$sql)){
                $success = 'Account created successfully! You can now log in.';
                // Send welcome email
                $to      = $email;
                $subject = 'Welcome to SupportOS!';
                $body    = "Hello $fullname,\n\nYour SupportOS account has been created successfully.\n\nUsername: $username\n\nYou will receive email alerts whenever your network has issues.\n\nSupportOS Internet Monitoring System";
                $headers = "From: noreply@supportos.local\r\nX-Mailer: PHP/".phpversion();
                @mail($to, $subject, $body, $headers);
                // Send welcome SMS if phone provided
                if(!empty($phone)){
                    $sms_msg = "Welcome to SupportOS, $fullname! Your account is ready. You will receive SMS alerts for network issues.";
                    // sendSMS($phone, $sms_msg); // Uncomment when AT API key is set
                }
            } else {
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SupportOS — Sign Up</title>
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
  --success: #15803d;
  --s-bg:    #dcfce7;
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
  max-width: 460px;
  box-shadow: 0 4px 24px rgba(30,58,138,0.08);
}

.brand {
  text-align: center;
  margin-bottom: 28px;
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

.form-group {
  margin-bottom: 18px;
}

label {
  display: block;
  font-size: 13px;
  color: var(--nav);
  margin-bottom: 6px;
  font-weight: bold;
}

input {
  width: 100%;
  padding: 11px 14px;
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
  margin-top: 6px;
}

.btn:hover { background: var(--nav); }

.alert {
  padding: 12px 14px;
  border-radius: 7px;
  font-size: 13px;
  margin-bottom: 18px;
}

.alert-err     { background: var(--d-bg); color: var(--danger); border: 1px solid #fca5a5; }
.alert-success { background: var(--s-bg); color: var(--success); border: 1px solid #86efac; }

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

.divider {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
}
</style>
</head>
<body>

<div class="card">

  <div class="brand">
    <div class="brand-name">SupportOS</div>
    <div class="brand-sub">Internet Monitoring System</div>
  </div>

  <h2>Create an Account</h2>
  <p class="page-sub">Fill in the details below to get started</p>

  <?php if($error): ?>
    <div class="alert alert-err">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <?php if($success): ?>
    <div class="alert alert-success">
      ✔ <?= htmlspecialchars($success) ?>
      <br><a href="login.php" style="color:var(--success);font-weight:bold">Click here to log in &rarr;</a>
    </div>
  <?php else: ?>

  <form method="POST" action="signup.php">

    <div class="divider">
      <div class="form-group" style="margin-bottom:0">
        <label for="fullname">Full Name</label>
        <input type="text" id="fullname" name="fullname" placeholder="Jane Doe"
               value="<?= htmlspecialchars($_POST['fullname'] ?? '') ?>" required>
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" placeholder="janedoe"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
      </div>
    </div>

    <div class="divider" style="margin-top:18px">
      <div class="form-group" style="margin-bottom:0">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" placeholder="jane@example.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label for="phone">Phone Number <span style="font-weight:normal;color:#64748b;font-size:11px">(for SMS alerts)</span></label>
        <input type="tel" id="phone" name="phone" placeholder="+254712345678"
               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
      </div>
    </div>

    <div class="form-group">
      <label for="password">Password
        <button type="button" onclick="suggestPassword()" style="margin-left:10px;padding:3px 10px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:5px;font-size:11px;color:#1d4ed8;cursor:pointer;font-family:Georgia,serif">
          🔑 Suggest Strong Password
        </button>
      </label>
      <input type="text" id="password" name="password" placeholder="Min. 6 characters" required oninput="checkStrength(this.value)">
      <div id="strength-bar" style="height:5px;border-radius:3px;margin-top:6px;background:#e2e8f0;transition:all .3s">
        <div id="strength-fill" style="height:100%;border-radius:3px;width:0%;transition:all .3s;background:#e2e8f0"></div>
      </div>
      <div id="strength-text" style="font-size:11px;margin-top:4px;color:#64748b"></div>
    </div>

    <div class="form-group">
      <label for="confirm">Confirm Password</label>
      <input type="text" id="confirm" name="confirm" placeholder="Repeat password" required oninput="checkMatch()">
      <div id="match-text" style="font-size:11px;margin-top:4px"></div>
    </div>

    <button type="submit" class="btn" style="margin-top:8px">Create Account</button>

    <script>
    function suggestPassword(){
      var chars  = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
      var syms   = '!@#$%&*';
      var pass   = '';
      for(var i=0;i<8;i++) pass += chars[Math.floor(Math.random()*chars.length)];
      pass += syms[Math.floor(Math.random()*syms.length)];
      pass += Math.floor(Math.random()*90+10);
      // Shuffle
      pass = pass.split('').sort(function(){return Math.random()-.5}).join('');
      document.getElementById('password').value = pass;
      document.getElementById('confirm').value  = pass;
      checkStrength(pass);
      document.getElementById('match-text').textContent = '✅ Passwords match';
      document.getElementById('match-text').style.color = '#15803d';
    }

    function checkStrength(val){
      var score = 0;
      if(val.length >= 8)  score++;
      if(val.length >= 12) score++;
      if(/[A-Z]/.test(val)) score++;
      if(/[0-9]/.test(val)) score++;
      if(/[^A-Za-z0-9]/.test(val)) score++;

      var colors = ['#e2e8f0','#b91c1c','#b45309','#ca8a04','#15803d','#15803d'];
      var labels = ['','Very Weak','Weak','Fair','Strong','Very Strong'];
      var widths = ['0%','20%','40%','60%','80%','100%'];

      document.getElementById('strength-fill').style.width  = widths[score];
      document.getElementById('strength-fill').style.background = colors[score];
      document.getElementById('strength-text').textContent  = score > 0 ? 'Strength: '+labels[score] : '';
      document.getElementById('strength-text').style.color  = colors[score];
    }

    function checkMatch(){
      var p = document.getElementById('password').value;
      var c = document.getElementById('confirm').value;
      var el = document.getElementById('match-text');
      if(c.length === 0){ el.textContent=''; return; }
      if(p === c){ el.textContent='✅ Passwords match'; el.style.color='#15803d'; }
      else        { el.textContent='❌ Passwords do not match'; el.style.color='#b91c1c'; }
    }
    </script>

  </form>

  <?php endif; ?>

  <div class="bottom-link">
    Already have an account? <a href="login.php">Log in here &rarr;</a>
  </div>

</div>

</body>
</html>