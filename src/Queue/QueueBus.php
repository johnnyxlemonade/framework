<?php

declare(strict_types=1);

/*
 * This file is part of the Lemonade Framework.
 *
 * (c) Jan Mudrak <honzamudrak@gmail.com>
 *
 * This source file is licensed under the Apache License, Version 2.0.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Lemonade\Framework\Queue;

use Closure;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Container\ScopeFactoryInterface;
use Lemonade\Framework\Queue\Exception\QueueHandlerFailureException;
use Lemonade\Framework\Queue\Exception\QueueLeaseLostException;

final class QueueBus implements QueueBusInterface
{
    private readonly JobHandlerRegistry $handlers;
    private readonly JobHandlerInvoker $invoker;

    /** @var array<string, QueueTransportInterface|(Closure():QueueTransportInterface)> */
    private array $transports;

    /**
     * Existing transport instances remain supported; framework composition may defer a transport through a closure.
     *
     * @param array<string, QueueTransportInterface|(Closure():QueueTransportInterface)> $transports
     */
    public function __construct(
        ContainerInterface $container,
        array $transports,
        private readonly string $defaultTransport = 'sync',
        ?JobHandlerRegistry $handlers = null,
        ?JobHandlerInvoker $invoker = null,
    ) {
        $this->transports = $transports;
        $this->handlers = $handlers ?? new JobHandlerRegistry();
        if ($invoker === null) {
            if (!$container instanceof ScopeFactoryInterface) {
                throw new \LogicException(sprintf(
                    'QueueBus container must implement %s to invoke handlers.',
                    ScopeFactoryInterface::class,
                ));
            }

            $invoker = new JobHandlerInvoker($this->handlers, $container);
        }

        $this->invoker = $invoker;
    }

    public function dispatch(object $message, ?string $transport = null, string $queue = 'default', int $delaySeconds = 0): void
    {
        $transportName = $transport ?? $this->defaultTransport;
        $resolved = $this->transport($transportName);

        if ($transportName === 'sync') {
            $this->handle(
                item: new QueuedMessage($message, $queue),
                transport: $transportName,
                bindQueuedMessage: false,
            );

            return;
        }

        $resolved->enqueue(new QueuedMessage($message, $queue), $delaySeconds);
    }

    /**
     * @param (callable(object): void)|string $handler
     */
    public function addHandler(string $messageClass, callable|string $handler): void
    {
        $this->handlers->register($messageClass, $handler);
    }

    public function processNext(string $queue = 'default', ?string $transport = null): bool
    {
        $transportName = $transport ?? $this->defaultTransport;
        $resolved = $this->transport($transportName);
        $item = $resolved->dequeue($queue);

        if (!$item instanceof QueuedMessage) {
            return false;
        }

        try {
            $lease = $resolved instanceof RenewableQueueTransportInterface
                ? new QueueLease($resolved, $item)
                : null;
            $this->handle(
                item: $item,
                transport: $transportName,
                bindQueuedMessage: true,
                queueLease: $lease,
            );
        } catch (QueueLeaseLostException $exception) {
            throw $exception;
        } catch (\Throwable $handlerException) {
            try {
                $resolved->fail($item, $handlerException->getMessage());
            } catch (\Throwable $failException) {
                throw new QueueHandlerFailureException($handlerException, $failException);
            }

            throw $handlerException;
        }

        $resolved->ack($item);

        return true;
    }

    private function handle(
        QueuedMessage $item,
        string $transport,
        bool $bindQueuedMessage,
        ?QueueLeaseInterface $queueLease = null,
    ): void {
        $context = JobContext::fromQueuedMessage($item, $transport);
        $this->invoker->invoke(
            context: $context,
            queuedMessage: $bindQueuedMessage ? $item : null,
            queueLease: $queueLease,
        );
    }

    private function transport(string $name): QueueTransportInterface
    {
        if (!isset($this->transports[$name])) {
            throw new \RuntimeException(sprintf('Queue transport "%s" is not configured.', $name));
        }

        $transport = $this->transports[$name];
        if ($transport instanceof Closure) {
            $transport = $transport();
            $this->transports[$name] = $transport;
        }

        return $transport;
    }
}
