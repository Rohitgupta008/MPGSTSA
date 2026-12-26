<?php
declare(strict_types=1);

const REPLIERS = ['general_secretary', 'president'];  // who answers

/** Core members can read every grievance, with the sender's name: office bearers, Executive Council and Cadre Council
 *  (decided 26 December 2026). Ordinary members and the Guardian Council cannot. */
function is_core(array $m): bool
{
    return $m['council'] !== 'none' || $m['role'] !== 'member';
}

const MESSAGES_PER_DAY = 20;   // from one sender
const MESSAGE_LENGTH = 5000;

/** The key issues of the website, then the personal matters they do not cover. */
function topics(): array
{
    return [
        'designation'          => t('Designations', 'पदनाम'),
        'time-scale-pay'       => t('Time-scale pay', 'समयमान वेतनमान'),
        'cadre-expansion'      => t('Cadre expansion and pay scale', 'संवर्ग विस्तार एवं वेतनमान'),
        'cadre-restructuring'  => t('Cadre restructuring', 'कैडर पुनर्गठन'),
        'delegation-of-powers' => t('Delegation of powers', 'अधिकारों का प्रत्यायोजन'),
        'it-staff'             => t('IT staff', 'IT सहायक'),
        'it-infrastructure'    => t('Hardware, software and IT', 'हार्डवेयर, सॉफ़्टवेयर एवं IT'),
        'working-conditions'   => t('Housing, vehicle and working conditions', 'आवास, वाहन एवं कार्य-परिस्थितियाँ'),
        'legal-assistance'     => t('Legal assistance', 'विधिक सहायता'),
        'training'             => t('Training', 'प्रशिक्षण'),
        'recognition'          => t('Recognition and office space for MPGSTSA', 'संघ को मान्यता एवं कार्यालय स्थल'),
        'promotion'            => t('Promotion', 'पदोन्नति'),
        'deputation'           => t('Deputation', 'प्रतिनियुक्ति'),
        'transfer'             => t('Transfer', 'स्थानांतरण'),
        'leave'                => t('Leave', 'अवकाश'),
        'other'                => t('Other', 'अन्य'),
    ];
}

function kinds(): array { return ['grievance' => t('Grievance', 'शिकायत'), 'suggestion' => t('Suggestion', 'सुझाव')]; }
function statuses(): array { return ['received' => t('Received', 'प्राप्त'), 'in_progress' => t('In progress', 'प्रगति पर'), 'closed' => t('Closed', 'पूर्ण')]; }
function status_chip(string $s): string { return "<span class=\"chip s-$s\">" . statuses()[$s] . '</span>'; }

function grievance_no(array $g): string
{
    return ($g['kind'] === 'grievance' ? 'GRV-' : 'SUG-') . substr($g['created_at'], 0, 4) . '-' . str_pad((string) $g['id'], 4, '0', STR_PAD_LEFT);
}

const GRIEVANCE_LIST = "SELECT g.*, m.name, m.member_no, m.designation, m.posting,
    (SELECT author FROM grievance_messages x WHERE x.grievance_id = g.id ORDER BY x.id DESC LIMIT 1) = 'sender' AND g.status <> 'closed' AS waiting,
    (SELECT MAX(created_at) FROM grievance_messages x WHERE x.grievance_id = g.id) AS last_at
    FROM grievances g JOIN members m ON m.id = g.member_id";

function my_grievances(array $me): array
{
    return query(GRIEVANCE_LIST . ' WHERE g.member_id = ? ORDER BY g.id DESC', [$me['id']])->fetchAll();
}

/** Everything a core member can read: all but their own. Waiting ones first, oldest on top. */
function others_grievances(array $me): array
{
    if (!is_core($me)) return [];
    return query(GRIEVANCE_LIST . " WHERE g.member_id <> ? ORDER BY g.status = 'closed', waiting DESC, last_at", [$me['id']])->fetchAll();
}

function waiting_count(array $me): int { return (int) array_sum(array_column(others_grievances($me), 'waiting')); }

/** The grievance, if this member may open it. */
function grievance_for(array $me, int $id): ?array
{
    $g = query(GRIEVANCE_LIST . ' WHERE g.id = ?', [$id])->fetch();
    return $g && ((int) $g['member_id'] === (int) $me['id'] || is_core($me)) ? $g : null;
}

function check_message(string $body, bool $required): ?string
{
    if ($body === '' && $required) return t('Please write a message.', 'कृपया संदेश लिखें।');
    if (!mb_check_encoding($body, 'UTF-8') || mb_strlen($body) > MESSAGE_LENGTH) return t('Please use at most ' . MESSAGE_LENGTH . ' characters.', 'कृपया अधिकतम ' . MESSAGE_LENGTH . ' अक्षर लिखें।');
    return null;
}

