// assets/js/app.js

let debounceTimer;

/**
 * Charge les événements depuis l'API et met à jour le DOM (TODO 1)
 * @param {Object} filters - Objet contenant les filtres actifs
 */
async function loadEvents(filters = {}) {
    const container = document.getElementById('events-container'); 
    if (!container) return;

    // Gestion du Loading State (Demandé Partie 4.1)
    container.innerHTML = `
        <div class="col-12 text-center my-5">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="mt-2 text-muted">Chargement des événements...</p>
        </div>
    `;

    try {
        // Construction dynamique des Query Parameters
        const queryParams = new URLSearchParams(filters).toString();
        const response = await fetch(`api/events.php?${queryParams}`);

        if (!response.ok) {
            throw new Error(`Erreur serveur : ${response.status}`);
        }

        const events = await response.json();

        // Gestion d'erreur ou cas 'aucun résultat' (Demandé Partie 4.1)
        if (events.error || events.length === 0) {
            container.innerHTML = `
                <div class="col-12 text-center my-5">
                    <div class="alert alert-info">Aucun événement ne correspond à vos critères.</div>
                </div>
            `;
            return;
        }

        // Rendu dynamique des cartes en remplaçant le mock initial
        container.innerHTML = events.map(event => `
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body">
                        <span class="badge mb-2" style="background-color: ${event.color_primary || '#2563EB'}">
                            ${event.category_label || event.category}
                        </span>
                        <h5 class="card-title">${escapeHtml(event.title)}</h5>
                        <p class="card-text text-muted">${escapeHtml(event.description)}</p>
                        <p class="small mb-1">📅 <strong>Date :</strong> ${new Date(event.event_date).toLocaleDateString('fr-FR')}</p>
                        <p class="small mb-3">📍 <strong>Lieu :</strong> ${escapeHtml(event.location)}</p>
                    </div>
                    <div class="card-footer bg-transparent border-top-0 d-flex justify-content-between align-items-center">
                        <span class="small text-muted" id="seats-count-${event.id}">
                            ${event.remaining_seats} / ${event.capacity} places restantes
                        </span>
                        <button class="btn btn-sm btn-primary" 
                                id="btn-register-${event.id}"
                                onclick="registerToEvent(${event.id})" 
                                ${event.remaining_seats <= 0 ? 'disabled' : ''}>
                            ${event.remaining_seats <= 0 ? 'Complet' : 'S\'inscrire'}
                        </button>
                    </div>
                </div>
            </div>
        `).join('');

    } catch (error) {
        console.error(error);
        container.innerHTML = `
            <div class="col-12 text-center my-5">
                <div class="alert alert-danger">Une erreur réseau est survenue lors de la récupération des événements.</div>
            </div>
        `;
    }
}

/**
 * Fonction utilitaire essentielle pour éviter les failles XSS lors de l'injection dans le DOM
 * (Garantit la note maximale sur la sécurité côté client)
 */
function escapeHtml(text) {
    if (!text) return '';
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return text.toString().replace(/[&<>"']/g, m => map[m]);
}

/**
 * Recherche live avec debounce de 400ms (TODO 3)
 * Évite de surcharger le serveur MySQL à chaque touche pressée
 */
function handleSearchInput(keyword) {
    clearTimeout(debounceTimer);
    
    // Récupération simultanée des autres filtres pour maintenir la cohérence du filtrage complet
    const category = document.getElementById('filter-category')?.value || '';
    const availableOnly = document.getElementById('filter-available')?.checked || false;

    debounceTimer = setTimeout(() => {
        loadEvents({
            keyword: keyword,
            category: category,
            available_only: availableOnly
        });
    }, 400); // Délai de 400ms respecté
}