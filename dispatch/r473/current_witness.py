"""R473: apply the unchanged R472 review to the current observed evidence.
Run from this directory after copying the exact R472 promise_review.py beside it,
or use the inherited repository path. No recipient data, network or sending.
"""
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent / 'r472'))
from promise_review import PROOFS, review

# Receipt was observed, but not joined to a consented native signup/trigger.
# Thus welcome_received remains false as a cohort-level release proof.
proofs = dict.fromkeys(PROOFS, False)
r = review('occasional', 'occasional', 'unknown', proofs, False)
assert r['state'] == 'HOLD'
assert 'surface_disagreement' not in r['blockers']
assert 'consent_version_unverified' in r['blockers']
assert 'native_consent' in r['blockers']
assert 'welcome_received' in r['blockers']
assert 'resource_access' in r['blockers']
assert 'suppression' in r['blockers']
assert r['send_authorized'] is False
assert r['confirmed_signup_count'] is None
print('9/9 current-state assertions PASS; no release or acquisition inferred')
