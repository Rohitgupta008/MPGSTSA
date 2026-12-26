<?php
require __DIR__ . '/../app/bootstrap.php';
$m = require_member('treasurer', 'general_secretary');
$treasurer = $m['role'] === 'treasurer';
$a = waiting_for($m['role'], (int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)) ?? not_allowed();

$error = null;
$input = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim(str_replace("\r\n", "\n", $_POST[$k])) : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $error = decide($m, $a, $input('action'), $input('note'), $input('member_no'));
    if (!$error) redirect('applications.php?done=1');
}

// The Treasurer sees only what is needed to find the payment.
$show = $treasurer ? ['name', 'designation', 'posting', 'payment_ref', 'payment_on'] : array_keys(form_fields());
$same_ref = query('SELECT COUNT(*) FROM applications WHERE payment_ref = ? AND id <> ?', [$a['payment_ref'], $a['id']])->fetchColumn();
$log = query('SELECT l.*, m.name FROM application_log l LEFT JOIN members m ON m.id = l.member_id WHERE application_id = ? ORDER BY l.id', [$a['id']])->fetchAll();
$actions = ['submitted' => t('Sent by the applicant', 'आवेदक द्वारा प्रेषित'), 'payment_confirmed' => t('Payment confirmed', 'भुगतान की पुष्टि'), 'returned' => t('Returned', 'लौटाया गया'), 'approved' => t('Approved', 'स्वीकृत')];

page_top(application_no($a) . ' · ' . $a['name'], true);
show_error($error);
if ($same_ref) show_error(t('Another application has the same payment reference. Please check carefully.', 'एक अन्य आवेदन में यही भुगतान संदर्भ है। कृपया सावधानी से जाँचें।'));
?>
<?php if (!$treasurer): ?>
<p><img class="photo" src="file.php?id=<?= $a['id'] ?>&amp;kind=photo" alt="<?= t('Photograph of the applicant', 'आवेदक का छायाचित्र') ?>"></p>
<p><a href="file.php?id=<?= $a['id'] ?>&amp;kind=id_card" target="_blank"><?= t('Open the identity card', 'पहचान-पत्र खोलें') ?></a></p>
<?php endif ?>
<dl class="stack">
<?php foreach (form_fields() as $key => [, $type, , $label]): if (in_array($key, $show, true)): ?>
  <dt><?= h($label) ?></dt><dd><?= $type === 'date' ? show_date($a[$key]) : nl2br(h($a[$key])) ?></dd>
<?php endif; endforeach ?>
<?php if (!$treasurer): ?><dt><?= t('Personal email', 'व्यक्तिगत ई-मेल') ?></dt><dd><?= h($a['email']) ?></dd><?php endif ?>
</dl>
<h2><?= t('History', 'इतिहास') ?></h2>
<ul><?php foreach ($log as $l): ?><li><?= date('d-m-Y', strtotime($l['created_at'])) ?>: <?= $actions[$l['action']] ?><?= $l['name'] ? ' (' . h($l['name']) . ')' : '' ?><?= $l['note'] !== '' ? '<br>' . nl2br(h($l['note'])) : '' ?></li><?php endforeach ?></ul>

<form method="post">
  <?= csrf_field() ?>
<?php if ($treasurer): ?>
  <p><?= t('Confirm only after finding ' . MEMBERSHIP_FEE . ' with this reference in the bank account.', 'बैंक खाते में इस संदर्भ से ' . MEMBERSHIP_FEE . ' मिलने पर ही पुष्टि करें।') ?></p>
  <button name="action" value="confirm"><?= t('Confirm payment', 'भुगतान की पुष्टि करें') ?></button>
<?php else: ?>
  <label for="member_no"><?= t('New member number', 'नया सदस्य क्रमांक') ?></label>
  <input id="member_no" name="member_no" maxlength="20" required value="<?= h($input('member_no')) ?>">
  <button name="action" value="approve"><?= t('Approve membership', 'सदस्यता स्वीकृत करें') ?></button>
<?php endif ?>
</form>
<details<?= $error && $input('action') === 'return' ? ' open' : '' ?>><summary><?= t('Return for correction', 'सुधार हेतु लौटाएँ') ?></summary>
<form method="post">
  <?= csrf_field() ?>
  <label for="note"><?= t('Reason, which the applicant will see', 'कारण, जो आवेदक को दिखेगा') ?></label>
  <textarea id="note" name="note" rows="3" maxlength="500" required><?= h($input('note')) ?></textarea>
  <button class="line" name="action" value="return"><?= t('Return to the applicant', 'आवेदक को लौटाएँ') ?></button>
</form></details>
<p><a href="applications.php">← <?= t('Back to the list', 'सूची पर वापस') ?></a></p>
<?php page_end();
