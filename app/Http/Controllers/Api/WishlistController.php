<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Wishlist;
use App\Models\Cart;
use App\Models\Review;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class WishlistController extends Controller
{
    protected $wishlist;

    public function __construct()
    {
        $this->wishlist = new Wishlist();
    }

    public function index(Request $request)
    {
        $user_id = auth()->id();

        $wishlist = $this->wishlist->join('products', 'wishlists.product_id', '=', 'products.id')
            ->leftJoin('discounts', 'discounts.id', '=', 'products.discount')
            ->leftJoin('brands', 'brands.id', '=', 'products.brands')
            ->where('wishlists.user_id', $user_id)
            ->select(
                'wishlists.id as wishlist_id', 'wishlists.product_id',
                'products.id', 'products.name', 'products.image', 'products.price',
                'products.ac_price', 'products.stock', 'products.in_stock',
                'products.short_description', 'products.summer_id', 'products.slug',
                'products.type', 'products.type_value', 'products.category',
                'products.product_type', 'products.brand_name',
                'discounts.name as discount', 'brands.name as brand'
            )->get();

        $productIds = $wishlist->pluck('product_id')->unique();
        $quantities = Cart::where('user_id', $user_id)->whereNull('order_id')
            ->whereIn('product_id', $productIds)
            ->selectRaw('product_id, SUM(qty) as cart_qty')->groupBy('product_id')
            ->pluck('cart_qty', 'product_id');
        $ratings = Review::whereIn('product_id', $productIds)
            ->selectRaw('product_id, AVG(rating) as average_rating, COUNT(*) as review_count, COUNT(DISTINCT user_id) as rating_users_count')
            ->groupBy('product_id')->get()->keyBy('product_id');

        $wishlist->each(function ($product) use ($quantities, $ratings) {
            $qty = (int) $quantities->get($product->product_id, 0);
            $rating = $ratings->get($product->product_id);
            $product->cart_qty = $qty;
            $product->is_in_cart = $qty > 0;
            $product->is_in_wishlist = true;
            $product->rating = $rating ? round(max(0, min(5, (float) $rating->average_rating)), 1) : 0;
            $product->review_count = $rating ? (int) $rating->review_count : 0;
            $product->rating_users_count = $rating ? (int) $rating->rating_users_count : 0;
            $product->url = Str::slug($product->name) . '-' . $product->product_id;
        });

        return response()->json([
            'status' => true,
            'message' => 'Success',
            "data" => $wishlist
        ]);
    }

    public function add(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|integer|exists:products,id',
            'type'       => 'required|in:add,remove',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user_id = auth()->id();

        $wishlist = Wishlist::where('user_id', $user_id)
            ->where('product_id', $request->product_id)
            ->first();

        if ($request->type === 'add') {

            if ($wishlist) {
                return response()->json([
                    'status'  => true,
                    'message' => 'Product already in wishlist',
                ]);
            }

            Wishlist::create([
                'user_id'    => $user_id,
                'product_id' => $request->product_id,
            ]);

            return response()->json([
                'status'  => true,
                'message' => 'Product added to wishlist',
            ]);
        }

        if ($request->type === 'remove') {

            if (!$wishlist) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Product not found in wishlist',
                ]);
            }

            $wishlist->delete();

            return response()->json([
                'status'  => true,
                'message' => 'Product removed from wishlist',
            ]);
        }
    }
}
