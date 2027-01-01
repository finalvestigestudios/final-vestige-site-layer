from playwright.sync_api import sync_playwright
from pathlib import Path
import json
p=Path(__file__).resolve().parent; rows=[]
with sync_playwright() as pw:
    b=pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
    for width in (320,360,390,768,1440):
        page=b.new_page(viewport={'width':width,'height':900})
        page.route('**/*',lambda r:r.abort())
        page.set_content((p/'slot04-review.html').read_text())
        x=page.locator('#primary-cta').bounding_box()
        sw=page.evaluate('document.documentElement.scrollWidth')
        ok=sw<=width and x['x']>=0 and x['x']+x['width']<=width+.1 and x['height']>=44
        rows.append({'width':width,'scroll_width':sw,'cta_height':round(x['height'],2),'pass':ok})
        assert ok,rows
        if width==390: page.screenshot(path=str(p/'slot04-390.png'),full_page=True)
        page.close()
    b.close()
(p/'browser-results.json').write_text(json.dumps(rows,indent=2)+'\n')
print(rows)
