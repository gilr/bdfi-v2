<style>
.image-container {
    position: relative;
    display: inline-block;
}

.thumbnail {
    width: 200px; /* Taille normale */
    cursor: pointer;
}

.zoom-icon {
    position: absolute;
    top: 10px;
    right: -10px;
    font-size: 18px;
    background: rgba(160, 160, 160, 0.7);
    color: white;
    padding: 5px;
    border-radius: 50%;
    cursor: pointer;
    display: none;
}

.image-container:hover .zoom-icon {
    display: block;
}

/* Ombre au survol d'une image cliquable (comme la couverture de la fiche ouvrage) */
.hover-shadow {
    transition: 0.3s;
}
.hover-shadow:hover {
    box-shadow: 0 4px 8px 0 rgba(0, 0, 0, 0.2), 0 6px 12px 0 rgba(0, 0, 0, 0.19);
    cursor: pointer;
}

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

</style>
