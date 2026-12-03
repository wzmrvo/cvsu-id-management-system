export const PHOTO_OUTPUT_SIZE = 300;

export const STAFF_PHOTO_PROMPT =
    'Enhance this photo; lessen contrast; lessen saturation; retain facial structure; white background; color correction; lighting correction; change to white polo.';

export function getSquareCrop(width, height) {
    if (
        !Number.isFinite(width) ||
        !Number.isFinite(height) ||
        width < PHOTO_OUTPUT_SIZE ||
        height < PHOTO_OUTPUT_SIZE
    ) {
        return null;
    }

    const size = Math.min(width, height);

    return {
        x: Math.floor((width - size) / 2),
        y: Math.floor((height - size) / 2),
        size,
    };
}

export function createSquarePhotoPreview(image, crop) {
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');

    if (!context) {
        throw new Error('Unable to prepare a square photo preview.');
    }

    canvas.width = PHOTO_OUTPUT_SIZE;
    canvas.height = PHOTO_OUTPUT_SIZE;
    context.drawImage(
        image,
        crop.x,
        crop.y,
        crop.size,
        crop.size,
        0,
        0,
        PHOTO_OUTPUT_SIZE,
        PHOTO_OUTPUT_SIZE,
    );

    return canvas.toDataURL('image/jpeg', 0.92);
}
