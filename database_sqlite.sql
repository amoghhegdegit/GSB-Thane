-- GSB Website Database Schema for SQLite
-- SQLite version of the database schema

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_login DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Posts table
CREATE TABLE IF NOT EXISTS posts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    user_id INTEGER NOT NULL,
    category_id INTEGER NOT NULL,
    upvotes INTEGER DEFAULT 0,
    downvotes INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- Comments table
CREATE TABLE IF NOT EXISTS comments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    post_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    content TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Votes table
CREATE TABLE IF NOT EXISTS votes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    post_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    vote_type VARCHAR(10) NOT NULL CHECK (vote_type IN ('upvote', 'downvote')),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(post_id, user_id),
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Services table
CREATE TABLE IF NOT EXISTS services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    type VARCHAR(50) NOT NULL CHECK (type IN ('pooja', 'seva')),
    price DECIMAL(10,2) DEFAULT 0.00,
    duration INTEGER DEFAULT 60,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    booking_date DATE NOT NULL,
    booking_time TIME NOT NULL,
    special_requests TEXT,
    status VARCHAR(20) DEFAULT 'pending' CHECK (status IN ('pending', 'confirmed', 'completed', 'cancelled')),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

-- Membership plans table
CREATE TABLE IF NOT EXISTS membership_plans (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    duration_months INTEGER NOT NULL,
    benefits TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Memberships table
CREATE TABLE IF NOT EXISTS memberships (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    plan_id INTEGER NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'expired', 'cancelled')),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES membership_plans(id) ON DELETE CASCADE
);

-- Insert default categories
INSERT OR IGNORE INTO categories (id, name, description) VALUES
(1, 'General Discussion', 'General community discussions and topics'),
(2, 'Events', 'Temple events, festivals, and celebrations'),
(3, 'Questions', 'Ask questions and get help from the community'),
(4, 'Announcements', 'Important announcements and news'),
(5, 'Culture & Traditions', 'Discussions about GSB culture and traditions');

-- Insert default services
INSERT OR IGNORE INTO services (id, name, description, type, price, duration) VALUES
(1, 'Satyanarayan Pooja', 'Traditional Satyanarayan Pooja with all rituals', 'pooja', 501.00, 120),
(2, 'Lakshmi Pooja', 'Lakshmi Pooja for prosperity and wealth', 'pooja', 351.00, 90),
(3, 'Ganesh Pooja', 'Ganesh Pooja for removing obstacles', 'pooja', 251.00, 60),
(4, 'Durga Pooja', 'Durga Pooja for protection and strength', 'pooja', 751.00, 150),
(5, 'Saraswati Pooja', 'Saraswati Pooja for knowledge and wisdom', 'pooja', 301.00, 75),
(6, 'Food Distribution', 'Annadaan - Food distribution to devotees', 'seva', 1001.00, 180),
(7, 'Temple Cleaning', 'Seva for temple cleaning and maintenance', 'seva', 201.00, 120),
(8, 'Flower Decoration', 'Temple decoration with fresh flowers', 'seva', 301.00, 90),
(9, 'Lamp Lighting', 'Daily lamp lighting seva', 'seva', 51.00, 30),
(10, 'Prasadam Distribution', 'Distribution of prasadam to devotees', 'seva', 501.00, 60);

-- Insert default membership plans
INSERT OR IGNORE INTO membership_plans (id, name, description, price, duration_months, benefits) VALUES
(1, 'Basic Membership', 'Basic membership with standard benefits', 1000.00, 12, 'Priority booking, 10% discount on services, Monthly newsletter'),
(2, 'Premium Membership', 'Premium membership with enhanced benefits', 2500.00, 12, 'Priority booking, 20% discount on services, Free monthly pooja, Monthly newsletter, Special event invitations'),
(3, 'Lifetime Membership', 'One-time lifetime membership', 10000.00, 1200, 'Lifetime priority booking, 25% discount on services, Free quarterly pooja, Monthly newsletter, Special event invitations, Annual family blessing');

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_posts_user_id ON posts(user_id);
CREATE INDEX IF NOT EXISTS idx_posts_category_id ON posts(category_id);
CREATE INDEX IF NOT EXISTS idx_posts_created_at ON posts(created_at);
CREATE INDEX IF NOT EXISTS idx_comments_post_id ON comments(post_id);
CREATE INDEX IF NOT EXISTS idx_comments_user_id ON comments(user_id);
CREATE INDEX IF NOT EXISTS idx_votes_post_user ON votes(post_id, user_id);
CREATE INDEX IF NOT EXISTS idx_bookings_user_id ON bookings(user_id);
CREATE INDEX IF NOT EXISTS idx_bookings_date ON bookings(booking_date);
CREATE INDEX IF NOT EXISTS idx_memberships_user_id ON memberships(user_id);