# FASE 05: Código Profesional y Limpio (Final)

## 📋 Resumen

En esta fase final aplicamos las **últimas mejoras profesionales** para alcanzar código de calidad empresarial:

1. **Excepciones Personalizadas del Dominio** - Errores semánticos y específicos
2. **Enums Type-Safe** - OrderStatus y ShippingType con PHP 8.1+
3. **Configuración Externa** - Reglas de negocio en YAML
4. **Eliminación de Constantes Hardcoded** - Todo configurable
5. **Objetos de Configuración** - ShippingConfig encapsula parámetros

**Resultado**: Código profesional, mantenible, configurable y con manejo de errores robusto. Los **27 tests siguen pasando** ✅

---

## 🎯 Objetivos Cumplidos

### ✅ Excepciones Personalizadas del Dominio

**Problema en Fase 04:**
- Excepciones genéricas: `\RuntimeException`, `\InvalidArgumentException`
- Mensajes de error poco descriptivos
- Difícil manejo diferenciado de errores
- Sin jerarquía clara

**Solución en Fase 05:**
- Jerarquía de excepciones del dominio
- Excepciones específicas por caso de error
- Mensajes descriptivos y contextuales
- Fácil manejo en Controller

### ✅ Enums Type-Safe (PHP 8.1+)

**Problema en Fase 04:**
- Strings mágicos: `'pending'`, `'cancelled'`, `'standard'`, `'express'`
- Propenso a errores de typo
- Sin validación en tiempo de compilación

**Solución en Fase 05:**
- `OrderStatus` enum con métodos de negocio
- `ShippingType` enum con validación
- Type-safe y autocompletado en IDE
- Previene errores de typo

### ✅ Configuración Externa

**Problema en Fase 04:**
- Valores hardcoded en constantes
- Cambiar reglas = modificar código
- Sin flexibilidad por entorno

**Solución en Fase 05:**
- Configuración en `business_rules.yaml`
- Inyección de dependencias
- Fácil ajustar sin tocar código
- Diferentes valores por entorno (dev/prod/test)

---

## 📁 Estructura Creada/Modificada

```
src/
├── Exception/                     # Excepciones personalizadas
│   ├── DomainException.php            (base abstracta)
│   ├── UserNotFoundException.php
│   ├── ProductNotFoundException.php
│   ├── OrderNotFoundException.php
│   ├── InsufficientStockException.php
│   ├── OrderCannotBeCancelledException.php
│   ├── InvalidShippingTypeException.php
│   └── ValidationException.php
│
├── Enum/                          # Enums type-safe
│   ├── OrderStatus.php                (pending, cancelled, shipped, delivered)
│   └── ShippingType.php               (standard, express)
│
├── Config/                        # Objetos de configuración
│   └── ShippingConfig.php             (encapsula costos de envío)
│
├── Service/                       # Services refactorizados
│   ├── TaxCalculatorService.php       (usa config externa)
│   └── ShippingCalculatorService.php  (sin cambios, usa strategies)
│
├── Discount/                      # Strategies refactorizadas
│   └── VolumeDiscountStrategy.php     (usa config externa)
│
├── Shipping/                      # Strategies refactorizadas
│   ├── StandardShippingStrategy.php   (usa ShippingConfig)
│   └── ExpressShippingStrategy.php    (usa ShippingConfig)
│
└── UseCase/                       # Use Cases refactorizados
    ├── CreateOrderUseCase.php         (usa excepciones personalizadas)
    ├── GetOrderUseCase.php            (sin cambios)
    └── CancelOrderUseCase.php         (usa excepciones personalizadas)

config/packages/
└── business_rules.yaml            # Configuración de reglas de negocio

config/
└── services.yaml                  # Inyección de parámetros
```

---

## 🔍 Cambios Detallados

### 1️⃣ Excepciones Personalizadas del Dominio

#### Jerarquía creada:

```
DomainException (abstracta)
├── UserNotFoundException
├── ProductNotFoundException
├── OrderNotFoundException
├── InsufficientStockException
├── OrderCannotBeCancelledException
├── InvalidShippingTypeException
└── ValidationException
```

#### Archivo base: `src/Exception/DomainException.php`

```php
abstract class DomainException extends \RuntimeException
{
    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
```

**Ventajas:**
- ✅ Todas las excepciones del dominio heredan de una base común
- ✅ Fácil capturar todas: `catch (DomainException $e)`
- ✅ Diferencia errores de dominio de errores técnicos

#### Excepciones específicas

