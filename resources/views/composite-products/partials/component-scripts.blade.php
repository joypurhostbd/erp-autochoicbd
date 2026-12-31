@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Product> $componentProducts */
    $componentProducts = $componentProducts ?? collect();
@endphp
<script>
const compositeProductVariants = @json($variantsByProduct ?? []);
const compositeComponentProducts = @json(
    ($componentProducts ?? collect())->map(fn ($p) => [
        'id' => $p->id,
        'label' => $p->name . ' (' . ($p->sku ?: '—') . ')',
    ])->values()
);
let componentIndex = {{ (int) ($componentIndex ?? 1) }};

function buildProductOptions(selectedId) {
    let html = '<option value="">Select Product</option>';
    compositeComponentProducts.forEach(function(p) {
        const sel = String(selectedId) === String(p.id) ? ' selected' : '';
        html += '<option value="' + p.id + '"' + sel + '>' + p.label + '</option>';
    });
    return html;
}

function buildVariantOptions(productId, selectedVariantId) {
    const variants = compositeProductVariants[productId] || compositeProductVariants[String(productId)] || [];
    if (!variants.length) {
        return '<option value="">—</option>';
    }
    let html = '<option value="">Select variant…</option>';
    variants.forEach(function(v) {
        const sel = String(selectedVariantId) === String(v.id) ? ' selected' : '';
        const label = (v.label || v.name || ('Variant #' + v.id)).replace(/"/g, '&quot;');
        html += '<option value="' + v.id + '"' + sel + '>' + label + '</option>';
    });
    return html;
}

function refreshComponentVariantSelect(row, selectedVariantId) {
    const productSelect = row.querySelector('.component-product');
    const variantSelect = row.querySelector('.component-variant');
    const variantWrap = row.querySelector('.variant-wrap');
    if (!productSelect || !variantSelect || !variantWrap) {
        return;
    }

    const productId = productSelect.value;
    const variants = compositeProductVariants[productId] || compositeProductVariants[String(productId)] || [];
    const hasVariants = variants.length > 0;

    variantSelect.innerHTML = buildVariantOptions(productId, selectedVariantId || variantSelect.value);
    variantSelect.disabled = !hasVariants;
    variantSelect.required = hasVariants;
    variantWrap.classList.toggle('opacity-50', !hasVariants);
}

function onComponentProductChange(select) {
    const row = select.closest('.component-item');
    if (!row) {
        return;
    }
    refreshComponentVariantSelect(row, '');
}

function createComponentRow(index, data) {
    data = data || {};
    const row = document.createElement('div');
    row.className = 'component-item border border-gray-300 rounded-lg p-4';
    const idField = data.id
        ? '<input type="hidden" name="items[' + index + '][id]" value="' + data.id + '">'
        : '';

    row.innerHTML = idField + `
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-gray-700 mb-1">Product</label>
                <select name="items[${index}][product_id]" required class="component-product block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500" onchange="onComponentProductChange(this)">
                    ${buildProductOptions(data.product_id || '')}
                </select>
            </div>
            <div class="variant-wrap">
                <label class="block text-xs font-medium text-gray-700 mb-1">Variant</label>
                <select name="items[${index}][variant_id]" class="component-variant block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                    <option value="">—</option>
                </select>
                <p class="mt-1 text-[10px] text-gray-500">Required for variable products</p>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Quantity</label>
                <input type="number" name="items[${index}][quantity]" value="${data.quantity || 1}" min="1" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Price Override</label>
                <input type="number" step="0.01" name="items[${index}][price_override]" value="${data.price_override != null && data.price_override !== '' ? data.price_override : ''}" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500" placeholder="Optional">
            </div>
        </div>
        <button type="button" onclick="removeComponent(this)" class="mt-2 text-sm text-red-600 hover:text-red-800">
            <i class="fas fa-trash mr-1"></i>Remove
        </button>
    `;

    refreshComponentVariantSelect(row, data.variant_id || '');
    return row;
}

function addComponent() {
    const container = document.getElementById('components-container');
    container.appendChild(createComponentRow(componentIndex, {}));
    componentIndex++;
}

function removeComponent(button) {
    const container = document.getElementById('components-container');
    if (container.children.length > 1) {
        button.closest('.component-item').remove();
    } else {
        alert('At least one component is required');
    }
}

function initComponentRows(rows) {
    const container = document.getElementById('components-container');
    if (!container) {
        return;
    }
    container.innerHTML = '';
    if (!rows || !rows.length) {
        container.appendChild(createComponentRow(0, {}));
        componentIndex = 1;
        return;
    }
    rows.forEach(function(rowData, idx) {
        container.appendChild(createComponentRow(idx, rowData));
    });
    componentIndex = rows.length;
}

document.addEventListener('DOMContentLoaded', function() {
    if (typeof compositeInitialRows !== 'undefined') {
        initComponentRows(compositeInitialRows);
    } else {
        document.querySelectorAll('#components-container .component-item').forEach(function(row) {
            refreshComponentVariantSelect(row);
        });
    }

    const baseSelect = document.getElementById('product_id');
    const nameInput = document.getElementById('name');
    if (baseSelect && nameInput) {
        baseSelect.addEventListener('change', function() {
            if (!nameInput.value.trim()) {
                const opt = baseSelect.options[baseSelect.selectedIndex];
                if (opt && opt.value) {
                    nameInput.value = opt.text.split(' (')[0] || '';
                }
            }
        });
    }
});
</script>
