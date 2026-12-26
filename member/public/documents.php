<?php
require __DIR__ . '/../app/bootstrap.php';
$m = require_member();
$manager = in_array($m['role'], DOCUMENT_MANAGERS, true);
$done = ['saved' => t('The document is saved.', 'दस्तावेज़ सुरक्षित हुआ।'), 'removed' => t('The document is removed.', 'दस्तावेज़ हटा दिया गया।')][is_string($_GET['done'] ?? null) ? $_GET['done'] : ''] ?? null;
page_top(t('Seniority lists and meeting minutes', 'वरिष्ठता सूची एवं बैठक कार्यवृत्त'), true);
if ($done): ?><p class="ok" role="status"><?= $done ?></p><?php endif ?>
<p><?= t('For members only. Please do not share these documents outside the association.', 'केवल सदस्यों हेतु। कृपया ये दस्तावेज़ संघ के बाहर साझा न करें।') ?></p>
<?php if ($manager): ?><p><a class="button" href="document_edit.php"><?= t('Add a document', 'दस्तावेज़ जोड़ें') ?></a></p><?php endif ?>
<?php foreach (document_kinds() as $kind => [$heading, $dated]): $list = documents($kind) ?>
<h2><?= $heading ?></h2>
<?php if (!$list): ?><p><?= t('None added yet.', 'अभी कोई नहीं जोड़ा गया है।') ?></p><?php else: ?>
<ul class="queue">
<?php foreach ($list as $d): ?>
  <li><a href="document.php?id=<?= $d['id'] ?>" target="_blank"><span class="row"><b><?= h($d['title']) ?></b><span class="chip">PDF</span></span><small><?= $dated ?> <?= show_date($d['dated']) ?> · <?= $d['size'] < 1048576 ? max(1, round($d['size'] / 1024)) . ' KB' : round($d['size'] / 1048576, 1) . ' MB' ?></small></a>
<?php if ($manager): ?>    <p class="under"><a href="document_edit.php?id=<?= $d['id'] ?>"><?= t('Correct or remove', 'सुधारें या हटाएँ') ?><span class="unseen">: <?= h($d['title']) ?></span></a> · <?= t('last changed by', 'अंतिम परिवर्तन') ?> <?= h($d['by_name']) ?>, <?= show_date($d['changed_at']) ?></p><?php endif ?></li>
<?php endforeach ?>
</ul>
<?php endif; endforeach ?>
<p><a href="index.php">← <?= t('My page', 'मेरा पृष्ठ') ?></a></p>
<?php page_end();
