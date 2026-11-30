<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign in · AutoPOS</title>
  <link rel="stylesheet" href="bootstrap/css/font-awesome.min.css">
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; font-family: "Segoe UI", Inter, system-ui, -apple-system, Roboto, Arial, sans-serif; color: #0f172a;
           display: grid; grid-template-columns: 1.05fr 1fr; background: #fff; }
    .brand { position: relative; overflow: hidden; background: #0f172a; color: #e2e8f0; padding: 48px 56px; display: flex; flex-direction: column; justify-content: space-between; }
    .brand:before { content: ""; position: absolute; width: 620px; height: 620px; right: -220px; top: -180px; border-radius: 50%;
                    background: radial-gradient(closest-side, rgba(37,99,235,.55), rgba(37,99,235,0)); }
    .brand:after { content: ""; position: absolute; width: 520px; height: 520px; left: -200px; bottom: -220px; border-radius: 50%;
                   background: radial-gradient(closest-side, rgba(99,102,241,.35), rgba(99,102,241,0)); }
    .brand > * { position: relative; z-index: 1; }
    .logo { display: flex; align-items: center; gap: 12px; font-size: 20px; font-weight: 700; color: #fff; }
    .logo i { width: 40px; height: 40px; border-radius: 10px; display: grid; place-items: center; background: linear-gradient(135deg, #3b82f6, #6366f1); font-size: 19px; }
    .logo b { color: #60a5fa; }
    .pitch h2 { font-size: 34px; line-height: 1.2; margin: 0 0 14px; color: #fff; letter-spacing: -.02em; max-width: 440px; }
    .pitch p { color: #94a3b8; font-size: 15px; max-width: 420px; line-height: 1.6; margin: 0 0 28px; }
    .feats { list-style: none; padding: 0; margin: 0; display: grid; gap: 14px; }
    .feats li { display: flex; gap: 12px; align-items: center; color: #cbd5e1; font-size: 14px; }
    .feats i { width: 30px; height: 30px; border-radius: 8px; display: grid; place-items: center; background: rgba(148,163,184,.12); color: #60a5fa; }
    .copy { color: #64748b; font-size: 12px; }

    .panel { display: flex; align-items: center; justify-content: center; padding: 40px 24px; background: #f8fafc; }
    .card { width: 100%; max-width: 400px; }
    .card h1 { font-size: 26px; margin: 0 0 6px; letter-spacing: -.01em; }
    .card .lead { color: #64748b; margin: 0 0 28px; font-size: 14px; }
    label { display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px; }
    .field { position: relative; margin-bottom: 18px; }
    .field > i { position: absolute; left: 13px; top: 13px; color: #94a3b8; font-size: 15px; }
    input[type=email], input[type=password], input[type=text] { width: 100%; height: 44px; border: 1px solid #cbd5e1; border-radius: 10px; padding: 0 42px 0 40px;
           font-size: 14px; color: #0f172a; background: #fff; outline: none; transition: border-color .15s, box-shadow .15s; font-family: inherit; }
    input:focus { border-color: #2563eb; box-shadow: 0 0 0 4px rgba(37,99,235,.15); }
    .eye { position: absolute; right: 6px; top: 6px; width: 32px; height: 32px; border: 0; background: none; color: #94a3b8; cursor: pointer; border-radius: 8px; }
    .eye:hover { color: #334155; background: #f1f5f9; }
    .row { display: flex; justify-content: space-between; align-items: center; margin: -4px 0 22px; font-size: 13px; }
    .row label { margin: 0; font-weight: 500; display: flex; align-items: center; gap: 8px; cursor: pointer; }
    .row input { width: 16px; height: 16px; accent-color: #2563eb; }
    .row a { color: #2563eb; text-decoration: none; font-weight: 600; }
    .btn { width: 100%; height: 46px; border: 0; border-radius: 10px; background: #2563eb; color: #fff; font-size: 15px; font-weight: 600; cursor: pointer;
           display: flex; align-items: center; justify-content: center; gap: 8px; transition: background .15s, box-shadow .15s; font-family: inherit; }
    .btn:hover { background: #1d4ed8; } .btn:focus { outline: none; box-shadow: 0 0 0 4px rgba(37,99,235,.25); }
    .btn[disabled] { opacity: .7; cursor: wait; }
    .err { display: flex; gap: 10px; align-items: flex-start; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; border-radius: 10px;
           padding: 11px 14px; font-size: 13.5px; margin-bottom: 20px; }
    .foot { text-align: center; color: #94a3b8; font-size: 12px; margin-top: 28px; }
    @media (max-width: 900px) { body { grid-template-columns: 1fr; } .brand { display: none; } .panel { min-height: 100vh; } }
  </style>
</head>
<body>
  <aside class="brand">
    <div class="logo"><i class="fa fa-cogs"></i><span>Auto<b>POS</b></span></div>
    <div class="pitch">
      <h2>Run your auto parts business from one place.</h2>
      <p>Billing, purchasing, stock and accounts — fast at the counter, clear in the back office.</p>
      <ul class="feats">
        <li><i class="fa fa-bolt"></i> Quick sale &amp; purchase invoicing</li>
        <li><i class="fa fa-cubes"></i> Live stock levels with low-stock alerts</li>
        <li><i class="fa fa-book"></i> Customer &amp; vendor ledgers</li>
        <li><i class="fa fa-line-chart"></i> Profit, sales and expense reports</li>
      </ul>
    </div>
    <div class="copy">&copy; <?= date('Y') ?> Deu Tech · Leopardsoft Technologies</div>
  </aside>

  <main class="panel">
    <div class="card">
      <h1>Welcome back</h1>
      <p class="lead">Sign in to your account to continue.</p>

      <?php if (isset($_GET['error']) && $_GET['error'] === 'error'): ?>
        <div class="err" role="alert"><i class="fa fa-exclamation-circle" style="margin-top:2px"></i>
          <div><b>Incorrect email or password.</b><br>Please check your details and try again.</div></div>
      <?php endif; ?>

      <form action="loginNext" method="post" id="loginForm">
        <label for="userName">Email address</label>
        <div class="field"><i class="fa fa-envelope-o"></i>
          <input type="email" id="userName" name="userName" placeholder="you@example.com" autocomplete="username" required autofocus></div>

        <label for="password">Password</label>
        <div class="field"><i class="fa fa-lock"></i>
          <input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
          <button type="button" class="eye" id="eye" aria-label="Show password"><i class="fa fa-eye"></i></button></div>

        <div class="row">
          <label><input type="checkbox" id="remember"> Remember email</label>
          <a href="#" onclick="alert('Please contact your administrator to reset your password.');return false;">Forgot password?</a>
        </div>

        <button type="submit" class="btn" id="submitBtn"><i class="fa fa-sign-in"></i> Sign in</button>
      </form>
      <div class="foot">AutoPOS v2.0</div>
    </div>
  </main>

  <script>
    (function () {
      var email = document.getElementById('userName'), pwd = document.getElementById('password'), rem = document.getElementById('remember');
      try { var saved = localStorage.getItem('autopos_email'); if (saved) { email.value = saved; rem.checked = true; pwd.focus(); } } catch (e) {}
      document.getElementById('eye').onclick = function () {
        var show = pwd.type === 'password'; pwd.type = show ? 'text' : 'password';
        this.innerHTML = '<i class="fa fa-eye' + (show ? '-slash' : '') + '"></i>'; this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      };
      document.getElementById('loginForm').onsubmit = function () {
        try { rem.checked ? localStorage.setItem('autopos_email', email.value) : localStorage.removeItem('autopos_email'); } catch (e) {}
        var b = document.getElementById('submitBtn'); b.disabled = true; b.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Signing in…';
      };
    })();
  </script>
</body>
</html>
