<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\Brand;
use App\Models\Discount;
use App\Models\Product;
use Milon\Barcode\DNS1D;
use App\Models\Gallery;
use App\Models\Summer;
use GuzzleHttp\Handler\Proxy;
use Illuminate\Support\Str;
use App\Models\ProductAplus;
use App\Models\Review;
use Illuminate\Support\Facades\DB;
use App\Models\Varient;
use App\Models\VarientValue;
use App\Models\Combo;
use App\Models\Cart;
use App\Models\Wishlist;
use Illuminate\Support\Collection;
use Tymon\JWTAuth\Exceptions\JWTException;

class ProductController extends Controller
{
    public function products()
    {
        $priceRange = $this->validatedPriceRange();
        try {
            $priceBounds = Product::where('products.status', 'active')
                ->whereIn('products.summer_id', Summer::whereNotNull('position')->where('status', 1)->select('id'))
                ->selectRaw('MIN(CAST(price AS DECIMAL(20, 2))) as min_price, MAX(CAST(price AS DECIMAL(20, 2))) as max_price')
                ->first();
            $applyPriceRange = function ($query) use ($priceRange) {
                $query->when(isset($priceRange['min_price']), fn ($q) => $q->whereRaw('CAST(products.price AS DECIMAL(20, 2)) >= ?', [$priceRange['min_price']]))
                    ->when(isset($priceRange['max_price']), fn ($q) => $q->whereRaw('CAST(products.price AS DECIMAL(20, 2)) <= ?', [$priceRange['max_price']]));
            };
            $data = Summer::whereNotNull('position')
                ->whereHas('products', $applyPriceRange)->with(['products' => function ($query) use ($applyPriceRange) {
                    $applyPriceRange($query);
                    $query
                        ->leftJoin('discounts', 'discounts.id', '=', 'products.discount')
                        ->leftJoin('brands', 'brands.id', '=', 'products.brands')
                        ->select(
                            'products.id as url',
                            'products.id',
                            'products.name',
                            'products.image',
                            'products.price',
                            'products.ac_price',
                            'products.stock',
                            'products.in_stock',
                            'products.short_description',
                            'products.summer_id',
                            'products.slug',
                            'products.type',
                            'products.type_value',
                            'products.category',
                            'products.product_type',
                            'products.brand_name',
                            'discounts.name as discount',
                            'brands.name as brand'
                        );

                    $this->orderByHighestDiscount($query);
                }])
                ->select('id', 'name', 'position', 'image as banner')
                ->whereNotNull('position')
                ->where('status', 1)
                ->orderBy('position', 'Asc')
                ->get();

            $this->attachCartQuantities($data->flatMap(function ($summer) {
                return $summer->products;
            }));

            $data->each(function ($summer) {
                $summer->url = '1' . '-' . Str::slug($summer->name) . '-' . $summer->id;

                $summer->products->each(function ($product) {
                    $product->url = Str::slug($product->name) . '-' . $product->url;
                });
            });

            // $categoryIds = $data->pluck('products')
            //     ->flatten()
            //     ->pluck('category')
            //     ->filter()
            //     ->unique()
            //     ->values();

            // $categories = [];

            // foreach ($categoryIds as $categoryId) {

            //     $cat = $this->categorysubcategory($categoryId);

            //     if ($cat) {
            //         $categories[] = $cat;
            //     }
            // }

            return response()->json([
                'status' => true,
                // 'categories' => $categories,
                'data'   => $data,
                'min_price' => $priceBounds->min_price,
                'max_price' => $priceBounds->max_price
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'data'   => [],
                'error'  => $e->getMessage()
            ], 500);
        }
    }

