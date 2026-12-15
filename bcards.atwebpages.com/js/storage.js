// ============================================
// IndexedDB Promise Wrapper for Card & Image Storage
// ============================================

const DB_NAME = 'BusinessCardDB';
const DB_VERSION = 2; // Incremented to add 'images' store
const CARD_STORE = 'cards';
const IMAGE_STORE = 'images';

let db = null;

function generateId() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
        return window.crypto.randomUUID();
    }
    return Date.now().toString(36) + Math.random().toString(36).substring(2, 10);
}

function openDB() {
    return new Promise((resolve, reject) => {
        if (db) {
            resolve(db);
            return;
        }

        const request = indexedDB.open(DB_NAME, DB_VERSION);

        request.onupgradeneeded = (event) => {
            const database = event.target.result;
            if (!database.objectStoreNames.contains(CARD_STORE)) {
                const cardStore = database.createObjectStore(CARD_STORE, { keyPath: 'id' });
                cardStore.createIndex('name', 'name', { unique: false });
                cardStore.createIndex('company', 'company', { unique: false });
            }
            if (!database.objectStoreNames.contains(IMAGE_STORE)) {
                database.createObjectStore(IMAGE_STORE, { keyPath: 'id' });
            }
        };

        request.onsuccess = (event) => {
            db = event.target.result;
            resolve(db);
        };

        request.onerror = (event) => {
            reject(new Error(`IndexedDB error: ${event.target.error}`));
        };
    });
}

function withStore(storeName, mode, callback) {
    return openDB().then((database) => {
        return new Promise((resolve, reject) => {
            const transaction = database.transaction(storeName, mode);
            const store = transaction.objectStore(storeName);
            let callbackResult;

            try {
                callbackResult = callback(store);
            } catch (err) {
                reject(err);
                return;
            }

            if (callbackResult && typeof callbackResult.then === 'function') {
                callbackResult.then(resolve, reject);
            } else {
                resolve(callbackResult);
            }

            transaction.onerror = (event) => {
                reject(new Error(`Transaction error: ${event.target.error}`));
            };
        });
    });
}

// ---------- Card Functions (unchanged) ----------
export function saveCard(cardObject) {
    const cardToSave = {
        ...cardObject,
        id: cardObject.id || generateId(),
        createdAt: cardObject.createdAt || new Date().toISOString(),
    };
    return withStore(CARD_STORE, 'readwrite', (store) => {
        return new Promise((resolve, reject) => {
            const request = store.add(cardToSave);
            request.onsuccess = () => resolve(cardToSave.id);
            request.onerror = (e) => reject(e.target.error);
        });
    });
}

export function getAllCards() {
    return withStore(CARD_STORE, 'readonly', (store) => {
        return new Promise((resolve, reject) => {
            const request = store.getAll();
            request.onsuccess = () => resolve(request.result || []);
            request.onerror = (e) => reject(e.target.error);
        });
    });
}

export function getCard(id) {
    return withStore(CARD_STORE, 'readonly', (store) => {
        return new Promise((resolve, reject) => {
            const request = store.get(id);
            request.onsuccess = () => resolve(request.result);
            request.onerror = (e) => reject(e.target.error);
        });
    });
}

export function updateCard(id, updatedCardObject) {
    const cardToUpdate = {
        ...updatedCardObject,
        id: id,
        updatedAt: new Date().toISOString(),
    };
    return withStore(CARD_STORE, 'readwrite', (store) => {
        return new Promise((resolve, reject) => {
            const request = store.put(cardToUpdate);
            request.onsuccess = () => resolve();
            request.onerror = (e) => reject(e.target.error);
        });
    });
}

export function deleteCard(id) {
    return withStore(CARD_STORE, 'readwrite', (store) => {
        return new Promise((resolve, reject) => {
            const request = store.delete(id);
            request.onsuccess = () => resolve();
            request.onerror = (e) => reject(e.target.error);
        });
    });
}

// ---------- Image Functions (new) ----------

/**
 * Save an image Blob and return its generated ID.
 * @param {Blob} blob - The image blob (JPEG/PNG etc.)
 * @returns {Promise<string>} The image ID.
 */
export function saveImage(blob) {
    const id = generateId();
    return withStore(IMAGE_STORE, 'readwrite', (store) => {
        return new Promise((resolve, reject) => {
            const request = store.put({ id, blob });
            request.onsuccess = () => resolve(id);
            request.onerror = (e) => reject(e.target.error);
        });
    });
}

/**
 * Retrieve an image Blob by its ID.
 * @param {string} id - The image ID.
 * @returns {Promise<Blob|undefined>} The blob or undefined if not found.
 */
export function getImage(id) {
    return withStore(IMAGE_STORE, 'readonly', (store) => {
        return new Promise((resolve, reject) => {
            const request = store.get(id);
            request.onsuccess = () => resolve(request.result?.blob);
            request.onerror = (e) => reject(e.target.error);
        });
    });
}

/**
 * Delete an image by its ID.
 * @param {string} id - The image ID to delete.
 * @returns {Promise<void>}
 */
export function deleteImage(id) {
    return withStore(IMAGE_STORE, 'readwrite', (store) => {
        return new Promise((resolve, reject) => {
            const request = store.delete(id);
            request.onsuccess = () => resolve();
            request.onerror = (e) => reject(e.target.error);
        });
    });
}