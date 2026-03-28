<?php
session_start();

$conn = mysqli_connect("localhost","root","","it_support");
if(!$conn){ die("Database connection failed"); }

$error   = '';
$success = '';
$step    = isset($_POST['step']) ? $_POST['step'] : '1';

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    // Step 1 — verify username + email
    if($step === '1'){
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email']    ?? '');

        if(empty($username) || empty($email)){
            $error = 'Please fill in both fields.';
        } else {
            $sql  = "SELECT * FROM users WHERE username='".mysqli_real_escape_string($conn,$username)."' AND email='".mysqli_real_escape_string($conn,$email)."' LIMIT 1";
            $res  = mysqli_query($conn,$sql);
            $user = $res ? mysqli_fetch_assoc($res) : null;

            if($user){
                $_SESSION['reset_user_id'] = $user['id'];
                $step = '2';
            } else {
                $error = 'No account found with that username and email.';
            }
        }
    }

    // Step 2 — set new password
    elseif($step === '2'){
        $new_pass = trim($_POST['new_password'] ?? '');
        $confirm  = trim($_POST['confirm']      ?? '');

        if(empty($new_pass) || empty($confirm)){
            $error = 'Please fill in both fields.'; $step = '2';
        } elseif($new_pass !== $confirm){
            $error = 'Passwords do not match.'; $step = '2';
        } elseif(strlen($new_pass) < 6){
            $error = 'Password must be at least 6 characters.'; $step = '2';
        } elseif(!isset($_SESSION['reset_user_id'])){
            $error = 'Session expired. Please start again.'; $step = '1';
        } else {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            $uid    = intval($_SESSION['reset_user_id']);
            mysqli_query($conn,"UPDATE users SET password='$hashed' WHERE id=$uid");
            unset($_SESSION['reset_user_id']);
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SupportOS — Forgot Password</title>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
  --bg:      #eff6ff;
  --surface: #ffffff;
  --border:  #bfdbfe;
  --faint:   #dbeafe;
  --accent:  #1d4ed8;
  --nav:     #1e3a8a;
  --muted:   #2563eb;
  --danger:  #b91c1c;
  --d-bg:    #fee2e2;
  --success: #15803d;
  --s-bg:    #dcfce7;
}

body {
  font-family: Georgia, 'Times New Roman', serif;
  background: var(--bg);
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
  margin-bottom: 28px;
}

.brand-icon {
  width: 56px; height: 56px;
  background: var(--accent);
  border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
  font-size: 26px;
  margin: 0 auto 12px;
}

.brand-name { font-size: 22px; font-weight: bold; color: var(--accent); }
.brand-sub  { font-size: 12px; color: var(--muted); letter-spacing: 0.08em; text-transform: uppercase; margin-top: 2px; }

h2         { font-size: 20px; font-weight: bold; color: var(--nav); margin-bottom: 6px; }
.page-sub  { font-size: 13px; color: var(--muted); margin-bottom: 24px; }

/* STEPS */
.steps {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 24px;
}
.step-dot {
  width: 28px; height: 28px;
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: bold;
  border: 2px solid var(--border);
  color: var(--muted);
  flex-shrink: 0;
}
.step-dot.active  { background: var(--accent); border-color: var(--accent); color: white; }
.step-dot.done    { background: var(--success); border-color: var(--success); color: white; }
.step-line        { flex: 1; height: 2px; background: var(--border); }
.step-line.done   { background: var(--success); }
.step-label       { font-size: 11px; color: var(--muted); text-align: center; margin-top: 2px; }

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
.bottom-link a { color: var(--accent); text-decoration: none; font-weight: bold; }
.bottom-link a:hover { text-decoration: underline; }
</style>
</head>
<body>

<div class="card">

  <div class="brand">
    <div class="brand-icon">🔑</div>
    <div class="brand-name">SupportOS</div>
    <div class="brand-sub">Password Reset</div>
  </div>

  <?php if($success): ?>

    <!-- SUCCESS STATE -->
    <div class="alert alert-success" style="text-align:center;padding:20px">
      <div style="font-size:32px;margin-bottom:10px">✔</div>
      <div style="font-size:16px;font-weight:bold;margin-bottom:6px">Password Reset!</div>
      <div style="font-size:13px">Your password has been updated successfully.</div>
    </div>
    <a href="login.php" class="btn" style="display:block;text-align:center;text-decoration:none">
      Go to Login &rarr;
    </a>

  <?php else: ?>

    <!-- STEP INDICATORS -->
    <div class="steps">
      <div>
        <div class="step-dot <?= $step=='1'?'active':'done' ?>">
          <?= $step=='1' ? '1' : '✔' ?>
        </div>
      </div>
      <div class="step-line <?= $step=='2'?'done':'' ?>"></div>
      <div>
        <div class="step-dot <?= $step=='2'?'active':'' ?>">2</div>
      </div>
    </div>

    <?php if($error): ?>
      <div class="alert alert-err">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if($step === '1'): ?>

      <!-- STEP 1: Verify identity -->
      <h2>Verify Your Account</h2>
      <p class="page-sub">Enter your username and the email address on your account</p>

      <form method="POST" action="http://localhost/forgotpassword.php">
        <input type="hidden" name="step" value="1">

        <div class="form-group">
          <label for="username">Username</label>
          <input type="text" id="username" name="username"
                 placeholder="Enter your username"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
        </div>

        <div class="form-group">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email"
                 placeholder="Enter your email address"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>

        <button type="submit" class="btn">Verify &rarr;</button>
      </form>

    <?php elseif($step === '2'): ?>

      <!-- STEP 2: Set new password -->
      <h2>Set New Password</h2>
      <p class="page-sub">Account verified! Choose a new password below</p>

      <form method="POST" action="http://localhost/forgotpassword.php">
        <input type="hidden" name="step" value="2">

        <div class="form-group">
          <label for="new_password">New Password
            <button type="button" onclick="suggestPassword()" style="margin-left:10px;padding:3px 10px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:5px;font-size:11px;color:#1d4ed8;cursor:pointer;font-family:Georgia,serif">
              🔑 Suggest Strong Password
            </button>
          </label>
          <input type="text" id="new_password" name="new_password"
                 placeholder="Min. 6 characters" required autofocus oninput="checkStrength(this.value)">
          <div id="strength-bar" style="height:5px;border-radius:3px;margin-top:6px;background:#e2e8f0">
            <div id="strength-fill" style="height:100%;border-radius:3px;width:0%;transition:all .3s"></div>
          </div>
          <div id="strength-text" style="font-size:11px;margin-top:4px;color:#64748b"></div>
        </div>

        <div class="form-group">
          <label for="confirm">Confirm New Password</label>
          <input type="text" id="confirm" name="confirm"
                 placeholder="Repeat new password" required oninput="checkMatch()">
          <div id="match-text" style="font-size:11px;margin-top:4px"></div>
        </div>

        <button type="submit" class="btn">Reset Password</button>

        <script>
        function suggestPassword(){
          var chars = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
          var syms  = '!@#$%&*';
          var pass  = '';
          for(var i=0;i<8;i++) pass += chars[Math.floor(Math.random()*chars.length)];
          pass += syms[Math.floor(Math.random()*syms.length)];
          pass += Math.floor(Math.random()*90+10);
          pass = pass.split('').sort(function(){return Math.random()-.5}).join('');
          document.getElementById('new_password').value = pass;
          document.getElementById('confirm').value      = pass;
          checkStrength(pass);
          document.getElementById('match-text').textContent = '✅ Passwords match';
          document.getElementById('match-text').style.color = '#15803d';
        }
        function checkStrength(val){
          var score = 0;
          if(val.length>=8)  score++;
          if(val.length>=12) score++;
          if(/[A-Z]/.test(val)) score++;
          if(/[0-9]/.test(val)) score++;
          if(/[^A-Za-z0-9]/.test(val)) score++;
          var colors=['#e2e8f0','#b91c1c','#b45309','#ca8a04','#15803d','#15803d'];
          var labels=['','Very Weak','Weak','Fair','Strong','Very Strong'];
          var widths=['0%','20%','40%','60%','80%','100%'];
          document.getElementById('strength-fill').style.width=widths[score];
          document.getElementById('strength-fill').style.background=colors[score];
          document.getElementById('strength-text').textContent=score>0?'Strength: '+labels[score]:'';
          document.getElementById('strength-text').style.color=colors[score];
        }
        function checkMatch(){
          var p=document.getElementById('new_password').value;
          var c=document.getElementById('confirm').value;
          var el=document.getElementById('match-text');
          if(c.length===0){el.textContent='';return;}
          if(p===c){el.textContent='✅ Passwords match';el.style.color='#15803d';}
          else     {el.textContent='❌ Passwords do not match';el.style.color='#b91c1c';}
        }
        </script>
      </form>

    <?php endif; ?>

  <?php endif; ?>

  <div class="bottom-link">
    <a href="login.php">&larr; Back to Login</a>
  </div>

</div>

</body>
</html>