    public function summerProducts($id)
    {
        $priceRange = $this->validatedPriceRange();
        try {
            $priceBounds = Product::where('summer_id', $id)->selectRaw('MIN(CAST(price AS DECIMAL(20, 2))) as min_price, MAX(CAST(price AS DECIMAL(20, 2))) as max_price')->first();
            $products = Product::leftJoin('discounts', 'discounts.id', '=', 'products.discount')
                ->leftJoin('brands', 'brands.id', '=', 'products.brands')
                ->where('products.summer_id', $id)
                ->when(isset($priceRange['min_price']), fn ($query) => $query->whereRaw('CAST(products.price AS DECIMAL(20, 2)) >= ?', [$priceRange['min_price']]))
                ->when(isset($priceRange['max_price']), fn ($query) => $query->whereRaw('CAST(products.price AS DECIMAL(20, 2)) <= ?', [$priceRange['max_price']]))
                ->select(
                    'products.id',
                    'products.name',
                    'products.image',
                    'products.price',
                    'products.ac_price',
                    'products.stock',
                    'products.in_stock',
                    'products.slug',
                    'products.category',
                    'products.short_description',
                    'discounts.name as discount',
                    'brands.name as brand',
                    'products.product_type',
                    'products.type',
                    'products.type_value',
                    'products.brand_name'
                )
                ->orderByRaw($this->discountOrderSql())
                ->orderBy('products.id', 'desc')
                ->simplePaginate(config('constants.api_product_pagination_limit', 12));

            $pagination = $products;
            $products = $pagination->getCollection();
            $this->attachCartQuantities($products);
            $products->each(function ($product) {
                $product->url = Str::slug($product->name) . '-' . $product->id;
                // unset($product->id);
            });

            if ($products->isEmpty()) {
                return response()->json([
                    'status' => false,
                    'data'   => [],
                    'min_price' => $priceBounds->min_price,
                    'max_price' => $priceBounds->max_price
                ], 404);
            }

            $categoryIds = $products->pluck('category')
                ->filter()
                ->unique()
                ->values();

            $categories = [];

            foreach ($categoryIds as $categoryId) {

                $cat = $this->categorysubcategory($categoryId);

                if ($cat) {
                    $categories[] = $cat;
                }
            }

            return response()->json([
                'status' => true,
                'categories' => $categories,
                'data'   => $products,
                'min_price' => $priceBounds->min_price,
                'max_price' => $priceBounds->max_price,
                'has_more' => $pagination->hasMorePages()
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'data'   => [],
                'error'  => $e->getMessage()
            ], 500);
        }
    }

    public function comboProducts()
    {
        try {

            $combos = Combo::with('product')
                ->select('combo_product_id', 'image', 'price', 'description')
                ->get();

            $data = [];

            foreach ($combos as $combo) {

                $items = Combo::where('combo_product_id', $combo->combo_product_id)
                    ->with('product')
                    ->get();

                $comboName = $items->first()->product->name ?? 'combo';

                $data[] = [
                    'combo_id'   => $combo->combo_product_id,
                    'name'       => $comboName,
                    'url'        => '4' . '-' . Str::slug($comboName) . '-' . $combo->combo_product_id,
                    'image'      => $combo->image,
                    'price'      => $combo->price,
                    'description' => $combo->description,

                    'items' => $items->map(function ($item) {
                        return [
                            'id'    => $item->product->id ?? null,
                            'name'  => $item->product->name ?? '',
                            'image' => $item->product->image ?? '',
                            'price' => $item->product->price ?? 0,
                            'url'   => Str::slug($item->product->name ?? '') . '-' . ($item->product->id ?? 0) // ✅ item url bhi
                        ];
                    })
                ];
            }

            return response()->json([
                'status' => true,
                'data'   => $data
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'error'  => $e->getMessage()
            ]);
        }
    }

    public function allProducts()
    {
        $priceRange = $this->validatedPriceRange();
        try {
            $priceBounds = Product::selectRaw('MIN(CAST(price AS DECIMAL(20, 2))) as min_price, MAX(CAST(price AS DECIMAL(20, 2))) as max_price')->first();
            $products = Product::leftJoin('discounts', 'discounts.id', '=', 'products.discount')
                ->leftJoin('brands', 'brands.id', '=', 'products.brands')
                ->when(isset($priceRange['min_price']), fn ($query) => $query->whereRaw('CAST(products.price AS DECIMAL(20, 2)) >= ?', [$priceRange['min_price']]))
                ->when(isset($priceRange['max_price']), fn ($query) => $query->whereRaw('CAST(products.price AS DECIMAL(20, 2)) <= ?', [$priceRange['max_price']]))
                ->select(
                    'products.id',
                    'products.name',
                    'products.image',
                    'products.price',
                    'products.ac_price',
                    'products.stock',
                    'products.in_stock',
                    'products.slug',
                    'products.category',
                    'products.short_description',
                    'discounts.name as discount',
                    'brands.name as brand',
                    'products.product_type',
                    'products.type',
                    'products.type_value',
                    'products.brand_name'
                )
                ->orderByRaw($this->discountOrderSql())
                ->orderBy('products.id', 'desc')
                ->simplePaginate(config('constants.api_product_pagination_limit', 12));

            $pagination = $products;
            $products = $pagination->getCollection();
            $this->attachCartQuantities($products);
            $products->each(function ($product) {
                $product->url = Str::slug($product->name) . '-' . $product->id;
                // unset($product->id);
            });

            $categoryIds = $products->pluck('category')
                ->filter()
                ->unique()
                ->values();

            $categories = [];

            foreach ($categoryIds as $categoryId) {

                $cat = $this->categorysubcategory($categoryId);

                if ($cat) {
                    $categories[] = $cat;
                }
            }

            if ($products->isEmpty()) {
                return response()->json([
                    'status' => false,
                    'data'   => [],
                    'min_price' => $priceBounds->min_price,
                    'max_price' => $priceBounds->max_price
                ], 404);
            }

            return response()->json([
                'status' => true,
                'categories' => $categories,
                'data'   => $products,
                'min_price' => $priceBounds->min_price,
                'max_price' => $priceBounds->max_price,
                'has_more' => $pagination->hasMorePages()
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'data'   => [],
                'error'  => $e->getMessage()
            ], 500);
        }
    }

