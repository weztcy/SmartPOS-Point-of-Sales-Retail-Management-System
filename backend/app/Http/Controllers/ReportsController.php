<?php

namespace App\Http\Controllers;

use App\Services\ReportingService;
use App\Support\Access;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportsController extends Controller
{
    public function cashiers(Request $r)
    {
        Access::need($r, 'reports.read');

        return ['data' => DB::table('users')->whereIn('id', DB::table('user_branches')->whereIn('branch_id', Access::filterIds($r))->select('user_id'))->whereIn('role', ['owner', 'admin', 'manager', 'cashier'])->select('id', 'name')->orderBy('name')->get()];
    }

    public function report(Request $r, ReportingService $reports)
    {
        Access::need($r, 'reports.read');

        return $reports->generate($r);
    }

    public function export(Request $r, ReportingService $reports)
    {
        Access::need($r, 'reports.read');
        $data = $reports->generate($r);

        return response()->streamDownload(function () use ($data) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, ['Tanggal', 'Penjualan neto IDR', 'Pajak IDR', 'HPP IDR', 'Laba kotor IDR', 'Transaksi'], ';', '"', '');
            foreach ($data['daily'] as $row) {
                fputcsv($f, [$row['id'], $row['net'], $row['tax'], $row['cost'], $row['profit'], $row['transactions']], ';', '"', '');
            }fclose($f);
        }, 'smartpos-sales-'.$data['period']['from'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function audit(Request $r)
    {
        Access::need($r, 'audit.read');
        $ids = Access::filterIds($r);
        $q = DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', '=', 'a.user_id')->leftJoin('branches as b', 'b.id', '=', 'a.branch_id')->where(function ($q) use ($r, $ids) {
            $q->whereIn('a.branch_id', $ids);
            if (in_array($r->attributes->get('actor')->role, ['owner', 'admin'])) {
                $q->orWhereNull('a.branch_id');
            }
        })->select('a.*', 'u.name as actor', 'b.name as branch');
        foreach (['user_id', 'action', 'entity'] as $k) {
            if ($r->filled($k)) {
                $q->where('a.'.$k, $r->input($k));
            }
        }foreach (['from', 'to'] as $k) {
            if ($r->filled($k)) {
                $r->validate([$k => 'date_format:Y-m-d']);
                $date = Carbon::parse($r->input($k), 'Asia/Jakarta');
                $q->where('a.created_at', $k === 'from' ? '>=' : '<=', ($k === 'from' ? $date->startOfDay() : $date->endOfDay())->utc());
            }
        }

        return $q->orderByDesc('a.id')->paginate(50);
    }
}
