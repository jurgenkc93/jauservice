export const IMAGE_LIMIT = 33;
export const DOCUMENT_LIMIT = 5;
let connection;
export function database() {
    if (!connection) connection = new Promise((resolve, reject) => {
        const request = indexedDB.open('jauservice-memories', 1);
        request.onupgradeneeded = () => request.result.createObjectStore('profiles', { keyPath: 'id' });
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => { connection = null; reject(request.error); };
        request.onblocked = () => reject(new Error('Cierra otras pestañas del proyecto y vuelve a intentar.'));
    });
    return connection;
}
export const emptyProfile = id => ({ id: Number(id), stories: [], documents: [] });
export const imageCount = profile => profile.stories.reduce((n, story) => n + story.images.length, 0);
export function checkLimits(profile) {
    if (imageCount(profile) > IMAGE_LIMIT) throw new Error('El límite es de 33 imágenes por persona, sumando todas sus historias.');
    if (profile.documents.length > DOCUMENT_LIMIT) throw new Error('El límite es de 5 documentos por persona.');
}
export async function readProfile(id) {
    const db = await database();
    return new Promise((resolve, reject) => {
        const request = db.transaction('profiles').objectStore('profiles').get(Number(id));
        request.onsuccess = () => resolve(request.result || emptyProfile(id));
        request.onerror = () => reject(request.error);
    });
}
// Read, check the aggregate limits, and write in one transaction (also across tabs).
export async function updateProfile(id, change) {
    const db = await database();
    return new Promise((resolve, reject) => {
        const tx = db.transaction('profiles', 'readwrite');
        const store = tx.objectStore('profiles');
        let result, failure;
        const request = store.get(Number(id));
        request.onsuccess = () => {
            try { result = request.result || emptyProfile(id); change(result); checkLimits(result); store.put(result); }
            catch (error) { failure = error; tx.abort(); }
        };
        tx.oncomplete = () => resolve(result);
        tx.onabort = tx.onerror = () => reject(failure || tx.error || new Error('No se pudo guardar. Revisa el espacio disponible del navegador.'));
    });
}
