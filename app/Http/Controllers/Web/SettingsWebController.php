<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class SettingsWebController extends Controller
{
    /**
     * GET /settings
     * Render System Settings Blade page (Admin only).
     */
    public function index(): View
    {
        $setting = Setting::current(autoCreate: true);

        /** @var Employee $actor */
        $actor = Auth::user();

        $dbInfo = [
            'driver' => config('database.default', 'mysql'),
            'database' => config('database.connections.mysql.database', 'abubakar_medical_store'),
            'version' => 'MySQL / MariaDB InnoDB',
        ];

        try {
            $ver = DB::connection('mysql')->selectOne('SELECT VERSION() AS version');
            if ($ver && ! empty($ver->version)) {
                $dbInfo['version'] = $ver->version;
            }
        } catch (Throwable) {
            // Keep default label
        }

        return view('settings.index', [
            'settingsData' => $setting->toApiArray(),
            'currentAdmin' => $actor->toProfileArray(),
            'dbInfo' => $dbInfo,
        ]);
    }
}
