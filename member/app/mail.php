<?php
declare(strict_types=1);

function send_mail(string $to, string $subject, string $body): void
{
    // Real sending is added once the hosting and the office mailbox exist.
    if (!is_local()) throw new RuntimeException('Email sending is not set up yet');
    $dir = __DIR__ . '/../dev/outbox';
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    file_put_contents(sprintf('%s/%.6f-%s.txt', $dir, microtime(true), bin2hex(random_bytes(2))), "To: $to\nSubject: $subject\n\n$body\n\nMPGSTSA\n");
}

/** For news about something already saved: a failed email must not look like a failed action. */
function notify(string $to, string $subject, string $body): void
{
    try { send_mail($to, $subject, $body); } catch (Throwable $e) { error_log("Email to member area user failed: $e"); }
}

function notify_role(string $role, string $subject, string $body): void
{
    foreach (query("SELECT email FROM members WHERE role = ? AND status = 'active'", [$role]) as $m) notify($m['email'], $subject, $body);
}

function mail_code(string $email, string $name, string $code): void
{
    $minutes = CODE_MINUTES;
    $dear = $name === '' ? 'Sir/Madam' : $name;
    send_mail($email, "$code is your MPGSTSA code", <<<MAIL
        Dear $dear,

        Your code is $code. It works once and expires in $minutes minutes.
        आपका कोड $code है। यह एक बार काम करेगा और $minutes मिनट में समाप्त हो जाएगा।

        Do not share this code with anyone. If you did not ask for it, ignore this email.
        यह कोड किसी को न बताएँ। यदि आपने इसे नहीं माँगा है, तो इस ईमेल को अनदेखा करें।
        MAIL);
}

/** For someone who tries the member login before their application is approved. */
function mail_not_yet_member(array $a): void
{
    $no = application_no($a);
    send_mail($a['email'], "Your MPGSTSA application $no", <<<MAIL
        Dear {$a['name']},

        You tried Member login, but it opens only after your membership is approved. To see your application $no, choose "Check application status" on the login page and enter this email address.
        आपने सदस्य लॉगिन का प्रयास किया, परंतु यह सदस्यता स्वीकृत होने के बाद ही खुलेगा। अपना आवेदन $no देखने हेतु लॉगिन पृष्ठ पर "आवेदन की स्थिति देखें" चुनें और यही ईमेल पता दर्ज करें।
        MAIL);
}

function mail_already_member(string $email, string $name): void
{
    send_mail($email, 'You are already a member of MPGSTSA', <<<MAIL
        Dear $name,

        Someone, probably you, started a membership application with this email address. It already belongs to a member, so there is no need to apply. Please use Member login instead.
        इस ईमेल पते से सदस्यता आवेदन प्रारंभ किया गया है। यह पता पहले से एक सदस्य का है, अतः आवेदन की आवश्यकता नहीं है। कृपया सदस्य लॉगिन का उपयोग करें।
        MAIL);
}
