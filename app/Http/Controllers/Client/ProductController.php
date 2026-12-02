<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    /**
     * Trang danh sách sản phẩm (theo danh mục)
     */
    public function index(Request $request)
    {
        $keyword = trim($request->get('keyword', ''));
        $categoryId = $request->get('category_id');

        $categoriesQuery = ProductCategory::where('is_active', true)->orderBy('name');
        if ($categoryId)
            $categoriesQuery->where('id', $categoryId);

        $categories = $categoriesQuery
            ->with([
                'products' => function ($q) use ($keyword) {
                    $q->where('is_active', true)
                        ->orderBy('is_featured', 'desc')
                        ->orderBy('created_at', 'desc');
                    if ($keyword)
                        $q->where('name', 'like', "%{$keyword}%");
                }
            ])
            ->get()
            ->filter(fn($category) => $category->products->count() > 0);

        $allCategoriesRaw = ProductCategory::where('is_active', true)->orderBy('name')->get();
        $allCategories = $allCategoriesRaw->map(function ($cat) use ($categoryId) {
            $iconUrl = $cat->icon ? asset($cat->icon) : '';
            return [
                'id' => $cat->id,
                'name' => $cat->name,
                'icon' => $iconUrl,
                'is_selected' => (string) $cat->id === (string) $categoryId,
            ];
        });

        $selectedCategoryName = null;
        if ($categoryId) {
            $selectedCategory = $allCategoriesRaw->firstWhere('id', $categoryId);
            $selectedCategoryName = $selectedCategory?->name;
        }

        // Tiền tệ đang chọn
        $selectedCurrencyId = session('selected_currency_id');
        $selectedCurrency = null;
        if ($selectedCurrencyId) {
            $selectedCurrency = Currency::find($selectedCurrencyId);
        }
        if (!$selectedCurrency || !$selectedCurrency->is_active) {
            $selectedCurrency = Currency::getDefault();
        }

        $categoriesTransformed = $categories->map(function ($category) use ($selectedCurrency) {
            $products = $category->products->map(function ($product) use ($selectedCurrency) {
                $deliveryType = $product->delivery_type ?? 'manual';
                $availableStock = $product->available_stock ?? 0;

                $price = $product->price ?? 0;
                $salePrice = $product->sale_price ?? null;
                $priceDisplay = $price;
                $salePriceDisplay = $salePrice;

                if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
                    $priceDisplay = $selectedCurrency->convertFromVnd($price);
                    $salePriceDisplay = $salePrice ? $selectedCurrency->convertFromVnd($salePrice) : null;
                }

                $attrs = $product->attributes ?? [];

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'description' => $product->description ?? '',
                    'duration_label' => $attrs['duration_label'] ?? '',
                    'short_description' => $attrs['short_description'] ?? '',
                    'input_prompt' => $attrs['input_prompt'] ?? '',
                    'image' => $product->image ? asset($product->image) : null,
                    'is_featured' => (bool) $product->is_featured,
                    'delivery_type' => $deliveryType,
                    'available_stock' => $availableStock,
                    'price' => $price,
                    'sale_price' => $salePrice,
                    'price_display' => $priceDisplay,
                    'sale_price_display' => $salePriceDisplay,
                ];
            });

            return [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'icon' => $category->icon ? asset($category->icon) : null,
                'products' => $products,
            ];
        });

        return view('client.products.index', [
            'categories' => $categoriesTransformed,
            'allCategories' => $allCategories,
            'selectedCategoryId' => $categoryId,
            'selectedCategoryName' => $selectedCategoryName,
            'keyword' => $keyword,
            'selectedCurrency' => $selectedCurrency,
        ]);
    }

    /**
     * Hiển thị trang chi tiết category với danh sách sản phẩm
     */
    public function showCategory($slug)
    {
        $category = ProductCategory::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        // Lấy danh sách sản phẩm đang hoạt động trong category
        $products = $category->activeProducts()->get();

        // Lấy sản phẩm mặc định theo param product_id, nếu không có thì lấy sản phẩm đầu tiên
        $productId = request()->get('product_id');
        $defaultProduct = $productId
            ? $products->firstWhere('id', $productId)
            : null;
        if (!$defaultProduct) {
            $defaultProduct = $products->first();
        }

        $selectedCurrencyId = session('selected_currency_id');
        $selectedCurrency = null;
        if ($selectedCurrencyId) {
            $selectedCurrency = Currency::find($selectedCurrencyId);
        }
        if (!$selectedCurrency || !$selectedCurrency->is_active) {
            $selectedCurrency = Currency::getDefault();
        }

        $products->each(function (Product $product) use ($selectedCurrency) {
            $deliveryType = $product->delivery_type ?? 'auto';
            $availableStock = $product->available_stock ?? 0;
            $product->display_stock_text = $deliveryType === 'manual' ? 'Cần liên hệ' : $availableStock;

            $attrs = $product->attributes ?? [];
            $productType = $attrs['product_type'] ?? 'normal';
            $product->product_type = $productType;
            $product->product_type_label = $productType === 'tut' ? 'TUT / hướng dẫn' : 'Sản phẩm';

            $basePrice = $product->sale_price ?? $product->price ?? 0;
            $displayPrice = $basePrice;
            if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
                $displayPrice = $selectedCurrency->convertFromVnd($basePrice);
            }
            $product->display_price_number = $displayPrice;

            if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
                $decimals = $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places;
                $separator = $selectedCurrency->thousand_separator === ',' ? ',' : '.';
                $decimalPoint = $selectedCurrency->thousand_separator === ',' ? '.' : ',';
                $product->display_price_formatted = number_format($displayPrice, $decimals, $decimalPoint, $separator);
            } else {
                $product->display_price_formatted = number_format($displayPrice, 0, ',', '.');
            }
        });

        if ($defaultProduct) {
            $defaultProduct = $products->firstWhere('id', $defaultProduct->id) ?? $defaultProduct;
        }

        // Lấy các sản phẩm khác (không thuộc category này, giới hạn 5)
        $otherProducts = Product::where('is_active', true)
            ->where('product_category_id', '!=', $category->id)
            ->orderBy('is_featured', 'desc')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Lấy thông tin user
        $user = Auth::user();



        // cấu hình khác
        $site = Site::getCurrentSite();
        $paymentPinRequired = $site ? ($site->payment_pin_required ?? true) : true;

        return view('client.products.view', compact('category', 'products', 'defaultProduct', 'otherProducts', 'user', 'selectedCurrency', 'paymentPinRequired'));
    }
}