    public function categoryProducts($name)
    {
        $priceRange = $this->validatedPriceRange();
        preg_match('/^([123])-/', $name, $typeMatch);
        preg_match('/-(\d+)$/', $name, $idMatch);

        $type = $typeMatch[1] ?? null;
        $id = $idMatch[1] ?? null;
        try {
            $priceColumn = $type == 1 ? 'summer_id' : ($type == 2 ? 'category' : ($type == 3 ? 'sub_category' : 'brands'));
            $priceBounds = Product::where($priceColumn, $id)->selectRaw('MIN(CAST(price AS DECIMAL(20, 2))) as min_price, MAX(CAST(price AS DECIMAL(20, 2))) as max_price')->first();
            $products = Product::leftJoin('discounts', 'discounts.id', '=', 'products.discount')
                ->leftJoin('brands', 'brands.id', '=', 'products.brands')
                ->when(isset($priceRange['min_price']), fn ($query) => $query->whereRaw('CAST(products.price AS DECIMAL(20, 2)) >= ?', [$priceRange['min_price']]))
                ->when(isset($priceRange['max_price']), fn ($query) => $query->whereRaw('CAST(products.price AS DECIMAL(20, 2)) <= ?', [$priceRange['max_price']]));

            if ($type == 1) {
                $products = $products->where('summer_id', $id);
            } else if ($type == 2) {
                $products = $products->where('category', $id);
            } else if ($type == 3) {
                $products = $products->where('sub_category', $id);
            } else {
                $products = $products->where('products.brands', $id);
            }

            $products = $products->select(
                'products.id',
                'products.name',
                'products.image',
                'products.price',
                'products.ac_price',
                'products.stock',
                'products.in_stock',
                'products.slug',
                'products.category',
                'products.short_description',
                'discounts.name as discount',
                'brands.name as brand',
                'products.product_type',
                'products.type',
                'products.type_value',
                'products.brand_name'
            )
                ->orderByRaw($this->discountOrderSql())
                ->orderBy('products.id', 'desc')
                ->simplePaginate(config('constants.api_product_pagination_limit', 12));

            $pagination = $products;
            $products = $pagination->getCollection();
            $this->attachCartQuantities($products);
            $products->each(function ($product) {
                $product->url = Str::slug($product->name) . '-' . $product->id;
                // unset($product->id);
            });

            $categoryIds = $products->pluck('category')
                ->filter()
                ->unique()
                ->values();

            $categories = [];

            foreach ($categoryIds as $categoryId) {

                $cat = $this->categorysubcategory($categoryId);

                if ($cat) {
                    $categories[] = $cat;
                }
            }

            if ($products->isEmpty()) {
                return response()->json([
                    'status' => false,
                    'data'   => [],
                    'min_price' => $priceBounds->min_price,
                    'max_price' => $priceBounds->max_price
                ], 404);
            }

            return response()->json([
                'status' => true,
                'categories' => $categories,
                'data'   => $products,
                'min_price' => $priceBounds->min_price,
                'max_price' => $priceBounds->max_price,
                'has_more' => $pagination->hasMorePages()
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'data'   => [],
                'error'  => $e->getMessage()
            ], 500);
        }
    }

