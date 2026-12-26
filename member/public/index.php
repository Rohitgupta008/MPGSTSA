<?php
require __DIR__ . '/../app/bootstrap.php';
$m = require_member();
// What each role will do here, from the association's decisions of 26 December 2026. These parts are not built yet.
$admin = t('Manage members', 'सदस्यों का प्रबंधन');
$duties = [
    'member' => [],
    'treasurer' => [],
    'general_secretary' => [$admin],
    'president' => [$admin],
][$m['role']];
$coming = array_merge($duties, [
    t('Yearly contribution', 'वार्षिक अंशदान'),
]);
page_top(t('Welcome, ', 'स्वागत है, ') . $m['name'], true);
?>
<dl>
  <dt><?= t('Member number', 'सदस्य क्रमांक') ?></dt><dd><?= h($m['member_no']) ?></dd>
  <dt><?= t('Role', 'भूमिका') ?></dt><dd><?= role_names()[$m['role']] ?></dd>
  <dt><?= t('Designation', 'पदनाम') ?></dt><dd><?= h($m['designation']) ?></dd>
  <dt><?= t('Posting', 'पदस्थापना') ?></dt><dd><?= h($m['posting']) ?></dd>
  <dt><?= t('Email', 'ईमेल') ?></dt><dd><?= h($m['email']) ?></dd>
  <dt><?= t('Membership', 'सदस्यता') ?></dt><dd><span class="chip"><?= t('Active', 'सक्रिय') ?></span></dd>
</dl>
<?php if (in_array($m['role'], ['treasurer', 'general_secretary'], true)): ?>
<p><a class="task" href="applications.php"><?= queue_title($m['role']) ?> <b><?= count(queue($m['role'])) ?></b></a></p>
<?php endif ?>
<p><a class="task" href="grievances.php"><?= t('Grievances and suggestions', 'शिकायतें एवं सुझाव') ?><?php if (in_array($m['role'], REPLIERS, true)): ?> <b><?= waiting_count($m) ?></b><?php endif ?></a></p>
<p><a class="task" href="documents.php"><?= t('Seniority lists and meeting minutes', 'वरिष्ठता सूची एवं बैठक कार्यवृत्त') ?></a></p>
<h2><?= t('Coming to this page', 'इस पृष्ठ पर शीघ्र') ?></h2>
<ul><?php foreach ($coming as $c): ?><li><?= $c ?></li><?php endforeach ?></ul>
<form method="post" action="logout.php"><?= csrf_field() ?><button class="line"><?= t('Log out', 'लॉगआउट') ?></button></form>
<?php page_end();
