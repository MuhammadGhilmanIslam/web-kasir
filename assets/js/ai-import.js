/* ══════════════════════════════════════════════
   M Mart — AI Import Modal JavaScript
   Full logic: upload, API call, preview, save
   ══════════════════════════════════════════════ */

(function () {
    'use strict';

    // ── State ──
    let currentStep = 1;
    let currentTab = 'image'; // 'image' | 'excel'
    let selectedFile = null;
    let extractedProducts = [];
    let selectedRows = new Set();

    // ── DOM References ──
    const overlay = document.getElementById('aiImportModal');
    const stepsEls = overlay.querySelectorAll('.step-item');
    const stepLines = overlay.querySelectorAll('.step-line');
    const stepContents = overlay.querySelectorAll('.step-content');

    // ══════════════════════════════════════
    // Modal Open / Close
    // ══════════════════════════════════════
    window.openAIImportModal = function () {
        resetModal();
        overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    };

    window.closeAIImportModal = function () {
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    };

    // Close on backdrop click
    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) closeAIImportModal();
    });

    // Close on Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay.classList.contains('active')) {
            closeAIImportModal();
        }
    });

    // ══════════════════════════════════════
    // Step Navigation
    // ══════════════════════════════════════
    function goToStep(step) {
        currentStep = step;

        // Update step indicator
        stepsEls.forEach(function (el, i) {
            el.classList.remove('active', 'done');
            if (i + 1 < step) el.classList.add('done');
            else if (i + 1 === step) el.classList.add('active');
        });

        stepLines.forEach(function (el, i) {
            el.classList.toggle('done', i + 1 < step);
        });

        // Show/hide step content
        stepContents.forEach(function (el) {
            el.style.display = 'none';
        });
        var target = document.getElementById('step' + step);
        if (target) target.style.display = 'block';
    }

    function resetModal() {
        currentStep = 1;
        currentTab = 'image';
        selectedFile = null;
        extractedProducts = [];
        selectedRows = new Set();
        goToStep(1);
        switchTab('image');
        hideFilePreview();
        document.getElementById('aiProcessBtn').disabled = true;
    }

    // ══════════════════════════════════════
    // Tab Switching
    // ══════════════════════════════════════
    window.switchTab = function (tab) {
        currentTab = tab;
        selectedFile = null;
        hideFilePreview();
        document.getElementById('aiProcessBtn').disabled = true;

        // Toggle tab buttons
        document.querySelectorAll('.tab-btn').forEach(function (btn) {
            btn.classList.toggle('active', btn.dataset.tab === tab);
        });

        // Toggle dropzone content
        document.getElementById('dropzoneImage').style.display = tab === 'image' ? 'block' : 'none';
        document.getElementById('dropzoneExcel').style.display = tab === 'excel' ? 'block' : 'none';
    };

    // ══════════════════════════════════════
    // File Handling (Drag & Drop + Browse)
    // ══════════════════════════════════════
    function setupDropzone(dropzoneId, inputId) {
        var dropzone = document.getElementById(dropzoneId);
        var input = document.getElementById(inputId);

        dropzone.addEventListener('dragover', function (e) {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });

        dropzone.addEventListener('dragleave', function () {
            dropzone.classList.remove('dragover');
        });

        dropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            if (e.dataTransfer.files.length > 0) {
                handleFile(e.dataTransfer.files[0]);
            }
        });

        dropzone.addEventListener('click', function () {
            input.click();
        });

        input.addEventListener('change', function () {
            if (input.files.length > 0) {
                handleFile(input.files[0]);
            }
        });
    }

    function handleFile(file) {
        // Validate based on current tab
        if (currentTab === 'image') {
            var allowedImg = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            if (!allowedImg.includes(file.type)) {
                alert('Format file tidak didukung. Gunakan JPG, PNG, WEBP, atau GIF.');
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                alert('Ukuran file melebihi 5MB.');
                return;
            }
        } else {
            var ext = file.name.split('.').pop().toLowerCase();
            if (!['xlsx', 'xls', 'csv'].includes(ext)) {
                alert('Format file tidak didukung. Gunakan XLSX, XLS, atau CSV.');
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran file melebihi 2MB.');
                return;
            }
        }

        selectedFile = file;
        showFilePreview(file);
        document.getElementById('aiProcessBtn').disabled = false;
    }

    function showFilePreview(file) {
        var preview = document.getElementById('filePreview');
        var thumbEl = document.getElementById('fileThumb');
        var nameEl = document.getElementById('fileName');
        var sizeEl = document.getElementById('fileSize');

        nameEl.textContent = file.name;
        sizeEl.textContent = formatFileSize(file.size);

        if (file.type.startsWith('image/')) {
            var reader = new FileReader();
            reader.onload = function (e) {
                thumbEl.innerHTML = '<img src="' + e.target.result + '" alt="Preview">';
            };
            reader.readAsDataURL(file);
        } else {
            thumbEl.innerHTML = '<i class="fas fa-file-excel"></i>';
        }

        preview.classList.add('visible');
    }

    function hideFilePreview() {
        var preview = document.getElementById('filePreview');
        preview.classList.remove('visible');
        // Reset file inputs
        document.getElementById('imageFileInput').value = '';
        document.getElementById('excelFileInput').value = '';
    }

    window.removeSelectedFile = function () {
        selectedFile = null;
        hideFilePreview();
        document.getElementById('aiProcessBtn').disabled = true;
    };

    function formatFileSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    // ══════════════════════════════════════
    // Process with AI (Step 1 → Step 2 → Step 3)
    // ══════════════════════════════════════
    window.processWithAI = function () {
        if (!selectedFile) return;

        // Go to loading state
        goToStep(2);

        var formData = new FormData();
        formData.append('type', currentTab);
        formData.append('file', selectedFile);

        fetch('../api/process-ai-import.php', {
            method: 'POST',
            body: formData
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.success && data.products && data.products.length > 0) {
                    extractedProducts = data.products;
                    renderPreviewTable();
                    goToStep(3);
                } else if (data.success && data.products && data.products.length === 0) {
                    alert('AI tidak menemukan data produk dari file yang diupload. Coba dengan file lain.');
                    goToStep(1);
                } else {
                    alert('Error: ' + (data.error || 'Gagal memproses file.'));
                    goToStep(1);
                }
            })
            .catch(function (err) {
                alert('Gagal menghubungi server: ' + err.message);
                goToStep(1);
            });
    };

    // ══════════════════════════════════════
    // Preview Table (Step 3)
    // ══════════════════════════════════════
    function renderPreviewTable() {
        selectedRows = new Set();
        var tbody = document.getElementById('previewTbody');
        tbody.innerHTML = '';

        var validCount = 0;
        var invalidCount = 0;

        extractedProducts.forEach(function (p, i) {
            var isValid = p.nama_produk && p.harga && p.harga > 0;
            var hasBarcode = !!p.barcode;

            if (isValid) {
                validCount++;
                selectedRows.add(i);
            } else {
                invalidCount++;
            }

            var statusBadge = '';
            if (!isValid) {
                statusBadge = '<span class="badge-valid invalid">❌ Tidak Valid</span>';
            } else if (!hasBarcode) {
                statusBadge = '<span class="badge-valid partial">⚠️ Tanpa Barcode</span>';
            } else {
                statusBadge = '<span class="badge-valid complete">✅ Lengkap</span>';
            }

            var tr = document.createElement('tr');
            if (!isValid) tr.classList.add('row-invalid');
            tr.dataset.index = i;

            tr.innerHTML =
                '<td><input type="checkbox" class="row-check" data-idx="' + i + '" ' +
                (isValid ? 'checked' : 'disabled') + '></td>' +
                '<td><span class="cell-editable" contenteditable="true" data-field="nama_produk">' +
                escHtml(p.nama_produk || '') + '</span></td>' +
                '<td><span class="cell-editable cell-price" contenteditable="true" data-field="harga">' +
                (p.harga || 0) + '</span></td>' +
                '<td><span class="cell-editable" contenteditable="true" data-field="barcode">' +
                escHtml(p.barcode || '') + '</span></td>' +
                '<td><span class="cell-editable" contenteditable="true" data-field="stok">' +
                (p.stok || 10) + '</span></td>' +
                '<td><span class="cell-editable" contenteditable="true" data-field="kategori">' +
                escHtml(p.kategori || 'Lainnya') + '</span></td>' +
                '<td><span class="cell-editable" contenteditable="true" data-field="deskripsi">' +
                escHtml(p.deskripsi || '') + '</span></td>' +
                '<td>' + statusBadge + '</td>';

            tbody.appendChild(tr);
        });

        // Update counter
        document.getElementById('previewTotal').textContent = extractedProducts.length;
        document.getElementById('previewValid').textContent = validCount;
        document.getElementById('previewInvalid').textContent = invalidCount;

        // Select all checkbox
        document.getElementById('selectAllCheck').checked = validCount > 0;
        document.getElementById('selectAllCheck').indeterminate = false;

        // Inline edit listeners
        tbody.querySelectorAll('.cell-editable').forEach(function (cell) {
            cell.addEventListener('blur', function () {
                var idx = parseInt(this.closest('tr').dataset.index);
                var field = this.dataset.field;
                var value = this.textContent.trim();

                if (field === 'harga' || field === 'stok' || field === 'stok_minimum') {
                    value = parseInt(value) || 0;
                }

                extractedProducts[idx][field] = value;
            });

            cell.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    this.blur();
                }
            });
        });

        // Checkbox listeners
        tbody.querySelectorAll('.row-check').forEach(function (cb) {
            cb.addEventListener('change', function () {
                var idx = parseInt(this.dataset.idx);
                if (this.checked) {
                    selectedRows.add(idx);
                } else {
                    selectedRows.delete(idx);
                }
                updateSelectAllState();
            });
        });
    }

    // Select All
    window.toggleSelectAll = function (checked) {
        document.querySelectorAll('.row-check:not(:disabled)').forEach(function (cb) {
            cb.checked = checked;
            var idx = parseInt(cb.dataset.idx);
            if (checked) selectedRows.add(idx);
            else selectedRows.delete(idx);
        });
    };

    function updateSelectAllState() {
        var allBoxes = document.querySelectorAll('.row-check:not(:disabled)');
        var checkedBoxes = document.querySelectorAll('.row-check:not(:disabled):checked');
        var selectAll = document.getElementById('selectAllCheck');

        if (checkedBoxes.length === 0) {
            selectAll.checked = false;
            selectAll.indeterminate = false;
        } else if (checkedBoxes.length === allBoxes.length) {
            selectAll.checked = true;
            selectAll.indeterminate = false;
        } else {
            selectAll.checked = false;
            selectAll.indeterminate = true;
        }
    }

    // ══════════════════════════════════════
    // Save Products (Step 3 → Step 4)
    // ══════════════════════════════════════
    window.saveAIProducts = function () {
        if (selectedRows.size === 0) {
            alert('Pilih setidaknya satu produk untuk disimpan.');
            return;
        }

        // Collect selected products with latest edited values
        var rows = document.querySelectorAll('#previewTbody tr');
        var productsToSave = [];

        selectedRows.forEach(function (idx) {
            var row = rows[idx];
            if (!row) return;

            var cells = row.querySelectorAll('.cell-editable');
            var product = {};
            cells.forEach(function (cell) {
                var field = cell.dataset.field;
                var val = cell.textContent.trim();
                if (field === 'harga' || field === 'stok' || field === 'stok_minimum') {
                    val = parseInt(val) || 0;
                }
                product[field] = val;
            });

            // Ensure required fields exist from extractedProducts
            product.stok_minimum = extractedProducts[idx].stok_minimum || 5;
            productsToSave.push(product);
        });

        // Disable save button
        var saveBtn = document.getElementById('saveBtn');
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';

        fetch('../api/save-ai-products.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ products: productsToSave })
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                showResult(data);
                goToStep(4);
            })
            .catch(function (err) {
                alert('Gagal menyimpan: ' + err.message);
                saveBtn.disabled = false;
                saveBtn.innerHTML = '<i class="fas fa-save"></i> Simpan Produk Terpilih';
            });
    };

    // ══════════════════════════════════════
    // Result State (Step 4)
    // ══════════════════════════════════════
    function showResult(data) {
        var resultDiv = document.getElementById('resultContent');
        var icon = data.saved > 0 ? '✅' : '⚠️';
        var title = data.saved > 0
            ? data.saved + ' produk berhasil ditambahkan!'
            : 'Tidak ada produk yang disimpan';

        var html = '<div class="result-icon">' + icon + '</div>' +
            '<h3>' + title + '</h3>' +
            '<p>' + (data.message || '') + '</p>';

        if (data.errors && data.errors.length > 0) {
            html += '<div class="result-errors"><h4>Detail Error:</h4><ul>';
            data.errors.forEach(function (err) {
                html += '<li>' + escHtml(err) + '</li>';
            });
            html += '</ul></div>';
        }

        html += '<button class="btn-done" onclick="finishAIImport()"><i class="fas fa-check"></i> Selesai</button>';

        resultDiv.innerHTML = html;
    }

    window.finishAIImport = function () {
        closeAIImportModal();
        // Refresh page to show new products
        window.location.reload();
    };

    // ── Utilities ──
    function escHtml(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    // ── Init Dropzones ──
    document.addEventListener('DOMContentLoaded', function () {
        setupDropzone('dropzoneImage', 'imageFileInput');
        setupDropzone('dropzoneExcel', 'excelFileInput');
    });

})();
