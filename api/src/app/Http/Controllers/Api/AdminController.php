<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * AdminController exposes endpoints for administrative tasks such as
 * viewing dashboard metrics, managing orders and products, and
 * updating settings.  Access to these endpoints is guarded by the
 * CheckAdminToken middleware and therefore requires a valid bearer
 * token.
 */
class AdminController extends Controller
{
    /**
     * Authenticate an admin using email/password and return the static
     * API token.  This token must match the `ADMIN_API_TOKEN`
     * environment variable and is consumed by the frontend.  In a
     * production deployment you could replace this with a JWT or
     * Laravel Sanctum implementation.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);
        $admin = Admin::where('email', $request->email)->first();
        if (!$admin || !Hash::check($request->password, $admin->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }
        return response()->json(['token' => env('ADMIN_API_TOKEN')]);
    }

    /**
     * Summary dashboard statistics and recent orders.  Returns
     * totals for today and the current week along with the number of
     * products and a handful of the most recent orders.
     */
    public function dashboard()
    {
        $today = now()->startOfDay();
        $weekStart = now()->startOfWeek();
        $totalOrdersToday = Order::whereDate('created_at', $today)->count();
        $totalOrdersWeek = Order::where('created_at', '>=', $weekStart)->count();
        $totalProducts = Product::count();
        $recentOrders = Order::with('items')->orderByDesc('created_at')->take(5)->get();
        return response()->json([
            'total_orders_today' => $totalOrdersToday,
            'total_orders_week' => $totalOrdersWeek,
            'total_products' => $totalProducts,
            'recent_orders' => $recentOrders,
        ]);
    }

    /**
     * Paginated list of orders ordered by creation date.  20 per page.
     */
    public function orders(Request $request)
    {
        $orders = Order::with('items')->orderByDesc('created_at')->paginate(20);
        return response()->json($orders);
    }

    /**
     * Display the specified order with its items.
     */
    public function order($id)
    {
        $order = Order::with('items')->findOrFail($id);
        return response()->json($order);
    }

    /**
     * Update the status of an order.  Accepted statuses are
     * new, confirmed, delivered and cancelled.
     */
    public function updateOrderStatus(Request $request, $id)
    {
        $order = Order::findOrFail($id);
        $status = $request->input('status');
        if (!in_array($status, ['new', 'confirmed', 'delivered', 'cancelled'])) {
            return response()->json(['message' => 'Invalid status'], 422);
        }
        $order->status = $status;
        $order->save();
        return response()->json(['message' => 'Updated']);
    }

    /**
     * Import or update products from a CSV file.  The first row of
     * the CSV is treated as the header and each subsequent row
     * corresponds to a product.  Products are matched by
     * vendor/vendor_sku when present or by full_name otherwise.  After
     * import the products are reindexed in Meilisearch.
     */
    public function importProducts(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file',
        ]);
        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }
        $file = $request->file('file');
        $path = $file->getRealPath();
        $rows = array_map('str_getcsv', file($path));
        if (count($rows) === 0) {
            return response()->json(['message' => 'CSV is empty'], 422);
        }
        $header = array_map('strtolower', array_map(function ($h) {
            return preg_replace('/\s+/', '_', trim($h));
        }, array_shift($rows)));
        $count = 0;
        foreach ($rows as $row) {
            $row = array_pad($row, count($header), null);
            $data = array_combine($header, $row);
            $query = Product::query();
            if (!empty($data['vendor']) && !empty($data['vendor_sku'])) {
                $query->where('vendor', $data['vendor'])
                      ->where('vendor_sku', $data['vendor_sku']);
            } else {
                $query->where('full_name', $data['full_name'] ?? (($data['name'] ?? '') . ' ' . ($data['strength'] ?? '')));
            }
            $product = $query->first();
            if (!$product) {
                $product = new Product();
            }
            $product->fill([
                'vendor' => $data['vendor'] ?? null,
                'vendor_sku' => $data['vendor_sku'] ?? null,
                'name' => $data['name'] ?? ($data['full_name'] ?? ''),
                'strength' => $data['strength'] ?? null,
                'full_name' => $data['full_name'] ?? (($data['name'] ?? '') . ' ' . ($data['strength'] ?? '')),
                'category' => $data['category'] ?? null,
                'sub_category' => $data['sub_category'] ?? null,
                'mrp' => $data['mrp'] ?? null,
                'price' => $data['price'] ?? null,
                'prescription_required' => isset($data['prescription_required']) ? filter_var($data['prescription_required'], FILTER_VALIDATE_BOOLEAN) : false,
                'is_active' => isset($data['is_active']) ? filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) : true,
                'slug' => Str::slug($data['full_name'] ?? ($data['name'] ?? '')),
            ]);
            $product->save();
            $count++;
        }
        // Reindex all products in Meilisearch
        Product::makeAllSearchable();
        return response()->json(['message' => 'Imported', 'count' => $count]);
    }

    /**
     * Toggle the prescription_required flag on a product.
     */
    public function togglePrescription($id)
    {
        $product = Product::findOrFail($id);
        $product->prescription_required = !$product->prescription_required;
        $product->save();
        return response()->json(['message' => 'Toggled', 'prescription_required' => $product->prescription_required]);
    }

    /**
     * Reindex all products.  Useful after bulk updates.
     */
    public function reindex()
    {
        Product::makeAllSearchable();
        return response()->json(['message' => 'Reindexed']);
    }

    /**
     * Retrieve all settings as a key/value map.
     */
    public function settings()
    {
        $settings = Setting::all()->pluck('value', 'key');
        return response()->json($settings);
    }

    /**
     * Persist settings from the request body.  Each key present in
     * the request will be stored or updated.
     */
    public function saveSettings(Request $request)
    {
        $data = $request->all();
        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        return response()->json(['message' => 'Saved']);
    }
}