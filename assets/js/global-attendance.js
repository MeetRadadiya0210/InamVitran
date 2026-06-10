document.addEventListener('DOMContentLoaded', function() {
    loadAttendanceRecords();

    // Remove any previous Add modal event bindings from old code
    document.getElementById('addAttendanceBtn')?.addEventListener('click', function() {
        openAddModal();
    });
});

function loadAttendanceRecords() {
    const tbody = document.getElementById('attendanceTableBody');
    if (!tbody) return;
    
    tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;">Loading...</td></tr>';
    
    fetch('../center/ajax/fetch-attendance.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderTable(data.records);
            } else {
                tbody.innerHTML = `<tr><td colspan="9" style="text-align:center; color:red;">${data.message || 'Failed to load records'}</td></tr>`;
            }
        })
        .catch(err => {
            console.error('Fetch error:', err);
            tbody.innerHTML = '<tr><td colspan="9" style="text-align:center; color:red;">Network error</td></tr>';
        });
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function renderTable(records) {
    const tbody = document.getElementById('attendanceTableBody');
    if (!records || records.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;">No approved records found.</td></tr>';
        return;
    }

    let html = '';
    records.forEach(record => {
        html += `
            <tr data-id="${record.id}" data-source="${record.source}">
                             <td>${escapeHtml(record.child_name)}</td>
                            <td>${escapeHtml(record.mother_name)}</td>
                            <td>${escapeHtml(record.father_name)}</td>
                            <td><input type="text" class="modern-input child-id" value="${escapeHtml(record.child_smvs_id)}" style="width: 100px;"></td>
                            <td><input type="text" class="modern-input mother-id" value="${escapeHtml(record.mother_smvs_id)}" style="width: 100px;"></td>
                            <td><input type="text" class="modern-input father-id" value="${escapeHtml(record.father_smvs_id)}" style="width: 100px;"></td>
                             <td>${escapeHtml(record.mandal_name)}</td>
                <td>
                    <button class="btn btn-primary btn-sm save-inline-btn" onclick="saveInlineRecord(this)">
                        <i class="fas fa-save"></i> SAVE
                    </button>
                </td>
                <td class="center-col">
                    <button class="btn btn-sm" style="background:#eff6ff; color:#2563eb;" 
                        onclick="previewAttendanceCard('${escapeHtml(record.child_name)}', '${escapeHtml(record.mother_name)}', '${escapeHtml(record.father_name)}', '${escapeHtml(record.child_smvs_id)}', '${escapeHtml(record.mother_smvs_id)}', '${escapeHtml(record.father_smvs_id)}', '${escapeHtml(record.mandal_name)}')">
                        <i class="fas fa-id-card"></i> Preview
                    </button>
                </td>
            </tr>
        `;
    });
    tbody.innerHTML = html;
}

function saveInlineRecord(btn) {
    const tr = btn.closest('tr');
    const id = tr.getAttribute('data-id');
    const source = tr.getAttribute('data-source');
    
    const childId = tr.querySelector('.child-id').value.trim();
    const motherId = tr.querySelector('.mother-id').value.trim();
    const fatherId = tr.querySelector('.father-id').value.trim();

    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    btn.disabled = true;

    const formData = new FormData();
    formData.append('action', 'inline_save');
    formData.append('id', id);
    formData.append('source', source);
    formData.append('child_smvs_id', childId);
    formData.append('mother_smvs_id', motherId);
    formData.append('father_smvs_id', fatherId);

    fetch('../center/ajax/update-attendance.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast('Success', 'Record updated successfully.', 'success');
            // Reload the table silently to ensure UI is in sync
            // We can just keep the values in inputs since they are already there.
            // Or call loadAttendanceRecords() if full refresh is desired, 
            // but the prompt said "reload updated row dynamically, no full page refresh".
            // Since we already have the input values updated in DOM, we just show success.
            // If we want to be strict, we could update a data attribute, but inputs hold the value.
        } else {
            showToast('Error', data.message || 'Failed to update.', 'error');
            // Optionally, we could revert inputs here if needed
        }
    })
    .catch(err => {
        console.error(err);
        showToast('Error', 'Network error occurred.', 'error');
    })
    .finally(() => {
        btn.innerHTML = '<i class="fas fa-save"></i> SAVE';
        btn.disabled = false;
    });
}

