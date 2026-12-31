<?php

namespace App\Filament\Pages;

use App\Filament\Resources\MsEmployees\Schemas\MsEmployeeInfolist;
use App\Models\MsEmployee;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use UnitEnum;

class MyProfile extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Pribadi';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-circle';

    protected static ?string $navigationLabel = 'Data Saya';

    protected static ?string $title = 'Data Saya';

    protected static ?string $slug = 'my-profile';

    protected static ?int $navigationSort = 1;

    /**
     * Terbuka untuk semua peran, karena yang tampil hanya data milik akun yang login.
     */
    public static function canAccess(): bool
    {
        return auth()->user()?->active === true && self::ownEmployee() !== null;
    }

    public function getSubheading(): ?string
    {
        if (auth()->user()?->isAdmin()) {
            return null;
        }

        return 'Hubungi Admin jika ada data yang perlu diperbaiki.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->record(self::ownEmployee())
            ->components(MsEmployeeInfolist::profileSections());
    }

    /**
     * Karyawan selalu diambil dari akun yang login, tidak pernah dari URL atau isian.
     */
    protected static function ownEmployee(): ?MsEmployee
    {
        return auth()->user()?->employee;
    }
}
