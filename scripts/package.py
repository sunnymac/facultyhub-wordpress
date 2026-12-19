"""Build the installable ZIP without tests, examples, site files or Git history."""
from pathlib import Path
import sys, zipfile, hashlib, re
root=Path(__file__).resolve().parents[1]
version=re.search(r"^ \* Version: (.+)$",(root/'facultyhub.php').read_text(),re.M).group(1).strip()
out=Path(sys.argv[1] if len(sys.argv)>1 else root/'release-output'); out.mkdir(parents=True,exist_ok=True)
files=[root/x for x in ('facultyhub.php','uninstall.php','LICENSE','readme.txt','CHANGELOG.md')]
for folder in ('assets','includes','modules','integrations'):
    files.extend(x for x in (root/folder).rglob('*') if x.is_file() and x.suffix in ('.php','.js','.css'))
zpath=out/f'FacultyHub-{version}-WordPress.zip'
with zipfile.ZipFile(zpath,'w',zipfile.ZIP_DEFLATED) as z:
    for f in sorted(files): z.write(f,'facultyhub/'+f.relative_to(root).as_posix())
with zipfile.ZipFile(zpath) as z:
    assert z.testzip() is None and 'facultyhub/facultyhub.php' in z.namelist()
(out/'SHA256SUMS.txt').write_text(hashlib.sha256(zpath.read_bytes()).hexdigest()+'  '+zpath.name+'\n')
print(zpath)
