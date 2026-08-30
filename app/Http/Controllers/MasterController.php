<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Supplier;
use Illuminate\Http\Request;

class MasterController extends Controller
{
    private function model(string $type)
    {
        return match ($type) {
            'categories' => Category::class,'customers' => Customer::class,'suppliers' => Supplier::class
        };
    }

    public function index(Request $r, string $type)
    {
        $model = $this->model($type);
        $query = $model::where('store_id', $r->user()->store_id)
            ->when($r->q, fn ($q) => $q->where('name', 'like', '%'.$r->q.'%'));

        $query = match ($type) {
            'customers' => $query->withSum('receivables', 'remaining_amount'),
            'suppliers' => $query->withSum('payables', 'remaining_amount'),
            'categories' => $query,
        };

        $rows = $query->latest()->paginate(15);

        return view('master.index', compact('rows', 'type'));
    }

    public function store(Request $r, string $type)
    {
        $rules = ['name' => 'required|max:255', 'phone' => 'nullable|max:50', 'address' => 'nullable', 'notes' => 'nullable'];
        if ($type === 'categories') {
            $rules += ['description' => 'nullable', 'is_active' => 'nullable|boolean'];
        }$data = $r->validate($rules);
        $this->model($type)::create($data + ['store_id' => $r->user()->store_id, 'is_active' => $r->boolean('is_active', true)]);

        return back()->with('success', 'Data berhasil ditambahkan.');
    }

    public function update(Request $r, string $type, int $id)
    {
        $m = $this->model($type)::where('store_id', $r->user()->store_id)->findOrFail($id);
        $m->update($r->validate(['name' => 'required|max:255', 'phone' => 'nullable|max:50', 'address' => 'nullable', 'notes' => 'nullable', 'description' => 'nullable', 'is_active' => 'nullable|boolean']) + ['is_active' => $r->boolean('is_active', true)]);

        return back()->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(Request $r, string $type, int $id)
    {
        $this->model($type)::where('store_id', $r->user()->store_id)->findOrFail($id)->delete();

        return back()->with('success', 'Data dihapus.');
    }
}
