# SIPANDA — Business Decision Record (AUTH)
Date: 2026-12-22 | Baseline DB-03: 843c7f32ee0d0ff8bed115da8c6c0a87331e6e70

This is an approved-decision overlay, not a silent rewrite of PRD v1.4 / SRS v1.0.

| ID | Current decision | State |
|---|---|---|
| AUTH-D01 | Corporate email only; actual allowed domain(s) not yet determined | OPEN (fail closed until configured, test-only example.test) |
| AUTH-D02 | Idle session timeout 30 minutes | CONFIRMED |
| AUTH-D03 | No remember me | CONFIRMED |
| AUTH-D04 | 3 consecutive failed credentials per normalized email; 15-minute lock from third failure; additional IP protection | CONFIRMED; IP numbers technical default |
| AUTH-D05 | Draft private: only document owner (Pengirim); no Administrator or Kepala Cabang access to others' drafts | CONFIRMED |
| AUTH-D06 | Three roles: administrator, kepala_cabang, pengirim | CONFIRMED; no owner role |
| AUTH-D07 | Administrator AND Kepala Cabang may approve, reject, request revision | CONFIRMED |
| AUTH-D08 | Single-level approval: either authorized role, first valid committed decision wins per submission cycle; no second approval required | CONFIRMED |

## Amendment and impact
- Supersedes conflicting PRD sections 2, 3.1, 3.2, 4 (approval/inbox/history), SRS section 2.2 and BR-005, BR-009/010/012/013/014/015/021, FR-APP and corresponding role matrix. No administrator gate before head.
- Owner-only draft overrides unrestricted administrator list interpretation; all direct detail/file endpoints and query/aggregate/search results must enforce this in AUTH-02 and future modules. Ownership remains user_id, not a role.
- Preserve final rejection, independent new submission, transient resubmitted then pending, duplicate category names, partial draft, one main file with many versions, exactly one designated active head, local-only empty MySQL password. No schema change in AUTH-01.
- Approval/reject/revision only on current pending submission; notes required for rejection/revision; history stores actual actor ID and role snapshot. New submission epoch after revision; stale request cannot decide new epoch. For MySQL use transaction + row lock + expected submission history id and status, and atomically update status/history/notifications/activity. SQLite must not assume row-level lock. Implement and test in approval workflow, not AUTH-01.
- Existing DB-03 ApprovalHistoryFactory explicitly only accepts KepalaCabang decision/review. DocumentScenario and notification factory currently target Kepala Cabang. Existing regression remains intact here; later adapt fixtures and tests without invalidating historic roles. Existing approval_histories.actor_role_snapshot is string with role enum cast and user_id FK (no SQL role-specific constraint in audited DB-02 migration); verify live schema before any proposed changes.
- Still unresolved: whether notifications are sent to all active administrators plus designated head or another recipient rule; full attachment visibility/download and review scope to confirm in AUTH-02; field-level revision/upload/retention per DB-01 open decisions. No hard delete authorization introduced.
- Domain gate before actual account operation: approved corporate domain configuration and review of DB-03 provisioning consistency (AUTH-03). Don't provision before explicit approval.