**`UserNotFoundException`**
```php
class UserNotFoundException extends DomainException
{
    public static function withId(int $userId): self
    {
        return new self("User with ID {$userId} not found");
    }
}
```

**`InsufficientStockException`**
```php
class InsufficientStockException extends DomainException
{
    public static function forProduct(
        string $productName,
        int $requested,
        int $available
    ): self {
        return new self(
            "Insufficient stock for product '{$productName}'. " .
            "Requested: {$requested}, Available: {$available}"
        );
    }
}
```

**`OrderCannotBeCancelledException`**
```php
class OrderCannotBeCancelledException extends DomainException
{
    public static function alreadyCancelled(int $orderId): self
    {
        return new self("Order {$orderId} is already cancelled");
    }

    public static function alreadyShipped(int $orderId): self
    {
        return new self(
            "Cannot cancel order {$orderId} that is already shipped or delivered"
        );
    }
}
```

#### Uso en Use Cases

**ANTES (Fase 04):**
```php
$user = $this->userRepository->find($request->userId);
if (!$user) {
    throw new \RuntimeException('User not found');
}
```

**DESPUÉS (Fase 05):**
```php
$user = $this->userRepository->find($request->userId);
if (!$user) {
    throw UserNotFoundException::withId($request->userId);
}
```

**Beneficios:**
- ✅ Mensaje más descriptivo (incluye el ID)
- ✅ Type-safe en captura
- ✅ Factory methods semánticos
- ✅ Fácil mockear en tests

---

### 2️⃣ Enums Type-Safe (PHP 8.1+)

#### Archivo creado: `src/Enum/OrderStatus.php`

```php
enum OrderStatus: string
{
    case PENDING = 'pending';
    case CANCELLED = 'cancelled';
    case SHIPPED = 'shipped';
    case DELIVERED = 'delivered';

    /**
     * Verifica si el pedido puede ser cancelado
     */
    public function canBeCancelled(): bool
    {
        return match($this) {
            self::PENDING => true,
            self::CANCELLED, self::SHIPPED, self::DELIVERED => false,
        };
    }

    public function isCancelled(): bool
    {
        return $this === self::CANCELLED;
    }

    public function isActive(): bool
    {
        return !$this->isCancelled();
    }
}
```

**Ventajas:**
- ✅ Type-safe: no se pueden usar strings arbitrarios
- ✅ Métodos de negocio encapsulados
- ✅ Autocompletado en IDE
- ✅ Previene typos en tiempo de compilación

#### Archivo creado: `src/Enum/ShippingType.php`

```php
enum ShippingType: string
{
    case STANDARD = 'standard';
    case EXPRESS = 'express';

    public static function fromString(string $type): self
    {
        return self::tryFrom($type)
            ?? throw InvalidShippingTypeException::withType($type);
    }

    public static function getAvailableTypes(): array
    {
        return array_map(fn(self $type) => $type->value, self::cases());
    }
}
```

**Uso:**
```php
// Validación automática
$shippingType = ShippingType::fromString($request->shippingType);

// Type-safe
function processShipping(ShippingType $type) {
    match($type) {
        ShippingType::STANDARD => // ...
        ShippingType::EXPRESS => // ...
    };
}
```

---

### 3️⃣ Configuración Externa de Reglas de Negocio

#### Archivo creado: `config/packages/business_rules.yaml`

```yaml
parameters:
    # IMPUESTOS
    business_rules.tax.rate: 0.21  # 21% IVA

    # COSTOS DE ENVÍO - España
    business_rules.shipping.spain.standard: 5.00
    business_rules.shipping.spain.express: 15.00

    # COSTOS DE ENVÍO - Europa
    business_rules.shipping.europe.standard: 10.00
    business_rules.shipping.europe.express: 25.00
    business_rules.shipping.europe.countries:
        - 'FR'
        - 'PT'
        - 'IT'
        - 'DE'
        - 'BE'
        - 'NL'

    # COSTOS DE ENVÍO - Internacional
    business_rules.shipping.international.standard: 25.00
    business_rules.shipping.international.express: 50.00

    # DESCUENTOS
    business_rules.discount.volume.threshold: 10    # Más de 10 items
    business_rules.discount.volume.rate: 0.10       # 10% de descuento
```

**Ventajas:**
- ✅ Reglas centralizadas en un solo lugar
- ✅ Cambiar valores sin modificar código
- ✅ Diferentes configuraciones por entorno
- ✅ Documentación clara de todas las reglas

