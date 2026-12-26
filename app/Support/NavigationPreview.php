<?php

namespace App\Support;

/**
 * Presentation data for the local UI preview only.
 * Never use this class to determine an authenticated user's permissions.
 */
final class NavigationPreview
{
    public const ROLES = ['administrator', 'kepala-cabang', 'pengirim'];

    public static function make(string $role = 'administrator', string $section = 'dashboard'): array
    {
        $roles = [
            'administrator' => [
                'label' => 'Administrator',
                'name' => 'Administrator Contoh',
                'search' => 'Cari dokumen, pengguna, atau aktivitas...',
                'menu' => [
                    ['users', 'Manajemen Pengguna', 'users'],
                    ['categories', 'Manajemen Kategori', 'folder-open'],
                    ['documents', 'Seluruh Dokumen', 'file-text'],
                    ['approvals', 'Persetujuan Dokumen', 'file-check'],
                    ['activity', 'Activity Log', 'history'],
                ],
                'stats' => [
                    ['Jumlah Pengguna', '48', 'users', 'success'],
                    ['Jumlah Dokumen', '142', 'files', 'success'],
                    ['Menunggu Persetujuan', '21', 'clock', 'warning'],
                ],
                'description' => 'Pantau pengguna, distribusi status dokumen, dan aktivitas sistem.',
                'notifications' => 3,
            ],
            'kepala-cabang' => [
                'label' => 'Kepala Cabang',
                'name' => 'Kepala Cabang Contoh',
                'search' => 'Cari nomor surat, judul dokumen, atau pengirim...',
                'menu' => [
                    ['inbox', 'Dokumen Masuk', 'folder', 21],
                    ['approvals', 'Persetujuan Dokumen', 'file-check'],
                    ['history', 'Riwayat Persetujuan', 'history'],
                ],
                'stats' => [
                    ['Menunggu Keputusan', '21', 'clock', 'warning'],
                    ['Disetujui Bulan Ini', '68', 'circle-check', 'success'],
                    ['Revisi & Ditolak', '9', 'file-text', 'info'],
                ],
                'description' => 'Pantau dokumen masuk dan riwayat keputusan persetujuan.',
                'notifications' => 2,
            ],
            'pengirim' => [
                'label' => 'Pengirim',
                'name' => 'Pengirim Contoh',
                'search' => 'Cari nomor surat atau judul dokumen...',
                'menu' => [
                    ['submit', 'Buat Pengajuan', 'plus'],
                    ['documents', 'Dokumen Saya', 'file-text'],
                    ['history', 'Riwayat Pengajuan', 'history'],
                ],
                'stats' => [
                    ['Dokumen Diajukan', '12', 'files', 'success'],
                    ['Menunggu Persetujuan', '3', 'clock', 'warning'],
                    ['Dokumen Disetujui', '7', 'circle-check', 'success'],
                ],
                'description' => 'Pantau dokumen yang Anda ajukan dan hasil pemeriksaannya.',
                'notifications' => 1,
            ],
        ];

        abort_unless(isset($roles[$role]), 404);

        $data = $roles[$role];
        $base = '/ui-preview/navigation/'.$role;
        $items = [];

        foreach ([['dashboard', 'Dashboard', 'layout-dashboard'], ...$data['menu']] as $item) {
            [$key, $label, $icon] = $item;
            $items[$key] = [
                'label' => $label,
                'icon' => $icon,
                'href' => url($base.'/'.$key),
                'active' => $section === $key,
                'count' => $item[3] ?? null,
            ];
        }

        $notification = [
            'label' => 'Notifikasi',
            'icon' => 'bell',
            'href' => url($base.'/notifications'),
            'active' => $section === 'notifications',
            'count' => $data['notifications'],
        ];

        $sectionLabels = array_map(static fn (array $item): string => $item['label'], $items);
        $sectionLabels['notifications'] = 'Notifikasi';
        $sectionLabels['account'] = 'Pengaturan Akun';

        abort_unless(isset($sectionLabels[$section]), 404);

        return [
            'role' => $role,
            'roleLabel' => $data['label'],
            'name' => $data['name'],
            'searchPlaceholder' => $data['search'],
            'items' => $items,
            'notification' => $notification,
            'accountUrl' => url($base.'/account'),
            'heading' => $section === 'dashboard'
                ? 'Dashboard '.$data['label']
                : $sectionLabels[$section],
            'section' => $section,
            'stats' => $data['stats'],
            'description' => $data['description'],
        ];
    }
}
