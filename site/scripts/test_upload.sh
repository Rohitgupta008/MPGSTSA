#!/bin/bash
# Tests upload.py against a throwaway Pure-FTPd server. Runs on GitHub, needs sudo and pure-ftpd.
set -euo pipefail
cd "$(dirname "$0")"
T=$(mktemp -d); W=$T/web; mkdir -p "$W/cgi-bin"; chmod 755 "$T"
openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=localhost -addext subjectAltName=DNS:localhost -keyout "$T/key" -out "$T/crt" 2>/dev/null
sudo mkdir -p /etc/ssl/private; cat "$T/key" "$T/crt" | sudo tee /etc/ssl/private/pure-ftpd.pem >/dev/null
sudo useradd -d "$W" webtest; PW=$(openssl rand -hex 12); echo "webtest:$PW" | sudo chpasswd
sudo systemctl stop pure-ftpd 2>/dev/null || true
echo keep > "$W/cgi-bin/keep.txt"; echo theirs > "$W/.htaccess"; echo default > "$W/index.html"
sudo chown -R webtest "$W"
sudo "$(command -v pure-ftpd || echo /usr/sbin/pure-ftpd)" -B -A -Y 2 -S 127.0.0.1,2121 -l unix -u 100
sleep 1
export FTP_SERVER=localhost FTP_PORT=2121 FTP_USERNAME=webtest FTP_PASSWORD=$PW SSL_CERT_FILE=$T/crt
is() { [ "$(sudo cat "$W/$1")" = "$2" ] || { echo "FAILED: $1 is not '$2'"; exit 1; }; }
no() { if sudo test -e "$W/$1"; then echo "FAILED: $1 is still there"; exit 1; fi; }
S=$T/site; mkdir -p "$S/a/b"; echo one > "$S/index.html"; echo pic > "$S/a/b/p c.webp"; echo ours > "$S/.htaccess"
python3 upload.py "$S"
is index.html one; is "a/b/p c.webp" pic; is .htaccess theirs; is cgi-bin/keep.txt keep
echo two > "$S/index.html"; rm "$S/a/b/p c.webp"; echo new > "$S/a/n.html"
python3 upload.py "$S"
is index.html two; is a/n.html new; no "a/b/p c.webp"; is cgi-bin/keep.txt keep; is .htaccess theirs
python3 upload.py "$S" | grep -q '^0 files uploaded, 0 removed' || { echo 'FAILED: unchanged files were sent again'; exit 1; }
if FTP_PASSWORD=wrong python3 upload.py "$S" 2>/dev/null; then echo 'FAILED: wrong password accepted'; exit 1; fi
if env -u SSL_CERT_FILE python3 upload.py "$S" 2>/dev/null; then echo 'FAILED: unknown certificate accepted'; exit 1; fi
sudo -u webtest mkdir "$W/public_html"; echo three > "$S/index.html"
if python3 upload.py "$S"; then echo 'FAILED: ran in the main hosting folder'; exit 1; fi
is index.html two
echo 'All upload tests passed'
