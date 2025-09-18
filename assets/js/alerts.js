// Alerts Page JavaScript Functions
// Handles alert management, modal interactions, and bulk actions

// Global variables for alert management
let currentAlertId = null;
let currentUserId = null;

// Alert resolution function
async function resolveAlert(alertId) {
  if (!confirm('Are you sure you want to resolve this alert?')) return;

  try {
    const response = await fetch('/Ai-fraud-detection-system/api/admin_actions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'resolve_alert',
        alert_id: alertId
      })
    });

    const result = await response.json();
    if (result.success) {
      alert('Alert resolved successfully!');
      location.reload();
    } else {
      alert('Error: ' + (result.error || 'Unknown error'));
    }
  } catch (error) {
    console.error('Error:', error);
    alert('An error occurred. Please try again.');
  }
}

// User blocking function
async function blockUser(userId) {
  if (!userId) {
    alert('No user associated with this alert.');
    return;
  }

  if (!confirm('Are you sure you want to block this user? This action cannot be undone easily.')) return;

  try {
    const response = await fetch('/Ai-fraud-detection-system/api/admin_actions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'block_user',
        user_id: userId
      })
    });

    const result = await response.json();
    if (result.success) {
      alert('User blocked successfully!');
      location.reload();
    } else {
      alert('Error: ' + (result.error || 'Unknown error'));
    }
  } catch (error) {
    console.error('Error:', error);
    alert('An error occurred. Please try again.');
  }
}

// View alert details function
async function viewAlert(alertId) {
  currentAlertId = alertId;

  try {
    const response = await fetch('/Ai-fraud-detection-system/api/admin_actions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'view_alert_details',
        alert_id: alertId
      })
    });

    const result = await response.json();
    if (result.success) {
      const alert = result.data;
      currentUserId = alert.entity_id;

      // Format the alert details for display
      let detailsHtml = `
        <div class="alert-details">
          <div class="row mb-3">
            <div class="col-md-6">
              <h6>Alert Information</h6>
              <p><strong>ID:</strong> ${alert.id}</p>
              <p><strong>Type:</strong> ${alert.entity_type}</p>
              <p><strong>Risk Type:</strong> ${alert.risk_type}</p>
              <p><strong>Severity:</strong> ${alert.severity}</p>
              <p><strong>Created:</strong> ${new Date(alert.created_at).toLocaleString()}</p>
            </div>
            <div class="col-md-6">
              <h6>User Information</h6>
              <p><strong>Name:</strong> ${alert.first_name || 'Unknown'} ${alert.last_name || ''}</p>
              <p><strong>Email Hash:</strong> ${alert.email_hash || 'N/A'}</p>
              <p><strong>Risk Score:</strong> ${parseFloat(alert.score).toFixed(3)}</p>
              <p><strong>Action Taken:</strong> ${alert.action}</p>
            </div>
          </div>
          <div class="row mb-3">
            <div class="col-12">
              <h6>Alert Message</h6>
              <div class="p-3 bg-light rounded">${alert.message}</div>
            </div>
          </div>
      `;

      // Add risk factors if available
      if (alert.top_factors) {
        detailsHtml += `
          <div class="row mb-3">
            <div class="col-12">
              <h6>Risk Factors</h6>
              <div class="d-flex flex-wrap gap-2">
        `;

        const factors = alert.top_factors.split(',');
        factors.forEach(factor => {
          detailsHtml += `<span class="chip">${factor.trim()}</span>`;
        });

        detailsHtml += `
              </div>
            </div>
          </div>
        `;
      }

      detailsHtml += '</div>';

      // Update the modal content
      document.getElementById('alertDetailsContent').innerHTML = detailsHtml;

      // Set up the action buttons
      document.getElementById('resolveAlertBtn').onclick = () => resolveAlert(alertId);
      document.getElementById('blockUserBtn').onclick = () => blockUser(currentUserId);

      // Show the modal
      const modal = new bootstrap.Modal(document.getElementById('alertDetailsModal'));
      modal.show();
    } else {
      alert('Error: ' + (result.error || 'Unknown error'));
    }
  } catch (error) {
    console.error('Error:', error);
    alert('An error occurred. Please try again.');
  }
}

// Export alerts to CSV
function exportAlerts() {
  const rows = [];
  const headers = ['ID', 'Type', 'Severity', 'Message', 'User', 'Date', 'Action Taken'];
  rows.push(headers.join(','));

  const tableRows = document.querySelectorAll('table tbody tr');
  tableRows.forEach(row => {
    const cols = row.querySelectorAll('td');
    if (cols.length === 7) {
      const rowData = [
        cols[0].innerText.trim(),
        cols[1].innerText.trim(),
        cols[2].innerText.trim(),
        cols[3].innerText.trim(),
        cols[4].innerText.trim(),
        cols[5].innerText.trim(),
        cols[6].innerText.trim()
      ];
      rows.push(rowData.map(text => `"${text.replace(/"/g, '""')}"`).join(','));
    }
  });

  const csvContent = rows.join('\n');
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = 'fraud_alerts_export.csv';
  a.style.display = 'none';
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
}

