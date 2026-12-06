<?php

namespace Knp\Bundle\PaginatorBundle\Tests\DependencyInjection;

use Knp\Bundle\PaginatorBundle\DependencyInjection\KnpPaginatorExtension;
use Knp\Component\Pager\PaginatorInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\DependencyInjection\CompileListenersPass;
use Symfony\Component\EventDispatcher\DependencyInjection\RegisterListenersPass;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\EventDispatcher\ScopedEventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class KnpPaginatorExtensionTest extends TestCase
{
    private const WRAP_QUERIES_OPTION = 'wrap-queries';

    /**
     * @return array<string, mixed>
     */
    private function loadDefaultOptions(array $config): array
    {
        $container = new ContainerBuilder();
        (new KnpPaginatorExtension())->load(['knp_paginator' => $config], $container);

        foreach ($container->getDefinition('knp_paginator')->getMethodCalls() as [$method, $arguments]) {
            if ('setDefaultPaginatorOptions' === $method) {
                return $arguments[0];
            }
        }

        self::fail('setDefaultPaginatorOptions was not configured on the knp_paginator service.');
    }

    public function testWrapQueriesDisabledByDefault(): void
    {
        $options = $this->loadDefaultOptions([]);

        self::assertArrayHasKey(self::WRAP_QUERIES_OPTION, $options, 'wrap-queries default option is missing');
        self::assertFalse($options[self::WRAP_QUERIES_OPTION]);
    }

    public function testWrapQueriesCanBeEnabled(): void
    {
        $options = $this->loadDefaultOptions(['default_options' => ['wrap_queries' => true]]);

        self::assertArrayHasKey(self::WRAP_QUERIES_OPTION, $options, 'wrap-queries default option is missing');
        self::assertTrue($options[self::WRAP_QUERIES_OPTION]);
    }

    public function testPaginatingTriggersNoEventDispatcherDeprecation(): void
    {
        $container = new ContainerBuilder();
        $container->register('event_dispatcher', EventDispatcher::class)
            ->setPublic(true)
            ->addTag('event_dispatcher.dispatcher');
        $container->register('request_stack', RequestStack::class)->setPublic(true);
        $container->addCompilerPass(new RegisterListenersPass());
        if (\class_exists(CompileListenersPass::class)) {
            $container->addCompilerPass(new CompileListenersPass(), PassConfig::TYPE_AFTER_REMOVING);
        }
        (new KnpPaginatorExtension())->load([], $container);
        $container->compile();

        $container->get('request_stack')->push(new Request());
        $dispatcher = $container->get('event_dispatcher');
        $listenersBefore = $dispatcher->getListeners();

        $deprecations = [];
        \set_error_handler(static function (int $type, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, \E_USER_DEPRECATED);

        try {
            $paginator = $container->get('knp_paginator');
            self::assertInstanceOf(PaginatorInterface::class, $paginator);
            $pagination = $paginator->paginate(\range(1, 10), 2, 3);
        } finally {
            \restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertSame([4, 5, 6], \iterator_to_array($pagination));
        self::assertSame(10, $pagination->getTotalItemCount());

        if (\class_exists(ScopedEventDispatcher::class)) {
            self::assertEquals($listenersBefore, $dispatcher->getListeners());
        }
    }
}
