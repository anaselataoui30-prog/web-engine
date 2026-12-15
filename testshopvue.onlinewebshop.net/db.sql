-- Create tables
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    discount INT DEFAULT 0,
    description TEXT,
    image VARCHAR(255) DEFAULT NULL,
    shipping_price DECIMAL(10,2) DEFAULT NULL,
    additional_images TEXT DEFAULT NULL,
    category VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(50) NOT NULL,
    customer_email VARCHAR(255) DEFAULT NULL,
    customer_message TEXT,
    total DECIMAL(10,2) NOT NULL,
    status VARCHAR(50) DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert all settings
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('primary_color', '#ff5c2b'),
('hero_title', 'Your style,<br><em>perfected.</em>'),
('hero_subtitle', 'Hand-picked pieces chosen for quality, fit, and lasting value.'),
('hero_badge', 'New arrivals — Summer 2026'),
('hero_btn_primary', 'Shop now'),
('hero_btn_outline', 'Today''s deals'),
('show_deals', '1'),
('featured_product_ids', ''),
('hero_bg_color', '#0d0d14'),
('hero_text_color', '#ffffff'),
('body_bg_color', '#f2f2f6'),
('body_text_color', '#0d0d14'),
('header_bg_color', '#ffffff'),
('header_text_color', '#3d3d52'),
('currency_symbol', '$'),
('site_name', 'Mar•ket'),
('logo_image', ''),
('order_endpoint', ''),
('whatsapp_number', ''),
('facebook_url', ''),
('instagram_url', ''),
('admin_password', ''),
('client_password', ''),
('pillars_bg', '#ffffff'),
('pillars_text', '#0d0d14'),
('pillar1_icon', '🚚'),
('pillar1_title', 'Free delivery'),
('pillar1_subtitle', 'On orders over $50'),
('pillar2_icon', '🔒'),
('pillar2_title', 'Secure checkout'),
('pillar2_subtitle', '100% protected'),
('pillar3_icon', '↩️'),
('pillar3_title', 'Easy returns'),
('pillar3_subtitle', '30-day policy'),
('pillar4_icon', '💬'),
('pillar4_title', '24/7 support'),
('pillar4_subtitle', 'We''re always here'),
('trust_bg', 'transparent'),
('trust_text', '#8888a0'),
('trust1_icon', 'fa-solid fa-truck'),
('trust1_text', 'Free shipping over $50'),
('trust2_icon', 'fa-solid fa-lock'),
('trust2_text', 'Secure checkout'),
('trust3_icon', 'fa-solid fa-circle-check'),
('trust3_text', 'Authentic products'),
('trust4_icon', 'fa-solid fa-rotate-left'),
('trust4_text', '30-day returns');