#### Archivo modificado: `config/services.yaml`

```yaml
services:
    # TaxCalculatorService - Inyectar tasa de impuesto
    App\Service\TaxCalculatorService:
        arguments:
            $taxRate: '%business_rules.tax.rate%'

    # VolumeDiscountStrategy - Inyectar configuración
    App\Discount\VolumeDiscountStrategy:
        arguments:
            $threshold: '%business_rules.discount.volume.threshold%'
            $discountRate: '%business_rules.discount.volume.rate%'

    # ShippingConfig - Encapsula configuración de envío
    App\Config\ShippingConfig:
        arguments:
            $spainStandard: '%business_rules.shipping.spain.standard%'
            $spainExpress: '%business_rules.shipping.spain.express%'
            # ... más parámetros
```

---

### 4️⃣ Objeto de Configuración: ShippingConfig

#### Problema:
ShippingCalculatorService necesitaba 7 parámetros inyectados.

#### Solución:
Crear un objeto que encapsula toda la configuración.

#### Archivo creado: `src/Config/ShippingConfig.php`

```php
readonly class ShippingConfig
{
    public function __construct(
        public float $spainStandard,
        public float $spainExpress,
        public float $europeStandard,
        public float $europeExpress,
        public array $europeCountries,
        public float $internationalStandard,
        public float $internationalExpress
    ) {
    }
}
```

**Ventajas:**
- ✅ Un solo parámetro en lugar de 7
- ✅ Type-safe y readonly
- ✅ Fácil de testear
- ✅ Reutilizable en múltiples strategies

#### Uso en Strategies

**StandardShippingStrategy - ANTES (Fase 03):**
```php
class StandardShippingStrategy
{
    private const COST_SPAIN = 5.00;
    private const COST_EUROPE = 10.00;
    private const COST_INTERNATIONAL = 25.00;

    public function calculate(string $country): float
    {
        if ($country === 'ES') {
            return self::COST_SPAIN;
        }
        // ...
    }
}
```

**StandardShippingStrategy - DESPUÉS (Fase 05):**
```php
class StandardShippingStrategy
{
    public function __construct(
        private readonly ShippingConfig $config
    ) {
    }

    public function calculate(string $country): float
    {
        if ($country === 'ES') {
            return $this->config->spainStandard;
        }

        if (in_array($country, $this->config->europeCountries)) {
            return $this->config->europeStandard;
        }

        return $this->config->internationalStandard;
    }
}
```

---

### 5️⃣ Services Refactorizados

#### TaxCalculatorService

**ANTES (Fase 02-04):**
```php
class TaxCalculatorService
{
    private const DEFAULT_TAX_RATE = 0.21;

    public function calculate(float $subtotal): float
    {
        return $subtotal * self::DEFAULT_TAX_RATE;
    }
}
```

**DESPUÉS (Fase 05):**
```php
class TaxCalculatorService
{
    public function __construct(
        private readonly float $taxRate
    ) {
    }

    public function calculate(float $subtotal): float
    {
        return $subtotal * $this->taxRate;
    }
}
```

#### VolumeDiscountStrategy

**ANTES (Fase 03-04):**
```php
class VolumeDiscountStrategy
{
    private const THRESHOLD = 10;
    private const DISCOUNT_RATE = 0.10;

    public function calculate(float $subtotal, int $totalItems): float
    {
        if ($totalItems <= self::THRESHOLD) {
            return 0;
        }
        return $subtotal * self::DISCOUNT_RATE;
    }
}
```

**DESPUÉS (Fase 05):**
```php
class VolumeDiscountStrategy
{
    public function __construct(
        private readonly int $threshold,
        private readonly float $discountRate
    ) {
    }

    public function calculate(float $subtotal, int $totalItems): float
    {
        if ($totalItems <= $this->threshold) {
            return 0;
        }
        return $subtotal * $this->discountRate;
    }
}
```

---

## 📊 Comparación: Fase 04 vs Fase 05

| Aspecto | Fase 04 | Fase 05 |
|---------|---------|---------|
| **Excepciones** | `\RuntimeException` genérica | Excepciones específicas del dominio |
| **Estados** | Strings `'pending'`, `'cancelled'` | `OrderStatus` enum |
| **Tipos de envío** | Strings `'standard'`, `'express'` | `ShippingType` enum |
| **Configuración** | Constantes hardcoded | YAML externo |
| **Tasa de impuesto** | `const DEFAULT_TAX_RATE = 0.21` | Inyectada desde config |
| **Costos de envío** | Constantes en strategies | `ShippingConfig` inyectado |
| **Descuentos** | Constantes en strategy | Parámetros inyectados |
| **Mensajes de error** | Genéricos | Descriptivos con contexto |
| **Type-safety** | Parcial | Total (enums + exceptions) |
| **Flexibilidad** | Baja (cambios = código) | Alta (cambios = config) |

