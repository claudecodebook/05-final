<?php

namespace App\UseCase;

use App\DTO\OrderDTO;
use App\Event\OrderCancelledEvent;
use App\Exception\OrderCannotBeCancelledException;
use App\Exception\OrderNotFoundException;
use App\Mapper\OrderMapper;
use App\Repository\OrderRepository;
use App\Service\StockService;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * FASE 05: CancelOrderUseCase - Excepciones Personalizadas
 *
 * ✅ MEJORAS FASE 05:
 * - Lanza excepciones específicas del dominio
 * - OrderNotFoundException, OrderCannotBeCancelledException
 * - Mensajes de error más descriptivos
 *
 * ANTES (Fase 04): throw new \RuntimeException('Order not found')
 * DESPUÉS (Fase 05): throw OrderNotFoundException::withId($orderId)
 */
class CancelOrderUseCase
{
    public function __construct(
        private OrderRepository $orderRepository,
        private StockService $stockService,
        private EventDispatcherInterface $eventDispatcher,
        private OrderMapper $orderMapper
    ) {
    }

    /**
     * Ejecuta el caso de uso de cancelar pedido
     *
     * @param int $orderId ID del pedido a cancelar
     * @return OrderDTO DTO del pedido cancelado
     * @throws OrderNotFoundException Si el pedido no existe
     * @throws OrderCannotBeCancelledException Si el pedido no puede ser cancelado
     */
    public function execute(int $orderId): OrderDTO
    {
        // 1. Obtener pedido
        $order = $this->orderRepository->find($orderId);

        if (!$order) {
            throw OrderNotFoundException::withId($orderId);
        }

        // 2. Validar que se puede cancelar
        if ($order->getStatus() === 'cancelled') {
            throw OrderCannotBeCancelledException::alreadyCancelled($orderId);
        }

        if (in_array($order->getStatus(), ['shipped', 'delivered'])) {
            throw OrderCannotBeCancelledException::alreadyShipped($orderId);
        }

        // 3. Restaurar stock de todos los items
        foreach ($order->getItems() as $item) {
            $this->stockService->restore($item->getProduct(), $item->getQuantity());
        }

        // 4. Marcar como cancelado
        $order->setStatus('cancelled');

        // 5. Persistir
        $this->orderRepository->save($order);

        // 6. Disparar evento
        $this->eventDispatcher->dispatch(
            new OrderCancelledEvent($order),
            OrderCancelledEvent::NAME
        );

        // 7. Retornar DTO
        return $this->orderMapper->toDTO($order);
    }
}
