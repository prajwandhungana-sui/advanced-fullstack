const PHOTO = { maxSide: 1600, quality: 0.82 };
const THUMBNAIL = { maxSide: 480, quality: 0.7 };

/**
 * Resize a photo in the browser so it uploads quickly on a phone connection,
 * and make the small copy that listing cards use. Drawing the photo again also
 * leaves out its hidden details, such as the GPS position of the seller's home,
 * so the new copy is used even when the original is smaller. If the photo cannot
 * be read, the original file is kept and the server checks it as usual.
 */
export async function shrinkPhoto(file) {
    let bitmap;

    try {
        bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    } catch {
        return { photo: file, thumbnail: null };
    }

    try {
        return {
            photo: (await draw(bitmap, PHOTO, file.name)) ?? file,
            thumbnail: await draw(bitmap, THUMBNAIL, file.name),
        };
    } finally {
        bitmap.close();
    }
}

async function draw(bitmap, { maxSide, quality }, name) {
    const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(bitmap.width * scale));
    canvas.height = Math.max(1, Math.round(bitmap.height * scale));

    const context = canvas.getContext('2d');
    context.fillStyle = '#ffffff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));

    return blob && new File([blob], name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
}
