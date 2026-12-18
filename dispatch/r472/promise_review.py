"""Offline D16 review only. No subscriber records, network, or send capability."""
import unittest

# Values are evidence states, never recipient or consent records.
STATES = {'legacy_15', 'occasional', 'unknown'}
PROOFS = ('native_consent', 'welcome_received', 'resource_access',
          'suppression', 'calendar_approved', 'copy_approved', 'source_join')


def review(saved, public, cohort, proofs, legacy_resolution=False):
    if any(s not in STATES for s in (saved, public, cohort)):
        raise ValueError('unknown promise state')
    if set(proofs) != set(PROOFS) or any(type(v) is not bool for v in proofs.values()):
        raise ValueError('explicit boolean evidence required; no extra fields')
    if type(legacy_resolution) is not bool:
        raise ValueError('explicit legacy evidence required')
    blockers = []
    if 'unknown' in (saved, public):
        blockers.append('surface_unverified')
    elif saved != public:
        blockers.append('surface_disagreement')
    if cohort == 'unknown':
        blockers.append('consent_version_unverified')
    if (cohort == 'legacy_15' or 'legacy_15' in (saved, public)) and not legacy_resolution:
        blockers.append('legacy_promise_unresolved')
    blockers.extend(k for k in PROOFS if not proofs[k])
    return {'state': 'HOLD' if blockers else 'HUMAN_REVIEW_ONLY',
            'blockers': blockers, 'send_authorized': False,
            'confirmed_signup_count': None}


class TestReview(unittest.TestCase):
    def setUp(self):
        self.good = dict.fromkeys(PROOFS, True)

    def test_observed_drift(self):
        r = review('occasional', 'legacy_15', 'unknown', dict.fromkeys(PROOFS, False))
        self.assertEqual(r['state'], 'HOLD')
        self.assertIn('surface_disagreement', r['blockers'])
        self.assertIn('legacy_promise_unresolved', r['blockers'])

    def test_drift_even_with_other_proof(self):
        self.assertEqual(review('occasional', 'legacy_15', 'occasional', self.good, True)['state'], 'HOLD')

    def test_unknown_public(self):
        self.assertIn('surface_unverified', review('occasional', 'unknown', 'occasional', self.good)['blockers'])

    def test_unknown_cohort(self):
        self.assertIn('consent_version_unverified', review('occasional', 'occasional', 'unknown', self.good)['blockers'])

    def test_old_cohort_survives_copy_change(self):
        self.assertIn('legacy_promise_unresolved', review('occasional', 'occasional', 'legacy_15', self.good)['blockers'])

    def test_resolved_legacy(self):
        self.assertEqual(review('occasional', 'occasional', 'legacy_15', self.good, True)['state'], 'HUMAN_REVIEW_ONLY')

    def test_new_cohort(self):
        self.assertEqual(review('occasional', 'occasional', 'occasional', self.good)['state'], 'HUMAN_REVIEW_ONLY')

    def test_each_missing_proof(self):
        for key in PROOFS:
            with self.subTest(key=key):
                r = review('occasional', 'occasional', 'occasional', {**self.good, key: False})
                self.assertEqual(r['state'], 'HOLD')
                self.assertIn(key, r['blockers'])

    def test_no_automatic_send_or_count(self):
        r = review('occasional', 'occasional', 'occasional', self.good)
        self.assertFalse(r['send_authorized'])
        self.assertIsNone(r['confirmed_signup_count'])

    def test_reject_extra_fields(self):
        with self.assertRaises(ValueError):
            review('occasional', 'occasional', 'occasional', {**self.good, 'extra': True})

    def test_reject_string_proof(self):
        with self.assertRaises(ValueError):
            review('occasional', 'occasional', 'occasional', {**self.good, 'native_consent': 'true'})

    def test_reject_missing_proof(self):
        with self.assertRaises(ValueError):
            review('occasional', 'occasional', 'occasional', {})

    def test_reject_bad_state(self):
        with self.assertRaises(ValueError):
            review('retired', 'occasional', 'occasional', self.good)

    def test_reject_bad_resolution(self):
        with self.assertRaises(ValueError):
            review('occasional', 'occasional', 'legacy_15', self.good, 'yes')


if __name__ == '__main__':
    unittest.main()
