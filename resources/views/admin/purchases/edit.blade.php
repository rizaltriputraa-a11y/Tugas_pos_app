
@extends('layouts.app')

@section('title', 'Edit Pembelian')
@section('page-title', 'Edit Pembelian')

@php
    $productData = [];

    foreach ($products as $product) {
        $productData[] = [
            'id' => $product->id,
            'name' => $product->name,
            'code' => $product->code,
            'cost_price' => (int) ($product->cost_price ?? 0),
        ];
    }

    $purchaseDetailsData = [];

    foreach ($purchase->details as $detail) {
        $purchaseDetailsData[] = [
            'product_id' => $detail->product_id,
            'quantity' => $detail->quantity,
            'unit_cost' => $detail->unit_cost,
        ];
    }

    $oldDetails = old('products', $purchaseDetailsData);
@endphp

@section('content')

<div class="container-fluid">

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-primary text-white">
            <i class="bi bi-pencil-square me-2"></i>
            Edit Pembelian Barang
        </div>

        <div class="card-body">

            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>Periksa kembali data pembelian:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.purchases.update', $purchase) }}"
                  method="POST"
                  id="purchaseForm">

                @csrf
                @method('PUT')

                {{-- INFORMASI PEMBELIAN --}}
                <div class="row g-3 mb-4">

                    <div class="col-md-4">
                        <label class="form-label">Nomor Nota</label>

                        <input type="text"
                               class="form-control"
                               value="{{ $purchase->invoice_number }}"
                               readonly>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Supplier</label>

                        <select name="supplier_id"
                                class="form-select"
                                required>

                            <option value="">-- Pilih Supplier --</option>

                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}"
                                    {{ old('supplier_id', $purchase->supplier_id) == $supplier->id ? 'selected' : '' }}>
                                    {{ $supplier->name }}
                                </option>
                            @endforeach

                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Tanggal Pembelian</label>

                        <input type="date"
                               name="purchase_date"
                               class="form-control"
                               value="{{ old('purchase_date', $purchase->purchase_date->format('Y-m-d')) }}"
                               required>
                    </div>

                </div>

                {{-- DAFTAR BARANG --}}
                <h6 class="fw-bold mb-3">
                    Daftar Barang Pembelian
                </h6>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th width="50">No.</th>
                                <th>Nama Barang</th>
                                <th width="130">Jumlah</th>
                                <th width="180">Harga Beli</th>
                                <th width="170">Subtotal</th>
                                <th width="80">Aksi</th>
                            </tr>
                        </thead>

                        <tbody id="purchaseRows"></tbody>

                        <tfoot>
                            <tr>
                                <th colspan="4" class="text-end">
                                    Total Pembelian
                                </th>

                                <th id="grandTotal">
                                    Rp 0
                                </th>

                                <th></th>
                            </tr>
                        </tfoot>

                    </table>
                </div>

                <button type="button"
                        class="btn btn-outline-primary mb-4"
                        id="addRow">

                    <i class="bi bi-plus-lg me-1"></i>
                    Tambah Barang

                </button>

                <div class="d-flex justify-content-end gap-2">

                    <a href="{{ route('admin.purchases.show', $purchase) }}"
                       class="btn btn-secondary">

                        <i class="bi bi-arrow-left me-1"></i>
                        Kembali

                    </a>

                    <button type="submit"
                            class="btn btn-primary">

                        <i class="bi bi-save me-1"></i>
                        Simpan Perubahan

                    </button>

                </div>

            </form>

        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const products = @json($productData);
    const oldDetails = @json($oldDetails);

    const rows = document.getElementById('purchaseRows');
    const addButton = document.getElementById('addRow');
    const grandTotal = document.getElementById('grandTotal');
    const form = document.getElementById('purchaseForm');

    let rowIndex = 0;

    function formatRupiah(value) {
        return 'Rp ' + Number(value).toLocaleString('id-ID');
    }

    function createCell() {
        return document.createElement('td');
    }

    function calculateTotal() {

        let total = 0;

        const allRows = rows.querySelectorAll('tr');

        allRows.forEach(function (row, index) {

            row.querySelector('.row-number').textContent = index + 1;

            const quantity = Number(
                row.querySelector('.quantity').value
            ) || 0;

            const cost = Number(
                row.querySelector('.unit-cost').value
            ) || 0;

            const subtotal = quantity * cost;

            row.querySelector('.subtotal').textContent =
                formatRupiah(subtotal);

            total += subtotal;
        });

        grandTotal.textContent = formatRupiah(total);
    }

    function addPurchaseRow(data = {}) {

        const index = rowIndex++;

        const tr = document.createElement('tr');

        // Nomor
        const numberCell = createCell();
        numberCell.className = 'row-number text-center';

        // Pilihan barang
        const productCell = createCell();
        const productSelect = document.createElement('select');

        productSelect.name =
            'products[' + index + '][product_id]';

        productSelect.className = 'form-select product-select';
        productSelect.required = true;

        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = '-- Pilih Barang --';

        productSelect.appendChild(defaultOption);

        products.forEach(function (product) {

            const option = document.createElement('option');

            option.value = product.id;
            option.textContent =
                product.code + ' - ' + product.name;

            option.dataset.cost = product.cost_price;

            if (Number(data.product_id) === Number(product.id)) {
                option.selected = true;
            }

            productSelect.appendChild(option);
        });

        productCell.appendChild(productSelect);

        // Jumlah
        const quantityCell = createCell();
        const quantityInput = document.createElement('input');

        quantityInput.type = 'number';
        quantityInput.name =
            'products[' + index + '][quantity]';

        quantityInput.className = 'form-control quantity';
        quantityInput.min = '1';
        quantityInput.max = '999999';
        quantityInput.step = '1';
        quantityInput.value = data.quantity ?? 1;
        quantityInput.required = true;

        quantityCell.appendChild(quantityInput);

        // Harga beli
        const costCell = createCell();
        const costInput = document.createElement('input');

        costInput.type = 'number';
        costInput.name =
            'products[' + index + '][unit_cost]';

        costInput.className = 'form-control unit-cost';
        costInput.min = '0';
        costInput.step = '1';
        costInput.value = data.unit_cost ?? 0;
        costInput.required = true;

        costCell.appendChild(costInput);

        // Subtotal
        const subtotalCell = createCell();
        subtotalCell.className = 'subtotal fw-semibold';

        // Tombol hapus
        const actionCell = createCell();
        actionCell.className = 'text-center';

        const removeButton = document.createElement('button');

        removeButton.type = 'button';
        removeButton.className = 'btn btn-sm btn-outline-danger';
        removeButton.innerHTML = '<i class="bi bi-trash"></i>';

        removeButton.addEventListener('click', function () {
            tr.remove();
            calculateTotal();
        });

        actionCell.appendChild(removeButton);

        tr.appendChild(numberCell);
        tr.appendChild(productCell);
        tr.appendChild(quantityCell);
        tr.appendChild(costCell);
        tr.appendChild(subtotalCell);
        tr.appendChild(actionCell);

        rows.appendChild(tr);

        calculateTotal();
    }

    // Ketika barang diganti, harga modal mengikuti harga produk.
    rows.addEventListener('change', function (event) {

        if (event.target.classList.contains('product-select')) {

            const selected = event.target.selectedOptions[0];

            const row = event.target.closest('tr');

            row.querySelector('.unit-cost').value =
                selected.dataset.cost || 0;
        }

        calculateTotal();
    });

    rows.addEventListener('input', function () {
        calculateTotal();
    });

    addButton.addEventListener('click', function () {
        addPurchaseRow();
    });

    // Muat kembali detail pembelian yang sudah tersimpan.
    oldDetails.forEach(function (detail) {
        addPurchaseRow(detail);
    });

    if (oldDetails.length === 0) {
        addPurchaseRow();
    }

    // Validasi sebelum mengirim form.
    form.addEventListener('submit', function (event) {

        const allRows = rows.querySelectorAll('tr');

        if (allRows.length === 0) {
            event.preventDefault();
            alert('Tambahkan minimal satu barang.');
            return;
        }

        let valid = true;

        allRows.forEach(function (row) {

            const quantity = Number(
                row.querySelector('.quantity').value
            );

            const cost = Number(
                row.querySelector('.unit-cost').value
            );

            if (
                !Number.isInteger(quantity) ||
                quantity < 1 ||
                quantity > 999999 ||
                !Number.isInteger(cost) ||
                cost < 0
            ) {
                valid = false;
            }
        });

        if (!valid) {
            event.preventDefault();

            alert(
                'Jumlah barang minimal 1 dan maksimal 999.999. ' +
                'Harga beli tidak boleh negatif.'
            );
        }
    });

    calculateTotal();

});
</script>

@endsection
