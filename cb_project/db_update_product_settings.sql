-- =============================================================
-- Run this ONCE on your existing database to add product settings.
-- It will NOT affect your existing tables or data.
-- Command: mysql -u DB_USER -p DB_NAME < db_update_product_settings.sql
-- =============================================================

CREATE TABLE IF NOT EXISTS product_settings (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  setting_key   VARCHAR(100) NOT NULL UNIQUE,
  setting_value TEXT         NOT NULL,
  updated_at    DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default values — Melissa can change these in the admin panel
INSERT INTO product_settings (setting_key, setting_value) VALUES
('page_title',       'The Deep Dive Report'),
('hero_subtitle',    'This report goes past the label — into the science, the blind spots, the strategies, and how to work with people who think differently.'),
('price_display',    '147'),
('price_note',       'One-time purchase · Instant delivery · Saved to your account permanently'),
('features',         '[{"heading":"Your complete cognitive profile","body":"A deep analysis of your thinking style and what it means specifically for you, informed by your full score distribution."},{"heading":"Secondary modulation","body":"How your secondary style adds nuance to your primary pattern and when it shows up most."},{"heading":"Under-pressure behaviour","body":"The specific patterns that emerge when you''re stressed, rushed, or overloaded, and what to do about them."},{"heading":"Blind spots and friction points","body":"What you tend to miss, misread, or underestimate, and why it is not a character flaw."},{"heading":"Collaboration guide","body":"How to work effectively with each of the four cognitive styles, including how they will perceive you and how to close the gap."},{"heading":"Leadership and communication strategies","body":"Practical, style-specific guidance you can use this week."},{"heading":"Neuroscience grounding","body":"What is actually happening in your brain when your style is activated, and why that matters under pressure."}]'),
('promo_codes_enabled', '1'),
('promo_note',       'Have a promo code? You can enter it on the next page.')
ON DUPLICATE KEY UPDATE setting_key = setting_key;
