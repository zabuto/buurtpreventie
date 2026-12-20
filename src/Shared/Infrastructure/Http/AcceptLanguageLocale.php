<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * Takes the locale from Accept-Language before the router runs. Symfony's locale listener reads the header only after
 * routing, so an unknown address or a wrong method would get its problem title in the default language.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 33)]
final readonly class AcceptLanguageLocale
{
    /**
     * @param list<string> $enabledLocales
     */
    public function __construct(
        private LocaleSwitcher $locales,
        #[Autowire(param: 'kernel.enabled_locales')]
        private array $enabledLocales,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if ([] === $request->getLanguages()) {
            return;
        }

        $locale = $request->getPreferredLanguage($this->enabledLocales) ?? $request->getDefaultLocale();
        $request->setLocale($locale);
        $this->locales->setLocale($locale);
    }
}
