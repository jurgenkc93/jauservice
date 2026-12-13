export const IMAGE_LIMIT = 33;
export const DOCUMENT_LIMIT = 5;
let connection;
export function database() {
    if (!connection) connection = new Promise((resolve, reject) => {
        const request = indexedDB.open(globalThis.JauSession?.user?'jauservice-memories-'+globalThis.JauSession.user.id+'-'+globalThis.JauSession.treeId:'jauservice-memories', 1);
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
    if (globalThis.JauSession?.user) return remoteProfile(id);
    const db = await database();
    return new Promise((resolve, reject) => {
        const request = db.transaction('profiles').objectStore('profiles').get(Number(id));
        request.onsuccess = () => resolve(request.result || emptyProfile(id));
        request.onerror = () => reject(request.error);
    });
}
// Read, check the aggregate limits, and write in one transaction (also across tabs).
export async function updateProfile(id, change) {
    if (globalThis.JauSession?.user) {
        const profile = await remoteProfile(id);
        change(profile);
        checkLimits(profile);
        return saveRemoteProfile(id, profile);
    }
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
        tx.oncomplete = () => {globalThis.JauTelemetry?.record('demo.memories.saved');resolve(result);};
        tx.onabort = tx.onerror = () => reject(failure || tx.error || new Error('No se pudo guardar. Revisa el espacio disponible del navegador.'));
    });
}

const remoteUrl = id => `/api/trees/${globalThis.JauSession.treeId}/people/${Number(id)}/memories`;
async function jsonResponse(response) {
    const data = await response.json();
    if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'No se pudo guardar el archivo familiar.');
    return data;
}
async function hydrate(profile) {
    // Keep size metadata for the existing gallery; fetch original Blobs only for the portrait editor.
    // Images and documents use authenticated URLs and never enter localStorage.
    for (const story of profile.stories) for (const image of story.images) {
        image.blob = {size: image.size};
    }
    for (const doc of profile.documents) doc.blob = {size: doc.size};
    return profile;
}
async function remoteProfile(id) {
    return hydrate(await jsonResponse(await fetch(remoteUrl(id), {credentials:'same-origin', headers:{Accept:'application/json'}})));
}
export async function saveRemoteProfile(id, profile, importing = false) {
    const data = new FormData();
    const copy = {...profile, stories:profile.stories.map(s => ({...s, images:s.images.map(i => ({...i}))})), documents:profile.documents.map(d => ({...d}))};
    for (const item of [...copy.stories.flatMap(s => s.images), ...copy.documents]) {
        if (!item.url && item.blob instanceof Blob) data.append(`files[${item.id}]`, item.blob, item.name);
        delete item.blob;
    }
    data.append('profile', JSON.stringify(copy));
    if (importing) data.append('import', '1');
    return hydrate(await jsonResponse(await fetch(remoteUrl(id), {method:'POST', credentials:'same-origin',
        headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}, body:data})));
}

// Read only: never upgrade, rewrite or remove an original browser profile.
export async function readBrowserProfiles(name) {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(name);
        let missing = false;
        request.onupgradeneeded = () => { missing = true; request.transaction.abort(); };
        request.onerror = () => missing ? resolve([]) : reject(request.error);
        request.onsuccess = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains('profiles')) { db.close(); resolve([]); return; }
            const tx = db.transaction('profiles');
            const all = tx.objectStore('profiles').getAll();
            all.onsuccess = () => resolve(all.result);
            all.onerror = () => reject(all.error);
            tx.oncomplete = tx.onabort = () => db.close();
        };
    });
}
