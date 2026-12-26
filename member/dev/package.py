"""Collects the login code that goes on MilesWeb. GitHub runs this for every update; see HOSTING.md.

python dev/package.py FOLDER       puts the code in FOLDER: no settings and no members' files
python dev/package.py --settings   makes release/config.local.php with new secret keys, only for a new hosting
"""
import secrets, shutil, subprocess, sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
def git(*a): return subprocess.run(['git', *a], cwd=ROOT, capture_output=True, encoding='utf-8', check=True).stdout

def build(out):
    """Only files that are on GitHub go in."""
    for f in git('ls-files', 'app', 'public', 'schema.sql').splitlines():
        if f == 'app/config.sample.php': continue
        (out / f).parent.mkdir(parents=True, exist_ok=True)
        shutil.copyfile(ROOT / f, out / f)

def settings(out):
    s = (ROOT / 'app/config.sample.php').read_text(encoding='utf-8')
    for key, value in ('SETUP_CODE', secrets.token_hex(12)), ('APP_KEY', secrets.token_hex(32)):
        assert s.count(f"'{key}' => ''") == 1
        s = s.replace(f"'{key}' => ''", f"'{key}' => '{value}'")
    out.parent.mkdir(parents=True, exist_ok=True)
    out.write_text(s, encoding='utf-8')

if __name__ == '__main__':
    if len(sys.argv) != 2: sys.exit(__doc__)
    if sys.argv[1] == '--settings':
        out = ROOT / 'release/config.local.php'
        if out.exists(): sys.exit(f'{out} exists already. It holds secret keys; delete it yourself if it was never used.')
        settings(out)
    else:
        out = Path(sys.argv[1])
        if out.exists(): sys.exit(f'{out} exists already.')
        build(out)
    print(out)
