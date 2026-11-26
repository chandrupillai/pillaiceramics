@extends('layouts.admin')

@section('title', 'Create Whole Sale Invoice')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">New Whole Sale Invoice</h4>
        <p class="text-muted fs-7 mb-0">Record multiple product sales under a single wholesale shop bill with manual pricing and row-level calculations.</p>
    </div>
    <a href="{{ route('admin.whole-sales.index') }}" class="btn btn-outline-secondary btn-sm fw-semibold">
        <i class="bi bi-arrow-left me-1"></i> Back to Whole Sales
    </a>
</div>

<div id="alertContainer"></div>

<form id="wholeSaleForm">
    @csrf
    <!-- Invoice & Party Details Card -->
    <div class="card card-custom bg-white shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <h6 class="fw-bold text-dark mb-3"><i class="bi bi-receipt me-2 text-primary"></i>Invoice, Party & Transport Details</h6>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-semibold fs-7">Sales Person <span class="text-danger">*</span></label>
                    <select name="user_id" id="salesPersonSelect" class="form-select" required onchange="onSalesPersonChange(this.value)">
                        <option value="">Select Sales Person</option>
                        @foreach($staffMembers as $staff)
                            <option value="{{ $staff->id }}">{{ $staff->name }} ({{ ucfirst($staff->role) }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold fs-7">Bill For (Customer / Dealer) <span class="text-danger">*</span></label>
                    <select name="bill_type" id="billTypeSelect" class="form-select" required onchange="onBillTypeChange()">
                        <option value="">Select Bill Type</option>
                        <option value="customer">Customer</option>
                        <option value="dealer">Dealer</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold fs-7">Sale Date <span class="text-danger">*</span></label>
                    <input type="date" name="sale_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold fs-7">Bill Shop Name <span class="text-danger">*</span></label>
                    <input type="text" name="bill_shop_name" id="billShopName" class="form-control" placeholder="e.g. Sri Murugan Traders" required>
                </div>

                <!-- Customer Inputs (Shown ONLY when Bill Type = Customer) -->
                <div class="col-md-4 d-none" id="customerNameWrapper">
                    <label class="form-label fw-semibold fs-7">Customer Name <span class="text-danger">*</span></label>
                    <input type="text" name="customer_name" id="customerName" class="form-control" placeholder="Enter Customer Name">
                </div>

                <div class="col-md-4 d-none" id="customerPhoneWrapper">
                    <label class="form-label fw-semibold fs-7">Customer Phone Number <span class="text-danger">*</span></label>
                    <input type="text" name="customer_phone" id="customerPhone" class="form-control" placeholder="Enter Phone Number">
                </div>

                <!-- Dealer Dropdown (Shown ONLY when Bill Type = Dealer, filtered by Sales Person) -->
                <div class="col-md-4 d-none" id="dealerSelectWrapper">
                    <label class="form-label fw-semibold fs-7">Dealer (By Sales Person) <span class="text-danger">*</span></label>
                    <select name="dealer_id" id="dealerSelect" class="form-select" style="width: 100%;" onchange="onDealerChange(this)">
                        <option value="">Select Sales Person first...</option>
                    </select>
                    <small class="text-muted fs-8" id="dealerHelperText">Filtered by selected Sales Person</small>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold fs-7">Vehicle Info</label>
                    <input type="text" name="vehicle_info" class="form-control" placeholder="e.g. TN 45 AB 1234">
                </div>
            </div>
        </div>
    </div>

    <!-- Dynamic Items Table Card -->
    <div class="card card-custom bg-white shadow-sm border-0 mb-4">
        <div class="card-header bg-light py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0"><i class="bi bi-boxes me-2 text-primary"></i>Products List</h6>
            <button type="button" class="btn btn-sm btn-primary fw-semibold" onclick="addRow()">
                <i class="bi bi-plus-lg me-1"></i> Add Row
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0 fs-7">
                    <thead class="bg-light text-muted">
                        <tr>
                            <th class="ps-3" style="width: 4%;">#</th>
                            <th style="width: 20%;">Product Type <span class="text-danger">*</span></th>
                            <th style="width: 32%;">Product Name / SKU <span class="text-danger">*</span></th>
                            <th style="width: 11%;">Quantity <span class="text-danger">*</span></th>
                            <th style="width: 11%;">Unit Price <span class="text-danger">*</span></th>
                            <th style="width: 10%;">GST (Opt.)</th>
                            <th style="width: 12%;">Total (₹)</th>
                            <th class="text-end pe-3" style="width: 5%;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="salesRowsContainer">
                        <!-- Rows injected via JS -->
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-light p-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <span class="text-muted fs-7 d-block" id="rowCountText">Showing 1 item(s)</span>
                <div class="mt-1 fs-7">
                    <span class="me-3">Subtotal: <strong id="summarySubtotal">₹0.00</strong></span>
                    <span class="me-3">GST: <strong id="summaryGst">₹0.00</strong></span>
                    <span class="text-primary">Grand Total: <strong class="fs-6" id="summaryGrandTotal">₹0.00</strong></span>
                </div>
            </div>
            <button type="submit" class="btn btn-success fw-semibold px-4">
                <i class="bi bi-check-circle me-1"></i> Save Whole Sale Invoice
            </button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    let rowIndex = 0;
    const maxRows = 25;
    const productTypes = @json($productTypes);
    const productPricesByRow = {};

    document.addEventListener('DOMContentLoaded', () => {
        $('#dealerSelect').select2({
            theme: 'bootstrap-5',
            placeholder: 'Select dealer...',
            allowClear: true
        });

        addRow();
        document.getElementById('wholeSaleForm').addEventListener('submit', handleFormSubmit);
    });

    function onBillTypeChange() {
        const billType = document.getElementById('billTypeSelect').value;
        const customerNameWrapper = document.getElementById('customerNameWrapper');
        const customerPhoneWrapper = document.getElementById('customerPhoneWrapper');
        const dealerWrapper = document.getElementById('dealerSelectWrapper');

        const customerName = document.getElementById('customerName');
        const customerPhone = document.getElementById('customerPhone');
        const dealerSelect = document.getElementById('dealerSelect');

        customerNameWrapper.classList.add('d-none');
        customerPhoneWrapper.classList.add('d-none');
        dealerWrapper.classList.add('d-none');

        customerName.required = false;
        customerPhone.required = false;
        dealerSelect.required = false;

        if (billType === 'customer') {
            customerNameWrapper.classList.remove('d-none');
            customerPhoneWrapper.classList.remove('d-none');
            customerName.required = true;
            customerPhone.required = true;

            dealerSelect.value = '';
            $('#dealerSelect').trigger('change');
        } else if (billType === 'dealer') {
            dealerWrapper.classList.remove('d-none');
            dealerSelect.required = true;

            customerName.value = '';
            customerPhone.value = '';

            const staffId = document.getElementById('salesPersonSelect').value;
            loadDealersByStaff(staffId);
        } else {
            customerName.value = '';
            customerPhone.value = '';
            dealerSelect.value = '';
            $('#dealerSelect').trigger('change');
        }
    }

    function onSalesPersonChange(staffId) {
        const billType = document.getElementById('billTypeSelect').value;
        if (billType === 'dealer') {
            loadDealersByStaff(staffId);
        }
    }

    function loadDealersByStaff(staffId) {
        const dealerSelect = $('#dealerSelect');
        const helperText = document.getElementById('dealerHelperText');

        dealerSelect.empty().append('<option value="">Loading dealers...</option>').trigger('change');

        if (!staffId) {
            dealerSelect.empty().append('<option value="">Select Sales Person first...</option>').trigger('change');
            helperText.innerText = 'Please select a Sales Person to load their dealers.';
            return;
        }

        fetch(`{{ route('admin.sales.dealers-by-staff') }}?staff_id=${encodeURIComponent(staffId)}`)
            .then(res => res.json())
            .then(res => {
                dealerSelect.empty().append('<option value="">Select Dealer...</option>');
                if (res.status && Array.isArray(res.data) && res.data.length > 0) {
                    res.data.forEach(dealer => {
                        const label = dealer.shop_name
                            ? `${dealer.name} — ${dealer.shop_name}`
                            : dealer.name;
                        const option = new Option(label, dealer.id, false, false);
                        $(option).attr('data-shop', dealer.shop_name || dealer.name);
                        dealerSelect.append(option);
                    });
                    helperText.innerText = `${res.data.length} dealer(s) linked to selected Sales Person.`;
                } else {
                    helperText.innerText = 'No dealers found for this Sales Person.';
                }
                dealerSelect.trigger('change');
            })
            .catch(() => {
                dealerSelect.empty().append('<option value="">Error loading dealers</option>').trigger('change');
                helperText.innerText = 'Unable to load dealers for this Sales Person.';
            });
    }

    function onDealerChange(selectElem) {
        const selectedOption = selectElem.options[selectElem.selectedIndex];
        const shopInput = document.getElementById('billShopName');

        if (!selectedOption || !selectedOption.value) {
            return;
        }

        const shop = selectedOption.getAttribute('data-shop') || '';
        if (shop && !shopInput.value.trim()) {
            shopInput.value = shop;
        }
    }

    function addRow() {
        const tbody = document.getElementById('salesRowsContainer');
        const currentRows = tbody.querySelectorAll('tr').length;

        if (currentRows >= maxRows) {
            alert('Maximum limit of 25 rows reached.');
            return;
        }

        const currentIdx = rowIndex;
        productPricesByRow[currentIdx] = {};

        const tr = document.createElement('tr');
        tr.dataset.index = currentIdx;
        tr.innerHTML = `
            <td class="ps-3 row-number">${currentRows + 1}</td>
            <td>
                <select name="items[${currentIdx}][product_type_id]" class="form-select form-select-sm product-type-select" required onchange="onRowTypeChange(this, ${currentIdx})">
                    <option value="">Select Type</option>
                    ${productTypes.map(t => `<option value="${t.id}">${t.name}</option>`).join('')}
                </select>
            </td>
            <td>
                <select name="items[${currentIdx}][product_id]" class="form-select form-select-sm product-select" id="product_select_${currentIdx}" required style="width: 100%;" onchange="onProductSelectChange(this, ${currentIdx})">
                    <option value="">Select Product...</option>
                </select>
            </td>
            <td>
                <input type="number" step="0.01" min="0.01" name="items[${currentIdx}][quantity]" id="qty_${currentIdx}" class="form-control form-control-sm" placeholder="Qty" required oninput="calculateRowTotal(${currentIdx})">
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="items[${currentIdx}][unit_price]" id="price_${currentIdx}" class="form-control form-control-sm" placeholder="Price" required oninput="calculateRowTotal(${currentIdx})">
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="items[${currentIdx}][gst_amount]" id="gst_${currentIdx}" class="form-control form-control-sm" placeholder="GST" oninput="calculateRowTotal(${currentIdx})">
            </td>
            <td>
                <input type="number" step="0.01" name="items[${currentIdx}][total_amount]" id="total_${currentIdx}" class="form-control form-control-sm bg-light" placeholder="Total" readonly required>
            </td>
            <td class="text-end pe-3">
                <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeRow(this)">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;

        tbody.appendChild(tr);

        $(`#product_select_${currentIdx}`).select2({
            theme: 'bootstrap-5',
            placeholder: 'Search product...',
            allowClear: true
        });

        rowIndex++;
        updateRowNumbers();
        updateInvoiceSummary();
    }

    function onProductSelectChange(selectElem, idx) {
        const prodId = selectElem.value;
        const priceInput = document.getElementById(`price_${idx}`);
        if (prodId && productPricesByRow[idx] && productPricesByRow[idx][prodId] !== undefined) {
            if (!priceInput.value) {
                priceInput.value = parseFloat(productPricesByRow[idx][prodId] || 0).toFixed(2);
                calculateRowTotal(idx);
            }
        }
    }

    function calculateRowTotal(idx) {
        const qty = parseFloat(document.getElementById(`qty_${idx}`).value) || 0;
        const price = parseFloat(document.getElementById(`price_${idx}`).value) || 0;
        const gst = parseFloat(document.getElementById(`gst_${idx}`).value) || 0;

        const total = (qty * price) + gst;
        document.getElementById(`total_${idx}`).value = total.toFixed(2);
        updateInvoiceSummary();
    }

    function updateInvoiceSummary() {
        let subtotal = 0;
        let totalGst = 0;
        let grandTotal = 0;

        document.querySelectorAll('#salesRowsContainer tr').forEach(row => {
            const idx = row.dataset.index;
            const qty = parseFloat(document.getElementById(`qty_${idx}`)?.value) || 0;
            const price = parseFloat(document.getElementById(`price_${idx}`)?.value) || 0;
            const gst = parseFloat(document.getElementById(`gst_${idx}`)?.value) || 0;
            const rowTotal = parseFloat(document.getElementById(`total_${idx}`)?.value) || 0;

            subtotal += qty * price;
            totalGst += gst;
            grandTotal += rowTotal;
        });

        document.getElementById('summarySubtotal').innerText = `₹${subtotal.toFixed(2)}`;
        document.getElementById('summaryGst').innerText = `₹${totalGst.toFixed(2)}`;
        document.getElementById('summaryGrandTotal').innerText = `₹${grandTotal.toFixed(2)}`;
    }

    function removeRow(btn) {
        const tbody = document.getElementById('salesRowsContainer');
        if (tbody.querySelectorAll('tr').length <= 1) {
            alert('At least one product row is required.');
            return;
        }
        const tr = btn.closest('tr');
        delete productPricesByRow[tr.dataset.index];
        tr.remove();
        updateRowNumbers();
        updateInvoiceSummary();
    }

    function updateRowNumbers() {
        const rows = document.querySelectorAll('#salesRowsContainer tr');
        rows.forEach((row, idx) => {
            row.querySelector('.row-number').innerText = idx + 1;
        });
        document.getElementById('rowCountText').innerText = `Showing ${rows.length} item(s)`;
    }

    function onRowTypeChange(selectElem, idx) {
        const typeId = selectElem.value;
        const productSelect = $(`#product_select_${idx}`);
        productPricesByRow[idx] = {};

        productSelect.empty().append('<option value="">Loading products...</option>').trigger('change');

        if (!typeId) return;

        fetch(`{{ route('admin.sales.search-products') }}?product_type_id=${typeId}`)
            .then(res => res.json())
            .then(res => {
                productSelect.empty().append('<option value="">Select Product...</option>');
                if (res.status && res.data.length > 0) {
                    res.data.forEach(prod => {
                        productPricesByRow[idx][prod.id] = prod.price ?? 0;
                        const displayName = prod.size ? `${prod.product_name} (${prod.size})` : prod.product_name;
                        const optionText = `${displayName} [SKU: ${prod.sku || 'N/A'}]`;
                        productSelect.append(new Option(optionText, prod.id, false, false));
                    });
                }
                productSelect.trigger('change');
            });
    }

    function handleFormSubmit(e) {
        e.preventDefault();
        const formData = new FormData(e.target);

        const data = {
            user_id: formData.get('user_id'),
            bill_type: formData.get('bill_type'),
            customer_name: formData.get('customer_name') || null,
            customer_phone: formData.get('customer_phone') || null,
            dealer_id: formData.get('dealer_id') || null,
            sale_date: formData.get('sale_date'),
            bill_shop_name: formData.get('bill_shop_name'),
            vehicle_info: formData.get('vehicle_info'),
            items: []
        };

        const rows = document.querySelectorAll('#salesRowsContainer tr');
        rows.forEach(row => {
            const index = row.dataset.index;
            data.items.push({
                product_type_id: row.querySelector(`[name="items[${index}][product_type_id]"]`).value,
                product_id: row.querySelector(`[name="items[${index}][product_id]"]`).value,
                quantity: row.querySelector(`[name="items[${index}][quantity]"]`).value,
                unit_price: row.querySelector(`[name="items[${index}][unit_price]"]`).value,
                gst_amount: row.querySelector(`[name="items[${index}][gst_amount]"]`).value,
                total_amount: row.querySelector(`[name="items[${index}][total_amount]"]`).value,
            });
        });

        fetch(`{{ route('admin.whole-sales.store') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify(data)
        })
        .then(async res => {
            const body = await res.json();
            if (!res.ok) throw body;
            return body;
        })
        .then(res => {
            window.location.href = res.redirect;
        })
        .catch(err => {
            alert(err.message || 'Validation error while saving wholesale invoice.');
        });
    }
</script>
@endpush
