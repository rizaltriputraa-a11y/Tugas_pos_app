
@extends('layouts.app')

@section('title', 'Pembelian Barang dari Supplier')
@section('page-title', 'Pembelian Barang dari Supplier')

@php
    $productData = $products->map(function ($product) {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'code' => $product->code,
            'cost_price' => (int) $product->cost_price,
        ];
    })->values()->all();
@endphp

@section('content')
<div class="container-fluid">

    <form action="{{ route('admin.purchases.store') }}"
          method="POST"
          id="purchaseForm">

        @csrf

        {{-- SUPPLIER DAN TANGGAL --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-truck me-2"></i>
                Pembelian Barang dari Supplier
            </div>

            <div class="card-body">
                <div class="row g-3">

                    <div class="col-md-6">
                        <label for="supplier_id" class="form-label">
                            Supplier
                        </label>

                        <select name="supplier_id"
                                id="supplier_id"
                                class="form-select @error('supplier_id') is-invalid @enderror"
                                required>

                            <option value="">-- Pilih Supplier --</option>

                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}"
                                    {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                    {{ $supplier->name }}
                                </option>
                            @endforeach
                        </select>

                        @error('supplier_id')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="purchase_date" class="form-label">
                            Tanggal
                        </label>

                        <input type="date"
                               name="purchase_date"
                               id="purchase_date"
                               class="form-control @error('purchase_date') is-invalid @enderror"
                               value="{{ old('purchase_date', date('Y-m-d')) }}"
                               required>

                        @error('purchase_date')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                </div>
            </div>
        </div>

        {{-- TAMBAH BARANG --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">

                <h6 class="fw-bold mb-3">
                    Tambah Barang yang Dibeli
                </h6>

                <div class="row g-3 align-items-end">

                    <div class="col-lg-5 col-md-12">
                        <label for="selected_product" class="form-label">
                            Pilih Barang
                        </label>

                        <select id="selected_product"
                                class="form-select">

                            <option value="">-- Pilih Barang --</option>

                            @foreach ($products as $product)
                                <option value="{{ $product->id }}">
                                    {{ $product->name }}
                                    ({{ $product->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-4">
                        <label for="selected_quantity" class="form-label">
                            Jumlah
                        </label>

                        <input type="number"
                               id="selected_quantity"
                               class="form-control"
                               min="1"
                               step="1"
                               value="1">
                    </div>

                    <div class="col-lg-3 col-md-4">
                        <label for="selected_cost" class="form-label">
                            Harga Beli
                        </label>

                        <input type="number"
                               id="selected_cost"
                               class="form-control"
                               min="0"
                               step="1"
                               placeholder="Harga beli">
                    </div>

                    <div class="col-lg-2 col-md-4">
                        <button type="button"
                                id="addProductButton"
                                class="btn btn-primary w-100">
                            <i class="bi bi-plus-lg me-1"></i>
                            Tambah
                        </button>
                    </div>

                </div>
            </div>
        </div>

        {{-- DAFTAR BARANG PEMBELIAN --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">

                <h6 class="fw-bold mb-3">
                    Daftar Barang Pembelian
                </h6>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th width="55">No</th>
                                <th>Nama Barang</th>
                                <th width="110" class="text-center">Qty</th>
                                <th width="180">Harga Beli</th>
                                <th width="180">Subtotal</th>
                                <th width="90" class="text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody id="purchaseItems">
                            <tr id="emptyRow">
                                <td colspan="6"
                                    class="text-center text-muted py-4">
                                    Belum ada barang yang ditambahkan.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                @error('products')
                    <div class="alert alert-danger mt-2">
                        {{ $message }}
                    </div>
                @enderror

                @if ($errors->has('products.*'))
                    <div class="alert alert-danger mt-2">
                        Periksa kembali barang, jumlah, dan harga beli.
                    </div>
                @endif

                <div class="d-flex justify-content-between align-items-center
                            border-top pt-3 mt-3">

                    <h5 class="fw-bold mb-0">
                        Total Pembelian
                    </h5>

                    <h4 class="fw-bold text-primary mb-0"
                        id="grandTotal">
                        Rp 0
                    </h4>

                </div>

            </div>
        </div>

        {{-- TOMBOL --}}
        <div class="d-flex justify-content-end gap-2 mb-4">

            <a href="{{ route('admin.purchases.index') }}"
               class="btn btn-secondary">
                <i class="bi bi-arrow-left me-1"></i>
                Kembali
            </a>

            <button type="submit"
                    class="btn btn-success"
                    id="savePurchaseButton">
                <i class="bi bi-save me-1"></i>
                Simpan Pembelian
            </button>

        </div>

    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const products = @json($productData);

    const selectedProduct = document.getElementById('selected_product');
    const selectedQuantity = document.getElementById('selected_quantity');
    const selectedCost = document.getElementById('selected_cost');
    const addButton = document.getElementById('addProductButton');
    const purchaseItems = document.getElementById('purchaseItems');
    const grandTotal = document.getElementById('grandTotal');
    const purchaseForm = document.getElementById('purchaseForm');

    let rowIndex = 0;

    function formatRupiah(number) {
        return 'Rp ' + Number(number).toLocaleString('id-ID');
    }

    function getProduct(productId) {
        return products.find(function (product) {
            return String(product.id) === String(productId);
        });
    }

    function updateRowNumbers() {
        const rows = purchaseItems.querySelectorAll('.purchase-row');

        rows.forEach(function (row, index) {
            row.querySelector('.row-number').textContent = index + 1;
        });

        const emptyRow = document.getElementById('emptyRow');

        if (emptyRow) {
            emptyRow.style.display = rows.length === 0 ? '' : 'none';
        }
    }

    function calculateTotal() {
        let total = 0;

        const rows = purchaseItems.querySelectorAll('.purchase-row');

        rows.forEach(function (row) {
            const quantity = Number(
                row.querySelector('.quantity-input').value
            );

            const unitCost = Number(
                row.querySelector('.cost-input').value
            );

            const subtotal = quantity * unitCost;

            row.querySelector('.subtotal').textContent =
                formatRupiah(subtotal);

            total += subtotal;
        });

        grandTotal.textContent = formatRupiah(total);

        updateRowNumbers();
    }

    selectedProduct.addEventListener('change', function () {
        const product = getProduct(this.value);

        selectedCost.value = product
            ? product.cost_price
            : '';
    });

    addButton.addEventListener('click', function () {

        const productId = selectedProduct.value;
        const quantity = Number(selectedQuantity.value);
        const unitCost = Number(selectedCost.value);

        if (!productId) {
            alert('Silakan pilih barang terlebih dahulu.');
            selectedProduct.focus();
            return;
        }

        if (!Number.isInteger(quantity) || quantity < 1) {
            alert('Jumlah pembelian minimal 1.');
            selectedQuantity.focus();
            return;
        }

        if (
            selectedCost.value === '' ||
            !Number.isInteger(unitCost) ||
            unitCost < 0
        ) {
            alert('Masukkan harga beli yang valid.');
            selectedCost.focus();
            return;
        }

        const product = getProduct(productId);

        if (!product) {
            alert('Barang tidak ditemukan.');
            return;
        }

        // Jika barang sudah ada, gabungkan jumlahnya.
        const existingRow = Array.from(
            purchaseItems.querySelectorAll('.purchase-row')
        ).find(function (row) {
            return row.dataset.productId === String(productId);
        });

        if (existingRow) {
            const quantityInput =
                existingRow.querySelector('.quantity-input');

            const costInput =
                existingRow.querySelector('.cost-input');

            quantityInput.value =
                Number(quantityInput.value) + quantity;

            // Perbarui harga beli dengan harga yang baru dimasukkan.
            costInput.value = unitCost;

        } else {

            const emptyRow = document.getElementById('emptyRow');

            if (emptyRow) {
                emptyRow.style.display = 'none';
            }

            const row = document.createElement('tr');

            row.className = 'purchase-row';
            row.dataset.productId = productId;

            const numberCell = document.createElement('td');
            numberCell.className = 'row-number text-center';

            const nameCell = document.createElement('td');
            nameCell.textContent = product.name;

            const quantityCell = document.createElement('td');
            const quantityInput = document.createElement('input');

            quantityInput.type = 'number';
            quantityInput.name =
                'products[' + rowIndex + '][quantity]';
            quantityInput.className =
                'form-control quantity-input text-center';
            quantityInput.min = '1';
            quantityInput.step = '1';
            quantityInput.value = quantity;
            quantityInput.required = true;

            quantityCell.appendChild(quantityInput);

            const costCell = document.createElement('td');
            const costInput = document.createElement('input');

            costInput.type = 'number';
            costInput.name =
                'products[' + rowIndex + '][unit_cost]';
            costInput.className =
                'form-control cost-input';
            costInput.min = '0';
            costInput.step = '1';
            costInput.value = unitCost;
            costInput.required = true;

            costCell.appendChild(costInput);

            const subtotalCell = document.createElement('td');
            subtotalCell.className = 'subtotal fw-semibold';
            subtotalCell.textContent = formatRupiah(
                quantity * unitCost
            );

            const actionCell = document.createElement('td');
            actionCell.className = 'text-center';

            const removeButton = document.createElement('button');

            removeButton.type = 'button';
            removeButton.className = 'btn btn-sm btn-outline-danger';
            removeButton.innerHTML =
                '<i class="bi bi-trash"></i>';

            removeButton.addEventListener('click', function () {
                row.remove();
                calculateTotal();
            });

            actionCell.appendChild(removeButton);

            const hiddenProduct = document.createElement('input');

            hiddenProduct.type = 'hidden';
            hiddenProduct.name =
                'products[' + rowIndex + '][product_id]';
            hiddenProduct.value = productId;

            row.appendChild(numberCell);
            row.appendChild(nameCell);
            row.appendChild(quantityCell);
            row.appendChild(costCell);
            row.appendChild(subtotalCell);
            row.appendChild(actionCell);
            row.appendChild(hiddenProduct);

            purchaseItems.appendChild(row);

            rowIndex++;
        }

        calculateTotal();

        selectedProduct.value = '';
        selectedQuantity.value = 1;
        selectedCost.value = '';

        selectedProduct.focus();
    });

    purchaseItems.addEventListener('input', function (event) {
        if (
            event.target.classList.contains('quantity-input') ||
            event.target.classList.contains('cost-input')
        ) {
            calculateTotal();
        }
    });

    purchaseForm.addEventListener('submit', function (event) {

        const rows = purchaseItems.querySelectorAll('.purchase-row');

        if (rows.length === 0) {
            event.preventDefault();
            alert('Tambahkan minimal satu barang pembelian.');
            selectedProduct.focus();
            return;
        }

        let valid = true;

        rows.forEach(function (row) {
            const quantity = Number(
                row.querySelector('.quantity-input').value
            );

            const unitCost = Number(
                row.querySelector('.cost-input').value
            );

            if (
                !Number.isInteger(quantity) ||
                quantity < 1 ||
                !Number.isInteger(unitCost) ||
                unitCost < 0
            ) {
                valid = false;
            }
        });

        if (!valid) {
            event.preventDefault();
            alert('Periksa kembali jumlah dan harga beli barang.');
        }
    });

    updateRowNumbers();
    calculateTotal();

});
</script>
@endsection
