// MiniShop : thème, galerie, panier et aperçu des fichiers. Le site reste utilisable sans ce script.
const mouvementReduit = matchMedia('(prefers-reduced-motion: reduce)');

/* ---------- Thème clair / sombre, sans recharger la page ---------- */
const boutonTheme = document.getElementById('theme-toggle');

function appliquerTheme(theme) {
    document.documentElement.dataset.bsTheme = theme;
}

// Le paramètre ?theme= ne sert plus une fois la page affichée.
const adresse = new URL(location.href);
if (adresse.searchParams.has('theme')) {
    adresse.searchParams.delete('theme');
    history.replaceState(history.state, '', adresse);
}

boutonTheme.addEventListener('click', (event) => {
    if (event.ctrlKey || event.metaKey || event.shiftKey) {
        return;
    }
    event.preventDefault();

    const theme = document.documentElement.dataset.bsTheme === 'dark' ? 'light' : 'dark';
    document.cookie = `theme=${theme}; path=/; max-age=${30 * 24 * 3600}; samesite=lax`;

    if (!document.startViewTransition || mouvementReduit.matches) {
        appliquerTheme(theme);
        return;
    }

    // Le nouveau thème s'ouvre en cercle depuis le bouton.
    const zone = boutonTheme.getBoundingClientRect();
    const x = zone.left + zone.width / 2;
    const y = zone.top + zone.height / 2;
    const rayon = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));

    document.documentElement.classList.add('theme-change');
    const transition = document.startViewTransition(() => appliquerTheme(theme));
    transition.ready.then(() => {
        document.documentElement.animate(
            { clipPath: [`circle(0 at ${x}px ${y}px)`, `circle(${rayon}px at ${x}px ${y}px)`] },
            { duration: 420, easing: 'ease-out', pseudoElement: '::view-transition-new(root)' }
        );
    }).catch(() => {});
    transition.finished.finally(() => document.documentElement.classList.remove('theme-change'));
});

// Retour arrière : la page gardée en mémoire reprend le thème actuel.
addEventListener('pageshow', (event) => {
    const cookie = document.cookie.match(/(?:^|; )theme=(light|dark)/);
    if (event.persisted && cookie) {
        appliquerTheme(cookie[1]);
    }
});

/* ---------- Petit rebond du panier quand un article s'ajoute ---------- */
const lienPanier = document.getElementById('cart-link');
const nombre = Number(lienPanier.dataset.count);
if (nombre > Number(sessionStorage.getItem('panier') ?? nombre)) {
    lienPanier.classList.add('cart-bump');
}
sessionStorage.setItem('panier', nombre);

/* ---------- Galerie de la page produit ---------- */
document.querySelectorAll('[data-gallery]').forEach((galerie) => {
    const piste = galerie.querySelector('.gallery-track');
    const miniatures = [...galerie.querySelectorAll('.gallery-thumbs button')];
    const precedent = galerie.querySelector('.prev');
    const suivant = galerie.querySelector('.next');
    if (miniatures.length === 0) {
        return;
    }

    const actuel = () => Math.round(piste.scrollLeft / piste.clientWidth);

    // Vue demandée : permet de cliquer vite sans attendre la fin du défilement.
    let cible = 0;
    let finDefilement;

    function aller(index) {
        cible = Math.max(0, Math.min(index, miniatures.length - 1));
        piste.scrollTo({
            left: cible * piste.clientWidth,
            behavior: mouvementReduit.matches ? 'auto' : 'smooth',
        });
    }

    function actualiser() {
        const index = actuel();
        miniatures.forEach((bouton, i) => bouton.setAttribute('aria-current', i === index));
        precedent.disabled = index === 0;
        suivant.disabled = index === miniatures.length - 1;
        // Une vidéo qui n'est plus à l'écran s'arrête.
        [...piste.children].forEach((vue, i) => {
            if (i !== index) {
                vue.querySelector('video')?.pause();
            }
        });
    }

    miniatures.forEach((bouton, i) => bouton.addEventListener('click', () => aller(i)));
    precedent.addEventListener('click', () => aller(cible - 1));
    suivant.addEventListener('click', () => aller(cible + 1));
    piste.addEventListener('scroll', () => {
        actualiser();
        clearTimeout(finDefilement);
        finDefilement = setTimeout(() => { cible = actuel(); }, 150);
    }, { passive: true });
    actualiser();
});

/* ---------- Aperçu des fichiers avant l'envoi (admin) ---------- */
const champMedias = document.getElementById('medias');
if (champMedias) {
    const apercu = document.getElementById('medias-apercu');
    const erreur = document.getElementById('medias-erreur');
    const zoneDepot = champMedias.closest('.drop-zone');
    const limites = champMedias.dataset;
    const enMo = (octets) => Math.floor(octets / 1024 / 1024) + ' Mo';

    function verifier(fichiers) {
        const acceptes = champMedias.accept.split(',');
        for (const f of fichiers) {
            const max = Number(f.type.startsWith('video/') ? limites.maxVideo : limites.maxImage);
            if (!acceptes.includes(f.type)) {
                return `${f.name} : format non accepté.`;
            }
            if (f.size > max) {
                return `${f.name} : fichier trop lourd (${enMo(max)} maximum).`;
            }
        }
        if (fichiers.length > Number(limites.maxFiles)) {
            return `${limites.maxFiles} fichiers maximum par envoi.`;
        }
        // Marge pour les autres champs du formulaire.
        if (fichiers.reduce((total, f) => total + f.size, 0) > Number(limites.maxTotal) - 200000) {
            return `L'envoi dépasse ${enMo(Number(limites.maxTotal))} au total. Envoyez les fichiers en plusieurs fois.`;
        }
        return '';
    }

    champMedias.addEventListener('change', () => {
        apercu.querySelectorAll('img, video').forEach((el) => URL.revokeObjectURL(el.src));
        apercu.replaceChildren();

        const fichiers = [...champMedias.files];
        const message = verifier(fichiers);
        erreur.textContent = message;
        champMedias.setCustomValidity(message);

        fichiers.forEach((f) => {
            const carte = document.createElement('div');
            carte.className = 'media-item';
            const vue = document.createElement(f.type.startsWith('video/') ? 'video' : 'img');
            vue.src = URL.createObjectURL(f);
            const nom = document.createElement('p');
            nom.textContent = f.name;
            carte.append(vue, nom);
            apercu.append(carte);
        });
    });

    ['dragenter', 'dragover'].forEach((type) => zoneDepot.addEventListener(type, (event) => {
        event.preventDefault();
        zoneDepot.classList.add('dragging');
    }));
    ['dragleave', 'drop'].forEach((type) => zoneDepot.addEventListener(type, () => zoneDepot.classList.remove('dragging')));
    zoneDepot.addEventListener('drop', (event) => {
        event.preventDefault();
        if (event.dataTransfer.files.length) {
            champMedias.files = event.dataTransfer.files;
            champMedias.dispatchEvent(new Event('change'));
        }
    });
}