function showToast(title, message, type) {
    let toastContainer = document.getElementById('toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.id = 'toast-container';
        toastContainer.style.position = 'fixed';
        toastContainer.style.top = '20px';
        toastContainer.style.right = '20px';
        toastContainer.style.zIndex = '9999';
        document.body.appendChild(toastContainer);
    }

    const toast = document.createElement('div');
    const bgColor = type === 'success' ? '#10b981' : '#ef4444';
    toast.style.background = bgColor;
    toast.style.color = 'white';
    toast.style.padding = '15px 20px';
    toast.style.borderRadius = '8px';
    toast.style.marginBottom = '10px';
    toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
    toast.style.display = 'flex';
    toast.style.alignItems = 'center';
    toast.style.gap = '10px';
    toast.style.fontFamily = "'Inter', sans-serif";
    toast.style.fontWeight = '500';
    toast.style.opacity = '0';
    toast.style.transform = 'translateY(-20px)';
    toast.style.transition = 'all 0.3s ease';

    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    toast.innerHTML = `<i class="fas ${icon}" style="font-size: 1.2rem;"></i> <div><strong>${title}</strong><br><span style="font-size: 0.85rem;">${message}</span></div>`;

    toastContainer.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '1';
        toast.style.transform = 'translateY(0)';
    }, 10);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-20px)';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