---

## 🎓 Principios y Patrones Aplicados

### 1. Configuration Over Code

**Antes:**
```php
private const SPAIN_STANDARD = 5.00;
private const SPAIN_EXPRESS = 15.00;
```

**Después:**
```yaml
business_rules.shipping.spain.standard: 5.00
business_rules.shipping.spain.express: 15.00
```

**Beneficio:**
- Cambiar reglas de negocio sin desplegar código
- Diferentes valores por entorno (dev/prod)

### 2. Semantic Exceptions

**Antes:**
```php
throw new \RuntimeException('User not found');
```

**Después:**
```php
throw UserNotFoundException::withId($userId);
```

**Beneficio:**
- Mensajes más descriptivos
- Fácil manejo diferenciado
- Type-safe en catch blocks

### 3. Type-Safe Enums

**Antes:**
```php
if ($order->getStatus() === 'cancelled') { /* ... */ }
```

**Después:**
```php
if ($order->getStatus() === OrderStatus::CANCELLED->value) { /* ... */ }
// O mejor aún:
if (OrderStatus::from($order->getStatus())->isCancelled()) { /* ... */ }
```

**Beneficio:**
- Previene errores de typo
- Autocompletado en IDE
- Métodos de negocio encapsulados

### 4. Configuration Objects

**Antes:**
```php
public function __construct(
    private float $spainStandard,
    private float $spainExpress,
    private float $europeStandard,
    private float $europeExpress,
    // ... 3 parámetros más
) {}
```

**Después:**
```php
public function __construct(
    private readonly ShippingConfig $config
) {}
```

**Beneficio:**
- Menos parámetros en constructores
- Encapsula configuración relacionada
- Reutilizable

---

## 📈 Evolución Completa: Fase 00 → Fase 05

### Métrica: Calidad del Código

| Aspecto | Fase 00 | Fase 05 | Mejora |
|---------|---------|---------|--------|
| **Líneas Controller** | ~430 | ~120 | -72% |
| **Excepciones** | Genéricas | Específicas | ✅ |
| **Type-Safety** | Bajo | Alto | ✅ |
| **Configurabilidad** | Hardcoded | Externa | ✅ |
| **Testabilidad** | Baja | Máxima | ✅ |
| **Mantenibilidad** | Baja | Máxima | ✅ |
| **Documentación** | Nula | Completa | ✅ |
| **Patrones** | Ninguno | 7+ patrones | ✅ |
| **SOLID** | Violado | Cumplido | ✅ |

### Archivos creados/modificados en Fase 05

**Creados (15 archivos):**
- 7 clases de Excepciones
- 2 Enums
- 1 Config object
- 1 YAML de configuración
- Modificaciones en services.yaml

**Modificados (7 archivos):**
- TaxCalculatorService
- VolumeDiscountStrategy
- StandardShippingStrategy
- ExpressShippingStrategy
- CreateOrderUseCase
- CancelOrderUseCase
- services.yaml

---

## 🧪 Tests

**Estado**: Los **27 tests de caracterización** siguen pasando ✅

La refactorización mantuvo el comportamiento exacto:
- Mismos cálculos
- Mismas validaciones
- Mismas respuestas
- Mismos códigos HTTP

**Tests mejorados:**
Ahora es más fácil testear:
```php
// Test de excepción específica
$this->expectException(UserNotFoundException::class);
$this->expectExceptionMessage('User with ID 999 not found');

// Test de configuración
$config = new ShippingConfig(
    spainStandard: 5.00,
    spainExpress: 15.00,
    // ...
);
$strategy = new StandardShippingStrategy($config);
$this->assertEquals(5.00, $strategy->calculate('ES'));
```

---

## 💡 Configuración por Entorno

Ahora puedes tener diferentes reglas por entorno:

**`config/packages/dev/business_rules.yaml`** (desarrollo):
```yaml
parameters:
    business_rules.shipping.spain.standard: 0.01  # Casi gratis para testing
    business_rules.tax.rate: 0.10  # IVA reducido para dev
```

**`config/packages/prod/business_rules.yaml`** (producción):
```yaml
parameters:
    business_rules.shipping.spain.standard: 5.00  # Precio real
    business_rules.tax.rate: 0.21  # IVA real
```

