"""Uploads the built site to the hosting over encrypted FTP (FTPS).
Usage: FTP_SERVER=... FTP_USERNAME=... FTP_PASSWORD=... python scripts/upload.py [folder]

It keeps a list of the files it uploaded (.mpgstsa-upload.json) and only ever removes files on that list,
so anything else on the hosting is left alone. It stops if the upload account can see more than the website folder."""
import ftplib, hashlib, io, json, os, ssl, sys, time

LIST = '.mpgstsa-upload.json'
NOT_WEBSITE = {'public_html', 'mail', 'etc', 'domains', 'logs', 'ssl', 'members.mpgstsa.org', 'member', 'members', 'storage'}


class FTPS(ftplib.FTP_TLS):
    def ntransfercmd(self, cmd, rest=None):  # many servers want the data connection to reuse the login's TLS session
        conn, size = ftplib.FTP.ntransfercmd(self, cmd, rest)
        if self._prot_p:
            conn = self.context.wrap_socket(conn, server_hostname=self.host, session=self.sock.session)
        return conn, size


def connect():
    ftp = FTPS(context=ssl.create_default_context(), timeout=60)  # refuses a server whose certificate doesn't match
    ftp.connect(os.environ['FTP_SERVER'], int(os.environ.get('FTP_PORT') or 21))
    ftp.login(os.environ['FTP_USERNAME'], os.environ['FTP_PASSWORD'])
    ftp.prot_p()
    ftp.voidcmd('TYPE I')
    return ftp


def exists(ftp, path):
    try:
        ftp.voidcmd('TYPE I')
        return ftp.size(path) is not None
    except ftplib.error_perm:
        return False


def put(ftp, path, data):
    ftp.storbinary('STOR ' + path + '.part', io.BytesIO(data))
    ftp.rename(path + '.part', path)  # visitors never see a half-uploaded file


def make_folders(ftp, path, made):
    parts = path.split('/')[:-1]
    for i in range(1, len(parts) + 1):
        d = '/'.join(parts[:i])
        if d not in made:
            try: ftp.mkd(d)
            except ftplib.error_perm: pass  # already there; if not, the upload itself fails
            made.add(d)


def sync(ftp, files, state):
    names = {n.rsplit('/', 1)[-1] for n in ftp.nlst()}
    if names & NOT_WEBSITE:
        sys.exit('Stopped, nothing changed: this upload account can see more than the website folder: ' + ', '.join(sorted(names & NOT_WEBSITE)))
    if 'known' not in state:
        state['known'] = {}
        if exists(ftp, LIST):
            buf = io.BytesIO()
            ftp.retrbinary('RETR ' + LIST, buf.write)
            state['known'] = json.loads(buf.getvalue())
        if '.htaccess' in files and '.htaccess' not in state['known'] and exists(ftp, '.htaccess'):
            print('Kept the .htaccess already on the hosting. Ours was not uploaded.')
            del files['.htaccess']
    known = state['known']
    if any(p.startswith('/') or '..' in p.split('/') for p in known):
        sys.exit('Stopped, nothing changed: the list of uploaded files looks wrong.')
    digest = {p: hashlib.sha256(d).hexdigest() for p, d in files.items()}
    changed = sorted((p for p in files if known.get(p) != digest[p]), key=lambda p: (p.endswith('.html'), p))  # pages last, after their images
    gone = [p for p in known if p not in files]
    if not changed and not gone:
        return
    # note new files first, so an interrupted upload can still be tidied up later
    put(ftp, LIST, json.dumps({**{p: None for p in changed}, **known}).encode())
    made = set()
    for p in changed:
        make_folders(ftp, p, made)
        put(ftp, p, files[p])
        known[p] = digest[p]
        state['sent'] += 1
    for p in gone:
        if exists(ftp, p): ftp.delete(p)
        del known[p]
        state['removed'] += 1
    put(ftp, LIST, json.dumps(known).encode())


def main():
    root = sys.argv[1] if len(sys.argv) > 1 else 'dist'
    files = {}
    for d, _, fs in os.walk(root):
        for f in fs:
            p = os.path.join(d, f)
            files[os.path.relpath(p, root).replace('\\', '/')] = open(p, 'rb').read()
    if 'index.html' not in files:
        sys.exit('Stopped: ' + root + ' has no built website.')
    state = {'sent': 0, 'removed': 0}
    for attempt in range(1, 5):
        try:
            ftp = connect()
            sync(ftp, files, state)
            break
        except ftplib.error_perm: raise  # wrong password or no permission: trying again won't help
        except ssl.SSLCertVerificationError: raise
        except (OSError, EOFError, ftplib.Error) as e:
            if attempt == 4: raise
            print('Connection problem, trying again:', type(e).__name__)
            time.sleep(5 * attempt)
    print(state['sent'], 'files uploaded,', state['removed'], 'removed,', len(files), 'on the website')
    try: ftp.quit()
    except (OSError, EOFError, ftplib.Error): pass


if __name__ == '__main__':
    main()
