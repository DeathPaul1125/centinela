<?php

namespace App\Http\Controllers;

use App\Models\Activation;
use App\Models\Customer;
use App\Models\License;
use App\Models\LicenseEvent;
use App\Services\LicenseSigner;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(LicenseSigner $signer): Response
    {
        $soon = now()->addDays(30);

        $valid = License::where('status', 'active')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));

        return Inertia::render('Dashboard', [
            'stats' => [
                'customers' => Customer::count(),
                'licenses' => License::count(),
                'active' => (clone $valid)->count(),
                'expiring' => License::where('status', 'active')->whereBetween('expires_at', [now(), $soon])->count(),
                'expired' => License::where('status', 'active')->where('expires_at', '<=', now())->count(),
                'activations' => Activation::whereNull('released_at')->count(),
            ],
            'expiring' => License::with('customer:id,name')
                ->where('status', 'active')
                ->whereBetween('expires_at', [now(), $soon])
                ->orderBy('expires_at')
                ->limit(10)
                ->get(),
            'events' => LicenseEvent::with(['license:id,customer_id,status,expires_at', 'license.customer:id,name'])
                ->latest('created_at')
                ->latest('id')
                ->limit(12)
                ->get(),
            'signer' => [
                'configured' => $signer->configured(),
                'public_key' => $signer->publicKeyHex(),
            ],
            'apiUrl' => rtrim(config('app.url'), '/'),
        ]);
    }
}
