/**
 * SiNora Custom JavaScript
 * Enhancement & Interactivity
 */

(function($) {
    'use strict';

    // ============================================
    // INITIALIZATION
    // ============================================
    $(document).ready(function() {
        
        // Smooth scroll to top
        $(window).scroll(function() {
            if ($(this).scrollTop() > 100) {
                $('.scroll-to-top').fadeIn();
            } else {
                $('.scroll-to-top').fadeOut();
            }
        });

        $('.scroll-to-top').click(function() {
            $('html, body').animate({scrollTop: 0}, 600);
            return false;
        });

        // Auto-hide alerts after 5 seconds
        $('.alert:not(.alert-permanent)').delay(5000).slideUp(300);

        // Confirm delete actions
        $('.btn-delete, .delete-action').on('click', function(e) {
            if (!confirm('Apakah Anda yakin ingin menghapus data ini?')) {
                e.preventDefault();
                return false;
            }
        });

        // Table row click to detail
        $('table.clickable-rows tbody tr').on('click', function() {
            var url = $(this).data('href');
            if (url) {
                window.location = url;
            }
        });

        // Tooltips initialization
        if ($.fn.tooltip) {
            $('[data-toggle="tooltip"]').tooltip();
        }

        // Popovers initialization
        if ($.fn.popover) {
            $('[data-toggle="popover"]').popover();
        }

        // Format number with thousand separator
        $('.format-number').each(function() {
            var num = parseInt($(this).text());
            $(this).text(num.toLocaleString('id-ID'));
        });

        // Auto-resize textarea
        $('textarea.auto-resize').on('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });

        // Form validation enhancement
        $('form.needs-validation').on('submit', function(e) {
            if (!this.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            $(this).addClass('was-validated');
        });

        // Character counter for textarea
        $('textarea[maxlength]').each(function() {
            var max = $(this).attr('maxlength');
            var counter = $('<div class="text-muted small text-right mt-1"><span class="char-count">0</span> / ' + max + ' karakter</div>');
            $(this).after(counter);
            
            $(this).on('input', function() {
                var len = $(this).val().length;
                $(this).next().find('.char-count').text(len);
                
                if (len > max * 0.9) {
                    $(this).next().addClass('text-warning');
                } else {
                    $(this).next().removeClass('text-warning');
                }
            });
        });

        // Loading state for buttons
        $('.btn-loading').on('click', function() {
            var btn = $(this);
            btn.prop('disabled', true);
            btn.html('<i class="fas fa-spinner fa-spin"></i> Loading...');
        });

        // Preview image before upload
        $('input[type="file"].image-preview').on('change', function(e) {
            var file = e.target.files[0];
            var reader = new FileReader();
            var preview = $(this).data('preview') || '#preview';
            
            reader.onload = function(e) {
                $(preview).attr('src', e.target.result);
                $(preview).removeClass('d-none');
            };
            
            if (file) {
                reader.readAsDataURL(file);
            }
        });

        // Select all checkboxes
        $('.select-all').on('change', function() {
            var checkboxes = $(this).closest('table').find('tbody input[type="checkbox"]');
            checkboxes.prop('checked', this.checked);
        });

        // Dynamic search/filter in table
        $('.table-search').on('keyup', function() {
            var value = $(this).val().toLowerCase();
            var table = $(this).data('table');
            
            $(table + ' tbody tr').filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });
        });

        // Print functionality
        $('.btn-print').on('click', function() {
            window.print();
        });

        // Copy to clipboard
        $('.btn-copy').on('click', function() {
            var text = $(this).data('copy');
            navigator.clipboard.writeText(text).then(function() {
                alert('Disalin ke clipboard!');
            });
        });

    });

    // ============================================
    // CHART UTILITIES
    // ============================================
    window.ChartUtils = {
        // Common chart colors
        colors: {
            primary: '#007bff',
            success: '#28a745',
            info: '#17a2b8',
            warning: '#ffc107',
            danger: '#dc3545',
            secondary: '#6c757d'
        },

        // Generate gradient
        gradient: function(ctx, color1, color2) {
            var gradient = ctx.createLinearGradient(0, 0, 0, 250);
            gradient.addColorStop(0, color1);
            gradient.addColorStop(1, color2);
            return gradient;
        },

        // Common options
        defaultOptions: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom'
                }
            }
        }
    };

    // ============================================
    // FORM UTILITIES
    // ============================================
    window.FormUtils = {
        // Reset form
        reset: function(formId) {
            document.getElementById(formId).reset();
            $(formId).removeClass('was-validated');
        },

        // Serialize form to object
        toObject: function(formId) {
            var formData = $(formId).serializeArray();
            var obj = {};
            $.each(formData, function(i, field) {
                obj[field.name] = field.value;
            });
            return obj;
        },

        // Show validation error
        showError: function(field, message) {
            $(field).addClass('is-invalid');
            $(field).next('.invalid-feedback').text(message);
        },

        // Clear validation errors
        clearErrors: function(formId) {
            $(formId + ' .is-invalid').removeClass('is-invalid');
            $(formId + ' .invalid-feedback').text('');
        }
    };

    // ============================================
    // NOTIFICATION UTILITIES
    // ============================================
    window.NotifyUtils = {
        success: function(message) {
            this.show('success', message);
        },

        error: function(message) {
            this.show('danger', message);
        },

        warning: function(message) {
            this.show('warning', message);
        },

        info: function(message) {
            this.show('info', message);
        },

        show: function(type, message) {
            var alert = $('<div class="alert alert-' + type + ' alert-dismissible fade show" role="alert">' +
                message +
                '<button type="button" class="close" data-dismiss="alert" aria-label="Close">' +
                '<span aria-hidden="true">&times;</span>' +
                '</button>' +
                '</div>');
            
            $('.content-wrapper').prepend(alert);
            setTimeout(function() {
                alert.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);
        }
    };

    // ============================================
    // TABLE UTILITIES
    // ============================================
    window.TableUtils = {
        // Export to CSV
        toCSV: function(tableId, filename) {
            var csv = [];
            var rows = document.querySelectorAll(tableId + ' tr');
            
            for (var i = 0; i < rows.length; i++) {
                var row = [], cols = rows[i].querySelectorAll('td, th');
                for (var j = 0; j < cols.length; j++) {
                    row.push(cols[j].innerText);
                }
                csv.push(row.join(','));
            }
            
            var csvFile = new Blob([csv.join('\n')], {type: 'text/csv'});
            var downloadLink = document.createElement('a');
            downloadLink.download = filename || 'export.csv';
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.style.display = 'none';
            document.body.appendChild(downloadLink);
            downloadLink.click();
        }
    };

})(jQuery);

// ============================================
// GLOBAL HELPERS
// ============================================

// Format currency (Indonesian Rupiah)
function formatRupiah(angka) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(angka);
}

// Format date (Indonesian)
function formatTanggal(date) {
    var d = new Date(date);
    var bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return d.getDate() + ' ' + bulan[d.getMonth()] + ' ' + d.getFullYear();
}

// Format time
function formatWaktu(time) {
    return new Date('1970-01-01T' + time).toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Debounce function
function debounce(func, wait) {
    var timeout;
    return function executedFunction() {
        var context = this;
        var args = arguments;
        var later = function() {
            timeout = null;
            func.apply(context, args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Console log with timestamp
function log(message) {
    console.log('[' + new Date().toLocaleTimeString() + '] ' + message);
}
