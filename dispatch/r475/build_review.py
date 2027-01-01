"""R475 review-only candidate; no network, provider or publishing actions."""
from pathlib import Path
from html import escape
from html.parser import HTMLParser
import unittest

ROOT = Path(__file__).resolve().parent
SUBJECT = 'Apollo 1: What NASA could prove'
PREHEADER = 'The inquiry could not identify one spark, but it identified what had to change.'
CTA = 'Explore the six Apollo 1 records'
URL = 'https://finalvestige.com/apollo-1-evidence-atlas/'
SOURCES = [
    ('NASA: Seamans preliminary report, February 3, 1967', 'https://www.nasa.gov/history/Apollo204/seamans.html'),
    ('NASA: Apollo 204 Review Board findings', 'https://www.nasa.gov/wp-content/uploads/static/history/Apollo204/find.html'),
    ('NASA: complete Apollo 204 Review Board report', 'https://www.nasa.gov/missions/apollo/apollo-1/report-of-the-apollo-204-review-board/'),
]
BODY = [
    'A number can look more certain than the document it came from. In February 1967, a preliminary NASA account put the interval between the first indication of the Apollo 1 fire and cabin rupture at fourteen seconds. It also warned that recordings from different stations might be out of sync. The final Review Board described the first stage as lasting approximately fifteen seconds after the crew reported the fire.',
    'That difference does not rewrite what happened on January 27, 1967. It shows why the starting point, endpoint and precision of a measurement matter. Neither figure establishes the exact instant of ignition.',
    'The Board found an electrical arc to be the most likely initiating event, but could not establish a single ignition source conclusively. It did identify multiple dangerous conditions, including a pressurized oxygen atmosphere, combustible material and inadequate escape provisions. The inward-opening inner hatch could not be opened while the cabin remained pressurized before rupture.',
    'The lesson is practical: separate a probable trigger from the conditions that allowed a failure to become disastrous. Investigators can establish what must change even when one detail remains unresolved.',
    'Our Apollo 1 Evidence Atlas brings six records together, with links to the original material and explanations of where the evidence stops. You do not need to buy anything or subscribe again to read it.',
]
FOOTER = 'REVIEW ONLY — UNSENT. Postal address: [[VALID_POSTAL_ADDRESS_REQUIRED]]. Unsubscribe: [[PROVIDER_UNSUBSCRIBE_MUST_BE_VERIFIED]].'

def render():
    plain = '\n\n'.join(['Subject: '+SUBJECT, 'Preheader: '+PREHEADER, *BODY, CTA+'\n'+URL, 'Sources:\n'+'\n'.join(a+': '+b for a,b in SOURCES), FOOTER])+'\n'
    paragraphs = ''.join(f'<p style="margin:0 0 18px">{escape(p)}</p>' for p in BODY)
    sources = ''.join(f'<li style="margin:0 0 8px"><a href="{escape(b)}" style="color:#244b40;text-decoration:underline">{escape(a)}</a></li>' for a,b in SOURCES)
    html = f'''<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{escape(SUBJECT)}</title></head><body style="margin:0;background:#eee9df;color:#242321;font-family:Arial,sans-serif;font-size:17px;line-height:1.6"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="table-layout:fixed"><tr><td align="center" style="padding:12px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;table-layout:fixed;background:#fff"><tr><td style="padding:24px;overflow-wrap:anywhere"><p style="font-size:13px;letter-spacing:1px;color:#51412b">THE DISPATCH · FINAL VESTIGE STUDIOS · REVIEW ONLY</p><h1 style="font:700 30px/1.2 Georgia,serif;margin:0 0 12px">{escape(SUBJECT)}</h1><p style="color:#51412b;margin:0 0 22px">{escape(PREHEADER)}</p>{paragraphs}<p style="margin:24px 0"><a id="primary-cta" href="{URL}" style="display:block;padding:14px 16px;background:#244b40;color:#fff;text-align:center;font-weight:bold;text-decoration:underline">{escape(CTA)}</a></p><h2 style="font-size:19px">Source records</h2><ul style="padding-left:20px">{sources}</ul><p style="font-size:14px;color:#51412b;border-top:1px solid #bcb3a5;padding-top:16px">{escape(FOOTER)}</p></td></tr></table></td></tr></table></body></html>\n'''
    return plain, html

class Links(HTMLParser):
    def __init__(self, html):
        super().__init__(); self.tags=[]; self.links=[]; self.feed(html)
    def handle_starttag(self, tag, attrs):
        self.tags.append(tag)
        if tag=='a': self.links.append(dict(attrs))

class ReviewTests(unittest.TestCase):
    def setUp(self): self.plain,self.html=render(); self.parsed=Links(self.html)
    def test_subject(self): self.assertLessEqual(len(SUBJECT),60)
    def test_preheader(self): self.assertLessEqual(len(PREHEADER),100)
    def test_parity(self):
        for p in BODY: self.assertIn(p,self.plain); self.assertIn(escape(p),self.html)
    def test_one_cta(self): self.assertEqual([x['href'] for x in self.parsed.links if x.get('id')=='primary-cta'],[URL])
    def test_links(self): self.assertEqual([x['href'] for x in self.parsed.links],[URL]+[b for a,b in SOURCES])
    def test_accessibility(self):
        self.assertIn('lang="en"',self.html); self.assertEqual(self.parsed.tags.count('h1'),1); self.assertIn('role="presentation"',self.html)
    def test_no_active_code(self): self.assertFalse(set(self.parsed.tags)&{'script','form','iframe','img','object'})
    def test_footer(self):
        for s in (self.plain,self.html): self.assertIn(FOOTER,s)
    def test_no_affiliate_or_tracking(self): self.assertTrue(all('?' not in x['href'] for x in self.parsed.links))
    def test_timing_boundary(self): self.assertIn('Neither figure establishes the exact instant of ignition.',self.plain); self.assertIn('approximately fifteen seconds',self.plain)

if __name__=='__main__':
    plain,html=render()
    (ROOT/'slot04-review.txt').write_text(plain,encoding='utf-8')
    (ROOT/'slot04-review.html').write_text(html,encoding='utf-8')
    unittest.main(verbosity=2)