function previewAttendanceCard(childName, motherName, fatherName, childId, motherId, fatherId, mandalName) {
    const modal = document.getElementById('previewModal');
    if (!modal) return;

    const container = document.getElementById('cardPreviewContainer');
    if (!container) return;

    container.innerHTML = '';

    // Normalize name: trim extra spaces only (do NOT split camelCase — names are already spaced)
    const cleanName = (str) => (str || '').toString().replace(/\s+/g, ' ').trim();

    // Full-size card (used for html2canvas capture — kept off-screen)
    const CARD_W = 600;
    const CARD_H = 850;

    const cardDiv = document.createElement('div');
    cardDiv.id = 'tempPreviewCard';
    cardDiv.style.width  = CARD_W + 'px';
    cardDiv.style.height = CARD_H + 'px';
    cardDiv.style.backgroundImage   = "url('../assets/attendance.webp')";
    cardDiv.style.backgroundSize    = '100% 100%';
    cardDiv.style.backgroundRepeat  = 'no-repeat';
    cardDiv.style.position          = 'relative';
    cardDiv.style.overflow          = 'hidden';
    // Place off-screen so it renders at true size (no CSS scale distortion)
    cardDiv.style.left              = '-9999px';
    cardDiv.style.top               = '0';
    cardDiv.style.position          = 'fixed';
    cardDiv.style.zIndex            = '-1';

    cardDiv.innerHTML = `
        <div style="position:absolute;top:37.0%;left:22%;width:250px;height:30px;display:flex;align-items:center;font-weight:700;color:#000;font-size:15px;font-family:Arial,sans-serif;white-space:nowrap;overflow:hidden;z-index:10;">${cleanName(childName)}</div>
        <div style="position:absolute;top:52.7%;left:22%;width:250px;height:30px;display:flex;align-items:center;font-weight:700;color:#000;font-size:15px;font-family:Arial,sans-serif;white-space:nowrap;overflow:hidden;z-index:10;">${cleanName(motherName)}</div>
        <div style="position:absolute;top:68.2%;left:22%;width:250px;height:30px;display:flex;align-items:center;font-weight:700;color:#000;font-size:15px;font-family:Arial,sans-serif;white-space:nowrap;overflow:hidden;z-index:10;">${cleanName(fatherName)}</div>
        <div style="position:absolute;top:37.0%;left:71%;width:150px;height:30px;display:flex;align-items:center;font-weight:700;color:#c21a1a;font-size:18px;font-family:Arial,sans-serif;white-space:nowrap;overflow:hidden;z-index:10;">${childId  || ''}</div>
        <div style="position:absolute;top:52.7%;left:71%;width:150px;height:30px;display:flex;align-items:center;font-weight:700;color:#c21a1a;font-size:18px;font-family:Arial,sans-serif;white-space:nowrap;overflow:hidden;z-index:10;">${motherId || ''}</div>
        <div style="position:absolute;top:68.2%;left:71%;width:150px;height:30px;display:flex;align-items:center;font-weight:700;color:#c21a1a;font-size:18px;font-family:Arial,sans-serif;white-space:nowrap;overflow:hidden;z-index:10;">${fatherId || ''}</div>
        <div style="position:absolute;top:87.5%;left:10%;width:80%;height:60px;display:flex;align-items:center;justify-content:center;font-weight:700;color:#000;font-size:22px;font-family:Arial,sans-serif;white-space:nowrap;overflow:hidden;z-index:10;">${mandalName}</div>
    `;

    // Append off-screen card to body for html2canvas to read it
    document.body.appendChild(cardDiv);

    // Show loading state in container while canvas generates
    container.innerHTML = '<div style="width:400px;height:300px;display:flex;align-items:center;justify-content:center;color:#64748b;font-size:1rem;"><i class="fas fa-spinner fa-spin" style="margin-right:8px;"></i> Generating preview...</div>';
    modal.style.display = 'flex';

    // Generate canvas from the true-size off-screen card
    html2canvas(cardDiv, {
        scale: 2,
        useCORS: true,
        allowTaint: true,
        backgroundColor: '#ffffff',
        logging: false,
        width:  CARD_W,
        height: CARD_H
    }).then(canvas => {
        // Remove off-screen div
        document.body.removeChild(cardDiv);

        // Style canvas for preview (fit inside modal)
        canvas.style.maxWidth  = '100%';
        canvas.style.height    = 'auto';
        canvas.style.borderRadius = '8px';
        canvas.style.boxShadow = '0 8px 20px rgba(0,0,0,0.15)';
        canvas.style.display   = 'block';
        canvas.style.margin    = '0 auto';

        container.innerHTML = '';
        container.style.transform = 'none'; // remove any scale
        container.appendChild(canvas);

        // Wire up download button — reuse the already-generated canvas
        const downloadBtn = document.getElementById('downloadCardLink');
        if (downloadBtn) {
            downloadBtn.onclick = function(e) {
                e.preventDefault();
                const dataUrl = canvas.toDataURL('image/jpeg', 1.0);
                const link    = document.createElement('a');
                link.download = `Card_${childName.replace(/\s+/g, '_')}.jpg`;
                link.href     = dataUrl;
                link.click();
            };
        }
    }).catch(err => {
        document.body.removeChild(cardDiv);
        console.error(err);
        container.innerHTML = '<div style="color:red;padding:20px;">Error generating preview. Please try again.</div>';
    });
}

function closePreviewModal() {
    document.getElementById('previewModal').style.display = 'none';
}

function openAddModal() {
    document.getElementById('recordModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('recordModal').style.display = 'none';
}

// Existing search logic
document.getElementById('searchInput')?.addEventListener('keyup', function() {
    let filter = this.value.toUpperCase();
    let rows = document.querySelectorAll("#attendanceTableBody tr");
    rows.forEach(row => {
        if (row.innerText.toUpperCase().indexOf(filter) > -1) {
            row.style.display = "";
        } else {
            row.style.display = "none";
        }
    });
});