// ============================================
// js/templates.js
// Business Card Template Definitions
// ============================================

/**
 * Each template defines:
 * - id: unique identifier string
 * - name: human-readable display name
 * - styles: CSS custom properties (variables) for theming
 * - layout: grid positioning configuration for card fields
 *
 * Card fields: logo, name, title, company, phone, email, website, address
 * Grid areas map these fields to specific cells in the card layout.
 * Multiple fields can share the same grid area (e.g., contact info).
 */

export const templates = [
    // ============================================
    // TEMPLATE 1: Minimal
    // Clean, lots of whitespace, simple typography
    // ============================================
    {
        id: 'minimal',
        name: 'Minimal',
        styles: {
            '--card-bg': '#ffffff',
            '--primary-color': '#1a1a2e',
            '--secondary-color': '#f0f0f5',
            '--text-color': '#1a1a2e',
            '--text-muted': '#8a8a9e',
            '--accent-color': '#3b82f6',
            '--font-family': "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif",
            '--name-size': '19px',
            '--title-size': '11px',
            '--company-size': '11px',
            '--contact-size': '8px',
            '--logo-bg': '#1a1a2e',
            '--logo-color': '#ffffff',
            '--logo-size': '20px',
            '--card-padding': '18px 20px',
            '--card-radius': '4px',
        },
        layout: {
            gridTemplateAreas: `
                "logo name"
                "logo title"
                "logo company"
                "logo contact"
                "logo ."
            `,
            gridTemplateColumns: '44px 1fr',
            gridTemplateRows: 'auto auto auto auto 1fr',
            gap: '2px 14px',
            fields: {
                logo: 'logo',
                name: 'name',
                title: 'title',
                company: 'company',
                phone: 'contact',
                email: 'contact',
                website: 'contact',
                address: 'contact',
            },
            fieldStyles: {
                logo: {
                    borderRadius: '50%',
                    fontSize: 'var(--logo-size)',
                    fontWeight: '700',
                    width: '40px',
                    height: '40px',
                    alignSelf: 'start',
                    justifySelf: 'start',
                },
                name: {
                    fontWeight: '600',
                    fontSize: 'var(--name-size)',
                    letterSpacing: '-0.01em',
                    lineHeight: '1.2',
                    alignSelf: 'end',
                },
                title: {
                    fontSize: 'var(--title-size)',
                    color: 'var(--text-muted)',
                    fontWeight: '400',
                    lineHeight: '1.25',
                },
                company: {
                    fontSize: 'var(--company-size)',
                    fontWeight: '500',
                    letterSpacing: '0.02em',
                    lineHeight: '1.25',
                },
                contact: {
                    fontSize: 'var(--contact-size)',
                    color: 'var(--text-muted)',
                    lineHeight: '1.5',
                },
            },
            groupStyles: {
                contact: {
                    flexDirection: 'column',
                    gap: '0px',
                    alignSelf: 'start',
                },
            },
        },
    },

    // ============================================
    // TEMPLATE 2: Corporate
    // Professional, structured, header bar design
    // ============================================
    {
        id: 'corporate',
        name: 'Corporate',
        styles: {
            '--card-bg': '#ffffff',
            '--primary-color': '#1e3a5f',
            '--secondary-color': '#e8edf2',
            '--text-color': '#1e3a5f',
            '--text-muted': '#5a6a7a',
            '--accent-color': '#c9a84c',
            '--font-family': "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif",
            '--name-size': '18px',
            '--title-size': '10px',
            '--company-size': '11px',
            '--contact-size': '8px',
            '--logo-bg': '#1e3a5f',
            '--logo-color': '#ffffff',
            '--logo-size': '16px',
            '--card-padding': '0',
            '--card-radius': '3px',
        },
        layout: {
            gridTemplateAreas: `
                "header header header"
                "name name logo"
                "title title logo"
                "company company ."
                "contact contact contact"
            `,
            gridTemplateColumns: '1fr 1fr 56px',
            gridTemplateRows: 'auto auto auto auto 1fr',
            gap: '1px 10px',
            fields: {
                logo: 'logo',
                name: 'name',
                title: 'title',
                company: 'company',
                phone: 'contact',
                email: 'contact',
                website: 'contact',
                address: 'contact',
            },
            fieldStyles: {
                logo: {
                    borderRadius: '3px',
                    fontSize: 'var(--logo-size)',
                    fontWeight: '600',
                    width: '44px',
                    height: '44px',
                    alignSelf: 'center',
                    justifySelf: 'center',
                    gridRow: '2 / span 2',
                },
                name: {
                    fontWeight: '700',
                    fontSize: 'var(--name-size)',
                    letterSpacing: '0.01em',
                    lineHeight: '1.15',
                    alignSelf: 'end',
                },
                title: {
                    fontSize: 'var(--title-size)',
                    color: 'var(--text-muted)',
                    fontWeight: '500',
                    lineHeight: '1.2',
                },
                company: {
                    fontSize: 'var(--company-size)',
                    fontWeight: '600',
                    letterSpacing: '0.04em',
                    textTransform: 'uppercase',
                    color: 'var(--accent-color)',
                    lineHeight: '1.2',
                    alignSelf: 'start',
                },
                contact: {
                    fontSize: 'var(--contact-size)',
                    color: 'var(--text-muted)',
                    lineHeight: '1.45',
                },
            },
            groupStyles: {
                contact: {
                    flexDirection: 'row',
                    gap: '12px',
                    flexWrap: 'wrap',
                    alignSelf: 'end',
                },
            },
        },
    },

    // ============================================
    // TEMPLATE 3: Creative
    // Asymmetric, vibrant colors, playful
    // ============================================
    {
        id: 'creative',
        name: 'Creative',
        styles: {
            '--card-bg': '#5b21b6',
            '--primary-color': '#ffffff',
            '--secondary-color': '#a78bfa',
            '--text-color': '#ffffff',
            '--text-muted': '#ddd6fe',
            '--accent-color': '#f59e0b',
            '--font-family': "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif",
            '--name-size': '22px',
            '--title-size': '11px',
            '--company-size': '12px',
            '--contact-size': '8px',
            '--logo-bg': '#f59e0b',
            '--logo-color': '#5b21b6',
            '--logo-size': '22px',
            '--card-padding': '16px 18px',
            '--card-radius': '6px',
        },
        layout: {
            gridTemplateAreas: `
                "name name logo"
                "title title logo"
                "company company logo"
                "contact contact contact"
                ". . ."
            `,
            gridTemplateColumns: '1fr 1fr 64px',
            gridTemplateRows: 'auto auto auto auto 1fr',
            gap: '3px 8px',
            fields: {
                logo: 'logo',
                name: 'name',
                title: 'title',
                company: 'company',
                phone: 'contact',
                email: 'contact',
                website: 'contact',
                address: 'contact',
            },
            fieldStyles: {
                logo: {
                    borderRadius: '12px 4px 12px 4px',
                    fontSize: 'var(--logo-size)',
                    fontWeight: '800',
                    width: '52px',
                    height: '52px',
                    alignSelf: 'center',
                    justifySelf: 'end',
                    gridRow: '1 / span 3',
                },
                name: {
                    fontWeight: '800',
                    fontSize: 'var(--name-size)',
                    letterSpacing: '-0.02em',
                    lineHeight: '1.1',
                    alignSelf: 'end',
                    textShadow: '0 1px 3px rgba(0,0,0,0.25)',
                },
                title: {
                    fontSize: 'var(--title-size)',
                    color: 'var(--text-muted)',
                    fontWeight: '500',
                    lineHeight: '1.2',
                },
                company: {
                    fontSize: 'var(--company-size)',
                    fontWeight: '600',
                    letterSpacing: '0.06em',
                    textTransform: 'uppercase',
                    color: 'var(--accent-color)',
                    lineHeight: '1.2',
                    alignSelf: 'start',
                },
                contact: {
                    fontSize: 'var(--contact-size)',
                    color: 'var(--text-muted)',
                    lineHeight: '1.4',
                },
            },
            groupStyles: {
                contact: {
                    flexDirection: 'column',
                    gap: '1px',
                    alignSelf: 'start',
                },
            },
        },
    },

    // ============================================
    // TEMPLATE 4: Elegant
    // Serif fonts, dark + gold, sophisticated
    // ============================================
    {
        id: 'elegant',
        name: 'Elegant',
        styles: {
            '--card-bg': '#1a1410',
            '--primary-color': '#d4af37',
            '--secondary-color': '#3d2f25',
            '--text-color': '#f5f0e8',
            '--text-muted': '#c4b8a8',
            '--accent-color': '#d4af37',
            '--font-family': "Georgia, 'Times New Roman', Times, serif",
            '--name-size': '20px',
            '--title-size': '10px',
            '--company-size': '11px',
            '--contact-size': '8px',
            '--logo-bg': 'transparent',
            '--logo-color': '#d4af37',
            '--logo-size': '28px',
            '--card-padding': '20px 24px',
            '--card-radius': '2px',
        },
        layout: {
            gridTemplateAreas: `
                ". logo ."
                ". name ."
                ". title ."
                ". company ."
                ". contact ."
                ". . ."
            `,
            gridTemplateColumns: '1fr auto 1fr',
            gridTemplateRows: 'auto auto auto auto auto 1fr',
            gap: '2px 0',
            fields: {
                logo: 'logo',
                name: 'name',
                title: 'title',
                company: 'company',
                phone: 'contact',
                email: 'contact',
                website: 'contact',
                address: 'contact',
            },
            fieldStyles: {
                logo: {
                    borderRadius: '50%',
                    border: '1.5px solid var(--accent-color)',
                    fontSize: 'var(--logo-size)',
                    fontWeight: '400',
                    fontStyle: 'italic',
                    width: '48px',
                    height: '48px',
                    alignSelf: 'center',
                    justifySelf: 'center',
                    background: 'transparent',
                },
                name: {
                    fontWeight: '600',
                    fontSize: 'var(--name-size)',
                    letterSpacing: '0.06em',
                    lineHeight: '1.25',
                    alignSelf: 'end',
                    textAlign: 'center',
                    fontVariant: 'small-caps',
                },
                title: {
                    fontSize: 'var(--title-size)',
                    color: 'var(--text-muted)',
                    fontWeight: '400',
                    fontStyle: 'italic',
                    lineHeight: '1.3',
                    textAlign: 'center',
                    letterSpacing: '0.04em',
                },
                company: {
                    fontSize: 'var(--company-size)',
                    fontWeight: '600',
                    letterSpacing: '0.1em',
                    textTransform: 'uppercase',
                    color: 'var(--accent-color)',
                    lineHeight: '1.3',
                    textAlign: 'center',
                    alignSelf: 'start',
                },
                contact: {
                    fontSize: 'var(--contact-size)',
                    color: 'var(--text-muted)',
                    lineHeight: '1.5',
                    textAlign: 'center',
                    letterSpacing: '0.03em',
                },
            },
            groupStyles: {
                contact: {
                    flexDirection: 'column',
                    gap: '0px',
                    alignSelf: 'start',
                    alignItems: 'center',
                },
            },
        },
    },

    // ============================================
    // TEMPLATE 5: Bold
    // High contrast, large typography, impactful
    // ============================================
    {
        id: 'bold',
        name: 'Bold',
        styles: {
            '--card-bg': '#0a0a0a',
            '--primary-color': '#ef4444',
            '--secondary-color': '#1f2937',
            '--text-color': '#ffffff',
            '--text-muted': '#9ca3af',
            '--accent-color': '#ef4444',
            '--font-family': "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif",
            '--name-size': '26px',
            '--title-size': '11px',
            '--company-size': '13px',
            '--contact-size': '8px',
            '--logo-bg': '#ef4444',
            '--logo-color': '#0a0a0a',
            '--logo-size': '18px',
            '--card-padding': '14px 16px',
            '--card-radius': '2px',
        },
        layout: {
            gridTemplateAreas: `
                "company company logo"
                "name name logo"
                "title title ."
                "contact contact contact"
            `,
            gridTemplateColumns: '1fr 1fr 52px',
            gridTemplateRows: 'auto 1fr auto auto',
            gap: '2px 8px',
            fields: {
                logo: 'logo',
                name: 'name',
                title: 'title',
                company: 'company',
                phone: 'contact',
                email: 'contact',
                website: 'contact',
                address: 'contact',
            },
            fieldStyles: {
                logo: {
                    borderRadius: '4px',
                    fontSize: 'var(--logo-size)',
                    fontWeight: '800',
                    width: '44px',
                    height: '44px',
                    alignSelf: 'center',
                    justifySelf: 'end',
                    gridRow: '1 / span 2',
                    textTransform: 'uppercase',
                },
                name: {
                    fontWeight: '900',
                    fontSize: 'var(--name-size)',
                    letterSpacing: '-0.03em',
                    lineHeight: '1.05',
                    alignSelf: 'center',
                    textTransform: 'uppercase',
                },
                title: {
                    fontSize: 'var(--title-size)',
                    color: 'var(--text-muted)',
                    fontWeight: '500',
                    lineHeight: '1.2',
                    letterSpacing: '0.05em',
                    textTransform: 'uppercase',
                    alignSelf: 'start',
                },
                company: {
                    fontSize: 'var(--company-size)',
                    fontWeight: '700',
                    letterSpacing: '0.1em',
                    textTransform: 'uppercase',
                    color: 'var(--accent-color)',
                    lineHeight: '1.2',
                    alignSelf: 'end',
                },
                contact: {
                    fontSize: 'var(--contact-size)',
                    color: 'var(--text-muted)',
                    lineHeight: '1.4',
                    alignSelf: 'end',
                },
            },
            groupStyles: {
                contact: {
                    flexDirection: 'row',
                    gap: '10px',
                    flexWrap: 'wrap',
                    alignSelf: 'end',
                },
            },
        },
    },
];

/**
 * Default placeholder data shown in preview cards.
 * In a full app, these would be user-editable form fields.
 */
export const placeholderData = {
    logo: 'A',
    name: 'John Doe',
    title: 'Chief Executive Officer',
    company: 'ACME Inc.',
    phone: '+1 (555) 123-4567',
    email: 'john.doe@acme.com',
    website: 'www.acme.com',
    address: '123 Main Street, New York, NY',
};

/**
 * Get a template by its unique ID.
 * @param {string} id - The template ID to look up.
 * @returns {object|undefined} The matching template object.
 */
export function getTemplateById(id) {
    return templates.find((t) => t.id === id);
}

export default templates;