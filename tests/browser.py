"""Run against a disposable test page with one shortcode per layout and fictional photos."""
import sys,os
from playwright.sync_api import sync_playwright
with sync_playwright() as p:
 b=p.chromium.launch(executable_path=os.getenv("CHROME"),args=['--disable-gpu','--no-proxy-server'])
 t=b.new_page()
 t.set_default_timeout(25000)
 errors=[]
 t.on('pageerror',lambda e:errors.append(str(e)))
 t.goto(sys.argv[1])
 t.locator('.fh-directory').nth(11).wait_for()
 assert t.locator('.fh-directory').count()==12
 assert t.locator('.fh-photo').count()>=12
 print(b.version, t.locator('.fh-card').count(),'cards',flush=True)
 for width in [320,360,375,393,430,768,1024,1366,1920]:
  t.set_viewport_size(dict(width=width,height=760))
  assert t.evaluate('document.documentElement.scrollWidth')<=width,width
  bad=t.eval_on_selector_all('.fh-card,.fh-photo',"""nodes=>nodes.filter(n=>n.scrollWidth>n.clientWidth+1||n.getBoundingClientRect().width>n.parentElement.clientWidth+1).map(n=>n.closest('.fh-directory').className)""")
  assert not bad,(width,bad[:5])
  for i in range(12):
   trigger=t.locator('.fh-directory').nth(i).locator('.fh-preview').first
   trigger.focus()
   t.keyboard.press('Enter')
   t.locator('dialog .fh-full').wait_for()
   assert t.evaluate("document.activeElement.matches('.fh-close')")
   assert t.eval_on_selector('dialog','d=>{let r=d.getBoundingClientRect();return r.left>=0 && r.right<=innerWidth+1 && r.top>=0 && r.bottom<=innerHeight+1 && d.scrollWidth<=d.clientWidth+1}')
   t.keyboard.press('Escape')
   t.locator('dialog').wait_for(state='detached')
   assert trigger.evaluate('e=>e===document.activeElement')
  print(width,'12 layouts and keyboard dialogs passed',flush=True)
 s=t.locator('.fh-search').first
 s.fill('zzzznomatches')
 assert t.locator('.fh-directory').first.locator('.fh-card:visible').count()==0
 s.fill('')
 t.locator('.fh-button').first.click()
 t.locator('.fh-full').wait_for()
 assert not errors,errors
 print("Search and profile OK")
