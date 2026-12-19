from playwright.sync_api import sync_playwright
import pathlib, subprocess, os, tempfile
root=pathlib.Path(__file__).parent
html=subprocess.check_output(['php',str(root/'display-admin-fixture.php')],text=True)
with tempfile.TemporaryDirectory() as d:
 subprocess.run(['php',str(root/'directory-design.php')],env={**os.environ,'FH_VISUAL_FIXTURES':d},check=True,stdout=subprocess.DEVNULL)
 with sync_playwright() as p:
  b=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox'])
  page=b.new_page(viewport={'width':1366,'height':850});errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
  page.set_content(html)
  for view,count in [('card',6),('quick',8),('full',8)]:
   gal=page.locator(f'[data-fh-gallery={view}]')
   if not gal.evaluate('(e)=>e.open'): gal.locator('summary').first.click()
   desktop=gal.locator('[data-fh-device-panel=desktop]');mobile=gal.locator('[data-fh-device-panel=mobile]')
   assert desktop.locator('input').count()==count and mobile.locator('input').count()==count
   assert mobile.is_hidden()
   first=desktop.locator('input:checked').input_value()
   gal.locator('[data-fh-device=mobile]').click()
   mobile.locator('input[value="'+('feature' if view=='card' else 'accordion')+'"]').check()
   assert desktop.locator('input:checked').input_value()==first
   frame=gal.frame_locator('iframe');frame.get_by_text('Dr. Alex Morgan').wait_for()
   assert gal.locator('iframe').evaluate('(e)=>e.clientWidth')==375
   if view!='card':
    section=frame.locator('details.fhr-profile-section:not(.fhr-highlight-only)').first
    assert not section.evaluate('(e)=>e.open')
    section.locator('summary').click();assert section.evaluate('(e)=>e.open')
   gal.locator('[data-fh-device=desktop]').click();desktop.locator('input').last.check()
   frame.get_by_text('Dr. Alex Morgan').wait_for()
   assert mobile.locator('input:checked').input_value()==('feature' if view=='card' else 'accordion')
   assert gal.locator('iframe').evaluate('(e)=>e.clientWidth')>=768
   data=gal.evaluate('(e)=>Object.fromEntries(new FormData(e.closest("form")))')
   assert data[f'{view}[mobile]']==('feature' if view=='card' else 'accordion')
   print(f'PASS gallery {view}: {count} visual options per device, independent selection, sample rendering, form serialization')
  page.set_viewport_size({'width':375,'height':800});assert page.evaluate('document.documentElement.scrollWidth<=innerWidth');print('PASS gallery admin 375px no document overflow')
  for f in sorted(pathlib.Path(d).glob('*.html')):
   if f.stem=='mixed':continue
   for w in (320,375,768,1366):
    page.set_viewport_size({'width':w,'height':850});page.set_content(f.read_text())
    assert page.evaluate('document.documentElement.scrollWidth<=innerWidth'),(f.stem,w)
    if f.stem.endswith('accordion'):
     section=page.locator('details.fhr-profile-section:not(.fhr-highlight-only)').first
     assert not section.evaluate('(e)=>e.open');section.locator('summary').click();assert section.evaluate('(e)=>e.open')
    assert page.get_by_text('Example professor').first.is_visible(),(f.stem,w)
   print(f'PASS {f.stem}: 320, 375, 768, 1366px')
  page.set_viewport_size({'width':375,'height':850});page.set_content((pathlib.Path(d)/'mixed.html').read_text());section=page.locator('details.fhr-profile-section:not(.fhr-highlight-only)').first
  assert not section.evaluate('(e)=>e.open');page.set_viewport_size({'width':1366,'height':850});page.wait_for_timeout(100);assert section.evaluate('(e)=>e.open');assert section.locator('.fhr-section-body').is_visible();print('PASS mixed accordion/sidebar resizing preserves visible fields')
  assert not errors,errors
  b.close()