    // Product Details 
    public function productsDetails($name)
    {
        preg_match_all('/\d+/', $name, $matches);

        $id = !empty($matches[0]) ? end($matches[0]) : null;

        $product = Product::leftJoin('brands', 'brands.id', '=', 'products.brands')
            ->where('products.id', $id)
            ->select('products.id', 'products.name', 'brands.name as brand_name', 'products.image', 'products.price', 'products.ac_price', 'products.sku_code as sku', 'products.hsn_code as hsn', 'products.tags', 'products.meta_tag', 'products.category', 'products.sub_category', 'products.stock', 'products.in_stock', 'products.similar', 'products.barcode_base as barcode', 'products.description', 'products.short_description')
            ->first();

        $aplus = $this->aplus($id);
        $variants = $this->variants($id);

        if (!$product) {
            return response()->json([
                'status' => false,
                'data'   => []
            ], 404);
        }

        $similar = $product->similar;

        if (empty($similar) && $similar == null) {
            $similarProducts = $this->categorySubcategoryProducts($product->category, $product->sub_category, $id);
        } else {
            $similarProducts = $this->similarProducts($similar, $id);
        }

        $enrichedProducts = $this->attachCartQuantities(collect([$product])->concat($similarProducts));
        $similarProducts = $enrichedProducts->skip(1)->values();

        $category = Category::find($product->category);
        $product->category = $category ? Str::slug($category->name) : null;
        $product->category_url = $category
            ? '2' . '-' . Str::slug($category->name) . '-' . $category->id
            : null;

        $sub_category = SubCategory::find($product->sub_category);
        $product->sub_category = $sub_category ? Str::slug($sub_category->name) : null;
        $product->sub_category_url = $sub_category
            ? '3' . '-' . Str::slug($sub_category->name) . '-' . $sub_category->id
            : null;

        $gallery = Gallery::where('product_id', $id)->select('image')->get();

        return response()->json([
            'status' => true,
            'message' => 'success',
            'data'   => $product,
            'variants' => $variants,
            'gallery' => $gallery,
            'aplus'   => $aplus,
            'similar_products' => $similarProducts,
        ], 200);
    }

    private function variants($product_id)
    {

        $variants = Varient::where('product_id', $product_id)->get();

        if ($variants->isEmpty()) {
            return [];
        }

        $data = [];

        foreach ($variants as $variant) {

            $values = VarientValue::leftJoin('attribute_values', 'attribute_values.id', '=', 'product_variant_values.attribute_value_id')
                ->leftJoin('attributes', 'attributes.id', '=', 'product_variant_values.attribute_id')
                ->where('product_variant_values.variant_id', $variant->id)
                ->select(
                    'attributes.name as attribute',
                    'attribute_values.value'
                )
                ->get()
                ->toArray();

            $data[] = [
                'variant_id' => $variant->id,
                'sku' => $variant->sku,
                'price' => $variant->price,
                'stock' => $variant->stock,
                'image' => $variant->image,
                'attributes' => $values
            ];
        }

        return $data;
    }

    public function productsReview($id)
    {
        $reviews = Review::leftJoin('users', 'users.id', '=', 'reviews.user_id')
            ->where('reviews.product_id', $id)
            ->select(
                'reviews.id',
                'reviews.rating',
                'reviews.review',
                'reviews.created_at',
                'users.name',
                'users.email'
            )
            ->orderBy('reviews.id', 'desc')
            ->get();

        $reviewCount = $reviews->count();

        $avgRating = $reviewCount > 0
            ? round($reviews->avg('rating'), 1)
            : 0;

        $ratingDistribution = [];

        for ($i = 5; $i >= 1; $i--) {

            $count = $reviews->filter(function ($review) use ($i) {
                return (int)$review->rating === $i;
            })->count();

            $percentage = $reviewCount > 0
                ? round(($count / $reviewCount) * 100)
                : 0;

            $ratingDistribution[] = [
                'stars' => $i,
                'count' => $count,
                'percentage' => $percentage
            ];
        }

        return response()->json([
            'status' => true,
            'message' => 'Product reviews',
            'data' => [
                'rating' => $avgRating,
                'total_reviews' => $reviewCount,
                'rating_distribution' => $ratingDistribution,
                'reviews' => $reviews->map(function ($review) {
                    return [
                        'user_name' => $review->name,
                        'user_email' => $review->email,
                        'rating' => (int)$review->rating,
                        'review' => $review->review,
                        'date' => date('d M Y', strtotime($review->created_at))
                    ];
                })
            ]
        ]);
    }

