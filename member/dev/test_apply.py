"""Checks the membership application from start to finish against the local copy.
Usage: python dev/test_apply.py    Removes only its own made-up applicants (apply-test-...@example.com)."""
import re, struct, zlib
from datetime import date, timedelta
from pathlib import Path
from local import Browser, HERE, check, finish, last_code, mails, reset, sql

ONE, TWO = 'apply-test-1@example.com', 'apply-test-2@example.com'

def clean():
    sql("DELETE FROM applications WHERE email LIKE 'apply-test-%'; DELETE l FROM member_log l JOIN members m ON m.id = l.member_id WHERE m.email LIKE 'apply-test-%'; DELETE FROM members WHERE email LIKE 'apply-test-%'")
    reset()

def png(shade):
    chunk = lambda t, d: struct.pack('>I', len(d)) + t + d + struct.pack('>I', zlib.crc32(t + d))
    return b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', 60, 80, 8, 0, 0, 0, 0)) + chunk(b'IDAT', zlib.compress((b'\0' + bytes([shade]) * 60) * 80)) + chunk(b'IEND', b'')

PDF = b'%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF'
FORM = dict(name='Test <b>Applicant</b> परीक्षण', joined_on='2012-04-02', first_post='Inspector, Test Circle', cadre_on='2020-06-15',
            cadre_posting='Test Circle 4', posting='Test Circle 9', designation='Assistant Commissioner', mobile='+91 98765 43210',
            address='1 Test Road\nNear Test Park', interests='Chess', introduction='A made-up person.', payment_ref='UTRTEST123456',
            payment_on='2026-12-20', agree='1')
FILES = dict(id_card=('card.pdf', PDF), photo=('me.png', png(120)))
state = lambda email: sql(f"SELECT status, payment_confirmed FROM applications WHERE email='{email}'").replace('\t', ' ')
app_id = lambda email: sql(f"SELECT id FROM applications WHERE email='{email}'")
stored = lambda: {p.name for p in (HERE.parent / 'storage').glob('*')}
newest = lambda n=1: '\n'.join(Path(m).read_text(encoding='utf-8') for m in mails()[-n:])

def enter(email, page='login.php'):
    b = Browser().ask(email, page); b.post('verify.php', code=last_code()); return b

