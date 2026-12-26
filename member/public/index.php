<?php
require __DIR__ . '/../app/bootstrap.php';
$m = require_member();
page_top(t('Welcome, ', 'स्वागत है, ') . $m['name'], true);
?>
<dl>
  <dt><?= t('Member number', 'सदस्य क्रमांक') ?></dt><dd><?= h($m['member_no']) ?></dd>
  <dt><?= t('Position', 'पद') ?></dt><dd><?= strtok(positions()[position_of($m)][0], '(') ?></dd>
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
<?php if (in_array($m['role'], ADMINISTRATORS, true)): ?>
<p><a class="task" href="members.php"><?= t('Manage members', 'सदस्यों का प्रबंधन') ?></a></p>
<?php endif ?>
<h2><?= t('Coming to this page', 'इस पृष्ठ पर शीघ्र') ?></h2>
<ul><li><?= t('Yearly contribution', 'वार्षिक अंशदान') ?></li></ul>
<form method="post" action="logout.php"><?= csrf_field() ?><button class="line"><?= t('Log out', 'लॉगआउट') ?></button></form>
<?php page_end();
