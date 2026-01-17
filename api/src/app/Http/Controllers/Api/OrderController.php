<?php

namespace App\Http\Controllers\Api;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * OrderController handles creation and retrieval of orders.  The
 * `store` method accepts a multipart request containing customer
 * details, an array of items and an optional prescription file.  It
 * validates the input, ensures prescriptions are provided when
 * required and calculates the total estimated cost.  The `show`
 * method returns an order along with its items.
 */
class OrderController
{
    /**
     * Store a newly created order.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => 'required|string|max:255',
            'address' => 'required|array',
            'address.block' => 'nullable|string',
            'address.road' => 'nullable|string',
            'address.house' => 'nullable|string',
            'address.flat' => 'nullable|string',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|integer|exists:products,id',
            'items.*.medicine_name' => 'required_without:items.*.product_id|string',
            'items.*.strength' => 'nullable|string',
            'items.*.quantity' => 'integer|min:1',
            'prescription' => 'nullable|file|max:10240',
        ]);

        // Determine if a prescription is required for any selected products
        $prescriptionRequired = false;
        foreach ($data['items'] as $item) {
            if (!empty($item['product_id'])) {
                $product = Product::find($item['product_id']);
                if ($product && $product->prescription_required) {
                    $prescriptionRequired = true;
                }
            }
        }

        if ($prescriptionRequired && !$request->hasFile('prescription')) {
            return response()->json(['message' => 'Prescription file required.'], 422);
        }

        // Store the prescription file if provided
        $prescriptionPath = null;
        if ($request->hasFile('prescription')) {
            $file = $request->file('prescription');
            $prescriptionPath = $file->store('prescriptions', 'public');
        }

        // Create the order
        $order = Order::create([
            'customer_name' => $data['customer_name'],
            'phone' => $data['phone'],
            'address_json' => $data['address'],
            'notes' => $data['notes'] ?? null,
            'prescription_file_path' => $prescriptionPath,
            'status' => 'new',
        ]);

        // Create order items and calculate total
        $total = 0.0;
        foreach ($data['items'] as $itemData) {
            $product = null;
            $price = null;
            $mrp = null;
            $presRequired = false;
            if (!empty($itemData['product_id'])) {
                $product = Product::find($itemData['product_id']);
                if ($product) {
                    $price = $product->price;
                    $mrp = $product->mrp;
                    $presRequired = $product->prescription_required;
                }
            }
            $quantity = isset($itemData['quantity']) ? (int) $itemData['quantity'] : 1;
            if ($price) {
                $total += $price * $quantity;
            }
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product?->id,
                'medicine_name' => $product?->name ?? $itemData['medicine_name'],
                'strength' => $product?->strength ?? ($itemData['strength'] ?? null),
                'quantity' => $quantity,
                'unit_price' => $price,
                'mrp' => $mrp,
                'prescription_required' => $presRequired,
            ]);
        }

        $order->total_estimated = $total;
        $order->save();

        return response()->json([
            'id' => $order->id,
            'status' => $order->status,
            'total_estimated' => $total,
        ]);
    }

    /**
     * Display the specified order along with its items.
     */
    public function show($id)
    {
        $order = Order::with('items')->findOrFail($id);
        return response()->json($order);
    }
}