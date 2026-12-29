"""Review-only, non-sending candidate for existing pilot slot 01; no website writes."""
from pathlib import Path
from html import escape
from urllib.parse import urlparse, parse_qs
from html.parser import HTMLParser
import unittest

SUBJECT = 'The stranger who changed mid-conversation'
PREHEADER = 'Two experiments, one useful rule for reading historical testimony.'
BODY = [
    'In a 1998 experiment, a researcher stopped a pedestrian to ask for directions. Two people carrying a door passed between them. When the conversation resumed, a different researcher was standing there. In that first experiment, only half of the pedestrians noticed the substitution.',
    'A year earlier, Ronald Rensink, J. Kevin O\'Regan and James Clark had shown observers alternating versions of a scene. Brief blank fields separated the pictures. Even conspicuous changes could be hard to find; directing attention toward the change made detection easier.',
    'The useful lesson is not that witnesses are dishonest, or that memory never works. These were particular experimental conditions, not a test of every eyewitness or of your own eyesight. The experiments help explain why looking and noticing are different tasks.',
    'Try this when you read an old record: write one sentence describing what the witness actually reported. Write a second sentence for the explanation you think fits. Now mark which details would need an independent record to verify. Keep those two sentences separate until the evidence brings them together.',
    'Our investigation compares the two experiments and explains their limits. The demonstration on the site is an illustration, not a clinical test; you can read the article without using it.',
]
CTA = 'Read the change-blindness investigation'
DEST = 'https://finalvestige.com/2026/11/02/change-blindness/'
SOURCES = [('Rensink, O\'Regan & Clark (1997)', 'https://doi.org/10.1111/j.1467-9280.1997.tb00427.x'), ('Simons & Levin (1998)', 'https://doi.org/10.3758/BF03208840')]
FOOT = 'Final Vestige Studios | [[VALID_POSTAL_ADDRESS_REQUIRED]] | [[PROVIDER_UNSUBSCRIBE_REQUIRED]]'
HOLD = 'UNSENT REVIEW ONLY — NOT APPROVED FOR RELEASE'

def render():
    plain = '\n\n'.join([HOLD, 'Subject: '+SUBJECT, 'Preheader: '+PREHEADER, *BODY, CTA+': '+DEST, 'Sources:\n'+'\n'.join(n+': '+u for n,u in SOURCES), FOOT])+'\n'
    p = ''.join('<p style="margin:0 0 18px;line-height:1.65">'+escape(b)+'</p>' for b in BODY)
    refs = ''.join('<li><a style="color:#244b40;text-decoration:underline;overflow-wrap:anywhere" href="'+escape(u)+'">'+escape(n)+'</a></li>' for n,u in SOURCES)
    html = ('<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>'+escape(SUBJECT)+'</title></head>'
        '<body style="margin:0;background:#eee9df;color:#242321;font:17px Arial,sans-serif"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="width:100%"><tr><td align="center" style="padding:12px">'
        '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="width:100%;max-width:600px;table-layout:fixed;background:#fff"><tr><td style="padding:22px;overflow-wrap:anywhere">'
        '<p style="font-size:14px;color:#74280e">'+escape(HOLD)+'</p><p style="font-size:15px;color:#444">THE DISPATCH · FINAL VESTIGE STUDIOS</p>'
        '<h1 style="font:700 30px/1.2 Georgia,serif;margin:0 0 12px">'+escape(SUBJECT)+'</h1><p style="color:#444;margin:0 0 24px">'+escape(PREHEADER)+'</p>'+p+
        '<p><a data-primary="true" href="'+DEST+'" style="display:inline-block;padding:14px 16px;background:#244b40;color:#fff;text-decoration:underline;font-weight:bold;line-height:1.4;max-width:100%;box-sizing:border-box">'+escape(CTA)+'</a></p>'
        '<h2 style="font-size:18px">Sources</h2><ul style="padding-left:22px;line-height:1.7">'+refs+'</ul><p style="font-size:14px;color:#444;line-height:1.6">'+escape(FOOT)+'</p></td></tr></table></td></tr></table></body></html>')
    return plain,html

class Inspect(HTMLParser):
    def __init__(self): super().__init__(); self.tags=[]; self.links=[]; self.primary=[]; self.lang=None; self.tables=[]
    def handle_starttag(self, tag, attrs):
        a=dict(attrs); self.tags.append(tag)
        if tag=='a':
            self.links.append(a.get('href'))
            if a.get('data-primary')=='true': self.primary.append(a.get('href'))
        if tag=='html': self.lang=a.get('lang')
        if tag=='table': self.tables.append(a.get('role'))

class Review(unittest.TestCase):
    def setUp(self): self.plain,self.html=render(); self.p=Inspect(); self.p.feed(self.html)
    def test_subject(self): self.assertLessEqual(len(SUBJECT),50); self.assertIn(SUBJECT,self.plain)
    def test_preheader(self): self.assertLessEqual(len(PREHEADER),90); self.assertIn(PREHEADER,self.html)
    def test_primary(self): self.assertEqual(self.p.primary,[DEST])
    def test_sources(self): self.assertEqual(self.p.links,[DEST]+[u for _,u in SOURCES])
    def test_no_affiliate_or_tracking(self): self.assertTrue(all(not urlparse(u).query for u in self.p.links))
    def test_secure_links(self): self.assertTrue(all(urlparse(u).scheme=='https' for u in self.p.links))
    def test_no_active_content(self): self.assertFalse(set(self.p.tags)&{'script','form','iframe','img','video','audio','object'})
    def test_accessibility_structure(self): self.assertEqual(self.p.lang,'en'); self.assertEqual(self.p.tags.count('h1'),1); self.assertTrue(all(x=='presentation' for x in self.p.tables))
    def test_footer_hold(self):
        for t in (self.plain,self.html):
            for marker in (HOLD,'[[VALID_POSTAL_ADDRESS_REQUIRED]]','[[PROVIDER_UNSUBSCRIBE_REQUIRED]]'): self.assertIn(marker,t)
    def test_parity(self):
        for b in BODY: self.assertIn(b,self.plain); self.assertIn(escape(b),self.html)
    def test_distinct_from_slot_two(self): self.assertNotIn('Puys',self.plain)

if __name__=='__main__':
    root=Path(__file__).resolve().parent
    plain,html=render()
    (root/'slot01-review.txt').write_text(plain,encoding='utf-8')
    (root/'slot01-review.html').write_text(html,encoding='utf-8')
    unittest.main()
