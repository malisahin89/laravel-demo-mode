<?php

namespace MaliSahin89\DemoMode\Middleware;

use Closure;
use Illuminate\Http\Request;
use MaliSahin89\DemoMode\DemoModeManager;

/**
 * Demo modunda dosya içeren istekleri reddeder (web/api gruplarına otomatik eklenir).
 * Storage kullanmayan yüklemeleri de kapsar: $request->file('x')->move(public_path(...)).
 */
class BlockUploads
{
    public function __construct(
        protected DemoModeManager $manager
    ) {}

    /** Middleware'in otomatik eklendiği route grupları. */
    public const GROUPS = ['web', 'api'];

    public function handle(Request $request, Closure $next)
    {
        $this->check($request);

        return $next($request);
    }

    public function check(Request $request): void
    {
        if ($request->allFiles() !== [] && ! $this->isExceptPath($request)) {
            $this->manager->preventWrites();
        }
    }

    protected function isExceptPath(Request $request): bool
    {
        foreach ((array) config('demo-mode.except_upload_paths', []) as $pattern) {
            if ($request->is($pattern)) {
                return true;
            }
        }

        return false;
    }
}
