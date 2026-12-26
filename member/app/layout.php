<?php
declare(strict_types=1);

// The public website: the local copy when testing, so that Home and Join lead back to it.
define('SITE_URL', is_local() ? 'http://localhost:4322/' : 'https://rohitgupta008.github.io/MPGSTSA/');

function page_top(string $title, bool $wide = false): void
{ ?>
<!DOCTYPE html>
<html lang="<?= lang() ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= h($title) ?> · MPGSTSA</title>
<link rel="icon" type="image/webp" href="logo.webp">
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400;600;700&family=Noto+Sans+Devanagari:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php if (is_local()): ?><p class="note"><?= t('Test version on this computer, with made-up members.', 'इस कंप्यूटर पर परीक्षण संस्करण, काल्पनिक सदस्यों के साथ।') ?> <a href="/test-inbox" target="_blank"><?= t('Open the test inbox', 'परीक्षण इनबॉक्स खोलें') ?></a></p><?php endif ?>
<header>
  <a class="brand" href="<?= SITE_URL ?>"><img src="logo.webp" width="56" height="56" alt="">
    <span><b>MPGSTSA</b><?= t('Madhya Pradesh GST and State Taxation Service Association', 'मध्यप्रदेश जीएसटी एवं राज्य कराधान सेवा संघ') ?></span></a>
  <nav><a href="<?= lang_link('en') ?>" lang="en"<?= lang() === 'en' ? ' aria-current="true"' : '' ?>>English</a><a href="<?= lang_link('hi') ?>" lang="hi"<?= lang() === 'hi' ? ' aria-current="true"' : '' ?>>हिंदी</a></nav>
</header>
<main class="card<?= $wide ? ' wide' : '' ?>">
<h1><?= h($title) ?></h1>
<?php }

function role_names(): array
{
    return [
        'member' => t('Member', 'सदस्य'),
        'treasurer' => t('Treasurer', 'कोषाध्यक्ष'),
        'general_secretary' => t('General Secretary', 'महासचिव'),
        'president' => t('President', 'अध्यक्ष'),
    ];
}

function lang_link(string $lang): string
{
    $keep = array_filter($_GET, 'is_string');
    return h('?' . http_build_query(['lang' => $lang] + $keep));
}

function not_allowed(): never
{
    http_response_code(403);
    page_top(t('Not available', 'उपलब्ध नहीं'));
    echo '<p>' . t('This page is not open to your account, or it does not exist.', 'यह पृष्ठ आपके खाते हेतु उपलब्ध नहीं है, या मौजूद नहीं है।') . '</p><p><a href="index.php">' . t('My page', 'मेरा पृष्ठ') . '</a></p>';
    page_end();
    exit;
}

function page_end(): void
{ ?>
</main>
</body>
</html>
<?php }

function show_error(?string $error): void
{
    if ($error) echo '<p class="error" role="alert">' . h($error) . '</p>';
}
