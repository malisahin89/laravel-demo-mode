<?php

namespace MaliSahin89\DemoMode\Filament\Support;

use BackedEnum;
use UnitEnum;

class FilamentProtection
{
    /** Veri değiştiren yerleşik Filament action sınıfları. */
    public const WRITE_ACTIONS = [
        \Filament\Actions\CreateAction::class,
        \Filament\Actions\EditAction::class,
        \Filament\Actions\DeleteAction::class,
        \Filament\Actions\DeleteBulkAction::class,
        \Filament\Actions\ForceDeleteAction::class,
        \Filament\Actions\ForceDeleteBulkAction::class,
        \Filament\Actions\RestoreAction::class,
        \Filament\Actions\RestoreBulkAction::class,
        \Filament\Actions\ReplicateAction::class,
        \Filament\Actions\AttachAction::class,
        \Filament\Actions\DetachAction::class,
        \Filament\Actions\DetachBulkAction::class,
        \Filament\Actions\AssociateAction::class,
        \Filament\Actions\DissociateAction::class,
        \Filament\Actions\DissociateBulkAction::class,
        \Filament\Actions\ImportAction::class,
    ];

    public static function active(): bool
    {
        return ! app('demo-mode')->canWrite()
            && config('demo-mode.protection.filament', true);
    }

    public static function isWriteAbility(string|UnitEnum $action): bool
    {
        $ability = match (true) {
            $action instanceof BackedEnum => (string) $action->value,
            $action instanceof UnitEnum => $action->name,
            default => $action,
        };

        return in_array($ability, (array) config('demo-mode.blocked_abilities', []), true);
    }

    public static function isWriteAction(object $action): bool
    {
        foreach (self::WRITE_ACTIONS as $class) {
            if ($action instanceof $class) {
                return true;
            }
        }

        return false;
    }
}
