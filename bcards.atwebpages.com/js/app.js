// ============================================
// Main Application Logic
// ============================================

import { templates, placeholderData, getTemplateById } from './templates.js';
import { renderCard, renderThumbnail, calculateScale, CARD_WIDTH, CARD_HEIGHT } from './renderer.js';
import * as storage from './storage.js';
import { initLogoUpload } from './editor.js';

// ---------- DOM References ----------
const templateGallery = document.getElementById('templateGallery');
const previewCardContainer = document.getElementById('previewCardContainer');
const previewWrapper = document.getElementById('previewWrapper');
const previewLabel = document.getElementById('previewLabel');
const editPanel = document.getElementById('editPanel');
const cardForm = document.getElementById('cardForm');
const saveCardBtn = document.getElementById('saveCardBtn');
const savedCardsList = document.getElementById('savedCardsList');
const noSavedCards = document.getElementById('noSavedCards');
const myCardsSection = document.getElementById('myCardsSection');
const mobileToggleBtn = document.getElementById('mobileMyCardsToggle');
const toastContainer = document.getElementById('toastContainer');

// Form fields
const fieldNameInput = document.getElementById('fieldName');
const fieldTitleInput = document.getElementById('fieldTitle');
const fieldCompanyInput = document.getElementById('fieldCompany');
const fieldPhoneInput = document.getElementById('fieldPhone');
const fieldEmailInput = document.getElementById('fieldEmail');
const fieldWebsiteInput = document.getElementById('fieldWebsite');
const fieldAddressInput = document.getElementById('fieldAddress');

// Logo elements
const logoUploadBtn = document.getElementById('logoUploadBtn');
const logoRemoveBtn = document.getElementById('logoRemoveBtn');
const logoPreview = document.getElementById('logoPreview');
const cropModal = document.getElementById('cropModal');
const cropCanvas = document.getElementById('cropCanvas');
const cropSelection = document.getElementById('cropSelection');
const zoomSlider = document.getElementById('zoomSlider');
const circularToggle = document.getElementById('circularToggle');
const cancelCropBtn = document.getElementById('cancelCropBtn');
const applyCropBtn = document.getElementById('applyCropBtn');

// ---------- State ----------
let selectedTemplateId = templates[0]?.id || null;
let currentCardData = { ...placeholderData };
let savedCards = [];
let currentScale = 1;
let currentLogoObjectUrl = null; // To revoke previous logo object URL

const THUMBNAIL_SCALE = 0.3;
const MAX_PREVIEW_SCALE = 1.6;

// ---------- Initialization ----------
document.addEventListener('DOMContentLoaded', async () => {
    initGallery();
    await updatePreview();
    setupResizeObserver();
    bindFormEvents();
    bindSaveButton();
    await loadSavedCards();
    bindMobileToggle();

    // Initialize logo upload with context
    initLogoUpload({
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
        onLogoUpdated: async () => {
            await updatePreview();
        },
        showToast,
    });
});

// ---------- Gallery ----------
function initGallery() {
    templateGallery.innerHTML = '';
    for (const template of templates) {
        const thumb = document.createElement('button');
        thumb.className = 'template-thumb';
        thumb.dataset.templateId = template.id;
        thumb.setAttribute('aria-label', `Select ${template.name} template`);
        thumb.setAttribute('type', 'button');

        const thumbInner = document.createElement('div');
        thumbInner.className = 'thumb-inner';
        renderThumbnail(template, placeholderData, thumbInner, THUMBNAIL_SCALE);

        const nameLabel = document.createElement('span');
        nameLabel.className = 'thumb-name';
        nameLabel.textContent = template.name;

        thumb.appendChild(thumbInner);
        thumb.appendChild(nameLabel);

        if (template.id === selectedTemplateId) thumb.classList.add('active');

        thumb.addEventListener('click', () => setActiveTemplate(template.id));
        templateGallery.appendChild(thumb);
    }
}

function setActiveTemplate(templateId) {
    if (templateId === selectedTemplateId) return;
    selectedTemplateId = templateId;
    const thumbs = templateGallery.querySelectorAll('.template-thumb');
    thumbs.forEach(thumb => {
        thumb.classList.toggle('active', thumb.dataset.templateId === templateId);
    });
    updatePreview();
}

// ---------- Preview ----------
async function updatePreview() {
    const template = getTemplateById(selectedTemplateId);
    if (!template) return;

    // Revoke previous object URL if any
    if (currentLogoObjectUrl) {
        URL.revokeObjectURL(currentLogoObjectUrl);
        currentLogoObjectUrl = null;
    }

    const { element, objectUrl } = await renderCard(template, currentCardData, previewCardContainer);
    currentLogoObjectUrl = objectUrl;
    previewLabel.textContent = template.name;
    recalculatePreviewScale();
}

