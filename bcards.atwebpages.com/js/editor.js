// ============================================
// Logo Upload & Crop Modal Logic
// ============================================

import { saveImage, deleteImage } from './storage.js';
import { showToast } from './app.js'; // assuming app.js exports showToast

let currentCropImage = null;      // Image object for cropping
let cropState = {
    scale: 1,
    offsetX: 0,
    offsetY: 0,
    selectionX: 0,   // selection box position in container
    selectionY: 0,
    isDragging: false,
    dragStartX: 0,
    dragStartY: 0,
    origSelectionX: 0,
    origSelectionY: 0,
};

const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5 MB

/**
 * Initialize logo upload functionality.
 * @param {object} context - Object containing references to DOM elements and current card data.
 */
export function initLogoUpload(context) {
    const {
        logoUploadBtn,
        logoRemoveBtn,
        logoPreview,
        cropModal,
        cropCanvas,
        cropSelection,
        zoomSlider,
        circularToggle,
        cancelCropBtn,
        applyCropBtn,
        currentCardData,
        onLogoUpdated, // callback to refresh preview
    } = context;

    // Click handler for upload button
    logoUploadBtn.addEventListener('click', () => {
        const fileInput = document.createElement('input');
        fileInput.type = 'file';
        fileInput.accept = 'image/*';
        fileInput.onchange = (e) => handleFileSelect(e.target.files[0], context);
        fileInput.click();
    });

    // Remove button
    logoRemoveBtn.addEventListener('click', async () => {
        if (currentCardData.logoImageId) {
            try {
                await deleteImage(currentCardData.logoImageId);
            } catch (err) {
                console.error('Error deleting old image:', err);
            }
            delete currentCardData.logoImageId;
            delete currentCardData.logoIsCircular;
            updateLogoPreview(null, logoPreview);
            logoRemoveBtn.style.display = 'none';
            onLogoUpdated();
        }
    });

    // Modal controls
    cancelCropBtn.addEventListener('click', closeCropModal);
    applyCropBtn.addEventListener('click', applyCrop);

    // Zoom slider
    zoomSlider.addEventListener('input', () => {
        cropState.scale = parseFloat(zoomSlider.value);
        drawCropCanvas();
    });

    // Circular toggle (no action needed until apply, but we store the state)
    // Drag selection box
    cropSelection.addEventListener('mousedown', startDrag);
    document.addEventListener('mousemove', drag);
    document.addEventListener('mouseup', endDrag);
}

