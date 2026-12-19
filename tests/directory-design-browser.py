from playwright.sync_api import sync_playwright
import os, pathlib, subprocess, tempfile
fixture = pathlib.Path(tempfile.gettempdir()) / "facultyhub-design-fixture.html"
subprocess.run(["php", str(pathlib.Path(__file__).with_name("directory-design.php"))], env={**os.environ,"FH_RENDER_FIXTURE":str(fixture)}, check=True)
with sync_playwright() as p:
 b=p.chromium.launch(executable_path=os.environ.get("CHROMIUM_PATH") or "/usr/bin/chromium",args=['--no-sandbox'])
 for w in [320,375,393,768,1024,1366,1920]:
  page=b.new_page(viewport={'width':w,'height':700});errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
  page.set_content(fixture.read_text()); page.wait_for_timeout(100)
  assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'),w
  expected='column' if w>=768 else 'row'
  assert page.locator('.fhr-card > .fhr-identity').evaluate('(e)=>getComputedStyle(e).flexDirection')==expected,w
  page.locator('#fhr-search').fill('no matching'); assert page.locator('.fhr-card').is_hidden();page.locator('#fhr-search').fill('Example'); assert page.locator('.fhr-card').is_visible()
  trigger=page.locator('[data-open]');trigger.click(); dialog=page.locator('dialog');assert dialog.is_visible()
  assert page.locator('.fhr-close').evaluate('(e)=>e===document.activeElement'),w
  body=page.locator('.fhr-dialog-body'); assert body.evaluate('(e)=>e.scrollHeight>e.clientHeight'),w
  body.evaluate('(e)=>e.scrollTop=e.scrollHeight');close=page.locator('.fhr-close');r=close.bounding_box();assert r['y']>=0 and r['y']+r['height']<=700,w
  page.keyboard.press('Escape');assert dialog.is_hidden(); assert trigger.evaluate('(e)=>e===document.activeElement'),w
  assert not errors,errors
  print(f'PASS {w}px: width, template switch, filters, modal scrolling, Escape, focus')
  page.close()
 b.close()
