"""Checks seniority lists and meeting minutes against the local copy.
Usage: python dev/test_document.py    Removes only its own documents (titles starting "Test-check")."""
import re
from datetime import date, timedelta
from local import Browser, HERE, check, finish, last_code, reset, sql

STORAGE = HERE.parent / 'storage'
stored = lambda: {p.name for p in STORAGE.glob('*')}
pdf = lambda n: b'%PDF-1.4\n%' + str(n).encode() + b'\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF'
field = lambda col, i: sql(f'SELECT {col} FROM documents WHERE id={i}')
newest = lambda: sql("SELECT MAX(id) FROM documents WHERE title LIKE 'Test-check%'")
FORM = dict(kind='seniority', title='Test-check <b>list</b> सूची', dated='2026-04-01')
FILE = {'file': ('a.pdf', pdf(1))}

def enter(who):
    b = Browser().ask(f'{who}@example.com'); b.post('verify.php', code=last_code()); return b
def send(b, page='document_edit.php', files=FILE, **change):
    b.go(page); b.post(page, files, **{**FORM, **change}); return b
def clean(): sql("DELETE FROM documents WHERE title LIKE 'Test-check%'"); reset()

clean(); before = stored()
try:
    g, p, m, t, e = map(enter, ('gs', 'president', 'member', 'treasurer', 'executive'))
    for what, change in {'no type': {'kind': ''}, 'an unknown type': {'kind': 'x'}, 'no title': {'title': 'Test-check'[:0]}, 'a title too long': {'title': 'Test-check' + 'x' * 150},
                         'a date that does not exist': {'dated': '2026-02-31'}, 'minutes of a future meeting': {'kind': 'minutes', 'dated': (date.today() + timedelta(3)).isoformat()},
                         'no file': {'files': {}}, 'a program disguised as a PDF': {'files': {'file': ('a.pdf', b'<?php echo 1;')}},
                         'a file over 10 MB': {'files': {'file': ('a.pdf', pdf(1) + b'\0' * 10_600_000)}}, 'a file far too large': {'files': {'file': ('a.pdf', b'\0' * 13_000_000)}}}.items():
        send(g, **change); check(f'refused with a message: {what}', 'class="error"' in g.html and newest() == 'NULL')
    check('refused files are not kept', stored() == before)

    send(g); i = newest(); url = f'document.php?id={i}'; edit = f'document_edit.php?id={i}'
    check('the General Secretary adds a list', g.at('documents.php?done=saved') and i != 'NULL')
    check('it is stored under a random name', bool(re.fullmatch(r'[0-9a-f]{32}\.pdf', field('file', i))) and len(stored() - before) == 1)
    send(g); check('the same document twice is refused', 'already listed' in g.html and newest() == i and len(stored() - before) == 1)
    big = pdf(2) + b'\0' * 9_000_000
    send(p, files={'file': ('b.pdf', big)}, kind='minutes', title='Test-check minutes', dated='2026-10-02'); j = newest()
    p.go(f'document.php?id={j}'); check('the President adds minutes of 9 MB', j != i and p.raw == big)

    for who, b in (('member', m), ('Treasurer', t), ('Executive Council member', e)):
        b.go('documents.php'); listed = 'Test-check minutes' in b.html and '01-04-2026' in b.html
        check(f'the {who} sees the list, without the buttons to change it', listed and 'document_edit' not in b.html)
        b.go(url); check(f'the {who} opens the file', b.raw == FILE['file'][1])
        b.go(edit); check(f'the {who} cannot open the change page', b.status == 403)
        b.go('grievance_new.php'); b.post(edit, action='remove', sure='1'); check('or remove it', b.status == 403 and field('removed', i) == '0')
        b.go('grievance_new.php'); b.post('document_edit.php', FILE, **{**FORM, 'title': 'Test-check forged'}); check('or add one', b.status == 403 and newest() == j)
    m.go('documents.php'); check('typed text cannot insert code into the page', '<b>list' not in m.html and '&lt;b&gt;list' in m.html)
    m.go('index.php'); check('the member page leads to it', 'documents.php' in m.html)
    v = Browser(); v.go(url); check('a visitor is sent to the login', v.at('login.php') and b'%PDF' not in v.raw)
    v.ask('other@example.com'); v.post('verify.php', code=last_code()); check('and gets the file after logging in', v.raw == FILE['file'][1])
    sql("UPDATE members SET status='inactive' WHERE member_no='TEST-008'"); v.go(url); check('a removed member can no longer open it', b'%PDF' not in v.raw)
    sql("UPDATE members SET status='active' WHERE member_no='TEST-008'")
    v = Browser(); v.go('storage/' + field('file', i)); check('the file has no public address', v.status == 404)
    for odd in ('0', 'x', '-1', '999999'): m.go(f'document.php?id={odd}'); check(f'a wrong number is refused: {odd}', m.status == 403)

    old = field('file', i); send(p, edit, files={}, title='Test-check corrected')
    check('the President corrects the title, and the file stays', field('title', i) == 'Test-check corrected' and field('file', i) == old)
    send(p, edit, files={'file': ('c.pdf', pdf(3))}); m.go(url)
    check('the file can be replaced, and the old one is deleted', m.raw == pdf(3) and old not in stored())
    g.go(edit); g.post(edit, title='Test-check forged', csrf='bad'); check('a forged change is refused', 'forged' not in field('title', i))
    g.go(edit); g.post(edit, action='remove'); check('removing needs the box ticked', field('removed', i) == '0' and 'class="error"' in g.html)
    gone = field('file', i); g.go(edit); g.post(edit, action='remove', sure='1'); m.go(url)
    check('removing deletes the file and closes the link', field('removed', i) == '1' and gone not in stored() and m.status == 403)
    m.go('documents.php'); check('and takes it off the list', f'id={i}"' not in m.html)
    check('who removed it is recorded', field('changed_by', i) == sql("SELECT id FROM members WHERE member_no='TEST-003'"))
    m.go('documents.php?lang=hi'); check('the Hindi page works', 'वरिष्ठता सूचियाँ' in m.html and 'बैठक दिनांक' in m.html)
    g.go('document_edit.php?lang=hi'); check('the Hindi form works', 'दस्तावेज़ जोड़ें' in g.html and '10 MB' in g.html)
finally:
    sql("UPDATE members SET status='active' WHERE member_no='TEST-008'")
    clean()
    for f in stored() - before: (STORAGE / f).unlink()
finish()
