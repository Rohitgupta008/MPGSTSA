<?php
// Adds, corrects or removes a document.
require __DIR__ . '/../app/bootstrap.php';
$m = require_member(...DOCUMENT_MANAGERS);
$id = $_GET['id'] ?? null;
$d = $id === null ? null : (document_by_id((int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)) ?? not_allowed());
$here = 'document_edit.php' . ($d ? "?id={$d['id']}" : '');
$input = $d ?? ['kind' => '', 'title' => '', 'dated' => ''];
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) $error = document_too_large();  // PHP drops everything when it is far too large
    else {
        check_csrf();
        if ($d && ($_POST['action'] ?? '') === 'remove') {
            if (($_POST['sure'] ?? '') === '1') { remove_document($m, $d); redirect('documents.php?done=removed'); }
            $error = t('Please tick the box to remove the document.', 'दस्तावेज़ हटाने हेतु कृपया बॉक्स चुनें।');
        } else {
            foreach (['kind', 'title', 'dated'] as $k) $input[$k] = is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
            $file = $_FILES['file'] ?? [];
            if (is_array($file['error'] ?? null)) $file = ['error' => UPLOAD_ERR_PARTIAL];
            $error = save_document($m, $d, $input['kind'], $input['title'], $input['dated'], $file);
            if (!$error) redirect('documents.php?done=saved');
        }
    }
}
page_top($d ? t('Correct a document', 'दस्तावेज़ सुधारें') : t('Add a document', 'दस्तावेज़ जोड़ें'), true);
show_error($error); ?>
<p><?= t('Every member will be able to open it. Please leave out mobile numbers, home addresses and other private details.', 'सभी सदस्य इसे खोल सकेंगे। कृपया मोबाइल नंबर, घर का पता एवं अन्य निजी विवरण न दें।') ?></p>
<form method="post" action="<?= $here ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <fieldset><legend><?= t('Type', 'प्रकार') ?></legend>
<?php foreach (document_kinds() as $k => [$label]): ?>
    <label class="tick"><input type="radio" name="kind" value="<?= $k ?>" required<?= $input['kind'] === $k ? ' checked' : '' ?>> <?= $label ?></label>
<?php endforeach ?>
  </fieldset>
  <label for="title"><?= t('Title', 'शीर्षक') ?></label>
  <input id="title" name="title" maxlength="150" required value="<?= h($input['title']) ?>">
  <label for="dated"><?= t('Date of the list or meeting', 'सूची या बैठक की दिनांक') ?></label>
  <input id="dated" name="dated" type="date" required value="<?= h($input['dated']) ?>">
  <label for="file"><?= $d ? t('New PDF file, only if it must be replaced', 'नई PDF फ़ाइल, केवल बदलने की स्थिति में') : t('PDF file, at most ' . DOCUMENT_MB . ' MB', 'PDF फ़ाइल, अधिकतम ' . DOCUMENT_MB . ' MB') ?></label>
  <input id="file" name="file" type="file" accept=".pdf" data-max="<?= DOCUMENT_MB ?>" data-large="<?= document_too_large() ?>"<?= $d ? '' : ' required' ?>>
  <button><?= t('Save', 'सुरक्षित करें') ?></button>
</form>
<?php if ($d): ?>
<details><summary><?= t('Remove this document', 'यह दस्तावेज़ हटाएँ') ?></summary>
<form method="post" action="<?= $here ?>">
  <?= csrf_field() ?>
  <label class="tick"><input type="checkbox" name="sure" value="1" required> <?= t('Delete the file. This cannot be undone.', 'फ़ाइल हटाएँ। इसे वापस नहीं लाया जा सकता।') ?></label>
  <button class="danger" name="action" value="remove"><?= t('Remove', 'हटाएँ') ?></button>
</form></details>
<?php endif ?>
<p><a href="documents.php">← <?= t('Back to the list', 'सूची पर वापस') ?></a></p>
<script src="apply.js"></script>
<?php page_end();
