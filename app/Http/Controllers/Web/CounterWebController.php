<?php

namespace App\Http\Controllers\Web;

use App\Constants\PharmacyConstants;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Employee;
use App\Models\Medicine;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CounterWebController extends Controller
{
    /**
     * GET /
     * Role-based root landing rule:
     * - Non-Admin Employees redirect directly to Billing & POS (/pos)
     * - Administrators (and initial setup/login screen) land on Medicine Counter
     */
    public function home(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if ($user && ($user->role ?? PharmacyConstants::USER_ROLES['ADMIN']) !== PharmacyConstants::USER_ROLES['ADMIN']) {
            return redirect()->route('pos.index');
        }

        return $this->index($request);
    }

    /**
     * GET /counter
     * Render Medicine Counter Blade view with initial FEFO catalog, categories, and dosage types.
     */
    public function index(Request $request): View
    {
        /** @var Employee|null $actor */
        $actor = Auth::user();
        if ($actor instanceof Employee) {
            $actor->loadMissing('permissions');
        }

        $perPage = 30;
        $paginator = Medicine::query()
            ->where('is_active', true)
            ->with(['batches' => fn ($q) => $q->sellable()])
            ->orderBy('name', 'asc')
            ->paginate($perPage);

        $initialMedicines = collect($paginator->items())->map(function (Medicine $med): array {
            $sellableBatches = $med->batches;
            $availableQuantity = (int) $sellableBatches->sum(fn (Batch $b) => max(0, (int) $b->quantity));
            $lowStockThreshold = (int) ($med->min_stock_alert ?: 15);
            /** @var Batch|null $defaultBatch */
            $defaultBatch = $sellableBatches->first();

            $formattedBatches = $sellableBatches->map(function (Batch $b) use ($med): array {
                $rack = $b->rack ?: ($med->rack ?: 'Rack A-1');
                $shelf = $b->shelf ?: ($med->shelf ?: 'Shelf 1');
                $qty = max(0, (int) $b->quantity);

                return [
                    'batchId' => $b->batch_id,
                    'id' => $b->id,
                    'batchNumber' => $b->batch_number,
                    'manufacturingDate' => $b->manufacturing_date?->toDateString(),
                    'expiryDate' => $b->expiry_date?->toDateString(),
                    'daysUntilExpiry' => Batch::daysUntilExpiry($b->expiry_date),
                    'sellingPrice' => round((float) $b->selling_price, 2),
                    'purchasePrice' => round((float) $b->purchase_price, 2),
                    'availableQuantity' => $qty,
                    'quantity' => $qty,
                    'supplier' => $b->supplier ?: 'Direct Supplier',
                    'rack' => $rack,
                    'shelf' => $shelf,
                    'location' => "{$rack}, {$shelf}",
                ];
            })->values()->all();

            $sellingPrice = $defaultBatch
                ? (float) $defaultBatch->selling_price
                : (float) $med->selling_price;

            return [
                '_id' => $med->id,
                'id' => $med->id,
                'medicineId' => $med->medicine_id,
                'name' => $med->name,
                'genericName' => $med->generic_name,
                'brand' => $med->brand ?? '',
                'formula' => $med->formula ?? '',
                'strength' => $med->strength,
                'type' => $med->type,
                'category' => $med->category,
                'usage' => $med->usage ?? '',
                'manufacturer' => $med->manufacturer ?? '',
                'rack' => $defaultBatch?->rack ?: ($med->rack ?: 'Rack A-1'),
                'shelf' => $defaultBatch?->shelf ?: ($med->shelf ?: 'Shelf 1'),
                'sellingPrice' => round($sellingPrice, 2),
                'availableQuantity' => $availableQuantity,
                'availableStock' => $availableQuantity,
                'minStockAlert' => $lowStockThreshold,
                'lowStockWarning' => $availableQuantity <= $lowStockThreshold,
                'hasAvailableStock' => $availableQuantity > 0,
                'batchesCount' => count($formattedBatches),
                'defaultBatch' => $formattedBatches[0] ?? null,
                'availableBatches' => $formattedBatches,
            ];
        })->values()->all();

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

        $recentSales = DashboardController::buildRecentSalesData(6);

        return view('counter.index', [
            'initialMedicines' => $initialMedicines,
            'initialPagination' => [
                'total' => $paginator->total(),
                'page' => $paginator->currentPage(),
                'limit' => $perPage,
                'pages' => max(1, $paginator->lastPage()),
                'hasNextPage' => $paginator->hasMorePages(),
                'hasPrevPage' => $paginator->currentPage() > 1,
            ],
            'categories' => $categories,
            'medicineTypes' => PharmacyConstants::MEDICINE_TYPES,
            'recentSales' => $recentSales,
            'currentUserProfile' => $actor instanceof Employee ? $actor->toProfileArray() : null,
        ]);
    }
}
