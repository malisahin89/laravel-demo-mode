<?php

namespace MaliSahin89\DemoMode\Tests\Feature;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\Resource;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use MaliSahin89\DemoMode\Filament\Concerns\HasDemoModeRelationProtection;
use MaliSahin89\DemoMode\Filament\Support\FilamentProtection;
use MaliSahin89\DemoMode\Tests\Fixtures\Post;
use MaliSahin89\DemoMode\Tests\Fixtures\VisitorLog;
use MaliSahin89\DemoMode\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use UnitEnum;

/**
 * Filament Resource'ları trait eklemeden, Gate::before ile korunur.
 */
class FilamentProtectionTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return array_merge(parent::getPackageProviders($app), array_filter([
            \Livewire\LivewireServiceProvider::class,
            \Filament\Support\SupportServiceProvider::class,
            \Filament\Actions\ActionsServiceProvider::class,
            \Filament\FilamentServiceProvider::class,
        ], 'class_exists'));
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! class_exists(Resource::class)) {
            $this->markTestSkipped('Filament kurulu değil.');
        }

        $panel = \Filament\Panel::make()->id('admin')->path('admin')->default();
        \Filament\Facades\Filament::registerPanel($panel);
        \Filament\Facades\Filament::setCurrentPanel($panel);

        Gate::policy(Post::class, DemoPostPolicy::class);
        DemoPostPolicy::$allows = true;
        CustomAuthorizationResource::$denyAll = false;
    }

    public static function abilities(): array
    {
        $checks = [
            'delete' => fn ($res, $r) => $res::getDeleteAuthorizationResponse($r),
            'deleteAny' => fn ($res, $r) => $res::getDeleteAnyAuthorizationResponse(),
            'forceDelete' => fn ($res, $r) => $res::getForceDeleteAuthorizationResponse($r),
            'forceDeleteAny' => fn ($res, $r) => $res::getForceDeleteAnyAuthorizationResponse(),
            'restore' => fn ($res, $r) => $res::getRestoreAuthorizationResponse($r),
            'restoreAny' => fn ($res, $r) => $res::getRestoreAnyAuthorizationResponse(),
            'replicate' => fn ($res, $r) => $res::getReplicateAuthorizationResponse($r),
            'reorder' => fn ($res, $r) => $res::getReorderAuthorizationResponse(),
            'canDelete' => fn ($res, $r) => $res::canDelete($r),
        ];

        $resources = [
            'policy' => DemoPostResource::class,                  // modelin policy'si var
            'no-policy' => NoPolicyResource::class,               // policy yok
            'custom-auth' => CustomAuthorizationResource::class,  // projenin kendi getAuthorizationResponse() override'ı
        ];

        $cases = [];
        foreach ($resources as $label => $resource) {
            foreach ($checks as $name => $check) {
                $cases["{$label}:{$name}"] = [$resource, $check];
            }
        }

        return $cases;
    }

    #[DataProvider('abilities')]
    public function test_write_abilities(string $resource, \Closure $check): void
    {
        $model = $resource::getModel();
        $record = new $model;
        $allowed = fn ($res) => is_bool($res) ? $res : $res->allowed();

        $this->assertTrue($allowed($check($resource, $record)), 'Normal modda izin verilmeli');

        $this->enableDemo();
        $this->assertFalse($allowed($check($resource, $record)), 'Demo modunda engellenmeli');
    }

    public function test_create_and_edit_pages_open_by_default(): void
    {
        $this->enableDemo();

        foreach ([DemoPostResource::class, NoPolicyResource::class, CustomAuthorizationResource::class] as $res) {
            $model = $res::getModel();
            $this->assertTrue($res::getCreateAuthorizationResponse()->allowed(), $res);
            $this->assertTrue($res::getEditAuthorizationResponse(new $model)->allowed(), $res);
            $this->assertTrue($res::canCreate(), $res);
        }
    }

    public function test_create_and_edit_pages_can_be_closed(): void
    {
        $this->enableDemo();
        config(['demo-mode.blocked_abilities' => array_merge(config('demo-mode.blocked_abilities'), ['create', 'update'])]);

        foreach ([DemoPostResource::class, NoPolicyResource::class, CustomAuthorizationResource::class] as $res) {
            $model = $res::getModel();
            $this->assertFalse($res::getCreateAuthorizationResponse()->allowed(), $res);
            $this->assertFalse($res::getEditAuthorizationResponse(new $model)->allowed(), $res);
        }
    }

    public function test_read_abilities_stay_allowed_in_demo(): void
    {
        $this->enableDemo();

        foreach ([DemoPostResource::class, NoPolicyResource::class, CustomAuthorizationResource::class] as $res) {
            $model = $res::getModel();
            $this->assertTrue($res::getViewAnyAuthorizationResponse()->allowed(), $res);
            $this->assertTrue($res::getViewAuthorizationResponse(new $model)->allowed(), $res);
            $this->assertTrue($res::canViewAny(), $res);
        }
    }

    public function test_deny_message_uses_config(): void
    {
        $this->enableDemo();
        $this->assertSame(
            'Demo modunda bu işlem gerçekleştirilemez.',
            DemoPostResource::getDeleteAnyAuthorizationResponse()->message()
        );
    }

    public function test_policy_denial_preserved_in_normal_mode(): void
    {
        DemoPostPolicy::$allows = false;
        $this->assertFalse(DemoPostResource::getDeleteAnyAuthorizationResponse()->allowed());
    }

    public function test_project_custom_authorization_preserved_in_normal_mode(): void
    {
        CustomAuthorizationResource::$denyAll = true;
        $this->assertFalse(CustomAuthorizationResource::getDeleteAnyAuthorizationResponse()->allowed());
    }

    public function test_blocked_abilities_configurable(): void
    {
        $this->enableDemo();

        config(['demo-mode.blocked_abilities' => ['deleteAny']]);

        $this->assertTrue(DemoPostResource::getDeleteAuthorizationResponse(new Post)->allowed());
        $this->assertFalse(DemoPostResource::getDeleteAnyAuthorizationResponse()->allowed());
    }

    public function test_relation_manager_read_only_in_demo(): void
    {
        $rm = new DemoRelationManager;
        $rm->pageClass = \Filament\Resources\Pages\EditRecord::class;

        $this->assertFalse($rm->isReadOnly());
        $this->enableDemo();
        $this->assertTrue($rm->isReadOnly());
    }

    public function test_relation_write_actions_denied(): void
    {
        $rm = new DemoRelationManager;
        $rm->pageClass = \Filament\Resources\Pages\EditRecord::class;

        foreach ([$rm, new DemoManageRelated] as $page) {
            $attach = \Filament\Actions\AttachAction::make();
            $detach = \Filament\Actions\DetachBulkAction::make();
            $view = \Filament\Actions\ViewAction::make();

            if ($page instanceof DemoRelationManager) {
                $this->assertNull($page->getDefaultActionAuthorizationResponse($attach));
            }

            $this->enableDemo();
            $this->assertTrue($page->getDefaultActionAuthorizationResponse($attach)->denied(), $page::class);
            $this->assertTrue($page->getDefaultActionAuthorizationResponse($detach)->denied(), $page::class);
            $this->assertTrue($page->getAuthorizationResponse('delete')->denied(), $page::class);
            $this->assertFalse(FilamentProtection::isWriteAbility('viewAny'));
            $this->assertFalse(FilamentProtection::isWriteAbility('view'));
            $this->assertFalse(FilamentProtection::isWriteAction($view));

            config(['demo-mode.enabled' => false]);
        }
    }
}

