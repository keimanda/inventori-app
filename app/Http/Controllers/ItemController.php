<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Category;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    public function index()
    {
        $items = Item::with('category')->latest()->get();

        return view('items.index', compact('items'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('items.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'item_code' => 'required|string|max:50|unique:items,item_code',
            'barcode' => 'nullable|string|max:64|unique:items,barcode',
            'name' => 'required|string|max:255',
            'item_type' => 'nullable|string|max:100',
            'category_id' => 'required|exists:categories,id',
            'unit' => 'required|string|max:50',
            'buy_price' => 'required|integer|min:0',
            'sell_price' => 'required|integer|min:0',
            'stock' => 'required|integer|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'image_data' => ['nullable', 'string', 'max:350000', 'regex:/^data:image\/(jpeg|jpg|png|webp);base64,[A-Za-z0-9+\/=]+$/'],
        ]);

        Item::create($validated);

        return redirect()->route('items.index')
            ->with('success', 'Barang berhasil ditambahkan!');
    }

    public function show(Item $item)
    {
        $item->load('category');

        return view('items.show', compact('item'));
    }

    public function edit(Item $item)
    {
        $categories = Category::orderBy('name')->get();

        return view('items.edit', compact('item', 'categories'));
    }

    public function update(Request $request, Item $item)
    {
        $validated = $request->validate([
            'item_code' => 'required|string|max:50|unique:items,item_code,' . $item->id,
            'barcode' => 'nullable|string|max:64|unique:items,barcode,' . $item->id,
            'name' => 'required|string|max:255',
            'item_type' => 'nullable|string|max:100',
            'category_id' => 'required|exists:categories,id',
            'unit' => 'required|string|max:50',
            'buy_price' => 'required|integer|min:0',
            'sell_price' => 'required|integer|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'image_data' => ['nullable', 'string', 'max:350000', 'regex:/^data:image\/(jpeg|jpg|png|webp);base64,[A-Za-z0-9+\/=]+$/'],
        ]);

        $item->update($validated);

        return redirect()->route('items.index')
            ->with('success', 'Barang berhasil diperbarui!');
    }

    public function destroy(Item $item)
    {
        $item->delete();

        return redirect()->route('items.index')
            ->with('success', 'Barang berhasil dihapus!');
    }
}