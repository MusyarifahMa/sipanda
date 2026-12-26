# AUTH-03 — UI integration and security contract
Date: 2026-12-27. Source implementation pending runtime acceptance.

AUTH-D01–D08 and AUTH02-Authorization-Contract remain authoritative. No new business decision or PRD/SRS rewrite. D07/D08 apply to Administrator and Kepala Cabang equally; production approval navigation is absent until authorized business endpoints exist. The isolated local simulation shows approval for both reviewers. No change to draft/related data access.

Authenticated shell receives role from persisted server-side RoleAccess and the identity of the authenticated user. Route names are determined only by the validated role and checked for existence; active state uses current route. Search, notification, profile-edit and business links are not rendered when unimplemented. No metrics or documents queried. Logout is POST with CSRF through the existing middleware, service and session invalidation. Sign-in is no-store/private and preserves email-only validation, generic credential error and lockout error, status flash and password toggle. Preview is local-only and never submits credentials to the network.

Initial provisioning must validate normalized email against existing corporate allowlist as well as independently confirmed domain. Missing domain fails closed. Command prompts for password only after allowlist and confirmation; service independently rejects non-approved domain before DB access. Only local sipanda / sipanda_app or testing SQLite memory permitted; no MySQL test provisioning. Existing single active head constraint, hash, serialized writer, and no takeover retained. No real account created.

Deferred: business CRUD/dashboard metrics/approval persistence, atomic row locks, submission epoch validation, concurrency tests, notifications distribution, sender download, historical role changes and revision fields. Default deny. Production TLS/proxy/cookie settings need deployment verification; no environment changes.
