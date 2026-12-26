"""Checks the login from start to finish against the local copy (docker compose up -d first).
Usage: python dev/test_login.py    Clears the local login codes; touches nothing else."""
import re
from local import Browser, check, finish, last_code, mails, reset, sql, wrong

reset()
b = Browser(); b.go('')
check('member page without login goes to the login page', b.at('login.php'))

n = len(mails()); b.ask('Member@Example.com ')
check('asking for a code opens the code page and sends one email', b.at('verify.php') and len(mails()) == n + 1)
code = last_code()
check('a wrong code is refused', 'not correct' in b.post('verify.php', code=wrong(code)))
other = Browser().ask('nobody@example.com')
check('a code does not work in another browser', 'not correct' in other.post('verify.php', code=code))
old_session = [c.value for c in b.jar if c.name == 'mpgstsa']
b.post('verify.php', code=code)
check('the right code logs in', b.at('index.php') and 'TEST-001' in b.html)
check('the session id changes at login', old_session != [c.value for c in b.jar if c.name == 'mpgstsa'])
check('the code is stored only as a hash', code not in sql('SELECT code_hash FROM login_codes'))
b.go('index.php?lang=hi')
check('Hindi page works', 'सदस्य क्रमांक' in b.html)
b.go('index.php?lang=en')
sql("UPDATE members SET status='inactive' WHERE member_no='TEST-001'")
try: b.go('index.php'); check('removing access logs the member out at once', b.at('login.php'))
finally: sql("UPDATE members SET status='active' WHERE member_no='TEST-001'")

n = len(mails()); a = Browser().ask('nobody@example.com')
check('a second request within a minute is refused', a.at('login.php') and 'less than a minute' in a.html)
reset(); a = Browser().ask('nobody@example.com'); f = Browser().ask('former@example.com'); r = Browser().ask('member@example.com')
same = lambda x: re.sub(r'value="\w+"|<b>[^<]+</b>', '', x.html)
check('unregistered and former members see the same page as members', same(a) == same(f) == same(r))
check('and get no email', len(mails()) == n + 1)

code = last_code()
for _ in range(5): r.post('verify.php', code=wrong(code))
check('after 5 wrong tries even the right code is refused', 'too many times' in r.post('verify.php', code=code))
reset(); e = Browser().ask('member@example.com'); sql('UPDATE login_codes SET expires_at = NOW() - INTERVAL 1 SECOND')
check('an expired code is refused', 'expired' in e.post('verify.php', code=last_code()))
sql("INSERT INTO login_codes (email, purpose, usable, code_hash, ip, created_at, expires_at) SELECT 'member@example.com', 'login', 1, '', '', NOW() - INTERVAL 1 HOUR, NOW() FROM members m1 JOIN members m2 LIMIT 10")
sql('DELETE FROM login_codes WHERE created_at > NOW() - INTERVAL 1 MINUTE')
check('more than 10 codes a day are refused', 'Too many codes' in Browser().ask('member@example.com').html)

for who, duty in [('treasurer', 'Membership payments to confirm'), ('gs', 'Applications to approve'), ('president', 'Manage members')]:
    p = Browser().ask(who + '@example.com'); p.post('verify.php', code=last_code())
    check(f'{who} logs in and sees the right duties', duty in p.html and ('Applications to approve' in p.html) == (who == 'gs'))
p.go('logout.php', {'csrf': 'wrong'}); p.go('index.php')
check('a forged logout request is ignored', p.at('index.php'))
p.post('logout.php'); p.go('index.php')
check('logging out works', p.at('login.php'))
x = Browser(); x.go('login.php'); x.go('login.php', {'csrf': 'wrong', 'email': 'member@example.com'})
check('a forged login request is refused', 'expired' in x.html)
for path in ['app/auth.php', '../app/auth.php', 'schema.sql', 'dev/outbox/', '%2e%2e/schema.sql']:
    x.go(path); check(f'{path} cannot be opened', x.status in (400, 403, 404))
reset()
finish()
