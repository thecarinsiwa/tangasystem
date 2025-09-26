/**
 * Scripts JavaScript personnalisés
 * Système de Gestion Scolaire - Tanga
 */

$(document).ready(function() {
    // Initialisation des DataTables
    initializeDataTables();
    
    // Gestion de la sidebar
    initializeSidebar();
    
    // Gestion des alertes
    initializeAlerts();
    
    // Validation des formulaires
    initializeFormValidation();
    
    // Gestion des confirmations de suppression
    initializeDeleteConfirmations();
    
    // Gestion des tooltips
    initializeTooltips();
    
    // Gestion des modales
    initializeModals();
});

/**
 * Initialise les DataTables avec configuration française
 */
function initializeDataTables() {
    if ($('.data-table').length) {
        $('.data-table').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
            },
            responsive: true,
            pageLength: 25,
            order: [[0, 'desc']],
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
                 '<"row"<"col-sm-12"tr>>' +
                 '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
            columnDefs: [
                {
                    targets: -1,
                    orderable: false
                }
            ]
        });
    }
}

/**
 * Gère la sidebar (toggle, responsive)
 */
function initializeSidebar() {
    const sidebarToggle = $('#sidebarToggle');
    const sidebar = $('#sidebar');
    
    if (sidebarToggle.length && sidebar.length) {
        sidebarToggle.on('click', function() {
            sidebar.toggleClass('collapsed');
            
            // Sauvegarder l'état dans localStorage
            localStorage.setItem('sidebarCollapsed', sidebar.hasClass('collapsed'));
        });
        
        // Restaurer l'état de la sidebar
        const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        if (isCollapsed) {
            sidebar.addClass('collapsed');
        }
    }
    
    // Gestion responsive
    $(window).on('resize', function() {
        if ($(window).width() <= 768) {
            sidebar.removeClass('collapsed');
        }
    });
}

/**
 * Gère les alertes (auto-hide, animations)
 */
