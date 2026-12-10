
@extends('layouts.app')

@section('title', 'Transaksi POS')
@section('page-title', 'Transaksi Penjualan')

@php
    $isEditing = $sale !== null;
    $today = now()->toDateString();

    $transactionDate = $isEditing
        ? max($sale->transaction_date->toDateString(), $today)
        : $today;

    // Menyiapkan data barang untuk JavaScript.
    $productsForJs = $products->map(function ($product) {
        return [
            'id' => (int) $product->id,
            'code' => $product->code,
            'name' => $product->name,
            'price' => (int) $product->price,
            'stock' => (int) $product->stock,
        ];
    })->values()->all();

    // Menyiapkan detail invoice jika sedang mengedit.
    $initialItemsForJs = $sale
        ? $sale->activeDetails->map(function ($detail) {
            return [
                'id' => (int) $detail->product_id,
                'code' => $detail->product->code,
                'name' => $detail->product->name,
                'price' => (int) $detail->unit_price,
                'quantity' => (int) $detail->quantity,
                'discount' => (int) ($detail->discount_amount ?? 0),
                'stock' => (int) (
                    $detail->product->stock + $detail->quantity
                ),
            ];
        })->values()->all()
        : [];
@endphp

@section('content')

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-1">Transaksi Penjualan</h3>
            <p class="text-muted mb-0">
                Kelola transaksi dan pembayaran pelanggan.
            </p>
        </div>

        @if($isEditing)
            <a href="{{ route('transactions.index') }}"
               class="btn btn-outline-primary">
                <i class="bi bi-plus-circle"></i>
                Transaksi Baru
            </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Transaksi belum dapat diproses:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- PENCARIAN INVOICE --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <form action="{{ route('transactions.index') }}"
                  method="GET"
                  id="invoiceSearchForm">

                <label class="form-label fw-bold">
                    Cari Invoice Transaksi Lama
                </label>

                <div class="input-group">

                    <span class="input-group-text">
                        <i class="bi bi-search"></i>
                    </span>

                    <input type="text"
                           name="invoice_number"
                           id="invoiceSearch"
                           class="form-control"
                           placeholder="Masukkan nomor invoice, contoh N001"
                           value="{{ old('invoice_number', $sale->invoice_number ?? $invoiceNumber ?? '') }}"
                           autocomplete="off">

                    <button class="btn btn-primary" type="submit">
                        Cari Invoice
                    </button>

                </div>

                <small class="text-muted">
                    Masukkan nomor invoice kemudian tekan Enter.
                </small>

            </form>

        </div>
    </div>

    {{-- FORM TRANSAKSI --}}
    <form id="transactionForm"
          method="POST"
          action="{{ $isEditing
                ? route('transactions.update', $sale)
                : route('transactions.store') }}">

        @csrf

        @if($isEditing)
            @method('PUT')
        @endif

        <div class="row g-4">

            {{-- BAGIAN KIRI --}}
            <div class="col-lg-8">

                {{-- INFORMASI TRANSAKSI --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">

                        <h5 class="mb-3">Informasi Transaksi</h5>

                        <div class="row g-3">

                            <div class="col-md-4">

                                <label class="form-label">
                                    Nomor Invoice
                                </label>

                                <input type="text"
                                       class="form-control"
                                       value="{{ $sale?->invoice_number ?? 'Otomatis setelah disimpan' }}"
                                       readonly>

                            </div>

                            <div class="col-md-4">

                                <label class="form-label">
                                    Tanggal Transaksi
                                </label>

                                <input type="date"
                                       name="transaction_date"
                                       class="form-control"
                                       value="{{ old('transaction_date', $transactionDate) }}"
                                       min="{{ $today }}"
                                       required>

                            </div>

                            <div class="col-md-4">

                                <label class="form-label">
                                    Kasir
                                </label>

                                @if(auth()->user()->role === 'kasir')

                                    <input type="text"
                                           class="form-control"
                                           value="{{ auth()->user()->name }}"
                                           readonly>

                                    <input type="hidden"
                                           name="cashier_id"
                                           value="{{ auth()->id() }}">

                                @else

                                    <select name="cashier_id"
                                            class="form-select"
                                            required>

                                        <option value="">
                                            Pilih Kasir
                                        </option>

                                        @foreach($cashiers as $cashier)

                                            <option value="{{ $cashier->id }}"
                                                @selected(
                                                    old(
                                                        'cashier_id',
                                                        $sale?->cashier_id ?? auth()->id()
                                                    ) == $cashier->id
                                                )>

                                                {{ $cashier->name }}
                                                ({{ ucfirst($cashier->role) }})

                                            </option>

                                        @endforeach

                                    </select>

                                @endif

                            </div>

                            <div class="col-md-6">

                                <label class="form-label">
                                    Pelanggan
                                </label>

                                <select name="customer_id"
                                        class="form-select">

                                    <option value="">
                                        Pelanggan Umum
                                    </option>

                                    @foreach($customers as $customer)

                                        <option value="{{ $customer->id }}"
                                            @selected(
                                                old(
                                                    'customer_id',
                                                    $sale?->customer_id
                                                ) == $customer->id
                                            )>

                                            {{ $customer->name }}

                                        </option>

                                    @endforeach

                                </select>

                            </div>

                        </div>

                    </div>
                </div>

                {{-- TAMBAH BARANG --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">

                        <h5 class="mb-3">Tambah Barang</h5>

                        <div class="row g-2">

                            <div class="col-md-9">

                                <select id="productSelect"
                                        class="form-select">

                                    <option value="">
                                        -- Pilih Barang --
                                    </option>

                                    @foreach($products as $product)

                                        <option value="{{ $product->id }}">

                                            {{ $product->code }}
                                            - {{ $product->name }}
                                            (Stok: {{ $product->stock }})
                                            - Rp {{ number_format($product->price, 0, ',', '.') }}

                                        </option>

                                    @endforeach

                                </select>

                            </div>

                            <div class="col-md-3">

                                <button type="button"
                                        id="addProduct"
                                        class="btn btn-primary w-100">

                                    <i class="bi bi-plus-lg"></i>
                                    Tambah

                                </button>

                            </div>

                        </div>

                    </div>
                </div>

                {{-- KERANJANG --}}
                <div class="card border-0 shadow-sm">
                    <div class="card-body">

                        <div class="d-flex justify-content-between mb-3">

                            <h5 class="mb-0">
                                Keranjang Belanja
                            </h5>

                            <span class="badge bg-primary" id="itemCount">
                                0 Jenis Barang
                            </span>

                        </div>

                        <div class="table-responsive">

                            <table class="table table-bordered align-middle">

                                <thead class="table-light">
                                    <tr>
                                        <th width="40">No</th>
                                        <th>Nama Barang</th>
                                        <th width="130">Harga</th>
                                        <th width="145">Diskon/Barang</th>
                                        <th width="100">Jumlah</th>
                                        <th width="150">Subtotal</th>
                                        <th width="75">Aksi</th>
                                    </tr>
                                </thead>

                                <tbody id="cartBody">

                                    <tr>
                                        <td colspan="7"
                                            class="text-center text-muted py-4">
                                            Belum ada barang dipilih.
                                        </td>
                                    </tr>

                                </tbody>

                            </table>

                        </div>

                        <small class="text-muted">
                            Diskon barang merupakan potongan rupiah untuk
                            setiap satu unit barang.
                        </small>

                    </div>
                </div>

            </div>

            {{-- BAGIAN KANAN --}}
            <div class="col-lg-4">

                <div class="card border-0 shadow-sm">
                    <div class="card-body">

                        <h5 class="mb-3">
                            Ringkasan Pembayaran
                        </h5>

                        <div class="d-flex justify-content-between mb-3">
                            <span>Total Barang</span>
                            <strong id="totalItems">0</strong>
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <span>Total Harga</span>
                            <strong id="totalPrice">Rp 0</strong>
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <span>Diskon Barang</span>
                            <strong id="itemDiscountTotal">Rp 0</strong>
                        </div>

                        <hr>

                        <div class="mb-3">

                            <label class="form-label">
                                Diskon Transaksi (%)
                            </label>

                            <input type="number"
                                   name="discount_percent"
                                   id="discountPercent"
                                   class="form-control"
                                   min="0"
                                   max="100"
                                   step="0.01"
                                   value="{{ old('discount_percent', $sale?->payment?->discount_percent ?? 0) }}"
                                   required>

                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <span>Diskon Transaksi</span>
                            <strong id="transactionDiscount">Rp 0</strong>
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <span>Total Potongan</span>
                            <strong id="discountAmount">Rp 0</strong>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between mb-3">
                            <span>Grand Total</span>
                            <h4 class="text-primary mb-0" id="grandTotal">
                                Rp 0
                            </h4>
                        </div>

                        <hr>

                        <div class="mb-3">

                            <label class="form-label">
                                Uang Dibayar (Rp)
                            </label>

                            <input type="number"
                                   name="amount_paid"
                                   id="amountPaid"
                                   class="form-control form-control-lg"
                                   min="0"
                                   step="1"
                                   value="{{ old('amount_paid', $sale?->payment?->amount_paid ?? '') }}"
                                   required>

                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <span>Kembalian</span>
                            <h5 class="text-success mb-0" id="changeAmount">
                                Rp 0
                            </h5>
                        </div>

                        <div class="alert alert-secondary">

                            <strong>Rincian Pecahan Uang</strong>

                            <div id="denominationList" class="mt-2 small">
                                Belum ada kembalian.
                            </div>

                        </div>

                        <button type="submit"
                                id="saveButton"
                                class="btn btn-success btn-lg w-100">

                            <i class="bi bi-save"></i>

                            {{ $isEditing
                                ? 'Simpan Perubahan'
                                : 'Simpan Transaksi' }}

                        </button>

                        {{-- TOMBOL CETAK STRUK --}}
                        @if($isEditing)

                            <a href="{{ route('transactions.receipt', $sale->id) }}"
                               target="_blank"
                               rel="noopener"
                               class="btn btn-primary btn-lg w-100 mt-2">

                                <i class="bi bi-printer"></i>
                                Cetak Struk

                            </a>

                        @endif

                        @if($isEditing)

                            <button type="button"
                                    class="btn btn-danger w-100 mt-2"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteInvoiceModal">

                                <i class="bi bi-trash"></i>
                                Hapus Seluruh Invoice

                            </button>

                        @endif

                    </div>
                </div>

            </div>

        </div>

    </form>

    {{-- MODAL HAPUS INVOICE --}}
    @if($isEditing)

        <div class="modal fade"
             id="deleteInvoiceModal"
             tabindex="-1">

            <div class="modal-dialog modal-dialog-centered">

                <div class="modal-content">

                    <div class="modal-header">

                        <h5 class="modal-title">
                            Hapus Invoice
                        </h5>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal">
                        </button>

                    </div>

                    <div class="modal-body">

                        <p>
                            Apakah Anda yakin akan menghapus Data?
                        </p>

                        <strong>{{ $sale->invoice_number }}</strong>

                        <p class="text-danger mt-2 mb-0">
                            Invoice akan disembunyikan dari pencarian,
                            stok barang dikembalikan, dan penanda audit
                            tetap tersimpan.
                        </p>

                    </div>

                    <div class="modal-footer">

                        <button type="button"
                                class="btn btn-secondary"
                                data-bs-dismiss="modal">
                            Batal
                        </button>

                        <form action="{{ route('transactions.destroy', $sale) }}"
                              method="POST">

                            @csrf
                            @method('DELETE')

                            <button type="submit"
                                    class="btn btn-danger">

                                Ya, Hapus Invoice

                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    @endif

</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    const products = {{ Illuminate\Support\Js::from($productsForJs) }};
    const initialItems = {{ Illuminate\Support\Js::from($initialItemsForJs) }};
    const isEditing = {{ Illuminate\Support\Js::from($isEditing) }};

    const cart = new Map();

    initialItems.forEach(function (item) {
        cart.set(Number(item.id), {
            ...item,
            id: Number(item.id),
            quantity: Number(item.quantity),
            discount: Number(item.discount || 0),
            stock: Number(item.stock)
        });
    });

    const productSelect = document.getElementById('productSelect');
    const addButton = document.getElementById('addProduct');
    const cartBody = document.getElementById('cartBody');

    const discountInput = document.getElementById('discountPercent');
    const paidInput = document.getElementById('amountPaid');

    const form = document.getElementById('transactionForm');

    function rupiah(value) {
        return 'Rp ' + Number(value).toLocaleString('id-ID');
    }

    function getTotals() {

        let totalItems = 0;
        let totalPrice = 0;
        let itemDiscountTotal = 0;

        cart.forEach(function (item) {

            totalItems += item.quantity;

            totalPrice += item.price * item.quantity;

            itemDiscountTotal += item.discount * item.quantity;

        });

        const priceAfterItemDiscount = Math.max(
            0,
            totalPrice - itemDiscountTotal
        );

        const discountPercent = Math.min(
            100,
            Math.max(0, Number(discountInput.value) || 0)
        );

        const transactionDiscount = Math.round(
            priceAfterItemDiscount * discountPercent / 100
        );

        const discountAmount =
            itemDiscountTotal + transactionDiscount;

        const grandTotal = Math.max(
            0,
            totalPrice - discountAmount
        );

        const amountPaid = Math.max(
            0,
            Number(paidInput.value) || 0
        );

        const change = Math.max(
            0,
            amountPaid - grandTotal
        );

        return {
            totalItems,
            totalPrice,
            itemDiscountTotal,
            transactionDiscount,
            discountAmount,
            grandTotal,
            amountPaid,
            change
        };
    }

    function renderDenominations(change) {

        const values = [
            100000,
            50000,
            20000,
            10000,
            5000,
            2000,
            1000,
            500,
            200,
            100
        ];

        const list = document.getElementById('denominationList');

        list.innerHTML = '';

        if (change <= 0) {
            list.textContent = 'Belum ada kembalian.';
            return;
        }

        let remaining = change;

        values.forEach(function (value) {

            const quantity = Math.floor(remaining / value);

            if (quantity > 0) {

                const row = document.createElement('div');

                row.textContent = rupiah(value) + ' × ' + quantity;

                list.appendChild(row);

                remaining %= value;
            }

        });

        if (remaining > 0) {

            const row = document.createElement('div');

            row.textContent =
                'Sisa pecahan yang tidak tersedia: ' + rupiah(remaining);

            list.appendChild(row);
        }
    }

    function renderCart() {

        cartBody.innerHTML = '';

        if (cart.size === 0) {

            const row = document.createElement('tr');
            const cell = document.createElement('td');

            cell.colSpan = 7;
            cell.className = 'text-center text-muted py-4';
            cell.textContent = 'Belum ada barang dipilih.';

            row.appendChild(cell);
            cartBody.appendChild(row);
        }

        let number = 1;

        cart.forEach(function (item) {

            const row = document.createElement('tr');

            const no = document.createElement('td');
            no.textContent = number++;

            const name = document.createElement('td');
            name.textContent = item.code + ' - ' + item.name;

            const price = document.createElement('td');
            price.textContent = rupiah(item.price);

            // Input diskon per unit barang.
            const discountCell = document.createElement('td');

            const discountInputItem = document.createElement('input');

            discountInputItem.type = 'number';
            discountInputItem.min = 0;
            discountInputItem.max = item.price;
            discountInputItem.step = 1;
            discountInputItem.value = item.discount;
            discountInputItem.name = 'item_discounts[' + item.id + ']';
            discountInputItem.className = 'form-control form-control-sm';

            discountInputItem.addEventListener('change', function () {

                const oldDiscount = item.discount;

                let discount = parseInt(this.value, 10);

                if (!Number.isInteger(discount) || discount < 0) {
                    discount = oldDiscount;
                }

                if (discount > item.price) {
                    alert('Diskon tidak boleh melebihi harga barang.');
                    discount = oldDiscount;
                }

                if (discount === oldDiscount) {
                    this.value = oldDiscount;
                    return;
                }

                if (!confirm('Apakah Anda yakin akan mengubah Data?')) {
                    this.value = oldDiscount;
                    return;
                }

                item.discount = discount;

                renderCart();
                calculate();

            });

            discountCell.appendChild(discountInputItem);

            // Input jumlah barang.
            const quantityCell = document.createElement('td');

            const quantityInput = document.createElement('input');

            quantityInput.type = 'number';
            quantityInput.min = 1;
            quantityInput.max = item.stock;
            quantityInput.value = item.quantity;
            quantityInput.className = 'form-control form-control-sm';
            quantityInput.name = 'items[' + item.id + ']';

            quantityInput.addEventListener('change', function () {

                const oldQuantity = item.quantity;
                let quantity = parseInt(this.value, 10);

                if (!Number.isInteger(quantity) || quantity < 1) {
                    quantity = oldQuantity;
                }

                if (quantity > item.stock) {
                    alert('Jumlah melebihi stok yang tersedia.');
                    quantity = oldQuantity;
                }

                if (quantity === oldQuantity) {
                    this.value = oldQuantity;
                    return;
                }

                if (!confirm('Apakah Anda yakin akan mengubah Data?')) {
                    this.value = oldQuantity;
                    return;
                }

                item.quantity = quantity;

                renderCart();
                calculate();

            });

            quantityCell.appendChild(quantityInput);

            // Subtotal setelah diskon barang.
            const subtotal = document.createElement('td');

            subtotal.textContent = rupiah(
                (item.price - item.discount) * item.quantity
            );

            // Tombol hapus barang.
            const action = document.createElement('td');

            const removeButton = document.createElement('button');

            removeButton.type = 'button';
            removeButton.className = 'btn btn-danger btn-sm';
            removeButton.innerHTML = '<i class="bi bi-trash"></i>';
            removeButton.title = 'Hapus barang';

            removeButton.addEventListener('click', function () {

                if (confirm('Apakah Anda yakin akan menghapus Data?')) {

                    cart.delete(item.id);

                    renderCart();
                    calculate();

                }

            });

            action.appendChild(removeButton);

            row.appendChild(no);
            row.appendChild(name);
            row.appendChild(price);
            row.appendChild(discountCell);
            row.appendChild(quantityCell);
            row.appendChild(subtotal);
            row.appendChild(action);

            cartBody.appendChild(row);

        });

        document.getElementById('itemCount').textContent =
            cart.size + ' Jenis Barang';
    }

    function calculate() {

        const totals = getTotals();

        document.getElementById('totalItems').textContent =
            totals.totalItems;

        document.getElementById('totalPrice').textContent =
            rupiah(totals.totalPrice);

        document.getElementById('itemDiscountTotal').textContent =
            rupiah(totals.itemDiscountTotal);

        document.getElementById('transactionDiscount').textContent =
            rupiah(totals.transactionDiscount);

        document.getElementById('discountAmount').textContent =
            rupiah(totals.discountAmount);

        document.getElementById('grandTotal').textContent =
            rupiah(totals.grandTotal);

        document.getElementById('changeAmount').textContent =
            rupiah(totals.change);

        renderDenominations(totals.change);

        const validPayment =
            totals.totalItems > 0 &&
            totals.amountPaid >= totals.grandTotal;

        document.getElementById('saveButton').disabled =
            !validPayment;
    }

    // Menambahkan barang ke keranjang.
    addButton.addEventListener('click', function () {

        const id = Number(productSelect.value);

        if (!id) {
            alert('Silakan pilih barang terlebih dahulu.');
            return;
        }

        const product = products.find(function (item) {
            return Number(item.id) === id;
        });

        if (!product) {
            alert('Barang tidak ditemukan.');
            return;
        }

        if (product.stock < 1) {
            alert('Stok barang kosong.');
            return;
        }

        if (cart.has(id)) {

            const item = cart.get(id);

            if (item.quantity >= item.stock) {
                alert('Jumlah barang sudah mencapai batas stok.');
                return;
            }

        }

        if (!confirm('Apakah Anda yakin akan menambah Data?')) {
            return;
        }

        if (cart.has(id)) {

            const item = cart.get(id);
            item.quantity++;

        } else {

            cart.set(id, {
                ...product,
                quantity: 1,
                discount: 0
            });

        }

        productSelect.value = '';

        renderCart();
        calculate();

    });

    discountInput.addEventListener('input', calculate);
    paidInput.addEventListener('input', calculate);

    // Konfirmasi penyimpanan transaksi.
    form.addEventListener('submit', function (event) {

        if (cart.size === 0) {
            event.preventDefault();
            alert('Keranjang masih kosong.');
            return;
        }

        const totals = getTotals();

        if (totals.amountPaid < totals.grandTotal) {
            event.preventDefault();
            alert('Uang pembayaran belum mencukupi.');
            paidInput.focus();
            return;
        }

        const confirmationMessage = isEditing
            ? 'Apakah Anda yakin akan mengubah Data?'
            : 'Apakah Anda yakin akan menambah Data?';

        if (!confirm(confirmationMessage)) {
            event.preventDefault();
        }

    });

    renderCart();
    calculate();

    document.getElementById('invoiceSearch').focus();

});
</script>
@endpush
