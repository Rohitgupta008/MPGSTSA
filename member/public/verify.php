<?php
require __DIR__ . '/../app/bootstrap.php';
if (current_member()) redirect('index.php');
if (empty($_SESSION['code_id'])) redirect('login.php');

$applying = $_SESSION['code_purpose'] === 'apply';
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $next = $_SESSION['next'] ?? 'index.php';
    $error = verify_code(is_string($_POST['code'] ?? null) ? $_POST['code'] : '');
    if (!$error) redirect($applying ? 'apply.php' : $next);
}
page_top(t('Enter your code', 'अपना कोड दर्ज करें'));
show_error($error);
$email = '<b>' . h($_SESSION['code_email']) . '</b>';
?>
<p><?= $applying ? t("We have sent an email with a 6-digit code to $email. It works once, for 10 minutes. Check the spam folder too.", "हमने $email पर 6 अंकों के कोड सहित ईमेल भेजा है। यह एक बार, 10 मिनट तक काम करेगा। स्पैम फ़ोल्डर भी देखें।") : t("If $email is registered with the association, a 6-digit code has been sent to it. It works once, for 10 minutes. Check the spam folder too.", "यदि $email संघ में पंजीकृत है, तो उस पर 6 अंकों का कोड भेजा गया है। यह एक बार, 10 मिनट तक काम करेगा। स्पैम फ़ोल्डर भी देखें।") ?></p>
<form method="post" action="verify.php">
  <?= csrf_field() ?>
  <label for="code"><?= t('Login code', 'लॉगिन कोड') ?></label>
  <input id="code" name="code" class="code" inputmode="numeric" autocomplete="one-time-code" pattern="\s*(\d\s*){6}" title="<?= t('6 digits', '6 अंक') ?>" required autofocus>
  <button><?= $applying ? t('Continue', 'आगे बढ़ें') : t('Log in', 'लॉगिन करें') ?></button>
</form>
<p class="small"><a href="<?= $applying ? 'apply.php' : 'login.php' ?>"><?= t('Use another email or ask for a new code', 'दूसरा ईमेल दें या नया कोड माँगें') ?></a></p>
<?php if (!$applying): ?><p class="small"><?= t('Applied, but not approved yet? Login opens after approval.', 'आवेदन किया है, पर अभी स्वीकृत नहीं? लॉगिन स्वीकृति के बाद खुलेगा।') ?> <a href="apply.php?status=1"><?= t('Check application status', 'आवेदन की स्थिति देखें') ?></a></p><?php endif ?>
<?php page_end();
