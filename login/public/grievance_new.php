<?php
require __DIR__ . '/../app/bootstrap.php';
$m = require_member();
$input = [];
foreach (['kind', 'topic', 'subject', 'body'] as $k) $input[$k] = is_string($_POST[$k] ?? null) ? trim(str_replace("\r\n", "\n", $_POST[$k])) : '';
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    [$id, $error] = send_grievance($m, ...$input);
    if (!$error) redirect("grievance.php?id=$id&sent=1");
}
page_top(t('Send a grievance or suggestion', 'शिकायत या सुझाव भेजें'), true);
show_error($error); ?>
<p><?= t('Your name is recorded and shown with it. Besides you, only the core members can read it: the office bearers, the Executive Council and the Cadre Council. The General Secretary or the President replies.', 'आपका नाम इसके साथ दर्ज होगा और दिखेगा। आपके अतिरिक्त केवल कोर सदस्य इसे पढ़ सकते हैं: पदाधिकारी, कार्यकारिणी एवं कैडर काउंसिल। उत्तर महासचिव या अध्यक्ष देंगे।') ?></p>
<form method="post" action="grievance_new.php">
  <?= csrf_field() ?>
  <fieldset><legend><?= t('This is a', 'यह है') ?></legend>
<?php foreach (kinds() as $k => $label): ?>
    <label class="tick"><input type="radio" name="kind" value="<?= $k ?>" required<?= $input['kind'] === $k ? ' checked' : '' ?>> <?= $label ?></label>
<?php endforeach ?>
  </fieldset>
  <label for="topic"><?= t('Topic', 'विषय') ?></label>
  <select id="topic" name="topic" required><option value=""><?= t('Choose', 'चुनें') ?></option>
<?php foreach (topics() as $k => $label): ?>
    <option value="<?= $k ?>"<?= $input['topic'] === $k ? ' selected' : '' ?>><?= $label ?></option>
<?php endforeach ?>
  </select>
  <label for="subject"><?= t('Short title', 'संक्षिप्त शीर्षक') ?></label>
  <input id="subject" name="subject" maxlength="150" required value="<?= h($input['subject']) ?>">
  <label for="body"><?= t('Details', 'विवरण') ?></label>
  <textarea id="body" name="body" rows="8" maxlength="<?= MESSAGE_LENGTH ?>" required><?= h($input['body']) ?></textarea>
  <button><?= t('Send', 'भेजें') ?></button>
</form>
<p><a href="grievances.php">← <?= t('Back to the list', 'सूची पर वापस') ?></a></p>
<?php page_end();
