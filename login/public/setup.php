<?php
// Used once on the hosting: checks the settings, creates the tables and adds the first administrator.
// It closes itself as soon as there is a member, and never opens without the SETUP_CODE from the settings file.
require __DIR__ . '/../app/bootstrap.php';

function closed(): never { http_response_code(404); exit('Not found'); }

function has_members(): bool
{
    try { return (bool) query('SELECT 1 FROM members LIMIT 1')->fetch(); }
    catch (RuntimeException) { return false; }  // no settings, database or tables yet, which the checks explain
}

/** What the hosting must have => [name, result: ok, warn or bad, what to do]. */
function checks(): array
{
    $list = [];
    $add = function (string $name, bool $ok, string $help, bool $must = true) use (&$list) { $list[] = [$name, $ok ? 'ok' : ($must ? 'bad' : 'warn'), $ok ? '' : $help]; };
    $add('PHP ' . PHP_VERSION, PHP_VERSION_ID >= 80200, 'Choose PHP 8.3 in the control panel.');
    $missing = array_filter(['pdo_mysql', 'mbstring', 'fileinfo', 'openssl'], fn($x) => !extension_loaded($x));
    $add('PHP extensions', !$missing, 'Turn on: ' . implode(', ', $missing));
    $add('Secure address (https)', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'Turn on the SSL certificate for members.mpgstsa.org first.');
    $limits = [ini_get('upload_max_filesize'), ini_get('post_max_size')];
    $add('File uploads', ini_parse_quantity($limits[0]) >= 10 << 20 && ini_parse_quantity($limits[1]) >= 12 << 20, "The limits are $limits[0] and $limits[1]. In the PHP settings, set upload_max_filesize to 10M and post_max_size to 12M.");
    $add('Private storage folder', is_dir(STORAGE . '/sessions') && is_writable(STORAGE) && is_writable(STORAGE . '/sessions'), 'The website cannot write in members/storage. Create that folder, or allow writing in it.');
    $add('Fast email sending', (bool) quick_finish(), 'PHP cannot answer before sending an email. Tell Claude before going live.', false);
    $add('Visitor addresses', (bool) filter_var($_SERVER['REMOTE_ADDR'], FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE), 'The server hides the real internet address of visitors, so the limit on codes would count everyone together. Tell Claude before going live.', false);
    foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'SMTP_HOST', 'SMTP_PORT', 'SMTP_USER', 'SMTP_PASS', 'APP_KEY'] as $k) {
        try { config($k); } catch (RuntimeException) { $empty[] = $k; }
    }
    $add('Settings file', empty($empty), 'Fill in ' . implode(', ', $empty ?? []) . ' in members/app/config.local.php.');
    if (empty($empty)) {
        try { $name = 'Database ' . query('SELECT VERSION()')->fetchColumn(); $why = ''; }
        catch (PDOException $e) { $name = 'Database'; $why = $e->getMessage(); }
        $add($name, $why === '', "Check the database settings in members/app/config.local.php. The server said: $why");
    }
    return $list;
}

function create_tables(): void
{
    $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents(__DIR__ . '/../schema.sql'));
    foreach (explode(';', str_replace('CREATE TABLE ', 'CREATE TABLE IF NOT EXISTS ', $sql)) as $one) if (trim($one) !== '') db()->exec($one);
}

try { $setup_code = config('SETUP_CODE'); } catch (RuntimeException) { closed(); }
if (strlen($setup_code) < 20 || has_members()) closed();

$fields = ['name' => 'Name', 'email' => 'Email', 'member_no' => 'Member number', 'designation' => 'Designation', 'posting' => 'Posting'];
$offices = ['president' => 'President', 'general_secretary' => 'General Secretary'];
$v = array_fill_keys(array_keys($fields), '');
$office = '';
$error = null;
$list = [];
$done = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($v as $k => $_) $v[$k] = is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    $office = is_string($_POST['office'] ?? null) ? $_POST['office'] : '';
    if (!hash_equals($setup_code, trim(is_string($_POST['setup_code'] ?? null) ? $_POST['setup_code'] : ''))) {
        $error = 'That is not the SETUP_CODE in members/app/config.local.php.';
    } else {
        $list = checks();
        if (in_array('bad', array_column($list, 1), true)) {
            $error = 'Please put right the points marked below, then try again.';
        } else {
            create_tables();
            query('SELECT GET_LOCK(?, 10)', ['setup'])->fetchAll();
            if (has_members()) closed();
            [$v, $error] = check_member($v, 0);
            if (!$error && !isset($offices[$office])) $error = 'Please choose the office.';
            if (!$error) {
                try {
                    smtp_send([[$v['email'], 'Your MPGSTSA member login', "Dear {$v['name']},\n\nYou are the first administrator of the MPGSTSA member area. Log in with this email address at https://members.mpgstsa.org. There is no password; we send a code each time."]]);
                } catch (RuntimeException $e) { $error = 'The test email could not be sent, so nobody was added. Check the SMTP settings in members/app/config.local.php. ' . $e->getMessage(); }
            }
            if (!$error) {
                db()->beginTransaction();
                query('INSERT INTO members (member_no, name, email, designation, posting, role) VALUES (?, ?, ?, ?, ?, ?)', [$v['member_no'], $v['name'], $v['email'], $v['designation'], $v['posting'], $office]);
                $id = (int) db()->lastInsertId();
                log_member($id, $id, 'added', '', '', 'First administrator');
                log_member($id, $id, 'position', 'member', $office);
                db()->commit();
                $done = true;
            }
        }
    }
}

page_top($done ? 'The member area is ready' : 'Set up the member area', true);
if ($done) { ?>
<p class="ok">An email was sent to <b><?= h($v['email']) ?></b>. Check that it arrived, and whether it went to spam.</p>
<p>This setup page is now closed for good.</p>
<p><a class="button" href="login.php">Member login</a></p>
<?php }
if (!$done) show_error($error);
if ($list): ?>
<ul class="log">
<?php foreach ($list as [$name, $result, $help]): ?>
  <li><b><?= ['ok' => '✓', 'warn' => '!', 'bad' => '✗'][$result] ?></b> <?= h($name) ?><?php if ($help): ?><small><?= h($help) ?></small><?php endif ?></li>
<?php endforeach ?>
</ul>
<?php endif;
if (!$done): ?>
<p>This checks the settings and adds the first administrator, who can then add everyone else. It works only once.</p>
<form method="post" action="setup.php">
  <?= csrf_field() ?>
  <label for="setup_code">SETUP_CODE from members/app/config.local.php</label>
  <input id="setup_code" name="setup_code" type="password" autocomplete="off" required>
<?php foreach ($fields as $k => $label): ?>
  <label for="<?= $k ?>"><?= $label ?></label>
  <input id="<?= $k ?>" name="<?= $k ?>" type="<?= $k === 'email' ? 'email' : 'text' ?>" value="<?= h($v[$k]) ?>"<?= in_array($k, ['name', 'email', 'member_no'], true) ? ' required' : '' ?>>
<?php endforeach ?>
  <label for="office">Office</label>
  <select id="office" name="office" required>
    <option value="">Choose</option>
<?php foreach ($offices as $k => $label): ?>
    <option value="<?= $k ?>"<?= $office === $k ? ' selected' : '' ?>><?= $label ?></option>
<?php endforeach ?>
  </select>
  <button>Check and add</button>
</form>
<?php endif;
page_end();
