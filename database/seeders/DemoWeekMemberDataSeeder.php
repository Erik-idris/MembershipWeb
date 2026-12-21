<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoWeekMemberDataSeeder extends Seeder
{
    public function run(): void
    {
        $custId = 29;
        $members = DB::table('cld_member as m')
            ->leftJoin('cld_membertype as mt', 'mt.ID', '=', 'm.MemberTypeID')
            ->where('m.IsDeleted', 0)
            ->where('m.CustID', $custId)
            ->select(['m.Number', 'm.Name', 'm.OutletID', 'm.Points', 'mt.Name as TierName'])
            ->limit(15)
            ->get();

        $outlets = DB::table('cld_outlet')
            ->where('CustID', $custId)
            ->get(['ID', 'Kode', 'Nama'])
            ->keyBy('ID');

        if ($members->isEmpty() || $outlets->isEmpty()) {
            $this->command?->error('Members or outlets not found in database.');
            return;
        }

        $menu = [
            ['no' => 'DTF001', 'name' => 'Xiao Long Bao (6 pcs)',    'price' => 78000,  'grp' => 'Dimsum',   'maj' => 'Food'],
            ['no' => 'DTF002', 'name' => 'Shrimp Fried Rice',        'price' => 115000, 'grp' => 'Rice',     'maj' => 'Food'],
            ['no' => 'DTF003', 'name' => 'Spicy Beef Noodle Soup',   'price' => 128000, 'grp' => 'Noodle',   'maj' => 'Food'],
            ['no' => 'DTF004', 'name' => 'Wonton in Chili Oil',      'price' => 68000,  'grp' => 'Appetizer','maj' => 'Food'],
            ['no' => 'DTF005', 'name' => 'Chicken Chop Fried Rice',  'price' => 108000, 'grp' => 'Rice',     'maj' => 'Food'],
            ['no' => 'DTF006', 'name' => 'Stir-Fried Kailan Garlic', 'price' => 72000,  'grp' => 'Veggie',   'maj' => 'Food'],
            ['no' => 'DTF007', 'name' => 'Iced Oolong Tea',          'price' => 28000,  'grp' => 'Beverage', 'maj' => 'Drink'],
            ['no' => 'DTF008', 'name' => 'Mango Pudding',            'price' => 45000,  'grp' => 'Dessert',  'maj' => 'Food'],
        ];

        $payments = ['QRIS', 'BCA Debit', 'Mandiri Credit', 'Cash', 'OVO'];
        $outletList = $outlets->values();

        $startDate = Carbon::parse('2026-12-14');
        $endDate   = Carbon::parse('2026-12-21');

        $salesCount = 0;
        $detailCount = 0;
        $pointCount = 0;

        for ($day = $startDate->copy(); $day->lte($endDate); $day->addDay()) {
            $trxPerDay = 5;
            for ($i = 1; $i <= $trxPerDay; $i++) {
                $member = $members[($day->day + $i) % $members->count()];
                $outlet = $outlets->get($member->OutletID) ?? $outletList[($day->day + $i) % $outletList->count()];

                $salesNo = sprintf('M%s%03d', $day->format('md'), $i);
                if (DB::table('cld_salesmaster')->where('Number', $salesNo)->where('olId', $outlet->ID)->exists()) {
                    continue;
                }

                $hour = 11 + (($i * 2) % 10);
                $min  = ($day->day * 7 + $i * 11) % 59;
                $transDt = $day->copy()->setTime($hour, $min, 15)->format('Y-m-d H:i:s');
                $busiDt  = $day->format('Y-m-d 00:00:00');

                // Pick 2 or 3 items
                $itemCount = ($i % 2 === 0) ? 3 : 2;
                $subtotal = 0;
                $totalQty = 0;
                $details = [];

                for ($k = 0; $k < $itemCount; $k++) {
                    $mItem = $menu[($day->day + $i + $k) % count($menu)];
                    $qty = ($k === 0 && $i % 3 === 0) ? 2 : 1;
                    $lineSub = $mItem['price'] * $qty;
                    $subtotal += $lineSub;
                    $totalQty += $qty;
                    $details[] = [
                        'smNo'         => $salesNo,
                        'itemno'       => $mItem['no'],
                        'ItemName'     => $mItem['name'],
                        'Qty'          => $qty,
                        'Price'        => $mItem['price'],
                        'Subtotal'     => $lineSub,
                        'Cost'         => round($mItem['price'] * 0.35, 2),
                        'ServeEmployee'=> 'Staff',
                        'Outletid'     => $outlet->ID,
                        'ItemGroup'    => $mItem['grp'],
                        'Komisi'       => 0,
                        'CustID'       => $custId,
                        'flag'         => 1,
                        'SID'          => $k + 1,
                        'MajorGroup'   => $mItem['maj'],
                        'UserID'       => 'POS',
                        'Transdate'    => $transDt,
                        'SlsTypeNm'    => 'Dine In',
                    ];
                }

                $discount = ($i % 4 === 0) ? round($subtotal * 0.10, 0) : 0;
                $afterDisc = $subtotal - $discount;
                $service = round($afterDisc * 0.05, 0);
                $tax = round(($afterDisc + $service) * 0.10, 0);
                $total = $afterDisc + $service + $tax;
                $earnPts = floor($afterDisc / 10000);

                DB::table('cld_salesmaster')->insert([
                    'Number'       => $salesNo,
                    'TransDate'    => $transDt,
                    'BusiDate'     => $busiDt,
                    'Subtotal'     => $subtotal,
                    'Tax'          => $tax,
                    'Service'      => $service,
                    'Total'        => $total,
                    'TotalCost'    => round($subtotal * 0.35, 2),
                    'MemberNo'       => $member->Number,
                    'MemberName'     => $member->Name,
                    'MemberTypeNm'   => $member->TierName ?: 'Silver',
                    'MemberParentNO' => '',
                    'MemberparentNm' => '',
                    'RvcName'        => 'Main',
                    'olNumber'       => $outlet->Kode,
                    'olName'         => $outlet->Nama,
                    'Cover'          => ($i % 3) + 1,
                    'getPoint'       => $earnPts,
                    'UsedSaldo'      => 0,
                    'Discount'       => $discount,
                    'olId'           => $outlet->ID,
                    'CustID'         => $custId,
                    'flag'           => 1,
                    'VoidRmk'        => '',
                    'VoidAth'        => '',
                    'PayNm'        => $payments[($day->day + $i) % count($payments)],
                    'SlsTypeNm'    => 'Dine In',
                    'ppn'          => $tax,
                    'pb1'          => $tax,
                    'DiscNm'         => $discount > 0 ? 'PROMO10' : '',
                    'TotalItem'    => $totalQty,
                ]);
                $salesCount++;

                DB::table('cld_salesdetail')->insert($details);
                $detailCount += count($details);

                $beforePts = (float) DB::table('cld_member')->where('Number', $member->Number)->value('Points');
                DB::table('cld_memberpoint')->insert([
                    'memberNo'       => $member->Number,
                    'SalesNo'        => $salesNo,
                    'TransDate'      => $transDt,
                    'Busidate'       => $busiDt,
                    'Total'          => $total,
                    'PointGet'       => $earnPts,
                    'PointBefore'    => $beforePts,
                    'OlNumber'       => $outlet->Kode,
                    'OlName'         => $outlet->Nama,
                    'CustID'         => $custId,
                    'flag'           => 1,
                    'Type'           => 1,
                    'Usr'            => 'POS',
                    'Notes'          => "EARN SALES {$salesNo}",
                    'TrxType'        => 'EARN',
                    'RuleID'         => 7,
                    'RuleDetail'     => "R7:{$earnPts}",
                    'BasePoint'      => $earnPts,
                    'Multiplier'     => 1,
                    'RemainingPoint' => $earnPts,
                    'ExpiryDate'     => $day->copy()->addYear()->format('Y-m-d H:i:s'),
                ]);
                $pointCount++;

                $newPts = $beforePts + $earnPts;

                // Add occasional reward redeem (flag=4), bonus (flag=5), or manual edit (flag=0, Type=2)
                if ($i === 3 && $newPts >= 20) {
                    $redeemPts = -10;
                    DB::table('cld_memberpoint')->insert([
                        'memberNo'    => $member->Number,
                        'SalesNo'     => 'R' . $day->format('md') . sprintf('%03d', $i),
                        'TransDate'   => $transDt,
                        'Busidate'    => $busiDt,
                        'Total'       => 0,
                        'PointGet'    => $redeemPts,
                        'PointBefore' => $newPts,
                        'OlNumber'    => $outlet->Kode,
                        'OlName'      => $outlet->Nama,
                        'CustID'      => $custId,
                        'flag'        => 4,
                        'Type'        => 2,
                        'Usr'         => 'POS',
                        'Notes'       => 'REDEEM REWARD VOUCHER',
                        'TrxType'     => 'REDEEM',
                    ]);
                    $newPts += $redeemPts;
                    $pointCount++;
                } elseif ($i === 5) {
                    $bonusPts = 15;
                    DB::table('cld_memberpoint')->insert([
                        'memberNo'    => $member->Number,
                        'SalesNo'     => 'B' . $day->format('md') . sprintf('%03d', $i),
                        'TransDate'   => $transDt,
                        'Busidate'    => $busiDt,
                        'Total'       => 0,
                        'PointGet'    => $bonusPts,
                        'PointBefore' => $newPts,
                        'OlNumber'    => $outlet->Kode,
                        'OlName'      => $outlet->Nama,
                        'CustID'      => $custId,
                        'flag'        => 5,
                        'Type'        => 1,
                        'Usr'         => 'admin',
                        'Notes'       => 'WEEKLY BONUS POINT',
                        'TrxType'     => 'BONUS',
                    ]);
                    $newPts += $bonusPts;
                    $pointCount++;
                } elseif ($i === 2 && $day->isSameDay($endDate)) {
                    $adjPts = 5;
                    DB::table('cld_memberpoint')->insert([
                        'memberNo'    => $member->Number,
                        'SalesNo'     => 'A' . $day->format('md') . sprintf('%03d', $i),
                        'TransDate'   => $transDt,
                        'Busidate'    => $busiDt,
                        'Total'       => 0,
                        'PointGet'    => $adjPts,
                        'PointBefore' => $newPts,
                        'OlNumber'    => $outlet->Kode,
                        'OlName'      => $outlet->Nama,
                        'CustID'      => $custId,
                        'flag'        => 0,
                        'Type'        => 2,
                        'Usr'         => 'admin',
                        'Notes'       => 'MANUAL POINT ADJUSTMENT',
                        'TrxType'     => 'ADJUST',
                    ]);
                    $newPts += $adjPts;
                    $pointCount++;
                }

                DB::table('cld_member')->where('Number', $member->Number)->update(['Points' => $newPts]);
            }
        }

        $this->command?->info("Generated {$salesCount} salesmaster, {$detailCount} salesdetail, and {$pointCount} memberpoint rows for 2026-12-14 to 2026-12-21.");
    }
}
