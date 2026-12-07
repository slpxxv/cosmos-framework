<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Element;

use Cosmos\Framework\Config\ScopeConfig;
use Cosmos\Framework\View\Exception\ViewException;
use Cosmos\Framework\View\Layout\Argument;
use Illuminate\Contracts\Container\Container;

final readonly class BlockFactory
{
    public function __construct(
        private Container $container,
        private ScopeConfig $config,
    ) {}

    /** @param array<string, mixed> $arguments */
    public function create(string $class, array $arguments = []): AbstractBlock
    {
        $block = $this->container->make($class);
        if (! $block instanceof AbstractBlock) {
            throw new ViewException(sprintf('Block class %s must extend %s.', $class, AbstractBlock::class));
        }

        return $block->setData($this->resolve($arguments));
    }

    /**
     * @param  array<array-key, mixed>  $arguments
     * @return array<array-key, mixed>
     */
    public function resolve(array $arguments): array
    {
        foreach ($arguments as $key => $value) {
            $arguments[$key] = match (true) {
                $value instanceof Argument => $this->resolveArgument($value),
                is_array($value) => $this->resolve($value),
                default => $value,
            };
        }

        return $arguments;
    }

    private function resolveArgument(Argument $argument): mixed
    {
        return match ($argument->type) {
            Argument::OBJECT => $this->container->make($argument->value),
            Argument::URL => route($argument->value, $argument->params),
            Argument::CONFIG => $this->config->getValue($argument->value),
            Argument::TRANSLATE => __($argument->value),
            default => $argument->value,
        };
    }
}
