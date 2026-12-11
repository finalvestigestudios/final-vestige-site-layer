"""Offline review of already-received Atlas test mail; never sends or follows links."""
from email import policy
from email.parser import BytesParser
from html.parser import HTMLParser
from urllib.parse import urlsplit
import json
import sys
import unittest

ATLAS = '/wp-content/uploads/2026/12/Final_Vestige_Atlas_of_the_Extraordinary.pdf'

class Links(HTMLParser):
    def __init__(self):
        super().__init__()
        self.hrefs = []
        self.text = []

    def handle_starttag(self, tag, attrs):
        if tag == 'a':
            self.hrefs.append(dict(attrs).get('href') or '')

    def handle_data(self, data):
        self.text.append(data)


def review(raw):
    msg = BytesParser(policy=policy.default).parsebytes(raw)
    parts = [p for p in msg.walk() if not p.is_multipart() and p.get_content_disposition() != 'attachment']
    parser = Links()
    plain = []
    for part in parts:
        if part.get_content_type() == 'text/html':
            parser.feed(part.get_content())
        elif part.get_content_type() == 'text/plain':
            plain.append(part.get_content())
    def target(url):
        try:
            u = urlsplit(url)
            return u.scheme == 'https' and u.hostname == 'finalvestige.com' and u.path == ATLAS and not u.query and not u.fragment
        except ValueError:
            return False
    text = ' '.join(parser.text + plain).lower()
    return {
        'test_message': str(msg.get('Subject', '')).lower().startswith('[test email]') or 'bounces-test' in str(msg.get('Return-Path', '')).lower(),
        'atlas_direct_html_link': any(target(url) for url in parser.hrefs),
        'atlas_plain_text_reference': any('https://finalvestige.com' + ATLAS in p for p in plain),
        'plain_text_part': bool(plain),
        'html_part': any(p.get_content_type() == 'text/html' for p in parts),
        'fifteen_followups_mentioned': 'fifteen emails' in text or 'fifteen follow-up' in text,
        'fieldbook_mentioned': 'fieldbook' in text,
        'unsubscribe_preview_link': any('unsubscribe_preview' in urlsplit(url).path for url in parser.hrefs),
        'list_unsubscribe_header': bool(msg.get('List-Unsubscribe')),
        'list_unsubscribe_post_header': bool(msg.get('List-Unsubscribe-Post')),
        'production_delivery_proven': False,
        'publisher_address_validated': False,
        'unsubscribe_functional_proven': False,
    }


class ReviewTests(unittest.TestCase):
    def fixture(self, html, extra=''):
        return ('Subject: [Test Email] Atlas\r\nContent-Type: text/html; charset=utf-8\r\n' + extra + '\r\n' + html).encode()

    def test_preview_not_production(self):
        d = review(self.fixture('<a href="https://example.org/unsubscribe_preview/en">Unsubscribe</a>'))
        self.assertTrue(d['test_message'])
        self.assertTrue(d['unsubscribe_preview_link'])
        self.assertFalse(d['production_delivery_proven'])
        self.assertFalse(d['unsubscribe_functional_proven'])

    def test_exact_atlas_target(self):
        self.assertTrue(review(self.fixture(f'<a href="https://finalvestige.com{ATLAS}">Atlas</a>'))['atlas_direct_html_link'])
        for u in ['https://finalvestige.com.example.org'+ATLAS, 'https://finalvestige.com'+ATLAS+'?id=private', 'http://finalvestige.com'+ATLAS]:
            self.assertFalse(review(self.fixture(f'<a href="{u}">Atlas</a>'))['atlas_direct_html_link'])

    def test_headers_not_dkim_field_names(self):
        d = review(self.fixture('Atlas', 'DKIM-Signature: h=subject:list-unsubscribe:list-unsubscribe-post\r\n'))
        self.assertFalse(d['list_unsubscribe_header'])
        self.assertFalse(d['list_unsubscribe_post_header'])

    def test_header_presence_not_functionality(self):
        d = review(self.fixture('Atlas', 'List-Unsubscribe: <https://example.org/optout>\r\nList-Unsubscribe-Post: List-Unsubscribe=One-Click\r\n'))
        self.assertTrue(d['list_unsubscribe_header'])
        self.assertTrue(d['list_unsubscribe_post_header'])
        self.assertFalse(d['unsubscribe_functional_proven'])

    def test_promise_revision(self):
        self.assertTrue(review(self.fixture('Fifteen emails follow.'))['fifteen_followups_mentioned'])
        self.assertFalse(review(self.fixture('Here is your Atlas.'))['fifteen_followups_mentioned'])

    def test_no_plain_or_address_validation(self):
        d = review(self.fixture('Final Vestige Studios, a postal address.'))
        self.assertFalse(d['plain_text_part'])
        self.assertFalse(d['publisher_address_validated'])

    def test_no_private_values_in_result(self):
        d = review(self.fixture('person@example.org <a href="https://example.org/unsubscribe_preview/secret">Unsubscribe</a>'))
        self.assertNotIn('secret', json.dumps(d))
        self.assertNotIn('person@example.org', json.dumps(d))


if __name__ == '__main__':
    if sys.argv[1:] == ['--selftest']:
        unittest.main(argv=[sys.argv[0]])
    elif len(sys.argv) == 2:
        with open(sys.argv[1], 'rb') as f:
            print(json.dumps(review(f.read()), indent=2, sort_keys=True))
    else:
        raise SystemExit('Usage: mime_review.py --selftest OR path-to-private.eml')
