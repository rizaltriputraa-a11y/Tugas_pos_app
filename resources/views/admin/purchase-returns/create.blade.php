
@extends('layouts.app')

@section('title', 'Tambah Retur Pembelian')
@section('page-title', 'Form Retur Pembelian')

@section('content')
<div class="container-fluid">

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Periksa kembali data berikut:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.purchase-returns.store') }}"
          method="POST"
          id="returnForm">
        @csrf

        <div class="card mb-3">
            <div class="card-header">
                <strong>Informasi Retur</strong>
            </div>

            <div class="card-body">
                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nota Pembelian</label>

                        <select name="purchase_id"
                                id="purchase_id"
                                class="form-select"
                                required>
                            <option value="">-- Pilih Nota Pembelian --</option>

                            @foreach($purchases as $purchase)
                                <option value="{{ $purchase->id }}"
                                    data-supplier="{{ $purchase->supplier->name }}"
                                    data-invoice="{{ $purchase->invoice_number }}"
                                    {{ old('purchase_id') == $purchase->id ? 'selected' : '' }}>
                                    {{ $purchase->invoice_number }}
                                    - {{ $purchase->supplier->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tanggal Retur</label>

                        <input type="date"
                               name="return_date"
                               class="form-control"
                               value="{{ old('return_date', date('Y-m-d')) }}"
                               required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Supplier</label>

                        <input type="text"
                               id="supplier_name"
                               class="form-control"
                               readonly
                               placeholder="Otomatis dari nota pembelian">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nomor Nota Pembelian</label>

                        <input type="text"
                               id="invoice_number"
                               class="form-control"
                               readonly
                               placeholder="Otomatis dari nota pembelian">
                    </div>

                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Barang yang Diretur</strong>

                <button type="button"
                        class="btn btn-sm btn-success"
                        id="addProduct">
                    <i class="bi bi-plus-circle"></i> Tambah Barang
                </button>
            </div>

            <div class="card-body">

                <div class="table-responsive">
                    <table class="table table-bordered align-middle"
                           id="productTable">

                        <thead class="table-light">
                            <tr>
                                <th style="min-width:220px">Produk Pembelian</th>
                                <th style="min-width:110px">Jumlah Retur</th>
                                <th style="min-width:170px">Alasan Retur</th>
                                <th style="min-width:200px">Keterangan</th>
                                <th width="70">Aksi</th>
                            </tr>
                        </thead>

                        <tbody id="productRows">
                            <tr class="product-row">
                                <td>
                                    <select name="products[0][purchase_detail_id]"
                                            class="form-select purchase-detail"
                                            required>
                                        <option value="">Pilih produk</option>
                                    </select>
                                    <small class="text-muted remaining-info"></small>
                                </td>

                                <td>
                                    <input type="number"
                                           name="products[0][quantity]"
                                           class="form-control quantity-input"
                                           min="1"
                                           required>
                                </td>

                                <td>
                                    <select name="products[0][reason]"
                                            class="form-select"
                                            required>
                                        <option value="">Pilih alasan</option>
                                        <option value="rusak">Rusak</option>
                                        <option value="penyok">Penyok</option>
                                        <option value="kedaluwarsa">Kedaluwarsa</option>
                                        <option value="tidak_sesuai">Tidak sesuai pesanan</option>
                                        <option value="lainnya">Lainnya</option>
                                    </select>
                                </td>

                                <td>
                                    <input type="text"
                                           name="products[0][note]"
                                           class="form-control"
                                           placeholder="Keterangan tambahan">
                                </td>

                                <td class="text-center">
                                    <button type="button"
                                            class="btn btn-sm btn-danger remove-row"
                                            disabled>
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </tbody>

                    </table>
                </div>

                <div class="alert alert-info mb-0">
                    <i class="bi bi-info-circle"></i>
                    Pilih nota pembelian terlebih dahulu. Produk yang tersedia
                    akan mengikuti isi nota tersebut. Jumlah retur tidak boleh
                    melebihi sisa jumlah pembelian yang belum diretur.
                </div>

            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.purchase-returns.index') }}"
               class="btn btn-secondary">
                Kembali
            </a>

            <button type="submit"
                    class="btn btn-primary"
                    onclick="return confirm('Apakah Anda yakin akan menyimpan retur pembelian ini?')">
                <i class="bi bi-save"></i> Simpan Retur
            </button>
        </div>

    </form>
</div>

@php
    $purchaseData = $purchases->map(function ($purchase) {
        return [
            'id' => $purchase->id,
            'details' => $purchase->details->map(function ($detail) {
                $returned = \App\Models\PurchaseReturnDetail::where(
                    'purchase_detail_id',
                    $detail->id
                )->sum('quantity');

                return [
                    'id' => $detail->id,
                    'product' => $detail->product->name,
                    'purchased' => $detail->quantity,
                    'returned' => $returned,
                    'remaining' => max(0, $detail->quantity - $returned),
                ];
            })->values(),
        ];
    })->values();
@endphp

<script>
document.addEventListener('DOMContentLoaded', function () {

    const purchaseData = @json($purchaseData);

    const purchaseSelect = document.getElementById('purchase_id');
    const supplierInput = document.getElementById('supplier_name');
    const invoiceInput = document.getElementById('invoice_number');
    const productRows = document.getElementById('productRows');
    const addButton = document.getElementById('addProduct');

    let rowIndex = 1;

    function getSelectedPurchase() {
        return purchaseData.find(p => p.id == purchaseSelect.value);
    }

    function updatePurchaseInfo() {
        const option = purchaseSelect.options[purchaseSelect.selectedIndex];

        supplierInput.value = option?.dataset.supplier || '';
        invoiceInput.value = option?.dataset.invoice || '';

        productRows.querySelectorAll('.product-row').forEach(row => {
            populateProducts(row);
        });
    }

    function populateProducts(row) {
        const select = row.querySelector('.purchase-detail');
        const quantityInput = row.querySelector('.quantity-input');
        const info = row.querySelector('.remaining-info');

        select.innerHTML = '<option value="">Pilih produk</option>';
        quantityInput.value = '';
        quantityInput.removeAttribute('max');
        info.textContent = '';

        const purchase = getSelectedPurchase();

        if (!purchase) return;

        purchase.details.forEach(detail => {
            if (detail.remaining <= 0) return;

            const option = document.createElement('option');
            option.value = detail.id;
            option.textContent =
                detail.product + ' (Sisa dapat diretur: ' +
                detail.remaining + ')';

            option.dataset.remaining = detail.remaining;

            select.appendChild(option);
        });

        select.addEventListener('change', function () {
            const selected = select.options[select.selectedIndex];
            const remaining = selected.dataset.remaining;

            quantityInput.value = '';
            quantityInput.max = remaining || '';
            info.textContent = remaining
                ? 'Maksimal retur: ' + remaining
                : '';
        });
    }

    function createRow() {
        const row = document.createElement('tr');
        row.className = 'product-row';

        row.innerHTML = `
            <td>
                <select name="products[${rowIndex}][purchase_detail_id]"
                        class="form-select purchase-detail"
                        required>
                    <option value="">Pilih produk</option>
                </select>
                <small class="text-muted remaining-info"></small>
            </td>

            <td>
                <input type="number"
                       name="products[${rowIndex}][quantity]"
                       class="form-control quantity-input"
                       min="1"
                       required>
            </td>

            <td>
                <select name="products[${rowIndex}][reason]"
                        class="form-select"
                        required>
                    <option value="">Pilih alasan</option>
                    <option value="rusak">Rusak</option>
                    <option value="penyok">Penyok</option>
                    <option value="kedaluwarsa">Kedaluwarsa</option>
                    <option value="tidak_sesuai">Tidak sesuai pesanan</option>
                    <option value="lainnya">Lainnya</option>
                </select>
            </td>

            <td>
                <input type="text"
                       name="products[${rowIndex}][note]"
                       class="form-control"
                       placeholder="Keterangan tambahan">
            </td>

            <td class="text-center">
                <button type="button"
                        class="btn btn-sm btn-danger remove-row">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;

        productRows.appendChild(row);
        rowIndex++;

        populateProducts(row);
        updateRemoveButtons();
    }

    function updateRemoveButtons() {
        const rows = productRows.querySelectorAll('.product-row');

        rows.forEach(row => {
            row.querySelector('.remove-row').disabled = rows.length === 1;
        });
    }

    addButton.addEventListener('click', createRow);

    productRows.addEventListener('click', function (event) {
        const button = event.target.closest('.remove-row');

        if (button && productRows.querySelectorAll('.product-row').length > 1) {
            button.closest('.product-row').remove();
            updateRemoveButtons();
        }
    });

    purchaseSelect.addEventListener('change', updatePurchaseInfo);

    productRows.addEventListener('input', function (event) {
        if (event.target.classList.contains('quantity-input')) {
            const max = Number(event.target.max);

            if (max && Number(event.target.value) > max) {
                event.target.value = max;
            }
        }
    });

    document.getElementById('returnForm').addEventListener('submit', function (event) {
        const selectedIds = [];

        productRows.querySelectorAll('.purchase-detail').forEach(select => {
            if (select.value && selectedIds.includes(select.value)) {
                event.preventDefault();
                alert('Produk yang sama tidak boleh dimasukkan dua kali. Silakan gabungkan jumlahnya dalam satu baris.');
            }

            if (select.value) selectedIds.push(select.value);
        });
    });

    updatePurchaseInfo();
});
</script>
@endsection
