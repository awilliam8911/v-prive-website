document.addEventListener("DOMContentLoaded", function () {
  const galleryImages = document.querySelectorAll(
    ".gallery-image, .more-indicator"
  );
  const lightbox = document.querySelector(".gallery-lightbox");
  const closeBtn = document.querySelector(".close-lightbox");
  const imagesContainer = document.querySelector(".lightbox-images");

  if (galleryImages.length && lightbox) {
    galleryImages.forEach((element) => {
      element.addEventListener("click", function (e) {
        const imgElement = this.classList.contains("more-indicator")
          ? this.querySelector(".gallery-image")
          : this;

        const index = parseInt(imgElement.getAttribute("data-index"));
        const lightboxImages = lightbox.querySelectorAll("img");

        if (lightboxImages[index]) {
          lightbox.style.display = "block";
          lightboxImages[index].scrollIntoView({
            behavior: "smooth",
            block: "center",
          });
        }
      });
    });

    closeBtn.addEventListener("click", function () {
      lightbox.style.display = "none";
    });

    imagesContainer.addEventListener("click", function (e) {
      if (e.target === imagesContainer) {
        lightbox.style.display = "none";
      }
    });
  }
});
