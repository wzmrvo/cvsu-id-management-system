const MAX_SIGNATURE_FILE_SIZE = 2 * 1024 * 1024;
const SUPPORTED_SIGNATURE_TYPES = ['image/jpeg', 'image/png'];

export function getSignatureFileError(file) {
    if (!SUPPORTED_SIGNATURE_TYPES.includes(file.type)) {
        return 'Choose a JPG or PNG image.';
    }

    if (file.size > MAX_SIGNATURE_FILE_SIZE) {
        return 'Choose an image no larger than 2 MB.';
    }

    return null;
}
