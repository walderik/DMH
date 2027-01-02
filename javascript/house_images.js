// Laddar upp flera bilder på ett hus. Bilderna förminskas och skickas en i taget,
// så att många bilder inte slår i serverns gräns för hur mycket som får skickas på en gång.
{
    const form = document.getElementById("house_images_upload");
    const input = document.getElementById("upload");
    const status = document.getElementById("upload_status");
    const button = form.querySelector("[type=submit]");
    const page = location.pathname + "?id=" + form.elements["houseId"].value;
    input.multiple = true; // Utan JavaScript laddas en bild upp åt gången
    
    const upload = async file => {
        const small = await shrinkImage(file);
        if (small.size > SHRINK_MAX_UPLOAD) return tooLargeText(file);
        const data = new FormData(form);
        data.set("upload", small);
        data.set("ajax", "1");
        try {
            const response = await fetch(form.action, {method: "POST", body: data});
            const result = await response.json();
            return result.error ? file.name + ": " + result.error : null;
        } catch (e) {
            return file.name + " kunde inte laddas upp. Kontrollera att du är inloggad och försök igen.";
        }
    };
    
    form.addEventListener("submit", async event => {
        event.preventDefault();
        const files = [...input.files];
        const errors = [];
        button.disabled = true;
        status.className = "";
        for (let i = 0; i < files.length; i++) {
            status.textContent = "Laddar upp bild " + (i + 1) + " av " + files.length + " …";
            const error = await upload(files[i]);
            if (error) errors.push(error);
        }
        button.disabled = false;
        
        if (errors.length == 0) {
            location.replace(page + "&message=image_uploaded");
            return;
        }
        status.className = "error";
        status.textContent = errors.join("\n");
        input.value = "";
        if (errors.length < files.length) {
            const link = document.createElement("a");
            link.href = page;
            link.textContent = "Visa bilderna som laddades upp";
            status.append("\n", link);
        }
    });
}
