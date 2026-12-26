"""Checks managing members against the local copy.
Usage: python dev/test_member.py    Removes only its own members (member-test-...@example.com) and puts the made-up officers back."""
import html, re
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from local import Browser, check, finish, last_code, mails, reset, sql

ONE, TWO = 'member-test-1@example.com', 'member-test-2@example.com'
OFFICERS = "('TEST-001','TEST-002','TEST-003','TEST-004','TEST-006','TEST-007')"
last_log = sql('SELECT COALESCE(MAX(id),0) FROM member_log')
kept = sql(f"SELECT member_no, name, email, designation, posting, role, council, status FROM members WHERE member_no IN {OFFICERS}")

def restore():
    for row in kept.splitlines():
        no, name, email, desig, post, role, council, status = row.split('\t')
        sql(f"UPDATE members SET name='{name}', email='{email}', designation='{desig}', posting='{post}', role='{role}', council='{council}', status='{status}' WHERE member_no='{no}'")
def clean():
    sql(f"DELETE FROM member_log WHERE id > {last_log}; DELETE FROM members WHERE email LIKE 'member-test-%'"); restore(); reset()

def enter(email):
    b = Browser().ask(email if '@' in email else f'{email}@example.com'); b.post('verify.php', code=last_code()); return b
get = lambda col, no: sql(f"SELECT {col} FROM members WHERE member_no='{no}'")
ident = lambda no: get('id', no)
url = lambda no: f'member_edit.php?id={ident(no)}'
pos = lambda no: get("CONCAT(role,' ',council)", no)
newest = lambda n=1: '\n'.join(Path(m).read_text(encoding='utf-8') for m in mails()[-n:])
def save(b, page, **change):
    """Sends the form as shown on the page, with some changes."""
    b.go(page)
    shown = {k: html.unescape(v) for k, v in re.findall(r'<input (?:id="\w+" |type="hidden" )name="(\w+)"[^>]*? value="([^"]*)"', b.html) if k not in ('csrf', 'note')}
    sel = re.search(r'value="(\w+)" selected', b.html)
    b.post(page, **{**shown, **({'position': sel[1]} if sel else {}), **change}); return b
NEW = dict(member_no='TEST-801', name='Test <b>New</b> सदस्य', email=ONE.upper(), designation='', posting='Test Circle 8')

