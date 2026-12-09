<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Laboratory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class LaboratoryController extends Controller
{
    public function beranda()
    {
        $labs = Laboratory::with('campus')->where('is_active', true)->inRandomOrder()->take(3)->get();
        $mapLabs = Laboratory::with('campus')->where('is_active', true)->get();

        return view('client.beranda', compact('labs', 'mapLabs'));
    }

    public function index(Request $request)
    {
        $hasCampusNameCol = Schema::hasColumn('laboratories', 'campus_name');
        $hasAddressCol    = Schema::hasColumn('laboratories', 'address_description');

        $query = Laboratory::with(['equipments', 'campus'])->where('is_active', true);

        // 1. Filter Pencarian Umum
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search, $hasCampusNameCol) {
                $q->where('lab_name', 'like', '%' . $search . '%')
                  ->orWhere('faculty', 'like', '%' . $search . '%')
                  ->orWhere('category', 'like', '%' . $search . '%')
                  ->orWhereHas('campus', function ($c) use ($search) {
                      $c->where('campus_name', 'like', '%' . $search . '%')
                        ->orWhere('institution_name', 'like', '%' . $search . '%');
                  });

                if ($hasCampusNameCol) {
                    $q->orWhere('campus_name', 'like', '%' . $search . '%');
                }
            });
        }

        // 2. Filter Lokasi / Kampus
        if ($request->filled('location')) {
            $location = $request->location;
            $query->where(function ($q) use ($location, $hasCampusNameCol, $hasAddressCol) {
                $q->where('lab_name', 'like', '%' . $location . '%')
                  ->orWhereHas('campus', function ($c) use ($location) {
                      $c->where('campus_name', 'like', '%' . $location . '%')
                        ->orWhere('institution_name', 'like', '%' . $location . '%')
                        ->orWhere('address', 'like', '%' . $location . '%');
                  });

                if ($hasCampusNameCol) {
                    $q->orWhere('campus_name', 'like', '%' . $location . '%');
                }
                if ($hasAddressCol) {
                    $q->orWhere('address_description', 'like', '%' . $location . '%');
                }
            });
        }

        // 3. Filter Instrumen / Bidang
        if ($request->filled('equipment')) {
            $equipment = $request->equipment;
            $query->where(function ($q) use ($equipment) {
                $q->where('category', 'like', '%' . $equipment . '%')
                  ->orWhere('lab_name', 'like', '%' . $equipment . '%')
                  ->orWhere('faculty', 'like', '%' . $equipment . '%')
                  ->orWhereHas('equipments', function ($eq) use ($equipment) {
                      $eq->where('equipment_name', 'like', '%' . $equipment . '%')
                         ->orWhere('brand_model', 'like', '%' . $equipment . '%');
                  });
            });
        }

        // 4. Filter Maksimal Tarif
        if ($request->filled('max_price') && is_numeric($request->max_price)) {
            $query->where('base_price_per_session', '<=', (float) $request->max_price);
        }

        // 5. Filter Kategori Riset
        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', 'like', '%' . $request->category . '%');
        }

        // 6. Filter Tag Cepat
        if ($request->filled('filter')) {
            $filter = $request->filter;

            if ($filter === 'Tersedia Hari Ini') {
                $query->whereDoesntHave('bookings', function ($b) {
                    $b->whereDate('reservation_date', today())
                      ->where('session_time', 'Penuh (08:00-17:00)')
                      ->whereIn('status', ['approved', 'paid_confirmed', 'locked_unpaid']);
                });
            } elseif (!in_array($filter, ['Didampingi Teknisi', 'Akreditasi KAN'], true)) {
                $query->where(function ($q) use ($filter) {
                    $q->where('category', 'like', '%' . $filter . '%')
                      ->orWhere('lab_name', 'like', '%' . $filter . '%')
                      ->orWhereHas('equipments', function ($eq) use ($filter) {
                          $eq->where('equipment_name', 'like', '%' . $filter . '%');
                      });
                });
            }
        }

        $labs = $query->orderBy('lab_name')->paginate(9)->withQueryString();

        return view('client.labs.index', compact('labs'));
    }

    public function show($id)
    {
        $lab = Laboratory::with(['equipments', 'campus'])->findOrFail($id);

        return view('client.labs.show', compact('lab'));
    }
}
