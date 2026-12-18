<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class BranchBranding
{
    public static function configPath(): string
    {
        return storage_path('app/branch-branding.json');
    }

    public static function get(?object $branchInfo = null): array
    {
        if (!$branchInfo) {
            try {
                $branchInfo = DB::table('cld_cust')->first();
            } catch (\Throwable) {
                $branchInfo = null;
            }
        }

        $defaultTitle = trim(($branchInfo->Nama ?? 'Din Taifung') . ' Membership');
        $data = [];
        $path = self::configPath();
        if (is_file($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        $logoUrl = null;
        if (!empty($data['logo_file']) && is_file(public_path('uploads/' . $data['logo_file']))) {
            $v = $data['updated_at'] ?? time();
            $logoUrl = asset('uploads/' . $data['logo_file']) . '?v=' . $v;
        } else {
            foreach (['png', 'jpg', 'jpeg', 'svg', 'webp'] as $ext) {
                if (is_file(public_path('uploads/branch-logo.' . $ext))) {
                    $logoUrl = asset('uploads/branch-logo.' . $ext) . '?v=' . filemtime(public_path('uploads/branch-logo.' . $ext));
                    break;
                }
            }
        }

        return [
            'brand_title' => !empty($data['brand_title']) ? (string) $data['brand_title'] : $defaultTitle,
            'logo_url'    => $logoUrl,
        ];
    }
}
