<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cashflow;
use App\Models\Product;
use App\Models\ProductOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ProductOrderController extends Controller
{
    /**
     * Danh sách đơn hàng sản phẩm
     */
    public function index(Request $request)
    {
        $status = $request->get('status', '');
        $productId = $request->get('product_id');
        $search = trim((string) $request->get('search', ''));
        $perPage = min(100, max(10, (int) $request->get('per_page', 20)));
        $query = ProductOrder::with(['user', 'product', 'productItem', 'product.category']);
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($productId) {
            $query->where('product_id', $productId);
        }
        if ($search !== '') {
            $query->where(function($q) use ($search) {
                $q->whereHas('user', function($q) use ($search) {
                    $q->where('username', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('name', 'like', "%{$search}%");
                })
                ->orWhereHas('product', function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                })
                ->orWhere('id', 'like', "%{$search}%");
            });
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();
        $products = Product::where('is_active', true)->orderBy('name')->get();

        return Inertia::render('Admin/ProductOrders', [
            'orders' => [
                'data' => $orders->getCollection()->map(fn (ProductOrder $order) => [
                    'id' => $order->id,
                    'username' => $order->user?->username,
                    'email' => $order->user?->email,
                    'product_name' => $order->product?->name,
                    'category_name' => $order->product?->category?->name,
                    'quantity' => (int) $order->quantity,
                    'total_price' => (float) $order->total_price,
                    'status' => $order->status,
                    'delivery_type' => $order->product?->delivery_type,
                    'has_item' => (bool) $order->product_item_id,
                    'contact_info' => $order->contact_info,
                    'delivery_note' => $order->delivery_note,
                    'created_at' => $order->created_at?->format('d/m/Y H:i'),
                ])->values(),
                'total' => $orders->total(), 'from' => $orders->firstItem(),
                'to' => $orders->lastItem(), 'links' => $orders->linkCollection(),
            ],
            'products' => $products->map(fn (Product $product) => ['id' => $product->id, 'name' => $product->name])->values(),
            'filters' => ['search' => $search, 'status' => $status, 'product_id' => $productId ? (string) $productId : '', 'per_page' => (string) $perPage],
            'stats' => [
                'total' => ProductOrder::count(),
                'pending' => ProductOrder::where('status', 'pending')->count(),
                'completed' => ProductOrder::where('status', 'completed')->count(),
                'revenue' => (float) ProductOrder::where('status', 'completed')->sum('total_price'),
            ],
            'config' => [
                'indexUrl' => route('admin.product-orders.index'),
                'showUrl' => route('admin.product-orders.show', ['order' => '__ID__']),
                'updateStatusUrl' => route('admin.product-orders.update-status', ['order' => '__ID__']),
                'deleteUrl' => route('admin.product-orders.destroy', ['order' => '__ID__']),
                'bulkDeleteUrl' => route('admin.product-orders.bulk-delete'),
            ],
        ]);
    }

    /**
     * Chi tiết đơn hàng
     */
    public function show(ProductOrder $order)
    {
        $order->load(['user', 'product', 'productItem', 'product.category']);
        return Inertia::render('Admin/ProductOrderShow', [
            'order' => [
                'id' => $order->id, 'status' => $order->status,
                'quantity' => (int) $order->quantity, 'total_price' => (float) $order->total_price,
                'contact_info' => $order->contact_info,
                'delivery_note' => $order->delivery_note,
                'created_at' => $order->created_at?->format('d/m/Y H:i:s'),
                'product_name' => $order->product?->name, 'category_name' => $order->product?->category?->name,
                'delivery_type' => $order->product?->delivery_type,
                'username' => $order->user?->username, 'email' => $order->user?->email,
                'customer_name' => $order->user?->name,
                'item' => $order->productItem ? [
                    'username' => $order->productItem->username,
                    'password' => $order->productItem->password,
                    'two_factor' => $order->productItem->two_factor,
                ] : null,
            ],
            'config' => [
                'indexUrl' => route('admin.product-orders.index'),
                'updateStatusUrl' => route('admin.product-orders.update-status', $order),
                'deleteUrl' => route('admin.product-orders.destroy', $order),
            ],
        ]);
    }

    /**
     * Cập nhật trạng thái và nội dung giao hàng
     */
    public function updateStatus(Request $request, ProductOrder $order)
    {
        $request->validate([
            'status' => 'nullable|in:pending,completed,cancelled',
            'delivery_note' => 'nullable|string|max:10000',
        ]);

        if ($request->has('delivery_note')) {
            $order->delivery_note = $request->delivery_note;
        }

        $oldStatus = $order->status;
        $statusChanged = false;

        if ($request->filled('status')) {
            if ($order->status === 'cancelled' && $request->status !== 'cancelled') {
                $message = 'Đơn đã hủy và hoàn tiền nên không thể mở lại.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['status' => 'error', 'message' => $message], 422);
                }
                return back()->with('error', $message);
            }

            if ($request->status !== $oldStatus) {
                $order->status = $request->status;
                $statusChanged = true;
            }
        }

        $order->save();

        // Nếu hủy đơn và đã trừ tiền, hoàn tiền lại
        if ($statusChanged && $request->status === 'cancelled' && $oldStatus !== 'cancelled') {
            $user = $order->user;
            $balanceBefore = $user->balance;
            $user->balance += $order->total_price;
            $user->save();

            // Nếu có product item, đánh dấu chưa bán
            if ($order->product_item_id) {
                $item = $order->productItem;
                if ($item) {
                    $item->is_sold = false;
                    $item->sold_to_user_id = null;
                    $item->sold_at = null;
                    $item->save();
                }
            }
            
            // Tạo cashflow cho hoàn tiền sản phẩm
            Cashflow::createRecord(
                $user,
                Cashflow::TYPE_PRODUCT_REFUND,
                (int)$order->total_price, // Số tiền dương vì hoàn tiền
                "Hoàn tiền sản phẩm: {$order->product->name} - Đơn hàng #{$order->id}",
                $order->id,
                ProductOrder::class,
                $balanceBefore
            );
        }

        return back()->with('success', 'Cập nhật trạng thái đơn hàng thành công!');
    }

    /**
     * Xóa đơn hàng
     */
    public function destroy(ProductOrder $order)
    {
        try {
            // Nếu đơn chưa bị hủy, hoàn tiền và đánh dấu product item chưa bán
            if ($order->status !== 'cancelled') {
                $user = $order->user;
                $balanceBefore = $user->balance;
                $user->balance += $order->total_price;
                $user->save();

                // Nếu có product item, đánh dấu chưa bán
                if ($order->product_item_id) {
                    $item = $order->productItem;
                    if ($item) {
                        $item->is_sold = false;
                        $item->sold_to_user_id = null;
                        $item->sold_at = null;
                        $item->save();
                    }
                }
                
                // Tạo cashflow cho hoàn tiền sản phẩm
                Cashflow::createRecord(
                    $user,
                    Cashflow::TYPE_PRODUCT_REFUND,
                    (int)$order->total_price, // Số tiền dương vì hoàn tiền
                    "Hoàn tiền sản phẩm: {$order->product->name} - Đơn hàng #{$order->id} (Xóa đơn)",
                    $order->id,
                    ProductOrder::class,
                    $balanceBefore
                );
            }

            $order->delete();

            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Xóa đơn hàng thành công!'
                ]);
            }

            return back()->with('success', 'Xóa đơn hàng thành công!');
        } catch (\Exception $e) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Có lỗi xảy ra khi xóa đơn hàng!');
        }
    }

    /**
     * Xóa nhiều đơn hàng
     */
    public function bulkDelete(Request $request)
    {
        $request->validate([
            'order_ids' => 'required|array',
            'order_ids.*' => 'exists:product_orders,id',
        ]);

        $orderIds = $request->order_ids;
        $deletedCount = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            foreach ($orderIds as $orderId) {
                $order = ProductOrder::find($orderId);
                if (!$order) {
                    continue;
                }

                // Nếu đơn chưa bị hủy, hoàn tiền và đánh dấu product item chưa bán
                if ($order->status !== 'cancelled') {
                    $user = $order->user;
                    $balanceBefore = $user->balance;
                    $user->balance += $order->total_price;
                    $user->save();

                    // Nếu có product item, đánh dấu chưa bán
                    if ($order->product_item_id) {
                        $item = $order->productItem;
                        if ($item) {
                            $item->is_sold = false;
                            $item->sold_to_user_id = null;
                            $item->sold_at = null;
                            $item->save();
                        }
                    }
                    
                    // Tạo cashflow cho hoàn tiền sản phẩm
                    Cashflow::createRecord(
                        $user,
                        Cashflow::TYPE_PRODUCT_REFUND,
                        (int)$order->total_price, // Số tiền dương vì hoàn tiền
                        "Hoàn tiền sản phẩm: {$order->product->name} - Đơn hàng #{$order->id} ",
                        $order->id,
                        ProductOrder::class,
                        $balanceBefore
                    );
                }

                $order->delete();
                $deletedCount++;
            }

            DB::commit();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'success',
                    'message' => "Đã xóa {$deletedCount} đơn hàng thành công!"
                ]);
            }

            return back()->with('success', "Đã xóa {$deletedCount} đơn hàng thành công!");
        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Có lỗi xảy ra khi xóa đơn hàng!');
        }
    }
}
