<?php

declare(strict_types=1);

namespace Cosmos\Config\Application\Processor;

use Cosmos\Config\Domain\Source\ValueProcessor;
use Cosmos\Config\Domain\Structure\Field;
use Illuminate\Contracts\Container\Container;

final readonly class ProcessorResolver
{
    public function __construct(private Container $container) {}

    public function for(Field $field): ValueProcessor
    {
        $class = $field->processor ?? match ($field->type) {
            'toggle' => BooleanProcessor::class,
            'multiselect' => ListProcessor::class,
            'password' => EncryptedProcessor::class,
            'number' => NumberProcessor::class,
            default => PlainProcessor::class,
        };

        return $this->container->make($class);
    }
}