clean()
try:
    g, p = enter('gs'), enter('president')
    for who in ('member', 'treasurer', 'executive'):
        b = enter(who); shut = True
        for page in ('members.php', 'member_edit.php', url('TEST-001'), 'members_add.php'):
            b.go(page); shut &= b.status == 403
        b.go('grievance_new.php'); b.post(url('TEST-001'), action='remove', note='x'); shut &= b.status == 403
        b.go('grievance_new.php'); b.post('member_edit.php', **NEW); shut &= b.status == 403
        b.go('index.php'); check(f'the {who} cannot open or change members', shut and 'members.php' not in b.html and get('status', 'TEST-001') == 'active')
    v = Browser(); v.go('members.php'); check('a visitor is sent to the login', v.at('login.php'))

    for what, change in {'no number': {'member_no': ''}, 'no name': {'name': ' '}, 'a wrong email': {'email': 'x'}, 'a number in use': {'member_no': 'TEST-001'},
                         'an email in use': {'email': 'MEMBER@example.com'}, 'a name too long': {'name': 'x' * 121}, 'an unknown position': {'position': 'king'}}.items():
        save(g, 'member_edit.php', **{**NEW, **change}); check(f'refused with a message: {what}', 'class="error"' in g.html and ident('TEST-801') == '')
    save(g, 'member_edit.php', **NEW)
    check('a member is added, and told by email', get('email', 'TEST-801') == ONE and pos('TEST-801') == 'member none' and ONE in newest() and 'TEST-801' in newest())
    check('typed text cannot insert code into the page', '<b>New' not in g.html and '&lt;b&gt;New' in g.html)
    x = enter(ONE); check('the new member can log in', x.at('index.php') and 'TEST-801' in x.html)

    save(p, url('TEST-801'), posting='Test Circle 9', position='cadre')
    check('the President corrects the posting and sets the council', get('posting', 'TEST-801') == 'Test Circle 9' and pos('TEST-801') == 'member cadre')
    check('the history shows both, and who did it', 'Test Circle 8 → <b>Test Circle 9' in p.html and 'Cadre Council member' in p.html and 'Test President' in p.html)
    x.go('grievances.php'); check('a council member can read grievances at once', 'From members' in x.html)
    save(g, url('TEST-801'), position='member'); x.go('grievances.php'); check('and no longer after leaving the council', 'From members' not in x.html)
    n = len(mails()); save(g, url('TEST-801'), email=TWO)
    check('a changed email tells both addresses, without naming the new one to the old', len(mails()) == n + 2 and ONE in newest(2) and TWO in newest() and TWO not in Path(mails()[-2]).read_text(encoding='utf-8'))
    x.go('index.php'); check('and logs the member out', x.at('login.php'))
    reset(); n = len(mails()); Browser().ask(ONE); check('the old address gets no code', len(mails()) == n)
    x = enter(TWO); check('the new address works', x.at('index.php'))

    g.go(url('TEST-801')); stale = g.html
    save(p, url('TEST-801'), designation='Changed first'); g.html = stale
    g.post(url('TEST-801'), version=re.search(r'name="version" value="(\w+)"', stale)[1], member_no='TEST-801', name='Lost', email=TWO, position='member')
    check('two administrators cannot overwrite each other unseen', get('name', 'TEST-801') != 'Lost' and 'Changed first' in g.html and 'while you were working' in g.html)
    g.go(url('TEST-801')); g.post(url('TEST-801'), csrf='bad', action='remove', note='x'); check('a forged change is refused', get('status', 'TEST-801') == 'active')

    save(g, url('TEST-801'), position='treasurer')
    check('giving an office that is held asks first', pos('TEST-801') == 'member none' and 'Test Treasurer' in g.html and 'name="replace"' in g.html and 'value="treasurer" selected' in g.html)
    save(g, url('TEST-801'), position='treasurer', replace='treasurer')
    check('then the holder is replaced', pos('TEST-801') == 'treasurer none' and pos('TEST-002') == 'member none')
    check('and both histories show it', sql(f"SELECT COUNT(*) FROM member_log WHERE id > {last_log} AND what='position' AND 'treasurer' IN (old_value, new_value)") == '2')
    x.go('applications.php'); check('the new Treasurer has the duties', x.status == 200 and 'payments to confirm' in x.html)

    me = url('TEST-003')
    g.go(me); check('own email, position and access are not offered', 'name="position"' not in g.html and 'name="email"' not in g.html and 'value="remove"' not in g.html)
    save(g, me, posting='Test Division 2', position='member', email='member-test-9@example.com')
    check('and cannot be forced, while the posting changes', get('posting', 'TEST-003') == 'Test Division 2' and pos('TEST-003') == 'general_secretary none' and get('email', 'TEST-003') == 'gs@example.com')
    g.go(me); g.post(me, action='remove', note='x'); check('nor can own access be removed', get('status', 'TEST-003') == 'active' and 'class="error"' in g.html)
    save(g, url('TEST-801'), position='general_secretary', replace='general_secretary'); check('own office cannot be given away', pos('TEST-801') == 'treasurer none' and 'You hold this office' in g.html)

    # after an election: one administrator appoints the other's successor, who appoints the first one's
    save(g, url('TEST-006'), position='president', replace='president'); check('the General Secretary appoints a new President', pos('TEST-006') == 'president none' and pos('TEST-004') == 'member none')
    p.go('members.php'); check('the earlier President loses the page at once', p.status == 403)
    q = enter('executive'); save(q, url('TEST-007'), position='general_secretary', replace='general_secretary')
    check('who appoints a new General Secretary', pos('TEST-007') == 'general_secretary none' and pos('TEST-003') == 'member none')
    restore(); sql(f"UPDATE members SET role='member' WHERE member_no='TEST-801'")

    lost = 0
    for _ in range(4):  # both remove each other at the same moment
        g, p = enter('gs'), enter('president'); g.go(url('TEST-004')); p.go(url('TEST-003')); a, b = url('TEST-004'), url('TEST-003')
        with ThreadPoolExecutor(2) as two: list(two.map(lambda c: c[0].post(c[1], action='remove', note='race'), ((g, a), (p, b))))
        left = sql("SELECT COUNT(*) FROM members WHERE role IN ('general_secretary','president') AND status='active'"); lost += left != '1'
        restore(); reset()
    check('if both remove each other at once, exactly one remains', lost == 0)
    g, p, x = enter('gs'), enter('president'), enter(TWO)

    save(p, url('TEST-801'), position='office_bearer'); y = url('TEST-801')
    p.go(y); p.post(y, action='remove', note=' '); check('removing access needs a reason', get('status', 'TEST-801') == 'active' and 'write the reason' in p.html)
    p.go(y); p.post(y, action='remove', note='Retired <i>x</i>'); x.go('index.php')
    check('removing access logs out at once and takes the office', x.at('login.php') and pos('TEST-801') == 'member none' and get('status', 'TEST-801') == 'inactive' and '&lt;i&gt;' in p.html)
    save(p, y, position='president', replace='president'); check('someone without access cannot be given an office', pos('TEST-801') == 'member none' and pos('TEST-004') == 'president none')
    p.go(y); p.post(y, action='restore', note='Back'); reset(); x = enter(TWO); check('access can be restored', x.at('index.php'))
    sql("UPDATE members SET role='member' WHERE member_no='TEST-002'"); g.go('members.php'); check('an empty office is pointed out', 'Nobody holds this office now: Treasurer' in g.html); restore()

    def paste(text, **more): g.go('members_add.php'); g.post('members_add.php', rows=text, **more)
    good = 'No.\tName\tEmail\tDesignation\tPosting\r\nTEST-811\tTest Paste One\tmember-test-11@example.com\tJoint Commissioner\tIndore, "A" Circle\r\nTEST-812\t"Test\nTwo"\tMember-Test-12@example.com\r\n\r\n'
    paste(good.replace('TEST-812', 'TEST-811').replace('member-test-11@', 'member@'), action='add')
    check('one wrong row stops the whole list, naming the rows', ident('TEST-811') == '' and 'Row 2:' in g.html and 'Row 3:' in g.html)
    paste('TEST-811,Test,member-test-11@example.com', action='add'); check('commas instead of columns are refused', ident('TEST-811') == '' and 'class="error"' in g.html)
    paste('\n'.join(f'M{i}\tT\tmember-test-b{i}@example.com' for i in range(501)), action='add'); check('more than 500 rows are refused', ident('M1') == '' and 'at most 500' in g.html)
    paste(good); check('a right list is shown first, without the headings', ident('TEST-811') == '' and 'Add 2 members' in g.html and '<td>Test Two</td>' in g.html)
    n = len(mails()); g.go('members_add.php'); g.post('members_add.php', rows=good, action='add')
    check('then added, without emails', get('posting', 'TEST-811') == 'Indore, "A" Circle' and get('email', 'TEST-812') == 'member-test-12@example.com' and len(mails()) == n and '2 members added' in g.html)
    many = '\n'.join(f'TEST-B{i}\tTest\tmember-test-b{i}@example.com' for i in range(500))
    paste(many, action='add'); check('500 at once work', sql("SELECT COUNT(*) FROM members WHERE member_no LIKE 'TEST-B%'") == '500')
    g.go('members.php?lang=hi'); check('the Hindi list works', 'सदस्य जोड़ें' in g.html and 'कैडर काउंसिल सदस्य' in g.html)
    save(g, url('TEST-801'), position='president'); check('the Hindi question works', 'वर्तमान अध्यक्ष: <b>Test President' in g.html)
finally:
    clean()
finish()
