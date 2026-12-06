<?php

namespace MaliSahin89\DemoMode\Filament\Concerns;

use Filament\Actions\Action;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use MaliSahin89\DemoMode\Filament\Support\FilamentProtection;

/**
 * Filament RelationManager ve ManageRelatedRecords sayfalarını demo modunda salt okunur yapar.
 * Create/Edit/Delete/Restore/Replicate/Attach/Detach/Associate/Dissociate/Import kapanır.
 */
trait HasDemoModeRelationProtection
{
    public function isReadOnly(): bool
    {
        if (FilamentProtection::active()) {
            return true;
        }

        return method_exists(get_parent_class($this), 'isReadOnly') && parent::isReadOnly();
    }

    public function getAuthorizationResponse(string $action, ?Model $record = null): Response
    {
        if (FilamentProtection::active() && FilamentProtection::isWriteAbility($action)) {
            return Response::deny(config('demo-mode.message'));
        }

        return parent::getAuthorizationResponse($action, $record);
    }

    public function getDefaultActionAuthorizationResponse(Action $action): ?Response
    {
        if (FilamentProtection::active() && FilamentProtection::isWriteAction($action)) {
            return Response::deny(config('demo-mode.message'));
        }

        return parent::getDefaultActionAuthorizationResponse($action);
    }
}
