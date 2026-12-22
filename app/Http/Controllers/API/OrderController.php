<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Address;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    private const CANCELLABLE_STATUSES = ['pending', 'placed'];

    private const ORDER_STATUSES = [
        'all', 'pending', 'placed', 'confirmed',
        'shipped', 'forDelivery', 'delivered', 'completed', 'cancelled',
    ];

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $cart = session('cart', []);

        if (empty($cart)) {
            return response()->json(['message' => 'السلة فارغة'], 400);
        }

        DB::transaction(function () use ($request, $cart) {
            $userId = Auth::id();

            $address = Address::create([
                'userId' => $userId,
                ...$request->only(['address'])['address'],
            ]);

            $order = Order::create([
                'userId'     => $userId,
                'addressId'  => $address->addressId,
                'totalPrice' => $this->calculateTotal($cart),
                'status'     => 'pending',
            ]);

            $this->createOrderItems($order->orderId, $cart);

            session()->forget('cart');
        });

        return response()->json(['message' => 'تم إرسال الطلب بنجاح']);
    }


    public function getUserOrders(): AnonymousResourceCollection
    {
        $orders = Order::with(['items.product.images', 'address.city'])
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return OrderResource::collection($orders);
    }

    public function findByIdUserOrder(int $id): OrderResource
    {
        $order = Order::with([
                'address.city',
                'items.product.images' => fn($q) => $q->where('is_main', true),
            ])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        return new OrderResource($order);
    }

    public function getOrderCountsByStatus(): JsonResponse
    {
        $userId = Auth::id();

        $counts = collect(self::ORDER_STATUSES)->mapWithKeys(function (string $status) use ($userId) {
            $query = Order::where('user_id', $userId);

            return [
                $status => $status === 'all'
                    ? $query->count()
                    : $query->where('status', $status)->count(),
            ];
        });

        return response()->json($counts);
    }


    public function cancelOrder(int $id): JsonResponse
    {
        $order = Order::where('user_id', Auth::id())->findOrFail($id);

        if (!in_array($order->status, self::CANCELLABLE_STATUSES, strict: true)) {
            return response()->json(
                ['message' => 'لا يمكن إلغاء الطلب في حالته الحالية'],
                400
            );
        }

        $order->update(['status' => 'cancelled']);

        return response()->json(['message' => 'تم إلغاء الطلب بنجاح']);
    }

    private function calculateTotal(array $cart): float
    {
        return collect($cart)->sum(fn($item) => $item['price'] * $item['quantity']);
    }

    private function createOrderItems(int $orderId, array $cart): void
    {
        $items = collect($cart)->map(fn($item) => [
            'order_id'     => $orderId,
            'product_id'   => $item['id'],
            'quantity'     => $item['quantity'],
            'price'        => $item['price'],
            'card_message' => $item['card_message'] ?? null,
        ])->all();

        OrderItem::insert($items);
    }
}