
// Aktifkan JavaScript
document.documentElement.classList.add("js");

// Loading Screen
const loadingStart = performance.now();
const minimumLoading = 500;

const navigation =
    performance.getEntriesByType("navigation")[0];

const isReload =
    navigation?.type === "reload";

const reducedMotion = window.matchMedia(
    "(prefers-reduced-motion: reduce)"
).matches;

// Reset scroll saat refresh
if (isReload && "scrollRestoration" in history) {

    history.scrollRestoration = "manual";

}

// Menutup loading screen
window.addEventListener("load", function () {

    const elapsed =
        performance.now() - loadingStart;

    const remaining = reducedMotion
        ? 0
        : Math.max(0, minimumLoading - elapsed);

    setTimeout(function () {

        document.documentElement.classList.add(
            "page-loaded"
        );

        if (isReload) {

            window.scrollTo(0, 0);

        }

        setTimeout(function () {

            document.getElementById(
                "loading-screen"
            ).hidden = true;

        }, reducedMotion ? 0 : 250);

    }, remaining);

});

// Inisialisasi dashboard
document.addEventListener("DOMContentLoaded", function () {

    const $ = id => document.getElementById(id);

    // Modal perangkat
    const deviceDialog = $("device-dialog");
    const deviceForm = $("device-form");
    const deviceTitle = $("device-title");
    const saveDevice = $("save-device");

    // Device Card
    const deviceCard = $("device-card");
    const normalActions = $("normal-actions");
    const selectionBar = $("selection-bar");

    // Selection perangkat
    const deviceChecks = Array.from(
        document.querySelectorAll(".device-check")
    );

    const selectAll = $("select-all");

    // Import dan Export
    const importPopup = $("import-popup");
    const exportPopup = $("export-popup");
    const exportForm = $("export-form");

    // Bulk Delete
    const bulkForm = $("bulk-form");
    const bulkPopup = $("bulk-popup");

    // Upload CSV
    const uploadForm = $("upload-form");
    const csvFile = uploadForm.elements["csv_file"];
    const uploadError = $("upload-error");

    const uploadButton = uploadForm.querySelector(
        "button[type='submit']"
    );

    // Preview Import
    const previewDialog = $("preview-dialog");
    const previewBody = $("preview-body");
    const previewAll = $("preview-all");
    const commitForm = $("commit-form");
    const commitButton = $("commit-button");

    let previewChecks = [];
    let previewRequest = null;

    // Menutup seluruh popup
    function closePopups() {

        document.querySelectorAll(
            "[popover]:popover-open"
        ).forEach(function (popup) {

            popup.hidePopover();

        });

    }

    // Membuka modal tambah dan edit
    function openDevice(button = null) {

        if (getSelectedDevices().length > 0) {

            return;

        }

        closePopups();

        deviceForm.reset();

        delete deviceForm.dataset.submitting;

        saveDevice.disabled = false;

        const isEdit = button !== null;

        deviceForm.elements["action"].value =
            isEdit ? "update" : "create";

        deviceForm.elements["id"].value =
            isEdit ? button.dataset.id : "";

        // Informasi perangkat
        const fields = [
            "hostname",
            "ip_address",
            "vendor",
            "location"
        ];

        fields.forEach(function (field) {

            deviceForm.elements[field].value =
                isEdit
                    ? button.getAttribute("data-" + field)
                    : "";

        });

        // Judul modal
        deviceTitle.textContent = isEdit
            ? "Edit Perangkat"
            : "Tambah Perangkat";

        // Tombol simpan
        saveDevice.textContent = isEdit
            ? "Simpan Perubahan"
            : "Simpan Perangkat";

        deviceDialog.showModal();

    }

    // Tambah perangkat
    $("toggle-device").addEventListener(
        "click",
        function () {

            openDevice();

        }
    );

    // Edit perangkat
    document.querySelectorAll(".edit-device")
        .forEach(function (button) {

            button.addEventListener(
                "click",
                function () {

                    openDevice(button);

                }
            );

        });

    // Tombol X
    $("close-device").addEventListener(
        "click",
        function () {

            deviceDialog.close();

        }
    );

    // Tombol Batal
    $("cancel-device").addEventListener(
        "click",
        function () {

            deviceDialog.close();

        }
    );

    // Menutup modal saat klik di luar
    function closeOutside(dialog) {

        dialog.addEventListener(
            "click",
            function (event) {

                if (event.target !== dialog) {

                    return;

                }

                const rect =
                    dialog.getBoundingClientRect();

                const outside =
                    event.clientX < rect.left ||
                    event.clientX > rect.right ||
                    event.clientY < rect.top ||
                    event.clientY > rect.bottom;

                if (outside) {

                    dialog.close();

                }

            }
        );

    }

    closeOutside(deviceDialog);
    closeOutside(previewDialog);

    // Reset form saat modal ditutup
    deviceDialog.addEventListener(
        "close",
        function () {

            deviceForm.reset();

            delete deviceForm.dataset.submitting;

            saveDevice.disabled = false;

        }
    );

    // Mengambil perangkat terpilih
    function getSelectedDevices() {

        return deviceChecks.filter(function (checkbox) {

            return checkbox.checked;

        });

    }

    // Update Selection Mode
    function updateSelection() {

        const selected = getSelectedDevices();

        const count = selected.length;

        const selectionMode = count > 0;

        const previousMode =
            deviceCard.classList.contains("selection-mode");

        // Tutup popup jika mode berubah
        if (previousMode !== selectionMode) {

            closePopups();

        }

        // Aktifkan selection mode
        deviceCard.classList.toggle(
            "selection-mode",
            selectionMode
        );

        // Sembunyikan toolbar normal
        normalActions.hidden = selectionMode;

        // Tampilkan selection toolbar
        selectionBar.hidden = !selectionMode;

        // Highlight selected row
        deviceChecks.forEach(function (checkbox) {

            checkbox.closest("tr").classList.toggle(
                "selected",
                checkbox.checked
            );

        });

        // Sembunyikan seluruh kolom Aksi
        document.querySelectorAll(
            "#device-table .action-column"
        ).forEach(function (column) {

            column.hidden = selectionMode;

        });

        // Status Select All
        selectAll.checked =
            deviceChecks.length > 0 &&
            count === deviceChecks.length;

        selectAll.indeterminate =
            count > 0 &&
            count < deviceChecks.length;

        selectAll.disabled =
            deviceChecks.length === 0;

        // Counter perangkat
        $("selection-count").textContent =
            count + " perangkat dipilih";

        // Judul Export
        $("export-title").textContent =
            selectionMode
                ? "Export Terpilih"
                : "Export Data";

        // Deskripsi Export
        $("export-description").textContent =
            selectionMode
                ? "Export " + count + " perangkat terpilih."
                : "Export seluruh perangkat.";

        // Deskripsi Bulk Delete
        $("bulk-description").textContent =
            "Yakin ingin menghapus " +
            count +
            " perangkat terpilih?";

        // Selected ID
        const ids = selected.map(function (checkbox) {

            return checkbox.value;

        }).join(",");

        // Export Selected
        exportForm.elements["selected_ids"].value = ids;

        // Delete Selected
        bulkForm.elements["selected_ids"].value = ids;

        // Tutup popup delete jika tidak ada selection
        if (
            count === 0 &&
            bulkPopup.matches(":popover-open")
        ) {

            bulkPopup.hidePopover();

        }

    }

    // Select All
    selectAll.addEventListener("change", function () {

        closePopups();

        deviceChecks.forEach(function (checkbox) {

            checkbox.checked = selectAll.checked;

        });

        updateSelection();

    });

    // Multiple Selection
    deviceChecks.forEach(function (checkbox) {

        checkbox.addEventListener(
            "change",
            function () {

                closePopups();

                updateSelection();

            }
        );

    });

    // Batal Pilih
    $("clear-selection").addEventListener(
        "click",
        function () {

            closePopups();

            deviceChecks.forEach(function (checkbox) {

                checkbox.checked = false;

            });

            updateSelection();

            selectAll.focus({
                preventScroll: true
            });

        }
    );

    // Export Data dan Export Selected
    exportForm.addEventListener(
        "submit",
        function () {

            const selected = getSelectedDevices();

            exportForm.elements["selected_ids"].value =
                selected.map(function (checkbox) {

                    return checkbox.value;

                }).join(",");

            setTimeout(function () {

                if (exportPopup.matches(":popover-open")) {

                    exportPopup.hidePopover();

                }

            }, 100);

        }
    );

    // Validasi Delete Selected
    bulkForm.addEventListener(
        "submit",
        function (event) {

            const selected = getSelectedDevices();

            if (selected.length === 0) {

                event.preventDefault();

                bulkPopup.hidePopover();

                return;

            }

            bulkForm.elements["selected_ids"].value =
                selected.map(function (checkbox) {

                    return checkbox.value;

                }).join(",");

        }
    );

    // Mencegah Import saat selection aktif
    importPopup.addEventListener(
        "beforetoggle",
        function (event) {

            if (
                event.newState === "open" &&
                getSelectedDevices().length > 0
            ) {

                event.preventDefault();

            }

        }
    );

    // Validasi file CSV
    function validateFile() {

        uploadError.textContent = "";

        const file = csvFile.files[0];

        if (!file) {

            uploadError.textContent =
                "Pilih file CSV terlebih dahulu.";

            return false;

        }

        if (!file.name.toLowerCase().endsWith(".csv")) {

            uploadError.textContent =
                "File harus berformat CSV.";

            return false;

        }

        if (file.size === 0) {

            uploadError.textContent =
                "File CSV tidak boleh kosong.";

            return false;

        }

        if (file.size > 2 * 1024 * 1024) {

            uploadError.textContent =
                "Ukuran file maksimal 2 MB.";

            return false;

        }

        return true;

    }

    // Validasi saat memilih file
    csvFile.addEventListener("change", function () {

        uploadButton.disabled = !validateFile();

    });

    // Reset upload
    function resetUpload() {

        if (previewRequest) {

            previewRequest.abort();

            previewRequest = null;

        }

        uploadForm.reset();

        uploadError.textContent = "";

        uploadButton.disabled = true;

        uploadButton.textContent = "Preview Data";

    }

    // Reset saat popup import ditutup
    importPopup.addEventListener(
        "toggle",
        function (event) {

            if (event.newState === "closed") {

                resetUpload();

            }

        }
    );

    // Update selection preview
    function updatePreviewSelection() {

        const selected = previewChecks.filter(
            function (checkbox) {

                return checkbox.checked;

            }
        );

        const count = selected.length;

        // Highlight selected row
        previewChecks.forEach(function (checkbox) {

            checkbox.closest("tr").classList.toggle(
                "selected",
                checkbox.checked
            );

        });

        // Status Select All
        previewAll.checked =
            previewChecks.length > 0 &&
            count === previewChecks.length;

        previewAll.indeterminate =
            count > 0 &&
            count < previewChecks.length;

        previewAll.disabled =
            previewChecks.length === 0;

        // Selected Row
        commitForm.elements["selected_rows"].value =
            selected.map(function (checkbox) {

                return checkbox.value;

            }).join(",");

        // Counter Import
        $("preview-count").textContent =
            count +
            " dari " +
            previewChecks.length +
            " data valid dipilih";

        commitButton.textContent =
            "Import (" + count + ")";

        commitButton.disabled = count === 0;

    }

    // Membuat kolom preview
    function createCell(row, value) {

        const cell = document.createElement("td");

        cell.textContent = String(value ?? "");

        row.appendChild(cell);

        return cell;

    }

    // Menampilkan preview CSV
    function renderPreview(data, filename) {

        previewBody.replaceChildren();

        previewChecks = [];

        $("preview-filename").textContent =
            filename +
            " · " +
            data.rows.length +
            " perangkat";

        commitForm.elements["preview_token"].value =
            data.token;

        data.rows.forEach(function (item) {

            const row = document.createElement("tr");

            const checkCell =
                document.createElement("td");

            const checkbox =
                document.createElement("input");

            // Checkbox
            checkbox.type = "checkbox";

            checkbox.value = String(item.id);

            checkbox.disabled =
                item.status !== "Valid";

            checkbox.checked =
                item.status === "Valid";

            checkbox.setAttribute(
                "aria-label",
                "Pilih " + item.values[0]
            );

            checkCell.appendChild(checkbox);

            row.appendChild(checkCell);

            if (!checkbox.disabled) {

                previewChecks.push(checkbox);

                checkbox.addEventListener(
                    "change",
                    updatePreviewSelection
                );

            }

            // Data perangkat
            item.values.forEach(function (value) {

                createCell(row, value);

            });

            // Status perangkat
            const status = createCell(
                row,
                item.status
            );

            if (item.status === "Valid") {

                status.className = "status-valid";

            } else if (item.status === "Duplikat") {

                status.className = "status-duplicate";

            } else {

                status.className = "status-invalid";

            }

            previewBody.appendChild(row);

        });

        updatePreviewSelection();

        previewDialog.showModal();

    }

    // AJAX Preview Import
    uploadForm.addEventListener(
        "submit",
        async function (event) {

            event.preventDefault();

            if (previewRequest || !validateFile()) {

                return;

            }

            const file = csvFile.files[0];

            const filename = file.name;

            const formData = new FormData(uploadForm);

            const controller = new AbortController();

            previewRequest = controller;

            uploadButton.disabled = true;

            uploadButton.textContent = "Processing...";

            try {

                const response = await fetch(
                    "index.php",
                    {
                        method: "POST",
                        body: formData,
                        signal: controller.signal,
                        headers: {
                            "Accept": "application/json"
                        }
                    }
                );

                const data = await response.json();

                if (!response.ok || data.error) {

                    throw new Error(
                        data.error || "Preview CSV gagal."
                    );

                }

                if (
                    controller.signal.aborted ||
                    !importPopup.matches(":popover-open")
                ) {

                    return;

                }

                previewRequest = null;

                importPopup.hidePopover();

                renderPreview(data, filename);

            } catch (error) {

                if (error.name !== "AbortError") {

                    uploadError.textContent =
                        error instanceof SyntaxError
                            ? "Respons server tidak valid. Cek PHP error log."
                            : error.message;

                }

            } finally {

                if (previewRequest === controller) {

                    previewRequest = null;

                    uploadButton.disabled = false;

                    uploadButton.textContent =
                        "Preview Data";

                }

            }

        }
    );

    // Select All Import
    previewAll.addEventListener(
        "change",
        function () {

            previewChecks.forEach(function (checkbox) {

                checkbox.checked = previewAll.checked;

            });

            updatePreviewSelection();

        }
    );

    // Batal Pilih Import
    $("clear-preview").addEventListener(
        "click",
        function () {

            previewChecks.forEach(function (checkbox) {

                checkbox.checked = false;

            });

            updatePreviewSelection();

        }
    );

    // Menutup preview
    $("close-preview").addEventListener(
        "click",
        function () {

            previewDialog.close();

        }
    );

    // Reset preview
    previewDialog.addEventListener(
        "close",
        function () {

            previewBody.replaceChildren();

            previewChecks = [];

            commitForm.reset();

            delete commitForm.dataset.submitting;

            updatePreviewSelection();

        }
    );

    // Validasi Import Selected
    commitForm.addEventListener(
        "submit",
        function (event) {

            const selected =
                commitForm.elements["selected_rows"].value;

            if (!selected) {

                event.preventDefault();

            }

        }
    );

    // Mencegah double submit
    document.addEventListener(
        "submit",
        function (event) {

            if (event.defaultPrevented) {

                return;

            }

            const form = event.target;

            // Export dan Preview ditangani terpisah
            if (
                form === uploadForm ||
                form === exportForm
            ) {

                return;

            }

            if (form.dataset.submitting === "true") {

                event.preventDefault();

                return;

            }

            form.dataset.submitting = "true";

            const button = event.submitter ||
                form.querySelector(
                    "button[type='submit']"
                );

            if (button) {

                button.disabled = true;

                button.textContent = "Processing...";

            }

        }
    );

    // Initial State
    resetUpload();

    updateSelection();

    updatePreviewSelection();

});

// Restore halaman dari browser cache
window.addEventListener("pageshow", function (event) {

    if (event.persisted) {

        window.location.reload();

    }

});
