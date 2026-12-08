<?php

namespace App\Http\Controllers\Web;

use App\Constants\PharmacyConstants;
use App\Http\Controllers\Controller;
use App\Http\Resources\MedicineResource;
use App\Models\Employee;
use App\Models\Medicine;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MedicineWebController extends Controller
{
    /**
     * GET /medicines
     * Render Medicines Management Blade page with initial catalog, categories, and dosage types.
     */
    public function index(Request $request): View
    {
        /** @var Employee $actor */
        $actor = Auth::user();
        $actor->load('permissions');

        $medicines = Medicine::query()
            ->where('is_active', true)
            ->orderBy('name', 'asc')
            ->get();

        Medicine::attachDynamicBatchData($medicines);

        $medicinesPayload = MedicineResource::collection($medicines)->resolve($request);

        $dbCategories = Medicine::query()
            ->where('is_active', true)
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->map(fn ($c) => trim((string) $c))
            ->filter(fn ($c) => $c !== '')
            ->all();

        $categories = array_values(array_unique(array_merge(
            $dbCategories,
            PharmacyConstants::DEFAULT_THERAPEUTIC_CATEGORIES
        )));

        usort($categories, function (string $a, string $b): int {
            if ($a === 'Other') {
                return 1;
            }
            if ($b === 'Other') {
                return -1;
            }

            return strcasecmp($a, $b);
        });

        return view('medicines.index', [
            'medicines' => $medicinesPayload,
            'categories' => $categories,
            'medicineTypes' => PharmacyConstants::MEDICINE_TYPES,
            'currentUserProfile' => $actor->toProfileArray(),
        ]);
    }
}
