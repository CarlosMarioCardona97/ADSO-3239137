<?php

// T-19 · Architecture tests: they verify articles I, II and III of the constitution.
// If someone adds a forbidden dependency, this test fails.

arch('article I: the domain depends on neither Laravel nor the other layers')
    ->expect('App\Domain')
    ->not->toUse(['Illuminate', 'App\Application', 'App\Infrastructure', 'App\Providers']);

arch('article II: the application only knows the domain and its own ports')
    ->expect('App\Application')
    ->not->toUse(['Illuminate', 'App\Infrastructure', 'App\Providers']);

arch('article II: ports are interfaces (except the data objects that travel through them)')
    ->expect('App\Application\Port')
    ->toBeInterfaces()
    ->ignoring('App\Application\Port\LoanFilter');

arch('article III: only the composition root and the infrastructure itself know the outbound adapters')
    ->expect(['App\Infrastructure\Persistence', 'App\Infrastructure\Security', 'App\Infrastructure\Storage'])
    ->toOnlyBeUsedIn(['App\Infrastructure', 'App\Providers\PortBindingsServiceProvider']);

arch('article IV (SRP): one application service per use case, final and with the Service suffix')
    ->expect('App\Application\Service')
    ->toBeFinal()
    ->toHaveSuffix('Service');

arch('no debugging functions are left in the code')
    ->expect(['dd', 'dump', 'var_dump', 'print_r', 'ray'])
    ->not->toBeUsed();
