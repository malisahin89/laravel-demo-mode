<?php

namespace MaliSahin89\DemoMode\Middleware;

use Closure;
use Illuminate\Http\Request;
use MaliSahin89\DemoMode\DemoModeManager;

class PreventWrites
{
    public function __construct(
        protected DemoModeManager $manager
    ) {}

    public function handle(Request $request, Closure $next)
    {
        $this->manager->preventWrites();

        return $next($request);
    }
}
