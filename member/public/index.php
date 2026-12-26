<?php
require __DIR__ . '/../app/bootstrap.php';
$m = require_member();
$roles = [
    'member' => t('Member', 'सदस्य'),
    'treasurer' => t('Treasurer', 'कोषाध्यक्ष'),
    'general_secretary' => t('General Secretary', 'महासचिव'),
    'president' => t('President', 'अध्यक्ष'),
];
// What each role will do here, from the association's decisions of 26 December 2026. These parts are not built yet.
$grievances = t('Reply to grievances', 'शिकायतों का उत्तर देना');
$admin = t('Manage members and documents', 'सदस्यों एवं दस्तावेज़ों का प्रबंधन');
$duties = [
    'member' => [],
    'treasurer' => [],
    'general_secretary' => [$grievances, $admin],
    'president' => [$grievances, $admin],
][$m['role']];
$coming = array_merge($duties, [
    t('Yearly contribution', 'वार्षिक अंशदान'),
    t('Seniority lists and meeting minutes', 'वरिष्ठता सूची एवं बैठक कार्यवृत्त'),
    t('My grievances and suggestions', 'मेरी शिकायतें एवं सुझाव'),
]);
page_top(t('Welcome, ', 'स्वागत है, ') . $m['name'], true);
?>
<dl>
  <dt><?= t('Member number', 'सदस्य क्रमांक') ?></dt><dd><?= h($m['member_no']) ?></dd>
  <dt><?= t('Role', 'भूमिका') ?></dt><dd><?= $roles[$m['role']] ?></dd>
  <dt><?= t('Designation', 'पदनाम') ?></dt><dd><?= h($m['designation']) ?></dd>
  <dt><?= t('Posting', 'पदस्थापना') ?></dt><dd><?= h($m['posting']) ?></dd>
  <dt><?= t('Email', 'ईमेल') ?></dt><dd><?= h($m['email']) ?></dd>
  <dt><?= t('Membership', 'सदस्यता') ?></dt><dd><span class="chip"><?= t('Active', 'सक्रिय') ?></span></dd>
</dl>
<?php if (in_array($m['role'], ['treasurer', 'general_secretary'], true)): ?>
<p><a class="task" href="applications.php"><?= queue_title($m['role']) ?> <b><?= count(queue($m['role'])) ?></b></a></p>
<?php endif ?>
<h2><?= t('Coming to this page', 'इस पृष्ठ पर शीघ्र') ?></h2>
<ul><?php foreach ($coming as $c): ?><li><?= $c ?></li><?php endforeach ?></ul>
<form method="post" action="logout.php"><?= csrf_field() ?><button class="line"><?= t('Log out', 'लॉगआउट') ?></button></form>
<?php page_end();
