// Förminskar stora bilder i webbläsaren innan de laddas upp.
// Används automatiskt på formulär där filfältet har attributet data-shrink, och av house_images.js.

const SHRINK_MAX_SIDE = 1920; // Samma värde finns i models/image.php
const SHRINK_KEEP_SIZE = 0.5 * 1024 * 1024; // Mindre filer än så behålls som de är
const SHRINK_MAX_UPLOAD = 5 * 1024 * 1024; // Servern tar inte emot större filer

// Returnerar en förminskad fil, eller originalet om det inte behövs eller inte går
async function shrinkImage(file) {
    let url;
    try {
        url = URL.createObjectURL(file);
        const img = new Image();
        img.src = url;
        await img.decode();
        
        const scale = Math.min(1, SHRINK_MAX_SIDE / Math.max(img.naturalWidth, img.naturalHeight));
        if (scale == 1 && file.size <= SHRINK_KEEP_SIZE) return file;
        
        const canvas = document.createElement("canvas");
        canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
        const context = canvas.getContext("2d");
        context.fillStyle = "#fff"; // Jpg har ingen genomskinlighet
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(img, 0, 0, canvas.width, canvas.height);
        
        const blob = await new Promise(resolve => canvas.toBlob(resolve, "image/jpeg", 0.85));
        if (!blob || (scale == 1 && blob.size >= file.size)) return file;
        return new File([blob], file.name.replace(/\.[^.]*$/, "") + ".jpg", {type: "image/jpeg"});
    } catch (e) {
        return file; // Servern avgör om filen går att ta emot
    } finally {
        if (url) URL.revokeObjectURL(url);
    }
}

function tooLargeText(file) {
    return file.name + " är för stor och gick inte att förminska. Gränsen är 5 MB.";
}

document.querySelectorAll("input[type=file][data-shrink]").forEach(input => {
    const form = input.form;
    const button = form.querySelector("[type=submit]");
    
    form.addEventListener("submit", async event => {
        event.preventDefault();
        button.disabled = true;
        const file = await shrinkImage(input.files[0]);
        if (file.size > SHRINK_MAX_UPLOAD) {
            alert(tooLargeText(file));
            button.disabled = false;
            return;
        }
        const files = new DataTransfer();
        files.items.add(file);
        input.files = files.files;
        // Knappen i formuläret heter submit, så form.submit() går inte att anropa direkt
        HTMLFormElement.prototype.submit.call(form);
    });
    
    // Gör knappen klickbar igen om man backar till sidan
    window.addEventListener("pageshow", () => { button.disabled = false; });
});
