<?php

namespace App\Enums;

enum UserRole: string
{
    case Administrator = 'administrator';
    case KepalaCabang = 'kepala_cabang';
    case Pengirim = 'pengirim';

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrator',
            self::KepalaCabang => 'Kepala Cabang',
            self::Pengirim => 'Pengirim Dokumen',
        };
    }
}
