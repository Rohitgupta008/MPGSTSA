"""Makes the zip to upload to MilesWeb, in release/ (never on GitHub).

python dev/package.py           later updates: code only, so settings and members' files on the hosting stay
python dev/package.py --first   the first upload: also a settings file with new secret keys
"""
import secrets, subprocess, sys, zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
def git(*a): return subprocess.run(['git', *a], cwd=ROOT, capture_output=True, encoding='utf-8', check=True).stdout

def build(out, first):
    """Only files that are on GitHub go in, plus the settings file on the first upload."""
    with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as z:
        for f in git('ls-files', 'app', 'public', 'schema.sql').splitlines():
            if f != 'app/config.sample.php': z.write(ROOT / f, f)
        if first:
            s = (ROOT / 'app/config.sample.php').read_text(encoding='utf-8')
            for key, value in ('SETUP_CODE', secrets.token_hex(12)), ('APP_KEY', secrets.token_hex(32)):
                assert s.count(f"'{key}' => ''") == 1
                s = s.replace(f"'{key}' => ''", f"'{key}' => '{value}'")
            z.writestr('app/config.local.php', s)

if __name__ == '__main__':
    first = '--first' in sys.argv
    if git('status', '--porcelain', '.').strip(): sys.exit('Commit the changes first, so the package matches GitHub.')
    out = ROOT / 'release' / ('members-first-upload.zip' if first else f"members-update-{git('rev-parse', '--short', 'HEAD').strip()}.zip")
    out.parent.mkdir(exist_ok=True)
    if first and out.exists(): sys.exit(f'{out} exists already. It holds the secret keys; delete it yourself if it was never uploaded.')
    build(out, first)
    print(out)
