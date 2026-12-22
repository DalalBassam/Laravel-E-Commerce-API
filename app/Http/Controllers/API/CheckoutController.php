<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{

    public function process(CheckoutRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $address = $this->resolveAddress($request);
            $order   = $this->createOrder($request, $address);
            $this->attachCartItems($order);

            DB::commit();

            return response()->json([
                'success'  => true,
                'order_id' => $order->id,
                'message'  => $this->successMessage($request->payment_method),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء معالجة الطلب: ' . $e->getMessage(),
            ], 500);
        }
    }

  
    public function getOrderUser(int $id): JsonResponse
    {
        $order = Order::with(['address.city', 'items.product.images'])
            ->where('user_id', Auth::id())
            ->where('id', $id)        
            ->firstOrFail();        

        return response()->json(new OrderResource($order));
    }

    private function resolveAddress(CheckoutRequest $request): Address
    {
        return Auth::check()
            ? $this->resolveUserAddress($request)
            : $this->createGuestAddress($request);
    }

  
    private function resolveUserAddress(CheckoutRequest $request): Address
    {
        if ($request->filled('address_id')) {
            return Address::where('id', $request->address_id)
                ->where('userId', Auth::id())
                ->firstOrFail();
        }

        $payload = $this->buildAddressPayload($request->guest_address, Auth::id());

        if ($request->boolean('save_address')) {
            $payload['default'] = ! Auth::user()->addresses()->exists();
            return Address::create($payload);
        }
        $payload['temp'] = true;
        return Address::create($payload);
    }

 
    private function createGuestAddress(CheckoutRequest $request): Address
    {
        return Address::create(
            $this->buildAddressPayload($request->guest_address)
        );
    }

    private function buildAddressPayload(array $raw, ?int $userId = null): array
    {
        return [
            'userId'    => $userId,
            'firstName' => $raw['firstName'],
            'lastName'  => $raw['lastName'],
            'phone'     => $raw['phone'],
            'address'   => $raw['address'],
            'district'  => $raw['district'] ?? null,
            'cityId'    => $raw['cityId']   ?? null,
        ];
    }


    private function createOrder(CheckoutRequest $request, Address $address): Order
    {
        return Order::create([
            'user_id'        => Auth::id(), 
            'address_id'     => $address->id,
            'notes'          => $request->notes,
            'payment_method' => $request->payment_method,
            'click_id'       => $request->payment_method === 'click'
                ? $request->click_id
                : null,
            'status'         => 'pending',
            'total_price'    => $request->total_price,
            'delivery_fee'   => $request->delivery_fee,
        ]);
    }

 
    private function attachCartItems(Order $order): void
    {
        $cartItems = $this->currentCart()->with('product')->get();

        if ($cartItems->isEmpty()) {
            throw new \Exception('السلة فارغة');
        }

        $calculatedTotal = 0;

        $orderItems = $cartItems->map(function (Cart $cartItem) use ($order, &$calculatedTotal) {
            $price            = $cartItem->product->price;
            $calculatedTotal += $price * $cartItem->quantity;

            return [
                'order_id'   => $order->id,
                'product_id' => $cartItem->product_id,
                'quantity'   => $cartItem->quantity,
                'price'      => $price,
            ];
        });

        $expected = $calculatedTotal + $order->delivery_fee;
        if (abs($order->total_price - $expected) > 0.01) {
            throw new \Exception(
                "إجمالي الطلب غير صحيح (متوقع: {$expected}، مُرسَل: {$order->total_price})"
            );
        }

        OrderItem::insert($orderItems->all()); 
        $this->currentCart()->delete();
    }


    private function currentCart(): Builder
    {
        if (Auth::check()) {
            return Cart::where('user_id', Auth::id());
        }

        return Cart::where('session_id', $this->sessionId());
    }


    private function sessionId(): string
    {
        $id = request()->header('X-Session-ID');

        if (! $id) {
            throw new \Exception('مطلوب معرف جلسة صالح');
        }

        return $id;
    }


    private function successMessage(string $paymentMethod): string
    {
        return $paymentMethod === 'click'
            ? 'تم إنشاء الطلب بنجاح، سيتم التواصل معك للتأكيد والدفع عبر كليك'
            : 'تم إنشاء الطلب بنجاح، سيتم الدفع عند الاستلام';
    }
}
