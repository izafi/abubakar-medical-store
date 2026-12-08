<?php

namespace App\Http\Controllers\Web;

use App\Constants\PharmacyConstants;
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Employee;
use App\Models\Medicine;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PosWebController extends Controller
{
    /**
     * GET /pos
     * Render Point of Sale & Billing Blade page with active medicines and sellable FEFO batches.
     */
    public function index(Request $request): View
    {
        /** @var Employee $actor */
        $actor = Auth::user();
        $actor->loadMissing('permissions');

        $medicines = Medicine::query()
            ->where('is_active', true)
            ->with(['batches' => fn ($q) => $q->sellable()])
            ->orderBy('name', 'asc')
            ->get();

        $catalog = $medicines->map(function (Medicine $med): array {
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
                    'expiryDate' => $b->expiry_date?->toDateString(),
                    'daysUntilExpiry' => Batch::daysUntilExpiry($b->expiry_date),
                    'sellingPrice' => round((float) $b->selling_price, 2),
                    'purchasePrice' => round((float) $b->purchase_price, 2),
                    'availableQuantity' => $qty,
                    'quantity' => $qty,
                    'rack' => $rack,
                    'shelf' => $shelf,
                    'location' => "{$rack}, {$shelf}",
                ];
            })->values()->all();

            return [
                'id' => $med->id,
                'medicineId' => $med->medicine_id,
                'name' => $med->name,
                'genericName' => $med->generic_name,
                'brand' => $med->brand ?? '',
                'formula' => $med->formula ?? '',
                'strength' => $med->strength,
                'type' => $med->type,
                'category' => $med->category,
                'rack' => $defaultBatch?->rack ?: ($med->rack ?: 'Rack A-1'),
                'shelf' => $defaultBatch?->shelf ?: ($med->shelf ?: 'Shelf 1'),
                'sellingPrice' => round((float) ($defaultBatch ? $defaultBatch->selling_price : $med->selling_price), 2),
                'availableQuantity' => $availableQuantity,
                'minStockAlert' => $lowStockThreshold,
                'hasAvailableStock' => $availableQuantity > 0,
                'availableBatches' => $formattedBatches,
            ];
        })->values()->all();

        $dbCategories = $medicines
            ->pluck('category')
            ->map(fn ($c) => trim((string) $c))
            ->filter(fn ($c) => $c !== '')
            ->unique()
            ->values()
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

        return view('pos.index', [
            'medicines' => $catalog,
            'categories' => $categories,
            'currentUserProfile' => $actor->toProfileArray(),
        ]);
    }
}
