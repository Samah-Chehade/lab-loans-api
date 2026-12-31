<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width">
<title>Lab Loans API test</title>
<style>
body{margin:0;background:#CFE8FA;color:#14213D;font:16px/1.5 system-ui,sans-serif}
main{max-width:420px;margin:auto;padding:24px 16px}
section{background:#fff;border-radius:14px;padding:18px;margin-bottom:16px}
h1{font-size:26px}h2{font-size:19px;margin:0 0 10px}
label{display:block;font-weight:600;font-size:14px;margin-bottom:10px}
input{display:block;box-sizing:border-box;width:100%;height:44px;border:1px solid #8A94A8;border-radius:8px;padding:0 10px;font-size:16px}
button{height:44px;border:0;border-radius:9px;background:#2368B0;color:#fff;font-weight:600;font-size:15px;padding:0 16px;margin:2px 4px 2px 0}
img{display:block;width:220px;height:80px;border-radius:8px;margin-bottom:8px}
pre{white-space:pre-wrap;overflow-wrap:anywhere;margin:0}
</style>
</head>
<body><main>
<h1>Lab Loans API test</h1>
<section><h2>Answer from the server</h2><pre id="out" aria-live="polite">Nothing yet.</pre></section>
<section><h2>CAPTCHA</h2>
<img id="pic" alt="CAPTCHA picture"><button type="button" id="fresh">New picture</button>
<label>Letters in the picture<input id="answer" autocomplete="off"></label></section>
<section><h2>Log in</h2>
<label>Email<input id="email" type="email" autocomplete="username"></label>
<label>Password<input id="password" type="password" autocomplete="current-password"></label>
<button type="button" id="login">Log in</button><button type="button" id="me">Who am I?</button><button type="button" id="logout">Log out</button></section>
<section><h2>Create account</h2>
<label>Full name<input id="name" autocomplete="name"></label>
<label>Email<input id="newEmail" type="email" autocomplete="email"></label>
<button type="button" id="send">Send code</button>
<label>Code from the email<input id="code" inputmode="numeric" autocomplete="one-time-code"></label>
<label>New password<input id="newPassword" type="password" autocomplete="new-password"></label>
<button type="button" id="register">Create account</button></section>
</main>
<script>
const $ = id => document.getElementById(id);
let captchaId = '', token = '';
async function call(file, body) {
  const options = { headers: { 'X-Session-Token': token } };
  if (body) { options.method = 'POST'; options.body = JSON.stringify(body); }
  const response = await fetch(file, options);
  return response.json();
}
async function newCaptcha() {
  const c = await call('captcha.php');
  if (c.error) { $('out').textContent = c.error; return; }
  captchaId = c.captcha_id;
  $('pic').src = 'data:image/png;base64,' + c.image_png_base64;
  $('answer').value = '';
}
async function show(file, body) {
  $('out').textContent = 'Please wait...';
  try {
    const result = await call(file, body);
    if (result.token) { token = result.token; result.token = '(saved, hidden)'; }
    $('out').textContent = JSON.stringify(result, null, 2);
  } catch (e) { $('out').textContent = 'No readable answer: ' + e.message; }
  scrollTo(0, 0);
}
const captcha = () => ({ captcha_id: captchaId, captcha_answer: $('answer').value });
$('fresh').onclick = newCaptcha;
$('login').onclick = async () => { await show('login.php', { email: $('email').value, password: $('password').value, ...captcha() }); newCaptcha(); };
$('me').onclick = () => show('me.php');
$('logout').onclick = () => show('logout.php', {});
$('send').onclick = async () => { await show('request_code.php', { email: $('newEmail').value, ...captcha() }); newCaptcha(); };
$('register').onclick = () => show('register.php', { full_name: $('name').value, email: $('newEmail').value, code: $('code').value, password: $('newPassword').value });
newCaptcha();
</script></body></html>
