<?php

namespace App\Http\Controllers\API;

use App\Models\Cart;
use App\Models\Product;
use App\Http\Controllers\Controller;
use App\Http\Resources\CartResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class CartController extends Controller
{
    private const MAX_QUANTITY = 10;

    public function addToCart(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'quantity' => 'required|integer|min:1|max:' . self::MAX_QUANTITY,
        ]);

        $userId    = Auth::id();
        $sessionId = $userId ? null : $request->header('X-Session-ID');

        if (!$userId && !$sessionId) {
            return response()->json(['message' => 'Session ID مطلوب للزوار'], 400);
        }

        $query = Cart::where('product_id', $product->id)
            ->when($userId, fn($q) => $q->where('user_id', $userId))
            ->when(!$userId, fn($q) => $q->where('session_id', $sessionId));

        $cartItem = $query->first();

        if ($cartItem) {
            $newQty = min($cartItem->quantity + $request->quantity, self::MAX_QUANTITY);

            if ($newQty === $cartItem->quantity) {
                return response()->json([
                    'success' => false,
                    'message' => 'تم الوصول إلى الحد الأقصى للكمية (' . self::MAX_QUANTITY . ')'
                ], 422);
            }

            $cartItem->update(['quantity' => $newQty]);
        } else {
            $cartItem = Cart::create([
                'product_id' => $product->id,
                'quantity'   => min($request->quantity, self::MAX_QUANTITY),
                'user_id'    => $userId,
                'session_id' => $sessionId,
            ]);
        }

        return response()->json([
            'success'    => true,
            'cart_count' => $this->getCartCount($userId, $sessionId),
            'data'       => new CartResource($cartItem->fresh()->load('product')),
        ]);
    }

    public function getCart(Request $request): JsonResponse
    {
        $userId    = Auth::id();
        $sessionId = $request->header('X-Session-ID');

        if (!$userId && !$sessionId) {
            return response()->json(['message' => 'Session ID مطلوب للزوار'], 400);
        }

        $cartItems = Cart::with(['product.images'])
            ->when($userId, fn($q) => $q->where('user_id', $userId))
            ->when(!$userId, fn($q) => $q->where('session_id', $sessionId))
            ->get();

        return response()->json([
            'success'    => true,
            'items'      => CartResource::collection($cartItems),
            'cart_count' => $cartItems->sum('quantity'),
            'total'      => $this->calcTotal($cartItems),
        ]);
    }

    public function mergeCart(Request $request): JsonResponse
    {
        $sessionId = $request->header('X-Session-ID');

        if (!$sessionId) {
            return response()->json(['message' => 'Session ID مفقود'], 400);
        }

        $this->mergeGuestCart(Auth::id(), $sessionId);

        return response()->json(['success' => true]);
    }

    public function updateCartItem(Request $request, Cart $cartItem): JsonResponse
    {
        $request->validate([
            'quantity' => 'required|integer|min:1|max:' . self::MAX_QUANTITY,
        ]);

        $cartItem->update(['quantity' => $request->quantity]);

        $userId    = $cartItem->user_id;
        $sessionId = $cartItem->session_id;

        return response()->json([
            'success'    => true,
            'cart_count' => $this->getCartCount($userId, $sessionId),
            'total'      => $this->calcTotal(
                Cart::with('product')
                    ->when($userId, fn($q) => $q->where('user_id', $userId))
                    ->when(!$userId, fn($q) => $q->where('session_id', $sessionId))
                    ->get()
            ),
        ]);
    }

    public function removeCartItem(Cart $cartItem): JsonResponse
    {
        $userId    = $cartItem->user_id;
        $sessionId = $cartItem->session_id;

        $cartItem->delete();

        return response()->json([
            'success'    => true,
            'cart_count' => $this->getCartCount($userId, $sessionId),
        ]);
    }

    public function clearCart(Request $request): JsonResponse
    {
        $userId    = Auth::id();
        $sessionId = $request->header('X-Session-ID');

        if (!$userId && !$sessionId) {
            return response()->json(['message' => 'Session ID مطلوب للزوار'], 400);
        }

        Cart::when($userId, fn($q) => $q->where('user_id', $userId))
            ->when(!$userId, fn($q) => $q->where('session_id', $sessionId))
            ->delete();

        return response()->json([
            'success'    => true,
            'cart_count' => 0,
            'total'      => 0,
        ]);
    }

    public function getSessionId(): JsonResponse
    {
        if (!Session::has('cart_session_id')) {
            $sessionId = Str::uuid()->toString();
            Session::put('cart_session_id', $sessionId);
        } else {
            $sessionId = Session::get('cart_session_id');
        }

        return response()->json(['session_id' => $sessionId]);
    }


    private function mergeGuestCart(int $userId, string $sessionId): void
    {
        DB::transaction(function () use ($userId, $sessionId) {
            $guestItems = Cart::where('session_id', $sessionId)
                ->whereNull('user_id')
                ->get();

            foreach ($guestItems as $guestItem) {
                $existing = Cart::where('user_id', $userId)
                    ->where('product_id', $guestItem->product_id)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'quantity' => min($existing->quantity + $guestItem->quantity, self::MAX_QUANTITY)
                    ]);
                    $guestItem->delete();
                } else {
                    $guestItem->update(['user_id' => $userId, 'session_id' => null]);
                }
            }
        });
    }

    private function getCartCount(?int $userId, ?string $sessionId): int
    {
        return Cart::when($userId, fn($q) => $q->where('user_id', $userId))
            ->when(!$userId, fn($q) => $q->where('session_id', $sessionId))
            ->sum('quantity');
    }

    private function calcTotal($cartItems): float
    {
        return $cartItems->sum(fn($item) => $item->product->price * $item->quantity);
    }
}