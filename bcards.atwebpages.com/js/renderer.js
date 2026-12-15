// ============================================
// Card Rendering Engine
// ============================================

import { getImage } from './storage.js';

export const CARD_WIDTH = 350;
export const CARD_HEIGHT = 200;

/**
 * Create a card element (without logo image loaded). 
 * @param {object} template - Template definition.
 * @param {object} data - Card data.
 * @returns {HTMLElement} The card element.
 */
export function renderCardElement(template, data) {
    const { styles, layout } = template;

    const card = document.createElement('div');
    card.className = 'card';
    card.dataset.templateId = template.id;
    card.style.width = CARD_WIDTH + 'px';
    card.style.height = CARD_HEIGHT + 'px';

    for (const [prop, value] of Object.entries(styles)) {
        card.style.setProperty(prop, value);
    }

    card.style.display = 'grid';
    if (layout.gridTemplateAreas) {
        card.style.gridTemplateAreas = layout.gridTemplateAreas.trim();
    }
    if (layout.gridTemplateColumns) {
        card.style.gridTemplateColumns = layout.gridTemplateColumns;
    }
    if (layout.gridTemplateRows) {
        card.style.gridTemplateRows = layout.gridTemplateRows;
    }
    if (layout.gap) {
        card.style.gap = layout.gap;
    }

    const areaGroups = {};
    for (const [fieldName, areaName] of Object.entries(layout.fields)) {
        if (!areaGroups[areaName]) areaGroups[areaName] = [];
        areaGroups[areaName].push(fieldName);
    }

    for (const [areaName, fieldNames] of Object.entries(areaGroups)) {
        if (fieldNames.length > 1) {
            const group = document.createElement('div');
            group.className = 'card-field-group';
            group.style.gridArea = areaName;
            group.style.display = 'flex';
            group.style.minWidth = '0';
            group.style.overflow = 'hidden';

            if (layout.groupStyles && layout.groupStyles[areaName]) {
                for (const [prop, value] of Object.entries(layout.groupStyles[areaName])) {
                    group.style[prop] = value;
                }
            }

            for (const fieldName of fieldNames) {
                if (data[fieldName] !== undefined && data[fieldName] !== null && data[fieldName] !== '') {
                    const fieldEl = createFieldElement(fieldName, data, layout);
                    group.appendChild(fieldEl);
                }
            }

            if (group.children.length > 0) card.appendChild(group);
        } else {
            const fieldName = fieldNames[0];
            if (data[fieldName] !== undefined && data[fieldName] !== null && data[fieldName] !== '') {
                const fieldEl = createFieldElement(fieldName, data, layout);
                fieldEl.style.gridArea = areaName;
                card.appendChild(fieldEl);
            }
        }
    }

    // Placeholder for logo (will be replaced if logoImageId exists)
    const logoField = card.querySelector('.card-field-logo');
    if (logoField) {
        // Ensure placeholder text is set or background
        logoField.textContent = data.logo || data.name?.charAt(0) || 'A';
        logoField.style.background = layout.fieldStyles?.logo?.background || 'var(--logo-bg)';
        logoField.style.color = 'var(--logo-color)';
        logoField.style.fontSize = 'var(--logo-size)';
        logoField.style.display = 'flex';
        logoField.style.alignItems = 'center';
        logoField.style.justifyContent = 'center';
        logoField.style.overflow = 'hidden';
    }

    return card;
}

/**
 * Create a field element.
 */
function createFieldElement(fieldName, data, layout) {
    const el = document.createElement('div');
    el.className = `card-field card-field-${fieldName}`;
    el.textContent = data[fieldName] || '';

    if (layout.fieldStyles && layout.fieldStyles[fieldName]) {
        for (const [prop, value] of Object.entries(layout.fieldStyles[fieldName])) {
            el.style[prop] = value;
        }
    }

    if (fieldName === 'logo') {
        el.style.background = layout.fieldStyles?.logo?.background || 'var(--logo-bg)';
        el.style.color = 'var(--logo-color)';
        el.style.fontSize = 'var(--logo-size)';
        el.style.display = 'flex';
        el.style.alignItems = 'center';
        el.style.justifyContent = 'center';
        el.style.overflow = 'hidden';
    }

    return el;
}

/**
 * Render the card asynchronously, loading logo image if present.
 * @param {object} template - Template definition.
 * @param {object} data - Card data (may contain logoImageId).
 * @param {HTMLElement} container - Container to render into.
 * @returns {Promise<{element: HTMLElement, objectUrl: string|null}>} 
 *          The card element and any object URL created for the logo.
 */
export async function renderCard(template, data, container) {
    container.innerHTML = '';
    const card = renderCardElement(template, data);
    container.appendChild(card);

    let objectUrl = null;

    if (data.logoImageId) {
        try {
            const blob = await getImage(data.logoImageId);
            if (blob) {
                objectUrl = URL.createObjectURL(blob);
                const img = document.createElement('img');
                img.src = objectUrl;
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = 'cover';
                if (data.logoIsCircular) {
                    img.style.borderRadius = '50%';
                }
                // Replace placeholder content in the logo field
                const logoField = card.querySelector('.card-field-logo');
                if (logoField) {
                    logoField.innerHTML = '';
                    logoField.appendChild(img);
                }
            }
        } catch (err) {
            console.error('Error loading logo image:', err);
        }
    }

    return { element: card, objectUrl };
}

/**
 * Render a thumbnail (synchronous, placeholder logo only).
 */
export function renderThumbnail(template, data, container, scaleFactor) {
    const wrapper = document.createElement('div');
    wrapper.className = 'thumb-card-wrapper';
    wrapper.style.width = CARD_WIDTH + 'px';
    wrapper.style.height = CARD_HEIGHT + 'px';
    wrapper.style.transform = `scale(${scaleFactor})`;
    wrapper.style.transformOrigin = 'top left';

    const card = renderCardElement(template, data);
    wrapper.appendChild(card);
    container.appendChild(wrapper);
    return wrapper;
}

export function calculateScale(containerWidth, containerHeight, maxScale = 1.5) {
    if (containerWidth <= 0 || containerHeight <= 0) return 0.1;
    const scaleX = containerWidth / CARD_WIDTH;
    const scaleY = containerHeight / CARD_HEIGHT;
    return Math.max(0.05, Math.min(scaleX, scaleY, maxScale));
}

export default { renderCard, renderThumbnail, calculateScale, CARD_WIDTH, CARD_HEIGHT };