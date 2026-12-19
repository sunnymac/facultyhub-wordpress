from playwright.sync_api import sync_playwright
import pathlib, subprocess, os
html=subprocess.check_output(['php',str(pathlib.Path(__file__).with_name('display-admin-fixture.php'))],text=True)
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox'])
    for width in [375,768,1366]:
        page=browser.new_page(viewport={'width':width,'height':850});errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
        page.set_content(html)
        page.locator('#fh-live-diagnostic').get_by_text('Total experience: Experience review required').wait_for()
        assert page.locator('textarea[name=fields]').count()==0
        assert page.locator('.fh-display-matrix tbody tr').count()==21
        assert page.locator('tr[data-field=total] .fh-display-rule').inner_text()=='Basic-only mode'
        page.locator('select[name=expanded]').select_option('1')
        assert page.locator('tr[data-field=total] .fh-display-rule').inner_text()==''
        page.locator('[data-fh-global-exp=hide]').click()
        assert page.locator('tr[data-field=total] .fh-display-rule').inner_text()=='Hidden globally'
        page.locator('[data-fh-global-exp=allow]').click()
        assert page.locator('tr[data-field=total] .fh-display-rule').inner_text()==''
        page.locator('input[name=full_all]').uncheck()
        assert page.locator('tr[data-field=total] input[name="full[fields][]"]').is_visible()
        page.locator('input[name=full_all]').check()
        assert page.locator('tr[data-field=total] .fh-full-auto-note').is_visible()
        page.locator('[data-fh-order-toggle]').click();assert page.locator('tr[data-field=total] .fh-display-order').first.is_visible()
        page.locator('[data-fh-order-toggle]').click()
        page.locator('[data-fh-recommended]').click()
        assert page.locator('tr[data-field=qualification] input[name="card[fields][]"]').is_checked() is False
        assert page.locator('tr[data-field=total] input[name="card[fields][]"]').is_checked()
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'),width
        assert not errors,errors
        print(f'PASS admin matrix {width}px: mode, privacy quick actions, auto full, order, recommended fields, diagnostics, overflow')
        page.close()
    browser.close()
