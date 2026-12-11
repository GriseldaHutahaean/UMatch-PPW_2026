const currency = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const number = (value) => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
};

const formatCurrency = (value) => currency.format(number(value));
const formatPercent = (value) => `${number(value).toFixed(2).replace(/\.00$/, '')}%`;

const materialTemplate = (index) => `
    <div class="grid gap-2 rounded-xl border border-slate-100 bg-slate-50 p-2 sm:grid-cols-[minmax(0,1.4fr)_110px_95px_125px_110px_34px]" data-material-row>
        <input name="bahan[${index}][nama]" placeholder="Nama bahan" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs outline-none focus:border-emerald-600">
        <input type="number" name="bahan[${index}][quantity]" min="0.0001" step="0.0001" placeholder="Jumlah" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs outline-none focus:border-emerald-600" data-material-quantity>
        <select name="bahan[${index}][unit]" class="rounded-xl border border-slate-200 bg-white px-2 py-2.5 text-xs outline-none focus:border-emerald-600">
            <option value="gr">gr</option>
            <option value="kg">kg</option>
            <option value="ml">ml</option>
            <option value="liter">liter</option>
            <option value="pcs">pcs</option>
            <option value="pack">pack</option>
            <option value="botol">botol</option>
            <option value="lainnya">lainnya</option>
        </select>
        <input type="number" name="bahan[${index}][unit_price]" min="0" step="0.01" placeholder="Harga/satuan" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs outline-none focus:border-emerald-600" data-material-unit-price>
        <output class="flex items-center rounded-xl bg-emerald-50 px-3 py-2.5 text-xs font-bold text-emerald-800" data-material-subtotal>Rp 0</output>
        <button type="button" class="rounded-xl border border-slate-200 bg-white text-slate-400 hover:border-rose-200 hover:text-rose-600" data-remove-material aria-label="Hapus bahan">×</button>
    </div>
`;

