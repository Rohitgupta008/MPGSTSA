<?php
require __DIR__ . '/../app/bootstrap.php';
if (current_member()) redirect('index.php');

$error = isset($_GET['expired']) ? t('The page had expired. Please try again.', 'पृष्ठ की अवधि समाप्त हो गई थी। कृपया पुनः प्रयास करें।') : null;
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
    $error = request_code($email, 'login');
    if (!$error) redirect('verify.php');
}
page_top(t('Member login', 'सदस्य लॉगिन'));
show_error($error);
?>
<p><?= t('Enter the email address registered with the association. We will send a login code to it. There is no password.', 'संघ में पंजीकृत अपना ईमेल पता दर्ज करें। हम उस पर लॉगिन कोड भेजेंगे। पासवर्ड की आवश्यकता नहीं है।') ?></p>
<form method="post" action="login.php">
  <?= csrf_field() ?>
  <label for="email"><?= t('Email address', 'ईमेल पता') ?></label>
  <input id="email" name="email" type="email" autocomplete="email" maxlength="190" required autofocus value="<?= h($email) ?>">
  <button><?= t('Send login code', 'लॉगिन कोड भेजें') ?></button>
</form>
<p class="small"><?= t('Applied for membership?', 'सदस्यता हेतु आवेदन किया है?') ?> <a href="apply.php?status=1"><?= t('Check application status', 'आवेदन की स्थिति देखें') ?></a></p>
<p class="small"><?= t('Not a member yet?', 'अभी सदस्य नहीं हैं?') ?> <a href="<?= SITE_URL ?>join/"><?= t('How to join', 'सदस्य कैसे बनें') ?></a></p>
<?php page_end();
