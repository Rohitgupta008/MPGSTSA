"""Checks the built site: every internal link, anchor and image exists, and no personal contact details are present.
Usage: python scripts/check.py [folder] [base]"""
import html, os, re, sys
from urllib.parse import unquote
root = sys.argv[1] if len(sys.argv) > 1 else 'dist'
base = sys.argv[2] if len(sys.argv) > 2 else '/'
pages = {}
for d, _, fs in os.walk(root):
    for f in fs:
        if f.endswith('.html'):
            p = os.path.join(d, f).replace('\\', '/')
            pages[p] = open(p, encoding='utf-8').read()
ids = {p: set(re.findall(r'\sid="([^"]+)"', t)) for p, t in pages.items()}
bad, n = [], 0
for p, t in pages.items():
    refs = re.findall(r'(?:href|src|data-full)="([^"]*)"', t) + [x.split()[0] for s in re.findall(r'srcset="([^"]*)"', t) for x in s.split(',')]
    for r in refs:
        r = html.unescape(r)
        if re.match(r'https?:|mailto:|tel:|data:', r) or p.endswith('mockups/home.html'): continue
        n += 1
        path, _, frag = r.partition('#')
        if r in ('', '#'): bad.append((p, r, 'goes nowhere')); continue
        if path and not path.startswith(base): bad.append((p, r, 'outside base')); continue
        q = p if not path else root + '/' + unquote(path[len(base):])
        if q.endswith('/'): q += 'index.html'
        if not os.path.isfile(q): bad.append((p, r, 'missing')); continue
        if frag and q in ids and frag not in ids[q]: bad.append((p, r, 'no such section'))
    text = re.sub(r'<(script|style).*?</\1>', '', t, flags=re.S)
    for m in re.findall(r'(?<!\d)[6-9]\d{4}\s?\d{5}(?!\d)', text):
        if re.sub(r'\s', '', m) != '9039890969': bad.append((p, m, 'phone number?'))
    for m in re.findall(r'[\w.+-]+@[\w-]+\.\w+', text):
        if m.lower() != 'mpgstsa@gmail.com': bad.append((p, m, 'email?'))
# built for mpgstsa.org: the addresses given to search engines are real pages
if os.path.isfile(root + '/sitemap.xml'):
    page = lambda a: root + re.sub(r'^https://[^/]+', '', a) + 'index.html'
    listed = {page(a) for a in re.findall(r'<loc>([^<]+)</loc>', open(root + '/sitemap.xml', encoding='utf-8').read())}
    for p in listed ^ {p for p in pages if not p.endswith('/404.html')}: bad.append((p, 'sitemap.xml', 'page and sitemap differ'))
    for p in listed & set(pages):
        if [page(a) for a in re.findall(r'<link rel="canonical" href="([^"]+)"', pages[p])] != [p]: bad.append((p, 'canonical', 'wrong address'))
print(len(pages), 'pages,', n, 'links and images checked,', len(bad), 'problems')
for b in bad[:40]: print(*b, sep=' | ')
sys.exit(bool(bad) or not pages)
