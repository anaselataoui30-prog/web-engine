<!-- Clean Language Switcher -->
<style>
    .lang-switcher {
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 9999;
    }
    .lang-btn {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: var(--primary, #4f46e5);
        color: #fff;
        border: none;
        cursor: pointer;
        font-size: 1.2rem;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        transition: transform 0.2s;
    }
    .lang-btn:hover {
        transform: scale(1.1);
    }
    .lang-dropdown {
        display: none;
        position: absolute;
        bottom: 52px;
        right: 0;
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.15);
        overflow: hidden;
        min-width: 140px;
    }
    .lang-switcher.open .lang-dropdown {
        display: block;
    }
    .lang-dropdown a {
        display: block;
        padding: 10px 16px;
        text-decoration: none;
        color: #333;
        font-size: 0.9rem;
        font-weight: 500;
        transition: background 0.15s;
        cursor: pointer;
    }
    .lang-dropdown a:hover {
        background: #f5f5f5;
    }

    /* Hide the Google Translate banner completely */
    .goog-te-banner-frame,
    .goog-te-balloon-frame,
    body > .skiptranslate {
        display: none !important;
    }
    .goog-te-gadget {
        color: transparent !important;
    }
    .goog-te-gadget img {
        display: none !important;
    }
    .goog-te-gadget-simple {
        background: transparent !important;
        border: none !important;
    }
    body {
        top: 0 !important;
    }
</style>

<div class="lang-switcher" id="langSwitcher">
    <button class="lang-btn" onclick="document.getElementById('langSwitcher').classList.toggle('open')" title="Change language">
        🌐
    </button>
    <div class="lang-dropdown">
        <a onclick="switchLanguage('en')">🇬🇧 English</a>
        <a onclick="switchLanguage('fr')">🇫🇷 Français</a>
        <a onclick="switchLanguage('ar')">🇸🇦 العربية</a>
        <a onclick="switchLanguage('es')">🇪🇸 Español</a>
    </div>
</div>

<!-- Hidden Google Translate element -->
<div id="google_translate_element" style="display:none;"></div>

<script type="text/javascript">
function googleTranslateElementInit() {
    new google.translate.TranslateElement({
        pageLanguage: 'en',
        includedLanguages: 'ar,fr,en,es',
        layout: google.translate.TranslateElement.InlineLayout.SIMPLE,
        autoDisplay: false
    }, 'google_translate_element');
}

function switchLanguage(lang) {
    // Find the hidden Google Translate combo box
    var select = document.querySelector('.goog-te-combo');
    if (!select) {
        // If Google Translate hasn't loaded yet, wait and retry
        setTimeout(function() {
            select = document.querySelector('.goog-te-combo');
            if (select) {
                select.value = lang;
                select.dispatchEvent(new Event('change'));
            }
        }, 1000);
    } else {
        select.value = lang;
        select.dispatchEvent(new Event('change'));
    }
    // Close the dropdown
    document.getElementById('langSwitcher').classList.remove('open');
}
</script>

<script type="text/javascript" src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>