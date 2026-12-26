<?php
declare(strict_types=1);

const SIGNATURE = "\n\nMPGSTSA\nhttps://mpgstsa.org\n";

/** Emails go out after the page has been answered. So a slow mail server keeps nobody waiting, and the time
 *  taken to answer does not reveal whether an address belongs to a member. */
function send_mail(string $to, string $subject, string $body): void
{
    if (is_local()) {
        $dir = __DIR__ . '/../dev/outbox';
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        file_put_contents(sprintf('%s/%.6f-%s.txt', $dir, microtime(true), bin2hex(random_bytes(2))), "To: $to\nSubject: $subject\n\n$body" . SIGNATURE);
        return;
    }
    static $waiting = null;
    if ($waiting === null) {
        $waiting = [];
        register_shutdown_function(function () use (&$waiting) {
            finish_response();
            try { smtp_send($waiting); } catch (Throwable $e) { error_log('Emails not sent: ' . $e->getMessage()); }
        });
    }
    $waiting[] = [$to, $subject, $body];
}

/** Sends the finished page to the visitor and lets go of everything that would hold up the next page. */
function finish_response(): void
{
    session_write_close();
    try { query('DO RELEASE_ALL_LOCKS()'); } catch (Throwable) {}
    ignore_user_abort(true);
    set_time_limit(90);
    if ($finish = quick_finish()) { $finish(); return; }
    if (!headers_sent() && !ob_get_length()) { header('Content-Length: 0'); header('Connection: close'); }
    while (ob_get_level()) ob_end_flush();
    flush();
}

function quick_finish(): ?string
{
    foreach (['litespeed_finish_request', 'fastcgi_finish_request'] as $f) if (function_exists($f)) return $f;
    return null;
}

/** Sends [to, subject, body] emails through the association's mailbox, always encrypted. */
function smtp_send(array $mails): void
{
    $from = config('SMTP_USER');
    $host = config('SMTP_HOST');
    $port = (int) config('SMTP_PORT');
    $s = stream_socket_client(($port === 465 ? 'ssl' : 'tcp') . "://$host:$port", $errno, $why, 15);
    if (!$s) throw new RuntimeException("Could not connect to $host:$port. $why");
    stream_set_timeout($s, 20);
    // $label replaces the command in error messages, so that the password never reaches a log.
    $say = function (?string $line, int $want, ?string $label = null) use ($s): string {
        if ($line !== null) fwrite($s, $line . "\r\n");
        $answer = '';
        do {
            $got = fgets($s, 2048);
            if ($got === false) throw new RuntimeException('The mail server stopped answering at: ' . ($label ?? $line ?? 'connecting'));
            $answer .= $got;
        } while (($got[3] ?? '') === '-');
        if ((int) $answer !== $want) throw new RuntimeException('The mail server refused ' . ($label ?? $line ?? 'the connection') . ': ' . trim($answer));
        return $answer;
    };
    $say(null, 220);
    $say('EHLO members.mpgstsa.org', 250);
    if ($port !== 465) {
        $say('STARTTLS', 220);
        if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('Could not encrypt the connection to the mail server');
        $say('EHLO members.mpgstsa.org', 250);
    }
    $say('AUTH LOGIN', 334);
    $say(base64_encode($from), 334, 'the mailbox name');
    $say(base64_encode(config('SMTP_PASS')), 235, 'the mailbox name or password');
    $failed = null;
    foreach ($mails as [$to, $subject, $body]) {
        // One wrong address must not stop the emails after it.
        try {
            if (preg_match('/[\r\n<>]/', $to)) throw new RuntimeException('Not an email address');
            $say("MAIL FROM:<$from>", 250);
            $say("RCPT TO:<$to>", 250);
            $say('DATA', 354);
            $say(implode("\r\n", [
                'Date: ' . date(DATE_RFC2822),
                "From: MPGSTSA <$from>",
                "To: <$to>",
                'Subject: ' . mb_encode_mimeheader(preg_replace('/\s+/', ' ', $subject), 'UTF-8', 'B', "\r\n", 9),
                'Message-ID: <' . bin2hex(random_bytes(16)) . strrchr($from, '@') . '>',
                'Auto-Submitted: auto-generated',
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                '',
                rtrim(chunk_split(base64_encode($body . SIGNATURE), 76, "\r\n")),
                '.',
            ]), 250, 'an email');
        } catch (RuntimeException $e) {
            $failed = $e;
            $say('RSET', 250);
        }
    }
    fwrite($s, "QUIT\r\n");
    fclose($s);
    if ($failed) throw $failed;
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
