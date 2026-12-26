"""Runs the login the way the hosting will: MilesWeb's folders, https, real settings, an empty database and a pretend mail server.
Uses its own containers, so the usual test database is not touched. Needs the image from `docker compose build`, and openssl."""
import base64, email, email.policy, os, re, shutil, socket, ssl, subprocess, sys, threading, time, urllib.error, urllib.request
from pathlib import Path
import local, package
from local import Browser, check, finish

SITE, PORT, PASSWORD = 'members.mpgstsa.org', 8443, 'mailbox-test-only'
WEB, DB = 'mpgstsa-hosting-web', 'mpgstsa-hosting-db'
WORK = package.ROOT / 'release/hosting-test'
LINUX = sys.platform == 'linux'  # GitHub's computers; Docker Desktop needs none of the extras
inbox, delay, seen = [], 0, {'logins': 0}
os.environ['MSYS_NO_PATHCONV'] = '1'
def run(*a, ok=True): return subprocess.run(a, capture_output=True, encoding='utf-8', check=ok, timeout=90).stdout.strip()
def sql(text): return run('docker', 'exec', DB, 'mariadb', '-uu', '-pdb-test-only', '-N', 'd', '-e', text)

# ---- a pretend mail server: port 465 style and STARTTLS
def serve(sock, ctx, implicit):
    while True:
        try: c, _ = sock.accept()
        except OSError: return
        threading.Thread(target=talk, args=(c, ctx, implicit), daemon=True).start()

def talk(c, ctx, implicit):
    try:
        if implicit: c = ctx.wrap_socket(c, server_side=True)
        time.sleep(delay)
        f = c.makefile('rb')
        say = lambda s: c.sendall(s.encode() + b'\r\n')
        secure, logged, say_ = implicit, False, say('220-hello\r\n220 ready')
        while line := f.readline().decode().strip():
            word = line.split(':')[0].split()[0].upper()
            if word == 'EHLO': say('250-test\r\n250 AUTH LOGIN')
            elif word == 'STARTTLS':
                say('220 go'); c = ctx.wrap_socket(c, server_side=True); f = c.makefile('rb'); secure = True
                say = lambda s: c.sendall(s.encode() + b'\r\n')
            elif word == 'AUTH':
                assert secure
                say('334 VXNlcm5hbWU6'); user = base64.b64decode(f.readline()).decode()
                say('334 UGFzc3dvcmQ6'); pw = base64.b64decode(f.readline()).decode()
                logged = (user, pw) == ('noreply@mpgstsa.org', PASSWORD)
                seen['logins'] += logged
                say('235 ok' if logged else '535 wrong')
            elif word == 'RCPT': say('550 no such mailbox' if 'nobody@' in line else '250 ok'); to = line
            elif word == 'DATA':
                assert logged
                say('354 go'); raw = b''
                while (l := f.readline()) != b'.\r\n': raw += l
                inbox.append((to, email.message_from_bytes(raw, policy=email.policy.default), raw)); say('250 ok')
            elif word == 'QUIT': say('221 bye'); return
            else: say('250 ok')
    except (OSError, AssertionError) as e: print('     mail server:', repr(e))

def mail_after(n, wait=15):
    end = time.time() + wait
    while len(inbox) <= n and time.time() < end: time.sleep(.05)
    return inbox[n:] 

