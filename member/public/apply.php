<?php
require __DIR__ . '/../app/bootstrap.php';
if (current_member()) redirect('index.php');
$email = current_applicant();
$title = t('Apply for membership', 'सदस्यता हेतु आवेदन');
$posted = $_SERVER['REQUEST_METHOD'] === 'POST';

// Step 1: check the email address, because it becomes the login.
if (!$email) {
    $checking = isset($_GET['status']);
    if ($checking) $title = t('Check application status', 'आवेदन की स्थिति देखें');
    $typed = '';
    $error = null;
    if ($posted) {
        check_csrf();
        $typed = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
        $error = request_code($typed, 'apply');
        if (!$error) redirect('verify.php');
    }
    page_top($title);
    show_error($error); ?>
<p><?= $checking ? t('Enter the email address you used in your application. We will send a code to it, and then show how your application is progressing.', 'वह ईमेल पता दर्ज करें जो आपने आवेदन में दिया था। हम उस पर कोड भेजेंगे, फिर आवेदन की स्थिति दिखाएँगे।') : t('Start with your personal email address. We will send a code to check it. You will use the same address to log in as a member, and to see how your application is progressing.', 'अपने व्यक्तिगत ईमेल पते से प्रारंभ करें। जाँच हेतु हम उस पर कोड भेजेंगे। सदस्य के रूप में लॉगिन करने तथा आवेदन की स्थिति देखने हेतु यही पता काम आएगा।') ?></p>
<form method="post" action="apply.php<?= $checking ? '?status=1' : '' ?>">
  <?= csrf_field() ?>
  <label for="email"><?= t('Personal email address', 'व्यक्तिगत ईमेल पता') ?></label>
  <input id="email" name="email" type="email" autocomplete="email" maxlength="190" required value="<?= h($typed) ?>">
  <button><?= t('Send code', 'कोड भेजें') ?></button>
</form>
<?php if (!$checking): ?>
<h2><?= t('Keep ready', 'तैयार रखें') ?></h2>
<ul>
  <li><?= t('Payment reference for the ' . MEMBERSHIP_FEE . ' membership fee', MEMBERSHIP_FEE . ' सदस्यता शुल्क का भुगतान संदर्भ') ?> (<a href="<?= SITE_URL ?>join/" target="_blank"><?= t('bank account', 'बैंक खाता') ?></a>)</li>
  <li><?= t('Departmental identity card', 'विभागीय पहचान-पत्र') ?></li>
  <li><?= t('Recent passport-size photograph', 'हाल का पासपोर्ट आकार का छायाचित्र') ?></li>
</ul>
<p class="small"><?= t('Already applied?', 'पहले आवेदन कर चुके हैं?') ?> <a href="apply.php?status=1"><?= t('Check application status', 'आवेदन की स्थिति देखें') ?></a></p>
<?php endif ?>
<p class="small"><?= t('Already a member?', 'पहले से सदस्य हैं?') ?> <a href="login.php"><?= t('Member login', 'सदस्य लॉगिन') ?></a></p>
<?php page_end();
    exit;
}

$a = application_by('email', $email);
$leave = fn(string $label): string => '<form method="post" action="logout.php">' . csrf_field() . '<button class="line">' . $label . '</button></form>';

// Step 3: already sent, so show how it is progressing.
if ($a && $a['status'] !== 'returned') {
    $approved = $a['status'] === 'approved';
    page_top(t('Application ', 'आवेदन ') . application_no($a));
    if ($a['status'] === 'rejected') { ?>
<div class="error"><b><?= t('Your application was not accepted. Reason:', 'आपका आवेदन स्वीकार नहीं किया गया। कारण:') ?></b><br><?= nl2br(h(last_reason($a))) ?></div>
<p><?= t('If you have a question about this or about the fee you paid, please contact the association.', 'इस संबंध में या जमा शुल्क के संबंध में प्रश्न हो तो कृपया संघ से संपर्क करें।') ?> <a href="<?= SITE_URL ?>contact/"><?= t('Contact', 'संपर्क') ?></a></p>
<?= $leave(t('Close', 'बंद करें')) ?>
<?php page_end();
        exit;
    } ?>
<ol class="steps">
  <li class="done"><?= t('Application received', 'आवेदन प्राप्त') ?></li>
  <li<?= $a['payment_confirmed'] ? ' class="done"' : '' ?>><?= t('Payment confirmed by the Treasurer', 'कोषाध्यक्ष द्वारा भुगतान की पुष्टि') ?></li>
  <li<?= $approved ? ' class="done"' : '' ?>><?= t('Membership approved by the General Secretary', 'महासचिव द्वारा सदस्यता की स्वीकृति') ?></li>
</ol>
<p><?= $approved ? t('You can now use Member login with this email address.', 'अब आप इस ईमेल पते से सदस्य लॉगिन कर सकते हैं।') : t('We will email you when it is approved, or if something needs correcting.', 'स्वीकृत होने पर या सुधार की आवश्यकता होने पर हम आपको ईमेल करेंगे।') ?></p>
<?= $leave(t('Close', 'बंद करें')) ?>
<?php page_end();
    exit;
}

