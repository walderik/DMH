// Bläddring och förstoring i bildspelet på ett hus sida. HTML-koden skapas i common/house_gallery.php
document.querySelectorAll(".house-gallery").forEach(gallery => {
    const main = gallery.querySelector(".house-gallery-main");
    if (!main) return;
    const thumbs = [...gallery.querySelectorAll(".house-gallery-thumbs button")];
    const dialog = gallery.querySelector("dialog");
    let current = 0;
    
    const show = index => {
        current = (index + thumbs.length) % thumbs.length;
        const src = thumbs[current].querySelector("img").src;
        const photographer = thumbs[current].dataset.photographer;
        main.querySelector("img").src = src;
        dialog.querySelector("img").src = src;
        gallery.querySelector(".house-gallery-photographer").textContent = photographer;
        dialog.querySelector("span").textContent = (current + 1) + " av " + thumbs.length + (photographer ? ", " + photographer : "");
        thumbs.forEach((thumb, i) => thumb.setAttribute("aria-current", i == current));
    };
    
    thumbs.forEach((thumb, i) => thumb.addEventListener("click", () => show(i)));
    main.addEventListener("click", () => {
        show(current);
        dialog.showModal();
    });
    dialog.querySelectorAll("[data-step]").forEach(button => {
        button.hidden = thumbs.length == 1;
        button.addEventListener("click", () => show(current + Number(button.dataset.step)));
    });
    dialog.querySelector("[data-close]").addEventListener("click", () => dialog.close());
    dialog.addEventListener("click", event => { if (event.target == dialog) dialog.close(); });
    dialog.addEventListener("keydown", event => {
        if (event.key == "ArrowLeft") show(current - 1);
        if (event.key == "ArrowRight") show(current + 1);
    });
});
