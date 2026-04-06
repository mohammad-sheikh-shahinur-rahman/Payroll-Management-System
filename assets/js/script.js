// Payroll Management System - Custom JavaScript

$(document).ready(function() {
    
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Auto-calculate net salary
    $('.salary-input').on('input', function() {
        calculateNetSalary();
    });

    // Search functionality for tables
    $('#searchInput').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $('table tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });

    // Confirm delete actions
    $('.delete-btn').on('click', function(e) {
        if (!confirm('Are you sure you want to delete this item?')) {
            e.preventDefault();
        }
    });

    // Form validation
    $('.needs-validation').on('submit', function(e) {
        if (!this.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        $(this).addClass('was-validated');
    });

    // Date picker initialization
    $('.datepicker').datepicker({
        format: 'yyyy-mm-dd',
        autoclose: true,
        todayHighlight: true
    });

    // File upload preview
    $('#photo').on('change', function() {
        var file = this.files[0];
        if (file) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('#photoPreview').attr('src', e.target.result).show();
            };
            reader.readAsDataURL(file);
        }
    });

    // Bulk actions
    $('#selectAll').on('change', function() {
        $('.row-checkbox').prop('checked', this.checked);
        updateBulkActions();
    });

    $('.row-checkbox').on('change', function() {
        updateBulkActions();
    });

    // Print functionality
    $('.print-btn').on('click', function() {
        window.print();
    });

    // Export functionality
    $('.export-btn').on('click', function() {
        var format = $(this).data('format');
        exportData(format);
    });

    // Email functionality
    $('.email-btn').on('click', function() {
        var slipId = $(this).data('slip-id');
        emailSalarySlip(slipId);
    });

    // Chart initialization
    if ($('#salaryChart').length) {
        initializeSalaryChart();
    }

    // Real-time notifications
    if (typeof(EventSource) !== "undefined") {
        var source = new EventSource("notifications.php");
        source.onmessage = function(event) {
            showNotification(JSON.parse(event.data));
        };
    }

    // Auto-save form data
    $('.auto-save').on('input', function() {
        var formData = $(this).closest('form').serialize();
        localStorage.setItem('form_autosave', formData);
    });

    // Restore auto-saved data
    var savedData = localStorage.getItem('form_autosave');
    if (savedData) {
        $('.auto-save').closest('form').deserialize(savedData);
    }

});

// Calculate net salary
function calculateNetSalary() {
    var basicSalary = parseFloat($('#basic_salary').val()) || 0;
    var hra = parseFloat($('#hra').val()) || 0;
    var transportAllowance = parseFloat($('#transport_allowance').val()) || 0;
    var foodAllowance = parseFloat($('#food_allowance').val()) || 0;
    var otherAllowances = parseFloat($('#other_allowances').val()) || 0;
    var bonus = parseFloat($('#bonus').val()) || 0;
    var overtime = parseFloat($('#overtime').val()) || 0;
    
    var taxDeduction = parseFloat($('#tax_deduction').val()) || 0;
    var loanDeduction = parseFloat($('#loan_deduction').val()) || 0;
    var pfDeduction = parseFloat($('#pf_deduction').val()) || 0;
    var absenceDeduction = parseFloat($('#absence_deduction').val()) || 0;
    var otherDeductions = parseFloat($('#other_deductions').val()) || 0;

    var totalEarnings = basicSalary + hra + transportAllowance + foodAllowance + otherAllowances + bonus + overtime;
    var totalDeductions = taxDeduction + loanDeduction + pfDeduction + absenceDeduction + otherDeductions;
    var netSalary = totalEarnings - totalDeductions;

    $('#total_earnings').val(totalEarnings.toFixed(2));
    $('#total_deductions').val(totalDeductions.toFixed(2));
    $('#net_salary').val(netSalary.toFixed(2));
}

// Update bulk actions visibility
function updateBulkActions() {
    var checkedCount = $('.row-checkbox:checked').length;
    if (checkedCount > 0) {
        $('.bulk-actions').show();
        $('#bulkCount').text(checkedCount);
    } else {
        $('.bulk-actions').hide();
    }
}

// Export data
function exportData(format) {
    var table = $('.export-table').length ? $('.export-table') : $('table');
    var data = [];
    
    // Get headers
    var headers = [];
    table.find('thead th').each(function() {
        headers.push($(this).text().trim());
    });
    data.push(headers);
    
    // Get data rows
    table.find('tbody tr').each(function() {
        var row = [];
        $(this).find('td').each(function() {
            row.push($(this).text().trim());
        });
        data.push(row);
    });
    
    if (format === 'csv') {
        downloadCSV(data);
    } else if (format === 'excel') {
        downloadExcel(data);
    }
}

// Download CSV
function downloadCSV(data) {
    var csvContent = "data:text/csv;charset=utf-8,";
    data.forEach(function(rowArray) {
        var row = rowArray.join(",");
        csvContent += row + "\r\n";
    });
    
    var encodedUri = encodeURI(csvContent);
    var link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "payroll_data.csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Download Excel (using SheetJS library)
function downloadExcel(data) {
    var ws = XLSX.utils.aoa_to_sheet(data);
    var wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Payroll Data");
    XLSX.writeFile(wb, "payroll_data.xlsx");
}

// Email salary slip
function emailSalarySlip(slipId) {
    $.ajax({
        url: 'email-slip.php',
        method: 'POST',
        data: { slip_id: slipId },
        success: function(response) {
            if (response.success) {
                showAlert('Salary slip sent successfully!', 'success');
            } else {
                showAlert('Failed to send salary slip.', 'danger');
            }
        },
        error: function() {
            showAlert('Error occurred while sending email.', 'danger');
        }
    });
}

// Show notification
function showNotification(data) {
    var notification = `
        <div class="toast" role="alert">
            <div class="toast-header">
                <strong class="me-auto">${data.title}</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body">
                ${data.message}
            </div>
        </div>
    `;
    
    $('.toast-container').append(notification);
    $('.toast').toast('show');
}

// Show alert
function showAlert(message, type) {
    var alert = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    $('.alert-container').append(alert);
    
    // Auto-remove after 5 seconds
    setTimeout(function() {
        $('.alert').alert('close');
    }, 5000);
}

// Initialize salary chart
function initializeSalaryChart() {
    var ctx = document.getElementById('salaryChart').getContext('2d');
    var chart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Total Salary Paid',
                data: [45000, 52000, 48000, 55000, 60000, 58000],
                backgroundColor: 'rgba(13, 110, 253, 0.8)',
                borderColor: 'rgba(13, 110, 253, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

// Form serialization helper
$.fn.deserialize = function(data) {
    var form = this;
    var items = data.split('&');
    
    items.forEach(function(item) {
        var parts = item.split('=');
        var name = decodeURIComponent(parts[0]);
        var value = decodeURIComponent(parts[1]);
        
        var field = form.find('[name="' + name + '"]');
        if (field.length) {
            if (field.attr('type') === 'checkbox') {
                field.prop('checked', value === 'on');
            } else {
                field.val(value);
            }
        }
    });
};

// Loading spinner
function showLoading() {
    $('body').append('<div id="loading" class="position-fixed top-0 start-0 w-100 h-100 d-flex justify-content-center align-items-center" style="background: rgba(0,0,0,0.5); z-index: 9999;"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>');
}

function hideLoading() {
    $('#loading').remove();
}

// AJAX setup
$.ajaxSetup({
    beforeSend: function() {
        showLoading();
    },
    complete: function() {
        hideLoading();
    }
});
