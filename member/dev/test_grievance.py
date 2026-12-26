"""Checks grievances and suggestions against the local copy.
Usage: python dev/test_grievance.py    Removes only what it sends itself (titles starting with "Check:")."""
import re
from pathlib import Path
from local import Browser, check, finish, last_code, mails, reset, sql

def clean(): sql("DELETE FROM grievances WHERE subject LIKE 'Check:%'"); reset()
def enter(who):
    b = Browser().ask(who + '@example.com'); b.post('verify.php', code=last_code()); return b
newest = lambda n=1: '\n'.join(Path(m).read_text(encoding='utf-8') for m in mails()[-n:])
status = lambda i: sql(f'SELECT status FROM grievances WHERE id={i}')
count = lambda: sql("SELECT COUNT(*) FROM grievances WHERE subject LIKE 'Check:%'")
NEW = dict(kind='grievance', topic='transfer', subject='Check: <i>posting</i> स्थानांतरण', body='Private <script>alert(1)</script>\nsecond line')

clean()
try:
    x = Browser(); x.go('grievances.php?lang=en')
    check('visitors are sent to the login', x.at('login.php'))
    x.post('login.php', email='member@example.com'); x.post('verify.php', code=last_code())
    check('and come back to the page after logging in', x.at('grievances.php'))
    m, t, g, p, o = x, enter('treasurer'), enter('gs'), enter('president'), enter('other')
    core = {'Treasurer': t, 'Executive Council member': enter('executive'), 'Cadre Council member': enter('cadre')}

    for what, change in [('no type', dict(kind='')), ('an unknown topic', dict(topic='x')), ('no title', dict(subject=' ')), ('a title too long', dict(subject='a' * 151)), ('no details', dict(body='')), ('details too long', dict(body='a' * 5001))]:
        m.go('grievance_new.php'); m.post('grievance_new.php', **{**NEW, **change})
        check(f'refused: {what}', 'class="error"' in m.html and count() == '0')
    n = len(mails()); m.go('grievance_new.php'); m.post('grievance_new.php', **NEW)
    i = sql("SELECT MAX(id) FROM grievances"); url = f'grievance.php?id={i}'
    check('a grievance is sent and gets a number', count() == '1' and re.search(r'GRV-\d{4}-\d{4}', m.html))
    check('the sender and the General Secretary are emailed', len(mails()) == n + 2 and 'member@example.com' in newest(2) and 'gs@example.com' in newest(2))
    check('the emails do not reveal the contents or, to the officer, the sender', 'posting' not in newest(2) and 'Private' not in newest(2) and 'Test Member' not in newest())
    check('typed text cannot insert code into the page', '<script>alert' not in m.html and '<i>posting' not in m.html and '&lt;script&gt;' in m.html)

    o.go(url); check('another ordinary member cannot open it', o.status == 403)
    o.go('grievances.php'); check('or see it in the list', 'posting' not in o.html)
    for who, c in core.items():
        c.go('grievances.php'); seen = 'posting' in c.html and 'Test Member' in c.html
        c.go(url); check(f'the {who} can read it, with the name', seen and 'second line' in c.html and 'Test Member' in c.html)
        check(f'the {who} has no reply form', 'name="body"' not in c.html)
        c.go('grievance_new.php'); c.post(url, body='x', status='closed'); check(f'and cannot reply', c.status == 403 and status(i) == 'received')
    sql("UPDATE members SET council='none' WHERE member_no='TEST-007'"); c.go(url); check('leaving the council ends access at once', c.status == 403)
    sql("UPDATE members SET council='cadre' WHERE member_no='TEST-007'")
    out = Browser(); out.go(url)
    check('a visitor cannot open it', out.at('login.php'))
    g.go('grievances.php'); p.go('grievances.php')
    check('the General Secretary and President see it, with the sender', all('posting' in b.html and 'Test Member' in b.html and 'needs a reply' in b.html for b in (g, p)))
    g.go(url); g.post(url, status='closed', body=''); check('closing needs a reply', status(i) == 'received')
    g.go(url); g.post(url, status='received', body='x'); check('an unknown status is refused', status(i) == 'received')
    g.go(url); g.post(url, status='in_progress', body='')
    check('it can be marked in progress without a reply', status(i) == 'in_progress' and 'member@example.com' in newest())
    p.go(url); p.post(url, status='closed', body='Settled with the office')
    check('the President can reply and close it', status(i) == 'closed' and 'Settled' not in newest())
    m.go(url); check('the sender sees the reply and who wrote it', 'Settled with the office' in m.html and 'Test President</b>, President' in m.html and 'Closed' in m.html)
    m.post(url, body='Not settled', status='closed')
    check('writing again opens it, and the sender cannot set the status', status(i) == 'received' and 'gs@example.com' in newest())

    n = len(mails()); g.go('grievance_new.php'); g.post('grievance_new.php', **{**NEW, 'kind': 'suggestion', 'subject': 'Check: from GS'})
    j = sql("SELECT MAX(id) FROM grievances"); own = f'grievance.php?id={j}'
    check("the General Secretary's own suggestion goes to the President", 'SUG-' in g.html and 'president@example.com' in newest())
    g.go(own); g.post(own, body='me', status='closed'); check('and cannot be closed by its sender', status(j) == 'received')
    m.go(own); check("a member cannot open it", m.status == 403)
    m.go(url); m.go(url, {'csrf': 'wrong', 'body': 'forged'}); check('a forged message is refused', sql(f"SELECT COUNT(*) FROM grievance_messages WHERE grievance_id={i} AND body='forged'") == '0')
    sql(f"INSERT INTO grievance_messages (grievance_id, member_id, author, body) SELECT {i}, g.member_id, 'sender', 'fill' FROM grievances g JOIN (SELECT 1 FROM members a JOIN members b LIMIT 20) z WHERE g.id={i}")
    m.go(url); m.post(url, body='one more'); check('more than 20 messages a day are refused', 'many messages today' in m.html)
    for l, names in (('en', 'the Executive Council and the Cadre Council.'), ('hi', 'पदाधिकारी, कार्यकारिणी एवं कैडर काउंसिल।')):
        m.go('grievance_new.php?lang=' + l); check(f'the form says who can read it ({l})', names in m.html)
    m.go(url + '&lang=hi'); check('the Hindi page works', 'स्थानांतरण' in m.html and 'प्राप्त' in m.html)
finally:
    sql("UPDATE members SET council='cadre' WHERE member_no='TEST-007'"); clean()
finish()