function recalculatePreviewScale() {
    const wrapperRect = previewWrapper.getBoundingClientRect();
    const padding = 40;
    const availableWidth = wrapperRect.width - padding;
    const availableHeight = wrapperRect.height - padding;
    const scale = calculateScale(availableWidth, availableHeight, MAX_PREVIEW_SCALE);
    currentScale = scale;

    previewCardContainer.style.width = CARD_WIDTH + 'px';
    previewCardContainer.style.height = CARD_HEIGHT + 'px';
    previewCardContainer.style.transform = `translate(-50%, -50%) scale(${scale})`;
    previewCardContainer.style.transformOrigin = 'top left';
    previewCardContainer.style.left = '50%';
    previewCardContainer.style.top = '50%';
    previewCardContainer.style.position = 'absolute';
}

function setupResizeObserver() {
    if (typeof ResizeObserver === 'undefined') {
        window.addEventListener('resize', recalculatePreviewScale);
        setTimeout(recalculatePreviewScale, 50);
        return;
    }
    const observer = new ResizeObserver(() => recalculatePreviewScale());
    observer.observe(previewWrapper);
    observer.observe(document.querySelector('.app-container'));
}

// ---------- Form Binding ----------
function bindFormEvents() {
    const fields = [
        { input: fieldNameInput, key: 'name' },
        { input: fieldTitleInput, key: 'title' },
        { input: fieldCompanyInput, key: 'company' },
        { input: fieldPhoneInput, key: 'phone' },
        { input: fieldEmailInput, key: 'email' },
        { input: fieldWebsiteInput, key: 'website' },
        { input: fieldAddressInput, key: 'address' },
    ];
    fields.forEach(({ input, key }) => {
        input.addEventListener('input', () => {
            currentCardData[key] = input.value;
            updatePreview();
        });
    });
    updateFormInputs();
}

function updateFormInputs() {
    fieldNameInput.value = currentCardData.name || '';
    fieldTitleInput.value = currentCardData.title || '';
    fieldCompanyInput.value = currentCardData.company || '';
    fieldPhoneInput.value = currentCardData.phone || '';
    fieldEmailInput.value = currentCardData.email || '';
    fieldWebsiteInput.value = currentCardData.website || '';
    fieldAddressInput.value = currentCardData.address || '';
    // Logo remove button visibility
    if (currentCardData.logoImageId) {
        logoRemoveBtn.style.display = 'inline-block';
    } else {
        logoRemoveBtn.style.display = 'none';
    }
}

// ---------- Save / Load ----------
async function bindSaveButton() {
    saveCardBtn.addEventListener('click', async () => {
        try {
            const cardToSave = {
                templateId: selectedTemplateId,
                data: { ...currentCardData },
            };
            await storage.saveCard(cardToSave);
            showToast('Card saved');
            await loadSavedCards();
        } catch (error) {
            console.error('Error saving card:', error);
            showToast('Error saving card');
        }
    });
}

async function loadSavedCards() {
    try {
        savedCards = await storage.getAllCards();
        renderSavedCardsList();
    } catch (error) {
        console.error('Error loading saved cards:', error);
        savedCards = [];
        renderSavedCardsList();
    }
}

function renderSavedCardsList() {
    savedCardsList.innerHTML = '';
    if (savedCards.length === 0) {
        noSavedCards.style.display = 'block';
        return;
    }
    noSavedCards.style.display = 'none';
    savedCards.forEach(card => {
        const item = document.createElement('div');
        item.className = 'saved-card-item';
        item.dataset.cardId = card.id;

        const info = document.createElement('div');
        info.className = 'saved-card-info';
        const nameSpan = document.createElement('span');
        nameSpan.className = 'saved-card-name';
        nameSpan.textContent = card.data?.name || 'Unnamed';
        const companySpan = document.createElement('span');
        companySpan.className = 'saved-card-company';
        companySpan.textContent = card.data?.company || '';
        info.appendChild(nameSpan);
        info.appendChild(companySpan);

        const deleteBtn = document.createElement('button');
        deleteBtn.className = 'delete-card-btn';
        deleteBtn.innerHTML = '🗑️';
        deleteBtn.addEventListener('click', async (e) => {
            e.stopPropagation();
            if (confirm('Delete this card?')) {
                try {
                    // If card has logo image, delete it too
                    if (card.data?.logoImageId) {
                        await storage.deleteImage(card.data.logoImageId);
                    }
                    await storage.deleteCard(card.id);
                    showToast('Card deleted');
                    await loadSavedCards();
                } catch (err) {
                    console.error(err);
                    showToast('Error deleting card');
                }
            }
        });

        item.appendChild(info);
        item.appendChild(deleteBtn);
        item.addEventListener('click', () => loadCardIntoEditor(card));
        savedCardsList.appendChild(item);
    });
}

function loadCardIntoEditor(card) {
    currentCardData = { ...card.data };
    if (card.templateId && getTemplateById(card.templateId)) {
        setActiveTemplate(card.templateId);
    } else {
        updatePreview();
    }
    updateFormInputs();
    showToast('Card loaded');
}

// ---------- Toast ----------
export function showToast(message) {
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.textContent = message;
    toastContainer.appendChild(toast);
    setTimeout(() => toast.remove(), 2000);
}

// ---------- Mobile Toggle ----------
function bindMobileToggle() {
    mobileToggleBtn.addEventListener('click', () => {
        myCardsSection.classList.toggle('visible');
    });
}

// Export for potential testing
export { setActiveTemplate, selectedTemplateId, currentCardData };