async function handleFileSelect(file, context) {
    if (!file) return;

    if (file.size > MAX_FILE_SIZE) {
        showToast('File too large (max 5MB)');
        return;
    }

    if (!file.type.startsWith('image/')) {
        showToast('Please select an image file');
        return;
    }

    // Read file as data URL
    const reader = new FileReader();
    reader.onload = async (e) => {
        const img = new Image();
        img.onload = () => {
            currentCropImage = img;
            openCropModal(context);
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
}

function openCropModal(context) {
    const { cropModal } = context;
    cropModal.style.display = 'flex';
    // Reset crop state
    cropState.scale = 1;
    cropState.offsetX = 0;
    cropState.offsetY = 0;
    // Center selection box
    const container = document.getElementById('cropContainer');
    const selection = document.getElementById('cropSelection');
    const selSize = selection.offsetWidth; // 150px
    cropState.selectionX = (container.offsetWidth - selSize) / 2;
    cropState.selectionY = (container.offsetHeight - selSize) / 2;
    selection.style.left = cropState.selectionX + 'px';
    selection.style.top = cropState.selectionY + 'px';
    // Reset zoom slider
    document.getElementById('zoomSlider').value = 1;
    document.getElementById('circularToggle').checked = false;
    drawCropCanvas();
}

function closeCropModal() {
    document.getElementById('cropModal').style.display = 'none';
    currentCropImage = null;
}

function drawCropCanvas() {
    const canvas = document.getElementById('cropCanvas');
    const ctx = canvas.getContext('2d');
    const container = document.getElementById('cropContainer');

    canvas.width = container.offsetWidth;
    canvas.height = container.offsetHeight;

    ctx.clearRect(0, 0, canvas.width, canvas.height);

    if (!currentCropImage) return;

    const img = currentCropImage;
    const scale = cropState.scale;
    const imgWidth = img.naturalWidth * scale;
    const imgHeight = img.naturalHeight * scale;

    // Center image by default (offset is relative to centered position)
    const offsetX = cropState.offsetX + (canvas.width - imgWidth) / 2;
    const offsetY = cropState.offsetY + (canvas.height - imgHeight) / 2;

    ctx.drawImage(img, offsetX, offsetY, imgWidth, imgHeight);

    // Draw selection rectangle overlay (handled by CSS div, no need to redraw)
}

function startDrag(e) {
    cropState.isDragging = true;
    cropState.dragStartX = e.clientX;
    cropState.dragStartY = e.clientY;
    cropState.origSelectionX = cropState.selectionX;
    cropState.origSelectionY = cropState.selectionY;
    e.preventDefault();
}

function drag(e) {
    if (!cropState.isDragging) return;
    const dx = e.clientX - cropState.dragStartX;
    const dy = e.clientY - cropState.dragStartY;
    const container = document.getElementById('cropContainer');
    const selection = document.getElementById('cropSelection');
    const selSize = selection.offsetWidth;

    let newX = cropState.origSelectionX + dx;
    let newY = cropState.origSelectionY + dy;

    // Bound within container
    newX = Math.max(0, Math.min(newX, container.offsetWidth - selSize));
    newY = Math.max(0, Math.min(newY, container.offsetHeight - selSize));

    cropState.selectionX = newX;
    cropState.selectionY = newY;
    selection.style.left = newX + 'px';
    selection.style.top = newY + 'px';
}

function endDrag() {
    cropState.isDragging = false;
}

async function applyCrop(context) {
    if (!currentCropImage) return;

    const container = document.getElementById('cropContainer');
    const canvas = document.getElementById('cropCanvas');
    const ctx = canvas.getContext('2d');
    const selection = document.getElementById('cropSelection');
    const selSize = selection.offsetWidth;

    // Compute crop rectangle in canvas coordinates
    const cropX = cropState.selectionX;
    const cropY = cropState.selectionY;

    // Map canvas coordinates to original image coordinates
    const scale = cropState.scale;
    const img = currentCropImage;
    const imgWidth = img.naturalWidth * scale;
    const imgHeight = img.naturalHeight * scale;
    const offsetX = cropState.offsetX + (canvas.width - imgWidth) / 2;
    const offsetY = cropState.offsetY + (canvas.height - imgHeight) / 2;

    const srcX = (cropX - offsetX) / scale;
    const srcY = (cropY - offsetY) / scale;
    const srcSize = selSize / scale;

    // Create output canvas
    const outCanvas = document.createElement('canvas');
    outCanvas.width = selSize;
    outCanvas.height = selSize;
    const outCtx = outCanvas.getContext('2d');
    outCtx.drawImage(img, srcX, srcY, srcSize, srcSize, 0, 0, selSize, selSize);

    // Convert to blob
    const blob = await new Promise(resolve => outCanvas.toBlob(resolve, 'image/jpeg', 0.9));

    // Save the new image
    try {
        const newImageId = await saveImage(blob);
        const { currentCardData, logoPreview, logoRemoveBtn, onLogoUpdated } = context;

        // Delete old image if exists
        if (currentCardData.logoImageId) {
            try { await deleteImage(currentCardData.logoImageId); } catch (err) { console.error(err); }
        }

        currentCardData.logoImageId = newImageId;
        currentCardData.logoIsCircular = document.getElementById('circularToggle').checked;

        // Update logo preview in edit panel
        updateLogoPreview(URL.createObjectURL(blob), logoPreview);
        logoRemoveBtn.style.display = 'inline-block';

        closeCropModal();
        onLogoUpdated();
    } catch (err) {
        console.error('Error saving image:', err);
        showToast('Error saving image');
    }
}

function updateLogoPreview(imageUrl, logoPreview) {
    logoPreview.innerHTML = '';
    if (imageUrl) {
        const img = document.createElement('img');
        img.src = imageUrl;
        if (currentCardData?.logoIsCircular) {
            img.style.borderRadius = '50%';
        }
        logoPreview.appendChild(img);
    } else {
        logoPreview.innerHTML = '<span>No logo</span>';
    }
}