function initializeAlerts() {
    // Auto-hide des alertes après 5 secondes
    setTimeout(function() {
        $('.alert').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
    
    // Animation d'entrée pour les nouvelles alertes
    $('.alert').addClass('fade-in');
}

/**
 * Valide les formulaires
 */
function initializeFormValidation() {
    $('form').on('submit', function(e) {
        const form = $(this);
        const requiredFields = form.find('[required]');
        let isValid = true;
        
        // Réinitialiser les erreurs
        form.find('.is-invalid').removeClass('is-invalid');
        form.find('.invalid-feedback').remove();
        
        // Vérifier les champs obligatoires
        requiredFields.each(function() {
            const field = $(this);
            const value = field.val();
            
            if (!value || value.trim() === '') {
                field.addClass('is-invalid');
                field.after('<div class="invalid-feedback">Ce champ est obligatoire.</div>');
                isValid = false;
            }
        });
        
        // Validation email
        form.find('input[type="email"]').each(function() {
            const email = $(this);
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (email.val() && !emailRegex.test(email.val())) {
                email.addClass('is-invalid');
                email.after('<div class="invalid-feedback">Format d\'email invalide.</div>');
                isValid = false;
            }
        });
        
        // Validation des mots de passe
        const password = form.find('input[name="password"]');
        const confirmPassword = form.find('input[name="confirm_password"]');
        
        if (password.length && confirmPassword.length) {
            if (password.val() !== confirmPassword.val()) {
                confirmPassword.addClass('is-invalid');
                confirmPassword.after('<div class="invalid-feedback">Les mots de passe ne correspondent pas.</div>');
                isValid = false;
            }
        }
        
        if (!isValid) {
            e.preventDefault();
            showAlert('Veuillez corriger les erreurs dans le formulaire.', 'danger');
        }
    });
}

/**
 * Gère les confirmations de suppression
 */
function initializeDeleteConfirmations() {
    $('.btn-delete').on('click', function(e) {
        e.preventDefault();
        
        const url = $(this).attr('href');
        const itemName = $(this).data('item-name') || 'cet élément';
        
        if (confirm(`Êtes-vous sûr de vouloir supprimer ${itemName} ?`)) {
            window.location.href = url;
        }
    });
}

/**
 * Initialise les tooltips
 */
function initializeTooltips() {
    $('[data-bs-toggle="tooltip"]').tooltip();
}

/**
 * Gère les modales
 */
function initializeModals() {
    // Fermer les modales avec Escape
    $(document).on('keydown', function(e) {
        if (e.keyCode === 27) { // Escape key
            $('.modal').modal('hide');
        }
    });
    
    // Nettoyer les modales à la fermeture
    $('.modal').on('hidden.bs.modal', function() {
        $(this).find('form')[0]?.reset();
        $(this).find('.is-invalid').removeClass('is-invalid');
        $(this).find('.invalid-feedback').remove();
    });
}

/**
 * Affiche une alerte
 */
function showAlert(message, type = 'info') {
    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    $('.content').prepend(alertHtml);
    
    // Auto-hide après 5 secondes
    setTimeout(function() {
        $('.alert').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
}

/**
 * Affiche un spinner de chargement
 */
function showLoading(element) {
    const spinner = '<div class="spinner"></div>';
    $(element).html(spinner);
}

/**
 * Cache le spinner de chargement
 */
function hideLoading(element) {
    $(element).find('.spinner').remove();
}

/**
 * Formate un montant en devise
 */
function formatCurrency(amount, currency = 'CDF') {
    const formatter = new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: currency,
        minimumFractionDigits: 0,
        maximumFractionDigits: 2
    });
    
    return formatter.format(amount);
}

/**
 * Formate une date
 */
function formatDate(date, format = 'DD/MM/YYYY') {
    const d = new Date(date);
    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const year = d.getFullYear();
    
    return format.replace('DD', day).replace('MM', month).replace('YYYY', year);
}

/**
 * Valide un formulaire AJAX
 */
function validateFormAjax(form, callback) {
    const formData = new FormData(form[0]);
    
    $.ajax({
        url: form.attr('action'),
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
            if (response.success) {
                showAlert(response.message, 'success');
                if (callback) callback(response);
            } else {
                showAlert(response.message, 'danger');
            }
        },
        error: function() {
            showAlert('Une erreur est survenue. Veuillez réessayer.', 'danger');
        }
    });
}

/**
 * Gère la recherche en temps réel
 */
function initializeSearch() {
    $('.search-input').on('keyup', function() {
        const searchTerm = $(this).val().toLowerCase();
        const targetTable = $(this).data('target');
        
        $(targetTable + ' tbody tr').each(function() {
            const rowText = $(this).text().toLowerCase();
            if (rowText.indexOf(searchTerm) === -1) {
                $(this).hide();
            } else {
                $(this).show();
            }
        });
    });
}

/**
 * Gère les filtres de date
 */
function initializeDateFilters() {
    $('.date-filter').on('change', function() {
        const filterValue = $(this).val();
        const targetTable = $(this).data('target');
        
        if (filterValue === '') {
            $(targetTable + ' tbody tr').show();
        } else {
            $(targetTable + ' tbody tr').each(function() {
                const rowDate = $(this).find('.date-cell').text();
                if (rowDate.indexOf(filterValue) === -1) {
                    $(this).hide();
                } else {
                    $(this).show();
                }
            });
        }
    });
}

/**
 * Exporte un tableau en CSV
 */
function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    const rows = table.querySelectorAll('tr');
    const csv = [];
    
    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const cols = row.querySelectorAll('td, th');
        const csvRow = [];
        
        for (let j = 0; j < cols.length; j++) {
            let cellText = cols[j].textContent.trim();
            cellText = cellText.replace(/"/g, '""');
            csvRow.push('"' + cellText + '"');
        }
        
        csv.push(csvRow.join(','));
    }
    
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename + '.csv';
    link.click();
    window.URL.revokeObjectURL(url);
}

/**
 * Gère les graphiques Chart.js
 */
function initializeCharts() {
    // Graphique des statistiques générales
    if ($('#statsChart').length) {
        const ctx = document.getElementById('statsChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Élèves', 'Enseignants', 'Classes', 'Matières'],
                datasets: [{
                    data: [
                        $('#statsChart').data('students') || 0,
                        $('#statsChart').data('teachers') || 0,
                        $('#statsChart').data('classes') || 0,
                        $('#statsChart').data('subjects') || 0
                    ],
                    backgroundColor: [
                        '#3498db',
                        '#e74c3c',
                        '#2ecc71',
                        '#f39c12'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
    
    // Graphique des paiements
    if ($('#paymentsChart').length) {
        const ctx = document.getElementById('paymentsChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: $('#paymentsChart').data('labels') || [],
                datasets: [{
                    label: 'Paiements',
                    data: $('#paymentsChart').data('values') || [],
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
}

/**
 * Initialise les graphiques
 */
$(document).ready(function() {
    initializeCharts();
});
