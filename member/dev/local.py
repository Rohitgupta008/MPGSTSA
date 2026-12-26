"""Shared by the tests: a small browser and access to the local database and test emails."""
import glob, os, re, subprocess, sys, urllib.error, urllib.parse, urllib.request
from http.cookiejar import CookieJar
from pathlib import Path

HERE = Path(__file__).resolve().parent
URL = 'http://127.0.0.1:8090/'  # not localhost: Windows tries IPv6 first and waits 2 seconds each time
OUT = HERE / 'outbox'
failed = []

def sql(text):
    r = subprocess.run(['docker', 'exec', 'mpgstsa-member-db-1', 'mariadb', '-umpgstsa', '-plocal-test-only', '-N', 'mpgstsa', '-e', text],
                       cwd=HERE.parent, capture_output=True, encoding='utf-8', check=True, timeout=30)
    return r.stdout.strip()

def reset(): sql('DELETE FROM login_codes')
def mails(): return sorted(glob.glob(str(OUT / '*.txt')))

def check(name, ok):
    failed.append(name) if not ok else None
    print('ok  ' if ok else 'FAIL', name)

class Browser:
    def __init__(self):
        self.jar = CookieJar()
        self.o = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
    def go(self, path, data=None, files=None):
        body, head = urllib.parse.urlencode(data).encode() if data is not None else None, {}
        if files is not None:
            edge = 'x' + os.urandom(12).hex()
            body = b''.join(f'--{edge}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode() for k, v in data.items())
            body += b''.join(f'--{edge}\r\nContent-Disposition: form-data; name="{k}"; filename="{n}"\r\n\r\n'.encode() + c + b'\r\n' for k, (n, c) in files.items())
            body += f'--{edge}--\r\n'.encode()
            head = {'Content-Type': f'multipart/form-data; boundary={edge}'}
        try: r = self.o.open(urllib.request.Request(URL + path, body, head), timeout=30)
        except urllib.error.HTTPError as e: r = e
        self.url, self.status, self.raw = r.geturl(), r.status, r.read()
        self.html = self.raw.decode(errors='replace')
        return self.html
    def post(self, path, files=None, **data):
        page = self.html if hasattr(self, 'html') else self.go(path)
        m = re.search(r'name="csrf" value="(\w+)"', page)
        return self.go(path, {'csrf': m[1] if m else '', **data}, files)
    def ask(self, email, page='login.php'):
        self.go(page)
        self.post(page, email=email)
        return self
    def at(self, page): return self.url.endswith(page)

def last_code(): return re.search(r'code is (\d{6})', Path(mails()[-1]).read_text(encoding='utf-8'))[1]
def wrong(code): return str((int(code) + 1) % 10**6).zfill(6)


def finish():
    print('\nAll passed' if not failed else f'\n{len(failed)} failed')
    sys.exit(bool(failed))
