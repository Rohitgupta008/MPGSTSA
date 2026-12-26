<?php
// Adds many existing members at once, pasted from Excel. Nothing is saved until the list has been checked on screen.
require __DIR__ . '/../app/bootstrap.php';
$me = require_member(...ADMINISTRATORS);
$text = '';
$rows = $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $text = is_string($_POST['rows'] ?? null) ? $_POST['rows'] : '';
    if (($_POST['action'] ?? '') === 'add') {
        [$added, $errors] = add_rows($me, $text);
        if ($added) redirect("members.php?added=$added");
    } else [$rows, $errors] = read_rows($text);
}
$ready = $rows && !$errors;
page_top(t('Add many members from Excel', 'Excel से कई सदस्य जोड़ें'), true);
if ($errors): ?><div class="error" role="alert"><b><?= t('Nothing is added yet. Please correct these rows and check again:', 'अभी कुछ नहीं जोड़ा गया। कृपया ये पंक्तियाँ सुधारकर पुनः जाँचें:') ?></b><ul><?php foreach (array_slice($errors, 0, 30) as $e): ?><li><?= h($e) ?></li><?php endforeach ?></ul><?= count($errors) > 30 ? t('and more: ', 'और भी: ') . count($errors) - 30 : '' ?></div><?php endif;
if ($ready): ?>
<p class="ok" role="status"><?= t('Please check that every column is right. Nothing is added yet.', 'कृपया जाँचें कि प्रत्येक कॉलम सही है। अभी कुछ नहीं जोड़ा गया।') ?></p>
<div class="scroll"><table><thead><tr><?php foreach (member_fields() as [$label]): ?><th><?= $label ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach ($rows as $v): ?><tr><?php foreach ($v as $cell): ?><td><?= h($cell) ?></td><?php endforeach ?></tr>
<?php endforeach ?></tbody></table></div>
<form method="post" action="members_add.php"><?= csrf_field() ?><input type="hidden" name="rows" value="<?= h($text) ?>">
  <button name="action" value="add"><?= t('Add ' . count($rows) . ' members', count($rows) . ' सदस्य जोड़ें') ?></button></form>
<h2><?= t('Not right? Correct it here', 'सही नहीं है? यहाँ सुधारें') ?></h2>
<?php else: ?>
<p><?= t('In Excel, put the columns in this order, then copy the rows and paste them below:', 'Excel में कॉलम इस क्रम में रखें, फिर पंक्तियाँ कॉपी कर नीचे पेस्ट करें:') ?></p>
<ol><?php foreach (member_fields() as $k => [$label]): ?><li><?= $label ?><?= in_array($k, ['designation', 'posting'], true) ? ' (' . t('may be empty', 'रिक्त हो सकता है') . ')' : '' ?></li><?php endforeach ?></ol>
<p><?= t('Everyone is added as an ordinary member; set offices and councils afterwards. No emails are sent, so please tell them yourself that they can log in.', 'सभी सामान्य सदस्य के रूप में जुड़ेंगे; पद एवं काउंसिल बाद में निर्धारित करें। ईमेल नहीं भेजे जाते, अतः कृपया उन्हें स्वयं बताएँ कि वे लॉगिन कर सकते हैं।') ?></p>
<?php endif ?>
<form method="post" action="members_add.php">
  <?= csrf_field() ?>
  <label for="rows"><?= t('Rows from Excel', 'Excel की पंक्तियाँ') ?></label>
  <textarea id="rows" name="rows" rows="10" wrap="off" required><?= "\n" . h($text) ?></textarea>
  <button class="<?= $ready ? 'line' : '' ?>"><?= t('Check the list', 'सूची जाँचें') ?></button>
</form>
<p><a href="members.php">← <?= t('All members', 'सभी सदस्य') ?></a></p>
<?php page_end();