    private function review($productId)
    {
        $reviews = Review::leftJoin('users', 'users.id', '=', 'reviews.user_id')
            ->where('reviews.product_id', $productId)
            ->select(
                'reviews.id',
                'reviews.rating',
                'reviews.review',
                'reviews.created_at',
                'users.name',
                'users.email'
            )
            ->latest()
            ->get();

        $avgRating = $reviews->avg('rating');
        $reviewCount = $reviews->count();

        return [
            'rating' => round(min($avgRating, 5), 1),
            'total_reviews' => $reviewCount,
            'reviews' => $reviews->map(function ($review) {
                return [
                    'user_name' => $review->name,
                    'user_email' => $review->email,
                    'rating' => min($review->rating, 5),
                    'review' => $review->review,
                    'date' => date('d M Y', strtotime($review->created_at))
                ];
            })
        ];
    }

    private function categorysubcategory($categoryId)
    {
        $category = Category::select('id', 'name', 'image')
            ->where('id', $categoryId)
            ->first();

        if (!$category) {
            return null;
        }

        $subcategories = SubCategory::where(function ($query) use ($category) {
                $query->where('category_id', $category->id)
                    ->orWhereHas('categories', function ($categoryQuery) use ($category) {
                        $categoryQuery->whereIn('category.id', [$category->id]);
                    });
            })
            ->whereHas('products', function ($query) {
                $query->where('status', 'active');
            })
            ->select('id', 'name', 'image')
            ->withCount(['products' => function ($q) {
                $q->where('status', 'active');
            }])
            ->get()
            ->map(function ($sub) {
                return [
                    'url'  => '3-' . Str::slug($sub->name) . '-' . $sub->id,
                    'name' => $sub->name,
                    'image' => $sub->image,
                    'products' => $sub->products_count
                ];
            })
            ->values();

        return [
            'url' => '2-' . Str::slug($category->name) . '-' . $category->id,
            'name' => $category->name,
            'image' => $category->image,
            'subcategories' => $subcategories
        ];
    }

    private function aplus($id)
    {
        $aplus = ProductAplus::with('images')
            ->where('product_id', $id)
            ->orderBy('id', 'asc')
            ->get();

        if ($aplus->isEmpty()) {
            return [];
        }

        $data = $aplus->map(function ($section) {

            $images = $section->images->map(function ($img) {
                return asset('aplus/' . $img->image);
            });

            return [
                'type'   => $section->section_type,
                'images' => $images
            ];
        });

        return $data;
    }

    private function similarProducts($ids, $id)
    {
        $idsArray = json_decode($ids, true);

        if (empty($idsArray) || !is_array($idsArray)) {
            return collect();
        }

        $products = Product::leftJoin('discounts', 'discounts.id', '=', 'products.discount')
            ->leftJoin('brands', 'brands.id', '=', 'products.brands')
            ->whereIn('products.id', $idsArray)
            ->where('products.id', '!=', $id)
            ->select(
                'products.id',
                'products.name',
                'products.sku_code as sku',
                'products.hsn_code as hsn',
                'products.brand_name',
                'products.image',
                'products.price',
                'products.ac_price',
                'products.stock',
                'products.in_stock',
                'products.short_description',
                'products.description',
                'products.summer_id',
                'products.slug',
                'products.type',
                'products.type_value',
                'products.category',
                'products.product_type',
                'discounts.name as discount',
                'brands.name as brand'
            )
            ->orderByRaw($this->discountOrderSql())
            ->orderBy('products.id', 'desc')
            ->get();

        return $products->map(function ($product) {
            $item = $product->toArray();
            $item['id'] = $product->getKey();
            $item['url'] = Str::slug($product->name) . '-' . $product->getKey();

            return $item;
        })->values();
    }

    private function categorySubcategoryProducts($category, $subcategory, $id)
    {
        $products = Product::leftJoin('discounts', 'discounts.id', '=', 'products.discount')
            ->leftJoin('brands', 'brands.id', '=', 'products.brands')
            ->where('products.id', '!=', $id)
            ->where(function ($query) use ($category, $subcategory) {
                $query->where('products.category', $category)
                    ->orWhere('products.sub_category', $subcategory);
            })
            ->select(
                'products.id',
                'products.name',
                'products.sku_code as sku',
                'products.hsn_code as hsn',
                'products.brand_name',
                'products.image',
                'products.price',
                'products.ac_price',
                'products.stock',
                'products.in_stock',
                'products.short_description',
                'products.description',
                'products.summer_id',
                'products.slug',
                'products.type',
                'products.type_value',
                'products.category',
                'products.product_type',
                'discounts.name as discount',
                'brands.name as brand'
            )
            ->orderByRaw($this->discountOrderSql())
            ->orderBy('products.id', 'desc')
            ->get();

        return $products->map(function ($product) {
            $item = $product->toArray();
            $item['id'] = $product->getKey();
            $item['url'] = Str::slug($product->name) . '-' . $product->getKey();

            return $item;
        })->values();
    }

