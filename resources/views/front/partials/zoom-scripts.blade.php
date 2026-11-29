<script>
    // Agrandissement d'une couverture de galerie : clic n'importe où (ou touche Échap) pour refermer
    function openZoomedImage(imageSrc) {
        closeZoom();
        const zoomedImage = document.createElement("div");
        zoomedImage.classList.add("zoomed-wrapper");
        zoomedImage.title = "Refermer";
        zoomedImage.innerHTML = `<span class="close-btn" title="Refermer">&times;</span>
            <img src="${imageSrc}" class="zoomed-img" alt="couverture" title="Refermer">`;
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
