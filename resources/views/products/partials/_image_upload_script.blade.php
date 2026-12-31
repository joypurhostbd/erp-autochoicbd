<script>
document.addEventListener('DOMContentLoaded', function () {
    const manager = document.getElementById('product_image_manager');
    if (!manager) return;

    const imageInput = document.getElementById('image');
    const imagePreviewContainer = document.getElementById('image_preview_container');
    const imagePreview = document.getElementById('image_preview');
    const previewFilename = document.getElementById('preview_filename');
    const previewFilesizeBadge = document.getElementById('preview_filesize_badge');
    const previewDimensionsBadge = document.getElementById('preview_dimensions_badge');
    const previewTargetBgBadge = document.getElementById('preview_target_bg_badge');
    const previewAiStatusBadge = document.getElementById('preview_ai_status_badge');
    const imagePreviewInfo = document.getElementById('image_preview_info');
    const clearImageBtn = document.getElementById('clear_image_btn');
    const statusContainer = document.getElementById('image_tier_status');
    const optInput = document.getElementById('optimize_with_credit');
    const aiInput = document.getElementById('use_ai_studio');
    const bgInput = document.getElementById('studio_background');
    const tokenInput = document.getElementById('ai_preview_token');
    const removeImageCheckbox = document.getElementById('remove_image');
    const fileChosenLabel = document.getElementById('file_chosen_label');
    const dropzone = document.getElementById('image_dropzone');

    const FREE_LIMIT_BYTES = 150 * 1024; // 150 KB
    const previewUrlEndpoint = manager.getAttribute('data-preview-url');
    const csrfToken = manager.getAttribute('data-csrf') || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const walletCountEl = document.getElementById('header_wallet_credits_count');

    let currentObjectUrl = null;
    let cachedMasterCutoutDataUrl = null;

    function getWalletBalance() {
        return parseInt(manager.getAttribute('data-wallet-balance') || '0', 10);
    }

    function setWalletBalance(newBal) {
        manager.setAttribute('data-wallet-balance', String(newBal));
        if (walletCountEl) {
            walletCountEl.textContent = String(newBal);
        }
        const badge = document.getElementById('header_wallet_credits_badge');
        if (badge) {
            if (newBal > 0) {
                badge.className = 'inline-flex items-center px-2 py-0.5 rounded-full font-bold bg-violet-100 text-violet-800';
            } else {
                badge.className = 'inline-flex items-center px-2 py-0.5 rounded-full font-bold bg-rose-100 text-rose-700';
            }
        }
    }

    function formatBytes(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    // Off-screen canvas compositor for 0ms client-side background switching
    function compositeCutoutOntoCanvas(imgSrc, bgColor, callback) {
        const img = new Image();
        img.onload = function () {
            const canvas = document.createElement('canvas');
            canvas.width = this.naturalWidth || 600;
            canvas.height = this.naturalHeight || 600;
            const ctx = canvas.getContext('2d');
            if (bgColor) {
                ctx.fillStyle = bgColor;
                ctx.fillRect(0, 0, canvas.width, canvas.height);
            }
            ctx.drawImage(this, 0, 0);
            try {
                const dataUrl = canvas.toDataURL('image/webp', 0.9);
                callback(dataUrl);
            } catch (e) {
                callback(canvas.toDataURL('image/png'));
            }
        };
        img.src = imgSrc;
    }

    function highlightStudioBgButtons(container, selectedBg) {
        if (!container) return;
        container.querySelectorAll('[data-studio-bg]').forEach(function (btn) {
            const bgVal = btn.getAttribute('data-studio-bg');
            if (bgVal === selectedBg) {
                btn.style.backgroundColor = '#0f172a';
                btn.style.color = '#ffffff';
                btn.style.borderColor = '#0f172a';
            } else {
                btn.style.backgroundColor = '#ffffff';
                btn.style.color = '#334155';
                btn.style.borderColor = '#cbd5e1';
            }
        });
    }

    function updateBackgroundVisualState(activeBg) {
        if (!bgInput) return;
        bgInput.value = activeBg;

        const isAiActive = aiInput && aiInput.value === '1';

        if (previewTargetBgBadge) {
            if (isAiActive) {
                previewTargetBgBadge.style.display = 'inline-block';
                if (activeBg === 'white') {
                    previewTargetBgBadge.textContent = 'Target: ⚪ Studio White';
                    previewTargetBgBadge.className = 'px-2 py-0.5 rounded-full text-3xs font-bold font-mono bg-slate-200 text-slate-800';
                } else if (activeBg === 'black') {
                    previewTargetBgBadge.textContent = 'Target: ⚫ Studio Black';
                    previewTargetBgBadge.className = 'px-2 py-0.5 rounded-full text-3xs font-bold font-mono bg-slate-950 text-white border border-slate-700';
                } else {
                    previewTargetBgBadge.textContent = 'Target: 🏁 Transparent';
                    previewTargetBgBadge.className = 'px-2 py-0.5 rounded-full text-3xs font-bold font-mono bg-amber-100 text-amber-900 border border-amber-300';
                }
            } else {
                previewTargetBgBadge.style.display = 'none';
            }
        }

        if (imagePreview) {
            if (cachedMasterCutoutDataUrl) {
                if (activeBg === 'white') {
                    compositeCutoutOntoCanvas(cachedMasterCutoutDataUrl, '#ffffff', function (dataUrl) {
                        imagePreview.src = dataUrl;
                        imagePreview.classList.remove('transparency-checkerboard');
                    });
                } else if (activeBg === 'black') {
                    compositeCutoutOntoCanvas(cachedMasterCutoutDataUrl, '#000000', function (dataUrl) {
                        imagePreview.src = dataUrl;
                        imagePreview.classList.remove('transparency-checkerboard');
                    });
                } else {
                    imagePreview.src = cachedMasterCutoutDataUrl;
                    imagePreview.classList.add('transparency-checkerboard');
                }
            } else {
                if (activeBg === 'transparent' && isAiActive) {
                    imagePreview.classList.add('transparency-checkerboard');
                } else {
                    imagePreview.classList.remove('transparency-checkerboard');
                }
            }
        }
    }

    function triggerAiPreviewRequest(btnEl) {
        const file = imageInput.files && imageInput.files[0];
        if (!file) {
            alert('Please choose an image file first.');
            return;
        }

        const currentBal = getWalletBalance();
        if (currentBal < 1) {
            alert('Insufficient Image Wallet balance (0 credits). Please recharge credits to preview AI background removal.');
            return;
        }

        if (!previewUrlEndpoint) {
            alert('AI Preview endpoint is not available.');
            return;
        }

        const originalHtml = btnEl.innerHTML;
        btnEl.disabled = true;
        btnEl.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Removing BG (~1-2s)...';

        const formData = new FormData();
        formData.append('image', file);
        formData.append('studio_background', bgInput.value || 'white');

        fetch(previewUrlEndpoint, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: formData,
        })
        .then(async function (res) {
            if (!res.ok) {
                const errData = await res.json().catch(() => ({}));
                const fallbackMsg = res.status === 403
                    ? 'Permission denied. You do not have permission to use AI image background removal.'
                    : (res.status === 413
                        ? 'Image file is too large to upload. Please choose a smaller image (under 10MB).'
                        : 'AI Background Removal service encountered an error. Please verify Central API connection or recharge Image Wallet.');
                throw new Error(errData.message && errData.message !== 'Server Error' ? errData.message : fallbackMsg);
            }
            return res.json();
        })
        .then(function (data) {
            if (data.preview_token) {
                if (tokenInput) tokenInput.value = data.preview_token;
                cachedMasterCutoutDataUrl = data.master_url || data.preview_url;

                if (data.remaining_credits !== undefined) {
                    setWalletBalance(data.remaining_credits);
                }

                if (previewAiStatusBadge) {
                    previewAiStatusBadge.style.display = 'inline-block';
                }

                updateBackgroundVisualState(bgInput.value || 'white');

                btnEl.disabled = false;
                btnEl.innerHTML = '<i class="fas fa-check mr-1 text-emerald-300"></i> Cutout Ready';
                btnEl.classList.remove('bg-violet-600', 'hover:bg-violet-700');
                btnEl.classList.add('bg-emerald-700', 'hover:bg-emerald-800');
            } else if (data.message) {
                alert(data.message);
                btnEl.disabled = false;
                btnEl.innerHTML = originalHtml;
            }
        })
        .catch(function (err) {
            alert(err.message || 'Failed to process AI background removal. Please check your connection or recharge wallet.');
            btnEl.disabled = false;
            btnEl.innerHTML = originalHtml;
        });
    }

    function renderFreeTier(file, dimensions) {
        statusContainer.style.display = 'block';
        statusContainer.className = 'rounded-xl p-2.5 border bg-emerald-50/90 border-emerald-300 text-emerald-950 shadow-2xs';
        const currentBg = bgInput.value || 'white';
        statusContainer.innerHTML = `
            <div class="flex items-center justify-between gap-2 flex-wrap text-xs">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-3xs font-bold bg-emerald-600 text-white">Free Upload</span>
                    <span class="font-bold text-emerald-950">${formatBytes(file.size)}</span>
                    ${dimensions ? `<span class="text-3xs text-emerald-800 font-mono">(${dimensions.width} &times; ${dimensions.height})</span>` : ''}
                </div>
                <button type="button" id="btn_toggle_ai_free" class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-lg border border-emerald-300 bg-white hover:bg-emerald-100 text-emerald-900 text-3xs font-bold shadow-2xs transition-all cursor-pointer">
                    <i class="fas fa-wand-magic-sparkles mr-1 text-violet-600"></i> AI Studio (1 Credit)
                </button>
            </div>
            <div id="ai_free_options" style="display: none;" class="mt-2.5 pt-2.5 border-t border-emerald-200 text-xs space-y-2">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div class="flex items-center gap-1.5 flex-wrap" id="ai_free_bg_group">
                        <span class="text-3xs font-bold uppercase tracking-wider text-emerald-900">Background:</span>
                        <button type="button" id="btn_free_bg_white" data-studio-bg="white" class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer transition-all border" style="${currentBg === 'white' ? 'background-color: #0f172a; color: #ffffff; border-color: #0f172a;' : 'background-color: #ffffff; color: #1e293b; border-color: #cbd5e1;'}">⚪ Studio White</button>
                        <button type="button" id="btn_free_bg_black" data-studio-bg="black" class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer transition-all border" style="${currentBg === 'black' ? 'background-color: #0f172a; color: #ffffff; border-color: #0f172a;' : 'background-color: #ffffff; color: #1e293b; border-color: #cbd5e1;'}">⚫ Studio Black</button>
                        <button type="button" id="btn_free_bg_transparent" data-studio-bg="transparent" class="px-2.5 py-1 rounded-lg text-xs font-bold cursor-pointer transition-all border" style="${currentBg === 'transparent' ? 'background-color: #0f172a; color: #ffffff; border-color: #0f172a;' : 'background-color: #ffffff; color: #1e293b; border-color: #cbd5e1;'}">🏁 Transparent</button>
                    </div>
                    <button type="button" id="btn_preview_cutout_free" class="inline-flex items-center px-2.5 py-1 rounded-lg bg-violet-600 hover:bg-violet-700 text-white text-3xs font-bold shadow-2xs transition-all cursor-pointer">
                        <i class="fas fa-eye mr-1"></i> Preview Cutout (1 Credit)
                    </button>
                </div>
                <p class="text-3xs text-emerald-900 flex items-center gap-1">
                    <i class="fas fa-info-circle text-violet-600"></i>
                    <span>AI background isolation will be applied when you save (1 credit), or click Preview Cutout to inspect now.</span>
                </p>
            </div>
        `;

        const btnAi = document.getElementById('btn_toggle_ai_free');
        const aiOptions = document.getElementById('ai_free_options');
        const btnCutout = document.getElementById('btn_preview_cutout_free');
        const freeBgGroup = document.getElementById('ai_free_bg_group');
        const btnWhite = document.getElementById('btn_free_bg_white');
        const btnTrans = document.getElementById('btn_free_bg_transparent');

        if (btnAi && aiOptions) {
            btnAi.addEventListener('click', function () {
                const isAi = aiInput.value === '1';
                if (isAi) {
                    aiInput.value = '0';
                    optInput.value = '0';
                    btnAi.innerHTML = '<i class="fas fa-wand-magic-sparkles mr-1 text-violet-600"></i> AI Studio (1 Credit)';
                    btnAi.style.backgroundColor = '#ffffff';
                    btnAi.style.color = '#065f46';
                    aiOptions.style.display = 'none';
                    updateBackgroundVisualState('white');
                } else {
                    if (getWalletBalance() <= 0) {
                        alert('Insufficient Image Wallet balance (0 credits). Please recharge credits to use AI Studio.');
                        return;
                    }
                    aiInput.value = '1';
                    optInput.value = '0';
                    btnAi.innerHTML = '<i class="fas fa-check mr-1 text-white"></i> AI Studio Active';
                    btnAi.style.backgroundColor = '#7c3aed';
                    btnAi.style.color = '#ffffff';
                    aiOptions.style.display = 'block';
                    updateBackgroundVisualState(bgInput.value || 'white');
                }
            });

            if (freeBgGroup) {
                freeBgGroup.querySelectorAll('[data-studio-bg]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        const bgType = this.getAttribute('data-studio-bg');
                        highlightStudioBgButtons(freeBgGroup, bgType);
                        updateBackgroundVisualState(bgType);
                    });
                });
            }
        }

        if (btnCutout) {
            btnCutout.addEventListener('click', function () {
                triggerAiPreviewRequest(this);
            });
        }
    }

    function renderGatedTier(file, dimensions) {
        statusContainer.style.display = 'block';
        statusContainer.className = 'rounded-xl p-3 border-2 bg-gradient-to-br from-amber-50/90 via-white to-orange-50/90 border-amber-300 shadow-2xs text-slate-800';

        const hasCredits = getWalletBalance() > 0;
        const currentBg = bgInput.value || 'white';
        const isOptSelected = optInput.value === '1' || (hasCredits && aiInput.value !== '1');
        const isAiSelected = aiInput.value === '1';

        statusContainer.innerHTML = `
            <div class="space-y-2.5">
                <!-- Compact Header -->
                <div class="flex items-center justify-between gap-2 flex-wrap text-xs">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-3xs font-bold bg-amber-500 text-white">Large Image</span>
                        <span class="text-xs font-bold text-amber-950">${formatBytes(file.size)} &gt; 150 KB</span>
                        ${dimensions ? `<span class="text-3xs text-amber-800 font-mono">(${dimensions.width} &times; ${dimensions.height})</span>` : ''}
                    </div>
                    <span class="text-3xs font-bold text-amber-900 bg-amber-100 px-2 py-0.5 rounded-md">1 Credit</span>
                </div>

                ${!hasCredits ? `
                    <div class="p-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center justify-between flex-wrap gap-2">
                        <span class="flex items-center gap-1.5 text-2xs">
                            <i class="fas fa-circle-exclamation text-rose-600"></i>
                            Wallet has 0 credits. Recharge or choose &le; 150 KB.
                        </span>
                        <a href="{{ route('settings.image-wallet.index') }}" target="_blank" class="px-2.5 py-0.5 rounded bg-rose-600 text-white text-3xs font-bold shadow-2xs hover:bg-rose-700">Recharge &rarr;</a>
                    </div>
                ` : ''}

                <!-- Option Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <!-- Option 1: Auto-Optimize -->
                    <div id="card_opt" class="p-2.5 rounded-xl border-2 cursor-pointer transition-all ${isOptSelected ? 'border-indigo-600 bg-indigo-50/80 shadow-2xs ring-1 ring-indigo-500/20' : 'border-slate-200 bg-white hover:border-indigo-300'}">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-xs text-indigo-950 flex items-center gap-1.5">
                                <span>⚡</span> <span>Auto-Optimize</span>
                            </span>
                            <span id="opt_check" class="${isOptSelected ? 'inline-flex' : 'hidden'} w-3.5 h-3.5 rounded-full bg-indigo-600 text-white items-center justify-center text-3xs font-bold">✓</span>
                        </div>
                        <p class="text-3xs text-slate-500 mt-1">Aspect Ratio &bull; Max 1200px &bull; WebP (~100 KB)</p>
                    </div>

                    <!-- Option 2: AI Studio Finish -->
                    <div id="card_ai" class="p-2.5 rounded-xl border-2 cursor-pointer transition-all ${isAiSelected ? 'border-purple-600 bg-purple-50/80 shadow-2xs ring-1 ring-purple-500/20' : 'border-slate-200 bg-white hover:border-purple-300'}">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-xs text-purple-950 flex items-center gap-1.5">
                                <span>✨</span> <span>AI Studio Finish</span>
                            </span>
                            <span id="ai_check" class="${isAiSelected ? 'inline-flex' : 'hidden'} w-3.5 h-3.5 rounded-full bg-purple-600 text-white items-center justify-center text-3xs font-bold">✓</span>
                        </div>
                        <p class="text-3xs text-slate-500 mt-1">Remove BG &bull; Studio White / Transparent</p>
                    </div>
                </div>

                <!-- AI Background Selector -->
                <div id="ai_bg_selector" style="display: ${isAiSelected ? 'block' : 'none'};" class="p-2.5 rounded-xl bg-white border border-purple-200 text-xs shadow-2xs space-y-2">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-1.5 flex-wrap" id="ai_gated_bg_group">
                            <span class="text-3xs font-bold uppercase tracking-wider text-purple-950">AI Background:</span>
                            <button type="button" id="btn_bg_white" data-studio-bg="white" 
                                    class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer border"
                                    style="${currentBg === 'white' ? 'background-color: #0f172a; color: #ffffff; border-color: #0f172a;' : 'background-color: #ffffff; color: #334155; border-color: #cbd5e1;'}">
                                <span class="w-2.5 h-2.5 rounded-full border border-slate-300 bg-white shadow-2xs inline-block"></span>
                                <span>Studio White</span>
                            </button>
                            <button type="button" id="btn_bg_black" data-studio-bg="black" 
                                    class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer border"
                                    style="${currentBg === 'black' ? 'background-color: #0f172a; color: #ffffff; border-color: #0f172a;' : 'background-color: #ffffff; color: #334155; border-color: #cbd5e1;'}">
                                <span class="w-2.5 h-2.5 rounded-full border border-slate-700 bg-slate-950 shadow-2xs inline-block"></span>
                                <span>Studio Black</span>
                            </button>
                            <button type="button" id="btn_bg_transparent" data-studio-bg="transparent" 
                                    class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer border"
                                    style="${currentBg === 'transparent' ? 'background-color: #0f172a; color: #ffffff; border-color: #0f172a;' : 'background-color: #ffffff; color: #334155; border-color: #cbd5e1;'}">
                                <i class="fas fa-border-all ${currentBg === 'transparent' ? 'text-amber-400' : 'text-slate-400'} text-3xs"></i>
                                <span>Transparent</span>
                            </button>
                        </div>
                        <button type="button" id="btn_preview_cutout_gated" class="inline-flex items-center px-2.5 py-1 rounded-lg bg-violet-600 hover:bg-violet-700 text-white text-3xs font-bold shadow-2xs transition-all cursor-pointer">
                            <i class="fas fa-eye mr-1"></i> Preview Cutout (1 Credit)
                        </button>
                    </div>
                    <p class="text-3xs text-purple-900 flex items-center gap-1">
                        <i class="fas fa-info-circle text-violet-600"></i>
                        <span>AI background isolation will be applied when you save (1 credit), or click Preview Cutout to inspect now.</span>
                    </p>
                </div>

                <div class="flex items-center justify-between pt-1.5 border-t border-amber-200/70 text-3xs text-slate-500 flex-wrap gap-2">
                    <span><i class="fas fa-info-circle text-amber-500 mr-1"></i>1 credit deducted on save</span>
                    <button type="button" id="btn_cancel_large_image" class="text-rose-600 hover:text-rose-800 font-semibold cursor-pointer hover:underline">
                        ↺ Choose &le; 150 KB for free
                    </button>
                </div>
            </div>
        `;

        if (hasCredits && optInput.value !== '1' && aiInput.value !== '1') {
            optInput.value = '1';
            aiInput.value = '0';
        }

        const cardOpt = document.getElementById('card_opt');
        const cardAi = document.getElementById('card_ai');
        const optCheck = document.getElementById('opt_check');
        const aiCheck = document.getElementById('ai_check');
        const bgSelector = document.getElementById('ai_bg_selector');
        const gatedBgGroup = document.getElementById('ai_gated_bg_group');
        const btnBgWhite = document.getElementById('btn_bg_white');
        const btnBgTrans = document.getElementById('btn_bg_transparent');
        const btnCancel = document.getElementById('btn_cancel_large_image');
        const btnCutoutGated = document.getElementById('btn_preview_cutout_gated');

        if (cardOpt) {
            cardOpt.addEventListener('click', function () {
                if (!hasCredits) {
                    alert('You need at least 1 image credit. Please recharge your wallet or pick an image under 150 KB.');
                    return;
                }
                optInput.value = '1';
                aiInput.value = '0';
                cardOpt.className = 'p-2.5 rounded-xl border-2 cursor-pointer transition-all border-indigo-600 bg-indigo-50/80 shadow-2xs ring-1 ring-indigo-500/20';
                if (cardAi) cardAi.className = 'p-2.5 rounded-xl border-2 cursor-pointer transition-all border-slate-200 bg-white hover:border-purple-300';
                if (optCheck) optCheck.className = 'inline-flex w-3.5 h-3.5 rounded-full bg-indigo-600 text-white items-center justify-center text-3xs font-bold';
                if (aiCheck) aiCheck.className = 'hidden';
                if (bgSelector) bgSelector.style.display = 'none';
                updateBackgroundVisualState('white');
            });
        }

        if (cardAi) {
            cardAi.addEventListener('click', function () {
                if (!hasCredits) {
                    alert('You need at least 1 image credit. Please recharge your wallet or pick an image under 150 KB.');
                    return;
                }
                optInput.value = '0';
                aiInput.value = '1';
                cardAi.className = 'p-2.5 rounded-xl border-2 cursor-pointer transition-all border-purple-600 bg-purple-50/80 shadow-2xs ring-1 ring-purple-500/20';
                if (cardOpt) cardOpt.className = 'p-2.5 rounded-xl border-2 cursor-pointer transition-all border-slate-200 bg-white hover:border-indigo-300';
                if (aiCheck) aiCheck.className = 'inline-flex w-3.5 h-3.5 rounded-full bg-purple-600 text-white items-center justify-center text-3xs font-bold';
                if (optCheck) optCheck.className = 'hidden';
                if (bgSelector) bgSelector.style.display = 'block';
                updateBackgroundVisualState(bgInput.value || 'white');
            });
        }

        if (gatedBgGroup) {
            gatedBgGroup.querySelectorAll('[data-studio-bg]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const bgType = this.getAttribute('data-studio-bg');
                    highlightStudioBgButtons(gatedBgGroup, bgType);
                    updateBackgroundVisualState(bgType);
                });
            });
        }

        if (btnCutoutGated) {
            btnCutoutGated.addEventListener('click', function () {
                triggerAiPreviewRequest(this);
            });
        }

        if (btnCancel) {
            btnCancel.addEventListener('click', function () {
                resetImage();
            });
        }
    }

    function resetImage() {
        if (currentObjectUrl) {
            try { URL.revokeObjectURL(currentObjectUrl); } catch (e) {}
            currentObjectUrl = null;
        }
        cachedMasterCutoutDataUrl = null;
        imageInput.value = '';
        if (fileChosenLabel) {
            fileChosenLabel.textContent = 'No file chosen (or drop image here)';
            fileChosenLabel.classList.remove('text-indigo-900', 'font-semibold');
            fileChosenLabel.classList.add('text-slate-500');
        }
        if (imagePreviewContainer) imagePreviewContainer.style.display = 'none';
        if (imagePreview) {
            imagePreview.src = '';
            imagePreview.classList.remove('transparency-checkerboard');
        }
        if (previewFilename) previewFilename.textContent = '';
        if (previewFilesizeBadge) previewFilesizeBadge.textContent = '';
        if (previewDimensionsBadge) {
            previewDimensionsBadge.textContent = '';
            previewDimensionsBadge.style.display = 'none';
        }
        if (previewTargetBgBadge) {
            previewTargetBgBadge.textContent = '';
            previewTargetBgBadge.style.display = 'none';
        }
        if (previewAiStatusBadge) {
            previewAiStatusBadge.style.display = 'none';
        }
        if (imagePreviewInfo) imagePreviewInfo.textContent = '';
        if (statusContainer) {
            statusContainer.style.display = 'none';
            statusContainer.innerHTML = '';
        }
        optInput.value = '0';
        aiInput.value = '0';
        bgInput.value = 'white';
        if (tokenInput) tokenInput.value = '';
    }

    imageInput.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) {
            resetImage();
            return;
        }

        cachedMasterCutoutDataUrl = null;
        if (tokenInput) tokenInput.value = '';
        if (previewAiStatusBadge) previewAiStatusBadge.style.display = 'none';

        if (fileChosenLabel) {
            fileChosenLabel.textContent = `${file.name} (${formatBytes(file.size)})`;
            fileChosenLabel.classList.remove('text-slate-500');
            fileChosenLabel.classList.add('text-indigo-900', 'font-semibold');
        }

        if (file.size > 10 * 1024 * 1024) {
            alert('Selected image exceeds the 10MB maximum file size limit.');
            resetImage();
            return;
        }

        if (currentObjectUrl) {
            try { URL.revokeObjectURL(currentObjectUrl); } catch (e) {}
            currentObjectUrl = null;
        }

        if (removeImageCheckbox) {
            removeImageCheckbox.checked = false;
        }

        function applyImageToPreview(srcUrl, dims) {
            if (imagePreview) imagePreview.src = srcUrl;
            if (previewFilename) previewFilename.textContent = file.name;
            if (previewFilesizeBadge) previewFilesizeBadge.textContent = formatBytes(file.size);
            if (dims && previewDimensionsBadge) {
                previewDimensionsBadge.textContent = `${dims.width} \u00d7 ${dims.height} px`;
                previewDimensionsBadge.style.display = 'inline-block';
            } else if (previewDimensionsBadge) {
                previewDimensionsBadge.style.display = 'none';
            }
            if (imagePreviewInfo) {
                imagePreviewInfo.textContent = dims
                    ? `${file.name} \u2022 ${formatBytes(file.size)} \u2022 ${dims.width}\u00d7${dims.height}px`
                    : `${file.name} \u2022 ${formatBytes(file.size)}`;
            }
            if (imagePreviewContainer) imagePreviewContainer.style.display = 'block';

            if (file.size <= FREE_LIMIT_BYTES) {
                optInput.value = '0';
                aiInput.value = '0';
                renderFreeTier(file, dims);
            } else {
                renderGatedTier(file, dims);
            }

            updateBackgroundVisualState(bgInput.value || 'white');
        }

        let blobUrl = null;
        try {
            blobUrl = URL.createObjectURL(file);
            currentObjectUrl = blobUrl;
        } catch (e) {
            blobUrl = null;
        }

        const img = new Image();
        let loaded = false;

        img.onload = function () {
            loaded = true;
            const dims = { width: this.naturalWidth, height: this.naturalHeight };
            applyImageToPreview(blobUrl || this.src, dims);
        };

        img.onerror = function () {
            if (loaded) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                const dataUrl = e.target.result;
                const fallbackImg = new Image();
                fallbackImg.onload = function () {
                    const dims = { width: this.naturalWidth, height: this.naturalHeight };
                    applyImageToPreview(dataUrl, dims);
                };
                fallbackImg.onerror = function () {
                    applyImageToPreview(dataUrl, null);
                };
                fallbackImg.src = dataUrl;
            };
            reader.onerror = function () {
                applyImageToPreview(blobUrl || '', null);
            };
            reader.readAsDataURL(file);
        };

        if (blobUrl) {
            img.src = blobUrl;
        } else {
            img.onerror();
        }
    });

    if (clearImageBtn) {
        clearImageBtn.addEventListener('click', function () {
            resetImage();
        });
    }

    if (dropzone) {
        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('border-indigo-500', 'bg-indigo-50/60');
            });
        });
        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('border-indigo-500', 'bg-indigo-50/60');
            });
        });
        dropzone.addEventListener('drop', function (e) {
            const dt = e.dataTransfer;
            const files = dt && dt.files;
            if (files && files.length > 0) {
                imageInput.files = files;
                const changeEvent = new Event('change');
                imageInput.dispatchEvent(changeEvent);
            }
        });
    }

    // Intercept form submit if image > 150 KB and neither option opted in
    const form = manager.closest('form');
    if (form) {
        form.addEventListener('submit', function (e) {
            const file = imageInput.files && imageInput.files[0];
            if (file && file.size > FREE_LIMIT_BYTES) {
                const isOptIn = optInput.value === '1' || aiInput.value === '1';
                if (!isOptIn) {
                    e.preventDefault();
                    statusContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    alert(`The selected image is ${formatBytes(file.size)}, which exceeds the 150 KB free limit.\n\nPlease select Auto-Optimize (1 credit), AI Studio Finish (1 credit), or upload an image under 150 KB.`);
                    return false;
                }
            }
        });
    }
});
</script>
