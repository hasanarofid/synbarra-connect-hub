<?php

namespace Database\Seeders;

use App\Models\Organization;
use Illuminate\Database\Seeder;

class MarketingWorkspaceSeeder extends Seeder
{
    public function run(): void
    {
        $organization = Organization::firstOrCreate(['slug' => 'synbarra'], ['name' => 'Synbarra Technologies', 'timezone' => 'Asia/Jakarta']);

        $synbarra = $organization->brands()->firstOrCreate(['slug' => 'synbarra-technologies'], [
            'name' => 'Synbarra Technologies',
            'description' => 'Software House & Custom Development. Website, aplikasi custom, otomasi bisnis, dashboard dan digital transformation.',
            'website' => 'https://synbarra.com/',
            'target_audience' => 'UMKM, perusahaan berkembang, corporate, business owner, startup.',
        ]);

        $organization->brands()->firstOrCreate(['slug' => 'invoicerapi'], [
            'name' => 'InvoiceRapi',
            'description' => 'Aplikasi invoice digital dan manajemen piutang.',
            'website' => 'https://invoicerapi.synbarra.com/',
            'target_audience' => 'Wedding organizer, event organizer, kontraktor, digital agency, freelancer, konsultan, vendor jasa, UMKM.',
        ]);

        $synbarra->socialAccounts()->firstOrCreate(['platform' => 'instagram', 'handle' => 'synbarra.tech'], [
            'account_name' => 'Synbarra Technologies', 'profile_url' => 'https://www.instagram.com/synbarra.tech/',
        ]);
    }
}