clean(); before = stored()
try:
    x = Browser(); x.go('apply.php')
    check('applying starts by checking the email address', 'name="email"' in x.html and 'name="mobile"' not in x.html)
    x.post('apply.php', FILES, **FORM)
    check('the form cannot be sent without a checked email', state(ONE) == '' and stored() == before)
    n = len(mails()); m = Browser().ask('member@example.com', 'apply.php')
    check('an existing member is told by email, without a code', m.at('verify.php') and len(mails()) == n + 1 and 'already a member' in newest() and not re.search(r'\d{6}', newest()))

    a = enter(ONE, 'apply.php')
    check('a checked email opens the form', a.at('apply.php') and 'name="mobile"' in a.html and ONE in a.html)
    a.go('index.php'); check('an applicant cannot open the member page', a.at('login.php'))
    a.go('applications.php'); check('or the approval list', a.at('login.php'))

    def bad(what, files=FILES, **change):
        a.go('apply.php'); a.post('apply.php', files, **{**FORM, **change})
        check(f'refused: {what}', 'class="wrong"' in a.html and state(ONE) == '')
    bad('an empty name', name=' ')
    check('what was typed is kept, and shown safely', 'Test Circle 9' in a.html)
    bad('a wrong mobile number', mobile='12345')
    bad('a future payment date', payment_on=(date.today() + timedelta(3)).isoformat())
    bad('a date that does not exist', joined_on='2012-02-31')
    bad('cadre entry before joining', cadre_on='2010-01-01')
    bad('a strange payment reference', payment_ref="1' OR 1=1")
    bad('no files', files={})
    bad('a program disguised as a photo', files={**FILES, 'photo': ('me.png', b'<?php echo 1;')})
    bad('a PDF as the photo', files={**FILES, 'photo': ('me.png', PDF)})
    bad('a file over 5 MB', files={**FILES, 'photo': ('me.png', png(1) + b'\0' * 5_300_000)})
    a.go('apply.php'); a.post('apply.php', {**FILES, 'photo': ('me.png', b'\0' * 13_000_000)}, **FORM)
    check('refused with a clear message: files far too large', 'too large' in a.html)
    check('refused files are not kept', stored() == before)

    a.go('apply.php'); a.post('apply.php', FILES, **FORM)
    check('a complete application is accepted', state(ONE) == 'submitted 0' and 'Application received' in a.html)
    check('the applicant and the Treasurer are emailed', ONE in newest(2) and 'treasurer@example.com' in newest(2))
    check('officer emails carry no personal details', 'Applicant' not in newest())
    check('both files are stored under random names', len(stored() - before) == 2)
    page = a.html; a.html = page; a.post('apply.php', FILES, **{**FORM, 'name': 'Changed'})
    check('it cannot be changed after sending', 'Changed' not in sql(f"SELECT name FROM applications WHERE email='{ONE}'") and len(stored() - before) == 2)

    i = app_id(ONE); url = f'application.php?id={i}'
    t, g, p = enter('treasurer@example.com'), enter('gs@example.com'), enter('president@example.com')
    t.go('applications.php'); g.go('applications.php')
    check('only the Treasurer sees it first', f'id={i}"' in t.html and f'id={i}"' not in g.html)
    g.go(url); check('the General Secretary cannot open it before payment', g.status == 403)
    p.go(url); check('the President cannot open it', p.status == 403)
    t.go(url)
    check('the Treasurer sees the payment but not private details', 'UTRTEST123456' in t.html and '9876543210' not in t.html and 'Test Road' not in t.html and ONE not in t.html)
    check('typed text cannot insert code into the page', '<b>Applicant' not in t.html and '&lt;b&gt;Applicant' in t.html)
    t.go(f'file.php?id={i}&kind=id_card'); check('the Treasurer cannot open the identity card', t.status == 403)
    t.go(url); t.post(url, action='approve', member_no='X1'); check('the Treasurer cannot approve', state(ONE) == 'submitted 0')
    t.go(url); t.post(url, action='confirm')
    check('the Treasurer confirms the payment', state(ONE) == 'submitted 1' and t.at('applications.php?done=1') and 'gs@example.com' in newest())
    t.go(url); check('and it leaves the Treasurer\'s list', t.status == 403)

    g.go(url)
    check('the General Secretary sees every detail', all(s in g.html for s in ('9876543210', 'Test Road', ONE, 'परीक्षण', 'Test Treasurer')))
    g.go(f'file.php?id={i}&kind=photo'); check('and the photograph', g.raw == FILES['photo'][1])
    g.go(f'file.php?id={i}&kind=id_card'); check('and the identity card', g.raw == PDF)
    g.go(f'file.php?id={i}&kind=name'); check('but no other kind of file', g.status == 403)
    g.go(url); g.post(url, action='return', note=''); check('returning needs a reason', state(ONE) == 'submitted 1')
    g.go(url); g.post(url, action='return', note='Please send a clearer photo')
    check('it is returned, and the reason is emailed', state(ONE) == 'returned 1' and 'clearer photo' in newest())
    a.go('apply.php'); check('the applicant sees the reason and the filled form', 'clearer photo' in a.html and 'Test Circle 9' in a.html)
    old = stored(); new = png(200)
    a.post('apply.php', {'photo': ('new.png', new)}, **{**FORM, 'address': '2 New Road'})
    check('a correction keeps the confirmed payment', state(ONE) == 'submitted 1')
    check('the old photograph is deleted, the identity card kept', len(stored()) == len(old) and len(stored() - old) == 1)
    g.go(url); check('the General Secretary sees the correction', '2 New Road' in g.html)
    g.post(url, action='return', note='Wrong payment reference')
    a.go('apply.php'); a.post('apply.php', {}, **{**FORM, 'payment_ref': 'UTRTEST999999'})
    check('a changed payment goes back to the Treasurer', state(ONE) == 'submitted 0')
    t.go(url); t.post(url, action='confirm')

    g.go(url); g.post(url, action='approve', member_no='TEST-001')
    check('a member number already in use is refused', state(ONE) == 'submitted 1' and 'already belongs' in g.html)
    g2 = Browser(); g2.jar, g2.o = g.jar, g.o; g2.go(url)
    g.go(url); g.post(url, action='approve', member_no='TEST-901')
    check('the General Secretary approves', state(ONE) == 'approved 1' and 'TEST-901' in newest())
    g2.post(url, action='approve', member_no='TEST-902')
    check('the member history starts with the approval', sql(f"SELECT l.what, l.note = 'APP-{i.zfill(4)}' FROM member_log l JOIN members m ON m.id = l.member_id WHERE m.email='{ONE}'") == 'added\t1')
    check('approving twice makes only one member', sql(f"SELECT COUNT(*) FROM members WHERE email='{ONE}'") == '1')
    g.go(f'file.php?id={i}&kind=id_card'); check('documents close after approval', g.status == 403)
    sql(f"DELETE FROM login_codes WHERE email='{ONE}'"); new_member = enter(ONE)
    check('the new member can log in', new_member.at('index.php') and 'TEST-901' in new_member.html and 'applications.php' not in new_member.html)

    b = enter(TWO, 'apply.php'); b.post('apply.php', FILES, **{**FORM, 'payment_ref': 'UTRTEST999999'})
    t.go(f'application.php?id={app_id(TWO)}'); check('the Treasurer is warned about a repeated payment reference', 'same payment reference' in t.html)
    t.go(f'application.php?id={app_id(TWO)}&lang=hi'); check('switching language stays on the application', f'id={app_id(TWO)}' in t.url and 'भुगतान की पुष्टि करें' in t.html)

    j = app_id(TWO); two = f'application.php?id={j}'
    t.go(two); check('the Treasurer has no Reject button', 'value="reject"' not in t.html)
    t.post(two, action='reject', note='No'); check('and cannot reject', state(TWO) == 'submitted 0')
    t.go(two); t.post(two, action='confirm')
    g.go(two); g.post(two, action='reject', note=' '); check('rejecting needs a reason', state(TWO) == 'submitted 1')
    g.go(two); g.post(two, action='reject', note='Not in an <i>eligible</i> cadre')
    check('the General Secretary rejects, and the reason is emailed', state(TWO) == 'rejected 1' and TWO in newest() and 'eligible' in newest())
    b.go('apply.php'); check('the applicant sees the reason, safely, and no form', 'was not accepted' in b.html and '&lt;i&gt;eligible' in b.html and 'name="mobile"' not in b.html)
    b.post('apply.php', FILES, **FORM); check('a rejected application cannot be sent again', state(TWO) == 'rejected 1')
    g.go('applications.php'); check('the General Secretary can find it again', f'id={j}"' in g.html and 'Rejected applications' in g.html)
    t.go('applications.php'); check('the Treasurer does not see it', f'id={j}"' not in t.html)
    t.go(two); check('and cannot open it', t.status == 403)
    g.go(f'file.php?id={j}&kind=id_card'); check('its documents are closed', g.status == 403)
    g.go(two); g.post(two, action='approve', member_no='TEST-903'); check('it cannot be approved directly', state(TWO) == 'rejected 1')

    def fresh(): sql("DELETE FROM login_codes WHERE email LIKE 'apply-test-%' OR email = 'nobody@example.com'")
    same = lambda x: re.sub(r'value="\w+"|<b>[^<]+</b>', '', x.html)
    fresh(); n = len(mails()); c, d = Browser().ask(TWO), Browser().ask('nobody@example.com')
    check('member login shows an applicant the same page as a stranger', same(c) == same(d) and 'apply.php?status=1' in c.html)
    check('but emails the applicant where to look, without a code', len(mails()) == n + 1 and TWO in newest() and 'Check application status' in newest() and not re.search(r'\b\d{6}\b', newest()))
    c.post('verify.php', code='000000'); check('and does not log them in', c.at('verify.php'))
    fresh(); c, d = Browser().ask(TWO, 'apply.php?status=1'), Browser().ask('nobody@example.com', 'apply.php?status=1')
    check('checking status shows the same page to both', same(c) == same(d))
    fresh(); c = enter(TWO, 'apply.php?status=1'); check('checking status shows the decision', 'was not accepted' in c.html)
    fresh(); c = enter('nobody@example.com', 'apply.php?status=1'); check('or says there is no application', 'No application has been sent' in c.html)

    g.go(two); g.post(two, action='return', note='Please add the promotion order date')
    b.go('apply.php'); check('returning it lets the applicant correct it', state(TWO) == 'returned 1' and 'promotion order' in b.html)
    b.post('apply.php', {}, **{**FORM, 'payment_ref': 'UTRTEST999999'}); check('and send it again', state(TWO) == 'submitted 1')
    g.go(two); check('the history shows the rejection', 'Rejected (Test General Secretary)' in g.html)
finally:
    clean()
    for f in stored() - before: (HERE.parent / 'storage' / f).unlink()
finish()
