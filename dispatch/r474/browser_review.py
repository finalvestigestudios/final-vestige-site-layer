from playwright.sync_api import sync_playwright
from pathlib import Path
import json
p=Path(__file__).resolve().parent
result=[]
with sync_playwright() as w:
    b=w.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
    for width in (320,360,390,768,1440):
        page=b.new_page(viewport={'width':width,'height':900})
        page.route('**/*',lambda route:route.abort())
        page.set_content((p/'slot01-review.html').read_text())
        rect=page.locator('[data-primary=true]').bounding_box()
        actual=page.evaluate('document.documentElement.scrollWidth')
        row={'viewport':width,'scroll_width':actual,'cta_visible_horizontal':rect['x']>=0 and rect['x']+rect['width']<=width,'cta_height':rect['height']}
        result.append(row); print(row)
        if width==390: page.screenshot(path=str(p/'slot01-390.png'),full_page=True)
        page.close()
    b.close()
(p/'browser-results.json').write_text(json.dumps(result,indent=2)+'\n')
assert all(x['scroll_width']<=x['viewport'] and x['cta_visible_horizontal'] and x['cta_height']>=44 for x in result)
