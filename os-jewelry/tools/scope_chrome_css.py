"""Build os-jewelry/assets/css/chrome-scoped.css: the shop's header + footer
styles scoped under .osj-chrome, for use on the main inventory site."""
import re, sys, tinycss2
root = sys.argv[1]
files = ['assets/css/style.css', 'assets/css/store.css', 'assets/css/responsive.css']
markup = open(f'{root}/app/views/partials/header.php').read() + open(f'{root}/app/views/partials/footer.php').read()
classes = set()
for m in re.finditer(r'class="([^"]+)"', markup):
    for c in re.split(r'\s+', re.sub(r'<\?.*?\?>', ' ', m.group(1))):
        c = c.strip()
        if re.match(r'^[A-Za-z][\w-]*$', c): classes.add(c)
classes |= {'header__nav--main', 'is-current', 'is-active', 'is-open', 'has-sub', 'overlay', 'drawer', 'drawer--left', 'icon', 'flag', 'flag--be', 'hicon', 'badge', 'currency__flag', 'currency__code'}
BASE = re.compile(r'^(\*|html|body|img|a|button|input|select|textarea|h[1-6]|ul|ol|li|p|small|svg|details|summary|nav|header|footer|aside)([:\s,>+~\[]|$)')
def keep(sel):
    sel = sel.strip()
    if sel.startswith(':root'): return True
    if 'body.' in sel or sel.startswith('html'): return False
    if BASE.match(sel) and not re.search(r'\.[A-Za-z]', sel): return True
    used = set(re.findall(r'\.([A-Za-z][\w-]*)', sel))
    return bool(used) and used <= classes | {'is-current','is-active','is-open'} and bool(used & classes)
def scope(sel):
    sel = sel.strip()
    if sel.startswith(':root'): return '.osj-chrome' + sel[5:]
    if sel == 'body' or sel.startswith('body '): return '.osj-chrome' + sel[4:]
    return '.osj-chrome ' + sel
out = []
def walk(rules, indent=''):
    for r in rules:
        if r.type == 'qualified-rule':
            sels = [s for s in tinycss2.serialize(r.prelude).split(',')]
            kept = [scope(s) for s in sels if keep(s)]
            if kept:
                out.append(indent + ', '.join(kept) + ' {' + tinycss2.serialize(r.content).strip() + '}')
        elif r.type == 'at-rule' and r.lower_at_keyword in ('media', 'supports'):
            inner = tinycss2.parse_rule_list(r.content, skip_whitespace=True, skip_comments=True)
            before = len(out)
            walk(inner, indent + '  ')
            if len(out) > before:
                out.insert(before, indent + '@' + r.lower_at_keyword + ' ' + tinycss2.serialize(r.prelude).strip() + ' {')
                out.append(indent + '}')
        elif r.type == 'at-rule' and r.lower_at_keyword == 'keyframes':
            out.append(tinycss2.serialize([r]))
for f in files:
    walk(tinycss2.parse_stylesheet(open(f'{root}/{f}', encoding='utf-8').read(), skip_whitespace=True, skip_comments=True))
head = """/* chrome-scoped.css — GENERATED from style.css, store.css and responsive.css:
   the shop's header (top bar, menu, mega menu, currency, drawer) and footer
   styles, every rule scoped under .osj-chrome. Used by the main inventory
   site (its pages show the shop's header and footer, see ChromeController).
   Regenerate after changing the header / footer styles. */
.osj-chrome { display: contents; }
.osj-chrome .header { position: sticky; top: 0; }
"""
open(f'{root}/assets/css/chrome-scoped.css', 'w').write(head + '\n'.join(out) + '\n')
print(len(out), 'lines', len(classes), 'classes')
