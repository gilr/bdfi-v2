<style>
.image-container {
    position: relative;
    display: inline-block;
}

.thumbnail {
    width: 200px; /* Taille normale */
    cursor: pointer;
}

/* Couverture de galerie : un clic l'agrandit */
.cursor-zoom { cursor: zoom-in; }

/* Icône livre (lien vers la page publication) : en haut à droite de la couverture, visible au survol */
.book-icon {
    position: absolute;
    top: 10px;
    right: -10px;
    background: rgba(160, 160, 160, 0.2);
    padding: 4px;
    border-radius: 50%;
    display: none;
}
.book-icon img { height: 20px; transition: filter 0.2s; }
/* Survol : c'est le livre lui-même qui vire au violet (le fond ne change pas) */
.book-icon:hover img { filter: sepia(1) saturate(5) hue-rotate(240deg) brightness(0.6); }
.image-container:hover .book-icon { display: block; }

/* Écran tactile (pas de survol) : icône toujours visible */
@media (hover: none) {
    .book-icon { display: block; }
}

/* Ombre au survol d'une image cliquable (comme la couverture de la fiche ouvrage) */
.hover-shadow {
    transition: 0.3s;
}
.hover-shadow:hover {
    box-shadow: 0 4px 8px 0 rgba(0, 0, 0, 0.2), 0 6px 12px 0 rgba(0, 0, 0, 0.19);
    cursor: pointer;
}
.hover-shadow.cursor-zoom:hover { cursor: zoom-in; }

/* Couverture agrandie : même comportement que l'agrandissement de la fiche ouvrage (cover-slide) :
   l'image tient toujours dans l'écran, la croix reste visible, et un clic n'importe où referme. */
.zoomed-wrapper {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.8);
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 25px;
    box-sizing: border-box;
    z-index: 1000;
    cursor: pointer;
}

.zoomed-img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    background-color: white;
    box-shadow: 0px 0px 5px 10px rgba(250, 250, 250, 0.8), 0px 0px 10px 15px rgba(50, 50, 250, 0.5);
}

.close-btn {
    position: fixed;
    top: 10px;
    right: 25px;
    z-index: 1001;
    color: white;
    padding: 0px 12px 5px 12px;
    font-size: 35px;
    font-weight: 800;
    line-height: 1.2;
    border-radius: 5px;
    cursor: pointer;
}

.close-btn:hover,
.zoomed-img:hover {
    background-color: rgba(128, 0, 128, 1);
    color: violet;
}

/* Flèches de navigation (facultatives) : même aspect que sur la fiche ouvrage (cover-slide) */
.zoomed-nav {
    position: fixed;
    top: 50%;
    margin-top: -50px;
    z-index: 1001;
    color: white;
    padding: 5px 16px;
    font-size: 35px;
    font-weight: bold;
    transition: 0.6s ease;
    border-radius: 4px;
    user-select: none;
    -webkit-user-select: none;
}
.zoomed-prev { left: max(0px, calc(50% - 500px)); }
.zoomed-next { right: max(0px, calc(50% - 500px)); }
.zoomed-nav:hover {
    background-color: rgba(128, 0, 128, 1);
    color: violet;
}

/* Lien « Voir la fiche » en bas de la couverture agrandie */
.zoomed-link {
    position: fixed;
    bottom: 15px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 1001;
    background: rgba(128, 0, 128, 0.9);
    color: white;
    padding: 6px 16px;
    border-radius: 5px;
    font-weight: 600;
}
.zoomed-link:hover { color: violet; }

</style>
