// Calcul automatique du total dans la réservation
document.addEventListener('DOMContentLoaded', function() {
    const voyageSelect = document.getElementById('id_voyage');
    const nbPersonnesInput = document.getElementById('nb_personnes');
    const totalDisplay = document.getElementById('total_display');
    const totalInput = document.getElementById('total_hidden');
    const placesInfo = document.getElementById('places_info');

    function calculerTotal() {
        if (!voyageSelect || !nbPersonnesInput) return;

        const option = voyageSelect.options[voyageSelect.selectedIndex];
        const prix = parseFloat(option.dataset.prix || 0);
        const places = parseInt(option.dataset.places || 0);
        const nbPers = parseInt(nbPersonnesInput.value || 0);

        if (placesInfo && option.value) {
            placesInfo.innerHTML = `<i class="fas fa-info-circle"></i> Places disponibles : <strong>${places}</strong>`;
            nbPersonnesInput.max = places;
        }

        if (prix && nbPers) {
            const total = prix * nbPers;
            if (totalDisplay) totalDisplay.textContent = total.toLocaleString('fr-FR') + ' FCFA';
            if (totalInput) totalInput.value = total;
        } else {
            if (totalDisplay) totalDisplay.textContent = '0 FCFA';
        }
    }

    if (voyageSelect) voyageSelect.addEventListener('change', calculerTotal);
    if (nbPersonnesInput) nbPersonnesInput.addEventListener('input', calculerTotal);

    // Confirmation pour les suppressions
    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('Êtes-vous sûr de vouloir supprimer cet élément ?')) {
                e.preventDefault();
            }
        });
    });

    document.querySelectorAll('.btn-cancel').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('Êtes-vous sûr de vouloir annuler cette réservation ? Les places seront recréditées.')) {
                e.preventDefault();
            }
        });
    });
});