function too_many(array $me): ?string
{
    $n = query("SELECT COUNT(*) FROM grievance_messages WHERE member_id = ? AND author = 'sender' AND created_at > NOW() - INTERVAL 1 DAY", [$me['id']])->fetchColumn();
    return $n >= MESSAGES_PER_DAY ? t('You have sent many messages today. Please try again tomorrow.', 'आप आज बहुत संदेश भेज चुके हैं। कृपया कल पुनः प्रयास करें।') : null;
}

/** Saves a new one. Returns [id, null] or [0, error message]. */
function send_grievance(array $me, string $kind, string $topic, string $subject, string $body): array
{
    $error = !isset(kinds()[$kind]) ? t('Please choose grievance or suggestion.', 'कृपया शिकायत या सुझाव चुनें।')
        : (!isset(topics()[$topic]) ? t('Please choose a topic.', 'कृपया विषय चुनें।')
        : ($subject === '' || !mb_check_encoding($subject, 'UTF-8') || mb_strlen($subject) > 150 ? t('Please write a short title, of at most 150 characters.', 'कृपया संक्षिप्त शीर्षक लिखें, अधिकतम 150 अक्षर।')
        : check_message($body, true) ?? too_many($me)));
    if ($error) return [0, $error];
    db()->beginTransaction();
    query('INSERT INTO grievances (member_id, kind, topic, subject) VALUES (?, ?, ?, ?)', [$me['id'], $kind, $topic, $subject]);
    $id = (int) db()->lastInsertId();
    query("INSERT INTO grievance_messages (grievance_id, member_id, author, body, new_status) VALUES (?, ?, 'sender', ?, 'received')", [$id, $me['id'], $body]);
    db()->commit();
    $g = grievance_for($me, $id);
    $no = grievance_no($g);
    notify($me['email'], "$no received", "Dear {$me['name']},\n\nWe have received your message. Its number is $no. You will get an email when there is a reply.\nआपका संदेश प्राप्त हुआ। इसका क्रमांक $no है। उत्तर मिलने पर आपको ईमेल आएगा।");
    tell_replier($g);
    return [$id, null];
}

/** Mainly the General Secretary replies; for the General Secretary's own message, the President. No details in the email. */
function tell_replier(array $g): void
{
    $role = query('SELECT role FROM members WHERE id = ?', [$g['member_id']])->fetchColumn() === 'general_secretary' ? 'president' : 'general_secretary';
    $no = grievance_no($g);
    notify_role($role, "$no is waiting for a reply", "$no is waiting for a reply. Please log in to the member area to read it.\n$no उत्तर की प्रतीक्षा में है। पढ़ने हेतु कृपया सदस्य क्षेत्र में लॉगिन करें।");
}

/** The sender writes again. On a closed one this opens it again. */
function write_again(array $me, array $g, string $body): ?string
{
    if ($error = check_message($body, true) ?? too_many($me)) return $error;
    db()->beginTransaction();
    $reopened = query("UPDATE grievances SET status = 'received' WHERE id = ? AND status = 'closed'", [$g['id']])->rowCount();
    query("INSERT INTO grievance_messages (grievance_id, member_id, author, body, new_status) VALUES (?, ?, 'sender', ?, ?)", [$g['id'], $me['id'], $body, $reopened ? 'received' : null]);
    db()->commit();
    tell_replier($g);
    return null;
}

/** The General Secretary or President replies, changes the status, or both. */
function reply(array $me, array $g, string $status, string $body): ?string
{
    if (!in_array($me['role'], REPLIERS, true)) not_allowed();
    if (!in_array($status, ['in_progress', 'closed'], true)) return t('Please choose the status.', 'कृपया स्थिति चुनें।');
    $changed = $status !== $g['status'];
    if ($error = check_message($body, $status === 'closed' || !$changed)) return $error;
    db()->beginTransaction();
    query('UPDATE grievances SET status = ? WHERE id = ?', [$status, $g['id']]);
    query('INSERT INTO grievance_messages (grievance_id, member_id, author, body, new_status) VALUES (?, ?, ?, ?, ?)', [$g['id'], $me['id'], $me['role'], $body, $changed ? $status : null]);
    db()->commit();
    $no = grievance_no($g);
    $sender = query("SELECT email, name FROM members WHERE id = ? AND status = 'active'", [$g['member_id']])->fetch();
    if ($sender) notify($sender['email'], "News about $no", "Dear {$sender['name']},\n\nThere is news about $no. Please log in to the member area to read it.\n$no के संबंध में नई जानकारी है। पढ़ने हेतु कृपया सदस्य क्षेत्र में लॉगिन करें।");
    return null;
}
