<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Menu;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InventoryController extends Controller
{
    public function index()
    {
        $activePage = 'inventory';
        $menus = Menu::orderBy('name')->get()
            ->unique(fn ($menu) => strtolower($menu->name))
            ->values();
        return view('inventory', compact('activePage', 'menus'));
    }

    public function update(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'price' => ['required', 'numeric', 'min:0'],
            'image_path' => ['nullable', 'string', 'max:255'],
        ]);

        $menu->stock = $validated['stock'];
        $menu->price = $validated['price'];

        if (array_key_exists('image_path', $validated)) {
            $path = trim($validated['image_path']);
            $menu->image_path = $path !== '' ? $path : null;
        }

        $menu->save();

        return response()->json([
            'success' => true,
            'menu' => [
                'id' => $menu->id,
                'name' => $menu->name,
                'price' => $menu->price,
                'stock' => $menu->stock,
                'image_path' => $menu->image_path,
                'image_url' => $this->resolveImageUrl($menu->image_path),
            ],
        ]);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'inventory_csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $path = $request->file('inventory_csv')->getRealPath();
        $handle = fopen($path, 'r');

        if (!$handle) {
            return redirect()->route('inventory')
                ->with('inventory_upload_status', [
                    'success' => 0,
                    'failed' => [['row' => null, 'reason' => 'Unable to read uploaded file.']],
                ]);
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return redirect()->route('inventory')
                ->with('inventory_upload_status', [
                    'success' => 0,
                    'failed' => [['row' => null, 'reason' => 'Empty CSV file.']],
                ]);
        }

        $header = array_map(fn ($value) => strtolower(trim($value)), $header);

        $rowNumber = 1;
        $success = 0;
        $failed = [];

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;
            if (count(array_filter($row, fn ($cell) => trim($cell) !== '')) === 0) {
                continue;
            }

            $data = [];
            foreach ($header as $index => $column) {
                $data[$column] = $row[$index] ?? null;
            }

            $stock = isset($data['stock']) ? filter_var($data['stock'], FILTER_VALIDATE_INT) : null;

            if ($stock === null || $stock < 0) {
                $failed[] = ['row' => $rowNumber, 'reason' => 'Invalid or missing stock value'];
                continue;
            }

            $menu = null;
            if (!empty($data['id'])) {
                $menu = Menu::find($data['id']);
            }

            if (!$menu && !empty($data['name'])) {
                $name = trim($data['name']);
                $menu = Menu::whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
                if (!$menu) {
                    $menu = Menu::where('name', $name)->first();
                }
            }

            if (!$menu) {
                $failed[] = ['row' => $rowNumber, 'reason' => 'Menu not found'];
                continue;
            }

            $menu->stock = $stock;
            if (isset($data['price']) && is_numeric($data['price'])) {
                $menu->price = (float) $data['price'];
            }
            $menu->save();
            $success++;
        }

        fclose($handle);

        return redirect()->route('inventory')
            ->with('inventory_upload_status', [
                'success' => $success,
                'failed' => $failed,
            ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:menus,name'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'image_path' => ['nullable', 'string', 'max:255'],
        ]);

        $menu = Menu::create([
            'name' => $validated['name'],
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'image_path' => trim($validated['image_path'] ?? '') ?: null,
        ]);

        return redirect()->route('inventory')
            ->with('inventory_create_status', [
                'success' => true,
                'menu' => $menu->only(['id','name'])
            ]);
    }

    public function destroy(Menu $menu)
    {
        $menu->delete();

        return response()->json([
            'success' => true,
        ]);
    }

    protected function resolveImageUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '//'])) {
            return $path;
        }

        if (file_exists(public_path($path))) {
            return asset($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->url($path);
        }

        return null;
    }
}
