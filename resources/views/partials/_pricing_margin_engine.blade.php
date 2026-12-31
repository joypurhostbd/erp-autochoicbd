<script>
(function (global) {
    'use strict';

    const CONFIG = Object.freeze(@json(\App\Ship\Services\ProfitMarginCalculator::frontendConfig()));

    const POSITIVE_TONE_CLASSES = ['text-emerald-700', 'border-emerald-300', 'bg-emerald-50/40'];
    const NEGATIVE_TONE_CLASSES = ['text-rose-600', 'border-rose-300', 'bg-rose-50/40'];
    const NEUTRAL_TONE_CLASSES = ['text-gray-800', 'text-slate-800'];

    const SALES_PILL_BASE_CLASS = 'inline-flex items-center px-1.5 py-0.5 rounded-md text-2xs font-bold font-mono border';
    const SALES_PILL_POSITIVE_CLASS = 'bg-emerald-50 text-emerald-700 border-emerald-200/80';
    const SALES_PILL_NEGATIVE_CLASS = 'bg-rose-50 text-rose-700 border-rose-200/80';
    const SALES_PILL_ZERO_CLASS = 'bg-amber-50 text-amber-800 border-amber-200/80';

    function escapeHtmlAttr(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function normalizeZero(num) {
        return num === 0 ? 0 : num;
    }

    function round(value, decimals) {
        const num = Number(value);
        if (!Number.isFinite(num)) {
            return 0;
        }
        const sign = num < 0 ? -1 : 1;
        const abs = Math.abs(num);
        const absStr = String(abs);
        let roundedAbs;
        if (!/[eE]/.test(absStr)) {
            const shifted = Number(`${absStr}e+${decimals}`);
            roundedAbs = Number.isFinite(shifted)
                ? Number(`${Math.round(shifted)}e-${decimals}`)
                : Math.round(abs * Math.pow(10, decimals)) / Math.pow(10, decimals);
        } else {
            const factor = Math.pow(10, decimals);
            roundedAbs = Math.round(abs * factor * (1 + Number.EPSILON)) / factor;
        }
        return normalizeZero(sign * roundedAbs);
    }

    function parseNullableNumber(raw) {
        if (raw === null || raw === undefined) {
            return null;
        }
        if (typeof raw === 'string' && raw.trim() === '') {
            return null;
        }
        const num = Number(raw);
        return Number.isFinite(num) ? num : null;
    }

    function clampMargin(margin) {
        return Math.max(CONFIG.minProfitMargin, Math.min(CONFIG.maxProfitMargin, margin));
    }

    function clampDiscountRate(discountRate) {
        const parsed = parseNullableNumber(discountRate) ?? 0;
        return Math.max(CONFIG.minDiscountRate, Math.min(CONFIG.maxDiscountRate, parsed));
    }

    function formatInputValue(value, decimals) {
        const num = parseNullableNumber(value);
        if (num === null) {
            return '';
        }
        const rounded = round(num, decimals);
        return String(normalizeZero(rounded));
    }

    function calculateSellingPrice(unitCost, profitMargin) {
        const cost = parseNullableNumber(unitCost);
        const margin = parseNullableNumber(profitMargin);
        if (cost === null || cost <= 0 || margin === null) {
            return null;
        }
        const boundedMargin = clampMargin(margin);
        const rawSelling = cost * (1 + (boundedMargin / CONFIG.percentDivisor));
        return normalizeZero(Math.max(CONFIG.minSellingPrice, round(rawSelling, CONFIG.priceDecimals)));
    }

    function calculateProfitMargin(unitCost, sellingPrice) {
        const cost = parseNullableNumber(unitCost);
        const selling = parseNullableNumber(sellingPrice);
        if (cost === null || cost <= 0 || selling === null) {
            return null;
        }
        const rawMargin = ((selling - cost) / cost) * CONFIG.percentDivisor;
        return normalizeZero(clampMargin(round(rawMargin, CONFIG.marginDecimals)));
    }

    function calculateNetUnitPrice(unitPrice, discountRate) {
        const price = Math.max(CONFIG.minSellingPrice, parseNullableNumber(unitPrice) ?? 0);
        const boundedRate = clampDiscountRate(discountRate);
        const rawNet = price * (1 - (boundedRate / CONFIG.percentDivisor));
        return normalizeZero(Math.max(CONFIG.minSellingPrice, round(rawNet, CONFIG.priceDecimals)));
    }

    function calculateSalesLineProfit(unitCost, unitPrice, discountRate, quantity) {
        const qty = Math.max(0, parseNullableNumber(quantity) ?? 0);
        const cost = Math.max(0, parseNullableNumber(unitCost) ?? 0);
        const price = Math.max(CONFIG.minSellingPrice, parseNullableNumber(unitPrice) ?? 0);
        const boundedDisc = clampDiscountRate(discountRate);

        const grossTotal = round(qty * price, CONFIG.priceDecimals);
        const discountAmount = round((grossTotal * boundedDisc) / CONFIG.percentDivisor, CONFIG.priceDecimals);
        const netTotal = Math.max(0, round(grossTotal - discountAmount, CONFIG.priceDecimals));
        const totalCost = round(qty * cost, CONFIG.priceDecimals);
        const effectiveUnitPrice = calculateNetUnitPrice(price, boundedDisc);
        const totalProfit = normalizeZero(round(netTotal - totalCost, CONFIG.priceDecimals));
        const profitPerUnit = qty > 0 ? normalizeZero(round(totalProfit / qty, CONFIG.priceDecimals)) : normalizeZero(round(effectiveUnitPrice - cost, CONFIG.priceDecimals));
        const profitMarginPct = (cost > 0 && totalCost > 0) ? calculateProfitMargin(totalCost, netTotal) : null;

        return {
            effectiveUnitPrice,
            profitPerUnit,
            totalProfit,
            totalCost,
            netTotal,
            profitMarginPct,
        };
    }

    function resolveBadgeDisplay(marginPct) {
        const badgeDecimals = CONFIG.badgeDecimals;
        const roundedDisplay = normalizeZero(round(marginPct, badgeDecimals));
        const absFormatted = Math.abs(roundedDisplay).toFixed(badgeDecimals);
        const sign = roundedDisplay > 0 ? '+' : (roundedDisplay < 0 ? '-' : '');
        return {
            roundedDisplay,
            absFormatted,
            sign,
            label: `${sign}${absFormatted}%`,
        };
    }

    function renderSalesProfitCellHtml(metrics, currency) {
        if (!metrics || metrics.profitMarginPct === null) {
            return '<span class="text-2xs text-slate-400 font-mono" title="Unit cost not configured">&mdash;</span>';
        }

        const display = resolveBadgeDisplay(metrics.profitMarginPct);
        const safeCurrency = escapeHtmlAttr(currency || '');
        const profitSign = metrics.totalProfit > 0 ? '+' : (metrics.totalProfit < 0 ? '-' : '');
        const unitSign = metrics.profitPerUnit > 0 ? '+' : (metrics.profitPerUnit < 0 ? '-' : '');
        const tooltip = `Markup on cost: ${display.label} | Profit: ${profitSign}${Math.abs(metrics.totalProfit).toFixed(CONFIG.priceDecimals)} ${safeCurrency} (${unitSign}${Math.abs(metrics.profitPerUnit).toFixed(CONFIG.priceDecimals)}/unit)`;

        let toneClass = SALES_PILL_ZERO_CLASS;
        if (display.roundedDisplay > 0) {
            toneClass = SALES_PILL_POSITIVE_CLASS;
        } else if (display.roundedDisplay < 0) {
            toneClass = SALES_PILL_NEGATIVE_CLASS;
        }

        return `<span class="${SALES_PILL_BASE_CLASS} ${toneClass}" title="${tooltip}">${display.label}</span>`;
    }

    function hydrateLine(line, forceRecompute) {
        if (!line || typeof line !== 'object') {
            return line;
        }

        const shouldAutoDerive = Boolean(forceRecompute) || !line._pricing_hydrated;
        const cost = Math.max(0, parseNullableNumber(line.unit_cost) ?? 0);
        const selling = parseNullableNumber(line.selling_price);
        const margin = parseNullableNumber(line.profit_margin);

        line.unit_cost = cost;
        line.selling_price = selling !== null ? Math.max(CONFIG.minSellingPrice, selling) : null;
        line.profit_margin = margin !== null ? clampMargin(margin) : null;

        if (line.price_mode !== 'margin' && line.price_mode !== 'selling_price') {
            line.price_mode = (line.selling_price === null && line.profit_margin !== null)
                ? 'margin'
                : 'selling_price';
        }

        if (shouldAutoDerive) {
            if (line.price_mode === 'selling_price' && line.selling_price !== null && cost > 0) {
                line.profit_margin = calculateProfitMargin(cost, line.selling_price);
            } else if (line.price_mode === 'margin' && line.profit_margin !== null && line.selling_price === null && cost > 0) {
                line.selling_price = calculateSellingPrice(cost, line.profit_margin);
            } else if (line.profit_margin === null && line.selling_price !== null && cost > 0) {
                line.profit_margin = calculateProfitMargin(cost, line.selling_price);
            }
            line._pricing_hydrated = true;
        }

        return line;
    }

    function applyVariantSelection(line, variant) {
        if (!line || !variant) {
            return line;
        }

        const variantCost = parseNullableNumber(variant.cost);
        const variantPrice = parseNullableNumber(variant.price);
        const variantWholesale = parseNullableNumber(variant.wholesale_price);
        const variantMargin = parseNullableNumber(variant.profit_margin);

        line.unit_cost = variantCost !== null ? Math.max(0, variantCost) : 0;
        line.cost_price = line.unit_cost;
        line.selling_price = variantPrice !== null ? Math.max(CONFIG.minSellingPrice, variantPrice) : null;
        line.wholesale_selling_price = variantWholesale !== null ? Math.max(CONFIG.minSellingPrice, variantWholesale) : null;
        line.profit_margin = variantMargin !== null ? clampMargin(variantMargin) : null;
        line.price_mode = 'selling_price';
        line._pricing_hydrated = false;

        return hydrateLine(line, true);
    }

    function applyUnitCostChange(line, rawValue) {
        const parsedCost = parseNullableNumber(rawValue);
        line.unit_cost = Math.max(0, parsedCost !== null ? parsedCost : 0);

        if (line.price_mode === 'margin' && line.profit_margin !== null) {
            line.selling_price = calculateSellingPrice(line.unit_cost, line.profit_margin);
        } else if (line.selling_price !== null) {
            line.profit_margin = calculateProfitMargin(line.unit_cost, line.selling_price);
        }

        return line;
    }

    function applyProfitMarginChange(line, rawValue) {
        line.price_mode = 'margin';
        line._pricing_hydrated = true;
        const parsedMargin = parseNullableNumber(rawValue);

        if (parsedMargin === null) {
            line.profit_margin = null;
            return line;
        }

        line.profit_margin = clampMargin(parsedMargin);
        const cost = parseNullableNumber(line.unit_cost) ?? 0;
        if (cost > 0) {
            line.selling_price = calculateSellingPrice(cost, line.profit_margin);
        }

        return line;
    }

    function applySellingPriceChange(line, rawValue) {
        line.price_mode = 'selling_price';
        line._pricing_hydrated = true;
        const parsedSelling = parseNullableNumber(rawValue);

        if (parsedSelling === null) {
            line.selling_price = null;
            line.profit_margin = null;
            return line;
        }

        line.selling_price = Math.max(CONFIG.minSellingPrice, parsedSelling);
        line.profit_margin = calculateProfitMargin(line.unit_cost, line.selling_price);

        return line;
    }

    function resolveDisplayMargin(unitCost, sellingPrice, profitMargin) {
        const computed = calculateProfitMargin(unitCost, sellingPrice);
        if (computed !== null) {
            return computed;
        }
        return parseNullableNumber(profitMargin);
    }

    function renderMarginBadgeHtml(unitCost, sellingPrice, profitMargin) {
        const margin = resolveDisplayMargin(unitCost, sellingPrice, profitMargin);
        if (margin === null) {
            return '';
        }

        const display = resolveBadgeDisplay(margin);
        if (display.roundedDisplay > 0) {
            return `<span class="block text-[10px] font-bold text-emerald-600 mt-0.5" title="Profit Margin: +${margin.toFixed(CONFIG.marginDecimals)}%">+${display.absFormatted}% margin</span>`;
        }
        if (display.roundedDisplay < 0) {
            return `<span class="block text-[10px] font-bold text-rose-600 mt-0.5" title="Negative Margin: ${margin.toFixed(CONFIG.marginDecimals)}%">-${display.absFormatted}% loss</span>`;
        }
        return `<span class="block text-[10px] font-bold text-slate-500 mt-0.5" title="Break-even (0% margin)">${display.absFormatted}% break-even</span>`;
    }

    function getMarginInputToneClass(profitMargin) {
        const margin = parseNullableNumber(profitMargin);
        if (margin === null || margin === 0) {
            return '';
        }
        return margin > 0 ? POSITIVE_TONE_CLASSES.join(' ') : NEGATIVE_TONE_CLASSES.join(' ');
    }

    function applyToneClasses(inputEl, profitMargin) {
        if (!inputEl || !inputEl.classList) {
            return;
        }
        inputEl.classList.remove(...POSITIVE_TONE_CLASSES, ...NEGATIVE_TONE_CLASSES, ...NEUTRAL_TONE_CLASSES);
        const margin = parseNullableNumber(profitMargin);
        if (margin !== null && margin > 0) {
            inputEl.classList.add(...POSITIVE_TONE_CLASSES);
        } else if (margin !== null && margin < 0) {
            inputEl.classList.add(...NEGATIVE_TONE_CLASSES);
        } else {
            inputEl.classList.add('text-gray-800');
        }
    }

    function syncRowDom(rowEl, line, options) {
        if (!rowEl || !line) {
            return;
        }

        const opts = options || {};
        const activeField = opts.activeField || null;
        const marginInput = rowEl.querySelector('[data-field="profit_margin"]');
        const sellingInput = rowEl.querySelector('[data-field="selling_price"]');
        const badgeEl = rowEl.querySelector('[data-role="margin-badge"]');
        const totalEl = rowEl.querySelector('[data-role="line-total"]');

        if (marginInput && activeField !== 'profit_margin') {
            marginInput.value = formatInputValue(line.profit_margin, CONFIG.marginDecimals);
        }
        if (marginInput) {
            applyToneClasses(marginInput, line.profit_margin);
        }

        if (sellingInput && activeField !== 'selling_price') {
            sellingInput.value = formatInputValue(line.selling_price, CONFIG.priceDecimals);
        }

        if (badgeEl) {
            badgeEl.innerHTML = renderMarginBadgeHtml(line.unit_cost, line.selling_price, line.profit_margin);
        }

        if (totalEl && opts.lineTotalFormatted !== undefined && opts.lineTotalFormatted !== null) {
            totalEl.textContent = String(opts.lineTotalFormatted);
        }
    }

    const api = Object.freeze({
        CONFIG,
        round,
        parseNullableNumber,
        clampMargin,
        clampDiscountRate,
        formatInputValue,
        calculateSellingPrice,
        calculateProfitMargin,
        calculateNetUnitPrice,
        calculateSalesLineProfit,
        renderSalesProfitCellHtml,
        hydrateLine,
        applyVariantSelection,
        applyUnitCostChange,
        applyProfitMarginChange,
        applySellingPriceChange,
        renderMarginBadgeHtml,
        getMarginInputToneClass,
        syncRowDom,
    });

    global.PricingMarginEngine = api;
    global.PurchasePricingEngine = api;
})(window);
</script>
