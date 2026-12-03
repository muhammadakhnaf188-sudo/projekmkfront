<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MobileConnectionController extends Controller
{
    /** Tes koneksi Laravel -> MySQL passgo. Tidak mengubah data apa pun. */
    public function ping(): JsonResponse
    {
        DB::connection()->getPdo();

        $count = DB::table('passgo_records')->count();

        return response()->json([
            'connected' => true,
            'message' => 'Android/Laravel API berhasil menjangkau MySQL PassGo.',
            'database' => DB::connection()->getDatabaseName(),
            'table' => 'passgo_records',
            'records' => $count,
        ]);
    }

    /** Baca katalog publik yang diperlukan frontoffice. */
    public function records(string $module): JsonResponse
    {
        $allowed = [
            'wisata', 'paket-tiket', 'menu-kuliner', 'oleh-oleh', 'pickup-hub', 'pickup-locker',
        ];

        abort_unless(in_array($module, $allowed, true), 404, 'Modul tidak ditemukan.');

        $rows = DB::table('passgo_records')
            ->where('module', $module)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'data', 'created_at', 'updated_at'])
            ->map(function ($row) {
                $row->data = is_array($row->data)
                    ? $row->data
                    : json_decode((string) $row->data, true);
                return $row;
            })
            ->filter(fn ($row) => !in_array($module, [
                'wisata', 'paket-tiket', 'menu-kuliner', 'oleh-oleh', 'pickup-hub',
            ], true) || (
                is_array($row->data)
                && mb_strtolower(trim((string) ($row->data['status'] ?? ''))) === 'aktif'
            ))
            ->values();

        return response()->json([
            'success' => true,
            'module' => $module,
            'items' => $rows,
        ]);
    }

    /** Catat pesanan publik dengan harga dan stok yang diverifikasi server. */
    public function createOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:120',
            'telepon' => 'required|string|max:30',
            'email' => 'nullable|email|max:120',
            'pickup_hub' => 'nullable|string|max:180',
            'catatan' => 'nullable|string|max:500',
            'items' => 'required|array|min:1|max:20',
            'items.*.type' => 'required|in:paket-tiket,oleh-oleh',
            'items.*.id' => 'required|string|max:100|distinct',
            'items.*.quantity' => 'required|integer|min:1|max:20',
        ]);

        $order = DB::transaction(function () use ($validated) {
            $lines = [];
            $stockUpdates = [];
            $total = 0;

            foreach ($validated['items'] as $item) {
                $record = DB::table('passgo_records')
                    ->where('module', $item['type'])
                    ->where('id', $item['id'])
                    ->lockForUpdate()
                    ->first(['id', 'data']);

                $data = $record
                    ? (is_array($record->data) ? $record->data : json_decode((string) $record->data, true))
                    : null;

                if (!is_array($data) || mb_strtolower(trim((string) ($data['status'] ?? ''))) !== 'aktif') {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu produk atau tiket sudah tidak tersedia.',
                    ]);
                }

                $quantity = (int) $item['quantity'];
                $price = filter_var($data['harga'] ?? null, FILTER_VALIDATE_INT);
                if ($price === false || $price < 0 || $price > 1000000000) {
                    throw ValidationException::withMessages([
                        'items' => 'Harga item tidak valid. Hubungi admin.',
                    ]);
                }

                if ($item['type'] === 'oleh-oleh') {
                    $stock = filter_var($data['stok'] ?? null, FILTER_VALIDATE_INT);
                    if ($stock === false || $stock < $quantity) {
                        throw ValidationException::withMessages([
                            'items' => 'Stok oleh-oleh tidak cukup untuk jumlah yang dipilih.',
                        ]);
                    }
                    $data['stok'] = (string) ($stock - $quantity);
                    $stockUpdates[] = ['id' => (string) $record->id, 'data' => $data];
                }

                $lineTotal = $price * $quantity;
                $total += $lineTotal;
                if ($total > 2000000000) {
                    throw ValidationException::withMessages([
                        'items' => 'Total pesanan melebihi batas yang dapat diproses.',
                    ]);
                }
                $lines[] = [
                    'type' => $item['type'],
                    'id' => (string) $record->id,
                    'nama' => (string) ($data['nama'] ?? 'Item PassGo'),
                    'quantity' => $quantity,
                    'harga' => $price,
                    'subtotal' => $lineTotal,
                ];
            }

            foreach ($stockUpdates as $update) {
                DB::table('passgo_records')
                    ->where('module', 'oleh-oleh')
                    ->where('id', $update['id'])
                    ->update([
                        'data' => json_encode($update['data'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'updated_at' => now(),
                    ]);
            }

            $id = (string) Str::uuid();
            $code = 'PG-' . now()->format('ymd') . '-' . strtoupper(substr(str_replace('-', '', $id), 0, 8));
            $types = array_values(array_unique(array_column($lines, 'type')));
            $kind = count($types) > 1 ? 'CAMPURAN' : ($types[0] === 'paket-tiket' ? 'TIKET' : 'OLEH_OLEH');
            $itemSummary = implode(', ', array_map(
                fn ($line) => $line['nama'] . ' x' . $line['quantity'],
                $lines
            ));

            $data = [
                'id' => $id,
                'kode' => $code,
                'trx_code' => $code,
                'jenis' => $kind,
                'pelanggan' => $validated['nama'],
                'telepon' => $validated['telepon'],
                'email' => $validated['email'] ?? '',
                'item' => $itemSummary,
                'items' => $lines,
                'pickup_hub' => $validated['pickup_hub'] ?? '',
                'subtotal' => (string) $total,
                'poin' => '0',
                'diskon' => '0',
                'tanggal' => now()->format('d M Y H:i'),
                'batas_pengambilan' => '',
                'total' => (string) $total,
                'catatan' => $validated['catatan'] ?? '',
                'status' => 'Menunggu Pembayaran',
            ];

            DB::table('passgo_records')->insert([
                'module' => 'pesanan',
                'id' => $id,
                'data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $data;
        });

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dicatat. Selesaikan pembayaran QRIS dan tunggu verifikasi admin.',
            'order' => $order,
        ], 201);
    }

    /** Tandai pelanggan telah meminta verifikasi transfer; ini bukan bukti pembayaran. */
    public function paymentNotice(string $id): JsonResponse
    {
        $record = DB::transaction(function () use ($id) {
            $record = DB::table('passgo_records')
                ->where('module', 'pesanan')
                ->where('id', $id)
                ->lockForUpdate()
                ->first(['id', 'data']);

            abort_unless($record, 404, 'Pesanan tidak ditemukan.');

            $data = is_array($record->data)
                ? $record->data
                : json_decode((string) $record->data, true);
            abort_unless(is_array($data), 500, 'Data pesanan tidak dapat dibaca.');

            $status = (string) ($data['status'] ?? '');
            abort_unless(in_array($status, ['Menunggu Pembayaran', 'Menunggu Verifikasi', 'Dibayar'], true), 409, 'Status pesanan tidak dapat meminta verifikasi pembayaran.');

            if ($status === 'Menunggu Pembayaran') {
                $data['status'] = 'Menunggu Verifikasi';
                $data['pemberitahuan_pembayaran'] = now()->format('d M Y H:i');
                DB::table('passgo_records')
                    ->where('module', 'pesanan')
                    ->where('id', $id)
                    ->update([
                        'data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'updated_at' => now(),
                    ]);
            }

            return $data;
        });

        return response()->json([
            'success' => true,
            'message' => $record['status'] === 'Dibayar'
                ? 'Pembayaran sudah diverifikasi admin.'
                : 'Pemberitahuan diterima. Admin perlu memeriksa pembayaran secara manual.',
            'status' => $record['status'],
        ]);
    }

    /** Hanya mengembalikan status, tanpa membocorkan data pelanggan atau pesanan. */
    public function orderStatus(string $id): JsonResponse
    {
        $record = DB::table('passgo_records')
            ->where('module', 'pesanan')
            ->where('id', $id)
            ->first(['data']);

        abort_unless($record, 404, 'Pesanan tidak ditemukan.');
        $data = is_array($record->data)
            ? $record->data
            : json_decode((string) $record->data, true);
        abort_unless(is_array($data), 500, 'Data pesanan tidak dapat dibaca.');

        return response()->json([
            'success' => true,
            'status' => (string) ($data['status'] ?? 'Menunggu Pembayaran'),
        ]);
    }
}
