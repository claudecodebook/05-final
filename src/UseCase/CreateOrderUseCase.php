<?php

namespace App\UseCase;

use App\DTO\CreateOrderRequest;
use App\DTO\OrderDTO;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Event\OrderCreatedEvent;
use App\Exception\InsufficientStockException;
use App\Exception\ProductNotFoundException;
use App\Exception\UserNotFoundException;
use App\Mapper\OrderMapper;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use App\Service\DiscountCalculatorService;
use App\Service\ShippingCalculatorService;
use App\Service\StockService;
use App\Service\TaxCalculatorService;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * FASE 05: CreateOrderUseCase - Excepciones Personalizadas
 *
 * ✅ MEJORAS FASE 05:
 * - Lanza excepciones específicas del dominio
 * - UserNotFoundException, ProductNotFoundException, InsufficientStockException
 * - Mensajes de error más descriptivos
 * - Fácil manejo diferenciado de errores en Controller
 *
 * ANTES (Fase 04): throw new \RuntimeException('User not found')
 * DESPUÉS (Fase 05): throw UserNotFoundException::withId($userId)
 */
class CreateOrderUseCase
{
    public function __construct(
        private UserRepository $userRepository,
        private ProductRepository $productRepository,
        private OrderRepository $orderRepository,
        private TaxCalculatorService $taxCalculator,
        private ShippingCalculatorService $shippingCalculator,
        private DiscountCalculatorService $discountCalculator,
        private StockService $stockService,
        private EventDispatcherInterface $eventDispatcher,
        private OrderMapper $orderMapper
    ) {
    }

    /**
     * Ejecuta el caso de uso de creación de pedido
     *
     * @param CreateOrderRequest $request Datos de la solicitud
     * @return OrderDTO DTO del pedido creado
     * @throws UserNotFoundException Si el usuario no existe
     * @throws ProductNotFoundException Si algún producto no existe
     * @throws InsufficientStockException Si no hay stock suficiente
     */
    public function execute(CreateOrderRequest $request): OrderDTO
    {
        // 1. Obtener usuario
        $user = $this->userRepository->find($request->userId);
        if (!$user) {
            throw UserNotFoundException::withId($request->userId);
        }

        // 2. Crear la orden
        $order = new Order();
        $order->setUser($user);

        // 3. Procesar items y calcular subtotal
        $subtotal = 0;
        $totalItems = 0;

        foreach ($request->items as $itemRequest) {
            $product = $this->productRepository->find($itemRequest->productId);

            if (!$product) {
                throw ProductNotFoundException::withId($itemRequest->productId);
            }

            // Validar stock ANTES de reservar
            if (!$this->stockService->hasStock($product, $itemRequest->quantity)) {
                $available = $product->getStock();
                throw InsufficientStockException::forProduct(
                    $product->getName(),
                    $itemRequest->quantity,
                    $available
                );
            }

            // Crear order item
            $price = (float) $product->getPrice();
            $itemTotal = $price * $itemRequest->quantity;

            $orderItem = new OrderItem();
            $orderItem->setProduct($product);
            $orderItem->setQuantity($itemRequest->quantity);
            $orderItem->setPrice(number_format($price, 2, '.', ''));
            $orderItem->setTotal(number_format($itemTotal, 2, '.', ''));

            $order->addItem($orderItem);

            $subtotal += $itemTotal;
            $totalItems += $itemRequest->quantity;

            // Reservar stock
            $this->stockService->reserve($product, $itemRequest->quantity);
        }

        // 4. Aplicar descuento por volumen
        $subtotalAfterDiscount = $this->discountCalculator->applyDiscount($subtotal, $totalItems);
        $order->setSubtotal(number_format($subtotalAfterDiscount, 2, '.', ''));

        // 5. Calcular impuestos (sobre subtotal CON descuento)
        $tax = $this->taxCalculator->calculate($subtotalAfterDiscount);
        $order->setTax(number_format($tax, 2, '.', ''));

        // 6. Calcular envío
        $shippingCost = $this->shippingCalculator->calculate($user->getCountry(), $request->shippingType);
        $order->setShipping(number_format($shippingCost, 2, '.', ''));

        // 7. Calcular total
        $total = $subtotalAfterDiscount + $tax + $shippingCost;
        $order->setTotal(number_format($total, 2, '.', ''));

        // 8. Persistir
        $this->orderRepository->save($order);

        // 9. Disparar evento
        $this->eventDispatcher->dispatch(
            new OrderCreatedEvent($order),
            OrderCreatedEvent::NAME
        );

        // 10. Retornar DTO
        return $this->orderMapper->toDTO($order);
    }
}
