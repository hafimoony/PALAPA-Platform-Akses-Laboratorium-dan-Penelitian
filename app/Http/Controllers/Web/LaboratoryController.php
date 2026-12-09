<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Laboratory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $likeOp           = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $hasCampusNameCol = Schema::hasColumn('laboratories', 'campus_name');
        $hasAddressCol    = Schema::hasColumn('laboratories', 'address_description');

        $query = Laboratory::with(['equipments', 'campus'])->where('is_active', true);

        // 1. Filter Pencarian Umum
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search, $likeOp, $hasCampusNameCol) {
                $q->where('lab_name', $likeOp, '%' . $search . '%')
                  ->orWhere('faculty', $likeOp, '%' . $search . '%')
                  ->orWhere('category', $likeOp, '%' . $search . '%')
                  ->orWhereHas('campus', function ($c) use ($search, $likeOp) {
                      $c->where('campus_name', $likeOp, '%' . $search . '%')
                        ->orWhere('institution_name', $likeOp, '%' . $search . '%');
                  });

                if ($hasCampusNameCol) {
                    $q->orWhere('campus_name', $likeOp, '%' . $search . '%');
                }
            });
        }

        // 2. Filter Lokasi / Kampus
        if ($request->filled('location')) {
            $location = trim($request->location);
            $query->where(function ($q) use ($location, $likeOp, $hasCampusNameCol, $hasAddressCol) {
                $q->where('lab_name', $likeOp, '%' . $location . '%')
                  ->orWhereHas('campus', function ($c) use ($location, $likeOp) {
                      $c->where('campus_name', $likeOp, '%' . $location . '%')
                        ->orWhere('institution_name', $likeOp, '%' . $location . '%')
                        ->orWhere('address', $likeOp, '%' . $location . '%');
                  });

                if ($hasCampusNameCol) {
                    $q->orWhere('campus_name', $likeOp, '%' . $location . '%');
                }
                if ($hasAddressCol) {
                    $q->orWhere('address_description', $likeOp, '%' . $location . '%');
                }
            });
        }

        // 3. Filter Instrumen / Bidang
        if ($request->filled('equipment')) {
            $equipment = trim($request->equipment);
            $query->where(function ($q) use ($equipment, $likeOp) {
                $q->where('category', $likeOp, '%' . $equipment . '%')
                  ->orWhere('lab_name', $likeOp, '%' . $equipment . '%')
                  ->orWhere('faculty', $likeOp, '%' . $equipment . '%')
                  ->orWhereHas('equipments', function ($eq) use ($equipment, $likeOp) {
                      $eq->where('equipment_name', $likeOp, '%' . $equipment . '%')
                         ->orWhere('brand_model', $likeOp, '%' . $equipment . '%');
                  });
            });
        }

        // 4. Filter Maksimal Tarif
        if ($request->filled('max_price') && is_numeric($request->max_price)) {
            $query->where('base_price_per_session', '<=', (float) $request->max_price);
        }

        // 5. Filter Kategori Riset
        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $likeOp, '%' . trim($request->category) . '%');
        }

        // 6. Filter Tag Cepat
        if ($request->filled('filter')) {
            $filter = trim($request->filter);

            if ($filter === 'Tersedia Hari Ini') {
                $query->whereDoesntHave('bookings', function ($b) {
                    $b->whereDate('reservation_date', today())
                      ->where('session_time', 'Penuh (08:00-17:00)')
                      ->whereIn('status', ['approved', 'paid_confirmed', 'locked_unpaid']);
                });
            } elseif (!in_array($filter, ['Didampingi Teknisi', 'Akreditasi KAN'], true)) {
                $query->where(function ($q) use ($filter, $likeOp) {
                    $q->where('category', $likeOp, '%' . $filter . '%')
                      ->orWhere('lab_name', $likeOp, '%' . $filter . '%')
                      ->orWhereHas('equipments', function ($eq) use ($filter, $likeOp) {
                          $eq->where('equipment_name', $likeOp, '%' . $filter . '%');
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
