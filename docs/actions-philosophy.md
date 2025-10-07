# Philosophy: Quando Usare Actions

## 🎯 Regola d'Oro

> **"Non creare un'Action se viene chiamata UNA SOLA VOLTA"**

## ❌ Anti-Pattern: Actions Inutili

### Esempio SBAGLIATO

```php
// ❌ Action chiamata UNA SOLA VOLTA
class GetAuthenticatedClientAction
{
    use QueueableAction;
    
    public function execute(): ?Client
    {
        return Auth::guard('api')->client();
    }
}

// Controller
class ClientController
{
    public function __construct(
        private readonly GetAuthenticatedClientAction $getClient
    ) {}
    
    public function test()
    {
        $client = $this->getClient->execute(); // Chiamata UNA VOLTA
    }
}
```

**Perché è sbagliato:**
1. ❌ Over-engineering
2. ❌ Aggiunge complessità inutile
3. ❌ Non c'è riuso
4. ❌ Non c'è logica complessa
5. ❌ Non serve la coda

### Soluzione CORRETTA

```php
// ✅ Usa direttamente il codice semplice
class ClientController
{
    public function test()
    {
        $client = Auth::guard('api')->client(); // SEMPLICE E DIRETTO
    }
}
```

## ✅ Quando Usare Actions

### 1. **Riutilizzo** (chiamata in più punti)

```php
// ✅ Action riutilizzata in 5 controller diversi
class CreateContactsForSurveyAction
{
    use QueueableAction;
    
    public function execute(Survey $survey, array $contacts): Collection
    {
        // Logica complessa...
    }
}

// Usata in:
// - SurveyController
// - ImportController
// - BulkCreateController
// - WebhookController
// - ApiV2Controller
```

### 2. **Queueable** (operazioni asincrone)

```php
// ✅ Action che DEVE essere messa in coda
class SendMassEmailAction
{
    use QueueableAction;
    
    public string $queue = 'emails';
    public int $tries = 3;
    
    public function execute(array $recipients, string $template): void
    {
        // Operazione pesante che va in coda
    }
}

// Utilizzo
$this->sendMassEmail->onQueue('emails')->execute($users, 'welcome');
```

### 3. **Logica Complessa** (business logic)

```php
// ✅ Action con logica di business complessa
class CalculateInvoiceAction
{
    use QueueableAction;
    
    public function execute(Order $order): Invoice
    {
        $subtotal = $this->calculateSubtotal($order);
        $taxes = $this->calculateTaxes($subtotal, $order->country);
        $discount = $this->applyDiscounts($order, $subtotal);
        $shipping = $this->calculateShipping($order);
        
        return new Invoice([
            'subtotal' => $subtotal,
            'taxes' => $taxes,
            'discount' => $discount,
            'shipping' => $shipping,
            'total' => $subtotal + $taxes - $discount + $shipping,
        ]);
    }
    
    private function calculateSubtotal(Order $order): float { }
    private function calculateTaxes(float $amount, string $country): float { }
    private function applyDiscounts(Order $order, float $amount): float { }
    private function calculateShipping(Order $order): float { }
}
```

### 4. **Testing Isolato**

```php
// ✅ Action che beneficia di test isolati
class ValidateCreditCardAction
{
    use QueueableAction;
    
    public function execute(string $number, string $cvv, string $expiry): bool
    {
        // Logica complessa di validazione
        // Beneficia di unit test dedicati
    }
}

// Test
test('validates credit card correctly', function () {
    $action = new ValidateCreditCardAction();
    expect($action->execute('4111111111111111', '123', '12/25'))->toBeTrue();
});
```

## 📊 Checklist: Devo Creare un'Action?

```
□ Viene chiamata in 2+ punti?
□ Ha logica di business complessa (>20 righe)?
□ Deve essere messa in coda?
□ Beneficia di test isolati?
□ Può essere riutilizzata in futuro?

Se hai risposto NO a tutte → ❌ NON creare l'Action
Se hai risposto SI ad almeno 2 → ✅ Crea l'Action
```

## 🏗️ Struttura Actions nel Progetto

```
app/Actions/
└── Survey/
    └── CreateContactsForSurveyAction.php   ✅ HA SENSO!
```

**Perché questa Action HA SENSO:**
- ✅ Può essere riutilizzata (import, webhook, API v2)
- ✅ Può essere messa in coda per bulk operations
- ✅ Ha logica complessa (batch creation, validazione)
- ✅ Beneficia di test isolati

## ❌ Actions Rimosse (Over-Engineering)

```
✗ app/Actions/Client/GetAuthenticatedClientAction.php
  → Sostituito con: Auth::guard('api')->client()
  
✗ app/Actions/Client/GetClientPermissionsAction.php
  → Sostituito con: $client->getAllPermissions()->pluck('name')
  
✗ app/Actions/Client/GetClientRolesAction.php
  → Sostituito con: $client->getRoleNames()->toArray()
  
✗ app/Actions/Client/CheckClientPermissionAction.php
  → Sostituito con: $client->hasPermissionTo('permission')
  
✗ app/Actions/Client/CheckClientRoleAction.php
  → Sostituito con: $client->hasRole('role')
```

**Perché rimosse:**
- ❌ Chiamate UNA SOLA VOLTA
- ❌ Logica troppo semplice (1 riga)
- ❌ Nessun beneficio
- ❌ Solo complessità aggiunta

## 💡 Principi Guida

### KISS > Actions
```php
// ❌ Over-engineering
$client = $this->getAuthenticatedClient->execute();

// ✅ KISS
$client = Auth::guard('api')->client();
```

### DRY con Criterio
```php
// ❌ DRY cieco (1 sola chiamata)
class DoOneThing { public function execute() { return 1+1; } }

// ✅ DRY intelligente (5+ chiamate)
class CalculateComplexThing { /* 50 righe di logica */ }
```

### Testabilità Reale
```php
// ❌ Falsa testabilità (testo banale)
test('get client returns client', function () {
    $action = new GetAuthenticatedClientAction();
    expect($action->execute())->toBeInstanceOf(Client::class);
});

// ✅ Testabilità utile
test('creates 1000 contacts correctly', function () {
    $action = new CreateContactsForSurveyAction();
    $contacts = $action->execute($survey, $data);
    expect($contacts)->toHaveCount(1000);
    expect(Contact::where('survey_id', $survey->id)->count())->toBe(1000);
});
```

## 🎯 Conclusioni

### Quando NON creare Actions:
- ❌ Chiamate singole
- ❌ Logica banale (1-2 righe)
- ❌ Nessun riuso previsto
- ❌ Solo per "applicare SOLID"

### Quando creare Actions:
- ✅ Riutilizzo reale
- ✅ Queueable necessario
- ✅ Logica complessa
- ✅ Testing utile

### Filosofia Finale:

> **"La semplicità è la massima sofisticazione"**  
> — Leonardo da Vinci

**Applicato al codice:**
- Preferisci **codice diretto** alle abstrazioni inutili
- Crea Actions solo quando **hanno senso**
- KISS > DRY cieco
- Semplicità > Pattern applicati a caso

---

*"Actions are powerful, but power without purpose is just noise"*