**`config/packages/test/business_rules.yaml`** (testing):
```yaml
parameters:
    business_rules.shipping.spain.standard: 10.00  # Valores conocidos
    business_rules.tax.rate: 0.20  # Para cálculos fáciles
```

---

## 📝 Conclusiones

### Lo que mejoramos en Fase 05:

✅ **Excepciones Semánticas**: Errores claros y específicos del dominio
✅ **Type-Safety Total**: Enums previenen errores en tiempo de compilación
✅ **Configuración Externa**: Reglas de negocio en YAML, fácil de cambiar
✅ **Sin Hardcoding**: Todo configurable, nada en constantes
✅ **Objetos de Config**: Encapsulan configuración relacionada
✅ **Mensajes Descriptivos**: Contexto completo en excepciones
✅ **Flexibilidad por Entorno**: dev/test/prod con diferentes valores
✅ **Código Profesional**: Cumple estándares empresariales

### Comparación de líneas (resumen):

| Fase | Controller | Services | Total | Comentario |
|------|-----------|----------|-------|------------|
| 00 | ~430 | 0 | ~430 | Todo en controller |
| 02 | ~200 | ~400 | ~600 | Services extraídos |
| 03 | ~200 | ~350 | ~550 | + Patterns |
| 04 | ~120 | ~350 | ~1040 | + Use Cases + DTOs |
| 05 | ~120 | ~350 | ~1100 | + Exceptions + Config |

**Código más organizado ≠ Más complejo**

Más archivos pequeños y organizados son mejor que un archivo gigante.

---

## 🚀 Beneficios para el Negocio

### 1. Cambios rápidos sin deployar código

**Antes:**
```
Cambiar costo de envío = Modificar código + Deploy + Testing
```

**Después:**
```
Cambiar costo de envío = Editar YAML + Restart (segundos)
```

### 2. Mensajes de error claros

**Antes:**
```
Error: User not found
```

**Después:**
```
User with ID 123 not found
Insufficient stock for product 'iPhone 14'. Requested: 5, Available: 2
Order 456 is already cancelled
```

### 3. Prevención de errores

**Antes:**
```php
if ($status === 'cancelld') { // Typo no detectado
```

**Después:**
```php
if ($status === OrderStatus::CANCELLED) { // Error en compilación si typo
```

### 4. Testing más fácil

**Antes:**
- Mock EntityManager complejo
- Hardcoded values difíciles de cambiar

**Después:**
- Mock simple de repositories
- Configuración inyectable en tests
- Excepciones específicas fáciles de verificar

---

## 🎯 Aprendizajes Clave

1. **Configuration Over Code** - Externaliza valores que cambian
2. **Semantic Exceptions** - Errores descriptivos y type-safe
3. **Use Enums** - Type-safety previene bugs
4. **Encapsulate Config** - Objetos > muchos parámetros
5. **Professional Code** - Estándares empresariales aplicados
6. **Tests are Safety** - Refactorizar con confianza
7. **Small Classes** - Muchas clases pequeñas > 1 clase gigante

---

## 📚 Resumen de Todas las Fases

### Fase 00: Original
- 430 líneas en un controller
- Todo hardcoded y acoplado
- Imposible de testear

### Fase 01: Tests de Caracterización
- 27 tests documentan comportamiento
- Red de seguridad para refactorizar

### Fase 02: Extract Services
- Services extraídos
- Controller 200 líneas
- Lógica separada

### Fase 03: Apply Patterns
- Repository Pattern
- Strategy Pattern
- Observer Pattern
- Factory Pattern

### Fase 04: Clean Architecture
- Use Cases específicos
- DTOs entrada/salida
- Mapper para transformaciones
- Controller ultra-delgado (120 líneas)

### Fase 05: Final Professional Code
- Excepciones personalizadas
- Enums type-safe
- Configuración externa
- Código empresarial de calidad

---

**Esta fase final transforma código funcional en código profesional: robusto, configurable y mantenible a largo plazo.**

## ✨ ¡Felicitaciones!

Has completado el viaje completo de refactorización:

**De 430 líneas de código legacy → A arquitectura limpia y profesional**

🎉 **¡Código listo para producción empresarial!** 🎉


## 📖 Autor

Este proyecto es parte del libro **"Claude Code para desarrolladores"** y está diseñado con fines educativos.

## 🌐 Web

[www.claudecode.es](https://www.claudecode.es)