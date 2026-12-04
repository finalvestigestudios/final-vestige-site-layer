"""Offline R465 CTA/render witness. No network, no sending, no analytics writes."""
import hashlib, json, re, sys
from pathlib import Path
from urllib.parse import urlsplit, parse_qsl, urlencode, urlunsplit
from playwright.sync_api import sync_playwright

EXPECTED = {'edition.html':'356ccccc0aa433238c523f164e7545135d63b771', 'edition.txt':'055608a79b2171e5eeab807d2f2930c2c6dce1fc'}
PATH = '/2026/11/23/utsuro-bune-1803-archives-manuscripts/'
PARAMS = {'utm_source':'dispatch','utm_medium':'email','utm_campaign':'dispatch_2026_11','utm_content':'dispatch_002_utsuro'}
BASE = 'https://finalvestige.com' + PATH

def candidate(url):
    try:
        u = urlsplit(url)
        pairs = parse_qsl(u.query, keep_blank_values=True, strict_parsing=True)
        return (u.scheme == 'https' and u.netloc == 'finalvestige.com' and u.path == PATH
                and not u.fragment and len(pairs) == len(PARAMS) and dict(pairs) == PARAMS)
    except ValueError:
        return False

def git_blob(path):
    d = path.read_bytes()
    return hashlib.sha1(f'blob {len(d)}\0'.encode()+d).hexdigest()

def main(root, out):
    out.mkdir(parents=True,exist_ok=True)
    for name, sha in EXPECTED.items():
        assert git_blob(root/name)==sha, name
    markup=(root/'edition.html').read_text(encoding='utf8')
    plain=(root/'edition.txt').read_text(encoding='utf8')
    target=BASE+'?'+urlencode(PARAMS)
    social=BASE+'?utm_source=youtube&utm_medium=organic_social&utm_campaign=fv_utsuro_bune_wp_2026_11&utm_content=drWQFvuikZo&asset_id=drWQFvuikZo'
    mutations = [BASE, social, target+'&asset_id=drWQFvuikZo', target+'&utm_source=youtube', target+'&email=qa%40example.invalid', target+'&subscriber_id=demo', target.replace('https:', 'http:'), target.replace('finalvestige.com','finalvestige.com.example.invalid'), target.replace('finalvestige.com','fake@finalvestige.com'), target+'#subscribe-blog', target.replace('/2026/11/23/','/2026/11/24/'), target.replace('dispatch_002_utsuro',''), target.replace('utm_medium=email','utm_medium=organic_social'),target.replace('utm_content=','other=')]
    assert candidate(target)
    assert candidate(BASE+'?'+urlencode(list(PARAMS.items())[::-1]))
    for v in mutations:
        assert not candidate(v), v
    assert plain.count(target)==1
    assert '[[VALID_POSTAL_ADDRESS_REQUIRED]]' in plain and '[[JETPACK_UNSUBSCRIBE_LINK_MUST_BE_VERIFIED]]' in plain
    # Presentation-only experiment, never saved to WordPress or substituted into the draft.
    repaired=markup.replace('background:#f5f1e9"><tr>', 'background:#f5f1e9;table-layout:fixed"><tr>').replace('max-width:600px;background:#ffffff', 'max-width:600px;background:#ffffff;table-layout:fixed').replace('overflow-wrap:break-word','overflow-wrap:anywhere;word-break:break-word').replace('display:inline-block;background:#263b32','display:inline-block;max-width:100%;box-sizing:border-box;white-space:normal;overflow-wrap:anywhere;background:#263b32')
    (out/'candidate-style-only.html').write_text(repaired,encoding='utf8')
    results=[]; blocked=[]
    with sync_playwright() as pw:
        browser=pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
        for variant, document in [('original',markup),('style-only',repaired)]:
          for width in [320,360,390,768,1440]:
            page=browser.new_page(viewport={'width':width,'height':900},device_scale_factor=1)
            page.route('**/*',lambda route: (blocked.append(route.request.url),route.abort()))
            page.set_content(document)
            cta=page.locator('[data-role=primary-cta]')
            assert cta.count()==1 and candidate(cta.get_attribute('href'))
            assert cta.get_attribute('href')==target
            assert page.title()==plain.splitlines()[0].removeprefix('Subject: ')
            assert page.locator('html').get_attribute('lang')=='en'
            assert page.locator('h1').count()==1 and page.locator('h2').count()==2
            assert page.locator('table:not([role=presentation])').count()==0
            assert page.locator('script,iframe,form,img').count()==0
            assert page.locator('a').count()==3
            assert page.locator('a').evaluate_all('(a)=>a.every(x=>x.textContent.trim() && x.protocol==="https:")')
            assert page.locator('body').inner_text().find('[[VALID_POSTAL_ADDRESS_REQUIRED]]')>=0
            assert page.locator('body').inner_text().find('[[JETPACK_UNSUBSCRIBE_LINK_MUST_BE_VERIFIED]]')>=0
            # Keyboard traverses the three links in source order; do not activate them.
            focus=[]
            for _ in range(3):
                page.keyboard.press('Tab');focus.append(page.evaluate('document.activeElement.href'))
            assert focus==page.locator('a').evaluate_all('(a)=>a.map(x=>x.href)')
            box=cta.bounding_box();scroll=page.evaluate('document.documentElement.scrollWidth')
            results.append({'variant':variant,'width':width,'scroll_width':scroll,'horizontal_overflow':scroll>width,'cta_width':round(box['width'],1),'cta_height':round(box['height'],1),'cta_min_44':box['height']>=44,'cta_inside_viewport':box['x']>=0 and box['x']+box['width']<=width,'keyboard_order_pass':True})
            if width in (320,390,1440):
                page.evaluate('window.scrollTo(0,0)');page.screenshot(path=str(out/f'{variant}-{width}.png'),full_page=True)
            if variant=='style-only':
                assert scroll<=width and box['x']>=0 and box['x']+box['width']<=width
            if variant=='style-only':
                assert page.locator('body').text_content()==raw_text
            page.close()
          if variant=='original':
              verify=browser.new_page();verify.set_content(markup);raw_text=verify.locator('body').text_content();verify.close()
        browser.close()
    assert not blocked, blocked
    receipt={'original_git_blobs':EXPECTED,'positive_url_cases':2,'negative_url_cases':len(mutations),'browser_cases':results,'network_requests':len(blocked),'render_type':'offline Chromium only','actual_jetpack_preview':False,'send_authorized':False,'affiliate_activated':False}
    (out/'receipt.json').write_text(json.dumps(receipt,indent=2)+'\n')
    print(json.dumps(receipt,indent=2))

if __name__=='__main__':
    main(Path(sys.argv[1]),Path(sys.argv[2]))