def main():
    global delay
    WORK.mkdir(parents=True)
    tmp = WORK
    # As on MilesWeb: each update is a folder in deploys/, "current" leads to the newest, and members/ is private and stays.
    old, new, members = tmp / 'deploys/v1', tmp / 'deploys/v2', tmp / 'members'
    package.build(old / 'login'); package.build(new / 'login')
    (new / 'login/public/version.txt').write_text('v2')
    package.settings(members / 'app/config.local.php')
    names = [f.relative_to(old / 'login').as_posix() for f in (old / 'login').rglob('*') if f.is_file()]
    check('the package has only app, public and the tables', all(n.startswith(('app/', 'public/')) or n == 'schema.sql' for n in names))
    check('the package has the hidden settings of the web folder', {'public/.htaccess', 'public/.user.ini'} <= set(names))
    check('an update never carries settings or storage', not [n for n in names if 'config' in n or 'storage' in n])

    subprocess.run(['openssl', 'req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-days', '2', '-keyout', 'key.pem', '-out', 'cert.pem',
                    '-subj', '/CN=test', '-addext', f'subjectAltName=DNS:{SITE},DNS:host.docker.internal'], cwd=tmp, check=True, capture_output=True)
    (tmp / 'site.conf').write_text(f'''
<Directory /srv/deploys/>
  Options FollowSymLinks
  AllowOverride All
  Require all granted
</Directory>
<VirtualHost *:80>
  ServerName {SITE}
  DocumentRoot /srv/deploys/current/login/public
</VirtualHost>
<VirtualHost *:443>
  ServerName {SITE}
  DocumentRoot /srv/deploys/current/login/public
  SSLEngine on
  SSLCertificateFile /tls/cert.pem
  SSLCertificateKeyFile /tls/key.pem
  php_admin_value upload_max_filesize 10M
  php_admin_value post_max_size 12M
</VirtualHost>
''')
    ctx = ssl.create_default_context(ssl.Purpose.CLIENT_AUTH); ctx.load_cert_chain(tmp / 'cert.pem', tmp / 'key.pem')
    ports = []
    socks = []
    for implicit in True, False:
        s = socket.create_server(('0.0.0.0' if LINUX else '127.0.0.1', 0)); socks.append(s); ports.append(s.getsockname()[1])
        threading.Thread(target=serve, args=(s, ctx, implicit), daemon=True).start()

    config = members / 'app/config.local.php'
    code = re.search(r"'SETUP_CODE' => '(\w+)'", config.read_text(encoding='utf-8'))[1]
    def settings(**kv):
        s = config.read_text(encoding='utf-8')
        for k, v in kv.items(): s = re.sub(rf"'{k}' => '.*?'", f"'{k}' => '{v}'", s)
        config.write_text(s, encoding='utf-8')
        time.sleep(3.5)  # PHP may keep the earlier file for up to three seconds

    if LINUX: run('chmod', '-R', 'a+rwX', str(tmp))  # the server in the container is another user
    run('docker', 'network', 'create', WEB)
    run('docker', 'run', '-d', '--rm', '--name', DB, '--network', WEB, '-e', 'MARIADB_DATABASE=d', '-e', 'MARIADB_USER=u',
        '-e', 'MARIADB_PASSWORD=db-test-only', '-e', 'MARIADB_RANDOM_ROOT_PASSWORD=1', 'mariadb:11.4')
    # Port 465 means "encrypted from the start", so inside the container it leads to the pretend server.
    run('docker', 'run', '-d', '--rm', '--name', WEB, '--network', WEB, '-p', f'127.0.0.1:{PORT}:443', '-p', '127.0.0.1:8081:80',
        *(['--add-host', 'host.docker.internal:host-gateway', '--add-host', 'gateway.docker.internal:host-gateway'] if LINUX else []),
        '-e', 'SSL_CERT_FILE=/tls/cert.pem', '-v', f'{members}:/srv/members', '-v', f'{old}:/srv/deploys/v1', '-v', f'{new}:/srv/deploys/v2', '-v', f'{tmp}:/tls:ro',
        '-v', f'{tmp / "site.conf"}:/etc/apache2/sites-available/000-default.conf:ro',
        'mpgstsa-member-web', 'sh', '-c', 'ln -s v1 /srv/deploys/current && a2enmod -q ssl rewrite && apache2-foreground')
    for _ in range(60):
        if subprocess.run(['docker', 'exec', DB, 'mariadb', '-uu', '-pdb-test-only', 'd', '-e', 'SELECT 1'], capture_output=True).returncode == 0: break
        time.sleep(1)

    for _ in range(40):
        if 'resuming normal operations' in subprocess.run(['docker', 'logs', WEB], capture_output=True, encoding='utf-8').stderr: break
        time.sleep(.5)
    else: print(subprocess.run(['docker', 'logs', WEB], capture_output=True, encoding='utf-8').stderr)
    # The browser of the other tests, pointed at the real address on this computer.
    real = socket.getaddrinfo
    socket.getaddrinfo = lambda host, *a, **k: real('127.0.0.1' if host == SITE else host, *a, **k)
    local.URL = f'https://{SITE}:{PORT}/'
    noverify = ssl.create_default_context(); noverify.check_hostname = False; noverify.verify_mode = ssl.CERT_NONE
    def browser():
        b = Browser()
        b.o = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(b.jar), urllib.request.HTTPSHandler(context=noverify))
        return b

    class Stay(urllib.request.HTTPRedirectHandler):
        def redirect_request(self, *a): return None
    try: r = urllib.request.build_opener(Stay).open(urllib.request.Request(f'http://{SITE}:8081/login.php?x=1', headers={'Host': SITE})); where = r.status
    except urllib.error.HTTPError as e: where = e.headers.get('Location')
    check('http goes to https', where == f'https://{SITE}/login.php?x=1')
    b = browser()
    for path in '.htaccess', '.user.ini', '../app/config.local.php', 'app/config.local.php', '.git/HEAD', 'storage/sessions/', '../schema.sql', '../../website/index.html':
        b.go(path); check(f'{path} is not readable', b.status in (400, 403, 404))
    b.go('login.php')
    check('the pages say nothing of testing and lead to the real website', 'test-inbox' not in b.html and 'https://mpgstsa.org/' in b.html and 'localhost' not in b.html)
    check('the login cookie is for https only', all(c.secure for c in b.jar if c.name == 'mpgstsa'))

    # ---- setup
    who = dict(name='आशा Test', email='first@example.com', member_no='M-1', designation='Officer', posting='Bhopal', office='president')
    s = browser(); s.go('setup.php')
    check('setup opens before there is a member', s.status == 200)
    s.post('setup.php', setup_code='0' * 24, **who); check('a wrong setup code is refused', 'That is not the SETUP_CODE' in s.html and 'PHP 8' not in s.html)
    s.post('setup.php', setup_code=code, **who); check('empty settings are named', 'DB_NAME, DB_USER, DB_PASS, SMTP_HOST, SMTP_PASS' in s.html)
    settings(DB_HOST=DB, DB_NAME='d', DB_USER='u', DB_PASS='wrong', SMTP_HOST='host.docker.internal', SMTP_PASS='wrong', SMTP_PORT=str(ports[1]))
    s.post('setup.php', setup_code=code, **who); check('a wrong database password is explained', 'Access denied' in s.html)
    settings(DB_PASS='db-test-only')
    s.post('setup.php', setup_code=code, **who); print(*['     ' + x for x in re.findall(r'✗</b> (.*?)</li>', s.html)], sep='\n')
    check('a wrong mailbox password is explained', '535 wrong' in s.html and 'wrong</' not in s.html.split('535 wrong')[1][:4])
    check('and nobody was added', sql('SELECT COUNT(*) FROM members') == '0')
    settings(SMTP_PASS=PASSWORD, SMTP_HOST='gateway.docker.internal')
    s.post('setup.php', setup_code=code, **who); check('a mail server with the wrong certificate is refused', 'nobody was added' in s.html and not inbox)
    settings(SMTP_HOST='host.docker.internal')
    s.post('setup.php', setup_code=code, **who)
    check('setup adds the first administrator', 'The member area is ready' in s.html and sql('SELECT role, email FROM members') == 'president\tfirst@example.com')
    check('and emails them', len(inbox) == 1 and 'first@example.com' in inbox[0][0])
    check('all tables exist', len(sql('SHOW TABLES').split()) == 8)
    s.go('setup.php'); check('setup is closed afterwards', s.status == 404)
    s2 = browser(); s2.go('login.php'); s2.post('setup.php', setup_code=code, **who); check('even with the right code', s2.status == 404 and sql('SELECT COUNT(*) FROM members') == '1')

    # ---- logging in with a real email, from a slow mail server
    delay = 4
    def timed(address):
        b = browser(); b.go('login.php'); t = time.time(); b.post('login.php', email=address)
        return b, time.time() - t
    n = len(inbox)
    timed('warmup@example.com')  # PHP reads its files the first time
    m, t1 = timed('first@example.com'); u, t2 = timed('stranger@example.com')
    print(f'     member {t1:.2f} s, stranger {t2:.2f} s')
    check('a slow mail server delays nobody', m.at('verify.php') and u.at('verify.php') and t1 < 2 and t2 < 2)
    t = time.time(); m2, _ = timed('first@example.com'); check('nor a second try for the same address', time.time() - t < 2 and 'less than a minute ago' in m2.html)
    got = mail_after(n); delay = 0
    check('only the member gets a code', len(got) == 1 and 'first@example.com' in got[0][0])
    msg = got[0][1]; text = msg.get_content(); login = re.search(r'code is (\d{6})', text)[1]
    check('the email is readable in both languages', 'Dear आशा Test' in text and f'आपका कोड {login} है' in text and login in msg['Subject'] and msg['From'] == 'MPGSTSA <noreply@mpgstsa.org>')
    check('the email follows the mail rules', max(map(len, got[0][2].split(b'\r\n'))) <= 78 and msg['Message-ID'].endswith('@mpgstsa.org>') and msg['Date'] is not None and got[0][2].isascii())
    m.post('verify.php', code=login); check('the code logs in', m.at('index.php') and 'आशा Test' in m.html)
    check('logins are kept in the private folder', any((members / 'storage/sessions').iterdir()))

    # ---- an update
    m.go('version.txt'); check('the update is not there yet', m.status == 404)
    run('docker', 'exec', WEB, 'ln', '-sfn', 'v2', '/srv/deploys/current')
    m.go('version.txt'); check('the update is live', m.html == 'v2')
    m.go('index.php'); check('settings stay, and members stay logged in', m.at('index.php') and 'आशा Test' in m.html)
    check('nothing private is ever put in a folder that updates replace', not [f for v in (old, new) for f in v.rglob('*') if 'config' in f.name or f.name == 'storage'])

    # ---- one bad address, and a broken mail server, never break a page
    m.go('member_edit.php')
    n = len(inbox)
    m.post('member_edit.php', member_no='M-2', name='Two', email='nobody@example.com', designation='', posting='', position='treasurer')
    check('a refused address does not break adding a member', m.status == 200 and sql("SELECT COUNT(*) FROM members WHERE member_no = 'M-2'") == '1')
    mid = sql("SELECT id FROM members WHERE member_no = 'M-2'")
    m.go(f'member_edit.php?id={mid}')
    fields = dict(re.findall(r'<input[^>]*type="hidden"[^>]*name="(\w+)"[^>]*value="([^"]*)"', m.html)); fields.pop('csrf', None)
    m.post(f'member_edit.php?id={mid}', **{**fields, 'member_no': 'M-2', 'name': 'Two', 'email': 'two@example.com', 'designation': '', 'posting': '', 'position': 'treasurer'})
    got = mail_after(n)
    check('a refused address does not stop the next email', any('two@example.com' in g[0] for g in got))
    settings(SMTP_PASS='wrong')
    b, _ = timed('two@example.com'); check('a broken mailbox gives the same page', b.at('verify.php') and b.status == 200)
    time.sleep(1)
    log = subprocess.run(['docker', 'logs', WEB], capture_output=True, encoding='utf-8').stderr
    check('and is written in the error log, without the password', 'Emails not sent' in log and base64.b64encode(b'wrong').decode() not in log)
    bad = [l for l in log.splitlines() if re.search(r'PHP (Warning|Notice|Deprecated|Fatal)|Stack trace', l) and 'stream_socket' not in l]
    check('no PHP warnings', not bad)
    print(*bad[:5], sep='\n')
    for s in socks: s.close()

for c in WEB, DB: run('docker', 'rm', '-f', c, ok=False)
run('docker', 'network', 'rm', WEB, ok=False)
shutil.rmtree(WORK, ignore_errors=True)
try: main()
finally:
    if '--keep' not in sys.argv:
        for c in WEB, DB: run('docker', 'rm', '-f', c, ok=False)
        run('docker', 'network', 'rm', WEB, ok=False)
        shutil.rmtree(WORK, ignore_errors=True)
finish()
