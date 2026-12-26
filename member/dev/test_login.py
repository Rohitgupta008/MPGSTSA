"""Checks the login from start to finish against the local copy (docker compose up -d first).
Usage: python dev/test_login.py    Clears the local login codes; touches nothing else."""
import glob, os, re, subprocess, sys, urllib.error, urllib.parse, urllib.request
from http.cookiejar import CookieJar
from pathlib import Path

HERE = Path(__file__).resolve().parent
URL = 'http://127.0.0.1:8090/'  # not localhost: Windows tries IPv6 first and waits 2 seconds each time
OUT = HERE / 'outbox'
failed = 0

def sql(text):
    r = subprocess.run(['docker', 'compose', 'exec', '-T', 'db', 'mariadb', '-umpgstsa', '-plocal-test-only', '-N', 'mpgstsa', '-e', text],
                       cwd=HERE.parent, capture_output=True, text=True, check=True, timeout=30)
    return r.stdout.strip()

def reset(): sql('DELETE FROM login_codes')
def mails(): return sorted(glob.glob(str(OUT / '*.txt')))

def check(name, ok):
    global failed
    failed += not ok
    print('ok  ' if ok else 'FAIL', name)

class Browser:
    def __init__(self):
        self.jar = CookieJar()
        self.o = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
    def go(self, path, data=None):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        try: r = self.o.open(URL + path, body, timeout=15)
        except urllib.error.HTTPError as e: r = e
        self.url, self.status, self.html = r.geturl(), r.status, r.read().decode()
        return self.html
    def post(self, path, **data):
        page = self.html if hasattr(self, 'html') else self.go(path)
        m = re.search(r'name="csrf" value="(\w+)"', page)
        return self.go(path, {'csrf': m[1] if m else '', **data})
    def ask(self, email):
        self.go('login.php')
        self.post('login.php', email=email)
        return self
    def at(self, page): return self.url.endswith(page)

def last_code(): return re.search(r'code is (\d{6})', Path(mails()[-1]).read_text(encoding='utf-8'))[1]
def wrong(code): return str((int(code) + 1) % 10**6).zfill(6)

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
sql("INSERT INTO login_codes (email, code_hash, ip, created_at, expires_at) SELECT 'member@example.com', '', '', NOW() - INTERVAL 1 HOUR, NOW() FROM members m1 JOIN members m2 LIMIT 10")
sql('DELETE FROM login_codes WHERE created_at > NOW() - INTERVAL 1 MINUTE')
check('more than 10 codes a day are refused', 'Too many codes' in Browser().ask('member@example.com').html)

for who, duty in [('treasurer', 'Confirm membership payments'), ('gs', 'Approve new members'), ('president', 'Manage members')]:
    p = Browser().ask(who + '@example.com'); p.post('verify.php', code=last_code())
    check(f'{who} logs in and sees the right duties', duty in p.html and ('Approve new members' in p.html) == (who == 'gs'))
p.go('logout.php', {'csrf': 'wrong'}); p.go('index.php')
check('a forged logout request is ignored', p.at('index.php'))
p.post('logout.php'); p.go('index.php')
check('logging out works', p.at('login.php'))
x = Browser(); x.go('login.php'); x.go('login.php', {'csrf': 'wrong', 'email': 'member@example.com'})
check('a forged login request is refused', 'expired' in x.html)
for path in ['app/auth.php', '../app/auth.php', 'schema.sql', 'dev/outbox/', '%2e%2e/schema.sql']:
    x.go(path); check(f'{path} cannot be opened', x.status in (400, 403, 404))
reset()
print('\nAll passed' if not failed else f'\n{failed} failed')
sys.exit(bool(failed))
