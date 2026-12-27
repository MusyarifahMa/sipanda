# FT-01B — keputusan dan kontrak implementasi (27 Desember 2026)
Baseline FT-01A: fb74b5e3757daab88fdc8baee8a4f396aa774b85. Amendment terhadap PRD/SRS asli; tidak mengubah dokumen asli atau AUTH-D07/D08.
- FT-D01: visual QA FT-01A dan FT-01B digabung; fixture sintetis pada lingkungan terisolasi, bukan development.
- FT-D02: PDF, DOCX, XLSX maksimal 20 MB (ditafsirkan konservatif 20.000.000 byte). MIME terukur, signature dan struktur OOXML terbatas, disk private, versi immutable. Bukan antivirus. Office hanya metadata dan unduh reviewer yang berwenang; PDF inline bukan DRM.
- FT-D03: pengajuan ke semua Administrator aktif dan Kepala Cabang aktif yang memenuhi allowlist dan role, satu notifikasi per event; status/history/notifikasi/log satu transaksi.
- FT-D04: revisi boleh mengubah judul, nomor, kategori, tanggal, keterangan, berkas. Implementasi edit revisi, resend/requeue dan keputusan approval tetap FT-02; FT-01B hanya pengajuan pertama.
- FT-D05: pergantian Kepala Cabang oleh Administrator dalam transaksi dengan mutex yang sama seperti provisioning; akun lama nonaktif, role dan histori tetap. Kandidat aktif valid, bukan diri sendiri, tidak punya dokumen (hak historis belum disetujui). Akses sesi lama berakhir pada request berikutnya.
- Domain asli belum disetujui; fail-closed. Hak unduh Pengirim dan akses historis saat perubahan role tetap default-deny. Tidak ada perubahan skema atau provisioning.
