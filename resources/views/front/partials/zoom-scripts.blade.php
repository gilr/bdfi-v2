<script>
    // Agrandissement d'une couverture de galerie : clic n'importe où (ou touche Échap) pour refermer.
    // Avec url : lien « Voir la fiche » en bas, vers la page publication.
    // Avec nav = { prev, next } : flèches de navigation ; chaque fonction renvoie (promesse) la couverture { src, url } à afficher.
    function openZoomedImage(imageSrc, url = null, nav = null) {
        closeZoom();
        const zoomedImage = document.createElement("div");
        zoomedImage.classList.add("zoomed-wrapper");
        zoomedImage.title = "Refermer";
        zoomedImage.innerHTML = `<span class="close-btn" title="Refermer">&times;</span>
            <img src="${imageSrc}" class="zoomed-img" alt="couverture" title="Refermer">`;
        if (url) {
            const link = document.createElement("a");
            link.className = "zoomed-link";
            link.href = url;
            link.textContent = "Voir la fiche";
            link.title = "Aller vers la page publication";
            link.addEventListener("click", (event) => event.stopPropagation());
            zoomedImage.appendChild(link);
        }
        if (nav) {
            [["prev", "Précédente", "❮"], ["next", "Suivante", "❯"]].forEach(([name, title, label]) => {
                const button = document.createElement("button");
                button.type = "button";
                button.className = "zoomed-nav zoomed-" + name;
                button.title = title;
                button.textContent = label;
                button.addEventListener("click", async (event) => {
                    event.stopPropagation();
                    const cover = await nav[name]();
                    zoomedImage.querySelector(".zoomed-img").src = cover.src;
                    const link = zoomedImage.querySelector(".zoomed-link");
                    if (link) {
                        link.href = cover.url;
                    }
                });
                zoomedImage.appendChild(button);
            });
        }
        zoomedImage.addEventListener("click", closeZoom);
        document.body.appendChild(zoomedImage);
        document.addEventListener("keydown", closeZoomOnEscape);
    }
    function closeZoom() {
        document.querySelectorAll(".zoomed-wrapper").forEach(el => el.remove());
        document.removeEventListener("keydown", closeZoomOnEscape);
    }
    function closeZoomOnEscape(event) {
        if (event.key === "Escape") {
            closeZoom();
        }
    }
</script>