const initializeForm = (form) => {
    const automatic = form.querySelector('[data-auto-pricing]');
    const salePriceInput = form.querySelector('[data-sale-price]');
    const quantityInput = form.querySelector('[data-production-quantity]');
    const targetMarkupInput = form.querySelector('[data-target-markup]');
    const alternatives = form.querySelector('[data-alternatives]');

    const setText = (selector, value) => {
        const element = form.querySelector(selector);

        if (element) {
            element.textContent = value;
        }
    };

    const selectedMethod = () => form.querySelector('[data-pricing-method]:checked')?.value ?? 'manual';

    const materialTotal = () => [...form.querySelectorAll('[data-material-row]')]
        .reduce((total, row) => {
            const quantity = number(row.querySelector('[data-material-quantity]')?.value);
            const unitPrice = number(row.querySelector('[data-material-unit-price]')?.value);
            const subtotal = quantity * unitPrice;
            const output = row.querySelector('[data-material-subtotal]');

            if (output) {
                output.textContent = formatCurrency(subtotal);
            }

            return total + subtotal;
        }, 0);

    const extraCostTotal = () => [...form.querySelectorAll('[data-cost-input]')]
        .reduce((total, input) => total + number(input.value), 0);

    const recommendedPrice = (hpp) => hpp * (1 + number(targetMarkupInput?.value) / 100);

    const updateStatus = (status) => {
        const element = form.querySelector('[data-price-status]');
        const warning = form.querySelector('[data-price-warning]');
        const styles = {
            menguntungkan: ['bg-emerald-100 text-emerald-800', 'Menguntungkan'],
            impas: ['bg-amber-100 text-amber-800', 'Impas'],
            merugikan: ['bg-rose-100 text-rose-700', 'Merugikan'],
        };
        const [className, label] = styles[status] ?? ['bg-slate-100 text-slate-600', 'Belum dihitung'];

        if (element) {
            element.className = `rounded-full px-3 py-1 text-[11px] font-bold ${className}`;
            element.textContent = label;
        }

        warning?.classList.toggle('hidden', status !== 'merugikan');
    };

    const renderAlternatives = (hpp) => {
        if (!alternatives) {
            return;
        }

        alternatives.replaceChildren(...[20, 30, 50].map((markup) => {
            const price = hpp * (1 + markup / 100);
            const button = document.createElement('button');

            button.type = 'button';
            button.dataset.alternativePrice = String(price);
            button.className = 'rounded-lg border border-emerald-200 bg-white px-3 py-2 text-[11px] font-bold text-emerald-800 hover:bg-emerald-50';
            button.textContent = `${markup}% · ${formatCurrency(price)}`;

            return button;
        }));
    };

    const calculate = () => {
        const quantity = Math.max(1, number(quantityInput?.value));
        const totalCost = materialTotal() + extraCostTotal();
        const hpp = totalCost / quantity;
        const recommended = recommendedPrice(hpp);
        const salePrice = selectedMethod() === 'otomatis'
            ? recommended
            : number(salePriceInput?.value);

        if (selectedMethod() === 'otomatis') {
            salePriceInput.value = String(recommended);
        }

        const profitPerUnit = salePrice - hpp;
        const margin = salePrice > 0 ? profitPerUnit / salePrice * 100 : 0;
        const markup = hpp > 0 ? profitPerUnit / hpp * 100 : (salePrice > 0 ? 100 : 0);
        const status = salePrice > hpp ? 'menguntungkan' : (salePrice < hpp ? 'merugikan' : 'impas');

        setText('[data-total-cost]', formatCurrency(totalCost));
        setText('[data-hpp]', formatCurrency(hpp));
        setText('[data-break-even]', formatCurrency(hpp));
        setText('[data-recommended-price]', formatCurrency(recommended));
        setText('[data-profit-unit]', formatCurrency(profitPerUnit));
        setText('[data-markup]', formatPercent(markup));
        setText('[data-margin]', formatPercent(margin));
        setText('[data-estimated-revenue]', formatCurrency(salePrice * quantity));
        setText('[data-total-profit]', formatCurrency(profitPerUnit * quantity));
        form.dataset.recommended = String(recommended);
        renderAlternatives(hpp);
        updateStatus(status);
    };

    const toggleMethod = () => {
        const isAutomatic = selectedMethod() === 'otomatis';

        automatic?.classList.toggle('hidden', !isAutomatic);
        targetMarkupInput?.toggleAttribute('disabled', !isAutomatic);
        salePriceInput?.toggleAttribute('readonly', isAutomatic);
        calculate();
    };

    const reindexMaterials = () => {
        form.querySelectorAll('[data-material-row]').forEach((row, index) => {
            row.querySelectorAll('input, select').forEach((field) => {
                field.name = field.name.replace(/bahan\[\d+\]/, `bahan[${index}]`);
            });
        });
    };

    form.addEventListener('input', calculate);
    form.addEventListener('change', (event) => {
        if (event.target.matches('[data-pricing-method]')) {
            toggleMethod();
        } else {
            calculate();
        }
    });

    form.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-material]');

        if (removeButton) {
            removeButton.closest('[data-material-row]')?.remove();
            reindexMaterials();
            calculate();
        }

        if (event.target.closest('[data-use-recommended]')) {
            salePriceInput.value = String(number(form.dataset.recommended));
            salePriceInput.dispatchEvent(new Event('input', { bubbles: true }));
        }

        const alternative = event.target.closest('[data-alternative-price]');

        if (alternative) {
            salePriceInput.value = String(number(alternative.dataset.alternativePrice));
            salePriceInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });

    form.querySelector('[data-add-material]')?.addEventListener('click', () => {
        const materials = form.querySelector('[data-materials]');
        const index = materials?.querySelectorAll('[data-material-row]').length ?? 0;

        if (!materials) {
            return;
        }

        materials.insertAdjacentHTML('beforeend', materialTemplate(index));
        calculate();
    });

    form.querySelector('[data-photo-input]')?.addEventListener('change', (event) => {
        const file = event.target.files?.[0];

        if (!file) {
            return;
        }

        const preview = form.querySelector('[data-photo-preview]');

        if (preview) {
            preview.innerHTML = `<img src="${URL.createObjectURL(file)}" alt="Preview foto produk" class="h-full w-full object-cover">`;
        }

        form.querySelector('[data-photo-remove]')?.classList.remove('hidden');
    });

    form.querySelector('[data-photo-remove]')?.addEventListener('click', () => {
        const photoInput = form.querySelector('[data-photo-input]');
        const preview = form.querySelector('[data-photo-preview]');

        if (photoInput) {
            photoInput.value = '';
        }

        if (preview) {
            preview.innerHTML = '<span class="text-emerald-500">Pilih foto</span>';
        }

        form.querySelector('[data-photo-remove]')?.classList.add('hidden');
    });

    toggleMethod();
};

const initializePricingForms = () => {
    document.querySelectorAll('[data-product-form]').forEach(initializeForm);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializePricingForms);
} else {
    initializePricingForms();
}
