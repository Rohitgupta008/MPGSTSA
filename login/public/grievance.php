<?php
require __DIR__ . '/../app/bootstrap.php';
$m = require_member();
$g = grievance_for($m, (int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)) ?? not_allowed();
$replier = in_array($m['role'], REPLIERS, true);
$own = (int) $g['member_id'] === (int) $m['id'];
$here = "grievance.php?id={$g['id']}";
$input = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim(str_replace("\r\n", "\n", $_POST[$k])) : '';
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $error = $own ? write_again($m, $g, $input('body')) : reply($m, $g, $input('status'), $input('body'));
    if (!$error) redirect("$here&saved=1");
}
$messages = query('SELECT x.*, m.name FROM grievance_messages x JOIN members m ON m.id = x.member_id WHERE grievance_id = ? ORDER BY x.id', [$g['id']])->fetchAll();
$closed = $g['status'] === 'closed';

page_top($g['subject'], true);
if (isset($_GET['sent'])) echo '<p class="ok" role="status">' . t('Sent. Its number is ', 'भेज दिया गया। इसका क्रमांक है ') . grievance_no($g) . '.</p>';
if (isset($_GET['saved'])) echo '<p class="ok" role="status">' . t('Sent.', 'भेज दिया गया।') . '</p>';
show_error($error); ?>
<p><?= status_chip($g['status']) ?> <?= grievance_no($g) ?> · <?= kinds()[$g['kind']] ?> · <?= topics()[$g['topic']] ?? '' ?></p>
<?php if (!$own): ?><p><?= t('From', 'प्रेषक') ?> <b><?= h($g['name']) ?></b>, <?= h($g['designation']) ?>, <?= h($g['posting']) ?> (<?= h($g['member_no']) ?>)</p><?php endif ?>
<?php foreach ($messages as $x): ?>
<article class="message<?= $x['author'] === 'sender' ? '' : ' reply' ?>">
  <p class="by"><b><?= h($x['name']) ?></b><?= $x['author'] === 'sender' ? '' : ', ' . role_names()[$x['author']] ?> · <?= date('d-m-Y, H:i', strtotime($x['created_at'])) ?><?= $x['new_status'] ? ' · ' . statuses()[$x['new_status']] : '' ?></p>
<?php if ($x['body'] !== ''): ?>  <p><?= nl2br(h($x['body'])) ?></p><?php endif ?>
</article>
<?php endforeach ?>
<?php if ($own || $replier): ?>
<form method="post" action="<?= $here ?>">
  <?= csrf_field() ?>
<?php if ($own): ?>
  <label for="body"><?= $closed ? t('Not settled? Write here to open it again', 'समाधान नहीं हुआ? पुनः खोलने हेतु यहाँ लिखें') : t('Add something', 'कुछ जोड़ें') ?></label>
  <textarea id="body" name="body" rows="4" maxlength="<?= MESSAGE_LENGTH ?>" required><?= h($input('body')) ?></textarea>
  <button class="line"><?= t('Send', 'भेजें') ?></button>
<?php else: ?>
  <label for="body"><?= t('Reply, which the member will see', 'उत्तर, जो सदस्य को दिखेगा') ?></label>
  <textarea id="body" name="body" rows="5" maxlength="<?= MESSAGE_LENGTH ?>"><?= h($input('body')) ?></textarea>
  <p class="small"><?= t('A reply is needed to close it.', 'पूर्ण करने हेतु उत्तर आवश्यक है।') ?></p>
  <div class="two">
    <button name="status" value="in_progress"><?= t('Send, in progress', 'भेजें, प्रगति पर') ?></button>
    <button class="done" name="status" value="closed"><?= t('Send and close', 'भेजें और पूर्ण करें') ?></button>
  </div>
<?php endif ?>
</form>
<?php else: ?>
<p class="small"><?= t('You can read this as a core member. The General Secretary or the President replies.', 'आप इसे कोर सदस्य के रूप में पढ़ सकते हैं। उत्तर महासचिव या अध्यक्ष देंगे।') ?></p>
<?php endif ?>
<p><a href="grievances.php">← <?= t('Back to the list', 'सूची पर वापस') ?></a></p>
<?php page_end();
