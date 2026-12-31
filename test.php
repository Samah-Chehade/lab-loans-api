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
input,select{display:block;box-sizing:border-box;width:100%;height:44px;border:1px solid #8A94A8;border-radius:8px;padding:0 10px;font-size:16px}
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
<section><h2>Student</h2>
<label>Category<select id="category"><option value="">All</option><option value="1">Media</option><option value="2">Electronics</option><option value="3">Fabrication</option><option value="4">Robotics</option></select></label>
<label>Date<input id="date" type="date"></label>
<label>Pickup<input id="start" type="time" value="10:00"></label>
<label>Return<input id="end" type="time" value="12:00"></label>
<button type="button" id="search">Search</button><button type="button" id="mine">My loans</button>
<label>Item to book<select id="item"><option value="">Search first</option></select></label>
<button type="button" id="book">Book it</button></section>
<section><h2>Attendant</h2><button type="button" id="equipment">My equipment</button><button type="button" id="loans">Loans</button></section>
<section><h2>Admin</h2><button type="button" id="directory">Directory</button><button type="button" id="history">History</button><button type="button" id="charts">Charts</button></section>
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
  let result;
  try {
    result = await call(file, body);
    if (result.token) { token = result.token; result.token = '(saved, hidden)'; }
    $('out').textContent = JSON.stringify(result, null, 2);
  } catch (e) { $('out').textContent = 'No readable answer: ' + e.message; }
  scrollTo(0, 0);
  return result;
}
const captcha = () => ({ captcha_id: captchaId, captcha_answer: $('answer').value });
$('fresh').onclick = newCaptcha;
$('login').onclick = async () => { await show('login.php', { email: $('email').value, password: $('password').value, ...captcha() }); newCaptcha(); };
$('me').onclick = () => show('me.php');
$('logout').onclick = () => show('logout.php', {});
$('send').onclick = async () => { await show('request_code.php', { email: $('newEmail').value, ...captcha() }); newCaptcha(); };
$('register').onclick = () => show('register.php', { full_name: $('name').value, email: $('newEmail').value, code: $('code').value, password: $('newPassword').value });
const when = () => ({ date: $('date').value, start: $('start').value, end: $('end').value });
$('search').onclick = async () => {
  const result = await show('search.php?' + new URLSearchParams({ ...when(), category_id: $('category').value }));
  $('item').replaceChildren(...(result?.items ?? []).map(i => new Option(i.name + ', ' + i.units_left + ' left', i.id)));
};
$('book').onclick = () => show('request_loan.php', { equipment_id: $('item').value, ...when() });
$('mine').onclick = () => show('my_loans.php');
$('equipment').onclick = () => show('my_equipment.php');
$('loans').onclick = () => show('equipment_loans.php');
$('directory').onclick = () => show('directory.php');
$('history').onclick = () => show('history.php');
$('charts').onclick = () => show('charts.php');
newCaptcha();
</script></body></html>
