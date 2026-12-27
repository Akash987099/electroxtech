<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\RecentlyViewedProduct;
use App\Models\Cart;
use App\Models\Wishlist;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class RecentlyViewedController extends Controller
{
    protected $recentlyViewed;

    public function __construct()
    {
        $this->recentlyViewed = new RecentlyViewedProduct();
    }

    public function index()
    {
        $userId = auth()->id();

        $recentlyViewed = $this->recentlyViewed
            ->join('products', 'recently_viewed_products.product_id', '=', 'products.id')
            ->leftJoin('discounts', 'discounts.id', '=', 'products.discount')
            ->leftJoin('brands', 'brands.id', '=', 'products.brands')
            ->where('recently_viewed_products.user_id', $userId)
            ->orderBy('recently_viewed_products.updated_at', 'desc')
            ->select(
                'recently_viewed_products.id as recently_viewed_id',
                'recently_viewed_products.product_id',
                'recently_viewed_products.updated_at as viewed_at',
                'products.id',
                'products.name',
                'products.image',
                'products.price',
                'products.ac_price',
                'products.stock',
                'products.in_stock',
                'products.short_description',
                'products.slug',
                'products.category',
                'products.summer_id',
                'products.product_type',
                'products.type',
                'products.type_value',
                'products.brand_name',
                'discounts.name as discount',
                'brands.name as brand'
            )
            ->limit(20)
            ->get();

        $productIds = $recentlyViewed->pluck('product_id')->unique();
        $quantities = $productIds->isNotEmpty()
            ? Cart::where('user_id', $userId)->whereNull('order_id')
                ->whereIn('product_id', $productIds)
                ->selectRaw('product_id, SUM(qty) as cart_qty')
                ->groupBy('product_id')->pluck('cart_qty', 'product_id')
            : collect();
        $wishlistIds = $productIds->isNotEmpty()
            ? Wishlist::where('user_id', $userId)->whereIn('product_id', $productIds)
                ->pluck('product_id')->flip()
            : collect();
        $ratings = $productIds->isNotEmpty()
            ? Review::whereIn('product_id', $productIds)
                ->selectRaw('product_id, AVG(rating) as average_rating, COUNT(*) as review_count, COUNT(DISTINCT user_id) as rating_users_count')
                ->groupBy('product_id')->get()->keyBy('product_id')
            : collect();

        $recentlyViewed->each(function ($product) use ($quantities, $wishlistIds, $ratings) {
            $qty = (int) $quantities->get($product->product_id, 0);
            $rating = $ratings->get($product->product_id);
            $product->cart_qty = $qty;
            $product->is_in_cart = $qty > 0;
            $product->is_in_wishlist = $wishlistIds->has($product->product_id);
            $product->rating = $rating ? round(max(0, min(5, (float) $rating->average_rating)), 1) : 0;
            $product->review_count = $rating ? (int) $rating->review_count : 0;
            $product->rating_users_count = $rating ? (int) $rating->rating_users_count : 0;
            $product->url = Str::slug($product->name) . '-' . $product->product_id;
            $product->viewed_at = $product->viewed_at
                ? date('Y-m-d H:i:s', strtotime($product->viewed_at))
                : null;
        });

        return response()->json([
            'status' => true,
            'message' => 'Recently viewed products',
            'data' => $recentlyViewed,
        ], 200);
    }

    public function add(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|integer|exists:products,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $userId = auth()->id();
        $product = Product::find($request->product_id);

        if (!$product) {
            return response()->json([
                'status' => false,
                'message' => 'Product not found',
            ], 404);
        }

        $recentlyViewed = RecentlyViewedProduct::updateOrCreate(
            [
                'user_id' => $userId,
                'product_id' => $request->product_id,
            ],
            []
        );

        $recentlyViewed->touch();

        return response()->json([
            'status' => true,
            'message' => 'Product added to recently viewed',
            'data' => [
                'recently_viewed_id' => $recentlyViewed->id,
                'product_id' => $product->id,
                'name' => $product->name,
                'url' => Str::slug($product->name) . '-' . $product->id,
            ],
        ], 200);
    }

    public function remove(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|integer|exists:products,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $deleted = $this->recentlyViewed
            ->where('user_id', auth()->id())
            ->where('product_id', $request->product_id)
            ->delete();

        if (!$deleted) {
            return response()->json([
                'status' => false,
                'message' => 'Product not found in recently viewed',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Product removed from recently viewed',
        ], 200);
    }

    public function clear()
    {
        $this->recentlyViewed
            ->where('user_id', auth()->id())
            ->delete();

        return response()->json([
            'status' => true,
            'message' => 'Recently viewed products cleared',
        ], 200);
    }
}
