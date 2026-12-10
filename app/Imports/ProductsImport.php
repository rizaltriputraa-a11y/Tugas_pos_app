<?php

namespace App\Imports;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ProductsImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection): void
    {
        DB::transaction(function () use ($collection) {
            foreach ($collection as $index => $row) {
                $row = $row->toArray();

                // Lewati baris yang benar-benar kosong.
                if (empty(array_filter($row, function ($value) {
                    return $value !== null && $value !== '';
                }))) {
                    continue;
                }

                $code = trim((string) ($row['code'] ?? ''));
                $name = trim((string) ($row['name'] ?? ''));

                $categoryId = $row['category_id'] ?? null;
                $costPrice = $row['cost_price'] ?? 0;
                $price = $row['price'] ?? null;
                $stock = $row['stock'] ?? null;

                if ($code === '' || $name === '') {
                    throw ValidationException::withMessages([
                        'file' => 'Kode dan nama barang wajib diisi pada baris Excel ' .
                            ($index + 2) . '.',
                    ]);
                }

                if (
                    !is_numeric($price) ||
                    (float) $price < 0 ||
                    floor((float) $price) != (float) $price
                ) {
                    throw ValidationException::withMessages([
                        'file' => 'Harga barang tidak valid pada baris Excel ' .
                            ($index + 2) . '.',
                    ]);
                }

                if (
                    !is_numeric($stock) ||
                    (float) $stock < 0 ||
                    floor((float) $stock) != (float) $stock
                ) {
                    throw ValidationException::withMessages([
                        'file' => 'Stok barang tidak valid pada baris Excel ' .
                            ($index + 2) . '.',
                    ]);
                }

                if (
                    !is_numeric($costPrice) ||
                    (float) $costPrice < 0 ||
                    floor((float) $costPrice) != (float) $costPrice
                ) {
                    throw ValidationException::withMessages([
                        'file' => 'Harga modal tidak valid pada baris Excel ' .
                            ($index + 2) . '.',
                    ]);
                }

                if ($categoryId !== null && $categoryId !== '') {
                    if (
                        !is_numeric($categoryId) ||
                        !DB::table('categories')
                            ->where('id', $categoryId)
                            ->exists()
                    ) {
                        throw ValidationException::withMessages([
                            'file' => 'Kategori tidak valid pada baris Excel ' .
                                ($index + 2) . '.',
                        ]);
                    }
                } else {
                    $categoryId = null;
                }

                Product::updateOrCreate(
                    ['code' => $code],
                    [
                        'category_id' => $categoryId,
                        'name' => $name,
                        'cost_price' => (int) $costPrice,
                        'price' => (int) $price,
                        'stock' => (int) $stock,
                    ]
                );
            }
        });
    }
}