/** Trait yok: Gate::before ile korunmalı. */
class DemoPostResource extends Resource
{
    protected static ?string $model = Post::class;
}

/** Modelin policy'si yok: Filament normalde her şeye izin verir. */
class NoPolicyResource extends Resource
{
    protected static ?string $model = VisitorLog::class;
}

/** Gerçek projelerdeki gibi rol tabanlı kendi getAuthorizationResponse() override'ı. */
trait ProjectRestrictsAbilities
{
    public static bool $denyAll = false;

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        if (static::$denyAll) {
            return Response::deny();
        }

        return parent::getAuthorizationResponse($action, $record);
    }
}

class CustomAuthorizationResource extends Resource
{
    use ProjectRestrictsAbilities;

    protected static ?string $model = Post::class;
}

class DemoRelationManager extends RelationManager
{
    use HasDemoModeRelationProtection;

    protected static string $relationship = 'comments';
}

class DemoManageRelated extends \Filament\Resources\Pages\ManageRelatedRecords
{
    use HasDemoModeRelationProtection;

    protected static string $resource = DemoPostResource::class;

    protected static string $relationship = 'comments';
}

class DemoPostPolicy
{
    public static bool $allows = true;

    public function viewAny($user = null): bool { return static::$allows; }
    public function view($user = null, $r = null): bool { return static::$allows; }
    public function create($user = null): bool { return static::$allows; }
    public function update($user = null, $r = null): bool { return static::$allows; }
    public function delete($user = null, $r = null): bool { return static::$allows; }
    public function deleteAny($user = null): bool { return static::$allows; }
    public function forceDelete($user = null, $r = null): bool { return static::$allows; }
    public function forceDeleteAny($user = null): bool { return static::$allows; }
    public function restore($user = null, $r = null): bool { return static::$allows; }
    public function restoreAny($user = null): bool { return static::$allows; }
    public function replicate($user = null, $r = null): bool { return static::$allows; }
    public function reorder($user = null): bool { return static::$allows; }
}
