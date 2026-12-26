<?php
require __DIR__ . '/../app/bootstrap.php';
require_member(...ADMINISTRATORS);
$all = query('SELECT * FROM members ORDER BY name, id')->fetchAll();
$active = array_filter($all, fn($m) => $m['status'] === 'active');
$removed = array_filter($all, fn($m) => $m['status'] !== 'active');
$added = filter_input(INPUT_GET, 'added', FILTER_VALIDATE_INT);

function show_members(array $list): void
{
    echo '<ul class="queue found">';
    foreach ($list as $m) {
        $p = position_of($m);
        echo '<li><a href="member_edit.php?id=' . $m['id'] . '"><span class="row"><b>' . h($m['name']) . '</b>' . ($p === 'member' ? '' : '<span class="chip">' . strtok(positions()[$p][0], '(') . '</span>') . '</span><small>'
            . h(implode(' · ', array_filter([$m['member_no'], $m['designation'], $m['posting'], $m['email']], 'strlen'))) . '</small></a></li>';
    }
    echo '</ul>';
}

page_top(t('Members', 'सदस्य'), true);
if ($added): ?><p class="ok" role="status"><?= t("$added members added.", "{$added} सदस्य जोड़े गए।") ?></p><?php endif;
if ($empty = empty_offices()): ?><p class="error"><?= t('Nobody holds this office now: ', 'यह पद अभी रिक्त है: ') . implode(', ', $empty) ?>. <?= t('Open a member and set the position.', 'सदस्य खोलकर पद निर्धारित करें।') ?></p><?php endif ?>
<p class="pair"><a class="button" href="member_edit.php"><?= t('Add a member', 'सदस्य जोड़ें') ?></a><a class="button light" href="members_add.php"><?= t('Add many from Excel', 'Excel से कई जोड़ें') ?></a></p>
<div id="search" hidden><label for="find"><?= t('Find by name, number, posting, email or office', 'नाम, क्रमांक, पदस्थापना, ईमेल या पद से खोजें') ?></label><input id="find" type="search" autocomplete="off">
<p id="none" role="status" hidden><?= t('No member matches.', 'कोई सदस्य नहीं मिला।') ?></p></div>
<h2><?= t('Members', 'सदस्य') ?> (<?= count($active) ?>)</h2>
<?php show_members($active);
if ($removed): ?><details><summary><?= t('Access removed', 'पहुँच हटाई गई') ?> (<?= count($removed) ?>)</summary><?php show_members($removed) ?></details><?php endif ?>
<p><a href="index.php">← <?= t('My page', 'मेरा पृष्ठ') ?></a></p>
<script src="members.js"></script>
<?php page_end();