// Refresh alerts page
function refreshAlerts() {
  location.reload();
}

// Bulk actions functions
function toggleBulkActions() {
  const bulkActionsBar = document.getElementById('bulkActionsBar');
  const bulkActionsBtn = document.getElementById('bulkActionsBtn');
  const checkboxes = document.querySelectorAll('.alert-checkbox');

  if (bulkActionsBar.style.display === 'none') {
    bulkActionsBar.style.display = 'block';
    bulkActionsBtn.style.display = 'none';
    checkboxes.forEach(cb => cb.style.display = 'block');
  } else {
    bulkActionsBar.style.display = 'none';
    bulkActionsBtn.style.display = 'block';
    checkboxes.forEach(cb => cb.style.display = 'none');
  }
}

function selectAllAlerts() {
  const checkboxes = document.querySelectorAll('.alert-checkbox');
  const allChecked = Array.from(checkboxes).every(cb => cb.checked);

  checkboxes.forEach(cb => cb.checked = !allChecked);
  updateSelectedCount();
}

function updateSelectedCount() {
  const selectedCount = document.querySelectorAll('.alert-checkbox:checked').length;
  document.getElementById('selectedCount').textContent = `${selectedCount} alerts selected`;
}

async function bulkResolveAlerts() {
  const selectedAlerts = document.querySelectorAll('.alert-checkbox:checked');
  if (selectedAlerts.length === 0) {
    alert('Please select alerts to resolve.');
    return;
  }

  if (!confirm(`Are you sure you want to resolve ${selectedAlerts.length} alerts?`)) return;

  try {
    const alertIds = Array.from(selectedAlerts).map(cb => cb.value);
    const response = await fetch('/Ai-fraud-detection-system/api/admin_actions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'bulk_resolve_alerts',
        alert_ids: alertIds
      })
    });

    const result = await response.json();
    if (result.success) {
      alert(`${alertIds.length} alerts resolved successfully!`);
      location.reload();
    } else {
      alert('Error: ' + (result.error || 'Unknown error'));
    }
  } catch (error) {
    console.error('Error:', error);
    alert('An error occurred. Please try again.');
  }
}

async function bulkDismissAlerts() {
  const selectedAlerts = document.querySelectorAll('.alert-checkbox:checked');
  if (selectedAlerts.length === 0) {
    alert('Please select alerts to dismiss.');
    return;
  }

  if (!confirm(`Are you sure you want to dismiss ${selectedAlerts.length} alerts?`)) return;

  try {
    const alertIds = Array.from(selectedAlerts).map(cb => cb.value);
    const response = await fetch('/Ai-fraud-detection-system/api/admin_actions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'bulk_dismiss_alerts',
        alert_ids: alertIds
      })
    });

    const result = await response.json();
    if (result.success) {
      alert(`${alertIds.length} alerts dismissed successfully!`);
      location.reload();
    } else {
      alert('Error: ' + (result.error || 'Unknown error'));
    }
  } catch (error) {
    console.error('Error:', error);
    alert('An error occurred. Please try again.');
  }
}

async function dismissAlert(alertId) {
  if (!confirm('Are you sure you want to dismiss this alert?')) return;

  try {
    const response = await fetch('/Ai-fraud-detection-system/api/admin_actions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'dismiss_alert',
        alert_id: alertId
      })
    });

    const result = await response.json();
    if (result.success) {
      alert('Alert dismissed successfully!');
      location.reload();
    } else {
      alert('Error: ' + (result.error || 'Unknown error'));
    }
  } catch (error) {
    console.error('Error:', error);
    alert('An error occurred. Please try again.');
  }
}

async function exportSingleAlert(alertId) {
  try {
    const response = await fetch('/Ai-fraud-detection-system/api/admin_actions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'export_single_alert',
        alert_id: alertId
      })
    });

    const result = await response.json();
    if (result.success) {
      const alert = result.data;
      const csvContent = [
        ['ID', 'Type', 'Severity', 'Message', 'User', 'Date', 'Action Taken'],
        [alert.id, alert.entity_type, alert.severity, alert.message, `${alert.first_name || 'Unknown'} ${alert.last_name || ''}`, alert.created_at, alert.action]
      ].map(row => row.map(cell => `"${cell}"`).join(',')).join('\n');

      const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `alert_${alert.id}_export.csv`;
      a.style.display = 'none';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    } else {
      alert('Error: ' + (result.error || 'Unknown error'));
    }
  } catch (error) {
    console.error('Error:', error);
    alert('An error occurred. Please try again.');
  }
}

function viewAlertHistory() {
  // Redirect to alert history page or show history modal
  window.location.href = '/Ai-fraud-detection-system/ecommerce/admin/alert_history.php';
}

// Initialize alerts page when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
  // Initialize tooltips
  const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
  const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
  });

  // Update selected count on checkbox change
  document.addEventListener('change', function(e) {
    if (e.target.classList.contains('alert-checkbox')) {
      updateSelectedCount();
    }
  });
});
