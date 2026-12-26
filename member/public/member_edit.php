<?php
// Adds a member, corrects the details, sets the position, and removes or restores access.
require __DIR__ . '/../app/bootstrap.php';
$me = require_member(...ADMINISTRATORS);
$old = isset($_GET['id']) ? (member_by_id((int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)) ?? not_allowed()) : null;
$here = 'member_edit.php' . ($old ? "?id={$old['id']}" : '');
$self = $old && (int) $old['id'] === (int) $me['id'];
$active = !$old || $old['status'] === 'active';
$input = $old ?? array_fill_keys(array_keys(member_fields()), '');
$position = $old ? position_of($old) : 'member';
$error = $holder = null;
$note = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $post = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    if ($old && in_array($post('action'), ['remove', 'restore'], true)) {
        $note = $post('note');
        $error = set_access($me, $old, $post('action') === 'restore', $note);
        if (!$error) redirect("$here&saved=1");
    } else {
        [$id, $error, $holder] = save_member($me, $old, $_POST, $post('position') ?: $position, $post('version'), $post('replace') === $post('position'));
        if (!$error && !$holder) redirect("member_edit.php?id=$id&saved=1");
        $now = $old ? member_by_id((int) $old['id']) : null;
        if ($now && !hash_equals(member_version($now), $post('version'))) [$old, $input, $position] = [$now, $now, position_of($now)];
        else {
            foreach (member_fields() as $k => $_) $input[$k] = isset($_POST[$k]) ? $post($k) : $input[$k];
            if (isset(positions()[$post('position')])) $position = $post('position');
        }
    }
}
page_top($old ? $old['name'] : t('Add a member', 'सदस्य जोड़ें'), true);
if (isset($_GET['saved']) && !$error && !$holder): ?><p class="ok" role="status"><?= t('Saved.', 'सुरक्षित हुआ।') ?></p><?php endif;
show_error($error);
if (!$active): ?><p class="error"><?= t('Access is removed. This person cannot log in.', 'पहुँच हटाई गई है। यह व्यक्ति लॉगिन नहीं कर सकता।') ?></p><?php endif;
if ($self): ?><p><?= t('This is you. Your own email, position and access can only be changed by the other administrator, so that nobody is locked out by mistake.', 'यह आप हैं। आपका ईमेल, पद एवं पहुँच केवल दूसरे प्रशासक बदल सकते हैं, ताकि भूल से कोई बाहर न हो जाए।') ?></p><?php endif ?>
<form method="post" action="<?= $here ?>">
  <?= csrf_field() ?>
<?php if ($old): ?>  <input type="hidden" name="version" value="<?= member_version($old) ?>"><?php endif ?>
<?php if ($holder): $label = positions()[$position][0] ?>
  <div class="error" role="alert"><?= t("$label is now ", "वर्तमान {$label}: ") . '<b>' . h($holder) . '</b>. ' . t('Saving will make them an ordinary member.', 'सुरक्षित करने पर वे सामान्य सदस्य हो जाएँगे।') ?>
  <label class="tick"><input type="checkbox" name="replace" value="<?= $position ?>" required> <?= t('Yes, replace them', 'हाँ, उनके स्थान पर नियुक्त करें') ?></label></div>
<?php endif ?>
<?php foreach (member_fields() as $k => [$label, $max]): $must = in_array($k, ['member_no', 'name', 'email'], true) ?>
  <label for="<?= $k ?>"><?= $label ?></label>
<?php if ($self && $k === 'email'): ?>  <p class="fixed" id="email"><?= h($old['email']) ?></p>
<?php else: ?>  <input id="<?= $k ?>" name="<?= $k ?>"<?= $k === 'email' ? ' type="email"' : '' ?> autocomplete="off" maxlength="<?= $max ?>"<?= $must ? ' required' : '' ?> value="<?= h($input[$k]) ?>">
<?php endif; endforeach ?>
<?php if (!$self && $active): ?>
  <label for="position"><?= t('Position', 'पद') ?></label>
  <select id="position" name="position" aria-describedby="about-position">
<?php foreach (positions() as $k => [$label]): ?>
    <option value="<?= $k ?>"<?= $position === $k ? ' selected' : '' ?>><?= $label ?></option>
<?php endforeach ?>
  </select>
  <p class="small" id="about-position"><?= t('Everyone except an ordinary Member can read grievances. The Treasurer confirms payments. The General Secretary and the President also manage members and documents.', 'सामान्य सदस्य के अतिरिक्त सभी शिकायतें पढ़ सकते हैं। कोषाध्यक्ष भुगतान की पुष्टि करते हैं। महासचिव एवं अध्यक्ष सदस्यों व दस्तावेज़ों का प्रबंधन भी करते हैं।') ?></p>
<?php endif ?>
  <button><?= t('Save', 'सुरक्षित करें') ?></button>
</form>
<?php if ($old && !$self): ?>
<details<?= $note !== '' || (($_POST['action'] ?? '') !== '' && $error) ? ' open' : '' ?>><summary><?= $active ? t('Remove access', 'पहुँच हटाएँ') : t('Restore access', 'पहुँच बहाल करें') ?></summary>
<form method="post" action="<?= $here ?>">
  <?= csrf_field() ?>
  <p><?= $active ? t('They will not be able to log in, and will lose any office. You can restore access later. Nothing is deleted.', 'वे लॉगिन नहीं कर सकेंगे तथा उनका पद भी हट जाएगा। पहुँच बाद में बहाल की जा सकती है। कुछ भी हटाया नहीं जाता।') : t('They will be able to log in again, as an ordinary member.', 'वे सामान्य सदस्य के रूप में पुनः लॉगिन कर सकेंगे।') ?></p>
  <label for="note"><?= t('Reason, kept in the history', 'कारण, इतिहास में रखा जाएगा') ?></label>
  <input id="note" name="note" maxlength="500" required value="<?= h($note) ?>">
  <button class="<?= $active ? 'danger' : 'done' ?>" name="action" value="<?= $active ? 'remove' : 'restore' ?>"><?= $active ? t('Remove access', 'पहुँच हटाएँ') : t('Restore access', 'पहुँच बहाल करें') ?></button>
</form></details>
<?php endif;
if ($old): ?>
<h2><?= t('History', 'इतिहास') ?></h2>
<?php if ($log = member_history((int) $old['id'])): ?><ul class="log"><?php foreach ($log as $l): ?><li><?= describe_change($l) ?><small><?= h($l['by_name']) ?>, <?= date('d-m-Y H:i', strtotime($l['created_at'])) ?></small></li><?php endforeach ?></ul>
<?php else: ?><p><?= t('No changes yet.', 'अभी कोई परिवर्तन नहीं।') ?></p><?php endif; endif ?>
<p><a href="members.php">← <?= t('All members', 'सभी सदस्य') ?></a></p>
<?php page_end();
