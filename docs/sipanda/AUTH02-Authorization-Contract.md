# AUTH-02 — Kontrak otorisasi SIPANDA

Baseline: 9cac30beb9248c6ba159d73b4f595031ee49702f. Berlaku bersama AUTH-Business-Decision-Record.md; PRD/SRS asli tidak diubah.

## Boundary

- Semua request bisnis: web + RequireSecureAuthTransport + auth:web + EnsureValidSipandaSession; tambahkan RequireSipandaRole untuk modul khusus.
- Role dari akun terautentikasi, bukan parameter, form, cookie buatan atau preview UI. Policy discovery Laravel 12 menggunakan nama App\Policies\{Model}Policy. Tidak ada bypass Gate::before untuk Administrator.
- /dashboard mengarah ke dashboard.ROLE; masing-masing role hanya dapat membuka URL sendiri. Tampilan masih session-ready, bukan dashboard statistik.
- Default deny untuk ability tak didefinisikan, akun tidak valid, hard delete, reopen, serta fitur di luar MVP.
- Pengirim hanya dokumen sendiri, termasuk draft. Reviewer Administrator/Kepala Cabang hanya dokumen yang telah dikirim dan bukan draft; status transient resubmitted ditolak. Role yang berubah wajib login ulang. Draft tetap privat; role pemilik tidak ada.
- Hak reviewer: review, approve, reject, requestRevision hanya pending_approval dengan riwayat submit/resubmit. Riwayat actor snapshot mencatat aktor faktual. Factory menerima kedua reviewer; fixture scenario lama tetap menggunakan Kepala Cabang untuk menjaga regresi.

## Penggunaan di modul berikutnya

Mulai query dari DocumentAccess::visibleTo($request->user('web')) atau RelatedAccess::{attachments,histories,notifications,logs}($actor). Tambahkan filter hanya sebagai AND; untuk OR search, selalu kelompokkan dengan where(function ($q) { ... }). Scope sebelum pagination, agregat, count, export, route binding, hasil pencarian. Jangan expose pembangun query ke parameter arbitrer. Gunakan query scoped untuk findOrFail (404 di luar scope); kemudian Gate::authorize('view', $model) atau ability command yang tepat (403). Tidak ada endpoint dokumen/berkas/user CRUD dalam batch ini.

Pada detail reviewer, ambil **metadata_snapshot** dari latestSubmittedHistory dan attachment yang direferensikan, bukan draft metadata revisi terbaru atau latestUploadedAttachment. RelatedAccess::attachments membatasi reviewer pada versi yang pernah disubmit; sender hanya milik sendiri. Sender preview diizinkan, download belum dikonfirmasi (default deny). Reviewer dapat preview/download versi terkirim sebagai penunjang keputusan. Jangan expose path penyimpanan; berkas private disajikan controller setelah authorization untuk setiap akses. Pengirim memilih kategori aktif melalui filter is_active dan selectForSubmission. Kategori historis tampil melalui dokumen yang diizinkan.

Aktivitas global hanya admin; RelatedAccess::logs menghilangkan log terkait draft. Log tanpa document_id tidak boleh mengandung metadata draft (kontrak logging tahap dokumen). Notifikasi hanya penerima dengan dokumen yang berhak; aturan distribusi notifikasi reviewer belum final.

UserPolicy menetapkan kewenangan modul, bukan mekanisme perubahan role. Controller/service berikutnya wajib gunakan field whitelist (tidak menerima role/is_active melalui update umum), ability assignRole/deactivate terpisah, melarang self assignment/deactivation; perubahan Kepala Cabang perlu transaksi terisolasi, exactly one active head, dan validasi role/domain. Tidak ada akun nyata dibuat.

## Single-level: batas AUTH-02

Kedua reviewer punya kewenangan yang sama, tidak bertingkat. Policy membaca status database terbaru sehingga objek stale tidak memberi keputusan kedua sesudah status berubah. Ini **bukan** jaminan race condition: service Approval Workflow wajib lockForUpdate pada dokumen MySQL dalam transaksi, validasi pending, re-authorize aktor dan pastikan expected submission history ID cocok dengan latestSubmittedHistory; validasi catatan (reject/revision), atomik status + history + notifications + log, conflict jika status/epoch sudah berubah. Tidak ada mutasi approval atau endpoint keputusan disini. SQLite fast tests bukan bukti locking MySQL; uji dua koneksi di tahap workflow. Resubmit harus mencatat resend + requeue secara atomik dan berakhir pending. Rejected final.
