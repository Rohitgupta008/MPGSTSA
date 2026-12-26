<?php
require __DIR__ . '/../app/bootstrap.php';
$m = require_member();
$mine = my_grievances($m);
$others = others_grievances($m);
$replier = in_array($m['role'], REPLIERS, true);

function show_list(array $list, bool $names): void
{
    echo '<ul class="queue">';
    foreach ($list as $g) {
        echo '<li><a href="grievance.php?id=' . $g['id'] . '"><span class="row"><b>' . h($g['subject']) . '</b>' . status_chip($g['status']) . '</span><small>'
            . grievance_no($g) . ' · ' . (topics()[$g['topic']] ?? '') . ($names ? ' · ' . h($g['name']) . ', ' . h($g['posting']) : '') . ' · ' . show_date($g['last_at'])
            . ($names && $g['waiting'] ? ' · <strong>' . t('needs a reply', 'उत्तर अपेक्षित') . '</strong>' : '') . '</small></a></li>';
    }
    echo '</ul>';
}

page_top(t('Grievances and suggestions', 'शिकायतें एवं सुझाव'), true);
if ($replier):
    $open = array_filter($others, fn($g) => $g['status'] !== 'closed');
    $closed = array_reverse(array_filter($others, fn($g) => $g['status'] === 'closed')); ?>
<h2><?= t('From members', 'सदस्यों से') ?></h2>
<?php $open ? show_list($open, true) : print('<p>' . t('Nothing is open.', 'कुछ लंबित नहीं है।') . '</p>');
    if ($closed): ?><details><summary><?= t('Closed', 'पूर्ण') ?> (<?= count($closed) ?>)</summary><?php show_list($closed, true) ?></details><?php endif ?>
<h2><?= t('My own', 'मेरी') ?></h2>
<?php endif;
if ($mine) show_list($mine, false);
else echo '<p>' . t('You have not sent any yet.', 'आपने अभी कुछ नहीं भेजा है।') . '</p>'; ?>
<p><a class="button" href="grievance_new.php"><?= t('Send a grievance or suggestion', 'शिकायत या सुझाव भेजें') ?></a></p>
<p><a href="index.php">← <?= t('My page', 'मेरा पृष्ठ') ?></a></p>
<?php page_end();