// Step 2: the form.
$values = $a ?? [];
$errors = [];
$agreed = false;
if ($posted && !$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $errors['id_card'] = t('The files are too large. Each can be up to ' . MAX_FILE_MB . ' MB.', 'फ़ाइलें बहुत बड़ी हैं। प्रत्येक अधिकतम ' . MAX_FILE_MB . ' MB की हो सकती है।');
} elseif ($posted) {
    check_csrf();
    [$values, $errors] = check_form($_POST);
    [$files, $file_errors] = check_files($_FILES, !$a);
    $errors += $file_errors;
    $agreed = isset($_POST['agree']);
    if (!$agreed) $errors['agree'] = t('Please tick this to continue.', 'आगे बढ़ने हेतु कृपया इसे चुनें।');
    if (!$errors) {
        save_application($email, $a, $values, $files);
        redirect('apply.php');
    }
}
$reason = $a ? last_reason($a) : '';
$note = function (string $key) use ($errors): string {
    return isset($errors[$key]) ? '<span class="wrong" id="' . $key . '-error">' . h($errors[$key]) . '</span>' : '';
};
$about = fn(string $key): string => isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="' . $key . '-error"' : '';

page_top($title, true);
if ($errors) show_error(t('Please correct the points marked below. Files must be chosen again.', 'कृपया नीचे चिह्नित बिंदु सुधारें। फ़ाइलें पुनः चुननी होंगी।'));
if ($reason): ?>
<div class="error"><b><?= t('Your application was returned for correction:', 'आपका आवेदन सुधार हेतु लौटाया गया है:') ?></b><br><?= nl2br(h($reason)) ?></div>
<?php elseif (!$a): ?>
<p><?= t('No application has been sent with this email address yet. Fill in the form to apply.', 'इस ईमेल पते से अभी कोई आवेदन नहीं भेजा गया है। आवेदन हेतु फ़ॉर्म भरें।') ?></p>
<?php endif ?>
<form method="post" action="apply.php" enctype="multipart/form-data">
<?= csrf_field() ?>
<?php foreach (form_fields() as $key => [$no, $type, $max, $label]):
    if ($key === 'address'): ?>
<label>9. <?= t('Personal email', 'व्यक्तिगत ई-मेल') ?></label>
<p class="fixed"><?= h($email) ?></p>
<?php endif;
    if ($key === 'payment_ref'): ?>
<h2><?= t('Membership fee', 'सदस्यता शुल्क') ?></h2>
<p><?= t('Pay ' . MEMBERSHIP_FEE . ' by bank transfer, then enter the details here.', MEMBERSHIP_FEE . ' बैंक ट्रांसफ़र द्वारा जमा करें, फिर विवरण यहाँ दर्ज करें।') ?> <a href="<?= SITE_URL ?>join/" target="_blank"><?= t('Show the bank account', 'बैंक खाता देखें') ?></a></p>
<?php endif ?>
<label for="<?= $key ?>"><?= $no ? "$no. " : '' ?><?= h($label) ?></label>
<?= $note($key) ?>
<?php if ($type === 'textarea'): ?>
<textarea id="<?= $key ?>" name="<?= $key ?>" rows="3" maxlength="<?= $max ?>" required<?= $about($key) ?>><?= h($values[$key] ?? '') ?></textarea>
<?php else: ?>
<input id="<?= $key ?>" name="<?= $key ?>" type="<?= $type ?>"<?= $type === 'date' ? ' max="' . date('Y-m-d') . '"' : ' maxlength="' . $max . '"' ?> required<?= $about($key) ?> value="<?= h($values[$key] ?? '') ?>">
<?php endif;
endforeach ?>
<h2><?= t('Documents', 'दस्तावेज़') ?></h2>
<p><?= t('Up to ' . MAX_FILE_MB . ' MB each.', 'प्रत्येक अधिकतम ' . MAX_FILE_MB . ' MB।') ?><?= $a ? ' ' . t('Choose a file only if you want to replace the one you sent.', 'फ़ाइल तभी चुनें जब भेजी गई फ़ाइल बदलनी हो।') : '' ?></p>
<?php foreach (file_fields() as $key => [$label, $types]): ?>
<label for="<?= $key ?>"><?= h($label) ?></label>
<?= $note($key) ?>
<input id="<?= $key ?>" name="<?= $key ?>" type="file" data-max="<?= MAX_FILE_MB ?>" data-large="<?= t('This file is larger than ' . MAX_FILE_MB . ' MB. Please choose a smaller one.', 'यह फ़ाइल ' . MAX_FILE_MB . ' MB से बड़ी है। कृपया छोटी फ़ाइल चुनें।') ?>" accept=".<?= implode(',.', $types) ?><?= in_array('jpg', $types) ? ',.jpeg' : '' ?>"<?= $a ? '' : ' required' ?><?= $about($key) ?>>
<?php endforeach ?>
<label class="tick"><input type="checkbox" name="agree" required<?= $agreed ? ' checked' : '' ?>> <span><?= t('I request admission as a member of MPGSTSA. The particulars above are mine, and I agree to abide by the applicable Constitution and rules of the Association.', 'मैं MPGSTSA की सदस्यता प्रदान करने हेतु आवेदन प्रस्तुत करता/करती हूँ। उपरोक्त विवरण मेरे हैं तथा मैं संघ के लागू संविधान एवं नियमों का पालन करने हेतु सहमत हूँ।') ?></span></label>
<?= $note('agree') ?>
<button><?= t('Send application', 'आवेदन भेजें') ?></button>
</form>
<script src="apply.js"></script>
<?= $leave(t('Leave without sending', 'भेजे बिना बाहर जाएँ')) ?>
<?php page_end();
