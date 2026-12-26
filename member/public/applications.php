<?php
require __DIR__ . '/../app/bootstrap.php';
$m = require_member('treasurer', 'general_secretary');
$list = queue($m['role']);
page_top(queue_title($m['role']), true);
if (isset($_GET['done'])) echo '<p class="ok" role="status">' . t('Saved.', 'सहेजा गया।') . '</p>';
if (!$list) echo '<p>' . t('Nothing is waiting for you.', 'आपके लिए कुछ लंबित नहीं है।') . '</p>'; ?>
<ul class="queue">
<?php foreach ($list as $a): ?>
  <li><a href="application.php?id=<?= $a['id'] ?>"><b><?= h($a['name']) ?></b> <?= application_no($a) ?><br>
    <small><?= h($a['designation']) ?>, <?= h($a['posting']) ?> · <?= t('sent', 'प्रेषित') ?> <?= show_date($a['sent_at']) ?></small></a></li>
<?php endforeach ?>
</ul>
<p><a href="index.php">← <?= t('My page', 'मेरा पृष्ठ') ?></a></p>
<?php page_end();