    private function orderByHighestDiscount($query): void
    {
        $query->orderByRaw($this->discountOrderSql())
            ->orderBy('products.id', 'desc');
    }

    /** Add cart, wishlist and review data in batches without changing stock data. */
    private function attachCartQuantities(Collection $products): Collection
    {
        try {
            $userId = auth('api')->id();
        } catch (JWTException $e) {
            $userId = null;
        }

        $productIds = $products->map(function ($product) {
            return data_get($product, 'id');
        })->filter()->unique()->values();

        $quantities = $userId && $productIds->isNotEmpty()
            ? Cart::where('user_id', $userId)
                ->whereNull('order_id')
                ->whereIn('product_id', $productIds)
                ->selectRaw('product_id, SUM(qty) as cart_qty')
                ->groupBy('product_id')
                ->pluck('cart_qty', 'product_id')
            : collect();

        $wishlistIds = $userId && $productIds->isNotEmpty()
            ? Wishlist::where('user_id', $userId)
                ->whereIn('product_id', $productIds)
                ->pluck('product_id')
                ->flip()
            : collect();

        $ratings = $productIds->isNotEmpty()
            ? Review::whereIn('product_id', $productIds)
                ->selectRaw('product_id, AVG(rating) as average_rating, COUNT(*) as review_count, COUNT(DISTINCT user_id) as rating_users_count')
                ->groupBy('product_id')
                ->get()
                ->keyBy('product_id')
            : collect();

        return $products->transform(function ($product) use ($quantities, $wishlistIds, $ratings) {
            $productId = data_get($product, 'id');
            $qty = (int) $quantities->get($productId, 0);
            $rating = $ratings->get($productId);
            $fields = [
                'cart_qty' => $qty,
                'is_in_cart' => $qty > 0,
                'is_in_wishlist' => $wishlistIds->has($productId),
                'rating' => $rating ? round(max(0, min(5, (float) $rating->average_rating)), 1) : 0,
                'review_count' => $rating ? (int) $rating->review_count : 0,
                'rating_users_count' => $rating ? (int) $rating->rating_users_count : 0,
            ];
            if (is_array($product)) {
                $product = array_merge($product, $fields);
            } else {
                foreach ($fields as $key => $value) {
                    $product->{$key} = $value;
                }
            }
            return $product;
        });
    }

    private function validatedPriceRange(): array
    {
        return request()->validate([
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0' . (request()->filled('min_price') ? '|gte:min_price' : ''),
        ]);
    }

    private function discountOrderSql(): string
    {
        return 'CASE WHEN products.ac_price > 0 AND products.ac_price >= products.price THEN ((products.ac_price - products.price) / products.ac_price) ELSE 0 END DESC';
    }

    public function search(Request $request)
    {
        try {
            $keyword = $request->get('q');

            if (!$keyword) {
                return response()->json([
                    'status' => false,
                    'data' => []
                ], 400);
            }

            $products = Product::leftJoin('brands', 'brands.id', '=', 'products.brands')
                ->leftJoin('discounts', 'discounts.id', '=', 'products.discount')
                ->where(function ($query) use ($keyword) {
                    $query->where('products.name', 'LIKE', "%{$keyword}%")
                        ->orWhere('products.tags', 'LIKE', "%{$keyword}%")
                        ->orWhere('brands.name', 'LIKE', "%{$keyword}%");
                })
                ->select(
                    'products.id',
                    'products.name',
                    'products.image',
                    'products.price',
                    'products.ac_price',
                    'products.slug',
                    'brands.name as brand',
                    'discounts.name as discount'
                )
                ->orderByRaw($this->discountOrderSql())
                ->orderBy('products.id', 'desc')
                ->limit(10) // 🔥 important for live search
                ->get();

            $this->attachCartQuantities($products);
            $products->each(function ($product) {
                $product->url = Str::slug($product->name) . '-' . $product->id;
                unset($product->id);
            });

            return response()->json([
                'status' => true,
                'data' => $products
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'data' => [],
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
