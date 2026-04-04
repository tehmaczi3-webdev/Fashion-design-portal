-- Fashion Connect Database (Simple Version)

CREATE DATABASE IF NOT EXISTS fashion_connect;
USE fashion_connect;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'designer', 'admin') NOT NULL DEFAULT 'customer',
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Designers Table
CREATE TABLE IF NOT EXISTS designers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    location VARCHAR(255),
    bio TEXT,
    specialty VARCHAR(100),
    rating DECIMAL(3,2) DEFAULT 0.00,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Categories Table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    icon VARCHAR(10),
    status ENUM('active', 'inactive') DEFAULT 'active'
);

-- Designer Categories (Many-to-Many)
CREATE TABLE IF NOT EXISTS designer_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    designer_id INT NOT NULL,
    category_id INT NOT NULL,
    FOREIGN KEY (designer_id) REFERENCES designers(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    UNIQUE KEY unique_designer_category (designer_id, category_id)
);

-- Designs Table (for designer portfolio uploads)
CREATE TABLE IF NOT EXISTS designs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    designer_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    image_path VARCHAR(500) NOT NULL,
    category_id INT,
    price DECIMAL(10,2),
    is_available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (designer_id) REFERENCES designers(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Design Images Table (for multiple images per design)
CREATE TABLE IF NOT EXISTS design_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    design_id INT NOT NULL,
    image_path VARCHAR(500) NOT NULL,
    is_primary BOOLEAN DEFAULT FALSE,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (design_id) REFERENCES designs(id) ON DELETE CASCADE
);

-- Appointments Table
CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    designer_id INT NOT NULL,
    design_id INT,
    service_type VARCHAR(100) NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('pending', 'accepted', 'rejected', 'completed', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (designer_id) REFERENCES designers(id) ON DELETE CASCADE,
    FOREIGN KEY (design_id) REFERENCES designs(id) ON DELETE SET NULL
);

-- Notifications Table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    status ENUM('read', 'unread') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Designer Availability Table
CREATE TABLE IF NOT EXISTS designer_availability (
    id INT AUTO_INCREMENT PRIMARY KEY,
    designer_id INT NOT NULL,
    day_of_week ENUM('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_available BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (designer_id) REFERENCES designers(id) ON DELETE CASCADE,
    UNIQUE KEY unique_designer_day (designer_id, day_of_week)
);

-- Indexes for better performance
CREATE INDEX IF NOT EXISTS idx_designs_designer ON designs(designer_id);
CREATE INDEX IF NOT EXISTS idx_designs_category ON designs(category_id);
CREATE INDEX IF NOT EXISTS idx_design_images_design ON design_images(design_id);

-- Sample Categories (Cameroon-focused)
INSERT IGNORE INTO categories (category_name, description, icon, status) VALUES
('Traditional Wear', 'Traditional Cameroonian attire including wrappers, bubus, and tribal wear', '👘', 'active'),
('Modern Fashion', 'Contemporary clothing and trendy outfits', '👔', 'active'),
('Bridal Wear', 'Wedding gowns and special occasion attire', '💍', 'active'),
('Casual Wear', 'Everyday comfortable clothing', '👕', 'active'),
('Formal Wear', 'Evening gowns, suits, and tuxedos', '👔', 'active'),
('Children''s Wear', 'Clothing for kids and toddlers', '👶', 'active'),
('Accessories', 'Bags, jewelry, scarves, and fashion accessories', '👜', 'active'),
('Sportswear', 'Athletic and sports clothing', '👟', 'active');

-- Sample Admin (password: admin123)
INSERT IGNORE INTO users (name, email, password, role, phone) VALUES
('Admin', 'admin@fashionconnect.com', '$2y$10$i0S0VtJ70aMdqpTGdxlluuJ9Xzha4qd88qZ/VGjhbdnswQEF7gk5K', 'admin', '+237 600 000 000');

-- Sample Designers (password: password)
INSERT IGNORE INTO users (name, email, password, role, phone) VALUES
('Marie Ngo', 'marie@fashionconnect.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'designer', '+237 655 123 456'),
('Paul Foning', 'paul@fashionconnect.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'designer', '+237 677 234 567');

-- Sample Customers (password: password)
INSERT IGNORE INTO users (name, email, password, role, phone) VALUES
('Jean Kamga', 'jean@fashionconnect.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', '+237 699 111 222');

-- Sample Designer Profiles (Cameroon locations)
INSERT IGNORE INTO designers (user_id, location, bio, specialty, rating) VALUES
(2, 'Centre, Yaoundé', 'Specializing in elegant traditional and modern Cameroonian fashion', 'Traditional Wear', 4.90),
(3, 'Littoral, Douala', 'Custom suits and contemporary menswear with African flair', 'Modern Fashion', 4.85);

-- Sample Designer Categories
INSERT IGNORE INTO designer_categories (designer_id, category_id) VALUES
(1, 1), (1, 2), (1, 3),
(2, 2), (2, 4), (2, 5);

-- Sample Availability
INSERT IGNORE INTO designer_availability (designer_id, day_of_week, start_time, end_time, is_available) VALUES
(1, 'monday', '09:00:00', '18:00:00', TRUE),
(1, 'tuesday', '09:00:00', '18:00:00', TRUE),
(1, 'wednesday', '09:00:00', '18:00:00', TRUE),
(1, 'thursday', '09:00:00', '18:00:00', TRUE),
(1, 'friday', '09:00:00', '18:00:00', TRUE),
(2, 'monday', '10:00:00', '19:00:00', TRUE),
(2, 'tuesday', '10:00:00', '19:00:00', TRUE),
(2, 'wednesday', '10:00:00', '19:00:00', TRUE),
(2, 'thursday', '10:00:00', '19:00:00', TRUE),
(2, 'friday', '10:00:00', '19:00:00', TRUE);
